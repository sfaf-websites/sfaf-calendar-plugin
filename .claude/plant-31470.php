<?php
/**
 * THE 3.147.0 CHECKS, MADE TO FAIL ON PURPOSE.
 *
 *     php .claude/plant-31470.php [part of a plant's name]
 *
 * Plants, one at a time, a fault in each part of 3.147.0 (the series list,
 * the scope over several series, the route's argument, the block's attribute,
 * the group row, See all events, the builder's ticks and snippet, the embed)
 * and runs the check that must catch it. Every file is put back from memory.
 * Commit first, and never run this while run-all.sh is running.
 */

$root = dirname( __DIR__ );
$SC = 'includes/class-sfaf-shortcodes.php';
$EM = 'includes/class-sfaf-embed.php';
$AD = 'admin/class-sfaf-admin.php';
$AJ = 'admin/js/admin.js';
$CJ = 'public/js/calendar.js';
$T  = 'release-31470-test.php';
$L  = 'release-31470-live.php --run';
$I  = 'embed-identity-test.php';

$plants = array(
    'only the first series kept' => array( $T, 'L: series_list("14,11") is "14"', array(
        array( $SC, "            if ( \$n > 0 && ! in_array( \$n, \$out, true ) ) {\n                \$out[] = \$n;\n            }\n",
                    "            if ( \$n > 0 && ! in_array( \$n, \$out, true ) ) {\n                \$out[] = \$n;\n                break;\n            }\n" ),
    ) ),
    'the scope its first series only' => array( $T, 'S: series="14,11" lists', array(
        array( $SC, "        \$term_ids = array_values( array_filter( array_map( 'intval', (array) \$term_ids ) ) );\n",
                    "        \$term_ids = array_slice( array_values( array_filter( array_map( 'intval', (array) \$term_ids ) ) ), 0, 1 );\n" ),
    ) ),
    'one series no longer the clause it was' => array( $T, '1: Alpha alone is not the clause it always had', array(
        array( $SC, "            'terms'    => 1 === count( \$term_ids ) ? \$term_ids[0] : \$term_ids,\n", "            'terms'    => \$term_ids,\n" ),
    ) ),
    'the route still takes one integer' => array( $T, 'E: the route\'s series argument is not a string', array(
        array( $EM, "'series'       => array( 'type' => 'string',  'default' => '',      'sanitize_callback' => function ( \$value ) { return SFAF_Shortcodes::series_list( \$value ); } ),",
                    "'series'       => array( 'type' => 'integer', 'default' => 0,       'sanitize_callback' => 'absint' )," ),
    ) ),
    'the route reads one number' => array( $T, 'E: the embed\'s list, series=14,11, does not show "Alpha meetup"', array(
        array( $EM, "            'series'       => SFAF_Shortcodes::series_list( \$request->get_param( 'series' ) ),",
                    "            'series'       => absint( \$request->get_param( 'series' ) )," ),
    ) ),
    'the attribute a number again' => array( $T, 'D: a block scoped to 14,11 carries data-filter-series="14"', array(
        array( $SC, "             data-filter-series=\"<?php echo esc_attr( \$this->series_attr( \$filters['series'] ) ); ?>\"\n             data-filter-venue=\"<?php echo esc_attr( \$filters['venue'] ); ?>\"\n             <?php // Carried",
                    "             data-filter-series=\"<?php echo (int) \$filters['series']; ?>\"\n             data-filter-venue=\"<?php echo esc_attr( \$filters['venue'] ); ?>\"\n             <?php // Carried" ),
    ) ),
    'no scope printed empty, not 0' => array( $T, 'D: an unscoped block carries data-filter-series=""', array(
        array( $SC, "        return '' === (string) \$list ? '0' : (string) \$list;", "        return (string) \$list;" ),
    ) ),
    'a group row on several series' => array( $T, 'D: a block scoped to several series offers a group row', array(
        array( $SC, "\$available_groups = ( empty( \$rows['series'] ) || '' !== \$filters['series'] )",
                    "\$available_groups = ( empty( \$rows['series'] ) || ctype_digit( (string) \$filters['series'] ) )" ),
    ) ),
    'See all names the first series only' => array( $T, 'A: See all events for 14,13 does not name both series', array(
        array( $SC, "        \$group = implode( ',', \$slugs );", "        \$group = (string) reset( \$slugs );" ),
    ) ),
    'the builder says One series' => array( $T, 'B: Limit to does not offer Series', array(
        array( $AD, "<option value=\"series\">Series</option>", "<option value=\"series\">One series</option>" ),
    ) ),
    'the snippet carries the first tick only, in Chrome' => array( $L, 'two ticks write data-series="11"', array(
        array( $AJ, "                value = \$ticked.map(function () { return this.value; }).get().join(',');",
                    "                value = \$ticked.map(function () { return this.value; }).get().slice(0, 1).join(',');" ),
    ) ),
    'the comment names the first series only, in Chrome' => array( $L, 'the comment does not name both series', array(
        array( $AJ, "                name = names.length > 1\n", "                name = false\n" ),
    ) ),
    'the ticks always shown, in Chrome' => array( $L, 'the series ticks are not hidden until Limit to is Series', array(
        array( $AD, "<div class=\"uc-embed-field\" data-when-filter=\"series\" hidden>", "<div class=\"uc-embed-field\">" ),
    ) ),
    'a public file changes' => array( $I, 'differs from 3.146.0', array(
        array( $CJ, " * SFAF Calendar Frontend JS\n", " * SFAF Calendar Frontend JS \n" ),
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
