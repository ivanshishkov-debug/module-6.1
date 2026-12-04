/*
 * Quest "Herken de plek": acht vragen over de plekken langs de Oudegracht, in drie soorten:
 *   foto   een zwart-witfoto: waar is deze genomen? (bij het goede antwoord krijgt de foto kleur)
 *   tekst  een omschrijving zonder de naam: welke plek is dit?
 *   kaart  een rode stip op de kaart: welke plek is dit?
 *   jaar   een zwart-witbeeld: is dit uit de film van 1929 of uit de vaart van 2026?
 * - createQuiz(): de spellogica (vragen, antwoorden, punten), los te testen
 * - mount(): koppelt de logica aan het venster in de pagina
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory();
  else root.OgQuiz = factory();
})(typeof window !== 'undefined' ? window : globalThis, function () {
  'use strict';

  const PHOTO_ALT = 'Foto van een plek langs de Oudegracht';
  const YEAR_ALT = 'Zwart-witbeeld van de Oudegracht, gezien vanaf het water';
  const YEARS = ['1929', '2026'];
  const TYPES = ['foto', 'tekst', 'kaart'];
  const QUESTION = {
    foto: 'Waar is deze foto genomen?',
    tekst: 'Welke plek wordt hier beschreven?',
    kaart: 'Welke plek is het rode stipje op de kaart?',
    jaar: 'Is dit beeld uit 1929 of uit 2026?',
  };

  const clean = (text) => String(text || '').replace(/\s+/g, ' ').trim();

  // Quizfoto van de plek; bestaat die niet, dan de eerste archieffoto
  const photoOf = (place) => (place && (place.quizfoto || (place.beelden && place.beelden[0]))) || null;
  const hasClue = (place) => clean(place && place.tekst).length >= 40;
  const hasPosition = (place) => place && Number.isFinite(Number(place.x)) && Number.isFinite(Number(place.y));

  function eligibleTypes(place, withMap) {
    return TYPES.filter((type) => (type === 'foto' && photoOf(place))
      || (type === 'tekst' && hasClue(place))
      || (type === 'kaart' && withMap && hasPosition(place)));
  }

  function shuffle(list, rnd) {
    const a = list.slice();
    for (let i = a.length - 1; i > 0; i -= 1) {
      const j = Math.floor(rnd() * (i + 1));
      [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
  }

  // Haalt de naam van de plek uit een tekst, zodat de omschrijving het antwoord niet verklapt
  function maskName(text, titel) {
    let out = clean(text);
    const words = String(titel || '').split(/[\s/()\-,.]+/).filter((w) => w.length >= 5);
    words.forEach((word) => {
      const stem = word.slice(0, 5).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      out = out.replace(new RegExp(`\\b${stem}\\w*`, 'gi'), '…');
    });
    return out;
  }

  // De eerste zinnen van een tekst, ongeveer 90 tekens
  function firstSentences(text) {
    const sentences = clean(text).match(/[^.!?]+[.!?]+(\s|$)/g) || [clean(text)];
    let out = '';
    for (let i = 0; i < sentences.length && out.length < 90; i += 1) out += (out ? ' ' : '') + sentences[i].trim();
    return out.length > 230 ? `${out.slice(0, 227).trimEnd()}…` : out;
  }

  const clueOf = (place) => firstSentences(maskName(place.tekst, place.titel));
  const fullClueOf = (place) => firstSentences(place.tekst);

  // Vragen "1929 of 2026?" uit de lijst met zwart-witbeelden
  function yearQuestions(images, count, rnd) {
    const usable = (images || []).filter((img) => img && img.url && YEARS.includes(String(img.jaar)));
    return shuffle(usable, rnd).slice(0, count).map((img) => ({
      type: 'jaar',
      place: null,
      photo: img,
      clue: '',
      options: YEARS.map((jaar) => ({ label: '', titel: jaar, correct: jaar === String(img.jaar) })),
    }));
  }

  function buildQuestions(places, options) {
    const { rnd = Math.random, count = 8, optionCount = 3, map = true, years = [], yearCount = 2 } = options || {};
    const named = (places || []).filter((p) => p && p.titel);
    if (named.length < 2) return [];
    const used = { foto: 0, tekst: 0, kaart: 0 };
    const placeQuestions = shuffle(named.filter((p) => eligibleTypes(p, map).length), rnd).slice(0, count).map((place) => {
      const type = eligibleTypes(place, map).sort((a, b) => used[a] - used[b])[0];
      used[type] += 1;
      const wrong = shuffle(named.filter((p) => p !== place && p.titel !== place.titel), rnd)
        .slice(0, Math.max(1, Math.min(optionCount, named.length) - 1));
      return {
        type,
        place,
        photo: photoOf(place),
        clue: type === 'tekst' ? clueOf(place) : '',
        options: shuffle([place, ...wrong], rnd).map((p) => ({ label: p.label || '', titel: p.titel, correct: p === place })),
      };
    });
    // de jaarvragen komen verspreid tussen de andere vragen, nooit als eerste
    const list = placeQuestions.slice();
    yearQuestions(years, yearCount, rnd).forEach((question, i, all) => {
      const at = Math.round(((i + 1) * list.length) / (all.length + 1)) + i;
      list.splice(Math.max(1, at), 0, question);
    });
    return list;
  }

  function createQuiz(places, options) {
    let questions = buildQuestions(places, options);
    let index = 0;
    let score = 0;
    let tried = new Set();
    let solved = false;
    let results = [];
    return {
      hasQuestions: () => questions.length > 0,
      total: () => questions.length,
      index: () => index,
      score: () => score,
      results: () => results.slice(),
      current: () => questions[index] || null,
      isSolved: () => solved,
      isFinished: () => index >= questions.length,
      // Een fout antwoord mag je opnieuw proberen; alleen een goed antwoord in één keer telt als punt
      answer(optionIndex) {
        const question = questions[index];
        if (!question || solved || tried.has(optionIndex) || !question.options[optionIndex]) return null;
        tried.add(optionIndex);
        const correct = question.options[optionIndex].correct;
        const firstTry = tried.size === 1;
        if (correct) { solved = true; if (firstTry) score += 1; results.push(firstTry ? 'goed' : 'tweede'); }
        return { correct, firstTry, solved, correctTitle: question.place ? question.place.titel : question.photo.jaar };
      },
      next() {
        if (!solved) return false;
        index += 1; tried = new Set(); solved = false;
        return true;
      },
      restart() { questions = buildQuestions(places, options); index = 0; score = 0; tried = new Set(); solved = false; results = []; },
    };
  }

  // Titel en bericht bij het eindresultaat
  function rank(score, total) {
    if (!total) return { sterren: 0, titel: '', bericht: 'Er zijn nog geen quizvragen. Voeg quizfoto\'s of plekken toe in het beheer.' };
    const ratio = score / total;
    if (ratio >= 0.85) return { sterren: 3, titel: 'Archiefmeester', bericht: 'Fantastisch! Je kent de Oudegracht door en door.' };
    if (ratio >= 0.55) return { sterren: 2, titel: 'Ervaren onderzoeker', bericht: 'Goed gedaan! Je kent de Oudegracht al best goed.' };
    if (ratio >= 0.25) return { sterren: 1, titel: 'Beginnend onderzoeker', bericht: 'Een mooie start. Kijk nog eens rond langs de plekken en probeer het opnieuw.' };
    return { sterren: 0, titel: 'Nieuwsgierige bezoeker', bericht: 'Bekijk de film nog eens en probeer het daarna opnieuw. Je leert elke keer meer.' };
  }

  /* ---------- Koppeling met de pagina ---------- */
  function mount(ids, api) {
    const $ = (id) => document.getElementById(id);
    const el = {};
    Object.keys(ids).forEach((k) => { el[k] = $(ids[k]); });
    if (!el.modal || !el.openButton) return null;
    let quiz = null;
    let mapReady = false;
    const show = (node, on) => { node.hidden = !on; };
    const withMap = () => Boolean(api.hasMap && api.hasMap());

    function renderQuestion() {
      const question = quiz.current();
      show(el.body, true);
      show(el.result, false);
      el.progress.textContent = `Vraag ${quiz.index() + 1} van ${quiz.total()}`;
      el.points.textContent = `Punten: ${quiz.score()}`;
      el.bar.style.width = `${(quiz.index() / quiz.total()) * 100}%`;
      el.question.textContent = QUESTION[question.type];
      el.feedback.textContent = '';
      show(el.next, false);

      // beeld: foto, omschrijving of kaart
      show(el.photoBox, question.type === 'foto' || question.type === 'jaar');
      show(el.clueBox, question.type === 'tekst');
      show(el.mapBox, question.type === 'kaart');
      show(el.caption, false);
      el.caption.textContent = '';
      if (question.type === 'foto') {
        el.image.src = question.photo.url;
        el.image.alt = PHOTO_ALT;          // de echte beschrijving verraadt de plek en volgt pas na het goede antwoord
        el.image.className = 'quiz-image is-colour';
      } else if (question.type === 'jaar') {
        el.image.src = question.photo.url;
        el.image.alt = YEAR_ALT;
        el.image.className = 'quiz-image';
      } else if (question.type === 'tekst') {
        el.clue.textContent = question.clue;
      } else {
        if (!mapReady) { api.buildMap(el.tiles); mapReady = true; }
        el.pin.style.left = `${question.place.x}%`;
        el.pin.style.top = `${question.place.y}%`;
        el.pinLabel.textContent = '';
        const y = Number(question.place.y);
        const deel = y > 66 ? 'zuidelijke' : (y < 34 ? 'noordelijke' : 'middelste');
        el.mapBox.setAttribute('aria-label', `Kaart van de Oudegracht. Het rode stipje ligt in het ${deel} deel van de route.`);
      }

      el.options.replaceChildren();
      question.options.forEach((option, i) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'quiz-option';
        button.textContent = option.titel;
        button.addEventListener('click', () => choose(i, button));
        el.options.appendChild(button);
      });
    }

    function choose(i, button) {
      const result = quiz.answer(i);
      if (!result) return;
      const question = quiz.current();
      if (result.correct) {
        button.classList.add('is-correct');
        button.textContent = `✓ ${question.options[i].titel}`;
        el.feedback.textContent = question.type === 'jaar'
          ? `${result.firstTry ? 'Goed!' : 'Juist:'} ${question.photo.uitleg || `Dit beeld is uit ${result.correctTitle}.`}`
          : (result.firstTry ? `Goed! Dit is ${result.correctTitle}.` : `Juist: dit is ${result.correctTitle}.`);
        el.points.textContent = `Punten: ${quiz.score()}`;
        if (question.type === 'foto') {
          el.image.alt = question.photo.alt || `Foto van ${result.correctTitle}`;
          if (question.photo.bijschrift) { el.caption.textContent = question.photo.bijschrift; show(el.caption, true); }
        } else if (question.type === 'jaar') {
          if (question.photo.kleur) el.image.src = question.photo.kleur;   // het origineel in kleur (2026) of sepia (1929)
          el.image.alt = question.photo.alt || YEAR_ALT;
          el.caption.textContent = question.photo.bijschrift || '';
          show(el.caption, Boolean(question.photo.bijschrift));
        } else if (question.type === 'tekst') {
          el.clue.textContent = fullClueOf(question.place);
        } else {
          el.pinLabel.textContent = question.place.label || '';
        }
        el.options.querySelectorAll('.quiz-option').forEach((b) => b.setAttribute('aria-disabled', 'true'));
        el.next.textContent = quiz.index() + 1 >= quiz.total() ? 'Bekijk resultaat' : 'Volgende';
        show(el.next, true);
        el.next.focus();
      } else {
        button.classList.add('is-wrong');
        button.setAttribute('aria-disabled', 'true');
        button.textContent = `✗ ${question.options[i].titel}`;
        el.feedback.textContent = 'Dat is niet juist. Probeer het nog eens.';
      }
    }

    function renderResult() {
      show(el.body, false);
      show(el.result, true);
      el.progress.textContent = 'Klaar';
      el.bar.style.width = '100%';
      const total = quiz.total();
      const r = rank(quiz.score(), total);
      el.score.textContent = total ? `Je hebt ${quiz.score()} van ${total} goed.` : '';
      el.rank.textContent = r.titel;
      el.stars.textContent = total ? '★'.repeat(r.sterren) + '☆'.repeat(3 - r.sterren) : '';
      el.message.textContent = r.bericht;
      show(el.again, total > 0);
      (total ? el.again : el.closeResult).focus();
    }

    function render() {
      if (!quiz.hasQuestions() || quiz.isFinished()) renderResult();
      else { renderQuestion(); const first = el.options.querySelector('button'); if (first) first.focus(); }
    }

    function start() {
      quiz = createQuiz(api.getPlaces(), { map: withMap(), years: api.getYears ? api.getYears() : [] });
      render();
      api.open();
    }

    el.openButton.addEventListener('click', start);
    el.closeButton.addEventListener('click', () => api.close());
    el.closeResult.addEventListener('click', () => api.close());
    el.again.addEventListener('click', () => { quiz.restart(); render(); });
    el.next.addEventListener('click', () => { quiz.next(); render(); });
    return { start };
  }

  return { buildQuestions, createQuiz, rank, maskName, clueOf, mount, PHOTO_ALT, YEAR_ALT, TYPES };
});
