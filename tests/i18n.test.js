const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const test = require('node:test');
const assert = require('node:assert/strict');
const source = path.join(__dirname, '../source');
const messages = JSON.parse(fs.readFileSync(path.join(source, 'locales/es_ES.json'), 'utf8'));
const script = fs.readFileSync(path.join(source, 'js/streamviewer-i18n.js'), 'utf8');

function translator(catalogue) {
    const window = { svI18nMessages: catalogue };
    vm.runInNewContext(script, { window });
    return window.SVI18n;
}

test('Spanish catalogue and English fallback', () => {
    assert.equal(translator(messages).t('Watch history'), 'Historial de reproducción');
    assert.equal(translator({}).t('Watch history'), 'Watch history');
    assert.equal(translator({ 'Watch history': 42 }).t('Watch history'), 'Watch history');
    assert.equal(translator(messages).t('constructor'), 'constructor');
});

test('named placeholders can be reordered and rendered safely in HTML', () => {
    const i18n = translator(messages);
    assert.equal(i18n.e('Add {server} Server', { server: '<Plex>' }), 'Añadir servidor &lt;Plex&gt;');
    assert.equal(i18n.t('Stop stream "{title}"? This will immediately disconnect the user.', { title: '<title>' }), '¿Detener la reproducción «<title>»? Esto desconectará al usuario inmediatamente.');
});

test('Spanish strings preserve all named placeholders', () => {
    const fields = (s) => [...new Set([...s.matchAll(/\{[a-zA-Z0-9_]+\}/g)].map(m => m[0]))].sort();
    for (const [english, spanish] of Object.entries(messages)) {
        assert.equal(typeof spanish, 'string', english);
        assert.deepEqual(fields(spanish), fields(english), english);
    }
});