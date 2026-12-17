<?php
/**
 * 3.153.0 IN CALADMIN'S OWN MARKUP: THE ANALYTICS PAGE AND A TEAM'S
 * ORGANIZERS.
 *
 *     php .claude/release-31530-editor-test.php
 *
 * The real render_analytics(), render_users() and dispatch_post() on
 * wp-kit.php, and handle()'s routes read from the source.
 *
 *   A  the page, in 3.154.0's markup: Analytics in the sidebar and Reports
 *      gone; Save view as PDF green, last in the controls, beside Download
 *      CSV and an Include event list tick left off, the CSV carrying the view;
 *      the dates a GET to the page; the filters as chips that each remove
 *      themselves, and Clear filters; the headline numbers, each a link to its
 *      events; the bar charts, the table, the eight gaps; a list opened by the
 *      address; the report the report style's, no caladmin section inside it
 *   R  the routes: /reports and its export go to Analytics; the export asks
 *      for calendar access and its nonce
 *   B  a team's organizers on Users & Teams: a form of its own posting
 *      save_team, every organizer offered; never saved, the suggestion ticked
 *      and said to be one, and nothing stored by showing it; saved, what was
 *      saved; posting it stores the organizers and keeps the members
 *
 * PLANT A, R and B in plant-31530.php.
 */

require __DIR__ . '/wp-kit.php';

$fails = array();
$count = 0;
function t( $label, $got, $want ) {
    global $fails, $count;
    $count++;
    if ( $got !== $want ) { $fails[] = $label . ': got ' . var_export( $got, true ) . ', wanted ' . var_export( $want, true ); }
}
function cap( $fn ) {
    $d = ob_get_level(); ob_start();
    try { $fn(); } catch ( Throwable $t ) { while ( ob_get_level() > $d ) { ob_end_clean(); } return 'THREW ' . get_class( $t ) . ' ' . $t->getMessage() . ' at ' . basename( $t->getFile() ) . ':' . $t->getLine(); }
    $h = ''; while ( ob_get_level() > $d ) { $h = ob_get_clean() . $h; } return $h;
}
function dom( $html ) {
    $doc = new DOMDocument();
    libxml_use_internal_errors( true );
    $doc->loadHTML( '<?xml encoding="utf-8"?>' . $html );
    libxml_clear_errors();
    return new DOMXPath( $doc );
}
function q( $a ) {
    $status = isset( $a['post_status'] ) ? (array) $a['post_status'] : array( 'publish' );
    $type   = isset( $a['post_type'] ) ? (array) $a['post_type'] : array( 'uc_event' );
    $out    = array();
    foreach ( $GLOBALS['kit_posts'] as $id => $p ) {
        if ( in_array( $p->post_type, $type, true ) && ( in_array( 'any', $status, true ) || in_array( $p->post_status, $status, true ) ) ) {
            $out[] = ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? (int) $id : $p;
        }
    }
    return $out;
}
$portal = ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor();
$root   = dirname( __DIR__ );

kit_reset();
$GLOBALS['kit_query'] = 'q';
$GLOBALS['kit_get_posts'] = 'q';
$GLOBALS['kit_redirect_throws'] = true;
$GLOBALS['kit_users'] = array(); $GLOBALS['kit_umeta'] = array();
$admin = new WP_User(); $admin->ID = 1; $admin->display_name = 'Admin';
$GLOBALS['kit_users'][] = $admin;
foreach ( array( 11 => 'Ana', 12 => 'Ben' ) as $uid => $n ) {
    $u = new WP_User(); $u->ID = $uid; $u->display_name = $n; $u->user_email = strtolower( $n ) . '@sfaf.org'; $u->roles = array( 'subscriber' );
    $GLOBALS['kit_users'][] = $u;
    $GLOBALS['kit_umeta'][ $uid ]['_uc_calendar_role'] = 'contributor';
}
$GLOBALS['kit_refused'] = array( 11, 12 );
function ev( $title, $days, $org ) {
    $id = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => $title, 'post_author' => 1 ) );
    foreach ( array( '_uc_event_date' => date( 'Y-m-d', strtotime( $days . ' days' ) ), '_uc_start_time' => '10:00', '_uc_end_time' => '11:00', '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => 6 ) as $k => $v ) {
        update_post_meta( $id, $k, $v );
    }
    wp_set_object_terms( $id, array( $org ), 'uc_organizer' );
    return $id;
}
SFAF_Teams::save( '', 'Ops', array( 11, 12 ), null, array( 11 ) );
$e1 = ev( 'Coffee social', -3, 11 );
SFAF_Access::set( $e1, array( 'ops' ), array() );
$e2 = ev( 'Studio night', -4, 12 );

function page( $get ) {
    global $portal;
    $_GET = $get;
    $GLOBALS['kit_user_id'] = 1;
    SFAF_Analytics::forget();
    return cap( function () use ( $portal ) { kit_call( 'SFAF_Portal', 'render_analytics', $portal, array( get_userdata( 1 ) ) ); } );
}

/* ======================================================================== A */
/* The markup is 3.154.0's report (release-31540-test and -live read the rest of it); what 3.153.0 promised is still here. */
$html = page( array() );
$x    = dom( $html );
t( 'A: the page renders', 0 === strpos( $html, 'THREW' ) ? $html : 'ok', 'ok' );
t( 'PLANT A.1: Analytics in the sidebar, and no Reports', array( $x->query( '//aside[contains(@class,"uc-portal-sidebar")]//a[contains(@href,"/analytics")]' )->length, $x->query( '//aside[contains(@class,"uc-portal-sidebar")]//a[contains(@href,"/reports")]' )->length ), array( 1, 0 ) );
$save = $x->query( '//div[@class="sfaf-cal-report-print"]/form[@data-uc-an-save]' );
t( 'A: the CSV form sits in the controls, a GET to the export, with its nonce', $save->length ? array( strtolower( $save->item( 0 )->getAttribute( 'method' ) ), (bool) preg_match( '#/analytics/export$#', $save->item( 0 )->getAttribute( 'action' ) ), $x->query( '//form[@data-uc-an-save]/input[@name="_wpnonce"]' )->length ) : array(), array( 'get', true, 1 ) );
t( 'PLANT A.2: Save view as PDF is the green button, last in the row, beside Download CSV', array(
    $x->query( '//div[@class="sfaf-cal-report-print"]/*[last()][self::button][@type="button"][@data-sfaf-cal-print][contains(concat(" ",@class," ")," uc-btn-primary ")]' )->length,
    trim( $x->query( '//button[@data-sfaf-cal-print]' )->item( 0 )->textContent ),
    $x->query( '//form[@data-uc-an-save]/button[@name="format"][@value="csv"]' )->length,
    $x->query( '//form[@data-uc-an-save]/button[@value="pdf"]' )->length,
), array( 1, 'Save view as PDF', 1, 0 ) );
t( 'PLANT A.3: Include event list, left off', array( $x->query( '//form[@data-uc-an-save]//input[@type="checkbox"][@name="events"][@value="1"]' )->length, $x->query( '//form[@data-uc-an-save]//input[@name="events"][@checked]' )->length ), array( 1, 0 ) );
$ctl = $x->query( '//form[contains(@class,"sfaf-cal-report-dates")]' );
t( 'A: the dates are a GET to the page', $ctl->length ? array( strtolower( $ctl->item( 0 )->getAttribute( 'method' ) ), (bool) preg_match( '#/analytics$#', $ctl->item( 0 )->getAttribute( 'action' ) ), $x->query( '//form[contains(@class,"sfaf-cal-report-dates")]/input[@name="range"][@value="custom"]' )->length ) : array(), array( 'get', true, 1 ) );
$opts = array();
foreach ( $x->query( '//nav[contains(@class,"sfaf-cal-report-presets")][@aria-label="Dates"]/a' ) as $o ) { $opts[] = trim( $o->textContent ); }
t( 'PLANT A.4: This month, This FY or Last FY, This FY first chosen, or dates', array( $opts, trim( $x->query( '//nav[@aria-label="Dates"]/a[@aria-current="page"]' )->item( 0 )->textContent ) ), array( array( 'This month', 'This FY', 'Last FY' ), 'This FY' ) );
t( 'A: From, To, and organizer, series and category', array( $x->query( '//input[@type="date"][@name="from"]' )->length, $x->query( '//input[@type="date"][@name="to"]' )->length, $x->query( '//select[@name="organizer[]"]' )->length, $x->query( '//select[@name="series[]"]' )->length, $x->query( '//select[@name="category[]"]' )->length ), array( 1, 1, 1, 1, 1 ) );
t( 'A: no chips with no filter', $x->query( '//*[@data-uc-an-chips]' )->length, 0 );
$tiles = $x->query( '//div[@data-uc-an-tiles]//a[contains(@class,"sfaf-cal-r-primary-l") or contains(@class,"sfaf-cal-r-kpi-l")]' );
$links = 0;
foreach ( $tiles as $a ) { if ( false !== strpos( $a->getAttribute( 'href' ), 'list=' ) && '#sfaf-cal-list' === substr( $a->getAttribute( 'href' ), -14 ) ) { $links++; } }
t( 'PLANT A.5: the lead number and three beside it, each a link to its events', array( $tiles->length, $links ), array( 4, 4 ) );
t( 'A: This FY shows the change on last FY', $x->query( '//div[@data-uc-an-tiles]//span[contains(@class,"sfaf-cal-r-kpi-sub")][normalize-space()]' )->length, 3 );
t( 'A: four bar charts', $x->query( '//*[@data-uc-an-chart]' )->length, 4 );
t( 'A: an organizer bar is a link that filters to it', $x->query( '//*[@data-uc-an-chart="group"]//a[contains(@href,"organizer=11")]' )->length, 1 );
t( 'PLANT A.6: eight gaps', $x->query( '//li[@data-uc-an-gap]' )->length, 8 );
t( 'A: the table by organizer, each row a filter and its count a list', array( $x->query( '//section[@id="uc-an-table"]//tbody/tr' )->length, $x->query( '//section[@id="uc-an-table"]//tbody/tr/*[1]/a[contains(@href,"organizer=")]' )->length ), array( 2, 2 ) );
t( 'A: the report is the report style\'s, with no caladmin section or card inside it', array( $x->query( '//article[@data-sfaf-cal-report]' )->length, $x->query( '//article[@data-sfaf-cal-report]//*[contains(concat(" ",@class," ")," uc-section ") or contains(concat(" ",@class," ")," uc-card ")]' )->length ), array( 1, 0 ) );
t( 'A: no list until one is asked for', $x->query( '//*[@id="sfaf-cal-list"]' )->length, 0 );

$html = page( array( 'organizer' => '11', 'list' => 'held' ) );
$x    = dom( $html );
$chip = $x->query( '//*[@data-uc-an-chips]/li[@data-sfaf-cal-chip]' );
$xhref = $chip->length ? $x->query( './/a[@class="sfaf-cal-chip-x"]', $chip->item( 0 ) )->item( 0 )->getAttribute( 'href' ) : '';
t( 'PLANT A.7: a filter shows as a chip that removes it, with Clear filters', array( $chip->length, $chip->length ? trim( $chip->item( 0 )->firstChild->textContent ) : '', false === strpos( $xhref, 'organizer' ) && false !== strpos( $xhref, 'range=this_fy' ), $x->query( '//*[@data-uc-an-chips]/li[@class="sfaf-cal-filters-clear"]/a' )->length ), array( 1, 'Organizer: Alpha', true, 1 ) );
t( 'A: the CSV form carries the view', array( $x->query( '//form[@data-uc-an-save]/input[@name="organizer"][@value="11"]' )->length, $x->query( '//form[@data-uc-an-save]/input[@name="range"][@value="this_fy"]' )->length, $x->query( '//form[@data-uc-an-save]/input[@name="list"]' )->length ), array( 1, 1, 0 ) );
t( 'A: an organizer chosen keeps a row for it; series once series are chosen', array( trim( $x->query( '//*[@data-uc-an-chart="group"]/h3' )->item( 0 )->textContent ), trim( dom( page( array( 'series' => '11' ) ) )->query( '//*[@data-uc-an-chart="group"]/h3' )->item( 0 )->textContent ) ), array( 'Attendance by organizer', 'Attendance by series' ) );
$list = $x->query( '//section[@id="sfaf-cal-list"][@data-uc-an-list="held"]' );
t( 'PLANT A.8: the list the address asks for, each event linked to Edit event', array( $list->length, $x->query( '//section[@id="sfaf-cal-list"]//tbody/tr' )->length, $x->query( '//section[@id="sfaf-cal-list"]//tbody/tr/*[2]/a[contains(@href,"events/edit/' . $e1 . '")]' )->length ), array( 1, 1, 1 ) );
$bad = dom( page( array( 'range' => 'custom', 'from' => '2026-05-01', 'to' => '2026-04-01' ) ) );
t( 'A: a From after To says so', trim( $bad->query( '//div[contains(@class,"uc-flash-error")]' )->item( 0 )->textContent ), 'Choose a From date on or before the To date. This FY is shown.' );

/* ======================================================================== R */
$src = file_get_contents( $root . '/includes/class-sfaf-portal.php' );
t( 'PLANT R.1: /reports, and its export, go to Analytics', (bool) preg_match( "/if \\( isset\\( \\\$segments\\[0\\] \\) && 'reports' === \\\$segments\\[0\\] \\) \\{\\s*wp_safe_redirect\\( \\\$this->url\\( 'analytics' \\), 301 \\);\\s*exit;/", $src ), true );
t( 'A: the page is routed', false !== strpos( $src, "case 'analytics':  \$this->render_analytics( \$user ); break;" ), true );
preg_match( '/private function export_analytics\(\) \{(.*?)\n    \}\n/s', $src, $ex );
t( 'PLANT R.2: the export asks for its nonce and calendar access first', array(
    isset( $ex[1] ) && false !== strpos( $ex[1], "wp_verify_nonce( \$nonce, 'uc_portal_analytics' )" ),
    isset( $ex[1] ) && (bool) preg_match( "/if \\( ! self::get_role\\( \\\$user->ID \\) \\) \\{\\s*wp_die\\( 'Denied' \\);/", $ex[1] ),
    isset( $ex[1] ) && strpos( $ex[1], 'get_role' ) < strpos( $ex[1], 'SFAF_Analytics::data' ),
), array( true, true, true ) );
t( 'R: and the page\'s form names the same nonce', false !== strpos( $src, "wp_create_nonce( 'uc_portal_analytics' )" ), true );

/* ======================================================================== B */
function users_page() {
    global $portal;
    $_GET = array();
    $GLOBALS['kit_user_id'] = 1;
    return cap( function () use ( $portal ) { kit_call( 'SFAF_Portal', 'render_users', $portal, array( get_userdata( 1 ) ) ); } );
}
$html = users_page();
$x    = dom( $html );
t( 'B: Users & Teams renders', 0 === strpos( $html, 'THREW' ) ? $html : 'ok', 'ok' );
$f = $x->query( '//form[@data-uc-team-organizers="ops"]' );
t( 'PLANT B.1: a form of its own, posting save_team, every organizer offered', $f->length ? array(
    strtolower( $f->item( 0 )->getAttribute( 'method' ) ),
    $x->query( '//form[@data-uc-team-organizers="ops"]/input[@name="uc_action"][@value="save_team"]' )->length,
    $x->query( '//form[@data-uc-team-organizers="ops"]/input[@name="team_organizers_present"]' )->length,
    $x->query( '//form[@data-uc-team-organizers="ops"]//input[@name="team_organizers_offered[]"]' )->length,
    $x->query( '//form[@data-uc-team-organizers="ops"]//input[@name="team_users[]"]' )->length,
) : array(), array( 'post', 1, 1, 2, 0 ) );
$ticked = array();
foreach ( $x->query( '//form[@data-uc-team-organizers="ops"]//input[@name="team_organizers[]"][@checked]' ) as $i ) { $ticked[] = $i->getAttribute( 'value' ); }
t( 'PLANT B.2: never saved, the suggestion is ticked and said to be one', array( $ticked, $x->query( '//form[@data-uc-team-organizers="ops"]/p[@data-uc-organizers-suggested]' )->length ), array( array( '11' ), 1 ) );
t( 'PLANT B.3: and showing it stores nothing', array( SFAF_Teams::organizers( 'ops' ), SFAF_Teams::all()['ops']['organizers_saved'] ), array( array(), false ) );
t( 'B: its button saves only this', array( trim( $x->query( '//form[@data-uc-team-organizers="ops"]//button[@type="submit"]' )->item( 0 )->textContent ), $x->query( '//form[@data-uc-team-organizers="ops"]//button[contains(concat(" ",@class," ")," uc-btn-primary ")]' )->length ), array( 'Save organizers', 1 ) );

$_GET  = array();
$_POST = array( 'uc_action' => 'save_team', 'uc_nonce' => 'nonce', 'team_id' => 'ops', 'team_name' => 'Ops', 'team_organizers_present' => '1', 'team_organizers' => array( '12' ), 'team_organizers_offered' => array( '11', '12' ) );
$said = '';
try { kit_call( 'SFAF_Portal', 'dispatch_post', $portal, array( 'save_team' ) ); } catch ( KitRedirect $r ) { $said = $GLOBALS['kit_redirect']; } catch ( Throwable $t ) { $said = 'THREW ' . $t->getMessage(); }
t( 'PLANT B.4: posting it stores the organizers, and says so', array( SFAF_Teams::organizers( 'ops' ), false !== strpos( $said, 'msg=team_organizers_saved' ) ), array( array( 12 ), true ) );
t( 'PLANT B.5: and keeps the members and their admins', array( SFAF_Teams::get( 'ops' )['users'], SFAF_Teams::admins( 'ops' ) ), array( array( 11, 12 ), array( 11 ) ) );
$x = dom( users_page() );
$ticked = array();
foreach ( $x->query( '//form[@data-uc-team-organizers="ops"]//input[@name="team_organizers[]"][@checked]' ) as $i ) { $ticked[] = $i->getAttribute( 'value' ); }
t( 'B: saved, what was saved, and no suggestion', array( $ticked, $x->query( '//*[@data-uc-organizers-suggested]' )->length ), array( array( '12' ), 0 ) );

/* ======================================================================== */
if ( $fails ) {
    echo 'FAIL: ' . count( $fails ) . " of $count\n  " . implode( "\n  ", $fails ) . "\n";
    exit( 1 );
}
echo "OK: $count checks (the Analytics page, its routes, a team's organizers)\n";
