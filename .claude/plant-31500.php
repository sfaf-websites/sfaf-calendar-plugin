<?php
/**
 * THE 3.150.0 CHECKS, MADE TO FAIL ON PURPOSE.
 *
 *     php .claude/plant-31500.php [part of a plant's name]
 *
 * Plants, one at a time, a fault in each part of 3.150.0 (the split, the OR,
 * the visitor's narrowing, the embed route, [sfaf_upcoming], See all events,
 * calendar.js, the builder's ticks and snippet, the embed's one allowed
 * change) and runs the check that must catch it. Every file is put back from
 * memory. Commit first, and never run this while run-all.sh is running.
 */

$root = dirname( __DIR__ );
$SC = 'includes/class-sfaf-shortcodes.php';
$EM = 'includes/class-sfaf-embed.php';
$AD = 'admin/class-sfaf-admin.php';
$AJ = 'admin/js/admin.js';
$CJ = 'public/js/calendar.js';
$EJ = 'public/js/embed.js';
$T  = 'release-31500-test.php';
$L  = 'release-31500-live.php --run';
$I  = 'embed-identity-test.php';

$plants = array(
    'series and categories never split' => array( $T, 'O: series=14 with support-groups does not list "Cycle to Zero ride"', array(
        array( $SC, "        if ( '' !== \$scope && '' !== (string) self::series_list( \$series ) ) {\n            return array( '', \$scope );",
                    "        if ( false ) {\n            return array( '', \$scope );" ),
    ) ),
    'the query ignores the categories' => array( $T, 'O: the list query for 14 or support-groups is', array(
        array( $SC, "        \$or       = isset( \$filters['or_category'] ) ? (string) \$filters['or_category'] : '';",
                    "        \$or       = '';" ),
    ) ),
    'an AND, not an OR' => array( $T, 'O: series=14 with support-groups does not list "Support group circle"', array(
        array( $SC, "            'relation' => 'OR',\n            array(\n                'taxonomy' => SFAF_Series::TAXONOMY,",
                    "            'relation' => 'AND',\n            array(\n                'taxonomy' => SFAF_Series::TAXONOMY," ),
    ) ),
    'the categories drop when every series is gone' => array( $T, 'O: series=14 with support-groups does not list', array(
        array( $SC, "        if ( ! \$term_ids ) {\n            // Every series named is gone: the categories are what is left.\n            \$args['tax_query'][] = \$cats;\n            return;\n        }",
                    "        if ( true ) {\n            return;\n        }" ),
    ) ),
    'the visitor\'s category ignored' => array( $T, 'V: choosing Testing does not narrow to the ride', array(
        array( $SC, "        \$filters['category'] = \$this->effective_category( \$clamp_category, \$requested );",
                    "        \$filters['category'] = \$this->effective_category( \$clamp_category, '' );" ),
    ) ),
    'the bar shows only the block\'s categories' => array( $T, 'V: choosing Testing does not narrow to the ride', array(
        array( $SC, "        \$filters['category'] = \$this->effective_category( \$clamp_category, \$requested );",
                    "        \$filters['category'] = \$this->effective_category( \$scope_category, \$requested );" ),
    ) ),
    'the route drops the categories' => array( $T, 'E: the embed\'s month, 14 or support-groups, does not show "Support group circle"', array(
        array( $EM, "            'or_category'  => \$or_category,", "            'or_category'  => ''," ),
    ) ),
    'the route clamps the visitor inside the categories' => array( $T, 'E: the embed narrowed to Testing shows "World AIDS Day vigil"', array(
        array( $EM, "\$this->shortcodes->effective_category( \$clamp_category, \$active_category ),",
                    "\$this->shortcodes->effective_category( \$scope_category, \$active_category )," ),
    ) ),
    '[sfaf_upcoming] not split' => array( $T, 'U: [sfaf_upcoming] for 14 and support-groups does not show "Cycle to Zero ride"', array(
        array( $SC, "        list( \$filters['category'], \$filters['or_category'] ) = \$this->split_category_scope( \$filters['category'], \$filters['series'] );\n", "" ),
    ) ),
    'See all narrowed to the series' => array( $T, 'A: See all events for 14 or support-groups is narrowed to the series', array(
        array( $SC, "        if ( ! empty( \$filters['or_category'] ) ) {\n            \$group = '';\n        }", "" ),
    ) ),
    'calendar.js sends the scope as a choice' => array( $T, 'J: activeCategory() sends the scope for a block naming series as well', array(
        array( $CJ, "        if (series !== '' && series !== '0' && (\$block.attr('data-scope-category') || '') !== '') {\n            return '';\n        }\n", "" ),
    ) ),
    'the builder keeps One category' => array( $T, 'B: Limit to still offers One category', array(
        array( $AD, "<option value=\"series\">Series and categories</option>", "<option value=\"series\">Series and categories</option>\n                            <option value=\"category\">One category</option>" ),
    ) ),
    'the snippet drops the categories, in Chrome' => array( $L, 'one category writes data-category=null', array(
        array( $AJ, "            if (choices.categoryValue) {\n                attrs['data-category'] = choices.categoryValue;\n            }", "" ),
    ) ),
    'the comment drops the categories, in Chrome' => array( $L, 'the comment does not name both categories', array(
        array( $AJ, "            if (choices.categoryName) {\n                what = (what ? what + ' and ' : '') + choices.categoryName + ' events';\n            }", "" ),
    ) ),
    'the category ticks always shown, in Chrome' => array( $L, 'the category ticks are not hidden until Limit to is Series and categories', array(
        array( $AD, "                    <div class=\"uc-embed-field\" data-when-filter=\"series\" hidden>\n                        <span class=\"uc-embed-label\" id=\"uc-embed-category-label\">",
                    "                    <div class=\"uc-embed-field\">\n                        <span class=\"uc-embed-label\" id=\"uc-embed-category-label\">" ),
    ) ),
    'another public file changes' => array( $I, 'differs from 3.149.0', array(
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
