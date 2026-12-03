/*
 * Kaart van de Oudegracht: een vaste kaartweergave van OpenStreetMap-tegels (geen zoomknoppen).
 * Plekken staan als percentages (links/boven) op deze weergave, dus de kaart en de plekken
 * blijven altijd op elkaar passen, ook in het beheer.
 */
(function (root) {
  'use strict';

  const TILE = 256;

  // Web Mercator: lengte-/breedtegraad naar pixels op dit zoomniveau
  function world(lat, lng, zoom) {
    const n = TILE * Math.pow(2, zoom);
    const s = Math.sin((lat * Math.PI) / 180);
    return { x: ((lng + 180) / 360) * n, y: (0.5 - Math.log((1 + s) / (1 - s)) / (4 * Math.PI)) * n };
  }

  function build(container, cfg) {
    if (!container || !cfg) return;
    const a = world(cfg.north, cfg.west, cfg.zoom);
    const b = world(cfg.south, cfg.east, cfg.zoom);
    const w = b.x - a.x;
    const h = b.y - a.y;
    const holder = container.closest('.mini-map, .og-kaart') || container.parentElement;
    container.replaceChildren();
    if (holder) holder.classList.remove('is-offline');

    let total = 0;
    let loaded = 0;
    let failed = 0;
    for (let ty = Math.floor(a.y / TILE); ty <= Math.floor((b.y - 0.001) / TILE); ty += 1) {
      for (let tx = Math.floor(a.x / TILE); tx <= Math.floor((b.x - 0.001) / TILE); tx += 1) {
        total += 1;
        const img = new Image();
        img.alt = '';
        img.decoding = 'async';
        img.draggable = false;
        img.style.left = `${((tx * TILE - a.x) / w) * 100}%`;
        img.style.top = `${((ty * TILE - a.y) / h) * 100}%`;
        img.style.width = `${(TILE / w) * 100}%`;
        img.style.height = `${(TILE / h) * 100}%`;
        img.addEventListener('load', () => { loaded += 1; });
        img.addEventListener('error', () => {
          failed += 1;
          if (holder && failed === total && loaded === 0) holder.classList.add('is-offline');
        });
        img.src = cfg.url.replace('{z}', cfg.zoom).replace('{x}', tx).replace('{y}', ty);
        container.appendChild(img);
      }
    }
  }

  root.OgKaart = { build, world };
})(window);
