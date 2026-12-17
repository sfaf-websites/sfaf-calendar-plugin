<?php
/**
 * 3.153.0 IN A BROWSER: THE ANALYTICS PAGE AND A TEAM'S ORGANIZERS.
 *
 *     php .claude/release-31530-live.php --run
 *     php .claude/release-31530-live.php --run --verbose   and print what was measured
 *
 * REAL: render_analytics() and render_users() through wp-kit.php, with the
 * real portal.css and portal.js, in Chrome at 1280, 430 and 390px.
 *
 *   A  Analytics, with a list open and filtered: no script error and no
 *      sideways scroll. Its look is 3.154.0's, read in release-31540-live.php.
 *   B  a team's organizers: every box and Save organizers on screen inside
 *      the open team
 *
 * Every page: no script error and no sideways scroll. PLANT in plant-31530.php.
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
foreach ( array( 11 => 'Ana', 12 => 'Ben' ) as $uid => $n ) {
    $u = new WP_User(); $u->ID = $uid; $u->display_name = $n; $u->user_email = strtolower( $n ) . '@sfaf.org'; $u->roles = array( 'subscriber' );
    $GLOBALS['kit_users'][] = $u;
    $GLOBALS['kit_umeta'][ $uid ]['_uc_calendar_role'] = 'contributor';
}
$GLOBALS['kit_refused'] = array( 11, 12 );
$GLOBALS['kit_more_terms'] = array( 13 => 'Community Health and Prevention Programs', 14 => 'Housing' );
SFAF_Teams::save( '', 'Ops', array( 11, 12 ), null, array( 11 ) );
foreach ( array( array( 'Coffee social', -3, 11, 40 ), array( 'Studio night', -40, 12, 18 ), array( 'Talk', -70, 13, 7 ), array( 'Workshop with a long title that wraps on a phone', -100, 14, 25 ) ) as $e ) {
    $id = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => $e[0], 'post_author' => 1 ) );
    foreach ( array( '_uc_event_date' => date( 'Y-m-d', strtotime( $e[1] . ' days' ) ), '_uc_start_time' => '10:00', '_uc_end_time' => '11:00', '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => $e[3] ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
    wp_set_object_terms( $id, array( $e[2] ), 'uc_organizer' );
    wp_set_object_terms( $id, array( 11 ), 'uc_series' );
    SFAF_Access::set( $id, array( 'ops' ), array() );
}
/* One event checked in by name, so updates chosen and how people came draw bars. */
$ci = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => 'Checked in', 'post_author' => 1 ) );
foreach ( array( '_uc_event_date' => date( 'Y-m-d', strtotime( '-5 days' ) ), '_uc_start_time' => '10:00', '_uc_end_time' => '11:00', '_uc_rsvp_enabled' => '1', SFAF_Checkin::MODE_META => 'name' ) as $k => $v ) { update_post_meta( $ci, $k, $v ); }
wp_set_object_terms( $ci, array( 11 ), 'uc_organizer' );
wp_set_object_terms( $ci, array( 11 ), 'uc_series' );
$GLOBALS['rsvps'] = array( $ci => array(
    array( 'id' => 1, 'event_id' => $ci, 'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.org', 'phone' => '', 'status' => 'confirmed', 'walk_in' => 0, 'checked_in_at' => '2026-01-01 10:00:00', 'text_channel' => '' ),
    array( 'id' => 2, 'event_id' => $ci, 'first_name' => 'C', 'last_name' => 'D', 'email' => '', 'phone' => '4155550100', 'status' => 'confirmed', 'walk_in' => 0, 'checked_in_at' => '', 'text_channel' => 'sms' ),
    array( 'id' => 3, 'event_id' => $ci, 'first_name' => 'E', 'last_name' => 'F', 'email' => '', 'phone' => '', 'status' => 'confirmed', 'walk_in' => 1, 'checked_in_at' => '2026-01-01 10:00:00', 'text_channel' => '' ),
) );
$GLOBALS['kit_db'] = function ( $method, $sql ) {
    if ( false === strpos( $sql, 'uc_rsvps' ) || ! preg_match( '/event_id = (\d+)/', $sql, $m ) ) { return 'get_results' === $method ? array() : null; }
    $rows = isset( $GLOBALS['rsvps'][ (int) $m[1] ] ) ? $GLOBALS['rsvps'][ (int) $m[1] ] : array();
    if ( 'get_var' === $method ) { return preg_match( '/COUNT\(\*\)/', $sql ) ? count( array_filter( $rows, function ( $r ) { return 'confirmed' === $r['status']; } ) ) : null; }
    return 'get_results' === $method ? array_map( function ( $r ) { return (object) $r; }, $rows ) : null;
};
$portal = ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor();
$range  = array( 'range' => 'this_fy' );
$an     = rl_cap( function () use ( $portal, $me, $range ) { $_GET = $range + array( 'list' => 'held' ); kit_call( 'SFAF_Portal', 'render_analytics', $portal, array( $me ) ); } );
$anf    = rl_cap( function () use ( $portal, $me ) { $_GET = array( 'range' => 'this_fy', 'series' => '11', 'organizer' => '11' ); SFAF_Analytics::forget(); kit_call( 'SFAF_Portal', 'render_analytics', $portal, array( $me ) ); } );
$users  = rl_cap( function () use ( $portal, $me ) { $_GET = array(); kit_call( 'SFAF_Portal', 'render_users', $portal, array( $me ) ); } );
rl( false !== strpos( $an, 'data-uc-an-tiles' ) && false !== strpos( $anf, 'data-uc-an-chips' ), 'Analytics did not render: ' . substr( $an, 0, 300 ) );
rl( false !== strpos( $users, 'data-uc-team-organizers' ), 'Users & Teams did not render the organizers form: ' . substr( $users, 0, 300 ) );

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
function placed(el, outer) { if (!el) { return null; } var r = box(el); return { seen: seen(el), inBox: outer ? within(r, box(outer)) : true, onScreen: onScreen(r), w: Math.round(r.w), h: Math.round(r.h), l: Math.round(r.l), r: Math.round(r.r), t: Math.round(r.t) }; }
function overlap(a, b) { return !(a.r <= b.l + 0.5 || b.r <= a.l + 0.5 || a.b <= b.t + 0.5 || b.b <= a.t + 0.5); }
function finish() { out.pageWidth = document.documentElement.scrollWidth; out.vw = document.documentElement.clientWidth; window.parent.postMessage(JSON.stringify(out), '*'); }
window.addEventListener('load', function () { setTimeout(function () {
  if (window.RL_PAGE.indexOf('users') === 0) {
    qa('details').forEach(function (d) { d.open = true; });
    var row = q('form[data-uc-team-organizers]') ? q('form[data-uc-team-organizers]').closest('.uc-team-row') : null;
    out.boxes = qa('form[data-uc-team-organizers] input[type="checkbox"]').map(function (b) { return placed(b, row); });
    out.words = qa('form[data-uc-team-organizers] .uc-check span').map(function (b) { return placed(b, row); });
    out.save = placed(q('form[data-uc-team-organizers] button[type="submit"]'), row);
    out.saveColor = q('form[data-uc-team-organizers] button[type="submit"]') ? getComputedStyle(q('form[data-uc-team-organizers] button[type="submit"]')).backgroundColor : '';
    return finish();
  }
  // Analytics' look is 3.154.0's, measured in release-31540-live.php; here, that it loads clean and fits.
  finish();
}, 500); });
})();
JS;

function rl_page( $html, $probe, $name ) {
    $html = str_replace( 'id="uc-session-config"', 'id="uc-session-config-off"', $html );
    return str_replace( '</body>', '<script>window.RL_PAGE=' . json_encode( $name ) . ';' . $probe . '</script></body>', $html );
}
$pages = array();
foreach ( array( 1280, 430, 390 ) as $w ) {
    $pages[ "analytics-$w" ] = array( $w, rl_page( $an, $probe, "analytics-$w" ), 4200 );
    $pages[ "filtered-$w" ]  = array( $w, rl_page( $anf, $probe, "filtered-$w" ), 4200 );
    $pages[ "users-$w" ]     = array( $w, rl_page( $users, $probe, "users-$w" ), 2400 );
}
$files = array();
foreach ( $pages as $name => $p ) {
    $inner = __DIR__ . '/release-31530-live-' . $name . '.html';
    file_put_contents( $inner, $p[1] );
    $files[ $name ] = __DIR__ . '/release-31530-live-' . $name . '-frame.html';
    file_put_contents( $files[ $name ], '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0">'
        . '<iframe src="' . basename( $inner ) . '" style="display:block;width:' . (int) $p[0] . 'px;height:' . (int) $p[2] . 'px;border:0"></iframe>'
        . '<script>window.addEventListener("message",function(e){var p=document.createElement("pre");p.id="out";p.textContent=e.data;document.body.appendChild(p);});</script></body></html>' );
}
if ( ! in_array( '--run', array_slice( $argv, 1 ), true ) ) { echo 'wrote ' . count( $files ) . " pages; --run drives them.\n"; exit( $fails ? 1 : 0 ); }
$chrome = getenv( 'SFAF_CHROME' ) ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if ( ! file_exists( $chrome ) ) { echo "Chrome not found at $chrome\n"; exit( 1 ); }

function rl_ok( $c ) { return $c && $c['seen'] && $c['inBox'] && $c['onScreen']; }
function rl_all( $list ) { foreach ( (array) $list as $c ) { if ( ! rl_ok( $c ) ) { return false; } } return count( (array) $list ) > 0; }
foreach ( $files as $name => $file ) {
    $w   = $pages[ $name ][0];
    $dom = shell_exec( '"' . $chrome . '" --headless --disable-gpu --run-all-compositor-stages-before-draw --allow-file-access-from-files --window-size=1300,4300 --virtual-time-budget=15000 --dump-dom "file:///' . str_replace( '\\', '/', $file ) . '" 2>NUL' );
    if ( ! preg_match( '#<pre id="out">(.*?)</pre>#s', (string) $dom, $m ) ) { rl( false, "$name: Chrome returned no probe block" ); continue; }
    $r = json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true );
    if ( in_array( '--verbose', $argv, true ) ) { echo $name . ': ' . json_encode( $r, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n"; }
    rl( empty( $r['errors'] ), "$name threw: " . implode( '; ', (array) $r['errors'] ) );
    rl( (int) $r['pageWidth'] <= $w, "PLANT A: $name: the page scrolls sideways, " . $r['pageWidth'] . "px in $w" );

    if ( 0 === strpos( $name, 'users' ) ) {
        rl( rl_all( $r['boxes'] ) && rl_all( $r['words'] ) && rl_ok( $r['save'] ), "PLANT B: $name: the team's organizers are not all on screen inside the team: " . json_encode( array( $r['boxes'], $r['save'] ) ) );
        rl( count( $r['boxes'] ) >= 4, "$name: the organizers were not all found" );
        rl( 'rgb(21, 128, 61)' === $r['saveColor'], "$name: Save organizers is " . $r['saveColor'] );
        continue;
    }
}

echo "\n3.153.0 in a browser: the Analytics page, a team's organizers\n" . str_repeat( '=', 72 ) . "\n";
if ( $fails ) { echo count( $fails ) . " FAILURE(S):\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo count( $files ) . " pages: Analytics with a list open, Analytics filtered, and Users & Teams at 1280, 430 and 390px.\n";
exit( 0 );
