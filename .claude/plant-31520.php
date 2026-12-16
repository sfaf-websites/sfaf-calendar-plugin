<?php
/**
 * THE 3.152.0 CHECKS, MADE TO FAIL ON PURPOSE.
 *
 *     php .claude/plant-31520.php [part of a plant's name]
 *
 * Plants, one at a time, a fault in each part of 3.152.0 (the report's
 * figures, the fiscal year, access, names in the output, the PDF's layout,
 * the reminder, what cannot be deleted, Exclude from reports, How many
 * attended?) and runs the check that must catch it. The Reports page, the
 * output files, the export's gate and the embed went with the page to
 * plant-31530.php in 3.153.0; the figures and access are read through
 * SFAF_Analytics, so their plants for scope and choices name its file. Every file is put back from memory. Commit first, and never
 * run this while run-all.sh is running.
 */

$root = dirname( __DIR__ );
$PT = 'includes/class-sfaf-portal.php';
$AT = 'includes/class-sfaf-attendance.php';
$RP = 'includes/class-sfaf-reports.php';
$PC = 'public/css/portal.css';
$PJ = 'public/js/portal.js';
$EJ = 'public/js/embed.js';
$T  = 'release-31520-test.php';
$E  = 'release-31520-editor-test.php';
$L  = 'release-31520-live.php --run';
$I  = 'embed-identity-test.php';
$A  = 'event-access-test.php';
$SR = 'includes/class-sfaf-series.php';
$AN = 'includes/class-sfaf-analytics.php';

$plants = array(
    /* F. The figures. */
    'a canceled event counted as held' => array( $T, 'PLANT F.1', array(
        array( $RP, "            if ( SFAF_Cancellation::is_cancelled( \$id ) ) {\n                \$t['canceled']++;", "            if ( false ) {\n                \$t['canceled']++;" ),
    ) ),
    'an upcoming event counted as held' => array( $T, 'PLANT F.1', array(
        array( $RP, "            if ( ! sfaf_event_has_ended( \$id ) ) {\n                \$t['upcoming']++;", "            if ( false ) {\n                \$t['upcoming']++;" ),
    ) ),
    'the minutes dropped' => array( $T, 'PLANT F.3', array(
        array( $RP, "        \$m = ( (int) \$e[1] * 60 + (int) \$e[2] ) - ( (int) \$s[1] * 60 + (int) \$s[2] );", "        \$m = ( (int) \$e[1] * 60 ) - ( (int) \$s[1] * 60 );" ),
    ) ),
    'walk-ins counted as registrations' => array( $T, 'PLANT F.4', array(
        array( $RP, "                if ( ! empty( \$r->walk_in ) ) {\n                    \$walk++;\n                } else {", "                if ( ! empty( \$r->walk_in ) ) {\n                    \$walk++;\n                    \$ahead++;\n                } else {" ),
    ) ),
    'the box not counted' => array( $T, 'PLANT F.5', array(
        array( $AT, "        \$box = self::box( \$event_id );\n        if ( null !== \$box ) {", "        \$box = null;\n        if ( null !== \$box ) {" ),
    ) ),
    'an entered count read in name mode' => array( $T, 'PLANT F.5', array(
        array( $AT, "        if ( 'count' === SFAF_Checkin::mode( \$event_id ) ) {\n            \$n = SFAF_Checkin::attendance( \$event_id );", "        if ( true ) {\n            \$n = SFAF_Checkin::attendance( \$event_id );" ),
    ) ),
    'unique people by name only' => array( $T, 'PLANT F.6', array(
        array( $RP, "        \$email = strtolower( trim( (string) \$row->email ) );\n        if ( '' !== \$email ) {", "        \$email = (string) \$row->email;\n        if ( '' !== \$email ) {" ),
    ) ),
    'unique people from an entered count' => array( $T, 'PLANT F.6', array(
        array( $RP, "                if ( \$in && 'name' === \$fig['how'] ) {", "                if ( \$in ) {" ),
    ) ),
    'the rate over every event' => array( $T, 'PLANT F.7', array(
        array( $RP, "            if ( 'name' === \$fig['how'] ) {\n                \$t['rate_ahead'] += \$ahead;", "            if ( true ) {\n                \$t['rate_ahead'] += \$ahead;" ),
    ) ),
    'every event in English' => array( $T, 'PLANT F.8', array(
        array( $RP, "            \$lang = 'es' === sfaf_event_language( \$id ) ? 'es' : 'en';", "            \$lang = 'en';" ),
    ) ),
    'no note for unknown attendance' => array( $T, 'PLANT F.9', array(
        array( $RP, "        if ( \$t['unknown'] ) {\n            \$out[]", "        if ( false ) {\n            \$out[]" ),
    ) ),
    'an excluded event counted' => array( $T, 'PLANT F.1', array(
        array( $AN, "|| SFAF_Attendance::is_excluded( \$id ) || ! self::in_scope(", "|| ! self::in_scope(" ),
    ) ),

    /* Y. The fiscal year. */
    'the fiscal year is the calendar year' => array( $T, 'PLANT Y.3', array(
        array( $RP, "        \$start = ( (int) substr( \$today, 5, 2 ) >= 7 ) ? \$y : \$y - 1;", "        \$start = \$y;" ),
    ) ),
    'Last FY is This FY' => array( $T, 'PLANT Y.2', array(
        array( $RP, "        if ( 'last' === \$which ) {\n            \$start--;", "        if ( false ) {\n            \$start--;" ),
    ) ),

    /* A. Access. */
    'every series offered to everybody' => array( $T, 'PLANT A.1', array(
        array( $AN, "        if ( 'all' === \$scope['how'] ) {\n            foreach ( SFAF_Organizers::all()", "        if ( true ) {\n            foreach ( SFAF_Organizers::all()" ),
    ) ),
    'somebody else\'s events in the report' => array( $T, 'PLANT A.2', array(
        array( $AN, "        return SFAF_Portal::user_can_edit_event( (int) \$user_id, (int) \$event_id );\n    }", "        return true;\n    }" ),
    ) ),

    /* N. The reminder. */
    'a reminder before 9' => array( $T, 'PLANT N.1', array(
        array( $AT, "        if ( \$now < \$due_at->getTimestamp() ) {\n            return array();\n        }", "" ),
    ) ),
    'a reminder for a recorded event' => array( $T, 'PLANT N.2', array(
        array( $AT, "            && ! self::is_recorded( \$event_id );", ";" ),
    ) ),
    'a reminder for an excluded event' => array( $T, 'PLANT N.2', array(
        array( $AT, "            && ! self::is_excluded( \$event_id )\n", "\n" ),
    ) ),
    'a reminder for an old event' => array( $T, 'PLANT N.2', array(
        array( $AT, "                if ( \$last >= \$first_from ) {\n                    \$out[ \$id ] = 1;", "                if ( true ) {\n                    \$out[ \$id ] = 1;" ),
    ) ),
    'nobody when the list is empty' => array( $T, 'PLANT N.3', array(
        array( $AT, "        if ( ! \$out ) {\n            \$c = SFAF_Access::creator( \$event_id );", "        if ( false ) {\n            \$c = SFAF_Access::creator( \$event_id );" ),
    ) ),
    'no team people' => array( $T, 'PLANT N.4', array(
        array( $AT, "        foreach ( SFAF_Team_Alerts::recipients( \$event_id, 0 ) as \$uid ) {", "        foreach ( array() as \$uid ) {" ),
    ) ),
    'one email per event' => array( $T, 'PLANT N.5', array(
        array( $AT, "                \$per[ \$email ][ \$event_id ] = \$stage;", "                \$per[ \$email . '#' . \$event_id ][ \$event_id ] = \$stage;" ),
        array( $AT, "                \$per_claims[ \$email ][]     = (int) \$claim['id'];", "                \$per_claims[ \$email . '#' . \$event_id ][] = (int) \$claim['id'];" ),
        array( $AT, "            \$sent = SFAF_Email::send( \$email, ", "            \$sent = SFAF_Email::send( strtok( \$email, '#' ), " ),
    ) ),
    'every link to Edit event' => array( $T, 'PLANT N.7', array(
        array( $AT, "        if ( ! self::takes_box( \$event_id ) ) {\n            return add_query_arg(", "        if ( false ) {\n            return add_query_arg(" ),
    ) ),
    'every link to the RSVP page' => array( $T, 'PLANT N.6', array(
        array( $AT, "        if ( ! self::takes_box( \$event_id ) ) {\n            return add_query_arg(", "        if ( true ) {\n            return add_query_arg(" ),
    ) ),
    'sent again each run' => array( $T, 'PLANT N.8', array(
        array( $AT, "            update_post_meta( \$event_id, self::NUDGE_META, ", "            0 && update_post_meta( \$event_id, self::NUDGE_META, " ),
    ) ),
    'no follow-up' => array( $T, 'PLANT N.9', array(
        array( $AT, "                if ( \$now >= \$follow->getTimestamp() ) {\n                    \$out[ \$id ] = 2;", "                if ( false ) {\n                    \$out[ \$id ] = 2;" ),
    ) ),
    'reminders without end' => array( $T, 'PLANT N.10', array(
        array( $AT, "            } elseif ( 1 === \$n['stage'] ) {", "            } elseif ( \$n['stage'] >= 1 ) {" ),
    ) ),

    /* D, K. What cannot be deleted. */
    'any registration lets it go' => array( $T, 'PLANT D.1', array(
        array( $AT, "        return (int) \$wpdb->get_var( \$wpdb->prepare( \"SELECT COUNT(*) FROM \$table WHERE event_id = %d\", \$event_id ) ) > 0;", "        return (int) \$wpdb->get_var( \$wpdb->prepare( \"SELECT COUNT(*) FROM \$table WHERE event_id = %d\", \$event_id ) ) > 5;" ),
    ) ),
    'an upcoming event kept' => array( $T, 'PLANT D.2', array(
        array( $AT, "        if ( 'uc_event' !== get_post_type( \$event_id ) || ! self::has_started( \$event_id ) ) {", "        if ( 'uc_event' !== get_post_type( \$event_id ) ) {" ),
    ) ),
    'a box figure lets it go' => array( $T, 'PLANT D.4', array(
        array( $AT, "        return null !== self::box( \$event_id )\n", "        return false\n" ),
    ) ),
    'an entered count lets it go' => array( $T, 'PLANT D.5', array(
        array( $AT, "            || ( 'count' === SFAF_Checkin::mode( \$event_id ) && null !== SFAF_Checkin::attendance( \$event_id ) );", "            || false;" ),
    ) ),
    'a number never asked, on Edit event' => array( $E, 'PLANT K.4', array(
        array( $AT, "        if ( self::has_number( \$event_id ) ) {\n            return true;\n        }\n", '' ),
    ) ),
    'the trash not refused' => array( $T, 'PLANT D.3', array(
        array( $AT, "        return self::is_protected( (int) \$post->ID ) ? false : \$check;", "        return \$check;" ),
    ) ),
    'Delete offered on a kept event' => array( $E, 'PLANT K.1', array(
        array( $PT, "        if ( SFAF_Attendance::is_protected( \$event_id ) ) {\n            // Started, with registrations (3.152.0): render_delete_card() says so.\n            return;\n        }", '' ),
    ) ),
    'Remove on the Events list' => array( $E, 'PLANT K.2', array(
        array( $PT, "                            \$row_kept = SFAF_Attendance::is_protected( \$id );", "                            \$row_kept = false;" ),
    ) ),
    'trash_event deletes a kept event' => array( $E, 'PLANT K.3', array(
        array( $PT, "                if ( SFAF_Attendance::is_protected( \$event_id ) ) {\n                    \$this->redirect( 'events/edit/' . \$event_id, array( 'msg' => 'delete_kept' ) );\n                }\n", '' ),
    ) ),

    /* S. A series with past events. */
    'no series has past events' => array( $T, 'PLANT S.1', array(
        array( $SR, "        return (bool) self::events( (int) \$term_id, array( 'past' => true,", "        return false && self::events( (int) \$term_id, array( 'past' => true," ),
    ) ),
    'a past draft holds its series' => array( $T, 'PLANT S.1', array(
        array( $SR, "array( 'past' => true, 'status' => array( 'publish', 'private' ), 'limit' => 1 )", "array( 'past' => true, 'status' => array( 'publish', 'private', 'draft' ), 'limit' => 1 )" ),
    ) ),
    'SFAF_Series::remove() removes it' => array( $T, 'PLANT S.2', array(
        array( $SR, "        if ( self::has_past_events( \$term_id ) ) {\n            return new WP_Error( 'sfaf_series_has_past', self::HAS_PAST );\n        }\n", '' ),
    ) ),
    'the term screen deletes it' => array( $T, 'PLANT S.3', array(
        array( $SR, "            wp_die( esc_html( self::HAS_PAST ), '', array( 'response' => 403, 'back_link' => true ) );", "            // nothing" ),
    ) ),
    'Remove series offered' => array( $E, 'PLANT S.4', array(
        array( $PT, "            <?php if ( \$term && SFAF_Series::has_past_events( (int) \$term_id ) ) : ?>", "            <?php if ( false ) : ?>" ),
    ) ),
    'Remove series never offered' => array( $E, 'PLANT S.5', array(
        array( $PT, "            <?php elseif ( \$term ) : ?>\n                <a class=\"uc-link-danger uc-editor-delete\"", "            <?php elseif ( false ) : ?>\n                <a class=\"uc-link-danger uc-editor-delete\"" ),
    ) ),
    'series/remove offers it' => array( $E, 'PLANT S.6', array(
        array( $PT, "        if ( SFAF_Series::has_past_events( \$term_id ) ) {\n            echo '<div class=\"uc-card\" data-uc-series-kept>", "        if ( false ) {\n            echo '<div class=\"uc-card\" data-uc-series-kept>" ),
    ) ),
    'remove_series goes ahead' => array( $E, 'PLANT S.7', array(
        array( $PT, "                if ( SFAF_Series::has_past_events( \$term_id ) ) {\n                    \$this->redirect( 'series/edit/' . \$term_id, array( 'msg' => 'series_has_past' ) );\n                }\n", '' ),
    ) ),
    'the reason under Save changes, in Chrome' => array( $L, 'PLANT S:', array(
        array( $PC, ".uc-editor-actions .uc-editor-kept { order: -1; margin-right: auto;", ".uc-editor-actions .uc-editor-kept { order: -1; margin-right: -400px;" ),
    ) ),

    /* X. Exclude from reports. */
    'no tick on Add event' => array( $E, 'PLANT X.1', array(
        array( $PT, "                    <?php \$this->render_exclude_tick( \$event_id ); ?>", "                    <?php if ( \$event_id ) { \$this->render_exclude_tick( \$event_id ); } ?>" ),
    ) ),
    'the tick not saved' => array( $E, 'PLANT X.3', array(
        array( $PT, "            SFAF_Attendance::set_excluded( \$event_id, ! empty( \$_POST['uc_exclude_reports'] ) );", "            // nothing" ),
    ) ),
    'the tick never cleared' => array( $E, 'PLANT X.4', array(
        array( $AT, "        } else {\n            delete_post_meta( (int) \$event_id, self::EXCLUDE_META );\n        }", "        }" ),
    ) ),

    /* B. How many attended? */
    'the box before the event starts' => array( $E, 'PLANT B.3', array(
        array( $PT, "        return \$event_id && SFAF_Attendance::takes_box( \$event_id ) && SFAF_Attendance::has_started( \$event_id );", "        return \$event_id && SFAF_Attendance::takes_box( \$event_id );" ),
    ) ),
    'the box on an RSVP event' => array( $E, 'PLANT B.4', array(
        array( $PT, "        return \$event_id && SFAF_Attendance::takes_box( \$event_id ) && SFAF_Attendance::has_started( \$event_id );", "        return \$event_id && SFAF_Attendance::has_started( \$event_id );" ),
    ) ),
    'the box inside the event form' => array( $E, 'PLANT B.2', array(
        array( $PT, "<button type=\"submit\" class=\"uc-btn\" form=\"uc-attended-form\">Save attendance</button>", "<button type=\"submit\" class=\"uc-btn\">Save attendance</button>" ),
    ) ),
    'attended_save stores nothing' => array( $E, 'PLANT B.5', array(
        array( $PT, "                    SFAF_Attendance::set_box( \$event_id, isset( \$_POST['attended'] ) ? (string) wp_unslash( \$_POST['attended'] ) : '' );", "                    // nothing" ),
    ) ),
    'attended_save without the gate' => array( $E, 'PLANT B.6', array(
        array( $PT, "            case 'attended_save':\n                \$event_id = isset( \$_POST['event_id'] ) ? (int) \$_POST['event_id'] : 0;\n                \$post     = \$event_id ? get_post( \$event_id ) : null;\n                if ( ! \$post || 'uc_event' !== \$post->post_type || ! \$this->can_edit_event( \$user, \$post ) ) {", "            case 'attended_save':\n                \$event_id = isset( \$_POST['event_id'] ) ? (int) \$_POST['event_id'] : 0;\n                \$post     = \$event_id ? get_post( \$event_id ) : null;\n                if ( ! \$post || 'uc_event' !== \$post->post_type ) {" ),
    ) ),
    'the box off its card, in Chrome' => array( $L, 'PLANT B:', array(
        array( $PC, ".uc-attendance-box .uc-field { max-width: 220px; margin-bottom: 0; }", ".uc-attendance-box .uc-field { max-width: 220px; margin-bottom: 0; margin-left: 900px; }" ),
    ) ),
    'the tick off its card, in Chrome' => array( $L, 'PLANT X:', array(
        array( $PT, "<label class=\"uc-check uc-exclude-reports\">", "<label class=\"uc-check uc-exclude-reports\" style=\"position:absolute;left:-900px\">" ),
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
