# PROJECT.md, SFAF Calendar

What this software is and how it fits together. The things that stay true
between sessions.

This is **not** a changelog. `readme.txt` is the changelog and is authoritative
for what shipped when. This document does not repeat `DESIGN.md` (color,
typography, layout, CSS failure modes) or `CLAUDE.md` (standing working rules,
the build gate, shell rules). When something here contradicts one of those,
those win in their own remit and this file is wrong and should be fixed.

Current version at last update of this file: **3.113.0**.

---

## 1. Architecture

### Two sites, one plugin

The plugin is installed on **resources.sfaf.org** only. It registers the
`uc_event` post type, the `/caladmin` front-end portal, the public
`[sfaf_calendar]` shortcode, and one REST route that serves the embed.

**sfaf.org runs on a locked platform where nothing can be installed.** No
plugin, no PHP, no theme file. sfaf.org gets the calendar by pasting an embed
snippet that loads `embed.js` from resources and calls the REST route
cross-domain. That single constraint explains most of what follows.

### Why the back link is a referrer with a fallback

Event pages are served from **resources.sfaf.org**, because that is where the
post type lives. But the calendar people actually browse is a page on sfaf.org
carrying a shortcode, or an embed of it on some third site.

So "back to all events" cannot be `get_post_type_archive_link()`: that is a
resources URL, and a visitor who clicked through from sfaf.org would land on a
site they have never seen and that is not a public surface.

The resolution order is **referrer, then a configured URL, then the archive**
(`sfaf_calendar_return_url()`, over `sfaf_calendar_referrer()` and
`sfaf_calendar_home_url()`, in `includes/sfaf-template-functions.php`). The
referrer is the only thing that knows *which* calendar page they came from, and
there can be several. The
configured URL in settings covers a shared link, a search result or a bookmark,
where there is no referrer at all. The archive is a last resort so the link is
never broken, not because it is a good destination.

The plugin does not guess which page holds the shortcode. Searching
`post_content` would find drafts, revisions and the wrong page as readily as the
right one.

The referrer is attacker-supplied input and is validated as such: it must parse,
must be http or https, must be this site's host or the configured calendar
host or a host sharing the last two labels of this site's domain, must not
itself be an event page, and the URL is **rebuilt** from the validated parts
rather than passed through. That is what stops it becoming an open redirect.

**AN ORIGIN IS NOT A PAGE, and in practice that is the common case rather than
an edge one** (3.66.0). Because the event page and the calendar are on different
hosts, **every real click through to an event is cross-origin**, and every
current browser defaults to a referrer policy of
`strict-origin-when-cross-origin`, which sends the **origin only**:
`https://sfaf.org/`, with no path. Nothing can recover which calendar page that
was, because it was never sent.

That passed every check above. The host is ours, the scheme is https, and a
path with no segments is not an event page, so the function returned
`https://sfaf.org/` and **"All Events" took a visitor who was reading a calendar
to the site root**. It looked like a lost referrer or an unfilled setting and
was neither: the referrer arrived, was valid, and named nothing. A referrer with
no path is now treated as no referrer, so the configured URL answers instead.

> **The code half does not work alone.** With `calendar_home_url` empty the
> fall-through is the archive on resources.sfaf.org, which is not a public
> surface. **Filling that setting in is the other half of this fix.**

**EVERY LINK TO "THE CALENDAR" FROM A BLOCK IS THE SETTING FIRST, WITH THE
PUBLIC FILTER KEYS** (3.110.4). "See all events" (`see_all_url()`, the one
renderer, so the sidebar and the combined view's right column) and the category
chips (`sfaf_category_filter_url()`) go to `calendar_home_url` carrying
`uc_cat`, `uc_org` or `uc_group`, which are the only filter keys a calendar
block reads (`SFAF_Slug_Aliases::PARAMS`). `SFAF_Embed::calendar_url()` reads
the setting too. Until 3.110.4 it did not, and the sidebar linked to the
archive with `uc_organizer=` whatever the setting said, so the setting looked
ignored. A venue has no public key and is not carried. Only with no setting
does the archive get the taxonomy query vars (`uc_organizer=` and the rest),
because those are what it reads.

**AN EMBED READS THOSE THREE KEYS FROM ITS HOST PAGE'S ADDRESS** (3.110.4,
`pageParam()` in `init()`), as the shortcode reads `$_GET`. Without that, a
filtered link to an embedded calendar home loaded unfiltered. The endpoint
clamps each to the snippet's own scope, so the address can narrow a block and
never widen it.

> **A related quirk, recorded rather than changed.** The "is this an event page"
> test applies THIS site's archive base to any allowed host, so a calendar page
> at `sfaf.org/events/whatever` is refused as though it were one of our event
> permalinks. The consequence is mild, because it falls through to the
> configured URL, which is a calendar page anyway.
> `.claude/self-built-pages-test.php` asserts it so it is a decision somebody
> can find rather than a surprise the next person debugs from scratch.

### Event links open a new tab, and rel="noopener" is load-bearing

**Every link from the calendar to an event opens a new tab** (3.67.0): the month
grid day link, the sidebar row, the list card's picture and title, the View
event button, the compact card, and the two "in this series" lists. The calendar
renders inside somebody else's page, so a card that navigated in place would
take a visitor away from whatever they were reading, and closing a tab is how
they get back.

- **`_blank`, and never `_top`.** `_top` replaces the whole window the embed is
  sitting in, which is somebody else's page.
- **`rel="noopener"`, and deliberately NOT `noreferrer`.** noopener is the
  security half: it stops the opened page reaching back through
  `window.opener`. **noreferrer also suppresses the Referer header, which is
  exactly what the section above reads** to work out which calendar somebody
  came from. Adding it would break "All Events" on every event opened from a
  card. `sfaf_action_button()`'s `external` flag keeps `noreferrer`, because
  that one goes off this site entirely; event links take `new_tab` instead.
- **Every link a person can reach says so**, in a visually hidden
  `(opens in a new tab)` inside the link, which is the pattern
  `sfaf_external_marker()` already established here. The list card's picture
  link is the exception and is `aria-hidden` with `tabindex="-1"`: it has no
  name to add a sentence to, and the title beside it is the same destination.
- **One place decides both**, `sfaf_new_tab_attrs()` and `sfaf_new_tab_note()`,
  for the reason `sfaf_event_link()` is one place: a rule written into three of
  four renderers is a display mode that behaves differently for no visible
  reason. `.claude/embed-modes-test.php` counts the anchors and fails if one
  loses its attributes or gains a `noreferrer`.

**The back link is unchanged.** Carrying a return address on the embed is a
separate piece of work and nothing here begins it.

### Pages that build their own document

Four surfaces write their own `<!DOCTYPE>` and their own `<head>` and call
`wp_head()` **nowhere**: caladmin, the staff request form, the community
submission form, and the notice page the follow links and the registration
cancel link land on. Anything an ordinary WordPress page gets for free, these
get only if their own head asks for it.

**This has cost the same thing twice.** They had no stylesheet until 3.44.0, and
no favicon until 3.66.0, for one reason. The comment beside caladmin's icon
links said the public forms did not need them because they were "rendered by the
theme through `wp_head()`", which was true of nothing and is why nobody looked
again.

**The plugin owns the favicon.** `public/images/favicon-caladmin.*` is bundled
with the code and drawn by `.claude/build-favicon.js` from
`sfaf_icon_paths()['calendar']`, so it travels with the plugin and cannot be
deleted from the media library by somebody tidying up. It is not the site's icon
and not the theme's. `sfaf_favicon_links()` is the one declaration; a fifth
self-built document calls it rather than copying three `<link>` tags.

### Why no new REST route can be added

`SFAF_Embed::is_embed_request()` compares `$request->get_route()` against the
namespace and route **as an exact string**. Every CORS mechanism in the embed
hangs off that comparison: the preflight answer, the response headers, and the
serve fallback.

A second REST route would therefore match **none** of them. It would work
perfectly in local testing and on resources itself, and be blocked by the
browser the moment sfaf.org asked for it, which is the one place it has to
work.

**So new embed parameters go on the existing route.** This has already been the
answer three times: the sidebar heading, the category selection, and the cron
nudge. The cron nudge is on `admin-ajax` rather than REST for exactly this
reason.

### Why several layouts stack, permanently

The sfaf.org template is locked at roughly **770px** of content width and
cannot be widened. It is not a setting on our side.

Anything whose two-column layout needs more than 770px will stack on sfaf.org
forever. That is a fact to design around, not a bug to fix:

- The combined mode goes side by side at **864px**, so on sfaf.org it is always
  the month grid above the sidebar card.
- The month grid drops its cell entries at 560px of its own column. Side by side
  at 770px would hand it 413px, so side by side would be *worse* than stacking.
  Flex bases are therefore set from the breakpoints they must clear, not chosen
  for looks.

**The rule that came out of this: side by side must never be worse than
stacking.** Check any new flex basis against every container query the item's
own contents use.

Embeds measure **their own column** with `@container`, not the window, because
an embed in a 280px sidebar inside a 1440px window is 280px wide and every
`@media` query about the window is a lie there.

### Naming, and the branches

**Data names stay `uc_*`** for backwards compatibility: the post type, the
taxonomies, the meta keys, the options. **Code identifiers are `sfaf_` /
`SFAF_`.** The two never converge, and neither is renamed to match the other.

Branches:

- **`production-2.0`** is the active line: the real 1.7.5 production baseline
  plus everything since. This is where work happens.
- `main` holds the original two plugins as received (unified-calendar 1.0.0 and
  satellite 1.0.9). Stale, and kept as the record of what arrived.
- `embed-system`, `brand-guide`, `phase-1-consolidation` are old 1.0.0-line work
  kept for cherry-picking. **Do not delete them.**

---

### The public event request form

**One page, no account, and not a restricted caladmin.** Most staff will never
manage events; they want to ask MarCom to add one. `SFAF_Request` owns the whole
of it: the form, the validation, the insert and the two emails.

> **A cut-down portal would have been the expensive answer.** Every caladmin
> screen would grow a second set of permission questions, and "what can a
> requester see" would be answered in forty places instead of one file. A
> separate surface has one answer, in one place, and it is this file.

**The link is the form, and nothing proves who is asking (3.140.1).**
`/?uc_event_request=1` renders the form with no step before it. Until 3.140.1
somebody typed their sfaf.org address and an emailed link with a 60-minute token
opened the form, so the mailbox was the gate. **Mark removed that step**: staff
were to reach the form from the link alone, with no email first. What replaced
the gate:

- **The address is a required field**, `requester_email`, in the one required
  list, held to the domain by `is_staff_address()` and refused out loud
  otherwise, because the rule reveals nothing about a person. It is typed, not
  proved: anybody holding the link can type any sfaf.org address, and the copy
  of the request goes to whatever was typed.
- **Cloudflare Turnstile, the community form's own**: `SFAF_Turnstile::field()`
  above the send button and `verify()` first in `handle_submission()`, before
  the hourly limit, the fields and the upload, in the order the community form
  uses. Without both keys there is no widget and no check on either form.
- **The domain test is `sfaf.org` or a subdomain of it**, so `notsfaf.org` and
  `sfaf.org.example.com` are both refused.
- **The 30-day cookie only prefills the address field now.** It is written after
  a request is saved, still signed and still re-checked against the domain, and
  it proves nothing. Old emailed links and the old address page posted from an
  open tab land on the form.

**What the gate was holding up, and was kept on Mark's word that the rest of the
form stay as it was:** the rich text description, the video URL field and the
FAQ set picker were each offered here, and not on the community form, because
the reader was staff behind a mailbox. **The set picker is the one with a cost**:
the community form refuses it because set names disclose programmes (see "FAQs
on the staff request form" below), and from 3.140.1 anybody holding this link
sees them. The description is still cleaned by the narrow `prose()` list and
every request is still a pending post somebody approves.

**No REST route, and this is the reason to keep it that way.**
`is_embed_request()` matches an exact string, so a new route would fail CORS
from sfaf.org. This hangs off a front-end query var on `template_redirect`, like
the cancel link and the .ics endpoint, which also means **no rewrite rule and no
flush**, so it works on an install updated by overwriting the folder.

**Everything from the browser is re-derived.** Every term id must resolve to a
term that exists; dates are parsed and compared back to what they parsed from,
so `2026-02-30` cannot roll into March; strings are capped and stripped of
markup; and the picture must be an attachment, be an image, and already be in
the calendar folder. **The status is named in the code**, never read from the
form, and `post_author` stays 0 because nobody logged in made it.

> **The submission is limited on the address, never the connection (3.125.0):**
> 30 saved requests an hour per address, typed from 3.140.1 and verified by the
> emailed link before it, and the upload 10 an hour per address, in a fixed window
> (`SFAF_Submissions::window_wait()` and `window_count()`), and the refusal
> names the minutes left and keeps what was typed. Until 3.125.0 it was 5 per
> link and 10 per client an hour, counting refused attempts too, and the client
> counter was the community form's own `submit_ip`: the office is one
> connection, so colleagues used up one allowance between them. A request that
> fails a field check is not counted. `SFAF_Submissions::allow()`, which every
> other limit still uses, SLIDES: each counted hit sets a fresh expiry.

**The picture chooser is not `wp.media`, and cannot be.** The frame needs a
logged-in user with `upload_files`, so on this page it would not open. It is
radio buttons over the same `SFAF_Media_Folder` query the editor's picker uses.
**Picking one sets the featured image**, because everything in that folder is
already an approved picture. Sending one of your own does not: see "Files from
people with no account" below.

**It is a picker rather than a grid** (3.65.0). Every picture in the folder was
drawn at once, which is fine at a dozen and unusable at two hundred. The closed
control shows the picture chosen or says none is; opening it gives a search box
and a scrollable list, one row per picture, each with **its file name visible**.
Two photographs of the same event look alike at 64px and the file is often the
only thing that separates them, and it is what the search matches. Search is not
needed at today's number and was built anyway, because retrofitting it into a
list control later is more work than including it now.

> **WITHOUT JAVASCRIPT IT IS STILL A COMPLETE CONTROL, and on this page that is
> not a nicety.** The form is reached by a link and used by staff who are not
> logged in to WordPress, so a control that posts nothing without scripting is a
> form somebody cannot finish, and nobody finds out from a screenshot. It is a
> native `<details>` full of radio buttons: the browser opens and closes it on
> its own and the radios post whether it is open or shut. Script adds the
> filtering and closes the panel on a choice, and creates none of it. The search
> box is hidden until portal.js can act on it, because a box that cannot filter
> is a control that lies, which is the same reason the notification picker's
> tabs stay hidden until they can be switched.
>
> It wears `.uc-picker`, the disclosure the notification picker and the teams
> screen already use, and it filters through the same `initFilterLists()`. What
> is new is the difference between a row of people and a row of pictures.
> `.claude/request-picture-picker-test.php` renders the control and parses what
> came back.

**Every request goes on the MarCom team (3.113.2), and the form does not ask.**
From 3.66.0 to 3.113.1 the requester ticked the teams that should be able to
edit it; Mark replaced that with one rule. `SFAF_Request::marcom_team()` finds
the team by NAME: the first, in name order, whose name with spaces and
punctuation removed starts with `marcom`. A site with no such team sets no team
and the request is still in the Pending queue for the admins.

- **The requester is not added to the team.** Nothing in `class-sfaf-request.php`
  writes a team's membership.
- **It is written through `SFAF_Teams::set_access_for_event()`**, the call the
  portal makes. `_uc_event_teams` is never touched from this file, and
  `request-form-test.php` asserts that absence.
- **It is written on a PENDING row, which is the point.** Access resolves at
  read time, so MarCom can open the request in caladmin before anybody approves
  it.
- **Found by name, so renaming the team breaks it.** There is no setting to
  point at a team; a team named "Marketing" would not match.

**"Do you want RSVPs for this event?" (3.113.2)**, Yes or No, No chosen, where
3.43.0 to 3.113.1 had a "People need to RSVP" tick. Yes stores
`_uc_rsvp_enabled`, puts the requester's address on the event's notification
list through `SFAF_Submissions::add_to_notify_list()` (a typed address, as
Approve's tick does) and switches off every choosable kind except
`SFAF_Request::RSVP_EMAILS`, `day_before` and `summary`. Because the switches
are per event, the registration alert and the cancellation alert are off for
everybody on the list until a manager turns them on. Nothing is sent while the
event is pending: both senders query `publish` only. The approval prompt hides
its registrations tick when the first address is already on the list, since
unticking it could not take them off.

**Hierarchy on both forms comes from the Subhead step** (3.66.0). Both forms
used the type scale and the scale is not flat; they reached for the **wrong
step**. A heading over a group of fields was set at `.uc-field-label`, 13/600,
which is the step the labels of the fields inside that group are already at, so
a heading and the thing it headed rendered identically and twenty fields read as
one column. Subhead, 16/600, sat unused between Field label 13/600 and Section
20/700, and `.uc-field-group-title` on a `<legend>` is that pair, declared once.
**No new size exists.**

**A section is one thing, spelled one way** (3.68.0). Every section on both
forms is a `<fieldset class="uc-form-section-group">` with a
`<legend class="uc-field-group-title">`, and **no section carries `.uc-field`**.
There were three spellings before that: an `<h2 class="uc-form-section">`, a
`<fieldset class="uc-field-group">` and a `<fieldset class="uc-form-section-group">`.

> **THE CASCADE FAULT THIS FIXED, AND IT IS THE RECURRING ONE.** Two of the
> staff form's six sections carried `.uc-field` as well, and
>
> ```
> .uc-request-card fieldset.uc-field   (0,2,1)   border: 0; padding: 0
> .uc-form-section-group               (0,1,0)   border-top: 1px; padding: 18px 0 0
> ```
>
> One class loses to one class plus one type. So the picture section and the
> team section drew no divider and had no top padding while the four `<h2>`
> sections beside them did, and the form read as an unbroken column of white
> boxes. **The remedy taken was to stop the reset matching**, by removing
> `.uc-field` from the sections, rather than raising the section rule: that
> class was written for a fieldset that IS one field, which is the Categories
> checkboxes, and a section never was one. `request-form-test.php` fails by
> name if a section takes it back.

**A section is a neutral panel, and that is what makes it allowed.** One tint,
one hairline, the same on every section of both forms. DESIGN.md's decoration
rule keeps colour where colour is the sole carrier of information; a surface
that groups carries none, so it must not look as though it does. It cannot be
read as a state, a category or a warning because every section has it.

**A section declares its own `display`, and that is not a detail** (3.68.1).
`.uc-form-section-group` is `display: flex; flex-direction: column`, which
stacks the legend above the fields inside the padding and keeps the panel's edge
unbroken. **There is no float anywhere in these rules, on purpose.**

> **THE SAME FAULT ONE LEVEL ALONG, AND IT SHIPPED.** A legend is placed inside
> its fieldset's top border by every browser, so 3.66.0 floated it to lift it
> out. **That float never ran:** the only two fieldsets carrying the rule also
> carried `.uc-field`, which is `display: flex`, and **float computes to `none`
> on a flex item**. 3.68.0 then took `.uc-field` off the sections to stop the
> reset above reaching them. The reset was `border`, `padding` and
> `margin-inline`, none of which mattered here; **the class carrying it was also
> the section's layout mode**, and removing it switched the float on for the
> first time.
>
> **A live float and the first field could not share a line.** Every first child
> of every section on both forms is `.uc-field`, `.uc-field-row`, `.uc-check` or
> `.uc-check-grid`, and all four are flex or grid containers. Each establishes
> its own formatting context, so it refuses to overlap a float and is placed
> beside it, and a flex item's `min-width: auto` stops it shrinking away. The
> heading rendered on the left with the first field in a roughly 40px column at
> the right. **Only the first child sits at the float's vertical position**,
> which is why every field after it was correct and made the fault look like a
> property of one field rather than of the section.
>
> **The remedy is to declare the layout mode rather than inherit one**, so a
> float on a child is impossible instead of merely inert.
> `.claude/section-layout-test.php` fails by name if a legend is floated again
> or if the section stops declaring a `display` of its own. It proves the rules
> and no geometry; `TESTING.md` 1.39 is the other half.

> **When a class is removed to escape a rule, ask what else that class was
> doing.** The reset was the reason and the `display` was the casualty, and
> nothing about the reset's three properties would have led anybody to it.

**The series is the first question, and it is what the picture chooser answers**
(3.68.0). It was the fifth, after the description and the categories, so a
requester met the picture chooser before being asked the thing that decides it.

- **Choosing a series shows that series' photo** on the picker's "nothing
  chosen" row and on the closed control, **only while no picture is chosen**.
  Picking one leaves both alone.
- **Nothing is copied.** The radio still posts 0. An event in a series with no
  picture of its own already resolves to the series photo every time it is
  displayed, so a copy would be a value that goes stale when the series photo
  changes, and an attachment id the server would have to check against the
  calendar folder again. `create_event()` has said this since the form existed.
- **It is not the code New Event runs, and cannot be.** caladmin's
  `initSeriesPrefill()` fills six fields through two hidden inputs and a
  wp.media preview; this page has no logged-in user, so it has neither, and its
  picture control is radio buttons over the calendar folder. The two screens
  share the QUESTION, the RULE that a filled field is never overwritten, and
  the data in `SFAF_Series::prefill_data()` and `SFAF_Series::image_url()`.
  They do not share a control, because they do not have one.

**A title WordPress invented is not a title.** WordPress sets an attachment's
title from its filename on upload, so a picture nobody titled comes back as
"harm reduction 2026 a" and reads as a caption. Given the file that is an exact
question rather than a guess: drop the extension, turn dashes and underscores
into spaces, compare. `looks_like_a_filename()` asks that first and keeps its
two older guesses as the net for a title somebody typed that reads like a file.
It was guesses alone until 3.65.0, and neither of them caught the shape the
function's own comment used as its example.

**The description is rich text from 3.46.0, and is sanitised on the way in.**
3.43.0 stripped markup from everything here and said why. Staff behind an
emailed link was a lower risk than that rule was written for, so the description
alone is prose now; the link went in 3.140.1 and the field stayed prose. What arrives is still a POST body whoever the form was drawn
for, so it goes through `SFAF_Submissions::prose()` rather than being trusted
because an editor drew it.

**Repeating is recorded in words and never as `PATTERN_META`.** Generation is a
creation-time action that makes N independent posts, so half-filling the pattern
from an unapproved request would put fifty-two events one button press away. The
approver reads the sentence and sets the schedule on the screen built for it.

**A request is marked in the queue, not given a queue.** Pending has meant "an
import that needs an image and a description"; a request arrives filled in and
needs reading. The row carries a badge and the requester's name, and the editor
carries a read-only panel with who asked, when, the repeat sentence and the
notes. **Two queues is one queue somebody stops checking**, and that held when a
third kind arrived: a community submission is a third badge, not a third queue.

> **WHAT KIND A ROW IS, IS ASKED RATHER THAN INFERRED.** The badge tested
> `'' !== _uc_request_email`, and that stopped being an answer the moment a
> second form wrote an address to the same key: every community submission would
> have read as a staff request. `SFAF_Submissions::kind()` is the one place that
> decides. It answers import first, because that is decided by another subsystem
> entirely and a row can only be one thing, and it falls back to the address
> test last, which is what keeps requests made before the marker existed badging
> correctly with no migration.

**Nothing is sent after the confirmation.** No reminder, no approval notice.
Chasing is a person's job, and a system that nags on somebody's behalf teaches
people to filter it.

**AN APPROVER IS AN ADMIN, OR AN EDITOR ON THE SUBMISSION'S REVIEW TEAM (3.111.0).**
See "A submission's reviewers" in section 5; until then nothing but the admin
role decided it, and the reasoning below is why the review team is a team and
not a list of addresses. There deliberately is no second list. Whoever holds Admin on the Users screen is
notified about requests and can approve them; adding somebody means giving them
Admin, and removing them means taking it away. A separate list of approvers
would be a second answer to the same question, free to disagree with the first
and certain to fall out of date.

### The repeat control is one control, and a request captures it without arming it

**BOTH FORMS THAT ASK "DOES THIS REPEAT" ASK IT THE SAME WAY** from 3.72.0.
`SFAF_Recurrence::render_control()` draws it and `SFAF_Recurrence::from_post()`
reads it back, and caladmin's New Event and the public staff request form both
call those two. Neither owns a copy.

**WHAT THE REQUEST FORM HAD INSTEAD, AND WHY IT WAS NOT ENOUGH.** Five options in
a select: it happens once, every week, every two weeks, every month, something
else. **"Every week" names no day.** So a requester picked a frequency, then an
end date sitting under a frequency that had not said what it was repeating on,
and whoever approved it read the notes to find out. "Tuesdays and Thursdays"
could not be said at all, and "the first Monday of the month" fell into
"something else".

**WHY IT IS ONE RENDERER RATHER THAN TWO THAT AGREE.** Two copies of a control
that writes a recurrence pattern would differ in **what somebody is ALLOWED TO
SAY**, and nothing would notice until a request arrived expressing a schedule
caladmin cannot store. That is the reasoning `SFAF_Rich_Text` was made a class
for, applied to the one other control in this plugin with its own grammar. The
reader moved with the renderer and had to: a second parser for the same field
names is free to disagree about what `repeat_mode=weekly` with no days ticked
means, and the disagreement surfaces as wrong dates at approval.

**THE PATTERN IS CAPTURED AND NOT ARMED. THIS IS THE PART TO PROTECT.**

A request stores what `from_post()` produced under **four keys of its own**,
`_uc_request_pattern`, `_uc_request_pattern_until`, `_uc_request_pattern_limit`
and `_uc_request_pattern_dates`. It **never** writes
`SFAF_Recurrence::PATTERN_META`, and nothing on that path generates a post.

> **WHY THE KEY NAMES ARE THE GUARANTEE.** Writing the real key would make an
> unreviewed request indistinguishable from a schedule a manager built. Every
> reader of `PATTERN_META` would start answering yes about a row nobody has read,
> and the schedule screen's generate button would be one press from creating a
> year of posts for an event still awaiting review. **An unapproved request must
> never put fifty-two events one press away.**

**THE APPROVER MEETS IT AS A STARTING POSITION.** Opening the event in caladmin
fills the control in from those four keys, with the summary saying how many dates
it would make, and **pressing Save is what creates them**. The prefill is offered
**only while the event has no schedule of its own**: the moment it carries a real
pattern or a recurrence group, it returns nothing. A prefill that kept
reasserting the requester's answer would silently undo an approver who had
deliberately changed it, on every reload, which is worse than not prefilling.

**AND HIDING THE FIELDS ON "IT HAPPENS ONCE" NEEDED NO CODE**, which is itself
the answer to why the old select did not do it. The shared control's script has
always hidden every panel when the mode is Never. A bare select and a bare date
input had nothing to hide and nothing hiding them.

### FAQs on the staff request form, and why the community form has none

**The staff form offers a FAQ set picker and a repeater, and they combine**
(3.52.0). Either is optional. When both are used the **set's questions come
first and the requester's are appended**, with no interleaving, and a question
already in the set is not asked twice: `SFAF_FAQ_Sets::fingerprint()` decides
that, the same comparison `apply()` uses, rather than a second rule on the form's
side.

**A SET IS COPIED, NOT LINKED.** That is `SFAF_FAQ_Sets`' existing decision
followed rather than a new one, and it is the answer to the question people
actually ask: **editing a set later changes nothing already submitted.** The
answers drift year to year, so a link would mean one edit silently rewriting
past events that were correct at the time. Nothing on a submitted event records
which set it came from, which is also what makes deleting a set harmless.

**The cap is `SFAF_FAQ_Sets::MAX_ROWS`, read from that class**, so the combined
list is bounded where every other FAQ list is.

**A set's rows are re-cleaned through the anonymous rule.** They were authored in
caladmin under `wp_kses_post()`, which is wider than anything a public form
accepts. Running them through `SFAF_Submissions::prose()` keeps one answer to
"what may arrive from this form" whatever the text's origin, and costs nothing:
the short toolbar cannot produce anything that list rejects. **Nothing was
widened to carry a set across.**

> **THE COMMUNITY FORM DELIBERATELY HAS NO SET PICKER, AND SIMPLICITY IS NOT THE
> REASON.** Listing the sets would tell a stranger what programmes this calendar
> runs. Set names are written by managers, for managers, about recurring
> programming, and this calendar carries HIV, substance use and trans health
> programming, so **the names are themselves the disclosure**.
>
> It is the same refusal that form already makes: an address naming an unknown
> series says the link is not right and does not list the series that exist. A
> picker would give away through one control what the other is careful not to.
>
> **The two forms differ because their readers do.** The staff form is behind an
> emailed token to an sfaf.org address, so whoever reads it already works here.
> Do not add the picker to the community form for consistency; the note in
> `SFAF_Submit` says so where somebody would otherwise add it.

### Files from people with no account

**The riskiest thing in the plugin, handled in one place both forms call.**
`SFAF_Uploads` is the whole of it. 3.43.0 refused to carry an upload at all and
was right to; the risk is handled rather than avoided now, and the reasoning
that made it a refusal is what the checks are built from.

**A submitted file is a WORKING COPY and is never the published image.** It
lands in `calendar-submissions/`, a different folder from the `calendar/` one
the pickers offer, and it is offered by no picker at all. The pending row shows
it, approval does not copy it, and the published picture is still chosen at
approval from the approved folder. **Nothing points at the submissions folder
permanently**, so it can be emptied at any time; a row whose file has gone shows
no thumbnail and nothing else changes.

> **The two folders must not overlap, and that is why the name is not a child.**
> `calendar-submissions/` sits beside `calendar/` rather than inside it. A
> submissions folder underneath would fall inside `SFAF_Media_Folder`'s own
> anchored prefix, so every raw upload would appear in the caladmin picker,
> which is the one thing the split exists to prevent. Both prefixes are anchored
> at the front, so `photos/calendar-submissions/` is neither of them.

**The order of the checks is the design**, and `store()` numbers them 1 to 13.
Each runs only on input the previous one has narrowed, so nothing expensive or
credulous happens to a file that was never going to be accepted. The two that
carry the most weight: the **rate limit comes before the file is touched**,
because otherwise the work is the denial of service; and **`is_uploaded_file()`
comes before anything reads the path**, because without it a crafted request
naming a local file would have the rest of the routine copy that file into the
media library.

**Nothing the browser says is believed.** Not the name, which is discarded and
regenerated from the type that was found; not the claimed MIME type; not the
reported size, which is read from disk instead. The type is decided by
`getimagesize()` and confirmed by `finfo` against the same list, because a file
crafted to fool one reader is far easier to make than one that fools both.

**Four formats, and no SVG.** An SVG is a document: it carries script and
external references, and it would be served from our own domain, so accepting
one from an anonymous form is accepting stored XSS. There is no setting that
adds it.

### The community submission form

**`SFAF_Submit` is not the request form with the email check removed**, even
though from 3.140.1 the request form has no email check either. Its address must
be an sfaf.org one, and its questions assume a colleague
who knows what a series and a venue are. This has no gate at all, the submitter
is a stranger, and the questions are the ones a stranger can answer. The two
share `SFAF_Submissions` and nothing else.

**The URL names the series, and that is the whole of the configuration.**
`/?uc_event_submit=cycle-to-zero`. A series record already carries a name and an
image, so pointing the form at one gives it a heading, a banner and the series
every submission joins. **A second campaign is a URL and a series, not another
build**, and there is deliberately no separate banner setting, because a second
place to put the picture is a second place for it to be wrong.

- **An unknown slug says the link is not right and stops.** Listing what exists
  would turn a submission form into a directory of every campaign the calendar
  knows about.
- **No REST route**, for the same reason the request form has none.
- **The status is named in the code** and `post_author` stays 0.
- **Cost and age are closed lists with one escape each**, not open boxes, and
  the list is read by the control and the validator so a value the form offers
  is exactly a value the validator keeps. The stored value is the WORDS, not
  the key: a key is a form's private business and everything that reads these
  is showing them to somebody.
- **Cost is REQUIRED and has no "not saying" entry**, and the escape's box is
  required when the escape is chosen. An event either costs something or it
  does not, and Free is worth saying because it is the question people ask. The
  list's first entry is a disabled prompt, because a required `<select>` whose
  first entry is a real answer pre-selects that answer.
- **FAQs and a capacity come with the submission.** The FAQs use the editor's
  repeater and land on the event's own FAQ meta, so they review like any other
  field; their answers take the NARROW allow-list, never `wp_kses_post()`. The
  capacity records what was asked for and **does not switch registration on**,
  because whether this calendar takes the registrations or the submitter's own
  link does is a decision taken at approval.
- **The event contact is three fields and is public. The submitter's own name
  and address are two fields and are not.** Different keys, different labels,
  and only the first is readable from a template.
- **One tick joins them, and it copies in one direction only.** "Use my name
  and email as the contact on the event page" hides the three fields and makes
  the submitter's own details the public ones, which is the truthful answer for
  most submitters. **The default is off**, so nothing anybody typed becomes
  public because a control was left alone, and **nothing ever copies the other
  way**: the public contact is what prints on the page, the submitter is who we
  reply to and who gets the registrations, and the second must never be set from
  the first. The copying is done by `validate()` rather than by the browser,
  because a hidden field posts nothing and because the answer then has to be the
  same with no script at all. No phone comes with it: the form never asked the
  submitter for one.
- **The picture chooser is on this form too, from 3.74.0**, filtered to the
  series the URL already names. See "One picture chooser". A chosen folder image
  becomes the event's thumbnail; an upload still does not.
- **Who should get RSVP updates? (3.118.0), the same control on both request
  forms**, `SFAF_Submissions::render_rsvp_updates()`: the requester's address,
  read-only (on the community form it follows the Your email box above it), and
  one more address, `rsvp_updates_extra`, read by `clean_rsvp_extra()`. No email
  switches on either form: they belong to the whole event's list. About you's
  email is one address again, the submitter's own, stored where every reader
  looks (`SFAF_Request::META_EMAIL`); with one more address the pair goes to
  `SFAF_Submit::META_NOTIFY_EMAILS`, which `notify_addresses()` reads, capped at
  `MAX_EMAILS` for submissions from before 3.118.0. **The confirmation goes to
  the submitter only.**
- **The staff form keeps 3.113.2's rule for the requester**: a yes puts them on
  the list with only the day-before count and the two-hour list on. The one
  more address **waits for Approve** in `META_NOTIFY_EMAILS`, as the community
  form's do, because the list is sent registrant names and addresses.
- **Approve offers `SFAF_Submissions::approval_offers()`**: the request's
  addresses not on the list yet, when the event takes RSVPs or the requester
  named somebody besides themselves, so an extra address is never lost because
  RSVPs are switched on after approval. The dialog and the save ask the same
  method. Until 3.118.0 the tick needed RSVPs on, which a community submission
  never has, and it checked only the first address, so a staff request's
  second address would have been neither shown nor added.
- **An online event on the community form (3.118.0)**: "This is an online
  event" hides the place (its fields post nothing) and lifts the street's
  requirement (`'when' => venue and online empty`); the save calls
  `SFAF_Online::set( $event_id, true )`, which clears the place. The meeting
  link is added in caladmin.
- **A submitted address does not create a venue.** The venue list is offered
  first; the parts are stored as the submitter's answer, and promoting one is a
  decision taken at approval by somebody who knows it will be used again.

**THE PUBLIC CONTACT IS STORED TWICE AND ONE READER DECIDES.** 3.47.0 replaced
`_uc_public_contact`, a single open box, with `_uc_contact_name`,
`_uc_contact_email` and `_uc_contact_phone`. The old key is still read, because
events submitted on 3.46.0 had one, and schema 14 (3.111.0) copied each into
Contact's Name where the three were empty. `sfaf_event_public_contact()` is the single reader: **the three-part answer
wins where it exists**, and anything that wants to show what a submitter gave
asks that function rather than a meta key. The pending row read the old key
directly for nineteen releases and rendered an empty line for it.
**The event page prints `sfaf_event_public_contact_html()` (3.113.1)**: the same
line, escaped, with the email address a `mailto:` link. The emails keep the
plain line. The 3.46.0 single box is linked only when the whole of it is one
address.

### Cost, Age range and Contact, on every event (3.111.0; the Listing detail card until then)

**Cost is in the Registration card, and Age range and Contact (name, email,
phone) are in Event details, on Add event and Edit event alike.** Until 3.111.0
they were the "Listing detail" control in the Other details card, drawn only
when one of them already had a value, so an event nobody had submitted could not
be given a cost at all. The keys are the ones the community form writes and the
event page reads: `_uc_cost`, `_uc_age_restriction`, `_uc_contact_name`,
`_uc_contact_email`, `_uc_contact_phone`.

| Field | Card | Meta | On the event page |
|---|---|---|---|
| Cost | Registration, first, whatever the event does about registering | `_uc_cost` | "Cost" line |
| Age range | Event details | `_uc_age_restriction` | "Ages" line, only for one of the three ranges |
| Contact | Event details | the three `_uc_contact_*` keys | "Contact" line, through `sfaf_event_public_contact()` |
| Venue website | Location | `_uc_venue_website` | "Venue website", not on an online event |

- **`render_listing_fields()` and `save_listing_fields()` in `SFAF_Portal`** draw
  and save them. Each part posts its own marker (`uc_cost_present`,
  `uc_details_extra_present`, `uc_venue_site_present`), so a screen that draws
  one cannot blank another; an emptied box deletes its key.
- **Cost is 40 characters, and a longer stored cost that nobody changed is
  kept.** Values from before could be 120, and cutting one because its event
  was saved for another reason would change what the page says. A changed value
  is cut to 40. The community form's "Something else" box is 40 too.
- **The email is sanitised as an email**, and one that is not an address is
  dropped rather than published.
- **The event page labels the three lines** "Cost", "Ages" and "Contact", after
  the place, and a blank field draws no line: an event with no cost given is
  not a free event.

**THE OTHER DETAILS CARD IS GONE, AND SO IS THE CATCH-ALL.** It drew whatever no
card claimed, and the only thing it ever held was this control. The 3.2.0
guarantee, that a field on the shared list cannot vanish from the editor, is
held by `.claude/notifications-card-test.php` instead: it fails when a manager
field the editor can offer is placed by no card.

**SCHEMA 14 MOVED THE TWO OLD KEYS, ONCE** (`sfaf_migrate_other_details()`,
under its own option like the capacity pass):

- `_uc_public_contact`, the single box from before 3.47.0, is copied whole into
  Contact's Name where all three are empty, then deleted. The page prints what
  it printed, and it can be edited. Where the three already had a value, both
  are left alone.
- `_uc_rsvp_url`, the community form's registration link, becomes the event's
  Register on another site link (`_uc_reg_url`), and the event is switched to
  another site when it takes no RSVPs here and has made no choice of its own.
  **An event taking RSVPs here keeps doing so**, with the link waiting in the
  Registration card. The old key is deleted only once the new one holds the
  value.

The community form's registration link has been written as Register on another
site since 3.111.0, so nothing writes `_uc_rsvp_url`; `sfaf_event_rsvp_url()`
still reads it and finds nothing.

### Age range is one of three (3.112.1)

**All ages, 18+ or 21+, from `SFAF_Submit::age_ranges()`, the one list** every
control (Event details, the community form), every validator and the public
reader `sfaf_event_age_restriction()` read. Stored in the list's spelling; an
empty choice stores nothing and is never required to publish. `age_value()`
accepts any case and spacing ("All Ages", "18 +") and answers '' for anything
else.

**A value typed before 3.112.1 that is not one of the three is left in the meta
and shown nowhere**: the reader answers '' for it, so the event page has no
Ages line and the select shows its prompt. **A save does not delete it**,
because the select never showed it and a form may only speak for what it
offered; choosing a range replaces it.

### What the public forms collect, and where each lands (3.111.0)

**The rule: every field a form collects has a home on the editor and a place it
is shown, or it comes off the form.** Audited field by field in 3.111.0.

| Field | Staff request | Community | Editor | Shown |
|---|---|---|---|---|
| Title, description, date, times | yes | yes | Title, Event details, Schedule | event page |
| Series | chosen | from the URL | the series card | event page |
| Categories, organizers | yes | organizers from the series | Classification | event page, filters |
| Team | yes | no | Team and access | caladmin |
| Place, venue, address | yes | yes | Location | event page |
| Venue website | no | yes | Location, from 3.111.0 | event page |
| Picture | picker or upload | picker or upload | Event details; an upload is filed at approval | event page |
| Any other pictures | removed in 3.111.0 | removed in 3.111.0 | none | none |
| Video | yes | no | Event details | event page |
| RSVP, capacity | yes | capacity only | Registration | Register, Full |
| Registration link | no | yes | Registration, Register on another site, from 3.111.0 | Register button |
| Cost, age range, contact | no | yes | Registration and Event details, from 3.111.0 | Cost, Ages, Contact |
| FAQs | set and rows | rows | FAQs | event page |
| Repeat | yes | no | the series screen's schedule; read-only on the request panel (the staff request line) | event page, once generated |
| Notes | yes | yes | read-only on the request panel | caladmin only |
| Who sent it | name, email, one more for RSVP updates | name, email, one more for RSVP updates | read-only on the request panel; the approval dialog | caladmin only |

**Kept different, on purpose:** notes, the sender and the repeat are messages
to whoever approves, not facts about the event, so the editor shows them
read-only rather than as fields. **The staff form has never asked for cost, age
range or contact**, and 3.111.0 did not add them: the brief said "as today", and
today they are the community form's.

**"Any other pictures" came off both forms.** Nothing used them: no picker
offered them and approval filed none. Pictures already sent through it stay in
`calendar-submissions/`, listed on the Images screen under Submitted and deleted
with a rejected submission; `SFAF_Submit::extras()` still reads them.

**Every helper line on both forms is one sentence that says what to do**, which
`.claude/release-31110-test.php` reads off the rendered forms.

### Approving a submission asks two questions, once

**One dialog, two ticks.** Both decisions are about the same person at the same
moment. Two prompts in a row is how a manager learns to press the second without
reading it.

**Until 3.48.0 neither form sent anything after its confirmation**, and both said
so deliberately: chasing is a person's job, and a system that nags on somebody's
behalf teaches people to filter it. That still holds for "still waiting". It does
not hold for **"it is live"**, which the submitter cannot learn any other way and
is the thing they are waiting to hear. It is still a per-event tick rather than a
hook on the status, so an event published by any other route sends nothing.

> **THE SECOND TICK SENDS REGISTRANT DATA OUTSIDE SFAF, AND THAT IS THE
> DECISION RATHER THAN AN OVERSIGHT.** It puts the submitter's address on the
> event's notification list, which already accepts typed addresses for people
> with no account here. That list carries TWO messages and they get both: the
> **registration alert**, naming who just registered and how many places are
> taken, and the **morning-of summary**, which lists everybody registered by
> name and email address. It is ticked by default because an organizer who does
> not receive their own registrations has a real problem. The label says both
> things rather than saying "registrations", because the person deciding has to
> be told what it actually sends.
>
> **Offered only when the event takes RSVPs (3.113.1)**, by
> `sfaf_event_takes_rsvps()`. With RSVP off there are no registrations to send,
> and Approve approves; the route ignores the tick on such an event too.

- **A typed address, treated as one.** `user_id` 0, no caladmin link offered, no
  capability inferred. One more entry on an existing list rather than a
  mechanism of its own.
- **Idempotent, and case is not a second person.** Approving twice leaves one
  entry.
- **Both answers are re-derived from the event at approval.** The POST carries
  two ticks and nothing else: no address, no name. An address arriving in the
  request would be an address anybody who can reach that route could nominate,
  onto a list that is sent people's names and addresses. That is why the
  community form's extra addresses are read back through
  `SFAF_Submissions::notify_addresses()`, which re-checks every one and applies
  the cap again whatever is in the database.
- **The prompt names every address it is about to add.** One tick can put five
  people on a list carrying registrant names, and somebody cannot decide about
  a set they cannot see. `$listed`, which decides whether the published notice
  says "you will start getting mail", still means the SUBMITTER and only the
  submitter: that message goes to the first address and speaks for it alone.
- **No usable address means neither question is offered**, and the prompt says
  so. A tick that cannot do anything still reads as a promise that it did.
- The prompt is a plain panel that portal.js lifts into a `<dialog>`, and its
  inputs carry `form=` so they still post from inside it. With no JavaScript it
  stays beside the button and works exactly as it reads.

### A submission has no author, and that is the decision

**Nobody is logged in when a public form runs, so `post_author` is 0 on every
staff request and every community submission.** That was recorded as
deliberate, and 3.47.0 kept it after the alternatives cost a release.

> **WHY NOT A SYSTEM ACCOUNT, AND WHY NOT THE APPROVING ADMIN.** A system user
> is a new principal to secure: it owns events, appears in every people picker,
> and can be granted capabilities by anything that iterates users. Assigning to
> an admin puts a name against work they did not do, which is the same mistake
> as the badge that read "Staff request" on a stranger's submission, and makes
> "My events" claim a row nobody created. Authorless is honest. The cost is
> that queries have to cope, and the cost is exactly two places.

**Both of them are places that asked an author-shaped question of a post that
has no author, and both shipped as faults.**

- **THE PENDING QUEUE FILTERED ITSELF BY AUTHORSHIP.** It passed no scope, and
  an unset scope in `query_events()` means "your own plus your teams'", so every
  submission was excluded from the one screen built to review them and was
  reachable only by the link in its own notification email. It passes `'all'`
  now, through `pending_query_args()`, which the screen and its nav badge both
  read so the badge cannot count a different set from the list. It was the
  3.19.0 scoping; the 3.35.0 per-event gate is asked per route and was never
  involved, and the status was `pending` throughout.
- **THE ORPHAN ALERT REPORTED EVERY SUBMISSION.** "Nobody has been given this
  yet" and "whoever had it has left" are different states.
  `event_is_orphaned()` exempts a submission that is **awaiting review**, and
  only that: an APPROVED one with no owner still fires, because publishing
  without giving it an organizer is precisely the case the alert exists for.
  The status is the signal, so nothing extra is written and nothing needs
  cleaning up.

> **THE COMMENT ON THAT SCOPE DESCRIBED A CHECK THAT DOES NOT EXIST.** It said
> an unset scope shows everything to anyone who may view all. There is no
> `can_view_all()` on that path and there never was, so the next caller read the
> comment and omitted the argument. A comment describing a capability check that
> is not in the code is worse than no comment.
> **BOTH KEYS OR NO WIDGET IS DRAWN AT ALL.** The panel at Events >
> Integrations > Cloudflare Turnstile takes a site key and a secret, and with
> either one missing the form renders and submits with no challenge on it,
> protected only by the honeypot and the rate limits. Nothing announces this:
> the form still works, and the only place it shows is that panel. Put both keys
> in before the community form's address is shared with anybody.

- **Turnstile stands in for a mailbox**, here and on the staff form from 3.140.1,
  and is never the only protection: the
  honeypot still runs, both rate limits still count, every field is still
  validated, and the result is still a row somebody has to approve. It **fails
  open on a Cloudflare outage**, which is only tolerable because of that list. A
  missing token is still a refusal.

**What is internal and what is public, decided per field.** The submitter's own
name and address are kept for reaching them and are read by no template. The
contact line is public, because they answered it knowing that. **Cost is free
text, blank by default, and absent rather than empty when blank**: an event with
no cost given is not a free event, and inventing "Free" would put a claim on the
page that nobody made.

> **A public value nobody here can correct is worse than no value.** The four
> lines a submission adds show on the event editor wherever one of them has a
> value, through the shared manager field list. Without that, a submitter's typo
> would sit on the calendar permanently, because the form that wrote it is not
> somewhere they can go back to.

**Anonymous prose is narrower than staff prose, and that is deliberate.**
`SFAF_Rich_Text::sanitize()` is `wp_kses_post()`, which is the right rule for
somebody with an account. `SFAF_Submissions::prose()` allows exactly what the
toolbar can produce: `p`, `br`, `strong`, `b`, `em`, `i`, `ul`, `ol`, `li`,
`h3`, `blockquote`, and `a` with `href` and `title` on http, https or mailto.
**No `img`, no `style`, no `class`, no `id`, no `target`.** None of them can be
produced by the control, and every one is a way to reach outside the box the
prose is drawn in.

### The current month is the floor, and it is clamped where the value is read

The public calendar never shows a month earlier than the current one, in any
display mode. `SFAF_Shortcodes::normalize_month()` clamps it, and that is the
one place the REST route, the ajax month loader, `month_grid_days()` and
`render_calendar_block()` all pass through.

> **Clamp where the value is normalized, not on the route.** The month rides a
> parameter, so before 3.45.0 anything could ask the route for `2019-03` and get
> a payload built for it, with a working grid and a previous-month control to
> keep going. Clamping on the route would have left the ajax loader open.

**Clamped, never refused.** An out-of-range month comes back as the current one
and the response names the month it built. A 400 would be correct and would
break any bookmark of a month that has since passed.

**Two things it must never reach**, and neither calls it: the single event page,
because a past event reached by direct link is a URL rather than navigation and
people arrive there from bookmarks and old reminder emails; and caladmin's
Events list and Archived view, which are staff screens that need the past.

### The filter bar is three rows, each on its own switch

**One switch became three in 3.50.0.** `show_filters` was all or nothing, and
neither answer fitted the cases that come up: a block scoped to one series on
that programme's page wants none, because the block is already the answer; a
block scoped to an organizer wants the SERIES row only, so a visitor can move
between that organizer's programmes.

`SFAF_Shortcodes::filter_rows_available()` is the one list, and it is also the
render order: **category, then organizer, then series**, which is the order a
visitor asks the questions in.

| | Attribute | Means |
|---|---|---|
| new | `filters="category,series"` | exactly those rows |
| new | `filters="none"` | no rows |
| old | `show_filters="no"` | no rows |
| old | absent | all three |

**An absent `filters` falls back to `show_filters`, and that is what keeps every
snippet already pasted on sfaf.org working.** `none` has to be a word for the
same reason: an empty attribute already means "not stated".

> **THE PLUGIN DOES NOT DECIDE A CONTROL IS REDUNDANT AND HIDE IT.** A block
> scoped to one organizer that asks for the organizer row gets the organizer
> row. Whoever generated the block can see the page it is going on and this code
> cannot. The tempting "helpful" version of this was planted as a fault and is
> asserted against, because the combination tests alone did not catch it: every
> block in them is unscoped, so the condition never fired.

**Everything filters through the query, never by hiding rows.** Client-side
hiding only ever sees the page already downloaded, which is what made both the
old search and the old category filter wrong past page one, and the count wrong
with them.

**The scope clamp is unchanged and now covers three parameters.**
`effective_category()`, `effective_organizer()` and `effective_groups()` each
keep a visitor's choice inside what the block was scoped to, so a hand-written
`active_category`, `active_organizer` or `active_groups` reaches nothing the
block does not already contain. It holds with the row switched off entirely,
which is the case such a parameter is actually aimed at.

**No new REST route.** The extra parameters ride the existing embed route,
because `is_embed_request()` compares the route string exactly and a second
route would match none of preflight, the response headers or the
`rest_pre_serve_request` fallback. Same route, more parameters, same headers.

**The sidebar has no filter bar in any configuration** and returns before one is
built. That is not an exception to the toggles: it is a different shape, with a
count rather than a page size and no pagination.

### An event has several organizers, and every writer sets them in one call

**They are equal, with no lead organizer** (3.40.0). `uc_organizer` has always
been multi; what limited an event to one was the controls. `for_event()` returns
them name-ordered through one method, so two surfaces cannot name the same
event's hosts in different orders, and `phrase()` joins them as "A, B and C"
with **no serial comma**, which is AP style for a simple series.

**No tie-break was needed and none was invented.** A category's first
alphabetically supplies the card colour and the placeholder tile. An organizer
carries no colour and no icon, so nothing downstream has a decision to make.

**THE WRITE RULE: one `wp_set_object_terms()` call with the whole set, never one
per id.** It REPLACES by default, so a call inside a loop keeps only whichever
ran last. That is the 3.8.0 categories fault and the 3.40.0 organizers fault,
and `.claude/organizers-test.php` now asserts it against every writer by name.

**The lesson is the sequencing, not the fault** (3.84.0). 3.40.0 fixed every
surface that existed then. The staff request form's organizer field was added in
3.76.0, thirty-six releases later, and was written as a single select, because
the person adding a field reaches for the shape the form already uses rather
than for a decision recorded elsewhere. **A settled decision does not propagate
to code written after it.** The two public forms were the last single-organizer
surfaces and neither could ever have dropped a STORED organizer, because both
create a pending event and neither edits one; what was lost was what the
requester said, before it was ever stored.

The community form has no organizer question at all, deliberately: it is reached
at a series' own address by somebody outside SFAF, who is in no position to
guess which programme is putting an event on. It **inherits** every organizer
the series lends: the series' default organizers when it names them (3.103.0),
read off the series' most recent event otherwise. Inheriting only the first put
a co-hosted submission under one team's filter and not the other's.

**AND IT INHERITED NOTHING AT ALL UNTIL 3.85.0, BECAUSE THE EVENT WAS ITS OWN
SOURCE.** `create_event()` added the new event to the series and then asked
`organizers_for()`, which answers from the series' MOST RECENT EVENT and counts
`pending` among the statuses it reads. A submission is pending and dated in the
future, so the newest event in the series was the submission itself, holding no
organizer yet. It read its own empty set and wrote nothing, every time, from
3.76.0. **The write was correct throughout**, which is why reading it in
isolation found nothing: the fault was the order, and the resolve now happens at
the top of the method before anything is inserted or joined.

**THE GENERAL SHAPE, worth more than this instance:** a derived value must be
read BEFORE the thing being created joins the set it derives from. Anything that
asks "what does this group look like" after adding a member to the group is
asking a question the member has already changed.

**An organizer is required from 3.85.0**, on the server, and the rule is about
DIRECTION rather than state, which is what protects the hundred published events
that have none. `SFAF_Organizers::requirement()` is the only place that decides:
an event that HAS organizers cannot be saved with none; a new or unpublished one
being published with none is saved and not published; and an event that had none
and still has none is left exactly as it is, published included. A flat refusal
would block somebody fixing a typo over a field they did not come to change.

### Organizers and groups are one control, in the top layer (3.85.0)

**TWO DROPDOWNS ASKED WHAT IS ONE QUESTION.** Programa Latino exists as both an
organizer and a series, so the two lists could show what reads as the same name
twice with nothing to tell them apart. **The headings are what tell them apart**,
which is why the panel is grouped rather than one list of thirty-four names.

**IT IS A `<details>`, AND IT WAS A POPOVER FOR ONE RELEASE (3.86.0).** The
popover version opened in the top left corner of the viewport on sfaf.org. It
was `position: fixed` at 0,0 until a script moved it from the popover's `toggle`
event, and it was HIDDEN by `:not(:popover-open)`, a selector a browser without
the API discards along with the whole rule, so the panel could also stand open
permanently. Two failure modes, one dependency.

> **A CONTROL THAT OPENS MUST NOT DEPEND ON A PLATFORM FEATURE OR ON SCRIPT.**
> `<details>` and `<summary>` open everywhere with nothing running, and absolute
> positioning inside a relative wrapper has placed elements under other elements
> since CSS 2. That is the whole mechanism now. The script adds light dismiss,
> Escape and the reordering: things a menu wants and a `<details>` lacks, none of
> which are how it opens.
>
> **It was never CSS anchor positioning**, which this plugin has never used. The
> diagnosis mattered because the remedy differs: this needed the dependency
> removed, not a fallback bolted beside it.

**A CLOSED `<details>` DOES NOT HIDE AN ABSOLUTELY POSITIONED CHILD.** Measured:
the panel rendered 700x184 with the control shut, because out-of-flow content
escapes the content skipping a closed `<details>` does.
`.uc-who:not([open]) .uc-who-panel { display: none; }` is the remedy and it is a
plain attribute selector.

**TWO COLUMNS, ONE THIRD AND TWO THIRDS, HELD BY THE GRID.** Narrowing can take
the right column from twenty-five names to two, and a template sized by its
contents would jump on every tick. `1fr 2fr` does not care what is left inside
it. The stack breakpoint is a CONTAINER query, because the block is embedded in
a column it does not control and a media query about the window is a lie there.

**What the top layer gave and this does not** is escaping an ancestor's
`overflow: hidden`. The filter bar has none, and a control that is occasionally
clipped is a better failure than one that is reliably in the wrong corner.

**THERE IS NO APPLY BUTTON, AND THE COST OF THAT IS NOT THE REBUILD** (3.87.0).
Every filter on this bar applies as it is pressed, so a button that repeats what
already happened is one people press twice and then distrust. It lives inside
`<noscript>`, so it is absent rather than hidden for anybody with script, and is
still the entire no-script path.

> **THE PANEL HAD TO SURVIVE ITS OWN REDRAW.** `reloadBlock()` replaces the whole
> block and the server renders the control CLOSED, because a `<details>` is
> closed unless it says otherwise. While Apply did the reloading that was
> invisible. With every tick applying, the panel shut on the first box and
> ticking two was impossible. The open state is carried across the swap.

**AND IT IS DEBOUNCED AT 350ms**, longer than the search box's 250ms on purpose:
a search is one field typed continuously, and this is several separate decisions
with longer pauses between them. Narrowing and relabelling stay instant, because
they are local and cost nothing; only the whole-block redraw waits.

**THE NARROWING IS ONE-WAY AND DERIVED FROM EVENTS.** Nothing stores a group's
organizer for this: an organizer is a property of the EVENTS in it. A series'
default organizers (3.103.0) are what a NEW event is given, not a statement about
the group, so the filter does not read them. `who_counts()` reads them off the
published, non-private events in each group as it counts, so a group appears
under every organizer that runs anything in it, and a collaboration appears
under both. Selecting organizers hides non-matching groups; selecting groups does NOT
narrow the organizers, because then each would hide the other's options and
neither list could be trusted to be complete.

**A GROUP WITH NO ORGANIZERED EVENTS IS ALWAYS SHOWN**, and this is the rule
most likely to be "tidied" later. An empty list is missing information, not a
statement that the group is not that organizer's. On the current data it is
roughly a third of the groups while the hundred are being set by hand, so hiding
them would empty most of the list and read as a broken control. **A ticked group
is never hidden either**, or a filter runs with nothing on screen to clear it by.

**THE LIST REORDERS ON OPEN, NEVER ON CLICK.** Selected items sit at the top; a
list that moves the row just ticked out from under the cursor makes the next
click land on something else. The server emits the order for the state it
renders and the script reorders only when the panel is next opened.

**THE FILTER BAR NOW WORKS WITH SCRIPT OFF, WHICH IT NEVER DID.** There was no
`<form>`, no submit and no `<noscript>` anywhere in the file: the search box, the
organizer select and the group checkboxes were all read by JavaScript. "The
calendar works without script" was true of the LISTS and was never true of the
FILTERS. There is a real GET form round the bar, Apply is a real submit inside
`<noscript>`, and the script intercepts exactly as `initLoadMore()` does.

**THE CATEGORY IS CARRIED BY THE BUTTON THAT SUBMITS, NEVER BY A HIDDEN FIELD**
(3.98.1). A hidden field is sent by whichever control submits, so the bar's
hidden `uc_cat` carried the category the page was RENDERED with even when the
thing being pressed asked for a different one, and with script off a pill press
reloaded the category already on screen. Only the activating submit button sends
its own name and value, so each pill carries `name="uc_cat"` with its own slug,
"All Events" carries an empty one, and Apply carries the one already chosen.
There is exactly one `uc_cat` in the address whatever is pressed.

> **AND EVERY BUTTON ON THIS BAR SAYS ITS TYPE.** The pills had none, which
> makes a `<button>` a submit button, so from 3.85.0 a press filtered the block
> in place and then reloaded the page on top of it. Both scripts prevent the
> default in the pill handler; the type is written down so the next reader sees
> a decision rather than a default. `form-owner-audit.php` asks for the type as
> well as the owner now, and `filter-submit-live.php` presses every control on
> this bar in headless Chrome under each script in turn.

**THIS MADE GROUPS A FIRST-LEVEL FILTER**, undoing the staging that kept them
hidden until a category was chosen so that nobody was looking at two taxonomies
at once. Merging necessarily ends that, because the organizer half was always
first-level. `render_group_row()` has no caller and is kept one release.

### The list view is a table of rows (3.91.0)

**Thumbnail, title, date and time, venue.** It replaced the card rather than
joining it: no large image, no excerpt, no footer button, and no second list
layout to maintain. **No description column**, because a paragraph per row is
what makes rows tall and is the one thing that undoes the density.

**A GRID OF DIVS, NOT A `<table>`, AND THE REASONS ARE STRUCTURAL.** Both
scripts append rows into a div, and a `<tr>` appended into a div is nothing; a
real table meant changing the container and the append target in `calendar.js`
AND `embed.js`, which is the split that has cost five faults. A table also
cannot restack on a phone without scrolling sideways. **The class stays
`uc-event-card`**, so every existing selector in both scripts keeps matching.

**THE CARD CHROME IS TURNED OFF BY NAME**, not left to be wondered about:
`.uc-event-card` still supplies a ground, an 18px pad, a radius, a border and a
lift shadow, and nine of those stacked is the boxiness this replaced.

**Three widths, measured**: 900x90 with four columns at 1100px; at 700px the
venue moves under the title, because the fixed date and venue tracks were
squeezing it to 170px; at 380px everything stacks beside a 72px thumbnail. The
DOM order never changes, so the reading order is the same in all three.

### The month tile shows the whole title (3.91.0, reversing 3.89.0)

**3.89.0 cut it to one line with an ellipsis** and offered the hover preview as
where the full title lived. That was wrong: **a column of ellipses tells nobody
what anything is**, and hover neither helps somebody scanning nor exists on a
phone. The title wraps to as many lines as it needs.

> **A FALLBACK THAT REQUIRES AN INTERACTION IS NOT A FALLBACK FOR SCANNING.**
> The hover preview is a good thing and was the wrong argument for hiding
> content from the only view that shows a whole month at once.

**The time sits under the title**, because pinned beside it the time takes width
the title needs and forces wrapping the title did not need.
`.uc-day-event-text` is what lets those stack, and removing it in 3.89.0 is why
that release had no other option.

### An event on the month grid is a line, not a card (3.89.0)

**A dot, the title, the time**, at 21px a row, measured. Each event was a
bordered box with a 32px picture, a title clamped to two lines and a time on its
own line, which cannot be shorter than 42px; nine on one Wednesday pushed the
rest of the month off screen.

**FOUR THINGS KEEP NINE LINES READABLE AND NONE OF THEM IS A BORDER**, which is
the part to preserve if this is ever adjusted: the dot acts as a left margin so
the titles form a column, one line each keeps the rhythm uniform, the time is
right aligned so the times form their own column, and the hover is the whole row.
Remove any one of those and it becomes nine undifferentiated lines of text,
which is not an improvement on nine boxes.

**THE DOT IS NOT THE ONLY CARRIER OF THE CATEGORY.** The name is emitted beside
it as text in the accessibility tree. Colour alone cannot state a fact, which is
recorded elsewhere in this file and is why the hidden span is not redundant.

**A TITLE THAT WILL NOT FIT IS CUT, NOT WRAPPED**, because wrapping is what made
the rows enormous and uniform height is what makes a stack scannable. Nothing is
lost: the hover preview, the event page and the accessibility tree all have the
whole title. **The day panel wraps**, because it is full width and showing the
whole title is the reason that panel exists. One rule, two contexts, opposite
answers.

`sfaf_day_event_thumb()` is kept for one release with no caller, because the
line treatment is the part most likely to be reversed.

### A stored id that no longer resolves is treated as absent (3.90.0)

**A DELETED PICTURE USED TO PIN A SERIES TO NOTHING.** `SFAF_Series::image_id()`
read the stored attachment id first and never asked whether it still resolved.
Replace a series' picture and the meta pointing at the old one stays; a stale id
is truthy, so it won, `image_url()` ended at a dead attachment, and the tag
fallback never ran. Every surface went dark at once while a correctly tagged
picture sat in the folder unused.

> **AN ORDER PROBLEM, NOT AN EMPTY STATE.** The investigation before it concluded
> nothing was tagged and was wrong. When a chain has a preferred source and a
> fallback, ask whether the preferred one still ANSWERS, not just whether it is
> set. A truthy pointer to something gone is the shape to look for.

**FALL THROUGH, DO NOT CLEAR.** Deleting the stale meta on read would turn a
read into a write, fire on the public calendar for every visitor, and destroy
the only record of what the series was pinned to before anybody could look at
it. A picture that is still there still wins, always.

**TWO READERS HAD THE SAME BLINDNESS**, which is why every surface failed
together: the chain, and the series screen, which previewed the raw stored id
and so did not even fall through to the pasted URL beside it. The screen asks
the chain now, so it cannot disagree with the calendar.

### Setting a series' picture also tags it (3.90.0)

**The Series dropdown on the upload panel is the tag**, so setting a picture and
tagging it should not be two things somebody has to know to do separately.

**WHAT IT COSTS AGAINST 3.81.0**, which made a tag a fallback rather than a
second setting: that survives in the direction that matters, because nothing
makes a tag override a setting and the stored id is still read first. What
changes is that a deliberate choice leaves a tag behind it, so the two facts
agree rather than drifting.

**Nothing reads a tag assuming nobody set it deliberately.** The three readers
are the picker's series filter, the earliest-tagged fallback and the Images
screen's grouping, and all three mean "belongs with this series". The one thing
to keep in view is unchanged and is why the fallback is the EARLIEST rather than
the newest: tagging an older attachment to a series with no stored picture can
change what it falls back to. **Additive, and it never untags**, because a save
quietly unpicking a relationship nobody mentioned is a fault shape this project
keeps meeting.

### The media library's folder is a taxonomy, and it is discovered (3.90.0)

**Both facts were true at once**: pictures sat in `uploads/calendar/` and the
library's Calendar folder showed fewer. WP Media Folder files by TAXONOMY
ASSIGNMENT rather than by location, and this plugin only ever set the path.

**THE TAXONOMY IS DISCOVERED, NOT NAMED.** WP Media Folder is commercial, is not
on wordpress.org and is not on the build machine, so its taxonomy name could not
be verified. A hardcoded guess would either work silently or fail silently with
no way to tell which. The code asks WordPress which taxonomies attachments carry
and looks for a term literally named for the folder.

> **IT CANNOT MISFILE ANYTHING.** The taxonomy must be registered for
> `attachment`, must not be one of ours, and must ALREADY hold a matching term.
> Nothing is created. A site without that plugin is untouched. Appended rather
> than replacing, and only on an upload carrying the calendar flag.

**The folder rule still reads the physical directory.** This adds a second,
independent fact for a library this plugin does not own; it does not become the
rule. Nothing about display depends on it.

### An event can name its place without naming a venue (3.93.0)

An event's location is one of three things, asked in this order by
`sfaf_event_location()`, which is the single reader every surface goes through:

1. **Online**, which is answered first and answered there.
2. **A venue**, a `uc_venue` term that resolves its own address at display time.
3. **The event's own text**, four address parts composed into `_uc_location`,
   and from 3.93.0 a **place name** in `_uc_location_name` in front of it.

**THE NAME IS COMPOSED IN THE READER, NOT AT THE WRITERS.** Four things write
`_uc_location`: both public forms, the caladmin editor and the importer.
Composing the name into the stored line at each of them would be four places to
get right, four places for a later edit to leave it out of, and a stored line
that already contained the name could never be told apart from one where
somebody typed it into the street box. One line in `sfaf_event_location()`
serves all thirteen readers, and the name stays a separate fact that the venue
promotion can move.

> The comma is the same separator `SFAF_Venues::display()` puts between a
> venue's name and its address, so "Strut, 470 Castro St" reads identically
> whichever of the two paths produced it.

**BOTH PUBLIC FORMS ASK FOR IT AND NEITHER MAY CREATE A VENUE.** A submitter who
could add to the venue list could put a wrong address on a place that every
later event would inherit it from, because pointing at a venue is exactly what
stops an event keeping its own copy. That is asserted in both directions:
neither form calls `SFAF_Venues::save()`, and the promotion is admin-gated.

**PROMOTION IS AN APPROVER'S DECISION, TAKEN ON THE PENDING ROW.** The
`make_venue` action creates or reuses the term from the event's OWN name and
address parts, reading nothing from the form but the event id, and then:

- the event points at the venue, and
- **the event's own `_uc_location`, `_uc_location_name` and four part keys are
  deleted.**

That second half is the whole reason to promote it. A venue resolves its address
at display, so correcting the venue corrects every event held there, including
published ones; an event that kept a copy would be the one that did not get the
correction. Choosing a venue in the caladmin editor clears the typed name for
the same reason.

**On the event page the name is its own line ABOVE the address**, and the venue
line moved above the address with it, so a named place and a real venue read
identically.

### A submitted picture that is too small is a warning, not a refusal (3.93.0)

> **REVERSED IN 3.110.3 for every event picture.** The brief made 1200 by 675
> and 500KB a rule for every upload, the public forms included, refused with one
> sentence: see "Pictures in three places". The warning below now applies only
> to a picture inserted into a description, which keeps the old checks as
> `inspect()`'s 'description' rule. Kept because it is why a description
> picture is not held to the size.

`SFAF_Uploads::MIN_WIDTH` is 1200 and it used to refuse the upload, which
refused the whole submission with it. **The reasoning was about the picture and
ignored the submission**: somebody with only a 768px copy could not send the
event at all, and an event with a small picture is worth more than no event.

`inspect()` returns a `warning` beside `ok`, `store()` carries it back with the
stored attachment, both forms keep it on the event under
`SFAF_Submit::META_IMAGE_NOTE`, and the pending row shows it beside the picture.

> **The warning is a separate key from `error` on purpose.** Both callers treat
> a non-empty `error` as a refusal and delete the file, so a warning sharing
> that key would have been a refusal wearing a different name the day somebody
> read the code quickly.

Everything above `MIN_WIDTH` in that file still refuses: the type checks, the
byte ceiling and `MAX_PIXELS` are about what could hurt the server. This one was
always the odd one out, the only constant there whose number is a design
decision rather than a resource one.

### Every name in the picker carries its count (3.92.0)

**The whole panel is two queries.** One `get_posts()` for the ids that match
everything except this control's own answers, and one `wp_get_object_terms()`
that resolves `uc_organizer` and `uc_series` across that entire id set at once,
with the object id on each row so a term can be attributed back to its event.
The tallying is a pass over the rows in PHP. `who_counts()` is where all of it
lives.

> **A COUNT PER NAME WOULD BE THIRTY-FOUR QUERIES ON EVERY RENDER**, and the
> panel re-renders on every redraw. It also **replaced fifty queries that were
> already there**: `group_organizer_map()` asked the database separately for
> each of twenty-five groups, twice. That method still exists and nothing calls
> it from the picker.

**THE COUNTS ARE THE LIST'S OWN QUERY, WHICH IS WHY "UPCOMING" NEEDS NO SECOND
DEFINITION.** `who_counts()` calls `build_query_args()`, so upcoming, published
and non-private mean exactly what they mean in the list, and a block scoped to
one series or one category counts inside that scope. A count that built its own
args would drift from the list the first time either moved.

**THE ACTIVE FILTERS NARROW THE COUNTS, WITH ONE EXCEPTION THAT IS DELIBERATE.**
A category, a search and a block's scope all apply, because a count that ignored
them can say 12 and then show nothing.

- **An organizer's own count ignores the organizer ticks.** Organizer is the
  controlling filter here, and leaving it applied would make every unticked
  organizer read (0) the moment one was ticked: a list of zeros rather than a
  set of choices.
- **A group's count is computed inside the ticked organizers**, because the two
  AND together in the query and the group is what is being narrowed.
- **The map is not narrowed at all.** It is the full relationship, because it is
  what the client-side narrowing reads to decide what to hide in the 350ms
  before the debounced redraw, and narrowing it here would make that decision
  circular.

**THE ORDER IS ALPHABETICAL AND NOTHING MOVES IT (3.93.0).** A $sorter put
ticked terms at the top of each list and matching reorder() functions in both
scripts redid it on open. All three are gone: every option is visible at once in
two columns, so nothing was out of sight to bring back, and the sort moved the
name somebody was reading. The on-open timing existed only to stop the sort
moving a row under the cursor, so it went with it.

**A ZERO IS HIDDEN, NOT SHOWN.** The panel already hid a group with nothing from
the chosen organizers, so a name with nothing behind it not being there is the
answer this control already had; adding a second one for the same situation
would be the worse outcome. **Two cases are held out of it:**

- **A ticked row survives its own zero**, or the filter it represents has no
  control left to turn it off by.
- **A group whose events name no organizer at all survives too**, which is the
  rule above. Its count is computed inside the ticks, so it reads (0) as soon as
  one is ticked, and a plain zero rule would then hide it: the narrowing rule
  reversed by a side effect. `$protected` in the render loop is the whole of
  that, and `who_counts()` returns a second `group_all` tally, unnarrowed, for
  it to ask.

**The count is `aria-hidden` and carries a spoken alternative beside it**, "12
upcoming events", because "(12)" read out on its own attaches to nothing.
### Separation is not weight, and measuring first tells them apart (3.91.0)

The Organizers and groups panel was reported as "a big blob of text and boxes".
**The previous complaint about the same control was the opposite**, thick and
boxy, and 3.87.0 lightened it. Going further in that direction would have made
it worse, and only measuring showed why.

**What it was**: headings 11px/600 uppercase, rows 14px/400 at 38px pitch, no
row separator, no divider between the two columns, a `column-rule` computing to
3px and painting nothing because no style was set, and **the heading sitting
0px above the first row**.

> **THAT LAST ONE WAS A CASCADE FAULT, NOT A CHOICE.** `.uc-who-heading` asks
> for a margin at (0,1,0) and `.uc-calendar p { margin: 0 }` beats it at
> (0,1,1), so the headings had no vertical separation from the day the panel
> was built. The recurring fault in section 7, for the fifth time.

**Four separators and no weight change**: the heading margin at a specificity
that applies, a rule under each heading, a hairline between rows, and a divider
between the columns and the sub-columns. There is an assertion pinning the
weights, because the temptation next time will be to move them again.

**A property can be present in a measurement and do nothing.** The
`column-rule` had a computed width and no style. Read what paints, not what is
set.

### Where the calendar is served from, and what caches it

**resources.sfaf.org runs LiteSpeed on AWS (3.20.252.12) with the LiteSpeed
Cache plugin; only www.sfaf.org is on WP Engine.** The Events Calendar is still
active on resources.sfaf.org. Measured from outside on 2026-10-15:

- **LiteSpeed caches the embed's REST answers.** The plugin's `Cache-Control`
  is not what it obeys: LiteSpeed Cache sends `X-LiteSpeed-Cache-Control:
  public,max-age=604800` on the route, and a repeat of the same URL is a cache
  hit in about 0.2 s against about 1.9 s for a miss (3.111.0's sfaf.org block).
  So every distinct URL and every miss pays a full build. Until 3.127.0 our
  own cache flush did not purge LiteSpeed's copy; see below.
- **It does not combine or minify the plugin's scripts** on its own pages: they
  load at their own `?ver=` addresses.
- **Static files** carry `Last-Modified` only (see above). Whether LiteSpeed
  applies `public/js/.htaccess` is checked after an install (`TESTING.md`).
- **NOT MEASURED: whether anything on the host limits each client IP.**
  LiteSpeed can (per-client throttling, a ban period), and so can a firewall
  such as CSF or Imunify360; nobody has seen this server's settings or logs.
  This line was listed as measured until 3.113.0, and it was not: it was the
  inference §7 rested on. An office of people behind one IP would share any
  such allowance.

**LiteSpeed Cache is told what to drop (3.127.0), `SFAF_LiteSpeed`.** Wherever
`SFAF_Embed::flush_cache()` runs, it sends LiteSpeed the tag `REST`, its own
label for every cached REST answer, which is how the embed's are labelled. The
flush callbacks that know the event (save, status, trash, delete, watched meta)
also send `Po.<id>`, that event's page, when it is published or is leaving
published. **Exact tags through `litespeed_purge`, never
`litespeed_purge_post`**, which adds the site's own purge rules and, with the
"all pages" rule on, purges everything. Each tag is sent once per request and
LiteSpeed merges a request's tags into one purge header (in cron or WP-CLI,
one queued purge), so a bulk action or an import is one purge. Measured by
`.claude/release-31270-test.php`: a typical save is `REST` and `Po.<id>`; an
import of 287 new drafts and 40 updated published events is `REST` and 40
pages. Purging is per request, not deferred to shutdown, because an ajax or
REST answer has sent its headers by then. **Nothing is added to the embed's
route**, no tag and no header (`embed-identity-test.php`), and with no
listener on `litespeed_purge` nothing is sent. A series or category change
purges the embed's answers, not the pages of the events that show it.

### The embed has its own script, and that is where fixes go missing

**THREE TIMES NOW a correct change reached the shortcode and not the embed**: the
list card was rebuilt into a renderer only the shortcode used, the toggle
rendered into a panel the stacked layout hid, and search was taught to redraw
the month grid on the admin-ajax path while `embed.js` went on asking the REST
route for `mode=items` and nothing else.

> **THE RENDERERS ARE SHARED AND THE SCRIPTS ARE NOT.** `calendar.js` and
> `embed.js` are two files of handlers over one set of markup, joined by nothing.
> A behaviour added to the filter bar has to be added twice, and the second one
> is the one that gets forgotten, because the first one demonstrably works.

**THE TEST IS THE PAIRS, NOT THE BEHAVIOUR.**
`.claude/embed-filters-test.php` asserts that for each thing the filter bar does,
BOTH scripts do it: the merged control handled AND actually called, the month
redrawn from the search handler rather than merely reachable, every narrowing in
both month cache keys, the open panel carried across the redraw and the
narrowing reapplied after it.

> **A PAIR TEST ONLY COVERS THE PAIRS SOMEBODY ENUMERATED, and that is its
> limit rather than a flaw to fix by trying harder.** The file was green in
> 3.88.0 while the open state was missing from one script, because that
> behaviour shipped a release earlier and was never on the list. It was green
> and it was blind.
>
> **THE RULE THAT FOLLOWS: anything touching the filter bar in ONE script adds
> its pair to that file in the SAME release.** Not afterwards, not when it next
> breaks. This is the fourth fix to reach one path and not the other, and the
> only reason the fourth was found is that Mark used it.

**"DECLARED" IS NOT "CALLED", AND THIS FILE HAS MET THAT TRAP THREE TIMES.**
Every assertion about a handler is written against its CALL SITE, because
planted renames and deleted calls leave all the strings a name check looks for
sitting in the file. If an assertion can pass with the feature unreachable, it
is asserting the wrong thing.

**A HANDLER THAT EXISTS IS NOT A HANDLER THAT RUNS.** `embed.js` held the code
for the merged control and never called it during one planted fault, and the
first draft of the test passed: every string it looked for was still in the
file. Assert the call, not the code.

**AND THE EMBED'S CACHES ARE TWO, NOT ONE.** The server's `cache_identity()` has
carried every narrowing for releases. The CLIENT's `monthCacheKey()` carried only
the category, so searching and clearing served the grid cached for the other
state out of a JavaScript object. When a payload looks stale, ask which of the
two is answering.

**A NARROWED RESPONSE IS NOT PUBLICLY CACHEABLE.** `public, max-age=60` on a
response built for one visitor's search makes a filtered calendar a document a
shared proxy may keep. The unnarrowed calendar is the same for everybody and is
still cached; anything carrying a search, an organizer, groups or a category is
`private, no-cache`.

### An embed can be drawn in a shadow root, when it asks (3.111.0)

**A host page's stylesheet cannot reach the calendar, and the calendar's cannot
reach the host.** On 2027.cycletozero.org the theme repainted the category pills
in its magenta with its pink link colour and put the view toggle in a black box:
a rule like `button { ... }` on someone else's page reaches every button under
it, and no specificity calendar.css could choose beats every selector a theme
might write. Selectors do not cross a shadow boundary, so that contest is gone.

**OPT-IN: `data-isolate="yes"` on the block.** Without it an embed is drawn in
the host page exactly as in 3.110.5, with calendar.css in the document head and
no fonts link, because a host may depend on reaching it: sfaf.org runs Weglot,
which translates by walking the page's text and cannot see into a shadow root.
The generator's **Protect from the host page's styles** writes the attribute and
is off by default. Isolation is for a host whose theme repaints the calendar and
has nothing that needs to see inside it.

- **`mount()` in embed.js** gives each block carrying `data-isolate="yes"` an
  open shadow root holding a small reset `<style>`, the calendar.css `<link>`, and a
  wrapper `div.sfaf-embed-root` carrying a copy of the block's attributes.
  **That wrapper is what the rest of embed.js calls the container**, so every
  function reads and writes its data attributes and swaps its contents exactly
  as before. The host's div is left as written. `BLOCKS` lists the wrappers for
  the one thing that looked across blocks, closing the add-to-calendar menus.
- **Inheritance still crosses the boundary**, which selectors do not. The reset
  puts the wrapper on `all: initial` and then the values the calendar is drawn
  with (Montserrat, 16px, 1.5, `#373433`, no transform, normal spacing), ahead
  of calendar.css, so nothing set on the host's div is inherited.
- **The variables are declared on `:root, :host`**, so they reach the root.
- **The fonts stay in the document.** Chrome ignores `@font-face` inside a
  shadow root, so calendar.css's `@import` loads nothing there. embed.js links
  the same Google Fonts sheet in the document head once; it declares two
  families and styles nothing.
- **The hover preview's panel gets a root of its own**, on a page with an
  isolated block, on a `display: contents` host appended to `<body>`, with the same reset for `.uc-mp`. The shared
  preview block takes where to mount as an argument (`initMonthPreview(mount)`;
  calendar.js passes nothing and gets `document.body`) and reads the tile under
  the pointer from `composedPath()`, because a listener on the document sees a
  shadow block as its host.
- **A browser with no `attachShadow`** draws the block in the page as before.

**What a host gives up by isolating**: anything that walks or listens to its
own DOM stops at the host div. That includes a translation layer such as Weglot
walking the text, and analytics that read `event.target` on a click, which is
why it is the block's choice and not the default.

**calendar.js is not in a shadow root.** The shortcode's markup is the page's
own and calendar.js binds through jQuery delegation on the document, which a
shadow root would sever. `.claude/embed-isolation-live.php` measures that page,
and an embed without the attribute, under the same hostile stylesheet and
reports how much moves, every run; with the attribute nothing may move.
### The organizer filter was a control that did nothing

**Until 3.50.0 it rendered on this site, was left out of embeds deliberately,
and had no handler in either script.** Its own note called it a client-side
stub. Choosing an organizer changed neither the rows nor the count anywhere.

It runs the same server query the category chips run now, through the same
clamp, so there is no longer any reason for an embed to be a special case. Its
options are the block's **own** organizers when the block is scoped, exactly as
the chips are: offering every organizer on the calendar would list dozens that
could only ever empty the block.

> **A toggle for a control that does nothing is furniture.** Adding an
> "Organizer" switch to the generator without this would have shipped a promise
> the block could not keep.

### The second-level series row, and the gate that was mistaken for a fault

**3.11.0 built it and it was never removed.** Reported missing from the live
calendar in 3.50.0, and checked in the SHIPPED zip rather than the working tree:
`render_group_row()` is defined AND called, `available_groups()` derives the
terms, `calendar.css` styles the pills, and both `calendar.js` and `embed.js`
bind them. Nothing was unwired and nothing was broken by a later release.

**Two conditions decide whether a pill appears, and both are data rather than
code:**

- **Until 3.50.0, a category had to be chosen first.** 3.11.0's reasoning was
  that nobody should be looking at two taxonomies at once, which was right while
  the bar was all or nothing. A bar showing categories only is exactly what that
  looks like before the first click.
- **The pills are the series carried by the events the block actually
  contains**, derived through `object_ids`. A category whose events carry no
  series offers none, correctly.

**The category gate is gone**, because a block can now offer the series row and
NOT the category row, and under the old gate that block could never show a
single pill. The row is derived only when its toggle is on, so a block without
it still pays for no query.

> **The word "series" does not appear on the row; it says "Groups".** A visitor
> should not have to know the calendar has a taxonomy called that. The code
> still calls them groups throughout, which is why `available_groups()`,
> `effective_groups()` and `uc_group` all read that way while querying
> `SFAF_Series::TAXONOMY`.

### Pinned events (3.111.0)

**A block can pin events: `data-pin="12,40"` on an embed, `pin="12,40"` on the
shortcode.** On page one of the list and the sidebar the pinned events come
first, each with a "Featured" mark, then the ordinary list without them. The
pin lives only in the snippet; nothing is stored on the event, so another block
is unaffected.

- **A pin that cannot be shown is skipped silently**: not a published calendar
  event, private, cancelled, or over. `SFAF_Shortcodes::pinned_ids()` decides,
  and the generator's list asks the same function. A skipped pin stays where it
  would have been in the list.
- **No event is drawn twice.** `build_query_args()` leaves the pins it can show
  out of the list on every page, so page two does not repeat them; the block's
  total counts them.
- **Pins stand aside while a visitor narrows.** A search, a category, an
  organizer or a group chosen from the filter bar asked for those events, and a
  pinned one at the top would answer a question nobody asked. The block keeps
  `data-pin` for the next redraw and draws with `data-filter-pin` empty.
- **Not in the combined view's column or the month grid.** That column is bound
  to the month the grid shows, and a pin from another month would not belong to
  it, so the generator does not offer pins on the combined view.
- **At most ten**, in the order written (`pin_list()`).
- **The generator's "Pin an event"** lists upcoming, public, published events
  with their dates, searched by title, and writes the ticked ids into the
  block.

### The combined view is one calendar

The month grid and the sidebar sit in one container: one border, a divider
between them, and the month name spanning the top. **The sidebar lists the month
the grid is showing**, which is what makes them one thing rather than two views
side by side, and navigating moves both in one request.

- The month is passed to `render_sidebar()` by the block, which is the same
  value it passed `render_month_grid()`, so they cannot disagree by
  construction.
- Binding to a month sets **both** ends of the window. An upper bound alone gave
  October's list the last days of August, which is exactly the disagreement the
  change was meant to remove.
- The sidebar DISPLAY MODE is unbound and still spans months. Only the combined
  mode binds.
- The changeover is **864px**, the two flex bases with no gap between them. The
  gap is what made them read as two cards, so it is zero and the divider
  separates them.

**`render_combined_parts()` builds all three pieces, and both the first render
and the ajax redraw ask it.** There is no second composition.

> **The redraw composed it again, and that is how 3.45.0 shipped half applied.**
> It decided whether the grid drew its own heading from a boolean the browser
> sent, so a caller that did not send it, including a browser holding an older
> script, got a heading inside the left column under the spanning one. First
> load was right and navigating was not. **The shape is read from the VIEW
> now**, normalized by the same function and asked the same
> `is_combined_view()`, so a redraw cannot choose a shape the first render would
> not have.

> **This mode has shipped four faults in four releases and the suite passed
> every time**, because each test asserted something about the markup rather
> than the markup. `.claude/combined-outcome-test.php` renders the real
> renderers and reads what came back. Its `WP_Query` honours the date clauses,
> and its self-test proves that: a harness that returns the same rows whatever
> it is asked would pass every assertion in the file while proving nothing.

> **When one thing is produced in two places, compare the OUTPUTS.** A check
> asking whether a string exists anywhere is satisfied by either copy, which is
> what this file's own 3.45.0 note said before 3.45.0 shipped exactly that.

> **THE BOUND MONTH IS A PARAMETER ONE RENDERER SETS, NEVER A FILTER A CALLER
> FILLS IN.** 3.45.0 bound the sidebar with a filter key called `month`, and a
> block already carries an ATTRIBUTE called `month` meaning a different thing:
> which month the grid draws. `render_calendar_block()` hands its whole
> attribute array to `normalize_filters()`, and `SFAF_Embed::normalize_params()`
> fills that attribute in on every request because `normalize_month()` answers
> "which month am I drawing" and so never returns `''`. Every list silently
> gained an upper bound: 27 upcoming events, 5 on screen. The key is
> `bound_month` now, and nothing reads it off an attribute, an embed parameter
> or a POST field. **Two things sharing one key is the fault; renaming one of
> them is the fix, not adding a condition.**

> **A SEAM IS NOT A RENDERER, AND EVERY FAULT HERE HAS BEEN AT A SEAM.** Six
> releases, six faults, and `render_sidebar()`, `render_month_grid()` and
> `render_events()` were correct every single time, so a harness that calls them
> said so honestly and uselessly. What was wrong was what the ENTRY POINT handed
> them, or the CONTEXT they landed in. `.claude/display-mode-scope-test.php`
> therefore calls no renderer directly: every assertion enters through one of
> the four doors a visitor comes through, `render_calendar_block()`,
> `ajax_load_block()`, `SFAF_Embed::build_payload()` and `calendar.css`, and
> reads what came back. **It asserts nothing about source text**, because three
> source-string assertions have now been satisfied by the wrong copy.

> **WHAT NO CHECK HERE CAN SEE, AND WHAT THAT LEAVES FOR A PERSON.** There is no
> browser and no WordPress in the build environment, so nothing is laid out and
> nothing is clicked. Overlap, overflow, stacking order, a band that is wider
> than its rows once a real font has loaded, and anything that only appears
> after two interactions are all invisible to it. Section 4 of that file is
> arithmetic over declared CSS values, which decides that two numbers agree, not
> that the result looks right. **After any release touching this mode, on the
> EMBEDDED calendar on another domain** (four of the six faults were embed-only,
> because first load composes correctly on both and the embed comes in by a
> different door): the list shows more than one month; navigating twice leaves
> one month name and one previous and next with both halves on the same month;
> navigating BACK to a month already seen behaves the same, since that path is
> served from a cache the first visit filled and has been wrong on its own; the
> heading band lines up with the rows in both the combined view and the sidebar
> alone; and the event photos load rather than showing blank placeholders,
> which is how a root-relative URL escaping to another domain shows up.

### caladmin asks for its own assets, and there are two of them

The portal builds its own document rather than going through `wp_head`, so
anything WordPress would normally print has to be requested. Two flags, and they
are separate because conflating them returned a 500 in 3.44.0.

| Flag | Means | Pairs with |
|---|---|---|
| `load_media` | this screen opens the media library | `wp_enqueue_media()` |
| `load_editor` | this screen has a rich text control | `wp_editor()` or `SFAF_Rich_Text::enqueue()` |

**`caladmin-session.js` is on every caladmin page, flags or not (3.110.5)**,
printed by `foot()` with its settings in `#uc-session-config` AHEAD of the
footer scripts and portal.js; §5 has why the order is the feature.

Either prints the enqueued styles and scripts. **Only `load_media` prints media
templates**, because `wp_print_media_templates()` is a media-stack function and
is not safe on a request that never loaded the media stack.

> **A flag that means two things will be set for one of them.** FAQ Sets set the
> single old flag to get its scripts printed, having no reason to enqueue media
> and not doing so, and the footer then reached a media function with no media
> stack behind it. The screen fataled halfway through its own footer, so the
> document went out truncated and the chrome looked squeezed rather than absent.

> **The screens that did not break were lucky, not correct.** The event editor
> and the pending queue render the same FAQ control and survived only because
> they call `wp_enqueue_media()` for their image picker, which has nothing to do
> with rich text. Removing the picker from either would have broken them the
> same way. `.claude/screen-assets-test.php` now requires each screen to declare
> what it uses and to use only what it declared.

**This is the third fatal here that lint could not see**, and the contract check
is the closest achievable thing to catching it.

> **A caladmin screen CAN now be rendered in the build environment, and it still
> would not have caught this one.** 3.49.0 stubs enough of WordPress for
> `.claude/pending-queue-test.php` to call `render_pending()` and read the rows
> back out of the HTML, so the blanket claim that used to stand here, that
> rendering a screen is not possible without WordPress, a database and an HTTP
> server, is no longer true and has been removed.
>
> **The original objection survives narrowed, and it is the important half.**
> A stub file DECIDES WHICH FUNCTIONS EXIST, and that is exactly the question
> this bug turned on: `wp_print_media_templates()` is defined unconditionally in
> the harness, so a screen calling it without the media stack renders perfectly
> there and fatals in production. **A rendering test proves what came back; it
> cannot prove that what it called was safe to call.** Those are different
> questions, the contract check answers the second, and loading the screens for
> real stays a manual pass.

### The FAQ editors, and the third way a row arrives

**SOLVED IN 3.74.0, AND THE ANSWER WAS NOT WHERE THREE RELEASES LOOKED.** The
symptom reported from 3.68.0 onward was "the FAQ answers show raw markup until
somebody presses Add FAQ, which then turns every box on the screen into an
editor including the ones that were already there".

**A ROW ARRIVES ON THAT SCREEN THREE WAYS, AND ONLY TWO OF THEM ASKED FOR AN
EDITOR.**

```
from the server   the load pass in initRichText() covers it
+ Add FAQ         `.uc-repeater-add`, matched by initRichText()'s listener
a FAQ set         `[data-uc-faq-apply]`, matched by NOTHING until 3.74.0
```

`initFaqSetPicker()` clones the same `<template>`, fills in the question and the
answer and appends the row. It never asked for an editor, so those answers were
the plain textareas the template holds, and they stayed plain until something
else happened to run `startAll()` over the whole document. **Pressing Add FAQ is
exactly that**, which is why one new row turned every set row into an editor at
the same moment: the SWEEP was doing it, not the add.

**THE CONSOLE WAS SILENT AND THE SILENCE WAS THE FINDING.** The catch added in
3.72.0 names an initialise that threw. Nothing on this path ever got as far as
initialising, so there was nothing for it to name, and the absence of a message
was the evidence that the exception theory was the wrong theory.

**MATCHED ON THE DOCUMENT RATHER THAN CALLED FROM THE PICKER.**
`initFaqSetPicker()` is in another of portal.js's four top-level scopes and
cannot see `startAll()`; calling across is the 3.72.0 fault exactly. A listener
on the document is what the two scopes already share.

**WHAT THE EARLIER WORK GOT RIGHT AND IS KEPT.**

1. **Every FAQ answer takes the browser-started path**, `SFAF_Rich_Text::deferred()`,
   including rows that exist when the page is built, while the description beside
   them is a real `wp_editor()` that starts itself. The docblock used to claim
   otherwise and was corrected in 3.72.0 rather than made true, because forking
   `sfaf_faq_row()` would put the FAQ repeater back to two copies of one control.

2. **The load pass goes through the same deferred task the add pass uses**, with
   a short retry rather than a single turn, because a bare `setTimeout(0)` is a
   guess about timing.

3. **`start()` logs rather than swallowing.** Kept exactly as it is. It is still
   the only route to a diagnosis if a row is ever asked for an editor and does
   not get one, which is a different fault from this one and has not been seen.

**`.claude/rich-text-start-test.js` presses both buttons now** and plants the
3.73.0 arrangement, in which a set row is appended and never started.

### Deleting every FAQ, and No FAQs for this event (3.113.2)

**DELETING EVERY FAQ AND SAVING BROUGHT THEM BACK, in both editors.** A repeater
with no rows posts nothing, which looks exactly like a form without the block,
so the save leaves the meta alone. The marker that tells the two apart,
`uc_faq_has_manual`, was shipped only on a LOCKED block (an import's), so on an
ordinary event the old rows survived. It ships with every event's FAQ block now.
Preselection was not the cause: `initFaqSetPicker()` chooses a set in the
dropdown and adds nothing until Add these questions is pressed.

**On caladmin the series default came first, too.** `save_event_from_post()`
applied a series' default set when the event moved into it, BEFORE the FAQ rows
were saved; it runs after them now, so it sees what the form says the event has.

**No FAQs for this event**, `uc_faq_none`, above the set picker and the rows on
Add event and Edit event in caladmin and on the WordPress box; not offered where
a platform owns the FAQs. Ticked, the save stores no rows of the event's own and
`SFAF_FAQ_Sets::NONE_META` (`_uc_faq_none`), and `apply_series_default()`
refuses the event, on a move into a series and from the bulk bar.
`SFAF_FAQ_Sets::apply()` adding a row clears it, because applying a set by hand is
choosing FAQs. portal.js hides the picker and rows while it is ticked.

### Rich text is a rule, and one control

**Any field where somebody writes more than a sentence and it is DISPLAYED AS
PROSE gets the editor.** Stated as a rule so a field added later inherits it.
`SFAF_Rich_Text` owns the toolbar, the rendering, the sanitising and the
conversion back to plain text.

Both halves of the rule do work. "More than a sentence" excludes labels and
one-line notes, where a toolbar is clutter. "Displayed as prose" excludes
anything read as a VALUE: a title attribute, an ICS field, a JSON-LD string, a
search index. HTML in one of those is not formatting, it is corruption.

**Qualifying today:** the event description, the series description, and FAQ
answers. **Excluded:** the cancel reason (one line, and it goes into an email as
a value), the organizer description (its own label says it is not displayed),
the public request form's fields (anonymous input is stripped on purpose, see
§3), and every email body (below).

> **One control, because the copies would differ in what somebody may TYPE.**
> 3.43.1 found the image picker written out twice and one copy silently
> broken. A rich text control is worse: one screen offering font colours and
> another not is a calendar branded in some places and not others, and nobody
> notices until it is everywhere. `wp_editor()` has exactly one caller and the
> toolbar exactly one definition, asserted by
> `.claude/rich-text-test.php`.

**The browser gets the toolbar from the server**, as JSON printed by
`settings_json()`. FAQ rows are cloned from a template after load, so their
editors are started by `wp.editor.initialize()`, and a second copy of the
toolbar written into `portal.js` would be the same drift in a new place.

> **THERE ARE TWO WAYS AN EDITOR STARTS HERE, AND ONLY ONE OF THEM CAN FAIL
> QUIETLY.** `SFAF_Rich_Text::render()` calls `wp_editor()`, which renders the
> control while the page is being assembled and starts itself. Its four callers
> are the event description, the series description and the description on each
> public form. `SFAF_Rich_Text::deferred()` prints a plain
> `<textarea data-uc-rich>` that only `initRichText()` in `portal.js` can turn
> into an editor. **Every FAQ answer on every screen takes the second path**,
> including rows that exist when the page is built, because they all come from
> `sfaf_faq_row()`. `deferred()`'s own docblock says it is for cloned rows and
> for the template, which is not what it is used for.
>
> That is why a screen can show a working description above a column of FAQ
> answers displaying raw markup: they are not one mechanism, and nothing about
> the first one working says anything about the second.

**Email bodies do not get it, with one exception from 3.111.0**: Email
registrants, a message written once for one send, which renders its blocks
itself (see section 4). The template bodies stay plain. An HTML email is not a browser: clients strip
`<style>`, ignore most of what they do not strip, and the plain text
alternative has to carry the same message with no markup at all. The bodies are
also token templates, and a token wrapped in markup by an editor stops matching.
They stay plain text, which both halves of a message can carry.

> **Turning plain text into HTML breaks everything that reads it as a value.**
> `strip_tags()` and `wp_strip_all_tags()` join the text either side of a tag
> with nothing between, so two paragraphs become "OneTwo". 3.38.0 found that in
> `wp_trim_words()` before it reached the cards. `sfaf_flatten_html()` puts a
> space where the block tag was, and is the only way prose becomes text here.
> The test refuses any statement that joins a prose field with one of the three.

**What existing content does:** nothing. Everything stored is plain text with
line breaks, and every display path runs `wpautop()`, so it reads as the
paragraphs it always looked like. Nothing is migrated.

**Imported FAQ answers were being stripped on the way in.** `SFAF_Sources`
sanitised them with `sanitize_textarea_field()`, which removes every tag, so a
platform sending HTML had its paragraph boundaries destroyed before storage.
They are kept as markup now. The first fetch after upgrading reports those rows
as changed once, because the stored string genuinely changes.

### The featured image on the editors is one block with one state (3.108.1)

On Add event and Edit event the picture is a preview with a pill on it, Remove
on its corner, and "Choose a picture" under it naming the picture.
`initImageBlock()` decides the state, and the pill, Remove and the name follow:

| State | When | Pill | Remove |
|---|---|---|---|
| event | a picture chosen in the picker, or one stored only as `_uc_image_url` | Event-specific | shown |
| series | none of its own, and the series in the dropdown has a picture | From series | hidden |
| none | neither | Placeholder | hidden |

**There is no image URL box on the editors.** `_uc_image_url` stays stored and
still renders for the events that have one, as Event-specific, named by its
file. Nothing posts `image_url` from the editors, and the save only touches the
key when `image_url` is posted, so a save leaves it alone. **Remove** checks "The
series picture" and enables a hidden `reset_series_image`, the same field the
old "Reset to series image" tick posted, so the save clears the thumbnail and
any stored URL and the event falls back to the series picture, or to the
placeholder with no series. Choosing a picture disables it again.

**+ Upload a picture for this event** (3.110.3) sits under "Choose a picture" on
both editors: a file that passes the rule is the preview, with Event-specific,
until a row or Remove replaces it, and the chosen row stays chosen underneath so
a refused file gives it back. See "Pictures in three places".

**The pending queue keeps its URL box.** It draws the same control through
`render_manager_control()`, and an approver still reads and corrects what a
submitter typed; `'queue' === $ctx['screen']` is the switch. The series screen's
picker is untouched. The WordPress admin "Event Image" box never had a URL box.

### There is one image picker, and it is a renderer rather than markup

`render_image_picker()` emits every featured-image control in caladmin: the
event editor's, the pending queue's and the series screen's. `image_picker_atts()`
puts the calendar-folder attributes on the wrapper. Nothing else emits either.

**It was two copies, and one of them silently stopped working.** The picker was
rebound from `getElementById('uc-featured-image-id')` to data attributes so the
pending queue could render several on one page. The event editor's copy was
updated; the series screen's was not. `bindImageField()` requires
`data-uc-image-id`, `data-uc-image-preview` and `data-uc-image-preview-img`,
found none, and returned before binding the click, so Choose Image had no
handler at all.

> **The enqueue was the obvious suspect and was not the fault.** caladmin builds
> its own document, so `wp_enqueue_media()` is a per-screen decision and 3.38.0
> had exactly that shape with TinyMCE. Every screen here was already enqueueing
> correctly. **A control that does nothing is not evidence about loading**: a
> script can be present and still never bind. Start from what the binder needs
> and check the element has it.

> **Rebinding the broken copy would have been worse than leaving it.** 3.42.1
> had already filtered the working copy to the calendar folder and routed its
> uploads there. A fixed second copy would have offered the whole media library
> from one screen and the folder from another, which is harder to notice than a
> button that does nothing.

`.claude/image-picker-test.php` **reads the required hooks out of `portal.js`**
rather than restating them, asserts they are emitted in exactly one place,
asserts every wrapper carries the folder attributes, and walks the call graph so
that a sub-renderer is not asked to enqueue what its caller already did.

### The category palette is closed, and how a colour joins it

**SIXTEEN COLOURS: THE GUIDE'S TEN, AND SIX SHADES OF THEM ADDED IN 3.75.0.**
Shades rather than new hues, because the brand guide is explicit that the
palette is the palette and p.18 permits darker and lighter variations of what
is already there. `sfaf_sanitize_brand_color()` is enforced on save, so an
off-palette hex cannot be stored from any screen of ours.

**TWO FLOORS, AND EACH PROTECTS A DIFFERENT SURFACE.**

**The icon floor, 4.5:1.** `sfaf_event_placeholder_svg()` fills a rectangle with
the RAW category colour and draws the icon and the label on whichever neutral
wins, which is `sfaf_on_color()`. A colour with no neutral over 4.5:1 is one
where both are washed out. **Red and Pink are exempt by name**: they are the
guide's own colours, they predate the rule, and they are already documented as
large-text-only, which the 92px bold label is. A new shade has no such standing.

**The ink floor.** The chip, the ring and the small tile never use the raw
colour; they use the ink from `sfaf_category_shades()`, which has to clear
4.5:1 on white, on the page, and **on its own chip tint**. That last one is the
contrast the shades table exists for: a pair that clears 4.5:1 on white can
still fail on its own tint, which is exactly what the old 12% chip did at
2.05:1.

**AND A DISTINCTNESS FLOOR, WHICH IS NOT A CONTRAST QUESTION.** CIE76 in Lab,
floor 25, every pair against every other pair. Two hexes can differ in every
digit and look identical; a shade nobody can tell from its parent is a choice
nobody can make in a swatch picker and nobody can read on a card. The floor is
chosen against the 28px swatch the picker actually renders at.

> **A 3:1 NEUTRAL CHECK IS UNFAILABLE AND THE FIRST DRAFT OF THIS AUDIT HAD
> ONE.** Clearing 3:1 against Dark Gray needs a luminance under 0.2155;
> clearing it against white needs over 0.30; nothing can be in both bands. The
> worst any colour can do is **3.44:1** at the crossover, so "every colour
> clears 3:1" was a statement about arithmetic rather than about the palette,
> and it would have passed any shade anybody ever added. Caught by the audit's
> own self-test, which is the whole reason a checker gets one. See §7.

**`.claude/palette-audit.php` is where all of this lives**, including a
`--propose` mode that generates candidate shades of each approved hue and
measures them, so the next addition starts from numbers rather than from a
screenshot.

**THE FIRST CATEGORY ALPHABETICALLY SUPPLIES THE COLOUR AND THE ICON.**
`sfaf_event_categories()` sorts by name with `strcasecmp` and
`sfaf_event_primary_category()` takes the first, so an event in two categories
is drawn in the earlier one's colour. This is worth knowing because **Español
sorts before every other category this calendar has** (Fundraising, Health
Services, Program Groups, Support Groups, Volunteer), so a Spanish-language
support group is drawn as Español and not as a support group. That is a real
consequence of a real rule and not a defect; whether a LANGUAGE belongs as a
category at all is an open question and is in §8.

### Which view a block opens on, said in four places

**THE MONTH GRID SINCE 3.75.0, AND IT WAS THE LIST.** The reason it was the list
is recorded and was a real one: real months have entire weeks with no Friday or
Sunday events, and an empty-looking grid is a poor first impression. That was an
argument about a thin calendar, and the calendar is not thin any more.

**FOUR PLACES DECIDE IT AND ALL FOUR HAVE TO AGREE**, because a block with no
view of its own is drawn by whichever route reached it:

```
class-sfaf-shortcodes.php   the shortcode's attributes
class-sfaf-shortcodes.php   the shortcode's render arguments
class-sfaf-embed.php        the REST route's parameter
public/js/embed.js          the fallback in viewFor()
```

One left behind would make the same block open as a grid on the page and as a
list in the feed. `embed-modes-test.php` READS all four and requires them equal
rather than asserting a value, so changing the default deliberately is one edit
in four places and passes, and changing it in three does not.

**A VISITOR'S OWN CHOICE STILL WINS.** embed.js remembers which view somebody
last pressed, keyed per block, and a remembered choice beats the configured
default. So this decides what a FIRST visit opens on and nothing about a
returning one. Sidebar and combined are configurations rather than choices and
are never overridden.

### The month grid's hover preview, and the top layer again

**HOVERING A TILE SHOWS THE REST OF THE EVENT**: the picture, the date, the
times, where it is, and what the tile does.

**IT EXISTS IN BOTH `calendar.js` AND `embed.js`, BYTE FOR BYTE**, between
`SFAF-PREVIEW-START` and `SFAF-PREVIEW-END`, and the build fails if the two
copies differ by a character. 3.75.0 shipped it in `calendar.js` alone, which is
the shortcode's script, and **this calendar has no front end on resources: it is
only ever an embed**. So it never ran. The markup was never the problem, because
both routes call the same `render_month_grid()`.

**A shared third file was rejected.** On a third-party page it means a second
network request, injected by a script already deriving one URL from its own
`src`, with an ordering question attached. The recurrence engine solved the same
problem with markers and a cross-check, and this is that arrangement.

**Which is why the block uses no jQuery and nothing from either file's scope**:
plain `addEventListener` and `closest()`, and `focusin`/`focusout` rather than
`focus`/`blur`, because neither of the latter bubbles.

**IT IS A POPOVER, WHICH IS THE NON-MODAL DOOR INTO THE TOP LAYER.** 3.70.1
established that a floating panel on resources.sfaf.org cannot win on z-index,
because an ancestor has a transform and therefore owns both the containing block
and the stacking context. `showModal()` and `showPopover()` are the two doors
into the layer that is above every stacking context by definition, and only one
of them is right here: `showModal()` moves focus, makes the rest of the page
inert and closes on Escape, all of which is correct for a registration form and
absurd for something that appears because a mouse passed over a tile.

**SO THERE IS NO z-index IN ITS STYLESHEET**, and `.claude/hover-preview-test.php`
fails if one appears. In the top layer a number is inert; out of it, a number
loses. A z-index here would be a thing somebody later RAISES in the belief that
it is doing something.

**NO FALLBACK.** A browser without `showPopover()` gets no preview and keeps a
tile that is still a link. An enhancement that is absent is honest; one that
renders underneath the theme's header is not.

**DESKTOP ONLY, ASKED OF THE DEVICE.** `(hover: hover) and (pointer: fine)`,
never a width: a wide touch screen still cannot hover, and a hover preview on a
touch device fires on tap, which turns a one-tap link into a two-tap one. The
script refuses to build any of it and the stylesheet is guarded as well, because
a stylesheet that is only right when a script agrees with it has a second
dependency nobody can see.

**ONE PANEL FOR THE PAGE, FILLED FROM ATTRIBUTES ON THE TILE.** A busy month
runs to sixty events, and sixty hidden panels is sixty images a browser may
decide to fetch for a preview nobody opens. Every value on the tile is already
on the page somewhere, so nothing there is a second source of truth.

**THE UA POPOVER BOX HAS TO BE OVERRIDDEN IN BOTH DIRECTIONS.** Every
`[popover]` carries `inset: 0` and `margin: auto` from the user-agent sheet, so
setting only `top` and `left` leaves right and bottom pinned and the auto
margins centre the panel in the viewport, ignoring where it was placed. Same
shape as the note on the modal's own UA box.

**THE PANEL HAD NOTHING BEHIND IT (3.76.0).** It shipped with
"View Event Details" as a `<span>`: a pill that looked like a button, was not
one, and had nothing behind it. **The address was never missing** and no
attribute was needed, because the tile the panel describes IS the `<a>`; what
was missing is that nothing read its `href` and nothing in the panel was
clickable.

**TWO TARGETS: THE PICTURE AND THE PILL (3.78.0), AND ONE ANCHOR ROUND
EVERYTHING WAS THE WRONG ANSWER.** 3.77.0 wrapped the whole panel, and the
consequence was visible: every line inside took the anchor's computed colour, so
the theme's link teal tinted the box and the date, the time and the place all
read as links. **A preview whose every line looks clickable says less than one
with two things that are.**

**The title is not a target either**, deliberately: a title that is a link in a
panel where the date beside it is not is the same confusion in miniature, and
the tile underneath is already a link on the title.

**Both destinations come off the tile**, copied rather than re-derived and
applied from ONE loop, so the two cannot disagree with each other or with the
tile about where they go or how they open.

**Nothing else in the panel inherits a link colour**, checked rather than
assumed: the title, the three fact lines and the cancelled line have always
stated their own, the pill states its own pair, and the picture's link holds no
text at all.

**`tabindex="-1"`, AND THE PANEL STAYS `aria-hidden`.** A focusable element
inside an `aria-hidden` container is invisible to a screen reader and still a
tab stop. A keyboard user reaches the TILE, which opens this and carries the
same destination, so a stop in here would be a second per event and sixty extra
on a busy month. The mouse gets a target; the keyboard already had one.

### The event page on a phone

**THE CARD GOES FIRST, WHICH IS WHERE THE DESKTOP LAYOUT ALREADY PUTS IT.** The
sidebar holds the date, the time, the place and **Register**. The two-column
layout puts it beside the TOP of the content, so a visitor sees when, where and
register before reading anything; stacked into one column it landed after the
whole description and the FAQ, and the primary action on the page was the
furthest thing from the top of it. `order: -1` is the whole fix, and it is the
same reading order expressed in one dimension rather than a new design.

**NOT A STICKY BAR WITH ITS OWN REGISTER.** That was the other option and it is
a second control that has to stay in step with the first: the same event, two
places to say "full", two places to disable, two places to get wrong. The card
moves, and there is still exactly one of everything on it.

**IT STACKS AT 860px, NOT 601px.** The grid is `1fr 320px` with a 32px gap, so
at 601px the content column is 249px and every paragraph is reading at about
thirty characters a line.

### Filling a form in from the last event in a series

**THE SAME OFFER ON TWO SCREENS: ONE DATA SOURCE, TWO APPLIERS.** caladmin's
prefill card has existed since 3.64.0 and the staff request form got the same
control in 3.77.0. Both read `SFAF_Series::prefill_data()`, which is pure
server-side PHP with no logged-in user and no media library in it, so the data
half costs the form nothing.

**WHAT DIFFERS IS THE WRITING, AND IT GENUINELY DIFFERS.** caladmin has a
location-mode radio group, a wp.media hidden id, a rich text editor it controls
and several organizers; the request form has a venue select and a text box,
radios over the calendar folder, a deferred editor and one organizer. So
`initSeriesPrefill()` and `initRequestPrefill()` are two functions with the same
shape and different field maps.

> **A FLAG INSIDE ONE OF THEM WOULD HAVE BEEN THE OTHER WAY, and it is the
> arrangement this project refuses on permission-sensitive renders for the same
> reason.** A function with two field maps in it is two functions sharing a
> body, and the one nobody is looking at is the one that rots. Where two screens
> share the QUESTION and not the CONTROLS, share the data and split the applier.

**NOTHING POSTS, ON EITHER.** Every write lands in a field already on the page.
A control that applied by posting and redirecting discards every unsaved answer
on the form, which is the 3.3.0 fault that taught people not to press the FAQ
set picker. `request-prefill-test.js` asserts there is no submit, no navigation
and no fetch anywhere in the function.

**THE DATE IS NEVER FILLED IN**, on either, and neither is the title. Setting
the date is the reason somebody is on the form, and a prefilled one is a past
date pretending to be a new event.

**A WRITE TO A NAME NOTHING RENDERS IS THIS APPLIER'S RECURRING FAULT.** The
caladmin applier wrote the times to `start_time` for six releases after the
editor split each time into an hour and a minute (fixed 3.104.0), and the
address to `location` for longer, after the editor split it into a place name
and four parts (fixed 3.105.0). Both passed their test because the test's
hand-built document had the old field, or no field at all. So
`prefill-image-test.js` builds the editor's real controls and asserts the old
name is ABSENT, `series-control-test.php` holds those names to the rendered
form, and `prefill_data()` hands over `location_name` and `location_parts`,
parsed from an old one-line address when that is all there is.

**A FIELD ALREADY ANSWERED IS MARKED, NOT SKIPPED.** The row stays ticked and
says it would replace what is there. The information is the point and the
decision is the requester's; skipping it silently would be the software deciding
that what they typed was more correct than what they just asked for.

**AND IT IS PROVED BY RUNNING IT.** The caladmin card sat dead for twenty-six
releases because a variable was used before it was assigned: the call was
present, the file parsed, the callable audit matched, and nothing drew.
`.claude/request-prefill-test.js` executes the real function against a document
and reads back both what it rendered and what it wrote, and
`request-form-test.php` holds that document to the shape the form actually
renders. **Neither is worth much alone.**

### The featured image picker offers one folder, matched on the file path

Event photographs live in `wp-content/uploads/calendar/`, a folder made with WP
Media Folder. The caladmin picker offers **only** what is in it, so every
selectable image is already 16:9 and already the right weight, and nobody has to
remember the rule. `SFAF_Media_Folder` owns it.

**It filters on `_wp_attached_file`, never on WP Media Folder's own API**, and
that is the decision worth keeping. Files in that folder are on disk there, so
core's own attachment meta reads `calendar/latino.jpg`. Core wrote it and core
maintains it, whatever plugin put the file in the folder.

> **Depend on the metadata, not on the plugin that produced it.** If WP Media
> Folder is removed, every file stays put, the meta still starts with
> `calendar/`, and the picker needs no change. What is lost is the ability to
> MANAGE the folder, which is the plugin's actual job. Going through its
> taxonomy would have made a third-party plugin a load-bearing dependency of the
> event editor.

The match is **anchored** (`REGEXP '^calendar/'`), so `photos/calendar/x.jpg` is
not a calendar image. `path_is_inside()` is the same rule in PHP and the test
runs both over the same cases, because two implementations of one rule drift.

**The gate reads `$_REQUEST`, not the filtered arguments.**
`wp_ajax_query_attachments()` intersects the incoming query against a whitelist
of core's own keys BEFORE `ajax_query_attachments_args` fires, so a custom flag
is gone by the time the filter sees it. Reading the filtered array would find
nothing and the picker would silently show the whole library.

**Narrowing is opt-in per request, and it has to be.** Both hooks are global.
`upload_dir` runs for every upload anywhere and `ajax_query_attachments_args`
runs for the WordPress media library itself, so an ungated version would hide
most of the site's images from somebody writing an unrelated page. That failure
is silent and would not look like the calendar's doing.

**A PICTURE UPLOADED FOR AN EVENT IS TAGGED WITH THAT EVENT'S SERIES** (3.87.0),
and the fault it fixes is worth keeping because the obvious diagnosis was wrong.
An image uploaded from the event editor was reported as going nowhere. It went
exactly where it should: the folder flag rides the uploader's multipart params,
so `upload_dir` fires and the file lands in `uploads/calendar/`.

> **IT DISAPPEARED FROM THE PICKER THAT UPLOADED IT.** wp.media refreshes its
> library the instant an upload finishes, with that frame's own arguments, and
> for an event in a series those include `uc_series`. A picture uploaded two
> seconds ago has no term, so the refreshed query could not return it. Nothing
> was broken; the picker was asking a question the new file could not yet answer.

**THE GENERAL SHAPE:** when a control both narrows a list and adds to it, the
thing it adds has to satisfy the narrowing, or it adds into somewhere it cannot
see. Tagging at upload is what makes that true here, and widening the picker
afterwards would have answered a different question from the one asked.

**Choosing is narrowed; DISPLAY never is.** An event whose image predates the
folder, or was set in the WordPress editor, renders exactly as before, and the
URL field still takes any address. The test asserts that no display path
mentions `SFAF_Media_Folder` at all, because the day one does is the day older
events start losing pictures.

Uploads made from caladmin land in the folder, deliberately overriding the
year-and-month setting: the folder IS the organisation for these, and a date
directory underneath would scatter the same pictures across twelve places a
year. Without it an upload would be invisible to the picker that made it.

### A typed image URL is exempt from the folder rule (3.104.0, reversing 3.83.0 for one box)

**Mark's decision.** A URL a person types into the editor's "Or an image URL"
box is the event's own picture and wins over the series picture, wherever it
points. Under 3.83.0 a typed address inside `/wp-content/uploads/` but outside
the calendar folder was ignored at resolution, so the event went on showing its
series picture while the box held the address somebody had just typed.

**ONLY THAT BOX.** The folder rule stays for attachments and for anything else
written to `_uc_image_url`: the imported pictures it was made for, a recurrence
copy, a duplicate. The two are told apart by RECORDING what was typed:
`save_manager_fields_from_post()`, the one save the editor and the pending row's
panel both go through, writes the URL to `_uc_image_url_typed`
(`SFAF_Portal::META_IMAGE_TYPED`) beside `_uc_image_url`, and clears both
together. `sfaf_event_own_image_url()` exempts `_uc_image_url` only while it is
still exactly that string, so a later writer that replaces the URL loses the
exemption without anything having to clear it.

**THE EDITOR AND THE CALENDAR STILL AGREE**, because the exemption is inside
`sfaf_event_own_image_url()`, which `sfaf_event_has_own_image()` and
`sfaf_event_image_source()` read: the tag says "Event-specific" exactly when
every surface draws the typed picture. `.claude/typed-image-test.php` saves
through the real panel save and reads the event page, both cards, the month
tile's hover preview and the pending row.

### A picture's name, and when the heuristic is not consulted

**EVERY PICKER SHOWS A PICTURE'S TITLE WHERE IT HAS A REAL ONE AND ITS FILE NAME
WHERE IT DOES NOT.** `SFAF_Media::row()` decides which, and 3.65.0's
`looks_like_a_filename()` is what refuses a title WordPress derived from the
file on upload: "Dsc 0043" is not a name anybody chose and is worse than showing
`dsc_0043.jpg`.

**A NAME TYPED ON THE IMAGES SCREEN IS TRUSTED WITHOUT BEING ASKED ABOUT.**
`rename()` writes `META_NAMED` and `row()` skips the heuristic for a marked
title. Clearing the box clears the mark, so emptying a name really does put the
row back to its file name.

**WHY THAT MARK EXISTS, because it looks like belt and braces and is not.** The
heuristic compares the title against the file with separators turned to spaces,
so a name somebody typed that MATCHES its file was thrown away:

```
"Cycle To Zero"             on  cycle-to-zero.jpg             thrown away
"Strut SFAF San Francisco"  on  strut-sfaf-san-francisco.jpg  thrown away
```

A well-named file is usually named after the picture, so that is the commonest
case rather than an edge. Without the mark, the name box added in 3.76.0 could
be used, saved, and have no effect, which is the remedy for a complaint not
working on the complaint. See §7.

**THE SCREEN SAYS WHY A CARD SHOWS A FILE NAME**, in one line pointing at the
box rather than explaining the rule, plus a marker on the cards where it is
true. It had been reported as a fault twice.

### The image library, and tags that are series

**WHY IT EXISTS.** Contributors and editors work in caladmin, not wp-admin (enforced for
events from 3.114.0, see §5), so the WordPress
media library is not available to most of the people who maintain this calendar.
An organizer who wanted to know what pictures already exist for their programme
had nowhere at all to look, and the only route to an image was the picker inside
an event, which shows the whole folder and cannot say which programme anything
belongs to.

**THE TAGS ARE THE SERIES TAXONOMY, NOT A SECOND VOCABULARY.** `uc_series` is
registered for attachments as well as for events, so an image carries the same
terms an event does. There is no tag to create, no list to keep in step and no
way for the two to disagree about what a programme is called: a new series makes
a new tag available the moment it exists, and renaming a series renames the tag.
An image may carry several, because a photograph of a group at a clinic is
genuinely the picture for two programmes.

**DELETING A SERIES DOES NOT TOUCH THE IMAGES, AND THIS IS HOW THAT IS
GUARANTEED RATHER THAN INTENDED.** `wp_delete_term()` deletes the term and its
rows in `term_relationships`. It does not read, write or delete a single post,
and an image is a post. That is core's half.

**Our half is that nothing in this plugin may hook a term deletion and go
looking for attachments**, which is the half a future build could break, by
adding a tidy-up that deletes "orphaned" images. `.claude/media-tags-test.php`
reads every term-deletion callback in the plugin with a tokenizer and requires
that none of them calls anything that writes a post. One IS registered,
`SFAF_Embed::flush_cache_for_term()`, and it writes none.

**What is left is an image with no row in the taxonomy at all**, which is exactly
what the **Untagged** filter asks for, so it surfaces rather than disappearing.
That filter is the one that matters most: a library gets organised by somebody
being shown what has not been done yet.

**AND THE SERIES ARCHIVE STAYS EVENTS ONLY.** `uc_series` is public and has a
rewrite, so attaching a second object type to it would put images into whatever
the theme renders at `/event-series/<slug>/`. `SFAF_Media::keep_archive_to_events()`
sets `post_type` back to `uc_event` on that archive's main query, and only on
the main query, because a `tax_query` somebody else built is theirs.

**THREE PERMISSIONS, DELIBERATELY NOT THE SAME SHAPE.**

```
UPLOAD   administrators
TAG      administrators and editors
PICK     everybody with caladmin access
```

An editor can tag images they cannot upload. That is intended: organising a
library and adding to it are different jobs, tagging is reversible and changes
nothing on any page, and an upload puts a file on the server forever.

**THE UPLOAD GATE IS A CAPABILITY FILTER, NOT A HIDDEN TAB.** portal.js hides
wp.media's Upload Files tab for anybody who is not a calendar admin, and a hidden
tab is a hidden tab: the upload endpoint is a URL and a POST to it is a request
anybody can construct. `SFAF_Media_Folder::gate_upload()` is the refusal, and it
is narrow in two directions. It only answers when the request carries the
picker's own flag, so an upload made anywhere else on the site is untouched, and
it only ever REMOVES the capability, so it cannot hand `upload_files` to somebody
who does not have it. **It is not a role write**: nothing calls `add_cap`,
`set_role` or touches `wp_capabilities`, and the answer is gone when the request
ends.

### One picture chooser, and where each kind of file lives

**THE SELF-BUILT PICKER IS `SFAF_Media::picker()` AND BOTH PUBLIC FORMS CALL
IT.** It is a `<details>` of radios with a search box portal.js reveals, built
for the staff request form in 3.67.0 and moved here in 3.74.0 when the community
form needed the same control. Neither public form has a logged-in user, so there
is no wp.media to open and no capability to open it with; radios in a `<details>`
work with no script at all, which on a page reached by a link on somebody's phone
is the difference between a control and a decoration.

**IT LEADS WITH THE EVENT'S OWN SERIES AND LISTS EVERYTHING ELSE UNDER IT.** Two
groups in one list rather than a toggle, because a toggle needs script and hides
half the library behind a control somebody has to discover. The series names are
part of what the search matches.

**THE CALADMIN PICKER IS STILL wp.media**, because there IS a logged-in user
there and the library's own search and upload are worth having. It opens on the
event's series, with **All calendar images** beside it as the way out; the term
id rides the library query the way the folder flag already does, and
`SFAF_Media_Folder::restrict_query()` reads both off the raw request for the same
reason.

**NO CALADMIN SCREEN OPENS wp.media NOW (3.113.8).** The event editor moved to
the inline picker in 3.94.0 and the series screen in 3.113.8. The series screen
calls `render_image_picker()` inline with `series_only`, so
`SFAF_Media::picker()` writes out "No picture" and this series' pictures and
nothing else, with no Other images group. A hidden `series_image_id` ahead of
the radios carries the stored id, so a save with no row on keeps it, and a
picture chosen from outside the series before is still written out and stays
chosen. The way in for a series with nothing tagged, which is why 3.90.0 had
stopped narrowing this screen, is **+ Upload a picture**: the file goes up with
Save through `save_series_upload()`, under the same `SFAF_Uploads::inspect()`
rule, into `calendar/` (`SFAF_Media_Folder::upload_to_series()`), tagged to the
series and set as its picture. It writes no `META_UPLOAD`, which is the event
upload's notice to websites@. There is no URL box: the save reads
`series_image_url` only when posted, and Remove (`reset_series_image`) clears
the id and the URL. The wp.media branch of `render_image_picker()` and
`bindImageField()` in portal.js were removed in 3.117.0; every picker is the
inline block, and `.claude/image-picker-test.php` reads what `initImageBlock()`
requires. `wp_enqueue_media()` is still called on the three screens with a
picker or a rich text box.

**WHICH FOLDER A FILE LANDS IN IS THE WHOLE DECISION.**

```
calendar/                series pictures: curated, each tagged to a series,
                         offered by every FEATURED picker and the Images screen
calendar-other/          Other images (3.110.3): pictures that belong to no
                         series, offered by the event editor's picker and the
                         Images screen, never by a public form
calendar-submissions/    working copies from people with no account, offered
                         by no picker at all, filed at approval
calendar-descriptions/   pictures that go INSIDE prose, offered only by the
                         Insert image chooser on the caladmin editor
```

**FOUR FOLDERS SINCE 3.110.3, AND EVERY ONE OF THEM IS A SIBLING.** None is
inside another, and that is not tidiness: `SFAF_Media_Folder` matches on an
ANCHORED `^calendar/`, so anything under `calendar/` is offered by the featured
picker and by the Images screen. A folder named `calendar/descriptions/` would
have put every floor plan and flyer in front of somebody choosing an event's
face. `calendar-submissions/` was named for that reason in the first place, and
`calendar-descriptions/` is named for it again.

> **SO THE EXCLUSIONS ARE STRUCTURAL RATHER THAN A LIST.** Nothing had to be
> told about the third folder to keep it out of the featured pickers; its name
> does the work. What had to be WRITTEN is the opposite direction:
> `SFAF_Desc_Images::library()` is anchored on its own prefix, so the Insert
> image chooser cannot offer a calendar picture or a submitted one. The
> assertion that guards this is a NAME assertion, because by the time it is a
> query the pictures are already in the wrong picker.

**WHY A DESCRIPTION PICTURE IS NOT A CALENDAR PICTURE.** A featured picture is
16:9 and is the event's face. A picture inside prose is whatever shape the prose
needs: a floor plan, a flyer, a photograph of a poster. Mixed into one folder,
every featured picker would offer floor plans and every description chooser
would offer event faces, and the person choosing would have to tell them apart
by looking.

**EVERY PICTURE IN A DESCRIPTION CAME THROUGH THE BUTTON.**
`SFAF_Desc_Images::sanitize_description()` is the pass the caladmin description
goes through on the way in: `wp_kses_post()` and then every `<img>` whose source
is not a file in `calendar-descriptions/` is dropped, whole tag and all. There
is no way to tell a pasted picture from a chosen one after the fact, so the
question asked is not "was this pasted" but "is this ours". It fails CLOSED: with
no uploads URL to compare against it keeps nothing, because a pass that fails
open is not a pass. The two public forms needed no change, because
`SFAF_Submissions::prose()` has never allowed an `img` at all.

**THE UPLOAD IS THE SAME GUARD WITH A DIFFERENT DESTINATION**, which is exactly
what `inspect()` was split out for. What differs is that there IS a logged-in
user, so core's `media_handle_upload()` does the move and attributes the
attachment to them. The endpoint is `wp_ajax_` only, never `nopriv`, and the
handler asks the calendar role again rather than trusting the hook name.

**A picture chosen from the calendar folder becomes the event's thumbnail
straight away**, on both public forms, because it is already approved and already
the right shape. **An uploaded one does not**, because it is a working copy in a
folder meant to be emptied, and nothing may point at it permanently. "Use this
image" was removed in 3.95.0 because it never worked and deleted a typed image
URL on the way past. **From 3.110.3 approval files it**: see "Pictures in three
places" below.

**`SFAF_Uploads::inspect()` is the one guard between a form and the disk.** Is
there a file, did PHP finish it, is it really an upload, is it small enough, do
two readers agree it is an image, and is it wide enough for a card. It was split
out of `store()` unchanged in 3.74.0 so caladmin's own upload gets exactly the
same checks and a different destination. **Two copies of that is the one
duplication worth refusing outright.**

**What differs between the two callers, and only this:** where the file goes,
what it is called and who it belongs to. A stranger's file name is discarded and
replaced; a name somebody typed in caladmin is kept, because it is what the
picker's search matches and what tells two photographs of the same event apart
at 64px.

### Pictures in three places (3.110.3)

**SERIES PICTURES, OTHER IMAGES, SUBMITTED.** Three folders, each a sibling under
uploads: `calendar/` (each picture tagged to a series), `calendar-other/` (no
series: a picture uploaded for one event, or one moved there) and
`calendar-submissions/` (from the public forms, unreviewed).
`SFAF_Media_Folder::offers()` is the folder rule from now on: series pictures and
Other images are pictures the calendar uses, and `sfaf_event_own_image_url()`,
the editor's preselection and naming and alt text ask it. `holds()` still means
series pictures alone, which is what tagging and a series' fallback want.
`SFAF_Media::pictures()` takes `place`: series, other, library (both), submitted
or all, and `search` and `active`, answered after the query because a file name
and a title cannot be OR'd in one WP_Query and the folder holds dozens.

**THE EDITOR'S PICKER IS TWO GROUPS**, `SFAF_Media::grouped_picker()`: the
series' pictures (every one written out with its series, narrowed by the script
to the dropdown's series, empty and saying so with none), then Other images,
never narrowed. Pictures of another series are not offered, and nothing from
`calendar-submissions/` is: the two queries name their places. "Show active
images only" keeps a picture an upcoming published event has as its OWN
picture; a series picture shown by fallback is not active through that. The
pending queue draws the same control. The public forms keep the list they had.

**THE UPLOAD RULE IS ONE FUNCTION.** `SFAF_Uploads::picture_rule_error()`:
exactly `PICTURE_WIDTH` by `PICTURE_HEIGHT`, at most `PICTURE_BYTES` (512000),
JPEG, PNG or WebP, and `RULE_MESSAGE` for every way of breaking it.
`inspect()` asks it unless called with the 'description' rule, which only
`SFAF_Desc_Images` uses. Every upload reaches `inspect()`: the Images screen,
the event upload, both public forms, and the series screen's
wp.media upload through `SFAF_Media_Folder::hold_to_picture_rule()` on
`wp_handle_upload_prefilter`. The editor checks the same numbers in the browser,
read from attributes the server writes. Nothing is resized or recompressed.

**+ UPLOAD A PICTURE FOR THIS EVENT** is a file input inside the event form
(multipart since 3.110.3), so the file goes up with Save and works with no
script. `save_event_upload()` runs after the picker's own save, so a file wins
over a radio; it lands in Other images under the name it was chosen with,
belongs to the uploader, becomes the thumbnail, and carries
`SFAF_Media::META_UPLOAD` (by, at, event). `notify_event_upload()` runs at the
end of every save and sends websites@ one message the first time an event is
saved with such a picture, then marks it `META_UPLOAD_SENT`: one per picture,
not per save, and not again when another event chooses it. Any level that can
edit the event; the route has already asked. Not on the pending queue.

**APPROVAL FILES A SUBMITTED PICTURE.** `render_approve_picture()` adds the
question to the approval dialog when the event still has a file in
`calendar-submissions/` (`SFAF_Media::submitted_picture()`): Tag to a series,
with the event's series chosen, or Other images. A series answer naming no
series refuses the approval before anything is published. `SFAF_Media::move()`
moves the file and every size, keeps the attachment id, rewrites any URL stored
as text (`_uc_image_url`, its typed copy, a series' image URL), tags or untags,
and the file becomes the thumbnail. Moving to Other images is refused while a
series has the picture as its own. Bulk Publish on the queue holds a submission
with a picture, because a bulk press never opens the dialog, and the bar says
so beside Publish. Rejecting trashes the event and stamps
`SFAF_Uploads::META_REJECTED`; when the event is deleted for good, which is when
WordPress empties its trash, `SFAF_Uploads::delete_rejected_pictures()` on
`before_delete_post` deletes its featured and extra submitted pictures that are
still in `calendar-submissions/` (3.110.4). The stamp is what limits it to
rejections, and the folder is what keeps a filed picture safe.

**THE IMAGES SCREEN** lists all three places for an admin and the first two for
an editor, with the place on each card and, on a submitted one, the event it came
with (`submitted_with()`, which looks in the trash too). Moves are admins'
(`media_move`, the caladmin gate). An Other image gets a series by moving; the
tag controls stay on series pictures.

### One PDF attachment per event (3.111.0)

**Event details, on Add event and Edit event, has an Attachment: a PDF upload,
a label (placeholder "Download event flyer") and Remove.** The event's row in a
list, on this site and in an embed, shows a button with the label under the
byline: Register's outlined variant, in a new tab, with the hidden "(opens in a
new tab)".

- **The event page shows the flyer (3.113.3), `SFAF_Attachments::flyer_html()`.**
  The first page as a picture with a solid (primary) "View flyer (PDF)" under
  it, the typed label replacing those words. The picture is the one WordPress
  makes on upload where Imagick reads PDFs (Ghostscript): the `medium` and
  `large` sizes in the attachment's metadata, read by `thumb()`.
  resources.sfaf.org makes them (checked 2026-10-20 through its media API: the
  four calendar PDFs all had them). A file with none gets a dark "Event flyer"
  card with a PDF mark and the same button.
- **`thumb()` asks `wp_get_attachment_image_src()`, never
  `image_get_intermediate_size()` (3.113.4).** Core's
  `image_get_intermediate_size()` fills in a size's `url` only when the
  metadata has a top-level `file`, and a PDF's never does: every picture made
  from it is under `sizes`, `full` included. So 3.113.3 found no preview for
  any PDF and drew the card on every event, the live one included, whose PDF
  had four. `image_downsize()`, behind `wp_get_attachment_image_src()`, is the
  core path written for a file that is not an image. **3.113.3's check stubbed
  the core function and handed back a `url`, which is the defect's whole
  mechanism**; `.claude/core-media.php` is core 7.0.1's logic for these
  lookups, and the checks load that instead.
- **A missing preview is made once, the first time the event page asks
  (3.113.4), `ensure_preview()`.** Only from `thumb()`, so only for a PDF in
  `calendar-files/` that an event points at, never the rest of the library.
  The attempt is stamped on the attachment (`_uc_preview_tried`) before it
  runs, so a file Ghostscript cannot read, or a request that dies part way, is
  never tried again; metadata is written only when a `full` picture came out.
  Delete `_uc_preview_tried` to have one file tried again.
- **Its styles are a `<style>` it carries, not `calendar.css`,** because the
  embed loads `calendar.css` and the flyer is the event page's alone. A rule
  added there would be a change to the embed.

- **`calendar-files/`, a fifth folder beside the four picture folders**, inside
  none of them, so no picker, the Images screen or Insert image offers a PDF.
  Told apart by the file path (`SFAF_Attachments::holds()`), with the same guard
  files as the submissions folder.
- **The rule is `SFAF_Uploads::pdf_rule_error()`**, asked by `inspect()` under
  its 'pdf' rule: 5MB or less, opening with the PDF signature, and finfo agreeing
  where finfo exists. Every failure is one sentence, "Attachments must be a PDF
  under 5MB." The browser checks the name and size first and says the same.
  **No public form takes a PDF**: `store()` never asks for the rule.
- **The event points at the file** (`_uc_attachment_id`, `_uc_attachment_label`).
  Both keys travel with a repeating event, through generation, Apply to all
  upcoming and Duplicate, so every occurrence shares one file. A series has no
  attachment and nothing is inherited.
- **Remove takes it off the event and deletes nothing.** The file is deleted
  when WordPress deletes the last event using it for good, which is when the
  trash is emptied (`SFAF_Attachments::delete_with_event()`), private events
  included in the question "does anything still use it".

### The event editor's actions follow the event's state

**EVERY EVENT USED TO GET THE SAME TWO BUTTONS**, Save and Publish, in every
state. On something already published those are two labels for one outcome,
because `keep` keeps `publish` and `publish` sets `publish`. Two controls that
look like a choice and are not teach people to stop reading the pair, and the
pair is what a draft genuinely needs.

```
published, scheduled   Save changes
pending submission     Reject, Save changes, Approve      (calendar admins; no
                       Cancel event or Delete until approved, 3.113.2)
pending, not a sub     Save changes, Publish
draft or new           Save draft, Publish
```

**ON A PENDING SUBMISSION THE OLD PAIR WAS WORSE THAN REDUNDANT.** Publish took
the route a draft takes and put the event on the public calendar, and that is
**not** the route the queue's Approve takes: no address joined the notification
list and no published notice was sent. Somebody who reviewed a submission
properly, by opening it and reading everything, published it in a way that told
the person who sent it nothing at all, and could not reject from that screen
because Reject was not on it.

**THE EDITOR POSTS THE QUEUE'S OWN TWO FORMS.** Same action, same nonce, same
prompt, same two ticks. The buttons carry `form=` because a form may not nest
inside the event form, which is the same reason the ticks in the prompt already
do. **There is no second way to approve**, which is the point rather than a
detail.

**ON A SUBMISSION WAITING FOR REVIEW, APPROVE IS THE MAIN ACTION (3.113.2).**
It is green and the size Publish has (`uc-editor-approve`), Save changes is the
plain `uc-btn`, and the row reads Reject, Save changes, Approve by CSS `order`
while Save stays first in the markup for Enter. Cancel event and Delete are not
drawn, buttons or dialogs, for anybody, until the event is approved. Above
600px the caption beside them shrinks (`:has(.uc-editor-approve)`) so Approve
stays on the row.

**WHO DECIDES A SUBMISSION IS WHO DECIDES ONE ON THE QUEUE**, and that is a
calendar admin. Both routes `wp_die()` on anybody else, so offering the decision
to somebody the route would refuse is a button that fails. An editor still saves
and still reads everything. A pending event that is NOT a submission is a
different thing, a contributor's own event waiting for review with nobody outside
to tell, and it keeps the Publish it has always had.

**NO UNPUBLISH.** Cancelling is how an event comes off the calendar and it tells
the people who registered. A second quiet route to making one disappear is a way
to do that by accident. Weighed and decided against; if the need arises it gets
built deliberately.

**THE THREE ACTIONS ARE ONE ROW (3.97.0), AND DELETE'S CARD IS STILL AT THE FOOT
OF THE SCREEN.** The row holds the buttons; the cards below hold the
explanations and the forms they post. This section said Delete was not in the
row at all, which stopped being true in 3.97.0.

```
a draft          Delete   Save draft     Publish
                 red      YELLOW         GREEN, largest

an existing      Delete   Cancel event   Save changes
event            red      RED            GREEN, largest
```

**GREEN AND LARGEST MARK WHATEVER PUTS THE EVENT IN FRONT OF PEOPLE.** On a
draft that is Publish; on an existing event there IS no Publish, so it is Save
changes, which was yellow until 3.98.0 and left that row with two reds and its
only safe button the quietest thing on screen. Yellow marks the in-between save
and therefore appears only on the draft row. DESIGN.md records the exception by
name, because it inverts what that file says about yellow.

**CANCEL EVENT IS RED (3.98.0), NOT AMBER.** It takes the event off the public
calendar and mails everybody who registered, which is Delete's neighbourhood of
consequence rather than "careful". The two reds are told apart by their labels
and Cancel event is the one of the two that asks which dates.

**NEITHER DELETE NOR CANCEL EVENT MAY BE THE FIRST SUBMIT IN THE MARKUP.** A
browser sends an Enter keypress in a text field to the form's first submit
button in DOCUMENT order. Save is first and stays first; the left-to-right order
is CSS `order`, which moves neither the document nor the keyboard. Delete also
carries `form=` pointing at its own form, so implicit submission cannot reach it
whatever the order, and since 3.112.1 neither button in the row submits at all:
each only opens its dialog. The tests assert all three.

**CANCEL EVENT AND DELETE OPEN CENTRED DIALOGS (3.112.1).** Each button in the
row names a panel (`data-uc-dialog-open`), drawn after the row and outside the
event form, holding the explanation, the form and the button that acts.
portal.js lifts the panel into a `<dialog>` opened with `showModal()` and puts
it back, hidden, when Keep, the dim or Escape closes it; the component restores
the panel itself rather than waiting for the close event. **With no script the
panels are simply on the page** and their Keep buttons stay hidden, the same
arrangement as the approval prompt. (3.112.1 drew a tag's Delete with it too;
Tags are set aside, §8.)

- **Cancel asks which dates** on an event with more than one upcoming date in
  its group (`cancel_scope`: this, or `all_upcoming`, the group a save to all
  upcoming reaches, less any event this person cannot edit; never a past one).
  The email question counts the dates chosen, and with nobody to tell, the
  dialog's own button is the only question.
- **Every cancel redirect carries `edit_scope=this`**, so the editor does not
  ask "How should this save apply?" after a cancel, a reinstate or Remove from
  the calendar.
- **Delete posts the same route the events list posts** and inherits its
  refusal: on an uncancelled event with registrations no Delete is offered, the
  editor says why, and the route refuses a constructed post. The ladder still
  holds in what each dialog says: cancelling keeps the registrations and offers
  to tell everybody; deleting keeps nothing and cannot be undone.
### Edit event's links, and the event page before it is public (3.122.0)

**At the top of Edit event**, between Take the tour and Back, drawn by
`render_event_page_links()`: View RSVPs (n), the RSVP list with
`sfaf_get_rsvp_count()`, the confirmed registrations (3.123.0; a text link
reading RSVP list before), for an event that takes RSVPs here
(`sfaf_event_takes_rsvps()`) and a person `can_edit_event()` lets into the
list; then the event page in a new tab. `SFAF_Preview::link()` decides which:

- **Published**: View event page and a copy icon, both carrying
  `get_permalink()`. A private event is published, so this is its private link,
  the one "Who can find this event" shows.
- **Scheduled**: the same, carrying the address the event will have. WordPress
  gives a scheduled post the `?p=` form, so the post is asked as published.
- **Draft and pending**: Preview, at `?uc_preview=ID` on the home URL, and no
  copy icon. A draft has no address of its own yet; `?p=` was not used because
  `redirect_canonical()` rewrites it.
- **Add event**: nothing, as it has no page yet.

**Who sees a page that is not public yet.** WP_Query finds the event and then
drops it for anybody without WordPress's own edit capability, which calendar
staff do not have. `SFAF_Preview` holds the event in `posts_results`, before the
drop, and puts it back in `the_posts` when the request is signed in, the person
has a calendar role, and `SFAF_Portal::user_can_edit_event()` says yes, for a
draft, pending or scheduled event only. Anybody else gets the 404 they always
got: nothing is widened for a visitor. The page carries a **Preview** band
(`SFAF_Preview::banner()`, above everything, the cancelled notice's shape in the
accent), is `noindex, nofollow`, and is sent with no-cache headers,
`DONOTCACHEPAGE` and LiteSpeed's `no-cache`, because resources.sfaf.org runs
LiteSpeed Cache and a cached preview would reach the next visitor. The band's
style is printed with it, not in `calendar.css`, which is the embed's stylesheet
too. **A registration posted from a preview is refused** by the RSVP handler,
which takes registrations for published events only.
### The series page is built like the editor (3.116.0)

**The same layout, the same bar.** One form (`#uc-series-form`) holding the
editor's two columns of `uc-bento-card` topic cards. **Main**: Title (the name,
marked required and labelled by the card heading, and the slug), Series details
(Featured Image, Description, Video), RSVP (the choice and the registration
agreement), FAQs (the FAQ set). **Side**: Language, Classification (categories
and organizers), Links (Donation link in emails), Team and access. Then the
schedule, which posts its own forms, and after it the editor's sticky bar:
Save changes (Create series on a new one), green, reaching the form by `form=`,
and **Remove series as a red text link at its left**, as Delete is on Edit
event, opening the screen that asks. The form carries `data-uc-leave-warn`, so
leaving with unsaved changes warns, and "Fields marked * are required."

**The words are the editor's.** No "Default" in front of a label; the card says
what a field is and its hint says what an event takes from it. The schedule's
times are Start and End.

**The controls are still the series page's own** where they differ from the
editor's: categories and organizers as ticks, the donation link as an address,
Team and access drawn by `render_series_access()`. Bringing those to the
editor's controls was not part of 3.116.0.

### The editor's cards, and the bar (3.107.0, series card moved 3.107.1)

**Main column**: Series and language, Title, Schedule, Location,
Registration, Event details (the description, Insert image, the featured
picture and its URL, the video), FAQs, Classification, Notifications, then the
catch-all. **Side column**: Links (the donation dropdown and the Volunteer
link), Display, then Who can edit this on an existing event. The series card
is printed directly at the top of the main column; the side column is still
buffered first so the catch-all stays the last field render. Every card carries `data-uc-card`, a
stable name for a later guided tour; `DESIGN.md` 4 lists them.

- **RSVP** (Registration until 3.113.3) opens on one choice, No RSVP, RSVP
  Here or External RSVP (`SFAF_Register_Elsewhere::render_rsvp_choice()`),
  then Cost, then Email required, Capacity and the questions, drawn from the
  shared RSVP list by name, so the registrations screen draws the same
  controls. **The choice is not stored.** `choice()` reads it from
  `_uc_reg_mode` and `_uc_rsvp_enabled` (another site first, then the tick,
  and hybrid is always RSVP Here), and `apply_choice_to_post()` turns the
  posted choice back into `reg_mode` and `rsvp_enabled` before the two saves
  that already read them, so every event opens on the choice that matches it
  and nothing stored changed meaning. The card places `rsvp_enabled` without
  drawing the tick, so the catch-all cannot draw it either. An imported event
  has no choice and keeps the locked tick and its line. RSVP Here shows the
  settings and the script hides them for the other two, so with no script they
  show and still post; nothing hidden is cleared. Cost shows under every choice.
  Location holds the place only.
- **The action bar is sticky to the window's foot** and outside the form as
  before (`form=` on every button). It carries `uc-editor-actions`, which is
  what the `order` rules and the main action's size in `portal.css` select on:
  **no markup carried that class before 3.107.0**, so the documented order
  Delete, Save draft, Publish (and Delete, Cancel event, Save changes) had never
  rendered. The Cancel and Delete line under it is on Edit event only.
  **From 3.113.3 an existing event's bar has one solid button**: Delete is a
  red text link at the far left (`order: -1`, ahead of the note), Cancel event
  is the plain button outlined, Save changes is green. `DESIGN.md` has the table.
- **A staff request's panel is one line (3.113.3)**: "Requested by [name] on
  [date]", the name a mailto, with the repeat, the place, who else to tell, the
  notes and any picture under it when they exist; no card. A community
  submission keeps its "Submitted by a member of the public" card.
- **The picture list follows the series dropdown** on Add and Edit, with no
  save: `SFAF_Media::picker()` takes `series_follow` and emits the series
  attribute even for 0, and `initFixedSeriesImageFilter()` reads the dropdown
  when there is one. A chosen picture outside the series stays chosen and
  visible, with one line under the picker.
- **The FAQ set dropdown starts empty**, and preselects the one set whose name
  starts with the series' name when exactly one does, on load and as the series
  changes, until somebody picks a set.
- **The weekday follows the date on a new event**: the recurrence control takes
  `follow_date`, emitted only on Add event and only when no prefill named its
  own days, and stops following the moment a weekday tick is touched.
- **Organizer** uses the category chips' pattern; the checkboxes are still the
  form.
- **One sign-out**, in the sidebar foot; the top bar shows only below 720px.
- **Add event opens on "A venue"** (3.108.0), decided in
  `render_location_field()`: a venue if the event has one, "A venue" for a new
  event when any venue exists, otherwise the address. The series prefill ticks
  the radio itself, so it still switches to the address when it brings one.
  The request forms have their own venue select and are not affected.
- **The tour** (3.108.0). "Take the tour" beside the page title, a button.
  `editor_tour_steps()` is the one list of steps, in page order, each a
  `data-uc-card` name, the name shown and the caption. **From 3.122.0 a caption
  follows the event**, read from the same facts its card is drawn from: the
  series card on Add and on Edit, Repeats and Edit the schedule, a private
  event's link, an imported event's RSVP and Notifications, and the buttons the
  action bar has (`editor_tour_bar_text()`, the same tests the bar makes). The
  links at the top of Edit event (`page-links`) and the two panels above the
  form, an imported event's (`imported`) and a public submission's
  (`submitted`), are steps too. `initEditorTour()` drops any step whose card is
  not on the page and drawn, which is the whole skip rule. It stores nothing and
  never starts itself. While it runs every other child of `<body>` is `inert`,
  and Tab is trapped by hand as well. **A card added to either editor fails
  `.claude/release-31220-test.php` until it has a step**: every `.uc-card`,
  `.uc-bento-card` and `data-uc-card` on Add event, and on Edit event in ten
  states must be, or sit inside, a card the tour captions, and each caption must
  name the buttons its card draws and none it does not.
- **FAQs are folded on the editors** (3.108.1): `faq_repeater()` takes `$fold`,
  which only the editors pass, and `sfaf_faq_row_folded()` draws a head (the
  question or "New question", Edit, the remove icon) over the same fields, so
  the save is unchanged. `initFaqFold()` keeps one open, opens a row "+ Add FAQ"
  appends and leaves a set's rows shut. The FAQ Sets screen, wp-admin and the
  public forms keep the open rows. **FAQs have no reordering**; nothing there
  ever had a drag handle.
- **One inline notice** (3.108.1): `.uc-notice`, the Green family's tint and ink,
  is what the prefill, the FAQ set and Insert image say after they act.

### Add event and Edit event offer the same settings (3.109.0)

The rule is CLAUDE.md 7's: every setting that shapes the event is on both
editors, applying at the first save where it needs the event to exist. Actions
on a saved event may be Edit-only, and each carries `data-uc-saved-action` in
the markup naming which: `cancel` (the Cancel event disclosure, and the card a
cancelled event shows), `delete`, `access` (Who can edit this),
`manage-series` (the series banner's link), `edit-schedule`, `faq-form` (the
no-JavaScript FAQ set form, which posts to the saved event), `private-link`,
and from 3.122.0 the links at the top of Edit event: `rsvp-list`,
`view-page`, `copy-link` and `preview`. The series prefill carries
`data-uc-add-only="series-prefill"`, and Add event's team rule (3.141.0)
`data-uc-add-only="team-rule"`.

**Add event's team rule (3.141.0, Mark's).** For somebody who may set Team and
access, while teams exist (`add_event_team_rule()`): on exactly one team, it
is ticked from the start, kept ticked when the series dropdown changes the
rest, and can be unticked; on several teams or none, Save draft and Publish do
not leave until a team is ticked (portal.js stops the submit before caladmin's
post check hears it). The server asks the rule again and keeps a post that
arrives without a team as a draft, flash `team_required`, so nothing typed is
lost. A contributor's card is read-only and has no rule; Edit event has none;
the staff request form is untouched.

`.claude/notifications-card-test.php` renders Add event, an existing draft and
a published event, in a series, with FAQ sets: every control outside a marked
action must be on both, keyed by its card and its kind, name and value or its
words, and a marker outside those names fails too. Against the published event
the save buttons are left out, because Save changes stands in for Save draft
and Publish there. **Cost, Age range, Contact, the venue website and the
Attachment are on both from 3.111.0**, and there is no Other details card; the
same test fails when a manager field the editor can offer is placed by no card.

### Descriptions are rich text, with a deliberately short toolbar

Event descriptions are `post_content` and have been plain text until 3.38.0.
They are now `wp_editor()` in teeny mode with **bold, italic, links, both list
kinds and one heading level**, and nothing else. No font colours, no sizes, no
alignment: the brand guide governs colour and type, and a full toolbar is how a
calendar ends up with events in purple Comic Sans that cannot be unpicked
because the styling is inline on every paragraph.

**The one heading is h3.** The event page's title is the h1 and its sections sit
at h2, so a heading typed into a description has to start below both or it
breaks the reading order for anybody navigating by headings. `block_formats`
offers exactly Paragraph and that level, so a competing level cannot be chosen.

**It degrades to a textarea.** caladmin builds its own document rather than
running through `wp_head`, so TinyMCE is being started somewhere it usually is
not. If its scripts do not run, `wp_editor()` leaves a plain textarea holding the
same content, and `wp_kses_post()` on save means the stored value survives
either way.

**Nothing carries over badly and nothing was migrated.** `wp_editor()` and the
event page's `the_content()` both run stored content through `wpautop()`, so a
plain-text description written before this reads as the paragraphs it always
looked like.

**Emails are unaffected, because the description is not in any of them.** The
confirmation, reminder, alert, summary, cancelled and changed messages are built
from the event's title, date, time and location plus an optional per-event
`custom_body`. `SFAF_Notifications` never reads `post_content`.

**What rich text did break, and what fixed it.** `wp_trim_words()` strips tags
with `strip_tags()`, which joins the text either side of a tag with nothing
between: `<p>One</p><p>Two</p>` becomes `OneTwo`. Card summaries have always been
plain text so this never bit, and it would have bitten every card on the public
calendar and in every embed the day this shipped. `sfaf_flatten_html()` turns
block tags into spaces **before** stripping, which is the only order that works.

**`post_excerpt` IS NEVER THE EVENT'S OWN TEXT, and no screen offers it.**
`save_event_from_post()` writes `post_content` from the description field and
touches the excerpt nowhere, so the only things that ever put a value in it copy
one from another post: the duplicate action, and `SFAF_Recurrence`, which hands
every generated occurrence the SEED's excerpt alongside the seed's content. An
occurrence whose description is later edited therefore carries its own
`post_content` and the seed's `post_excerpt` for the rest of its life, and
nobody editing the event can correct it, because the field is not on the form.
Anything reading the excerpt in preference to the content is reading the text
the whole series shares. **When the excerpt is empty the two agree**, because
WordPress auto-trims the content to build one, which is why this looks
intermittent rather than constant.

**So a calendar entry asks `sfaf_event_calendar_description()`**, which is the
event's own `post_content`, flattened. The `.ics` and the Google Calendar URL
both ask it, because they are two buttons in one row and must not describe one
event two ways. It does **not** fall back to the excerpt: that would put the
copied text back on exactly the events that have one.

**AN EVENT WITH NO DESCRIPTION OF ITS OWN SHOWS ITS SERIES DESCRIPTION**
(3.98.0), and that is the answer to a question that sat open in the handover for
months. It was "nothing" until then, which is what every surface showed.

**ONE RESOLVER, THREE RUNGS, FIVE SURFACES.**

```
1. the event's own post_content     what the editor writes
2. its series' description          3.98.0
3. nothing

the event page      single-uc_event.php
the card summary    SFAF_Shortcodes
the SEO summary     SFAF_Seo, the meta description and the JSON-LD
the .ics            sfaf_output_ics()
Google Calendar     sfaf_google_calendar_url()
```

`sfaf_event_description_html()` answers rungs one and two,
`sfaf_event_description_text()` flattens it for the three that want plain text,
and `sfaf_event_description_is_series()` answers the editor's one question:
whether to say "This event will show the series description" under an empty
field.

**THE EVENT PAGE KEEPS `the_content()` FOR THE ORDINARY CASE** rather than
running the resolved string through `apply_filters()` in every case, because
`the_content()` also handles the more tag, paging and the global post. Only the
empty case takes the other branch, so an event with its own description renders
by exactly the path it always did.

**THE PREFILL'S OFFER TO COPY THE DESCRIPTION IN IS A DIFFERENT THING and is
unchanged.** `SFAF_Series::prefill_data()` writes the series description into a
NEW event's own `post_content`, which makes the words the event's and editable.
The fallback above is what happens when nobody does that. The series also
supplies the **image**, the **FAQ set** and the **video** when an event has none
of its own.

### The time control is ours, and `step` was never going to work (3.98.0)

**`step="300"` ON AN `<input type="time">` IS A VALIDATION RULE, NOT A PICKER
RULE.** Every browser enforces it on submit, naming the two nearest valid times;
no browser makes its spinner or its dropdown honour it. So five-minute steps
refused 6:07 while still taking thirty presses to reach 6:30. **This was asked
for twice and "fixed" twice**, both times by setting that attribute, which is
why the shape of the mistake is worth more than the fix.

**ALL TWELVE CONTROLS ARE `sfaf_time_field()`**: an hour list of twenty-four,
labelled through `sfaf_ap_time()` so they read the way every other time on the
calendar reads, beside a minute list of exactly twelve. Two native `<select>`
elements, so the keyboard, the type-ahead, the phone's own wheel picker and the
screen reader announcement are the platform's, and
`:where(.uc-portal) :where(select)` gives them the chevron and the end cap with
no rule written for them.

**NO SCRIPT AT ALL, AND THAT IS THE POINT.** The pair posts under `<name>_h` and
`<name>_m`, and `sfaf_normalize_time_post()` on `init` at priority 0 folds them
back into `<name>` before any save path runs. Every read site still reads
`$_POST['start_time']` and still gets `H:i`; the meta keys are untouched and
nothing migrates. **Writing to `$_POST` is deliberate**: the alternative was
fourteen call sites that all had to be found, which is the shape of several
entries in section 7. A hidden field kept in sync by JavaScript would have given
up the no-script case for nothing.

> **AN EXISTING TIME OFF THE FIVE-MINUTE GRID KEEPS ITS EXACT MINUTE.** The
> import wrote times from an export nobody here has read every row of, and
> rounding one into the form would change somebody's answer without telling
> them. Such a value joins the minute list as a thirteenth entry marked
> **(current)** and is gone the moment somebody chooses another. **Nothing is
> ever silently rounded**, on screen or on save.

**`sfaf_time_step_attr()` AND `.claude/time-step-test.php` ARE DELETED.** The
function decorated an input type that no longer exists anywhere, and the test
asserted that every time input carried it: with none left it passed on zero
controls while its own summary repeated the claim that had turned out false. A
check that can only pass is worse than no check.

> **THE FOLD NEVER RAN ON A REAL REQUEST FROM 3.98.0 TO 3.104.0.** WordPress
> calls an action that carries no arguments with an empty string, so
> `sfaf_normalize_time_post()` received `''` where it expected its default
> list and folded nothing. A new event saved no times and, from 3.99.0, was
> held by the publish rule for "a start time and an end time"; an existing
> event kept its stored times and silently dropped a change; both public forms
> refused every submission with "Give a start time." It now takes anything that
> is not a non-empty list as the default. **Every check had called the function
> by hand with no argument, the one call WordPress never makes, and every save
> test posted `start_time` directly, which no browser does.**
> `.claude/publish-times-live.php` presses the real buttons in Chrome and runs
> the POST through the hook as WordPress runs it (`kit_run_hook()`).

### "Has this field been filled in" is asked in two languages, off one list

`SFAF_Sources::completeness_fields()` is that list. The server reads storage
through `field_is_filled()`; the browser reads the FORM, because the warning has
to clear as somebody types rather than stating what was true at page load.

**The entry's `inputs` is the `name` attribute exactly as the editor emits it,
brackets and all.** That is the string a DOM selector needs, and the `$_POST`
key is that minus a trailing `[]`, derived by `post_key_for_input()`.

> **3.49.1: THE LIST HELD THE POST KEY, AND THE TWO ARE THE SAME STRING FOR
> EVERY FIELD EXCEPT THE TWO THAT TAKE SEVERAL VALUES.** Categories have been
> multi-select since 3.8.0 and organizers since 3.40.0, so the controls are
> `category[]` and `organizer[]`. `[name="category"]` matched nothing, the live
> check took its "these controls are not on this form" branch, and that branch
> answers from stored state. On an imported event nobody has saved, stored state
> is empty, so ticking every box on the screen never cleared the warning.
>
> **The fallback branch is what made it silent.** A selector matching nothing is
> indistinguishable, at runtime, from a field that genuinely is not on this
> screen, and the second is a real case worth keeping. So the branch stays and
> the TEST carries the weight: `.claude/completeness-test.php` renders the real
> manager controls and asserts every declared input matches a real name
> attribute. Nothing else can see the mismatch, because neither file is wrong on
> its own.

**A rich text field does not keep its value in the control that carries its
name.** TinyMCE holds the content in an iframe and writes it back to the
textarea at submit, so reading `.value` gives the page-load value forever. The
browser side asks the editor when one is running and not hidden, and binds to
the editor's own events, because typing in an iframe fires nothing on the form.
A hidden editor means the plain-text tab is showing and the textarea is then the
truth.

**A checkbox carries its value whether or not it is ticked.** `checked` is the
only thing that answers for a checkbox or a radio, and asking a category box for
`.value` returns a term id, which reads as filled. That was not the shipped
fault but it was one edit away from being the next one.

**The three shapes are named in the engine's own comment**, between the markers
`.claude/completeness-test.php` slices it from. Keep the markers.

### What is required, and where the mark comes from (3.99.0)

**Each public form has ONE list of what it requires**, and everything reads it:
`SFAF_Request::required_fields()` and `SFAF_Submit::required_fields()`. The
validator refuses from it, the asterisks and the `required` and aria-required
attributes are drawn from it, and `initRequiredMarks()` in portal.js re-reads
the conditional entries as somebody answers. A mark typed onto a label would be
a second answer to "what is required", free to disagree with the first. The
machinery is in `SFAF_Submissions`: `required_errors()`, `required_mark()`,
`required_attr()`, `required_payload()`.

**An entry is keyed by the error key the form already used**, and holds the
message, the `inputs` (name attributes; answered when ANY has a value, which is
how "an email or a phone number" is one requirement), a `when` (input =>
value, all of which must hold) and a `carry`:

- `required` for a control that can take the attribute;
- `aria` for one that cannot: **the rich text description**, because TinyMCE
  writes the textarea back only at submit, after the browser has validated, so
  a `required` one blocks the form with nothing on screen; and **each half of
  an either-or pair**, because `required` on both would demand both;
- `legend` for a group of tick boxes, which can carry neither, so the legend
  says "(required)" in words.

**What is required did not change when the lists were written.** 12,000
generated submissions produced the same refusals, key and message, from the old
validators and the new ones. The checks left inline in `validate()` are about
FORM (a date that has passed, an address that is not one), and they replace
"missing" for the same field because they are the more specific thing to say.

> **"0" IS AN ANSWER.** The first draft counted "0" as empty everywhere, because
> it is the venue select's "enter it by hand", and a description of "0" was
> refused where it had always been accepted. Only the venue means nothing by
> it, and `SFAF_Submit::required_values()` says so for that field alone.

**The request form's organizer entry exists only when there are organizers to
tick**, the $offered rule from the other side. The one-field link request page
is not given the line or a mark: it has one field.

**THE EDITOR PUBLISHES ONLY A COMPLETE EVENT.** `SFAF_Sources::publish_fields()`
is the list: title, date, start time, end time, an organizer, a category, a
description, and a location, which is a venue, an address, or the online tick
(hybrid counts). It sits beside `completeness_fields()` and is not part of it:
that one is "what did this PLATFORM leave for a manager", empty for a hand-made
event, and the import warning is unchanged.

- **Asked before anything is written**, by `publish_missing_from_post()`,
  because the answer decides the status the event is written WITH, and
  publishing then unpublishing would send mail and generate a series. Each field
  is read from the POST when the form showed it and the platform does not own
  it, and from storage otherwise.
- **`SFAF_Organizers::requirement()` is the one verdict**, extended rather than
  joined by a second check. It holds a publish for anything missing, refuses
  only the organizer case it always refused (unticking every organizer on an
  event that had some), and keeps the direction rule: **an event already
  published is saved as it is**, exactly as one of the hundred always was.
- **Held means saved as a draft** (or left at the status it had, for a pending
  event), with one flash naming every missing field: "Saved, and not published.
  Add a category and a description, then publish." The keys ride the redirect
  as `needs` and only keys the list knows are printed.
- **A draft needs only a title**, and the title field's own `required` is what
  says so; the editor uses the attribute nowhere else, because the browser would
  refuse a draft. A save that arrives with no title anyway is still stored as
  "(untitled event)", as it always was.

**EVERY OTHER WAY OF PUBLISHING ASKS THE SAME LIST (3.103.0).** Until 3.103.0 the
gate was the editor's save alone: Approve, bulk publish on the events list and
on a series' schedule each set the status their own way, so a submission with no
category could go live from the queue while the editor would have held it.
`SFAF_Sources::publish_missing( $id )` is the same list asked of STORAGE, for
the routes that write nothing but the status:

| Route | How it asks |
|---|---|
| Approve, on the queue and in the editor's request panel | `SFAF_Portal::publish_one()` |
| Publish on the pending queue's bulk bar | `SFAF_Portal::publish_one()` |
| Bulk publish on the events list | `SFAF_Series::publish_skip_reason()` |
| Bulk publish on a series' schedule | `SFAF_Series::publish_skip_reason()` |

`publish_one()` is the check and the status write together, so Approve and the
bar cannot disagree; `publish_skip_reason()` asks the list last, after its five
older tests. **Nothing is refused silently**: every held row is kept in a
transient and `render_held()` lists it on the page the redirect lands on, by
title, linked to its editor, with what it needs. The import row's own Publish
has always opened the editor, so it always had the rule.

**A DESCRIPTION IS THE EVENT'S OWN OR ITS SERIES'**, in both halves of the rule
(3.103.0). An event with none of its own shows the series description on every
surface (3.98.0), and 3.99.0 held such an event for a description it already
showed. The editor asks the series the event will be in AFTER the save, and
counts a category or organizer the series is about to fill as filled; see
"Series defaults" in section 2.

**Tested in a miniature WordPress.** `.claude/wp-kit.php` loads the whole
plugin against an in-memory store, so `publish-gate-test.php` runs the real
save and asserts the status it wrote, and `required-marks-live.php` renders all
three forms in Chrome and compares every mark and attribute, through nine states
of the community form, with the server's own reading of the same list.

### There is no way to save a half-finished imported event

**An omission, not a decision, and it is worth knowing before somebody loses an
afternoon.** The editor's left button is decided by `$keep_status`, which is
true for `publish`, `pending` and `future`. An imported event sits in the custom
`uc_imported` status, which is in none of those, so the button is **"Save
Draft"**, and `save_mode=draft` sets the status to `draft`.

**What that costs.** `SFAF_Sources::queue_ids()` matches `uc_imported` and
`uc_dismissed` only, and the unified pending list of 3.49.0 merges
`uc_imported` with `pending`. A draft is in neither, so saving work in progress
takes the event **out of the queue it was being reviewed in**, and it is then
findable only through the Events list under a status filter.

**Leaving the editor with unsaved changes warns (3.113.2)**, on Add event and Edit
event only; every other caladmin screen still lets work go silently, with the
browser draft (§5) as the net. So a manager who fills in half an imported
campaign and leaves is told, though there is still no way to save that work in
place.

> **The one-line version of the fix is adding `uc_imported` to `$keep_status`,
> and it is deliberately NOT in 3.49.1.** It changes which events stay in the
> queue after a save, which is a behaviour change rather than a bug fix, and it
> wants deciding rather than slipping into a patch release. The queue's own
> manager panel already saves these fields in place, through
> `save_manager_fields`, without touching the status, so the capability exists;
> what is missing is the same thing from the full editor.

### The pending queue is one list, and the filter is not the badge

**One list, with controls over it (3.49.0).** It used to stack three blocks:
imported events, dismissed imports, then a separate table headed "Submitted for
review". Three blocks meant knowing which block a thing would be in before you
could look for it, and the two that held actual work were ordered by different
rules and drawn two different ways, one a list of rich rows and one a
five-column table. **Nothing about "this needs a decision" differs between an
import and a submission**, so nothing about the row does either.

**Kind and shape are different questions and are answered separately.**

| | What it answers | What decides it |
|---|---|---|
| `kind` | what this IS | `SFAF_Submissions::kind()` |
| `shape` | which actions it takes | which queue it came out of |

An imported event that was published and then set back to pending is kind
`import` and shape `submission`: it is still an import, and Publish and Dismiss
are no longer what it needs. Conflating the two is the same mistake as the three
faults below, one level up.

**The two sources cannot overlap.** Imports sit in the custom `uc_imported`
status and submissions in WordPress's own `pending`, so the queries are disjoint
by construction. The id is still the array key, because "cannot overlap" is a
fact about today's statuses and a row printed twice is a worse failure than one
missing.

> **A ROW WHOSE KIND MATCHES NO FILTER IS STILL UNDER "Everything".** An event a
> contributor set to pending by hand is kind `local`, carries no badge, and
> belongs to none of the three filters. It is in the unfiltered list, and that is
> the whole point: **the one thing that must never happen on this screen again is
> a pending row that is in no list at all.**

**It opens newest first, and that is a decision about what this screen is.** A
work list is not a calendar. What arrived most recently is what nobody has
looked at yet, and it matters more than what happens soonest: an event three
months out submitted an hour ago needs a decision, and an event next week
reviewed yesterday does not. The Events list sorts by when things HAPPEN because
it answers a different question. Event date is offered as a second sort, and
**anything dateless sorts last in both directions**, because imports arrive
without one by design and reversing a sort must not park all of them on top.

**Rejected and dismissed is its own tab (3.113.2), and that is not an
exception.** Dismissed and rejected are outcomes, not kinds: those rows have had
their decision taken, so folding them into the work list would put things nobody
must act on among things somebody must. The tab is `?view=closed`, last in the
row with its count, and draws only `render_closed_queue()`: dismissed imports
(`uc_dismissed`, with Publish and Restore) and rejected submissions (trash with
`SFAF_Uploads::META_REJECTED`; anything trashed another way is not listed).
Until 3.113.2 Dismissed was a card under the queue, folded shut in 3.113.1.

- **Delete permanently** on every row, behind `data-uc-confirm`, posts
  `pending_purge`: an admin's, and only for those two states, so a published
  event or one trashed from the Events list is refused. `wp_delete_post( $id,
  true )`, which fires `before_delete_post` and so the deleted-id record (§3).
- **WordPress still empties the trash after 30 days**, so a rejected row leaves
  the tab on its own; a dismissed one stays until deleted.

**The badge identifies and the filter narrows; they are not alternatives.** The
kind badges from 3.46.0 stay on the rows.

**One "still needs something" state, and it covers submissions too** (3.68.0).
The amber row and the pencil began as the imports' state: a GoFundMe Pro
campaign arrives needing an image and a description **every time, by design**,
which is why the mark is amber and a pencil rather than red and an exclamation.
It answered nothing at all for anything else, because
`SFAF_Sources::missing_manager_fields()` returns `array()` for an event with no
source, by its first guard.

- **A submitted event can arrive with no location.** Neither public form
  requires one, and the staff form will accept a request with neither a venue
  nor a typed address. **That stays deliberate:** both forms land here and a
  manager decides before anything is published, and a field somebody cannot
  answer means an abandoned form rather than an incomplete submission.
- **So the state was extended, not duplicated.** `missing_fields()` takes a
  named list and `missing_manager_fields()` delegates to it, so the mark, the
  amber row and the wording all still come from `field_phrase()` and
  `field_is_filled()`. A second mechanism would be a second answer to "what is
  this event still missing".
- **An online event is not missing a location.** `SFAF_Online::set_online()`
  deletes `_uc_location`, because there is nowhere to be, so the bare meta test
  would have marked every online event forever. That correction applies to the
  import path as well, where the same thing was true and nobody had met it yet.

> **THIS QUEUE HAS HAD THREE MARKING OR FILTERING FAULTS AND NOT ONE WAS VISIBLE
> IN SOURCE.** A badge that asked "does it have a request email" when both forms
> write one; a query that asked "did you write it" of a post nobody wrote; and
> the same queue scoping itself to the current user. Every one shipped with
> checks in place that proved a string existed somewhere.
>
> So `.claude/pending-queue-test.php` **renders the screen** and reads the rows
> back out of the HTML by their `data-uc-id`, asking the question a person asks:
> is my thing in this list, and is it under the right tab. Six faults were
> planted to prove it can fail, including the two real ones above. All six were
> caught. See the note in §1 on what a rendering test can and cannot prove.

### The pending queue's bulk bar (3.103.0, one panel from 3.104.0)

**A tick on every row and a bar above the list: one panel of Series, Categories
and Organizers side by side with a single Apply, then Publish and Dismiss.** It
is the events list's arrangement, stacked:
one form, one set of ticks, `uc_action` names the form and `uc_do` the button.
The rows hold forms of their own, so the ticks join the bar by `form=` and
`initTickPickers()` reads them through `form.elements`. Every button is typed
and inside the bar's form, the 3.97.1 and 3.98.1 rules.

**`pending_bulk_apply()` does the work and returns what happened;** the route
around it redirects. That split is what lets `.claude/series-defaults-test.php`
run it. The ticks narrow and never widen: a ticked id that is not in
`pending_entries()` now, or that `can_edit_event()` refuses, is named and not
touched, and nothing reads the queue to decide which rows to act on.

- **Apply writes every control that has a value and leaves a blank one alone**
  (3.104.0). A blank control never means "clear this"; there is no way to
  empty a field from the panel, and that is deliberate. 3.103.0 had a button
  per control, so setting all three on forty rows was three presses and three
  saves per row.
- **One save per row, in a fixed order**, `pending_apply_one()`: ticked
  categories and organizers REPLACE the row's, one call each with the whole
  set, and the series is written LAST, so its defaults fill only what the row
  still lacks and never replace what the same Apply just set. The series fills
  a lacking row even when it was already in that series; see "Series defaults"
  in section 2.
- **A row is refused whole, never in part.** When its source owns a field the
  panel would write, nothing is written to it and it is named. A row the Apply
  would not change is named "already set that way" and not counted.
- **Publish** is `publish_one()`, the rule Approve uses. Its count is only the
  ticked rows the rule lets through: the rule's answer rides on each box as
  `data-uc-tick-block`, and the row says it in words, "Not ready to publish:
  needs a category." It tells no submitter; Approve on the row still asks.
- **Dismiss takes imports only.** A submission is named and left, because its
  way out is Reject, which can tell the person who sent it.

Each action reports how many rows it changed, and every row it did not change is
listed with the reason by `render_held()`.

### Bulk actions on the events list, and the one rule that decides publishing

The events list carries **two** bulk actions, added in 3.73.0 and 3.79.0: add a
category to the ticked events, and publish the ticked drafts. They share one set
of tick boxes and they do **not** reach the same rows, and that asymmetry is the
whole of what there is to understand here.

**ONE SET OF TICKS, BECAUSE A CHECKBOX ASSOCIATES WITH EXACTLY ONE FORM.** The
boxes sit in table rows that already contain their own forms for Duplicate and
Remove, and forms cannot nest, so they are associated by the `form=` attribute
instead and `form.elements` is what reads them back. A second action cannot
bring a second form without bringing a second column of boxes. So `uc_action`
names the form and `uc_do` names the button: one route, one nonce, two verbs,
and anything that is not `publish` files under a category, which is the route
that changes no status.

**THE CATEGORY CONTROL REACHES EVERY ROW THE VIEWER CAN EDIT.** Past events,
imports and submissions included. Filing changes how an event is **filed**; it
publishes nothing, and on an event that is not public it reaches nobody. Each
publish exclusion was asked about separately rather than copied across, and the
reasoning is in the block above `SFAF_Portal::bulk_plan()`.

**PUBLISHING IS DECIDED BY ONE METHOD, AND IT IS NOT ON THIS SCREEN.**
`SFAF_Series::publish_skip_reason( $id, $today )` refuses a past date, an event
with no date, a submission awaiting review, anything carrying source provenance,
an import parked as a draft because it vanished at its source, and, from
3.103.0, anything the editor's publish rule would hold ("needs a category"). It was
written for the schedule screen in 3.71.0, and it is written **per event with
the date passed in**: it asks nothing about a series and takes no term id, so it
was already the general rule and the events list is simply its second caller.

> **A second copy is the thing to refuse.** Two screens that each decide what
> may reach the public calendar will drift, and the drift is invisible until
> something is published that should not have been. `.claude/bulk-ticks-test.php`
> asserts that both callers **call** it and that neither restates any of the
> five tests itself.

**WHY IT IS ON THIS SCREEN AT ALL.** 3.71.0 put bulk publish on a series'
schedule, which works one series at a time. The import left 287 drafts across 32
series, and 32 visits to 32 screens is the thing the button exists to stop.

**THE TICK STAYS ON ROWS THAT CANNOT BE PUBLISHED, and this is the one place the
two screens differ.** The schedule screen gives an ineligible row no box at all.
Here the box is shared, so taking it off a past import to protect the publish
button would take the category control's reach away with it. The row says what
it cannot do instead: a **draft** that the publish button may not touch carries
the reason beside its tick. Published rows say nothing, because "not a draft"
over a page of published events is the page restating itself.

**SO EACH BUTTON COUNTS ITS OWN SUBSET.** The category button counts every tick;
the publish button counts only the ticks with no block on them, and disables at
zero even when forty rows are ticked. A button whose number includes rows it is
about to skip is the failure this arrangement exists to prevent, and it is why
`initTickPickers()` in `portal.js` learned about a second submit rather than a
second form. **The server decides eligibility and the script only counts it**:
the attribute on the box is a label on a decision already made, and a box with
it stripped by hand is still refused at the write.

**NOTHING IS TRUSTED FROM THE FORM.** `can_edit_event()` is re-asked per id and
`publish_skip_reason()` is re-asked per id, both after the form has spoken, and
both against one `$today` so a press that straddles midnight judges every row
against one date. The ticks narrow; they never widen.

**SET TEAM IS THE THIRD VERB (3.110.3)**, `uc_do=team` on the same form and the
same ticks. `bulk_plan()` decides whether it is offered (`can_view_all()`, so
never to a contributor, who may not assign access), and `bulk_team_from_post()`
asks `may_assign_access()` of every id again, writing `SFAF_Access::set()` and
counting what it skipped. It replaces each event's Team and access and leaves the
notification list alone. The teams and people are `render_access_choices()`, the
card's own render, under `bulk_access_*` names.

### Schedule for a later date (3.110.0)

**The action bar has "Schedule for a later date" beside Publish**, with a date
and a time. Ticked, Publish reads Schedule, and the event is stored with
WordPress's own `future` status and that date; WordPress's cron publishes it
then (`future_uc_event` is registered for every post type). Nothing of ours
runs at go-live.

- **The publish rule runs at scheduling time.** While the rules run, a
  scheduled save is judged as a publish, so an event missing what a publish
  needs is held as a draft exactly as Publish would hold it.
- **A time that has passed schedules nothing** and says so ("That date and time
  has passed"); the event stays a draft. Its flash key is `schedule_time_past`:
  `schedule_past` is the series screen's, and the flash map is one array
  literal, so the second of two equal keys silently wins.
  `.claude/scheduled-publish-test.php` checks the map has no repeated key.
- **Editing keeps the schedule** unless the tick is cleared, which makes it a
  draft. Publishing it without the tick puts it live now, dated now, so
  WordPress does not schedule it again.
- **The dashboard and the events list say "Goes live [date, time]"**, from
  `sfaf_event_status_label()`.
- **Not public anywhere until it goes live.** Every public query asks for
  `publish` only. `.claude/private-events-test.php` treats a scheduled event
  as the second hidden state: any query that keeps private events out must not
  ask for `future` or `any` (plant G.2). `.claude/scheduled-publish-test.php`
  runs the save and the public builders.
### The picture picker hides by series, and the two forms filter in different places

From 3.80.0 the public forms' picker shows **only** the chosen series' pictures.
It grouped them before, the series' own first and everything else under a second
heading, and that was the wrong answer to the question: at forty or fifty
pictures a heading tells somebody where to stop reading without saving them the
reading.

**There is no route back to the full list, deliberately.** A route back is the
grouping again with a click in front of it. The cost is real and was weighed:
somebody who wants a picture tagged to another programme cannot reach it. The
remedy for that is the message, not an escape.

> **A SERIES WITH NOTHING TAGGED GETS A SENTENCE, NEVER THE WHOLE FOLDER.** A
> quiet fallback is indistinguishable from the filter not working and was
> reported as exactly that twice. The "no picture" row stays either way, so the
> form can still be sent without one and the approver picks.

**WHERE THE FILTERING HAPPENS DEPENDS ON WHETHER THE SERIES CAN CHANGE**, and
this is the part not to flatten into one path:

| form | series | filtered by | with no script |
|---|---|---|---|
| community | fixed by the URL | the server | correctly filtered |
| staff | a `<select>` | `portal.js` | the whole folder |

Filtering the staff form on the server would be right on arrival and stale the
moment somebody changed the select with scripting off. **A list confidently
showing the wrong series is worse than one showing all of them**, so the server
writes every row out carrying `data-uc-image-series` and the script hides what
does not match. Same rule as the FAQ set peek: nothing is hidden that a script
has to come back and reveal.

**An untagged picture is hidden by every series.** It is not a picture for
everybody; it is one nobody has filed yet.

**TWO FILTERS, ONE LIST, ONE OWNER OF `hidden`.** The search box and the series
narrowing act on the same rows. Both assigning the property is two answers to
"is this row on screen" with the later one winning, so typing in the search box
would restore every picture the series had just removed. The series filter sets
`data-uc-off-series` and asks for a re-run; `initFilterLists()` owns the
property. The same discipline as computing a cascade before rewriting a rule,
one layer up.

**caladmin is not this picker and does not change.** The event editor, the
series screen and the pending queue use `render_image_picker()`, which opens the
WordPress media modal scoped to the calendar folder. There is no series-grouped
radio list there to hide. **It should not gain one**: an admin or editor can tag
an image themselves, so the empty state is theirs to fix in one click, and the
approver of a community submission is precisely the person who needs a picture
from outside the series when the submitter sent none. Hiding would put a round
trip through the Images screen in front of the one person fixing everybody
else's missing pictures.

### A series' picture: what is set, and what is inferred

A series' picture is `SFAF_Series::image_id()`, and from 3.81.0 it has two
sources in a fixed order.

1. **The picture the series was given**, term meta `_sfaf_series_image_id`, set
   on the series screen. This always wins and nothing about it changed.
2. **The earliest picture tagged to that series**, if it has none of its own.

**These were two different facts in two different places and only one was read**
until 3.81.0. Tagging writes a term relationship on the ATTACHMENT, in
`SFAF_Media`'s taxonomy; the series' picture is term meta. So a picture could be
tagged and named against a programme and produce no banner, no picker default
and no event fallback anywhere.

> **It showed on the pre-existing series and not the imported ones**, which is
> what made it look like a fault in the banner rather than in this. Cycle to Zero
> and Strut Community Events were built by hand and somebody set their picture.
> The thirty the import created came from `SFAF_Series::create( $name )`, which
> takes a name and nothing else, so they have no term meta at all.

**A TAG IS A FALLBACK, NOT A SECOND SETTING.** It answers only the case that used
to answer nothing. And it is **the earliest** tagged rather than the newest,
because the fallback has to be stable: "the newest" would mean adding a picture
to the folder silently changed a programme's banner, its picker default and
every event fallback across it, from an action nobody would connect to it.

**Removed pictures are never the fallback**, for the same reason they are in no
picker: a picture the calendar does not offer must not become a programme's
picture by a route nobody can see.

### Remove takes a picture out of the folder. It is not a delete.

From 3.81.0 the Images screen can remove a picture, and the word is chosen:

- **The file is not deleted and neither is the attachment.** What changes is the
  set this calendar offers: gone from the grid, from every picker, and not
  eligible to be a series' fallback. wp-admin's Media Library still has it.
- **A marker, not a file move.** "Out of the folder" could be literal, and moving
  a file has permissions, half-done states and a changed URL, which breaks
  anywhere the URL was copied rather than the id referenced. `META_REMOVED` is
  atomic and is undone by deleting it.
- **A Removed view in the filter is the way back**, and it is what makes the
  action recoverable in practice rather than only in principle.
- **Refused while anything is using it**, with the refusal naming what: an event
  whose own picture it is, or a series it has been given to. Same shape as the
  venue and team deletion rules.

> **A series that merely TAGS it is not using it.** A tag is filing. Removing the
> picture moves that series on to the next one tagged, or to nothing, which is a
> change in what is offered rather than a dangling reference.

### Name and alt text are two jobs, and neither is the other

- **Name** is how somebody FINDS the picture in a chooser. Written for the person
  picking it: "Cycle To Zero".
- **Alt text** stands in for the picture for somebody who cannot see it, and is
  what a search engine reads. Written about the PICTURE: "three cyclists on a
  coastal road".

**ALT TEXT IS NEVER FILLED IN FROM THE SERIES.** A programme's name is precisely
what it must not say. Wrong alt text is worse than none, because a screen reader
announces it as though it described what is there, and the page around it
already says which programme this is. It is stored in WordPress's own
`_wp_attachment_image_alt`, so a picture described in the Media Library arrives
here already filled in.

**There is no caption, and that is a decision.** Nothing in this plugin renders
one, so it would be a third box collecting text no surface reads, on a card
3.78.0 cut from two forms down to one. The two fields above cover being found in
the chooser and being read out or indexed, which is the whole of what was asked
for.

**The definitions live in one block above the grid.** At fifty images a line of
explanation per card is fifty copies of one paragraph.

### The banner is a live preview of the event

The community form has carried the series picture across the top since 3.47.0.
From 3.80.0 it **follows the picker**, on both public forms, so what is at the
top is what the event will look like rather than decoration. `render_banner()`
is one renderer shared by both; what differs is where the picture comes from.

- **No picture means no banner**, and the element is absent rather than empty. A
  grey box saying nothing is worse than a form starting at its heading.
- **AN UPLOAD DOES NOT CHANGE IT.** A file attached on these forms is a working
  copy that lands outside the calendar folder and an approver decides about.
  Putting it in the banner would say it is already the event's picture, which is
  the one thing these forms must not say.
- **So the upload gets a thumbnail of its own and one line.** Somebody who
  attaches a photograph and sees nothing whatever change will believe it failed.
  The thumbnail says it arrived; the line says an approver decides, which stops
  the thumbnail saying more than that.
- **260ms.** Somebody comparing three programmes changes that dropdown three
  times, and a reveal that is a pleasure once is an obstruction by the third.

### The form links are on the dashboard, and they are not a secret

**Nothing in caladmin linked to either public form until 3.49.0**, so sending
somebody one meant remembering the URL. The staff form's is a single query var;
the community form's names a series, so it is a different link per campaign and
exactly the thing nobody should be assembling by hand.

**On the dashboard, not on Pending, and offered to everyone who gets there.**
Pending is admin-only, and a contributor has as much reason to send somebody the
community form. There is no capability check on the control for that reason:
**reaching caladmin at all is the gate**, and neither link is a secret. The forms
are not protected by the obscurity of their addresses. The staff form emails a
token to an sfaf.org address before it shows anything, and the community form is
rate limited and produces a pending row somebody has to approve.

- **The option's value IS the URL**, built by `SFAF_Submit::url()` in PHP.
  Nothing in JavaScript assembles an address out of parts, which would be a
  second copy of that format, in a second language, free to drift from the one
  the form answers to.
- **A `<noscript>` prints every campaign's link.** Without JavaScript the picker
  cannot rewrite the box, so the box would keep showing the first campaign's
  link whatever was chosen: a wrong answer wearing the shape of a right one.
- **No series means no link, and it says so.** The form refuses an unknown slug,
  so an empty picker would produce an address that lands on the "that link is
  not right" page.

### caladmin has its own favicon, and only caladmin

The portal builds its own document, so its `<head>` is the only one in the
plugin and a `rel="icon"` written there reaches caladmin and nothing else.
resources.sfaf.org, the event pages and both public submission forms are
rendered by the theme through `wp_head()` and are untouched.

**It is the calendar glyph this plugin already draws**, in Dark Gray `#373433` on
brand Yellow `#FFD900`, measured 8.92:1, which is already the primary button
treatment. **Bundled in the plugin rather than uploaded**, the same reasoning as
the email banner: it travels with the code and cannot be deleted from the media
library by somebody tidying up.

**SIMPLIFIED FOR 16 PIXELS, AND THE SIMPLIFICATION IS THE POINT.** The sidebar
glyph is a 2 unit stroke on a 24 unit grid with two hanging tabs above the body.
At 16 device pixels the stroke is 1.33px and the tabs are two nubs three pixels
long, and `node .claude/build-favicon.js --preview` shows them smearing into the
head rule and into each other. So **the tabs are dropped and the head rule is
drawn as a solid band**: a filled band survives downsampling that a hairline does
not, and a rounded box with a dark cap is still unmistakably a calendar. The
mark is the same mark; what changed is what it can afford to say at that size.

SVG first and PNG second, in that order, because a browser that understands
`image/svg+xml` takes the first and one that does not ignores it. The 180px PNG
is the iOS home screen icon, which is a real thing managers do with a tool they
open daily.

### Decoration that carries no information

Until 3.38.0 every card in caladmin carried a 3px teal left border with an
asymmetric `4px 12px 12px 4px` radius. An accent that every card has
distinguishes nothing, and a curved coloured edge on a box is the most
recognisable tell of generated UI.

The test for keeping one is not whether it looks nice. It is: **is the colour or
the shape the only carrier of a fact?** If the same information is in the words
beside it, the edge is decoration and goes. Two survive, and
`.claude/decoration-audit.php` is a whitelist of exactly those two:

- **`.uc-single-header`**, the category colour on the event page. The category
  system is the one place in this plugin where colour is the signal: the same
  colour is the chip and the placeholder tile, and the event page names the
  category nowhere in words.
- **`.uc-field-attention`**, which of roughly thirty fields is still empty. The
  publish banner names *what* is missing; only this says *where*.

**AND THE SAME TEST TAKES A COLOUR OFF A SURFACE, NOT ONLY AN EDGE (3.49.0).**
The month grid's thumbnails wore a 2px ring in the category's ink. It passed the
edge audit above, because that audit matches thick coloured edges and a ring is
not one, and it failed this test the moment it was asked: **nothing on the grid
tells a visitor what the colour means.** A key with no legend is worse than no
key, because it invites the belief that something was communicated.

Both the month grid and the sidebar thumbnail now take a **neutral 1px hairline
in `--uc-border`**, on the CONTAINER rather than on the picture, so the photo and
the placeholder cannot drift apart and the declaration is not sitting on the one
element every host stylesheet writes a rule for. Measured 1.26:1 on white, which
is not a contrast failure: the 3:1 floor is for a graphic carrying information,
and a hairline that distinguishes nothing is not asked to.

This **reverses half of 3.31.0**, whose reasoning is kept in `calendar.css`,
`DESIGN.md` §4 and `.claude/category-ring-contrast.php` rather than deleted.
3.31.0 was right that the raw category hue cannot carry a shape, six of ten
measuring under 3:1 on white; it was never established that a colour belonged
there. Both files now enforce the reversal, so the old rule cannot be restored
from its own surviving argument.

## 2. Data model

The reasoning matters more than the shape here. Each of these was arrived at by
a defect, and knowing why is what stops the next person undoing it.

### A series is a taxonomy term, not an event

`uc_series` is a taxonomy. Until 3.0.0 a series was a `uc_event` post that was
simultaneously the template every occurrence was generated from **and** its own
first occurrence.

**A term cannot be an event, and that is the entire argument.** As a post, the
series appeared in the Events list because it *was* an event; deleting it
orphaned every occurrence pointing at it; canceling one week had to be recorded
on the parent as a date because a flag on the occurrence died with the post. The
old code excluded series from event queries in about a dozen places and got it
wrong in some of them. A term has no date, is never returned by a `uc_event`
query, and cannot be found as an event, because it is not one.

A series carries name, description, image, video, a default FAQ set, and from
3.103.0 default categories and default organizers. **A series with no events is
valid** and is not cleaned up.

### Also shown in another series (3.143.0)

**An event belongs to one series and can be shown in others.** "Also show this
event in series…" on Add event and Edit event stores the others in
`_uc_also_series`, one post-meta row per series term id (`SFAF_Series::META_ALSO`),
so `SFAF_Series::also_events()` finds a series' extra events with one meta query.
The taxonomy stays one term per event: the own series is the one
`for_event()` answers, and it alone gives the schedule, the picture, the
description, the defaults, the FAQ set and the language. **An extra series passes
the event nothing**; the save writes the meta and touches nothing else.

**Where it shows.** `sfaf_series_dates_shown()` is a series' upcoming public dates
as its event pages list them: its own and its extra events, in date order (then
id), private and hidden-cancelled ones out as everywhere public. Both "Upcoming in
this series" and an ended event's dates use it, so an event of the extra series
lists the event with its own dates. With nothing shown in a series it is
exactly `sfaf_get_series_events( $term_id, true )`. The series archive
(`taxonomy-uc_series.php`) lists only a series' own events.

**The calendar's series filter (3.143.1).** A visitor choosing a series (the
groups, `uc_group` / `active_groups`) gets its own events and the events shown in
it. `SFAF_Shortcodes::apply_groups()` is the one clause, used by both builders
(`build_query_args()` and `month_grid_data()`): while no event is shown in any
chosen series it is the slug taxonomy clause it always was; once one is, a term
and a meta row cannot be ORed in one `WP_Query`, so it becomes `post__in`, every
published event in those series plus `SFAF_Series::also_in()`, with the pins
taken out by hand because `WP_Query` ignores `post__not_in` beside `post__in`.
The rest of the query still applies to that list, which is what keeps the past,
private, draft and hidden-cancelled ones out. The series offered
(`available_groups()`) and their counts (`who_counts()`) include the series an
event is also shown in, through `SFAF_Series::also_map()`, so a series reached
only that way is offered and survives the clamp. On the
caladmin series page "Also shown here" follows Upcoming in a list of its own, each
row tagged and naming its own series, with no Remove, so no schedule action on
this series reaches another series' event.

**A block or embed scoped to a series (3.145.0).** `series="123"`, resolved by
`SFAF_Series::resolve()` as it always was, goes through
`SFAF_Shortcodes::apply_series_scope()`, which hands the one term to
`apply_series_terms()`, the half of `apply_groups()` that does the work. So a
scoped block or embed shows the events shown in its series exactly as the
series filter does, by the same clause, with the same exclusions; a series
nothing is shown in keeps its term-id taxonomy clause. The snippet contract is
unchanged: one integer, and no snippet needs regenerating.

**Several series in one snippet (3.147.0).** The Embed Code builder's Series is
a tick per series, written as `data-series="12,34"` in the list's order; one tick
writes the one number every earlier snippet carries. `SFAF_Shortcodes::series_list()`
reads the attribute everywhere it arrives (the shortcode, the embed route, whose
`series` argument is a string so a list is not refused, and admin-ajax): each part
as `absint()` always read the one number, zeros dropped, each once, at most 50.
`series_terms()` resolves each through `SFAF_Series::resolve()`, legacy id first,
and `apply_series_scope()` hands them all to `apply_series_terms()`, so several
series are an OR over each one's own events and the ones also shown in it, with
the same exclusions: private, draft, hidden cancelled and past stay out. One
series keeps its scalar term-id clause, and `embed-identity-test.php` holds a
single-series snippet to 3.146.0's answer. A scoped block offers no group row,
one series or several, and See all events names every chosen series in `uc_group`.

**Series and categories in one snippet (3.150.0).** Embed Code's Limit to is All
events, One organizer, or Series and categories, which shows a tick per series and
a tick per category; categories are written as `data-category="a,b"`. **A block
naming both is an OR**: an event in any series named (its own or shown in it) or
in any category named, once. `SFAF_Shortcodes::split_category_scope()` decides it,
at every place a block's category scope arrives (`render_calendar_block()`,
`render_upcoming()`, both admin-ajax handlers, and `SFAF_Embed::normalize_params()`):
with series named, the block's categories go to `or_category` and stop being the
clamp, so the visitor's category, which `effective_category()` would otherwise keep
inside the block's categories, narrows the whole set instead, as it narrows a
series-only block. `apply_block_scope()`, in both query builders, makes the series'
clause and the categories' clause one OR group and hands it to `apply_series_terms()`,
so events shown in the series join as they always have, with the same exclusions.
Without `or_category` it is `apply_series_scope()` exactly, so a snippet naming one
kind answers as before. The category bar on such a block lists every category, as
a series-only block's does. `calendar.js` sends no category from such a block until
the visitor picks one, because its scope is not a choice. **See all events from such
a block opens the whole calendar**, because the calendar's address cannot say an OR
and the series alone would drop the categories' events. A hand-written snippet or
shortcode that already named a category and a series meant both at once before
3.150.0 and means either now; the builder never wrote one.

**The rules that keep it one series.** Its own series is never stored as an extra:
`set_also_for_event()` drops it, the field hides it (`initAlsoSeries()` follows the
Series select) and moving the event into an extra series takes that one off.
Removing a series takes it off every event shown in it.

### What new events in a series start with (3.119.0)

**The series page sets them**: start and end time, venue, cost, age range and
contact (New events), the notification list (teams, people, other addresses)
and which emails go out (Notifications), and the display ticks (Display), with
the RSVP choice from 3.115.0. Not private, the PDF attachment or registrant
questions, on Mark's decision. Stored as one array,
`_sfaf_series_event_defaults`, read by `SFAF_Series::event_defaults()`, saved by
`save_event_defaults()` under `uc_series_event_defaults_present`.

**How a new event takes them, and only a new event:**

- **Add event**: through "Fill this event in from" (`prefill_data()` and the
  panel's descriptors in portal.js), so the person sees each and chooses.
  The series' own times and venue win over the most recent event's, which are
  still the fallback.
- **The two request forms**: `apply_event_defaults()` at the end of each
  `create_event()`, into what the request left empty. The contact only when all
  three are empty; the venue only with no venue, no address and not online;
  the list gains the series' people, teams and addresses beside the
  requester; the emails and each display tick only when the event stored no
  choice of its own (so the staff form's two emails stand).
- **An event moved into the series later takes none of them**, unlike the
  categories and organizers below, because the list would start sending an
  existing event's registrants to new people.

### Series defaults: copied once, into what is empty (3.103.0)

**An event that joins a series with no category receives the series' default
categories; with no organizer, its default organizers.** Stored as term meta,
`_sfaf_series_categories` and `_sfaf_series_organizers`, arrays of ids, and
read through `default_categories()` and `default_organizers()`, which drop an
id that no longer exists.

**EVERY JOIN IS `SFAF_Series::join()`**: an import into the series (EveryAction's
`after_save()`), the staff request form, the community form, the event editor,
the WordPress post editor, and `create_for_event()`. `set_for_event()` stays the
bare term write, for callers that are not a join, such as moving events off a
series being removed. A new way into a series that calls `set_for_event()`
instead is the defect to look for.

**THREE RULES, EACH A DECISION:**

- **Only what is empty is filled.** An event's own category is never replaced.
  So `join()` has to run AFTER the event's own values are written: the editor
  calls it after `save_manager_fields_from_post()`, and the request form writes
  the requester's categories and organizers before it joins.
- **Copied, not inherited.** A category and an organizer are how an event is
  FILED. Somebody who re-files one event must not have that undone because the
  default moved, so a change to the defaults reaches only events that join
  afterwards, which is the FAQ set's rule. The video is the opposite, inherited,
  because it is one recording of one group.
- **Joining means a change of series.** Saving an event already in its series
  is not a join, so a category somebody cleared on purpose is not refilled. The
  pending bar's **Apply** with a series chosen is the one exception, on purpose: it calls
  `apply_defaults()` on every ticked row, because pressing it is somebody asking
  for the defaults.

**WHAT WAS COPIED IS RECORDED ON THE EVENT**, as `_uc_series_filled`, and read
only by `filled_from()` for the editor's note, "Filled in from the Coffee Social
series." The note shows while the event's terms are still exactly the copied
ones, so re-filing takes it away and nothing has to clear the record.

**THE EDITOR'S PUBLISH RULE KNOWS ABOUT IT.** Giving an event its series and
pressing Publish in one save works: `publish_missing_from_post()` counts a
category or organizer the joining series will fill, and an empty description
when the series has one. See section 1, "What is required".

**THE PREFILL OFFERS THE DEFAULTS FIRST.** `prefill_data()` answers categories
and organizers from the defaults when the series names them, and from its most
recent event otherwise, which is also what `organizers_for()` and so the
community form now read.

In practice there is **one series per repeating event**. The series screen is
where the schedule is edited, and schedule writes are **upcoming-only**.

**What a series lends a new event is COPIED, never linked.** `SFAF_Series::prefill_data()`
gathers the offer for the series card (titled "Series and language" from 3.107.0) on New Event: the
description, image and default FAQ set from the term, and the location, times,
category and organizers from the series' most recent event, because those are
properties of the events and not of the umbrella. Pressing **Fill these in**
writes them into the fields on the page. Nothing posts, nothing redirects, and
nothing already typed is lost, which is the FAQ set picker's shape and 3.3.0's
reason for it. **The date is never in the payload at all**: setting the date is
why somebody is on that screen.

**The picture is no longer copied (3.108.1).** With no URL box on the editors
there is nothing to copy a series picture into, so "Fill these in" chooses the
last event's own picture when the picker lists it, and otherwise "The series
picture", which the event then inherits: a later change to the series picture
reaches it, and the pill reads "From series". Until 3.108.1 the series picture
was copied into the URL box and the event kept that copy.

`prefill_data()` returns `image_url` and `image_preview` and they are different
jobs. `image_url` is the value COPIED into the event's URL field, and it is
legitimately empty when the picture is a chosen attachment, since the id is then
what carries it. `image_preview` is a URL for the SCREEN, resolved from the
attachment when there is one, and is never written into a field. Reading one key
for both is what leaves a library picture with a blank preview.

### The recurrence group is separate from series membership

`_uc_recurrence_group` is a random string marking "these events were generated
together from one pattern".

The two groupings answer different questions and must not be merged:

- **Series** is the umbrella: filtering, browsing, page embeds. It may hold
  *different kinds of event* (an educational session one week, a social the
  next), so it is **never** a target for a bulk edit.
- **Recurrence group** is what "edit all upcoming occurrences" targets, and is
  the only reason the marker exists.

The group ID is a random string rather than a post ID, deliberately: an ID would
imply one event in the group is the important one, which is precisely the
mistake the old parent post was.

**A group is a marker, not a container.** No settings, no screen, no lifecycle.
Remove every event carrying the ID and the group is gone.

Within a group, dates are of two kinds. A date generated by the pattern carries
no marker; a date added by hand carries `_uc_recurrence_extra`. A weekly
Wednesday group may also meet on one Saturday: that Saturday is in the group, a
bulk edit reaches it, a time change applies to it. But a later pattern edit
moving Wednesdays to Tuesdays must **leave it exactly where it is**. Without the
marker the Saturday would be shifted to a Sunday nobody chose.

**An event may be in a series and in NO group at all**, and that is an ordinary
state rather than an edge case: it is what assigning an existing event to a
series produces. Everything holds, because nothing that reads a series ever asks
where the event came from. `bulk_targets()` returns nothing for an empty group,
so no scope choice is offered; `upcoming_in_group()` returns nothing, so a
pattern edit, an extend and a time change all skip it; and the schedule screen
labels its row **one-off** and says why. `SFAF_Follow` is keyed on the term
alone, so such an event is in a followed series on exactly the same footing as a
generated one.

**The schedule screen's SEED must come from the group, not from the series**
(3.64.1). Its list of dates is term-scoped, but the pattern, the cadence
controls, the times and the sentence describing the schedule all describe the
group. Reading them off whichever event is soonest mixes the two: a hand-added
event dated before the next occurrence became the seed, carried no pattern, and
the pattern form stopped offering a frequency for a series that plainly had one.
The save was never affected, because `schedule_pattern_from_post()` has always
read `upcoming_in_group()`. **The general rule that produced the defect: where a
screen shows one grouping and edits another, every value it derives has to say
which one it came from.**

### Categories are multi-select

An event has zero or more categories. Color and icon are term meta
(`_uc_category_color`, plus a stored icon key) edited in `/caladmin`.

Before 3.15.0 the color had no form field anywhere: only the sample-data
seeder ever wrote it, so every hand-created category was default teal,
permanently. The icon was not stored at all but mapped from five exact category
*names*, so a sixth category could not have an icon and renaming one silently
took its icon away.

**A name map that has to be edited in PHP every time somebody invents a category
is not a feature, it is a list of the categories that existed when it was
written.** Color is a closed palette and every icon key is validated.

### A changed slug keeps answering (3.110.3)

**AN ORGANIZER, A CATEGORY AND A SERIES HAVE A SLUG FIELD**, reversing the "no
slug field" rule the Organizers screen kept from 3.38.0. That rule existed
because a changed slug emptied embeds on pages nobody here can edit. What makes
the field safe is `SFAF_Slug_Aliases`: `rename()` is the only writer, and it
leaves the old slug in `sfaf_slug_aliases` (taxonomy, old slug, term id). By id,
so a slug changed twice takes both old ones to the newest, and a live slug
always wins over an alias of the same spelling.

**WHAT AN OLD SLUG DOES.** A public address carrying it redirects with a 301
(`redirect()` on `template_redirect`): the archive (`/event-organizer/<old>/`,
once WordPress has missed the term) and the filter parameters `uc_cat`,
`uc_org` and `uc_group` on any page. Everything that names a slug without being
an address resolves it: the shortcode's attributes and URL filters
(`normalize_filters()` and the `requested_*()` readers), the embed's REST
parameters before the cache key is made, and the community form's series link.
The embed generators list live slugs, so they write the new one.

**STRUT WAS SEEDED AS MAGNET.** The sample data made an organizer "Magnet", later
renamed Strut with the slug left behind. `rename_magnet_once()` renames it to
strut through `rename()`, once, guarded by its own option
(`sfaf_slug_magnet_done`, which records what it found), and only when the
organizer with slug magnet has a name starting with Strut (3.110.4; 3.110.3
wanted exactly Strut). A record of 3.110.3 refusing on the name, which has no
`prefix` key, gets one more run; a refusal under the prefix rule is final, so
the option is not rewritten on every load. The sample data seeds Strut now.
`not_their_name()` lists, on the Organizers and Series & Categories screens,
every term whose slug is not its name, which is what a retired name looks like.

### Organizers, and which deletion rule a taxonomy gets

An organizer carries **name, slug and description, and nothing else**. There is
no term meta on `uc_organizer` at all, which makes it the simplest of the four
taxonomies: categories carry a colour and an icon, venues four address parts,
series an image and a default FAQ set.

**An event may have several**, because events are sometimes co-hosted (3.40.0).

**The taxonomy always allowed it. The caladmin picker did not, and that was
silently deleting data.** `uc_organizer` is non-hierarchical and its `show_ui`
defaults to `public`, which is true, so the WordPress post editor's own
Organizers box has always been able to put two on an event. The caladmin picker
read `[0]` and its save wrote an array of that one back through
`wp_set_object_terms()`, whose default **replaces**. So a two-organizer event
showed one in caladmin and lost the other the moment anybody pressed Save, with
nothing said. That is the fault categories had until 3.8.0, on a different
taxonomy, reached the same way.

**There is no primary organizer**, and nothing needs one. A category's first
alphabetically drives the card colour and the placeholder tile; an organizer
carries no colour and no icon, so nothing downstream has a decision to make.

**They are ordered by name, always**, through `SFAF_Organizers::for_event()`.
Term relationships come back in an order nothing guarantees, so without a rule
the same event could name its hosts one way on its page and the other way on a
card, in an email or in a satellite payload. Alphabetical is the order a reader
can predict and the order the Organizers screen already lists them in.

**`SFAF_Organizers::phrase()` is the one place the wording is decided**, so the
event page, the card byline and the search-engine listing cannot join two names
three ways:

| | |
|---|---|
| one | `The Stonewall Project` |
| two | `Black Brothers Esteem and The Stonewall Project` |
| three | `Black Brothers Esteem, Elizabeth Taylor 50 Plus Network and The Stonewall Project` |

**No serial comma**, which is AP style for a simple series and therefore the
house style. An event with **one** organizer renders exactly the string it
always did, which is what makes the whole change invisible unless somebody uses
it.

**The JSON-LD is the exception, and deliberately.** `schema.org/Event` declares
`organizer` as accepting one value or many, so several hosts emit an **array of
Organization objects** rather than a phrase: a search engine reading "A and B"
gets one organisation with a strange name. Prose joining is for people. One
organizer still emits a single object, not an array of one.

**What needed no change, and why.** The organizer filter on the public calendar
and in both generators is a `tax_query`, which has always matched an event where
the term is one of several, so a co-hosted event appears under **both** hosts
and their counts both include it. Embed blocks scoped by organizer resolve
through the same query, so a block scoped to one host includes an event if
**either** of its organizers matches. Search covers the taxonomy by term name
and reads every term on the event. Duplicate-as-template copies all terms.
`SFAF_Organizers::events_using()`, which drives the per-organizer count and the
deletion confirmation, is the same `tax_query` and has always counted "one of
several".

**Imported events are unaffected, structurally.** `organizer` is on
`manager_fields()` for both adapters, so no fetch has ever written it and none
can. If a source ever supplies several organizers, nothing happens: the adapter
path does not write this taxonomy at all, and a platform's organizer is its own
record rather than a term here. Making one arrive would be a deliberate piece of
mapping work, not a thing that starts happening.

It appears publicly in five places: **"Hosted by" on the event page**, the
byline on a card (only when the event is not imported, since an imported event
names its platform instead), the **organizer filter** on the public calendar and
in both generators, `schema.org/Event` `organizer` in the JSON-LD, and the
`/event-organizer/<slug>/` archive. It is also searchable, through
`SFAF_Search::TAXONOMIES`, and travels in the satellite feed payload.

`SFAF_Organizers` (3.37.0) is a **wrapper, not a registration**: the taxonomy
stays exactly as it was, public, with its `event-organizer` rewrite and
`show_in_rest`. The WordPress term screen stays reachable by URL as the
fallback, the same reasoning that kept Calendar Users in wp-admin.

**A rename never moves the slug, and since 3.38.0 that is pinned rather than
inferred.** `wp_update_term()` derives a slug from the name when its args carry
no `slug` key, so "does renaming move it?" was a question about a WordPress
internal rather than about anything this plugin stated. For a value other
people's embed blocks resolve through, and whose users this plugin cannot
enumerate, that is the wrong thing to leave to inference: `SFAF_Organizers::save()`
now passes the existing slug back on every rename.

The slug is therefore **not editable and not shown as a field**. It is reference,
not something anybody managing events needs to read, an editable field invites a
change that empties somebody else's calendar, and a warning beside it would be a
sentence explaining why a control is risky rather than telling anybody what to
do. With the value unable to move, there is nothing left to warn about.

**Which deletion rule a taxonomy gets depends on what the event keeps.** The two
precedents genuinely differ and the difference is not stylistic:

| | Rule | Because |
|---|---|---|
| **Venue** | **Refused** while in use | An event keeps no address of its own. The term is the only record of where it happens, so deleting it leaves the event with nowhere to be. |
| **Category** | **Allowed** | The event keeps its date, time and location and is merely uncategorised. |
| **Organizer** | **Allowed** | The same. Every fact survives; what is lost is a byline. |

The confirmation names the count either way, which is what makes an allowed
deletion honest rather than merely permitted. It also names the one thing the
category case does not have: an embed block filtered by that organizer stops
showing events, and this plugin cannot enumerate those blocks to warn about them
individually.

The count comes from a query, **not from the term's own `count`**, because
WordPress counts only published posts and a manager with three drafts against an
organizer would be told "0 events" and then surprised by the confirmation.

**One is made on the Organizers screen, and nowhere else.** 3.37.0 added a
"Not listed? Add one" field to the event editor's organizer card, on the
reasoning that a new programme meant abandoning a half-typed event to go
elsewhere, and made it a FIELD riding the ordinary Save rather than a button
that posts, because the FAQ set control before 3.3.0 applied by posting and
redirecting, discarded every unsaved edit, and taught people not to press it.
That half of the reasoning still stands and applies to the next control anybody
adds to that card.

**Reversed in 3.41.0**, because the premise went with it: the same release gave
organizers their own screen, so the picker lists something curated, and a text
box beside a curated list invents entries in passing. A name typed mid-event
gets whatever spelling was in somebody's head, the list acquires "Stonewall
Project", "The Stonewall Project" and "Stonewall", each owning some events, and
merging them afterwards is manual. The friction removed was real and is now two
clicks; the cost added is permanent and lands on somebody else. Both halves are
asserted gone, the field and the save that read it, because a save still reading
`organizer_new` is reachable by anything that posts to `save_event` whether or
not a field is drawn.

**Imported events are unaffected.** `organizer` is on `manager_fields()` for
both adapters, so no fetch has ever written it and none can: a platform's
organizer is its own record, not a term in this taxonomy, and guessing a mapping
would create duplicate terms nobody asked for.

### Closures are not events, and that is a storage decision

A closure is a day SFAF is shut: a date or a date range and a label. It has no
page, nothing to click, nothing to register for, and nothing scheduled about it.

`SFAF_Closures` stores them in **one option**, not a post type, and the reason
is the whole of the "must not leak" requirement. Every subsystem that touches
events reaches them through a `WP_Query` over `uc_event` or through a post id
that must resolve to a `uc_event` post: the pending queue, the .ics feed,
search, RSVP, reminders, the pre-event summary, the REST feed, sitemaps, SEO,
recurrence, series, teams, organizers, venues, FAQ sets and cancellation. **None
of them can see a row in an option**, so none of them needed a new exclusion.

A post type would have inverted that: nineteen places to find and exclude, and
the failure mode of missing one is a "Closed for Thanksgiving" event with a
permalink, an RSVP button and a row in the import queue.
`.claude/closures-test.php` asserts the storage choice and then asserts that
none of those nineteen files has grown a reference, so the property is checked
rather than remembered.

**A multi-day closure is one entry spanning dates**, not one row per day.
Somebody closing for the winter break enters it once and edits it once; four
rows would be four chances to type it differently. The two renderers then ask
different questions of that one entry: the month grid asks **per day** and marks
four squares, because there a square is a day; a list asks **per span** and shows
one card reading the range, because four identical cards is four times the noise
for one fact.

It reaches the embed by not being special: the embed payload is built by calling
the same shortcode renderers, so a closure the shortcode draws is a closure the
embed serves.

**SAVING A CLOSURE RETIRES THE EMBED'S CACHED PAGES (3.106.0).** The embed
keeps each payload for ten minutes, and until 3.106.0 only an event save flushed
it, so a closure's new still-open rows reached caladmin at once and the public
calendar up to ten minutes later, which is what "the rows are not visible" was.
`SFAF_Embed` hooks `add_option_`, `update_option_` and `delete_option_` on
`SFAF_Closures::OPTION` to `flush_cache()`. The browser's own copy of
`embed.js` is a separate matter: see "embed.js is a loader" (§1).

**A closure can carry a free text note** (3.84.0), because SFAF can be closed
overall while one site stays open and "Closed for Labor Day" alone is then wrong
for whoever is standing outside the 6th Street Center. It is optional, and a
closure without one renders exactly as it did.

Both renderers read the same stored string, so they can differ in LENGTH and
never in CONTENT. The list card has the width and shows it in full on its own
line. The month grid shows `note_short()`: cut at 32 characters, backed up to
the last space so it never breaks mid-word, with an ellipsis marking the cut.
The cell's `title` carries the whole note and the cell's `aria-label` already
speaks it in full, so the shortening never costs a reader the content and the
spoken label is never the truncated one.

**The note is NOT in `text()`.** That method is the closure's name sentence and
the WordPress admin table shows it as such; a note belongs to the day being
described, which is the grid's question rather than `text()`'s. Appending it at
that one call site keeps `text()`'s contract and its committed assertion intact.

**`all()` rebuilds every row from a fixed set of keys**, and a field added to
`save()` and not to that list is written, stored, and then silently dropped by
every reader, because `get()`, `covering()` and `spans()` all come through it.
The note behaved exactly that way for its first draft. Anything added to a
closure goes in both places.

**WHAT STAYS OPEN IS STRUCTURED (3.105.0), REVERSING 3.84.0's "FREE TEXT FIRST".**
A closure carries rows of `open`: a venue id, an opening time and a closing
time, H:i, as many as needed. It was set aside in 3.84.0 as a data model with
its own rules about a half-open site; what changed is that it was the one
sentence people kept writing into the note, and it is the one that has to be
right to the hour. The note stays for anything else. The half-open-site rules
never had to exist: a row is a venue and its hours, and nothing is inferred.

- **The venue is a reference, resolved when the line is drawn**, the same rule
  as an event's venue: `SFAF_Closures::open_lines()` reads the venue's name then,
  so renaming a venue renames the line and a deleted venue drops its line
  rather than naming nothing. On the way IN the venue must exist; on the way out
  it is not re-checked, so deleting a venue never rewrites the option.
- **A row missing any of its three values is dropped at save**, so a row added
  and never filled in is not stored and not refused.
- **`all()` rebuilds `open` too.** The note was silently dropped by exactly that
  omission for its first draft; `closure-open-test.php` asserts the rows survive
  the read.
- **One line per row, "Strut Pharmacy open 10 am–2 pm"**, through
  `sfaf_ap_time_range()`, under the word Closed and before the note, in the
  month grid's closed mark (which the day panel clones, so it carries them), in
  the cell's spoken label, and on the list's closure card. The grid cell drops
  them below 560px and at phone width, as it drops the note, and the day panel
  shows them. The ink is `DESIGN.md`'s.
- **The sidebar shows no closure at all**, by the list renderer's own recorded
  decision, so it shows no still-open lines either. The 3.105.0 brief named it;
  it was reported rather than changed.

**THE CLOSED-DAY WARNING WARNS AND NEVER BLOCKS (3.105.0).** Closures are
calendar-wide and plenty of events rightly fall on one: the pharmacy that stays
open holds its own events. So the only things outside the calendar that ask
about closures are `SFAF_Closures::date_warning_markup()`, drawn under the date
field on the event editor and both public forms, and `flag_for()`, the "Closed:
Thanksgiving" flag beside the date on a pending row. **No save, validator or
publish rule consults a closure**, and `closure-open-test.php` asserts which
methods each of those files may call.

- **The line is filled by `initClosedDays()` in `portal.js`** from a payload of
  upcoming closures (name and dates only). For a repeating event it reads the
  dates the repeat control would create off that control's root
  (`data-uc-repeat-dates`, written by `initRecurrence()`), so there is one
  engine and one idea of the pattern.
- **Publish asks once, on the form's SUBMIT, not on the button's click.** The
  scope, completeness and consent questions are bound to the save buttons'
  clicks and replay a click when answered; a replayed submit reaches only
  submit listeners, so this question can never make one of them ask twice. It
  listens in the capture phase to run first, holds the submit, and replays it
  through `resubmit()`. **A Yes is remembered until the form changes**, because a
  later submit listener may hold the save and replay it, and that replay must
  not bring the question back.
- **Save draft never asks**, nor does Save changes on a live event, nor either
  public form: the question guards putting an event in front of people.

### Announcements are not events either (3.142.0)

An announcement is a title on a day or a run of days, with an optional icon,
short description, picture and link. **`SFAF_Announcements` keeps them in one
option, `sfaf_announcements`, for the closures' reason**: nothing that reaches
events through `uc_event` can see a row in an option, so no queue, feed, search,
reminder or registration path needed an exclusion. It does not mark a day
closed, and it reads and writes nothing of `SFAF_Closures`.

- **Edited on the closures screen**, now "Closures and announcements", in WP
  admin under the closures (`?page=uc-closures`, unchanged so old links work).
  The 3.142.0 brief called it caladmin's; the closures screen has been WP
  admin's since it was built.
- **The icon**: a square PNG with an alpha channel, 512px or smaller and under
  100KB, into the Media Library's Other images; or a square SVG under 10KB that
  carries nothing able to run or fetch (`svg_icon_error()`), which **never
  becomes a file on this domain**: it is kept in the option as text and drawn as
  a `data:` URI inside an `<img>`. Where the server has GD, a PNG also needs a
  transparent corner. **The picture** answers to `SFAF_Uploads::inspect()`, the
  event picture rule, exactly 1200 by 675 and 500KB or less. Every check runs
  before any file is stored, so a refused save leaves nothing behind.
- **`all()` rebuilds every row from a fixed list of keys**, as closures do; a
  key `save()` writes and `all()` forgets is caught by `release-31420-test.php`.
- **ONE BAR, `SFAF_Announcements::bar()`, FOR THREE PLACES**: the month grid's
  cell under the day number (`month_grid_data()['announce']`, per day, beside
  `closed` and never inside `events`), the card list's banner (woven by
  `render_events()` like a closure card, above the first event on or after its
  first day, within the list's dates), and the sidebar (`render_sidebar()`,
  **only the announcements covering today**). The compact list draws none. The
  bar is a `<button>` carrying the card's fields as `data-uc-ann-*` only when it
  has a picture, description or link; otherwise a `<span>` that opens nothing.
- **The cell's spoken label ends with "Announcement: title"**, never begins
  with it: the phone day panel takes its heading from the label's first sentence.
- **THE CARD IS ONE BLOCK OF SCRIPT IN TWO FILES**, between `SFAF-ANNOUNCE-START`
  and `-END` in `calendar.js` and `embed.js`, byte for byte, for the hover
  preview's reason (§7, "the calendar has no front end on resources.sfaf.org"),
  and `release-31420-test.php` fails if they differ. One card per page, in the
  preview's shadow mount on an isolated embed. Hover opens it where the device
  hovers; a click or tap opens it anywhere and keeps it until a second click,
  Escape or a click elsewhere; from the keyboard its link takes focus and Escape
  gives focus back to the bar.
- **WITH NONE SAVED, THE EMBED IS 3.141.0's TO THE BYTE.** Every insertion in
  the renderers sits inside one PHP tag, so an empty day prints nothing; that is
  what let `embed-identity-test.php` prove 3.142.0 changed only `calendar.css`,
  `calendar.js` and `embed.js`.
- **The embed's cache is flushed on the option's add, update and delete**, as
  for closures. The sidebar's "today" is answered when the payload is built, so
  a day's end reaches an embed within the cache's ten minutes.
- **Every embed shows them.** There is no per-embed or per-announcement choice.

### Where the donation link goes is resolved in one place (3.105.0; email only from 3.106.0)

**`sfaf_donate_resolve( $post_id )` is the one answer.** It returns the link and
where it came from, `own`, `series`, `default` or `none`. **The rule: the event's
choice, else its series' link, else the default in Settings.**

**ITS ONLY READER, FROM 3.106.0, IS ONE LINE IN TWO EMAILS.** "Support this
work: donate to SFAF." in the confirmation and the morning-of reminder, after
the event details and before the cancel line, linked to what resolves, and
absent when it resolves to `none`. It is the `donate_line` entry in the message
catalogue (§4), so it has a Spanish version and can be edited. **No public page
draws a Donate button**: the event page's block, the list row's button and the
fundraising progress bar were removed in 3.106.0, and the editor no longer
offers the progress tick. The staff copy of the reminder carries no line.

| Stored on the event, `_uc_donate_choice` | What it resolves to |
|---|---|
| `inherit` | the series' link if it has one, else the default |
| `none` | no button, whatever else is set |
| `custom` | the event's own link, `_uc_gofundme_url` (the old box, same key) |
| `series:<id>` | that series' link, chosen by name in the editor's list |
| nothing, saved before 3.105.0 | `custom` when the event has its own link, else `inherit` |

- **The series link is term meta, `_sfaf_series_donate_url`, read at render
  time and never copied**: the video's rule, not the defaults' rule, because a
  donation page belongs to the programme and correcting it should correct
  every event using it.
- **A named series that later has no link, or no longer exists, resolves as
  inherit**, the 3.90.0 rule that a stored id which does not resolve is absent.
  A button that vanished because somebody tidied another series would be the
  worse surprise.
- **The default is `uc_settings['donate_default_url']`, and absent is not
  empty.** A site that has never saved Settings since 3.105.0 has no key and
  gets SFAF's donation page (`SFAF_DONATE_DEFAULT`); a box somebody cleared
  holds '' and means no default. The sanitiser always writes the key, because
  `uc_settings` is rebuilt wholesale on save.
- **The choice is stored, never the link it resolves to**, so it travels across
  a recurrence group with the other donate keys and a corrected series link
  reaches every event.
- **Existing events without a link of their own inherit**, so their registrants'
  confirmation and reminder carry the line, to the series link or the default.
  The default in Settings is the switch for all of them at once.
- **The Display card's Donate tick went in 3.106.1**, with the meta it wrote,
  `_uc_show_donate`: it switched the public button, which no longer exists. It
  was deleted from every event once (`sfaf_drop_show_donate()`, marked by the
  option `sfaf_show_donate_dropped`), and left the WordPress admin's Display
  box, the group and duplicate copy lists, the embed's cache keys and the
  satellite payload's `show` block with it. The donation list, the series and
  Settings links, and `sfaf_donate_resolve()` are untouched.

### The volunteer link is the event's own (3.106.0)

`_uc_volunteer_url`, typed in the editor under the donation list. The event
page draws **"Volunteer for this event"** under the share buttons, in Register's
shape and the green family, opening a new tab with `rel="noopener"` and the
hidden "(opens in a new tab)" that `sfaf_action_button()` adds for any external
link. `sfaf_volunteer_url()` accepts only an http or https address, and no
address draws nothing at all, not an empty row.

- **It travels with a repeating event** (the recurrence copy lists and
  `apply_to_group`), because the dates of one programme share a volunteer page.
- **It is never taken from the series.** A series has no volunteer link, and a
  new event in a series starts with none.
- **One volunteer button on the event page, and no count** (3.122.0). An event
  with a volunteer link draws only this button. `sfaf_galaxy_block()`, for an
  event imported as a Galaxy Digital need (nothing imports these now, see 3),
  draws only its Sign Up button, and only when the event has no volunteer link
  of its own. The spots line is gone from the page: it said "8 spots
  remaining" whenever no number was known. The calendar card still shows
  `sfaf_volunteer_spots_text()`, because that is the embed.

### FAQ sets are made in one place and copied, never linked

An option (`sfaf_faq_sets`), not a taxonomy and not a post type. `SFAF_FAQ_Sets`
owns it.

**THE MODEL, AND IT IS THE WHOLE OF IT (3.63.0).** On an **event** you apply a
set and write questions specific to that event. On the **FAQ Sets** screen you
create, edit, duplicate and delete sets. Nothing on an event adds to the shared
list.

"Save these as a set" lived on the event editor until 3.63.0 and is gone, with
`create_from_event()`, its hidden form, its route and its script. Three things
were wrong with it and removing it disposed of all three rather than repairing
them: the browser collected the rows on screen and the server built the set from
the last **saved** state, a refusal redirected with the success message key, and
it was gated on `can_edit_event` while editing and deleting a set were
`can_view_all`. **Every operation on the shared list takes `can_view_all` now**,
duplication included, because a contributor should not be able to add a row to a
list they cannot then correct.

**APPLYING COPIES AND NEVER LINKS**, which is the decision everything else here
follows from. Answers drift year to year, so a link would mean a manager
correcting a 2027 answer silently rewriting the 2025 and 2026 events sitting on
the calendar as past events. `apply()` writes one key, `sfaf_faq_meta_key()`, and
**nothing on an event records which set its questions came from**. That is what
makes deleting a set harmless and what makes the deletion notice true.

**DUPLICATION EXISTS BECAUSE OF THAT SAME ARGUMENT, ONE LEVEL UP.** "Next year's
version of this set" has to be a new set that starts from this one's text, never
a live reference. `duplicate()` reads the set through `all()` and writes it back
through `save()` with `' - copy'` appended, so a copy passes through the same
cleaner, the same row cap and the same id-collision handling as a set typed from
scratch, and after the call there is nothing joining the two.

**Duplicate NAMES are allowed and are not a collision.** `save()` resolves
collisions on the **id**, walking `name`, `name-2`, `name-3` until one is free,
and never on the name. Refusing would put a failure state in front of something
that is about to be renamed anyway: the copy opens with its name field focused,
which is what stops the list filling with sets called "copy".

**The list is collapsed** (3.63.0). Each set is a native `<details>`, showing its
name and question count in the apply dropdown's format. **No `name` attribute on
them**, so two can be open at once: somebody comparing two sets needs both, and a
named group is exclusive. `<details>` rather than script for the reason the
dashboard's form-link control uses it: it opens with scripting off and the
browser supplies the keyboard and screen-reader behaviour.

### Venues are stored by reference and resolved at display

`uc_venue` is a taxonomy. The address is **term meta on the venue**, read at
display time by `sfaf_event_location()`. An event that names a venue stores the
term and nothing else: no address, no snapshot.

So when a venue moves, or somebody corrects a suite number, every event held
there is correct immediately, including past and already-published ones. The
alternative, copying the address onto each event at save time, is easier to
write and wrong in the way that matters: a corrected address would fix the venue
and none of the forty events pointing at it, and nothing could tell an event
whose address is deliberately different from one whose address is simply out of
date.

**An event has either a venue reference or its own location text, never both.**
Choosing a venue clears the text; choosing "a different location" clears the
term. One source of truth per event, so nothing has to decide which wins. A
one-off in somebody's back garden is not a venue and should not become one.

An **imported** event keeps its text: the platform owns that field and writes it
on every fetch, so the venue picker is not offered there.

### Online events, and a meeting link that is a credential

One checkbox on the event, default off (`_uc_online`). `SFAF_Online` owns it.

**Online is a THIRD case of the venue/text rule, not an exception to it.** An
event has a venue reference, or its own location text, or neither because it is
online. `SFAF_Online::set()` clears the term, the composed line and all four
address parts in one call, so no combination survives for something added later
to read. **Turning the tick off does not restore an address**, because nothing
is kept to restore it from; it also clears the link and the delivery ticks, so
an in-person event never carries an orphan credential.

**"Online Event" is answered once, in `sfaf_event_location()`.** That function
is what the event page, the sidebar, the cards, the month grid, the five emails,
the `.ics`, the JSON-LD, the satellite payload, the WordPress admin box and the
caladmin lists all read, so one branch puts the phrase in all of them and none
of them can be forgotten. `sfaf_event_map_html()` returns nothing for an online
event: the Google frame loads on view, and asking for a map of two words that
are not a place buys nothing and attributes a visit.

**A location that only says how to join gets no map either (3.113.8).** The
Eventbrite adapter writes "Online" as an online event's location and does not
set the online format, so the map searched Google for "Online" and drew a real
business. `sfaf_location_is_online_only()` answers yes for a line made only of
joining words (Online, Virtual, Zoom, Online Event via Zoom) and no for anything
with a place in it, "Edge Studios Online, 50 Main St" included. A hybrid
event's location is its place and keeps its map.

**The meeting link is a credential and is treated as one.** Anybody holding it
can join, and this calendar carries HIV, substance use and trans health
programming. It is on no public surface: not the event page, the cards, the
embed payload, the REST feed, the satellite feed, the search index or the
structured data.

**That is asserted as a WHITELIST, the same inversion private events use.**
`SFAF_Online::link()` is the one reader of the meta;
`.claude/online-events-test.php` sweeps every file for the key, the constant and
the four functions that emit it, and **anything not on the list fails**. A field
added later is caught by default, because it will be neither excluded nor
listed. A second pass builds every public payload for an online event carrying a
link and searches the bytes for it, because a whitelist proves nothing new reads
it and only rendering proves the existing readers do not print it.

**The delivery is decided per message, not per person, and that is deliberately
where the seam is.** Two tickboxes, both off by default, stored as the set that
is ON: the confirmation, the morning-of reminder, both, or neither.
`build_confirmation()` and `build_reminder()` each ask
`SFAF_Online::sends_with()` for their own kind. Per-registrant approval, when it
arrives, is a gate in front of that same call; nothing about today's build
assumes every registrant gets the link.

**With the tick on and no link entered, the ticked messages say a link will be
sent before the event.** The tick selects the message; whether that message
carries a URL or the promise is decided by whether a link exists.

**The `.ics` carries the link only on the confirmation's copy, and that is wider
distribution than the email.** A calendar entry syncs to the person's phone,
their laptop and any calendar they share, so people who never registered can
read it. Mark decided this for the case where the person already holds the link.
It is **not** done for the reminder, because the `.ics` is offered by the
confirmation and by nothing else.

The `.ics` endpoint is public and addressed by post id, so the join copy
requires `j=`, an HMAC over the event id keyed on `wp_salt( 'auth' )`, built only
by `SFAF_Online::ics_url_with_link()`. It is keyed on the id and not on the link,
so correcting a Zoom URL does not break the button in confirmations already
sent, and it is stateless: no row, nothing for a per-registrant gate to unpick.
`LOCATION` stays "Online Event"; the link goes in `DESCRIPTION` and in the RFC
7986 `CONFERENCE` property.

**The structured data says `OnlineEventAttendanceMode` and a `VirtualLocation`.**
schema.org would put the meeting link in that node's `url`; the event permalink
goes there instead. The `PostalAddress` is replaced rather than blanked, because
an empty street with a defaulted "San Francisco, CA" asserts an address the
event does not have.

**An imported event is not offered the tick, and refusing costs nothing.** The
platform owns the location field and rewrites it every hour, so a tick that
emptied it would be undone by the next fetch. The control is not rendered, the
save is gated on the same lock the location field is, and
`SFAF_Sources::import_event()` refuses all three keys outright the way it
already refuses `_uc_private`. An online event from a platform says so in the
text the platform sends.

**The tick travels with a repeating event**, in `SFAF_Recurrence::$copied_meta`
and in `SFAF_Portal::apply_to_group()`, like the address it replaces. The
recurrence list holds literals rather than a call, because a static property
initializer is a constant expression; the test asserts the two lists agree.

### Hybrid events are a third mode, not a second tick (3.96.0)

An event is **in person, online, or hybrid**, and hybrid runs both formats at
once. `SFAF_Online::mode()` answers with one of three words and every reader
asks it, so "online and hybrid at the same time" is not a state that exists.

**It is a third MODE because two ticks have four combinations and only three of
them mean anything.** The editor still draws two checkboxes, because that is
what Mark asked for and it reads better than a three-way control, but the
server folds them: `save_event_from_post()` turns the pair into one mode and
**hybrid wins the impossible fourth**, because hybrid is the mode that KEEPS the
address and clearing an address is the change nothing here can undo.

**HYBRID IS NOT `_uc_online`, AND THAT IS THE WHOLE REASON IT IS A SEPARATE
KEY.** `is_online()` is what clears the place and puts "Online Event" wherever
an address would go, on every surface listed above. A hybrid event HAS a place,
so it must not answer yes to that question. What it shares with online is the
link, so the two questions are split:

```
is_online()            has no place
has_online_format()    some registrants join by link   (online OR hybrid)
has_in_person_format() some registrants turn up        (in person OR hybrid)
```

`link()` and `sends()` gate on the second, which is how the meeting link reaches
a hybrid event **without a second reader of the meta being written**. The
whitelist in `.claude/online-events-test.php` is unchanged and still passes,
because `link()` is still the only thing that reads the key.

**NO MESSAGE CARRIES BOTH HALVES, AND THAT IS TWO REFUSALS AT OPPOSITE ENDS.**
`SFAF_Notifications::facts()` refuses the ADDRESS to an online registrant;
`SFAF_Online::joining_html()` refuses the LINK to an in-person one. Either alone
leaves a message carrying both, so both are asserted in both directions and
planted separately in `.claude/plant-hybrid.php`.

> **THE CALENDAR FILE WAS THE THIRD WAY OUT.** `ics_url_with_link()` did not
> know who it was for, so a hybrid event with the confirmation ticked would have
> handed the join copy to every in-person registrant, in the copy that travels
> furthest: an `.ics` syncs to a phone, a laptop and any shared calendar. It
> takes the same gate. **When a credential is gated in the email, check the
> calendar file in the same breath.**

**THE GATE IS WRITTEN AS AN ALLOW, NOT A DENY**, and that is load bearing. An
empty format is what every non-hybrid event stores, because it never asked, and
it is **not** an in-person answer. Written as "unless they said in person" it
would have stopped every purely online event sending its link.

**CAPACITY IS PER FORMAT, AND ONE FULL FORMAT IS NOT A FULL EVENT.** In person
keeps `_uc_capacity`, so nothing migrates; online is `_uc_capacity_online`.
`sfaf_format_full()` answers one format and `sfaf_event_full()` answers the
event, and the form still has somewhere to send the next person when only one is
full. That is why Mark's open question answered itself: one number cannot say
"online is full, there are still places in person".

**The `format` column on `uc_rsvps` is NOT backfilled.** Setting every existing
row to its event's current format would be writing an answer nobody gave, and it
would be wrong the moment an event's format changed afterwards. Readers ask the
EVENT whether it is hybrid and only consult the column when it is.

**Deliberately not built, and these are decisions rather than gaps:** a
registrant changing format after registering, the two public forms offering
hybrid, and per-registrant approval.

**CAPACITY IS ONE ROW (3.98.0), below the address and the meeting link.** The
label is "Capacity" and it holds one box, or two marked **In person** and
**Online** when the event is hybrid. It was two fields in two places, each
beside the thing it limits, which read well for one format at a time and badly
for the event: on a hybrid event the two numbers are one decision about how many
people are coming, and they sat in different halves of the card with a venue
picker between them. "Places in person" was also the wrong word on a purely
online event, which was the only place that word appeared.

The row is OUTSIDE both panels, which is what makes it one row and also means
the online tick, which hides the place panel, no longer takes the capacity with
it. The online box is in the DOM and hidden rather than conditionally rendered,
so ticking hybrid reveals it without a save. **The storage does not move**:
`sfaf_capacity_meta_key()` is still the one place that decides, `capacity_online`
stays in the shared field list because that list is what the save reads to know
which fields the form spoke for, and nothing migrates.

**A HYBRID EVENT ALWAYS TAKES RSVPS (3.97.2).** The format question, in person
or online, is asked on the registration form and nowhere else, so a hybrid event
with registrations switched off has no way for anybody to answer it and the two
capacities are limits on a question nobody is ever asked. **Accept RSVPs** is
rendered on and disabled while hybrid is ticked, the Display card's **RSVP**
toggle is locked on with it one step later for the same reason, and the SAVE
writes `_uc_rsvp_enabled` to `'1'` on whatever is posted, because a disabled
input is absent from a hand-edited POST and from anything that did not come out
of a browser. It is the third-party lock in reverse: **on** and disabled rather
than **off** and disabled, and a source event wins where they could ever meet,
which they cannot, since `import_event()` refuses every one of the format keys.

**THE TWO TICKS CLEAR EACH OTHER ON SCREEN AS WELL AS ON THE SERVER.** The fold
above is what makes exclusivity true; the script is what stops the form saying
something `mode()` has no word for while somebody is looking at it. Hybrid shows
**both** halves at once, the meeting link and the online capacity beside the
venue and the address, which is the visible statement that hybrid is online AND
in person.

> **THE RSVP LOCK MUST GIVE BACK THE VALUE THE BOX ARRIVED WITH.** Setting
> `checked` on the way in and moving only `disabled` on the way out leaves the
> box enabled and ticked, so an event that took no registrations, made hybrid
> and then not, ends up taking them. **Every source-reading assertion passed
> while that was true**, because all the handlers were correctly wired: the
> defect was the state of a checkbox after a sequence of clicks, which is not a
> question any of them asks. `.claude/hybrid-live.php` drives the real
> `portal.js` in headless Chrome and reads the box back, in both tick orders.

**THE RECIPIENT'S FORMAT HAS TO TRAVEL WITH THE RECIPIENT (3.97.3).** Three
places decide whether somebody is handed the meeting link, and each asks the
same question of the person in front of it:

```
SFAF_Online::joining_html()        the confirmation and reminder, HTML
SFAF_Online::joining_text()        the same, plain text
SFAF_Online::ics_url_with_link()   the calendar file the confirmation offers
```

Each is written as an ALLOW: the link goes out only when the recipient's format
is `online`, and `''` means "this event never asked", which is every non-hybrid
event. That shape is deliberate and must not be inverted to "unless they said in
person", because it would stop every purely online event's link.

**SO EVERY PERSON OBJECT THAT REACHES A BUILDER CARRIES `format`.** There are
two, and both had to learn it: the one `SFAF_RSVP::route_submission()` assembles
for the confirmation and the alert, and the one `SFAF_Reminders::send_one()`
assembles for the morning-of reminder, whose `recipients()` selects the column
in the same query as the address so the two cannot disagree about one row. **A
staff member's format is `''` on purpose**: they hold no place and answered no
question, so a hybrid event's link is not theirs.

**THE MORNING-OF SUMMARY IS THE EXCEPTION AND DOES NOT USE A PERSON OBJECT.** It
reads the `format` column straight off the confirmed rows and groups by it, so
it was never affected by any of this. Anything else asking "which format is this
person in" goes through `person_format()`.

> **THIS WAS BROKEN FROM 3.96.0 TO 3.97.3, AND BOTH ENDS WERE CORRECT THE WHOLE
> TIME.** The radio sent `online`, the column stored `online`, and the gate
> asked for `online`. The person object in the middle carried five fields and
> the format was not one of them, so every hybrid registrant looked like
> somebody whose event never asked and the link reached nobody. **The existing
> hybrid suite built its own person object**, which asserted the gate and shipped
> the bug for four releases. `.claude/hybrid-link-delivery-test.php` drives the
> real `route_submission()` with the notifier recorded, which is the only shape
> of check that can see a join.
>
> **AND `ics_join_token()` ASKED `is_online()`**, which a hybrid event answers no
> to by design. It mints AND verifies, so no hybrid event could have a token at
> either end. 3.97.2 widened the reader in `sfaf_output_ics()` and left this one,
> which is the recurring shape: **a question asked in two places, moved in one.**

### Private events are unlisted links, not access control

One checkbox on the event, default off (`_uc_private`). Since 3.110.0 it is in
its own card on Add event and Edit event, "Who can find this event", which
shows the link with a Copy button once the event is saved private.

**It is an unlisted-link scheme and everybody involved knows a link can be
forwarded.** What it must guarantee is that the event cannot be *found* by
somebody who was not sent the link. That is a claim about *every* route into an
event, not the routes anybody happened to think of. The permitted routes are
enumerated
in the readme and asserted as a **whitelist** in
`.claude/private-events-test.php`, so a query added later cannot quietly surface
a private event.

**Privacy lives on the event and never on the series.** There is deliberately no
series-level setting: two settings that can contradict each other are worse than
one rule, because the moment a series says private and an event says public,
something has to decide, and whatever it decides is wrong for somebody. A wholly
private series is every event in it marked private.

**The URL is the credential, so it has to be unguessable.** Making an event
private replaces its slug with 32 hex characters from `random_bytes()`. The
previous slug is kept so making it public again restores the old address.

**The link shown is the address the event will have (3.134.0).** Before an
event is published (a draft, pending review, or scheduled), `get_permalink()`
gives WordPress's `?post_type=uc_event&p=ID` form, which only signed-in staff
can open, through `SFAF_Preview`; the card and the WordPress editor's box
showed that, and registering through it was refused as "could not be found",
because `submit()` takes published events only. Both now show
`SFAF_Preview::live_link()`, the token address, with "The link opens the
event and takes registrations once the event is published." while it is not,
and staff registering on an unpublished event are told
`e_not_live` ("This event takes registrations once it is published.");
anybody else still gets "could not be found". A published private event
takes registrations, and its confirmation, cancel link, Text registrants,
Email registrants and reminders, exactly as any event
(`.claude/release-31340-test.php` F).

**Both editors offer it, in the Display card (3.109.0).** On Add event it
applies at the first save, Save draft or Publish alike, and **an event made
private there never has a public address**: `save_event_from_post()` merges
`SFAF_Privacy::born_private_args()` into the insert, so the token slug and the
private meta (with the noindex flag and the readable slug remembered for later)
are written by `wp_insert_post()` itself, before any status hook, cache flush
or feed can see the post. `SFAF_Privacy::set()` then finds it already private
and changes nothing. Generated occurrences of a private seed are inserted the
same way. Until 3.109.0 the tick was Edit-only, because there was no post to
re-slug before the first save. `.claude/private-first-save-test.php` records
every write of the new event and runs the REST events route, the card list and
the month grid over it.

**WordPress keeps old slugs alive, and that cuts both ways.** Core hooks
`wp_check_for_changed_slugs()` to `post_updated`: when a published,
non-hierarchical post's slug changes, the previous slug is stored as
`_wp_old_slug`, and `wp_old_slug_redirect()` then 301s any 404 matching one to
the post's current address. `uc_event` qualifies on every count. The *same*
mechanism gives the right answer in one direction and a disclosure in the other,
so neither can be left to it:

- **Private to public: kept deliberately.** The token is retained and redirects
  to the restored readable address, so every link already sent to a donor keeps
  working. Nothing is cleared on that branch, and a delete placed there would
  destroy exactly the links the feature exists to serve.
- **Public to private: had to be killed.** The readable address was retained and
  redirected to the *token*. `/events/donor-reception` kept resolving and handed
  the secret address to anyone who tried it, in a `Location` header, as a cached
  301. Confirmed on the live site.

So retained slugs are deleted in `randomize_slug()`, after the update that
creates the row, never in `set()`. Every caller of `randomize_slug()` is by
definition making an address unguessable, and putting it there also covers the
occurrence path that `set()` never touches.
`SFAF_Privacy::block_old_slug_redirect()` on `old_slug_redirect_post_id` is the
second, independent mechanism, scoped to `uc_event` because that filter is
global and the rest of the site needs the redirect.

**Each occurrence of a private series gets its own token.** Occurrence slugs are
normally `{seed-slug}-{date}`, so one shared token would mean that being sent
one date hands you every other date by editing the URL.

That guarantee was being defeated by the same core mechanism. An occurrence used
to be *inserted* at `{seed-slug}-{date}` and randomized a moment later, and for
a private seed the seed's slug is its token, so the predictable address was
retained and redirected. **The slug is now decided before the insert**, by
`occurrence_slug()`, from `readable_base()` (the address the seed would have if
it were public, never its token), so nothing guessable is ever the post's name.
Each occurrence also stores the readable address it would have had, so a date
made public again lands on words instead of staying a token.

**Privacy is a scoped field like any other.** The editor's scope modal already
asks "this event" or "all upcoming occurrences"; privacy used to ignore the
answer and touch only the row it was ticked on, while its label promised it hid
the event everywhere. It travels through `apply_to_group()` now, per target, via
`set()` rather than as a meta copy, because copying `_uc_private` without
replacing the target's slug produces an event claiming to be private at a
guessable address. Past occurrences are never reached.

Everything else works normally for anybody holding the link: registration, all
four emails, add-to-calendar, the map, capacity, cancellation. The `.ics` export
needed its own gate.

**A private event page tells search engines not to index it, and always has.**
Being absent from a sitemap only means nobody was told the page exists; it does
not stop a crawler that finds the address another way, and a link gets
forwarded. There are three independent mechanisms and they were all there before
3.68.0 asked the question:

- `SFAF_Privacy::robots()` on `wp_robots` sets **noindex and nofollow** on the
  page itself, and unsets `index`, `follow` and the three `max-` directives so
  nothing else can put them back. **nofollow as well as noindex**, because a
  crawler that reached the page must not walk on from it.
- `set()` stamps **Yoast's own `_yoast_wpseo_meta-robots-noindex`**, which is
  what covers the tag Yoast emits and the sitemap Yoast builds in one write.
  `wpseo_exclude_from_sitemap_by_post_ids` is registered as well, for an event
  made private before that meta existed.
- Core's XML sitemap is filtered on `wp_sitemaps_posts_query_args`.

**The control says nothing about any of it, on purpose.** It is not a decision a
manager makes and not a consequence they meet; it happens whatever they do. The
copy is three sentences (3.68.0): the event will not appear anywhere on the
site, only people sent the link can find it, and **turning it on gives the event
a new link so any link already shared stops working.** That third sentence is
why it is not one sentence: ticking the box breaks a link somebody may already
have sent to a room full of people, and nothing else on the screen would say so.
Both screens carrying the control use that wording. What was dropped was the
mechanism: which surfaces it is left out of, and what happens to the old address
if it is switched back off.

---

### Who created an event is a record of its own (3.141.0)

**`_uc_creator` (`SFAF_Access::CREATOR_META`) is the user id of whoever made
the event, written once when it is made, with `add_post_meta( ..., unique )`,
and never again.** Not by a save, not by a reassign, not by whoever opens it.
0 means made by nobody with an account: a staff request, a community
submission, an import.

**IT IS NOT `post_author`, AND IT GRANTS NOTHING.** `post_author` stays the
account that can always edit the event (`PROJECT.md` 5), which the Users
screen's reassign moves. The creator is who made it, for Team and access,
Replies go to and the no-picture email. Two fields because they are two facts:
a reassign changes who is responsible, never who made it.

**WHY `post_author` COULD NOT BE THE RECORD.** It named the person looking in
two places. An import's author is whoever pressed Fetch updates, so Team and
access said they created it and replies went to them. And WordPress's own
editor gives a post with no author whoever saves it (`_wp_translate_postdata()`
falls back to `user_ID`), so a request or submission saved there took the
saver's name.

| Made by | `_uc_creator` | Team and access says |
|---|---|---|
| Add event | the person saving it | "Eli One created this event." |
| Copy (duplicate, Copy onto another date) | the person copying | the same |
| A date the recurrence generator makes | its seed's creator | the same |
| An import | 0 | "Imported from EveryAction." |
| The staff request form | none written; read as 0 | "Pat Reed asked for this event on the staff request form." |
| The community form | none written; read as 0 | "... sent this event from the community form." |

`SFAF_Access::creator_id()` reads the record, and **without one** (an event
from before schema 19, or WordPress's own editor) the author, except for an
import, request or submission, which are 0 whatever their author says.
`SFAF_Access::creator()` answers who, as a person reads it: `account`, `gone`,
`request`, `submission`, `import` or `none`, with a name and, for an account
and a request only, an address. The two public forms' files write nothing new.

**Schema 19** (`sfaf_migrate_creators()`, once, under `sfaf_creator_migration`)
records every event's creator by that same rule and, for Replies go to, clears
two kinds of stored address and keeps every other: the creator's own address
(the 3.106.2 to 3.116.0 editor filled the box with whatever replies resolved to
and stored it on the next save, so it meant "the creator"), and on an import,
request or submission the address of the account that was its author (the
fetcher or the saver). The option lists the ids of each, and the count of
authors that were not the maker. An address that is neither may have been
chosen, and nothing can tell, so it stays.

## 3. Integrations

### What a shared event link produces

Established by reading `SFAF_Seo` in 3.56.0, as an investigation. **Nothing here
was changed**, and the two open questions at the end are decisions rather than
defects.

**The tags are ours, and both families are emitted.** `SFAF_Seo::output()` runs
on `wp_head` at priority 5 and only on `is_singular( 'uc_event' )`. Open Graph:
`og:title`, `og:description`, `og:type` (the literal `event`), `og:url`,
`og:site_name`, `og:image` when there is one, and `event:start_time` /
`event:end_time`. Twitter: `twitter:card` as `summary_large_image`,
`twitter:title`, `twitter:description`, `twitter:image` when there is one. **An
image tag is emitted in both families**, conditionally on an image resolving.

**Absent, and worth knowing before anybody debugs an unfurl:** `og:image:width`,
`og:image:height`, `og:image:alt`, `twitter:image:alt`, `og:locale`, and
`twitter:site`. Facebook and LinkedIn infer dimensions by fetching the image
when width and height are not declared, which is slower and is why a first share
sometimes unfurls without a picture.

**Nothing at all on a private event**, by design: not the tags, not the JSON-LD.
That is what stops a forwarded link unfurling into a titled preview card.

**Three JSON-LD blocks**: `Event`, `FAQPage` when the event has FAQs, and
`BreadcrumbList`. The Event carries `name`, `description`, `eventStatus`,
`eventAttendanceMode`, `url`, `location` (a `Place` with a `PostalAddress`),
`startDate` and `endDate` when the event has them, `organizer` and `performer`
when it has one, `image` when one resolves, `offers` when RSVP is enabled, and
`superEvent` when it is in a series.

**Fields present but effectively always empty or wrong:**

- **`postalCode` is hardcoded to `''`.** Nothing fills it.
- **`addressLocality` and `addressRegion` fall back to `San Francisco` and `CA`**
  by splitting the location string on commas. An event elsewhere with a
  one-part location is asserted to be in San Francisco.
- **`performer` is malformed.** It is built as
  `array( '@type' => 'Organization', 'name' => $org )` where `$org` is already
  an Organization array (or an array of them), so `name` holds an object rather
  than a string. `organizer` beside it is correct.
- **`eventStatus` is always `EventScheduled`**, including on an event
  `SFAF_Cancellation` has marked cancelled, where schema.org has
  `EventCancelled`.
- **`eventAttendanceMode` is always `OfflineEventAttendanceMode`**, with nothing
  asking whether the event is online.

**The image, and what the tag points at.** `SFAF_Seo::image_url()` calls
`sfaf_event_image_url()`, which resolves in order: featured image →
`_uc_image_url` → `_uc_external_image` → the series image → `_uc_remote_image_url`.

> **THE FIRST BRANCH IS THE ONE THAT RESIZES.** A featured image is returned as
> `get_the_post_thumbnail_url( $id, 'large' )`, and `large` is a WordPress
> built-in whose default is a **1024px bounding box**. So a 1200x675 upload is
> shared at **1024x576**. Every other branch returns a stored URL untouched, at
> whatever size it was, so the size an unfurl gets depends on where the image
> came from. **The plugin registers no image sizes of its own** — there is no
> `add_image_size()` anywhere in it — so this is entirely WordPress's `large`,
> and a site whose Settings → Media has been changed will serve something else
> again.

**The 16:9 question, for a decision and not a fix.** Uploads are specified as
**1200x675 (16:9)** in both editors' guidance. Facebook and LinkedIn want
1200x630 (1.91:1) and Twitter's large card wants 2:1, so 16:9 matches neither
and is cropped slightly by each rather than badly by any. **Every existing image
is already 16:9**, so changing the target is a re-crop of the whole library, and
the two things actually worth deciding are separate from it: whether the
featured-image branch should stop passing through `large`, and whether
`og:image:width` / `og:image:height` should be declared.

### The import framework

Every platform imports through one framework (`SFAF_Sources`). Imported events
land in a **pending queue**; somebody approves them; a fetch may run again
afterwards.

**A source is an adapter and the framework does not know which platform is
which.** It walks a registry, calls `fetch()` then `normalize()` on each, and
imports whatever comes back in the common shape. `SFAF_Source_Adapter` is the
abstract base: `slug()`, `label()`, `is_active()`, `inactive_reason()`,
`fetch()`, `normalize( $item )`, `owned_fields()`, `manager_fields()`.

**Adding a platform means writing an adapter and registering it. No file in
`class-sfaf-sources.php` changes.** GFMP proved that when it was added: the
framework was untouched. Registration is in `sfaf_init()`, or externally through
the `sfaf_source_adapters` filter. **EveryAction arrived this way in 3.101.0**,
with three hooks added to the base class, each a no-op by default so the other
two adapters are unchanged:

```
runs_unattended()          false holds the source back from the SCHEDULED run
                           only; Fetch updates still reads it. run_all() takes
                           'manual' (the default) or 'scheduled' (the runner).
after_save( id, event, new )  after an event is created or refreshed, for what
                           the common shape cannot carry; returns changes for
                           the report. Never called for a dismissed or trashed
                           event.
after_run( &$result )      after a run, with its result, to add notes or record
                           numbers.
```

`normalize()` returns a common shape keyed `external_source`, `external_id`,
`title`, `description`, `start_date`, `start_time`, `end_date`, `end_time`,
`timezone`, `location`, `source_url`, `image_url`, and an optional `meta` array
of `_uc_`-prefixed keys. The date and time split matches the meta the calendar
already stores, so an imported event is an ordinary `uc_event` from the moment
it exists and every existing screen reads it without knowing.

**Imported events live in two custom post statuses**, `uc_imported` (awaiting
review) and `uc_dismissed` (passed on, kept, never re-imported). Both are
registered `public => false`, `publicly_queryable => false`, `protected`,
`exclude_from_search`.

**Exclusion from public display is by construction, not by a filter.** Every
public query names `post_status => 'publish'`: the shortcodes, the embed, the
REST feed, the `.ics` endpoint, the series listings, the RSVP guards. All
`uc_event` queries in the plugin were enumerated and verified when the statuses
were introduced.

Provenance is meta on every imported event: `_uc_external_source`,
`_uc_external_id`, `_uc_source_url`, `_uc_external_image`,
`_uc_external_timezone`, `_uc_imported_at`.

**The no-duplicates rule, and a trap in it.** `find_existing()` matches source
plus external ID against an **explicit status list**: `publish, pending, draft,
future, private, trash, uc_imported, uc_dismissed`. Do not "simplify" that to
`post_status => 'any'`. `'any'` silently omits every status registered
`exclude_from_search`, which both queue statuses are, so it would miss the
entire queue and re-import everything on every run. Trash is in the list
deliberately, so a trashed import does not come back either.

**Deleted for good is recorded, because there is nothing left to match
(3.113.2).** `find_existing()` matches a POST, so once one is deleted
permanently (Delete permanently on Pending, or WordPress emptying the trash 30
days after a rejection) the next fetch would have made it again.
`SFAF_Sources::record_deleted()`, on `before_delete_post` and registered at boot,
keeps `source|external id` in the `sfaf_source_deleted` option (the newest
5,000), and `run_adapter()` counts a recorded id as untouched instead of new.
It is every source, not only EveryAction. **Nothing takes an id off the list**:
an event deleted by mistake can only come back by hand.

**What is allowed to become an event, since 3.58.0.** Two rules, applied at the
one moment a row would be created, in `SFAF_Sources::import_refusal()`.

**One: the adapter's own verdict, which outranks any date.** GoFundMe Pro
returns far more than events, and its `type` field says which is which:
`ticketed`, `registration`, `reg_w_fund` and `fund_for_entry` are events;
`donation`, `crowdfunding`, `peer_to_peer`, `dynamic`, `gfm_npo` and `gfm_p2p`
are ways of collecting money. `is_general` is asked as well, because that is the
platform's own word for a campaign about no particular occasion. **A type not in
that list is imported**, on the reasoning that a stray row is one click to
dismiss while an event silently refused is invisible until somebody asks why it
never arrived.

**Two: no event date, or a date that has gone, means no import.** Today is not
past, and a multi-day event is judged by its end date so a conference is not
refused in the middle of itself. `date_has_passed()` is the single definition
and the queue sweep below reads the same one.

**WHICH DATE COUNTS, AND WHY THE TYPE DECIDES IT (3.59.0).** `last_day()`
believes an end date only when the item's type says the end date means an
event's end. `SFAF_Sources::EVENT_TYPES` is the one list: `event`, which is
everything Eventbrite returns, and GFMP's `ticketed`, `registration`,
`reg_w_fund` and `fund_for_entry`. Anything else, **and any unrecognised type**,
is judged on its start date, so a type the platform adds later cannot default
into being treated as an event.

3.58.0 had this rule prefer the end date whenever one was present, and four rows
never cleared as a result. `_uc_end_date` is written only by a source, and on a
GFMP campaign it holds `ended_at` — the close of the **fundraising window**. A
donation page collecting until December reported a December last day while the
screen showed a start date from April. **It was the same finding as the type gate
above, one field over**: `started_at` had been established as a window boundary
rather than an event date and the multi-day rule was then built on `ended_at`
without applying that. The comment above the rule asserted an event meaning the
data does not carry, which is the half that does the damage, because a comment
claiming a meaning is believed rather than checked.

**The type is stored on the row** as `_uc_source_type`, at import and refreshed
on any later fetch that still returns the campaign — quietly, outside the
changed-fields report, or the first run after 3.59.0 would tell a manager every
still-returned event had changed. It is provenance: no screen shows it, no form
writes it, and it has no manager-owned gate for the same reason the source slug
has none.

**An unknown type judges on the start date**, which covers every row imported
before 3.59.0 and every campaign the source has stopped returning. Those can
never have a type learned, and are judged on their start date permanently. That
is accepted rather than worked around.

**Unknown resolving to the start date here is the opposite of what the import
gate does with an unknown type, and both are deliberate.** Each errs towards the
outcome a person can see and undo: a stray row in a queue is one click to
dismiss, an event silently refused is invisible, and a row cleared a little early
sits in Dismissed with a Restore button.

**WHY THE TYPE TEST EXISTS AND A DATE TEST WAS NOT ENOUGH.** The adapter maps
GFMP's `started_at` into `_uc_event_date`. On the Campaign schema that field is
"Date/time the campaign begins" — the fundraising window, not an occasion. On a
ticketed campaign the window *is* the event, which is why the mapping is correct
and stays. On a donation page the window opens when somebody creates the
campaign, which is why the queue filled with rows like "SFAF Website Donations,
Feb 23 2026 11:29 pm": not a creation timestamp, but very nearly one. A past-date
rule alone would have cleared those and none of next week's.

**WHERE THE RULE LIVES IS THE SAFETY OF IT.** It runs in the branch of
`run_adapter()` that has established there is no existing event, *after* the
item's id has gone into `$seen_ids`. Refusing in `normalize()` instead would drop
the id out of that set, and `handle_removals()` reads an id missing from it as
deleted at the source — so every refusal would have unpublished the live event
that came from that campaign. Nothing already imported is re-judged either: a
published, queued or dismissed event is a decision somebody made.
`.claude/import-gate-test.php` asserts both, and the published-event case was
found by planting the mistake and watching a live event become a draft.

**Dateless imports, and the trap in those.** New dateless campaigns are refused
by the rule above, but rows imported before 3.58.0 still have empty dates and a
manager still sets the date at approval. So `queue_ids()` **must not order by the
`_uc_event_date` meta**: setting `meta_key` in `WP_Query` implies that meta must
exist, which silently hides every dateless import. It sorts in PHP instead,
dateless last. The queue sweep leaves dateless rows alone for the same reason —
a row with no date has no date to have passed, and filling it in is the job.

**The queues clear themselves, since 3.58.0.** The last piece of the original
import design, agreed 2026-07-29. `SFAF_Sources::sweep_queues()` runs on the
15-minute runner as a task of its own — not inside the fetch, because a row
expires when a day passes rather than when a source says anything, and automated
fetching is not always on.

An expired **pending** row is moved to **dismissed**. Not deleted, which would
let the very next fetch import it again, and not trashed, which would work for
thirty days until WordPress emptied the trash and the fetch imported it again.
`uc_dismissed` is in `all_statuses()`, which is what `find_existing()` searches,
so a swept row is matched on the next pass and takes the not-updatable branch.
`queue_ids()` additionally **hides** spent rows from both lists, which is the
half a status move cannot do: it is what makes an already-dismissed expired row
disappear from the Dismissed list, and what makes a row that expired an hour ago
gone the moment somebody looks rather than whenever the runner next fires.
`queue_count()` counts the list rather than the database, or the badge and the
list disagree.

**THE BOUNDARY: THE SWEEP REACHES THE QUEUES AND NOTHING ELSE.** Its query names
the two queue statuses. A **published** event that expires simply becomes a past
event and stays exactly where it is; a published event removed at the source is
unpublished and kept as a record, which is `handle_removals()`'s job and is
unchanged.

**Publish is deliberately not one-click.** The platform owns title, description,
times, location and image; category, organizer and series are local decisions
and are never guessed.

**Removal is guarded.** "Not in the response" and "the fetch broke" look
identical from inside, and getting it wrong silently pulls live events off the
public calendar. So unpublish-on-removal only runs when the adapter can say the
run was clean: every request succeeded, pagination reached the last page, and at
least one item came back. Any doubt and the whole removal step is skipped for
that source, and the report says why. It is per source.

Each adapter declares two lists, and they are the whole contract:

- **`owned_fields()`**: what the platform writes on every fetch. The editor
  locks exactly these.
- **`manager_fields()`**: what a person owns permanently. `update_event()`
  **refuses** these outright, whatever a payload sends.

The test for `owned_fields()` is not "does the platform have a version of this
field" but **"does `update_event()` write the meta key that editor control
writes"**. That is why GFMP declares `donate_url` and Eventbrite does not:
GFMP's `normalize()` really does send `_uc_gofundme_url`.

**Why a refetch must never overwrite a manager field.** A fetch runs hourly and
unattended. A manager's decision was taken once, by a person, on purpose. If the
fetch can win, a manager who turned something off finds it back on an hour
later, with nobody present to notice. Declaring the field is what makes the
exclusion a rule the framework enforces rather than a coincidence of the current
mapping. That is what it used to be, and it was one well-meaning "fix the gap"
commit away from silently overwriting somebody's copy.

### Registrations belong to the source, and that is a third kind of ownership (3.97.0)

`owned_fields()` and `manager_fields()` split the FIELDS between the platform
and a person. Registration is neither: it is not a field the platform writes on
every fetch, and it is not a decision a manager may take here. **An imported
event takes its registrations on its own page, and this calendar does not take
them at all.**

**WHY IT IS A REFUSAL AND NOT A DEFAULT.** A GoFundMe Pro campaign or an
Eventbrite listing counts its places, issues its tickets and holds its attendee
list on the platform. A second registration here would be a second list nobody
reconciles, and somebody who signed up on this calendar would not be on the door
list the organizer actually reads. Turning it on is not a thing a manager should
be able to do by accident, so the control is locked rather than merely unticked.

```
SFAF_Sources::takes_rsvps_at_source()   the one reader of the rule
SFAF_Sources::registration_url()        where they go instead: source_url,
                                        which both adapters already own
```

**IT KEYS ON THE IMPORT SOURCE AND NOTHING ELSE.** A hand-made event is this
calendar's own whatever links it carries: a Donate URL, an external marker, a
registration address typed into its description. Keying on any of those would
lock events nobody imported, and **that is the failure worth being most careful
about**, because it takes a working feature away from somebody who was using it
rather than leaving one switched on.

**FOUR PLACES ENFORCE IT, AND THE LAST TWO ARE NOT BELT AND BRACES.**

- The editor renders "Accept RSVPs" locked and off, with a line naming the
  platform. Both capacity boxes are HIDDEN rather than locked: a capacity has no
  answer at all for an event counted somewhere else, and a disabled box reading
  0 is a number that looks like a limit.
- The save writes `'0'`, whatever is posted. **A write, not a skip**, or an
  event that already had them on would keep them.
- `sfaf_event_takes_rsvps()` refuses as well, which is what every surface
  actually asks. The stored value is what the writers agree to; the reader is
  what the button, the confirmation and the `.ics` read.
- The event page offers the source's own registration link **in place of** the
  RSVP button, above the guard that would otherwise return first.

**A ONE-TIME PASS ON INSTALL** switches RSVPs off on imported events that
already had them on, reports the count on the Sources screen, and **deletes
nothing**. Somebody registered for one of these in good faith: turning the
switch off stops the form being offered and leaves their place on the
registrations screen where an organizer can see it and tell them. A migration
that quietly removed people from a list would be the worst reading of "locked".

> **THE COUNT IS RECORDED BECAUSE IT CANNOT BE RECONSTRUCTED.** The pass writes
> `'0'` over the `'1'` it found, so afterwards the database no longer says what
> it changed. It is written even when it is zero, so "nothing needed doing" and
> "it never ran" are different answers.

**A fetch never changes any of this**, because none of it is a field an adapter
writes. The rule applies in the pending queue's editor and after approval alike:
it is a property of where the event came from, not of what state it is in.
### GoFundMe Pro

Supplies: title, dates and times, location, source URL, donate URL, FAQs, and
campaign aggregates.

Does **not** supply: campaign image, or the About-section copy. GoFundMe Pro
support confirmed both live in their design/theme layer and are not exposed on
the public API. There is no `theme_id` on the campaign object and
`/campaigns/{id}/stories` returns zero. This plugin does not scrape pages.
**If you are here to add an image or description mapping, check with GoFundMe
Pro first.**

On the image specifically: the Campaign schema exposes exactly two image URLs
and neither is the banner. `logo_url` is the small logo mark, which is what
2.6.0 imported and why campaigns showed a logo where a banner belonged.
`team_cover_photo_url` was tried next and returned artwork that is neither the
campaign banner nor any image on the campaign page. So the candidate list is now
**deliberately empty** and campaigns fall through to the calendar's own branded
placeholder. **A wrong image on a public calendar is worse than no image.** The
`sfaf_gfmp_image_fields` filter is left in place so a candidate can be restored
on a live site without a rebuild, the moment the probe shows which field is
right.

**Auth is OAuth2 client_credentials, and the token host is not the data host.**
`POST api.classy.org/oauth2/auth` for the token; data calls go elsewhere (see
below). Support confirmed `api.classy.org/oauth2/auth` is the correct and only
token endpoint and that `pro.gofundme.com` does not serve tokens. Four releases
were burned guessing at this. Do not "fix" it back.

**The `x-integration-id` header is why auth works at all.** Their edge security
answered with a Cloudflare 403 that read like a credential failure but never
examined the credentials. Support issued the header as the fix. It is set in
`request_args()` so every request carries it, with the value in
`SFAF_GFMP::DEFAULT_INTEGRATION_ID` and overridable through the
`sfaf_gfmp_integration_id` filter.

**There are three registered GFMP apps and only one is ours to use.**

| App | Client ID | Use |
|---|---|---|
| Integration - SF | `GE190fglqytdNw1h` | **production, the real account with real campaigns** |
| Integration - SF - Sandbox | `cCncdH3QS4Oxe7wU` | sandbox, and **it holds no events**, so a fetch against it proves nothing |
| ClassyPress | `jjPN4eyJepmO4yao` | belongs to Mittun, a third party. Leave it alone. |

The organization ID is `98313` for all of them.

**The failure this arrangement produces, once already:** the Client Secret field
is write-only, so blank means keep. Changing the Client ID from sandbox to
production while leaving the secret blank pairs a production ID with the sandbox
secret and returns `HTTP 400 Invalid client authentication`. That reads like a
credential or endpoint problem and is neither. Retype the secret whenever the ID
changes.

Campaigns are listed at `{data_base}/organizations/{org_id}/campaigns`,
paginated in the spec's `PaginatedResponse` style. Campaigns that are not active
or published are skipped, which is correct and adjustable through the
`sfaf_gfmp_import_statuses` filter (default `active,published`). Other filters:
`sfaf_gfmp_max_pages`, `sfaf_gfmp_per_page`, `sfaf_gfmp_fetch_raised`,
`sfaf_gfmp_raised_lookup_limit`, `sfaf_gfmp_campaign_overview_path`.

`apiv2-public-gfmp.json` is their OpenAPI spec and the source of truth for
field names. **It is kept on disk and deliberately not in the repository:** it
is GoFundMe Pro's document rather than ours, it carries no licence granting
redistribution, and it is 2.2 MB. Download it again from their developer
documentation if it is not in the project root. It is 2.2 MB and too large to read whole: query
it with a small Node script against `.paths` and
`.components.schemas.Campaign.properties`. Treat it as a starting point, not an
authority, for the reasons below.

Manager-owned: `image`, `description`, `category`, `organizer`,
`fundraising_progress`, `private`.

`fundraising_progress` is the most important entry in that list, because it is
the only one where a fetch could plausibly want to write and must not. Whether
this calendar repeats a campaign's raised-and-goal figures in public is an
editorial decision about a fundraiser's page. The hourly fetch has an opinion
about the numbers and **no standing whatsoever** on whether to publish them.

**The GFMP OpenAPI spec understates what the live API does, and has been wrong
or silent four times:** the token endpoint, the raised amounts, the campaign
image, and the campaign description. Two specifics worth keeping:

- The host. The live account answers on `api.classy.org/2.0/resource` while the
  spec says `pro.gofundme.com/api/2.0`. The spec's value is the default and the
  host is editable in settings.
- `/campaigns/{id}/overview` **is supported**. Support confirmed that its
  absence from the spec is a documentation gap they are fixing. It returns
  `gross_amount`, `total_gross_amount`, `net_amount`, `fees_amount`,
  `percent_to_goal`. There is **no** `raised_amount`, `progress_bar_amount` or
  `total_online_funds_raised`; those are `CampaignAggregates` names from the
  spec, and reading them was the actual cause of the "no raised amounts were
  available" report. The request succeeded every time and the body was then
  searched for keys that were never in it.

There is a read-only `[PROBE]` tool that reports what the account actually
returns, verbatim, mapping nothing. It exists because the spec cannot be
trusted, and it is marked for deletion in one commit once the payloads are
settled.

### Eventbrite

Supplies: title, dates and times, location, source URL, image, description.

**Auth is a single long-lived private token** sent as `Authorization: Bearer`.
No OAuth round trip. The endpoints are `/users/me/` (connection test),
`/users/me/organizations/`, and
`/organizations/{org_id}/events/?time_filter=current_future&expand=venue,logo,organizer&status=live`.
The old `/users/me/events/` is **deprecated and deliberately not used**. An
account can own several organizations, so the events call runs once per
organization and the results combine; one organization failing records its error
and leaves the others intact.

The image comes from `logo.original.url`, the full-resolution one, not
`logo.url`, which is Eventbrite's crop.

**THE DESCRIPTION IS THE STRUCTURED CONTENT (3.114.0).** An event made in
Eventbrite's current editor keeps its body in
`/events/{id}/structured_content/`, as modules; the event's own `description`
holds only the summary, which is all that arrived until 3.114.0 ("The roadmap to
zero" showed one line). Each fetched event, and a single refetch, also asks for
its structured content; the text modules' HTML, in order, is the description,
with its formatting through `wp_kses_post()`. Without it: the event's
`description.html`, then its text as paragraphs, then the summary. **The summary
leads only when the body does not already open with it**, compared as text, whole
words. A structured content that cannot be read falls back and is counted in the
fetch's notes.

**A DESCRIPTION A PERSON CHANGED IS NEVER OVERWRITTEN.** Every description a
fetch writes is fingerprinted (`_uc_source_description_hash`, an md5 of the
stored content). A fetch rewrites the description only while it still matches
that fingerprint. An event imported before 3.114.0 has none, so its description
counts as the fetch's when it is empty or matches, as text, what 3.113.8 stored
(the adapter sends it as `description_was`); anything else is a person's, kept,
and never fingerprinted. caladmin locks the description on an Eventbrite event,
so such an edit came from the WordPress editor or from before the lock.

**GoFundMe Pro and EveryAction import no description at all**: it is a
manager-owned field on both, because neither platform offers one through what
this plugin reads, so they cannot have this fault.

Manager-owned: `category`, `organizer`, `private`, and only those.

Category and Organizer are **this calendar's own taxonomies**. No platform
supplies them and none ever can. Eventbrite has an organizer of its own, but it
is Eventbrite's record rather than a term in our Organizers taxonomy, and
guessing a mapping between the two would create duplicate terms nobody asked
for.

### EveryAction (panel 3.100.0, import 3.101.0)

EveryAction events come from **Val's tracker on the MangoApps hub**
(`hub.sfaf.org`), read with a session login, and become ordinary imported events
in the pending queue through the same framework as GoFundMe Pro and Eventbrite.
The signup link for each comes from the **public events list** at
`50plus.sfaf.org/a/asevents`. `SFAF_EveryAction` holds the session, the paged
read, the list reader and the panel's numbers; `SFAF_Source_EveryAction` is the
adapter.

**WHY THE TRACKER AND NOT THE EVERYACTION API, AND IT IS THE PART WORTH
PROTECTING.** EveryAction API keys **cannot be scoped to events only**. Any key
that returns event listings also exposes client and attendee records from the
**Aging Services** program. The API route was rejected on **privacy grounds,
not technical ones**, agreed 2026-08-17. It would work, and the exposure is
unacceptable. Do not revisit this by finding a cleverer set of API calls; the
constraint is the key's scope. For the same reason, **never solve a hub login
problem with a stored browser session cookie**: it expires, it belongs to a
person, and it would put an Entra session for the Aging Services tenant in our
database, which is that objection one step worse.

#### The session, the read and the panel

```
POST {hub}/api/login.json   {"ms_request":{"user":{api_key, username, password}}}
                            the password base64-encoded, the body a JSON STRING
ms_response.user._token  -> the _felix_session_id cookie on every call after
GET  {hub}/api/trackers/forms/get_submissions/{id}      rows at ms_response.data
     then ?page=N, see below
POST {hub}/api/logout       whenever the login succeeded, whatever the read did
```

**The version 1 read, not version 2.** `GET /api/v2/trackers/{id}/fetch-all-entries`
answers **200 with `{"ms_error":"You don't have permission."}`** for this tracker
(3.100.2). Val's own working call is the version 1 read above, with the same
cookie. Do not move back to version 2 without a probe showing it answers with
rows. **A 200 that carries a message is a failure** (`ms_errors`, `error` or
`ms_error`), and so is **a 200 that is a web page**: the hub's browser surface
answers 200 `text/html` with a Microsoft sign-in page, and that must never read
as a successful fetch.

**Settings & Integrations carries the panel**: hub address (default
`https://hub.sfaf.org`), API key, username, password, tracker ID (default
`162570`), **Auto-Import events** (off by default), **Last fetch** (when, rows
read, created, updated, then any of unchanged, not imported, dismissed here, in
the trash here, deleted here for good, listed twice, could not be read and could
not be saved, or the failure), the **last fetch row by row** under it, folded,
**Signup links** (when the list was last read, and how many upcoming imported
events have their own page), **Test connection** and the **Tracker probe**.

- **The fetch log (3.113.7)** keeps the last fetch only, in
  `sfaf_everyaction_fetch_log` (not autoloaded), replaced by each fetch: per
  row the UUID, title, Start_Time and End_Time as the tracker sent them, both
  times as `to_local()` read them (0 for one it could not read), the outcome
  and why. **`SFAF_Sources::run_adapter()` records the outcome of every item**
  in `$result['rows']` with its place in the fetch, for any source; the
  adapter pairs it with the row it kept in `normalize()`, which keeps a row
  before refusing it, so an unreadable one is logged too. `untouched` stays the
  sum of the new `dismissed`, `trashed` and `deleted_skip`. **A repeated UUID
  never reaches the run**: `read_rows()` keeps the first and returns the rest
  as `repeated` (not the first page answered again, which is how pages count),
  and the adapter logs them as listed twice.

- **Test connection** logs in, reads the first page, logs out, and says
  "Connected. Tracker reachable, N rows." or names the step that failed with the
  hub's own words. Credentials that pass are stored, so a test without Save
  loses nothing. The outcome is kept in `sfaf_everyaction_status`, disposable.
- **The probe** prints the first page's body as sent, with the row count, and
  writes nothing.
- **No credential leaves the class.** Every message and every body shown goes
  through `scrub()`, which replaces the API key, the password in both forms and
  the session token with their length. Nothing logs. The key and the password
  are write-only fields. Credentials live in `sfaf_credentials`, never
  `uc_settings`. Auto-Import is a setting, not a credential, so it is in
  `uc_settings` and absent means off.

#### What a row becomes

| Tracker | Event |
|---|---|
| `UUID` | `_uc_external_id`. **The only key.** An event is found by it and never by its title, so two programs with one title stay two events and a renamed row stays one. It is EveryAction's event ID, the same number as `data-event-id` on the public list, which is what the signup link joins on. |
| `Title` | The title. Source-owned. |
| `Start_Time`, `End_Time` | `"MM/DD/YYYY hh:mm AM +0000"`. **UTC, converted to the site's timezone.** Date, start and end time, end date. Source-owned. |
| `Location_Name` | Composed, `"Place, street, city, ST zip"`. **The text before the first comma is the place name**, `_uc_location_name`. |
| `Location_Street`, `_City`, `_State`, `_Zip` | The four address parts and the line they compose, `_uc_location`. When all four are empty, the rest of `Location_Name` is read with the venues parser. Source-owned. |
| `Series_ID` | **The series.** One `uc_series` term per code, see below. |
| `Description` | **Seeds the description once**, see below. |
| `Visibility` | Empty means public. Any other value is said in the fetch report ("1 row is marked "Internal" at the source. Check it before publishing."). The privacy flag stays the manager's. |
| `Capacity`, `SignUps` | Not read. Registration is at the source (3.97.0), so a capacity here has nothing to limit. |
| `Public_URL` | **The event's own form (3.113.8)**, used when the list has no page for it. Its host also says which program site that `Series_ID`'s forms are on. See the signup link, below. |
| `RowId`, `CreatedAt`, the `Submitted` fields | The hub's own. Not event data. |

**THE TIMES ARE UTC, AND THE +0000 IS CORRECT.** 3.100.2 recorded Val's reading
that these are Pacific times carrying a label to ignore. That was wrong, and
the evidence is the coffee social: it reads 5 pm in October and 6 pm in
November, which is 10 am Pacific either side of the clock change. A label on a
local time would not move by an hour across the change. `to_local()` parses the
shape exactly and converts; anything else is refused rather than guessed.

**PAST ROWS ARE NOT IMPORTED, judged on the end time**, not on the day, so a
morning event is not imported that afternoon. The refusal is the framework's
`not_an_event`, so it applies only where a new row would be made: an event
already here is still refreshed, and still counts as present at the source.

**THE DESCRIPTION IS THE MANAGER'S, SEEDED ONCE (decided 2026-09-24).** The
brief made it source-owned. It is usually empty at the source, an owned field
is locked in the editor, and since 3.99.0 an event cannot be published without
one, so owning it would have left most of these events unpublishable. It is in
`manager_fields()` instead: the first import writes the tracker's text when
there is one, and no fetch changes it after that. The queue marks it as needing
filling in, like the image.

**THE PLACE IS WRITTEN BY THE ADAPTER, NOT THE FRAMEWORK**, through
`after_save()`, because it is a name and four parts rather than one line, and
because **an event a person promoted to a venue must not get its text back**.
Promotion deletes the event's own name, parts and line; an event has a venue or
its own text, never both (§2). So the adapter skips the place on any event that
points at a venue. It never creates a venue itself: that is an approver's
decision on the pending row, and the row offers it because the place name is
there.

**THE SERIES.** One series per `Series_ID`, found by the term meta
`_sfaf_series_everyaction_id`. The first time a code is seen, the series is
named from that row's title. A series of that name that no code has claimed is
used, as a repeat does with its own title; one another code has claimed is not,
and the new series carries the code after its name. **It is set only on an
event that has no series**, so a series a person moves an event to afterwards
stays theirs.

**Fields.** Owned: title, date, start and end time, end date, location, source
URL. Manager's: description, image, category, organizer, private. The tracker
has no image.

#### Reading every page, when the page parameter is not documented

The hub's apidoc lists `id` and nothing else for this read. Rows come a hundred
at a time, and `page` is what the rest of its version 1 API pages with. So
`read_rows()` **checks the parameter rather than trusting it**:

- The bare address is the first page. A page of fewer than a hundred ends it.
- `page=1` comes next. If it repeats the first page, pages count from 1 and the
  read carries on at 2; if not, it is already the second page. Nothing is
  skipped either way.
- **A full page that adds no new UUID** means the hub ignored the parameter or
  went round. The read stops and says the list may be incomplete, which is what
  keeps the removal step from running on it. It never loops and never counts a
  row twice. A ceiling of 50 reads says the same.

**Removal is the framework's, with the adapter's word on top.** A run is
complete only when every page was read AND something came back. **An empty
tracker unpublishes nothing**: the adapter says so, and the framework's own
guard says so again. A row gone from a whole, non-empty list makes its event a
draft, as for the other two sources.

#### The signup link

The event page's registration button is `source_url` (3.97.0). For an
EveryAction event that is **its own page on the public list**, found by UUID.

**THE LIST, READ ONCE A DAY.** A runner task, `everyaction_links`, reads
`https://50plus.sfaf.org/a/asevents` and then `?pn=2`, `?pn=3` and on, with
`DOMDocument`. From each `div.oa-event-result-container` it takes
`data-event-id` and the `href` of `a.oa-event-result-signup-link`, **searched
within that entry** (a query from the whole page gives every entry the first
link). The pairs go into `sfaf_everyaction_links`, **replaced whole by each good
read and never by a failed or empty one**, and every imported event whose UUID
is there gets that address. It runs whenever a hub login is stored, not behind
Auto-Import, so the first fetch by hand finds the links read. A fetch also
reads the list first when the last good read is more than a day old.

**PAST ITS LAST PAGE THE LIST SHOWS PAGE ONE AGAIN** (measured 2026-09-24:
`pn=16` and `pn=40` both answer with page one). So a short page ends the read,
and so does a page whose entries were all read already, which is the case a
list of exactly a multiple of ten would reach. A 40-page ceiling backs both.

**NO MATCH: THE LIST, FILTERED TO THE EVENT'S DAY.**
`https://50plus.sfaf.org/a/asevents?date_start=MM-DD-YYYY&date_end=MM-DD-YYYY`.
The filter on the page is a form; its own redirect turns the dates into those
two parameters, and the list reads them from a plain link. `DateFrom` and
`DateTo` in the address are ignored. **An event keeps a matched page once it has
one**: a fetch writes only a matched address, so an event the list stops
showing (full, or closed) does not fall back to its day. The day address is
written only where there is no page, and follows the date if it moves.

**The number on the panel**, "N of M upcoming events have their own signup
page", is recounted after every read and every fetch. **A change to the list's
markup shows as this number dropping.** That is the whole of the monitoring:
the list is EveryAction's page, not ours, and every selector above is theirs.

**The list is on a different host from the signup pages.** Every signup link is
`han.sfaf.org/a/<slug>`, the kebab-cased title plus an occurrence number that is
not derivable from the date, which is why the link has to be read rather than
built.

**THE LIST IS ONE LIST ON TWO SITES (measured 2026-10-22).**
`han.sfaf.org/a/asevents` and `50plus.sfaf.org/a/asevents` answer with the same
entries and the same signup addresses, titled "Upcoming Events with SFAF Aging
Services"; only the host's branding differs. It held 98 entries, the 50-Plus
Saturday coffee social and the monthly community meal, and nothing else. **An
event of any other program is on neither**, so its own page cannot come from the
list, and its day on the list is a page it is not on.

**SO THE BUTTON, IN ORDER (3.113.8):** the event's own page on the list; else
the row's `Public_URL`, the event's own form, when it is a web address; else its
day on the list on the site its program's forms are on (`LIST_HOSTS`). That
site is the host of a `Public_URL` in the row or in any row with the same
`Series_ID` in the fetch, and `50plus.sfaf.org` when nothing says, as before.
`is_list_url()` knows the list on either site, so a day is replaced by a page
once there is one. **A HAN row with no Public_URL anywhere in its program still
goes to the 50-Plus day**: nothing else in a row says which program it is.

#### Auto-Import gates the runner, not the button

`SFAF_Sources::run_all( $trigger )` takes `'manual'` (Fetch updates on the
Pending screen, the default) or `'scheduled'` (the runner). A scheduled run
skips any adapter whose `runs_unattended()` is false and the log says
"EveryAction: Auto-Import is off. A manual fetch still reads it." **Fetch updates
always reads EveryAction**, so the first fetch can be done by hand with the
switch off and the queue looked at before anything repeats. The unattended
fetch also needs the Automation screen's own switch, `auto_fetch_enabled`, on.

#### The data questions that are Val's, not the adapter's

**The adapter imports what the tracker holds and de-duplicates nothing.** Two
things in the source would each arrive twice:

- **The 2027 Saturdays are in the tracker twice**, under two runs of UUIDs.
- **Two programs are one Saturday event under two names.** "50-Plus Saturday AM
  Coffee Social" and "Saturday AM Coffee Social" both run Saturdays 10:00 to
  12:00 at Maxfield's, as separate entries with separate ids, and only the
  second carries a description ("fotr" for "for"). Each has its own
  `Series_ID`, so each gets its own series.

Matching on title and time to merge them would be the adapter guessing which is
real, and it would guess wrong the first time two genuinely separate events
shared a slot. It is a data question for Val and Mark.

#### Tested against a model hub and the real list

`.claude/everyaction-hub.php` stands in for `wp_remote_*`, including the list's
host. `everyaction-test.php` covers the panel, the login and the probe;
`everyaction-live.php` runs the real panel and `admin/js/everyaction.js` in
Chrome. `everyaction-import-test.php` runs the real framework, adapter, series,
venues and credentials over a model WordPress, against
`fixtures/everyaction-tracker.json` and **the real list's markup** saved
2026-09-24 in `fixtures/`. **The tracker fixture is not a captured probe**: no
probe body was recorded, so it is built from the row shape as described, and
its `_about` says so. Replace it with a real body when there is one. Its dates
are next year's, so it never goes stale.

#### How the login was established (3.100.0, 3.100.1)

**The first reads, 2026-09-21, went to the browser surface.**
`GET /user/v2/tracker/data` answered **302** to `/oauth2/init?provider=35303`
and then a Microsoft Entra sign-in page, **200 `text/html`**, which is the
failure worth naming because a 200 parses as a successful fetch. `/api/v2/`
answered a bearer key with 401, and `client_credentials` was unsupported. The
documented flow is the session login above, from `start.mangoapps.com/apidoc`.

**THE LOGIN'S 422 IS THE KEY, NOT THE SHAPE (3.100.1).** The panel reported
"Login failed: HTTP 422." and it was reproduced against the real hub before
anything changed: **the documented request, sent by curl, got the same 422**,
with a plain-text body of "ok". So did an empty `{}`, and so did the request
carrying WordPress 7.1.2's exact headers. The same request with the real key was
answered 200 with ms_errors ("Login id or Password is Incorrect") on 2026-09-23.
**The hub answers 422 "ok" to a key it does not recognise, before it reads the
username or the password.** For the record: no `.json` suffix is 400 "Please
post a valid data structure", a form-encoded body or an empty key is a 500, a
GET is 401.

**The plugin's bytes were checked, not assumed.** `login()` was run through
WordPress core's own `WP_Http` and Requests against a local echo server: the
144-byte body is identical to curl's, and the only header differences are the
three WordPress always sends, which the replay showed the hub ignores. The JSON
keeps a slash in a base64 password as a slash, and a hub address typed with a
path is cut to its origin, so `/api/api/login.json` cannot happen.
`everyaction-test.php` asserts the exact request as bytes. **Any failure gives
the status and then what the hub said**, and a login 422 says to check the key.

**A service account, not a person's login.** A person's own login carries their
access to everything else in the hub and dies when they change their password or
leave, so the plugin holds a service account's.

### Pardot / Salesforce, pending

Events carry `_uc_pardot_campaigns`, a multi-select of campaign IDs, and there
is a settings panel to define the campaign list. **Nothing talks to Pardot.** It
is storage only, with a hook (`SFAF_Optins`) for a future integration to attach
to.

This is **blocked on Salesforce credentials**, not on code.

### Mailchimp: a team's own list, from the RSVP form (3.124.0)

Aging Services, and later Black Health, keep their own Mailchimp accounts.
Somebody registering for one of their events can tick "Sign me up for [team]
email updates" and is added to that team's audience once the registration is
confirmed. `SFAF_Mailchimp` is the whole of it.

**Nothing appears anywhere without a connection that has an organizer**
(`SFAF_Mailchimp::active()`): no card on the editors, no step in the tour, no
box on the form, no data on the Register button. A team with no connection is
untouched.

**A connection** is a name (the team), an API key, a default audience, the
organizers it applies to and optional fixed tags, in the option
`sfaf_mailchimp_connections`, kept on WP admin Settings under `manage_options`,
below the settings form and outside it, because that form rebuilds
`uc_settings` on every save. **An organizer has one connection at most**, so an
event's boxes are one per team, and several connected organizers on an event
mean several boxes.

**The key** is in `sfaf_credentials` as `mailchimp_key_` plus the connection's
id (`SFAF_Credentials::type()` names that family; there can be any number), and
it is **encrypted** with keys derived from the site's own `wp_salt('auth')`:
HMAC-SHA256 in counter mode, then an HMAC over nonce and ciphertext, built from
`hash_hmac()` so it depends on no extension. A database copy alone does not give
it away; **if the site's secret keys change, the stored key no longer opens**
and the panel says to paste it again. The panel shows its last four characters
only. Every message that leaves the class is scrubbed of the key and of anything
shaped like one, so the failures table, the log and the AJAX answers cannot
carry it.

**Where a sign-up goes** (`destination()`): the event's audience if it chose
one, else the series', else the connection's; the connection's fixed tags, then
the series', then the event's. **The event's name is never a tag.** Decided at
the moment of consent and stored on the queue row, so a later edit to the event
does not reroute a sign-up already made. The editors' card (Add event, Edit
event, the series page) offers the audience only when the account has more than
one, the tags as chips over the account's tags with a search and a box for a new
one, and on an event "Show [team] newsletter sign-up on the RSVP form", on by
default. It saves under the `$offered` rule: only the blocks it drew
(`mc_present[]`). **Drawing a page never asks Mailchimp**: the account's audiences
and tags are stored (`stored()`, the option `sfaf_mc_meta_` plus the id) and used
whatever their age; once they are 12 hours old a single background run
(`sfaf_mailchimp_refresh`) reads them again for next time. Test connection and a
save with a new key read them at once.

**One record of consent.** A tick is a row in `uc_optins`, as the SFAF box's
always was, with `list_key` (`sfaf`, or `mc:` and the connection's id),
`list_name`, `lang` and `rsvp_id` (schema 17); Email Opt-ins shows the List and
Language columns. The send is a separate thing: a row in `uc_mailchimp_queue`
naming the consent, sent by a **single** scheduled event (`sfaf_mailchimp_send`,
not one of `SFAF_Cron`'s tasks), so the RSVP form never waits on Mailchimp.

**What is sent** (Mark, 2026-10-26): someone **new** to the audience is
subscribed at once, with first name, last name (only if given) and the tags; no
confirmation email from Mailchimp. Someone **already subscribed or pending** gets
the tags only, so a name they gave Mailchimp is never overwritten. **Archived**,
or a contact the account only ever emailed (**transactional**), is subscribed
again with the tags, because they ticked the box. **Unsubscribed or cleaned:
nothing, not even a tag**, and the row says so. An address Mailchimp refuses
(a fake one, or one erased at the person's request) is skipped, not retried.
Anything else that fails is tried again after 5 minutes, 30 minutes, 2 hours and
12 hours, then marked failed and listed on the panel with **Retry**. Every
attempt is in the row's log, key-free.

**When a sign-up counts: once the registration is confirmed.** A registration
records its ticks as it is written; a waitlist join keeps them on its row
(`uc_rsvps.lists`, schema 17) and `SFAF_Waitlist::admit()` records them when the
place is confirmed. No email address, nothing recorded or sent. A registration
made before 3.124.0 has no `lists`, so nothing is ever sent for one. Until
3.124.0 a waitlist join's SFAF box was not kept at all.

**The SFAF box** is the same box, renamed "Sign me up for SFAF Newsletter and
Updates", recorded the same way with its list and language, and still sent
nowhere until Pardot is connected.

Tested by `.claude/release-31240-test.php` (the fake API's five member states,
the retries, the encryption) and `.claude/release-31240-live.php` (the form and
the card in Chrome); faults in `.claude/plant-31240.php`.

### Text and WhatsApp, through Twilio (3.130.0)

Somebody registering can ask for updates by Text or WhatsApp as well as by
email. `SFAF_Texts` is the whole of it; Mark's instruction of 2026-10-30 is
what it builds.

**Nothing shows or sends until texts can go** (`SFAF_Texts::sms_on()`: an
Account SID, the Auth Token and a Messaging Service SID). Until then the form
offers no choice, and the Register button's `data-uc-texts` is empty.

**The form, when Twilio is on (3.131.0, Mark's words)**: the phone is "Phone
number, for event updates by text or WhatsApp (optional)", and "Get event
updates by:" Text and WhatsApp shows from the moment the form opens, as two
boxes of which at most one is ticked, neither at first; pressing the ticked
one again clears it. One ticked makes the phone required and shows the
consent line and the privacy policy under them: Text's line "Text me updates
about this event. ...", WhatsApp's its own "Send me WhatsApp updates about
this event. ..." (3.132.0), `f_text_consent` and `f_wa_consent`. With one ticked, a number
`e164()` cannot read (a US one, or + and a country code) is refused, in the
form and again by `submit()` (`needs_number()`), with "Enter a phone number to
get updates by text or WhatsApp."; a number with nothing ticked is kept as
typed, for the organizer, and nothing is sent to it. The confirmation screen
says "We'll also text you at [number]." or "We'll also send WhatsApp messages
to [number]." with the number as stored. Twilio off, the form is as before
3.130.0 but for the old tick. All of its Spanish is in usted, like the
rest of the form, since 3.132.0 ("Escriba un número de teléfono ...").

**The choice is on the registration**, `text_channel` (schema 18): `sms`,
`whatsapp` or `''` for neither, kept only with a number Twilio can use and
only when the form offered it (`clean_channel()`). A waitlist join carries it. The old
3.110.0 tick, `text_opt_in`, is kept on every row it was set on and sends
nothing: it promised nothing about frequency, rates or STOP. Whether those
people are asked again is Mark's decision; the panel counts them.

**WhatsApp is offered before it can send.** Outside a conversation the person
opened, WhatsApp takes only a Meta-approved template, so there is no
free-text fallback: `whatsapp_on()` wants the sender and all four template
SIDs (`sfaf_event_reminder` and `sfaf_event_update`, English and Spanish).
Until then a person who chose WhatsApp gets email only, and Text
registrants says so. The confirmation's own two templates
(`sfaf_event_confirmation`, 3.134.0) are a separate gate,
`whatsapp_confirm_on()`: without both, WhatsApp confirmations stay off while
the reminder and the update still go.

**Every text is the carrier campaign's shape (3.134.0)**: it starts "SFAF:"
and ends "Reply STOP to opt out.", in Spanish "Responda STOP para
cancelar.", which `SFAF_Texts::sms()` adds to the template's words, each only
when the words do not already have it. So the reminder's words are
"Reminder: ..." and the update's "Update about ...": the "from SFAF" they
carried before became the prefix. The automatic answer to a reply by text goes
through it too; STOP and HELP by text are answered by the Messaging Service,
and nothing on WhatsApp changes.

**The reminder's cancel link (3.131.0)** is the person's own, the one their
confirmation email carries: `SFAF_Reminders::cancel_url()` of the
registration's token (`cancel_link()`). It is the reminder template's {{5}},
and a text's "Can't make it? Cancel here:" line, in Mark's words in both
languages; the Spanish is "¿No puede asistir? Cancele aquí:", in usted like
the rest of the calendar's Spanish (3.132.0). A registration with no
token has no link: the text drops the line, and {{5}} falls back to the
event page, because a template refuses an empty variable.

**The confirmation (3.134.0)**, `send_confirmation()`: right after a
registration that chose Text or WhatsApp (`SFAF_RSVP::route_submission()`),
and when a waitlist place is confirmed (`SFAF_Waitlist::admit()`), never on
joining the waitlist. Beside the confirmation email, under the same site
switch (`confirmations_enabled()`) and the event's, and without needing an
email address. Mark's words; the WhatsApp template's six blanks are the
event, the date with its weekday (`sfaf_ap_date( 'full' )`), the start time,
the place, the event page and the person's own cancel link, with the
reminder's fallbacks (`facts()`), {{6}} the event page without a token.

**What is sent**: the morning-of reminder, inside
`SFAF_Reminders::send_for_event()` after the emails and before the event is
marked done, claimed in the reminder ledger under `text|` and the number, so
no second run sends it again; and **Text registrants**, a typed line of up to
600 characters (`MAX_MESSAGE`, 300 until 3.135.0: WhatsApp's limit, and a
text goes as more pieces), logged in `_uc_registrant_text_log`. One message
per number, confirmed registrations only, in the person's form language, else
the event's.

**The count under Text registrants' box (3.135.0)** says the characters of
600 and, when anybody it texts chose Text, about how many pieces the whole
text goes as, from `sms_wrap()`, the words around the message as `sms()`
sends them, once per language of those texted, the larger. `pieces()` is the
arithmetic, and `initTextCount()` in portal.js does the same: 160 GSM
characters to one piece and 153 each past that; one character outside the GSM
alphabet (á, í, ó, ú or an emoji; é and ñ are inside it) makes it 70 and 67,
counted in UTF-16 units. No mbstring: WordPress does not require it. With
WhatsApp on, **What can I send by WhatsApp?** under the count opens Mark's
list of what WhatsApp takes and what it treats as promotional.

**Replies and STOP** come to the REST route `sfaf-calendar/v1/twilio/incoming`,
refused unless Twilio's signature checks with the Auth Token, against both the
address the panel gives and the one the request arrived at. A stop word
(Twilio's, and PARAR) puts the number in `uc_text_stops`, one row a number on
either channel, which `reach()` consults before every send; START, UNSTOP or
YES takes it out. On WhatsApp both are confirmed by us; on a text, Twilio's
Messaging Service confirms them itself, so we add nothing. HELP, INFO or
AYUDA is the same: answered by us on WhatsApp, by the Messaging Service's own
HELP reply on a text. Anything else is a reply (below), and gets Mark's line,
"Thanks, your message has been passed to the event organizer.", at most once a
day per number, so two automatic responders cannot talk forever.

**Replies (3.144.0), `SFAF_Text_Inbox`.** Every message in and out is a row of
`uc_text_messages` (schema 20): each confirmation, reminder, Text registrants
message and answer when Twilio accepts it, with its kind, body and sender, and
each reply when it arrives. STOP, START and HELP are never rows. **Twilio does
not say what a reply answers, so a reply belongs to the last message sent to
its number, from any event**; that message gives it its event, its
registration and who is told. A reply to a Text registrants message or to an
answer from the RSVP page goes to the staff member who sent it, while their
account has an address; a reply to a confirmation or a reminder goes to the
event's Replies go to (`SFAF_Reminders::reply_to_for()`, the event's own, then
its creator's, then the site's); a number nothing was ever sent to belongs to
its latest registration's event, and a stranger to the site default with no
event. **The alert is by email (`SFAF_Email::send()`, so Postmark). The first
reply from a number is emailed in the webhook's own request** (3.144.1), as an
RSVP's emails are, and opens a five-minute window for that number; replies
inside it wait for **one follow-up email**, "2 more replies from ...", when it
closes. **The window is the autoloaded option `sfaf_text_reply_windows`,
number => when it closes, and every request checks it on `wp_loaded`**, so
the follow-up goes on the first request of any kind after five minutes (a
visitor, the embed's cron nudge, the webhook, EasyCron) rather than waiting
for the 15-minute scheduled run; `sfaf_text_reply_alert` at the same moment is
the backstop, cleared when the window closes, because WordPress refuses a
second single event of a hook within ten minutes and a leftover one would stop
the next window scheduling its own. Every send claims the waiting replies from
that number with a stamp of its own first, so two requests cannot send one
twice; a reply arriving after its window closed but before anything closed it
sends the waiting ones in their own follow-up first, then itself at once. Each
email names the person from their registration and gives the number, every
message and a link to the RSVP page opened at Replies.

**New replies are per person** (3.144.1). The user meta `_uc_replies_seen`
holds event id => the last reply that person has seen; anything above it is
new to them. The count shows as a red badge on the sidebar's Events and beside
the RSVP count in the Events list's editable rows (`events_table()`, so My
events and All events), over the events `user_can_edit_event()` gives them
and no others. Opening the event's RSVP page moves only that person's mark,
before the sidebar is drawn so the page's own count is already the smaller
one (the count's per-request list is dropped when it moves); Replies opens by
itself and marks those replies New.

**New replies (3.151.0).** **Mark as read** is a shortcut beside opening
the RSVP page, never a replacement for it (Mark's decision): per event and
**Mark all as read**, on the New replies tab only, each over events the gate
gives that person and no others. The RSVP page has none, because opening it
has already marked them; answering one marks nothing more. **New replies** is a tab on
Events with its count, drawn by its own renderer (`render_reply_events()`, as
Deleted is): every event with new replies the person can edit, past or
upcoming, newest reply first (`SFAF_Text_Inbox::unseen_last()`), each linked
to its Replies. The sidebar's red badge is **a link of its own to that tab**,
beside Events rather than inside it, because a link cannot hold a link; a row
(`.uc-nav-row`) places it over the item's right end. **A past event stops
counting 14 days after it ends** (`REPLIES_COUNT_DAYS`, from `_uc_end_date`,
else `_uc_event_date`; no date counts), and an event in the trash does not
count. `reply_events()` is the one list, so the sidebar, the rows, the tab
and its count cannot disagree. Its replies stay on its RSVP page, still New.

**The Replies section** on the RSVP page, for whoever may edit the event,
holds one thread a number, newest first, with a box to answer. Above each
reply is the message it answered (3.144.2), its `reply_to`, once however many
replies answer it, when that was a confirmation, a reminder or a Text
registrants message (`SFAF_Text_Inbox::answered()`); an answer from the RSVP
page is in the thread already. A text shows as it was sent; a WhatsApp
message shows the words of its text version, since the approved template's
words are held by Twilio and never stored here. An answer goes
the way the person last wrote: by text through the Messaging Service, with
"SFAF:" and the STOP line; by WhatsApp as typed while their last WhatsApp
message is under 24 hours old, and after that as the approved update
template, the only thing WhatsApp lets a business send outside that window.
Never to a stopped number, and only to a number that has replied about that
event: the route is not a way to text anybody.

**The Auth Token** is sealed with `SFAF_Mailchimp::seal()` before it reaches
`sfaf_credentials`, never put in a page, and taken out of every error Twilio
returns (`scrub()`).

Tested by `.claude/release-31300-test.php` (Twilio recorded, never reached,
including Twilio's own signature example) and the RSVP form in
`.claude/release-3110-live.php`; faults in `.claude/plant-31300.php`.
Replies: `.claude/release-31440-test.php` and `.claude/release-31440-live.php`,
faults in `.claude/plant-31440.php`.

### Where credentials live

Every platform credential is in the **`sfaf_credentials`** option, never in
`uc_settings`. `uc_settings` is rebuilt from an empty array on every settings
save: `sanitize_settings()` copies across only the keys it explicitly names, so
anything it forgets is silently dropped. That is what kept losing the Eventbrite
token, once across a plugin update, which is unworkable when three platforms are
in play.

`sfaf_credentials` is autoloaded and never rewritten wholesale: `set()` is a
read-modify-write of a single key. Adding a credential means adding it to
`SFAF_Credentials::keys()` with a type (`secret`, write-only and blank-means-
keep; `password`, the same but stored exactly as typed and read with `raw()`,
because `get()` trims and a password can end in a space; `url`; or `text`) and
reading it with `SFAF_Credentials::get()`.
`absorb()` runs at the top of `sanitize_settings()` and pulls credentials out of
the submission without adding them to the returned array. `migrate()` runs on
`init` and copies anything still in `uc_settings` across without overwriting, so
it is idempotent and self-healing.

Connection *state* is separate again: `sfaf_gfmp_token`,
`sfaf_eventbrite_status`, `sfaf_everyaction_status`. Those are disposable and are meant to be.

**Nothing in the plugin deletes credentials, and it must stay that way.** There
is no `uninstall.php` and no `register_uninstall_hook`. Deactivation only
flushes rewrites. The activation routine, which reruns after every update, only
creates the RSVP table, registers the post type, seeds sample data once and
flushes rewrites. It carries a comment saying it must never touch credentials.

Credentials must survive all three of: a settings save, installing a newer
version, and deactivate/reactivate. If they ever vanish again after that, the
cause is outside this plugin (a host-level option reset, a staging-to-production
database sync). Say so rather than patching here a second time.

### Inert panels that are not dead code

The **Galaxy Digital** and **Webhooks** settings panels save their settings and
store their credentials properly, and **nothing calls those APIs**. There is no
Galaxy request anywhere in the plugin; the "Sync Now" button raises a JavaScript
alert. Similarly `gofundme_auto_import` is a stored setting that is wired to
nothing (the unattended fetch is `auto_fetch_enabled`, which is a different
setting and is wired). EveryAction's own Auto-Import, by contrast, is wired: it
holds that source back from the scheduled run (3.101.0). These are kept on purpose rather than removed, in the
same spirit as the satellite feed. Do not report them as working, and do not
delete them assuming they are.

### No author on a public event page, and the theme's byline (3.106.1)

**An event's `post_author` is the staff account that made it in caladmin, and
on this site a login can be an email address.** The theme on resources.sfaf.org
(`wp-content/themes/sfaf`, not in this repository) printed it under every event
it listed, linked to `/collections/author/{login}`. `SFAF_Bylines` keeps the
author off every public surface an event reaches:

| Where | What happens |
|---|---|
| The theme's byline | Taken out of the page, inside an event's `<article>` only |
| An author archive | A user with a calendar role (administrators included) redirects to the calendar home, else the events archive; anybody else's archive is untouched |
| oEmbed | An event's answer has no `author_name` or `author_url` |
| Feeds and templates | An event's author, through `the_author`, is the site's name |
| The public REST API | Calendar users are not listed by `/wp/v2/users`, nor fetched by id, to a visitor who is not signed in |

- **The redirect runs at priority 1 on `template_redirect`**, before WordPress's
  canonical redirect at 10, which would otherwise turn `?author=55` into the
  address with the login in it.
- **Signed-in requests are untouched**, because the block editor's author list
  is a REST call an Editor makes, and an Editor cannot `list_users`.
- **The structured data never carried an author**: the plugin's Event JSON-LD
  names the organizer taxonomy, `uc_event` does not support `author` so its REST
  objects have no author field, and Yoast's graph on an event page has no
  Person. The events feed redirects to the archive on the live site.

> **THE BYLINE IS REMOVED BY MARKUP, AND THAT IS A KNOWN WEAKNESS.** The theme
> offers no filter for it, so `SFAF_Bylines::strip()` buffers every front-end
> page and edits the HTML, inside any `<article>` carrying `type-uc_event`:
> first the theme's footer, `<div class="sfaf-entry-athors">`; then any
> `<ul class="sfaf-authors-list">`; then any link to one of this site's author
> archives, with its text. **A theme update that renames those classes or stops
> using `post_class()` on the article brings the byline back without an error.**
> The third pattern still catches the link while the article class holds. The
> check is `php .claude/byline-live.php --live` against the site, after a
> LiteSpeed purge. Other posts in a date archive or a search keep their bylines.
>
> **The rule above the byline stays.** On a listing it is the only line between
> one event and the next; taking it with the byline ran the events together,
> which the Chrome measurement showed and the first version of the strip did.

**The real name and login are never committed.** The two captured pages in
`.claude/fixtures/bylines/` carry a stand-in, "Pat Example", and
`people.local.json`, which the live check reads, is ignored by git. The public
mirror of this repository is where that would otherwise go.

**AND THE BUILD REFUSES THEM (3.106.2).** `.claude/login-check.php` reads every
tracked file for each string under `names`, `logins` and `accounts` in
`people.local.json`, and `build-zip.sh` runs it before anything is built. The
strings live only in that ignored file, because a check that carried them would
publish them; **without the file the check refuses rather than passes**, so a
build on another machine fails until somebody creates it. `accounts` is the
Windows account folder, which every absolute `file:///` path spells out: the
browser captures took it from `wp-kit.php`'s `plugin_dir_url()`, which now
returns `../`, relative to the pages it writes, and the EveryAction harness and
two scripts that wrote it by hand compute their root instead.

---

## 4. Email

### Delivery is not this plugin's problem, and must not become one

The site has the **ActiveCampaign Postmark** plugin active, which overrides
`wp_mail()` and hands the message to Postmark. A WordPress password reset
already arrives cleanly by that path.

So every message here calls `wp_mail()` and stops. No SMTP settings, no
transport, no library, no second delivery mechanism to keep in step with the
first. If delivery ever moves, it moves underneath `class-sfaf-email.php`
without a line changing in it.

**From address:** currently `websites@sfaf.org`, as
`SFAF_Email::DEFAULT_FROM_EMAIL`. `events@calendar.sfaf.org` is **pending DNS**.
It is a *setting with a default* rather than a constant used directly, precisely
so that when the mailbox exists somebody types it into Settings and nothing is
deployed.

Reply-To is per event: the event's address, or the person who created it, or the
site default. The registration alert is the one exception and replies to the
person who just registered, because that is who a staff member pressing reply
means to write to.

**The one caveat that cannot be resolved from here.** Every message is built
twice, HTML and plain text. WordPress has exactly one supported way to attach
the text alternative: set `$phpmailer->AltBody` on `phpmailer_init`. That works
with core's mailer and with any SMTP plugin routing through PHPMailer. It
**cannot** work with a plugin that replaces `wp_mail()` outright and posts to an
HTTP API, because PHPMailer is never constructed and the action never fires.
Postmark is the second kind. The hook is attached anyway because it is correct
wherever PHPMailer is involved, and whether a `text/plain` part actually arrives
is visible in a delivered message and nowhere else.

### Every time in a message carries the zone (3.99.0)

**"12–2 pm PT".** A page is read on the calendar it belongs to; a message is
read wherever the reader is, sometimes days later. `sfaf_ap_time_range()` takes
a `'zone'` style, `sfaf_ap_time_zone()` gives the GENERIC AP name (PT all year,
because "PDT" is wrong for a December event mailed in August), and
`sfaf_ap_zoned()` adds it to a phrase already formatted, which is what the
change email has for the time an event WAS. A zone PHP can only give as an
offset gives nothing rather than "+05".

**Every mail builder asks for it, and nothing else does.** The event page, the
cards and the calendar file are unchanged. `.claude/email-zone-test.php` reads
every call to the range formatter with the tokenizer: a function that builds
mail must pass the style and one that does not must not. `{event_time_range}`
in a manager's own template carries it; `{event_time}` and `{event_end_time}`
are single times and do not.

### Admin alerts get one Asana copy each (3.112.1)

**Six messages go to calendar admins**: Event requested (`SFAF_Request`),
Event submitted (`SFAF_Submit`), Picture uploaded (`SFAF_Media`), Events with no
organizer and its all-clear (`SFAF_Orphans`), Scheduled tasks failing and
working again (`SFAF_Cron`, plain text through `wp_mail()`), and from 3.141.0
Published with no picture (`SFAF_No_Picture`, below). Each sends **one**
copy to the Asana address on Settings, after its own recipients, through the
same sender, so each becomes one Asana task. `SFAF_Asana` holds the address
(default `x+1219554950091179@mail.asana.com`), one tick per message and the
sanitiser.

- **A separate send, never a Cc or Bcc.** A Cc shows Asana to every admin and
  threads a reply-all into the task; one added in `SFAF_Email::send()` would be
  added once per recipient, because every caller sends one message per address.
  So `SFAF_Email::send()` knows nothing of it.
- **The alert list's version** for the two form notices (the editor link), the
  picture's attachment kept, and a copy only after a picture notice actually
  went, so a retry does not make a second task. An address already among the
  normal recipients gets its one message, not two.
- **Every key is written on every save.** The form posts a marker, so an
  unticked box is off; a save that did not come from the form keeps what is
  stored, and the defaults where nothing is. An empty address sends none.

### Published with no picture (3.141.0)

**When an event moves to Published and nothing would draw a picture for it,
the calendar admins get one email and Asana one copy** (`SFAF_No_Picture`,
Asana key `nopicture`). "Nothing" is `sfaf_event_image_url()` answering empty:
not its own picture, not its platform's, not its series'. **A series picture
counts**, so an event with none of its own in a series that has one sends
nothing.

- **Only the move to Published** (`transition_post_status`, new `publish`, old
  anything else), so a draft, a pending event or a save of a published event
  sends nothing. Scheduled events send when they go live.
- **Decided at shutdown, not at the move.** The editor publishes first and
  writes the picture after, so the move is noted and the question asked once
  the request has written everything.
- **One email per series, however many dates.** The series term is marked
  (`_sfaf_nopic_told`), so its later dates send nothing; an event in no series
  is its own email and is marked the same way. Nothing un-marks either.
- **It names** the event or series, its date or how many dates, who added it
  (`SFAF_Access::creator()`), and links to its caladmin screen.
- **To `SFAF_Portal::admin_recipients()`**, the orphan alert's list.

### Icons in email are rasters, and never a platform mark

Every icon on the website is an inline SVG from `sfaf_icon()`, and an inline SVG
does not render in Gmail, Outlook or Yahoo. Where a message needs one, it is a
PNG rasterised from **the same path data** by `.claude/build-email-icons.js`, at
2x for a retina screen, in a baked foreground colour because an email has no
`currentColor` to inherit. A second hand-drawn glyph for mail would drift from
the one on the site, which is the two-renderers fault this project has paid for
before.

**Platform logos are never used.** The confirmation's two Add to calendar
buttons say Google and Apple or Outlook, and the obvious icons are each vendor's
mark. Those are registered trademarks with published brand terms, SFAF is a
nonprofit with a brand guide of its own, and nothing here has been cleared to
reproduce them. One generic calendar glyph on both says the same thing. The
email render test enforces it as a **whitelist** of the image files this plugin
ships, so a vendor mark added later is caught by default.

**Nothing in a message may depend on an image loading.** Many clients block
pictures by default. The banner carries real alt text; button glyphs carry
`alt=""` and are decorative, with `width` and `height` as attributes so a
blocked one reserves its exact box and a pair of buttons stays the same height
either way. The test checks this by **stripping the images and reading again**,
not by reasoning about alt text.

**The confirmation is the ONLY route to the calendar file on an event that takes
registrations** (3.64.0). `sfaf_add_to_calendar()` returns nothing when
`sfaf_event_takes_rsvps()` is true, so the button is off the event page. It sat
directly under the RSVP button, and two things to press with no order between
them is a control somebody presses believing it is how you sign up, coming away
with a calendar entry and no place held. No wording fixes that; two buttons is
the problem.

The removal is only safe because the other route already existed and already
runs at the better moment, when the place is actually held.
`.claude/addcal-rsvp-test.php` therefore checks that the confirmation still
carries both destinations, so taking them out of the email fails the build
rather than leaving an event with no calendar file at all.

**On an event that takes no registrations the button is unchanged**, because
then it is the only thing there is. `_uc_show_calendar` still records what the
manager wants for that case: the editor's tick is greyed while registration is
on, with a line saying where the link goes instead, and **`save_event_from_post()`
skips the field on its own test rather than trusting the disabled attribute**.
A disabled input posts nothing, so reading it would silently write "off" over a
setting nobody touched.

**Add to calendar sits directly under RSVP in the Display card** (3.64.2), and
the order of `$feat` is the order on the screen. A control whose availability is
decided by another belongs beside it, so the pair can be watched working: the
tick greys the moment Accept RSVPs is ticked, without a save. What that cost is
worth recording, because it was a trade rather than an oversight: the card used
to follow the rough order these appear on the public event page, and that match
is gone. Nobody reads the card with the event page open beside it.

The greyed line **names the cause before the consequence**: "Because this event
takes RSVPs, the calendar link goes out with the registration confirmation
instead." It opened on the confirmation email until 3.64.2, which left an
organizer who is not in this calendar every day to connect a grey tick and a
sentence about mail on their own.

`sfaf_event_takes_rsvps()` is that question asked in one place. It was written
out longhand in three, and a fourth reading of it would have been the first
chance for two of them to disagree.

### Cancelling, and why it is meta rather than a post status

An event that is not happening still has to exist: somebody registered for it,
and the registration is the record that they did. Deleting it strands them, so
since 3.36.0 **deleting an event that has registrations is refused** and
cancelling is the operation that exists instead.

`SFAF_Cancellation` stores `_uc_cancelled`, `_uc_cancelled_visibility`
(`stay`|`hide`) and `_uc_cancelled_at` on the event, plus two pieces of prose
described below. **Not a post status**, and
the reason is the one `SFAF_Sources` already writes down in another context:
this plugin names `post_status => 'publish'` **by hand** in the shortcodes, the
embed payload, the REST feed, the .ics, the reminder query, the summary query
and the series listings. A new status is invisible to every one of those until
each is found and changed, and the failure mode of missing one is an event that
is cancelled everywhere except the place nobody checked. A meta flag inverts
that: nothing changes about which queries return the event, the two places that
must behave differently ask, and everywhere else keeps working. The organizer's
`stay`/`hide` choice needs a second field anyway, which settles it.

**TWO PIECES OF PROSE, AND THEY ARE TWO AUDIENCES (3.72.0).**

`_uc_cancelled_reason` is **public**. It renders on the event page under "This
event has been cancelled", for anybody who arrives at the address, and it is
carried in the email as well. It is written whether anybody is emailed or not.

`_uc_cancelled_message` is for **the people who registered and nobody else**. It
appears only in the cancellation email. On a calendar carrying HIV, substance use
and trans health programming, what an organizer wants to say to the twelve people
who set an evening aside is frequently not a sentence for a public page, and
before this there was one box and it was the public one.

**THE SECOND IS COLLECTED BY THE CONFIRMATION, NOT BY THE FORM**, and that is
what makes the state "I wrote a message to the registrants and then chose not to
tell them" impossible rather than merely unlikely. The box is on the far side of
the answer that sends it: pressing **Cancel and email them** opens a second step
of the same dialog, and **Cancel without telling them** never reaches it. The
handler asks `sfaf_should_notify()` again before storing anything, because a
POST is a request anybody can construct and a message stored on an event nobody
was emailed about would sit there until the next cancellation picked it up.

**BOTH ARE DELETED WHEN AN EVENT IS REINSTATED.** Each describes a cancellation
that is no longer in force, and leaving either behind means the next one inherits
a sentence somebody wrote about a different one. The public reason was outliving
its event before 3.72.0.

**THE VISIBILITY ANSWER CAN BE CHANGED WITHOUT RE-CANCELLING.**
`set_visibility()` writes the one key, refuses on an event that is not cancelled,
and cannot send. Before it existed the `stay`/`hide` question was asked once, at
the moment of cancelling, so somebody who left an event listed for the people who
registered and wanted it gone three weeks later had to reinstate it and cancel it
again, which runs back through the prompt that offers to email everybody.

> **IT IS NOT THE PRIVATE SETTING AND THE TWO ARE NOT INTERCHANGEABLE.** A
> private event is unlisted and reachable, deliberately, because the URL is the
> credential and somebody was given it. A cancelled event hidden from the
> calendar is unlisted and **still answering at its own address with the
> cancellation notice**, which is what somebody arriving from an old email or a
> printed flyer needs to see. An event can be both.

**AND IT SAYS SO ON EVERY SURFACE, NOT JUST ITS OWN PAGE (3.72.0).**
`SFAF_Cancellation::exclude()` only removes the ones somebody chose to hide, so
an event cancelled and left listed, which is the default and the recommended
answer, rendered exactly like a live one on the list card, the month grid and the
sidebar. All three carry the word **Cancelled** above the title.

> **THE WORD, NEVER THE COLOUR, AND HERE THAT IS MORE THAN THE USUAL RULE.** Six
> of this calendar's ten category hues are reds and oranges, so a red-tinted card
> is not reliably distinguishable from a card in the Red category sitting beside
> it. The colour is a second signal and could not be the only one even if the
> rule allowed it.
>
> **AND IT IS NOT THE CLOSURE TREATMENT.** A closure is a filled block on a day
> cell saying the office is shut, which is a fact about the day. This is one
> event being off while everything around it goes ahead.

What cancelling does:

| | |
|---|---|
| Public listing | The organizer chooses. **`stay`** (listed, marked cancelled) is the default: somebody who registered may come looking, and a vanished event tells them nothing. |
| Registrations | Kept, all of them. |
| New registrations | Refused at the write in `SFAF_RSVP`, and the button is not rendered. Both, because a form removed from a template is not a refusal. |
| Reminders | Neither the morning-of nor the two-hour summary. **Both queries ask for `publish` and today's date, and a cancelled event satisfies both**, so the exclusion is an explicit first line in each loop rather than something the query can express. |
| Refetch | `update_event()` refuses a cancelled event outright, so the source cannot move an event that is not happening. It could never clear the flag: `update_event()` writes an explicit field list and `post_status` is not on it. |

**Cancelling is for native events only** (3.38.0). An imported event is cancelled
where it lives: if a campaign or listing is called off at the source it leaves
this calendar through the unpublish-on-removal path, and telling the people who
signed up is that platform's job, because they registered there and this plugin
holds none of their addresses. 3.36.0 did offer it, with a warning that it would
not reach the source, and that warning was a reason to remove the control rather
than to caption it: what it produced was a half-cancellation that looks whole.
The control is refused at the render **and** at the write, since a form that is
not drawn is not a refusal.

Deleting a **series** with registered events offers to cancel them all instead,
and asks whether to email. Once cancelled, deleting is allowed: cancel, notify,
then delete.

**A SERIES WITH A WAITLIST IS OFFERED THE SAME (3.106.3).** The offer appears
whenever any of its events has somebody registered or somebody waiting with an
address (`SFAF_Announce::count_waitlisted()`), and states the two numbers apart.
Cancel and email sends the waitlist its own cancellation, one per person.
**Deleting stays refused only for registrations**: with nobody registered the
offer carries **Delete them anyway**, and with somebody registered a posted
delete is turned back whatever the form said. `.claude/series-waitlist-test.php`
runs the real route.

### Telling registrants, and the one-email guarantee

`SFAF_Announce` sends the two messages. **One person gets one email, whatever
they registered for**, and that is why it is a class rather than a loop at each
call site: changing a recurrence pattern can move twelve dates at once, and
somebody registered for six of them would get six near-identical emails from the
obvious implementation. A run gathers every affected event, resolves every
registrant across all of them, **groups by address**, and sends once.

**The audience is `status = 'confirmed'`, and the invariant is that three reads
agree on it.** `SFAF_Announce::registrants()`, `SFAF_Announce::has_registrations()`
and `SFAF_Reminders::recipients()` must ask the same question, because the
second is the **delete guard** as well as the change prompt's trigger: if they
part company, one direction refuses a deletion nobody would be told about and
the other allows one that strands people. Between 3.39.0 and 3.53.0 the clause
was `IN ('confirmed','subscribed')`, to catch somebody who had pressed Get
Reminders; 3.53.0 removed that status from the table, so the three agree at the
narrow end instead. Somebody who released their place is `cancelled` and is not
written to.

**THE WAITLIST IS TOLD OF A CANCELLATION, AND OF NOTHING ELSE (3.106.1).**
`SFAF_Announce::cancelled()` also reads `waitlisted()`, the event's waiting rows
(with any offered rows the 3.110.0 migration has not yet reached), and sends them **Event cancelled, waitlist**:
the event is off, the dates it was going to be, and the series' next three
published dates with a link to each, or none when there is no series or
nothing ahead. No cancel link, no donate line, and the public reason but not
the note to registrants, which was written for the people holding a place.
`waitlisted()` is read there and nowhere else, so the three reads above, the
delete guard, the prompt's count and every other message stay confirmed only.

- **One email per address still holds.** The waitlist rows are grouped with the
  registrants: somebody with a place at one cancelled date and waiting for
  another gets the registrants' message listing both; somebody only waiting
  gets the waitlist's, once, listing every date they were waiting for.
- **The next dates** are `SFAF_Notifications::next_in_series()`: published,
  public, not cancelled, not already begun, and none of the dates being
  cancelled, soonest first, from the first cancelled date's series.
- **The dialog asks whenever anybody would be written to (3.106.2)**: somebody
  registered, or somebody waiting with an address. The card stamps both numbers,
  `data-uc-cancel-count` (registrations, as before) and `data-uc-cancel-waiting`
  (`SFAF_Announce::count_waitlisted()`: distinct addresses on the waitlist, less
  anybody also registered, who is counted there), and the dialog says them
  apart: "Nobody is registered. 2 people are on the waitlist." Until 3.106.2 an
  event with people waiting and nobody confirmed never asked, so the waitlist
  was not told. **The delete guard and the three reads are untouched**: deleting
  an event with only a waitlist is still allowed.
- **The screen states the waitlist apart**: "N people were told. M people on the
  waitlist were told too." The first number is the registrations.
- **A waiting row is not changed by the cancellation**, as no registration is.
  Reinstating sends the waitlist nothing.

**Following a series is not in this audience and never was meant to be.** A
follower hears about new dates and nothing else. See "Following a series".

**Teams are not notified, and neither is the notification list.** They were
presumably part of the decision.

The two messages differ deliberately:

- **Cancelled** names the event, its date and time, says plainly it is
  cancelled, and carries **no cancel link**: there is no place to release, and
  offering one reads as though something were still required of them.
- **Changed** names **what moved, old value to new value**, for whichever of
  date, time or location changed. A registrant should not have to remember what
  it was before. It carries the full new details **and the cancel link**, since
  somebody who cannot make the new time should be able to release their place in
  one click.

**Only the date, the time, the location or venue, and the meeting link
trigger anything.** Those decide whether a person turns up. Description,
category, series, capacity, RSVP settings and image do not, and a notification
that goes out for those is one that gets filtered, taking the date change with
it. What is compared is the **formatted** value, so a change invisible to a
reader cannot produce an email.

**The meeting link is the fourth fact (3.140.0), as a fingerprint.**
`movable_facts()` holds a 16-character hash of `SFAF_Online::link()`, never the
link, because the link is a credential and the facts are stored in a group
member's `_uc_moved_from`. The change email says it in a word, Added, Removed or
Changed, and carries the new link only to a person the confirmation already
sends it to (`SFAF_Online::joining_html()` for the confirmation, the same two
gates); where only the reminder carries it, the email says the new link will be
sent with the reminder. The several-dates email says "Meeting link: changed"
and carries no link. The dialog compares the link field against the value it
was drawn with, not against anything stamped, so the editor page holds the link
only in its own field.

**The time is read as the server folds it (3.140.0).** Since 3.98.0 a time is
two selects, `start_time_h` and `start_time_m`, folded by
`sfaf_normalize_time_post()`. The dialog went on reading a field named
`start_time` that no longer existed, so from 3.98.0 to 3.139.0 every save on an
event with registrants asked, saying Time changed to "not set".
`portal.js` `timeNow()` folds the pair by the same rule.
`.claude/release-31400-live.php` saves with RSVP turned off and on and asserts
nothing is asked.

### Consent to send is one answer, given at the moment of saving

**Sending is a decision somebody makes, never a state a form is left in.** Until
3.42.0 it was a checkbox on the event form, ticked, among thirty other controls,
plus a second one on the cancel card. The reasoning was that somebody changing a
date is thinking about the date rather than about who needs telling, so the safe
default was that people are told. **That was the wrong way round**, because it
made the common outcome the irreversible one: the box was not noticed, mail went
to everybody registered, and nothing can recall it.

`sfaf_should_notify()` in `includes/sfaf-notify-consent.php` is the one answer,
asked by all three paths that can send manager-caused mail: the save, the cancel
and the series cancel. **Only `notify_choice=send` sends.** No value, an
unrecognised value, or a form posted with scripting off all mean silence.

> **The default direction of an irreversible action is not the convenient one.**
> Not sending leaves a manager able to send; sending cannot be taken back, and
> what it reaches is people being told, wrongly, that something changed. A
> ticked box fails open, so anything that posted to the save route mailed
> everybody. This fails closed.

**Asked only when there is something to ask about**: one of the four facts
actually changed AND somebody is registered for it. Otherwise the save goes
straight through. A click in the way of a save that cannot email anybody
teaches people to dismiss dialogs, which is how the next real question gets
dismissed too. In the bulk case it asks **once**, naming the total across every
affected date.

**Because it fails closed, the save says which of the two happened**, in the
same number the dialog asked about. A dialog can be mis-clicked or dismissed by
a browser nobody tested, and silence about silence is how somebody comes to
believe twelve people were told when they were not. Nothing is said when nothing
moved, because then there was never a question.

**The browser decides whether to ASK; the server decides what is SENT.** The
dialog compares formatted values against the ones the server stamped on the
form, which is `movable_diff()`'s own rule, so it needs a second copy of
`sfaf_ap_date()` and `sfaf_ap_time_range()` in `portal.js`. Those are held to
the PHP ones by `.claude/ap-format-crosscheck.php`, which slices the real
functions out of both files. What actually goes out is still decided after the
write, from the before-snapshot, so an answer of send on an event that did not
move sends nothing.

**None of this touches automatic mail.** Registration confirmations, the
morning-of reminder and the two-hour summary are the thing the person signed up
for, are not caused by an edit, and are never gated on an answer.

### The six message types

All six are **on** by default. `_uc_notify_off` records only what somebody has
switched off, so a default costs no writes and an event created before any of
this existed behaves like one created after.

**`confirmation` and `reminder` are always sent (3.113.1),**
`SFAF_Notifications::ALWAYS`. They go to the person who registered, so the card
lists them with no tick and an "Always sent" pill. `choosable()` is the other
four: `set_off()` stores only those, the save offers only those, and
`stored_on()` and `off_count()` ignore an "off" for either of the two stored
before 3.113.1. Such a value is left in the meta and dropped by the event's
next save of the card.

| Kind | To | When |
|---|---|---|
| `confirmation` | the person registering | immediately |
| `alert` | the event's notification list | one per registration, as it happens |
| `cancel_alert` | the event's notification list | one per cancellation, as it happens |
| `reminder` | everybody registered, list copied in | 6am on the day (midnight if the event starts earlier) |
| `day_before` | the notification list | 6am the day before; the number registered, never the names; nothing sent if nobody registered (3.102.0) |
| `summary` | the notification list | two hours before; nothing sent if nobody registered |
| `reinstated` | everybody registered | when a cancelled event is put back on, and only on an explicit yes |

**`kinds()` is a shared field list**, so adding a key to it is the whole of the
wiring: `on()` reads it, `set_off()` intersects against `choosable()`, which is
`kinds()` less `ALWAYS`, so the form saves it, `off_count()` counts it, and the caladmin card renders it
by iterating. That is how `cancel_alert` was added in 3.56.0 without a new
mechanism.

**`day_before` SAYS HOW MANY, NEVER WHO (3.102.0).** The summary two hours out
names everybody because it is the door list; a day ahead the need is a number to
order food or set out a room. Its button is per recipient like the summary's:
the scoped registrations list for anybody the event gate allows, the public
page for everybody else. Not sent and not marked done when nobody is
registered, so a registration later that day is still counted. Each send is
claimed in the ledger under `day_before|address`, a different key from the same
person's morning-of reminder on the same event.

> **`cancel_alert` IS NOT `cancelled`.** `cancelled` tells REGISTRANTS the EVENT
> is off. `cancel_alert` tells STAFF that one REGISTRANT has dropped out. The
> keys were deliberately not made near-identical words.

**`reinstated` IS NOT IN `kinds()` EITHER, AND FOR A DIFFERENT REASON FROM
THE SUBMISSION ONES (3.73.0).** `kinds()` is the set of per-event switches a
manager can turn off in advance. This one is not a standing preference: it is
a decision taken at the moment of putting an event back on, in the same
confirmation that asks about cancelling, and it defaults to NOT sending. A
switch that could pre-authorise it would be the opposite of the consent rule.

**IT LEADS ON THE EVENT BEING ON, WHICH IS WHY IT IS NOT `changed`.**
`changed` opens on what moved, and "the date moved" means nothing to somebody
who believes the thing is not happening. The reinstate message says it is
back, then says what the date is now if it moved, then says the registration
still holds. It carries a cancel link in both cases, because a registration
made for a Wednesday and reinstated onto a Thursday is a commitment nobody
re-made.

**AND IT CLOSES AN ORDERING THAT WAS TWO PATHS.** Reinstating and then
changing the date offered the ordinary save's change notice; changing the
date and then reinstating offered nothing, because reinstating had no prompt.
Reinstating always asks now. The first order is still two messages, and that
is correct rather than a leftover: two things happened and the person is told
about both. What is gone is the case where NEITHER was sent.

**THE SUBMISSION MESSAGES ARE NOT IN `kinds()`, AND THAT IS THE DISTINCTION THE
LIST IS FOR.** `kinds()` is the set of **per-event** switches a manager sees on
one event's notification card. The three messages about a submission are about
the workflow rather than about an event, they are decided per submission by
whoever is reviewing it, and there is no event card they could sensibly appear
on. They use the same builder, the same `SFAF_Email::send()` and the same
`wp_mail()`; what they do not do is join a list whose meaning is "which of these
does THIS event send".

| Message | To | Decided by |
|---|---|---|
| Somebody submitted an event | `SFAF_Submissions::alert_recipients()` | a setting, not a role |
| Your event has been published | the submitter, community submissions only | a tick on Approve, off by default |
| Your event was not published | the submitter, community submissions only | a tick on Reject, off by default |

**WHO IS TOLD A SUBMISSION ARRIVED IS A SETTING FROM 3.72.0.** It was every user
holding Admin on the calendar, so the audience was a consequence of who had been
given a role rather than a decision anybody took: giving somebody Admin so they
could fix one event signed them up to every submission from then on, and no
screen said so or could undo it. `alert_recipients()` reads a named list from
`uc_settings`, defaulting to `websites@sfaf.org`, and **falls back to the old
audience when the field is empty**. Emptying the box widens the audience rather
than silencing it, which is the safe direction for a message saying a stranger
has submitted an event to a public calendar.

**THE TWO OUTCOME NOTICES ARE COMMUNITY SUBMISSIONS ONLY**, checked in the sender
as well as on the control, because a control that is not drawn has never been a
permission in this codebase. A staff requester already has a confirmation saying
the team will look at it and can open caladmin to see what happened; somebody
outside SFAF has neither, and a message is the only thing that can tell them.
Both go to the **submitter alone**, never to the other addresses a community
submitter may have named: those were named as people who should receive the
RSVPs, which is a different request from "tell me what happened to what I sent".

> **THE REJECTION IS THE ONLY MESSAGE THIS PLUGIN SENDS THAT TELLS SOMEBODY NO**,
> and its tick is **unticked by default**, which is the opposite of the
> registrations tick beside it on the approval prompt. That one has a useful
> default because an organizer who does not receive their own registrations has a
> real problem. A message that goes out because nobody untangled a default is not
> a decision anybody took, and this one cannot be recalled.

**What `cancel_alert` discloses, and to whom.** The name and email address of
the person who cancelled, plus the resulting count, to the event's notification
list. That is the same information the registration `alert` already gives the
same list about the same person, which is what makes it consistent rather than a
new disclosure; it is written down here because the list is gated on nothing and
this is registrant data. It carries no button and no caladmin link, so unlike
`alert` and `summary` it is built once for the whole list.

**Its Reply-To is the event's, not the person's.** The registration alert replies
to the registrant because a staff member reading it may want to answer them.
Somebody who has just cancelled is not waiting for a reply, and putting their
address in Reply-To on a message to a whole list invites one they did not ask
for.

**The hook it listens to predates it by many releases.** `uc_rsvp_cancelled` has
been fired by `SFAF_Reminders::cancel_rsvp()` since the cancel link was built and
had **no subscriber at all** until 3.56.0. `cancel_rsvp()` clears the count cache
immediately before firing, so the count read in the listener is the
post-cancellation number; that ordering is load-bearing and is the same fault
"the request count cache goes stale on write" records.

**One legacy migration deliberately does not reach it.** The `_uc_notify_organizer`
migration in `sfaf-calendar.php` translates an old "don't email the organizer
about registrations" checkbox into `alert` being off. It does **not** also switch
off `cancel_alert`, because that checkbox was ticked when this message did not
exist and inferring an intention about it would be inventing one.

### The Notifications card is on Add event too (3.106.2)

The card holding who hears about an event (the creator, the recipient picker,
anyone else), the message ticks and the reply-to was drawn only on Edit event,
because `render_notify_box()` read the event's author and stored lists. On Add
event the person adding it is the creator and the lists start empty.
**Who gets these emails is one field (3.129.0)**, in place of the creator
tick, Choose people, "Anyone else" with its Add button and the status line.
`render_notify_recipients()` draws every chip as a ticked checkbox under the
name the save has always read (`notify_author`, `notify_users[]`,
`notify_teams[]`, `notify_emails[]`), and everybody not chosen as an unticked
box in an "Add people or teams" fold, so **nothing stored changes meaning** and
it works with no script. portal.js `initRecipients()` hides the fold and offers
those boxes as suggestions while somebody types; the typing box is
`notify_email_new`, appended by the save when it holds an address. A chosen
person who is no longer a calendar person is drawn as a chip, so the form
speaks for every id it holds (the `$offered` rule); the old picker dropped
them on the next save. **The emails are two groups, shown open**: Sent to
registrants (Confirmation and Morning-of reminder, always sent, no box) and
Sent to the people above (the four with boxes).

**Replies go to is a picker (3.129.0)**: the creator first, as the empty value,
which has always meant "whoever created the event" (from 3.141.0 the creator
record, `SFAF_Access::creator()`, never the person viewing or saving; a staff
request's requester counts, a community submitter does not, and
`SFAF_Reminders::reply_to_for()` resolves the same way); then calendar people; then
Someone else, with the address box beside it. A picked person's address is
stored, not their id, as `_uc_email_replyto` always held. A stored address that
is nobody on the list opens as Someone else with the box filled. What 3.117.0
fixed still holds: the fallback is never put in the box, where a save would
store it as the event's own. `initReplyTo()` makes the select searchable. **Its list is a popover in the top layer (3.139.0)**, placed against the box by script and flipped upward when there is more room above, because `.uc-card` clips what overflows it and the save bar is sticky over the window's foot; without popover support it is fixed at z-index 1000. Who gets these emails keeps its list in the card.
**The save needed nothing new**: every field
carries its own marker and `save_event_from_post()` inserts the post before it
saves them. `.claude/notifications-card-test.php` renders both screens and
compares the card's fields, and saves a new event with chosen recipients and
ticks.

### Registrations taken elsewhere send nothing (3.111.0)

**An event with Register on another site chosen, and an imported event, which
registers at its source, sends none of the notification kinds.**
`SFAF_Notifications::on()` answers no for both before it reads the event's own
switches, and every sender asks it: the confirmation, the alert, the
cancellation alert, the day-before count, the morning-of reminder and the
two-hour summary. `stored_on()` is the switch alone, and is what the ticks are
drawn from, so nothing is rewritten.

**The Notifications card says so.** While Register on another site is chosen
it is one line, "Registrations are taken on another site, so no registration
emails are sent," and the recipient picker, the message ticks and the Reply-to
are hidden but still post what they hold, so switching back restores them as
they were. portal.js swaps the two as the choice changes. An imported event's
card is the line alone; it never had those fields.

### The notification list, and why two messages ask different questions

The list is gated on **nothing**. It holds calendar contributors, people reached
through a team, and typed addresses that are not accounts at all.

So the `alert` and the `summary` are both built **per recipient**, because both
carry a link into a gated screen:

- `alert` links to `/caladmin/rsvps`, gated on `can_view_all`.
- `summary` links to `/caladmin/events/edit/N`, gated on `can_edit_event`, which
  is `can_view_all` **or** being the event's author.

Testing the summary against `can_view_all` would leak nothing and still take the
link away from the contributor whose own event starts in two hours, the person
most likely to want it. Anybody without the capability gets the public event
page instead.

**The capability is asked of the resolved user record, never of the address.** A
team is resolved to people and each person is checked individually, because a
team is a set of names and not a permission. A free-text address is never
offered the link even when it happens to match somebody's account, because it is
a string typed in a box rather than that person.

There are only ever two versions of each message, so a list of thirty people
costs two builds.

### Digests, and the Preferences screen (3.102.0)

**A person's own list of events, by email.** Preferences in caladmin, last in
the navigation for everybody with calendar access, holds one choice: **none**
(the default), **daily** (6 am, that day's events) or **weekly** (Mondays at
6 am, Monday to Sunday), plus three optional tick lists, **venues**, **series**
and **organizers**. Nothing ticked in a group does not narrow; groups that have
something ticked must all match. `SFAF_Digest` is the class.

**STORED PER USER, NEVER PER EVENT**, in the user meta `_uc_digest`. **Nobody
sets anybody else's**, and that is a property of the code rather than the form:
the save takes no user id and writes the signed-in person's. An admin sees each
person's choice as one read-only line on Users & Teams.

**THE EVENT GATE DECIDES WHAT IS LISTED**, the same one every route asks (§5):
an admin or editor gets every published event in the window, a contributor
their own and their teams'. Cancelled events are left out, as from every other
scheduled message. **The link to an event's registrations is asked of the gate
again, per event, inside the builder**, so a list assembled any other way still
cannot carry a link to a screen that would refuse the reader. A person with no
calendar access gets no digest at all, even for events they organize, because
the gate answers yes for an organizer whether or not they can still sign in.

**NO NAMES.** Each row is the title, date, time with its zone, place, the
registration count (or where an imported event registers), and the link. **An
empty digest is not sent.** It is built with `SFAF_Email` like every other
message: tables, a plain-text part, one yellow button (Open your events).

**SENT ONCE PER PERIOD.** The ledger row is keyed `digest|period|user` on event
0; the claim comes before the send, so a second run fails it. A per-user marker,
`_uc_digest_done`, says the period has been looked at, sent or empty, so a quiet
day is not rebuilt every fifteen minutes. Filters can only narrow what the gate
allows; they never widen it.

### The public series page's past dates (3.121.0)

"Previously in this series" is `SFAF_Series::events()` asked for `'past'`, every
one, the last ten reversed: the ten newest, newest first. It was the first 200
dates less the first 100 upcoming, so a series with more than 100 upcoming
dates listed upcoming ones as past. "Upcoming dates" is unchanged, the first
100. `.claude/release-31210-test.php` renders the template with 120 upcoming
dates.

### An ended event takes no registrations (3.134.0)

**`sfaf_event_has_ended()` is the one rule**: past the event's end time, or its
start time when it has none, or the end of its day when it has no time at all;
an end at or before the start on a one-day event runs past midnight, and a
source's `_uc_end_date` moves the end to that day. An event with no date has
not ended.

**The event page asks it once, at the top of the loop.** Ended, the sidebar's
RSVP block is `sfaf_event_ended_block()`: "This event has ended." ("Este evento
ya terminó.", both on a Spanish event's page) and the series' upcoming dates,
`sfaf_event_upcoming_dates()`: the public ones "Upcoming in this series" lists,
without this event or any that have ended too, each with its weekday
(`sfaf_ap_date( 'full' )`) and time, a link to its page in the same tab. No
form, no Register or source button, no Add to Calendar, and no separate
"Upcoming in this series" box, so the dates are not listed twice. The block's
style travels with it in `<style id="uc-ended-css">`, as the preview band's
does, because calendar.css is the embed's stylesheet too. **Cards, the embed and
the series page are not changed.**

**`SFAF_RSVP::submit()` refuses an ended event** with `e_ended`, after the
cancelled check and before anything is written, whatever the form sends: a
page left open from before the end still posts.

`.claude/release-31340-test.php` D and E, `.claude/release-31340-live.php` I.

### A Spanish event's page reads its labels in both languages (3.120.0)

**When an event's language is Spanish (its own or its series'), the event page's
own labels read "English / Español"**: "Cost / Costo", "Getting there / Cómo
llegar", the RSVP button, Add to Calendar, Share, Follow this series, the FAQ
and series headings, the cancelled banner, All Events and the rest.
`sfaf_page_words()` holds the pairs, apart from the email labels in
`SFAF_Messages` (whose list `EMAILS.md` reviews); `sfaf_page_label( $post_id,
$key )` answers. English events are unchanged. **What the organizer typed
prints as typed, and the dates and times are as they were.**

**Only on the event page.** The template names its event with
`sfaf_bilingual_page( get_the_ID() )` and clears it with `0` at the end, and
`sfaf_page_label()` gives both languages only for that event. A card, the
embed or an email drawing the same helpers (the series link, the RSVP button)
says English as before, which is why the embed is unchanged.

**The place is named once (3.120.0).** The sidebar's place line names it; the
map link under it and the address under Getting there show the address alone
(`sfaf_event_address_line()`: the venue's address, or the typed line), while
both still search the map for the name and the address. **The community form's
registration address is no longer a second "Register for this event" link**:
it has been the event's External RSVP since 3.111.0, which the Register button
already uses; `sfaf_event_rsvp_url()` has no caller left.

### Register on another site (3.110.1)

**The RSVP card asks first** (3.113.3, one control with No RSVP and RSVP Here;
"Take registrations here" or "Register on another site" until then): External
RSVP is another site, with a link.
The series screen has the same three choices (3.115.0, from the one renderer,
`render_rsvp_choice()` with the `series_` prefix) and the link, as the choice its
new events start on (`SFAF_Register_Elsewhere::series_choice()`, read by
`choice()` and by Add event's script when the series dropdown changes) and the
link its events follow until they set their own (`_uc_reg_mode`, `_uc_reg_url`;
`_sfaf_series_reg_mode`, `_sfaf_series_reg_url`).

**THE SERIES STORES `here` FROM 3.115.0.** Until then only `elsewhere` was stored
and "Take registrations here" deleted the key, so nothing stored and "here" read
the same, and a new event in such a series started on No RSVP whatever the
screen said. Now `here` and `elsewhere` are stored and nothing stored is No RSVP,
which is what every series' new events were already starting on, so no series'
behaviour changed on updating. `series_mode()`, the fallback an event's own
`mode()` reads, still answers `elsewhere` or `here` (not elsewhere).

**BEHIND THE SERIES ACCESS GATE (3.115.0).** An event that makes no choice of its
own follows its series' link, so changing it changes events. Only somebody who
passes `can_manage_series_events()` (has every event in the series) sees the
control and has it saved, as with Team and access; anybody else sees the choice
as text.

- **On another site, nothing about registering here applies.**
  `SFAF_Register_Elsewhere::is_on()` makes `sfaf_event_takes_rsvps()`,
  `SFAF_Agreement::is_on()` and `SFAF_Waitlist::applies()` answer no, and
  `SFAF_RSVP::submit()` refuses. The event page's Register button opens the
  link in a new tab (`sfaf_action_button()` with `external`, so the rel and the
  hidden "(opens in a new tab)" come with it).
- **Hidden, ignored, kept.** Accept RSVPs, Email required, Capacity, Questions
  and the agreement are hidden in the editor and ignored on save:
  `save_rsvp_settings_from_post()` returns at its top while the event registers
  elsewhere, which covers the editor and the RSVP list's settings form alike,
  and the agreement's save is skipped. Their stored values wait, so switching
  back finds them as they were. The choice is saved first, so a switch back in
  the same save takes the settings the form posted.
- **Another site with no link anywhere is no choice**: the save keeps
  registrations here.
- **The RSVP list** says "Registrations are taken on another site" with the
  link, in place of the settings panel. Anybody who registered here before the
  switch is still listed under it; with nobody, that line is the page.
- **An imported event is not this.** One whose source takes its registrations
  keeps SFAF_Sources' "Register on [platform]" and never shows the choice.
- `.claude/register-elsewhere-test.php` runs it; plant C.2 saves the settings
  while another site is chosen.

### Registering without an email (3.102.0)

**The email field stays required, and a tick box under it is the only way past
it**: "I do not use email, or prefer not to share it." Ticking it clears and
disables the field and says "You will not get a confirmation, a reminder, or
notice of changes." The row is saved with an **empty** `email`, never whatever
was left in the field. Under the field on every form: "We use your email only
for this event: your confirmation, a reminder, and any changes. It is never
shared or added to a list."

**NOT FOR JOINING ONLINE.** The meeting link is sent by email and nowhere else,
so the box is not offered on an online event or a hybrid one with Online
chosen, and "Joining online needs an email address for the meeting link." takes
its place. `SFAF_RSVP::submit()` refuses the same case, because a form is not a
refusal.

**WHAT CHANGES FOR THEM, AND NOTHING ELSE DOES.** No confirmation, no reminder,
no change or cancellation notice (`SFAF_Announce` already skipped any row
without a valid address). The alert still goes to the list, with no Email line.
Counts include them. The registrations list and the staff summary show the name
with a dash or "No email". **No opt-in is recorded** without an address, and
the duplicate check is skipped: two people with no email are two people.

**THE LEDGER KEY IS THE ROW, NOT AN ADDRESS.** `SFAF_Reminders::recipient_key()`
is the address when there is one and `rsvp:ID` when there is not, so two
emailless registrants cannot collide on the unique key and nothing is invented
that looks like an address. The reminder pass claims a row for each and records
`no_address` instead of sending, so the event's reminder log says who it could
not reach.

**STAFF RELEASE SUCH A PLACE BY ROW (3.105.0).** The only way for a registrant
to cancel is the token link in an email, and these people get none, and
`cancel_rsvp()` refuses an empty address rather than release every emailless
place on the event at once. **Remove** on the registrations list releases one
row by its id, so it works for them. See "Removing a registration", below.

**AN EVENT CAN TAKE THE BOX AWAY (3.106.0).** "Email required to register" is a
tick in the editor's RSVP settings, `_uc_email_required`, off by default. On,
the form does not offer the box and `submit()` refuses a registration with no
address: "This event needs an email address to register." **One rule,
`sfaf_email_required( $event_id, $format )`, and both the form and the server
ask it:**

| Event | Email required |
|---|---|
| online | always; the tick is drawn on and locked |
| hybrid, joining online | always |
| hybrid, in person | follows the tick |
| in person | follows the tick |

The button carries `data-uc-email-required` for the form. The key travels with
a repeating event and through the group copy, as every RSVP setting does.

**AN EVENT CAN ASK FOR A LAST NAME (3.149.0).** "Last name required", beside
Email required on Add event and Edit event, `_uc_last_required`, off by
default. On, the form's label reads "Last Name *" ("Apellido *") and neither
the form nor `submit()` takes a registration without one: "Please fill in your
last name. An initial is enough." in the form's language. **Any one letter
counts**; only spaces do not. One rule, `sfaf_last_name_required()`. The button
carries `data-uc-last-required="1"` **only when ticked**, so every other event's
button, and every embed answer, is what it was. The key travels with the other
RSVP settings. Add attendee asks for a last name whatever the tick says.

### Removing a registration (3.105.0)

**Remove on each confirmed row of the caladmin registrations list**, behind a
confirmation naming the person. `SFAF_Reminders::remove_rsvp( $rsvp_id, $by )`
moves that one row to `cancelled` with `cancelled_at`, exactly as the cancel
link does, and both then end in `released()`: the count cache is cleared and
`uc_rsvp_cancelled` fires, so the cancel alert goes to the notification list
as for a self-cancel. **The reminder ledger is not touched**, which is also what a
self-cancel does: the reminder pass selects on `confirmed`.

- **By row, never by address.** That is what makes it work without an email,
  and it releases one place even when several rows share an address.
- **Who is on the row; when is `cancelled_at`.** `removed_by` (schema 9) holds
  the user id and is 0 for every registrant who used their own link, which is
  every row before 3.105.0, so the default needed no migration. The list shows
  "Removed by", the name, and the time under the status.
- **The row id rides the hook.** `uc_rsvp_cancelled` carries it as a third
  argument and `send_cancel_alert()` names that row's person. By address it
  named the newest row at that address, and every emailless row shares ''.
- **The event gate, asked of the event the ROW belongs to**, read from the row
  and never from the form, at the route (`POST:remove_rsvp`) and at the render,
  per event on the list across every event. A row whose event is gone has no
  gate to pass and cannot be removed.
- **Nothing reinstates a removed row**, which is why the confirmation says so.

### Every registrant message is one catalogue, in two languages (3.106.0)

`SFAF_Messages` holds the words of every message a registrant receives, and the
two pages they land on: the messages, their variants, the shipped text in
English and Spanish, the fixed labels around that text, and the overrides saved
on the **Email Templates** screen. **The builders take their words from here and
nowhere else**, and the screen and `EMAILS.md` render through
`SFAF_Messages::render_sample()`, which calls the same builders with a sample
event. So what the screen shows is what goes out, and a render test
(`.claude/email-messages-test.php`) walks every message, variant and language
for an unresolved token or an em dash.

| Message | Variants | Who, and when |
|---|---|---|
| Confirmation | in person; online, with link; online, link to come | on registering |
| Waitlist confirmation | one | on joining the waitlist; the position, no calendar file |
| Event cancelled, waitlist | with dates; without dates | the event they were waiting for cancelled; the series' next three dates when there are any (3.106.1) |
| Morning-of reminder | the confirmation's three | the morning of the event |
| Event cancelled | one date; several dates | the event, or several of a person's dates, cancelled |
| Event changed | one date; several dates | a date, time or place changed |
| Event back on | same date; new date; several dates | a cancelled event reinstated |
| Follow a series: confirm | one | the double opt-in for following |
| Donate line | one | the one line in the confirmation and the reminder (§2) |
| Cancel your place page | asking; released; leaving the waitlist; left; nothing to cancel | the cancel link's page |
| Email registrants | one | the subject and body typed on the RSVP list, in this wrapper (3.110.0) |
| Added from the waitlist line | one | the confirmation's extra line for somebody added from the waitlist (3.110.0) |
| Agreement lines | heading; tick; Confirm RSVP; Cancel | the registration agreement dialog's words (3.110.0) |
| Text opt-in line | one | the label under the phone field (3.110.0) |

The waitlist offer, Offer passed, the Confirm your place page and the Offer
link, event off page were removed in 3.110.0 with the offers themselves.

- **Three editable pieces per message**: the subject (a page's title), the words
  above the event details, and a closing line under them. The details table,
  the joining block, the calendar buttons and the donate line are drawn by the
  builder between them, because they are facts. Their labels are in
  `labels()`, in both languages, and are not editable, the `.ics` words among
  them.
- **Tokens are `{name}`**, and each message allows its own set. A paragraph that
  is only a link token draws as a button; a link token in a sentence is a link
  with its label; a paragraph whose link has no address (a test send has no
  cancel link) is left out. **A save using a token the message cannot fill is
  refused**, and an unknown token left in stored text renders in braces rather
  than as a blank, so a typo shows.
- **One option per message per language, `sfaf_email_{key}_{lang}`**, holding
  every variant's three pieces. Reset deletes the variant's entry, and the option
  when it is empty. Nothing is stored for a message nobody has edited.
- **The Settings screen's site-wide confirmation subject and body moved into
  the English confirmation templates, once** (`migrate_settings()`, marked by
  `sfaf_email_settings_moved`), with the old tokens renamed, and left
  `uc_settings`. **An event's own custom confirmation text still wins over the
  template**, as it did over the Settings text.
- **Staff messages are not in it** and stay English with their own builders: the
  alert, the cancel alert, the summary, the day-before count, the digest and the
  submission notices. **There is no follower new-dates email to put in it**;
  followers are established and nothing sends to them (§8).
- **`EMAILS.md` is every message side by side, for the Spanish review**, written
  by `.claude/emails-md.php --write` from the shipped text with no overrides.
  `build-zip.sh` writes it and refuses to build when that changed the tracked
  file; the suite runs `--check`.

**The Email Templates screen** is caladmin, administrators only, in the sidebar.
The list down the left indents variants under their message; a language menu
above it; the right side shows the subject and the message in a preview frame.
All of it is in the page as JSON, so choosing a message or a language needs no
page load. **Edit** replaces the three boxes with editors where each token is a
chip that cannot be typed into: one Backspace or Delete beside a chip marks it
red, a second removes it. The token bar offers only the tokens this message can
fill and puts a chip at the caret. Save and Reset to default post one route,
`save_email_template`, with `tpl_do` saying which.

### An event's language, and what speaks it (3.106.0)

**The event's own `_uc_language`, else its series' default
(`SFAF_Series::META_LANGUAGE`), else English**: `sfaf_event_language()`. The
editor's Language field starts on what the event would inherit and follows a
series change until somebody picks; **the save stores a value only when the
event already has one or the choice differs from what it inherits**, so an
event left alone goes on following its series. It travels with a repeating
event.

**THE PERSON'S OWN CHOICE COMES FIRST (3.113.6).** The RSVP form has an English
| Español toggle in its top corner. **It opens on the browser's first language
when that is English or Spanish, and on the event's language for any other**
(3.126.0, `startLang()` in `calendar.js`, read at each open). What is
picked is posted as `lang` and kept on the row (`uc_rsvps.lang`, schema 15,
`en` or `es`); `''` is every row from before, and any page cached from before,
and follows the event. Every message to that person asks the row first through
`SFAF_Notifications::lang_for()`: the confirmation, the morning-of reminder,
the waitlist confirmation and being added from it, the cancelled, changed and
back-on notices (`SFAF_Announce` groups by address and speaks the person's
choice for all their dates), and what the server says back to the form. The
cancel page asks `SFAF_Reminders::registrant_lang()`, which looks the
registration up when the link came from the reminder ledger, which keeps no
language. **Email registrants does not pass the person and stays in the event's
language**, by Mark's brief; the questions, their options and the agreement's
text are printed as typed in either. The `.ics` file is per event and keeps the
event's language.

**The form's words are the catalogue's `f_` labels** (and `e_` for what the
server refuses), so they are in `EMAILS.md` for the Spanish review with the
rest. `SFAF_Messages::form_words()` hands both languages to `calendar.js` once
per page in `ucData.rsvpWords`, with the question labels and the agreement and
text lines as Email Templates has them. The toggle's styles are injected by
`calendar.js` and are not in `calendar.css`, which the embed loads; the embed
never draws the form, so it is unchanged.

**ONE HEIGHT IN BOTH LANGUAGES (3.113.8).** Spanish runs longer and wrapped
where English did not, so the form grew and shrank by up to 60px on a phone
under the toggle. Every phrase that switches is written by `twin()` in
`calendar.js`: the language picked, and the other language's words in the same
grid cell with `visibility: hidden` and `aria-hidden`, so each line already
holds the room of the longer of the two and nothing moves. Anything that reads
the form's text back reads around `.uc-w2-off`, as the browser checks do.

**Everything else a registrant reads is built in the event's language**: every
message and page in the catalogue for a row with no choice, the joining block,
and the `.ics` file's words. Dates and times
go through the one formatter, which takes a `$lang` (`sfaf_ap_date( ..., $lang )`
and its Spanish table), so "jueves, 12 de noviembre de 2026, 6–7:30 p. m., hora
del Pacífico" is the formatter's output, not a translation of it. **Staff
messages stay English whatever the event's language**, including the staff copy
of the reminder. The event's own words (title, location, organizer) are printed
as entered.

### The waitlist (3.106.0; a place goes straight to the next person since 3.110.0)

**A full event's form offers "Join the waitlist" instead of Register**, per
format on a hybrid event: with in person full and online open the button says
RSVP, and the form says Join the waitlist when in person is picked. A waitlisted
person is a row in `uc_rsvps` with a status of its own, ordered by
`created_at`:

| Status | Meaning |
|---|---|
| `waitlisted` | in the queue |
| `confirmed` | in, added from the queue or by staff |
| `cancelled` | left the waitlist, or removed |
| `expired` | an offer that ran out before 3.110.0; kept as history, reads "Offer passed" |
| `offered`, `offered_manual` | before 3.110.0 only; the migration below puts them back in the queue |

- **EVERY COUNT STILL ASKS FOR `confirmed`.** Reminders, announcements, the
  summary, `has_registrations()` and the count cache never see another status,
  so nobody waiting is reminded or counted as coming. `.claude/waitlist-test.php`
  asserts the reads agree with every waitlist status present. **The one
  exception is a cancellation (3.106.1)**, which reads the waitlist separately
  and tells it: see "Telling registrants", above.
- **What changes is only whether a format is FULL.** `sfaf_format_full()` treats
  anybody still waiting as full, so a newcomer joins the queue behind them.
- **A place opens three ways, and each calls `SFAF_Waitlist::advance()`**: the
  cancel link, Remove on the list (both fire `uc_rsvp_cancelled`), and capacity
  raised or taken off in the editor (taken off: everybody waiting is added).
- **SINCE 3.110.0 THE FIRST PERSON IS ADDED, NOT OFFERED.** `advance()` moves the
  first waiting person for that format to `confirmed`, one person per free
  place and no more, and `admit()` sends the normal confirmation with the line
  "You were on the waitlist and a place has opened up." (`waitlist_added_line`
  in Email Templates, both languages). The staff alert goes to the
  notification list as for any registration. **Somebody with no email is added
  the same way**, and the list is told by name and phone that they were added
  and could not be told.
- **What 3.110.0 removed**: the offer email, the confirm page and its token
  link (`?uc_rsvp_offer=`), the 24-hour and 2-hour windows, the expiry run, the
  "offer passed" message and the "offer link, event off" page, from the code,
  Email Templates and `EMAILS.md`. The schema 10 columns (`offer_token`,
  `offered_at`, `offer_expires`) stay on the table and are no longer written.
- **The migration runs once, on the first cron run after the update.**
  `SFAF_Waitlist::migrate()` sets every `offered` and `offered_manual` row back
  to `waitlisted`, keeping its place by `created_at`, then runs `advance()` on
  each event it touched, so a place held by an offer goes to the first person.
  It records `sfaf_waitlist_offers_migrated` and never runs again. Until it has
  run the two old statuses still count as waiting.
- **The RSVP list** carries the counts and a Waitlist card per format:
  position, name, email, joined and status, with Confirm (moves them in and
  sends the confirmation, or nothing when there is no email) and Remove. The
  all-registrations view shows confirmed and cancelled rows only.
- **A third-party event and one with RSVPs off never have a waitlist**:
  `sfaf_rsvp_block()` returns before the button for both, and `applies()` says
  no.
### Capacity: an empty box is unlimited, and 0 is no places (3.107.0)

**THE RULE.** A capacity box left empty means no limit. A capacity of **0 means
no places**: the event is full from the first person, the button and the form
say **Join the waitlist**, and every registration goes to the waitlist. Any
other number is that many places. It holds per format on a hybrid event.

**UNTIL 3.107.0, 0 MEANT UNLIMITED**, and the editor said so under the box. So
the two are told apart by whether anything is stored, not by the number:

| Function | Answers |
|---|---|
| `sfaf_capacity_limited( $id, $format )` | is there a limit at all: something numeric is stored under the format's key |
| `sfaf_event_capacity( $id, $format )` | the number, 0 when there is none; never read on its own as "has a limit" |
| `sfaf_format_full()` | false with no limit; otherwise places taken, or anybody waiting, against the limit, so 0 is always full |

**Every reader asks `sfaf_capacity_limited()`**: the RSVP button, a card's
"Full" note, the waitlist (`applies()`), the
registration alert, cancellation alert, two-hour summary, day-before count and
digest ("x of y places taken" against "x registered"), the reminders' cancel
page, the registrations screen's summary and the JSON-LD `SoldOut`, which now
asks `sfaf_event_full()` like the button. A `> 0` test on the number is the
fault this replaced; do not write one.

**THE SAVE STORES WHAT WAS TYPED.** Empty stays empty, a number is stored as a
whole number of 0 or more, anything else is stored empty. The box shows **No
limit** as its placeholder and carries no hint.

**RAISING A LIMIT OR TAKING IT OFF OFFERS PLACES TO THE WAITLIST.** Emptying the
box is the same opening as a raise: `advance_all()` runs, and with no limit
`free_places()` answers "a place for everybody", so everybody still waiting is
offered one, one offer each, in waitlist order, through the same `offer()` and
the same phone-call alert. Offers are made wherever the event takes RSVPs here
(`serves()`); whether a NEWCOMER joins the waitlist is still `applies()`, which
needs a limit. Before 3.107.0 a limit taken off left everybody waiting.

**THE MIGRATION, SCHEMA 12, RUNS ONCE.** `sfaf_migrate_capacity_zero()` empties
every stored `_uc_capacity` and `_uc_capacity_online` of 0 on the first load
after the update, so no live event became waitlist-only, and records
`sfaf_capacity_zero_migration` with the count. **It is guarded by that option,
not only by the schema number**, because it is not idempotent in meaning: run
again after somebody types 0, it would quietly turn their waitlist-only event
back into an unlimited one. `.claude/capacity-zero-test.php` checks the rule,
the save and both runs.

**THE TWO PUBLIC REQUEST FORMS FOLLOW THE SAME RULE.** Blank is no limit and
stores nothing; 0 is stored, waitlist only; the staff form's summary email says
"Yes, waitlist only" for it. Both boxes say No limit when empty and carry one
line saying what 0 does. The WordPress admin meta box stores what it is given,
its label saying empty is no limit.

### Questions for registrants (3.106.2)

**An event may ask up to five questions on its registration form.** The editor's
section **Questions for registrants** is a section of the Registration card
(3.107.0; its own card under Location in 3.106.3), on Add event and Edit event. Each
question has its text, an answer style (Pick any, Pick one), Required, and on a
hybrid event **In person only**; each has options, added, removed and moved,
by dragging the grip or with Up and Down on it, and an option may **Allow
additional info**, a short line beside it on the form. An event with no
questions opens on one blank one, which a save drops.

| What | Where |
|---|---|
| The questions | `_uc_questions` on the event, every question and option with a stable id (`q…`, `o…`) |
| The answers | `uc_rsvp_answers` (schema 11), one row per option chosen: `rsvp_id`, `question_id`, `option_id`, the question's and option's words as answered, `more_text` |
| The code | `SFAF_Questions`: normalize, save, the form's data, the server check, store, answers, totals |

- **The editor posts real fields named by position**, `uc_questions[i][options][j][…]`,
  and `portal.js` renumbers every name after an add, remove or drag and before
  the form is sent, so the stored order is the order on the screen. Each field
  carries its id in a hidden input, so an edit keeps the answers pointing at it.
  A question with no text, or with no options, is dropped on save.
- **On the shared RSVP list as `questions`**, drawn by name in its own card
  and skipped by name on the registrations screen, whose save leaves the key
  alone because the section's marker is absent. Not for a third-party event:
  the field is on the list only where registrations are taken here.
- **It travels with a repeating event, the group copy and the duplicate**, and
  is not a series default.
- **The form** draws "Additional information" after the format choice and
  before the name, from the button's `data-uc-questions`: the questions as
  typed and the heading, the "Additional info" label and the required message
  in the event's language. In person only questions show when In person is
  picked. The answers post as JSON beside the rest.
- **THE SERVER DECIDES, WHATEVER THE FORM DID.** `SFAF_RSVP::submit()` runs
  `SFAF_Questions::clean()` once the format is known and before the capacity
  check: a required question unanswered is refused, an option that is not the
  question's is ignored, a radio keeps one, and an in-person question is asked
  only of somebody attending in person on a hybrid event. So joining a waitlist
  answers too, and the answers are on that row; confirming the row later keeps
  them.
- **The registrations list**, only when the event has questions, has a strip
  above the list, one line per current question: "Dietary needs: 3 of 12
  answered. Vegetarian 2, Allergy 1". **Confirmed registrants only**, and an
  in-person question on a hybrid event counts against the in-person ones. Each
  person who answered has **Details** in their row, closed by default, opening
  their answers and additional info underneath.
- **Removing a question or option keeps its answers in the table.** The strip
  reads the event's current questions, so it no longer counts them; Details
  reads the table, so it still shows them, in the words they were answered in.
- **The registration alert** carries the answers under the person's name. The
  two-hour summary, the day-before count and the digest do not.

### The registration agreement (3.110.0)

**An event can ask everybody registering to agree to its conditions first.**
Off by default. The Registration card has a "Registration agreement" section:
the tick "Ask registrants to agree before they register" and, when on, the
agreement in the description's rich text editor, with no images. The series
screen has a "Default registration agreement" the event inherits.

| Key | Holds |
|---|---|
| `_uc_agreement` | `'1'` when the event asks |
| `_uc_agreement_text` | the event's own text, absent to follow the series |
| `_sfaf_series_agreement` | the series' default (term meta) |

- **The series text is inherited, not copied.** `SFAF_Agreement::text()` reads
  the event's own text, else its series' as it stands today. The save keeps the
  box as the event's own only when it differs from the series text, so a series
  change reaches every event that never edited it. `agreement_present` on the
  form is what lets another screen save the event without touching it.
- **On the public form**, Register Now inside the RSVP form opens a modal
  dialog over it once the fields are valid: the heading "Before you register",
  the agreement as typed, the tick "I have read and agree to the event
  conditions", Confirm RSVP (off until the tick is on) and Cancel. Confirming
  sends the registration as before with `agreed=1`; Esc, Cancel or a press on
  the dim closes it with nothing sent and focus back on Register Now. The words
  around the agreement are lines in Email Templates (`agreement_heading`,
  `agreement_tick`, `agreement_confirm`, `agreement_cancel`) in the event's
  language, carried on the Register button as `data-uc-agreement`. A waitlist
  join goes through the same dialog. The embed's buttons go to the event page,
  where the dialog is.
- **THE SERVER DECIDES.** `SFAF_RSVP::submit()` refuses a registration without
  agreement whenever `SFAF_Agreement::is_on()` says yes, whatever the form did,
  and stores `agreed_at` (schema 13) on the row when it says yes. The RSVP
  list's Details shows "Agreed [date, time]".
- **NEVER ON AN EVENT THAT DOES NOT TAKE REGISTRATIONS HERE.** `is_on()` answers
  no for RSVPs off and for a third-party event (`takes_rsvps_at_source()`,
  with or without a registration link), whatever the meta says.
- `.claude/agreement-test.php` runs it; plant B.4 takes out the refusal.

### The text opt-in (3.110.0)

Under the phone field, "Text me about this event" (`text_opt_in` in Email
Templates, both languages), off by default and shown only once a phone is
typed. Stored per row as `text_opt_in` (schema 13), and only when the row has a
phone: `submit()` drops a tick with no number. The RSVP list marks a row that
opted in with "Texts" and counts them at the top. **Nothing sends texts.** The
column is there for whatever sending is built later, which will also need the
consent wording reviewed.

### Who gets it: the recipient list (3.131.0)

**Email registrants and Text registrants share one recipient list**, under the
message, each with **Include the waitlist** (Text registrants from 3.140.0:
`SFAF_Texts::plan( $event_id, true )` lists the waiting rows, hidden until the
tick, and `send_update()` reaches them only when `tr_waitlist` is posted; the
morning-of reminder never does), and the list is drawn
by `SFAF_Portal::render_recipient_picker()` (`initRecipientList()` in
portal.js): every registrant it can reach is ticked, Text registrants listing
only who chose Text or WhatsApp and showing why anybody unticked cannot be
reached; a search box over name, email and phone that hides rows and never
unticks them; **By answer**, an option of one of the event's questions, and
**Didn't get**, one of the sends in the log, and **Language (3.138.0)**,
English only or Spanish only, read from the row's `data-uc-rcp-lang`, the same
language as its EN or ES tag, each ticking exactly the people who match and
unticking the rest, and clearing the other two; Tick all and Clear all, which
clear all three; and the count of
who and how, "Sending to 4 people: 3 by text, 1 by WhatsApp.", which Send's
question follows. **Each row, and each name on the RSVP list and its
waitlist, carries EN or ES (3.135.0)**, `SFAF_Portal::lang_tag()` from
`SFAF_Texts::lang_of()`: the language the person registered in, else the
event's, which is the language their messages go in. The form posts `rm_ids[]` or `tr_ids[]` with `rm_picked` or
`tr_picked`; `picked_ids()` reads null for a form without the list (everybody,
as before) and an empty list for nobody ticked, which both routes refuse. The
team and the organizer's copy are not registrants and are not narrowed.
**Every send logs who received it**, as registration ids (`ids`), which Didn't
get reads and the log shows as names under Who. A send from before 3.131.0
has no `ids` and is not offered under Didn't get.

### Email registrants (3.110.0; the team and the organizer's copy since 3.110.2)

**One event's RSVP list has a closed "Email registrants" panel**, under the
Registration settings panel and built from it (3.110.1), with the log of
sends inside it, for site admins and anybody who can edit that event (the routes ask
`user_can_edit_event()`): a subject with its protected token chips, **a body in
the description's editor from 3.111.0** (`SFAF_Rich_Text::render()`: bold,
italic, lists, links and the one heading), the token chips (first name, event
title, date, time, location, event page link), which put `{token}` at the
message's cursor or into the subject when that was used last, "Include the
waitlist", "Include event team", Preview and Send, which is the Publish green.

- **The message is `SFAF_Notifications::build( 'registrant_message' )`**: the
  subject is the heading, the body's paragraphs follow in the body type keeping
  their bold, italics and links (`rich_intro`, `SFAF_Messages::fill_rich_html()`),
  then the details block and See the event page as the primary button, in the
  standard wrapper, in the event's language, with the event's Reply-To, through
  `SFAF_Email::send()`. **The body keeps paragraphs, `<h3>`, `<ul>`, `<ol>`,
  `<li>`, `<strong>`, `<em>` and `<a href>` and nothing else**
  (`SFAF_Registrant_Mail::clean_body()`, `wp_kses`), so an image is refused as
  in the templates. `SFAF_Messages::rich_blocks()` reads the body as paragraphs,
  a heading and lists, each rendered inside the wrapper with inline styles and
  carried into the plain text as lines and "- " or "1. " items; the inline tags
  are rebuilt from scratch, the rest escaped. A body from before 3.111.0, blank
  lines between paragraphs, renders as it did.
- **Who it reaches, each address once** (`SFAF_Registrant_Mail::plan()`):
  participants, everybody `confirmed` with an email and everybody waiting when
  ticked; with "Include event team", every person Team and access gives the
  event, its teams' members and the people named, with an email and not
  already a participant; and **the organizer, `post_author`, always, one copy
  sent with the batch**, not a Cc, and none when they are already one of the
  above. A row with no email is sent nothing and is named.
- **The line after Send** counts them apart: "Sent to 12 participants, 5 team
  members, and a copy to Pat Example." (`SFAF_Registrant_Mail::said()`).
- **Preview** renders the first recipient's message and sends nothing. **Send**
  asks "Send to N people?" once, N counting every message the two ticks make,
  the organizer's copy included. A token the message cannot fill is refused
  before either.
- **The log** is post meta on the event (`_uc_registrant_mail_log`), newest
  first: who sent, when, the subject, and participants, team members and the
  organizer's copy apart (a row from 3.110.0 holds only its total).
- `.claude/registrant-mail-test.php` runs it; plant D.2 takes a row with no
  email as a recipient, and plant A.4 (3.110.2) sends the organizer a second
  copy.

### Check-in and attendance (3.110.0)

**Each event's RSVP list chooses how attendance is taken**, remembered per
event (`_uc_checkin_mode`, `name` by default):

- **Check in by name**: a Check in button on each registered row. Pressed, the
  row's `checked_in_at` (schema 13) is stamped and the button reads "Checked in
  [time]"; pressed again, it is cleared. Only a `confirmed` row can be checked
  in. With JavaScript the press is a fetch that answers JSON (`uc_ajax=1`);
  without, the form posts and the page reloads.
- **Enter a count**: a "People attended" box and Save.
- **Both store the same figure**, `_uc_attendance`. By name, it is recounted
  from the checked-in rows on every press and when the mode goes back to by
  name, which replaces a count typed in count mode.
- **Who may**: anybody who can edit the event, contributors included, through
  the event gate on the three routes (`checkin_mode`, `checkin_toggle`,
  `attendance_save`), asserted in `.claude/event-access-test.php`.
- **At 1024px and under** each person is a card with Check in beside the
  name, and above that the full table fits the screen (3.133.0); the page's
  one search box, "Search name or email", filters the rows as you type
  (3.110.1); see `DESIGN.md`.
- `.claude/checkin-test.php` runs it; plant F.1 makes the second press not
  revert.

**Add attendee (3.148.0)** is a green button in the registrations card's head,
for whoever passes the event gate (`add_attendee` in the route whitelist). Its
dialog asks First name and Last name (required), Email and Phone (optional),
Text or WhatsApp when texts are on, and the event's questions, every one
optional here (`SFAF_Questions::clean()`'s `$optional`). `SFAF_RSVP::add_walk_in()`
inserts a `confirmed` row with `checked_in_at` set and **`walk_in` 1 (schema
21)**, shown as Walk-in on the list, in the CSV and in the report:

- **Capacity and the waitlist are not asked.** Somebody standing at the door
  is there.
- **Nothing is sent**: `uc_rsvp_submitted` is not fired, so no confirmation,
  text or WhatsApp, and no organizer alert. A walk-in with an email still gets
  later announcements and reminders, as any registration does.
- **A channel needs a number and a consent tick.** The public form's channel
  box is itself the consent; here a staff member ticks for the person, so the
  dialog shows the same consent words with their own required tick.
- An email already registered for the event is refused: check them in instead.
- By name, the attendance figure is recounted (`SFAF_Checkin::walked_in()`); a
  typed count is left as typed.
- A refused save comes back with the reason and what was typed, the dialog
  open (`sfaf_walkin_said_{user}`, one read).

**The CSV** carries Checked In (Yes or No), Check-in Time and Walk-in on every
row (3.148.0).

**The post-event report (3.148.0)** is a PDF from Post-event report on the RSVP
page, `rsvps/report`, behind its own nonce and the event gate.
`SFAF_Event_Report` reads the rows and lays out the logo, the event, six
figures (registered ahead, checked in, didn't come, walk-ins, canceled,
attendance rate) and every registration by last name. **Include phone numbers
and Include emails both start off**; with neither the list is names only.
Attendance rate is the registered-ahead who came over the registered-ahead;
walk-ins are in Checked in and not in the rate. In count mode Checked in is the
typed count and there is no rate.

- **There is no PDF library on the server**, so `SFAF_PDF`
  (`includes/class-sfaf-pdf.php`) writes one: Letter, Montserrat Regular and
  Bold embedded whole as CID fonts with a ToUnicode map (any letter Montserrat
  has, copyable), the logo a PNG composited on white. The fonts are
  `includes/report/`, under the OFL, about 900 KB of the plugin; a report is
  about 400 KB.
- `.claude/release-31480-test.php` reads the PDF's own cross-reference table
  and checks it lands on every object.
### Reports, recorded attendance and the attendance reminder (3.152.0)

Caladmin only: `embed-identity-test.php` against 3.151.1 found every public
file and embed answer the same, the one difference being the new scheduled
task in the task list.

**Where an event's attendance comes from**, in the order
`SFAF_Attendance::figure()` asks (`includes/class-sfaf-attendance.php`):

- **count**: "Enter a count" on the RSVP page, `_uc_attendance`, read **only
  while `_uc_checkin_mode` is `count`**. Going back to by name recounts it to
  the checked-in rows, so a stored figure in name mode is never a count.
- **name**: confirmed rows with `checked_in_at`, walk-ins included.
- **box**: **How many attended?** on Edit event, `_uc_attended`, for an event
  that takes no RSVPs here (No RSVP, External RSVP) or was imported, once it
  has started. It sits at the foot of the RSVP card with its own Save, which
  posts a separate form drawn after the event form (`attended_save`, the event
  gate), so saving it never saves the event. Edit-only by nature
  (`data-uc-saved-action="attendance"`).
- none of the three: attendance unknown. **Only `name` names people**, so only
  it adds to unique people.

**Exclude from reports** (`_uc_exclude_reports`, a tick in the Classification
card on Add event and Edit event, off by default, saved behind the
`uc_exclude_present` marker): an invitation or promotion rather than
programming. No report counts it and no attendance reminder goes out for it.

**The Reports page**, replaced by Analytics in 3.153.0 (below), which keeps
its figures. As built, it (`reports`, every calendar user) picked a series or an organizer, This FY or Last FY (July 1 to
June 30, `SFAF_Reports::fiscal_year()`) or Custom From and To, and PDF or CSV.
`reports/export` is a GET behind the `uc_portal_reports` nonce:

- **Whose events**: `SFAF_Reports::event_ids()` asks
  `user_can_edit_event()` of every event, so an admin's report is every event
  and anybody else's is their own. The list offers the series and organizers
  of the person's own events (`choices()`, from `user_event_ids()`); an admin
  is offered all of them. Asserted in `event-access-test.php` (R.2, R.3).
- **The figures**, as `class-sfaf-reports.php`'s header lists them: events
  held (published, ended, not canceled), canceled, hours (end less start, times
  the days of a multi-day event; no end time adds none and is noted),
  registrations (confirmed, registered ahead), total attendance (each held
  event's figure), walk-ins, unique people (checked-in rows of `name` events,
  by email, else phone digits, else name), attendance rate (registered ahead
  who checked in, over registered ahead, at `name` events only), and English
  and Spanish by the event's language. Upcoming events in the range are not
  counted and the report says how many.
- **Numbers only.** Nothing from a registration row but its status, walk-in
  mark and check-in reaches the output; the release test fails on any name,
  email or phone in the CSV and on any registrant field in the PDF's rows.
- **The PDF** is `SFAF_Event_Report`'s look through `SFAF_PDF`: logo, SERIES
  REPORT or ORGANIZER REPORT, the name, the range, eight figure tiles, the
  language lines, the notes, and a table of held events (Date, Event,
  Registered, Attended, Walk-ins; "Unknown", or "N entered" for a count or the
  box), running onto more pages. The release test draws it through a writer
  that records every line and fails on one outside the margins or over
  another. **The CSV** has the same figures, then one row per held event with
  how its attendance was recorded; a cell starting `=`, `+`, `-` or `@` is
  quoted so a spreadsheet does not run it.

**The attendance reminder** (`SFAF_Attendance::run()`, the `attendance` task in
`SFAF_Cron::tasks()`, hourly with the others; nothing before 9 am site time):

- **Due**: a published event whose last day was before today, nothing
  recorded, not canceled, excluded or imported. The first reminder only for an
  event that ended in the last three days, so turning it on did not mail every
  past event; one follow-up from 9 am three days after the first; none after.
  `_uc_attendance_nudged` holds `stage|time`.
- **To**: the event's notification list (`SFAF_Reminders::notify_entries()`),
  or its creator's account when that is empty, plus its teams' Change
  notifications people (`SFAF_Team_Alerts::recipients()`, which admits only
  those the gate gives the event).
- **One email per person per run**, listing every event, each linked to where
  attendance is entered: the RSVP page's check-in (`#uc-checkin`) for an event
  that takes RSVPs here, Edit event's box (`#uc-attendance`) for any other.
  Each person and event is claimed in the reminder ledger first
  (`attendance1|email`, `attendance2|email`), so a second run sends nothing
  twice. Through `SFAF_Email::send()`, so `wp_mail()` and Postmark.

### Analytics, a team's organizers and the message log (3.153.0)

Caladmin only: `embed-identity-test.php` against 3.152.0 found every public
file and embed answer the same.

**The Analytics page** (`analytics`, in the sidebar where Reports was, every
calendar user) replaced the 3.152.0 Reports page; `reports` and anything under
it redirect there (301). `SFAF_Analytics` (`includes/class-sfaf-analytics.php`)
decides which events and draws nothing; every event's figures still come from
`SFAF_Reports::tally()`, so the Reports rules above hold: Exclude from reports,
an entered count adding to attendance but not to unique people, and a held
event with nothing recorded counted with attendance unknown and said so in
the notes under the tiles.

- **Range**: This month, This FY, Last FY (July 1 to June 30) or Custom.
  Typing a date makes it Custom. A From after To is refused with a flash.
- **Filters**: organizer, series, category, combined, shown as chips under
  the controls with Clear filters. Several of each from 3.154.0 (below). A filter outside the person's choices is
  dropped, so the scope can only narrow.
- **Twelve tiles** (the hero, meters and split bars from 3.154.0), each a link that lists its events under the tiles
  (`?list=`). **On This FY only**, each carries its change on the same period
  of last FY: July 1 a year back to the same day a year ago, same filters.
  Rates move in points. A message count compared with a period before its log
  began says "Not recorded last FY" and is never compared.
- **Five charts** (month, by organizer or by series once an organizer is
  chosen, language, updates chosen, how people came; from 3.154.0 the month
  chart is the trend, and by series once series are chosen) and **a table** by the
  same grouping. A bar or row filters the page; a count lists events. An event
  with several organizers counts in each of their bars and rows, and the chart
  says so.
- **Eight gaps** (`gaps()`), each a count that lists its events. Mark's
  thresholds, 2026-12-16: fewer than 5 registrations here with 3 days or less
  to go; a series with 40% or more no-shows, counting only series with 10 or
  more registrations in the range and only events checked in by name. Late is
  the post date (what a publish sets) less than 7 days before the start.
  Unanswered replies are inbound texts and WhatsApp messages unread after 3
  days and not answered since.
- **A listed event links to Edit event** when the person can edit it, else to
  its public page, and to nothing for a private event they cannot edit.

**Who sees what** (`scope()`): a calendar admin sees all of SFAF. Anybody else
whose teams have organizers sees those organizers' events, and only those
organizers, their series and their categories to filter by. Anybody else sees
the events `user_can_edit_event()` gives them, as Reports did. **Team organizers
grant nothing but this view**: who may edit an event is still the gate alone.
Asserted in `event-access-test.php` (R.2 to R.4).

**A team's organizers** are `organizers` in the team's record
(`SFAF_Teams::set_organizers()`), ticked in each team's panel on Users &
Teams, an admin's control, resolved live: a deleted organizer drops off. The
form names the organizers it showed (`team_organizers_offered[]`), so one
created since is kept. **A team never saved has a suggestion ticked**: the
organizers of the events Team and access gives it, the event's own or its
series' default (`suggested_organizers()`). Nothing is stored until an admin
presses Save organizers, and `organizers_saved` tells a team saved empty from
one never saved.

**Message counts**: emails from `uc_message_log` (schema 22: channel, kind,
event, sent time; never an address). `SFAF_Email::about( $event_id, $kind )`
before a send names it, `send()` logs only what `wp_mail()` accepted and
clears it either way. It began with 3.153.0, `sfaf_message_log_since`, and the
page says so. Texts and WhatsApp messages are the outbound rows of
`uc_text_messages` (since 3.144.0), counted from its first row. A message
counts by the day it was sent, about an event in scope and matching the
filters, whatever that event's own date. Nothing before a log began is
estimated.

**Save view as PDF and Download CSV**, until 3.154.0 made the PDF the page
printed (below) (`analytics/export`, a GET behind the
`uc_portal_analytics` nonce and a calendar role) carry the same view: range,
filters (`filters_line()`), tiles, notes, charts, table, gaps, any list open,
and with Include event list (off by default) a row per held event: date,
title, registered, attended, walk-ins. **Numbers only**: `tally()` keeps
people as hashes, and the release test fails on any name, address or phone in
either file. The PDF is drawn through `SFAF_PDF` in the event report's look;
the release test records every line and fails on one outside the margins,
over another, or cut short in a tile.

### Analytics in the report style (3.154.0)

Caladmin only: `embed-identity-test.php` against 3.153.0 found every public
file and embed answer the same. Mark's plan of 2026-12-17.

**The look is the report style**, `SFAF-Report-Style-Guide.md` beside
`DESIGN.md` and out of the zip, taken from the SFAF Chat plugin's Insights
page, on Analytics only (`DESIGN.md` 6 records it as the exception).
`SFAF_Portal::head()` and `foot()` load `admin/css/analytics-report.css` (the
guide's own CSS first, verbatim, then what the calendar adds in its
vocabulary) and `admin/js/analytics-report.js` when `$this->route` is
`analytics`, and nowhere else. Montserrat comes from `admin/fonts/`
(`montserrat-latin.woff2` and `OFL.txt`, copied from the chat plugin). Inside
`article.sfaf-cal-report` every class is `sfaf-cal-`; caladmin's own
components stay outside it, and `component-sweep.php`, `caps-sweep-live.php` and
`control-standard-audit.php` read the report as the one exception, by name: the
last accepts the browser's own triangle on its "Show as table" as the mark,
which `release-31540-live.php` measures in Chrome. 3.153.0's Analytics CSS and JS
went from `portal.css` and `portal.js`.

**The page**: a masthead (the angled kicker, "Calendar analytics", the range,
the filters as chips), the hero (total attendance in yellow on ink, "Across N
events", then events held, unique people and attendance rate), and sections
with heading chips: the trend chart, attendance by organizer, language and
updates chosen, how people came, the by-organizer table, Gaps to follow up on.
Every number is in the markup at its final value; the script only counts up to
it. Every chart has a "Show as table" `details` beside it for screen readers,
hidden on paper.

- **Meters** for percentages (attendance rate, taking RSVPs here) and **split
  bars** with their numbers (held and canceled; registered and walk-ins, of
  those who came to events checked in by name; emails, texts and WhatsApp;
  unique people and return visits within the attendance checked in by name).
  `SFAF_Analytics::splits()` builds them; a part under 9% leaves its number
  to the key.
- **The trend** (`trend()`): a column per month for an FY or custom range, per
  week for This month (Monday to Sunday, cut at the month's ends), ending at
  today; more than 36 months keeps only months with something in them. Seven
  figures (`STATS`): total attendance, events held, unique people,
  registrations, walk-ins, attendance rate, messages sent. The page carries
  all seven and the picker (`?stat=`) shows one, so it switches without a
  reload; a column links to its month or week as a custom range. The CSV has
  the trend, a row a step.
- **Last FY** says "No figure for last FY" when its value was none or the same
  period of last FY counted no events, never "+N on last FY to date".
- **Several filters**: `organizer=12,34` and the same for series and category
  (`id_list()`); OR within a kind, AND across kinds (`matches()`). Each choice
  is a chip whose x removes only itself (`filter_chips()`). With organizers
  chosen the series list offers only theirs (`series_of()`), and a chosen
  series outside them is dropped. The bar chart and table are a row per chosen
  organizer, or per chosen series once series are chosen, else per organizer;
  a row or bar narrows to that one alone. A team member's choices are still
  only their team's organizers and series.
- **Save view as PDF is the page printed** (`window.print()`): 3.153.0's
  `SFAF_Analytics::pdf()` is gone and `analytics/export` makes the CSV only.
  The button opens What to include: eight section ticks (all but the event
  list, which is date, title, registered, attended and walk-ins, no names) and
  seven trend figures (the one shown ticked), each ticked one printed as its
  own chart. The range and filters always print. On paper caladmin's sidebar,
  page head, controls, tips and tables go, every count is final, nothing moves,
  and every month is labelled.
- **Motion**: numbers count up (700ms), bars and columns grow from zero,
  staggered, sections below the fold fade up as they come into view, and a
  hovered bar, column or row is highlighted with its exact figure. None of it
  takes a second, none runs under reduced motion (caladmin's `data-uc-motion`),
  and printing settles every count and section first.

`release-31540-test.php` (the model), `-editor-test.php` (the markup, the
stylesheet, script and font) and `-live.php` (Chrome at 1280, 430 and 390,
reduced motion, the panel and the page as printed) check it, and
`plant-31540.php` plants 55 faults across them.

### Cancellation tokens

A registration gets a **128-bit token** (`SFAF_Reminders::new_token()`). The
cancel link is `?uc_rsvp_cancel={token}` on the site root. The token is the only
credential, which is what lets cancellation work with no account.

**A GET never cancels anything.** Mail clients, security scanners and link
previewers fetch the URLs in an email without a person ever clicking, so a
one-request cancel would drop people's places for them. The link opens a page
that asks; the POST from that page acts.

### Following a series

**Three lanes of mail exist and must not be conflated.** A **registration** is
somebody holding a place: they get the confirmation, the morning-of reminder and
the two announcements. **Following a series** is somebody who wants to know when
new dates are added to it, and that is the only thing they ever receive. The
**SFAF newsletter** is marketing consent, recorded in `uc_optins`, destined for
Pardot and blocked on Salesforce credentials; a team's Mailchimp box is the same
kind of consent, recorded there too and sent to that team's audience (3.124.0).

`SFAF_Follow` is lane 2, and its table is `uc_series_followers`. Added 3.53.0,
which is also when the button on the public event page stopped being lane 1
wearing lane 2's label.

**What it replaced.** "Get Reminders" wrote a row into `uc_rsvps` at status
`subscribed`, against a single event id, for somebody who held no place. Three
things followed from that one decision, and they are the argument for the
separate table: they were mailed the morning-of reminder for one occurrence,
every query asking "who is registered" had to remember a second status, and two
pieces of email copy plus the whole cancel flow had to branch on
`$is_subscriber` to stop telling them they had released a place they never took.
The storage was making a claim the code then spent its time denying. There were
no live rows, so nothing was migrated.

**A follower is recorded against the term, never against an event.** Uniqueness
is `(term_id, email_key)` where `email_key` is a sha256 of the **lowercased**
address: following twice leaves one record and case is not a second person. The
hash rather than the address itself is the reminder ledger's reason, an index
limit, not secrecy. The same address may follow several series; each is its own
standing instruction.

**Pending until confirmed, and a pending record is in no audience.** Typing an
address is not permission to mail it and anybody can type anybody's, so a
submission writes a pending row and an email asks the address to confirm.
`active_followers()` selects `status = 'active'` only, so no caller anywhere has
to remember to filter.

**Two tokens, and they are not interchangeable.** `confirm_token` activates the
record and is **cleared the moment it is used**, so the link cannot be replayed.
`token` unsubscribes, is issued at the same moment, **is in that very first
email**, and never expires. The mechanism this replaced minted a token at
subscribe time and delivered it to nobody; the only message carrying one arrived
on the morning of the event, by which point stopping reminders stops nothing.

**Lifetimes, and what each was matched to.** The unsubscribe token never
expires, matching the RSVP cancel token: a credential whose only power is
removing somebody from a list must still work the day they go looking for it.
The confirmation link lives **30 days**, matching `SFAF_Request::COOKIE_DAYS`,
which answers the same question with a different verb — how long after somebody
typed their address into a public form is it still reasonable to act on. It is
deliberately not the staff form's emailed link, 60 minutes until 3.140.1 removed
it, because that link opened a form that can create an event and was priced as
a login link. This
one grants no capability and creates nothing.

**Unconfirmed records are swept on write, not on a schedule.** They can only
accumulate while submissions arrive, and a submission is when the sweep runs, so
the pile is bounded by its own inflow. An out-of-time row is also rejected at
resolution, so it is inert before anything deletes it. No entry in
`SFAF_Cron::tasks()`, for the same reason `SFAF_Request` keeps its tokens in
transients.

**A GET never acts, in either direction.** The cancel link's rule, applied to
both links here: a previewer following the unsubscribe URL would drop somebody
off a list they wanted, and one following the confirm URL would activate a
record the person never answered, which is exactly what confirming exists to
prove. Both open a page that asks; the POST acts.

**The same answer whatever happened.** Sent, already following, and rate limited
all render one sentence, which is the staff request form's rule and its
reasoning: a different screen for any of them answers "is that address known
here", and on a calendar carrying HIV testing and trans health programmes that
is not a question a public form should answer. A malformed address is the one
thing said plainly, because it discloses nothing and somebody who mistyped their
own needs telling. Rate limited on **address and client, both required**.

**The button renders only on an event in a series**, because a one-off has no
future dates to hear about. The lookup is `get_the_terms()`, which reads the
object term cache the single template has already primed for the "Part of
series" link, so the gate costs no query. Whether it renders at all is
`_uc_show_reminders`, the Display tick it always was; the **key is deliberately
unchanged**, because an absent value means on and a new key would have switched
the control back on wherever somebody had turned it off.

**Nothing writes to `uc_optins` and nothing feeds the newsletter.**
`.claude/follow-test.php` asserts that structurally, along with the absence of
any read of `uc_rsvps`, because those are the invariants the release exists for.

### The cron trigger, and why WordPress cron is not enough

There is **one** runner, `SFAF_Cron`, on a **15-minute** recurrence, for every
unattended job. `SFAF_Cron::tasks()` is the single list of them: the reminder
pass, the day-before count and the digests (3.102.0), the pre-event summary,
the third-party fetch, the queue sweep, the EveryAction signup-link read (once
a day, 3.101.0) and the orphan check. `run()` iterates it and
the Automation screen iterates it, so a job cannot be run without appearing on
the screen and cannot appear without being run. Anything added later joins that
list rather than scheduling its own event, so there is one lock and one log.

**The fetch is reported in two places and recorded in one.** Since 3.57.0 the
caladmin Pending queue carries a box for the last automatic fetch: when it ran,
what each source found in that source's own words, which source failed, and
whether anything has succeeded within the hour. It exists because the person
reviewing imports stands in caladmin and the run log is rendered in wp-admin,
so the queue could be empty for two entirely different reasons and look the
same either way. **Both screens read `SFAF_Cron::task_report()`**; there is no
second store, and the two cannot come to disagree about a run because there is
only one record of it.

What the log entry gained for this is the per-source breakdown it was already
carrying as one joined sentence: `run_fetch()` now records each source's label,
state and line separately as well. **That breakdown is not recoverable from the
joined summary** and must not be reconstructed by splitting it — a failed
source's line contains the platform's own error text, which may hold the
separator. `'last'` and `'last_ok'` are likewise kept apart, because a fetch
failing on every pass has a fresh `'last'` and a stale `'last_ok'`, and reading
the first as the second reports a broken fetch as a healthy one.

**"Fetch updates" in caladmin is a different path and always was.** It calls
`SFAF_Sources::run_all()` directly and reports through a per-user transient, and
it never touches the run log. So the Pending box does not move when that button
is pressed, which is why it is headed "Automatic fetching".

**The 15-minute interval exists for the pre-event summary**, which is due two
hours before an event starts; an hourly run can be up to an hour late for it.
Every job is idempotent and most passes find nothing due, so a run with no work
costs one `WP_Query`. The hook name is still `sfaf_cron_hourly`, which is
historical; `ensure_scheduled()` migrates any install still on `hourly` by
asking `wp_get_schedule()` what the hook is actually on, because "is it
scheduled?" would find the old event present and leave it forever.

The recurrence is registered by an `add_filter( 'cron_schedules', ... )` at
**file scope in `sfaf-calendar.php`**, not from `SFAF_Cron::register()`, and the
placement is load-bearing. Core hangs `wp_cron()` on `init` at priority 10 and
registers it before this plugin's own `init` callback at the same priority, so
`wp_cron()` runs first, and its response to a recurrence it cannot resolve is to
**unschedule the event**. Registering the filter any later would have the runner
delete itself on the first request after an update.

**WordPress cron is not a scheduler. It is a check that runs when somebody
visits the site.** On a calendar nobody visits at 6am, a 6am job simply does not
happen. This is a low-traffic site, which is exactly the case the pseudo-cron
fails.

Three things drive the runner, and it does not care which:

1. **An external scheduler** requesting `wp-cron.php?doing_wp_cron` every 15
   minutes, with `DISABLE_WP_CRON` set. **It exists: EasyCron, every 15
   minutes.** This is the intended setup, and it is
   deliberately an external service rather than a server cron job so the plugin
   needs no server configuration and stays portable.
2. **The embed script.** Any page carrying a calendar, including sfaf.org, which
   has far more traffic than resources, pings `admin-ajax` (`sfaf_cron_ping`),
   throttled to once every 15 minutes. It is on `admin-ajax` and not a REST route
   because of the exact-route-string CORS gate in §1.
3. **"Run now"** in the admin.

**Why an external scheduler must be pointed at `wp-cron.php` and never at (2).**
The ping endpoint calls `run()` directly, so it runs this plugin's jobs and
nothing else. `wp-cron.php` dispatches WordPress's whole schedule: core's own
maintenance, every other plugin's jobs, and this plugin's among them. Under
`DISABLE_WP_CRON` nothing else dispatches that queue, so a scheduler aimed at
the ping endpoint would keep the calendar working and quietly stop everything
else on the site. The endpoint also throttles to one run per 15 minutes and
answers 204 inside that window, so an external 15-minute ping would land on the
boundary and be refused about half the time. `wp-cron.php` needs no parameter,
header or key, and never consults `DISABLE_WP_CRON`: that constant only
suppresses the spawn from ordinary page loads.

**THE ORDER THESE ARE SWITCHED ON IN IS LOAD-BEARING, and getting it wrong
means nothing runs at all.** `DISABLE_WP_CRON` stops the pseudo-cron before
anything has been proved to replace it, so it goes LAST:

1. **Create the external ping first.** Every 15 minutes, at
   `wp-cron.php?doing_wp_cron`, with no parameter, header or key.
2. **Confirm on Events > Automation that tasks are running**, from that ping
   rather than from your own page views.
3. **Only then set `DISABLE_WP_CRON`.**

Reversing 1 and 3 leaves a site with no scheduler at all, and the only symptom
is that nothing happens overnight.

**(2) stays switched on after (1) exists, and is not a second scheduler.** The
health check that sends the "tasks have stopped" alert hangs off `wp_loaded`,
deliberately not off the runner, since a monitor inside the thing being
monitored fails exactly when it is needed. `wp_loaded` fires on a `wp-cron.php`
request too, so an external scheduler drives the monitor as well as the work.
The hole it cannot close is the trigger dying while nobody visits: no request
means no `wp_loaded`, no check and no email, and no monitor inside a site can
report that the site is never visited. The nudge is a request from a site that
does have traffic, arriving whether or not the scheduler is alive, and that is
what closes it in practice.

**The Automation screen answers "is this working?" in a sentence** before any of
the machinery, in four states: working, running late (45 minutes with nothing
completed), stopped (three hours, or three failed runs), never run. The 45
minutes and the three hours are separate judgements on purpose: the longer one
decides when to wake somebody by email and must not fire on one hiccup, the
shorter one decides what to tell somebody already looking at the screen, where
being told early costs nothing.

**Two independent layers stop a double send.** The run lock is an
`add_option()` claim (`option_name` is UNIQUE, so the second run stands down),
with a 15-minute TTL so a fatal mid-run cannot stop the runner permanently and
silently. Under it, the reminder ledger has a UNIQUE key on
`(event_id, recipient_hash)` and the row is **inserted before the send**, so a
second attempt fails the insert and skips. Since 3.102.0 the hash is of a key
rather than always an address: the address for the morning-of reminder, as
before; `rsvp:ID` for somebody registered without one; `day_before|address`
for the day-before count; `digest|period|user` on event 0 for a digest. One
table, one claim, and no message can refuse another's row. The second layer needs no cooperation
from the first and holds even with the lock broken.

A send that fails is recorded as failed and **not retried**: `wp_mail()`
returning false does not reliably mean nothing was delivered, and retrying risks
the exact duplicate the design exists to prevent.

**Imported events are excluded from reminders outright.** The platform holds the
registrations and sends its own. The check is on the *presence of a source*, not
on a named platform, so a new adapter is excluded the moment it exists rather
than the day somebody remembers to add it.

---

## 5. Permissions

**THE RULE (3.110.1): a team decides which events a person has; their level
decides what they can do on those events.** A person's events are the ones
they created and the ones Team and access gives them, by a team they are on or
by name, the event's own or its series' default. Calendar admins have every
event. Levels are unchanged: what an editor or a contributor may do, they may
do on their events, the RSVP list, Details, check-in and Email registrants
included. **An editor no longer has every event.** `SFAF_Portal::user_can_edit_event()`
is the only place the rule lives; see "The event gate" below.

### The WordPress event screens are administrators' only (3.114.0)

**Everyone but a WordPress administrator (`manage_options`) adds and edits events
in caladmin.** The WordPress editor answers to `edit_posts` and skips everything
caladmin enforces: teams and levels, approval, the hybrid and waitlist rules,
the reply-to check. `SFAF_Post_Types::send_to_caladmin()` sends anybody else
from the event list, Add New and the editor (`load-edit.php`, `load-post-new.php`,
`load-post.php`, which covers trashing too) to the same place in caladmin;
`refuse_rest_write()` refuses every non-GET on `/wp/v2/uc_event` with a 403, and
`refuse_quick_edit()` refuses Quick Edit. Reading is unchanged.

**WHAT AN ADMINISTRATOR'S SAVE NO LONGER DOES.** The Location box is read-only on
every event: it showed the place name and address joined and saved that back as
the address, so each save put the name in front once more, and it could not
reach the venue or the street, city and ZIP. Schema 16
(`sfaf_migrate_location_name_repeat()`) took every leading copy of an event's own
place name off its address once, and lists the events it touched in the
`sfaf_location_name_migration` option. An FAQ answer saves through
`SFAF_Rich_Text::sanitize()`, as caladmin's does; `sanitize_textarea_field()`
had stripped every link and all formatting, and what it stripped cannot be
recovered.

### Passwords are WordPress's, in caladmin's own pages (3.109.0)

**Forgot your password?** under the sign-in form opens `/caladmin/forgot`,
which asks for an email address. `process_forgot_password()` calls
`retrieve_password()` for an address with an account, which makes the key and
sends WordPress's standard email through `wp_mail()`, and **the page that
follows is the same redirect whatever the address was**, so it cannot tell
anybody who has an account. A `retrieve_password_message` filter, added for
that one call and removed after it, rewrites the email's `wp-login.php` link to
`/caladmin/reset`, where `check_password_reset_key()` reads the key back and
`reset_password()` sets the new password, then back to the caladmin sign-in.
**Change password** on Preferences checks the current password with
`wp_check_password()` and sets the new one with `wp_update_user()`, which
re-issues the person's cookie so they stay signed in. The plugin stores
nothing. **Nothing in caladmin links to the WordPress login or profile**;
`.claude/password-pages-test.php` sweeps the source for it.

### A sign-in that ends loses nothing typed (3.110.5)

Three layers, because each catches what the one before it cannot.

1. **Drafts in the browser.** `public/js/caladmin-session.js` keeps a copy of
   every caladmin POST form that takes typing in `localStorage`, under
   `ucDraft:<screen>|<uc_action>|<n>` (`events/edit/12|save_event|0`), as
   somebody types, clicks and every five seconds. Never a password, a file, a
   nonce, `uc_action` or the referer. A copy that matches what the page drew is
   deleted rather than kept. Opening a screen with a copy that differs offers
   **Restore what you were typing?**; Restore reloads with `?uc_restore=1`,
   and the copy is applied when the script runs, which is **before the footer
   scripts**, so TinyMCE and portal.js start from the restored values instead
   of being written into after they have drawn. The copy is cleared only by
   Discard or by the server: a post that passes the nonce sets the
   `uc_draft_done` cookie naming the draft the form carried in `uc_draft_key`,
   and the next page deletes it. Drafts older than fourteen days are pruned.
2. **The check before a post.** Every caladmin POST form's submit is held,
   in the capture phase and before portal.js's own handlers, while admin-ajax
   `sfaf_caladmin_session` is asked whether the person is signed in and
   whether this form's `uc_portal_<action>` nonce verifies. Signed out: the
   caladmin sign-in with `redirect_to` the screen plus `uc_restore=1`. Signed
   in with a stale nonce: straight back to the screen with `uc_restore=1`.
   Good: the same submit is replayed with the button that was pressed, and
   further submits pass unasked for two minutes. **Only a clear no stops a
   post**: an unreadable answer or no answer lets it go, and layer 3 is under it.
3. **The session-ended page.** `dispatch_post()` answers a stale or missing
   nonce, and any non-sign-in action from somebody signed out, with
   `session_ended()`: caladmin's sign-in layout, the sentence, and Sign in to
   `session_return_url()` (the posted `_wp_http_referer`, then the browser's
   referer, then the screen, only ever a caladmin address). Nothing in the post
   is acted on. The CSV exports use it with the download sentence. A request
   carrying `uc_ajax` gets the same sentence as JSON with a 403.
   `.claude/session-ended-test.php` reads every `case` out of `dispatch_post()`
   with the tokenizer and posts each one three ways.

**The sign-in returns to the screen.** `login_return()`: a `redirect_to` that
is a caladmin address, or the screen somebody was on when they were shown the
sign-in. Anything else goes to the dashboard.

**The keepalive.** Every ten minutes while a caladmin page is open the same
endpoint is asked with `keepalive=1`, and `extend_sign_in()` renews a sign-in
with under twelve hours left. **It renews the same session**, moving the
session record's expiry and reissuing the cookie over the same token with
`wp_set_auth_cookie( $uid, $remember, is_ssl(), $token )`, because a nonce is
tied to the session token and a fresh sign-in would break every form open in
every tab. Remember me is read from the session's first length (over three days
means yes) and stored as `uc_remember`.

**So an open caladmin tab never signs out on its own** (3.110.5). 3.112.0 made
a tick wait for a click or keystroke in the last thirty minutes; that is set
aside with the rest of 3.112.x (§8).

### Leaving the editor with unsaved changes (3.113.2)

**Before 3.113.2 nothing warned.** caladmin had no `beforeunload` at all; the
WordPress editor warned about the title and the text, as WordPress does, and
not about this plugin's meta boxes. The browser draft above was the only net.

- **caladmin, in `caladmin-session.js`**, for forms carrying
  `data-uc-leave-warn`: the event form on Add event and Edit event. It warns
  when an input, change or click has happened in the form AND its fields differ
  from what the page settled on after `load` (or, for an edit before `load`,
  from what the server drew). Changed and put back is not unsaved. A rich text
  editor counts through `syncEditors()`; a restored draft is unsaved from the
  start. `window.ucSession.unsaved()` is the same answer, for the checks.
- **What ends it**: a submit of the event form that nothing cancelled (a
  window listener, last to hear it), the Delete form (`trash_event`), and this
  file's own redirects. **Approve, Reject, Cancel event and a FAQ set's form do
  not**: they post their own forms and the event form's changes are lost, so
  they warn.
- **WordPress, in `admin.js`**, on `post.php` and `post-new.php` for
  `uc_event`: a trusted input, change or button click inside one of this
  plugin's meta boxes, until the classic form is posted (not to Preview's tab)
  or the block editor finishes saving its meta boxes. No snapshot there, so a
  change put back still warns.
- **The words are the browser's.** `returnValue` is set to "Your changes will
  not be saved.", but every current browser shows its own sentence instead.
- `release-31132-live.php` drives the caladmin half in Chrome with dispatched
  events, which is why that half does not ask `isTrusted`; the WordPress half
  is `TESTING.md`'s.
- **A browser check that changes a field on an editor page must switch the
  warning off** before Chrome closes the page: headless Chrome can stall on a
  leave prompt nobody answers, and the check then hangs until the guard ends it
  at 900 s (`release-3113-live.php`, found in the 3.113.2 suite). Both probes
  that do it open with a capture `beforeunload` listener that calls
  `stopImmediatePropagation()`; copy it.

**What a restore cannot do.** It fills the fields the page drew. A repeater row
added in the browser and never saved (a FAQ, a question, an extra date) is not
drawn again, so its fields have nowhere to go. With scripting off there is no
draft, and the session-ended page's promise to restore is not kept.

### The logos come from SFAF's own site (3.109.0)

The sign-in pages show the wide logo and the sidebar the stacked one,
`SFAF_Portal::LOGO_WIDE` and `LOGO_STACKED`, both from resources.sfaf.org and
never copied into the plugin. **The wp-admin Logo setting (`brand_logo`) was
removed in 3.110.0**, its field, uploader and styles with it: caladmin had been
its only reader and stopped reading it in 3.109.0. A value already stored in
`uc_settings` goes the next time Settings is saved, since that option is
rebuilt wholesale.

### Calendar users, and what Approval is (3.110.2)

**Users and Permissions is a table**, one row a person, alphabetical by last
name, searched by name or email as you type: Role, Approval, their teams as
pills, Save and Remove. Each row's controls post to a form of their own by the
`form` attribute. Save stays off until something in its row changes.

**Approval and Contributor categories apply to contributors and nobody else.**
`contributor_status()` is asked only for a contributor (an admin's or editor's
event is published as they save it), and `allowed_categories()` only narrows a
contributor's choices. So a contributor's row shows both, and anybody else's
draws them hidden and disabled: they post nothing, and `save_user_role()`
writes each only when it arrives, so a value set while somebody was a
contributor waits, unchanged, for them to be one again.

### Two concepts, deliberately separate

**ACCESS** derives from `manage_options`, asked first, in
`SFAF_Portal::get_role()`. A WordPress administrator has full calendar access
and the stored record **cannot reduce them**. Below that, `_uc_calendar_role`
holds one of `admin` / `editor` / `contributor`; any other value is no access.

This order is a fix. It used to read the meta first and fall back to
`manage_options`, which meant an administrator who added himself on the Users
screen so he could join a team got the form's default level written against his
account and was then held to it. His WordPress role was never touched; the
calendar simply stopped believing it.

**VISIBILITY** comes from *having a calendar user record at all*, which is what
Users and Permissions creates. Only people with a record appear in the
notification picker and the team picker.

### The event gate: one function, asked by every route

Since 3.35.0 **`SFAF_Portal::user_can_edit_event( $user_id, $post )` is the only
answer to "may this person edit this event"**, and every route that reads or
writes an event, or reads its registrations, asks it. Not a check per route:
four of the five defects below were routes that *had* a gate and had the wrong
one, which is what a second copy of a rule produces.

It answers in this order, and the order is the design:

1. **A calendar admin**, `get_role()` answering `admin`, which resolves
   `manage_options` first. Nothing below can reduce this. (3.7.0; until
   3.110.1 this step was `user_can_view_all()`, admin OR editor, and an editor
   had every event.)
2. **The organizer**, which is `post_author` and nothing else. There is no
   second field to keep in step and no snapshot. It never changes implicitly;
   only the reassignment on the Users screen and WordPress itself move it.
3. **Team and access names them** (`SFAF_Access::names_user()`): a team they
   are on, or their name, on the event or, when the event keeps nothing of
   its own, on its series' default. Only after `get_role()` confirms the
   person has calendar access at all.

**`user_can_view_all()` NO LONGER ANSWERS ANYTHING ABOUT AN EVENT (3.110.1).**
It is the level that may manage the calendar's structure: series, categories,
venues, organizers, FAQ sets. A screen about the whole calendar's
registrations, the unscoped RSVP list and its export, Email Opt-ins (whose
rows name a registrant and their event) and the orphan note, asks
`is_admin_role()`. `SFAF_Portal::user_event_ids()` lists a person's events by
asking the gate of each, for My events, the dashboard's counts and recent
activity, so no list holds a rule of its own. It primes every post, its terms
and its meta first (3.125.0): the gate reads the author and the series term,
and without that it was two queries per event on the site on every page load
for anybody but an admin.

**The Events list's filters (3.125.0)**: search, Categories, Series, Organizer,
status and From and To, each added to the query rather than replacing
another. An event is in a date range when any of its days is (`_uc_end_date`
for an imported multi-day event). A range reaching outside Upcoming or Archived
shows All, and the tabs drop a range that would do that to them.

**A date range is never a meta_query (3.128.0).** postmeta indexes `post_id`
and `meta_key` separately, so every meta join on an event reads all of that
event's meta rows to find one key. The range as meta_query clauses was an OR
over two keys, a `to` clause and the tab's clause, each a join with CAST, across
every event once the tab went to All: over 20 seconds for an admin on the site,
2.7 s on a modelled 6,000 events on MySQL 8.4. `SFAF_Portal::range_event_ids()`
asks postmeta by key alone, end dates through a subquery by key, comparing the
stored Y-m-d text, folds in Upcoming or Archived, and hands WP_Query `post__in`,
crossed with a person's own events: 0.04 s on the same data. The date still
orders the list through `meta_key`, now a join over only the events in range.

That third order matters and is not defensive tidiness. A team is a name and a
set of user ids, and the `$offered` guarantee means it may legitimately hold
somebody with no calendar record: a person added so they could be mailed, or one
whose access was withdrawn while their membership stayed. Answering *true* for
them would be worse than useless, because they cannot pass the portal's entrance
gate, so every link the answer produces opens a "Denied" page. The pre-event
summary asks exactly this question to decide whether to send such a link. That is
defect five below, rebuilt out of new parts.

**The digest reads this gate (3.102.0)**, twice: once to decide which events a
person's digest lists, and again per event inside the builder to decide whether
it links to that event's registrations. It is a list sent to a person, so it
asks exactly what a caladmin screen would, and a filter on Preferences can only
narrow the answer.

**Team membership is live.** Nothing is copied onto the event, so joining a team
grants access to every event that team already owns and leaving removes it, both
without touching any event. The same holds for a person named on an event and
for a series default: the next page load reads them afresh.

### Team and access (3.110.1; "Who can edit this" until then)

**One card on Add event and Edit event alike**: the organizer, any number of
teams (`_uc_event_teams`; two until 3.113.1) and people by name
(`_uc_event_people`, anybody with calendar access, up to
`SFAF_Access::MAX_PEOPLE`), and the tick that also puts the teams on the
notification list. The series screen has a **Default team and access**
(`_sfaf_series_access_teams`, `_sfaf_series_access_people`).

- **The series default is inherited, not copied.** An event with nothing of its
  own follows its series as it stands today. `SFAF_Access::set()` stores
  nothing when the choice equals the series default, and otherwise marks the
  event's own with `_uc_access_own`, so an empty choice can be its own too. An
  event from before 3.110.1 that holds teams with no marker keeps them as its
  own. On Add event the ticks follow the series dropdown until touched.
- **Who may change it**: a calendar admin, or an editor on an event they have
  (`may_assign_access()`). A contributor gets the separate read-only render.
  A series default gives away every event in the series, so it is changed
  only by somebody who has them all (`can_manage_series_events()`, which asks
  the gate of each); the same check guards the series screen's schedule
  actions and series removal, which write those events.
- **Apply to all upcoming events in this series** (3.110.2), a tick under the
  series default: the series' upcoming events that keep their own Team and
  access gain the default's people and as many of its teams as fit under the
  two-team limit, keeping what they had (`SFAF_Access::apply_series_to_upcoming()`).
  An event that follows the series has the default already and is not
  touched. No other series default has ever offered this: categories,
  organizers and the FAQ set are copied once on joining and reach only events
  that join afterwards.
- **A team named by a series default cannot be deleted**: the refusal names the
  series, beside the existing refusal naming events.
- **Notification teams grant nothing.** `_uc_notify_teams` stays a separate key
  for the reason below; 3.110.1 was asked to make it grant access and kept it
  apart on Mark's decision, because it would have handed every team ever chosen
  for email the RSVP lists of those events on the day of the update. Same resolve-at-read-time rule teams already followed
for notifications, and the reason a team is a set of ids rather than a snapshot.

**An event may name any number of teams** (two until 3.113.1, when the limit
was removed), in `_uc_event_teams`. That is a
**different key** from `_uc_notify_teams`, deliberately and permanently. Reusing
the notification key would have made this a retroactive permission change: every
event that had ever named a team for notification would have granted that team
edit access the moment 3.35.0 was activated, on data entered when the field meant
something else, with nobody asked and nothing said. Access starts empty on every
existing event.

**Notifications do not follow access.** Assigning a team grants access and
nothing else; a separate checkbox, off by default, also puts it on the
notification list. A team generally wants to log in and read who has registered,
not receive an email per registration. The organizer is always notified.

**Only somebody who can already give access away may assign a team**, so the
control asks `may_assign_access()` on both the renderer and the save: a
calendar admin, or an editor on an event they have (3.110.1). A contributor gets a
separate read-only render naming who has access, not a disabled input: a disabled
input is a control that posts nothing today and posts something the day somebody
removes the attribute.

**Registrations follow the same gate, scoped.** `/caladmin/rsvps?event_id=N` and
its CSV export ask the event gate; unscoped, both are an admin's alone
(`is_admin_role()`, since 3.110.1; `can_view_all` before, which let an editor
read every event's registrations), because "every registration on this site"
is not a question about any event and no team owns it. This also widened the scoped view to a contributor reading their own
event's registrations, which is deliberate: the alternative is a second rule
saying team members may read an event's registrations but the person responsible
for it may not.

**My events and All events (3.110.1).** My events is a person's events, as the
gate decides them; for an admin, who has every event, it stays the literal
author filter, so an empty filtered My events offers the same search over All
events (3.125.0). All events lists everything; for anybody but an admin the page
is split, their own events in the full table and everybody else's in
`public_events_table()`, whose only link is the event's public page, in a new
tab, when it is published and not private. A request for the editor, the RSVP
list or its export of an event that is not theirs is sent to that public page
(`send_to_public_page()`), or shown nothing when there is none. Picker
visibility still requires a calendar record. **The choice is remembered per
person** (3.151.0, user meta `_uc_events_scope`): a scope in the address
wins and becomes the remembered one, on Events and the Dashboard alike.

**Keep my place (3.151.0).** Each caladmin list (Events, Pending, the RSVP
page, Images, Series) remembers, per person, the arguments it was last drawn
with (`place_keys()`, user meta `_uc_list_place`), taken by the router on
every GET of the list itself and never of an event's own screen; the Events
live search fetches the same address, so it counts. **`redirect()` lays every
redirect to a list over that place**, so every action returns to it; what the
redirect says wins, a redirect naming another view leaves the remembered page
behind, and the RSVP page's place counts only for its own event. An action on
one event lands on its row (`#uc-event-<id>`, a `scroll-margin-top` clearing
the sticky bar); a bulk action on the first ticked. Back from Edit event, the
scope dialog, the RSVP page, a deleted event and a series is `place_url()`.
A page past the end, after a removal, is the last page. Two tabs on one list
share one place: the last drawn wins. A search that narrows a list in the
page and never reaches the address (Users & Teams, a series' list, the RSVP
page) is kept in the tab's `sessionStorage` on a post and put back once
(`data-uc-keep-search`). The bulk category message's name travels as
`cat_name`, since `cat` is the list's own filter and is kept.

### Events with no organizer

An event whose organizer has lost calendar access is editable by calendar admins
and nobody else, and nothing used to say so. Two defences, because the two ways
it happens are different:

- **Removing somebody on Users and Permissions refuses to finish** while they
  organize anything. It names the count, lists the events, and asks for a new
  organizer, who must be somebody with calendar access. Same shape as refusing to
  delete a team that is in use. This is the deliberate path and produces the good
  answer, because a person is present who knows who should take the work on.
- **WordPress's own Users > Delete bypasses all of that**, and it is the normal
  way staff leave. `SFAF_Orphans` runs a check once a day from the ordinary
  runner and emails every calendar admin, naming the events and linking to each.

It **alerts on change, not on state**: a message goes out when the set of
orphaned events differs from the set last reported, and never otherwise. The same
list every morning is noise, noise gets filtered, and then the one that mattered
is filtered too. Four days of the same three events is one email; a fourth
appearing is a second naming all four; everything being fixed is a third saying
so. A daily check rather than a `user_deleted` hook because a hook fires once, at
a moment nobody is watching, and cannot see the second cause at all: a calendar
record withdrawn while the WordPress account stays.

**Upcoming events only (3.113.2).** `orphaned_events()` skips an event whose last
day (the end date when later, else the date) is before today; an undated one is
kept. Trash, Dismissed and deleted events were never in its query. The all-clear
is the same set going empty, so it says none of the events "needs a new organizer
now" rather than that they were given one: an event can leave the list by taking
place.

So an administrator who has not added themselves has full access and does **not**
appear in pickers, and that is correct: **a picker is a list of the people who
work on this calendar, not a list of everybody who could.** 3.14.0 got this
wrong and "fixed" missing administrators by widening the picker, which quietly
made the two questions one list. The real fault was that nothing recorded which
question the picker asks.

Access is never written as a side effect. No `set_role`, `add_cap` or
`wp_capabilities` write except from a control whose only purpose is that.

### A submission's reviewers (3.111.0)

**A staff request or community submission is reviewed by the admins and by the
editors on its review team.** `SFAF_Submissions::reviewers()` is the one answer,
asked by the Pending queue, the "new submission" email and the approve and
reject routes (through `may_review()`, which answers yes for a calendar admin
first).

- **The review team comes from the submission's organizer.** With no organizer,
  nobody but the admins. With one, the default teams of the submission's series
  (Team and access) where it has any, else every organizer's **Review team**,
  chosen on the Organizers screen (`_sfaf_review_team` on the term).
- **Editors only.** A contributor on the team reviews nothing; an admin reviews
  everything and is never in the list. Read live, like every team.
- **The email adds them, never replaces anybody.** `arrival_recipients()` is
  `alert_recipients()`, as it was, then each reviewer's own address. A
  reviewer's copy links to their row in Pending rather than the editor.
- **A reviewer's Pending is a separate renderer** (`render_review_queue()`): only
  their submissions, what was sent read-only, and Approve and Reject with the
  same dialogs, routes and notices as an admin's. No imports, Fetch, bulk bar,
  Dismiss or Add to venues, and **no Edit link: reviewing a submission does not
  make it their event**, so the event gate is unchanged. A submission the
  publish rule holds waits for an admin.
- **The dashboard says "To review" with the count** for an editor who has any.
- **A team named as an organizer's Review team cannot be deleted**, and the
  refusal names the organizers.

### No registration count on a public page (3.111.0)

**The event page, list cards, the month grid, the sidebar and the embed payload
say Register, Full, Join the waitlist or Register on another site, and never a
number.** The capacity bar, "8/20 spots filled", "N registered" and "12 of 20
spots left" are gone, and the registration response no longer returns the
count, so the modal cannot draw one. Counts stay in caladmin and in staff
email. The reason is the one at the end of this section: the size of a group is
itself worth not saying.

### This is a known weak point. Five defects, same family.

Five separate times, attendee data or a destructive action has been found behind
the wrong gate. **Treat any new screen, route, export or email link that touches
registrations as guilty until the gate is named.**

1. **The `/caladmin` registrations screen was ungated** (found 3.5.0). It relied
   on not appearing in the sidebar, which is not a permission. A contributor who
   typed the URL could read every registration on the calendar.
2. **The dashboard leaked registrant names.** Two of its seven elements ignored
   access level: Total RSVPs counted every confirmed registration on the
   calendar, and Recent activity read the whole registration table, which is
   the worse of the two, because it *names people*. A contributor read that a
   named person had registered for an event they cannot open or edit.
3. **`uc_export_rsvps` was gated on `edit_posts`.** It was the download link on
   the WordPress RSVP page, so any Author on the site could fetch the full
   registration list as CSV by calling it directly. Removed with its screen.
4. **`POST /sfaf-calendar/v1/rsvp` had `permission_callback => '__return_true'`**
   was an unauthenticated public write. Nothing had ever called it; it had also
   been broken since 3.26.0. Being broken is the proof nobody called it, not the
   reason it was removed. A public write path that nothing uses is not made safe
   by being broken.
5. **The registration alert and the pre-event summary emailed gated links to an
   ungated list** (3.26.0, 3.26.1). See §4.

The standing consequence: **a permission-sensitive view gets a separate
renderer, never a flag.** A method with no capability to leak cannot leak:
absent columns rather than hidden ones, nothing clickable, widening stated
explicitly.

The second standing consequence, from 3.35.0: **one function answers the
question, and a whitelist proves every route asks it.**
`.claude/event-access-test.php` names every route that reads or writes an event
or its registrations together with the gate it is allowed to use, and fails in
both directions: a route in the source that is not on the list, and a list entry
whose route has gone. Being right today is not the property being protected. It
also sweeps for a `post_author` comparison written anywhere outside the gate,
which is how a second and quietly different answer gets into the codebase.

`.claude/route-gate-inventory.php` is the companion that does not fail: it prints
what each route requires, for a person deciding whether a gate is the *right*
one. No script can answer that, and four of the five defects above were routes
that had a gate.

Two supporting rules that came out of the same family. Attendee data is **not
searchable and cannot become searchable by accident**: `SFAF_Search` whitelists
what to include rather than listing what to skip, so a field added later is
unsearchable until somebody adds it deliberately. And registrations are reached
only from the event they belong to.

**On why this matters more than usual here:** this calendar carries HIV,
substance use and trans health programming. The *size of a group* is itself
worth not saying.

---

### Deleted events, and who may bring one back (3.146.0)

Deleting an event is `wp_trash_post()`, from every path: the editor's Delete,
a date taken off a schedule, a series deleted with its upcoming events.
`SFAF_Deleted` (`includes/class-sfaf-deleted.php`) records who and when on
`trashed_post` (`_uc_deleted_by`, `_uc_deleted_at`), so no path can forget. A
scheduled job deletes as nobody, stored as 0 and shown as "Not recorded", like
an event deleted before 3.146.0.

- **The Deleted tab** on Events, after Archived and Removed at source, is its
  own renderer (`render_deleted_events()`), never a flag on the events table.
  Every calendar user sees every deleted event's title, who deleted it and
  when. The title links, and Restore is drawn, only where the one gate,
  `user_can_edit_event()`, says the person has the event. Rejected
  submissions are trashed too and are not listed: they are Pending's.
- **A deleted event opens read only** (`render_deleted_event()`): the editor is
  not drawn, and `save_event` refuses a deleted event, so nothing is saved
  onto the trash. **Restore** (`restore_event`, the gate) untrashes it as a
  draft and lands on the editor.
- **Sixty days for calendar events only.** WordPress's daily
  `wp_scheduled_delete` empties the trash past `EMPTY_TRASH_DAYS` (30 unless
  the site says otherwise). While it runs, `SFAF_Deleted::hold()` refuses it a
  `uc_event` trashed under 60 days ago, on `pre_delete_post`, and nothing else;
  `purge()` runs after it and deletes the calendar events past 60, which also
  covers a site whose own period is longer. Any deletion outside that job is
  never held.
- **A started event with any registration row, any status, or an attendance
  number (How many attended?, or a count entered in count mode, 0 included),
  cannot be deleted (3.152.0).** `SFAF_Attendance::refuse_trash()` on
  `pre_trash_post` refuses
  every path, caladmin's and WordPress's own (WordPress's bulk Trash shows its
  error page). Edit event offers no Delete and says why; the Events list shows
  a padlock in place of Remove; `trash_event` refuses with `delete_kept`. An
  upcoming event, or a past one with no registrations and no number, deletes as
  before.
- **A series with a past event cannot be removed (3.152.0)**: one published or
  private, dated before today, canceled or not (`SFAF_Series::has_past_events()`).
  The series bar shows "This series has past events, so it cannot be removed."
  where Remove series was; `series/remove` says the same and offers nothing;
  `remove_series` refuses with `series_has_past`; `SFAF_Series::remove()`
  refuses; and `pre_delete_term` stops WordPress's own term screen with that
  sentence. A series with only upcoming or draft events is removed as before.
- **What still removes attendance data, left as it is**: the 60-day purge
  deletes an event trashed before 3.152.0 with its meta (an entered count, the
  box); its registration rows stay in `wp_uc_rsvps`, the title snapshotted.
  Removing a registrant cancels the row, kept with its check-in time but no
  longer counted as attended, and a typed count is not recounted. Pending's
  Delete permanently deletes
  only a dismissed import or a rejected submission. No fetch writes the three
  keys, and the plugin has no uninstall step, so removing it deletes nothing.

### Change notifications (3.146.0, "Team admin" until 3.148.0)

A team's admins are members ticked under Change notifications on Users & Teams
(the label until 3.148.0 was "Team admin"; the code still says admins), stored as
`admins` beside `users` in `sfaf_teams`, read through `SFAF_Teams::admins()`.
**An admin is always a member**: `all()` intersects them, and every path that
takes somebody out of a team (`save()`, `set_for_user()`, `forget_user()`)
drops them as its admin too, so putting a person back does not quietly make
them an admin again. `save()` takes the admins under the `$offered` guarantee,
like the members: a stored admin the form did not show is kept.

Being a team admin grants nothing. It decides only who is emailed by
`SFAF_Team_Alerts` (`includes/class-sfaf-team-alerts.php`) when an event the
team has under Team and access, its own or its series', **gets a new date or
time, title or location, or is canceled, deleted or restored**:

- **Read before the first write, whichever screen writes.** The first write to
  an event in a request (`pre_post_update`, the pre-write filters on its `_uc`
  meta, `wp_trash_post`, `untrash_post`) takes a snapshot; shutdown compares,
  once, after everything the request wrote. The facts are `movable_facts()`'s,
  as a person reads them, so a time stored differently that prints the same is
  not a change.
- **Who and before and after**, "Time changed from 6 pm to 7 pm by Maria.",
  and a link to the event; one email per person, a group edit across dates
  listing them all.
- **Never about their own change; only changes somebody signed in made**: a
  scheduled job or an import sends nothing, there being nobody to name. A new
  event sends nothing. Only to a team admin the gate admits, so every link
  opens.
- **It says why** (3.148.0): "You're getting this because you get change
  notifications for Ops and Events.", naming every team of that event the
  person gets them for (`teams_for()`, `why_line()`, AP style, no serial comma).

## 6. Built but never exercised

Be honest about this in any hand-off. Almost everything in this plugin has been
**statically verified and never executed** in the situation it was written for.

**PROVED ON 2026-08-18, AND IT WAS THE MOST VALUABLE UNVERIFIED THING HERE.** A
morning-of reminder went out **unassisted at 6:58am** against real
registrations. That settles the scheduled path end to end in one observation:
cron fired without a person, the reminder pass found the event, the send-once
ledger let it through, the 6am timing rule held, and the mail left the server.
Everything downstream of "does the unattended path work at all" is a
**reliability** question from here, not an existence one.

**AND TWO MORE WERE SETTLED ON 2026-09-03.**

- **The one-time import RAN.** Not a dry run: 287 drafts across 32 series exist
  on the site and were read and accepted. It ran out of order and twice,
  followed by two partial clears, and the outcome was still correct, which is
  worth recording because it is evidence about the clear's spare rules rather
  than about the happy path. See §3.
- **The updater completed a real cycle.** 3.70.1 and 3.71.0 were released, the
  Plugins screen offered 3.71.0, and it installed. So the whole arrangement,
  the release asset naming, the version comparison, the twelve-hour cache and
  WordPress's own update UI, is proved rather than reasoned about.

**Still never run in production:**

- **The pre-event summary has never been seen.** The morning-of reminder is its
  sibling and is now proved; the two-hour summary needs an event with somebody
  registered and a mailbox being watched, and that has not happened.
- **The external scheduler has never driven a run.** What fired on 2026-08-18
  was the page-view nudge and visitor traffic. The cron-jobs.org ping does not
  exist yet, so `DISABLE_WP_CRON` is not set and the pseudo-cron is still what
  the site depends on. See §4 for the order that has to be followed.
- **No email has been confirmed as RECEIVED.** One has demonstrably been sent,
  which is a different fact. Whether Postmark forwards Reply-To, and whether a
  `text/plain` part arrives at all, are properties of the transport visible only
  in a received message. `send_test()` exists to find out and the answer has not
  been recorded.
- **Neither import adapter has been observed running unattended.** GFMP and
  Eventbrite have been exercised by hand; the hourly fetch path has not.
- **The bulk publish has been seen, and its per-row ticks have not.** The 3.71.0
  all-or-nothing button was pressed on a real series and read correctly. 3.72.0
  put a tick on every eligible row, so what is unexercised is now the narrowing:
  that unticking two publishes the rest and leaves those two alone.

**Tested only by their author, once, by hand:** most `/caladmin` workflows.
Event creation and editing, the schedule editor, bulk edits across a recurrence
group, the pending queue, teams, venues, categories, private events. There is no
second user, no QA pass, and no automated coverage of the portal.

**Dormant on purpose, not dead:** the satellite REST feed. With no key it
returns 403, and that reversal is what makes clearing the key a safe way to turn
it off. **It carries no registration count since 3.110.2**: `SFAF_Sync::event_to_array()`
had `rsvp_count`, nothing read it, and a count is registration data that has
no business leaving the site. `.claude/team-access-test.php` asserts the payload
has none (plant C). Its multi-day fields (3.112.1) are set aside with
multi-day events (§8).

What *is* actually proven: the PHP linter and the callable audit run on every
build (see `CLAUDE.md` §2), and the committed test scripts in `.claude/`: the
recurrence cross-check, the email render test, the private-events whitelist, the
date sweep, the rendered parity tests, the embed width probe.

### The events a save cancelled, and why the list of them is short

**THE BUG IS FIXED AND THE DAMAGE IS NOT, WHICH IS WHY THIS IS HERE RATHER THAN
IN THE HAND-OFF.** Between 3.36.0 and 3.40.0 a save could cancel an event on its
own, and each affected event reinstates from its cancel card. That part is
ordinary.

**THE PART THAT OUTLIVES THE FIX IS THAT THE CANCELLED LIST IS NOT THE WHOLE
LIST.** A second save silently un-cancelled an event, so an event that was
wrongly cancelled, mailed its registrants, and was then saved again looks
untouched today. **`_uc_cancelled_at` is the timestamp of the save that did
it**, which is the only handle on the set: an event whose cancellation
timestamp falls in that window and which is not currently cancelled is one of
these.

**The emails cannot be unsent.** Whoever was registered was told the event was
off, and reinstating it now sends the "back on" message from 3.73.0, which is
the right thing and is not a correction of the original.

**Why this is durable.** It is a property of the data this calendar holds, not a
thing in flight: it will still be true in a year, it will still be true after
every affected event is found, and anybody auditing cancellations needs to know
that a clean cancelled list does not mean a clean history.

### Four things that need somebody outside the code

**Kept here rather than in the hand-off because none of them is about the
current situation.** Each has been true for several releases and will go on


| | What is needed | What happens meanwhile |
|---|---|---|
| **The GFMP campaign image** | The field name that carries it, found by running the `[PROBE]` in `class-sfaf-gfmp.php` against a real response | Every imported campaign shows the category placeholder instead of its own picture |
| **The Turnstile keys** | Both the site key and the secret, in Settings | There is no widget at all on either public form, so neither has a bot check |
| **The Cycle to Zero series** | Somebody to create it | The community form's address is that series' slug, so the link a submitter is given resolves to nothing |
| **The test event** | A decision about post 60379 | It is live, `pending`, and badged Community submission |

**The first two are pairs and neither half is useful alone.** A Turnstile site
key with no secret is a widget that cannot verify; the probe's answer with
nobody to map it is a field name in a log.

## 7. The lessons that cost time

### 3.112.x failed from the office, the cause is not known, and 3.113.0 starts again from 3.111.0

**What was seen**: sfaf.org/calendar failed on 3.112.0, and again on 3.112.2,
from the office network and never on 3.111.0. Both embed requests got no status
at all: "Initial connection" ran 15 s (embed.js's own timeout) with no SSL
phase, so the TCP connection never opened and no PHP ran for them. A phone on
mobile data loaded 3.112.2 at once; resources.sfaf.org opened at once in a new
tab while the embed failed. **Rolling back to 3.111.0, itself an install and a
Purge All, cured it at once, twice.**

**What 3.112.2 believed, and why it was wrong.** It took the cause to be cost:
a block with no `filters` attribute went from 24 queries to 397 because 3.112.0
gave it the Location row, read one event at a time, and slow builds were taken
to trip a per-IP limit on the host. 3.112.2 removed the cost and failed the same
way, and the sfaf.org/calendar block had only gone from 80 queries to 94. **The
per-IP limit was never seen**; it was listed as measured and was inference (§1).

**What the code does and does not show**, compared release against release:
3.112.0 sends the same requests from an office browser as 3.111.0 for this
block (same URLs, no new headers, no preflight; its new parameters are dropped
when empty), no new polling or background fetch on any screen, and nothing that
contacts the office network. So whatever 3.112.x does to the office's new
connections is not visible in the request list; the host's or the office's
logs would show it, and nobody has read them.

**What 3.113.0 does about it**: builds from 3.111.0 and brings 3.112.x back a
small group at a time (§8), and **proves each release leaves the public
calendar as 3.111.0 had it until a release means to change it**:
`embed-identity-test.php` runs one probe in 3.111.0, exported from git, and in
the tree being built, and compares every registration, task, embed answer and
header, the shortcode and every public file.

**The lessons**:

- **A fix that does not cure the symptom disproves its cause.** 3.112.2 shipped
  the cost fix as the cause because the arithmetic fit, and nothing was
  measured on the failing path. Look for what changes with the version on the
  path that fails, here a connection that never opens, before explaining it.
- **An inference written into the "measured" list is read as measured.** Say
  which is which where it is written down.
- Still true from 3.112.2: a loop over events that reads per event is a query
  per event the moment the ids came from a `fields => ids` query, which primes
  nothing. Prime with `update_meta_cache()` and `update_object_term_cache()`, or
  query whole posts, and count a public build's queries before shipping it
  (`embed-budget-test.php`, set aside until Location returns).

These are recorded because each cost more than one build and each recurred.

### Read these four before a first change

Standing hazards rather than lessons from one defect, and they were in
`HANDOVER.md` until 3.54.0, which is the wrong file: none of them is about the
current situation and all four will still be true in six months.

- **Approving a submission sends registrant data outside SFAF, ticked by
  default.** The second tick puts the submitter's address on the event's
  notification list, so they receive the **registration alert** naming whoever
  just registered AND the **morning-of summary listing every registrant by name
  and email address**. This is deliberate and is right for the person running
  the event, but it means the name on that prompt decides who sees a list of
  people who signed up for an HIV testing or trans health event. Read it before
  pressing Approve. §1 carries the reasoning.
- **Only Add event and Edit event warn about unsaved work (3.113.2).** On every
  other caladmin screen, close a tab or follow a link mid-edit and nothing says
  so. Since 3.110.5 what was typed is kept as a browser draft and offered back
  on the next visit to that screen (§5), but a repeater row added and never
  saved is still lost. This is also why a
  control that creates something is a field on the form and never a button that
  posts; see "Create-from-the-editor is a field, never a button".
- **A cancelled event is still `publish` with a date**, and teams are an access
  model rather than a snapshot. Anything querying events has to ask
  `SFAF_Cancellation` as well as the post status, and anything deciding who may
  edit one has to go through the single gate. §4 and §5 before touching a query
  or a route that reads one.
- **The confirm, unsubscribe and cancel pages are documents this plugin writes
  itself.** They are handled on `template_redirect`, so `wp_enqueue_scripts` has
  not run and `wp_head()` is never called. A stylesheet cannot be enqueued onto
  them and a theme cannot reach them. `sfaf_notice_page()` is the one renderer
  all three use, and it was two until 3.55.0: the cancel page was still going out
  through `wp_die()` with no stylesheet three releases after the follow page was
  fixed, which is what a second copy of a document shape costs.
- **Weglot is a separate, site-wide plugin, and the calendar only hides its
  switcher.** It appends the control after `</html>`, which every browser
  reparents into `<body>`, so it floats over any document the site emits
  including the ones this plugin writes. Suppression is scoped to
  `body.uc-portal`, `body.uc-notice-page` and `body.uc-calendar-page`, and an
  unscoped rule in either stylesheet would take the switcher off pages that have
  nothing to do with the calendar. Nothing here detects, sets or translates a
  locale, and 3.16.0 is why that sentence is written down.

**A heuristic that was right about its own case and wrong about everybody
else's.** `looks_like_a_filename()` blanks a picture's title when it matches the
file it came from, which is exactly right about the titles WordPress derives on
upload and is a GUESS about titles a person typed. The guess fails in the
commonest case there is, because a well-named file is usually named after the
picture: "Cycle To Zero" on `cycle-to-zero.jpg` was thrown away.

**The cost was that the remedy did not work.** 3.76.0 answered "the picker shows
file names" by adding a name box to the Images screen, and somebody could type a
name there, save it, and watch every picker go on showing the file name. Two
releases of a correct diagnosis and a remedy that could not take effect.

> **WHERE A HEURISTIC GUESSES AT INTENT, RECORD THE INTENT INSTEAD.** The
> question was never "does this string look derived", it was "did a person
> choose this", and that is a fact available at the moment somebody types it.
> `rename()` marks the attachment and the reader trusts a marked title without
> asking the heuristic at all. The heuristic stays for everything nobody has
> named, which is what it was written for. **A guess is the right tool only
> where the answer cannot be known**, and the moment a screen exists that could
> know, the guess should stop being consulted about what it produced.

**And an empty state that reads as a fault will be reported as one.** A card
showing `dsc_0043.jpg` beside one showing "Cycle To Zero" looks broken. It was
reported twice, and both times the answer was "that is the rule working". The
screen says it now, in one line pointing at the box rather than explaining the
rule, plus a marker on the cards where it is true. Same lesson as the picture
chooser showing an ungrouped list when nothing is tagged, and this is the second
time this feature has produced it.

**A layout floor set from the wrong element.** The Images grid used
`minmax(150px, 1fr)`, chosen and written down as "a thumbnail somebody can
recognise a photograph in". The widest thing in the card is not the photograph:
it is a `<select>` that has to render "Mobile Health Sites" without clipping.
Six cards across, the dropdown clipped after the word "Add", and the one thing
that control exists to show was the thing it could not.

> **A GRID'S MINIMUM IS SET BY ITS WIDEST CONTROL, NOT ITS LARGEST PICTURE.**
> A picture scales; a select, a date input and a button do not. Ask what the
> least compressible thing in the cell is before choosing the floor, and if the
> answer is "a control", the floor is whatever that control needs to be
> readable at.

**A feature built on the surface the product does not have.** 3.75.0's hover
preview went into `calendar.js`, which is the shortcode's script. **This
calendar has no front end on resources.sfaf.org: it exists only as an embed on
sfaf.org**, which runs `embed.js`, a separate jQuery-free implementation. The
markup was right, both routes call the same renderer, the test passed, and the
feature never executed anywhere a person could reach it.

> **ASK WHICH SURFACE THE THING ACTUALLY RENDERS ON BEFORE WRITING THE
> BEHAVIOUR FOR IT.** This plugin has two front-end scripts and one of them is
> the only one production uses. A feature that touches the public calendar is
> an embed feature by default, and the shortcode is the copy, not the original.
> Four of the six past faults in this area were embed-only for the same reason.

**And the test was the wrong kind of green.** `hover-preview-test.php` asserted
the top layer, the hover gate, the delay and the UA box, all correctly, all
against `calendar.js`. A test can be right about every property of a file that
is not the file anybody loads. **Where a behaviour has to exist on two surfaces,
the FIRST assertion is that it exists on both**, before any assertion about what
it does; that one is now the first thing that file checks.

**The remedy was the one this project already had.** The recurrence engine lives
in PHP and in JavaScript and is kept honest by a cross-check that slices the JS
between markers. The preview is now one block between markers in two files,
compared byte for byte by the build. A shared third file was rejected: on a
third-party page it means a second network request, injected by a script already
deriving one URL from its own src, with an ordering question attached.

**Correct behaviour that is indistinguishable from broken.** The picture chooser
groups a series' own images above the rest, and with nothing tagged it shows one
ungrouped list of everything, which is exactly what "the filter does not work"
looks like. The same shape twice over: every picture in the folder falls back to
its file name because none has a title a person typed, which is 3.65.0's rule
working, and reads as a regression.

> **A FEATURE WHOSE EMPTY STATE LOOKS LIKE ITS BROKEN STATE WILL BE REPORTED AS
> BROKEN.** Neither of these was a defect and both cost a round trip to
> establish. Where a control's output depends on data somebody has to enter
> first, either say so on the screen or ship the means to enter it in the same
> release. The Images screen got a name box in 3.76.0 for exactly that reason:
> the rule was right and there was nowhere to give it anything to work with.

**A check that could not fail, written the same day as the thing it checks.**
`.claude/palette-audit.php` was added in 3.75.0 to stop an unusable category
colour being added, and its first draft asked whether every colour had a neutral
over 3:1. Against Dark Gray and white that is arithmetically guaranteed:
clearing 3:1 against the first needs a luminance under 0.2155, against the
second needs over 0.30, and nothing is in both bands, so the worst any colour
can do is 3.44:1 at the crossover. **The check was a statement about arithmetic
and would have passed any shade anybody ever added**, while reporting in its
own summary that the palette had been verified.

> **A FLOOR HAS TO BE ONE A REAL VALUE CAN FALL BELOW.** Before writing a
> threshold, work out what the WORST possible input scores against it. If
> nothing can fail, the check is decoration and a confident summary under it is
> worse than no check, because it is what stops the next person looking.

**What caught it was the self-test, exactly as intended.** The plant was "a
colour with no neutral over 3:1", and there is no such colour to plant: the
self-test reported MISSED, which is how a checker says its own floor is
unreachable. That is the third time a self-test has found a fault in the checker
rather than in the code, after the possessive quantifier in 3.20.0 and the two
assertions `updater-test.php` had to have rewritten in 3.73.0.

**A regex that worked until the file grew.** `filter-bar-test.php` located a
button with `<button\b(?:(?!<button\b).)*?data-category="all".*?</button>` over
the whole five-thousand-line shortcodes file. Adding forty lines to that file
exhausted PCRE's JIT stack, `preg_match()` returned **false** rather than 0, and
the test read a false as "not found" and failed. Nothing it checks had changed.

> **preg_match() HAS THREE ANSWERS AND MOST CODE TREATS IT AS TWO.** 1, 0 and
> false, and false means the pattern gave up rather than the subject not
> matching. Any nested quantifier over a whole source file is a pattern that
> will eventually give up, at a size nobody can predict, and the failure arrives
> as a confident assertion that something is missing. Where the question is
> "find this literal and look at what encloses it", `strpos()` and `strrpos()`
> cannot backtrack and cannot lie.

**A rule that was right in one context, one selector along.** The month grid
hides the thumbnail in a 40px cell on a phone and sets `gap: 0` with it, because
with no thumbnail the gap is dead space at the start of the line. Both halves
are correct about the cell. The day panel below the grid puts the thumbnail
BACK, and inherited the `gap: 0`, so the picture sat flush against the title on
every phone.

> **THE TWIN OF THE CASCADE FAULTS, AND IT NEEDS THE OPPOSITE SEARCH.** Nothing
> lost on specificity and nothing was missing, so neither the cascade arithmetic
> nor the padding audit could have found it. A rule whose correctness depends on
> a condition (here, "there is no thumbnail") has to be checked in every context
> it reaches where that condition is FALSE. Ask what a rule assumes, then go
> looking for the place that assumption does not hold.

**Three ways in, and the investigation only knew about two.** The FAQ answers
were reported as "the editors do not start", and three releases were spent on
the two paths anybody could name: rows that come from the server, and rows the
repeater's Add button clones. The rows that were actually plain came from a
THIRD control nobody had counted, the FAQ set picker, which builds rows from the
same template and asks for nothing. Every finding about the other two paths was
correct and none of them was the fault.

> **Count the ways a thing can arrive before deciding which one is broken.** The
> question "why does this row have no editor" has as many answers as there are
> controls that can create a row, and a screen accumulates those one release at
> a time. Enumerate them from the code that CREATES, not from the code that
> consumes: `startAll()` could not have told anybody that a third caller
> existed, and neither could any amount of reading it.

**And the silence was the evidence.** 3.72.0 added logging to the catch around
`wp.editor.initialize()` precisely so the exception could be named, and nothing
appeared in the console. That was read as "the logging did not reach the site"
and was in fact the finding: an initialise that never happens throws nothing.
**A check that stays quiet has told you something**, and the thing it told us
was that the exception theory was the wrong theory.

**A fix that "looks like the path that works" is not a diagnosis, and 3.72.0
said so at the time.** It put the load pass through the same deferred task the
add pass used and wrote down, in the code, that this was not a claim to have
fixed anything. That honesty is what made 3.74.0's investigation start from the
right place instead of assuming the matter was closed.

**A correct rule that never reached the screen. Six times.** A component rule
written as one class, `(0,1,0)`, sitting under a host-proofing base rule written
as class plus element, `(0,1,1)`. One class does not beat one class plus one
type, so the base rule wins every property it declares and the component rule is
dead without looking dead. It has hit the sidebar nav (link teal at **2.30:1**
for two releases, under a measured contrast table that never applied), the
sidebar headings, every pill on the public calendar (`border-radius: 99px`
losing to a reset's `0`), the RSVP consent checkbox, and thumbnails. The two
conventions are each correct and collide silently.

> **Compute the cascade before rewriting.** Then pick a remedy deliberately:
> raise the component to two classes, drop the base to zero with `:where()` when
> it is meant as a floor, or *split* the base rule when its properties want
> different things (a defense stays high, a floor goes low).

**A rule that was never written at all, which looks identical from the screen.**
The twin of the above and a different repair. `.uc-admin-card` declared no
padding, so a card looked correct only when every child happened to carry its
own: table cells do, and headings, paragraphs and forms do not. Automation's
cards are made of exactly the ones that do not, so its headings and controls
rendered against the border. The same shape produced the unstyled controls found
in 3.16.0, and the `-actions` baseline written in 3.20.0 could not help, because
that convention lives in `portal.css` and reaches no WordPress admin screen.

> **Ask which of the two it is before rewriting.** A losing rule and an absent
> rule look the same on screen and want opposite fixes: one is a specificity
> problem, the other is a missing baseline. A container owns its own padding;
> anything relying on a child that happens to carry some is unstyled the moment a
> child without any is added. `.claude/admin-padding-audit.php` is the check.

**A test fixture that removed the property under test.** The first draft of
`embed-combined-panels-test.js` put `data-view` on the block instead of the
container, so `viewFor()` answered `'list'` for every mode and the test passed
while the mode rendered nothing. The parity test had the same shape from the
other side: with only one card in the fixture, the height cap that squashed
twelve cards to 40px strips left nothing wrong to see.

> **Make a new checker fail on purpose before trusting it.** Plant the fault it
> is supposed to catch. Every committed test in `.claude/` has been proved this
> way.

**A stub that removed the mechanism under test.** The private-events test
asserted the slug round trip correctly and stubbed `wp_update_post()` as "write
the fields and return". A stub cannot fire `post_updated`, so
`wp_check_for_changed_slugs()` never ran and the entire core mechanism that
decides what a private event's *old* address does was invisible. Every assertion
passed for three releases while a private event kept answering on its public URL
and redirecting to the secret one. The fix was to model that slice of core
rather than stub it, including a real hook registry so the filter is called
rather than assumed.

> **Ask what your stub replaced, not just what it returns.** A stub standing in
> for a function that fires hooks has removed the hooks. Where behaviour depends
> on what core does *around* a call, model it.

**A planted fault in a harmless position proves nothing.** The first draft of
`private-slug-fault-check.sh` planted "clear the old slugs on the way back to
public" *before* the `wp_update_post()` that restores the address. Core re-adds
the row a moment later, so the end state was correct and the check reported a
fault it could not see. Only the placement *after* the update is destructive.

**An instruction reported complete without touching the file. Twice.** The RSVP
sensitivity banner and the series removal paragraph were each reported removed
and were each still on screen. Both times `git log -S"<exact string>"` returned
exactly one commit: the one that added it. Nothing had overridden it or
duplicated it. The edit simply never happened.

> **"It did not take" means run `git log -S` first**, before touching anything.
> One command settles in seconds what the alternative explanations (wrong
> element, second copy, specificity) cost hours to chase. Then say plainly
> which it was.

**Containment removing an intrinsic floor.** `container-type: inline-size`
applies *size* containment, which computes the element's intrinsic size as if it
had no contents. Harmless when the width comes from the parent, which is the
only case anyone tests. Fatal when the parent sizes from its contents: a table
cell, a float, an inline-block, a flex item. On the live page `.uc-sidebar` was
in a table cell; its min-content fell from ~150px to 30px; every column
collapsed. The CSS was correct and the deployed stylesheet was byte-identical to
the repo. **The element it was measuring had been erased.**

The comment above it read "SAFE, BECAUSE OF WHAT IS NOT IN HERE" and reasoned
carefully and correctly about absolutely positioned descendants. All true. None
of it about size.

> **One mechanism verified is not "safe".** When a property brings several
> behaviors, the checklist is the behaviors, not the one that came to mind.
> Write down which you checked, so the unchecked ones read as a gap rather than
> as covered. Corollary: do not publish a number derived by arithmetic. Measure
> it and commit the probe.

**Two correct comparisons that together hid every panel.** `showView()` had
`list.hidden = (view !== 'list')` beside `cal.hidden = (view !== 'calendar')`.
Correct for the two views that existed. For `'combined'`, both are true, and the
mode rendered its search box, filter bar and count and then nothing. The server
markup was right the whole time, which is why the panels were in the inspector.

> **Default to keep, not hide.** A mode added later should render too much,
> which gets reported, rather than nothing, which reads as the plugin being
> broken. And the on-site twin (`calendar.js`) and the embed (`embed.js`) are
> documented twins that drift silently: the same trap sat unreached in the
> other runtime.

**A form inside a form, and every save cancelled the event.** The cancel card was
rendered into the event editor's side column, which is echoed inside the event
`<form>`. HTML forbids nested forms, so every parser drops the inner start tag
and keeps its children: the cancel card's `uc_action`, its nonce and its
notify-registrants checkbox joined the event form. PHP takes the last value of a
repeated key, so Save posted `cancel_event` with the matching cancel nonce, the
security check passed because both halves came from the same card, and
`save_event` never ran, so the edit was discarded as well. **It shipped in
3.36.0, the release that added the cancel card, and was found live on 3.40.0,
five releases later.** The card was never once outside the form: the call site
sits between the event form's open and close tag in every one of 3.36.0, 3.37.0,
3.38.0, 3.39.0 and 3.40.0. Earlier notes in this file and in the changelog put
the start at 3.38.0 or 3.39.0, which was read off the releases where it happened
to be noticed rather than off the call site.

> **A renderer that emits a form cannot be composed into one.** The rule is
> structural and is now checked structurally: no renderer opening a form is
> called between another form's open and close, and no form is given two actions
> or two nonces. A second `uc_action` is destructive whether or not it brings a
> form with it, which is why the count is asserted and not only the nesting.

**Three releases of tests asserting something other than the behaviour that
mattered.** This is the finding, not a footnote on the one above.

- 3.31.x asserted both panels were built and neither was marked hidden, then
  counted the visible cards. Both passed while the mode showed nothing, and then
  while every card was a 40px strip with no title and no button.
- 3.39.0 asserted `data-uc-scope-confirm` was gone and that `dismiss()` compared
  paths. Both were true and stayed true, while the scope dialog went on
  appearing after every save, because the second ask was never on the save
  button: it was on the page a save redirects to.
- 3.40.0's assertions about the event editor were greps over the source, and the
  destructive fault above does not exist in the source. It exists only once a
  parser has read it.
- **3.38.0 to 3.64.0 is the purest instance, and it went unnoticed for 26
  releases.** `render_event_form()` called the series prefill card 102 lines
  above the two lines assigning the variables it takes, so both were undefined,
  PHP passed `null`, and the card's `empty()` guard returned. The New Event
  screen has never had a series control. **Every static question returns the
  right answer**: the call exists, the method exists, the arity matches, the
  file parses, the callable audit is clean. Nothing was wrong except the ORDER
  of two statements, which is not a property any of those questions can see, and
  the only symptom was two warnings suppressed on any production
  `display_errors` setting. `.claude/series-control-test.php` renders the form
  and parses what came back.
- **3.38.0 to 3.64.1, the same card, the other half of the same shape.** The
  prefill's Image option wrote the series picture into two hidden fields and
  stopped. Every assertion available about the WRITE was true the whole time:
  the values were set, on the right elements, from the right keys. What a person
  saw was an empty preview and a tag still reading "Placeholder", under a message
  saying six things had been filled in. **"The value was written" is not "the
  screen shows it"**, and a control that reports success while its result is
  invisible is worse than one that fails. `.claude/prefill-image-test.js` runs
  the real `initSeriesPrefill()` over a document and then reads the preview, the
  Remove button and the tag.

> The common shape is not "the tests were too weak". Each asserted a PROPERTY OF
> THE CODE believed to imply the outcome, and never the outcome. **Write the
> assertion in the words of the outcome first, then find a way to decide it.**
> "A save leaves the event published and uncancelled" is decided by working out
> what the browser posts and what PHP makes of it, which is what
> `.claude/save-outcome-test.php` does. Writing that assertion is also what
> found a second, unrelated defect: `save_mode` fell back to `draft`, so a save
> naming no mode unpublished a published event, and Save Draft was the first
> submit button in the form, which is the one a browser presses on Enter.

**A single-select control over a taxonomy that accepts many.** Categories had it
until 3.8.0, organizers until 3.40.0: the picker read index zero and the save
wrote an array of that one back through `wp_set_object_terms()`, whose default
REPLACES. Venue and series have the same shape and are the deliberate case:
both are one per event, both read `reset( get_the_terms() )` and both write a
single id through `set_for_event()`, so if an event did hold two, a save would
keep the alphabetically first and drop the other silently.

> **The limit is only as real as the narrowest route into the data**, and the
> routes differ. `uc_venue` registers `show_ui => false`, so there is no screen
> and nothing can give an event two. `uc_series` registers `show_ui => true`
> with `meta_box_cb => false`, which closes the CLASSIC metabox only; `uc_event`
> is `show_in_rest => true` and supports the editor, and the block editor picks
> its taxonomy panels off `show_ui`. So series may be reachable the same way
> organizers were. **Unverified, and it needs a person to open the WordPress post
> editor and look**, which is why nothing was re-registered on the inference:
> `show_in_rest` and `show_ui` on a public taxonomy also decide its archive and
> what satellites read.

> **Ask whether the LIMIT is in the data model or only in the control.** When it
> is only in the control, the loss is silent, unlogged and unrecoverable.

**A checker that was blind for a reason that had nothing to do with the code.**
Until 3.49.0 the linter, the callable audit and the date sweep all walked
`.build-stage/`, the byte-identical copy of the plugin that `build-zip.sh`
leaves behind. Every finding was counted twice, and because the copy sits at a
path none of the exemptions name, the date sweep reported the date formatter for
being the date formatter. **It surfaced only when the suite ran AFTER a build**,
which is not the usual order, so it survived unnoticed through several releases
and made one clean run clean by luck of sequencing rather than by being correct.

> **Ask what the checker is looking AT, not only what it is looking for.** A
> tool that reads the tree will read whatever is in the tree, including things
> the build put there. Every tree-walking check now skips `.build-stage/` the
> same way it skips `Old Calendar Files/`.

**A new checker gets a case for the shape you have NOT already seen.** The type
scale sweep matched `(\d+)px`, so it could not see `13.5px`, which is precisely
the value the ladder exists to forbid. Its self-test passed because every case
in it was a whole number, and six real violations sat behind it. The same shape
appeared again in 3.49.1: a rendering test modelled a TinyMCE textarea as
holding the typed value, which is the one thing such a textarea never does, and
the planted fault went uncaught until the fixture was corrected.

> **A self-test built only from the case that prompted the checker proves the
> checker handles that case.** Give it the input you think cannot happen.

**A rule that has never run is not a rule that works.** 3.66.0 floated a section
legend and 3.68.0 was the first release in which that float did anything,
because until then every fieldset carrying it was also a flex container and
float computes to `none` on a flex item. The comment beside it said the float
was load-bearing and must not be tidied away; it had been load-bearing on
nothing for two releases, and the moment it took load it broke both forms.

> **Removing a class to escape one of its rules removes all of them.** The
> reset being escaped was `border`, `padding` and `margin-inline`. The class was
> also the section's `display`, and nothing about those three properties would
> have led anybody to look for it. **Before taking a class off an element, list
> what else that class declares**, the same way a container audit lists what
> else a property brings.

### A check can pass on somebody else's line (3.102.0)

`rsvp-noemail-live.php` looked for "online: box hidden, …" in the report with a
plain substring search. The report also held "hybrid, then online: box hidden,
…", which ends with the same words, so when the box was planted back onto the
online form the check found the hybrid line and passed. The plant is what
showed it; the check had been green all along. **A report of lines is read a
line at a time**: every expected line is anchored to the start of a line now.
`rsvp-format-live.php` reads its report the old way and has not been changed.
### A branch that returns what its caller never prints (3.73.0, found 3.103.0)

`flash()` is called for what it PRINTS. Two of its branches, the events list's
bulk category and bulk publish outcomes, `return`ed their sentence instead, and
the caller discarded it, so neither message ever appeared. The category branch
also held `'%1\$d'` in single quotes, which keeps the backslash, and PHP 8's
`sprintf()` throws on it: the page after Add category would have stopped with a
fatal error. Nothing had rendered either branch, and every check that read the
source found a sentence with the right words in it. **Render the message.**
`.claude/series-defaults-test.php` renders the held list for this reason.
### A hook passes an argument even when it has none (3.98.0, found 3.104.0)

`do_action( 'init' )` hands each callback `''`, sliced to its accepted
arguments, so a callback with a defaulted first parameter never sees the
default. `sfaf_normalize_time_post( $names = array( … ) )` looked correct, was
correct when called by hand, and did nothing on every real request for six
releases. **Anything registered on a hook is tested through the hook**:
`wp-kit.php` records registrations, and `kit_run_hook()` runs one with the
arguments WordPress would pass.
### A block can land in the wrong function and look right in review (3.73.0, found 3.79.0)

The bulk category control shipped with tick boxes on the events list, and there
were no tick boxes on the events list. The `<td class="uc-col-tick">` had been
inserted into `upcoming_overview()`, the read-only dashboard table, instead of
`events_table()` immediately below it, and it stayed there for six releases.

**Both halves of one fault, in two different tables.** The events list got a
`<th>` with no `<td>` under it in any row: a header cell wider than its body,
and a bulk panel with nothing to select. The dashboard got a `<td>` with no
`<th>` over it, guarded by a `$plain` that does not exist in that method, and
associated by `form=` with a form that is not on that screen.

**IT READ CORRECTLY IN REVIEW BECAUSE THE TWO LOOPS ARE THE SAME THERE.** Both
open `$date = get_post_meta(...)`, then `$st = get_post_status( $id ); ?>`, then
`<tr>`. There is nothing at the insertion point that says which table you are
in. The diff hunk applied cleanly and the surrounding lines were the expected
ones.

**And every check in use proved something true and irrelevant.** The file
parsed. The string `data-uc-tick-one` was present. `git log -S` would have
confirmed the edit landed. All three are the answer to "was it written", and the
question was "is it written in the same table as its header".

> **The check is a RELATIONSHIP, not a presence.** `.claude/bulk-ticks-test.php`
> slices the file into methods and asserts per renderer that a tick header and a
> tick cell appear together, on the same guard, and that `upcoming_overview()`
> has neither. It also resolves every `form="X"` against the form ids the file
> actually opens, because a control associated with a form that is not on the
> page fails **silently**: the box ticks, and the press carries nothing.
>
> **It failed twice on its own first runs, both times by not reading the file.**
> `<form[^>]*id="..."` stops at the `>` inside `action="<?php echo esc_url( ... ); ?>"`,
> so it found one form id in a file that opens sixty-one. Then stripping lines
> beginning `//` took the `?>` off the second line of a two-line `<?php //`
> comment, unterminating the block and swallowing the next form whole, which it
> duly reported as a broken association. Both are the same trap as 3.20.0: **make
> a new checker fail on purpose before believing it passes**, and give it a floor
> it must clear so that finding nothing is a failure rather than a pass.

### A comment can assert a declaration that is not there (3.45.0, found 3.80.0)

`.uc-view-panels-combined` carried a paragraph explaining that `overflow: hidden`
on the container is what lets the panels' square corners sit inside a rounded
border. The rule did not declare it, for thirty-five releases, and nothing was
ever reported. The prose is exactly what would have stopped the next person
checking.

> **IT WAS ADDED AND TAKEN STRAIGHT BACK OUT, which is the more useful half.**
> `.claude/embed-modes-test.php` refuses any `max-height` or `overflow` on that
> container, a guard written after 3.31.2 where a height cap above
> `overflow: hidden` cards squashed them to 40px strips. The guard is broader
> than that one case on purpose. **The fix was not to widen it**: the property
> was not needed, which thirty-five quiet releases had already demonstrated, and
> the one element that reaches a rounded corner carries the matching radius
> itself. Widening a guard to admit something nothing needs is how the defect it
> was written for comes back.

**The same release found the other half of the pair.** `.uc-month-nav-side
.uc-month-nav` declared a 1px border and an 8px radius on the month arrows;
twenty lines later `.uc-calendar .uc-month-nav` declared `border: 0`. Both are
(0,2,0), so source order decided it. **The obvious remedy for "the arrows blend
in" was to darken the border, and that border never rendered.**

> **COMPUTE THE CASCADE, DO NOT READ IT.** `.claude/month-nav-cascade.php`
> resolves every rule in `calendar.css` that can reach one element, orders them
> the way a browser does, and prints the winner and the losers per property. It
> also prints what specificity a host rule would need to beat ours, which is the
> question the embed actually asks.
>
> **Its own first gate was wrong and that is worth keeping.** It failed on
> `.uc-calendar *`, the scoped box-sizing reset, which is (0,1,0) and is MEANT
> to be: it declares nothing about a control's appearance. A check that fails on
> a correct file trains somebody to widen it until it goes green.

**And a control's boundary is not a card's.** `--uc-border-strong` in
`calendar.css` is `#D7DBE1`, 1.39:1 on white, which is right for a card edge
because that is decoration. It was also being used for controls, where 3:1
applies. `--uc-control-edge` is `#8C8D8E` at 3.33:1, the same value portal.css
has used since 3.64.0. **The month arrows use it; these do not yet**, and the
list is here rather than left to a search: the filter bar's search field and
dropdown, the group pills, the groups disclosure, the RSVP modal's cancel and
and its secondary add-to-calendar button. (The month tabs under the sidebar
became secondary buttons in 3.113.8, with the 5.35:1 teal outline.)

### Both ends can be right and the join still broken (3.96.0, found 3.97.3)

The meeting link did not reach the online registrant of any hybrid event for
four releases. Every piece of it was individually correct and individually
tested:

```
the radio               sent "online"                  tested, in a browser
$_POST['format']        stored on the row              tested
the gate                refused unless "online"        tested, both directions
the person object       FIVE FIELDS, NO FORMAT         tested by nothing
```

**A JOIN IS NOT AN END, AND NOTHING THAT READS ONE END CAN SEE IT.** The hybrid
suite asserted the gate by handing it a person object it built itself, with the
format set. That is a test of the gate, and the gate was fine. It could never
have failed, whatever the shipped code did, because the shipped code was not the
thing supplying the value.

**THE REMEDY IS A CHECK THAT RUNS ONE SIDE INTO THE OTHER.**
`.claude/hybrid-link-delivery-test.php` slices the real `route_submission()` out
of the file, rebinds it with `SFAF_Notifications` replaced by a recorder, and
asks what the person object ACTUALLY contained. Then it feeds that same shape to
the real builders. The slice matters: a copy of the method written into the test
would pass forever.

**THE SMELL TO LOOK FOR** is a value that changes shape as it crosses a boundary:
a row becomes an object, an array becomes a parameter list, a query result
becomes a person. Every field that does not survive one of those crossings is
invisible to both sides. When adding a field to a record, **follow it to every
place it is re-packaged**, and put a check on the crossing rather than on the
ends.

### A check can fail, or pass, for its own reasons (3.98.0)

Three checks in this release were wrong about themselves, and **every one was
found by a planted fault rather than by reading**. They are together because
they are one shape: the check was asking a question next to the one it meant.

**A FIXED WINDOW FROM A LABEL RUNS INTO THE NEXT BLOCK.** The live harnesses
read a scenario by taking N characters from its heading. Too short and the lines
past it are reported missing, which is a check failing for its own reason. **Too
long and it reads the NEXT scenario**, so an assertion about state 6 was
satisfied by state 7's answer, a planted fault walked through, and the check
passed for its own reason. That is the worse of the two, because nothing draws
attention to it. Both harnesses now cut at the block's own blank line.

**AN ATTRIBUTE NAME MATCHES INSIDE A LONGER ONE.** `strpos( $src,
'data-uc-series-videos' )` is true of `data-uc-series-videos-off`, so a plant
that renamed the attribute went straight past the check that existed to notice
exactly that. An attribute ends at a non-attribute character, and the check says
so now.

**A FILE THAT EXPLAINS WHAT IT STOPPED DOING STILL CONTAINS THE WORDS.** Three
checks asserted that `get_the_excerpt()` and an old label were gone, over files
whose comments say at length that they used to use them and why they stopped. A
`strpos` over the source reports every one of them as unchanged. **Rendered copy
is `T_INLINE_HTML` and a call is a token**, so both are read with the tokenizer
now, which is the same rule section 7 already states for the callable audit.

**THE COMMON CAUSE IS THAT A STRING SEARCH ANSWERS "DOES THIS TEXT APPEAR", and
almost every question worth asking is narrower than that**: does this element do
this, in this function, in code rather than in prose. When a check is written
with `strpos`, the thing to ask is what ELSE would satisfy it.

**AND THE REASON ALL THREE SURFACED AT ONCE** is that this release planted
faults against new checks before trusting them, which section 7 already requires
of a new checker. Two of the three were in checks written the same afternoon.

### A bare constant parses, and neither gate asks about it (3.97.2)

An editing accident left the token `FROM1_END` on a line of its own in the
Display card, between a completed statement and the `?>` that follows it:

```
    $lock = ( 'show_calendar' === $f && $takes_rsvps )
        || ( 'show_rsvp' === $f && $event_id && ( ! $accepts || $hybrid_show ) );
FROM1_END
    ?>
```

**It parses.** A closing tag supplies the implicit semicolon, so this is a
complete expression statement: a constant fetch. `php -l` reports no error and
the whole file lints clean. **On PHP 8 an undefined constant is an `Error`**, so
the screen would have fatalled the moment it was rendered.

**Both committed gates miss it, and they miss it for the reasons they exist.**
The linter proves each file PARSES, and this file parses. The callable audit
proves the things a file CALLS exist, and this calls nothing: it is not a
function, not a method, not a callback. It sits in the gap between the two
questions, which is the first defect to land there.

**The cheap check is `get_defined_constants()` against every `T_STRING` the
tokenizer hands back in a constant-fetch position.** It is not built, because
one instance is not yet a pattern and a gate nobody trusts is worse than one
fewer gate. What is written down is the SHAPE, so the next one is recognised:
**a bare identifier on a line of its own, near a `?>`.** If it happens twice,
build the check.

### Balance is not validity in JavaScript either (3.77.0, found 3.81.0)

3.77.0 closed `initFaqSetPeek()` **after** `initRequestPrefill()` instead of
before it, so the whole of the second function lived inside the first. One
closing brace in the wrong place, and the braces still balanced.

```
    select.addEventListener('change', build);
    build();
}
}                       <-- this one closed initFaqSetPeek
function initRequestSeriesImage() {
```

**`run('requestPrefill', initRequestPrefill)` evaluates the name before calling
`run()`**, so the ReferenceError landed in the caller rather than inside
`run()`'s try/catch, which is the thing `run()` exists to provide. It killed the
rest of the startup list: `requestPrefill`, `calendarTick` and `tickPickers`.
Every tick picker on every screen was dead for four releases, and so was the
feature 3.77.0 had just shipped.

**Three gates passed it.** `node --check` proves a file parses, and it did.
`.claude/js-scope-test.js` passed through a hole it names in its own header: *"a
function declared inside a NESTED function is treated as belonging to its whole
top-level scope... it can MISS a genuine fault"*. And the release was verified by
reading the source, which is exactly what the 3.79.0 entry above says not to do.

> **`.claude/js-nesting.js` is the answer, and writing it taught the same lesson
> twice.** The first version stripped comments and strings with regexes and
> reported nesting depths of fifteen, which would have sent somebody hunting
> fourteen missing braces. **Line comments, block comments, strings, template
> literals and regex literals all carry braces that are not code**, and regex
> literals are the hard one: `/\d{4}/` has braces and `a / b` does not, and
> telling them apart needs the previous significant token. It self-tests against
> all five before it asserts anything, then requires every initialiser the
> startup list names to be declared at depth 1.

### There is a browser on this machine (3.81.0)

`PROJECT.md` has said for several releases that a stylesheet is not rendered
output and that a fault living only in geometry reaches Mark's screen with the
suite green. That was true and it was also incomplete: **Chrome is installed and
headless works**, and two of this release's four reports were settled by
measuring rather than reasoning.

```
chrome --headless --disable-gpu --window-size=1400,1200 \
       --virtual-time-budget=8000 --dump-dom file:///...
```

- **`.claude/sidebar-enclosure.php`** builds the combined view at three widths
  and reports real boxes: is anything outside the card, how far the painted edge
  is from the last row, what radius each corner computes to. It is what showed
  that 3.80.0's fix had landed and was aimed at the wrong end of the column.
- **`.claude/media-ticks-live.php`** loads the real `portal.js` against the
  Images screen's markup, clicks labels the way a person does, and reads the
  button. It is what turned "Tag 0 images" from a guess into
  `initTickPickers did not reach it`, and then into the exact ReferenceError.

**Use it before theorising about anything visual or anything the script does.**
Two releases were spent reasoning about a card that could have been measured in
ten minutes.

**A `<dialog>`'s `close` event may never arrive under `--virtual-time-budget`
(3.105.0).** Closed by a timer-driven press, the dialog shuts with the right
`returnValue` and the event is not delivered, so every Yes in a `ucConfirm()`
appeared to do nothing and read as the product failing. A bare page with no
plugin code reproduces it; `--run-all-compositor-stages-before-draw` fixes the
bare page and not the real ones. `closure-live.php` sends the event itself when
the dialog has closed and it has not arrived, and counts that. **Suspect the
harness's clock before the code when an answered dialog does nothing.**

**A stylesheet whose `@import` is still loading has its sheet and is not
applied (3.138.0).** calendar.css opens with an `@import` of Google Fonts.
Until that import loads or fails, Chrome hands the `<link>` its `sheet` with
every rule in it and draws the page unstyled: `!!link.sheet` is not "styled".
`embed-isolation-live.php` waited on exactly that and failed K in 3 of 42 runs,
the combined view stacked under an uncapped 1248px grid; blackholing
fonts.googleapis.com reproduced it every time. The test for "in force" is
that every `CSSImportRule` has its `styleSheet`, which a failed import has
too. A wait under `--virtual-time-budget` counts virtual time, which a slow
network answer outlasts, so a check that must not depend on Google refuses
the host (`--host-resolver-rules="MAP fonts.googleapis.com ~NOTFOUND"`) and
the import fails at once. **The same holds on a real host page:** an
isolated embed is unstyled until Google Fonts answers or fails.

**An iframe's navigation does not hold `--virtual-time-budget`'s clock, and a
local `php -S` loses a request now and then (3.151.1).** `release-31421-live.php`
failed in two ways, each about once in twenty runs, and passed alone after
both. (1) Between setting a frame's `src`, or pressing submit, and the
response, the page had no fetch and no timer pending, so the clock ran to the
end of the 45 s budget in a few real milliseconds and Chrome dumped the page
mid-drive: "the step never ran", while the server's log showed the requests
still arriving. A 1.5 s slow answer did NOT reproduce it, which is how the
gap was found to be before the request, not during it. The driver now keeps a
fetch to the server outstanding from each navigation's start to its onload.
(2) The page's `admin.css` request failed (status 0, no bytes), the page laid
out unstyled and the notice measured -0.25px: "outside the window (top 0)".
The stylesheet is inline now, and a step with no rules fails as that. **When
a browser check reads a position that is nearly right, record the raw value
and whether the stylesheet arrived before believing the position.**

**Headless Chrome will not open a window narrower than 504px (3.106.0).**
`--window-size=390,...` gives a 504px viewport and no error, so every "phone"
measurement taken that way was a 504px one. `release-3106-live.php` puts a phone
page in a 390px `<iframe>` inside a wider window, and the page inside reports
its probe to the page around it by `postMessage`, since that is the document
`--dump-dom` prints. Media queries inside the frame answer to the frame.

### An empty file parses, and both gates pass it (3.105.0)

The linter proves a file PARSES and the callable audit proves what it CALLS
exists. An emptied class does both. `build-zip.sh` therefore runs
`.claude/shrink-check.php`, which refuses a build when a shipped file has lost
more than half its lines, **in the working tree against HEAD and in HEAD against
the commit before it**, because builds here are made after committing and the
first comparison alone would pass every one. A deliberate cut names the file:
`--allow-shrink=<path>`. There is no switch that waives it for everything,
because that is the switch that gets left in a script.

### A decision made for one shape is made for both (3.45.0, found 3.82.0)

The combined mode forced its view toggle off, with a good reason written beside
it: both views are on screen, so the toggle has nothing to switch. That is true
**side by side**, which was the only shape anybody had looked at.

**The panels stack on flex-wrap**, at a width the browser decides, and PHP
cannot see it. So the decision was made once, for both shapes, and in the
stacked one it removed the only route to the list view from a screen that is a
month grid tall enough to need it.

> **THE TEST OF A MODE-WIDE `if` IS WHETHER ITS REASON SURVIVES EVERY SHAPE THE
> MODE HAS.** This one, the pagination beside it, and 3.81.0's `max-width` on
> the sidebar panel were all written for the side-by-side case and all three
> applied unconditionally. A CSS layout with two shapes and a PHP branch that
> knows about one of them is the general form of this fault, and the calendar
> now has three instances of it in the same mode.

### A picture outside the calendar folder is not used

**Mark's rule, in full, from 3.83.0.** Every event picture on this calendar is
one somebody curated into `uploads/calendar/`, at the shape a 16:9 card wants,
reachable from the Images screen and taggable to a series. Anything else is
ignored and the chain falls through to the series picture and then the category
placeholder. **From 3.104.0 a URL typed into the editor's image box is exempt**;
see "A typed image URL is exempt from the folder rule" in section 1.

**ENFORCED AT RESOLUTION, NOT BY CLEARING WHAT IS STORED.** The 2026-09-03
import carried 270 events' pictures across from The Events Calendar. Clearing
270 stored references is the expensive way to enforce a rule that belongs in one
place, and the next import would undo it. Enforced at the read, those references
stop mattering: nothing is deleted, no file is touched, and whatever any future
import writes is not used either.

**`sfaf_event_own_image_url()` IS THE RULE AND EVERY SURFACE READS IT.** The
month tile, the hover preview, the event page, the sidebar row, the list card,
the embed payload and the sharing tags.

> **AND SO DOES THE EDITOR**, which is what makes read-time enforcement safe
> here. The completeness prompt, the per-event override flag and the picker's
> current selection all ask `sfaf_event_has_own_image()`. Without that the
> editor would say an event has a picture of its own while the calendar drew the
> series one, which is the two-answers-to-one-question fault this project keeps
> meeting, and it was the reason for rejecting read-time enforcement in 3.82.0.

**IT IS ABOUT ATTACHMENTS AND ABOUT LOCAL PATHS NAMING ONE.** An attachment is
in the folder or it is not. `_uc_image_url` is asked whether it points into the
folder. **An address on another site is left alone**: that is `_uc_external_image`
territory, the rung a fetch maintains, and taking it away would blank every
imported campaign, which is a different decision nobody has made.

**`sfaf_event_thumbnail()` MUST NOT SHORT-CIRCUIT ON THE FEATURED IMAGE.** It
did until 3.83.0, returning it before the chain was consulted, which was the one
path the rule could not reach. `.claude/image-folder-rule-test.php` plants that
fault and requires the build to fail.

### The picture an event shows is resolved in one place, and set in two

`sfaf_event_image_url()` is the whole chain: the event's own featured image, then
`_uc_image_url`, then `_uc_external_image`, then the series' picture, then
`_uc_remote_image_url`. Every display surface goes through it, which was checked
rather than assumed in 3.82.0: the month tile's hover preview, the sidebar row,
the list card, the event page, the sharing tags and the sync payload all call it,
and the four places that read `has_post_thumbnail()` directly are editor-side
"does this event have one of its own" questions, not display.

**SO CLEARING AN EVENT'S PICTURE CLEARS IT EVERYWHERE, AND RUNG ONE IS TWO
VALUES.** `_thumbnail_id` and `_uc_image_url` are both rung one, and clearing
either alone leaves the other supplying the picture.

**AND AN OCCURRENCE INHERITS BOTH.** `SFAF_Recurrence` copies `_uc_image_url` in
`$copied_meta` and calls `set_post_thumbnail()` from the seed, so one imported
pattern's picture reaches every date it generated.

### A panel moved into a container it was never styled for (3.82.0, found 3.83.0)

3.82.0 gave the combined mode a list panel so its toggle had somewhere to go.
Nothing gave that panel a size inside the combined wrapper, because until then
the class had never been in it. Measured at 700px:

```
uc-panel-sidebar   shown   698x964  left  21
uc-panel-list      shown     0x964  left 719   flex 0 1 auto  min-width auto
a card              26x268
```

A zero-width flex item with its cards overflowing at their min-content width,
which on screen is one letter per line.

> **WHEN AN ELEMENT MOVES INTO A NEW PARENT, LIST WHAT THAT PARENT GIVES ITS
> OTHER CHILDREN.** Both siblings carried `flex` and `min-width: 0`; the arrival
> carried neither and took the defaults, and `min-width: auto` on a flex item is
> not a floor anybody chose. The same shape as the container-audit rule in
> `DESIGN.md`, one level up: a property of BEING a child of this container, not
> of being remembered.

**And the same release left the query behind.** The mode asked its renderer for
the total with no cards, which was right while it had no list to draw, so the
new panel rendered its empty state beside a sidebar listing the same events.
**A feature added to a mode has to be walked against every decision that mode
already made**, and there were three: the toggle, the pagination and the render
mode.

### Compare the old rule with the new one on generated input (3.99.0)

**Moving the public forms' required checks into one list was meant to change
nothing**, and every test passed on the first draft, which had changed
something: it treated "0" as empty in every field, because that is what the
venue select means by it, so a description of "0" was refused. The tests were
written against the new list, so they agreed with it.

**What found it was running the OLD validator beside the new one.** The old
class, taken from the commit before the change, renamed and evaluated, then
both handed thousands of generated submissions, half of them valid ones with one
or two fields broken, and every refusal compared. The first run was 12,000
cases, nearly all failing somewhere, and matched perfectly; it took the valid
half to reach the one path that differed.

> **A refactor that is meant to change nothing has an oracle: the code it
> replaced.** Use it before trusting a suite written for the replacement, and
> generate cases near "valid", because that is where a single rule shows.

### A default nobody chose is invisible to every question about what is there (3.98.1)

The public calendar's category pills reloaded the page for thirteen releases.
They are `<button>` elements, and a `<button>` with no `type` IS a submit
button; 3.85.0 put a real GET form round the filter bar so the calendar works
with script off, and did not revisit two buttons written in 3.8.0 when nothing
around them was a form.

**EVERY COMMITTED CHECK CAME BACK CLEAN, AND EACH WAS RIGHT TO.** The file
parses. The callable audit is clean. The pills are there, they carry their
slugs, their handlers are bound and their classes are right.
`form-owner-audit.php` reported them as healthy because the question it asks is
whether a submit button has a form, and these had one.

> **WHEN THE FAULT IS AN ABSENCE, NO QUESTION ABOUT WHAT IS PRESENT WILL FIND
> IT.** There was no `type="submit"` to grep for, no submit handler to find and
> no navigation written anywhere. The only place a default is visible is a
> running page, which is why the check for this is a browser pressing the
> control and watching whether anything moves.

### Every recorded time read UTC on the site, and every stub agreed with the code (3.113.8)

"Last run ... at 6:49 pm" at 11:49 am Pacific. `sfaf_ap_datetime()` formatted a
real moment with `date_i18n()`, and **WordPress's `date_i18n()` reads a
timestamp it is given as one that already carries the site's offset**: it
formats that number's UTC wall clock. PHP runs on UTC under WordPress. So every
fetch and run time, and every registration, cancellation and agreement time in
the RSVP lists, was seven or eight hours ahead, and an evening one was the next
day. The 3.24.2 date sweep fixed `date()` calls and never asked this.

**THE STUBS MODELLED THE WRONG FUNCTION.** `wp-kit.php`, `mail-kit.php` and a
dozen tests define `date_i18n()` as PHP's `date()` on a Los Angeles clock,
which converts a real moment correctly, so every check agreed with the code.
`.claude/pacific-time-test.php` models `date_i18n()` and `wp_date()` as
WordPress 6 writes them, with PHP on UTC, and runs the shipped formatters.

> **A STUB IS A CLAIM ABOUT THE PLATFORM, AND THIS ONE WAS FALSE.** Where a
> core function's behaviour is the question, model it from core's source, not
> from what the name suggests. The rule now: **a real moment is formatted with
> `wp_date()`**; `date_i18n()` is only for a site-clock timestamp such as
> `strtotime()` of a stored local string, which is what `sfaf_ap_date()` and
> `sfaf_ap_time()` are handed.

**THE SECOND HALF IS THE ONE WORTH KEEPING.** The remedy is not only the
`preventDefault()` that stops the reload: it is that the type is now WRITTEN
DOWN on every button, so the next reader sees a decision instead of inheriting a
default, and the audit asks for it. Those two pills were the only buttons in the
plugin without one, which is what made the rule cheap to adopt and is exactly
why it had gone unnoticed.

**AND THE NO-SCRIPT PATH HAD NEVER WORKED EITHER**, which nobody had looked at
because the fault with script on was the visible one. The category rode in a
hidden field, and a hidden field is sent by whichever control submits, so a
press of one pill reloaded with the category of a different one. **A control
that speaks for a choice has to carry that choice itself.**

A shared thread runs through most of these: **a verified change is not a
verified outcome.** `git log -S` answers "was my edit applied"; it does not
answer "why does this still look like that". Start from the element as rendered
and hunt the effect by any mechanism. **And a stylesheet is not rendered
output:** every check on these two forms reads markup or rules, so a fault that
lives only in geometry reaches Mark's screen with the suite green.

---

### A function declaration loses to a var of the same name (3.112.0)

`function touched()` was hoisted, then `var touched = []`, two hundred lines
up in the same scope, assigned over it. `addEventListener('click', touched)`
was handed an array and silently registered nothing. Lint, the callable audit
and a source read all passed it. **The browser check found it, by asserting
the outcome**: a click, thirty idle minutes later, sends a keepalive. In a long
IIFE, a new function name is grepped for in the whole file before it is used.

---

### A fixed date in a check goes stale, so checks work their dates out from today (3.153.0)

**Nine checks failed a release's suite run between 3.146.0 and 3.153.0 for a
reason that had nothing to do with the release**: their fixtures held a fixed
calendar date ("2026-12-01") that the code compares with today, and the day
came. An upcoming event became a past one, a month left the grid, a reply
fell out of the 14-day window. Each was found by a full suite run and fixed
one at a time, and each cost a release a second run.

**The rule: a check works every date that the code compares with today out
from today** (`date( 'Y-m-d', strtotime( '+10 days' ) )`), never a fixed one,
and a fixed date that goes stale is fixed by working it out from today, never
by moving it further on. A fixed date is right only where nothing compares it
with the clock: a formatter's input, a range given in full, a date long past
that stays past.

**`.claude/clock-shift-check.php` finds the ones that will go stale before the
day comes.** It copies the plugin and its checks to the scratch folder and
runs every PHP check the suite runs with PHP's clock moved 30, 400 and 1500
days ahead: a stream wrapper rewrites each clock read (`time`, `date`,
`strtotime`, `mktime`, `new DateTime` and the rest) as PHP includes a file,
and as the kits `eval()` functions lifted from the source, so a check that
reads a source file as text sees the file. A check that passes today and
fails ahead is listed. `run-all.sh` runs it and its self-test every time
(about two minutes). **`--browser` does the same for the Chrome checks**,
one at a time behind the guard, 1500 days ahead, and runs a failure again
today to tell it from a check that fails anyway. It takes about as long as
the suite's browser half, so it is run by hand, after a release adds a
browser check. The page's own scripts keep the real clock, which is safe
because `public/js` reads it only to time things.

Its first run found two more before their day: `typed-image-test`, a month
grid fixed on December 2026, and `release-31330-live`, whose registrations in
2026 the RSVP list would have shown with their year from January 1, 2027 (it
shows the year only for another year). The ninth, the reply kit's event, is
shared by every 3.144.x and 3.151.0 check, so all of them now read it from
today.

**A failure it reports is not always a date.** Its first suite run reported
`release-31441-test` stale 1500 days ahead; it was a real fault that had
nothing to do with the clock. `SFAF_Text_Inbox::alert()` claimed a number's
replies with a stamp of the time in milliseconds plus 1 to 999, so two claims
for one number a moment apart shared a stamp about once in a thousand, and
the second email repeated the first's replies (the first reply again in a
follow-up, or a follow-up's replies again in the next first-reply email). Any
check that runs often enough meets that; this one happened to meet it ahead.
**A claim stamp is `random_int( 1, PHP_INT_MAX )`**, never the time plus a
little, and the test seeds earlier claims on every stamp the old formula
could pick, so the old one fails it every time. The check had also shown
only failure lines with certain words in them and hid the subject's; it now
shows every failed label. **`$set_aside` in the check** holds a check left
out on Mark's word, with its reason printed on every run; it is empty.

### A WP admin notice below the first heading is moved above the window (3.142.1)

WordPress's `common.js` moves every `div.notice` that is not `.inline` to under
the page's first heading. 3.142.0's announcement save redirected to
`#uc-announcements`, a screen or more below that heading, so the message, saved
or refused, was always above the window; a refused save also came back with the
form empty. On the site it looked like a refresh, twice, and nothing recorded
what the refusal said. Every check had read the notice's markup and none had
loaded the page and looked at the window. **A notice on a screen that redirects
to an anchor is `.inline` and sits at that anchor**, and a refused save keeps
what was typed. `release-31421-live.php` posts the real form with real files
and asserts the message is in the window.

## 8. Agreed, not built

Decisions settled in conversation that have no code yet. They live here because
a chat ends and this file does not. Move an entry into the body of this document
when it ships, and delete it here.

### Series followers count events shown in the series (agreed 2026-11-19)

Nothing tells series followers about new dates yet (they get only the follow
confirmation). **When series follower notifications are
built, an event shown in a series through "Also show this event in series"
counts for that series' followers too**, as if it were one of its own dates:
followers of each extra series hear about it as well as followers of its own
series. Read the set from `SFAF_Series::also_events()` beside `events()`, and
send one message per person, never one per series (`SFAF_Announce` groups by
address the same way), so somebody who follows both series is told once.

### Left to decide after the event-page alignment (2026-10-25)

The 2026-10-23 audit was built as 3.114.0 to 3.121.0. Mark asked for the rest
to be listed rather than built. None of it is agreed yet.

- **The series page's own controls**: categories and organizers as ticks where
  the editor has chips, the donation link as an address where the editor has a
  dropdown, and Team and access drawn by its own markup rather than the shared
  component.
- **Series settings events follow live**: the agreement text, the language,
  the video and the donation link can be changed by somebody who does not have
  every event in the series. The RSVP choice was put behind that gate in
  3.115.0; these were not, by request.
- **The meeting link's delivery ticks** start ticked on Add event and unticked
  on Edit event for an event that stored none. Making them match could start
  sending a link somebody had turned off.
- **Editing an Eventbrite event's description in caladmin**: it is locked; a
  fetch now leaves a hand edit alone (3.114.0), so unlocking it is possible.
- **The WordPress event editor, administrators only since 3.114.0**: the
  per-event confirmation subject and body can be set only there; the Pardot
  box saves a value nothing reads; Display Options keeps old names and skips the
  hybrid rule; a mistyped Reply-To is erased silently; Repeat makes dates with
  no series.
- **A Spanish event's page** shows its dates and times in English (3.120.0 made
  the labels bilingual, as asked).
- **The public series page** shows no series video, no Follow, nothing about
  how to register, and no categories or organizers; its back link goes to the
  archive rather than the calendar; its empty state explains a process.
- **Copy-rule lines still standing**: the review panel's "Said in words rather
  than set as a schedule, because…" and "Their name and address are for
  reaching them…"; the community form saying twice that somebody reviews it;
  the cancel dialog's "an event that has simply vanished tells them nothing".
- **The event page and the series list pass a timestamp to `sfaf_ap_date()`**,
  the trap in `DESIGN.md` 3; the day is right only while the formatter uses
  `date_i18n`.
- **Unused**: `sfaf_event_rsvp_url()`, `sfaf_ap_date_range()`,
  `sfaf_series_dates_link()`, `sfaf_day_event_thumb()`, the `.uc-donate-block`
  selector in calendar.js, and `render_image_picker()`'s `inline` argument.
- **`.claude/plant-run.sh`** has five plants that no longer apply (nested form
  twice, series order, the offer link on a cancelled event, Notifications
  Edit-only). They were already stale at 3.113.8.
- Smaller: the description's Insert image says "up to 10MB" beside the picture
  rule's 500KB; Duplicate is only on the events list; a cancelled event that
  stays listed has no marker in the series lists; the event page names no time
  zone.

### Set aside with 3.112.x: built and released, then rolled back (3.113.0)

**3.112.0 to 3.112.2 failed to load on sfaf.org from the office network**, and
3.111.0 cured it each time it was rolled back to (§7). The cause is not known.
So 3.113.0 is built from 3.111.0, and the 3.112.x work comes back **a small group
per release, lowest risk to the public calendar first**, so that if the fault
returns, the release it returns with names the change.

**THE CODE IS IN GIT, COMPLETE AND TESTED**, at `f2488c6` (3.112.2) and the
commits under it; the checks for it are in `.claude` and set aside in
`run-all.sh` until their feature is back. Carried into 3.113.0 already: Age
range as three choices, Cancel event and Delete as dialogs, and the Asana copy.

**3.113.1 is the sidebar's month buttons**, which are not 3.112.x work. The
order after that is Mark's to settle; `HANDOVER.md` carries it as an open
decision until he does. Tags, Location and the loader go last.

**Replies go to as a list of people was built again in 3.129.0**, not restored
from git: the Notifications card was redesigned around it ("The Notifications
card is on Add event too", above).

**The cancellation keys came back on their own in 3.127.0** (`_uc_cancelled`,
`_uc_cancelled_visibility`), on Mark's decision, so cancelling, reinstating and
Remove from the calendar retire the embed's cache and LiteSpeed's. **Until the
rest of the cache-retire work returns**, the events list's bulk category, a
tag archived or restored, `_uc_private` and the multi-day keys leave every
embed's answer in place for up to ten minutes, as they did in 3.111.0.

What each one is, as it was written when it shipped:

#### Tags and Location: two more dropdowns on the bar (3.112.0; called What's included until 3.112.1)

**Tags are `uc_tag`, a flat taxonomy, `SFAF_Tags`.** People read "Tags"
everywhere ("Etiquetas" on a Spanish page); the internal names
(`whats_included`, `uc_tag`, the data attributes) kept their 3.112.0 spelling.
They are managed in the Tags section of Series & Categories by an Admin: add,
rename, archive, restore, delete. **Archiving is term meta
(`_sfaf_tag_retired`, the name storage kept), never a delete**, so a past event
keeps its pills. An archived tag is gone from every picker and from the filter,
and an archived slug in `uc_tag` is dropped before the query
(`only_active_tags()`), so an old link reaches nothing rather than an empty
page. **The editor's picker still shows an archived tag the event holds,
ticked**, and `clean_ids()` keeps it on save: a form may only speak for what it
offered. Nothing is seeded.

**Delete (3.112.1) is the irreversible one**, behind a dialog that counts every
event that has the tag in any status, past and trashed included
(`SFAF_Tags::events_tagged()`). `SFAF_Tags::delete()` takes it off every series
default, forgets its old slugs (`SFAF_Slug_Aliases::forget()`), deletes the
term (which takes the relationships) and retires the embed cache. A `uc_tag`
address naming it then reaches nothing, as an archived one does.

**A block scoped to a tag clamps the visitor's choice with
`effective_organizer()`**, which is a plain intersection and so the right clamp
for tags too: a choice inside the scope narrows it, one outside is dropped, an
archived one is dropped before it gets there, and an old slug is resolved on
both sides first. `tag-scope-test.php` proves all four through the route in all
three modes.

- **The series default** is `_sfaf_series_tags` on the series term, and it goes
  through `SFAF_Series::defaults_for_event()` like every other default: copied
  once, into an event with no tags.
- **Pills**: `SFAF_Tags::pills_html()`, on the event page under Hosted by and on
  list rows, each a link to the calendar with `uc_tag`. The group's
  `aria-label` is the `whats_included` public string in the event's language;
  **tag names print as typed, in any language.**
- **Both public forms carry the picker** and write it at submit.

**Location is not a taxonomy.** It is every venue plus every one-off address an
event names. `location_key_for_event()` gives `v-<venue slug>` or `p-` and ten
hex of an md5 of the lowercased address line, so the same address typed on two
events is one row. `location_index()` maps keys to the published events from
45 days back, and the filter is a `post__in` from it.

**Both dropdowns are the Organizers and groups control with one list**
(`render_pick()`), multi-select with counts, and both list only what the
block's own events carry: a count of zero is not offered. The counts follow the
other filters (`ids_without()`), like the who picker's. **Both are carried in
the address as `uc_tag` and `uc_loc`, through the AJAX handlers and the embed
route's `tag`, `active_tags` and `active_locations`, and by See all events**,
which also closes the 3.110.4 gap: a block scoped to a venue now sends
`uc_loc=v-<slug>`. The generator offers both rows, ticked, and a "One tag"
scope that writes the `tag` attribute.

**A block with no `filters` attribute does not show the new rows** (3.112.2;
3.112.0 gave it all five, which 3.112.2 took to be what took the calendar
down; 3.112.2 failed the same way, so it was not, §7). It
shows `filter_rows_default()`, the three it had before. Tags and Location
appear only where a snippet names them; see "A block shows Tags and Location
only when its snippet names them" (§1).

#### embed.js is a loader, and the calendar is embed-app.js at a version (3.112.1, static since 3.112.2)

**The script URL in a snippet must not carry a version**, and this is a
decision made by a defect rather than a preference. That URL is baked into a
snippet somebody pastes once, so a version PINS it to whatever the plugin was on
the day it was copied rather than busting anything. In 2.10.1 that left host
pages loading an old script, and an old stylesheet with it.

**Unversioned was not enough either**: resources.sfaf.org sends the plugin's
scripts with `Last-Modified` and no `Cache-Control` or `Expires`, so a browser
keeps them for as long as its own heuristic says.

**So `public/js/embed.js` is a loader that holds no release logic.** It reads
`public/js/embed-version.js?t=<the current time, rounded down to five minutes>`,
a static file holding `window.sfafCalendarEmbedVersion`, and adds one script,
`embed-app.js?ver=<that>`. A cached loader is harmless: it reads today's answer.
**The `?t=` bucket is what keeps the answer fresh**: any cache may keep the
version file, but only under that bucket's address, so no browser, proxy or
LiteSpeed holds an old answer longer than five minutes. Rules that keep it so:

- **Nothing in the loader may change in a release.** No version, no payload
  handling, no reload. `embed-filters-test.php` fails on a version number, on
  calendar code, and on a reload in it.
- **It asks PHP nothing.** In 3.112.1 it asked the embed route
  (`embed_version=1`), which made every page view a WordPress request before the
  calendar's own; `embed-budget-test.php` fails if it does again. The route
  still answers that parameter, for a 3.112.1 loader a browser may hold.
- **It never reloads anything.** It adds two scripts, once each. If the version
  cannot be read within eight seconds it loads `embed-app.js` unversioned.
- **Five version places**: the plugin header, `SFAF_VERSION`, the readme,
  `EMBED_JS_VERSION` in `embed-app.js` and `embed-version.js`;
  `version-check.php` refuses a build where they disagree. The app still names
  a mismatch with the payload's `js_version` in the console, never a reload.
- **The generator's preview loads `embed-app.js` directly**, at `SFAF_VERSION`.
- **`public/js/.htaccess`** asks for five minutes on the loader and the version
  file and a day on the rest, in plain `FilesMatch` and `Header` directives,
  since LiteSpeed does not fully support `<If>`. Nothing depends on it.

**The transition happens once.** A browser holding 3.112.0's embed.js, which
was the whole calendar, runs it until its cache lets go; no server can replace a
file a browser chose to keep. That copy still draws against this route, which
`embed-loader-live.php` proves along with the guarantee from here on: a cached
loader from a previous release loads this release's app once the five-minute
bucket turns.

#### A block shows Tags and Location only when its snippet names them (3.112.2)

**A block with no `filters` attribute shows category, organizer and series**,
the three rows it had in 3.111.0 (`SFAF_Shortcodes::filter_rows_default()`).
Tags and Location appear only where a snippet's `filters` names them; "all"
names every row. **The sfaf.org/calendar block lists only
`category,organizer,series`**, so it shows neither until its snippet is
re-copied with them.
#### What retires the embed cache (3.112.1)

**Anything that changes what an embed draws must move the generation**
(`sfaf_embed_cache_version`), or every embed keeps the old answer for ten
minutes. A save, a status change and a trash do it through core's hooks. **Meta
and term writes reach it only through the keys and taxonomies `SFAF_Embed`
watches**, and until 3.112.1 four actions wrote nothing it watched: cancelling
and reinstating (`_uc_cancelled`, `_uc_cancelled_visibility`, from the editor, a
closed day and the series removal screen alike), Remove from the calendar, the
events list's bulk category (`wp_set_post_terms()` alone, now `set_object_terms`)
and a tag archived or restored (term meta). Tags joined the watched taxonomies,
and the multi-day keys and `_uc_private` the watched meta. `cache-flush-test.php`
runs every one through its route with core's hooks firing (`kit_fire_hooks` in
wp-kit.php) and asserts the generation moved; a new action that changes the
public calendar belongs in it.

#### Drafts and Scheduled are the person's own (3.112.0)

Two tabs beside My events and All events, each with its count: Drafts
(`draft`) and Scheduled (`future`), **always `post_author` = the person
looking, admin or not**. They are not an access rule: the gate in 5 still
decides what anybody can open. On these tabs the view is "every date", the view
tabs and the status select are hidden, and the heading names the tab.
`own_status_tabs()` is the one list.

#### A multi-day event is one event with an End date (3.112.0)

**`_uc_multi_day` and `_uc_last_date`, and never `_uc_end_date`**, which is the
GFMP fundraising window (see 3, "Which date counts"). The Schedule card's
"Multi-day event" tick shows End date beside Date; the start time is the first
day's and the end time the last day's. **Multi-day and Repeats exclude each
other**, in the markup (`:has()` hides Repeats) and in the save
(`recurrence_from_post()` returns nothing while it is ticked). It is not
offered on an event that is already in a recurrence group. An End date that is
not after Date is refused with a notice and not stored.

- **One formatter**: `sfaf_ap_range()` ("May 21 to 23, 2027", "Apr 30 to May 2,
  2027", "Dec 30, 2026 to Jan 2, 2027"; Spanish "del 21 al 23 de mayo de 2027"),
  reached through `sfaf_ap_event_date()`. Every surface that printed an event's
  date asks it: list, sidebar, preview, event page, every email and token.
- **`sfaf_event_days()` is the list of days.** The month grid places the event
  on each of them, with a second query for events that began before the grid;
  the list includes an event while it is running; the calendar file ends on the
  last day; the closed-day warning and the closure review check every day.
- **The publish rule** adds `last_date` when the tick is on.
- **Imports**: `SFAF_Sources::sync_multi_day()` sets the tick and End date when
  the end is a different day: always for Eventbrite, and for GFMP only for the
  `EVENT_TYPES`, for the same reason `last_day()` asks.
- **The morning-of reminder** goes on the first day only.

#### Events on a closed day ask their organizer (3.112.0)

The warning above still never blocks. **What 3.112.0 adds is a question, after
the fact, to one person.** `SFAF_Closure_Review`: when a closure is saved,
every published or scheduled event with a day on it gets one email to its
`post_author`, with Keep and Cancel; seven days before a date nobody has
decided, one reminder. Three lists of closure ids on the event record what
happened: `_uc_closed_kept`, `_uc_closed_notified`, `_uc_closed_reminded`. Saving
the closure again sends nothing new. A cancelled event is never undecided.

- **A link never acts.** Keep and Cancel open `caladmin/closed-day/{id}`,
  through sign-in when needed. Keep is a POST from that page
  (`closed_keep`); Cancel there is the editor's own cancel card and dialog. A
  mail scanner following the link changes nothing.
- **Pending has an On closed days tab** for admins and for whoever can edit
  the event. A team member with no other Pending business sees Pending only
  while they have one of these.
- **Both messages are English only** (`'langs' => array('en')` in the catalog),
  and Email Templates disables the language select for them.
- The scheduled task is "Events on closed days". `closure-open-test.php` allows
  this class beside the warning's methods.

#### The keepalive waits for somebody (3.112.0)

**ONLY WHILE SOMEBODY IS THERE (3.112.0, replacing 3.110.5's "an open caladmin
tab never signs out on its own").** A tick renews only when there has been a
click or a keystroke on that page in the last thirty minutes; the clock starts
at page load. An abandoned tab on a shared machine signs out as it did before
3.110.5, and what was typed is in its draft at the next sign-in. The listeners
are `markActive`: the first build named them `touched`, which a `var touched
= []` higher in the file overwrote, so they never ran (7).

#### The /events feed carries a multi-day range (3.112.1)

**A row carries a multi-day event's range since 3.112.1**:
`multi_day`, `last_date` (the same as `date` on a one-day event) and `days`,
every day from first to last; `date` is still the first day and nothing was
renamed. A reader shows the range from `date` to `last_date`, with
`start_time` on the first day and `end_time` on the last.

### Where a submitted picture lives, and why "Use this image" does not work (3.94.0)

**PHYSICALLY**: `wp-content/uploads/calendar-submissions/`, named
`submission-<YYYYMMDD-HHMMSS>-<12 hex>.<ext>`. The submitted filename is
discarded entirely.

**IN THE MEDIA LIBRARY**: it is a real attachment, `post_status: inherit`,
`post_author: 0`, titled "Submitted image". Nothing hides it. It is NOT in the
Calendar media folder, so it never reaches the Images screen or any picker, and
it is not in the folder any picker narrows on.

**REACHING IT**: on the pending row and again in the event editor's request
panel, the thumbnail is an anchor to the full-size file with `target="_blank"`.
So it opens in a tab and is saved from there; there is no `download` attribute.
**It stays reachable after approval**, because the editor's panel draws from the
same meta and the event keeps it.

> **"USE THIS IMAGE" IS BROKEN AND HAS NEVER WORKED.** It calls
> `set_post_thumbnail()`, and `sfaf_event_own_image_url()` then asks
> `SFAF_Media_Folder::holds()`, which is `strpos( $file, 'calendar/' ) === 0`.
> `calendar-submissions/photo.jpg` does not start with `calendar/`, so the rule
> refuses it and the event falls through to its series picture or the
> placeholder. **The row then says "This is the event's picture."** It also
> deletes `_uc_image_url` on the way past, so an event with a working typed URL
> loses it and gains a thumbnail that resolves to nothing.
>
> The anchoring is deliberate and correct: `path_is_inside()` is anchored
> precisely so `calendar-submissions/` is not mistaken for `calendar/`. What was
> never followed through is what that means for a button added later.

**SETTLED IN 3.95.0: THE BUTTON WAS REMOVED.** Mark's model is that a submitted
picture stays out of the calendar folder and off the Images screen, because most
are one-off events and he does not want them becoming permanent images. The only
way the button and the folder rule could agree was to copy the file into that
folder on use, which is the one thing that model rules out. So:

- **A submitted picture is never the event's picture by any automatic route.**
  The way to use one is to download it, size it, and add it on the Images screen
  deliberately.
- **Nothing about a submitted picture touches `_uc_image_url`.** The button
  deleted it, which cost an event its working typed URL and gave it a thumbnail
  that resolved to nothing. The two remaining deletions are the editor's own
  image field acting on what the form posted, and
  `.claude/embed-modes-test.php` counts them, so a third cannot appear as a
  side effect.
- **Widening the folder rule to admit the submissions folder was never one of
  the options.** The rule exists so the calendar draws from one place, and the
  submissions folder is meant to be emptied.

**This entry stays here rather than moving into the body**, because what it
records is a decision not to build something, and that is the kind of thing
somebody proposes again.

### Two things are called the calendar folder (3.86.0, half closed in 3.90.0)

> **NEW UPLOADS ARE NOW FILED IN BOTH**, by discovering the library's taxonomy
> rather than naming it. See the body of this document. **What is still open is
> the BACKLOG**: pictures already on disk and absent from the library folder are
> not retrofitted, because that is a bulk write to somebody else's taxonomy and
> a decision rather than code.
>
> **The two remaining options are unchanged and both are Mark's**: configure WP
> Media Folder to move files on disk when they are filed, or file the strays
> into the library folder in bulk. **Moving files and rewriting stored paths
> stays refused** while anything reads those paths.

**THE REST OF THIS ENTRY IS THE ORIGINAL INVESTIGATION AND IS STILL TRUE.**

**WHAT THE PLUGIN READS: the physical directory.** `SFAF_Media_Folder::holds()`
reads `_wp_attached_file`, core's own record of where the file actually is, and
checks the path starts with `calendar/`, anchored. `SFAF_Media::pictures()`, the
Images screen's query, uses the same anchored REGEXP over the same meta. **Those
two agree with each other**, and always have.

**WHAT THE MEDIA LIBRARY SHOWS: a WP Media Folder taxonomy term.** WordPress
core has no folder UI; that one is the plugin's. Its folders are an ASSIGNMENT
on the attachment, which can be set without the file moving, and a file can be
moved without the assignment following.

> **That is the entire disagreement.** A file physically in `uploads/calendar/`
> but not assigned to the plugin's Calendar folder is visible to the calendar and
> absent from the library view. A file assigned to that folder but physically in
> `uploads/2026/09/` is the other way round. Both states read as "the folder is
> wrong" and neither is a fault in either piece of software.

**REMOVE IS NOT GATED ON OWNERSHIP**, which is worth stating because it looks as
though it is. It is a soft marker, `_uc_media_removed`, offered on any row the
Images screen lists, withheld only when the picture is IN USE. An image Mark
filed into the folder himself has no Remove button because **it is not on that
screen at all**: the screen lists by physical path, so a file the library calls
"Calendar" while it sits in a date directory is not listed, and a row that does
not exist has no button.

**WHICH SHOULD WIN: the physical path, and that is already the recorded
decision.** `PROJECT.md` has said since the picker was built that this filters on
`_wp_attached_file` and never on WP Media Folder's API, so the rule survives that
plugin being removed and depends on metadata core maintains. Going through its
taxonomy would make a third-party plugin load-bearing in the event editor.

**WHAT IT WOULD TAKE TO AGREE.** Either configure WP Media Folder to move files
on disk when they are filed, so an assignment implies a path, or move the strays
and rewrite `_wp_attached_file`, the GUID and every stored `_uc_image_url`.
**A reconciliation REPORT should come before either**, listing the mismatches in
both directions, because until that exists nobody knows how many files are in
which state.

### The list view, rebuilt on a horizontal card (3.82.0)

**PROPOSED, NOT BUILT.** Mark wants the list view on the shape at
`wpeventful.com/events-list/`: a horizontal card per event, picture on the left
in 16:9 with a zoom on hover, title, one meta line of venue, date and time, and
a description excerpt with Read More. No social icons: an event is shared from
its own page.

**THE CALENDAR VIEW IS NOT IN SCOPE.** Some days carry nine events and the grid
gets very tall; that is being reviewed separately.

**INFINITE SCROLL OVER 287 EVENTS NEEDS A SHAPE, and "load forever" is not one.**
A scroll with no sense of how far through somebody is, no way to reach the end,
and a back button that returns them to the top is worse than the pagination it
replaces. The proposal:

- **The count stays at the top**, which the list already renders: "287 events
  coming up". It is the only thing that tells somebody how big this is before
  they start.
- **Auto-load twice, then a button.** Three pages arrive by scrolling and the
  fourth asks. That covers browsing, which is the case infinite scroll is for,
  and stops a visitor who is looking for one thing in December from falling
  through 280 cards. The button says what is left: "Show more (58 of 287
  shown)".
- **The URL carries the page**, so the back button returns somebody to where
  they were rather than to the top, and a link they send opens on the same set.

**IT MUST WORK WITH SCRIPT OFF, like everything else here.** The shape is the one
this calendar already uses for Load More: **the server renders real pagination
and the script layers scrolling on top of it**. The page links are in the markup
and work on their own; `initLoadMore()` intercepts them, fetches the next page
through the same endpoint and appends. With the script gone the list is paged,
which is complete and slower, and nothing is hidden behind a control that cannot
run.

**THE QUERY DOES NOT CHANGE.** The filters, the scope clamp and the server-side
querying stay exactly as they are: every narrowing goes through the query and
nothing is ever done by hiding rows already downloaded.

### The imported events' pictures, and the calendar-folder-only rule (3.82.0)

**INVESTIGATED AND REPORTED, NOTHING CLEARED.** The 2026-09-03 import carried
each event's featured image across from The Events Calendar. That is what an
import normally does, it was not asked for, and it happened without a decision.
The result is pictures outside the calendar folder, in the wrong shape for a 16:9
card, untagged, invisible to the picker and unreachable from the Images screen.

**MARK'S DECISION: only pictures inside the calendar folder are used.** Roxane
is producing the event pictures and those are the ones going on.

**WHICH RUNG SUPPLIES THEM.** Rung one, and both halves of it. The importer
called `attachment_url_to_postid()` and wrote `_thumbnail_id` when it resolved,
`_uc_image_url` when it did not. The sized URL in the report,
`Damn-Daddy-768x512.jpg` against a plan that carries `Damn-Daddy.jpg`, is
WordPress rendering the `large` size of a real featured image, so that one is
`_thumbnail_id`. **Both have to be cleared**; either alone leaves the other
supplying the picture. Nothing was written to rung two: `_uc_external_image` is
the fetch adapters' and the TEC import never touched it.

**HOW TO TELL AN IMPORTED PICTURE FROM ONE MARK CHOSE.** By the file's folder,
and it is good but not perfect. caladmin's picker only ever offers
`uploads/calendar/`, so a featured image outside it was not chosen there. The
gaps, stated rather than glossed: wp-admin's own post editor can set any
attachment, and the caladmin image control has a URL field that writes
`_uc_image_url` by hand. **So the clear must be reported and confirmed before it
runs, never applied blind.**

**WHAT HAPPENS AFTER THE CLEAR IS THE OUTCOME WANTED.** With rung one empty, the
chain falls to the series' picture, which from 3.81.0 resolves to a picture
TAGGED to that series when none is set. That is exactly Roxane's calendar-folder
pictures, so the clear and the end state line up with no third step.

**SUPERSEDED IN 3.83.0: THE RULE IS ENFORCED AT RESOLUTION.** Nothing is
cleared and nothing needs to be. See "A picture outside the calendar folder is
not used" in section 1. The importer guard below stays, because a picture it
never writes is one fewer stored value that means nothing.

**ENFORCEMENT IS ALSO AT THE WRITE, IN THE IMPORTER (3.82.0).** It is the only thing
that has ever created these, and it now skips a picture outside the folder and
reports every one it passed over. So another run of it cannot undo the clear.

**NOT AT THE READ**, and that is deliberate: a filter in
`sfaf_event_image_url()` would leave the wrong value in the database silently
overridden, so the event editor would show one picture and the calendar another,
which is the two-answers-to-one-question fault this project keeps meeting.

**WHAT IS THEREFORE STILL OPEN.** Two routes can still put an out-of-folder
picture on an event, and neither is an import: wp-admin's own post editor, and
the URL field on caladmin's image control. Both are a person choosing something,
which is the case the rule is not meant to override silently. `clear-outside-folder.php`
run in its report mode is the standing check for them.

**THE CLEAR ITSELF IS `.claude/import/clear-outside-folder.php`.** Report mode by
default, undoable, and it matches each picture against `plan.php` so "the import
set this" is a fact rather than an inference. Anything outside the folder that
is NOT in the plan is listed and left alone, because the folder test on its own
cannot tell an import from a person.

### Whether a language belongs as a category, still open

**REPORTED IN 3.75.0, NOT ACTED ON**, because it is a decision about what the
calendar's categories ARE rather than a defect.

**SIX OF THE SEVEN DESCRIBE WHAT AN EVENT IS.** Fundraising, Health Services,
Program Groups, Support Groups, Volunteer and one more say what kind of thing is
happening. **Español says what language it happens in**, which is a different
question about the same event, and an event can be both.

**AND THE FIRST CATEGORY ALPHABETICALLY SUPPLIES THE COLOUR AND THE ICON.**
`sfaf_event_categories()` sorts with `strcasecmp` and
`sfaf_event_primary_category()` takes `[0]`. **Español sorts before every other
category this calendar has**, so a Spanish-language support group is drawn in
Español's colour, with Español's icon, on its card, its placeholder, its month
tile and its chip. It is a support group everywhere except in how it looks.

**THAT IS THE RULE WORKING, NOT FAILING.** One category has to win or a card has
two colours, alphabetical is the only order that does not require somebody to
maintain a ranking, and 3.40.0 settled deliberately that there is no "primary
organizer" field to keep in step. Nothing here is a bug to fix.

**THE THREE ANSWERS, AND THE COST OF EACH.**

| | What it means | Cost |
|---|---|---|
| **Leave it** | Spanish-language events are drawn as Español | The kind of event is invisible on every surface that shows one category |
| **A field, not a category** | Language becomes its own meta, with its own badge | A build, and a decision about what the badge says and where |
| **Rename it so it sorts late** | "Programs in Spanish", say | A rename, and it still wins wherever it pairs with something later still |

**What cannot be recommended from here is which one.** It depends on whether
somebody browsing wants to filter by language, which is a question about the
people using the calendar rather than about the code. The filter bar already
offers categories, so today Español IS a language filter, and that is the thing
the first option quietly keeps.

### The community form's age restriction options, awaiting Mark

**Raised in 3.74.0 with an instruction to report the set before renaming any of
it**, because one of the five opens a required field and two were named in
isolation. Nothing was changed; this is what is there.

| Value stored | Label on the control | What it does |
|---|---|---|
| `''` | Not saying | The default, and the first entry. Stores nothing. `choice_phrase()` returns an empty string, so **the event page shows no age line at all**. |
| `all` | All ages | Prints **All ages** on the event page. |
| `18` | 18+ | Prints **18+**. |
| `21` | 21+ | Prints **21+**. |
| `other` | Something else | **Reveals a companion box and that box is REQUIRED.** Whatever is typed prints verbatim, so this is the escape for "trans and non-binary people 18 and over" and anything else a closed list cannot hold. |

**Two of the five were named as reading badly.** "Not saying" reads as terse for
a default nobody chose, and "Something else" says nothing about what happens
next, which on the one entry that opens a required field is the entry that most
needs to.

**What the replacement has to keep.** The empty value must stay first and stay
the default, because a required-looking list with a real answer at the top
pre-selects that answer, and this control is not required. And whatever `other`
becomes has to signal that a box follows, since somebody choosing it and not
filling the box is refused.

**A set to take with the pair in front of you**, offered rather than applied:

```
''       No age restriction given
all      All ages
18       18+
21       21+
other    Something else, and I will say what
```

Renaming these is one array, `SFAF_Submit::age_options()`, read by the control
and the validator alike, so the stored values do not move and no event changes.
It is a copy decision and not a build.

### Announcing new dates to followers, agreed 2026-08-24

**Part 2 of the work 3.53.0 began.** 3.53.0 established who the followers are
and how somebody becomes one; **nothing yet sends them anything**, and
`SFAF_Follow::active_followers()` is the audience it will read. That method is
uncalled on purpose and is not dead code.

What was agreed: an **organizer's screen** listing the events in a series that
have been added and not yet announced, with an **envelope state** per row,
**send** and **dismiss**, and an email **naming the dates that were added**.

**It is a screen with a person pressing a button, not a hook on creation.**
Nothing fires today when an occurrence is generated or a date is added to a
series, and the six custom actions this plugin defines are all on the RSVP or
opt-in path. That absence is deliberate rather than an oversight to be
corrected: `SFAF_Recurrence::register()` hooks nothing, on purpose, because
generating on `save_post` is what once made saving one event rewrite a term's
worth of them. A schedule is usually built in one sitting — extend a group, add
two one-offs, rename a date — and a trigger on creation would send one email per
occurrence in the middle of somebody's editing. The unit people care about is
"here are the new dates", which only a person can say is finished.

**Dismiss exists because of that same editing session.** A date created and then
removed, or created only to correct a typo, must be closable without mail.

### A parameter nothing passes is a feature nothing has (3.73.0)

> **CONFIRMED ON 3.74.0, AFTER THREE RELEASES AS A DEDUCTION.** The reasoning
> below fitted every symptom and could not be tested, because each release that
> would have proved it went on by hand, which clears the cache. Mark pressed
> **Check for updates** on 3.73.0, it offered 3.74.0, and 3.74.0 installed in
> one click. The cache was the cause, the fix works, and the cycle runs end to
> end. It is recorded because the NEXT cache will want the same question asked
> of it, not because this one is still open.

**WHAT HAPPENED.** 3.72.0 was released correctly and resources.sfaf.org did not
offer it. The release was real, the tag right, the asset correctly named,
`asset_url()` accepted it, and `inject()` would have offered it. Every one of
those was checked and every one passed.

**`inject()` never saw any of it.** `SFAF_Updater::latest()` has taken a
`$force` argument since 3.70.0, and **nothing in the codebase ever passed
`true`**. Both call sites, `inject()` and `details()`, ask without it. So every
answer this plugin has given about whether an update exists came from a
twelve-hour cache that only an install could clear.

**THIS IS THE 3.64.1 SHAPE AGAIN, ONE LEVEL ALONG.** There, the series prefill
card was rendered by a method whose arguments were undefined at the call, so the
card never drew: the call existed, the method existed, the arity matched, the
file parsed. Here the escape hatch existed, was correct, and was never reached.

> **NEITHER BUILD GATE CAN SEE THIS AND NEITHER EVER WILL.** The linter proves a
> file PARSES. The callable audit proves what it CALLS exists and that the
> arity matches. **"Does anything ever pass this argument" is a third question**,
> and it is not a variant of either: an unused parameter is valid PHP with a
> matching arity at every call site. The only thing that finds it is running the
> feature and observing the outcome, which is what `.claude/updater-test.php`
> does.

**AND THE TOOLING TOLD THE OPERATOR THE OPPOSITE.** `publish.sh` and
`build-zip.sh` both ended with "Sites see it within twelve hours, or at once
from Dashboard > Updates". WordPress's **Check again** calls
`wp_clean_update_cache()`, which deletes `update_core`, `update_plugins` and
`update_themes` and **does not touch `sfaf_updater_release`**. Our filter fires
and answers from our own cache. Pressing it could never work.

**THE LESSON, WHICH IS NOT "ADD A CONTROL".** A cache with no override is a
decision to be wrong for up to its TTL, and that is defensible right up to the
day somebody has just released and wants to install. **Every cache this plugin
adds from here needs the answer to "how does a person force it" written down at
the same time as the TTL**, and needs something that actually calls it.

**A SECOND ONE CAME OUT OF THE SAME READING.** `forget()` cleared the cache on
`'update' === $options['action']` and nothing else, and **uploading a zip on the
Plugins screen is `install`**. That is how every release before 3.70.0 reached
this site, so the route used most often was the route that left the cache stale.

**AND A THIRD, FROM THE CHECKER ITSELF.** The first version of
`updater-test.php` planted the loss of `$force` and did not catch it, because
`run_check()` deleted the cache before fetching, which makes an unforced
`latest()` fetch anyway. **The redundancy masked the regression.** The delete
came out so the force carries the whole job, and the plant then failed as it
should. Two of six plants were missed on the first run; both assertions were
rewritten until they failed on purpose. **A checker that has never failed is not
evidence**, which is the rule this project already had and which paid again here.

### A name that does not resolve is the same defect as a name nothing calls (3.73.0)

**THIS IS THE JAVASCRIPT TWIN OF THE DEAD `$force` PARAMETER ABOVE**, found
one release later, and the pair is why both are written down together.

**WHAT HAPPENED.** `portal.js` is FOUR top-level IIFEs, not one. 3.72.0
declared `ucDismissOnBackdrop()` inside the first and called it from the
third and the fourth, which are its SIBLINGS and cannot see into it. Both
calls threw `ReferenceError`.

**IT DID NOT LOOK LIKE AN ERROR, WHICH IS THE PART WORTH KEEPING.** Each
call site throws AFTER `preventDefault()` and AFTER the panel has been moved
into a `<dialog>` that has not been shown yet, and a `<dialog>` with no
`open` attribute is `display: none`. So the click was cancelled, the panel
left the page into an invisible box, and nothing appeared. **Three controls
did nothing at all:** Get a form link on the dashboard, and Approve and
Reject on the pending queue, which is the main action of the screen every
submission and all 287 imported drafts pass through.

> **ONLY ONE OF THE THREE WAS REPORTED.** A control that does nothing is
> reported when somebody needs it that week. Approve had been dead for a
> release and the queue was not being worked through at the time, so the
> more serious failure was the quieter one. **Do not treat one reported
> symptom as the extent of a shared cause**: the instruction that found
> this said so, and it was right.

**NEITHER BUILD GATE COULD SEE IT AND NEITHER EVER WILL.** `node --check`
proves a file PARSES. The callable audit is PHP. "Does this name resolve
from here" is a third question, and it is the same shape as "does anything
ever pass this argument": both are valid, parseable, correctly-spelled code
that does not work.

**`.claude/js-scope-test.js` IS THE CHECK.** It reads every top-level scope
and requires that every call to a name THE FILE ITSELF DECLARES is made from
a scope that can see the declaration. Only our own names, so a browser global
is never flagged and there is no allow-list to keep in step with the
platform. It is deliberately an over-approximation on nesting, so it can miss
a fault and cannot invent one.

**THE RULE, WHICH IS NOT "ADD A CHECK".** Anything two of those IIFEs share
lives at file scope, and the file header now says so at the top where
somebody adding a fifth will read it. A shared helper is the one kind of
thing that cannot be written where it is first needed.

### Three things investigated in 3.72.0, two of them now built

Each was asked for as an investigation. They are here rather than in the
hand-off because the finding is durable even though the decision is not taken.

> **TWO OF THESE SHIPPED IN 3.73.0** and are kept here rather than deleted,
> because what each says about the SHAPE of the problem is what a later
> reader needs and the build note is one line. The RSVP pair and the seed
> defect were built; the wording half of the duplicate control is still a
> proposal.

**1. REINSTATING A CANCELLED EVENT, AND WHAT IT DOES TO REGISTRATIONS.**

Reinstating deletes `_uc_cancelled`, `_uc_cancelled_visibility` and
`_uc_cancelled_at`, and from 3.72.0 the two pieces of prose with them. It touches
**nothing else**.

- **Registrations are untouched and still hold.** They live in their own table
  keyed by event id and nothing on this path writes to it. So a reinstated event
  carries every registration it had, they are live again because
  `is_cancelled()` is false, and its reminders resume.
- **Reinstating unchanged and reinstating on a new date are TWO actions today**,
  in either order, and **the order changes what is sent**. Reinstate first, then
  change the date, and the ordinary save's change-notice prompt offers to tell
  everybody the date moved. Change the date first, then reinstate, and nothing
  is offered at all, because the reinstate action has no prompt.
- **What is missing is a message for the case.** The change notice is written for
  a live event whose date moved. Nobody has been told "the thing you registered
  for is back on, on a date you did not choose", and the people it would go to
  are exactly the people who were told it was off. **BUILT IN 3.73.0.** It is one message, `reinstated`, it goes out whether
  or not the date moved, it carries a cancel link, and it is subject to the
  consent rule like every other manager-caused message. See PROJECT.md 4.

**2. "USE THIS EVENT'S DETAILS ON ANOTHER DATE" ON A MULTI-EVENT SERIES.**

It **does** take a specific row, so the data model is not the problem. The
problem is that **the row is chosen for you and never named.** The handler seeds
from the next upcoming event in the series, or the most recent if nothing is
upcoming. On a series holding several distinct events, PROP holds four, "this
event's details" silently means "whichever of the four happens next", which is a
coin toss to the manager.

> **FIXED IN 3.73.0: `SFAF_Series::seed_from_lists()` is the one rule and
> both callers ask it.** What it was:
>
> **THE TWO SEEDS WERE COMPUTED TWICE, BY DIFFERENT CODE.** The render-side
> seed prefers the next event **in the recurrence group** and falls back to the
> series; the handler's seed asks only the series. On a series with several
> groups those can disagree, so the placeholder shows event A's title and the
> button copies event B. **That is a defect and not a wording problem**, and it
> is the half worth fixing first.

The cheap remedy is to name the seed in the control, which the renderer already
knows: the title placeholder is already built from it. The fuller one is a
per-row "copy this date" action, which is a bigger change.

**3. THE TWO RSVP CONTROLS ARE TWO QUESTIONS, AND ARE ANDed.**

Not a duplicate. `_uc_rsvp_enabled` ("Accept RSVPs", under Capacity) is the data
gate: `SFAF_RSVP` refuses a registration when it is not `'1'`. `_uc_show_rsvp`
("RSVP", under Display) is one of five feature toggles deciding what the event
page draws. `sfaf_event_takes_rsvps()` is **both**.

**So the combination produces a state nothing warns about:** `rsvp_enabled` on
and `show_rsvp` off means an event that accepts registrations and shows no
button. Nothing is broken and nothing says anything.

**BUILT IN 3.73.0.** They stay two questions and the second is **dependent on
the first**, greyed while `rsvp_enabled` is off, which is exactly the treatment
`show_calendar` already had for the same reason and through the same live
script. The save skips it on its own reading of the stored value, because a
disabled input posts nothing and the toggle loop would otherwise write `0`. Collapsing them into one tick was considered and rejected:
"takes registrations" and "shows the button" are genuinely separable, and an
event taking registrations through a link elsewhere is a real case.

> **WHICHEVER CONTROL CARRIES "TAKES REGISTRATIONS" IS LOAD-BEARING.**
> `show_calendar` is not read while `sfaf_event_takes_rsvps()` is true, because
> the calendar file goes out with the confirmation instead. A change here reaches
> Add to calendar.

### The three jobs queued behind everything else, carried since 3.64.0

**MOVED OUT OF `HANDOVER.md` IN 3.72.0**, because none of it is about today and
all three had been carried release after release in a file whose whole job is
what is true right now. Each is a decision already taken about what to do next,
which is what this section is for.

1. **The `/caladmin` design audit.** 106 findings against `portal.css`, never
   written down. 3.64.0 took the control chunk and left it enumerated as a build
   gate rather than a list: `.claude/control-standard-audit.php`. What is left is
   spacing, density and type on individual screens.

2. **Simplify the event editor.** A parade of checkboxes, and several more cards
   since 3.35.0. A rendering-order and disclosure problem, not a data-model one.
   **The control standard went first on purpose:** it is a property of being a
   control, so moving controls between cards cannot undo it.

3. **Tailwind greys are still in `portal.css`.** `#F3F4F6`, `#6B7280`, `#4B5563`,
   `#D1D5DB`, `#E5E7EB` carry the locked and disabled states and are in neither
   the palette nor `DESIGN.md`s derived neutrals. Nothing looks wrong, so 3.64.0
   left them: a separate sweep with its own arithmetic, and the arithmetic is the
   work.

### The image picker stays one calendar folder, weighed 2026-08-21

**LEFT AS IT IS, DELIBERATELY.** Both public forms offer the same folder, and a
second campaign form would offer that same set rather than its own.

`SFAF_Media_Folder::FOLDER` is the single string `calendar`, and the picker is
narrowed to it by a flag on the request. Nothing in the arrangement reads the
series, so "the campaign's own images" is not a setting somebody forgot to turn
on. It is a folder per series, a picker that resolves which one it is standing
in, and an upload path that follows: three changes to a filter that hangs on a
global WordPress hook.

**The reason to wait is what that hook is.** Too narrow fails silently and in
the worst direction: this filter can narrow the WordPress media library itself,
on every screen of the site, for every plugin and every editor, and somebody
writing an unrelated page has no reason to suspect the calendar. That risk is
worth taking to solve a problem somebody actually has. It is not worth taking to
solve one nobody has yet.

**There is one campaign form.** With one, "not series-specific" describes no
observable behavior: the set it offers and the set it would offer are the same
set. Build the split when a second campaign exists and the folders genuinely
differ, because that is also the first moment the right shape is knowable rather
than guessed.

**What would change the answer:** a campaign whose images must NOT be visible to
another campaign's submitters. That is a confidentiality requirement rather than
a tidiness one, and it does not wait for a second form.
