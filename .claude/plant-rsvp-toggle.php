<?php
/**
 * PLANT A FAULT IN THE MOVED RSVP CONTROLS, RUN THE TEST, PUT IT BACK.
 */
$root = dirname( __DIR__ );

$plants = array(
    'the calendar file goes missing from the confirmation after the toggle moved' => array(
        'file' => 'includes/class-sfaf-notifications.php',
        'from' => "\$ics = SFAF_Online::ics_url_with_link( \$event_id, self::person_format( \$person ) );",
        'to'   => "\$ics = '';",
    ),
    /*
     * THE WRITE MOVES OUTSIDE THE GUARD, which is the shape this fault actually
     * has now that 3.97.0 put a branch inside it. Replacing the guard's
     * condition with `true` no longer matches the source, and a plant that does
     * not match proves nothing.
     */
    'the RSVP toggle is saved without its marker' => array(
        'file' => 'includes/class-sfaf-portal.php',
        'from' => "        if ( isset( \$_POST['uc_rsvp_toggle_present'] ) ) {",
        'to'   => "        update_post_meta( \$event_id, '_uc_rsvp_enabled', isset( \$_POST['rsvp_enabled'] ) ? '1' : '0' );\n        if ( isset( \$_POST['uc_rsvp_toggle_present'] ) ) {",
    ),
    'the marker stops travelling with the control' => array(
        'file' => 'includes/class-sfaf-portal.php',
        'from' => "                <input type=\"hidden\" name=\"uc_rsvp_toggle_present\" value=\"1\" />",
        'to'   => "",
    ),
    /* THE REGISTRATION CARD FROM 3.107.0, which took these from Location. */
    'an imported event loses its RSVP controls' => array(
        'file' => 'includes/class-sfaf-portal.php',
        'from' => "<section class=\"uc-bento-card uc-registration-card\" data-uc-card=\"registration\" data-uc-registration>",
        'to'   => "<?php if ( '' !== \$prov['source'] ) { echo ''; } ?><section class=\"uc-bento-card uc-registration-card\" data-uc-card=\"registration\" data-uc-registration>",
    ),
    'the Registration card stops drawing Accept RSVPs' => array(
        'file' => 'includes/class-sfaf-portal.php',
        'from' => "(array) \$this->render_rsvp_settings( \$rsvp_ctx, array( 'rsvp_enabled' ), \$rsvp_placed )",
        'to'   => "(array) \$this->render_rsvp_settings( \$rsvp_ctx, array(), \$rsvp_placed )",
    ),
    'the Registration card stops drawing the capacity' => array(
        'file' => 'includes/class-sfaf-portal.php',
        'from' => "array( 'email_required', 'last_required', 'capacity' ), \$rsvp_placed )",
        'to'   => "array( 'email_required', 'last_required' ), \$rsvp_placed )",
    ),
    'the Location card draws Accept RSVPs again' => array(
        'file' => 'includes/class-sfaf-portal.php',
        'from' => "            <input type=\"hidden\" name=\"uc_online_present\" value=\"1\" />",
        'to'   => "            <?php \$draw_rsvp( array( 'rsvp_enabled' ) ); ?>\n            <input type=\"hidden\" name=\"uc_online_present\" value=\"1\" />",
    ),
    /* CAPACITY IS ONE ROW NOW (3.98.0), drawn once below the address and the
     * meeting link rather than once inside each panel, so what proves the
     * online box exists is the input itself rather than a second draw call. */
    'the online capacity box is no longer drawn at all' => array(
        'file' => 'includes/class-sfaf-portal.php',
        'from' => "<input type=\"number\" name=\"capacity_online\" min=\"0\"",
        'to'   => "<input type=\"hidden\" name=\"ignored_capacity_online\" min=\"0\"",
    ),
    'what the Registration card placed is thrown away, so the catch-all draws it twice' => array(
        'file' => 'includes/class-sfaf-portal.php',
        /* 3.113.3: an imported event's branch, the one place the card still draws the tick. */
        'from' => "                        \$rsvp_placed = array_merge(\n                            \$rsvp_placed,\n                            (array) \$this->render_rsvp_settings( \$rsvp_ctx, array( 'rsvp_enabled' ), \$rsvp_placed )\n                        );",
        'to'   => "                        \$this->render_rsvp_settings( \$rsvp_ctx, array( 'rsvp_enabled' ), \$rsvp_placed );",
    ),
    'the page button no longer stands down when registrations are on' => array(
        'file' => 'includes/sfaf-template-functions.php',
        'from' => "function sfaf_add_to_calendar( \$post_id ) {\n    if ( sfaf_event_takes_rsvps( \$post_id ) ) {\n        return '';\n    }",
        'to'   => "function sfaf_add_to_calendar( \$post_id ) {",
    ),
    'the live dependency is scoped to a card again' => array(
        'file' => 'public/js/portal.js',
        'from' => "var rsvpInputs = document.querySelectorAll('[data-uc-reg-choice] input[name=\"reg_choice\"], input[name=\"rsvp_enabled\"]');",
        'to'   => "var rsvpInputs = label.querySelectorAll('[data-uc-reg-choice] input[name=\"reg_choice\"], input[name=\"rsvp_enabled\"]');",
    ),
);

$caught = 0; $missed = array(); $good = array();
foreach ( $plants as $p ) {
    if ( ! isset( $good[ $p['file'] ] ) ) { $good[ $p['file'] ] = file_get_contents( $root . '/' . $p['file'] ); }
}
foreach ( $plants as $name => $p ) {
    $path = $root . '/' . $p['file'];
    $src  = $good[ $p['file'] ];
    if ( false === strpos( $src, $p['from'] ) ) {
        $missed[] = $name . '  [the plant no longer matches the source]';
        continue;
    }
    $at     = strpos( $src, $p['from'] );
    $broken = substr( $src, 0, $at ) . $p['to'] . substr( $src, $at + strlen( $p['from'] ) );
    file_put_contents( $path, $broken );
    $out = array(); $code = 0;
    exec( 'php ' . escapeshellarg( $root . '/.claude/rsvp-toggle-calendar-test.php' ) . ' 2>&1', $out, $code );
    file_put_contents( $path, $src );
    if ( 0 !== $code ) { $caught++; echo '  caught: ' . $name . "\n"; }
    else { $missed[] = $name; echo '  MISSED: ' . $name . "\n"; }
}
foreach ( $good as $rel => $src ) {
    file_put_contents( $root . '/' . $rel, $src );
    if ( file_get_contents( $root . '/' . $rel ) !== $src ) { echo "RESTORE FAILED $rel\n"; exit( 1 ); }
}
echo "\n";
if ( $missed ) {
    echo 'PLANTS NOT CAUGHT: ' . count( $missed ) . ' of ' . count( $plants ) . "\n";
    foreach ( $missed as $m ) { echo '  . ' . $m . "\n"; }
    exit( 1 );
}
echo 'caught ' . $caught . ' of ' . count( $plants ) . " planted faults, and every file is restored.\n";
