/* ============================================================================
   STREAM VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

window.SVCore = (function () {
'use strict';

function create(_opts) {
_opts = _opts || {};

var _cfg          = {};
var _sessions     = [];
var _serverStats  = [];
var _pollTimer    = null;
var _inFlight     = false;
var _requestNo    = 0;
var _backoffUntil = 0;
var _errorCount   = 0;
var _initialized  = false;
var _reloadScheduled = false;
var _denied          = false;
var _failures        = 0;
var _lastActiveStreams = 0;
var _dockerPollTimer  = null;
var _emptyStateEl     = null;
var _stopped          = false;
var _wired            = false;

var _bandwidthHistory = {};
var HISTORY_MAX = 30;

var DOM = {
    container:  function() { return document.getElementById('sv-streams-container'); },
    emptyState: function() { return document.getElementById('sv-empty-state');       },
    badgeCount: function() { return document.getElementById('sv-badge-count');       },
    badgeDot:   function() { return document.getElementById('sv-badge-dot');         },
    timestamp:  function() { return document.getElementById('sv-timestamp');         },
    pulse:      function() { return document.getElementById('sv-pulse');             },
    errBadge:   function() { return document.getElementById('sv-err-badge');         },
    errCount:   function() { return document.getElementById('sv-err-count');         },
    manualBtn:  function() { return document.getElementById('sv-manual-refresh');    },
    dockerStats:function() { return document.getElementById('sv-docker-stats');      },
};

function pad2(n) { return n < 10 ? '0' + n : String(n); }

function fmtMs(ms) {
    if (!ms || ms <= 0) return '–';
    var s   = Math.floor(ms / 1000);
    var h   = Math.floor(s / 3600);
    var m   = Math.floor((s % 3600) / 60);
    var sec = s % 60;
    return h + ':' + pad2(m) + ':' + pad2(sec);
}

function fmtRemaining(progressMs, durationMs) {
    if (!durationMs || durationMs <= 0 || !progressMs) return '';
    var leftMs = durationMs - progressMs;
    if (leftMs <= 0) return '';
    var leftMin = Math.ceil(leftMs / 60000);
    if (leftMin < 1) return '';
    if (leftMin >= 60) {
        var h = Math.floor(leftMin / 60);
        var m = leftMin % 60;
        return m > 0 ? SVI18n.t('{hours}h {minutes}m left', { hours: h, minutes: m }) : SVI18n.n(h, '1h left', '{hours}h left', { hours: h });
    }
    return SVI18n.n(leftMin, '1m left', '{minutes}m left', { minutes: leftMin });
}

function agoText(count, unit) {
    if (unit === 's') return SVI18n.t('{count}s ago', { count: count });
    if (unit === 'm') return SVI18n.t('{count}m ago', { count: count });
    if (unit === 'h') return SVI18n.t('{count}h ago', { count: count });
    return SVI18n.t('{count}d ago', { count: count });
}

function fmtNow() {
    var d = new Date();
    return pad2(d.getHours()) + ':' + pad2(d.getMinutes()) + ':' + pad2(d.getSeconds());
}

function esc(s) {
    if (s == null) return '';
    return String(s)
        .replace(/&/g,  '&amp;')
        .replace(/</g,  '&lt;')
        .replace(/>/g,  '&gt;')
        .replace(/"/g,  '&quot;')
        .replace(/'/g,  '&#39;');
}

function playTypeMeta(pt) {
    switch ((pt || '').toLowerCase()) {
        case 'direct_play':   return { bar:'play',   badge:'play',   label:SVI18n.t('Direct Play')   };
        case 'direct_stream': return { bar:'stream', badge:'stream', label:SVI18n.t('Direct Stream') };
        case 'transcode':     return { bar:'trans',  badge:'trans',  label:SVI18n.t('Transcode')     };
        default:              return { bar:'play',   badge:'play',   label:SVI18n.t('Direct Play')   };
    }
}

function mediaIcon(t) {
    switch ((t || '').toLowerCase()) {
        case 'episode':
        case 'series':  return '<svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14"><path d="M21 3H3c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h5v2h8v-2h5c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 14H3V5h18v12z"/></svg>';
        case 'audio':
        case 'track':   return '<svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>';
        case 'photo':   return '<svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14"><path d="M21 3H3C2 3 1 4 1 5v14c0 1 1 2 2 2h18c1 0 2-1 2-2V5c0-1-1-2-2-2zM5 17l3.5-4.5 2.5 3 3.5-4.5L19 17H5z"/></svg>';
        default:        return '<svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14"><path d="M4 2v20h16V2H4zm2 2h3v3H6V4zm0 5h3v3H6V9zm0 5h3v3H6v-3zm5-10h7v7h-7V4zm0 9h7v7h-7v-7zM6 19v-1h3v1H6z"/></svg>';
    }
}

var BADGE_THEMES = {
    'default': { bg:'#1a1a1a',                    c:'rgba(255,255,255,.85)',  br:'1px solid rgba(255,255,255,.15)' },
    'blue':    { bg:'rgba(21,101,192,.18)',         c:'var(--sv-text-blue)',    br:'1px solid rgba(21,101,192,.40)' },
    'lime':    { bg:'rgba(175,180,43,.15)',         c:'var(--sv-text-lime)',    br:'1px solid rgba(175,180,43,.35)' },
    'green':   { bg:'rgba(46,204,113,.12)',         c:'var(--sv-text-emerald)', br:'1px solid rgba(46,204,113,.30)' },
    'purple':  { bg:'#1a1a2d',                     c:'#9b8ce8',                br:'1px solid #2a2644' },
    'unraid':  { bg:'rgba(244,125,66,.15)',         c:'var(--sv-text-orange)',  br:'1px solid rgba(244,125,66,.35)' },
    'red':     { bg:'rgba(231,76,60,.15)',          c:'var(--sv-text-red)',     br:'1px solid rgba(231,76,60,.35)' },
    'cyan':    { bg:'rgba(0,188,212,.12)',          c:'var(--sv-text-cyan)',    br:'1px solid rgba(0,188,212,.30)' },
    'pink':    { bg:'rgba(233,30,99,.15)',          c:'var(--sv-text-pink)',    br:'1px solid rgba(233,30,99,.35)' },
    'gold':    { bg:'rgba(255,235,59,.10)',         c:'var(--sv-text-gold)',    br:'1px solid rgba(255,235,59,.25)' },
    'teal':    { bg:'rgba(0,150,136,.15)',          c:'var(--sv-text-teal)',    br:'1px solid rgba(0,150,136,.35)' },
    'mono':    { bg:'var(--sv-c-bg-hover)',         c:'var(--sv-c-text-muted)', br:'1px solid var(--sv-c-border-strong)' },
};

function fmtBitrate(kbps) {
    if (!kbps || kbps <= 0) return '';
    return kbps >= 1000 ? (kbps / 1000).toFixed(1) + ' Mbps' : kbps + ' kbps';
}

var _colorCache = {};
var _colorCanvas = null;

function getDominantColor(img) {
    if (!_colorCanvas) {
        _colorCanvas = document.createElement('canvas');
        _colorCanvas.width = 16;
        _colorCanvas.height = 16;
    }
    var ctx = _colorCanvas.getContext('2d');
    ctx.drawImage(img, 0, 0, 16, 16);
    var data;
    try { data = ctx.getImageData(0, 0, 16, 16).data; }
    catch(e) { return null; }

    var rSum = 0, gSum = 0, bSum = 0, count = 0;
    for (var i = 0; i < data.length; i += 4) {
        var r = data[i], g = data[i+1], b = data[i+2];
        var brightness = r * 0.299 + g * 0.587 + b * 0.114;
        if (brightness < 20 || brightness > 235) continue;
        rSum += r; gSum += g; bSum += b; count++;
    }
    if (count === 0) return null;
    return [Math.round(rSum/count), Math.round(gSum/count), Math.round(bSum/count)];
}

function applyDominantColors(container) {
    if (!container) return;

    container.querySelectorAll('.sv-stream__thumb-img').forEach(function(img) {
        var row3bd = img.closest('.sv-stream__row3-bd');
        if (row3bd) {
            var apply = function() {
                var src = img.src || '';
                var rgb = _colorCache[src];
                if (!rgb) {
                    rgb = getDominantColor(img);
                    if (rgb) _colorCache[src] = rgb;
                }
                if (!rgb) return;
                var desc = row3bd.querySelector('.sv-stream__desc');
                var thumbCol = row3bd.querySelector('.sv-stream__thumb-col');
                if (desc) {
                    desc.style.background = 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',.12)';
                    desc.style.borderRightColor = 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',.20)';
                }
                if (thumbCol) {
                    thumbCol.style.borderRightColor = 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',.20)';
                }
            };
            if (img.complete && img.naturalWidth > 0) { apply(); }
            else { img.addEventListener('load', apply, { once: true }); }
            return;
        }

        var row = img.closest('.sv-stream--large');
        if (!row) return;
        var applyLarge = function() {
            var src = img.src || '';
            var rgb = _colorCache[src];
            if (!rgb) {
                rgb = getDominantColor(img);
                if (rgb) _colorCache[src] = rgb;
            }
            if (!rgb) return;
            var desc = row.querySelector('.sv-stream__synopsis .sv-stream__desc');
            if (desc) {
                desc.style.background = 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',.12)';
            }
        };
        if (img.complete && img.naturalWidth > 0) { applyLarge(); }
        else { img.addEventListener('load', applyLarge, { once: true }); }
    });
}

var SORT_PT = { transcode: 0, direct_stream: 1, direct_play: 2 };

function sortSessions(sessions) {
    return sessions.slice().sort(function(a, b) {
        var pa = SORT_PT[(a.play_type || '').toLowerCase()];
        var pb = SORT_PT[(b.play_type || '').toLowerCase()];
        if (pa == null) pa = 3;
        if (pb == null) pb = 3;
        if (pa !== pb) return pa - pb;
        return (a.user || '').localeCompare(b.user || '');
    });
}

function rowKey(s) {
    if (!s) return '';
    return (parseInt(s.server_id, 10) || 0) + '|' + (s.session_id
        || (s.server_name + '|' + (s.session_key || '') + '|' + (s.user || '') + '|' + (s.title || '')));
}

function buildSparkline(history) {
    if (!Array.isArray(history) || history.length < 2) return '';

    var W = 300, H = 60;
    var padT = 2, padB = 2;
    var plotH = H - padT - padB;

    var windowPeak = 0;
    for (var pi = 0; pi < history.length; pi++) {
        if (history[pi].kbps > windowPeak) windowPeak = history[pi].kbps;
    }
    var ceiling = Math.max(windowPeak, 100) * 1.05;
    var mid = ceiling / 2;

    var points = [];
    var stepX = W / (history.length - 1);
    for (var i = 0; i < history.length; i++) {
        var x = i * stepX;
        var y = padT + plotH - (Math.max(0, history[i].kbps) / ceiling) * plotH;
        points.push({ x: x, y: y });
    }

    var tension = 0.20;
    var linePath = 'M' + points[0].x.toFixed(1) + ',' + points[0].y.toFixed(1);
    for (var j = 0; j < points.length - 1; j++) {
        var p0 = points[j - 1] || points[j];
        var p1 = points[j];
        var p2 = points[j + 1];
        var p3 = points[j + 2] || points[j + 1];
        var c1x = p1.x + (p2.x - p0.x) * tension;
        var c1y = p1.y + (p2.y - p0.y) * tension;
        var c2x = p2.x - (p3.x - p1.x) * tension;
        var c2y = p2.y - (p3.y - p1.y) * tension;
        linePath += ' C' + c1x.toFixed(1) + ',' + c1y.toFixed(1)
                +  ' ' + c2x.toFixed(1) + ',' + c2y.toFixed(1)
                +  ' ' + p2.x.toFixed(1) + ',' + p2.y.toFixed(1);
    }

    var baseline = padT + plotH;
    var areaPath = linePath
                 + ' L' + points[points.length - 1].x.toFixed(1) + ',' + baseline.toFixed(1)
                 + ' L' + points[0].x.toFixed(1) + ',' + baseline.toFixed(1) + ' Z';

    function fmtAxis(kbps) {
        if (kbps >= 1000) return (kbps / 1000).toFixed(1);
        return Math.round(kbps).toString();
    }

    return '<div class="sv-chart">'
        + '<div class="sv-chart__yaxis">'
        +   '<span>' + fmtAxis(ceiling / 1.05) + '</span>'
        +   '<span>' + fmtAxis(mid)            + '</span>'
        +   '<span>0</span>'
        + '</div>'
        + '<svg class="sv-chart__plot" viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="none" aria-hidden="true">'

        +   '<g class="sv-spark-grid" stroke-width="1" vector-effect="non-scaling-stroke">'
        +     '<line x1="0" y1="' + padT.toFixed(1) + '" x2="' + W + '" y2="' + padT.toFixed(1) + '"/>'
        +     '<line x1="0" y1="' + (padT + plotH / 2).toFixed(1) + '" x2="' + W + '" y2="' + (padT + plotH / 2).toFixed(1) + '"/>'
        +   '</g>'
        +   '<line class="sv-spark-baseline" x1="0" y1="' + baseline.toFixed(1) + '" x2="' + W + '" y2="' + baseline.toFixed(1) + '" stroke-width="1" vector-effect="non-scaling-stroke"/>'
        +   '<path d="' + areaPath + '" fill="rgba(74,144,226,0.30)"/>'
        +   '<path d="' + linePath + '" fill="none" stroke="#4a90e2" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>'
        + '</svg>'
        + '</div>';
}

function detailTags(s) {
    var tags = [];

    if (s.video_codec) {
        var vcLabel = s.video_codec.toUpperCase();
        if (s.transcode_video_codec && s.transcode_video_codec.toUpperCase() !== vcLabel) {
            vcLabel += ' → ' + s.transcode_video_codec.toUpperCase();
        }
        tags.push('<span class="sv-dtag">' + esc(vcLabel) + '</span>');
    }
    if (s.bit_depth > 0)  tags.push('<span class="sv-dtag">' + esc(s.bit_depth + '-bit') + '</span>');
    if (s.video_range && s.video_range !== 'SDR') {
        tags.push('<span class="sv-dtag sv-dtag--accent">' + esc(s.video_range) + '</span>');
    } else if (s.video_range === 'SDR') {
        tags.push('<span class="sv-dtag">' + esc(s.video_range) + '</span>');
    }
    if (s.audio_codec) {
        var audioLabel = s.audio_codec.toUpperCase();
        if (s.audio_channels > 0) {
            var ch = s.audio_channels;
            audioLabel += ' ' + (ch === 2 ? '2.0' : ch === 6 ? '5.1' : ch === 8 ? '7.1' : String(ch) + 'ch');
        }
        tags.push('<span class="sv-dtag">' + esc(audioLabel) + '</span>');
    }
    if (s.audio_spatial)    tags.push('<span class="sv-dtag sv-dtag--accent">' + esc(s.audio_spatial) + '</span>');
    if (s.container)        tags.push('<span class="sv-dtag">' + esc(s.container.toUpperCase()) + '</span>');
    if (s.subtitle_language) {
        var subLabel = s.subtitle_language;
        if (s.subtitle_codec) subLabel += ' (' + s.subtitle_codec.toUpperCase() + ')';
        tags.push('<span class="sv-dtag sv-dtag--sub">' + SVI18n.e('Sub:') + ' ' + esc(subLabel) + '</span>');
    }
    if (s.hw_accel && s.hw_accel !== 'none') {
        tags.push('<span class="sv-dtag sv-dtag--hw">HW: ' + esc(s.hw_accel.toUpperCase()) + '</span>');
    } else if (s.play_type === 'transcode') {
        tags.push('<span class="sv-dtag sv-dtag--hw">HW: SW</span>');
    }
    if (s.transcode_reasons) tags.push('<span class="sv-dtag sv-dtag--reason">' + esc(s.transcode_reasons) + '</span>');
    return tags;
}

function cardState(s) {
    return JSON.stringify([
        s.title, s.quality, s.state, s.play_type, s.resolution_label, s.server_name, s.user, s.device, s.client,
        s.thumb_url, s.summary, s.can_stop, s.session_key, s.plex_session_uuid, detailTags(s),
        s.bandwidth_kbps > 0, s.transcode_buffer_pct > 0, s.duration_ms > 0, !!s.ip_address,
        !!fmtRemaining(s.progress_ms, s.duration_ms),
    ]);
}

function renderRow(s) {
    var cfg      = _cfg;
    var ptm      = playTypeMeta(s.play_type);
    var isPaused = (s.state || '').toLowerCase() === 'paused';
    var barMod   = isPaused ? 'paused' : ptm.bar;

    var rowClass = 'sv-stream';
    if (isPaused)           rowClass += ' sv-stream--paused';
    else if (ptm.bar === 'trans') rowClass += ' sv-stream--transcode';
    if (cfg.largeView)      rowClass += ' sv-stream--large';

    var barHtml = '<div class="sv-stream__bar sv-stream__bar--' + esc(barMod) + '" aria-hidden="true"></div>';

    var stateIcon = isPaused
        ? '<i class="fa fa-pause sv-stream__state-icon sv-stream__state-icon--paused" title="' + SVI18n.e('Paused') + '" aria-hidden="true"></i>'
        : '<i class="fa fa-play sv-stream__state-icon sv-stream__state-icon--playing" title="' + SVI18n.e('Playing') + '" aria-hidden="true"></i>';

    var killHtml = '';
    if (cfg.allowKill && s.can_stop !== false) {
        killHtml = '<button class="sv-kill-btn"'
            + ' data-session-id="'       + esc(s.session_id         || '') + '"'
            + ' data-session-key="'      + esc(s.session_key        || '') + '"'
            + ' data-server-id="'        + (parseInt(s.server_id, 10) || 0) + '"'
            + ' data-plex-session-uuid="'+ esc(s.plex_session_uuid  || '') + '"'
            + ' title="' + SVI18n.e('Stop stream') + '">'
            + '<i class="fa fa-stop" aria-hidden="true"></i>'
            + '</button>';
    }

    var titleHtml = '<div class="sv-stream__main">'
        + '<span class="sv-stream__type-icon">' + mediaIcon(s.media_type) + '</span>'
        + stateIcon
        + killHtml
        + '<span class="sv-stream__title" title="' + esc(s.title) + '">' + esc(s.title) + '</span>'
        + '</div>';

    var bt = BADGE_THEMES[cfg.badgeTheme] || BADGE_THEMES['default'];
    var serverBadge = '<span class="sv-stream__server-badge" title="' + esc(s.server_name) + '"'
        + ' style="background:' + bt.bg + ';color:' + bt.c + ';border:' + bt.br + ';">'
        + esc(s.server_name || s.server_type) + '</span>';

    var transHtml = '';
    if (cfg.showTranscode) {
        var tLabel = isPaused ? SVI18n.t('Paused') : ptm.label;
        var tMod   = isPaused ? 'paused' : ptm.badge;
        var resSuffix = '';
        if (!isPaused && ptm.bar === 'trans' && s.resolution_label) {
            resSuffix = '<span class="sv-stream__transcode-res">' + esc(s.resolution_label) + '</span>';
        }
        var speedSuffix = '';
        if (!isPaused && ptm.bar === 'trans' && (s.server_type === 'plex' || s.server_type === 'tofa')) {
            var speedVal = (s.transcode_speed > 0) ? s.transcode_speed.toFixed(1) + 'x' : '';
            speedSuffix = '<span class="sv-stream__transcode-speed">' + esc(speedVal) + '</span>';
        }
        transHtml = '<span class="sv-stream__transcode sv-stream__transcode--' + esc(tMod) + '">'
            + esc(tLabel) + resSuffix + speedSuffix + '</span>';
    }

    var badgesLeftHtml = '';
    if (cfg.showQuality && s.quality) {
        badgesLeftHtml += '<span class="sv-stream__quality">' + esc(s.quality) + '</span>';
    }
    if (cfg.showQuality && s.bandwidth_kbps > 0) {
        badgesLeftHtml += '<span class="sv-stream__bitrate">' + esc(fmtBitrate(s.bandwidth_kbps)) + '</span>';
    }

    var serverTypeBadge = '<span class="sv-stream__server-type sv-stream__server-type--'
        + esc(s.server_type) + '">' + esc((s.server_type || '').toUpperCase()) + '</span>';

    var badgesRowHtml = '<div class="sv-stream__badges-row">'
        + '<div class="sv-stream__badges-left">' + badgesLeftHtml + '</div>'
        + '<div class="sv-stream__badges-right">' + serverTypeBadge + serverBadge + transHtml + '</div>'
        + '</div>';

    var thumbSrc = s.thumb_url
        ? '/plugins/streamviewer/include/streamviewer_api.php?action=get_thumb&_svt='
          + encodeURIComponent(_cfg.svToken || '')
          + '&u=' + encodeURIComponent(s.thumb_url)
        : '';
    var thumbHtml = thumbSrc
        ? '<img class="sv-stream__thumb-img" src="' + thumbSrc + '" alt="' + SVI18n.e('Cover') + '" loading="lazy">'
        : '<div class="sv-stream__thumb-placeholder">' + mediaIcon(s.media_type) + '</div>';
    var descHtml = s.summary
        ? '<p class="sv-stream__desc">' + esc(s.summary) + '</p>'
        : '';
    var thumbColHtml = '<div class="sv-stream__thumb-col">' + thumbHtml + '</div>';
    var badgesHtml = '';
    if (cfg.showSummary) {
        var sumCls = cfg.summaryOpen ? 'sv-stream__row3' : 'sv-stream__row3 sv-stream__row3--collapsed';
        var sumArrow = '&#9660;';
        badgesHtml = '<div class="' + sumCls + '">'
            + '<div class="sv-stream__row3-hd"><span style="font-size:.7em;color:var(--sv-c-text-muted);">' + SVI18n.e('Synopsis') + '</span> <span class="sv-stream__row3-arrow">' + sumArrow + '</span></div>'
            + '<div class="sv-stream__row3-bd">' + thumbColHtml + descHtml + '</div>'
            + '</div>';
    }

    var userHtml = '<span class="sv-stream__user">' + esc(s.user || SVI18n.t('Unknown')) + '</span>';

    var deviceHtml = '';
    if (cfg.showDevice && s.device) {
        var devLabel = (s.client && s.client !== s.device) ? s.client + ' · ' + s.device : s.device;
        deviceHtml = '<span class="sv-stream__device-wrap">'
            + '<span class="sv-stream__sep">·</span>'
            + '<span class="sv-stream__device" title="' + esc(devLabel) + '">' + esc(s.device) + '</span>'
            + '</span>';
    }

    var ipHtml = '';
    if (cfg.showIp && s.ip_address) {
        ipHtml = '<span class="sv-stream__sep">·</span>'
            + '<span class="sv-stream__ip">' + esc(s.ip_address) + '</span>';
    }

    var progressHtml = '';
    if (cfg.showProgress && s.duration_ms > 0) {
        var pct = Math.min(100, Math.max(0, s.progress_pct || 0));
        var remaining = fmtRemaining(s.progress_ms, s.duration_ms);
        var remainingHtml = remaining ? '<span class="sv-stream__time-left">\u00b7 ' + esc(remaining) + '</span>' : '';
        progressHtml = '<div class="sv-stream__progress-wrap">'
            + '<div class="sv-stream__progress" title="' + pct.toFixed(1) + '%">'
            +   '<div class="sv-stream__progress-bar" style="width:' + pct.toFixed(2) + '%"></div>'
            + '</div>'
            + '<span class="sv-stream__time">'
            + esc(fmtMs(s.progress_ms)) + ' / ' + esc(fmtMs(s.duration_ms))
            + '</span>'
            + remainingHtml
            + '</div>';
    }

    var subHtml = '<div class="sv-stream__sub">'
        + '<div class="sv-stream__info">' + userHtml + deviceHtml + ipHtml + '</div>'
        + progressHtml
        + '</div>';

    var detailsHtml = '';
    if (cfg.showDetails) {
        var tags = detailTags(s);
        if (s.transcode_buffer_pct > 0) tags.push('<span class="sv-dtag">' + SVI18n.e('Buffer:') + ' ' + esc(s.transcode_buffer_pct.toFixed(0)) + '%</span>');

        if (tags.length > 0) {
            detailsHtml = '<div class="sv-stream__details">'
                + '<div class="sv-stream__details-bd">' + tags.join('') + '</div>'
                + '</div>';
        }
    }

    return '<div class="' + rowClass + '"'
        + ' role="listitem"'
        + ' data-server-type="' + esc(s.server_type)      + '"'
        + ' data-server-name="' + esc(s.server_name)      + '"'
        + ' data-session-id="'  + esc(s.session_id  || '') + '"'
        + ' data-key="'         + esc(rowKey(s))           + '"'
        + '>'
        + (cfg.largeView
            ? (barHtml
                + '<div class="sv-stream__poster-col">' + thumbHtml + '</div>'
                + '<div class="sv-stream__main-col">'
                +   badgesRowHtml + titleHtml + subHtml + detailsHtml
                +   (cfg.showSummary && s.summary
                        ? '<div class="sv-stream__synopsis"><p class="sv-stream__desc">' + esc(s.summary) + '</p></div>'
                        : '')
                +   (cfg.showChart
                        ? ('<div class="sv-stream__card-footer">'
                +           '<span class="sv-stream__sparkline-label">' + SVI18n.e('Bandwidth') + '</span>'
                +           buildSparkline(_bandwidthHistory[rowKey(s)] || [])
                +           '<span class="sv-stream__bandwidth-now">'
                +             (s.bandwidth_kbps > 0 ? esc(fmtBitrate(s.bandwidth_kbps)) : '0 kbps')
                +           '</span>'
                +         '</div>')
                        : '')
                + '</div>')
            : (barHtml + badgesRowHtml + titleHtml + subHtml + detailsHtml
                + (cfg.showChart
                    ? ('<div class="sv-stream__chart-row">'
                +       '<span class="sv-stream__chart-row-label">' + SVI18n.e('BW') + '</span>'
                +       buildSparkline(_bandwidthHistory[rowKey(s)] || [])
                +       '<span class="sv-stream__bandwidth-now">'
                +         (s.bandwidth_kbps > 0 ? esc(fmtBitrate(s.bandwidth_kbps)) : '0 kbps')
                +       '</span>'
                +     '</div>')
                    : '')
                + badgesHtml))
        + '</div>';
}

function buildSkeletons() {
    return '<div class="sv-loading">'
        + '<div class="sv-loading__bars">'
        + '<div class="sv-loading__bar"></div>'
        + '<div class="sv-loading__bar"></div>'
        + '<div class="sv-loading__bar"></div>'
        + '<div class="sv-loading__bar"></div>'
        + '<div class="sv-loading__bar"></div>'
        + '</div>'
        + '<span class="sv-loading__text">' + SVI18n.e('Fetching streams...') + '</span>'
        + '</div>';
}

function patchRow(el, s) {

    if (el._svCard !== cardState(s)) return true;

    var isPaused = (s.state || '').toLowerCase() === 'paused';
    var ptm      = playTypeMeta(s.play_type);
    var barMod   = isPaused ? 'paused' : ptm.bar;

    var wantClass = 'sv-stream';
    if (isPaused)              wantClass += ' sv-stream--paused';
    else if (ptm.bar === 'trans') wantClass += ' sv-stream--transcode';
    if (_cfg.largeView)        wantClass += ' sv-stream--large';
    if (el.className !== wantClass) el.className = wantClass;

    if (_cfg.showChart) {
        var chartEl = el.querySelector('.sv-chart');
        var newChart = buildSparkline(_bandwidthHistory[rowKey(s)] || []);
        if (chartEl) {
            if (newChart) {
                var tmp = document.createElement('div');
                tmp.innerHTML = newChart;
                var newNode = tmp.firstChild;
                if (newNode) chartEl.parentNode.replaceChild(newNode, chartEl);
            } else {
                chartEl.parentNode.removeChild(chartEl);
            }
        } else if (newChart) {

            var anchor = el.querySelector('.sv-stream__card-footer, .sv-stream__chart-row');
            var lbl    = anchor ? anchor.querySelector('.sv-stream__sparkline-label, .sv-stream__chart-row-label') : null;
            if (anchor && lbl) {
                var holder = document.createElement('div');
                holder.innerHTML = newChart;
                if (holder.firstChild) lbl.parentNode.insertBefore(holder.firstChild, lbl.nextSibling);
            }
        }
        var bwNow = el.querySelector('.sv-stream__bandwidth-now');
        if (bwNow) {
            var bwTxt = s.bandwidth_kbps > 0 ? fmtBitrate(s.bandwidth_kbps) : '0 kbps';
            if (bwNow.textContent !== bwTxt) bwNow.textContent = bwTxt;
        }
    }

    var bar = el.querySelector('.sv-stream__bar');
    if (bar) {
        var wantBarClass = 'sv-stream__bar sv-stream__bar--' + barMod;
        if (bar.className !== wantBarClass) bar.className = wantBarClass;
    }

    var progBar = el.querySelector('.sv-stream__progress-bar');
    if (progBar) {
        var pct = Math.min(100, Math.max(0, s.progress_pct || 0));
        var wantW = pct.toFixed(2) + '%';
        if (progBar.style.width !== wantW) progBar.style.width = wantW;
        progBar.parentNode.title = pct.toFixed(1) + '%';
    }
    var timeEl = el.querySelector('.sv-stream__time');
    if (timeEl) {
        var wantTime = fmtMs(s.progress_ms) + ' / ' + fmtMs(s.duration_ms);
        if (timeEl.textContent !== wantTime) timeEl.textContent = wantTime;
    }
    var leftEl = el.querySelector('.sv-stream__time-left');
    if (leftEl) {
        var wantLeft = '\u00b7 ' + fmtRemaining(s.progress_ms, s.duration_ms);
        if (leftEl.textContent !== wantLeft) leftEl.textContent = wantLeft;
    }

    var trans = el.querySelector('.sv-stream__transcode');
    if (trans) {
        var tLabel = isPaused ? SVI18n.t('Paused') : ptm.label;
        var tMod   = isPaused ? 'paused' : ptm.badge;
        var wantTransClass = 'sv-stream__transcode sv-stream__transcode--' + tMod;
        if (trans.className !== wantTransClass) trans.className = wantTransClass;

        var textNode = trans.firstChild;
        if (textNode && textNode.nodeType === 3) {
            if (textNode.textContent !== tLabel) textNode.textContent = tLabel;
        }
    }

    var mainDiv   = el.querySelector('.sv-stream__main');
    var stateIcon = el.querySelector('.sv-stream__main .sv-stream__state-icon');
    if (mainDiv) {
        var hasPause = stateIcon && stateIcon.classList.contains('fa-pause');
        var hasPlay  = stateIcon && stateIcon.classList.contains('fa-play');
        var titleSpan = mainDiv.querySelector('.sv-stream__title');
        if (isPaused && !hasPause) {
            if (stateIcon) stateIcon.parentNode.removeChild(stateIcon);
            var pi = document.createElement('i');
            pi.className = 'fa fa-pause sv-stream__state-icon sv-stream__state-icon--paused';
            pi.title = SVI18n.t('Paused');
            pi.setAttribute('aria-hidden', 'true');
            if (titleSpan) mainDiv.insertBefore(pi, titleSpan);
        } else if (!isPaused && !hasPlay) {
            if (stateIcon) stateIcon.parentNode.removeChild(stateIcon);
            var pl = document.createElement('i');
            pl.className = 'fa fa-play sv-stream__state-icon sv-stream__state-icon--playing';
            pl.title = SVI18n.t('Playing');
            pl.setAttribute('aria-hidden', 'true');
            if (titleSpan) mainDiv.insertBefore(pl, titleSpan);
        }
    }

    var ipEl = el.querySelector('.sv-stream__ip');
    if (ipEl && s.ip_address !== undefined) {
        var wantIp = s.ip_address || '';
        if (ipEl.textContent !== wantIp) ipEl.textContent = wantIp;
    }

    var bitrateEl = el.querySelector('.sv-stream__badges-left .sv-stream__bitrate');
    if (bitrateEl) {
        var wantBitrate = (s.bandwidth_kbps > 0) ? fmtBitrate(s.bandwidth_kbps) : '';
        if (bitrateEl.textContent !== wantBitrate) bitrateEl.textContent = wantBitrate;
    }

    var speedEl = el.querySelector('.sv-stream__transcode .sv-stream__transcode-speed');
    if (speedEl) {
        var wantSpeed = s.transcode_speed > 0 ? s.transcode_speed.toFixed(1) + 'x' : '';
        if (speedEl.textContent !== wantSpeed) speedEl.textContent = wantSpeed;
    }

    var bufferTags = el.querySelectorAll('.sv-dtag');
    bufferTags.forEach(function(tag) {
        if (tag.textContent.indexOf(SVI18n.t('Buffer:')) === 0 && s.transcode_buffer_pct > 0) {
            var wantBuf = SVI18n.t('Buffer:') + ' ' + s.transcode_buffer_pct.toFixed(0) + '%';
            if (tag.textContent !== wantBuf) tag.textContent = wantBuf;
        }
    });

    return false;
}

function renderStreams(sessions, lastActivity) {
    var container  = DOM.container();
    var emptyState = _emptyStateEl;
    if (!container) return;

    var visible = sortSessions(sessions);

    var maxS = _cfg.maxStreams || 0;
    if (maxS > 0 && visible.length > maxS) visible = visible.slice(0, maxS);

    if (visible.length === 0) {
        container.innerHTML = '';
        if (emptyState) {
            container.appendChild(emptyState);
            emptyState.style.display = '';
            var laEl = emptyState.querySelector('#sv-last-activity');
            if (laEl) {
                if (lastActivity && lastActivity.user && lastActivity.title) {
                    var ago = String(lastActivity.ago || '').replace(/^(\d+)([smhd]) ago$/, function(match, count, unit) {
                        return agoText(count, unit);
                    });
                    laEl.textContent = SVI18n.t('Last stream {ago} by {user} \u2013 {title}', { ago: ago, user: lastActivity.user, title: lastActivity.title });
                    laEl.title = laEl.textContent;
                    laEl.style.display = '';
                } else {
                    laEl.removeAttribute('title');
                    laEl.style.display = 'none';
                }
            }
        }
        return;
    }

    if (emptyState) emptyState.style.display = 'none';

    var existingMap = {};
    container.querySelectorAll('.sv-stream[data-key]').forEach(function(el) {
        existingMap[el.dataset.key] = el;
    });

    var openSessions = {};
    container.querySelectorAll('.sv-stream__row3:not(.sv-stream__row3--collapsed)').forEach(function(r) {
        var row = r.closest('.sv-stream');
        if (row && row.dataset.key) openSessions[row.dataset.key] = true;
    });

    var fragment = document.createDocumentFragment();
    var needRebindKill = false;

    visible.forEach(function(s) {
        var key = rowKey(s);

        if (existingMap[key] && !patchRow(existingMap[key], s)) {

            fragment.appendChild(existingMap[key]);
        } else {

            var tmp = document.createElement('div');
            tmp.innerHTML = renderRow(s);
            var newEl = tmp.firstElementChild;
            if (newEl) {
                newEl._svCard = cardState(s);
                fragment.appendChild(newEl);
                needRebindKill = true;
            }
        }
    });

    container.innerHTML = '';
    container.appendChild(fragment);

    container.querySelectorAll('.sv-stream[data-key]').forEach(function(row) {
        if (!openSessions[row.dataset.key]) return;
        var r3 = row.querySelector('.sv-stream__row3');
        if (r3) r3.classList.remove('sv-stream__row3--collapsed');
    });

    if (needRebindKill) bindKillButtons(container);
    bindRow3Toggles(container);
    applyDominantColors(container);
}

var _boxQueue = Promise.resolve();

function stopBox(opts) {
    _boxQueue = _boxQueue.then(function() { return openStopBox(opts); });
    return _boxQueue;
}

function openStopBox(opts) {
    var modal     = document.getElementById('svWidgetConfirmModal');
    var okBtn     = document.getElementById('svWidgetConfirmOk');
    var cancelBtn = document.getElementById('svWidgetConfirmCancel');

    document.getElementById('svWidgetConfirmMsg').textContent = opts.message;
    okBtn.textContent = opts.notice ? 'OK' : SVI18n.t('Stop');
    cancelBtn.hidden  = !!opts.notice;

    return new Promise(function(resolve) {
        function cleanup(result) {
            modal.style.display = 'none';
            okBtn.removeEventListener('click', onOk);
            cancelBtn.removeEventListener('click', onCancel);
            modal.removeEventListener('click', onBackdrop);
            document.removeEventListener('keydown', onKey);
            resolve(result);
        }
        function onOk()       { cleanup(true);  }
        function onCancel()   { cleanup(false); }
        function onBackdrop(e){ if (e.target === modal) cleanup(false); }
        function onKey(e)     { if (e.key === 'Escape') cleanup(false); else if (e.key === 'Enter') cleanup(true); }

        okBtn.addEventListener('click', onOk);
        cancelBtn.addEventListener('click', onCancel);
        modal.addEventListener('click', onBackdrop);
        document.addEventListener('keydown', onKey);

        modal.style.display = 'flex';
    });
}

function bindKillButtons(container) {
    if (!_cfg.allowKill) return;
    container.querySelectorAll('.sv-kill-btn').forEach(function(btn) {
        btn.addEventListener('click', onKillClick);
    });
}

function onKillClick(e) {
    var btn             = e.currentTarget;
    var row             = btn.closest('.sv-stream');
    var sessionId       = btn.dataset.sessionId       || '';
    var sessionKey      = btn.dataset.sessionKey      || '';
    var serverId        = parseInt(btn.dataset.serverId, 10) || 0;
    var plexSessionUuid = btn.dataset.plexSessionUuid || '';
    var titleEl         = row && row.querySelector('.sv-stream__title');
    var title           = titleEl ? titleEl.textContent : (sessionId || SVI18n.t('this stream'));

    stopBox({
        message: SVI18n.t('Stop stream "{title}"? This will immediately disconnect the user.', { title: title }),
    }).then(function(ok) {
        if (!ok) return;
        doKillSession(btn, row, serverId, sessionId, sessionKey, plexSessionUuid, titleEl ? titleEl.textContent : '');
    });
}

function doKillSession(btn, row, serverId, sessionId, sessionKey, plexSessionUuid, title) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i>';

    $.ajax({
        url:      '/plugins/streamviewer/include/streamviewer_api.php?_svt=' + encodeURIComponent(_cfg.svToken || ''),
        method:   'POST',
        timeout:  15000,
        headers:  { 'X-Requested-With': 'XMLHttpRequest' },
        data: {
            action:            'kill_session',
            server_id:         serverId,
            session_id:        sessionId,
            session_key:       sessionKey,
            plex_session_uuid: plexSessionUuid || '',
            title:             title,
            reason:            'Stream terminated by Unraid administrator',
            _svt:              _cfg.svToken || '',
        },
        dataType: 'json',
        success: function(data) {
            if (data && data.ok) {

                if (row) {
                    var killed = row.dataset.key;
                    _sessions = _sessions.filter(function(s) {
                        return rowKey(s) !== killed;
                    });
                    row.style.transition = 'opacity .35s ease, transform .35s ease';
                    row.style.opacity    = '0';
                    row.style.transform  = 'translateX(-8px)';
                    setTimeout(function() {
                        if (row.parentNode) row.parentNode.removeChild(row);
                        var remaining = (DOM.container() || {}).querySelectorAll
                            ? DOM.container().querySelectorAll('.sv-stream').length : 0;
                        updateBadge(remaining);
                    }, 380);
                }

                stopPolling();
                _requestNo++;
                setTimeout(function() {
                    _inFlight = false;
                    fetchSessions(function() { startPolling(); });
                }, 3500);
            } else {
                btn.disabled = false;
                btn.innerHTML = SVI18n.e('STOP');
                stopBox({ notice: true, message: SVI18n.t('Failed to stop stream: {error}', { error: SVI18n.t((data && data.error) || 'Unknown error') }) });
                fetchSessions();
            }
        },
        error: function(xhr) {
            btn.disabled = false;
            btn.innerHTML = SVI18n.e('STOP');
            stopBox({ notice: true, message: SVI18n.t('Error stopping stream: {error}', { error: SVI18n.t((xhr.responseJSON && xhr.responseJSON.error) || 'Request failed') }) });
        },
    });
}

function updateBadge(count) {
    var bc  = DOM.badgeCount();
    var dot = DOM.badgeDot();
    if (bc)  bc.textContent = String(count);
    if (dot) dot.className  = 'sv-badge-dot ' + (count > 0 ? 'sv-badge-dot--active' : 'sv-badge-dot--idle');
}

function updateTimestamp() {
    var el = DOM.timestamp();
    if (el) el.textContent = fmtNow();
}

function flashPulse() {
    var el = DOM.pulse();
    if (!el) return;
    el.classList.remove('sv-pulse--active');
    void el.offsetWidth;
    el.classList.add('sv-pulse--active');
}

function updateErrorIndicator(stats) {
    var errCount    = 0;
    var totalCount  = (stats || []).length;
    var reasons     = [];
    for (var i = 0; i < totalCount; i++) {
        if ((stats[i].status || '') === 'online') continue;
        errCount++;
        if (stats[i].name) reasons.push(stats[i].name + ': ' + SVI18n.t(stats[i].error || 'unreachable'));
    }
    var eb = DOM.errBadge();
    var ec = DOM.errCount();
    if (eb) {
        eb.style.display = errCount > 0 ? '' : 'none';
        eb.title = reasons.length ? reasons.join('\n') : SVI18n.t('One or more servers unreachable');
    }
    if (ec) ec.textContent   = String(errCount);

    var dot = DOM.badgeDot();
    if (dot) {
        if (errCount > 0 && errCount === totalCount) {
            dot.className = 'sv-badge-dot sv-badge-dot--error';
        } else if (errCount === 0) {

            var count = parseInt((DOM.badgeCount() || {}).textContent || '0', 10);
            dot.className = 'sv-badge-dot ' + (count > 0 ? 'sv-badge-dot--active' : 'sv-badge-dot--idle');
        }

    }
}

var _lastDockerHtml = '';

function updateDockerStats(stats, activeStreams) {
    _lastDockerHtml = _cfg.showDocker && activeStreams > 0 ? buildContainerStats(stats) + buildBandwidthStat() : '';
    var el = DOM.dockerStats();
    if (el) el.innerHTML = _lastDockerHtml;
}

function buildContainerStats(stats) {
    if (!Array.isArray(stats) || stats.length === 0) return '';

    var totalCpu = 0;
    var totalMem = 0;
    for (var i = 0; i < stats.length; i++) {
        totalCpu += (stats[i].cpu_pct || 0);
        totalMem += (stats[i].mem_used || 0);
    }

    var memStr;
    if (totalMem >= 1073741824) {
        memStr = (totalMem / 1073741824).toFixed(1) + ' GB';
    } else {
        memStr = Math.round(totalMem / 1048576) + ' MB';
    }

    var cpuFillColor = totalCpu >= 70 ? '#e74c3c' : totalCpu >= 50 ? '#f39c12' : '#a3a3a3';
    var cpuValStyle = totalCpu >= 50 ? ' style="color:var(--sv-text-' + (totalCpu >= 70 ? 'red' : 'amber') + ');"' : '';
    var cpuPct = Math.min(100, totalCpu);

    var memTotalBytes = 0;
    for (var j = 0; j < stats.length; j++) {
        memTotalBytes += (stats[j].mem_limit || 0);
    }
    var memPct = (memTotalBytes > 0) ? Math.min(100, (totalMem / memTotalBytes) * 100) : 30;

    return '<span class="sv-docker-stat">'
        + '<span class="sv-docker-stat__label">CPU</span>'
        + '<span class="sv-docker-stat__bar"><span class="sv-docker-stat__fill sv-docker-stat__fill--cpu" style="width:' + cpuPct.toFixed(1) + '%;background:' + cpuFillColor + ';"></span></span>'
        + '<span class="sv-docker-stat__val"' + cpuValStyle + '>' + totalCpu.toFixed(1) + '%</span>'
        + '</span>'
        + '<span class="sv-docker-stat">'
        + '<span class="sv-docker-stat__label">RAM</span>'
        + '<span class="sv-docker-stat__bar"><span class="sv-docker-stat__fill sv-docker-stat__fill--ram" style="width:' + memPct.toFixed(1) + '%;"></span></span>'
        + '<span class="sv-docker-stat__val">' + memStr + '</span>'
        + '</span>';
}

function buildBandwidthStat() {
    var total = 0;
    for (var i = 0; i < _sessions.length; i++) {
        if (_sessions[i].bandwidth_kbps > 0) total += _sessions[i].bandwidth_kbps;
    }
    if (total <= 0) return '';

    var ceiling = _cfg.bwCapacityKbps > 0 ? _cfg.bwCapacityKbps : 1000000;
    var pct = Math.min(100, (total / ceiling) * 100);
    return '<span class="sv-docker-stat sv-docker-stat--bw">'
        + '<span class="sv-docker-stat__label">' + SVI18n.e('TOTAL BW') + '</span>'
        + '<span class="sv-docker-stat__bar"><span class="sv-docker-stat__fill sv-docker-stat__fill--bw" style="width:' + pct.toFixed(1) + '%;"></span></span>'
        + '<span class="sv-docker-stat__val">' + fmtBitrate(total) + '</span>'
        + '</span>';
}

setInterval(function() {
    if (document.hidden || !_lastDockerHtml) return;
    var el = DOM.dockerStats();
    if (el && el.innerHTML === '') el.innerHTML = _lastDockerHtml;
}, 2000);

var _dockerFetching = false;

function fetchDockerStats() {
    if (!_cfg.showDocker || _lastActiveStreams === 0 || _dockerFetching) return;
    _dockerFetching = true;
    $.ajax({
        url:      '/plugins/streamviewer/include/streamviewer_api.php',
        method:   'GET',
        timeout:  12000,
        headers:  { 'X-Requested-With': 'XMLHttpRequest' },
        data: {
            action: 'get_docker_stats',
            _svt:   _cfg.svToken || '',
        },
        dataType: 'json',
        success: function(data) {
            updateDockerStats(data.docker_stats || [], _lastActiveStreams);
            updateLiveOverview(data.docker_stats || []);
        },
        error: function() {},
        complete: function() { _dockerFetching = false; }
    });
}

function liveTotals() {
    var sessions = _sessions || [];
    var t = { streams: sessions.length, users: 0, buffering: 0, kbps: 0, flowing: 0, direct: 0, stream: 0, transcode: 0, remote: 0 };
    var unique = {};
    for (var i = 0; i < sessions.length; i++) {
        var s = sessions[i];
        if (s.bandwidth_kbps > 0) {
            t.kbps += s.bandwidth_kbps;
            t.flowing++;
        }
        if ((s.state || '').toLowerCase() === 'buffering') t.buffering++;
        if (s.user) unique[s.user] = true;
        var pt = (s.play_type || '').toLowerCase();
        if      (pt === 'direct_play'   || pt === 'direct play')   t.direct++;
        else if (pt === 'direct_stream' || pt === 'direct stream') t.stream++;
        else if (pt === 'transcode')                               t.transcode++;
        if (s.is_remote || s.is_relay) t.remote++;
    }
    t.users     = Object.keys(unique).length;
    t.bandwidth = t.kbps > 0 ? fmtBitrate(t.kbps) : '0 kbps';
    return t;
}

function updateLiveOverview(dockerStats) {
    var totalEl = document.getElementById('svll-total-streams');
    if (!totalEl) return;

    var t = liveTotals();

    var cpuPct = 0, memBytes = 0;
    if (Array.isArray(dockerStats)) {
        for (var d = 0; d < dockerStats.length; d++) {
            cpuPct   += +(dockerStats[d].cpu_pct  || 0);
            memBytes += +(dockerStats[d].mem_used || 0);
        }
    }

    var avgKbps = t.flowing > 0 ? Math.round(t.kbps / t.flowing) : 0;

    totalEl.textContent = t.streams.toString();
    setText('svll-unique-users', t.users.toString());
    setText('svll-avg-bitrate', avgKbps > 0 ? fmtBitrate(avgKbps) : '0 kbps');
    setText('svll-buffering', t.buffering.toString());
    setText('svll-total-cpu', cpuPct.toFixed(1) + '%');
    setText('svll-total-ram', memBytes >= 1073741824
        ? (memBytes / 1073741824).toFixed(1) + ' GB'
        : Math.round(memBytes / 1048576) + ' MB');
    setText('svll-total-bw', t.bandwidth);

    var base = Math.max(1, t.streams);
    var pctDirect    = (t.direct    / base) * 100;
    var pctStream    = (t.stream    / base) * 100;
    var pctTranscode = (t.transcode / base) * 100;
    var pctRemote    = (t.remote    / base) * 100;
    setPct('svll-bar-direct',    'svll-pct-direct',    pctDirect);
    setPct('svll-bar-stream',    'svll-pct-stream',    pctStream);
    setPct('svll-bar-transcode', 'svll-pct-transcode', pctTranscode);
    setPct('svll-bar-remote',    'svll-pct-remote',    pctRemote);
}

function setText(id, txt) {
    var el = document.getElementById(id);
    if (el && el.textContent !== txt) el.textContent = txt;
}

function setPct(barId, pctId, pct) {
    var bar = document.getElementById(barId);
    var lbl = document.getElementById(pctId);
    if (bar) bar.style.width = pct.toFixed(0) + '%';
    if (lbl) lbl.textContent = Math.round(pct) + '%';
}

function startDockerPoll() {
    if (_dockerPollTimer || document.hidden) return;
    fetchDockerStats();
    _dockerPollTimer = setInterval(fetchDockerStats, 5000);
}

function stopDockerPoll() {
    if (_dockerPollTimer) { clearInterval(_dockerPollTimer); _dockerPollTimer = null; }
}

function reloadOnce() {
    try {
        if (sessionStorage.getItem('sv_reloaded')) return false;
        sessionStorage.setItem('sv_reloaded', '1');
    } catch(e) {}
    return true;
}

function showRetry() {
    var ts = DOM.timestamp();
    if (ts) ts.textContent = fmtNow() + ' ' + SVI18n.t('(retry in {seconds}s)', { seconds: Math.ceil((_backoffUntil - Date.now()) / 1000) });
}

function renderUnreachable() {
    var container = DOM.container();
    if (!container) return;
    container.innerHTML = buildSkeletons();
    var text = container.querySelector('.sv-loading__text');
    if (text) text.textContent = SVI18n.t('Connection problem, retrying...');
    if (_emptyStateEl) _emptyStateEl.style.display = 'none';
}

function fetchSessions(onDone) {
    if (_stopped) return;
    if (Date.now() < _backoffUntil) {
        showRetry();
        if (typeof onDone === 'function') onDone('backoff', null);
        return;
    }
    if (_inFlight) return;
    _inFlight    = true;
    _lastFetchAt = Date.now();

    var requestNo = ++_requestNo;
    var _inFlightTimeout = setTimeout(function() { if (requestNo === _requestNo) _inFlight = false; }, 40000);

    function outdated() {
        if (requestNo === _requestNo) return false;
        if (typeof onDone === 'function') onDone('outdated', null);
        return true;
    }

    $.ajax({
        url:      '/plugins/streamviewer/include/streamviewer_api.php',
        method:   'GET',
        timeout:  38000,
        headers:  { 'X-Requested-With': 'XMLHttpRequest' },
        data: {
            action:  'get_sessions',
            _svt:    _cfg.svToken || '',
        },
        dataType: 'json',

        success: function(data) {
            if (outdated()) return;
            _backoffUntil = 0;
            _errorCount   = 0;
            _failures     = 0;
            _denied       = false;
            if (!_initialized) {
                try { sessionStorage.removeItem('sv_reloaded'); } catch(e) {}
            }
            _lastFetchAt  = Date.now();
            _sessions    = Array.isArray(data.sessions) ? data.sessions : [];
            _serverStats = Array.isArray(data.servers)  ? data.servers  : [];

            var now = Date.now();
            var activeKeys = {};
            for (var bi = 0; bi < _sessions.length; bi++) {
                var s = _sessions[bi];
                var key = rowKey(s);
                if (!key) continue;
                activeKeys[key] = true;
                if (!_bandwidthHistory[key]) _bandwidthHistory[key] = [];
                var hist = _bandwidthHistory[key];
                var kbps = s.bandwidth_kbps > 0 ? s.bandwidth_kbps : 0;
                hist.push({ t: now, kbps: kbps });
                if (hist.length > HISTORY_MAX) hist.splice(0, hist.length - HISTORY_MAX);
            }

            for (var hk in _bandwidthHistory) {
                if (Object.prototype.hasOwnProperty.call(_bandwidthHistory, hk) && !activeKeys[hk]) {
                    delete _bandwidthHistory[hk];
                }
            }

            renderStreams(_sessions, data.last_activity || null);
            updateBadge(data.total_sessions || 0);
            _lastActiveStreams = data.total_sessions || 0;
            updateTimestamp();
            flashPulse();
            updateErrorIndicator(_serverStats);
            updateDockerStats(data.docker_stats || [], data.total_sessions || 0);
            updateLiveOverview(data.docker_stats || []);
            if (typeof _opts.onUpdate === 'function') _opts.onUpdate(liveTotals());
            if (_lastActiveStreams > 0 && !_stopped) startDockerPoll(); else stopDockerPoll();

            _initialized = true;
            if (typeof onDone === 'function') onDone(null, data);
        },

        error: function(xhr, status) {
            if (outdated()) return;
            var msg = (xhr.responseJSON && xhr.responseJSON.error)
                ? SVI18n.t(xhr.responseJSON.error) : (status || SVI18n.t('Request failed'));

            if (xhr.status === 403 && !_reloadScheduled) {
                if (!_denied) {
                    _denied = true;
                    setTimeout(function() { fetchSessions(onDone); }, 1000);
                    return;
                }
                if (typeof _opts.onDenied === 'function') {
                    _opts.onDenied();
                    return;
                }
                if (reloadOnce()) {
                    _reloadScheduled = true;
                    setTimeout(function() { location.reload(); }, 2000);
                    return;
                }
            }

            _errorCount = (_errorCount || 0) + 1;
            _failures++;

            if (_errorCount >= 4) {
                _errorCount   = 0;
                _backoffUntil = Date.now() + 15000;
            } else {
                _backoffUntil = Date.now() + (_errorCount === 1 ? 15000 : 45000);
            }
            updateErrorIndicator([{ status: 'error' }]);
            if (!_initialized || _failures >= 3) renderUnreachable();
            showRetry();
            if (typeof onDone === 'function') onDone(msg, null);
        },

        complete: function() {
            clearTimeout(_inFlightTimeout);
            if (requestNo === _requestNo) _inFlight = false;
        },
    });
}

var _lastFetchAt   = 0;
var _watchdogTimer = null;

function startPolling() {
    stopPolling();
    if (document.hidden || !_cfg.refreshEnabled || !(_cfg.refreshInterval > 0)) return;
    _pollTimer = setInterval(fetchSessions, _cfg.refreshInterval);
    startWatchdog();
}

function stopPolling() {
    if (_pollTimer)    { clearInterval(_pollTimer);    _pollTimer    = null; }
    if (_watchdogTimer){ clearInterval(_watchdogTimer); _watchdogTimer = null; }
}

function startWatchdog() {
    if (_watchdogTimer) clearInterval(_watchdogTimer);
    _watchdogTimer = setInterval(function() {
        if (!_cfg.refreshEnabled) return;
        var staleMs = (_cfg.refreshInterval || 30000) * 3;
        if (_lastFetchAt > 0 && (Date.now() - _lastFetchAt) > staleMs) {

            _backoffUntil = 0;
            _errorCount   = 0;
            _inFlight     = false;
            fetchSessions();
        }
    }, 15000);
}

function initVisibilityHandling() {

    document.addEventListener('visibilitychange', function() {
        if (_stopped) return;
        if (document.hidden) {
            stopPolling();
            stopDockerPoll();
        } else {
            _backoffUntil = 0;
            _inFlight     = false;
            fetchSessions();
            startPolling();
            if (_lastActiveStreams > 0) startDockerPoll();
        }
    });

    window.addEventListener('focus', function() {
        if (document.hidden || _stopped) return;
        var staleMs = (_cfg.refreshInterval || 30000) * 2;
        if (_lastFetchAt > 0 && (Date.now() - _lastFetchAt) > staleMs) {
            _backoffUntil = 0;
            _inFlight     = false;
            fetchSessions(function() { startPolling(); });
        }
    });
}

function wireRefreshBtn(el) {
    if (!el) return;
    el.addEventListener('click', function(e) {
        e.preventDefault();
        var icon = el.querySelector('.fa');
        if (icon) icon.className = 'fa fa-fw fa-hourglass-half control';
        _backoffUntil = 0;
        _inFlight     = false;
        _errorCount   = 0;
        fetchSessions(function() {
            if (icon) icon.className = 'fa fa-fw fa-refresh control';
        });
        startPolling();
    });
}

function bindRow3Toggles(container) {

    if (container._row3DelegateAttached) return;
    container._row3DelegateAttached = true;

    container.addEventListener('click', function(e) {
        var hd = e.target.closest('.sv-stream__row3-hd');
        if (!hd) return;
        var row3 = hd.closest('.sv-stream__row3');
        if (row3) row3.classList.toggle('sv-stream__row3--collapsed');
    });
}

function renderNoServers() {
    var container = DOM.container();
    if (!container) return;
    container.innerHTML = ''
        + '<div class="sv-no-servers-state">'
        + '<i class="fa fa-server sv-no-servers-icon" aria-hidden="true"></i>'
        + '<span class="sv-no-servers-title">' + SVI18n.e('No media servers configured') + '</span>'
        + '<a class="sv-no-servers-btn" href="/Settings/StreamViewerSettings">'
        + '<i class="fa fa-cog"></i>&nbsp;' + SVI18n.e('Open Settings')
        + '</a>'
        + '</div>';
    if (_emptyStateEl) _emptyStateEl.style.display = 'none';
}

function resolveConfig() {
    var raw = _opts.config || {};

    var ri = parseInt(raw.refreshInterval, 10) || 30000;
    ri = Math.max(5000, Math.min(ri, 600000));

    return {
        svToken:             String(raw.svToken || ''),
        refreshEnabled:      raw.refreshEnabled !== false,
        refreshInterval:     ri,
        maxStreams:          Math.max(0, parseInt(raw.maxStreams, 10) || 0),
        showDevice:          raw.showDevice   !== false,
        showIp:              raw.showIp       !== false,
        showProgress:        raw.showProgress !== false,
        showQuality:         raw.showQuality  !== false,
        showTranscode:       raw.showTranscode !== false,
        showDetails:         raw.showDetails  !== false,
        showSummary:         raw.showSummary  !== false,
        showChart:           raw.showChart    !== false,
        bwCapacityKbps:      (typeof raw.bwCapacityKbps === 'number' && raw.bwCapacityKbps > 0) ? raw.bwCapacityKbps : 0,
        summaryOpen:         raw.summaryOpen  === true,
        allowKill:           raw.allowKill    === true,
        showDocker:          raw.showDocker   !== false,
        noServersConfigured: raw.noServersConfigured === true,
        badgeTheme:          String(raw.badgeTheme || 'default'),
        largeView:           raw.largeView === true,
    };
}

function detectTheme() {
    var bg = getComputedStyle(document.body).backgroundColor || '';
    var m = bg.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/);
    if (!m) return;
    var luminance = ((+m[1]) * 299 + (+m[2]) * 587 + (+m[3]) * 114) / 1000;
    var isLight = luminance > 128;
    var sel = _opts.containerSelector || '.sv-widget-wrap';
    var fallbackId = _opts.fallbackContainerId || 'db-streamviewer';
    var wrap = document.querySelector(sel) || document.getElementById(fallbackId);
    if (wrap) wrap.classList.toggle('sv-light', isLight);
}

function init() {
    detectTheme();
    _cfg = resolveConfig();
    _stopped = false;

    if (_cfg.noServersConfigured) {
        renderNoServers();
        return;
    }

    if (!_wired) {
        _wired = true;
        wireRefreshBtn(DOM.manualBtn());
        initVisibilityHandling();
    }

    var container  = DOM.container();
    _emptyStateEl  = DOM.emptyState() || _emptyStateEl;
    if (container)       container.innerHTML      = buildSkeletons();
    if (_emptyStateEl)   _emptyStateEl.style.display = 'none';

    _inFlight = false;
    fetchSessions(function() { if (!_stopped) startPolling(); });
}

return {
    start: function start() {
        if (typeof $ === 'undefined') { setTimeout(start, 60); return; }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    },
    stop: function() {
        _stopped = true;
        _requestNo++;
        stopPolling();
        stopDockerPoll();
    },
    refresh: function() {
        _backoffUntil = 0;
        fetchSessions();
    },
    reinit: function(newConfig) {
        stopPolling();
        _initialized = false;
        _sessions    = [];
        _serverStats = [];
        _backoffUntil = 0;
        if (newConfig) _opts.config = newConfig;
        init();
    },
    getSessions: function() { return _sessions.slice(); },
};

}

return { create: create };
})();
