<?php
/**
 * 3.154.0 IN CALADMIN'S OWN MARKUP, AND THE REPORT STYLE'S FILES.
 *
 *     php .claude/release-31540-editor-test.php
 *
 * The real render_analytics() and head() on wp-kit.php, and the files
 * admin/css/analytics-report.css, admin/js/analytics-report.js and
 * admin/fonts/ read as text. What Chrome measures is release-31540-live.php.
 *
 *   K  the page: the masthead (kicker, title, range, the filters); the lead
 *      number and three beside it; the sections in the agreed order; "Show
 *      as table" with every chart; every number's final value in the markup;
 *      a trend chart per figure, the chosen one shown, its picker; a figure
 *      on every bar and column; What to include, everything ticked but the
 *      event list, the figure shown ticked; the event list with no names;
 *      Save view as PDF left for the script to show; inside the report every
 *      class sfaf-cal-, and no em dash anywhere on the page
 *   C  the stylesheet: the guide's CSS as the guide gives it; square corners
 *      and flat color; motion only without reduced motion, keyed on uc-anim,
 *      none of it a second or longer; printed, caladmin's chrome, the
 *      controls, the panel, the tips and "Show as table" gone and nothing
 *      moving; counts written upward on a narrow screen only, never on paper
 *   L  loaded on Analytics alone: the stylesheet and the script, and the
 *      font, Montserrat under the OFL, from the plugin's own folder
 *   J  the script: nothing moves unless the head said motion is on; the
 *      numbers final before printing; printing puts the page back after
 *
 * PLANT K, C, L and J in plant-31540.php.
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
function q( $a ) {
    $status = isset( $a['post_status'] ) ? (array) $a['post_status'] : array( 'publish' );
    $type   = isset( $a['post_type'] ) ? (array) $a['post_type'] : array( 'uc_event' );
    $out    = array();
    foreach ( $GLOBALS['kit_posts'] as $id => $p ) {
        if ( in_array( $p->post_type, $type, true ) && ( in_array( 'any', $status, true ) || in_array( $p->post_status, $status, true ) ) ) {
            $out[] = ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? (int) $id : $p;
        }
    }
    return $out;
}
$portal = ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor();
$root   = dirname( __DIR__ );

kit_reset();
$GLOBALS['kit_query'] = 'q';
$GLOBALS['kit_get_posts'] = 'q';
$GLOBALS['kit_redirect_throws'] = true;
$GLOBALS['kit_users'] = array(); $GLOBALS['kit_umeta'] = array();
$admin = new WP_User(); $admin->ID = 1; $admin->display_name = 'Admin';
$GLOBALS['kit_users'][] = $admin;
foreach ( array( 11 => 'Ana', 12 => 'Ben' ) as $uid => $n ) {
    $u = new WP_User(); $u->ID = $uid; $u->display_name = $n; $u->user_email = strtolower( $n ) . '@sfaf.org'; $u->roles = array( 'subscriber' );
    $GLOBALS['kit_users'][] = $u;
    $GLOBALS['kit_umeta'][ $uid ]['_uc_calendar_role'] = 'contributor';
}
$GLOBALS['kit_refused'] = array( 11, 12 );
function ev( $title, $days, $org ) {
    $id = kit_write_post( array( 'post_type' => 'uc_event', 'post_status' => 'publish', 'post_title' => $title, 'post_author' => 1 ) );
    foreach ( array( '_uc_event_date' => date( 'Y-m-d', strtotime( $days . ' days' ) ), '_uc_start_time' => '10:00', '_uc_end_time' => '11:00', '_uc_rsvp_enabled' => '0', SFAF_Attendance::BOX_META => 6 ) as $k => $v ) {
        update_post_meta( $id, $k, $v );
    }
    wp_set_object_terms( $id, array( $org ), 'uc_organizer' );
    return $id;
}
SFAF_Teams::save( '', 'Ops', array( 11, 12 ), null, array( 11 ) );
$e1 = ev( 'Coffee social', -3, 11 );
SFAF_Access::set( $e1, array( 'ops' ), array() );
$e2 = ev( 'Studio night', -4, 12 );

function page( $get ) {
    global $portal;
    $_GET = $get;
    $GLOBALS['kit_user_id'] = 1;
    SFAF_Analytics::forget();
    return cap( function () use ( $portal ) { kit_call( 'SFAF_Portal', 'render_analytics', $portal, array( get_userdata( 1 ) ) ); } );
}

$route = new ReflectionProperty( 'SFAF_Portal', 'route' );
$route->setAccessible( true );
$route->setValue( $portal, 'analytics' );
$e3 = ev( 'Book club', -5, 11 );
wp_set_object_terms( $e3, array( 11 ), 'uc_series' );

/* ======================================================================== K */
$html = page( array( 'organizer' => '11,12' ) );
$x    = dom( $html );
t( 'K: the page renders', 0 === strpos( $html, 'THREW' ) ? $html : 'ok', 'ok' );
$head = $x->query( '//article[@data-sfaf-cal-report]/header[@class="sfaf-cal-report-head"]/*' );
$order = array();
foreach ( $head as $el ) { $order[] = $el->nodeName . '.' . $el->getAttribute( 'class' ) . ' ' . trim( preg_replace( '/\s+/', ' ', $el->textContent ) ); }
t( 'PLANT K.1: the masthead: kicker, title, range, then the filters', array( count( $order ), substr( $order[0], 0, 50 ), $order[1], 0 === strpos( $order[2], 'p.sfaf-cal-report-range This FY: ' ), 0 === strpos( $order[3], 'ul.sfaf-cal-filters Organizer: Alpha' ) ),
    array( 4, 'p.sfaf-cal-report-kicker SFAF events calendar', 'h2. Calendar analytics', true, true ) );
$lead = $x->query( '//div[@class="sfaf-cal-r-primary"]/span[contains(@class,"sfaf-cal-r-primary-n")]/span[@data-count]' );
$kpis = array();
foreach ( $x->query( '//ul[@class="sfaf-cal-r-kpis"]/li' ) as $li ) { $kpis[] = $li->getAttribute( 'data-uc-an-tile' ); }
t( 'PLANT K.2: total attendance the lead, across its events; events held, unique people and attendance rate beside it', array( $lead->length ? $lead->item( 0 )->getAttribute( 'data-count' ) : '', trim( $x->query( '//span[@class="sfaf-cal-r-primary-sub"]' )->item( 0 )->textContent ), $kpis ),
    array( (string) SFAF_Analytics::data( 1, SFAF_Analytics::args( array( 'organizer' => '11,12' ) ) )['totals']['attended'], 'Across 3 events · No figure for last FY', array( 'held', 'unique', 'rate' ) ) );
$parts = array();
foreach ( $x->query( '//article[@data-sfaf-cal-report]//*[@data-sfaf-cal-part]' ) as $p ) { $parts[] = $p->getAttribute( 'data-sfaf-cal-part' ); }
t( 'PLANT K.3: the sections in the agreed order', $parts, array( 'headline', 'trend', 'group', 'lang', 'came', 'table', 'gaps', 'events' ) );
$charts = $x->query( '//article[@data-sfaf-cal-report]//*[self::ol[contains(@class,"sfaf-cal-bars")] or contains(concat(" ",@class," ")," sfaf-cal-split ") or contains(concat(" ",@class," ")," sfaf-cal-meter ") or @data-sfaf-cal-trend]' );
$bare = array();
foreach ( $charts as $c ) {
    $host = 'ol' === $c->nodeName ? $c->parentNode : $c;
    if ( 1 !== $x->query( './details[@class="sfaf-cal-hours-table"]/summary[.="Show as table"]', $host )->length ) { $bare[] = $c->getAttribute( 'class' ) . $c->getAttribute( 'data-sfaf-cal-trend' ); }
}
t( 'PLANT K.4: "Show as table" with every chart', array( $charts->length > 15, $bare ), array( true, array() ) );
$wrong = array();
foreach ( $x->query( '//span[@class="sfaf-cal-count"]' ) as $c ) {
    $want = number_format( (float) $c->getAttribute( 'data-count' ), (int) $c->getAttribute( 'data-dec' ) ) . $c->getAttribute( 'data-suffix' );
    if ( $want !== $c->textContent ) { $wrong[] = $c->textContent . ' for ' . $want; }
}
t( 'PLANT K.5: every number counts to the value already in the markup', array( $x->query( '//span[@class="sfaf-cal-count"]' )->length > 40, $wrong ), array( true, array() ) );

$x = dom( page( array( 'stat' => 'held' ) ) );
$blocks = $shown = array();
foreach ( $x->query( '//div[@data-sfaf-cal-trend]' ) as $b ) { $blocks[] = $b->getAttribute( 'data-sfaf-cal-trend' ); if ( ! $b->hasAttribute( 'hidden' ) ) { $shown[] = $b->getAttribute( 'data-sfaf-cal-trend' ); } }
$pick = array();
foreach ( $x->query( '//nav[contains(@class,"sfaf-cal-stat-picker")]/a' ) as $a ) { $pick[] = $a->getAttribute( 'data-sfaf-cal-stat' ) . ( $a->hasAttribute( 'aria-current' ) ? '*' : '' ) . ( false !== strpos( $a->getAttribute( 'href' ), 'stat=' ) ? '' : '-' ); }
t( 'PLANT K.6: a trend chart for every figure, the chosen one shown, its picker', array( $blocks, $shown, $pick ), array(
    array( 'attended', 'held', 'unique', 'registered', 'walkins', 'rate', 'messages' ), array( 'held' ),
    array( 'attended-', 'held*', 'unique', 'registered', 'walkins', 'rate', 'messages' ),
) );
$cols = $x->query( '//div[@data-sfaf-cal-trend="held"]//a[@class="sfaf-cal-hour"]' );
$ok = $cols->length > 1;
foreach ( $cols as $c ) {
    $n   = $x->query( './span[@class="sfaf-cal-hour-n"]', $c );
    $tip = $x->query( './span[@class="sfaf-cal-tip"]', $c );
    $ok  = $ok && 1 === $n->length && 'sfaf-cal-hour-n' === $c->firstChild->nextSibling->getAttribute( 'class' ) && 1 === $tip->length
        && false !== strpos( $c->getAttribute( 'href' ), 'range=custom' ) && false !== strpos( $c->getAttribute( 'href' ), 'stat=held' )
        && trim( $tip->item( 0 )->textContent ) === $c->getAttribute( 'aria-label' ) && preg_match( '/: ' . preg_quote( trim( $n->item( 0 )->textContent ), '/' ) . '$/', $c->getAttribute( 'aria-label' ) );
}
t( 'PLANT K.7: every column its count above it, its exact figure on hover, a link to its month with the figure kept', $ok, true );
$tips = 0; $rows = $x->query( '//ol[contains(@class,"sfaf-cal-bars")]/li' );
foreach ( $rows as $li ) { $n = trim( $x->query( './span[@class="sfaf-cal-bar-n"]', $li )->item( 0 )->textContent ); if ( preg_match( '/: ' . preg_quote( $n, '/' ) . '$/', trim( $x->query( './span[@class="sfaf-cal-tip"]', $li )->item( 0 )->textContent ) ) ) { $tips++; } }
t( 'K: every bar its figure, and the same figure on hover', array( $rows->length > 10, $tips === $rows->length ), array( true, true ) );
$inc = $stat = array();
foreach ( $x->query( '//*[@data-sfaf-cal-panel]//input[@data-sfaf-cal-include]' ) as $c ) { $inc[ $c->getAttribute( 'value' ) ] = $c->hasAttribute( 'checked' ); }
foreach ( $x->query( '//*[@data-sfaf-cal-panel]//input[@data-sfaf-cal-stat-include][@checked]' ) as $c ) { $stat[] = $c->getAttribute( 'value' ); }
t( 'PLANT K.8: What to include: everything but the event list, and the figure shown', array( $inc, $stat, $x->query( '//*[@data-sfaf-cal-panel][@hidden]' )->length ), array(
    array( 'headline' => true, 'trend' => true, 'group' => true, 'lang' => true, 'came' => true, 'table' => true, 'gaps' => true, 'events' => false ), array( 'held' ), 1 ) );
$cols = array();
foreach ( $x->query( '//*[@data-sfaf-cal-part="events"]//thead/tr/th' ) as $th ) { $cols[] = trim( $th->textContent ); }
t( 'PLANT K.9: the event list: date, event, registered, attended, walk-ins, and no more', $cols, array( 'Date', 'Event', 'Registered', 'Attended', 'Walk-ins' ) );
t( 'K: Save view as PDF waits for the script; Download CSV does not', array( $x->query( '//button[@data-sfaf-cal-print][@hidden]' )->length, $x->query( '//form[@data-uc-an-save]/button[@value="csv"][@hidden]' )->length ), array( 1, 0 ) );
$foreign = array();
foreach ( $x->query( '//article[@data-sfaf-cal-report]//*[@class]' ) as $el ) {
    foreach ( preg_split( '/\s+/', trim( $el->getAttribute( 'class' ) ) ) as $c ) { if ( '' !== $c && 0 !== strpos( $c, 'sfaf-cal-' ) ) { $foreign[] = $c; } }
}
t( 'PLANT K.10: inside the report, every class is sfaf-cal-', array_values( array_unique( $foreign ) ), array() );
t( 'K: no em dash anywhere on the page', substr_count( page( array( 'organizer' => '11' ) ), "\xE2\x80\x94" ), 0 );

/* ======================================================================== C */
$css   = file_get_contents( $root . '/admin/css/analytics-report.css' );
$guide = file_get_contents( $root . '/SFAF-Report-Style-Guide.md' );
preg_match( '/```css\n(.*?)\n```/s', $guide, $g );
t( 'PLANT C.1: the guide\'s CSS, as the guide gives it', isset( $g[1] ) && strlen( $g[1] ) > 5000 && false !== strpos( $css, $g[1] ), true );
$bare = preg_replace( '#/\*.*?\*/#s', '', $css );
preg_match_all( '/border-radius:\s*([^;}]+)/', $bare, $r );
preg_match_all( '/(linear-gradient|radial-gradient|box-shadow:\s*(?!none)[^;}]+|text-shadow:\s*(?!none)[^;}]+)/', $bare, $flat );
t( 'PLANT C.2: square corners and flat color', array( array_values( array_unique( array_map( 'trim', $r[1] ) ) ), $flat[0] ), array( array( '0' ), array() ) );
// Every animation and transition, and where it sits.
$at = strpos( $bare, '@media screen and (prefers-reduced-motion: no-preference) {' );
$motion = false === $at ? '' : substr( $bare, $at, strpos( $bare, "\n}\n", $at ) - $at );
$outside = preg_replace( '/@media screen and \(prefers-reduced-motion: no-preference\) \{.*?\n\}\n/s', '', $bare );
$outside = preg_replace( '/@media print \{.*?\n\}\n/s', '', $outside );
preg_match_all( '/\banimation(?:-name)?:\s*(?!none)[^;}]+/', $outside, $loose );
preg_match_all( '/([^{}]+)\{[^}]*\banimation:/', substr( $motion, strpos( $motion, '{' ) + 1 ), $sel );
$unkeyed = array_filter( $sel[1], function ( $s ) { foreach ( explode( ',', $s ) as $one ) { if ( false === strpos( $one, 'html.uc-anim' ) ) { return true; } } return false; } );
t( 'PLANT C.3: motion only without reduced motion, on screen, keyed on uc-anim', array( '' !== $motion, $loose[0], array_values( $unkeyed ) ), array( true, array(), array() ) );
$long = array();
preg_match_all( '/(animation|transition):([^;}]+)/', $bare, $all, PREG_SET_ORDER );
foreach ( $all as $m ) {
    if ( preg_match( '/^\s*none/', $m[2] ) ) { continue; }
    $secs = 0;
    if ( preg_match_all( '/(\d*\.?\d+)(m?s)\b/', $m[2], $t ) ) { foreach ( $t[1] as $i => $v ) { $secs = max( $secs, 'ms' === $t[2][ $i ] ? $v / 1000 : (float) $v ); } }
    $long[] = $secs;
}
preg_match_all( '/animation-delay:\s*calc\(min\(var\(--i, 0\), (\d+)\) \* (\d+)ms\)/', $bare, $dl );
$worst = 0;
foreach ( $dl[1] as $i => $cap ) { $worst = max( $worst, $cap * $dl[2][ $i ] / 1000 ); }
t( 'PLANT C.4: no motion a second or longer, its longest delay counted', array( count( $long ) >= 4, max( $long ) + $worst < 1.0, count( $dl[1] ) ), array( true, true, 2 ) );
$p = strpos( $bare, "@media print {\n  .uc-portal-sidebar" );
$print = false === $p ? '' : substr( $bare, $p, strpos( $bare, "\n}\n", $p ) - $p );
$gone = array();
foreach ( array( '.uc-portal-sidebar', '.uc-portal-topbar', '.sfaf-cal-print-panel', '.sfaf-cal-tip', '.sfaf-cal-chip-x', '.sfaf-cal-filters-clear', '.sfaf-cal-stat-picker', '.sfaf-cal-noprint' ) as $s ) { if ( false === strpos( $print, $s ) ) { $gone[] = $s; } }
preg_match( '/@media print \{\n  @page.*?\n\}\n/s', $bare, $gp );
foreach ( array( '.sfaf-cal-report-controls', '.sfaf-cal-hours-table' ) as $s ) { if ( ! isset( $gp[0] ) || false === strpos( $gp[0], $s ) ) { $gone[] = $s; } }
t( 'PLANT C.5: printed, caladmin\'s chrome, the controls, the panel, the tips and Show as table gone, nothing moving', array( $gone, false !== strpos( $print, 'animation: none !important; transition: none !important;' ), false !== strpos( $print, '.uc-portal-content > *' ) ), array( array(), true, true ) );
preg_match_all( '/(@media[^{]*)\{(?:[^{}]*\{[^}]*\})*?[^{}]*\.sfaf-cal-hour-n \{[^}]*writing-mode: vertical-rl/', $bare, $up );
$queries = array_map( 'trim', $up[1] );
t( 'PLANT C.6: counts written upward on a narrow screen, never on paper', $queries, array( '@media screen and (max-width: 782px)' ) );

/* ======================================================================== L */
$an = page( array() );
$route->setValue( $portal, 'dashboard' );
$GLOBALS['kit_user_id'] = 1;
$dash = cap( function () use ( $portal ) { kit_call( 'SFAF_Portal', 'render_dashboard', $portal, array( get_userdata( 1 ) ) ); } );
$route->setValue( $portal, 'analytics' );
t( 'PLANT L.1: the report\'s stylesheet and script on Analytics, after caladmin\'s own, and nowhere else', array(
    preg_match( '#portal\.css[^>]*>\s*(?:<!--[^>]*-->\s*)?<link rel="stylesheet" href="[^"]*admin/css/analytics-report\.css#', $an ),
    strpos( $an, 'admin/js/analytics-report.js' ) > strpos( $an, 'public/js/portal.js' ),
    substr_count( $dash, 'analytics-report' ), 0 === strpos( $dash, 'THREW' ),
), array( 1, true, 0, false ) );
$font = file_get_contents( $root . '/admin/fonts/montserrat-latin.woff2' );
$ofl  = (string) @file_get_contents( $root . '/admin/fonts/OFL.txt' );
t( 'PLANT L.2: the font, from the plugin\'s own folder, with its licence', array( 'wOF2' === substr( (string) $font, 0, 4 ), strlen( (string) $font ) > 20000, false !== strpos( $ofl, 'SIL OPEN FONT LICENSE' ), false !== strpos( $css, 'src: url("../fonts/montserrat-latin.woff2") format("woff2");' ) ), array( true, true, true, true ) );

/* ======================================================================== J */
$js = file_get_contents( $root . '/admin/js/analytics-report.js' );
t( 'PLANT J.1: nothing moves unless the head said motion is on', array( (bool) preg_match( "/var moving = html\.getAttribute\('data-uc-motion'\) === 'on'/", $js ), (bool) preg_match( '/function countUp\(els\) \{\s*if \(!moving\) \{ return; \}/', $js ), (bool) preg_match( '/if \(moving\) \{\s*var parts/', $js ) ), array( true, true, true ) );
t( 'PLANT J.2: every number final before printing, however printing starts', (bool) preg_match( "/window\.addEventListener\('beforeprint', settle\);/", $js ), true );
t( 'PLANT J.3: printing puts the page back after', array( (bool) preg_match( "/window\.addEventListener\('afterprint', restore\);/", $js ), substr_count( $js, 'undo.push(' ) ), array( true, 2 ) );
t( 'J: no em dash in the files', array( substr_count( $js, "\xE2\x80\x94" ), substr_count( $css, "\xE2\x80\x94" ) ), array( 0, 0 ) );

/* ======================================================================== */
if ( $fails ) {
    echo 'FAIL: ' . count( $fails ) . " of $count\n  " . implode( "\n  ", $fails ) . "\n";
    exit( 1 );
}
echo "OK: $count checks (the report's markup, its stylesheet, script and font)\n";
