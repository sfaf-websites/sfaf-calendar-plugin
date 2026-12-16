<?php
/**
 * WHO MAY EDIT AN EVENT, AND THE WHITELIST THAT STOPS A ROUTE SLIPPING PAST IT.
 *
 * Two halves, and they answer different questions.
 *
 * PART ONE is behavioural: it exercises the real
 * SFAF_Portal::user_can_edit_event() against every combination of role,
 * organizer and team membership that exists, including the ones that only
 * happen when somebody's access is withdrawn while their team membership stays.
 * The five permission defects in PROJECT.md §5 were all "the check was in the
 * wrong place or absent", and the answer to that is one function everything
 * asks. This proves the function is right.
 *
 * PART TWO is structural, and it is a WHITELIST, in the shape private-events
 * -test.php uses: every route that reads or writes an event or its RSVPs is
 * named here with the gate it is allowed to use, and any route in the source
 * that is not on the list, or that uses a gate the list does not allow, fails.
 * A route added tomorrow is caught by DEFAULT rather than by somebody
 * remembering. Being right today is not the property being protected here.
 *
 *     php .claude/event-access-test.php
 *
 * WHAT IT STUBS. WordPress, and only what the two classes under test call.
 * SFAF_Portal is 10,000 lines of rendering, so part one loads the real
 * SFAF_Teams and re-implements NOTHING: user_can_edit_event() is extracted from
 * the real file and eval'd into a stand-in class, and the test FAILS if that
 * extraction stops matching, so it cannot silently drift into testing a copy.
 */

$root = dirname( __DIR__ );

define( 'ABSPATH', __DIR__ );
date_default_timezone_set( 'America/Los_Angeles' );

$fails = array();

/* ===========================================================================
 * PART ONE: the gate itself.
 * ======================================================================== */

/* ---------------------------------------------------------------------------
 * WordPress, in miniature.
 * ------------------------------------------------------------------------ */
$GLOBALS['users']  = array();   // id => array('caps'=>bool manage_options)
$GLOBALS['meta']   = array();   // "user:id:key" => value
$GLOBALS['posts']  = array();   // id => object
$GLOBALS['pmeta']  = array();   // "post:id:key" => value
$GLOBALS['opt']    = array();

function get_option( $name, $default = false ) {
    return array_key_exists( $name, $GLOBALS['opt'] ) ? $GLOBALS['opt'][ $name ] : $default;
}
function update_option( $name, $value, $autoload = null ) { $GLOBALS['opt'][ $name ] = $value; return true; }
function delete_option( $name ) { unset( $GLOBALS['opt'][ $name ] ); return true; }
function user_can( $user, $cap, ...$args ) {
    $id = is_object( $user ) ? (int) $user->ID : (int) $user;
    return ! empty( $GLOBALS['users'][ $id ]['manage_options'] );
}
function get_user_meta( $id, $key, $single = false ) {
    $k = 'user:' . (int) $id . ':' . $key;
    return array_key_exists( $k, $GLOBALS['meta'] ) ? $GLOBALS['meta'][ $k ] : '';
}
function update_user_meta( $id, $key, $value, $prev = '' ) { $GLOBALS['meta'][ 'user:' . (int) $id . ':' . $key ] = $value; return true; }
function delete_user_meta( $id, $key, $value = '' ) { unset( $GLOBALS['meta'][ 'user:' . (int) $id . ':' . $key ] ); return true; }
function get_userdata( $id ) { return isset( $GLOBALS['users'][ (int) $id ] ) ? (object) array( 'ID' => (int) $id ) : false; }
function get_post( $id = 0 ) {
    $id = is_object( $id ) ? $id->ID : (int) $id;
    return isset( $GLOBALS['posts'][ $id ] ) ? $GLOBALS['posts'][ $id ] : null;
}
function get_post_meta( $id, $key, $single = false ) {
    $k = 'post:' . (int) $id . ':' . $key;
    return array_key_exists( $k, $GLOBALS['pmeta'] ) ? $GLOBALS['pmeta'][ $k ] : '';
}
function update_post_meta( $id, $key, $value, $prev = '' ) { $GLOBALS['pmeta'][ 'post:' . (int) $id . ':' . $key ] = $value; return true; }
function delete_post_meta( $id, $key, $value = '' ) { unset( $GLOBALS['pmeta'][ 'post:' . (int) $id . ':' . $key ] ); return true; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function is_email( $e ) { return (bool) filter_var( (string) $e, FILTER_VALIDATE_EMAIL ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function __return_true() { return true; }
function current_time( $type, $gmt = 0 ) { return date( 'Y-m-d H:i:s' ); }
function wp_list_pluck( $list, $field, $index_key = null ) {
    $out = array();
    foreach ( $list as $row ) { $out[] = is_object( $row ) ? $row->$field : $row[ $field ]; }
    return $out;
}

/** Not exercised in part one; present so the real SFAF_Teams file loads. */
class WP_Query {
    public $posts = array();
    public function __construct( $args = array() ) { $this->posts = isset( $GLOBALS['query_posts'] ) ? $GLOBALS['query_posts'] : array(); }
}
function get_the_title( $id = 0 ) { return 'Event ' . (int) $id; }
function get_post_status( $id = 0 ) { return 'publish'; }

$GLOBALS['tmeta'] = array();   // "term:id:key" => value
$GLOBALS['series_of'] = array(); // event id => series term id
function get_term_meta( $id, $key, $single = false ) { $k = 'term:' . (int) $id . ':' . $key; return array_key_exists( $k, $GLOBALS['tmeta'] ) ? $GLOBALS['tmeta'][ $k ] : ''; }
function update_term_meta( $id, $key, $value ) { $GLOBALS['tmeta'][ 'term:' . (int) $id . ':' . $key ] = $value; return true; }
function delete_term_meta( $id, $key ) { unset( $GLOBALS['tmeta'][ 'term:' . (int) $id . ':' . $key ] ); return true; }
function wp_unslash( $v ) { return $v; }
class SFAF_Series {
    public static function id_for_event( $id ) { return isset( $GLOBALS['series_of'][ (int) $id ] ) ? (int) $GLOBALS['series_of'][ (int) $id ] : 0; }
    public static function all() { return array(); }
    public static function editable_statuses() { return array( 'publish', 'draft', 'pending', 'future' ); }
    public static function events( $id, $args = array() ) { return isset( $GLOBALS['series_events'][ (int) $id ] ) ? $GLOBALS['series_events'][ (int) $id ] : array(); }
}

require_once $root . '/includes/class-sfaf-teams.php';
require_once $root . '/includes/class-sfaf-access.php';

/* ---------------------------------------------------------------------------
 * THE GATE, LIFTED OUT OF THE REAL FILE RATHER THAN COPIED INTO THIS ONE.
 *
 * SFAF_Portal cannot be loaded here: it is ten thousand lines and pulls in most
 * of the plugin. But a hand-written copy of the rule would be a test that keeps
 * passing after the real rule changes, which is the exact failure mode this
 * project keeps writing down. So the three methods that make up the gate are
 * extracted from the source by name and eval'd, and the extraction is asserted:
 * if any of them stops being found, or stops looking like itself, the test fails
 * rather than quietly testing something else.
 * ------------------------------------------------------------------------ */
$portal_src = file_get_contents( $root . '/includes/class-sfaf-portal.php' );

function extract_method( $src, $name ) {
    if ( ! preg_match( '#\n    (?:public |private |protected )?static function ' . preg_quote( $name, '#' ) . '\s*\([^)]*\)\s*\{#', $src, $m, PREG_OFFSET_CAPTURE ) ) {
        return '';
    }
    $start = $m[0][1] + 1;
    $open  = strpos( $src, '{', $start );
    $depth = 0;
    for ( $i = $open, $n = strlen( $src ); $i < $n; $i++ ) {
        if ( '{' === $src[ $i ] ) { $depth++; }
        if ( '}' === $src[ $i ] ) {
            $depth--;
            if ( 0 === $depth ) { return substr( $src, $start, $i - $start + 1 ); }
        }
    }
    return '';
}

$wanted = array( 'get_role', 'user_can_view_all', 'user_can_edit_event', 'is_site_admin', 'roles' );
$bodies = array();
foreach ( $wanted as $w ) {
    $bodies[ $w ] = extract_method( $portal_src, $w );
    if ( '' === $bodies[ $w ] ) {
        $fails[] = "could not extract SFAF_Portal::$w() from the source. This test is now blind.";
    }
}

// The one assertion that proves the extraction is the real rule and not a
// leftover: the gate must actually consult teams.
if ( false === strpos( $bodies['user_can_edit_event'], 'SFAF_Access::names_user' ) ) {
    $fails[] = 'user_can_edit_event() does not consult SFAF_Access (Team and access). Either the model was reverted or the extraction is wrong.';
}

if ( $fails ) {
    echo "FAIL: " . count( $fails ) . "\n";
    foreach ( $fails as $f ) { echo "  . $f\n"; }
    exit( 1 );
}

eval( 'class SFAF_Portal { ' . implode( "\n", $bodies ) . ' }' );

/* ---------------------------------------------------------------------------
 * The world.
 * ------------------------------------------------------------------------ */
function make_user( $id, $role, $wp_admin = false ) {
    $GLOBALS['users'][ $id ] = array( 'manage_options' => $wp_admin );
    if ( '' !== $role ) {
        update_user_meta( $id, '_uc_calendar_role', $role );
    } else {
        delete_user_meta( $id, '_uc_calendar_role' );
    }
}
function make_event( $id, $author ) {
    $GLOBALS['posts'][ $id ] = (object) array( 'ID' => $id, 'post_author' => $author, 'post_type' => 'uc_event' );
}
function make_team( $id, $name, $users ) {
    $t = get_option( 'sfaf_teams', array() );
    $t[ $id ] = array( 'id' => $id, 'name' => $name, 'users' => $users, 'created' => 1, 'updated' => 1 );
    update_option( 'sfaf_teams', $t );
}

const WP_ADMIN    = 1;
const CAL_ADMIN   = 2;
const EDITOR      = 3;
const ORGANIZER   = 4;   // contributor who created event 100
const TEAMMATE    = 5;   // contributor, on team alpha
const OUTSIDER    = 6;   // contributor, on no team
const OTHER_TEAM  = 7;   // contributor, on team beta
const NO_ACCESS   = 8;   // in team alpha, but no calendar record at all
const EDITOR_IN   = 9;   // editor, on team alpha (3.110.1)

make_user( WP_ADMIN,   '',            true );
make_user( CAL_ADMIN,  'admin' );
make_user( EDITOR,     'editor' );
make_user( ORGANIZER,  'contributor' );
make_user( TEAMMATE,   'contributor' );
make_user( OUTSIDER,   'contributor' );
make_user( OTHER_TEAM, 'contributor' );
make_user( NO_ACCESS,  '' );
make_user( EDITOR_IN,  'editor' );

make_team( 'alpha', 'Programa Latino', array( TEAMMATE, NO_ACCESS, EDITOR_IN ) );
make_team( 'beta',  'Syringe Access',  array( OTHER_TEAM ) );

make_event( 100, ORGANIZER );   // team alpha owns it, set below
make_event( 200, ORGANIZER );   // no team at all

SFAF_Teams::set_access_for_event( 100, array( 'alpha' ) );

function may( $uid, $event ) { return SFAF_Portal::user_can_edit_event( $uid, $event ); }

function expect( $label, $got, $want ) {
    global $fails;
    if ( $got !== $want ) {
        $fails[] = sprintf( '%s: got %s, expected %s', $label, $got ? 'true' : 'false', $want ? 'true' : 'false' );
    }
}

echo "The gate\n";

/* --- An event WITH a team. ------------------------------------------------ */
expect( 'WP admin edits a team event',            may( WP_ADMIN, 100 ),    true );
expect( 'calendar admin edits a team event',      may( CAL_ADMIN, 100 ),   true );
/* 3.110.1: A TEAM DECIDES WHICH EVENTS A PERSON HAS. An editor has no event
   they did not create and no team gives them, so an editor outside the team is
   refused, and an editor on it is not. */
expect( 'PLANT B.5: an editor OUTSIDE the team cannot', may( EDITOR, 100 ),  false );
expect( 'an editor ON the team can',              may( EDITOR_IN, 100 ),   true );
expect( 'organizer edits their own',              may( ORGANIZER, 100 ),   true );
expect( 'team member edits the team event',       may( TEAMMATE, 100 ),    true );
expect( 'ANOTHER team cannot',                    may( OTHER_TEAM, 100 ),  false );
expect( 'a contributor on no team cannot',        may( OUTSIDER, 100 ),    false );

/*
 * THE ONE THAT IS EASY TO GET WRONG. A team may hold somebody with no calendar
 * record at all: the $offered guarantee keeps them, and access may have been
 * withdrawn while membership stayed. Answering true for them would send the
 * pre-event summary a caladmin link that opens a Denied page, which is defect
 * five in PROJECT.md §5 rebuilt out of new parts.
 */
expect( 'a team member with NO calendar access cannot', may( NO_ACCESS, 100 ), false );

/* --- An event with NO team. ----------------------------------------------- */
expect( 'organizer edits their teamless event',   may( ORGANIZER, 200 ),   true );
expect( 'calendar admin edits a teamless event',  may( CAL_ADMIN, 200 ),   true );
expect( 'PLANT B.5: an editor cannot reach a teamless event', may( EDITOR, 200 ), false );
expect( 'WP admin reaches a teamless event',      may( WP_ADMIN, 200 ),    true );
expect( 'team member cannot reach a teamless event', may( TEAMMATE, 200 ), false );
expect( 'outsider cannot reach a teamless event', may( OUTSIDER, 200 ),    false );

/* --- Membership is LIVE, in both directions. ------------------------------ */
echo "Membership is live\n";

make_team( 'alpha', 'Programa Latino', array( TEAMMATE, NO_ACCESS, OUTSIDER ) );
expect( 'joining a team grants access to events it already owned', may( OUTSIDER, 100 ), true );

make_team( 'alpha', 'Programa Latino', array( NO_ACCESS ) );
expect( 'leaving a team removes it again', may( TEAMMATE, 100 ), false );
expect( 'and the organizer still has it',  may( ORGANIZER, 100 ), true );

/* --- Removing the team from the event. ------------------------------------ */
make_team( 'alpha', 'Programa Latino', array( TEAMMATE ) );
expect( 'team member has it back',         may( TEAMMATE, 100 ), true );
SFAF_Teams::set_access_for_event( 100, array() );
expect( 'removing the team leaves only the organizer and admins', may( TEAMMATE, 100 ), false );
expect( 'the organizer is unaffected',     may( ORGANIZER, 100 ), true );
expect( 'the calendar admin is unaffected', may( CAL_ADMIN, 100 ), true );

/* --- Two teams. ----------------------------------------------------------- */
echo "Two teams\n";
SFAF_Teams::set_access_for_event( 100, array( 'alpha', 'beta' ) );
expect( 'first team edits',  may( TEAMMATE, 100 ),   true );
expect( 'second team edits', may( OTHER_TEAM, 100 ), true );

/* No limit on how many (3.113.1); a repeat is still one team. */
SFAF_Teams::set_access_for_event( 100, array( 'alpha', 'beta', 'alpha' ) );
expect( 'a team named twice is stored once', SFAF_Teams::access_for_event( 100 ), array( 'alpha', 'beta' ) );
expect( 'and the class has no limit to apply', defined( 'SFAF_Teams::MAX_PER_EVENT' ), false );

/* --- An unknown team grants nothing. --------------------------------------
 *
 * ASSERTED AT TWO LEVELS ON PURPOSE, because it is guarded at two levels.
 * access_for_event() drops an id no team answers to, and user_owns_event()
 * checks again before reading a team's members. Testing only the outcome hides
 * which of the two is doing the work, and a plant that removes one of them then
 * passes: that is exactly what happened when these checks were first written.
 */
update_post_meta( 100, SFAF_Teams::ACCESS_META, array( 'ghost' ) );
if ( array() !== SFAF_Teams::access_for_event( 100 ) ) {
    $fails[] = 'access_for_event() returned a team id that no team answers to';
}
expect( 'a team id that no longer exists grants nobody anything', may( TEAMMATE, 100 ), false );

update_post_meta( 100, SFAF_Teams::ACCESS_META, array( 'ghost', 'alpha' ) );
expect( 'a real team beside a ghost still works', may( TEAMMATE, 100 ), true );
expect( 'and the ghost still grants nobody',      may( OUTSIDER, 100 ), false );

SFAF_Teams::set_access_for_event( 100, array( 'alpha' ) );

/* --- Clearing the teams really clears the stored value. -------------------
 *
 * The behavioural assertion above ("removing the team leaves only the
 * organizer") passes whether the meta is deleted or merely ignored, so this
 * asks the storage directly. A set_access_for_event( [] ) that leaves the old
 * array behind is a removal that appears to work and comes back on the next
 * read path that does not filter as carefully.
 */
SFAF_Teams::set_access_for_event( 100, array() );
if ( '' !== get_post_meta( 100, SFAF_Teams::ACCESS_META, true ) ) {
    $fails[] = 'clearing an event\'s teams left the old value in the database';
}
SFAF_Teams::set_access_for_event( 100, array( 'alpha' ) );

/* --- Nonsense in, nothing out. -------------------------------------------- */
echo "Edge cases\n";
expect( 'a missing event',           may( TEAMMATE, 9999 ), false );
expect( 'user id zero',              may( 0, 100 ),         false );
$GLOBALS['posts'][300] = (object) array( 'ID' => 300, 'post_author' => ORGANIZER, 'post_type' => 'page' );
SFAF_Teams::set_access_for_event( 300, array( 'alpha' ) );
expect( 'a post that is not an event', may( TEAMMATE, 300 ), false );

/* --- People by name (3.110.1). ------------------------------------------- */
echo "People by name\n";
SFAF_Access::set( 200, array(), array( OUTSIDER, NO_ACCESS ) );
expect( 'a contributor named on the event has it',            may( OUTSIDER, 200 ),  true );
expect( 'somebody named with NO calendar access does not',    may( NO_ACCESS, 200 ), false );
expect( 'the organizer still has it',                         may( ORGANIZER, 200 ), true );
SFAF_Access::set( 200, array(), array() );
expect( 'taking the name off takes the event away',           may( OUTSIDER, 200 ),  false );
SFAF_Access::set( 200, array(), array( EDITOR ) );
expect( 'an editor named on the event has it',                may( EDITOR, 200 ),    true );
SFAF_Access::set( 200, array(), array() );

/* --- The series default, inherited live (3.110.1). ----------------------- */
echo "The series default\n";
make_event( 400, ORGANIZER );
$GLOBALS['series_of'][400] = 50;
SFAF_Access::set_series( 50, array( 'beta' ), array( OUTSIDER ) );
expect( 'an event with nothing of its own follows its series: the team',   may( OTHER_TEAM, 400 ), true );
expect( 'an event with nothing of its own follows its series: the person', may( OUTSIDER, 400 ),   true );
expect( 'and nobody else',                                                 may( TEAMMATE, 400 ),   false );
SFAF_Access::set_series( 50, array( 'alpha' ), array() );
expect( 'a change to the series default reaches the event at once',        may( TEAMMATE, 400 ),   true );
expect( 'and takes the old default away',                                  may( OTHER_TEAM, 400 ), false );
SFAF_Access::set( 400, array(), array() );
expect( 'an event that keeps its own, even an empty one, stops following',  may( TEAMMATE, 400 ),   false );
if ( '1' !== get_post_meta( 400, SFAF_Access::OWN_META, true ) ) {
    $fails[] = 'an event saved with less than its series default did not record that it keeps its own';
}
SFAF_Access::set( 400, array( 'alpha' ), array() );
expect( 'saving the series default again follows the series once more',   may( TEAMMATE, 400 ),   true );
if ( '' !== get_post_meta( 400, SFAF_Access::OWN_META, true ) || '' !== get_post_meta( 400, SFAF_Teams::ACCESS_META, true ) ) {
    $fails[] = 'an event saved with exactly its series default stored a copy of it instead of following';
}
/* An event from before 3.110.1 holds teams with no marker: they are its own. */
make_event( 401, ORGANIZER );
$GLOBALS['series_of'][401] = 50;
update_post_meta( 401, SFAF_Teams::ACCESS_META, array( 'beta' ) );
expect( 'an older event keeps its own teams over the series default', may( OTHER_TEAM, 401 ), true );
expect( 'and does not take the series default',                       may( TEAMMATE, 401 ),   false );

/* --- Apply to all upcoming events (3.110.2). ------------------------------ */
echo "Apply the series default to upcoming events\n";
make_team( 'gamma', 'Outreach', array( OUTSIDER ) );
make_event( 600, ORGANIZER ); make_event( 601, ORGANIZER ); make_event( 602, ORGANIZER );
$GLOBALS['series_of'][600] = 70; $GLOBALS['series_of'][601] = 70; $GLOBALS['series_of'][602] = 70;
$GLOBALS['series_events'][70] = array( 600, 601, 602 );
update_post_meta( 600, SFAF_Teams::ACCESS_META, array( 'alpha' ) );           // its own, from before
SFAF_Access::set( 602, array( 'alpha', 'gamma' ), array() );                    // its own, two teams already
SFAF_Access::set_series( 70, array( 'beta' ), array( EDITOR ) );
$res = SFAF_Access::apply_series_to_upcoming( 70 );
expect( 'D: an event keeping its own gains the default team',         may( OTHER_TEAM, 600 ), true );
expect( 'D: and keeps its own',                                       may( TEAMMATE, 600 ),   true );
expect( 'D: and gains the default person',                            may( EDITOR, 600 ),     true );
expect( 'D: an event following the series has the default anyway',   may( OTHER_TEAM, 601 ), true );
if ( SFAF_Access::has_own( 601 ) ) { $fails[] = 'D: an event following the series was given a copy instead of following'; }
expect( 'D: an event with two teams gains the person',                may( EDITOR, 602 ),     true );
expect( 'D: and a third team, with no limit from 3.113.1',            may( OTHER_TEAM, 602 ), true );
if ( array( 'updated' => 2 ) !== $res ) { $fails[] = 'D: apply reported ' . json_encode( $res ) . ', wanted 2 updated (601 follows the series)'; }

/* --- Notification teams grant nothing. ----------------------------------- */
SFAF_Teams::set_for_event( 200, array( 'alpha' ) );
expect( 'a team on the notification list gets no access from it', may( TEAMMATE, 200 ), false );
SFAF_Teams::set_for_event( 200, array() );

/* --- The 3.7.0 rule, which nothing here may weaken. ----------------------- */
echo "A calendar record can never reduce a WordPress administrator\n";
update_user_meta( WP_ADMIN, '_uc_calendar_role', 'contributor' );
expect( 'a contributor record on a WP admin',    may( WP_ADMIN, 200 ), true );
update_user_meta( WP_ADMIN, '_uc_calendar_role', 'nonsense' );
expect( 'a junk record on a WP admin',           may( WP_ADMIN, 200 ), true );
delete_user_meta( WP_ADMIN, '_uc_calendar_role' );

/* ===========================================================================
 * PART TWO: THE WHITELIST.
 *
 * Every route that reads or writes an event, or reads its registrations, with
 * the gate it is ALLOWED to use. A route in the source that is not named here
 * fails. A route whose gate is not in its allowed set fails. Both directions,
 * because a whitelist that only checks one is a list that goes stale.
 * ======================================================================== */
echo "The route whitelist\n";

/**
 * gate keys:
 *   event      the single gate, can_edit_event / user_can_edit_event
 *   viewall    can_view_all: a question about the whole calendar, not an event
 *   caladmin   is_admin_role
 *   create     can_create
 *   none       deliberately ungated, with the reason stated
 */
$ALLOWED = array(
    // --- Events: read or write one. Every one of these is the event gate. ---
    'POST:save_event'             => array( 'event', 'create' ),
    'POST:trash_event'            => array( 'event' ),
    // Cancelling is an edit to one event: the same gate, deliberately, so a
    // team member who may edit an event may also cancel it. It is not an
    // admin-only action, because the person running an event is the one who
    // knows it is not happening.
    'POST:cancel_event'           => array( 'event' ),
    'POST:duplicate_event'        => array( 'event' ),
    // Restore a deleted event as a draft (3.146.0): SFAF_Deleted::is_listed(),
    // then the one gate, the same as Delete.
    'POST:restore_event'          => array( 'event' ),
    /*
     * The events list's bulk actions (3.73.0, renamed 3.79.0). ONE ROUTE, TWO
     * VERBS: `uc_do` picks between adding a category and publishing, because
     * one set of ticks can only post to one form, so there is one action and
     * one nonce. It was `bulk_categorize` while filing was all it did.
     *
     * THE EVENT GATE, ASKED PER ID rather than once for the request: it takes
     * a LIST, and the list is a thing anybody can construct. An id the gate
     * refuses is skipped and the rest of the run continues, because the other
     * forty are legitimate. BOTH verbs ask it, separately, in their own loops.
     *
     * NOT admin-only, and that is right for both. Filing an event under a
     * category is an edit to that event, and a contributor who may edit their
     * own events may file them. Publishing is a bigger act, but it is the same
     * act the event editor already offers that contributor on one event at a
     * time, and bulk_publish_from_post() re-asks the five publish rules per id
     * on top of the gate. What stops a contributor publishing somebody else's
     * draft is can_edit_event(), exactly as on the editor.
     */
    'POST:bulk_events'             => array( 'event' ),
    /*
     * MARK AS READ (3.151.0), on New replies. One event's new replies, or
     * "all": every event the person has new replies on, each asked of the
     * event gate before its mark moves. Only that person's mark moves, never
     * anybody else's; release-31510-test plants both.
     */
    'POST:replies_read'            => array( 'event' ),
    /*
     * THE IMAGE LIBRARY (3.74.0). NONE OF THESE IS AN EVENT ROUTE, and that is
     * the thing to be deliberate about: they act on ATTACHMENTS, which no event
     * gate has anything to say about. An image is not owned by an organizer and
     * is not in a team's events; it is in the calendar folder or it is not.
     *
     * So the gate is SFAF_Media's own, which is a calendar ROLE and nothing
     * else: tagging is admins and editors, uploading is admins. Both are asked
     * at the route as well as at the render, because a control that is not
     * drawn is not a refusal.
     *
     * TAGGING IS NOT ADMIN-ONLY ON PURPOSE. It writes a term relationship and
     * touches no file, no event and no page, so an editor who tidies the
     * library can do so without being able to add to it.
     */
    'POST:media_tag'              => array( 'role' ),
    'POST:media_untag'            => array( 'role' ),
    /*
     * Take a picture out of the calendar folder, or put it back (3.81.0). THE
     * ROLE GATE, the same one tagging uses, and not the event gate: this acts
     * on an ATTACHMENT, which no event gate has anything to say about, and it
     * changes what the calendar OFFERS rather than what any event holds.
     *
     * NOT admin-only, for the same reason tagging is not. It deletes no file
     * and no attachment, and it is refused outright while any event or series
     * is using the picture, so the worst an editor can do with it is stop a
     * picture being offered, which the Removed view undoes in one press.
     */
    'POST:media_remove'           => array( 'role' ),
    'POST:media_save'             => array( 'role' ),
    'POST:media_upload'           => array( 'role' ),
    // Moving a picture between series pictures and Other images (3.110.3):
    // admins, because it moves a file; no event gate, it is an attachment.
    'POST:media_move'             => array( 'caladmin' ),
    'POST:save_rsvp_settings'     => array( 'event' ),
    // Releasing one registration (3.105.0): the event gate, asked of the event
    // the ROW belongs to, looked up from the row rather than taken from the form.
    'POST:remove_rsvp'            => array( 'event' ),
    // Confirming somebody off the waitlist (3.106.0), the same gate, of the row's event.
    'POST:confirm_waitlist'       => array( 'event' ),
    'POST:save_manager_fields'    => array( 'event', 'viewall' ),
    'POST:refresh_source_event'   => array( 'event' ),
    'POST:faq_set_apply'          => array( 'event' ),
    'GET:events/edit'             => array( 'event' ),
    // Scoped, the event gate; unscoped, every registration, an admin's (3.110.1).
    'GET:rsvps'                   => array( 'event', 'caladmin' ),
    'GET:rsvps/export'            => array( 'event', 'caladmin' ),

    // --- Calendar-wide, and correctly not per event. ------------------------
    'POST:save_series'            => array( 'viewall' ),
    // These write the series' events: can_manage_series_events() asks the
    // level, then the one gate of every event in the series (3.110.1).
    'POST:remove_series'          => array( 'viewall', 'caladmin', 'event' ),
    'POST:schedule_pattern'       => array( 'viewall', 'caladmin', 'event' ),
    'POST:schedule_extend'        => array( 'viewall', 'caladmin', 'event' ),
    'POST:schedule_add_date'      => array( 'viewall', 'caladmin', 'event' ),
    'POST:schedule_remove_date'   => array( 'viewall', 'caladmin', 'event' ),
    // The only schedule action that reaches the public calendar, and the same
    // gate as the other four: it edits a series, and editing a series has
    // always been can_view_all. What it may touch within that series is decided
    // again per event by SFAF_Series::publish_skip_reason(), which is the check
    // that keeps it off submissions, imports and past dates.
    'POST:schedule_publish'       => array( 'viewall', 'caladmin', 'event' ),
    'POST:save_category'          => array( 'viewall' ),
    'POST:delete_category'        => array( 'viewall' ),
    'POST:save_venue'             => array( 'viewall' ),
    'POST:delete_venue'           => array( 'viewall' ),
    'POST:save_organizer'         => array( 'viewall' ),
    'POST:delete_organizer'       => array( 'viewall' ),
    'POST:faq_set_save'           => array( 'viewall' ),
    // Duplicating adds a row to the list every event picks from, so it takes the
    // same gate as editing and deleting one. 'faq_set_create' used to sit in the
    // per-event block above on the 'event' gate, which let a contributor add to a
    // shared list they could not then correct; the control and the route are gone
    // in 3.63.0 and every set operation is calendar-wide now.
    'POST:faq_set_duplicate'      => array( 'viewall' ),
    'POST:faq_set_delete'         => array( 'viewall' ),
    'GET:faq-sets'                => array( 'viewall' ),
    'GET:optins'                  => array( 'caladmin' ),   // names a registrant and their event (3.110.1)
    'GET:venues'                  => array( 'viewall' ),
    'GET:organizers'              => array( 'viewall' ),
    'GET:series'                  => array( 'viewall' ),

    // --- A submission's reviewers (3.111.0): an admin, or an editor on the ---
    // review team its organizer or series names. One function decides.
    'POST:approve_event'          => array( 'review' ),
    'POST:reject_event'           => array( 'review' ),

    // --- Administrator only. ------------------------------------------------
    /*
     * MAKING A VENUE OUT OF A TYPED PLACE (3.93.0). Administrators only, and
     * for the same reason as the picture above: this WRITES A ROW EVERY FUTURE
     * EVENT CAN PICK FROM. A submitter who could reach it could put a wrong
     * address on a place, and every event later held there would inherit it,
     * because pointing at a venue is exactly what stops an event keeping its
     * own copy.
     *
     * IT TAKES NO NAME AND NO ADDRESS FROM THE FORM. Both come off the event's
     * own meta, so the gate is not the only thing between this and writing any
     * name against any address. See the case in dispatch_post().
     *
     * NEITHER PUBLIC FORM OFFERS IT. Both now collect a place name and neither
     * may create a term; that pair is asserted in embed-modes-test.php.
     */
    'POST:make_venue'             => array( 'caladmin' ),
    'POST:fetch_sources'          => array( 'caladmin' ),
    'POST:import_publish'         => array( 'caladmin' ),
    'POST:import_dismiss'         => array( 'caladmin' ),
    'POST:pending_bulk'           => array( 'caladmin' ),   // 3.103.0; the event gate again per row, inside
    'POST:import_restore'         => array( 'caladmin' ),
    'POST:pending_purge'          => array( 'caladmin' ),   // 3.113.2; only a dismissed or rejected event, checked inside
    'POST:add_user'               => array( 'caladmin' ),
    'POST:remove_user'            => array( 'caladmin', 'access' ),   // get_role() of the person being removed, after the admin gate
    'POST:set_user_role'          => array( 'caladmin' ),
    'POST:save_team'              => array( 'caladmin' ),
    'POST:delete_team'            => array( 'caladmin' ),
    'GET:pending'                 => array( 'caladmin' ),
    'GET:users'                   => array( 'caladmin' ),
    // The words of every registrant message (3.106.0): administrators only,
    // one route whose button says save or reset.
    'POST:save_email_template'    => array( 'caladmin' ),
    'GET:email-templates'         => array( 'caladmin' ),

    /*
     * ONE'S OWN PREFERENCES (3.102.0). The save writes the caller's own user
     * meta and takes no user id from the form, so there is nobody else's to
     * reach; it asks for calendar access because dispatch_post() runs before
     * handle()'s gate. It reads and writes no event: what a digest may list is
     * decided by the event gate when it is sent.
     */
    'POST:save_preferences'       => array( 'access' ),
    'POST:change_password'        => array( 'access' ),   // 3.109.0: a calendar role, then the person's own current password
    'POST:checkin_mode'           => array( 'event' ),    // 3.110.0: SFAF_Checkin, the event gate
    'POST:checkin_toggle'         => array( 'event' ),    // 3.110.0: the row's event, the event gate
    'POST:attendance_save'        => array( 'event' ),    // 3.110.0
    'POST:add_attendee'           => array( 'event' ),    // 3.148.0: SFAF_RSVP::add_walk_in(), the event gate
    'POST:attended_save'          => array( 'event' ),    // 3.152.0: How many attended?, the event gate
    'POST:registrant_mail_preview' => array( 'event' ),   // 3.110.0: SFAF_Registrant_Mail, the event gate
    'POST:registrant_mail_send'   => array( 'event' ),    // 3.110.0
    'POST:text_registrants_send'  => array( 'event' ),    // 3.130.0: SFAF_Texts, the event gate
    'POST:text_reply_send'        => array( 'event' ),    // 3.144.0: SFAF_Text_Inbox, the event gate
    // Reached only past handle()'s get_role() check, and draws the caller's own.
    'GET:preferences'             => array( 'none' ),

    /*
     * --- Deliberately ungated, each with its reason. -----------------------
     *
     * These are the rows a reader has to agree with; a script cannot.
     */
    // Shows only what the viewer may act on, by narrowing the QUERY rather than
    // by refusing. query_events() gives a non-view-all user their own events
    // plus their teams', and "All events" hands the ids to
    // public_events_table(), which has no code path that can emit a
    // registration count, a link or a form.
    'GET:events'                  => array( 'none' ),
    'GET:dashboard'               => array( 'none' ),
    // The scheduled runner's own screen. Read-only, no event data.
    'GET:automation'              => array( 'none' ),
);

$portal = $portal_src;

function switch_body_at( $src, $from ) {
    $open = strpos( $src, '{', $from );
    if ( false === $open ) { return ''; }
    $depth = 0;
    for ( $i = $open, $n = strlen( $src ); $i < $n; $i++ ) {
        if ( '{' === $src[ $i ] ) { $depth++; }
        if ( '}' === $src[ $i ] ) {
            $depth--;
            if ( 0 === $depth ) { return substr( $src, $open, $i - $open + 1 ); }
        }
    }
    return '';
}

$post_sw = strpos( $portal, 'switch ( $action ) {', strpos( $portal, 'private function dispatch_post(' ) );
$POST_SRC = switch_body_at( $portal, $post_sw );

if ( '' === $POST_SRC ) {
    $fails[] = 'the POST dispatcher could not be sliced; the whitelist is blind';
}

preg_match_all( "#\n            case '([a-z_]+)':#", $POST_SRC, $m );
$found_actions = array_values( array_unique( $m[1] ) );

if ( count( $found_actions ) < 20 ) {
    $fails[] = 'only ' . count( $found_actions ) . ' POST actions found; the dispatcher moved and this is blind';
}

/** Which gate vocabulary appears in a slice. */
function gate_keys( $code ) {
    $out = array();
    if ( preg_match( '#\b(can_edit_event|user_can_edit_event)\s*\(#', $code ) )   { $out[] = 'event'; }
    if ( preg_match( '#\b(can_view_all|user_can_view_all)\s*\(#', $code ) )       { $out[] = 'viewall'; }
    if ( preg_match( '#\bis_admin_role\s*\(#', $code ) )                          { $out[] = 'caladmin'; }
    if ( preg_match( '#\bcan_create\s*\(#', $code ) )                             { $out[] = 'create'; }
    /* Who reviews a submission (3.111.0): a calendar admin, or an editor on its
     * review team. SFAF_Submissions::may_review() is the one answer. */
    if ( preg_match( '#\bSFAF_Submissions::may_review\s*\(#', $code ) )          { $out[] = 'review'; }
    /*
     * THE CALENDAR ROLE, ASKED DIRECTLY (3.74.0). The image library's three
     * routes act on attachments, which no event gate has anything to say
     * about: an image is not owned by an organizer and is not in a team's
     * events. SFAF_Media::can_tag() and can_upload() each resolve
     * SFAF_Portal::get_role() and compare it, which is the same question
     * is_admin_role() asks and a different answer.
     */
    if ( preg_match( '#\bSFAF_Media::(can_tag|can_upload)\s*\(#', $code ) )       { $out[] = 'role'; }
    /*
     * CALENDAR ACCESS AT ALL (3.102.0), get_role() asked directly and compared
     * with ''. Preferences are a person's own and touch no event, so no event
     * gate has anything to say; what they need is to be somebody the calendar
     * knows.
     */
    if ( preg_match( '#\bself::get_role\s*\(#', $code ) )                        { $out[] = 'access'; }
    return $out;
}

function case_slice( $src, $action ) {
    $needle = "case '" . $action . "':";
    $at = strpos( $src, $needle );
    if ( false === $at ) { return ''; }
    $next = strpos( $src, "\n            case '", $at + strlen( $needle ) );
    return substr( $src, $at, ( false === $next ? 4000 : $next - $at ) );
}

foreach ( $found_actions as $action ) {
    $key = 'POST:' . $action;

    if ( ! isset( $ALLOWED[ $key ] ) ) {
        $fails[] = "$key is a route and is NOT on the whitelist. Add it deliberately, with the gate it should use.";
        continue;
    }

    $slice = case_slice( $POST_SRC, $action );
    $gates = gate_keys( $slice );

    // Follow one level into a save_*_from_post() helper, which is where some
    // actions keep their gate.
    if ( ! $gates && preg_match( '#\$this->([a-z_]+)\s*\(#', $slice, $call ) ) {
        if ( preg_match( '#function ' . $call[1] . '\s*\([^)]*\)\s*\{#', $portal, $fm, PREG_OFFSET_CAPTURE ) ) {
            $gates = gate_keys( substr( $portal, $fm[0][1], 3000 ) );
        }
    }

    $allowed = $ALLOWED[ $key ];

    if ( in_array( 'none', $allowed, true ) ) {
        continue;
    }

    if ( ! $gates ) {
        $fails[] = "$key has NO gate at all. Every route that reads or writes an event must ask one.";
        continue;
    }

    foreach ( $gates as $g ) {
        if ( ! in_array( $g, $allowed, true ) ) {
            $fails[] = "$key uses the '$g' gate, which the whitelist does not allow for it (allowed: " . implode( ', ', $allowed ) . ").";
        }
    }
}

// The other direction: a whitelist entry for a POST route that no longer
// exists is a line nobody has read in a while.
foreach ( array_keys( $ALLOWED ) as $key ) {
    if ( 0 !== strpos( $key, 'POST:' ) ) {
        continue;
    }
    $action = substr( $key, 5 );
    if ( ! in_array( $action, $found_actions, true ) ) {
        $fails[] = "$key is on the whitelist and no longer exists in the dispatcher. Remove it.";
    }
}

/*
 * THE TWO ROUTES THAT ARE NOT `case` ARMS, checked by reading the source for
 * the gate they must contain. Both were widened in 3.35.0 and both hand out
 * registration data, which is the category every one of the five defects came
 * from.
 */
foreach ( array(
    'render_rsvps'      => 'GET:rsvps',
    'export_rsvps_csv'  => 'GET:rsvps/export',
) as $method => $label ) {
    if ( ! preg_match( '#function ' . $method . '\s*\([^)]*\)\s*\{#', $portal, $fm, PREG_OFFSET_CAPTURE ) ) {
        $fails[] = "$label: $method() not found";
        continue;
    }
    $slice = substr( $portal, $fm[0][1], 3000 );
    $gates = gate_keys( $slice );
    if ( ! in_array( 'event', $gates, true ) ) {
        $fails[] = "$label does not ask the event gate, so a team member cannot reach their own event's registrations (or worse, anyone can).";
    }
    if ( ! in_array( 'caladmin', $gates, true ) || in_array( 'viewall', $gates, true ) ) {
        $fails[] = "PLANT B.5: $label does not keep the unscoped list to admins (3.110.1), so an editor could read the whole calendar's registrations.";
    }
}

/*
 * THE POST-EVENT REPORT (3.148.0), GET:rsvps/report: one event's, so the
 * event gate and nothing wider. There is no report of every event.
 */
if ( ! preg_match( '#function export_report\s*\(\s*\)\s*\{#', $portal, $fm, PREG_OFFSET_CAPTURE ) ) {
    $fails[] = 'GET:rsvps/report: export_report() not found';
} else {
    $gates = gate_keys( substr( $portal, $fm[0][1], 1500 ) );
    if ( ! in_array( 'event', $gates, true ) ) {
        $fails[] = 'PLANT R.1: GET:rsvps/report does not ask the event gate, so anybody signed in could download any event\'s registrations as a PDF.';
    }
    if ( in_array( 'viewall', $gates, true ) ) {
        $fails[] = 'GET:rsvps/report asks can_view_all, a second rule beside the event gate.';
    }
}

/*
 * THE ANALYTICS VIEW AS A FILE (3.153.0, the Reports page's report until
 * then), GET:analytics/export: calendar access first; then what the person
 * sees is SFAF_Analytics::scope(): every event to an admin, their team's
 * organizers' events, or the events the event gate gives them, asked of each.
 */
if ( ! preg_match( '#function export_analytics\s*\(\s*\)\s*\{#', $portal, $fm, PREG_OFFSET_CAPTURE ) ) {
    $fails[] = 'GET:analytics/export: export_analytics() not found';
} else {
    $gates = gate_keys( substr( $portal, $fm[0][1], 1500 ) );
    if ( ! in_array( 'access', $gates, true ) ) {
        $fails[] = 'PLANT R.2: GET:analytics/export does not ask for calendar access.';
    }
    $an = file_get_contents( dirname( __DIR__ ) . '/includes/class-sfaf-analytics.php' );
    $in = strpos( $an, 'public static function in_scope(' );
    if ( false === $in || ! in_array( 'event', gate_keys( substr( $an, $in, 900 ) ), true ) ) {
        $fails[] = 'PLANT R.3: SFAF_Analytics::in_scope() does not ask the event gate of each event for somebody whose teams have no organizers, so Analytics could count events they cannot see.';
    }
    $sc = strpos( $an, 'public static function scope(' );
    if ( false === $sc || ! preg_match( "#if \\( 'admin' === SFAF_Portal::get_role\\( \\\$user_id \\) \\) \\{\\s*return array\\( 'how' => 'all'#", substr( $an, $sc, 600 ) ) ) {
        $fails[] = 'PLANT R.4: SFAF_Analytics::scope() gives all of SFAF to somebody other than a calendar admin.';
    }
}

/*
 * NO SECOND ANSWER TO THE EDIT QUESTION.
 *
 * The whole point of §5 is one function. This looks for the shape of a rule
 * being re-derived somewhere else: a direct post_author comparison outside the
 * gate itself is how a second, quietly different answer gets written.
 */
$outside = 0;
foreach ( preg_split( '#\n#', $portal ) as $i => $line ) {
    if ( preg_match( '#post_author\s*===?\s*.*user#i', $line ) || preg_match( '#user.*===?\s*.*post_author#i', $line ) ) {
        // The gate itself is allowed exactly one.
        if ( false !== strpos( $bodies['user_can_edit_event'], trim( $line ) ) ) {
            continue;
        }
        $outside++;
        $fails[] = sprintf(
            'class-sfaf-portal.php:%d compares post_author to a user id outside user_can_edit_event(). That is a second answer to the one question this release exists to have one answer for.',
            $i + 1
        );
    }
}

/* ------------------------------------------------------------------------ */
echo "\nEvent access test\n";
echo "part one:  the real gate, extracted from the source and asserted to consult teams, against\n";
echo "           every combination of role, organizer and membership, plus a team member with no\n";
echo "           calendar record, live join and leave, team removal, two teams and the 3.7.0 rule\n";
echo "part two:  " . count( $ALLOWED ) . " routes on the whitelist, checked in both directions, plus the two\n";
echo "           registration routes read for their gates, and a sweep for a second post_author rule\n\n";

if ( $fails ) {
    echo 'FAIL: ' . count( $fails ) . "\n";
    foreach ( $fails as $f ) { echo "  . $f\n"; }
    exit( 1 );
}
echo "one function answers who may edit an event, and every route asks it.\n";
