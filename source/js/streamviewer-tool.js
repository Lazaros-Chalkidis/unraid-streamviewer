/* ============================================================================
   STREAM VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

(function () {
'use strict';

if (window.__svtLoaded) return;
window.__svtLoaded = true;

var _cfg        = window.svToolConfig || {};
var _token      = _cfg.svToken || '';
var _light      = _cfg.lightTheme || false;
var _period     = '30d';
var _chart      = null;
var _loading    = false;

var _activeServerTypes = (_cfg.activeServerTypes && _cfg.activeServerTypes.length)
    ? _cfg.activeServerTypes
    : ['plex', 'jellyfin', 'emby', 'tofa', 'silo'];
function _hasServerType(t) {
    for (var i = 0; i < _activeServerTypes.length; i++) {
        if (_activeServerTypes[i] === t) return true;
    }
    return false;
}
var _hasDownloads = _hasServerType('jellyfin') || _hasServerType('emby');

var _chartColors = _light ? {
    tooltipBg:    '#ffffff',
    tooltipTitle: '#333333',
    tooltipBody:  '#555555',
    tooltipBorder:'#ddd',
    tickColor:    'rgba(0,0,0,.58)',
    gridColor:    'rgba(0,0,0,.08)',
    legendColor:  '#666',
} : {
    tooltipBg:    '#1a1a1a',
    tooltipTitle: '#e0e0e0',
    tooltipBody:  '#ccc',
    tooltipBorder:'#3a3a3a',
    tickColor:    'rgba(255,255,255,.52)',
    gridColor:    'rgba(255,255,255,.06)',
    legendColor:  '#999',
};

var API = '/plugins/streamviewer/include/streamviewer_api.php';

var DOM = {
    period:       function() { return document.getElementById('svt-period'); },
    subtitle:     function() { return document.getElementById('svt-subtitle'); },

    totalPlays:   function() { return document.getElementById('svt-total-plays'); },
    hours:        function() { return document.getElementById('svt-hours'); },
    users:        function() { return document.getElementById('svt-users'); },
    peak:         function() { return document.getElementById('svt-peak'); },

    ptDpFill:     function() { return document.getElementById('svt-pt-dp-fill'); },
    ptDsFill:     function() { return document.getElementById('svt-pt-ds-fill'); },
    ptTcFill:     function() { return document.getElementById('svt-pt-tc-fill'); },
    ptDpPct:      function() { return document.getElementById('svt-pt-dp-pct'); },
    ptDsPct:      function() { return document.getElementById('svt-pt-ds-pct'); },
    ptTcPct:      function() { return document.getElementById('svt-pt-tc-pct'); },
    ptRmFill:     function() { return document.getElementById('svt-pt-rm-fill'); },
    ptRmPct:      function() { return document.getElementById('svt-pt-rm-pct'); },

    chartCanvas:  function() { return document.getElementById('svt-daily-chart'); },
    chartPeriod:  function() { return document.getElementById('svt-chart-period'); },

    topMedia:     function() { return document.getElementById('svt-top-media'); },
    topUsers:     function() { return document.getElementById('svt-top-users'); },

    histBody:     function() { return document.getElementById('svt-history-body'); },
    pagination:   function() { return document.getElementById('svt-pagination'); },
    filterServer: function() { return document.getElementById('svt-filter-server'); },
    filterPlay:   function() { return document.getElementById('svt-filter-play'); },
    page:         function() { return document.querySelector('.svt-page'); },
};

function apiUrl(action, extra) {
    var url = API + '?action=' + encodeURIComponent(action)
            + '&_svt=' + encodeURIComponent(_token)
            + '&period=' + encodeURIComponent(_period);
    if (extra) url += '&' + extra;
    return url;
}

function fetchJson(action, extra) {
    return $.ajax({
        url: apiUrl(action, extra),
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });
}

function failText(xhr) {
    return SVI18n.t((xhr && xhr.responseJSON && xhr.responseJSON.error) || 'Failed to load');
}

function showFailed(xhr, ids) {
    var text = failText(xhr);
    for (var i = 0; i < ids.length; i++) {
        var el = document.getElementById(ids[i]);
        if (!el) continue;
        if (el.tagName === 'SPAN') {
            el.textContent = text;
        } else if (el.tagName === 'TBODY') {
            el.innerHTML = '<tr><td colspan="' + el.parentNode.querySelectorAll('thead th').length + '" class="svt-table__empty">' + esc(text) + '</td></tr>';
        } else {
            el.innerHTML = '<div class="' + (el.classList.contains('svt-list') ? 'svt-list__empty' : 'svt-table__empty') + '">' + esc(text) + '</div>';
        }
    }
}

function loadStats() {
    return fetchJson('get_stats').then(function(data) {
        var el;

        el = DOM.totalPlays();
        if (el) el.textContent = formatNumber(data.total_plays || 0);

        el = DOM.hours();
        if (el) el.innerHTML = unitsHtml('{hours}h', { hours: formatNumber(data.hours_watched || 0) });

        el = DOM.users();
        if (el) el.textContent = formatNumber(data.unique_users || 0);

        el = DOM.peak();
        if (el) el.textContent = formatNumber(data.peak_concurrent || 0);

        var pt = data.play_types || {};
        var dp = pt.direct_play   || 0;
        var ds = pt.direct_stream || 0;
        var tc = pt.transcode     || 0;
        var total = dp + ds + tc || 1;

        setBar(DOM.ptDpFill(), DOM.ptDpPct(), dp, total);
        setBar(DOM.ptDsFill(), DOM.ptDsPct(), ds, total);
        setBar(DOM.ptTcFill(), DOM.ptTcPct(), tc, total);

        var rmPct = data.remote_pct || 0;
        var rmFill = DOM.ptRmFill();
        var rmPctEl = DOM.ptRmPct();
        if (rmFill) rmFill.style.width = rmPct + '%';
        if (rmPctEl) rmPctEl.textContent = rmPct + '%';

        var sub = DOM.subtitle();
        if (sub) {
            var periodLabel = { '7d': SVI18n.t('Last 7 days'), '30d': SVI18n.t('Last 30 days'), '90d': SVI18n.t('Last 90 days'), '180d': SVI18n.t('Last 180 days'), '365d': SVI18n.t('Last 365 days'), 'all': SVI18n.t('All time') };
            sub.textContent = (periodLabel[_period] || SVI18n.t('Last 30 days'));
        }
    }).fail(function(xhr) { showFailed(xhr, ['svt-subtitle']); });
}

function setBar(fillEl, pctEl, value, total) {
    var pct = Math.round((value / total) * 100);
    if (fillEl) fillEl.style.width = pct + '%';
    if (pctEl)  pctEl.textContent  = pct + '%';
}

function loadDailyChart() {
    return fetchJson('get_daily_chart').then(function(data) {
        var daily = data.daily || [];
        var labels = [];
        var plex = [], jf = [], emby = [], tofa = [], silo = [];

        for (var i = 0; i < daily.length; i++) {
            var d = daily[i];

            labels.push(grFormatDate(d.date));
            plex.push(d.plex || 0);
            jf.push(d.jellyfin || 0);
            emby.push(d.emby || 0);
            tofa.push(d.tofa || 0);
            silo.push(d.silo || 0);
        }

        var canvas = DOM.chartCanvas();
        if (!canvas) return;

        if (_chart) {
            _chart.destroy();
            _chart = null;
        }

        var periodLabel = { '7d': SVI18n.t('last 7 days'), '30d': SVI18n.t('last 30 days'), '90d': SVI18n.t('last 90 days'), '180d': SVI18n.t('last 180 days'), '365d': SVI18n.t('last 365 days'), 'all': SVI18n.t('all time') };
        var cp = DOM.chartPeriod();
        if (cp) cp.textContent = periodLabel[_period] || SVI18n.t('last 30 days');

        var ctx = canvas.getContext('2d');

        var allDatasets = [
            { type: 'plex',     label: 'Plex',     data: plex, backgroundColor: '#e5a00d', borderRadius: 2, maxBarThickness: 20 },
            { type: 'jellyfin', label: 'Jellyfin', data: jf,   backgroundColor: '#00a4dc', borderRadius: 2, maxBarThickness: 20 },
            { type: 'emby',     label: 'Emby',     data: emby, backgroundColor: '#52b54b', borderRadius: 2, maxBarThickness: 20 },
            { type: 'tofa',     label: 'Tofa',     data: tofa, backgroundColor: '#b183ef', borderRadius: 2, maxBarThickness: 20 },
            { type: 'silo',     label: 'Silo',     data: silo, backgroundColor: '#f0716a', borderRadius: 2, maxBarThickness: 20 },
        ];
        var datasets = [];
        for (var di = 0; di < allDatasets.length; di++) {
            if (_hasServerType(allDatasets[di].type)) {
                var ds = allDatasets[di];
                datasets.push({
                    label: ds.label,
                    data: ds.data,
                    backgroundColor: ds.backgroundColor,
                    borderRadius: ds.borderRadius,
                    maxBarThickness: ds.maxBarThickness,
                });
            }
        }

        _chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: datasets,
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'end',
                        labels: {
                            color: _chartColors.legendColor,
                            boxWidth: 12,
                            boxHeight: 12,
                            padding: 12,
                            font: { size: 12 },
                        },
                    },
                    tooltip: {
                        backgroundColor: _chartColors.tooltipBg,
                        titleColor: _chartColors.tooltipTitle,
                        bodyColor: _chartColors.tooltipBody,
                        borderColor: _chartColors.tooltipBorder,
                        borderWidth: 1,
                        cornerRadius: 6,
                        padding: 10,
                        callbacks: {
                            footer: function(items) {
                                var sum = 0;
                                for (var j = 0; j < items.length; j++) sum += items[j].parsed.y;
                                return SVI18n.t('Total: {count}', { count: sum });
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        stacked: true,
                        ticks: { color: _chartColors.tickColor, font: { size: 11 }, maxRotation: 0 },
                        grid:  { display: false },
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: { color: _chartColors.tickColor, font: { size: 11 }, precision: 0 },
                        grid:  { color: _chartColors.gridColor },
                    },
                },
            },
        });
    }).fail(function(xhr) { showFailed(xhr, ['svt-chart-period']); });
}

var AVATAR_COLORS = ['#e5a00d','#00a4dc','#52b54b','#e91e63','#9c27b0','#ff5722','#00bcd4','#8bc34a'];

var MEDIA_COLORS = {
    'episode': '#2980b9',
    'movie':   '#c0392b',
    'track':   '#8e44ad',
};
var MEDIA_COLOR_DEFAULT = '#3a3a3a';

function serverNames(list) {
    return (list || '').split(',').map(function(s) {
        s = s.trim();
        return '<span style="color:var(--sv-text-' + esc(s) + ');">' + esc(s.charAt(0).toUpperCase() + s.slice(1)) + '</span>';
    }).join(' + ');
}

function loadTopMedia() {
    return fetchJson('get_top_media', 'limit=5').then(function(data) {
        var el = DOM.topMedia();
        if (!el) return;

        var items = data.media || [];
        if (!items.length) { el.innerHTML = '<div class="svt-list__empty">' + SVI18n.e('No data yet') + '</div>'; return; }

        var html = '';
        for (var i = 0; i < items.length; i++) {
            var m = items[i];
            var icon = mediaTypeIcon(m.media_type);
            var bgColor = MEDIA_COLORS[m.media_type] || MEDIA_COLOR_DEFAULT;
            html += '<div class="svt-list-item">'
                  + '<div class="svt-media-icon" style="background:' + bgColor + ';color:#fff;"><i class="fa ' + icon + '" aria-hidden="true"></i></div>'
                  + '<div class="svt-list-item__info">'
                  +   '<div class="svt-list-item__name" title="' + esc(m.title) + '">' + esc(m.title) + '</div>'
                  +   '<div class="svt-list-item__meta">' + esc(SVI18n.n(m.plays, '1 play', '{count} plays')) + ' &middot; ' + esc(SVI18n.n(m.users, '1 user', '{count} users')) + '</div>'
                  + '</div>'
                  + '<div class="svt-list-item__hours">' + esc(hoursText(m.hours)) + '</div>'
                  + '</div>';
        }
        el.innerHTML = html;
    }).fail(function(xhr) { showFailed(xhr, ['svt-top-media']); });
}

function loadTopUsers() {
    return fetchJson('get_top_users', 'limit=5').then(function(data) {
        var el = DOM.topUsers();
        if (!el) return;

        var items = data.users || [];
        if (!items.length) { el.innerHTML = '<div class="svt-list__empty">' + SVI18n.e('No data yet') + '</div>'; return; }

        var html = '';
        for (var i = 0; i < items.length; i++) {
            var u = items[i];
            var color = AVATAR_COLORS[i % AVATAR_COLORS.length];
            var initials = userInitials(u.user);

            html += '<div class="svt-list-item">'
                  + '<div class="svt-avatar" style="background:' + color + ';">' + esc(initials) + '</div>'
                  + '<div class="svt-list-item__info">'
                  +   '<div class="svt-list-item__name" title="' + esc(u.user) + '">' + esc(u.user) + '</div>'
                  +   '<div class="svt-list-item__meta">' + esc(SVI18n.n(u.plays, '1 play', '{count} plays')) + ' &middot; ' + serverNames(u.servers) + '</div>'
                  + '</div>'
                  + '<div class="svt-list-item__hours">' + esc(hoursText(u.hours)) + '</div>'
                  + '</div>';
        }
        el.innerHTML = html;
    }).fail(function(xhr) { showFailed(xhr, ['svt-top-users']); });
}

function mediaTypeIcon(type) {
    switch (type) {
        case 'episode': return 'fa-tv';
        case 'movie':   return 'fa-film';
        case 'track':   return 'fa-music';
        case 'album':   return 'fa-music';
        default:        return 'fa-play';
    }
}

function userInitials(name) {
    if (!name) return '?';
    var parts = name.trim().split(/\s+/);
    if (parts.length >= 2) return parts[0].charAt(0) + parts[parts.length-1].charAt(0);
    return name.substring(0, 2);
}

function loadHistory() {
    var filterServer = (DOM.filterServer() || {}).value || '';
    var filterPlay   = (DOM.filterPlay()   || {}).value || '';
    var extra = 'page=1&per_page=10';
    if (filterServer) extra += '&server_type=' + encodeURIComponent(filterServer);
    if (filterPlay)   extra += '&play_type='   + encodeURIComponent(filterPlay);

    return fetchJson('get_history', extra).then(function(data) {
        var body = DOM.histBody();
        if (!body) return;

        var rows = data.rows || [];
        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="7" class="svt-table__empty">' + SVI18n.e('No history yet') + '</td></tr>';
            return;
        }

        var html = '';
        for (var i = 0; i < rows.length; i++) {
            var r = rows[i];
            var titleIcon = mediaTypeIcon(r.media_type);
            var ipHtml = '';
            if (r.ip_address) {
                var locTag = r.is_local
                    ? '<span class="svt-ip-tag svt-ip-tag--local">L</span>'
                    : '<span class="svt-ip-tag svt-ip-tag--remote">R</span>';
                ipHtml = esc(r.ip_address) + ' ' + locTag;
            }
            html += '<tr>'
                  + '<td>' + esc(formatDate(r.ended_at)) + '</td>'
                  + '<td>' + esc(r.user) + '</td>'
                  + '<td><i class="fa ' + titleIcon + ' svt-title-icon" aria-hidden="true"></i> ' + esc(r.title) + '</td>'
                  + '<td>' + serverBadge(r.server_type) + '</td>'
                  + '<td>' + playBadge(r.play_type) + '</td>'
                  + '<td>' + ipHtml + '</td>'
                  + '<td>' + esc(r.duration) + '</td>'
                  + '</tr>';
        }
        body.innerHTML = html;
    }).fail(function(xhr) { showFailed(xhr, ['svt-history-body']); });
}

function serverBadge(type) {
    var cls = 'svt-badge svt-badge--' + esc(type);
    return '<span class="' + cls + '">' + esc(type) + '</span>';
}

function playBadge(type) {
    var map = {
        'direct_play':   { cls: 'dp', label: SVI18n.t('DIRECT PLAY') },
        'direct_stream': { cls: 'ds', label: SVI18n.t('DIRECT STREAM') },
        'transcode':     { cls: 'tc', label: SVI18n.t('TRANSCODE') },
    };
    var info = map[type] || { cls: 'dp', label: type };
    return '<span class="svt-badge svt-badge--' + info.cls + '">' + esc(info.label) + '</span>';
}

function formatNumber(n) {
    if (typeof n !== 'number') n = parseInt(n, 10) || 0;
    return n.toLocaleString();
}

function hoursText(n) {
    return SVI18n.t('{hours}h', { hours: n });
}

function unitsHtml(message, values) {
    return SVI18n.e(message).replace(/\{(\w+)\}|[^\s{]+/g, function(part, key) {
        return key ? values[key] : '<span class="svt-unit">' + part + '</span>';
    });
}

function formatDate(ts) {
    if (!ts) return '-';
    var d = new Date(ts * 1000);
    var month = [SVI18n.t('Jan'),SVI18n.t('Feb'),SVI18n.t('Mar'),SVI18n.t('Apr'),SVI18n.t('May'),SVI18n.t('Jun'),SVI18n.t('Jul'),SVI18n.t('Aug'),SVI18n.t('Sep'),SVI18n.t('Oct'),SVI18n.t('Nov'),SVI18n.t('Dec')];
    var h = d.getHours();
    var m = ('0' + d.getMinutes()).slice(-2);
    return SVI18n.t('{month} {day}, {time}', { month: month[d.getMonth()], day: d.getDate(), time: ('0' + h).slice(-2) + ':' + m });
}

function esc(s) {
    if (!s) return '';
    return String(s)
        .replace(/&/g,  '&amp;')
        .replace(/</g,  '&lt;')
        .replace(/>/g,  '&gt;')
        .replace(/"/g,  '&quot;')
        .replace(/'/g,  '&#39;');
}

var _sizeSpan = null;
function autoSizeSelect(sel) {
    if (!sel) return;
    if (!_sizeSpan) {
        _sizeSpan = SVI18n.mark(document.createElement('span'));
        _sizeSpan.style.cssText = 'position:absolute;visibility:hidden;white-space:nowrap;';
        document.body.appendChild(_sizeSpan);
    }
    _sizeSpan.style.font = window.getComputedStyle(sel).font;
    _sizeSpan.textContent = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : '';
    sel.style.width = (_sizeSpan.offsetWidth + 28) + 'px';
}
function autoSizeAllSelects() {
    var sels = document.querySelectorAll('.svt-select--sm, .svt-select');
    for (var i = 0; i < sels.length; i++) {
        autoSizeSelect(sels[i]);
        sels[i].removeEventListener('change', autoSizeOnChange);
        sels[i].addEventListener('change', autoSizeOnChange);
    }
}
function autoSizeOnChange() { autoSizeSelect(this); }

function loadAll() {
    if (_loading) return $.Deferred().resolve();
    _loading = true;
    var pg = DOM.page();
    if (pg) pg.classList.add('svt-loading');

    return $.when(
        loadStats(),
        loadDailyChart(),
        loadTopMedia(),
        loadTopUsers(),
        loadHistory()
    ).always(function() {
        _loading = false;
        if (pg) pg.classList.remove('svt-loading');
    });
}

var TAB_MAP = {
    svtTabDashboard:  'svtPanelDashboard',
    svtTabLive:       'svtPanelLive',
    svtTabLibraries:  'svtPanelLibraries',
    svtTabUsers:      'svtPanelUsers',
    svtTabHistory:    'svtPanelHistory',
    svtTabDownloads:  'svtPanelDownloads',
    svtTabGraphs:     'svtPanelGraphs',
    svtTabAlerts:     'svtPanelAlerts',
};
var _activeTab = 'svtTabDashboard';
var _libLoaded = false;
var _usersLoaded = false;
var _usersPeriod = '30d';
var _histTabLoaded = false;
var _histTabPage = 1;
var _dlLoaded = false;
var _dlPage = 1;
var _graphsLoaded = false;
var _graphsPeriod = '30d';
var _graphCharts = {};
var _alertsLoaded = false;
var _alertsPeriod = '30d';

function switchTab(tabId) {
    if (_activeTab === tabId) return;
    var prevTab = _activeTab;
    _activeTab = tabId;

    var tabs = document.querySelectorAll('.svt-tab');
    for (var i = 0; i < tabs.length; i++) {
        tabs[i].classList.toggle('active', tabs[i].id === tabId);
    }

    var panelIds = Object.keys(TAB_MAP);
    for (var j = 0; j < panelIds.length; j++) {
        var panel = document.getElementById(TAB_MAP[panelIds[j]]);
        if (panel) panel.style.display = (panelIds[j] === tabId) ? 'block' : 'none';
    }

    var disabledMsg = document.getElementById('svtDisabledMsg');
    if (disabledMsg) {
        disabledMsg.style.display = (tabId === 'svtTabLive') ? 'none' : '';
    }

    if (tabId === 'svtTabLive') {
        if (window.SVLive && typeof window.SVLive.start === 'function') window.SVLive.start();
    } else if (prevTab === 'svtTabLive') {
        if (window.SVLive && typeof window.SVLive.stop === 'function') window.SVLive.stop();
    }

    if (tabId === 'svtTabLibraries' && !_libLoaded) {
        _libLoaded = true;
        loadLibraries().always(loadRecentlyAdded);
    }

    if (tabId === 'svtTabUsers' && !_usersLoaded) {
        _usersLoaded = true;
        loadUserStats();
    }

    if (tabId === 'svtTabHistory' && !_histTabLoaded) {
        _histTabLoaded = true;
        loadHistoryTab();
    }

    if (tabId === 'svtTabDownloads' && !_dlLoaded) {
        _dlLoaded = true;
        loadDownloads();
    }

    if (tabId === 'svtTabGraphs' && !_graphsLoaded) {
        _graphsLoaded = true;
        loadGraphs();
    }

    if (tabId === 'svtTabAlerts' && !_alertsLoaded) {
        _alertsLoaded = true;
        loadAlerts();
    }

    setTimeout(autoSizeAllSelects, 100);
}

var LIB_TYPE_COLORS = {
    'movie':  '#c0392b',
    'show':   '#2980b9',
    'music':  '#8e44ad',
    'photo':  '#555',
};
var LIB_TYPE_TEXT = {
    'show':  'var(--sv-text-blue)',
    'music': 'var(--sv-text-tofa)',
    'photo': 'var(--svt-text-mid)',
};
var LIB_TYPE_ICONS = {
    'movie':  'fa-film',
    'show':   'fa-tv',
    'music':  'fa-music',
    'photo':  'fa-camera',
};
function libTotalText(type, total) {
    var count = { count: formatNumber(total) };
    if (type === 'movie') return esc(SVI18n.n(total, '1 movie', '{count} movies', count));
    if (type === 'show')  return esc(SVI18n.n(total, '1 show', '{count} shows', count));
    if (type === 'music') return esc(SVI18n.n(total, '1 album', '{count} albums', count));
    if (type === 'photo') return esc(SVI18n.n(total, '1 photo', '{count} photos', count));
    return esc(SVI18n.n(total, '1 item', '{count} items', count));
}
var SERVER_DOT_COLORS = {
    'plex':     '#e5a00d',
    'jellyfin': '#00a4dc',
    'emby':     '#52b54b',
    'tofa':     '#b183ef',
    'silo':     '#f0716a',
};

function loadLibraries() {
    return fetchJson('get_libraries').then(function(data) {

        var elTotal   = document.getElementById('svt-lib-total');
        var elCount   = document.getElementById('svt-lib-count');
        var elServers = document.getElementById('svt-lib-servers');
        if (elTotal)   elTotal.textContent   = formatNumber(data.total_items || 0);
        if (elCount)   elCount.textContent   = formatNumber(data.total_libs || 0);
        if (elServers) elServers.textContent = formatNumber(data.server_count || 0);

        var container = document.getElementById('svt-lib-servers-container');
        if (!container) return;

        var servers = data.servers || [];
        if (!servers.length) {
            container.innerHTML = '<div class="svt-disabled"><p>' + SVI18n.e('No servers configured') + '</p></div>';
            return;
        }

        var html = '';
        for (var i = 0; i < servers.length; i++) {
            var s = servers[i];
            var dotColor = SERVER_DOT_COLORS[s.type] || '#999';
            var isOnline = s.online === true;
            var statusCls = isOnline ? 'svt-lib-server-hd__status--online' : 'svt-lib-server-hd__status--offline';
            var statusText = isOnline ? SVI18n.t('ONLINE') : SVI18n.t('OFFLINE');
            var offlineCls = isOnline ? '' : ' svt-lib-server--offline';
            var syncAgo = s.synced_at > 0 ? timeAgo(s.synced_at) : SVI18n.t('Never');
            var serverTint = 'rgba(0,164,220,.04)';

            var libOpen = _cfg.libSectionsOpen || false;

            html += '<div class="svt-lib-server' + offlineCls + '">';
            html += '<div class="svt-lib-server-hd svt-lib-toggle" data-collapsed="' + (libOpen ? 'false' : 'true') + '">';
            html += '<div class="svt-lib-server-hd__dot" style="background:' + dotColor + ';"></div>';
            html += '<span class="svt-lib-server-hd__name">' + esc(s.name) + '</span>';
            html += '<span class="svt-lib-server-hd__status ' + statusCls + '">' + esc(statusText) + '</span>';
            html += '<span class="svt-lib-server-hd__sync">' + SVI18n.e('Last synced:') + ' ' + esc(syncAgo) + '</span>';
            html += '<i class="fa ' + (libOpen ? 'fa-chevron-up' : 'fa-chevron-down') + ' svt-lib-toggle__arrow" aria-hidden="true"></i>';
            html += '</div>';

            var libs = s.libraries || [];
            html += '<div class="svt-lib-server__body"' + (libOpen ? '' : ' style="display:none;"') + '>';
            if (libs.length) {
                html += '<div class="svt-lib-grid">';
                for (var j = 0; j < libs.length; j++) {
                    var lib = libs[j];
                    var bgColor = LIB_TYPE_COLORS[lib.type] || '#555';
                    var icon    = LIB_TYPE_ICONS[lib.type]  || 'fa-folder';
                    var total   = lib.total_items || 0;
                    var watched = lib.watched || 0;
                    var base    = lib.watched_total || 0;
                    var pct     = base > 0 ? Math.min(100, Math.round((watched / base) * 100)) : 0;

                    html += '<div class="svt-lib-card" style="' + (serverTint ? 'background:' + serverTint + ';' : '') + '">';
                    html += '<div class="svt-lib-card__hd">';
                    html += '<div class="svt-lib-card__icon" style="background:' + bgColor + ';"><i class="fa ' + icon + '" aria-hidden="true"></i></div>';
                    var episodeSuffix = (lib.episode_count > 0) ? ' / ' + esc(SVI18n.n(lib.episode_count, '1 episode', '{count} episodes', { count: formatNumber(lib.episode_count) })) : '';
                    html += '<span class="svt-lib-card__name">' + esc(lib.name) + ' <span class="svt-lib-card__num">' + libTotalText(lib.type, total) + episodeSuffix + '</span></span>';
                    html += '</div>';
                    html += '<div class="svt-lib-card__bar"><div class="svt-lib-card__bar-fill" style="width:' + pct + '%;"></div></div>';
                    var share   = base > 0 ? SVI18n.e('{percent}% watched ({count})', { percent: pct, count: formatNumber(watched) }) : esc(SVI18n.n(watched, '1 played', '{count} played', { count: formatNumber(watched) }));
                    html += lib.estimate
                        ? '<div class="svt-lib-card__watched" title="' + SVI18n.e('Estimate: for some plays the library is not known') + '">&asymp; ' + share + '</div>'
                        : '<div class="svt-lib-card__watched">' + share + '</div>';
                    html += '</div>';
                }
                html += '</div>';
            } else {
                html += '<div style="color:var(--svt-text-dim);font-size:.9rem;padding:.5rem 0;">' + SVI18n.e('No libraries found') + '</div>';
            }
            html += '</div>';

            html += '</div>';
        }
        container.innerHTML = html;
    }).fail(function(xhr) { showFailed(xhr, ['svt-lib-servers-container']); });
}

function loadRecentlyAdded() {
    return fetchJson('get_recently_added', 'limit=10').then(function(data) {
        var body = document.getElementById('svt-lib-recent-body');
        if (!body) return;

        var items = data.items || [];
        if (!items.length) {
            body.innerHTML = '<tr><td colspan="6" class="svt-table__empty">' + SVI18n.e('No recently added items') + '</td></tr>';
            return;
        }

        var MEDIA_TYPE_DEFAULT_LABEL = { 'movie': SVI18n.t('Movie'), 'show': SVI18n.t('Series'), 'episode': SVI18n.t('Episode') };

        var html = '';
        for (var i = 0; i < items.length; i++) {
            var r = items[i];
            var typeIcon = mediaTypeIcon(r.media_type);
            var typeLbl = (r.type_label && r.type_label !== '-')
                ? SVI18n.t(r.type_label)
                : (MEDIA_TYPE_DEFAULT_LABEL[r.media_type] || '-');
            var typeColor = LIB_TYPE_TEXT[r.media_type] || 'var(--sv-text-red)';
            var statusCls = r.watched ? 'svt-lib-status--watched' : 'svt-lib-status--unwatched';
            var statusTxt = r.watched ? SVI18n.t('Watched') : SVI18n.t('Unwatched');

            html += '<tr>';
            html += '<td>' + esc(formatDate(r.added_at)) + '</td>';
            html += '<td><i class="fa ' + typeIcon + ' svt-title-icon" aria-hidden="true"></i> ' + esc(r.title) + '</td>';
            html += '<td><span style="color:' + typeColor + ';font-size:.85rem;">' + esc(typeLbl) + '</span></td>';
            html += '<td>' + serverBadge(r.server_type) + '</td>';
            html += '<td>' + esc(r.library_name) + '</td>';
            html += '<td><span class="svt-lib-status ' + statusCls + '">' + esc(statusTxt) + '</span></td>';
            html += '</tr>';
        }
        body.innerHTML = html;
    }).fail(function(xhr) { showFailed(xhr, ['svt-lib-recent-body']); });
}

function timeAgo(ts) {
    if (!ts) return SVI18n.t('Never');
    var diff = Math.floor(Date.now() / 1000) - ts;
    if (diff < 60)   return SVI18n.t('{count} sec ago', { count: diff });
    if (diff < 3600)  return SVI18n.n(Math.floor(diff / 60), '1 min ago', '{count} min ago');
    if (diff < 86400) return SVI18n.n(Math.floor(diff / 3600), '1 hour ago', '{count} hours ago');
    return SVI18n.n(Math.floor(diff / 86400), '1 day ago', '{count} days ago');
}

var USER_COLORS = ['#e5a00d','#00a4dc','#52b54b','#e91e63','#9c27b0','#ff5722','#00bcd4','#8bc34a'];

function loadUserStats() {
    var url = API + '?action=get_user_stats'
            + '&_svt=' + encodeURIComponent(_token)
            + '&period=' + encodeURIComponent(_usersPeriod);

    return $.ajax({ url: url, dataType: 'json', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function(data) {

        var el;
        el = document.getElementById('svt-u-total');
        if (el) el.textContent = formatNumber(data.total_users || 0);
        el = document.getElementById('svt-u-most-active');
        if (el) el.textContent = data.most_active || '-';
        el = document.getElementById('svt-u-avg-plays');
        if (el) el.textContent = formatNumber(data.avg_plays || 0);
        el = document.getElementById('svt-u-avg-hours');
        if (el) el.innerHTML = unitsHtml('{hours}h', { hours: formatNumber(data.avg_hours || 0) });

        var container = document.getElementById('svt-users-container');
        if (!container) return;

        var users = data.users || [];
        if (!users.length) {
            container.innerHTML = '<div class="svt-table__empty">' + SVI18n.e('No user data yet') + '</div>';
            return;
        }

        var html = '';
        for (var i = 0; i < users.length; i++) {
            var u = users[i];
            var avatarColor = USER_COLORS[i % USER_COLORS.length];
            var initials = userInitials(u.user);

            var serverParts = (u.servers || '').split(',');
            var serverBadges = '';
            for (var j = 0; j < serverParts.length; j++) {
                var s = serverParts[j].trim();
                if (s) serverBadges += serverBadge(s) + ' ';
            }

            var locBadge = '';
            if (u.last_ip) {
                locBadge = u.is_local
                    ? '<span class="svt-user-badge-local">' + SVI18n.e('Local') + '</span>'
                    : '<span class="svt-user-badge-remote">' + SVI18n.e('Remote') + '</span>';
            }

            var activeBadge = u.is_active
                ? '<span class="svt-user-badge-active">' + SVI18n.e('Active now') + '</span>'
                : '';

            var pt = u.play_types || {};
            var dp = pt.direct_play || 0;
            var ds = pt.direct_stream || 0;
            var tc = pt.transcode || 0;
            var ptTotal = dp + ds + tc || 1;
            var dpPct = Math.round((dp / ptTotal) * 100);
            var dsPct = Math.round((ds / ptTotal) * 100);
            var tcPct = 100 - dpPct - dsPct;

            var ptParts = [];
            if (dpPct > 0) ptParts.push(dpPct + '% DP');
            if (dsPct > 0) ptParts.push(dsPct + '% DS');
            if (tcPct > 0) ptParts.push(tcPct + '% TC');
            var ptSummary = ptParts.join(' / ');

            var media = u.media || {};

            html += '<div class="svt-user-card">';

            html += '<div class="svt-user-hd">';
            html += '<div class="svt-user-avatar" style="background:' + avatarColor + ';">' + esc(initials) + '</div>';
            html += '<div class="svt-user-hd__info">';
            html += '<div style="display:flex;align-items:center;gap:6px;">';
            html += '<span class="svt-user-hd__name">' + esc(u.user) + '</span>';
            html += activeBadge;
            html += '</div>';
            html += '<div class="svt-user-hd__meta">' + SVI18n.e('Last seen:') + ' ' + esc(formatDate(u.last_seen));
            if (u.last_ip) html += ' &middot; IP: ' + esc(u.last_ip);
            html += '</div>';
            html += '</div>';
            html += '<div class="svt-user-hd__badges">' + serverBadges + locBadge + '</div>';
            html += '</div>';

            var tint = 'background:' + avatarColor.replace('rgb(', 'rgba(').replace(')', ',.06)') + ';';
            if (avatarColor.charAt(0) === '#') {
                var r = parseInt(avatarColor.slice(1,3),16), g = parseInt(avatarColor.slice(3,5),16), b = parseInt(avatarColor.slice(5,7),16);
                tint = 'background:rgba(' + r + ',' + g + ',' + b + ',.06);';
            }
            html += '<div class="svt-user-stats' + (_hasDownloads ? ' svt-user-stats--dl' : '') + '">';
            html += '<div class="svt-user-stat" style="' + tint + '"><div class="svt-user-stat__val">' + formatNumber(u.plays) + '</div><div class="svt-user-stat__label">' + SVI18n.e('Plays') + '</div></div>';
            html += '<div class="svt-user-stat" style="' + tint + '"><div class="svt-user-stat__val">' + unitsHtml('{hours}h', { hours: formatNumber(u.hours) }) + '</div><div class="svt-user-stat__label">' + SVI18n.e('Watch time') + '</div></div>';
            html += '<div class="svt-user-stat" style="' + tint + '"><div class="svt-user-stat__val" style="color:var(--sv-text-red);">' + formatNumber(media.movie || 0) + '</div><div class="svt-user-stat__label">' + SVI18n.e('Movies') + '</div></div>';
            html += '<div class="svt-user-stat" style="' + tint + '"><div class="svt-user-stat__val" style="color:var(--sv-text-blue);">' + formatNumber(media.episode || 0) + '</div><div class="svt-user-stat__label">' + SVI18n.e('Episodes') + '</div></div>';
            if (_hasDownloads) {
                var plexOnly = serverParts.length === 1 && serverParts[0].trim() === 'plex';
                html += plexOnly
                    ? '<div class="svt-user-stat" style="' + tint + '" title="' + SVI18n.e('Plex does not log downloads') + '"><div class="svt-user-stat__val" style="color:var(--svt-text-dim);">-</div><div class="svt-user-stat__label">' + SVI18n.e('Downloads') + '</div></div>'
                    : '<div class="svt-user-stat" style="' + tint + '"><div class="svt-user-stat__val" style="color:var(--sv-text-green);">' + formatNumber(u.downloads || 0) + '</div><div class="svt-user-stat__label">' + SVI18n.e('Downloads') + '</div></div>';
            }
            html += '<div class="svt-user-stat" style="' + tint + '"><div class="svt-user-stat__val svt-user-stat__val--device">' + esc(u.last_device || '-') + '</div><div class="svt-user-stat__label">' + SVI18n.e('Device') + '</div></div>';
            html += '</div>';

            if (dp + ds + tc > 0) {
            html += '<div class="svt-user-pt">';
            html += '<span class="svt-user-pt__label">' + SVI18n.e('Play types:') + '</span>';
            html += '<div class="svt-user-pt__bar">';
            if (dpPct > 0) html += '<div class="svt-user-pt__seg--dp" style="width:' + dpPct + '%;"></div>';
            if (dsPct > 0) html += '<div class="svt-user-pt__seg--ds" style="width:' + dsPct + '%;"></div>';
            if (tcPct > 0) html += '<div class="svt-user-pt__seg--tc" style="width:' + tcPct + '%;"></div>';
            html += '</div>';
            html += '<span class="svt-user-pt__summary">' + ptSummary + '</span>';
            html += '</div>';
            }

            html += '</div>';
        }
        container.innerHTML = html;
    }).fail(function(xhr) { showFailed(xhr, ['svt-users-container']); });
}

function histGetFilters() {
    return {
        period:      ((document.getElementById('svt-hist-period') || {}).value || '30d'),
        server_type: ((document.getElementById('svt-hist-server') || {}).value || ''),
        user:        ((document.getElementById('svt-hist-user')   || {}).value || ''),
        play_type:   ((document.getElementById('svt-hist-play')   || {}).value || ''),
        media_type:  ((document.getElementById('svt-hist-media')  || {}).value || ''),
        search:      ((document.getElementById('svt-hist-search') || {}).value || ''),
    };
}

function fillUserFilter(id, names) {
    var el = document.getElementById(id);
    if (!el || !names) return;
    var user = el.value;
    if (user && names.indexOf(user) === -1) names = names.concat(user);
    el.innerHTML = '<option value="">' + SVI18n.e('All users') + '</option>' + names.map(function(name) {
        return '<option value="' + esc(name) + '">' + esc(name) + '</option>';
    }).join('');
    el.value = user;
}

function loadDownloads() {
    var period = (document.getElementById('svt-dl-period') || {}).value || '30d';
    var server = (document.getElementById('svt-dl-server') || {}).value || '';
    var user   = (document.getElementById('svt-dl-user') || {}).value || '';
    var extra  = 'period=' + encodeURIComponent(period) + '&page=' + _dlPage + '&per_page=10';
    if (server) extra += '&server=' + encodeURIComponent(server);
    if (user)   extra += '&user='   + encodeURIComponent(user);

    return fetchJson('get_downloads', extra).then(function(data) {
        var t = data.totals || {};
        var set = function(id, v) { var el = document.getElementById(id); if (el) el.textContent = formatNumber(v || 0); };
        set('svt-dl-total',    t.downloads);
        set('svt-dl-users',    t.users);
        set('svt-dl-episodes', t.episodes);
        set('svt-dl-movies',   t.movies);

        var el = document.getElementById('svt-dl-top-media');
        var items = data.top_media || [];
        var html = '';
        if (el) {
            for (var i = 0; i < items.length; i++) {
                var m = items[i];
                html += '<div class="svt-list-item">'
                      + '<div class="svt-media-icon" style="background:' + (MEDIA_COLORS[m.media_type] || MEDIA_COLOR_DEFAULT) + ';color:#fff;"><i class="fa ' + mediaTypeIcon(m.media_type) + '" aria-hidden="true"></i></div>'
                      + '<div class="svt-list-item__info">'
                      +   '<div class="svt-list-item__name" title="' + esc(m.title) + '">' + esc(m.title) + '</div>'
                      +   '<div class="svt-list-item__meta">' + esc(SVI18n.n(m.downloads, '1 download', '{count} downloads')) + ' &middot; ' + esc(SVI18n.n(m.users, '1 user', '{count} users')) + '</div>'
                      + '</div>'
                      + '<div class="svt-list-item__hours">' + m.downloads + '</div>'
                      + '</div>';
            }
            el.innerHTML = html || ('<div class="svt-list__empty">' + SVI18n.e('No data yet') + '</div>');
        }

        el = document.getElementById('svt-dl-top-users');
        items = data.top_users || [];
        html = '';
        if (el) {
            for (var j = 0; j < items.length; j++) {
                var u = items[j];
                html += '<div class="svt-list-item">'
                      + '<div class="svt-avatar" style="background:' + AVATAR_COLORS[j % AVATAR_COLORS.length] + ';">' + esc(userInitials(u.user)) + '</div>'
                      + '<div class="svt-list-item__info">'
                      +   '<div class="svt-list-item__name" title="' + esc(u.user) + '">' + esc(u.user) + '</div>'
                      +   '<div class="svt-list-item__meta">' + serverNames(u.servers) + ' &middot; ' + SVI18n.e('last {ago}', { ago: timeAgo(u.last_at) }) + '</div>'
                      + '</div>'
                      + '<div class="svt-list-item__hours">' + u.downloads + '</div>'
                      + '</div>';
            }
            el.innerHTML = html || ('<div class="svt-list__empty">' + SVI18n.e('No data yet') + '</div>');
        }

        var body = document.getElementById('svt-dl-body');
        var rows = data.recent || [];
        html = '';
        if (body) {
            for (var k = 0; k < rows.length; k++) {
                var r = rows[k];
                html += '<tr>'
                      + '<td>' + esc(formatDate(r.at)) + '</td>'
                      + '<td>' + esc(r.user) + '</td>'
                      + '<td title="' + esc(r.title) + '">' + esc(r.title || SVI18n.t('Unknown')) + '</td>'
                      + '<td title="' + esc(r.server_name) + '">' + serverBadge(r.server_type) + '</td>'
                      + '<td>' + esc(r.device || '-') + '</td>'
                      + '</tr>';
            }
            body.innerHTML = html || ('<tr><td colspan="5" class="svt-table__empty">' + SVI18n.e('No downloads in this period') + '</td></tr>');
        }
        renderPagerFooter('svt-dl-footer', 'dlpage', data.page || 1, data.pages || 1, t.downloads || 0, data.per_page || 10);

        fillUserFilter('svt-dl-user', data.user_names);
    }).fail(function(xhr) { showFailed(xhr, ['svt-dl-top-media', 'svt-dl-top-users', 'svt-dl-body']); });
}

function loadHistoryTab() {
    var f = histGetFilters();
    var extra = 'page=' + _histTabPage + '&per_page=10'
              + '&period=' + encodeURIComponent(f.period);
    if (f.server_type) extra += '&server_type=' + encodeURIComponent(f.server_type);
    if (f.user)        extra += '&user='        + encodeURIComponent(f.user);
    if (f.play_type)   extra += '&play_type='   + encodeURIComponent(f.play_type);
    if (f.media_type)  extra += '&media_type='  + encodeURIComponent(f.media_type);
    if (f.search)      extra += '&search='      + encodeURIComponent(f.search);

    return fetchJson('get_history', extra).then(function(data) {

        var el;
        el = document.getElementById('svt-h-total');
        if (el) el.textContent = formatNumber(data.total || 0);
        el = document.getElementById('svt-h-time');
        if (el) el.innerHTML = unitsHtml('{hours}h', { hours: formatNumber(Math.round((data.total_sec || 0) / 3600 * 10) / 10) });
        el = document.getElementById('svt-h-avg');
        if (el) {
            var avg = Math.round((data.avg_sec || 0) / 60);
            el.innerHTML = avg >= 60
                ? unitsHtml('{hours}h {minutes}m', { hours: Math.floor(avg / 60), minutes: avg % 60 })
                : unitsHtml('{minutes}m', { minutes: avg });
        }
        el = document.getElementById('svt-h-remote');
        if (el) {
            var rp = data.remote_pct || 0;
            el.textContent = rp + '%';
            el.style.color = rp > 50 ? 'var(--sv-text-red)' : '';
        }

        fillUserFilter('svt-hist-user', data.user_list);

        var body = document.getElementById('svt-hist-body');
        if (!body) return;

        var rows = data.rows || [];
        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="7" class="svt-table__empty">' + SVI18n.e('No history found') + '</td></tr>';
            renderHistFooter(0, 0, 0, 0);
            return;
        }

        var html = '';
        for (var i = 0; i < rows.length; i++) {
            var r = rows[i];
            var avatarColor = USER_COLORS[hashStr(r.user) % USER_COLORS.length];
            var initials = userInitials(r.user);
            var titleIcon = mediaTypeIcon(r.media_type);
            var ipHtml = '';
            if (r.ip_address) {
                var locTag = r.is_local
                    ? '<span class="svt-ip-tag svt-ip-tag--local">L</span>'
                    : '<span class="svt-ip-tag svt-ip-tag--remote">R</span>';
                ipHtml = esc(r.ip_address) + ' ' + locTag;
            }

            html += '<tr>';
            html += '<td>' + esc(formatDate(r.ended_at)) + '</td>';
            html += '<td><div class="svt-hist-user">';
            html += '<div class="svt-hist-user__avatar" style="background:' + avatarColor + ';">' + esc(initials) + '</div>';
            html += '<span>' + esc(r.user) + '</span></div></td>';
            html += '<td><i class="fa ' + titleIcon + ' svt-title-icon" aria-hidden="true"></i> ' + esc(r.title) + '</td>';
            html += '<td>' + serverBadge(r.server_type) + '</td>';
            html += '<td>' + playBadge(r.play_type) + '</td>';
            html += '<td>' + ipHtml + '</td>';
            html += '<td style="font-weight:500;">' + esc(r.duration) + '</td>';
            html += '</tr>';
        }
        body.innerHTML = html;

        renderHistFooter(data.page || 1, data.pages || 1, data.total || 0, data.per_page || 10);
    }).fail(function(xhr) {
        showFailed(xhr, ['svt-hist-body']);
        renderHistFooter(0, 0, 0, 0);
    });
}

function renderHistFooter(page, pages, total, perPage) {
    renderPagerFooter('svt-hist-footer', 'histpage', page, pages, total, perPage);
}

function renderPagerFooter(elId, attr, page, pages, total, perPage) {
    var el = document.getElementById(elId);
    if (!el) return;

    if (total === 0) { el.innerHTML = ''; return; }

    var start = ((page - 1) * perPage) + 1;
    var end   = Math.min(page * perPage, total);

    var html = '<span class="svt-hist-footer__info">' + esc(SVI18n.n(total, 'Showing 1 entry', 'Showing {from}-{to} of {total} entries', { from: start, to: end, total: total })) + '</span>';
    html += '<div class="svt-hist-footer__pages">';

    html += '<button class="svt-page-btn" data-' + attr + '="' + (page - 1) + '"' + (page <= 1 ? ' disabled' : '') + '>&laquo;</button>';

    var s = Math.max(1, page - 3);
    var e = Math.min(pages, s + 6);
    if (e - s < 6) s = Math.max(1, e - 6);
    for (var p = s; p <= e; p++) {
        html += '<button class="svt-page-btn' + (p === page ? ' svt-page-btn--active' : '') + '" data-' + attr + '="' + p + '">' + p + '</button>';
    }

    html += '<button class="svt-page-btn" data-' + attr + '="' + (page + 1) + '"' + (page >= pages ? ' disabled' : '') + '>&raquo;</button>';
    html += '</div>';

    el.innerHTML = html;
}

function histExportCsv() {
    var f = histGetFilters();
    var extra = 'export=1&period=' + encodeURIComponent(f.period);
    if (f.server_type) extra += '&server_type=' + encodeURIComponent(f.server_type);
    if (f.user)        extra += '&user='        + encodeURIComponent(f.user);
    if (f.play_type)   extra += '&play_type='   + encodeURIComponent(f.play_type);
    if (f.media_type)  extra += '&media_type='  + encodeURIComponent(f.media_type);
    if (f.search)      extra += '&search='      + encodeURIComponent(f.search);

    fetchJson('get_history', extra).then(function(data) {
        var allRows = data.rows || [];
        if (!allRows.length) return;

        var bom = '\uFEFF';
        var csv = bom + 'Date,User,Title,Media Type,Server,Play Type,IP,Local/Remote,Duration\n';
        for (var i = 0; i < allRows.length; i++) {
            var r = allRows[i];
            csv += '"' + formatDate(r.ended_at).replace(/"/g, '""') + '",'
                 + '"' + (r.user || '').replace(/"/g, '""') + '",'
                 + '"' + (r.title || '').replace(/"/g, '""') + '",'
                 + '"' + (r.media_type || '').replace(/"/g, '""') + '",'
                 + '"' + (r.server_type || '').replace(/"/g, '""') + '",'
                 + '"' + (r.play_type || '').replace(/"/g, '""') + '",'
                 + '"' + (r.ip_address || '').replace(/"/g, '""') + '",'
                 + '"' + (r.is_local ? 'Local' : 'Remote') + '",'
                 + '"' + (r.duration || '').replace(/"/g, '""') + '"\n';
        }

        var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'streamviewer-history.csv';
        a.click();
        URL.revokeObjectURL(url);
    });
}

function hashStr(s) {
    var h = 0;
    for (var i = 0; i < (s || '').length; i++) {
        h = ((h << 5) - h) + s.charCodeAt(i);
        h |= 0;
    }
    return Math.abs(h);
}

function grTick() { return _chartColors.tickColor; }
function grGrid() { return _light ? 'rgba(0,0,0,.08)' : 'rgba(255,255,255,.06)'; }
function grTooltipBg() { return _light ? '#fff' : '#1a1a1a'; }
function grTooltipText() { return _light ? '#333' : '#e0e0e0'; }
function grTooltipBorder() { return _light ? '#ddd' : '#3a3a3a'; }

function grMakeChart(id, cfg) {
    if (_graphCharts[id]) _graphCharts[id].destroy();
    var canvas = document.getElementById(id);
    if (!canvas) return null;
    _graphCharts[id] = new Chart(canvas.getContext('2d'), cfg);
    return _graphCharts[id];
}

function grBaseTooltip() {
    return { backgroundColor: grTooltipBg(), titleColor: grTooltipText(), bodyColor: grTooltipText(), borderColor: grTooltipBorder(), borderWidth: 1, cornerRadius: 6, padding: 8 };
}

function grFormatDate(d) {
    var p = (d || '').split('-');
    return p.length === 3 ? SVI18n.t('{month}/{day}', { month: parseInt(p[1],10), day: parseInt(p[2],10) }) : d;
}

function grBuildLegend(el, items) {
    if (!el) return;
    var html = '';
    for (var i = 0; i < items.length; i++) {
        html += '<span><i style="background:' + items[i].color + ';"></i>' + esc(items[i].label) + '</span>';
    }
    el.innerHTML = html;
}

function loadGraphs() {
    var url = API + '?action=get_graph_data'
            + '&_svt=' + encodeURIComponent(_token)
            + '&period=' + encodeURIComponent(_graphsPeriod);

    var sub = document.querySelector('#svtPanelGraphs .svt-header__sub');
    if (sub && !sub.hasAttribute('data-text')) sub.setAttribute('data-text', sub.textContent);

    return $.ajax({ url: url, dataType: 'json', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function(data) {
        if (sub) sub.textContent = sub.getAttribute('data-text');

        var wt = data.watch_time_daily || [];
        var wtLabels = [], wtPlex = [], wtJf = [], wtEmby = [], wtTofa = [], wtSilo = [];
        for (var i = 0; i < wt.length; i++) {
            wtLabels.push(grFormatDate(wt[i].date));
            wtPlex.push(wt[i].plex || 0);
            wtJf.push(wt[i].jellyfin || 0);
            wtEmby.push(wt[i].emby || 0);
            wtTofa.push(wt[i].tofa || 0);
            wtSilo.push(wt[i].silo || 0);
        }
        var wtAll = [
            { type: 'plex',     color: '#e5a00d', label: 'Plex',     data: wtPlex, bg: 'rgba(229,160,13,.1)'  },
            { type: 'jellyfin', color: '#00a4dc', label: 'Jellyfin', data: wtJf,   bg: 'rgba(0,164,220,.08)' },
            { type: 'emby',     color: '#52b54b', label: 'Emby',     data: wtEmby, bg: 'rgba(82,181,75,.08)' },
            { type: 'tofa',     color: '#b183ef', label: 'Tofa',     data: wtTofa, bg: 'rgba(177,131,239,.08)' },
            { type: 'silo',     color: '#f0716a', label: 'Silo',     data: wtSilo, bg: 'rgba(240,113,106,.08)' },
        ];
        var wtLegend = [], wtDatasets = [];
        for (var wi = 0; wi < wtAll.length; wi++) {
            if (!_hasServerType(wtAll[wi].type)) continue;
            wtLegend.push({ color: wtAll[wi].color, label: wtAll[wi].label });
            wtDatasets.push({
                label: wtAll[wi].label, data: wtAll[wi].data,
                borderColor: wtAll[wi].color, backgroundColor: wtAll[wi].bg,
                fill: true, tension: 0.3, borderWidth: 2, pointRadius: 2,
            });
        }
        grBuildLegend(document.getElementById('svt-gr-legend-wt'), wtLegend);
        grMakeChart('svt-gr-watchtime', {
            type: 'line',
            data: { labels: wtLabels, datasets: wtDatasets },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: grBaseTooltip() },
                scales: { x: { ticks: { color: grTick(), font: { size: 15 } }, grid: { display: false } },
                          y: { ticks: { color: grTick(), font: { size: 15 }, callback: function(v) { return hoursText(v); } }, grid: { color: grGrid() }, beginAtZero: true } },
                interaction: { mode: 'index', intersect: false } }
        });

        var ph = data.peak_hours || [];
        var phLabels = [];
        for (var h = 0; h < 24; h++) phLabels.push(h.toString());
        grMakeChart('svt-gr-peak', {
            type: 'bar',
            data: { labels: phLabels, datasets: [{ data: ph, backgroundColor: 'rgba(229,160,13,.7)', borderRadius: 2, maxBarThickness: 20 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { title: function(it) { return it[0].label + ':00'; }, label: function(it) { return SVI18n.n(it.parsed.y, '1 play', '{count} plays'); } } }) },
                scales: { x: { ticks: { color: grTick(), font: { size: 14 } }, grid: { display: false } },
                          y: { ticks: { color: grTick(), font: { size: 15 }, precision: 0 }, grid: { color: grGrid() }, beginAtZero: true } } }
        });

        var pd = data.play_type_dist || {};
        var pdTotal = (pd.direct_play || 0) + (pd.direct_stream || 0) + (pd.transcode || 0) || 1;
        grBuildLegend(document.getElementById('svt-gr-legend-pt'), [
            { color: '#4caf50', label: SVI18n.t('Direct play') + ' ' + Math.round((pd.direct_play||0)/pdTotal*100) + '%' },
            { color: '#2196f3', label: SVI18n.t('Direct stream') + ' ' + Math.round((pd.direct_stream||0)/pdTotal*100) + '%' },
            { color: '#ff9800', label: SVI18n.t('Transcode') + ' ' + Math.round((pd.transcode||0)/pdTotal*100) + '%' },
        ]);
        grMakeChart('svt-gr-playtype', {
            type: 'doughnut',
            data: { labels: [SVI18n.t('Direct play'),SVI18n.t('Direct stream'),SVI18n.t('Transcode')], datasets: [{ data: [pd.direct_play||0, pd.direct_stream||0, pd.transcode||0], backgroundColor: ['#4caf50','#2196f3','#ff9800'], borderWidth: 0 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: grBaseTooltip() }, cutout: '60%' }
        });

        var md = data.media_type_dist || {};
        var mdTotal = (md.movie||0) + (md.episode||0) + (md.track||0) || 1;
        grBuildLegend(document.getElementById('svt-gr-legend-mt'), [
            { color: '#c0392b', label: SVI18n.t('Movies') + ' ' + Math.round((md.movie||0)/mdTotal*100) + '%' },
            { color: '#2980b9', label: SVI18n.t('Episodes') + ' ' + Math.round((md.episode||0)/mdTotal*100) + '%' },
            { color: '#8e44ad', label: SVI18n.t('Music') + ' ' + Math.round((md.track||0)/mdTotal*100) + '%' },
        ]);
        grMakeChart('svt-gr-mediatype', {
            type: 'doughnut',
            data: { labels: [SVI18n.t('Movies'),SVI18n.t('Episodes'),SVI18n.t('Music')], datasets: [{ data: [md.movie||0, md.episode||0, md.track||0], backgroundColor: ['#c0392b','#2980b9','#8e44ad'], borderWidth: 0 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: grBaseTooltip() }, cutout: '60%' }
        });

        var ua = data.user_activity || [];
        var uaLabels = [], uaData = [], uaColors = [];
        for (var u = 0; u < ua.length; u++) {
            uaLabels.push(ua[u].user);
            uaData.push(ua[u].hours);
            uaColors.push(USER_COLORS[u % USER_COLORS.length]);
        }
        var uaWrap = document.getElementById('svt-gr-users');
        if (uaWrap) uaWrap = uaWrap.parentNode;
        if (uaWrap) uaWrap.style.height = Math.max(154, ua.length * 42 + 40) + 'px';
        grMakeChart('svt-gr-users', {
            type: 'bar',
            data: { labels: uaLabels, datasets: [{ data: uaData, backgroundColor: uaColors, borderRadius: 4, maxBarThickness: 20 }] },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { label: function(it) { return hoursText(it.parsed.x); } } }) },
                scales: { x: { ticks: { color: grTick(), font: { size: 15 }, maxRotation: 0, autoSkipPadding: 12, callback: function(v) { return hoursText(v); } }, grid: { color: grGrid() }, beginAtZero: true },
                          y: { ticks: { color: grTick(), font: { size: 16 } }, grid: { display: false } } } }
        });

        var lr = data.local_remote_daily || [];
        var lrLabels = [], lrLocal = [], lrRemote = [];
        var lrTotalL = 0, lrTotalR = 0;
        for (var d = 0; d < lr.length; d++) {
            lrLabels.push(grFormatDate(lr[d].date));
            lrLocal.push(lr[d].local || 0);
            lrRemote.push(lr[d].remote || 0);
            lrTotalL += (lr[d].local || 0);
            lrTotalR += (lr[d].remote || 0);
        }
        var lrSum = lrTotalL + lrTotalR || 1;
        grBuildLegend(document.getElementById('svt-gr-legend-lr'), [
            { color: '#4caf50', label: SVI18n.t('Local') + ' ' + Math.round(lrTotalL/lrSum*100) + '%' },
            { color: '#c62828', label: SVI18n.t('Remote') + ' ' + Math.round(lrTotalR/lrSum*100) + '%' },
        ]);
        grMakeChart('svt-gr-localremote', {
            type: 'bar',
            data: { labels: lrLabels, datasets: [
                { label: SVI18n.t('Local'), data: lrLocal, backgroundColor: '#4caf50', borderRadius: 2, maxBarThickness: 20 },
                { label: SVI18n.t('Remote'), data: lrRemote, backgroundColor: '#c62828', borderRadius: 2, maxBarThickness: 20 },
            ]},
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: grBaseTooltip() },
                scales: { x: { stacked: true, ticks: { color: grTick(), font: { size: 11 }, maxRotation: 0 }, grid: { display: false } },
                          y: { stacked: true, ticks: { color: grTick(), font: { size: 15 }, precision: 0 }, grid: { color: grGrid() }, beginAtZero: true } },
                interaction: { mode: 'index', intersect: false } }
        });

        var bw = data.bandwidth_daily || [];
        var bwLabels = [], bwData = [];
        for (var b = 0; b < bw.length; b++) {
            bwLabels.push(grFormatDate(bw[b].date));
            bwData.push(bw[b].avg_mbps || 0);
        }
        grMakeChart('svt-gr-bandwidth', {
            type: 'line',
            data: { labels: bwLabels, datasets: [{ data: bwData, borderColor: '#2196f3', backgroundColor: 'rgba(33,150,243,.12)', fill: true, tension: 0.4, borderWidth: 2, pointRadius: 2 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { label: function(it) { return it.parsed.y + ' Mbps'; } } }) },
                scales: { x: { ticks: { color: grTick(), font: { size: 15 } }, grid: { display: false } },
                          y: { ticks: { color: grTick(), font: { size: 15 }, callback: function(v) { return v + ' Mbps'; } }, grid: { color: grGrid() }, beginAtZero: true } } }
        });

        var dow = data.plays_by_dow || [];
        var dowLabels = [SVI18n.t('Sun'),SVI18n.t('Mon'),SVI18n.t('Tue'),SVI18n.t('Wed'),SVI18n.t('Thu'),SVI18n.t('Fri'),SVI18n.t('Sat')];
        var dowColors = [];
        var dowMax = Math.max.apply(null, dow.length ? dow : [0]);
        for (var di = 0; di < 7; di++) {
            dowColors.push((dow[di] || 0) === dowMax && dowMax > 0 ? '#e5a00d' : 'rgba(229,160,13,.5)');
        }
        grMakeChart('svt-gr-dow', {
            type: 'bar',
            data: { labels: dowLabels, datasets: [{ data: dow, backgroundColor: dowColors, borderRadius: 2, maxBarThickness: 20 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { label: function(it) { return SVI18n.n(it.parsed.y, '1 play', '{count} plays'); } } }) },
                scales: { x: { ticks: { color: grTick(), font: { size: 14 } }, grid: { display: false } },
                          y: { ticks: { color: grTick(), font: { size: 14 }, precision: 0 }, grid: { color: grGrid() }, beginAtZero: true } } }
        });

        var mp = data.plays_per_month || [];
        var monthNames = [SVI18n.t('Jan'),SVI18n.t('Feb'),SVI18n.t('Mar'),SVI18n.t('Apr'),SVI18n.t('May'),SVI18n.t('Jun'),SVI18n.t('Jul'),SVI18n.t('Aug'),SVI18n.t('Sep'),SVI18n.t('Oct'),SVI18n.t('Nov'),SVI18n.t('Dec')];
        var mpLookup = {};
        for (var mi = 0; mi < mp.length; mi++) {
            mpLookup[mp[mi].month || ''] = mp[mi];
        }
        var mpLabels = [], mpPlays = [], mpHours = [];
        var now = new Date();
        for (var m = 0; m < 12; m++) {
            var key = now.getFullYear() + '-' + (m + 1 < 10 ? '0' : '') + (m + 1);
            mpLabels.push(monthNames[m]);
            var entry = mpLookup[key];
            mpPlays.push(entry ? (entry.plays || 0) : 0);
            mpHours.push(entry ? (entry.hours || 0) : 0);
        }
        grMakeChart('svt-gr-monthly', {
            type: 'bar',
            data: { labels: mpLabels, datasets: [{ data: mpPlays, backgroundColor: 'rgba(0,164,220,.7)', borderRadius: 2, maxBarThickness: 20 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { label: function(it) { var h = mpHours[it.dataIndex] || 0; return SVI18n.n(it.parsed.y, '1 play ({hours}h)', '{count} plays ({hours}h)', { count: it.parsed.y, hours: h }); } } }) },
                scales: { x: { ticks: { color: grTick(), font: { size: 13 } }, grid: { display: false } },
                          y: { ticks: { color: grTick(), font: { size: 14 }, precision: 0 }, grid: { color: grGrid() }, beginAtZero: true } } }
        });

        var td = data.top_devices || [];
        var tdLabels = [], tdData = [], tdColors = [];
        for (var ti = 0; ti < td.length; ti++) {
            tdLabels.push(td[ti].device);
            tdData.push(td[ti].plays);
            tdColors.push(AVATAR_COLORS[ti % AVATAR_COLORS.length]);
        }
        var tdWrap = document.getElementById('svt-gr-devices');
        if (tdWrap) tdWrap = tdWrap.parentNode;
        if (tdWrap) tdWrap.style.height = Math.max(154, td.length * 42 + 40) + 'px';
        grMakeChart('svt-gr-devices', {
            type: 'bar',
            data: { labels: tdLabels, datasets: [{ data: tdData, backgroundColor: tdColors, borderRadius: 4, maxBarThickness: 20 }] },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { label: function(it) { var h = td[it.dataIndex] ? td[it.dataIndex].hours : 0; return SVI18n.n(it.parsed.x, '1 play ({hours}h)', '{count} plays ({hours}h)', { count: it.parsed.x, hours: h }); } } }) },
                scales: { x: { ticks: { color: grTick(), font: { size: 14 }, precision: 0 }, grid: { color: grGrid() }, beginAtZero: true },
                          y: { ticks: { color: grTick(), font: { size: 13 } }, grid: { display: false } } } }
        });

        var la = data.library_activity || [];
        var laLabels = [], laData = [], laColors = [];
        for (var li = 0; li < la.length; li++) {
            laLabels.push([la[li].server, SVI18n.t(la[li].type)].filter(Boolean).join(' - '));
            laData.push(la[li].plays);
            laColors.push(AVATAR_COLORS[li % AVATAR_COLORS.length]);
        }
        var laWrap = document.getElementById('svt-gr-libraries');
        if (laWrap) laWrap = laWrap.parentNode;
        if (laWrap) laWrap.style.height = Math.max(154, la.length * 42 + 40) + 'px';
        grMakeChart('svt-gr-libraries', {
            type: 'bar',
            data: { labels: laLabels, datasets: [{ data: laData, backgroundColor: laColors, borderRadius: 4, maxBarThickness: 20 }] },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { label: function(it) { var h = la[it.dataIndex] ? la[it.dataIndex].hours : 0; return SVI18n.n(it.parsed.x, '1 play ({hours}h)', '{count} plays ({hours}h)', { count: it.parsed.x, hours: h }); } } }) },
                scales: { x: { ticks: { color: grTick(), font: { size: 14 }, precision: 0 }, grid: { color: grGrid() }, beginAtZero: true },
                          y: { ticks: { color: grTick(), font: { size: 13 } }, grid: { display: false } } } }
        });

        var cs = data.concurrent_daily || [];
        var csLabels = [], csData = [];
        for (var ci = 0; ci < cs.length; ci++) {
            csLabels.push(grFormatDate(cs[ci].date));
            csData.push(cs[ci].peak || 0);
        }
        grMakeChart('svt-gr-concurrent', {
            type: 'line',
            data: { labels: csLabels, datasets: [{ data: csData, borderColor: '#e91e63', backgroundColor: 'rgba(233,30,99,.1)', fill: true, tension: 0.3, borderWidth: 2, pointRadius: 2, stepped: 'middle' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { label: function(it) { return SVI18n.n(it.parsed.y, '1 concurrent', '{count} concurrent'); } } }) },
                scales: { x: { ticks: { color: grTick(), font: { size: 15 } }, grid: { display: false } },
                          y: { ticks: { color: grTick(), font: { size: 15 }, precision: 0, stepSize: 1 }, grid: { color: grGrid() }, beginAtZero: true } } }
        });

        var RES_COLORS = ['#e5a00d','#2196f3','#4caf50','#e91e63','#9c27b0','#ff5722','#00bcd4','#8bc34a'];
        var sr = data.source_res_dist || [];
        var srLabels = [], srData = [], srColors = [];
        var srTotal = 0;
        for (var si = 0; si < sr.length; si++) srTotal += sr[si].count;
        srTotal = srTotal || 1;
        var srLegendItems = [];
        for (var si = 0; si < sr.length; si++) {
            var lbl = sr[si].label === '4k' ? '4K' : sr[si].label + 'p';
            srLabels.push(lbl);
            srData.push(sr[si].count);
            srColors.push(RES_COLORS[si % RES_COLORS.length]);
            srLegendItems.push({ color: RES_COLORS[si % RES_COLORS.length], label: lbl + ' ' + Math.round(sr[si].count / srTotal * 100) + '%' });
        }
        grBuildLegend(document.getElementById('svt-gr-legend-srcres'), srLegendItems);
        if (sr.length > 0) {
            grMakeChart('svt-gr-srcres', {
                type: 'doughnut',
                data: { labels: srLabels, datasets: [{ data: srData, backgroundColor: srColors, borderWidth: 0 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: grBaseTooltip() }, cutout: '60%' }
            });
        }

        var stm = data.stream_res_dist || [];
        var stmLabels = [], stmData = [], stmColors = [];
        var stmTotal = 0;
        for (var sti = 0; sti < stm.length; sti++) stmTotal += stm[sti].count;
        stmTotal = stmTotal || 1;
        var stmLegendItems = [];
        for (var sti = 0; sti < stm.length; sti++) {
            var slbl = stm[sti].label === '4k' ? '4K' : stm[sti].label + 'p';
            stmLabels.push(slbl);
            stmData.push(stm[sti].count);
            stmColors.push(RES_COLORS[sti % RES_COLORS.length]);
            stmLegendItems.push({ color: RES_COLORS[sti % RES_COLORS.length], label: slbl + ' ' + Math.round(stm[sti].count / stmTotal * 100) + '%' });
        }
        grBuildLegend(document.getElementById('svt-gr-legend-stmres'), stmLegendItems);
        if (stm.length > 0) {
            grMakeChart('svt-gr-stmres', {
                type: 'doughnut',
                data: { labels: stmLabels, datasets: [{ data: stmData, backgroundColor: stmColors, borderWidth: 0 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: grBaseTooltip() }, cutout: '60%' }
            });
        }

        var cb = data.completion_buckets || [0,0,0,0];
        var cbLabels = ['0-25%', '25-50%', '50-75%', '75-100%'];
        var cbColors = ['#c62828', '#ff9800', '#2196f3', '#4caf50'];
        grMakeChart('svt-gr-completion', {
            type: 'bar',
            data: { labels: cbLabels, datasets: [{ data: cb, backgroundColor: cbColors, borderRadius: 2, maxBarThickness: 20 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { label: function(it) { return SVI18n.n(it.parsed.y, '1 play', '{count} plays'); } } }) },
                scales: { x: { ticks: { color: grTick(), font: { size: 14 } }, grid: { display: false } },
                          y: { ticks: { color: grTick(), font: { size: 14 }, precision: 0 }, grid: { color: grGrid() }, beginAtZero: true } } }
        });

        var pc = data.plays_by_country || [];
        var pcLabels = [], pcData = [], pcColors = [];
        for (var pi = 0; pi < pc.length; pi++) {
            pcLabels.push(pc[pi].country);
            pcData.push(pc[pi].plays);
            pcColors.push(AVATAR_COLORS[pi % AVATAR_COLORS.length]);
        }
        var pcWrap = document.getElementById('svt-gr-country');
        if (pcWrap) pcWrap = pcWrap.parentNode;
        if (pcWrap) pcWrap.style.height = Math.max(154, pc.length * 42 + 40) + 'px';
        if (pc.length > 0) {
            grMakeChart('svt-gr-country', {
                type: 'bar',
                data: { labels: pcLabels, datasets: [{ data: pcData, backgroundColor: pcColors, borderRadius: 4, maxBarThickness: 20 }] },
                options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { label: function(it) { return SVI18n.n(it.parsed.x, '1 play', '{count} plays'); } } }) },
                    scales: { x: { ticks: { color: grTick(), font: { size: 14 }, precision: 0 }, grid: { color: grGrid() }, beginAtZero: true },
                              y: { ticks: { color: grTick(), font: { size: 13 } }, grid: { display: false } } } }
            });
        }

        var tl = data.top_locations || [];
        var tlLabels = [], tlData = [], tlColors = [];
        for (var tli = 0; tli < tl.length; tli++) {
            tlLabels.push(tl[tli].city + ', ' + tl[tli].country_code);
            tlData.push(tl[tli].plays);
            tlColors.push(AVATAR_COLORS[tli % AVATAR_COLORS.length]);
        }
        var tlWrap = document.getElementById('svt-gr-locations');
        if (tlWrap) tlWrap = tlWrap.parentNode;
        if (tlWrap) tlWrap.style.height = Math.max(154, tl.length * 42 + 40) + 'px';
        if (tl.length > 0) {
            grMakeChart('svt-gr-locations', {
                type: 'bar',
                data: { labels: tlLabels, datasets: [{ data: tlData, backgroundColor: tlColors, borderRadius: 4, maxBarThickness: 20 }] },
                options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: $.extend(grBaseTooltip(), { callbacks: { label: function(it) { return SVI18n.n(it.parsed.x, '1 play', '{count} plays'); } } }) },
                    scales: { x: { ticks: { color: grTick(), font: { size: 14 }, precision: 0 }, grid: { color: grGrid() }, beginAtZero: true },
                              y: { ticks: { color: grTick(), font: { size: 13 } }, grid: { display: false } } } }
            });
        }
    }).fail(function(xhr) {
        if (sub) sub.textContent = failText(xhr);
    });
}

function loadAlerts() {
    var contentEl = document.getElementById('svt-alerts-content');
    if (contentEl) contentEl.innerHTML = '<div class="svt-table__empty">' + SVI18n.e('Loading...') + '</div>';

    return $.ajax({
        url: API + '?action=get_alerts&period=' + encodeURIComponent(_alertsPeriod)
             + '&_svt=' + encodeURIComponent(_token),
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).done(function(d) {
        renderAlerts(d);
    }).fail(function(xhr) {
        showFailed(xhr, ['svt-alerts-content']);
    });
}

function renderAlerts(d) {

    var totalEl = document.getElementById('svt-al-total');
    var bufEl   = document.getElementById('svt-al-buffering');
    var inacEl  = document.getElementById('svt-al-inactive');
    var tcEl    = document.getElementById('svt-al-transcode');

    if (totalEl) totalEl.textContent = d.alert_count || '0';
    if (bufEl)   bufEl.textContent   = (d.buffering || []).length;
    if (inacEl)  inacEl.textContent  = (d.inactive || []).length;
    if (tcEl) {
        tcEl.textContent = (d.transcode ? d.transcode.tc_pct : 0) + '%';
        var tcSev = d.transcode ? d.transcode.severity : 'ok';
        tcEl.style.color = 'var(--sv-text-' + (tcSev === 'critical' ? 'red' : tcSev === 'warning' ? 'amber' : 'emerald') + ')';
    }

    var html = '';

    html += renderAlertSection(
        'buffering',
        'fa-exclamation-circle',
        SVI18n.t('Buffering warnings'),
        SVI18n.t('Titles with multiple short sessions (under 2 min) may indicate playback issues'),
        d.buffering || [],
        function(items) {
            if (!items.length) return '<div class="svt-alert-none"><i class="fa fa-check-circle"></i>' + SVI18n.e('No buffering issues detected') + '</div>';
            var h = '';
            for (var i = 0; i < items.length; i++) {
                var it = items[i];
                var sev = it.cnt >= 5 ? 'critical' : 'warning';
                h += '<div class="svt-alert-item">';
                h += '<div class="svt-alert-item__icon svt-alert-item__icon--' + sev + '"><i class="fa fa-refresh"></i></div>';
                h += '<div class="svt-alert-item__text">' + SVI18n.h('{title} restarted {count} times by {user}', { title: '<strong>' + esc(it.title) + '</strong>', count: it.cnt, user: esc(it.user) }) + '</div>';
                h += '<div class="svt-alert-item__meta">' + SVI18n.e('avg {duration}', { duration: formatDuration(it.avg_dur) }) + ' / ' + serverBadge(it.server_type) + '</div>';
                h += '</div>';
            }
            return h;
        }
    );

    html += renderAlertSection(
        'inactive',
        'fa-user-times',
        SVI18n.t('Inactive users'),
        SVI18n.t('Users with no streaming activity in the selected period'),
        d.inactive || [],
        function(items) {
            if (!items.length) return '<div class="svt-alert-none"><i class="fa fa-check-circle"></i>' + SVI18n.e('All users are active') + '</div>';
            var h = '';
            for (var i = 0; i < items.length; i++) {
                var it = items[i];
                var lastDate = new Date(it.last_seen * 1000);
                var daysAgo = Math.floor((Date.now() - lastDate.getTime()) / 86400000);
                var sev = daysAgo > 60 ? 'critical' : 'warning';
                h += '<div class="svt-alert-item">';
                h += '<div class="svt-alert-item__icon svt-alert-item__icon--' + sev + '"><i class="fa fa-user"></i></div>';
                h += '<div class="svt-alert-item__text">' + SVI18n.h(it.total_plays === 1 ? '{user} has 1 play in total' : '{user} has {count} total plays', { user: '<strong>' + esc(it.user) + '</strong>', count: it.total_plays }) + '</div>';
                h += '<div class="svt-alert-item__meta">' + SVI18n.e('last seen {days}d ago', { days: daysAgo }) + '</div>';
                h += '</div>';
            }
            return h;
        }
    );

    var tc = d.transcode || { tc_pct: 0, severity: 'ok', total: 0, tc_count: 0, users: [] };
    html += renderAlertSection(
        'transcode',
        'fa-microchip',
        SVI18n.t('Transcode ratio'),
        tc.severity === 'critical' ? SVI18n.t('High transcode ratio may indicate need for hardware upgrade')
            : tc.severity === 'warning' ? SVI18n.t('Moderate transcode ratio, monitor for changes')
            : SVI18n.t('Transcode ratio is healthy'),
        [tc],
        function() {
            var h = '';

            h += '<div class="svt-tc-gauge">';
            h += '<div class="svt-tc-gauge__bar"><div class="svt-tc-gauge__fill svt-tc-gauge__fill--' + tc.severity + '" style="width:' + tc.tc_pct + '%;"></div></div>';
            h += '<div class="svt-tc-gauge__pct svt-tc-gauge__pct--' + tc.severity + '">' + tc.tc_pct + '%</div>';
            h += '</div>';
            h += '<div class="svt-alert-item" style="border:0;">';
            h += '<div class="svt-alert-item__text">' + esc(SVI18n.n(tc.tc_count, '1 of {total} streams used transcoding', '{count} of {total} streams used transcoding', { count: tc.tc_count, total: tc.total })) + '</div>';
            h += '</div>';

            if (tc.users && tc.users.length) {
                h += '<div style="margin-top:.75rem;font-size:1.1rem;font-weight:600;color:var(--svt-text-mid);">' + SVI18n.e('Top transcode users') + '</div>';
                for (var i = 0; i < tc.users.length; i++) {
                    var u = tc.users[i];
                    var uSev = (u.tc_pct || 0) >= 70 ? 'critical' : (u.tc_pct || 0) >= 40 ? 'warning' : 'ok';
                    h += '<div class="svt-alert-item">';
                    h += '<div class="svt-alert-item__icon svt-alert-item__icon--' + uSev + '"><i class="fa fa-user"></i></div>';
                    h += '<div class="svt-alert-item__text">' + SVI18n.h(u.tc_plays === 1 ? '{user} 1 transcode' : '{user} {count} transcodes', { user: '<strong>' + esc(u.user) + '</strong>', count: u.tc_plays }) + '</div>';
                    h += '<div class="svt-alert-item__meta">' + SVI18n.e('{percent}% of their plays', { percent: u.tc_pct || 0 }) + '</div>';
                    h += '</div>';
                }
            }
            return h;
        }
    );

    var contentEl = document.getElementById('svt-alerts-content');
    if (contentEl) contentEl.innerHTML = html;

    var headers = document.querySelectorAll('#svt-alerts-content .svt-alert-section__hd');
    for (var i = 0; i < headers.length; i++) {
        headers[i].addEventListener('click', function() {
            var body = this.nextElementSibling;
            var arrow = this.querySelector('.svt-alert-section__chevron');
            if (!body) return;
            var hidden = !body.classList.contains('svt-alert-section__body--hidden');
            body.classList.toggle('svt-alert-section__body--hidden');
            if (arrow) arrow.className = 'fa ' + (hidden ? 'fa-chevron-down' : 'fa-chevron-up') + ' svt-alert-section__chevron';
        });
    }
}

function renderAlertSection(id, icon, title, subtitle, items, renderFn) {
    var count = items.length;
    var sev = 'ok';
    if (id === 'transcode') {
        sev = (items[0] && items[0].severity) || 'ok';
        count = items[0] ? items[0].tc_pct + '%' : '0%';
    } else if (count > 0) {
        sev = 'warning';
        if (count >= 5) sev = 'critical';
    }
    if (id !== 'transcode' && count === 0) sev = 'ok';

    var h = '<div class="svt-alert-section">';
    h += '<div class="svt-alert-section__hd">';
    h += '<div class="svt-alert-section__icon svt-alert-section__icon--' + sev + '"><i class="fa ' + icon + '"></i></div>';
    h += '<div class="svt-alert-section__title">' + esc(title) + '</div>';
    h += '<span class="svt-alert-section__count svt-alert-section__count--' + sev + '">' + count + '</span>';
    h += '<i class="fa fa-chevron-up svt-alert-section__chevron"></i>';
    h += '</div>';
    h += '<div class="svt-alert-section__body">';
    if (subtitle) h += '<div style="font-size:1rem;color:var(--svt-text-dim);margin-bottom:.75rem;">' + esc(subtitle) + '</div>';
    h += renderFn(items);
    h += '</div></div>';
    return h;
}

function formatDuration(sec) {
    sec = Math.round(sec || 0);
    if (sec < 60) return sec + 's';
    var m = Math.floor(sec / 60);
    var s = sec % 60;
    return m + ':' + (s < 10 ? '0' : '') + s;
}

var _bgRecordTimer = null;
var _bgRecordIntervalMs = 15000;

function startBackgroundRecording() {
    if (_bgRecordTimer) return;
    bgRecordPoll();
    _bgRecordTimer = setInterval(function() {
        if (!document.hidden) bgRecordPoll();
    }, _bgRecordIntervalMs);
}

function bgRecordPoll() {
    $.ajax({
        url: API + '?action=get_sessions&_svt=' + encodeURIComponent(_token),
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        timeout: 10000
    });

}

function init() {

    var tabIds = Object.keys(TAB_MAP);
    for (var t = 0; t < tabIds.length; t++) {
        (function(tid) {
            var tabEl = document.getElementById(tid);
            if (tabEl) {
                tabEl.addEventListener('click', function() { switchTab(tid); });
            }
        })(tabIds[t]);
    }

    if (location.hash === '#live') switchTab('svtTabLive');

    if (!_cfg.statsEnabled) return;

    var periodEl = DOM.period();
    if (periodEl) {
        periodEl.addEventListener('change', function() {
            _period   = this.value;
            loadAll();
        });
    }

    var refreshBtn = document.getElementById('svt-refresh-btn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var icon = refreshBtn.querySelector('.fa');
            if (icon) icon.className = 'fa fa-fw fa-hourglass-half control';
            loadAll().always(function() {
                if (icon) icon.className = 'fa fa-fw fa-refresh control';
            });
        });
    }

    var libSyncBtn = document.getElementById('svt-lib-sync-btn');
    if (libSyncBtn) {
        libSyncBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var icon = libSyncBtn.querySelector('.fa');
            if (icon) icon.className = 'fa fa-fw fa-hourglass-half control';
            fetchJson('sync_libraries').always(function() {
                if (icon) icon.className = 'fa fa-fw fa-refresh control';
                loadLibraries();
                loadRecentlyAdded();
            });
        });
    }

    var libContainer = document.getElementById('svt-lib-servers-container');
    if (libContainer) {
        libContainer.addEventListener('click', function(e) {
            var hd = e.target.closest('.svt-lib-toggle');
            if (!hd) return;
            var body = hd.nextElementSibling;
            if (!body) return;
            var collapsed = hd.getAttribute('data-collapsed') === 'true';
            hd.setAttribute('data-collapsed', collapsed ? 'false' : 'true');
            body.style.display = collapsed ? '' : 'none';
            var arrow = hd.querySelector('.svt-lib-toggle__arrow');
            if (arrow) arrow.className = 'fa ' + (collapsed ? 'fa-chevron-up' : 'fa-chevron-down') + ' svt-lib-toggle__arrow';
        });
    }

    var usersPeriodEl = document.getElementById('svt-users-period');
    if (usersPeriodEl) {
        usersPeriodEl.addEventListener('change', function() {
            _usersPeriod = this.value;
            loadUserStats();
        });
    }

    var usersRefreshBtn = document.getElementById('svt-users-refresh-btn');
    if (usersRefreshBtn) {
        usersRefreshBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var icon = usersRefreshBtn.querySelector('.fa');
            if (icon) icon.className = 'fa fa-fw fa-hourglass-half control';
            loadUserStats().always(function() {
                if (icon) icon.className = 'fa fa-fw fa-refresh control';
            });
        });
    }

    var histFilterIds = ['svt-hist-period', 'svt-hist-server', 'svt-hist-user', 'svt-hist-play', 'svt-hist-media'];
    for (var hf = 0; hf < histFilterIds.length; hf++) {
        (function(id) {
            var el = document.getElementById(id);
            if (el) el.addEventListener('change', function() { _histTabPage = 1; loadHistoryTab(); });
        })(histFilterIds[hf]);
    }

    var histSearchEl = document.getElementById('svt-hist-search');
    var _histSearchTimer = null;
    if (histSearchEl) {
        histSearchEl.addEventListener('input', function() {
            clearTimeout(_histSearchTimer);
            _histSearchTimer = setTimeout(function() { _histTabPage = 1; loadHistoryTab(); }, 400);
        });
    }

    var histExportBtn = document.getElementById('svt-hist-export');
    if (histExportBtn) histExportBtn.addEventListener('click', histExportCsv);

    var histFooter = document.getElementById('svt-hist-footer');
    if (histFooter) {
        histFooter.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-histpage]');
            if (!btn || btn.disabled) return;
            var p = parseInt(btn.getAttribute('data-histpage'), 10);
            if (p && p > 0) { _histTabPage = p; loadHistoryTab(); }
        });
    }

    var histRefreshBtn = document.getElementById('svt-hist-refresh-btn');
    if (histRefreshBtn) {
        histRefreshBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var icon = histRefreshBtn.querySelector('.fa');
            if (icon) icon.className = 'fa fa-fw fa-hourglass-half control';
            _histTabPage = 1;
            loadHistoryTab().always(function() {
                if (icon) icon.className = 'fa fa-fw fa-refresh control';
            });
        });
    }

    var dlFilterIds = ['svt-dl-period', 'svt-dl-server', 'svt-dl-user'];
    for (var df = 0; df < dlFilterIds.length; df++) {
        var dlEl = document.getElementById(dlFilterIds[df]);
        if (dlEl) dlEl.addEventListener('change', function() { _dlPage = 1; loadDownloads(); });
    }

    var dlFooter = document.getElementById('svt-dl-footer');
    if (dlFooter) {
        dlFooter.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-dlpage]');
            if (!btn || btn.disabled) return;
            var p = parseInt(btn.getAttribute('data-dlpage'), 10);
            if (p && p > 0) { _dlPage = p; loadDownloads(); }
        });
    }

    var dlRefreshBtn = document.getElementById('svt-dl-refresh-btn');
    if (dlRefreshBtn) {
        dlRefreshBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var icon = dlRefreshBtn.querySelector('.fa');
            if (icon) icon.className = 'fa fa-fw fa-hourglass-half control';
            _dlPage = 1;
            loadDownloads().always(function() {
                if (icon) icon.className = 'fa fa-fw fa-refresh control';
            });
        });
    }

    var graphPeriodEl = document.getElementById('svt-graph-period');
    if (graphPeriodEl) {
        graphPeriodEl.addEventListener('change', function() {
            _graphsPeriod = this.value;
            loadGraphs();
        });
    }
    var graphRefreshBtn = document.getElementById('svt-graph-refresh-btn');
    if (graphRefreshBtn) {
        graphRefreshBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var icon = graphRefreshBtn.querySelector('.fa');
            if (icon) icon.className = 'fa fa-fw fa-hourglass-half control';
            loadGraphs().always(function() {
                if (icon) icon.className = 'fa fa-fw fa-refresh control';
            });
        });
    }

    var fServer = DOM.filterServer();
    var fPlay   = DOM.filterPlay();
    if (fServer) fServer.addEventListener('change', function() { loadHistory(); });
    if (fPlay)   fPlay.addEventListener('change',   function() { loadHistory(); });

    var alertsPeriodEl = document.getElementById('svt-alerts-period');
    if (alertsPeriodEl) {
        alertsPeriodEl.addEventListener('change', function() {
            _alertsPeriod = this.value;
            loadAlerts();
        });
    }
    var alertsRefreshBtn = document.getElementById('svt-alerts-refresh-btn');
    if (alertsRefreshBtn) {
        alertsRefreshBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var icon = alertsRefreshBtn.querySelector('.fa');
            if (icon) icon.className = 'fa fa-fw fa-hourglass-half control';
            loadAlerts().always(function() {
                if (icon) icon.className = 'fa fa-fw fa-refresh control';
            });
        });
    }

    loadAll();

    startBackgroundRecording();

    setTimeout(autoSizeAllSelects, 100);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

})();
