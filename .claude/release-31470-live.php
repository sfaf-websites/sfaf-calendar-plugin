<?php
/**
 * 3.147.0 IN A BROWSER: THE SNIPPET BUILDER PICKS SEVERAL SERIES.
 *
 *     php .claude/release-31470-live.php --run
 *     php .claude/release-31470-live.php --run --verbose   and print what was measured
 *
 * The real Embed Code page (SFAF_Admin::render_embed_page()) through
 * wp-kit.php, with the real admin.css, jQuery and admin.js, over
 * series-filter-kit.php's series. At 1280px, 430px and 390px:
 *
 *   - the series ticks are hidden until Limit to is Series, then shown
 *   - two ticks write data-series="A,B" in the order of the list, and the
 *     comment names both: "the A and B series"
 *   - one tick writes the one number, as every earlier snippet carries
 *   - no tick writes no data-series at all, as All events does
 *   - the page never scrolls sideways, and the list stays inside its card
 *
 * PLANT in plant-31470.php.
 */

require __DIR__ . '/wp-kit.php';
require __DIR__ . '/series-query-kit.php';
require __DIR__ . '/series-filter-kit.php';
$fails = array();
function rl( $ok, $why ) { global $fails; if ( ! $ok ) { $fails[] = $why; } }

sf_world();
$admin = ( new ReflectionClass( 'SFAF_Admin' ) )->newInstanceWithoutConstructor();
ob_start();
$admin->render_embed_page();
$page = (string) ob_get_clean();
if ( false === strpos( $page, 'uc-embed-gen' ) ) { echo "FAIL: the Embed Code page did not render\n"; exit( 1 ); }

/* The ticks in the order the page lists them, with their names. */
preg_match_all( '#class="uc-embed-series-id" value="(\d+)"\s+data-name="([^"]*)"#', $page, $tk );
if ( count( $tk[1] ) < 2 ) { echo "FAIL: fewer than two series ticks on the page\n"; exit( 1 ); }

$probe = <<<'JS'
(function () {
  var out = { errors: [], steps: {} };
  window.addEventListener('error', function (e) { out.errors.push(String(e.message)); });
  function q(s) { return document.querySelector(s); }
  function qa(s) { return Array.prototype.slice.call(document.querySelectorAll(s)); }
  function rect(el) { if (!el) { return null; } var r = el.getBoundingClientRect(); return { left: Math.round(r.left), right: Math.round(r.right), top: Math.round(r.top), bottom: Math.round(r.bottom), w: Math.round(r.width), h: Math.round(r.height) }; }
  function shown(el) { return !!el && !el.closest('[hidden]') && el.getClientRects().length > 0; }
  function code() { var c = q('#uc-embed-code'); return c ? c.value : ''; }
  function tick(i, on) { var b = qa('.uc-embed-series-id')[i]; if (b.checked !== on) { b.click(); } }
  window.addEventListener('load', function () { setTimeout(function () {
    out.before = shown(q('#uc-embed-series'));
    var type = q('#uc-embed-filter-type');
    type.value = 'series'; type.dispatchEvent(new Event('change', { bubbles: true }));
    out.after = shown(q('#uc-embed-series'));
    out.none = code();
    tick(0, true); out.steps.one = code();
    tick(1, true); out.steps.two = code();
    tick(0, false); out.steps.second = code();
    tick(1, false); out.steps.zero = code();
    tick(1, true); tick(0, true);
    out.steps.again = code();
    out.list = rect(q('#uc-embed-series'));
    out.card = rect(q('.uc-embed-options'));
    out.pageWidth = document.documentElement.scrollWidth;
    out.vw = document.documentElement.clientWidth;
    var pre = document.createElement('pre'); pre.id = 'out'; pre.textContent = JSON.stringify(out); document.body.appendChild(pre);
  }, 300); });
})();
JS;

$html = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Embed Code: several series</title>'
    . '<link rel="stylesheet" href="../admin/css/admin.css">'
    . '<script>' . $probe . '</script>'
    . '</head><body class="wp-admin" style="margin:0">' . $page
    . '<script src="vendor/jquery-3.7.1.min.js"></script>'
    . '<script src="../admin/js/admin.js"></script>'
    . '</body></html>';
$file = __DIR__ . '/release-31470-live.html';
file_put_contents( $file, $html );
$frames = array();
foreach ( array( 'desktop' => 1280, 'phone430' => 430, 'phone' => 390 ) as $wn => $w ) {
    $frames[ $wn ] = array( 'w' => $w, 'file' => __DIR__ . '/release-31470-live-' . $wn . '-frame.html' );
    file_put_contents( $frames[ $wn ]['file'], '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0">'
        . '<iframe src="' . basename( $file ) . '" style="display:block;width:' . $w . 'px;height:2400px;border:0"></iframe>'
        . '<script>window.addEventListener("load",function(){setTimeout(function(){var f=document.querySelector("iframe").contentDocument;var p=f.getElementById("out");var q=document.createElement("pre");q.id="out";q.textContent=p?p.textContent:"";document.body.appendChild(q);},900);});</script></body></html>' );
}
if ( ! in_array( '--run', array_slice( $argv, 1 ), true ) ) { echo "wrote the page; --run drives it.\n"; exit( 0 ); }
$chrome = getenv( 'SFAF_CHROME' ) ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if ( ! file_exists( $chrome ) ) { echo "Chrome not found at $chrome\n"; exit( 1 ); }

$attr = function ( $code ) { return preg_match( '#data-series="([^"]*)"#', (string) $code, $m ) ? $m[1] : null; };
$a = $tk[1][0]; $b = $tk[1][1];
$an = html_entity_decode( $tk[2][0], ENT_QUOTES, 'UTF-8' ); $bn = html_entity_decode( $tk[2][1], ENT_QUOTES, 'UTF-8' );
foreach ( $frames as $wn => $f ) {
    $url = 'file:///' . str_replace( '\\', '/', $f['file'] );
    $dom = shell_exec( '"' . $chrome . '" --headless --disable-gpu --allow-file-access-from-files --window-size=1300,2500 --virtual-time-budget=8000 --dump-dom "' . $url . '" 2>NUL' );
    if ( ! preg_match( '#<pre id="out">(.*?)</pre>#s', (string) $dom, $m ) || '' === trim( $m[1] ) ) { rl( false, "$wn: Chrome returned no probe block" ); continue; }
    $r = json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true );
    if ( in_array( '--verbose', $argv, true ) ) { echo "$wn: " . json_encode( $r, JSON_UNESCAPED_SLASHES ) . "\n"; }
    rl( empty( $r['errors'] ), "$wn threw: " . implode( '; ', (array) $r['errors'] ) );
    rl( false === $r['before'] && true === $r['after'], "$wn: the series ticks are not hidden until Limit to is Series, then shown: " . json_encode( array( $r['before'], $r['after'] ) ) );
    rl( null === $attr( $r['none'] ), "$wn: Series with nothing ticked writes data-series=" . json_encode( $attr( $r['none'] ) ) );
    rl( $a === $attr( $r['steps']['one'] ), "$wn: one tick writes data-series=" . json_encode( $attr( $r['steps']['one'] ) ) . ", not \"$a\"" );
    rl( "$a,$b" === $attr( $r['steps']['two'] ), "$wn: two ticks write data-series=" . json_encode( $attr( $r['steps']['two'] ) ) . ", not \"$a,$b\"" );
    rl( false !== strpos( (string) $r['steps']['two'], "the $an and $bn series" ), "$wn: the comment does not name both series: " . strtok( (string) $r['steps']['two'], "\n" ) );
    rl( $b === $attr( $r['steps']['second'] ), "$wn: the second alone writes data-series=" . json_encode( $attr( $r['steps']['second'] ) ) );
    rl( null === $attr( $r['steps']['zero'] ), "$wn: unticking both still writes data-series=" . json_encode( $attr( $r['steps']['zero'] ) ) );
    rl( "$a,$b" === $attr( $r['steps']['again'] ), "$wn: ticked in the other order, data-series is " . json_encode( $attr( $r['steps']['again'] ) ) . ", not the list's order \"$a,$b\"" );
    rl( (int) $r['pageWidth'] <= (int) $r['vw'], "$wn: the page scrolls sideways, " . $r['pageWidth'] . 'px in ' . $r['vw'] );
    rl( $r['list'] && $r['card'] && $r['list']['left'] >= $r['card']['left'] && $r['list']['right'] <= $r['card']['right'], "$wn: the series list leaves its card: " . json_encode( array( $r['list'], $r['card'] ) ) );
}

echo "\n3.147.0: the snippet builder picks several series, in Chrome\n" . str_repeat( '=', 72 ) . "\n";
if ( $fails ) { echo count( $fails ) . " problem(s):\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo "Series shows its ticks; one tick writes one number, two write both in the list's order and the comment names them, none writes nothing, at 1280px, 430px and 390px.\n";
exit( 0 );
