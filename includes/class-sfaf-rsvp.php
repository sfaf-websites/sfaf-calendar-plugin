<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class SFAF_RSVP {

    public function register() {
        add_action( 'wp_ajax_uc_submit_rsvp', array( $this, 'ajax_submit_rsvp' ) );
        add_action( 'wp_ajax_nopriv_uc_submit_rsvp', array( $this, 'ajax_submit_rsvp' ) );
        /*
         * NO uc_subscribe_reminder ENDPOINT. It was the "Get Reminders" dialog
         * on the event page, and it went in 3.53.0 with the row it wrote.
         *
         * It inserted into THIS table, at status 'subscribed', against a single
         * event id, for somebody who held no place. That put them on the
         * morning-of reminder list, on the announcement list, and into every
         * query that asked who was registered; and the copy they received then
         * had to branch on the difference to stop telling them they had
         * released a place they never held. What the button was always meant to
         * offer is knowing when a series gains new dates, which is a different
         * subject with a different lifetime and now has its own table. See
         * SFAF_Follow.
         */

        /*
         * NO uc_export_rsvps ENDPOINT. It was the download link on the
         * WordPress RSVP screen, which went in 3.27.0, and it is removed with
         * it rather than left registered.
         *
         * That is not tidiness. It was gated on edit_posts, so any Author on
         * the site could fetch every registration ever taken as a CSV by
         * calling admin-ajax directly, and once the screen it belonged to was
         * gone nothing would ever have made anybody look at it again. The
         * export in /caladmin is the one that remains: SFAF_Portal::
         * export_rsvps_csv(), gated on can_view_all and on a nonce.
         */

        // Route a confirmed RSVP to email / (mocked) integrations.
        add_action( 'uc_rsvp_submitted', array( $this, 'route_submission' ), 10, 2 );

        // Keep the attendance record readable after its event is deleted.
        add_action( 'before_delete_post', array( __CLASS__, 'snapshot_event_title' ) );
    }

    /**
     * ATTENDANCE RECORDS OUTLIVE THE EVENT, ON PURPOSE.
     *
     * Deleting an event is a decision about what appears on the calendar. It
     * is not a decision to forget that thirty people came, and for a public
     * health nonprofit that history is worth something: who attended what, how
     * full a group ran, whether a series was working. Those rows are also the
     * only evidence that a person ever registered, which matters if they ever
     * ask.
     *
     * So the rows stay. What was wrong was not that they survived, but that
     * they survived UNREADABLE: the RSVP list joins on the post, and with the
     * post gone the Event column rendered blank. A blank cell is not history,
     * it is a bug that looks like a bug.
     *
     * The title is therefore copied onto the rows at the moment the event is
     * deleted, which is the last moment it can be known. Rows orphaned before
     * 2.12.0 have no snapshot to recover, and render as "Deleted event (#id)"
     * rather than as nothing.
     *
     * The reminder ledger gets the same treatment for the same reason: it is
     * the record of what was actually sent to whom.
     */
    public static function snapshot_event_title( $post_id ) {
        global $wpdb;

        $post = get_post( $post_id );
        if ( ! $post || 'uc_event' !== $post->post_type ) {
            return;
        }
        $title = $post->post_title !== '' ? $post->post_title : '(untitled event)';

        $wpdb->update(
            $wpdb->prefix . 'uc_rsvps',
            array( 'event_title' => $title ),
            array( 'event_id' => (int) $post_id ),
            array( '%s' ),
            array( '%d' )
        );

        $wpdb->update(
            $wpdb->prefix . 'uc_reminder_log',
            array( 'event_title' => $title ),
            array( 'event_id' => (int) $post_id ),
            array( '%s' ),
            array( '%d' )
        );
    }

    /**
     * The name to show for a row whose event may or may not still exist.
     *
     * @param object $row A uc_rsvps or uc_reminder_log row, optionally with a
     *                    joined event_title from the posts table.
     * @return string
     */
    public static function event_label( $row ) {
        // The live post title, when the join found one.
        if ( ! empty( $row->post_title ) ) {
            return (string) $row->post_title;
        }
        $live = isset( $row->event_id ) ? get_the_title( $row->event_id ) : '';
        if ( $live ) {
            return $live;
        }
        // The snapshot taken when the event was deleted.
        if ( ! empty( $row->event_title ) ) {
            return $row->event_title . ' (deleted)';
        }
        return sprintf( 'Deleted event (#%d)', isset( $row->event_id ) ? (int) $row->event_id : 0 );
    }

    /**
     * Submit RSVP via AJAX
     */
    public function ajax_submit_rsvp() {
        check_ajax_referer( 'uc_nonce', 'nonce' );

        $result = $this->submit( array(
            'event_id'   => isset( $_POST['event_id'] ) ? intval( $_POST['event_id'] ) : 0,
            'first_name' => isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '',
            'last_name'  => isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '',
            'email'      => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
            'phone'      => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
            // Present and truthy only when the box was actually ticked. An
            // absent field is a "no", which is the safe reading and the one an
            // unchecked checkbox actually produces.
            'optin'      => ! empty( $_POST['optin'] ),
            // A team's Mailchimp boxes (3.124.0), as connection ids. submit()
            // keeps only the ones this event offers.
            'lists'      => isset( $_POST['lists'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['lists'] ) ) : '',
            // How they said they would attend. Only a hybrid event asks, and
            // submit() validates this against that event's own list rather
            // than trusting it. See the capacity block there.
            'format'     => isset( $_POST['format'] ) ? sanitize_key( wp_unslash( $_POST['format'] ) ) : '',
            // The tick under the email field (3.102.0): registering with none.
            'no_email'   => ! empty( $_POST['no_email'] ),
            // Answers to the event's questions (3.106.2), as JSON from the
            // form: question id => option ids, and question id => option id =>
            // additional info. submit() checks them against the event.
            'answers'      => isset( $_POST['answers'] ) ? json_decode( wp_unslash( (string) $_POST['answers'] ), true ) : array(),
            'answers_more' => isset( $_POST['answers_more'] ) ? json_decode( wp_unslash( (string) $_POST['answers_more'] ), true ) : array(),
            // The agreement dialog's tick (3.110.0): '1' only from Confirm RSVP.
            'agreed'       => isset( $_POST['agreed'] ) && '1' === (string) wp_unslash( $_POST['agreed'] ),
            // Text, WhatsApp or Neither, under the phone (3.130.0). submit()
            // keeps only a channel the form offered, with a number.
            'text_channel' => isset( $_POST['text_channel'] ) ? sanitize_key( wp_unslash( $_POST['text_channel'] ) ) : '',
            // The form's English | Español toggle (3.113.6); submit() keeps only en or es.
            'lang'         => isset( $_POST['lang'] ) ? sanitize_key( wp_unslash( $_POST['lang'] ) ) : '',
        ) );

        wp_send_json( $result );
    }

    /**
     * The one display name, built from the pair.
     *
     * Everything that wants a person as a single string asks this: the staff
     * summary's table, the alert's Name row, the dashboard activity line, the
     * opt-in record. Nothing rebuilds "first space last" for itself, so the
     * greeting, the list and the export cannot disagree about what somebody is
     * called.
     *
     * A LAST NAME IS ALLOWED TO BE MISSING and produces the first name alone,
     * with no trailing space. The `name` column is the fallback, which is what
     * a row written before the pair existed, or by anything outside submit(),
     * will have.
     *
     * @param object|array $row A uc_rsvps row.
     * @return string
     */
    public static function display_name( $row ) {
        $row   = (object) $row;
        $first = isset( $row->first_name ) ? trim( (string) $row->first_name ) : '';
        $last  = isset( $row->last_name ) ? trim( (string) $row->last_name ) : '';
        $both  = trim( $first . ' ' . $last );
        if ( '' !== $both ) {
            return $both;
        }
        return isset( $row->name ) ? trim( (string) $row->name ) : '';
    }

    /**
     * A plain US ten-digit number, punctuated. Anything else, untouched.
     *
     * FORMATTED ON SAVE, NOT AS THEY TYPE, and that is the decision rather than
     * an implementation detail. A number cannot be recognised until it is
     * finished: "+44 20" and "(202) " begin identically as far as the third
     * keystroke, so an as-you-type formatter has to guess at every character
     * and then take its guess back. It also has to put the caret somewhere
     * after rewriting the value, which is where that pattern goes wrong on
     * phones and with a screen reader. Formatting once, server side, when the
     * value is complete, means the visitor types whatever they type and nothing
     * moves under them. It also covers every path into the table rather than
     * only the one that runs this script.
     *
     * NOTHING IS EVER REJECTED. This returns the original string unchanged
     * whenever it is not certain, which is every international number, every
     * country code (a leading 1 included), every extension, and anything with a
     * letter in it. A phone field somebody cannot complete is worse than an
     * unformatted number, and this function has no failure mode that empties or
     * refuses the value.
     *
     * @param string $raw What they typed.
     * @return string
     */
    public static function format_phone( $raw ) {
        $raw = trim( (string) $raw );
        if ( '' === $raw ) {
            return '';
        }

        // Anything that is not a digit or one of the four separators Americans
        // write a local number with means this is not a plain ten-digit number:
        // a +, an x, "ext", a letter, a slash. Left exactly as entered.
        if ( preg_match( '/[^0-9 ().\-]/', $raw ) ) {
            return $raw;
        }

        $digits = preg_replace( '/\D/', '', $raw );
        if ( 10 !== strlen( $digits ) ) {
            // Nine digits is a typo we do not correct, eleven is a country code
            // in front of one, and both are kept as typed.
            return $raw;
        }

        return sprintf( '(%s) %s-%s',
            substr( $digits, 0, 3 ),
            substr( $digits, 3, 3 ),
            substr( $digits, 6 )
        );
    }

    /**
     * Submit an RSVP
     */
    public function submit( $data ) {
        global $wpdb;
        $table = $wpdb->prefix . 'uc_rsvps';

        /*
         * FIRST NAME AND EMAIL. A LAST NAME ONLY WHEN THE EVENT ASKS (3.149.0).
         *
         * The field is optional on the form unless the event ticks Last name
         * required, so it is optional here on the same terms: a check that
         * quietly required it would turn "optional" into an error message
         * somebody cannot get past. sfaf_last_name_required() is the one rule.
         */
        $data['first_name'] = isset( $data['first_name'] ) ? trim( (string) $data['first_name'] ) : '';
        $data['last_name']  = isset( $data['last_name'] ) ? trim( (string) $data['last_name'] ) : '';

        /*
         * WITHOUT AN EMAIL, WHEN THE PERSON SAYS SO (3.102.0). The tick is the
         * only way past the email check, and what it saves is an empty address,
         * never whatever was left in the field: the form clears it, and so does
         * this, so a half-typed address cannot be stored as though it worked.
         */
        $data['no_email'] = ! empty( $data['no_email'] );
        if ( $data['no_email'] ) {
            $data['email'] = '';
        }

        /*
         * THE LANGUAGE PICKED ON THE FORM (3.113.6), stored with the row so every
         * message to this person speaks it. '' when the form sent none, which is
         * a page loaded before 3.113.6: the row then follows the event, as every
         * row before it does. Whatever is refused here is said in it too.
         */
        $data['lang'] = ( isset( $data['lang'] ) && in_array( $data['lang'], array( 'en', 'es' ), true ) ) ? $data['lang'] : '';
        $say          = '' !== $data['lang'] ? $data['lang'] : ( empty( $data['event_id'] ) ? 'en' : sfaf_event_language( (int) $data['event_id'] ) );

        if ( empty( $data['event_id'] ) || '' === $data['first_name'] || ( ! $data['no_email'] && empty( $data['email'] ) ) ) {
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_required', $say ) );
        }
        if ( '' === $data['last_name'] && sfaf_last_name_required( (int) $data['event_id'] ) ) {
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_need_last', $say ) );
        }

        if ( ! $data['no_email'] && ! is_email( $data['email'] ) ) {
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_email', $say ) );
        }

        // Make sure this is a real, published event before accepting an RSVP.
        $event = get_post( $data['event_id'] );
        if ( ! $event || $event->post_type !== 'uc_event' || $event->post_status !== 'publish' ) {
            /*
             * NOT PUBLISHED YET (3.134.0). Staff can open a draft, pending or
             * scheduled event's page, a private one by its link, and its form
             * said the event could not be found. They are told why; anybody
             * else is told nothing about an event they cannot see.
             */
            if ( $event && 'uc_event' === $event->post_type && class_exists( 'SFAF_Preview' ) && SFAF_Preview::can_preview( $event ) ) {
                return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_not_live', $say ) );
            }
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_no_event', $say ) );
        }

        /*
         * A CANCELLED EVENT TAKES NO NEW REGISTRATIONS.
         *
         * Checked at the write and not only by hiding the form. A cancelled
         * event set to STAY is still on the public calendar by design, so its
         * page is reachable, and a form removed from a template is not a
         * refusal: an open tab from before the cancellation still posts, and so
         * does anybody constructing the request. Defect one in PROJECT.md §5
         * was a screen that relied on not being linked to.
         *
         * It says what happened rather than "not available", because the person
         * reading it very likely came from a link they were sent and needs to
         * know the event is off rather than that the button is broken.
         */
        if ( SFAF_Cancellation::is_cancelled( $data['event_id'] ) ) {
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_cancelled', $say ) );
        }

        // AN ENDED EVENT TAKES NO REGISTRATIONS (3.134.0), whatever the form
        // sends: a page left open from before the end still posts.
        if ( sfaf_event_has_ended( $data['event_id'] ) ) {
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_ended', $say ) );
        }

        // Don't accept RSVPs for events that don't have RSVP enabled, or that
        // take their registrations on another site (3.110.1).
        if ( get_post_meta( $data['event_id'], '_uc_rsvp_enabled', true ) !== '1' || ( class_exists( 'SFAF_Register_Elsewhere' ) && SFAF_Register_Elsewhere::is_on( $data['event_id'] ) ) ) {
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_closed', $say ) );
        }

        // Check for duplicate. Only by address: two people who both registered
        // without one are two people, and an empty string would match them all.
        $existing = ( '' === $data['email'] ) ? 0 : $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE event_id = %d AND email = %s AND status = 'confirmed'",
            $data['event_id'],
            $data['email']
        ) );

        if ( $existing > 0 ) {
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_already', $say ) );
        }

        /*
         * WHICH FORMAT THIS PERSON IS IN, AND THE CAPACITY THAT BELONGS TO IT.
         *
         * A HYBRID EVENT ASKS AND EVERYTHING ELSE DOES NOT. So the answer is
         * taken from the post only when the event actually has two formats, and
         * it is validated against the event's own list rather than trusted: a
         * posted "online" on an in-person event would otherwise count against a
         * capacity that event has never set, which is a limit of zero, which is
         * unlimited. Anything unrecognised falls back to the first format the
         * event offers, so a form posted without the field still registers
         * somebody rather than failing silently.
         *
         * A NON-HYBRID EVENT STORES '', which is what every existing row holds
         * and what the counters expect. See the `format` column's note in
         * sfaf-calendar.php.
         */
        $formats = sfaf_event_formats( $data['event_id'] );
        $hybrid  = SFAF_Online::is_hybrid( $data['event_id'] );
        $format  = '';
        if ( $hybrid ) {
            $asked  = isset( $data['format'] ) ? (string) $data['format'] : '';
            $format = in_array( $asked, $formats, true ) ? $asked : $formats[0];
        }
        $data['format'] = $format;

        /*
         * JOINING ONLINE NEEDS AN ADDRESS (3.102.0). The meeting link is sent by
         * email and nowhere else, so somebody with none could register and never
         * be able to join. The form does not offer the tick in that case; this is
         * the refusal, because a form is not a refusal.
         */
        $attending = $hybrid ? $format : ( isset( $formats[0] ) ? (string) $formats[0] : '' );
        // Email required to register (3.106.0). The online case keeps its own
        // sentence below.
        if ( $data['no_email'] && SFAF_Online::MODE_ONLINE !== $attending && sfaf_email_required( $data['event_id'], $format ) ) {
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_needs_email', $say ) );
        }
        if ( $data['no_email'] && SFAF_Online::MODE_ONLINE === $attending ) {
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'f_online_email', $say ) );
        }

        /*
         * CAPACITY IS PER FORMAT, AND "THE EVENT IS FULL" IS A DIFFERENT
         * QUESTION. Somebody picking a full format on an event whose other
         * format has room is told about the format, not about the event: the
         * form can still take them, and turning them away would refuse a
         * registration the event wanted.
         */
        /*
         * THE QUESTIONS, CHECKED HERE WHATEVER THE FORM DID (3.106.2): a
         * required question unanswered is refused, an option that is not the
         * question's is ignored, and an in-person question is asked only of
         * somebody attending in person. Before the full check, so somebody
         * joining a waitlist answers too.
         */
        $checked = SFAF_Questions::clean( $data['event_id'], $attending, $data['answers'] ?? array(), $data['answers_more'] ?? array(), $say );
        if ( isset( $checked['error'] ) ) {
            return array( 'success' => false, 'message' => $checked['error'] );
        }

        /*
         * THE AGREEMENT (3.110.0). An event that asks is refused a registration
         * that did not agree, on the server, whatever the form did; a waitlist
         * join is a registration here. When it did agree, the row says when.
         */
        if ( class_exists( 'SFAF_Agreement' ) && SFAF_Agreement::is_on( $data['event_id'] ) ) {
            if ( empty( $data['agreed'] ) ) {
                return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_agree', $say ) );
            }
            $data['agreed_at'] = current_time( 'mysql' );
        } else {
            $data['agreed_at'] = '';
        }

        $data['phone'] = self::format_phone( $data['phone'] ?? '' );
        $data['name']  = trim( $data['first_name'] . ' ' . $data['last_name'] );
        // Text or WhatsApp means nothing without a number (3.130.0). The old
        // "Text me about this event" is no longer on the form.
        // Text or WhatsApp picked needs a number Twilio can use: a US one, or
        // one written with + and a country code (3.131.0).
        if ( class_exists( 'SFAF_Texts' ) && SFAF_Texts::needs_number( isset( $data['text_channel'] ) ? $data['text_channel'] : '', $data['phone'] ) ) {
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_need_phone', $say ) );
        }
        $data['text_channel'] = class_exists( 'SFAF_Texts' ) ? SFAF_Texts::clean_channel( isset( $data['text_channel'] ) ? $data['text_channel'] : '', $data['phone'] ) : '';
        /*
         * THE SIGN-UP BOXES (3.124.0), kept as one string on the row: the SFAF
         * one, and a team's for each connection this event offers. A waitlist
         * join keeps them until its place is confirmed; a registration records
         * them below. Without an email there is nobody to sign up.
         */
        $data['lists'] = ( '' === $data['email'] ) ? '' : SFAF_Optins::ticks_string(
            ! empty( $data['optin'] ),
            class_exists( 'SFAF_Mailchimp' ) ? SFAF_Mailchimp::allowed_lists( $data['event_id'], isset( $data['lists'] ) ? $data['lists'] : '' ) : array()
        );

        if ( sfaf_format_full( $data['event_id'], $hybrid ? $format : '' ) ) {
            /*
             * FULL IS THE WAITLIST NOW (3.106.0), for the format this person
             * picked. Everything a registration checks has been checked above.
             */
            if ( SFAF_Waitlist::applies( $data['event_id'], $hybrid ? $format : '' ) ) {
                $joined = SFAF_Waitlist::join( $data );
                if ( ! empty( $joined['success'] ) && ! empty( $joined['rsvp_id'] ) ) {
                    SFAF_Questions::store( (int) $joined['rsvp_id'], $data['event_id'], $checked['rows'] );
                }
                return $joined;
            }
            if ( $hybrid && ! sfaf_event_full( $data['event_id'] ) ) {
                $other = SFAF_Messages::label( ( SFAF_Online::MODE_ONLINE === $format ) ? 'e_in_person' : 'e_online', $say );
                return array(
                    'success' => false,
                    'message' => sprintf( SFAF_Messages::label( 'e_option_full', $say ), $other ),
                );
            }
            return array( 'success' => false, 'message' => SFAF_Messages::label( 'e_full', $say ) );
        }

        // Insert RSVP.
        //
        // THE TOKEN IS WRITTEN HERE, WITH THE ROW, because the confirmation
        // email carries the cancel link and goes out in the next few lines. It
        // is 128 random bits from SFAF_Reminders::new_token(), the same
        // generator the reminder ledger uses, and it is the only credential the
        // cancel page accepts: no account, no session, nothing derived from the
        // address.
        // The phone is punctuated and the single name string derived above,
        // once, before the full check, so a waitlist row gets them too
        // (3.106.0). See format_phone() for why this is on save.

        $token    = SFAF_Reminders::new_token();
        $inserted = $wpdb->insert( $table, array(
            'event_id'   => $data['event_id'],
            'name'       => $data['name'],
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'      => $data['email'],
            'phone'      => $data['phone'],
            'status'     => 'confirmed',
            'token'      => $token,
            'created_at' => current_time( 'mysql' ),
            // '' on every event that never asked. See the column's note.
            'format'     => $data['format'],
            // Schema 13 (3.110.0): when they agreed.
            'agreed_at'   => '' !== $data['agreed_at'] ? $data['agreed_at'] : null,
            // Schema 15 (3.113.6): the form's language, '' for a form without the toggle.
            'lang'        => $data['lang'],
            // Schema 17 (3.124.0): the sign-up boxes ticked.
            'lists'       => $data['lists'],
            // Schema 18 (3.130.0): Text, WhatsApp, or '' for Neither.
            'text_channel' => $data['text_channel'],
        ), array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ) );

        if ( $inserted ) {
            /*
             * THE COUNT CACHE IS NOW WRONG, AND SOMETHING IS ABOUT TO READ IT.
             *
             * sfaf_get_rsvp_count() memoizes for the request, and the capacity
             * check thirty lines above is a read: on any event WITH a capacity
             * it stored the pre-insert number. The registration alert then
             * built its "0 of 12 places taken" from that copy, and so did the
             * count handed back to the capacity bar on the card. The row that
             * was just written was the one missing from both.
             *
             * Same fault, same remedy, as the cancellation path: forget the
             * cached number the moment the number moves. Everything after this
             * line counts the row that was just inserted.
             */
            sfaf_clear_rsvp_count_cache( $data['event_id'] );

            // The token travels with the data so the routed emails can build a
            // cancel link without a second query for the row just written.
            $data['token']   = $token;
            $data['rsvp_id'] = (int) $wpdb->insert_id;

            // The sign-up boxes, if any were ticked. Recorded separately from
            // the RSVP on purpose: they are different consents, and the RSVP
            // row must never be the evidence for a mailing list. A team's is
            // queued for Mailchimp, which the form does not wait for (3.124.0).
            SFAF_Optins::record_ticks( $data, $data['lists'] );

            // The answers, before the alert that names them goes out.
            SFAF_Questions::store( $data['rsvp_id'], $data['event_id'], $checked['rows'] );

            // Fire action for integrations (email, Google Sheets, Pardot, etc.)
            //
            // $data CARRIES first_name AND last_name SEPARATELY, which is what
            // the Salesforce admin was asked for and what a Pardot prospect
            // record wants. A payload built from this hook takes the two fields
            // as they were typed rather than splitting a combined string on a
            // space, which is the operation that turns "Ana Maria Ruiz" into a
            // wrong surname.
            do_action( 'uc_rsvp_submitted', $wpdb->insert_id, $data );

            return array(
                'success'    => true,
                'message'    => SFAF_Messages::label( 'f_registered', $say ) . ' ' . SFAF_Messages::label( 'f_see_you', $say ),
                // FIRST NAME ONLY for the greeting on screen, matching the
                // confirmation email's "You are registered, Mark."
                'first_name' => $data['first_name'],
                // No address, so no confirmation: the screen does not say to
                // look for one.
                'no_email'   => ( '' === $data['email'] ),
                // No count (3.111.0): a public response never says how many have registered.
                // The same two add-to-calendar destinations the confirmation
                // email carries, built by the same two helpers, so the modal
                // and the email cannot offer different links. Either can be an
                // empty string for an event with no usable start time, and the
                // modal draws only what it is given.
                'gcal'       => sfaf_google_calendar_url( $data['event_id'] ),
                'ics'        => sfaf_ics_url( $data['event_id'] ),
                // How they will also hear from us (3.131.0): the channel kept
                // and the number as stored, for the screen to say back.
                'text_channel' => $data['text_channel'],
                'text_phone'   => '' !== $data['text_channel'] ? $data['phone'] : '',
            );
        }

        return array( 'success' => false, 'message' => SFAF_Messages::label( 'f_went_wrong', $say ) );
    }

    /**
     * ADD ATTENDEE (3.148.0): somebody added at the door, from the RSVP page.
     *
     * Registered, checked in at once and marked walk_in (schema 21). Capacity
     * and the waitlist are not consulted: it adds one more. Nothing is sent:
     * uc_rsvp_submitted is not fired, so no confirmation by email, text or
     * WhatsApp and no notification. A first and a last name are required; an
     * email, a phone and the event's questions are optional. Text or WhatsApp
     * needs a number Twilio can use and the consent tick.
     *
     * The caller has asked the event gate.
     *
     * @param int   $event_id
     * @param array $data first_name, last_name, email, phone, text_channel,
     *                    consent, answers, answers_more
     * @return array{success:bool,message?:string,rsvp_id?:int}
     */
    public static function add_walk_in( $event_id, $data ) {
        global $wpdb;
        $table    = $wpdb->prefix . 'uc_rsvps';
        $event_id = (int) $event_id;
        $event    = get_post( $event_id );
        if ( ! $event || 'uc_event' !== $event->post_type ) {
            return array( 'success' => false, 'message' => 'That event no longer exists.' );
        }

        $first = trim( sanitize_text_field( (string) ( $data['first_name'] ?? '' ) ) );
        $last  = trim( sanitize_text_field( (string) ( $data['last_name'] ?? '' ) ) );
        $email = trim( sanitize_email( (string) ( $data['email'] ?? '' ) ) );
        if ( '' === $first || '' === $last ) {
            return array( 'success' => false, 'message' => 'Enter a first name and a last name.' );
        }
        if ( '' !== $email && ! is_email( $email ) ) {
            return array( 'success' => false, 'message' => 'Check the email address, or leave it empty.' );
        }
        if ( '' !== $email ) {
            $already = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE event_id = %d AND email = %s AND status = 'confirmed'",
                $event_id,
                $email
            ) );
            if ( $already > 0 ) {
                return array( 'success' => false, 'message' => 'Somebody with that email address is already registered. Check them in from the list.' );
            }
        }

        $phone   = self::format_phone( (string) ( $data['phone'] ?? '' ) );
        $channel = (string) ( $data['text_channel'] ?? '' );
        $offered = class_exists( 'SFAF_Texts' ) ? SFAF_Texts::form_channels() : array();
        if ( ! in_array( $channel, $offered, true ) ) {
            $channel = '';
        }
        if ( '' !== $channel ) {
            if ( '' === SFAF_Texts::e164( $phone ) ) {
                return array( 'success' => false, 'message' => 'Enter a phone number for updates by text or WhatsApp.' );
            }
            if ( empty( $data['consent'] ) ) {
                return array( 'success' => false, 'message' => 'Tick the box under Text or WhatsApp, or choose No updates.' );
            }
        }

        $format  = SFAF_Online::is_hybrid( $event_id ) ? SFAF_Online::MODE_IN_PERSON : '';
        $checked = SFAF_Questions::clean( $event_id, $format, $data['answers'] ?? array(), $data['answers_more'] ?? array(), 'en', true );
        if ( isset( $checked['error'] ) ) {
            return array( 'success' => false, 'message' => $checked['error'] );
        }

        $now      = current_time( 'mysql' );
        $inserted = $wpdb->insert( $table, array(
            'event_id'      => $event_id,
            'name'          => trim( $first . ' ' . $last ),
            'first_name'    => $first,
            'last_name'     => $last,
            'email'         => $email,
            'phone'         => $phone,
            'status'        => 'confirmed',
            'token'         => SFAF_Reminders::new_token(),
            'created_at'    => $now,
            'format'        => $format,
            'lang'          => '',
            'lists'         => '',
            'text_channel'  => $channel,
            'checked_in_at' => $now,
            'walk_in'       => 1,
        ), array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ) );
        if ( ! $inserted ) {
            return array( 'success' => false, 'message' => 'Something went wrong, and nobody was added. Try again.' );
        }
        $rsvp_id = (int) $wpdb->insert_id;
        sfaf_clear_rsvp_count_cache( $event_id );
        SFAF_Questions::store( $rsvp_id, $event_id, $checked['rows'] );
        SFAF_Checkin::walked_in( $event_id );
        return array( 'success' => true, 'rsvp_id' => $rsvp_id );
    }

    /**
     * Route a confirmed RSVP: confirmation email + organizer notification.
     * Pardot / Google Sheets are mocked for the demo (action stubs only).
     *
     * @param int   $rsvp_id Inserted RSVP row id.
     * @param array $data    RSVP data.
     */
    public function route_submission( $rsvp_id, $data ) {
        $settings = get_option( 'uc_settings', array() );
        $event_id = $data['event_id'];

        /*
         * ONE SHAPE FOR THE PERSON, PASSED TO BOTH BUILDERS.
         *
         * The confirmation needs their name and their token; the alert needs
         * their name and address. Handing both the same object means the two
         * emails cannot disagree about who just registered.
         */
        $person = (object) array(
            'name'       => isset( $data['name'] ) ? (string) $data['name'] : '',
            // Carried separately because the confirmation greets somebody by
            // their first name and the alert names them in full. Both readings
            // come off one object, so neither builder has to split a string.
            'first_name' => isset( $data['first_name'] ) ? (string) $data['first_name'] : '',
            'last_name'  => isset( $data['last_name'] ) ? (string) $data['last_name'] : '',
            'email'      => isset( $data['email'] ) ? (string) $data['email'] : '',
            'token'      => isset( $data['token'] ) ? (string) $data['token'] : '',
            // The row, for the alert's answers (3.106.2).
            'rsvp_id'    => isset( $data['rsvp_id'] ) ? (int) $data['rsvp_id'] : 0,
            /*
             * AND WHICH FORMAT THEY REGISTERED IN (3.97.3).
             *
             * THIS FIELD'S ABSENCE WAS THE WHOLE OF THE BUG. Both gates that
             * decide whether somebody is handed the meeting link read the
             * recipient's format, and both treat '' as "this event never
             * asked", which is correct for every non-hybrid event and was what
             * every hybrid registrant looked like, because this object carried
             * five fields and this was not one of them. The gates were right,
             * the row was right, and nothing joined them: the online registrant
             * of a hybrid event got a confirmation with no link, a calendar
             * file with no link, and the street address they should not have
             * had.
             *
             * IT IS '' ON EVERY NON-HYBRID EVENT, which is what submit()
             * normalises it to and what the column stores, so nothing about a
             * purely online event changes: its registrants have always been
             * told by the gate's "the event never asked" branch and still are.
             */
            'format'     => isset( $data['format'] ) ? (string) $data['format'] : '',
            // The language they registered in (3.113.6), '' to follow the event.
            'lang'       => isset( $data['lang'] ) ? (string) $data['lang'] : '',
        );

        /*
         * 1) THE CONFIRMATION, to the person.
         *
         * Two switches, and they mean different things. The site-wide one in
         * Settings is "this site sends confirmations at all"; the per-event one
         * is "this event does". The site-wide default is ON when nothing has
         * been saved, which is the 3.25.0 change: a fresh install used to send
         * nothing until somebody found a toggle.
         */
        if ( '' !== $person->email && self::confirmations_enabled() && SFAF_Notifications::on( $event_id, 'confirmation' ) ) {
            SFAF_Notifications::send_confirmation( $event_id, $person );
        }

        // 1b) And by Text or WhatsApp when they chose one (3.134.0), under the
        // same two switches, with or without an email.
        if ( class_exists( 'SFAF_Texts' ) && ! empty( $data['text_channel'] ) ) {
            SFAF_Texts::send_confirmation( (object) array(
                'id'           => $person->rsvp_id,
                'event_id'     => (int) $event_id,
                'phone'        => isset( $data['phone'] ) ? (string) $data['phone'] : '',
                'text_channel' => (string) $data['text_channel'],
                'lang'         => $person->lang,
                'token'        => $person->token,
            ) );
        }

        /*
         * 2) THE REGISTRATION ALERT, to the event's notification list.
         *
         * ONE LIST NOW. This used to read a single address field, falling back
         * to a single site-wide address, while the morning-of reminder went to
         * a resolved list of people, teams and typed addresses. Both answered
         * "who finds out"; only one of them had been upgraded. The old address
         * was folded into the list by sfaf_migrate_notification_lists() on
         * upgrade, so nothing that used to be told stops being told.
         */
        SFAF_Notifications::send_alert( $event_id, $person );

        // 3) Pardot prospect / Google Sheet row — third-party, mocked for the demo.
        if ( ! empty( $settings['route_pardot'] ) && $settings['route_pardot'] === '1' ) {
            do_action( 'uc_mock_pardot_prospect', $event_id, $data );
        }
        if ( ! empty( $settings['route_google_sheet'] ) && $settings['route_google_sheet'] === '1' ) {
            do_action( 'uc_mock_google_sheet_row', $event_id, $data );
        }
    }

    /**
     * Whether this site sends confirmation emails at all.
     *
     * ON UNLESS SWITCHED OFF, which reverses the old reading of the same
     * setting. It used to be `! empty( $settings['route_confirmation_email'] )`,
     * so an install where nobody had opened Settings and pressed Save sent no
     * confirmations and gave no sign of it. Absent now means on, and an explicit
     * '0' still means off, exactly like SFAF_Reminders::enabled().
     */
    public static function confirmations_enabled() {
        $settings = get_option( 'uc_settings', array() );
        return ! isset( $settings['route_confirmation_email'] ) || '1' === (string) $settings['route_confirmation_email'];
    }

    /**
     * Get RSVPs for an event
     */
    /** One registration row by id, or null (3.105.0). */
    public static function row( $rsvp_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'uc_rsvps';
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", (int) $rsvp_id ) );
        return $row ? $row : null;
    }

    public static function get_rsvps( $event_id, $status = 'confirmed' ) {
        global $wpdb;
        $table = $wpdb->prefix . 'uc_rsvps';
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM $table WHERE event_id = %d AND status = %s ORDER BY created_at DESC",
            $event_id,
            $status
        ) );
    }

    /**
     * Get all RSVPs with event info (for admin page)
     */
    public static function get_all_rsvps( $args = array() ) {
        global $wpdb;
        $table = $wpdb->prefix . 'uc_rsvps';

        $where = "WHERE 1=1";
        $params = array();

        if ( ! empty( $args['event_id'] ) ) {
            $where .= " AND r.event_id = %d";
            $params[] = intval( $args['event_id'] );
        }

        if ( ! empty( $args['status'] ) ) {
            $where .= " AND r.status = %s";
            $params[] = $args['status'];
        }

        /*
         * SEARCH REACHES BOTH HALVES OF THE NAME, AND THE JOINED FORM TOO.
         *
         * Typing "Ruiz" has to find somebody whose surname it is, and typing
         * "Ana Ruiz" has to find them as well, which only the derived `name`
         * column can answer. Three columns, one term.
         */
        if ( ! empty( $args['search'] ) ) {
            $where .= " AND (r.first_name LIKE %s OR r.last_name LIKE %s OR r.name LIKE %s OR r.email LIKE %s)";
            $search = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        /*
         * ROWS WHOSE EVENT HAS GONE.
         *
         * These are the reason a list of every registration still exists at
         * all. They cannot be reached through an event, because there is no
         * event to click, so without a way to ask for them specifically they
         * would be findable only by scrolling the whole table.
         *
         * The test is on the JOIN, not on a flag: an orphan is a row whose
         * event_id matches no post, which is the definition and needs nothing
         * written down at deletion time to stay true.
         */
        if ( ! empty( $args['orphans'] ) ) {
            $where .= " AND p.ID IS NULL";
        }

        // Aliased to post_title, NOT to event_title: the table now has its own
        // event_title column holding the snapshot taken when an event was
        // deleted, and aliasing the join over the top of it would null the
        // snapshot out in exactly the case it exists for. See event_label().
        $sql = "SELECT r.*, p.post_title AS post_title
                FROM $table r
                LEFT JOIN {$wpdb->posts} p ON r.event_id = p.ID
                $where
                ORDER BY r.created_at DESC";

        if ( ! empty( $params ) ) {
            $sql = $wpdb->prepare( $sql, $params );
        }

        return $wpdb->get_results( $sql );
    }

    /**
     * How many registrations belong to an event that no longer exists.
     *
     * Drives the link to them from the Events list, which appears only when
     * there is something behind it. A permanent link to an empty screen is
     * clutter; a link that appears when history exists is a signpost.
     *
     * @return int
     */
    public static function orphan_count() {
        global $wpdb;
        $table = $wpdb->prefix . 'uc_rsvps';
        return (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM $table r LEFT JOIN {$wpdb->posts} p ON r.event_id = p.ID WHERE p.ID IS NULL"
        );
    }

    /*
     * csv_escape() WENT WITH export_csv(), its only caller.
     *
     * The formula-injection guard itself did not go anywhere: SFAF_Portal::csv()
     * is the same rule, on the export that remains. Two copies of it existed
     * because two screens exported the same table, which is the duplication
     * 3.27.0 was about.
     */
}
