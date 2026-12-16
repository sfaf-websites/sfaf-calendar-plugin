<?php
/**
 * THE ANALYTICS PAGE'S FIGURES (3.153.0). It replaced the 3.152.0 Reports
 * page and counts with its calculations: SFAF_Reports::tally() is the one
 * place an event's figures come from. Numbers only: no registrant's name,
 * email or phone is ever in what this returns, on screen, in the CSV or the
 * PDF.
 *
 * WHO SEES WHAT (scope()):
 *   all     a calendar admin: every event, any organizer, series or category
 *   teams   anybody else whose teams have organizers (SFAF_Teams::
 *           organizers_for_user()): the events of those organizers, and only
 *           those organizers, their series and their categories to filter by
 *   own     anybody else: the events SFAF_Portal::user_can_edit_event() gives
 *           them, as the Reports page did
 * Team organizers grant nothing but this view. A filter outside the person's
 * choices is ignored, so the scope can only be narrowed.
 *
 * WHICH EVENTS: published, not ticked Exclude from reports, dated in the
 * range, matching every filter. Held, canceled and upcoming are tally()'s.
 *
 * MESSAGES are counted by the day they were sent, within the range and not
 * after today, about an event in scope that matches the filters, whatever
 * that event's own date. Emails from uc_message_log, which began with
 * 3.153.0 (SFAF_Email::log_since()); texts and WhatsApp messages from
 * uc_text_messages, which began with 3.144.0 and runs from its first row.
 * Nothing before those days is estimated: a range reaching back further says
 * from when the counts run, and a comparison with a time before them is not
 * made.
 *
 * THIS FY COMPARES WITH THE SAME PERIOD OF LAST FY: July 1 of the year
 * before to the same day a year ago, with the same filters.
 *
 * GAPS: see gaps(). The two thresholds are Mark's, 2026-12-16.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SFAF_Analytics {

    /** Few or no registrations: fewer than this many... */
    const LOW_REGS   = 5;
    /** ...within this many days of the event. */
    const LOW_DAYS   = 3;
    /** Published late: live less than this many days before it started. */
    const LATE_DAYS  = 7;
    /** High no-show rate: this share of registrants or more did not come... */
    const NOSHOW_PCT = 40;
    /** ...in a series with at least this many registrations in the range. */
    const NOSHOW_MIN = 10;
    /** Unanswered replies: unread this many days after they came in. */
    const REPLY_DAYS = 3;

    /** The ranges offered, in the order the select lists them. */
    const RANGES = array( 'this_month' => 'This month', 'this_fy' => 'This FY', 'last_fy' => 'Last FY', 'custom' => 'Custom' );

    /** The drill-down lists' titles, by key. */
    const LISTS = array(
        'held'      => 'Events held',
        'attended'  => 'Events with attendance recorded',
        'unique'    => 'Events checked in by name',
        'rate'      => 'Events checked in by name',
        'walkins'   => 'Events with walk-ins',
        'canceled'  => 'Canceled events',
        'here'      => 'Events taking RSVPs here',
        'email'     => 'Events with emails sent',
        'sms'       => 'Events with texts sent',
        'whatsapp'  => 'Events with WhatsApp messages sent',
        'lang-en'   => 'Events in English',
        'lang-es'   => 'Events in Spanish',
        'gap-unrecorded' => 'No attendance recorded',
        'gap-nocheckin'  => 'RSVPs but no check-in',
        'gap-late'       => 'Published late',
        'gap-lowregs'    => 'Few or no registrations',
        'gap-nopicture'  => 'No picture',
        'gap-noshow'     => 'High no-show rate',
        'gap-replies'    => 'Unanswered replies',
        'gap-full'       => 'Full or waitlisted',
    );

    /** Request memo: scope_ids() per person. */
    private static $memo = array();

    /* =====================================================================
     * Who sees what
     * ================================================================== */

    /**
     * @return array{how:string,organizers:int[],label:string}
     */
    public static function scope( $user_id ) {
        $user_id = (int) $user_id;
        if ( 'admin' === SFAF_Portal::get_role( $user_id ) ) {
            return array( 'how' => 'all', 'organizers' => array(), 'label' => 'All of SFAF' );
        }
        $orgs = SFAF_Teams::organizers_for_user( $user_id );
        if ( $orgs ) {
            $names = array();
            foreach ( $orgs as $tid ) {
                $t = SFAF_Organizers::get( $tid );
                if ( $t ) {
                    $names[ (int) $tid ] = html_entity_decode( (string) $t->name, ENT_QUOTES, 'UTF-8' );
                }
            }
            uasort( $names, 'strcasecmp' );
            return array( 'how' => 'teams', 'organizers' => array_keys( $names ), 'label' => implode( ', ', $names ) );
        }
        return array( 'how' => 'own', 'organizers' => array(), 'label' => 'Your events' );
    }

    /** Whether one event is in a person's scope. */
    public static function in_scope( $scope, $event_id, $user_id ) {
        if ( 'all' === $scope['how'] ) {
            return true;
        }
        if ( 'teams' === $scope['how'] ) {
            foreach ( SFAF_Organizers::for_event( (int) $event_id ) as $t ) {
                if ( in_array( (int) $t->term_id, $scope['organizers'], true ) ) {
                    return true;
                }
            }
            return false;
        }
        return SFAF_Portal::user_can_edit_event( (int) $user_id, (int) $event_id );
    }

    /**
     * Every event a person's Analytics can count, any date: published, not
     * excluded, in scope. Memoized for the request.
     *
     * @return int[]
     */
    public static function scope_ids( $user_id ) {
        $user_id = (int) $user_id;
        if ( isset( self::$memo[ $user_id ] ) ) {
            return self::$memo[ $user_id ];
        }
        $scope = self::scope( $user_id );
        $q     = new WP_Query( array(
            'post_type'      => 'uc_event',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ) );
        $ids = array_map( function ( $p ) { return (int) ( is_object( $p ) ? $p->ID : $p ); }, (array) $q->posts );
        if ( $ids && function_exists( '_prime_post_caches' ) ) {
            _prime_post_caches( $ids, true, true );
        }
        $out = array();
        foreach ( $ids as $id ) {
            if ( 'publish' !== get_post_status( $id ) || SFAF_Attendance::is_excluded( $id ) || ! self::in_scope( $scope, $id, $user_id ) ) {
                continue;
            }
            $out[] = $id;
        }
        self::$memo[ $user_id ] = $out;
        return $out;
    }

    /** Forget the memo: a check that changes events between two calls. */
    public static function forget() {
        self::$memo = array();
    }

    /**
     * What a person may filter by: every organizer, series and category for
     * an admin; otherwise their scope's organizers and the series and
     * categories of the events in scope.
     *
     * @return array{organizer:array<int,string>,series:array<int,string>,category:array<int,string>}
     */
    public static function choices( $user_id ) {
        $scope = self::scope( $user_id );
        $out   = array( 'organizer' => array(), 'series' => array(), 'category' => array() );
        $name  = function ( $t ) { return html_entity_decode( (string) $t->name, ENT_QUOTES, 'UTF-8' ); };
        if ( 'all' === $scope['how'] ) {
            foreach ( SFAF_Organizers::all() as $t ) { $out['organizer'][ (int) $t->term_id ] = $name( $t ); }
            foreach ( SFAF_Series::all() as $t ) { $out['series'][ (int) $t->term_id ] = $name( $t ); }
            foreach ( SFAF_Categories::all() as $t ) { $out['category'][ (int) $t->term_id ] = $name( $t ); }
        } else {
            foreach ( self::scope_ids( $user_id ) as $id ) {
                foreach ( SFAF_Organizers::for_event( $id ) as $t ) {
                    if ( 'own' === $scope['how'] || in_array( (int) $t->term_id, $scope['organizers'], true ) ) {
                        $out['organizer'][ (int) $t->term_id ] = $name( $t );
                    }
                }
                $s = SFAF_Series::for_event( $id );
                if ( $s ) {
                    $out['series'][ (int) $s->term_id ] = $name( $s );
                }
                foreach ( self::terms( $id, SFAF_Categories::TAXONOMY ) as $t ) {
                    $out['category'][ (int) $t->term_id ] = $name( $t );
                }
            }
            if ( 'teams' === $scope['how'] ) {
                foreach ( $scope['organizers'] as $tid ) {
                    $t = SFAF_Organizers::get( $tid );
                    if ( $t ) {
                        $out['organizer'][ (int) $tid ] = $name( $t );
                    }
                }
            }
        }
        foreach ( $out as $k => $list ) {
            uasort( $list, 'strcasecmp' );
            $out[ $k ] = $list;
        }
        return $out;
    }

    /** An event's terms in one taxonomy. */
    private static function terms( $event_id, $tax ) {
        $t = wp_get_post_terms( (int) $event_id, $tax );
        return ( is_wp_error( $t ) || ! is_array( $t ) ) ? array() : $t;
    }

    /* =====================================================================
     * The view: range, filters, list
     * ================================================================== */

    /**
     * The view asked for, cleaned. Filters are checked against the person's
     * choices in data(), not here.
     *
     * @param array  $in    $_GET, or a check's array.
     * @param string $today Y-m-d, for a check; the site's today otherwise.
     * @return array
     */
    public static function args( $in, $today = '' ) {
        $in    = is_array( $in ) ? $in : array();
        $today = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $today ) ? $today : current_time( 'Y-m-d' );
        $get   = function ( $k ) use ( $in ) { return isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? trim( (string) $in[ $k ] ) : ''; };
        $range = $get( 'range' );
        $range = isset( self::RANGES[ $range ] ) ? $range : 'this_fy';
        $bad   = false;
        $from  = $to = '';
        if ( 'custom' === $range ) {
            $from = $get( 'from' );
            $to   = $get( 'to' );
            $date = '/^\d{4}-\d{2}-\d{2}$/';
            if ( ! preg_match( $date, $from ) || ! preg_match( $date, $to ) || $from > $to ) {
                $bad   = true;
                $range = 'this_fy';
            }
        }
        if ( 'this_month' === $range ) {
            $from = substr( $today, 0, 8 ) . '01';
            $to   = date( 'Y-m-t', strtotime( $from . ' 12:00:00' ) );
        } elseif ( 'this_fy' === $range || 'last_fy' === $range ) {
            list( $from, $to ) = SFAF_Reports::fiscal_year( 'last_fy' === $range ? 'last' : 'this', $today );
        }
        $list = strtolower( $get( 'list' ) );
        if ( ! isset( self::LISTS[ $list ] ) && ! preg_match( '/^(organizer|series)-\d+$|^(organizer|series)-none$/', $list ) ) {
            $list = '';
        }
        return array(
            'range'     => $range,
            'from'      => $from,
            'to'        => $to,
            'today'     => $today,
            'organizer' => max( 0, (int) $get( 'organizer' ) ),
            'series'    => max( 0, (int) $get( 'series' ) ),
            'category'  => max( 0, (int) $get( 'category' ) ),
            'list'      => $list,
            'events'    => '1' === $get( 'events' ),
            'bad_dates' => $bad,
            // The moment "within 3 days" and "3 days old" are measured from.
            'now'       => time(),
        );
    }

    /** The query arguments that draw a view, for a link or a form. */
    public static function query( $a, $change = array() ) {
        $a   = array_merge( $a, $change );
        $out = array( 'range' => $a['range'] );
        if ( 'custom' === $a['range'] ) {
            $out['from'] = $a['from'];
            $out['to']   = $a['to'];
        }
        foreach ( array( 'organizer', 'series', 'category' ) as $k ) {
            if ( ! empty( $a[ $k ] ) ) {
                $out[ $k ] = (int) $a[ $k ];
            }
        }
        if ( ! empty( $a['list'] ) ) {
            $out['list'] = $a['list'];
        }
        return $out;
    }

    /** The page's address for a view. */
    public static function url( $a, $change = array(), $anchor = '' ) {
        return add_query_arg( self::query( $a, $change ), SFAF_Portal::link( 'analytics' ) ) . $anchor;
    }

    /** Whether an event matches the view's organizer, series and category. */
    private static function matches( $a, $id ) {
        if ( $a['organizer'] && ! in_array( (int) $a['organizer'], wp_list_pluck( SFAF_Organizers::for_event( $id ), 'term_id' ), false ) ) {
            return false;
        }
        if ( $a['series'] && (int) $a['series'] !== SFAF_Series::id_for_event( $id ) ) {
            return false;
        }
        if ( $a['category'] && ! in_array( (int) $a['category'], array_map( 'intval', wp_list_pluck( self::terms( $id, SFAF_Categories::TAXONOMY ), 'term_id' ) ), true ) ) {
            return false;
        }
        return true;
    }

    /**
     * The events counted: in scope, matching the filters, dated from..to.
     *
     * @return int[]
     */
    public static function event_ids( $a, $user_id, $from = null, $to = null ) {
        $from = null === $from ? $a['from'] : $from;
        $to   = null === $to ? $a['to'] : $to;
        $out  = array();
        foreach ( self::scope_ids( $user_id ) as $id ) {
            $date = (string) get_post_meta( $id, '_uc_event_date', true );
            if ( $date < $from || $date > $to || ! self::matches( $a, $id ) ) {
                continue;
            }
            $out[] = $id;
        }
        return $out;
    }

    /* =====================================================================
     * Messages
     * ================================================================== */

    /**
     * The day each kind of message began to be recorded: email, text (texts
     * and WhatsApp share one record). '' when nothing is recorded yet.
     */
    public static function counted_since() {
        global $wpdb;
        $first = (string) $wpdb->get_var( 'SELECT created_at FROM ' . SFAF_Text_Inbox::table() . " WHERE direction = 'out' ORDER BY created_at ASC LIMIT 1" );
        return array(
            'email' => SFAF_Email::log_since(),
            'text'  => preg_match( '/^\d{4}-\d{2}-\d{2}/', $first ) ? substr( $first, 0, 10 ) : '',
        );
    }

    /**
     * Messages sent from..to (never after today) about the given events.
     *
     * @param int[] $ids
     * @return array{email:int,sms:int,whatsapp:int,by:array<int,array>}
     *         by: event id => array( email, sms, whatsapp )
     */
    public static function messages( $ids, $from, $to, $today ) {
        global $wpdb;
        $to   = min( $to, $today );
        $out  = array( 'email' => 0, 'sms' => 0, 'whatsapp' => 0, 'by' => array() );
        if ( $from > $to || ! $ids ) {
            return $out;
        }
        $want = array_fill_keys( array_map( 'intval', $ids ), true );
        $lo   = $from . ' 00:00:00';
        $hi   = $to . ' 23:59:59';
        $add  = function ( $event, $kind ) use ( &$out, $want ) {
            $event = (int) $event;
            if ( ! isset( $want[ $event ] ) ) {
                return;
            }
            $out[ $kind ]++;
            if ( ! isset( $out['by'][ $event ] ) ) {
                $out['by'][ $event ] = array( 'email' => 0, 'sms' => 0, 'whatsapp' => 0 );
            }
            $out['by'][ $event ][ $kind ]++;
        };
        $mail = (array) $wpdb->get_results( $wpdb->prepare(
            'SELECT event_id, sent_at FROM ' . $wpdb->prefix . SFAF_Email::LOG_TABLE . " WHERE channel = 'email' AND sent_at >= %s AND sent_at <= %s",
            $lo, $hi
        ) );
        foreach ( $mail as $r ) {
            $add( $r->event_id, 'email' );
        }
        $texts = (array) $wpdb->get_results( $wpdb->prepare(
            'SELECT event_id, channel, created_at FROM ' . SFAF_Text_Inbox::table() . " WHERE direction = 'out' AND created_at >= %s AND created_at <= %s",
            $lo, $hi
        ) );
        foreach ( $texts as $r ) {
            $add( $r->event_id, 'whatsapp' === (string) $r->channel ? 'whatsapp' : 'sms' );
        }
        return $out;
    }

    /* =====================================================================
     * Everything the page says
     * ================================================================== */

    /**
     * @param int   $user_id
     * @param array $a args(), already cleaned.
     * @return array
     */
    public static function data( $user_id, $a ) {
        $user_id = (int) $user_id;
        $scope   = self::scope( $user_id );
        $choices = self::choices( $user_id );
        // A filter outside the person's choices is dropped: the scope only narrows.
        foreach ( array( 'organizer', 'series', 'category' ) as $k ) {
            if ( $a[ $k ] && ! isset( $choices[ $k ][ $a[ $k ] ] ) ) {
                $a[ $k ] = 0;
            }
        }
        $ids     = self::event_ids( $a, $user_id );
        $tally   = SFAF_Reports::tally( $ids );
        $t       = $tally['totals'];
        $any     = array_values( array_filter( self::scope_ids( $user_id ), function ( $id ) use ( $a ) { return self::matches( $a, $id ); } ) );
        $msgs    = self::messages( $any, $a['from'], $a['to'], $a['today'] );
        $since   = self::counted_since();

        $d = array(
            'args'    => $a,
            'scope'   => $scope,
            'choices' => $choices,
            'range'   => SFAF_Reports::range_label( $a['from'], $a['to'] ),
            'filters' => self::filter_chips( $a, $choices ),
            'totals'  => $t,
            'tally'   => $tally,
            'msgs'    => $msgs,
            'since'   => $since,
            'prev'    => null,
        );

        // This FY: the same period of last FY, to the same day.
        if ( 'this_fy' === $a['range'] ) {
            $p_from = ( (int) substr( $a['from'], 0, 4 ) - 1 ) . substr( $a['from'], 4 );
            $p_to   = date( 'Y-m-d', strtotime( $a['today'] . ' 12:00:00 -1 year' ) );
            $p_to   = min( $p_to, ( (int) substr( $a['to'], 0, 4 ) - 1 ) . substr( $a['to'], 4 ) );
            $p      = SFAF_Reports::tally( self::event_ids( $a, $user_id, $p_from, $p_to ) );
            $d['prev'] = array(
                'from'   => $p_from,
                'to'     => $p_to,
                'totals' => $p['totals'],
                'msgs'   => self::messages( $any, $p_from, $p_to, $p_to ),
            );
        }

        $d['tiles']  = self::tiles( $d );
        $d['charts'] = self::charts( $d, $user_id );
        $d['table']  = self::table( $d, $user_id );
        $d['gaps']   = self::gaps( $d, $user_id );
        $d['notes']  = self::notes( $d );
        $d['list']   = '' !== $a['list'] ? self::listing( $d, $a['list'], $user_id ) : null;
        $d['events'] = self::listing( $d, 'held', $user_id );
        return $d;
    }

    /** The active filters as chips: kind, label, the view without it. */
    private static function filter_chips( $a, $choices ) {
        $out   = array();
        $names = array( 'organizer' => 'Organizer', 'series' => 'Series', 'category' => 'Category' );
        foreach ( $names as $k => $label ) {
            if ( $a[ $k ] && isset( $choices[ $k ][ $a[ $k ] ] ) ) {
                $out[] = array( 'kind' => $k, 'label' => $label, 'name' => $choices[ $k ][ $a[ $k ] ], 'without' => self::query( $a, array( $k => 0, 'list' => '' ) ) );
            }
        }
        return $out;
    }

    /** A whole number, grouped. */
    private static function n( $v ) {
        return number_format_i18n( (int) $v );
    }

    /**
     * The twelve tiles: key => label, value (as shown), raw, list, delta.
     * delta: null when not comparing; else array( text, raw ).
     */
    private static function tiles( $d ) {
        $t    = $d['totals'];
        $m    = $d['msgs'];
        $dash = "\xE2\x80\x93";
        $pct  = function ( $v ) use ( $dash ) { return null === $v ? $dash : $v . '%'; };
        $tiles = array(
            'held'     => array( 'Events held', self::n( $t['held'] ), $t['held'], 'held' ),
            'attended' => array( 'Total attendance', self::n( $t['attended'] ), $t['attended'], 'attended' ),
            'unique'   => array( 'Unique people', self::n( $t['unique'] ), $t['unique'], 'unique' ),
            'average'  => array( 'Average attendance', null === $t['average'] ? $dash : number_format_i18n( $t['average'], 1 ), $t['average'], 'attended' ),
            'rate'     => array( 'Attendance rate', $pct( $t['rate'] ), $t['rate'], 'rate' ),
            'walkins'  => array( 'Walk-ins', self::n( $t['walkins'] ), $t['walkins'], 'walkins' ),
            'hours'    => array( 'Hours of programming', number_format_i18n( $t['hours'], 1 ), $t['hours'], 'held' ),
            'canceled' => array( 'Canceled', self::n( $t['canceled'] ), $t['canceled'], 'canceled' ),
            'here'     => array( 'Taking RSVPs here', $pct( $t['here_pct'] ), $t['here_pct'], 'here' ),
            'email'    => array( 'Emails sent', self::n( $m['email'] ), $m['email'], 'email' ),
            'sms'      => array( 'Texts sent', self::n( $m['sms'] ), $m['sms'], 'sms' ),
            'whatsapp' => array( 'WhatsApp messages sent', self::n( $m['whatsapp'] ), $m['whatsapp'], 'whatsapp' ),
        );
        $out = array();
        foreach ( $tiles as $k => $v ) {
            $out[ $k ] = array( 'label' => $v[0], 'value' => $v[1], 'raw' => $v[2], 'list' => $v[3], 'delta' => null );
        }
        if ( ! $d['prev'] ) {
            return $out;
        }
        $p  = $d['prev']['totals'];
        $pm = $d['prev']['msgs'];
        $before = array(
            'held' => $p['held'], 'attended' => $p['attended'], 'unique' => $p['unique'], 'average' => $p['average'],
            'rate' => $p['rate'], 'walkins' => $p['walkins'], 'hours' => $p['hours'], 'canceled' => $p['canceled'],
            'here' => $p['here_pct'], 'email' => $pm['email'], 'sms' => $pm['sms'], 'whatsapp' => $pm['whatsapp'],
        );
        $since = array( 'email' => $d['since']['email'], 'sms' => $d['since']['text'], 'whatsapp' => $d['since']['text'] );
        foreach ( $out as $k => $tile ) {
            // A message count from before its record began is not a number to compare with.
            if ( isset( $since[ $k ] ) && ( '' === $since[ $k ] || $since[ $k ] > $d['prev']['from'] ) ) {
                $out[ $k ]['delta'] = array( 'text' => 'Not recorded last FY', 'raw' => null );
                continue;
            }
            $was = $before[ $k ];
            if ( null === $tile['raw'] || null === $was ) {
                $out[ $k ]['delta'] = array( 'text' => 'No figure for last FY', 'raw' => null );
                continue;
            }
            $diff = round( (float) $tile['raw'] - (float) $was, 1 );
            $unit = in_array( $k, array( 'rate', 'here' ), true ) ? ( 1.0 === abs( $diff ) ? ' point' : ' points' ) : '';
            $num  = in_array( $k, array( 'average', 'hours' ), true ) ? number_format_i18n( abs( $diff ), 1 ) : number_format_i18n( abs( $diff ) );
            $out[ $k ]['delta'] = array(
                'text' => 0.0 === (float) $diff ? 'Same as last FY to date' : ( $diff > 0 ? '+' : "\xE2\x88\x92" ) . $num . $unit . ' on last FY to date',
                'raw'  => $diff,
            );
        }
        return $out;
    }

    /** The month an event falls in, Y-m. */
    private static function month_of( $date ) {
        return substr( (string) $date, 0, 7 );
    }

    /**
     * The five charts. Each: title, bars (label, value, shown, href or list),
     * and optional note. Attendance by organizer becomes by series once an
     * organizer is chosen.
     */
    private static function charts( $d, $user_id ) {
        $a  = $d['args'];
        $ev = $d['tally']['events'];
        $t  = $d['totals'];

        // Attendance by month: every month of the range up to today.
        $months = array();
        $last   = min( self::month_of( $a['to'] ), self::month_of( $a['today'] ) );
        for ( $m = self::month_of( $a['from'] ); $m <= $last && count( $months ) < 120; $m = date( 'Y-m', strtotime( $m . '-01 12:00:00 +1 month' ) ) ) {
            $months[ $m ] = 0;
        }
        foreach ( $ev as $e ) {
            if ( 'held' === $e['state'] && null !== $e['attended'] ) {
                $k = self::month_of( $e['date'] );
                $months[ $k ] = ( isset( $months[ $k ] ) ? $months[ $k ] : 0 ) + (int) $e['attended'];
            }
        }
        ksort( $months );
        if ( count( $months ) > 36 ) {
            $months = array_filter( $months );
        }
        $bars = array();
        foreach ( $months as $m => $v ) {
            $first = $m . '-01';
            $end   = date( 'Y-m-t', strtotime( $first . ' 12:00:00' ) );
            $bars[] = array(
                'label' => sfaf_ap_date( $first, 'month_year' ),
                'value' => $v,
                'shown' => self::n( $v ),
                'href'  => self::query( $a, array( 'range' => 'custom', 'from' => max( $first, $a['from'] ), 'to' => min( $end, $a['to'] ), 'list' => '' ) ),
            );
        }
        $charts = array( 'month' => array( 'title' => 'Attendance by month', 'bars' => $bars, 'note' => '' ) );

        // By organizer, or by series once an organizer is chosen.
        $groups = self::groups( $d, $user_id );
        $bars   = array();
        foreach ( $groups['rows'] as $g ) {
            $bars[] = array(
                'label' => $g['name'],
                'value' => $g['attended'],
                'shown' => self::n( $g['attended'] ),
                'href'  => $g['id'] ? self::query( $a, array( $groups['kind'] => $g['id'], 'list' => '' ) ) : null,
                'list'  => $g['id'] ? null : $groups['kind'] . '-none',
            );
        }
        usort( $bars, function ( $x, $y ) { return $y['value'] - $x['value'] ?: strcasecmp( $x['label'], $y['label'] ); } );
        $charts['group'] = array(
            'title' => 'series' === $groups['kind'] ? 'Attendance by series' : 'Attendance by organizer',
            'bars'  => $bars,
            'note'  => $groups['shared'] ? 'An event with more than one organizer counts for each.' : '',
        );

        // Language, updates chosen, how people came.
        $lang = array();
        foreach ( array( 'en' => 'English', 'es' => 'Spanish' ) as $k => $label ) {
            $l      = $t['lang'][ $k ];
            $lang[] = array(
                'label' => $label,
                'value' => $l['attended'],
                'shown' => self::n( $l['attended'] ) . ' at ' . self::n( $l['events'] ) . ( 1 === $l['events'] ? ' event' : ' events' ),
                'list'  => 'lang-' . $k,
            );
        }
        $charts['lang'] = array( 'title' => 'Language', 'bars' => $lang, 'note' => '' );

        $chose = array();
        $names = array( 'email' => 'Email only', 'sms' => 'Text', 'whatsapp' => 'WhatsApp', 'none' => 'No updates' );
        $all   = array_sum( $t['chose'] );
        foreach ( $names as $k => $label ) {
            if ( 'none' === $k && ! $t['chose']['none'] ) {
                continue;
            }
            $chose[] = array( 'label' => $label, 'value' => $t['chose'][ $k ], 'shown' => self::n( $t['chose'][ $k ] ) . self::share( $t['chose'][ $k ], $all ) );
        }
        $charts['chose'] = array( 'title' => 'Updates chosen', 'bars' => $chose, 'note' => '' );

        $reg   = $t['rate_in'];
        $walk  = 0;
        foreach ( $ev as $e ) {
            if ( 'held' === $e['state'] && 'name' === $e['how'] ) {
                $walk += (int) $e['walkins'];
            }
        }
        $came = array(
            array( 'label' => 'Registered', 'value' => $reg, 'shown' => self::n( $reg ) . self::share( $reg, $reg + $walk ) ),
            array( 'label' => 'Walk-in', 'value' => $walk, 'shown' => self::n( $walk ) . self::share( $walk, $reg + $walk ), 'list' => 'walkins' ),
        );
        $charts['came'] = array(
            'title' => 'How people came',
            'bars'  => $came,
            'note'  => $t['entered'] ? 'People counted as a number are not in this split.' : '',
        );
        return $charts;
    }

    /** ", 40%", or nothing when the whole is 0. */
    private static function share( $part, $whole ) {
        return $whole ? ', ' . (int) round( 100 * $part / $whole ) . '%' : '';
    }

    /**
     * Held events grouped by organizer, or by series once an organizer is
     * chosen: events, attended, unique people, rate, and the ids behind each.
     *
     * @return array{kind:string,rows:array,shared:bool}
     */
    private static function groups( $d, $user_id ) {
        $a       = $d['args'];
        $kind    = $a['organizer'] ? 'series' : 'organizer';
        $choices = $d['choices'][ $kind ];
        $acc     = array();
        $shared  = false;
        foreach ( $d['tally']['events'] as $id => $e ) {
            if ( 'held' !== $e['state'] ) {
                continue;
            }
            $keys = array();
            if ( 'series' === $kind ) {
                $sid    = SFAF_Series::id_for_event( $id );
                $keys[] = $sid && isset( $choices[ $sid ] ) ? $sid : 0;
            } else {
                $orgs = SFAF_Organizers::for_event( $id );
                foreach ( $orgs as $o ) {
                    if ( isset( $choices[ (int) $o->term_id ] ) ) {
                        $keys[] = (int) $o->term_id;
                    }
                }
                if ( count( $keys ) > 1 ) {
                    $shared = true;
                }
                if ( ! $keys && ! $orgs ) {
                    $keys[] = 0;
                }
            }
            foreach ( $keys as $k ) {
                if ( ! isset( $acc[ $k ] ) ) {
                    $acc[ $k ] = array( 'id' => $k, 'name' => $k ? $choices[ $k ] : ( 'series' === $kind ? 'No series' : 'No organizer' ),
                        'events' => 0, 'attended' => 0, 'people' => array(), 'ahead' => 0, 'came' => 0, 'ids' => array() );
                }
                $acc[ $k ]['events']++;
                $acc[ $k ]['attended'] += (int) $e['attended'];
                $acc[ $k ]['ids'][]     = $id;
                foreach ( $e['people'] as $p ) {
                    $acc[ $k ]['people'][ $p ] = true;
                }
                if ( 'name' === $e['how'] ) {
                    $acc[ $k ]['ahead'] += (int) $e['registered'];
                    $acc[ $k ]['came']  += (int) $e['came'];
                }
            }
        }
        $rows = array();
        foreach ( $acc as $g ) {
            $g['unique'] = count( $g['people'] );
            $g['rate']   = $g['ahead'] ? (int) round( 100 * $g['came'] / $g['ahead'] ) : null;
            unset( $g['people'] );
            $rows[] = $g;
        }
        usort( $rows, function ( $x, $y ) {
            if ( ! $x['id'] !== ! $y['id'] ) {
                return $x['id'] ? -1 : 1;
            }
            return $y['attended'] - $x['attended'] ?: strcasecmp( $x['name'], $y['name'] );
        } );
        return array( 'kind' => $kind, 'rows' => $rows, 'shared' => $shared );
    }

    /** The table: the same groups as the chart, with their links. */
    private static function table( $d, $user_id ) {
        $g   = self::groups( $d, $user_id );
        $a   = $d['args'];
        foreach ( $g['rows'] as $i => $r ) {
            $g['rows'][ $i ]['href'] = $r['id'] ? self::query( $a, array( $g['kind'] => $r['id'], 'list' => '' ) ) : null;
            $g['rows'][ $i ]['list'] = $g['kind'] . '-' . ( $r['id'] ? $r['id'] : 'none' );
        }
        return $g;
    }

    /* =====================================================================
     * Gaps
     * ================================================================== */

    /**
     * Each gap: label, count, unit ('event' or 'series'), and the event ids
     * behind it, with what each row's list shows.
     *
     *   unrecorded  held, nothing recorded: no check-in, no count, no box
     *   nocheckin   held, registered ahead, nobody checked in, and no count
     *               entered in its place
     *   late        not canceled, published (its post date) less than
     *               LATE_DAYS before it started
     *   lowregs     not canceled, taking RSVPs here, starting within
     *               LOW_DAYS from now, fewer than LOW_REGS registered ahead
     *   nopicture   not canceled, nothing draws a picture for it: its own,
     *               its platform's or its series' (SFAF_No_Picture)
     *   noshow      series whose held events checked in by name had
     *               NOSHOW_MIN registrations or more, NOSHOW_PCT% or more of
     *               them not checked in; the events are those events
     *   replies     a text or WhatsApp reply REPLY_DAYS old or more that
     *               nobody has opened and nobody has answered
     *   full        not canceled, a format at its limit, or anybody waiting
     */
    public static function gaps( $d, $user_id ) {
        $now    = (int) $d['args']['now'];
        $tz     = wp_timezone();
        $ev     = $d['tally']['events'];
        $ids    = array_keys( $ev );
        $out    = array(
            'unrecorded' => array( 'label' => 'No attendance recorded', 'ids' => array() ),
            'nocheckin'  => array( 'label' => 'RSVPs but no check-in', 'ids' => array() ),
            'late'       => array( 'label' => 'Published less than ' . self::LATE_DAYS . ' days ahead', 'ids' => array() ),
            'lowregs'    => array( 'label' => 'Under ' . self::LOW_REGS . ' registrations, ' . self::LOW_DAYS . ' days out', 'ids' => array() ),
            'nopicture'  => array( 'label' => 'No picture', 'ids' => array() ),
            'noshow'     => array( 'label' => 'Series with ' . self::NOSHOW_PCT . '% or more no-shows', 'ids' => array(), 'unit' => 'series', 'series' => array() ),
            'replies'    => array( 'label' => 'Replies unread for ' . self::REPLY_DAYS . ' days', 'ids' => array(), 'extra' => array() ),
            'full'       => array( 'label' => 'Full or waitlisted', 'ids' => array(), 'extra' => array() ),
        );
        $start_of = function ( $id ) use ( $tz ) {
            $date  = (string) get_post_meta( $id, '_uc_event_date', true );
            $start = (string) get_post_meta( $id, '_uc_start_time', true );
            try {
                return ( new DateTime( $date . ' ' . ( preg_match( '/^\d{1,2}:\d{2}/', $start ) ? $start : '00:00' ), $tz ) )->getTimestamp();
            } catch ( Exception $e ) {
                return 0;
            }
        };
        $series = array();
        foreach ( $ev as $id => $e ) {
            if ( 'canceled' === $e['state'] ) {
                continue;
            }
            if ( 'held' === $e['state'] ) {
                if ( '' === $e['how'] ) {
                    $out['unrecorded']['ids'][] = $id;
                }
                if ( $e['registered'] > 0 && 0 === (int) $e['checked'] && 'count' !== $e['how'] ) {
                    $out['nocheckin']['ids'][] = $id;
                }
                if ( 'name' === $e['how'] ) {
                    $sid = SFAF_Series::id_for_event( $id );
                    if ( $sid ) {
                        if ( ! isset( $series[ $sid ] ) ) {
                            $series[ $sid ] = array( 'ahead' => 0, 'came' => 0, 'ids' => array() );
                        }
                        $series[ $sid ]['ahead'] += (int) $e['registered'];
                        $series[ $sid ]['came']  += (int) $e['came'];
                        $series[ $sid ]['ids'][]  = $id;
                    }
                }
            }
            // Went live: the post date, which a publish sets (a scheduled one, its time).
            $start = $start_of( $id );
            $post  = get_post( $id );
            $live  = 0;
            if ( $post && preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/', (string) $post->post_date ) && 0 !== strpos( (string) $post->post_date, '0000' ) ) {
                try {
                    $live = ( new DateTime( (string) $post->post_date, $tz ) )->getTimestamp();
                } catch ( Exception $x ) {
                    $live = 0;
                }
            }
            if ( $live && $start && $start - $live < self::LATE_DAYS * DAY_IN_SECONDS ) {
                $out['late']['ids'][]   = $id;
                $out['late']['extra'][ $id ] = substr( (string) $post->post_date, 0, 10 );
            }
            $rows  = SFAF_Attendance::rows( $id );
            $ahead = $waiting = 0;
            foreach ( $rows as $r ) {
                if ( 'confirmed' === (string) $r->status && empty( $r->walk_in ) ) {
                    $ahead++;
                }
                if ( in_array( (string) $r->status, SFAF_Waitlist::waiting_statuses(), true ) ) {
                    $waiting++;
                }
            }
            if ( 'upcoming' === $e['state'] && $start > $now && $start <= $now + self::LOW_DAYS * DAY_IN_SECONDS
                && sfaf_event_takes_rsvps( $id ) && $ahead < self::LOW_REGS ) {
                $out['lowregs']['ids'][]   = $id;
                $out['lowregs']['extra'][ $id ] = $ahead;
            }
            if ( ! SFAF_No_Picture::has_picture( $id ) ) {
                $out['nopicture']['ids'][] = $id;
            }
            $full = $waiting > 0;
            if ( ! $full && sfaf_event_takes_rsvps( $id ) ) {
                foreach ( sfaf_event_formats( $id ) as $f ) {
                    if ( sfaf_format_full( $id, $f ) ) {
                        $full = true;
                    }
                }
            }
            if ( $full ) {
                $out['full']['ids'][]   = $id;
                $out['full']['extra'][ $id ] = array( $ahead, $waiting );
            }
        }
        foreach ( $series as $sid => $s ) {
            if ( $s['ahead'] >= self::NOSHOW_MIN && 100 * ( $s['ahead'] - $s['came'] ) >= self::NOSHOW_PCT * $s['ahead'] ) {
                $out['noshow']['series'][ $sid ] = (int) round( 100 * ( $s['ahead'] - $s['came'] ) / $s['ahead'] );
                $out['noshow']['ids']            = array_merge( $out['noshow']['ids'], $s['ids'] );
            }
        }
        $out['replies']['extra'] = self::unread_replies( $ids, $now );
        $out['replies']['ids']   = array_keys( $out['replies']['extra'] );
        foreach ( $out as $k => $g ) {
            $out[ $k ]['unit']  = isset( $g['unit'] ) ? $g['unit'] : 'event';
            $out[ $k ]['count'] = 'series' === $out[ $k ]['unit'] ? count( $g['series'] ) : count( $g['ids'] );
            $out[ $k ]['list']  = 'gap-' . $k;
            if ( ! isset( $out[ $k ]['extra'] ) ) {
                $out[ $k ]['extra'] = array();
            }
        }
        return $out;
    }

    /**
     * Replies REPLY_DAYS old or more that nobody has opened and nobody has
     * answered: event id => how many. Opened is anybody's mark
     * (SFAF_Text_Inbox::SEEN) at or past the reply; answered is an answer
     * from the RSVP page to the same number for the same event after it.
     *
     * @param int[] $ids
     * @return array<int,int>
     */
    public static function unread_replies( $ids, $now ) {
        global $wpdb;
        if ( ! $ids ) {
            return array();
        }
        $want = array_fill_keys( array_map( 'intval', $ids ), true );
        $cut  = ( new DateTime( '@' . ( (int) $now - self::REPLY_DAYS * DAY_IN_SECONDS ) ) );
        $cut->setTimezone( wp_timezone() );
        $t    = SFAF_Text_Inbox::table();
        $in   = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE direction = 'in' AND created_at <= %s", $cut->format( 'Y-m-d H:i:s' ) ) );
        if ( ! $in ) {
            return array();
        }
        $answers = (array) $wpdb->get_results( "SELECT * FROM $t WHERE direction = 'out' AND kind = 'organizer'" );
        $marks   = array();
        foreach ( (array) get_users( array( 'meta_key' => SFAF_Text_Inbox::SEEN, 'fields' => 'ID' ) ) as $uid ) {
            foreach ( SFAF_Text_Inbox::seen( (int) ( is_object( $uid ) ? $uid->ID : $uid ) ) as $eid => $mark ) {
                $marks[ (int) $eid ] = max( isset( $marks[ (int) $eid ] ) ? $marks[ (int) $eid ] : 0, (int) $mark );
            }
        }
        $out = array();
        foreach ( $in as $r ) {
            $eid = (int) $r->event_id;
            if ( ! isset( $want[ $eid ] ) || (int) $r->id <= ( isset( $marks[ $eid ] ) ? $marks[ $eid ] : 0 ) ) {
                continue;
            }
            foreach ( $answers as $x ) {
                if ( (int) $x->event_id === $eid && (string) $x->phone === (string) $r->phone && (int) $x->id > (int) $r->id ) {
                    continue 2;
                }
            }
            $out[ $eid ] = ( isset( $out[ $eid ] ) ? $out[ $eid ] : 0 ) + 1;
        }
        return $out;
    }

    /* =====================================================================
     * Notes and lists
     * ================================================================== */

    /** The short lines a reader needs: the figures', then the messages'. */
    private static function notes( $d ) {
        $out   = SFAF_Reports::notes( $d['totals'] );
        $since = $d['since'];
        $out[] = '' !== $since['email'] ? 'Emails are counted from ' . sfaf_ap_date( $since['email'], 'day_year' ) . '.' : 'Emails are counted from the day this version was installed.';
        $out[] = '' !== $since['text'] ? 'Texts and WhatsApp messages are counted from ' . sfaf_ap_date( $since['text'], 'day_year' ) . '.' : 'Texts and WhatsApp messages are counted from the first one sent.';
        return $out;
    }

    /** Where a listed event's title goes: Edit event, else its public page, else nowhere. */
    public static function event_link( $event_id, $user_id ) {
        $event_id = (int) $event_id;
        if ( SFAF_Portal::user_can_edit_event( (int) $user_id, $event_id ) ) {
            return SFAF_Portal::link( 'events/edit/' . $event_id );
        }
        if ( 'publish' === get_post_status( $event_id ) && ! SFAF_Privacy::is_private( $event_id ) ) {
            return (string) get_permalink( $event_id );
        }
        return '';
    }

    /**
     * One drill-down list: title, columns, rows. Each row: id, date, title,
     * link, cells (one per column after Date and Event).
     *
     * @return array{key:string,title:string,cols:string[],rows:array}|null
     */
    public static function listing( $d, $key, $user_id ) {
        $ev    = $d['tally']['events'];
        $cols  = array( 'Registered', 'Attended', 'Walk-ins' );
        $title = isset( self::LISTS[ $key ] ) ? self::LISTS[ $key ] : '';
        $ids   = array();
        $cells = null;
        $held  = function ( $test ) use ( $ev ) {
            $o = array();
            foreach ( $ev as $id => $e ) {
                if ( 'held' === $e['state'] && $test( $e ) ) {
                    $o[] = $id;
                }
            }
            return $o;
        };
        switch ( true ) {
            case 'held' === $key:
                $ids = $held( function () { return true; } );
                break;
            case 'attended' === $key:
                $ids = $held( function ( $e ) { return null !== $e['attended']; } );
                break;
            case 'unique' === $key || 'rate' === $key:
                $ids = $held( function ( $e ) { return 'name' === $e['how']; } );
                break;
            case 'walkins' === $key:
                $ids = $held( function ( $e ) { return $e['walkins'] > 0; } );
                break;
            case 'here' === $key:
                $ids = $held( function ( $e ) { return ! empty( $e['here'] ); } );
                break;
            case 'lang-en' === $key || 'lang-es' === $key:
                $lang = substr( $key, 5 );
                $ids  = $held( function ( $e ) use ( $lang ) { return $lang === $e['lang']; } );
                break;
            case 'canceled' === $key:
                foreach ( $ev as $id => $e ) {
                    if ( 'canceled' === $e['state'] ) {
                        $ids[] = $id;
                    }
                }
                $cols  = array();
                $cells = function () { return array(); };
                break;
            case in_array( $key, array( 'email', 'sms', 'whatsapp' ), true ):
                $ids   = array_keys( array_filter( $d['msgs']['by'], function ( $c ) use ( $key ) { return $c[ $key ] > 0; } ) );
                $cols  = array( array( 'email' => 'Emails', 'sms' => 'Texts', 'whatsapp' => 'WhatsApp messages' )[ $key ] );
                $by    = $d['msgs']['by'];
                $cells = function ( $id ) use ( $by, $key ) { return array( self::n( $by[ $id ][ $key ] ) ); };
                break;
            case (bool) preg_match( '/^(organizer|series)-(\d+|none)$/', $key, $m ):
                foreach ( $d['table']['rows'] as $r ) {
                    if ( $m[1] === $d['table']['kind'] && (string) ( $r['id'] ? $r['id'] : 'none' ) === $m[2] ) {
                        $ids   = $r['ids'];
                        $title = 'Events: ' . $r['name'];
                    }
                }
                if ( '' === $title ) {
                    return null;
                }
                break;
            case 0 === strpos( $key, 'gap-' ):
                $g = isset( $d['gaps'][ substr( $key, 4 ) ] ) ? $d['gaps'][ substr( $key, 4 ) ] : null;
                if ( ! $g ) {
                    return null;
                }
                $ids   = $g['ids'];
                $title = $g['label'];
                $extra = $g['extra'];
                switch ( substr( $key, 4 ) ) {
                    case 'late':
                        $cols  = array( 'Published' );
                        $cells = function ( $id ) use ( $extra ) { return array( sfaf_ap_date( $extra[ $id ], 'short_year' ) ); };
                        break;
                    case 'lowregs':
                        $cols  = array( 'Registered' );
                        $cells = function ( $id ) use ( $extra ) { return array( self::n( $extra[ $id ] ) ); };
                        break;
                    case 'replies':
                        $cols  = array( 'Unread replies' );
                        $cells = function ( $id ) use ( $extra ) { return array( self::n( $extra[ $id ] ) ); };
                        break;
                    case 'full':
                        $cols  = array( 'Registered', 'Waiting' );
                        $cells = function ( $id ) use ( $extra ) { return array( self::n( $extra[ $id ][0] ), self::n( $extra[ $id ][1] ) ); };
                        break;
                    case 'nopicture':
                        $cols  = array();
                        $cells = function () { return array(); };
                        break;
                    case 'noshow':
                        $cols  = array( 'Series', 'Registered', 'Checked in' );
                        $names = $d['choices']['series'];
                        $rates = $g['series'];
                        $cells = function ( $id ) use ( $ev, $names, $rates ) {
                            $sid = SFAF_Series::id_for_event( $id );
                            $s   = isset( $names[ $sid ] ) ? $names[ $sid ] : '';
                            return array( $s . ( isset( $rates[ $sid ] ) ? ', ' . $rates[ $sid ] . '% no-shows' : '' ), self::n( $ev[ $id ]['registered'] ), self::n( $ev[ $id ]['came'] ) );
                        };
                        break;
                }
                break;
            default:
                return null;
        }
        if ( null === $cells ) {
            $cells = function ( $id ) use ( $ev ) {
                $e = $ev[ $id ];
                return array( self::n( $e['registered'] ), SFAF_Reports::attended_cell( $e ), self::n( $e['walkins'] ) );
            };
        }
        $rows = array();
        foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
            $rows[] = array(
                'id'    => $id,
                'date'  => (string) get_post_meta( $id, '_uc_event_date', true ),
                'start' => (string) get_post_meta( $id, '_uc_start_time', true ),
                'title' => html_entity_decode( get_the_title( $id ) ?: '(untitled event)', ENT_QUOTES, 'UTF-8' ),
                'link'  => self::event_link( $id, $user_id ),
                'cells' => $cells( $id ),
            );
        }
        usort( $rows, function ( $x, $y ) {
            return strcmp( $x['date'], $y['date'] ) ?: strcmp( $x['start'], $y['start'] );
        } );
        return array( 'key' => $key, 'title' => $title, 'cols' => $cols, 'rows' => $rows );
    }

    /* =====================================================================
     * The files
     * ================================================================== */

    /** The file name, without its extension. */
    public static function filename( $d ) {
        return 'analytics-' . sanitize_title( $d['scope']['label'] ) . '-' . $d['args']['from'] . '-to-' . $d['args']['to'];
    }

    /** A cell a spreadsheet will not read as a formula. */
    private static function cell( $v ) {
        $v = (string) $v;
        if ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
            $v = "'" . $v;
        }
        return $v;
    }

    /** The filters, as one line: "Organizer: X · Series: Y", or "No filters". */
    public static function filters_line( $d ) {
        $parts = array();
        foreach ( $d['filters'] as $f ) {
            $parts[] = $f['label'] . ': ' . $f['name'];
        }
        return $parts ? implode( ' · ', $parts ) : 'No filters';
    }

    /** The CSV of the view: what the page shows, section by section. */
    public static function csv( $d ) {
        $fh  = fopen( 'php://temp', 'w+' );
        $put = function ( $row ) use ( $fh ) { fputcsv( $fh, array_map( array( __CLASS__, 'cell' ), $row ) ); };
        $put( array( 'Analytics', $d['scope']['label'] ) );
        $put( array( 'From', $d['args']['from'] ) );
        $put( array( 'To', $d['args']['to'] ) );
        foreach ( $d['filters'] as $f ) {
            $put( array( $f['label'], $f['name'] ) );
        }
        $put( array() );
        $put( array( 'Figure', 'Value', 'Change on last FY to date' ) );
        foreach ( $d['tiles'] as $tile ) {
            $put( array( $tile['label'], null === $tile['raw'] ? '' : str_replace( ',', '', (string) $tile['raw'] ), $tile['delta'] ? ( null === $tile['delta']['raw'] ? $tile['delta']['text'] : $tile['delta']['raw'] ) : '' ) );
        }
        foreach ( $d['charts'] as $c ) {
            $put( array() );
            $put( array( $c['title'] ) );
            foreach ( $c['bars'] as $b ) {
                $put( array( $b['label'], $b['value'] ) );
            }
        }
        $put( array() );
        $put( array( 'series' === $d['table']['kind'] ? 'Series' : 'Organizer', 'Events', 'Attended', 'Unique people', 'Attendance rate' ) );
        foreach ( $d['table']['rows'] as $r ) {
            $put( array( $r['name'], $r['events'], $r['attended'], $r['unique'], null === $r['rate'] ? '' : $r['rate'] . '%' ) );
        }
        $put( array() );
        $put( array( 'Gaps to follow up on', 'Count' ) );
        foreach ( $d['gaps'] as $g ) {
            $put( array( $g['label'], $g['count'] ) );
        }
        $put( array() );
        foreach ( $d['notes'] as $n ) {
            $put( array( 'Note', $n ) );
        }
        if ( $d['list'] ) {
            $put( array() );
            $put( array( $d['list']['title'] ) );
            $put( array_merge( array( 'Date', 'Event' ), $d['list']['cols'] ) );
            foreach ( $d['list']['rows'] as $r ) {
                $put( array_merge( array( $r['date'], $r['title'] ), $r['cells'] ) );
            }
        }
        if ( $d['args']['events'] ) {
            $put( array() );
            $put( array( 'Date', 'Event', 'Registered', 'Attended', 'Walk-ins' ) );
            foreach ( $d['events']['rows'] as $r ) {
                $put( array_merge( array( $r['date'], $r['title'] ), $r['cells'] ) );
            }
        }
        rewind( $fh );
        $out = stream_get_contents( $fh );
        fclose( $fh );
        return (string) $out;
    }

    /**
     * The PDF of the view, or '' when its fonts are missing. Branded as
     * SFAF_Event_Report: the logo, Montserrat, Dark Gray, the muted gray, and
     * teal as a shape; a bar is the darkened teal, which clears 3:1 on white.
     */
    public static function pdf( $d ) {
        $dir = __DIR__ . '/report/';
        $pdf = new SFAF_PDF();
        if ( ! $pdf->add_font( 'r', $dir . 'Montserrat-Regular.ttf' ) || ! $pdf->add_font( 'b', $dir . 'Montserrat-Bold.ttf' ) ) {
            return '';
        }
        $logo   = $pdf->add_png( 'logo', $dir . 'sfaf-logo.png' );
        $INK    = SFAF_Event_Report::INK;
        $MUT    = SFAF_Event_Report::MUTED;
        $BAR    = '#0E7680';
        $M      = SFAF_Event_Report::M;
        $L      = $M;
        $R      = SFAF_PDF::W - $M;
        $W      = $R - $L;
        $bottom = SFAF_PDF::H - $M - 18;
        $pdf->add_page();
        $y    = $M;
        $room = function ( $need ) use ( &$y, $pdf, $bottom, $M ) {
            if ( $y + $need > $bottom ) {
                $pdf->add_page();
                $y = $M;
            }
        };

        /* ---- The head: who, when, which filters. ---- */
        if ( $logo ) {
            $lw = 150;
            $pdf->image( 'logo', $L, $y, $lw, $lw / $pdf->ratio( 'logo' ) );
            $y += $lw / $pdf->ratio( 'logo' ) + 24;
        }
        $pdf->text( $L, $y + $pdf->cap( 'b', 9 ), 'ANALYTICS', 'b', 9, $MUT );
        $y += 22;
        foreach ( $pdf->wrap( 'b', 22, $d['scope']['label'], $W ) as $line ) {
            $y += 27;
            $pdf->text( $L, $y, $line, 'b', 22, $INK );
        }
        $y += 23;
        $pdf->text( $L, $y, self::RANGES[ $d['args']['range'] ] . ', ' . $d['range'], 'r', 11, $INK );
        foreach ( $pdf->wrap( 'r', 10, self::filters_line( $d ), $W ) as $line ) {
            $y += 15;
            $pdf->text( $L, $y, $line, 'r', 10, $INK );
        }
        $y += 14;
        $pdf->rect( $L, $y, $W, 2, SFAF_Event_Report::TEAL );
        $y += 18;

        /* ---- Twelve tiles, four to a row. ---- */
        $gap = 10;
        $tw  = ( $W - 3 * $gap ) / 4;
        $th  = $d['prev'] ? 66 : 52;
        $i   = 0;
        foreach ( $d['tiles'] as $tile ) {
            $tx = $L + ( $i % 4 ) * ( $tw + $gap );
            $ty = $y + intdiv( $i, 4 ) * ( $th + $gap );
            $pdf->rect( $tx, $ty, $tw, $th, SFAF_Event_Report::TINT );
            $ls = $pdf->width( 'r', 8, $tile['label'] ) > $tw - 16 ? 7 : 8;
            $pdf->text( $tx + 8, $ty + 16, $pdf->fit( 'r', $ls, $tile['label'], $tw - 16 ), 'r', $ls, $MUT );
            $pdf->text( $tx + 8, $ty + 39, $pdf->fit( 'b', 17, $tile['value'], $tw - 16 ), 'b', 17, $INK );
            if ( $tile['delta'] ) {
                $pdf->text( $tx + 8, $ty + 56, $pdf->fit( 'r', 7, $tile['delta']['text'], $tw - 16 ), 'r', 7, $MUT );
            }
            $i++;
        }
        $y += 3 * $th + 2 * $gap + 18;
        foreach ( $d['notes'] as $note ) {
            foreach ( $pdf->wrap( 'r', 8.5, $note, $W ) as $line ) {
                $room( 12 );
                $pdf->text( $L, $y, $line, 'r', 8.5, $MUT );
                $y += 12;
            }
        }
        $y += 12;

        /* ---- The charts, as bars. ---- */
        $lw = $W * 0.34;
        $vw = $W * 0.22;
        $bw = $W - $lw - $vw - 16;
        foreach ( $d['charts'] as $c ) {
            $room( 40 );
            $pdf->text( $L, $y + 12, $c['title'], 'b', 11, $INK );
            $y += 22;
            $max = 0;
            foreach ( $c['bars'] as $b ) {
                $max = max( $max, (int) $b['value'] );
            }
            if ( ! $c['bars'] ) {
                $pdf->text( $L, $y + 10, 'Nothing to show for this range.', 'r', 9, $MUT );
                $y += 16;
            }
            foreach ( $c['bars'] as $b ) {
                $room( 16 );
                $pdf->text( $L, $y + 10, $pdf->fit( 'r', 8.5, $b['label'], $lw - 8 ), 'r', 8.5, $INK );
                $len = $max ? $bw * (int) $b['value'] / $max : 0;
                if ( $len > 0 ) {
                    $pdf->rect( $L + $lw, $y + 2, max( 1, $len ), 9, $BAR );
                }
                $pdf->text( $L + $lw + $bw + 8, $y + 10, $pdf->fit( 'r', 8.5, $b['shown'], $vw - 8 ), 'r', 8.5, $INK );
                $y += 15;
            }
            if ( '' !== $c['note'] ) {
                $room( 12 );
                $pdf->text( $L, $y + 9, $pdf->fit( 'r', 8, $c['note'], $W ), 'r', 8, $MUT );
                $y += 13;
            }
            $y += 12;
        }

        /* ---- A table: header, then rows, a fresh header on each new page. ---- */
        $table = function ( $title, $heads, $shares, $rows ) use ( &$y, $pdf, $room, $L, $W, $INK, $MUT, $M ) {
            $cols = array();
            $x    = $L;
            foreach ( $shares as $s ) {
                $cols[] = array( $x, $W * $s );
                $x     += $W * $s;
            }
            $head = function () use ( &$y, $pdf, $cols, $heads, $L, $W, $MUT ) {
                foreach ( $cols as $i => $c ) {
                    $pdf->text( $c[0], $y + 14, $pdf->fit( 'b', 8.5, $heads[ $i ], $c[1] - 6 ), 'b', 8.5, $MUT );
                }
                $pdf->line( $L, $y + 20, $L + $W, $y + 20, SFAF_Event_Report::RULE, 0.75 );
                $y += 20;
            };
            $room( 60 );
            $pdf->text( $L, $y + 12, $title, 'b', 11, $INK );
            $y += 16;
            $head();
            if ( ! $rows ) {
                $pdf->text( $L, $y + 16, 'None in this range.', 'r', 9.5, $MUT );
                $y += 24;
            }
            foreach ( $rows as $r ) {
                if ( $y + 22 > SFAF_PDF::H - $M - 18 ) {
                    $pdf->add_page();
                    $y = $M;
                    $head();
                }
                foreach ( $cols as $i => $c ) {
                    $pdf->text( $c[0], $y + 15, $pdf->fit( 'r', 9, (string) $r[ $i ], $c[1] - 6 ), 'r', 9, $INK );
                }
                $y += 22;
                $pdf->line( $L, $y, $L + $W, $y, SFAF_Event_Report::RULE, 0.5 );
            }
            $y += 18;
        };

        $rows = array();
        foreach ( $d['table']['rows'] as $r ) {
            $rows[] = array( $r['name'], self::n( $r['events'] ), self::n( $r['attended'] ), self::n( $r['unique'] ), null === $r['rate'] ? "\xE2\x80\x93" : $r['rate'] . '%' );
        }
        $table( 'series' === $d['table']['kind'] ? 'By series' : 'By organizer',
            array( 'series' === $d['table']['kind'] ? 'Series' : 'Organizer', 'Events', 'Attended', 'Unique people', 'Attendance rate' ),
            array( 0.40, 0.12, 0.14, 0.17, 0.17 ), $rows );

        $rows = array();
        foreach ( $d['gaps'] as $g ) {
            $rows[] = array( $g['label'], self::n( $g['count'] ) . ' ' . ( 'series' === $g['unit'] ? 'series' : ( 1 === $g['count'] ? 'event' : 'events' ) ) );
        }
        $table( 'Gaps to follow up on', array( 'Gap', 'Count' ), array( 0.7, 0.3 ), $rows );

        $listed = function ( $l ) {
            $rows = array();
            foreach ( $l['rows'] as $r ) {
                $rows[] = array_merge( array( sfaf_ap_date( $r['date'], 'short_year' ), $r['title'] ), $r['cells'] );
            }
            $n      = count( $l['cols'] );
            $shares = array_merge( array( 0.15, $n ? 0.85 - 0.14 * $n : 0.85 ), array_fill( 0, $n, 0.14 ) );
            return array( array_merge( array( 'Date', 'Event' ), $l['cols'] ), $shares, $rows );
        };
        if ( $d['list'] ) {
            list( $h, $s, $r ) = $listed( $d['list'] );
            $table( $d['list']['title'], $h, $s, $r );
        }
        if ( $d['args']['events'] ) {
            list( $h, $s, $r ) = $listed( $d['events'] );
            $table( 'Events held', $h, $s, $r );
        }

        /* ---- Every page's foot. ---- */
        $made  = 'Created ' . sfaf_ap_date( current_time( 'Y-m-d' ), 'full' );
        $pages = $pdf->page_count();
        for ( $p = 0; $p < $pages; $p++ ) {
            $pdf->to_page( $p );
            $fy = SFAF_PDF::H - $M + 18;
            $pdf->text( $L, $fy, $pdf->fit( 'r', 8, $made . ' · Analytics · ' . $d['scope']['label'], $W - 80 ), 'r', 8, $MUT );
            $pg = 'Page ' . ( $p + 1 ) . ' of ' . $pages;
            $pdf->text( $R - $pdf->width( 'r', 8, $pg ), $fy, $pg, 'r', 8, $MUT );
        }
        return $pdf->output( 'Analytics: ' . $d['scope']['label'] );
    }
}
