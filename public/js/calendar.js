/**
 * SFAF Calendar Frontend JS
 */
(function($) {
    'use strict';

    var modal = null;
    var currentEventId = null;
    var currentFormats = '';   // the opened button's data-uc-formats (3.102.0)
    var currentEmailRequired = false; // the opened button's data-uc-email-required (3.106.0)
    var currentLastRequired = false;  // the opened button's data-uc-last-required (3.149.0)
    var currentAgreement = null;      // the opened button's data-uc-agreement, parsed (3.110.0)
    var agreedNow = false;            // Confirm RSVP pressed for this submit (3.110.0)
    var currentFull = [];      // the formats with no place left: the waitlist (3.106.0)
    var currentLang = 'en';    // the form's English | Español toggle (3.113.6)
    var currentTexts = [];     // 'sms' and 'whatsapp' when the form offers them (3.130.0)

    /**
     * Run one initialiser without letting it take the others down.
     *
     * These ran as a bare list, so one exception silently killed every
     * initialiser below it, with nothing on the page or in the console to say
     * which. The reveal was last in that list, which is exactly the position
     * that fails first and reports last.
     */
    function run(name, fn) {
        try {
            fn();
        } catch (err) {
            if (window.console && window.console.error) {
                window.console.error('SFAF calendar: ' + name + ' failed and was skipped.', err);
            }
        }
    }

    $(document).ready(function() {
        // FIRST, not last. Everything below binds handlers for things a visitor
        // may not do for another minute; this one decides what the page looks
        // like on arrival, so it must not sit behind eight other functions that
        // could throw first.
        run('reveal', initReveal);
        run('filters', initFilters);
        run('search', initSearch);
        run('rsvp', initRSVP);
        run('follow', initFollow);
        run('addToCalendar', initAddToCalendar);
        run('faq', initFAQ);
        run('pagination', initPagination);
        run('who', initWhoPicker);
        run('views', initViews);
        // After views, which is what puts a month grid on the screen. It is
        // delegated, so the order does not actually matter, and it is here
        // rather than earlier because nothing about the page's first paint
        // depends on it.
        run('monthPreview', initMonthPreview);
        // The announcement card (3.142.0), delegated like the preview.
        run('announcements', function () { initAnnouncements(null); });
        // No initMaps. The event map is server-rendered as an ordinary iframe
        // since 3.26.1, so there is nothing here to initialise and the map does
        // not depend on this file running at all.
    });

    /* -----------------------------------------------------------------------
     * ENTRANCE: list cards on approach, the event page in two halves.
     *
     * THIS OBSERVER CONTACTS NOTHING. It adds a class to an element that is
     * already in the document and already rendered. It has never had anything
     * to do with the map, which the server now renders directly.
     *
     * NOTHING IS EVER HIDDEN WITHOUT A WAY BACK. .uc-reveal is what makes an
     * element start invisible, and it is only ever added here, immediately
     * before the element is handed to an observer that will reveal it. If the
     * observer cannot be built, nothing is marked at all and the page is
     * simply the page. There is no path through this function that leaves
     * content invisible.
     *
     * THE HOST THEME IS NOT CONSULTED AND CANNOT INTERFERE. This calendar runs
     * inside sfaf.org's page, and that page may well have its own scroll
     * behaviour, AOS, a WOW.js, a theme's own observer. An IntersectionObserver
     * is a per-instance object with no shared state and no global handler to
     * collide with, and the class it sets is our own. The only way a theme
     * could affect this is by styling .uc-reveal, which is not a name anything
     * else uses. See the twin of this function in embed.js.
     * -------------------------------------------------------------------- */
    function initReveal() {
        /*
         * WHICH BRANCH RAN, WRITTEN WHERE IT CAN BE READ.
         *
         * "The scroll animations are not appearing" and "this machine asks for
         * reduced motion" look identical from the outside, and guessing between
         * them is what cost 3.16.0 a release. Inspect <html> and it now says
         * data-uc-motion="on" or data-uc-motion="reduced", and if it says
         * neither then this function never ran at all, which is a third and
         * quite different answer.
         */
        var reduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
        document.documentElement.setAttribute('data-uc-motion', reduced ? 'reduced' : 'on');

        // Reduced motion: leave every element exactly as the server sent it.
        if (reduced) {
            return;
        }
        if (!('IntersectionObserver' in window)) {
            document.documentElement.setAttribute('data-uc-motion', 'no-observer');
            return;
        }

        // LIST VIEW ONLY. .uc-event-list is the list panel's own container; the
        // month grid is a <table class="uc-month-grid"> and has no cards in it.
        revealAll(document.querySelectorAll('.uc-event-list .uc-event-card'));

        // The event page. Header and picture are on screen at load, so they are
        // revealed on the next frame rather than on approach; everything below
        // is treated like a list card.
        var single = document.querySelector('.uc-single');
        if (single) {
            var now = single.querySelectorAll('.uc-single-header, .uc-single-image');
            Array.prototype.forEach.call(now, function (el) {
                el.classList.add('uc-reveal', 'uc-reveal-now');
            });
            // Two frames: the first lets the browser paint the hidden state, so
            // the transition has something to run from. One frame is enough in
            // Chrome and is not in Safari.
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    Array.prototype.forEach.call(now, function (el) { el.classList.add('is-in'); });
                });
            });

            revealAll(single.querySelectorAll(
                '.uc-single-body, .uc-donate-block, .uc-galaxy-block, .uc-faq, .uc-series-list, .uc-map, .uc-single-card'
            ));
        }
    }

    /**
     * Hide these, then reveal each one the first time it enters the viewport.
     *
     * ONCE PER ELEMENT: the observer stops watching on the first crossing, so a
     * long list scrolled up and down does not replay. rootMargin brings the
     * trigger 40px inside the bottom edge, so a card has started moving by the
     * time it is properly on screen rather than after.
     */
    function revealAll(nodes) {
        if (!nodes || !nodes.length) {
            return;
        }
        var observer = new IntersectionObserver(function (entries, obs) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) { return; }
                entry.target.classList.add('is-in');
                obs.unobserve(entry.target);
            });
        }, { rootMargin: '0px 0px -40px 0px', threshold: 0.01 });

        Array.prototype.forEach.call(nodes, function (el) {
            if (el.classList.contains('uc-reveal')) { return; }
            el.classList.add('uc-reveal');
            observer.observe(el);
        });
    }

    // Cards appended by "Load more" and by a filter change have never been
    // observed, so they are picked up here. Exposed rather than called inline
    // because the two append sites are in different functions.
    window.sfafRevealNew = function (scope) {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
        if (!('IntersectionObserver' in window)) { return; }
        var root = scope || document;
        revealAll(root.querySelectorAll('.uc-event-list .uc-event-card:not(.uc-reveal)'));
    };

    /* -----------------------------------------------------------------------
     * THE EVENT MAP USED TO BE BUILT HERE, AND IS NOT ANY MORE.
     *
     * initMaps() bound a click handler that assembled a Google Maps iframe from
     * data attributes when somebody pressed "Show map". The button is gone as of
     * 3.26.1 and the map is server-rendered, so the whole function went with it.
     *
     * The reasoning behind the deferred load, which was real and has been
     * weighed rather than forgotten, is recorded at sfaf_event_map_html() in
     * sfaf-template-functions.php. Read it there before adding anything back.
     * -------------------------------------------------------------------- */

    /* -----------------------------------------------------------------------
     * View toggle and month grid, on this site.
     *
     * The MARKUP is identical to the embed's, because both come out of
     * SFAF_Shortcodes. Only the transport differs: here a month is fetched
     * through admin-ajax with a nonce, where the embed uses the public REST
     * route because it cannot obtain one from another origin. Keeping the two
     * behaviours in step is a matter of keeping these two functions honest;
     * everything they operate on is server-rendered once.
     * -------------------------------------------------------------------- */

    /**
     * The per-block set-up, which has to run again on markup that arrives later.
     *
     * Everything else in this file is delegated from the document and therefore
     * survives a block being replaced. These three are bound to elements inside
     * one block, so choosing a group, which re-renders the block, has to redo
     * them or the month grid, the search box and infinite scroll would all go
     * quiet on markup that looks identical.
     */
    function initViewsFor($blocks) {
        $blocks.filter('.uc-calendar').each(function () {
            var $block = $(this);
            restoreView($block);
            bindMonthGrid($block);
        });
        bindSearchIn($blocks);
        $blocks.each(function () { observeSentinels(this); });
    }

    function initViews() {
        initViewsFor($('.uc-calendar'));

        $(document).on('click', '.uc-view-btn', function () {
            var $block = $(this).closest('.uc-calendar');
            showView($block, $(this).attr('data-view') || 'list', true);
        });

        /* SCOPED TO THE BLOCK, NOT TO THE GRID (3.45.0). The month head moved
           out of .uc-month in the combined mode, to span both halves, and the
           month tabs live under the sidebar. Both carry data-goto and both mean
           the same thing, so one handler answers for all of them. */
        $(document).on('click', '.uc-calendar [data-goto]', function () {
            loadMonth($(this).closest('.uc-calendar'), $(this).attr('data-goto'));
        });

        // Tap a day: show it below the grid. A click on an event link inside
        // the cell is a navigation and is left alone.
        $(document).on('click', '.uc-month td.uc-day', function (e) {
            if ($(e.target).closest('a').length) {
                return;
            }
            selectDay($(this).closest('.uc-calendar'), $(this).attr('data-day'));
        });

        $(document).on('keydown', '.uc-month td.uc-day', function (e) {
            /* A key on an announcement bar is the bar's, not the day's (3.142.0). */
            if ($(e.target).closest('.uc-ann-bar').length) {
                return;
            }
            var $cells = $(this).closest('.uc-month').find('td.uc-day');
            var index = $cells.index(this);
            var next = -1;

            if (e.key === 'ArrowRight') { next = index + 1; }
            else if (e.key === 'ArrowLeft') { next = index - 1; }
            else if (e.key === 'ArrowDown') { next = index + 7; }
            else if (e.key === 'ArrowUp') { next = index - 7; }
            else if (e.key === 'Home') { next = index - (index % 7); }
            else if (e.key === 'End') { next = index - (index % 7) + 6; }
            else if (e.key === 'Enter' || e.key === ' ') {
                selectDay($(this).closest('.uc-calendar'), $(this).attr('data-day'));
                e.preventDefault();
                return;
            } else { return; }

            if (next >= 0 && next < $cells.length) {
                $cells.attr('tabindex', '-1');
                $cells.eq(next).attr('tabindex', '0').focus();
                e.preventDefault();
            }
        });
    }

    /** Storage key scoped to this block's filters, so blocks stay independent. */
    function viewKey($block) {
        return 'sfafView:' + [
            $block.attr('data-scope-category') || $block.attr('data-filter-category') || '',
            $block.attr('data-filter-organizer') || '',
            $block.attr('data-filter-series') || '',
            $block.attr('data-filter-venue') || '',
            $block.attr('data-view') || ''
        ].join('|');
    }

    function restoreView($block) {
        var stored = '';
        try {
            stored = window.localStorage.getItem(viewKey($block)) || '';
        } catch (err) { stored = ''; }
        /* A COMBINED BLOCK MAY REMEMBER 'list' AND NOTHING ELSE (3.82.0), which
         * is the same rule viewFor() applies in embed.js and for the same
         * reason: its toggle offers combined and list, so 'list' is the only
         * value its own control could have written, and a stray 'calendar' from
         * another block must not collapse a layout somebody configured. */
        if (($block.attr('data-view') || '') === 'combined') {
            if (stored === 'list') { showView($block, 'list', false); }
            return;
        }
        if (stored === 'list' || stored === 'calendar') {
            showView($block, stored, false);
        } else {
            syncDayPanel($block);
        }
    }

    /**
     * WHICH PANELS A VIEW SHOWS. The twin of panelHiddenFor() in embed.js, and
     * the reasoning is written out there.
     *
     * 'combined' REACHES THIS NOW (3.82.0), which the note here used to say it
     * could not: the mode has a toggle again, because stacked it is a very tall
     * grid with no route to the list. The clause below was written before it
     * was reachable, on the principle that "this call site happens not to do
     * that" is not a property either file should depend on, and it is the
     * reason this one did not have to be found the hard way.
     */
    function panelHiddenFor(view, panel) {
        if (view === 'combined') {
            return (panel === 'list');
        }
        if (view !== 'list' && view !== 'calendar') {
            return false;
        }
        return (view !== panel);
    }

    function showView($block, view, remember) {
        $block.find('.uc-panel-list').prop('hidden', panelHiddenFor(view, 'list'));
        $block.find('.uc-panel-calendar').prop('hidden', panelHiddenFor(view, 'calendar'));

        /* The two pieces only a combined block has. The twin of the block in
         * embed.js's showView(), where the reasoning is written out.
         *
         * THE WRAPPER CLASS NO LONGER COMES OFF (3.95.1). It used to, so that
         * a lone list was not sitting inside a card; the cost was that the
         * list panel then lost the sizing the card gave it and drew 2px wider
         * than the grid and sidebar it replaces. The card is the container all
         * three share, and the list is sized by it like the other two. */
        var $panels = $block.find('.uc-view-panels[data-uc-combined="1"]');
        if ($panels.length) {
            var toCombined = (view === 'combined');
            $block.find('.uc-combined-head').prop('hidden', !toCombined);
            $block.find('.uc-panel-sidebar').prop('hidden', !toCombined);
        }
        // Every mode named, so applying one removes the last rather than
        // leaving the block wearing two.
        $block.removeClass('uc-view-list uc-view-calendar uc-view-combined uc-view-sidebar').addClass('uc-view-' + view);
        $block.attr('data-view', view);

        $block.find('.uc-view-btn').each(function () {
            var on = ($(this).attr('data-view') === view);
            $(this).toggleClass('active', on).attr('aria-pressed', on ? 'true' : 'false');
        });

        if (remember) {
            try { window.localStorage.setItem(viewKey($block), view); } catch (err) { /* private mode */ }
        }
        if (view === 'calendar') {
            syncDayPanel($block);
        }
    }

    function bindMonthGrid($block) {
        syncDayPanel($block);
        prefetchMonths($block);
    }

    function monthParams($block, month) {
        /* The combined mode redraws both halves, so the request has to say so
           and has to carry what the sidebar was built with. See
           ajax_load_month(). */
        /* THE ATTRIBUTE, NOT THE CLASS. "Is this combined" is a fact about the
           block and the server states it once; reading the class meant this
           lookup found nothing while the list was showing, which is a second
           thing the class toggle was quietly breaking. */
        var $panels = $block.find('.uc-view-panels[data-uc-combined="1"]');
        return {
            action: 'uc_load_month',
            nonce: ucData.nonce,
            month: month,
            category: activeCategory($block),
            scope_category: $block.attr('data-scope-category') || '',
            groups: activeGroups($block),
            organizer: $block.attr('data-filter-organizer') || '',
            series: $block.attr('data-filter-series') || '',
            venue: $block.attr('data-filter-venue') || '',
            /* THE SEARCH TERM TRAVELS WITH THE MONTH FROM 3.86.0. It was not in
               this payload, and ajax_load_month() did not read it, and
               month_grid_data() did not apply it. Three places, each of which
               alone was enough to make the box do nothing in calendar view
               while working in list view. */
            s: $block.attr('data-filter-s') || '',
            /* THE VIEW, NOT A BOOLEAN. The server decides the shape from this,
               with the same normalize_view() the first render used, so a redraw
               cannot produce a shape the first render would not have. */
            view: $block.attr('data-view') || ($panels.length ? 'combined' : ''),
            side_count: $panels.attr('data-uc-side-count') || '',
            side_heading: $panels.attr('data-uc-side-heading') || ''
        };
    }

    var monthCache = {};

    /**
     * Cache key for one month of one block.
     *
     * The chosen category is part of it. Without that, filtering to a category
     * and then flipping back would serve the other category's grid out of cache,
     * which is the same class of fault the filter bar itself had.
     */
    /* THE SEARCH TERM AND THE GROUPS ARE PART OF THE KEY (3.86.0). Without the
       term, searching would hit the entry cached for the UNSEARCHED month and
       redraw the grid with everything still on it, which looks exactly like
       search not working and is the harder version of it to find. */
    function monthKey($block, month) {
        return viewKey($block) + '#' + activeCategory($block) + '#' + activeGroups($block)
            + '#' + ($block.attr('data-filter-s') || '') + '#' + month;
    }

    function loadMonth($block, month) {
        var $panel = $block.find('.uc-panel-calendar');
        if (!$panel.length || !month) {
            return;
        }
        /*
         * BOTH HALVES MOVE TOGETHER (3.45.0).
         *
         * The sidebar shows the month the grid shows, so swapping the grid
         * alone would leave October beside September's list. Applied in one
         * place, from one response, so the two cannot get out of step: there is
         * no path here that updates one and not the other.
         */
        function applyMonth($block, data) {
            /* A payload, not a string. jQuery's .html(undefined) is a getter,
               so without this a malformed entry redraws nothing and looks
               exactly like a month that would not move. */
            if (!data || typeof data.html !== 'string') {
                return;
            }
            $panel.html(data.html);
            if (typeof data.side === 'string') {
                $block.find('.uc-panel-sidebar').html(data.side);
            }
            if (typeof data.head === 'string') {
                $block.find('.uc-combined-head').html(data.head);
            }
            bindMonthGrid($block);
        }

        var key = monthKey($block, month);
        if (monthCache[key]) {
            applyMonth($block, monthCache[key]);
            return;
        }

        var $grid = $block.find('.uc-month');
        $grid.addClass('uc-month-loading').attr('aria-busy', 'true');

        $.post(ucData.ajaxUrl, monthParams($block, month))
            .done(function (res) {
                if (!res || !res.success || !res.data || typeof res.data.html !== 'string') {
                    showMonthError($block, month);
                    return;
                }
                monthCache[key] = res.data;
                applyMonth($block, res.data);
            })
            .fail(function () {
                showMonthError($block, month);
            });
    }

    /* A failed month must never look like an empty one: whole months here
       genuinely have no Friday or Sunday events, so silence would be a lie. */
    function showMonthError($block, month) {
        var $grid = $block.find('.uc-month');
        $grid.removeClass('uc-month-loading').removeAttr('aria-busy');
        $grid.find('.uc-month-error').remove();

        var $box = $('<div class="uc-month-error" role="alert"><span>That month could not be loaded.</span></div>');
        $('<button type="button" class="uc-month-retry">Try again</button>')
            .on('click', function () {
                $box.remove();
                loadMonth($block, month);
            })
            .appendTo($box);
        $grid.prepend($box);
    }

    /** Warm the neighbouring months quietly, after first paint. */
    function prefetchMonths($block) {
        var $grid = $block.find('.uc-month');
        if (!$grid.length) {
            return;
        }
        $.each([$grid.attr('data-prev'), $grid.attr('data-next')], function (_, month) {
            var key = monthKey($block, month);
            if (!month || monthCache[key]) {
                return;
            }
            /* THE WHOLE PAYLOAD, the same shape loadMonth() stores (3.45.2).
               This stored the grid string alone while loadMonth() stored the
               object, so applyMonth() read .html off a string, got undefined,
               and jQuery's .html(undefined) is a GETTER: clicking through to a
               warmed month changed nothing at all, silently, and only on the
               months the prefetch had reached. */
            $.post(ucData.ajaxUrl, monthParams($block, month)).done(function (res) {
                if (res && res.success && res.data && typeof res.data.html === 'string') {
                    monthCache[key] = res.data;
                }
            });
        });
    }

    function selectDay($block, day) {
        var $grid = $block.find('.uc-month');
        if (!$grid.length || !day) {
            return;
        }
        $grid.attr('data-selected', day);
        $grid.find('td.uc-day').each(function () {
            var on = ($(this).attr('data-day') === day);
            $(this).toggleClass('uc-day-selected', on).attr('aria-selected', on ? 'true' : 'false');
        });
        renderDayPanel($block, day);
    }

    function renderDayPanel($block, day) {
        var $grid = $block.find('.uc-month');
        var $panel = $grid.find('.uc-month-day-panel');
        var $cell = $grid.find('td.uc-day[data-day="' + day + '"]');
        if (!$panel.length || !$cell.length) {
            return;
        }
        $panel.empty();
        $panel.append($('<h4 class="uc-day-panel-title"></h4>')
            .text(($cell.attr('aria-label') || '').split('.')[0]));

        /* THE CLOSURE COMES WITH THE DAY (3.95.1). The twin of the block in
           embed.js renderDayPanel(), where the reasoning is written out: this
           panel is the readable surface at the widths where the cell hides its
           own closure line, and a closed day was arriving here saying nothing
           about being closed. */
        /* The day's announcements come with it (3.142.0): the cell draws only
           a strip at this width. */
        var $ann = $cell.find('.uc-ann-bars');
        if ($ann.length) {
            $panel.append($ann.clone().find('[aria-expanded]').attr('aria-expanded', 'false').end());
        }

        var $closed = $cell.find('.uc-day-closed-mark');
        if ($closed.length) {
            $panel.append($closed.clone().removeAttr('aria-hidden').attr('class', 'uc-day-panel-closed'));
        }

        var $events = $cell.find('.uc-day-events');
        if (!$events.length || !$events.children().length) {
            if (!$closed.length && !$ann.length) {
                $panel.append('<p class="uc-day-panel-empty">Nothing scheduled on this day.</p>');
            }
            return;
        }
        $panel.append($events.clone());
    }

    /** Never open on a blank day: today if it has events, else the next that does. */
    function syncDayPanel($block) {
        var $grid = $block.find('.uc-month');
        if (!$grid.length) {
            return;
        }
        var already = $grid.attr('data-selected');
        if (already) {
            renderDayPanel($block, already);
            return;
        }
        var today = $grid.attr('data-today') || '';
        var $todayCell = $grid.find('td.uc-day[data-day="' + today + '"]');
        var day = '';

        if ($todayCell.length && parseInt($todayCell.attr('data-count') || '0', 10) > 0) {
            day = today;
        } else {
            $grid.find('td.uc-day').each(function () {
                var d = $(this).attr('data-day');
                if (parseInt($(this).attr('data-count') || '0', 10) > 0) {
                    if (!day) { day = d; }
                    if (d >= today) { day = d; return false; }
                }
            });
        }
        if (day) {
            selectDay($block, day);
        }
    }

    /**
     * Pagination: Load More button + Infinite scroll.
     * (Next/Previous is plain links and needs no JS.)
     */
    function initPagination() {
        // Load More
        $(document).on('click', '.uc-load-more', function() {
            var $container = $(this).closest('[data-render]');
            loadMoreEvents($container, $(this));
        });

        observeSentinels(document);
    }

    /**
     * Watch every infinite-scroll sentinel that is not already watched.
     *
     * Called on load AND after a filter or search rebuilds the control. A
     * sentinel put back into the page by syncPagination() is a new element, and
     * one that nothing observes is an infinite scroll that silently stops at
     * page one.
     */
    function observeSentinels(root) {
        if (!('IntersectionObserver' in window)) {
            return;
        }
        var sentinels = (root || document).querySelectorAll('.uc-infinite-sentinel');
        Array.prototype.forEach.call(sentinels, function (sentinel) {
            if (sentinel._ucObserver) {
                return;
            }
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        loadMoreEvents($(sentinel).closest('[data-render]'), $(sentinel));
                    }
                });
            }, { rootMargin: '300px' });
            observer.observe(sentinel);
            sentinel._ucObserver = observer;
        });
    }

    function loadMoreEvents($container, $trigger) {
        if (!$container.length || $container.data('uc-loading')) {
            return;
        }
        var page = parseInt($container.attr('data-page') || '1', 10);
        var maxPages = parseInt($container.attr('data-max-pages') || '1', 10);
        var next = page + 1;

        if (next > maxPages) {
            finishPagination($container, $trigger);
            return;
        }

        $container.data('uc-loading', true);
        var isButton = $trigger.is('button');
        if (isButton) {
            $trigger.prop('disabled', true).text('Loading…');
        } else {
            $trigger.closest('.uc-pagination-infinite').addClass('is-loading');
        }

        $.ajax({
            url: ucData.ajaxUrl,
            method: 'POST',
            // Carries the chosen category and the search term, so the next page
            // is the next page of what is on screen rather than of everything.
            data: listParams($container, next),
            success: function(resp) {
                if (resp && resp.html) {
                    $container.find('.uc-event-list, .uc-upcoming-list').first().append(resp.html);
                    $container.attr('data-page', next);
                    // Cards that were not in the document when initReveal() ran
                    // have never been observed. Without this they would simply
                    // be visible, which is correct but inconsistent with the
                    // page they were appended to.
                    if (window.sfafRevealNew) { window.sfafRevealNew($container[0]); }
                }
                if (!resp || !resp.has_more || next >= maxPages) {
                    finishPagination($container, $trigger);
                } else if (isButton) {
                    $trigger.prop('disabled', false).text('Load More');
                } else {
                    $trigger.closest('.uc-pagination-infinite').removeClass('is-loading');
                }
            },
            error: function() {
                if (isButton) {
                    $trigger.prop('disabled', false).text('Load More');
                } else {
                    $trigger.closest('.uc-pagination-infinite').removeClass('is-loading');
                }
            },
            complete: function() {
                $container.data('uc-loading', false);
            }
        });
    }

    function finishPagination($container, $trigger) {
        var $pagination = $trigger.closest('.uc-pagination');
        if ($trigger.is('button')) {
            $pagination.remove();
        } else {
            if ($trigger[0] && $trigger[0]._ucObserver) {
                $trigger[0]._ucObserver.disconnect();
            }
            $pagination.remove();
        }
    }

    /**
     * FAQ accordion (single event page).
     */
    function initFAQ() {
        $(document).on('click', '.uc-faq-q', function() {
            var $item = $(this).closest('.uc-faq-item');
            var open  = $item.toggleClass('open').hasClass('open');
            $(this).attr('aria-expanded', open ? 'true' : 'false');
            $(this).find('.uc-faq-toggle').text(open ? '–' : '+');
        });
    }

    /**
     * The category this block is currently showing.
     *
     * TWO ATTRIBUTES, NOT ONE. data-scope-category is what the shortcode was
     * written to show and never changes; data-active-category is what the
     * visitor picked. The server clamps the second to the first, so a block
     * scoped to one programme cannot be widened from here.
     */
    function activeCategory($block) {
        var active = $block.attr('data-active-category') || '';
        if (active !== '') {
            return active;
        }
        /* A block naming series as well (3.150.0): its categories widen the
           series on the server, so with nothing chosen there is no category
           to send. See SFAF_Shortcodes::split_category_scope(). */
        var series = $block.attr('data-filter-series') || '';
        if (series !== '' && series !== '0' && ($block.attr('data-scope-category') || '') !== '') {
            return '';
        }
        return $block.attr('data-scope-category') || $block.attr('data-filter-category') || '';
    }

    /** The groups this block is narrowed to, as the server wants them. */
    function activeGroups($block) {
        return $block.attr('data-active-groups') || '';
    }

    /** Everything a list request needs, in one place, so no caller can differ. */
    function listParams($block, page) {
        return {
            action:         'uc_load_events',
            nonce:          ucData.nonce,
            page:           page,
            per_page:       $block.attr('data-per-page'),
            category:       activeCategory($block),
            scope_category: $block.attr('data-scope-category') || '',
            groups:         activeGroups($block),
            organizer:      $block.attr('data-filter-organizer') || '',
            series:         $block.attr('data-filter-series') || '',
            venue:          $block.attr('data-filter-venue') || '',
            s:              $block.attr('data-filter-s') || '',
            // The pins this page drew, so the next page leaves them out (3.111.0).
            pin:            $block.attr('data-filter-pin') || '',
            render:         $block.attr('data-render') || 'card'
        };
    }

    /**
     * Category filter buttons.
     *
     * THIS ASKS THE SERVER. It used to hide cards that were already in the page,
     * which meant three separate wrong answers: it only ever looked at the
     * events on the current page, so a category with events on page two showed
     * fewer than it had; it compared one slug against one slug, so an event in
     * two categories was findable under only one of them; and the count it wrote
     * was how many cards were left visible rather than how many events matched.
     *
     * The query is the same one the first page load and the search box run, so
     * a category chosen here returns exactly the events that category holds.
     * The count changing is the point.
     */
    /**
     * ORGANIZERS AND GROUPS, ONE CONTROL (3.85.0).
     *
     * THE SERVER RENDERS THIS WORKING. The panel opens without JavaScript,
     * because popovertarget is declarative, and Apply is a real submit on a
     * real GET form. Everything here is enhancement over markup that already
     * answers, which is the same shape as initLoadMore() over the pagination
     * links. Stamping data-uc-who-live is what hides Apply, so the button is
     * only ever hidden once something is actually listening.
     */
    /**
     * Hide the groups the chosen organizers do not run.
     *
     * MODULE LEVEL BECAUSE reloadBlock() HAS TO CALL IT TOO (3.89.0). This was
     * inside initWhoPicker(), which runs once at ready. The hiding is an
     * ATTRIBUTE ON EACH ROW and reloadBlock() replaces every row, so after a
     * tick the server's freshly rendered options came back unhidden and the
     * narrowing undid itself one frame after being applied. The handlers are
     * delegated and survived; the state they had written did not.
     *
     * THE TWO RULES ARE DECISIONS, NOT IMPLEMENTATION. A group with no
     * organizered events is ALWAYS shown, because an empty list is missing
     * information rather than a mismatch, and on the current data it is about a
     * third of them. A ticked group is never hidden, or a filter runs with
     * nothing on screen to see it by or clear it with. embed.js carries the
     * same two, in its own narrowWho().
     */
    function narrowWho(root) {
        var panel = $(root).find('[data-uc-who-panel]')[0];
        if (!panel) { return; }
        var orgs = $(panel).find('[data-uc-who-organizer]').filter(':checked').map(function () {
            return String(this.value || '');
        }).get().filter(Boolean);
        var $opts = $(panel).find('[data-uc-who-group-orgs]');
        var shown = 0;

        $opts.each(function () {
            var mine = String($(this).attr('data-uc-who-group-orgs') || '').split(/\s+/).filter(Boolean);
            var box = $(this).find('input')[0];
            var keep = !orgs.length
                || !mine.length
                || (box && box.checked)
                || mine.some(function (s) { return orgs.indexOf(s) > -1; });
            $(this).prop('hidden', !keep);
            if (keep) { shown++; }
        });

        $(panel).find('[data-uc-who-none]').prop('hidden', shown > 0 || !$opts.length);
    }

    function initWhoPicker() {
        /* Shared by the change handler below, declared here so a redraw that
           re-enters this function cannot orphan a pending redraw. */
        var whoTimer = null;

        function panelOf(el) { return $(el).closest('[data-uc-who]').find('[data-uc-who-panel]')[0] || null; }

        function selected(panel, sel) {
            return $(panel).find(sel).filter(':checked').map(function () {
                return String(this.value || '');
            }).get().filter(Boolean);
        }

        /* THE LABEL SAYS WHAT IS ON. Same rule the server used, kept in one
           shape so the closed control does not change wording when the script
           takes over: names while they fit, a count after that. */
        function relabel(root) {
            var panel = $(root).find('[data-uc-who-panel]')[0];
            if (!panel) { return; }
            var names = $(panel).find('input:checked').map(function () {
                return $(this).next('span').text().trim();
            }).get();
            var text = !names.length ? 'Organizers and groups'
                : (names.length <= 2 ? names.join(', ') : names.length + ' selected');
            $(root).find('[data-uc-who-label]').text(text);
            $(root).find('[data-uc-who-trigger]').toggleClass('active', names.length > 0);
        }

        /**
         * SELECTING ORGANIZERS NARROWS THE GROUPS, AND ONLY IN THAT DIRECTION.
         * Organizer is the controlling filter; choosing a group does not narrow
         * the organizers, because then each would be hiding the other's options
         * and neither list could be trusted to be complete.
         *
         * A GROUP WITH NO ORGANIZERED EVENTS IS ALWAYS SHOWN. Its data
         * attribute is empty, which is missing information rather than a
         * statement that it is not this organizer's, and on the current data
         * that is roughly a third of the groups while Mark is still setting
         * organizers by hand. Hiding them the moment somebody picks an
         * organizer would empty most of the list and read as a broken control.
         *
         * A TICKED GROUP IS NEVER HIDDEN. Hiding something already selected
         * would leave a filter running with no way to see or clear it.
         */
        function narrow(root) { narrowWho(root); }

        /* NOTHING REORDERS THIS LIST (3.93.0), AND THE SECOND REMOVAL FOLLOWS
           FROM THE FIRST. Ticked items used to move to the top of their column,
           and a whole reorder() existed to do that on OPEN rather than on
           click, so a row never moved out from under the cursor between one
           press and the next.

           Selection-first earns its place in a long scrolling list, where the
           thing somebody just ticked would otherwise be out of sight. This
           panel shows all thirty-four at once in two columns, so it bought
           nothing and cost somebody their place: the name they were reading
           moved. With the sort gone there is nothing for the on-open timing to
           protect, so that goes too rather than being left as a function that
           reorders nothing.

           The order is alphabetical, ticked or not, which is the order the
           server sends. */

        /* NOTHING POSITIONS THE PANEL ANY MORE (3.86.0), and that is the fix.
           It was `position: fixed` at 0,0 until a script moved it from the
           popover's `toggle` event, so wherever that event did not fire it
           opened in the top left corner of the viewport. The stylesheet places
           it absolutely under its trigger now, which needs no script, no
           popover API and no anchor positioning. There is no place() left to
           fail to run. */

        /* THE data-uc-who-live STAMP IS GONE (3.87.0). It existed to hide the
           Apply button once a script was listening, and Apply is inside
           <noscript> now, so with script it is not in the document to hide.
           A stamp whose only reader has gone is a thing the next person has to
           work out the purpose of. */

        /* Narrowing applied once for what the server rendered, because a block
           can arrive with organizers already selected from the query string. */
        $('[data-uc-who]').each(function () { narrow(this); });

        /* DELEGATED, so a block redrawn by reloadBlock() keeps its behaviour.
           The previous version bound the open handler with .each() at ready,
           which is one of the two ways this control could lose its script. */
        $(document).on('toggle', '[data-uc-who]', function () {
            if (!this.open) { return; }
            var panel = $(this).find('[data-uc-who-panel]')[0];
            if (!panel) { return; }
            narrow(this);
        });

        /* LIGHT DISMISS, which a popover gave for free and a <details> does not.
           Closing on an outside click is what makes this behave like a menu
           rather than a panel somebody has to press the trigger again to shut. */
        $(document).on('click', function (e) {
            $('[data-uc-who][open]').each(function () {
                if (this.contains(e.target)) { return; }
                this.open = false;
            });
        });
        $(document).on('keydown', function (e) {
            if ('Escape' !== e.key && 'Esc' !== e.key) { return; }
            $('[data-uc-who][open]').each(function () {
                this.open = false;
                var s = $(this).find('[data-uc-who-trigger]')[0];
                if (s) { s.focus(); }
            });
        });

        $(document).on('change', '[data-uc-who-organizer], [data-uc-who-group]', function () {
            var root = $(this).closest('[data-uc-who]')[0];
            var $block = $(this).closest('.uc-calendar');
            if (!root || !$block.length) { return; }

            var panel = panelOf(this);

            /*
             * THE PANEL ANSWERS AT ONCE AND THE CALENDAR FOLLOWS (3.87.0).
             *
             * narrow() and relabel() are local and cost nothing, so the groups
             * hide and the trigger updates on the tick itself. Only the
             * CALENDAR redraw is delayed, and it is delayed because it is a
             * whole-block request: somebody choosing three organizers in a
             * second would otherwise fire three, each replacing the markup the
             * next one is being ticked into.
             *
             * 350ms, which is longer than the search box's 250ms on purpose. A
             * search is one field typed continuously; this is several separate
             * decisions, and the pause between ticking two boxes is longer than
             * the pause between two keystrokes.
             *
             * THIS IS WHAT REPLACES THE APPLY BUTTON rather than being an
             * optimisation on top of it. Without the delay, live filtering on a
             * control with thirty-four options is worse than the button was.
             */
            narrow(root);
            relabel(root);

            $block.attr('data-active-organizer', selected(panel, '[data-uc-who-organizer]').join(','));
            $block.attr('data-active-groups', selected(panel, '[data-uc-who-group]').join(','));

            if (whoTimer) { clearTimeout(whoTimer); }
            whoTimer = setTimeout(function () {
                whoTimer = null;
                /* Found again rather than closed over: an earlier redraw may
                   already have replaced the element this handler was given. */
                var $live = $('[data-uc-who]').closest('.uc-calendar').first();
                reloadBlock($live.length ? $live : $block);
            }, 350);
        });

        $(document).on('click', '[data-uc-who-clear]', function (e) {
            e.preventDefault();
            var root = $(this).closest('[data-uc-who]')[0];
            var $block = $(this).closest('.uc-calendar');
            if (!root) { return; }
            $(root).find('input:checked').prop('checked', false);
            narrow(root);
            relabel(root);
            if ($block.length) {
                $block.attr('data-active-organizer', '').attr('data-active-groups', '');
                reloadBlock($block);
            }
        });
    }

    function initFilters() {
        $(document).on('click', '.uc-filter-btn', function (e) {
            /*
             * THE PILL IS A SUBMIT BUTTON AND THIS IS WHAT STOPS IT SUBMITTING
             * (3.98.1). It sits inside the filter bar's real GET form, which is
             * what makes it work with script off, so with script on the default
             * has to be taken away or the block filters in place and the page
             * reloads on top of it a moment later. The same line is in
             * embed.js.
             */
            e.preventDefault();
            var $btn   = $(this);
            var $block = $btn.closest('.uc-calendar, .uc-upcoming-widget');
            var cat    = String($btn.attr('data-category') || 'all');

            if (!$block.length) {
                return;
            }

            $block.find('.uc-filter-btn').removeClass('active').attr('aria-pressed', 'false');
            $btn.addClass('active').attr('aria-pressed', 'true');

            $block.attr('data-active-category', cat === 'all' ? '' : cat);
            // A different category holds different groups, so the second-level
            // choice cannot survive the first-level one changing. Left in place
            // it would be a filter for something not on screen.
            $block.attr('data-active-groups', '');
            reloadBlock($block);
        });

        /*
         * THE ORGANIZER, AS A REAL QUERY (3.50.0).
         *
         * This control existed and did nothing: it rendered on this site only,
         * with no handler in either script, so choosing an organizer changed
         * neither the rows nor the count. It runs the same server query the
         * chips run now, for the same reason they do: hiding rows would only
         * ever see the page already downloaded.
         *
         * The group choice is cleared with it. A different organizer holds
         * different series, so a pill left selected would be a filter for
         * something no longer on screen.
         */
        $(document).on('change', '[data-uc-organizer]', function () {
            var $sel   = $(this);
            var $block = $sel.closest('.uc-calendar, .uc-upcoming-widget');
            var slug   = String($sel.val() || 'all');

            if (!$block.length) {
                return;
            }

            $block.attr('data-active-organizer', slug === 'all' ? '' : slug);
            $block.attr('data-active-groups', '');
            reloadBlock($block);
        });

        /*
         * THE SECOND LEVEL. Multi-select, because asking for two groups means
         * "either of these", and a server query for the same reason the category
         * chips are one: hiding rows would only ever see the current page, and a
         * shorter list is indistinguishable from "no such group".
         *
         * The whole block is re-rendered rather than just the list, because the
         * row itself and the breadcrumb above it both change with the answer.
         */
        $(document).on('click', '[data-uc-group]', function (e) {
            var $el = $(this);
            if ($el.is('input')) {
                return; // the change handler below owns the checkbox form
            }
            e.preventDefault();
            toggleGroup($el.closest('.uc-calendar'), String($el.attr('data-uc-group') || ''));
        });

        $(document).on('change', 'input[data-uc-group]', function () {
            toggleGroup($(this).closest('.uc-calendar'), String($(this).attr('data-uc-group') || ''));
        });

        $(document).on('click', '[data-uc-group-clear]', function (e) {
            e.preventDefault();
            var $block = $(this).closest('.uc-calendar');
            $block.attr('data-active-groups', '');
            reloadBlock($block);
        });

        /*
         * THE ORGANIZER, AS A REAL QUERY (3.50.0).
         *
         * This control existed and did nothing: it rendered on this site only,
         * with no handler in either script, so choosing an organizer changed
         * neither the rows nor the count. It runs the same server query the
         * chips run now, for the same reason they do: hiding rows would only
         * ever see the page already downloaded.
         *
         * The group choice is cleared with it. A different organizer holds
         * different series, so a pill left selected would be a filter for
         * something no longer on screen.
         */
        $(document).on('change', '[data-uc-organizer]', function () {
            var $sel   = $(this);
            var $block = $sel.closest('.uc-calendar, .uc-upcoming-widget');
            var slug   = String($sel.val() || 'all');

            if (!$block.length) {
                return;
            }

            $block.attr('data-active-organizer', slug === 'all' ? '' : slug);
            $block.attr('data-active-groups', '');
            reloadBlock($block);
        });

        /* The breadcrumb steps back up a level. "All" clears both, the category
         * segment clears only the groups under it. */
        $(document).on('click', '[data-uc-crumb]', function (e) {
            e.preventDefault();
            var $block = $(this).closest('.uc-calendar');
            if ($(this).attr('data-uc-crumb') === 'all') {
                $block.attr('data-active-category', '');
            }
            $block.attr('data-active-groups', '');
            reloadBlock($block);
        });

        /*
         * THE ORGANIZER, AS A REAL QUERY (3.50.0).
         *
         * This control existed and did nothing: it rendered on this site only,
         * with no handler in either script, so choosing an organizer changed
         * neither the rows nor the count. It runs the same server query the
         * chips run now, for the same reason they do: hiding rows would only
         * ever see the page already downloaded.
         *
         * The group choice is cleared with it. A different organizer holds
         * different series, so a pill left selected would be a filter for
         * something no longer on screen.
         */
        $(document).on('change', '[data-uc-organizer]', function () {
            var $sel   = $(this);
            var $block = $sel.closest('.uc-calendar, .uc-upcoming-widget');
            var slug   = String($sel.val() || 'all');

            if (!$block.length) {
                return;
            }

            $block.attr('data-active-organizer', slug === 'all' ? '' : slug);
            $block.attr('data-active-groups', '');
            reloadBlock($block);
        });
    }

    /** Add or remove one group from the selection, then ask the server again. */
    function toggleGroup($block, slug) {
        if (!$block.length || !slug) {
            return;
        }
        var current = activeGroups($block);
        var list = current === '' ? [] : current.split(',');
        var at = $.inArray(slug, list);

        if (at === -1) {
            list.push(slug);
        } else {
            list.splice(at, 1);
        }
        $block.attr('data-active-groups', list.join(','));
        reloadBlock($block);
    }

    /**
     * Re-render the whole block for the filters it now holds.
     *
     * The list alone is not enough here: the Groups row is derived from what the
     * chosen category contains, and the breadcrumb states where the visitor is.
     * Both are server-rendered, so both come back with the block.
     */
    function reloadBlock($block) {
        if (!$block.length) {
            return;
        }
        /*
         * The block is asked for in the SAME shape the shortcode renders it:
         * `category` is the block's own scope and `active_category` is what the
         * visitor picked, kept apart exactly as they are on a page load. Sending
         * the effective category as the scope would let a chip promote itself
         * into the block's definition, and the next request could not tell the
         * two apart any more.
         */
        var params = {
            action:          'uc_load_block',
            nonce:           ucData.nonce,
            per_page:        $block.attr('data-per-page'),
            category:        $block.attr('data-scope-category') || '',
            active_category: $block.attr('data-active-category') || '',
            active_groups:   activeGroups($block),
            organizer:        $block.attr('data-scope-organizer') || $block.attr('data-filter-organizer') || '',
            active_organizer: $block.attr('data-active-organizer') || '',
            filters:          $block.attr('data-filters') || '',
            series:          $block.attr('data-filter-series') || '',
            venue:           $block.attr('data-filter-venue') || '',
            s:               $block.attr('data-filter-s') || '',
            // The block's own pins; the server sets them aside while a visitor narrows.
            pin:             $block.attr('data-pin') || '',
            layout:          ($block.attr('data-render') === 'compact') ? 'compact' : 'cards',
            view:            $block.attr('data-view') || 'list',
            month:           $block.find('.uc-month').attr('data-month') || $block.attr('data-month') || '',
            toggle:          $block.find('.uc-view-toggle').length ? 'yes' : 'no'
        };

        $block.addClass('uc-searching');
        $.ajax({
            url: ucData.ajaxUrl,
            method: 'POST',
            data: params,
            success: function (resp) {
                if (!resp || !resp.html) {
                    // Say nothing rather than blank the calendar somebody was
                    // reading. The filters on the block are unchanged, so
                    // pressing again retries.
                    return;
                }
                /*
                 * THE OPEN FILTER PANEL SURVIVES THE REDRAW (3.87.0).
                 *
                 * This replaces the whole block, and the server renders the
                 * Organizers and groups control CLOSED because a <details> is
                 * closed unless it says otherwise. That was invisible while an
                 * Apply button did the reloading, since the panel was on its
                 * way out anyway. With Apply gone and every tick applying
                 * immediately, the panel would shut on the first box ticked and
                 * ticking two would be impossible.
                 *
                 * Read off the outgoing block and put back on the incoming one,
                 * here rather than in the who handler, because this is the one
                 * place that swaps the markup.
                 */
                var whoWasOpen = $block.find('[data-uc-who]').prop('open');
                var $fresh = $(resp.html);
                $block.replaceWith($fresh);
                if (whoWasOpen) { $fresh.find('[data-uc-who]').prop('open', true); }
                /* The rows are new markup, so the hiding is reapplied or the
                   groups the chosen organizers do not run come back one frame
                   after being hidden. See narrowWho(). */
                $fresh.find('[data-uc-who]').each(function () { narrowWho(this); });
                initViewsFor($fresh);
            },
            complete: function () {
                $block.removeClass('uc-searching');
            }
        });

        /*
         * A chip on a card filters IN PLACE rather than navigating. The href is
         * a real calendar URL carrying ?uc_cat=, because that is what has to
         * happen without JavaScript, in a new tab, or in an embed whose script
         * did not run. When the script IS running and the chip is inside a
         * calendar block, there is nowhere to go: the calendar is already here.
         */
        $(document).on('click', '.uc-lc-chip-link', function (e) {
            var $block = $(this).closest('.uc-calendar, .uc-upcoming-widget');
            if (!$block.length || e.which > 1 || e.metaKey || e.ctrlKey || e.shiftKey) {
                return;
            }
            var slug = String($(this).attr('data-uc-cat') || '');
            if (!slug) {
                return;
            }
            e.preventDefault();

            var $btn = $block.find('.uc-filter-btn[data-category="' + slug + '"]');
            if ($btn.length) {
                $btn.trigger('click');
                return;
            }
            // No button for it: the bar is switched off, or the block is scoped
            // elsewhere. Run the same query anyway; the server decides.
            $block.attr('data-active-category', slug);
            $block.attr('data-active-groups', '');
            reloadBlock($block);
        });

        /*
         * THE ORGANIZER, AS A REAL QUERY (3.50.0).
         *
         * This control existed and did nothing: it rendered on this site only,
         * with no handler in either script, so choosing an organizer changed
         * neither the rows nor the count. It runs the same server query the
         * chips run now, for the same reason they do: hiding rows would only
         * ever see the page already downloaded.
         *
         * The group choice is cleared with it. A different organizer holds
         * different series, so a pill left selected would be a filter for
         * something no longer on screen.
         */
        $(document).on('change', '[data-uc-organizer]', function () {
            var $sel   = $(this);
            var $block = $sel.closest('.uc-calendar, .uc-upcoming-widget');
            var slug   = String($sel.val() || 'all');

            if (!$block.length) {
                return;
            }

            $block.attr('data-active-organizer', slug === 'all' ? '' : slug);
            $block.attr('data-active-groups', '');
            reloadBlock($block);
        });
    }

    /**
     * Put the pagination control back, or take it away, to match the answer.
     *
     * A category with three events must not keep a Load More button from the
     * unfiltered list, and going back to All Events must bring it back.
     */
    function syncPagination($block, resp) {
        var hasMore = !!(resp && resp.has_more);
        var $pag    = $block.find('.uc-pagination');
        var style   = $block.attr('data-pagination') || 'load_more';

        if (!hasMore) {
            $pag.remove();
            return;
        }
        // Numbered page links are server-rendered against a page count this
        // request has changed, so they are not rebuilt here: they would be
        // links to pages of the previous result set. Load More and the infinite
        // sentinel carry no page numbers and can be put back safely.
        if (!$pag.length && style !== 'pages') {
            var html = (style === 'infinite')
                ? '<div class="uc-pagination uc-pagination-infinite"><div class="uc-infinite-sentinel" aria-hidden="true"></div><div class="uc-loading-indicator">Loading…</div></div>'
                : '<div class="uc-pagination uc-pagination-loadmore"><button type="button" class="uc-load-more">Load More</button></div>';
            // Immediately after the cards, which is where the server puts it.
            $block.find('.uc-event-list, .uc-upcoming-list').first().after(html);
            observeSentinels($block[0]);
        }
    }

    /**
     * Search, run by the server.
     *
     * WHAT THIS REPLACES, AND WHY IT HAD TO GO. The old version read the text
     * out of the cards already on the page and hid the ones that did not
     * match. That has two problems and the smaller one is that it only ever
     * looked at the current page: with twelve events shown and forty on the
     * calendar, searching found nothing in the other twenty-eight and said so
     * by showing a shorter list, which reads exactly like "no such event".
     *
     * The bigger one is that it searched the CARD, not the EVENT. A card
     * carries the title, a summary trimmed to twenty-five words, and the time
     * and location line. Everything else about an event, the rest of the
     * description, the venue, the organizer, the series, the category, the
     * FAQ, is not on the card and so could not be found, which is why the
     * search appeared not to look through an event's text. It could not.
     *
     * The query now goes to the server and comes back as a new list, through
     * exactly the same renderer and the same filters as the first page load.
     * SFAF_Search decides what "matches" means, in one place, for this and for
     * the embed and for the caladmin list.
     */
    function initSearch() {
        bindSearchIn($('.uc-calendar, .uc-upcoming-widget'));
    }

    /**
     * Bind the search box inside each of these blocks.
     *
     * Guarded, because a block that has just been re-rendered is passed through
     * here again and a second listener on the same box would fire two requests
     * per keystroke.
     */
    function bindSearchIn($blocks) {
        $blocks.filter('.uc-calendar, .uc-upcoming-widget').each(function () {
            var $block = $(this);
            var $input = $block.find('.uc-search');
            if (!$input.length || $input.attr('data-uc-search-bound') === '1') {
                return;
            }
            $input.attr('data-uc-search-bound', '1');

            var timer = null;
            var seq = 0;

            function run() {
                var term = $.trim($input.val() || '');
                $block.attr('data-filter-s', term);

                /*
                 * THE GRID AND THE SIDEBAR ARE REDRAWN TOO (3.86.0).
                 *
                 * This only ever updated the list, so in calendar view the box
                 * quietly refreshed a HIDDEN panel and the month grid beside it
                 * never moved. The organizer filter has always narrowed the grid
                 * because it goes through reloadBlock(); search does not, and
                 * deliberately still does not, because reloadBlock() replaces
                 * the whole block INCLUDING THIS INPUT and would take the focus
                 * out from under somebody mid-word.
                 *
                 * loadMonth() replaces the grid and the sidebar panels only, so
                 * the search box keeps its focus and its caret. Same endpoint,
                 * same clamping, same query as every other filter on the bar.
                 */
                var $grid = $block.find('.uc-month');
                if ($grid.length) {
                    loadMonth($block, $grid.attr('data-month') || $block.attr('data-month') || '');
                }

                var $list = $block.find('.uc-event-list, .uc-upcoming-list').first();
                if (!$list.length) {
                    return;
                }

                // Every request carries a number and only the newest one is
                // allowed to write. Without this, a slow request for "har"
                // can land after a fast one for "harm reduction" and put the
                // wrong list on screen under the right search box.
                seq++;
                var mine = seq;
                $block.addClass('uc-searching');

                $.ajax({
                    url: ucData.ajaxUrl,
                    method: 'POST',
                    // The same parameter builder the filter chips and Load More
                    // use, so a search inside a chosen category keeps that
                    // category instead of quietly widening back to everything.
                    data: listParams($block, 1),
                    success: function (resp) {
                        if (mine !== seq) {
                            return; // a newer search has already answered
                        }
                        $list.html((resp && resp.html) ? resp.html : '');
                        // Back to page one: the list on screen is now the
                        // first page of a different result set, and leaving
                        // the old number here would make Load More append
                        // page five of it.
                        $block.attr('data-page', '1');
                        if (!resp || !resp.html) {
                            $list.html('<p class="uc-empty">No events match that search.</p>');
                        }
                        if (resp && typeof resp.max_pages !== 'undefined') {
                            $block.attr('data-max-pages', String(resp.max_pages));
                        }
                        if (window.sfafRevealNew) { window.sfafRevealNew($block[0]); }
                        setCount($block, (resp && typeof resp.total !== 'undefined') ? resp.total : null);
                        syncPagination($block, resp);
                    },
                    complete: function () {
                        if (mine === seq) {
                            $block.removeClass('uc-searching');
                        }
                    }
                });
            }

            $input.on('input', function () {
                clearTimeout(timer);
                timer = setTimeout(run, 250);
            });
            // Enter should not submit whatever form the shortcode happens to
            // sit inside, and should not wait out the debounce either.
            $input.on('keydown', function (e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    clearTimeout(timer);
                    run();
                }
            });
        });
    }

    /**
     * The number above the list.
     *
     * PREFER THE SERVER'S TOTAL. Counting the cards on screen was only ever
     * right when there was one page, and it is what made a filtered calendar
     * report "12 events coming up" because twelve was the page size. The card
     * count remains as a fallback for a response that did not carry a total.
     */
    function setCount($block, total) {
        var $scope = ($block && $block.length) ? $block : $(document);
        var value  = (total === null || typeof total === 'undefined')
            ? $scope.find('.uc-event-card:visible, .uc-compact-card:visible').length
            : total;
        $scope.find('.uc-count-number').text(value);
    }

    /* ---------------------------------------------------------------------
     * OPENING A MODAL IN THE TOP LAYER.
     *
     * Both modals here used to be divs toggled with an `active` class, relying
     * on `position: fixed` and a large z-index. On resources.sfaf.org that put
     * the registration dialog under the theme's header and centred it on the
     * page rather than the viewport. See the block above
     * `dialog.uc-rsvp-modal-overlay` in calendar.css for why one cause
     * produces both symptoms and why no number written by us could fix it.
     *
     * showModal() is what changes: the element is painted above every stacking
     * context in the document and its containing block is the viewport, so
     * neither an ancestor's transform nor a theme's header can reach it. Focus
     * moves into the dialog and the rest of the page goes inert, both of which
     * this dialog should always have had.
     *
     * THE FALLBACK IS THE OLD BEHAVIOUR, not an error. A browser without
     * showModal() gets the `open` attribute instead, which makes the dialog
     * display: flex and leaves it competing on z-index exactly as before. That
     * is worse on this one theme and no worse than today anywhere else.
     *
     * THE FRAME BETWEEN display AND opacity IS NOT DECORATION. The element
     * goes from `display: none` to `display: flex` in the same tick, and a
     * transition cannot start from a box that did not exist a moment ago. One
     * animation frame later, it can, and the fade is preserved.
     * ------------------------------------------------------------------- */
    function openOverlay($el) {
        var el = $el[0];
        if (!el) { return; }
        if (typeof el.showModal === 'function') {
            if (!el.open) { el.showModal(); }
        } else {
            el.setAttribute('open', '');
        }
        if (window.requestAnimationFrame) {
            window.requestAnimationFrame(function () { $el.addClass('active'); });
        } else {
            $el.addClass('active');
        }
    }

    function closeOverlay($el) {
        var el = $el[0];
        if (!el) { return; }
        $el.removeClass('active');
        if (typeof el.close === 'function') {
            if (el.open) { el.close(); }
        } else {
            el.removeAttribute('open');
        }
    }

    /**
     * RSVP system
     */
    function initRSVP() {
        // Build the modal (inject into body once)
        var modalHTML = '<dialog class="uc-rsvp-modal-overlay" id="uc-rsvp-modal">' +
            '<div class="uc-rsvp-modal">' +
                '<div class="uc-rsvp-form-view">' +
                    // ENGLISH | ESPAÑOL (3.113.6), in the modal's top padding so
                    // the form is no taller. A pill with a globe from 3.126.0.
                    // It opens on startLang(); what is picked is sent and kept
                    // with the registration.
                    '<div class="uc-rsvp-lang" role="group" aria-label="Language / Idioma">' +
                        '<svg class="uc-rsvp-lang-globe" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3.5 9.5h17M3.5 14.5h17"/><path d="M12 3a15 15 0 0 1 0 18 15 15 0 0 1 0-18z"/></svg>' +
                        '<span class="uc-rsvp-lang-pill">' +
                            '<button type="button" lang="en" data-uc-lang-pick="en" aria-pressed="true">English</button>' +
                            '<button type="button" lang="es" data-uc-lang-pick="es" aria-pressed="false">Español</button>' +
                        '</span>' +
                    '</div>' +
                    '<h3 id="uc-rsvp-heading">Register for this Event</h3>' +
                    '<p class="uc-modal-subtitle" id="uc-rsvp-event-title"></p>' +
                    '<div class="uc-rsvp-form">' +
                        // HOW WILL YOU ATTEND, ON A HYBRID EVENT AND NOWHERE
                        // ELSE (3.96.0).
                        //
                        // FIRST, BECAUSE IT CHANGES WHAT THE REST OF THE FORM
                        // MEANS. What somebody picks here decides which
                        // capacity they take a place in and whether they are
                        // sent the address or the meeting link, so asking it
                        // after their name and email would be asking the one
                        // question that matters last.
                        //
                        // EMPTY AND HIDDEN UNTIL THE BUTTON SAYS OTHERWISE. The
                        // modal is built once for the whole page and does not
                        // know which event it is about to describe; the button
                        // that opens it carries data-uc-formats and
                        // data-uc-full, both decided by the server. Nothing
                        // here works out for itself what a format is or whether
                        // one has room.
                        '<div class="uc-rsvp-format" id="uc-rsvp-format" hidden></div>' +
                        // QUESTIONS FOR REGISTRANTS (3.106.2), after the format
                        // because an in-person question follows it, and before
                        // the name and email. Drawn from the button's
                        // data-uc-questions; empty and hidden when it has none.
                        '<div class="uc-rsvp-questions" id="uc-rsvp-questions" hidden></div>' +
                        // TWO FIELDS, AND THE SECOND IS GENUINELY OPTIONAL,
                        // unless the event ticks Last name required (3.149.0),
                        // when the label says so and any one letter counts.
                        //
                        // Somebody registering for an HIV testing session or a
                        // trans health group has good reason to give a first
                        // name and no more, and some people have one name. The
                        // label says optional, the validator does not ask for
                        // it, and the server does not require it either, so
                        // there is no level at which it quietly becomes
                        // mandatory.
                        '<div><label for="uc-rsvp-first-name" data-uc-w="first">First Name *</label>' +
                            '<input type="text" id="uc-rsvp-first-name" autocomplete="given-name" placeholder="Your first name" data-uc-w-ph="first_ph" /></div>' +
                        '<div><label for="uc-rsvp-last-name" id="uc-rsvp-last-label" data-uc-w="last">Last Name (optional)</label>' +
                            '<input type="text" id="uc-rsvp-last-name" autocomplete="family-name" placeholder="Your last name" data-uc-w-ph="last_ph" /></div>' +
                        '<div><label for="uc-rsvp-email" data-uc-w="email">Email *</label>' +
                            '<input type="email" id="uc-rsvp-email" placeholder="your@email.com" data-uc-w-ph="email_ph" />' +
                            // WHAT THE ADDRESS IS USED FOR, on every form and
                            // whether or not a box below is ticked (3.102.0;
                            // Mark's words since the boxes, 3.124.0).
                            '<p class="uc-rsvp-note" data-uc-w="email_use">We use your email for this event, and only add it to a list if you tick a box below.</p>' +
                            // REGISTERING WITHOUT ONE (3.102.0). The field stays
                            // required; this box is the only way past it. It is
                            // not offered to somebody joining online, and the
                            // line after it says so in its place. syncNoEmail()
                            // decides which of the two shows.
                            '<label class="uc-rsvp-optin uc-rsvp-noemail" id="uc-rsvp-noemail-wrap">' +
                                '<input type="checkbox" id="uc-rsvp-noemail" value="1" />' +
                                '<span data-uc-w="noemail">I do not use email, or prefer not to share it.</span>' +
                            '</label>' +
                            '<p class="uc-rsvp-note" id="uc-rsvp-noemail-note" data-uc-w="noemail_note" hidden>You will not get a confirmation, a reminder, or notice of changes.</p>' +
                            '<p class="uc-rsvp-note" id="uc-rsvp-online-note" data-uc-w="online_email" hidden>Joining online needs an email address for the meeting link.</p></div>' +
                        // NOT FORMATTED AS THEY TYPE. The number is punctuated
                        // once, on the server, when it is complete and only if
                        // it is a plain US ten-digit number. See
                        // SFAF_RSVP::format_phone(). Nothing rewrites the value
                        // under the caret while somebody is still typing it,
                        // and an international number, a country code or an
                        // extension is kept exactly as entered.
                        // The label is Mark's longer one when texts can go (3.131.0).
                        '<div><label for="uc-rsvp-phone" id="uc-rsvp-phone-label" data-uc-w="phone">Phone (optional)</label>' +
                            '<input type="tel" id="uc-rsvp-phone" autocomplete="tel" placeholder="(555) 000-0000" />' +
                            // TEXT OR WHATSAPP (3.131.0, Mark's words): shown from
                            // the moment the form opens when the button says texts
                            // can go. Two boxes, at most one ticked, neither when the
                            // form opens; pressing the ticked one again clears it.
                            // One ticked makes the phone required and shows Mark's
                            // consent line and the privacy policy under them.
                            '<fieldset class="uc-rsvp-texts" id="uc-rsvp-text-wrap" hidden>' +
                                '<legend data-uc-w="updates_by">Get event updates by:</legend>' +
                                '<label class="uc-rsvp-optin"><input type="checkbox" name="uc-rsvp-text-channel" value="sms" /><span data-uc-w="by_sms">Text</span></label>' +
                                '<label class="uc-rsvp-optin" id="uc-rsvp-text-wa"><input type="checkbox" name="uc-rsvp-text-channel" value="whatsapp" /><span data-uc-w="by_whatsapp">WhatsApp</span></label>' +
                                '<p class="uc-rsvp-note" id="uc-rsvp-text-consent" hidden><span id="uc-rsvp-sms-consent" data-uc-w="text_consent">Text me updates about this event. Message frequency varies. Msg &amp; data rates may apply. Reply STOP to opt out, HELP for help.</span>' +
                                    '<span id="uc-rsvp-wa-consent" data-uc-w="wa_consent" hidden>Send me WhatsApp updates about this event. Message frequency varies. Data rates may apply. Reply STOP to opt out, HELP for help.</span> ' +
                                    '<a id="uc-rsvp-privacy" href="https://www.sfaf.org/privacy-policy/" target="_blank" rel="noopener" data-uc-w="privacy">Privacy policy</a>' +
                                    // The carrier campaign's terms, beside the privacy policy (3.134.0).
                                    '<span aria-hidden="true"> &middot; </span><a id="uc-rsvp-terms" href="https://www.sfaf.org/calendar/events-calendar-terms-conditions/" target="_blank" rel="noopener" data-uc-w="terms">Terms</a></p>' +
                            '</fieldset></div>' +
                        // STAY IN TOUCH (3.124.0): the SFAF box, then one per
                        // team whose Mailchimp sign-up this event shows, drawn
                        // by renderLists() from the button. SEPARATE FROM THE
                        // RSVP, AND NEVER PRE-TICKED: registering for an event
                        // is not consent to a mailing list, so each is its own
                        // decision and starts off.
                        '<fieldset class="uc-rsvp-stay" id="uc-rsvp-stay">' +
                            '<legend data-uc-w="stay">Stay in touch</legend>' +
                            '<label class="uc-rsvp-optin">' +
                                '<input type="checkbox" id="uc-rsvp-optin" value="1" />' +
                                '<span data-uc-w="optin">Sign me up for SFAF Newsletter and Updates</span>' +
                            '</label>' +
                            '<div id="uc-rsvp-lists"></div>' +
                        '</fieldset>' +
                        '<div class="uc-rsvp-error" id="uc-rsvp-error" style="display:none;"></div>' +
                        '<button class="uc-rsvp-submit" id="uc-rsvp-submit-btn">Register Now</button>' +
                        '<button class="uc-rsvp-cancel" id="uc-rsvp-cancel-btn" data-uc-w="cancel">Cancel</button>' +
                    '</div>' +
                '</div>' +
                '<div class="uc-rsvp-success" id="uc-rsvp-success" style="display:none;">' +
                    '<div class="uc-check">&#10003;</div>' +
                    '<p id="uc-rsvp-success-msg">You are registered!</p>' +
                    '<p class="uc-modal-subtitle" id="uc-rsvp-success-sub">We look forward to seeing you.</p>' +
                    // How they will also hear from us, by text or WhatsApp (3.131.0).
                    '<p class="uc-modal-subtitle" id="uc-rsvp-success-texts" style="display:none;"></p>' +
                    // THE EMAIL, STATED NEUTRALLY.
                    //
                    // "It may be in your spam folder" undercuts a message that
                    // has just been sent: it invites the reader to doubt
                    // whether it went at all. This says the confirmation is
                    // coming and names the two places to look, in one
                    // sentence, as an instruction rather than an apology.
                    '<p class="uc-rsvp-inbox-note" data-uc-w="inbox">Check your inbox for a confirmation, including your spam folder.</p>' +
                    // ADD TO CALENDAR, HERE, BECAUSE THIS IS THE MOMENT.
                    //
                    // Somebody who has just registered is thinking about the
                    // date. The confirmation email carries these same two
                    // links, and it may take a minute to arrive or land
                    // somewhere they have to go looking; this is the second
                    // where the answer to "will I remember this" is one tap.
                    // The two destinations are built server side by the same
                    // helpers the email uses, so the modal cannot offer a
                    // different link from the message.
                    '<div class="uc-rsvp-addcal-row" id="uc-rsvp-addcal" style="display:none;">' +
                        '<a class="uc-rsvp-addcal uc-rsvp-addcal-primary" id="uc-rsvp-gcal" href="#" target="_blank" rel="noopener noreferrer" data-uc-w="gcal">Add to Google Calendar</a>' +
                        '<a class="uc-rsvp-addcal uc-rsvp-addcal-secondary" id="uc-rsvp-ics" href="#" data-uc-w="ics">Add to Apple or Outlook</a>' +
                    '</div>' +
                    '<button class="uc-rsvp-cancel" id="uc-rsvp-close-btn" style="margin-top: 16px;" data-uc-w="close">Close</button>' +
                '</div>' +
            '</div>' +
        '</dialog>';

        $('body').append(modalHTML);
        modal = $('#uc-rsvp-modal');
        addLangStyle();

        // The toggle: the form's words change at once, and the choice is sent.
        $(document).on('click', '[data-uc-lang-pick]', function () {
            setLang($(this).attr('data-uc-lang-pick'));
        });

        /* A dialog closes itself on Escape, and that path does not go through
           closeOverlay(). Listening for its own close event is what keeps the
           fade class and the pending event id from surviving it. */
        modal.on('close', function () {
            modal.removeClass('active');
            currentEventId = null;
        });

        // Open modal
        $(document).on('click', '.uc-rsvp-btn', function(e) {
            e.preventDefault();
            currentEventId = $(this).data('event-id');
            
            // The event name, from the button that knows it. This used to read
            // .uc-card-title out of the enclosing .uc-event-card, which only
            // exists in a list: pressing RSVP on the event page itself found
            // no card, no title, and opened the modal with a blank subtitle.
            // The card is still the fallback for any older markup that has the
            // class but not the attribute.
            var title = ($(this).data('event-title') || '').toString().trim();
            if (!title) {
                title = $(this).closest('.uc-event-card').find('.uc-card-title').text().trim();
            }
            $('#uc-rsvp-event-title').text(title);

            // WHICH FORMATS THIS EVENT OFFERS, from the button the server
            // stamped. Drawn before the reset below, so the reset clears these
            // radios too and no previous event's choice survives into this one.
            renderFormatChoice(this);
            renderQuestions(this);
            renderLists(this);
            currentFormats = ($(this).attr('data-uc-formats') || '');
            currentEmailRequired = ($(this).attr('data-uc-email-required') === '1');
            // Last name required (3.149.0): the label says so, and so does the check.
            currentLastRequired = ($(this).attr('data-uc-last-required') === '1');
            $('#uc-rsvp-last-label').attr('data-uc-w', currentLastRequired ? 'last_req' : 'last')
                .data('ucEn', currentLastRequired ? 'Last Name *' : 'Last Name (optional)');
            $('#uc-rsvp-last-name').prop('required', currentLastRequired).attr('aria-required', currentLastRequired ? 'true' : null);
            currentFull = ($(this).attr('data-uc-full') || '').split(',').filter(Boolean);
            currentAgreement = null;
            agreedNow = false;
            try { currentAgreement = JSON.parse($(this).attr('data-uc-agreement') || 'null'); } catch (err) { currentAgreement = null; }
            currentLang = startLang($(this).attr('data-uc-lang'));
            // Text and WhatsApp (3.131.0): what the server offers, shown at
            // once, neither ticked; the phone's label says what it is for.
            currentTexts = ($(this).attr('data-uc-texts') || '').split(',').filter(Boolean);
            if ($(this).attr('data-uc-privacy')) { $('#uc-rsvp-privacy').attr('href', $(this).attr('data-uc-privacy')); }
            $('#uc-rsvp-text-wa').prop('hidden', currentTexts.indexOf('whatsapp') < 0);
            $('input[name="uc-rsvp-text-channel"]').prop('checked', false);
            $('#uc-rsvp-text-wrap').prop('hidden', !currentTexts.length);
            $('#uc-rsvp-phone-label').attr('data-uc-w', currentTexts.length ? 'phone_texts' : 'phone')
                .data('ucEn', currentTexts.length ? 'Phone number, for event updates by text or WhatsApp (optional)' : 'Phone (optional)');
            $('#uc-rsvp-success-texts').hide().text('');
            syncTexts();

            // Reset form. The opt-in is cleared with everything else: it must
            // never carry a previous visitor's tick into a fresh form.
            $('#uc-rsvp-first-name, #uc-rsvp-last-name, #uc-rsvp-email, #uc-rsvp-phone').val('');
            $('#uc-rsvp-optin').prop('checked', false);
            $('#uc-rsvp-noemail').prop('checked', false);
            $('#uc-rsvp-error').hide();
            // The previous registrant's greeting and their add-to-calendar
            // links belong to their event, not to this one.
            $('#uc-rsvp-success-msg').text(W('registered', 'You are registered!'));
            $('#uc-rsvp-success-sub').text(W('see_you', 'We look forward to seeing you.'));
            $('#uc-rsvp-addcal').hide();
            // A cleared field is not an invalid field. Reopening the modal must
            // not show last time's complaint about an empty box.
            if (window.sfafEmail) { window.sfafEmail.clear(document.getElementById('uc-rsvp-email')); }
            $('#uc-rsvp-submit-btn').prop('disabled', false);
            $('.uc-rsvp-form-view').show();
            $('#uc-rsvp-success').hide();
            $('#uc-rsvp-success .uc-rsvp-inbox-note').show();
            syncNoEmail();
            setLang(currentLang);

            openOverlay(modal);
        });

        // Close modal
        modal.on('click', function(e) {
            if (e.target === this) closeModal();
        });
        $(document).on('click', '#uc-rsvp-cancel-btn, #uc-rsvp-close-btn', function() {
            closeModal();
        });
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && !agreementOpen()) closeModal();
        });

        // Text or WhatsApp, at most one (3.131.0): ticking one unticks the
        // other, and pressing the ticked one again leaves neither.
        $(document).on('change', 'input[name="uc-rsvp-text-channel"]', function () {
            if (this.checked) { $('input[name="uc-rsvp-text-channel"]').not(this).prop('checked', false); }
            syncTexts();
            $('#uc-rsvp-error').hide();
        });

        initAgreement();

        // The no-email box, and a format choice that can take it away.
        $(document).on('change', '#uc-rsvp-noemail, #uc-rsvp-format input[type="radio"]', function () {
            syncNoEmail();
            syncWaitlist();
            syncQuestions();
        });

        // Submit RSVP
        $(document).on('click', '#uc-rsvp-submit-btn', function() {
            submitRSVP();
        });

        // Submit on Enter
        modal.on('keydown', 'input', function(e) {
            if (e.key === 'Enter') submitRSVP();
        });
    }

    function closeModal() {
        closeOverlay(modal);
        currentEventId = null;
    }

    /* ---------------------------------------------------------------------
     * THE REGISTRATION AGREEMENT (3.110.0)
     *
     * A second modal <dialog>, over the RSVP form, opened by Register Now when
     * the event asks: the agreement as the event wrote it, the tick, Confirm
     * RSVP (off until the tick is on) and Cancel. The words come from the
     * button, in the event's language. A modal dialog is announced as one and
     * makes the page behind it inert; Tab is also kept inside by hand, as the
     * editor's tour does. Esc or Cancel closes it with nothing sent and puts
     * focus back on Register Now. Confirm closes it and sends the form as
     * today, with agreed=1, which the server checks.
     * ------------------------------------------------------------------ */
    function agreementOpen() {
        var d = document.getElementById('uc-agree');
        return !!(d && d.open);
    }

    function initAgreement() {
        if (document.getElementById('uc-agree')) { return; }
        $('body').append(
            '<dialog class="uc-rsvp-modal-overlay uc-agree-dialog" id="uc-agree" aria-labelledby="uc-agree-heading" aria-describedby="uc-agree-text">' +
                '<div class="uc-rsvp-modal uc-agree">' +
                    '<h3 id="uc-agree-heading"></h3>' +
                    '<div class="uc-agree-text" id="uc-agree-text"></div>' +
                    '<label class="uc-rsvp-optin uc-agree-tick" for="uc-agree-tick">' +
                        '<input type="checkbox" id="uc-agree-tick" value="1" />' +
                        '<span id="uc-agree-tick-label"></span>' +
                    '</label>' +
                    '<div class="uc-agree-actions">' +
                        '<button type="button" class="uc-rsvp-submit" id="uc-agree-confirm" disabled></button>' +
                        '<button type="button" class="uc-rsvp-cancel" id="uc-agree-cancel"></button>' +
                    '</div>' +
                '</div>' +
            '</dialog>'
        );
        $(document).on('change', '#uc-agree-tick', function () {
            $('#uc-agree-confirm').prop('disabled', !this.checked);
        });
        $(document).on('click', '#uc-agree-cancel', function () { closeAgreement(); });
        $(document).on('click', '#uc-agree-confirm', function () {
            if (!$('#uc-agree-tick').is(':checked')) { return; }
            agreedNow = true;
            closeAgreement();
            submitRSVP();
        });
        var d = document.getElementById('uc-agree');
        // A press on the dim, outside the panel, is Cancel too.
        d.addEventListener('click', function (e) { if (e.target === d) { closeAgreement(); } });
        // The browser's own Esc fires cancel on a modal dialog: handled as Cancel.
        d.addEventListener('cancel', function (e) { e.preventDefault(); closeAgreement(); });
        d.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); closeAgreement(); return; }
            if (e.key !== 'Tab') { return; }
            var list = Array.prototype.filter.call(d.querySelectorAll('input, button'), function (el) { return !el.disabled; });
            var at = list.indexOf(document.activeElement);
            e.preventDefault();
            if (!list.length) { return; }
            if (at < 0) { list[0].focus(); return; }
            list[(at + (e.shiftKey ? list.length - 1 : 1)) % list.length].focus();
        });
    }

    function openAgreement() {
        var a = currentAgreement || {};
        $('#uc-agree-heading').text(W('agreement_heading', a.heading || ''));
        $('#uc-agree-text').html(a.text || '');
        $('#uc-agree-tick-label').text(W('agreement_tick', a.tick || ''));
        $('#uc-agree-confirm').text(W('agreement_confirm', a.confirm || '')).prop('disabled', true);
        $('#uc-agree-cancel').text(W('agreement_cancel', a.cancel || ''));
        $('#uc-agree').attr('lang', currentLang);
        $('#uc-agree-tick').prop('checked', false);
        var d = document.getElementById('uc-agree');
        if (typeof d.showModal === 'function') { if (!d.open) { d.showModal(); } } else { d.setAttribute('open', ''); }
        $(d).addClass('active');
        document.getElementById('uc-agree-tick').focus();
    }

    function closeAgreement() {
        var d = document.getElementById('uc-agree');
        if (d) {
            $(d).removeClass('active');
            if (typeof d.close === 'function') { if (d.open) { d.close(); } } else { d.removeAttribute('open'); }
        }
        var back = document.getElementById('uc-rsvp-submit-btn');
        if (back) { back.focus(); }
    }

    /**
     * Whether somebody may register without an email, and what the field does.
     *
     * NOT WHEN THEY ARE JOINING ONLINE (3.102.0). The meeting link is sent by
     * email and nowhere else. That is an online event, or a hybrid one with
     * online chosen, both read from what the server stamped on the button and
     * the radio the person picked. The box is taken away, unticked, and one
     * line says why in its place. SFAF_RSVP::submit() refuses the same case.
     *
     * TICKED, THE FIELD IS CLEARED AND DISABLED rather than hidden, so the
     * form still shows where an address would go, and nothing typed there can
     * be sent by accident.
     */
    function syncNoEmail() {
        var formats = (currentFormats || '').split(',').filter(Boolean);
        var chosen = $('#uc-rsvp-format input[type="radio"]:checked').val() || '';
        var online = (formats.length === 1 && formats[0] === 'online') ||
            (formats.length > 1 && chosen === 'online');
        var box = $('#uc-rsvp-noemail');
        var field = document.getElementById('uc-rsvp-email');

        if (online) {
            box.prop('checked', false);
            $('#uc-rsvp-noemail-wrap').attr('hidden', 'hidden');
            $('#uc-rsvp-online-note').removeAttr('hidden');
        } else if (currentEmailRequired) {
            /* EMAIL REQUIRED TO REGISTER (3.106.0): the box is not offered at
               all, and SFAF_RSVP::submit() refuses a registration without one. */
            box.prop('checked', false);
            $('#uc-rsvp-noemail-wrap').attr('hidden', 'hidden');
            $('#uc-rsvp-online-note').attr('hidden', 'hidden');
        } else {
            $('#uc-rsvp-noemail-wrap').removeAttr('hidden');
            $('#uc-rsvp-online-note').attr('hidden', 'hidden');
        }

        var none = box.is(':checked');
        if (none) {
            $('#uc-rsvp-email').val('');
            if (window.sfafEmail && field) { window.sfafEmail.clear(field); }
        }
        $('#uc-rsvp-email').prop('disabled', none);
        if (none) {
            $('#uc-rsvp-noemail-note').removeAttr('hidden');
        } else {
            $('#uc-rsvp-noemail-note').attr('hidden', 'hidden');
        }
    }

    /**
     * Draw "How will you attend?" for a hybrid event, and nothing otherwise.
     *
     * ONE FORMAT MEANS NO QUESTION. An in-person or online event has one
     * answer, so asking is asking somebody to confirm the only thing they could
     * have said. The block is emptied and hidden, which also clears whatever
     * the previous event left in it.
     *
     * A FULL FORMAT IS SHOWN AND DISABLED, NOT OMITTED. Somebody who came to
     * join online needs to be told that online is full; leaving the option out
     * tells them nothing and reads as the event simply not offering it. When
     * both are full the whole form is beside the point, and the server refuses
     * anyway, so the question is drawn with both marked and the message says so.
     *
     * THE SERVER DECIDED BOTH LISTS. This reads two attributes and draws them.
     * It does not ask what a format is or count anything, so what is on the
     * screen and what SFAF_RSVP::submit() will accept cannot drift apart.
     */
    /* THE WAITLIST'S WORDS (3.106.0). The format this person is signing up
       for decides it: the one they picked on a hybrid event, else the event's
       one format. The server decides again when the form is sent, so this only
       keeps the screen honest. */
    function waitlistChosen() {
        var formats = (currentFormats || '').split(',').filter(Boolean);
        var chosen = $('#uc-rsvp-format input[type="radio"]:checked').val() || '';
        if (formats.length === 1) { return currentFull.indexOf(formats[0]) !== -1; }
        return chosen !== '' && currentFull.indexOf(chosen) !== -1;
    }
    function submitLabel() {
        return waitlistChosen() ? WW('wait_heading', 'Join the waitlist') : WW('submit', 'Register Now');
    }
    function syncWaitlist() {
        var wait = waitlistChosen();
        $('#uc-rsvp-heading').html(wait ? WW('wait_heading', 'Join the waitlist') : WW('heading', 'Register for this Event'));
        $('#uc-rsvp-submit-btn').html(submitLabel());
    }

    /* ENGLISH | ESPAÑOL (3.113.6). The words come from the server once per page,
       both languages, in ucData.rsvpWords (SFAF_Messages::form_words()); the
       English in the markup is what shows if they did not arrive. What people
       typed for the event, its questions and its agreement, is printed as typed. */
    function Wl(lang, key, fallback) {
        var all = (window.ucData && window.ucData.rsvpWords) || {};
        var set = all[lang] || {};
        return (typeof set[key] === 'string' && set[key] !== '') ? set[key] : fallback;
    }
    function W(key, fallback) { return Wl(currentLang, key, fallback); }
    /* ONE HEIGHT IN BOTH LANGUAGES (3.113.8). Spanish runs longer and wrapped
       where English did not, so the form grew and shrank under the toggle. Each
       phrase that switches now carries the other language's words in the same
       grid cell, invisible, so every line already takes the room of the longer
       of the two and nothing moves when the toggle is pressed. The hidden twin
       is out of the accessibility tree and cannot be selected. */
    /* THE LANGUAGE THE FORM OPENS IN (3.126.0): the browser's first language
       when it is English or Spanish, the event's for any other. The toggle
       still decides what is sent, and so every email to that person. */
    /* TEXT OR WHATSAPP (3.131.0). What is ticked, '' for neither or when the
       form does not offer texts; one ticked makes the phone required and shows
       the consent line; a number is usable when SFAF_Texts::e164() takes it. */
    function textChannel() {
        return currentTexts.length ? ($('input[name="uc-rsvp-text-channel"]:checked').val() || '') : '';
    }
    function syncTexts() {
        var on = !!textChannel();
        $('#uc-rsvp-text-consent').prop('hidden', !on);
        // WhatsApp has its own consent line (3.132.0).
        $('#uc-rsvp-sms-consent').prop('hidden', textChannel() === 'whatsapp');
        $('#uc-rsvp-wa-consent').prop('hidden', textChannel() !== 'whatsapp');
        $('#uc-rsvp-phone').prop('required', on).attr('aria-required', on ? 'true' : null);
    }
    function phoneUsable(raw) {
        var t = String(raw || '').trim();
        var d = t.replace(/(x|ext\.?)\s*[0-9]+$/i, '').replace(/[^0-9]/g, '');
        if (t.charAt(0) === '+') { return d.length >= 8 && d.length <= 15; }
        return d.length === 10 || (d.length === 11 && d.charAt(0) === '1');
    }
    function startLang(eventLang) {
        var nav = window.navigator || {};
        var first = String((nav.languages && nav.languages[0]) || nav.language || '').toLowerCase().split(/[-_]/)[0];
        if (first === 'en' || first === 'es') { return first; }
        return (eventLang === 'es') ? 'es' : 'en';
    }
    function otherLang() { return currentLang === 'es' ? 'en' : 'es'; }
    function twin(on, off) {
        if (off === on) { return esc(on); }
        return '<span class="uc-w2"><span>' + esc(on) + '</span><span class="uc-w2-off" aria-hidden="true" lang="' + otherLang() + '">' + esc(off) + '</span></span>';
    }
    function WW(key, fallback) { return twin(W(key, fallback), Wl(otherLang(), key, fallback)); }
    function setLang(lang) {
        currentLang = (lang === 'es') ? 'es' : 'en';
        $('#uc-rsvp-modal .uc-rsvp-modal').attr('lang', currentLang);
        $('[data-uc-lang-pick]').each(function () {
            $(this).attr('aria-pressed', $(this).attr('data-uc-lang-pick') === currentLang ? 'true' : 'false');
        });
        $('#uc-rsvp-modal [data-uc-w]').each(function () {
            var key = $(this).attr('data-uc-w');
            if (!$(this).data('ucEn')) { $(this).data('ucEn', $(this).find('.uc-w2').length ? Wl('en', key, '') : $(this).text()); }
            $(this).html(WW(key, $(this).data('ucEn')));
        });
        $('#uc-rsvp-modal [data-uc-w-ph]').each(function () {
            if (!$(this).data('ucEnPh')) { $(this).data('ucEnPh', $(this).attr('placeholder')); }
            $(this).attr('placeholder', W($(this).attr('data-uc-w-ph'), $(this).data('ucEnPh')));
        });
        $('#uc-rsvp-modal [data-uc-fmt]').each(function () {
            var f = $(this).attr('data-uc-fmt'), k = (f === 'online') ? 'online' : 'in_person', en = (f === 'online') ? 'Online' : 'In person';
            var full = !!$(this).attr('data-uc-fmt-full');
            $(this).html(twin(W(k, en) + (full ? ' ' + W('waitlist_tag', '(waitlist)') : ''),
                Wl(otherLang(), k, en) + (full ? ' ' + Wl(otherLang(), 'waitlist_tag', '(waitlist)') : '')));
        });
        if (currentQuestions) {
            $('#uc-rsvp-questions .uc-rsvp-q-heading').html(WW('q_heading', currentQuestions.heading));
            $('#uc-rsvp-questions .uc-rsvp-q-more-label').html(WW('q_more', currentQuestions.more));
        }
        $('#uc-rsvp-lists [data-uc-team]').each(function () {
            var name = $(this).attr('data-uc-team'), en = 'Sign me up for %s email updates';
            $(this).html(twin(W('team_optin', en).replace('%s', name), Wl(otherLang(), 'team_optin', en).replace('%s', name)));
        });
        if (!$('#uc-rsvp-submit-btn').prop('disabled')) { syncWaitlist(); } else { $('#uc-rsvp-heading').html(waitlistChosen() ? WW('wait_heading', 'Join the waitlist') : WW('heading', 'Register for this Event')); }
        $('#uc-rsvp-error').hide();
    }
    /* A TEAM'S BOX PER MAILCHIMP CONNECTION (3.124.0), from the button the
       server stamped: [{id, name}], or nothing. Drawn unticked every time the
       form opens, so no previous visitor's tick survives. The words are the
       form's language, the team's name as the admin typed it. */
    function renderLists(btn) {
        var box = $('#uc-rsvp-lists').empty(), lists = [];
        try { lists = JSON.parse($(btn).attr('data-uc-lists') || '[]') || []; } catch (err) { lists = []; }
        lists.forEach(function (l) {
            if (!l || !l.id) { return; }
            box.append(
                '<label class="uc-rsvp-optin">' +
                    '<input type="checkbox" name="uc_rsvp_list" value="' + esc(l.id) + '" />' +
                    '<span data-uc-team="' + esc(l.name || '') + '">' + esc(W('team_optin', 'Sign me up for %s email updates').replace('%s', l.name || '')) + '</span>' +
                '</label>');
        });
    }
    function addLangStyle() {
        if (document.getElementById('uc-rsvp-lang-css')) { return; }
        /* Here and not in calendar.css, which the embed loads: the embed never
           draws this form, and 3.113.6 changes nothing the embed receives.
           A PILL (3.126.0): one 1px #0E7680 outline round both buttons, the
           chosen one white on #0E7680 and the other #0E7680 on white, 5.35:1
           both; the brand teal fill with Dark Gray ink on hover, as the
           secondary button. The outline is the pill's ::before, so each button
           is its whole target: 24px tall, the WCAG target size, inside the
           modal's 32px top padding. ON A PHONE each button is 44px tall, as
           every control on this form is there (3.110.0), with its fill clipped
           inside 9px of transparent border to a 28px pill: the toggle joins the
           flow, pulled 28px up into the padding, so the form is 16px taller, as
           it was, and nothing overlaps the heading. */
        $('head').append('<style id="uc-rsvp-lang-css">' +
            '.uc-rsvp-modal-overlay .uc-rsvp-form-view{position:relative}' +
            '.uc-rsvp-modal-overlay .uc-rsvp-lang{position:absolute;top:-28px;right:-12px;display:flex;align-items:center;gap:6px;font-family:var(--uc-font-heading);font-size:13px;line-height:16px;color:#6B7280}' +
            '.uc-rsvp-modal-overlay .uc-rsvp-lang-globe{display:block;flex:none;width:14px;height:14px}' +
            '.uc-rsvp-modal-overlay .uc-rsvp-lang-pill{position:relative;display:inline-flex;align-items:stretch}' +
            '.uc-rsvp-modal-overlay .uc-rsvp-lang-pill::before{content:"";position:absolute;top:0;right:0;bottom:0;left:0;border:1px solid #0E7680;border-radius:999px;background:#fff}' +
            '.uc-rsvp-modal-overlay .uc-rsvp-lang button{position:relative;margin:0;padding:4px 10px;border:0;border-radius:999px;background:none;background-clip:padding-box;color:#0E7680;font-family:var(--uc-font-heading);font-size:13px;font-weight:600;line-height:16px;text-decoration:none;cursor:pointer}' +
            '.uc-rsvp-modal-overlay .uc-rsvp-lang button:hover{background-color:#16BECF;color:#373433}' +
            '.uc-rsvp-modal-overlay .uc-rsvp-lang button[aria-pressed="true"]{background-color:#0E7680;color:#fff;cursor:default}' +
            '.uc-rsvp-modal-overlay .uc-w2{display:inline-grid;max-width:100%}' +
            '.uc-rsvp-modal-overlay .uc-w2>span{grid-area:1/1;min-width:0}' +
            '.uc-rsvp-modal-overlay .uc-w2-off{visibility:hidden;-webkit-user-select:none;user-select:none}' +
            /* Stay in touch (3.124.0): a fieldset with no box, its legend the
               other field labels' 13px/600, the boxes .uc-rsvp-optin as the SFAF
               one always was. Here, not in calendar.css, for the reason above. */
            '.uc-rsvp-modal-overlay .uc-rsvp-stay{border:0;padding:0;margin:2px 0 0;min-width:0}' +
            '.uc-rsvp-modal-overlay .uc-rsvp-stay>legend{padding:0;margin:0;font-size:13px;font-weight:600;line-height:1.4;color:var(--uc-text)}' +
            '.uc-rsvp-modal-overlay .uc-rsvp-stay>.uc-rsvp-optin{margin-top:2px}' +
            '@media (max-width:600px){' +
                '.uc-rsvp-modal-overlay .uc-rsvp-lang{position:static;justify-content:flex-end;height:44px;margin:-28px -12px 0 0}' +
                '.uc-rsvp-modal-overlay .uc-rsvp-lang-pill::before{top:8px;bottom:8px}' +
                '.uc-rsvp-modal-overlay .uc-rsvp-lang button{padding:5px 12px;border-top:9px solid transparent;border-bottom:9px solid transparent}' +
                /* The modal's ring, 2px outside the 28px pill rather than round the 44px button. */
                '.uc-rsvp-modal-overlay .uc-rsvp-lang button:focus-visible{outline-offset:-6px}' +
            '}' +
            '</style>');
    }

    /**
     * QUESTIONS FOR REGISTRANTS (3.106.2).
     *
     * One fieldset per question, in order, with the question and the option
     * words as the organizer typed them. Checkboxes for pick any and radios for
     * pick one, square and round as on the rest of the calendar. An option
     * that allows it has an "Additional info" line beside it. The heading and
     * that label come from the server in the event's language.
     *
     * IN PERSON ONLY questions show only when In person is the chosen format on
     * a hybrid event, and a hidden question is never sent. The server asks the
     * same of every answer it receives, required ones included.
     */
    var currentQuestions = null;
    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function renderQuestions(btn) {
        var box = $('#uc-rsvp-questions');
        box.empty().attr('hidden', 'hidden');
        currentQuestions = null;
        var raw = $(btn).attr('data-uc-questions') || '';
        if (!raw) { return; }
        try { currentQuestions = JSON.parse(raw); } catch (err) { currentQuestions = null; }
        if (!currentQuestions || !currentQuestions.items || !currentQuestions.items.length) {
            currentQuestions = null;
            return;
        }
        var html = '<h4 class="uc-rsvp-q-heading">' + esc(currentQuestions.heading) + '</h4>';
        currentQuestions.items.forEach(function (q) {
            var type = (q.style === 'one') ? 'radio' : 'checkbox';
            html += '<fieldset class="uc-rsvp-q" data-q="' + esc(q.id) + '"' +
                (q.in_person ? ' data-in-person="1"' : '') + (q.required ? ' data-required="1"' : '') + '>' +
                '<legend>' + esc(q.text) + (q.required ? ' *' : '') + '</legend>';
            q.options.forEach(function (o) {
                var id = 'uc-q-' + q.id + '-' + o.id;
                html += '<div class="uc-rsvp-q-option">' +
                    '<label class="uc-rsvp-optin uc-rsvp-q-choice uc-rsvp-q-' + type + '" for="' + id + '">' +
                        '<input type="' + type + '" id="' + id + '" name="uc_q_' + esc(q.id) + '" value="' + esc(o.id) + '" />' +
                        '<span>' + esc(o.text) + '</span>' +
                    '</label>';
                if (o.more) {
                    html += '<label class="uc-rsvp-q-more">' +
                        '<span class="uc-rsvp-q-more-label">' + esc(currentQuestions.more) + '</span>' +
                        '<input type="text" maxlength="200" data-q="' + esc(q.id) + '" data-o="' + esc(o.id) + '" />' +
                    '</label>';
                }
                html += '</div>';
            });
            html += '</fieldset>';
        });
        box.html(html).removeAttr('hidden');
        syncQuestions();
    }
    /* In person only: shown when In person is picked on a hybrid event. */
    function syncQuestions() {
        if (!currentQuestions) { return; }
        var chosen = $('#uc-rsvp-format input[type="radio"]:checked').val() || '';
        $('#uc-rsvp-questions .uc-rsvp-q').each(function () {
            var show = !this.hasAttribute('data-in-person') || !currentQuestions.hybrid || chosen === 'in_person';
            this.hidden = !show;
        });
    }
    /* The answers to every question showing: [answers, more], or a fieldset
       left unanswered that is required. */
    function collectAnswers() {
        var answers = {}, more = {}, missing = null;
        $('#uc-rsvp-questions .uc-rsvp-q').each(function () {
            if (this.hidden) { return; }
            var q = this.getAttribute('data-q');
            var picked = [];
            $(this).find('input[type="checkbox"]:checked, input[type="radio"]:checked').each(function () { picked.push(this.value); });
            if (picked.length) { answers[q] = picked; }
            $(this).find('.uc-rsvp-q-more input').each(function () {
                var v = this.value.trim();
                if (v && picked.indexOf(this.getAttribute('data-o')) !== -1) {
                    more[q] = more[q] || {};
                    more[q][this.getAttribute('data-o')] = v;
                }
            });
            if (!picked.length && this.hasAttribute('data-required') && !missing) { missing = this; }
        });
        return { answers: answers, more: more, missing: missing };
    }

    function renderFormatChoice(btn) {
        var box = $('#uc-rsvp-format');
        var formats = ($(btn).attr('data-uc-formats') || '').split(',').filter(Boolean);
        var full = ($(btn).attr('data-uc-full') || '').split(',').filter(Boolean);

        box.empty();
        if (formats.length < 2) {
            box.attr('hidden', 'hidden');
            return;
        }

        /* THE CALENDAR'S PICK-ONE CONTROL, NOT TWO LOOSE RADIOS (3.98.0).
         *
         * The filter bar's row is the same question in the same shape: one of
         * these, and the chosen one FILLS. Two bare dots with labels beside
         * them read as "tick what applies", which is exactly what this is not,
         * and the format row had no gap between the dot and its word either.
         *
         * THE RADIOS ARE STILL THERE, UNDER THE SEGMENTS. They are what a
         * keyboard arrows through, what a screen reader announces as a radio
         * group, and what the form submits; the segments are their labels
         * wearing the calendar's chosen-item styling. Nothing here is a
         * div pretending to be a control, so none of that had to be rebuilt.
         *
         * FULL IS A DISABLED RADIO AND A WORD, not a missing segment: somebody
         * looking for the option they wanted needs to see that it exists and is
         * full, rather than wonder whether the form forgot it. */
        var labels = { in_person: 'In person', online: 'Online' };
        var html = '<fieldset class="uc-rsvp-format-set">' +
            '<legend data-uc-w="attend">' + W('attend', 'How will you attend? *') + '</legend>' +
            '<div class="uc-segmented">';
        var open = 0;
        for (var i = 0; i < formats.length; i++) {
            var f = formats[i];
            var isFull = (full.indexOf(f) !== -1);
            if (!isFull) { open++; }
            html += '<label class="uc-segment' + (isFull ? ' is-full' : '') + '">' +
                '<input type="radio" name="uc_rsvp_format" value="' + f + '" />' +
                '<span class="uc-segment-label" data-uc-fmt="' + f + '"' + (isFull ? ' data-uc-fmt-full="1"' : '') + '>' +
                    W(f === 'online' ? 'online' : 'in_person', labels[f] || f) + (isFull ? ' ' + W('waitlist_tag', '(waitlist)') : '') + '</span>' +
                '</label>';
        }
        html += '</div>';
        if (0 === open) {
            html += '<p class="uc-rsvp-note" data-uc-w="both_full">' + W('both_full', 'Both options are full. Pick one to join its waitlist.') + '</p>';
        } else if (open === 1) {
            html += '<p class="uc-rsvp-note" data-uc-w="one_full">' + W('one_full', 'One option is full. Picking it puts you on its waitlist.') + '</p>';
        }
        html += '</fieldset>';
        box.html(html).removeAttr('hidden');

        // WITH ONE OPTION LEFT IT IS CHOSEN, NOT LEFT BLANK. There is nothing to
        // decide, and making somebody press the only button there is before the
        // form will take them is a step that answers nothing.
        // Nothing is picked for them: which format, and so whether it is the
        // waitlist, is the person's choice.
    }

    function submitRSVP() {
        var first = $('#uc-rsvp-first-name').val().trim();
        var last  = $('#uc-rsvp-last-name').val().trim();
        var email = $('#uc-rsvp-email').val().trim();
        var phone = $('#uc-rsvp-phone').val().trim();
        var optin = $('#uc-rsvp-optin').is(':checked') ? '1' : '';
        // The teams' boxes ticked (3.124.0); the server keeps only this event's.
        var lists = $('#uc-rsvp-lists input:checked').map(function () { return this.value; }).get().join(',');
        var noEmail = $('#uc-rsvp-noemail').is(':checked') && !$('#uc-rsvp-noemail-wrap').attr('hidden');

        /*
         * Validation. The email field is judged by the shared validator, which
         * marks the field itself and leaves a specific message under it that
         * stays put — rather than the old "Please enter a valid email address"
         * in a box above the button, which named neither the field nor the
         * problem. The first name is still checked here because it is not an
         * email.
         *
         * THE LAST NAME IS CHECKED ONLY WHEN THE EVENT ASKS (3.149.0), as
         * the label says and SFAF_RSVP::submit() does. Otherwise it is
         * optional, and a check added here would quietly make it required.
         */
        /*
         * THE FORMAT IS ASKED FIRST AND CHECKED FIRST, because it is the
         * question the rest of the form depends on. Only a hybrid event draws
         * it, so on every other event this block sees no radios and says
         * nothing. The server validates it again against the event's own list.
         */
        var formatBox = $('#uc-rsvp-format');
        var format = '';
        if (formatBox.length && !formatBox.attr('hidden')) {
            format = formatBox.find('input[type="radio"]:checked').val() || '';
            if (!format) {
                $('#uc-rsvp-error').text(W('pick_format', 'Please choose whether you are attending in person or online.')).show();
                formatBox.find('input[type="radio"]').not('[disabled]').first().focus();
                return;
            }
        }

        // Required questions, before the name, in the order they are asked.
        var qa = collectAnswers();
        if (qa.missing) {
            $('#uc-rsvp-error').text(W('q_required', currentQuestions.required)).show();
            $(qa.missing).find('input').first().focus();
            return;
        }

        if (!first) {
            $('#uc-rsvp-error').text(W('need_first', 'Please fill in your first name.')).show();
            $('#uc-rsvp-first-name').focus();
            return;
        }
        if (currentLastRequired && !last) {
            $('#uc-rsvp-error').text(W('need_last', 'Please fill in your last name. An initial is enough.')).show();
            $('#uc-rsvp-last-name').focus();
            return;
        }
        if (!noEmail && window.sfafEmail && !window.sfafEmail.validate(document.getElementById('uc-rsvp-email'))) {
            $('#uc-rsvp-error').hide();
            $('#uc-rsvp-email').focus();
            return;
        }
        if (!noEmail && !email) {
            $('#uc-rsvp-error').text(W('need_email', 'Please fill in your email.')).show();
            return;
        }

        // TEXT OR WHATSAPP NEEDS A NUMBER (3.131.0): a US one, or one written
        // with + and a country code, as SFAF_Texts::e164() takes it.
        if (textChannel() && !phoneUsable(phone)) {
            $('#uc-rsvp-error').text(W('need_phone', 'Enter a phone number to get updates by text or WhatsApp.')).show();
            $('#uc-rsvp-phone').focus();
            return;
        }

        // THE AGREEMENT (3.110.0): asked once everything else is filled in.
        // Confirm RSVP sets agreedNow and calls this again.
        if (currentAgreement && !agreedNow) {
            openAgreement();
            return;
        }

        var btn = $('#uc-rsvp-submit-btn');
        btn.prop('disabled', true).text(W('submitting', 'Submitting...'));
        $('#uc-rsvp-error').hide();

        $.ajax({
            url: ucData.ajaxUrl,
            method: 'POST',
            data: {
                action:     'uc_submit_rsvp',
                nonce:      ucData.nonce,
                event_id:   currentEventId,
                first_name: first,
                last_name:  last,
                email:      noEmail ? '' : email,
                no_email:   noEmail ? '1' : '',
                phone:      phone,
                optin:      optin,
                lists:      lists,
                // '' on every event that did not ask. submit() validates it
                // against the event's own formats rather than trusting it.
                format:     format,
                // Answers to the event's questions (3.106.2). Checked again
                // on the server, required ones included.
                answers:      JSON.stringify(qa.answers),
                answers_more: JSON.stringify(qa.more),
                // Confirm RSVP was pressed in the agreement dialog (3.110.0).
                agreed:       agreedNow ? '1' : '',
                // Text, WhatsApp or '' for Neither (3.130.0). The server keeps
                // only a channel it offered, with a number.
                text_channel: textChannel(),
                // The toggle (3.113.6): every message to this person speaks it.
                lang:         currentLang
            },
            success: function(response) {
                if (response.success) {
                    /*
                     * THE GREETING IS THE FIRST NAME, and it comes back from
                     * the server rather than being read off the field here.
                     * The server is what stored it and what the confirmation
                     * email greets from, so the screen and the email say the
                     * same word.
                     */
                    // In the language on the toggle now, not the one it opened in.
                    $('#uc-rsvp-success-msg').text(W('registered', 'You are registered!'));
                    $('#uc-rsvp-success-sub').text(W('see_you', 'We look forward to seeing you.'));
                    if (response.waitlisted) {
                        $('#uc-rsvp-success-msg').text(W('on_waitlist', 'You are on the waitlist.'));
                        $('#uc-rsvp-success-sub').text(W('position', 'You are number %s. If a place opens, we will register you and email your confirmation.').replace('%s', response.position));
                        response.gcal = '';
                        response.ics = '';
                    } else if (response.first_name) {
                        $('#uc-rsvp-success-msg').text(W('registered_name', 'You are registered, %s!').replace('%s', response.first_name));
                    }
                    // Text or WhatsApp (3.131.0), with the number as the server kept it.
                    if (response.text_channel && response.text_phone) {
                        $('#uc-rsvp-success-texts').text((response.text_channel === 'whatsapp'
                            ? W('also_whatsapp', "We'll also send WhatsApp messages to %s.")
                            : W('also_sms', "We'll also text you at %s.")).replace('%s', response.text_phone)).show();
                    } else {
                        $('#uc-rsvp-success-texts').hide().text('');
                    }

                    // Add to calendar, drawn only where there is somewhere to
                    // go. An event with no usable start time returns empty
                    // strings and gets no buttons rather than dead ones.
                    var anyCal = false;
                    if (response.gcal) {
                        $('#uc-rsvp-gcal').attr('href', response.gcal).show();
                        anyCal = true;
                    } else {
                        $('#uc-rsvp-gcal').hide();
                    }
                    if (response.ics) {
                        $('#uc-rsvp-ics').attr('href', response.ics).show();
                        anyCal = true;
                    } else {
                        $('#uc-rsvp-ics').hide();
                    }
                    $('#uc-rsvp-addcal').toggle(anyCal);

                    // No address, no confirmation to look for.
                    $('#uc-rsvp-success .uc-rsvp-inbox-note').toggle(!response.no_email);

                    // Show success
                    $('.uc-rsvp-form-view').hide();
                    $('#uc-rsvp-success').show();

                } else {
                    $('#uc-rsvp-error').text(response.message || W('went_wrong', 'Something went wrong.')).show();
                    btn.prop('disabled', false).html(submitLabel());
                }
            },
            error: function() {
                $('#uc-rsvp-error').text(W('network', 'Network error. Please try again.')).show();
                btn.prop('disabled', false).html(submitLabel());
            }
        });
    }

    /**
     * "Follow this series" dialog.
     *
     * IT SAYS WHAT ARRIVES BEFORE IT ASKS FOR ANYTHING. The dialog this
     * replaces was headed "Get Event Reminders", asked for an address and
     * explained nothing, so the one thing a person needed in order to decide —
     * what will be sent, and when — was the one thing it did not say. Every
     * line here is either that or an instruction.
     *
     * NOTHING IS ACTIVE UNTIL THE EMAIL IS ANSWERED, and the success panel says
     * so rather than claiming they are on a list. It also says the same thing
     * whatever the server did: sent, already following, or refused by a rate
     * limit all render this panel, because a different one for any of them
     * would answer "is that address known here".
     */
    function initFollow() {
        var modalHTML = '<dialog class="uc-rsvp-modal-overlay" id="uc-follow-modal">' +
            '<div class="uc-rsvp-modal">' +
                '<div class="uc-follow-form-view">' +
                    /* THE SERIES NAME GOES IN THE HEADING AND NOWHERE ELSE. It
                       used to be a subtitle under a generic "Follow this
                       series", which said the name twice over and led with the
                       half that carries no information. */
                    '<h3 id="uc-follow-heading"></h3>' +
                    '<p class="uc-follow-what">Be the first to know when new dates are added.</p>' +
                    '<div class="uc-rsvp-form">' +
                        '<div><label for="uc-follow-email">Email *</label>' +
                            '<input type="email" id="uc-follow-email" placeholder="your@email.com" /></div>' +
                        '<div class="uc-rsvp-error" id="uc-follow-error" style="display:none;"></div>' +
                        '<button class="uc-rsvp-submit uc-follow-submit" id="uc-follow-submit-btn">Yes, follow this series</button>' +
                        /* WHAT ARRIVES AND HOW TO STOP IT, under the button
                           rather than above the field: it is the reassurance
                           somebody wants at the moment of pressing, not a
                           condition they have to read before typing. */
                        '<p class="uc-follow-terms">One email when dates are added. Stop any time.</p>' +
                        '<button class="uc-rsvp-cancel" id="uc-follow-cancel-btn">Cancel</button>' +
                    '</div>' +
                '</div>' +
                '<div class="uc-rsvp-success" id="uc-follow-success" style="display:none;">' +
                    '<div class="uc-check">&#128276;</div>' +
                    '<p id="uc-follow-success-msg"></p>' +
                    '<button class="uc-rsvp-cancel" id="uc-follow-close-btn" style="margin-top: 16px;">Close</button>' +
                '</div>' +
            '</div>' +
        '</dialog>';

        $('body').append(modalHTML);
        var fmodal = $('#uc-follow-modal');
        fmodal.on('close', function () { fmodal.removeClass('active'); });
        var followSeriesId = null;

        $(document).on('click', '.uc-follow-btn', function(e) {
            e.preventDefault();
            followSeriesId = $(this).data('series-id');
            /* .text(), so a series called "Women & Trans Night" arrives as
               itself and a name is never markup. */
            var seriesName = $(this).data('series-name') || '';
            $('#uc-follow-heading').text(seriesName ? 'Follow ' + seriesName + '?' : 'Follow this series?');
            $('#uc-follow-email').val('');
            $('#uc-follow-error').hide();
            if (window.sfafEmail) { window.sfafEmail.clear(document.getElementById('uc-follow-email')); }
            $('#uc-follow-submit-btn').prop('disabled', false).text('Yes, follow this series');
            $('.uc-follow-form-view').show();
            $('#uc-follow-success').hide();
            openOverlay(fmodal);
        });

        fmodal.on('click', function(e) {
            if (e.target === this) closeOverlay(fmodal);
        });
        $(document).on('click', '#uc-follow-cancel-btn, #uc-follow-close-btn', function() {
            closeOverlay(fmodal);
        });
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') closeOverlay(fmodal);
        });

        function submitFollow() {
            var email = $('#uc-follow-email').val().trim();
            // Same shared validator as the RSVP form, so the two never disagree
            // about what counts as an address or how they say so.
            if (window.sfafEmail && !window.sfafEmail.validate(document.getElementById('uc-follow-email'))) {
                $('#uc-follow-error').hide();
                $('#uc-follow-email').focus();
                return;
            }
            if (!email) {
                $('#uc-follow-error').text('Please enter your email address.').show();
                return;
            }

            var btn = $('#uc-follow-submit-btn');
            btn.prop('disabled', true).text('Submitting...');
            $('#uc-follow-error').hide();

            $.ajax({
                url: ucData.ajaxUrl,
                method: 'POST',
                data: {
                    action:    'uc_follow_series',
                    nonce:     ucData.nonce,
                    series_id: followSeriesId,
                    email:     email
                },
                success: function(response) {
                    if (response.success) {
                        $('.uc-follow-form-view').hide();
                        $('#uc-follow-success-msg').text(response.message || "Almost there! Check your email to confirm and you're all set.");
                        $('#uc-follow-success').show();
                    } else {
                        $('#uc-follow-error').text(response.message || 'Something went wrong.').show();
                        btn.prop('disabled', false).text('Yes, follow this series');
                    }
                },
                error: function() {
                    $('#uc-follow-error').text('Network error. Please try again.').show();
                    btn.prop('disabled', false).text('Yes, follow this series');
                }
            });
        }

        $(document).on('click', '#uc-follow-submit-btn', submitFollow);
        fmodal.on('keydown', 'input', function(e) {
            if (e.key === 'Enter') submitFollow();
        });
    }

    /**
     * "Add to Calendar" dropdown toggle.
     */
    function initAddToCalendar() {
        $(document).on('click', '.uc-addcal-toggle', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var parent = $(this).closest('.uc-addcal');
            $('.uc-addcal').not(parent).removeClass('open');
            parent.toggleClass('open');
        });
        $(document).on('click', '.uc-addcal-menu', function(e) {
            e.stopPropagation();
        });
        $(document).on('click', function() {
            $('.uc-addcal').removeClass('open');
        });
    }

    /* -----------------------------------------------------------------------
     * THE MONTH GRID'S HOVER PREVIEW (3.75.0).
     *
     * A tile in the grid is a thumbnail, a title and a time. Hovering one shows
     * the rest: the picture, the date, the times and where it is, with a button
     * to the event itself.
     *
     * ---------------------------------------------------------------------
     * THE TOP LAYER, AND WHY NOT A NUMBER
     * ---------------------------------------------------------------------
     * 3.70.1 spent a release on this exact question for the registration
     * dialog. A div with `position: fixed` and a large z-index rendered UNDER
     * the theme's header on resources.sfaf.org, and no number we could write
     * would have fixed it: an ancestor had a transform, which makes it the
     * containing block for fixed descendants and traps every z-index inside its
     * own stacking context. The fix was to stop competing and use the browser's
     * top layer, which no stacking context can reach into.
     *
     * SO THIS USES THE TOP LAYER TOO, THROUGH THE POPOVER API rather than
     * showModal(). They are the two doors into the same layer and only one of
     * them is right here:
     *
     *   showModal()    top layer, but MODAL. Focus moves into it, the rest of
     *                  the page goes inert, and Escape closes it. Correct for
     *                  a registration form. Absurd for something that appears
     *                  because a mouse passed over a tile.
     *   showPopover()  top layer, NOT modal. The page stays live, focus stays
     *                  where it was, nothing goes inert.
     *
     * `popover="manual"` rather than "auto", because auto popovers light-dismiss
     * and close each other, and this one is opened and closed by pointer
     * intent rather than by clicks.
     *
     * NO FALLBACK, DELIBERATELY. A browser without showPopover() gets no
     * preview at all and keeps a tile that is still a link to the event. The
     * alternative is a z-index we already know can lose, on the one theme that
     * matters, in a way nobody would notice until somebody complained that the
     * preview was behind the header. An enhancement that is absent is honest;
     * one that renders underneath the page is not.
     *
     * ---------------------------------------------------------------------
     * DESKTOP ONLY, AND THAT IS A DECISION
     * ---------------------------------------------------------------------
     * There is no hover on a touch screen. A "hover" preview there fires on
     * tap, which means the first tap shows a panel and the second opens the
     * event, and a control that needs two taps where it used to need one is
     * worse than no control. So the whole thing is behind
     * `(hover: hover) and (pointer: fine)`, which asks the device what it can
     * do rather than guessing from the width, and a phone keeps exactly the
     * behaviour it has: tap a tile, open the event.
     *
     * ---------------------------------------------------------------------
     * THE DELAY
     * ---------------------------------------------------------------------
     * Moving a mouse diagonally across a month crosses a dozen tiles. Without a
     * delay that is a dozen previews, each fetching an image. OPEN_DELAY is the
     * pause before one appears, and CLOSE_DELAY is a shorter one before it goes,
     * so moving the pointer from the tile onto the panel itself does not close
     * the thing being reached for.
     * -------------------------------------------------------------------- */
    /* SFAF-PREVIEW-START
     *
     * EVERYTHING BETWEEN THESE TWO MARKERS EXISTS TWICE, BYTE FOR BYTE, IN
     * calendar.js AND embed.js, AND `.claude/hover-preview-test.php` FAILS IF
     * THE TWO COPIES DIVERGE BY A SINGLE CHARACTER.
     *
     * WHY IT HAS TO BE IN BOTH. 3.75.0 shipped this in calendar.js only, and
     * calendar.js is the shortcode's script. **The calendar has no front end on
     * resources.sfaf.org: it exists only as an embed on sfaf.org**, which runs
     * embed.js, a deliberately jQuery-free reimplementation of the handful of
     * interactions an embed needs. So the preview was correct, tested, and
     * never once executed anywhere anybody could see it. The month grid markup
     * was right the whole time, because both routes call the same
     * render_month_grid(); only the behaviour was missing.
     *
     * WHY A DUPLICATED BLOCK RATHER THAN A THIRD FILE. A shared file means a
     * second network request from a third-party page, injected by a script
     * that is already deriving one URL from its own src, with an ordering
     * question attached. This project has solved the same problem once before,
     * for the recurrence engine, which exists in PHP and in JavaScript and is
     * kept honest by a cross-check that slices the JS between markers. This is
     * that arrangement: one logical copy, enforced by the build rather than by
     * anybody remembering.
     *
     * SO IT USES NO jQUERY AND NOTHING FROM EITHER FILE'S SCOPE. Plain
     * addEventListener, plain closest(), and two constants of its own. If you
     * edit it here, the build will tell you to paste it there.
     */
    var PREVIEW_OPEN_DELAY  = 260;
    var PREVIEW_CLOSE_DELAY = 140;

    function initMonthPreview(mount) {
        /* The device, asked rather than guessed. matchMedia is old enough to
           assume; if it is missing, so is any device this would suit. */
        if (!window.matchMedia || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            return;
        }

        var probe = document.createElement('div');
        if (typeof probe.showPopover !== 'function') {
            return; // See "NO FALLBACK, DELIBERATELY" above.
        }

        /* ONE PANEL FOR THE WHOLE PAGE, built once and refilled. A panel per
           tile would be sixty panels and sixty images on a busy month. */
        var panel = document.createElement('div');
        panel.className = 'uc-mp';
        panel.setAttribute('popover', 'manual');
        /* It describes the tile the pointer is on and is never focused, so it
           is decoration to a screen reader: the tile's own link already carries
           the title, the time and the date. */
        panel.setAttribute('aria-hidden', 'true');
        /*
         * TWO TARGETS: THE PICTURE AND THE BUTTON (3.78.0).
         *
         * THE ADDRESS WAS NEVER MISSING. The tile this previews IS an <a> with
         * the event's href on it, so the URL has always been on the element
         * fill() is handed. 3.76.0's fault was that nothing read it and the
         * panel was built entirely out of spans: a pill that looked like a
         * button, was not one, and had no destination behind it.
         *
         * 3.77.0 THEN MADE THE WHOLE PANEL ONE LINK, WHICH WAS THE WRONG
         * ANSWER AND IS WHY THIS NOTE IS LONGER THAN THE CODE. Wrapping
         * everything in an <a> meant the panel inherited link styling, and on
         * this theme that tinted the entire box teal: the date, the time and
         * the place all read as links because they were inside one. A preview
         * whose every line looks clickable says less than one with two things
         * that are.
         *
         * SO IT IS TWO, AND ONLY THOSE TWO. The picture is what somebody aims
         * at without thinking and the pill is what somebody aims at having
         * read it. The TITLE is not one, because a title that is a link in a
         * panel where the date beside it is not is the same confusion in
         * miniature, and the tile underneath is already a link on the title.
         *
         * WHAT SURVIVES FROM THE ONE-LINK VERSION IS ITS REASONING, AND ALL OF
         * IT STILL HOLDS:
         *
         *   BOTH DESTINATIONS COME OFF THE TILE, copied rather than
         *   re-derived, so two links cannot disagree with each other or with
         *   the tile about where they go or how they open.
         *
         *   NEITHER IS A TAB STOP. The panel is aria-hidden, and a focusable
         *   element inside an aria-hidden container is the worst of both:
         *   invisible to a screen reader and still a stop. A keyboard user tabs
         *   to the TILE, which opens this and carries the same destination, so
         *   a stop in here would be a second per event and sixty extra on a
         *   busy month. tabindex="-1" on both.
         */
        panel.innerHTML =
            '<a class="uc-mp-shot" tabindex="-1" href="#">' +
                '<span class="uc-mp-media"><img alt="" decoding="async" /></span>' +
            '</a>' +
            '<span class="uc-mp-body">' +
                '<span class="uc-mp-off"></span>' +
                '<span class="uc-mp-title"></span>' +
                '<span class="uc-mp-date"></span>' +
                '<span class="uc-mp-time"></span>' +
                '<span class="uc-mp-place"></span>' +
                '<a class="uc-mp-go" tabindex="-1" href="#">View Event Details</a>' +
            '</span>';
        /* Where the panel lives. embed.js hands it a shadow root of its own
           (3.111.0), so the host page's stylesheet cannot repaint it; on the
           calendar site it is the page's own body. */
        (mount || document.body).appendChild(panel);

        /* The two targets, kept in one list so nothing can fill one and forget
           the other. */
        var links  = [ panel.querySelector('.uc-mp-shot'), panel.querySelector('.uc-mp-go') ];
        var img    = panel.querySelector('.uc-mp-media img');
        var media  = panel.querySelector('.uc-mp-shot');
        var off    = panel.querySelector('.uc-mp-off');
        var openT  = null;
        var closeT = null;
        var current = null;

        function fill(a) {
            /*
             * THE DESTINATION AND HOW IT OPENS BOTH COME OFF THE TILE, never
             * from anything this file decides. The tile carries target and rel
             * from sfaf_new_tab_attrs(), and a panel that opened in the same
             * tab while the tile opened a new one would be two answers to one
             * question. Copied rather than re-derived for that reason, and
             * BOTH TARGETS GET THE SAME THREE in one loop, so the picture and
             * the pill cannot go to different places or open differently.
             */
            links.forEach(function (link) {
                if (!link) { return; }
                link.setAttribute('href', a.getAttribute('href') || '#');
                copyAttr(a, link, 'target');
                copyAttr(a, link, 'rel');
            });

            var src = a.getAttribute('data-uc-pv-img') || '';
            if (src) {
                img.src = src;
                media.hidden = false;
            } else {
                /* No src at all rather than an empty one: setting src="" makes
                   a browser re-request the current document. */
                img.removeAttribute('src');
                media.hidden = true;
            }
            var cancelled = a.getAttribute('data-uc-pv-off') || '';
            off.textContent = cancelled;
            off.hidden = !cancelled;

            panel.querySelector('.uc-mp-title').textContent = a.getAttribute('data-uc-pv-title') || '';
            fillLine(panel.querySelector('.uc-mp-date'), a.getAttribute('data-uc-pv-date'));
            fillLine(panel.querySelector('.uc-mp-time'), a.getAttribute('data-uc-pv-time'));
            fillLine(panel.querySelector('.uc-mp-place'), a.getAttribute('data-uc-pv-place'));
        }

        /* An empty line is removed rather than left as an empty row, or an
           online event with no place would render a gap where an address goes. */
        function fillLine(el, text) {
            el.textContent = text || '';
            el.hidden = !text;
        }

        /* Copy an attribute, or take it off when the source has none. The
           second half matters: without it a tile that opens in a new tab would
           leave target="_blank" behind on the panel for the next tile that does
           not. */
        function copyAttr(from, to, name) {
            var value = from.getAttribute(name);
            if (null === value) {
                to.removeAttribute(name);
            } else {
                to.setAttribute(name, value);
            }
        }

        /*
         * WHERE IT GOES. Below the tile by default; above when there is not
         * room below; and pinned inside the viewport horizontally either way.
         *
         * THE BOTTOM ROW IS THE CASE THIS EXISTS FOR. A tile on the last week
         * of the month has the fold a few pixels under it, and a panel that
         * only ever opened downward would be off screen exactly where the
         * month is busiest.
         *
         * MEASURED AFTER THE PANEL IS SHOWN, NOT BEFORE. A popover has no size
         * until it is in the top layer, so it is shown first, measured, then
         * placed. It carries a class that keeps it invisible for that one
         * frame, or the first paint would be a flash in the corner.
         */
        function place(a) {
            var tile = a.getBoundingClientRect();
            var box  = panel.getBoundingClientRect();
            var gap  = 10;
            var edge = 8;

            var below = window.innerHeight - tile.bottom;
            var above = tile.top;
            var top;
            if (below >= box.height + gap + edge) {
                top = tile.bottom + gap;
                panel.classList.remove('is-above');
            } else if (above >= box.height + gap + edge) {
                top = tile.top - box.height - gap;
                panel.classList.add('is-above');
            } else {
                /* Neither side fits, which is a short window rather than a
                   bottom row. Sit it against the top edge and let it be beside
                   the tile rather than off screen. */
                top = Math.max(edge, Math.min(tile.top, window.innerHeight - box.height - edge));
                panel.classList.add('is-above');
            }

            var left = tile.left + (tile.width / 2) - (box.width / 2);
            left = Math.max(edge, Math.min(left, window.innerWidth - box.width - edge));

            panel.style.top  = Math.round(top) + 'px';
            panel.style.left = Math.round(left) + 'px';
        }

        function show(a) {
            current = a;
            fill(a);
            panel.classList.add('is-measuring');
            try {
                if (!panel.matches(':popover-open')) { panel.showPopover(); }
            } catch (e) {
                return; // Already open, or refused. Either way, nothing to do.
            }
            place(a);
            panel.classList.remove('is-measuring');
            panel.classList.add('is-open');
        }

        function hide() {
            current = null;
            panel.classList.remove('is-open');
            try {
                if (panel.matches(':popover-open')) { panel.hidePopover(); }
            } catch (e) { /* already closed */ }
        }

        function clearTimers() {
            if (openT) { window.clearTimeout(openT); openT = null; }
            if (closeT) { window.clearTimeout(closeT); closeT = null; }
        }

        function wantOpen(a) {
            clearTimers();
            if (current === a) { return; }
            openT = window.setTimeout(function () { show(a); }, PREVIEW_OPEN_DELAY);
        }

        function wantClose() {
            clearTimers();
            closeT = window.setTimeout(hide, PREVIEW_CLOSE_DELAY);
        }

        /* DELEGATED, so a month fetched by the view toggle or the arrows gets
           the behaviour without anything being rebound. mouseover rather than
           mouseenter because mouseenter does not bubble, and focusin/focusout
           rather than focus/blur for exactly the same reason.

           PLAIN addEventListener AND NO jQUERY, WHICH IS WHAT LETS THIS BLOCK
           EXIST IN BOTH SCRIPTS. embed.js has no jQuery on purpose, and the
           host page is somebody else's. See the marker note at the top. */
        function tileFrom(e) {
            /* The element really under the pointer. A block in a shadow root
               (embed.js, 3.111.0) reaches a listener on the document as its
               host, so e.target alone would never be a tile. */
            var t = (typeof e.composedPath === 'function' && e.composedPath()[0]) || e.target;
            if (!t || typeof t.closest !== 'function') { return null; }
            return t.closest('.uc-day-event a[data-uc-preview]');
        }
        document.addEventListener('mouseover', function (e) {
            var tile = tileFrom(e);
            if (tile) { wantOpen(tile); }
        });
        document.addEventListener('mouseout', function (e) {
            if (tileFrom(e)) { wantClose(); }
        });
        /* The keyboard gets it too. Tabbing through a month is how somebody not
           using a mouse reads it, and there is no reason for them to have less.
           Focus is immediate: they asked for this tile. */
        document.addEventListener('focusin', function (e) {
            var tile = tileFrom(e);
            if (tile) { clearTimers(); show(tile); }
        });
        document.addEventListener('focusout', function (e) {
            if (tileFrom(e)) { wantClose(); }
        });

        /* Moving onto the panel keeps it; leaving it closes it. Without this,
           the panel closes as the pointer crosses the gap toward it. */
        panel.addEventListener('mouseover', clearTimers);
        panel.addEventListener('mouseout', wantClose);

        /* A scroll moves the tile out from under the panel, and a resize moves
           everything. Close rather than chase: the pointer is already somewhere
           else by the time either finishes. */
        window.addEventListener('scroll', function () { clearTimers(); hide(); }, true);
        window.addEventListener('resize', function () { clearTimers(); hide(); });
    }
    /* SFAF-PREVIEW-END */

/* SFAF-ANNOUNCE-START
     *
     * THE ANNOUNCEMENT CARD (3.142.0). EVERYTHING BETWEEN THESE MARKERS EXISTS
     * TWICE, BYTE FOR BYTE, IN calendar.js AND embed.js, for the reason the
     * hover preview above does, and `.claude/release-31420-test.php` fails if
     * the two copies differ by a character. No jQuery and nothing from either
     * file's scope.
     *
     * ONE CARD FOR THE PAGE, filled from the bar's data attributes: picture,
     * description and link, each only when the bar carries it. Hovering opens
     * it on a device that hovers. A click or a tap opens it anywhere and keeps
     * it open until a second click, Escape, or a click somewhere else. From the
     * keyboard, Enter opens it and moves focus to its link, or to the card when
     * there is no link; Escape or Tab closes it and puts focus back on the bar.
     */
    var ANN_OPEN_DELAY  = 200;
    var ANN_CLOSE_DELAY = 160;

    function initAnnouncements(mount) {
        var card = document.createElement('div');
        if (typeof card.closest !== 'function' || !card.classList) {
            return;
        }
        var canHover = !!(window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches);
        var layer = (typeof card.showPopover === 'function');

        card.className = 'uc-ann-card';
        card.setAttribute('role', 'dialog');
        card.setAttribute('tabindex', '-1');
        if (layer) { card.setAttribute('popover', 'manual'); }
        card.innerHTML =
            '<span class="uc-ann-card-media"><img alt="" decoding="async" /></span>' +
            '<span class="uc-ann-card-body">' +
                '<span class="uc-ann-card-title"></span>' +
                '<span class="uc-ann-card-when"></span>' +
                '<span class="uc-ann-card-desc"></span>' +
                '<a class="uc-ann-card-link" href="#" target="_blank" rel="noopener">Learn more' +
                    '<span class="uc-sr-only"> (opens in a new tab)</span></a>' +
            '</span>';
        (mount || document.body).appendChild(card);

        var media  = card.querySelector('.uc-ann-card-media');
        var img    = media.querySelector('img');
        var link   = card.querySelector('.uc-ann-card-link');
        var current = null;
        var pinned  = false;
        var openT   = null;
        var closeT  = null;

        function line(sel, text) {
            var el = card.querySelector(sel);
            el.textContent = text || '';
            el.hidden = !text;
        }

        function fill(bar) {
            var src = bar.getAttribute('data-uc-ann-img') || '';
            if (src) {
                img.src = src;
                media.hidden = false;
            } else {
                img.removeAttribute('src');
                media.hidden = true;
            }
            line('.uc-ann-card-title', bar.getAttribute('data-uc-ann-title'));
            line('.uc-ann-card-when', bar.getAttribute('data-uc-ann-when'));
            line('.uc-ann-card-desc', bar.getAttribute('data-uc-ann-desc'));
            var href = bar.getAttribute('data-uc-ann-link') || '';
            link.setAttribute('href', href || '#');
            link.hidden = !href;
            card.setAttribute('aria-label', bar.getAttribute('data-uc-ann-title') || 'Announcement');
        }

        /* Below the bar, or above it when there is no room below, and inside
           the viewport sideways either way. */
        function place(bar) {
            var r    = bar.getBoundingClientRect();
            var box  = card.getBoundingClientRect();
            var gap  = 6;
            var edge = 8;
            var top;
            if (window.innerHeight - r.bottom >= box.height + gap + edge) {
                top = r.bottom + gap;
            } else if (r.top >= box.height + gap + edge) {
                top = r.top - box.height - gap;
            } else {
                top = Math.max(edge, window.innerHeight - box.height - edge);
            }
            var left = Math.max(edge, Math.min(r.left, window.innerWidth - box.width - edge));
            card.style.top  = Math.round(top) + 'px';
            card.style.left = Math.round(left) + 'px';
        }

        function show(bar, pin) {
            if (current && current !== bar) {
                current.setAttribute('aria-expanded', 'false');
            }
            current = bar;
            pinned = !!pin;
            fill(bar);
            card.classList.add('is-open');
            card.classList.add('is-measuring');
            if (layer) {
                try {
                    if (!card.matches(':popover-open')) { card.showPopover(); }
                } catch (e) { /* already open */ }
            }
            place(bar);
            card.classList.remove('is-measuring');
            bar.setAttribute('aria-expanded', 'true');
        }

        function hide(refocus) {
            var bar = current;
            current = null;
            pinned = false;
            card.classList.remove('is-open');
            if (layer) {
                try {
                    if (card.matches(':popover-open')) { card.hidePopover(); }
                } catch (e) { /* already closed */ }
            }
            if (bar) {
                bar.setAttribute('aria-expanded', 'false');
                if (refocus) { bar.focus(); }
            }
        }

        function clearTimers() {
            if (openT) { window.clearTimeout(openT); openT = null; }
            if (closeT) { window.clearTimeout(closeT); closeT = null; }
        }

        function later() {
            clearTimers();
            if (!pinned) {
                closeT = window.setTimeout(function () { hide(false); }, ANN_CLOSE_DELAY);
            }
        }

        /* The element really under the pointer: a block in a shadow root
           (embed.js) reaches a document listener as its host. */
        function barFrom(e) {
            var t = (typeof e.composedPath === 'function' && e.composedPath()[0]) || e.target;
            if (!t || typeof t.closest !== 'function') { return null; }
            return t.closest('button[data-uc-ann]');
        }

        function inCard(e) {
            var path = (typeof e.composedPath === 'function') ? e.composedPath() : [];
            for (var i = 0; i < path.length; i++) {
                if (path[i] === card) { return true; }
            }
            return card.contains(e.target);
        }

        document.addEventListener('click', function (e) {
            var bar = barFrom(e);
            if (bar) {
                clearTimers();
                if (current === bar && pinned) {
                    hide(false);
                    return;
                }
                show(bar, true);
                /* detail 0 is a click from the keyboard. */
                if (0 === e.detail) {
                    (link.hidden ? card : link).focus();
                }
                return;
            }
            if (current && !inCard(e)) {
                hide(false);
            }
        });

        if (canHover) {
            document.addEventListener('mouseover', function (e) {
                var bar = barFrom(e);
                if (!bar) { return; }
                clearTimers();
                if (current === bar || pinned) { return; }
                openT = window.setTimeout(function () { show(bar, false); }, ANN_OPEN_DELAY);
            });
            document.addEventListener('mouseout', function (e) {
                if (barFrom(e)) { later(); }
            });
            card.addEventListener('mouseover', clearTimers);
            card.addEventListener('mouseout', later);
        }

        card.addEventListener('keydown', function (e) {
            if ('Escape' === e.key || 'Tab' === e.key) {
                e.preventDefault();
                e.stopPropagation();
                hide(true);
            }
        });
        document.addEventListener('keydown', function (e) {
            if ('Escape' === e.key && current) {
                hide(true);
            }
        });

        /* A scroll moves the bar: a card somebody opened follows it, a hover
           card closes. A resize closes either. */
        window.addEventListener('scroll', function () {
            if (!current) { return; }
            if (pinned) { place(current); } else { clearTimers(); hide(false); }
        }, true);
        window.addEventListener('resize', function () {
            clearTimers();
            hide(false);
        });
    }
    /* SFAF-ANNOUNCE-END */

})(jQuery);
