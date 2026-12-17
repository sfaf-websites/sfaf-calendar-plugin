<?php
/**
 * THE 3.154.0 CHECKS, MADE TO FAIL ON PURPOSE.
 *
 *     php .claude/plant-31540.php [part of a plant's name]
 *
 * Plants, one at a time, a fault in each part of 3.154.0 (the address,
 * several filters, a row per choice, the trend, the splits, last FY, the
 * PDF that is the page printed, the page, its stylesheet, script and font,
 * and the page in Chrome) and runs the check that must catch it. Every file
 * is put back from memory. Commit first, and never run this while run-all.sh
 * is running.
 */

$root = dirname( __DIR__ );
$AN = 'includes/class-sfaf-analytics.php';
$PT = 'includes/class-sfaf-portal.php';
$RC = 'admin/css/analytics-report.css';
$RJ = 'admin/js/analytics-report.js';
$T  = 'release-31540-test.php';
$E  = 'release-31540-editor-test.php';
$L  = 'release-31540-live.php --run';

$plants = array(

    /* I. The address. */
    'anything in a list of ids' => array( $T, 'PLANT I.1', array(
        array( $AN, '            if ( preg_match( \'/^\\d+$/\', $p ) && (int) $p > 0 ) {', '            if ( \'\' !== $p ) {' ),
    ) ),
    'any figure for the trend' => array( $T, 'PLANT I.2', array(
        array( $AN, '            \'stat\'      => isset( self::STATS[ $stat ] ) ? $stat : \'attended\',', '            \'stat\'      => \'\' !== (string) $stat ? $stat : \'attended\',' ),
    ) ),
    'only the first of a list in the address' => array( $T, 'PLANT I.3', array(
        array( $AN, '                $out[ $k ] = implode( \',\', $ids );', '                $out[ $k ] = (string) $ids[0];' ),
    ) ),

    /* F. Several filters. */
    'every chosen organizer must match' => array( $T, 'PLANT F.1', array(
        array( $AN, '        if ( $a[\'organizer\'] && ! array_intersect( $a[\'organizer\'], ', '        if ( $a[\'organizer\'] && array_diff( $a[\'organizer\'], ' ),
    ) ),
    'any kind chosen is enough' => array( $T, 'PLANT F.2', array(
        array( $AN, '        if ( $a[\'category\'] && ! array_intersect( $a[\'category\'], array_map( \'intval\', wp_list_pluck( self::terms( $id, SFAF_Categories::TAXONOMY ), \'term_id\' ) ) ) ) {
            return false;
        }
        return true;', '        if ( $a[\'category\'] && ! array_intersect( $a[\'category\'], array_map( \'intval\', wp_list_pluck( self::terms( $id, SFAF_Categories::TAXONOMY ), \'term_id\' ) ) ) ) {
            return false;
        }
        return $a[\'organizer\'] || $a[\'series\'] || $a[\'category\'] ? false : true;' ),
    ) ),
    'a chip that removes its whole kind' => array( $T, 'PLANT F.3', array(
        array( $AN, '\'without\' => self::query( $a, array( $k => array_values( array_diff( $a[ $k ], array( $id ) ) ), \'list\' => \'\' ) )', '\'without\' => self::query( $a, array( $k => array(), \'list\' => \'\' ) )' ),
    ) ),
    'every series offered whatever organizer is chosen' => array( $T, 'PLANT F.4', array(
        array( $AN, '            $choices[\'series\'] = self::series_of( $user_id, $a[\'organizer\'], $choices[\'series\'] );
', '' ),
    ) ),
    'an organizer outside the team\'s applied' => array( $T, 'PLANT F.5', array(
        array( $AN, 'function ( $id ) use ( $choices ) { return isset( $choices[\'organizer\'][ $id ] ); }', 'function ( $id ) use ( $choices ) { return true; }' ),
    ) ),
    'a series outside the organizers chosen applied' => array( $T, 'PLANT F.6', array(
        array( $AN, "function ( \$id ) use ( \$choices, \$k ) { return isset( \$choices[ \$k ][ \$id ] ); }", "function ( \$id ) use ( \$choices, \$k ) { return true; }" ),
    ) ),

    /* G. A row per choice. */
    'a row for every organizer of the events' => array( $T, 'PLANT G.1', array(
        array( $AN, '        if ( $a[ $kind ] ) {
            $choices = array_intersect_key(', '        if ( false ) {
            $choices = array_intersect_key(' ),
    ) ),
    'a bar that keeps every choice' => array( $T, 'PLANT G.2', array(
        array( $AN, 'self::query( $a, array( $groups[\'kind\'] => $g[\'id\'], \'list\' => \'\' ) )', 'self::query( $a, array( \'list\' => \'\' ) )' ),
    ) ),

    /* W. The trend. */
    'months after today' => array( $T, 'PLANT W.1', array(
        array( $AN, '$m <= self::month_of( $last ) && count( $spans ) < 120;', '$m <= self::month_of( $a[\'to\'] ) && count( $spans ) < 120;' ),
    ) ),
    'a step counting every event, whatever its date' => array( $T, 'PLANT W.2', array(
        array( $AN, '                if ( \'held\' !== $e[\'state\'] || $e[\'date\'] < $from || $e[\'date\'] > $to ) {', '                if ( \'held\' !== $e[\'state\'] ) {' ),
    ) ),
    'a step that opens the whole range' => array( $T, 'PLANT W.3', array(
        array( $AN, '                \'href\'   => self::query( $a, array( \'range\' => \'custom\', \'from\' => $from, \'to\' => $to, \'list\' => \'\' ) ),', '                \'href\'   => self::query( $a, array( \'list\' => \'\' ) ),' ),
    ) ),
    'weeks of seven days from the 1st' => array( $T, 'PLANT W.4', array(
        array( $AN, '( 7 - (int) date( \'N\', $ts ) ) * DAY_IN_SECONDS', '6 * DAY_IN_SECONDS' ),
    ) ),
    'a week past the month\'s end' => array( $T, 'PLANT W.5', array(
        array( $AN, '                $end = min( date( \'Y-m-d\', $ts + ( 7 - (int) date( \'N\', $ts ) ) * DAY_IN_SECONDS ), $a[\'to\'] );', '                $end = date( \'Y-m-d\', $ts + ( 7 - (int) date( \'N\', $ts ) ) * DAY_IN_SECONDS );' ),
    ) ),
    'every month of a long range' => array( $T, 'PLANT W.6', array(
        array( $AN, '        if ( count( $steps ) > 36 ) {', '        if ( count( $steps ) > 360 ) {' ),
    ) ),

    /* S. The splits. */
    'canceled never counted' => array( $T, 'PLANT S.1', array(
        array( $AN, '$part( \'Canceled\', $t[\'canceled\'], \'canceled\' )', '$part( \'Canceled\', 0, \'canceled\' )' ),
    ) ),
    'registered ahead, came or not' => array( $T, 'PLANT S.2', array(
        array( $AN, '$part( \'Registered\', $t[\'rate_in\'], \'rate\' )', '$part( \'Registered\', $t[\'rate_ahead\'], \'rate\' )' ),
    ) ),
    'WhatsApp counted as texts' => array( $T, 'PLANT S.3', array(
        array( $AN, '$part( \'Texts\', $m[\'sms\'], \'sms\' )', '$part( \'Texts\', $m[\'sms\'] + $m[\'whatsapp\'], \'sms\' )' ),
    ) ),
    'no return visits' => array( $T, 'PLANT S.4', array(
        array( $AN, '        $back = max( 0, $named - (int) $t[\'unique\'] );', '        $back = 0;' ),
    ) ),

    /* N. Last FY. */
    'a change on a year with nothing' => array( $T, 'PLANT N.1', array(
        array( $AN, 'if ( null === $tile[\'raw\'] || null === $was || $none || ', 'if ( null === $tile[\'raw\'] || null === $was || ' ),
    ) ),
    'unique people from a count' => array( $T, 'PLANT N.2', array(
        array( $AN, '\'unique\' => $named, \'walkins\' => $named );', '\'unique\' => (int) $p[\'known\'], \'walkins\' => $named );' ),
    ) ),

    /* P. The PDF is the page printed. */
    'a PDF on the server again' => array( $T, 'PLANT P.1', array(
        array( $PT, '        $d    = SFAF_Analytics::data( $user->ID, SFAF_Analytics::args( wp_unslash( $_GET ) ) );
        $name = SFAF_Analytics::filename( $d );', '        $d    = SFAF_Analytics::data( $user->ID, SFAF_Analytics::args( wp_unslash( $_GET ) ) );
        if ( isset( $_GET[\'format\'] ) && \'pdf\' === $_GET[\'format\'] ) { wp_die( \'PDF\' ); }
        $name = SFAF_Analytics::filename( $d );' ),
    ) ),
    'no trend in the CSV' => array( $T, 'PLANT P.2', array(
        array( $AN, '        if ( $d[\'trend\'][\'steps\'] ) {
            $put( array() );', '        if ( false ) {
            $put( array() );' ),
    ) ),

    /* K. The page. */
    'no kicker' => array( $E, 'PLANT K.1', array(
        array( $PT, '<p class="sfaf-cal-report-kicker"><span>SFAF events calendar</span></p>', '' ),
    ) ),
    'unique people before events held' => array( $E, 'PLANT K.2', array(
        array( $PT, '                                \'held\'   => array( $num( $t[\'held\'] ), \'\' ),
                                \'unique\' => array( $num( $t[\'unique\'] ), \'\' ),', '                                \'unique\' => array( $num( $t[\'unique\'] ), \'\' ),
                                \'held\'   => array( $num( $t[\'held\'] ), \'\' ),' ),
    ) ),
    'how people came before language' => array( $E, 'PLANT K.3', array(
        array( $PT, 'data-sfaf-cal-part="came" data-uc-an-chart="came">', 'data-sfaf-cal-part="lang" data-uc-an-chart="came">' ),
    ) ),
    'a split with no table' => array( $E, 'PLANT K.4', array(
        array( $PT, '            <?php if ( \'\' !== $split[\'note\'] ) : ?><p class="sfaf-cal-report-note"><?php echo esc_html( $split[\'note\'] ); ?></p><?php endif; ?>
            <details class="sfaf-cal-hours-table">', '            <?php if ( \'\' !== $split[\'note\'] ) : ?><p class="sfaf-cal-report-note"><?php echo esc_html( $split[\'note\'] ); ?></p><?php endif; ?>
            <details class="sfaf-cal-split-table">' ),
    ) ),
    'a number that counts to another' => array( $E, 'PLANT K.5', array(
        array( $PT, '\'" data-dec="\' . (int) $dec . \'">\' . esc_html( $shown ) . \'</span>\';', '\'" data-dec="\' . (int) $dec . \'">\' . esc_html( (string) round( $v ) ) . \'</span>\';' ),
    ) ),
    'the trend always Total attendance' => array( $E, 'PLANT K.6', array(
        array( $PT, '<?php echo $key === $a[\'stat\'] ? \'\' : \' hidden\'; ?>', '<?php echo \'attended\' === $key ? \'\' : \' hidden\'; ?>' ),
    ) ),
    'a column with no figure on hover' => array( $E, 'PLANT K.7', array(
        array( $PT, '                                        <span class="sfaf-cal-tip" aria-hidden="true"><?php echo esc_html( $s[\'name\'] . \': \' . $shown( $v ) ); ?></span>
', '' ),
    ) ),
    'the event list ticked to print' => array( $E, 'PLANT K.8', array(
        array( $PT, 'data-sfaf-cal-include<?php checked( \'events\' !== $key ); ?>', 'data-sfaf-cal-include<?php checked( true ); ?>' ),
    ) ),
    'a name in the event list' => array( $E, 'PLANT K.9', array(
        array( $PT, '$ev[\'cols\'] = array( \'Registered\', \'Attended\', \'Walk-ins\' );', '$ev[\'cols\'] = array( \'Registered\', \'Attended\', \'Walk-ins\', \'Name\' );' ),
    ) ),
    'a caladmin class in the report' => array( $E, 'PLANT K.10', array(
        array( $PT, '                    <h2>Calendar analytics</h2>', '                    <h2 class="uc-section-title">Calendar analytics</h2>' ),
    ) ),

    /* C. The stylesheet. */
    'the guide\'s angle changed' => array( $E, 'PLANT C.1', array(
        array( $RC, '--r-angle: -9.5deg;', '--r-angle: -12deg;' ),
    ) ),
    'a round chip' => array( $E, 'PLANT C.2', array(
        array( $RC, '.sfaf-cal-chip { display: inline-flex;', '.sfaf-cal-chip { border-radius: 4px; display: inline-flex;' ),
    ) ),
    'motion whatever was asked for' => array( $E, 'PLANT C.3', array(
        array( $RC, '@media screen and (prefers-reduced-motion: no-preference) {
  html.uc-anim .sfaf-cal-bar,', '@media screen {
  html.uc-anim .sfaf-cal-bar,' ),
    ) ),
    'bars that grow for over a second' => array( $E, 'PLANT C.4', array(
        array( $RC, 'animation: sfaf-cal-grow-x .6s ', 'animation: sfaf-cal-grow-x 1.2s ' ),
    ) ),
    'the sidebar printed' => array( $E, 'PLANT C.5', array(
        array( $RC, '  .uc-portal-sidebar, .uc-portal-topbar, .uc-portal-menu-btn,', '  .uc-portal-menu-btn,' ),
    ) ),
    'counts written upward on paper' => array( $E, 'PLANT C.6', array(
        array( $RC, '@media screen and (max-width: 782px) {
  .sfaf-cal-hour-n', '@media (max-width: 782px) {
  .sfaf-cal-hour-n' ),
    ) ),

    /* L. Loaded on Analytics alone. */
    'the report style on every screen' => array( $E, 'PLANT L.1', array(
        array( $PT, '<?php if ( \'analytics\' === $this->route ) : // The report style', '<?php if ( true ) : // The report style' ),
    ) ),
    'the font from elsewhere' => array( $E, 'PLANT L.2', array(
        array( $RC, 'src: url("../fonts/montserrat-latin.woff2") format("woff2");', 'src: url("https://fonts.example/montserrat.woff2") format("woff2");' ),
    ) ),

    /* J. The script. */
    'motion whatever the head said' => array( $E, 'PLANT J.1', array(
        array( $RJ, '    var moving = html.getAttribute(\'data-uc-motion\') === \'on\' && ', '    var moving = true || ' ),
    ) ),
    'numbers mid-count on paper' => array( $E, 'PLANT J.2', array(
        array( $RJ, '    window.addEventListener(\'beforeprint\', settle);
', '' ),
    ) ),
    'the page left as printed' => array( $E, 'PLANT J.3', array(
        array( $RJ, '        window.addEventListener(\'afterprint\', restore);
', '' ),
    ) ),

    /* In Chrome. */
    'caladmin\'s teal links in the report, in Chrome' => array( $L, 'PLANT A:', array(
        array( $RC, '.sfaf-cal-report a { color: inherit; text-decoration: none; }', '.sfaf-cal-report a { text-decoration: none; }' ),
    ) ),
    'Show as table with no triangle, in Chrome' => array( $L, 'PLANT B:', array(
        array( $RC, '.sfaf-cal-hours-table summary { cursor: pointer; font-weight: 600; }', '.sfaf-cal-hours-table summary { cursor: pointer; font-weight: 600; list-style: none; }' ),
    ) ),
    'a yellow attendance rate, in Chrome' => array( $L, 'PLANT B:', array(
        array( $RC, '.sfaf-cal-meter-action .sfaf-cal-meter-fill { background: var(--r-green); }
', '' ),
    ) ),
    'the picker leaves the old figure marked, in Chrome' => array( $L, 'PLANT C:', array(
        array( $RJ, '            if (a.getAttribute(\'data-sfaf-cal-stat\') === key) { a.setAttribute(\'aria-current\', \'true\'); }
            else { a.removeAttribute(\'aria-current\'); }', '            if (a.getAttribute(\'data-sfaf-cal-stat\') === key) { a.setAttribute(\'aria-current\', \'true\'); }' ),
    ) ),
    'the filters out of sight, in Chrome' => array( $L, 'PLANT D:', array(
        array( $RC, '.sfaf-cal-filters { list-style: none;', '.sfaf-cal-filters { visibility: hidden; list-style: none;' ),
    ) ),
    'What to include ignored, in Chrome' => array( $L, 'PLANT F:', array(
        array( $RJ, '                var on = cls === \'sfaf-cal-print-on\' ? want[key] : !want[key];', '                var on = false;' ),
    ) ),
    'the sidebar on paper, in Chrome' => array( $L, 'PLANT G:', array(
        array( $RC, '  .uc-portal-sidebar, .uc-portal-topbar, .uc-portal-menu-btn,', '  .uc-portal-menu-btn,' ),
    ) ),
    'motion with reduced motion, in Chrome' => array( $L, 'PLANT M:', array(
        array( $RJ, '    var moving = html.getAttribute(\'data-uc-motion\') === \'on\' && ', '    var moving = true || ' ),
    ) ),
    'This month by month, in Chrome' => array( $L, 'PLANT E:', array(
        array( $AN, '        if ( \'this_month\' === $a[\'range\'] ) {
            $unit = \'week\';', '        if ( false ) {
            $unit = \'week\';' ),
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
