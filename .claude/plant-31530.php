<?php
/**
 * THE 3.153.0 CHECKS, MADE TO FAIL ON PURPOSE.
 *
 *     php .claude/plant-31530.php [part of a plant's name]
 *
 * Plants, one at a time, a fault in each part of 3.153.0 (the message log,
 * team organizers, who sees what, the ranges, last FY, the charts, the gaps,
 * the lists, the files, the page, its routes, the Users & Teams form, the
 * page in Chrome, the embed left alone) and runs the check that must catch
 * it. Every file is put back from memory. Commit first, and never run this
 * while run-all.sh is running.
 */

$root = dirname( __DIR__ );
$PT = 'includes/class-sfaf-portal.php';
$AN = 'includes/class-sfaf-analytics.php';
$RP = 'includes/class-sfaf-reports.php';
$TM = 'includes/class-sfaf-teams.php';
$EM = 'includes/class-sfaf-email.php';
$RM = 'includes/class-sfaf-reminders.php';
$PC = 'public/css/portal.css';
$PJ = 'public/js/portal.js';
$EJ = 'public/js/embed.js';
$T  = 'release-31530-test.php';
$E  = 'release-31530-editor-test.php';
$L  = 'release-31530-live.php --run';
$I  = 'embed-identity-test.php';
$A  = 'event-access-test.php';

$plants = array(
    /* M. The message log. */
    'no event in the log' => array( $T, 'PLANT M.1', array(
        array( $EM, "            'event_id' => (int) \$event_id,\n            'sent_at'  => current_time( 'mysql' ),", "            'event_id' => 0,\n            'sent_at'  => current_time( 'mysql' )," ),
    ) ),
    'an invalid address keeps its event' => array( $T, 'PLANT M.2', array(
        array( $EM, "        if ( ! is_email( \$to ) ) {\n            self::\$about = array( 'event' => 0, 'kind' => '' );\n            return false;", "        if ( ! is_email( \$to ) ) {\n            return false;" ),
    ) ),
    'a refused send logged' => array( $T, 'PLANT M.3', array(
        array( $EM, "        if ( \$ok ) {\n            self::log_sent( \$about['event'], \$about['kind'] );\n        }", "        self::log_sent( \$about['event'], \$about['kind'] );" ),
    ) ),
    'the address in the log' => array( $T, 'PLANT M.4', array(
        array( $EM, "            self::log_sent( \$about['event'], \$about['kind'] );", "            self::log_sent( \$about['event'], \$to );" ),
    ) ),
    'a reminder that says nothing of its event' => array( $T, 'PLANT M.5', array(
        array( $RM, "        SFAF_Email::about( \$event_id, 'reminder' );\n", '' ),
    ) ),
    'messages after today' => array( $T, 'PLANT M.6', array(
        array( $AN, "        \$to   = min( \$to, \$today );", "        \$to   = \$to;" ),
    ) ),
    'replies counted as sent' => array( $T, 'PLANT M.7', array(
        array( $AN, "\" WHERE direction = 'out' AND created_at >= %s AND created_at <= %s\"", "\" WHERE created_at >= %s AND created_at <= %s\"" ),
    ) ),
    'messages only for events dated in the range' => array( $T, 'PLANT M.8', array(
        array( $AN, "\$msgs    = self::messages( \$any, ", "\$msgs    = self::messages( \$ids, " ),
    ) ),

    /* T. Team organizers. */
    'no suggestion from a series\' default' => array( $T, 'PLANT T.1', array(
        array( $TM, "SFAF_Access::teams( \$eid )", "SFAF_Teams::access_for_event( \$eid )" ),
    ) ),
    'the suggestion applied' => array( $T, 'PLANT T.2', array(
        array( $TM, "        foreach ( \$team['organizers'] as \$tid ) {\n            if ( SFAF_Organizers::exists( \$tid ) ) {", "        foreach ( \$team['organizers_saved'] ? \$team['organizers'] : self::suggested_organizers()[ \$id ] as \$tid ) {\n            if ( SFAF_Organizers::exists( \$tid ) ) {" ),
    ) ),
    'a form speaks for every organizer' => array( $T, 'PLANT T.3', array(
        array( $TM, "            if ( ! in_array( \$tid, \$offered, true ) ) {\n                \$kept[] = \$tid;", "            if ( false ) {\n                \$kept[] = \$tid;" ),
    ) ),
    'saved empty is never saved' => array( $T, 'PLANT T.4', array(
        array( $TM, "'organizers_saved' => isset( \$team['organizers'] ) && is_array( \$team['organizers'] ),", "'organizers_saved' => ! empty( \$team['organizers'] )," ),
    ) ),
    'saving members drops the organizers' => array( $T, 'PLANT T.5', array(
        array( $TM, "        \$raw[ \$id ]['name']    = \$name;\n        \$raw[ \$id ]['users']   = \$members;", "        \$raw[ \$id ]['name']    = \$name;\n        unset( \$raw[ \$id ]['organizers'] );\n        \$raw[ \$id ]['users']   = \$members;" ),
    ) ),

    /* V. Who sees what. */
    'a team member sees what they can edit' => array( $T, 'PLANT V.1', array(
        array( $AN, "        if ( 'teams' === \$scope['how'] ) {\n            foreach ( SFAF_Organizers::for_event( (int) \$event_id ) as \$t ) {", "        if ( false ) {\n            foreach ( SFAF_Organizers::for_event( (int) \$event_id ) as \$t ) {" ),
    ) ),
    'a team member offered everything' => array( $T, 'PLANT V.2', array(
        array( $AN, "        if ( 'all' === \$scope['how'] ) {\n            foreach ( SFAF_Organizers::all()", "        if ( 'own' !== \$scope['how'] ) {\n            foreach ( SFAF_Organizers::all()" ),
    ) ),
    'a filter outside the choices applied' => array( $T, 'PLANT V.3', array(
        array( $AN, "            if ( \$a[ \$k ] && ! isset( \$choices[ \$k ][ \$a[ \$k ] ] ) ) {\n                \$a[ \$k ] = 0;", "            if ( false ) {\n                \$a[ \$k ] = 0;" ),
    ) ),
    'their own events are everybody\'s' => array( $T, 'PLANT V.4', array(
        array( $AN, "        return SFAF_Portal::user_can_edit_event( (int) \$user_id, (int) \$event_id );\n    }", "        return true;\n    }" ),
    ) ),
    'the gate left out of in_scope, in the source' => array( $A, 'PLANT R.3', array(
        array( $AN, "        return SFAF_Portal::user_can_edit_event( (int) \$user_id, (int) \$event_id );\n    }", "        return true;\n    }" ),
    ) ),
    'all of SFAF for any calendar role, in the source' => array( $A, 'PLANT R.4', array(
        array( $AN, "        if ( 'admin' === SFAF_Portal::get_role( \$user_id ) ) {\n            return array( 'how' => 'all'", "        if ( SFAF_Portal::get_role( \$user_id ) ) {\n            return array( 'how' => 'all'" ),
    ) ),
    'the export open to anybody signed in' => array( $A, 'PLANT R.2', array(
        array( $PT, "        \$user = wp_get_current_user();\n        if ( ! self::get_role( \$user->ID ) ) {\n            wp_die( 'Denied' );\n        }\n        \$d    = SFAF_Analytics::data(", "        \$user = wp_get_current_user();\n        \$d    = SFAF_Analytics::data(" ),
    ) ),

    /* R. The ranges. */
    'From after To accepted' => array( $T, 'PLANT R.1', array(
        array( $AN, "|| ! preg_match( \$date, \$to ) || \$from > \$to ) {", "|| ! preg_match( \$date, \$to ) ) {" ),
    ) ),

    /* C. Last FY. */
    'last FY to its end, not to the same day' => array( $T, 'PLANT C.1', array(
        array( $AN, "            \$p_to   = date( 'Y-m-d', strtotime( \$a['today'] . ' 12:00:00 -1 year' ) );\n", "            \$p_to   = ( (int) substr( \$a['to'], 0, 4 ) - 1 ) . substr( \$a['to'], 4 );\n" ),
    ) ),
    'a rate\'s change without points' => array( $T, 'PLANT C.2', array(
        array( $AN, "\$unit = in_array( \$k, array( 'rate', 'here' ), true ) ? ( 1.0 === abs( \$diff ) ? ' point' : ' points' ) : '';", "\$unit = '';" ),
    ) ),
    'messages compared from before they were recorded' => array( $T, 'PLANT C.2', array(
        array( $AN, "if ( isset( \$since[ \$k ] ) && ( '' === \$since[ \$k ] || \$since[ \$k ] > \$d['prev']['from'] ) ) {", "if ( false ) {" ),
    ) ),
    'Last FY compared too' => array( $T, 'PLANT C.3', array(
        array( $AN, "        if ( 'this_fy' === \$a['range'] ) {\n            \$p_from", "        if ( 'custom' !== \$a['range'] ) {\n            \$p_from" ),
    ) ),

    /* H. The charts and the table. */
    'only months with attendance' => array( $T, 'PLANT H.1', array(
        array( $AN, "            \$months[ \$m ] = 0;\n        }\n        foreach ( \$ev as \$e ) {", "        }\n        foreach ( \$ev as \$e ) {" ),
    ) ),
    'a shared event counted once' => array( $T, 'PLANT H.2', array(
        array( $AN, "                if ( count( \$keys ) > 1 ) {\n                    \$shared = true;\n                }", "                if ( count( \$keys ) > 1 ) {\n                    \$shared = true;\n                    \$keys   = array( \$keys[0] );\n                }" ),
    ) ),
    'unique people per group are its events' => array( $T, 'PLANT H.3', array(
        array( $AN, "            \$g['unique'] = count( \$g['people'] );", "            \$g['unique'] = \$g['events'];" ),
    ) ),
    'by organizer whatever is chosen' => array( $T, 'PLANT H.4', array(
        array( $AN, "        \$kind    = \$a['organizer'] ? 'series' : 'organizer';", "        \$kind    = 'organizer';" ),
    ) ),
    'a text counted as no updates' => array( $T, 'PLANT H.5', array(
        array( $RP, "                    if ( 'sms' === \$ch || 'whatsapp' === \$ch ) {", "                    if ( 'whatsapp' === \$ch ) {" ),
    ) ),
    'counts left out unsaid' => array( $T, 'PLANT H.6', array(
        array( $AN, "            'note'  => \$t['entered'] ? 'People counted as a number are not in this split.' : '',", "            'note'  => ''," ),
    ) ),

    /* G. The gaps. */
    'unrecorded means no box' => array( $T, 'PLANT G.1', array(
        array( $AN, "                if ( '' === \$e['how'] ) {\n                    \$out['unrecorded']['ids'][] = \$id;", "                if ( '' === \$e['how'] && 'name' === \$e['how'] ) {\n                    \$out['unrecorded']['ids'][] = \$id;" ),
    ) ),
    'an entered count is no check-in' => array( $T, 'PLANT G.2', array(
        array( $AN, " && 0 === (int) \$e['checked'] && 'count' !== \$e['how'] ) {", " && 0 === (int) \$e['checked'] ) {" ),
    ) ),
    'seven days to the minute is late' => array( $T, 'PLANT G.3', array(
        array( $AN, "\$start - \$live < self::LATE_DAYS * DAY_IN_SECONDS", "\$start - \$live <= self::LATE_DAYS * DAY_IN_SECONDS" ),
    ) ),
    'five registrations is few' => array( $T, 'PLANT G.4', array(
        array( $AN, "&& sfaf_event_takes_rsvps( \$id ) && \$ahead < self::LOW_REGS ) {", "&& sfaf_event_takes_rsvps( \$id ) && \$ahead <= self::LOW_REGS ) {" ),
    ) ),
    'few registrations where nobody registers here' => array( $T, 'PLANT G.4', array(
        array( $AN, "&& sfaf_event_takes_rsvps( \$id ) && \$ahead < self::LOW_REGS ) {", "&& \$ahead < self::LOW_REGS ) {" ),
    ) ),
    'a series picture is no picture' => array( $T, 'PLANT G.5', array(
        array( $AN, "            if ( ! SFAF_No_Picture::has_picture( \$id ) ) {", "            if ( '' === (string) get_post_meta( \$id, '_uc_external_image', true ) ) {" ),
    ) ),
    'forty percent is not many' => array( $T, 'PLANT G.6', array(
        array( $AN, "100 * ( \$s['ahead'] - \$s['came'] ) >= self::NOSHOW_PCT * \$s['ahead']", "100 * ( \$s['ahead'] - \$s['came'] ) > self::NOSHOW_PCT * \$s['ahead']" ),
    ) ),
    'ten registrations is too few' => array( $T, 'PLANT G.6', array(
        array( $AN, "if ( \$s['ahead'] >= self::NOSHOW_MIN && ", "if ( \$s['ahead'] > self::NOSHOW_MIN && " ),
    ) ),
    'no-shows from a count' => array( $T, 'PLANT G.6', array(
        array( $AN, "                if ( 'name' === \$e['how'] ) {\n                    \$sid = SFAF_Series::id_for_event( \$id );", "                if ( 'count' === \$e['how'] || 'name' === \$e['how'] ) {\n                    \$sid = SFAF_Series::id_for_event( \$id );" ),
    ) ),
    'an opened reply is unread' => array( $T, 'PLANT G.7', array(
        array( $AN, "            if ( ! isset( \$want[ \$eid ] ) || (int) \$r->id <= ( isset( \$marks[ \$eid ] ) ? \$marks[ \$eid ] : 0 ) ) {", "            if ( ! isset( \$want[ \$eid ] ) ) {" ),
    ) ),
    'an answered reply is unread' => array( $T, 'PLANT G.7', array(
        array( $AN, "&& (int) \$x->id > (int) \$r->id ) {\n                    continue 2;", "&& (int) \$x->id > (int) \$r->id ) {\n                    // answered" ),
    ) ),
    'a waitlist is not full' => array( $T, 'PLANT G.8', array(
        array( $AN, "            \$full = \$waiting > 0;", "            \$full = false;" ),
    ) ),

    /* L. The lists. */
    'every title to the public page' => array( $T, 'PLANT L.1', array(
        array( $AN, "        if ( SFAF_Portal::user_can_edit_event( (int) \$user_id, \$event_id ) ) {\n            return SFAF_Portal::link(", "        if ( false ) {\n            return SFAF_Portal::link(" ),
    ) ),
    'a private event\'s address listed' => array( $T, 'PLANT L.2', array(
        array( $AN, "if ( 'publish' === get_post_status( \$event_id ) && ! SFAF_Privacy::is_private( \$event_id ) ) {", "if ( 'publish' === get_post_status( \$event_id ) ) {" ),
    ) ),

    /* O. The files. */
    'emails in what the page is drawn from' => array( $T, 'PLANT O.1', array(
        array( $RP, "\$who            = md5( self::identity( \$r ) );", "\$who            = self::identity( \$r );" ),
    ) ),
    'names in a list' => array( $T, 'PLANT O.2', array(
        array( $AN, "return array( self::n( \$e['registered'] ), SFAF_Reports::attended_cell( \$e ), self::n( \$e['walkins'] ) );", "return array( self::n( \$e['registered'] ), SFAF_Reports::attended_cell( \$e ), self::n( \$e['walkins'] ) . ' ' . implode( ' ', wp_list_pluck( SFAF_Attendance::rows( \$id ), 'first_name' ) ) );" ),
    ) ),
    'the event list always in the CSV' => array( $T, 'PLANT O.3', array(
        array( $AN, "        if ( \$d['args']['events'] ) {\n            \$put( array() );", "        if ( true ) {\n            \$put( array() );" ),
    ) ),
    'a formula left a formula' => array( $T, 'PLANT O.4', array(
        array( $AN, "if ( '' !== \$v && in_array( \$v[0], array( '=', '+', '-', '@', \"\\t\", \"\\r\" ), true ) ) {", "if ( false ) {" ),
    ) ),
    'the filters line not wrapped' => array( $T, 'PLANT O.5', array(
        array( $AN, "foreach ( \$pdf->wrap( 'r', 10, self::filters_line( \$d ), \$W ) as \$line ) {", "foreach ( array( self::filters_line( \$d ) ) as \$line ) {" ),
    ) ),
    'a table cell not cut to its column' => array( $T, 'PLANT O.6', array(
        array( $AN, "\$pdf->fit( 'r', 9, (string) \$r[ \$i ], \$c[1] - 6 )", "(string) \$r[ \$i ]" ),
    ) ),
    'a tile\'s change drawn over its figure' => array( $T, 'PLANT O.6', array(
        array( $AN, "                \$pdf->text( \$tx + 8, \$ty + 56, ", "                \$pdf->text( \$tx + 8, \$ty + 36, " ),
    ) ),
    'no filters at the top of the PDF' => array( $T, 'PLANT O.7', array(
        array( $AN, "foreach ( \$pdf->wrap( 'r', 10, self::filters_line( \$d ), \$W ) as \$line ) {", "foreach ( \$pdf->wrap( 'r', 10, '', \$W ) as \$line ) {" ),
    ) ),
    'the filters line warns with none' => array( $T, 'PLANT O.8', array(
        array( $AN, "        \$parts = array();\n        foreach ( \$d['filters'] as \$f ) {", "        foreach ( \$d['filters'] as \$f ) {" ),
    ) ),

    /* A. The page. */
    'Reports back in the sidebar' => array( $E, 'PLANT A.1', array(
        array( $PT, "        \$nav['analytics'] = array( 'Analytics', 'analytics', 'book' );", "        \$nav['reports'] = array( 'Reports', 'reports', 'book' );" ),
    ) ),
    'Save view as PDF not green' => array( $E, 'PLANT A.2', array(
        array( $PT, "value=\"pdf\" class=\"uc-btn uc-btn-primary\">Save view as PDF</button>", "value=\"pdf\" class=\"uc-btn\">Save view as PDF</button>" ),
    ) ),
    'Include event list ticked' => array( $E, 'PLANT A.3', array(
        array( $PT, "<input type=\"checkbox\" name=\"events\" value=\"1\" />", "<input type=\"checkbox\" name=\"events\" value=\"1\" checked />" ),
    ) ),
    'no Last FY' => array( $E, 'PLANT A.4', array(
        array( $AN, "'this_fy' => 'This FY', 'last_fy' => 'Last FY', ", "'this_fy' => 'This FY', " ),
    ) ),
    'tiles that go nowhere' => array( $E, 'PLANT A.5', array(
        array( $PT, "href=\"<?php echo esc_url( \$q( array( 'list' => \$tile['list'] ), '#uc-an-list' ) ); ?>\" data-uc-an-tile", "href=\"#\" data-uc-an-tile" ),
    ) ),
    'the gaps unmarked' => array( $E, 'PLANT A.6', array(
        array( $PT, "<tr data-uc-an-gap=\"<?php echo esc_attr( \$key ); ?>\">", "<tr>" ),
    ) ),
    'a chip that removes nothing' => array( $E, 'PLANT A.7', array(
        array( $AN, "'without' => self::query( \$a, array( \$k => 0, 'list' => '' ) )", "'without' => self::query( \$a, array( 'list' => '' ) )" ),
    ) ),
    'no list for its address' => array( $E, 'PLANT A.8', array(
        array( $PT, "        <?php if ( \$d['list'] ) : ?>\n            <section class=\"uc-section\" id=\"uc-an-list\"", "        <?php if ( false ) : ?>\n            <section class=\"uc-section\" id=\"uc-an-list\"" ),
    ) ),

    /* R. The routes. */
    '/reports left behind' => array( $E, 'PLANT R.1', array(
        array( $PT, "            wp_safe_redirect( \$this->url( 'analytics' ), 301 );\n            exit;\n", "            // gone\n" ),
    ) ),
    'the export under another nonce' => array( $E, 'PLANT R.2', array(
        array( $PT, "wp_verify_nonce( \$nonce, 'uc_portal_analytics' )", "wp_verify_nonce( \$nonce, 'uc_portal_export' )" ),
    ) ),

    /* B. A team's organizers. */
    'organizers not offered' => array( $E, 'PLANT B.1', array(
        array( $PT, "                                        <input type=\"hidden\" name=\"team_organizers_offered[]\" value=\"<?php echo (int) \$o->term_id; ?>\" />\n", '' ),
    ) ),
    'the suggestion not ticked' => array( $E, 'PLANT B.2', array(
        array( $PT, "\$org_ticked = \$org_saved ? \$team['organizers'] : array_map( 'intval', (array) \$suggested );", "\$org_ticked = \$team['organizers'];" ),
    ) ),
    'showing the suggestion saves it' => array( $E, 'PLANT B.3', array(
        array( $PT, "                \$suggested = SFAF_Teams::suggested_organizers();\n                break;", "                \$suggested = SFAF_Teams::suggested_organizers();\n                foreach ( \$suggested as \$sid => \$sorg ) { SFAF_Teams::set_organizers( \$sid, \$sorg, \$sorg ); }\n                break;" ),
    ) ),
    'save_team stores no organizers' => array( $E, 'PLANT B.4', array(
        array( $PT, "                    SFAF_Teams::set_organizers(\n                        \$saved,", "                    0 && SFAF_Teams::set_organizers(\n                        \$saved," ),
    ) ),
    'the organizers form empties the team' => array( $E, 'PLANT B.5', array(
        array( $PT, "                    ? array_map( 'intval', (array) wp_unslash( \$_POST['team_offered'] ) )\n                    : array();\n                \$saved = SFAF_Teams::save(", "                    ? array_map( 'intval', (array) wp_unslash( \$_POST['team_offered'] ) )\n                    : null;\n                \$saved = SFAF_Teams::save(" ),
    ) ),

    /* In Chrome. */
    'Save view as PDF on the left, in Chrome' => array( $L, 'PLANT A:', array(
        array( $PC, ".uc-an-save .uc-check { margin: 0; }", ".uc-an-save .uc-check { margin: 0; }\n.uc-an-save { order: -1; }" ),
    ) ),
    'brand teal bars, in Chrome' => array( $L, 'PLANT A:', array(
        array( $PC, "min-width: 2px; border-radius: 99px; background: var(--uc-accent-text); }", "min-width: 2px; border-radius: 99px; background: #16BECF; }" ),
    ) ),
    'three tiles to a row, in Chrome' => array( $L, 'PLANT A:', array(
        array( $PC, ".uc-an-tiles { margin-bottom: 12px; }", ".uc-an-tiles { margin-bottom: 12px; grid-template-columns: repeat(3, 1fr); }" ),
    ) ),
    'a table clipped by its card, in Chrome' => array( $L, 'PLANT A:', array(
        array( $PC, ".uc-an-scroll { overflow-x: auto; }", ".uc-an-scroll { overflow-x: clip; }" ),
    ) ),
    'From and To on top of each other, in Chrome' => array( $L, 'PLANT A:', array(
        array( $PC, ".uc-an-controls .uc-an-date { flex-basis: 140px; }", ".uc-an-controls .uc-an-date { flex-basis: 140px; margin-right: -160px; }" ),
    ) ),
    'typing a date leaves the range, in Chrome' => array( $L, 'PLANT A:', array(
        array( $PJ, "if (range && box.value) { range.value = 'custom'; }", "" ),
    ) ),
    'the organizers off the team, in Chrome' => array( $L, 'PLANT B:', array(
        array( $PC, ".uc-team-organizers-form .uc-team-actions { margin-top: 10px; }", ".uc-team-organizers-form .uc-team-actions { margin-top: 10px; margin-left: 900px; }" ),
    ) ),

    /* The embed. */
    'a public file changes' => array( $I, 'differs from 3.152.0', array(
        array( $EJ, " *        data-category=\"support-groups\"\n", " *        data-category=\"support-groups\" \n" ),
    ) ),
);
$missed = 0;
$only = isset( $argv[1] ) ? $argv[1] : '';
foreach ( $plants as $name => $p ) {
    if ( '' !== $only && false === strpos( $name, $only ) ) { continue; }
    list( $check, $want, $edits ) = $p;
    $saved = array();
    foreach ( $edits as $e ) {
        list( $file, $from, $to ) = $e;
        $path = $root . '/' . $file;
        if ( ! isset( $saved[ $path ] ) ) { $saved[ $path ] = file_get_contents( $path ); }
        $now = file_get_contents( $path );
        if ( 1 !== substr_count( $now, $from ) ) {
            foreach ( $saved as $sp => $orig ) { file_put_contents( $sp, $orig ); }
            echo "ANCHOR NOT UNIQUE for \"$name\" in $file (" . substr_count( $now, $from ) . ")\n";
            exit( 1 );
        }
        file_put_contents( $path, str_replace( $from, $to, $now ) );
    }
    $parts = explode( ' ', $check, 2 );
    $out = shell_exec( 'cd ' . escapeshellarg( $root ) . ' && php ' . escapeshellarg( __DIR__ . '/' . $parts[0] ) . ( isset( $parts[1] ) ? ' ' . $parts[1] : '' ) . ' 2>&1' );
    foreach ( $saved as $sp => $orig ) { file_put_contents( $sp, $orig ); }
    $caught = ( false !== strpos( (string) $out, $want ) );
    echo ( $caught ? 'caught  ' : 'MISSED  ' ) . $name . "\n";
    if ( ! $caught ) { $missed++; echo '        ' . str_replace( "\n", "\n        ", trim( substr( (string) $out, -1500 ) ) ) . "\n"; }
}
echo $missed ? "$missed PLANT(S) MISSED\n" : "every plant caught.\n";
exit( $missed ? 1 : 0 );
