/* ============================================================================
   STREAM VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

window.SVPopup = (function () {
'use strict';

var API = '/plugins/streamviewer/include/streamviewer_api.php';

var _box      = null;
var _modal    = null;
var _anchor   = null;
var _setCount = null;
var _inst     = null;
var _open     = false;
var _loading  = false;
var _renewed  = false;
var _pressIn  = false;
var _frame    = 0;

var BOX_HTML = ''
    + '<div class="sv-pop__head">'
    +   '<img class="sv-pop__icon" src="/plugins/streamviewer/img/streamviewer.png" alt="">'
    +   '<span class="sv-pop__title">Stream Viewer</span>'
    +   '<span class="sv-badge-streams" title="' + SVI18n.e('Active streams') + '">'
    +     '<span class="sv-badge-dot sv-badge-dot--idle" id="sv-badge-dot" aria-hidden="true"></span>'
    +     '<span id="sv-badge-count">0</span>'
    +     '<span class="sv-badge-label">' + SVI18n.e('Stream/s') + '</span>'
    +   '</span>'
    +   '<span class="sv-pop__ctl">'
    +     '<a id="sv-manual-refresh" href="#" title="' + SVI18n.e('Refresh streams') + '" aria-label="' + SVI18n.e('Refresh streams') + '"><i class="fa fa-fw fa-refresh control" aria-hidden="true"></i></a>'
    +     '<a href="/Settings/StreamViewerSettings" title="' + SVI18n.e('Stream Viewer Settings') + '" aria-label="' + SVI18n.e('Stream Viewer Settings') + '"><i class="fa fa-fw fa-cog" aria-hidden="true"></i></a>'
    +     '<a id="sv-pop-close" href="#" title="' + SVI18n.e('Close') + '" aria-label="' + SVI18n.e('Close') + '"><i class="fa fa-fw fa-times" aria-hidden="true"></i></a>'
    +   '</span>'
    + '</div>'
    + '<div class="sv-pop__stats">'
    +   '<div class="sv-pop__stat"><b id="sv-pop-users">0</b><span>' + SVI18n.e('Users') + '</span></div>'
    +   '<div class="sv-pop__stat"><b id="sv-pop-transcode">0</b><span>' + SVI18n.e('Transcoding') + '</span></div>'
    +   '<div class="sv-pop__stat"><b id="sv-pop-remote">0</b><span>' + SVI18n.e('Remote') + '</span></div>'
    +   '<div class="sv-pop__stat"><b id="sv-pop-bw">0 kbps</b><span>' + SVI18n.e('Bandwidth') + '</span></div>'
    + '</div>'
    + '<div class="sv-body sv-pop__body">'
    +   '<div id="sv-streams-container" class="sv-streams" role="list" aria-live="polite" aria-label="' + SVI18n.e('Active streams') + '">'
    +     '<div class="sv-empty-state" id="sv-empty-state">'
    +       '<i class="fa fa-circle-o sv-empty-icon" aria-hidden="true"></i>'
    +       '<span>' + SVI18n.e('No active streams') + '</span>'
    +       '<span class="sv-last-activity" id="sv-last-activity" style="display:none;"></span>'
    +     '</div>'
    +   '</div>'
    +   '<div class="sv-footer">'
    +     '<div class="sv-footer-left">'
    +       '<span class="sv-docker-stats" id="sv-docker-stats"></span>'
    +       '<span class="sv-err-badge" id="sv-err-badge" style="display:none;" title="' + SVI18n.e('One or more servers unreachable') + '">'
    +         '<i class="fa fa-exclamation-triangle" aria-hidden="true"></i>'
    +         '<span id="sv-err-count">0</span>'
    +       '</span>'
    +     '</div>'
    +     '<div class="sv-footer-right">'
    +       '<span class="sv-pulse" id="sv-pulse" aria-hidden="true"></span>'
    +       '<svg class="sv-ts-icon" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>'
    +       '<span class="sv-ts-value" id="sv-timestamp"></span>'
    +     '</div>'
    +   '</div>'
    + '</div>'
    + '<div class="sv-pop__links">'
    +   '<a href="/Tools/StreamViewerTool#live"><i class="fa fa-play-circle" aria-hidden="true"></i> ' + SVI18n.e('Active Stream/s') + '</a>'
    +   '<a href="/Tools/StreamViewerTool"><i class="fa fa-bar-chart" aria-hidden="true"></i> ' + SVI18n.e('Statistics') + '</a>'
    + '</div>';

var MODAL_HTML = ''
    + '<div id="svWidgetConfirmModal" class="sv-w-confirm-modal" style="display:none;">'
    +   '<div class="sv-w-confirm-box">'
    +     '<div class="sv-w-confirm-body">'
    +       '<div class="sv-w-confirm-icon">'
    +         '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#e5a00d" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
    +       '</div>'
    +       '<div class="sv-w-confirm-title" id="svWidgetConfirmTitle">' + SVI18n.e('Stop stream') + '</div>'
    +       '<div class="sv-w-confirm-msg" id="svWidgetConfirmMsg"></div>'
    +     '</div>'
    +     '<div class="sv-w-confirm-footer">'
    +       '<button type="button" class="sv-w-confirm-cancel" id="svWidgetConfirmCancel">' + SVI18n.e('Cancel') + '</button>'
    +       '<button type="button" class="sv-w-confirm-ok" id="svWidgetConfirmOk">OK</button>'
    +     '</div>'
    +   '</div>'
    + '</div>';

function setText(id, txt) {
    var el = document.getElementById(id);
    if (el && el.textContent !== txt) el.textContent = txt;
}

function build() {
    _box = SVI18n.mark(document.createElement('div'));
    _box.id = 'sv-pop';
    _box.className = 'sv-pop';
    _box.tabIndex = -1;
    _box.setAttribute('role', 'dialog');
    _box.setAttribute('aria-label', SVI18n.t('Active streams'));
    _box.innerHTML = BOX_HTML;
    document.body.appendChild(_box);

    _modal = SVI18n.mark(document.createElement('div'));
    _modal.className = 'sv-w-modal-host';
    _modal.innerHTML = MODAL_HTML;
    document.body.appendChild(_modal);

    document.getElementById('sv-pop-close').addEventListener('click', function (e) {
        e.preventDefault();
        close();
    });
}

function place() {
    var r = _anchor.getBoundingClientRect();
    if (!r.width && !r.height) return;

    var vw     = document.documentElement.clientWidth;
    var vh     = window.innerHeight;
    var w      = Math.min(460, vw - 16);
    var menu   = document.getElementById('menu');
    var side   = !!menu && menu.offsetHeight > menu.offsetWidth;
    var left   = Math.max(8, Math.min(side ? menu.getBoundingClientRect().right : r.right + 6 - w, vw - w - 8));
    var bottom = vh - 8;
    var footer = document.getElementById('footer');
    var top, height, fr, pos;

    if (footer) {
        fr  = footer.getBoundingClientRect();
        pos = getComputedStyle(footer).position;
        if ((pos === 'fixed' || pos === 'sticky') && fr.height > 0 && fr.bottom > 8 && fr.top < bottom
            && fr.right > left && fr.left < left + w) {
            bottom = Math.max(8, fr.top - 8);
        }
    }

    _box.style.width     = w + 'px';
    _box.style.maxHeight = Math.max(0, bottom - 8) + 'px';
    height = _box.offsetHeight;
    if (side) {
        top = Math.min(r.top, bottom - height);
    } else {
        top = r.bottom + 8;
        if (height > bottom - top && r.top - 8 - height >= 8) {
            top = r.top - 8 - height;
        } else {
            top = Math.max(8, Math.min(top, bottom - Math.min(height, 216)));
            _box.style.maxHeight = Math.max(0, bottom - top) + 'px';
        }
    }
    _box.style.left = Math.round(left) + 'px';
    _box.style.top  = Math.round(Math.max(8, top)) + 'px';
}

function onMove() {
    if (_frame) return;
    _frame = requestAnimationFrame(function () {
        _frame = 0;
        if (_open) place();
    });
}

function confirmShown() {
    var m = document.getElementById('svWidgetConfirmModal');
    return !!m && m.style.display !== 'none';
}

function onKey(e) {
    _pressIn = false;
    if (e.key === 'Escape' && !confirmShown()) close();
}

function inside(el) {
    return _box.contains(el) || _modal.contains(el);
}

function onPress(e) {
    _pressIn = inside(e.target);
}

function onOutside(e) {
    var started = _pressIn;
    _pressIn = false;
    if (started || inside(e.target) || _anchor.contains(e.target)) return;
    close();
}

function onUpdate(t) {
    if (!_open) return;
    setText('sv-pop-users',     String(t.users));
    setText('sv-pop-transcode', String(t.transcode));
    setText('sv-pop-remote',    String(t.remote));
    setText('sv-pop-bw',        t.bandwidth);
    if (_setCount) _setCount(t.streams);
    place();
}

function fetchConfig(done) {
    $.ajax({
        url:      API,
        method:   'POST',
        timeout:  10000,
        headers:  { 'X-Requested-With': 'XMLHttpRequest' },
        data:     { action: 'get_popup' },
        dataType: 'json',
        success:  function (data) { done(data && data.config ? data.config : null); },
        error:    function () { done(null); },
    });
}

function renew() {
    if (!_open) return;
    if (_renewed) { close(); return; }
    _renewed = true;
    fetchConfig(function (cfg) {
        if (!_open) return;
        if (cfg) _inst.reinit(cfg); else close();
    });
}

function show(cfg) {
    if (!_box) build();
    _box.style.display = '';
    _open    = true;
    _renewed = false;
    _pressIn = false;
    place();

    if (_inst) {
        _inst.reinit(cfg);
    } else {
        _inst = window.SVCore.create({
            config:              cfg,
            containerSelector:   '#sv-pop',
            fallbackContainerId: 'sv-pop',
            onUpdate:            onUpdate,
            onDenied:            renew,
        });
        _inst.start();
    }
    _modal.classList.toggle('sv-light', _box.classList.contains('sv-light'));
    _box.focus({ preventScroll: true });

    document.addEventListener('mousedown', onPress, true);
    document.addEventListener('click', onOutside);
    document.addEventListener('keydown', onKey);
    window.addEventListener('resize', onMove);
    window.addEventListener('scroll', onMove, { passive: true });
}

function open(anchor, setCount) {
    if (_loading) return;
    _anchor   = anchor;
    _setCount = setCount;
    _loading  = true;
    fetchConfig(function (cfg) {
        _loading = false;
        if (!cfg) { location.href = '/Tools/StreamViewerTool'; return; }
        show(cfg);
    });
}

function close() {
    if (!_open) return;
    _open = false;
    _inst.stop();

    var link = _anchor.querySelector('a');
    if (link && _box.contains(document.activeElement)) link.focus({ preventScroll: true });
    _box.style.display = 'none';

    document.removeEventListener('mousedown', onPress, true);
    document.removeEventListener('click', onOutside);
    document.removeEventListener('keydown', onKey);
    window.removeEventListener('resize', onMove);
    window.removeEventListener('scroll', onMove);
}

return {
    toggle: function (anchor, setCount) {
        if (_open) close(); else open(anchor, setCount);
    },
};

})();
