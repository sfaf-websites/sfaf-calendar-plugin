<?php
/**
 * THE 3.146.0 CHECKS, MADE TO FAIL ON PURPOSE.
 *
 *     php .claude/plant-31460.php [part of a plant's name]
 *
 * Plants, one at a time, a fault in each part of 3.146.0 (the Deleted tab,
 * sixty days and Restore; team admins on the team and in its row; the email
 * to them; Calendar users folded; the embed unchanged) and runs the check
 * that must catch it. Every file is put back from memory. Commit first, and
 * never run this while run-all.sh is running.
 */

$root = dirname( __DIR__ );
$P  = 'includes/class-sfaf-portal.php';
$D  = 'includes/class-sfaf-deleted.php';
$A  = 'includes/class-sfaf-team-alerts.php';
$TM = 'includes/class-sfaf-teams.php';
$CS = 'public/css/portal.css';
$CJ = 'public/js/calendar.js';
$T  = 'release-31460-test.php';
$L  = 'release-31460-live.php --run';
$I  = 'embed-identity-test.php';

$restore_if = "                            <td><?php if ( \$mine ) : ?>\n                                <form method=\"post\"";
$restore_all = "                            <td><?php if ( true ) : ?>\n                                <form method=\"post\"";

$plants = array(
    'who deleted it, not recorded' => array( $T, 'D: who deleted it, recorded', array(
        array( $D, "        update_post_meta( \$post_id, self::BY_META, (int) get_current_user_id() );\n", '' ),
    ) ),
    'Restore offered to everybody' => array( $T, 'D: a contributor not on the team cannot restore it', array(
        array( $P, $restore_if, $restore_all ),
    ) ),
    'Restore offered to everybody, in Chrome' => array( $L, 'PLANT D: ', array(
        array( $P, $restore_if, $restore_all ),
    ) ),
    'restore without the gate' => array( $T, 'D: Cal may not restore it', array(
        array( $P, "                if ( ! \$post || ! SFAF_Deleted::is_listed( \$post ) || ! \$this->can_edit_event( \$user, \$post ) ) {", "                if ( ! \$post || ! SFAF_Deleted::is_listed( \$post ) ) {" ),
    ) ),
    'a deleted event opens in the editor' => array( $T, 'D: a deleted event opens read only', array(
        array( $P, "        if ( \$post && SFAF_Deleted::is_listed( \$post ) ) {\n            \$this->render_deleted_event( \$user, \$post );", "        if ( false ) {\n            \$this->render_deleted_event( \$user, \$post );" ),
    ) ),
    'saved onto a deleted event' => array( $T, 'D: nothing is saved onto a deleted event', array(
        array( $P, "            if ( SFAF_Deleted::is_listed( \$post ) ) {\n                \$this->redirect( 'events/edit/' . \$event_id, array( 'msg' => 'deleted_event' ) );", "            if ( false ) {\n                \$this->redirect( 'events/edit/' . \$event_id, array( 'msg' => 'deleted_event' ) );" ),
    ) ),
    'rejected submissions listed' => array( $T, 'D: the deleted event is listed, the rejected submission is not', array(
        array( $D, "            && '' === (string) get_post_meta( (int) \$post->ID, SFAF_Uploads::META_REJECTED, true );", ';' ),
        array( $D, "            'meta_query'             => array( array( 'key' => SFAF_Uploads::META_REJECTED, 'compare' => 'NOT EXISTS' ) ),\n", '' ),
    ) ),
    'the tab named otherwise' => array( $T, 'D: Deleted sits after Archived and Removed at source', array(
        array( $P, "                'label' => 'Deleted',\n", "                'label' => 'Trash',\n" ),
    ) ),
    'thirty days for calendar events' => array( $T, 'D: a calendar event in the trash 40 days stays', array(
        array( $D, "        if ( \$t > 0 && \$t > time() - self::KEEP_DAYS * DAY_IN_SECONDS ) {", "        if ( false ) {" ),
    ) ),
    'sixty days for every post type' => array( $T, 'D: a page in the trash 40 days goes', array(
        array( $D, "|| ! \$post || 'uc_event' !== \$post->post_type || 'trash' !== \$post->post_status ) {", "|| ! \$post || 'trash' !== \$post->post_status ) {" ),
    ) ),
    'nothing past sixty days removed' => array( $T, 'D: one in the trash 61 days is removed', array(
        array( $D, "                wp_delete_post( \$id, true );\n", '' ),
    ) ),
    'a non-member made admin' => array( $T, 'T: a ticked non-member is not an admin', array(
        array( $TM, "        \$raw[ \$id ]['admins']  = array_values( array_intersect( \$leaders, \$members ) );", "        \$raw[ \$id ]['admins']  = \$leaders;" ),
        array( $TM, "                'admins'  => array_values( array_intersect(\n                    self::clean_ids( isset( \$team['admins'] ) ? \$team['admins'] : array() ),\n                    self::clean_ids( isset( \$team['users'] ) ? \$team['users'] : array() )\n                ) ),", "                'admins'  => self::clean_ids( isset( \$team['admins'] ) ? \$team['admins'] : array() )," ),
    ) ),
    'admins the form did not show dropped' => array( $T, 'T: admins outside the offered set are kept', array(
        array( $TM, "                        \$kept[] = \$uid;\n", '' ),
    ) ),
    'an admin taken out stays admin' => array( $T, 'T: put back, not an admin again by itself', array(
        array( $TM, "            if ( \$after !== \$before ) {\n                \$raw[ \$id ]['users']   = \$after;\n                \$raw[ \$id ]['admins']  = array_values( array_intersect( self::clean_ids( isset( \$team['admins'] ) ? \$team['admins'] : array() ), \$after ) );\n", "            if ( \$after !== \$before ) {\n                \$raw[ \$id ]['users']   = \$after;\n" ),
    ) ),
    'save_team drops the admins' => array( $T, 'T: save_team stores the ticked admins', array(
        array( $P, "                    isset( \$_POST['team_admins'] ) ? array_map( 'intval', (array) wp_unslash( \$_POST['team_admins'] ) ) : array()\n", "                    null\n" ),
    ) ),
    'the box after the x' => array( $T, 'T: in each row the Team admin box comes after the name and just before the x', array(
        array( $P, "                                            <label class=\"uc-member-x\" for=\"<?php echo esc_attr( \$box ); ?>\" aria-hidden=\"true\"><?php echo sfaf_icon( 'x', array( 'size' => '14px' ) ); ?></label>\n", '' ),
        array( $P, "                                            <label class=\"uc-member-admin\">\n", "                                            <label class=\"uc-member-x\" for=\"<?php echo esc_attr( \$box ); ?>\" aria-hidden=\"true\"><?php echo sfaf_icon( 'x', array( 'size' => '14px' ) ); ?></label>\n                                            <label class=\"uc-member-admin\">\n" ),
    ) ),
    'no Team admin heading' => array( $T, 'T: a Team admin heading over the column', array(
        array( $P, "<li class=\"uc-member-head\" aria-hidden=\"true\"><span class=\"uc-member-admin-head\">Change notifications</span></li>", '' ),
    ) ),
    'the heading off the column, in Chrome' => array( $L, 'PLANT T: ', array(
        array( $CS, ".uc-member-head { display: flex; justify-content: flex-end; margin: 0; padding: 0 31px 2px 0; }", ".uc-member-head { display: flex; justify-content: flex-end; margin: 0; padding: 0 0 2px 0; }" ),
    ) ),
    'the box inside the membership label, in Chrome' => array( $L, 'PLANT T: ', array(
        array( $CS, ".uc-member-in { position: absolute; top: 0; left: 0; width: 1px; height: 1px; margin: 0; opacity: 0; }", ".uc-member-in { position: absolute; top: 0; left: 0; width: 100%; height: 100%; margin: 0; opacity: 0; z-index: 2; }" ),
    ) ),
    'their own change emailed' => array( $T, 'A: Ben is not told of his own change', array(
        array( $A, "                if ( \$uid === (int) \$actor || in_array( \$uid, \$out, true ) ) {", "                if ( in_array( \$uid, \$out, true ) ) {" ),
    ) ),
    'the gate not asked' => array( $T, 'A: a new time emails the team admins the gate admits', array(
        array( $A, " || ! SFAF_Portal::user_can_edit_event( \$uid, (int) \$event_id ) ) {", ' ) {' ),
    ) ),
    'a new event emailed' => array( $T, 'A: a new event sends nothing', array(
        array( $A, "            if ( ! empty( \$new[ \$event_id ] ) || 'auto-draft'", "            if ( 'auto-draft'" ),
    ) ),
    'nobody signed in emailed' => array( $T, 'A: nobody signed in, nothing sent', array(
        array( $A, "        if ( \$actor <= 0 || empty( \$before ) ) {", "        if ( empty( \$before ) ) {" ),
    ) ),
    'no who' => array( $T, 'A: it says what changed, before and after, and who', array(
        array( $A, "                \$lines[] = \$label . ' changed from ' . \$from . ' to ' . \$to . ' by ' . \$by . '.';", "                \$lines[] = \$label . ' changed from ' . \$from . ' to ' . \$to . '.';" ),
    ) ),
    'deletion not told' => array( $T, 'A: deleted, and the team admins told', array(
        array( $A, "            return array( 'kind' => 'deleted', 'lines' => array( 'Deleted by ' . \$by . '.' ) );", "            return array( 'kind' => '', 'lines' => array() );" ),
    ) ),
    'no link' => array( $T, 'A: it links to the event', array(
        array( $A, "            \$html .= SFAF_Email::button( \$link, 'Open the event in caladmin' );", "            \$html .= SFAF_Email::para( 'Open the event in caladmin' );" ),
    ) ),
    'Calendar users open' => array( $T, 'U: Calendar users is a fold that starts shut', array(
        array( $P, "data-uc-users-fold<?php echo \$users_open ? ' open' : ''; ?>>", "data-uc-users-fold open>" ),
    ) ),
    'Calendar users open, in Chrome' => array( $L, 'PLANT U: ', array(
        array( $P, "data-uc-users-fold<?php echo \$users_open ? ' open' : ''; ?>>", "data-uc-users-fold open>" ),
    ) ),
    'a public file changes' => array( $I, 'differs from 3.145.0', array(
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
