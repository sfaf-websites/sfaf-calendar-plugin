<?php
/**
 * THE FIGURES OF A SET OF EVENTS (3.152.0, the Reports page's; Analytics'
 * from 3.153.0, which replaced the page and kept these calculations). Numbers
 * only: no registrant's name, email or phone leaves this class. identity()
 * reads them to tell people apart, and only its keys are kept.
 *
 * WHAT EACH FIGURE COUNTS, so the page and PROJECT.md agree:
 *   events held        published, not canceled, ended, in the range
 *   events canceled    canceled, in the range
 *   hours              the sum of held events' lengths, end time less start
 *                      time, times the days of a multi-day event; an event
 *                      with no end time adds nothing and is counted apart
 *   registrations      registered ahead (confirmed, not a walk-in)
 *   total attendance   SFAF_Attendance::figure() of each held event: checked
 *                      in (walk-ins included), an entered count, or the box
 *   walk-ins           added at the door with Add attendee
 *   unique people      distinct registrants checked in, by email, else phone,
 *                      else name; an entered count or the box adds none
 *   attendance rate    registered ahead who checked in, over registered
 *                      ahead, at events checked in by name
 *   English, Spanish   held events and their attendance, by event language
 *   RSVPs here         held events that took RSVPs on this calendar
 *                      (sfaf_event_takes_rsvps())
 *   updates chosen     registered ahead at held events, by text_channel:
 *                      email only, text, WhatsApp, or neither
 * Events ticked Exclude from reports never reach tally(): the caller leaves
 * them out. Upcoming events in the range are not counted and the notes say how
 * many.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SFAF_Reports {

    /**
     * A fiscal year, July 1 to June 30: 'this' or 'last'.
     *
     * @return string[] from, to, as Y-m-d
     */
    public static function fiscal_year( $which, $today = '' ) {
        $today = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $today ) ? $today : current_time( 'Y-m-d' );
        $y     = (int) substr( $today, 0, 4 );
        $start = ( (int) substr( $today, 5, 2 ) >= 7 ) ? $y : $y - 1;
        if ( 'last' === $which ) {
            $start--;
        }
        return array( $start . '-07-01', ( $start + 1 ) . '-06-30' );
    }

    /** One held event's length in minutes, or null with no start or end time. */
    public static function minutes( $event_id ) {
        $date  = (string) get_post_meta( (int) $event_id, '_uc_event_date', true );
        $start = (string) get_post_meta( (int) $event_id, '_uc_start_time', true );
        $end   = (string) get_post_meta( (int) $event_id, '_uc_end_time', true );
        if ( ! preg_match( '/^(\d{1,2}):(\d{2})/', $start, $s ) || ! preg_match( '/^(\d{1,2}):(\d{2})/', $end, $e ) ) {
            return null;
        }
        $m = ( (int) $e[1] * 60 + (int) $e[2] ) - ( (int) $s[1] * 60 + (int) $s[2] );
        if ( $m <= 0 ) {
            $m += 1440;
        }
        $last = (string) get_post_meta( (int) $event_id, '_uc_end_date', true );
        $days = 1;
        if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $last ) && $last > $date ) {
            $days = 1 + (int) round( ( strtotime( $last . ' 12:00:00' ) - strtotime( $date . ' 12:00:00' ) ) / 86400 );
        }
        return $m * $days;
    }

    /** Who a checked-in row is, for unique people: email, else phone, else name. */
    public static function identity( $row ) {
        $email = strtolower( trim( (string) $row->email ) );
        if ( '' !== $email ) {
            return 'e:' . $email;
        }
        $phone = preg_replace( '/\D+/', '', (string) $row->phone );
        if ( '' !== $phone ) {
            return 'p:' . $phone;
        }
        $name = strtolower( trim( preg_replace( '/\s+/', ' ', $row->first_name . ' ' . $row->last_name ) ) );
        return '' !== $name ? 'n:' . $name : 'r:' . (int) $row->id;
    }

    /** The empty totals, so a group with no events reads as zeros. */
    public static function blank() {
        return array(
            'held' => 0, 'canceled' => 0, 'upcoming' => 0, 'minutes' => 0, 'no_hours' => 0,
            'registered' => 0, 'attended' => 0, 'walkins' => 0, 'unique' => 0,
            'rate_ahead' => 0, 'rate_in' => 0, 'rate' => null, 'unknown' => 0, 'entered' => 0,
            'known' => 0, 'here' => 0, 'hours' => 0.0, 'average' => null, 'here_pct' => null,
            'lang' => array( 'en' => array( 'events' => 0, 'attended' => 0 ), 'es' => array( 'events' => 0, 'attended' => 0 ) ),
            'chose' => array( 'email' => 0, 'sms' => 0, 'whatsapp' => 0, 'none' => 0 ),
        );
    }

    /**
     * Everything counted over a set of events.
     *
     * @param int[] $ids Events already in scope, in range and not excluded.
     * @return array{totals:array,rows:array,events:array}
     *         rows:   the held events, date order, for an event list
     *         events: every id given, id => its facts, for grouping: state
     *                 ('held', 'canceled', 'upcoming'), and for a held event
     *                 registered, came (registered ahead who checked in),
     *                 walkins, attended, how, people (identity keys), minutes,
     *                 lang, here
     */
    public static function tally( $ids ) {
        $t      = self::blank();
        $people = array();
        $rows   = array();
        $events = array();
        foreach ( (array) $ids as $id ) {
            $id = (int) $id;
            if ( SFAF_Cancellation::is_cancelled( $id ) ) {
                $t['canceled']++;
                $events[ $id ] = array( 'id' => $id, 'state' => 'canceled' );
                continue;
            }
            if ( ! sfaf_event_has_ended( $id ) ) {
                $t['upcoming']++;
                $events[ $id ] = array( 'id' => $id, 'state' => 'upcoming' );
                continue;
            }
            $t['held']++;
            $regs  = SFAF_Attendance::rows( $id );
            $fig   = SFAF_Attendance::figure( $id, $regs );
            $ahead = $ahead_in = $walk = 0;
            $mine  = array();
            foreach ( $regs as $r ) {
                if ( 'confirmed' !== (string) $r->status ) {
                    continue;
                }
                $in = ! empty( $r->checked_in_at );
                if ( ! empty( $r->walk_in ) ) {
                    $walk++;
                } else {
                    $ahead++;
                    if ( $in ) {
                        $ahead_in++;
                    }
                    $ch = isset( $r->text_channel ) ? (string) $r->text_channel : '';
                    if ( 'sms' === $ch || 'whatsapp' === $ch ) {
                        $t['chose'][ $ch ]++;
                    } elseif ( '' !== trim( (string) $r->email ) ) {
                        $t['chose']['email']++;
                    } else {
                        $t['chose']['none']++;
                    }
                }
                if ( $in && 'name' === $fig['how'] ) {
                    // Hashed, so what is returned can tell people apart and holds no address.
                    $who            = md5( self::identity( $r ) );
                    $people[ $who ] = true;
                    $mine[ $who ]   = true;
                }
            }
            $min = self::minutes( $id );
            if ( null === $min ) {
                $t['no_hours']++;
            } else {
                $t['minutes'] += $min;
            }
            $t['registered'] += $ahead;
            $t['walkins']    += $walk;
            if ( null === $fig['attended'] ) {
                $t['unknown']++;
            } else {
                $t['attended'] += $fig['attended'];
                $t['known']++;
                if ( 'name' !== $fig['how'] ) {
                    $t['entered']++;
                }
            }
            if ( 'name' === $fig['how'] ) {
                $t['rate_ahead'] += $ahead;
                $t['rate_in']    += $ahead_in;
            }
            $lang = 'es' === sfaf_event_language( $id ) ? 'es' : 'en';
            $t['lang'][ $lang ]['events']++;
            $t['lang'][ $lang ]['attended'] += (int) $fig['attended'];
            $here = sfaf_event_takes_rsvps( $id );
            if ( $here ) {
                $t['here']++;
            }
            $row = array(
                'id'         => $id,
                'date'       => (string) get_post_meta( $id, '_uc_event_date', true ),
                'start'      => (string) get_post_meta( $id, '_uc_start_time', true ),
                'title'      => html_entity_decode( get_the_title( $id ) ?: '(untitled event)', ENT_QUOTES, 'UTF-8' ),
                'lang'       => $lang,
                'registered' => $ahead,
                'attended'   => $fig['attended'],
                'how'        => $fig['how'],
                'walkins'    => $walk,
            );
            $rows[]        = $row;
            $events[ $id ] = array_merge( $row, array(
                'state'   => 'held',
                'came'    => $ahead_in,
                'checked' => (int) $fig['checked'],
                'people'  => array_keys( $mine ),
                'minutes' => $min,
                'here'    => $here,
            ) );
        }
        usort( $rows, function ( $a, $b ) {
            $k = strcmp( $a['date'], $b['date'] );
            return 0 !== $k ? $k : strcmp( $a['start'], $b['start'] );
        } );
        $t['unique']   = count( $people );
        $t['rate']     = $t['rate_ahead'] ? (int) round( 100 * $t['rate_in'] / $t['rate_ahead'] ) : null;
        $t['hours']    = round( $t['minutes'] / 60, 1 );
        $t['average']  = $t['known'] ? round( $t['attended'] / $t['known'], 1 ) : null;
        $t['here_pct'] = $t['held'] ? (int) round( 100 * $t['here'] / $t['held'] ) : null;
        return array( 'totals' => $t, 'rows' => $rows, 'events' => $events );
    }

    /** The short lines a reader needs to read the figures right. */
    public static function notes( $t ) {
        $out = array();
        $ev  = function ( $n ) { return $n . ( 1 === (int) $n ? ' event' : ' events' ); };
        if ( $t['entered'] ) {
            $out[] = $ev( $t['entered'] ) . ' recorded attendance as a number: counted in total attendance, not in unique people.';
        }
        if ( $t['unknown'] ) {
            $out[] = $ev( $t['unknown'] ) . ' had no attendance recorded: counted as held, attendance unknown.';
        }
        if ( $t['no_hours'] ) {
            $out[] = $ev( $t['no_hours'] ) . ' had no end time and ' . ( 1 === (int) $t['no_hours'] ? 'adds' : 'add' ) . ' no hours.';
        }
        if ( $t['upcoming'] ) {
            $out[] = $ev( $t['upcoming'] ) . ' in this range had not happened yet and ' . ( 1 === (int) $t['upcoming'] ? 'is' : 'are' ) . ' not counted.';
        }
        return $out;
    }

    /** "July 1, 2026 – June 30, 2027" */
    public static function range_label( $from, $to ) {
        return sfaf_ap_date( $from, 'day_year' ) . " \xE2\x80\x93 " . sfaf_ap_date( $to, 'day_year' );
    }

    /** The attended cell: the number, "entered" when typed, or Unknown. */
    public static function attended_cell( $row ) {
        if ( null === $row['attended'] ) {
            return 'Unknown';
        }
        return number_format_i18n( $row['attended'] ) . ( 'name' === $row['how'] ? '' : ' entered' );
    }
}
