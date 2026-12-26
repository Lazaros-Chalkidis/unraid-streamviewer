const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const test = require('node:test');
const assert = require('node:assert/strict');

const source = fs.readFileSync(path.join(__dirname, '../source/js/streamviewer-popup.js'), 'utf8');
const place = source.slice(source.indexOf('function place()'), source.indexOf('function onMove()'));

function position({ anchor, menu, footer, naturalHeight }) {
    const rect = (r) => ({ getBoundingClientRect: () => r, offsetHeight: r.height, offsetWidth: r.width });
    const box = { style: {}, get offsetHeight() { return Math.min(naturalHeight, parseInt(this.style.maxHeight, 10)); } };
    vm.runInNewContext(place + '\nplace();', {
        _anchor: rect(anchor), _box: box, window: { innerHeight: 600 },
        document: { documentElement: { clientWidth: 1000 }, getElementById: (id) => id === 'menu' ? rect(menu) : footer && rect(footer) },
        getComputedStyle: () => ({ position: 'fixed' }),
    });
    return { top: parseInt(box.style.top, 10), left: parseInt(box.style.left, 10), height: box.offsetHeight };
}

test('sidebar action near the bottom keeps the popup above the fixed footer', () => {
    const p = position({ anchor: { top: 480, bottom: 510, right: 50, width: 30, height: 30 }, menu: { width: 210, height: 600, right: 210 }, footer: { top: 550, bottom: 600, left: 210, right: 1000, height: 50 }, naturalHeight: 440 });
    assert.equal(p.left, 218);
    assert.ok(p.top >= 8 && p.top + p.height <= 542);
});

test('normal header keeps the popup below the button when space allows', () => {
    const p = position({ anchor: { top: 20, bottom: 50, right: 950, width: 30, height: 30 }, menu: { width: 1000, height: 60, right: 1000 }, naturalHeight: 300 });
    assert.equal(p.top, 58);
    assert.ok(p.left >= 8 && p.left + 460 <= 992);
});

test('a tall popup remains within the available viewport', () => {
    const p = position({ anchor: { top: 480, bottom: 510, right: 50, width: 30, height: 30 }, menu: { width: 210, height: 600, right: 210 }, footer: { top: 550, bottom: 600, left: 210, right: 1000, height: 50 }, naturalHeight: 1200 });
    assert.equal(p.top, 8);
    assert.equal(p.top + p.height, 542);
});