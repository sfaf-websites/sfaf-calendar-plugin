<?php
/**
 * 3.150.0 IN A BROWSER: THE SNIPPET BUILDER PICKS SERIES AND CATEGORIES.
 *
 *     php .claude/release-31500-live.php --run
 *     php .claude/release-31500-live.php --run --verbose   and print what was measured
 *
 * The real Embed Code page (SFAF_Admin::render_embed_page()) through
 * wp-kit.php, with the real admin.css, jQuery and admin.js, over
 * series-filter-kit.php's series and categories. At 1280px, 430px and 390px:
 *
 *   - the category ticks are hidden until Limit to is Series and categories,
 *     then shown beside the series ticks
 *   - one category writes data-category="a" and no data-series
 *   - two categories write data-category="a,b" in the list's order, and the
 *     comment names both: "A and B events"
 *   - a series and a category write both attributes, and the comment names
 *     both: "the S series and A events"
 *   - nothing ticked writes neither
 *   - the page never scrolls sideways, and the list stays inside its card
 *
 * PLANT in plant-31500.php.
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

preg_match_all( '#class="uc-embed-series-id" value="(\d+)"\s+data-name="([^"]*)"#', $page, $sk );
preg_match_all( '#class="uc-embed-category-slug" value="([^"]*)"\s+data-name="([^"]*)"#', $page, $ck );
if ( count( $sk[1] ) < 1 || count( $ck[1] ) < 2 ) { echo "FAIL: fewer than one series tick or two category ticks on the page\n"; exit( 1 ); }

$probe = <<<'JS'
(function () {
  var out = { errors: [], steps: {} };
  window.addEventListener('error', function (e) { out.errors.push(String(e.message)); });
  function q(s) { return document.querySelector(s); }
  function qa(s) { return Array.prototype.slice.call(document.querySelectorAll(s)); }
  function rect(el) { if (!el) { return null; } var r = el.getBoundingClientRect(); return { left: Math.round(r.left), right: Math.round(r.right), top: Math.round(r.top), bottom: Math.round(r.bottom), w: Math.round(r.width), h: Math.round(r.height) }; }
  function shown(el) { return !!el && !el.closest('[hidden]') && el.getClientRects().length > 0; }
  function code() { var c = q('#uc-embed-code'); return c ? c.value : ''; }
  function tick(sel, i, on) { var b = qa(sel)[i]; if (b.checked !== on) { b.click(); } }
  window.addEventListener('load', function () { setTimeout(function () {
    out.before = shown(q('#uc-embed-category'));
    var type = q('#uc-embed-filter-type');
    type.value = 'series'; type.dispatchEvent(new Event('change', { bubbles: true }));
    out.after = shown(q('#uc-embed-category')) && shown(q('#uc-embed-series'));
    out.steps.none = code();
    tick('.uc-embed-category-slug', 0, true); out.steps.one = code();
    tick('.uc-embed-category-slug', 1, true); out.steps.two = code();
    tick('.uc-embed-category-slug', 1, false);
    tick('.uc-embed-series-id', 0, true); out.steps.both = code();
    tick('.uc-embed-series-id', 0, false); tick('.uc-embed-category-slug', 0, false); out.steps.zero = code();
    out.list = rect(q('#uc-embed-category'));
    out.card = rect(q('.uc-embed-options'));
    out.pageWidth = document.documentElement.scrollWidth;
    out.vw = document.documentElement.clientWidth;
    var pre = document.createElement('pre'); pre.id = 'out'; pre.textContent = JSON.stringify(out); document.body.appendChild(pre);
  }, 300); });
})();
JS;

$html = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Embed Code: series and categories</title>'
    . '<link rel="stylesheet" href="../admin/css/admin.css">'
    . '<script>' . $probe . '</script>'
    . '</head><body class="wp-admin" style="margin:0">' . $page
    . '<script src="vendor/jquery-3.7.1.min.js"></script>'
    . '<script src="../admin/js/admin.js"></script>'
    . '</body></html>';
$file = __DIR__ . '/release-31500-live.html';
file_put_contents( $file, $html );
$frames = array();
foreach ( array( 'desktop' => 1280, 'phone430' => 430, 'phone' => 390 ) as $wn => $w ) {
    $frames[ $wn ] = array( 'w' => $w, 'file' => __DIR__ . '/release-31500-live-' . $wn . '-frame.html' );
    file_put_contents( $frames[ $wn ]['file'], '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin:0">'
        . '<iframe src="' . basename( $file ) . '" style="display:block;width:' . $w . 'px;height:2400px;border:0"></iframe>'
        . '<script>window.addEventListener("load",function(){setTimeout(function(){var f=document.querySelector("iframe").contentDocument;var p=f.getElementById("out");var q=document.createElement("pre");q.id="out";q.textContent=p?p.textContent:"";document.body.appendChild(q);},900);});</script></body></html>' );
}
if ( ! in_array( '--run', array_slice( $argv, 1 ), true ) ) { echo "wrote the page; --run drives it.\n"; exit( 0 ); }
$chrome = getenv( 'SFAF_CHROME' ) ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if ( ! file_exists( $chrome ) ) { echo "Chrome not found at $chrome\n"; exit( 1 ); }

$attr = function ( $name, $code ) { return preg_match( '#data-' . $name . '="([^"]*)"#', (string) $code, $m ) ? $m[1] : null; };
$c1 = $ck[1][0]; $c2 = $ck[1][1]; $s1 = $sk[1][0];
$dec = function ( $s ) { return html_entity_decode( $s, ENT_QUOTES, 'UTF-8' ); };
$c1n = $dec( $ck[2][0] ); $c2n = $dec( $ck[2][1] ); $s1n = $dec( $sk[2][0] );
foreach ( $frames as $wn => $f ) {
    $url = 'file:///' . str_replace( '\\', '/', $f['file'] );
    $dom = shell_exec( '"' . $chrome . '" --headless --disable-gpu --allow-file-access-from-files --window-size=1300,2500 --virtual-time-budget=8000 --dump-dom "' . $url . '" 2>NUL' );
    if ( ! preg_match( '#<pre id="out">(.*?)</pre>#s', (string) $dom, $m ) || '' === trim( $m[1] ) ) { rl( false, "$wn: Chrome returned no probe block" ); continue; }
    $r = json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true );
    if ( in_array( '--verbose', $argv, true ) ) { echo "$wn: " . json_encode( $r, JSON_UNESCAPED_SLASHES ) . "\n"; }
    $st = $r['steps'];
    rl( empty( $r['errors'] ), "$wn threw: " . implode( '; ', (array) $r['errors'] ) );
    rl( false === $r['before'] && true === $r['after'], "$wn: the category ticks are not hidden until Limit to is Series and categories, then shown with the series: " . json_encode( array( $r['before'], $r['after'] ) ) );
    rl( null === $attr( 'category', $st['none'] ) && null === $attr( 'series', $st['none'] ), "$wn: nothing ticked writes a scope: " . strtok( (string) $st['none'], "\n" ) );
    rl( $c1 === $attr( 'category', $st['one'] ) && null === $attr( 'series', $st['one'] ), "$wn: one category writes data-category=" . json_encode( $attr( 'category', $st['one'] ) ) . ' and data-series=' . json_encode( $attr( 'series', $st['one'] ) ) );
    rl( "$c1,$c2" === $attr( 'category', $st['two'] ), "$wn: two categories write data-category=" . json_encode( $attr( 'category', $st['two'] ) ) . ", not \"$c1,$c2\"" );
    rl( false !== strpos( (string) $st['two'], "$c1n and $c2n events" ), "$wn: the comment does not name both categories: " . strtok( (string) $st['two'], "\n" ) );
    rl( $c1 === $attr( 'category', $st['both'] ) && $s1 === $attr( 'series', $st['both'] ), "$wn: a series and a category write data-series=" . json_encode( $attr( 'series', $st['both'] ) ) . ' data-category=' . json_encode( $attr( 'category', $st['both'] ) ) );
    rl( false !== strpos( (string) $st['both'], "the $s1n series and $c1n events" ), "$wn: the comment does not name the series and the category: " . strtok( (string) $st['both'], "\n" ) );
    rl( null === $attr( 'category', $st['zero'] ) && null === $attr( 'series', $st['zero'] ), "$wn: unticking everything still writes a scope: " . strtok( (string) $st['zero'], "\n" ) );
    rl( (int) $r['pageWidth'] <= (int) $r['vw'], "$wn: the page scrolls sideways, " . $r['pageWidth'] . 'px in ' . $r['vw'] );
    rl( $r['list'] && $r['card'] && $r['list']['left'] >= $r['card']['left'] && $r['list']['right'] <= $r['card']['right'], "$wn: the category list leaves its card: " . json_encode( array( $r['list'], $r['card'] ) ) );
}

echo "\n3.150.0: the snippet builder picks series and categories, in Chrome\n" . str_repeat( '=', 72 ) . "\n";
if ( $fails ) { echo count( $fails ) . " problem(s):\n  - " . implode( "\n  - ", $fails ) . "\n"; exit( 1 ); }
echo "Series and categories shows both tick lists; categories write data-category in the list's order, with a series both attributes, the comment naming each, at 1280px, 430px and 390px.\n";
exit( 0 );
