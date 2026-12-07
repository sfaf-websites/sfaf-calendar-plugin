<?php
/**
 * 3.148.0, WHAT A TEST CAN SETTLE WITHOUT A BROWSER.
 *
 *     php .claude/release-31480-test.php
 *
 * The real SFAF_RSVP, SFAF_Checkin, SFAF_Questions, SFAF_PDF, SFAF_Event_Report
 * and SFAF_Team_Alerts on mail-kit.php's table model. SFAF_Texts is the real
 * e164() and channel_label() lifted out of its file, with texts switched on.
 *
 *   W  Add attendee: registered, checked in, marked walk_in; a first and a
 *      last name required, an email optional and checked, one already
 *      registered refused; Text or WhatsApp needs a number and the consent
 *      tick; the event's questions all optional, an answer kept; a full event
 *      and one with a waitlist take one more; nothing sent and
 *      uc_rsvp_submitted not fired; by name the attendance figure moves, a
 *      typed count does not
 *   C  the CSV: Checked In, Check-in Time and Walk-in on every row
 *   R  the report: its figures; names only with neither box, emails and
 *      phones only when ticked; the Walk-in mark; a PDF whose cross-reference
 *      table points at every object; the route asks the event gate
 *   N  Change notifications: the label on Users & Teams, no "Team admin" left
 *      on screen; the email's closing line names the team or teams
 *   M  the RSVP page: the green Add attendee above the registrations, the
 *      dialog's fields, Post-event report with both boxes off
 *
 * PLANT W, C, R, N and M in plant-31480.php.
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
$tpl  = file_get_contents( $root . '/includes/sfaf-template-functions.php' );
$port = file_get_contents( $root . '/includes/class-sfaf-portal.php' );
$txt  = file_get_contents( $root . '/includes/class-sfaf-texts.php' );
eval( mk_lift( $tpl, 'function sfaf_rsvp_status_label(' ) );
if ( ! function_exists( 'sanitize_file_name' ) ) { function sanitize_file_name( $s ) { return $s; } }
if ( ! function_exists( 'wp_specialchars_decode' ) ) { function wp_specialchars_decode( $s, $q = ENT_NOQUOTES ) { return htmlspecialchars_decode( (string) $s, ENT_QUOTES ); } }

/* Texts on: the real number check and labels, both channels offered. */
eval( 'class SFAF_Texts { public static function form_channels() { return array( "sms", "whatsapp" ); }'
    . mk_lift( $txt, 'public static function e164(' )
    . mk_lift( $txt, 'public static function channel_label(' )
    . mk_lift( $txt, 'public static function clean_channel(' )
    . mk_lift( $txt, 'public static function needs_number(' )
    . '}' );
require_once $root . '/includes/class-sfaf-pdf.php';
require_once $root . '/includes/class-sfaf-event-report.php';
require_once $root . '/includes/class-sfaf-team-alerts.php';

$fired = 0;
add_action( 'uc_rsvp_submitted', function () use ( &$fired ) { $fired++; } );

function w_event( $meta = array() ) {
    $id = mk_post( array( 'post_title' => 'Coffee social' ) );
    foreach ( array_merge( array( '_uc_event_date' => date( 'Y-m-d', strtotime( '+1 day' ) ), '_uc_start_time' => '18:00', '_uc_end_time' => '19:30',
        '_uc_location' => '1035 Market St', '_uc_rsvp_enabled' => '1', '_uc_capacity' => '2' ), $meta ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
    return $id;
}
function w_rows( $event ) {
    return array_values( array_filter( $GLOBALS['mk_db']['wp_uc_rsvps'], function ( $r ) use ( $event ) { return (int) $r['event_id'] === (int) $event; } ) );
}
function w_last( $event ) { $r = w_rows( $event ); return $r ? end( $r ) : null; }
function w_add( $event, $fields ) {
    return SFAF_RSVP::add_walk_in( $event, array_merge( array( 'first_name' => 'Zoë', 'last_name' => 'Walker', 'email' => '', 'phone' => '' ), $fields ) );
}

/* ======================================================================== W */
mk_reset();
$rsvp = new SFAF_RSVP();
$E = w_event();
$rsvp->submit( array( 'event_id' => $E, 'first_name' => 'Ana', 'last_name' => 'Lopez', 'email' => 'ana@example.org', 'phone' => '', 'no_email' => false ) );
$rsvp->submit( array( 'event_id' => $E, 'first_name' => 'Ben', 'last_name' => 'Okafor', 'email' => 'ben@example.org', 'phone' => '', 'no_email' => false ) );
t( 'W: the control: a form registration fires uc_rsvp_submitted', $fired, 2 );
t( 'W: the event is full', sfaf_event_full( $E ), true );
$mail_before = count( $GLOBALS['mk_mail'] );
$fired = 0;

$got = w_add( $E, array() );
t( 'W: a walk-in on a full event is added', ! empty( $got['success'] ), true );
$z = w_last( $E );
t( 'PLANT W.1: registered', $z['status'], 'confirmed' );
t( 'PLANT W.2: checked in at once', ! empty( $z['checked_in_at'] ), true );
t( 'PLANT W.3: marked Walk-in', (int) $z['walk_in'], 1 );
t( 'W: the names kept', array( $z['first_name'], $z['last_name'], $z['name'] ), array( 'Zoë', 'Walker', 'Zoë Walker' ) );
t( 'PLANT W.4: nothing sent', count( $GLOBALS['mk_mail'] ), $mail_before );
t( 'PLANT W.4: uc_rsvp_submitted not fired', $fired, 0 );
t( 'W: three registered now', sfaf_get_rsvp_count( $E ), 3 );
t( 'PLANT W.5: by name, the attendance figure moves', SFAF_Checkin::attendance( $E ), 1 );

t( 'PLANT W.6: no last name is refused', w_add( $E, array( 'last_name' => '  ' ) ), array( 'success' => false, 'message' => 'Enter a first name and a last name.' ) );
t( 'W: no first name is refused', empty( w_add( $E, array( 'first_name' => '' ) )['success'] ), true );
t( 'W: a bad email is refused', w_add( $E, array( 'email' => 'not an address' ) )['message'], 'Check the email address, or leave it empty.' );
t( 'PLANT W.7: somebody registered with that email is refused', w_add( $E, array( 'email' => 'ana@example.org' ) )['message'], 'Somebody with that email address is already registered. Check them in from the list.' );
$before = count( w_rows( $E ) );
t( 'PLANT W.8: Text with no number is refused', w_add( $E, array( 'text_channel' => 'sms' ) )['message'], 'Enter a phone number for updates by text or WhatsApp.' );
t( 'PLANT W.9: Text with a number and no tick is refused', w_add( $E, array( 'text_channel' => 'sms', 'phone' => '415 555 0101' ) )['message'], 'Tick the box under Text or WhatsApp, or choose No updates.' );
t( 'W: nothing stored by a refusal', count( w_rows( $E ) ), $before );
$ok = w_add( $E, array( 'first_name' => 'Kai', 'last_name' => 'Lee', 'email' => 'kai@example.org', 'text_channel' => 'whatsapp', 'phone' => '415 555 0101', 'consent' => true ) );
$k  = w_last( $E );
t( 'W: WhatsApp with a number and the tick is kept', array( ! empty( $ok['success'] ), $k['text_channel'], $k['phone'], $k['email'] ), array( true, 'whatsapp', '(415) 555-0101', 'kai@example.org' ) );
t( 'W: a channel the form does not offer is dropped', ( function () use ( $E ) { w_add( $E, array( 'first_name' => 'Pat', 'text_channel' => 'pigeon', 'phone' => '415 555 0102' ) ); return w_last( $E )['text_channel']; } )(), '' );
t( 'W: still nothing sent', count( $GLOBALS['mk_mail'] ), $mail_before );

// A waitlist, and a required question.
$Q = w_event( array( '_uc_waitlist' => '1', '_uc_capacity' => '1' ) );
update_post_meta( $Q, '_uc_questions', SFAF_Questions::normalize( array( array( 'id' => 'q1', 'text' => 'How did you hear?', 'style' => 'one', 'required' => true,
    'options' => array( array( 'id' => 'o1', 'text' => 'A friend', 'more' => false ), array( 'id' => 'o2', 'text' => 'Other', 'more' => true ) ) ) ) ) );
$qs = SFAF_Questions::for_event( $Q );
t( 'W: the question is stored as required', isset( $qs[0] ) && ! empty( $qs[0]['required'] ), true );
// Stored ids are the store's own, never the ones handed in.
$q1 = $qs[0]['id']; $o1 = $qs[0]['options'][0]['id']; $o2 = $qs[0]['options'][1]['id'];
t( 'W: the form still requires it', isset( SFAF_Questions::clean( $Q, '', array(), array() )['error'] ), true );
$rsvp->submit( array( 'event_id' => $Q, 'first_name' => 'Ana', 'last_name' => 'Lopez', 'email' => 'ana@example.org', 'phone' => '', 'no_email' => false, 'answers' => array( $q1 => $o1 ) ) );
t( 'W: the form registration answered and went in', count( w_rows( $Q ) ), 1 );
t( 'PLANT W.10: a walk-in need not answer', ! empty( w_add( $Q, array() )['success'] ), true );
t( 'W: on an event with a waitlist, registered, not waitlisted', w_last( $Q )['status'], 'confirmed' );
w_add( $Q, array( 'first_name' => 'Kai', 'last_name' => 'Lee', 'answers' => array( $q1 => array( $o2 ) ), 'answers_more' => array( $q1 => array( $o2 => 'A poster' ) ) ) );
$kid = (int) w_last( $Q )['id'];
$ans = array_values( array_filter( $GLOBALS['mk_db']['wp_uc_rsvp_answers'], function ( $a ) use ( $kid ) { return (int) $a['rsvp_id'] === $kid; } ) );
t( 'W: an answer given is kept', isset( $ans[0] ) ? array( $ans[0]['option_text'], $ans[0]['more_text'] ) : null, array( 'Other', 'A poster' ) );

// A typed count is left as typed.
$CNT = w_event( array( SFAF_Checkin::MODE_META => 'count', SFAF_Checkin::ATTEND_META => '14' ) );
w_add( $CNT, array() );
t( 'W: a typed count is not moved by a walk-in', SFAF_Checkin::attendance( $CNT ), 14 );

/* ======================================================================== C */
$csv = mk_lift( $port, 'private function export_rsvps_csv(' );
preg_match( "#fputcsv\( \\\$out, array\( ('[^)]*') \) \);#", $csv, $hm );
$heads = $hm ? array_map( function ( $h ) { return trim( $h, " '" ); }, explode( ',', $hm[1] ) ) : array();
t( 'PLANT C.1: the CSV headings', $heads, array( 'Event', 'First Name', 'Last Name', 'Email', 'Phone', 'Status', 'Date Registered', 'Checked In', 'Check-in Time', 'Walk-in' ) );
t( 'PLANT C.2: every row writes the three', false !== strpos( $csv, "\$in ? 'Yes' : 'No', \$in ? \$this->csv( \$r->checked_in_at ) : '', ! empty( \$r->walk_in ) ? 'Yes' : 'No'," ), true );
// The row as many values as headings: run the row's array on one walk-in.
if ( preg_match( '#fputcsv\( \$out, array\(\s*(\$this->csv\( \$title \).*?)\s*\) \);#s', $csv, $rm ) ) {
    $obj = new class { public function csv( $v ) { return (string) $v; } public function row( $r, $title, $code ) { $in = ! empty( $r->checked_in_at ); return eval( 'return array( ' . str_replace( '$this->', '$this->', $code ) . ' );' ); } };
    $r   = (object) array_merge( $z, array( 'checked_in_at' => '2026-12-08 18:05:00' ) );
    $vals = $obj->row( $r, 'Coffee social', $rm[1] );
    t( 'C: a walk-in row', array_slice( $vals, 7 ), array( 'Yes', '2026-12-08 18:05:00', 'Yes' ) );
    t( 'C: as many values as headings', count( $vals ), count( $heads ) );
    $r2 = (object) array_merge( $z, array( 'checked_in_at' => null, 'walk_in' => 0 ) );
    t( 'C: somebody who did not come', array_slice( $obj->row( $r2, 'Coffee social', $rm[1] ), 7 ), array( 'No', '', 'No' ) );
} else {
    t( 'C: the row array was found', false, true );
}

/* ======================================================================== R */
mk_reset();
$R = w_event( array( '_uc_capacity' => '40' ) );
$rsvp = new SFAF_RSVP();
foreach ( array( 'Ana Lopez', 'Ben Okafor', 'Chloé Durand', 'Dee Ng', 'Eve Brooks' ) as $i => $n ) {
    list( $f, $l ) = explode( ' ', $n );
    $rsvp->submit( array( 'event_id' => $R, 'first_name' => $f, 'last_name' => $l, 'email' => 'p' . $i . '@example.org', 'phone' => '41555501' . $i . $i, 'no_email' => false ) );
}
$ids = array_map( function ( $r ) { return (int) $r['id']; }, w_rows( $R ) );
SFAF_Checkin::toggle( $ids[0] );
SFAF_Checkin::toggle( $ids[1] );
SFAF_Checkin::toggle( $ids[2] );
$GLOBALS['wpdb']->update( 'wp_uc_rsvps', array( 'status' => 'cancelled' ), array( 'id' => $ids[4] ) );
w_add( $R, array( 'first_name' => 'Zoë', 'last_name' => 'Walker' ) );
$d = SFAF_Event_Report::data( $R );
$f = $d['figures'];
t( 'PLANT R.2: the figures', array( $f['ahead'], $f['checked'], $f['didnt'], $f['walkins'], $f['cancelled'], $f['rate'], $f['ahead_in'] ), array( 4, 4, 1, 1, 1, 75, 3 ) );
t( 'R: the head', array( $d['title'], $d['place'], '' !== $d['date'], $d['time'] ), array( 'Coffee social', '1035 Market St', true, '6–7:30 pm' ) );
t( 'R: every registration listed, by last name', array_map( function ( $r ) { return $r['last']; }, $d['rows'] ), array( 'Brooks', 'Durand', 'Lopez', 'Ng', 'Okafor', 'Walker' ) );
$byname = array(); foreach ( $d['rows'] as $r ) { $byname[ $r['last'] ] = $r; }
t( 'R: where each stands', array( $byname['Ng']['where'], $byname['Brooks']['where'], 0 === strpos( $byname['Lopez']['where'], 'Checked in, ' ) ), array( "Didn't come", 'Canceled', true ) );
t( 'R: the walk-in marked', array( $byname['Walker']['walk'], $byname['Lopez']['walk'] ), array( true, false ) );

class W_PDF_Spy extends SFAF_PDF {
    public $said = array();
    public function text( $x, $y, $s, $font, $size, $color = '#373433' ) { $this->said[] = (string) $s; parent::text( $x, $y, $s, $font, $size, $color ); }
}
function r_said( $event, $phones, $emails ) {
    // Draw through the spy: the report's own code, with its writer swapped by name.
    $src = file_get_contents( dirname( __DIR__ ) . '/includes/class-sfaf-event-report.php' );
    static $loaded = false;
    if ( ! $loaded ) {
        $src = preg_replace( '#^<\?php#', '', $src );
        $src = str_replace( array( 'class SFAF_Event_Report', 'new SFAF_PDF()', "__DIR__ . '/report/'" ), array( 'class W_Report', 'new W_PDF_Spy()', var_export( dirname( __DIR__ ) . '/includes/report/', true ) ), $src );
        $src = preg_replace( "#if \( ! defined\( 'ABSPATH' \) \) exit;#", '', $src );
        $src = str_replace( 'return $pdf->output( \'Post-event report: \' . $d[\'title\'] );', '$GLOBALS[\'w_spy\'] = $pdf; return $pdf->output( \'Post-event report: \' . $d[\'title\'] );', $src );
        eval( $src );
        $loaded = true;
    }
    $bytes = W_Report::pdf( $event, $phones, $emails );
    return array( $bytes, $GLOBALS['w_spy']->said );
}
list( $bytes, $said ) = r_said( $R, false, false );
$all = implode( "\n", $said );
t( 'R: a PDF', substr( $bytes, 0, 8 ), '%PDF-1.4' );
t( 'PLANT R.3: neither box: no email', false === strpos( $all, '@example.org' ), true );
t( 'PLANT R.3: neither box: no phone', false === strpos( $all, '(415) 555-' ), true );
t( 'R: neither box: names and where they stand', false !== strpos( $all, 'Chloé Durand' ) && false !== strpos( $all, "Didn't come" ), true );
t( 'R: the summary labels', array_values( array_intersect( array( 'Registered ahead', 'Checked in', "Didn't come", 'Walk-ins', 'Canceled', 'Attendance rate' ), $said ) ), array( 'Registered ahead', 'Checked in', "Didn't come", 'Walk-ins', 'Canceled', 'Attendance rate' ) );
t( 'R: the rate', in_array( '75%', $said, true ) && in_array( '3 of 4 registered ahead', $said, true ), true );
t( 'PLANT R.4: the Walk-in mark', in_array( 'Walk-in', $said, true ), true );
t( 'R: the head', in_array( 'POST-EVENT REPORT', $said, true ) && in_array( 'Coffee social', $said, true ), true );
list( , $said ) = r_said( $R, false, true );
t( 'PLANT R.5: Include emails: emails, no phones', array( in_array( 'p0@example.org', $said, true ), (bool) preg_grep( '/\(415\) 555-/', $said ) ), array( true, false ) );
list( , $said ) = r_said( $R, true, false );
t( 'R: Include phone numbers: phones, no emails', array( (bool) preg_grep( '/\(415\) 555-/', $said ), (bool) preg_grep( '/@example\.org/', $said ) ), array( true, false ) );

// The file's cross-reference table points at every object it lists.
$bad = 0;
if ( preg_match( '#startxref\n(\d+)\n%%EOF\n$#', $bytes, $sx ) && preg_match( '#xref\n0 (\d+)\n#', substr( $bytes, (int) $sx[1] ), $hx ) ) {
    $table = substr( $bytes, (int) $sx[1] + strlen( $hx[0] ), 20 * (int) $hx[1] );
    for ( $i = 1; $i < (int) $hx[1]; $i++ ) {
        $e = substr( $table, 20 * $i, 20 );
        if ( ' n ' === substr( $e, 16, 3 ) && 0 !== strpos( substr( $bytes, (int) substr( $e, 0, 10 ) ), $i . ' 0 obj' ) ) { $bad++; }
    }
} else {
    $bad = -1;
}
t( 'PLANT R.6: every xref offset lands on its object', $bad, 0 );
t( 'R: the fonts are embedded', substr_count( $bytes, '/FontFile2' ), 2 );
t( 'R: the logo is drawn', false !== strpos( $bytes, '/Subtype /Image' ), true );
// A letter the font has, from another script, is drawn as itself: its glyph is in the ToUnicode map.
$p = new SFAF_PDF();
$p->add_font( 'r', $root . '/includes/report/Montserrat-Regular.ttf' );
t( 'R: Montserrat has ễ and И', $p->width( 'r', 10, 'ễ' ) > 0 && $p->width( 'r', 10, 'И' ) > 0, true );
t( 'R: a long word is cut to fit', max( array_map( function ( $l ) use ( $p ) { return $p->width( 'r', 10, $l ); }, $p->wrap( 'r', 10, str_repeat( 'Wolfeschlegelstein', 6 ), 200 ) ) ) <= 200, true );
t( 'R: the file name', SFAF_Event_Report::filename( $R ), 'report-event-' . $R . '-' . date( 'Y-m-d' ) . '.pdf' );

// The route.
$route = mk_lift( $port, 'private function export_report(' );
t( 'PLANT R.1: the route asks the event gate', (bool) preg_match( '#can_edit_event\(#', $route ), true );
t( 'R: and its own nonce', false !== strpos( $route, "wp_verify_nonce( \$nonce, 'uc_portal_report' )" ), true );
t( 'R: the two boxes reach the PDF', false !== strpos( $route, "SFAF_Event_Report::pdf( \$event_id, ! empty( \$_GET['phones'] ), ! empty( \$_GET['emails'] ) )" ), true );

/* ======================================================================== N */
t( 'PLANT N.1: why, one team', SFAF_Team_Alerts::why_line( array( 'Ops' ) ), "You're getting this because you get change notifications for Ops." );
t( 'N: why, two teams', SFAF_Team_Alerts::why_line( array( 'Ops', 'Events' ) ), "You're getting this because you get change notifications for Ops and Events." );
t( 'N: why, three, no serial comma', SFAF_Team_Alerts::why_line( array( 'Ops', 'Events', 'Youth' ) ), "You're getting this because you get change notifications for Ops, Events and Youth." );
t( 'N: no teams, no line', SFAF_Team_Alerts::why_line( array() ), '' );
mk_reset();
$ev = w_event();
$m  = SFAF_Team_Alerts::message( array( $ev => array( 'kind' => 'changed', 'lines' => array( 'Time changed from 6 pm to 7 pm by Maria.' ) ) ), array( 'Ops' ) );
t( 'PLANT N.2: the message ends with the line', array( false !== strpos( $m['text'], "change notifications for Ops.\n" ), false !== strpos( $m['html'], 'change notifications for Ops.' ) ), array( true, true ) );
t( 'N: after the link', strpos( $m['text'], 'Open the event in caladmin' ) < strpos( $m['text'], "You're getting this" ), true );
$m0 = SFAF_Team_Alerts::message( array( $ev => array( 'kind' => 'changed', 'lines' => array( 'x' ) ) ) );
t( 'N: no team given, no line', false === strpos( $m0['text'], "You're getting this" ), true );
t( 'PLANT N.3: Users & Teams says Change notifications', array( substr_count( $port, '<span class="uc-member-admin-head">Change notifications</span>' ), substr_count( $port, '>Change notifications: <?php' ) ), array( 1, 1 ) );
t( 'N: no "Team admin" on screen', preg_match( '#>\s*Team admin|Team admin:#', preg_replace( '#/\*.*?\*/|//[^\n]*#s', '', $port ) ), 0 );

/* ======================================================================== M */
$page = mk_lift( $port, 'private function render_rsvps(' );
$add  = mk_lift( $port, 'private function render_add_attendee(' );
t( 'PLANT M.1: Add attendee in the registrations card head, for whoever may edit', false !== strpos( $page, "<div class=\"uc-card-head\"><h2><?php echo count( \$rsvps ); ?> registrations</h2><?php if ( \$event && ! empty( \$ck_edit ) ) { \$this->render_add_attendee( \$user, \$event_id ); } ?></div>" ), true );
t( 'PLANT M.2: green', false !== strpos( $add, '<button type="button" class="uc-btn uc-btn-primary" data-uc-dialog-open="uc-walkin" data-uc-walkin-open>Add attendee</button>' ), true );
t( 'M: the centred dialog component', false !== strpos( $add, 'class="uc-dialog-panel uc-walkin" id="uc-walkin" data-uc-dialog-panel' ), true );
foreach ( array( 'wi_first" required', 'wi_last" required', 'name="wi_email"', 'name="wi_phone"', 'name="wi_channel"', 'name="wi_consent"', "'f_text_consent'", "'f_wa_consent'", 'name="wi_q[', 'value="add_attendee"' ) as $bit ) {
    t( "M: the dialog has $bit", false !== strpos( $add, $bit ), true );
}
t( 'M: the email is not required', (bool) preg_match( '#name="wi_email"[^>]*required#', $add ), false );
t( 'M: a refused save reopens it', false !== strpos( $add, "data-uc-dialog-autoopen" ), true );
$rep = mk_lift( $port, 'private function render_report_panel(' );
t( 'PLANT M.3: both report boxes start off', array( false !== strpos( $rep, '<input type="checkbox" name="phones" value="1" /> Include phone numbers' ), false !== strpos( $rep, '<input type="checkbox" name="emails" value="1" /> Include emails' ) ), array( true, true ) );
t( 'M: the report beside Export CSV', false !== strpos( $page, "Export CSV</a>\n                <?php if ( \$event ) { \$this->render_report_button( \$event_id ); } ?>" ), true );
t( 'M: the Walk-in mark on the list', false !== strpos( $page, '<span class="uc-texts-mark uc-walkin-mark" data-uc-walkin-mark>Walk-in</span>' ), true );

echo "\n3.148.0: Add attendee, the check-in columns, the post-event report, Change notifications\n" . str_repeat( '=', 72 ) . "\n";
if ( $fails ) {
    echo count( $fails ) . " of $count FAILED:\n";
    foreach ( $fails as $f ) { echo "  FAIL $f\n"; }
    exit( 1 );
}
echo "$count checks passed. A walk-in is registered, checked in and marked, with nothing sent; the CSV carries\nChecked In, Check-in Time and Walk-in; the report's figures, names only unless ticked, a sound PDF; Change notifications.\n";
exit( 0 );
