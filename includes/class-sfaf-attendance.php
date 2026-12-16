<?php
/**
 * RECORDED ATTENDANCE, EXCLUDE FROM REPORTS, AND THE ATTENDANCE REMINDER (3.152.0).
 *
 * WHERE AN EVENT'S ATTENDANCE COMES FROM, in the order figure() asks:
 *
 *   count  "Enter a count" on the RSVP page: SFAF_Checkin, _uc_attendance,
 *          read only while the event's check-in mode is 'count'
 *   name   rows checked in on the RSVP page, walk-ins included
 *   box    "How many attended?" on Edit event, _uc_attended, for an event
 *          that takes no RSVPs here (No RSVP, External RSVP) or was imported
 *
 * None of the three: attendance unknown. Only 'name' names people, so only
 * 'name' adds to a report's unique people.
 *
 * EXCLUDE FROM REPORTS, _uc_exclude_reports = '1': a public invitation or
 * promotion rather than programming. No report counts it and no attendance
 * reminder goes out for it.
 *
 * A STARTED EVENT WITH REGISTRATIONS, OR WITH AN ATTENDANCE NUMBER (an entered
 * count or the box), CANNOT BE DELETED. refuse_trash() is on
 * pre_trash_post, so every path that deletes an event, caladmin's or
 * WordPress's own, is refused; caladmin offers no Delete for it.
 *
 * THE REMINDER. The morning after an event, at DUE_HOUR site time, when
 * nothing is recorded, to the event's notification list (or its creator when
 * the list is empty) and its teams' Change notifications people. One
 * follow-up FOLLOW_UP_DAYS later; none after. One email per person per run,
 * listing every event. Not for a canceled, excluded or imported event.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SFAF_Attendance {

    const EXCLUDE_META = '_uc_exclude_reports';
    const BOX_META     = '_uc_attended';
    /** 'stage|timestamp': 1 after the first reminder, 2 after the follow-up. */
    const NUDGE_META   = '_uc_attendance_nudged';

    const DUE_HOUR       = 9;
    const FOLLOW_UP_DAYS = 3;
    /** A first reminder only for events this many days back at most. */
    const LOOKBACK_DAYS  = 3;

    public static function register() {
        add_filter( 'pre_trash_post', array( __CLASS__, 'refuse_trash' ), 10, 2 );
    }

    /* =====================================================================
     * The event's facts
     * ================================================================== */

    public static function is_excluded( $event_id ) {
        return '1' === (string) get_post_meta( (int) $event_id, self::EXCLUDE_META, true );
    }

    public static function set_excluded( $event_id, $on ) {
        if ( $on ) {
            update_post_meta( (int) $event_id, self::EXCLUDE_META, '1' );
        } else {
            delete_post_meta( (int) $event_id, self::EXCLUDE_META );
        }
    }

    /** Whether the event takes no RSVPs here, or was imported: where the box is offered. */
    public static function takes_box( $event_id ) {
        return '1' !== (string) get_post_meta( (int) $event_id, '_uc_rsvp_enabled', true )
            || SFAF_Reminders::is_imported( (int) $event_id );
    }

    /** Whether the event's start has passed. No date: false. */
    public static function has_started( $event_id, $now = null ) {
        $event_id = (int) $event_id;
        $date     = (string) get_post_meta( $event_id, '_uc_event_date', true );
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
            return false;
        }
        $start = (string) get_post_meta( $event_id, '_uc_start_time', true );
        try {
            $at = new DateTime( $date . ' ' . ( preg_match( '/^\d{1,2}:\d{2}/', $start ) ? $start : '00:00' ), wp_timezone() );
        } catch ( Exception $e ) {
            return false;
        }
        return $at->getTimestamp() <= ( null === $now ? time() : (int) $now );
    }

    /** The box's number, or null when nothing was entered. */
    public static function box( $event_id ) {
        $v = get_post_meta( (int) $event_id, self::BOX_META, true );
        return ( '' === (string) $v ) ? null : max( 0, (int) $v );
    }

    /** Store the box's number; '' clears it. */
    public static function set_box( $event_id, $value ) {
        $value = trim( (string) $value );
        if ( '' === $value || ! is_numeric( $value ) ) {
            delete_post_meta( (int) $event_id, self::BOX_META );
            return;
        }
        update_post_meta( (int) $event_id, self::BOX_META, max( 0, (int) $value ) );
    }

    /** Every registration row of the event, any status. */
    public static function rows( $event_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'uc_rsvps';
        return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE event_id = %d", (int) $event_id ) );
    }

    /**
     * The event's attendance, and where it came from.
     *
     * @param int        $event_id
     * @param array|null $rows The event's rows, when the caller has read them.
     * @return array{attended:int|null,how:string,checked:int}
     *         how: 'count', 'name', 'box' or '' (unknown)
     */
    public static function figure( $event_id, $rows = null ) {
        $event_id = (int) $event_id;
        $rows     = null === $rows ? self::rows( $event_id ) : (array) $rows;
        $checked  = 0;
        foreach ( $rows as $r ) {
            if ( 'confirmed' === (string) $r->status && ! empty( $r->checked_in_at ) ) {
                $checked++;
            }
        }
        if ( 'count' === SFAF_Checkin::mode( $event_id ) ) {
            $n = SFAF_Checkin::attendance( $event_id );
            if ( null !== $n ) {
                return array( 'attended' => $n, 'how' => 'count', 'checked' => $checked );
            }
        }
        if ( $checked > 0 ) {
            return array( 'attended' => $checked, 'how' => 'name', 'checked' => $checked );
        }
        $box = self::box( $event_id );
        if ( null !== $box ) {
            return array( 'attended' => $box, 'how' => 'box', 'checked' => 0 );
        }
        return array( 'attended' => null, 'how' => '', 'checked' => 0 );
    }

    /** Whether anything is recorded: a check-in, an entered count or the box. */
    public static function is_recorded( $event_id ) {
        $f = self::figure( $event_id );
        return '' !== $f['how'];
    }

    /* =====================================================================
     * Deleting
     * ================================================================== */

    /** A started event with any registration row, any status, or an attendance number: it cannot be deleted. */
    public static function is_protected( $event_id ) {
        $event_id = (int) $event_id;
        if ( 'uc_event' !== get_post_type( $event_id ) || ! self::has_started( $event_id ) ) {
            return false;
        }
        if ( self::has_number( $event_id ) ) {
            return true;
        }
        global $wpdb;
        $table = $wpdb->prefix . 'uc_rsvps';
        return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE event_id = %d", $event_id ) ) > 0;
    }

    /** An attendance number on the event: the box, or a count entered in count mode. */
    public static function has_number( $event_id ) {
        $event_id = (int) $event_id;
        return null !== self::box( $event_id )
            || ( 'count' === SFAF_Checkin::mode( $event_id ) && null !== SFAF_Checkin::attendance( $event_id ) );
    }

    /** pre_trash_post: false refuses the deletion. */
    public static function refuse_trash( $check, $post ) {
        if ( null !== $check || ! $post || 'uc_event' !== $post->post_type ) {
            return $check;
        }
        return self::is_protected( (int) $post->ID ) ? false : $check;
    }

    /* =====================================================================
     * Where attendance is entered
     * ================================================================== */

    /** The RSVP page's check-in for an event that takes RSVPs here, else Edit event's box. */
    public static function entry_link( $event_id ) {
        $event_id = (int) $event_id;
        if ( ! self::takes_box( $event_id ) ) {
            return add_query_arg( 'event_id', $event_id, SFAF_Portal::link( 'rsvps' ) ) . '#uc-checkin';
        }
        return SFAF_Portal::link( 'events/edit/' . $event_id ) . '#uc-attendance';
    }

    /* =====================================================================
     * The reminder
     * ================================================================== */

    /** Stage and time from NUDGE_META. */
    public static function nudged( $event_id ) {
        $raw = (string) get_post_meta( (int) $event_id, self::NUDGE_META, true );
        $p   = explode( '|', $raw );
        return array( 'stage' => (int) $p[0], 'at' => isset( $p[1] ) ? (int) $p[1] : 0 );
    }

    /**
     * Events due a reminder now, each with its stage (1 the first, 2 the
     * follow-up). Nothing before DUE_HOUR site time.
     *
     * @param int|null $now
     * @return array<int,int> event id => stage
     */
    public static function due( $now = null ) {
        $now = null === $now ? time() : (int) $now;
        $tz  = wp_timezone();
        $day = new DateTime( '@' . $now );
        $day->setTimezone( $tz );
        $today = $day->format( 'Y-m-d' );
        $due_at = new DateTime( $today . ' ' . sprintf( '%02d:00', self::DUE_HOUR ), $tz );
        if ( $now < $due_at->getTimestamp() ) {
            return array();
        }
        $first_from = ( clone $day )->modify( '-' . self::LOOKBACK_DAYS . ' days' )->format( 'Y-m-d' );

        $q = new WP_Query( array(
            'post_type'      => 'uc_event',
            'post_status'    => 'publish',
            'posts_per_page' => 300,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'meta_query'     => array(
                array( 'key' => '_uc_event_date', 'value' => $today, 'compare' => '<', 'type' => 'DATE' ),
                array( 'key' => '_uc_event_date', 'value' => ( clone $day )->modify( '-60 days' )->format( 'Y-m-d' ), 'compare' => '>=', 'type' => 'DATE' ),
            ),
        ) );

        $out = array();
        foreach ( (array) $q->posts as $p ) {
            $id = (int) ( is_object( $p ) ? $p->ID : $p );
            if ( 'publish' !== get_post_status( $id ) || ! self::wanted( $id ) ) {
                continue;
            }
            $last = (string) get_post_meta( $id, '_uc_end_date', true );
            $date = (string) get_post_meta( $id, '_uc_event_date', true );
            $last = ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $last ) && $last > $date ) ? $last : $date;
            if ( $last >= $today ) {
                continue;
            }
            $n = self::nudged( $id );
            if ( 0 === $n['stage'] ) {
                if ( $last >= $first_from ) {
                    $out[ $id ] = 1;
                }
            } elseif ( 1 === $n['stage'] ) {
                $sent = new DateTime( '@' . $n['at'] );
                $sent->setTimezone( $tz );
                $follow = new DateTime( $sent->format( 'Y-m-d' ) . ' ' . sprintf( '%02d:00', self::DUE_HOUR ), $tz );
                $follow->modify( '+' . self::FOLLOW_UP_DAYS . ' days' );
                if ( $now >= $follow->getTimestamp() ) {
                    $out[ $id ] = 2;
                }
            }
        }
        return $out;
    }

    /** Not canceled, not excluded, not imported, and nothing recorded. */
    public static function wanted( $event_id ) {
        $event_id = (int) $event_id;
        return ! SFAF_Cancellation::is_cancelled( $event_id )
            && ! self::is_excluded( $event_id )
            && ! SFAF_Reminders::is_imported( $event_id )
            && ! self::is_recorded( $event_id );
    }

    /**
     * Who is told about one event: its notification list, or its creator
     * when that list is empty, and its teams' Change notifications people.
     *
     * @return array<string,int> lowercased email => user id (0 for a typed address)
     */
    public static function recipients( $event_id ) {
        $event_id = (int) $event_id;
        $out      = array();
        foreach ( SFAF_Reminders::notify_entries( $event_id ) as $email => $entry ) {
            $out[ (string) $email ] = (int) $entry['user_id'];
        }
        if ( ! $out ) {
            $c = SFAF_Access::creator( $event_id );
            if ( 'account' === $c['kind'] && is_email( $c['email'] ) ) {
                $out[ strtolower( trim( $c['email'] ) ) ] = (int) $c['id'];
            }
        }
        foreach ( SFAF_Team_Alerts::recipients( $event_id, 0 ) as $uid ) {
            $u = get_userdata( (int) $uid );
            if ( $u && is_email( $u->user_email ) ) {
                $key = strtolower( trim( $u->user_email ) );
                if ( ! isset( $out[ $key ] ) ) {
                    $out[ $key ] = (int) $uid;
                }
            }
        }
        return $out;
    }

    /**
     * One email listing one or more events.
     *
     * @param array<int,int> $events event id => stage
     * @return array{subject:string,html:string,text:string}
     */
    public static function message( $events ) {
        $stages = array_values( array_unique( array_map( 'intval', array_values( $events ) ) ) );
        $follow = array( 2 ) === $stages;
        $n      = count( $events );
        $html   = '';
        $text   = '';
        if ( 1 === $n ) {
            $id      = (int) key( $events );
            $title   = wp_specialchars_decode( get_the_title( $id ) ?: '(untitled event)', ENT_QUOTES );
            $subject = ( $follow ? 'Still needed: ' : '' ) . 'How many came to ' . $title . '?';
            $html   .= SFAF_Email::heading( $title );
            $text   .= $title . "\n";
            $when    = self::when( $id );
            if ( '' !== $when ) {
                $html .= SFAF_Email::para( esc_html( $when ) );
                $text .= $when . "\n";
            }
            $line  = 'No attendance is recorded for this event. Enter how many people came.';
            $html .= SFAF_Email::para( esc_html( $line ) );
            $text .= "\n" . $line . "\n";
            $link  = self::entry_link( $id );
            $html .= SFAF_Email::button( $link, 'Record attendance' );
            $text .= "\nRecord attendance: " . $link . "\n";
        } else {
            $subject = ( $follow ? 'Still needed: ' : '' ) . 'Attendance for ' . $n . ' events';
            $line    = 'No attendance is recorded for these events. Enter how many people came to each.';
            $html   .= SFAF_Email::heading( 'Attendance for ' . $n . ' events' );
            $html   .= SFAF_Email::para( esc_html( $line ) );
            $text   .= 'Attendance for ' . $n . " events\n\n" . $line . "\n";
            foreach ( $events as $id => $stage ) {
                $title = wp_specialchars_decode( get_the_title( (int) $id ) ?: '(untitled event)', ENT_QUOTES );
                $when  = self::when( (int) $id );
                $link  = self::entry_link( (int) $id );
                $html .= SFAF_Email::label( $title );
                $text .= "\n" . $title . "\n";
                if ( '' !== $when ) {
                    $html .= SFAF_Email::para( esc_html( $when ) );
                    $text .= $when . "\n";
                }
                $html .= SFAF_Email::link_para( $link, 'Record attendance' );
                $text .= 'Record attendance: ' . $link . "\n";
            }
        }
        $last = $follow ? 'This is the last reminder.' : ( array( 1 ) === $stages ? 'If nothing is recorded, one more reminder goes out in ' . self::FOLLOW_UP_DAYS . ' days.' : '' );
        if ( '' !== $last ) {
            $html .= SFAF_Email::rule() . SFAF_Email::small_para( esc_html( $last ) );
            $text .= "\n" . $last . "\n";
        }
        return array(
            'subject' => $subject,
            'html'    => SFAF_Email::shell( $subject, $html ),
            'text'    => $text,
        );
    }

    /** "Tuesday, Dec. 9, 2026, 6–7:30 p.m." */
    private static function when( $event_id ) {
        $day   = (string) get_post_meta( (int) $event_id, '_uc_event_date', true );
        $start = (string) get_post_meta( (int) $event_id, '_uc_start_time', true );
        $end   = (string) get_post_meta( (int) $event_id, '_uc_end_time', true );
        $date  = '' !== $day ? sfaf_ap_date( $day, 'full' ) : '';
        $time  = '' !== $start ? sfaf_ap_time_range( $start, $end ) : '';
        return trim( $date . ( '' !== $time ? ', ' . $time : '' ), ', ' );
    }

    /**
     * The pass, for SFAF_Cron. Each person's events are claimed in the
     * reminder ledger first, one row per event, so a second pass sends
     * nothing twice; then one email per person.
     *
     * @return array{status:string,summary:string,counts:array}
     */
    public static function run( $now = null ) {
        $counts = array( 'events' => 0, 'people' => 0, 'sent' => 0, 'already' => 0 );
        $due    = self::due( $now );
        $per    = array();
        $per_claims = array();
        foreach ( $due as $event_id => $stage ) {
            $counts['events']++;
            foreach ( self::recipients( $event_id ) as $email => $uid ) {
                $claim = SFAF_Reminders::claim_key( $event_id, 'attendance' . $stage . '|' . $email, $email, 'attendance' );
                if ( ! $claim ) {
                    $counts['already']++;
                    continue;
                }
                $per[ $email ][ $event_id ] = $stage;
                $per_claims[ $email ][]     = (int) $claim['id'];
            }
            update_post_meta( $event_id, self::NUDGE_META, $stage . '|' . ( null === $now ? time() : (int) $now ) );
        }
        foreach ( $per as $email => $events ) {
            $counts['people']++;
            $mail = self::message( $events );
            SFAF_Email::about( (int) key( $events ), 'attendance' );
            $sent = SFAF_Email::send( $email, $mail['subject'], $mail['html'], $mail['text'] );
            foreach ( $per_claims[ $email ] as $row ) {
                SFAF_Reminders::finish_row( $row, $sent ? 'sent' : 'failed' );
            }
            if ( $sent ) {
                $counts['sent']++;
            }
        }
        if ( ! $counts['events'] ) {
            return array( 'status' => 'ok', 'summary' => 'Nothing due: every recent event has its attendance recorded or has had its reminders.', 'counts' => $counts );
        }
        return array(
            'status'  => 'ok',
            'summary' => sprintf(
                '%d event%s without attendance: %d email%s sent to %d %s, %d already recorded.',
                $counts['events'], 1 === $counts['events'] ? '' : 's',
                $counts['sent'], 1 === $counts['sent'] ? '' : 's',
                $counts['people'], 1 === $counts['people'] ? 'person' : 'people',
                $counts['already']
            ),
            'counts'  => $counts,
        );
    }
}
