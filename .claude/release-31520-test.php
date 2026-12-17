<?php
/**
 * 3.152.0, WHAT A TEST CAN SETTLE WITHOUT A BROWSER: THE FIGURES, THE
 * REMINDER, AND WHAT CANNOT BE DELETED.
 *
 *     php .claude/release-31520-test.php
 *
 * The real SFAF_Attendance, SFAF_Reports, SFAF_Checkin, SFAF_Reminders'
 * ledger, SFAF_Team_Alerts' recipients and SFAF_Email on mail-kit.php's table
 * model. The figures and access are read through SFAF_Analytics since 3.153.0,
 * which replaced the Reports page and kept its calculations: the same
 * expectations, unchanged, are what shows they were kept. The CSV and PDF (O)
 * are Analytics' own now, in release-31530-test.php.
 *
 *   F  a series report's figures: held, canceled, upcoming left out, hours
 *      (no end time adds none), registrations, total attendance from check-in,
 *      an entered count and the box, walk-ins, unique people by email, phone
 *      or name and only from check-in, the rate only over events checked in by
 *      name, English and Spanish, attendance unknown; excluded events left out
 *   Y  This FY and Last FY, July 1 to June 30
 *   A  access: somebody else's report is their own events; an admin's is all
 *   N  the reminder: 9 am the morning after, the notification list or the
 *      creator when it is empty, plus Change notifications people; one email
 *      per person; each event's link to where attendance is entered; none for
 *      canceled, excluded, imported or recorded events or before 9 am; once;
 *      one follow-up three days later; none after
 *   D  a started event with registrations, an entered count or the box is
 *      kept; pre_trash_post refuses it
 *   S  a series with a past event, published or private, is never removed:
 *      SFAF_Series::remove() and pre_delete_term both refuse
 *
 * PLANT F, Y, A, N, D and S in plant-31520.php.
 */

require __DIR__ . '/mail-kit.php';

$fails = array();
$count = 0;
function t( $label, $got, $want ) {
    global $fails, $count;
    $count++;
    if ( $got !== $want ) { $fails[] = $label . ': got ' . var_export( $got, true ) . ', wanted ' . var_export( $want, true ); }
}

$root = dirname( __DIR__ );
if ( ! function_exists( 'wp_specialchars_decode' ) ) { function wp_specialchars_decode( $s, $q = ENT_NOQUOTES ) { return htmlspecialchars_decode( (string) $s, ENT_QUOTES ); } }
if ( ! function_exists( 'number_format_i18n' ) ) { function number_format_i18n( $n, $d = 0 ) { return number_format( (float) $n, (int) $d ); } }
if ( ! function_exists( 'sanitize_file_name' ) ) { function sanitize_file_name( $s ) { return $s; } }
// Pictures are not this check's: Analytics' gaps ask, and nothing here has one.
if ( ! function_exists( 'sfaf_event_image_url' ) ) { function sfaf_event_image_url( $id ) { return ''; } }
if ( ! function_exists( 'wp_die' ) ) { function wp_die( $m = '' ) { throw new RuntimeException( 'wp_die: ' . ( is_string( $m ) ? $m : '' ) ); } }
// Deleting a term, as WordPress does: the term and every event's tie to it go.
if ( ! function_exists( 'wp_delete_term' ) ) {
    function wp_delete_term( $id, $tax ) {
        do_action( 'pre_delete_term', (int) $id, $tax );
        unset( $GLOBALS['mk_terms'][ (int) $id ] );
        foreach ( $GLOBALS['mk_obj_terms'] as $oid => $by ) { if ( isset( $by[ $tax ] ) ) { $GLOBALS['mk_obj_terms'][ $oid ][ $tax ] = array_values( array_diff( $by[ $tax ], array( (int) $id ) ) ); } }
        return true;
    }
}
if ( ! function_exists( 'has_term' ) ) {
    function has_term( $term, $tax = '', $post = null ) {
        $id = is_object( $post ) ? $post->ID : (int) $post;
        return in_array( (int) $term, isset( $GLOBALS['mk_obj_terms'][ $id ][ $tax ] ) ? $GLOBALS['mk_obj_terms'][ $id ][ $tax ] : array(), true );
    }
}
require_once $root . '/includes/class-sfaf-team-alerts.php';
require_once $root . '/includes/class-sfaf-pdf.php';
require_once $root . '/includes/class-sfaf-event-report.php';
require_once $root . '/includes/class-sfaf-attendance.php';
require_once $root . '/includes/class-sfaf-reports.php';
require_once $root . '/includes/class-sfaf-categories.php';
require_once $root . '/includes/class-sfaf-no-picture.php';
require_once $root . '/includes/class-sfaf-text-inbox.php';
require_once $root . '/includes/class-sfaf-analytics.php';

/* A view of Analytics from d(-30) to d(30), with the filters given. */
function an( $uid, $f = array() ) {
    SFAF_Analytics::forget();
    return SFAF_Analytics::data( $uid, SFAF_Analytics::args( array_merge( array( 'range' => 'custom', 'from' => d( -30 ), 'to' => d( 30 ) ), $f ) ) );
}
function d( $days ) { return date( 'Y-m-d', strtotime( ( $days >= 0 ? '+' : '' ) . $days . ' days' ) ); }
function ev( $title, $days, $meta = array(), $args = array() ) {
    $id = mk_post( array_merge( array( 'post_title' => $title, 'post_author' => 0 ), $args ) );
    foreach ( array_merge( array( '_uc_event_date' => d( $days ), '_uc_start_time' => '10:00', '_uc_end_time' => '11:00', '_uc_rsvp_enabled' => '1' ), $meta ) as $k => $v ) {
        if ( null === $v ) { delete_post_meta( $id, $k ); } else { update_post_meta( $id, $k, $v ); }
    }
    return $id;
}
function row( $event, $first, $last, $email, $in = false, $extra = array() ) {
    $GLOBALS['wpdb']->insert( 'wp_uc_rsvps', array_merge( array(
        'event_id' => (int) $event, 'name' => trim( "$first $last" ), 'first_name' => $first, 'last_name' => $last, 'email' => $email,
        'phone' => '', 'status' => 'confirmed', 'token' => bin2hex( random_bytes( 16 ) ), 'created_at' => date( 'Y-m-d H:i:s' ), 'format' => '',
        'removed_by' => 0, 'walk_in' => 0, 'checked_in_at' => $in ? date( 'Y-m-d H:i:s' ) : '',
    ), $extra ) );
}

/* ======================================================================== F */
mk_reset();
$admin = mk_user( 'admin@sfaf.org', 'Ada Admin', 'admin' );
$ed    = mk_user( 'ed@sfaf.org', 'Ed Contributor', 'contributor' );
$S1 = mk_term( 'uc_series', 'Coffee Club' );
$S2 = mk_term( 'uc_series', 'Other Series' );
$O1 = mk_term( 'uc_organizer', 'Prevention Team' );
$in1 = function ( $id ) use ( $S1, $O1 ) { wp_set_object_terms( $id, array( $S1 ), 'uc_series' ); wp_set_object_terms( $id, array( $O1 ), 'uc_organizer' ); return $id; };

$E1  = $in1( ev( 'Coffee one', -1, array( '_uc_start_time' => '18:00', '_uc_end_time' => '19:30', SFAF_Checkin::MODE_META => 'name', SFAF_Checkin::ATTEND_META => 0 ) ) );
row( $E1, 'Ana', 'Lopez', 'ana@example.org', true );
row( $E1, 'Ben', 'Okafor', 'ben@example.org' );
row( $E1, 'Zoe', 'Walker', '', true, array( 'walk_in' => 1 ) );
row( $E1, 'Cat', 'Ng', 'cat@example.org', false, array( 'status' => 'cancelled' ) );
$E2  = $in1( ev( 'Café dos', -3, array( '_uc_start_time' => '10:00', '_uc_end_time' => '12:00', '_uc_rsvp_enabled' => '0', '_uc_language' => 'es', SFAF_Attendance::BOX_META => 15 ) ) );
$E3  = $in1( ev( 'Coffee three', -5, array( '_uc_end_time' => null, SFAF_Checkin::MODE_META => 'count', SFAF_Checkin::ATTEND_META => 30 ) ) );
row( $E3, 'Kay', 'Moss', 'kay@example.org', true );
$E4  = $in1( ev( 'Coffee four', -6, array( '_uc_start_time' => '09:00', '_uc_end_time' => '10:00' ) ) );
row( $E4, 'Fay', 'Diaz', 'fay@example.org' );
$E5  = $in1( ev( 'Coffee canceled', -7, array( '_uc_cancelled' => '1' ) ) );
$E6  = $in1( ev( 'Street fair booth', -8, array( SFAF_Attendance::EXCLUDE_META => '1' ) ) );
row( $E6, 'Gus', 'Hale', 'gus@example.org', true );
$E7  = $in1( ev( 'Coffee next week', 7 ) );
row( $E7, 'Hal', 'Ito', 'hal@example.org' );
$E8  = $in1( ev( 'Coffee long ago', -700 ) );
$E11 = $in1( ev( 'Coffee eleven', -2, array( '_uc_start_time' => '14:00', '_uc_end_time' => '15:00' ) ) );
row( $E11, 'Ana', 'Lopez', 'ANA@example.org ', true );
row( $E11, 'Dee', 'Park', '', true, array( 'phone' => '(415) 555-0101' ) );
row( $E11, 'Eli', 'Rao', '', true );
$E9  = ev( 'Other series event', -1 );
wp_set_object_terms( $E9, array( $S2 ), 'uc_series' );
$E10 = ev( 'Ed\'s own', -4, array(), array( 'post_author' => $ed ) );
wp_set_object_terms( $E10, array( $S2 ), 'uc_series' );
wp_set_object_terms( $E10, array( $O1 ), 'uc_organizer' );
$E12 = $in1( ev( 'Coffee draft', -1, array(), array( 'post_status' => 'draft' ) ) );

$d = an( $admin, array( 'series' => $S1 ) );
$T = $d['totals'];
$rows = $d['tally']['rows'];
t( 'PLANT F.1: events held (ended, published, not canceled, not excluded)', $T['held'], 5 );
t( 'PLANT F.2: events canceled', $T['canceled'], 1 );
t( 'F: an upcoming event is left out and counted apart', $T['upcoming'], 1 );
t( 'PLANT F.3: hours, 90 + 120 + 60 + 60 minutes', $T['hours'], 5.5 );
t( 'F: an event with no end time adds no hours', $T['no_hours'], 1 );
t( 'PLANT F.4: registrations are registered ahead, confirmed, no walk-ins', $T['registered'], 7 );
t( 'PLANT F.5: total attendance: 2 checked in (a 0 left stored in name mode ignored) + 15 box + 30 count + 3 checked in', $T['attended'], 50 );
t( 'F: walk-ins', $T['walkins'], 1 );
t( 'PLANT F.6: unique people by email (case and space ignored), phone, name; never from an event whose figure is a count', $T['unique'], 4 );
t( 'PLANT F.7: the rate, only events checked in by name: 4 of 5', $T['rate'], 80 );
t( 'F: one event with attendance unknown', $T['unknown'], 1 );
t( 'F: two entered counts', $T['entered'], 2 );
t( 'PLANT F.8: English and Spanish', $T['lang'], array( 'en' => array( 'events' => 4, 'attended' => 35 ), 'es' => array( 'events' => 1, 'attended' => 15 ) ) );
t( 'F: the table is the held events, by date', array_column( $rows, 'title' ), array( 'Coffee four', 'Coffee three', 'Café dos', 'Coffee eleven', 'Coffee one' ) );
t( 'F: attendance unknown says so', SFAF_Reports::attended_cell( $rows[0] ), 'Unknown' );
t( 'F: an entered count says so', SFAF_Reports::attended_cell( $rows[1] ), '30 entered' );
t( 'F: a checked-in figure is the number', SFAF_Reports::attended_cell( $rows[4] ), '2' );
t( 'PLANT F.9: the notes state counts and unknown attendance', array(
    false !== strpos( implode( ' ', $d['notes'] ), '2 events recorded attendance as a number: counted in total attendance, not in unique people.' ),
    false !== strpos( implode( ' ', $d['notes'] ), '1 event had no attendance recorded: counted as held, attendance unknown.' ),
    false !== strpos( implode( ' ', $d['notes'] ), '1 event had no end time and adds no hours.' ),
    false !== strpos( implode( ' ', $d['notes'] ), '1 event in this range had not happened yet and is not counted.' ),
), array( true, true, true, true ) );
t( 'F: where each figure came from', array( SFAF_Attendance::figure( $E1 )['how'], SFAF_Attendance::figure( $E2 )['how'], SFAF_Attendance::figure( $E3 )['how'], SFAF_Attendance::figure( $E4 )['how'] ), array( 'name', 'box', 'count', '' ) );
$org = an( $admin, array( 'organizer' => $O1 ) );
t( 'F: an organizer report reads the organizer, an admin\'s every event', $org['totals']['held'], 6 );
$gone = an( $admin, array( 'series' => 99999 ) );
t( 'F: a series that is gone filters nothing and shows no chip', array( $gone['args']['series'], $gone['filters'] ), array( array(), array() ) ); // a list of ids from 3.154.0

/* ======================================================================== Y */
t( 'PLANT Y.1: This FY in December', SFAF_Reports::fiscal_year( 'this', '2026-12-15' ), array( '2026-07-01', '2027-06-30' ) );
t( 'PLANT Y.2: Last FY in December', SFAF_Reports::fiscal_year( 'last', '2026-12-15' ), array( '2025-07-01', '2026-06-30' ) );
t( 'PLANT Y.3: June 30 is the last day of the year before', SFAF_Reports::fiscal_year( 'this', '2026-06-30' ), array( '2025-07-01', '2026-06-30' ) );
t( 'Y: July 1 starts a year', SFAF_Reports::fiscal_year( 'this', '2026-07-01' ), array( '2026-07-01', '2027-06-30' ) );

/* ======================================================================== A */
$ch = SFAF_Analytics::choices( $ed );
t( 'PLANT A.1: somebody else is offered the series and organizers of their own events', array( array_keys( $ch['series'] ), array_keys( $ch['organizer'] ) ), array( array( $S2 ), array( $O1 ) ) );
$all = SFAF_Analytics::choices( $admin );
t( 'A: an admin is offered every one', array( count( $all['series'] ), count( $all['organizer'] ) ), array( 2, 1 ) );
$mine = an( $ed, array( 'organizer' => $O1 ) );
t( 'PLANT A.2: their report on a shared organizer counts their own events only', array( $mine['totals']['held'], array_column( $mine['tally']['rows'], 'title' ) ), array( 1, array( 'Ed\'s own' ) ) );
$not = an( $ed, array( 'series' => $S1 ) );
t( 'A: a series with none of theirs is not applied: their own events, no more', array( $not['args']['series'], $not['totals']['held'] ), array( array(), 1 ) ); // a list of ids from 3.154.0

/* ======================================================================== D */
$E13 = ev( 'Past, nobody', -2, array( '_uc_rsvp_enabled' => '0' ) );
row( $E5, 'Ivy', 'Ott', 'ivy@example.org', false, array( 'status' => 'cancelled' ) );
t( 'PLANT D.1: started, with registrations: kept', SFAF_Attendance::is_protected( $E1 ), true );
t( 'D: canceled, with a canceled registration: kept', SFAF_Attendance::is_protected( $E5 ), true );
t( 'D: started, with none: may be deleted', SFAF_Attendance::is_protected( $E13 ), false );
t( 'PLANT D.2: upcoming, with registrations: as before', SFAF_Attendance::is_protected( $E7 ), false );
t( 'PLANT D.3: pre_trash_post refuses a kept event', SFAF_Attendance::refuse_trash( null, get_post( $E1 ) ), false );
t( 'D: and lets any other go', array( SFAF_Attendance::refuse_trash( null, get_post( $E13 ) ), SFAF_Attendance::refuse_trash( null, get_post( $E7 ) ) ), array( null, null ) );
$E14 = ev( 'Past, a box figure only', -2, array( '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => 0 ) );
$E15 = ev( 'Past, a count only', -2, array( SFAF_Checkin::MODE_META => 'count', SFAF_Checkin::ATTEND_META => 12 ) );
$E16 = ev( 'Past, name mode with the 0 a switch leaves', -2, array( SFAF_Checkin::MODE_META => 'name', SFAF_Checkin::ATTEND_META => 0 ) );
$E17 = ev( 'Upcoming, a box figure', 4, array( '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => 9 ) );
t( 'PLANT D.4: started, with How many attended? (even 0): kept', array( SFAF_Attendance::is_protected( $E14 ), SFAF_Attendance::refuse_trash( null, get_post( $E14 ) ) ), array( true, false ) );
t( 'PLANT D.5: started, with Enter a count: kept', array( SFAF_Attendance::is_protected( $E15 ), SFAF_Attendance::refuse_trash( null, get_post( $E15 ) ) ), array( true, false ) );
t( 'D: by name, the stored 0 is no number', SFAF_Attendance::is_protected( $E16 ), false );
t( 'D: upcoming, with a number: as before', SFAF_Attendance::is_protected( $E17 ), false );

/* ======================================================================== S */
$SP = mk_term( 'uc_series', 'Has a past event' );
$SQ = mk_term( 'uc_series', 'Only upcoming and drafts' );
$SV = mk_term( 'uc_series', 'Only a private past event' );
wp_set_object_terms( ev( 'Was held', -30, array( '_uc_cancelled' => '1' ) ), array( $SP ), 'uc_series' );
wp_set_object_terms( ev( 'Next', 10 ), array( $SP ), 'uc_series' );
wp_set_object_terms( ev( 'Next too', 10 ), array( $SQ ), 'uc_series' );
wp_set_object_terms( ev( 'A past draft', -30, array(), array( 'post_status' => 'draft' ) ), array( $SQ ), 'uc_series' );
wp_set_object_terms( ev( 'A past private one', -30, array(), array( 'post_status' => 'private' ) ), array( $SV ), 'uc_series' );
t( 'PLANT S.1: a past event, canceled or not, holds its series', array( SFAF_Series::has_past_events( $SP ), SFAF_Series::has_past_events( $SV ), SFAF_Series::has_past_events( $SQ ) ), array( true, true, false ) );
$gone = SFAF_Series::remove( $SP, 'keep_events' );
t( 'PLANT S.2: SFAF_Series::remove() refuses it, whichever way it was asked', array( is_wp_error( $gone ) ? $gone->get_error_code() : 'removed', is_wp_error( SFAF_Series::remove( $SP, 'delete_events' ) ), (bool) get_term( $SP, 'uc_series' ) ), array( 'sfaf_series_has_past', true, true ) );
$died = '';
try { SFAF_Series::refuse_delete_term( $SP, 'uc_series' ); } catch ( RuntimeException $e ) { $died = $e->getMessage(); }
t( 'PLANT S.3: pre_delete_term stops it from any screen, saying why', $died, 'wp_die: This series has past events, so it cannot be removed.' );
$died = '';
try { SFAF_Series::refuse_delete_term( $SQ, 'uc_series' ); SFAF_Series::refuse_delete_term( $SP, 'uc_organizer' ); } catch ( RuntimeException $e ) { $died = $e->getMessage(); }
t( 'S: and leaves any other series, and any other taxonomy, alone', $died, '' );

/* ======================================================================== N */
mk_reset();
$admin = mk_user( 'admin@sfaf.org', 'Ada Admin', 'admin' );
$ed    = mk_user( 'ed@sfaf.org', 'Ed Contributor', 'contributor' );
$tm    = mk_user( 'tm@sfaf.org', 'Tam Lead', 'contributor' );
$mem   = mk_user( 'mem@sfaf.org', 'Mo Member', 'contributor' );
SFAF_Teams::save( '', 'Ops', array( $tm, $mem ), null, array( $tm ) );

$R1 = ev( 'No RSVP talk', -1, array( '_uc_rsvp_enabled' => '0', SFAF_Reminders::NOTIFY_AUTHOR_OPTOUT_META => '1' ), array( 'post_author' => $ed ) );
$R2 = ev( 'Support group', -2, array( SFAF_Reminders::NOTIFY_USERS_META => array( $admin ) ), array( 'post_author' => $ed ) );
SFAF_Access::set( $R2, array( 'ops' ), array() );
row( $R2, 'Ana', 'Lopez', 'ana@example.org' );
$R3 = ev( 'Canceled', -1, array( '_uc_cancelled' => '1' ), array( 'post_author' => $ed ) );
$R4 = ev( 'Excluded', -1, array( SFAF_Attendance::EXCLUDE_META => '1' ), array( 'post_author' => $ed ) );
$R5 = ev( 'Imported', -1, array( SFAF_Sources::META_SOURCE => 'eventbrite' ), array( 'post_author' => $ed ) );
$R6 = ev( 'Recorded', -1, array( '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => 0 ), array( 'post_author' => $ed ) );
$R7 = ev( 'Long ago', -10, array(), array( 'post_author' => $ed ) );
$R8 = ev( 'Draft', -1, array(), array( 'post_author' => $ed, 'post_status' => 'draft' ) );
$R9 = ev( 'Today', 0, array( '_uc_start_time' => '00:30', '_uc_end_time' => '01:00' ), array( 'post_author' => $ed ) );

$nine = strtotime( date( 'Y-m-d' ) . ' 09:30:00' );
t( 'PLANT N.1: nothing before 9 am', SFAF_Attendance::due( strtotime( date( 'Y-m-d' ) . ' 08:59:00' ) ), array() );
$due = SFAF_Attendance::due( $nine );
ksort( $due );
t( 'PLANT N.2: due at 9: yesterday and the day before, nothing recorded; not canceled, excluded, imported, recorded, long ago, a draft or today', $due, array( $R1 => 1, $R2 => 1 ) );
// Today's event is recorded before it comes due, so it drops out of what follows.
update_post_meta( $R9, SFAF_Attendance::BOX_META, 12 );
t( 'PLANT N.3: the list empty, the creator', SFAF_Attendance::recipients( $R1 ), array( 'ed@sfaf.org' => $ed ) );
$r2 = SFAF_Attendance::recipients( $R2 );
ksort( $r2 );
t( 'PLANT N.4: the list, and the team\'s Change notifications people only', $r2, array( 'admin@sfaf.org' => $admin, 'ed@sfaf.org' => $ed, 'tm@sfaf.org' => $tm ) );

$run = SFAF_Attendance::run( $nine );
t( 'N: the run', array( $run['counts']['events'], $run['counts']['people'], $run['counts']['sent'] ), array( 2, 3, 3 ) );
$to_ed = mk_mail_to( 'ed@sfaf.org' );
t( 'PLANT N.5: one email per person, listing every event', count( $to_ed ), 1 );
t( 'N: it names both events', array( false !== strpos( $to_ed[0]['html'], 'No RSVP talk' ), false !== strpos( $to_ed[0]['html'], 'Support group' ), $to_ed[0]['subject'] ), array( true, true, 'Attendance for 2 events' ) );
t( 'PLANT N.6: the box event links to the box', false !== strpos( $to_ed[0]['html'], 'events/edit/' . $R1 . '#uc-attendance' ), true );
t( 'PLANT N.7: the RSVP event links to its check-in', false !== strpos( $to_ed[0]['html'], 'event_id=' . $R2 ) && false !== strpos( $to_ed[0]['html'], '#uc-checkin' ), true );
t( 'N: one event, its own subject', mk_mail_to( 'tm@sfaf.org' )[0]['subject'], 'How many came to Support group?' );
t( 'N: a team member without Change notifications is not told', count( mk_mail_to( 'mem@sfaf.org' ) ), 0 );
t( 'N: the text part too', false !== strpos( $to_ed[0]['text'], 'Record attendance: ' ), true );

$again = SFAF_Attendance::run( $nine + 600 );
t( 'PLANT N.8: once: a second run that morning sends nothing', array( $again['counts']['events'], count( $GLOBALS['mk_mail'] ) ), array( 0, 3 ) );
t( 'N: two days on, still nothing', SFAF_Attendance::due( $nine + 2 * 86400 ), array() );

// R2 is checked in before the follow-up; R1 is not.
$GLOBALS['wpdb']->update( 'wp_uc_rsvps', array( 'checked_in_at' => date( 'Y-m-d H:i:s' ) ), array( 'event_id' => $R2 ) );
$follow = SFAF_Attendance::due( $nine + 3 * 86400 );
t( 'PLANT N.9: three days later, the follow-up, only where still nothing is recorded', $follow, array( $R1 => 2 ) );
SFAF_Attendance::run( $nine + 3 * 86400 );
$to_ed = mk_mail_to( 'ed@sfaf.org' );
t( 'N: the follow-up says so', array( count( $to_ed ), $to_ed[1]['subject'], false !== strpos( $to_ed[1]['html'], 'This is the last reminder.' ) ), array( 2, 'Still needed: How many came to No RSVP talk?', true ) );
t( 'PLANT N.10: none after the follow-up', array( SFAF_Attendance::due( $nine + 8 * 86400 ), SFAF_Attendance::due( $nine + 30 * 86400 ) ), array( array(), array() ) );
t( 'N: an excluded, imported or canceled event is never wanted', array( SFAF_Attendance::wanted( $R3 ), SFAF_Attendance::wanted( $R4 ), SFAF_Attendance::wanted( $R5 ) ), array( false, false, false ) );
t( 'N: imported events still take the box', SFAF_Attendance::takes_box( $R5 ), true );

/* ======================================================================== */
if ( $fails ) {
    echo 'FAIL: ' . count( $fails ) . " of $count\n  " . implode( "\n  ", $fails ) . "\n";
    exit( 1 );
}
echo "OK: $count checks (the figures, the fiscal years, access, the reminder, what is kept, a series with past events)\n";
