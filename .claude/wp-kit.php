<?php
/**
 * A MINIATURE WORDPRESS THAT LOADS THE WHOLE PLUGIN (3.99.0).
 *
 *     require __DIR__ . '/wp-kit.php';   // then call anything in the plugin
 *
 * WHY THE WHOLE PLUGIN AND NOT A SLICE. The other live pages slice one function
 * out of one file, which is right when the question is about that function.
 * The questions in 3.99.0 are about a FORM: every label, every attribute and
 * every validator refusal, drawn by the real renderer from the real list. A
 * slice would have to retype everything around it, and a retyped copy agrees
 * with itself forever.
 *
 * WHAT IT IS. The WordPress functions the renderers and the event save call,
 * answering from a small in-memory store: posts, meta, terms. Anything the
 * plugin calls that is not defined here is at the foot of this file as a stub
 * returning null, one line each, found by running the renderers and the save
 * until nothing was missing. A new undefined function is a fatal naming it,
 * which is the cue to add one line there.
 *
 * WHAT IT IS NOT. A database, hooks, a request, a user system. do_action and
 * apply_filters do nothing, so a behaviour that lives in a hook is not here.
 */

error_reporting( E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING );
$GLOBALS['kit_root'] = str_replace( '\\', '/', dirname( __DIR__ ) );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', $GLOBALS['kit_root'] . '/' ); }
define( 'WPINC', 'wp-includes' );
define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );
define( 'WEEK_IN_SECONDS', 604800 ); define( 'YEAR_IN_SECONDS', 31536000 ); define( 'MONTH_IN_SECONDS', 2592000 );
define( 'OBJECT', 'OBJECT' ); define( 'ARRAY_A', 'ARRAY_A' ); define( 'ARRAY_N', 'ARRAY_N' ); define( 'OBJECT_K', 'OBJECT_K' );
date_default_timezone_set( 'America/Los_Angeles' );

/* ---- The store. Reset with kit_reset(). ---- */
function kit_reset() {
    $GLOBALS['kit_posts'] = array();   // id => WP_Post
    $GLOBALS['kit_meta']  = array();   // id => key => value
    $GLOBALS['kit_terms'] = array();   // id => taxonomy => int[]
    $GLOBALS['kit_next']  = 500;
    $GLOBALS['kit_trans'] = array();
    $GLOBALS['kit_organizers'] = true; // whether the site has any organizers
    $GLOBALS['kit_options'] = array();   // name => value
    $GLOBALS['kit_term_meta'] = array(); // term id => key => value (3.103.0)
    $GLOBALS['kit_term_desc'] = array(); // term id => description (3.103.0)
    $GLOBALS['kit_query'] = null;         // callable( args ) => WP_Post[], or null for no rows (3.103.0)
    $GLOBALS['kit_user_id'] = 1;          // who is signed in (3.105.0)
    $GLOBALS['kit_place_meta'] = array(); // the remembered scope and places (3.151.0)
    $GLOBALS['kit_refused'] = array();    // user ids that hold no capability at all (3.105.0)
    $GLOBALS['kit_db'] = null;            // callable( method, sql ) standing in for a table, or null (3.105.0)
    $GLOBALS['kit_images'] = array();     // attachment id => image URL; empty means no picture has one (3.107.0)
    $GLOBALS['kit_get_posts'] = null;     // callable( args ) => posts or ids for get_posts(), or null for none (3.110.3)
}
kit_reset();

class WP_Error { public $m; public $c; function __construct( $c = '', $m = '' ) { $this->c = $c; $this->m = $m; } function get_error_message() { return $this->m; } function get_error_code() { return $this->c; } }
class WP_Post { public $ID = 0; public $post_title = ''; public $post_type = 'uc_event'; public $post_status = 'draft'; public $post_content = ''; public $post_author = 0; public $post_name = ''; public $post_parent = 0; public $post_date = '2026-09-01 00:00:00'; public $post_mime_type = ''; }
class WP_User { public $ID = 1; public $user_login = 'admin'; public $user_pass = '$P$kit'; public $user_email = 'admin@sfaf.org'; public $display_name = 'Admin'; public $roles = array( 'administrator' ); function has_cap( $c ) { return true; } function exists() { return true; } }
class WP_Term { public $term_id; public $name; public $slug; public $taxonomy; public $count = 0; public $description = ''; public $parent = 0; public $term_taxonomy_id; }
/* THE LOOP IS OPT-IN (3.111.0): with $GLOBALS['kit_loop'] true, have_posts()
   and the_post() walk the rows and get_the_ID() answers, so a list renders its
   cards; off, as every check before it was written, no row is drawn. */
class WP_Query { public $posts = array(); public $found_posts = 0; public $max_num_pages = 0; private $at = -1; function __construct( $a = array() ) { if ( ! empty( $GLOBALS['kit_query'] ) ) { $this->posts = (array) call_user_func( $GLOBALS['kit_query'], $a ); $this->found_posts = count( $this->posts ); $this->max_num_pages = ( ! empty( $GLOBALS['kit_loop'] ) && $this->posts ) ? 1 : 0; } } function have_posts() { return ! empty( $GLOBALS['kit_loop'] ) && $this->at + 1 < count( $this->posts ); } function the_post() { $this->at++; $p = $this->posts[ $this->at ]; $GLOBALS['kit_current'] = is_object( $p ) ? (int) $p->ID : (int) $p; } }
if ( ! function_exists( 'get_the_ID' ) ) { function get_the_ID() { return isset( $GLOBALS['kit_current'] ) ? (int) $GLOBALS['kit_current'] : 0; } }
class wpdb {
    public $prefix = 'wp_'; public $posts = 'wp_posts'; public $postmeta = 'wp_postmeta'; public $terms = 'wp_terms';
    public $term_taxonomy = 'wp_term_taxonomy'; public $term_relationships = 'wp_term_relationships';
    public $users = 'wp_users'; public $usermeta = 'wp_usermeta'; public $options = 'wp_options'; public $insert_id = 0;
    function __call( $n, $a ) {
        if ( 'prepare' === $n ) { return kit_prepare( $a ); }
        // A test that models a table answers here (3.105.0); every other test
        // keeps the empty answers below.
        if ( ! empty( $GLOBALS['kit_db'] ) && in_array( $n, array( 'get_results', 'get_row', 'get_var', 'query' ), true ) ) {
            return call_user_func( $GLOBALS['kit_db'], $n, (string) $a[0] );
        }
        if ( in_array( $n, array( 'get_results', 'get_col' ), true ) ) { return array(); }
        return null;
    }
}
$GLOBALS['wpdb'] = new wpdb();
/** prepare(), filling the placeholders, so a modelled table can read the values. */
function kit_prepare( $a ) {
    $q = (string) array_shift( $a );
    if ( 1 === count( $a ) && is_array( $a[0] ) ) { $a = $a[0]; }
    if ( ! $a ) { return $q; }
    $i = 0;
    return preg_replace_callback( '/%[dsf]/', function ( $m ) use ( &$i, $a ) {
        $v = isset( $a[ $i ] ) ? $a[ $i ] : ''; $i++;
        return '%d' === $m[0] ? (string) (int) $v : ( '%f' === $m[0] ? (string) (float) $v : "'" . addslashes( (string) $v ) . "'" );
    }, $q );
}

/* ---- Escaping, strings, i18n. ---- */
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_textarea( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_js( $t ) { return addslashes( (string) $t ); }
function esc_url_raw( $t ) { return (string) $t; }
function esc_attr_e( $t, $d = '' ) { echo esc_attr( $t ); }
function esc_html_e( $t, $d = '' ) { echo esc_html( $t ); }
function esc_attr__( $t, $d = '' ) { return esc_attr( $t ); }
function esc_html__( $t, $d = '' ) { return esc_html( $t ); }
function __( $t, $d = '' ) { return $t; }
function _e( $t, $d = '' ) { echo $t; }
function _n( $s, $p, $n, $d = '' ) { return ( 1 === (int) $n ) ? $s : $p; }
function _x( $t, $c, $d = '' ) { return $t; }
function sanitize_key( $t ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $t ) ); }
function sanitize_text_field( $t ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $t ) ) ); }
function sanitize_textarea_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_title( $t ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $t ) ), '-' ); }
function sanitize_email( $t ) { return trim( (string) $t ); }
function wp_unslash( $v ) { return $v; }
function wp_kses_post( $t ) { return (string) $t; }
function wp_kses( $t, $a = array() ) { return (string) $t; }
function wp_strip_all_tags( $t ) { return trim( strip_tags( (string) $t ) ); }
function wp_json_encode( $d, $o = 0 ) { return json_encode( $d, $o ); }
function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function wp_parse_url( $u, $c = -1 ) { return parse_url( (string) $u, $c ); }
function absint( $n ) { return abs( (int) $n ); }
if ( ! function_exists( 'get_post_type_archive_link' ) ) { function get_post_type_archive_link( $t = '' ) { return 'https://resources.sfaf.org/events/'; } }
if ( ! function_exists( 'get_post_modified_time' ) ) { function get_post_modified_time( $f = 'U', $g = false, $p = null ) { return time(); } }
if ( ! function_exists( 'human_time_diff' ) ) { function human_time_diff( $a, $b = 0 ) { return '3 days'; } }
if ( ! function_exists( 'wp_rand' ) ) { function wp_rand( $min = 0, $max = 0 ) { return mt_rand( (int) $min, $max ? (int) $max : mt_getrandmax() ); } }
function number_format_i18n( $n, $d = 0 ) { return number_format( (float) $n, (int) $d ); }
function wp_parse_args( $a, $d = array() ) { return array_merge( (array) $d, (array) $a ); }
function wp_list_pluck( $l, $f ) { $o = array(); foreach ( (array) $l as $i ) { $o[] = is_object( $i ) ? $i->$f : $i[ $f ]; } return $o; }
function trailingslashit( $s ) { return rtrim( $s, '/\\' ) . '/'; }
function untrailingslashit( $s ) { return rtrim( $s, '/\\' ); }
function map_deep( $v, $cb ) { return is_array( $v ) ? array_map( function ( $x ) use ( $cb ) { return map_deep( $x, $cb ); }, $v ) : call_user_func( $cb, $v ); }

/* ---- Plugin loading, URLs, hooks. ---- */
function plugin_dir_path( $f ) { return rtrim( str_replace( '\\', '/', dirname( $f ) ), '/' ) . '/'; }
// Relative to the pages, which are all written beside this file, so no
// capture carries the machine's own path (3.106.2).
function plugin_dir_url( $f ) { return '../'; }
function plugin_basename( $f ) { return 'sfaf-calendar/sfaf-calendar.php'; }
/* HOOKS ARE RECORDED, NOT RUN (3.104.0). do_action() still does nothing, so
 * loading the plugin fires no listener. kit_run_hook() runs ONE recorded
 * callback the way WordPress does: an action with no arguments hands its
 * callback an empty string, sliced to accepted_args. Calling a callback by
 * hand with no argument is the one call WordPress never makes, and it hid a
 * fault for six releases (sfaf_normalize_time_post, 3.98.0 to 3.104.0). */
function add_action( $h = '', $cb = null, $p = 10, $n = 1 ) { $GLOBALS['kit_hooks'][ $h ][] = array( 'cb' => $cb, 'p' => (int) $p, 'n' => (int) $n ); return true; }
function add_filter( $h = '', $cb = null, $p = 10, $n = 1 ) { return add_action( $h, $cb, $p, $n ); }
function remove_action() {} function remove_filter() {} function do_action() {}
function kit_run_hook( $hook, $callback, $args = array() ) {
    if ( empty( $args ) ) { $args = array( '' ); }
    foreach ( isset( $GLOBALS['kit_hooks'][ $hook ] ) ? $GLOBALS['kit_hooks'][ $hook ] : array() as $h ) {
        if ( $h['cb'] === $callback ) {
            return call_user_func_array( $h['cb'], array_slice( $args, 0, $h['n'] ) );
        }
    }
    throw new RuntimeException( "kit_run_hook: nothing registered on $hook as " . ( is_string( $callback ) ? $callback : 'a callback' ) );
}
function apply_filters( $tag, $value ) { return $value; }
function add_shortcode() {} function register_activation_hook() {} function register_deactivation_hook() {} function register_uninstall_hook() {}
function home_url( $p = '' ) { return 'https://resources.sfaf.org' . $p; }
function site_url( $p = '' ) { return 'https://resources.sfaf.org' . $p; }
function admin_url( $p = '' ) { return 'https://resources.sfaf.org/wp-admin/' . $p; }
function add_query_arg( $a, $b = '', $c = '' ) { return is_array( $a ) ? ( $b . '?' . http_build_query( $a ) ) : ( $c . '?' . $a . '=' . $b ); }
function get_option( $n, $d = false ) { return ( isset( $GLOBALS['kit_options'] ) && array_key_exists( $n, $GLOBALS['kit_options'] ) ) ? $GLOBALS['kit_options'][ $n ] : $d; }
function update_option( $n, $v = null, $a = null ) { $GLOBALS['kit_options'][ $n ] = $v; return true; }
function add_option( $n, $v = '', $d = '', $a = null ) { if ( isset( $GLOBALS['kit_options'][ $n ] ) ) { return false; } $GLOBALS['kit_options'][ $n ] = $v; return true; }
function delete_option( $n ) { unset( $GLOBALS['kit_options'][ $n ] ); return true; }
function get_bloginfo( $s = '' ) { return 'SFAF'; }
function is_wp_error( $t ) { return $t instanceof WP_Error; }
function wp_create_nonce( $a = '' ) { return 'nonce'; }
function wp_nonce_field( $a = -1, $n = '_wpnonce', $r = true, $e = true ) { $o = '<input type="hidden" name="' . $n . '" value="nonce" />'; if ( $e ) { echo $o; } return $o; }
function selected( $a, $b = true, $e = true ) { $o = ( (string) $a === (string) $b ) ? ' selected="selected"' : ''; if ( $e ) { echo $o; } return $o; }
function checked( $a, $b = true, $e = true ) { $o = ( (string) $a === (string) $b ) ? ' checked="checked"' : ''; if ( $e ) { echo $o; } return $o; }
function disabled( $a, $b = true, $e = true ) { $o = ( (string) $a === (string) $b ) ? ' disabled="disabled"' : ''; if ( $e ) { echo $o; } return $o; }
function wp_die( $m = '' ) { throw new RuntimeException( 'wp_die: ' . ( is_string( $m ) ? $m : '' ) ); }
/* A redirect ends a request with exit, which would end the test too. With
 * kit_redirect_throws set it throws instead, so a POST route can be run to its
 * redirect and the test goes on (3.103.0). */
class KitRedirect extends RuntimeException {}
function wp_safe_redirect( $u ) { $GLOBALS['kit_redirect'] = $u; if ( ! empty( $GLOBALS['kit_redirect_throws'] ) ) { throw new KitRedirect( (string) $u ); } return true; }
/* A stale token and a signed-out request, on demand (3.110.5). */
function wp_verify_nonce( $n, $a = -1 ) { return empty( $GLOBALS['kit_nonce_bad'] ) ? 1 : false; }
function wp_update_term( $id, $tax, $a = array() ) { if ( isset( $a['description'] ) ) { $GLOBALS['kit_term_desc'][ (int) $id ] = $a['description']; } return array( 'term_id' => (int) $id ); }
function wp_redirect( $u ) { $GLOBALS['kit_redirect'] = $u; return true; }

/* ---- Time. ---- */
/* The site's zone is UTC in the kit, so local and GMT are the same instant (3.110.0). */
function get_gmt_from_date( $d, $f = 'Y-m-d H:i:s' ) { $t = strtotime( (string) $d . ' UTC' ); return false === $t ? '' : gmdate( $f, $t ); }
function current_time( $t = 'mysql', $g = 0 ) {
    if ( 'timestamp' === $t ) { return time(); }
    $machine = ( 'mysql' === $t ) ? 'Y-m-d H:i:s' : $t; // storage and comparison, never shown
    return date( $machine );
}
function date_i18n( $f, $ts = false, $g = false ) { return date( $f, false === $ts ? time() : $ts ); }
function wp_date( $f, $ts = null, $tz = null ) { return date( $f, null === $ts ? time() : $ts ); }
function wp_timezone() { return new DateTimeZone( 'America/Los_Angeles' ); }
function wp_timezone_string() { return 'America/Los_Angeles'; }

/* ---- Users. One administrator. ---- */
function wp_get_current_user() { $u = new WP_User(); $u->ID = (int) $GLOBALS['kit_user_id']; return $u; }
function get_current_user_id() { return (int) $GLOBALS['kit_user_id']; }
/* With kit_umeta set (3.110.1), a user is that id with that stored meta, so a
   calendar role can be modelled; get_userdata() says who it is. Off, nothing
   changes: every user is the one administrator. */
function get_userdata( $id ) { if ( ! empty( $GLOBALS['kit_users'] ) ) { foreach ( $GLOBALS['kit_users'] as $ku ) { if ( (int) $ku->ID === (int) $id ) { return $ku; } } } $u = new WP_User(); if ( isset( $GLOBALS['kit_umeta'] ) ) { $u->ID = (int) $id; $u->display_name = 'User ' . (int) $id; $u->user_email = 'user' . (int) $id . '@sfaf.org'; } return $u; }
function current_user_can( $c ) { return ! in_array( $c, (array) ( isset( $GLOBALS['kit_cannot'] ) ? $GLOBALS['kit_cannot'] : array() ), true ); } // kit_cannot: capabilities a check denies (3.114.0)
function user_can( $u, $c ) { return ! in_array( (int) ( is_object( $u ) ? $u->ID : $u ), $GLOBALS['kit_refused'], true ); }
function is_user_logged_in() { return empty( $GLOBALS['kit_logged_out'] ); }
/* JSON answers end a request; here they throw what they would have sent (3.110.5). */
class KitJson extends RuntimeException { public $payload; function __construct( $p ) { parent::__construct( 'json' ); $this->payload = $p; } }
if ( ! function_exists( 'wp_send_json_success' ) ) { function wp_send_json_success( $d = null, $s = null ) { throw new KitJson( array( 'success' => true, 'data' => $d ) ); } }
if ( ! function_exists( 'wp_send_json_error' ) ) { function wp_send_json_error( $d = null, $s = null ) { throw new KitJson( array( 'success' => false, 'data' => $d, 'status' => $s ) ); } }
if ( ! function_exists( 'remove_query_arg' ) ) { function remove_query_arg( $k, $u = '' ) { $p = parse_url( (string) $u ); if ( empty( $p['query'] ) ) { return (string) $u; } parse_str( $p['query'], $q ); foreach ( (array) $k as $x ) { unset( $q[ $x ] ); } $base = strtok( (string) $u, '?' ); return $q ? $base . '?' . http_build_query( $q ) : $base; } }
if ( ! function_exists( 'is_ssl' ) ) { function is_ssl() { return true; } }
/* With kit_users set (3.110.2), get_users() answers from that list: those
   holding a calendar role when asked for _uc_calendar_role, less any excluded
   ids. Off, nobody. */
function get_users( $a = array() ) {
    if ( empty( $GLOBALS['kit_users'] ) ) { return array(); }
    $out = array();
    foreach ( $GLOBALS['kit_users'] as $u ) {
        if ( ! empty( $a['exclude'] ) && in_array( (int) $u->ID, array_map( 'intval', (array) $a['exclude'] ), true ) ) { continue; }
        if ( isset( $a['meta_key'] ) && '_uc_calendar_role' === $a['meta_key'] && '' === (string) get_user_meta( $u->ID, '_uc_calendar_role', true ) ) { continue; }
        $out[] = $u;
    }
    return $out;
}
function get_user_meta( $id, $k = '', $s = false ) {
    if ( isset( $GLOBALS['kit_umeta'][ (int) $id ] ) && array_key_exists( $k, $GLOBALS['kit_umeta'][ (int) $id ] ) ) { $v = $GLOBALS['kit_umeta'][ (int) $id ][ $k ]; return $s ? $v : array( $v ); }
    if ( isset( $GLOBALS['kit_place_meta'][ (int) $id ] ) && array_key_exists( $k, $GLOBALS['kit_place_meta'][ (int) $id ] ) ) { $v = $GLOBALS['kit_place_meta'][ (int) $id ][ $k ]; return $s ? $v : array( $v ); }
    return $s ? '' : array();
}
/* Written where get_user_meta() reads (3.151.0). The remembered scope and the
   place on each list go to a store of their own, kit_place_meta, because
   anything in kit_umeta changes what get_userdata() answers, and a render
   that remembers a list must not change the users of a test written before
   it. Every other key is written as text-inbox-kit's stub wrote it. */
if ( ! function_exists( 'update_user_meta' ) ) {
    function update_user_meta( $id, $k, $v, $prev = '' ) {
        if ( in_array( $k, array( '_uc_list_place', '_uc_events_scope' ), true ) ) { $GLOBALS['kit_place_meta'][ (int) $id ][ $k ] = $v; return true; }
        $GLOBALS['kit_umeta'][ (int) $id ][ $k ] = $v; return true;
    }
}
function get_avatar_url( $a = '', $b = array() ) { return ''; }

/* ---- Posts and meta, from the store. ---- */
function get_post( $id = null ) { $id = is_object( $id ) ? $id->ID : (int) $id; return isset( $GLOBALS['kit_posts'][ $id ] ) ? $GLOBALS['kit_posts'][ $id ] : null; }
function get_post_status( $id = null ) { $p = get_post( $id ); return $p ? $p->post_status : false; }
function get_post_type( $id = null ) { $p = get_post( $id ); return $p ? $p->post_type : false; }
function get_post_field( $f, $id = null ) { $p = get_post( $id ); return ( $p && isset( $p->$f ) ) ? $p->$f : ''; }
function get_the_title( $id = 0 ) { return get_post_field( 'post_title', $id ); }
function get_permalink( $id = 0 ) { return 'https://resources.sfaf.org/events/' . (int) ( is_object( $id ) ? $id->ID : $id ) . '/'; }
/* None, unless a test sets $GLOBALS['kit_get_posts'] (3.110.3); every other
   test keeps the old answer. */
function get_posts( $a = array() ) { return empty( $GLOBALS['kit_get_posts'] ) ? array() : (array) call_user_func( $GLOBALS['kit_get_posts'], $a ); }
function kit_write_post( $arr ) {
    $id = ! empty( $arr['ID'] ) ? (int) $arr['ID'] : ++$GLOBALS['kit_next'];
    $p  = get_post( $id );
    $fresh = ! $p;
    if ( ! $p ) { $p = new WP_Post(); $p->ID = $id; }
    /* With kit_slugs on, an insert with no address gets the one WordPress
       would make from the title (3.109.0). Off, nothing changes. */
    if ( $fresh && ! empty( $GLOBALS['kit_slugs'] ) && empty( $arr['post_name'] ) && ! empty( $arr['post_title'] ) ) { $arr['post_name'] = sanitize_title( $arr['post_title'] ); }
    foreach ( $arr as $k => $v ) { if ( 'ID' !== $k && property_exists( $p, $k ) ) { $p->$k = $v; } }
    $GLOBALS['kit_posts'][ $id ] = $p;
    /* meta_input lands with the row, as wp_insert_post() writes it before any
       status hook fires (3.109.0). */
    if ( ! empty( $arr['meta_input'] ) && is_array( $arr['meta_input'] ) ) {
        foreach ( $arr['meta_input'] as $mk => $mv ) { $GLOBALS['kit_meta'][ $id ][ $mk ] = $mv; }
    }
    $GLOBALS['kit_writes'][] = array( 'id' => $id, 'status' => $p->post_status, 'name' => (string) $p->post_name,
        'private' => isset( $GLOBALS['kit_meta'][ $id ]['_uc_private'] ) ? (string) $GLOBALS['kit_meta'][ $id ]['_uc_private'] : '' );
    return $id;
}
/* Delete on Edit event trashes (3.113.0, from 3.112.1's kit, without its hooks). */
if ( ! function_exists( 'wp_trash_post' ) ) { function wp_trash_post( $id ) { $p = get_post( $id ); if ( ! $p ) { return false; } kit_write_post( array( 'ID' => (int) $id, 'post_status' => 'trash' ) ); return $p; } }
function wp_insert_post( $arr, $err = false ) { return kit_write_post( $arr ); }
function wp_update_post( $arr, $err = false ) { return kit_write_post( is_object( $arr ) ? (array) $arr : $arr ); }
/* kit_multi_meta (3.143.0): keys a check names here keep one row per
   add_post_meta(), as WordPress does. Off unless a check sets it. */
function kit_multi( $k ) { return ! empty( $GLOBALS['kit_multi_meta'] ) && in_array( $k, (array) $GLOBALS['kit_multi_meta'], true ); }
function get_post_meta( $id, $k = '', $s = false ) {
    $m = isset( $GLOBALS['kit_meta'][ (int) $id ] ) ? $GLOBALS['kit_meta'][ (int) $id ] : array();
    if ( '' === $k ) { return $m; }
    if ( ! array_key_exists( $k, $m ) ) { return $s ? '' : array(); }
    if ( kit_multi( $k ) ) { $rows = array_values( (array) $m[ $k ] ); return $s ? ( $rows ? $rows[0] : '' ) : $rows; }
    return $s ? $m[ $k ] : array( $m[ $k ] );
}
function update_post_meta( $id, $k, $v, $prev = '' ) { $GLOBALS['kit_meta'][ (int) $id ][ $k ] = kit_multi( $k ) ? array( $v ) : $v; return true; }
function add_post_meta( $id, $k, $v, $u = false ) { if ( $u && isset( $GLOBALS['kit_meta'][ (int) $id ][ $k ] ) ) { return false; } if ( kit_multi( $k ) ) { $GLOBALS['kit_meta'][ (int) $id ][ $k ][] = $v; return true; } $GLOBALS['kit_meta'][ (int) $id ][ $k ] = $v; return true; }
function delete_post_meta( $id, $k, $v = '' ) {
    if ( kit_multi( $k ) && '' !== $v && isset( $GLOBALS['kit_meta'][ (int) $id ][ $k ] ) ) {
        $GLOBALS['kit_meta'][ (int) $id ][ $k ] = array_values( array_filter( (array) $GLOBALS['kit_meta'][ (int) $id ][ $k ], function ( $r ) use ( $v ) { return (string) $r !== (string) $v; } ) );
        return true;
    }
    unset( $GLOBALS['kit_meta'][ (int) $id ][ $k ] ); return true;
}
function get_term_meta( $id, $k = '', $s = false ) { if ( isset( $GLOBALS['kit_term_meta'][ (int) $id ][ $k ] ) ) { $v = $GLOBALS['kit_term_meta'][ (int) $id ][ $k ]; return $s ? $v : array( $v ); } return $s ? '' : array(); }
function update_term_meta( $id, $k, $v, $p = '' ) { $GLOBALS['kit_term_meta'][ (int) $id ][ $k ] = $v; return true; }
function delete_term_meta( $id, $k, $v = '' ) { unset( $GLOBALS['kit_term_meta'][ (int) $id ][ $k ] ); return true; }
function has_post_thumbnail( $id = 0 ) { return false; }
/* A test that sets $GLOBALS['kit_thumbs'] = true gets thumbnails kept in _thumbnail_id (3.108.1); every other test keeps the old answer, none. */
function get_post_thumbnail_id( $id = 0 ) { return empty( $GLOBALS['kit_thumbs'] ) ? 0 : (int) get_post_meta( (int) $id, '_thumbnail_id', true ); }
function set_post_thumbnail( $id, $t ) { if ( ! empty( $GLOBALS['kit_thumbs'] ) ) { update_post_meta( (int) $id, '_thumbnail_id', (int) $t ); } return true; }
function delete_post_thumbnail( $id ) { if ( ! empty( $GLOBALS['kit_thumbs'] ) ) { delete_post_meta( (int) $id, '_thumbnail_id' ); } return true; }
function wp_get_attachment_image_url( $i, $s = '' ) { return isset( $GLOBALS['kit_images'][ (int) $i ] ) ? $GLOBALS['kit_images'][ (int) $i ] : ''; }
/* A file's address when $GLOBALS['kit_files'] names one (3.111.0), else ''. */
function wp_get_attachment_url( $i ) { return isset( $GLOBALS['kit_files'][ (int) $i ] ) ? $GLOBALS['kit_files'][ (int) $i ] : ''; }
/* A file on disk when $GLOBALS['kit_attached'] names one (3.112.1), else ''. */
function get_attached_file( $i ) { return isset( $GLOBALS['kit_attached'][ (int) $i ] ) ? $GLOBALS['kit_attached'][ (int) $i ] : ''; }
function get_transient( $k ) { return isset( $GLOBALS['kit_trans'][ $k ] ) ? $GLOBALS['kit_trans'][ $k ] : false; }
function set_transient( $k, $v, $e = 0 ) { $GLOBALS['kit_trans'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['kit_trans'][ $k ] ); return true; }
function wp_upload_dir() { return array( 'basedir' => sys_get_temp_dir(), 'baseurl' => 'https://x/uploads', 'path' => sys_get_temp_dir(), 'url' => 'https://x' ); }
function wp_editor( $content, $id, $s = array() ) { echo '<textarea name="' . esc_attr( isset( $s['textarea_name'] ) ? $s['textarea_name'] : $id ) . '" id="' . esc_attr( $id ) . '">' . esc_textarea( $content ) . '</textarea>'; }

/* ---- Terms. Two of everything, unless a test says the site has none. ---- */
function kit_fake_terms( $tax ) {
    if ( 'uc_organizer' === $tax && empty( $GLOBALS['kit_organizers'] ) ) { return array(); }
    $o = array();
    // kit_more_terms (3.143.0): id => name, added by a check that needs more than two.
    foreach ( array( 11 => 'Alpha', 12 => 'Beta' ) + ( isset( $GLOBALS['kit_more_terms'] ) ? (array) $GLOBALS['kit_more_terms'] : array() ) as $id => $n ) {
        // kit_term_slugs (3.143.1): id => slug, for a name with spaces in it.
        $t = new WP_Term(); $t->term_id = $id; $t->term_taxonomy_id = $id; $t->name = $n; $t->slug = isset( $GLOBALS['kit_term_slugs'][ $id ] ) ? $GLOBALS['kit_term_slugs'][ $id ] : strtolower( $n ); $t->taxonomy = (string) $tax;
        if ( isset( $GLOBALS['kit_term_desc'][ $id ] ) && 'uc_series' === $tax ) { $t->description = $GLOBALS['kit_term_desc'][ $id ]; }
        $o[] = $t;
    }
    return $o;
}
function get_terms( $a = array(), $b = null ) {
    $tax = is_array( $a ) ? ( isset( $a['taxonomy'] ) ? $a['taxonomy'] : 'x' ) : $a;
    if ( is_array( $tax ) ) { $tax = reset( $tax ); }
    $r = kit_fake_terms( $tax );
    // kit_object_ids (3.143.1): object_ids keeps the terms those posts have, opt-in.
    if ( ! empty( $GLOBALS['kit_object_ids'] ) && is_array( $a ) && isset( $a['object_ids'] ) ) {
        $on = array(); foreach ( (array) $a['object_ids'] as $oid ) { foreach ( isset( $GLOBALS['kit_terms'][ (int) $oid ][ $tax ] ) ? (array) $GLOBALS['kit_terms'][ (int) $oid ][ $tax ] : array() as $tid ) { $on[ (int) $tid ] = true; } }
        $r = array_values( array_filter( $r, function ( $t ) use ( $on ) { return isset( $on[ (int) $t->term_id ] ); } ) );
    }
    // And a key = value meta_query on term meta, under the same opt-in.
    if ( ! empty( $GLOBALS['kit_object_ids'] ) && is_array( $a ) && ! empty( $a['meta_query'] ) ) {
        foreach ( (array) $a['meta_query'] as $mq ) {
            if ( ! is_array( $mq ) || ! isset( $mq['key'] ) ) { continue; }
            $r = array_values( array_filter( $r, function ( $t ) use ( $mq ) { return isset( $mq['value'] ) && (string) get_term_meta( $t->term_id, $mq['key'], true ) === (string) $mq['value']; } ) );
        }
    }
    if ( is_array( $a ) && isset( $a['fields'] ) && 'ids' === $a['fields'] ) { return wp_list_pluck( $r, 'term_id' ); }
    return $r;
}
function get_term( $id, $tax = '' ) {
    foreach ( array( 'uc_event_category', 'uc_organizer', 'uc_series', 'uc_venue', (string) $tax ) as $t ) {
        foreach ( kit_fake_terms( $t ) as $term ) { if ( (int) $term->term_id === (int) $id && ( '' === $tax || $t === $tax ) ) { return $term; } }
    }
    return null;
}
function get_term_by( $f, $v, $tax = '' ) { foreach ( kit_fake_terms( $tax ) as $t ) { if ( ( 'slug' === $f && $t->slug === $v ) || ( 'id' === $f && (int) $t->term_id === (int) $v ) ) { return $t; } } return false; }
function term_exists( $t, $tax = '' ) { return get_term( $t, $tax ) ? array( 'term_id' => (int) $t ) : null; }
function wp_get_post_terms( $id, $tax = '', $a = array() ) {
    $ids = isset( $GLOBALS['kit_terms'][ (int) $id ][ $tax ] ) ? $GLOBALS['kit_terms'][ (int) $id ][ $tax ] : array();
    if ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) { return $ids; }
    $out = array(); foreach ( $ids as $tid ) { $t = get_term( $tid, $tax ); if ( $t ) { $out[] = $t; } }
    if ( isset( $a['fields'] ) && 'names' === $a['fields'] ) { return wp_list_pluck( $out, 'name' ); }
    return $out;
}
function wp_get_object_terms( $id, $tax, $a = array() ) {
    // kit_object_ids (3.143.1): every id and every taxonomy, with object_id, opt-in.
    if ( ! empty( $GLOBALS['kit_object_ids'] ) && is_array( $id ) ) {
        $out = array();
        foreach ( $id as $oid ) { foreach ( (array) $tax as $tx ) { foreach ( wp_get_post_terms( $oid, $tx ) as $t ) { $c = clone $t; $c->object_id = (int) $oid; $c->taxonomy = $tx; $out[] = $c; } } }
        return $out;
    }
    return wp_get_post_terms( is_array( $id ) ? reset( $id ) : $id, is_array( $tax ) ? reset( $tax ) : $tax, $a ); }
function get_the_terms( $id, $tax ) { $t = wp_get_post_terms( $id, $tax ); return $t ? $t : false; }
function wp_set_object_terms( $id, $terms, $tax, $append = false ) { $GLOBALS['kit_terms'][ (int) $id ][ $tax ] = array_values( array_map( 'intval', (array) $terms ) ); return $GLOBALS['kit_terms'][ (int) $id ][ $tax ]; }
function wp_set_post_terms( $id, $terms, $tax, $append = false ) { return wp_set_object_terms( $id, $terms, $tax, $append ); }
/* Real behaviour, not null (3.107.0): sfaf_help() builds its panel id with it,
   and an empty id left every help panel open on the captured pages. */
function sanitize_html_class( $c, $f = '' ) { $s = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $c ); return '' === $s ? (string) $f : $s; }
function has_term( $term, $tax = '', $post = null ) {
    $id = is_object( $post ) ? $post->ID : (int) $post;
    return in_array( (int) $term, isset( $GLOBALS['kit_terms'][ $id ][ $tax ] ) ? $GLOBALS['kit_terms'][ $id ][ $tax ] : array(), true );
}
function get_term_link( $t, $tax = '' ) { return 'https://resources.sfaf.org/term/' . ( is_object( $t ) ? $t->slug : $t ) . '/'; }

/* ---- Everything else the renderers and the save call, answering null. ---- */
foreach ( array(
    'status_header', 'language_attributes', 'bloginfo', 'wp_print_styles', 'wp_print_head_scripts',
    'wp_print_footer_scripts', 'wp_enqueue_media', 'wp_enqueue_editor',
    'sanitize_hex_color', 'wp_logout_url', 'wp_print_media_templates', 'submit_button', 'rest_url', 'settings_fields',
    'get_the_date', 'get_post_time',
    '_prime_post_caches', 'wp_nonce_url',
    'wp_reset_postdata',
) as $kit_fn ) {
    if ( ! function_exists( $kit_fn ) ) { eval( 'function ' . $kit_fn . '( ...$a ) { return null; }' ); }
}

require $GLOBALS['kit_root'] . '/sfaf-calendar.php';

/** A private method, called. */
function kit_call( $class, $method, $obj = null, $args = array() ) {
    $m = new ReflectionMethod( $class, $method );
    $m->setAccessible( true );
    return $m->invokeArgs( $obj, $args );
}
