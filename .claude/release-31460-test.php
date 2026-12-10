<?php
/**
 * 3.146.0, WHAT A TEST CAN SETTLE WITHOUT A BROWSER.
 *
 *     php .claude/release-31460-test.php
 *
 * Through wp-kit.php and the real routes and renderers. The kit fires no
 * hooks, so this registers SFAF_Deleted and SFAF_Team_Alerts and fires their
 * hooks in the order WordPress does (t_trash(), t_untrash(), t_meta(),
 * t_title(), t_empty_trash()).
 *
 *   D   the Deleted tab: who and when recorded at deletion; every calendar
 *       user sees the list (title, who, when); only the gate opens or
 *       restores; a deleted event opens read only and cannot be saved onto;
 *       Restore brings it back as a draft; rejected submissions are not
 *       listed; 60 days for calendar events while the trash empties, other
 *       post types untouched
 *   T   team admins: stored on the team, members only, under $offered; the
 *       Team admin box sits before the x in each member row under a Team
 *       admin heading, not inside another label, more than one ticked
 *   A   the email: date or time, title, location, canceled, deleted,
 *       restored; who and before and after; the link; never to the person
 *       who made the change; one email per person; nothing for a new event,
 *       an unrelated field, nobody signed in, or a team admin the gate refuses
 *   U   Calendar users folds and starts folded; open after a user change
 *
 * PLANT D, T, A and U in plant-31460.php.
 */

/* WordPress's own trash and untrash, with their hooks, before the kit's. */
function wp_trash_post( $id ) {
    $p = get_post( $id );
    if ( ! $p || 'trash' === $p->post_status ) { return false; }
    t_fire( 'wp_trash_post', array( (int) $id, $p->post_status ) );
    $prev = $p->post_status;
    update_post_meta( $id, '_wp_trash_meta_status', $prev );
    update_post_meta( $id, '_wp_trash_meta_time', isset( $GLOBALS['t_now'] ) ? $GLOBALS['t_now'] : time() );
    kit_write_post( array( 'ID' => (int) $id, 'post_status' => 'trash' ) );
    t_fire( 'trashed_post', array( (int) $id, $prev ) );
    return $p;
}
function wp_untrash_post( $id ) {
    $p = get_post( $id );
    if ( ! $p || 'trash' !== $p->post_status ) { return false; }
    t_fire( 'untrash_post', array( (int) $id, 'publish' ) );
    delete_post_meta( $id, '_wp_trash_meta_status' );
    delete_post_meta( $id, '_wp_trash_meta_time' );
    t_fire( 'pre_post_update', array( (int) $id, array() ) );
    kit_write_post( array( 'ID' => (int) $id, 'post_status' => 'draft' ) );
    t_fire( 'untrashed_post', array( (int) $id, 'publish' ) );
    return get_post( $id );
}
function wp_delete_post( $id, $force = false ) {
    $p = get_post( $id );
    if ( ! $p ) { return false; }
    $check = t_filter( 'pre_delete_post', null, array( $p, $force ) );
    if ( null !== $check ) { return $check; }
    unset( $GLOBALS['kit_posts'][ (int) $id ], $GLOBALS['kit_meta'][ (int) $id ] );
    $GLOBALS['t_deleted'][] = (int) $id;
    return $p;
}
$GLOBALS['t_mail'] = array();
function wp_mail( $to, $s, $b, $h = '', $a = array() ) { $GLOBALS['t_mail'][] = array( 'to' => $to, 'subject' => $s, 'body' => $b ); return true; }

require __DIR__ . '/wp-kit.php';
if ( ! function_exists( 'wpautop' ) ) { function wpautop( $s ) { return $s; } }
if ( ! function_exists( 'wp_specialchars_decode' ) ) { function wp_specialchars_decode( $s, $q = ENT_NOQUOTES ) { return htmlspecialchars_decode( (string) $s, ENT_QUOTES ); } }
if ( ! function_exists( 'get_post_stati' ) ) { function get_post_stati( $a = array() ) { return array( 'publish' => 1, 'draft' => 1, 'pending' => 1, 'future' => 1, 'private' => 1, 'trash' => 1 ); } }

function t_fire( $hook, $args ) {
    foreach ( isset( $GLOBALS['kit_hooks'][ $hook ] ) ? $GLOBALS['kit_hooks'][ $hook ] : array() as $h ) {
        call_user_func_array( $h['cb'], array_slice( $args, 0, $h['n'] ) );
    }
}
function t_filter( $hook, $value, $args ) {
    foreach ( isset( $GLOBALS['kit_hooks'][ $hook ] ) ? $GLOBALS['kit_hooks'][ $hook ] : array() as $h ) {
        $value = call_user_func_array( $h['cb'], array_slice( array_merge( array( $value ), $args ), 0, $h['n'] ) );
    }
    return $value;
}
/* A meta write as WordPress makes it: the pre-write filter, then the write. */
function t_meta( $id, $k, $v ) {
    t_filter( 'update_post_metadata', null, array( $id, $k, $v, '' ) );
    update_post_meta( $id, $k, $v );
}
function t_title( $id, $title ) {
    t_fire( 'pre_post_update', array( $id, array() ) );
    kit_write_post( array( 'ID' => $id, 'post_title' => $title ) );
}
/* WordPress's daily job: begin, its own deletion of anything past the site's period (30 days unless it says otherwise), then ours. */
function t_empty_trash( $site_days = 30 ) {
    $ours = array( 'SFAF_Deleted', 'begin_emptying' );
    kit_run_hook( 'wp_scheduled_delete', $ours );
    $now = isset( $GLOBALS['t_now'] ) ? $GLOBALS['t_now'] : time();
    foreach ( array_keys( $GLOBALS['kit_posts'] ) as $id ) {
        $t = (int) get_post_meta( $id, '_wp_trash_meta_time', true );
        if ( 'trash' === get_post_status( $id ) && $t && $t < $now - $site_days * DAY_IN_SECONDS ) {
            wp_delete_post( $id );
        }
    }
    return kit_run_hook( 'wp_scheduled_delete', array( 'SFAF_Deleted', 'purge' ) );
}

$fails = array();
$ran   = 0;
function t( $label, $got, $want ) {
    global $fails, $ran;
    $ran++;
    if ( $got !== $want ) { $fails[] = $label . ': got ' . json_encode( $got ) . ', wanted ' . json_encode( $want ); }
}
function t_cap( $fn ) { ob_start(); try { $fn(); } catch ( Throwable $t ) { ob_end_clean(); return 'THREW ' . $t->getMessage() . ' at ' . basename( $t->getFile() ) . ':' . $t->getLine(); } return ob_get_clean(); }

function t_query( $a ) {
    $status = isset( $a['post_status'] ) ? (array) $a['post_status'] : array( 'publish' );
    $type   = isset( $a['post_type'] ) ? (array) $a['post_type'] : array( 'uc_event' );
    $out = array();
    foreach ( $GLOBALS['kit_posts'] as $id => $p ) {
        if ( ! in_array( $p->post_type, $type, true ) ) { continue; }
        if ( ! in_array( 'any', $status, true ) && ! in_array( $p->post_status, $status, true ) ) { continue; }
        $ok = true;
        foreach ( isset( $a['meta_query'] ) ? (array) $a['meta_query'] : array() as $c ) {
            if ( ! is_array( $c ) || empty( $c['key'] ) ) { continue; }
            $has = isset( $GLOBALS['kit_meta'][ $id ][ $c['key'] ] );
            $v   = (string) get_post_meta( $id, $c['key'], true );
            $cmp = isset( $c['compare'] ) ? $c['compare'] : '=';
            if ( 'NOT EXISTS' === $cmp && $has ) { $ok = false; }
            if ( 'EXISTS' === $cmp && ! $has ) { $ok = false; }
            if ( '=' === $cmp && $v !== (string) $c['value'] ) { $ok = false; }
            if ( '<' === $cmp && ! ( $has && (float) $v < (float) $c['value'] ) ) { $ok = false; }
        }
        if ( $ok ) { $out[] = $p; }
    }
    return ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? wp_list_pluck( $out, 'ID' ) : $out;
}
$GLOBALS['kit_query'] = 't_query'; $GLOBALS['kit_get_posts'] = 't_query';
$GLOBALS['kit_redirect_throws'] = true;
$portal = ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor();
SFAF_Deleted::register();
SFAF_Team_Alerts::register();

/* ---- People. 1 is a site admin; the rest hold no capability. ---------- */
$GLOBALS['kit_users'] = array(); $GLOBALS['kit_umeta'] = array();
$people = array(
    11 => array( 'Ana', 'contributor' ), 12 => array( 'Ben', 'editor' ), 13 => array( 'Maria', 'editor' ),
    14 => array( 'Cal', 'contributor' ), 15 => array( 'Dee', '' ), 16 => array( 'Eve', 'editor' ),
);
foreach ( $people as $uid => $p ) {
    $u = new WP_User(); $u->ID = $uid; $u->display_name = $p[0]; $u->user_email = strtolower( $p[0] ) . '@sfaf.org'; $u->roles = array( 'subscriber' );
    $GLOBALS['kit_users'][] = $u;
    if ( '' !== $p[1] ) { $GLOBALS['kit_umeta'][ $uid ]['_uc_calendar_role'] = $p[1]; }
}
$admin = new WP_User(); $admin->ID = 1; $admin->display_name = 'Admin';
array_unshift( $GLOBALS['kit_users'], $admin );
$GLOBALS['kit_refused'] = array_keys( $people );
function t_as( $uid ) { $GLOBALS['kit_user_id'] = $uid; return get_userdata( $uid ); }

/* ---- A team: Ana, Ben, Maria and Dee; Ana, Ben and Dee its admins. ---- */
$ops = SFAF_Teams::save( '', 'Ops', array( 11, 12, 13, 15 ), null, array( 11, 12, 15 ) );
t( 'T: the team saved', $ops, 'ops' );
t( 'T: its admins stored', SFAF_Teams::admins( 'ops' ), array( 11, 12, 15 ) );

function t_event( $title, $date = '' ) {
    $id = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => $title, 'post_author' => 1 ) );
    foreach ( array( '_uc_event_date' => '' !== $date ? $date : date( 'Y-m-d', strtotime( '+10 days' ) ), '_uc_start_time' => '18:00', '_uc_end_time' => '', '_uc_location' => '1035 Market Street' ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
    return $id;
}
$e1 = t_event( 'Support group' );
SFAF_Access::set( $e1, array( 'ops' ), array() );
$e2 = t_event( 'Coffee hour' );
SFAF_Access::set( $e2, array( 'ops' ), array() );
$loose = t_event( 'Not the team' );
SFAF_Team_Alerts::reset();
t( 'D: Maria, on the team, has the event', SFAF_Portal::user_can_edit_event( 13, $e1 ), true );
t( 'D: Cal, not on it, does not', SFAF_Portal::user_can_edit_event( 14, $e1 ), false );

/* ======================================================================== T */
// The membership form shows 11, 12, 13 and 15 and ticks 12 and 13 as admins.
SFAF_Teams::save( 'ops', 'Ops', array( 11, 12, 13, 15 ), array( 11, 12, 13, 15 ), array( 12, 13 ) );
t( 'T: the form speaks for the ids it showed', SFAF_Teams::admins( 'ops' ), array( 12, 13 ) );
// A form that showed only 12 keeps the admins it did not show.
SFAF_Teams::save( 'ops', 'Ops', array( 12 ), array( 12 ), array() );
t( 'T: admins outside the offered set are kept', SFAF_Teams::admins( 'ops' ), array( 13 ) );
// Rename: no members, no admins posted, nothing lost.
SFAF_Teams::save( 'ops', 'Ops', array(), array(), array() );
t( 'T: a rename keeps the admins', SFAF_Teams::admins( 'ops' ), array( 13 ) );
// Only a member is an admin.
SFAF_Teams::save( 'ops', 'Ops', array( 11, 12, 13, 15 ), array( 11, 12, 13, 15, 16 ), array( 11, 16 ) );
t( 'T: a ticked non-member is not an admin', SFAF_Teams::admins( 'ops' ), array( 11 ) );
SFAF_Teams::save( 'ops', 'Ops', array( 11, 12, 13, 15 ), array( 11, 12, 13, 15 ), array( 11, 12, 15 ) );
SFAF_Teams::set_for_user( 12, array() );
t( 'T: taken out of the team, no longer its admin', SFAF_Teams::admins( 'ops' ), array( 11, 15 ) );
SFAF_Teams::set_for_user( 12, array( 'ops' ) );
t( 'T: put back, not an admin again by itself', SFAF_Teams::admins( 'ops' ), array( 11, 15 ) );
SFAF_Teams::forget_user( 15 );
t( 'T: a user forgotten is no team admin', SFAF_Teams::admins( 'ops' ), array( 11 ) );
SFAF_Teams::save( 'ops', 'Ops', array( 11, 12, 13, 15 ), array( 11, 12, 13, 15 ), array( 11, 12, 15 ) );
t( 'T: back to Ana, Ben and Dee', SFAF_Teams::admins( 'ops' ), array( 11, 12, 15 ) );

// The route.
function t_post( $action, $fields ) {
    global $portal;
    $_GET  = array();
    $_POST = array_merge( array( 'uc_action' => $action, 'uc_nonce' => 'nonce' ), $fields );
    try { kit_call( 'SFAF_Portal', 'dispatch_post', $portal, array( $action ) ); }
    catch ( KitRedirect $r ) { return $r->getMessage(); }
    catch ( Throwable $t ) { return 'THREW ' . $t->getMessage(); }
    return '';
}
t_as( 1 );
$to = t_post( 'save_team', array( 'team_id' => 'ops', 'team_name' => 'Ops', 'team_users' => array( 11, 12, 13, 15 ), 'team_offered' => array( 11, 12, 13, 15 ), 'team_admins' => array( 12 ) ) );
t( 'T: save_team saved', false !== strpos( $to, 'team_saved' ), true );
t( 'T: save_team stores the ticked admins', SFAF_Teams::admins( 'ops' ), array( 12 ) );
t_post( 'save_team', array( 'team_id' => 'ops', 'team_name' => 'Ops', 'team_users' => array( 11, 12, 13, 15 ), 'team_offered' => array( 11, 12, 13, 15 ), 'team_admins' => array( 11, 12, 15 ) ) );
t( 'T: more than one admin', SFAF_Teams::admins( 'ops' ), array( 11, 12, 15 ) );

// The row.
$row = t_cap( function () use ( $portal ) { kit_call( 'SFAF_Portal', 'render_team_row', $portal, array( SFAF_Teams::get( 'ops' ), array() ) ); } );
t( 'T: the row rendered', 0 === strpos( $row, 'THREW' ), false );
t( 'T: a Team admin heading over the column, before the rows', false !== strpos( $row, '<span class="uc-member-admin-head">Change notifications</span>' ) && strpos( $row, 'uc-member-admin-head' ) < strpos( $row, 'class="uc-member-row"' ), true );
preg_match_all( '#<li class="uc-member-row">(.*?)</li>#s', $row, $rows );
t( 'T: four member rows', count( $rows[1] ), 4 );
$order_ok = $nest_ok = true; $ticked = 0;
foreach ( $rows[1] as $r ) {
    $a = strpos( $r, 'name="team_admins[]"' ); $x = strpos( $r, 'class="uc-member-x"' ); $n = strpos( $r, 'class="uc-member-name"' );
    if ( false === $a || false === $x || false === $n || ! ( $n < $a && $a < $x ) ) { $order_ok = false; }
    if ( preg_match( '#<label class="uc-member-chip"[^>]*>(?:(?!</label>).)*team_admins#s', $r ) ) { $nest_ok = false; }
    if ( preg_match( '#name="team_admins\[\]" value="\d+" checked#', $r ) ) { $ticked++; }
}
t( 'T: in each row the Team admin box comes after the name and just before the x', $order_ok, true );
t( 'T: the Team admin box is not inside the membership label', $nest_ok, true );
t( 'T: Ana, Ben and Dee ticked', $ticked, 3 );
t( 'T: the x still toggles membership', preg_match_all( '#<label class="uc-member-x" for="uc-member-ops-\d+"#', $row ), 4 );
t( 'T: each membership box is offered', substr_count( $row, 'name="team_offered[]"' ), 4 );
t( 'T: each Team admin box names itself', substr_count( $row, '>Change notifications: ' ), 4 );

/* ======================================================================== A */
$GLOBALS['t_mail'] = array();
SFAF_Team_Alerts::reset();
t_as( 13 );
t_meta( $e1, '_uc_start_time', '19:00' );
$sent = SFAF_Team_Alerts::flush();
$to   = wp_list_pluck( $sent, 'to' ); sort( $to );
t( 'A: a new time emails the team admins the gate admits', $to, array( 'ana@sfaf.org', 'ben@sfaf.org' ) );
t( 'A: it says what changed, before and after, and who', isset( $sent[0] ) && false !== strpos( $sent[0]['text'], 'Time changed from 6 pm to 7 pm by Maria.' ), true );
t( 'A: it links to the event', isset( $sent[0] ) && false !== strpos( $sent[0]['text'], 'events/edit/' . $e1 ) && false !== strpos( $sent[0]['html'], 'events/edit/' . $e1 ), true );
t( 'A: the subject names the event', isset( $sent[0] ) ? $sent[0]['subject'] : '', 'Event changed: Support group' );
// 3.148.0: the closing line names the team it came through.
t( 'A: it ends with why, in the text and the HTML (3.148.0)', isset( $sent[0] ) && false !== strpos( $sent[0]['text'], "You're getting this because you get change notifications for Ops." ) && false !== strpos( $sent[0]['html'], 'You&#039;re getting this because you get change notifications for Ops.' ), true );
t( 'A: it went through wp_mail', count( $GLOBALS['t_mail'] ), 2 );
t( 'A: Dee, a team admin with no calendar access, is not mailed', in_array( 'dee@sfaf.org', $to, true ), false );

// A team admin's own change.
SFAF_Team_Alerts::reset(); t_as( 12 );
t_meta( $e1, '_uc_event_date', date( 'Y-m-d', strtotime( '+11 days' ) ) );
$sent = SFAF_Team_Alerts::flush();
t( 'A: Ben is not told of his own change; Ana is', wp_list_pluck( $sent, 'to' ), array( 'ana@sfaf.org' ) );
t( 'A: a new date says so', isset( $sent[0] ) && 1 === preg_match( '#Date changed from .+ to .+ by Ben\.#', $sent[0]['text'] ), true );

// Title and location, one email.
SFAF_Team_Alerts::reset(); t_as( 13 );
t_title( $e1, 'Support group (evening)' );
t_meta( $e1, '_uc_location', '1 Main Street' );
$sent = SFAF_Team_Alerts::flush();
t( 'A: title and location, one email each person', count( $sent ), 2 );
t( 'A: the title, before and after', isset( $sent[0] ) && false !== strpos( $sent[0]['text'], 'Title changed from "Support group" to "Support group (evening)" by Maria.' ), true );
t( 'A: the location, before and after', isset( $sent[0] ) && false !== strpos( $sent[0]['text'], 'Location changed from 1035 Market Street to 1 Main Street by Maria.' ), true );

// Nothing told.
SFAF_Team_Alerts::reset(); t_as( 13 );
t_meta( $e1, '_uc_capacity', '40' );
t( 'A: an unrelated field sends nothing', SFAF_Team_Alerts::flush(), array() );
SFAF_Team_Alerts::reset(); t_as( 13 );
t_meta( $e1, '_uc_start_time', '19:00' );
t( 'A: a time saved unchanged sends nothing', SFAF_Team_Alerts::flush(), array() );
SFAF_Team_Alerts::reset(); t_as( 0 );
t_meta( $e1, '_uc_start_time', '20:00' );
t( 'A: nobody signed in, nothing sent', SFAF_Team_Alerts::flush(), array() );
t_as( 13 ); update_post_meta( $e1, '_uc_start_time', '19:00' );
SFAF_Team_Alerts::reset(); t_as( 13 );
$fresh = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'draft', 'post_title' => 'Brand new', 'post_author' => 13 ) );
t_meta( $fresh, '_uc_event_date', date( 'Y-m-d', strtotime( '+5 days' ) ) );
SFAF_Access::set( $fresh, array( 'ops' ), array() );
t_fire( 'wp_insert_post', array( $fresh, get_post( $fresh ), false ) );
t( 'A: a new event sends nothing', SFAF_Team_Alerts::flush(), array() );
SFAF_Team_Alerts::reset(); t_as( 13 );
t_meta( $loose, '_uc_start_time', '09:00' );
t( 'A: an event the team does not have sends nothing', SFAF_Team_Alerts::flush(), array() );

// Two events, one email each.
SFAF_Team_Alerts::reset(); t_as( 13 );
t_meta( $e1, '_uc_start_time', '17:00' );
t_meta( $e2, '_uc_start_time', '17:00' );
$sent = SFAF_Team_Alerts::flush();
t( 'A: two events changed, one email each person', count( $sent ), 2 );
t( 'A: the email lists both', isset( $sent[0] ) && $sent[0]['events'] === array( $e1, $e2 ) && '2 events changed' === $sent[0]['subject'], true );

// Canceled.
SFAF_Team_Alerts::reset(); t_as( 13 );
t_meta( $e2, SFAF_Cancellation::META, '1' );
$sent = SFAF_Team_Alerts::flush();
t( 'A: canceled', isset( $sent[0] ) && false !== strpos( $sent[0]['text'], 'Canceled by Maria.' ) && 'Event canceled: Coffee hour' === $sent[0]['subject'], true );

/* ======================================================================== D */
$GLOBALS['t_now'] = time();
SFAF_Team_Alerts::reset(); t_as( 13 );
wp_trash_post( $e2 );
$sent = SFAF_Team_Alerts::flush();
t( 'D: who deleted it, recorded', (int) get_post_meta( $e2, SFAF_Deleted::BY_META, true ), 13 );
t( 'D: and when', '' !== (string) get_post_meta( $e2, SFAF_Deleted::AT_META, true ), true );
t( 'A: deleted, and the team admins told', isset( $sent[0] ) && false !== strpos( $sent[0]['text'], 'Deleted by Maria.' ) && 'Event deleted: Coffee hour' === $sent[0]['subject'] && 2 === count( $sent ), true );

// A rejected submission is trashed too, and is not listed.
$rej = t_event( 'Rejected thing' );
update_post_meta( $rej, SFAF_Uploads::META_REJECTED, current_time( 'mysql' ) );
wp_trash_post( $rej );
$list = SFAF_Deleted::listing();
t( 'D: the deleted event is listed, the rejected submission is not', $list['ids'], array( $e2 ) );

// The tab, for each kind of person.
function t_events( $uid ) {
    global $portal;
    return t_cap( function () use ( $portal, $uid ) { $_GET = array( 'view' => 'deleted' ); kit_call( 'SFAF_Portal', 'render_events', $portal, array( t_as( $uid ) ) ); } );
}
$tabs = t_events( 1 );
t( 'D: the Events page rendered the Deleted tab', 0 === strpos( $tabs, 'THREW' ), false );
preg_match_all( '#class="uc-view-tab[^"]*"[^>]*>\s*([^<]+?)\s*</a>#', $tabs, $labels );
// 3.151.0 adds New replies, last.
t( 'D: Deleted sits after Archived and Removed at source', $labels[1], array( 'Upcoming', 'Archived', 'Removed at source', 'Deleted', 'All', 'New replies' ) );
t( 'D: the Deleted tab is the current one', 1 === preg_match( '#uc-view-tab-active"[^>]*aria-current="page">\s*Deleted#', $tabs ), true );
foreach ( array( 1 => array( 'an admin', true ), 13 => array( 'a team member', true ), 14 => array( 'a contributor not on the team', false ) ) as $uid => $who ) {
    $page = t_events( $uid );
    // Any attributes beside it: 3.151.0 gives the row its event's id to land on.
    $row  = preg_match( '#<tr [^>]*data-uc-deleted-row="' . $e2 . '"[^>]*>(.*?)</tr>#s', $page, $m ) ? $m[1] : '';
    t( "D: {$who[0]} sees the deleted event", false !== strpos( $row, 'Coffee hour' ), true );
    t( "D: {$who[0]} sees who deleted it", false !== strpos( $row, '<td>Maria</td>' ), true );
    t( "D: {$who[0]} sees when", 1 === preg_match( '#<td>[A-Z][a-z]+\.? \d+, \d{4}, \d#', $row ) || 1 === preg_match( '#<td>[A-Z][a-z]+\.? \d+#', $row ), true );
    t( "D: {$who[0]} " . ( $who[1] ? 'can' : 'cannot' ) . ' open it', false !== strpos( $row, 'events/edit/' . $e2 ), $who[1] );
    t( "D: {$who[0]} " . ( $who[1] ? 'can' : 'cannot' ) . ' restore it', false !== strpos( $row, 'value="restore_event"' ), $who[1] );
}
t( 'D: the rejected submission is not in the tab', false !== strpos( $tabs, 'Rejected thing' ), false );

// Opening it.
function t_open( $uid, $id ) {
    global $portal;
    return t_cap( function () use ( $portal, $uid, $id ) { $_GET = array(); kit_call( 'SFAF_Portal', 'render_event_form', $portal, array( t_as( $uid ), $id ) ); } );
}
$open = t_open( 13, $e2 );
t( 'D: a deleted event opens read only', false !== strpos( $open, 'data-uc-deleted-event="' . $e2 . '"' ) && false === strpos( $open, 'name="save_mode"' ), true );
t( 'D: with Restore as a draft', false !== strpos( $open, 'Restore as a draft</button>' ), true );
t( 'D: and who deleted it', false !== strpos( $open, '<dd>Maria</dd>' ), true );
$open = t_open( 14, $e2 );
t( 'D: the gate refuses Cal the deleted event', false !== strpos( $open, 'permission to edit it' ) && false === strpos( $open, 'data-uc-deleted-event' ), true );

// Saving onto it is refused.
t_as( 13 );
$to = t_post( 'save_event', array( 'event_id' => $e2, 'post_title' => 'Changed', 'save_mode' => 'keep' ) );
t( 'D: nothing is saved onto a deleted event', false !== strpos( $to, 'deleted_event' ) && 'Coffee hour' === get_the_title( $e2 ), true );

// Restore.
t_as( 14 );
$to = t_post( 'restore_event', array( 'event_id' => $e2 ) );
t( 'D: Cal may not restore it', false !== strpos( $to, 'Denied' ) && 'trash' === get_post_status( $e2 ), true );
SFAF_Team_Alerts::reset(); t_as( 13 );
$to = t_post( 'restore_event', array( 'event_id' => $e2 ) );
$sent = SFAF_Team_Alerts::flush();
t( 'D: Maria restores it and lands on the event', false !== strpos( $to, 'events/edit/' . $e2 ) && false !== strpos( $to, 'restored' ), true );
t( 'D: back as a draft', get_post_status( $e2 ), 'draft' );
t( 'D: no longer deleted by anybody', '' === (string) get_post_meta( $e2, SFAF_Deleted::BY_META, true ), true );
t( 'A: restored, and the team admins told', isset( $sent[0] ) && false !== strpos( $sent[0]['text'], 'Restored as a draft by Maria.' ) && 'Event restored: Coffee hour' === $sent[0]['subject'], true );
t( 'D: a rejected submission is not restored here', false !== strpos( ( t_as( 1 ) && true ) ? t_post( 'restore_event', array( 'event_id' => $rej ) ) : '', 'Denied' ), true );

// Sixty days.
$young = t_event( 'Ten days' ); $old = t_event( 'Sixty-one days' ); $mid = t_event( 'Forty days' );
$page  = kit_write_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'A page' ) );
$GLOBALS['t_now'] = time() - 10 * DAY_IN_SECONDS; wp_trash_post( $young );
$GLOBALS['t_now'] = time() - 61 * DAY_IN_SECONDS; wp_trash_post( $old );
$GLOBALS['t_now'] = time() - 40 * DAY_IN_SECONDS; wp_trash_post( $mid ); wp_trash_post( $page );
$GLOBALS['t_now'] = time();
$GLOBALS['t_deleted'] = array();
$purged = t_empty_trash();
t( 'D: a page in the trash 40 days goes, as the site says', in_array( $page, $GLOBALS['t_deleted'], true ), true );
t( 'D: a calendar event in the trash 40 days stays', 'trash' === get_post_status( $mid ), true );
t( 'D: and one in the trash 10 days', 'trash' === get_post_status( $young ), true );
t( 'D: one in the trash 61 days is removed', in_array( $old, $GLOBALS['t_deleted'], true ) && false === get_post_status( $old ), true );
t( 'D: deleting outside the trash job is never held', SFAF_Deleted::hold( null, get_post( $mid ), true ), null );
t( 'D: the tab says when it goes', '' !== SFAF_Deleted::removed_on( $mid ), true );

// A site that keeps its trash 90 days: WordPress's own job leaves a 61-day
// calendar event, so only purge() can remove it.
$older = t_event( 'Sixty-one days, kept ninety' );
$GLOBALS['t_now'] = time() - 61 * DAY_IN_SECONDS; wp_trash_post( $older );
$GLOBALS['t_now'] = time();
$GLOBALS['t_deleted'] = array();
t_empty_trash( 90 );
t( 'D: one in the trash 61 days is removed, on a site that keeps its trash 90', in_array( $older, $GLOBALS['t_deleted'], true ) && false === get_post_status( $older ), true );
t( 'D: and the 40-day one still stays there', 'trash' === get_post_status( $mid ), true );

// Every way in records it: the series' schedule and the editor's Delete both call wp_trash_post().
t( 'D: recorded on trashed_post, which every deletion fires', isset( $GLOBALS['kit_hooks']['trashed_post'] ) && in_array( array( 'SFAF_Deleted', 'record' ), wp_list_pluck( $GLOBALS['kit_hooks']['trashed_post'], 'cb' ), true ), true );
t( 'D: held on pre_delete_post', isset( $GLOBALS['kit_hooks']['pre_delete_post'] ) && 3 === $GLOBALS['kit_hooks']['pre_delete_post'][0]['n'], true );

/* ======================================================================== U */
function t_users( $msg ) {
    global $portal;
    return t_cap( function () use ( $portal, $msg ) { $_GET = '' !== $msg ? array( 'msg' => $msg ) : array(); kit_call( 'SFAF_Portal', 'render_users', $portal, array( t_as( 1 ) ) ); } );
}
$users = t_users( '' );
t( 'U: the users screen rendered', 0 === strpos( $users, 'THREW' ), false );
t( 'U: Calendar users is a fold that starts shut', 1 === preg_match( '#<section class="uc-section" id="uc-users">\s*<details class="uc-section-fold" data-uc-disclosure data-uc-users-fold>#', $users ), true );
t( 'U: its head is the summary', 1 === preg_match( '#<summary class="uc-section-head uc-section-fold-head" aria-expanded="false">.*?<h2>Calendar users</h2>#s', $users ), true );
$fold = preg_match( '#data-uc-users-fold.*?</details>\s*</section>#s', $users, $fm ) ? $fm[0] : '';
t( 'U: both users cards are inside it', false !== strpos( $fold, 'Add a user to the calendar' ) && false !== strpos( $fold, 'uc-users-card' ), true );
t( 'U: Teams is not', false === strpos( $fold, 'id="uc-teams"' ) && false !== strpos( $users, 'id="uc-teams"' ), true );
t( 'U: open after a user is added', 1 === preg_match( '#data-uc-users-fold open>#', t_users( 'user_added' ) ), true );
t( 'U: shut after a team is saved', 1 === preg_match( '#data-uc-users-fold>#', t_users( 'team_saved' ) ), true );

if ( $fails ) {
    echo count( $fails ) . " of $ran FAILED:\n";
    foreach ( $fails as $f ) { echo "  FAIL $f\n"; }
    exit( 1 );
}
echo "all $ran checks passed.\n";
