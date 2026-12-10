<?php
/**
 * 3.147.0: SEVERAL SERIES IN ONE EMBED SNIPPET.
 *
 *     php .claude/release-31470-test.php
 *
 * REAL: SFAF_Shortcodes' query builders, month_grid_data() and
 * render_calendar_block(), SFAF_Embed::handle_request(), SFAF_Series, and
 * SFAF_Admin::render_embed_page(), through wp-kit.php, the queries answered by
 * series-filter-kit.php (World AIDS Day 14, Cycle to Zero 13, Alpha 11).
 *
 *   L  series_list(): one number exactly as absint() read it, several in the
 *      order given, each once, zeros and words dropped, at most 50.
 *   S  series="14,11": World AIDS Day's vigil, the ride also shown in it, and
 *      Alpha's two; not the private, draft, hidden cancelled, or past ones
 *      also shown in World AIDS Day, nor Cycle to Zero's own social. The
 *      order does not matter. "11,13", where nothing is shown that way, is
 *      the taxonomy clause on both. A number that is no series drops.
 *   1  ONE SERIES IS UNCHANGED: series="14" and series=14 build the same
 *      query; Alpha alone keeps the clause it always had, terms => 11.
 *   E  the embed route answers series=14,11 for the list, the calendar, a
 *      month and the sidebar with all four and without the five left out;
 *      the route's series argument is a string, so a list is not refused.
 *   D  data-filter-series carries the list, "14" for one, "0" for none; a
 *      block scoped to several series offers no group row, as one does not.
 *   A  See all events names every chosen series.
 *   B  the builder: Limit to says Series, each series is a tick, no select.
 *
 * Browser: release-31470-live.php. PLANT in plant-31470.php.
 */

require __DIR__ . '/wp-kit.php';
require __DIR__ . '/series-query-kit.php';
require __DIR__ . '/series-filter-kit.php';
if ( ! function_exists( 'wpautop' ) ) { function wpautop( $s ) { return $s; } }
if ( ! function_exists( 'get_post_stati' ) ) { function get_post_stati( $a = array() ) { return array( 'publish' => 1, 'pending' => 1, 'draft' => 1, 'future' => 1, 'private' => 1, 'trash' => 1 ); } }
if ( ! function_exists( 'wp_trim_words' ) ) { function wp_trim_words( $t, $n = 55, $more = '' ) { return implode( ' ', array_slice( preg_split( '/\s+/', trim( (string) $t ) ), 0, $n ) ); } }
if ( ! function_exists( 'force_balance_tags' ) ) { function force_balance_tags( $t ) { return $t; } }
if ( ! function_exists( 'get_http_origin' ) ) { function get_http_origin() { return ''; } }

if ( ! class_exists( 'WP_REST_Request' ) ) {
    class WP_REST_Request { private $p; function __construct( $p ) { $this->p = $p; } function get_param( $k ) { return isset( $this->p[ $k ] ) ? $this->p[ $k ] : null; } function get_route() { return '/sfaf-calendar/v1/embed'; } function get_method() { return 'GET'; } function get_header( $k ) { return null; } }
}
if ( ! class_exists( 'WP_REST_Response' ) ) {
    class WP_REST_Response { private $d; private $h = array(); function __construct( $d = null, $s = 200 ) { $this->d = $d; } function header( $k, $v ) { $this->h[ $k ] = $v; } function get_headers() { return $this->h; } function set_headers( $h ) { $this->h = $h; } function get_data() { return $this->d; } }
}

$fails = array();
$n     = 0;
function rt( $why, $ok ) { global $fails, $n; $n++; if ( ! $ok ) { $fails[] = $why; } }

$SHY   = "\xC2\xAD";
$e     = sf_world();
$sc    = new SFAF_Shortcodes();
$names = array_flip( $e );
$who   = function ( $ids ) use ( $names ) { return array_map( function ( $id ) use ( $names ) { return isset( $names[ $id ] ) ? $names[ $id ] : (string) $id; }, array_values( $ids ) ); };
$list  = function ( $extra ) use ( $sc ) {
    $args = kit_call( 'SFAF_Shortcodes', 'build_query_args', $sc, array( 0, 1, $extra ) );
    $args['fields'] = 'ids';
    return array( sf_query( $args ), $args );
};
$month = function ( $extra ) use ( $sc ) {
    $d   = $sc->month_grid_data( current_time( 'Y-m' ), $extra );
    $ids = array();
    foreach ( $d['events'] as $day => $day_ids ) { foreach ( $day_ids as $id ) { $ids[] = (int) $id; } }
    return $ids;
};
$same     = function ( $a, $b ) { sort( $a ); sort( $b ); return $a === $b; };
$both     = array( 'vigil', 'ride', 'alpha', 'spanish' );
$left_out = array( 'private', 'draft', 'hidden', 'social', 'past' );
$ids      = function ( $keys ) use ( $e ) { return array_map( function ( $k ) use ( $e ) { return $e[ $k ]; }, $keys ); };

/* ---- L ---- */
$cases = array(
    array( '14', '14' ), array( 14, '14' ), array( ' 14 ', '14' ), array( '', '' ), array( 0, '' ), array( null, '' ),
    array( '14,11', '14,11' ), array( '11, 14', '11,14' ), array( '14,14,11', '14,11' ), array( '14,0,abc,,11', '14,11' ),
    array( '12abc', (string) absint( '12abc' ) ), array( '-5', (string) absint( '-5' ) ),
    array( implode( ',', range( 1, 60 ) ), implode( ',', range( 1, 50 ) ) ),
);
foreach ( $cases as $c ) {
    $got = SFAF_Shortcodes::series_list( $c[0] );
    rt( 'L: series_list(' . json_encode( $c[0] ) . ') is ' . json_encode( $got ) . ', not ' . json_encode( $c[1] ), $c[1] === $got );
}

/* ---- S ---- */
foreach ( array( '14,11', '11,14' ) as $scope ) {
    list( $l, ) = $list( array( 'series' => $scope ) );
    rt( "S: series=\"$scope\" lists " . json_encode( $who( $l ) ) . ', not the vigil, the ride and Alpha\'s two', $same( $l, $ids( $both ) ) );
    $m = $month( array( 'series' => $scope ) );
    foreach ( $both as $k ) { rt( "S: series=\"$scope\"'s month grid does not show the $k", in_array( $e[ $k ], $m, true ) ); }
    foreach ( array( 'private', 'draft', 'hidden', 'social' ) as $k ) { rt( "S: series=\"$scope\"'s month grid shows the $k", ! in_array( $e[ $k ], $m, true ) ); }
}
list( $l, $largs ) = $list( array( 'series' => '11,13' ) );
$tax = isset( $largs['tax_query'] ) ? $largs['tax_query'] : array();
rt( 'S: series="11,13" lists ' . json_encode( $who( $l ) ), $same( $l, $ids( array( 'alpha', 'spanish', 'ride', 'social' ) ) ) );
rt( 'S: series="11,13", nothing shown in either that way, is not the taxonomy clause on both: ' . json_encode( $largs ),
    empty( $largs['post__in'] ) && in_array( array( 'taxonomy' => 'uc_series', 'field' => 'term_id', 'terms' => array( 11, 13 ) ), $tax, true ) );
list( $l, ) = $list( array( 'series' => '14,999' ) );
list( $l14, ) = $list( array( 'series' => 14 ) );
rt( 'S: a number that is no series changes series="14": ' . json_encode( $who( $l ) ), $same( $l, $l14 ) );
list( $l, ) = $list( array( 'series' => '13,14' ) );
rt( 'S: series="13,14" lists ' . json_encode( $who( $l ) ), $same( $l, $ids( array( 'vigil', 'ride', 'social' ) ) ) );

/* ---- 1: one series is unchanged ---- */
list( , $a_int ) = $list( array( 'series' => 14 ) );
list( , $a_str ) = $list( array( 'series' => '14' ) );
rt( '1: series="14" and series=14 build different queries', $a_int === $a_str );
rt( '1: series=14 no longer lists the vigil and the ride: ' . json_encode( $who( $l14 ) ), $same( $l14, $ids( array( 'vigil', 'ride' ) ) ) );
list( $l, $largs ) = $list( array( 'series' => 11 ) );
$tax = isset( $largs['tax_query'] ) ? $largs['tax_query'] : array();
rt( '1: Alpha alone is not the clause it always had, terms => 11: ' . json_encode( $tax ),
    empty( $largs['post__in'] ) && in_array( array( 'taxonomy' => 'uc_series', 'field' => 'term_id', 'terms' => 11 ), $tax, true ) );
list( $l, ) = $list( array( 'series' => 0 ) );
rt( '1: no scope lists ' . json_encode( $who( $l ) ), $same( $l, $ids( array( 'vigil', 'ride', 'social', 'alpha', 'spanish' ) ) ) );

/* ---- E: the embed route ---- */
$embed = new SFAF_Embed( new SFAF_Shortcodes() );
$base  = array( 'series' => '14,11', 'page' => 1, 'mode' => 'block', 'source_links' => 'no' );
$views = array(
    'list'     => array( 'view' => 'list' ),
    'calendar' => array( 'view' => 'calendar' ),
    'month'    => array( 'view' => 'calendar', 'mode' => 'month', 'month' => current_time( 'Y-m' ) ),
    'sidebar'  => array( 'view' => 'sidebar', 'count' => 10 ),
);
foreach ( $views as $name => $p ) {
    $GLOBALS['kit_trans'] = array();
    $r    = $embed->handle_request( new WP_REST_Request( array_merge( $base, $p ) ) );
    $d    = $r->get_data();
    $html = is_array( $d ) && isset( $d['html'] ) ? str_replace( $SHY, '', (string) $d['html'] ) : '';
    foreach ( array( 'World AIDS Day vigil', 'Cycle to Zero ride', 'Alpha meetup', 'Transformaciones' ) as $t ) {
        rt( "E: the embed's $name, series=14,11, does not show \"$t\"", false !== strpos( $html, $t ) );
    }
    foreach ( array( 'Cycle to Zero private', 'Cycle to Zero draft', 'Cycle to Zero hidden', 'Cycle to Zero social' ) as $t ) {
        rt( "E: the embed's $name, series=14,11, shows \"$t\"", false === strpos( $html, $t ) );
    }
    if ( 'list' === $name ) {
        preg_match_all( '#class="uc-card-title[^"]*">(.*?)</h3>#s', $html, $cards );
        rt( "E: the embed's list cards show the past event", false === strpos( implode( ' ', $cards[1] ), 'Cycle to Zero past' ) );
    }
}
$src = (string) file_get_contents( dirname( __DIR__ ) . '/includes/class-sfaf-embed.php' );
rt( 'E: the route\'s series argument is not a string read by series_list(), so a list would be refused',
    (bool) preg_match( "#'series'\s*=> array\( 'type' => 'string',\s*'default' => '',\s*'sanitize_callback' => function \( \\\$value \) \{ return SFAF_Shortcodes::series_list\( \\\$value \); \} \)#", $src ) );

/* ---- D: the block's attribute, and the group row ---- */
$attr = function ( $scope ) use ( $sc ) {
    $b    = $sc->render_calendar_block( array( 'view' => 'list', 'series' => $scope, 'show_filters' => 'yes', 'filters' => 'series' ) );
    $html = is_array( $b ) ? (string) $b['html'] : (string) $b;
    preg_match( '#data-filter-series="([^"]*)"#', $html, $m );
    return array( isset( $m[1] ) ? $m[1] : null, $html );
};
list( $v, $html ) = $attr( '14,11' );
rt( 'D: a block scoped to 14,11 carries data-filter-series=' . json_encode( $v ), '14,11' === $v );
rt( 'D: a block scoped to several series offers a group row', false === strpos( $html, 'data-uc-group-' ) && false === strpos( $html, 'name="uc_group' ) );
list( $v, ) = $attr( 14 );
rt( 'D: a block scoped to 14 carries data-filter-series=' . json_encode( $v ), '14' === $v );
list( $v, ) = $attr( '' );
rt( 'D: an unscoped block carries data-filter-series=' . json_encode( $v ) . ', not "0"', '0' === $v );

/* ---- A: See all events ---- */
$url = kit_call( 'SFAF_Shortcodes', 'see_all_url', $sc, array( array( 'category' => '', 'organizer' => '', 'venue' => '', 'series' => '14,13', 's' => '' ) ) );
rt( 'A: See all events for 14,13 does not name both series: ' . $url, false !== strpos( rawurldecode( $url ), 'world-aids-day,cycle-to-zero' ) );
$url = kit_call( 'SFAF_Shortcodes', 'see_all_url', $sc, array( array( 'category' => '', 'organizer' => '', 'venue' => '', 'series' => '14', 's' => '' ) ) );
rt( 'A: See all events for 14 is not World AIDS Day alone: ' . $url, false !== strpos( rawurldecode( $url ), 'world-aids-day' ) && false === strpos( rawurldecode( $url ), ',' ) );

/* ---- B: the builder ---- */
$admin = ( new ReflectionClass( 'SFAF_Admin' ) )->newInstanceWithoutConstructor();
ob_start();
$admin->render_embed_page();
$page = (string) ob_get_clean();
rt( 'B: Limit to does not offer Series (and categories, from 3.150.0)', false !== strpos( $page, '<option value="series">Series and categories</option>' ) );
rt( 'B: the builder still says One series', false === strpos( $page, 'One series' ) );
rt( 'B: the series are still a select', false === strpos( $page, '<select id="uc-embed-series"' ) );
preg_match_all( '#<input type="checkbox" class="uc-embed-series-id" value="(\d+)"\s+data-name="([^"]*)" />#', $page, $ticks );
$terms = array();
foreach ( SFAF_Series::all() as $t ) { $terms[] = (int) $t->term_id; }
sort( $terms );
$got = array_map( 'intval', $ticks[1] );
sort( $got );
rt( 'B: each series is not one tick: ' . json_encode( $got ) . ' for ' . json_encode( $terms ), $terms && $got === $terms );
rt( 'B: the ticks are not a group named Which series', (bool) preg_match( '#<span class="uc-embed-label" id="uc-embed-series-label">Which series</span>\s*<div class="uc-embed-pins" id="uc-embed-series" role="group" aria-labelledby="uc-embed-series-label">#', $page ) );

echo "\n3.147.0: several series in one embed snippet\n" . str_repeat( '=', 72 ) . "\n";
if ( $fails ) { echo count( $fails ) . " of $n FAILED:\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo "$n checks passed. Several series are an OR of each one's own and also-shown events, the left-out ones still out; one series is unchanged.\n";
exit( 0 );
