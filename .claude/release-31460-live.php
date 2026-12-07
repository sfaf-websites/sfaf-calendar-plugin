<?php
/**
 * 3.146.0 IN A BROWSER: USERS & TEAMS, AND THE DELETED TAB.
 *
 *     php .claude/release-31460-live.php --run
 *     php .claude/release-31460-live.php --run --verbose   and print what was measured
 *
 * REAL: Users & Teams with a team of three (two of them team admins), the
 * Events page's Deleted tab seen by a team member, and a deleted event
 * opened, rendered through wp-kit.php with the real portal.css and portal.js,
 * in Chrome at 1280px, 430px and 390px.
 *
 *   Calendar users (item 3): shut on arrival, its cards not drawn; pressing
 *   its head opens it and says so (aria-expanded) (PLANT U)
 *   Team admin (item 2): the heading sits centred over the boxes; each box is
 *   after the name and before the x on the same line; pressing the box ticks
 *   it and leaves the membership alone; pressing the x unticks the membership
 *   and leaves the box alone; two boxes start ticked (PLANT T)
 *   Deleted (item 1): the Deleted tab is current, its table shows title, who
 *   and when; Restore only on the event the viewer has; nothing scrolls
 *   sideways; the deleted event shows its facts and Restore as a draft on
 *   screen (PLANT D)
 *
 * PLANT in plant-31460.php.
 */

function wp_trash_post( $id ) {
    $p = get_post( $id );
    if ( ! $p ) { return false; }
    update_post_meta( $id, '_wp_trash_meta_time', time() - 3 * DAY_IN_SECONDS );
    kit_write_post( array( 'ID' => (int) $id, 'post_status' => 'trash' ) );
    SFAF_Deleted::record( $id );
    return $p;
}
require __DIR__ . '/wp-kit.php';
if ( ! function_exists( 'wpautop' ) ) { function wpautop( $s ) { return $s; } }
if ( ! function_exists( 'get_post_stati' ) ) { function get_post_stati( $a = array() ) { return array( 'publish' => 1, 'draft' => 1, 'pending' => 1, 'future' => 1, 'private' => 1, 'trash' => 1 ); } }
$args = array_slice( $argv, 1 );

$fails = array();
function rl( $ok, $why ) { global $fails; if ( ! $ok ) { $fails[] = $why; } }
function rl_cap( $fn ) {
    $d = ob_get_level(); ob_start();
    try { $fn(); } catch ( Throwable $t ) { while ( ob_get_level() > $d ) { ob_end_clean(); } return 'THREW ' . $t->getMessage() . ' at ' . basename( $t->getFile() ) . ':' . $t->getLine(); }
    $h = ''; while ( ob_get_level() > $d ) { $h = ob_get_clean() . $h; } return $h;
}
$portal = ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor();
$me = new WP_User();
$GLOBALS['kit_users'] = array( $me );
$GLOBALS['kit_umeta'][ $me->ID ]['_uc_calendar_role'] = 'admin';
foreach ( array( 21 => array( 'Ana Ruiz', 'editor' ), 22 => array( 'Ben Young', 'contributor' ), 23 => array( 'Maria Lopez', 'editor' ) ) as $uid => $p ) {
    $u = new WP_User(); $u->ID = $uid; $u->display_name = $p[0]; $u->user_email = strtolower( strtok( $p[0], ' ' ) ) . '.longer-address@example.org'; $u->user_login = 'u' . $uid; $u->roles = array( 'subscriber' );
    $GLOBALS['kit_users'][] = $u;
    $GLOBALS['kit_umeta'][ $uid ]['_uc_calendar_role'] = $p[1];
}
$GLOBALS['kit_refused'] = array( 21, 22, 23 );
SFAF_Teams::save( '', 'Philanthropy', array( 21, 22, 23 ), null, array( 21, 22 ) );

$users = rl_cap( function () use ( $portal, $me ) { $_GET = array(); kit_call( 'SFAF_Portal', 'render_users', $portal, array( $me ) ); } );
rl( 0 !== strpos( $users, 'THREW' ), 'users: ' . substr( $users, 0, 200 ) );

$theirs = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => 'Philanthropy breakfast with a longer title than most', 'post_author' => 1 ) );
update_post_meta( $theirs, '_uc_event_date', date( 'Y-m-d', strtotime( '+9 days' ) ) );
update_post_meta( $theirs, '_uc_start_time', '08:30' );
update_post_meta( $theirs, '_uc_location', '1035 Market Street, San Francisco, CA 94103' );
SFAF_Access::set( $theirs, array( 'philanthropy' ), array() );
$other = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => 'Someone else\'s event', 'post_author' => 1 ) );
$GLOBALS['kit_user_id'] = 23;
wp_trash_post( $theirs );
$GLOBALS['kit_user_id'] = 1;
wp_trash_post( $other );
$GLOBALS['kit_query'] = function ( $a ) {
    if ( isset( $a['post_status'] ) && 'trash' === $a['post_status'] ) { return array( $GLOBALS['theirs'], $GLOBALS['other'] ); }
    return array();
};
$GLOBALS['theirs'] = $theirs; $GLOBALS['other'] = $other;
$maria = get_userdata( 23 );
$GLOBALS['kit_user_id'] = 23;
$deleted = rl_cap( function () use ( $portal, $maria ) { $_GET = array( 'view' => 'deleted' ); kit_call( 'SFAF_Portal', 'render_events', $portal, array( $maria ) ); } );
rl( 0 !== strpos( $deleted, 'THREW' ), 'deleted: ' . substr( $deleted, 0, 200 ) );
$dview = rl_cap( function () use ( $portal, $maria, $theirs ) { $_GET = array(); kit_call( 'SFAF_Portal', 'render_event_form', $portal, array( $maria, $theirs ) ); } );
rl( 0 !== strpos( $dview, 'THREW' ), 'deleted event: ' . substr( $dview, 0, 200 ) );

$probe = <<<'JS'
(function () {
var out = { errors: [] };
window.addEventListener('error', function (e) { out.errors.push(String(e.message)); });
function q(s, r) { return (r || document).querySelector(s); }
function qa(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
function text(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; }
function rect(el) { if (!el) { return null; } var r = el.getBoundingClientRect(); return { left: Math.round(r.left), right: Math.round(r.right), top: Math.round(r.top), bottom: Math.round(r.bottom), w: Math.round(r.width), h: Math.round(r.height) }; }
function shown(el) { return !!el && (el.checkVisibility ? el.checkVisibility() : el.getClientRects().length > 0); }
function finish() { out.pageWidth = document.documentElement.scrollWidth; out.vw = window.innerWidth; window.parent.postMessage(JSON.stringify(out), '*'); }
document.addEventListener('submit', function (e) { e.preventDefault(); }, true);
var P = window.RL_PAGE;
document.addEventListener('DOMContentLoaded', function () { setTimeout(function () {
  if (P.indexOf('users') === 0) {
    var fold = q('[data-uc-users-fold]'), sum = fold && q('summary', fold), card = fold && q('.uc-card', fold);
    out.fold = fold ? { open: fold.open, cardShown: shown(card), expanded: sum.getAttribute("aria-expanded"), tall: Math.round(fold.getBoundingClientRect().height - sum.getBoundingClientRect().height) } : null;
    if (sum) { sum.click(); }
    setTimeout(function () {
      out.foldAfter = fold ? { open: fold.open, cardShown: shown(card), expanded: sum.getAttribute('aria-expanded') } : null;
      var team = q('.uc-team-manage');
      if (team) { team.open = true; }
      var head = q('.uc-member-admin-head');
      out.head = rect(head);
      // 3.148.0: the heading's words, and whether they fit its column.
      out.headText = head ? head.textContent.trim() : '';
      out.headFits = head ? head.scrollWidth <= head.clientWidth + 1 : false;
      out.rows = qa('.uc-member-row').map(function (li) {
        var box = q('.uc-member-admin input', li), x = q('.uc-member-x', li), name = q('.uc-member-name', li), mem = q('.uc-member-in', li);
        return { box: rect(box), x: rect(x), name: rect(name), checked: box ? box.checked : null, member: mem ? mem.checked : null, li: rect(li) };
      });
      var li = qa('.uc-member-row')[2];
      if (li) {
        // What a press at the centre of the box and of the x actually lands on:
        // .click() from script ignores anything laid over them.
        li.scrollIntoView({ block: 'center' });
        var hit = function (el, sel) {
          if (!el) { return 'none'; }
          var b = el.getBoundingClientRect(), at = document.elementFromPoint(b.left + b.width / 2, b.top + b.height / 2);
          return at && at.closest(sel) ? 'ok' : (at ? (at.tagName + '.' + at.className) : 'nothing');
        };
        out.hitBox = hit(q('.uc-member-admin input', li), '.uc-member-admin');
        out.hitX = hit(q('.uc-member-x', li), '.uc-member-x');
        q('.uc-member-admin', li).click();
        out.afterBox = { admin: q('.uc-member-admin input', li).checked, member: q('.uc-member-in', li).checked };
        q('.uc-member-x', li).click();
        out.afterX = { admin: q('.uc-member-admin input', li).checked, member: q('.uc-member-in', li).checked, struck: getComputedStyle(q('.uc-member-body', li)).textDecorationLine };
      }
      finish();
    }, 150);
    return;
  }
  if (P.indexOf('deleted') === 0) {
    out.active = text(q('.uc-view-tab-active'));
    out.heads = qa('.uc-table-deleted thead th').map(text);
    out.rows = qa('.uc-table-deleted tbody tr').map(function (tr) { return { cells: qa('td', tr).map(text), restore: !!q('button', tr), link: !!q('a', tr), r: rect(tr) }; });
    out.table = rect(q('.uc-table-deleted'));
    finish(); return;
  }
  var btn = qa('button').filter(function (b) { return /Restore as a draft/.test(b.textContent); })[0];
  out.restore = rect(btn);
  out.facts = qa('.uc-deleted-facts dt').map(text);
  out.dd = qa('.uc-deleted-facts dd').map(text);
  finish();
}, 300); });
})();
JS;

function rl_page( $html, $probe, $name ) {
    $html = str_replace( 'id="uc-session-config"', 'id="uc-session-config-off"', $html );
    return str_replace( '</body>', '<script>window.RL_PAGE=' . json_encode( $name ) . ';' . $probe . '</script></body>', $html );
}
$pages = array();
foreach ( array( 'desktop' => 1280, 'phone430' => 430, 'phone' => 390 ) as $w => $px ) {
    $pages[ "users-$w" ]   = array( $px, rl_page( $users, $probe, "users-$w" ) );
    $pages[ "deleted-$w" ] = array( $px, rl_page( $deleted, $probe, "deleted-$w" ) );
    $pages[ "dview-$w" ]   = array( $px, rl_page( $dview, $probe, "dview-$w" ) );
}
$files = array();
foreach ( $pages as $name => $p ) {
    $inner = __DIR__ . '/release-31460-live-' . $name . '.html';
    file_put_contents( $inner, $p[1] );
    $files[ $name ] = __DIR__ . '/release-31460-live-' . $name . '-frame.html';
    file_put_contents( $files[ $name ], '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0">'
        . '<iframe src="' . basename( $inner ) . '" style="display:block;width:' . (int) $p[0] . 'px;height:1400px;border:0"></iframe>'
        . '<script>window.addEventListener("message",function(e){var p=document.createElement("pre");p.id="out";p.textContent=e.data;document.body.appendChild(p);});</script></body></html>' );
}
if ( ! in_array( '--run', $args, true ) ) { echo 'wrote ' . count( $files ) . " pages; --run drives them.\n"; exit( $fails ? 1 : 0 ); }
$chrome = getenv( 'SFAF_CHROME' ) ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if ( ! file_exists( $chrome ) ) { echo "Chrome not found at $chrome\n"; exit( 1 ); }

$g = array();
foreach ( $files as $name => $file ) {
    $dom = shell_exec( '"' . $chrome . '" --headless --disable-gpu --run-all-compositor-stages-before-draw --allow-file-access-from-files --window-size=1300,1500 --virtual-time-budget=20000 --dump-dom "file:///' . str_replace( '\\', '/', $file ) . '" 2>NUL' );
    if ( ! preg_match( '#<pre id="out">(.*?)</pre>#s', (string) $dom, $m ) ) { rl( false, "$name: Chrome returned no probe block" ); continue; }
    $g[ $name ] = json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true );
    if ( in_array( '--verbose', $args, true ) ) { echo $name . ': ' . json_encode( $g[ $name ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n"; }
}

$said = array();
foreach ( $g as $name => $r ) {
    rl( empty( $r['errors'] ), "$name: script errors " . json_encode( $r['errors'] ) );
    rl( $r['pageWidth'] <= $r['vw'], "$name: the page scrolls sideways, {$r['pageWidth']}px in {$r['vw']}px" );
    if ( 0 === strpos( $name, 'users-' ) ) {
        $f = $r['fold']; $a = $r['foldAfter'];
        rl( is_array( $f ) && false === $f['open'] && false === $f['cardShown'] && 0 === $f['tall'] && 'false' === $f['expanded'], "PLANT U: $name: Calendar users does not start folded: " . json_encode( $f ) );
        rl( is_array( $a ) && true === $a['open'] && true === $a['cardShown'] && 'true' === $a['expanded'], "PLANT U: $name: pressing its head does not open it: " . json_encode( $a ) );
        $rows = $r['rows']; $h = $r['head'];
        rl( 3 === count( $rows ) && is_array( $h ), "PLANT T: $name: no Team admin column: " . json_encode( array( $h, count( $rows ) ) ) );
        rl( 'Change notifications' === ( $r['headText'] ?? '' ) && true === ( $r['headFits'] ?? false ), "PLANT N: $name: the column heading is not Change notifications, or does not fit its column: " . json_encode( array( $r['headText'] ?? null, $r['headFits'] ?? null, $h ) ) );
        $ticked = 0;
        foreach ( $rows as $i => $row ) {
            if ( ! $row['box'] || ! $row['x'] ) { rl( false, "PLANT T: $name: row $i has no Team admin box or x" ); continue; }
            $hc = ( $h['left'] + $h['right'] ) / 2; $bc = ( $row['box']['left'] + $row['box']['right'] ) / 2;
            rl( abs( $hc - $bc ) <= 2, "PLANT T: $name: row $i's box is not under the heading: heading centre $hc, box centre $bc" );
            rl( $h['bottom'] <= $row['box']['top'], "PLANT T: $name: the heading is not over row $i's box" );
            rl( $row['box']['right'] < $row['x']['left'] && $row['box']['left'] > $row['name']['left'], "PLANT T: $name: row $i's box is not between the name and the x: " . json_encode( $row ) );
            $bm = ( $row['box']['top'] + $row['box']['bottom'] ) / 2; $xm = ( $row['x']['top'] + $row['x']['bottom'] ) / 2;
            rl( abs( $bm - $xm ) <= 3, "PLANT T: $name: row $i's box and x are not on one line: $bm, $xm" );
            if ( $row['checked'] ) { $ticked++; }
        }
        rl( 2 === $ticked, "PLANT T: $name: $ticked boxes start ticked, not 2" );
        rl( isset( $r['hitBox'] ) && 'ok' === $r['hitBox'], "PLANT T: $name: a press on the Team admin box lands on " . json_encode( $r['hitBox'] ?? null ) );
        rl( isset( $r['hitX'] ) && 'ok' === $r['hitX'], "PLANT T: $name: a press on the x lands on " . json_encode( $r['hitX'] ?? null ) );
        rl( isset( $r['afterBox'] ) && true === $r['afterBox']['admin'] && true === $r['afterBox']['member'], "PLANT T: $name: pressing the box did not tick it alone: " . json_encode( $r['afterBox'] ?? null ) );
        rl( isset( $r['afterX'] ) && true === $r['afterX']['admin'] && false === $r['afterX']['member'] && 'line-through' === $r['afterX']['struck'], "PLANT T: $name: pressing the x did not untick the membership alone: " . json_encode( $r['afterX'] ?? null ) );
        if ( $rows && $h ) { $said[] = sprintf( '%s: folded, opens on its head; Team admin over the boxes at %dpx, box %d to %d before the x at %d', $name, ( $h['left'] + $h['right'] ) / 2, $rows[0]['box']['left'], $rows[0]['box']['right'], $rows[0]['x']['left'] ); }
        continue;
    }
    if ( 0 === strpos( $name, 'deleted-' ) ) {
        rl( 'Deleted' === $r['active'], "PLANT D: $name: the Deleted tab is not current: " . $r['active'] );
        $rows = $r['rows'];
        rl( 2 === count( $rows ), "PLANT D: $name: " . count( $rows ) . ' deleted rows, not 2' );
        $mine = $rows ? $rows[0] : null; $not = isset( $rows[1] ) ? $rows[1] : null;
        rl( $mine && false !== strpos( $mine['cells'][0], 'Philanthropy breakfast' ) && false !== strpos( $mine['cells'][1], 'Maria Lopez' ) && '' !== $mine['cells'][2] && $mine['restore'] && $mine['link'], "PLANT D: $name: the event Maria has: " . json_encode( $mine ) );
        rl( $not && false !== strpos( $not['cells'][1], 'Admin' ) && ! $not['restore'] && ! $not['link'], "PLANT D: $name: the event Maria does not have: " . json_encode( $not ) );
        if ( $mine ) { $said[] = "$name: " . implode( ' | ', $mine['cells'] ); }
        continue;
    }
    if ( 0 === strpos( $name, 'dview-' ) ) {
        $b = $r['restore'];
        rl( is_array( $b ) && $b['right'] <= $r['vw'] && $b['left'] >= 0 && $b['w'] > 0, "PLANT D: $name: Restore as a draft is not on screen: " . json_encode( $b ) );
        rl( array( 'Date', 'Time', 'Location', 'Deleted by', 'Deleted', 'Removed for good' ) === $r['facts'], "PLANT D: $name: the deleted event's facts: " . json_encode( $r['facts'] ) );
        if ( $b ) { $said[] = "$name: " . implode( ', ', $r['facts'] ) . "; Restore as a draft at {$b['left']} to {$b['right']}"; }
    }
}

echo "\n3.146.0: Users & Teams and the Deleted tab, in Chrome\n" . str_repeat( '=', 72 ) . "\n";
foreach ( $said as $s ) { echo "  $s\n"; }
if ( $fails ) { echo count( $fails ) . " problem(s):\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo "Calendar users starts folded and opens; the Team admin column lines up and each box works alone; the Deleted tab and a deleted event, at 1280px, 430px and 390px.\n";
exit( 0 );
