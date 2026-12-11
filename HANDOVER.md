# HANDOVER.md, SFAF Calendar

**Where things stand today.** Drag this into a new chat. It answers only "what
is true right now": `PROJECT.md` is what the plugin IS, `DESIGN.md` is color and
layout, `TESTING.md` needs a person, `CLAUDE.md` is the working rules.

**Last updated:** 2026-12-11, at 3.151.1, from 3.151.0, from 3.150.0, from 3.149.0, from 3.148.0, from 3.147.0, from 3.146.0, from 3.145.0, from 3.144.2, from 3.144.1, from 3.144.0, from 3.143.2, from 3.143.1, from 3.143.0, from 3.142.1, from 3.142.0, from 3.141.0, from 3.140.1, from 3.140.0, from 3.139.0, from 3.138.0, from 3.137.0, from 3.136.0, from 3.135.0, from 3.134.0, from 3.133.0, from 3.132.0, from 3.131.0, from 3.130.0, from 3.129.0, from 3.128.0, from 3.127.0, from 3.126.0, from 3.125.0, from 3.124.0, from 3.123.0, from 3.122.0, from 3.121.0, from 3.120.0, from 3.119.0, from 3.118.0, from 3.117.0, from 3.116.0, from 3.115.0, from 3.114.0, from 3.113.8, from 3.113.7, from 3.113.6, from 3.113.5, from 3.113.4, from 3.113.3, from 3.113.2, from 3.113.1, from 3.113.0, from 3.111.0. **The live site runs 3.144.0** (Mark's test reply to a text reached Replies, 2026-11-22).

---

## What shipped last

> **3.112.x FAILED FROM THE OFFICE AND THE CAUSE IS NOT KNOWN** (`PROJECT.md` 7).
> 3.112.2's query fix did not cure it, so it was not the cause. **3.113.0 starts
> again from 3.111.0** and brings 3.112.x back a small group per release
> (`PROJECT.md` 8, "Set aside"); the code is in git at `f2488c6`. Install with
> `TESTING.md` **1.0**, which says what to capture before any rollback.
> **resources.sfaf.org is LiteSpeed on AWS with LiteSpeed Cache; only www.sfaf.org
> is WP Engine.** The Events Calendar is still on (1.283).
**3.113.0** to **3.113.5** are caladmin work (`readme.txt`); each one's public calendar is
the one before's, proved by `embed-identity-test.php`, so all are 3.111.0's but for
3.113.1's contact email link and **the event page flyer** (3.113.3; 3.113.4 makes it find the picture).
**3.113.2** puts staff requests on the MarCom team **by name** (`TESTING.md` 1.296). **3.113.3**:
the RSVP card's one choice, one solid button on Edit event's bar, Notifications copy. **3.113.4**: the bar grey. **3.113.5**: the bar white under a Dark Gray rule, floating. **3.113.6**: an English | Español toggle on the RSVP form; each registration keeps its language (**schema 15**) and every email to that person speaks it (`TESTING.md` 1.302, 1.303, 2.66). Its embed is 3.113.5's; the event page's form changes. **3.113.7**: the EveryAction panel keeps the last fetch row by row (`TESTING.md` 2.67). **3.113.8**: the RSVP form one height in both languages; **every recorded time was UTC on the site and is Pacific now** (`PROJECT.md` 7); no map for "Online"; imported pictures whole on the event page; EveryAction rows' Public_URL; the sidebar's month buttons are secondary buttons, the embed's one change; the series screen's picture is the event editor's picker with + Upload a picture (`TESTING.md` 1.304 to 1.309, 2.68). **3.114.0**: the WordPress event editor is administrators' only and no longer damages addresses or FAQ answers (**schema 16** repairs addresses once); Eventbrite's full description (`TESTING.md` 1.310 to 1.312, 2.69). Its embed is 3.113.8's. **3.115.0**: the series page's RSVP choice is the editor's three, behind the series access gate; Language with no series (`TESTING.md` 1.313). **3.116.0**: the series page in the editor's cards and bar (`TESTING.md` 1.314). **3.117.0**: editor tidy-ups, the media box code removed (1.315). **3.118.0**: RSVP updates on both forms, Approve offers them, online on the community form (1.316). **3.119.0**: series defaults for new events (1.317). **3.120.0**: the event page names a place once, no second register link, a Spanish event's labels in both languages (1.318). **3.121.0**: the series page's past list (1.319). **3.122.0**: View event page, its copy icon or Preview, and the RSVP list at the top of Edit event; a draft's page for staff only, marked Preview; the tour's captions rewritten; one volunteer button and no count; the staff form's RSVP updates line (1.320 to 1.322). **3.123.0**: Edit event's header: a chevron on Back, View RSVPs (n) as a button, two rows on a phone (1.323). **3.124.0**: **Mailchimp** for a team's own list (WP admin Settings; nothing shows until a connection has an organizer), Stay in touch on the RSVP form, every sign-up box recorded in Email Opt-ins with its list and language, **schema 17** (`PROJECT.md` 3; `TESTING.md` 1.324, 2.70). No connection is set up yet. **3.125.0**: staff screens only: the staff form's limit is 30 saved requests an hour per verified address, and says the wait; My events gets Series and Organizer, finds a multi-day event on any day, shows All for a range outside its tab, and is faster for editors (`TESTING.md` 1.325, 1.326). **3.126.0**: the RSVP form's toggle is a pill and opens on the browser's English or Spanish, else the event's language; the series page's dates name the day, a Spanish event's in Spanish. Its embed is 3.125.0's (`TESTING.md` 1.327 to 1.329). **3.127.0**: **LiteSpeed Cache is told to drop the embed's answers and the event's page** wherever the plugin clears its own cache, one purge per request, never everything (`PROJECT.md`, "Where the calendar is served from"); cancelling, reinstating and Remove clear the embed cache again, the one set-aside piece back, on Mark's decision. Its embed is 3.126.0's (`TESTING.md` 2.71). **3.128.0**: the Events date range is one query by key, about a second where it was 20 and more; the event page's "Upcoming in this series" names the day. Its embed is 3.127.0's (`TESTING.md` 1.330, 1.331). **3.129.0**: the Notifications card: Who gets these emails is one field of chips, the emails in two groups, Replies go to a picker with the creator first (`TESTING.md` 1.332). **3.130.0**: **Text and WhatsApp through Twilio** (`PROJECT.md` 3): WP admin Settings > Twilio, the RSVP form's Text / WhatsApp / Neither with Mark's consent line once Twilio is set up, the morning-of reminder by text, Text registrants, replies and STOP; **schema 18**; WhatsApp off until Meta approves the four templates. Nothing shows or sends until Twilio is set up; the old "Text me about this event" is gone from the form and its rows are kept, marked "Old text tick", for Mark to decide (`TESTING.md` 1.333 to 1.335, 2.72 to 2.75). **3.131.0**: the reminder by text and WhatsApp ends with the person's own cancel link, the WhatsApp template's {{5}}; the RSVP form, with Twilio on, shows Text or WhatsApp from the start in Mark's words, the phone required only with one ticked, and the confirmation screen says how they will hear; Email registrants and Text registrants choose who gets it (search, By answer, Didn't get) and log who received it. Its embed is 3.130.0's (`TESTING.md` 1.334, 2.72, 2.73, 2.75, 2.76). **3.132.0**: WhatsApp ticked on the RSVP form shows its own consent line in Mark's words; the Spanish text reminder's cancel line and the empty-phone error in usted. Its embed is 3.131.0's (`TESTING.md` 1.334). **3.133.0**: the RSVP list at every width: the full width of the page, the table fitted to a laptop with one Name column and a short date, and one card a person at 1024px and under with Check in beside the name and Remove at the foot (`TESTING.md` 1.336). **3.134.0**: the **confirmation by text or WhatsApp** beside the email (WhatsApp's off until both sfaf_event_confirmation SIDs are in Settings > Twilio); **every text starts "SFAF:" and ends with the STOP line** (`PROJECT.md` 3); Terms beside the privacy policy on the RSVP form; **an ended event's page says so, lists the series' next dates and takes no registration**; a private event's link shown before publishing is the address it will have (`TESTING.md` 1.337 to 1.339, 2.77, 2.78). Its embed is 3.133.0's. **3.135.0**: the yellow audit applied (red, green and grey, `DESIGN.md` 1), What can I send by WhatsApp?, EN or ES beside each registrant, the Events list's RSVP count as a button, Text registrants at 600 characters with a count under the box (`TESTING.md` 1.340 to 1.342, 2.79). Its embed is 3.134.0's. **3.136.0**: the Events list's RSVP column one teal pill with its number, a dash where none are taken (`TESTING.md` 1.342). Its embed is 3.135.0's. **3.137.0**: the secondary button is R, white with a teal edge and words (`DESIGN.md` 4, the control standard), in caladmin, WP admin and the two public forms; red outlines, yellows and Check in as Mark decided (`TESTING.md` 1.343). Its embed is 3.136.0's. **3.138.0**: Publish and Approve in the pending queue dark green #46661F (6.60:1), the morning-of reminder's text and WhatsApp line on the Notifications card, Language (English only, Spanish only) in Email and Text registrants, and embed-isolation-live made reliable (`PROJECT.md` 7, a pending `@import`) (`TESTING.md` 1.344 to 1.346). Its embed is 3.137.0's. **3.139.0**: Replies go to looks like a dropdown and its list opens over the card's border and the save bar, upward when there is no room below (`TESTING.md` 1.347). Its embed is 3.138.0's. **3.140.0**: Should they be told? asks only when the date, time, place or meeting link moves (the time was read wrongly from 3.98.0, so every save with registrants asked), its buttons on one row; Include the waitlist in Text registrants; Series & Categories in two tabs; the series People folded (`TESTING.md` 1.348 to 1.350, 2.80). Its embed is 3.139.0's. **3.140.1**: **the staff request link opens the form**, on Mark's word: no email step, Your work email address on the form (typed, not proved), and the community form's Turnstile on it; **without both Turnstile keys the staff form has no gate**, and anybody with the link sees the FAQ set names (`PROJECT.md`, the request form; `TESTING.md` 1.351, 1.352). Its embed is 3.140.0's. **3.141.0**: **every main action is green** (`DESIGN.md` 1; yellow is for highlights and notices, and `control-standard-audit.php` fails a yellow button), + New Event larger with a calendar, What can I send by Text and WhatsApp?, Email registrants says when nobody has registered, **Add event asks for a team** (ticked for somebody on one), **the creator is kept for good** (`_uc_creator`, **schema 19**; Team and access and Replies go to name the creator, never the viewer, `PROJECT.md` 2), an email to the admins and Asana when something is **published with no picture**, one arrow on the series page (`TESTING.md` 1.353 to 1.357, 2.81, 2.82). Its embed is 3.140.1's. **3.142.0**: **announcements on every embed**, from WP admin Calendar > Closures and announcements: a dark gray bar with yellow words on each day of the month grid, a banner above the day's events in the list, today's in the sidebar, and a card with the picture, description and link; the one embed change, `embed-identity-test.php` against 3.141.0 (`PROJECT.md`, announcements; `TESTING.md` 1.358, 1.359, 2.83). **3.142.1**: **saving an announcement says what happened, beside the form**: WordPress had moved every message above the window, so 3.142.0's saves looked like a refresh; a refused save keeps what was typed (`PROJECT.md` 7; `TESTING.md` 1.360, which asks what the refused saves said). Its embed is 3.142.0's. **3.143.0**: **Also show this event in series**, a chip field under Series on Add and Edit event: the event keeps its own series for everything, and the extra series' event pages list it under Upcoming in this series; the series page lists it under Also shown here, tagged, with no Remove (`PROJECT.md`, series; `TESTING.md` 1.361). Its embed is 3.142.1's. **3.143.1**: **choosing a series on the calendar lists the events also shown in it** (a block scoped to a series is unchanged); **the announcement bar is Yellow's tint under Yellow's ink with Dark Gray words** (`DESIGN.md` 1), edge to edge in the cell, the banner and strip the same; **the month grid's titles hyphenate in their event's language**, Spanish in Chrome, never a capitalised English word; the one embed change, `embed-identity-test.php` against 3.143.0 (`TESTING.md` 1.362 to 1.364). **Icons drawn for the dark bar may vanish on the tint** (1.363). **3.143.2**: **the announcement bar 3px in from the cell's sides, no side edges, a top and bottom line fading from Dark Gray to Light Gray**, slightly rounded, medium-weight words; the banner, strip, day panel and sidebar the same (`DESIGN.md` 1); the one embed change, `embed-identity-test.php` against 3.143.1. **3.144.0**: **replies to texts and WhatsApp messages** show under Replies on the event's RSVP page, one thread a person named from the registration, with a box to answer by text or WhatsApp (the update template past 24 hours); each reply is emailed, five minutes' worth at a time, to whoever sent what it answers, else Replies go to; the automatic answer is "Thanks, your message has been passed to the event organizer."; **schema 20** (`PROJECT.md` 3; `TESTING.md` 2.84 to 2.87). Its embed is 3.143.2's. **3.144.1**: **a person's first reply is emailed at once**, the rest of their next five minutes in one follow-up on the first request after (not the 15-minute run); **a red count of new replies**, per person, on the sidebar's Events and beside the RSVP count in the Events list, cleared by opening the RSVP page, where new replies are yellow and marked New; **every caladmin error is pale red with a red edge and dark words**, warnings stay yellow, failure flashes that were green are errors (`DESIGN.md` 1; `TESTING.md` 1.365, 1.366, 2.84). Its embed is 3.144.0's. **3.144.2**: **every segmented toggle in caladmin has a teal edge and teal seams** (My events | All events, the RSVP choice and the rest, still one component, `DESIGN.md` 4, Mark's decision), and **Replies shows the message each reply answered** above it, once; a WhatsApp one in its text version's words (`PROJECT.md` 3; `TESTING.md` 1.367, 1.368). Its embed is 3.144.1's. **3.145.0**: **an embed scoped to a series shows the events also shown in it**, by the series filter's own clause (`PROJECT.md`, series), and **the month grid's long words carry soft hyphens**, so they break at a syllable in any browser (`DESIGN.md`); the one embed change, `embed-identity-test.php` against 3.144.2 (`TESTING.md` 1.369, 1.370). **3.146.0**: caladmin only: **a Deleted tab on Events** (every calendar user sees title, who and when; only the gate opens or restores, as a draft; **calendar events kept 60 days**, the rest of the site WordPress's 30), **team admins** on Users & Teams emailed when their team's event gets a new date, time, title or location, or is canceled, deleted or restored, never about their own change, and Calendar users folded (`PROJECT.md` 5; `TESTING.md` 1.371, 1.372, 2.88, 2.89). Its embed is 3.145.0's. **3.147.0**: **Embed Code's Series is a tick per series**, the snippet's `data-series="12,34"` an OR over each one's own and also-shown events, private, draft, hidden cancelled and past still out; one series unchanged; the one embed change is the route's `series` argument, now text, `embed-identity-test.php` against 3.146.0 (`PROJECT.md`, series; `TESTING.md` 1.373). **3.148.0**: caladmin only: **Add attendee** on the RSVP page registers and checks in a walk-in, marked Walk-in, full or not, with nothing sent (**schema 21**); the CSV's Checked In, Check-in Time and Walk-in; a **post-event report PDF**, names only unless its boxes are ticked; **Team admin renamed Change notifications**, each change email saying which team brought it (`PROJECT.md` 5; `TESTING.md` 1.374 to 1.376, 2.90). Its embed is 3.147.0's. **3.149.0**: **Last name required**, a tick beside Email required on Add and Edit event: the RSVP form labels it Last Name * and refuses none, in English and Spanish, one letter enough; the one embed change is `public/js/calendar.js`, `embed-identity-test.php` against 3.148.0 (`TESTING.md` 1.377). **3.150.0**: **Embed Code's Limit to is Series and categories**, a tick per series and per category; **a snippet naming both shows the events in any of them**, once, the visitor's category narrowing the whole and See all events opening the whole calendar; every existing snippet unchanged; the one embed change is `public/js/calendar.js`, `embed-identity-test.php` against 3.149.0 (`PROJECT.md`, series; `TESTING.md` 1.378). **3.151.0**: caladmin only: **every list keeps your place** after an action and from Back, on the row acted on; **My events or All events remembered**; **New replies**, a tab with its count, opened by the sidebar's red badge; **Mark as read** on the tab, per event and for all, beside opening the RSVP page, which still marks them read; a past event stops counting 14 days after it ends (`PROJECT.md`, My events and New replies; `TESTING.md` 1.379, 1.380). Its embed is 3.150.0's. **3.151.1**: **a closed day is pale pink with faint stripes** (the Pink tint, brand Pink at 5%) in the grid and the list's card, the CLOSED box unchanged, and every word on it 4.5:1 at the darkest stripe, its times Dark Gray (`DESIGN.md`, the closure hatch); the one embed change is `public/css/calendar.css`, `embed-identity-test.php` against 3.151.0 (`TESTING.md` 1.381).
> **3.110.1: EDITORS NO LONGER HAVE EVERY EVENT.** A team decides which events a
> person has; their level decides what they can do on them (CLAUDE.md 7,
> `PROJECT.md` 5). An editor has what they created and what **Team and
> access** gives them, by team or by name, on the event or its series default.
> Check every editor's My events first: `TESTING.md` **1.225** and **2.44**.
> Notification teams still grant nothing, on Mark's decision.
**3.110.1** also: **Register on another site**; Opt-ins an admin's. **3.110.0**: check-in, **schema 13**.
> **THE WAITLIST NO LONGER OFFERS** (3.110.0): old offers rejoin the queue, `TESTING.md` **2.37**.
> **CAPACITY: an empty box is no limit, 0 is no places** (3.107.0); schema 12
> emptied every stored 0 once: `TESTING.md` **1.200**, `PROJECT.md` 2.
**3.106.x**: questions (schema 11), waitlist, Email Templates, Language (`PROJECT.md` 3).
> **THE SPANISH HAS NOT BEEN READ BY A SPANISH SPEAKER.** `EMAILS.md` is for that
> review (`TESTING.md` 3); nothing is Spanish until an event or series is set to it.
> **A BUILD NEEDS `.claude/fixtures/bylines/people.local.json`**, ignored by git,
> holding the real name, logins and Windows account; without it the build
> refuses. `PROJECT.md` 3.
Earlier: **`readme.txt` is the changelog**. **3.101.0 IMPORTS EVERYACTION**, **Auto-Import off**.

> **AN IMPORTED EVENT NEVER TAKES RSVPS HERE (3.97.0).** The tick is locked off,
> a one-time pass switched it off where it was on, and **it deleted nobody**. A
> hand-made event is untouched whatever links it carries. `PROJECT.md` 3.

**FOUR FOLDERS OF PICTURES, NONE INSIDE ANOTHER**: `calendar/` series pictures,
`calendar-other/` Other images, `calendar-submissions/`, `calendar-descriptions/`;
and from 3.111.0 `calendar-files/` for PDFs, beside them.

> **EVERY UPLOAD IS 1200 BY 675 AND 500KB** from 3.110.3, the public forms too;
> the editor uploads into Other images. **CHECK THE INSTALLED VERSION BEFORE BUILDING
> ANYTHING REPORTED MISSING**: two 3.94.0 items were already built.

---

## What is actually confirmed on the site

- **The whole submission path, end to end**, and registration with both mails.
- **The scheduled path works unassisted**, 2026-08-18. Cron is a reliability
  question from here, not a correctness one.
- **The hover preview works on sfaf.org.** The import has run: **287 drafts
  across 32 series**, confirmed accurate.
- **The block has 700px on sfaf.org**, measured 2026-09-14, so the combined view
  STACKS there and the list runs its three-column shape. Comments naming 770px
  in two `.claude` files are out of date in the number only.

> **THE CALENDAR FOLDER HOLDS SIX PICTURES AND NONE IS TAGGED OR NAMED.** Every
> picker narrows by series, so every series shows "No images are available for
> that series yet". **That is the feature working against an untagged folder, not
> a broken picker**, and from 3.94.0 the event editor shows it too. `TESTING.md`
> 1.74 clears it, and no picker should be judged until it is done.

---

## In flight

- **3.151.1 is being built** (2026-12-11): the closed day's look, nothing else. **3.149.0 is released** (2026-12-09), not yet installed: Last name required, a tick on Add and Edit event; the RSVP form's one change (`PROJECT.md`, Email required; `TESTING.md` 1.377); its first full suite run failed 2: EMAILS.md not regenerated, and event-language-test pinned the copy-list order, now read in any order; the second run passed 305 of 305, every plant caught. **3.148.0 is released** (2026-12-07), not yet installed: Add attendee (walk-ins, **schema 21** adds `walk_in`), the CSV's check-in columns, the post-event report PDF, Change notifications (`PROJECT.md` 5; `TESTING.md` 1.374 to 1.376, 2.90); its first full suite run failed 5: the dialog's large fields set padding and type on the inputs, against the control standard, now the baseline's two properties, and two checks pinned schema 20; the second run passed 303 of 303, every plant caught. **3.150.0 is released** (2026-12-09), not yet installed: series and categories in one snippet (`TESTING.md` 1.378); its full suite run passed 307 of 307 at once; its planter's first run, before that, reported one plant missed on the plant's own wrong label, a branch no test covered, which got its check and was replanted; every plant caught. **3.151.0 is released** (2026-12-10), not yet installed: keep my place, New replies and Mark as read (`TESTING.md` 1.379, 1.380); its first full suite run failed 3 and it stopped for Mark: event-access-test (replies_read not on the route whitelist), release-31460-test (its deleted-row match predated the row's id) and release-3107-live (Edit event's bar 8px low on a phone, passed alone, cause not found). Mark kept opening the RSVP page marking replies read, so the RSVP page's own Mark as read went; the second run passed 309 of 309, every plant caught. **3.147.0 is released** (2026-12-07), not yet installed; its first full suite run failed 3: series-defaults-test and series-defaults-live went blind when their fixed 2026-12-03 passed and now take their date from the clock, and release-31421-live stopped after its second step at 1280px and passed alone unchanged, cause not found; the second run passed 301 of 301, every plant caught. **3.146.0 is released** (2026-12-02), not yet installed. Its first full suite run (2026-11-26) failed 8 checks it outgrew or that hung in Chrome with memory low; three more (closure-live, release-31138-test, release-31138-pages-live) went blind when their fixed November and December dates passed and now take their dates from the clock; the fourth run passed 299 of 299. **3.145.0 is released** (2026-11-25), not yet installed. **3.144.2 is released** (2026-11-25), not yet installed; its planter's first run reported a plant missed that another check caught, the plant's label fixed and rerun. **3.144.1 is released** (2026-11-23), not yet installed. **3.144.0 is released** (2026-11-22) and installed, with the Twilio webhook set: Mark's test reply got the automatic answer at once and the email about six minutes later; **schema 20** adds `uc_text_messages` on install. **3.143.2 is released** (2026-11-22), not yet installed. **3.143.1 is released** (2026-11-20), not yet installed. **3.143.0 is released** (2026-11-20), not yet installed. **3.142.1 is released** (2026-11-19), not yet installed; its planter's first run stopped on its own bad anchor, fixed and rerun. **3.142.0 is released** (2026-11-19) and installed; saving an announcement looked like a refresh there; its first full suite run failed 9 checks it outgrew, fixed before the second passed 283 of 283. **3.141.0 is released** (2026-11-17), not yet installed; its first two full suite runs failed checks it outgrew (16, then 2), fixed before the third passed 281 of 281. **Schema 19 runs on install**: `TESTING.md` 2.81 reads what it changed. Pending's import panel still shows two arrows, left on the brief's "nothing else" (`DESIGN.md` 4, 3.141.0). **3.140.1 is released** (2026-11-16), not yet installed. **3.140.0 is released** (2026-11-16), not yet installed; its first full suite run failed emails-md, plant-31300 and plant-31310, fixed before the second run passed 278 of 278. **3.139.0 is released** (2026-11-13), not yet installed. **3.138.0 is released** (2026-11-13), not yet installed. **3.137.0 is released** (2026-11-04), not yet installed; Mark dropped one hover everywhere from it, so every public hover and public file is 3.136.0's, and its first full suite run, before that, failed a stale test, fixed. **3.136.0 is released** (2026-11-04), not yet installed; its first suite run failed the type-scale sweep, fixed and released on Mark's word. **3.135.0 is released** (2026-11-03), not yet installed; its first full suite run failed 4 old tests its changes outgrew, fixed and released on Mark's word. **3.134.0 is released** (2026-11-03), not yet installed; **the private event that failed to register is not identified** (a published one registers), so `TESTING.md` 1.339 asks which it was and its status. **3.133.0 is released** (2026-11-02), not yet installed; built from 3.132.0, which, like 3.131.0, is released and not installed; 3.130.0, which Mark has installed with Twilio set up: Settings says "Texts and WhatsApp on" because all four template boxes hold Content SIDs, though Meta has approved none, so **a WhatsApp message today cannot be delivered, while the email still goes** (the 3.131.0 report). **Mark decides** what happens to the registrations that ticked the old box (1.335).
- **Following a series is half built.** 3.53.0 established the followers; nothing
  sends them. `PROJECT.md` 8, then `TESTING.md` 1.22.
- **Automated fetching is ON and its own copy says it should not be**, and only
  Mark can say which: it can unpublish a live event unattended, four times an
  hour. `TESTING.md` 2.8.

---

## Outstanding, and only Mark can move it

**`TESTING.md` holds the manual testing backlog: 472 items**, 19 of them marked set
aside until their 3.112.x feature returns. **1.0** (installing 3.113.7 and its
first hour), then **1.287** (how many events now send the two emails), **1.281**
(the hidden age values), **1.279** (the dialogs), **1.284** (the Notifications
card), **1.285** to **1.290** (3.113.1) and **1.291** to **1.296** (3.113.2) and **1.297** to **1.301** (3.113.3) first, then **1.249** (signed out
with a form open), then **1.260** (that schema 14 ran), **1.255** (no count
anywhere public) and **1.256** (a review team), then **1.235**, **1.245**
and **1.236** (Strut's slug, See all events, retired names), then **1.225**,
that editors have their events, then **1.218**,
that schema 13 ran, then **2.37**, the old offers moved, then **1.200**, that
schema 12 ran and no event became waitlist-only, then **1.197**, that
schema 11 ran, then **1.192**, the byline check on the site, **1.176**, the
donate line, and **1.189**, that schema 10 ran. Then two, in this order:
**1.74**, naming and tagging the six pictures, which is what makes every
picker's work visible at all, and **1.80**, the preview's two targets. Then
**1.171**, which settles whether Add category on the events list was erroring
live. Assume everything else unverified.

**Waiting on a decision or an address**, each with its reasoning in `PROJECT.md`
8 unless another section is named:

- **The order of the releases after 3.113.1** (the month buttons, meant for
  3.113.1, are unscheduled). Proposed in the 3.113.0 report: caladmin-only work first, then multi-day and
  closed days, then Tags, then Location with the 3.112.2 query work, the loader
  last and probably not at all.

- **Two pieces of public copy nobody has read**, the rejection notice and the
  "back on" message. Unticked, so nothing sends. `TESTING.md` 2.21 and 2.24.
- **Español as a category** gives its colour and icon to every event it is on,
  because it sorts first. The rule working.
- **The community form's two email fields.** The age options are settled: All
  ages, 18+ and 21+ (3.112.1).
- **222 published event addresses die with The Events Calendar.** A redirect
  table from the export is cheapest.
- **Four things the calendar publicly asserts that are untrue** (`SFAF_Seo`).
  First: a cancelled event says `EventScheduled`. `PROJECT.md` 3.
- **Existing online and hybrid events with a link delivery tick OFF.** 3.98.0
  defaults both ON for new and newly switched events only. `TESTING.md` 1.157.
- **EVERYACTION: VAL CLEANS UP BEFORE AUTO-IMPORT GOES ON.** The adapter
  de-duplicates nothing: the tracker holds **the 2027 Saturdays twice** under two
  UUID runs, and the list has **the coffee social under two names**. Then do the
  **first fetch by hand with Auto-Import off** (Fetch updates on Pending) and
  look at the queue before anything repeats. `TESTING.md` 2.30.

**Named in a brief and designed nowhere yet**, so this is the only record:

- **The help icon audit.** Nobody has walked the screens.
- **A help section in caladmin**, for an event creator. The content is the work.
- **The nine images on disk that are not in the Calendar folder.**

---

## Queued work, and before touching anything

**Three standing jobs in `PROJECT.md` 8**: the caladmin design audit, the event
editor, the Tailwind greys in `portal.css`. **Read `PROJECT.md` 7 first.**
**Claude Code runs `publish.sh --release` itself** once every check passes (`CLAUDE.md` 2, from 3.113.4); Mark installs it with Check for updates.

---

*Update this file in the same commit as the change it describes and keep it
under the 150 line cap; it was 569 lines in 3.93.0. `CLAUDE.md` 8 has the rule.*
