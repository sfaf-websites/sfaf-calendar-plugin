<?php
/**
 * THE PUBLIC CALENDAR IS 3.111.0's (3.113.0).
 *
 *     php .claude/embed-identity-test.php            compare with 3.111.0
 *     php .claude/embed-identity-test.php --verbose  and print what differs
 *
 * 3.112.0 to 3.112.2 failed from the office network and their cause was not
 * found, so 3.113.0 is built from 3.111.0 and changes nothing a public visitor
 * or an embedding page receives. This proves it rather than reading the diff:
 *
 *   A  the same probe (embed-identity-probe.php) runs in 3.111.0, exported
 *      from git, and in this tree: every taxonomy, post type, REST route,
 *      rewrite rule, script and stylesheet the plugin registers, the scheduled
 *      tasks and cron intervals, the embed route's body and headers for twelve
 *      snippets, and the [sfaf_calendar] block. Each tree's own version
 *      number is the only thing allowed to differ.
 *   B  every file under public/ and templates/ is byte for byte 3.111.0's,
 *      except embed.js's EMBED_JS_VERSION line, and the caladmin files in
 *      CALADMIN_ONLY, which no public calendar page loads.
 *
 * BASE is the release compared against: 3.153.0's released commit, c9dc2d5d, for 3.154.0
 * (3.152.0's, ca73d747, for 3.153.0)
 * (3.151.1's, 4db64e22, for 3.152.0)
 * (3.151.0's, b4f779a4, for 3.151.1)
 * (3.150.0's, a1a82ef3, for 3.151.0; 3.149.0's, 4f47a7b3, for 3.150.0)
 * (3.148.0's, d9d771cc, for 3.149.0; 3.147.0's, 5d4b4b9c, for 3.148.0; 3.146.0's, 701e08ea, for 3.147.0; 3.145.0's, 7806179b, for 3.146.0)
 * (3.144.2's, 9ef4d7d1, for 3.145.0)
 * (3.144.1's, f01766a0, for 3.144.2)
 * (3.144.0's, 56a1e1fa, for 3.144.1)
 * (3.143.2's, 4cd9e31c, for 3.144.0)
 * (3.143.1's, 23e978fc, for 3.143.2)
 * (3.143.0's, 817aa512, for 3.143.1)
 * (3.142.1's, d4557692, for 3.143.0)
 * (3.142.0's, 5700728c, for 3.142.1)
 * (3.141.0's, 6fc367d9, for 3.142.0)
 * (3.140.1's, 706c360d, for 3.141.0)
 * (3.140.0's, 1da835af, for 3.140.1)
 * (3.137.0's, 7eac1ad, for 3.138.0 to 3.140.0)
 * (3.136.0's, ceb126a, for 3.137.0)
 * (3.135.0's, 2f6fcd0, for 3.136.0)
 * (3.134.0's, 9b2eaa4, for 3.135.0)
 * (3.133.0's, 87d3fc0, for 3.134.0)
 * (3.132.0's, a0c4606, for 3.133.0)
 * (3.131.0's, b982f9e, for 3.132.0)
 * (3.130.0's, d39f9ec, for 3.131.0)
 * (3.129.0's, 7e31d8d, for 3.130.0)
 * (3.128.0's, 1cc62a0, for 3.129.0)
 * (3.127.0's, d52b86e, for 3.128.0)
 * (3.126.0's, b64aa3a, for 3.127.0)
 * (3.125.0's, 22fb9e0, for 3.126.0)
 * (3.124.0's, 571d2af, for 3.125.0)
 * (3.123.0's, 44988e8, for 3.124.0)
 * (3.122.0's, 45acce4, for 3.123.0)
 * (3.121.0's, 367a707, for 3.122.0)
 * (3.120.0's, ca4ae5d, for 3.121.0)
 * (3.119.0's, 91ff032, for 3.120.0)
 * (3.118.0's, 0c3eb0f, for 3.119.0)
 * (3.117.0's, ada5d08, for 3.118.0)
 * (3.116.0's, 6e61ab0, for 3.117.0)
 * (3.115.0's, 3379948, for 3.116.0)
 * (3.114.0's, b15699a, for 3.115.0)
 * (3.113.8's, 19ce554, for 3.114.0)
 * (3.113.7's, 9d916ae, for 3.113.8)
 * (3.113.6's, dde38d8, for 3.113.7)
 * (3.113.5's, def23b2, for 3.113.6)
 * (3.113.4's, 1c03ed2, for 3.113.5)
 * (3.113.3's, ab3c620, for 3.113.4; 3.113.2's, 60548c9, for 3.113.3; 3.113.1's, c242c72, for 3.113.2; 3.113.0's, 84fd1ab, for 3.113.1). Its public calendar is 3.111.0's apart from the event
 * page's contact email (this check passed against f7450c7 for 3.113.0).
 * When a release is meant to change the public calendar, it says so here, by
 * name, in ALLOWED or ALLOWED_FILES.
 */

const BASE      = 'c9dc2d5d';
const BASE_NAME = '3.153.0';

/* Files under public/ and templates/ a release means to change, as path =>
   why. Probe A still compares every embed answer, so none of these can reach
   the embed unseen. */
const ALLOWED_FILES = array(
    // None in 3.154.0: Analytics is admin/ (analytics-report.css and .js, the font) and caladmin; portal.css and portal.js only lose 3.153.0's Analytics, CALADMIN_ONLY.
    // None in 3.153.0: Analytics and a team's organizers are portal.css, portal.js and caladmin, CALADMIN_ONLY.
    // None in 3.152.0: Reports, How many attended? and Exclude from reports are portal.css, portal.js and caladmin, CALADMIN_ONLY.
    // 3.151.1 named public/css/calendar.css, a closed day pale pink, faintly striped, and its event times and out-of-month number in Dark Gray.
    // None in 3.151.0: keeping the place, New replies and Mark as read are portal.css, portal.js and caladmin, CALADMIN_ONLY.
    // 3.150.0 named public/js/calendar.js, a block naming series and categories sending only the visitor's category.
    // 3.149.0 named public/js/calendar.js, the RSVP form asking for a last name when the event ticks it.
    // None in 3.148.0: Add attendee, the report and Change notifications are portal.css, portal.js and caladmin, CALADMIN_ONLY; the PDF and the email are includes/.
    // None in 3.147.0: the series list is read on the server; embed.js passes data-series through as it always did.
    // None in 3.146.0: the Deleted tab, the Team admin column and the folded Calendar users are portal.css and caladmin, CALADMIN_ONLY; the team admins' email is includes/.
    // 3.145.0 named public/css/calendar.css, the grid title comment naming the soft hyphens.
    // None in 3.144.2: the toggle's teal edge is portal.css, the message replied to is caladmin, both CALADMIN_ONLY.
    // None in 3.144.1: the badges, the new replies and the error look are portal.css and caladmin, CALADMIN_ONLY; the alerts are includes/.
    // None in 3.144.0: the Replies section is portal.css and caladmin, CALADMIN_ONLY; the webhook's route is 3.130.0's.
    // 3.143.2 named public/css/calendar.css, the announcement bar restyled.
    // 3.143.1 named public/css/calendar.css, the announcement colors, the cell's bar edge to edge, the strip, and hyphens.
    // None in 3.143.0: the event page's series list is built in includes/, which probe A's answers do not reach; see the release's own check.
    // None in 3.142.1: its fix is WP admin's Closures and announcements screen.
    // 3.142.0 named public/css/calendar.css, public/js/calendar.js and public/js/embed.js, the announcements.
    // None in 3.141.0: portal.css and portal.js are caladmin's and the two forms', admin.css WP admin's.
    // None in 3.140.1: its changes are the staff request form, caladmin and WP admin.
    // None in 3.138.0: portal.css and portal.js are caladmin's.
    // None in 3.137.0: portal.css, portal.js and caladmin-session.js are caladmin's, admin.css WP admin's.
    // None in 3.136.0: the Events list is caladmin.
    // None in 3.135.0: its changes are caladmin, WP admin, the request form and email.
    // 3.134.0 named public/js/calendar.js, the Terms link, and templates/single-uc_event.php, an ended event's page.
    // None in 3.133.0: the RSVP list is portal.css and portal.js, CALADMIN_ONLY.
    // 3.132.0 named public/js/calendar.js, WhatsApp's own consent line.
    // 3.131.0 named public/js/calendar.js, Text or WhatsApp from the moment the form opens.
    // 3.130.0 named public/js/calendar.js and public/css/calendar.css, the RSVP form.
    // None in 3.129.0, 3.128.0 or 3.127.0. 3.126.0 named public/js/calendar.js and templates/taxonomy-uc_series.php.
);

/* Loaded by caladmin and the two public forms, never by the calendar, an event
   page or an embed. sfaf_enqueue_frontend_assets() enqueues neither. */
const CALADMIN_ONLY = array( 'public/css/portal.css', 'public/js/portal.js', 'public/js/caladmin-session.js' );

/* Differences a release means to make, as 'key path' => why. None in 3.113.0 to 3.113.2. */
const ALLOWED = array(
    // 3.152.0: the attendance reminder, a scheduled email to staff; it is listed with the other tasks and changes no embed answer.
    'cron_tasks > attendance' => 'the attendance reminder (3.152.0), staff email only',
    // 3.147.0: several series in one snippet, data-series="12,34". The route's series argument is a string read by
    // SFAF_Shortcodes::series_list(), so a list is not refused as not an integer; one number reads as absint() read it.
    'rest > sfaf-calendar/v1/embed > args > series > type'              => 'a string, so a list of series is accepted',
    'rest > sfaf-calendar/v1/embed > args > series > default'           => 'empty text for no series, as 0 was',
    'rest > sfaf-calendar/v1/embed > args > series > sanitize_callback' => 'SFAF_Shortcodes::series_list(), absint() on each number',
    // None in 3.132.0 or 3.131.0. 3.130.0 named 'rest > sfaf-calendar/v1/twilio/incoming', replies and STOP.
    // None in 3.113.8. 3.113.6 named 'localized > sfaf-calendar-public ucData',
    // the form's words in both languages.
);

$root    = str_replace( '\\', '/', dirname( __DIR__ ) );
/* Edits a release means to make to what the embed answers, as base text =>
   this tree's text (3.113.8). Applied to the base's answers before they are
   compared, so the embed may differ by exactly these and by nothing else. */
const EXPECTED_EDITS = array(
    // None in 3.153.0: caladmin only; the message log adds a table and a row per email, no embed answer.
    // None in 3.152.0: caladmin only.
    // None in 3.151.1: a closed day's look is calendar.css alone; every embed answer is 3.151.0's.
    // None in 3.151.0: caladmin only.
    // None in 3.150.0: no probe snippet names a category; release-31500-test proves one category, and series alone, unchanged.
    // None in 3.149.0: no probe event ticks Last name required; release-31490-test covers the attribute.
    // None in 3.148.0: caladmin only.
    // None in 3.147.0: every probe snippet names one series or none, and answers exactly as before.
    // None in 3.146.0: caladmin only.
    // None in 3.145.0: no title in the probe's answers is 8 letters long and no event in its series is shown there by Also show; release-31450-test covers both.
    // None in 3.144.2, 3.144.1, 3.144.0 or 3.143.2. 3.143.1: each grid title carried its event's language, for hyphens: auto.
    // None in 3.114.0.
);

$verbose = in_array( '--verbose', $argv, true );
$fails   = array();

/* ---- the base tree, from git ----------------------------------------- */
$tmp = str_replace( '\\', '/', sys_get_temp_dir() ) . '/sfaf-identity-' . getmypid();
@mkdir( $tmp, 0777, true );
$tar = $tmp . '/base.tar';
exec( 'git -C ' . escapeshellarg( $root ) . ' archive --format=tar -o ' . escapeshellarg( $tar ) . ' ' . BASE . ' 2>&1', $o, $rc );
if ( 0 !== $rc || ! is_file( $tar ) ) { echo "could not export " . BASE . ": " . implode( "\n", $o ) . "\n"; exit( 1 ); }
$base = $tmp . '/base';
@mkdir( $base );
$bsdtar = file_exists( 'C:/Windows/System32/tar.exe' ) ? 'C:/Windows/System32/tar.exe' : 'tar';
exec( '"' . $bsdtar . '" -xf ' . escapeshellarg( $tar ) . ' -C ' . escapeshellarg( $base ) . ' 2>&1', $o2, $rc2 );
if ( 0 !== $rc2 || ! is_file( $base . '/sfaf-calendar.php' ) ) { echo "could not unpack " . BASE . ": " . implode( "\n", $o2 ) . "\n"; exit( 1 ); }
copy( __DIR__ . '/embed-identity-probe.php', $base . '/.claude/embed-identity-probe.php' );

function ei_run( $tree ) {
    $json = shell_exec( 'php ' . escapeshellarg( $tree . '/.claude/embed-identity-probe.php' ) . ' 2>&1' );
    $d = json_decode( (string) $json, true );
    if ( ! is_array( $d ) ) { return array( 'error' => substr( (string) $json, 0, 600 ) ); }
    $src = (string) file_get_contents( $tree . '/sfaf-calendar.php' );
    $ver = preg_match( "/define\\( 'SFAF_VERSION', '([^']+)' \\);/", $src, $m ) ? $m[1] : '?';
    /* Each tree's own version, and only that, is not a difference. */
    return json_decode( str_replace( $ver, '{VERSION}', (string) json_encode( $d ) ), true );
}
$was = ei_run( $base );
$now = ei_run( $root );
$edits_made = 0;
if ( is_array( $was ) && ! isset( $was['error'] ) ) {
    array_walk_recursive( $was, function ( &$v ) use ( &$edits_made ) {
        if ( is_string( $v ) ) { $v = str_replace( array_keys( EXPECTED_EDITS ), array_values( EXPECTED_EDITS ), $v, $n ); $edits_made += $n; }
    } );
}
if ( EXPECTED_EDITS && 0 === $edits_made ) { $fails[] = 'A: none of EXPECTED_EDITS is in ' . BASE_NAME . "'s answers, so they compared nothing"; }

foreach ( array( 'base' => $was, 'this tree' => $now ) as $who => $d ) {
    if ( isset( $d['error'] ) ) { $fails[] = "A: the probe failed in $who: " . $d['error']; }
    elseif ( ! empty( $d['threw'] ) ) { $fails[] = "A: in $who, a hook threw, so what it registers was not recorded: " . implode( '; ', $d['threw'] ); }
}

/* ---- A: compare, leaf by leaf ------------------------------------------ */
function ei_diff( $a, $b, $path, &$out ) {
    if ( is_array( $a ) && is_array( $b ) ) {
        foreach ( array_unique( array_merge( array_keys( $a ), array_keys( $b ) ) ) as $k ) {
            ei_diff( array_key_exists( $k, $a ) ? $a[ $k ] : '(absent)', array_key_exists( $k, $b ) ? $b[ $k ] : '(absent)', $path . ' > ' . $k, $out );
        }
        return;
    }
    if ( $a !== $b ) { $out[ ltrim( $path, ' >' ) ] = array( $a, $b ); }
}
$diffs = array();
if ( ! isset( $was['error'] ) && ! isset( $now['error'] ) ) {
    ei_diff( $was, $now, '', $diffs );
    /* Sanity: the probe saw something in both, or two empty trees agree. */
    foreach ( array( 'taxonomies', 'post_types', 'rest', 'scripts', 'cron_tasks', 'embed', 'shortcode' ) as $k ) {
        if ( empty( $now[ $k ] ) ) { $fails[] = "A: the probe recorded no $k, so it compared nothing"; }
    }
    foreach ( (array) $now['embed'] as $case => $r ) {
        if ( ! is_array( $r ) || '' === (string) ( isset( $r['data']['html'] ) ? $r['data']['html'] : '' ) ) { $fails[] = "A: the embed drew nothing for \"$case\": " . json_encode( $r ); }
    }
}
foreach ( $diffs as $path => $pair ) {
    $allowed = false;
    foreach ( ALLOWED as $prefix => $why ) { if ( 0 === strpos( $path, $prefix ) ) { $allowed = true; } }
    if ( $allowed ) { continue; }
    $show = function ( $v ) { $s = is_string( $v ) ? $v : json_encode( $v ); return strlen( $s ) > 160 ? substr( $s, 0, 160 ) . '...' : $s; };
    if ( is_string( $pair[0] ) && is_string( $pair[1] ) && strlen( $pair[0] ) > 160 ) {
        $at = strspn( $pair[0] ^ $pair[1], "\0" );
        $show = function ( $v ) use ( $at ) { return '...' . substr( (string) $v, max( 0, $at - 60 ), 160 ) . '...'; };
    }
    $fails[] = "A: $path differs from " . BASE_NAME . ":\n      was " . $show( $pair[0] ) . "\n      now " . $show( $pair[1] );
}

/* ---- B: the files ------------------------------------------------------- */
function ei_files( $tree ) {
    $out = array();
    foreach ( array( 'public', 'templates' ) as $dir ) {
        if ( ! is_dir( "$tree/$dir" ) ) { continue; }
        foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$tree/$dir", FilesystemIterator::SKIP_DOTS ) ) as $f ) {
            $rel = str_replace( '\\', '/', substr( $f->getPathname(), strlen( $tree ) + 1 ) );
            $out[ $rel ] = (string) file_get_contents( $f->getPathname() );
        }
    }
    return $out;
}
$fw = ei_files( $base );
$fn = ei_files( $root );
$files_same = 0;
foreach ( array_unique( array_merge( array_keys( $fw ), array_keys( $fn ) ) ) as $rel ) {
    if ( in_array( $rel, CALADMIN_ONLY, true ) || isset( ALLOWED_FILES[ $rel ] ) ) { continue; }
    $a = isset( $fw[ $rel ] ) ? $fw[ $rel ] : null;
    $b = isset( $fn[ $rel ] ) ? $fn[ $rel ] : null;
    if ( null === $a || null === $b ) { $fails[] = "B: $rel is " . ( null === $a ? 'new' : 'gone' ) . ' since ' . BASE_NAME; continue; }
    if ( 'public/js/embed.js' === $rel ) {
        $strip = function ( $s ) { return preg_replace( "/var EMBED_JS_VERSION = '[^']+';/", "var EMBED_JS_VERSION = '{VERSION}';", str_replace( "\r\n", "\n", $s ) ); };
        $a = $strip( $a ); $b = $strip( $b );
    }
    if ( $a !== $b ) { $fails[] = "B: $rel differs from " . BASE_NAME; } else { $files_same++; }
}

/* ---- clean up ----------------------------------------------------------- */
$rm = function ( $d ) use ( &$rm ) { foreach ( (array) @scandir( $d ) as $e ) { if ( '.' === $e || '..' === $e ) { continue; } $p = "$d/$e"; is_dir( $p ) && ! is_link( $p ) ? $rm( $p ) : @unlink( $p ); } @rmdir( $d ); };
$rm( $tmp );

echo "\nThe public calendar against " . BASE_NAME . " (" . BASE . ")\n" . str_repeat( '=', 72 ) . "\n";
if ( ! isset( $now['error'] ) ) {
    printf( "probe: %d taxonomies, %d post types, %d routes, %d rewrite rules, %d scripts, %d styles, %d tasks, %d embed answers, %d shortcode blocks\n",
        count( (array) $now['taxonomies'] ), count( (array) $now['post_types'] ), count( (array) $now['rest'] ), count( (array) $now['rewrite'] ),
        count( (array) $now['scripts'] ), count( (array) $now['styles'] ), count( (array) $now['cron_tasks'] ), count( (array) $now['embed'] ), count( (array) $now['shortcode'] ) );
    printf( "files: %d under public/ and templates/ identical, %d caladmin-only not compared\n", $files_same, count( CALADMIN_ONLY ) );
    if ( EXPECTED_EDITS ) { printf( "expected edits: %d made in %s's answers (%s); allowed files: %s\n", $edits_made, BASE_NAME, implode( '; ', array_map( function ( $f, $t ) { return "$f => $t"; }, array_keys( EXPECTED_EDITS ), EXPECTED_EDITS ) ), implode( ', ', array_keys( ALLOWED_FILES ) ) ); }
}
if ( $fails ) {
    echo count( $fails ) . " difference(s):\n  - " . implode( "\n  - ", $verbose ? $fails : array_slice( $fails, 0, 25 ) ) . "\n";
    exit( 1 );
}
echo "Registrations, tasks, every embed answer and header, the shortcode and the public files are " . BASE_NAME . "'s.\n";
exit( 0 );
