/* ============================================================================
   STREAM VIEWER
   Copyright (C) 2026 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

var svHeaderClick = null;

function StreamViewerButton(){
    if (svHeaderClick) svHeaderClick(); else location.href = '/Tools/StreamViewerTool';
}

(function(){
    "use strict";
    var script = document.currentScript;
    var query = script && script.src.indexOf('?') > -1 ? script.src.slice(script.src.indexOf('?')) : '';
    var navItem = null;
    var badge = null;
    var loading = false;

    function show(c){
        navItem.classList.toggle('sv-on', c > 0);
        if(c > 0 && badge) badge.textContent = c;
    }

    function load(tag, attrs, done){
        var el = document.createElement(tag);
        for (var k in attrs) el[k] = attrs[k];
        el.onload = done;
        el.onerror = function(){ location.href = '/Tools/StreamViewerTool'; };
        document.head.appendChild(el);
    }

    function click(){
        if(!navItem) return;
        var live = document.getElementById('svtTabLive');
        if(live){ live.click(); return; }

        var tile = document.getElementById('db-streamviewer');
        if(tile && tile.offsetParent){
            tile.scrollIntoView({ behavior: 'smooth', block: 'center' });
            tile.classList.add('sv-flash');
            setTimeout(function(){ tile.classList.remove('sv-flash'); }, 1300);
            return;
        }
        if(window.SVPopup){ window.SVPopup.toggle(navItem, show); return; }
        if(document.getElementById('sv-streams-container')){ location.href = '/Tools/StreamViewerTool#live'; return; }
        if(loading) return;
        loading = true;

        var base = '/plugins/streamviewer/';
        var left = window.SVCore ? 2 : 3;
        var done = function(){
            if(--left === 0) window.SVPopup.toggle(navItem, show);
        };
        load('link', { rel: 'stylesheet', href: base + 'css/widget.css' + query }, done);
        if(!window.SVCore) load('script', { src: base + 'js/streamviewer-core.js' + query }, done);
        load('script', { src: base + 'js/streamviewer-popup.js' + query }, done);
    }

    if(script && script.getAttribute('data-popup') === '1') svHeaderClick = click;

    function setup(){
        navItem = document.querySelector('.nav-item.StreamViewerButton');
        if(!navItem){ setTimeout(setup, 500); return; }

        var link = navItem.querySelector('a');
        if(link){
            link.title = SVI18n.t('Active Streams');
            link.setAttribute('aria-label', SVI18n.t('Active Streams'));
            var img = link.querySelector('img, b.system, i.system, b.fa');
            if(img){
                var svg = document.createElementNS('http://www.w3.org/2000/svg','svg');
                svg.setAttribute('width','16');
                svg.setAttribute('height','16');
                svg.setAttribute('viewBox','0 0 24 24');
                svg.setAttribute('fill','none');
                svg.setAttribute('stroke','currentColor');
                svg.setAttribute('stroke-width','2');
                svg.setAttribute('stroke-linecap','round');
                svg.setAttribute('stroke-linejoin','round');
                svg.setAttribute('class','system');

                var p = document.createElementNS('http://www.w3.org/2000/svg','path');
                p.setAttribute('d','M7 4v16l13 -8z');
                p.setAttribute('fill','currentColor');
                svg.appendChild(p);
                img.parentNode.replaceChild(svg, img);

                var iconColor = getComputedStyle(link).color || '#ccc';
                svg.setAttribute('stroke', iconColor);
            }

            link.style.position = 'relative';
            badge = document.createElement('span');
            badge.style.position = 'absolute';
            badge.style.top = '0px';
            badge.style.right = '0.5rem';
            badge.style.background = 'transparent';
            badge.style.color = '#486dba';
            badge.style.fontSize = '10px';
            badge.style.display = 'flex';
            badge.style.lineHeight = '1';
            badge.style.pointerEvents = 'none';
            link.appendChild(badge);
        }

        poll();
        setInterval(function(){
            if (!document.hidden) poll();
        }, 10000);
        document.addEventListener('visibilitychange', function(){
            if (!document.hidden) poll();
        });
    }

    function poll(){
        var x = new XMLHttpRequest();
        x.open('GET', '/plugins/streamviewer/include/streamviewer_header.php?t=' + Date.now());
        x.timeout = 5000;
        x.onload = function(){
            try {
                show((JSON.parse(x.responseText).count) || 0);
            } catch(e){
                navItem.classList.remove('sv-on');
            }
        };
        x.onerror = x.ontimeout = function(){};
        x.send();
    }

    setTimeout(setup, 800);
})();
