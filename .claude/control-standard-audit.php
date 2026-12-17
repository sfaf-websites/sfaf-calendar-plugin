<?php
/**
 * THE CONTROL STANDARD AUDIT (3.64.0).
 *
 * WHY THIS EXISTS. Three separate reports, on three screens, said the same
 * thing: controls in /caladmin are white boxes with thin gray outlines, and
 * controls that DO DIFFERENT THINGS look identical. Two of those reports were
 * fixed by restyling the screen they were reported on, which is what made the
 * third one inevitable. The defect is not "this button looks wrong"; it is that
 * ONE KIND OF CONTROL HAS SEVERAL DEFINITIONS, and the one that reaches the
 * screen is decided by which wrapper the control happens to sit inside.
 *
 * So this does not check appearance. It checks that each kind of control has
 * exactly ONE definition of the properties that say what kind it is, and that
 * two kinds cannot look the same.
 *
 * The same structural argument as the 3.16.0 control sweep and the card-heading
 * rule: a property of BEING a control, not a property of sitting in a wrapper
 * somebody remembered to add.
 *
 * Usage:
 *   php .claude/control-standard-audit.php              run the checks
 *   php .claude/control-standard-audit.php --self-test  prove it can fail
 *   php .claude/control-standard-audit.php --report     the Part A enumeration
 */

$root = dirname( __DIR__ );
$css  = $root . '/public/css/portal.css';
$admin_css = $root . '/admin/css/admin.css';

$mode = 'run';
foreach ( array_slice( $argv, 1 ) as $arg ) {
    if ( '--self-test' === $arg ) { $mode = 'selftest'; }
    if ( '--report' === $arg )    { $mode = 'report'; }
    // Another stylesheet, for the self-test's probes of check 3.
    if ( 0 === strpos( $arg, '--css=' ) ) { $css = substr( $arg, 6 ); }
    // WP admin's stylesheet, for check 8 (3.141.0).
    if ( 0 === strpos( $arg, '--admin-css=' ) ) { $admin_css = substr( $arg, 12 ); }
}

/* =====================================================================
 * Contrast, so every number below is measured rather than chosen by eye.
 * ================================================================== */

function ch_lin( $c ) {
    $c = $c / 255;
    return $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
}

function ch_lum( $hex ) {
    $hex = ltrim( $hex, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $r = hexdec( substr( $hex, 0, 2 ) );
    $g = hexdec( substr( $hex, 2, 2 ) );
    $b = hexdec( substr( $hex, 4, 2 ) );
    return 0.2126 * ch_lin( $r ) + 0.7152 * ch_lin( $g ) + 0.0722 * ch_lin( $b );
}

function ch_ratio( $a, $b ) {
    $la = ch_lum( $a );
    $lb = ch_lum( $b );
    $hi = max( $la, $lb );
    $lo = min( $la, $lb );
    return ( $hi + 0.05 ) / ( $lo + 0.05 );
}

/* =====================================================================
 * A very small CSS reader: selector, declarations, line, specificity.
 *
 * NOT A PARSER, AND IT SAYS SO. It reads top-level rules and skips the
 * contents of at-rules, which is right for this file: nothing inside a
 * @media block here declares a control's fill or boundary, and a rule that
 * did would be a per-width exception this audit should be told about
 * separately rather than silently folded in.
 * ================================================================== */

/**
 * Blank every comment, keeping the newlines so line numbers stay true.
 *
 * THIS IS WHY IT IS DONE UP FRONT AND NOT IN THE LOOP. The first version
 * skipped comments while scanning for a selector and then, having found `{`,
 * took the whole block through to `}` RAW. Every comment written between two
 * declarations therefore arrived inside a declaration, and `explode(':')` read
 * the comment's own first colon as the property name. The baseline's fill sits
 * directly under a five-line comment, so the check asking whether it declares
 * one answered no, correctly reported a failure, and the failure was the
 * audit's. That is the shape of the 3.20.0 fault, and it is why a new checker
 * has to be made to fail on purpose before it is believed.
 */
function css_strip_comments( $src ) {
    return preg_replace_callback(
        '~/\*.*?\*/~s',
        function ( $m ) { return str_repeat( "\n", substr_count( $m[0], "\n" ) ); },
        $src
    );
}

function css_rules( $src ) {
    $src   = css_strip_comments( $src );
    $rules = array();
    $len   = strlen( $src );
    $buf   = '';
    $line  = 1;
    $start = 1;
    $i     = 0;

    while ( $i < $len ) {
        $ch = $src[ $i ];

        if ( "\n" === $ch ) { $line++; }

        if ( '{' === $ch ) {
            $sel = trim( $buf );
            $buf = '';
            if ( '' === $sel ) { $i++; continue; }

            // An at-rule: keep its whole block out of the rule list, but keep
            // reading past it so the line numbers after it stay true.
            if ( '@' === $sel[0] ) {
                $depth = 1;
                $i++;
                while ( $i < $len && $depth > 0 ) {
                    if ( '{' === $src[ $i ] ) { $depth++; }
                    if ( '}' === $src[ $i ] ) {
                        $depth--;
                        if ( 0 === $depth ) { $i++; break; }
                    }
                    if ( "\n" === $src[ $i ] ) { $line++; }
                    $i++;
                }
                $start = $line;
                continue;
            }

            $close = strpos( $src, '}', $i );
            $close = false === $close ? $len : $close;
            $body  = substr( $src, $i + 1, $close - $i - 1 );

            $rules[] = array(
                'selector' => preg_replace( '/\s+/', ' ', $sel ),
                'decls'    => css_decls( $body ),
                'line'     => $start,
            );

            $line += substr_count( substr( $src, $i, $close - $i + 1 ), "\n" );
            $i = $close + 1;
            $start = $line;
            continue;
        }

        $buf .= $ch;
        if ( '' === trim( $buf ) ) { $start = $line; }
        $i++;
    }

    return $rules;
}

function css_decls( $body ) {
    $out = array();
    foreach ( explode( ';', $body ) as $piece ) {
        $piece = trim( $piece );
        if ( '' === $piece || false === strpos( $piece, ':' ) ) { continue; }
        list( $prop, $val ) = explode( ':', $piece, 2 );
        $prop = strtolower( trim( $prop ) );
        $val  = trim( preg_replace( '/\s+/', ' ', $val ) );
        if ( '' === $prop || '' === $val ) { continue; }
        $out[ $prop ] = $val;
    }
    return $out;
}

/**
 * Specificity of one compound selector, as (a,b,c).
 *
 * :where() CONTRIBUTES ZERO, which is the whole reason this file uses it and
 * therefore the one thing this function must not get wrong. Its contents are
 * removed before anything is counted.
 */
function css_spec( $sel ) {
    while ( false !== stripos( $sel, ':where(' ) ) {
        $pos = stripos( $sel, ':where(' );
        $i   = $pos + 7;
        $d   = 1;
        $len = strlen( $sel );
        while ( $i < $len && $d > 0 ) {
            if ( '(' === $sel[ $i ] ) { $d++; }
            if ( ')' === $sel[ $i ] ) { $d--; }
            $i++;
        }
        $sel = substr( $sel, 0, $pos ) . ' ' . substr( $sel, $i );
    }

    // :not(), :is() and :has() contribute their most specific argument; for
    // this file counting the arguments is close enough and never under-counts.
    $sel = str_ireplace( array( ':not(', ':is(', ':has(' ), ' (', $sel );

    $a = preg_match_all( '/#[A-Za-z0-9_-]+/', $sel );
    $b = preg_match_all( '/\.[A-Za-z0-9_-]+/', $sel )
       + preg_match_all( '/\[[^\]]+\]/', $sel )
       + preg_match_all( '/:(?!:)[a-z-]+/i', $sel );
    $c = preg_match_all( '/(^|[\s>+~(])([a-z][a-z0-9]*)/i', $sel )
       + preg_match_all( '/::[a-z-]+/i', $sel );

    return array( $a, $b, $c );
}

function spec_str( $s ) { return '(' . $s[0] . ',' . $s[1] . ',' . $s[2] . ')'; }

/* =====================================================================
 * Which kind of control a selector is talking about.
 * ================================================================== */

/**
 * Selectors that style a text-entry control's own appearance.
 *
 * THE :not() CONTENTS ARE REMOVED FIRST, and leaving them in is what made the
 * first run of this audit report that the baseline declared no fill. The
 * baseline names every type it is NOT — checkbox, radio, submit, file — inside
 * a :not(), so a naive exclusion test sees "checkbox" and throws away the one
 * rule the whole check is about. An audit that fails to find the thing it is
 * looking for reports the absence, not the mistake.
 */
function targets_text_control( $sel ) {
    while ( false !== stripos( $sel, ':not(' ) ) {
        $pos = stripos( $sel, ':not(' );
        $i   = $pos + 5;
        $d   = 1;
        $len = strlen( $sel );
        while ( $i < $len && $d > 0 ) {
            if ( '(' === $sel[ $i ] ) { $d++; }
            if ( ')' === $sel[ $i ] ) { $d--; }
            $i++;
        }
        $sel = substr( $sel, 0, $pos ) . substr( $sel, $i );
    }
    if ( preg_match( '/input\[type\s*=\s*[\'"]?(checkbox|radio|submit|button|reset|file|hidden|range|color)/i', $sel ) ) {
        return false;
    }
    if ( preg_match( '/::(file-selector-button|-webkit-calendar-picker-indicator|placeholder)/i', $sel ) ) {
        return false;
    }
    return (bool) preg_match( '/(^|[\s>+~,(])(input|select|textarea)([\s\[:.,)]|$)/i', $sel );
}

/**
 * A state, not the resting appearance: locked, invalid, chosen, hovered.
 *
 * :where() CONTENTS COME OUT FIRST. What is inside one is a list of what an
 * element IS, never what state it is in, and the baseline's list names every
 * input type it excludes inside a :not() inside a :where(). Left in, the
 * baseline reads as a state rule and drops out of every check that matters.
 */
function is_state_selector( $sel ) {
    while ( false !== stripos( $sel, ':where(' ) ) {
        $pos = stripos( $sel, ':where(' );
        $i   = $pos + 7;
        $d   = 1;
        $len = strlen( $sel );
        while ( $i < $len && $d > 0 ) {
            if ( '(' === $sel[ $i ] ) { $d++; }
            if ( ')' === $sel[ $i ] ) { $d--; }
            $i++;
        }
        $sel = substr( $sel, 0, $pos ) . ' ' . substr( $sel, $i );
    }
    return (bool) preg_match(
        '/(:hover|:focus|:active|:checked|:disabled|:invalid|:not\(|\[disabled\]|\[aria-|\[open\]|'
        . 'uc-field-locked|uc-field-nobulk|uc-field-attention|uc-faq-row-locked|uc-invalid|'
        . 'uc-searching|is-on|uc-scope-btn-all|uc-remove-option-danger)/i',
        $sel
    );
}

/* The properties that decide WHAT KIND of control something reads as. Width,
   flex and margin are layout and are allowed to differ per place; these are
   not. */
$IDENTITY = array( 'background', 'background-color', 'border', 'border-radius', 'padding', 'font-size' );

$src   = file_get_contents( $css );
$rules = css_rules( $src );

$fail  = array();

/* =====================================================================
 * CHECK 1. A text control's appearance is declared in ONE place.
 *
 * Thirteen rules declared it before 3.64.0, seven of them giving the control
 * the DECORATIVE hairline --p-border (1.26:1) instead of the boundary token
 * --p-border-strong (3.33:1), which DESIGN.md reserves for exactly this. So
 * the same select had a visible edge in the event editor and effectively none
 * on the Users screen.
 * ================================================================== */

$text_decls = array();
foreach ( $rules as $r ) {
    if ( ! targets_text_control( $r['selector'] ) ) { continue; }
    if ( is_state_selector( $r['selector'] ) ) { continue; }
    $hits = array_intersect_key( $r['decls'], array_flip( $IDENTITY ) );
    if ( ! $hits ) { continue; }
    $text_decls[] = array( 'sel' => $r['selector'], 'line' => $r['line'], 'decls' => $hits );
}

if ( 'report' !== $mode ) {
    foreach ( $text_decls as $d ) {
        $spec = css_spec( $d['sel'] );
        if ( 0 === $spec[0] && 0 === $spec[1] && 0 === $spec[2] ) {
            continue; // The baseline. This is the one place allowed to say it.
        }
        /*
         * RESTATING THE FACE IS NOT A SECOND DEFINITION. A field inside a
         * tinted row has to say white out loud, because the surface under it
         * is not white and "white means you type in this" is the statement
         * being made. It is allowed as long as it names the token and says
         * nothing else about the box.
         */
        if ( array( 'background-color' ) === array_keys( $d['decls'] )
            && false !== strpos( $d['decls']['background-color'], '--p-control-face' ) ) {
            continue;
        }
        $fail[] = sprintf(
            'portal.css:%d  a text control appearance declared outside the baseline: `%s` %s sets %s',
            $d['line'], $d['sel'], spec_str( $spec ), implode( ', ', array_keys( $d['decls'] ) )
        );
    }
}

/* =====================================================================
 * CHECK 2. No control anywhere takes the decorative hairline as its own
 * boundary.
 *
 * --p-border is the line BETWEEN things. --p-border-strong is a control's own
 * edge and is the only one measured against WCAG 1.4.11's 3:1.
 * ================================================================== */

$CONTROL_CLASSES = array(
    'uc-btn', 'uc-help-btn', 'uc-seg', 'uc-day', 'uc-radio-opt', 'uc-remove-option',
    'uc-picker-filter', 'uc-repeat-num', 'uc-repeat-date', 'uc-email-add',
    'uc-disclosure-chevron', 'uc-add-toggle', 'uc-team-add-toggle',
);

foreach ( $rules as $r ) {
    $sel = $r['selector'];
    $is_control = targets_text_control( $sel );
    foreach ( $CONTROL_CLASSES as $cls ) {
        if ( preg_match( '/\.' . preg_quote( $cls, '/' ) . '($|[\s,:>.\[])/', $sel ) ) { $is_control = true; }
    }
    if ( ! $is_control || is_state_selector( $sel ) ) { continue; }

    foreach ( array( 'border', 'border-color', 'border-width' ) as $prop ) {
        if ( ! isset( $r['decls'][ $prop ] ) ) { continue; }
        $val = $r['decls'][ $prop ];
        if ( preg_match( '/var\(\s*--p-border\s*[,)]/', $val ) ) {
            $fail[] = sprintf(
                'portal.css:%d  `%s` takes the decorative hairline as a control boundary: %s: %s',
                $r['line'], $sel, $prop, $val
            );
        }
    }
}

/* =====================================================================
 * CHECK 3. THE SECONDARY BUTTON IS R, AND A FIELD IS NOT (3.137.0).
 *
 * Until 3.64.0 `.uc-btn` was white with the same grey 1px edge as a text
 * input, so "you press this" and "you type in this" differed by font-weight.
 * 3.64.0 answered with a Light Gray face. 3.137.0, Mark's decision, answers
 * with colour instead: the secondary button is R, white with a teal edge and
 * teal ink, the band on hover; a field keeps the grey control edge and Dark
 * Gray ink. So this asserts R's three values by token, and that a field's
 * edge is never the button's.
 * ================================================================== */

$field_border = null;
$btn          = array();
$btn_hover    = array();
$tokens       = array();
if ( preg_match_all( '/(--p-btn-[a-z-]+)\s*:\s*([^;]+);/', css_strip_comments( $src ), $tm, PREG_SET_ORDER ) ) {
    foreach ( $tm as $t ) { $tokens[ $t[1] ] = strtolower( trim( $t[2] ) ); }
}

foreach ( $rules as $r ) {
    $spec = css_spec( $r['selector'] );
    if ( targets_text_control( $r['selector'] ) && ! is_state_selector( $r['selector'] )
        && 0 === $spec[0] && 0 === $spec[1] && 0 === $spec[2] ) {
        foreach ( array( 'border', 'border-color' ) as $p ) {
            if ( isset( $r['decls'][ $p ] ) ) { $field_border = $r['decls'][ $p ]; }
        }
    }
    foreach ( explode( ',', $r['selector'] ) as $one ) {
        $one = trim( $one );
        if ( '.uc-btn' === $one ) { $btn = array_merge( $btn, $r['decls'] ); }
        if ( '.uc-btn:hover' === $one ) { $btn_hover = array_merge( $btn_hover, $r['decls'] ); }
    }
}

if ( 'report' !== $mode ) {
    $want_tok = array( '--p-btn-face' => array( '#fff', '#ffffff' ), '--p-btn-edge' => array( '#0e7680' ), '--p-btn-face-hover' => array( '#e8f9fa' ) );
    foreach ( $want_tok as $tok => $vals ) {
        if ( ! isset( $tokens[ $tok ] ) || ! in_array( $tokens[ $tok ], $vals, true ) ) {
            $fail[] = sprintf( 'R: %s is %s, not %s.', $tok, isset( $tokens[ $tok ] ) ? $tokens[ $tok ] : 'undeclared', $vals[0] );
        }
    }
    $fill = isset( $btn['background'] ) ? $btn['background'] : ( isset( $btn['background-color'] ) ? $btn['background-color'] : '' );
    if ( false === strpos( $fill, '--p-btn-face' ) ) {
        $fail[] = '`.uc-btn` does not take its fill from --p-btn-face (' . ( '' === $fill ? 'none' : $fill ) . ').';
    }
    if ( ! isset( $btn['border'] ) || false === strpos( $btn['border'], '--p-btn-edge' ) ) {
        $fail[] = '`.uc-btn` does not draw its edge in --p-btn-edge, so a secondary button is not R.';
    }
    if ( ! isset( $btn['color'] ) || false === strpos( $btn['color'], '--p-btn-edge' ) ) {
        $fail[] = '`.uc-btn` does not write its words in --p-btn-edge, so a secondary button is not R.';
    }
    $hfill = isset( $btn_hover['background'] ) ? $btn_hover['background'] : ( isset( $btn_hover['background-color'] ) ? $btn_hover['background-color'] : '' );
    if ( false === strpos( $hfill, '--p-btn-face-hover' ) ) {
        $fail[] = '`.uc-btn:hover` does not fill with --p-btn-face-hover, the band.';
    }
    if ( null === $field_border ) {
        $fail[] = 'The zero-specificity text-control baseline declares no edge.';
    } elseif ( false !== strpos( $field_border, '--p-btn-edge' ) || false !== stripos( $field_border, '#0e7680' ) ) {
        $fail[] = sprintf( 'A text field takes the button\'s teal edge (%s). Nothing on the screen says which is pressable.', $field_border );
    }
}
/* =====================================================================
 * CHECK 4. ONE CLASS, DECLARED ONCE.
 *
 * 3.39.0 split a fill from its ink across two declarations of .uc-btn-danger
 * and shipped red on red at 1.19:1. The same shape was live again in 3.63.0:
 * `.uc-disclosure-chevron` was declared at portal.css:1027 as a bare glyph and
 * again at 2381 as a 28px ring, so the cancel disclosure wore a circle nobody
 * chose and the FIRST declaration was dead code that read as if it worked.
 *
 * Same specificity, same property, twice: the later one silently wins and the
 * earlier one is a rule somebody will read and believe.
 * ================================================================== */

$by_class = array();
foreach ( $rules as $r ) {
    /*
     * ONE SELECTOR ONLY. A class that appears in a GROUP is a different thing:
     * `.uc-form-links-open` is listed with `.uc-btn` for the button geometry
     * and again with `.uc-btn-primary` for the yellow fill, which is an alias
     * taking two halves of a definition on purpose and is how this file avoids
     * writing the geometry twice. What this check is for is a class declared
     * ALONE, twice, where the second is invisible to anyone reading the first.
     */
    $parts = array_map( 'trim', explode( ',', $r['selector'] ) );
    if ( 1 !== count( $parts ) ) { continue; }
    if ( ! preg_match( '/^\.([A-Za-z0-9_-]+)$/', $parts[0], $m ) ) { continue; }
    foreach ( $r['decls'] as $prop => $val ) {
        $by_class[ $m[1] ][ $prop ][] = array( 'line' => $r['line'], 'val' => $val );
    }
}

if ( 'report' !== $mode ) {
    foreach ( $by_class as $cls => $props ) {
        foreach ( $props as $prop => $hits ) {
            if ( count( $hits ) < 2 ) { continue; }
            $lines = array();
            foreach ( $hits as $h ) { $lines[] = $h['line'] . ' (' . $h['val'] . ')'; }
            $fail[] = sprintf(
                '`.%s` declares %s %d times at the same specificity: portal.css:%s. All but the last are dead.',
                $cls, $prop, count( $hits ), implode( ', portal.css:', $lines )
            );
        }
    }
}

/* =====================================================================
 * CHECK 5. EVERY DISCLOSURE CARRIES THE SAME MARK.
 *
 * A <summary> with no marker is a heading that happens to be clickable. There
 * were three answers in one stylesheet: the shared .uc-disclosure-chevron
 * element, a text glyph in .uc-picker-toggle::after, and nothing at all.
 * ================================================================== */

$php_files = array(
    $root . '/includes/class-sfaf-portal.php',
    $root . '/includes/class-sfaf-faq-sets.php',
);

/** The renderers that emit caladmin markup, for the checks that read it. */
function php_files_for_markup() {
    $root = dirname( __DIR__ );
    return array(
        $root . '/includes/class-sfaf-portal.php',
        $root . '/includes/class-sfaf-faq-sets.php',
        $root . '/includes/class-sfaf-request.php',
        $root . '/includes/class-sfaf-submit.php',
    );
}

/*
 * ONE EXCEPTION, BY NAME: the report on Analytics (3.154.0). Analytics is drawn
 * in the report style (DESIGN.md 6), and there "Show as table" is a
 * <details class="sfaf-cal-hours-table"> whose <summary> keeps the browser's
 * own triangle, as SFAF-Report-Style-Guide.md draws it. That triangle is its
 * disclosure mark, so it passes only while the report's stylesheet leaves it
 * alone; release-31540-live.php measures it in Chrome.
 */
function cs_report_table_summary( $lines, $n ) {
    $here = substr( $lines[ $n ], 0, stripos( $lines[ $n ], '<summary' ) );
    $prev = $n > 0 ? $lines[ $n - 1 ] : '';
    $open = '/<details class="sfaf-cal-hours-table">\s*$/';
    return (bool) ( preg_match( $open, $here ) || ( '' === trim( $here ) && preg_match( $open, $prev ) ) );
}
function cs_report_hides_triangle( $sheet ) {
    $bare = preg_replace( '#/\*.*?\*/#s', '', (string) $sheet );
    return (bool) preg_match( '/details-marker|sfaf-cal-hours-table[^{]*summary[^{]*\{[^}]*(list-style|display\s*:\s*(?:block|flex|grid|inline))/i', $bare );
}
$report_css = (string) @file_get_contents( $root . '/admin/css/analytics-report.css' );

$summaries = array();
foreach ( $php_files as $file ) {
    if ( ! is_file( $file ) ) { continue; }
    $lines = explode( "\n", file_get_contents( $file ) );
    foreach ( $lines as $n => $line ) {
        if ( ! preg_match( '/<summary\b/i', $line ) ) { continue; }
        /*
         * A COMMENT THAT SAYS "<summary>" IS NOT ONE, and this file is full of
         * them, because every disclosure carries a paragraph explaining why it
         * is a real interactive element rather than a styled div. Without this
         * the audit reported two findings that were prose.
         */
        $before = trim( substr( $line, 0, stripos( $line, '<summary' ) ) );
        $before = trim( preg_replace( '~^<\?php~', '', $before ) );
        if ( '' !== $before && preg_match( '~^(\*|//|/\*)~', $before ) ) { continue; }
        // The marker may be on this line or on one of the next few, because a
        // summary with a count or a badge in it is written over several lines.
        $window = implode( ' ', array_slice( $lines, $n, 10 ) );
        $stop   = strpos( $window . '</summary>', '</summary>' );
        $window = substr( $window, 0, $stop );
        $summaries[] = array(
            'file'   => basename( $file ),
            'line'   => $n + 1,
            /* AN OUTLINED BUTTON IS ITS OWN MARK (3.107.0). Insert image is a
             * <summary> drawn as the "+ Add question" button, and the brief
             * took its chevron off: the outline already says "press this".
             * The class may be any of several (3.110.2, "+ Add member"). */
            'marked' => (bool) preg_match( '/uc-disclosure-chevron|class="(?:[^"]*\s)?uc-outline-btn[\s"]/', $window )
                || ( cs_report_table_summary( $lines, $n ) && ! cs_report_hides_triangle( $report_css ) ),
            'text'   => trim( preg_replace( '/\s+/', ' ', substr( $window, 0, 110 ) ) ),
        );
    }
}

if ( 'report' !== $mode ) {
    foreach ( $summaries as $s ) {
        if ( $s['marked'] ) { continue; }
        $fail[] = sprintf(
            '%s:%d  a <summary> with no disclosure mark: %s',
            $s['file'], $s['line'], $s['text']
        );
    }
}

/* =====================================================================
 * CHECK 7. A VARIANT THAT REPLACES THE BUTTON FACE MUST REPLACE IT ON HOVER
 * TOO.
 *
 * THIS TRAP WAS SPRUNG THREE TIMES BY 3.64.0 ITSELF, which is why it is a
 * check and not a note. `.uc-btn` had no resting background worth the name
 * until this build, so `.uc-btn:hover` set none either, and five variants
 * quietly relied on their own resting fill surviving the hover: the yellow
 * primary, the yellow Get-a-form-link pill, the amber all-occurrences scope
 * button, and the two quiet link-shaped actions that must have no surface at
 * all. The moment `.uc-btn:hover` named a fill, all five hovered to grey.
 *
 * It is the 3.39.0 lesson in the other direction. There, a second declaration
 * set an ink and inherited a fill and got red on red. Here a state rule
 * inherits a fill from a resting rule and is correct right up until the
 * resting rule changes. Either way: DECLARE THE PAIR.
 * ================================================================== */

$rest_fill  = array();
$hover_fill = array();
foreach ( $rules as $r ) {
    $bg = null;
    foreach ( array( 'background', 'background-color' ) as $p ) {
        if ( isset( $r['decls'][ $p ] ) ) { $bg = $r['decls'][ $p ]; }
    }
    if ( null === $bg ) { continue; }
    foreach ( explode( ',', $r['selector'] ) as $one ) {
        $one = trim( $one );
        if ( preg_match( '/^\.([A-Za-z0-9_-]+):hover$/', $one, $m ) ) {
            $hover_fill[ $m[1] ] = $r['line'];
        } elseif ( preg_match( '/^\.([A-Za-z0-9_-]+)$/', $one, $m ) ) {
            $rest_fill[ $m[1] ] = $r['line'];
        }
    }
}

if ( 'report' !== $mode ) {
    foreach ( $rest_fill as $cls => $line ) {
        if ( 'uc-btn' === $cls ) { continue; }
        // Only classes that are actually worn alongside .uc-btn in the markup.
        /*
         * WHOLE CLASS TOKENS, NOT \b. A word boundary sits happily in the
         * middle of a hyphenated class, so `\buc-scope\b` matches
         * `uc-scope-btn` and this check reported that the edit-scope PANEL was
         * a button with a missing hover. Split the attribute and compare.
         */
        $worn = false;
        foreach ( php_files_for_markup() as $file ) {
            if ( ! is_file( $file ) ) { continue; }
            if ( ! preg_match_all( '/class="([^"]*)"/', file_get_contents( $file ), $mm ) ) { continue; }
            foreach ( $mm[1] as $attr ) {
                $tokens = preg_split( '/\s+/', trim( $attr ) );
                if ( in_array( 'uc-btn', $tokens, true ) && in_array( $cls, $tokens, true ) ) {
                    $worn = true;
                    break 2;
                }
            }
        }
        if ( ! $worn || isset( $hover_fill[ $cls ] ) ) { continue; }
        $fail[] = sprintf(
            'portal.css:%d  `.%s` replaces the button face but names no fill on :hover, so it hovers to the secondary grey.',
            $line, $cls
        );
    }
}

/* =====================================================================
 * CHECK 8. THE MAIN ACTION IS GREEN, AND NO BUTTON IS YELLOW (3.141.0).
 *
 * Mark's decision: create, save, publish, add, submit and approve are green
 * in caladmin, WP admin and the two public forms. Yellow stays for
 * highlights and notices: the sidebar's Pending count, the pager's current
 * page, the restore bar. So the check is about BUTTONS, by selector, and it
 * resolves a var() to its :root value before it decides, because every yellow
 * button in 3.140.1 was yellow through a token, never a literal.
 *
 *   a  no rule whose selector names a button (.uc-btn*, .button*, a toggle,
 *      button, the form-link pill, a submit) has a yellow fill or edge
 *   b  .uc-btn-primary's resting fill is --p-main, which is the Green
 *      family's ink #46661F at :root (the public forms) and caladmin's
 *      #15803D on .uc-portal, white ink on both
 *   c  WP admin's .button-primary inside our wrap is #15803D
 * ================================================================== */

function cs_is_button_selector( $sel ) {
    return (bool) preg_match( '/\.uc-btn|(^|[\s>+~(,])button\b|\.button\b|\.button-primary|-toggle\b|\.uc-form-links-open|type=["\']?submit/i', $sel );
}
function cs_root_vars( $rules, $scope = ':root' ) {
    $vars = array();
    foreach ( $rules as $r ) {
        if ( $scope !== trim( $r['selector'] ) ) { continue; }
        foreach ( $r['decls'] as $p => $v ) {
            if ( 0 === strpos( $p, '--' ) ) { $vars[ $p ] = $v; }
        }
    }
    return $vars;
}
function cs_resolve( $val, $vars ) {
    for ( $n = 0; $n < 5; $n++ ) {
        $next = preg_replace_callback( '/var\(\s*(--[A-Za-z0-9_-]+)\s*(?:,\s*([^)]*))?\)/', function ( $m ) use ( $vars ) {
            if ( isset( $vars[ $m[1] ] ) ) { return $vars[ $m[1] ]; }
            return isset( $m[2] ) ? $m[2] : $m[0];
        }, $val );
        if ( $next === $val ) { break; }
        $val = $next;
    }
    return $val;
}
function cs_is_yellow( $val ) {
    return (bool) preg_match( '/#(ffd900|e0be00|fff4b3)\b|\byellow\b/i', $val );
}
function cs_yellow_buttons( $rules, $vars, $file ) {
    $out = array();
    foreach ( $rules as $r ) {
        if ( ! cs_is_button_selector( $r['selector'] ) ) { continue; }
        foreach ( array( 'background', 'background-color', 'border', 'border-color' ) as $p ) {
            if ( isset( $r['decls'][ $p ] ) && cs_is_yellow( cs_resolve( $r['decls'][ $p ], $vars ) ) ) {
                $out[] = sprintf( '%s:%d `%s` is a button with a yellow %s (%s). Main actions are green; yellow is for highlights and notices.', $file, $r['line'], $r['selector'], $p, $r['decls'][ $p ] );
            }
        }
    }
    return $out;
}

$root_vars   = cs_root_vars( $rules );
$portal_vars = array_merge( $root_vars, cs_root_vars( $rules, '.uc-portal' ) );
/* THE TWO PUBLIC FORMS ARE body.uc-portal.uc-request-page, so caladmin's
   .uc-portal reaches them too and .uc-request-page has to put the palette's
   green back. Resolved in that order, as the browser does. */
$public_vars = array_merge( $portal_vars, cs_root_vars( $rules, '.uc-request-page' ) );
foreach ( cs_yellow_buttons( $rules, $root_vars, basename( $css ) ) as $y ) { $fail[] = $y; }
$admin_rules = is_readable( $admin_css ) ? css_rules( file_get_contents( $admin_css ) ) : array();
$admin_vars  = cs_root_vars( $admin_rules );
foreach ( cs_yellow_buttons( $admin_rules, $admin_vars, basename( $admin_css ) ) as $y ) { $fail[] = $y; }

$main_rest = null;
$main_ink  = null;
foreach ( $rules as $r ) {
    $parts = array_map( 'trim', explode( ',', $r['selector'] ) );
    if ( in_array( '.uc-btn-primary', $parts, true ) ) {
        foreach ( array( 'background', 'background-color' ) as $p ) {
            if ( isset( $r['decls'][ $p ] ) ) { $main_rest = $r['decls'][ $p ]; }
        }
        if ( isset( $r['decls']['color'] ) ) { $main_ink = $r['decls']['color']; }
    }
}
$main_public = null === $main_rest ? '' : strtoupper( cs_resolve( $main_rest, $public_vars ) );
$main_portal = null === $main_rest ? '' : strtoupper( cs_resolve( $main_rest, $portal_vars ) );
if ( '#46661F' !== $main_public ) {
    $fail[] = sprintf( '.uc-btn-primary on the public forms is %s, not the Green family\'s ink #46661F.', '' === $main_public ? 'undeclared' : $main_public );
}
if ( '#15803D' !== $main_portal ) {
    $fail[] = sprintf( '.uc-btn-primary in caladmin (.uc-portal) is %s, not the green #15803D.', '' === $main_portal ? 'undeclared' : $main_portal );
}
if ( null === $main_ink || ! preg_match( '/^#fff(fff)?$/i', trim( $main_ink ) ) ) {
    $fail[] = sprintf( '.uc-btn-primary\'s ink is %s, not white.', null === $main_ink ? 'undeclared' : $main_ink );
}
$admin_main = null;
foreach ( $admin_rules as $r ) {
    if ( false !== strpos( $r['selector'], '.button-primary' ) && false === strpos( $r['selector'], ':' ) ) {
        foreach ( array( 'background', 'background-color' ) as $p ) {
            if ( isset( $r['decls'][ $p ] ) ) { $admin_main = strtoupper( cs_resolve( $r['decls'][ $p ], $admin_vars ) ); }
        }
    }
}
if ( is_readable( $admin_css ) && '#15803D' !== $admin_main ) {
    $fail[] = sprintf( 'WP admin\'s .button-primary is %s, not the green #15803D.', null === $admin_main ? 'undeclared' : $admin_main );
}

/* =====================================================================
 * CHECK 6. THE MEASURED PAIRS.
 *
 * The secondary button's face is the one new value in 3.64.0 and it is the
 * one that had to be measured rather than picked: too light and it is white
 * again, too dark and it reads as the DISABLED state, which in this portal is
 * a pale fill with muted ink (.uc-field-locked, .uc-field-nobulk).
 * ================================================================== */

$MEASURED = array(
    // label                                        fg         bg         floor
    // R, the secondary button (3.137.0).
    array( 'R: teal ink on white',                 '#0E7680', '#FFFFFF', 4.5 ),
    array( 'R: teal ink on the hover band',        '#0E7680', '#E8F9FA', 4.5 ),
    array( 'R: teal edge on a white card',         '#0E7680', '#FFFFFF', 3.0 ),
    array( 'R: teal edge on the page',             '#0E7680', '#F5F6F7', 3.0 ),
    array( 'red outline: ink on white',            '#c0392b', '#FFFFFF', 4.5 ),
    array( 'red outline: ink on its hover',        '#c0392b', '#FEF2F2', 4.5 ),
    array( 'quiet: muted ink on white',            '#6B6764', '#FFFFFF', 4.5 ),
    array( 'quiet: Dark Gray on the hover band',   '#373433', '#E8F9FA', 4.5 ),
    array( 'checked in: white on teal',            '#FFFFFF', '#0E7680', 4.5 ),
    array( 'control boundary on a card',           '#8C8D8E', '#FFFFFF', 3.0 ),
    array( 'control boundary on the page',         '#8C8D8E', '#F5F6F7', 3.0 ),
    // The main action, green from 3.141.0: caladmin and WP admin, then the public forms.
    array( 'main: white on caladmin green',        '#FFFFFF', '#15803D', 4.5 ),
    array( 'main: white on its hover',             '#FFFFFF', '#12652F', 4.5 ),
    array( 'main: white on the forms green ink',   '#FFFFFF', '#46661F', 4.5 ),
    array( 'main: white on its hover',             '#FFFFFF', '#37511A', 4.5 ),
    array( 'main: green edge on the page',         '#15803D', '#F5F6F7', 3.0 ),
    array( 'main: forms green edge on white',      '#46661F', '#FFFFFF', 3.0 ),
    array( 'chosen segment: white on teal ink',    '#FFFFFF', '#0E7680', 4.5 ),
);

$measured_out = array();
foreach ( $MEASURED as $m ) {
    list( $label, $fg, $bg, $floor ) = $m;
    $ratio = ch_ratio( $fg, $bg );
    $ok    = $ratio + 0.005 >= $floor;
    $measured_out[] = sprintf( '  %-44s %s on %s  %5.2f:1  floor %.2f  %s',
        $label, $fg, $bg, $ratio, $floor, $ok ? 'ok' : 'FAIL' );
    if ( ! $ok && 'report' !== $mode ) {
        $fail[] = sprintf( 'measured: %s is %.2f:1, under its %.2f floor', $label, $ratio, $floor );
    }
}

/* =====================================================================
 * Output.
 * ================================================================== */

if ( 'report' === $mode ) {
    echo "TEXT CONTROLS: every rule declaring one's appearance\n";
    foreach ( $text_decls as $d ) {
        printf( "  %-5d %-9s %s\n", $d['line'], spec_str( css_spec( $d['sel'] ) ), $d['sel'] );
        foreach ( $d['decls'] as $p => $v ) { printf( "          %s: %s\n", $p, $v ); }
    }
    echo "\nDISCLOSURES\n";
    foreach ( $summaries as $s ) {
        printf( "  %s %s:%d  %s\n", $s['marked'] ? 'mark' : 'NONE', $s['file'], $s['line'], $s['text'] );
    }
    echo "\nMEASURED\n" . implode( "\n", $measured_out ) . "\n";
    exit( 0 );
}

if ( 'selftest' === $mode ) {
    /*
     * A NEW CHECKER FAILS ON PURPOSE BEFORE IT IS TRUSTED (3.20.0). Two of
     * these are the traps that made earlier audits report success over
     * nothing: :where() counted as specificity, and a comment containing a
     * brace read as a rule.
     */
    $t = 0; $bad = 0;
    $probe = function ( $label, $got, $want ) use ( &$t, &$bad ) {
        $t++;
        $ok = $got === $want;
        if ( ! $ok ) { $bad++; }
        printf( "  %s  %-52s got %s want %s\n", $ok ? 'ok  ' : 'FAIL', $label,
            var_export( $got, true ), var_export( $want, true ) );
    };

    $probe( ':where() contributes zero',
        spec_str( css_spec( ':where(.uc-portal) :where(input, select)' ) ), '(0,0,0)' );
    $probe( 'one class plus one type',
        spec_str( css_spec( '.uc-portal a' ) ), '(0,1,1)' );
    $probe( 'one class alone',
        spec_str( css_spec( '.uc-nav-item' ) ), '(0,1,0)' );
    $probe( 'a comment holding a brace is not a rule',
        count( css_rules( '/* a { b } */ .x { color: red; }' ) ), 1 );
    // The one that made this audit lie to itself.
    $r = css_rules( ".x {\n  padding: 1px;\n  /* note: with a colon in it */\n  background: red;\n}" );
    $probe( 'a comment INSIDE a block does not eat the next declaration',
        isset( $r[0]['decls']['background'] ) ? $r[0]['decls']['background'] : null, 'red' );
    $probe( 'and does not invent a property of its own',
        count( $r[0]['decls'] ), 2 );
    $probe( 'a comment keeps the line numbers true',
        css_rules( "/* one\ntwo */\n.x { color: red }" )[0]['line'], 3 );
    $probe( 'an @media block is skipped whole',
        count( css_rules( '@media (min-width: 1px) { .a { color: red } } .b { color: blue }' ) ), 1 );
    $probe( 'checkbox is not a text control',
        targets_text_control( '.uc-field input[type="checkbox"]' ), false );
    $probe( 'a bare select is a text control',
        targets_text_control( '.uc-inline-form select' ), true );
    $probe( 'a hover rule is a state',
        is_state_selector( '.uc-btn:hover' ), true );
    $probe( 'a resting rule is not a state',
        is_state_selector( '.uc-btn' ), false );
    $probe( 'the baseline is not a state rule',
        is_state_selector( ':where(.uc-portal) :where(input:not([type="checkbox"]), select)' ), false );
    $probe( 'the baseline is a text control',
        targets_text_control( ':where(.uc-portal) :where(input:not([type="checkbox"]), select)' ), true );
    $probe( 'contrast: black on white',
        round( ch_ratio( '#000000', '#ffffff' ), 2 ), 21.0 );
    $probe( 'contrast: the known #0E7680 on white',
        round( ch_ratio( '#0E7680', '#ffffff' ), 2 ), 5.35 );
    $probe( 'contrast: the known brand teal on white',
        round( ch_ratio( '#16BECF', '#ffffff' ), 2 ), 2.26 );

    // The checks themselves must be able to fail. Each of these is the exact
    // defect the corresponding check exists to catch.
    $probe( 'check 6: the report\'s Show as table, its details on the line before', cs_report_table_summary( array( '<details class="sfaf-cal-hours-table">', '  <summary>Show as table</summary>' ), 1 ), true );
    $probe( 'check 6: and on the same line', cs_report_table_summary( array( '<details class="sfaf-cal-hours-table"><summary>Show as table</summary>' ), 0 ), true );
    $probe( 'check 6: any other details is not the exception', cs_report_table_summary( array( '<details class="uc-list-fold">', '  <summary>More</summary>' ), 1 ), false );
    $probe( 'check 6: nor a summary a line further on', cs_report_table_summary( array( '<details class="sfaf-cal-hours-table">', '<p>x</p>', '<summary>More</summary>' ), 2 ), false );
    $probe( 'check 6: the guide\'s summary rule keeps the triangle', cs_report_hides_triangle( '.sfaf-cal-hours-table summary { cursor: pointer; font-weight: 600; }' ), false );
    $probe( 'check 6: list-style: none takes it', cs_report_hides_triangle( '.sfaf-cal-hours-table summary { cursor: pointer; list-style: none; }' ), true );
    $probe( 'check 6: the webkit marker hidden takes it', cs_report_hides_triangle( '.sfaf-cal-hours-table summary::-webkit-details-marker { display: none; }' ), true );
    $probe( 'check 6: display: flex takes it', cs_report_hides_triangle( '.sfaf-cal-hours-table > summary { display: flex; }' ), true );
    $probe( 'check 2 sees a hairline used as a boundary',
        (bool) preg_match( '/var\(\s*--p-border\s*[,)]/', '1px solid var(--p-border)' ), true );
    $probe( 'check 2 passes the boundary token',
        (bool) preg_match( '/var\(\s*--p-border\s*[,)]/', '1px solid var(--p-border-strong)' ), false );
    // Check 3 reads R off the stylesheet: run it on two made-up sheets.
    $r3 = function ( $sheet ) {
        $cmd = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' --css=' . escapeshellarg( $sheet );
        return (string) shell_exec( $cmd . ' 2>&1' );
    };
    $tmp  = sys_get_temp_dir() . '/uc-csa-' . getmypid();
    $base = ":root { --p-btn-face: #fff; --p-btn-face-hover: #E8F9FA; --p-btn-edge: #0E7680; }\n"
        . ":where(.uc-portal) :where(input, select) { border: 1px solid var(--p-border-strong); background-color: #fff; }\n";
    file_put_contents( $tmp . '-r.css', $base . ".uc-btn { border: 1px solid var(--p-btn-edge); background: var(--p-btn-face); color: var(--p-btn-edge); }\n.uc-btn:hover { background: var(--p-btn-face-hover); }\n" );
    file_put_contents( $tmp . '-grey.css', str_replace( '--p-btn-face: #fff', '--p-btn-face: #D1D3D4', $base ) . ".uc-btn { border: 1px solid var(--p-border-strong); background: var(--p-btn-face); color: var(--p-text); }\n.uc-btn:hover { background: var(--p-btn-face-hover); }\n" );
    $out_r = $r3( $tmp . '-r.css' );
    $probe( 'check 3 passes R', false === strpos( $out_r, 'R: --p-btn' ) && false === strpos( $out_r, 'is not R' ) && false === strpos( $out_r, 'declares no edge' ) && false !== strpos( $out_r, 'Measured pairs' ), true );
    $probe( 'check 3 fails the Light Gray button', false !== strpos( $r3( $tmp . '-grey.css' ), 'is not R' ) && false !== strpos( $r3( $tmp . '-grey.css' ), 'R: --p-btn-face is #d1d3d4' ), true );
    @unlink( $tmp . '-r.css' ); @unlink( $tmp . '-grey.css' );
    // Check 8 (3.141.0): a yellow button through a token, a literal, and a green sheet.
    $probe( 'check 8: a button selector', cs_is_button_selector( '.uc-portal .uc-btn-go:hover' ), true );
    $probe( 'check 8: a toggle is a button', cs_is_button_selector( '.uc-add-toggle' ), true );
    $probe( 'check 8: the Pending badge is not a button', cs_is_button_selector( '.uc-nav-badge' ), false );
    $probe( 'check 8: a token resolves to yellow', cs_is_yellow( cs_resolve( 'var(--uc-primary)', array( '--uc-primary' => '#FFD900' ) ) ), true );
    $green = ":root { --p-main: #46661F; --p-main-hover: #37511A; --p-btn-face: #fff; --p-btn-face-hover: #E8F9FA; --p-btn-edge: #0E7680; }\n.uc-portal { --p-main: #15803D; }\n.uc-request-page { --p-main: #46661F; }\n"
        . ":where(.uc-portal) :where(input, select) { border: 1px solid var(--p-border-strong); background-color: #fff; }\n"
        . ".uc-btn { border: 1px solid var(--p-btn-edge); background: var(--p-btn-face); color: var(--p-btn-edge); }\n.uc-btn:hover { background: var(--p-btn-face-hover); }\n"
        . ".uc-btn-primary { background: var(--p-main); border-color: var(--p-main); color: #fff; }\n.uc-btn-primary:hover { background: var(--p-main-hover); }\n.uc-nav-badge { background: #FFD900; }\n";
    file_put_contents( $tmp . '-g.css', $green );
    file_put_contents( $tmp . '-y.css', str_replace( '.uc-nav-badge { background: #FFD900; }', ".uc-add-toggle { background: var(--uc-primary); }\n:root { --uc-primary: #FFD900; }", $green ) );
    file_put_contents( $tmp . '-a.css', ".uc-admin-wrap .button-primary { background: #15803D; color: #fff; }\n" );
    file_put_contents( $tmp . '-ay.css', ".uc-admin-wrap .button-primary { background: #FFD900; }\n" );
    $r8 = function ( $sheet, $adm ) {
        $cmd = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' --css=' . escapeshellarg( $sheet ) . ' --admin-css=' . escapeshellarg( $adm );
        return (string) shell_exec( $cmd . ' 2>&1' );
    };
    $o_g = $r8( $tmp . '-g.css', $tmp . '-a.css' );
    $probe( 'check 8 passes the green sheets', false === strpos( $o_g, 'a yellow' ) && false === strpos( $o_g, 'not the green' ) && false === strpos( $o_g, 'not the Green' ) && false !== strpos( $o_g, 'Measured pairs' ), true );
    $o_y = $r8( $tmp . '-y.css', $tmp . '-a.css' );
    $probe( 'check 8 fails a yellow toggle through a token', false !== strpos( $o_y, '`.uc-add-toggle` is a button with a yellow background' ), true );
    file_put_contents( $tmp . '-f.css', str_replace( ".uc-request-page { --p-main: #46661F; }\n", '', $green ) );
    $probe( 'check 8 fails caladmin green reaching the public forms', false !== strpos( $r8( $tmp . '-f.css', $tmp . '-a.css' ), 'on the public forms is #15803D' ), true );
    @unlink( $tmp . '-f.css' );
    $o_ay = $r8( $tmp . '-g.css', $tmp . '-ay.css' );
    $probe( 'check 8 fails a yellow WP admin primary', false !== strpos( $o_ay, 'button with a yellow' ) && false !== strpos( $o_ay, "WP admin's .button-primary is #FFD900" ), true );
    foreach ( array( '-g', '-y', '-a', '-ay' ) as $sx ) { @unlink( $tmp . $sx . '.css' ); }

    echo "\n$t checks, $bad failed\n";
    exit( $bad ? 1 : 0 );
}

echo "CONTROL STANDARD AUDIT\n\n";
echo "Measured pairs:\n" . implode( "\n", $measured_out ) . "\n\n";

if ( $fail ) {
    echo count( $fail ) . ' FAILURE' . ( 1 === count( $fail ) ? '' : 'S' ) . ":\n";
    foreach ( $fail as $f ) { echo "  - $f\n"; }
    exit( 1 );
}

echo "PASS. One definition per kind of control.\n";
exit( 0 );
