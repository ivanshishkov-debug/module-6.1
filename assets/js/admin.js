jQuery(function ($) {
  const fmt = (s) => Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0');

  // Moment in de film kiezen met de voorbeeldspeler
  const vid = document.getElementById('og-voorbeeld');
  const tijd = $('#og_tijd');
  function toonTijd() { $('#og-tijd-tekst').text('= ' + fmt(parseFloat(tijd.val()) || 0)); }
  if (tijd.length) {
    tijd.on('input', toonTijd);
    toonTijd();
    $('#og-neem-tijd').on('click', function (e) {
      e.preventDefault();
      if (!vid) return;
      tijd.val(vid.currentTime.toFixed(1));
      toonTijd();
    });
    $('#og-ga-naar-tijd').on('click', function (e) {
      e.preventDefault();
      if (vid) vid.currentTime = parseFloat(tijd.val()) || 0;
    });
  }

  // Plek op de kaart kiezen door te klikken
  const kaart = document.getElementById('og-kaart');
  if (kaart) {
    if (window.OgKaart && window.ogKaartConfig) window.OgKaart.build(document.getElementById('og-kaart-tiles'), window.ogKaartConfig);
    const punt = $('#og-punt'), xi = $('#og_x'), yi = $('#og_y');
    const klem = (v) => Math.min(100, Math.max(0, Math.round(v)));
    const zet = () => punt.css({ left: xi.val() + '%', top: yi.val() + '%' });
    $(kaart).on('click', function (e) {
      const r = kaart.getBoundingClientRect();
      xi.val(klem(((e.clientX - r.left) / r.width) * 100));
      yi.val(klem(((e.clientY - r.top) / r.height) * 100));
      zet();
    });
    xi.add(yi).on('input', zet);
    zet();
  }

  // Foto's kiezen, verwijderen en slepen
  const lijst = $('#og-fotos-lijst'), veld = $('#og_beelden');
  if (lijst.length) {
    const sync = () => veld.val(lijst.children('li').map(function () { return $(this).attr('data-id'); }).get().join(','));
    lijst.sortable({ update: sync });
    lijst.on('click', '.og-weg', function (e) { e.preventDefault(); $(this).closest('li').remove(); sync(); });
    $('#og-kies-fotos').on('click', function (e) {
      e.preventDefault();
      const frame = wp.media({ title: "Kies foto's", button: { text: 'Toevoegen' }, multiple: 'add', library: { type: 'image' } });
      frame.on('select', function () {
        frame.state().get('selection').each(function (a) {
          const d = a.toJSON();
          if (lijst.find('li[data-id="' + d.id + '"]').length) return;
          const src = d.sizes && d.sizes.thumbnail ? d.sizes.thumbnail.url : d.url;
          const li = $('<li>').attr('data-id', d.id);
          li.append($('<img>').attr({ src: src, alt: '' }));
          li.append($('<a>').attr({ href: d.editLink || '#', target: '_blank', rel: 'noopener' }).text('Foto aanpassen'));
          li.append($('<button>').attr('type', 'button').addClass('button-link og-weg').text('Verwijderen'));
          lijst.append(li);
        });
        sync();
      });
      frame.open();
    });
  }

  // Quizfoto kiezen (één foto)
  const quizVeld = $('#og_quizfoto');
  if (quizVeld.length) {
    $('#og-quiz-kies').on('click', function (e) {
      e.preventDefault();
      const frame = wp.media({ title: 'Kies de quizfoto', button: { text: 'Gebruiken' }, multiple: false, library: { type: 'image' } });
      frame.on('select', function () {
        const d = frame.state().get('selection').first().toJSON();
        quizVeld.val(d.id);
        $('#og-quiz-preview').attr('src', (d.sizes && d.sizes.medium ? d.sizes.medium.url : d.url)).show();
        $('#og-quiz-weg').show();
      });
      frame.open();
    });
    $('#og-quiz-weg').on('click', function (e) {
      e.preventDefault();
      quizVeld.val('');
      $('#og-quiz-preview').hide().attr('src', '');
      $(this).hide();
    });
  }

  // Bestand kiezen op de instellingenpagina
  $('.og-kies').on('click', function (e) {
    e.preventDefault();
    const doel = $($(this).data('doel'));
    const frame = wp.media({ title: 'Kies een bestand', multiple: false, library: { type: $(this).data('type') } });
    frame.on('select', () => doel.val(frame.state().get('selection').first().toJSON().url));
    frame.open();
  });
});
