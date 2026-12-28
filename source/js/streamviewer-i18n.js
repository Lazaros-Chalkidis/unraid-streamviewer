/* ============================================================================
   STREAM VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

window.SVI18n = (function () {
    'use strict';

    var script = document.currentScript;
    var lang = script ? script.lang : '';

    function lookup(message) {
        var messages = window.svI18nMessages || {};
        message = String(message);
        return Object.prototype.hasOwnProperty.call(messages, message) && typeof messages[message] === 'string'
            ? messages[message] : message;
    }

    function fill(text, params) {
        if (!params) return text;
        return text.replace(/\{([a-zA-Z0-9_]+)\}/g, function (match, key) {
            return Object.prototype.hasOwnProperty.call(params, key) ? String(params[key]) : match;
        });
    }

    function esc(text) {
        return text.replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    return {
        t: function (message, params) { return fill(lookup(message), params); },
        e: function (message, params) { return esc(fill(lookup(message), params)); },
        h: function (message, params) { return fill(esc(lookup(message)), params); },
        n: function (count, one, many, params) { return fill(lookup(count === 1 ? one : many), params || { count: count }); },
        mark: function (el) { if (lang) el.lang = lang; return el; }
    };
})();
