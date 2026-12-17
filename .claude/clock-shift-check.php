<?php
/**
 * THE CLOCK SHIFT CHECK: which checks only pass because of today's date.
 *
 *     php .claude/clock-shift-check.php [--only=name] [--days=30,400,1500] [--jobs=4] [--keep]
 *     php .claude/clock-shift-check.php --browser [--only=name] [--days=1500]
 *     php .claude/clock-shift-check.php --self-test
 *
 * A check that writes a fixed calendar date into its fixture ("2026-12-01")
 * and then asks code that compares it with today passes until that day
 * moves past it, and then fails for a reason that has nothing to do with
 * the release being built. Nine checks went that way between 3.146.0 and
 * 3.153.0, each found by a release's suite run and fixed one at a time.
 *
 * This finds them before the day comes. It copies the plugin and its checks
 * into the scratch folder, rewrites every PHP file there so each read of
 * the clock (time, date, gmdate, strtotime, mktime, getdate, localtime,
 * idate, date_create, new DateTime, new DateTimeImmutable) goes through one
 * clock that is SFAF_TM_DAYS days ahead, and runs every PHP check the suite
 * runs: once at 0 days, then at each shift. A check that passes at 0 and
 * fails ahead holds a date that will go stale. Fix it by working the date
 * out from today, never by moving the fixed date further on.
 *
 * --browser runs the checks that drive Chrome instead, each as run-all.sh
 * runs it, one at a time through browser-guard.ps1, at one shift (default
 * 1500 days), and runs any that fail again at 0 days to tell a stale date
 * from a check that fails anyway. The page's own scripts keep the real
 * clock; public/js reads it only to time things (caladmin-session.js,
 * embed.js), never to decide a date, so only PHP's clock needs moving.
 *
 * NOT COVERED: $_SERVER['REQUEST_TIME']; microtime(); and a check that fails
 * at 0 days in the copy (it is listed, not judged).
 * The checks are found by run-all.sh's own skip list, so a new check is
 * covered without an entry here.
 */

$root = dirname( __DIR__ );
$opt  = array( 'only' => '', 'days' => '', 'jobs' => '4', 'keep' => false, 'self-test' => false, 'browser' => false );
foreach ( array_slice( $argv, 1 ) as $a ) {
    if ( preg_match( '/^--([a-z-]+)(?:=(.*))?$/', $a, $m ) ) {
        $opt[ $m[1] ] = isset( $m[2] ) ? $m[2] : true;
    }
}
$scratch = getenv( 'SFAF_SCRATCH' ) ?: sys_get_temp_dir();
$work    = rtrim( str_replace( '\\', '/', $scratch ), '/' ) . '/clock-shift-' . getmypid();
$clock   = $work . '/tm-clock.php';
$inidir  = $work . '/ini';

/* ---- The clock every rewritten file reads. ------------------------------- */
function cs_write_clock( $file ) {
    $src = CS_CLOCK_SRC;
    file_put_contents( $file, $src );
}
const CS_CLOCK_SRC = <<<'PHP'
<?php
/* The shifted clock (clock-shift-check.php). Not rewritten itself. */
if ( ! function_exists( 'sfaf_tm_time' ) ) {
    function sfaf_tm_off() { static $o = null; if ( null === $o ) { $o = 86400 * (int) getenv( 'SFAF_TM_DAYS' ); } return $o; }
    function sfaf_tm_time() { return time() + sfaf_tm_off(); }
    function sfaf_tm_date( $f, $ts = null ) { return date( $f, null === $ts ? sfaf_tm_time() : $ts ); }
    function sfaf_tm_gmdate( $f, $ts = null ) { return gmdate( $f, null === $ts ? sfaf_tm_time() : $ts ); }
    function sfaf_tm_strtotime( $s, $base = null ) { return strtotime( $s, null === $base ? sfaf_tm_time() : $base ); }
    function sfaf_tm_idate( $f, $ts = null ) { return idate( $f, null === $ts ? sfaf_tm_time() : $ts ); }
    function sfaf_tm_getdate( $ts = null ) { return getdate( null === $ts ? sfaf_tm_time() : $ts ); }
    function sfaf_tm_localtime( $ts = null, $assoc = false ) { return localtime( null === $ts ? sfaf_tm_time() : $ts, $assoc ); }
    function sfaf_tm_fill( $a, $gm ) {
        $n = sfaf_tm_time();
        $f = $gm ? 'gmdate' : 'date';
        $d = array( (int) $f( 'G', $n ), (int) $f( 'i', $n ), (int) $f( 's', $n ), (int) $f( 'n', $n ), (int) $f( 'j', $n ), (int) $f( 'Y', $n ) );
        foreach ( array_values( $a ) as $i => $v ) { if ( null !== $v ) { $d[ $i ] = $v; } }
        return $d;
    }
    function sfaf_tm_mktime( ...$a ) { return mktime( ...sfaf_tm_fill( $a, false ) ); }
    function sfaf_tm_gmmktime( ...$a ) { return gmmktime( ...sfaf_tm_fill( $a, true ) ); }
    /** True when the string is read against now: empty, now, a time alone, or words like tomorrow. */
    function sfaf_tm_relative( $s ) {
        $s = trim( (string) $s );
        if ( '' === $s || 'now' === strtolower( $s ) ) { return true; }
        if ( '@' === $s[0] ) { return false; }
        $p = date_parse( $s );
        if ( $p['error_count'] ) { return false; }
        return false === $p['year'] && false === $p['month'] && false === $p['day'];
    }
    function sfaf_tm_new( $class, $s = 'now', $tz = null ) {
        if ( null === $s ) { $s = 'now'; }
        if ( 0 === sfaf_tm_off() || ! sfaf_tm_relative( $s ) ) { return new $class( $s, $tz ); }
        $o = new $class( '@' . sfaf_tm_time() );
        $o = $o->setTimezone( $tz instanceof DateTimeZone ? $tz : new DateTimeZone( date_default_timezone_get() ) );
        $t = trim( (string) $s );
        return ( '' === $t || 'now' === strtolower( $t ) ) ? $o : $o->modify( $t );
    }
    function sfaf_tm_date_create( $s = 'now', $tz = null ) { try { return sfaf_tm_new( 'DateTime', $s, $tz ); } catch ( Exception $e ) { return false; } }
    function sfaf_tm_date_create_immutable( $s = 'now', $tz = null ) { try { return sfaf_tm_new( 'DateTimeImmutable', $s, $tz ); } catch ( Exception $e ) { return false; } }
    /* The rewrite, by tokens: each read of the clock goes to the sfaf_tm_ one. */
    function cs_rewrite( $code ) {
        static $fns = array( 'time', 'date', 'gmdate', 'strtotime', 'mktime', 'gmmktime', 'getdate', 'localtime', 'idate', 'date_create', 'date_create_immutable' );
        static $cls = array( 'datetime' => 'DateTime', 'datetimeimmutable' => 'DateTimeImmutable' );
        $t = token_get_all( $code );
        $n = count( $t );
        $sig = function ( $i, $step ) use ( $t, $n ) {
            for ( $j = $i + $step; $j >= 0 && $j < $n; $j += $step ) {
                if ( is_array( $t[ $j ] ) && in_array( $t[ $j ][0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) { continue; }
                return $j;
            }
            return -1;
        };
        $out = array();
        $hits = 0;
        $close = array();
        for ( $i = 0; $i < $n; $i++ ) {
            $tok = $t[ $i ];
            if ( isset( $close[ $i ] ) ) { $out[] = '))'; continue; }
            if ( ! is_array( $tok ) ) { $out[] = $tok; continue; }
            if ( T_EVAL === $tok[0] ) {
                $p = $sig( $i, 1 );
                if ( $p > 0 && '(' === $t[ $p ] ) {
                    $depth = 0;
                    for ( $q = $p; $q < $n; $q++ ) {
                        if ( '(' === $t[ $q ] ) { $depth++; } elseif ( ')' === $t[ $q ] && 0 === --$depth ) { break; }
                    }
                    if ( $q < $n ) {
                        $out[] = 'eval(sfaf_tm_rw(';
                        $close[ $q ] = true;
                        $i = $p;
                        $hits++;
                        continue;
                    }
                }
            }
            // new DateTime( ... ) and new \DateTimeImmutable
            if ( T_NEW === $tok[0] ) {
                $c = $sig( $i, 1 );
                if ( $c > 0 && is_array( $t[ $c ] ) && in_array( $t[ $c ][0], array( T_STRING, T_NAME_FULLY_QUALIFIED ), true ) ) {
                    $name = strtolower( ltrim( $t[ $c ][1], '\\' ) );
                    if ( isset( $cls[ $name ] ) ) {
                        $p = $sig( $c, 1 );
                        if ( $p > 0 && '(' === $t[ $p ] ) {
                            $q = $sig( $p, 1 );
                            $out[] = "sfaf_tm_new('" . $cls[ $name ] . "'" . ( ( $q > 0 && ')' === $t[ $q ] ) ? '' : ',' );
                            $i = $p;
                        } else {
                            $out[] = "sfaf_tm_new('" . $cls[ $name ] . "')";
                            $i = $c;
                        }
                        $hits++;
                        continue;
                    }
                }
            }
            if ( in_array( $tok[0], array( T_STRING, T_NAME_FULLY_QUALIFIED ), true ) ) {
                $name = strtolower( ltrim( $tok[1], '\\' ) );
                if ( in_array( $name, $fns, true ) ) {
                    $prev = $sig( $i, -1 );
                    $next = $sig( $i, 1 );
                    $pt   = $prev >= 0 ? $t[ $prev ] : null;
                    $bad  = is_array( $pt ) && in_array( $pt[0], array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST, T_USE ), true );
                    if ( ! $bad && $next > 0 && '(' === $t[ $next ] ) {
                        $out[] = 'sfaf_tm_' . $name;
                        $hits++;
                        continue;
                    }
                }
            }
            $out[] = $tok[1];
        }
        return array( implode( '', $out ), $hits );
    }
    function sfaf_tm_rw( $code ) { $r = cs_rewrite( '<?php ' . $code ); return substr( $r[0], 6 ); }
    /* Code is rewritten as PHP includes it; a file read as text is the file. */
    class SFAF_TM_Stream {
        public $context;
        private $h;
        private $buf = null;
        private $pos = 0;
        private static function native( $fn ) {
            stream_wrapper_restore( 'file' );
            try { return $fn(); } finally { stream_wrapper_unregister( 'file' ); stream_wrapper_register( 'file', __CLASS__ ); }
        }
        public function stream_open( $path, $mode, $options, &$opened ) {
            if ( ( $options & 128 ) && preg_match( '/\.php$/i', $path ) ) {
                $code = self::native( function () use ( $path ) { return @file_get_contents( $path ); } );
                if ( false === $code ) { return false; }
                list( $this->buf ) = cs_rewrite( $code );
                return true;
            }
            $ctx = $this->context;
            $this->h = self::native( function () use ( $path, $mode, $options, $ctx ) {
                return ( $options & STREAM_REPORT_ERRORS ) ? ( $ctx ? fopen( $path, $mode, false, $ctx ) : fopen( $path, $mode ) ) : ( $ctx ? @fopen( $path, $mode, false, $ctx ) : @fopen( $path, $mode ) );
            } );
            return false !== $this->h;
        }
        public function stream_read( $n ) {
            if ( null !== $this->buf ) { $r = (string) substr( $this->buf, $this->pos, $n ); $this->pos += strlen( $r ); return $r; }
            return fread( $this->h, $n );
        }
        public function stream_write( $d ) { return null !== $this->buf ? 0 : fwrite( $this->h, $d ); }
        public function stream_eof() { return null !== $this->buf ? $this->pos >= strlen( $this->buf ) : feof( $this->h ); }
        public function stream_tell() { return null !== $this->buf ? $this->pos : ftell( $this->h ); }
        public function stream_seek( $o, $w = SEEK_SET ) {
            if ( null === $this->buf ) { return 0 === fseek( $this->h, $o, $w ); }
            $len = strlen( $this->buf );
            $p = SEEK_SET === $w ? $o : ( SEEK_CUR === $w ? $this->pos + $o : $len + $o );
            if ( $p < 0 ) { return false; }
            $this->pos = $p;
            return true;
        }
        public function stream_flush() { return null !== $this->buf ? true : fflush( $this->h ); }
        public function stream_close() { if ( $this->h ) { fclose( $this->h ); } }
        public function stream_lock( $op ) { return null !== $this->buf ? true : flock( $this->h, $op ); }
        public function stream_truncate( $n ) { return null !== $this->buf ? false : ftruncate( $this->h, $n ); }
        public function stream_stat() {
            if ( null !== $this->buf ) { return array( 'size' => strlen( $this->buf ), 7 => strlen( $this->buf ), 'mode' => 0100644, 2 => 0100644 ); }
            return fstat( $this->h );
        }
        public function stream_set_option( $o, $a, $b ) { return false; }
        public function stream_cast( $as ) { return null !== $this->buf ? false : $this->h; }
        public function stream_metadata( $path, $option, $value ) {
            return self::native( function () use ( $path, $option, $value ) {
                switch ( $option ) {
                    case STREAM_META_TOUCH: return empty( $value ) ? touch( $path ) : touch( $path, $value[0], $value[1] );
                    case STREAM_META_OWNER_NAME: case STREAM_META_OWNER: return chown( $path, $value );
                    case STREAM_META_GROUP_NAME: case STREAM_META_GROUP: return chgrp( $path, $value );
                    case STREAM_META_ACCESS: return chmod( $path, $value );
                }
                return false;
            } );
        }
        public function url_stat( $path, $flags ) {
            return self::native( function () use ( $path, $flags ) {
                if ( $flags & STREAM_URL_STAT_QUIET ) { return @( ( $flags & STREAM_URL_STAT_LINK ) ? lstat( $path ) : stat( $path ) ); }
                return ( $flags & STREAM_URL_STAT_LINK ) ? lstat( $path ) : stat( $path );
            } );
        }
        public function unlink( $p ) { return self::native( function () use ( $p ) { return unlink( $p ); } ); }
        public function rename( $a, $b ) { return self::native( function () use ( $a, $b ) { return rename( $a, $b ); } ); }
        public function mkdir( $p, $m, $o ) { return self::native( function () use ( $p, $m, $o ) { return mkdir( $p, $m, (bool) ( $o & STREAM_MKDIR_RECURSIVE ) ); } ); }
        public function rmdir( $p, $o ) { return self::native( function () use ( $p ) { return rmdir( $p ); } ); }
        private $d;
        public function dir_opendir( $p, $o ) { $this->d = self::native( function () use ( $p ) { return opendir( $p ); } ); return false !== $this->d; }
        public function dir_readdir() { return readdir( $this->d ); }
        public function dir_rewinddir() { rewinddir( $this->d ); return true; }
        public function dir_closedir() { closedir( $this->d ); return true; }
    }
    stream_wrapper_unregister( 'file' );
    stream_wrapper_register( 'file', 'SFAF_TM_Stream' );
    /* The script PHP was started on was opened before this wrapper was
       there, so it is run from here, through it, and PHP stops after it. */
    if ( 'cli' === PHP_SAPI && ! defined( 'SFAF_TM_MAIN' ) && getenv( 'SFAF_TM_DAYS' ) !== false && preg_match( '/\.php$/i', (string) $_SERVER['SCRIPT_FILENAME'] ) ) {
        define( 'SFAF_TM_MAIN', 1 );
        include $_SERVER['SCRIPT_FILENAME'];
        exit( 0 );
    }
}
PHP;

/* ---- Running a check under the clock. ----------------------------------- */
function cs_start( $php, $file, $dir, $days, $inidir ) {
    $env = getenv();
    $env['SFAF_TM_DAYS']    = (string) $days;
    $env['PHP_INI_SCAN_DIR'] = $inidir;
    unset( $env['SFAF_CHROME'] );
    $p = proc_open( array( $php, $file ), array( 0 => array( 'file', 'NUL', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'redirect', 1 ) ), $pipes, $dir, $env );
    stream_set_blocking( $pipes[1], false );
    return array( 'p' => $p, 'out' => $pipes[1], 'buf' => '', 'start' => time() );
}

function cs_run_all( $jobs_list, $php, $dir, $inidir, $parallel ) {
    $done = array();
    $run  = array();
    $queue = $jobs_list;
    while ( $queue || $run ) {
        while ( $queue && count( $run ) < $parallel ) {
            $j = array_shift( $queue );
            $run[ $j['key'] ] = cs_start( $php, $j['file'], $dir, $j['days'], $inidir ) + array( 'job' => $j );
        }
        foreach ( $run as $k => &$r ) {
            $r['buf'] .= (string) stream_get_contents( $r['out'] );
            $st = proc_get_status( $r['p'] );
            $late = time() - $r['start'] > 600;
            if ( ! $st['running'] || $late ) {
                if ( $late ) { proc_terminate( $r['p'] ); }
                $r['buf'] .= (string) stream_get_contents( $r['out'] );
                fclose( $r['out'] );
                $code = $late ? 124 : $st['exitcode'];
                proc_close( $r['p'] );
                $done[ $k ] = array( 'code' => $code, 'out' => $r['buf'], 'job' => $r['job'] );
                unset( $run[ $k ] );
            }
        }
        unset( $r );
        usleep( 100000 );
    }
    return $done;
}

function cs_copy( $from, $to ) {
    $skip = array( 'Old Calendar Files', 'Event Documents', 'Event Images', 'handover-export', 'private', 'node_modules' );
    $it = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator( $from, FilesystemIterator::SKIP_DOTS ),
            function ( $f, $k, $it ) use ( $from, $skip ) {
                $rel = str_replace( '\\', '/', substr( $f->getPathname(), strlen( $from ) + 1 ) );
                if ( in_array( $rel, $skip, true ) || '.claude/suite-logs' === $rel ) { return false; }
                if ( $f->isFile() && false === strpos( $rel, '/' ) && preg_match( '/\.(zip|log|xml|txt)$/i', $rel ) && 'readme.txt' !== $rel ) { return false; }
                return true;
            }
        ),
        RecursiveIteratorIterator::SELF_FIRST
    );
    $php_files = array();
    foreach ( $it as $f ) {
        $rel = substr( $f->getPathname(), strlen( $from ) + 1 );
        $dst = $to . '/' . str_replace( '\\', '/', $rel );
        if ( $f->isDir() ) { @mkdir( $dst, 0777, true ); continue; }
        copy( $f->getPathname(), $dst );
        if ( preg_match( '/\.php$/', $rel ) ) { $php_files[] = $dst; }
    }
    return $php_files;
}

function cs_prepare( $root, $work, $clock, $inidir ) {
    @mkdir( $work . '/tree', 0777, true );
    @mkdir( $inidir, 0777, true );
    cs_write_clock( $clock );
    file_put_contents( $inidir . '/clock.ini', 'auto_prepend_file="' . $clock . "\"\n" );
    return count( cs_copy( $root, $work . '/tree' ) );
}

function cs_rmdir( $d ) {
    if ( ! is_dir( $d ) ) { return; }
    $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $d, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
    foreach ( $it as $f ) { $f->isDir() ? @rmdir( $f->getPathname() ) : @unlink( $f->getPathname() ); }
    @rmdir( $d );
}

/* ---- The self-test: a stale fixture is found, a dated-from-today one is not. */
if ( $opt['self-test'] ) {
    @mkdir( $work . '/tree/.claude', 0777, true );
    @mkdir( $inidir, 0777, true );
    cs_write_clock( $clock );
    file_put_contents( $inidir . '/clock.ini', 'auto_prepend_file="' . $clock . "\"\n" );
    $soon = date( 'Y-m-d', strtotime( '+10 days' ) );
    $cases = array(
        'stale'    => "<?php \$d = '$soon'; exit( \$d >= date( 'Y-m-d' ) ? 0 : 1 );",
        'stale-dt' => "<?php \$e = new DateTime( '$soon' ); exit( \$e > new DateTime() ? 0 : 1 );",
        'stale-st' => "<?php exit( strtotime( '$soon' ) > time() ? 0 : 1 );",
        'today'    => "<?php \$d = date( 'Y-m-d', strtotime( '+10 days' ) ); exit( \$d >= date( 'Y-m-d' ) ? 0 : 1 );",
        'today-dt' => "<?php \$e = new DateTime( '+10 days' ); exit( \$e > new DateTime( 'now' ) && \$e > date_create() ? 0 : 1 );",
        'mk'       => "<?php exit( mktime( 0, 0, 0, 1, 1 ) === mktime( 0, 0, 0, 1, 1, (int) date( 'Y' ) ) ? 0 : 1 );",
        'method'   => "<?php class X { function time() { return 5; } } \$x = new X; exit( 5 === \$x->time() ? 0 : 1 );",
        'stale-ev' => "<?php eval( 'function f() { return date( \"Y-m-d\" ); }' ); exit( '$soon' >= f() ? 0 : 1 );",
    );
    $jobs = array();
    $cases['source'] = "<?php exit( false !== strpos( file_get_contents( __FILE__ ), 'date( ' ) && 'x' === trim( file_get_contents( __DIR__ . '/inc.php' ) ) ? 0 : 1 ); // date( ";
    file_put_contents( "$work/tree/.claude/inc.php", "x\n" );
    foreach ( $cases as $k => $src ) {
        file_put_contents( "$work/tree/.claude/$k.php", $src );
        foreach ( array( 0, 30 ) as $days ) {
            $jobs[] = array( 'key' => "$k|$days", 'file' => ".claude/$k.php", 'days' => $days, 'name' => $k );
        }
    }
    $r = cs_run_all( $jobs, PHP_BINARY, $work . '/tree', $inidir, 4 );
    $want = array( 'stale' => array( 0, 1 ), 'stale-dt' => array( 0, 1 ), 'stale-st' => array( 0, 1 ), 'stale-ev' => array( 0, 1 ), 'today' => array( 0, 0 ), 'today-dt' => array( 0, 0 ), 'mk' => array( 0, 0 ), 'method' => array( 0, 0 ), 'source' => array( 0, 0 ) );
    $bad = array();
    foreach ( $want as $k => $w ) {
        $got = array( $r[ "$k|0" ]['code'], $r[ "$k|30" ]['code'] );
        if ( $got !== $w ) { $bad[] = "$k: exit " . json_encode( $got ) . ', wanted ' . json_encode( $w ) . ' ' . trim( $r[ "$k|30" ]['out'] . $r[ "$k|0" ]['out'] ); }
    }
    cs_rmdir( $work );
    if ( $bad ) { echo "SELF-TEST FAILED:\n  - " . implode( "\n  - ", $bad ) . "\n"; exit( 1 ); }
    echo "self-test passed: a fixed date, a fixed DateTime, a fixed strtotime and an eval'd clock read are found 30 days on; dates from today, mktime, a method named time and a file read as text are not.\n";
    exit( 0 );
}

/* ---- The browser checks, one at a time behind the guard. ----------------- */
if ( $opt['browser'] ) {
    $days = (int) ( '' !== $opt['days'] ? $opt['days'] : 1500 );
    preg_match_all( '/^run "([^"]+)" php \.claude\/([A-Za-z0-9._-]+\.php)([^\n]*)$/m', (string) file_get_contents( $root . '/.claude/run-all.sh' ), $m, PREG_SET_ORDER );
    $list = array();
    foreach ( $m as $x ) {
        if ( 0 === strpos( $x[2], 'plant-' ) || ! preg_match( '/chrome\.exe/', (string) @file_get_contents( $root . '/.claude/' . $x[2] ) ) ) { continue; }
        if ( '' !== $opt['only'] && false === strpos( $x[1], $opt['only'] ) ) { continue; }
        $list[] = array( 'label' => $x[1], 'cmd' => 'php .claude/' . $x[2] . rtrim( $x[3] ) );
    }
    echo "The clock shift check, browser checks: which only pass because of today's date\n" . str_repeat( '=', 72 ) . "\n";
    $n = cs_prepare( $root, $work, $clock, $inidir );
    echo count( $list ) . " browser checks, each run $days days ahead, one at a time ($n PHP files copied).\n";
    $tree = $work . '/tree';
    $run1 = function ( $cmd, $d ) use ( $tree, $inidir ) {
        $env = getenv();
        $env['SFAF_TM_DAYS']     = (string) $d;
        $env['PHP_INI_SCAN_DIR'] = $inidir;
        $env['SFAF_CHROME']      = str_replace( '/', '\\', $tree ) . '\\.claude\\chrome-run.cmd';
        $env['CHROME_RUN_LOG']   = str_replace( '/', '\\', $tree ) . '\\chrome-run.log';
        $guard = array( 'powershell.exe', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', '.claude/browser-guard.ps1', '-CeilingMB', '768', '-ReserveMB', '256', '-WaitSeconds', '600', '-Command', $cmd );
        $p = proc_open( $guard, array( 0 => array( 'file', 'NUL', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'redirect', 1 ) ), $pipes, $tree, $env );
        $out = stream_get_contents( $pipes[1] );
        fclose( $pipes[1] );
        return array( proc_close( $p ), (string) $out );
    };
    $stale = array();
    $unjudged = array();
    foreach ( $list as $c ) {
        list( $code, $out ) = $run1( $c['cmd'], $days );
        if ( 0 === $code ) { echo "  pass  {$c['label']}\n"; continue; }
        list( $code0, $out0 ) = $run1( $c['cmd'], 0 );
        $lines = array_values( array_filter( preg_split( '/\R/', trim( $out ) ), function ( $l ) { return preg_match( '/FAIL|fail|wanted|got |Error|error|not /', $l ); } ) );
        if ( 0 === $code0 ) {
            $stale[ $c['label'] ] = substr( implode( ' | ', array_map( 'trim', array_slice( $lines, 0, 3 ) ) ), 0, 300 );
            echo "  STALE {$c['label']}\n";
        } else {
            $unjudged[] = $c['label'] . ' (exit ' . $code0 . ' at 0 days)';
            echo "  ----  {$c['label']}: fails at 0 days too, not judged\n";
        }
    }
    if ( ! $opt['keep'] ) { cs_rmdir( $work ); } else { echo "kept: $work\n"; }
    if ( $unjudged ) { echo "\nNot judged, failing on today's clock in the copy (" . count( $unjudged ) . "):\n  " . implode( "\n  ", $unjudged ) . "\n"; }
    if ( $stale ) {
        echo "\n" . count( $stale ) . " browser check(s) pass today and fail $days days ahead:\n";
        foreach ( $stale as $b => $why ) { echo "  - $b: $why\n"; }
        exit( 1 );
    }
    echo "\nNo browser check depends on today's date.\n";
    exit( $unjudged ? 1 : 0 );
}

/* ---- The checks the suite runs, by run-all.sh's own list. ---------------- */
$skip = array();
preg_match_all( '/^\s+([A-Za-z0-9._|-]+\.php)\) continue/m', (string) file_get_contents( $root . '/.claude/run-all.sh' ), $m );
foreach ( $m[1] as $line ) { foreach ( explode( '|', $line ) as $s ) { $skip[ $s ] = true; } }
$checks = array();
foreach ( glob( $root . '/.claude/*.php' ) as $f ) {
    $b = basename( $f );
    if ( isset( $skip[ $b ] ) || 'clock-shift-check.php' === $b || 0 === strpos( $b, 'plant-' ) ) { continue; }
    if ( preg_match( '/chrome\.exe|SFAF_CHROME/', (string) file_get_contents( $f ) ) ) { continue; }
    if ( '' !== $opt['only'] && false === strpos( $b, $opt['only'] ) ) { continue; }
    $checks[] = $b;
}
/*
 * SET ASIDE, each with its reason, and printed on every run so none is left
 * out quietly. A check set aside here still runs in the suite on today's
 * clock, and still runs here when --only names it. Empty this list, do not
 * grow it: each entry is a fault not yet found.
 */
$set_aside = array(
    'release-31441-test.php' => 'fails now and then 1500 days ahead ("T: the two, in order, and not the first again", 2 of 94) and passes on a rerun; set aside on Mark\'s word for the 3.153.0 release (2026-12-17) while the cause is found; TESTING.md says so at the top',
);
$aside_lines = array();
if ( '' === $opt['only'] ) {
    foreach ( $set_aside as $b => $why ) {
        if ( in_array( $b, $checks, true ) ) {
            $checks = array_values( array_diff( $checks, array( $b ) ) );
            $aside_lines[] = "SET ASIDE $b: $why";
        }
    }
}
$days = array_values( array_filter( array_map( 'intval', explode( ',', '' !== $opt['days'] ? $opt['days'] : '30,400,1500' ) ) ) );

echo "The clock shift check: which checks only pass because of today's date\n" . str_repeat( '=', 72 ) . "\n";
if ( $aside_lines ) { echo implode( "\n", $aside_lines ) . "\n"; }
$hits = cs_prepare( $root, $work, $clock, $inidir );
require $clock; // the rewriter, for nothing else here: the wrapper is set back at once
stream_wrapper_restore( 'file' );
echo count( $checks ) . " checks, each run on today's clock and " . implode( ', ', $days ) . " days ahead ($hits PHP files copied, each rewritten as it is included).\n";

$jobs = array();
foreach ( $checks as $b ) {
    foreach ( array_merge( array( 0 ), $days ) as $d ) {
        $jobs[] = array( 'key' => "$b|$d", 'file' => ".claude/$b", 'days' => $d, 'name' => $b );
    }
}
$r = cs_run_all( $jobs, PHP_BINARY, $work . '/tree', $inidir, max( 1, (int) $opt['jobs'] ) );

$stale = array();
$unjudged = array();
foreach ( $checks as $b ) {
    if ( 0 !== $r[ "$b|0" ]['code'] ) {
        $tail = preg_split( '/\R/', trim( $r[ "$b|0" ]['out'] ) );
        $unjudged[] = "$b (exit " . $r[ "$b|0" ]['code'] . '): ' . substr( (string) end( $tail ), 0, 160 );
        continue;
    }
    foreach ( $days as $d ) {
        if ( 0 !== $r[ "$b|$d" ]['code'] ) {
            $lines = array_values( array_filter( preg_split( '/\R/', trim( $r[ "$b|$d" ]['out'] ) ), function ( $l ) { return preg_match( '/FAIL|fail|wanted|got |Error|error|not /', $l ); } ) );
            $stale[ $b ] = "$d days ahead: " . substr( implode( ' | ', array_slice( $lines, 0, 3 ) ), 0, 300 );
            break;
        }
    }
}
if ( ! $opt['keep'] ) { cs_rmdir( $work ); } else { echo "kept: $work\n"; }

if ( $unjudged ) {
    echo "\nNot judged, failing on today's clock in the copy (" . count( $unjudged ) . "):\n  " . implode( "\n  ", $unjudged ) . "\n";
}
if ( $stale ) {
    echo "\n" . count( $stale ) . " check(s) pass today and fail ahead, so each holds a date that will go stale:\n";
    foreach ( $stale as $b => $why ) { echo "  - $b: $why\n"; }
    echo "Work each date out from today; never move the fixed date further on.\n";
    exit( 1 );
}
echo "\nNo check depends on today's date.\n";
exit( $unjudged ? 1 : 0 );
