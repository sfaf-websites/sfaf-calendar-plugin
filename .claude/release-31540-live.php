<?php
/**
 * 3.154.0 IN A BROWSER: ANALYTICS IN THE REPORT STYLE.
 *
 *     php .claude/release-31540-live.php --run
 *     php .claude/release-31540-live.php --run --verbose   and print what was measured
 *     php .claude/release-31540-live.php --run --shot      and save a screenshot of each page
 *
 * REAL: render_analytics() through wp-kit.php, with the real portal.css,
 * analytics-report.css, portal.js and analytics-report.js, in Chrome.
 *
 *   A  the look, at 1280, 430 and 390px (SFAF-Report-Style-Guide.md): the
 *      report's own face loaded from admin/fonts; the kicker on a yellow band
 *      at -9.5 degrees, and every section heading's chip at that angle, red on
 *      Gaps; square corners and flat color on everything in the report; the
 *      lead number yellow on ink; links in the report's ink, not caladmin's
 *      teal; Save view as PDF green, shown by the script, beside Download CSV;
 *      every control on screen; no sideways scroll
 *   B  the charts: two meters as long as their share; every split part's
 *      number on it or in its key; the trend chart one at a time, yellow
 *      columns on a heavy ink baseline, a count above every column, each a
 *      link to its month; the organizer bars, the longest filling its track;
 *      green rate bars; red gap bars; "Show as table" on every chart
 *   C  the picker: choosing Events held shows its chart and no other
 *   D  filtered to two organizers: a chip each with its x, Clear filters, and
 *      a bar and a row for each
 *   E  This month: the trend by week
 *   F  What to include: the panel on screen; Save as PDF prints with the
 *      unticked sections left out, the event list and each ticked figure in,
 *      and everything put back after printing
 *   G  printed (this page's @media print rules applied, at a letter page's
 *      width): caladmin's sidebar, top bar, controls and the panel gone; the
 *      range and the filters first; no tips, no x, no picker, no "Show as
 *      table"; every number at its value; nothing wider than the paper
 *   M  motion: bars and columns grow, staggered, within one second; numbers
 *      end at their values; a section below the fold fades up when it comes
 *      into view. With reduced motion, nothing moves and nothing waits.
 *
 * PLANT in plant-31540.php.
 */

require __DIR__ . '/wp-kit.php';

$fails = array();
function rl( $ok, $why ) { global $fails; if ( ! $ok ) { $fails[] = $why; } }
function rl_cap( $fn ) {
    $d = ob_get_level(); ob_start();
    try { $fn(); } catch ( Throwable $t ) { while ( ob_get_level() > $d ) { ob_end_clean(); } return 'THREW ' . $t->getMessage() . ' at ' . basename( $t->getFile() ) . ':' . $t->getLine(); }
    $h = ''; while ( ob_get_level() > $d ) { $h = ob_get_clean() . $h; } return $h;
}
$GLOBALS['kit_query'] = function ( $a ) {
    $status = isset( $a['post_status'] ) ? (array) $a['post_status'] : array( 'publish' );
    $o = array();
    foreach ( $GLOBALS['kit_posts'] as $id => $p ) {
        if ( ( isset( $a['post_type'] ) ? $a['post_type'] : 'uc_event' ) === $p->post_type && in_array( $p->post_status, $status, true ) ) { $o[] = ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? (int) $id : $p; }
    }
    return $o;
};
$GLOBALS['kit_get_posts'] = $GLOBALS['kit_query'];
$GLOBALS['kit_users'] = array(); $GLOBALS['kit_umeta'] = array();
$me = new WP_User(); $me->ID = 1; $me->display_name = 'Admin';
$GLOBALS['kit_users'][] = $me;
$GLOBALS['kit_more_terms'] = array( 13 => 'Community Health and Prevention Programs', 14 => 'Housing' );

/* Events through the FY so far, each organizer in more than one month, one with a long name. */
$fy0 = (int) date( 'n' ) >= 7 ? strtotime( date( 'Y' ) . '-07-01' ) : strtotime( ( (int) date( 'Y' ) - 1 ) . '-07-01' );
$ago = max( 1, (int) floor( ( time() - $fy0 ) / 86400 ) );
$ids = array();
foreach ( array(
    array( 'Coffee social', 3, 11, 40 ), array( 'Studio night', 0.15, 12, 18 ), array( 'Talk', 0.3, 13, 7 ),
    array( 'Workshop with a long title that wraps on a phone', 0.45, 14, 25 ), array( 'Coffee social', 0.6, 11, 31 ),
    array( 'Studio night', 0.75, 12, 22 ), array( 'Coffee social', 0.9, 11, 12 ),
) as $e ) {
    $days = $e[1] < 1 ? -max( 2, (int) round( $ago * $e[1] ) ) : -$e[1];
    $id = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => $e[0], 'post_author' => 1 ) );
    foreach ( array( '_uc_event_date' => date( 'Y-m-d', strtotime( $days . ' days' ) ), '_uc_start_time' => '10:00', '_uc_end_time' => '11:00', '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => $e[3] ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
    wp_set_object_terms( $id, array( $e[2] ), 'uc_organizer' );
    wp_set_object_terms( $id, array( 11 === $e[2] ? 11 : 12 ), 'uc_series' );
    $ids[] = $id;
}
/* One event checked in by name, so the rate, how people came and the gaps draw. */
$ci = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => 'Checked in', 'post_author' => 1 ) );
foreach ( array( '_uc_event_date' => date( 'Y-m-d', strtotime( '-5 days' ) ), '_uc_start_time' => '10:00', '_uc_end_time' => '11:00', '_uc_rsvp_enabled' => '1', SFAF_Checkin::MODE_META => 'name' ) as $k => $v ) { update_post_meta( $ci, $k, $v ); }
wp_set_object_terms( $ci, array( 11 ), 'uc_organizer' );
wp_set_object_terms( $ci, array( 11 ), 'uc_series' );
$GLOBALS['rsvps'] = array( $ci => array(
    array( 'id' => 1, 'event_id' => $ci, 'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.org', 'phone' => '', 'status' => 'confirmed', 'walk_in' => 0, 'checked_in_at' => '2026-01-01 10:00:00', 'text_channel' => '' ),
    array( 'id' => 2, 'event_id' => $ci, 'first_name' => 'C', 'last_name' => 'D', 'email' => '', 'phone' => '4155550100', 'status' => 'confirmed', 'walk_in' => 0, 'checked_in_at' => '', 'text_channel' => 'sms' ),
    array( 'id' => 3, 'event_id' => $ci, 'first_name' => 'E', 'last_name' => 'F', 'email' => '', 'phone' => '', 'status' => 'confirmed', 'walk_in' => 1, 'checked_in_at' => '2026-01-01 10:00:00', 'text_channel' => '' ),
    array( 'id' => 4, 'event_id' => $ci, 'first_name' => 'G', 'last_name' => 'H', 'email' => 'g@example.org', 'phone' => '', 'status' => 'confirmed', 'walk_in' => 0, 'checked_in_at' => '2026-01-01 10:00:00', 'text_channel' => '' ),
) );
$when = date( 'Y-m-d H:i:s', strtotime( '-5 days' ) );
$GLOBALS['kit_db'] = function ( $method, $sql ) use ( $ci, $when ) {
    if ( 'get_results' === $method && false !== strpos( $sql, "channel = 'email'" ) ) {
        return array_fill( 0, 120, (object) array( 'event_id' => $ci, 'sent_at' => $when ) );
    }
    if ( 'get_results' === $method && false !== strpos( $sql, "direction = 'out'" ) ) {
        return array_merge( array_fill( 0, 40, (object) array( 'event_id' => $ci, 'channel' => 'sms', 'created_at' => $when ) ), array_fill( 0, 9, (object) array( 'event_id' => $ci, 'channel' => 'whatsapp', 'created_at' => $when ) ) );
    }
    if ( false === strpos( $sql, 'uc_rsvps' ) || ! preg_match( '/event_id = (\d+)/', $sql, $m ) ) { return 'get_results' === $method ? array() : null; }
    $rows = isset( $GLOBALS['rsvps'][ (int) $m[1] ] ) ? $GLOBALS['rsvps'][ (int) $m[1] ] : array();
    if ( 'get_var' === $method ) { return preg_match( '/COUNT\(\*\)/', $sql ) ? count( array_filter( $rows, function ( $r ) { return 'confirmed' === $r['status']; } ) ) : null; }
    return 'get_results' === $method ? array_map( function ( $r ) { return (object) $r; }, $rows ) : null;
};
$portal = ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor();
$route  = new ReflectionProperty( 'SFAF_Portal', 'route' );
$route->setAccessible( true );
$route->setValue( $portal, 'analytics' );   // as handle() sets it for /caladmin/analytics: head() and foot() load the report's files by it
function rl_render( $get ) {
    global $portal, $me;
    return rl_cap( function () use ( $portal, $me, $get ) { $_GET = $get; SFAF_Analytics::forget(); kit_call( 'SFAF_Portal', 'render_analytics', $portal, array( $me ) ); } );
}
$views = array(
    'analytics' => rl_render( array( 'range' => 'this_fy' ) ),
    'filtered'  => rl_render( array( 'range' => 'this_fy', 'organizer' => '11,12' ) ),
    'month'     => rl_render( array( 'range' => 'this_month' ) ),
);
foreach ( $views as $k => $h ) {
    rl( false !== strpos( $h, 'data-sfaf-cal-report' ) && false !== strpos( $h, 'analytics-report.css' ) && false !== strpos( $h, 'analytics-report.js' ), "$k did not render with the report's files: " . substr( $h, 0, 300 ) );
}

$probe = <<<'JS'
(function () {
var P = window.RL_PAGE, out = { page: P, errors: [] };
window.addEventListener('error', function (e) { out.errors.push(String(e.message)); });
function q(s, r) { return (r || document).querySelector(s); }
function qa(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
function text(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; }
function seen(el) { if (!el || el.closest('[hidden]') || !el.getClientRects().length) { return false; } for (var n = el; n && n.nodeType === 1; n = n.parentElement) { var c = getComputedStyle(n); if (c.display === 'none') { return false; } } var cs = getComputedStyle(el); return cs.visibility !== 'hidden' && parseFloat(cs.opacity) > 0; }
function box(el) { var r = el.getBoundingClientRect(); return { l: r.left, r: r.right, t: r.top + window.scrollY, b: r.bottom + window.scrollY, w: r.width, h: r.height }; }
function within(a, b) { return a.l >= b.l - 0.5 && a.r <= b.r + 0.5 && a.t >= b.t - 0.5 && a.b <= b.b + 0.5; }
function onScreen(r) { return r.l >= -0.5 && r.r <= document.documentElement.clientWidth + 0.5; }
function placed(el, outer) { if (!el) { return null; } var r = box(el); return { seen: seen(el), inBox: outer ? within(r, box(outer)) : true, onScreen: onScreen(r), w: Math.round(r.w), h: Math.round(r.h), l: Math.round(r.l), r: Math.round(r.r), t: Math.round(r.t), b: Math.round(r.b), what: (el.className && el.className.baseVal === undefined ? String(el.className) : el.tagName) + ' ' + text(el).slice(0, 30) }; }
function cs(el, p, pseudo) { return el ? getComputedStyle(el, pseudo || null)[p] : ''; }
function skew(el, pseudo) { var t = cs(el, 'transform', pseudo); var m = /matrix\(([^)]+)\)/.exec(t || ''); return m ? Math.round(Math.atan(parseFloat(m[1].split(',')[2])) * 1800 / Math.PI) / 10 : null; }
function fmt(el) { var v = parseFloat(el.getAttribute('data-count')), dec = parseInt(el.getAttribute('data-dec') || '0', 10); return v.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + (el.getAttribute('data-suffix') || ''); }
function countsFinal() { return qa('[data-sfaf-cal-report] .sfaf-cal-count').filter(function (c) { return !c.closest('[hidden]') && text(c) !== fmt(c); }).map(function (c) { return text(c) + ' for ' + fmt(c); }); }
function finish() { out.pageWidth = document.documentElement.scrollWidth; out.vw = document.documentElement.clientWidth; window.parent.postMessage(JSON.stringify(out), '*'); }
var report = q('[data-sfaf-cal-report]');

/* At load, before anything has run its course: what motion was set up. */
out.motion = document.documentElement.getAttribute('data-uc-motion');
out.awaitAtLoad = qa('.sfaf-cal-await').length;
var bar0 = q('.sfaf-cal-bars .sfaf-cal-bar');
out.barAnim = bar0 ? [cs(bar0, 'animationName'), cs(bar0, 'animationDuration')] : [];
var col = qa('[data-sfaf-cal-trend]:not([hidden]) .sfaf-cal-hour-bar');
out.colAnim = col.length ? [cs(col[0], 'animationName'), cs(col[0], 'animationDuration')] : [];
out.slowest = 0;
qa('[data-sfaf-cal-report] *').forEach(function (el) {
  var n = cs(el, 'animationName'); if (!n || n === 'none') { return; }
  var d = parseFloat(cs(el, 'animationDuration')) || 0, w = parseFloat(cs(el, 'animationDelay')) || 0;
  out.slowest = Math.max(out.slowest, d + w);
});
out.moving = qa('[data-sfaf-cal-report] *').filter(function (el) { var n = cs(el, 'animationName'); return n && n !== 'none'; }).length;
var stag = qa('.sfaf-cal-bars .sfaf-cal-bar').map(function (b) { return parseFloat(cs(b, 'animationDelay')) || 0; });
out.staggered = stag.length > 1 && stag[stag.length - 1] > stag[0];
out.countsAtLoad = countsFinal().length;

function unwrapPrint() {
  var css = '';
  Array.prototype.forEach.call(document.styleSheets, function (sh) {
    if (/^https?:/.test(sh.href || '')) { return; }   // the webfont's sheet, another origin, with no print rules
    var rules; try { rules = sh.cssRules; } catch (e) { out.errors.push('cannot read ' + sh.href); return; }
    Array.prototype.forEach.call(rules, function (r) {
      if (r.media && /print/.test(r.media.mediaText) && !/screen/.test(r.media.mediaText)) {
        Array.prototype.forEach.call(r.cssRules, function (x) { if (x.type === 1) { css += x.cssText + '\n'; } });
      }
    });
  });
  var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
  out.printRules = css.length;
}

window.addEventListener('load', function () { setTimeout(function () {
  out.wrap = document.documentElement.scrollHeight;
  /* Scroll through, so every section comes into view, then back. */
  var y = 0, step = Math.max(200, window.innerHeight - 100);
  (function down() {
    y += step; window.scrollTo(0, y); window.RL_IO_fire();
    if (y < document.documentElement.scrollHeight) { return setTimeout(down, 120); }
    setTimeout(after, 1300);
  })();
}, 1300); });

function after() { try { afterAll(); } catch (e) { out.errors.push('probe: ' + e.message + ' ' + (e.stack || '').split('\n')[1]); finish(); } }
function afterAll() {
  window.scrollTo(0, 0);
  out.awaitLeft = qa('.sfaf-cal-await:not(.sfaf-cal-in)').length;
  out.countsLeft = countsFinal();
  var wrap = q('[data-sfaf-cal-wrap]');

  if (P.indexOf('panel') === 0 || P.indexOf('print') === 0) { return printFlow(); }

  /* A: the look. */
  var faces = []; document.fonts.forEach(function (f) { if (/SFAF Cal Report Sans/.test(f.family)) { faces.push(f.status); } });
  out.face = faces;
  var h2 = q('.sfaf-cal-report-head h2');
  out.h2 = [cs(h2, 'fontFamily'), cs(h2, 'fontWeight'), cs(h2, 'fontSize')];
  var kick = q('.sfaf-cal-report-kicker');
  out.kicker = [cs(kick, 'backgroundColor', '::before'), skew(kick, '::before'), text(kick)];
  out.chips = qa('.sfaf-cal-report-section > h3').filter(seen).map(function (h) { var s = h.parentNode.classList; return [text(h), cs(h, 'backgroundColor', '::before'), skew(h, '::before'), s.contains('sfaf-cal-r-gaps') ? 'red' : (s.contains('sfaf-cal-r-conversion') ? 'green' : 'yellow')]; });
  var round = [], flat = [];
  qa('[data-sfaf-cal-report], [data-sfaf-cal-report] *').forEach(function (el) {
    if (!seen(el)) { return; }
    if (parseFloat(cs(el, 'borderTopLeftRadius')) || parseFloat(cs(el, 'borderBottomRightRadius'))) { round.push(placed(el).what); }
    if (cs(el, 'backgroundImage') !== 'none' || cs(el, 'boxShadow') !== 'none' || cs(el, 'textShadow') !== 'none') { flat.push(placed(el).what); }
  });
  out.round = round.slice(0, 5); out.notFlat = flat.slice(0, 5);
  var lead = q('.sfaf-cal-r-primary-n');
  out.lead = [cs(lead, 'color'), cs(q('.sfaf-cal-r-primary'), 'backgroundColor'), text(lead), placed(lead, q('.sfaf-cal-r-primary'))];
  out.kpis = qa('.sfaf-cal-r-kpi').map(function (k) { return placed(k, report); });
  out.inkLinks = qa('[data-sfaf-cal-report] a').filter(function (a) { return seen(a) && !a.closest('.sfaf-cal-r-primary'); }).map(function (a) { return cs(a, 'color'); })
    .filter(function (c, i, all) { return all.indexOf(c) === i; });
  var pdf = q('[data-sfaf-cal-print]'), csv = q('[data-uc-an-save] button[value="csv"]');
  out.pdf = [placed(pdf, wrap), text(pdf), cs(pdf, 'backgroundColor')];
  out.csv = placed(csv, wrap);
  out.controls = qa('.sfaf-cal-report-controls a, .sfaf-cal-report-controls select, .sfaf-cal-report-controls input:not([type="hidden"]), .sfaf-cal-report-controls button').filter(function (e) { return !e.closest('[hidden]'); }).map(function (e) { return placed(e, null); });
  out.addHidden = q('[data-sfaf-cal-apply]') ? q('[data-sfaf-cal-apply]').hidden : null;
  out.reportBox = placed(report, null);

  /* B: the charts. */
  out.meters = qa('.sfaf-cal-meter').map(function (m) {
    var f = q('.sfaf-cal-meter-fill', m), t = q('.sfaf-cal-meter-track', m), n = q('.sfaf-cal-meter-n .sfaf-cal-count', m);
    return { share: f.offsetWidth / t.clientWidth, want: n ? parseFloat(n.getAttribute('data-count')) / 100 : 0, fill: cs(f, 'backgroundColor'), n: placed(q('.sfaf-cal-meter-n', m), m), tone: m.className };
  });
  out.splits = qa('.sfaf-cal-split').map(function (s) {
    return { key: s.getAttribute('data-sfaf-cal-split'),
      parts: qa('.sfaf-cal-split-part', s).map(function (p) { var n = q('.sfaf-cal-split-n', p); return { w: p.offsetWidth, share: parseFloat(p.style.flexBasis), on: !!n, fits: n ? n.scrollWidth <= n.clientWidth + 1 && n.offsetLeft + n.offsetWidth <= p.offsetWidth + 1 : null, bg: cs(p, 'backgroundColor'), fg: n ? cs(n, 'color') : '' }; }),
      key2: qa('.sfaf-cal-split-key strong', s).map(function (k) { return placed(k, s); }) };
  });
  var trends = qa('[data-sfaf-cal-trend]');
  out.trendShown = trends.filter(function (t) { return seen(t); }).map(function (t) { return t.getAttribute('data-sfaf-cal-trend'); });
  var tr = trends.filter(seen)[0];
  if (tr) {
    var hours = q('.sfaf-cal-hours', tr), cols = qa('.sfaf-cal-hour', tr), tallest = 0;
    out.trend = { dense: tr.classList.contains('sfaf-cal-trend-dense'), base: [cs(hours, 'borderBottomWidth'), cs(hours, 'borderBottomColor')], n: cols.length,
      cols: cols.map(function (c) { var b = q('.sfaf-cal-hour-bar', c), n = q('.sfaf-cal-hour-n', c); tallest = Math.max(tallest, b.offsetHeight);
        return { href: /from=\d{4}-\d\d-\d\d&to=\d{4}-\d\d-\d\d/.test(c.getAttribute('href') || ''), count: placed(n, hours), above: n.offsetTop + n.offsetHeight <= b.offsetTop + 1, bar: cs(b, 'backgroundColor'), h: b.offsetHeight }; }),
      room: box(hours).h, tallest: tallest, axis: qa('.sfaf-cal-hours-axis span', tr).length, labels: qa('.sfaf-cal-hours-axis span', tr).map(text), table: text(q('details.sfaf-cal-hours-table > summary', tr)) };
  }
  out.groups = qa('.sfaf-cal-bars').map(function (b) {
    var sec = b.closest('section') || b.parentNode, fills = qa('.sfaf-cal-bar', b).map(function (x) { return x.offsetWidth / x.parentNode.clientWidth; });
    return { sec: sec.getAttribute('data-uc-an-chart') || sec.className, rows: qa('li', b).map(function (l) { return placed(l, sec); }), longest: Math.max.apply(null, fills.concat([0])),
      color: qa('.sfaf-cal-bar', b).length ? cs(q('.sfaf-cal-bar', b), 'backgroundColor') : '', labels: qa('.sfaf-cal-bar-label', b).map(text) };
  });
  out.rates = qa('.sfaf-cal-conv .sfaf-cal-rate span').filter(seen).map(function (s) { return cs(s, 'backgroundColor'); }).filter(function (c, i, all) { return all.indexOf(c) === i; });
  out.tableRows = qa('#uc-an-table tbody tr').map(function (r) { return text(r.querySelector('th, td')); });
  var scroll = q('#uc-an-table .sfaf-cal-scroll');
  out.tableScroll = scroll ? [placed(scroll, report), cs(scroll, 'overflowX')] : null;
  out.gapChip = cs(q('.sfaf-cal-r-gaps h3'), 'backgroundColor', '::before');
  out.gapBars = qa('.sfaf-cal-r-gaps .sfaf-cal-bar').map(function (b) { return cs(b, 'backgroundColor'); }).filter(function (c, i, all) { return all.indexOf(c) === i; });
  // Its disclosure mark is the browser's own triangle (control-standard-audit names
  // the report as its one exception): a list item with a marker, beside the words.
  out.unmarked = qa('[data-sfaf-cal-report] details.sfaf-cal-hours-table > summary').filter(function (s) { return !s.closest('[hidden]') && !s.closest('.sfaf-cal-print-only'); }).filter(function (s) {
    var m = getComputedStyle(s, '::marker');
    return !(cs(s, 'display') === 'list-item' && cs(s, 'listStyleType') !== 'none' && m.content !== 'none' && m.display !== 'none' && parseFloat(m.fontSize) >= 10);
  }).map(text).length;
  out.showAsTable = qa('[data-sfaf-cal-report] details.sfaf-cal-hours-table').filter(function (d) { return !d.closest('[hidden]') && !d.closest('.sfaf-cal-print-only'); }).map(function (d) { return text(q('summary', d)); });
  out.chartsWithout = qa('.sfaf-cal-bars, .sfaf-cal-split, .sfaf-cal-meters, [data-sfaf-cal-trend]').filter(function (c) {
    var host = c.closest('section, .sfaf-cal-split, .sfaf-cal-meters, [data-sfaf-cal-trend]') || c; return !host.querySelector('details.sfaf-cal-hours-table');
  }).map(function (c) { return c.className; });

  /* D: filtered. */
  out.chipsOn = qa('.sfaf-cal-filters .sfaf-cal-chip').map(function (c) { return [text(c), placed(c, report), !!q('a.sfaf-cal-chip-x[href]', c)]; });
  out.clear = placed(q('.sfaf-cal-filters-clear a'), report);

  /* C: the picker. */
  var pick = q('[data-sfaf-cal-stat="held"]');
  if (pick) {
    pick.click();
    out.picked = [qa('[data-sfaf-cal-trend]').filter(seen).map(function (t) { return t.getAttribute('data-sfaf-cal-trend'); }), pick.getAttribute('aria-current'), q('[data-sfaf-cal-stat="attended"]').getAttribute('aria-current')];
  }
  finish();
}

function printFlow() {
  var open = q('[data-sfaf-cal-print]'), panel = q('[data-sfaf-cal-panel]');
  out.panelBefore = panel ? panel.hidden : null;
  open.click();
  out.panel = placed(panel, null);
  out.panelBoxes = qa('input[type="checkbox"]', panel).map(function (c) { return placed(c, panel); });
  out.panelGo = [placed(q('[data-sfaf-cal-print-go]', panel), panel), text(q('[data-sfaf-cal-print-go]', panel)), cs(q('[data-sfaf-cal-print-go]', panel), 'backgroundColor')];
  out.ticked = qa('[data-sfaf-cal-include]', panel).filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
  q('[data-sfaf-cal-include][value="gaps"]', panel).checked = false;
  q('[data-sfaf-cal-include][value="events"]', panel).checked = true;
  q('[data-sfaf-cal-stat-include][value="held"]', panel).checked = true;
  if (P.indexOf('print') === 0) { unwrapPrint(); }
  window.print = function () {
    var parts = {};
    // On paper, what shows; on screen, what is marked to print (a section still fading in is not yet opaque).
    var paper = P.indexOf('print') === 0;
    qa('[data-sfaf-cal-part]').forEach(function (p) { parts[p.getAttribute('data-sfaf-cal-part')] = paper ? seen(p) : (!p.classList.contains('sfaf-cal-noprint') && (!p.classList.contains('sfaf-cal-print-only') || p.classList.contains('sfaf-cal-print-on'))); });
    out.printed = parts;
    out.printedTrends = qa('[data-sfaf-cal-trend]').filter(function (t) { return paper ? seen(t) : !t.hidden; }).map(function (t) { return t.getAttribute('data-sfaf-cal-trend'); });
    out.panelAtPrint = seen(panel);
    if (P.indexOf('print') === 0) {
      out.chrome = qa('.uc-portal-sidebar, .uc-portal-topbar, .sfaf-cal-report-controls, .sfaf-cal-report-screen-title, [data-sfaf-cal-panel]').filter(seen).map(function (e) { return e.className; });
      out.gone = qa('.sfaf-cal-tip, .sfaf-cal-chip-x, .sfaf-cal-filters-clear, .sfaf-cal-stat-picker, details.sfaf-cal-hours-table').filter(seen).map(function (e) { return e.className; });
      var head = q('.sfaf-cal-report-head');
      out.head = [placed(q('.sfaf-cal-report-range'), head), qa('.sfaf-cal-filters .sfaf-cal-chip').filter(seen).length];
      out.firstTop = qa('[data-sfaf-cal-report] > *').filter(seen).map(function (e) { return [e.className, Math.round(box(e).t)]; }).slice(0, 2);
      out.reportTop = Math.round(box(report).t);
      out.above = qa('body *').filter(seen).filter(function (e) { return box(e).t < box(report).t - 0.5 && !report.contains(e) && !e.contains(report); }).map(function (e) { return placed(e).what + ' ' + Math.round(box(e).t) + '/' + Math.round(box(e).h); }).slice(0, 5);
      out.margins = [cs(document.body, 'marginTop'), cs(document.body, 'paddingTop'), cs(q('.uc-portal-content'), 'paddingTop'), cs(q('[data-sfaf-cal-wrap]'), 'paddingTop'), cs(report, 'marginTop'), window.scrollY];
      out.wide = qa('[data-sfaf-cal-report] *').filter(seen).filter(function (e) { return box(e).r > document.documentElement.clientWidth + 0.5; }).map(function (e) { return placed(e).what; }).slice(0, 5);
      out.moving = qa('[data-sfaf-cal-report] *').filter(function (el) { var n = cs(el, 'animationName'); return n && n !== 'none'; }).length;
      out.printCounts = countsFinal();
      out.hourCounts = qa('[data-sfaf-cal-trend] .sfaf-cal-hour-n').filter(function (n) { return !n.closest('[hidden]'); }).filter(function (n) { return !seen(n); }).length;
    }
  };
  q('[data-sfaf-cal-print-go]', panel).click();
  window.dispatchEvent(new Event('afterprint'));
  out.after = [qa('.sfaf-cal-noprint, .sfaf-cal-print-on').length, qa('[data-sfaf-cal-trend]').filter(function (t) { return !t.hidden; }).map(function (t) { return t.getAttribute('data-sfaf-cal-trend'); })];
  finish();
}
})();
JS;

/*
 * The browser's IntersectionObserver does not fire inside this frame under
 * virtual time (measured: Chrome 159, never, with or without begin-frame
 * control), so the page is given one that the probe fires after each step of
 * its scroll, with what is then in view. What is tested is the page's own
 * reveal: what it waits on, and what it does when told something is in view.
 */
$io = <<<'JS'
window.RL_IO = [];
window.IntersectionObserver = function (cb) { var o = { cb: cb, els: [] }; this.observe = function (el) { o.els.push(el); }; this.unobserve = function (el) { o.els = o.els.filter(function (x) { return x !== el; }); }; this.disconnect = function () { o.els = []; }; o.self = this; window.RL_IO.push(o); };
window.RL_IO_fire = function () { window.RL_IO.forEach(function (o) { var hits = o.els.filter(function (el) { var r = el.getBoundingClientRect(); return r.top < window.innerHeight && r.bottom > 0; }).map(function (el) { return { target: el, isIntersecting: true }; }); if (hits.length) { o.cb(hits, o.self); } }); };
JS;
function rl_page( $html, $probe, $name ) {
    global $io;
    $html = str_replace( 'id="uc-session-config"', 'id="uc-session-config-off"', $html );
    $html = preg_replace( '#</head>#', '<script>' . $io . '</script></head>', $html, 1 );
    return str_replace( '</body>', '<script>window.RL_PAGE=' . json_encode( $name ) . ';' . $probe . '</script></body>', $html );
}
/* name => width, view, frame height, extra Chrome flags */
$pages = array();
foreach ( array( 1280, 430, 390 ) as $w ) {
    $pages[ "analytics-$w" ] = array( $w, 'analytics', 900, '' );
    $pages[ "filtered-$w" ]  = array( $w, 'filtered', 900, '' );
    $pages[ "panel-$w" ]     = array( $w, 'analytics', 900, '' );
    $pages[ "reduced-$w" ]   = array( $w, 'analytics', 900, '--force-prefers-reduced-motion' );
}
$pages['month-1280'] = array( 1280, 'month', 900, '' );
$pages['month-390']  = array( 390, 'month', 900, '' );
$pages['print-725']  = array( 725, 'filtered', 900, '' );   // a letter page, 8.5in less 12mm a side, at 96 to the inch
$files = array();
foreach ( $pages as $name => $p ) {
    $inner = __DIR__ . '/release-31540-live-' . $name . '.html';
    file_put_contents( $inner, rl_page( $views[ $p[1] ], $probe, $name ) );
    $files[ $name ] = __DIR__ . '/release-31540-live-' . $name . '-frame.html';
    file_put_contents( $files[ $name ], '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0">'
        . '<iframe src="' . basename( $inner ) . '" style="display:block;width:' . (int) $p[0] . 'px;height:' . (int) $p[2] . 'px;border:0"></iframe>'
        . '<script>window.addEventListener("message",function(e){var p=document.createElement("pre");p.id="out";p.textContent=e.data;document.body.appendChild(p);});</script></body></html>' );
}
$args = array_slice( $argv, 1 );
if ( ! in_array( '--run', $args, true ) ) { echo 'wrote ' . count( $files ) . " pages; --run drives them.\n"; exit( $fails ? 1 : 0 ); }
$chrome = getenv( 'SFAF_CHROME' ) ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if ( ! file_exists( $chrome ) ) { echo "Chrome not found at $chrome\n"; exit( 1 ); }

function rl_ok( $c ) { return $c && $c['seen'] && $c['inBox'] && $c['onScreen']; }
function rl_all( $list ) { foreach ( (array) $list as $c ) { if ( ! rl_ok( $c ) ) { return false; } } return count( (array) $list ) > 0; }
function rl_near( $a, $b, $d = 0.02 ) { return abs( (float) $a - (float) $b ) <= $d; }
$ink = 'rgb(55, 52, 51)'; $yellow = 'rgb(255, 217, 0)'; $green = 'rgb(140, 199, 69)'; $red = 'rgb(240, 73, 55)'; $action = 'rgb(21, 128, 61)';

foreach ( $files as $name => $file ) {
    $w   = $pages[ $name ][0];
    $url = 'file:///' . str_replace( '\\', '/', $file );
    $dom = shell_exec( '"' . $chrome . '" --headless --disable-gpu --run-all-compositor-stages-before-draw --allow-file-access-from-files ' . $pages[ $name ][3] . ' --window-size=1300,1000 --enable-begin-frame-control --virtual-time-budget=30000 --dump-dom "' . $url . '" 2>NUL' );
    if ( in_array( '--shot', $args, true ) ) {
        // Through a frame of the page's width: headless Chrome will not lay a window out narrower than about 500px.
        $shot  = __DIR__ . '/release-31540-live-' . $name . '.png';
        $frame = __DIR__ . '/release-31540-live-' . $name . '-shot.html';
        file_put_contents( $frame, '<!DOCTYPE html><html><body style="margin:0"><iframe src="release-31540-live-' . $name . '.html" style="display:block;width:' . $w . 'px;height:3200px;border:0"></iframe></body></html>' );
        shell_exec( '"' . $chrome . '" --headless --disable-gpu --hide-scrollbars --allow-file-access-from-files ' . $pages[ $name ][3] . ' --window-size=' . max( 520, $w ) . ',3200 --virtual-time-budget=8000 --screenshot="' . $shot . '" "file:///' . str_replace( '\\', '/', $frame ) . '" 2>NUL' );
    }
    if ( ! preg_match( '#<pre id="out">(.*?)</pre>#s', (string) $dom, $m ) ) { rl( false, "$name: Chrome returned no probe block" ); continue; }
    $r = json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true );
    if ( in_array( '--verbose', $args, true ) ) { echo $name . ': ' . json_encode( $r, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n\n"; }
    rl( empty( $r['errors'] ), "$name threw: " . implode( '; ', (array) $r['errors'] ) );
    rl( (int) $r['pageWidth'] <= $w, "PLANT A: $name: the page scrolls sideways, " . $r['pageWidth'] . "px in $w" );
    $reduced = 0 === strpos( $name, 'reduced' );

    /* M: motion, or none. */
    if ( $reduced ) {
        rl( 'on' !== $r['motion'] && 0 === $r['moving'] && 0 === $r['awaitAtLoad'] && 0 === $r['countsAtLoad'], "PLANT M: $name: something moves or waits with reduced motion: " . json_encode( array( $r['motion'], $r['moving'], $r['awaitAtLoad'], $r['countsAtLoad'] ) ) );
    } elseif ( 0 !== strpos( $name, 'print' ) ) {
        rl( 'on' === $r['motion'] && 'sfaf-cal-grow-x' === $r['barAnim'][0] && 'sfaf-cal-grow-y' === $r['colAnim'][0], "PLANT M: $name: bars and columns do not grow: " . json_encode( array( $r['motion'], $r['barAnim'], $r['colAnim'] ) ) );
        rl( $r['slowest'] > 0 && $r['slowest'] <= 1.0, "PLANT M: $name: a motion runs " . $r['slowest'] . 's, more than one second' );
        rl( $r['staggered'], "PLANT M: $name: the bars all start at once" );
        rl( $r['awaitAtLoad'] > 0, "PLANT M: $name: no section below the fold waits to fade up" );
    }
    rl( 0 === $r['awaitLeft'], "PLANT M: $name: " . $r['awaitLeft'] . ' section(s) never faded in after scrolling to them' );
    rl( empty( $r['countsLeft'] ), "PLANT M: $name: a number did not end at its value: " . json_encode( $r['countsLeft'] ) );

    if ( 0 === strpos( $name, 'panel' ) || 0 === strpos( $name, 'print' ) ) {
        /* F: What to include, and printing. */
        rl( true === $r['panelBefore'] && rl_ok( $r['panel'] ) && rl_all( $r['panelBoxes'] ) && 15 === count( $r['panelBoxes'] ), "PLANT F: $name: What to include is not on screen with its 15 ticks: " . json_encode( array( $r['panelBefore'], $r['panel'], count( (array) $r['panelBoxes'] ) ) ) );
        rl( rl_ok( $r['panelGo'][0] ) && 'Save as PDF' === $r['panelGo'][1] && $action === $r['panelGo'][2], "$name: the panel's Save as PDF is " . json_encode( $r['panelGo'] ) );
        rl( array( 'headline', 'trend', 'group', 'lang', 'came', 'table', 'gaps' ) === $r['ticked'], "PLANT F: $name: ticked at first: " . json_encode( $r['ticked'] ) );
        $want = array( 'headline' => true, 'trend' => true, 'group' => true, 'lang' => true, 'came' => true, 'table' => true, 'gaps' => false, 'events' => true );
        $got  = (array) $r['printed'];
        ksort( $want ); ksort( $got );
        rl( $want === $got, "PLANT F: $name: printed " . json_encode( $r['printed'] ) . ', wanted gaps out and the event list in' );
        rl( array( 'attended', 'held' ) === $r['printedTrends'], "PLANT F: $name: the trend charts printed were " . json_encode( $r['printedTrends'] ) );
        rl( false === $r['panelAtPrint'], "$name: the panel was still open when printing" );
        rl( array( 0, array( 'attended' ) ) === $r['after'], "PLANT F: $name: printing was not put back: " . json_encode( $r['after'] ) );
        if ( 0 === strpos( $name, 'print' ) ) {
            rl( $r['printRules'] > 500, "$name: the print rules were not read: " . $r['printRules'] );
            rl( array() === $r['chrome'], "PLANT G: $name: on paper, still showing " . json_encode( $r['chrome'] ) );
            rl( array() === $r['gone'], "PLANT G: $name: on paper, still showing " . json_encode( $r['gone'] ) );
            rl( $r['head'][0] && $r['head'][0]['seen'] && 2 === $r['head'][1], "PLANT G: $name: the range and the two filters do not print: " . json_encode( $r['head'] ) );
            rl( isset( $r['firstTop'][0] ) && false !== strpos( $r['firstTop'][0][0], 'sfaf-cal-report-head' ) && $r['reportTop'] <= 2, "PLANT G: $name: the masthead is not first, at the top: " . json_encode( array( $r['firstTop'], $r['reportTop'], $r['above'], $r['margins'] ) ) );
            rl( array() === $r['wide'], "PLANT G: $name: wider than the paper: " . json_encode( $r['wide'] ) );
            rl( 0 === $r['moving'] && empty( $r['printCounts'] ) && 0 === $r['hourCounts'], "PLANT G: $name: on paper something moves or a number is not final: " . json_encode( array( $r['moving'], $r['printCounts'], $r['hourCounts'] ) ) );
        }
        continue;
    }

    /* A: the look. */
    if ( 0 === strpos( $name, 'analytics' ) || $reduced ) {
        rl( in_array( 'loaded', (array) $r['face'], true ) && false !== strpos( $r['h2'][0], 'SFAF Cal Report Sans' ) && '800' === $r['h2'][1], "PLANT A: $name: the report's face did not load: " . json_encode( array( $r['face'], $r['h2'] ) ) );
        rl( $yellow === $r['kicker'][0] && rl_near( $r['kicker'][1], -9.5, 0.11 ) && 'SFAF events calendar' === $r['kicker'][2], "PLANT A: $name: the kicker band is " . json_encode( $r['kicker'] ) );
        $tone = array( 'red' => $red, 'green' => $green, 'yellow' => $yellow );
        $bad  = array_filter( (array) $r['chips'], function ( $c ) use ( $tone ) { return ! rl_near( $c[2], -9.5, 0.11 ) || $tone[ $c[3] ] !== $c[1]; } );
        rl( array( 'green', 'red' ) === array_values( array_unique( array_diff( array_column( (array) $r['chips'], 3 ), array( 'yellow' ) ) ) ), "PLANT A: $name: the table's chip is not green and the gaps' red: " . json_encode( $r['chips'] ) );
        rl( count( $r['chips'] ) >= 6 && ! $bad, "PLANT A: $name: a section chip is off: " . json_encode( $bad ?: $r['chips'] ) );
        rl( array() === $r['round'] && array() === $r['notFlat'], "PLANT A: $name: a round corner or a gradient or shadow in the report: " . json_encode( array( $r['round'], $r['notFlat'] ) ) );
        rl( $yellow === $r['lead'][0] && $ink === $r['lead'][1] && rl_ok( $r['lead'][3] ), "PLANT A: $name: the lead number is " . json_encode( $r['lead'] ) );
        rl( 3 === count( $r['kpis'] ) && rl_all( $r['kpis'] ), "$name: the three KPIs are not on screen: " . json_encode( $r['kpis'] ) );
        rl( array( $ink ) === $r['inkLinks'], "PLANT A: $name: the report's links are " . json_encode( $r['inkLinks'] ) );
        rl( rl_ok( $r['pdf'][0] ) && 'Save view as PDF' === $r['pdf'][1] && $action === $r['pdf'][2] && rl_ok( $r['csv'] ), "PLANT A: $name: Save view as PDF is not on screen and green beside Download CSV: " . json_encode( array( $r['pdf'], $r['csv'] ) ) );
        rl( rl_all( $r['controls'] ) && true === $r['addHidden'], "PLANT A: $name: a control is off screen, or Add shows with a script: " . json_encode( array( $r['controls'], $r['addHidden'] ) ) );

        /* B: the charts. */
        rl( 2 === count( (array) $r['meters'] ), "$name: not two meters" );
        foreach ( (array) $r['meters'] as $mt ) {
            rl( rl_near( $mt['share'], $mt['want'] ) && rl_ok( $mt['n'] ) && ( false !== strpos( $mt['tone'], 'action' ) ? $green : $yellow ) === $mt['fill'], "PLANT B: $name: a meter is off: " . json_encode( $mt ) );
        }
        rl( 4 === count( (array) $r['splits'] ), "$name: not four split bars: " . json_encode( array_column( (array) $r['splits'], 'key' ) ) );
        foreach ( (array) $r['splits'] as $sp ) {
            rl( rl_all( $sp['key2'] ), "PLANT B: $name: the {$sp['key']} split's key numbers are not all on screen" );
            foreach ( $sp['parts'] as $i => $pt ) {
                rl( $pt['share'] < 9 || ( $pt['on'] && $pt['fits'] ), "PLANT B: $name: the {$sp['key']} split's part $i does not hold its number: " . json_encode( $pt ) );
            }
            rl( ! $sp['parts'] || ( $yellow === $sp['parts'][0]['bg'] && ( ! $sp['parts'][0]['on'] || $ink === $sp['parts'][0]['fg'] ) ), "$name: the {$sp['key']} split's first part is " . json_encode( $sp['parts'] ? $sp['parts'][0] : null ) );
        }
        rl( array( 'attended' ) === $r['trendShown'], "PLANT C: $name: the trend shows " . json_encode( $r['trendShown'] ) );
        $t = $r['trend'];
        rl( $t && array( '3px', $ink ) === $t['base'] && $t['n'] >= 2 && $t['n'] === $t['axis'] && 'Show as table' === $t['table'], "PLANT B: $name: the trend chart's baseline, columns or table: " . json_encode( $t ? array( $t['base'], $t['n'], $t['axis'], $t['table'] ) : null ) );
        foreach ( (array) ( $t ? $t['cols'] : array() ) as $i => $c ) {
            rl( $c['href'] && $c['count'] && $c['count']['seen'] && $c['count']['onScreen'] && $c['above'] && $yellow === $c['bar'], "PLANT B: $name: trend column $i: " . json_encode( $c ) );
        }
        rl( $t && $t['tallest'] > 0.5 * $t['room'], "PLANT B: $name: the tallest column is " . ( $t ? $t['tallest'] . ' of ' . $t['room'] : '' ) );
        $byorg = array_values( array_filter( (array) $r['groups'], function ( $g ) { return 'group' === $g['sec']; } ) );
        rl( $byorg && rl_all( $byorg[0]['rows'] ) && rl_near( $byorg[0]['longest'], 1 ) && $yellow === $byorg[0]['color'], "PLANT B: $name: the organizer bars: " . json_encode( $byorg ? array( $byorg[0]['longest'], $byorg[0]['color'], $byorg[0]['rows'] ) : null ) );
        rl( array( $green ) === $r['rates'], "PLANT B: $name: the rate bars are " . json_encode( $r['rates'] ) );
        rl( $r['tableScroll'] && $r['tableScroll'][0]['onScreen'] && $r['tableScroll'][0]['inBox'], "PLANT B: $name: the table spills: " . json_encode( $r['tableScroll'] ) );
        rl( $red === $r['gapChip'] && array( $red ) === $r['gapBars'], "PLANT B: $name: the gaps are not red: " . json_encode( array( $r['gapChip'], $r['gapBars'] ) ) );
        rl( count( (array) $r['showAsTable'] ) >= 8 && array( 'Show as table' ) === array_values( array_unique( $r['showAsTable'] ) ) && array() === $r['chartsWithout'], "PLANT B: $name: a chart has no Show as table: " . json_encode( array( $r['showAsTable'], $r['chartsWithout'] ) ) );
        rl( 0 === $r['unmarked'], "PLANT B: $name: a Show as table with no triangle: " . json_encode( $r['unmarked'] ) );
        rl( array( array( 'held' ), 'true', null ) === $r['picked'], "PLANT C: $name: choosing Events held showed " . json_encode( $r['picked'] ) );
    }
    if ( 0 === strpos( $name, 'filtered' ) ) {
        $names = array_map( function ( $c ) { return $c[0]; }, (array) $r['chipsOn'] );
        rl( 2 === count( $r['chipsOn'] ) && rl_all( array_column( $r['chipsOn'], 1 ) ) && array( true, true ) === array_column( $r['chipsOn'], 2 ) && rl_ok( $r['clear'] ), "PLANT D: $name: the two chips, their x and Clear filters: " . json_encode( array( $r['chipsOn'], $r['clear'] ) ) );
        $byorg = array_values( array_filter( (array) $r['groups'], function ( $g ) { return 'group' === $g['sec']; } ) );
        rl( $byorg && array( 'Alpha', 'Beta' ) === array_map( function ( $l ) { return preg_replace( '/\s.*$/', '', $l ); }, $byorg[0]['labels'] ), "PLANT D: $name: a bar per chosen organizer: " . json_encode( $byorg ? $byorg[0]['labels'] : null ) );
        rl( 2 === count( $r['tableRows'] ), "PLANT D: $name: a row per chosen organizer: " . json_encode( $r['tableRows'] ) );
    }
    if ( 0 === strpos( $name, 'month' ) ) {
        $t = $r['trend'];
        // A week's label is a span of days ("Dec 1–6"), a month's is its name, so
        // this tells them apart on any day, the 1st included.
        $weekly = $t && $t['labels'] && count( $t['labels'] ) === count( array_filter( $t['labels'], function ( $l ) { return (bool) preg_match( '/^[A-Z][a-z]+\.? \d+\x{2013}(?:[A-Z][a-z]+\.? )?\d+$/u', $l ); } ) );
        rl( $t && $t['n'] >= 1 && $t['n'] <= 6 && $t['n'] === $t['axis'] && $weekly && rl_all( array_column( $t['cols'], 'count' ) ), "PLANT E: $name: This month is not by week: " . json_encode( $t ? array( $t['n'], $t['axis'], $t['labels'] ) : null ) );
    }
}

echo "\n3.154.0 in a browser: Analytics in the report style\n" . str_repeat( '=', 72 ) . "\n";
if ( $fails ) { echo count( $fails ) . " FAILURE(S):\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo count( $files ) . " pages: Analytics, filtered, What to include and reduced motion at 1280, 430 and 390px; This month at 1280 and 390; printed at a letter page's width.\n";
exit( 0 );
