<?php
/**
 * 3.152.0 IN A BROWSER: THE REPORTS PAGE, HOW MANY ATTENDED?, EXCLUDE FROM REPORTS.
 *
 *     php .claude/release-31520-live.php --run
 *     php .claude/release-31520-live.php --run --verbose   and print what was measured
 *
 * REAL: render_reports() and render_event_form() through wp-kit.php, with the
 * real portal.css and portal.js, in Chrome at 1280, 430 and 390px.
 *
 *   R  the Reports page: Report on, the three dates, From and To, the two
 *      formats and Download report all on screen inside the card, From and
 *      To side by side or stacked, never overlapping; typing a date ticks
 *      Custom
 *   B  How many attended?: its number and Save attendance on screen inside
 *      the RSVP card
 *   X  Exclude from reports: the tick and its words on screen inside the
 *      Classification card, the tick 16px or more
 *   S  a series with a past event: the reason on screen in the series bar,
 *      where Remove series was, not over Save changes
 *
 * Every page: no script error and no sideways scroll. PLANT in plant-31520.php.
 */

require __DIR__ . '/wp-kit.php';

$fails = array();
function rl( $ok, $why ) { global $fails; if ( ! $ok ) { $fails[] = $why; } }
function rl_cap( $fn ) {
    $d = ob_get_level(); ob_start();
    try { $fn(); } catch ( Throwable $t ) { while ( ob_get_level() > $d ) { ob_end_clean(); } return 'THREW ' . $t->getMessage() . ' at ' . basename( $t->getFile() ) . ':' . $t->getLine(); }
    $h = ''; while ( ob_get_level() > $d ) { $h = ob_get_clean() . $h; } return $h;
}
function rl_outer( $html, $xpath ) {
    $doc = new DOMDocument();
    libxml_use_internal_errors( true );
    $doc->loadHTML( '<?xml encoding="utf-8"?>' . $html );
    libxml_clear_errors();
    $n = ( new DOMXPath( $doc ) )->query( $xpath );
    return $n->length ? $doc->saveHTML( $n->item( 0 ) ) : '';
}

$GLOBALS['kit_query'] = function ( $a ) { $o = array(); foreach ( $GLOBALS['kit_posts'] as $id => $p ) { if ( ( isset( $a['post_type'] ) ? $a['post_type'] : 'uc_event' ) === $p->post_type ) { $o[] = ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? (int) $id : $p; } } return $o; };
$me = new WP_User();
$mk = function () { return ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor(); };
$_GET = array();
$rep  = rl_cap( function () use ( $mk, $me ) { kit_call( 'SFAF_Portal', 'render_reports', $mk(), array( $me ) ); } );
$side = preg_match( '#<aside class="uc-portal-sidebar".*?</aside>#s', $rep, $sm ) ? $sm[0] : '';
$head = rl_outer( $rep, '//div[@class="uc-page-head"]' );
$sec  = rl_outer( $rep, '//section[@id="uc-report-make"]' );
rl( '' !== $sec && '' !== $side, 'the Reports page did not render: ' . substr( $rep, 0, 300 ) );

$ev = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => 'Street fair', 'post_author' => 1 ) );
foreach ( array( '_uc_event_date' => date( 'Y-m-d', strtotime( '-2 days' ) ), '_uc_start_time' => '10:00', '_uc_end_time' => '14:00', '_uc_rsvp_enabled' => '0', '_uc_location' => '1035 Market St', SFAF_Attendance::BOX_META => 140 ) as $k => $v ) { update_post_meta( $ev, $k, $v ); }
$_GET = array( 'edit_scope' => 'this' );
$ed   = rl_cap( function () use ( $mk, $me, $ev ) { kit_call( 'SFAF_Portal', 'render_event_form', $mk(), array( $me, $ev ) ); } );
$reg  = rl_outer( $ed, '//section[@data-uc-card="registration"]' );
$cls  = rl_outer( $ed, '//section[@data-uc-card="classification"]' );
rl( '' !== $reg && '' !== $cls, 'Edit event did not render its RSVP and Classification cards: ' . substr( $ed, 0, 300 ) );

// The series screen, on a series with a past event.
$GLOBALS['kit_query'] = function ( $a ) {
    $o = array();
    foreach ( $GLOBALS['kit_posts'] as $id => $p ) {
        if ( ( isset( $a['post_type'] ) ? $a['post_type'] : 'uc_event' ) !== $p->post_type ) { continue; }
        foreach ( isset( $a['tax_query'] ) ? (array) $a['tax_query'] : array() as $tq ) {
            if ( ! is_array( $tq ) || ! isset( $tq['taxonomy'] ) ) { continue; }
            $on = isset( $GLOBALS['kit_terms'][ (int) $id ][ $tq['taxonomy'] ] ) ? $GLOBALS['kit_terms'][ (int) $id ][ $tq['taxonomy'] ] : array();
            if ( ! array_intersect( array_map( 'intval', (array) $tq['terms'] ), $on ) ) { continue 2; }
        }
        if ( isset( $a['meta_query']['past'] ) && ! ( get_post_meta( $id, '_uc_event_date', true ) < $a['meta_query']['past']['value'] ) ) { continue; }
        $o[] = ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? (int) $id : $p;
    }
    return $o;
};
wp_set_object_terms( $ev, array( 11 ), 'uc_series' );
$_GET = array();
$ser  = rl_cap( function () use ( $mk, $me ) { kit_call( 'SFAF_Portal', 'render_series_edit', $mk(), array( $me, 11 ) ); } );
$bar  = rl_outer( $ser, '//div[@data-uc-series-bar]' );
rl( false !== strpos( $bar, 'data-uc-series-kept' ), 'the series bar did not render its reason: ' . substr( $ser, 0, 300 ) );

function rl_page( $body ) {
    return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
        . '<link rel="stylesheet" href="../public/css/portal.css"></head><body class="uc-portal" style="margin:0">'
        . $body . '<script src="../public/js/portal.js"></script>';
}
$reports = '<div class="uc-portal-layout">' . $side . '<main class="uc-portal-main"><div class="uc-portal-content">' . $head . $sec . '</div></main></div>';
$seriesp = '<div class="uc-portal-layout"><main class="uc-portal-main"><div class="uc-portal-content">' . $bar . '</div></main></div>';
$editor  = '<div class="uc-portal-layout"><main class="uc-portal-main"><div class="uc-portal-content"><div class="uc-bento"><div class="uc-bento-main">'
    . $reg . $cls . '</div></div></div></main></div>';

$probe = <<<'JS'
(function () {
var out = { page: window.RL_PAGE, errors: [] };
window.addEventListener('error', function (e) { out.errors.push(String(e.message)); });
function q(s, r) { return (r || document).querySelector(s); }
function qa(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
function text(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; }
function seen(el) { if (!el || el.closest('[hidden]') || !el.getClientRects().length) { return false; } var cs = getComputedStyle(el); return cs.display !== 'none' && cs.visibility !== 'hidden'; }
function box(el) { var r = el.getBoundingClientRect(); return { l: r.left, r: r.right, t: r.top, b: r.bottom, w: r.width, h: r.height }; }
function within(a, b) { return a.l >= b.l - 0.5 && a.r <= b.r + 0.5 && a.t >= b.t - 0.5 && a.b <= b.b + 0.5; }
function onScreen(r) { return r.l >= -0.5 && r.r <= document.documentElement.clientWidth + 0.5; }
function placed(el, card) { if (!el) { return null; } var r = box(el); return { seen: seen(el), inCard: card ? within(r, box(card)) : false, onScreen: onScreen(r), w: Math.round(r.w), h: Math.round(r.h) }; }
function finish() { out.pageWidth = document.documentElement.scrollWidth; out.vw = document.documentElement.clientWidth; window.parent.postMessage(JSON.stringify(out), '*'); }
window.addEventListener('load', function () { setTimeout(function () {
  if (window.RL_PAGE.indexOf('series') === 0) {
    var sbar = q('[data-uc-series-bar]'), note = q('[data-uc-series-kept]'), save = q('[data-uc-series-bar] button[type="submit"]');
    out.note = placed(note, sbar);
    out.noteText = text(note);
    out.remove = !!q('[data-uc-series-bar] a.uc-editor-delete');
    if (note && save) { var a = box(note), b = box(save); out.overSave = !(a.r <= b.l + 0.5 || b.r <= a.l + 0.5 || a.b <= b.t + 0.5 || b.b <= a.t + 0.5); }
    out.noteColor = note ? getComputedStyle(note).color : '';
    return finish();
  }
  if (window.RL_PAGE.indexOf('reports') === 0) {
    var card = q('#uc-report-make .uc-card');
    out.controls = {};
    [['for', 'select[name="report_for"]'], ['this', 'input[value="this_fy"]'], ['last', 'input[value="last_fy"]'], ['custom', 'input[value="custom"]'],
     ['from', 'input[name="from"]'], ['to', 'input[name="to"]'], ['pdf', 'input[value="pdf"]'], ['csv', 'input[value="csv"]'],
     ['button', 'form[data-uc-report-form] button[type="submit"]']].forEach(function (p) { out.controls[p[0]] = placed(q(p[1]), card); });
    qa('.uc-report-range .uc-radio-row span, .uc-report-format .uc-radio-row span').forEach(function (s, i) { out.controls['words' + i] = placed(s, card); });
    var f = q('input[name="from"]'), t = q('input[name="to"]');
    if (f && t) { var a = box(f), b = box(t); out.overlap = !(a.r <= b.l + 0.5 || b.r <= a.l + 0.5 || a.b <= b.t + 0.5 || b.b <= a.t + 0.5); }
    out.button = text(q('form[data-uc-report-form] button[type="submit"]'));
    out.customBefore = q('input[value="custom"]').checked;
    f.value = '2026-01-05';
    f.dispatchEvent(new Event('input', { bubbles: true }));
    out.customAfter = q('input[value="custom"]').checked;
    return finish();
  }
  var reg = q('section[data-uc-card="registration"]'), cls = q('section[data-uc-card="classification"]');
  out.box = placed(q('#uc-attendance input[name="attended"]'), reg);
  out.save = placed(q('#uc-attendance button[type="submit"]'), reg);
  out.saveText = text(q('#uc-attendance button[type="submit"]'));
  out.value = q('#uc-attendance input[name="attended"]') ? q('#uc-attendance input[name="attended"]').value : null;
  out.label = text(q('#uc-attendance .uc-field-label'));
  out.tick = placed(q('input[name="uc_exclude_reports"]'), cls);
  out.tickWords = placed(q('label.uc-exclude-reports'), cls);
  out.hint = placed(q('label.uc-exclude-reports + .uc-hint'), cls);
  finish();
}, 500); });
})();
JS;

$pages = array();
foreach ( array( 1280, 430, 390 ) as $w ) {
    $pages[ "reports-$w" ] = array( $w, rl_page( $reports ), 1600 );
    $pages[ "editor-$w" ]  = array( $w, rl_page( $editor ), 1800 );
    $pages[ "series-$w" ]  = array( $w, rl_page( $seriesp ), 400 );
}
$files = array();
foreach ( $pages as $name => $p ) {
    $inner = __DIR__ . '/release-31520-live-' . $name . '.html';
    file_put_contents( $inner, $p[1] . '<script>window.RL_PAGE=' . json_encode( $name ) . ';' . $probe . '</script></body></html>' );
    $files[ $name ] = __DIR__ . '/release-31520-live-' . $name . '-frame.html';
    file_put_contents( $files[ $name ], '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0">'
        . '<iframe src="' . basename( $inner ) . '" style="display:block;width:' . (int) $p[0] . 'px;height:' . (int) $p[2] . 'px;border:0"></iframe>'
        . '<script>window.addEventListener("message",function(e){var p=document.createElement("pre");p.id="out";p.textContent=e.data;document.body.appendChild(p);});</script></body></html>' );
}
if ( ! in_array( '--run', array_slice( $argv, 1 ), true ) ) { echo 'wrote ' . count( $files ) . " pages; --run drives them.\n"; exit( $fails ? 1 : 0 ); }
$chrome = getenv( 'SFAF_CHROME' ) ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if ( ! file_exists( $chrome ) ) { echo "Chrome not found at $chrome\n"; exit( 1 ); }

function rl_ok( $c ) { return $c && $c['seen'] && $c['inCard'] && $c['onScreen']; }
foreach ( $files as $name => $file ) {
    $w   = $pages[ $name ][0];
    $dom = shell_exec( '"' . $chrome . '" --headless --disable-gpu --run-all-compositor-stages-before-draw --allow-file-access-from-files --window-size=1300,1900 --virtual-time-budget=15000 --dump-dom "file:///' . str_replace( '\\', '/', $file ) . '" 2>NUL' );
    if ( ! preg_match( '#<pre id="out">(.*?)</pre>#s', (string) $dom, $m ) ) { rl( false, "$name: Chrome returned no probe block" ); continue; }
    $r = json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true );
    if ( in_array( '--verbose', $argv, true ) ) { echo $name . ': ' . json_encode( $r, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n"; }
    rl( empty( $r['errors'] ), "$name threw: " . implode( '; ', (array) $r['errors'] ) );
    rl( (int) $r['pageWidth'] <= $w, "$name: the page scrolls sideways, " . $r['pageWidth'] . "px in $w" );

    if ( 0 === strpos( $name, 'reports' ) ) {
        foreach ( (array) $r['controls'] as $k => $c ) {
            rl( rl_ok( $c ), "PLANT R: $name: $k is not on screen inside the card: " . json_encode( $c ) );
        }
        rl( count( (array) $r['controls'] ) >= 14, "$name: the page's controls were not all found: " . json_encode( array_keys( (array) $r['controls'] ) ) );
        rl( false === $r['overlap'], "PLANT R: $name: From and To overlap" );
        rl( 'Download report' === $r['button'], "$name: the button reads " . json_encode( $r['button'] ) );
        rl( false === $r['customBefore'] && true === $r['customAfter'], "PLANT R: $name: typing a date did not tick Custom: " . json_encode( array( $r['customBefore'], $r['customAfter'] ) ) );
        continue;
    }
    if ( 0 === strpos( $name, 'series' ) ) {
        rl( rl_ok( $r['note'] ) && false === $r['overSave'] && ! $r['remove'], "PLANT S: $name: the series' reason is not on screen in its bar, clear of Save changes: " . json_encode( $r ) );
        rl( 'This series has past events, so it cannot be removed.' === $r['noteText'] && 'rgb(107, 103, 100)' === $r['noteColor'], "$name: the reason reads " . json_encode( array( $r['noteText'], $r['noteColor'] ) ) );
        continue;
    }
    rl( rl_ok( $r['box'] ) && rl_ok( $r['save'] ), "PLANT B: $name: How many attended? is not on screen in the RSVP card: " . json_encode( array( $r['box'], $r['save'] ) ) );
    rl( 'How many attended?' === $r['label'] && '140' === $r['value'] && 'Save attendance' === $r['saveText'], "$name: the box reads " . json_encode( array( $r['label'], $r['value'], $r['saveText'] ) ) );
    rl( rl_ok( $r['tick'] ) && rl_ok( $r['tickWords'] ) && rl_ok( $r['hint'] ), "PLANT X: $name: Exclude from reports is not on screen in Classification: " . json_encode( array( $r['tick'], $r['tickWords'], $r['hint'] ) ) );
    rl( $r['tick'] && $r['tick']['w'] >= 16 && $r['tick']['w'] <= 22, "$name: the tick is " . json_encode( $r['tick'] ) );
}

echo "\n3.152.0 in a browser: the Reports page, How many attended?, Exclude from reports\n" . str_repeat( '=', 72 ) . "\n";
if ( $fails ) { echo count( $fails ) . " FAILURE(S):\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo count( $files ) . " pages: the Reports page, Edit event's two cards and the series bar at 1280, 430 and 390px.\n";
exit( 0 );
