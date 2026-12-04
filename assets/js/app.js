(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);
  const app = $('archiveApp');
  if (!app || typeof myProject === 'undefined') return;

  const video = $('archiveVideo');
  const markerHost = $('mapMarkers');
  const timeline = $('videoTimeline');
  const playButton = $('playButton');
  const playLabel = $('playLabel');
  const playSymbol = $('playSymbol');

  let places = [];
  let settings = {};
  let activeIndex = -1;   // plek waarvan de tekst getoond wordt
  let stoppedAt = -1;     // plek waar de film nu stilstaat (-1 = niet gestopt)
  let resumedFrom = -1;   // plek waar de film net verder ging: stopt daar niet nog eens
  let lastTime = 0;

  const labelOf = (place, index) => place.label || String(index + 1).padStart(2, '0');

  /* ---------- Afspeelknop ---------- */
  function updatePlaybackState() {
    const playing = !video.paused && !video.ended;
    playLabel.textContent = playing ? 'Pauzeer' : (stoppedAt >= 0 ? 'Verder' : 'Speel af');
    playSymbol.className = playing ? 'pause-symbol' : 'play-symbol';
    playSymbol.innerHTML = playing ? '<i></i><i></i>' : '<i></i>';
  }

  /* ---------- Plek tonen ---------- */
  function showPlace(index) {
    if (!places.length) return;
    index = Math.max(0, Math.min(index, places.length - 1));
    const place = places[index];
    if (index !== activeIndex) {
      activeIndex = index;
      $('storyNumber').textContent = labelOf(place, index);
      $('storyTitle').textContent = place.titel || 'Oudegracht';
      $('storyDescription').textContent = place.tekst || '';
      $('storyDescription').hidden = !place.tekst;
      markerHost.querySelectorAll('.map-marker').forEach((marker, i) => {
        if (i === index) marker.setAttribute('aria-current', 'location');
        else marker.removeAttribute('aria-current');
      });
    }
  }

  /* ---------- Melding bij een plek: de film staat stil, tekst en foto's in één venster ---------- */
  const noticeModal = $('noticeModal');
  const noticePhotos = $('noticePhotos');
  const PAUSE_MAX_MS = 60000;       // zo lang mag de pauzeknop de teller vasthouden, daarna loopt hij weer
  let notice = null;

  const noticeMs = () => Math.max(1, Number(settings.melding_seconden) || 10) * 1000;
  const hasContent = (place) => Boolean(place && (place.tekst || uniquePhotos(place).length));

  // Elke foto hoogstens één keer, ook als de gegevens dezelfde foto twee keer bevatten
  function uniquePhotos(place) {
    const seen = new Set();
    return (place.beelden || []).filter((image) => {
      if (!image || !image.url || seen.has(image.url)) return false;
      seen.add(image.url);
      return true;
    });
  }

  function fillNotice(place, index) {
    $('noticeLabel').textContent = labelOf(place, index);
    $('noticeTitle').textContent = place.titel || 'Oudegracht';
    $('noticeText').textContent = place.tekst || '';
    $('noticeText').hidden = !place.tekst;
    noticePhotos.replaceChildren();               // altijd eerst leeg: foto's stapelen nooit op
    const photos = uniquePhotos(place);
    noticePhotos.className = `notice-photos photos-${Math.min(photos.length, 3)}`;
    noticePhotos.hidden = photos.length === 0;
    $('noticeBody').classList.toggle('no-photos', photos.length === 0);
    photos.forEach((image) => {
      const figure = document.createElement('figure');
      const img = document.createElement('img');
      img.src = image.url;
      img.alt = image.alt || '';
      figure.appendChild(img);
      if (image.bijschrift) {
        const caption = document.createElement('figcaption');
        caption.textContent = image.bijschrift;
        figure.appendChild(caption);
      }
      noticePhotos.appendChild(figure);
    });
  }

  function renderNoticeTimer() {
    if (!notice) return;
    const left = Math.max(0, notice.total - notice.shown);
    $('noticeBar').style.transform = `scaleX(${left / notice.total})`;
    $('noticeCount').textContent = `${notice.isPaused ? 'Op pauze, nog ' : 'Nog '}${Math.ceil(left / 1000)} s`;
    $('noticePause').textContent = notice.isPaused ? 'Doorgaan' : 'Pauze';
    noticeModal.classList.toggle('is-paused', notice.isPaused);
  }

  // Telt de verstreken tijd bij het getoonde deel óf bij de pauze, nooit bij allebei
  function accountNotice() {
    const now = performance.now();
    const dt = Math.min(Math.max(now - notice.last, 0), 1000);
    notice.last = now;
    if (notice.isPaused) {
      notice.paused += dt;
      notice.pauseRun += dt;
      if (notice.pauseRun >= PAUSE_MAX_MS) setNoticePaused(false);
    } else {
      notice.shown += dt;
    }
  }

  function tickNotice() {
    if (!notice) return;
    accountNotice();
    if (!notice.isPaused && notice.shown >= notice.total) {
      notice.shown = notice.total;
      finishNotice('afgelopen');
      return;
    }
    renderNoticeTimer();
    const wait = notice.isPaused ? 100 : Math.max(1, Math.min(100, notice.total - notice.shown));
    notice.timer = setTimeout(tickNotice, wait);
  }

  function setNoticePaused(flag) {
    if (!notice || notice.isPaused === flag) return;
    notice.isPaused = flag;
    if (flag) { notice.pauses += 1; notice.pauseRun = 0; }
    $('noticeStatus').textContent = flag ? 'Teller gepauzeerd' : 'Teller loopt weer';
    renderNoticeTimer();
  }

  function openNotice(index) {
    const place = places[index];
    if (!hasContent(place)) return false;
    if (notice) finishNotice('onderbroken', false);
    fillNotice(place, index);
    notice = {
      index, place, total: noticeMs(), shown: 0, paused: 0, pauses: 0,
      isPaused: false, pauseRun: 0, startedAt: new Date(), last: performance.now(), timer: null,
    };
    $('noticeStatus').textContent = '';
    $('noticeBody').scrollTop = 0;
    openModal(noticeModal);
    renderNoticeTimer();
    notice.timer = setTimeout(tickNotice, Math.min(100, notice.total));
    return true;
  }

  function finishNotice(result, resumeFilm = true) {
    if (!notice) return;
    clearTimeout(notice.timer);
    accountNotice();
    if (result === 'afgelopen') notice.shown = notice.total;
    const done = notice;
    notice = null;
    closeModal(noticeModal);
    noticePhotos.replaceChildren();
    if (resumeFilm) {
      resumedFrom = done.index;
      resume();
    }
  }

  /* ---------- Stoppen en verder gaan ---------- */
  function stopAt(index) {
    stoppedAt = index;
    video.pause();
    showPlace(index);
    updatePlaybackState();
    openNotice(index);
  }

  function resume() {
    video.play().catch(() => updatePlaybackState());
  }

  function leaveStop() {
    stoppedAt = -1;
  }

  function goTo(index) {
    if (!places.length) return;
    const next = (index + places.length) % places.length;
    video.currentTime = places[next].tijd;
    lastTime = places[next].tijd;
    setZoom(1);
    stopAt(next);
  }

  /* ---------- Tijd in de film ---------- */
  function onTime() {
    const now = video.currentTime;
    const delta = now - lastTime;

    if (Number.isFinite(video.duration) && video.duration > 0) {
      timeline.max = video.duration;
      timeline.value = now;
      timeline.style.setProperty('--progress', `${(now / video.duration) * 100}%`);
    }
    if (!places.length) { lastTime = now; return; }

    // Normaal afspelen: bij een plek stopt de film
    if (!video.paused && delta > 0 && delta < 1.5) {
      for (let i = 0; i < places.length; i += 1) {
        const p = places[i];
        if (p.pauze && p.tijd > 0.5 && i !== resumedFrom && !anyModalOpen() && hasContent(p) && lastTime < p.tijd && now >= p.tijd) {
          lastTime = now;
          stopAt(i);
          return;
        }
      }
    }

    // Vooruit- of terugspoelen: de stop vervalt
    if (stoppedAt >= 0 && Math.abs(now - places[stoppedAt].tijd) > 1.5) leaveStop();
    if (resumedFrom >= 0 && Math.abs(now - places[resumedFrom].tijd) > 2) resumedFrom = -1;

    if (stoppedAt < 0) {
      let index = 0;
      places.forEach((p, i) => { if (now >= p.tijd) index = i; });
      showPlace(index);
    }
    lastTime = now;
  }

  /* ---------- Kaart ---------- */
  function buildMap() {
    markerHost.replaceChildren();
    places.forEach((place, index) => {
      const marker = document.createElement('button');
      marker.type = 'button';
      marker.className = 'map-marker';
      const dot = document.createElement('span');
      dot.className = 'map-marker-dot';
      dot.textContent = labelOf(place, index);
      marker.appendChild(dot);
      marker.style.left = `${Math.max(0, Math.min(100, place.x))}%`;
      marker.style.top = `${Math.max(0, Math.min(100, place.y))}%`;
      marker.setAttribute('aria-label', `${labelOf(place, index)}. ${place.titel}`);
      marker.addEventListener('click', () => goTo(index));
      markerHost.appendChild(marker);
    });
  }

  /* ---------- Gegevens laden ---------- */
  async function loadContent() {
    try {
      const response = await fetch(myProject.apiUrl, { credentials: 'same-origin' });
      if (!response.ok) throw new Error('API response error');
      const data = await response.json();
      places = (data.plekken || []).sort((a, b) => a.tijd - b.tijd);
      settings = data.instellingen || {};
      $('aboutTitle').textContent = settings.colofon_titel || 'Over dit verhaal';
      $('aboutText').textContent = settings.colofon_tekst || '';
      $('welcomeTitle').textContent = settings.start_titel || 'Ontmoet de Oudegracht';
      $('welcomeText').textContent = settings.start_uitleg || '';
      buildMap();
      scheduleIdle();
      if (places.length) showPlace(0);
      openModal($('welcomeModal'));
      video.play().catch(() => updatePlaybackState());
    } catch (error) {
      $('storyTitle').textContent = 'De gegevens konden niet worden geladen';
      $('storyDescription').textContent = 'Ververs de pagina of probeer het later opnieuw.';
      console.error('Fout bij laden van de archiefgegevens:', error);
    }
  }

  /* ---------- Bediening ---------- */
  playButton.addEventListener('click', () => {
    if (video.paused) resume();
    else video.pause();
  });
  video.addEventListener('play', () => {
    if (stoppedAt >= 0) { leaveStop(); showPlace(activeIndex); }
    updatePlaybackState();
  });
  video.addEventListener('pause', updatePlaybackState);
  video.addEventListener('timeupdate', onTime);
  video.addEventListener('loadedmetadata', onTime);
  timeline.addEventListener('input', () => { video.currentTime = Number(timeline.value); });
  $('previousPlace').addEventListener('click', () => goTo(activeIndex <= 0 ? places.length - 1 : activeIndex - 1));
  $('nextPlace').addEventListener('click', () => goTo(activeIndex < 0 ? 0 : activeIndex + 1));

  $('noticePause').addEventListener('click', () => setNoticePaused(!(notice && notice.isPaused)));
  $('noticeDone').addEventListener('click', () => finishNotice('gelezen'));

  /* ---------- Dialogen ---------- */
  const aboutModal = $('aboutModal');
  const welcomeModal = $('welcomeModal');
  const quizModal = $('quizModal');
  const modals = [aboutModal, welcomeModal, noticeModal, quizModal];
  const anyModalOpen = () => modals.some((m) => !m.hidden);
  const background = [app.querySelector('.viewer'), app.querySelector('.story-panel')];
  let lastFocus = null;

  function openModal(modal) {
    lastFocus = document.activeElement;
    background.forEach((el) => el && el.setAttribute('inert', ''));
    modal.hidden = false;
    const first = modal.querySelector('button');
    if (first) first.focus();
  }
  function closeModal(modal) {
    modal.hidden = true;
    if (modal === quizModal) afterQuiz();
    if (modals.every((m) => m.hidden)) background.forEach((el) => el && el.removeAttribute('inert'));
    if (lastFocus && document.contains(lastFocus) && lastFocus.focus) lastFocus.focus();
  }

  // Quiz: de film staat stil zolang het quizvenster open is en loopt daarna weer verder
  let quizResume = false;
  function afterQuiz() {
    if (quizResume && stoppedAt < 0) resume();
    quizResume = false;
  }
  if (window.OgQuiz) {
    window.OgQuiz.mount(
      { openButton: 'quizButton', modal: 'quizModal', closeButton: 'closeQuiz', closeResult: 'quizCloseResult', body: 'quizBody', result: 'quizResult',
        progress: 'quizProgress', points: 'quizPoints', bar: 'quizBar', question: 'quizQuestion', photoBox: 'quizPhotoBox', image: 'quizImage', caption: 'quizCaption',
        clueBox: 'quizClueBox', clue: 'quizClue', mapBox: 'quizMapBox', tiles: 'quizTiles', pin: 'quizPin', pinLabel: 'quizPinLabel',
        options: 'quizOptions', feedback: 'quizFeedback', next: 'quizNext', score: 'quizScore', rank: 'quizRank', stars: 'quizStars', message: 'quizMessage', again: 'quizAgain' },
      {
        getPlaces: () => places,
        getYears: () => (Array.isArray(myProject.jaarfotos) ? myProject.jaarfotos : []),
        hasMap: () => Boolean(window.OgKaart && myProject.kaart),
        buildMap: (tiles) => window.OgKaart.build(tiles, myProject.kaart),
        open: () => { quizResume = !video.paused; video.pause(); openModal(quizModal); },
        close: () => closeModal(quizModal),
      }
    );
  }

  $('aboutButton').addEventListener('click', () => openModal(aboutModal));
  $('closeAbout').addEventListener('click', () => closeModal(aboutModal));
  $('startButton').addEventListener('click', () => {
    closeModal(welcomeModal);
    if (video.paused && stoppedAt < 0) resume();
  });
  // Op de melding sluit een tik naast het venster niets: die tik is bij een aanraakscherm snel per ongeluk gedaan
  modals.forEach((modal) => modal.addEventListener('click', (event) => {
    if (event.target === modal && modal !== noticeModal) closeModal(modal);
  }));
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (notice) { finishNotice('gesloten'); return; }
    modals.forEach((m) => { if (!m.hidden) closeModal(m); });
  });

  /* ---------- Zoom en slepen op de film ---------- */
  const stage = app.querySelector('.stage');
  const ZOOM_MAX = 3;
  const DOUBLE_TAP_ZOOM = 2;
  let zoomLevel = 1;
  let panX = 0;
  let panY = 0;

  function applyZoom() {
    const maxX = ((zoomLevel - 1) * stage.clientWidth) / 2;
    const maxY = ((zoomLevel - 1) * stage.clientHeight) / 2;
    panX = Math.max(-maxX, Math.min(maxX, panX));
    panY = Math.max(-maxY, Math.min(maxY, panY));
    video.style.transform = zoomLevel === 1 ? '' : `translate(${panX}px, ${panY}px) scale(${zoomLevel})`;
    stage.classList.toggle('is-zoomed', zoomLevel > 1);
    $('zoomStatus').textContent = `Zoom ${zoomLevel} keer`;
  }
  function setZoom(level) {
    zoomLevel = Math.max(1, Math.min(ZOOM_MAX, Math.round(level * 10) / 10));
    if (zoomLevel === 1) { panX = 0; panY = 0; }
    applyZoom();
  }

  // Eén vinger: door de film bladeren (of verschuiven als er is ingezoomd). Twee vingers: knijpen om te zoomen.
  // Dubbel tikken zoomt ook in en weer uit (voor wie niet kan knijpen).
  const pointers = new Map();
  const pointerStarts = new Map();
  let drag = null;
  let pinch = null;
  const distance = () => { const [a, b] = [...pointers.values()]; return Math.hypot(a.x - b.x, a.y - b.y); };
  const beginDrag = (p) => { drag = { mode: zoomLevel > 1 ? 'pan' : 'scrub', x: p.x, y: p.y, time: video.currentTime, panX, panY }; };

  stage.addEventListener('pointerdown', (event) => {
    if (event.target.closest('button, a')) return;
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    pointerStarts.set(event.pointerId, { x: event.clientX, y: event.clientY, time: event.timeStamp });
    try { stage.setPointerCapture(event.pointerId); } catch (error) { /* aanwijzer niet meer actief */ }
    if (pointers.size === 2) { pinch = { distance: distance(), level: zoomLevel }; drag = null; }
    else if (pointers.size === 1) beginDrag(pointers.get(event.pointerId));
  });
  stage.addEventListener('pointermove', (event) => {
    if (!pointers.has(event.pointerId)) return;
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    if (pinch && pointers.size === 2) { setZoom(pinch.level * (distance() / pinch.distance)); return; }
    if (!drag) return;
    const dx = event.clientX - drag.x;
    const dy = event.clientY - drag.y;
    if (drag.mode === 'pan') { panX = drag.panX + dx; panY = drag.panY + dy; applyZoom(); }
    else if (video.duration) video.currentTime = Math.max(0, Math.min(video.duration, drag.time - (dx / stage.clientWidth) * video.duration));
  });
  let lastTap = null;
  stage.addEventListener('pointerup', (event) => {
    const start = pointerStarts.get(event.pointerId);
    pointerStarts.delete(event.pointerId);
    if (!start || pointers.size > 1) { lastTap = null; return; }
    const moved = Math.hypot(event.clientX - start.x, event.clientY - start.y);
    if (moved > 12 || event.timeStamp - start.time > 300) { lastTap = null; return; }
    if (lastTap && event.timeStamp - lastTap.time < 400 && Math.hypot(event.clientX - lastTap.x, event.clientY - lastTap.y) < 48) {
      setZoom(zoomLevel > 1 ? 1 : DOUBLE_TAP_ZOOM);
      lastTap = null;
    } else {
      lastTap = { x: event.clientX, y: event.clientY, time: event.timeStamp };
    }
  });
  ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((name) => {
    stage.addEventListener(name, (event) => {
      pointers.delete(event.pointerId);
      if (pointers.size < 2) pinch = null;
      drag = null;
      if (pointers.size === 1) beginDrag([...pointers.values()][0]);
    });
  });
  applyZoom();

  /* ---------- Terug naar de film als niemand het scherm aanraakt (digibord/televisie) ---------- */
  let idleTimer = null;
  function backToFilm() {
    if (!notice) {
      [aboutModal, quizModal].forEach((m) => { if (!m.hidden) closeModal(m); });
      setZoom(1);
      if (video.paused && stoppedAt < 0 && welcomeModal.hidden) resume();
    }
    scheduleIdle();
  }
  function scheduleIdle() {
    clearTimeout(idleTimer);
    const seconds = Number(settings.terug_naar_film) || 0;
    if (seconds > 0) idleTimer = setTimeout(backToFilm, seconds * 1000);
  }
  ['pointerdown', 'keydown'].forEach((name) => document.addEventListener(name, scheduleIdle, true));

  if (window.OgKaart && myProject.kaart) window.OgKaart.build($('mapTiles'), myProject.kaart);
  loadContent();
})();
