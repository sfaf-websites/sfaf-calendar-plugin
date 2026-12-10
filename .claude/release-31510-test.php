<?php
/**
 * 3.151.0: KEEP MY PLACE, AND NEW REPLIES.
 *
 *     php .claude/release-31510-test.php
 *
 * The real SFAF_Portal and SFAF_Text_Inbox on wp-kit.php and
 * text-inbox-kit.php.
 *
 *   P  The place: each list is remembered per person as it is drawn (only
 *      its own arguments, never an array); a redirect to it after an action
 *      goes back there, what the redirect says winning, a different view
 *      leaving the page number behind, the RSVP page's only for its own
 *      event; it lands on the row acted on; Back links go there too; every
 *      list row carries the id they land on; page numbers keep "missing";
 *      the bulk category's name no longer rides on the category filter's
 *      key; My events or All events keeps the dates, and is remembered per
 *      person; a page past the end is the last page.
 *   K  The in-page searches are kept across a post.
 *   R  New replies: counted per person on events they may edit, newest reply
 *      first, a past event dropping off 14 days after it ends (its end date
 *      when it has one), on the sidebar, the rows and the tab alike; the tab
 *      and its renderer; Mark as read per event and for all, only on events
 *      the person may edit, only their own mark; opening the RSVP page marks
 *      nothing; the red badge is its own link, to the tab.
 *   D  The documents say so.
 *
 * Browser: release-31510-live.php. PLANTs in plant-31510.php.
 */

require __DIR__ . '/wp-kit.php';
require __DIR__ . '/text-inbox-kit.php';
if ( ! function_exists( 'wpautop' ) ) { function wpautop( $s ) { return $s; } }

$fails = array();
$ran   = 0;
function rt( $label, $ok ) { global $fails, $ran; $ran++; if ( ! $ok ) { $fails[] = $label; } }
function rt_cap( $fn ) {
    $d = ob_get_level();
    ob_start();
    try { $fn(); } catch ( Throwable $t ) { while ( ob_get_level() > $d ) { ob_end_clean(); } return 'THREW ' . $t->getMessage() . ' at ' . basename( $t->getFile() ) . ':' . $t->getLine(); }
    $h = '';
    while ( ob_get_level() > $d ) { $h = ob_get_clean() . $h; }
    return $h;
}
function rt_x( $html ) {
    $doc = new DOMDocument();
    libxml_use_internal_errors( true );
    $doc->loadHTML( '<?xml encoding="utf-8"?>' . $html );
    libxml_clear_errors();
    return new DOMXPath( $doc );
}
function rt_text( $n ) { return trim( preg_replace( '/\s+/', ' ', $n ? $n->textContent : '' ) ); }
function rt_q( $url ) { $q = array(); parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $q ); return $q; }
$root   = dirname( __DIR__ );
$pt     = file_get_contents( $root . '/includes/class-sfaf-portal.php' );
$new    = function () { return ( new ReflectionClass( 'SFAF_Portal' ) )->newInstanceWithoutConstructor(); };
$portal = $new();
$GLOBALS['kit_redirect_throws'] = true;
$go = function ( $path, $args = array(), $anchor = '' ) use ( $portal ) {
    try { kit_call( 'SFAF_Portal', 'redirect', $portal, array( $path, $args, $anchor ) ); }
    catch ( KitRedirect $r ) { return $r->getMessage(); }
    catch ( Throwable $t ) { return 'THREW ' . $t->getMessage(); }
    return '';
};
$post = function ( $action, $fields ) use ( $new ) {
    $p = $new();
    $_GET  = array();
    $_POST = array_merge( array( 'uc_action' => $action, 'uc_nonce' => 'nonce' ), $fields );
    try { kit_call( 'SFAF_Portal', 'dispatch_post', $p, array( $action ) ); }
    catch ( KitRedirect $r ) { return $r->getMessage(); }
    catch ( Throwable $t ) { return 'THREW ' . $t->getMessage(); }
    return '';
};
$remember = function ( $screen, $get ) use ( $portal ) {
    $_GET = $get;
    kit_call( 'SFAF_Portal', 'remember_place', $portal, array( wp_get_current_user(), $screen ) );
    $_GET = array();
};

/* =====================================================================
 * P. The place
 * =================================================================== */
$remember( 'events', array( 'view' => 'archived', 's' => 'coffee', 'org' => '12', 'orderby' => 'title', 'order' => 'asc', 'paged' => '3', 'missing' => 'image', 'msg' => 'trashed', 'nope' => 'x', 'cat' => array( 1 ) ) );
$place = kit_call( 'SFAF_Portal', 'place', $portal, array( 'events' ) );
rt( 'P: the list is remembered as drawn: ' . json_encode( $place ), array( 'view' => 'archived', 's' => 'coffee', 'org' => '12', 'orderby' => 'title', 'order' => 'asc', 'paged' => '3', 'missing' => 'image' ) === $place );
rt( 'P: never its message, an unknown argument or an array', ! isset( $place['msg'] ) && ! isset( $place['nope'] ) && ! isset( $place['cat'] ) );
rt( 'P: per person', array() === ( function () use ( $portal ) { $GLOBALS['kit_user_id'] = 8; $p = kit_call( 'SFAF_Portal', 'place', $portal, array( 'events' ) ); $GLOBALS['kit_user_id'] = 1; return $p; } )() );
rt( 'P: kept in the person\'s own meta', isset( $GLOBALS['kit_place_meta'][1]['_uc_list_place']['events'] ) && false !== strpos( $pt, "const PLACE_META = '_uc_list_place';" ) );

$u = $go( 'events', array( 'msg' => 'trashed' ), 'uc-event-42' );
$q = rt_q( $u );
rt( 'P: an action returns to the place: ' . $u, 'archived' === $q['view'] && 'coffee' === $q['s'] && '12' === $q['org'] && 'title' === $q['orderby'] && 'asc' === $q['order'] && '3' === $q['paged'] && 'image' === $q['missing'] && 'trashed' === $q['msg'] );
rt( 'P: on the row acted on', '#uc-event-42' === substr( $u, -12 ) );
$q = rt_q( $go( 'events', array( 'view' => 'deleted', 'msg' => 'x' ) ) );
rt( 'P: what the redirect says wins, and another view leaves the page behind: ' . json_encode( $q ), 'deleted' === $q['view'] && ! isset( $q['paged'] ) && 'coffee' === $q['s'] );
$q = rt_q( $go( 'events', array( 'view' => 'archived', 'msg' => 'x' ) ) );
rt( 'P: the same view keeps its page', '3' === $q['paged'] );
$u = $go( 'events/edit/42', array( 'msg' => 'saved' ) );
rt( 'P: an event\'s own screen is not a list: ' . $u, array( 'msg' => 'saved' ) === rt_q( $u ) );
$u = $go( 'events' );
rt( 'P: a bare redirect to the list is the place too', 'archived' === rt_q( $u )['view'] );

$remember( 'rsvps', array( 'event_id' => '900', 's' => 'ana', 'orphans' => '1' ) );
$q = rt_q( $go( 'rsvps', array( 'event_id' => 900, 'msg' => 'removed' ) ) );
rt( 'P: the RSVP page keeps its search, for its own event: ' . json_encode( $q ), 'ana' === $q['s'] && '1' === $q['orphans'] );
$q = rt_q( $go( 'rsvps', array( 'event_id' => 901, 'msg' => 'removed' ) ) );
rt( 'P: and never another event\'s', ! isset( $q['s'] ) && ! isset( $q['orphans'] ) );
$remember( 'pending', array( 'kind' => 'community', 'orderby' => 'date', 'view' => 'rejected' ) );
$q = rt_q( $go( 'pending', array( 'msg' => 'approved' ) ) );
rt( 'P: Pending keeps its kind, sort and tab', 'community' === $q['kind'] && 'rejected' === $q['view'] );
$remember( 'media', array( 'tag' => '5', 'q' => 'banner', 'active' => '1', 'paged' => '2' ) );
$q = rt_q( $go( 'media', array( 'msg' => 'tagged' ) ) );
rt( 'P: Images keeps its series, search, active and page', '5' === $q['tag'] && 'banner' === $q['q'] && '1' === $q['active'] && '2' === $q['paged'] );
$remember( 'series', array( 'tab' => 'past', 'q' => 'yoga' ) );
$q = rt_q( $go( 'series', array( 'msg' => 'saved' ) ) );
rt( 'P: Series keeps its tab and search', 'past' === $q['tab'] && 'yoga' === $q['q'] );
$remember( 'events', array() );
rt( 'P: drawing the list plain is the place again', array() === kit_call( 'SFAF_Portal', 'place', $portal, array( 'events' ) ) );

$remember( 'events', array( 'view' => 'all', 's' => 'x' ) );
$b = kit_call( 'SFAF_Portal', 'place_url', $portal, array( 'events', 77 ) );
rt( 'P: Back is the place, on the event: ' . $b, 'all' === rt_q( $b )['view'] && '#uc-event-77' === substr( $b, -12 ) );
$b = kit_call( 'SFAF_Portal', 'place_url', $portal, array( 'events', 77, array( 'view' => 'deleted' ) ) );
rt( 'P: a deleted event\'s Back is its tab', 'deleted' === rt_q( $b )['view'] );
rt( 'P: Edit event\'s Back, the scope dialog\'s, the RSVP page\'s and a deleted event\'s go there',
    1 === substr_count( $pt, '<a href="<?php echo esc_url( $this->place_url( \'events\', (int) $event_id ) ); ?>" class="uc-btn uc-back-btn">' )
    && 1 === substr_count( $pt, 'data-uc-scope-back="<?php echo esc_url( $this->place_url( \'events\', (int) $event_id ) ); ?>"' )
    && 1 === substr_count( $pt, '<a href="<?php echo esc_url( $this->place_url( \'events\', (int) $event_id ) ); ?>" class="uc-btn">&larr; Events</a>' )
    && 1 === substr_count( $pt, '$this->place_url( \'events\', $id, array( \'view\' => \'deleted\' ) )' ) );
rt( 'P: a series\' Back too', 1 === substr_count( $pt, '<a href="<?php echo esc_url( $this->place_url( \'series\' ) ); ?>" class="uc-btn">&larr; Back</a>' ) );
rt( 'P: the router remembers a list on each GET, never an event\'s own screen', (bool) preg_match( "/if \\( ! isset\\( \\\$segments\\[1\\] \\) && isset\\( \\\$_SERVER\\['REQUEST_METHOD'\\] \\) && 'GET' === \\\$_SERVER\\['REQUEST_METHOD'\\] \\) \\{\\s*\\\$this->remember_place\\( \\\$user, \\\$page \\);/", $pt ) );
rt( 'P: every redirect goes through the place', false !== strpos( $pt, "        \$args = \$this->with_place( (string) \$path, (array) \$args );\n        \$url  = \$this->url( \$path );" ) );

// The bulk actions land on the first ticked event; the category name has its own key.
rt( 'P: a bulk category change lands on the first ticked event, its name as cat_name', false !== strpos( $pt, "'cat_name' => \$bulk_term ? \$bulk_term->name : '',\n                ), 'uc-event-' . (int) reset( \$wanted ) );" ) );
rt( 'P: bulk publish and bulk team too', false !== strpos( $pt, ") + \$held_arg, \$wanted ? 'uc-event-' . (int) reset( \$wanted ) : '' );" ) && false !== strpos( $pt, "'refused' => \$refused ), \$wanted ? 'uc-event-' . (int) reset( \$wanted ) : '' );" ) );
$_GET = array( 'msg' => 'bulk_cat_done', 'did' => '2', 'refused' => '0', 'cat_name' => 'Wellness', 'cat' => '14' );
$fl = rt_cap( function () use ( $portal ) { kit_call( 'SFAF_Portal', 'flash', $portal, array() ); } );
$_GET = array();
rt( 'P: the message names the category from cat_name: ' . strip_tags( $fl ), false !== strpos( $fl, 'Wellness' ) && false === strpos( $fl, '14' ) );

// Rows the place lands on.
$db = ri_fresh();
$x = rt_x( rt_cap( function () use ( $portal ) { kit_call( 'SFAF_Portal', 'events_table', $portal, array( array( 900, 901 ), wp_get_current_user() ) ); } ) );
rt( 'P: each Events row is its event\'s anchor', 1 === $x->query( '//tr[@id="uc-event-900"]' )->length && 1 === $x->query( '//tr[@id="uc-event-901"]' )->length );
rt( 'P: the read-only All events table and the Deleted tab\'s rows too', 2 === substr_count( $pt, '<tr id="uc-event-<?php echo (int) $id; ?>">' ) && 1 === substr_count( $pt, '<tr id="uc-event-<?php echo (int) $id; ?>" data-uc-deleted-row=' ) );
$css = file_get_contents( $root . '/public/css/portal.css' );
rt( 'P: a row landed on clears the sticky bar', false !== strpos( $css, '.uc-portal [id^="uc-event-"] { scroll-margin-top: 88px; }' ) );

// Page numbers keep "missing".
$pg = rt_cap( function () use ( $portal ) { kit_call( 'SFAF_Portal', 'events_pagination', $portal, array( 1, 3, 60, array( 'orderby' => 'date', 'order' => 'asc' ), array( 's' => '', 'cat' => 0, 'status' => '', 'from' => '', 'to' => '', 'view' => 'upcoming', 'scope' => 'all', 'missing' => 'image' ) ) ); } );
$links = array(); foreach ( rt_x( $pg )->query( '//a[@href]' ) as $a ) { $links[] = $a->getAttribute( 'href' ); }
rt( 'P: page numbers keep the events missing something: ' . json_encode( $links ), $links && count( $links ) === count( array_filter( $links, function ( $l ) { return false !== strpos( $l, 'missing=image' ); } ) ) );
rt( 'P: page two of a list missing something is still that list', false !== strpos( $pt, "\$filters['missing'] = \$missing;" ) );
rt( 'P: a page past the end is the last one, on Events and Images', false !== strpos( $pt, "        if ( \$paged > \$pages ) {\n            \$paged = \$pages;" ) && false !== strpos( $pt, "if ( \$paged > 1 && \$paged > (int) \$found['pages'] && (int) \$found['pages'] > 0 ) {" ) );
rt( 'P: My events or All events keeps the dates', (bool) preg_match( "/render_scope_toggle\\( \\\$scope, 'events', array\\([^;]*'from'    => \\\$filters\\['from'\\],\\s*'to'      => \\\$filters\\['to'\\],/s", $pt ) );

// The scope, remembered per person.
$scope = function ( $get, $uid = 1 ) use ( $portal ) { $GLOBALS['kit_user_id'] = $uid; $_GET = $get; $s = kit_call( 'SFAF_Portal', 'scope_choice', $portal, array() ); $_GET = array(); $GLOBALS['kit_user_id'] = 1; return $s; };
rt( 'P: My events first, as before', 'mine' === $scope( array() ) );
rt( 'P: All events chosen', 'all' === $scope( array( 'scope' => 'all' ) ) );
rt( 'P: is where the next visit opens', 'all' === $scope( array() ) );
rt( 'P: for that person only', 'mine' === $scope( array(), 8 ) );
rt( 'P: My events chosen again is remembered too', 'mine' === $scope( array( 'scope' => 'mine' ) ) && 'mine' === $scope( array() ) );
rt( 'P: nothing else is a scope', 'mine' === $scope( array( 'scope' => 'everything' ) ) && 'mine' === $scope( array() ) );
rt( 'P: kept as the person\'s own meta, never a role', false !== strpos( $pt, "const SCOPE_META = '_uc_events_scope';" ) && isset( $GLOBALS['kit_place_meta'][1]['_uc_events_scope'] ) );

/* =====================================================================
 * K. The searches that live in the page
 * =================================================================== */
$js = file_get_contents( $root . '/public/js/portal.js' );
rt( 'K: kept on a post and put back once, in this tab', false !== strpos( $js, 'function initKeptSearches()' ) && false !== strpos( $js, "window.sessionStorage.removeItem(key);" ) && false !== strpos( $js, "run('keptSearches', initKeptSearches);" ) );
rt( 'K: on Users & Teams, a series\' list and the RSVP page', false !== strpos( $pt, 'data-uc-user-filter data-uc-keep-search' ) && false !== strpos( $pt, 'data-uc-filter data-uc-keep-search' ) && false !== strpos( $pt, 'data-uc-rsvp-filter data-uc-keep-search' ) );

/* =====================================================================
 * R. New replies
 * =================================================================== */
$P  = '+14155550101';
$in = function ( $from, $body ) { return SFAF_Texts::answer( $from, $body ); };
$day = function ( $n ) { return date( 'Y-m-d', strtotime( $n . ' days' ) ); };
$db = ri_fresh();
$GLOBALS['kit_place_meta'] = array();
update_post_meta( 900, '_uc_event_date', $day( 10 ) );
update_post_meta( 901, '_uc_event_date', $day( -13 ) );
SFAF_Texts::send_update( 900, 'Doors open at 9:45', 7 );
SFAF_Texts::send_confirmation( $db->rsvps[2] );
$in( $P, 'Is there parking?' );
$in( $P, 'Thanks' );
$in( '+14155550103', 'Hola' );
$me = wp_get_current_user();
$rows = kit_call( 'SFAF_Portal', 'reply_events', $new(), array( $me ) );
rt( 'R: newest reply first, each with its count: ' . json_encode( $rows ), 2 === count( $rows ) && 901 === $rows[0]['id'] && 1 === $rows[0]['n'] && 900 === $rows[1]['id'] && 2 === $rows[1]['n'] && $rows[0]['last'] > $rows[1]['last'] && '' !== $rows[0]['at'] );
$in( $P, 'One more' );
$rows = kit_call( 'SFAF_Portal', 'reply_events', $new(), array( $me ) );
rt( 'R: a later reply moves its event up', 900 === $rows[0]['id'] && 3 === $rows[0]['n'] );
$count = function ( $u, $e = 0 ) use ( $new ) { return kit_call( 'SFAF_Portal', 'new_reply_count', $new(), array( $u, $e ) ); };
rt( 'R: 13 days after, it still counts', 4 === $count( $me ) );
update_post_meta( 901, '_uc_event_date', $day( -15 ) );
rt( 'R: 15 days after, it does not, anywhere: sidebar, row, list', 3 === $count( $me ) && 0 === $count( $me, 901 ) && 1 === count( kit_call( 'SFAF_Portal', 'reply_events', $new(), array( $me ) ) ) );
update_post_meta( 901, '_uc_end_date', $day( -14 ) );
rt( 'R: counted from the last day of an event that runs several', 4 === $count( $me ) );
update_post_meta( 901, '_uc_end_date', $day( -15 ) );
rt( 'R: and stops the day after that', 3 === $count( $me ) );
update_post_meta( 901, '_uc_end_date', '' );
update_post_meta( 901, '_uc_event_date', '' );
rt( 'R: an event with no date counts', 4 === $count( $me ) );
update_post_meta( 901, '_uc_event_date', $day( -15 ) );
$rp = rt_cap( function () use ( $new, $me ) { kit_call( 'SFAF_Portal', 'render_text_replies', $new(), array( $me, 901 ) ); } );
rt( 'R: its replies stay on its RSVP page, still new', 1 === rt_x( $rp )->query( '//li[@data-uc-reply-new]' )->length );
update_post_meta( 901, '_uc_event_date', $day( -3 ) );
$GLOBALS['kit_posts'][901]->post_status = 'trash';
rt( 'R: an event in the trash does not count', 3 === $count( $me ) );
$GLOBALS['kit_posts'][901]->post_status = 'publish';
$nobody = new WP_User(); $nobody->ID = 7;
$GLOBALS['kit_refused'] = array( 7 ); $GLOBALS['kit_cannot'] = array( 'manage_options' );
rt( 'R: nothing on events the person may not edit', 0 === $count( $nobody ) && array() === kit_call( 'SFAF_Portal', 'reply_events', $new(), array( $nobody ) ) );
$GLOBALS['kit_refused'] = array(); $GLOBALS['kit_cannot'] = array();

// Opening the RSVP page marks nothing.
$u0 = SFAF_Text_Inbox::unseen( 1 );
$rp = rt_cap( function () use ( $new, $me ) { kit_call( 'SFAF_Portal', 'render_text_replies', $new(), array( $me, 900 ) ); } );
$x  = rt_x( $rp );
rt( 'R: opening the RSVP page marks nothing read', $u0 === SFAF_Text_Inbox::unseen( 1 ) && 3 === $x->query( '//li[@data-uc-reply-new]' )->length );
$f = $x->query( '//form[@data-uc-replies-read]' )->item( 0 );
rt( 'R: Replies offers Mark as read', $f && 'post' === $f->getAttribute( 'method' )
    && 1 === $x->query( './/input[@name="uc_action" and @value="replies_read"]', $f )->length
    && 1 === $x->query( './/input[@name="event_id" and @value="900"]', $f )->length
    && 1 === $x->query( './/input[@name="back" and @value="rsvps"]', $f )->length
    && 1 === $x->query( './/input[@name="uc_nonce"]', $f )->length
    && 'Mark as read' === rt_text( $x->query( './/button[@type="submit"]', $f )->item( 0 ) ) );
rt( 'R: in the Replies section', $f && $x->query( 'ancestor::details[@id="uc-replies"]', $f )->length );

// The tab and its count.
$_GET = array();
$tabs = rt_cap( function () use ( $new ) { kit_call( 'SFAF_Portal', 'view_tabs', $new(), array( 'upcoming', array( 's' => '', 'cat' => 0, 'status' => '', 'from' => '', 'to' => '', 'scope' => 'mine' ), array( 'orderby' => 'date', 'order' => 'asc' ) ) ); } );
$x = rt_x( $tabs );
$t = $x->query( '//a[@data-uc-replies-tab]' )->item( 0 );
rt( 'R: a New replies tab, with its count: ' . rt_text( $t ), $t && 'New replies (4)' === rt_text( $t ) && 'replies' === rt_q( $t->getAttribute( 'href' ) )['view'] );
rt( 'R: the last tab', $t && 'New replies (4)' === rt_text( $x->query( '//a[contains(@class,"uc-view-tab")][last()]' )->item( 0 ) ) );

$list = rt_cap( function () use ( $new, $me ) { kit_call( 'SFAF_Portal', 'render_reply_events', $new(), array( $me, 'replies', array( 's' => '', 'cat' => 0, 'status' => '', 'from' => '', 'to' => '', 'scope' => 'mine' ), array( 'orderby' => 'date', 'order' => 'asc' ) ) ); } );
$x = rt_x( $list );
$r = array(); foreach ( $x->query( '//tr[@data-uc-reply-row]' ) as $tr ) { $r[] = (int) $tr->getAttribute( 'data-uc-reply-row' ); }
rt( 'R: the tab lists each event, newest reply first: ' . json_encode( $r ), array( 900, 901 ) === $r );
rt( 'R: the heading counts them: ' . rt_text( $x->query( '//*[@data-uc-reply-events]//h2' )->item( 0 ) ), '4 new replies on 2 events' === rt_text( $x->query( '//*[@data-uc-reply-events]//h2' )->item( 0 ) ) );
$a = $x->query( '//tr[@data-uc-reply-row="900"]//a[contains(@class,"uc-tlink")]' )->item( 0 );
rt( 'R: each opens its event\'s Replies', $a && false !== strpos( $a->getAttribute( 'href' ), 'event_id=900' ) && false !== strpos( $a->getAttribute( 'href' ), 'replies=1' ) && '#uc-replies' === substr( $a->getAttribute( 'href' ), -11 ) );
rt( 'R: with its count', '3 new replies' === rt_text( $x->query( '//tr[@data-uc-reply-row="900"]//a[contains(@class,"uc-reply-badge")]' )->item( 0 ) ) );
rt( 'R: and its row is the event\'s anchor', 1 === $x->query( '//tr[@id="uc-event-900" and @data-uc-reply-row]' )->length );
$rf = $x->query( '//tr[@data-uc-reply-row="901"]//form' )->item( 0 );
rt( 'R: Mark as read on each row', $rf && 1 === $x->query( './/input[@name="event_id" and @value="901"]', $rf )->length && 1 === $x->query( './/input[@name="uc_action" and @value="replies_read"]', $rf )->length && 'Mark as read' === rt_text( $x->query( './/button', $rf )->item( 0 ) ) );
$all = $x->query( '//form[@data-uc-replies-read-all]' )->item( 0 );
rt( 'R: Mark all as read, in the card head', $all && $x->query( 'ancestor::div[contains(@class,"uc-card-head")]', $all )->length && 1 === $x->query( './/input[@name="event_id" and @value="all"]', $all )->length && 'Mark all as read' === rt_text( $x->query( './/button', $all )->item( 0 ) ) );
rt( 'R: each button a standard one', 3 === $x->query( '//form//button[contains(concat(" ",@class," ")," uc-btn ") and contains(concat(" ",@class," ")," uc-btn-sm ")]' )->length );
rt( 'R: the tab is its own renderer, as Deleted is', false !== strpos( $pt, "        if ( 'replies' === \$view ) {\n            \$this->render_reply_events( \$user, \$view, \$filters, \$sort );\n            return;\n        }" ) );

// Mark as read, one event.
$u = $post( 'replies_read', array( 'event_id' => '901' ) );
rt( 'R: Mark as read on the tab returns to it: ' . $u, 'replies' === rt_q( $u )['view'] && 'replies_read' === rt_q( $u )['msg'] );
rt( 'R: and that event is read, the others not', array( 900 => 3 ) === SFAF_Text_Inbox::unseen( 1 ) );
$lee = new WP_User(); $lee->ID = 8;
rt( 'R: by this person only', 4 === $count( $lee ) );
$in( '+14155550103', 'Otra' );
rt( 'R: a later reply is new again', 1 === $count( $me, 901 ) );
$u = $post( 'replies_read', array( 'event_id' => '901', 'back' => 'rsvps' ) );
rt( 'R: on the RSVP page it returns to its Replies: ' . $u, '901' === rt_q( $u )['event_id'] && '1' === rt_q( $u )['replies'] && '#uc-replies' === substr( $u, -11 ) && 0 === $count( $me, 901 ) );
$GLOBALS['kit_user_id'] = 7; $GLOBALS['kit_refused'] = array( 7 ); $GLOBALS['kit_cannot'] = array( 'manage_options' );
$u7 = SFAF_Text_Inbox::unseen( 7 );
$u  = $post( 'replies_read', array( 'event_id' => '900' ) );
rt( 'R: never on an event the person may not edit: ' . $u, 0 === strpos( $u, 'THREW wp_die' ) && $u7 === SFAF_Text_Inbox::unseen( 7 ) );
$post( 'replies_read', array( 'event_id' => 'all' ) );
rt( 'R: and Mark all as read leaves those alone', $u7 === SFAF_Text_Inbox::unseen( 7 ) );
$GLOBALS['kit_user_id'] = 1; $GLOBALS['kit_refused'] = array(); $GLOBALS['kit_cannot'] = array();
$GLOBALS['kit_nonce_bad'] = true;
$stale = rt_cap( function () use ( $post ) { $post( 'replies_read', array( 'event_id' => 'all' ) ); } );
$GLOBALS['kit_nonce_bad'] = false;
rt( 'R: a stale form marks nothing, and asks to sign in', array( 900 => 3 ) === SFAF_Text_Inbox::unseen( 1 ) && false !== strpos( $stale, 'data-uc-session-ended' ) );
$u = $post( 'replies_read', array( 'event_id' => 'all' ) );
rt( 'R: Mark all as read: ' . $u, array() === SFAF_Text_Inbox::unseen( 1 ) && 'replies_all_read' === rt_q( $u )['msg'] && 'replies' === rt_q( $u )['view'] );
rt( 'R: by this person only', 5 === $count( $lee ) );
$list = rt_cap( function () use ( $new, $me ) { kit_call( 'SFAF_Portal', 'render_reply_events', $new(), array( $me, 'replies', array( 's' => '', 'cat' => 0, 'status' => '', 'from' => '', 'to' => '', 'scope' => 'mine' ), array( 'orderby' => 'date', 'order' => 'asc' ) ) ); } );
$x = rt_x( $list );
rt( 'R: then nothing waiting', 0 === $x->query( '//tr' )->length && 0 === $x->query( '//form' )->length && 'No new replies' === rt_text( $x->query( '//h2' )->item( 0 ) ) );
$rp = rt_cap( function () use ( $new, $me ) { kit_call( 'SFAF_Portal', 'render_text_replies', $new(), array( $me, 900 ) ); } );
rt( 'R: and no Mark as read with nothing new', 0 === rt_x( $rp )->query( '//form[@data-uc-replies-read]' )->length );
$_GET = array( 'msg' => 'replies_read' );
rt( 'R: said', false !== strpos( rt_cap( function () use ( $new ) { kit_call( 'SFAF_Portal', 'flash', $new(), array() ); } ), 'Marked as read.' ) );
$_GET = array( 'msg' => 'replies_all_read' );
rt( 'R: said, for all', false !== strpos( rt_cap( function () use ( $new ) { kit_call( 'SFAF_Portal', 'flash', $new(), array() ); } ), 'Every reply marked as read.' ) );
$_GET = array();

// The sidebar's red badge.
$in( $P, 'Still there?' );
$side = rt_cap( function () use ( $new, $me ) { kit_call( 'SFAF_Portal', 'chrome_open', $new(), array( $me, 'dashboard', false ) ); } );
$x    = rt_x( $side );
$b    = $x->query( '//nav//a[@data-uc-replies-badge]' )->item( 0 );
rt( 'R: the red badge is a link to New replies: ' . ( $b ? $b->getAttribute( 'href' ) : '' ), $b && 'replies' === rt_q( $b->getAttribute( 'href' ) )['view'] && false !== strpos( $b->getAttribute( 'href' ), '/caladmin/events' ) && '1 new reply' === rt_text( $b ) );
rt( 'R: beside Events, never inside it', $b && 0 === $x->query( 'ancestor::a', $b )->length && 1 === $x->query( 'preceding-sibling::a[contains(@class,"uc-nav-item") and contains(@href,"/caladmin/events")]', $b )->length && 1 === $x->query( 'parent::div[contains(@class,"uc-nav-row")]', $b )->length );
// In the markup as sent: a parser splits a nested link, so the tree alone cannot show one.
$bi = strpos( $side, 'uc-nav-item-badged' ); $bl = strpos( $side, 'uc-nav-badge-link' );
rt( 'R: the item\'s link closes before the badge\'s opens', false !== $bi && false !== $bl && false !== ( $c = strpos( $side, '</a>', $bi ) ) && $c < $bl );
rt( 'R: one on the sidebar', 1 === $x->query( '//nav//*[@data-uc-replies-badge]' )->length );
rt( 'R: the row keeps the sidebar\'s stagger', $b && false !== strpos( $x->query( 'parent::div', $b )->item( 0 )->getAttribute( 'style' ), '--uc-nav-i:' ) );
rt( 'R: placed over the item, its focus ring teal, animated with it and still for reduced motion',
    false !== strpos( $css, '.uc-portal .uc-nav-badge-link { position: absolute;' )
    && false !== strpos( $css, '.uc-portal a.uc-reply-badge.uc-nav-badge-link:focus-visible { outline: 2px solid var(--sfaf-teal);' )
    && false !== strpos( $css, ".uc-anim-nav .uc-nav-item,\n.uc-anim-nav .uc-nav-badge-link {" )
    && false !== strpos( $css, "    .uc-anim-nav .uc-nav-item,\n    .uc-anim-nav .uc-nav-badge-link," ) );
SFAF_Text_Inbox::mark_seen( 1, 900, 1000000 );
$x = rt_x( rt_cap( function () use ( $new, $me ) { kit_call( 'SFAF_Portal', 'chrome_open', $new(), array( $me, 'dashboard', false ) ); } ) );
rt( 'R: none with nothing new, and Events is a plain item again', 0 === $x->query( '//*[@data-uc-replies-badge]' )->length && 0 === $x->query( '//div[contains(@class,"uc-nav-row")]' )->length );

/* =====================================================================
 * D. The documents
 * =================================================================== */
$project = file_get_contents( $root . '/PROJECT.md' );
$readme  = file_get_contents( $root . '/readme.txt' );
rt( 'D: PROJECT.md describes it in the body, and no longer as agreed', false !== strpos( $project, 'Keep my place (3.151.0)' ) && false !== strpos( $project, 'New replies (3.151.0)' ) && false === strpos( $project, '### 3.151.0' ) );
rt( 'D: readme.txt has its changelog', false !== strpos( $readme, '= 3.151.0 =' ) );

echo "3.151.0: keep my place, new replies\n";
echo str_repeat( '=', 72 ) . "\n";
if ( $fails ) {
    echo count( $fails ) . " of $ran FAILED:\n";
    foreach ( $fails as $f ) { echo "  - $f\n"; }
    exit( 1 );
}
echo "$ran checks passed.\n";
exit( 0 );
