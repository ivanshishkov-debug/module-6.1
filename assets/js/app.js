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
  const imageHost = $('placeImages');

  let places = [];
  let settings = {};
  let activeIndex = -1;   // plek waarvan de tekst getoond wordt
  let stoppedAt = -1;     // plek waar de film nu stilstaat (-1 = niet gestopt)
  let imagesKey = '';     // welke foto's er nu getoond worden
  let lastTime = 0;
  let autoTimer = null;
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
  function showPlace(index, stopped) {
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
    renderImages(stopped ? index : -1);
  }

  function renderImages(index) {
    const key = String(index);
    if (key === imagesKey) return;
    imagesKey = key;
    imageHost.classList.remove('is-visible');
    imageHost.replaceChildren();
    if (index < 0) return;
    const place = places[index];
    (place.beelden || []).forEach((image, n) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'place-image';
      button.setAttribute('aria-label', `Vergroot foto ${n + 1}: ${image.alt || place.titel}`);
      const img = document.createElement('img');
      img.src = image.url;
      img.alt = '';
      button.appendChild(img);
      button.addEventListener('click', () => openImage(place, image));
      imageHost.appendChild(button);
    });
    if (imageHost.children.length) requestAnimationFrame(() => imageHost.classList.add('is-visible'));
  }

  function openImage(place, image) {
    $('imageModalTitle').textContent = place.titel;
    const img = $('imageModalImg');
    img.src = image.url;
    img.alt = image.alt || place.titel;
    $('imageModalCaption').textContent = image.bijschrift || '';
    openModal($('imageModal'));
  }

  /* ---------- Stoppen en verder gaan ---------- */
  function anyModalOpen() { return modals.some((m) => !m.hidden); }

  function scheduleAutoResume() {
    clearTimeout(autoTimer);
    const seconds = Number(settings.auto_verder) || 0;
    if (seconds <= 0 || stoppedAt < 0) return;
    autoTimer = setTimeout(() => {
      if (anyModalOpen()) scheduleAutoResume();
      else resume();
    }, seconds * 1000);
  }

  function stopAt(index) {
    stoppedAt = index;
    video.pause();
    showPlace(index, true);
    updatePlaybackState();
    scheduleAutoResume();
  }

  function resume() {
    clearTimeout(autoTimer);
    video.play().catch(() => updatePlaybackState());
  }

  function leaveStop() {
    stoppedAt = -1;
    clearTimeout(autoTimer);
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
        if (p.pauze && p.tijd > 0.5 && lastTime < p.tijd && now >= p.tijd) {
          lastTime = now;
          stopAt(i);
          return;
        }
      }
    }

    // Vooruit- of terugspoelen: de stop vervalt
    if (stoppedAt >= 0 && Math.abs(now - places[stoppedAt].tijd) > 1.5) leaveStop();

    if (stoppedAt < 0) {
      let index = 0;
      places.forEach((p, i) => { if (now >= p.tijd) index = i; });
      showPlace(index, false);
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
      marker.textContent = labelOf(place, index);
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
      if (places.length) showPlace(0, false);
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
    if (stoppedAt >= 0) { leaveStop(); showPlace(activeIndex, false); }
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

  // Wie het scherm aanraakt, krijgt meer tijd voordat de film vanzelf verder gaat
  app.addEventListener('pointerdown', () => { if (stoppedAt >= 0) scheduleAutoResume(); });
  app.addEventListener('keydown', () => { if (stoppedAt >= 0) scheduleAutoResume(); });

  /* ---------- Dialogen ---------- */
  const aboutModal = $('aboutModal');
  const welcomeModal = $('welcomeModal');
  const imageModal = $('imageModal');
  const modals = [aboutModal, welcomeModal, imageModal];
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
  $('closeImage').addEventListener('click', () => closeModal(imageModal));
  $('startButton').addEventListener('click', () => {
    closeModal(welcomeModal);
    if (video.paused && stoppedAt < 0) resume();
  });
  modals.forEach((modal) => modal.addEventListener('click', (event) => {
    if (event.target === modal) closeModal(modal);
  }));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') modals.forEach((m) => { if (!m.hidden) closeModal(m); });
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

  loadContent();
})();
