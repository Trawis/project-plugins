// The page's texts come from the same files as the server's, see /base/texts/<language>.json.
const ORDER = ['zero', 'one', 'two', 'few', 'many', 'other'];

/**
 * text('ui.hello', { name })       a text with values
 * text('ui.teams', { count: 5 })   a counted text: "one|few|other", the same forms as in PHP
 * A missing text shows its key, like in PHP. Values are not HTML-safe: use textContent or escape them.
 */
export function translator(texts, language) {
  const rules = new Intl.PluralRules(language);
  const used = rules.resolvedOptions().pluralCategories;
  const forms = ORDER.filter((name) => used.includes(name));
  return (key, values = {}) => {
    const [group, ...path] = key.split('.');
    let line = path.reduce((part, name) => part?.[name], texts[group]);
    if (typeof line !== 'string') return key;
    const parts = line.split('|');
    if (values.count !== undefined && parts.length > 1)
      line = parts[forms.indexOf(rules.select(Number(values.count)))] ?? parts.at(-1);
    return line.replace(/:([a-z_]+)/g, (match, name) => (name in values ? String(values[name]) : match));
  };
}

/** Reads the address from <html data-texts="…">, which the browser keeps until a text changes. */
export async function loadTexts(language = document.documentElement.lang) {
  const address = document.documentElement.dataset.texts ?? `/base/texts/${encodeURIComponent(language)}.json`;
  const response = await fetch(address, { credentials: 'same-origin' });
  if (!response.ok) throw new Error('Texts could not be loaded.');
  return translator(await response.json(), language);
}

/** Saves the visitor's choice for a year. The server reads it with the next request. */
export function chooseLanguage(language) {
  const secure = location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `language=${encodeURIComponent(language)}; Path=/; Max-Age=31536000; SameSite=Lax${secure}`;
  location.reload();
}
