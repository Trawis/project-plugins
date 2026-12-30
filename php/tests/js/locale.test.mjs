import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { translator } from '../../resources/js/locale.js';

const texts = {
  hr: { ui: { teams: ':count tim|:count tima|:count timova', hello: 'Pozdrav, :name i :name_two', nested: { deep: 'Duboko' } } },
  en: { ui: { teams: ':count team|:count teams' } },
};

test('counted texts have the same form in PHP and in the browser', () => {
  const root = fileURLToPath(new URL('../../../', import.meta.url));
  const php = `require $argv[1].'/vendor/autoload.php'; $l = new Illuminate\\Translation\\ArrayLoader; foreach (json_decode($argv[2], true) as $lang => $t) $l->addMessages($lang, 'ui', $t['ui']); $out = []; foreach (['hr', 'en'] as $lang) { $t = new Illuminate\\Translation\\Translator($l, $lang); for ($n = 0; $n <= 300; $n++) $out[$lang][] = $t->choice('ui.teams', $n); } echo json_encode($out);`;
  const expected = JSON.parse(execFileSync('php', ['-r', php, '--', root, JSON.stringify(texts)], { encoding: 'utf8' }));
  for (const language of ['hr', 'en']) {
    const text = translator(texts[language], language);
    expected[language].forEach((line, count) => assert.equal(text('ui.teams', { count }), line));
  }
});

test('values are filled in and missing texts show their key', () => {
  const text = translator(texts.hr, 'hr');
  assert.equal(text('ui.hello', { name: 'Ana', name_two: 'Luka' }), 'Pozdrav, Ana i Luka');
  assert.equal(text('ui.hello', { name: 'Ana' }), 'Pozdrav, Ana i :name_two');
  assert.equal(text('ui.nested.deep'), 'Duboko');
  assert.equal(text('ui.missing.text'), 'ui.missing.text');
  assert.equal(text('other.key'), 'other.key');
});
