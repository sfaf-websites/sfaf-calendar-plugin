<?php
/**
 * THE POST-EVENT REPORT (3.148.0).
 *
 * A PDF from the RSVP page's Post-event report button: the event's name, date
 * and place; a summary (registered ahead, checked in, didn't come, walk-ins,
 * canceled, attendance rate); then every registration with where it stands
 * and the Walk-in mark. Phone numbers and emails only when their boxes were
 * ticked; with neither, names only.
 *
 * WHAT EACH FIGURE COUNTS, so the page and PROJECT.md agree:
 *   registered ahead  registered, not added at the door
 *   checked in        registered and checked in, walk-ins included
 *   didn't come       registered ahead and not checked in
 *   walk-ins          added at the door with Add attendee
 *   canceled          canceled before the event, by them or by staff
 *   attendance rate   registered ahead who checked in, over registered ahead
 * An event that recorded attendance as a typed count has no names checked
 * in, so the report shows the count and leaves didn't come and the rate out.
 *
 * Brand (DESIGN.md): Montserrat, Dark Gray text, the wide logo, the teal
 * accent as a rule only (it is banned as text on white), Yellow only as the
 * Walk-in highlight with Dark Gray words.
 *
 * The caller has asked the event gate (SFAF_Portal::export_report()).
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SFAF_Event_Report {

    const INK   = '#373433';   // Dark Gray
    const MUTED = '#6B6764';   // portal muted, 5.34:1 on white
    const RULE  = '#D1D3D4';   // Light Gray
    const TEAL  = '#16BECF';   // the accent, as a shape only
    const TINT  = '#F5F6F7';   // portal canvas
    const MARK  = '#FFD900';   // Yellow, the Walk-in highlight

    const M = 54;              // the margin, three quarters of an inch

    /**
     * The figures and the rows, without drawing anything. Public so a check
     * can read what the page will say.
     *
     * @return array
     */
    public static function data( $event_id ) {
        $event_id = (int) $event_id;
        global $wpdb;
        $table    = $wpdb->prefix . 'uc_rsvps';
        $rows     = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE event_id = %d", $event_id ) );
        $count    = 'count' === SFAF_Checkin::mode( $event_id );
        $f = array( 'ahead' => 0, 'checked' => 0, 'ahead_in' => 0, 'walkins' => 0, 'cancelled' => 0 );
        $list = array();
        foreach ( (array) $rows as $r ) {
            $status = (string) $r->status;
            $walk   = ! empty( $r->walk_in );
            $in     = 'confirmed' === $status && ! empty( $r->checked_in_at );
            if ( 'confirmed' === $status ) {
                $walk ? $f['walkins']++ : $f['ahead']++;
                if ( $in ) {
                    $f['checked']++;
                    if ( ! $walk ) {
                        $f['ahead_in']++;
                    }
                }
            } elseif ( 'cancelled' === $status ) {
                $f['cancelled']++;
            }
            if ( 'confirmed' === $status ) {
                if ( $in ) {
                    $where = 'Checked in, ' . sfaf_ap_time( substr( (string) $r->checked_in_at, 11, 5 ) );
                } else {
                    $where = $count ? 'Registered' : "Didn't come";
                }
            } else {
                $where = sfaf_rsvp_status_label( $status );
            }
            $list[] = array(
                'first' => trim( (string) $r->first_name ),
                'last'  => trim( (string) $r->last_name ),
                'email' => trim( (string) $r->email ),
                'phone' => trim( (string) $r->phone ),
                'where' => $where,
                'walk'  => $walk,
                'in'    => $in,
            );
        }
        usort( $list, function ( $a, $b ) {
            $k = strcasecmp( $a['last'], $b['last'] );
            return 0 !== $k ? $k : strcasecmp( $a['first'], $b['first'] );
        } );
        $f['didnt']    = $count ? null : $f['ahead'] - $f['ahead_in'];
        $f['rate']     = ( $count || ! $f['ahead'] ) ? null : (int) round( 100 * $f['ahead_in'] / $f['ahead'] );
        $f['by_count'] = $count;
        $f['attended'] = $count ? SFAF_Checkin::attendance( $event_id ) : null;

        $day   = (string) get_post_meta( $event_id, '_uc_event_date', true );
        $start = (string) get_post_meta( $event_id, '_uc_start_time', true );
        $end   = (string) get_post_meta( $event_id, '_uc_end_time', true );
        $place = class_exists( 'SFAF_Online' ) && SFAF_Online::is_online( $event_id )
            ? 'Online'
            : trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) sfaf_event_location( $event_id ) ) ) );
        return array(
            'title'   => html_entity_decode( get_the_title( $event_id ) ?: '(untitled event)', ENT_QUOTES, 'UTF-8' ),
            'date'    => '' !== $day ? sfaf_ap_date( $day, 'full' ) : '',
            'time'    => '' !== $start ? sfaf_ap_time_range( $start, $end ) : '',
            'place'   => $place,
            'figures' => $f,
            'rows'    => $list,
        );
    }

    /** The file name: the event's slug and the date it was made. */
    public static function filename( $event_id ) {
        $post = get_post( (int) $event_id );
        $slug = ( $post && $post->post_name ) ? $post->post_name : 'event-' . (int) $event_id;
        return 'report-' . sanitize_file_name( $slug ) . '-' . current_time( 'Y-m-d' ) . '.pdf';
    }

    /**
     * The PDF's bytes, or '' when its fonts or logo are missing.
     *
     * @param bool $phones include phone numbers
     * @param bool $emails include emails
     */
    public static function pdf( $event_id, $phones, $emails ) {
        $d   = self::data( $event_id );
        $dir = __DIR__ . '/report/';
        $pdf = new SFAF_PDF();
        if ( ! $pdf->add_font( 'r', $dir . 'Montserrat-Regular.ttf' ) || ! $pdf->add_font( 'b', $dir . 'Montserrat-Bold.ttf' ) ) {
            return '';
        }
        $logo = $pdf->add_png( 'logo', $dir . 'sfaf-logo.png' );

        $L = self::M;
        $R = SFAF_PDF::W - self::M;
        $W = $R - $L;
        $pdf->add_page();

        /* ---- The head: logo, name, date, place, the teal rule. ---- */
        $y = self::M;
        if ( $logo ) {
            $lw = 150;
            $pdf->image( 'logo', $L, $y, $lw, $lw / $pdf->ratio( 'logo' ) );
            $y += $lw / $pdf->ratio( 'logo' ) + 24;
        }
        $pdf->text( $L, $y + $pdf->cap( 'b', 9 ), 'POST-EVENT REPORT', 'b', 9, self::MUTED );
        $y += 22;
        foreach ( $pdf->wrap( 'b', 22, $d['title'], $W ) as $line ) {
            $y += 27;
            $pdf->text( $L, $y, $line, 'b', 22, self::INK );
        }
        $y += 6;
        $when = trim( $d['date'] . ( '' !== $d['time'] ? ', ' . $d['time'] : '' ) );
        foreach ( array_filter( array( $when, $d['place'] ) ) as $fact ) {
            foreach ( $pdf->wrap( 'r', 11, $fact, $W ) as $line ) {
                $y += 17;
                $pdf->text( $L, $y, $line, 'r', 11, self::INK );
            }
        }
        $y += 16;
        $pdf->rect( $L, $y, $W, 2, self::TEAL );
        $y += 22;

        /* ---- The summary: six figures, three to a row. ---- */
        $f = $d['figures'];
        $tiles = array(
            array( 'Registered ahead', (string) $f['ahead'], '' ),
            $f['by_count']
                ? array( 'Attended, counted', null === $f['attended'] ? '–' : (string) $f['attended'], 'Not checked in by name' )
                : array( 'Checked in', (string) $f['checked'], $f['walkins'] ? 'Walk-ins included' : '' ),
            array( "Didn't come", null === $f['didnt'] ? '–' : (string) $f['didnt'], '' ),
            array( 'Walk-ins', (string) $f['walkins'], '' ),
            array( 'Canceled', (string) $f['cancelled'], '' ),
            array( 'Attendance rate', null === $f['rate'] ? '–' : $f['rate'] . '%', null === $f['rate'] ? '' : $f['ahead_in'] . ' of ' . $f['ahead'] . ' registered ahead' ),
        );
        $gap = 10;
        $tw  = ( $W - 2 * $gap ) / 3;
        $th  = 62;
        foreach ( $tiles as $i => $t ) {
            $tx = $L + ( $i % 3 ) * ( $tw + $gap );
            $ty = $y + intdiv( $i, 3 ) * ( $th + $gap );
            $pdf->rect( $tx, $ty, $tw, $th, self::TINT );
            $pdf->text( $tx + 12, $ty + 18, $t[0], 'r', 9, self::MUTED );
            $pdf->text( $tx + 12, $ty + 42, $t[1], 'b', 20, self::INK );
            if ( '' !== $t[2] ) {
                $pdf->text( $tx + 12, $ty + 55, $pdf->fit( 'r', 7.5, $t[2], $tw - 24 ), 'r', 7.5, self::MUTED );
            }
        }
        $y += 2 * $th + $gap + 30;

        /* ---- The list. ---- */
        $pdf->text( $L, $y, 'Registrations', 'b', 13, self::INK );
        $pdf->text( $L + $pdf->width( 'b', 13, 'Registrations' ) + 8, $y, (string) count( $d['rows'] ), 'r', 13, self::MUTED );
        $y += 10;

        $share = array( 'name' => 0.34, 'email' => 0.30, 'phone' => 0.16, 'where' => 0.20 );
        if ( ! $emails ) {
            unset( $share['email'] );
        }
        if ( ! $phones ) {
            unset( $share['phone'] );
        }
        $sum = array_sum( $share );
        $x   = $L;
        $cols = array();
        foreach ( $share as $k => $s ) {
            $cols[ $k ] = array( $x, $W * $s / $sum );
            $x += $W * $s / $sum;
        }
        $heads = array( 'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'where' => 'Check-in' );
        $draw_head = function ( $y ) use ( $pdf, $cols, $heads, $L, $W ) {
            foreach ( $cols as $k => $c ) {
                $pdf->text( $c[0], $y + 14, $heads[ $k ], 'b', 8.5, self::MUTED );
            }
            $pdf->line( $L, $y + 20, $L + $W, $y + 20, self::RULE, 0.75 );
            return $y + 20;
        };
        $y = $draw_head( $y );
        $bottom = SFAF_PDF::H - self::M - 18;
        if ( ! $d['rows'] ) {
            $pdf->text( $L, $y + 18, 'Nobody registered for this event.', 'r', 10, self::INK );
        }
        foreach ( $d['rows'] as $row ) {
            if ( $y + 22 > $bottom ) {
                $pdf->add_page();
                $y = $draw_head( self::M );
            }
            $base = $y + 15;
            $name = trim( $row['first'] . ' ' . $row['last'] );
            $nw   = $cols['name'][1] - 8;
            $tag  = 'Walk-in';
            $tagw = $pdf->width( 'b', 7.5, $tag ) + 10;
            $name = $pdf->fit( 'r', 10, '' !== $name ? $name : '(no name)', $row['walk'] ? $nw - $tagw - 6 : $nw );
            $pdf->text( $cols['name'][0], $base, $name, 'r', 10, self::INK );
            if ( $row['walk'] ) {
                $tx = $cols['name'][0] + $pdf->width( 'r', 10, $name ) + 6;
                $pdf->rect( $tx, $base - 9, $tagw, 12, self::MARK );
                $pdf->text( $tx + 5, $base - 0.5, $tag, 'b', 7.5, self::INK );
            }
            if ( isset( $cols['email'] ) ) {
                $pdf->text( $cols['email'][0], $base, $pdf->fit( 'r', 9, $row['email'], $cols['email'][1] - 8 ), 'r', 9, self::INK );
            }
            if ( isset( $cols['phone'] ) ) {
                $pdf->text( $cols['phone'][0], $base, $pdf->fit( 'r', 9, $row['phone'], $cols['phone'][1] - 8 ), 'r', 9, self::INK );
            }
            $pdf->text( $cols['where'][0], $base, $pdf->fit( $row['in'] ? 'b' : 'r', 9, $row['where'], $cols['where'][1] ), $row['in'] ? 'b' : 'r', 9, self::INK );
            $y += 22;
            $pdf->line( $L, $y, $L + $W, $y, self::RULE, 0.5 );
        }

        /* ---- Every page's foot: when it was made, and the page. ---- */
        $made  = 'Created ' . sfaf_ap_date( current_time( 'Y-m-d' ), 'full' );
        $pages = $pdf->page_count();
        for ( $p = 0; $p < $pages; $p++ ) {
            $pdf->to_page( $p );
            $fy = SFAF_PDF::H - self::M + 18;
            $pdf->text( $L, $fy, $pdf->fit( 'r', 8, $made . ' · ' . $d['title'], $W - 80 ), 'r', 8, self::MUTED );
            $pg = 'Page ' . ( $p + 1 ) . ' of ' . $pages;
            $pdf->text( $R - $pdf->width( 'r', 8, $pg ), $fy, $pg, 'r', 8, self::MUTED );
        }
        return $pdf->output( 'Post-event report: ' . $d['title'] );
    }
}
