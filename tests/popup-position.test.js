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

const source = fs.readFileSync(path.join(__dirname, '../source/js/streamviewer-popup.js'), 'utf8');
const place = source.slice(source.indexOf('function place()'), source.indexOf('function onMove()'));

function position({ anchor, menu, footer, naturalHeight, width = 1000, height = 600 }) {
    const rect = (r) => ({ getBoundingClientRect: () => r, offsetHeight: r.height, offsetWidth: r.width });
    const box = { style: {}, get offsetHeight() { return Math.min(naturalHeight, parseInt(this.style.maxHeight, 10)); } };
    vm.runInNewContext(place + '\nplace();', {
        _anchor: rect(anchor), _box: box, window: { innerHeight: height },
        document: { documentElement: { clientWidth: width }, getElementById: (id) => id === 'menu' ? rect(menu) : footer && rect(footer) },
        getComputedStyle: () => ({ position: 'fixed' }),
    });
    return { top: parseInt(box.style.top, 10), left: parseInt(box.style.left, 10), height: box.offsetHeight };
}

test('sidebar action near the bottom keeps the popup above the fixed footer', () => {
    const p = position({ anchor: { top: 480, bottom: 510, right: 50, width: 30, height: 30 }, menu: { width: 210, height: 600, right: 210 }, footer: { top: 550, bottom: 600, left: 210, right: 1000, height: 50 }, naturalHeight: 440 });
    assert.equal(p.left, 210);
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

test('a tall popup under the normal header stays below the button and scrolls', () => {
    const p = position({ anchor: { top: 20, bottom: 50, right: 950, width: 30, height: 30 }, menu: { width: 1000, height: 60, right: 1000 }, footer: { top: 570, bottom: 600, left: 0, right: 1000, height: 30 }, naturalHeight: 1200 });
    assert.equal(p.top, 58);
    assert.equal(p.top + p.height, 562);
});

const phone = {
    anchor: { top: 20, bottom: 50, right: 600, width: 30, height: 30 },
    menu:   { width: 640, height: 60, right: 640 },
    footer: { top: 240, bottom: 280, left: 0, right: 640, height: 40 },
    width: 640, height: 280,
};

test('a tall popup in a low window ends above the footer, over the header', () => {
    const p = position({ ...phone, naturalHeight: 440 });
    assert.equal(p.top + p.height, 232);
    assert.equal(p.height, 216);
});

test('a popup that fits under the button of a low window stays there', () => {
    const p = position({ ...phone, naturalHeight: 170 });
    assert.equal(p.top, 58);
    assert.ok(p.top + p.height <= 232);
});

test('a very low window gives the popup all there is', () => {
    const p = position({ ...phone, footer: { ...phone.footer, top: 120, bottom: 160 }, height: 160, naturalHeight: 440 });
    assert.equal(p.top, 8);
    assert.equal(p.top + p.height, 112);
});

test('without a fixed footer a low window ends the popup inside the window', () => {
    const p = position({ ...phone, anchor: { ...phone.anchor, top: 126, bottom: 166 }, footer: null, height: 340, naturalHeight: 940 });
    assert.equal(p.top + p.height, 332);
    assert.equal(p.height, 216);
});

test('a header that was scrolled away leaves the popup inside the window', () => {
    const p = position({ anchor: { top: -400, bottom: -370, right: 950, width: 30, height: 30 }, menu: { width: 1000, height: 60, right: 1000 }, naturalHeight: 1200 });
    assert.equal(p.top, 8);
    assert.equal(p.top + p.height, 592);
});
