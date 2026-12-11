<?php
/**
 * 3.151.1 IN A BROWSER: A CLOSED DAY IS PALE PINK, FAINTLY STRIPED, AND EVERY
 * WORD ON IT CLEARS 4.5:1 WHERE THE STRIPE IS DARKEST.
 *
 *     php .claude/release-31511-live.php --run
 *     php .claude/release-31511-live.php --run --verbose   and print every measurement
 *
 * REAL: the month grid (render_calendar_block()) and the list's closure card
 * (render_closure_card()), through wp-kit.php, with the real calendar.css and
 * calendar.js, in Chrome at 1280, 430 and 390px. The closed day carries an
 * event with a time, a cancelled one and one with a long title; a second
 * closure reaches into the days of the next month the grid shows.
 *
 *   G  the ground: the cell and the card are the Pink tint #FDEDF1 under the
 *      brand Pink #F1668C striped at 5%, and nothing stronger
 *   T  every piece of text drawn on a closed day, in the cell, the card and
 *      the day panel a phone opens, measured against EVERY colour that can be
 *      behind it: each layer between it and the first solid background, and
 *      each stop of a stripe on the way. 4.5:1 or more at the worst of them
 *   L  the CLOSED label box is 3.151.0's: white, the same edge, red CLOSED,
 *      the name under it in the same grey
 *
 * Every page: no script error and no sideways scroll. PLANT in plant-31511.php.
 */

require __DIR__ . '/wp-kit.php';
if ( ! function_exists( 'wpautop' ) ) { function wpautop( $s ) { return $s; } }
if ( ! function_exists( 'get_post_stati' ) ) { function get_post_stati( $a = array() ) { return array( 'publish' => 1, 'pending' => 1, 'draft' => 1, 'future' => 1, 'private' => 1, 'trash' => 1 ); } }
if ( ! function_exists( 'wp_trim_words' ) ) { function wp_trim_words( $t, $n = 55, $more = '' ) { return implode( ' ', array_slice( preg_split( '/\s+/', trim( (string) $t ) ), 0, $n ) ); } }
if ( ! function_exists( 'force_balance_tags' ) ) { function force_balance_tags( $t ) { return $t; } }

$fails = array();
function rc( $ok, $why ) { global $fails; if ( ! $ok ) { $fails[] = $why; } }
function rc_cap( $fn ) {
    $d = ob_get_level(); ob_start();
    try { $fn(); } catch ( Throwable $t ) { while ( ob_get_level() > $d ) { ob_end_clean(); } return 'THREW ' . $t->getMessage() . ' at ' . basename( $t->getFile() ) . ':' . $t->getLine(); }
    $h = ''; while ( ob_get_level() > $d ) { $h = ob_get_clean() . $h; } return $h;
}

/* THE MONTH SHOWN IS NEXT MONTH, from the clock, so the check never goes
   blind. A closure on its 15th carries the events; another runs from its last
   day into the next month, so the grid's trailing days are closed too, or,
   when the month ends on the grid's last column, from the month before into
   its 1st, for the leading days. */
$first = new DateTimeImmutable( 'first day of next month', new DateTimeZone( 'UTC' ) );
$month = $first->format( 'Y-m' );
$day   = $month . '-15';
$last  = $first->modify( 'last day of this month' )->format( 'Y-m-d' );
$thanks = SFAF_Closures::save( '', 'Thanksgiving', $day, $day, 'Offices reopen the next morning.', array(
    array( 'venue' => 11, 'from' => '10:00', 'to' => '14:00' ),
) );
SFAF_Closures::save( '', 'Winter break', $last, $first->modify( '+1 month +6 days' )->format( 'Y-m-d' ) );
SFAF_Closures::save( '', 'Moving day', $first->modify( '-6 days' )->format( 'Y-m-d' ), $first->format( 'Y-m-d' ) );

/* Every published event, in date order: the grid buckets them by day. */
function rc_query( $a ) {
    $type = isset( $a['post_type'] ) ? $a['post_type'] : 'uc_event';
    $stat = isset( $a['post_status'] ) ? (array) $a['post_status'] : array( 'publish' );
    $out  = array();
    foreach ( $GLOBALS['kit_posts'] as $id => $p ) {
        if ( ! in_array( $p->post_type, (array) $type, true ) ) { continue; }
        if ( ! in_array( 'any', $stat, true ) && ! in_array( $p->post_status, $stat, true ) ) { continue; }
        $out[] = $p;
    }
    usort( $out, function ( $x, $y ) { return strcmp( get_post_meta( $x->ID, '_uc_event_date', true ) . get_post_meta( $x->ID, '_uc_start_time', true ), get_post_meta( $y->ID, '_uc_event_date', true ) . get_post_meta( $y->ID, '_uc_start_time', true ) ); } );
    return ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? wp_list_pluck( $out, 'ID' ) : $out;
}
$GLOBALS['kit_query'] = 'rc_query'; $GLOBALS['kit_get_posts'] = 'rc_query'; $GLOBALS['kit_loop'] = true;

$ev = function ( $title, $date, $time, $extra = array() ) {
    $id = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => '<p>Words.</p>' ) );
    foreach ( array( '_uc_event_date' => $date, '_uc_start_time' => $time, '_uc_end_time' => '', '_uc_location' => '1 Main St' ) + $extra as $k => $v ) { update_post_meta( $id, $k, $v ); }
    wp_set_object_terms( $id, array( 12 ), 'uc_event_category' );
    return $id;
};
$ev( 'Holiday walk', $day, '10:00' );
$ev( 'Opioid Overdose Prevention and Reversal Training', $day, '13:30' );
$ev( 'Coffee social', $day, '16:00', array( '_uc_cancelled' => '1', '_uc_cancelled_visibility' => 'show' ) );
$ev( 'Strut open house', $first->format( 'Y-m-d' ), '09:00' );
$ev( 'Last-day lunch', $last, '12:00' );

$sc   = new SFAF_Shortcodes();
$grid = rc_cap( function () use ( $sc, $month ) { $r = $sc->render_calendar_block( array( 'view' => 'calendar', 'month' => $month, 'show_filters' => 'no' ) ); echo $r['html']; } );
$card = rc_cap( function () use ( $sc, $thanks ) { echo $sc->render_closure_card( SFAF_Closures::get( $thanks ) ); } );
foreach ( array( 'the grid' => $grid, 'the card' => $card ) as $k => $h ) { rc( '' !== trim( $h ) && false === strpos( $h, 'THREW' ), "$k did not render: " . substr( $h, 0, 300 ) ); }

function rc_page( $body ) {
    return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
        . '<link rel="stylesheet" href="../public/css/calendar.css"></head><body style="margin:0;background:#fff">' . $body
        . '<script src="vendor/jquery-3.7.1.min.js"></script><script>window.ucData={ajaxUrl:""};</script>'
        . '<script src="../public/js/calendar.js"></script>';
}

$probe = <<<'JS'
(function () {
var out = { page: window.RC_PAGE, errors: [], texts: [] };
window.addEventListener('error', function (e) { out.errors.push(String(e.message)); });
function q(s, r) { return (r || document).querySelector(s); }
function qa(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
function seen(el) { if (!el || !el.getClientRects().length) { return false; } var cs = getComputedStyle(el); return cs.display !== 'none' && cs.visibility !== 'hidden'; }
function rgba(s) { var m = String(s).match(/-?\d+(\.\d+)?/g); if (!m) { return null; } var c = m.slice(0, 4).map(Number); if (c.length < 4) { c.push(1); } return c; }
function over(top, under) { var a = top[3]; return [0, 1, 2].map(function (i) { return top[i] * a + under[i] * (1 - a); }).concat([1]); }
function lum(c) { return c.slice(0, 3).map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }).reduce(function (a, v, i) { return a + v * [0.2126, 0.7152, 0.0722][i]; }, 0); }
function ratio(a, b) { var x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }
function hex(c) { return '#' + c.slice(0, 3).map(function (v) { return ('0' + Math.round(v).toString(16)).slice(-2); }).join('').toUpperCase(); }
/* Every colour that can be behind el: from the first solid background up,
   each layer's colour over every candidate so far, and each stop of a
   gradient over every candidate too. A url() image cannot be measured. */
function grounds(el) {
  var chain = [];
  for (var n = el; n && n.nodeType === 1; n = n.parentNode) {
    var cs = getComputedStyle(n), c = rgba(cs.backgroundColor);
    chain.push({ color: c, image: cs.backgroundImage });
    if (c && c[3] >= 1) { break; }
  }
  var set = [[255, 255, 255, 1]];
  for (var i = chain.length - 1; i >= 0; i--) {
    var L = chain[i];
    if (L.color && L.color[3] > 0) { set = set.map(function (s) { return over(L.color, s); }); }
    if (L.image && L.image !== 'none') {
      if (/url\(/.test(L.image)) { return 'IMAGE'; }
      var stops = (L.image.match(/rgba?\([^)]*\)/g) || []).map(rgba);
      var more = [];
      stops.forEach(function (st) { set.forEach(function (s) { more.push(over(st, s)); }); });
      set = set.concat(more);
    }
  }
  return set;
}
function measure(root, where) {
  var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
  var node, done = [];
  while ((node = walker.nextNode())) {
    if (!node.nodeValue.replace(/[\s\u00AD]+/g, '')) { continue; }
    var el = node.parentNode;
    if (done.indexOf(el) >= 0 || !seen(el)) { continue; }
    var rg = document.createRange(); rg.selectNodeContents(node);
    var big = Array.prototype.some.call(rg.getClientRects(), function (r) { return r.width > 1 && r.height > 1; });
    if (!big) { continue; }
    var clip = getComputedStyle(el).clip; if (clip && clip !== 'auto' && /rect\(0/.test(clip)) { continue; }
    done.push(el);
    var fg = rgba(getComputedStyle(el).color), g = grounds(el);
    var worst = null, at = null;
    if (g !== 'IMAGE') { g.forEach(function (b) { var r = ratio(fg[3] < 1 ? over(fg, b) : fg, b); if (worst === null || r < worst) { worst = r; at = b; } }); }
    out.texts.push({ where: where, cls: el.className || el.tagName, text: node.nodeValue.replace(/\s+/g, ' ').trim().slice(0, 40),
      color: hex(fg), worst: worst === null ? 'on an image' : Math.round(worst * 100) / 100, against: at ? hex(at) : null, grounds: g === 'IMAGE' ? 0 : g.length });
  }
}
function style(el) { if (!el) { return null; } var cs = getComputedStyle(el); return { bg: cs.backgroundColor, image: cs.backgroundImage, border: cs.borderTopStyle + ' ' + cs.borderTopWidth + ' ' + cs.borderTopColor, radius: cs.borderTopLeftRadius, color: cs.color, size: cs.fontSize, weight: cs.fontWeight, transform: cs.textTransform, padding: cs.padding }; }
function finish() { out.pageWidth = document.documentElement.scrollWidth; out.vw = document.documentElement.clientWidth; window.parent.postMessage(JSON.stringify(out), '*'); }
window.addEventListener('load', function () { setTimeout(function () {
  if (out.page.indexOf('card') === 0) {
    var cd = q('.uc-closure-card');
    out.ground = style(cd);
    if (cd) { measure(cd, 'card'); }
    return finish();
  }
  var cells = qa('td.uc-day-closed');
  out.closedCells = cells.length;
  out.outClosed = qa('td.uc-day-closed.uc-day-out').length;
  out.ground = style(cells[0]);
  out.outGround = style(q('td.uc-day-closed.uc-day-out'));
  cells.forEach(function (td) { measure(td, 'cell ' + td.getAttribute('data-day')); });
  var mark = q('td.uc-day-closed .uc-day-closed-mark');
  out.label = { box: style(mark), word: style(q('.uc-closed-word', mark)), name: style(q('.uc-closed-name', mark)) };
  var busy = qa('td.uc-day-closed').filter(function (td) { return td.getAttribute('data-count') === '3'; })[0];
  out.busyEvents = busy ? qa('.uc-day-event', busy).filter(seen).length : 0;
  out.busyTimes = busy ? qa('.uc-day-event-time', busy).filter(seen).length : 0;
  /* A phone reads the day in the panel under the grid: open it. */
  if (busy && document.documentElement.clientWidth <= 640) {
    busy.click();
    return setTimeout(function () {
      var panel = q('.uc-month-day-panel');
      out.panelSeen = !!panel && seen(panel);
      out.panelEvents = panel ? qa('.uc-day-event', panel).filter(seen).length : 0;
      if (panel) { measure(panel, 'day panel'); }
      finish();
    }, 300);
  }
  finish();
}, 500); });
})();
JS;

$pages = array();
foreach ( array( 1280, 430, 390 ) as $w ) {
    $pages[ "grid-$w" ] = array( $w, rc_page( $grid ), 2600 );
    $pages[ "card-$w" ] = array( $w, rc_page( '<div class="uc-calendar"><div class="uc-events-list">' . $card . '</div></div>' ), 600 );
}
$files = array();
foreach ( $pages as $name => $p ) {
    $inner = __DIR__ . '/release-31511-live-' . $name . '.html';
    file_put_contents( $inner, $p[1] . '<script>window.RC_PAGE=' . json_encode( $name ) . ';' . $probe . '</script></body></html>' );
    $files[ $name ] = __DIR__ . '/release-31511-live-' . $name . '-frame.html';
    file_put_contents( $files[ $name ], '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0">'
        . '<iframe src="' . basename( $inner ) . '" style="display:block;width:' . (int) $p[0] . 'px;height:' . (int) $p[2] . 'px;border:0"></iframe>'
        . '<script>window.addEventListener("message",function(e){var p=document.createElement("pre");p.id="out";p.textContent=e.data;document.body.appendChild(p);});</script></body></html>' );
}
if ( ! in_array( '--run', array_slice( $argv, 1 ), true ) ) { echo 'wrote ' . count( $files ) . " pages; --run drives them.\n"; exit( $fails ? 1 : 0 ); }
$chrome = getenv( 'SFAF_CHROME' ) ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if ( ! file_exists( $chrome ) ) { echo "Chrome not found at $chrome\n"; exit( 1 ); }

$TINT   = 'rgb(253, 237, 241)';           // the Pink family's tint #FDEDF1
$STRIPE = 'rgba(241, 102, 140, 0.05)';    // brand Pink #F1668C at 5%
$HATCH  = 'repeating-linear-gradient(135deg, rgba(0, 0, 0, 0) 0px, rgba(0, 0, 0, 0) 9px, ' . $STRIPE . ' 9px, ' . $STRIPE . ' 18px)';
/* The label box, as 3.151.0 drew it. */
$BOX  = array( 'bg' => 'rgb(255, 255, 255)', 'image' => 'none', 'border' => 'solid 1px rgba(240, 73, 55, 0.35)', 'radius' => '5px' );
$WORD = array( 'color' => 'rgb(173, 28, 13)', 'weight' => '800', 'transform' => 'uppercase' );
$NAME = array( 'color' => 'rgb(107, 114, 128)', 'weight' => '500' );

$worst = array();
foreach ( $files as $name => $file ) {
    $w   = $pages[ $name ][0];
    $dom = shell_exec( '"' . $chrome . '" --headless --disable-gpu --run-all-compositor-stages-before-draw --allow-file-access-from-files --window-size=1300,2700 --virtual-time-budget=15000 --dump-dom "file:///' . str_replace( '\\', '/', $file ) . '" 2>NUL' );
    if ( ! preg_match( '#<pre id="out">(.*?)</pre>#s', (string) $dom, $m ) ) { rc( false, "$name: Chrome returned no probe block" ); continue; }
    $r = json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true );
    if ( in_array( '--verbose', $argv, true ) ) { echo $name . ': ' . json_encode( $r, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n"; }
    rc( empty( $r['errors'] ), "$name threw: " . implode( '; ', (array) $r['errors'] ) );
    rc( (int) $r['pageWidth'] <= $w, "$name: the page scrolls sideways, " . $r['pageWidth'] . "px in $w" );

    /* G. The ground. */
    $g = $r['ground'];
    rc( $g && $TINT === $g['bg'] && $HATCH === $g['image'], "PLANT G: $name: a closed day's ground is not the pale pink, faintly striped: " . json_encode( $g ) );
    if ( 0 === strpos( $name, 'grid' ) ) {
        rc( $r['closedCells'] >= 3 && $r['outClosed'] >= 1, "$name: the grid drew " . $r['closedCells'] . ' closed days, ' . $r['outClosed'] . ' outside the month' );
        rc( $r['outGround'] && $TINT === $r['outGround']['bg'] && $HATCH === $r['outGround']['image'], "PLANT G: $name: a closed day outside the month is not the closed ground: " . json_encode( $r['outGround'] ) );
        /* L. The label box. */
        $l = $r['label'];
        foreach ( array( 'box' => $BOX, 'word' => $WORD, 'name' => $NAME ) as $part => $want ) {
            foreach ( $want as $k => $v ) { rc( isset( $l[ $part ][ $k ] ) && $v === $l[ $part ][ $k ], "PLANT L: $name: the label's $part $k is " . json_encode( isset( $l[ $part ][ $k ] ) ? $l[ $part ][ $k ] : null ) . ", 3.151.0's was $v" ); }
        }
        if ( $w > 640 ) {
            rc( 3 === (int) $r['busyEvents'] && 3 === (int) $r['busyTimes'], "$name: the closed day does not show its three events with their times: " . json_encode( array( $r['busyEvents'], $r['busyTimes'] ) ) );
        } else {
            rc( ! empty( $r['panelSeen'] ) && 3 === (int) $r['panelEvents'], "$name: the closed day's panel does not show its three events: " . json_encode( array( isset( $r['panelSeen'] ) ? $r['panelSeen'] : null, isset( $r['panelEvents'] ) ? $r['panelEvents'] : null ) ) );
        }
    }

    /* T. Every word, at the worst point. */
    rc( count( (array) $r['texts'] ) >= ( 0 === strpos( $name, 'card' ) ? 3 : 6 ), "$name: only " . count( (array) $r['texts'] ) . ' pieces of text were measured' );
    foreach ( (array) $r['texts'] as $t ) {
        rc( is_numeric( $t['worst'] ) && $t['worst'] >= 4.5, "PLANT T: $name: \"" . $t['text'] . '" (' . $t['cls'] . ', ' . $t['color'] . ') measures ' . $t['worst'] . ' against ' . $t['against'] . ' in ' . $t['where'] );
        $kind = preg_replace( '/\s.*$/', '', (string) $t['cls'] );
        $key  = $kind . ' ' . $t['color'];
        if ( ! isset( $worst[ $key ] ) || ( is_numeric( $t['worst'] ) && $t['worst'] < $worst[ $key ]['worst'] ) ) { $worst[ $key ] = $t + array( 'page' => $name ); }
    }
}

echo "\n3.151.1 in a browser: a closed day, pale pink, and every word on it at 4.5:1\n" . str_repeat( '=', 72 ) . "\n";
ksort( $worst );
echo "worst case per kind of text, over every page and width:\n";
foreach ( $worst as $key => $t ) { printf( "  %-6s %-34s %s against %s (%s, \"%s\")\n", $t['worst'], $key, $t['color'], $t['against'], $t['page'], $t['text'] ); }
if ( $fails ) { echo count( $fails ) . " FAILURE(S):\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo count( $files ) . " pages: the month grid and the closure card at 1280, 430 and 390px.\n";
exit( 0 );
