<?php
/**
 * 3.154.0, WHAT A TEST CAN SETTLE WITHOUT A BROWSER: ANALYTICS' FILTERS,
 * THE TREND, THE SPLITS AND LAST FY'S WORDING.
 *
 *     php .claude/release-31540-test.php
 *
 * The real SFAF_Analytics and SFAF_Reports::tally() on mail-kit.php's table
 * model. The markup and the files are release-31540-editor-test.php's, the
 * page in Chrome release-31540-live.php's.
 *
 *   I  the address: a list of ids is "12,34", sorted, without repeats or
 *      anything that is not a positive whole number; a figure for the trend,
 *      Total attendance unless another is named; the query writes them back
 *   F  several filters: any chosen organizer, series or category matches
 *      within a kind, every kind must match; a chip a choice, each removing
 *      only itself; chosen organizers offer only their series, and a series
 *      outside them is dropped; a team member applies only their team's
 *   G  one row per chosen organizer or series: a row's link narrows to that
 *      one alone; "No organizer" only when no organizer is chosen
 *   W  the trend: a step a month up to today, or a week, Monday to Sunday and
 *      cut at the month's ends, for This month; every figure on every step,
 *      adding up to the page's; a step opens its dates; a long range keeps
 *      only the months with something in them
 *   S  the splits and the meters: held and canceled, registered and walk-ins,
 *      emails, texts and WhatsApp, unique people and return visits
 *   N  last FY: with nothing to compare, "No figure for last FY", never a
 *      change; with something, the change
 *   P  the PDF is the page printed: no PDF built on the server, the export a
 *      CSV, which carries the trend
 *
 * PLANT I, F, G, W, S, N and P in plant-31540.php.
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
if ( ! function_exists( 'delete_term_meta' ) ) { function delete_term_meta( $id, $k ) { unset( $GLOBALS['mk_tmeta'][ (int) $id ][ $k ] ); return true; } }
function sfaf_event_image_url( $id ) { return (string) get_post_meta( $id, '_uc_external_image', true ); }
foreach ( array( 'class-sfaf-team-alerts', 'class-sfaf-pdf', 'class-sfaf-event-report', 'class-sfaf-attendance', 'class-sfaf-reports',
                 'class-sfaf-categories', 'class-sfaf-no-picture', 'class-sfaf-text-inbox', 'class-sfaf-analytics' ) as $f ) {
    require_once $root . '/includes/' . $f . '.php';
}

function d( $days ) { return date( 'Y-m-d', strtotime( ( $days >= 0 ? '+' : '' ) . $days . ' days' ) ); }
function ev( $title, $date, $meta = array(), $args = array() ) {
    $id = mk_post( array_merge( array( 'post_title' => $title, 'post_author' => 0, 'post_date' => '2020-01-01 09:00:00' ), $args ) );
    foreach ( array_merge( array( '_uc_event_date' => $date, '_uc_start_time' => '10:00', '_uc_end_time' => '11:00', '_uc_rsvp_enabled' => '1', '_uc_external_image' => 'https://x.example/p.jpg' ), $meta ) as $k => $v ) {
        update_post_meta( $id, $k, $v );
    }
    return $id;
}
function box( $title, $date, $n, $meta = array() ) {
    return ev( $title, $date, array_merge( array( '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => $n ), $meta ) );
}
function row( $event, $first, $email = '', $in = false, $extra = array() ) {
    $GLOBALS['wpdb']->insert( 'wp_uc_rsvps', array_merge( array(
        'event_id' => (int) $event, 'name' => $first, 'first_name' => $first, 'last_name' => 'Zz' . $first, 'email' => $email,
        'phone' => '', 'status' => 'confirmed', 'token' => bin2hex( random_bytes( 16 ) ), 'created_at' => date( 'Y-m-d H:i:s' ), 'format' => '',
        'removed_by' => 0, 'walk_in' => 0, 'checked_in_at' => $in ? date( 'Y-m-d H:i:s' ) : '', 'text_channel' => '',
    ), $extra ) );
}
function text( $event, $when, $channel = 'sms' ) {
    $GLOBALS['wpdb']->insert( 'wp_uc_text_messages', array(
        'event_id' => (int) $event, 'rsvp_id' => 0, 'phone' => '+14155550100', 'channel' => $channel, 'direction' => 'out', 'kind' => 'update',
        'body' => 'Hello', 'by_user' => 0, 'reply_to' => 0, 'twilio_sid' => '', 'alerted' => 0, 'created_at' => $when,
    ) );
}
function mail_row( $event, $when ) {
    $GLOBALS['wpdb']->insert( 'wp_uc_message_log', array( 'channel' => 'email', 'kind' => 'reminder', 'event_id' => (int) $event, 'sent_at' => $when ) );
}
function an( $uid, $in = array(), $today = '' ) {
    SFAF_Analytics::forget();
    return SFAF_Analytics::data( $uid, SFAF_Analytics::args( $in, $today ) );
}
function wide( $f = array() ) { return array_merge( array( 'range' => 'custom', 'from' => d( -30 ), 'to' => d( 30 ) ), $f ); }
function terms_of( $id, $tax, $ids ) { wp_set_object_terms( $id, $ids, $tax ); return $id; }
function col( $steps, $k ) { return array_map( function ( $s ) use ( $k ) { return $s['values'][ $k ]; }, $steps ); }

/* ======================================================================== I */
t( 'PLANT I.1: a list of ids, from the address or a form', array(
    SFAF_Analytics::id_list( '34,12' ), SFAF_Analytics::id_list( array( '34', '12', '12' ) ), SFAF_Analytics::id_list( ' 5 , 7,x,-3,0,2.5' ),
    SFAF_Analytics::id_list( '' ), SFAF_Analytics::id_list( null ), SFAF_Analytics::id_list( array( array( 9 ) ) ), SFAF_Analytics::id_list( 8 ),
), array( array( 12, 34 ), array( 12, 34 ), array( 5, 7 ), array(), array(), array(), array( 8 ) ) );
$a = SFAF_Analytics::args( array( 'organizer' => '3,1', 'series' => array( '9' ), 'category' => 'x', 'stat' => 'held' ), '2026-12-15' );
t( 'I: the address read', array( $a['organizer'], $a['series'], $a['category'], $a['stat'] ), array( array( 1, 3 ), array( 9 ), array(), 'held' ) );
t( 'PLANT I.2: a figure the trend does not have is Total attendance', array( SFAF_Analytics::args( array( 'stat' => 'nope' ), '2026-12-15' )['stat'], SFAF_Analytics::args( array(), '2026-12-15' )['stat'] ), array( 'attended', 'attended' ) );
t( 'PLANT I.3: and written back, with nothing for what is not chosen', array(
    SFAF_Analytics::query( $a ),
    SFAF_Analytics::query( $a, array( 'stat' => 'attended', 'series' => array(), 'list' => 'held' ) ),
), array(
    array( 'range' => 'this_fy', 'organizer' => '1,3', 'series' => '9', 'stat' => 'held' ),
    array( 'range' => 'this_fy', 'organizer' => '1,3', 'list' => 'held' ),
) );

/* ======================================================================== F */
mk_reset();
$admin = mk_user( 'admin@sfaf.org', 'Ada Admin', 'admin' );
$tm    = mk_user( 'tm@sfaf.org', 'Tam Lead', 'contributor' );
SFAF_Teams::save( '', 'Ops', array( $tm ), null, array( $tm ) );
$O1 = mk_term( 'uc_organizer', 'Prevention' );
$O2 = mk_term( 'uc_organizer', 'Housing' );
$O3 = mk_term( 'uc_organizer', 'Arts' );
$S1 = mk_term( 'uc_series', 'Coffee' );
$S2 = mk_term( 'uc_series', 'Studio' );
$S3 = mk_term( 'uc_series', 'Shelter' );
$C1 = mk_term( 'uc_event_category', 'Health' );
$C2 = mk_term( 'uc_event_category', 'Art' );
$E1 = terms_of( terms_of( terms_of( box( 'Prevention talk', d( -3 ), 5 ), 'uc_organizer', array( $O1 ) ), 'uc_series', array( $S1 ) ), 'uc_event_category', array( $C1 ) );
$E2 = terms_of( terms_of( box( 'Vivienda', d( -4 ), 7 ), 'uc_organizer', array( $O1, $O2 ) ), 'uc_series', array( $S1 ) );
$E3 = terms_of( terms_of( terms_of( box( 'Studio night', d( -5 ), 2 ), 'uc_organizer', array( $O3 ) ), 'uc_series', array( $S2 ) ), 'uc_event_category', array( $C2 ) );
$E4 = box( 'Nobody\'s', d( -6 ), 11 );
$E5 = terms_of( terms_of( box( 'Rooms', d( -7 ), 3 ), 'uc_organizer', array( $O2 ) ), 'uc_series', array( $S3 ) );
$held = function ( $f, $uid = null ) use ( $admin ) { return an( null === $uid ? $admin : $uid, wide( $f ) )['totals']['held']; };
t( 'PLANT F.1: any chosen organizer matches', array( $held( array() ), $held( array( 'organizer' => $O2 . ',' . $O3 ) ), $held( array( 'organizer' => array( $O1, $O3 ) ) ) ), array( 5, 3, 3 ) );
t( 'PLANT F.2: every kind chosen must match', array( $held( array( 'organizer' => $O1 . ',' . $O3, 'category' => $C2 ) ), $held( array( 'organizer' => $O3, 'series' => $S1 . ',' . $S2 ) ), $held( array( 'series' => $S1 . ',' . $S2, 'category' => $C1 . ',' . $C2 ) ) ), array( 1, 1, 2 ) );
$v = an( $admin, wide( array( 'organizer' => $O1 . ',' . $O2, 'category' => $C1 ) ) );
$chips = array();
foreach ( $v['filters'] as $c ) { $chips[] = array( $c['label'] . ': ' . $c['name'], $c['without'] ); }
t( 'PLANT F.3: a chip a choice, by name, each removing only itself', $chips, array(
    array( 'Organizer: Housing', array( 'range' => 'custom', 'from' => d( -30 ), 'to' => d( 30 ), 'organizer' => (string) $O1, 'category' => (string) $C1 ) ),
    array( 'Organizer: Prevention', array( 'range' => 'custom', 'from' => d( -30 ), 'to' => d( 30 ), 'organizer' => (string) $O2, 'category' => (string) $C1 ) ),
    array( 'Category: Health', array( 'range' => 'custom', 'from' => d( -30 ), 'to' => d( 30 ), 'organizer' => $O1 . ',' . $O2 ) ),
) );
$ser = function ( $f ) use ( $admin ) { $k = array_keys( an( $admin, wide( $f ) )['choices']['series'] ); sort( $k ); return $k; };
t( 'PLANT F.4: chosen organizers offer only their series', array( $ser( array() ), $ser( array( 'organizer' => $O3 ) ), $ser( array( 'organizer' => $O2 . ',' . $O3 ) ) ), array( array( $S1, $S2, $S3 ), array( $S2 ), array( $S1, $S2, $S3 ) ) );
$v = an( $admin, wide( array( 'organizer' => $O3, 'series' => $S1 . ',' . $S2 ) ) );
t( 'PLANT F.6: and a series outside them is dropped, chip and all', array( $v['args']['series'], array_column( $v['filters'], 'name' ), $v['totals']['held'] ), array( array( $S2 ), array( 'Arts', 'Studio' ), 1 ) );
SFAF_Teams::set_organizers( 'ops', array( $O1 ), array( $O1, $O2, $O3 ) );
$v = an( $tm, wide( array( 'organizer' => $O1 . ',' . $O3 ) ) );
t( 'PLANT F.5: a team member applies only their team\'s organizers', array( $v['scope']['how'], $v['args']['organizer'], array_keys( $v['choices']['organizer'] ), $v['totals']['held'] ), array( 'teams', array( $O1 ), array( $O1 ), 2 ) );

/* ======================================================================== G */
$v = an( $admin, wide( array( 'organizer' => $O1 . ',' . $O3 ) ) );
$g = $v['charts']['group']['bars'];
t( 'PLANT G.1: a row per chosen organizer, and no "No organizer"', array( array_column( $v['table']['rows'], 'name' ), array_column( $g, 'label' ) ), array( array( 'Prevention', 'Arts' ), array( 'Prevention', 'Arts' ) ) );
t( 'PLANT G.2: a bar narrows to its organizer alone', array_map( function ( $b ) { return $b['href']['organizer']; }, $g ), array( (string) $O1, (string) $O3 ) );
$v = an( $admin, wide( array( 'series' => $S1 . ',' . $S3 ) ) );
t( 'G: a row per chosen series, its bar narrowing to that series', array( $v['table']['kind'], array_column( $v['table']['rows'], 'name' ), array_map( function ( $b ) { return $b['href']['series']; }, $v['charts']['group']['bars'] ) ), array( 'series', array( 'Coffee', 'Shelter' ), array( (string) $S1, (string) $S3 ) ) );
t( 'G: with nothing chosen, "No organizer" too', in_array( 'No organizer', array_column( an( $admin, wide() )['table']['rows'], 'name' ), true ), true );

/* ======================================================================== W */
mk_reset();
$admin = mk_user( 'admin@sfaf.org', 'Ada Admin', 'admin' );
$T0 = '2026-12-17';
$W1 = box( 'August', '2026-08-10', 20 );
$W2 = box( 'November', '2026-11-02', 10 );
$W3 = box( 'First week', '2026-12-03', 5 );
$W4 = box( 'This week', '2026-12-16', 4 );
// The figures are asked about $T0, but whether an event was held is the real
// clock's question, so the one event not yet held is dated from today: it is
// in the future whatever day this runs (clock-shift-check). The rest are past.
$W5 = box( 'Ahead', d( 3 ), 30 );
$W6 = ev( 'By name', '2026-12-08', array( SFAF_Checkin::MODE_META => 'name' ) );
row( $W6, 'Ana', 'ana@example.org', true );
row( $W6, 'Ben', 'ben@example.org', false );
row( $W6, 'Cy', '', true, array( 'walk_in' => 1 ) );
update_option( SFAF_Email::LOG_SINCE, '2026-01-01' );
text( $W1, '2026-08-11 10:00:00' );
text( $W1, '2026-08-12 10:00:00', 'whatsapp' );
mail_row( $W3, '2026-12-02 10:00:00' );
mail_row( $W3, '2026-12-09 10:00:00' );
$v = an( $admin, array(), $T0 );
$w = $v['trend'];
t( 'PLANT W.1: This FY by month, July to this month', array( $w['unit'], array_column( $w['steps'], 'label' ), array_column( $w['steps'], 'from' ), array_column( $w['steps'], 'to' ) ), array( 'month',
    array_map( function ( $m ) { return sfaf_ap_date( '2026-' . $m . '-01', 'month' ); }, array( '07', '08', '09', '10', '11', '12' ) ),
    array( '2026-07-01', '2026-08-01', '2026-09-01', '2026-10-01', '2026-11-01', '2026-12-01' ),
    array( '2026-07-31', '2026-08-31', '2026-09-30', '2026-10-31', '2026-11-30', '2026-12-31' ),
) );
t( 'PLANT W.2: every figure on every step, only what was held', array( col( $w['steps'], 'attended' ), col( $w['steps'], 'held' ), col( $w['steps'], 'registered' ), col( $w['steps'], 'walkins' ), col( $w['steps'], 'unique' ), col( $w['steps'], 'rate' ), col( $w['steps'], 'messages' ) ), array(
    array( 0, 20, 0, 0, 10, 11 ), array( 0, 1, 0, 0, 1, 3 ), array( 0, 0, 0, 0, 0, 2 ), array( 0, 0, 0, 0, 0, 1 ), array( 0, 0, 0, 0, 0, 2 ), array( null, null, null, null, null, 50 ), array( 0, 2, 0, 0, 0, 2 ),
) );
t( 'W: the steps add up to the page', array( array_sum( col( $w['steps'], 'attended' ) ), array_sum( col( $w['steps'], 'held' ) ) ), array( $v['totals']['attended'], $v['totals']['held'] ) );
t( 'PLANT W.3: a step opens its own dates', array( $w['steps'][1]['href'], $w['steps'][1]['name'] ), array( array( 'range' => 'custom', 'from' => '2026-08-01', 'to' => '2026-08-31' ), sfaf_ap_date( '2026-08-01', 'month_year' ) ) );
$v = an( $admin, array( 'range' => 'this_month', 'organizer' => '', 'stat' => 'held' ), $T0 );
$w = $v['trend'];
t( 'PLANT W.4: This month by week, Monday to Sunday, from the 1st, up to today', array( $w['unit'], array_column( $w['steps'], 'from' ), array_column( $w['steps'], 'to' ), array_column( $w['steps'], 'label' ), col( $w['steps'], 'attended' ) ), array( 'week',
    array( '2026-12-01', '2026-12-07', '2026-12-14' ), array( '2026-12-06', '2026-12-13', '2026-12-20' ),
    array( sfaf_ap_date( '2026-12-01', 'short' ) . "\xE2\x80\x93" . '6', sfaf_ap_date( '2026-12-07', 'short' ) . "\xE2\x80\x93" . '13', sfaf_ap_date( '2026-12-14', 'short' ) . "\xE2\x80\x93" . '20' ),
    array( 5, 2, 4 ),
) );
t( 'W: a week\'s step keeps the figure chosen', array( $w['steps'][0]['href'], $v['args']['stat'] ), array( array( 'range' => 'custom', 'from' => '2026-12-01', 'to' => '2026-12-06', 'stat' => 'held' ), 'held' ) );
$w = an( $admin, array( 'range' => 'this_month' ), '2027-03-31' )['trend'];
t( 'PLANT W.5: a month that starts on a Monday, cut at its end', array( array_column( $w['steps'], 'from' ), array_column( $w['steps'], 'to' ) ), array(
    array( '2027-03-01', '2027-03-08', '2027-03-15', '2027-03-22', '2027-03-29' ), array( '2027-03-07', '2027-03-14', '2027-03-21', '2027-03-28', '2027-03-31' ),
) );
$w = an( $admin, array( 'range' => 'this_month' ), '2027-01-31' )['trend'];
t( 'W: a week across the month\'s start is cut there, and named across months only when it crosses one', array( array_column( $w['steps'], 'from' )[0], array_column( $w['steps'], 'to' )[0], count( $w['steps'] ) ), array( '2027-01-01', '2027-01-03', 5 ) );
$w = an( $admin, array( 'range' => 'custom', 'from' => '2020-01-01', 'to' => '2026-12-31' ), $T0 )['trend'];
t( 'PLANT W.6: a range of more than 36 months keeps the months with something in them', array_column( $w['steps'], 'from' ), array( '2026-08-01', '2026-11-01', '2026-12-01' ) );

/* ======================================================================== S */
$C = box( 'Called off', '2026-12-10', 0, array( '_uc_cancelled' => '1' ) );
$W7 = ev( 'By name again', '2026-12-09', array( SFAF_Checkin::MODE_META => 'name' ) );
row( $W7, 'Ana', 'ana@example.org', true );
$v = an( $admin, array(), $T0 );
$s = $v['splits'];
$parts = function ( $k ) use ( $s ) { return array_map( function ( $p ) { return $p['label'] . ' ' . $p['value']; }, $s[ $k ]['parts'] ); };
t( 'PLANT S.1: held and canceled', $parts( 'events' ), array( 'Held 6', 'Canceled 1' ) );
// Of the people who came to events checked in by name: Ana twice having registered, Cy walking in.
t( 'PLANT S.2: registered and walk-ins, of those who came to events checked in by name', array( $parts( 'came' ), $s['came']['note'] ), array( array( 'Registered 2', 'Walk-ins 1' ), 'People counted as a number are not in this split.' ) );
t( 'PLANT S.3: emails, texts and WhatsApp messages', $parts( 'messages' ), array( 'Emails 2', 'Texts 1', 'WhatsApp messages 1' ) );
t( 'PLANT S.4: unique people and return visits', array( $parts( 'returns' ), $s['returns']['note'] ), array( array( 'Unique people 2', 'Return visits 1' ), '1.5 visits a person, from attendance checked in by name.' ) );
t( 'S: the meters are the page\'s rate and share', array( $s['meters']['rate']['value'], $s['meters']['here']['value'], $s['meters']['rate']['tone'] ), array( $v['totals']['rate'], $v['totals']['here_pct'], 'action' ) );

/* ======================================================================== N */
$texts = function ( $v ) { $o = array(); foreach ( $v['tiles'] as $k => $tile ) { $o[ $k ] = $tile['delta']['text']; } return $o; };
$all = $texts( an( $admin, array(), $T0 ) );
t( 'PLANT N.1: last FY counted nothing: no figure, never a change', array( array_values( array_unique( array_diff_key( $all, array_flip( array( 'email', 'sms', 'whatsapp' ) ) ) ) ), count( preg_grep( '/on last FY to date|Same as last FY/', $all ) ) ), array( array( 'No figure for last FY' ), 0 ) );
$P1 = box( 'Last FY, a count', '2025-09-01', 12 );
$got = $texts( an( $admin, array(), $T0 ) );
t( 'PLANT N.2: a count last FY: a change for what a count gives, no figure for what it cannot', array( $got['held'], $got['attended'], $got['unique'], $got['walkins'], $got['rate'] ), array( '+5 on last FY to date', '+30 on last FY to date', 'No figure for last FY', 'No figure for last FY', 'No figure for last FY' ) );

/* ======================================================================== P */
$an = file_get_contents( $root . '/includes/class-sfaf-analytics.php' );
$pt = file_get_contents( $root . '/includes/class-sfaf-portal.php' );
preg_match( '/private function export_analytics\(\) \{(.*?)\n    \}\n/s', $pt, $ex );
t( 'PLANT P.1: no PDF built on the server: the export is a CSV whatever it is asked for', array( method_exists( 'SFAF_Analytics', 'pdf' ), isset( $ex[1] ) && false === strpos( $ex[1], 'pdf' ) && false !== strpos( $ex[1], "SFAF_Analytics::csv( \$d )" ), false !== strpos( $an, 'SFAF_PDF' ) ), array( false, true, false ) );
$csv = SFAF_Analytics::csv( an( $admin, array(), $T0 ) );
t( 'PLANT P.2: the CSV carries the trend, a row a step', array( false !== strpos( $csv, "Month,\"Total attendance\",\"Events held\",\"Unique people\",Registrations,Walk-ins,\"Attendance rate\",\"Messages sent\"\n" ), false !== strpos( $csv, '"' . sfaf_ap_date( '2026-12-01', 'month_year' ) . '",12,4,2,3,1,67%,2' ) ), array( true, true ) );
t( 'P: the event report keeps its own PDF', file_exists( $root . '/includes/class-sfaf-pdf.php' ) && false !== strpos( file_get_contents( $root . '/includes/class-sfaf-event-report.php' ), 'SFAF_PDF' ), true );

/* ======================================================================== */
if ( $fails ) {
    echo 'FAIL: ' . count( $fails ) . " of $count\n  " . implode( "\n  ", $fails ) . "\n";
    exit( 1 );
}
echo "OK: $count checks (Analytics' address, several filters, the trend, the splits, last FY's wording, the CSV)\n";
