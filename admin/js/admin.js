/**
 * SFAF Calendar Admin JS
 */
(function($) {
    'use strict';

    $(document).ready(function() {
        initColorPickers();
        initRepeaters();
        initFaqSetPicker();
        initGofundmeAutofill();
        initShortcodeGenerator();
        initEmbedGenerator();
        initGenerateKey();
        initGofundmeConnect();
        initEventbriteConnect();
        initEventbritePreview();
        initGfmpProbe();
        initGalaxySync();
        initBusyButtons();
    });

    /**
     * Buttons whose action takes real time on the server.
     *
     * "Run now" does the whole scheduled run synchronously, which can be
     * several seconds of sending mail. As a plain submit it looked identical
     * before and during, so people pressed it twice. This is a plain form POST
     * still, so the page navigates when it finishes and there is no success or
     * failure state to restore: the button only has to stop accepting a second
     * press and say that it is working.
     */
    function initBusyButtons() {
        $('button[data-uc-busy]').each(function () {
            var $btn = $(this);
            var $form = $btn.closest('form');
            if (!$form.length) {
                return;
            }
            $form.on('submit', function () {
                if ($btn.prop('disabled')) {
                    return false;
                }
                $btn.prop('disabled', true).attr('aria-busy', 'true')
                    .html('<span class="uc-spinner" aria-hidden="true"></span>' + $btn.attr('data-uc-busy'));
            });
        });
    }

    /**
     * WP color pickers (Branding)
     */
    function initColorPickers() {
        if ($.fn.wpColorPicker) {
            $('.uc-color-field').wpColorPicker();
        }
    }

    /* initLogoUploader() REMOVED IN 3.110.0 with the Logo setting: caladmin's
     * logos come from SFAF's own site and nothing else read the setting. */

    /*
     * initSeriesImage() REMOVED IN 3.28.0.
     *
     * It was the media picker for the series image on the WordPress Series
     * Manager, and that screen went in 3.27.0. Both handlers were delegated off
     * document, so they could never fire and never threw; they simply waited
     * for markup that no longer exists.
     *
     * A series image is set on Series & Categories in /caladmin, which has its
     * own picker in portal.js. The WordPress term screen restored in 3.27.1 is
     * a name, slug and description fallback and deliberately does not offer
     * one.
     */

    /**
     * Repeater rows (GoFundMe + Pardot campaign managers)
     */
    function initRepeaters() {
        $('.uc-repeater').each(function() {
            $(this).data('index', $(this).find('.uc-repeater-row').length);
        });

        $(document).on('click', '.uc-repeater-add', function(e) {
            e.preventDefault();
            var $rep = $(this).closest('.uc-repeater');
            var idx  = $rep.data('index') || 0;
            var tpl  = $rep.find('.uc-repeater-template').html();
            // Unique key so new rows never collide with saved numeric indexes.
            var html = tpl.replace(/__INDEX__/g, 'new-' + idx);
            $rep.find('.uc-repeater-rows').append(html);
            $rep.data('index', idx + 1);
        });

        /*
         * AN EMPTY ROW GOES SILENTLY; A ROW WITH ANYTHING IN IT ASKS FIRST.
         * The twin of confirmRemoval() in portal.js, and the reasoning is
         * written out there. In short: adding four rows and removing three is
         * ordinary editing and must not cost three dialogs, but somebody who
         * typed a question and has not written the answer yet has still done
         * work, and there is no undo.
         *
         * EITHER FIELD COUNTS. The test is "is there anything here", not "is
         * this row finished". The answer in wp-admin is a plain textarea, so
         * unlike the portal there is no editor to ask.
         */
        $(document).on('click', '.uc-repeater-remove', function(e) {
            e.preventDefault();
            var $row = $(this).closest('.uc-repeater-row');
            if ($row.hasClass('uc-faq-row')) {
                var typed = false;
                $row.find('input[type=text], textarea').each(function() {
                    if ($.trim(this.value) !== '') { typed = true; }
                });
                if (typed && !window.confirm('Remove this question? What you have typed in it will be lost.')) {
                    return;
                }
            }
            $row.remove();
        });
    }

    /**
     * Apply a saved FAQ set into the FAQ metabox repeater.
     *
     * COPY, IN THE BROWSER, APPEND ONLY. The set's rows are written into the
     * repeater as ordinary new rows and saved when the event is updated, so
     * nothing already typed into the editor is lost and the manager can edit
     * or delete any of them first. Existing rows are never rewritten and never
     * reordered.
     *
     * Rows a platform owns are not in this repeater: they are listed above it
     * as plain text with no form fields, so nothing here can reach them. They
     * are still counted when checking for duplicates, because a set repeating
     * a question the campaign already answers should not add it again.
     *
     * An applied row is a question and an answer and nothing else, so it
     * carries no source_faq_id and SFAF_Sources::sync_faqs() treats it as
     * manual content: never touched, never reordered away, never removed.
     */
    function initFaqSetPicker() {
        var applied = 0; // keeps the generated field indexes unique per page

        $('[data-uc-faq-picker]').each(function() {
            var $picker = $(this);
            var $select = $picker.find('[data-uc-faq-set]');
            var $button = $picker.find('[data-uc-faq-apply]');
            var $said   = $picker.find('[data-uc-faq-said]');
            var raw     = $picker.find('[data-uc-faq-sets]').text();
            if (!$select.length || !$button.length || !raw) {
                return;
            }

            var sets;
            try {
                sets = JSON.parse(raw);
            } catch (err) {
                return;
            }

            var $block = $picker.parent();
            var $rep   = $block.find('.uc-repeater').first();
            var $rows  = $rep.find('.uc-repeater-rows').first();
            var tpl    = $rep.find('.uc-repeater-template').html();
            if (!$rows.length || !tpl) {
                return;
            }

            /* Same identity rule as SFAF_FAQ_Sets::fingerprint(), so applying
             * here and applying on the server skip the same rows. */
            function fingerprint(text) {
                return String(text == null ? '' : text).replace(/\s+/g, ' ').replace(/^ | $/g, '').toLowerCase();
            }

            /* Questions already on this event: the editable rows, and the
             * platform's read-only ones listed above them. */
            function present() {
                var seen = {};
                $block.find('.uc-faq-row input[type="text"]').each(function() {
                    var print = fingerprint($(this).val());
                    if (print) { seen[print] = true; }
                });
                $block.find('.uc-faq-readonly li strong').each(function() {
                    var print = fingerprint($(this).text());
                    if (print) { seen[print] = true; }
                });
                return seen;
            }

            $button.on('click', function(e) {
                e.preventDefault();

                var set = sets[$select.val()];
                if (!set || !set.rows || !set.rows.length) {
                    $said.text('That set has no questions in it.').prop('hidden', false);
                    return;
                }

                var seen = present();
                var added = 0;
                var skipped = 0;

                $.each(set.rows, function(i, row) {
                    var print = fingerprint(row.question);
                    if (print && seen[print]) {
                        skipped++;
                        return;
                    }
                    var $row = $(tpl.replace(/__INDEX__/g, 'set-' + applied));
                    applied++;
                    $row.find('input[type="text"]').val(row.question || '');
                    $row.find('textarea').val(row.answer || '');
                    $rows.append($row);
                    seen[print] = true;
                    added++;
                });

                var name = set.name || 'that set';
                if (!added) {
                    $said.text('Every question in "' + name + '" is already on this event, so nothing was added.');
                } else {
                    $said.text('Added ' + added + ' question' + (added === 1 ? '' : 's') + ' from "' + name + '"'
                        + (skipped ? ', and skipped ' + skipped + ' already here' : '')
                        + '. Update the event to keep them.');
                }
                $said.prop('hidden', false);
            });

            $picker.prop('hidden', false);
        });
    }

    /**
     * Per-event GoFundMe campaign dropdown autofills the URL + goal fields.
     */
    function initGofundmeAutofill() {
        $(document).on('change', '.uc-gofundme-select', function() {
            var url  = $(this).val();
            var goal = $(this).find(':selected').data('goal');
            if (url) {
                $('#uc_gofundme_url').val(url);
                $('#uc_gofundme_goal').val(goal || '');
            }
        });
    }

    /**
     * Shortcode generator: live-build the shortcode and copy it.
     */
    function initShortcodeGenerator() {
        var $out = $('#uc-gen-output');
        if (!$out.length) {
            return;
        }

        function build() {
            var type      = $('#uc-gen-type').val();
            var category  = $('#uc-gen-category').val();
            var organizer = $('#uc-gen-organizer').val();
            var count     = $('#uc-gen-count').val();
            var layout    = $('#uc-gen-layout').val();
            var filters   = $('#uc-gen-filters').is(':checked');

            var attrs = [];
            if (category)  { attrs.push('category="' + category + '"'); }
            if (organizer) { attrs.push('organizer="' + organizer + '"'); }

            if (type === 'upcoming_events') {
                $('.uc-gen-calendar-only').hide();
                if (count) { attrs.push('count="' + count + '"'); }
            } else {
                $('.uc-gen-calendar-only').show();
                if (count) { attrs.push('per_page="' + count + '"'); }
                if (layout && layout !== 'cards') { attrs.push('layout="' + layout + '"'); }
                if (!filters) { attrs.push('show_filters="no"'); }
            }

            $out.val('[' + type + (attrs.length ? ' ' + attrs.join(' ') : '') + ']');
        }

        $('.uc-gen-input, #uc-gen-filters').on('input change', build);
        build();

        $('#uc-gen-copy').on('click', function() {
            var text = $out.val();
            var done = function() { $('#uc-gen-copied').stop(true, true).fadeIn().delay(1500).fadeOut(); };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done, function() { fallbackCopy(text); done(); });
            } else {
                fallbackCopy(text);
                done();
            }
        });

        function fallbackCopy(text) {
            var $tmp = $('<textarea>').val(text).appendTo('body').select();
            try { document.execCommand('copy'); } catch (e) {}
            $tmp.remove();
        }
    }

    /**
     * Multi-site: generate a 32-char API key via AJAX (no page reload).
     */
    function initGenerateKey() {
        $(document).on('click', '.uc-generate-key', function() {
            var $btn = $(this);
            $btn.prop('disabled', true).text('Generating…');
            $.post(sfafAdmin.ajaxUrl, {
                action: 'uc_generate_key',
                nonce: sfafAdmin.nonce
            }).done(function(resp) {
                if (resp && resp.success && resp.data && resp.data.key) {
                    $('#uc_multisite_api_key').val(resp.data.key);
                }
            }).always(function() {
                $btn.prop('disabled', false).text('Generate Key');
            });
        });
    }

    /**
     * GoFundMe Pro: real connection test.
     *
     * Posts whatever is currently in the credential fields, so the button works
     * before the settings have been saved. A blank secret means "use the stored
     * one" — which is what the write-only field submits when it has not been
     * retyped. The secret is sent to our own admin-ajax endpoint only, and
     * neither it nor the returned token is ever displayed.
     */
    function initGofundmeConnect() {
        $(document).on('click', '.uc-gofundme-connect', function(e) {
            e.preventDefault();

            var $btn  = $(this);
            var $pill = $btn.closest('.uc-conn-controls').find('.uc-conn-pill');
            var $msg  = $('.uc-gofundme-conn-msg');
            var label = $btn.text();

            $btn.prop('disabled', true).text('Testing…');
            $pill.removeClass('is-connected').text('Testing…');
            $msg.hide().removeClass('notice notice-success notice-error').text('');

            $.post(sfafAdmin.ajaxUrl, {
                action: 'sfaf_gfmp_connect',
                nonce: sfafAdmin.nonce,
                client_id: $('input[name="uc_settings[gofundme_client_id]"]').val() || '',
                client_secret: $('input[name="uc_settings[gofundme_client_secret]"]').val() || ''
            }).done(function(res) {
                var ok = res && res.success;
                var data = (res && res.data) || {};
                $pill.toggleClass('is-connected', !!ok).text(ok ? 'Connected' : 'Not connected');
                $msg.addClass(ok ? 'notice notice-success' : 'notice notice-error')
                    .text((ok ? '' : 'Connection failed: ') + (data.message || (ok ? 'Connected.' : 'Unknown error.'))
                          + (data.endpoint ? ' [endpoint: ' + data.endpoint + ']' : ''))
                    .slideDown();
            }).fail(function(xhr) {
                $pill.removeClass('is-connected').text('Not connected');
                $msg.addClass('notice notice-error')
                    .text('Connection failed: the request to WordPress itself failed (HTTP ' + xhr.status + ').')
                    .slideDown();
            }).always(function() {
                $btn.prop('disabled', false).text(label);
            });
        });
    }

    /**
     * Eventbrite: real connection test.
     *
     * Posts whatever is currently in the token field, so the button works
     * before the settings have been saved. A blank token means "use the stored
     * one" — which is what the write-only field submits when it has not been
     * retyped. The token is sent to our own admin-ajax endpoint only, and is
     * never displayed or returned.
     *
     * The panel-header badge is updated too, so it cannot keep claiming a
     * connection that has just failed.
     */
    function initEventbriteConnect() {
        $(document).on('click', '.uc-eventbrite-connect', function(e) {
            e.preventDefault();

            var $btn   = $(this);
            var $pill  = $btn.closest('.uc-conn-controls').find('.uc-conn-pill');
            var $badge = $btn.closest('.uc-integration-panel').find('.uc-eventbrite-panel-status');
            var $msg   = $('.uc-eventbrite-conn-msg');
            var label  = $btn.text();

            $btn.prop('disabled', true).text('Testing…');
            $pill.removeClass('is-connected').text('Testing…');
            $msg.hide().removeClass('notice notice-success notice-error').text('');

            $.post(sfafAdmin.ajaxUrl, {
                action: 'sfaf_eventbrite_connect',
                nonce: sfafAdmin.nonce,
                private_token: $('input[name="uc_settings[eventbrite_private_token]"]').val() || ''
            }).done(function(res) {
                var ok = res && res.success;
                var data = (res && res.data) || {};
                $pill.toggleClass('is-connected', !!ok).text(ok ? (data.pill || 'Connected') : 'Not connected');
                $badge.toggleClass('uc-status-connected', !!ok)
                      .toggleClass('uc-status-pending', !ok)
                      .text(ok ? 'Connected' : 'Not verified');
                $msg.addClass(ok ? 'notice notice-success' : 'notice notice-error')
                    .text((ok ? '' : 'Connection failed: ') + (data.message || (ok ? 'Connected.' : 'Unknown error.'))
                          + (data.endpoint ? ' [endpoint: ' + data.endpoint + ']' : ''))
                    .slideDown();
            }).fail(function(xhr) {
                $pill.removeClass('is-connected').text('Not connected');
                $badge.removeClass('uc-status-connected').addClass('uc-status-pending').text('Not verified');
                $msg.addClass('notice notice-error')
                    .text('Connection failed: the request to WordPress itself failed (HTTP ' + xhr.status + ').')
                    .slideDown();
            }).always(function() {
                $btn.prop('disabled', false).text(label);
            });
        });
    }

    /**
     * Eventbrite: fetch and preview events.
     *
     * Read-only — the server creates nothing. Everything rendered here goes in
     * through .text(), so an event name or address from Eventbrite is shown as
     * the characters it contains and can never become markup.
     */
    function initEventbritePreview() {
        // Small builder: a <div>/<span>/etc with text content, never HTML.
        function el(tag, cls, text) {
            var $n = $('<' + tag + '>');
            if (cls) { $n.addClass(cls); }
            if (text !== undefined && text !== null && text !== '') { $n.text(String(text)); }
            return $n;
        }

        // One "Label: value" line, skipped entirely when there is no value.
        function field($into, label, value) {
            if (value === undefined || value === null || value === '' || value === false) { return; }
            var $p = el('div', 'uc-eb-field');
            $p.append(el('span', 'uc-eb-key', label + ': '));
            $p.append(el('span', 'uc-eb-val', value));
            $into.append($p);
        }

        function renderEvent(ev) {
            var $card = el('div', 'uc-eb-event');

            $card.append(el('h4', null, ev.name || '(no name)'));
            field($card, 'ID', ev.id);
            field($card, 'Status', ev.status);

            var start = ev.start_local || '(none)';
            if (ev.start_timezone) { start += ' (' + ev.start_timezone + ')'; }
            if (ev.start_utc) { start += '  ·  UTC ' + ev.start_utc; }
            field($card, 'Start', start);

            var end = ev.end_local || '';
            if (end && ev.end_timezone) { end += ' (' + ev.end_timezone + ')'; }
            if (end && ev.end_utc) { end += '  ·  UTC ' + ev.end_utc; }
            field($card, 'End', end);

            if (ev.online_event) { field($card, 'Online event', 'yes'); }
            field($card, 'Listed', ev.listed ? 'yes' : 'no');
            field($card, 'Capacity', (ev.capacity === null || ev.capacity === undefined) ? '' : ev.capacity);
            field($card, 'Currency', ev.currency);

            // Venue — say plainly when the expansion came back empty, so an
            // absent address is never mistaken for a failed request.
            if (ev.venue_expanded) {
                field($card, 'Venue', ev.venue_name || '(unnamed venue)');
                field($card, 'Address', ev.venue_address || '(no address on the venue)');
            } else {
                field($card, 'Venue', ev.venue_id
                    ? '(not expanded, venue_id ' + ev.venue_id + ')'
                    : (ev.online_event ? '(none, online event)' : '(none)'));
            }

            if (ev.logo_expanded) {
                field($card, 'Logo', ev.logo_url || '(logo object present, no url)');
                if (ev.logo_original && ev.logo_original !== ev.logo_url) {
                    field($card, 'Logo (original)', ev.logo_original);
                }
            } else {
                field($card, 'Logo', '(none)');
            }

            field($card, 'URL', ev.url);

            var d = ev.description || {};
            var desc = [];
            desc.push(d.has_text ? 'text yes (' + d.text_length + ' chars)' : 'text no');
            desc.push(d.has_html ? 'html yes (' + d.html_length + ' chars)' : 'html no');
            desc.push(d.has_summary ? 'summary yes' : 'summary no');
            field($card, 'Description', desc.join(' · '));
            field($card, 'Excerpt', d.excerpt);

            field($card, 'Organization', ev.organization_name
                ? ev.organization_name + ' (' + ev.organization_id + ')'
                : ev.organization_id);

            return $card;
        }

        function render($out, data) {
            $out.empty();

            var $sum = el('div', 'uc-eb-summary');
            $sum.append(el('h3', null, 'Fetched ' + data.total + ' event' + (data.total === 1 ? '' : 's')
                + ' from ' + data.organization_count + ' organization' + (data.organization_count === 1 ? '' : 's')));
            field($sum, 'Status requested', data.status);
            field($sum, 'Expansions requested', data.expand);
            if (data.endpoints) {
                field($sum, 'Organizations endpoint', data.endpoints.organizations);
                field($sum, 'Events endpoint', data.endpoints.events);
            }
            $out.append($sum);

            // Anything the fetch could not finish is stated, not swallowed.
            if (data.notes && data.notes.length) {
                var $notes = el('div', 'uc-eb-notes notice notice-warning');
                $notes.append(el('p', null, 'Incomplete results:'));
                var $ul = el('ul');
                $.each(data.notes, function(_, n) { $ul.append(el('li', null, n)); });
                $notes.append($ul);
                $out.append($notes);
            }

            var $orgs = el('div', 'uc-eb-orgs');
            $orgs.append(el('h3', null, 'Organizations'));
            $.each(data.organizations || [], function(_, org) {
                var $row = el('div', 'uc-eb-org');
                $row.append(el('strong', null, org.name || '(unnamed)'));
                $row.append(el('span', null, '  id ' + org.id));
                $row.append(el('span', null, ', ' + org.count + ' event' + (org.count === 1 ? '' : 's')
                    + ' over ' + org.pages + ' page' + (org.pages === 1 ? '' : 's')));
                if (org.endpoint) { field($row, 'Endpoint', org.endpoint); }
                if (org.error) {
                    $row.append(el('div', 'uc-eb-org-error notice notice-error', 'Failed: ' + org.error));
                }
                $orgs.append($row);
            });
            $out.append($orgs);

            var $events = el('div', 'uc-eb-events');
            $events.append(el('h3', null, 'Events'));
            if (!data.events || !data.events.length) {
                $events.append(el('p', null, 'No events came back for that status.'));
            } else {
                $.each(data.events, function(_, ev) { $events.append(renderEvent(ev)); });
            }
            $out.append($events);

            if (data.sample_raw) {
                var $raw = el('div', 'uc-eb-raw');
                $raw.append(el('h3', null, 'Raw payload of the first event, exactly as received'));
                $raw.append(el('pre', 'uc-eb-pre', data.sample_raw));
                $out.append($raw);
            }

            $out.show();
        }

        $(document).on('click', '.uc-eventbrite-preview', function(e) {
            e.preventDefault();

            var $btn   = $(this);
            var $panel = $btn.closest('.uc-integration-panel');
            var $msg   = $panel.find('.uc-eventbrite-fetch-msg');
            var $out   = $panel.find('.uc-eventbrite-preview-out');
            var label  = $btn.text();

            $btn.prop('disabled', true).text('Fetching…');
            $msg.hide().removeClass('notice notice-success notice-error').text('');
            $out.hide().empty();

            $.post(sfafAdmin.ajaxUrl, {
                action: 'sfaf_eventbrite_preview',
                nonce: sfafAdmin.nonce,
                status: $panel.find('.uc-eventbrite-status').val() || 'live',
                private_token: $('input[name="uc_settings[eventbrite_private_token]"]').val() || ''
            }).done(function(res) {
                var data = (res && res.data) || {};
                if (res && res.success) {
                    $msg.addClass('notice notice-success')
                        .text('Fetched ' + data.total + ' event(s) from ' + data.organization_count
                              + ' organization(s). Nothing was imported.')
                        .slideDown();
                    render($out, data);
                } else {
                    $msg.addClass('notice notice-error')
                        .text('Fetch failed: ' + (data.message || 'Unknown error.')
                              + (data.endpoint ? ' [endpoint: ' + data.endpoint + ']' : ''))
                        .slideDown();
                }
            }).fail(function(xhr) {
                $msg.addClass('notice notice-error')
                    .text('Fetch failed: the request to WordPress itself failed (HTTP ' + xhr.status + ').')
                    .slideDown();
            }).always(function() {
                $btn.prop('disabled', false).text(label);
            });
        });
    }

    /**
     * [PROBE] GoFundMe Pro campaign probe — temporary diagnostic.
     *
     * Remove this function, its call in ready(), the panel markup in
     * class-sfaf-admin.php and the [PROBE] block in class-sfaf-gfmp.php
     * together once the campaign payload has been observed.
     *
     * Prints each endpoint's status and body untouched. Bodies go into
     * readonly textareas rather than markup: it keeps them byte-for-byte,
     * makes them selectable for pasting back, and means nothing the API
     * returns can become HTML on this page.
     */
    function initGfmpProbe() {
        var lastText = '';

        function block(r, maxBody) {
            var $b = $('<div class="uc-probe-result">');
            var ok = r.status >= 200 && r.status < 300;

            $b.append($('<h4>').text(r.path));
            var $meta = $('<div class="uc-probe-meta">');
            $meta.append($('<div>').text('URL: ' + r.url));
            if (r.error) {
                $meta.append($('<div class="uc-probe-err">').text('Error: ' + r.error));
            } else {
                $meta.append($('<div>').text(
                    'HTTP ' + r.status + (r.message ? ' ' + r.message : '') +
                    '   ·   ' + (r.content_type || 'no content-type') +
                    '   ·   ' + r.length + ' bytes'
                ));
            }
            if (r.truncated) {
                $meta.append($('<div class="uc-probe-err">').text(
                    'TRUNCATED for display: body was ' + r.length + ' bytes, cut at ' + maxBody +
                    '. Everything after byte ' + maxBody + ' is not shown.'
                ));
            }
            $b.append($meta);
            $b.addClass(r.error ? 'is-err' : (ok ? 'is-ok' : 'is-bad'));

            if (r.body !== '') {
                // Pretty-print only when it really is JSON. Key order is
                // preserved and nothing is dropped; if it does not parse, the
                // bytes are shown exactly as received.
                var shown = r.body, note = 'Raw body, exactly as received.';
                try {
                    var parsed = JSON.parse(r.body);
                    shown = JSON.stringify(parsed, null, 2);
                    note = 'Pretty-printed from valid JSON. Key order preserved, nothing filtered. Raw bytes are in the box below.';
                } catch (e) { /* not JSON: show it raw */ }

                $b.append($('<p class="uc-probe-note">').text(note));
                $b.append($('<pre class="uc-probe-pre">').text(shown));
                $b.append($('<label class="uc-probe-rawlabel">').text('Raw body (select all to copy):'));
                $b.append($('<textarea class="uc-probe-raw" readonly rows="4">').val(r.body));
            } else if (!r.error) {
                $b.append($('<p class="uc-probe-note">').text('Empty body.'));
            }

            return $b;
        }

        function asText(data) {
            var lines = ['GoFundMe Pro campaign probe',
                         'campaign id: ' + data.campaign_id,
                         'data base:   ' + data.base, ''];
            $.each(data.results || [], function (_, r) {
                lines.push('=========================================================');
                lines.push('PATH:   ' + r.path);
                lines.push('URL:    ' + r.url);
                if (r.error) {
                    lines.push('ERROR:  ' + r.error);
                } else {
                    lines.push('STATUS: ' + r.status + (r.message ? ' ' + r.message : ''));
                    lines.push('TYPE:   ' + (r.content_type || '(none)'));
                    lines.push('BYTES:  ' + r.length + (r.truncated ? '  [TRUNCATED at ' + data.max_body + ']' : ''));
                }
                lines.push('---------------------------------------------------------');
                lines.push(r.body === '' ? '(empty body)' : r.body);
                lines.push('');
            });
            return lines.join('\n');
        }

        $(document).on('click', '.uc-gfmp-probe', function (e) {
            e.preventDefault();

            var $btn  = $(this);
            var $box  = $btn.closest('.uc-probe-box');
            var $msg  = $box.find('.uc-probe-msg');
            var $out  = $box.find('.uc-probe-out');
            var $copy = $box.find('.uc-probe-copy');
            var label = $btn.text();
            var id    = ($box.find('.uc-probe-id').val() || '').trim();

            if (!id) {
                $msg.removeClass('notice-success').addClass('notice notice-error').text('Enter a campaign ID first.').show();
                return;
            }

            $btn.prop('disabled', true).text('Probing…');
            $msg.hide().removeClass('notice notice-success notice-error').text('');
            $out.hide().empty();
            $copy.hide();

            $.post(sfafAdmin.ajaxUrl, {
                action: 'sfaf_gfmp_probe',
                nonce: sfafAdmin.nonce,
                campaign_id: id
            }).done(function (res) {
                var data = (res && res.data) || {};
                if (!res || !res.success) {
                    $msg.addClass('notice notice-error').text('Probe failed: ' + (data.message || 'Unknown error.')).show();
                    return;
                }
                $.each(data.results || [], function (_, r) { $out.append(block(r, data.max_body)); });
                lastText = asText(data);
                $msg.addClass('notice notice-success')
                    .text('Probed ' + (data.results || []).length + ' endpoint(s) for campaign ' + data.campaign_id +
                          '. Nothing was imported or changed.')
                    .show();
                $out.show();
                $copy.show();
            }).fail(function (xhr) {
                $msg.addClass('notice notice-error')
                    .text('Probe failed: the request to WordPress itself failed (HTTP ' + xhr.status + ').').show();
            }).always(function () {
                $btn.prop('disabled', false).text(label);
            });
        });

        $(document).on('click', '.uc-probe-copy', function (e) {
            e.preventDefault();
            var $btn = $(this), orig = $btn.text();
            if (!lastText) { return; }
            var done = function () { $btn.text('Copied'); setTimeout(function () { $btn.text(orig); }, 1500); };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(lastText).then(done, function () { $btn.text('Copy failed'); });
            } else {
                var $t = $('<textarea>').val(lastText).appendTo('body').select();
                try { document.execCommand('copy'); done(); } catch (err) { $btn.text('Copy failed'); }
                $t.remove();
            }
        });
    }

    /**
     * Galaxy Digital: Sync Now (demo — third-party call not wired).
     */
    function initGalaxySync() {
        $(document).on('click', '.uc-galaxy-sync', function() {
            var $btn = $(this);
            var orig = $btn.text();
            $btn.prop('disabled', true).text('Syncing…');
            setTimeout(function() {
                $btn.prop('disabled', false).text(orig);
                window.alert('Demo: in production this calls the Galaxy Digital API to import volunteer needs.');
            }, 600);
        });
    }

    /* -----------------------------------------------------------------------
     * Embed code generator
     *
     * Writes the block to paste into another site, and drives a live preview of
     * that same block using embed.js — the preview is a real embed hitting the
     * real endpoint, so if it works here it works there.
     * -------------------------------------------------------------------- */

    function initEmbedGenerator() {
        var $screen = $('.uc-embed-gen');
        if (!$screen.length) {
            return;
        }

        var scriptUrl = $screen.attr('data-script-url') || '';
        var $code = $('#uc-embed-code');
        var $preview = $('#uc-embed-preview');
        var previewTimer = null;

        /**
         * Everything the block needs, read off the form.
         *
         * Display mode and filter are independent: any of the three modes
         * combines with any filter, which is why they are two controls rather
         * than a list of preset block types.
         */
        function currentChoices() {
            var view = $('.uc-embed-view:checked').val() || 'list';
            var type = $('#uc-embed-filter-type').val() || '';
            var perPage = parseInt($('#uc-embed-per-page').val(), 10);
            var count = parseInt($('#uc-embed-count').val(), 10);

            var $which = type ? $('#uc-embed-' + type) : $();
            var value = $which.length ? ($which.val() || '') : '';
            var name = $which.length ? ($which.find('option:selected').attr('data-name') || '') : '';
            /* Series are ticks, one or several (3.147.0): the ids in list
             * order, comma separated, and their names for the comment. */
            /* Categories are ticks beside them (3.150.0), written as
             * data-category, and the two together are an OR. */
            var catValue = '';
            var catName = '';
            if (type === 'series') {
                var $ticked = $('.uc-embed-series-id:checked');
                value = $ticked.map(function () { return this.value; }).get().join(',');
                name = andList($ticked.map(function () { return $(this).attr('data-name') || ''; }).get());
                var $cats = $('.uc-embed-category-slug:checked');
                catValue = $cats.map(function () { return this.value; }).get().join(',');
                catName = andList($cats.map(function () { return $(this).attr('data-name') || ''; }).get());
            }

            return {
                view: view,
                toggle: $('#uc-embed-toggle').is(':checked'),
                sourceLinks: $('#uc-embed-source-links').is(':checked'),
                isolate: $('#uc-embed-isolate').is(':checked'),
                filterType: value ? type : '',
                filterValue: value,
                filterName: name,
                categoryValue: catValue,
                categoryName: catName,
                perPage: (perPage > 0 ? perPage : 12),
                count: (count > 0 ? count : 10),
                // Read raw and trimmed but NOT defaulted. An empty box means
                // "no heading", which is a real choice, so it must survive to
                // attrsFor() rather than being turned back into the default
                // here. See SFAF_Shortcodes::sidebar_heading().
                // Quotes and angle brackets stripped, not escaped: this value is
                // pasted into an HTML attribute in generated markup that a
                // person then copies by hand, and one stray double quote there
                // ends the attribute and breaks the block silently. The server
                // sanitizes again on the way in; this is about the snippet
                // being copy-pasteable.
                heading: $.trim($('#uc-embed-heading').val() || '').replace(/["'<>]/g, ''),
                /* THE ORDER IS THE ORDER THEY RENDER IN, and it is the order
                 * a visitor asks the questions: category is the broadest, then
                 * who is putting it on, then which run of that programme. Built
                 * as a list rather than three booleans so the attribute and the
                 * summary below cannot disagree about the order. */
                filterRows: ['category', 'organizer', 'series'].filter(function (row) {
                    return $('#uc-embed-filter-' + row).is(':checked');
                }),
                // Pinned event ids, in the order ticked down the list (3.111.0).
                pin: $('.uc-embed-pin-id:checked').map(function () { return this.value; }).get().join(',')
            };
        }

        /** Names joined as a sentence: "A", "A and B", "A, B and C". */
        function andList(names) {
            return names.length > 1
                ? names.slice(0, -1).join(', ') + ' and ' + names[names.length - 1]
                : (names[0] || '');
        }

        /** Show only the fields that apply to the current mode and filter. */
        function syncVisibility(choices) {
            $screen.find('[data-when-view]').each(function () {
                var allowed = ($(this).attr('data-when-view') || '').split(/\s+/);
                $(this).prop('hidden', allowed.indexOf(choices.view) === -1);
            });

            // Keyed off the SELECT's own value, not the resolved filter: the
            // "which one" list has to stay on screen while a taxonomy is
            // chosen but empty, or picking "One organizer" with no organizers
            // yet would hide the box explaining that.
            var type = $('#uc-embed-filter-type').val() || '';
            $screen.find('[data-when-filter]').each(function () {
                $(this).prop('hidden', $(this).attr('data-when-filter') !== type);
            });
        }

        /**
         * The plain-English comment above the block. This is the whole point of
         * generating readable markup: someone opening the page in a year should
         * be able to tell what it shows without decoding a series ID.
         */
        function summarize(choices) {
            var what = choices.filterName
                ? ({
                    organizer: 'events from ' + choices.filterName,
                    series: 'the ' + choices.filterName + ' series'
                })[choices.filterType]
                : '';
            if (choices.categoryName) {
                what = (what ? what + ' and ' : '') + choices.categoryName + ' events';
            }
            what = what || 'all upcoming events';

            var how;
            if (choices.view === 'sidebar') {
                how = 'the next ' + choices.count + ' dates, as a narrow sidebar';
            } else if (choices.view === 'calendar') {
                how = 'as a month calendar' + (choices.toggle ? ', with a list toggle' : '');
            } else if (choices.view === 'combined') {
                // No toggle mentioned: the combined mode has none, because both
                // views are on screen.
                how = 'as a month calendar beside the next ' + choices.count + ' dates';
            } else {
                how = 'as a list, ' + choices.perPage + ' at a time' + (choices.toggle ? ', with a calendar toggle' : '');
            }

            var summary = 'SFAF Calendar: ' + what + ', ' + how;
            if (choices.view !== 'sidebar') {
                summary += choices.filterRows.length
                    ? ', filtered by ' + choices.filterRows.join(', ')
                    : ', without visitor filters';
            }
            // Said in the comment above the snippet, because somebody reading a
            // page's source months from now needs to know why these links leave
            // the site. Only when it is on: the default needs no explaining.
            if (choices.sourceLinks) {
                summary += ', opening imported events at their source';
            }
            if (choices.isolate) {
                summary += ', protected from the host page\'s styles';
            }
            if (choices.pin && choices.view !== 'combined') {
                var pins = choices.pin.split(',').length;
                summary += ', with ' + pins + ' pinned event' + (pins === 1 ? '' : 's') + ' first';
            }

            // Nothing here may close the comment early.
            return summary.replace(/--+/g, '-').replace(/[<>]/g, '');
        }

        /** The data attributes a block carries, in one place for code + preview. */
        function attrsFor(choices) {
            var attrs = { 'data-view': choices.view };

            if (choices.filterType && choices.filterValue) {
                attrs['data-' + choices.filterType] = choices.filterValue;
            }
            if (choices.categoryValue) {
                attrs['data-category'] = choices.categoryValue;
            }
            if (choices.view === 'sidebar') {
                attrs['data-count'] = String(choices.count);
                /*
                 * ALWAYS WRITTEN, INCLUDING WHEN EMPTY, and that is the point
                 * of generating it here. A block that carries data-heading=""
                 * is saying "no heading"; a block with no data-heading at all
                 * is an older paste that should keep the default. The
                 * generator always states the choice, so a block it produces is
                 * never ambiguous, and only hand-written or pre-3.18.0 blocks
                 * fall into the default case.
                 */
                attrs['data-heading'] = choices.heading;
            } else {
                // The combined view's sidebar takes the same count (3.111.0).
                if (choices.view === 'combined') {
                    attrs['data-count'] = String(choices.count);
                }
                attrs['data-per-page'] = String(choices.perPage);
                /* 'none' said out loud, because an absent attribute means
                 * "not stated" and falls back to the old show_filters default,
                 * which is all three. See SFAF_Shortcodes::filter_rows(). */
                attrs['data-filters'] = choices.filterRows.length ? choices.filterRows.join(',') : 'none';
                attrs['data-toggle'] = choices.toggle ? 'yes' : 'no';
            }

            /*
             * OUTSIDE THE IF, because it applies to every mode including
             * sidebar: a sidebar row is a link to an event like any other.
             *
             * ALWAYS WRITTEN, for the same reason data-heading always is. A
             * block the generator made states its choice, so it is never
             * ambiguous; a block with no attribute at all is an older paste and
             * follows the shipped default, which is what lets that default be
             * flipped later without re-pasting anything.
             */
            attrs['data-source-links'] = choices.sourceLinks ? 'yes' : 'no';

            // Only when ticked: a block without it is drawn in the host page,
            // as every block was before 3.111.0.
            if (choices.isolate) {
                attrs['data-isolate'] = 'yes';
            }

            // Only when something is pinned, and never on the combined view (3.111.0).
            if (choices.pin && choices.view !== 'combined') {
                attrs['data-pin'] = choices.pin;
            }

            return attrs;
        }

        function buildBlock(choices) {
            var attrs = attrsFor(choices);
            var lines = [];
            lines.push('<!-- ' + summarize(choices) + ' -->');
            lines.push('<div class="sfaf-calendar-embed" data-sfaf-calendar');
            for (var key in attrs) {
                if (Object.prototype.hasOwnProperty.call(attrs, key)) {
                    lines.push('     ' + key + '="' + attrs[key] + '"');
                }
            }
            lines[lines.length - 1] = lines[lines.length - 1] + '></div>';
            lines.push('<script src="' + scriptUrl + '" async><\/script>');

            return lines.join('\n');
        }

        /** Rebuild the preview embed from the current choices. */
        function refreshPreview(choices) {
            if (!$preview.length || !window.sfafCalendarEmbed) {
                return;
            }

            var block = $('<div class="sfaf-calendar-embed"></div>');
            block.attr('data-sfaf-calendar', '');
            var attrs = attrsFor(choices);
            for (var key in attrs) {
                if (Object.prototype.hasOwnProperty.call(attrs, key)) {
                    block.attr(key, attrs[key]);
                }
            }

            $preview.empty().append(block);
            window.sfafCalendarEmbed.scan();
        }

        function update() {
            var choices = currentChoices();
            syncVisibility(choices);
            $code.val(buildBlock(choices));

            // The preview costs a request, so let a run of clicks settle first.
            clearTimeout(previewTimer);
            previewTimer = setTimeout(function () {
                refreshPreview(choices);
            }, 350);
        }

        $screen.on('change input', 'input, select', update);

        /* The pin list's search: narrows the list by title, ticks untouched (3.111.0). */
        $('#uc-embed-pin-search').on('input', function () {
            var q = $.trim(this.value).toLowerCase();
            $('.uc-embed-pin').each(function () {
                $(this).prop('hidden', q !== '' && ($(this).attr('data-uc-pin-title') || '').indexOf(q) === -1);
            });
        });

        $('#uc-embed-copy').on('click', function () {
            var $note = $('#uc-embed-copied');

            function report(copied) {
                $note.text(copied ? 'Copied.' : 'Select the block and press Ctrl+C.');
                setTimeout(function () { $note.text(''); }, 3000);
            }

            // Leave the block selected either way, so Ctrl+C works if the
            // clipboard API is blocked (it needs a secure context).
            $code[0].select();

            function legacyCopy() {
                var copied = false;
                try {
                    copied = document.execCommand('copy');
                } catch (e) {
                    copied = false;
                }
                report(copied);
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText($code.val()).then(function () {
                    report(true);
                }, legacyCopy);
            } else {
                legacyCopy();
            }
        });

        update();
    }

})(jQuery);

/**
 * THE WARNING ON LEAVING THE EVENT EDITOR WITH UNSAVED CHANGES (3.113.2).
 *
 * WordPress warns about the title and the text itself, in either editor, but
 * not about a meta box: a date, a time or a FAQ changed in one of this
 * plugin's boxes could be lost with no warning. This warns about those, once
 * one has been changed by hand, until the post is saved. The browser writes
 * the warning's words itself.
 */
(function () {
    'use strict';
    var body = document.body;
    if (!body || !/\bpost-type-uc_event\b/.test(body.className) || !/\b(post-php|post-new-php)\b/.test(body.className)) {
        return;
    }
    var BOXES = '#uc_event_details, #uc_event_confirmation_email, #uc_event_faq, #uc_event_image, '
        + '#uc_event_rsvp_settings, #uc_event_display, #uc_event_integrations, #uc_event_organizer';
    var changed = false;
    var leaving = false;

    function inBox(t) { return !!(t && t.closest && t.closest(BOXES)); }
    document.addEventListener('input', function (e) { if (e.isTrusted && inBox(e.target)) { changed = true; } }, true);
    document.addEventListener('change', function (e) { if (e.isTrusted && inBox(e.target)) { changed = true; } }, true);
    /* A FAQ row added or removed is a change too. */
    document.addEventListener('click', function (e) {
        if (e.isTrusted && inBox(e.target) && e.target.closest('button, .button')) { changed = true; }
    }, true);

    /* The classic editor saves by posting the form. Preview posts it to
     * another tab, which is not leaving. */
    var post = document.getElementById('post');
    if (post) {
        post.addEventListener('submit', function () {
            var t = post.getAttribute('target');
            if (!t || '_self' === t) { leaving = true; }
        });
    }
    /* The block editor saves the meta boxes after the post. */
    if (window.wp && window.wp.data && window.wp.data.subscribe) {
        var saving = false;
        window.wp.data.subscribe(function () {
            var ed = window.wp.data.select('core/edit-post');
            if (!ed || !ed.isSavingMetaBoxes) { return; }
            var now = ed.isSavingMetaBoxes();
            if (saving && !now) { changed = false; }
            saving = now;
        });
    }

    window.addEventListener('beforeunload', function (e) {
        if (leaving || !changed) { return; }
        e.preventDefault();
        e.returnValue = 'Your changes will not be saved.';
        return e.returnValue;
    });
    window.sfafLeaveWarn = { unsaved: function () { return !leaving && changed; } };
})();
