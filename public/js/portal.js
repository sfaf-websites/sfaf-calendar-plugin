/**
 * SFAF Calendar — /caladmin portal (standalone, vanilla JS).
 *
 * THIS FILE IS FOUR TOP-LEVEL IIFEs, NOT ONE, and anything shared between them
 * has to live out here. That is not a style note: 3.72.0 added
 * ucDismissOnBackdrop() inside the first one and called it from the third and
 * the fourth, which are its SIBLINGS and cannot see into it. Both calls threw
 * ReferenceError, and because each throws after preventDefault() and after the
 * panel has been moved into a not-yet-shown <dialog>, the visible result was a
 * control that did nothing at all: "Get a form link" on the dashboard, and
 * Approve and Reject on the pending queue.
 *
 * NEITHER BUILD GATE COULD SEE IT. `node --check` proves the file parses and a
 * ReferenceError is a runtime fact. `.claude/js-scope-test.js` is the check that
 * closes it: it reads every top-level scope, and every call to a name this file
 * itself declares must be made from a scope that can see the declaration.
 */

/* CLICKING THE DIM CLOSES IT, AND THAT IS THE ONE THING <dialog> DOES NOT GIVE
 * US (3.72.0).
 *
 * Every overlay in this file is already a real <dialog> opened with
 * showModal(), so Escape, the focus trap and the inert page all come from the
 * browser. Light dismiss does not: a modal <dialog> ignores a click on its own
 * ::backdrop, which is why the cancel confirmation read as a box with no way
 * out even though Escape has always closed it.
 *
 * THE TEST IS `e.target === dialog`, and it works because the backdrop is the
 * dialog's own pseudo-element: a click that lands on the dim reports the dialog
 * itself as the target, while a click on anything inside reports that child.
 * Every dialog here has `padding: 0` and one child filling it, so there is no
 * strip of dialog to mis-hit. This is the same test the public RSVP and follow
 * dialogs have used since 3.70.1, moved here rather than written a second time.
 *
 * close() WITH NO ARGUMENT leaves returnValue as it was, which is empty on a
 * dialog nobody has answered, so every caller reads a dismissal exactly as it
 * reads Escape. Nothing is sent and nothing is submitted.
 *
 * IT LIVES AT FILE SCOPE BECAUSE FOUR IIFEs CALL IT. See the header above for
 * what happened when it did not.
 */
function ucDismissOnBackdrop(dialog) {
    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) { dialog.close(); }
    });
}

(function () {
    'use strict';

    /**
     * Run one initialiser without letting it take the others down.
     *
     * WHY THIS EXISTS. These ran as a bare list, so a single exception in any
     * one of them silently killed every one below it: no error visible on the
     * page, no clue which screen was affected, and the features nearest the
     * bottom of the list the most likely to be missing. That is a whole class
     * of bug that reports as "X is not working" and points nowhere.
     *
     * A failure is now contained to its own feature and named in the console.
     * Never swallowed silently: a caught exception nobody can see is the same
     * bug wearing a different hat.
     */
    function run(name, fn) {
        try {
            fn();
        } catch (err) {
            if (window.console && window.console.error) {
                window.console.error('SFAF caladmin: ' + name + ' failed and was skipped.', err);
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        run('sidebar', initSidebar);
        run('repeaters', initRepeaters);
        run('faqSetPicker', initFaqSetPicker);
        run('faqNone', initFaqNone);
        // After repeaters, whose add button has to append its row first.
        run('faqFold', initFaqFold);
        run('seriesPrefill', initSeriesPrefill);
        run('donateChoice', initDonateChoice);
        run('eventLanguage', initEventLanguage);
        run('emailTemplates', initEmailTemplates);
        run('questions', initQuestions);
        run('rsvpDetails', initRsvpDetails);
        run('recipients', initRecipients);
        run('replyTo', initReplyTo);
        // ORDER MATTERS between these three. Both the scope confirmation and
        // the completeness confirmation bind a click listener to the same save
        // buttons, and listeners on one element fire in the order they were
        // registered. The scope one has to go first: a manager who decides not
        // to update twelve events should never then be asked about a missing
        // image on an event they have just decided not to save.
        run('helpToggles', initHelpToggles);
        run('alsoSeries', initAlsoSeries);
        run('categoryChips', initCategoryChips);
        run('recurrence', initRecurrence);
        // After recurrence, which publishes the dates this names.
        run('closedDays', initClosedDays);
        run('locationPicker', initLocationPicker);
        run('registration', initRegistration);
        run('liveSearch', initLiveSearch);
        run('editScope', initEditScope);
        run('confirmButtons', initConfirmButtons);
        // AFTER confirmButtons and BEFORE completeness, for the same reason the
        // three above are ordered: these all bind to the same save buttons and
        // fire in registration order. Whether to email people who have already
        // signed up outranks a reminder that the image is missing.
        run('notifyConsent', initNotifyConsent);
        // After repeaters, so the rows that exist on load are in the document
        // before their editors are started.
        run('richText', initRichText);
        run('completeness', initCompleteness);
        // After richText, so an editor started there is one this can mark.
        run('requiredMarks', initRequiredMarks);
        run('asyncActions', initAsyncActions);
        run('disclosures', initDisclosures);
        run('filterLists', initFilterLists);
        // After filterLists, which is what actually narrows this one's list.
        // This adds only what a <details> and a radio cannot do on their own.
        run('imageChoice', initImageChoice);
        run('imageBlock', initImageBlock);
        // After imageChoice, which is what makes the picker live and is where
        // the trigger renderer this one reuses is bound.
        run('requestSeriesImage', initRequestSeriesImage);
        // After requestSeriesImage, which sets the default row's picture and
        // name from the chosen series. This narrows the list under it, and it
        // may reset the choice back to that row, so the row has to be right
        // before this runs.
        run('seriesImageFilter', initSeriesImageFilter);
        run('fixedSeriesImageFilter', initFixedSeriesImageFilter);
        // After the series filter, so the first refilter sees both markers.
        run('imageActiveOnly', initImageActiveOnly);
        run('autoSubmit', initAutoSubmit);
        // Last of the three: it reads whatever the other two settled on.
        run('formBanner', initFormBanner);
        run('uploadPreview', initUploadPreview);
        run('mediaUploadPreview', initMediaUploadPreview);
        run('faqSetPeek', initFaqSetPeek);
        run('requestPrefill', initRequestPrefill);
        run('calendarTick', initCalendarTick);
        run('tickPickers', initTickPickers);
        run('descImages', initDescImages);
        run('videoPreview', initVideoPreview);
        run('editorTour', initEditorTour);
        run('copyButtons', initCopyButtons);
        run('schedule', initSchedule);
        run('agreement', initAgreementSection);
        run('access', initAccessSection);
        run('reg-where', initRegisterWhere);
        run('follow-check', initFollowCheck);
        run('mailchimp-card', initMailchimpCard);
        run('rsvp-updates', initRsvpUpdates);
        run('users-table', initUsersTable);
        run('table-cards', initTableCards);
        run('registrantMail', initRegistrantMail);
        run('recipientList', initRecipientList);
        run('textCount', initTextCount);
        run('peopleFold', initPeopleFold);
        run('attachment', initAttachment);
        run('checkin', initCheckin);
        run('analytics', initAnalytics);
        run('rsvpFilter', initRsvpFilter);
        // Last, so the searches it puts back reach filters already bound (3.151.0).
        run('keptSearches', initKeptSearches);
    });

    /* ---------------------------------------------------------------------
     * KEEP MY PLACE, FOR A SEARCH THAT LIVES IN THE PAGE (3.151.0).
     *
     * The server keeps every list's place from its address. A box marked
     * data-uc-keep-search narrows the list in the browser and never reaches
     * the address, so on any form post from the page its text is kept for
     * this tab, and put back, once, when the same screen opens again: the
     * redirect after an action. Nothing is kept past that one return.
     * ------------------------------------------------------------------ */
    function initKeptSearches() {
        var boxes = Array.prototype.slice.call(document.querySelectorAll('input[data-uc-keep-search]'));
        if (!boxes.length || !window.sessionStorage) { return; }
        var key = 'ucKeptSearch:' + window.location.pathname;
        var saved = null;
        try {
            saved = JSON.parse(window.sessionStorage.getItem(key) || 'null');
            window.sessionStorage.removeItem(key);
        } catch (err) { saved = null; }
        if (saved && typeof saved === 'object') {
            boxes.forEach(function (box, i) {
                var v = saved[box.id || ('box' + i)];
                if (typeof v === 'string' && v !== '' && box.value === '') {
                    box.value = v;
                    box.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
        }
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || String(form.getAttribute('method') || '').toLowerCase() !== 'post') { return; }
            var keep = {};
            boxes.forEach(function (box, i) { keep[box.id || ('box' + i)] = box.value; });
            try { window.sessionStorage.setItem(key, JSON.stringify(keep)); } catch (err) { /* private mode: nothing kept */ }
        }, true);
    }

    /* ---------------------------------------------------------------------
     * EMAIL REGISTRANTS (3.110.0). The Email Templates editor with its chips;
     * "Include the waitlist" changes the number Send asks about; Preview asks
     * the server for the real message for the first person it would reach and
     * shows it as it will arrive. Send is the form's own submit, through the
     * one confirm every confirm in caladmin goes through.
     * ------------------------------------------------------------------ */
    /* ---------------------------------------------------------------------
     * THE PDF ATTACHMENT (3.111.0). A chosen file is named under the button,
     * and one that is not a PDF or is over 5MB is refused here with the rule's
     * sentence and cleared, so Save does not carry it. The server asks the
     * same rule of the bytes; this only saves somebody a round trip.
     * ------------------------------------------------------------------ */
    function initAttachment() {
        document.querySelectorAll('[data-uc-attachment-field]').forEach(function (box) {
            var input = box.querySelector('[data-uc-attachment-file]');
            var chosen = box.querySelector('[data-uc-attachment-chosen]');
            var err = box.querySelector('[data-uc-attachment-error]');
            if (!input) { return; }
            input.addEventListener('change', function () {
                var f = input.files && input.files[0];
                if (err) { err.hidden = true; err.textContent = ''; }
                if (chosen) { chosen.hidden = true; chosen.textContent = ''; }
                if (!f) { return; }
                var max = parseInt(input.getAttribute('data-uc-max-bytes'), 10) || 0;
                var pdf = /\.pdf$/i.test(f.name) && (!f.type || f.type === 'application/pdf');
                if (!pdf || (max && f.size > max)) {
                    input.value = '';
                    if (err) { err.textContent = input.getAttribute('data-uc-rule-message') || ''; err.hidden = false; }
                    return;
                }
                if (chosen) { chosen.textContent = 'Chosen: ' + f.name + '. Save to attach it.'; chosen.hidden = false; }
            });
        });
    }
    function initRegistrantMail() {
        document.querySelectorAll('[data-uc-rm-form]').forEach(function (form) {
            var labels = {};
            try { labels = JSON.parse(form.getAttribute('data-uc-rm-tokens') || '{}') || {}; } catch (e) { labels = {}; }
            var chips = chipEditors(form, form, labels);
            /*
             * THE MESSAGE IS THE DESCRIPTION'S EDITOR (3.111.0), TinyMCE from
             * SFAF_Rich_Text, or its textarea when TinyMCE did not start. A token
             * chip goes into whichever of the subject and the message was used
             * last: the subject's chip editor, or {token} at the message's
             * cursor. Captured first, so the subject's own handler only runs
             * when the subject was the last one used.
             */
            var bodyArea = form.querySelector('textarea[name="rm_body"]');
            var lastWasSubject = false;
            function bodyEditor() {
                var ed = window.tinymce && bodyArea && window.tinymce.get(bodyArea.id);
                return (ed && !ed.isHidden()) ? ed : null;
            }
            function saveBody() {
                var ed = bodyEditor();
                if (ed) { ed.save(); }
            }
            var subjectEd = chips.editors.subject;
            if (subjectEd) { subjectEd.addEventListener('focus', function () { lastWasSubject = true; }); }
            if (bodyArea) { bodyArea.addEventListener('focus', function () { lastWasSubject = false; }); }
            function hookTiny() {
                var ed = bodyEditor();
                if (ed) { ed.on('focus', function () { lastWasSubject = false; }); return true; }
                return false;
            }
            if (!hookTiny() && window.tinymce && window.tinymce.on) {
                window.tinymce.on('AddEditor', function () { setTimeout(hookTiny, 0); });
            }
            Array.prototype.forEach.call(form.querySelectorAll('[data-uc-tpl-token]'), function (btn) {
                btn.addEventListener('click', function (e) {
                    if (lastWasSubject) { return; }
                    e.stopImmediatePropagation();
                    var token = '{' + btn.getAttribute('data-uc-tpl-token') + '}';
                    var ed = bodyEditor();
                    if (ed) {
                        ed.focus();
                        ed.insertContent(token);
                        ed.save();
                        return;
                    }
                    if (!bodyArea) { return; }
                    var at = typeof bodyArea.selectionStart === 'number' ? bodyArea.selectionStart : bodyArea.value.length;
                    var end = typeof bodyArea.selectionEnd === 'number' ? bodyArea.selectionEnd : at;
                    bodyArea.value = bodyArea.value.slice(0, at) + token + bodyArea.value.slice(end);
                    bodyArea.focus();
                    bodyArea.selectionStart = bodyArea.selectionEnd = at + token.length;
                }, true);
            });
            form.addEventListener('submit', function () { chips.syncAll(); saveBody(); });

            // How many messages a send makes is the recipient list's to say
            // now (3.131.0): initRecipientList() sets Send's question.
            var tick = form.querySelector('[data-uc-rm-waitlist]');
            var team = form.querySelector('[data-uc-rm-team]');


            var btn = form.querySelector('[data-uc-rm-preview]');
            var box = form.querySelector('[data-uc-rm-preview-box]');
            var err = form.querySelector('[data-uc-rm-error]');
            if (!btn || !box || !window.fetch) { return; }
            btn.addEventListener('click', function () {
                chips.syncAll();
                saveBody();
                var body = new URLSearchParams();
                body.append('uc_action', 'registrant_mail_preview');
                body.append('uc_ajax', '1');
                body.append('uc_nonce', form.getAttribute('data-uc-rm-preview-nonce') || '');
                ['event_id', 'rm_subject', 'rm_body'].forEach(function (n) {
                    var f = form.querySelector('[name="' + n + '"]');
                    body.append(n, f ? f.value : '');
                });
                body.append('rm_waitlist', tick && tick.checked ? '1' : '');
                body.append('rm_team', team && team.checked ? '1' : '');
                // The people ticked (3.131.0): the preview is the first of them.
                body.append('rm_picked', '1');
                Array.prototype.forEach.call(form.querySelectorAll('input[name="rm_ids[]"]:checked'), function (b) { body.append('rm_ids[]', b.value); });
                if (err) { err.hidden = true; }
                btn.disabled = true;
                fetch(form.getAttribute('data-uc-rm-url'), {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString()
                }).then(function (res) { return res.json(); }).then(function (json) {
                    btn.disabled = false;
                    if (!json || !json.success) {
                        if (err) { err.textContent = (json && json.data && json.data.message) || 'The preview could not be made.'; err.hidden = false; }
                        box.hidden = true;
                        return;
                    }
                    box.querySelector('[data-uc-rm-preview-to]').textContent = 'As ' + json.data.to + ' will get it.';
                    box.querySelector('[data-uc-rm-preview-subject]').textContent = json.data.subject;
                    box.querySelector('[data-uc-rm-preview-frame]').setAttribute('srcdoc', json.data.html);
                    box.hidden = false;
                }).catch(function () {
                    btn.disabled = false;
                    if (err) { err.textContent = 'The preview could not be made.'; err.hidden = false; }
                });
            });
        });
    }

    /* ---------------------------------------------------------------------
     * THE COUNT UNDER TEXT REGISTRANTS' BOX (3.135.0): characters against the
     * 600, and for texts about how many pieces the whole text goes as, the
     * words around the message included, for each language somebody texted
     * registered in, the larger. SFAF_Texts::pieces() is the same arithmetic.
     * ------------------------------------------------------------------ */
    var UC_GSM = '@\u00a3$\u00a5\u00e8\u00e9\u00f9\u00ec\u00f2\u00c7\u00d8\u00f8\u00c5\u00e5\u0394_\u03a6\u0393\u039b\u03a9\u03a0\u03a8\u03a3\u0398\u039e\u00c6\u00e6\u00df\u00c9 !"#\u00a4%&\'()*+,-./0123456789:;<=>?\u00a1ABCDEFGHIJKLMNOPQRSTUVWXYZ\u00c4\u00d6\u00d1\u00dc\u00a7\u00bfabcdefghijklmnopqrstuvwxyz\u00e4\u00f6\u00f1\u00fc\u00e0\n\r';
    var UC_GSM_EXT = '^{}\\[~]|\u20ac';
    function ucTextPieces(text) {
        if (!text) { return 0; }
        var n = 0;
        var chars = Array.from(text);
        for (var i = 0; i < chars.length; i++) {
            if (UC_GSM.indexOf(chars[i]) >= 0) { n++; }
            else if (UC_GSM_EXT.indexOf(chars[i]) >= 0) { n += 2; }
            else { return text.length <= 70 ? 1 : Math.ceil(text.length / 67); }
        }
        return n <= 160 ? 1 : Math.ceil(n / 153);
    }
    function initTextCount() {
        document.querySelectorAll('[data-uc-tr-count]').forEach(function (out) {
            var form = out.closest('form');
            var box = form ? form.querySelector('[data-uc-tr-message]') : null;
            if (!box) { return; }
            var max = parseInt(out.getAttribute('data-uc-tr-max'), 10) || 600;
            var wrap = [];
            try { wrap = JSON.parse(out.getAttribute('data-uc-tr-wrap') || '[]') || []; } catch (e) { wrap = []; }
            var chars = out.querySelector('[data-uc-tr-chars]');
            var pieces = out.querySelector('[data-uc-tr-pieces]');
            function update() {
                // As SFAF_Texts::clean_message() and ended() will have it.
                var msg = box.value.replace(/\s+/g, ' ').trim();
                var n = Array.from(msg).length;
                if (chars) { chars.textContent = n + ' of ' + max + ' characters.'; }
                if (!pieces) { return; }
                if (msg && !/[.!?\u2026]["')]*$/.test(msg)) { msg += '.'; }
                var most = 0;
                wrap.forEach(function (w) { most = Math.max(most, ucTextPieces(w[0] + msg + w[1])); });
                pieces.textContent = 'By text, about ' + most + (1 === most ? ' piece.' : ' pieces.');
            }
            box.addEventListener('input', update);
            update();
        });
    }
    /* ---------------------------------------------------------------------
     * WHO GETS IT (3.131.0): the recipient list under Email registrants' and
     * Text registrants' message. The search box hides rows and never unticks
     * them; By answer, Didn't get and Language (3.138.0) tick exactly the
     * rows that match and untick the rest; Tick all and Clear all; Include the waitlist shows the
     * waiting rows. The count under the list and Send's question follow every
     * change, and Send is off with nobody ticked.
     * ------------------------------------------------------------------ */
    function initRecipientList() {
        document.querySelectorAll('[data-uc-rcp]').forEach(function (box) {
            var form = box.closest('form');
            if (!form) { return; }
            var text = 'text' === box.getAttribute('data-uc-rcp-kind');
            var rows = Array.prototype.slice.call(box.querySelectorAll('[data-uc-rcp-row]'));
            var search = box.querySelector('[data-uc-rcp-search]');
            var answer = box.querySelector('[data-uc-rcp-answer]');
            var missed = box.querySelector('[data-uc-rcp-missed]');
            var lang = box.querySelector('[data-uc-rcp-lang]');
            var count = box.querySelector('[data-uc-rcp-count]');
            var send = form.querySelector('[data-uc-rm-send], [data-uc-tr-send]');
            var wait = form.querySelector('[data-uc-rm-waitlist]');
            var team = form.querySelector('[data-uc-rm-team]');
            var extra = {};
            try { extra = JSON.parse(form.getAttribute('data-uc-rcp-extra') || '{}') || {}; } catch (e) { extra = {}; }
            function boxOf(r) { return r.querySelector('input[type="checkbox"]'); }
            function waitOff(r) { return r.hasAttribute('data-uc-rcp-wait') && !(wait && wait.checked); }
            function usable(r) { var b = boxOf(r); return b && !b.disabled && !waitOff(r); }
            function show() {
                var q = search ? search.value.trim().toLowerCase() : '';
                var digits = q.replace(/[^0-9]/g, '');
                rows.forEach(function (r) {
                    var find = r.getAttribute('data-uc-rcp-find') || '';
                    var hit = !q || find.indexOf(q) >= 0 || (digits.length >= 3 && find.indexOf(digits) >= 0);
                    r.hidden = waitOff(r) || !hit;
                });
            }
            function update() {
                var n = 0, sms = 0;
                rows.forEach(function (r) {
                    if (usable(r) && boxOf(r).checked) {
                        n++;
                        if ('sms' === r.getAttribute('data-uc-rcp-how')) { sms++; }
                    }
                });
                var who = n + (1 === n ? ' person' : ' people');
                var words;
                if (!n) {
                    words = 'Nobody is ticked.';
                } else if (text) {
                    var bits = [];
                    if (sms) { bits.push(sms + ' by text'); }
                    if (n - sms) { bits.push((n - sms) + ' by WhatsApp'); }
                    words = 'Sending to ' + who + ': ' + bits.join(', ') + '.';
                } else {
                    words = 'Sending to ' + who + ' by email.';
                }
                if (count) { count.textContent = words; }
                if (send) {
                    var total = n + (text ? 0 : (parseInt(extra[team && team.checked ? '1' : '0'], 10) || 0));
                    send.disabled = !n;
                    send.setAttribute('data-uc-confirm', 'Send to ' + total + (1 === total ? ' person?' : ' people?') + (text ? ' A text cannot be recalled.' : ''));
                }
            }
            function tickWhere(test) {
                rows.forEach(function (r) { var b = boxOf(r); if (b && !b.disabled) { b.checked = test(r); } });
                update();
            }
            rows.forEach(function (r) { var b = boxOf(r); if (b) { b.addEventListener('change', update); } });
            if (search) { search.addEventListener('input', show); search.addEventListener('keydown', function (e) { if ('Enter' === e.key) { e.preventDefault(); } }); }
            var all = box.querySelector('[data-uc-rcp-all]'), none = box.querySelector('[data-uc-rcp-none]');
            function clearFilters(keep) { [answer, missed, lang].forEach(function (s) { if (s && s !== keep) { s.value = ''; } }); }
            if (all) { all.addEventListener('click', function () { clearFilters(null); tickWhere(function () { return true; }); }); }
            if (none) { none.addEventListener('click', function () { clearFilters(null); tickWhere(function () { return false; }); }); }
            if (answer) {
                answer.addEventListener('change', function () {
                    if (!answer.value) { return; }
                    clearFilters(answer);
                    var want = answer.value;
                    tickWhere(function (r) { return (' ' + (r.getAttribute('data-uc-rcp-answers') || '') + ' ').indexOf(' ' + want + ' ') >= 0; });
                });
            }
            if (missed) {
                missed.addEventListener('change', function () {
                    if ('' === missed.value) { return; }
                    clearFilters(missed);
                    var idx = missed.value;
                    tickWhere(function (r) { return (' ' + (r.getAttribute('data-uc-rcp-got') || '') + ' ').indexOf(' ' + idx + ' ') < 0; });
                });
            }
            if (lang) {
                lang.addEventListener('change', function () {
                    if (!lang.value) { return; }
                    clearFilters(lang);
                    var want = lang.value;
                    tickWhere(function (r) { return r.getAttribute('data-uc-rcp-lang') === want; });
                });
            }
            if (wait) { wait.addEventListener('change', function () { show(); update(); }); }
            if (team) { team.addEventListener('change', update); }
            show();
            update();
        });
    }

    /* ---------------------------------------------------------------------
     * CHECK IN BY NAME (3.110.0). Each Check in is a real form, and posts
     * normally with no script. Here it is sent in the background, so a list
     * being worked through at the door keeps its place and its search: the
     * button says "Checked in [time]", or "Check in" again on a second press,
     * and the count above follows.
     * ------------------------------------------------------------------ */
    /* Analytics (3.153.0): a choice applies the view at once, except Custom,
       which waits for its dates; typing a date picks Custom. Apply stays for
       a page without scripting. */
    function initAnalytics() {
        var form = document.querySelector('[data-uc-an-controls]');
        if (!form) { return; }
        var range = form.querySelector('[data-uc-an-range]');
        Array.prototype.forEach.call(form.querySelectorAll('[data-uc-an-date]'), function (box) {
            box.addEventListener('input', function () { if (range && box.value) { range.value = 'custom'; } });
        });
        Array.prototype.forEach.call(form.querySelectorAll('[data-uc-an-filter]'), function (sel) {
            sel.addEventListener('change', function () { form.submit(); });
        });
        if (range) {
            range.addEventListener('change', function () { if (range.value !== 'custom') { form.submit(); } });
        }
    }

    function initCheckin() {
        var count = document.querySelector('[data-uc-checked-count]');
        document.querySelectorAll('[data-uc-checkin-form]').forEach(function (form) {
            var btn = form.querySelector('[data-uc-checkin]');
            if (!btn || !window.fetch) { return; }
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (btn.disabled) { return; }
                btn.disabled = true;
                var body = new URLSearchParams(new FormData(form));
                body.append('uc_ajax', '1');
                fetch(form.getAttribute('action'), {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString()
                }).then(function (res) { return res.json(); }).then(function (json) {
                    btn.disabled = false;
                    if (!json || !json.success) { return; }
                    btn.textContent = json.data.label;
                    btn.setAttribute('aria-pressed', json.data.checked ? 'true' : 'false');
                    if (count) { count.textContent = String(json.data.count); }
                }).catch(function () { btn.disabled = false; form.submit(); });
            });
        });
    }

    /* ---------------------------------------------------------------------
     * SEARCH NAME OR EMAIL (3.110.0; one box since 3.110.1): the RSVP list's
     * rows narrowed as you type to those whose name or email contains it, a
     * row's Details going with it. The box is the page's own search, so with
     * no script its Search button still asks the server; with one, the
     * button goes, because there is nothing left for it to do.
     * ------------------------------------------------------------------ */
    function initRsvpFilter() {
        var input = document.querySelector('[data-uc-rsvp-filter]');
        if (!input) { return; }
        var form = input.form;
        var go = form ? form.querySelector('button[type="submit"]') : null;
        if (go) { go.hidden = true; }
        input.addEventListener('input', function () {
            var q = input.value.replace(/\s+/g, ' ').trim().toLowerCase();
            document.querySelectorAll('[data-uc-rsvp-row]').forEach(function (row) {
                var hay = (row.getAttribute('data-uc-rsvp-name') || '') + ' ' + (row.getAttribute('data-uc-rsvp-email') || '');
                var hit = !q || hay.indexOf(q) > -1;
                row.hidden = !hit;
                var next = row.nextElementSibling;
                if (next && next.classList.contains('uc-rsvp-details') && !hit) { next.hidden = true; }
            });
        });
    }

    /* ---------------------------------------------------------------------
     * THE REGISTRATION AGREEMENT IN THE EDITOR (3.110.0). The text box shows
     * while "Ask registrants to agree" is ticked. Until the event has text of
     * its own, the box follows the series dropdown, showing that series'
     * default; the save stores the box as the event's own only when it
     * differs from the series text. With no script the box always shows.
     * ------------------------------------------------------------------ */
    function initAgreementSection() {
        document.querySelectorAll('[data-uc-agreement]').forEach(function (box) {
            var tick = box.querySelector('[data-uc-agreement-on]');
            var body = box.querySelector('[data-uc-agreement-body]');
            var area = box.querySelector('textarea');
            if (!tick || !body) { return; }
            var series = {};
            try { series = JSON.parse(box.getAttribute('data-uc-agreement-series') || '{}') || {}; } catch (e) { series = {}; }
            var own = '1' === box.getAttribute('data-uc-agreement-own');
            var shown = area ? area.value : '';
            function apply() { body.hidden = !tick.checked; }
            function current() {
                if (area && area.id && window.tinymce && tinymce.get(area.id)) { return tinymce.get(area.id).getContent(); }
                return area ? area.value : '';
            }
            function write(html) {
                if (!area) { return; }
                area.value = html;
                if (area.id && window.tinymce && tinymce.get(area.id)) { tinymce.get(area.id).setContent(html); }
                shown = html;
            }
            tick.addEventListener('change', apply);
            var select = (box.closest('form') || document).querySelector('[data-uc-series-select]') || document.querySelector('[data-uc-series-select]');
            if (select && area) {
                select.addEventListener('change', function () {
                    // Text somebody typed for this event stays.
                    if (own || current() !== shown) { own = true; return; }
                    write(series[String(select.value)] || '');
                });
            }
            apply();
        });
    }

    /* ---------------------------------------------------------------------
     * TEAM AND ACCESS IN THE EDITOR (3.110.1). Until the event keeps its
     * own, its ticks follow the series dropdown, showing that series'
     * default; a tick somebody changes makes it the event's own. The server
     * stores nothing when the ticks equal the series default.
     * ------------------------------------------------------------------ */
    function initAccessSection() {
        document.querySelectorAll('[data-uc-access]').forEach(function (box) {
            var series = {};
            try { series = JSON.parse(box.getAttribute('data-uc-access-series') || '{}') || {}; } catch (e) { series = {}; }
            var own = '1' === box.getAttribute('data-uc-access-own');
            /* ADD EVENT'S TEAM RULE (3.141.0). The creator's one team stays
             * ticked when the series changes the rest; on several teams or
             * none, the save waits until one is ticked. */
            var mine = [];
            try { mine = JSON.parse(box.getAttribute('data-uc-access-mine') || '[]') || []; } catch (e) { mine = []; }
            var needTeam = box.hasAttribute('data-uc-access-need-team');
            var teamError = box.querySelector('[data-uc-access-team-error]');
            function teamTicked() { return !!box.querySelector('input[name="access_teams[]"]:checked'); }
            box.addEventListener('change', function (e) {
                if (e.target && e.target.type === 'checkbox' && e.target.name !== 'access_teams_notify') { own = true; }
                if (teamError && teamTicked()) { teamError.hidden = true; }
            });
            var form = box.closest('form');
            if (needTeam && form) {
                form.addEventListener('submit', function (e) {
                    if (teamTicked()) { return; }
                    e.preventDefault();
                    e.stopPropagation();
                    if (teamError) { teamError.hidden = false; }
                    var first = box.querySelector('input[name="access_teams[]"]');
                    if (first) {
                        if (first.scrollIntoView) { first.scrollIntoView({ block: 'center' }); }
                        try { first.focus({ preventScroll: true }); } catch (err) { first.focus(); }
                    }
                });
            }
            var select = document.querySelector('[data-uc-series-select]');
            if (!select) { return; }
            select.addEventListener('change', function () {
                if (own) { return; }
                var d = series[String(select.value)] || { teams: [], people: [] };
                box.querySelectorAll('input[name="access_teams[]"]').forEach(function (i) { i.checked = d.teams.indexOf(i.value) > -1 || mine.indexOf(i.value) > -1; });
                box.querySelectorAll('input[name="access_people[]"]').forEach(function (i) { i.checked = d.people.indexOf(parseInt(i.value, 10)) > -1; });
            });
        });
    }
    /* ---------------------------------------------------------------------
     * THE RSVP CARD'S ONE CHOICE (3.113.3, from 3.110.1's "Where people
     * register"). No RSVP hides the rest of the card, RSVP Here shows the RSVP
     * settings, External RSVP shows the link box. With no script the link box
     * follows the server and the settings show. On Add event, until the choice
     * is touched, it follows the series dropdown's default.
     * ------------------------------------------------------------------ */
    function regChoice() {
        var r = document.querySelector('[data-uc-reg-choice] input[name="reg_choice"]:checked');
        return r ? r.value : '';
    }
    /* Whether the event takes RSVPs, as the save will store it: RSVP Here, or
     * External RSVP keeping a stored yes. Without the choice, the old tick. */
    function rsvpChosenOn() {
        var where = document.querySelector('[data-uc-reg-where][data-uc-rsvp-stored]');
        var choice = regChoice();
        if (where && choice) {
            return choice === 'here' || (choice === 'elsewhere' && where.getAttribute('data-uc-rsvp-stored') === '1');
        }
        var tick = document.querySelector('input[name="rsvp_enabled"]');
        return !!(tick && tick.checked);
    }
    /* "Follow the series" only on an event in one (3.117.0): it follows the
     * series dropdown. Hidden, the tick still posts what it holds. */
    /* "Who should get RSVP updates?" on the community form (3.118.0): its
     * first box shows the address typed in Your email. */
    function initRsvpUpdates() {
        var source = document.querySelector('[data-uc-rsvp-updates-source]');
        var you = document.querySelector('[data-uc-rsvp-updates-you]');
        if (!source || !you) { return; }
        function apply() { you.value = source.value.trim(); }
        source.addEventListener('input', apply);
        apply();
    }
    /* NEWSLETTER SIGN-UP (3.124.0). A team's block shows while one of its
     * organizers is ticked (or, on the series page, while an event in the
     * series has one), and the card while any block does. Hidden, a block
     * still posts what it holds. Its tags are chips over the checkboxes, with
     * a search box and a box for a new tag that becomes a ticked checkbox;
     * with no script the checkboxes and the box post as they are. */
    function initMailchimpCard() {
        document.querySelectorAll('[data-uc-mailchimp]').forEach(function (card) {
            var field = card.getAttribute('data-uc-mailchimp');
            var form = card.closest('form') || document;
            var blocks = Array.prototype.slice.call(card.querySelectorAll('[data-uc-mc-conn]'));
            function ticked() {
                return Array.prototype.map.call(form.querySelectorAll('input[name="' + field + '"]:checked'), function (b) { return b.value; });
            }
            function apply() {
                var on = ticked(), any = false;
                blocks.forEach(function (b) {
                    var orgs = (b.getAttribute('data-uc-mc-orgs') || '').split(',');
                    var show = b.hasAttribute('data-uc-mc-always') || orgs.some(function (o) { return on.indexOf(o) !== -1; });
                    b.hidden = !show;
                    if (show) { any = true; }
                });
                card.hidden = !any;
            }
            form.addEventListener('change', function (e) {
                if (e.target && e.target.name === field) { apply(); }
            });
            apply();
            card.querySelectorAll('[data-uc-mc-tags]').forEach(initMailchimpTags);
        });
    }
    function initMailchimpTags(root) {
        var chips = root.querySelector('[data-uc-mc-chips]');
        var add = root.querySelector('[data-uc-mc-add]');
        var toggle = root.querySelector('[data-uc-mc-toggle]');
        var source = root.querySelector('[data-uc-mc-source]');
        var boxes = root.querySelector('[data-uc-mc-boxes]');
        var search = root.querySelector('[data-uc-mc-search]');
        var input = root.querySelector('[data-uc-mc-new]');
        var addBtn = root.querySelector('[data-uc-mc-new-add]');
        if (!chips || !add || !toggle || !source || !boxes || !input || !addBtn) { return; }
        var name = (input.getAttribute('name') || '').replace(/\[new_tags\]$/, '[tags][]');
        function all() { return Array.prototype.slice.call(boxes.querySelectorAll('input[type="checkbox"]')); }
        function draw() {
            chips.innerHTML = '';
            all().forEach(function (box) {
                if (!box.checked) { return; }
                var chip = document.createElement('span');
                chip.className = 'uc-chip';
                var text = document.createElement('span');
                text.className = 'uc-chip-text';
                text.textContent = box.value;
                chip.appendChild(text);
                var kill = document.createElement('button');
                kill.type = 'button';
                kill.className = 'uc-chip-remove';
                kill.setAttribute('aria-label', 'Remove ' + box.value);
                kill.innerHTML = '&times;';
                kill.addEventListener('click', function () { box.checked = false; draw(); toggle.focus(); });
                chip.appendChild(kill);
                chips.appendChild(chip);
            });
            chips.hidden = !chips.children.length;
        }
        function addTag() {
            var t = input.value.replace(/\s+/g, ' ').trim().slice(0, 100);
            if (!t) { return; }
            var hit = all().filter(function (b) { return b.value.toLowerCase() === t.toLowerCase(); })[0];
            if (!hit) {
                var label = document.createElement('label');
                label.className = 'uc-check';
                label.setAttribute('data-uc-chip-label', t);
                hit = document.createElement('input');
                hit.type = 'checkbox';
                hit.name = name;
                hit.value = t;
                label.appendChild(hit);
                label.appendChild(document.createTextNode(' ' + t));
                boxes.appendChild(label);
            }
            hit.checked = true;
            input.value = '';
            draw();
            input.focus();
        }
        boxes.addEventListener('change', draw);
        addBtn.addEventListener('click', addTag);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); addTag(); }
        });
        if (search) {
            search.addEventListener('input', function () {
                var q = search.value.trim().toLowerCase();
                all().forEach(function (b) { b.closest('label').hidden = q !== '' && b.value.toLowerCase().indexOf(q) === -1; });
            });
            search.hidden = false;
        }
        toggle.addEventListener('click', function () {
            var open = source.hidden;
            source.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open && search) { search.focus(); }
        });
        addBtn.hidden = false;
        add.hidden = false;
        source.hidden = true;
        draw();
    }
    function initFollowCheck() {
        var label = document.querySelector('[data-uc-follow-check]');
        var select = document.querySelector('[data-uc-series-select]');
        if (!label || !select) { return; }
        function apply() { label.hidden = !(select.value && select.value !== '0'); }
        select.addEventListener('change', apply);
        apply();
    }
    function initRegisterWhere() {
        document.querySelectorAll('[data-uc-reg-choice]').forEach(function (box) {
            var urlBox = box.querySelector('[data-uc-reg-url]');
            var card = box.closest('[data-uc-registration]');
            var here = card ? card.querySelector('[data-uc-reg-here]') : null;
            var radios = box.querySelectorAll('[data-uc-reg-mode]');
            var series = {};
            try { series = JSON.parse(box.getAttribute('data-uc-reg-series') || '{}') || {}; } catch (e) { series = {}; }
            var own = '1' === box.getAttribute('data-uc-reg-own');
            /* This box's own choice, so the series screen's series_reg_choice
               works the same (3.115.0). */
            function boxChoice() {
                var r = box.querySelector('input[data-uc-reg-mode]:checked');
                return r ? r.value : '';
            }
            function apply() {
                var choice = boxChoice();
                var away = choice === 'elsewhere';
                if (urlBox) { urlBox.hidden = !away; }
                if (here) { here.hidden = choice !== 'here'; }
                /* The Notifications card follows (3.111.0): one line while
                   registrations are elsewhere, its fields back otherwise. */
                var awayLine = document.querySelector('[data-uc-notify-away]');
                var notifyFields = document.querySelector('[data-uc-notify-fields]');
                if (awayLine && notifyFields) { awayLine.hidden = !away; notifyFields.hidden = away; }
            }
            radios.forEach(function (r) { r.addEventListener('change', function () { own = true; apply(); }); });
            box.addEventListener('uc-reg-apply', apply);
            var select = box.hasAttribute('data-uc-reg-series') ? document.querySelector('[data-uc-series-select]') : null;
            if (select) {
                select.addEventListener('change', function () {
                    if (own) { return; }
                    /* The series' own choice for its new events (3.115.0);
                       none without a series. */
                    var d = series[String(select.value)] || { choice: 'none', url: '' };
                    var want = d.choice || (d.mode === 'elsewhere' ? 'elsewhere' : 'none');
                    radios.forEach(function (r) { r.checked = (r.value === want); });
                    var input = urlBox ? urlBox.querySelector('input') : null;
                    if (input) { input.placeholder = d.url || 'https://'; }
                    apply();
                });
            }
            apply();
        });
    }
    /* ---------------------------------------------------------------------
     * THE USERS TABLE (3.110.2). Search narrows the rows by name or email as
     * you type. A row's Save stays off until something in that row differs
     * from what the page loaded with, and goes off again if it is put back.
     * Role decides what else the row shows: Approval and Contributor
     * categories for a contributor only, hidden and disabled otherwise, so
     * they post nothing. Contributor categories opens under the row.
     * ------------------------------------------------------------------ */
    function initUsersTable() {
        var table = document.querySelector('[data-uc-users-table]');
        if (!table) { return; }
        var filter = document.querySelector('[data-uc-user-filter]');
        var empty = document.querySelector('[data-uc-user-filter-empty]');
        if (filter) {
            filter.addEventListener('input', function () {
                var q = filter.value.replace(/\s+/g, ' ').trim().toLowerCase();
                var shown = 0;
                table.querySelectorAll('[data-uc-user-row]').forEach(function (row) {
                    var hit = !q || (row.getAttribute('data-uc-user-name') + ' ' + row.getAttribute('data-uc-user-email')).indexOf(q) > -1;
                    row.hidden = !hit;
                    if (hit) { shown++; }
                    var cats = document.getElementById('uc-user-cats-' + row.getAttribute('data-uc-user-row'));
                    if (cats && !hit) { cats.hidden = true; }
                });
                if (empty) { empty.hidden = shown > 0; }
            });
        }
        table.querySelectorAll('[data-uc-user-row]').forEach(function (row) {
            var id = row.getAttribute('data-uc-user-row');
            var fid = row.getAttribute('data-uc-user-form');
            var save = row.querySelector('[data-uc-user-save]');
            var role = row.querySelector('[data-uc-user-role]');
            var approval = row.querySelector('[data-uc-user-approval]');
            var toggle = row.querySelector('[data-uc-user-cats-toggle]');
            var cats = document.getElementById('uc-user-cats-' + id);
            function fields() {
                return Array.prototype.filter.call(document.querySelectorAll('[form="' + fid + '"]'), function (f) {
                    return f.tagName !== 'BUTTON' && f.type !== 'hidden';
                });
            }
            function state() {
                return fields().map(function (f) {
                    return f.name + '=' + ((f.type === 'checkbox') ? (f.checked ? '1' : '0') : f.value) + (f.disabled ? '/off' : '');
                }).join('&');
            }
            function contributorOnly() {
                var c = !role || role.value === 'contributor';
                if (!role) { return; }   // a WordPress administrator's row has no role to change
                if (approval) {
                    approval.hidden = !c;
                    approval.querySelectorAll('select').forEach(function (s) { s.disabled = !c; });
                }
                if (toggle) { toggle.hidden = !c; if (!c) { toggle.setAttribute('aria-expanded', 'false'); } }
                if (cats) {
                    if (!c) { cats.hidden = true; }
                    cats.querySelectorAll('input').forEach(function (i) { i.disabled = !c; });
                }
            }
            var start = state();
            function check() { if (save) { save.disabled = (state() === start); } }
            if (toggle && cats) {
                toggle.addEventListener('click', function () {
                    var open = toggle.getAttribute('aria-expanded') !== 'true';
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                    cats.hidden = !open;
                });
            }
            if (role) { role.addEventListener('change', function () { contributorOnly(); check(); }); }
            fields().forEach(function (f) { f.addEventListener('change', check); });
            check();
        });
    }
    /* ---------------------------------------------------------------------
     * TABLES AS CARDS ON A PHONE (3.110.2). Each cell of a .uc-table-cards
     * table is given its column's heading as data-label, which the phone
     * layout prints in front of the value once the heading row is hidden. A
     * heading that is only for screen readers labels nothing.
     * ------------------------------------------------------------------ */
    function initTableCards() {
        document.querySelectorAll('table.uc-table-cards').forEach(function (t) {
            var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (th) {
                var c = th.cloneNode(true);
                Array.prototype.forEach.call(c.querySelectorAll('.uc-visually-hidden, .screen-reader-text'), function (n) { n.remove(); });
                return c.textContent.replace(/\s+/g, ' ').trim();
            });
            t.querySelectorAll('tbody tr').forEach(function (tr) {
                Array.prototype.forEach.call(tr.children, function (td, i) {
                    if (heads[i] && !td.hasAttribute('data-label')) { td.setAttribute('data-label', heads[i]); }
                });
            });
        });
    }
    /* ---------------------------------------------------------------------
     * SCHEDULE FOR A LATER DATE (3.110.0). The tick shows the date and time
     * beside it and turns Publish into Schedule; unticked, both go and the
     * button says Publish again. The server decides what the press does,
     * from the tick, so this only keeps the words true.
     * ------------------------------------------------------------------ */
    function initSchedule() {
        document.querySelectorAll('[data-uc-schedule]').forEach(function (box) {
            var tick = box.querySelector('[data-uc-schedule-on]');
            var when = box.querySelector('[data-uc-schedule-when]');
            var bar = box.closest('[data-uc-editor-bar]') || document;
            var btn = bar.querySelector('[data-uc-publish-btn]');
            if (!tick || !when) { return; }
            function apply() {
                when.hidden = !tick.checked;
                if (btn) { btn.textContent = tick.checked ? 'Schedule' : 'Publish'; }
            }
            tick.addEventListener('change', apply);
            apply();
        });
    }

    /* ---------------------------------------------------------------------
     * COPY (3.110.0). A button naming a read-only box by id copies the box's
     * text, says "Copied" on itself and in a status region for a screen
     * reader, and goes back to "Copy" after two seconds. The clipboard API
     * where the page is allowed it, selecting the text and execCommand where
     * it is not; either way the box's text is left selected, so a refusal
     * still leaves it one keystroke from copied.
     * ------------------------------------------------------------------ */
    function initCopyButtons() {
        document.querySelectorAll('[data-uc-copy]').forEach(function (btn) {
            var box = document.getElementById(btn.getAttribute('data-uc-copy'));
            if (!box) { return; }
            var said = btn.parentNode ? btn.parentNode.querySelector('[data-uc-copy-said]') : null;
            var label = btn.textContent;
            var timer = 0;
            function done() {
                btn.textContent = 'Copied';
                btn.setAttribute('data-uc-copied', '');
                if (said) { said.textContent = 'Copied'; }
                if (timer) { window.clearTimeout(timer); }
                timer = window.setTimeout(function () {
                    btn.textContent = label;
                    btn.removeAttribute('data-uc-copied');
                    if (said) { said.textContent = ''; }
                }, 2000);
            }
            btn.addEventListener('click', function () {
                box.focus();
                box.select();
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(box.value).then(done, function () {
                        try { if (document.execCommand('copy')) { done(); } } catch (e) { /* the text stays selected */ }
                    });
                    return;
                }
                try { if (document.execCommand('copy')) { done(); } } catch (e) { /* the text stays selected */ }
            });
        });

        /* THE COPY ICON (3.122.0), beside View event page: it copies the link
           it carries, and "Copied" shows beside it for two seconds. With no
           clipboard API the link goes through a box that is never seen. */
        document.querySelectorAll('[data-uc-copy-text]').forEach(function (btn) {
            var text = btn.getAttribute('data-uc-copy-text');
            var said = btn.parentNode ? btn.parentNode.querySelector('[data-uc-copy-said]') : null;
            var timer = 0;
            function done() {
                btn.setAttribute('data-uc-copied', '');
                if (said) { said.textContent = 'Copied'; }
                if (timer) { window.clearTimeout(timer); }
                timer = window.setTimeout(function () {
                    btn.removeAttribute('data-uc-copied');
                    if (said) { said.textContent = ''; }
                }, 2000);
            }
            function byHand() {
                var box = document.createElement('textarea');
                box.value = text;
                box.setAttribute('readonly', '');
                box.style.position = 'fixed';
                box.style.top = '-1000px';
                document.body.appendChild(box);
                box.select();
                try { if (document.execCommand('copy')) { done(); } } catch (e) { /* nothing copied */ }
                document.body.removeChild(box);
                btn.focus();
            }
            btn.addEventListener('click', function () {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done, byHand);
                    return;
                }
                byHand();
            });
        });
    }

    /* =====================================================================
     * THE EVENT EDITOR'S TOUR (3.108.0)
     *
     * "Take the tour" beside the page title. Nothing starts it but that
     * button and nothing is stored, so it runs as often as anybody likes.
     *
     *   the dim    one ring element: a focus-ring-coloured border around the
     *              card, 6px out, and a box-shadow wide enough to cover the
     *              window in --p-scrim. The 6px gap is undimmed page, so the
     *              ring is read against the page, not against the dim.
     *   the shield a transparent layer over everything, so nothing behind
     *              the dim takes a click.
     *   the panel  role="dialog", aria-modal, named by the card's name and
     *              described by its caption. Beside the card where the window
     *              is 720px or wider and there is room, otherwise below it,
     *              otherwise above it, and always clamped inside the window.
     *
     * WHILE IT RUNS, EVERYTHING ELSE IN <body> IS inert, and Tab is also
     * trapped by hand: inert takes the page out of the Tab order, and the trap
     * is what keeps Tab from leaving the panel for the browser's own controls.
     * Done and Esc put focus back on the button.
     *
     * THE SKIP RULE: a step runs only when its card is on the page and drawn.
     * The steps come from the server (editor_tour_steps()), which lists Who
     * can edit this on both screens; Add event has no such card, so it drops
     * out here, as Notifications does on an imported event.
     * ===================================================================== */
    function initEditorTour() {
        var link = document.querySelector('[data-uc-tour-start]');
        if (!link) { return; }
        var all = [];
        try { all = JSON.parse(link.getAttribute('data-uc-tour-steps') || '[]'); } catch (e) { all = []; }

        var root = null, ring, panel, nameEl, textEl, countEl, backBtn, nextBtn, doneBtn;
        var steps = [], at = 0, held = [], frame = 0;

        function cardOf(step) { return document.querySelector('[data-uc-card="' + step.card + '"]'); }
        function present() {
            return all.filter(function (step) {
                var card = cardOf(step);
                return !!card && card.getClientRects().length > 0;
            });
        }

        function el(tag, cls, txt) {
            var n = document.createElement(tag);
            if (cls) { n.className = cls; }
            if (txt) { n.textContent = txt; }
            return n;
        }
        function build() {
            root = el('div', 'uc-tour');
            root.setAttribute('data-uc-tour', '');
            var shield = el('div', 'uc-tour-shield');
            ring = el('div', 'uc-tour-ring');
            ring.setAttribute('data-uc-tour-ring', '');
            panel = el('div', 'uc-tour-panel');
            panel.setAttribute('data-uc-tour-panel', '');
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-modal', 'true');
            panel.setAttribute('aria-labelledby', 'uc-tour-name');
            panel.setAttribute('aria-describedby', 'uc-tour-text');
            panel.tabIndex = -1;
            var said = el('div', 'uc-tour-said');
            said.setAttribute('aria-live', 'polite');
            countEl = el('p', 'uc-tour-count');
            countEl.setAttribute('data-uc-tour-count', '');
            nameEl = el('h2', 'uc-tour-name');
            nameEl.id = 'uc-tour-name';
            textEl = el('p', 'uc-tour-text');
            textEl.id = 'uc-tour-text';
            said.appendChild(countEl);
            said.appendChild(nameEl);
            said.appendChild(textEl);
            var actions = el('div', 'uc-tour-actions');
            backBtn = el('button', 'uc-btn uc-btn-sm', 'Back');
            nextBtn = el('button', 'uc-btn uc-btn-sm', 'Next');
            doneBtn = el('button', 'uc-btn uc-btn-sm uc-tour-done', 'Done');
            [backBtn, nextBtn, doneBtn].forEach(function (b) { b.type = 'button'; actions.appendChild(b); });
            backBtn.setAttribute('data-uc-tour-back', '');
            nextBtn.setAttribute('data-uc-tour-next', '');
            doneBtn.setAttribute('data-uc-tour-done', '');
            panel.appendChild(said);
            panel.appendChild(actions);
            root.appendChild(shield);
            root.appendChild(ring);
            root.appendChild(panel);
            backBtn.addEventListener('click', function () { go(at - 1); });
            nextBtn.addEventListener('click', function () { go(at + 1); });
            doneBtn.addEventListener('click', close);
        }

        /* Where the ring and the panel go, from where the card is now. */
        function place() {
            frame = 0;
            if (!root) { return; }
            var card = cardOf(steps[at]);
            if (!card) { return; }
            var r = card.getBoundingClientRect(), pad = 6, gap = 12, m = 12;
            ring.style.top = (r.top - pad) + 'px';
            ring.style.left = (r.left - pad) + 'px';
            ring.style.width = (r.width + pad * 2) + 'px';
            ring.style.height = (r.height + pad * 2) + 'px';

            var vw = document.documentElement.clientWidth, vh = window.innerHeight;
            var pw = panel.offsetWidth, ph = panel.offsetHeight;
            var wide = vw >= 720, top, left;
            if (wide && r.right + pad + gap + pw + m <= vw) {
                left = r.right + pad + gap; top = r.top;
            } else if (wide && r.left - pad - gap - pw >= m) {
                left = r.left - pad - gap - pw; top = r.top;
            } else if (r.bottom + pad + gap + ph + m <= vh) {
                top = r.bottom + pad + gap; left = r.left;
            } else if (r.top - pad - gap - ph >= m) {
                top = r.top - pad - gap - ph; left = r.left;
            } else {
                /* A card taller than the window: the panel holds at its foot. */
                top = vh - ph - m; left = r.left;
            }
            top = Math.max(m, Math.min(top, vh - ph - m));
            left = Math.max(m, Math.min(left, vw - pw - m));
            panel.style.top = Math.round(top) + 'px';
            panel.style.left = Math.round(left) + 'px';
        }
        function later() { if (!frame) { frame = window.requestAnimationFrame(place); } }

        function go(n) {
            if (n < 0 || n >= steps.length) { return; }
            at = n;
            var step = steps[at];
            countEl.textContent = (at + 1) + ' of ' + steps.length;
            nameEl.textContent = step.name;
            textEl.textContent = step.text;
            backBtn.disabled = (at === 0);
            nextBtn.disabled = (at === steps.length - 1);
            if (document.activeElement && document.activeElement.disabled) { doneBtn.focus(); }

            /* The bar is stuck to the window's foot already; every card is
               brought to the top of the window, clear of the phone's top bar. */
            var card = cardOf(step);
            if (card && step.card !== 'actions') {
                window.scrollTo(0, Math.max(0, window.pageYOffset + card.getBoundingClientRect().top - 80));
            }
            place();
        }

        function focusables() {
            return [backBtn, nextBtn, doneBtn].filter(function (b) { return !b.disabled; });
        }
        function onKey(e) {
            if (!root) { return; }
            if (e.key === 'Escape' || e.key === 'Esc') { e.preventDefault(); close(); return; }
            if (e.key === 'ArrowRight' || e.key === 'ArrowDown') { e.preventDefault(); go(at + 1); return; }
            if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') { e.preventDefault(); go(at - 1); return; }
            if (e.key === 'Tab') {
                var list = focusables(), i = list.indexOf(document.activeElement);
                e.preventDefault();
                if (!list.length) { return; }
                if (i === -1) { list[0].focus(); return; }
                list[(i + (e.shiftKey ? list.length - 1 : 1)) % list.length].focus();
            }
        }

        function open() {
            steps = present();
            if (!steps.length || root) { return; }
            build();
            held = [];
            Array.prototype.forEach.call(document.body.children, function (child) {
                if (child.tagName === 'SCRIPT' || child.tagName === 'STYLE') { return; }
                held.push([child, child.hasAttribute('inert')]);
                child.setAttribute('inert', '');
            });
            document.body.appendChild(root);
            document.body.classList.add('uc-tour-open');
            document.addEventListener('keydown', onKey, true);
            window.addEventListener('scroll', later, true);
            window.addEventListener('resize', later);
            go(0);
            (steps.length > 1 ? nextBtn : doneBtn).focus();
        }
        function close() {
            if (!root) { return; }
            document.removeEventListener('keydown', onKey, true);
            window.removeEventListener('scroll', later, true);
            window.removeEventListener('resize', later);
            if (frame) { window.cancelAnimationFrame(frame); frame = 0; }
            held.forEach(function (h) { if (!h[1]) { h[0].removeAttribute('inert'); } });
            held = [];
            root.parentNode.removeChild(root);
            root = null;
            document.body.classList.remove('uc-tour-open');
            link.focus();
        }

        link.addEventListener('click', open);
    }


    /* ---------------------------------------------------------------------
     * THE VIDEO PREVIEW, AND THE TICK THAT ONLY APPEARS WHEN IT CAN DO
     * SOMETHING (3.98.0)
     *
     * THREE INPUTS, ONE ANSWER. What plays on this event is decided by the
     * event's own link, the "don't show the series video" tick, and the SERIES
     * CURRENTLY CHOSEN IN THE SELECT, which is the one that cannot be read off
     * stored meta because it can change without a save.
     *
     *     the event's own link   wins outright
     *     the tick               nothing plays
     *     the chosen series      its video, with a line saying so
     *     none of those          no preview at all
     *
     * AND THE TICK IS HIDDEN WHERE IT WOULD DO NOTHING. It used to be drawn on
     * every event, including ones whose series has no video, where it turned
     * off something that was never going to play.
     *
     * THE PARSER IS A SECOND COPY OF SFAF_Video::parse() AND THAT IS A DEBT.
     * It is the smallest one that answers "what is the player address for this
     * link", and it exists because the preview has to react to typing, which no
     * server can. .claude/video-parse-crosscheck.php runs BOTH against the same
     * list of addresses and fails on any disagreement, which is the same
     * arrangement the recurrence engine has had since 3.14.0. Change one and
     * the cross-check tells you about the other.
     * ------------------------------------------------------------------ */
    var UC_YT_ID = /^[A-Za-z0-9_-]{11}$/;

    function ucVideoEmbed(url) {
        url = String(url == null ? '' : url).trim();
        if (!url) { return ''; }
        /* Embed code is refused before anything else looks at it: a pasted
         * iframe contains a perfectly good src. The presence of a tag is the
         * whole test, exactly as in the PHP. */
        if (url.indexOf('<') !== -1 || url.indexOf('>') !== -1) { return ''; }

        var u;
        try { u = new URL(url); } catch (e) { return ''; }
        if (!u.host) { return ''; }

        var host = u.host.toLowerCase().replace(/^www\./, '');
        var path = u.pathname || '';

        if (host === 'youtube.com' || host === 'm.youtube.com' || host === 'music.youtube.com') {
            if (path === '/watch') {
                var v = u.searchParams.get('v') || '';
                return UC_YT_ID.test(v) ? 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(v) : '';
            }
            var shorts = path.match(/^\/shorts\/([A-Za-z0-9_-]{11})$/);
            if (shorts) { return 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(shorts[1]); }
            /* /embed/ID is refused, for the reason the PHP gives: it is the
             * address out of embed code rather than out of a browser bar. */
            return '';
        }
        if (host === 'youtu.be') {
            var short = path.match(/^\/([A-Za-z0-9_-]{11})$/);
            return short ? 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(short[1]) : '';
        }
        if (host === 'vimeo.com') {
            var vm = path.match(/^\/(\d{6,})(?:\/[A-Za-z0-9]+)?$/);
            return vm ? 'https://player.vimeo.com/video/' + encodeURIComponent(vm[1]) : '';
        }
        return '';
    }

    function initVideoPreview() {
        var field   = document.getElementById('uc-event-video');
        var preview = document.querySelector('[data-uc-video-preview]');
        var frame   = document.querySelector('[data-uc-video-frame]');
        var note    = document.querySelector('[data-uc-video-from-series]');
        var noneRow = document.querySelector('[data-uc-video-none-row]');
        var none    = document.querySelector('[data-uc-video-none]');
        var select  = document.querySelector('[data-uc-series-select]');
        var mapEl   = document.querySelector('[data-uc-series-videos]');

        if (!field || !preview || !frame) { return; }

        var map = {};
        if (mapEl) {
            try { map = JSON.parse(mapEl.textContent || '{}') || {}; } catch (e) { map = {}; }
        }

        function seriesEmbed() {
            if (!select) { return ''; }
            var id = String(select.value || '');
            return (id && Object.prototype.hasOwnProperty.call(map, id)) ? map[id] : '';
        }

        function apply() {
            var fromSeries = seriesEmbed();

            /* THE TICK APPEARS ONLY WHERE THERE IS A SERIES VIDEO TO REFUSE.
             * Unticked on the way out, because a hidden tick that is still on
             * would go on suppressing a video with no control saying so. */
            if (noneRow) {
                var offer = ('' !== fromSeries);
                noneRow.hidden = !offer;
                if (!offer && none && none.checked) { none.checked = false; }
            }

            var own   = ucVideoEmbed(field.value);
            var embed = '';
            var isSeries = false;

            if (own) {
                embed = own;
            } else if (none && none.checked) {
                embed = '';
            } else if (fromSeries) {
                embed = fromSeries;
                isSeries = true;
            }

            if (note) { note.hidden = !isSeries; }

            /* THE SRC IS ONLY WRITTEN WHEN IT CHANGES. Assigning the same
             * address again reloads the player, which restarts a video
             * somebody is part way through every time they type a character
             * anywhere else in the form. */
            if (embed) {
                if (frame.getAttribute('src') !== embed) { frame.setAttribute('src', embed); }
                preview.hidden = false;
            } else {
                preview.hidden = true;
                if (frame.getAttribute('src')) { frame.setAttribute('src', ''); }
            }
        }

        field.addEventListener('input', apply);
        if (none) { none.addEventListener('change', apply); }
        if (select) { select.addEventListener('change', apply); }
        apply();
    }

    /* ---------------------------------------------------------------------
     * INSERT IMAGE, ON THE CALADMIN DESCRIPTION EDITOR (3.96.0)
     *
     * WHAT THE SERVER ALREADY RENDERED is a working control with no script at
     * all: a file input and a list of pictures, inside a <details>. What this
     * adds is the one part a browser has to do, which is putting the chosen
     * picture INTO the editor. Without it somebody can still upload a file and
     * still see what is in the folder; they just cannot place it.
     *
     * THE MARKUP IS BUILT HERE, FROM A URL. The endpoint answers with an
     * address and nothing else, so it cannot be used to put arbitrary HTML into
     * a description by replying with it. The <img> this writes carries no
     * width, no style and no alignment: the stylesheet gives every picture in a
     * description the full width of the column and 14px corners, in the editor
     * frame and on the event page from the same rule, so a size written here
     * would be a second answer to a question already settled.
     *
     * EVERY ENDPOINT DETAIL COMES OFF THE ELEMENT, the way the fetch control on
     * the pending screen does it. Nothing is read from a global.
     * ------------------------------------------------------------------ */
    function initDescImages() {
        var box = document.querySelector('[data-uc-desc-images]');
        if (!box) { return; }

        var editorId = box.getAttribute('data-uc-editor') || 'uc-description';
        var status   = box.querySelector('[data-uc-desc-status]');

        function say(message, isError) {
            if (!status) { return; }
            status.textContent = message;
            status.hidden = !message;
            status.classList.toggle('is-error', !!isError);
            status.classList.toggle('uc-notice-error', !!isError);
        }

        /*
         * INTO TinyMCE IF IT IS RUNNING, INTO THE TEXTAREA IF IT IS NOT.
         * The editor may be the rich one or the plain fallback, and a paste
         * into the wrong one is a picture that silently does not save.
         */
        function insert(url, alt) {
            var img = '<img src="' + url + '" alt="' + (alt || '').replace(/"/g, '&quot;') + '" />';
            var ed = (window.tinymce && window.tinymce.get) ? window.tinymce.get(editorId) : null;
            if (ed && !ed.isHidden()) {
                ed.execCommand('mceInsertContent', false, img);
                return true;
            }
            var ta = document.getElementById(editorId);
            if (ta) {
                ta.value = ta.value + '\n' + img;
                return true;
            }
            return false;
        }

        // Pick one already uploaded.
        var picks = box.querySelectorAll('[data-uc-desc-pick]');
        for (var i = 0; i < picks.length; i++) {
            picks[i].addEventListener('click', function () {
                if (insert(this.getAttribute('data-uc-desc-pick'), this.getAttribute('data-uc-desc-alt'))) {
                    say('Added to the description.', false);
                    box.removeAttribute('open');
                }
            });
        }

        // Or upload one.
        var file = box.querySelector('[data-uc-desc-upload]');
        if (!file) { return; }

        file.addEventListener('change', function () {
            if (!this.files || !this.files.length) { return; }

            var url = box.getAttribute('data-uc-ajax');
            var action = box.getAttribute('data-uc-action');
            var field = box.getAttribute('data-uc-field');
            var nonce = box.getAttribute('data-uc-ajax-nonce');
            if (!url || !action || !field) { return; }

            var data = new FormData();
            data.append('action', action);
            data.append('nonce', nonce || '');
            data.append(field, this.files[0]);

            var input = this;
            input.disabled = true;
            say('Uploading\u2026', false);

            fetch(url, { method: 'POST', credentials: 'same-origin', body: data })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    input.disabled = false;
                    input.value = '';
                    if (!res || !res.success || !res.data || !res.data.url) {
                        say((res && res.data && res.data.message) || 'That image could not be saved.', true);
                        return;
                    }
                    if (insert(res.data.url, '')) {
                        // The size note is information, not a refusal: the
                        // picture is in and this says what is worth knowing
                        // about it. Same rule as a submitted picture's warning.
                        say(res.data.warning || 'Added to the description.', false);
                        box.removeAttribute('open');
                    }
                })
                .catch(function () {
                    input.disabled = false;
                    say('That upload did not finish. Try it again.', true);
                });
        });
    }
    /* ---------------------------------------------------------------------
     * WHICH DRAFTS THE PUBLISH BUTTON IS ABOUT TO PUBLISH (3.72.0)
     *
     * ENHANCEMENT ONLY, AND THE SERVER ALREADY RENDERED A COMPLETE CONTROL.
     * Every eligible draft has a real checkbox with a real name, ticked, so
     * with this function deleted the list still posts, unticking still works
     * and the button still publishes what is ticked. What is added here is
     * select-all, and keeping the button's own number honest while somebody
     * changes their mind.
     *
     * THE NUMBER IS THE POINT. A button reading "Publish 47 upcoming drafts"
     * over a list where three are unticked is a button that lies about what it
     * is going to do, and this is the one action on the screen that reaches the
     * public calendar. The confirmation is rewritten with it for the same
     * reason: the two must not disagree.
     *
     * INELIGIBLE ROWS CARRY NO CHECKBOX AT ALL, so there is nothing here that
     * has to remember not to tick them. See render_schedule_publish_form().
     * ------------------------------------------------------------------ */
    function initTickPickers() {
        document.querySelectorAll('[data-uc-tick-picker]').forEach(function (form) {
            /* RUN TWICE, BIND ONCE (3.74.0). The events list swaps its results
             * region in place when somebody searches, so this runs again to
             * pick up the new rows; the picker form itself is outside that
             * region and survives, and binding a second set of listeners to it
             * would double every count. */
            if (form.getAttribute('data-uc-tick-on')) { return; }
            form.setAttribute('data-uc-tick-on', '1');

            /* form.elements, NOT querySelectorAll, and that is the whole reason
             * this works on both screens. The events list keeps its ticks in
             * table rows that already contain their own <form> elements, and
             * forms cannot nest, so those boxes are associated by the `form=`
             * attribute instead. They are not descendants of the form and a
             * selector would never see them. form.elements does, because that
             * is what the association is for. */
            var boxes = Array.prototype.filter.call(form.elements, function (el) {
                return el.hasAttribute && el.hasAttribute('data-uc-tick-one');
            });
            if (!boxes.length) { return; }

            var all = form.querySelector('[data-uc-tick-all]')
                || document.querySelector('[data-uc-tick-all][form="' + form.id + '"]');
            var allRow = all ? (all.closest('[data-uc-tick-all-row]') || all.parentNode) : null;

            /* ONE SET OF TICKS, AS MANY BUTTONS AS THE SCREEN HAS (3.79.0).
             *
             * The events list carries two: add a category, and publish. A
             * checkbox associates with exactly ONE form, so a second action
             * cannot bring a second form without bringing a second column of
             * boxes, and that is the worst answer available. It doubles the
             * width of the column somebody's eye runs down and it makes
             * "select all" ambiguous.
             *
             * THE TWO BUTTONS DO NOT REACH THE SAME ROWS, WHICH IS WHY EACH
             * KEEPS ITS OWN COUNT. Every ticked row can be filed under a
             * category. Only some can go on the public calendar: a past date,
             * an import, a submission and an event with no date are each
             * refused by rules that live on the server and are marked on the
             * box as data-uc-tick-block. A button carrying a number that
             * includes rows it is about to skip is the exact failure this is
             * built to prevent, and it is the one button on the screen where
             * being wrong is public.
             *
             * SO THE SERVER DECIDES ELIGIBILITY AND THIS ONLY COUNTS IT. The
             * attribute is a label on a decision already made; nothing here
             * works out whether a row may be published, and a box with the
             * attribute stripped by hand is still refused at the write. */
            var btns = Array.prototype.slice.call(form.querySelectorAll('[data-uc-tick-submit]'));

            var total = boxes.length;

            /* Per button: where it writes its number, which subset it counts,
             * and the words and sentence it does it with. Read once, because
             * these are attributes on markup this function does not change. */
            var readouts = btns.map(function (btn) {
                return {
                    btn: btn,
                    /* INSIDE THE BUTTON, NOT ANYWHERE IN THE FORM, and that is
                     * the whole reason two buttons can keep two different
                     * numbers. A form-wide lookup would hand both of them the
                     * first span it found, so the publish button would count
                     * the category button's ticks. All three screens put the
                     * number in the label, which is where it belongs anyway:
                     * nobody should have to look elsewhere to see what a
                     * button is about to do. */
                    countEl: btn.querySelector('[data-uc-tick-count]'),
                    nounEl: btn.querySelector('[data-uc-tick-noun]'),
                    /* The plural and the singular, off the server, so the words
                     * are WordPress's answer rather than an "s" glued on here. */
                    many: btn.getAttribute('data-uc-tick-word') || '',
                    one: btn.getAttribute('data-uc-tick-word-one') || '',
                    /* THE CONFIRMATION IS A TEMPLATE, NOT THE SENTENCE ITSELF.
                     * data-uc-confirm holds a real sentence for the no-script
                     * path and is what ucConfirm() reads; this is the same
                     * sentence with {n} and {noun} left in it, so the count can
                     * be swapped without this file knowing how either screen
                     * phrases its question. Rewriting by regex over the live
                     * attribute was tried and is wrong: a category name can
                     * hold a digit. */
                    tpl: btn.getAttribute('data-uc-tick-confirm') || '',
                    /* Counts only the ticks with no block on them. */
                    eligibleOnly: btn.hasAttribute('data-uc-tick-eligible')
                };
            });

            function ticked(eligibleOnly) {
                var n = 0;
                boxes.forEach(function (b) {
                    if (!b.checked) { return; }
                    if (eligibleOnly && b.hasAttribute('data-uc-tick-block')) { return; }
                    n++;
                });
                return n;
            }

            function sync() {
                var n = ticked(false);

                if (all) {
                    all.checked = (n === total);
                    /* Some but not all: the box says so rather than showing a
                     * state that is wrong in both directions. */
                    all.indeterminate = (n > 0 && n < total);
                }

                readouts.forEach(function (r) {
                    var mine = r.eligibleOnly ? ticked(true) : n;
                    var noun = (1 === mine) ? r.one : r.many;

                    if (r.countEl) { r.countEl.textContent = String(mine); }
                    if (r.nounEl) { r.nounEl.textContent = noun; }

                    /* Nothing ticked is not an error and does not need a
                     * message. It is a button with nothing to do, so it says
                     * so and cannot be pressed. A publish button over forty
                     * ticked past dates is that same button: it counts zero,
                     * so it disables, and the rows keep their ticks for the
                     * action that CAN reach them. */
                    r.btn.disabled = (0 === mine);
                    if (r.tpl) {
                        r.btn.setAttribute(
                            'data-uc-confirm',
                            r.tpl.split('{n}').join(String(mine)).split('{noun}').join(noun)
                        );
                    }
                });
            }

            boxes.forEach(function (b) { b.addEventListener('change', sync); });

            if (all && allRow) {
                allRow.hidden = false;
                all.addEventListener('change', function () {
                    var on = all.checked;
                    boxes.forEach(function (b) { b.checked = on; });
                    sync();
                });
            }

            sync();
        });
    }

    /* ---------------------------------------------------------------------
     * "Add to calendar" follows "Accept RSVPs", live.
     *
     * Both controls are on the event editor at once, in two different cards,
     * and the answer to one decides whether the other means anything: an event
     * taking registrations has no Add to Calendar button on its page, because
     * the calendar file goes out with the confirmation instead. The server
     * renders the greyed state on load; this is the same state while somebody
     * is still deciding, so ticking Accept RSVPs does not leave a live-looking
     * control that a save will ignore.
     *
     * IT IS NOT WHAT MAKES IT TRUE, and that is the whole reason it is safe to
     * do in the browser. save_event_from_post() asks the same question of the
     * stored value and skips the field either way, so with scripting off, or
     * with the attribute removed by hand, nothing about what gets saved
     * changes. This only keeps the screen honest.
     * ------------------------------------------------------------------ */
    function initCalendarTick() {
        var label = document.querySelector('[data-uc-calendar-check]');
        var note = document.querySelector('[data-uc-calendar-note]');
        /* The RSVP card's choice (3.113.3), or the old tick where a screen still has it. */
        var rsvpInputs = document.querySelectorAll('[data-uc-reg-choice] input[name="reg_choice"], input[name="rsvp_enabled"]');
        var show = document.querySelector('input[name="show_rsvp"]');
        if (!label || !note || !rsvpInputs.length) { return; }

        var box = label.querySelector('input');
        if (!box) { return; }

        function sync() {
            // Both halves, exactly as sfaf_event_takes_rsvps() asks them:
            // registration is on AND the RSVP control is being shown. The
            // second is a tick in this very card, so it can change too.
            var on = rsvpChosenOn() && (!show || show.checked);
            box.disabled = on;
            label.classList.toggle('uc-check-locked', on);
            note.hidden = !on;
        }

        rsvpInputs.forEach(function (i) { i.addEventListener('change', sync); });
        if (show) { show.addEventListener('change', sync); }
        sync();

        /* AND THE RSVP TICK FOLLOWS Accept RSVPs (3.73.0), which is the
         * same arrangement one field along: an event accepting nothing has
         * no button to show, so the tick says so rather than looking
         * settable. Bound here rather than in a second initialiser because
         * it is the same two controls and the same event.
         *
         * IT IS NOT WHAT MAKES IT TRUE. save_event_from_post() skips
         * show_rsvp on its own reading of the stored value, so with
         * scripting off, or the attribute removed by hand, nothing about
         * what gets saved changes. */
        var showLabel = document.querySelector('[data-uc-rsvp-show-check]');
        var showNote = document.querySelector('[data-uc-rsvp-show-note]');
        if (showLabel && show) {
            var syncShow = function () {
                var off = !rsvpChosenOn();
                show.disabled = off;
                showLabel.classList.toggle('uc-check-locked', off);
                if (showNote) { showNote.hidden = !off; }
            };
            rsvpInputs.forEach(function (i) { i.addEventListener('change', syncShow); });
            syncShow();
        }
    }

    /* ---------------------------------------------------------------------
     * THE PICTURE PICKER ON THE STAFF REQUEST FORM (3.65.0).
     *
     * WHAT THIS DOES NOT DO, WHICH IS THE POINT. It does not build the control.
     * The control is a <details> full of radio buttons, rendered by
     * SFAF_Request, and the browser opens it, closes it, and posts the chosen
     * radio with no script at all. This page is reached by a link and used by
     * people with no WordPress account, so a picker that exists only once
     * JavaScript has run is not something this form can carry.
     *
     * IT ADDS TWO THINGS. It reveals the search box, which cannot honestly be
     * shown before something can act on it, and it closes the panel when a
     * picture is chosen, which is what makes it feel like a picker rather than
     * a long list. The narrowing itself is initFilterLists(), the same one the
     * teams screen uses; nothing about searching is written twice.
     *
     * THE TRIGGER IS UPDATED FROM THE ROW THAT WAS CHOSEN, not from a second
     * copy of the list. Each radio carries its own thumbnail and name, so the
     * closed control and the open one cannot describe the same picture
     * differently.
     * ------------------------------------------------------------------ */
    /**
     * What the closed trigger says: the chosen row's picture and its name.
     *
     * HOISTED OUT OF initImageChoice() (3.68.0) so the series control can
     * refresh the same trigger without a second copy of this. Two functions
     * writing that element would be two answers to "what is chosen", free to
     * disagree the first time either changed.
     *
     * Rebuilt as nodes rather than markup: these names come out of the media
     * library and are never put through innerHTML.
     */
    function showImageChoice(current, radio) {
        if (!current || !radio) { return; }
        var thumb = radio.getAttribute('data-uc-image-thumb');
        var name = radio.getAttribute('data-uc-image-name') || '';

        current.textContent = '';
        if (thumb) {
            var img = document.createElement('img');
            img.className = 'uc-image-current-thumb';
            img.alt = '';
            img.src = thumb;
            current.appendChild(img);
        }
        var label = document.createElement('span');
        label.className = 'uc-image-current-name';
        label.textContent = name;
        current.appendChild(label);
    }

    function initImageChoice() {
        document.querySelectorAll('[data-uc-image-picker]').forEach(function (picker) {
            var current = picker.querySelector('[data-uc-image-current]');
            var summary = picker.querySelector('summary');
            var search = picker.querySelector('input[data-uc-filter]');
            var options = picker.querySelectorAll('[data-uc-image-option]');
            if (!current || !options.length) { return; }

            // Only now is the search box a thing that does something.
            picker.classList.add('uc-image-picker-live');

            function show(radio) { showImageChoice(current, radio); }

            Array.prototype.forEach.call(options, function (radio) {
                radio.addEventListener('change', function () {
                    if (!radio.checked) { return; }
                    show(radio);
                    picker.open = false;
                    // Closing the panel under somebody's cursor leaves a
                    // keyboard user nowhere, so the trigger takes the focus
                    // back. It is also what they would press next.
                    if (summary) { summary.focus(); }
                });
            });

            if (search) {
                picker.addEventListener('toggle', function () {
                    // Opening it is the moment somebody is looking for a
                    // picture, which is the moment the search box is worth
                    // having under the cursor.
                    if (picker.open) { search.focus(); }
                });
            }
        });
    }

    /* ---------------------------------------------------------------------
     * THE BANNER IS A LIVE PREVIEW OF THE EVENT (3.80.0)
     *
     * WHAT IT SHOWS, IN ORDER: the picture chosen in the picker, or failing
     * that the chosen series' own picture, or nothing at all. Nothing means the
     * element is REMOVED rather than emptied, because a grey band saying
     * nothing is worse than a form that starts at its heading.
     *
     * AN UPLOAD DOES NOT CHANGE IT, AND THAT IS NOT A LIMITATION. A file
     * somebody attaches here is a WORKING COPY: it lands outside the calendar
     * folder and an approver decides whether it becomes the event's picture.
     * Putting it in the banner would say it already is, which is the one thing
     * this form must not say. So the banner stays on the series picture and the
     * upload gets a thumbnail of its own with a line saying what happens next.
     * Somebody who attaches a file and sees nothing at all change will believe
     * it failed, which is the reason the thumbnail exists.
     *
     * THE ZOOM IS 260ms AND IT IS SHORT ON PURPOSE. Somebody comparing three
     * programmes will change that select three times; a slow reveal is a
     * pleasure the first time and an obstruction the third. It is also skipped
     * entirely under prefers-reduced-motion, in CSS, so this file never asks.
     * ------------------------------------------------------------------ */
    function initFormBanner() {
        var card = document.querySelector('.uc-request-card');
        var picker = document.querySelector('[data-uc-image-picker]');
        if (!card) { return; }

        var select = document.querySelector('[data-uc-request-series]');
        if (!picker && !select) { return; }

        function seriesBanner() {
            if (!select) {
                /* The community form: its series cannot change, so whatever the
                 * server put in the banner is that series' picture and stays
                 * the fallback for the whole visit. */
                var had = card.querySelector('[data-uc-form-banner-img]');
                return had ? (had.getAttribute('data-uc-series-src') || '') : '';
            }
            var opt = select.options[select.selectedIndex];
            return opt ? (opt.getAttribute('data-uc-series-banner') || '') : '';
        }

        function chosenBanner() {
            if (!picker) { return ''; }
            var on = picker.querySelector('[data-uc-image-option]:checked');
            if (!on) { return ''; }
            /* The default row posts 0 and carries no full-size picture of its
             * own: it MEANS the series picture, so that is what it shows. */
            return on.getAttribute('data-uc-image-full') || '';
        }

        function apply() {
            var src = chosenBanner() || seriesBanner();
            var band = card.querySelector('[data-uc-form-banner]');

            if (!src) {
                if (band) { band.parentNode.removeChild(band); }
                return;
            }

            if (!band) {
                band = document.createElement('div');
                band.className = 'uc-submit-banner';
                band.setAttribute('data-uc-form-banner', '');
                var fresh = document.createElement('img');
                fresh.alt = '';
                fresh.setAttribute('data-uc-form-banner-img', '');
                band.appendChild(fresh);
                card.insertBefore(band, card.firstChild);
            }

            var img = band.querySelector('[data-uc-form-banner-img]');
            if (!img || img.getAttribute('src') === src) { return; }

            /* Restarting the animation needs the class off, a reflow read, and
             * the class back on. Without the read the browser coalesces the two
             * writes and nothing plays from the second change onwards, which is
             * exactly the case somebody comparing series is in. */
            band.classList.remove('is-in');
            void band.offsetWidth;
            img.src = src;
            band.classList.add('is-in');
        }

        if (select) { select.addEventListener('change', apply); }
        if (picker) {
            picker.addEventListener('change', function (e) {
                if (e.target && e.target.hasAttribute('data-uc-image-option')) { apply(); }
            });
        }

        /* Remember what the server said the series picture was, so the community
         * form has a fallback to go back to when somebody unpicks a choice. */
        var first = card.querySelector('[data-uc-form-banner-img]');
        if (first && !select) {
            first.setAttribute('data-uc-series-src', first.getAttribute('src') || '');
        }

        apply();
    }

    /* ---------------------------------------------------------------------
     * WHAT WAS ATTACHED, AND WHAT HAPPENS TO IT (3.80.0)
     *
     * A thumbnail of the file somebody just chose, with one line under it. The
     * thumbnail is there to say IT ARRIVED; the line is there to stop the
     * thumbnail saying "this is now your event picture", which it is not.
     *
     * FileReader, NOT AN UPLOAD. Nothing leaves the browser until the form is
     * submitted. This reads the file the input already holds.
     * ------------------------------------------------------------------ */
    /**
     * The Images screen's Add an image panel: show what was chosen (3.87.0).
     *
     * THE MARKUP IS ALREADY THERE, which is the difference between this and
     * initUploadPreview() below. That one builds its box in script, so with no
     * script the public form has no preview and no gap where one was. Here the
     * well is server-rendered at a fixed 16:9 so the layout is the same before
     * a file is chosen, after one is chosen, and with no script at all. This
     * only fills it in.
     *
     * NOTHING IS UPLOADED BY LOOKING. FileReader reads the file the browser
     * already has; the upload still happens on submit, through the same handler
     * and the same folder rule.
     */
    function initMediaUploadPreview() {
        var input = document.querySelector('[data-uc-upload-input]');
        if (!input || !window.FileReader) { return; }

        var img   = document.querySelector('[data-uc-upload-preview]');
        var empty = document.querySelector('[data-uc-upload-empty]');
        if (!img || !empty) { return; }

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file || file.type.indexOf('image/') !== 0) {
                img.hidden = true;
                img.removeAttribute('src');
                empty.hidden = false;
                return;
            }
            var reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                img.hidden = false;
                empty.hidden = true;
            };
            reader.readAsDataURL(file);
        });
    }

    function initUploadPreview() {
        var input = document.querySelector('.uc-request-upload input[type="file"]');
        if (!input || !window.FileReader) { return; }

        var box = document.createElement('div');
        box.className = 'uc-upload-preview';
        box.hidden = true;
        var img = document.createElement('img');
        img.alt = '';
        var said = document.createElement('p');
        said.className = 'uc-hint';
        said.textContent = 'Sent for review. Somebody will decide whether this becomes the event picture.';
        box.appendChild(img);
        box.appendChild(said);
        input.parentNode.insertBefore(box, input.nextSibling);

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file || file.type.indexOf('image/') !== 0) {
                box.hidden = true;
                img.removeAttribute('src');
                return;
            }
            var reader = new FileReader();
            reader.onload = function () {
                img.src = reader.result;
                box.hidden = false;
            };
            reader.readAsDataURL(file);
        });
    }

    /* ---------------------------------------------------------------------
     * THE PICKER SHOWS ONE SERIES' PICTURES AND HIDES THE REST (3.80.0)
     *
     * ONLY ON A FORM WHOSE SERIES CAN CHANGE. Where the series is fixed by the
     * URL the server has already written out that series' pictures and nothing
     * else, so this finds no select and returns: the filtering is done, and
     * done somewhere a script cannot undo it.
     *
     * IT MARKS, IT DOES NOT HIDE. Every row it wants gone gets
     * data-uc-off-series and then initFilterLists() is asked to run, which is
     * the one function that assigns `hidden` on these rows. Two functions
     * setting that property is two answers to the same question, and the one
     * that loses is whichever ran first.
     *
     * A PICTURE WITH NO SERIES IS HIDDEN BY EVERY SERIES. An untagged picture
     * is not one that belongs to everybody; it is one nobody has filed yet, and
     * offering it here is the ungrouped list coming back through the side door.
     *
     * THE CHOSEN PICTURE IS GIVEN UP WHEN IT LEAVES THE LIST. If somebody picks
     * a Strut photograph and then changes the series to Cycle to Zero, that
     * radio is still checked and is now invisible: the form would post a
     * picture that is not on screen and not in the chosen programme. So the
     * choice goes back to the default row, which is the series' own picture.
     * The alternative, keeping it visible as an exception, is the grouping
     * again with one row in the second group.
     * ------------------------------------------------------------------ */
    function initSeriesImageFilter() {
        var select = document.querySelector('[data-uc-request-series]');
        var picker = document.querySelector('[data-uc-image-picker]');
        if (!select || !picker) { return; }

        var scope = picker.querySelector('[data-uc-filter-scope]') || picker;
        var list = picker.querySelector('[data-uc-filter-list]');
        var note = picker.querySelector('[data-uc-image-none]');
        var current = picker.querySelector('[data-uc-image-current]');
        var fallback = picker.querySelector('[data-uc-image-default] input[type="radio"]');
        if (!list) { return; }

        var rows = list.querySelectorAll('[data-uc-image-series]');
        if (!rows.length) { return; }

        function apply() {
            var id = String(select.value || '').trim();
            var shown = 0;
            var lost = false;

            Array.prototype.forEach.call(rows, function (opt) {
                /* No series chosen means nothing to filter on, so everything is
                 * offered. That is the "an event with no series sees them all"
                 * rule, and it is this branch. */
                var keep = !id;
                if (!keep) {
                    var mine = opt.getAttribute('data-uc-image-series') || '';
                    keep = mine.indexOf(' ' + id + ' ') !== -1;
                }
                if (keep) {
                    opt.removeAttribute('data-uc-off-series');
                    shown++;
                } else {
                    opt.setAttribute('data-uc-off-series', '');
                    var radio = opt.querySelector('input[type="radio"]');
                    if (radio && radio.checked) { lost = true; }
                }
            });

            if (lost && fallback) {
                fallback.checked = true;
                showImageChoice(current, fallback);
                /* So the banner follows the choice back to the series picture
                 * rather than going on showing one that is no longer chosen. */
                fallback.dispatchEvent(new Event('change', { bubbles: true }));
            }

            if (note) { note.hidden = !(id && 0 === shown); }

            /* initFilterLists() owns `hidden`. This is the ask, not the doing. */
            scope.dispatchEvent(new CustomEvent('uc:refilter'));
        }

        select.addEventListener('change', apply);
        apply();
    }


    /* ---------------------------------------------------------------------
     * THE SAME NARROWING, FROM AN ATTRIBUTE RATHER THAN A SELECT (3.94.0)
     *
     * The event editor uses the request form's picker now instead of wp.media,
     * and its series cannot change on the page: it is a property of the event
     * being edited. So there is no <select> to listen to, and the id arrives on
     * the picker as data-uc-image-series-fixed.
     *
     * EVERYTHING ELSE IS THE SAME MECHANISM ON PURPOSE. It sets
     * data-uc-off-series on the rows it wants gone and asks initFilterLists()
     * to run, exactly as initSeriesImageFilter() does, because one owner of
     * `hidden` is what stopped the search box and the series filter fighting
     * over the same rows. A second hiding scheme here would be that fight
     * again.
     *
     * AND THERE IS A WAY PAST IT, which the public forms do not need and an
     * approver does. Pressing it clears the narrowing for good rather than
     * toggling: somebody who has asked to see everything has answered the
     * question, and a control that puts the filter back is one more thing to
     * understand on a screen that already has enough.
     * ------------------------------------------------------------------ */
    function initFixedSeriesImageFilter() {
        var picker = document.querySelector('[data-uc-image-picker][data-uc-image-series-fixed]');
        if (!picker) { return; }

        var scope = picker.querySelector('[data-uc-filter-scope]') || picker;
        var list = picker.querySelector('[data-uc-filter-list]');
        var all = picker.querySelector('[data-uc-image-show-all]');
        var note = picker.querySelector('[data-uc-image-none]');
        var outside = document.querySelector('[data-uc-image-outside]');
        if (!list) { return; }

        var rows = list.querySelectorAll('[data-uc-image-series]');

        /* THE SERIES DROPDOWN, WHERE THE EDITOR HAS ONE (3.107.0). Changing it
         * re-filters at once, with no save, on Add event and on Edit event
         * alike. Without it the id is the attribute, as on every other page. */
        var select = document.querySelector('[data-uc-series-select]');
        function currentId() {
            var raw = select ? select.value : picker.getAttribute('data-uc-image-series-fixed');
            var id = String(raw || '').trim();
            return '0' === id ? '' : id;
        }

        var narrowed = false;
        /* TWO GROUPS (3.110.3): the series group follows the dropdown and is
         * EMPTY with no series chosen, saying so; Other images carry no
         * data-uc-image-series and are never narrowed here. */
        var groups = picker.hasAttribute('data-uc-image-groups');
        var choose = picker.querySelector('[data-uc-image-choose]');

        /* A CHOSEN PICTURE OUTSIDE THE SERIES STAYS CHOSEN, and the one line
         * under the picker says so. The default row is not a picture. */
        function sayOutside() {
            if (!outside) { return; }
            var id = currentId();
            var picked = list.querySelector('input[type="radio"]:checked');
            var row = picked ? picked.closest('[data-uc-image-series]') : null;
            var mine = row ? (row.getAttribute('data-uc-image-series') || '') : '';
            outside.hidden = !(id && row && mine.indexOf(' ' + id + ' ') === -1);
        }

        function apply(on) {
            var id = currentId();
            /* WITH NO SERIES THERE IS NOTHING TO NARROW TO: the whole folder,
             * and the escape is pointless. In groups it narrows to nothing. */
            var narrow = !!(on && (id || groups));
            var shown = 0;
            Array.prototype.forEach.call(rows, function (opt) {
                var keep = !narrow;
                if (!keep) {
                    var mine = opt.getAttribute('data-uc-image-series') || '';
                    keep = mine.indexOf(' ' + id + ' ') !== -1;
                }
                if (keep) {
                    opt.removeAttribute('data-uc-off-series');
                    shown++;
                } else {
                    opt.setAttribute('data-uc-off-series', '');
                }
            });
            narrowed = narrow;
            /* THE CHOSEN PICTURE IS NEVER HIDDEN. It is what the event is
             * already using, so hiding it would make the panel disagree with
             * the summary row above it, and unticking is the only way back. */
            var picked = list.querySelector('input[type="radio"]:checked');
            if (picked) {
                var row = picked.closest('[data-uc-image-series]');
                if (row && row.hasAttribute('data-uc-off-series')) {
                    row.removeAttribute('data-uc-off-series');
                    shown++;
                }
            }
            if (note) { note.hidden = !(narrow && id && 0 === shown); }
            if (choose) { choose.hidden = !(groups && !id); }
            if (all) { all.hidden = !narrow; }
            sayOutside();
            scope.dispatchEvent(new CustomEvent('uc:refilter'));
        }

        if (all) {
            all.addEventListener('click', function (e) {
                e.preventDefault();
                if (narrowed) { apply(false); }
            });
        }
        if (select) {
            select.addEventListener('change', function () { apply(true); });
        }
        list.addEventListener('change', sayOutside);

        apply(true);
    }

    /* ---------------------------------------------------------------------
     * "SHOW ACTIVE IMAGES ONLY" IN THE EDITOR'S PICKER (3.110.3)
     *
     * A row says whether an upcoming published event uses it, in
     * data-uc-image-active, written by the server. The tick marks the rest
     * data-uc-off-active and asks initFilterLists() to run, the one owner of
     * `hidden`. The chosen picture is never marked.
     * ------------------------------------------------------------------ */
    function initImageActiveOnly() {
        document.querySelectorAll('[data-uc-image-active-only]').forEach(function (tick) {
            var scope = tick.closest('[data-uc-filter-scope]');
            if (!scope) { return; }
            function apply() {
                scope.querySelectorAll('[data-uc-image-active]').forEach(function (row) {
                    var radio = row.querySelector('input[type="radio"]');
                    var off = tick.checked && row.getAttribute('data-uc-image-active') !== '1' && !(radio && radio.checked);
                    if (off) { row.setAttribute('data-uc-off-active', ''); } else { row.removeAttribute('data-uc-off-active'); }
                });
                scope.dispatchEvent(new CustomEvent('uc:refilter'));
            }
            tick.addEventListener('change', apply);
            apply();
        });
    }

    /* A control on a GET filter form that applies itself when changed, such as
     * the Images screen's active-only tick (3.110.3). The form's own button
     * still works with no script. */
    function initAutoSubmit() {
        document.querySelectorAll('[data-uc-autosubmit]').forEach(function (el) {
            el.addEventListener('change', function () {
                var form = el.form || el.closest('form');
                if (!form) { return; }
                if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
            });
        });
    }

    /* ---------------------------------------------------------------------
     * THE SERIES FILLS IN THE PICTURE, ON THE STAFF REQUEST FORM (3.68.0)
     *
     * WHAT THIS DOES, AND WHAT IT DELIBERATELY DOES NOT. Choosing a series
     * makes the picture chooser SAY what that event's picture will be, which is
     * the series' own photo. It writes nothing: the radio still posts 0, and an
     * event in a series with no picture of its own already resolves to the
     * series photo every time it is displayed. Copying the id here would make a
     * value that goes stale the moment somebody changes the series photo, and
     * would also hand the server an attachment id it has to check against the
     * calendar folder all over again.
     *
     * NEVER OVER A PICTURE SOMEBODY CHOSE. The closed trigger is rewritten only
     * while the "nothing chosen" row is the one selected. Picking a real
     * picture leaves the trigger alone, and the row underneath goes on saying
     * what would happen if they went back to it, which is true either way.
     *
     * WHY IT IS NOT initSeriesPrefill(). That control is caladmin's, and it
     * fills in six fields through two hidden inputs and a wp.media preview.
     * This form has no hidden image fields and no media library: its picture
     * control is a list of radio buttons over the calendar folder, because the
     * page has no logged-in user. The two screens share the QUESTION and the
     * RULE, not the control. See PROJECT.md.
     *
     * IT ADDS NOTHING THE FORM NEEDS. With this function deleted the select
     * still posts, the hint above it still says what choosing a series does,
     * and the event still gets the series photo.
     * ------------------------------------------------------------------ */

    /* ---------------------------------------------------------------------
     * WHAT IS IN THE FAQ SET SOMEBODY JUST CHOSE (3.76.0).
     *
     * The staff form's set picker named a set and a count and showed nothing
     * else, so a requester picked blind. Every set's questions are now in the
     * markup, and this narrows it to the chosen one.
     *
     * IT HIDES, IT NEVER SHOWS. With this function missing or thrown, all of
     * them are on the page under headings naming each set, which is longer and
     * complete; nothing is hidden that a script has to come back and reveal.
     * Same rule as the reveal initialiser at the foot of this file, and the
     * same reason: a form reached by a link on somebody's phone has to be
     * completable whatever ran.
     * ------------------------------------------------------------------ */
    function initFaqSetPeek() {
        var box = document.querySelector('[data-uc-faq-set-lists]');
        var select = document.querySelector('select[name="faq_set"]');
        if (!box || !select) { return; }

        var lists = box.querySelectorAll('[data-uc-faq-set-list]');
        if (!lists.length) { return; }

        function apply() {
            var chosen = select.value || '';
            Array.prototype.forEach.call(lists, function (el) {
                el.hidden = (el.getAttribute('data-uc-faq-set-list') !== chosen);
            });
        }

        apply();
        select.addEventListener('change', apply);
    }

    /* ---------------------------------------------------------------------
     * FILL THE STAFF REQUEST FORM IN FROM THE LAST EVENT IN A SERIES (3.77.0).
     *
     * caladmin has had this since 3.64.0 through initSeriesPrefill(), and this
     * is the same offer against a different form. ONE DATA SOURCE, TWO
     * APPLIERS: the payload is SFAF_Series::prefill_data() in both cases, and
     * what differs is the writing, because the two forms genuinely have
     * different controls. A venue select and a text box here rather than a
     * location-mode radio group; radios for the picture rather than wp.media's
     * hidden id; one organizer rather than several.
     *
     * A FLAG INSIDE initSeriesPrefill() WOULD HAVE BEEN THE OTHER WAY, and it
     * is the arrangement this project refuses on permission-sensitive renders
     * for the same reason: a function with two field maps in it is two
     * functions sharing a body, and the one nobody is looking at is the one
     * that rots.
     *
     * NOTHING POSTS. Every write lands in a field already on the page, so an
     * answer somebody has already typed is theirs to keep: see the overwrite
     * rule below, which is why each option asks whether its field is empty
     * before offering to fill it.
     *
     * THE DATE IS NEVER OFFERED, and neither is the title. Setting the date is
     * the reason somebody is filling this form in.
     * ------------------------------------------------------------------ */
    function initRequestPrefill() {
        var panel = document.querySelector('[data-uc-request-prefill]');
        var select = document.querySelector('[data-uc-request-series]');
        var dataNode = document.querySelector('[data-uc-request-prefill-data]');
        if (!panel || !select || !dataNode) { return; }

        var data;
        try {
            data = JSON.parse(dataNode.textContent || '{}');
        } catch (e) {
            return; // Without the payload there is nothing to offer.
        }

        var form = select.form || document.querySelector('form.uc-form');
        if (!form) { return; }

        var optsBox = panel.querySelector('[data-uc-prefill-opts]');
        var nameOut = panel.querySelector('[data-uc-prefill-name]');
        var applyBtn = panel.querySelector('[data-uc-prefill-apply]');
        var noneBtn = panel.querySelector('[data-uc-prefill-none]');
        var said = panel.querySelector('[data-uc-prefill-said]');
        if (!optsBox || !applyBtn) { return; }

        function field(name) { return form.querySelector('[name="' + name + '"]'); }

        function textOf(el) { return el ? String(el.value || '').trim() : ''; }

        /* The description is the one field that may be a rich text editor by
           the time this runs. Writing the textarea and telling TinyMCE, in that
           order, so the value is right whether or not an editor started. */
        function setDescription(html) {
            var area = field('description');
            if (!area) { return; }
            area.value = html;
            if (window.tinymce && area.id) {
                var ed = window.tinymce.get(area.id);
                if (ed) { ed.setContent(html); }
            }
        }

        function descriptionValue() {
            var area = field('description');
            if (!area) { return ''; }
            if (window.tinymce && area.id) {
                var ed = window.tinymce.get(area.id);
                if (ed) { return ed.getContent(); }
            }
            return area.value || '';
        }

        function stripTags(html) { return String(html).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim(); }

        function trimWords(text, n) {
            var words = String(text).split(' ');
            return words.length <= n ? text : words.slice(0, n).join(' ') + '...';
        }

        /*
         * EACH OPTION KEEPS ITS READ AND ITS WRITE TOGETHER, which is what
         * makes the "already filled" check honest: the thing that decides
         * whether a field is empty is the same thing that will write to it.
         */
        var OPTIONS = [
            {
                key: 'location', label: 'Location',
                has: function (d) { return d.location_mode !== ''; },
                preview: function (d) { return d.venue_name || d.location; },
                filled: function () {
                    var venue = field('venue');
                    return textOf(field('venue_other')) !== ''
                        || (venue && venue.value && venue.value !== '0');
                },
                write: function (d) {
                    var venue = field('venue');
                    var other = field('venue_other');
                    if ('venue' === d.location_mode && venue && d.venue) {
                        venue.value = String(d.venue);
                        venue.dispatchEvent(new Event('change', { bubbles: true }));
                    } else if (other) {
                        other.value = d.location;
                    }
                }
            },
            {
                key: 'times', label: 'Start and end time',
                has: function (d) { return d.start_time !== '' || d.end_time !== ''; },
                preview: function (d) { return d.start_time + (d.end_time ? ' to ' + d.end_time : ''); },
                filled: function () { return textOf(field('start_time')) !== '' || textOf(field('end_time')) !== ''; },
                write: function (d) {
                    var s = field('start_time');
                    var e = field('end_time');
                    if (s) { s.value = d.start_time; }
                    if (e) { e.value = d.end_time; }
                }
            },
            {
                key: 'description', label: 'Description',
                has: function (d) { return String(d.description).trim() !== ''; },
                preview: function (d) { return trimWords(stripTags(d.description), 8); },
                filled: function () { return descriptionValue().trim() !== ''; },
                write: function (d) { setDescription(d.description); }
            },
            {
                key: 'organizer', label: 'Organizer',
                has: function (d) { return d.organizers && d.organizers.length > 0; },
                preview: function (d) { return d.organizer_name; },
                filled: function () {
                    return !!form.querySelector('[name="organizer[]"]:checked');
                },
                /* ALL OF THEM (3.84.0). This took organizers[0] because the form
                   asked with a single select, so the preview said "A, B and C"
                   and then applied A on its own. The control is tick boxes now
                   and the whole set goes on, which is what the preview has been
                   promising all along. */
                write: function (d) {
                    d.organizers.forEach(function (id) {
                        var box = form.querySelector('[name="organizer[]"][value="' + id + '"]');
                        if (box) { box.checked = true; }
                    });
                }
            },
            {
                key: 'image', label: 'Picture',
                /* ONLY AN ATTACHMENT, NEVER A URL. This form's picture control
                   is radios over the calendar folder, so there is a radio to
                   check only where the series photo IS one of those pictures. A
                   series whose photo is a typed URL has nothing here to select,
                   and the "no picture" row already shows that photo and says it
                   is what will be used. */
                has: function (d) { return d.image_id > 0 && !!radioFor(d.image_id); },
                preview: function (d) { return nameFor(d.image_id); },
                filled: function () {
                    var chosen = form.querySelector('[name="image_id"]:checked');
                    return !!(chosen && chosen.value && chosen.value !== '0');
                },
                write: function (d) {
                    var radio = radioFor(d.image_id);
                    if (radio) {
                        radio.checked = true;
                        radio.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }
            },
            {
                key: 'faq', label: 'FAQ set',
                has: function (d) { return d.faq_set !== ''; },
                preview: function (d) { return d.faq_set_name; },
                filled: function () {
                    var el = field('faq_set');
                    return !!(el && el.value);
                },
                write: function (d) {
                    var el = field('faq_set');
                    if (el) {
                        el.value = String(d.faq_set);
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }
            }
        ];

        function radioFor(id) {
            return form.querySelector('[name="image_id"][value="' + String(id) + '"]');
        }

        function nameFor(id) {
            var radio = radioFor(id);
            return radio ? (radio.getAttribute('data-uc-image-name') || '') : '';
        }

        var shown = [];

        function build() {
            var d = data[String(select.value)] || null;
            shown = [];
            optsBox.innerHTML = '';

            if (!d || !select.value || '0' === String(select.value)) {
                panel.hidden = true;
                return;
            }

            OPTIONS.forEach(function (opt) {
                if (!opt.has(d)) { return; }

                var row = document.createElement('label');
                row.className = 'uc-check uc-prefill-opt';

                var box = document.createElement('input');
                box.type = 'checkbox';
                /* ALL TICKED. Somebody who pressed a button called "fill this
                   in from the last one" has already said yes; the ticks are for
                   taking one back out, not for opting each one in. */
                box.checked = true;
                row.appendChild(box);

                var text = document.createElement('span');
                text.className = 'uc-prefill-opt-text';

                var label = document.createElement('span');
                label.className = 'uc-prefill-opt-label';
                label.textContent = opt.label;
                text.appendChild(label);

                var value = document.createElement('span');
                value.className = 'uc-prefill-opt-value';
                value.textContent = opt.preview(d) || '';
                text.appendChild(value);

                /* WHAT IT WILL OVERWRITE, SAID BEFORE IT DOES IT. A field the
                   requester has already answered is one this must not take back
                   without telling them, so the row says so and stays ticked:
                   the decision is theirs and the information is the point. */
                if (opt.filled()) {
                    var warn = document.createElement('span');
                    warn.className = 'uc-prefill-opt-warn';
                    warn.textContent = 'replaces what you have typed';
                    text.appendChild(warn);
                }

                row.appendChild(text);
                optsBox.appendChild(row);
                shown.push({ opt: opt, box: box });
            });

            if (!shown.length) {
                panel.hidden = true;
                return;
            }

            if (nameOut) {
                var chosen = select.options[select.selectedIndex];
                nameOut.textContent = chosen ? chosen.textContent.trim() : '';
            }
            if (said) { said.hidden = true; }
            panel.hidden = false;
        }

        applyBtn.addEventListener('click', function () {
            var d = data[String(select.value)] || null;
            if (!d) { return; }

            var n = 0;
            shown.forEach(function (row) {
                if (!row.box.checked) { return; }
                row.opt.write(d);
                n++;
            });

            if (said) {
                said.textContent = n
                    ? (n + (1 === n ? ' field filled in.' : ' fields filled in.') + ' Check them before you send.')
                    : 'Nothing was ticked, so nothing was filled in.';
                said.hidden = false;
            }
        });

        if (noneBtn) {
            noneBtn.addEventListener('click', function () { panel.hidden = true; });
        }

        select.addEventListener('change', build);
        build();
    }

    function initRequestSeriesImage() {
        var select = document.querySelector('[data-uc-request-series]');
        var picker = document.querySelector('[data-uc-image-picker]');
        if (!select || !picker) { return; }

        var row = picker.querySelector('[data-uc-image-default]');
        var current = picker.querySelector('[data-uc-image-current]');
        if (!row || !current) { return; }

        var radio = row.querySelector('input[type="radio"]');
        var thumb = row.querySelector('.uc-image-option-thumb');
        var name = row.querySelector('.uc-image-option-name');
        if (!radio || !thumb || !name) { return; }

        var NONE = 'No picture';

        function chosenThumb() {
            var opt = select.options[select.selectedIndex];
            return opt ? (opt.getAttribute('data-uc-series-thumb') || '') : '';
        }

        function apply() {
            var src = chosenThumb();
            if (src) {
                /* backgroundImage, not a swapped <img>: the row already has one
                   element sized and bordered for a thumbnail, and replacing it
                   would mean rebuilding it again on the way back. The picture
                   is decoration here, exactly as the alt="" thumbs beside it
                   are, so it carries no name of its own. */
                thumb.style.backgroundImage = 'url("' + src.replace(/"/g, '%22') + '")';
                thumb.classList.add('uc-image-option-thumb-series');
                thumb.classList.remove('uc-image-option-blank');
                name.textContent = 'The series picture';
                radio.setAttribute('data-uc-image-thumb', src);
                radio.setAttribute('data-uc-image-name', 'The series picture');
            } else {
                thumb.style.backgroundImage = '';
                thumb.classList.remove('uc-image-option-thumb-series');
                thumb.classList.add('uc-image-option-blank');
                name.textContent = NONE;
                radio.removeAttribute('data-uc-image-thumb');
                radio.setAttribute('data-uc-image-name', NONE);
            }

            // ONLY WHEN NOTHING IS CHOSEN. This is the whole guard.
            if (radio.checked) {
                showImageChoice(current, radio);
            }
        }

        select.addEventListener('change', apply);
        // And on load, because a rejected submission comes back with the series
        // still chosen and the trigger would otherwise say "No picture chosen"
        // about an event that has one.
        apply();
    }

    /* ---------------------------------------------------------------------
     * Disclosures: keep aria-expanded in step with the <details> state.
     *
     * The disclosure works with no script at all, <details> is what opens and
     * closes it, and the chevron is rotated by CSS off the [open] attribute.
     * What a <summary> does NOT reliably expose is aria-expanded: browsers vary
     * on whether the details state reaches the accessibility tree as one, and
     * the attribute is what a screen reader announces. So it is written into
     * the markup closed, and corrected here on every toggle.
     * ------------------------------------------------------------------ */
    function initDisclosures() {
        document.querySelectorAll('details[data-uc-disclosure]').forEach(function (d) {
            var summary = d.querySelector('summary');
            if (!summary) { return; }
            function sync() { summary.setAttribute('aria-expanded', d.open ? 'true' : 'false'); }
            sync();
            d.addEventListener('toggle', sync);
        });
    }

    /* ---------------------------------------------------------------------
     * Type-to-filter over any list of choices.
     *
     * THE NOTIFY PICKER HAD THIS AND NOTHING ELSE COULD USE IT. Its filter is
     * bound inside initNotifyPicker(), scoped to that picker's root and keyed
     * on data-uc-picker-filter="people", so the team member picker would have
     * meant a second copy of the same twenty lines. This is the same behaviour
     * with the container found from the input rather than named by it: an
     * <input data-uc-filter> filters the [data-uc-filter-text] elements inside
     * the nearest [data-uc-filter-list] after it, and toggles the
     * [data-uc-filter-empty] note.
     *
     * A TICKED CHOICE IS NEVER FILTERED OUT OF SIGHT, which is the one rule
     * that matters here and the reason this is not a plain string match.
     * Losing track of somebody already chosen is how a filter turns into an
     * accidental deselection, and on this screen the choices are staged and
     * not yet saved.
     *
     * THE EMPTY NOTE RUNS ONCE ON LOAD, so the message on screen always
     * describes the list on screen, and it only ever answers a query: with the
     * box empty there is nothing to fail to match.
     * ------------------------------------------------------------------ */
    function initFilterLists() {
        document.querySelectorAll('input[data-uc-filter]').forEach(function (input) {
            // The list is the closest following one within a shared ancestor,
            // so a screen may carry several without them reaching each other.
            var scope = input.closest('[data-uc-filter-scope]') || input.parentNode.parentNode;
            var list = scope ? scope.querySelector('[data-uc-filter-list]') : null;
            if (!list) { return; }
            var note = scope.querySelector('[data-uc-filter-empty]');

            /* ONE OWNER OF `hidden`, AND THAT IS THIS FUNCTION (3.80.0).
             *
             * The image picker now has a SECOND filter over the same list: the
             * series narrowing in initImageChoice(). Two functions assigning
             * opt.hidden is two answers to "is this row on screen", and the one
             * that wins is whichever ran last, so typing in the search box
             * would have un-hidden every picture the series filter had just
             * taken away.
             *
             * So the series filter owns a MARKER and this owns the property.
             * It sets data-uc-off-series on the rows it wants gone and asks
             * this to run again; nothing else ever touches hidden on these
             * rows. The same shape as the cascade rule on the stylesheet side:
             * decide where a property is set, once, rather than racing. */
            function apply() {
                var q = input.value.replace(/\s+/g, ' ').trim().toLowerCase();
                var shown = 0;
                Array.prototype.forEach.call(
                    list.querySelectorAll('[data-uc-filter-text]'),
                    function (opt) {
                        var hay = opt.getAttribute('data-uc-filter-text') || '';
                        var box = opt.querySelector('input[type="checkbox"]');
                        /* Two markers, one owner (3.110.3): the series filter's
                         * and the active-only tick's. */
                        var off = opt.hasAttribute('data-uc-off-series') || opt.hasAttribute('data-uc-off-active');
                        var keep = !off && (!q || hay.indexOf(q) !== -1 || (box && box.checked));
                        opt.hidden = !keep;
                        if (keep) { shown++; }
                    }
                );
                /* Only about the SEARCH. A list emptied by the series filter is
                 * a different sentence, said by the series filter's own note,
                 * and two notes at once would be the screen telling somebody
                 * off twice for one thing. */
                if (note) { note.hidden = (shown !== 0 || q === ''); }
            }

            input.addEventListener('input', apply);
            /* The series filter's way of asking for a re-run without reaching
             * into this closure. */
            scope.addEventListener('uc:refilter', apply);
            // Escape clears the filter before the browser closes the <details>
            // out from under somebody mid-search.
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && input.value !== '') {
                    e.preventDefault();
                    e.stopPropagation();
                    input.value = '';
                    apply();
                }
            });
            apply();
        });
    }

    /* ---------------------------------------------------------------------
     * NO ENTRANCE CODE IN THIS FILE. It moved to an inline script in
     * SFAF_Portal::head() in 3.17.0, and the move is the fix rather than a
     * tidy-up: from here it could only ever run on DOMContentLoaded, which is
     * after the first paint, so the page drew itself complete and only then
     * dropped to opacity 0 to fade back in. It was also the last call in this
     * list, where any earlier initialiser throwing would have removed it in
     * silence. In the head it lands before anything is painted, and the
     * animation itself is pure CSS afterwards.
     * ------------------------------------------------------------------ */

    /* ---------------------------------------------------------------------
     * Help disclosures: a "?" beside a label opening a paragraph.
     *
     * THE REGION IS VISIBLE UNTIL THIS RUNS, and that is the whole no-script
     * story: with the file missing, every explanation is simply on the page as
     * it used to be. Nothing is ever hidden behind a control that cannot open.
     *
     * A BUTTON, NOT A HOVER. Hover cannot be produced by a touch screen or by a
     * keyboard, and `title` is announced inconsistently and cannot hold a
     * sentence worth reading. This is the plain disclosure pattern: click, tap,
     * Enter and Space all work because they are what a <button> already does,
     * and aria-expanded says which way it is.
     * ------------------------------------------------------------------- */
    function initHelpToggles() {
        document.querySelectorAll('[data-uc-help-toggle]').forEach(function (btn) {
            var id = btn.getAttribute('aria-controls');
            var body = id ? document.getElementById(id) : null;
            if (!body) {
                return; // leave the paragraph where it is rather than orphan it
            }

            body.hidden = true;
            btn.setAttribute('aria-expanded', 'false');

            btn.addEventListener('click', function () {
                var open = btn.getAttribute('aria-expanded') === 'true';
                btn.setAttribute('aria-expanded', open ? 'false' : 'true');
                body.hidden = open;
            });

            // Escape closes it without moving focus somewhere unexpected, and
            // stops there rather than reaching whatever else listens for it.
            btn.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') {
                    e.stopPropagation();
                    btn.setAttribute('aria-expanded', 'false');
                    body.hidden = true;
                }
            });
        });
    }

    /* ---------------------------------------------------------------------
     * Categories as chips.
     *
     * THE CHECKBOXES ARE STILL THE FORM. Every one of them is rendered by the
     * server, every one of them posts, and with this function deleted the
     * control is the checkbox list it has always been. What happens here is
     * that the list is folded away behind an "Add category" button and the
     * ticked ones are mirrored as removable chips, because that is what a
     * category looks like on a card, on the event page and in the filter bar,
     * and the editor was the one place it did not.
     *
     * NOTHING IS STORED TWICE. A chip has no state: it is drawn from the
     * checkbox and its × unticks the checkbox. There is no second list to fall
     * out of step with the first.
     * ------------------------------------------------------------------- */
    /**
     * ALSO SHOW THIS EVENT IN SERIES (3.143.0). The event's own series cannot
     * be one of its extra ones: its checkbox is hidden and unticked whenever
     * the Series select names it, before the chips are drawn and on every
     * change after. The save drops it too.
     */
    function initAlsoSeries() {
        var root = document.querySelector('[data-uc-also-series]');
        var select = document.querySelector('[data-uc-series-select]');
        if (!root || !select) {
            return;
        }
        function sync() {
            var own = String(select.value);
            root.querySelectorAll('input[name="also_series[]"]').forEach(function (box) {
                var label = box.closest('label');
                var mine = (box.value === own);
                if (label) { label.hidden = mine; }
                if (mine && box.checked) {
                    box.checked = false;
                    box.dispatchEvent(new Event('change'));
                }
            });
        }
        select.addEventListener('change', sync);
        sync();
    }

    function initCategoryChips() {
        document.querySelectorAll('[data-uc-chips]').forEach(function (root) {
            var source = root.querySelector('[data-uc-chips-source]');
            var list = root.querySelector('[data-uc-chips-list]');
            var empty = root.querySelector('[data-uc-chips-empty]');
            var addWrap = root.querySelector('[data-uc-chips-add]');
            var toggle = root.querySelector('[data-uc-chips-toggle]');
            if (!source || !list || !addWrap || !toggle) {
                return;
            }

            var boxes = Array.prototype.slice.call(source.querySelectorAll('input[type="checkbox"]'));
            if (!boxes.length) {
                return;
            }

            function labelOf(box) {
                var label = box.closest ? box.closest('label') : null;
                return (label && label.getAttribute('data-uc-chip-label')) || (label ? label.textContent.trim() : '');
            }

            function draw() {
                list.innerHTML = '';
                var chosen = 0;

                boxes.forEach(function (box) {
                    if (!box.checked) {
                        return;
                    }
                    chosen++;
                    var chip = document.createElement('span');
                    chip.className = 'uc-chip';
                    var color = box.getAttribute('data-uc-chip-color');
                    if (color) {
                        chip.style.setProperty('--chip-color', color);
                    }

                    var text = document.createElement('span');
                    text.className = 'uc-chip-text';
                    text.textContent = labelOf(box);
                    chip.appendChild(text);

                    // A chip is only removable while the field is editable. On
                    // an imported event whose categories a platform owns, the
                    // checkbox is disabled and the chip is a label.
                    //
                    // The `uc-inert` half of this test went with the pencils in
                    // 3.23.0: that class was how the scope lock made a checkbox
                    // unusable, since a checkbox has no readonly. Nothing sets
                    // it now, so `disabled` is the whole question again.
                    if (!box.disabled) {
                        var kill = document.createElement('button');
                        kill.type = 'button';
                        kill.className = 'uc-chip-remove';
                        kill.setAttribute('aria-label', 'Remove ' + labelOf(box));
                        kill.innerHTML = '&times;';
                        kill.addEventListener('click', function () {
                            box.checked = false;
                            draw();
                            toggle.focus();
                        });
                        chip.appendChild(kill);
                    }

                    list.appendChild(chip);
                });

                list.hidden = (chosen === 0);
                if (empty) { empty.hidden = (chosen !== 0); }
            }

            boxes.forEach(function (box) {
                box.addEventListener('change', draw);
            });

            toggle.addEventListener('click', function () {
                var open = source.hasAttribute('hidden');
                if (open) {
                    source.removeAttribute('hidden');
                } else {
                    source.setAttribute('hidden', 'hidden');
                }
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });

            // Only now that the button works is the list allowed to fold away.
            source.setAttribute('hidden', 'hidden');
            source.classList.add('uc-chips-source');
            addWrap.removeAttribute('hidden');
            root.classList.add('uc-chips-on');
            draw();
        });
    }

    /* ---------------------------------------------------------------------
     * Location: a venue, or somewhere one-off.
     *
     * Both panels are server-rendered and both submit; the radio decides which
     * one the save believes. All this does is hide the one that is not chosen,
     * so with scripting off the screen shows two controls and a choice rather
     * than nothing.
     * ------------------------------------------------------------------- */
    /* ---------------------------------------------------------------------
     * A HYBRID EVENT ALWAYS TAKES RSVPS (3.97.2)
     *
     * The format question, in person or online, is asked on the registration
     * form and nowhere else, so an event with registrations switched off has
     * no way for anybody to answer it, and the two capacities are limits on a
     * question nobody is ever asked.
     *
     * SO BOTH TICKS GO ON AND LOCK while hybrid is ticked, and BOTH COME BACK
     * when it is unticked. What comes back is the stored value rather than a
     * default: only the disabled attribute moves on the way out, so somebody
     * who had registrations off before trying hybrid still has them off after
     * changing their mind.
     *
     * IT IS NOT WHAT MAKES IT TRUE. The save asks the stored format and writes
     * the value either way, so with scripting off, or with the attribute
     * removed by hand, nothing about what is saved changes. This only keeps the
     * screen honest, which is the arrangement initCalendarTick() documents one
     * control along.
     *
     * AND IT MUST NOT UNLOCK WHAT THE THIRD-PARTY RULE LOCKED. An imported
     * event's Accept RSVPs is rendered off and disabled by the server and can
     * never be hybrid, so a box that is already disabled AND unticked is left
     * exactly as it is.
     * ------------------------------------------------------------------ */
    function applyHybridRsvpLock(isHybrid) {
        var accept = document.querySelector('[data-uc-rsvp-accept-check]');
        var show   = document.querySelector('[data-uc-rsvp-show-check]');
        var note   = document.querySelector('[data-uc-rsvp-hybrid-note]');
        var shown  = document.querySelector('[data-uc-rsvp-hybrid-show-note]');
        var plain  = document.querySelector('[data-uc-rsvp-show-note]');

        var pairs = [[accept, note], [show, shown]];
        for (var i = 0; i < pairs.length; i++) {
            var label = pairs[i][0];
            var hint  = pairs[i][1];
            if (!label) { continue; }
            var box = label.querySelector('input');
            if (!box) { continue; }
            if (box.disabled && !box.checked && !isHybrid) { continue; }
            /* THE VALUE IT ARRIVED WITH IS REMEMBERED, ONCE, AND GIVEN BACK.
             *
             * Setting checked on the way in and only moving `disabled` on the
             * way out leaves the box TICKED: somebody whose event took no
             * registrations, who tried hybrid and changed their mind, was left
             * with a registration form they never asked for, and the save
             * writes whatever the box says once hybrid is gone.
             *
             * WRITTEN ONCE, on the first lock. apply() runs on every change of
             * either tick, so storing it unconditionally would overwrite the
             * real answer with `true` the second time hybrid was seen ticked. */
            if (isHybrid) {
                if (null === box.getAttribute('data-uc-was-checked')) {
                    box.setAttribute('data-uc-was-checked', box.checked ? '1' : '0');
                }
                box.checked = true;
            } else if (null !== box.getAttribute('data-uc-was-checked')) {
                box.checked = ('1' === box.getAttribute('data-uc-was-checked'));
                box.removeAttribute('data-uc-was-checked');
            }
            box.disabled = isHybrid;
            label.classList.toggle('uc-check-locked', isHybrid);
            if (hint) { hint.hidden = !isHybrid; }
        }

        /* THE RSVP CARD'S CHOICE (3.113.3) LOCKS THE SAME WAY: hybrid takes
         * No RSVP away and moves it to RSVP Here, and unticking hybrid gives
         * back the choice it arrived with. */
        var none = document.querySelector('[data-uc-reg-choice] input[name="reg_choice"][value="none"]');
        var hereOpt = document.querySelector('[data-uc-reg-choice] input[name="reg_choice"][value="here"]');
        var choiceNote = document.querySelector('[data-uc-reg-choice] [data-uc-rsvp-hybrid-note]');
        if (none && hereOpt) {
            if (isHybrid) {
                if (null === none.getAttribute('data-uc-was-checked')) {
                    none.setAttribute('data-uc-was-checked', none.checked ? '1' : '0');
                }
                if (none.checked) { hereOpt.checked = true; }
            } else if (null !== none.getAttribute('data-uc-was-checked')) {
                if ('1' === none.getAttribute('data-uc-was-checked') && hereOpt.checked) { none.checked = true; }
                none.removeAttribute('data-uc-was-checked');
            }
            none.disabled = isHybrid;
            if (choiceNote) { choiceNote.hidden = !isHybrid; }
            var choiceBox = none.closest('[data-uc-reg-choice]');
            if (choiceBox) { choiceBox.dispatchEvent(new Event('uc-reg-apply')); }
        }

        /* Two causes, two sentences, and only one of them may be on screen. */
        if (plain && isHybrid) { plain.hidden = true; }

        /* The tick may just have been set without a change event. */
        applyRegistrationBody();
    }

    /* ---------------------------------------------------------------------
     * THE REGISTRATION CARD IS THE TICK AND NOTHING ELSE UNTIL IT IS TICKED
     * (3.107.0).
     *
     * Everything under Accept RSVPs, Email required, Capacity and the
     * questions, is in the markup and visible, and only this hides it, so with
     * no script every control still shows and still posts. A hidden control
     * still posts too, so unticking never clears a capacity or a question.
     *
     * ASKED FROM TWO PLACES: the tick's own change, and applyHybridRsvpLock(),
     * which sets the tick on a hybrid event without firing change.
     * ------------------------------------------------------------------ */
    function applyRegistrationBody() {
        var root = document.querySelector('[data-uc-registration]');
        if (!root) { return; }
        var body = root.querySelector('[data-uc-registration-body]');
        var box = root.querySelector('[data-uc-rsvp-accept-check] input[type="checkbox"]');
        if (!body || !box) { return; }
        body.hidden = !box.checked;
    }
    function initRegistration() {
        var root = document.querySelector('[data-uc-registration]');
        if (!root) { return; }
        var box = root.querySelector('[data-uc-rsvp-accept-check] input[type="checkbox"]');
        if (box) { box.addEventListener('change', applyRegistrationBody); }
        applyRegistrationBody();
    }
    /* EMAIL REQUIRED IS ON AND LOCKED FOR AN ONLINE EVENT (3.106.0), the
     * arrangement applyHybridRsvpLock() uses: the value it arrived with is kept
     * and given back when Online is unticked. The save writes it on either way. */
    function applyEmailRequiredLock(isOnline) {
        var label = document.querySelector('[data-uc-email-required-check]');
        var box = label ? label.querySelector('input') : null;
        if (!box) { return; }
        if (isOnline) {
            if (null === box.getAttribute('data-uc-was-checked')) {
                box.setAttribute('data-uc-was-checked', box.checked ? '1' : '0');
            }
            box.checked = true;
        } else if (null !== box.getAttribute('data-uc-was-checked')) {
            box.checked = ('1' === box.getAttribute('data-uc-was-checked'));
            box.removeAttribute('data-uc-was-checked');
        }
        box.disabled = isOnline;
        label.classList.toggle('uc-check-locked', isOnline);
    }
    function initLocationPicker() {
        document.querySelectorAll('[data-uc-location]').forEach(function (root) {
            var modes = Array.prototype.slice.call(root.querySelectorAll('[data-uc-location-mode]'));

            /* Online, and the venue/address half it replaces. Both are
             * server-rendered and both submit; the SAVE prefers the tick, so
             * this only hides the half that does not apply. An imported event
             * has neither control and drops out here. */
            var online = root.querySelector('[data-uc-online-toggle]');
            var hybrid = root.querySelector('[data-uc-hybrid-toggle]');
            var place  = root.querySelector('[data-uc-location-place]');
            var panel  = root.querySelector('[data-uc-online-panel]');
            var onlineCap = document.querySelector('[data-uc-online-capacity]');
            var capLabel  = document.querySelector('[data-uc-capacity-label]');
            var capInPer  = document.querySelector('[data-uc-capacity-in-person]');

            if (!modes.length && !online) {
                return;
            }

            /* HYBRID IS ONLINE AND IN PERSON, WHICH IS WHY IT SHOWS BOTH HALVES.
             *
             *     online only   the meeting link, no venue and no address
             *     hybrid        the meeting link AND the venue and address,
             *                   with the online capacity beside the link
             *     neither       the venue and address
             *
             * AND THE TWO TICKS ARE EXCLUSIVE. They cannot both be true: an
             * event is in person, online, or hybrid. Ticking one clears the
             * other here, and save_event_from_post() folds a posted pair the
             * same way with hybrid winning, so a form sent with the script
             * blocked cannot store a state mode() would have to invent an
             * answer for. */
            function exclusive(changed) {
                if (!online || !hybrid) { return; }
                if (changed === online && online.checked) { hybrid.checked = false; }
                if (changed === hybrid && hybrid.checked) { online.checked = false; }
            }

            /* THE LINK GOES OUT BY DEFAULT (3.98.0).
             *
             * A meeting link nobody is sent is the one shape of this feature
             * that helps nobody, and it was what an event switched to online
             * started in: the organizer entered a link, saved, and the
             * confirmation still said one would be sent before the event.
             *
             * ON THE TRANSITION, NOT ON THE STATE. This fires only when a
             * format tick goes from off to ON, so somebody who unticks a
             * delivery box while online stays ticked keeps it unticked: apply()
             * runs on every change and a rule written against the state would
             * re-tick it under their hands. Switching the format off and on
             * again is a fresh decision and does set them again.
             *
             * THE SERVER HAS THE OTHER HALF, a new event rendering both ticked,
             * so this is not what makes the default true and a blocked script
             * loses nothing on the case that matters most. */
            var wasOnAFormat = !!((online && online.checked) || (hybrid && hybrid.checked));
            function defaultDeliveries() {
                var nowOn = !!((online && online.checked) || (hybrid && hybrid.checked));
                if (nowOn && !wasOnAFormat) {
                    Array.prototype.forEach.call(
                        document.querySelectorAll('input[name="meeting_send[]"]'),
                        function (box) { box.checked = true; }
                    );
                }
                wasOnAFormat = nowOn;
            }

            function apply() {
                var isHybrid = !!(hybrid && hybrid.checked);
                var isOnline = !!(online && online.checked);

                /* The link panel belongs to both formats that have a link. */
                if (panel) { panel.hidden = !(isOnline || isHybrid); }
                /* The place is hidden only by a PURELY online event. */
                if (place) { place.hidden = isOnline && !isHybrid; }
                /* The online capacity is a hybrid control: a non-hybrid event's
                 * single limit is the box under the address. */
                /* CAPACITY IS ONE ROW, AND HYBRID IS WHAT PUTS TWO BOXES IN IT
                 * (3.98.0). With one box the row label "Capacity" is the whole
                 * name, so the format names appear only when there are two of
                 * them to tell apart. The in-person input's accessible name
                 * moves with them: a visible label that comes and goes is no
                 * use to somebody who is not looking at it. */
                if (onlineCap) { onlineCap.hidden = !isHybrid; }
                if (capLabel)  { capLabel.hidden  = !isHybrid; }
                if (capInPer)  { capInPer.setAttribute('aria-label', isHybrid ? 'Capacity, in person' : 'Capacity'); }

                var chosen = 'custom';
                modes.forEach(function (m) { if (m.checked) { chosen = m.value; } });
                Array.prototype.forEach.call(root.querySelectorAll('[data-uc-location-panel]'), function (p) {
                    p.hidden = (p.getAttribute('data-uc-location-panel') !== chosen);
                });

                applyHybridRsvpLock(isHybrid);
                applyEmailRequiredLock(isOnline && !isHybrid);
            }

            modes.forEach(function (m) { m.addEventListener('change', apply); });
            if (online) {
                online.addEventListener('change', function () { exclusive(online); defaultDeliveries(); apply(); });
            }
            if (hybrid) {
                hybrid.addEventListener('change', function () { exclusive(hybrid); defaultDeliveries(); apply(); });
            }
            root.classList.add('uc-location-on');
            apply();
        });
    }

    /* ---------------------------------------------------------------------
     * The events list search, as you type.
     *
     * IT USED TO SUBMIT THE FORM, AND THAT IS WHAT WAS DROPPING LETTERS
     * (3.74.0).
     *
     * The complaint was that the box fights the person typing. It was already
     * debounced at 300ms, so "it searches on every keystroke" was not the
     * cause; what it did after the debounce was NAVIGATE. A submit tears down
     * the document, so every letter typed between the request going out and
     * the new page arriving went into a page that no longer exists, and
     * `data-uc-refocus` then put the caret back at the end of whatever the
     * SERVER thought the term was. On a 259-row list over a slow connection
     * that is a word and a half gone, and a longer debounce would not have
     * fixed any of it. Both halves of the complaint were the same half.
     *
     * SO IT DOES NOT NAVIGATE ANY MORE. It fetches the same URL it used to
     * submit to, takes the results region out of the response, and swaps that
     * one element. The input is never touched, so there is no focus to
     * restore, no caret to put back, and nothing typed mid-flight is lost.
     *
     * THE URL STILL SAYS WHAT IS BEING SEARCHED. history.replaceState(), so
     * the address bar is shareable and a reload lands on the same list.
     * REPLACE rather than push: one history entry per keystroke would make the
     * back button walk backwards through a word.
     *
     * A STALE ANSWER IS DISCARDED, not rendered. Each fetch takes a sequence
     * number and only the newest one may write, or a slow response for "co"
     * would land on top of the results for "coffee".
     *
     * AND IT FALLS BACK TO THE PAGE LOAD IT REPLACED. No fetch, no DOMParser,
     * no results region in the answer, or a request that failed: the form is
     * submitted, which is exactly what this did before and still what happens
     * with no script at all. `data-uc-refocus` stays for that path and for the
     * Filter button.
     * ------------------------------------------------------------------- */
    function initLiveSearch() {
        var refocus = document.querySelector('[data-uc-refocus]');
        if (refocus) {
            refocus.focus();
            var end = refocus.value.length;
            try { refocus.setSelectionRange(end, end); } catch (err) { /* not all inputs allow it */ }
        }

        document.querySelectorAll('[data-uc-live-search]').forEach(function (form) {
            var input = form.querySelector('[data-uc-live-search-input]');
            if (!input) {
                return;
            }
            var timer = null;
            var last = input.value;
            var seq = 0;

            /* The results region, which is the only thing on the page a search
             * changes. Looked up per search rather than held, because the swap
             * below replaces what is inside it. */
            function region() {
                return document.querySelector('[data-uc-live-search-results]');
            }

            /* What this did before, kept as the fallback and as the no-script
             * path's behaviour. */
            function navigate() {
                form.classList.add('uc-searching');
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }

            function urlNow() {
                var base = form.getAttribute('action') || window.location.pathname;
                var query = new URLSearchParams(new FormData(form)).toString();
                return base + (base.indexOf('?') >= 0 ? '&' : '?') + query;
            }

            function go() {
                if (input.value === last) {
                    return; // nothing changed: a stray keyup, or arrow keys
                }
                last = input.value;

                var target = region();
                if (!target || !window.fetch || !window.DOMParser || !window.URLSearchParams
                    || !window.history || !window.history.replaceState) {
                    navigate();
                    return;
                }

                var url = urlNow();
                var mine = ++seq;
                form.classList.add('uc-searching');

                window.fetch(url, { credentials: 'same-origin' }).then(function (res) {
                    if (!res.ok) { throw new Error('HTTP ' + res.status); }
                    return res.text();
                }).then(function (html) {
                    if (mine !== seq) {
                        return; // a later keystroke has already answered
                    }
                    var fresh = new DOMParser()
                        .parseFromString(html, 'text/html')
                        .querySelector('[data-uc-live-search-results]');
                    if (!fresh) { throw new Error('no results region in the answer'); }

                    target.innerHTML = fresh.innerHTML;
                    window.history.replaceState({}, '', url);
                    form.classList.remove('uc-searching');

                    /* THE CONTROLS INSIDE THE REGION ARE NEW ELEMENTS, and
                     * both of these bind per element rather than delegating.
                     * Without this the tick boxes and the Remove confirmation
                     * would be dead on every row after the first search, which
                     * is a worse fault than the one being fixed. Both are
                     * idempotent, so the controls outside the region that were
                     * already bound are left alone. */
                    run('tickPickers', initTickPickers);
        run('descImages', initDescImages);
                    run('confirmButtons', initConfirmButtons);
                }).catch(function () {
                    if (mine !== seq) { return; }
                    navigate();
                });
            }

            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(go, 300);
            });
            // Enter should search now rather than wait out the debounce, and
            // should not double-submit afterwards.
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    clearTimeout(timer);
                }
            });
        });
    }

    /**
     * Slow actions that need to say they are working.
     *
     * "Fetch updates" is several seconds of remote HTTP. As a plain form POST
     * it gave no sign it had started, so people pressed it again; and when it
     * failed the browser showed an error page or nothing at all, with no way
     * back to the screen they were on.
     *
     * The form is taken over here rather than replaced: the markup still posts
     * normally without JavaScript, and the server still stores its report in
     * the same transient the redirect target reads either way. What this adds
     * is a disabled button with a spinner while it runs, a real navigation on
     * success, and a visible message with the button restored on failure.
     */
    function initAsyncActions() {
        document.querySelectorAll('form[data-uc-async]').forEach(function (form) {
            var url = form.getAttribute('data-uc-ajax');
            var action = form.getAttribute('data-uc-action');
            var nonce = form.getAttribute('data-uc-ajax-nonce');
            if (!url || !action || !nonce || !window.fetch) {
                return; // leave the plain POST in place
            }
            var button = form.querySelector('button[type="submit"], button:not([type])');
            if (!button) {
                return;
            }
            var busyText = form.getAttribute('data-uc-busy') || 'Working…';

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (button.disabled) {
                    return;
                }
                var restore = button.innerHTML;
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.innerHTML = '<span class="uc-spinner" aria-hidden="true"></span>' + busyText;
                clearActionError(form);

                var body = new URLSearchParams();
                body.append('action', action);
                body.append('nonce', nonce);

                function fail(message) {
                    // Never silently put the button back: a restored button
                    // with nothing said reads as "nothing happened", which is
                    // exactly the wrong conclusion.
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                    button.innerHTML = restore;
                    showActionError(form, message);
                }

                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString()
                }).then(function (res) {
                    return res.json().catch(function () {
                        throw new Error('The server replied with something unreadable (HTTP ' + res.status + ').');
                    });
                }).then(function (json) {
                    if (json && json.success && json.data && json.data.redirect) {
                        window.location.href = json.data.redirect;
                        return;
                    }
                    var msg = (json && json.data && json.data.message)
                        ? json.data.message
                        : 'That did not complete, and the server did not say why.';
                    fail(msg);
                }).catch(function (err) {
                    fail((err && err.message) ? err.message : 'The request could not be completed. Check your connection and try again.');
                });
            });
        });
    }

    function showActionError(form, message) {
        var node = form.parentNode.querySelector('.uc-action-error[data-uc-for-form="1"]');
        if (!node) {
            node = document.createElement('p');
            node.className = 'uc-action-error';
            node.setAttribute('data-uc-for-form', '1');
            node.setAttribute('role', 'alert');
            form.parentNode.appendChild(node);
        }
        node.textContent = message;
    }

    function clearActionError(form) {
        var node = form.parentNode.querySelector('.uc-action-error[data-uc-for-form="1"]');
        if (node) {
            node.remove();
        }
    }

    /* ---------------------------------------------------------------------
     * THE FEATURED IMAGE, ONE BLOCK AND ONE STATE (3.108.1)
     *
     * The event editor's picture is a preview with a pill on it saying where
     * the picture comes from, Remove on its corner while the picture is the
     * event's own, and "Choose a picture" under it naming the picture.
     *
     *   event    a picture chosen in the picker, or one the event holds only
     *            as a stored URL, which stays until Remove
     *   series   nothing of its own, and the series in the dropdown has a
     *            picture: that picture, named
     *   none     neither: the empty tile and "Placeholder"
     *
     * REMOVE chooses "The series picture" row and enables the hidden
     * reset_series_image, so the save clears the thumbnail and any stored URL.
     * Choosing a picture disables it again. The pill's words are the server's,
     * carried on the pill. A block the server drew for an imported picture
     * ("From source", "Synced") is left as drawn until somebody chooses.
     * ------------------------------------------------------------------ */
    /* THE PICTURE RULE, IN THE BROWSER (3.110.3), so a wrong file is refused
     * the moment it is chosen. The numbers, the types and the sentence are the
     * server's, read off the input; SFAF_Uploads::inspect() still decides at
     * Save. done(ok, message, objectUrl). */
    function checkPictureFile(file, input, done) {
        var w = parseInt(input.getAttribute('data-uc-rule-width'), 10);
        var h = parseInt(input.getAttribute('data-uc-rule-height'), 10);
        var max = parseInt(input.getAttribute('data-uc-rule-bytes'), 10);
        var msg = input.getAttribute('data-uc-rule-message') || '';
        var types = (input.getAttribute('accept') || '').split(',');
        if (!file || types.indexOf(file.type) === -1 || !(file.size > 0) || file.size > max || !window.URL || !URL.createObjectURL) {
            done(false, msg, '');
            return;
        }
        var url = URL.createObjectURL(file);
        var im = new Image();
        im.onload = function () {
            var ok = (im.naturalWidth === w && im.naturalHeight === h);
            if (!ok) { URL.revokeObjectURL(url); }
            done(ok, ok ? '' : msg, ok ? url : '');
        };
        im.onerror = function () {
            URL.revokeObjectURL(url);
            done(false, msg, '');
        };
        im.src = url;
    }

    function initImageBlock() {
        document.querySelectorAll('[data-uc-image-block]').forEach(function (block) {
            var preview = block.querySelector('[data-uc-image-preview]');
            var img = block.querySelector('[data-uc-image-preview-img]');
            var pill = block.querySelector('[data-uc-img-source-tag]');
            var remove = block.querySelector('[data-uc-image-remove]');
            var reset = block.querySelector('[data-uc-image-reset]');
            var picker = block.querySelector('[data-uc-image-picker]');
            var current = picker ? picker.querySelector('[data-uc-image-current]') : null;
            if (!preview || !img || !pill || !reset || !picker) { return; }

            var field = block.closest('.uc-image-field') || block;
            var form = block.closest('form');
            var seriesSelect = (form && form.querySelector('[data-uc-series-select]')) || document.querySelector('[data-uc-series-select]');
            var pics = {};
            try { pics = JSON.parse(block.getAttribute('data-uc-series-pictures') || '{}') || {}; } catch (e) { pics = {}; }

            var start = block.getAttribute('data-uc-image-start') || 'none';
            var known = (start === 'event' || start === 'series' || start === 'none');
            var keptSrc = start === 'event' ? (img.getAttribute('src') || '') : '';
            var keptName = start === 'event' ? (block.getAttribute('data-uc-image-start-name') || '') : '';

            function chosen() {
                var r = picker.querySelector('[data-uc-image-option]:checked');
                return (r && r.value !== '0') ? r : null;
            }
            /* A stored picture that is not a row in the picker (a URL, or a
               picture outside the folder) is the event's own until Remove. */
            var kept = start === 'event' && !chosen();

            /* "+ Upload a picture for this event" (3.110.3). A file that passes
               the rule is the event's picture until a row or Remove replaces
               it; the file itself goes up with Save. */
            var upload = block.querySelector('[data-uc-event-upload]');
            var upErr = block.querySelector('[data-uc-event-upload-error]');
            var upSrc = '', upName = '';
            function clearUpload() {
                if (upSrc && window.URL && URL.revokeObjectURL) { URL.revokeObjectURL(upSrc); }
                upSrc = ''; upName = '';
                if (upload) { upload.value = ''; }
            }
            function sayUpload(text) {
                if (!upErr) { return; }
                upErr.textContent = text || '';
                upErr.hidden = !text;
            }

            function seriesId() {
                return seriesSelect ? String(seriesSelect.value) : String(field.getAttribute('data-uc-media-series') || '0');
            }
            function nameIt(text) {
                if (!current) { return; }
                current.textContent = '';
                var span = document.createElement('span');
                span.className = 'uc-image-current-name';
                span.textContent = text || 'No picture chosen';
                current.appendChild(span);
            }

            function render() {
                var r = chosen(), state, src = '', name = '';
                if (upSrc) {
                    state = 'event'; src = upSrc; name = upName;
                } else if (r) {
                    state = 'event';
                    src = r.getAttribute('data-uc-image-full') || r.getAttribute('data-uc-image-thumb') || '';
                } else if (kept) {
                    state = 'event'; src = keptSrc; name = keptName;
                } else if (pics[seriesId()] && pics[seriesId()].src) {
                    state = 'series'; src = pics[seriesId()].src; name = pics[seriesId()].name;
                } else {
                    state = 'none';
                }
                if (src) { img.src = src; img.hidden = false; } else { img.removeAttribute('src'); img.hidden = true; }
                preview.classList.toggle('uc-image-preview-empty', !src);
                pill.textContent = pill.getAttribute(
                    state === 'event' ? 'data-uc-img-source-own' : (state === 'series' ? 'data-uc-img-source-series' : 'data-uc-img-source-none')
                ) || pill.textContent;
                block.setAttribute('data-uc-image-state', state);
                if (remove) { remove.hidden = (state !== 'event'); }
                if (!r || upSrc) { nameIt(name); } else { nameIt(r.getAttribute('data-uc-image-name') || ''); }
            }

            picker.addEventListener('change', function (e) {
                var t = e.target;
                if (!t || !t.hasAttribute || !t.hasAttribute('data-uc-image-option') || !t.checked) { return; }
                known = true;
                kept = false;
                clearUpload();
                sayUpload('');
                reset.disabled = (t.value !== '0');
                render();
            });

            if (upload) {
                upload.addEventListener('change', function () {
                    var file = upload.files && upload.files[0];
                    sayUpload('');
                    if (!file) { return; }
                    checkPictureFile(file, upload, function (ok, msg, url) {
                        if (!ok) {
                            clearUpload();
                            sayUpload(msg);
                            render();
                            return;
                        }
                        if (upSrc && URL.revokeObjectURL) { URL.revokeObjectURL(upSrc); }
                        upSrc = url;
                        upName = file.name;
                        /* The chosen row stays chosen: the file wins at Save,
                           and a file refused after this one gives the row back. */
                        known = true;
                        reset.disabled = true;
                        render();
                    });
                });
            }

            if (remove) {
                remove.addEventListener('click', function () {
                    var none = picker.querySelector('[data-uc-image-option][value="0"]');
                    known = true;
                    kept = false;
                    clearUpload();
                    reset.disabled = false;
                    if (none) {
                        none.checked = true;
                        none.dispatchEvent(new Event('change', { bubbles: true }));
                    } else {
                        render();
                    }
                    var summary = picker.querySelector('summary');
                    if (summary) { summary.focus(); }
                });
            }

            if (seriesSelect) {
                seriesSelect.addEventListener('change', function () { if (known) { render(); } });
            }

            block.setAttribute('data-uc-image-state', start);
            if (known) { render(); }
        });
    }

    /* Mobile sidebar toggle */
    function initSidebar() {
        var btn = document.getElementById('uc-menu-btn');
        var sidebar = document.getElementById('uc-sidebar');
        if (!btn || !sidebar) {
            return;
        }
        btn.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });
        document.addEventListener('click', function (e) {
            if (window.innerWidth <= 720 && sidebar.classList.contains('open') &&
                !sidebar.contains(e.target) && e.target !== btn) {
                sidebar.classList.remove('open');
            }
        });
    }

    /* Settings repeater rows (GoFundMe / Pardot campaigns) */
    function initRepeaters() {
        document.querySelectorAll('.uc-repeater').forEach(function (rep) {
            var rows = rep.querySelector('.uc-repeater-rows');
            var tpl = rep.querySelector('.uc-repeater-tpl');
            var addBtn = rep.querySelector('.uc-repeater-add');
            // Start the index above any server-rendered rows.
            var counter = rows ? rows.querySelectorAll('.uc-repeater-row').length : 0;

            /* HOW MANY ROWS THIS REPEATER ALLOWS, or 0 for no ceiling, which
               is every repeater that had one before this attribute existed.
               The number is written by the renderer that owns the control, so
               the browser cannot offer a row the server would refuse. */
            var max = parseInt(rep.getAttribute('data-repeater-max') || '0', 10);
            if (!(max > 0)) { max = 0; }

            if (addBtn && tpl && rows) {
                addBtn.addEventListener('click', function () {
                    var html = tpl.innerHTML.replace(/__I__/g, 'new-' + counter);
                    counter++;
                    var wrap = document.createElement('div');
                    wrap.innerHTML = html.trim();
                    var node = wrap.firstChild;
                    rows.appendChild(node);
                    /* AT THE CAP THE BUTTON GOES, rather than being disabled.
                       A disabled control is still something to read and wonder
                       about; one that is not there is answered. Nothing here
                       removes a row, so it has no reason to come back. */
                    if (max && rows.querySelectorAll('.uc-repeater-row').length >= max) {
                        addBtn.remove();
                    }
                });
            }

            rep.addEventListener('click', function (e) {
                /* closest(), not classList on the target. The remove control is
                   a labelled button now rather than a bare x, and a click can
                   land on something inside it. */
                var btn = e.target.closest ? e.target.closest('.uc-repeater-remove') : null;
                if (!btn || !rep.contains(btn)) { return; }
                e.preventDefault();
                var row = btn.closest('.uc-repeater-row');
                if (!row) { return; }
                if (!confirmRemoval(row)) { return; }
                row.remove();
            });
        });
    }

    /**
     * May this row go without asking?
     *
     * AN EMPTY ROW GOES SILENTLY; A ROW WITH ANYTHING IN IT ASKS FIRST.
     * Adding four rows and removing three is ordinary editing and must not cost
     * three dialogs. But somebody who has typed a question and not yet written
     * the answer has still done work, so EITHER field holding content is enough
     * to make this ask: the test is "is there anything here", not "is this row
     * finished".
     *
     * THERE IS NO UNDO AND NOTHING WARNS ABOUT UNSAVED WORK anywhere in
     * caladmin, so a mis-pressed remove on a written row is gone for good. That
     * is the whole reason this is not a silent delete.
     *
     * THE ANSWER IS READ FROM THE EDITOR, NOT THE TEXTAREA. TinyMCE keeps its
     * content in an iframe and only writes it back to the textarea on save or
     * on triggerSave(), so a textarea read alone reports an empty answer for a
     * row somebody has just written a paragraph into: the confirmation would be
     * skipped in exactly the case it exists for. The editor is asked first and
     * the textarea is the fallback for a row whose editor never started.
     *
     * IT FAILS TOWARDS ASKING. Anything unexpected — no editor API, an id that
     * resolves to nothing, a throw — returns true from the content check, so the
     * worst case is a dialog on an empty row rather than a silent loss.
     */
    /* ---------------------------------------------------------------------
     * THE EDITORS' FAQs, FOLDED (3.108.1)
     *
     * Each FAQ is a head (its question, or "New question", then Edit and the
     * remove icon) over the question and answer boxes. The body is in the
     * markup and folded here, so with no script every FAQ is open and posts.
     *
     * ONE OPEN AT A TIME: opening one closes the rest in the same list.
     * "+ Add FAQ" appends its row open, with the cursor in the question; rows
     * that arrive any other way, which is a saved set being applied, arrive
     * shut. The head follows the question box as it is typed.
     *
     * A ROW IS SET UP ONCE. The observer sees every row that is added, and the
     * add button's own handler sets its row up first and opens it, so the
     * observer finding it later leaves it open.
     * ------------------------------------------------------------------ */
    function initFaqFold() {
        document.querySelectorAll('.uc-repeater').forEach(function (rep) {
            var rows = rep.querySelector('.uc-repeater-rows');
            if (!rows) { return; }
            var tpl = rep.querySelector('.uc-repeater-tpl');
            var folds = rows.querySelector('[data-uc-faq-fold]') || (tpl && /data-uc-faq-fold/.test(tpl.innerHTML));
            if (!folds) { return; }

            function headText(row) {
                var q = row.querySelector('[data-uc-faq-body] input[type="text"]');
                var head = row.querySelector('[data-uc-faq-head]');
                if (!head) { return; }
                var text = q ? q.value.replace(/\s+/g, ' ').trim() : '';
                head.textContent = text || 'New question';
                head.classList.toggle('uc-faq-head-new', !text);
            }
            function shut(row) {
                var body = row.querySelector('[data-uc-faq-body]');
                var toggle = row.querySelector('[data-uc-faq-toggle]');
                if (body) { body.hidden = true; }
                if (toggle) { toggle.setAttribute('aria-expanded', 'false'); toggle.textContent = 'Edit'; }
                row.classList.remove('is-open');
            }
            function open(row) {
                Array.prototype.forEach.call(rows.querySelectorAll('[data-uc-faq-fold]'), function (other) {
                    if (other !== row) { shut(other); }
                });
                var body = row.querySelector('[data-uc-faq-body]');
                var toggle = row.querySelector('[data-uc-faq-toggle]');
                if (body) { body.hidden = false; }
                if (toggle) { toggle.setAttribute('aria-expanded', 'true'); toggle.textContent = 'Close'; }
                row.classList.add('is-open');
            }
            function setUp(row) {
                if (!row || !row.hasAttribute || !row.hasAttribute('data-uc-faq-fold') || row.hasAttribute('data-uc-faq-ready')) { return; }
                row.setAttribute('data-uc-faq-ready', '');
                var toggle = row.querySelector('[data-uc-faq-toggle]');
                if (toggle) { toggle.hidden = false; }
                headText(row);
                shut(row);
            }

            Array.prototype.forEach.call(rows.querySelectorAll('[data-uc-faq-fold]'), setUp);

            rows.addEventListener('click', function (e) {
                var toggle = e.target.closest ? e.target.closest('[data-uc-faq-toggle]') : null;
                if (!toggle || !rows.contains(toggle)) { return; }
                var row = toggle.closest('[data-uc-faq-fold]');
                if (!row) { return; }
                if ('true' === toggle.getAttribute('aria-expanded')) { shut(row); } else { open(row); }
            });
            rows.addEventListener('input', function (e) {
                var row = e.target.closest ? e.target.closest('[data-uc-faq-fold]') : null;
                if (row && e.target.matches('input[type="text"]')) { headText(row); }
            });

            if (window.MutationObserver) {
                new MutationObserver(function (list) {
                    list.forEach(function (m) { Array.prototype.forEach.call(m.addedNodes, setUp); });
                }).observe(rows, { childList: true });
            }

            var add = rep.querySelector('.uc-repeater-add');
            if (add) {
                add.addEventListener('click', function () {
                    var all = rows.querySelectorAll('[data-uc-faq-fold]');
                    var row = all.length ? all[all.length - 1] : null;
                    if (!row) { return; }
                    setUp(row);
                    open(row);
                    var q = row.querySelector('[data-uc-faq-body] input[type="text"]');
                    if (q) { q.focus(); }
                });
            }
        });
    }

    function rowHasContent(row) {
        var q = row.querySelector('input[type=text]');
        if (q && q.value.trim() !== '') { return true; }

        var area = row.querySelector('textarea');
        if (!area) { return false; }

        if (area.id && window.tinymce && typeof tinymce.get === 'function') {
            try {
                var ed = tinymce.get(area.id);
                if (ed) { return ed.getContent({ format: 'text' }).trim() !== ''; }
            } catch (err) {
                return true;   /* cannot tell: ask. */
            }
        }
        return area.value.trim() !== '';
    }

    function confirmRemoval(row) {
        if (!row.classList.contains('uc-faq-row')) { return true; }
        if (!rowHasContent(row)) { return true; }
        return window.confirm('Remove this question? What you have typed in it will be lost.');
    }

    /* ---------------------------------------------------------------------
     * Apply a saved FAQ set, into the repeater, without leaving the page.
     *
     * COPY, IN THE BROWSER. The rows are written straight into the FAQ
     * repeater as ordinary new rows and are saved when the event is saved.
     * Nothing is posted here, so nothing typed into the form is lost, and the
     * manager can edit or delete any of the new rows before saving. That is
     * the whole difference from the server-side apply this replaces, which
     * posted and redirected and therefore threw the form away.
     *
     * APPEND ONLY. There is no replace mode. Existing rows are never rewritten
     * and never reordered, and a question that is already on the event is
     * skipped rather than added twice, matching SFAF_FAQ_Sets::apply().
     *
     * The imported rows a platform owns are not in this repeater at all: they
     * are rendered above it with no form fields, so there is nothing here that
     * could reach them. They are still counted when checking for duplicates,
     * because a set that repeats a question the campaign already answers
     * should not add it again.
     * ------------------------------------------------------------------- */
    /* ---------------------------------------------------------------------
     * "No FAQs for this event" (3.113.2). Ticked, the set picker and the rows
     * are hidden and the hint shows; the save stores no rows either way.
     * ------------------------------------------------------------------- */
    function initFaqNone() {
        var tick = document.querySelector('[data-uc-faq-none]');
        var body = document.querySelector('[data-uc-faq-body]');
        if (!tick || !body) { return; }
        var hint = document.querySelector('[data-uc-faq-none-hint]');
        function show() {
            body.hidden = tick.checked;
            if (hint) { hint.hidden = !tick.checked; }
        }
        tick.addEventListener('change', show);
        show();
    }
    function initFaqSetPicker() {
        var pickers = document.querySelectorAll('[data-uc-faq-picker]');
        if (!pickers.length) {
            return;
        }

        var applied = 0; // keeps the generated field indexes unique per page

        Array.prototype.forEach.call(pickers, function (picker) {
            var dataNode = picker.querySelector('[data-uc-faq-sets]');
            var select = picker.querySelector('[data-uc-faq-set]');
            var button = picker.querySelector('[data-uc-faq-apply]');
            var said = picker.querySelector('[data-uc-faq-said]');
            if (!dataNode || !select || !button) {
                return;
            }

            var sets;
            try {
                sets = JSON.parse(dataNode.textContent || '{}');
            } catch (err) {
                return; // leave the server-side form in place rather than half a control
            }

            /* The repeater this picker belongs to. Nearest one after the
             * picker inside the same block, so a page that grows a second
             * repeater later cannot silently start filling the wrong one. */
            var block = picker.parentElement;
            var rep = block ? block.querySelector('.uc-repeater') : null;
            var rows = rep ? rep.querySelector('.uc-repeater-rows') : null;
            var tpl = rep ? rep.querySelector('.uc-repeater-tpl') : null;
            if (!rows || !tpl) {
                return;
            }

            /* Case- and space-insensitive question identity. Deliberately the
             * same rule as SFAF_FAQ_Sets::fingerprint(), so applying here and
             * applying on the server skip the same rows. */
            function fingerprint(text) {
                return String(text == null ? '' : text).replace(/\s+/g, ' ').trim().toLowerCase();
            }

            /* Every question already on this event: the manager's own rows in
             * the repeater, and the platform's read-only rows above it. */
            function present() {
                var seen = {};
                Array.prototype.forEach.call(
                    block.querySelectorAll('.uc-faq-row input[type="text"]'),
                    function (input) {
                        var print = fingerprint(input.value);
                        if (print) { seen[print] = true; }
                    }
                );
                return seen;
            }

            function addRow(question, answer) {
                var html = tpl.innerHTML.replace(/__I__/g, 'set-' + applied);
                applied++;
                var wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                var node = wrap.firstChild;
                if (!node) {
                    return false;
                }
                var q = node.querySelector('input[type="text"]');
                var a = node.querySelector('textarea');
                if (q) { q.value = question; }
                if (a) { a.value = answer; }
                rows.appendChild(node);
                return true;
            }

            function report(message) {
                if (!said) {
                    return;
                }
                said.textContent = message;
                said.removeAttribute('hidden');
            }

            /* THE SET THAT MATCHES THE SERIES, PRESELECTED (3.107.0). The one
             * set whose name starts with the series name, when exactly one
             * does; otherwise the dropdown stays on its empty first row. Asked
             * on load and whenever the series dropdown changes, until somebody
             * picks a set by hand. */
            var seriesSelect = document.querySelector('[data-uc-series-select]');
            var pickedByHand = false;
            function preselect() {
                if (pickedByHand) { return; }
                var opt = seriesSelect && seriesSelect.selectedIndex >= 0 ? seriesSelect.options[seriesSelect.selectedIndex] : null;
                var name = (opt && opt.value && '0' !== opt.value) ? opt.textContent.replace(/\s+/g, ' ').trim().toLowerCase() : '';
                var hits = [];
                if (name) {
                    Array.prototype.forEach.call(select.options, function (o) {
                        var setName = String(o.getAttribute('data-uc-faq-set-name') || '').replace(/\s+/g, ' ').trim().toLowerCase();
                        if (setName && setName.indexOf(name) === 0) { hits.push(o.value); }
                    });
                }
                select.value = (1 === hits.length) ? hits[0] : '';
            }
            select.addEventListener('change', function () { pickedByHand = true; });
            if (seriesSelect) { seriesSelect.addEventListener('change', preselect); }
            preselect();

            button.addEventListener('click', function () {
                if (!select.value) {
                    report('Choose a set first.');
                    return;
                }
                var set = sets[select.value];
                if (!set || !set.rows || !set.rows.length) {
                    report('That set has no questions in it.');
                    return;
                }

                var seen = present();
                var added = 0;
                var skipped = 0;

                set.rows.forEach(function (row) {
                    var print = fingerprint(row.question);
                    if (print && seen[print]) {
                        skipped++;
                        return;
                    }
                    if (addRow(row.question || '', row.answer || '')) {
                        seen[print] = true;
                        added++;
                    }
                });

                var name = set.name || 'that set';
                if (!added) {
                    report('Every question in "' + name + '" is already on this event, so nothing was added.');
                } else {
                    report('Added ' + added + ' question' + (added === 1 ? '' : 's') + ' from "' + name + '"'
                        + (skipped ? ', and skipped ' + skipped + ' already here' : '')
                        + '. Save the event to keep them.');
                }

                /* The completeness check watches the form for changes and
                 * these rows were added by script, which fires no change
                 * event. Nudge it so the pre-publish warning stays honest. */
                if (added && typeof window.sfafRefreshCompleteness === 'function') {
                    window.sfafRefreshCompleteness();
                }
            });

            picker.removeAttribute('hidden');
        });

        /* The post-and-redirect version, now that the in-place one is live.
         * Only hidden once a picker above has actually initialised, so a
         * browser that fell out of any of the guards above keeps a control
         * that works.
         *
         * THE WHOLE BLOCK, NOT THE FORM (3.72.0). This hid the <form> and left
         * its wrapper standing, which until this release was a card with a
         * heading and a "Manage sets" link: an empty box with a title, sitting
         * above a live picker doing the same job. Hiding what the form was in
         * is what makes the fallback a fallback rather than a second control.
         *
         * FALLING BACK TO THE FORM ITSELF, so a screen whose markup predates
         * the wrapper is still handled rather than left with two controls. */
        if (document.querySelector('[data-uc-faq-picker]:not([hidden])')) {
            Array.prototype.forEach.call(
                document.querySelectorAll('[data-uc-faq-apply-fallback]'),
                function (form) {
                    var block = form.closest('[data-uc-faq-fallback-block]');
                    (block || form).setAttribute('hidden', 'hidden');
                }
            );
        }
    }

    /* ---------------------------------------------------------------------
     * A LISTBOX UNDER A TEXT BOX (3.129.0), for Who gets these emails and
     * Replies go to. `items()` answers the box's text with up to eight
     * {text, pick} entries; Enter or a click runs the highlighted one's pick.
     * `onShown(true or false)`, if given, runs after the list opens or closes.
     * Returns { open, close, isOpen }.
     * ------------------------------------------------------------------- */
    function suggestList(input, list, items, onEnterEmpty, onShown) {
        var shown = [];
        var active = -1;
        var idBase = list.id || ('uc-sl-' + Math.random().toString(36).slice(2));

        function mark() {
            Array.prototype.forEach.call(list.children, function (li, i) {
                li.setAttribute('aria-selected', i === active ? 'true' : 'false');
                li.classList.toggle('uc-sl-active', i === active);
            });
            if (active >= 0 && list.children[active]) {
                input.setAttribute('aria-activedescendant', list.children[active].id);
                if (list.children[active].scrollIntoView) { list.children[active].scrollIntoView({ block: 'nearest' }); }
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        }
        function close() {
            list.hidden = true;
            list.innerHTML = '';
            shown = [];
            active = -1;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            if (onShown) { onShown(false); }
        }
        function open() {
            shown = items() || [];
            list.innerHTML = '';
            if (!shown.length) { close(); return; }
            shown.forEach(function (it, i) {
                var li = document.createElement('li');
                li.id = idBase + '-' + i;
                li.setAttribute('role', 'option');
                li.className = 'uc-sl-option' + (it.extra ? ' uc-sl-extra' : '');
                li.textContent = it.text;
                if (it.note) {
                    var n = document.createElement('span');
                    n.className = 'uc-sl-note';
                    n.textContent = ' ' + it.note;
                    li.appendChild(n);
                }
                // mousedown, so the box does not lose focus and close the list first.
                li.addEventListener('mousedown', function (e) { e.preventDefault(); });
                li.addEventListener('click', function () { it.pick(); });
                list.appendChild(li);
            });
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            if (onShown) { onShown(true); }
            active = 0;
            mark();
        }
        input.addEventListener('input', open);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (list.hidden) { open(); return; }
                var n = shown.length;
                if (!n) { return; }
                active = e.key === 'ArrowDown' ? (active + 1) % n : (active - 1 + n) % n;
                mark();
            } else if (e.key === 'Enter') {
                // Enter chooses; it never submits the event form from here.
                e.preventDefault();
                if (!list.hidden && active >= 0 && shown[active]) { shown[active].pick(); }
                else if (onEnterEmpty) { onEnterEmpty(); }
            } else if (e.key === 'Escape' && !list.hidden) {
                e.preventDefault();
                e.stopPropagation();
                close();
            }
        });
        input.addEventListener('blur', function () { window.setTimeout(close, 150); });
        return { open: open, close: close, isOpen: function () { return !list.hidden; } };
    }

    /* ---------------------------------------------------------------------
     * WHO GETS THESE EMAILS (3.129.0).
     *
     * ENHANCEMENT ONLY. Every chip is a ticked checkbox the save reads, and
     * everybody not chosen is an unticked box in the "Add people or teams"
     * fold, so with this gone the field still adds, removes and saves. What
     * this adds: the fold is hidden and its boxes are offered as suggestions
     * while somebody types; ticking moves a box into the chips and unticking
     * moves it back; a whole address typed becomes a chip on Enter, or is the
     * person it belongs to when it is a calendar person's.
     * ------------------------------------------------------------------- */
    function initRecipients() {
        document.querySelectorAll('[data-uc-recipients]').forEach(function (root) {
            var chips = root.querySelector('[data-uc-rcpt-chips]');
            var input = root.querySelector('[data-uc-rcpt-input]');
            var list = root.querySelector('[data-uc-rcpt-list]');
            var error = root.querySelector('[data-uc-rcpt-error]');
            var more = root.querySelector('[data-uc-rcpt-more]');
            var pool = root.querySelector('[data-uc-rcpt-pool]');
            if (!chips || !input || !list) { return; }
            if (!pool) {
                pool = document.createElement('div');
                pool.setAttribute('data-uc-rcpt-pool', '');
                pool.hidden = true;
                root.appendChild(pool);
            }
            if (more) { more.hidden = true; }

            function say(msg) {
                if (!error) { return; }
                error.textContent = msg || '';
                error.hidden = !msg;
            }
            function valid(a) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(a); }
            function waiting() { return Array.prototype.slice.call(pool.querySelectorAll('[data-uc-rcpt]')); }
            function textOf(label) {
                var t = label.querySelector('.uc-email-pill-text');
                return t ? t.textContent.replace(/\s+/g, ' ').trim() : '';
            }
            function emailOf(label) { return (label.getAttribute('title') || '').toLowerCase(); }

            function choose(label) {
                var box = label.querySelector('[data-uc-rcpt-box]');
                if (!box) { return; }
                box.checked = true;
                chips.appendChild(label);
                input.value = '';
                say('');
                sl.close();
                input.focus();
            }
            function addEmail(addr) {
                addr = String(addr || '').trim();
                if (!valid(addr)) { say('"' + addr + '" is not an email address.'); return false; }
                var lower = addr.toLowerCase();
                var person = waiting().filter(function (l) { return emailOf(l) === lower; })[0];
                if (person) { choose(person); return true; }
                var on = Array.prototype.some.call(chips.querySelectorAll('[data-uc-rcpt]'), function (l) {
                    var b = l.querySelector('[data-uc-rcpt-box]');
                    return b && b.checked && emailOf(l) === lower;
                });
                if (on) { say('That address is already on the list.'); input.value = ''; sl.close(); return false; }

                var label = document.createElement('label');
                label.className = 'uc-email-pill uc-rcpt uc-rcpt-email';
                label.setAttribute('data-uc-rcpt', 'email');
                label.setAttribute('data-uc-rcpt-search', lower);
                label.setAttribute('title', addr);
                var box = document.createElement('input');
                box.type = 'checkbox';
                box.name = 'notify_emails[]';
                box.value = addr;
                box.checked = true;
                box.setAttribute('data-uc-rcpt-box', '');
                box.setAttribute('data-uc-email-pill', '');
                var text = document.createElement('span');
                text.className = 'uc-email-pill-text';
                text.textContent = addr;
                var x = document.createElement('span');
                x.className = 'uc-email-pill-x';
                x.setAttribute('aria-hidden', 'true');
                x.textContent = '×';
                label.appendChild(box);
                label.appendChild(text);
                label.appendChild(x);
                chips.appendChild(label);
                // The box must not also post it, or it would be added twice.
                input.value = '';
                say('');
                sl.close();
                return true;
            }

            var sl = suggestList(input, list, function () {
                say('');
                var raw = input.value.trim();
                var q = raw.replace(/\s+/g, ' ').toLowerCase();
                if (!q) { return []; }
                var out = [];
                // A word of the name, or the address, starts with what was typed;
                // anywhere inside only from three letters, so "a" is not everybody
                // at example.org.
                function hit(hay) {
                    if (q.length >= 3 && hay.indexOf(q) !== -1) { return true; }
                    return hay.split(/[^a-z0-9\xc0-\xff]+/).some(function (w) { return w && w.indexOf(q) === 0; })
                        || hay.indexOf(' ' + q) !== -1 || hay.indexOf(q) === 0;
                }
                waiting().forEach(function (l) {
                    if (out.length < 8 && hit(l.getAttribute('data-uc-rcpt-search') || '')) {
                        out.push({ text: textOf(l), pick: function () { choose(l); } });
                    }
                });
                if (valid(raw) && !waiting().some(function (l) { return emailOf(l) === q; })) {
                    out.push({ text: 'Add ' + raw, extra: true, pick: function () { addEmail(raw); } });
                }
                return out;
            }, function () {
                var raw = input.value.trim();
                if (!raw) { return; }
                if (valid(raw)) { addEmail(raw); return; }
                say('Choose a name from the list, or type a whole email address.');
            });

            // A chip unticked comes off: back to the fold, or gone if it was typed.
            chips.addEventListener('change', function (e) {
                var box = e.target;
                if (!box || !box.hasAttribute || !box.hasAttribute('data-uc-rcpt-box') || box.checked) { return; }
                var label = box.closest('[data-uc-rcpt]');
                if (!label) { return; }
                if ('email' === label.getAttribute('data-uc-rcpt')) {
                    label.parentNode.removeChild(label);
                } else {
                    pool.appendChild(label);
                }
                input.focus();
            });
            // Ticked from anywhere else (the series prefill), it joins the chips.
            pool.addEventListener('change', function (e) {
                var box = e.target;
                if (box && box.checked && box.hasAttribute && box.hasAttribute('data-uc-rcpt-box')) {
                    var label = box.closest('[data-uc-rcpt]');
                    if (label) { chips.appendChild(label); }
                }
            });

            root.ucAddRecipient = addEmail;
        });
    }

    /* ---------------------------------------------------------------------
     * REPLIES GO TO (3.129.0). The select is the form: '' is the creator, an
     * address is that calendar person, __other uses the box beside it. This
     * puts a searchable box over the select and shows the address box only
     * for Someone else. With no script the select and the box are both there.
     * ------------------------------------------------------------------- */
    /* The series page's People, folded (3.140.0): the count beside the name
     * follows the ticks. */
    function initPeopleFold() {
        document.querySelectorAll('[data-uc-people-fold]').forEach(function (fold) {
            var out = fold.querySelector('[data-uc-people-count]');
            if (!out) { return; }
            function update() {
                out.textContent = fold.querySelectorAll('input[type="checkbox"]:checked').length + ' chosen';
            }
            fold.addEventListener('change', update);
            update();
        });
    }

    function initReplyTo() {
        document.querySelectorAll('[data-uc-replyto]').forEach(function (root) {
            var select = root.querySelector('[data-uc-replyto-pick]');
            var other = root.querySelector('[data-uc-replyto-other]');
            if (!select || !other) { return; }

            function sync() { other.hidden = select.value !== '__other'; }
            select.addEventListener('change', sync);
            sync();

            var wrap = document.createElement('div');
            wrap.className = 'uc-rcpt-add uc-replyto-search';
            var box = document.createElement('input');
            box.type = 'text';
            box.id = select.id + '-search';
            box.setAttribute('role', 'combobox');
            box.setAttribute('aria-autocomplete', 'list');
            box.setAttribute('aria-expanded', 'false');
            box.setAttribute('autocomplete', 'off');
            box.setAttribute('data-uc-replyto-search', '');
            var ul = document.createElement('ul');
            ul.className = 'uc-rcpt-list';
            ul.id = select.id + '-list';
            ul.setAttribute('role', 'listbox');
            ul.setAttribute('aria-label', 'Calendar people');
            ul.hidden = true;
            box.setAttribute('aria-controls', ul.id);
            wrap.appendChild(box);
            wrap.appendChild(ul);

            /* OVER EVERYTHING (3.139.0). The card clips what overflows it and
               the save bar sits over the foot of the window, so the list is a
               popover in the top layer, placed against the box: under it, or
               over it when there is more room above. Without popover it is
               fixed at a z-index over the save bar and the sidebar. */
            var canPop = typeof ul.showPopover === 'function';
            ul.classList.add('uc-sl-float');
            if (canPop) { ul.setAttribute('popover', 'manual'); }
            function place() {
                if (ul.hidden) { return; }
                var r = box.getBoundingClientRect();
                var vh = window.innerHeight || document.documentElement.clientHeight;
                var below = vh - r.bottom - 10, above = r.top - 10;
                ul.style.left = Math.round(r.left) + 'px';
                ul.style.width = Math.round(r.width) + 'px';
                ul.style.maxHeight = '';
                var want = ul.offsetHeight;
                var up = want > below && above > below;
                var room = Math.max(up ? above : below, 0);
                if (want > room) { ul.style.maxHeight = Math.max(Math.floor(room), 88) + 'px'; }
                ul.style.top = Math.round(up ? r.top - 2 - ul.offsetHeight : r.bottom + 2) + 'px';
                ul.setAttribute('data-uc-sl-side', up ? 'up' : 'down');
            }
            function floatList(on) {
                if (canPop) {
                    try {
                        if (on && !ul.matches(':popover-open')) { ul.showPopover(); }
                        if (!on && ul.matches(':popover-open')) { ul.hidePopover(); }
                    } catch (err) { /* already in the state asked for */ }
                }
                if (on) { place(); }
            }
            window.addEventListener('scroll', place, true);
            window.addEventListener('resize', place);
            select.parentNode.insertBefore(wrap, select);
            select.hidden = true;
            // The label now names the box somebody types in.
            var label = root.querySelector('label[for="' + select.id + '"]');
            if (label) { label.setAttribute('for', box.id); }

            function current() {
                var o = select.options[select.selectedIndex];
                return o ? o.text : '';
            }
            function pick(i) {
                select.selectedIndex = i;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                box.value = current();
                sl.close();
                if (select.value === '__other') { other.focus(); }
            }
            var sl = suggestList(box, ul, function () {
                var q = box.value.replace(/\s+/g, ' ').trim().toLowerCase();
                if (q === current().toLowerCase()) { q = ''; }
                var out = [];
                Array.prototype.forEach.call(select.options, function (o, i) {
                    if (o.value === '__other' || !q || o.text.toLowerCase().indexOf(q) !== -1) {
                        out.push({ text: o.text, extra: o.value === '__other', pick: function () { pick(i); } });
                    }
                });
                return out;
            }, null, floatList);
            box.value = current();
            // Opening shows the whole list; leaving without a choice puts the choice back.
            box.addEventListener('focus', function () { box.select(); sl.open(); });
            // A click on the box, or its chevron, after a choice opens it again.
            box.addEventListener('click', function () { if (!sl.isOpen()) { sl.open(); } });
            box.addEventListener('blur', function () { window.setTimeout(function () { box.value = current(); }, 160); });
        });
    }

    /* Publish confirmation for events still missing manager-owned fields.
     *
     * A WARNING, NOT A BLOCK. There are real reasons to publish before the
     * image and description are written, so this names what is missing and
     * then gets out of the way.
     *
     * The attribute is read AT CLICK TIME and the listener is bound to any
     * button that could ever carry one, because initCompleteness() adds and
     * removes data-uc-confirm while the manager works. Binding only to the
     * buttons that already had the attribute would have frozen the warning at
     * page load — which is the bug this pair of functions exists to fix. */
    /* CLICKING THE DIM CLOSES IT, AND THAT IS THE ONE THING <dialog> DOES NOT
     * GIVE US (3.72.0).
     *
     * Every overlay in this file is already a real <dialog> opened with
     * showModal(), so Escape, the focus trap and the inert page all come from
     * the browser. Light dismiss does not: a modal <dialog> ignores a click on
     * its own ::backdrop, which is why the cancel confirmation read as a box
     * with no way out even though Escape has always closed it.
     *
     * THE TEST IS `e.target === dialog`, and it works because the backdrop is
     * the dialog's own pseudo-element: a click that lands on the dim reports
     * the dialog itself as the target, while a click on anything inside
     * reports that child. Every dialog here has `padding: 0` and one child
     * filling it, so there is no strip of dialog to mis-hit. This is the same
     * test the public RSVP and follow dialogs have used since 3.70.1, moved
     * here rather than written a second time.
     *
     * close() WITH NO ARGUMENT leaves returnValue as it was, which is '' on a
     * dialog nobody has answered, so every caller below reads a dismissal
     * exactly as it reads Escape. Nothing is sent and nothing is submitted. */
    /* THE DECLARATION IS AT FILE SCOPE, ABOVE THIS IIFE. See the note there:
     * three of the four dialogs that call it are in OTHER top-level IIFEs and
     * could not see it here. */

    /* A REAL DIALOG, NOT window.confirm.
     *
     * Every destructive action behind data-uc-confirm was going through the
     * browser's own confirm(), which cannot be styled, cannot carry the
     * portal's type, and, the reason it was reported, gives no clue which
     * row it belongs to. A native box reading "Remove calendar access for this
     * user?" over a list of six users names nobody.
     *
     * The message now arrives in a <dialog> opened with showModal(), which the
     * scope switcher already uses further down: the top layer makes the page
     * inert, traps Tab, and closes on Escape without any of that being written
     * here. Cancel is first in the source, so showModal() focuses it and the
     * safe answer is the default one.
     *
     * confirm() REMAINS THE FALLBACK, and deliberately: if <dialog> is missing
     * a destructive action must still ask, and asking badly beats not asking. */
    function ucConfirm(message, btn, onYes) {
        var supported = false;
        try {
            supported = typeof document.createElement('dialog').showModal === 'function';
        } catch (err) {
            supported = false;
        }

        if (!supported) {
            if (window.confirm(message)) {
                onYes();
            }
            return;
        }

        // The button's own label is the verb on the confirming button, so the
        // dialog answers with the same word the manager pressed.
        var verb = (btn.textContent || '').trim() || 'Continue';
        // The red outline asks in red too (3.137.0): Reset to default.
        var danger = btn.classList.contains('uc-link-danger') || btn.classList.contains('uc-btn-danger') || btn.classList.contains('uc-btn-danger-outline');

        var dialog = document.createElement('dialog');
        dialog.className = 'uc-confirm-modal';

        var form = document.createElement('form');
        form.method = 'dialog';

        var text = document.createElement('p');
        text.className = 'uc-confirm-msg';
        text.textContent = message;

        var actions = document.createElement('div');
        actions.className = 'uc-confirm-actions';

        var cancel = document.createElement('button');
        cancel.type = 'submit';
        cancel.value = 'cancel';
        cancel.className = 'uc-btn uc-btn-sm';
        cancel.textContent = 'Cancel';

        var ok = document.createElement('button');
        ok.type = 'submit';
        ok.value = 'ok';
        // A green trigger confirms in green (3.135.0): Publish with fields missing.
        ok.className = 'uc-btn uc-btn-sm ' + (danger ? 'uc-btn-danger' : (btn.classList.contains('uc-btn-go') ? 'uc-btn-go' : 'uc-btn-primary'));
        ok.textContent = verb;

        actions.appendChild(cancel);
        actions.appendChild(ok);
        form.appendChild(text);
        form.appendChild(actions);
        dialog.appendChild(form);
        document.body.appendChild(dialog);

        dialog.addEventListener('close', function () {
            document.body.classList.remove('uc-modal-open');
            var answer = dialog.returnValue;
            dialog.remove();
            if ('ok' === answer) {
                onYes();
            }
        });

        ucDismissOnBackdrop(dialog);
        document.body.classList.add('uc-modal-open');
        dialog.showModal();
    }

    function initConfirmButtons() {
        var sel = '[data-uc-confirm], [data-uc-confirm-template]';
        document.querySelectorAll(sel).forEach(function (btn) {
            /* RUN TWICE, BIND ONCE (3.74.0). The events list swaps its results
             * region after a search and runs this again for the new rows'
             * Remove buttons. A button that was already bound must not get a
             * second listener, or the confirmation would ask twice. */
            if (btn.getAttribute('data-uc-confirm-bound')) { return; }
            btn.setAttribute('data-uc-confirm-bound', '1');

            btn.addEventListener('click', function (e) {
                // The replay after the manager said yes. Cleared immediately so
                // a second press asks again.
                if (btn.hasAttribute('data-uc-confirmed')) {
                    btn.removeAttribute('data-uc-confirmed');
                    return;
                }

                // Read at click time: initCompleteness() adds and removes this
                // attribute while the manager works.
                var message = btn.getAttribute('data-uc-confirm');
                if (!message) {
                    return;
                }

                e.preventDefault();
                ucConfirm(message, btn, function () {
                    // Replayed as a click rather than form.submit() so the
                    // button still acts as the submitter: these buttons carry
                    // `form=` attributes and named values that a bare submit()
                    // would drop.
                    btn.setAttribute('data-uc-confirmed', '1');
                    btn.click();
                });
            });
        });
    }

    /* --- completeness engine start -------------------------------------
     *
     * WHAT COUNTS AS FILLED, FOR ONE CONTROL AND FOR ONE FIELD.
     *
     * Between markers because .claude/completeness-test.php slices this out
     * and runs it under node against a form built from the control names the
     * real editor emits. Do not remove the markers; the test fails loudly if
     * they are missing, rather than quietly checking nothing.
     *
     * THREE KINDS OF CONTROL AND THEY DO NOT ANSWER THE SAME WAY. 3.49.1 shipped
     * because this asked all of them for `.value`:
     *
     *   a CHECKBOX or RADIO carries its value whether or not it is ticked, so
     *     `.value` on an unticked category box is a term id and reads as filled.
     *     `checked` is the only thing that answers.
     *
     *   a TEXTAREA RUN BY TinyMCE does not hold what is on the screen. The
     *     content lives in the editor's iframe and is written back to the
     *     textarea at submit, so `.value` is whatever the page loaded with.
     *     Typing a description therefore never cleared the warning.
     *
     *   everything else is `.value`, which is what this always did.
     * ------------------------------------------------------------------ */

    /* The editor behind a textarea, when TinyMCE is running and not hidden. A
     * hidden editor means the plain-text tab is showing, and then the textarea
     * IS the truth. */
    function activeEditorFor(el) {
        if (!el || !el.id || !window.tinymce || typeof window.tinymce.get !== 'function') {
            return null;
        }
        var ed = window.tinymce.get(el.id);
        if (!ed || (typeof ed.isHidden === 'function' && ed.isHidden())) {
            return null;
        }
        return ed;
    }

    /* A control counts as filled when its trimmed value is neither empty nor
     * "0": "0" is the None option on a select and the no-attachment value of
     * the featured-image field. Same rule as
     * SFAF_Sources::completeness_fields() documents. */
    function controlFilled(el) {
        if (!el || el.disabled) {
            return false;
        }

        var type = (el.type || '').toLowerCase();
        if (type === 'checkbox' || type === 'radio') {
            return !!el.checked;
        }

        var ed = activeEditorFor(el);
        if (ed) {
            /* format:'text' so a TinyMCE document holding nothing but an empty
             * paragraph reads as empty, which is what it looks like. */
            return (ed.getContent({ format: 'text' }) || '').trim() !== '';
        }

        var v = (el.value || '').trim();
        return v !== '' && v !== '0';
    }

    /* A field is filled when ANY of its controls is: the image is filled by a
     * chosen attachment OR a pasted URL, exactly as field_is_filled() treats it
     * server-side; a category is filled by any one box being ticked. */
    function fieldFilled(entry, form) {
        var i;
        var controls = [];
        for (i = 0; i < entry.inputs.length; i++) {
            controls = controls.concat(
                Array.prototype.slice.call(
                    form.querySelectorAll('[name="' + entry.inputs[i] + '"]')
                )
            );
        }
        /* A field whose controls are not on this form at all keeps whatever the
         * server decided, rather than being declared empty by absence.
         *
         * THIS BRANCH IS A FALLBACK AND MUST NOT BE LOAD-BEARING. It is what
         * turned 3.49.1's selector mismatch into a silent wrong answer instead
         * of a visible one: every category control was present and none of them
         * matched, so this returned the stored state forever. The test asserts
         * that every declared input matches a real control in the rendered
         * editor, which is the assertion that keeps this branch rare. */
        if (!controls.length) {
            return !!entry.filled;
        }
        for (i = 0; i < controls.length; i++) {
            if (controlFilled(controls[i])) {
                return true;
            }
        }
        return false;
    }

    /* "an image, a description, and a category": the same joining as
     * SFAF_Sources::field_phrase(). */
    function completenessPhrase(list) {
        if (!list.length) {
            return '';
        }
        if (list.length === 1) {
            return list[0];
        }
        if (list.length === 2) {
            return list[0] + ' and ' + list[1];
        }
        // The serial comma, matching SFAF_Sources::field_phrase().
        return list.slice(0, -1).join(', ') + ', and ' + list[list.length - 1];
    }

    /* Every field that is still empty, phrased. The one answer the banner, the
     * amber highlight and the Publish sentence are all computed from. */
    function missingFields(fields, form) {
        var missing = [];
        fields.forEach(function (entry) {
            if (!fieldFilled(entry, form)) {
                missing.push(entry.phrase);
            }
        });
        return missing;
    }
    /* --- completeness engine end ---------------------------------------- */

    /* ---------------------------------------------------------------------
     * REQUIRED MARKS THAT MOVE WITH THEIR CONDITION (3.99.0)
     *
     * The two public forms draw every asterisk from one list per form, the
     * same list their validator refuses from. Most entries never change, and
     * the server draws those and is done. The ones handed here in
     * `script[data-uc-required]` are the ones that can: a box required only
     * once "Something else" is chosen, a contact required only while "use my
     * details" is off, a street required only while no venue is picked. This
     * re-reads those entries whenever the form changes.
     *
     * IT ONLY SHOWS AND HIDES WHAT THE SERVER ALREADY DREW, and it only ever
     * sets what the entry says the control carries: `required` on a control
     * that can take it, aria-required on one that cannot. With this script
     * missing, each mark and attribute stays as the server drew it for the
     * answers on the page, and the validator is still the check.
     *
     * A SELECT READING "0" IS EMPTY, as the server reads it: that is the venue
     * select's "enter it by hand". A "0" typed into a box is an answer.
     * ------------------------------------------------------------------- */
    function initRequiredMarks() {
        document.querySelectorAll('script[data-uc-required]').forEach(function (node) {
            var form = node.closest('form');
            if (!form) { return; }
            var list;
            try { list = JSON.parse(node.textContent || '[]'); } catch (err) { return; }
            if (!Array.isArray(list) || !list.length) { return; }

            function valueOf(name) {
                var out = '';
                form.querySelectorAll('[name="' + name + '"]').forEach(function (el) {
                    if ('' !== out) { return; }
                    /* A checkbox carries its value ticked or not; `checked`
                     * is the only thing that answers for one. */
                    if ('checkbox' === el.type || 'radio' === el.type) {
                        if (el.checked) { out = String(el.value); }
                        return;
                    }
                    out = String(el.value || '').trim();
                    if ('SELECT' === el.tagName && '0' === out) { out = ''; }
                });
                return out;
            }

            function sync() {
                list.forEach(function (entry) {
                    var when = entry.when || {};
                    var on = Object.keys(when).every(function (name) {
                        return valueOf(name) === String(when[name]);
                    });
                    form.querySelectorAll('[data-uc-req-mark="' + entry.key + '"], [data-uc-req-said="' + entry.key + '"]').forEach(function (m) {
                        m.hidden = !on;
                    });
                    (entry.inputs || []).forEach(function (name) {
                        form.querySelectorAll('[name="' + name + '"]').forEach(function (el) {
                            if ('required' === entry.carry) {
                                el.required = on;
                            } else if ('aria' === entry.carry) {
                                if (on) { el.setAttribute('aria-required', 'true'); } else { el.removeAttribute('aria-required'); }
                            }
                        });
                    });
                });
            }

            form.addEventListener('change', sync);
            form.addEventListener('input', sync);
            sync();
        });

        /* A REQUIRED RICH TEXT BOX SAYS SO WHERE THE READER ACTUALLY IS. The
         * textarea carries aria-required, but TinyMCE hides it and the cursor
         * is in the editor's own body. Editors can start before or after this
         * runs, so both are covered. */
        if (!window.tinymce) { return; }
        function mirror(ed) {
            try {
                var area = ed.getElement && ed.getElement();
                var body = ed.getBody && ed.getBody();
                if (area && body && 'true' === area.getAttribute('aria-required')) {
                    body.setAttribute('aria-required', 'true');
                }
            } catch (err) { /* the textarea still says it */ }
        }
        function watch(ed) {
            if (!ed || typeof ed.on !== 'function') { return; }
            if (ed.initialized) { mirror(ed); } else { ed.on('init', function () { mirror(ed); }); }
        }
        var started = window.tinymce.editors || [];
        for (var i = 0; i < started.length; i++) { watch(started[i]); }
        if (typeof window.tinymce.on === 'function') {
            try {
                window.tinymce.on('AddEditor', function (e) { watch(e && e.editor); });
            } catch (err) { /* nothing else depends on this */ }
        }
    }

    /* ---------------------------------------------------------------------
     * The live completeness check.
     *
     * ONE LIST, ASKED CONTINUOUSLY. The fields, their wording and the controls
     * that fill them all come from SFAF_Sources::completeness_fields() and are
     * handed over as JSON; nothing about which field is which is written down
     * again here. Everything this touches — the amber highlight on a field, the
     * banner at the top of the form, and the sentence on the Publish button —
     * is recomputed from that one answer, so the three cannot say different
     * things and none of them can go stale while somebody types.
     *
     * Before this existed all three were rendered once, server-side, from the
     * state at page load. Entering an image and a description therefore left
     * every one of them still asking for both.
     * ------------------------------------------------------------------- */
    function initCompleteness() {
        var node = document.getElementById('uc-completeness-data');
        if (!node) {
            return;
        }
        var fields;
        try {
            fields = JSON.parse(node.textContent || '[]');
        } catch (err) {
            return; // leave the server-rendered state exactly as it is
        }
        if (!fields.length) {
            return;
        }

        var form = node.closest ? node.closest('form') : null;
        if (!form) {
            return;
        }
        var banner = document.querySelector('[data-uc-missing-banner]');
        var text = document.querySelector('[data-uc-missing-text]');
        var publish = form.querySelector('[data-uc-confirm-template]');


        function toggle(el, hidden) {
            if (!el) {
                return;
            }
            if (hidden) {
                el.setAttribute('hidden', 'hidden');
            } else {
                el.removeAttribute('hidden');
            }
        }

        function refresh() {
            var missing = [];

            fields.forEach(function (entry) {
                var filled = fieldFilled(entry, form);
                if (!filled) {
                    missing.push(entry.phrase);
                }
                var wrap = form.querySelector('[data-uc-field="' + entry.field + '"]');
                if (!wrap) {
                    return;
                }
                wrap.classList.toggle('uc-field-attention', !filled);
                // The badge is what marks an individual field as waiting. The
                // sentence explaining why is said once per event now, not once
                // per field, so there is no per-field note left to toggle.
                toggle(wrap.querySelector('[data-uc-attention-badge]'), filled);
            });

            if (text) {
                text.textContent = completenessPhrase(missing);
            }
            toggle(banner, missing.length === 0);

            if (publish) {
                if (missing.length) {
                    publish.setAttribute(
                        'data-uc-confirm',
                        publish.getAttribute('data-uc-confirm-template').replace('%s', completenessPhrase(missing))
                    );
                } else {
                    publish.removeAttribute('data-uc-confirm');
                }
            }
        }

        /* input covers typing, change covers the selects and the checkbox groups. */
        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        window.sfafRefreshCompleteness = refresh;

        /* TYPING IN TinyMCE FIRES NOTHING ON THE FORM. Its content is in an
         * iframe, so neither listener above ever sees it, and the description
         * would stay amber until something else on the page happened to change.
         * The editor is asked for its own events instead.
         *
         * `init` matters as much as the change events: TinyMCE usually starts
         * AFTER this runs, and until it has started activeEditorFor() finds
         * nothing and the textarea's page-load value is what gets read. */
        if (window.tinymce && typeof window.tinymce.on === 'function') {
            try {
                window.tinymce.on('AddEditor', function (e) {
                    if (!e || !e.editor || typeof e.editor.on !== 'function') {
                        return;
                    }
                    /* keyup and SetContent between them cover typing, pasting,
                     * the toolbar buttons and anything set by script. */
                    ['init', 'keyup', 'change', 'SetContent', 'Undo', 'Redo'].forEach(function (ev) {
                        e.editor.on(ev, refresh);
                    });
                });
            } catch (err) {
                /* An editor that will not be listened to leaves the field
                 * refreshing on the form's own events, which is where it was
                 * before. Never let this stop the rest of the check binding. */
            }
        }

        refresh();
    }

    /* ---------------------------------------------------------------------
     * Edit scope: choose before editing.
     *
     * THE MODAL IS THE ONLY GATE, AND 3.23.0 IS WHEN THAT BECAME TRUE.
     *
     * The lock is server-rendered — the fieldset arrives `disabled` — so
     * nothing is editable before this runs rather than merely after it. What
     * happens here is the unlocking:
     *
     *   1. a scope is chosen. The fieldset opens and everything that scope
     *      permits is directly editable.
     *   2. the two fields the scope FORBIDS are disabled, each with a line
     *      saying why.
     *   3. everything changed is saved once, at the end, under the scope from
     *      step 1 — not per field.
     *
     * WHAT WENT, AND WHY. Between steps 1 and 2 there used to be a per-field
     * pencil: every field arrived read-only and each one had to be unlocked by
     * pressing its own button. That made sense before the modal, when the scope
     * was two quiet buttons at the top of a long form that were easy to miss and
     * the pencil was the thing that made "this is a bulk edit" impossible to
     * walk past. The modal now asks that question once, in front of everything
     * else, and cannot be missed. Keeping the pencils meant asking it twice and
     * charging a click for every field of every recurring event.
     *
     * A FORBIDDEN FIELD IS NOT A LOCKED ONE, and it must not look like one. It
     * is disabled with the reason printed under it, because there is no gesture
     * that would open it: the scope is what forbids it, so the answer is to
     * change the scope, not to find a key. `disabled` is safe here precisely
     * because these two are the two: save_event_from_post() guards `date` with
     * isset() and save_rsvp_settings_from_post() guards `capacity` the same way,
     * so a control that posts nothing leaves its stored value alone. That is not
     * true of fields in general, which is why nothing else on this form is ever
     * disabled by script.
     *
     * The banner states the scope and the count and stays put while the form
     * scrolls, because the manager needs to know what the save will do at the
     * moment they press the button, not only at the moment they chose.
     *
     * THE QUESTION IS ASKED AS A MODAL. The server sends the choice as an
     * ordinary block at the top of the form; what happens here is that it is
     * lifted into a real <dialog> and opened with showModal(). That is the
     * whole implementation of "freezes the editor behind it": the browser's
     * top layer makes everything outside the dialog inert, traps Tab inside
     * it, and raises Escape as a cancel event. None of those are reimplemented
     * here, because a hand-rolled focus trap is a thing to get wrong.
     *
     * Escape and the Cancel button do the same thing: leave. An editor whose
     * scope was never chosen is an editor where nothing can be typed and no
     * save can happen, so staying on it with the question dismissed would be
     * a dead screen. Going back to where the manager came from is the answer
     * that matches what they did.
     *
     * If <dialog> is missing, everything below still runs and the block stays
     * in the page as the panel it already was. The lock does not depend on
     * this function: the fieldset arrives disabled from the server.
     * ------------------------------------------------------------------- */
    function initEditScope() {
        var choice = document.querySelector('[data-uc-scope-choice]');
        if (!choice) {
            return; // a one-off event: nothing to choose between
        }
        // Read BEFORE the node is moved into a dialog outside the form.
        var form = choice.closest ? choice.closest('form') : null;
        if (!form) {
            return;
        }

        var fields = form.querySelector('[data-uc-scope-fields]');
        var input = form.querySelector('[data-uc-scope-input]');
        var banner = document.querySelector('[data-uc-scope-banner]');
        var bannerText = document.querySelector('[data-uc-scope-banner-text]');
        var changeBtn = document.querySelector('[data-uc-scope-change]');
        var cancelRow = choice.querySelector('[data-uc-scope-dismiss-row]');
        var cancelBtn = choice.querySelector('[data-uc-scope-cancel]');
        var count = parseInt(choice.getAttribute('data-uc-scope-count'), 10) || 0;

        var locked = {};
        var lockedNode = document.getElementById('uc-scope-locked');
        if (lockedNode) {
            try { locked = JSON.parse(lockedNode.textContent || '{}'); } catch (err) { locked = {}; }
        }

        /* Which editor control carries which field name. Only the fields a
         * scope can forbid need naming: everything else is simply editable and
         * this function never looks at it. */
        var CONTROLS = {
            date: ['date'],
            capacity: ['capacity']
        };

        function controlsFor(names) {
            var out = [];
            names.forEach(function (n) {
                out = out.concat(Array.prototype.slice.call(form.querySelectorAll('[name="' + n + '"]')));
            });
            return out;
        }

        /* The wrapper a field's explanation belongs under, closest first. Only
         * used to place the note now that nothing is locked per field, so a
         * control with no wrapper simply gets its note as a sibling. */
        function fieldWrapOf(el) {
            var node = el.parentElement;
            while (node && node !== form) {
                if (node.classList && node.classList.contains('uc-field')) {
                    return node;
                }
                node = node.parentElement;
            }
            return el.parentElement;
        }

        /* The fields this scope forbids, disabled, each with its reason.
         *
         * "this event only" forbids nothing: an event edited on its own can
         * have its date and its capacity changed like anything else, so the
         * list the server sent is only consulted for a bulk edit. */
        function lockForbidden(scope) {
            if (scope !== 'all_upcoming') {
                return;
            }
            Object.keys(locked).forEach(function (field) {
                var els = controlsFor(CONTROLS[field] || [field]);
                if (!els.length) {
                    return;   // not on this form: nothing to say and nothing to lock
                }
                var wraps = [];
                els.forEach(function (el) {
                    el.disabled = true;
                    el.setAttribute('aria-disabled', 'true');
                    var wrap = fieldWrapOf(el);
                    if (wrap && wraps.indexOf(wrap) === -1) { wraps.push(wrap); }
                });
                wraps.forEach(function (wrap) {
                    wrap.classList.add('uc-field-nobulk');
                    var why = document.createElement('p');
                    why.className = 'uc-field-note uc-field-note-locked';
                    why.textContent = locked[field] || 'Not available when editing several occurrences.';
                    /* AFTER THE LABEL, NOT INSIDE IT. Every .uc-field on this
                     * form is a <label>, and anything inside a label is part of
                     * that label's accessible name: appended as a child, this
                     * sentence turned the field's name into "Capacity Some of
                     * these dates already have RSVPs against them, and capacity
                     * is counted per date." for anybody using a screen reader.
                     * It is a note about the control, not a name for it. */
                    if (wrap.tagName === 'LABEL' && wrap.parentNode) {
                        wrap.parentNode.insertBefore(why, wrap.nextSibling);
                    } else {
                        wrap.appendChild(why);
                    }
                });
            });
        }

        /* ---- The dialog ------------------------------------------------
         *
         * Built here rather than sent by the server, so a browser without
         * <dialog> is never handed markup it cannot open and the block stays
         * the working panel it already is. */
        var dialog = null;
        var answered = false;

        function supportsDialog() {
            var probe = document.createElement('dialog');
            return typeof window.HTMLDialogElement !== 'undefined'
                && typeof probe.showModal === 'function';
        }

        /* Back to where they came from. The referrer when it is a page on this
         * site and not this same page (a save redirects here, so the referrer
         * can be the editor itself), otherwise the events list the server
         * named. history.back() is the last resort: it is the only one that
         * can land on a page outside the portal. */
        function dismiss() {
            var back = choice.getAttribute('data-uc-scope-back') || '';
            var ref = document.referrer || '';

            /*
             * THE SAME SCREEN IS THE SAME SCREEN WHATEVER QUERY STRING IT IS
             * WEARING, and comparing full URLs got that wrong.
             *
             * The loop this caused: arrive at the editor, answer the modal,
             * save. The save redirects back to the editor with ?msg=saved on
             * it, so the referrer (the editor, no msg) did not equal
             * location.href (the editor, with msg), the guard passed, and
             * Cancel navigated to this same editor again. The modal opened.
             * Cancel again. There was no way out except answering.
             */
            var samePage = false;
            if (ref) {
                try {
                    var refUrl = new URL(ref, window.location.href);
                    samePage = (refUrl.origin === window.location.origin)
                        && (refUrl.pathname === window.location.pathname);
                } catch (e) {
                    samePage = false;
                }
            }

            if (ref && ref.indexOf(window.location.origin + '/') === 0 && !samePage) {
                window.location.href = ref;
            } else if (back) {
                window.location.href = back;
            } else {
                window.history.back();
            }
        }

        function openModal() {
            if (!supportsDialog()) {
                return;
            }
            dialog = document.createElement('dialog');
            dialog.className = 'uc-scope-modal';
            dialog.setAttribute('aria-labelledby', 'uc-scope-title');
            dialog.setAttribute('aria-describedby', 'uc-scope-lead');
            document.body.appendChild(dialog);
            dialog.appendChild(choice); // moves it out of the form: see the note above
            if (cancelRow) {
                cancelRow.removeAttribute('hidden');
            }
            document.body.classList.add('uc-modal-open');

            // Escape. Prevented and re-handled so dismissing always leaves,
            // rather than closing the dialog over an editor nothing can be
            // done with.
            dialog.addEventListener('cancel', function (e) {
                e.preventDefault();
                dismiss();
            });

            // Closed any other way, without an answer: same outcome.
            dialog.addEventListener('close', function () {
                document.body.classList.remove('uc-modal-open');
                if (!answered) {
                    dismiss();
                }
            });

            dialog.showModal();

            var first = choice.querySelector('[data-uc-scope]');
            if (first) {
                first.focus();
            }
        }

        function choose(scope, quiet) {
            input.value = scope;
            answered = true;

            /* ONE INSTRUCTION UNLOCKS THE WHOLE FORM, and it is the same one
             * that locked it: the fieldset the server sent disabled. Every
             * control inside it becomes editable at once, and the individual
             * `disabled` attributes on fields a platform owns are untouched by
             * this, because they are their own attributes on their own
             * elements. Then the two the scope forbids are put back. */
            if (fields) {
                fields.removeAttribute('disabled');
            }
            lockForbidden(scope);

            if (dialog) {
                dialog.close();
                dialog.remove();
                dialog = null;
            } else {
                choice.setAttribute('hidden', 'hidden');
            }
            if (banner && bannerText) {
                bannerText.textContent = (scope === 'all_upcoming')
                    ? 'Editing all ' + count + ' upcoming occurrences.'
                    : 'Editing this event only.';
                banner.classList.toggle('uc-scope-banner-all', scope === 'all_upcoming');
                banner.removeAttribute('hidden');
                // Where focus goes when the dialog closes. The banner states
                // the answer, so it is both the sensible landing place for the
                // keyboard and the right thing to have read out next. Not on a
                // load that arrived already answered: there was no question, and
                // moving focus would scroll past the message the save left.
                if (!quiet) {
                    banner.focus();
                }
            }

            /*
             * NO SECOND CONFIRMATION ON THE SAVE BUTTONS (3.39.0).
             *
             * This used to arm one, naming the same count the banner states
             * permanently two inches above it. Answering the question at open
             * and being asked it again on Save is the redundancy the per-field
             * pencils had before 3.23.0, and it has the same answer: the modal
             * decides scope once, the banner reports it, and everything after
             * follows without asking.
             *
             * What replaces it is the banner, which is already there, already
             * says which scope is in force, and already carries a Change
             * control for somebody who wants a different one.
             */
        }

        Array.prototype.forEach.call(choice.querySelectorAll('[data-uc-scope]'), function (btn) {
            btn.addEventListener('click', function () {
                choose(btn.getAttribute('data-uc-scope'));
            });
        });

        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                if (dialog) {
                    dialog.close(); // the close handler leaves, since nothing was answered
                } else {
                    dismiss();
                }
            });
        }

        if (changeBtn) {
            // Reloading is the honest way back: fields that have already been
            // unlocked and typed into cannot be un-typed, and re-locking them
            // while keeping the text would misrepresent what would be saved.
            changeBtn.addEventListener('click', function () {
                /* Drop the scope a save carried in, or the reload would apply
                 * the very answer this button was pressed to change and the
                 * question would never come back. */
                var url = window.location.href.replace(/([?&])edit_scope=[^&]*(&|$)/, '$1').replace(/[?&]$/, '');
                window.location.replace(url);
            });
        }

        /*
         * ALREADY ANSWERED? APPLY IT AND ASK NOTHING (3.41.0).
         *
         * A save redirects back to the editor carrying the scope it used, and
         * the editor asked the question again on that load as though it had
         * never been answered. choose() does everything the answer implies:
         * unlocks the fieldset, re-locks what the scope forbids, and shows the
         * banner with its Change control for somebody who wants a different
         * one. It is called with the dialog never having been built, which its
         * `else` branch already handles by hiding the block.
         */
        var carried = choice.getAttribute('data-uc-scope-answered');
        if (carried === 'this' || carried === 'all_upcoming') {
            choose(carried, true);
            return;
        }

        /* Last, so every listener above is bound before the question can be
         * answered. Everything up to this point works whether or not this
         * does anything. */
        openModal();
    }

    /* ---------------------------------------------------------------------
     * THE RECURRENCE CONTROL.
     *
     * ENHANCEMENT ONLY. The server sends every panel visible and every control
     * a real input, and reads repeat_mode on save. With this function deleted
     * the whole thing still works: you pick a mode, tick days, choose an end,
     * and save. What is added is folding away the panels that do not apply and
     * the live summary line.
     *
     * THE DATE ARITHMETIC IS DUPLICATED HERE, AND THAT IS A REAL RISK. The
     * count in the summary has to be the count that will actually be created,
     * so this mirrors SFAF_Recurrence::dates() step for step: the same week
     * blocks, the same "a month without a fifth Friday is skipped", the same
     * distinction between last and fifth, the same caps, the same merge of
     * hand-picked dates. Two implementations of one rule can drift, so they are
     * cross-checked against each other over a matrix of cases rather than
     * trusted to stay in step by inspection. If you change one, change the
     * other and re-run that check.
     *
     * THE MARKERS BELOW ARE LOAD-BEARING. .claude/recurrence-crosscheck.php
     * slices this file between them and evaluates what it finds, so the check
     * runs against the code that ships rather than against a copy of it that
     * somebody remembered to update. Everything between the markers must be
     * free of DOM access and of anything outside this block, because that is
     * all the harness gives it.
     * ------------------------------------------------------------------- */
    /* --8<-- recurrence engine start --8<-- */
    var UC_MAX_OCCURRENCES = 366;
    var UC_DAY_NAMES = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    function ucParseYmd(s) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(s || ''));
        if (!m) { return null; }
        // UTC throughout, so nothing here can be moved a day by a timezone.
        // The stored dates are plain calendar days and are treated as such.
        return new Date(Date.UTC(+m[1], +m[2] - 1, +m[3]));
    }
    function ucYmd(d) {
        var mm = String(d.getUTCMonth() + 1);
        var dd = String(d.getUTCDate());
        return d.getUTCFullYear() + '-' + (mm.length < 2 ? '0' + mm : mm) + '-' + (dd.length < 2 ? '0' + dd : dd);
    }
    function ucAddDays(d, n) {
        var x = new Date(d.getTime());
        x.setUTCDate(x.getUTCDate() + n);
        return x;
    }
    function ucAddMonths(d, n) {
        var x = new Date(d.getTime());
        // Matches PHP's "+1 month": the 31st of January becomes the 3rd of
        // March rather than being clamped to the 28th. Same overflow, so the
        // two engines agree on the awkward dates as well as the easy ones.
        x.setUTCMonth(x.getUTCMonth() + n);
        return x;
    }
    function ucNthWeekday(year, month, nth, dow) {
        if (nth === -1) {
            var last = new Date(Date.UTC(year, month + 1, 0));
            return ucAddDays(last, -(((last.getUTCDay() - dow) + 7) % 7));
        }
        var first = new Date(Date.UTC(year, month, 1));
        var day = 1 + (((dow - first.getUTCDay()) + 7) % 7) + (nth - 1) * 7;
        var d = new Date(Date.UTC(year, month, day));
        return (d.getUTCMonth() === month) ? d : null;
    }

    /** The mirror of SFAF_Recurrence::clean_dates(). */
    function ucCleanDates(list, after) {
        var seen = {};
        var out = [];
        (list || []).forEach(function (raw) {
            var d = String(raw == null ? '' : raw).replace(/^\s+|\s+$/g, '');
            var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(d);
            if (!m) { return; }
            // A real calendar day, not merely the shape of one. Date.UTC rolls
            // 2026-02-31 forward to March, so the round trip is the check,
            // the same thing checkdate() does on the PHP side.
            var probe = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3]));
            if (ucYmd(probe) !== d) { return; }
            if (after && d <= after) { return; }
            if (seen[d]) { return; }
            seen[d] = true;
            out.push(d);
        });
        out.sort();
        return out;
    }

    /** The mirror of SFAF_Recurrence::merge_dates(). */
    function ucMergeDates(patternDates, extra) {
        var seen = {};
        var out = [];
        (patternDates || []).concat(extra || []).forEach(function (d) {
            if (seen[d]) { return; }
            seen[d] = true;
            out.push(d);
        });
        out.sort();
        return out.slice(0, UC_MAX_OCCURRENCES);
    }

    /**
     * The mirror of SFAF_Recurrence::dates().
     *
     * `extra` is the hand-picked list and is merged in on the same terms the
     * PHP applies: cleaned against the start date, de-duplicated against the
     * pattern's own dates, sorted, and the whole set capped.
     */
    function ucRecurrenceDates(startYmd, endYmd, spec, limit, extra) {
        if (!startYmd) { return []; }
        return ucMergeDates(
            ucPatternDates(startYmd, endYmd, spec, limit),
            ucCleanDates(extra, startYmd)
        );
    }

    /** The mirror of SFAF_Recurrence::pattern_dates(): the cadence alone. */
    function ucPatternDates(startYmd, endYmd, spec, limit) {
        var from = ucParseYmd(startYmd);
        if (!from || !spec || !spec.type) { return []; }
        // A custom schedule has no cadence. Every date it has was chosen by
        // hand and arrives through `extra`.
        if (spec.type === 'custom') { return []; }
        limit = Math.max(0, limit | 0);
        if (!endYmd && limit <= 0) { return []; }

        var stop = endYmd ? ucParseYmd(endYmd) : ucAddMonths(from, 120);
        if (!stop || stop < from) { return []; }

        var cap = limit > 0 ? Math.min(limit, UC_MAX_OCCURRENCES) : UC_MAX_OCCURRENCES;
        var interval = Math.max(1, Math.min(spec.interval || 1, 52));
        var out = [];
        var cur, i;

        if (spec.type === 'daily') {
            cur = from;
            while (out.length < cap) {
                cur = ucAddDays(cur, interval);
                if (cur > stop) { break; }
                out.push(ucYmd(cur));
            }
        } else if (spec.type === 'weekly') {
            var days = (spec.days && spec.days.length) ? spec.days.slice() : [from.getUTCDay()];
            days.sort(function (a, b) { return a - b; });
            var weekStart = ucAddDays(from, -from.getUTCDay());
            var horizon = ucAddDays(stop, 7);
            for (var block = 0; out.length < cap; block++) {
                var base = ucAddDays(weekStart, block * interval * 7);
                if (base > horizon) { break; }
                for (i = 0; i < days.length; i++) {
                    var hit = ucAddDays(base, days[i]);
                    if (hit <= from || hit > stop) { continue; }
                    if (out.length >= cap) { break; }
                    out.push(ucYmd(hit));
                }
                if (block > UC_MAX_OCCURRENCES) { break; }
            }
        } else if (spec.type === 'monthly') {
            cur = from;
            while (out.length < cap) {
                cur = ucAddMonths(cur, interval);
                if (cur > stop) { break; }
                out.push(ucYmd(cur));
            }
        } else if (spec.type === 'monthly_nth') {
            var nth = spec.nth, dow = spec.dow;
            if (!nth || dow < 0) {
                nth = Math.ceil(from.getUTCDate() / 7);
                dow = from.getUTCDay();
            }
            var cursor = new Date(Date.UTC(from.getUTCFullYear(), from.getUTCMonth(), 1));
            for (i = 0; i < UC_MAX_OCCURRENCES && out.length < cap; i++) {
                cursor = ucAddMonths(cursor, 1);
                if (cursor > stop) { break; }
                var got = ucNthWeekday(cursor.getUTCFullYear(), cursor.getUTCMonth(), nth, dow);
                if (!got || got > stop || got <= from) { continue; }
                out.push(ucYmd(got));
            }
        }
        return out;
    }

    /** The mirror of SFAF_Recurrence::pattern_label(). */
    function ucRecurrenceLabel(spec, startYmd) {
        var from = ucParseYmd(startYmd);
        var interval = Math.max(1, spec.interval || 1);
        var i, list;

        if (spec.type === 'custom') { return 'On chosen dates'; }
        if (spec.type === 'daily') {
            return interval === 1 ? 'Every day' : 'Every ' + interval + ' days';
        }
        if (spec.type === 'weekly') {
            var days = (spec.days && spec.days.length) ? spec.days.slice() : (from ? [from.getUTCDay()] : []);
            days.sort(function (a, b) { return a - b; });
            list = [];
            for (i = 0; i < days.length; i++) { list.push(UC_DAY_NAMES[days[i]]); }
            var on = list.length ? ' on ' + ucJoinWords(list) : '';
            if (interval === 1) { return 'Every week' + on; }
            if (interval === 2 && days.length === 1) { return 'Every other ' + UC_DAY_NAMES[days[0]]; }
            return 'Every ' + interval + ' weeks' + on;
        }
        if (spec.type === 'monthly') {
            var every = interval === 1 ? 'Every month' : 'Every ' + interval + ' months';
            // "on day 4". No ordinal: see SFAF_Recurrence::pattern_label(), whose
            // words this has to match exactly or the cross-check fails.
            return from ? every + ' on day ' + from.getUTCDate() : every;
        }
        if (spec.type === 'monthly_nth') {
            var nth = spec.nth, dow = spec.dow;
            if (!nth || dow < 0) {
                if (!from) { return 'Every month, on the same weekday'; }
                nth = Math.ceil(from.getUTCDate() / 7);
                dow = from.getUTCDay();
            }
            var words = { '1': 'first', '2': 'second', '3': 'third', '4': 'fourth', '5': 'fifth', '-1': 'last' };
            return 'Every ' + (words[String(nth)] || 'first') + ' ' + UC_DAY_NAMES[dow] + ' of the month';
        }
        return '';
    }
    function ucJoinWords(list) {
        if (!list.length) { return ''; }
        if (list.length === 1) { return list[0]; }
        if (list.length === 2) { return list[0] + ' and ' + list[1]; }
        // The serial comma, matching SFAF_Recurrence::join_words(). The
        // cross-check compares this function's output against that one's, so
        // they change together.
        return list.slice(0, -1).join(', ') + ', and ' + list[list.length - 1];
    }
    function ucPrettyDate(ymd) {
        var d = ucParseYmd(ymd);
        if (!d) { return ymd; }
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        // "Aug 4, 2026". The comma was missing, and this is the same 'M j, Y'
        // that sfaf_ap_date( ..., 'short_year' ) renders on the PHP side: these
        // dates sit in the same schedule editor as the ones the server writes.
        return months[d.getUTCMonth()] + ' ' + d.getUTCDate() + ', ' + d.getUTCFullYear();
    }
    function ucPlural(n, one, many) { return n === 1 ? one : many; }

    /**
     * The mirror of SFAF_Recurrence::summary().
     *
     * The sentence AND the number, from one function, because the number is a
     * promise about how many posts a save is going to create and the sentence
     * is what somebody reads instead of counting. Splitting them is how a
     * summary comes to say 21 while the generator makes 23.
     */
    function ucRecurrenceSummary(startYmd, endYmd, spec, limit, extra, tail) {
        if (!spec || !spec.type) {
            return 'Does not repeat. One event will be created.';
        }
        if (!startYmd) {
            return 'Set the event date first, since every repeat is counted from it.';
        }

        var clean = ucCleanDates(extra, startYmd);
        var made = ucRecurrenceDates(startYmd, endYmd, spec, limit, clean);
        var total = made.length + 1;   // the event itself is the first occurrence

        if (spec.type === 'custom') {
            if (!clean.length) {
                return 'Add the dates this happens on.';
            }
            return total + ' ' + ucPlural(total, 'date', 'dates') + '. '
                + total + ' ' + ucPlural(total, 'event', 'events') + ' will be created.';
        }

        // The extras that ADD a date, not the ones in the box: a date the
        // pattern already produces is one event, so counting it here would
        // announce an event that is not going to exist. See the PHP note.
        var fromPattern = ucPatternDates(startYmd, endYmd, spec, limit);
        var net = clean.filter(function (d) { return fromPattern.indexOf(d) === -1; });
        var plus = '';
        if (net.length) {
            plus = ', plus ' + net.length + ' extra ' + ucPlural(net.length, 'date', 'dates');
        }

        return ucRecurrenceLabel(spec, startYmd) + (tail || '') + plus + '. '
            + total + ' ' + ucPlural(total, 'event', 'events') + ' will be created.';
    }
    /* --8<-- recurrence engine end --8<-- */

    function initRecurrence() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-uc-repeat]'), function (root) {
            var summary = root.querySelector('[data-uc-repeat-summary]');
            var panels = {};
            Array.prototype.forEach.call(root.querySelectorAll('[data-uc-repeat-panel]'), function (p) {
                panels[p.getAttribute('data-uc-repeat-panel')] = p;
            });
            // The date the event itself is on. Every pattern is anchored to it,
            // and it can change while this control is open, so it is read from
            // the form each time rather than captured once.
            var dateInput = document.querySelector('input[name="date"]');

            function startDate() {
                if (dateInput && dateInput.value) { return dateInput.value; }
                return root.getAttribute('data-uc-repeat-date') || '';
            }
            function mode() {
                var on = root.querySelector('[data-uc-repeat-mode]:checked');
                return on ? on.value : '';
            }
            function chosenDays() {
                var out = [];
                Array.prototype.forEach.call(root.querySelectorAll('[data-uc-repeat-day]:checked'), function (b) {
                    out.push(parseInt(b.value, 10));
                });
                return out;
            }
            function currentSpec() {
                var m = mode();
                if (m === 'custom') { return { type: 'custom', interval: 1, days: [] }; }
                if (m === 'daily') { return { type: 'daily', interval: 1 }; }
                if (m === 'weekly') {
                    var n = parseInt((root.querySelector('[name="repeat_weekly_interval"]') || {}).value, 10);
                    return { type: 'weekly', interval: (n > 0 ? n : 1), days: chosenDays() };
                }
                if (m === 'monthly') {
                    var sub = root.querySelector('[data-uc-repeat-monthly]:checked');
                    if (sub && sub.value === 'nth') {
                        return {
                            type: 'monthly_nth',
                            nth: parseInt((root.querySelector('[name="repeat_nth"]') || {}).value, 10) || 1,
                            dow: parseInt((root.querySelector('[name="repeat_nth_dow"]') || {}).value, 10)
                        };
                    }
                    return { type: 'monthly', interval: 1 };
                }
                return null;
            }
            function ends() {
                var on = root.querySelector('[data-uc-repeat-ends]:checked');
                return on ? on.value : 'never';
            }

            /* ---- The dates picker -----------------------------------------
             *
             * ONE LIST, TWO MEANINGS, AND THE MEANING IS THE MODE. Under Custom
             * it is the schedule; beside a pattern it is the dates the pattern
             * does not cover. Same markup, same repeat_dates[] field name, same
             * parser on the server, so there is no second idea of what a chosen
             * date is.
             *
             * EACH ROW CARRIES A HIDDEN INPUT rather than the list being
             * serialised on submit. A hidden input is a real form field: it
             * survives a browser restoring the form, it needs no submit
             * handler, and if this script throws after the rows are built the
             * dates still post. Removing a row removes its field, which is the
             * whole of what "remove" has to mean.
             *
             * THE FOUR SERVER-RENDERED SLOTS ARE THE NO-SCRIPT PATH and are
             * hidden here rather than emptied: a hidden input with no value
             * posts an empty string, which clean_dates() drops, so leaving them
             * in place costs nothing and keeps the markup honest for anybody
             * reading it with script switched off.
             */
            var datesPanel = panels.dates;
            var addRow = root.querySelector('[data-uc-dates-add]');
            var addInput = root.querySelector('[data-uc-dates-input]');
            var addBtn = root.querySelector('[data-uc-dates-addbtn]');
            var list = root.querySelector('[data-uc-dates-list]');
            var slots = root.querySelector('[data-uc-dates-slots]');
            var datesLabel = root.querySelector('[data-uc-dates-label]');
            var chosen = [];

            if (addRow) { addRow.removeAttribute('hidden'); }
            if (slots) { slots.hidden = true; }

            function renderDates() {
                if (!list) { return; }
                list.textContent = '';

                /* THE EVENT'S OWN DATE IS SHOWN AS THE FIRST ROW IN CUSTOM
                 * MODE, and it is not removable. The summary says "5 dates" and
                 * counts the event itself as one of them, so five rows have to
                 * be on screen or the sentence is describing something the
                 * manager cannot see. Beside a pattern it is not shown, because
                 * there the list means "extra" and the event's date is not one
                 * of the extras. */
                var start = startDate();
                if (mode() === 'custom' && start) {
                    var own = document.createElement('li');
                    own.className = 'uc-dates-row uc-dates-row-own';
                    var ownText = document.createElement('span');
                    ownText.className = 'uc-dates-when';
                    ownText.textContent = ucPrettyDate(start);
                    var ownTag = document.createElement('span');
                    ownTag.className = 'uc-dates-own-tag';
                    ownTag.textContent = "the event's own date";
                    own.appendChild(ownText);
                    own.appendChild(ownTag);
                    list.appendChild(own);
                }

                chosen.forEach(function (ymd) {
                    var li = document.createElement('li');
                    li.className = 'uc-dates-row';

                    var hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'repeat_dates[]';
                    hidden.value = ymd;

                    var when = document.createElement('span');
                    when.className = 'uc-dates-when';
                    when.textContent = ucPrettyDate(ymd);

                    var remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'uc-link-danger uc-btn-sm';
                    remove.textContent = 'Remove';
                    remove.setAttribute('aria-label', 'Remove ' + ucPrettyDate(ymd));
                    remove.addEventListener('click', function () {
                        chosen = chosen.filter(function (d) { return d !== ymd; });
                        renderDates();
                        refresh();
                        if (addInput) { addInput.focus(); }
                    });

                    li.appendChild(hidden);
                    li.appendChild(when);
                    li.appendChild(remove);
                    list.appendChild(li);
                });
            }

            function addDate() {
                if (!addInput) { return; }
                // Cleaned by the same rules the server uses, against the event's
                // own date, so a date the save would silently drop is refused
                // here instead of appearing in a list and then not existing.
                var got = ucCleanDates([addInput.value], startDate());
                if (!got.length) { return; }
                if (chosen.indexOf(got[0]) === -1) {
                    chosen.push(got[0]);
                    chosen.sort();
                }
                addInput.value = '';
                renderDates();
                refresh();
            }

            if (addBtn) { addBtn.addEventListener('click', addDate); }
            if (addInput) {
                // Enter in a date field would otherwise submit the whole form,
                // which on this screen creates the event.
                addInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        addDate();
                    }
                });
            }

            /* THE DATES THIS WOULD CREATE, ON THE ROOT (3.105.0), for anything
             * else on the page that has to ask about them: the closed-day line
             * reads this rather than running the engine a second time with its
             * own idea of the pattern. Empty whenever the summary cannot count. */
            function publishDates(list) {
                root.setAttribute('data-uc-repeat-dates', (list || []).join(' '));
            }

            function refresh() {
                publishDates([]);
                var m = mode();
                if (panels.weekly) { panels.weekly.hidden = (m !== 'weekly'); }
                if (panels.monthly) { panels.monthly.hidden = (m !== 'monthly'); }
                // No cadence under Custom, so nothing for "Ends" to bound.
                if (panels.ends) { panels.ends.hidden = (m === '' || m === 'custom'); }
                if (datesPanel) { datesPanel.hidden = (m === ''); }
                if (datesLabel) {
                    datesLabel.textContent = (m === 'custom') ? 'Dates' : 'Extra dates';
                }

                if (!summary) { return; }
                var spec = currentSpec();
                var start = startDate();

                // The two prompts that are about a control rather than about a
                // count, so they are answered before the engine is asked for a
                // number it cannot produce.
                if (spec && spec.type === 'weekly' && !spec.days.length) {
                    summary.textContent = 'Pick at least one day of the week.';
                    return;
                }

                var how = ends(), until = '', limit = 0, tail = '';
                if (spec && spec.type !== 'custom' && start) {
                    if (how === 'on') {
                        until = (root.querySelector('[name="repeat_until"]') || {}).value || '';
                        if (!until) {
                            summary.textContent = 'Choose the date it runs until.';
                            return;
                        }
                        tail = ', until ' + ucPrettyDate(until);
                    } else if (how === 'after') {
                        var total = parseInt((root.querySelector('[name="repeat_count"]') || {}).value, 10);
                        if (!(total > 1)) {
                            summary.textContent = 'Choose how many occurrences there should be.';
                            return;
                        }
                        limit = total - 1;
                    } else {
                        limit = 52;      // must equal SFAF_Portal::REPEAT_OPEN_ENDED_LIMIT
                        tail = ', for a year';
                    }
                }

                if (spec && spec.type && start) {
                    publishDates(ucRecurrenceDates(start, until, spec, limit, ucCleanDates(chosen, start)));
                }
                summary.textContent = ucRecurrenceSummary(start, until, spec, limit, chosen, tail);
            }

            root.addEventListener('change', refresh);
            root.addEventListener('input', refresh);
            /* THE TICKED WEEKDAY FOLLOWS THE DATE ON A NEW EVENT (3.107.0),
             * until somebody touches a weekday tick by hand; after that the
             * ticks are theirs. The server marks the control only on Add event,
             * so Edit event is never moved. */
            var followDate = root.hasAttribute('data-uc-repeat-follow');
            if (followDate) {
                Array.prototype.forEach.call(root.querySelectorAll('[data-uc-repeat-day]'), function (b) {
                    b.addEventListener('change', function () { followDate = false; });
                });
            }
            function followWeekday() {
                if (!followDate) { return; }
                var d = ucParseYmd(startDate());
                if (!d) { return; }
                var dow = d.getUTCDay();
                Array.prototype.forEach.call(root.querySelectorAll('[data-uc-repeat-day]'), function (b) {
                    b.checked = (parseInt(b.value, 10) === dow);
                });
            }

            if (dateInput) {
                dateInput.addEventListener('change', function () {
                    followWeekday();
                    // The event's own date anchors everything, and moving it
                    // can make a chosen date invalid (on or before it). Re-clean
                    // rather than leaving a row that will be dropped on save.
                    chosen = ucCleanDates(chosen, startDate());
                    renderDates();
                    refresh();
                });
            }
            renderDates();
            refresh();
        });
    }

    /* ---------------------------------------------------------------------
     * SERIES PREFILL, AT EVENT CREATION (3.38.0).
     *
     * Choosing a series offers to fill the rest of the form in from it. Every
     * value is written straight into the fields on this page: nothing posts,
     * nothing redirects, and nothing already typed is lost by pressing it. That
     * is the FAQ set picker's shape and it is deliberate, because 3.3.0 found
     * that a control which applies by posting discards unsaved edits and people
     * then stop using it.
     *
     * IT ASKS BEFORE OVERWRITING. Every ticked box names a field; any of those
     * fields that already has something in it is listed by name in a confirm
     * before a single one is written. The picker being first on the form means
     * this is usually nothing, and "usually" is not a guarantee.
     *
     * THE DATE IS NOT HERE. It is not in the payload, so there is no box to
     * tick and nothing a later change could expose.
     * ------------------------------------------------------------------- */
    /* ---------------------------------------------------------------------
     * THE CLOSED-DAY WARNING (3.105.0).
     *
     * A LINE, AND ON PUBLISH ONE QUESTION; NEVER A REFUSAL. Closures are
     * calendar-wide and plenty of events rightly fall on one, so nothing here
     * can stop a save. The line appears under the date as soon as a date on a
     * closure is picked, and for a repeating event it names every generated
     * date that falls on one, read off the recurrence control's own list.
     *
     * THE QUESTION IS ON THE FORM'S SUBMIT, NOT ON THE BUTTON'S CLICK. Three
     * other questions are bound to the save buttons' clicks and replay a click
     * when answered; a replayed submit (resubmit) reaches only submit
     * listeners, so this cannot make any of them ask twice. It listens in the
     * capture phase so it runs before the other submit listeners on the form,
     * and it stops them for the submit it holds; they run on the replay.
     *
     * "YES" IS REMEMBERED UNTIL THE FORM CHANGES, not for one submit, because
     * a later submit listener may itself hold the submit and replay it, and
     * that replay must not bring this question back. Changing anything on the
     * form clears it, since the dates may be what changed.
     *
     * Save draft never asks: it puts nothing in front of anybody.
     * ------------------------------------------------------------------- */
    function initClosedDays() {
        var dataNode = document.querySelector('script[data-uc-closures]');
        var line = document.querySelector('[data-uc-closed-warn]');
        if (!dataNode || !line) { return; }
        var closures;
        try {
            closures = JSON.parse(dataNode.textContent || '[]');
        } catch (e) {
            return;
        }
        var form = line.closest('form');
        var dateInput = form ? form.querySelector('input[name="date"]') : null;
        if (!form || !dateInput) { return; }
        var repeat = form.querySelector('[data-uc-repeat]');

        function closureOn(ymd) {
            for (var i = 0; i < closures.length; i++) {
                if (ymd >= closures[i].start && ymd <= closures[i].end) { return closures[i]; }
            }
            return null;
        }
        function hits() {
            var all = [];
            if (dateInput.value) { all.push(dateInput.value); }
            if (repeat) {
                (repeat.getAttribute('data-uc-repeat-dates') || '').split(' ').forEach(function (d) {
                    if (d && all.indexOf(d) === -1) { all.push(d); }
                });
            }
            all.sort();
            var out = [];
            all.forEach(function (d) {
                var c = closureOn(d);
                if (c) { out.push(ucPrettyDate(d) + (c.name ? ' (' + c.name + ')' : '')); }
            });
            return out;
        }
        function sentence(list) {
            return 'SFAF is closed on ' + ucJoinWords(list) + '.';
        }
        function refresh() {
            var list = hits();
            line.textContent = list.length ? sentence(list) : '';
            line.hidden = !list.length;
        }

        // On the document, so these run after the recurrence control has
        // republished its dates for the same change.
        document.addEventListener('change', refresh);
        document.addEventListener('input', refresh);
        refresh();

        var answered = false;
        form.addEventListener('change', function () { answered = false; });
        form.addEventListener('input', function () { answered = false; });
        form.addEventListener('submit', function (e) {
            var by = e.submitter;
            if (!by || by.name !== 'save_mode' || by.value !== 'publish' || answered) { return; }
            var list = hits();
            if (!list.length) { return; }
            e.preventDefault();
            e.stopImmediatePropagation();
            ucConfirm('SFAF is closed on ' + ucJoinWords(list) + '. Hold the event anyway?', by, function () {
                answered = true;
                resubmit(form, by);
            });
        }, true);
    }

    /* ---------------------------------------------------------------------
     * THE DONATE LIST (3.105.0).
     *
     * Custom shows the event's own link box and every other entry hides it.
     * Hidden, not disabled: the box still posts, so a campaign link typed and
     * then set aside is kept for the next time Custom is chosen.
     *
     * The first entry says which link the event inherits, and that depends on
     * the series select above it, so it is renamed when the series changes.
     * Which series have a link of their own is on the select, from the server.
     * ------------------------------------------------------------------- */
    function initDonateChoice() {
        var select = document.querySelector('[data-uc-donate-choice]');
        if (!select) { return; }
        var box = document.querySelector('[data-uc-donate-custom]');
        var inherit = select.querySelector('[data-uc-donate-inherit]');
        var linked = [];
        try {
            linked = JSON.parse(select.getAttribute('data-uc-donate-series-links') || '[]');
        } catch (e) {
            linked = [];
        }

        function showBox() {
            if (box) { box.hidden = (select.value !== 'custom'); }
        }
        select.addEventListener('change', showBox);
        showBox();

        var series = select.form ? select.form.querySelector('[name="series"]') : null;
        if (series && inherit) {
            series.addEventListener('change', function () {
                inherit.textContent = linked.indexOf(String(series.value)) > -1 ? 'Series link' : 'SFAF default';
            });
        }
    }

    /* ---------------------------------------------------------------------
     * EDITORS WITH TOKEN CHIPS (3.106.0; shared since 3.110.0).
     *
     * Every textarea in form carrying data-uc-tpl-text gets a contenteditable
     * editor beside it; the textarea stays the real field, hidden, written on
     * every change and before the form is sent, so with no script the boxes
     * are what somebody edits. Tokens are contenteditable=false chips that
     * cannot be typed over: typing while a selection holds a chip is refused,
     * and Backspace or Delete next to a chip marks it first and removes it on
     * the second press. The buttons in scope carrying data-uc-tpl-token insert
     * a chip where the cursor was. labels: token => the words on its chip.
     *
     * Used by the Email Templates screen and by Email registrants on the RSVP
     * list. Returns the editors by field name, fill(editor, text) and
     * sync(name).
     * ------------------------------------------------------------------ */
    function chipEditors(scope, form, labels) {
        var editors = {};
        var lastEditor = null;

        function chip(token) {
            var span = document.createElement('span');
            span.className = 'uc-tpl-chip';
            span.setAttribute('contenteditable', 'false');
            span.setAttribute('data-token', token);
            span.textContent = labels[token] ? labels[token] : token;
            return span;
        }
        function decode(s) {
            var t = document.createElement('textarea');
            t.innerHTML = s;
            return t.value;
        }
        function fill(ed, text) {
            ed.textContent = '';
            if (!ed.hasAttribute('data-uc-tpl-rich')) {
                String(text || '').split(/(\{[a-z_]+\})/).forEach(function (part) {
                    var m = part.match(/^\{([a-z_]+)\}$/);
                    ed.appendChild(m ? chip(m[1]) : document.createTextNode(part));
                });
                return;
            }
            // A rich message (3.110.2): bold, italics and links rebuilt as elements.
            var stack = [ed];
            String(text || '').split(/(\{[a-z_]+\}|<\/?(?:strong|b|em|i)>|<a href="[^"]*">|<\/a>)/i).forEach(function (part) {
                if (!part) { return; }
                var top = stack[stack.length - 1];
                var tok = part.match(/^\{([a-z_]+)\}$/);
                var open = part.match(/^<(strong|b|em|i)>$/i);
                var link = part.match(/^<a href="([^"]*)">$/i);
                if (tok) { top.appendChild(chip(tok[1])); return; }
                if (open || link) {
                    var el = document.createElement(link ? 'a' : (/^(strong|b)$/i.test(open[1]) ? 'strong' : 'em'));
                    if (link) { el.setAttribute('href', decode(link[1])); }
                    top.appendChild(el);
                    stack.push(el);
                    return;
                }
                if (/^<\//.test(part)) { if (stack.length > 1) { stack.pop(); } return; }
                top.appendChild(document.createTextNode(decode(part)));
            });
        }
        function esc(s) { return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
        function serialise(ed) {
            var out = '';
            var rich = ed.hasAttribute('data-uc-tpl-rich');
            (function walk(n) {
                Array.prototype.forEach.call(n.childNodes, function (c) {
                    if (c.nodeType === 3) { out += rich ? esc(c.nodeValue) : c.nodeValue; return; }
                    if (c.nodeType !== 1) { return; }
                    if (c.hasAttribute('data-token')) { out += '{' + c.getAttribute('data-token') + '}'; return; }
                    if (rich && /^(STRONG|B|EM|I|A)$/.test(c.tagName)) {
                        var tag = c.tagName === 'A' ? 'a' : (/^(STRONG|B)$/.test(c.tagName) ? 'strong' : 'em');
                        out += tag === 'a' ? '<a href="' + esc(c.getAttribute('href') || '').replace(/"/g, '&quot;') + '">' : '<' + tag + '>';
                        walk(c);
                        out += '</' + tag + '>';
                        return;
                    }
                    if (c.tagName === 'BR') { out += '\n'; return; }
                    if ((c.tagName === 'DIV' || c.tagName === 'P') && out !== '' && out.slice(-1) !== '\n') { out += '\n'; }
                    walk(c);
                });
            })(ed);
            return out.replace(/ /g, ' ');
        }
        function chipBeside(ed, back) {
            var sel = window.getSelection();
            if (!sel || !sel.rangeCount || !sel.isCollapsed) { return null; }
            var n = sel.anchorNode, o = sel.anchorOffset, sib = null;
            if (n.nodeType === 3) {
                if (back && o === 0) { sib = n.previousSibling; }
                if (!back && o === n.nodeValue.length) { sib = n.nextSibling; }
            } else {
                sib = back ? n.childNodes[o - 1] : n.childNodes[o];
            }
            return (sib && sib.nodeType === 1 && sib.hasAttribute('data-token')) ? sib : null;
        }
        function selectionHasChip(ed) {
            var sel = window.getSelection();
            if (!sel || !sel.rangeCount || sel.isCollapsed) { return false; }
            var r = sel.getRangeAt(0);
            return Array.prototype.some.call(ed.querySelectorAll('[data-token]'), function (c) { return r.intersectsNode(c); });
        }
        function sync(name) {
            var box = form.querySelector('[data-uc-tpl-text="' + name + '"]');
            if (box && editors[name]) { box.value = serialise(editors[name]); }
        }

        Array.prototype.forEach.call(form.querySelectorAll('[data-uc-tpl-text]'), function (box) {
            var name = box.getAttribute('data-uc-tpl-text');
            var ed = document.createElement('div');
            ed.className = 'uc-tpl-editor' + (name === 'subject' ? ' uc-tpl-editor-line' : '');
            ed.setAttribute('contenteditable', 'true');
            ed.setAttribute('role', 'textbox');
            if (name !== 'subject') { ed.setAttribute('aria-multiline', 'true'); }
            ed.setAttribute('data-uc-tpl-editor', name);
            if (box.hasAttribute('data-uc-tpl-rich')) { ed.setAttribute('data-uc-tpl-rich', ''); }
            var label = box.closest('label');
            var labelText = label ? (label.querySelector('.uc-field-label') || {}).textContent : name;
            ed.setAttribute('aria-label', labelText || name);
            fill(ed, box.value);
            box.hidden = true;
            box.parentNode.insertBefore(ed, box.nextSibling);
            editors[name] = ed;

            ed.addEventListener('focus', function () { lastEditor = ed; });
            ed.addEventListener('keydown', function (e) {
                if (name === 'subject' && e.key === 'Enter') { e.preventDefault(); return; }
                if (e.key !== 'Backspace' && e.key !== 'Delete') {
                    Array.prototype.forEach.call(ed.querySelectorAll('.is-armed'), function (c) { c.classList.remove('is-armed'); });
                    return;
                }
                if (selectionHasChip(ed)) { e.preventDefault(); return; }
                var c = chipBeside(ed, e.key === 'Backspace');
                if (!c) { return; }
                e.preventDefault();
                if (c.classList.contains('is-armed')) {
                    c.parentNode.removeChild(c);
                    sync(name);
                } else {
                    c.classList.add('is-armed');
                }
            });
            ed.addEventListener('beforeinput', function (e) {
                if (selectionHasChip(ed)) { e.preventDefault(); }
            });
            ed.addEventListener('paste', function (e) {
                e.preventDefault();
                var text = (e.clipboardData || window.clipboardData).getData('text');
                document.execCommand('insertText', false, text);
            });
            ed.addEventListener('input', function () { sync(name); });
        });

        Array.prototype.forEach.call(scope.querySelectorAll('[data-uc-tpl-token]'), function (btn) {
            btn.addEventListener('click', function () {
                var ed = lastEditor || editors.intro;
                if (!ed) { return; }
                ed.focus();
                var sel = window.getSelection();
                var c = chip(btn.getAttribute('data-uc-tpl-token'));
                if (sel && sel.rangeCount && ed.contains(sel.anchorNode) && !selectionHasChip(ed)) {
                    var r = sel.getRangeAt(0);
                    r.deleteContents();
                    r.insertNode(c);
                    r.setStartAfter(c);
                    r.collapse(true);
                    sel.removeAllRanges();
                    sel.addRange(r);
                } else {
                    ed.appendChild(c);
                }
                sync(ed.getAttribute('data-uc-tpl-editor'));
            });
        });

        return { editors: editors, fill: fill, sync: sync, syncAll: function () { Object.keys(editors).forEach(sync); } };
    }

    /* ---------------------------------------------------------------------
     * THE EMAIL TEMPLATES SCREEN (3.106.0).
     *
     * Every preview arrives rendered, by the builder that sends, in the JSON
     * block; picking a message or a language only swaps which one is shown,
     * so nothing is drawn here that the server did not draw.
     *
     * THE TOKENS ARE CHIPS THAT CANNOT BE TYPED OVER OR DELETED BY ACCIDENT.
     * Each is a contenteditable=false span. Typing while a selection holds a
     * chip is refused; Backspace or Delete next to a chip marks it first and
     * removes it only on the second press. The text boxes underneath stay the
     * real fields: each editor writes its text, with {tokens}, back into its
     * box on every change and before the form is sent, and with no script the
     * boxes are what somebody edits.
     * ------------------------------------------------------------------- */
    function initEmailTemplates() {
        var root = document.querySelector('[data-uc-tpl]');
        var node = root ? root.querySelector('[data-uc-tpl-data]') : null;
        if (!root || !node) { return; }
        var data;
        try {
            data = JSON.parse(node.textContent || '{}');
        } catch (e) {
            return;
        }
        var state = {
            key: root.getAttribute('data-uc-tpl-key'),
            variant: root.getAttribute('data-uc-tpl-variant'),
            lang: (root.querySelector('[data-uc-tpl-lang]') || {}).value || 'en'
        };
        var form = root.querySelector('[data-uc-tpl-form]');
        var preview = root.querySelector('[data-uc-tpl-preview]');
        var subjectOut = root.querySelector('[data-uc-tpl-subject]');
        var stateOut = root.querySelector('[data-uc-tpl-state]');
        var editBtn = root.querySelector('[data-uc-tpl-edit]');

        // The editors and their chips are chipEditors()'s (3.110.0), shared with Email registrants.
        var chips = chipEditors(root, form, data.tokens || {});
        var editors = chips.editors;
        var fill = chips.fill;
        var sync = chips.sync;

        form.addEventListener('submit', function () {
            Object.keys(editors).forEach(sync);
        });

        function show() {
            var m = data.messages[state.key + '|' + state.variant + '|' + state.lang];
            if (!m) { return; }
            preview.setAttribute('srcdoc', m.html);
            subjectOut.textContent = m.subject;
            stateOut.textContent = m.overridden ? 'Edited on this site.' : 'The shipped text.';
            form.querySelector('[data-uc-tpl-field="key"]').value = state.key;
            form.querySelector('[data-uc-tpl-field="variant"]').value = state.variant;
            form.querySelector('[data-uc-tpl-field="lang"]').value = state.lang;
            ['subject', 'intro', 'closing'].forEach(function (f) {
                var box = form.querySelector('[data-uc-tpl-text="' + f + '"]');
                if (box) { box.value = m.fields[f] || ''; }
                if (editors[f]) { fill(editors[f], m.fields[f] || ''); }
            });
            var allowed = (data.catalog[state.key] || {}).tokens || [];
            Array.prototype.forEach.call(root.querySelectorAll('[data-uc-tpl-token]'), function (b) {
                b.hidden = allowed.indexOf(b.getAttribute('data-uc-tpl-token')) === -1;
            });
            Array.prototype.forEach.call(root.querySelectorAll('[data-uc-tpl-pick]'), function (b) {
                b.setAttribute('aria-pressed', b.getAttribute('data-uc-tpl-pick') === state.key + '|' + state.variant ? 'true' : 'false');
            });
        }

        Array.prototype.forEach.call(root.querySelectorAll('[data-uc-tpl-pick]'), function (b) {
            b.addEventListener('click', function () {
                var p = b.getAttribute('data-uc-tpl-pick').split('|');
                state.key = p[0];
                state.variant = p[1];
                show();
            });
        });
        var langSel = root.querySelector('[data-uc-tpl-lang]');
        if (langSel) {
            langSel.addEventListener('change', function () {
                state.lang = langSel.value;
                show();
            });
        }
        if (editBtn) {
            editBtn.addEventListener('click', function () {
                var open = form.hidden;
                form.hidden = !open;
                editBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open && editors.intro) { editors.intro.focus(); }
            });
        }
        show();
    }

    /* THE EVENT'S LANGUAGE FOLLOWS ITS SERIES (3.106.0) until somebody picks
     * one here, or the event already has its own. The series' defaults come
     * from the server on the select. */
    function initEventLanguage() {
        var select = document.querySelector('[data-uc-event-language]');
        if (!select) { return; }
        var byseries = {};
        try {
            byseries = JSON.parse(select.getAttribute('data-uc-series-langs') || '{}');
        } catch (e) {
            byseries = {};
        }
        var picked = select.hasAttribute('data-uc-own');
        select.addEventListener('change', function () { picked = true; });
        var series = select.form ? select.form.querySelector('[name="series"]') : null;
        if (!series) { return; }
        series.addEventListener('change', function () {
            if (picked) { return; }
            select.value = byseries[String(series.value)] || 'en';
        });
    }

    function initSeriesPrefill() {
        var root = document.querySelector('[data-uc-series-prefill]');
        if (!root) { return; }

        var select = root.querySelector('[data-uc-series-select]');
        var panel = root.querySelector('[data-uc-prefill-panel]');
        var optsBox = root.querySelector('[data-uc-prefill-opts]');
        var nameOut = root.querySelector('[data-uc-prefill-name]');
        var applyBtn = root.querySelector('[data-uc-prefill-apply]');
        var noneBtn = root.querySelector('[data-uc-prefill-none]');
        var said = root.querySelector('[data-uc-prefill-said]');
        var dataNode = root.querySelector('[data-uc-prefill-data]');
        if (!select || !panel || !optsBox || !dataNode) { return; }

        var data;
        try {
            data = JSON.parse(dataNode.textContent || '{}');
        } catch (e) {
            return; // Without the payload there is nothing to offer.
        }

        var form = select.form || document.querySelector('form.uc-form');
        if (!form) { return; }

        /* The five boxes render_location_field() draws under "A different
         * location", by the names the save reads. */
        var LOCATION_BOXES = ['location_name', 'location_street', 'location_city', 'location_state', 'location_zip'];

        /*
         * WHAT EACH OPTION IS: a label, the payload keys it reads, and the
         * functions that read and write the form. Keeping read and write beside
         * each other is what makes the overwrite check honest: the thing that
         * decides "is this field already filled" is the same thing that will
         * write to it.
         */
        var OPTIONS = [
            {
                key: 'location', label: 'Location',
                has: function (d) { return d.location_mode !== ''; },
                preview: function (d) {
                    if (d.venue_name) { return d.venue_name; }
                    return (d.location_name && d.location !== d.location_name)
                        ? d.location_name + ', ' + d.location : d.location;
                },
                /*
                 * THE PLACE NAME AND THE FOUR ADDRESS BOXES (3.105.0). This
                 * wrote the composed line to a field named location, which a
                 * native event's editor has not had since the address was split
                 * into parts, so Fill these in chose "A different location" and
                 * left every box under it empty. The same fault the times had
                 * until 3.104.0: a write to a name nothing renders.
                 */
                filled: function () {
                    var venue = form.querySelector('[name="venue"]');
                    if (venue && venue.value && venue.value !== '0') { return true; }
                    return LOCATION_BOXES.some(function (name) {
                        var box = form.querySelector('[name="' + name + '"]');
                        return !!(box && box.value.trim() !== '');
                    });
                },
                write: function (d) {
                    var mode = form.querySelector('[data-uc-location-mode="' + d.location_mode + '"]');
                    if (mode) { mode.checked = true; mode.dispatchEvent(new Event('change', { bubbles: true })); }
                    if (d.location_mode === 'venue') {
                        var venue = form.querySelector('[name="venue"]');
                        if (venue) { venue.value = String(d.venue); }
                        return;
                    }
                    var parts = d.location_parts || {};
                    var from = {
                        location_name: d.location_name || '',
                        location_street: parts.street || '',
                        location_city: parts.city || '',
                        location_state: parts.state || '',
                        location_zip: parts.zip || ''
                    };
                    LOCATION_BOXES.forEach(function (name) {
                        var box = form.querySelector('[name="' + name + '"]');
                        if (box) {
                            box.value = from[name];
                            box.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    });
                }
            },
            {
                key: 'times', label: 'Start and end time',
                has: function (d) { return d.start_time !== '' || d.end_time !== ''; },
                preview: function (d) { return d.start_time + (d.end_time ? ' to ' + d.end_time : ''); },
                /*
                 * THE HOUR AND MINUTE PAIRS (3.104.0). Since 3.98.0 a time is
                 * two selects, <name>_h and <name>_m, and there is no field
                 * named start_time on the form, so this read and wrote nothing
                 * and Fill these in silently left the times empty. A stored
                 * minute that is not on the five-minute list is added as its
                 * own option, the server's "(current)" rule, rather than
                 * rounded.
                 */
                filled: function () {
                    var s = form.querySelector('[name="start_time_h"]');
                    var e = form.querySelector('[name="end_time_h"]');
                    return (s && s.value !== '') || (e && e.value !== '');
                },
                write: function (d) {
                    [['start_time', d.start_time], ['end_time', d.end_time]].forEach(function (pair) {
                        var h = form.querySelector('[name="' + pair[0] + '_h"]');
                        var m = form.querySelector('[name="' + pair[0] + '_m"]');
                        var parts = String(pair[1] || '').split(':');
                        if (!h || !m) { return; }
                        if (parts.length < 2) { h.value = ''; m.value = ''; return; }
                        /* The hour options are zero-padded, "09" not "9". */
                        h.value = ('0' + parseInt(parts[0], 10)).slice(-2);
                        var mm = parts[1].slice(0, 2);
                        if (!m.querySelector('option[value="' + mm + '"]')) {
                            var opt = document.createElement('option');
                            opt.value = mm;
                            opt.textContent = ':' + mm + ' (current)';
                            m.appendChild(opt);
                        }
                        m.value = mm;
                        h.dispatchEvent(new Event('change', { bubbles: true }));
                        m.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                }
            },
            {
                key: 'description', label: 'Description',
                has: function (d) { return String(d.description).trim() !== ''; },
                preview: function (d) { return trimWords(stripTags(d.description), 8); },
                filled: function () { return descriptionValue().trim() !== ''; },
                write: function (d) { setDescription(d.description); }
            },
            {
                key: 'image', label: 'Image',
                has: function (d) { return d.image_url !== '' || d.image_id > 0; },
                preview: function (d) { return fileName(d.image_url); },
                /*
                 * A PICTURE, NOT ITS FILE NAME (3.64.2). Every other row on
                 * this card shows the value itself: the address, the times, the
                 * opening words. This row showed
                 * prop-harm-reduction-1024x576.jpg, which answers nothing
                 * anybody is asking at that moment. The file name stays as the
                 * alt text, so a screen reader keeps the only handle it had,
                 * and as the fallback when the URL will not load.
                 */
                previewNode: function (d) {
                    var src = d.image_preview || d.image_url;
                    if (!src) { return null; }
                    var img = document.createElement('img');
                    img.className = 'uc-prefill-thumb';
                    img.alt = fileName(d.image_url);
                    img.addEventListener('error', function () {
                        var span = document.createElement('span');
                        span.textContent = fileName(d.image_url);
                        if (img.parentNode) { img.parentNode.replaceChild(span, img); }
                    });
                    img.src = src;
                    return img;
                },
                filled: function () {
                    var block = form.querySelector('[data-uc-image-block]');
                    return !!block && 'event' === block.getAttribute('data-uc-image-state');
                },
                /*
                 * THE PICKER IS THE ONLY WAY IN (3.108.1). With no URL box to
                 * copy a picture into, this chooses the last event's own
                 * picture when the picker lists it, and otherwise "The series
                 * picture", which the event then inherits and the pill says so.
                 * initImageBlock() hears the change and redraws the preview.
                 */
                write: function (d) {
                    var block = form.querySelector('[data-uc-image-block]');
                    if (!block) { return; }
                    var radio = d.image_id ? block.querySelector('[data-uc-image-option][value="' + String(d.image_id) + '"]') : null;
                    var target = radio || block.querySelector('[data-uc-image-option][value="0"]');
                    if (target) {
                        target.checked = true;
                        target.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    if (window.sfafRefreshCompleteness) { window.sfafRefreshCompleteness(); }
                }
            },
            {
                key: 'category', label: 'Category',
                has: function (d) { return d.categories.length > 0; },
                preview: function (d) { return d.category_names.join(', '); },
                filled: function () {
                    return !!form.querySelector('[name="category[]"]:checked');
                },
                write: function (d) {
                    // Additive within the option: the boxes it names are ticked
                    // and nothing else is untouched, because the overwrite
                    // question was already asked above.
                    d.categories.forEach(function (id) {
                        var box = form.querySelector('[name="category[]"][value="' + id + '"]');
                        if (box && !box.checked) {
                            box.checked = true;
                            box.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                }
            },
            {
                /*
                 * A SET, NOT A VALUE (3.40.0). The picker became checkboxes when
                 * events gained co-hosts, so this reads and writes the same way
                 * the category option directly above does. The label is the
                 * phrase the event page will show, so the checkbox reads the way
                 * the result will.
                 */
                key: 'organizer', label: 'Organizer',
                has: function (d) { return d.organizers && d.organizers.length > 0; },
                preview: function (d) { return d.organizer_name; },
                filled: function () {
                    return !!form.querySelector('[name="organizer[]"]:checked');
                },
                write: function (d) {
                    d.organizers.forEach(function (id) {
                        var box = form.querySelector('[name="organizer[]"][value="' + id + '"]');
                        if (box && !box.checked) {
                            box.checked = true;
                            box.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                }
            },
            {
                key: 'faq', label: 'FAQ set',
                has: function (d) { return d.faq_set !== ''; },
                preview: function (d) { return d.faq_set_name; },
                filled: function () {
                    var q = form.querySelector('[name^="uc_faqs"][name$="[question]"]');
                    return !!(q && q.value.trim() !== '');
                },
                write: function (d) {
                    /*
                     * Handed to the FAQ set picker rather than reimplemented.
                     * It already knows how to add rows without duplicating a
                     * question that is there, and two pieces of code writing
                     * FAQ rows is two that can disagree.
                     */
                    var sel = document.querySelector('[data-uc-faq-set]');
                    var btn = document.querySelector('[data-uc-faq-apply]');
                    if (sel && btn) {
                        sel.value = d.faq_set;
                        btn.click();
                    }
                }
            },
            /* THE SERIES' OWN DEFAULTS FOR NEW EVENTS (3.119.0). Each fills
               the editor's own control, as the rows above do. */
            {
                key: 'cost', label: 'Cost',
                has: function (d) { return !!d.cost; },
                preview: function (d) { return d.cost; },
                filled: function () { var b = form.querySelector('[name="listing_cost"]'); return !!(b && b.value.trim() !== ''); },
                write: function (d) { var b = form.querySelector('[name="listing_cost"]'); if (b) { b.value = d.cost; b.dispatchEvent(new Event('input', { bubbles: true })); } }
            },
            {
                key: 'age', label: 'Age range',
                has: function (d) { return !!d.age; },
                preview: function (d) { return d.age; },
                filled: function () { var b = form.querySelector('[name="listing_age"]'); return !!(b && b.value !== ''); },
                write: function (d) { var b = form.querySelector('[name="listing_age"]'); if (b) { b.value = d.age; b.dispatchEvent(new Event('change', { bubbles: true })); } }
            },
            {
                key: 'contact', label: 'Contact',
                has: function (d) { return !!(d.contact && (d.contact.name || d.contact.email || d.contact.phone)); },
                preview: function (d) { return [d.contact.name, d.contact.email, d.contact.phone].filter(Boolean).join(', '); },
                filled: function () {
                    return ['contact_name', 'contact_email', 'contact_phone'].some(function (n) {
                        var b = form.querySelector('[name="' + n + '"]'); return !!(b && b.value.trim() !== '');
                    });
                },
                write: function (d) {
                    [['contact_name', d.contact.name], ['contact_email', d.contact.email], ['contact_phone', d.contact.phone]].forEach(function (p) {
                        var b = form.querySelector('[name="' + p[0] + '"]');
                        if (b) { b.value = p[1] || ''; b.dispatchEvent(new Event('input', { bubbles: true })); }
                    });
                }
            },
            {
                key: 'notify', label: 'Who gets these emails',
                has: function (d) { return !!(d.notify && (d.notify.users.length || d.notify.teams.length || d.notify.emails.length)); },
                preview: function (d) {
                    var n = d.notify.users.length + d.notify.teams.length + d.notify.emails.length;
                    return n + (n === 1 ? ' person or team' : ' people and teams');
                },
                filled: function () { return !!form.querySelector('[name="notify_users[]"]:checked, [name="notify_teams[]"]:checked, [name="notify_emails[]"]:checked'); },
                write: function (d) {
                    d.notify.users.forEach(function (id) {
                        var b = form.querySelector('[name="notify_users[]"][value="' + id + '"]');
                        if (b && !b.checked) { b.checked = true; b.dispatchEvent(new Event('change', { bubbles: true })); }
                    });
                    d.notify.teams.forEach(function (id) {
                        var b = form.querySelector('[name="notify_teams[]"][value="' + id + '"]');
                        if (b && !b.checked) { b.checked = true; b.dispatchEvent(new Event('change', { bubbles: true })); }
                    });
                    // Who gets these emails takes an address through its own add (3.129.0).
                    var root = form.querySelector('[data-uc-recipients]');
                    d.notify.emails.forEach(function (e) {
                        if (!root || !root.ucAddRecipient || form.querySelector('[name="notify_emails[]"][value="' + e + '"]')) { return; }
                        root.ucAddRecipient(e);
                    });
                }
            },
            {
                key: 'emails', label: 'Emails sent to the people above',
                has: function (d) { return d.notify_off !== null && d.notify_off !== undefined; },
                preview: function (d) { return d.notify_off.length ? d.notify_off.length + ' off' : 'All on'; },
                filled: function () { return false; },
                write: function (d) {
                    form.querySelectorAll('[name="notify_kinds[]"]').forEach(function (b) {
                        var want = d.notify_off.indexOf(b.value) === -1;
                        if (b.checked !== want && !b.disabled) { b.checked = want; b.dispatchEvent(new Event('change', { bubbles: true })); }
                    });
                }
            },
            {
                key: 'display', label: 'Display',
                has: function (d) { return !!d.display && Object.keys(d.display).length > 0; },
                preview: function (d) {
                    var off = Object.keys(d.display).filter(function (k) { return d.display[k] === '0'; }).length;
                    return off ? off + ' off' : 'All on';
                },
                filled: function () { return false; },
                write: function (d) {
                    Object.keys(d.display).forEach(function (k) {
                        var b = form.querySelector('input[type="checkbox"][name="' + k + '"]');
                        var want = d.display[k] === '1';
                        if (b && !b.disabled && b.checked !== want) { b.checked = want; b.dispatchEvent(new Event('change', { bubbles: true })); }
                    });
                }
            }
        ];

        function stripTags(s) {
            var tmp = document.createElement('div');
            tmp.innerHTML = String(s);
            return (tmp.textContent || '').replace(/\s+/g, ' ').trim();
        }
        function trimWords(s, n) {
            var w = String(s).split(' ');
            return w.length <= n ? s : w.slice(0, n).join(' ') + '...';
        }
        function fileName(url) {
            var name = String(url || '').split('?')[0].split('/').pop();
            return name || 'the series image';
        }

        /*
         * THE DESCRIPTION MAY BE TinyMCE OR A TEXTAREA, and which one depends on
         * whether the editor started. Both are asked, in that order, so the
         * prefill works either way rather than silently writing into a textarea
         * nobody can see.
         */
        function editor() {
            return (window.tinymce && window.tinymce.get) ? window.tinymce.get('uc-description') : null;
        }
        function descriptionValue() {
            var ed = editor();
            if (ed && !ed.isHidden()) { return ed.getContent({ format: 'text' }); }
            var ta = form.querySelector('[name="description"]');
            return ta ? ta.value : '';
        }
        function setDescription(html) {
            var ed = editor();
            if (ed && !ed.isHidden()) { ed.setContent(html); return; }
            var ta = form.querySelector('[name="description"]');
            if (ta) { ta.value = html; }
        }

        function say(msg, bad) {
            if (!said) { return; }
            said.textContent = msg || '';
            said.className = 'uc-notice' + (bad ? ' uc-notice-error' : '');
            if (msg) { said.removeAttribute('hidden'); } else { said.setAttribute('hidden', 'hidden'); }
        }

        var current = [];

        function build() {
            var id = select.value;
            var d = data[id];
            say('');

            if (!id || id === '0' || !d) {
                panel.setAttribute('hidden', 'hidden');
                return;
            }

            current = OPTIONS.filter(function (o) { return o.has(d); });

            if (!current.length) {
                // A series with nothing to lend offers nothing, rather than an
                // empty panel asking a question with no answers.
                panel.setAttribute('hidden', 'hidden');
                return;
            }

            if (nameOut) {
                nameOut.textContent = select.options[select.selectedIndex].text;
            }

            optsBox.innerHTML = '';
            current.forEach(function (o) {
                var label = document.createElement('label');
                label.className = 'uc-check';

                var box = document.createElement('input');
                box.type = 'checkbox';
                box.checked = true;                 // all ticked by default
                box.setAttribute('data-uc-prefill-opt', o.key);

                var text = document.createElement('span');
                text.className = 'uc-prefill-opt-text';
                var strong = document.createElement('strong');
                strong.textContent = o.label;
                /*
                 * A ROW SHOWS ITS VALUE, and for one of them the value is a
                 * picture. previewNode() is optional: an option without one is
                 * text, exactly as every row was before, and an option with one
                 * that hands back nothing falls back to the same text rather
                 * than to an empty row.
                 */
                var quiet = document.createElement('span');
                quiet.className = 'uc-muted';
                var node = o.previewNode ? o.previewNode(d) : null;
                if (node) {
                    quiet.appendChild(node);
                } else {
                    quiet.textContent = o.preview(d) || '';
                }

                text.appendChild(strong);
                text.appendChild(quiet);
                label.appendChild(box);
                label.appendChild(text);
                optsBox.appendChild(label);
            });

            panel.removeAttribute('hidden');
        }

        function apply() {
            var d = data[select.value];
            if (!d) { return; }

            var chosen = current.filter(function (o) {
                var box = optsBox.querySelector('[data-uc-prefill-opt="' + o.key + '"]');
                return box && box.checked;
            });

            if (!chosen.length) {
                say('Nothing was ticked, so nothing was filled in.');
                return;
            }

            /*
             * THE OVERWRITE QUESTION, ASKED ONCE AND NAMING THE FIELDS.
             * Not "this will overwrite things": the point of asking is that
             * somebody can tell whether the things are ones they care about.
             */
            var clashes = chosen.filter(function (o) { return o.filled(); });
            if (clashes.length) {
                var names = clashes.map(function (o) { return o.label; }).join(', ');
                var msg = 'You have already filled in: ' + names + '.\n\n'
                    + 'Filling in from the series will replace ' + (clashes.length === 1 ? 'it' : 'them') + '. Continue?';
                if (!window.confirm(msg)) {
                    say('Nothing was changed.');
                    return;
                }
            }

            chosen.forEach(function (o) { o.write(d); });

            say('Filled in ' + chosen.length + ' ' + (chosen.length === 1 ? 'thing' : 'things')
                + ' from the series. Everything is still yours to edit.');
        }

        function clearAll() {
            var boxes = optsBox.querySelectorAll('[data-uc-prefill-opt]');
            Array.prototype.forEach.call(boxes, function (b) { b.checked = false; });
            say('Cleared. Nothing will be filled in.');
        }

        select.addEventListener('change', build);
        if (applyBtn) { applyBtn.addEventListener('click', apply); }
        if (noneBtn) { noneBtn.addEventListener('click', clearAll); }

        // A series may already be chosen, from the "add a date" link on a
        // series screen, in which case the offer should be there on arrival.
        build();
    }

    /* ---------------------------------------------------------------------
     * ASKING BEFORE ANYBODY IS EMAILED (3.42.0)
     *
     * WHAT THIS REPLACED. A checkbox, ticked, sitting among thirty other
     * controls on the event form, and a second one on the cancel card. Between
     * them they decided whether every person registered for an event got mail
     * saying it had moved or was off. The common case was that nobody noticed
     * them, so the mail went by default, and it cannot be recalled.
     *
     * SO THE QUESTION IS ASKED AT THE MOMENT OF SAVING, and only when there is
     * something to ask about: a date, start time, end time or location that
     * actually changed, AND at least one person is registered for it. With
     * neither, this does nothing at all and the save goes straight through. A
     * click in the way of a save that cannot email anybody is a click that
     * teaches people to dismiss dialogs.
     *
     * DETECTION IS DONE ON THE FORMATTED VALUES, which is what the server
     * compares in movable_diff(): '18:00' and '6 pm' are the same fact and
     * nobody should be told about the difference. The server stamps the event's
     * current formatted facts on the block, this reads the controls and formats
     * them the same way, and the two are compared. That is why apDate() and
     * apTimeRange() below exist, and why .claude/ap-format-crosscheck.php holds
     * them to the PHP versions case by case.
     *
     * THE SERVER IS STILL THE AUTHORITY ON WHAT IS SENT. This decides whether
     * to ASK. What actually goes out is decided after the write, by comparing
     * the before-snapshot against the result, and gated on the answer this
     * records. So a dialog shown when nothing really moved sends nothing, and
     * an answer of 'send' on an unchanged event sends nothing.
     *
     * NO ANSWER MEANS NO MAIL. The hidden field ships empty. With scripting
     * off there is no dialog, so nothing is ever sent, which is the safe
     * direction: not sending leaves a manager able to send, and sending cannot
     * be taken back. The screen the save lands on says which happened.
     * ------------------------------------------------------------------ */

    /* uc-ap-format start. .claude/ap-format-crosscheck.php slices between these
     * two markers and runs the functions against the PHP formatters. Keep them. */
    var AP_MONTHS = ['January', 'February', 'March', 'April', 'May', 'June',
                     'July', 'August', 'September', 'October', 'November', 'December'];
    var AP_DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    /* sfaf_ap_date( $d, 'full' ), which is date_i18n( 'l, F j, Y' ).
     * Built from the parts rather than from a Date the browser parsed, because
     * new Date('2026-09-08') is UTC midnight and prints as the 7th anywhere
     * west of Greenwich. That is the same defect the PHP side documents in
     * sfaf_local_timestamp(). */
    function apDate(iso) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || '').trim());
        if (!m) { return ''; }
        var y = parseInt(m[1], 10), mo = parseInt(m[2], 10), d = parseInt(m[3], 10);
        if (mo < 1 || mo > 12 || d < 1 || d > 31) { return ''; }
        var dow = new Date(Date.UTC(y, mo - 1, d)).getUTCDay();
        return AP_DAYS[dow] + ', ' + AP_MONTHS[mo - 1] + ' ' + d + ', ' + y;
    }

    /* sfaf_ap_time(): ":00" dropped, meridiem lowercase. */
    function apTime(hhmm, meridiem) {
        var m = /^(\d{1,2}):(\d{2})/.exec(String(hhmm || '').trim());
        if (!m) { return ''; }
        var h = parseInt(m[1], 10), min = m[2];
        if (h < 0 || h > 23) { return ''; }
        var suffix = h < 12 ? 'am' : 'pm';
        var h12 = h % 12;
        if (0 === h12) { h12 = 12; }
        var clock = ('00' === min) ? String(h12) : (h12 + ':' + min);
        return (false === meridiem) ? clock : (clock + ' ' + suffix);
    }

    /* sfaf_ap_time_range(): the first meridiem is omitted when both match. */
    function apTimeRange(start, end) {
        start = String(start || '').trim();
        end = String(end || '').trim();
        if (!start) { return ''; }
        if (!end) { return apTime(start); }
        var sm = /^(\d{1,2}):/.exec(start);
        var em = /^(\d{1,2}):/.exec(end);
        if (!sm || !em) { return apTime(start); }
        var sh = parseInt(sm[1], 10);
        var eh = parseInt(em[1], 10);
        var same = ((sh < 12) === (eh < 12));
        return apTime(start, !same) + '–' + apTime(end);
    }

    /* SFAF_Venues::compose(): street, city, then state and ZIP as one bit. */
    function composeAddress(street, city, state, zip) {
        var tail = (String(state || '').trim() + ' ' + String(zip || '').trim()).trim();
        var bits = [];
        [String(street || '').trim(), String(city || '').trim(), tail].forEach(function (bit) {
            if (bit) { bits.push(bit); }
        });
        return bits.join(', ');
    }
    /* uc-ap-format end. */

    /* What sfaf_event_location() would return if this form were saved now.
     *
     * The venue branch reads the chosen option's data-uc-display, which the
     * server rendered with SFAF_Venues::display(), rather than rebuilding the
     * string here: composing the same address twice in two languages is how
     * they come to disagree. */
    function locationNow(form) {
        /* Online answers first, exactly as sfaf_event_location() does, and with
         * the same two words. The dialog that asks "tell everybody registered
         * what moved" compares this against the stored value, so a disagreement
         * here is an email saying the wrong thing. */
        var online = form.querySelector('[data-uc-online-toggle]');
        if (online && online.checked) {
            return 'Online Event';
        }

        var mode = form.querySelector('input[name="location_mode"]:checked');
        if (!mode) {
            var plain = form.querySelector('input[name="location"]');
            return plain ? plain.value.trim() : '';
        }
        if ('venue' === mode.value) {
            var sel = form.querySelector('select[name="venue"]');
            var opt = (sel && sel.selectedIndex >= 0) ? sel.options[sel.selectedIndex] : null;
            if (opt && parseInt(sel.value, 10) > 0) {
                return (opt.getAttribute('data-uc-display') || '').trim();
            }
        }
        function val(name) {
            var el = form.querySelector('[name="location_' + name + '"]');
            return el ? el.value : '';
        }
        var composed = composeAddress(val('street'), val('city'), val('state'), val('zip'));
        if (composed) { return composed; }
        var fallback = form.querySelector('input[name="location"]');
        return fallback ? fallback.value.trim() : '';
    }

    /* A time as the server will store it. Since 3.98.0 a time is two selects,
     * <name>_h and <name>_m, folded by sfaf_normalize_time_post(): no hour is
     * no time, no minute is :00. Until 3.140.0 this read a field named
     * start_time, which no longer exists, so every save reported the time as
     * "not set". A plain field of the name, where one exists, still wins. */
    function timeNow(form, name) {
        var plain = form.querySelector('[name="' + name + '"]');
        if (plain) { return plain.value; }
        var h = form.querySelector('[name="' + name + '_h"]');
        var m = form.querySelector('[name="' + name + '_m"]');
        var hv = h ? String(h.value).replace(/\D/g, '') : '';
        if (!hv) { return ''; }
        var mv = m ? String(m.value).replace(/\D/g, '') : '';
        var hi = parseInt(hv, 10), mi = mv ? parseInt(mv, 10) : 0;
        if (hi > 23 || mi > 59) { return ''; }
        return ('0' + hi).slice(-2) + ':' + ('0' + mi).slice(-2);
    }

    /* The meeting link as SFAF_Online::link() answers it: '' unless the event
     * is online or hybrid. `initial` reads what the form was drawn with. */
    function meetingLink(form, initial) {
        var url = form.querySelector('input[name="meeting_url"]');
        if (!url) { return ''; }
        var on = false;
        ['data-uc-online-toggle', 'data-uc-hybrid-toggle'].forEach(function (a) {
            var t = form.querySelector('[' + a + ']');
            if (t && (initial ? t.defaultChecked : t.checked)) { on = true; }
        });
        return on ? String(initial ? url.defaultValue : url.value).trim() : '';
    }

    function factsNow(form) {
        function val(name) {
            var el = form.querySelector('[name="' + name + '"]');
            return el ? el.value : '';
        }
        return {
            Date: apDate(val('date')),
            Time: apTimeRange(timeNow(form, 'start_time'), timeNow(form, 'end_time')),
            Location: locationNow(form),
            'Meeting link': meetingLink(form, false)
        };
    }

    /* movable_diff()'s rule: a fact that was empty and still is has not moved,
     * and an empty side is written as "not set" rather than as nothing. The
     * meeting link is said as Added, Removed or Changed, not printed. */
    function factsDiff(before, after) {
        var out = [];
        ['Date', 'Time', 'Location', 'Meeting link'].forEach(function (label) {
            var from = String(before[label] || '');
            var to = String(after[label] || '');
            if (from === to) { return; }
            if (!from && !to) { return; }
            if ('Meeting link' === label) {
                out.push({ label: label, from: '', to: !from ? 'Added' : (!to ? 'Removed' : 'Changed') });
                return;
            }
            out.push({ label: label, from: from || 'not set', to: to || 'not set' });
        });
        return out;
    }

    /*
     * A DIALOG WITH TWO ANSWERS AND A WAY OUT, and no default among them.
     *
     * Cancel is first in the source, so showModal() focuses it: the answer that
     * changes nothing is the one a stray Return key finds. Neither of the two
     * real answers is marked as the default, because both do something and the
     * whole fault being fixed was one of them happening by inaction.
     *
     * Returns via callback: 'send', 'silent', or null for cancel.
     */
    function ucAskNotify(opts, done) {
        var supported = false;
        try {
            supported = typeof document.createElement('dialog').showModal === 'function';
        } catch (err) {
            supported = false;
        }

        /* No <dialog>: ask with confirm() rather than not asking. Two questions
         * in sequence, because confirm() has only two answers and there are
         * three. The way out is offered first. */
        if (!supported) {
            if (!window.confirm(opts.lead + '\n\nOK to continue, Cancel to go back to the form.')) {
                done(null);
                return;
            }
            if (!opts.sendQuestion) {
                done('silent');
                return;
            }
            done(window.confirm(opts.sendQuestion) ? 'send' : 'silent');
            return;
        }

        var dialog = document.createElement('dialog');
        dialog.className = 'uc-confirm-modal uc-notify-modal';

        var form = document.createElement('form');
        form.method = 'dialog';

        var title = document.createElement('h2');
        title.className = 'uc-notify-modal-title';
        title.textContent = opts.title;
        form.appendChild(title);

        var lead = document.createElement('p');
        lead.className = 'uc-confirm-msg';
        lead.textContent = opts.lead;
        form.appendChild(lead);

        if (opts.changes && opts.changes.length) {
            var list = document.createElement('ul');
            list.className = 'uc-notify-changes';
            opts.changes.forEach(function (c) {
                var li = document.createElement('li');
                var name = document.createElement('span');
                name.className = 'uc-notify-change-label';
                name.textContent = c.label;
                var now = document.createElement('span');
                now.className = 'uc-notify-now';
                now.textContent = c.to;
                li.appendChild(name);
                /* No "from" is a change said in one word: the meeting link's
                 * Added, Removed or Changed (3.140.0). */
                if (c.from) {
                    var was = document.createElement('span');
                    was.className = 'uc-notify-was';
                    was.textContent = c.from;
                    var arrow = document.createElement('span');
                    arrow.className = 'uc-notify-arrow';
                    arrow.setAttribute('aria-hidden', 'true');
                    arrow.textContent = '→';
                    li.appendChild(was);
                    li.appendChild(arrow);
                }
                li.appendChild(now);
                list.appendChild(li);
            });
            form.appendChild(list);
        }

        var actions = document.createElement('div');
        actions.className = 'uc-confirm-actions uc-notify-actions';

        var cancel = document.createElement('button');
        cancel.type = 'submit';
        cancel.value = 'cancel';
        cancel.className = opts.cancelQuiet ? 'uc-action-link uc-notify-back' : 'uc-btn uc-btn-sm';
        cancel.textContent = opts.cancelLabel;
        if (opts.cancelQuiet) { dialog.classList.add('uc-notify-quiet-back'); }

        /*
         * AN EMPTY sendLabel MEANS THERE IS NO SEND, SO THERE IS ONE ACTION
         * (3.72.0).
         *
         * Cancelling an event nobody has registered for offered two buttons
         * reading "Cancel the event" and "Cancel the event", because the two
         * answers this dialog exists to tell apart are "and email them" and
         * "and do not", and with nobody to email they collapse into the same
         * sentence. Two buttons with one label is not a choice; it is a
         * question the screen could not answer being passed to the reader.
         *
         * So the caller says there is no send by giving no label for one, and
         * what is left is the single thing that happens plus the way out. The
         * one that remains is the SILENT value, which is the truth: nothing is
         * emailed either way, and 'send' would put a notify_choice on the form
         * that sfaf_should_notify() would honour.
         */
        var send = null;
        if (opts.sendLabel) {
            send = document.createElement('button');
            send.type = 'submit';
            send.value = 'send';
            /* The send's colour is the caller's (3.135.0): green for a save
             * that emails, red for a cancellation that does. */
            send.className = 'uc-btn uc-btn-sm ' + (opts.sendClass || 'uc-btn-primary');
            send.textContent = opts.sendLabel;
        }

        var silent = document.createElement('button');
        silent.type = 'submit';
        silent.value = 'silent';
        /* With no send beside it this IS the action, so it carries the weight
         * the send button would have carried. */
        silent.className = 'uc-btn uc-btn-sm' + (send ? '' : ' uc-btn-danger');
        silent.textContent = opts.silentLabel;

        actions.appendChild(cancel);
        actions.appendChild(silent);
        if (send) { actions.appendChild(send); }
        form.appendChild(actions);

        /*
         * THE MESSAGE TO REGISTRANTS IS A SECOND STEP OF THIS DIALOG, AND IT
         * ONLY EXISTS ONCE SOMEBODY HAS SAID THEY ARE EMAILING (3.72.0).
         *
         * The alternative was a box on the form, beside the public "why" line,
         * and it has a failure this does not: somebody writes a paragraph to
         * the people who registered, then presses "Cancel without telling
         * them", and the paragraph is never sent and never shown. Nothing on
         * the screen would have told them that. Here the box cannot be reached
         * except through the answer that sends it, so the state does not exist.
         *
         * ONE DIALOG STILL. The send button stops being a submit and becomes
         * the thing that swaps this panel in; the first panel is hidden rather
         * than destroyed, so Back restores it exactly. A second showModal()
         * over the first is what 3.48.0 already refused for the approval
         * prompt, and for the same reason: two boxes in a row is how somebody
         * learns to press the second without reading it.
         *
         * IT IS NOT THE PUBLIC REASON. That one is on the form, it renders on
         * the event page, and it is written whether anybody is emailed or not.
         * The labels are what carry the difference and they are written to be
         * read before anybody types: see render_cancel_card().
         */
        var stashed = '';
        if (send && opts.sendPrompt) {
            var step = document.createElement('div');
            step.className = 'uc-notify-step';
            step.hidden = true;

            var stepLabel = document.createElement('label');
            stepLabel.className = 'uc-field';
            var stepName = document.createElement('span');
            stepName.className = 'uc-field-label';
            stepName.textContent = opts.sendPrompt.label;
            var box = document.createElement('textarea');
            box.rows = 4;
            box.placeholder = opts.sendPrompt.placeholder || '';
            stepLabel.appendChild(stepName);
            stepLabel.appendChild(box);
            step.appendChild(stepLabel);

            if (opts.sendPrompt.hint) {
                var stepHint = document.createElement('p');
                stepHint.className = 'uc-hint';
                stepHint.textContent = opts.sendPrompt.hint;
                step.appendChild(stepHint);
            }

            var stepActions = document.createElement('div');
            stepActions.className = 'uc-confirm-actions uc-notify-actions';

            var back = document.createElement('button');
            back.type = 'button';
            back.className = 'uc-btn uc-btn-sm';
            back.textContent = 'Go back';

            var confirmSend = document.createElement('button');
            confirmSend.type = 'submit';
            confirmSend.value = 'send';
            confirmSend.className = 'uc-btn uc-btn-sm ' + (opts.sendClass || 'uc-btn-primary');
            confirmSend.textContent = opts.sendPrompt.confirmLabel || opts.sendLabel;

            stepActions.appendChild(back);
            stepActions.appendChild(confirmSend);
            step.appendChild(stepActions);
            form.appendChild(step);

            /* Not a submit any more: it opens the second step instead of
             * answering. Its value is never read, so nothing downstream
             * changes. */
            send.type = 'button';
            send.addEventListener('click', function () {
                lead.hidden = true;
                actions.hidden = true;
                if (opts.changes && opts.changes.length) {
                    var changeList = form.querySelector('.uc-notify-changes');
                    if (changeList) { changeList.hidden = true; }
                }
                step.hidden = false;
                box.focus();
            });

            back.addEventListener('click', function () {
                step.hidden = true;
                lead.hidden = false;
                actions.hidden = false;
                if (opts.changes && opts.changes.length) {
                    var backList = form.querySelector('.uc-notify-changes');
                    if (backList) { backList.hidden = false; }
                }
                send.focus();
            });

            /* Read before the dialog closes, because the element goes with it. */
            confirmSend.addEventListener('click', function () {
                stashed = box.value;
            });
        }

        dialog.appendChild(form);
        document.body.appendChild(dialog);

        dialog.addEventListener('close', function () {
            document.body.classList.remove('uc-modal-open');
            var answer = dialog.returnValue;
            dialog.remove();
            done(('send' === answer || 'silent' === answer) ? answer : null, stashed);
        });

        ucDismissOnBackdrop(dialog);
        document.body.classList.add('uc-modal-open');
        dialog.showModal();
    }

    /*
     * RESUBMIT WITHOUT LOSING WHICH BUTTON WAS PRESSED.
     *
     * The save buttons are name="save_mode" with three different values, and
     * form.submit() posts none of them: a bare submit() drops the submitter,
     * which would send save_mode absent and take the status decision away from
     * the button somebody actually pressed. requestSubmit(submitter) keeps it.
     * Where that is missing the name and value are carried by a hidden input
     * instead, which posts identically.
     */
    function resubmit(form, submitter) {
        if (typeof form.requestSubmit === 'function') {
            try {
                form.requestSubmit(submitter || undefined);
                return;
            } catch (err) {
                /* Fall through to the hidden-input route. */
            }
        }
        if (submitter && submitter.name) {
            var carry = document.createElement('input');
            carry.type = 'hidden';
            carry.name = submitter.name;
            carry.value = submitter.value;
            form.appendChild(carry);
        }
        form.submit();
    }

    function initChangeNotice() {
        var block = document.querySelector('[data-uc-change-notice]');
        if (!block) { return; }
        var form = block.closest('form');
        var field = block.querySelector('[data-uc-notify-choice]');
        if (!form || !field) { return; }

        var people = parseInt(block.getAttribute('data-uc-notify-people'), 10) || 0;
        var events = parseInt(block.getAttribute('data-uc-notify-events'), 10) || 0;
        if (people < 1) { return; }

        /* The event as stored, formatted by the server. Comparing against these
         * rather than against the controls' initial values means the dialog
         * asks about exactly what movable_diff() would call a move. */
        var before = {
            Date: block.getAttribute('data-uc-fact-date') || '',
            Time: block.getAttribute('data-uc-fact-time') || '',
            Location: block.getAttribute('data-uc-fact-location') || '',
            /* What the form was drawn with, never stamped: the link is a
             * credential and stays in its own field (SFAF_Online). */
            'Meeting link': meetingLink(form, true)
        };

        var answered = false;

        form.addEventListener('submit', function (e) {
            if (answered) {
                answered = false;
                return;
            }
            var changes = factsDiff(before, factsNow(form));
            if (!changes.length) {
                /* Nothing anybody registered would care about moved, so there is
                 * nothing to ask and the empty field means nothing is sent. */
                return;
            }

            e.preventDefault();
            var submitter = e.submitter || null;

            var lead = people + (1 === people ? ' person is' : ' people are') + ' registered';
            lead += (events > 1) ? (' across ' + events + ' of the dates this save can touch. ') : ' for this event. ';
            lead += 'Emailing them cannot be undone.';

            ucAskNotify({
                title: 'Should they be told?',
                lead: lead,
                changes: changes,
                sendQuestion: 'Email the ' + people + (1 === people ? ' person' : ' people') + ' registered?',
                sendLabel: 'Save and email ' + (1 === people ? 'them' : 'them all'),
                sendClass: 'uc-btn-go',
                silentLabel: 'Save without telling them',
                cancelLabel: 'Back to the form',
                /* A way back, not a third answer (3.140.0): a quiet link, on
                 * the left of the one row. */
                cancelQuiet: true
            }, function (answer) {
                if (null === answer) {
                    /* Nothing saved and nothing sent. Everything typed is still
                     * on the form, because it was never submitted. */
                    return;
                }
                field.value = answer;
                answered = true;
                resubmit(form, submitter);
            });
        });
    }

    /*
     * CANCELLING ASKS ONCE, AND THE EMAIL QUESTION RIDES THAT ASK.
     *
     * Cancelling is already deliberate, so it does not get a dialog of its own
     * plus a second one about mail. The one confirmation states how many people
     * would be told and offers both answers. With nobody registered there is
     * nothing to ask about, so it stays a plain confirmation.
     */
    /* "2 people are registered and 3 are on the waitlist." The two numbers the
     * cancel dialog states, each only when it is above nought (3.106.2). */
    function cancelCounts(people, waiting) {
        var reg = people + (1 === people ? ' person is' : ' people are') + ' registered';
        var wl = waiting + (1 === waiting ? ' person is' : ' people are') + ' on the waitlist';
        if (people > 0 && waiting > 0) {
            return reg + ' and ' + waiting + (1 === waiting ? ' is' : ' are') + ' on the waitlist.';
        }
        return (people > 0 ? reg : 'Nobody is registered. ' + wl) + '.';
    }

    /*
     * QUESTIONS FOR REGISTRANTS, IN THE EDITOR (3.106.2).
     *
     * Every field is named by its position, uc_questions[i][options][j][...],
     * so the order posted is the order on the screen. renumber() rewrites
     * every name from the data-uc-q-name and data-uc-o-name each field
     * carries, after every add, remove and drag, and once before the form is
     * sent. Five questions at most: Add question hides at five.
     */
    function initQuestions() {
        document.querySelectorAll('[data-uc-questions]').forEach(function (root) {
            var list = root.querySelector('[data-uc-q-list]');
            var addQ = root.querySelector('[data-uc-q-add]');
            var qTpl = root.querySelector('[data-uc-q-template]');
            var oTpl = root.querySelector('[data-uc-o-template]');
            var max = parseInt(root.getAttribute('data-uc-questions-max'), 10) || 5;
            if (!list || !qTpl || !oTpl) { return; }

            function renumber() {
                list.querySelectorAll(':scope > [data-uc-q]').forEach(function (q, i) {
                    var base = 'uc_questions[' + i + ']';
                    q.querySelectorAll('[data-uc-q-name]').forEach(function (f) {
                        f.name = base + '[' + f.getAttribute('data-uc-q-name') + ']';
                    });
                    q.querySelectorAll('[data-uc-o]').forEach(function (o, k) {
                        o.querySelectorAll('[data-uc-o-name]').forEach(function (f) {
                            f.name = base + '[options][' + k + '][' + f.getAttribute('data-uc-o-name') + ']';
                        });
                    });
                });
                if (addQ) { addQ.hidden = list.querySelectorAll(':scope > [data-uc-q]').length >= max; }
            }
            function fromTemplate(tpl) {
                var box = document.createElement('div');
                box.innerHTML = tpl.innerHTML;
                return box.firstElementChild;
            }
            /* The In person only tick means something on a hybrid event only. */
            var form = root.closest('form') || document;
            var hybrid = form.querySelector('[data-uc-hybrid-toggle]');
            function syncHybrid() {
                var on = !!(hybrid && hybrid.checked);
                root.querySelectorAll('[data-uc-q-inperson]').forEach(function (el) { el.hidden = !on; });
            }
            if (hybrid) { hybrid.addEventListener('change', syncHybrid); }

            if (addQ) {
                addQ.addEventListener('click', function () {
                    var q = fromTemplate(qTpl);
                    list.appendChild(q);
                    renumber();
                    syncHybrid();
                    var first = q.querySelector('input[type="text"]');
                    if (first) { first.focus(); }
                });
            }
            root.addEventListener('click', function (e) {
                var t = e.target.closest('button');
                if (!t || !root.contains(t)) { return; }
                if (t.hasAttribute('data-uc-q-remove')) {
                    t.closest('[data-uc-q]').remove();
                    renumber();
                    // The pressed button is gone; focus goes to Add question.
                    if (addQ) { addQ.focus(); }
                } else if (t.hasAttribute('data-uc-o-add')) {
                    var ul = t.closest('[data-uc-q]').querySelector('[data-uc-o-list]');
                    var o = fromTemplate(oTpl);
                    ul.appendChild(o);
                    renumber();
                    o.querySelector('input[type="text"]').focus();
                } else if (t.hasAttribute('data-uc-o-remove')) {
                    var q = t.closest('[data-uc-q]');
                    t.closest('[data-uc-o]').remove();
                    renumber();
                    q.querySelector('[data-uc-o-add]').focus();
                }
            });

            /* MOVING AN OPTION (3.106.3). The grip is a button: drag it, or press
             * Up or Down on it, and the option moves within its question. The row
             * is draggable only while the grip is held, so selecting text in the
             * option's box never starts a drag. */
            root.addEventListener('pointerdown', function (e) {
                var g = e.target.closest && e.target.closest('[data-uc-o-grip]');
                if (g) { g.closest('[data-uc-o]').setAttribute('draggable', 'true'); }
            });
            root.addEventListener('keydown', function (e) {
                var g = e.target.closest && e.target.closest('[data-uc-o-grip]');
                if (!g || (e.key !== 'ArrowUp' && e.key !== 'ArrowDown')) { return; }
                var o = g.closest('[data-uc-o]');
                var other = e.key === 'ArrowUp' ? o.previousElementSibling : o.nextElementSibling;
                e.preventDefault();
                if (!other) { return; }
                o.parentNode.insertBefore(o, e.key === 'ArrowUp' ? other : other.nextSibling);
                g.focus();
                renumber();
            });
            var dragging = null;
            root.addEventListener('dragstart', function (e) {
                var o = e.target.closest && e.target.closest('[data-uc-o]');
                if (!o) { return; }
                dragging = o;
                o.classList.add('is-dragging');
                if (e.dataTransfer) { e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', ''); }
            });
            root.addEventListener('dragover', function (e) {
                if (!dragging) { return; }
                var over = e.target.closest && e.target.closest('[data-uc-o]');
                if (!over || over === dragging || over.parentNode !== dragging.parentNode) { return; }
                e.preventDefault();
                var r = over.getBoundingClientRect();
                over.parentNode.insertBefore(dragging, (e.clientY - r.top) > r.height / 2 ? over.nextSibling : over);
            });
            root.addEventListener('dragend', function () {
                if (dragging) { dragging.classList.remove('is-dragging'); dragging.removeAttribute('draggable'); }
                dragging = null;
                renumber();
            });

            if (root.closest('form')) {
                root.closest('form').addEventListener('submit', renumber);
            }
            renumber();
            syncHybrid();
        });
    }

    /* A registrant's answers, opened and closed under their row (3.106.2). */
    function initRsvpDetails() {
        document.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-uc-rsvp-details]');
            if (!b) { return; }
            var row = document.getElementById(b.getAttribute('aria-controls'));
            if (!row) { return; }
            var open = row.hidden;
            row.hidden = !open;
            b.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    function initCancelConsent() {
        document.querySelectorAll('form[data-uc-confirm-cancel]').forEach(function (form) {
            /* THE SAME DIALOG SERVES PUTTING IT BACK ON (3.73.0). Both are
             * one manager action that may email everybody registered, and
             * a second confirmation with its own wording would be a second
             * place for the consent rule to be got wrong. Only the words
             * differ, and they are chosen here rather than by the caller. */
            var back = form.hasAttribute('data-uc-confirm-reinstate');
            var field = form.querySelector('[data-uc-notify-choice]');
            var counter = form.querySelector('[data-uc-cancel-count]');
            /* The registrants-only message the dialog's second step collects.
             * Starts empty and is only ever filled on a 'send' answer, so the
             * server never has to decide whether a stored message was meant to
             * go out. See render_cancel_card() and the handler. */
            var note = form.querySelector('[data-uc-cancel-message]');
            /* THE COUNTS FOLLOW WHICH DATES (3.112.1). On an event with more
             * than one upcoming date the dialog asks this date or all of them,
             * and each answer has its own numbers on the counter. Read at
             * submit, because the answer is given after this runs. */
            var allDates = function () {
                var pick = form.querySelector('input[name="cancel_scope"]:checked');
                return !!(pick && 'all_upcoming' === pick.value);
            };
            var number = function (name) {
                return counter ? (parseInt(counter.getAttribute(name + (allDates() ? '-all' : '')), 10) || 0) : 0;
            };
            /* Inside a Cancel event dialog the dialog was the question; with
             * nobody to tell, a second "Cancel this event?" is the same one again. */
            var inDialog = !!form.closest('[data-uc-dialog-panel]');
            var answered = false;

            form.addEventListener('submit', function (e) {
                if (answered) {
                    answered = false;
                    return;
                }
                e.preventDefault();
                var submitter = e.submitter || null;
                var people = number('data-uc-cancel-count');
                /* THE WAITLIST, COUNTED APART (3.106.2). A cancellation writes to it
                 * too, so cancelling asks when either number is above nought. Putting
                 * an event back on writes to registrants only and ignores it. */
                var waiting = back ? 0 : number('data-uc-cancel-waiting');
                var told = people + waiting;

                if (told < 1 || !field) {
                    if (back || inDialog) {
                        /* Nobody was told it was off, so there is nobody to
                         * tell it is back, and nothing to confirm. */
                        answered = true;
                        resubmit(form, submitter);
                        return;
                    }
                    ucAskNotify({
                        title: 'Cancel this event?',
                        lead: 'It keeps its registrations and takes no new ones. Nobody is registered or on the waitlist, so there is nobody to tell.',
                        changes: [],
                        sendQuestion: '',
                        /* No send: there is nobody to email, so there is one
                         * action. See the note in ucAskNotify(). */
                        sendLabel: '',
                        silentLabel: 'Cancel the event',
                        cancelLabel: 'Go back'
                    }, function (answer) {
                        if (null === answer) { return; }
                        answered = true;
                        resubmit(form, submitter);
                    });
                    return;
                }

                ucAskNotify({
                    title: back ? 'Put this event back on?' : 'Cancel this event?',
                    lead: back
                        ? (people + (1 === people ? ' person was' : ' people were')
                            + ' told this was cancelled. Their registrations were kept and still hold. '
                            + 'Emailing them cannot be undone.')
                        : (cancelCounts(people, waiting) + ' '
                            + 'The event keeps its registrations and takes no new ones. '
                            + 'Emailing them cannot be undone.'),
                    changes: [],
                    sendQuestion: back
                        ? ('Tell the ' + people + (1 === people ? ' person' : ' people') + ' it is back on?')
                        : ('Email the ' + told + (1 === told ? ' person' : ' people') + '?'),
                    sendLabel: back
                        ? ('Put it back on and tell ' + (1 === people ? 'them' : 'them all'))
                        : ('Cancel and email ' + (1 === told ? 'them' : 'them all')),
                    sendClass: back ? '' : 'uc-btn-danger',
                    silentLabel: back ? 'Put it back on without telling them' : 'Cancel without telling them',
                    /* "Leave it alone" beside two buttons that both cancel the
                     * event read as a third thing to do to it. This button
                     * closes the dialog and writes nothing: see the callback,
                     * which returns on a null answer before touching the
                     * hidden field or resubmitting. "Go back" is what it does. */
                    cancelLabel: 'Go back',
                    /* NO SECOND STEP ON A REINSTATE. The cancellation message
                     * exists because an organizer calling something off often
                     * has something to say about why; "it is back on" is the
                     * whole message, and a box nobody fills in is a step. */
                    sendPrompt: back ? null : {
                        label: 'Anything to add, just for the people registered (optional)',
                        hint: 'This goes in their email and nowhere else. It is not on the event page.',
                        placeholder: 'We are looking at a new date and will write again.',
                        confirmLabel: 'Cancel and email ' + (1 === told ? 'them' : 'them all')
                    }
                }, function (answer, message) {
                    if (null === answer) { return; }
                    field.value = answer;
                    if (note) { note.value = ('send' === answer) ? (message || '') : ''; }
                    answered = true;
                    resubmit(form, submitter);
                });
            });
        });
    }

    function initNotifyConsent() {
        initChangeNotice();
        initCancelConsent();
    }

    /* ---------------------------------------------------------------------
     * RICH TEXT ON ROWS THAT DID NOT EXIST WHEN THE PAGE WAS BUILT (3.44.0)
     *
     * wp_editor() renders the editors it is asked for while the page is being
     * assembled. A FAQ row cloned from a <template> afterwards has nothing
     * rendered for it, so its editor has to be started here, with
     * wp.editor.initialize().
     *
     * THE SETTINGS ARE NOT WRITTEN HERE. They come from the JSON block that
     * SFAF_Rich_Text::settings_json() prints, which is the same array
     * wp_editor() was given. A second copy of the toolbar in this file is
     * exactly the drift 3.43.1 was about, one screen quietly allowing
     * something another does not.
     *
     * IT DEGRADES TO THE TEXTAREA IT ALREADY IS. Every one of these is a real
     * <textarea> with a real name, so if wp.editor is missing the row still
     * works, still posts and still saves. Nothing here builds a control.
     * ------------------------------------------------------------------ */
    function richTextSettings() {
        var el = document.getElementById('uc-rich-settings');
        if (!el) { return null; }
        try {
            return JSON.parse(el.textContent || el.innerHTML);
        } catch (err) {
            return null;
        }
    }

    function initRichText() {
        var settings = richTextSettings();
        if (!settings || !window.wp || !wp.editor || typeof wp.editor.initialize !== 'function') {
            return;
        }

        var seq = 0;
        function start(area) {
            if (!area || area.getAttribute('data-uc-rich-on')) { return; }
            /* wp_editor() ids may hold lowercase letters, numbers and dashes
             * only, and a field name here is `faqs[3][answer]`. */
            if (!area.id) {
                seq++;
                area.id = 'uc-rich-' + seq + '-' + Math.max(1, seq);
            }
            area.setAttribute('data-uc-rich-on', '1');
            try {
                wp.editor.initialize(area.id, settings);
            } catch (err) {
                area.removeAttribute('data-uc-rich-on');
                /*
                 * AND SAY SO (3.72.0). This catch was silent, and that is why
                 * the fault under it could not be named from a browser: the
                 * answers showed raw markup as text, nothing appeared in the
                 * console, and the only observable was that pressing Add FAQ
                 * afterwards turned every box on the screen into an editor
                 * including the ones that were already there.
                 *
                 * THE SAME CHANNEL run() USES, which is the point rather than a
                 * detail. run() exists precisely so a failed initialiser is
                 * named instead of swallowed, and this was the one place in the
                 * file quietly doing the opposite inside it. The id is in the
                 * message because there are several of these on a page and
                 * "one of them failed" is not a report.
                 */
                if (window.console && window.console.error) {
                    window.console.error(
                        'SFAF caladmin: rich text failed to start on #' + area.id + '. '
                        + 'The field still works as a plain textarea.',
                        err
                    );
                }
            }
        }

        function startAll() {
            document.querySelectorAll('textarea[data-uc-rich]').forEach(function (area) {
                /* Not the ones still inside a <template>: they are the pattern
                 * for future rows, not rows. */
                if (area.closest('template')) { return; }
                start(area);
            });
        }

        /*
         * THE LOAD PASS GOES THROUGH THE SAME DEFERRED TASK THE ADD PASS USES
         * (3.72.0).
         *
         * THE TWO PASSES DIFFERED BY EXACTLY ONE THING and the one that worked
         * was the deferred one. Rows that exist when the page is built were
         * started synchronously from here, inside DOMContentLoaded; rows added
         * by Add FAQ are started inside a setTimeout(..., 0). The first showed
         * raw markup and the second worked, on the same textareas, with the
         * same settings, through the same start().
         *
         * WHAT IS NOT CLAIMED. The underlying reason cannot be named from this
         * repository: there is no browser here, and until the catch above
         * started logging there was nothing to read in one either. So this is
         * not "the fix" being asserted; it is the load pass being made to look
         * like the pass that demonstrably works, and the exception being made
         * readable so the next attempt has something to go on.
         *
         * AND IT DOES NOT STOP AT ONE TASK. A bare setTimeout(0) is a guess
         * about timing, and this project has paid for those. If wp.editor is
         * present but not yet able to start an editor, one deferred turn may
         * not be enough and no number of them is knowable in advance. So it
         * retries while nothing has taken, on a short backoff, and gives up
         * after a second: what is left then is the textarea it already was,
         * holding the same content, posting the same field. That is the
         * degradation SFAF_Rich_Text::deferred() promises and it is unchanged.
         */
        var tries = 0;
        function pass() {
            startAll();
            tries++;
            /* Anything still un-started, and time left to try again. Reading
             * the DOM rather than a counter, so a row that started on the
             * second attempt is not retried on the third. */
            var pending = document.querySelector(
                'textarea[data-uc-rich]:not([data-uc-rich-on])'
            );
            if (pending && !pending.closest('template') && tries < 6) {
                window.setTimeout(pass, tries * 50);
            }
        }
        window.setTimeout(pass, 0);

        /*
         * A new row arrives by cloning, and a removed one has to have its
         * editor taken down or TinyMCE keeps an instance pointed at an element
         * that is no longer in the document, and the next row with that id
         * silently fails to start.
         *
         * THERE ARE THREE WAYS A ROW GETS ONTO THIS SCREEN AND ONLY TWO OF
         * THEM ASKED FOR AN EDITOR (3.74.0).
         *
         *   from the server   the load pass above covers it
         *   + Add FAQ         `.uc-repeater-add`, covered here
         *   a FAQ set         `[data-uc-faq-apply]`, covered by NOTHING
         *
         * initFaqSetPicker() builds its rows from the same <template>, fills
         * in the question and the answer, and appends them. It never asked for
         * an editor, so those answers stayed the plain textareas the template
         * holds, and they stayed plain until something else happened to run
         * startAll() over the whole document. Pressing + Add FAQ afterwards is
         * exactly that: one new row, and every set row already on the screen
         * turning into an editor at the same moment. That is the reported
         * symptom, and it is the SWEEP doing it rather than the add.
         *
         * THE CONSOLE WAS SILENT AND THE SILENCE WAS CORRECT. The catch in
         * start() names an initialise that threw; nothing here ever got as far
         * as initialising, so there was nothing for it to name.
         *
         * MATCHED HERE RATHER THAN CALLED FROM THE PICKER. initFaqSetPicker()
         * is in another top-level scope of this file and cannot see startAll(),
         * which is the 3.72.0 fault exactly. A listener on the document is what
         * the two scopes already share.
         */
        document.addEventListener('click', function (e) {
            var add = e.target.closest
                ? e.target.closest('.uc-repeater-add, [data-uc-faq-apply]')
                : null;
            if (add) {
                /* After initRepeaters() or the set picker has appended its
                 * rows. This listener is on the capture phase and both of
                 * theirs are on the target, so the rows are in the document by
                 * the time a deferred task runs. Same startAll() the load pass
                 * runs, rather than a second copy of the loop. */
                window.setTimeout(startAll, 0);
                return;
            }
            var remove = e.target.closest ? e.target.closest('.uc-repeater-remove') : null;
            if (remove) {
                var row = remove.closest('.uc-repeater-row');
                if (!row) { return; }
                row.querySelectorAll('textarea[data-uc-rich][data-uc-rich-on]').forEach(function (area) {
                    try { wp.editor.remove(area.id); } catch (err) { /* nothing to take down */ }
                });
            }
        }, true);
    }
})();

/* ---------------------------------------------------------------------------
   A CHOICE THAT REVEALS A FIELD (3.47.0)

   The submission form asks for cost and age as closed lists with an escape, and
   for a venue with an address as the alternative. In each case one control
   decides whether a second one is worth showing.

   IT STARTS FROM VISIBLE AND HIDES, RATHER THAN STARTING HIDDEN AND SHOWING.
   That is the whole of the progressive enhancement here: with this script
   missing or broken, every field is on the page and the form still works. The
   opposite arrangement, hidden in CSS until JavaScript says otherwise, means
   somebody who picks "Something else" with no JavaScript is asked for a value
   in a box they cannot see, and is then refused for leaving it empty.

   The trigger names its target by id and says which value reveals it, so the
   venue select (reveal when the location is entered by hand, value 0) and the
   two choice selects (reveal on "other") are the same mechanism rather than
   three.

   A TICK BOX IS THE FOURTH, AND ITS VALUE DOES NOT MOVE (3.74.0). "Use my
   details as the public contact" reveals the separate contact fields when it is
   OFF, and a checkbox's `value` is the same string whether it is ticked or not,
   so the comparison below cannot answer for one. It reads `checked` instead,
   and `data-uc-reveal-when="unchecked"` is how a trigger says which way round
   it runs.
   --------------------------------------------------------------------------- */
(function () {
    var triggers = document.querySelectorAll('[data-uc-reveal]');
    if (!triggers.length) { return; }

    function sync(trigger) {
        var target = document.getElementById(trigger.getAttribute('data-uc-reveal'));
        if (!target) { return; }
        var when = trigger.getAttribute('data-uc-reveal-when');
        if (when === null) { when = 'other'; }
        var on;
        if ('checkbox' === trigger.type) {
            on = ('unchecked' === when) ? !trigger.checked : !!trigger.checked;
        } else {
            on = (String(trigger.value) === String(when));
        }
        target.hidden = !on;
        /* A hidden field must not be submitted as an empty answer, and must not
           be reachable by keyboard while it is off screen. `hidden` alone does
           neither for the controls inside it. */
        target.querySelectorAll('input, select, textarea').forEach(function (field) {
            field.disabled = !on;
        });
    }

    triggers.forEach(function (trigger) {
        sync(trigger);
        trigger.addEventListener('change', function () { sync(trigger); });
    });
})();

/* ---------------------------------------------------------------------------
   THE APPROVAL PROMPT (3.48.0)

   Approving a submission asks two things about the person who sent it, and both
   are about the same person at the same moment, so they are ONE dialog. Two
   prompts in a row is how a manager learns to press the second without reading
   it.

   THE PANEL IS ALREADY IN THE PAGE. This moves it into a real <dialog> and
   opens it modally, then puts it back where it was. With this script missing,
   or in a browser with no <dialog>, the panel stays visible beside the Approve
   button and the ticks work exactly as they read: the enhancement can fail and
   leave a usable screen, which is the same arrangement the recurrence scope
   question uses.

   THE INPUTS CARRY `form=`, so they still post with the Approve form while they
   are sitting in the dialog. Without that they would be detached from it the
   moment the panel moved, and both answers would arrive unticked whatever was
   pressed.
   --------------------------------------------------------------------------- */
(function () {
    var buttons = document.querySelectorAll('[data-uc-approve-ask]');
    if (!buttons.length) { return; }

    var supported = false;
    try {
        supported = typeof document.createElement('dialog').showModal === 'function';
    } catch (err) {
        supported = false;
    }
    if (!supported) { return; }

    /* Only hidden once we know we can show it again.
     *
     * THE SELECTOR IS THE ATTRIBUTE, NOT THE CLASS (3.72.0). Rejecting now
     * asks the same way approving does, and its panel is not an approval panel
     * and does not want approval styling. What the two share is being a block
     * of controls that belongs inside the confirmation rather than beside it,
     * so that is what the selector says. */
    document.querySelectorAll('[data-uc-ask-panel]').forEach(function (panel) {
        panel.hidden = true;
    });

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (btn.hasAttribute('data-uc-approved')) {
                btn.removeAttribute('data-uc-approved');
                return;
            }
            var panel = document.getElementById(btn.getAttribute('data-uc-approve-ask'));
            if (!panel) { return; }

            e.preventDefault();

            /* Where to put it back. A marker rather than a remembered parent
               and index, because the row around it can be re-rendered by
               nothing else on this screen but a marker is cheap and exact. */
            var home = document.createComment('uc-approve-ask');
            panel.parentNode.insertBefore(home, panel);

            var dialog = document.createElement('dialog');
            dialog.className = 'uc-confirm-modal uc-approve-modal';

            var form = document.createElement('form');
            form.method = 'dialog';

            /* The question and the verb come off the button, so one mechanism
             * serves Approve and Reject without either one's words being
             * written here. The defaults are what this said before it had to
             * serve two. */
            var heading = document.createElement('p');
            heading.className = 'uc-confirm-msg';
            heading.textContent = btn.getAttribute('data-uc-ask-title') || 'Publish this event?';

            var actions = document.createElement('div');
            actions.className = 'uc-confirm-actions';

            var cancel = document.createElement('button');
            cancel.type = 'submit';
            cancel.value = 'cancel';
            cancel.className = 'uc-btn uc-btn-sm';
            cancel.textContent = 'Cancel';

            var ok = document.createElement('button');
            ok.type = 'submit';
            ok.value = 'ok';
            ok.className = 'uc-btn uc-btn-sm '
                + (btn.hasAttribute('data-uc-ask-danger') ? 'uc-btn-danger' : 'uc-btn-go');
            ok.textContent = btn.getAttribute('data-uc-ask-confirm') || 'Approve';

            actions.appendChild(cancel);
            actions.appendChild(ok);

            form.appendChild(heading);
            panel.hidden = false;
            form.appendChild(panel);
            form.appendChild(actions);
            dialog.appendChild(form);
            document.body.appendChild(dialog);

            dialog.addEventListener('close', function () {
                document.body.classList.remove('uc-modal-open');
                var answer = dialog.returnValue;

                /* Home first, whatever the answer: a cancelled dialog that took
                   the panel with it would leave the row unable to ask again. */
                panel.hidden = true;
                home.parentNode.insertBefore(panel, home);
                home.parentNode.removeChild(home);
                dialog.remove();

                if ('ok' === answer) {
                    btn.setAttribute('data-uc-approved', '1');
                    btn.click();
                }
            });

            ucDismissOnBackdrop(dialog);
            document.body.classList.add('uc-modal-open');
            dialog.showModal();
        });
    });
})();

/* ---------------------------------------------------------------------------
   THE FORM LINKS (3.49.0)

   Nothing in caladmin linked to either public form, so sending somebody one
   meant remembering the URL shape. The dashboard now carries a control that
   hands them over.

   THE PANEL IS A <details> IN THE PAGE AND THIS LIFTS IT INTO A <dialog>.
   Same arrangement as the approval prompt and the recurrence scope question,
   and the same reason: with this script missing, or in a browser with no
   <dialog>, the disclosure opens in place and every link is already written
   out. The enhancement can fail and leave a screen that works.

   THE PICKER AND THE COPY BUTTONS ARE DELEGATED FROM `document`, deliberately.
   The panel gets MOVED between the page and the dialog, and a listener bound to
   a node inside it would have to survive that move. Delegation does not care
   where the node currently lives.

   WITHOUT THIS SCRIPT the picker cannot rewrite the box, which is why the
   markup also prints every campaign's link inside a <noscript>: a select that
   silently does nothing would leave the first campaign's link showing while a
   different campaign was chosen, which is a wrong answer wearing the shape of a
   right one.
   --------------------------------------------------------------------------- */
(function () {
    var host = document.querySelector('[data-uc-form-links]');

    /* ---- The picker rewrites the box ------------------------------------
     * The option's value IS the URL, built by SFAF_Submit::url() in PHP, so
     * nothing here assembles an address out of parts. A link this script had
     * to construct would be a second copy of that format, in a second
     * language, free to drift from the one the form actually answers to. */
    document.addEventListener('change', function (e) {
        var select = e.target.closest ? e.target.closest('[data-uc-form-link-series]') : null;
        if (!select) { return; }
        var scope = select.closest('.uc-form-link') || document;
        var out = scope.querySelector('[data-uc-form-link-out]');
        if (out) { out.value = select.value; }
    });

    /* ---- Copy -----------------------------------------------------------
     * Two ways, because the modern one needs a secure context and caladmin is
     * not guaranteed to be on one. If both fail the field is still readable
     * and still selects itself on focus, so the link can always be taken by
     * hand: the button is a convenience over a working control, never the
     * only way to get the value out. */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-uc-copy]') : null;
        if (!btn) { return; }
        e.preventDefault();

        var row = btn.closest('.uc-form-link-row');
        var field = row ? row.querySelector('.uc-form-link-url') : null;
        if (!field) { return; }

        var said = function (word) {
            var was = btn.getAttribute('data-uc-copy-was') || btn.textContent;
            btn.setAttribute('data-uc-copy-was', was);
            btn.textContent = word;
            window.setTimeout(function () { btn.textContent = was; }, 1600);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(field.value).then(
                function () { said('Copied'); },
                function () { field.select(); said('Press Ctrl+C'); }
            );
            return;
        }

        field.select();
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (err) { ok = false; }
        said(ok ? 'Copied' : 'Press Ctrl+C');
    });

    /* ---- The dialog ----------------------------------------------------- */
    if (!host) { return; }

    var supported = false;
    try {
        supported = typeof document.createElement('dialog').showModal === 'function';
    } catch (err) {
        supported = false;
    }
    if (!supported) { return; }

    var body = host.querySelector('.uc-form-links-body');
    var summary = host.querySelector('summary');
    if (!body || !summary) { return; }

    summary.addEventListener('click', function (e) {
        /* The <details> never opens once we can show a dialog instead. Leaving
           it to open as well would put the panel on the page BEHIND the modal
           holding the same fields, with two of every id and two Copy buttons. */
        e.preventDefault();

        var home = document.createComment('uc-form-links');
        body.parentNode.insertBefore(home, body);

        var dialog = document.createElement('dialog');
        dialog.className = 'uc-confirm-modal uc-form-links-modal';

        var form = document.createElement('form');
        form.method = 'dialog';

        var actions = document.createElement('div');
        actions.className = 'uc-confirm-actions';

        var done = document.createElement('button');
        done.type = 'submit';
        done.value = 'done';
        done.className = 'uc-btn uc-btn-sm';
        done.textContent = 'Done';

        actions.appendChild(done);
        form.appendChild(body);
        form.appendChild(actions);
        dialog.appendChild(form);
        document.body.appendChild(dialog);

        dialog.addEventListener('close', function () {
            document.body.classList.remove('uc-modal-open');
            /* Home first, whatever closed it: a dialog that took the panel away
               with it would leave the summary unable to open anything again. */
            home.parentNode.insertBefore(body, home);
            home.parentNode.removeChild(home);
            dialog.remove();
            host.open = false;
        });

        ucDismissOnBackdrop(dialog);
        document.body.classList.add('uc-modal-open');
        dialog.showModal();
    });
})();

/* ---------------------------------------------------------------------------
   THE CENTRED DIALOGS (3.112.1): Cancel event and Delete on Edit event and a
   closed day, and Delete on a tag.

   THE PANEL IS IN THE PAGE AND THIS LIFTS IT INTO A <dialog>, the arrangement
   the approval prompt uses. A button with data-uc-dialog-open names its panel;
   pressing it moves the panel into a dialog opened with showModal(), and
   closing puts it back where it was, hidden. Escape, the dim and Keep close it
   and change nothing.

   With this script missing, or a browser with no <dialog>, the panel stays on
   the page where it was drawn, its form works as it reads, and the Keep
   button, which only closes a dialog, stays hidden.

   The forms move with their panels, and every submit names its form by id, so
   nothing posts with the wrong form while it is in the dialog.
   --------------------------------------------------------------------------- */
(function () {
    var openers = document.querySelectorAll('[data-uc-dialog-open]');
    if (!openers.length) { return; }

    var supported = false;
    try {
        supported = typeof document.createElement('dialog').showModal === 'function';
    } catch (err) {
        supported = false;
    }
    if (!supported) { return; }

    document.querySelectorAll('[data-uc-dialog-panel]').forEach(function (panel) {
        panel.hidden = true;
    });

    function openPanel(panel) {
        if (panel.closest('dialog')) { return; }
        var home = document.createComment('uc-dialog-home');
        panel.parentNode.insertBefore(home, panel);

        var dialog = document.createElement('dialog');
        dialog.className = 'uc-confirm-modal uc-dialog';
        var title = panel.querySelector('.uc-dialog-title');
        if (title && title.id) { dialog.setAttribute('aria-labelledby', title.id); }

        var closers = Array.prototype.slice.call(panel.querySelectorAll('[data-uc-dialog-close]'));

        /* PUT BACK BY WHATEVER CLOSED IT, ONCE. Keep, the dim and Escape each
           close the dialog and restore the panel themselves rather than wait
           for the close event: a browser that queues that event late (headless
           Chrome does not send it at all) would leave the panel inside a
           closed dialog, and the next press would find nothing to open. */
        var restored = false;
        var restore = function () {
            if (restored) { return; }
            restored = true;
            document.body.classList.remove('uc-modal-open');
            closers.forEach(function (b) { b.removeEventListener('click', shut); b.hidden = true; });
            panel.hidden = true;
            home.parentNode.insertBefore(panel, home);
            home.parentNode.removeChild(home);
            if (dialog.open) { dialog.close(); }
            dialog.remove();
        };
        var shut = function (e) { e.preventDefault(); restore(); };
        closers.forEach(function (b) { b.hidden = false; b.addEventListener('click', shut); });

        panel.hidden = false;
        dialog.appendChild(panel);
        document.body.appendChild(dialog);

        dialog.addEventListener('close', restore);
        dialog.addEventListener('cancel', function (e) { e.preventDefault(); restore(); });
        ucDismissOnBackdrop(dialog);
        dialog.addEventListener('click', function (e) { if (e.target === dialog) { restore(); } });
        document.body.classList.add('uc-modal-open');
        dialog.showModal();
        /* The answer that changes nothing has the focus, so a stray Return keeps;
           a form to fill in (Add attendee, 3.148.0) names its first field. */
        var first = panel.querySelector('[data-uc-dialog-focus]');
        if (first) { first.focus(); } else if (closers[0]) { closers[0].focus(); }
    }

    openers.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            var panel = document.getElementById(btn.getAttribute('data-uc-dialog-open'));
            if (!panel) { return; }
            e.preventDefault();
            openPanel(panel);
        });
    });

    /* Arrived to cancel (the events list's Cancel carries cancel=1). */
    var auto = document.querySelector('[data-uc-dialog-panel][data-uc-dialog-autoopen]');
    if (auto) { openPanel(auto); }
})();

/* ---------------------------------------------------------------------------
   ADD ATTENDEE (3.148.0): Text or WhatsApp shows its own consent line and the
   tick, which is then required, and so is the phone. No updates hides both.
   The server asks the same of the post (SFAF_RSVP::add_walk_in()).
   --------------------------------------------------------------------------- */
(function () {
    var panel = document.querySelector('[data-uc-walkin]');
    if (!panel) { return; }
    var consent = panel.querySelector('[data-uc-walkin-consent]');
    var phone = panel.querySelector('[data-uc-walkin-phone]');
    if (!consent || !phone) { return; }
    var tick = consent.querySelector('input[type="checkbox"]');
    function sync() {
        var on = panel.querySelector('input[name="wi_channel"]:checked');
        var channel = on ? on.value : '';
        consent.hidden = !channel;
        tick.required = !!channel;
        phone.required = !!channel;
        panel.querySelectorAll('[data-uc-walkin-consent-for]').forEach(function (line) {
            line.hidden = line.getAttribute('data-uc-walkin-consent-for') !== channel;
        });
    }
    panel.addEventListener('change', function (e) {
        if (e.target && e.target.name === 'wi_channel') { sync(); }
    });
    sync();
})();