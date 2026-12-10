<?php
/**
 * 3.150.0: SEVERAL CATEGORIES, AND SERIES WITH CATEGORIES.
 *
 *     php .claude/release-31500-test.php
 *
 * REAL: SFAF_Shortcodes' query builders, render_calendar_block(),
 * render_upcoming() and see_all_url(), SFAF_Embed::handle_request(),
 * SFAF_Series, and SFAF_Admin::render_embed_page(), through wp-kit.php, the
 * queries answered by series-filter-kit.php: World AIDS Day (14), Cycle to
 * Zero (13), Alpha (11), and two categories, Support Groups (21) and
 * Testing (22).
 *
 *   O  series="14" with category="support-groups" lists World AIDS Day's
 *      vigil, the ride also shown in it, and the support group: the vigil,
 *      in both, once; not the testing clinic, Cycle to Zero's own social,
 *      Alpha's, nor the private, draft, hidden cancelled or past ones of
 *      either kind. Several of each are one OR.
 *   V  the visitor's category narrows that whole set: Testing shows the ride,
 *      never the clinic, which is in no series or category the block names.
 *   E  the embed route answers the same for the list, the calendar, a month
 *      and the sidebar, and narrows by active_category the same way.
 *   U  [sfaf_upcoming] names both the same way.
 *   1  ONE KIND ALONE IS UNCHANGED: a category alone is the clause it always
 *      was, clamping the visitor inside it; a series alone is 3.147.0's.
 *   A  See all events for a block naming both is not narrowed to the series.
 *   J  calendar.js sends no category for a block naming both until the
 *      visitor picks one.
 *   B  the builder: Series and categories, a tick per category beside the
 *      series ticks, no One category, no category select; admin.js writes
 *      the ticked slugs as data-category.
 *
 * Browser: release-31500-live.php. PLANT in plant-31500.php.
 */

require __DIR__ . '/wp-kit.php';
require __DIR__ . '/series-query-kit.php';
require __DIR__ . '/series-filter-kit.php';
if ( ! function_exists( 'wpautop' ) ) { function wpautop( $s ) { return $s; } }
if ( ! function_exists( 'get_post_stati' ) ) { function get_post_stati( $a = array() ) { return array( 'publish' => 1, 'pending' => 1, 'draft' => 1, 'future' => 1, 'private' => 1, 'trash' => 1 ); } }
if ( ! function_exists( 'wp_trim_words' ) ) { function wp_trim_words( $t, $n = 55, $more = '' ) { return implode( ' ', array_slice( preg_split( '/\s+/', trim( (string) $t ) ), 0, $n ) ); } }
if ( ! function_exists( 'force_balance_tags' ) ) { function force_balance_tags( $t ) { return $t; } }
if ( ! function_exists( 'get_http_origin' ) ) { function get_http_origin() { return ''; } }
if ( ! function_exists( 'shortcode_atts' ) ) { function shortcode_atts( $d, $a ) { $a = (array) $a; $o = array(); foreach ( $d as $k => $v ) { $o[ $k ] = array_key_exists( $k, $a ) ? $a[ $k ] : $v; } return $o; } }

if ( ! class_exists( 'WP_REST_Request' ) ) {
    class WP_REST_Request { private $p; function __construct( $p ) { $this->p = $p; } function get_param( $k ) { return isset( $this->p[ $k ] ) ? $this->p[ $k ] : null; } function get_route() { return '/sfaf-calendar/v1/embed'; } function get_method() { return 'GET'; } function get_header( $k ) { return null; } }
}
if ( ! class_exists( 'WP_REST_Response' ) ) {
    class WP_REST_Response { private $d; private $h = array(); function __construct( $d = null, $s = 200 ) { $this->d = $d; } function header( $k, $v ) { $this->h[ $k ] = $v; } function get_headers() { return $this->h; } function set_headers( $h ) { $this->h = $h; } function get_data() { return $this->d; } }
}

$fails = array();
$n     = 0;
function rt( $why, $ok ) { global $fails, $n; $n++; if ( ! $ok ) { $fails[] = $why; } }

$SHY = "\xC2\xAD";
$e   = sf_world();
$GLOBALS['kit_more_terms'] += array( 21 => 'Support Groups', 22 => 'Testing' );
$GLOBALS['kit_term_slugs'] += array( 21 => 'support-groups', 22 => 'testing' );

$today = current_time( 'Y-m-d' );
$yday  = date( 'Y-m-d', strtotime( $today . ' -1 day' ) );
$e['group']     = at_event( 'Support group circle', $today, 0 );
$e['clinic']    = at_event( 'Testing clinic', $today, 0 );
$e['grouppriv'] = at_event( 'Support group private', $today, 0, 'publish', array( SFAF_Privacy::META => '1' ) );
$e['groupdraf'] = at_event( 'Support group draft', $today, 0, 'draft' );
$e['grouphide'] = at_event( 'Support group hidden', $today, 0, 'publish', array( SFAF_Cancellation::META => '1', SFAF_Cancellation::VISIBILITY_META => 'hide' ) );
$e['grouppast'] = at_event( 'Support group past', $yday, 0 );
foreach ( array( 'group', 'grouppriv', 'groupdraf', 'grouphide', 'grouppast', 'vigil' ) as $k ) {
    wp_set_object_terms( $e[ $k ], array( 21 ), 'uc_event_category' );
}
foreach ( array( 'clinic', 'ride' ) as $k ) {
    wp_set_object_terms( $e[ $k ], array( 22 ), 'uc_event_category' );
}
foreach ( array( 'group', 'clinic', 'grouppriv', 'groupdraf', 'grouphide', 'grouppast' ) as $k ) {
    update_post_meta( $e[ $k ], '_uc_end_time', '19:30' );
    update_post_meta( $e[ $k ], '_uc_location', '1035 Market St' );
}

$sc    = new SFAF_Shortcodes();
$names = array_flip( $e );
$who   = function ( $ids ) use ( $names ) { return array_map( function ( $id ) use ( $names ) { return isset( $names[ $id ] ) ? $names[ $id ] : (string) $id; }, array_values( $ids ) ); };
$same  = function ( $a, $b ) { sort( $a ); sort( $b ); return $a === $b; };
$ids   = function ( $keys ) use ( $e ) { return array_map( function ( $k ) use ( $e ) { return $e[ $k ]; }, $keys ); };
$list  = function ( $extra ) use ( $sc ) {
    $args = kit_call( 'SFAF_Shortcodes', 'build_query_args', $sc, array( 0, 1, $extra ) );
    $args['fields'] = 'ids';
    return array( sf_query( $args ), $args );
};
/* Card titles in a rendered block, soft hyphens out. */
$titles = function ( $html ) use ( $SHY ) {
    $html = str_replace( $SHY, '', (string) $html );
    preg_match_all( '#class="uc-card-title[^"]*">(.*?)</h3>#s', $html, $m );
    return array_map( function ( $t ) { return trim( str_replace( '(opens in a new tab)', '', wp_strip_all_tags( $t ) ) ); }, $m[1] );
};
$block = function ( $args ) use ( $sc ) {
    $GLOBALS['kit_trans'] = array();
    $b = $sc->render_calendar_block( array_merge( array( 'view' => 'list', 'show_filters' => 'yes' ), $args ) );
    return is_array( $b ) ? (string) $b['html'] : (string) $b;
};
$out = array( 'Testing clinic', 'Cycle to Zero social', 'Alpha meetup', 'Transformaciones', 'Cycle to Zero private', 'Cycle to Zero draft', 'Cycle to Zero hidden',
              'Support group private', 'Support group draft', 'Support group hidden' );
$in  = array( 'World AIDS Day vigil', 'Cycle to Zero ride', 'Support group circle' );

/* ---- O: series and categories are one OR ---- */
$t = $titles( $block( array( 'series' => '14', 'category' => 'support-groups' ) ) );
foreach ( $in as $x ) { rt( "O: series=14 with support-groups does not list \"$x\": " . json_encode( $t ), in_array( $x, $t, true ) ); }
foreach ( array_merge( $out, array( 'Support group past', 'Cycle to Zero past', 'World AIDS Day past' ) ) as $x ) { rt( "O: series=14 with support-groups lists \"$x\"", ! in_array( $x, $t, true ) ); }
rt( 'O: the vigil, in the series and the category, is not listed once: ' . json_encode( $t ), 1 === count( array_keys( $t, 'World AIDS Day vigil', true ) ) );

$t = $titles( $block( array( 'series' => '14,11', 'category' => 'support-groups,testing' ) ) );
foreach ( array( 'World AIDS Day vigil', 'Cycle to Zero ride', 'Support group circle', 'Testing clinic', 'Alpha meetup', 'Transformaciones' ) as $x ) {
    rt( "O: series=14,11 with support-groups,testing does not list \"$x\": " . json_encode( $t ), in_array( $x, $t, true ) );
}
foreach ( array( 'Cycle to Zero social', 'Support group private', 'Support group draft', 'Support group hidden', 'Cycle to Zero private' ) as $x ) {
    rt( "O: series=14,11 with support-groups,testing lists \"$x\"", ! in_array( $x, $t, true ) );
}
rt( 'O: an event in several of them is listed more than once: ' . json_encode( $t ), count( $t ) === count( array_unique( $t ) ) );

/* A series that is gone leaves the categories, never everything. */
$t = $titles( $block( array( 'series' => '999', 'category' => 'support-groups' ) ) );
rt( 'O: a gone series with support-groups lists ' . json_encode( $t ), $same( $t, array( 'World AIDS Day vigil', 'Support group circle' ) ) );

/* The query itself, for the month grid's builder too. */
list( $l, ) = $list( array( 'series' => '14', 'or_category' => 'support-groups' ) );
rt( 'O: the list query for 14 or support-groups is ' . json_encode( $who( $l ) ), $same( $l, $ids( array( 'vigil', 'ride', 'group' ) ) ) );
$d = $sc->month_grid_data( current_time( 'Y-m' ), array( 'series' => '14', 'or_category' => 'support-groups' ) );
$m = array();
foreach ( $d['events'] as $day_ids ) { foreach ( $day_ids as $id ) { $m[] = (int) $id; } }
foreach ( array( 'vigil', 'ride', 'group' ) as $k ) { rt( "O: the month grid for 14 or support-groups does not show the $k", in_array( $e[ $k ], $m, true ) ); }
foreach ( array( 'clinic', 'social', 'grouppriv', 'groupdraf', 'grouphide' ) as $k ) { rt( "O: the month grid for 14 or support-groups shows the $k", ! in_array( $e[ $k ], $m, true ) ); }

/* ---- V: the visitor's category narrows, never widens ---- */
$html = $block( array( 'series' => '14', 'category' => 'support-groups', 'active_category' => 'testing' ) );
$t    = $titles( $html );
rt( 'V: choosing Testing does not narrow to the ride: ' . json_encode( $t ), array( 'Cycle to Zero ride' ) === $t );
preg_match( '#data-scope-category="([^"]*)"#', $html, $sm );
rt( 'V: the block does not keep its categories as its scope: ' . json_encode( isset( $sm[1] ) ? $sm[1] : null ), isset( $sm[1] ) && 'support-groups' === $sm[1] );
preg_match( '#data-active-category="([^"]*)"#', $html, $am );
rt( 'V: Testing is not marked chosen: ' . json_encode( isset( $am[1] ) ? $am[1] : null ), isset( $am[1] ) && 'testing' === $am[1] );

/* ---- E: the embed route ---- */
$embed = new SFAF_Embed( new SFAF_Shortcodes() );
$base  = array( 'series' => '14', 'category' => 'support-groups', 'page' => 1, 'mode' => 'block', 'source_links' => 'no' );
$views = array(
    'list'     => array( 'view' => 'list' ),
    'calendar' => array( 'view' => 'calendar' ),
    'month'    => array( 'view' => 'calendar', 'mode' => 'month', 'month' => current_time( 'Y-m' ) ),
    'sidebar'  => array( 'view' => 'sidebar', 'count' => 10 ),
    'items'    => array( 'view' => 'list', 'mode' => 'items', 'page' => 1 ),
);
foreach ( $views as $name => $p ) {
    $GLOBALS['kit_trans'] = array();
    $r    = $embed->handle_request( new WP_REST_Request( array_merge( $base, $p ) ) );
    $d    = $r->get_data();
    $html = is_array( $d ) && isset( $d['html'] ) ? str_replace( $SHY, '', (string) $d['html'] ) : '';
    foreach ( $in as $x ) { rt( "E: the embed's $name, 14 or support-groups, does not show \"$x\"", false !== strpos( $html, $x ) ); }
    foreach ( $out as $x ) { rt( "E: the embed's $name, 14 or support-groups, shows \"$x\"", false === strpos( $html, $x ) ); }
}
$GLOBALS['kit_trans'] = array();
$r    = $embed->handle_request( new WP_REST_Request( array_merge( $base, array( 'view' => 'list', 'mode' => 'items', 'active_category' => 'testing' ) ) ) );
$d    = $r->get_data();
$html = is_array( $d ) && isset( $d['html'] ) ? str_replace( $SHY, '', (string) $d['html'] ) : '';
rt( 'E: the embed narrowed to Testing does not show the ride', false !== strpos( $html, 'Cycle to Zero ride' ) );
foreach ( array( 'Testing clinic', 'World AIDS Day vigil', 'Support group circle' ) as $x ) { rt( "E: the embed narrowed to Testing shows \"$x\"", false === strpos( $html, $x ) ); }

/* ---- U: [sfaf_upcoming] ---- */
$GLOBALS['kit_trans'] = array();
$u = str_replace( $SHY, '', (string) $sc->render_upcoming( array( 'series' => '14', 'category' => 'support-groups' ) ) );
foreach ( $in as $x ) { rt( "U: [sfaf_upcoming] for 14 and support-groups does not show \"$x\"", false !== strpos( $u, $x ) ); }
foreach ( array( 'Testing clinic', 'Cycle to Zero social', 'Support group private' ) as $x ) { rt( "U: [sfaf_upcoming] for 14 and support-groups shows \"$x\"", false === strpos( $u, $x ) ); }

/* ---- 1: one kind alone is unchanged ---- */
list( $l, $largs ) = $list( array( 'category' => 'support-groups' ) );
$tax = isset( $largs['tax_query'] ) ? $largs['tax_query'] : array();
rt( '1: support-groups alone is not the clause it always was: ' . json_encode( $tax ),
    empty( $largs['post__in'] ) && in_array( array( 'taxonomy' => 'uc_event_category', 'field' => 'slug', 'terms' => array( 'support-groups' ) ), $tax, true ) );
rt( '1: support-groups alone lists ' . json_encode( $who( $l ) ), $same( $l, $ids( array( 'vigil', 'group' ) ) ) );
$t = $titles( $block( array( 'category' => 'support-groups', 'active_category' => 'testing' ) ) );
rt( '1: a category block lets the visitor reach outside it: ' . json_encode( $t ), $same( $t, array( 'World AIDS Day vigil', 'Support group circle' ) ) );
$t = $titles( $block( array( 'series' => '14' ) ) );
rt( '1: series=14 alone lists ' . json_encode( $t ), $same( $t, array( 'World AIDS Day vigil', 'Cycle to Zero ride' ) ) );
list( , $a1 ) = $list( array( 'series' => '14' ) );
list( , $a2 ) = $list( array( 'series' => '14', 'or_category' => '' ) );
rt( '1: an empty or_category changes the series query', $a1 === $a2 );
rt( '1: split_category_scope() does not leave one kind alone as it was',
    array( 'a,b', '' ) === $sc->split_category_scope( 'a,b', '' ) && array( '', '' ) === $sc->split_category_scope( '', '14' ) && array( '', 'a' ) === $sc->split_category_scope( 'a', '14' ) );

/* ---- A: See all events ---- */
$url = kit_call( 'SFAF_Shortcodes', 'see_all_url', $sc, array( array( 'category' => '', 'organizer' => '', 'venue' => '', 'series' => '14', 'or_category' => 'support-groups', 's' => '' ) ) );
rt( 'A: See all events for 14 or support-groups is narrowed to the series: ' . $url, false === strpos( rawurldecode( $url ), 'world-aids-day' ) );
$url = kit_call( 'SFAF_Shortcodes', 'see_all_url', $sc, array( array( 'category' => '', 'organizer' => '', 'venue' => '', 'series' => '14', 's' => '' ) ) );
rt( 'A: See all events for 14 alone no longer names it: ' . $url, false !== strpos( rawurldecode( $url ), 'world-aids-day' ) );

/* ---- J: calendar.js ---- */
$cal = (string) file_get_contents( dirname( __DIR__ ) . '/public/js/calendar.js' );
rt( 'J: activeCategory() sends the scope for a block naming series as well',
    (bool) preg_match( "#function activeCategory\(\\\$block\) \{.*?var series = \\\$block\.attr\('data-filter-series'\) \|\| '';\s*if \(series !== '' && series !== '0' && \(\\\$block\.attr\('data-scope-category'\) \|\| ''\) !== ''\) \{\s*return '';\s*\}#s", $cal ) );

/* ---- B: the builder ---- */
$admin = ( new ReflectionClass( 'SFAF_Admin' ) )->newInstanceWithoutConstructor();
ob_start();
$admin->render_embed_page();
$page = (string) ob_get_clean();
rt( 'B: Limit to does not offer Series and categories', false !== strpos( $page, '<option value="series">Series and categories</option>' ) );
rt( 'B: Limit to still offers One category', false === strpos( $page, 'One category' ) && false === strpos( $page, 'value="category"' ) );
rt( 'B: the categories are still a select', false === strpos( $page, '<select id="uc-embed-category"' ) );
preg_match_all( '#<input type="checkbox" class="uc-embed-category-slug" value="([^"]*)"\s+data-name="([^"]*)" />#', $page, $ticks );
$want = array();
foreach ( get_terms( array( 'taxonomy' => 'uc_event_category', 'hide_empty' => false ) ) as $c ) { $want[] = (string) $c->slug; }
sort( $want );
$got = $ticks[1];
sort( $got );
rt( 'B: each category is not one tick: ' . json_encode( $got ) . ' for ' . json_encode( $want ), $want && $got === $want );
rt( 'B: the category ticks are not a group named Which categories, shown with the series',
    (bool) preg_match( '#<div class="uc-embed-field" data-when-filter="series" hidden>\s*<span class="uc-embed-label" id="uc-embed-category-label">Which categories</span>#', $page ) );
$js = (string) file_get_contents( dirname( __DIR__ ) . '/admin/js/admin.js' );
rt( 'B: admin.js does not read the category ticks', false !== strpos( $js, "\$('.uc-embed-category-slug:checked')" ) );
rt( 'B: admin.js does not write them as data-category', false !== strpos( $js, "attrs['data-category'] = choices.categoryValue;" ) );

echo "\n3.150.0: several categories, and series with categories\n" . str_repeat( '=', 72 ) . "\n";
if ( $fails ) { echo count( $fails ) . " of $n FAILED:\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo "$n checks passed. Series and categories together are one OR, narrowed by the visitor's category; one kind alone is unchanged.\n";
exit( 0 );
