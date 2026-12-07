<?php
/**
 * A SMALL PDF WRITER (3.148.0), for the post-event report.
 *
 * Plain PHP and zlib, nothing else: the site has no PDF library and may have
 * no image library either. It draws text, filled rectangles, lines and one
 * kind of picture (an 8-bit PNG) on US Letter pages, which is everything the
 * report needs and nothing more.
 *
 * FONTS ARE EMBEDDED TRUETYPE, AS UNICODE. Each font is a Type0 font over a
 * CIDFontType2 with Identity-H, so a string is written as its glyph ids and
 * any letter the font has prints, an accent or a name in another script
 * included. The whole font file goes in, compressed, because cutting a
 * TrueType subset is a second program; a ToUnicode map keeps the text
 * searchable and copyable. A letter the font does not have prints as its
 * empty box, never as something else.
 *
 * COORDINATES ARE FROM THE TOP LEFT, IN POINTS, and turned the PDF's way up
 * here, so the layout reads like a page.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SFAF_PDF {

    const W = 612;
    const H = 792;

    /** @var array[] key => parsed font */
    private $fonts = array();

    /** @var array[] key => image */
    private $images = array();

    /** @var string[] one content stream per page */
    private $pages = array();

    private $page = -1;

    /* ---------------------------------------------------------------------
     * Fonts
     * ------------------------------------------------------------------- */

    /** Read a TrueType file and keep what layout and embedding need. */
    public function add_font( $key, $path ) {
        $ttf = @file_get_contents( $path );
        if ( false === $ttf || strlen( $ttf ) < 12 ) {
            return false;
        }
        $tables = array();
        $n      = self::u16( $ttf, 4 );
        for ( $i = 0; $i < $n; $i++ ) {
            $o = 12 + 16 * $i;
            $tables[ substr( $ttf, $o, 4 ) ] = array( self::u32( $ttf, $o + 8 ), self::u32( $ttf, $o + 12 ) );
        }
        foreach ( array( 'head', 'hhea', 'hmtx', 'maxp', 'cmap' ) as $need ) {
            if ( ! isset( $tables[ $need ] ) ) {
                return false;
            }
        }
        $head = $tables['head'][0];
        $upm  = self::u16( $ttf, $head + 18 );
        $bbox = array( self::s16( $ttf, $head + 36 ), self::s16( $ttf, $head + 38 ), self::s16( $ttf, $head + 40 ), self::s16( $ttf, $head + 42 ) );
        $hhea = $tables['hhea'][0];
        $asc  = self::s16( $ttf, $hhea + 4 );
        $desc = self::s16( $ttf, $hhea + 6 );
        $nhm  = self::u16( $ttf, $hhea + 34 );
        $ng   = self::u16( $ttf, $tables['maxp'][0] + 4 );
        $cap  = $asc;
        if ( isset( $tables['OS/2'] ) && self::u16( $ttf, $tables['OS/2'][0] ) >= 2 ) {
            $cap = self::s16( $ttf, $tables['OS/2'][0] + 88 );
        }
        $adv = array();
        $hm  = $tables['hmtx'][0];
        $last = 0;
        for ( $g = 0; $g < $ng; $g++ ) {
            if ( $g < $nhm ) {
                $last = self::u16( $ttf, $hm + 4 * $g );
            }
            $adv[ $g ] = $last;
        }
        $this->fonts[ $key ] = array(
            'ttf'  => $ttf,
            'upm'  => $upm,
            'bbox' => $bbox,
            'asc'  => $asc,
            'desc' => $desc,
            'cap'  => $cap,
            'adv'  => $adv,
            'cmap' => self::read_cmap( $ttf, $tables['cmap'][0] ),
            'used' => array(),
            'name' => 'SFAF' . strtoupper( preg_replace( '/[^a-z]/i', '', $key ) ),
        );
        return true;
    }

    /** Code point => glyph id, from the Windows Unicode subtable: format 12 if present, else 4. */
    private static function read_cmap( $t, $at ) {
        $n    = self::u16( $t, $at + 2 );
        $f4   = null;
        $f12  = null;
        for ( $i = 0; $i < $n; $i++ ) {
            $p = self::u16( $t, $at + 4 + 8 * $i );
            $e = self::u16( $t, $at + 6 + 8 * $i );
            $o = $at + self::u32( $t, $at + 8 + 8 * $i );
            $fmt = self::u16( $t, $o );
            if ( 3 === $p && 10 === $e && 12 === $fmt ) {
                $f12 = $o;
            } elseif ( ( 3 === $p && 1 === $e || 0 === $p ) && 4 === $fmt && null === $f4 ) {
                $f4 = $o;
            }
        }
        $map = array();
        if ( null !== $f12 ) {
            $groups = self::u32( $t, $f12 + 12 );
            for ( $i = 0; $i < $groups; $i++ ) {
                $g  = $f12 + 16 + 12 * $i;
                $s  = self::u32( $t, $g );
                $e  = self::u32( $t, $g + 4 );
                $id = self::u32( $t, $g + 8 );
                for ( $c = $s; $c <= $e && $c < 0x30000; $c++ ) {
                    $map[ $c ] = $id + ( $c - $s );
                }
            }
            return $map;
        }
        if ( null === $f4 ) {
            return $map;
        }
        $segx2 = self::u16( $t, $f4 + 6 );
        $ends  = $f4 + 14;
        $starts = $ends + $segx2 + 2;
        $deltas = $starts + $segx2;
        $ranges = $deltas + $segx2;
        for ( $i = 0; $i < $segx2 / 2; $i++ ) {
            $end   = self::u16( $t, $ends + 2 * $i );
            $start = self::u16( $t, $starts + 2 * $i );
            $delta = self::s16( $t, $deltas + 2 * $i );
            $ro    = self::u16( $t, $ranges + 2 * $i );
            for ( $c = $start; $c <= $end && 0xFFFF !== $c; $c++ ) {
                if ( 0 === $ro ) {
                    $g = ( $c + $delta ) & 0xFFFF;
                } else {
                    $gi = $ranges + 2 * $i + $ro + 2 * ( $c - $start );
                    $g  = self::u16( $t, $gi );
                    if ( 0 !== $g ) {
                        $g = ( $g + $delta ) & 0xFFFF;
                    }
                }
                if ( $g ) {
                    $map[ $c ] = $g;
                }
            }
        }
        return $map;
    }

    /** A UTF-8 string as code points. */
    private static function codepoints( $s ) {
        $out = array();
        if ( ! preg_match_all( '/./us', (string) $s, $m ) ) {
            return $out;
        }
        foreach ( $m[0] as $ch ) {
            $b = array_values( unpack( 'C*', $ch ) );
            switch ( count( $b ) ) {
                case 1: $out[] = $b[0]; break;
                case 2: $out[] = ( ( $b[0] & 0x1F ) << 6 ) | ( $b[1] & 0x3F ); break;
                case 3: $out[] = ( ( $b[0] & 0x0F ) << 12 ) | ( ( $b[1] & 0x3F ) << 6 ) | ( $b[2] & 0x3F ); break;
                default: $out[] = ( ( $b[0] & 0x07 ) << 18 ) | ( ( $b[1] & 0x3F ) << 12 ) | ( ( $b[2] & 0x3F ) << 6 ) | ( $b[3] & 0x3F );
            }
        }
        return $out;
    }

    /** How wide a string sets, in points. */
    public function width( $font, $size, $s ) {
        $f = $this->fonts[ $font ];
        $u = 0;
        foreach ( self::codepoints( $s ) as $c ) {
            $g  = isset( $f['cmap'][ $c ] ) ? $f['cmap'][ $c ] : 0;
            $u += isset( $f['adv'][ $g ] ) ? $f['adv'][ $g ] : 0;
        }
        return $u * $size / $f['upm'];
    }

    /** The height of a capital, in points, for setting text on a line. */
    public function cap( $font, $size ) {
        $f = $this->fonts[ $font ];
        return $f['cap'] * $size / $f['upm'];
    }

    /**
     * Words broken onto lines no wider than $w. A word wider than the line is
     * cut at the letter, so nothing runs off the page.
     *
     * @return string[]
     */
    public function wrap( $font, $size, $s, $w ) {
        $lines = array();
        foreach ( preg_split( '/\R/u', (string) $s ) as $para ) {
            $line = '';
            foreach ( preg_split( '/\s+/u', trim( $para ), -1, PREG_SPLIT_NO_EMPTY ) as $word ) {
                $try = '' === $line ? $word : $line . ' ' . $word;
                if ( $this->width( $font, $size, $try ) <= $w ) {
                    $line = $try;
                    continue;
                }
                if ( '' !== $line ) {
                    $lines[] = $line;
                }
                $line = '';
                while ( $this->width( $font, $size, $word ) > $w ) {
                    $cut = '';
                    foreach ( preg_split( '//u', $word, -1, PREG_SPLIT_NO_EMPTY ) as $ch ) {
                        if ( $this->width( $font, $size, $cut . $ch ) > $w && '' !== $cut ) {
                            break;
                        }
                        $cut .= $ch;
                    }
                    $lines[] = $cut;
                    $word    = (string) substr( $word, strlen( $cut ) );
                }
                $line = $word;
            }
            $lines[] = $line;
        }
        return $lines;
    }

    /** One line of text to a width: cut with an ellipsis when it does not fit. */
    public function fit( $font, $size, $s, $w ) {
        $s = (string) $s;
        if ( $this->width( $font, $size, $s ) <= $w ) {
            return $s;
        }
        $chars = preg_split( '//u', $s, -1, PREG_SPLIT_NO_EMPTY );
        while ( $chars && $this->width( $font, $size, implode( '', $chars ) . '…' ) > $w ) {
            array_pop( $chars );
        }
        return rtrim( implode( '', $chars ) ) . '…';
    }

    /* ---------------------------------------------------------------------
     * Pictures
     * ------------------------------------------------------------------- */

    /**
     * An 8-bit PNG, grey or colour, with or without alpha. Transparency is
     * laid on white, which is the page.
     */
    public function add_png( $key, $path ) {
        $png = @file_get_contents( $path );
        if ( false === $png || "\x89PNG\r\n\x1a\n" !== substr( $png, 0, 8 ) ) {
            return false;
        }
        $p = 8;
        $idat = '';
        $w = $h = $depth = $type = 0;
        while ( $p + 8 <= strlen( $png ) ) {
            $len  = self::u32( $png, $p );
            $tag  = substr( $png, $p + 4, 4 );
            $data = substr( $png, $p + 8, $len );
            if ( 'IHDR' === $tag ) {
                $w = self::u32( $data, 0 );
                $h = self::u32( $data, 4 );
                $depth = ord( $data[8] );
                $type  = ord( $data[9] );
                if ( 0 !== ord( $data[12] ) ) {
                    return false; // interlaced
                }
            } elseif ( 'IDAT' === $tag ) {
                $idat .= $data;
            } elseif ( 'IEND' === $tag ) {
                break;
            }
            $p += 12 + $len;
        }
        $chan = array( 0 => 1, 2 => 3, 4 => 2, 6 => 4 );
        if ( 8 !== $depth || ! isset( $chan[ $type ] ) || ! $w || ! $h ) {
            return false;
        }
        $raw = @gzuncompress( $idat );
        if ( false === $raw ) {
            return false;
        }
        $bpp    = $chan[ $type ];
        $stride = $w * $bpp;
        $prev   = str_repeat( "\0", $stride );
        $rgb    = '';
        for ( $y = 0; $y < $h; $y++ ) {
            $f   = ord( $raw[ $y * ( $stride + 1 ) ] );
            $row = substr( $raw, $y * ( $stride + 1 ) + 1, $stride );
            $out = '';
            for ( $x = 0; $x < $stride; $x++ ) {
                $a = $x >= $bpp ? ord( $out[ $x - $bpp ] ) : 0;
                $b = ord( $prev[ $x ] );
                $c = $x >= $bpp ? ord( $prev[ $x - $bpp ] ) : 0;
                $v = ord( $row[ $x ] );
                switch ( $f ) {
                    case 1: $v += $a; break;
                    case 2: $v += $b; break;
                    case 3: $v += (int) floor( ( $a + $b ) / 2 ); break;
                    case 4:
                        $pa = abs( $b - $c ); $pb = abs( $a - $c ); $pc = abs( $a + $b - 2 * $c );
                        $v += ( $pa <= $pb && $pa <= $pc ) ? $a : ( $pb <= $pc ? $b : $c );
                        break;
                }
                $out .= chr( $v & 0xFF );
            }
            $prev = $out;
            for ( $x = 0; $x < $w; $x++ ) {
                $px = substr( $out, $x * $bpp, $bpp );
                if ( 1 === $bpp || 2 === $bpp ) {
                    $r = $g = $bl = ord( $px[0] );
                } else {
                    $r = ord( $px[0] ); $g = ord( $px[1] ); $bl = ord( $px[2] );
                }
                if ( 2 === $bpp || 4 === $bpp ) {
                    $al = ord( $px[ $bpp - 1 ] );
                    $r  = (int) round( ( $r * $al + 255 * ( 255 - $al ) ) / 255 );
                    $g  = (int) round( ( $g * $al + 255 * ( 255 - $al ) ) / 255 );
                    $bl = (int) round( ( $bl * $al + 255 * ( 255 - $al ) ) / 255 );
                }
                $rgb .= chr( $r ) . chr( $g ) . chr( $bl );
            }
        }
        $this->images[ $key ] = array( 'w' => $w, 'h' => $h, 'data' => gzcompress( $rgb ) );
        return true;
    }

    /** The picture's width over its height. */
    public function ratio( $key ) {
        return $this->images[ $key ]['w'] / max( 1, $this->images[ $key ]['h'] );
    }

    /* ---------------------------------------------------------------------
     * Drawing
     * ------------------------------------------------------------------- */

    public function add_page() {
        $this->pages[] = '';
        $this->page    = count( $this->pages ) - 1;
    }

    public function page_count() {
        return count( $this->pages );
    }

    /** Draw on an earlier page, for "Page 1 of 3". */
    public function to_page( $i ) {
        $this->page = (int) $i;
    }

    private function out( $s ) {
        $this->pages[ $this->page ] .= $s . "\n";
    }

    private static function n( $v ) {
        return rtrim( rtrim( sprintf( '%.3F', $v ), '0' ), '.' );
    }

    private static function rgb( $hex ) {
        $hex = ltrim( (string) $hex, '#' );
        return sprintf( '%s %s %s', self::n( hexdec( substr( $hex, 0, 2 ) ) / 255 ), self::n( hexdec( substr( $hex, 2, 2 ) ) / 255 ), self::n( hexdec( substr( $hex, 4, 2 ) ) / 255 ) );
    }

    /** Text with its baseline at $y. */
    public function text( $x, $y, $s, $font, $size, $color = '#373433' ) {
        $f   = &$this->fonts[ $font ];
        $hex = '';
        foreach ( self::codepoints( $s ) as $c ) {
            $g = isset( $f['cmap'][ $c ] ) ? $f['cmap'][ $c ] : 0;
            $f['used'][ $g ] = $c;
            $hex .= sprintf( '%04X', $g );
        }
        unset( $f );
        if ( '' === $hex ) {
            return;
        }
        $this->out( sprintf( 'BT %s rg /F%s %s Tf %s %s Td <%s> Tj ET', self::rgb( $color ), $this->font_no( $font ), self::n( $size ), self::n( $x ), self::n( self::H - $y ), $hex ) );
    }

    private function font_no( $font ) {
        return array_search( $font, array_keys( $this->fonts ), true ) + 1;
    }

    public function rect( $x, $y, $w, $h, $fill ) {
        $this->out( sprintf( '%s rg %s %s %s %s re f', self::rgb( $fill ), self::n( $x ), self::n( self::H - $y - $h ), self::n( $w ), self::n( $h ) ) );
    }

    public function line( $x1, $y1, $x2, $y2, $color, $width = 0.75 ) {
        $this->out( sprintf( '%s RG %s w %s %s m %s %s l S', self::rgb( $color ), self::n( $width ), self::n( $x1 ), self::n( self::H - $y1 ), self::n( $x2 ), self::n( self::H - $y2 ) ) );
    }

    public function image( $key, $x, $y, $w, $h ) {
        $no = array_search( $key, array_keys( $this->images ), true ) + 1;
        $this->out( sprintf( 'q %s 0 0 %s %s %s cm /I%d Do Q', self::n( $w ), self::n( $h ), self::n( $x ), self::n( self::H - $y - $h ), $no ) );
    }

    /* ---------------------------------------------------------------------
     * The file
     * ------------------------------------------------------------------- */

    /** The finished PDF, as bytes. */
    public function output( $title = '' ) {
        $objs = array();   // number => body
        $next = 3;         // 1 catalog, 2 pages
        $font_refs = array();
        foreach ( $this->fonts as $key => $f ) {
            $type0 = $next++; $cid = $next++; $desc = $next++; $file = $next++; $tou = $next++;
            $font_refs[] = $type0;
            $k    = 1000 / $f['upm'];
            $used = $f['used'];
            ksort( $used );
            $w = '';
            foreach ( $used as $g => $c ) {
                $w .= $g . ' [' . (int) round( $f['adv'][ $g ] * $k ) . '] ';
            }
            $objs[ $type0 ] = sprintf( '<< /Type /Font /Subtype /Type0 /BaseFont /%s /Encoding /Identity-H /DescendantFonts [%d 0 R] /ToUnicode %d 0 R >>', $f['name'], $cid, $tou );
            $objs[ $cid ]   = sprintf( '<< /Type /Font /Subtype /CIDFontType2 /BaseFont /%s /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor %d 0 R /DW %d /W [%s] /CIDToGIDMap /Identity >>',
                $f['name'], $desc, (int) round( ( isset( $f['adv'][0] ) ? $f['adv'][0] : 500 ) * $k ), trim( $w ) );
            $objs[ $desc ]  = sprintf( '<< /Type /FontDescriptor /FontName /%s /Flags 32 /FontBBox [%d %d %d %d] /ItalicAngle 0 /Ascent %d /Descent %d /CapHeight %d /StemV 80 /FontFile2 %d 0 R >>',
                $f['name'], round( $f['bbox'][0] * $k ), round( $f['bbox'][1] * $k ), round( $f['bbox'][2] * $k ), round( $f['bbox'][3] * $k ), round( $f['asc'] * $k ), round( $f['desc'] * $k ), round( $f['cap'] * $k ), $file );
            $z = gzcompress( $f['ttf'] );
            $objs[ $file ]  = array( sprintf( '<< /Length %d /Length1 %d /Filter /FlateDecode >>', strlen( $z ), strlen( $f['ttf'] ) ), $z );
            $cmap = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n/CMapName /Adobe-Identity-UCS def\n/CMapType 2 def\n1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n";
            foreach ( array_chunk( $used, 100, true ) as $chunk ) {
                $cmap .= count( $chunk ) . " beginbfchar\n";
                foreach ( $chunk as $g => $c ) {
                    $cmap .= sprintf( "<%04X> <%s>\n", $g, self::utf16hex( $c ) );
                }
                $cmap .= "endbfchar\n";
            }
            $cmap .= "endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend";
            $objs[ $tou ] = array( sprintf( '<< /Length %d >>', strlen( $cmap ) ), $cmap );
        }
        $img_refs = array();
        foreach ( $this->images as $im ) {
            $no = $next++;
            $img_refs[] = $no;
            $objs[ $no ] = array( sprintf( '<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length %d >>', $im['w'], $im['h'], strlen( $im['data'] ) ), $im['data'] );
        }
        $res = '<< /Font <<';
        foreach ( $font_refs as $i => $r ) {
            $res .= sprintf( ' /F%d %d 0 R', $i + 1, $r );
        }
        $res .= ' >> /XObject <<';
        foreach ( $img_refs as $i => $r ) {
            $res .= sprintf( ' /I%d %d 0 R', $i + 1, $r );
        }
        $res .= ' >> >>';
        $kids = array();
        foreach ( $this->pages as $content ) {
            $pg = $next++; $cs = $next++;
            $kids[] = $pg . ' 0 R';
            $z = gzcompress( $content );
            $objs[ $pg ] = sprintf( '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources %s /Contents %d 0 R >>', self::W, self::H, $res, $cs );
            $objs[ $cs ] = array( sprintf( '<< /Length %d /Filter /FlateDecode >>', strlen( $z ) ), $z );
        }
        $info = $next++;
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[2] = sprintf( '<< /Type /Pages /Kids [%s] /Count %d >>', implode( ' ', $kids ), count( $kids ) );
        $objs[ $info ] = sprintf( '<< /Title <FEFF%s> /Producer (SFAF Calendar) /CreationDate (D:%s) >>', self::utf16hex_string( $title ), gmdate( 'YmdHis' ) . 'Z' );
        ksort( $objs );

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $at  = array();
        foreach ( $objs as $no => $body ) {
            $at[ $no ] = strlen( $pdf );
            if ( is_array( $body ) ) {
                $pdf .= $no . " 0 obj\n" . $body[0] . "\nstream\n" . $body[1] . "\nendstream\nendobj\n";
            } else {
                $pdf .= $no . " 0 obj\n" . $body . "\nendobj\n";
            }
        }
        $xref = strlen( $pdf );
        $size = max( array_keys( $objs ) ) + 1;
        $pdf .= "xref\n0 " . $size . "\n0000000000 65535 f \n";
        for ( $i = 1; $i < $size; $i++ ) {
            $pdf .= isset( $at[ $i ] ) ? sprintf( "%010d 00000 n \n", $at[ $i ] ) : "0000000000 65535 f \n";
        }
        $pdf .= "trailer\n<< /Size " . $size . " /Root 1 0 R /Info " . $info . " 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
        return $pdf;
    }

    private static function utf16hex( $c ) {
        if ( $c < 0x10000 ) {
            return sprintf( '%04X', $c );
        }
        $c -= 0x10000;
        return sprintf( '%04X%04X', 0xD800 | ( $c >> 10 ), 0xDC00 | ( $c & 0x3FF ) );
    }

    private static function utf16hex_string( $s ) {
        $out = '';
        foreach ( self::codepoints( $s ) as $c ) {
            $out .= self::utf16hex( $c );
        }
        return $out;
    }

    /* ---------------------------------------------------------------------
     * Reading big-endian numbers
     * ------------------------------------------------------------------- */

    private static function u16( $s, $o ) {
        $v = unpack( 'n', substr( $s, $o, 2 ) );
        return (int) $v[1];
    }

    private static function s16( $s, $o ) {
        $v = self::u16( $s, $o );
        return $v >= 0x8000 ? $v - 0x10000 : $v;
    }

    private static function u32( $s, $o ) {
        $v = unpack( 'N', substr( $s, $o, 4 ) );
        return (int) $v[1];
    }
}
