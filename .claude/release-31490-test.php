<?php
/**
 * 3.149.0, WHAT A TEST CAN SETTLE WITHOUT A BROWSER.
 *
 *     php .claude/release-31490-test.php
 *
 * Two passes, because the two kits cannot share a process: the real
 * SFAF_RSVP::submit() on mail-kit.php's table model, then (--editor, run by
 * this file) Add event, Edit event, their save and the RSVP button through
 * wp-kit.php.
 *
 *   S  ticked, a registration with no last name, or only spaces, is refused
 *      in the form's language; one letter is taken; not ticked, none is taken
 *   E  Last name required is on Add event and Edit event, off by default,
 *      ticked when stored; Add event and Edit event save it
 *   B  the button carries data-uc-last-required only when ticked
 *   W  the words in English and Spanish; the tick travels with the event's
 *      other settings to its dates and copies
 *
 * PLANT S, E, B and W in plant-31490.php.
 */

$fails = array();
$count = 0;
function t( $label, $got, $want ) {
    global $fails, $count;
    $count++;
    if ( $got !== $want ) { $fails[] = $label . ': got ' . var_export( $got, true ) . ', wanted ' . var_export( $want, true ); }
}
function t_end( $title ) {
    global $fails, $count;
    if ( $fails ) { echo count( $fails ) . " of $count FAILED ($title):\n"; foreach ( $fails as $f ) { echo "  FAIL $f\n"; } exit( 1 ); }
    echo "$count checks passed ($title).\n";
    exit( 0 );
}

/* ======================================================================== E, B */
if ( in_array( '--editor', $argv, true ) ) {
    require __DIR__ . '/wp-kit.php';
    $portal = ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor();
    function cap( $fn ) {
        $d = ob_get_level(); ob_start();
        try { $fn(); } catch ( Throwable $e ) { while ( ob_get_level() > $d ) { ob_end_clean(); } return 'THREW ' . $e->getMessage(); }
        $h = ''; while ( ob_get_level() > $d ) { $h = ob_get_clean() . $h; } return $h;
    }
    function box( $html ) {
        if ( ! preg_match( '#<input type="checkbox" name="last_required" value="1"([^>]*)/>#', $html, $m ) ) { return null; }
        return false !== strpos( $m[1], 'checked' );
    }
    kit_reset();
    $user = new WP_User();
    $add  = cap( function () use ( $portal, $user ) { kit_call( 'SFAF_Portal', 'render_event_form', $portal, array( $user, 0 ) ); } );
    t( 'PLANT E.1: Add event has Last name required, off', box( $add ), false );
    t( 'E: with its marker', false !== strpos( $add, 'name="uc_last_required_present"' ), true );
    t( 'E: its words', (bool) preg_match( '#name="last_required" value="1"\s*/>\s*Last name required\s*</label>\s*<span class="uc-hint">An initial is enough\.</span>#', $add ), true );
    t( 'E: beside Email required', strpos( $add, 'name="email_required"' ) < strpos( $add, 'name="last_required"' ) && strpos( $add, 'name="last_required"' ) - strpos( $add, 'name="email_required"' ) < 2000, true );

    $id = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => 'Coffee social', 'post_author' => $user->ID ) );
    update_post_meta( $id, '_uc_event_date', date( 'Y-m-d', strtotime( '+10 days' ) ) );
    update_post_meta( $id, '_uc_rsvp_enabled', '1' );
    $edit = cap( function () use ( $portal, $user, $id ) { kit_call( 'SFAF_Portal', 'render_event_form', $portal, array( $user, $id ) ); } );
    t( 'E: Edit event has it, off', box( $edit ), false );
    update_post_meta( $id, '_uc_last_required', '1' );
    $edit = cap( function () use ( $portal, $user, $id ) { kit_call( 'SFAF_Portal', 'render_event_form', $portal, array( $user, $id ) ); } );
    t( 'PLANT E.2: Edit event shows it ticked when stored', box( $edit ), true );

    // Saved from Add event.
    $GLOBALS['kit_redirect_throws'] = true;
    $_GET  = array();
    $base  = array( 'event_id' => 0, 'save_mode' => 'publish', 'title' => 'Support group', 'date' => date( 'Y-m-d', strtotime( '+12 days' ) ),
        'start_time' => '10:00', 'end_time' => '11:30', 'uc_organizer_present' => '1', 'uc_category_present' => '1', 'description' => '',
        'uc_online_present' => '1', 'uc_online' => '0', 'location_mode' => 'custom', 'location_street' => '1035 Market St', 'location_city' => 'San Francisco',
        'uc_rsvp_toggle_present' => '1', 'rsvp_enabled' => '1', 'uc_email_required_present' => '1', 'uc_last_required_present' => '1' );
    $_POST = $base + array( 'last_required' => '1' );
    $r     = kit_call( 'SFAF_Portal', 'save_event_from_post', $portal, array( $user ) );
    $new   = (int) ( $r['id'] ?? 0 );
    t( 'PLANT E.3: Add event saves it ticked', $new > 0 ? get_post_meta( $new, '_uc_last_required', true ) : 'not saved', '1' );
    t( 'E: and sfaf_last_name_required() says so', sfaf_last_name_required( $new ), true );
    $_POST = array_merge( $base, array( 'event_id' => $new ) );
    kit_call( 'SFAF_Portal', 'save_event_from_post', $portal, array( $user ) );
    t( 'E: Edit event saves it unticked', get_post_meta( $new, '_uc_last_required', true ), '0' );
    $_POST = array_merge( $base, array( 'event_id' => $new, 'last_required' => '1' ) );
    unset( $_POST['uc_last_required_present'] );
    kit_call( 'SFAF_Portal', 'save_event_from_post', $portal, array( $user ) );
    t( 'E: a form without the tick leaves it alone', get_post_meta( $new, '_uc_last_required', true ), '0' );

    // The button.
    $on  = cap( function () use ( $id ) { echo sfaf_rsvp_block( $id ); } );
    $off = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => 'Walk', 'post_author' => $user->ID ) );
    update_post_meta( $off, '_uc_event_date', date( 'Y-m-d', strtotime( '+10 days' ) ) );
    update_post_meta( $off, '_uc_rsvp_enabled', '1' );
    $offh = cap( function () use ( $off ) { echo sfaf_rsvp_block( $off ); } );
    t( 'E: the button was drawn', false !== strpos( $on, 'uc-rsvp-btn' ) && false !== strpos( $offh, 'uc-rsvp-btn' ), true );
    t( 'PLANT B.1: ticked, the button says so', substr_count( $on, 'data-uc-last-required="1"' ), 1 );
    t( 'B: not ticked, no attribute at all', false === strpos( $offh, 'data-uc-last-required' ), true );
    update_post_meta( $off, '_uc_last_required', '0' );
    t( 'B: unticked and stored 0, no attribute', false === strpos( cap( function () use ( $off ) { echo sfaf_rsvp_block( $off ); } ), 'data-uc-last-required' ), true );
    t_end( 'Add and Edit event, the save, the button' );
}

/* ======================================================================== S */
require __DIR__ . '/mail-kit.php';
$root = dirname( __DIR__ );
$rsvp = new SFAF_RSVP();
function s_event( $meta = array() ) {
    $id = mk_post( array( 'post_title' => 'Support group' ) );
    foreach ( array_merge( array( '_uc_event_date' => date( 'Y-m-d', strtotime( '+10 days' ) ), '_uc_start_time' => '18:00', '_uc_rsvp_enabled' => '1' ), $meta ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
    return $id;
}
function s_reg( $event, $last, $lang = 'en', $email = '' ) {
    global $rsvp;
    static $i = 0; $i++;
    return $rsvp->submit( array( 'event_id' => $event, 'first_name' => 'Robin', 'last_name' => $last, 'email' => $email ? $email : "r$i@example.org",
        'phone' => '', 'optin' => false, 'format' => '', 'no_email' => false, 'lang' => $lang ) );
}
mk_reset();
$on  = s_event( array( '_uc_last_required' => '1' ) );
$off = s_event();
$r   = s_reg( $on, '' );
t( 'PLANT S.1: ticked, no last name is refused', $r['success'], false );
t( 'S: saying what to do, in English', $r['message'], 'Please fill in your last name. An initial is enough.' );
t( 'S: only spaces is no last name', s_reg( $on, '   ' )['success'], false );
t( 'PLANT S.2: in Spanish', s_reg( $on, '', 'es' )['message'], 'Escriba su apellido. Basta con la inicial.' );
t( 'S: one letter is taken', s_reg( $on, 'R' )['success'], true );
t( 'S: an initial with a dot is taken', s_reg( $on, 'R.' )['success'], true );
t( 'PLANT S.3: not ticked, none is taken', s_reg( $off, '' )['success'], true );
t( 'S: stored 0, none is taken', s_reg( s_event( array( '_uc_last_required' => '0' ) ), '' )['success'], true );
t( 'S: the first name still comes first', $rsvp->submit( array( 'event_id' => $on, 'first_name' => '', 'last_name' => '', 'email' => 'x@example.org', 'no_email' => false ) )['message'], 'First name and email are required.' );

/* ======================================================================== W */
$w = SFAF_Messages::form_words();
t( 'PLANT W.1: the label, both languages', array( $w['en']['last_req'] ?? null, $w['es']['last_req'] ?? null ), array( 'Last Name *', 'Apellido *' ) );
t( 'W: the form message, both languages', array( $w['en']['need_last'] ?? null, $w['es']['need_last'] ?? null ), array( 'Please fill in your last name. An initial is enough.', 'Escriba su apellido. Basta con la inicial.' ) );
t( 'W: the optional label unchanged', array( $w['en']['last'], $w['es']['last'] ), array( 'Last Name (optional)', 'Apellido (opcional)' ) );
$port = file_get_contents( $root . '/includes/class-sfaf-portal.php' );
$rec  = file_get_contents( $root . '/includes/class-sfaf-recurrence.php' );
t( 'PLANT W.2: it travels with the event: both portal copy lists and the dates', array( substr_count( $port, "'_uc_email_required', '_uc_last_required', '_uc_language'," ), substr_count( $rec, "'_uc_email_required', '_uc_last_required', '_uc_language'," ) ), array( 2, 1 ) );
t( 'W: on the shared list, beside Email required', false !== strpos( $port, "array( 'rsvp_enabled', 'email_required', 'last_required', 'capacity', 'capacity_online' )" ), true );

$out = shell_exec( 'php ' . escapeshellarg( __FILE__ ) . ' --editor 2>&1' );
echo "\n3.149.0: Last name required\n" . str_repeat( '=', 72 ) . "\n";
echo trim( (string) $out ) . "\n";
if ( false === strpos( (string) $out, 'checks passed (Add and Edit event' ) ) { $fails[] = 'the editor pass failed: see above'; }
t_end( 'the form\'s rule, its words, the copy lists' );
