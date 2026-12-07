<?php
/**
 * THE 3.148.0 CHECKS, MADE TO FAIL ON PURPOSE.
 *
 *     php .claude/plant-31480.php [part of a plant's name]
 *
 * Plants, one at a time, a fault in each part of 3.148.0 (Add attendee, its
 * dialog, the CSV's check-in columns, the post-event report, Change
 * notifications, the embed unchanged) and runs the check that must catch it.
 * Every file is put back from memory. Commit first, and never run this while
 * run-all.sh is running.
 */

$root = dirname( __DIR__ );
$P  = 'includes/class-sfaf-portal.php';
$R  = 'includes/class-sfaf-rsvp.php';
$K  = 'includes/class-sfaf-checkin.php';
$ER = 'includes/class-sfaf-event-report.php';
$A  = 'includes/class-sfaf-team-alerts.php';
$PJ = 'public/js/portal.js';
$CJ = 'public/js/calendar.js';
$T  = 'release-31480-test.php';
$L  = 'release-31480-live.php --run';
$L6 = 'release-31460-live.php --run';
$I  = 'embed-identity-test.php';

$green  = '<button type="button" class="uc-btn uc-btn-primary" data-uc-dialog-open="uc-walkin" data-uc-walkin-open>Add attendee</button>';
$grey   = '<button type="button" class="uc-btn uc-btn-secondary" data-uc-dialog-open="uc-walkin" data-uc-walkin-open>Add attendee</button>';
$mark   = "echo ' <span class=\"uc-texts-mark uc-walkin-mark\" data-uc-walkin-mark>Walk-in</span>';";
$phones = '<label class="uc-check"><input type="checkbox" name="phones" value="1" /> Include phone numbers</label>';
$auto   = "aria-labelledby=\"uc-walkin-title\"<?php echo \$said ? ' data-uc-dialog-autoopen' : ''; ?>>";

$plants = array(
    'a walk-in left waiting' => array( $T, 'PLANT W.1', array(
        array( $R, "            'status'        => 'confirmed',\n            'token'         => SFAF_Reminders::new_token(),", "            'status'        => 'waitlisted',\n            'token'         => SFAF_Reminders::new_token()," ),
    ) ),
    'a walk-in not checked in' => array( $T, 'PLANT W.2', array(
        array( $R, "            'checked_in_at' => \$now,\n            'walk_in'       => 1,", "            'checked_in_at' => null,\n            'walk_in'       => 1," ),
    ) ),
    'a walk-in not marked' => array( $T, 'PLANT W.3', array(
        array( $R, "            'checked_in_at' => \$now,\n            'walk_in'       => 1,", "            'checked_in_at' => \$now,\n            'walk_in'       => 0," ),
    ) ),
    'a walk-in sent their confirmation' => array( $T, 'PLANT W.4', array(
        array( $R, "        SFAF_Checkin::walked_in( \$event_id );\n        return array( 'success' => true, 'rsvp_id' => \$rsvp_id );", "        SFAF_Checkin::walked_in( \$event_id );\n        do_action( 'uc_rsvp_submitted', \$rsvp_id, array( 'event_id' => \$event_id ) );\n        return array( 'success' => true, 'rsvp_id' => \$rsvp_id );" ),
    ) ),
    'attendance not recounted' => array( $T, 'PLANT W.5', array(
        array( $K, "        if ( 'name' === self::mode( \$event_id ) ) {\n            self::recount( \$event_id );\n        }\n    }", "        if ( false ) {\n            self::recount( \$event_id );\n        }\n    }" ),
    ) ),
    'no last name required' => array( $T, 'PLANT W.6', array(
        array( $R, "        if ( '' === \$first || '' === \$last ) {\n            return array( 'success' => false, 'message' => 'Enter a first name and a last name.' );", "        if ( '' === \$first ) {\n            return array( 'success' => false, 'message' => 'Enter a first name and a last name.' );" ),
    ) ),
    'somebody registered twice' => array( $T, 'PLANT W.7', array(
        array( $R, "            if ( \$already > 0 ) {\n                return array( 'success' => false, 'message' => 'Somebody with that email", "            if ( false ) {\n                return array( 'success' => false, 'message' => 'Somebody with that email" ),
    ) ),
    'texts with no number' => array( $T, 'PLANT W.8', array(
        array( $R, "            if ( '' === SFAF_Texts::e164( \$phone ) ) {\n                return array( 'success' => false, 'message' => 'Enter a phone number for updates", "            if ( false ) {\n                return array( 'success' => false, 'message' => 'Enter a phone number for updates" ),
    ) ),
    'texts with no consent' => array( $T, 'PLANT W.9', array(
        array( $R, "            if ( empty( \$data['consent'] ) ) {", "            if ( false ) {" ),
    ) ),
    'the questions required of a walk-in' => array( $T, 'PLANT W.10', array(
        array( $R, "\$data['answers_more'] ?? array(), 'en', true );", "\$data['answers_more'] ?? array(), 'en', false );" ),
    ) ),
    'the CSV without Walk-in' => array( $T, 'PLANT C.1', array(
        array( $P, "'Date Registered', 'Checked In', 'Check-in Time', 'Walk-in' ) );", "'Date Registered', 'Checked In', 'Check-in Time' ) );" ),
    ) ),
    'the route without the gate' => array( $T, 'PLANT R.1', array(
        array( $P, "        if ( ! \$event || 'uc_event' !== \$event->post_type || ! \$this->can_edit_event( wp_get_current_user(), \$event ) ) {\n            wp_die( 'Denied' );\n        }\n        \$bytes", "        if ( ! \$event || 'uc_event' !== \$event->post_type ) {\n            wp_die( 'Denied' );\n        }\n        \$bytes" ),
    ) ),
    'the rate over everybody' => array( $T, 'PLANT R.2', array(
        array( $ER, "(int) round( 100 * \$f['ahead_in'] / \$f['ahead'] );", "(int) round( 100 * \$f['checked'] / \$f['ahead'] );" ),
    ) ),
    'emails without the box' => array( $T, 'PLANT R.3', array(
        array( $ER, "        if ( ! \$emails ) {\n            unset( \$share['email'] );\n        }", "        if ( false ) {\n            unset( \$share['email'] );\n        }" ),
    ) ),
    'Change notifications without why' => array( $T, 'PLANT N.1', array(
        array( $A, "        return \"You're getting this because you get change notifications for \" . \$names . '.';", "        return '';" ),
    ) ),
    'the column called Team admin' => array( $T, 'PLANT N.3', array(
        array( $P, '<span class="uc-member-admin-head">Change notifications</span>', '<span class="uc-member-admin-head">Team admin</span>' ),
    ) ),
    'the column called Team admin, in Chrome' => array( $L6, 'PLANT N: ', array(
        array( $P, '<span class="uc-member-admin-head">Change notifications</span>', '<span class="uc-member-admin-head">Team admin</span>' ),
    ) ),
    'Add attendee grey' => array( $T, 'PLANT M.2', array(
        array( $P, $green, $grey ),
    ) ),
    'Add attendee grey, in Chrome' => array( $L, 'PLANT A: ', array(
        array( $P, $green, $grey ),
    ) ),
    'the consent always shown, in Chrome' => array( $L, 'PLANT B: ', array(
        array( $PJ, "        consent.hidden = !channel;\n        tick.required = !!channel;", "        consent.hidden = false;\n        tick.required = !!channel;" ),
    ) ),
    'no Walk-in mark, in Chrome' => array( $L, 'PLANT C: ', array(
        array( $P, $mark, "echo '';" ),
    ) ),
    'a report box ticked, in Chrome' => array( $L, 'PLANT D: ', array(
        array( $P, $phones, str_replace( 'value="1" />', 'value="1" checked />', $phones ) ),
    ) ),
    'a refusal not reopened, in Chrome' => array( $L, 'PLANT E: ', array(
        array( $P, $auto, 'aria-labelledby="uc-walkin-title">' ),
    ) ),
    'a public file changes' => array( $I, 'differs from 3.147.0', array(
        array( $CJ, " * SFAF Calendar Frontend JS\n", " * SFAF Calendar Frontend JS \n" ),
    ) ),
);
$missed = 0;
$only = isset( $argv[1] ) ? $argv[1] : '';
foreach ( $plants as $name => $p ) {
    if ( '' !== $only && false === strpos( $name, $only ) ) { continue; }
    list( $check, $want, $edits ) = $p;
    $saved = array();
    foreach ( $edits as $e ) {
        list( $file, $from, $to ) = $e;
        $path = $root . '/' . $file;
        if ( ! isset( $saved[ $path ] ) ) { $saved[ $path ] = file_get_contents( $path ); }
        $now = file_get_contents( $path );
        if ( 1 !== substr_count( $now, $from ) ) {
            foreach ( $saved as $sp => $orig ) { file_put_contents( $sp, $orig ); }
            echo "ANCHOR NOT UNIQUE for \"$name\" in $file (" . substr_count( $now, $from ) . ")\n";
            exit( 1 );
        }
        file_put_contents( $path, str_replace( $from, $to, $now ) );
    }
    $parts = explode( ' ', $check, 2 );
    $out = shell_exec( 'cd ' . escapeshellarg( $root ) . ' && php ' . escapeshellarg( __DIR__ . '/' . $parts[0] ) . ( isset( $parts[1] ) ? ' ' . $parts[1] : '' ) . ' 2>&1' );
    foreach ( $saved as $sp => $orig ) { file_put_contents( $sp, $orig ); }
    $caught = ( false !== strpos( (string) $out, $want ) );
    echo ( $caught ? 'caught  ' : 'MISSED  ' ) . $name . "\n";
    if ( ! $caught ) { $missed++; echo '        ' . str_replace( "\n", "\n        ", trim( substr( (string) $out, -1500 ) ) ) . "\n"; }
}
echo $missed ? "$missed PLANT(S) MISSED\n" : "every plant caught.\n";
exit( $missed ? 1 : 0 );
