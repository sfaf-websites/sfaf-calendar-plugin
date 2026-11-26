<?php
/**
 * DELETED EVENTS (3.146.0): who deleted them, when, sixty days, and Restore.
 *
 * Deleting an event in caladmin has always been wp_trash_post(): nothing is
 * gone until WordPress empties its trash. This class adds the three things the
 * Deleted tab on the Events page needs.
 *
 * WHO AND WHEN, AT THE MOMENT OF DELETION. One hook, trashed_post, so every
 * path that deletes an event records it: the editor's Delete, a date taken off
 * a schedule, a series deleted with its upcoming events. The person is
 * whoever is signed in; nobody (a scheduled job) is stored as 0 and shown as
 * not recorded, like an event deleted before 3.146.0.
 *
 * SIXTY DAYS FOR CALENDAR EVENTS, THE SITE'S OWN PERIOD FOR EVERYTHING ELSE.
 * WordPress's daily wp_scheduled_delete empties anything in the trash longer
 * than EMPTY_TRASH_DAYS (30 unless the site says otherwise). While that job
 * runs, hold() refuses it a calendar event deleted less than sixty days ago;
 * every other post type is untouched. purge() runs after it and deletes the
 * calendar events past sixty days, which also covers a site whose own period
 * is longer than sixty.
 *
 * REJECTED SUBMISSIONS ARE NOT LISTED HERE. Reject trashes the submission and
 * marks it (SFAF_Uploads::META_REJECTED); Pending's Rejected and dismissed tab
 * is where those are, with their own Delete permanently.
 *
 * RESTORE BRINGS IT BACK AS A DRAFT, for review before anybody publishes it.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SFAF_Deleted {

    /** Who deleted the event: a user id, 0 for nobody signed in. */
    const BY_META = '_uc_deleted_by';

    /** When, as current_time( 'mysql' ). */
    const AT_META = '_uc_deleted_at';

    /** How long a deleted calendar event is kept. */
    const KEEP_DAYS = 60;

    /** True only while WordPress's own trash emptying runs. */
    private static $emptying = false;

    public static function register() {
        add_action( 'trashed_post', array( __CLASS__, 'record' ), 10, 1 );
        add_action( 'untrashed_post', array( __CLASS__, 'forget' ), 10, 1 );
        add_action( 'wp_scheduled_delete', array( __CLASS__, 'begin_emptying' ), 1 );
        add_action( 'wp_scheduled_delete', array( __CLASS__, 'purge' ), 20 );
        add_filter( 'pre_delete_post', array( __CLASS__, 'hold' ), 10, 3 );
    }

    /** Is this a deleted calendar event the Deleted tab lists? */
    public static function is_listed( $post ) {
        $post = is_object( $post ) ? $post : get_post( (int) $post );
        return $post && 'uc_event' === $post->post_type && 'trash' === $post->post_status
            && '' === (string) get_post_meta( (int) $post->ID, SFAF_Uploads::META_REJECTED, true );
    }

    /** trashed_post: who and when. */
    public static function record( $post_id ) {
        $post_id = (int) $post_id;
        if ( 'uc_event' !== get_post_type( $post_id ) ) {
            return;
        }
        update_post_meta( $post_id, self::BY_META, (int) get_current_user_id() );
        update_post_meta( $post_id, self::AT_META, current_time( 'mysql' ) );
    }

    /** untrashed_post: an event that is back is no longer deleted by anybody. */
    public static function forget( $post_id ) {
        $post_id = (int) $post_id;
        if ( 'uc_event' !== get_post_type( $post_id ) ) {
            return;
        }
        delete_post_meta( $post_id, self::BY_META );
        delete_post_meta( $post_id, self::AT_META );
    }

    /** When it went into the trash, as a Unix time, or 0. */
    public static function trashed_at( $post_id ) {
        $t = (int) get_post_meta( (int) $post_id, '_wp_trash_meta_time', true );
        if ( $t > 0 ) {
            return $t;
        }
        $at = (string) get_post_meta( (int) $post_id, self::AT_META, true );
        return '' !== $at ? (int) sfaf_local_timestamp( $at ) : 0;
    }

    /** Who deleted it, as the list says it. */
    public static function deleted_by( $post_id ) {
        $raw = get_post_meta( (int) $post_id, self::BY_META, true );
        if ( '' === (string) $raw || (int) $raw <= 0 ) {
            return 'Not recorded';
        }
        $u = get_userdata( (int) $raw );
        return $u ? (string) $u->display_name : 'A former user';
    }

    /** When it was deleted, as the list says it, or ''. */
    public static function deleted_when( $post_id ) {
        $at = (string) get_post_meta( (int) $post_id, self::AT_META, true );
        if ( '' !== $at ) {
            return sfaf_ap_datetime( $at );
        }
        $t = self::trashed_at( $post_id );
        return $t ? sfaf_ap_datetime( $t ) : '';
    }

    /** The date it will be removed for good, or ''. */
    public static function removed_on( $post_id ) {
        $t = self::trashed_at( $post_id );
        return $t ? sfaf_ap_date( wp_date( 'Y-m-d', $t + self::KEEP_DAYS * DAY_IN_SECONDS ) ) : '';
    }

    /**
     * The deleted events, most recently deleted first.
     *
     * @return array{ids:int[],total:int,pages:int}
     */
    public static function listing( $paged = 1, $per_page = 25 ) {
        $q = new WP_Query( array(
            'post_type'              => 'uc_event',
            'post_status'            => 'trash',
            'posts_per_page'         => (int) $per_page,
            'paged'                  => max( 1, (int) $paged ),
            'orderby'                => 'modified',
            'order'                  => 'DESC',
            'fields'                 => 'ids',
            'update_post_term_cache' => false,
            'meta_query'             => array( array( 'key' => SFAF_Uploads::META_REJECTED, 'compare' => 'NOT EXISTS' ) ),
        ) );
        $ids = array();
        foreach ( (array) $q->posts as $p ) {
            $id = (int) ( is_object( $p ) ? $p->ID : $p );
            if ( self::is_listed( $id ) ) {
                $ids[] = $id;
            }
        }
        return array( 'ids' => $ids, 'total' => (int) $q->found_posts, 'pages' => (int) $q->max_num_pages );
    }

    /**
     * Back from the trash as a draft. The caller has asked the gate.
     *
     * @return bool
     */
    public static function restore( $post_id ) {
        $post_id = (int) $post_id;
        if ( ! self::is_listed( $post_id ) ) {
            return false;
        }
        wp_untrash_post( $post_id );
        if ( 'trash' === get_post_status( $post_id ) ) {
            return false;
        }
        if ( 'draft' !== get_post_status( $post_id ) ) {
            wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
        }
        return 'draft' === get_post_status( $post_id );
    }

    /** wp_scheduled_delete, before WordPress's own job (priority 10). */
    public static function begin_emptying() {
        self::$emptying = true;
    }

    /**
     * pre_delete_post: while the trash is being emptied, a calendar event
     * deleted less than sixty days ago stays. Any other deletion goes ahead.
     */
    public static function hold( $check, $post, $force_delete = false ) {
        if ( ! self::$emptying || null !== $check || ! $post || 'uc_event' !== $post->post_type || 'trash' !== $post->post_status ) {
            return $check;
        }
        $t = self::trashed_at( $post->ID );
        if ( $t > 0 && $t > time() - self::KEEP_DAYS * DAY_IN_SECONDS ) {
            return false;
        }
        return $check;
    }

    /**
     * wp_scheduled_delete, after WordPress's own job: calendar events past
     * sixty days go, whatever the site's own period is.
     *
     * @return int[] What was deleted.
     */
    public static function purge() {
        self::$emptying = false;
        $q = new WP_Query( array(
            'post_type'              => 'uc_event',
            'post_status'            => 'trash',
            'posts_per_page'         => 200,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
            'meta_query'             => array( array(
                'key'     => '_wp_trash_meta_time',
                'value'   => time() - self::KEEP_DAYS * DAY_IN_SECONDS,
                'compare' => '<',
                'type'    => 'NUMERIC',
            ) ),
        ) );
        $gone = array();
        foreach ( (array) $q->posts as $p ) {
            $id = (int) ( is_object( $p ) ? $p->ID : $p );
            $t  = self::trashed_at( $id );
            if ( 'trash' === get_post_status( $id ) && $t > 0 && $t <= time() - self::KEEP_DAYS * DAY_IN_SECONDS ) {
                wp_delete_post( $id, true );
                $gone[] = $id;
            }
        }
        return $gone;
    }
}
