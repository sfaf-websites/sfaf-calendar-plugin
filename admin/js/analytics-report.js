/*
 * THE ANALYTICS PAGE'S SCRIPT (3.154.0). Loaded on /caladmin/analytics only.
 *
 *   Filters   choosing an organizer, series or category adds it at once;
 *             without a script the Add button does the same.
 *   Picker    the trend chart's figure: the chart, its counts and its table
 *             switch together, and the address keeps the choice.
 *   Print     Save view as PDF opens What to include, then window.print().
 *             The page prints as it is drawn (analytics-report.css, print).
 *   Motion    numbers count up, sections below the fold fade up as they come
 *             into view. Only when <html> says data-uc-motion="on" (set in the
 *             head before the first paint), and never on paper: beforeprint
 *             puts every number at its value.
 *
 * Every final value is in the markup. With no script the page is the same
 * page, without the motion and with an Add button.
 */
(function () {
    'use strict';
    var d = document;
    var wrap = d.querySelector('[data-sfaf-cal-wrap]');
    if (!wrap) { return; }
    var html = d.documentElement;
    var moving = html.getAttribute('data-uc-motion') === 'on' && html.className.indexOf('uc-anim') !== -1;
    var DURATION = 700;

    /* ---- Numbers count up. ------------------------------------------- */
    var counting = [];
    function format(v, dec, suffix) {
        return Number(v).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + suffix;
    }
    function finish(el) {
        el.textContent = format(parseFloat(el.getAttribute('data-count')), parseInt(el.getAttribute('data-dec') || '0', 10), el.getAttribute('data-suffix') || '');
    }
    function countUp(els) {
        if (!moving) { return; }
        var start = null;
        var list = Array.prototype.slice.call(els);
        list.forEach(function (el) {
            el.textContent = format(0, parseInt(el.getAttribute('data-dec') || '0', 10), el.getAttribute('data-suffix') || '');
        });
        counting = counting.concat(list);
        function tick(now) {
            if (start === null) { start = now; }
            var p = Math.min(1, (now - start) / DURATION);
            var e = 1 - Math.pow(1 - p, 3);
            list.forEach(function (el) {
                var to = parseFloat(el.getAttribute('data-count'));
                var dec = parseInt(el.getAttribute('data-dec') || '0', 10);
                var v = p < 1 ? (dec ? to * e : Math.round(to * e)) : to;
                el.textContent = format(v, dec, el.getAttribute('data-suffix') || '');
            });
            if (p < 1) {
                window.requestAnimationFrame(tick);
            } else if (list.length && counting.indexOf(list[0]) !== -1) {
                counting = counting.filter(function (el) { return list.indexOf(el) === -1; });
            }
        }
        window.requestAnimationFrame(tick);
        // Frames can stall (a tab in the background, a busy page): the time decides, not the frames.
        window.setTimeout(function () { start = -Infinity; tick(0); }, DURATION + 60);
    }
    function countIn(root) {
        countUp(root.querySelectorAll('.sfaf-cal-count'));
    }

    /* ---- Sections below the fold fade up as they come into view. ------ */
    var awaiting = [];
    if (moving) {
        var parts = wrap.querySelectorAll('.sfaf-cal-report > .sfaf-cal-report-section, .sfaf-cal-report > .sfaf-cal-part');
        var fold = window.innerHeight || html.clientHeight;
        var now = [];
        Array.prototype.forEach.call(parts, function (el) {
            if (el.getBoundingClientRect().top < fold * 0.92 || !('IntersectionObserver' in window)) {
                now.push(el);
            } else {
                el.classList.add('sfaf-cal-await');
                awaiting.push(el);
            }
        });
        // Counting begins with the numbers already shown, in the same task that
        // set them to 0, so nothing is painted at its value first.
        now.forEach(countIn);
        html.classList.add('sfaf-cal-counting');
        if (awaiting.length) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (!en.isIntersecting) { return; }
                    io.unobserve(en.target);
                    en.target.classList.add('sfaf-cal-in');
                    countIn(en.target);
                });
            }, { rootMargin: '0px 0px -8% 0px' });
            awaiting.forEach(function (el) { io.observe(el); });
        }
    }
    function settle() {
        counting.forEach(finish);
        counting = [];
        awaiting.forEach(function (el) { el.classList.add('sfaf-cal-in'); });
        Array.prototype.forEach.call(wrap.querySelectorAll('.sfaf-cal-count'), finish);
    }

    /* ---- Filters: a choice adds itself. ------------------------------- */
    var filters = wrap.querySelector('[data-sfaf-cal-filters]');
    if (filters) {
        var apply = filters.querySelector('[data-sfaf-cal-apply]');
        if (apply) { apply.hidden = true; }
        Array.prototype.forEach.call(filters.querySelectorAll('[data-sfaf-cal-add]'), function (sel) {
            sel.addEventListener('change', function () {
                if (sel.value !== '') { filters.submit(); }
            });
        });
    }

    /* ---- The trend chart's figure. ------------------------------------ */
    function showStat(key) {
        var found = false;
        Array.prototype.forEach.call(wrap.querySelectorAll('[data-sfaf-cal-trend]'), function (el) {
            var on = el.getAttribute('data-sfaf-cal-trend') === key;
            if (on && el.hidden) { el.hidden = false; countIn(el); }
            else { el.hidden = !on; }
            found = found || on;
        });
        Array.prototype.forEach.call(wrap.querySelectorAll('[data-sfaf-cal-stat]'), function (a) {
            if (a.getAttribute('data-sfaf-cal-stat') === key) { a.setAttribute('aria-current', 'true'); }
            else { a.removeAttribute('aria-current'); }
        });
        return found;
    }
    Array.prototype.forEach.call(wrap.querySelectorAll('[data-sfaf-cal-stat]'), function (a) {
        a.addEventListener('click', function (ev) {
            if (!showStat(a.getAttribute('data-sfaf-cal-stat'))) { return; }
            ev.preventDefault();
            // The address keeps the figure, for a reload or a copied link.
            try { window.history.replaceState(null, '', a.href); } catch (e) { /* another origin: the page still switched */ }
        });
    });

    /* ---- Save view as PDF: What to include, then print. --------------- */
    var open = wrap.querySelector('[data-sfaf-cal-print]');
    var panel = wrap.querySelector('[data-sfaf-cal-panel]');
    var report = wrap.querySelector('[data-sfaf-cal-report]');
    var undo = [];
    function restore() {
        undo.forEach(function (f) { f(); });
        undo = [];
    }
    if (open && panel && report && window.print) {
        open.hidden = false;
        open.addEventListener('click', function () {
            var show = panel.hidden;
            panel.hidden = !show;
            open.setAttribute('aria-expanded', show ? 'true' : 'false');
            if (show) {
                var first = panel.querySelector('input');
                if (first) { first.focus(); }
            }
        });
        panel.querySelector('[data-sfaf-cal-print-cancel]').addEventListener('click', function () {
            panel.hidden = true;
            open.setAttribute('aria-expanded', 'false');
            open.focus();
        });
        panel.querySelector('[data-sfaf-cal-print-go]').addEventListener('click', function () {
            restore();
            var want = {};
            Array.prototype.forEach.call(panel.querySelectorAll('[data-sfaf-cal-include]'), function (c) { want[c.value] = c.checked; });
            Array.prototype.forEach.call(report.querySelectorAll('[data-sfaf-cal-part]'), function (el) {
                var key = el.getAttribute('data-sfaf-cal-part');
                var cls = el.classList.contains('sfaf-cal-print-only') ? 'sfaf-cal-print-on' : 'sfaf-cal-noprint';
                var on = cls === 'sfaf-cal-print-on' ? want[key] : !want[key];
                if (on && !el.classList.contains(cls)) {
                    el.classList.add(cls);
                    undo.push(function () { el.classList.remove(cls); });
                }
            });
            var stats = {};
            var any = false;
            Array.prototype.forEach.call(panel.querySelectorAll('[data-sfaf-cal-stat-include]'), function (c) { stats[c.value] = c.checked; any = any || c.checked; });
            Array.prototype.forEach.call(report.querySelectorAll('[data-sfaf-cal-trend]'), function (el) {
                var on = any ? !!stats[el.getAttribute('data-sfaf-cal-trend')] : !el.hidden;
                if (el.hidden === !on) { return; }
                var was = el.hidden;
                el.hidden = !on;
                undo.push(function () { el.hidden = was; });
            });
            panel.hidden = true;
            open.setAttribute('aria-expanded', 'false');
            settle();
            window.print();
        });
        window.addEventListener('afterprint', restore);
    }
    // Paper always has the final values, however the print was started.
    window.addEventListener('beforeprint', settle);
})();
