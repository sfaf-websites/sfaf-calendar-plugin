<?php
/**
 * THE 3.149.0 CHECKS, MADE TO FAIL ON PURPOSE.
 *
 *     php .claude/plant-31490.php [part of a plant's name]
 *
 * Plants, one at a time, a fault in each part of 3.149.0 (Last name required:
 * the server's rule, the form, the words, the tick on Add and Edit event, its
 * save, the button, the copy lists, the embed's one allowed change) and runs
 * the check that must catch it. Every file is put back from memory. Commit
 * first, and never run this while run-all.sh is running.
 */

$root = dirname( __DIR__ );
$P  = 'includes/class-sfaf-portal.php';
$R  = 'includes/class-sfaf-rsvp.php';
$M  = 'includes/class-sfaf-messages.php';
$TF = 'includes/sfaf-template-functions.php';
$RC = 'includes/class-sfaf-recurrence.php';
$CJ = 'public/js/calendar.js';
$CC = 'public/css/calendar.css';
$T  = 'release-31490-test.php';
$L  = 'release-31490-live.php --run';
$I  = 'embed-identity-test.php';

$server = "        if ( '' === \$data['last_name'] && sfaf_last_name_required( (int) \$data['event_id'] ) ) {";
$check  = "        if (currentLastRequired && !last) {";
$label  = ".data('ucEn', currentLastRequired ? 'Last Name *' : 'Last Name (optional)');";
$attr   = "            + ( sfaf_last_name_required( \$post_id ) ? array( 'data-uc-last-required' => '1' ) : array() ),";

$plants = array(
    'the server never asks' => array( $T, 'PLANT S.1', array(
        array( $R, $server, "        if ( false ) {" ),
    ) ),
    'the server asks of every event' => array( $T, 'PLANT S.3', array(
        array( $TF, "    return '1' === (string) get_post_meta( (int) \$event_id, '_uc_last_required', true );", "    return true;" ),
    ) ),
    'the refusal in English only' => array( $T, 'PLANT S.2', array(
        array( $M, "'e_need_last'      => array( 'Please fill in your last name. An initial is enough.', 'Escriba su apellido. Basta con la inicial.' ),", "'e_need_last'      => array( 'Please fill in your last name. An initial is enough.', 'Please fill in your last name. An initial is enough.' )," ),
    ) ),
    'no Spanish label' => array( $T, 'PLANT W.1', array(
        array( $M, "'f_last_req'       => array( 'Last Name *', 'Apellido *' ),", "'f_last_req'       => array( 'Last Name *', 'Last Name *' )," ),
    ) ),
    'not carried to the dates' => array( $T, 'PLANT W.2', array(
        array( $RC, "'_uc_email_required', '_uc_last_required', '_uc_language',", "'_uc_email_required', '_uc_language'," ),
    ) ),
    'not on Add event' => array( $T, 'PLANT E.1', array(
        array( $P, "        \$fields = array( 'rsvp_enabled', 'email_required', 'last_required', 'capacity', 'capacity_online' );", "        \$fields = array( 'rsvp_enabled', 'email_required', 'capacity', 'capacity_online' );" ),
    ) ),
    'shown unticked when stored' => array( $T, 'PLANT E.2', array(
        array( $P, "<?php checked( '1' === (string) \$g( '_uc_last_required' ) ); ?>", '' ),
    ) ),
    'not saved' => array( $T, 'PLANT E.3', array(
        array( $P, "            update_post_meta( \$event_id, '_uc_last_required', isset( \$_POST['last_required'] ) ? '1' : '0' );", '' ),
    ) ),
    'the button never says' => array( $T, 'PLANT B.1', array(
        array( $TF, $attr, "            + array()," ),
    ) ),
    'the form never asks, in Chrome' => array( $L, 'PLANT A: ', array(
        array( $CJ, $check, "        if (false) {" ),
    ) ),
    'the label stays optional, in Chrome' => array( $L, 'PLANT A: ', array(
        array( $CJ, "            \$('#uc-rsvp-last-label').attr('data-uc-w', currentLastRequired ? 'last_req' : 'last')", "            \$('#uc-rsvp-last-label').attr('data-uc-w', 'last')" ),
        array( $CJ, $label, ".data('ucEn', 'Last Name (optional)');" ),
    ) ),
    'the message in English only, in Chrome' => array( $L, 'PLANT B: ', array(
        array( $CJ, "            \$('#uc-rsvp-error').text(W('need_last', 'Please fill in your last name. An initial is enough.')).show();", "            \$('#uc-rsvp-error').text('Please fill in your last name. An initial is enough.').show();" ),
    ) ),
    'the next event inherits it, in Chrome' => array( $L, 'PLANT C: ', array(
        array( $CJ, "            currentLastRequired = (\$(this).attr('data-uc-last-required') === '1');", "            currentLastRequired = currentLastRequired || (\$(this).attr('data-uc-last-required') === '1');" ),
    ) ),
    'another public file changes' => array( $I, 'differs from 3.148.0', array(
        array( $CC, "/* SFAF Calendar Frontend Styles */
", "/* SFAF Calendar Frontend Styles  */
" ),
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
