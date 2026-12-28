/* ============================================================================
   STREAM VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const test = require('node:test');
const assert = require('node:assert/strict');

const source = path.join(__dirname, '../source');
const script = fs.readFileSync(path.join(source, 'js/streamviewer-i18n.js'), 'utf8');
const catalogues = fs.readdirSync(path.join(source, 'languages')).filter((f) => /^[a-z]{2,3}_[A-Z]{2}\.js$/.test(f));

function load(file) {
    const window = {};
    vm.runInNewContext(fs.readFileSync(path.join(source, 'languages', file), 'utf8'), { window });
    return window.svI18nMessages;
}

function translator(catalogue, lang = '') {
    const window = { svI18nMessages: catalogue };
    vm.runInNewContext(script, { window, document: { currentScript: { lang } } });
    return window.SVI18n;
}

const messages = load('es_ES.js');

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

test('markup passed as a placeholder survives, markup in a translation does not', () => {
    assert.equal(translator(messages).h('Found {count} servers', { count: '<strong>2</strong>' }), 'Detectados <strong>2</strong> servidores');
    assert.equal(translator({ 'Found {count} servers': '<i>{count}</i>' }).h('Found {count} servers', { count: '<b>2</b>' }), '&lt;i&gt;<b>2</b>&lt;/i&gt;');
});

test('every catalogue is a plain JSON object and keeps the placeholders of its keys', () => {
    const fields = (s) => [...new Set([...s.matchAll(/\{[a-zA-Z0-9_]+\}/g)].map((m) => m[0]))].sort();
    assert.ok(catalogues.includes('es_ES.js'));
    for (const file of catalogues) {
        const raw = fs.readFileSync(path.join(source, 'languages', file), 'utf8');
        const loaded = load(file);
        assert.deepEqual(JSON.parse(raw.slice(raw.indexOf('{'), raw.lastIndexOf('}') + 1)), { ...loaded }, file);
        for (const [english, translated] of Object.entries(loaded)) {
            assert.equal(typeof translated, 'string', file + ': ' + english);
            assert.deepEqual(fields(translated), fields(english), file + ': ' + english);
        }
    }
});

test('a count of one has its own message', () => {
    const count = (catalogue, n) => translator(catalogue).n(n, '1 play', '{count} plays');
    assert.deepEqual([0, 1, 2].map((n) => count({}, n)), ['0 plays', '1 play', '2 plays']);
    assert.deepEqual([1, 2].map((n) => count(messages, n)), ['1 reproducción', '2 reproducciones']);
    assert.equal(translator({}).n(1234, '1 movie', '{count} movies', { count: '1,234' }), '1,234 movies');
    for (const file of catalogues) {
        const one = Object.entries(load(file)).filter(([english]) => /(^|\s)1(\s|[hm]\s)/.test(english));
        assert.ok(one.length > 15, file);
        for (const [english, translated] of one) assert.match(translated, /(^|\s)1(?!\d)/, file + ': ' + english);
    }
});

test('every catalogue has the same messages and four different switch labels', () => {
    const keys = Object.keys(messages).sort();
    for (const file of catalogues) {
        const loaded = load(file);
        assert.deepEqual(Object.keys(loaded).sort(), keys, file);
        assert.equal(new Set(['Show', 'Hide', 'Enabled', 'Disabled'].map((k) => loaded[k])).size, 4, file);
    }
});

test('an element made by a script takes the language of the catalogue', () => {
    assert.deepEqual(translator(messages, 'zh-TW').mark({}), { lang: 'zh-TW' });
    assert.deepEqual(translator({}).mark({}), {});
});

test('no element lookup takes a translated word', () => {
    const files = fs.readdirSync(path.join(source, 'js')).filter((f) => /^streamviewer-.*\.js$/.test(f)).map((f) => path.join(source, 'js', f))
        .concat(fs.readdirSync(source).filter((f) => f.endsWith('.page')).map((f) => path.join(source, f)));
    assert.ok(files.length > 8);
    for (const file of files) {
        assert.doesNotMatch(fs.readFileSync(file, 'utf8'), /(getElementById|querySelector|querySelectorAll)\([^()]*SVI18n\./, path.basename(file));
    }
});
