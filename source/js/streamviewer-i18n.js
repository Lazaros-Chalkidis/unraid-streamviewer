/* Shared translations for the dashboard, statistics, settings and header popup. */
window.SVI18n = (function () {
    'use strict';
    function t(message, params) {
        message = String(message);
        var messages = window.svI18nMessages || {};
        var translated = Object.prototype.hasOwnProperty.call(messages, message) && typeof messages[message] === 'string'
            ? messages[message] : message;
        if (!params) return translated;
        return translated.replace(/\{([a-zA-Z0-9_]+)\}/g, function (match, key) {
            return Object.prototype.hasOwnProperty.call(params, key) ? String(params[key]) : match;
        });
    }
    function e(message, params) {
        return t(message, params).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    return { t: t, e: e };
})();
