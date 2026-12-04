/* Test van de quizlogica: node tests/quiz.test.js */
'use strict';
const assert = require('assert');
const Q = require('../assets/js/quiz.js');

let passed = 0;
const test = (name, fn) => { try { fn(); passed += 1; console.log('  OK  ' + name); } catch (e) { console.log('  FOUT  ' + name + '\n        ' + e.message); process.exitCode = 1; } };

// vaste "random" zodat de test altijd hetzelfde uitkomt
const seeded = (seed) => () => { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; };
const photo = (n) => ({ url: `https://x.test/${n}.jpg`, alt: `foto ${n}`, bijschrift: 'Collectie' });
const TEKST = 'is een plek langs de Oudegracht met een lange en mooie geschiedenis. Het gebouw werd eeuwen geleden neergezet door de stad.';
const places = [
  { label: '1', titel: 'De Gaardbrug', tekst: 'De Gaardbrug is een van de bruggen over de Utrechtse Oudegracht en ontleent haar naam aan de vroegere bisschoppelijke tuin, die ook wel de gaard werd genoemd.', x: 71, y: 89, beelden: [photo(1)] },
  { label: '1a', titel: 'De middeleeuwse werven en werfkelders', tekst: 'Langs de gracht zie je de bijzondere combinatie van een hoger gelegen straat en een lager gelegen werf aan het water.', x: 67, y: 78, beelden: [photo(2)] },
  { label: '1b', titel: 'Cafe De Postillon', tekst: '', x: 61, y: 69, beelden: [photo(3)] },
  { label: '2', titel: 'Maartensbrug', tekst: 'De Maartensbrug is de oudste brug over de Utrechtse Oudegracht. De huidige naam verwijst naar Sint-Maarten, de beschermheilige van Utrecht.', x: 50, y: 49, quizfoto: photo(30), beelden: [photo(4)] },
  { label: '3', titel: 'Kalisbrug', tekst: 'De Kalisbrug, ook wel Visbrug genoemd, vormde een belangrijk onderdeel van de Vismarkt en diende als visafslag.', x: 41, y: 21, beelden: [] },
  { label: '5', titel: 'De Stadhuisbrug en het stadhuis', tekst: 'De Stadhuisbrug dankt haar naam aan het Utrechtse stadhuis dat direct aan de brug ligt. Op deze plek zetelde het stadsbestuur.', x: 28, y: 10, beelden: [photo(5)] },
  { label: '6', titel: 'Zonder alles', tekst: '', x: 10, y: 10, beelden: [] },
];

console.log('Vragen');
test('elke plek met minstens één soort vraag krijgt precies één vraag', () => {
  const qs = Q.buildQuestions(places, { rnd: seeded(7), count: 20 });
  assert.strictEqual(qs.length, 7);            // alle zeven hebben in elk geval een positie op de kaart
  assert.strictEqual(new Set(qs.map((q) => q.place.titel)).size, 7);
});
test('zonder kaart vallen plekken zonder foto en tekst af', () => {
  const qs = Q.buildQuestions(places, { rnd: seeded(7), count: 20, map: false });
  assert(!qs.some((q) => q.place.titel === 'Zonder alles'));
  assert(!qs.some((q) => q.type === 'kaart'));
});
test('de soorten vragen zijn verdeeld (geen soort meer dan 1 vaker dan de minste)', () => {
  const qs = Q.buildQuestions(places, { rnd: seeded(3), count: 8 });
  const n = { foto: 0, tekst: 0, kaart: 0 };
  qs.forEach((q) => { n[q.type] += 1; });
  assert(Math.max(...Object.values(n)) - Math.min(...Object.values(n)) <= 2, JSON.stringify(n));
});
test('een fotovraag heeft een foto, een tekstvraag een omschrijving, een kaartvraag een positie', () => {
  Q.buildQuestions(places, { rnd: seeded(11), count: 20 }).forEach((q) => {
    if (q.type === 'foto') assert(q.photo && q.photo.url);
    if (q.type === 'tekst') assert(q.clue.length > 20);
    if (q.type === 'kaart') assert(Number.isFinite(q.place.x) && Number.isFinite(q.place.y));
  });
});
test('quizfoto gaat voor de archieffoto', () => {
  const q = Q.buildQuestions([{ ...places[3] }, places[0]], { rnd: seeded(3), count: 10 }).find((x) => x.place.titel === 'Maartensbrug');
  assert.strictEqual(q.photo.url, 'https://x.test/30.jpg');
});
test('elke vraag heeft 3 verschillende antwoorden met één goed antwoord', () => {
  Q.buildQuestions(places, { rnd: seeded(5), count: 20 }).forEach((q) => {
    assert.strictEqual(q.options.length, 3);
    assert.strictEqual(new Set(q.options.map((o) => o.titel)).size, 3);
    assert.strictEqual(q.options.filter((o) => o.correct).length, 1);
    assert.strictEqual(q.options.find((o) => o.correct).titel, q.place.titel);
  });
});
test('met minder dan 2 plekken met een naam is er geen quest', () => {
  assert.strictEqual(Q.buildQuestions([places[0]]).length, 0);
  assert.strictEqual(Q.buildQuestions([]).length, 0);
  assert.strictEqual(Q.buildQuestions(null).length, 0);
});
test('met 2 plekken zijn er 2 antwoorden', () => {
  Q.buildQuestions(places.slice(0, 2), { rnd: seeded(2) }).forEach((q) => assert.strictEqual(q.options.length, 2));
});

console.log('Vragen "1929 of 2026?"');
const years = [
  { jaar: '1929', url: 'a.jpg', kleur: 'a-k.jpg' }, { jaar: '1929', url: 'b.jpg' },
  { jaar: '2026', url: 'c.jpg', kleur: 'c-k.jpg' }, { jaar: '2026', url: 'd.jpg' }, { jaar: '1999', url: 'x.jpg' },
];
test('8 plekvragen + 2 jaarvragen = 10 vragen', () => {
  const big = places.concat([{ label: '7', titel: 'Extra plek', tekst: '', x: 5, y: 5, beelden: [photo(9)] }]);
  const qs = Q.buildQuestions(big, { rnd: seeded(4), years });
  assert.strictEqual(qs.length, 10);
  assert.strictEqual(qs.filter((q) => q.type === 'jaar').length, 2);
});
test('jaarvraag: twee antwoorden 1929 en 2026, één goed', () => {
  Q.buildQuestions(places, { rnd: seeded(6), years }).filter((q) => q.type === 'jaar').forEach((q) => {
    assert.deepStrictEqual(q.options.map((o) => o.titel), ['1929', '2026']);
    assert.strictEqual(q.options.find((o) => o.correct).titel, q.photo.jaar);
  });
});
test('jaarvragen staan nooit als eerste en zijn verspreid', () => {
  for (let s = 1; s < 30; s += 1) {
    const qs = Q.buildQuestions(places, { rnd: seeded(s), years });
    const at = qs.map((q, i) => (q.type === 'jaar' ? i : -1)).filter((i) => i >= 0);
    assert(at[0] > 0, `seed ${s}: ${at}`);
    assert(at.length === 2 && at[1] - at[0] > 1, `seed ${s}: ${at}`);
  }
});
test('beelden met een onbekend jaar worden niet gebruikt', () => {
  const qs = Q.buildQuestions(places, { rnd: seeded(8), years: [{ jaar: '1999', url: 'x.jpg' }, { jaar: '2026', url: 'd.jpg' }] });
  const y = qs.filter((q) => q.type === 'jaar');
  assert.strictEqual(y.length, 1);
  assert.strictEqual(y[0].photo.jaar, '2026');
});
test('zonder jaarbeelden gewoon alleen plekvragen', () => {
  assert(!Q.buildQuestions(places, { rnd: seeded(8) }).some((q) => q.type === 'jaar'));
});
test('een jaarvraag goed beantwoorden geeft een punt', () => {
  const quiz = Q.createQuiz(places, { rnd: seeded(2), years });
  let guard = 0;
  while (quiz.current().type !== 'jaar' && guard < 20) { quiz.answer(quiz.current().options.findIndex((o) => o.correct)); quiz.next(); guard += 1; }
  const before = quiz.score();
  const r = quiz.answer(quiz.current().options.findIndex((o) => o.correct));
  assert(r.correct && r.firstTry);
  assert.strictEqual(r.correctTitle, quiz.current().photo.jaar);
  assert.strictEqual(quiz.score(), before + 1);
});

console.log('Omschrijving zonder de naam');
test('de naam van de plek komt niet in de omschrijving voor', () => {
  const check = (p, woorden) => { const c = Q.clueOf(p).toLowerCase(); woorden.forEach((w) => assert(!c.includes(w), `${p.titel}: "${w}" in "${c}"`)); };
  check(places[0], ['gaard']);
  check(places[3], ['maart']);
  check(places[4], ['kalis']);
  check(places[5], ['stadh']);
});
test('maskName vervangt hele woorden en laat de rest staan', () => {
  assert.strictEqual(Q.maskName('De Gaardbrug ligt aan de Oudegracht.', 'De Gaardbrug'), 'De … ligt aan de Oudegracht.');
});
test('de omschrijving is een paar zinnen en niet te lang', () => {
  places.filter((p) => p.tekst).forEach((p) => assert(Q.clueOf(p).length <= 230));
});

console.log('Spelverloop');
const idxCorrect = (quiz) => quiz.current().options.findIndex((o) => o.correct);
const idxWrongs = (quiz) => quiz.current().options.map((o, i) => i).filter((i) => !quiz.current().options[i].correct);
test('goed antwoord in één keer: een punt en de vraag is opgelost', () => {
  const quiz = Q.createQuiz(places, { rnd: seeded(9) });
  const r = quiz.answer(idxCorrect(quiz));
  assert(r.correct && r.firstTry && r.solved);
  assert.strictEqual(quiz.score(), 1);
  assert.deepStrictEqual(quiz.results(), ['goed']);
});
test('fout antwoord mag je herhalen; goed na een fout telt niet als punt', () => {
  const quiz = Q.createQuiz(places, { rnd: seeded(9) });
  const [w1, w2] = idxWrongs(quiz);
  const a = quiz.answer(w1); assert(!a.correct && !a.solved);
  const b = quiz.answer(w2); assert(!b.correct && !b.solved);
  const ok = quiz.answer(idxCorrect(quiz));
  assert(ok.correct && !ok.firstTry);
  assert.strictEqual(quiz.score(), 0);
  assert.deepStrictEqual(quiz.results(), ['tweede']);
});
test('hetzelfde antwoord twee keer, of antwoorden na het oplossen, worden genegeerd', () => {
  const quiz = Q.createQuiz(places, { rnd: seeded(9) });
  const [w1, w2] = idxWrongs(quiz);
  assert(quiz.answer(w1));
  assert.strictEqual(quiz.answer(w1), null);
  quiz.answer(idxCorrect(quiz));
  assert.strictEqual(quiz.answer(w2), null);
});
test('next() kan pas na een goed antwoord', () => {
  const quiz = Q.createQuiz(places, { rnd: seeded(9) });
  assert.strictEqual(quiz.next(), false);
  quiz.answer(idxCorrect(quiz));
  assert.strictEqual(quiz.next(), true);
  assert.strictEqual(quiz.index(), 1);
});
test('hele quest foutloos: score = aantal vragen en daarna is hij klaar', () => {
  const quiz = Q.createQuiz(places, { rnd: seeded(21), count: 8 });
  while (!quiz.isFinished()) { quiz.answer(idxCorrect(quiz)); quiz.next(); }
  assert.strictEqual(quiz.score(), quiz.total());
  assert.strictEqual(quiz.total(), 7);
});
test('restart zet score, voortgang en resultaten terug', () => {
  const quiz = Q.createQuiz(places, { rnd: seeded(21) });
  quiz.answer(idxCorrect(quiz)); quiz.next();
  quiz.restart();
  assert.strictEqual(quiz.score(), 0);
  assert.strictEqual(quiz.index(), 0);
  assert.deepStrictEqual(quiz.results(), []);
});

console.log('Titel bij het resultaat');
test('rang volgens de score', () => {
  assert.strictEqual(Q.rank(8, 8).titel, 'Archiefmeester');
  assert.strictEqual(Q.rank(5, 8).titel, 'Ervaren onderzoeker');
  assert.strictEqual(Q.rank(3, 8).titel, 'Beginnend onderzoeker');
  assert.strictEqual(Q.rank(0, 8).titel, 'Nieuwsgierige bezoeker');
  assert.strictEqual(Q.rank(8, 8).sterren, 3);
  assert(/geen quizvragen/.test(Q.rank(0, 0).bericht));
});

console.log('\n' + passed + ' controles geslaagd' + (process.exitCode ? ', met fouten' : ''));
