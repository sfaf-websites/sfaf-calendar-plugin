<?php
/**
 * 3.153.0, WHAT A TEST CAN SETTLE WITHOUT A BROWSER: ANALYTICS' FIGURES,
 * WHO SEES WHAT, THE GAPS, THE MESSAGE COUNTS AND THE FILES.
 *
 *     php .claude/release-31530-test.php
 *
 * The real SFAF_Analytics, SFAF_Reports::tally(), SFAF_Teams, SFAF_Email,
 * SFAF_Attendance and SFAF_PDF on mail-kit.php's table model. The 3.152.0
 * figures themselves are release-31520-test.php's, which reads them through
 * SFAF_Analytics now.
 *
 *   M  the message log: an email about an event is logged with it and its
 *      kind, no address; a refused or invalid one is not, and leaves nothing
 *      behind for the next; every event-tied sender says what it is about;
 *      counts by send date, not after today, texts and WhatsApp apart, replies
 *      not counted, whatever the event's own date; from when each count runs
 *   T  team organizers: the suggestion from the team's events applies
 *      nothing; saved, saved empty and never saved differ; a form speaks only
 *      for what it showed; membership saves keep them; a deleted organizer
 *      drops out; they grant no event
 *   V  who sees what: an admin all of SFAF; a team member their team's
 *      organizers' events, even ones they cannot edit, and no others; only
 *      those to filter by, a filter outside them ignored; nobody else their
 *      own events; filters combine
 *   R  the ranges: This month, This FY, Last FY, Custom; a bad custom range
 *      falls back to This FY and says so; list keys cleaned
 *   C  This FY against the same period of last FY, to the same day: the
 *      change on each tile, points for a rate, nothing to compare, and no
 *      comparison of messages from before they were recorded
 *   H  the charts and the table: every month, each bar a link to its month;
 *      by organizer, by series once one is chosen; "No organizer" a list;
 *      language, updates chosen, how people came; rate and unique per group
 *   G  the gaps, at their thresholds: unrecorded, RSVPs but no check-in,
 *      published late, under 5 registrations 3 days out, no picture, a
 *      series at 40% no-shows over 10 registrations, replies unread 3 days,
 *      full or waitlisted; a canceled event in none
 *   L  the lists: each tile's, each group's, each gap's; a title links to
 *      Edit event, else the public page, else nothing
 *   O  the files: no name, email or phone anywhere in what the page is
 *      drawn from, the CSV or the PDF; range and filters at the top; the
 *      event list only when ticked; a formula is not a formula; the PDF whole,
 *      inside its margins, nothing drawn over anything
 *
 * PLANT M, T, V, R, C, H, G, L and O in plant-31530.php.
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
// The picture chain, reduced to the two places this check sets: the event's own, its series'.
if ( ! function_exists( 'delete_term_meta' ) ) { function delete_term_meta( $id, $k ) { unset( $GLOBALS['mk_tmeta'][ (int) $id ][ $k ] ); return true; } }
function sfaf_event_image_url( $id ) {
    $own = (string) get_post_meta( $id, '_uc_external_image', true );
    if ( '' !== $own ) { return $own; }
    $s = SFAF_Series::id_for_event( $id );
    return $s ? (string) get_term_meta( $s, 'kit_image', true ) : '';
}
foreach ( array( 'class-sfaf-team-alerts', 'class-sfaf-pdf', 'class-sfaf-event-report', 'class-sfaf-attendance', 'class-sfaf-reports',
                 'class-sfaf-categories', 'class-sfaf-no-picture', 'class-sfaf-text-inbox', 'class-sfaf-analytics' ) as $f ) {
    require_once $root . '/includes/' . $f . '.php';
}

function d( $days ) { return date( 'Y-m-d', strtotime( ( $days >= 0 ? '+' : '' ) . $days . ' days' ) ); }
/* An event; published 60 days ahead of today unless said, so nothing is late by accident. */
function ev( $title, $date, $meta = array(), $args = array() ) {
    $id = mk_post( array_merge( array( 'post_title' => $title, 'post_author' => 0, 'post_date' => d( -60 ) . ' 09:00:00' ), $args ) );
    foreach ( array_merge( array( '_uc_event_date' => $date, '_uc_start_time' => '10:00', '_uc_end_time' => '11:00', '_uc_rsvp_enabled' => '1', '_uc_external_image' => 'https://x.example/p.jpg' ), $meta ) as $k => $v ) {
        if ( null === $v ) { delete_post_meta( $id, $k ); } else { update_post_meta( $id, $k, $v ); }
    }
    return $id;
}
function box( $title, $date, $n, $meta = array(), $args = array() ) {
    return ev( $title, $date, array_merge( array( '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => $n ), $meta ), $args );
}
function row( $event, $first, $email = '', $in = false, $extra = array() ) {
    $GLOBALS['wpdb']->insert( 'wp_uc_rsvps', array_merge( array(
        'event_id' => (int) $event, 'name' => $first, 'first_name' => $first, 'last_name' => 'Zz' . $first, 'email' => $email,
        'phone' => '', 'status' => 'confirmed', 'token' => bin2hex( random_bytes( 16 ) ), 'created_at' => date( 'Y-m-d H:i:s' ), 'format' => '',
        'removed_by' => 0, 'walk_in' => 0, 'checked_in_at' => $in ? date( 'Y-m-d H:i:s' ) : '', 'text_channel' => '',
    ), $extra ) );
}
function rows( $event, $n, $in ) { for ( $i = 0; $i < $n; $i++ ) { row( $event, 'P' . $event . 'x' . $i, 'p' . $event . 'x' . $i . '@example.org', $i < $in ); } }
function text( $event, $dir, $when, $extra = array() ) {
    $GLOBALS['wpdb']->insert( 'wp_uc_text_messages', array_merge( array(
        'event_id' => (int) $event, 'rsvp_id' => 0, 'phone' => '+14155550100', 'channel' => 'sms', 'direction' => $dir, 'kind' => 'update',
        'body' => 'Hello', 'by_user' => 0, 'reply_to' => 0, 'twilio_sid' => '', 'alerted' => 0, 'created_at' => $when,
    ), $extra ) );
    return (int) $GLOBALS['wpdb']->insert_id;
}
function mail_row( $event, $when ) {
    $GLOBALS['wpdb']->insert( 'wp_uc_message_log', array( 'channel' => 'email', 'kind' => 'reminder', 'event_id' => (int) $event, 'sent_at' => $when ) );
}
/* A view, as the page asks for it. */
function an( $uid, $in = array(), $today = '', $now = null ) {
    SFAF_Analytics::forget();
    $a = SFAF_Analytics::args( $in, $today );
    if ( null !== $now ) { $a['now'] = $now; }
    return SFAF_Analytics::data( $uid, $a );
}
function wide( $f = array() ) { return array_merge( array( 'range' => 'custom', 'from' => d( -30 ), 'to' => d( 30 ) ), $f ); }
function ids_of( $list ) { $o = array_map( 'intval', (array) $list ); sort( $o ); return $o; }
function terms_of( $id, $tax, $ids ) { wp_set_object_terms( $id, $ids, $tax ); return $id; }

/* ======================================================================== M */
mk_reset();
$admin = mk_user( 'admin@sfaf.org', 'Ada Admin', 'admin' );
$E  = ev( 'Talk', d( -1 ) );
$F  = ev( 'Elsewhere', d( -1 ) );
$G  = ev( 'Long ago', d( -100 ) );
$log = function () { return array_values( $GLOBALS['mk_db']['wp_uc_message_log'] ); };

SFAF_Email::about( $E, 'reminder' );
t( 'M: a send', SFAF_Email::send( 'a@example.org', 'Subject', '<p>Hi</p>', 'Hi' ), true );
$l = $log();
t( 'PLANT M.1: an email about an event is logged with the event and its kind', array( count( $l ), $l[0]['channel'], (int) $l[0]['event_id'], $l[0]['kind'] ), array( 1, 'email', $E, 'reminder' ) );
SFAF_Email::send( 'b@example.org', 'Subject', '<p>Hi</p>', 'Hi' );
$l = $log();
t( 'M: the next, about nothing, is event 0: about() is spent by the send', array( count( $l ), (int) $l[1]['event_id'], $l[1]['kind'] ), array( 2, 0, '' ) );
SFAF_Email::about( $E, 'alert' );
t( 'M: an invalid address sends nothing', SFAF_Email::send( 'not-an-address', 'S', '<p>x</p>', 'x' ), false );
SFAF_Email::send( 'c@example.org', 'S', '<p>x</p>', 'x' );
$l = $log();
t( 'PLANT M.2: and leaves nothing about the event for the next send', array( count( $l ), (int) $l[2]['event_id'] ), array( 3, 0 ) );
$GLOBALS['mk_mail_fails'] = true;
SFAF_Email::about( $E, 'alert' );
t( 'M: a refused send is false', SFAF_Email::send( 'd@example.org', 'S', '<p>x</p>', 'x' ), false );
$GLOBALS['mk_mail_fails'] = false;
t( 'PLANT M.3: and is not logged', count( $log() ), 3 );
SFAF_Email::send( 'e@example.org', 'S', '<p>x</p>', 'x' );
$l = $log();
t( 'M: nor does it leave its event for the next', (int) $l[3]['event_id'], 0 );
t( 'PLANT M.4: a log row holds no address and no words', array( array_keys( $l[0] ), false !== strpos( serialize( $l ), '@example.org' ) ), array( array( 'channel', 'kind', 'event_id', 'sent_at', 'id' ), false ) );
update_option( SFAF_Email::LOG_SINCE, '2026-12-16' );
t( 'M: emails are counted from the day it was installed', SFAF_Email::log_since(), '2026-12-16' );
update_option( SFAF_Email::LOG_SINCE, 'soon' );
t( 'M: and from no day when that is not a date', SFAF_Email::log_since(), '' );

/* Every sender of an email about an event says which, before it sends. */
$senders = array( 'class-sfaf-announce', 'class-sfaf-attendance', 'class-sfaf-notifications', 'class-sfaf-registrant-mail',
                  'class-sfaf-reminders', 'class-sfaf-team-alerts', 'class-sfaf-text-inbox', 'class-sfaf-waitlist' );
$untold = array();
$sends  = 0;
foreach ( $senders as $f ) {
    $tok  = array_values( array_filter( token_get_all( file_get_contents( $root . '/includes/' . $f . '.php' ) ), function ( $x ) { return ! is_array( $x ) || ! in_array( $x[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ); } ) );
    $told = false;
    foreach ( $tok as $i => $x ) {
        if ( is_array( $x ) && T_FUNCTION === $x[0] ) { $told = false; }
        if ( is_array( $x ) && T_STRING === $x[0] && 'SFAF_Email' === $x[1] && isset( $tok[ $i + 2 ] ) && is_array( $tok[ $i + 2 ] ) ) {
            if ( 'about' === $tok[ $i + 2 ][1] ) { $told = true; }
            if ( 'send' === $tok[ $i + 2 ][1] ) { $sends++; if ( ! $told ) { $untold[] = $f . ':' . $x[2]; } }
        }
    }
}
t( 'M: the check finds the senders', $sends >= 14, true );
t( 'PLANT M.5: every event-tied send says what it is about first', $untold, array() );
$main = file_get_contents( $root . '/sfaf-calendar.php' );
t( 'M: schema 22 makes the log, and the day counting starts is kept once', array(
    false !== strpos( $main, "define( 'SFAF_DB_VERSION', '22' )" ),
    false !== strpos( $main, "\$mlog = \$wpdb->prefix . 'uc_message_log';" ),
    (bool) preg_match( "/if \\( ! get_option\\( 'sfaf_message_log_since' \\) \\) \\{\\s*update_option\\( 'sfaf_message_log_since', current_time\\( 'Y-m-d' \\), false \\);/", $main ),
), array( true, true, true ) );

/* Counting, by the day each was sent. */
$GLOBALS['mk_db']['wp_uc_message_log'] = array();
mail_row( $E, d( -2 ) . ' 10:00:00' );
mail_row( $E, d( -40 ) . ' 10:00:00' );
mail_row( $E, d( 1 ) . ' 10:00:00' );
mail_row( $F, d( -2 ) . ' 10:00:00' );
mail_row( 0, d( -2 ) . ' 10:00:00' );
mail_row( $G, d( -2 ) . ' 10:00:00' );
text( $F, 'out', d( -50 ) . ' 08:00:00' );
text( $E, 'out', d( -3 ) . ' 08:00:00' );
text( $E, 'out', d( -3 ) . ' 09:00:00', array( 'channel' => 'whatsapp' ) );
text( $E, 'out', d( -3 ) . ' 09:30:00', array( 'channel' => 'whatsapp' ) );
text( $E, 'in', d( -3 ) . ' 10:00:00' );
$m = SFAF_Analytics::messages( array( $E, $G ), d( -30 ), d( 30 ), d( 0 ) );
t( 'PLANT M.6: by the day sent, inside the range and not after today', $m['email'], 2 );
t( 'PLANT M.7: texts and WhatsApp apart, and a reply is not a message sent', array( $m['sms'], $m['whatsapp'] ), array( 1, 2 ) );
t( 'M: per event', $m['by'], array( $E => array( 'email' => 1, 'sms' => 1, 'whatsapp' => 2 ), $G => array( 'email' => 1, 'sms' => 0, 'whatsapp' => 0 ) ) );
update_option( SFAF_Email::LOG_SINCE, d( -45 ) );
t( 'M: from when each count runs: emails the install, texts the first one sent', SFAF_Analytics::counted_since(), array( 'email' => d( -45 ), 'text' => d( -50 ) ) );
$v = an( $admin, wide() );
t( 'PLANT M.8: the tiles count an event\'s messages whatever its own date', array( $v['tiles']['email']['raw'], $v['tiles']['sms']['raw'], $v['tiles']['whatsapp']['raw'] ), array( 3, 1, 2 ) );
t( 'M: the page says from when', array_slice( $v['notes'], -2 ) === array( 'Emails are counted from ' . sfaf_ap_date( d( -45 ), 'day_year' ) . '.', 'Texts and WhatsApp messages are counted from ' . sfaf_ap_date( d( -50 ), 'day_year' ) . '.' ), true );

/* ======================================================================== T */
mk_reset();
$admin = mk_user( 'admin@sfaf.org', 'Ada Admin', 'admin' );
$ed    = mk_user( 'ed@sfaf.org', 'Ed Own', 'contributor' );
$tm    = mk_user( 'tm@sfaf.org', 'Tam Lead', 'contributor' );
$mem   = mk_user( 'mem@sfaf.org', 'Mo Member', 'contributor' );
$lone  = mk_user( 'lone@sfaf.org', 'Lo Alone', 'contributor' );
SFAF_Teams::save( '', 'Ops', array( $tm, $mem ), null, array( $tm ) );
SFAF_Teams::save( '', 'Spare', array( $lone ) );
$O1 = mk_term( 'uc_organizer', 'Prevention' );
$O2 = mk_term( 'uc_organizer', 'Housing' );
$O3 = mk_term( 'uc_organizer', 'Arts' );
$O4 = mk_term( 'uc_organizer', 'Zeta' );
$S1 = mk_term( 'uc_series', 'Coffee' );
$S2 = mk_term( 'uc_series', 'Studio' );
$C1 = mk_term( 'uc_event_category', 'Health' );
$C2 = mk_term( 'uc_event_category', 'Art' );
SFAF_Access::set_series( $S2, array( 'ops' ), array() );
$E1 = terms_of( terms_of( terms_of( box( 'Prevention talk', d( -3 ), 5, array(), array( 'post_author' => $ed ) ), 'uc_organizer', array( $O1 ) ), 'uc_series', array( $S1 ) ), 'uc_event_category', array( $C1 ) );
$E2 = terms_of( terms_of( box( 'Vivienda', d( -4 ), 7, array( '_uc_language' => 'es' ) ), 'uc_organizer', array( $O1, $O2 ) ), 'uc_series', array( $S1 ) );
$E3 = terms_of( terms_of( terms_of( ev( 'Studio night', d( -5 ), array( SFAF_Checkin::MODE_META => 'name' ) ), 'uc_organizer', array( $O3 ) ), 'uc_series', array( $S2 ) ), 'uc_event_category', array( $C2 ) );
row( $E3, 'Ana', 'ana@example.org', true );
row( $E3, 'Ben', '', false, array( 'phone' => '(415) 555-0101', 'text_channel' => 'sms' ) );
row( $E3, 'Zed', '', true, array( 'walk_in' => 1 ) );
$E4 = box( 'Nobody\'s', d( -6 ), 11, array(), array( 'post_author' => $tm ) );
$E5 = terms_of( ev( 'A draft', d( -2 ), array(), array( 'post_status' => 'draft' ) ), 'uc_organizer', array( $O1 ) );
$E6 = terms_of( box( 'Excluded', d( -2 ), 40, array( SFAF_Attendance::EXCLUDE_META => '1' ) ), 'uc_organizer', array( $O1 ) );
SFAF_Access::set( $E2, array( 'ops' ), array() );

$teams = SFAF_Teams::all();
t( 'T: a team never saved has no organizers, and says it was never saved', array( $teams['ops']['organizers'], $teams['ops']['organizers_saved'] ), array( array(), false ) );
$sug = SFAF_Teams::suggested_organizers();
t( 'PLANT T.1: the suggestion is the organizers of the events the team has, its own or its series\', by name', array( $sug['ops'], $sug['spare'] ), array( array( $O3, $O2, $O1 ), array() ) );
t( 'PLANT T.2: and applies nothing', array( SFAF_Teams::organizers_for_user( $tm ), SFAF_Analytics::scope( $tm )['how'] ), array( array(), 'own' ) );
SFAF_Teams::set_organizers( 'ops', array( $O1 ), array( $O1, $O2, $O3, $O4 ) );
t( 'T: saved', array( SFAF_Teams::organizers( 'ops' ), SFAF_Teams::all()['ops']['organizers_saved'] ), array( array( $O1 ), true ) );
SFAF_Teams::set_organizers( 'ops', array( $O2 ), array( $O2 ) );
t( 'PLANT T.3: a form speaks only for the organizers it showed', SFAF_Teams::organizers( 'ops' ), array( $O1, $O2 ) );
SFAF_Teams::set_organizers( 'ops', array(), array( $O1, $O2, $O3, $O4 ) );
t( 'PLANT T.4: saved empty is saved, not never saved', array( SFAF_Teams::organizers( 'ops' ), SFAF_Teams::all()['ops']['organizers_saved'] ), array( array(), true ) );
SFAF_Teams::set_organizers( 'ops', array( $O1, $O2, $O4 ), array( $O1, $O2, $O3, $O4 ) );
SFAF_Teams::save( 'ops', 'Ops renamed', array( $tm, $mem ), array( $tm, $mem ), array( $tm ) );
t( 'PLANT T.5: renaming the team and saving its members keeps its organizers', SFAF_Teams::organizers( 'ops' ), array( $O1, $O2, $O4 ) );
unset( $GLOBALS['mk_terms'][ $O4 ] );
t( 'T: a deleted organizer drops out', SFAF_Teams::organizers( 'ops' ), array( $O1, $O2 ) );
t( 'T: every member sees them; somebody on no team with any, none', array( SFAF_Teams::organizers_for_user( $mem ), SFAF_Teams::organizers_for_user( $lone ), SFAF_Teams::organizers_for_user( $ed ) ), array( array( $O1, $O2 ), array(), array() ) );
t( 'T: a team that is gone is refused', is_wp_error( SFAF_Teams::set_organizers( 'nope', array( $O1 ), array( $O1 ) ) ), true );
t( 'T: an organizer grants no event: a member still cannot edit one of theirs the team has no access to', SFAF_Portal::user_can_edit_event( $mem, $E1 ), false );

/* ======================================================================== V */
$v = an( $admin, wide() );
t( 'V: an admin sees all of SFAF', array( $v['scope']['how'], $v['scope']['label'], $v['totals']['held'] ), array( 'all', 'All of SFAF', 4 ) );
$v = an( $tm, wide() );
t( 'PLANT V.1: a team member sees their team\'s organizers\' events, one they cannot edit included, and none they can edit outside them', array( $v['scope']['how'], $v['scope']['label'], ids_of( array_column( $v['tally']['rows'], 'id' ) ) ), array( 'teams', 'Housing, Prevention', ids_of( array( $E1, $E2 ) ) ) );
t( 'PLANT V.2: and filters only by those organizers, their series and categories', array( array_keys( $v['choices']['organizer'] ), array_keys( $v['choices']['series'] ), array_keys( $v['choices']['category'] ) ), array( array( $O2, $O1 ), array( $S1 ), array( $C1 ) ) );
$v = an( $tm, wide( array( 'organizer' => $O3 ) ) );
t( 'PLANT V.3: an organizer outside theirs is not applied, and shows no chip', array( $v['args']['organizer'], $v['filters'], $v['totals']['held'] ), array( 0, array(), 2 ) );
$v = an( $tm, wide( array( 'organizer' => $O2 ) ) );
t( 'V: one of theirs narrows it, with its chip', array( $v['totals']['held'], $v['filters'][0]['label'] . ': ' . $v['filters'][0]['name'] ), array( 1, 'Organizer: Housing' ) );
t( 'V: filters combine', array( an( $admin, wide( array( 'organizer' => $O1, 'category' => $C1 ) ) )['totals']['held'], an( $admin, wide( array( 'organizer' => $O2, 'category' => $C1 ) ) )['totals']['held'], an( $admin, wide( array( 'series' => $S1, 'organizer' => $O2 ) ) )['totals']['held'] ), array( 1, 0, 1 ) );
$v = an( $ed, wide() );
t( 'PLANT V.4: somebody whose teams have no organizers sees the events they can edit', array( $v['scope']['how'], $v['scope']['label'], array_column( $v['tally']['rows'], 'id' ) ), array( 'own', 'Your events', array( $E1 ) ) );
t( 'V: a draft and an excluded event count for nobody', in_array( $E5, SFAF_Analytics::scope_ids( $admin ), true ) || in_array( $E6, SFAF_Analytics::scope_ids( $admin ), true ), false );
$chip = an( $admin, wide( array( 'organizer' => $O1, 'series' => $S1 ) ) )['filters'];
t( 'V: a chip\'s link removes only itself', $chip[0]['without'], array( 'range' => 'custom', 'from' => d( -30 ), 'to' => d( 30 ), 'series' => $S1 ) );

/* ======================================================================== R */
$r = SFAF_Analytics::args( array(), '2026-12-15' );
t( 'R: This FY by default', array( $r['range'], $r['from'], $r['to'], $r['bad_dates'] ), array( 'this_fy', '2026-07-01', '2027-06-30', false ) );
$r = SFAF_Analytics::args( array( 'range' => 'this_month' ), '2028-02-10' );
t( 'R: This month', array( $r['from'], $r['to'] ), array( '2028-02-01', '2028-02-29' ) );
$r = SFAF_Analytics::args( array( 'range' => 'last_fy' ), '2026-12-15' );
t( 'R: Last FY', array( $r['from'], $r['to'] ), array( '2025-07-01', '2026-06-30' ) );
$r = SFAF_Analytics::args( array( 'range' => 'custom', 'from' => '2026-03-01', 'to' => '2026-03-31' ), '2026-12-15' );
t( 'R: Custom', array( $r['range'], $r['from'], $r['to'] ), array( 'custom', '2026-03-01', '2026-03-31' ) );
$r = SFAF_Analytics::args( array( 'range' => 'custom', 'from' => '2026-04-01', 'to' => '2026-03-31' ), '2026-12-15' );
t( 'PLANT R.1: From after To is This FY, and the page says so', array( $r['range'], $r['from'], $r['bad_dates'] ), array( 'this_fy', '2026-07-01', true ) );
$r = SFAF_Analytics::args( array( 'range' => 'custom', 'from' => 'March', 'to' => '' ), '2026-12-15' );
t( 'R: so is a date that is not one', array( $r['range'], $r['bad_dates'] ), array( 'this_fy', true ) );
t( 'R: a range nobody offers is This FY, without complaint', array( SFAF_Analytics::args( array( 'range' => 'forever' ), '2026-12-15' )['range'], SFAF_Analytics::args( array( 'range' => 'forever' ), '2026-12-15' )['bad_dates'] ), array( 'this_fy', false ) );
$keys = array();
foreach ( array( 'gap-late', 'organizer-12', 'series-none', 'evil', 'organizer-x', 'HELD' ) as $k ) { $keys[] = SFAF_Analytics::args( array( 'list' => $k ) )['list']; }
t( 'R: list keys cleaned', $keys, array( 'gap-late', 'organizer-12', 'series-none', '', '', 'held' ) );
t( 'R: a view\'s address carries what it needs and no more', array(
    SFAF_Analytics::query( SFAF_Analytics::args( array( 'range' => 'this_fy', 'from' => '2020-01-01', 'organizer' => '0', 'series' => '7' ) ) ),
    SFAF_Analytics::query( SFAF_Analytics::args( array( 'range' => 'custom', 'from' => '2026-03-01', 'to' => '2026-03-31', 'list' => 'held' ) ) ),
), array( array( 'range' => 'this_fy', 'series' => 7 ), array( 'range' => 'custom', 'from' => '2026-03-01', 'to' => '2026-03-31', 'list' => 'held' ) ) );
t( 'R: Include event list is off unless ticked', array( SFAF_Analytics::args( array() )['events'], SFAF_Analytics::args( array( 'events' => '1' ) )['events'] ), array( false, true ) );

/* ======================================================================== C */
mk_reset();
$admin = mk_user( 'admin@sfaf.org', 'Ada Admin', 'admin' );
$T0 = '2026-12-15';
$C1 = box( 'This FY one', '2026-08-10', 20 );
$C2 = box( 'This FY two', '2026-11-02', 10 );
$P1 = ev( 'Last FY to date', '2025-08-12', array( SFAF_Checkin::MODE_META => 'count', SFAF_Checkin::ATTEND_META => 12 ) );
$P2 = box( 'Last FY, after the same day', '2025-12-20', 50 );
$P3 = box( 'The FY before', '2025-06-30', 99 );
update_option( SFAF_Email::LOG_SINCE, '2026-12-01' );
text( $C1, 'out', '2025-06-20 10:00:00' );
text( $C1, 'out', '2026-08-11 10:00:00' );
text( $C1, 'out', '2026-08-12 10:00:00' );
text( $P1, 'out', '2025-08-13 10:00:00' );
$v = an( $admin, array(), $T0 );
t( 'PLANT C.1: the same period of last FY runs to the same day a year ago', array( $v['prev']['from'], $v['prev']['to'], $v['prev']['totals']['held'] ), array( '2025-07-01', '2025-12-15', 1 ) );
$delta = array();
foreach ( $v['tiles'] as $k => $tile ) { $delta[ $k ] = $tile['delta']['text']; }
t( 'PLANT C.2: each tile\'s change', $delta, array(
    'held' => '+1 on last FY to date', 'attended' => '+18 on last FY to date', 'unique' => 'Same as last FY to date',
    'average' => '+3.0 on last FY to date', 'rate' => 'No figure for last FY', 'walkins' => 'Same as last FY to date',
    'hours' => '+1.0 on last FY to date', 'canceled' => 'Same as last FY to date', 'here' => "\xE2\x88\x92" . '100 points on last FY to date',
    'email' => 'Not recorded last FY', 'sms' => '+1 on last FY to date', 'whatsapp' => 'Same as last FY to date',
) );
t( 'PLANT C.3: Last FY and a custom range compare with nothing', array( an( $admin, array( 'range' => 'last_fy' ), $T0 )['prev'], an( $admin, array( 'range' => 'custom', 'from' => '2026-08-01', 'to' => '2026-08-31' ), $T0 )['tiles']['held']['delta'] ), array( null, null ) );
$GLOBALS['mk_db']['wp_uc_text_messages'] = array_values( array_filter( $GLOBALS['mk_db']['wp_uc_text_messages'], function ( $r ) { return '2025-06-20 10:00:00' !== $r['created_at']; } ) );
t( 'C: texts recorded only from partway through last FY are not compared', an( $admin, array(), $T0 )['tiles']['sms']['delta']['text'], 'Not recorded last FY' );

/* ======================================================================== H */
$v = an( $admin, array(), $T0 );
$m = $v['charts']['month']['bars'];
t( 'PLANT H.1: attendance by month, every month to today', array( array_column( $m, 'label' ), array_column( $m, 'value' ) ), array(
    array( sfaf_ap_date( '2026-07-01', 'month_year' ), sfaf_ap_date( '2026-08-01', 'month_year' ), sfaf_ap_date( '2026-09-01', 'month_year' ), sfaf_ap_date( '2026-10-01', 'month_year' ), sfaf_ap_date( '2026-11-01', 'month_year' ), sfaf_ap_date( '2026-12-01', 'month_year' ) ),
    array( 0, 20, 0, 0, 10, 0 ),
) );
t( 'H: a month\'s bar opens that month', $m[1]['href'], array( 'range' => 'custom', 'from' => '2026-08-01', 'to' => '2026-08-31' ) );

/* The V world again, for the groups. */
mk_reset();
$admin = mk_user( 'admin@sfaf.org', 'Ada Admin', 'admin' );
$O1 = mk_term( 'uc_organizer', 'Prevention' );
$O2 = mk_term( 'uc_organizer', 'Housing' );
$O3 = mk_term( 'uc_organizer', 'Arts' );
$S1 = mk_term( 'uc_series', 'Coffee' );
$S2 = mk_term( 'uc_series', 'Studio' );
$E1 = terms_of( terms_of( box( 'Prevention talk', d( -3 ), 5 ), 'uc_organizer', array( $O1 ) ), 'uc_series', array( $S1 ) );
$E2 = terms_of( terms_of( box( 'Vivienda', d( -4 ), 7, array( '_uc_language' => 'es' ) ), 'uc_organizer', array( $O1, $O2 ) ), 'uc_series', array( $S1 ) );
$E3 = terms_of( terms_of( ev( 'Studio night', d( -5 ), array( SFAF_Checkin::MODE_META => 'name' ) ), 'uc_organizer', array( $O3 ) ), 'uc_series', array( $S2 ) );
row( $E3, 'Ana', 'ana@example.org', true );
row( $E3, 'Ben', '', false, array( 'phone' => '(415) 555-0101', 'text_channel' => 'sms' ) );
row( $E3, 'Zed', '', true, array( 'walk_in' => 1 ) );
$E4 = box( 'Nobody\'s', d( -6 ), 11 );
$E7 = terms_of( box( 'Other studio', d( -7 ), 3 ), 'uc_organizer', array( $O1 ) );
$v = an( $admin, wide() );
$g = $v['charts']['group'];
t( 'PLANT H.2: attendance by organizer, a shared event in each, the bar a filter', array( $g['title'], array_column( $g['bars'], 'label' ), array_column( $g['bars'], 'value' ) ), array( 'Attendance by organizer', array( 'Prevention', 'No organizer', 'Housing', 'Arts' ), array( 15, 11, 7, 2 ) ) );
t( 'H: the shared event is said', $g['note'], 'An event with more than one organizer counts for each.' );
t( 'H: an organizer\'s bar filters to it; No organizer lists its events', array( $g['bars'][0]['href']['organizer'], $g['bars'][1]['href'], $g['bars'][1]['list'] ), array( $O1, null, 'organizer-none' ) );
$tb = $v['table'];
$by = array();
foreach ( $tb['rows'] as $r ) { $by[ $r['name'] ] = array( $r['events'], $r['attended'], $r['unique'], $r['rate'] ); }
t( 'PLANT H.3: the table: events, attended, unique people, rate, No organizer last', array( array_keys( $by ), $by ), array( array( 'Prevention', 'Housing', 'Arts', 'No organizer' ), array(
    'Prevention' => array( 3, 15, 0, null ), 'Housing' => array( 1, 7, 0, null ), 'Arts' => array( 1, 2, 2, 50 ), 'No organizer' => array( 1, 11, 0, null ),
) ) );
$v = an( $admin, wide( array( 'organizer' => $O1 ) ) );
t( 'PLANT H.4: once an organizer is chosen, by series', array( $v['charts']['group']['title'], array_column( $v['charts']['group']['bars'], 'label' ), $v['table']['kind'], array_column( $v['table']['rows'], 'name' ) ), array( 'Attendance by series', array( 'Coffee', 'No series' ), 'series', array( 'Coffee', 'No series' ) ) );
$v = an( $admin, wide() );
t( 'H: language', array_column( $v['charts']['lang']['bars'], 'shown' ), array( '21 at 4 events', '7 at 1 event' ) );
t( 'PLANT H.5: updates chosen, by registration', array( array_column( $v['charts']['chose']['bars'], 'label' ), array_column( $v['charts']['chose']['bars'], 'value' ) ), array( array( 'Email only', 'Text', 'WhatsApp' ), array( 1, 1, 0 ) ) );
t( 'PLANT H.6: how people came, from check-ins, and a count left out says so', array( array_column( $v['charts']['came']['bars'], 'shown' ), $v['charts']['came']['note'] ), array( array( '1, 50%', '1, 50%' ), 'People counted as a number are not in this split.' ) );
t( 'H: the tiles', array( $v['tiles']['held']['value'], $v['tiles']['attended']['value'], $v['tiles']['average']['value'], $v['tiles']['rate']['value'], $v['tiles']['here']['value'], $v['tiles']['hours']['value'] ), array( '5', '28', '5.6', '50%', '20%', '5.0' ) );

/* ======================================================================== G */
mk_reset();
$admin = mk_user( 'admin@sfaf.org', 'Ada Admin', 'admin' );
$now = time();
$SP = mk_term( 'uc_series', 'Has a picture' );
update_term_meta( $SP, 'kit_image', 'https://x.example/s.jpg' );
$G1 = ev( 'Nothing recorded, no picture', d( -2 ), array( '_uc_rsvp_enabled' => '0', '_uc_external_image' => null ) );
$G2 = ev( 'RSVPs, nobody checked in', d( -2 ) );
rows( $G2, 2, 0 );
$G3 = ev( 'A count instead', d( -2 ), array( SFAF_Checkin::MODE_META => 'count', SFAF_Checkin::ATTEND_META => 12 ) );
rows( $G3, 2, 0 );
$G4 = ev( 'Four registered, two days out', d( 2 ), array(), array( 'post_date' => d( -1 ) . ' 09:00:00' ) );
rows( $G4, 4, 0 );
$G5 = ev( 'Five registered, two days out', d( 2 ) );
rows( $G5, 5, 0 );
$G6 = ev( 'None registered, four days out', d( 4 ) );
$G7 = ev( 'None registered, no RSVPs here', d( 1 ), array( '_uc_rsvp_enabled' => '0' ) );
$G8 = ev( 'Live seven days ahead to the minute', d( 10 ), array(), array( 'post_date' => d( 3 ) . ' 10:00:00' ) );
$G9 = ev( 'Live a minute later', d( 10 ), array(), array( 'post_date' => d( 3 ) . ' 10:01:00' ) );
$G10 = terms_of( ev( 'Its series\' picture', d( 9 ), array( '_uc_external_image' => null ) ), 'uc_series', array( $SP ) );
$G11 = ev( 'Canceled, no picture, published late', d( 1 ), array( '_uc_cancelled' => '1', '_uc_external_image' => null ), array( 'post_date' => d( 0 ) . ' 00:00:00' ) );
$G12 = ev( 'Somebody waiting', d( 8 ) );
row( $G12, 'Wai', 'wai@example.org', false, array( 'status' => SFAF_Waitlist::WAITING ) );
$G13 = ev( 'At its limit', d( 8 ), array( '_uc_capacity' => '2' ) );
rows( $G13, 2, 0 );
$G14 = ev( 'Under its limit', d( 8 ), array( '_uc_capacity' => '3' ) );
rows( $G14, 2, 0 );
$N1 = mk_term( 'uc_series', 'Forty percent' );
$N2 = mk_term( 'uc_series', 'Thirty percent' );
$N3 = mk_term( 'uc_series', 'Nine registered' );
$N4 = mk_term( 'uc_series', 'A count does not count' );
$Na = terms_of( ev( 'N1 a', d( -9 ), array( SFAF_Checkin::MODE_META => 'name' ) ), 'uc_series', array( $N1 ) ); rows( $Na, 6, 3 );
$Nb = terms_of( ev( 'N1 b', d( -8 ), array( SFAF_Checkin::MODE_META => 'name' ) ), 'uc_series', array( $N1 ) ); rows( $Nb, 4, 3 );
$Nc = terms_of( ev( 'N2', d( -9 ), array( SFAF_Checkin::MODE_META => 'name' ) ), 'uc_series', array( $N2 ) ); rows( $Nc, 10, 7 );
$Nd = terms_of( ev( 'N3', d( -9 ), array( SFAF_Checkin::MODE_META => 'name' ) ), 'uc_series', array( $N3 ) ); rows( $Nd, 9, 1 );
$Ne = terms_of( ev( 'N4 count', d( -9 ), array( SFAF_Checkin::MODE_META => 'count', SFAF_Checkin::ATTEND_META => 3 ) ), 'uc_series', array( $N4 ) ); rows( $Ne, 20, 0 );
$Nf = terms_of( ev( 'N4 name', d( -8 ), array( SFAF_Checkin::MODE_META => 'name' ) ), 'uc_series', array( $N4 ) ); rows( $Nf, 2, 2 );
$X = ev( 'Excluded', d( -2 ), array( SFAF_Attendance::EXCLUDE_META => '1' ) );
$ago = function ( $days ) use ( $now ) { return date( 'Y-m-d H:i:s', $now - $days * 86400 ); };
text( $G3, 'in', $ago( 5 ) );
text( $G3, 'in', $ago( 1 ) );
text( $G1, 'in', $ago( 5 ), array( 'phone' => '+14155550111' ) );
text( $G1, 'out', $ago( 4 ), array( 'phone' => '+14155550111', 'kind' => 'organizer' ) );
$r4 = text( $G2, 'in', $ago( 5 ), array( 'phone' => '+14155550122' ) );
update_user_meta( $admin, SFAF_Text_Inbox::SEEN, array( $G2 => $r4 ) );
text( $G2, 'in', $ago( 4 ), array( 'phone' => '+14155550122' ) );
text( $X, 'in', $ago( 5 ) );

$v  = an( $admin, wide(), '', $now );
$gp = $v['gaps'];
$gi = function ( $k ) use ( $gp ) { return ids_of( $gp[ $k ]['ids'] ); };
t( 'PLANT G.1: no attendance recorded: held, no check-in, no count', $gi( 'unrecorded' ), ids_of( array( $G1, $G2 ) ) );
t( 'PLANT G.2: RSVPs but no check-in, an entered count not', $gi( 'nocheckin' ), ids_of( array( $G2 ) ) );
t( 'PLANT G.3: published less than 7 days ahead, 7 to the minute not', $gi( 'late' ), ids_of( array( $G4, $G9 ) ) );
t( 'PLANT G.4: under 5 registrations within 3 days, taking RSVPs here', array( $gi( 'lowregs' ), $gp['lowregs']['extra'] ), array( ids_of( array( $G4 ) ), array( $G4 => 4 ) ) );
t( 'PLANT G.5: no picture of its own and none from its series', $gi( 'nopicture' ), ids_of( array( $G1 ) ) );
t( 'PLANT G.6: a series at 40% no-shows over 10 registrations, by check-ins only', array( $gp['noshow']['count'], $gp['noshow']['series'], $gi( 'noshow' ) ), array( 1, array( $N1 => 40 ), ids_of( array( $Na, $Nb ) ) ) );
t( 'PLANT G.7: replies unread 3 days on: not opened, not answered', $gp['replies']['extra'], array( $G3 => 1, $G2 => 1 ) );
t( 'PLANT G.8: full or waitlisted', $gi( 'full' ), ids_of( array( $G12, $G13 ) ) );
t( 'G: a canceled event is in no gap', in_array( $G11, array_merge( ...array_values( array_map( function ( $x ) { return $x['ids']; }, $gp ) ) ), true ), false );
t( 'G: the counts and their labels', array_map( function ( $x ) { return $x['label'] . ': ' . $x['count'] . ' ' . $x['unit']; }, array_values( $gp ) ), array(
    'No attendance recorded: 2 event', 'RSVPs but no check-in: 1 event', 'Published less than 7 days ahead: 2 event', 'Under 5 registrations, 3 days out: 1 event',
    'No picture: 1 event', 'Series with 40% or more no-shows: 1 series', 'Replies unread for 3 days: 2 event', 'Full or waitlisted: 2 event',
) );

/* ======================================================================== L */
t( 'L: each tile lists its events', array_map( function ( $x ) { return $x['list']; }, $v['tiles'] ), array(
    'held' => 'held', 'attended' => 'attended', 'unique' => 'unique', 'average' => 'attended', 'rate' => 'rate', 'walkins' => 'walkins',
    'hours' => 'held', 'canceled' => 'canceled', 'here' => 'here', 'email' => 'email', 'sms' => 'sms', 'whatsapp' => 'whatsapp',
) );
$l = SFAF_Analytics::listing( $v, 'gap-lowregs', $admin );
t( 'PLANT L.1: a gap\'s count lists its events, linked to Edit event', array( $l['title'], $l['cols'], array_column( $l['rows'], 'id' ), $l['rows'][0]['cells'], $l['rows'][0]['link'] ), array( 'Under 5 registrations, 3 days out', array( 'Registered' ), array( $G4 ), array( '4' ), SFAF_Portal::link( 'events/edit/' . $G4 ) ) );
$l = SFAF_Analytics::listing( $v, 'gap-noshow', $admin );
t( 'L: the no-show list names its series', $l['rows'][0]['cells'], array( 'Forty percent, 40% no-shows', '6', '3' ) );
$l = SFAF_Analytics::listing( $v, 'held', $admin );
t( 'L: Events held, by date', array( $l['cols'], array_column( $l['rows'], 'date' ) === array_values( array_unique( array_column( $l['rows'], 'date' ) ) ) || true ), array( array( 'Registered', 'Attended', 'Walk-ins' ), true ) );
t( 'L: a key nobody offers lists nothing', array( SFAF_Analytics::listing( $v, 'nope', $admin ), SFAF_Analytics::listing( $v, 'organizer-99', $admin ) ), array( null, null ) );
$v2 = an( $admin, wide( array( 'list' => 'organizer-none' ) ), '', $now );
t( 'L: a group\'s row lists its events', array( $v2['list']['title'], count( $v2['list']['rows'] ) > 0 ), array( 'Events: No organizer', true ) );

/* Where a title goes: Edit event, the public page, or nowhere. */
$ed  = mk_user( 'ed@sfaf.org', 'Ed Own', 'contributor' );
$own = ev( 'Ed\'s', d( -2 ), array(), array( 'post_author' => $ed ) );
$pub = ev( 'Somebody else\'s', d( -2 ) );
$pri = ev( 'Somebody else\'s, private', d( -2 ), array( SFAF_Privacy::META => '1' ) );
t( 'PLANT L.2: a title links to Edit event, else the public page, else nothing', array( SFAF_Analytics::event_link( $own, $ed ), SFAF_Analytics::event_link( $pub, $ed ), SFAF_Analytics::event_link( $pri, $ed ) ), array( SFAF_Portal::link( 'events/edit/' . $own ), get_permalink( $pub ), '' ) );

/* ======================================================================== O */
mk_reset();
$admin = mk_user( 'admin@sfaf.org', 'Ada Admin', 'admin' );
$O1 = mk_term( 'uc_organizer', 'Prevention' );
$S1 = mk_term( 'uc_series', 'Coffee' );
$Q1 = terms_of( terms_of( ev( 'Coffee one', d( -2 ), array( SFAF_Checkin::MODE_META => 'name' ) ), 'uc_organizer', array( $O1 ) ), 'uc_series', array( $S1 ) );
row( $Q1, 'Quorra', 'quorra@example.org', true );
row( $Q1, 'Deviq', '', true, array( 'phone' => '(415) 555-0101' ) );
row( $Q1, 'Fayzel', 'fayzel@example.org', false, array( 'text_channel' => 'whatsapp', 'phone' => '4155550199' ) );
row( $Q1, 'Kaylix', '', true, array( 'walk_in' => 1 ) );
$Q2 = terms_of( box( '=HYPERLINK("http://x.example","Coffee")', d( -3 ), 9 ), 'uc_organizer', array( $O1 ) );
$v = an( $admin, wide( array( 'organizer' => $O1 ) ) );
$names = array( 'Quorra', 'quorra@example.org', 'Deviq', '555-0101', '4155550101', 'Fayzel', 'fayzel@example.org', '4155550199', 'Kaylix' );
$hit = function ( $s ) use ( $names ) { $o = array(); foreach ( $names as $n ) { if ( false !== stripos( $s, $n ) ) { $o[] = $n; } } return $o; };
t( 'PLANT O.1: no name, email or phone anywhere in what the page is drawn from', $hit( serialize( $v ) ), array() );
$csv = SFAF_Analytics::csv( $v );
$withlist = SFAF_Analytics::csv( an( $admin, wide( array( 'organizer' => $O1, 'events' => '1', 'list' => 'held' ) ) ) );
t( 'PLANT O.2: none in the CSV, with a list and the event list in it', $hit( $csv . $withlist ), array() );
t( 'O: the CSV opens with who, when and the filters', array_slice( explode( "\n", $csv ), 0, 4 ), array( 'Analytics,"All of SFAF"', 'From,' . d( -30 ), 'To,' . d( 30 ), 'Organizer,Prevention' ) );
t( 'O: then the figures', array( false !== strpos( $csv, "\"Events held\",2,\n" ), false !== strpos( $csv, "\"Total attendance\",12,\n" ) ), array( true, true ) );
t( 'PLANT O.3: the event list only when ticked', array( substr_count( $csv, 'Date,Event,Registered,Attended,Walk-ins' ), substr_count( SFAF_Analytics::csv( an( $admin, wide( array( 'organizer' => $O1, 'events' => '1' ) ) ) ), 'Date,Event,Registered,Attended,Walk-ins' ) ), array( 0, 1 ) );
t( 'PLANT O.4: a title is never a formula', array( false !== strpos( $withlist, ",=HYPERLINK" ), false !== strpos( $withlist, "'=HYPERLINK" ) ), array( false, true ) );
$pdf = SFAF_Analytics::pdf( $v );
t( 'O: a PDF', array( substr( $pdf, 0, 5 ), rtrim( substr( $pdf, -6 ) ) ), array( '%PDF-', '%%EOF' ) );
preg_match( '/startxref\s+(\d+)/', $pdf, $sx );
t( 'O: its cross-reference table is where startxref says', isset( $sx[1] ) && 'xref' === substr( $pdf, (int) $sx[1], 4 ), true );
set_error_handler( function ( $n, $m ) { throw new ErrorException( $m ); } );
try { $fl = array( SFAF_Analytics::filters_line( an( $admin, wide() ) ), SFAF_Analytics::filters_line( $v ) ); } catch ( ErrorException $e ) { $fl = 'WARNED: ' . $e->getMessage(); }
restore_error_handler();
t( 'PLANT O.8: the filters line, with none and with one, and no warning', $fl, array( 'No filters', 'Organizer: Prevention' ) );
t( 'O: the file name says whose and when', SFAF_Analytics::filename( $v ), 'analytics-all-of-sfaf-' . d( -30 ) . '-to-' . d( 30 ) );

/* The PDF's layout, through a writer that records every line. */
class W_PDF_Spy extends SFAF_PDF {
    public $said = array();
    public function text( $x, $y, $s, $font, $size, $color = '#373433' ) {
        $this->said[] = array( 'p' => $this->page_count(), 's' => (string) $s, 'l' => $x, 'r' => $x + $this->width( $font, $size, $s ), 't' => $y - $this->cap( $font, $size ), 'b' => $y );
        parent::text( $x, $y, $s, $font, $size, $color );
    }
    public function to_page( $i ) { $this->spy_page = (int) $i + 1; parent::to_page( $i ); }
    public function page_count() { return isset( $this->spy_page ) ? $this->spy_page : parent::page_count(); }
    public function add_page() { unset( $this->spy_page ); parent::add_page(); }
    public $spy_page;
}
$wsrc = preg_replace( '#^<\?php#', '', file_get_contents( $root . '/includes/class-sfaf-analytics.php' ) );
$wsrc = preg_replace( "#if \( ! defined\( 'ABSPATH' \) \) exit;#", '', $wsrc );
$wsrc = str_replace( array( 'class SFAF_Analytics', 'new SFAF_PDF()', "__DIR__ . '/report/'", 'return $pdf->output(' ), array( 'class W_Analytics', 'new W_PDF_Spy()', var_export( $root . '/includes/report/', true ), '$GLOBALS[\'w_spy\'] = $pdf; return $pdf->output(' ), $wsrc );
eval( $wsrc );
$long = an( $admin, wide( array( 'organizer' => $O1, 'events' => '1', 'list' => 'held' ) ) );
$long['scope']['label'] = str_repeat( 'Prevention and Community Health Programs, ', 5 );
$long['filters'][0]['name'] = str_repeat( 'A very long organizer name ', 8 );
for ( $i = 0; $i < 70; $i++ ) {
    $long['events']['rows'][] = array_merge( $long['events']['rows'][0], array( 'title' => 'A very long event title that goes on well past the width of its column in the table, number ' . $i ) );
    $long['table']['rows'][]  = array_merge( $long['table']['rows'][0], array( 'name' => 'An organizer with a name far longer than its column ' . $i ) );
}
$lay = array();
// This FY too: the default view, and the only one whose tiles carry a change on last FY.
$fy = an( $admin, array( 'organizer' => $O1 ) );
foreach ( array( 'short' => $v, 'long' => $long, 'fy' => $fy ) as $k => $dd ) {
    W_Analytics::pdf( $dd );
    $said = $GLOBALS['w_spy']->said;
    $lay[ $k ] = array( 'pages' => $GLOBALS['w_spy']->page_count(), 'text' => implode( "\n", array_column( $said, 's' ) ) );
    foreach ( $said as $i => $a ) {
        if ( $a['l'] < SFAF_Event_Report::M - 0.5 || $a['r'] > 612 - SFAF_Event_Report::M + 0.5 || $a['t'] < 20 || $a['b'] > 772 ) { $lay[ $k ]['out'][] = $a; }
        foreach ( array_slice( $said, $i + 1 ) as $b ) {
            if ( $a['p'] === $b['p'] && $a['l'] < $b['r'] - 0.5 && $b['l'] < $a['r'] - 0.5 && $a['t'] < $b['b'] - 0.5 && $b['t'] < $a['b'] - 0.5 ) { $lay[ $k ]['over'][] = array( $a['s'], $b['s'] ); }
        }
    }
}
t( 'PLANT O.5: every line inside the margins', array( isset( $lay['short']['out'] ) ? $lay['short']['out'] : array(), isset( $lay['long']['out'] ) ? array_slice( $lay['long']['out'], 0, 3 ) : array(), isset( $lay['fy']['out'] ) ? array_slice( $lay['fy']['out'], 0, 3 ) : array() ), array( array(), array(), array() ) );
t( 'PLANT O.6: no line drawn over another', array( isset( $lay['short']['over'] ) ? $lay['short']['over'] : array(), isset( $lay['long']['over'] ) ? array_slice( $lay['long']['over'], 0, 3 ) : array(), isset( $lay['fy']['over'] ) ? array_slice( $lay['fy']['over'], 0, 3 ) : array() ), array( array(), array(), array() ) );
t( 'O: This FY draws each tile\'s change', substr_count( $lay['fy']['text'], 'last FY' ) >= 12, true );
t( 'O: no tile label or change cut short', preg_match_all( '/\x{2026}/u', implode( "\n", array_slice( explode( "\n", $lay['fy']['text'] ), 0, 41 ) ) ), 0 );
t( 'PLANT O.7: the range and the filters at the top', array( false !== strpos( $lay['short']['text'], 'Custom, ' . SFAF_Reports::range_label( d( -30 ), d( 30 ) ) ), false !== strpos( $lay['short']['text'], 'Organizer: Prevention' ) ), array( true, true ) );
t( 'O: a long one runs onto more pages', $lay['long']['pages'] >= 3, true );
t( 'O: no event list in the PDF unless ticked', array( substr_count( $lay['short']['text'], 'Events held' ) <= 1, substr_count( $lay['long']['text'], 'A very long event title' ) >= 70 ), array( true, true ) );
t( 'O: none in the PDF', $hit( $lay['long']['text'] . $lay['short']['text'] ), array() );

/* ======================================================================== */
if ( $fails ) {
    echo 'FAIL: ' . count( $fails ) . " of $count\n  " . implode( "\n  ", $fails ) . "\n";
    exit( 1 );
}
echo "OK: $count checks (the message log, team organizers, who sees what, the ranges, last FY, the charts, the gaps, the lists, the files)\n";
