<?php
/**
 * THE REPORTS PAGE'S REPORT (3.152.0): one series or one organizer, over a
 * date range, as a PDF or a CSV. Numbers only: no registrant's name, email or
 * phone is ever read into it.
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
 * Events ticked Exclude from reports are left out entirely; upcoming events
 * in the range are not counted and the report says how many.
 *
 * WHO: the events in it are the ones SFAF_Portal::user_can_edit_event() gives
 * the person, so an admin's report is every event and anybody else's is
 * their own. The caller has checked the person has calendar access.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SFAF_Reports {

    /**
     * The series and organizers somebody may report on: those with an event
     * they can edit; every one for an admin.
     *
     * @return array{series:array<int,string>,organizer:array<int,string>}
     */
    public static function choices( $user_id ) {
        $user_id = (int) $user_id;
        $out     = array( 'series' => array(), 'organizer' => array() );
        if ( 'admin' === SFAF_Portal::get_role( $user_id ) ) {
            foreach ( SFAF_Series::all() as $t ) {
                $out['series'][ (int) $t->term_id ] = (string) $t->name;
            }
            foreach ( SFAF_Organizers::all() as $t ) {
                $out['organizer'][ (int) $t->term_id ] = (string) $t->name;
            }
            return $out;
        }
        foreach ( SFAF_Portal::user_event_ids( $user_id ) as $id ) {
            $s = SFAF_Series::for_event( $id );
            if ( $s ) {
                $out['series'][ (int) $s->term_id ] = (string) $s->name;
            }
            foreach ( SFAF_Organizers::for_event( $id ) as $t ) {
                $out['organizer'][ (int) $t->term_id ] = (string) $t->name;
            }
        }
        foreach ( $out as $k => $list ) {
            uasort( $list, 'strcasecmp' );
            $out[ $k ] = $list;
        }
        return $out;
    }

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

    /** The events in the report, before anything is counted: the person's, not excluded. */
    public static function event_ids( $kind, $term_id, $from, $to, $user_id ) {
        $tax = 'organizer' === $kind ? SFAF_Organizers::TAXONOMY : SFAF_Series::TAXONOMY;
        $q   = new WP_Query( array(
            'post_type'      => 'uc_event',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'tax_query'      => array( array( 'taxonomy' => $tax, 'field' => 'term_id', 'terms' => array( (int) $term_id ) ) ),
            'meta_query'     => array( array( 'key' => '_uc_event_date', 'value' => array( $from, $to ), 'compare' => 'BETWEEN', 'type' => 'DATE' ) ),
        ) );
        $out = array();
        foreach ( (array) $q->posts as $p ) {
            $id   = (int) ( is_object( $p ) ? $p->ID : $p );
            $date = (string) get_post_meta( $id, '_uc_event_date', true );
            if ( 'publish' !== get_post_status( $id ) || $date < $from || $date > $to || ! has_term( (int) $term_id, $tax, $id ) ) {
                continue;
            }
            if ( SFAF_Attendance::is_excluded( $id ) || ! SFAF_Portal::user_can_edit_event( (int) $user_id, $id ) ) {
                continue;
            }
            $out[] = $id;
        }
        return $out;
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

    /**
     * Everything the report says.
     *
     * @param string $kind 'series' or 'organizer'
     * @return array|null null when the series or organizer does not exist
     */
    public static function data( $kind, $term_id, $from, $to, $user_id ) {
        $kind = 'organizer' === $kind ? 'organizer' : 'series';
        $term = 'organizer' === $kind ? SFAF_Organizers::get( $term_id ) : SFAF_Series::get( $term_id );
        if ( ! $term ) {
            return null;
        }
        $t = array(
            'held' => 0, 'canceled' => 0, 'upcoming' => 0, 'minutes' => 0, 'no_hours' => 0,
            'registered' => 0, 'attended' => 0, 'walkins' => 0, 'unique' => 0,
            'rate_ahead' => 0, 'rate_in' => 0, 'rate' => null, 'unknown' => 0, 'entered' => 0,
            'lang' => array( 'en' => array( 'events' => 0, 'attended' => 0 ), 'es' => array( 'events' => 0, 'attended' => 0 ) ),
        );
        $people = array();
        $rows   = array();
        foreach ( self::event_ids( $kind, $term_id, $from, $to, $user_id ) as $id ) {
            if ( SFAF_Cancellation::is_cancelled( $id ) ) {
                $t['canceled']++;
                continue;
            }
            if ( ! sfaf_event_has_ended( $id ) ) {
                $t['upcoming']++;
                continue;
            }
            $t['held']++;
            $regs  = SFAF_Attendance::rows( $id );
            $fig   = SFAF_Attendance::figure( $id, $regs );
            $ahead = $ahead_in = $walk = 0;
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
                }
                if ( $in && 'name' === $fig['how'] ) {
                    $people[ self::identity( $r ) ] = true;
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
            $rows[] = array(
                'date'       => (string) get_post_meta( $id, '_uc_event_date', true ),
                'start'      => (string) get_post_meta( $id, '_uc_start_time', true ),
                'title'      => html_entity_decode( get_the_title( $id ) ?: '(untitled event)', ENT_QUOTES, 'UTF-8' ),
                'lang'       => $lang,
                'registered' => $ahead,
                'attended'   => $fig['attended'],
                'how'        => $fig['how'],
                'walkins'    => $walk,
            );
        }
        usort( $rows, function ( $a, $b ) {
            $k = strcmp( $a['date'], $b['date'] );
            return 0 !== $k ? $k : strcmp( $a['start'], $b['start'] );
        } );
        $t['unique'] = count( $people );
        $t['rate']   = $t['rate_ahead'] ? (int) round( 100 * $t['rate_in'] / $t['rate_ahead'] ) : null;
        $t['hours']  = round( $t['minutes'] / 60, 1 );
        return array(
            'kind'   => $kind,
            'name'   => html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' ),
            'from'   => $from,
            'to'     => $to,
            'totals' => $t,
            'rows'   => $rows,
            'notes'  => self::notes( $t ),
        );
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

    /** The file name, without its extension. */
    public static function filename( $d ) {
        return 'report-' . sanitize_title( $d['name'] ) . '-' . $d['from'] . '-to-' . $d['to'];
    }

    /** A cell a spreadsheet will not read as a formula. */
    private static function cell( $v ) {
        $v = (string) $v;
        if ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
            $v = "'" . $v;
        }
        return $v;
    }

    /** The headline figures, as label => value, shared by the CSV and the PDF. */
    public static function figures( $t ) {
        return array(
            'Events held'          => number_format_i18n( $t['held'] ),
            'Events canceled'      => number_format_i18n( $t['canceled'] ),
            'Hours of programming' => number_format_i18n( $t['hours'], 1 ),
            'Registrations'        => number_format_i18n( $t['registered'] ),
            'Total attendance'     => number_format_i18n( $t['attended'] ),
            'Walk-ins'             => number_format_i18n( $t['walkins'] ),
            'Unique people'        => number_format_i18n( $t['unique'] ),
            'Attendance rate'      => null === $t['rate'] ? "\xE2\x80\x93" : $t['rate'] . '%',
        );
    }

    /** The attended cell: the number, "entered" when typed, or Unknown. */
    public static function attended_cell( $row ) {
        if ( null === $row['attended'] ) {
            return 'Unknown';
        }
        return number_format_i18n( $row['attended'] ) . ( 'name' === $row['how'] ? '' : ' entered' );
    }

    /** The CSV's text. */
    public static function csv( $d ) {
        $fh = fopen( 'php://temp', 'w+' );
        $t  = $d['totals'];
        fputcsv( $fh, array( 'organizer' === $d['kind'] ? 'Organizer' : 'Series', self::cell( $d['name'] ) ) );
        fputcsv( $fh, array( 'From', $d['from'] ) );
        fputcsv( $fh, array( 'To', $d['to'] ) );
        fputcsv( $fh, array() );
        foreach ( self::figures( $t ) as $label => $value ) {
            fputcsv( $fh, array( $label, 'Attendance rate' === $label && null === $t['rate'] ? '' : str_replace( ',', '', $value ) ) );
        }
        fputcsv( $fh, array( 'English events', $t['lang']['en']['events'] ) );
        fputcsv( $fh, array( 'English attendance', $t['lang']['en']['attended'] ) );
        fputcsv( $fh, array( 'Spanish events', $t['lang']['es']['events'] ) );
        fputcsv( $fh, array( 'Spanish attendance', $t['lang']['es']['attended'] ) );
        foreach ( $d['notes'] as $n ) {
            fputcsv( $fh, array( 'Note', $n ) );
        }
        fputcsv( $fh, array() );
        fputcsv( $fh, array( 'Date', 'Event', 'Language', 'Registered', 'Attended', 'Attendance recorded', 'Walk-ins' ) );
        $how = array( 'name' => 'Checked in', 'count' => 'Entered count', 'box' => 'Entered count', '' => 'Not recorded' );
        foreach ( $d['rows'] as $r ) {
            fputcsv( $fh, array(
                $r['date'],
                self::cell( $r['title'] ),
                'es' === $r['lang'] ? 'Spanish' : 'English',
                $r['registered'],
                null === $r['attended'] ? '' : $r['attended'],
                $how[ $r['how'] ],
                $r['walkins'],
            ) );
        }
        rewind( $fh );
        $out = stream_get_contents( $fh );
        fclose( $fh );
        return (string) $out;
    }

    /** The PDF's bytes, or '' when its fonts are missing. Brand as SFAF_Event_Report. */
    public static function pdf( $d ) {
        $dir = __DIR__ . '/report/';
        $pdf = new SFAF_PDF();
        if ( ! $pdf->add_font( 'r', $dir . 'Montserrat-Regular.ttf' ) || ! $pdf->add_font( 'b', $dir . 'Montserrat-Bold.ttf' ) ) {
            return '';
        }
        $logo = $pdf->add_png( 'logo', $dir . 'sfaf-logo.png' );
        $INK  = SFAF_Event_Report::INK;
        $MUT  = SFAF_Event_Report::MUTED;
        $M    = SFAF_Event_Report::M;
        $L    = $M;
        $R    = SFAF_PDF::W - $M;
        $W    = $R - $L;
        $t    = $d['totals'];
        $pdf->add_page();

        /* ---- The head. ---- */
        $y = $M;
        if ( $logo ) {
            $lw = 150;
            $pdf->image( 'logo', $L, $y, $lw, $lw / $pdf->ratio( 'logo' ) );
            $y += $lw / $pdf->ratio( 'logo' ) + 24;
        }
        $pdf->text( $L, $y + $pdf->cap( 'b', 9 ), 'organizer' === $d['kind'] ? 'ORGANIZER REPORT' : 'SERIES REPORT', 'b', 9, $MUT );
        $y += 22;
        foreach ( $pdf->wrap( 'b', 22, $d['name'], $W ) as $line ) {
            $y += 27;
            $pdf->text( $L, $y, $line, 'b', 22, $INK );
        }
        $y += 23;
        $pdf->text( $L, $y, self::range_label( $d['from'], $d['to'] ), 'r', 11, $INK );
        $y += 16;
        $pdf->rect( $L, $y, $W, 2, SFAF_Event_Report::TEAL );
        $y += 22;

        /* ---- Eight figures, four to a row. ---- */
        $gap = 10;
        $tw  = ( $W - 3 * $gap ) / 4;
        $th  = 56;
        $i   = 0;
        foreach ( self::figures( $t ) as $label => $value ) {
            $tx = $L + ( $i % 4 ) * ( $tw + $gap );
            $ty = $y + intdiv( $i, 4 ) * ( $th + $gap );
            $pdf->rect( $tx, $ty, $tw, $th, SFAF_Event_Report::TINT );
            $pdf->text( $tx + 10, $ty + 17, $pdf->fit( 'r', 8.5, $label, $tw - 20 ), 'r', 8.5, $MUT );
            $pdf->text( $tx + 10, $ty + 42, $pdf->fit( 'b', 18, $value, $tw - 20 ), 'b', 18, $INK );
            $i++;
        }
        $y += 2 * $th + $gap + 26;

        /* ---- Language, then the notes. ---- */
        foreach ( array( 'en' => 'English', 'es' => 'Spanish' ) as $k => $name ) {
            $l = $t['lang'][ $k ];
            $s = $name . ': ' . $l['events'] . ( 1 === $l['events'] ? ' event, ' : ' events, ' ) . number_format_i18n( $l['attended'] ) . ' attended';
            $pdf->text( $L, $y, $s, 'r', 10, $INK );
            $y += 15;
        }
        $y += 4;
        foreach ( $d['notes'] as $note ) {
            foreach ( $pdf->wrap( 'r', 8.5, $note, $W ) as $line ) {
                $pdf->text( $L, $y, $line, 'r', 8.5, $MUT );
                $y += 12;
            }
        }
        $y += 18;

        /* ---- The events. ---- */
        $pdf->text( $L, $y, 'Events held', 'b', 13, $INK );
        $pdf->text( $L + $pdf->width( 'b', 13, 'Events held' ) + 8, $y, (string) count( $d['rows'] ), 'r', 13, $MUT );
        $y += 10;
        $share = array( 'date' => 0.15, 'title' => 0.47, 'registered' => 0.12, 'attended' => 0.15, 'walkins' => 0.11 );
        $heads = array( 'date' => 'Date', 'title' => 'Event', 'registered' => 'Registered', 'attended' => 'Attended', 'walkins' => 'Walk-ins' );
        $cols  = array();
        $x     = $L;
        foreach ( $share as $k => $s ) {
            $cols[ $k ] = array( $x, $W * $s );
            $x += $W * $s;
        }
        $draw_head = function ( $y ) use ( $pdf, $cols, $heads, $L, $W, $MUT ) {
            foreach ( $cols as $k => $c ) {
                $pdf->text( $c[0], $y + 14, $heads[ $k ], 'b', 8.5, $MUT );
            }
            $pdf->line( $L, $y + 20, $L + $W, $y + 20, SFAF_Event_Report::RULE, 0.75 );
            return $y + 20;
        };
        $y      = $draw_head( $y );
        $bottom = SFAF_PDF::H - $M - 18;
        if ( ! $d['rows'] ) {
            $pdf->text( $L, $y + 18, 'No events were held in this range.', 'r', 10, $INK );
        }
        foreach ( $d['rows'] as $r ) {
            if ( $y + 22 > $bottom ) {
                $pdf->add_page();
                $y = $draw_head( $M );
            }
            $base = $y + 15;
            $pdf->text( $cols['date'][0], $base, sfaf_ap_date( $r['date'], 'short_year' ), 'r', 9, $INK );
            $pdf->text( $cols['title'][0], $base, $pdf->fit( 'r', 9.5, $r['title'], $cols['title'][1] - 8 ), 'r', 9.5, $INK );
            $pdf->text( $cols['registered'][0], $base, number_format_i18n( $r['registered'] ), 'r', 9, $INK );
            $att = self::attended_cell( $r );
            $pdf->text( $cols['attended'][0], $base, $pdf->fit( 'r', 9, $att, $cols['attended'][1] - 6 ), 'r', 9, null === $r['attended'] ? $MUT : $INK );
            $pdf->text( $cols['walkins'][0], $base, number_format_i18n( $r['walkins'] ), 'r', 9, $INK );
            $y += 22;
            $pdf->line( $L, $y, $L + $W, $y, SFAF_Event_Report::RULE, 0.5 );
        }

        /* ---- Every page's foot. ---- */
        $made  = 'Created ' . sfaf_ap_date( current_time( 'Y-m-d' ), 'full' );
        $pages = $pdf->page_count();
        for ( $p = 0; $p < $pages; $p++ ) {
            $pdf->to_page( $p );
            $fy = SFAF_PDF::H - $M + 18;
            $pdf->text( $L, $fy, $pdf->fit( 'r', 8, $made . ' · ' . $d['name'], $W - 80 ), 'r', 8, $MUT );
            $pg = 'Page ' . ( $p + 1 ) . ' of ' . $pages;
            $pdf->text( $R - $pdf->width( 'r', 8, $pg ), $fy, $pg, 'r', 8, $MUT );
        }
        return $pdf->output( 'Report: ' . $d['name'] );
    }
}
