<?php
/**
 * 3.152.0 IN CALADMIN'S OWN MARKUP: THE TICK, THE BOX, DELETE, THE PAGE.
 *
 *     php .claude/release-31520-editor-test.php
 *
 * The real render_event_form(), save_event_from_post(), dispatch_post(),
 * events_table() and render_reports() on wp-kit.php.
 *
 *   X  Exclude from reports: on Add event and Edit event, in the
 *      Classification card, ticked when stored; Add event saves it, Edit
 *      event unticked clears it, a post without the card leaves it alone
 *   B  How many attended?: on Edit event of a started event that takes no
 *      RSVPs here, or was imported; not before it starts, not on one that
 *      takes RSVPs here, never on Add event; its input and Save belong to a
 *      form outside the event form; attended_save stores it and asks the
 *      event gate; the RSVP page's check-in is #uc-checkin
 *   K  a started event with registrations: no Delete on Edit event, one line
 *      saying why, a padlock and no Remove on the Events list, and
 *      trash_event refusing it; an event with none keeps Delete
 *   S  a series with a past event: no Remove series on its screen, the
 *      reason in its place; series/remove says it and offers nothing;
 *      remove_series refuses; a series with none keeps Remove series
 *   P  the Reports page: Reports in the sidebar; series and organizers in
 *      one list; This FY, Last FY, Custom with From and To; PDF or CSV; a GET
 *      to reports/export carrying its nonce
 *
 * PLANT X, B, K, S and P in plant-31520.php.
 */

require __DIR__ . '/wp-kit.php';

$fails = array();
$count = 0;
function t( $label, $got, $want ) {
    global $fails, $count;
    $count++;
    if ( $got !== $want ) { $fails[] = $label . ': got ' . var_export( $got, true ) . ', wanted ' . var_export( $want, true ); }
}
function cap( $fn ) {
    $d = ob_get_level(); ob_start();
    try { $fn(); } catch ( Throwable $t ) { while ( ob_get_level() > $d ) { ob_end_clean(); } return 'THREW ' . get_class( $t ) . ' ' . $t->getMessage() . ' at ' . basename( $t->getFile() ) . ':' . $t->getLine(); }
    $h = ''; while ( ob_get_level() > $d ) { $h = ob_get_clean() . $h; } return $h;
}
function dom( $html ) {
    $doc = new DOMDocument();
    libxml_use_internal_errors( true );
    $doc->loadHTML( '<?xml encoding="utf-8"?>' . $html );
    libxml_clear_errors();
    return new DOMXPath( $doc );
}
$portal = ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor();
$user   = new WP_User();

/* The registrations table, as rows per event id. */
$GLOBALS['rows'] = array();
function world() {
    kit_reset();
    $GLOBALS['rows'] = array();
    $GLOBALS['kit_redirect_throws'] = true;
    $GLOBALS['kit_query'] = function ( $a ) {
        $o = array();
        foreach ( $GLOBALS['kit_posts'] as $id => $p ) {
            if ( ( isset( $a['post_type'] ) ? $a['post_type'] : 'uc_event' ) === $p->post_type ) { $o[] = ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? (int) $id : $p; }
        }
        return $o;
    };
    $GLOBALS['kit_db'] = function ( $method, $sql ) {
        if ( false === strpos( $sql, 'uc_rsvps' ) || ! preg_match( '/event_id = (\d+)/', $sql, $m ) ) {
            return 'get_results' === $method ? array() : null;
        }
        $rows = isset( $GLOBALS['rows'][ (int) $m[1] ] ) ? $GLOBALS['rows'][ (int) $m[1] ] : array();
        if ( 'get_var' === $method ) {
            if ( false !== strpos( $sql, "status = 'confirmed'" ) ) {
                $rows = array_filter( $rows, function ( $r ) { return 'confirmed' === $r['status']; } );
            }
            return preg_match( '/COUNT\(\*\)/', $sql ) ? count( $rows ) : null;
        }
        return 'get_results' === $method ? array_map( function ( $r ) { return (object) $r; }, $rows ) : null;
    };
}
function event( $days, $meta = array(), $status = 'publish' ) {
    $id = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => $status, 'post_title' => 'Coffee social', 'post_author' => 1 ) );
    foreach ( array_merge( array( '_uc_event_date' => date( 'Y-m-d', strtotime( ( $days >= 0 ? '+' : '' ) . $days . ' days' ) ), '_uc_start_time' => '10:00', '_uc_end_time' => '11:00', '_uc_rsvp_enabled' => '1' ), $meta ) as $k => $v ) {
        update_post_meta( $id, $k, $v );
    }
    return $id;
}
function editor( $id ) {
    global $portal, $user;
    $_GET = array( 'edit_scope' => 'this' );
    return cap( function () use ( $portal, $user, $id ) { kit_call( 'SFAF_Portal', 'render_event_form', $portal, array( $user, $id ) ); } );
}
function post( $action, $fields ) {
    global $portal;
    $_GET  = array();
    $_POST = array_merge( array( 'uc_action' => $action, 'uc_nonce' => 'nonce' ), $fields );
    try { kit_call( 'SFAF_Portal', 'dispatch_post', $portal, array( $action ) ); }
    catch ( KitRedirect $r ) { return 'REDIRECT ' . $GLOBALS['kit_redirect']; }
    catch ( Throwable $t ) { return 'THREW ' . $t->getMessage(); }
    return '';
}
function save( $id, $over ) {
    global $portal;
    $_GET  = array();
    $_POST = array_merge( array(
        'event_id' => $id, 'save_mode' => 'publish', 'title' => 'Coffee social', 'date' => date( 'Y-m-d', strtotime( '+9 days' ) ),
        'start_time' => '18:00', 'end_time' => '19:30', 'uc_organizer_present' => '1', 'organizer' => array( '11' ),
        'uc_category_present' => '1', 'category' => array( '11' ), 'description' => '<p>Weekly.</p>',
        'uc_online_present' => '1', 'uc_online' => '0',
        'location_mode' => 'custom', 'location_street' => '1035 Market Street', 'location_city' => 'San Francisco',
    ), $over );
    try { $r = kit_call( 'SFAF_Portal', 'save_event_from_post', $portal, array( new WP_User() ) ); return is_array( $r ) ? (int) $r['id'] : 0; }
    catch ( Throwable $t ) { return 'THREW ' . $t->getMessage(); }
}

/* ======================================================================== X */
world();
$add = editor( 0 );
$x   = dom( $add );
t( 'PLANT X.1: Add event has the tick, in the Classification card', $x->query( '//section[@data-uc-card="classification"]//input[@type="checkbox"][@name="uc_exclude_reports"]' )->length, 1 );
t( 'X: and its marker', $x->query( '//section[@data-uc-card="classification"]//input[@type="hidden"][@name="uc_exclude_present"]' )->length, 1 );
t( 'X: unticked on a new event', $x->query( '//input[@name="uc_exclude_reports"][@checked]' )->length, 0 );
$E = event( 5, array( SFAF_Attendance::EXCLUDE_META => '1' ) );
$x = dom( editor( $E ) );
t( 'PLANT X.2: Edit event has it, ticked when stored', $x->query( '//section[@data-uc-card="classification"]//input[@name="uc_exclude_reports"][@checked]' )->length, 1 );
t( 'X: the words', false !== strpos( $add, 'Exclude from reports' ), true );

$new = save( 0, array( 'uc_exclude_present' => '1', 'uc_exclude_reports' => '1' ) );
t( 'PLANT X.3: Add event saves it at the first save', is_int( $new ) && $new > 0 ? SFAF_Attendance::is_excluded( $new ) : $new, true );
save( $E, array( 'uc_exclude_present' => '1' ) );
t( 'PLANT X.4: unticked on Edit event clears it', SFAF_Attendance::is_excluded( $E ), false );
SFAF_Attendance::set_excluded( $E, true );
save( $E, array() );
t( 'X: a post without the card leaves it alone', SFAF_Attendance::is_excluded( $E ), true );

/* ======================================================================== B */
world();
$past_none = event( -2, array( '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => 14 ) );
$future    = event( 3, array( '_uc_rsvp_enabled' => '0' ) );
$past_rsvp = event( -2 );
$imported  = event( -2, array( SFAF_Sources::META_SOURCE => 'eventbrite' ) );
$h = editor( $past_none );
$x = dom( $h );
$box = $x->query( '//section[@data-uc-card="registration"]//*[@id="uc-attendance"]' );
t( 'PLANT B.1: How many attended? on a started event with No RSVP, in the RSVP card', $box->length, 1 );
t( 'B: marked a saved-event action', $box->length ? $box->item( 0 )->getAttribute( 'data-uc-saved-action' ) : '', 'attendance' );
$in = $x->query( '//*[@id="uc-attendance"]//input[@name="attended"]' );
t( 'B: its number', $in->length ? $in->item( 0 )->getAttribute( 'value' ) : null, '14' );
$fid = $in->length ? $in->item( 0 )->getAttribute( 'form' ) : '';
t( 'PLANT B.2: the input and its Save belong to a form outside the event form', array(
    '' !== $fid,
    $x->query( '//*[@id="uc-attendance"]//button[@type="submit"][@form="' . $fid . '"]' )->length,
    $x->query( '//form[@id="' . $fid . '"]//input[@name="uc_action"][@value="attended_save"]' )->length,
    $x->query( '//form//form[@id="' . $fid . '"]' )->length,
), array( true, 1, 1, 0 ) );
t( 'B: the label', false !== strpos( $h, 'How many attended?' ), true );
t( 'PLANT B.3: not before it starts', dom( editor( $future ) )->query( '//*[@id="uc-attendance"]' )->length, 0 );
t( 'PLANT B.4: not on one that takes RSVPs here', dom( editor( $past_rsvp ) )->query( '//*[@id="uc-attendance"]' )->length, 0 );
t( 'B: on an imported one', dom( editor( $imported ) )->query( '//*[@id="uc-attendance"]' )->length, 1 );
t( 'B: never on Add event', dom( editor( 0 ) )->query( '//*[@id="uc-attendance"]' )->length, 0 );

$said = post( 'attended_save', array( 'event_id' => $past_none, 'attended' => '22' ) );
t( 'PLANT B.5: attended_save stores it', SFAF_Attendance::box( $past_none ), 22 );
t( 'B: and lands on the box', false !== strpos( $said, 'events/edit/' . $past_none ) && false !== strpos( $said, '#uc-attendance' ), true );
post( 'attended_save', array( 'event_id' => $past_none, 'attended' => '' ) );
t( 'B: an empty box clears it', SFAF_Attendance::box( $past_none ), null );
post( 'attended_save', array( 'event_id' => $future, 'attended' => '9' ) );
t( 'B: a future event takes none', SFAF_Attendance::box( $future ), null );
$GLOBALS['kit_users'] = array( (object) array( 'ID' => 7, 'user_email' => 'x@sfaf.org', 'display_name' => 'X' ) );
$GLOBALS['kit_user_id'] = 7;
$GLOBALS['kit_refused'] = array( 7 );
$said = post( 'attended_save', array( 'event_id' => $past_none, 'attended' => '99' ) );
t( 'PLANT B.6: the event gate is asked', array( 0 === strpos( $said, 'THREW wp_die' ), SFAF_Attendance::box( $past_none ) ), array( true, null ) );
$GLOBALS['kit_user_id'] = 1; $GLOBALS['kit_refused'] = array(); $GLOBALS['kit_users'] = array();
$src = file_get_contents( $GLOBALS['kit_root'] . '/includes/class-sfaf-portal.php' );
t( 'B: the RSVP page\'s check-in is #uc-checkin', substr_count( $src, '<div class="uc-checkin-bar" id="uc-checkin" data-uc-checkin-bar>' ), 1 );

/* ======================================================================== K */
world();
$kept = event( -2 );
$GLOBALS['rows'][ $kept ] = array( array( 'id' => 1, 'event_id' => $kept, 'status' => 'cancelled', 'checked_in_at' => null, 'walk_in' => 0, 'email' => 'a@example.org', 'first_name' => 'A', 'last_name' => 'B', 'phone' => '' ) );
$free = event( -2, array( '_uc_rsvp_enabled' => '0' ) );
$h = editor( $kept );
$x = dom( $h );
t( 'PLANT K.1: no Delete on Edit event', $x->query( '//button[@data-uc-dialog-open="uc-delete-this"] | //*[@id="uc-delete-this"]' )->length, 0 );
t( 'K: one line saying why', false !== strpos( $h, 'This event has started and has registrations or attendance recorded, so it cannot be deleted.' ), true );
t( 'K: an event with none keeps Delete', dom( editor( $free ) )->query( '//button[@data-uc-dialog-open="uc-delete-this"]' )->length, 1 );
$list = cap( function () use ( $portal, $user, $kept, $free ) { kit_call( 'SFAF_Portal', 'events_table', $portal, array( array( $kept, $free ), $user ) ); } );
$x = dom( $list );
$remove = function ( $id ) use ( $x ) { return $x->query( '//form[.//input[@name="uc_action"][@value="trash_event"]][.//input[@name="event_id"][@value="' . $id . '"]]' )->length; };
t( 'PLANT K.2: no Remove on the Events list', $remove( $kept ), 0 );
t( 'K: a padlock in its place', false !== strpos( $list, 'This event has started and has registrations or attendance recorded, so it cannot be deleted.' ), true );
$boxed = event( -2, array( '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => 40 ) );
t( 'PLANT K.4: a started event with How many attended? has no Delete either', dom( editor( $boxed ) )->query( '//button[@data-uc-dialog-open="uc-delete-this"]' )->length, 0 );
$said = post( 'trash_event', array( 'event_id' => $boxed ) );
t( 'K: and trash_event refuses it', array( false !== strpos( $said, 'msg=delete_kept' ), get_post_status( $boxed ) ), array( true, 'publish' ) );
t( 'K: an event with none keeps Remove', $remove( $free ), 1 );
$said = post( 'trash_event', array( 'event_id' => $kept ) );
t( 'PLANT K.3: trash_event refuses it', array( false !== strpos( $said, 'msg=delete_kept' ), get_post_status( $kept ) ), array( true, 'publish' ) );

/* ======================================================================== S */
world();
// Series queries filtered as WP_Query would: type, status, series, and the past clause.
$GLOBALS['kit_query'] = function ( $a ) {
    $o = array();
    foreach ( $GLOBALS['kit_posts'] as $id => $p ) {
        if ( 'uc_event' !== $p->post_type || ( isset( $a['post_status'] ) && ! in_array( $p->post_status, (array) $a['post_status'], true ) ) ) { continue; }
        foreach ( isset( $a['tax_query'] ) ? (array) $a['tax_query'] : array() as $tq ) {
            if ( ! is_array( $tq ) || ! isset( $tq['taxonomy'] ) ) { continue; }
            $on = isset( $GLOBALS['kit_terms'][ (int) $id ][ $tq['taxonomy'] ] ) ? $GLOBALS['kit_terms'][ (int) $id ][ $tq['taxonomy'] ] : array();
            if ( ! array_intersect( array_map( 'intval', (array) $tq['terms'] ), $on ) ) { continue 2; }
        }
        if ( isset( $a['meta_query']['past'] ) && ! ( get_post_meta( $id, '_uc_event_date', true ) < $a['meta_query']['past']['value'] ) ) { continue; }
        $o[] = ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? (int) $id : $p;
    }
    return $o;
};
$GLOBALS['kit_get_posts'] = $GLOBALS['kit_query'];
wp_set_object_terms( event( -20 ), array( 11 ), 'uc_series' );
wp_set_object_terms( event( 20 ), array( 12 ), 'uc_series' );
$series = function ( $id ) use ( $portal, $user ) { $_GET = array(); return cap( function () use ( $portal, $user, $id ) { kit_call( 'SFAF_Portal', 'render_series_edit', $portal, array( $user, $id ) ); } ); };
$h11 = $series( 11 );
$x   = dom( $h11 );
t( 'S: the series screen renders', 0 === strpos( $h11, 'THREW' ) ? substr( $h11, 0, 200 ) : 'ok', 'ok' );
t( 'PLANT S.4: no Remove series on a series with a past event', $x->query( '//a[contains(@href,"series/remove/11")]' )->length, 0 );
t( 'S: the reason in its place, in the bar', $x->query( '//*[@data-uc-series-bar]//*[@data-uc-series-kept][normalize-space()="This series has past events, so it cannot be removed."]' )->length, 1 );
$x12 = dom( $series( 12 ) );
t( 'PLANT S.5: a series with none keeps Remove series', array( $x12->query( '//a[contains(@href,"series/remove/12")]' )->length, $x12->query( '//*[@data-uc-series-kept]' )->length ), array( 1, 0 ) );
$rm = cap( function () use ( $portal, $user ) { kit_call( 'SFAF_Portal', 'render_series_remove', $portal, array( $user, 11 ) ); } );
$xr = dom( $rm );
t( 'PLANT S.6: series/remove says why and offers nothing', array( $xr->query( '//*[@data-uc-series-kept]' )->length, $xr->query( '//input[@name="uc_action"][@value="remove_series"]' )->length ), array( 1, 0 ) );
t( 'S: series/remove still offers it on a series with none', dom( cap( function () use ( $portal, $user ) { kit_call( 'SFAF_Portal', 'render_series_remove', $portal, array( $user, 12 ) ); } ) )->query( '//input[@name="uc_action"][@value="remove_series"]' )->length > 0, true );
$said = post( 'remove_series', array( 'series_id' => 11, 'remove_mode' => 'keep_events' ) );
t( 'PLANT S.7: remove_series refuses, back on the series, saying why', array( false !== strpos( $said, 'series/edit/11' ) && false !== strpos( $said, 'msg=series_has_past' ) ), array( true ) );

/* ======================================================================== P */
world();
$GLOBALS['kit_terms_fake'] = true;
$_GET = array();
$page = cap( function () use ( $portal, $user ) { kit_call( 'SFAF_Portal', 'render_reports', $portal, array( $user ) ); } );
$x = dom( $page );
t( 'P: the page renders', 0 === strpos( $page, 'THREW' ) ? $page : 'ok', 'ok' );
t( 'PLANT P.1: Reports in the sidebar', $x->query( '//aside[contains(@class,"uc-portal-sidebar")]//a[contains(@href,"reports")]' )->length, 1 );
$form = $x->query( '//form[@data-uc-report-form]' );
t( 'PLANT P.2: a GET to reports/export', $form->length ? array( strtolower( $form->item( 0 )->getAttribute( 'method' ) ), (bool) preg_match( '#/reports/export$#', $form->item( 0 )->getAttribute( 'action' ) ) ) : array(), array( 'get', true ) );
t( 'P: carrying its nonce', $x->query( '//form[@data-uc-report-form]//input[@name="_wpnonce"]' )->length, 1 );
$opts = array();
foreach ( $x->query( '//select[@name="report_for"]//option' ) as $o ) { $opts[] = explode( ':', $o->getAttribute( 'value' ) )[0]; }
t( 'PLANT P.3: series and organizers in one list', array_values( array_unique( $opts ) ), array( 'series', 'organizer' ) );
$ranges = array();
foreach ( $x->query( '//input[@name="range"]' ) as $r ) { $ranges[] = $r->getAttribute( 'value' ); }
t( 'PLANT P.4: This FY, Last FY, Custom', $ranges, array( 'this_fy', 'last_fy', 'custom' ) );
t( 'P: This FY checked', $x->query( '//input[@name="range"][@value="this_fy"][@checked]' )->length, 1 );
t( 'P: From and To', array( $x->query( '//input[@type="date"][@name="from"]' )->length, $x->query( '//input[@type="date"][@name="to"]' )->length ), array( 1, 1 ) );
$fy = SFAF_Reports::fiscal_year( 'this' );
t( 'P: This FY names its dates', false !== strpos( $page, esc_html( SFAF_Reports::range_label( $fy[0], $fy[1] ) ) ), true );
$fmts = array();
foreach ( $x->query( '//input[@name="format"]' ) as $r ) { $fmts[] = $r->getAttribute( 'value' ); }
t( 'PLANT P.5: PDF or CSV', $fmts, array( 'pdf', 'csv' ) );
t( 'P: the section and card it is built from', array( $x->query( '//section[@class="uc-section"]/div[@class="uc-section-head"]' )->length, $x->query( '//section[@class="uc-section"]/div[@class="uc-card"]//form' )->length ), array( 1, 1 ) );
t( 'P: its button in an action row', $x->query( '//form[@data-uc-report-form]/div[@class="uc-form-actions"]/button[@type="submit"]' )->length, 1 );

/* ======================================================================== */
if ( $fails ) {
    echo 'FAIL: ' . count( $fails ) . " of $count\n  " . implode( "\n  ", $fails ) . "\n";
    exit( 1 );
}
echo "OK: $count checks (Exclude from reports, How many attended?, what cannot be deleted, a series with past events, the Reports page)\n";
