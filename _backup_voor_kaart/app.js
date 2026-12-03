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
  let zoom = 1;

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
  const REPORT_KEY = 'og_rapport';
  let notice = null;
  let report = [];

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
    addToReport({
      tijdstip: done.startedAt.toISOString(),
      label: labelOf(done.place, done.index),
      titel: done.place.titel || '',
      tekst: done.place.tekst || '',
      getoondMs: Math.round(Math.min(done.shown, done.total)),
      pauzeMs: Math.round(done.paused),
      pauzes: done.pauses,
      resultaat: result,
    });
    closeModal(noticeModal);
    noticePhotos.replaceChildren();
    if (resumeFilm) {
      resumedFrom = done.index;
      resume();
    }
  }

  /* ---------- Rapport ---------- */
  const RESULT_LABEL = { afgelopen: 'Tijd om', gelezen: 'Gelezen', gesloten: 'Gesloten', onderbroken: 'Onderbroken' };
  const seconds = (ms) => `${(ms / 1000).toFixed(1).replace('.', ',')} s`;

  function loadReport() {
    try {
      const saved = JSON.parse(sessionStorage.getItem(REPORT_KEY) || '[]');
      report = Array.isArray(saved) ? saved : [];
    } catch (error) { report = []; }
  }
  function saveReport() {
    try { sessionStorage.setItem(REPORT_KEY, JSON.stringify(report)); } catch (error) { /* geen opslag: rapport blijft in het geheugen */ }
  }
  function addToReport(entry) {
    report.push(entry);
    saveReport();
    if (!$('reportModal').hidden) renderReport();
  }

  function renderReport() {
    const body = $('reportBody');
    body.replaceChildren();
    report.forEach((row, n) => {
      const tr = document.createElement('tr');
      const cell = (text, className) => {
        const td = document.createElement('td');
        td.textContent = text;
        if (className) td.className = className;
        tr.appendChild(td);
        return td;
      };
      cell(String(n + 1));
      cell(new Date(row.tijdstip).toLocaleTimeString('nl-NL'));
      const place = cell(`${row.label}. ${row.titel}`, 'report-place');
      if (row.tekst) {
        const excerpt = document.createElement('small');
        excerpt.textContent = row.tekst.length > 90 ? `${row.tekst.slice(0, 90)}…` : row.tekst;
        place.appendChild(document.createElement('br'));
        place.appendChild(excerpt);
      }
      cell(seconds(row.getoondMs), 'num');
      cell(row.pauzes ? `${seconds(row.pauzeMs)} (${row.pauzes}×)` : '–', 'num');
      cell(RESULT_LABEL[row.resultaat] || row.resultaat);
      body.appendChild(tr);
    });
    const shown = report.reduce((sum, row) => sum + row.getoondMs, 0);
    const paused = report.reduce((sum, row) => sum + row.pauzeMs, 0);
    $('reportSummary').textContent = report.length
      ? `${report.length} meldingen getoond. In beeld: ${seconds(shown)}. Op pauze: ${seconds(paused)} (niet meegeteld bij de getoonde tijd).`
      : 'Er zijn nog geen meldingen getoond.';
    $('reportCsv').disabled = $('reportClear').disabled = report.length === 0;
  }

  function downloadCsv() {
    const q = (value) => `"${String(value).replace(/"/g, '""')}"`;
    const lines = [['nr', 'tijdstip', 'plek', 'titel', 'tekst', 'getoond_s', 'pauze_s', 'aantal_pauzes', 'resultaat'].join(';')];
    report.forEach((row, n) => lines.push([
      n + 1, q(row.tijdstip), q(row.label), q(row.titel), q(row.tekst),
      (row.getoondMs / 1000).toFixed(1), (row.pauzeMs / 1000).toFixed(1), row.pauzes, q(row.resultaat),
    ].join(';')));
    const blob = new Blob([`\uFEFF${lines.join('\r\n')}`], { type: 'text/csv;charset=utf-8' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'rapport-oudegracht.csv';
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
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

  function setZoom(value) {
    zoom = Math.max(1, Math.min(1.8, Math.round(value * 10) / 10));
    $('mapCanvas').style.transform = `scale(${zoom})`;
    $('mapScale').textContent = `${Math.round(zoom * 100)}%`;
    $('zoomIn').disabled = zoom >= 1.8;
    $('zoomOut').disabled = zoom <= 1;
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
  $('zoomIn').addEventListener('click', () => setZoom(zoom + 0.2));
  $('zoomOut').addEventListener('click', () => setZoom(zoom - 0.2));
  setZoom(1);

  $('noticePause').addEventListener('click', () => setNoticePaused(!(notice && notice.isPaused)));
  $('noticeDone').addEventListener('click', () => finishNotice('gelezen'));
  $('reportButton').addEventListener('click', () => { renderReport(); openModal($('reportModal')); });
  $('closeReport').addEventListener('click', () => closeModal($('reportModal')));
  $('reportCsv').addEventListener('click', downloadCsv);
  $('reportClear').addEventListener('click', () => {
    if (!window.confirm('Het rapport wissen?')) return;
    report = [];
    saveReport();
    renderReport();
  });

  /* ---------- Dialogen ---------- */
  const aboutModal = $('aboutModal');
  const welcomeModal = $('welcomeModal');
  const reportModal = $('reportModal');
  const modals = [aboutModal, welcomeModal, noticeModal, reportModal];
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
    if (modals.every((m) => m.hidden)) background.forEach((el) => el && el.removeAttribute('inert'));
    if (lastFocus && document.contains(lastFocus) && lastFocus.focus) lastFocus.focus();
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

  /* ---------- Slepen met je vinger door de film ---------- */
  let pointerStart = null;
  let timeStart = 0;
  const viewer = app.querySelector('.viewer');
  viewer.addEventListener('pointerdown', (event) => {
    if (event.target.closest('button, a, .map-panel, .place-images')) return;
    pointerStart = event.clientX;
    timeStart = video.currentTime;
    viewer.setPointerCapture(event.pointerId);
  });
  viewer.addEventListener('pointermove', (event) => {
    if (pointerStart === null || !video.duration) return;
    const delta = (event.clientX - pointerStart) / viewer.clientWidth;
    video.currentTime = Math.max(0, Math.min(video.duration, timeStart - delta * video.duration));
  });
  ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((name) => {
    viewer.addEventListener(name, () => { pointerStart = null; });
  });

  loadReport();
  loadContent();
})();
