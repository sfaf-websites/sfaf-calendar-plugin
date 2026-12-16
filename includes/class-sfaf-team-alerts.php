<?php
/**
 * CHANGE NOTIFICATIONS (3.146.0; "Team admin" on screen until 3.148.0).
 *
 * The members ticked for Change notifications on Users & Teams
 * (SFAF_Teams::admins(), the stored name it kept) get an email
 * when an event their team has under Team and access gets a new date or time,
 * a new title or a new location, or is canceled, deleted or restored. The
 * email names the person who did it, says what it was before and after, and
 * links to the event. Nobody is told about their own change.
 *
 * WHAT IT WAS IS READ BEFORE THE FIRST WRITE, WHICHEVER SCREEN WRITES. The
 * editor, a group edit, the schedule and Cancel all write the same post and
 * meta, so the snapshot is taken on the first write to an event in a request
 * (pre_post_update, and the pre-write filters on its _uc meta) and compared at
 * shutdown, once, after everything the request wrote. The facts compared are
 * SFAF_Portal::movable_facts(), the ones registrants are told about, read the
 * way a person reads them: a time stored differently that prints the same is
 * not a change.
 *
 * ONLY CHANGES SOMEBODY MADE. A request with nobody signed in (a scheduled job,
 * an import) sends nothing, because there is nobody to name. A new event sends
 * nothing: it has no before.
 *
 * ONE EMAIL PER PERSON. A group edit across twelve dates is one message to each
 * team admin, listing the twelve.
 *
 * Only to a team admin who can open the event (the one gate,
 * SFAF_Portal::user_can_edit_event()), so every link in it opens.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SFAF_Team_Alerts {

    /** @var array[] event id => what it was before this request wrote to it. */
    private static $before = array();

    /** @var array[] event id => array{deleted?:bool,restored?:bool} */
    private static $notes = array();

    /** @var bool[] Events created in this request. */
    private static $new = array();

    private static $hooked = false;

    /** The labels of movable_facts() that are told. */
    private static $told = array( 'Date', 'Time', 'Location' );

    public static function register() {
        add_action( 'pre_post_update', array( __CLASS__, 'before_post' ), 10, 1 );
        add_filter( 'update_post_metadata', array( __CLASS__, 'before_meta' ), 10, 3 );
        add_filter( 'add_post_metadata', array( __CLASS__, 'before_meta' ), 10, 3 );
        add_filter( 'delete_post_metadata', array( __CLASS__, 'before_meta' ), 10, 3 );
        add_action( 'wp_insert_post', array( __CLASS__, 'inserted' ), 10, 3 );
        add_action( 'wp_trash_post', array( __CLASS__, 'before_post' ), 10, 1 );
        add_action( 'trashed_post', array( __CLASS__, 'trashed' ), 10, 1 );
        add_action( 'untrash_post', array( __CLASS__, 'before_post' ), 10, 1 );
        add_action( 'untrashed_post', array( __CLASS__, 'untrashed' ), 10, 1 );
    }

    /** Forget everything noted. For a check that runs several requests in one. */
    public static function reset() {
        self::$before = array();
        self::$notes  = array();
        self::$new    = array();
    }

    /** What an event is now, as compared. */
    public static function snapshot( $event_id ) {
        $event_id = (int) $event_id;
        $facts    = SFAF_Portal::movable_facts( $event_id );
        $out      = array(
            'title'     => (string) get_post_field( 'post_title', $event_id ),
            'cancelled' => SFAF_Cancellation::is_cancelled( $event_id ),
            'status'    => (string) get_post_status( $event_id ),
        );
        foreach ( self::$told as $label ) {
            $out[ $label ] = isset( $facts[ $label ] ) ? (string) $facts[ $label ] : '';
        }
        return $out;
    }

    /** Take the snapshot once, on the first write to an event. */
    public static function note( $event_id ) {
        $event_id = (int) $event_id;
        if ( $event_id <= 0 || isset( self::$before[ $event_id ] ) || 'uc_event' !== get_post_type( $event_id ) ) {
            return;
        }
        self::$before[ $event_id ] = self::snapshot( $event_id );
        if ( ! self::$hooked ) {
            self::$hooked = true;
            add_action( 'shutdown', array( __CLASS__, 'flush' ) );
        }
    }

    /** pre_post_update, wp_trash_post, untrash_post. */
    public static function before_post( $post_id ) {
        self::note( $post_id );
    }

    /** The pre-write meta filters. Returns $check untouched. */
    public static function before_meta( $check, $object_id, $meta_key ) {
        if ( 0 === strpos( (string) $meta_key, '_uc' ) ) {
            self::note( $object_id );
        }
        return $check;
    }

    /** wp_insert_post: a new event has no before. */
    public static function inserted( $post_id, $post = null, $update = true ) {
        if ( ! $update ) {
            self::$new[ (int) $post_id ] = true;
        }
    }

    public static function trashed( $post_id ) {
        self::note( $post_id );
        self::$notes[ (int) $post_id ]['deleted'] = true;
    }

    public static function untrashed( $post_id ) {
        self::note( $post_id );
        self::$notes[ (int) $post_id ]['restored'] = true;
    }

    /**
     * What happened to one event, as the email says it.
     *
     * @return array{kind:string,lines:string[]}
     */
    public static function changes( $event_id, $was, $by, $all_notes = null ) {
        $event_id  = (int) $event_id;
        $all_notes = is_array( $all_notes ) ? $all_notes : self::$notes;
        $notes     = isset( $all_notes[ $event_id ] ) ? $all_notes[ $event_id ] : array();
        $now      = self::snapshot( $event_id );

        if ( ! empty( $notes['deleted'] ) && 'trash' === $now['status'] ) {
            return array( 'kind' => 'deleted', 'lines' => array( 'Deleted by ' . $by . '.' ) );
        }
        if ( 'trash' === $now['status'] ) {
            return array( 'kind' => '', 'lines' => array() );
        }

        $lines = array();
        $kind  = '';
        if ( ! empty( $notes['restored'] ) && 'trash' === $was['status'] ) {
            $lines[] = 'Restored as a draft by ' . $by . '.';
            $kind    = 'restored';
        }
        if ( $now['cancelled'] && ! $was['cancelled'] ) {
            $lines[] = 'Canceled by ' . $by . '.';
            $kind    = 'canceled';
        }
        $pairs = array( 'Title' => array( $was['title'], $now['title'] ) );
        foreach ( self::$told as $label ) {
            $pairs[ $label ] = array( $was[ $label ], $now[ $label ] );
        }
        foreach ( $pairs as $label => $pair ) {
            list( $from, $to ) = array( trim( (string) $pair[0] ), trim( (string) $pair[1] ) );
            if ( $from === $to ) {
                continue;
            }
            if ( 'Title' === $label ) {
                $from = '' !== $from ? '"' . wp_specialchars_decode( $from, ENT_QUOTES ) . '"' : '';
                $to   = '' !== $to ? '"' . wp_specialchars_decode( $to, ENT_QUOTES ) . '"' : '';
            }
            if ( '' === $from ) {
                $lines[] = $label . ' set to ' . $to . ' by ' . $by . '.';
            } elseif ( '' === $to ) {
                $lines[] = $label . ' removed by ' . $by . '.';
            } else {
                $lines[] = $label . ' changed from ' . $from . ' to ' . $to . ' by ' . $by . '.';
            }
            if ( '' === $kind ) {
                $kind = 'changed';
            }
        }
        return array( 'kind' => $kind, 'lines' => $lines );
    }

    /**
     * The team admins to tell about one event, by user id.
     *
     * @return int[]
     */
    public static function recipients( $event_id, $actor ) {
        $out = array();
        foreach ( SFAF_Access::teams( (int) $event_id ) as $tid ) {
            foreach ( SFAF_Teams::admins( $tid ) as $uid ) {
                $uid = (int) $uid;
                if ( $uid === (int) $actor || in_array( $uid, $out, true ) ) {
                    continue;
                }
                $u = get_userdata( $uid );
                if ( ! $u || ! is_email( $u->user_email ) || ! SFAF_Portal::user_can_edit_event( $uid, (int) $event_id ) ) {
                    continue;
                }
                $out[] = $uid;
            }
        }
        return $out;
    }

    /**
     * The event's teams on which this person gets change notifications
     * (3.148.0), for the email's closing line.
     *
     * @return string[] team id => team name
     */
    public static function teams_for( $event_id, $uid ) {
        $out = array();
        foreach ( SFAF_Access::teams( (int) $event_id ) as $tid ) {
            if ( in_array( (int) $uid, array_map( 'intval', SFAF_Teams::admins( $tid ) ), true ) ) {
                $team = SFAF_Teams::get( $tid );
                $out[ (string) $tid ] = $team ? (string) $team['name'] : '';
            }
        }
        return array_filter( $out, 'strlen' );
    }

    /**
     * "You're getting this because you get change notifications for X."
     * (3.148.0), the teams in the order they were named, joined as AP style
     * joins them.
     */
    public static function why_line( $teams ) {
        $teams = array_values( array_unique( array_filter( array_map( 'strval', (array) $teams ), 'strlen' ) ) );
        if ( ! $teams ) {
            return '';
        }
        $last  = array_pop( $teams );
        $names = $teams ? implode( ', ', $teams ) . ' and ' . $last : $last;
        return "You're getting this because you get change notifications for " . $names . '.';
    }

    /**
     * Compare and send, once per request. Public so a check can call it.
     *
     * @return array[] What was sent: array{to:string,user:int,subject:string,text:string,html:string,events:int[]} each.
     */
    public static function flush() {
        $before = self::$before;
        $new    = self::$new;
        $notes  = self::$notes;
        self::reset();

        $actor = (int) get_current_user_id();
        if ( $actor <= 0 || empty( $before ) ) {
            return array();
        }
        $who = get_userdata( $actor );
        $by  = $who ? (string) $who->display_name : 'somebody';

        $per = array();
        $why = array();
        foreach ( $before as $event_id => $was ) {
            if ( ! empty( $new[ $event_id ] ) || 'auto-draft' === $was['status'] || '' === $was['status'] ) {
                continue;
            }
            $what = self::changes( $event_id, $was, $by, $notes );
            if ( empty( $what['lines'] ) ) {
                continue;
            }
            foreach ( self::recipients( $event_id, $actor ) as $uid ) {
                $per[ $uid ][ $event_id ] = $what;
                foreach ( self::teams_for( $event_id, $uid ) as $tid => $tname ) {
                    $why[ $uid ][ $tid ] = $tname;
                }
            }
        }

        $sent = array();
        foreach ( $per as $uid => $events ) {
            $u = get_userdata( $uid );
            if ( ! $u ) {
                continue;
            }
            $mail = self::message( $events, isset( $why[ $uid ] ) ? array_values( $why[ $uid ] ) : array() );
            SFAF_Email::about( (int) key( $events ), 'team_alert' );
            if ( SFAF_Email::send( $u->user_email, $mail['subject'], $mail['html'], $mail['text'] ) ) {
                $sent[] = array(
                    'to'      => (string) $u->user_email,
                    'user'    => (int) $uid,
                    'subject' => $mail['subject'],
                    'text'    => $mail['text'],
                    'html'    => $mail['html'],
                    'events'  => array_keys( $events ),
                );
            }
        }
        return $sent;
    }

    /**
     * One message about one or more events.
     *
     * @param array[]  $events event id => array{kind:string,lines:string[]}
     * @param string[] $teams  the teams it comes through, for the closing line (3.148.0)
     * @return array{subject:string,html:string,text:string}
     */
    public static function message( $events, $teams = array() ) {
        $verbs = array( 'deleted' => 'Event deleted', 'canceled' => 'Event canceled', 'restored' => 'Event restored', 'changed' => 'Event changed' );
        $html  = '';
        $text  = '';
        if ( 1 === count( $events ) ) {
            $id      = (int) key( $events );
            $what    = current( $events );
            $title   = wp_specialchars_decode( get_the_title( $id ) ?: '(untitled)', ENT_QUOTES );
            $subject = ( isset( $verbs[ $what['kind'] ] ) ? $verbs[ $what['kind'] ] : 'Event changed' ) . ': ' . $title;
            $link    = SFAF_Portal::link( 'events/edit/' . $id );
            $html   .= SFAF_Email::heading( $title );
            $text   .= $title . "\n\n";
            foreach ( $what['lines'] as $line ) {
                $html .= SFAF_Email::para( $line );
                $text .= $line . "\n";
            }
            $html .= SFAF_Email::button( $link, 'Open the event in caladmin' );
            $text .= "\nOpen the event in caladmin: " . $link . "\n";
        } else {
            $subject = count( $events ) . ' events changed';
            $html   .= SFAF_Email::heading( $subject );
            $text   .= $subject . "\n";
            foreach ( $events as $id => $what ) {
                $title = wp_specialchars_decode( get_the_title( $id ) ?: '(untitled)', ENT_QUOTES );
                $link  = SFAF_Portal::link( 'events/edit/' . (int) $id );
                $html .= SFAF_Email::label( $title );
                $text .= "\n" . $title . "\n";
                foreach ( $what['lines'] as $line ) {
                    $html .= SFAF_Email::para( $line );
                    $text .= $line . "\n";
                }
                $html .= SFAF_Email::link_para( $link, 'Open the event in caladmin' );
                $text .= 'Open the event in caladmin: ' . $link . "\n";
            }
        }
        $why_line = self::why_line( $teams );
        if ( '' !== $why_line ) {
            $html .= SFAF_Email::rule() . SFAF_Email::small_para( esc_html( $why_line ) );
            $text .= "
" . $why_line . "
";
        }
        return array(
            'subject' => $subject,
            'html'    => SFAF_Email::shell( $subject, $html ),
            'text'    => $text,
        );
    }
}
