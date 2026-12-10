<?php
/**
 * THE 3.151.0 CHECKS, MADE TO FAIL ON PURPOSE.
 *
 *     php .claude/plant-31510.php [part of a plant's name]
 *
 * Plants, one at a time, a fault in each part of 3.151.0 (the place, its
 * redirect, Back, the rows landed on, page numbers, the scope, the kept
 * search, New replies, the cutoff, Mark as read, the red badge's link and
 * its look, the embed left alone) and runs the check that must catch it.
 * Every file is put back from memory. Commit first, and never run this while
 * run-all.sh is running.
 */

$root = dirname( __DIR__ );
$PT = 'includes/class-sfaf-portal.php';
$IB = 'includes/class-sfaf-text-inbox.php';
$PC = 'public/css/portal.css';
$PJ = 'public/js/portal.js';
$EJ = 'public/js/embed.js';
$T  = 'release-31510-test.php';
$L  = 'release-31510-live.php --run';
$I  = 'embed-identity-test.php';

$plants = array(
    /* P. The place. */
    'the list not remembered' => array( $T, 'P: the list is remembered as drawn', array(
        array( $PT, "        \$all[ \$screen ] = \$now;\n        update_user_meta(", "        \$all[ \$screen ] = array();\n        update_user_meta(" ),
    ) ),
    'its message remembered too' => array( $T, 'P: never its message, an unknown argument or an array', array(
        array( $PT, "            'events'  => array( 'view', 'scope', 's',", "            'events'  => array( 'msg', 'view', 'scope', 's'," ),
    ) ),
    'one place for everybody' => array( $T, 'P: per person', array(
        array( $PT, "        \$all = get_user_meta( \$uid, self::PLACE_META, true );\n        return", "        \$all = get_user_meta( 1, self::PLACE_META, true );\n        return" ),
    ) ),
    'a redirect forgets the place' => array( $T, 'P: an action returns to the place', array(
        array( $PT, "        \$args = \$this->with_place( (string) \$path, (array) \$args );\n", '' ),
    ) ),
    'the place beats the redirect' => array( $T, 'P: what the redirect says wins', array(
        array( $PT, "        return array_merge( \$place, \$args );", "        return array_merge( \$args, \$place );" ),
    ) ),
    'another view keeps the page' => array( $T, 'another view leaves the page behind', array(
        array( $PT, "            unset( \$place['paged'] );\n", '' ),
    ) ),
    'another event\'s RSVP search' => array( $T, 'P: and never another event\'s', array(
        array( $PT, " || (int) \$args['event_id'] !== (int) \$place['event_id'] ) ) {", " ) ) {" ),
    ) ),
    'no anchor' => array( $T, 'P: on the row acted on', array(
        array( $PT, "            \$url .= '#' . rawurlencode( \$anchor );", "            \$url .= '';" ),
    ) ),
    'Back to a bare list' => array( $T, 'P: Back is the place, on the event', array(
        array( $PT, "        return \$event_id ? \$url . '#uc-event-' . (int) \$event_id : \$url;", "        return \$this->url( \$screen );" ),
    ) ),
    'Edit event\'s Back bare' => array( $T, 'P: Edit event\'s Back, the scope dialog\'s', array(
        array( $PT, "                <a href=\"<?php echo esc_url( \$this->place_url( 'events', (int) \$event_id ) ); ?>\" class=\"uc-btn uc-back-btn\">", "                <a href=\"<?php echo esc_url( \$this->url( 'events' ) ); ?>\" class=\"uc-btn uc-back-btn\">" ),
    ) ),
    'the router remembers nothing' => array( $T, 'P: the router remembers a list on each GET', array(
        array( $PT, "            \$this->remember_place( \$user, \$page );\n", '' ),
    ) ),
    'no row anchor' => array( $T, 'P: each Events row is its event\'s anchor', array(
        array( $PT, "                \$st   = get_post_status( \$id );\n                ?>\n                <tr id=\"uc-event-<?php echo (int) \$id; ?>\">", "                \$st   = get_post_status( \$id );\n                ?>\n                <tr>" ),
    ) ),
    'the category name on the filter\'s key' => array( $T, 'P: the message names the category from cat_name', array(
        array( $PT, "            \$cat     = isset( \$_GET['cat_name'] ) ? sanitize_text_field( wp_unslash( \$_GET['cat_name'] ) ) : '';", "            \$cat     = isset( \$_GET['cat'] ) ? sanitize_text_field( wp_unslash( \$_GET['cat'] ) ) : '';" ),
    ) ),
    'page numbers drop missing' => array( $T, 'P: page numbers keep the events missing something', array(
        array( $PT, "            'missing' => isset( \$filters['missing'] ) ? \$filters['missing'] : '',\n", '' ),
    ) ),
    'the toggle drops the dates' => array( $T, 'P: My events or All events keeps the dates', array(
        array( $PT, "            'from'    => \$filters['from'],\n            'to'      => \$filters['to'],\n            'orderby' => \$orderby,\n            'order'   => \$order,\n        ) );\n        ?>", "            'orderby' => \$orderby,\n            'order'   => \$order,\n        ) );\n        ?>" ),
    ) ),
    'the scope not remembered' => array( $T, 'P: is where the next visit opens', array(
        array( $PT, "        return ( \$uid && 'all' === get_user_meta( \$uid, self::SCOPE_META, true ) ) ? 'all' : 'mine';", "        return 'mine';" ),
    ) ),
    'one scope for everybody' => array( $T, 'P: for that person only', array(
        array( $PT, "        return ( \$uid && 'all' === get_user_meta( \$uid, self::SCOPE_META, true ) ) ? 'all' : 'mine';", "        return ( 'all' === get_user_meta( 1, self::SCOPE_META, true ) ) ? 'all' : 'mine';" ),
    ) ),
    'any scope taken' => array( $T, 'P: nothing else is a scope', array(
        array( $PT, "in_array( \$_GET['scope'], array( 'all', 'mine' ), true )", "'' !== \$_GET['scope']" ),
    ) ),
    'a landed row under the bar, in Chrome' => array( $L, 'PLANT A:', array(
        array( $PC, '.uc-portal [id^="uc-event-"] { scroll-margin-top: 88px; }', '' ),
    ) ),

    /* K. The kept search. */
    'a kept search never put back, in Chrome' => array( $L, 'PLANT K:', array(
        array( $PJ, "                    box.value = v;\n", '' ),
    ) ),
    'a kept search put back twice, in Chrome' => array( $L, 'PLANT K:', array(
        array( $PJ, "            window.sessionStorage.removeItem(key);\n", '' ),
    ) ),

    /* R. New replies. */
    'oldest reply first' => array( $T, 'R: newest reply first', array(
        array( $PT, "        usort( \$out, function ( \$a, \$b ) { return \$b['last'] - \$a['last']; } );", "        usort( \$out, function ( \$a, \$b ) { return \$a['last'] - \$b['last']; } );" ),
    ) ),
    'no cutoff' => array( $T, 'R: 15 days after, it does not', array(
        array( $PT, "        return current_time( 'Y-m-d' ) <= \$until;", "        return true;" ),
    ) ),
    'the end date ignored' => array( $T, 'R: counted from the last day of an event that runs several', array(
        array( $PT, "        \$last = (string) get_post_meta( (int) \$event_id, '_uc_end_date', true );\n        if ( '' === \$last ) {", "        \$last = '';\n        if ( '' === \$last ) {" ),
    ) ),
    'a trashed event counts' => array( $T, 'R: an event in the trash does not count', array(
        array( $PT, " || 'trash' === \$post->post_status\n", "\n" ),
    ) ),
    'the sidebar ignores the cutoff' => array( $T, 'R: 15 days after, it does not, anywhere', array(
        array( $PT, "        foreach ( \$this->reply_events( \$user ) as \$r ) {\n            if ( \$event_id && \$r['id'] !== (int) \$event_id ) {\n                continue;\n            }\n            \$count += \$r['n'];", "        foreach ( SFAF_Text_Inbox::unseen( \$user->ID ) as \$rid => \$rn ) {\n            if ( \$event_id && (int) \$rid !== (int) \$event_id ) {\n                continue;\n            }\n            \$count += (int) \$rn;" ),
    ) ),
    'opening the page marks them read' => array( $T, 'R: opening the RSVP page marks nothing read', array(
        array( $PT, "            \$this->replies_new[ \$event_id ] = SFAF_Text_Inbox::unseen_ids( \$user->ID, \$event_id );\n", "            \$this->replies_new[ \$event_id ] = SFAF_Text_Inbox::unseen_ids( \$user->ID, \$event_id );\n            if ( \$this->replies_new[ \$event_id ] ) { SFAF_Text_Inbox::mark_seen( \$user->ID, \$event_id, max( \$this->replies_new[ \$event_id ] ) ); }\n" ),
    ) ),
    'no Mark as read on Replies' => array( $T, 'R: Replies offers Mark as read', array(
        array( $PT, "                <?php if ( \$new ) : ?>\n                    <form method=\"post\" action=\"<?php echo esc_url( \$this->url( 'rsvps' ) ); ?>\"", "                <?php if ( false ) : ?>\n                    <form method=\"post\" action=\"<?php echo esc_url( \$this->url( 'rsvps' ) ); ?>\"" ),
    ) ),
    'no count on the tab' => array( $T, 'R: a New replies tab, with its count', array(
        array( $PT, "echo esc_html( \$def['label'] . ( \$tab_n ? ' (' . \$tab_n . ')' : '' ) );", "echo esc_html( \$def['label'] );" ),
    ) ),
    'the tab drawn as the events table' => array( $T, 'R: the tab lists each event', array(
        array( $PT, "        if ( 'replies' === \$view ) {\n            \$this->render_reply_events( \$user, \$view, \$filters, \$sort );\n            return;\n        }", '' ),
        array( $PT, "        \$rows  = \$this->reply_events( \$user );\n        \$total = 0;", "        \$rows  = array();\n        \$total = 0;" ),
    ) ),
    'Mark as read marks nothing' => array( $T, 'R: and that event is read, the others not', array(
        array( $PT, "                    SFAF_Text_Inbox::mark_seen( \$user->ID, \$event_id, (int) \$last[ \$event_id ]['id'] );", "                    // nothing" ),
    ) ),
    'Mark as read for everybody' => array( $T, 'R: by this person only', array(
        array( $IB, "        \$seen = self::seen( (int) \$user_id );\n        \$rows = (array) \$wpdb->get_results(\n            'SELECT id, event_id, created_at", "        \$seen = array();\n        \$rows = (array) \$wpdb->get_results(\n            'SELECT id, event_id, created_at" ),
        array( $PT, "                    SFAF_Text_Inbox::mark_seen( \$user->ID, \$event_id, (int) \$last[ \$event_id ]['id'] );", "                    SFAF_Text_Inbox::mark_seen( \$user->ID, \$event_id, (int) \$last[ \$event_id ]['id'] ); SFAF_Text_Inbox::mark_seen( 8, \$event_id, (int) \$last[ \$event_id ]['id'] );" ),
    ) ),
    'Mark as read on any event' => array( $T, 'R: never on an event the person may not edit', array(
        array( $PT, "                \$event_id = (int) \$which;\n                \$post     = \$event_id ? get_post( \$event_id ) : null;\n                if ( ! \$post || 'uc_event' !== \$post->post_type || ! \$this->can_edit_event( \$user, \$post ) ) {", "                \$event_id = (int) \$which;\n                \$post     = \$event_id ? get_post( \$event_id ) : null;\n                if ( ! \$post || 'uc_event' !== \$post->post_type ) {" ),
    ) ),
    'Mark all as read on any event' => array( $T, 'R: and Mark all as read leaves those alone', array(
        array( $PT, "                        if ( \$post && 'uc_event' === \$post->post_type && \$this->can_edit_event( \$user, \$post ) ) {\n                            SFAF_Text_Inbox::mark_seen(", "                        if ( \$post && 'uc_event' === \$post->post_type ) {\n                            SFAF_Text_Inbox::mark_seen(" ),
    ) ),
    'Mark as read on the RSVP page goes to the tab' => array( $T, 'R: on the RSVP page it returns to its Replies', array(
        array( $PT, "                if ( isset( \$_POST['back'] ) && 'rsvps' === \$_POST['back'] ) {", "                if ( false ) {" ),
    ) ),
    'the unseen last ignores the mark' => array( $T, 'R: a later reply moves its event up', array(
        array( $IB, "            if ( \$e && (int) \$r->id > ( isset( \$seen[ \$e ] ) ? \$seen[ \$e ] : 0 ) ) {\n                \$out[ \$e ] = array(", "            if ( \$e && (int) \$r->id > 0 && ! isset( \$out[ \$e ] ) ) {\n                \$out[ \$e ] = array(" ),
    ) ),

    /* The red badge. */
    'the badge inside Events again' => array( $T, 'R: the item\'s link closes before the badge\'s opens', array(
        array( $PT, "                        </a>\n                        <?php if ( \$reply_link ) : ?>\n                            <a href=", "                        <?php if ( \$reply_link ) : ?>\n                            <a href=" ),
        array( $PT, "data-uc-replies-badge><?php echo (int) \$replies_count; ?><span class=\"uc-visually-hidden\"> new <?php echo 1 === \$replies_count ? 'reply' : 'replies'; ?></span></a>\n                        </div>\n                        <?php endif; ?>", "data-uc-replies-badge><?php echo (int) \$replies_count; ?><span class=\"uc-visually-hidden\"> new <?php echo 1 === \$replies_count ? 'reply' : 'replies'; ?></span></a>\n                        </div>\n                        <?php endif; ?>\n                        </a>" ),
    ) ),
    'the badge links to Events, in Chrome' => array( $L, 'PLANT B:', array(
        array( $PT, "<a href=\"<?php echo esc_url( add_query_arg( 'view', 'replies', \$this->url( 'events' ) ) ); ?>\"", "<a href=\"<?php echo esc_url( \$this->url( 'events' ) ); ?>\"" ),
    ) ),
    'the badge drawn below Events, in Chrome' => array( $L, 'PLANT B:', array(
        array( $PC, ".uc-portal .uc-nav-badge-link { position: absolute; right: 12px; top: 0; bottom: 0; height: 20px; margin: auto 0; }", ".uc-portal .uc-nav-badge-link { margin: 0 0 0 48px; }" ),
    ) ),
    'the label runs under the badge, in Chrome' => array( $L, 'PLANT B:', array(
        array( $PC, ".uc-portal .uc-nav-badge-link { position: absolute; right: 12px;", ".uc-portal .uc-nav-badge-link { position: absolute; right: 150px;" ),
    ) ),
    'the red focus ring on the sidebar, in Chrome' => array( $L, 'PLANT B:', array(
        array( $PC, ".uc-portal a.uc-reply-badge.uc-nav-badge-link:focus-visible {", ".uc-portal a.uc-nav-badge-link:focus-visible {" ),
    ) ),
    'Mark all as read outside the card, in Chrome' => array( $L, 'PLANT L:', array(
        array( $PT, "                    <form method=\"post\" action=\"<?php echo esc_url( \$this->url( 'events' ) ); ?>\" class=\"uc-inline-form\" data-uc-replies-read-all>", "                    <form method=\"post\" action=\"<?php echo esc_url( \$this->url( 'events' ) ); ?>\" class=\"uc-inline-form\" style=\"position:absolute;left:-400px\" data-uc-replies-read-all>" ),
    ) ),

    /* The embed. */
    'a public file changes' => array( $I, 'differs from 3.150.0', array(
        array( $EJ, " *        data-category=\"support-groups\"\n", " *        data-category=\"support-groups\" \n" ),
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
