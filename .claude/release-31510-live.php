<?php
/**
 * 3.151.0 IN A BROWSER: THE RED BADGE AS A LINK, NEW REPLIES, LANDING ON A ROW,
 * THE KEPT SEARCH.
 *
 *     php .claude/release-31510-live.php --run
 *     php .claude/release-31510-live.php --run --verbose   and print what was measured
 *
 * REAL: the sidebar (chrome_open()), the New replies tab (view_tabs() and
 * render_reply_events()), the Events list (events_table()) and the Replies
 * section (render_text_replies()), through wp-kit.php and text-inbox-kit.php
 * with the real portal.css and portal.js, in Chrome at 1280, 430 and 390px.
 *
 *   B  the red badge is a link to New replies, over the right end of Events
 *      as it was inside it: inside the item, centred on it within 2px, clear
 *      of the label, white on #AD1C0D at 4.5:1 or more, on one line, on
 *      screen; focused, a teal ring
 *   L  New replies: every row's event, count and Mark as read on screen and
 *      inside the card, Mark all as read in the card head; the tab's count
 *   M  Replies' Mark as read on screen, inside the section
 *   A  an address ending #uc-event-<id> lands that row 88px below the top,
 *      clear of the sticky bar
 *   K  a search kept from a post is put back once and narrows the list;
 *      a post keeps what is typed
 *
 * Every page: no script error and no sideways scroll. PLANT in plant-31510.php.
 */

require __DIR__ . '/wp-kit.php';
require __DIR__ . '/text-inbox-kit.php';
if ( ! function_exists( 'wpautop' ) ) { function wpautop( $s ) { return $s; } }

$fails = array();
function rl( $ok, $why ) { global $fails; if ( ! $ok ) { $fails[] = $why; } }
function rl_cap( $fn ) {
    $d = ob_get_level(); ob_start();
    try { $fn(); } catch ( Throwable $t ) { while ( ob_get_level() > $d ) { ob_end_clean(); } return 'THREW ' . $t->getMessage() . ' at ' . basename( $t->getFile() ) . ':' . $t->getLine(); }
    $h = ''; while ( ob_get_level() > $d ) { $h = ob_get_clean() . $h; } return $h;
}

$db = ri_fresh();
update_post_meta( 900, '_uc_event_date', date( 'Y-m-d', strtotime( '+10 days' ) ) );
update_post_meta( 901, '_uc_event_date', date( 'Y-m-d', strtotime( '-3 days' ) ) );
SFAF_Texts::send_update( 900, 'Doors open at 9:45', 7 );
SFAF_Texts::send_confirmation( $db->rsvps[2] );
SFAF_Texts::answer( '+14155550101', 'Is there parking?' );
SFAF_Texts::answer( '+14155550101', 'Thanks' );
SFAF_Texts::answer( '+14155550103', 'Hola' );
$me  = wp_get_current_user();
$mk  = function () { return ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor(); };
$f   = array( 's' => '', 'cat' => 0, 'status' => '', 'from' => '', 'to' => '', 'scope' => 'mine' );
$srt = array( 'orderby' => 'date', 'order' => 'asc' );
$_GET = array();
$chrome = rl_cap( function () use ( $mk, $me ) { kit_call( 'SFAF_Portal', 'chrome_open', $mk(), array( $me, 'events', false ) ); } );
$side   = preg_match( '#<aside class="uc-portal-sidebar".*?</aside>#s', $chrome, $sm ) ? $sm[0] : '';
rl( '' !== $side, 'the sidebar did not render: ' . substr( $chrome, 0, 300 ) );
$tab    = rl_cap( function () use ( $mk, $me, $f, $srt ) { kit_call( 'SFAF_Portal', 'render_reply_events', $mk(), array( $me, 'replies', $f, $srt ) ); } );
$tab    = preg_replace( '#</div>\s*</main>.*$#s', '', $tab ); // chrome_close's end, drawn by the page below
$list   = rl_cap( function () use ( $mk, $me ) { kit_call( 'SFAF_Portal', 'events_table', $mk(), array( array( 900, 901 ), $me ) ); } );
$rp     = rl_cap( function () use ( $mk, $me ) { kit_call( 'SFAF_Portal', 'render_text_replies', $mk(), array( $me, 900 ) ); } );
foreach ( array( 'New replies' => $tab, 'Events list' => $list, 'Replies' => $rp ) as $k => $h ) { rl( '' !== trim( $h ) && false === strpos( $h, 'THREW' ), "$k did not render: " . substr( $h, 0, 300 ) ); }

function rl_page( $body, $head = '' ) {
    return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
        . '<link rel="stylesheet" href="../public/css/portal.css">' . $head . '</head><body class="uc-portal" style="margin:0">'
        . $body
        . '<script src="../public/js/portal.js"></script>';
}
$admin = '<div class="uc-portal-layout">' . $side . '<main class="uc-portal-main"><div class="uc-portal-content">'
    . $tab . '<div class="uc-card">' . $list . '</div>' . $rp . '</div></main></div>';
// Landing on a row: a page tall enough to scroll, with the sticky bar caladmin draws.
$land = '<div class="uc-portal-layout"><main class="uc-portal-main"><div class="uc-portal-topbar"><span>Events</span></div><div class="uc-portal-content">'
    . '<div style="height:1600px" aria-hidden="true"></div><div class="uc-card">' . $list . '</div><div style="height:1600px" aria-hidden="true"></div></div></main></div>';
// The kept search: one waiting from a post, as the redirect after it finds it.
$kept = '<div class="uc-portal-content"><div class="uc-card" data-uc-filter-scope>'
    . '<label class="uc-field"><span class="uc-field-label">Search series</span><input type="search" id="uc-series-q" name="q" value="" data-uc-filter data-uc-keep-search /></label>'
    . '<ul data-uc-filter-list><li data-uc-filter-text="yoga in the park">Yoga in the Park</li><li data-uc-filter-text="coffee and conversation">Coffee and Conversation</li></ul>'
    . '<form method="post" action="#" data-rl-form><button type="submit" class="uc-btn">Save</button></form></div></div>';
$keptHead = '<script>try { sessionStorage.setItem("ucKeptSearch:" + location.pathname, JSON.stringify({ "uc-series-q": "yoga" })); } catch (e) {}</script>';

$probe = <<<'JS'
(function () {
var out = { page: window.RL_PAGE, errors: [] };
window.addEventListener('error', function (e) { out.errors.push(String(e.message)); });
function q(s, r) { return (r || document).querySelector(s); }
function qa(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
function text(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; }
function seen(el) { if (!el || el.closest('[hidden]') || !el.getClientRects().length) { return false; } var cs = getComputedStyle(el); return cs.display !== 'none' && cs.visibility !== 'hidden'; }
function rgb(s) { var m = String(s).match(/\d+(\.\d+)?/g); return m ? m.slice(0, 3).map(Number) : null; }
function lum(c) { return c.map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }).reduce(function (a, v, i) { return a + v * [0.2126, 0.7152, 0.0722][i]; }, 0); }
function ratio(a, b) { var x = lum(a), y = lum(b); return Math.round(((Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05)) * 100) / 100; }
function box(el) { var r = el.getBoundingClientRect(); return { l: r.left, r: r.right, t: r.top, b: r.bottom, w: r.width, h: r.height }; }
function within(a, b) { return a.l >= b.l - 0.5 && a.r <= b.r + 0.5 && a.t >= b.t - 0.5 && a.b <= b.b + 0.5; }
function onScreen(r) { return r.l >= -0.5 && r.r <= document.documentElement.clientWidth + 0.5; }
function finish() { out.pageWidth = document.documentElement.scrollWidth; out.vw = document.documentElement.clientWidth; window.parent.postMessage(JSON.stringify(out), '*'); }
window.addEventListener('load', function () { setTimeout(function () {
  var P = window.RL_PAGE;
  if (P.indexOf('land') === 0) {
    var row = q('#uc-event-901'), bar = q('.uc-portal-topbar');
    out.scrolled = window.scrollY;
    out.rowTop = row ? box(row).t : null;
    out.barBottom = bar ? box(bar).b : null;
    return finish();
  }
  if (P.indexOf('kept') === 0) {
    var box1 = q('#uc-series-q');
    out.restored = box1 ? box1.value : null;
    out.shown = qa('[data-uc-filter-text]').filter(function (li) { return !li.hidden; }).map(text);
    out.leftOver = sessionStorage.getItem('ucKeptSearch:' + location.pathname);
    box1.value = 'coffee';
    q('[data-rl-form]').addEventListener('submit', function (e) { e.preventDefault(); }, false);
    q('[data-rl-form]').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    out.keptOnPost = sessionStorage.getItem('ucKeptSearch:' + location.pathname);
    return finish();
  }
  var nav = q('.uc-portal-nav');
  var item = nav ? qa('a.uc-nav-item', nav).filter(function (a) { return /\/caladmin\/events$/.test(a.getAttribute('href')); })[0] : null;
  var b = item ? q('a[data-uc-replies-badge]', item.parentNode) : null;
  out.navBadges = nav ? qa('[data-uc-replies-badge]', nav).length : 0;
  if (b) {
    var cs = getComputedStyle(b), r = box(b), ir = box(item), lab = q('.uc-nav-label', item), lr = lab ? box(lab) : null;
    var rg = document.createRange(); rg.selectNodeContents(b.firstChild); /* the figure; the hidden words are clipped to 1px */ var tops = {}; Array.prototype.forEach.call(rg.getClientRects(), function (c) { if (c.width > 1) { tops[Math.round(c.top)] = 1; } });
    out.badge = { href: b.getAttribute('href'), text: text(b), bg: cs.backgroundColor, color: cs.color, contrast: ratio(rgb(cs.color), rgb(cs.backgroundColor)), seen: seen(b),
      inItem: within(r, ir), dy: Math.abs((r.t + r.h / 2) - (ir.t + ir.h / 2)), clearOfLabel: lr ? lr.r <= r.l : false, lines: Object.keys(tops).length, h: r.h,
      sidebarShown: seen(item) && onScreen(ir), onScreen: onScreen(r), tag: b.tagName, nested: !!b.parentNode.closest('a') };
    b.focus();
    var fs = getComputedStyle(b);
    out.badge.focus = { active: document.activeElement === b, outline: fs.outlineStyle + ' ' + fs.outlineWidth + ' ' + fs.outlineColor };
  }
  var card = q('[data-uc-reply-events]'), cb = card ? box(card) : null;
  out.tabRows = qa('tr[data-uc-reply-row]').map(function (tr) {
    var a = q('a.uc-tlink', tr), n = q('a.uc-reply-badge', tr), btn = q('button', tr);
    return { id: tr.getAttribute('data-uc-reply-row'), title: text(a), n: text(n),
      ok: [a, n, btn].every(function (e) { return e && seen(e) && cb && within(box(e), cb) && onScreen(box(e)); }), btn: btn ? text(btn) : '' };
  });
  var all = q('[data-uc-replies-read-all] button'), head = q('[data-uc-reply-events] .uc-card-head');
  out.allBtn = all ? { text: text(all), seen: seen(all), inHead: head ? within(box(all), box(head)) : false, onScreen: onScreen(box(all)) } : null;
  var mr = q('form[data-uc-replies-read] button'), sec = q('details#uc-replies');
  out.markRead = mr ? { text: text(mr), seen: seen(mr), inside: sec ? within(box(mr), box(sec)) : false, onScreen: onScreen(box(mr)) } : null;
  finish();
}, 500); });
})();
JS;

$pages = array();
foreach ( array( 1280, 430, 390 ) as $w ) {
    $pages[ "admin-$w" ] = array( $w, rl_page( $admin ), 3200, '' );
    $pages[ "land-$w" ]  = array( $w, rl_page( $land ), 900, '#uc-event-901' );
}
$pages['kept-390'] = array( 390, rl_page( $kept, $keptHead ), 900, '' );
$files = array();
foreach ( $pages as $name => $p ) {
    $inner = __DIR__ . '/release-31510-live-' . $name . '.html';
    file_put_contents( $inner, $p[1] . '<script>window.RL_PAGE=' . json_encode( $name ) . ';' . $probe . '</script></body></html>' );
    $files[ $name ] = __DIR__ . '/release-31510-live-' . $name . '-frame.html';
    file_put_contents( $files[ $name ], '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0">'
        . '<iframe src="' . basename( $inner ) . $p[3] . '" style="display:block;width:' . (int) $p[0] . 'px;height:' . (int) $p[2] . 'px;border:0"></iframe>'
        . '<script>window.addEventListener("message",function(e){var p=document.createElement("pre");p.id="out";p.textContent=e.data;document.body.appendChild(p);});</script></body></html>' );
}
if ( ! in_array( '--run', array_slice( $argv, 1 ), true ) ) { echo 'wrote ' . count( $files ) . " pages; --run drives them.\n"; exit( $fails ? 1 : 0 ); }
$chrome = getenv( 'SFAF_CHROME' ) ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if ( ! file_exists( $chrome ) ) { echo "Chrome not found at $chrome\n"; exit( 1 ); }

$RED   = 'rgb(173, 28, 13)';   // --p-error-ink #AD1C0D
$WHITE = 'rgb(255, 255, 255)';
$TEAL  = 'rgb(22, 190, 207)';  // --sfaf-teal #16BECF, right on the dark sidebar

foreach ( $files as $name => $file ) {
    $w   = $pages[ $name ][0];
    $dom = shell_exec( '"' . $chrome . '" --headless --disable-gpu --run-all-compositor-stages-before-draw --allow-file-access-from-files --window-size=1300,3300 --virtual-time-budget=15000 --dump-dom "file:///' . str_replace( '\\', '/', $file ) . '" 2>NUL' );
    if ( ! preg_match( '#<pre id="out">(.*?)</pre>#s', (string) $dom, $m ) ) { rl( false, "$name: Chrome returned no probe block" ); continue; }
    $r = json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true );
    if ( in_array( '--verbose', $argv, true ) ) { echo $name . ': ' . json_encode( $r, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n"; }
    rl( empty( $r['errors'] ), "$name threw: " . implode( '; ', (array) $r['errors'] ) );
    rl( (int) $r['pageWidth'] <= $w, "$name: the page scrolls sideways, " . $r['pageWidth'] . "px in $w" );

    if ( 0 === strpos( $name, 'land' ) ) {
        rl( $r['scrolled'] > 1000 && null !== $r['rowTop'] && abs( $r['rowTop'] - 88 ) <= 2, "PLANT A: $name: the row acted on is not landed on, 88px down: " . json_encode( $r ) );
        rl( null !== $r['barBottom'] && $r['rowTop'] >= $r['barBottom'], "PLANT A: $name: the row is under the sticky bar: " . json_encode( $r ) );
        continue;
    }
    if ( 0 === strpos( $name, 'kept' ) ) {
        rl( 'yoga' === $r['restored'] && array( 'Yoga in the Park' ) === $r['shown'], "PLANT K: $name: the kept search was not put back and applied: " . json_encode( $r ) );
        rl( null === $r['leftOver'], "PLANT K: $name: the kept search is put back more than once: " . json_encode( $r['leftOver'] ) );
        rl( '{"uc-series-q":"coffee"}' === $r['keptOnPost'], "PLANT K: $name: a post did not keep the search: " . json_encode( $r['keptOnPost'] ) );
        continue;
    }

    /* B. The red badge. */
    $b = $r['badge'];
    rl( 1 === (int) $r['navBadges'] && $b && 'A' === $b['tag'] && ! $b['nested'] && false !== strpos( $b['href'], 'view=replies' ), "PLANT B: $name: the red badge is not a link of its own to New replies: " . json_encode( $b ) );
    rl( $b && '3 new replies' === $b['text'] && $RED === $b['bg'] && $WHITE === $b['color'] && $b['contrast'] >= 4.5, "$name: the red badge is " . json_encode( $b ) );
    rl( $b && $b['seen'] && $b['inItem'] && $b['dy'] <= 2 && $b['clearOfLabel'] && 1 === $b['lines'] && $b['h'] <= 24, "PLANT B: $name: the red badge does not sit where it sat inside Events: " . json_encode( $b ) );
    if ( $b && $b['sidebarShown'] ) { rl( $b['onScreen'], "$name: the red badge is off screen" ); }
    if ( $w >= 1000 ) { rl( $b && $b['sidebarShown'], "$name: the sidebar is not on screen at $w" ); }
    rl( $b && $b['focus']['active'] && 0 === strpos( $b['focus']['outline'], 'solid 2px ' . $TEAL ), "PLANT B: $name: the badge's focus ring is " . json_encode( $b ? $b['focus'] : null ) );

    /* L. New replies. */
    $ids = array_column( (array) $r['tabRows'], 'id' );
    rl( array( '901', '900' ) === $ids, "$name: New replies lists " . json_encode( $ids ) );
    foreach ( (array) $r['tabRows'] as $row ) {
        rl( $row['ok'] && 'Mark as read' === $row['btn'], "PLANT L: $name: a New replies row is not on screen in its card: " . json_encode( $row ) );
    }
    rl( $r['allBtn'] && 'Mark all as read' === $r['allBtn']['text'] && $r['allBtn']['seen'] && $r['allBtn']['inHead'] && $r['allBtn']['onScreen'], "PLANT L: $name: Mark all as read is " . json_encode( $r['allBtn'] ) );

    /* M. Replies' Mark as read. */
    rl( $r['markRead'] && 'Mark as read' === $r['markRead']['text'] && $r['markRead']['seen'] && $r['markRead']['inside'] && $r['markRead']['onScreen'], "PLANT M: $name: Replies' Mark as read is " . json_encode( $r['markRead'] ) );
}

echo "\n3.151.0 in a browser: the red badge, New replies, landing on a row, the kept search\n" . str_repeat( '=', 72 ) . "\n";
if ( $fails ) { echo count( $fails ) . " FAILURE(S):\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo count( $files ) . " pages: caladmin and a landing at 1280, 430 and 390px, and the kept search at 390px.\n";
exit( 0 );
