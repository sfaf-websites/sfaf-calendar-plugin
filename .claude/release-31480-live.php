<?php
/**
 * 3.148.0 IN A BROWSER: ADD ATTENDEE AND THE REPORT'S BOXES.
 *
 *     php .claude/release-31480-live.php --run
 *     php .claude/release-31480-live.php --run --verbose   and print what was measured
 *
 * REAL: one event's RSVP page (render_rsvps() with portal.css and portal.js),
 * through wp-kit.php, in Chrome at 1280, 430 and 390px, with texts on, a
 * question, two registrations and a walk-in; and the same page after a
 * refused Add attendee.
 *
 *   A  Add attendee: green, above the registrations; pressing it opens a
 *      dialog inside the screen with the first name focused; every text
 *      field at least 44px tall in 18px type; the names side by side at
 *      1280px and one above the other at 390px
 *   B  No updates hides the consent line and tick; Text shows the text line
 *      and makes the tick and the phone required; WhatsApp shows its own line
 *   C  the walk-in's row carries Walk-in
 *   D  Post-event report opens a dialog with both boxes off
 *   E  a refused save: the dialog open by itself, the reason shown, what was
 *      typed kept
 *
 * PLANT in plant-31480.php.
 */

require __DIR__ . '/wp-kit.php';
if ( ! function_exists( 'wpautop' ) ) { function wpautop( $s ) { return $s; } }

$fails = array();
function rl( $ok, $why ) { global $fails; if ( ! $ok ) { $fails[] = $why; } }
function rl_cap( $fn ) {
    $d = ob_get_level(); ob_start();
    try { $fn(); } catch ( Throwable $t ) { while ( ob_get_level() > $d ) { ob_end_clean(); } return 'THREW ' . $t->getMessage() . ' at ' . basename( $t->getFile() ) . ':' . $t->getLine(); }
    $h = ''; while ( ob_get_level() > $d ) { $h = ob_get_clean() . $h; } return $h;
}
$GLOBALS['kit_query'] = function ( $a ) { $o = array(); foreach ( $GLOBALS['kit_posts'] as $id => $p ) { if ( ( isset( $a['post_type'] ) ? $a['post_type'] : 'uc_event' ) === $p->post_type ) { $o[] = ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? (int) $id : $p; } } return $o; };
$E = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => 'Coffee social', 'post_author' => 1, 'post_content' => '<p>Words.</p>' ) );
foreach ( array( '_uc_event_date' => date( 'Y-m-d' ), '_uc_start_time' => '18:00', '_uc_end_time' => '19:30', '_uc_location' => '1035 Market St',
    '_uc_rsvp_enabled' => '1', '_uc_capacity' => '40' ) as $k => $v ) { update_post_meta( $E, $k, $v ); }
update_post_meta( $E, '_uc_questions', SFAF_Questions::normalize( array( array( 'text' => 'How did you hear about this event?', 'style' => 'one', 'required' => true,
    'options' => array( array( 'text' => 'A friend', 'more' => false ), array( 'text' => 'Other', 'more' => true ) ) ) ) ) );

function rl_row( $id, $first, $last, $email, $extra = array() ) {
    return array_merge( array( 'id' => $id, 'event_id' => $GLOBALS['E'], 'name' => trim( "$first $last" ), 'first_name' => $first, 'last_name' => $last, 'email' => $email,
        'phone' => '', 'status' => 'confirmed', 'token' => "t$id", 'format' => '', 'created_at' => date( 'Y-m-d' ) . ' 11:48:00', 'cancelled_at' => null,
        'removed_by' => 0, 'offer_token' => null, 'offered_at' => null, 'offer_expires' => null, 'agreed_at' => null,
        'text_opt_in' => 0, 'text_channel' => '', 'checked_in_at' => null, 'lang' => 'en', 'walk_in' => 0 ), $extra );
}
$GLOBALS['rl_rows'] = array(
    rl_row( 1, 'Ana', 'Lopez', 'ana@example.org', array( 'checked_in_at' => date( 'Y-m-d' ) . ' 17:55:00' ) ),
    rl_row( 2, 'Ben', 'Okafor', 'ben@example.org' ),
    rl_row( 3, 'Zoë', 'Walker', '', array( 'checked_in_at' => date( 'Y-m-d' ) . ' 18:05:00', 'walk_in' => 1 ) ),
);
$GLOBALS['kit_db'] = function ( $method, $sql ) {
    if ( false === strpos( $sql, 'uc_rsvps' ) ) { return 'get_results' === $method ? array() : null; }
    $rows = $GLOBALS['rl_rows'];
    if ( preg_match( "/status\s*=\s*'([a-z_]+)'/", $sql, $m ) ) {
        $rows = array_filter( $rows, function ( $r ) use ( $m ) { return $r['status'] === $m[1]; } );
    } elseif ( preg_match( "/status\s+IN\s*\(([^)]*)\)/i", $sql, $m ) ) {
        preg_match_all( "/'([a-z_]+)'/", $m[1], $in );
        $rows = array_filter( $rows, function ( $r ) use ( $in ) { return in_array( $r['status'], $in[1], true ); } );
    }
    if ( preg_match( '/checked_in_at\s+IS\s+NOT\s+NULL/i', $sql ) ) {
        $rows = array_filter( $rows, function ( $r ) { return null !== $r['checked_in_at']; } );
    }
    if ( preg_match( '/text_channel IN/', $sql ) ) { $rows = array(); }
    if ( 'get_var' === $method ) { return (string) count( $rows ); }
    if ( 'get_results' === $method ) {
        return array_map( function ( $r ) { $r['post_title'] = get_the_title( $r['event_id'] ); $r['event_title'] = ''; return (object) $r; }, array_values( $rows ) );
    }
    if ( 'get_row' === $method ) { $rows = array_values( $rows ); return $rows ? (object) $rows[0] : null; }
    return null;
};
SFAF_Texts::save( array( 'twilio_account_sid' => 'AC' . str_repeat( 'a', 32 ), 'twilio_messaging_sid' => 'MG' . str_repeat( 'b', 32 ) ), 'token0123456789' );
rl( array( 'sms', 'whatsapp' ) === SFAF_Texts::form_channels(), 'texts are not on for the page: ' . json_encode( SFAF_Texts::form_channels() ) );

$GLOBALS['portal'] = ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor();
function rl_page() {
    return rl_cap( function () { $_GET = array( 'event_id' => $GLOBALS['E'] ); kit_call( 'SFAF_Portal', 'render_rsvps', $GLOBALS['portal'], array( new WP_User() ) ); } );
}
$plain = rl_page();
set_transient( 'sfaf_walkin_said_1', array( 'event_id' => $E, 'error' => 'Tick the box under Text or WhatsApp, or choose No updates.',
    'typed' => array( 'first_name' => 'Kai', 'last_name' => 'Lee', 'email' => '', 'phone' => '415 555 0101', 'text_channel' => 'sms', 'consent' => false, 'answers' => array(), 'answers_more' => array() ) ) );
$refused = rl_page();
rl( 0 !== strpos( $plain, 'THREW' ) && 0 !== strpos( $refused, 'THREW' ), 'the page could not be rendered: ' . substr( $plain . $refused, 0, 300 ) );
rl( false === get_transient( 'sfaf_walkin_said_1' ), 'E: the refusal is shown once and forgotten' );

$probe = <<<'JS'
(function () {
var P = window.RL_PAGE, out = { page: P, errors: [] };
window.addEventListener('error', function (e) { out.errors.push(String(e.message)); });
function q(s, r) { return (r || document).querySelector(s); }
function qa(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
function rect(el) { if (!el) { return null; } var r = el.getBoundingClientRect(); return { top: Math.round(r.top), left: Math.round(r.left), right: Math.round(r.right), bottom: Math.round(r.bottom), w: Math.round(r.width), h: Math.round(r.height) }; }
function seen(el) { return !!el && !el.closest('[hidden]') && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden'; }
function bg(el) { return el ? getComputedStyle(el).backgroundColor : ''; }
function finish() { out.pageWidth = document.documentElement.scrollWidth; out.vw = document.documentElement.clientWidth; window.parent.postMessage(JSON.stringify(out), '*'); }
function dialogFacts() {
  var d = q('dialog[open]'), p = d ? q('[data-uc-walkin]', d) : null;
  if (!p) { return null; }
  var f = {};
  f.box = rect(d);
  f.focused = document.activeElement ? document.activeElement.name || document.activeElement.tagName : '';
  f.fields = qa('.uc-field input', p).map(function (i) { var r = i.getBoundingClientRect(); return { name: i.name, h: Math.round(r.height), font: getComputedStyle(i).fontSize }; });
  f.first = rect(q('input[name="wi_first"]', p));
  f.last = rect(q('input[name="wi_last"]', p));
  f.values = { first: q('input[name="wi_first"]', p).value, last: q('input[name="wi_last"]', p).value, phone: q('input[name="wi_phone"]', p).value };
  f.error = seen(q('[data-uc-walkin-error]', p)) ? q('[data-uc-walkin-error]', p).textContent.trim() : '';
  f.questions = qa('[data-uc-walkin-q] legend', p).map(function (l) { return l.textContent.replace(/\s+/g, ' ').trim(); });
  f.boxes = qa('.uc-check input', p).filter(seen).map(function (i) { return Math.round(i.getBoundingClientRect().width); });
  f.past = qa('input, button, label, legend', p).filter(function (el) { if (!seen(el)) { return false; } var r = el.getBoundingClientRect(), b = p.getBoundingClientRect(); return r.right > b.right + 1 || r.left < b.left - 1; }).map(function (el) { return el.tagName + ' ' + (el.name || el.textContent.trim().slice(0, 20)); });
  return f;
}
function consentFacts(p) {
  var c = q('[data-uc-walkin-consent]', p);
  return { shown: seen(c), tickRequired: q('input[name="wi_consent"]', p).required, phoneRequired: q('input[name="wi_phone"]', p).required,
    sms: seen(q('[data-uc-walkin-consent-for="sms"]', p)), wa: seen(q('[data-uc-walkin-consent-for="whatsapp"]', p)) };
}
function pick(p, v) { var r = q('input[name="wi_channel"][value="' + v + '"]', p); r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); }

window.addEventListener('load', function () { setTimeout(function () {
  var btn = q('[data-uc-walkin-open]');
  var head = btn ? btn.closest('.uc-card-head') : null;
  out.button = btn ? { text: btn.textContent.trim(), bg: bg(btn), inHead: !!head, aboveRows: !!q('[data-uc-rsvp-row]') && btn.getBoundingClientRect().bottom <= q('[data-uc-rsvp-row]').getBoundingClientRect().top, r: rect(btn) } : null;
  out.walkMark = qa('[data-uc-rsvp-row]').map(function (tr) { return { name: tr.getAttribute('data-uc-rsvp-name'), walk: seen(q('[data-uc-walkin-mark]', tr)) }; });
  out.panelHidden = q('[data-uc-walkin]') ? q('[data-uc-walkin]').hidden : null;
  if (P.indexOf('refused') === 0) {
    out.d = dialogFacts();
    finish(); return;
  }
  if (btn) { btn.click(); }
  setTimeout(function () {
    out.d = dialogFacts();
    var p = q('dialog[open] [data-uc-walkin]');
    if (p) {
      out.none = consentFacts(p);
      pick(p, 'sms'); out.sms = consentFacts(p);
      pick(p, 'whatsapp'); out.wa = consentFacts(p);
      pick(p, ''); out.back = consentFacts(p);
      var keep = q('[data-uc-dialog-close]', p); if (keep) { keep.click(); }
    }
    out.closed = !q('dialog[open]');
    var rb = q('[data-uc-report-open]');
    if (rb) { rb.click(); }
    setTimeout(function () {
      var rd = q('dialog[open] [data-uc-report]');
      out.report = rd ? { box: rect(q('dialog[open]')), boxes: qa('input[type="checkbox"]', rd).map(function (i) { return [i.name, i.checked]; }), submit: q('button[type="submit"]', rd).textContent.trim(), target: q('form', rd).getAttribute('target') } : null;
      finish();
    }, 150);
  }, 150);
}, 400); });
})();
JS;

function rl_page_html( $html, $probe, $name ) {
    $html = str_replace( 'id="uc-session-config"', 'id="uc-session-config-off"', $html );
    return str_replace( '</body>', '<script>window.RL_PAGE=' . json_encode( $name ) . ';' . $probe . '</script></body>', $html );
}
$args  = array_slice( $argv, 1 );
$files = array();
foreach ( array( 'desktop' => 1280, 'phone430' => 430, 'phone' => 390 ) as $w => $px ) {
    foreach ( array( 'plain' => $plain, 'refused' => $refused ) as $k => $h ) {
        $name  = "$k-$w";
        $inner = __DIR__ . '/release-31480-live-' . $name . '.html';
        file_put_contents( $inner, rl_page_html( $h, $probe, $name ) );
        $files[ $name ] = array( $px, __DIR__ . '/release-31480-live-' . $name . '-frame.html' );
        file_put_contents( $files[ $name ][1], '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0">'
            . '<iframe src="' . basename( $inner ) . '" style="display:block;width:' . $px . 'px;height:900px;border:0"></iframe>'
            . '<script>window.addEventListener("message",function(e){var p=document.createElement("pre");p.id="out";p.textContent=e.data;document.body.appendChild(p);});</script></body></html>' );
    }
}
if ( ! in_array( '--run', $args, true ) ) { echo 'wrote ' . count( $files ) . " pages; --run drives them.\n"; exit( $fails ? 1 : 0 ); }
$chrome = getenv( 'SFAF_CHROME' ) ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if ( ! file_exists( $chrome ) ) { echo "Chrome not found at $chrome\n"; exit( 1 ); }

$g = array();
foreach ( $files as $name => $f ) {
    $dom = shell_exec( '"' . $chrome . '" --headless --disable-gpu --run-all-compositor-stages-before-draw --allow-file-access-from-files --window-size=1300,1000 --virtual-time-budget=15000 --dump-dom "file:///' . str_replace( '\\', '/', $f[1] ) . '" 2>NUL' );
    if ( ! preg_match( '#<pre id="out">(.*?)</pre>#s', (string) $dom, $m ) ) { rl( false, "$name: Chrome returned no probe block" ); continue; }
    $g[ $name ] = json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true );
    if ( in_array( '--verbose', $args, true ) ) { echo $name . ': ' . json_encode( $g[ $name ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n"; }
}

$green = 'rgb(21, 128, 61)';
foreach ( $g as $name => $r ) {
    list( $k, $w ) = explode( '-', $name );
    $px = $files[ $name ][0];
    rl( empty( $r['errors'] ), "$name threw: " . implode( '; ', (array) $r['errors'] ) );
    rl( (int) $r['pageWidth'] <= (int) $r['vw'], "$name: the page scrolls sideways, {$r['pageWidth']}px in {$r['vw']}px" );
    $b = $r['button'];
    rl( is_array( $b ) && 'Add attendee' === $b['text'] && $green === $b['bg'] && $b['inHead'] && $b['aboveRows'] && $b['r']['right'] <= $px,
        "PLANT A: $name: Add attendee is not the green button above the registrations: " . json_encode( $b ) );
    $marks = array(); foreach ( (array) $r['walkMark'] as $m ) { $marks[ $m['name'] ] = $m['walk']; }
    rl( array( 'ana lopez' => false, 'ben okafor' => false, 'zoë walker' => true ) === $marks, "PLANT C: $name: the Walk-in mark: " . json_encode( $marks, JSON_UNESCAPED_UNICODE ) );
    $d = $r['d'];
    if ( ! is_array( $d ) ) { rl( false, ( 'refused' === $k ? 'PLANT E' : 'PLANT A' ) . ": $name: no Add attendee dialog open" ); continue; }
    rl( $d['box']['left'] >= 0 && $d['box']['right'] <= $px && $d['box']['top'] >= 0, "A: $name: the dialog is not inside the screen: " . json_encode( $d['box'] ) );
    rl( array() === $d['past'], "A: $name: controls past the dialog's edge: " . json_encode( $d['past'] ) );
    foreach ( $d['fields'] as $fld ) {
        rl( $fld['h'] >= 44 && '18px' === $fld['font'], "PLANT A: $name: {$fld['name']} is not large: {$fld['h']}px tall in {$fld['font']}" );
    }
    rl( 4 === count( $d['fields'] ), "A: $name: the dialog's text fields: " . json_encode( $d['fields'] ) );
    rl( array( 'How did you hear about this event? (optional)' ) === $d['questions'], "A: $name: the event's question, optional: " . json_encode( $d['questions'] ) );
    rl( min( $d['boxes'] ) >= 20, "A: $name: the choices' boxes are small: " . json_encode( $d['boxes'] ) );
    if ( 1280 === $px ) {
        rl( abs( $d['first']['top'] - $d['last']['top'] ) <= 1 && $d['first']['right'] < $d['last']['left'], "A: $name: the names are not side by side: " . json_encode( array( $d['first'], $d['last'] ) ) );
    }
    if ( 390 === $px ) {
        rl( $d['last']['top'] >= $d['first']['bottom'], "A: $name: the names are not one above the other: " . json_encode( array( $d['first'], $d['last'] ) ) );
    }
    if ( 'refused' === $k ) {
        rl( 'Tick the box under Text or WhatsApp, or choose No updates.' === $d['error'], "PLANT E: $name: the reason is not shown: " . json_encode( $d['error'] ) );
        rl( array( 'first' => 'Kai', 'last' => 'Lee', 'phone' => '415 555 0101' ) === $d['values'], "PLANT E: $name: what was typed is not kept: " . json_encode( $d['values'] ) );
        continue;
    }
    rl( 'wi_first' === $d['focused'], "PLANT A: $name: the first name is not focused: " . $d['focused'] );
    rl( '' === $d['error'] && array( 'first' => '', 'last' => '', 'phone' => '' ) === $d['values'], "A: $name: the dialog does not open empty: " . json_encode( $d ) );
    rl( false === $r['none']['shown'] && false === $r['none']['tickRequired'] && false === $r['none']['phoneRequired'], "PLANT B: $name: No updates shows the consent or requires: " . json_encode( $r['none'] ) );
    rl( true === $r['sms']['shown'] && true === $r['sms']['tickRequired'] && true === $r['sms']['phoneRequired'] && $r['sms']['sms'] && ! $r['sms']['wa'], "PLANT B: $name: Text: " . json_encode( $r['sms'] ) );
    rl( true === $r['wa']['shown'] && $r['wa']['wa'] && ! $r['wa']['sms'], "PLANT B: $name: WhatsApp: " . json_encode( $r['wa'] ) );
    rl( false === $r['back']['shown'] && false === $r['back']['tickRequired'], "B: $name: back to No updates: " . json_encode( $r['back'] ) );
    rl( true === $r['closed'], "A: $name: Cancel does not close the dialog" );
    $rep = $r['report'];
    rl( is_array( $rep ) && array( array( 'phones', false ), array( 'emails', false ) ) === $rep['boxes'] && 'Create PDF' === $rep['submit'] && $rep['box']['right'] <= $px,
        "PLANT D: $name: the report dialog: " . json_encode( $rep ) );
}

echo "\n3.148.0: Add attendee and the report, in Chrome at 1280, 430 and 390px\n" . str_repeat( '=', 72 ) . "\n";
if ( $fails ) { echo count( $fails ) . " problem(s):\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo "Add attendee is the green button above the registrations; its dialog opens on the first name, inside the screen, every\nfield 44px and more in 18px type; Text and WhatsApp each show their own consent line and require the tick and the phone;\nWalk-in marks the walk-in; the report's boxes start off; a refused save reopens with its reason and what was typed.\n";
exit( 0 );
