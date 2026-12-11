<?php
/**
 * THE 3.151.1 CHECKS, MADE TO FAIL ON PURPOSE.
 *
 *     php .claude/plant-31511.php [part of a plant's name]
 *
 * Plants, one at a time, a fault in each part of 3.151.1 (the pink ground, the
 * faint stripe, the text on it, the label box left alone, the embed left
 * alone) and runs the check that must catch it. Every file is put back from
 * memory. Commit first, and never run this while run-all.sh is running.
 */

$root = dirname( __DIR__ );
$CC = 'public/css/calendar.css';
$EJ = 'public/js/embed.js';
$L  = 'release-31511-live.php --run';
$I  = 'embed-identity-test.php';

$plants = array(
    /* G. The ground. */
    'the red ground back, in Chrome' => array( $L, 'PLANT G:', array(
        array( $CC, '    --uc-closed-tint: #FDEDF1;', '    --uc-closed-tint: #FDE9E7;' ),
    ) ),
    'the strong stripe back, in Chrome' => array( $L, 'PLANT G:', array(
        array( $CC, '    --uc-closed-stripe: rgba( 241, 102, 140, 0.05 );', '    --uc-closed-stripe: rgba( 240, 73, 55, 0.14 );' ),
    ) ),
    'no stripe at all, in Chrome' => array( $L, 'PLANT G:', array(
        array( $CC, ".uc-calendar .uc-month-grid td.uc-day-closed {\n    background-image: var( --uc-closed-hatch-image );\n", ".uc-calendar .uc-month-grid td.uc-day-closed {\n" ),
    ) ),

    /* T. The text on it. */
    'the time in grey on a closed day, in Chrome' => array( $L, 'PLANT T:', array(
        array( $CC, ".uc-calendar .uc-month-grid td.uc-day-closed .uc-day-event-time,\n", '' ),
    ) ),
    'the out-of-month number in grey, in Chrome' => array( $L, 'PLANT T:', array(
        array( $CC, ",\n.uc-calendar .uc-month-grid td.uc-day-closed.uc-day-out .uc-day-num { color: var( --uc-dark ); }", "\n.uc-calendar .uc-month-grid td.uc-day-closed .uc-day-event-time { color: var( --uc-dark ); }" ),
    ) ),
    'a stripe dark enough to fail the cancelled title, in Chrome' => array( $L, 'PLANT T:', array(
        array( $CC, '    --uc-closed-stripe: rgba( 241, 102, 140, 0.05 );', '    --uc-closed-stripe: rgba( 241, 102, 140, 0.09 );' ),
    ) ),

    /* L. The label box. */
    'the label box on the tint, in Chrome' => array( $L, 'PLANT L:', array(
        array( $CC, ".uc-day-closed-mark {\n    display: block; margin-top: 2px; padding: 3px 5px;\n    background: #fff;", ".uc-day-closed-mark {\n    display: block; margin-top: 2px; padding: 3px 5px;\n    background: var( --uc-closed-tint );" ),
    ) ),
    'the label edge in pink, in Chrome' => array( $L, 'PLANT L:', array(
        array( $CC, '    --uc-closed-edge: rgba( 240, 73, 55, 0.35 );', '    --uc-closed-edge: rgba( 241, 102, 140, 0.35 );' ),
    ) ),

    /* The embed. */
    'a public file changes' => array( $I, 'differs from 3.151.0', array(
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
