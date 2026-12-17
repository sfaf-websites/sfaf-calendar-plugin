# TESTING.md, SFAF Calendar

**The manual testing backlog.** Everything here is a claim about code that has
never run: there is no WordPress, no database, no browser and no mail in the
build environment, so none of this can be settled by the test suite or by
reading the repository. Each item says what to do and why it needs a person.

**A finished test is DELETED from this file, not marked done.** This is a
backlog, not a record of what has been checked. What a test proved, if it is
worth keeping, belongs in `PROJECT.md`.

**Outstanding: 481 items.** Quick 386, needs real conditions 90, blocked on other
people 5.

---

## 1. Quick — a few minutes at a desk

Opening a screen and looking, loading a URL, pressing a control. Fastest first.

### 1.0 FIRST: installing 3.113.8 on the live site, and the first hour (3.113.0 to 3.113.8)

3.112.0 and 3.112.2 failed from the office network (no connection to
resources.sfaf.org at all) and 3.111.0 cured it each time. **3.113.0 is built
from 3.111.0 and its public calendar is 3.111.0's**, and **3.113.1's embed is
3.113.0's**, both proved by `.claude/embed-identity-test.php`; only the version
number moves. 3.113.1 also changes the event page's contact line (1.289), and
**3.113.2's embed is 3.113.1's**, **3.113.3's is 3.113.2's**, **3.113.4's is
3.113.3's**, **3.113.5's is 3.113.4's**, **3.113.6's is 3.113.5's** and **3.113.7's
is 3.113.6's**, by the same check, and **3.113.8's is 3.113.7's but for the month
buttons under the sidebar** (1.308), which the same check holds to exactly that; 3.113.3 and 3.113.4 change the event page's flyer (1.299) and 3.113.6 its
RSVP form (1.302, 1.304). If any of 3.113.0 to 3.113.7 was never installed, install 3.113.8
directly; the steps are the same. So this
install says whether a version change and caladmin work alone bring the fault
back. The calendar is served from resources.sfaf.org, **LiteSpeed on AWS with
the LiteSpeed Cache plugin**; only www.sfaf.org is on WP Engine.

**Before installing**
- Have `Old Calendar Files/sfaf-calendar-3.111.0.zip` to hand: it is the rollback.
- Know the office's public IP (open ifconfig.me from an office PC), and keep a
  phone with **Wi-Fi off** (mobile data) beside you.
- Pick a time with the usual number of people in the office, since that is the
  condition that failed.

**Install**: Plugins > SFAF Calendar > Check for updates, then Update (or upload
`sfaf-calendar-3.113.8.zip` and choose Replace current with uploaded). Then
**LiteSpeed Cache > Toolbox > Purge All**.

**The first hour, four times** (at install, +15, +30, +60 minutes):
1. **Office network, desktop Chrome**: open sfaf.org/calendar with DevTools
   open, Network tab, **Disable cache** ticked, filter `resources`. Expect
   `embed.js` 200 and the `embed?...` request 200, as on 3.111.0. Click the
   `embed?...` request, Timing tab: **Initial connection under 1 s**.
2. **The same on the phone on mobile data.**
3. **Two other sfaf.org pages with a calendar block** (a program page and a
   sidebar): each draws.

**It has failed if, on any device or network, at any check:** the page shows
"The events calendar could not be loaded just now", any request to
resources.sfaf.org has no status code, or Initial connection runs past 5 s.

**IF IT FAILS, CAPTURE BEFORE ROLLING BACK** (two minutes), because each time
so far the evidence went with the rollback:
- On an office PC, in PowerShell: `Test-NetConnection resources.sfaf.org -Port 443`
  and `curl.exe -v --max-time 20 https://resources.sfaf.org/robots.txt`. Say
  whether each connects. If they hang, the office's address is blocked whatever
  the plugin is doing.
- In DevTools, turn on the **Connection ID** column and note whether a request
  that worked shares an ID with an earlier one.
- Note the time to the minute. Whoever has WHM can then look the office IP up
  in CSF, Imunify360 and LiteSpeed's blocked list for that minute.

**Fastest rollback** (about two minutes, from an already open wp-admin tab or
from the phone): Plugins > Add New > Upload Plugin, choose
`sfaf-calendar-3.111.0.zip`, **Replace current with uploaded**; then LiteSpeed
Cache > Toolbox > Purge All; reload sfaf.org/calendar.

**Why it needs a person:** the live server and the office network, at office hours.

### 1.1 Load the Yoast sitemap and confirm a private event is absent

The one privacy route that runs through a third party's code rather than ours.

### 1.2 Grep the sfaf.org theme for `sfaf_is_in_series` and `sfaf_get_series_name`

Both are theme-facing and called nowhere in this plugin, so they cannot be
deleted until the theme is known not to call them.

### 1.3 Open the WordPress post editor and see whether it shows a Series panel

If it is there, an event can be given two series exactly as it could once be
given two organizers. `PROJECT.md` §7 has why nothing was changed on the guess.

### 1.4 Confirm `uploads/calendar-submissions/` is NOT offered by the caladmin picker

Open **Choose Image** on any event. If a raw submission appears there, the two
folders have collided and unapproved files are being shown to staff.

### 1.5 Upload one picture from caladmin

It must land in `uploads/calendar/` and be offered by the picker straight away.

### 1.6 Open the four screens that carry a picker or an editor

**FAQ Sets**, **the event editor**, **Pending**, and **New or Edit Series**.
Each must return a complete page: it reaches its footer and the sidebar is full
width. FAQ Sets is the one that returned 500 on 3.44.0.

**Worth repeating after any release that touches a screen's assets.**

### 1.7 FAQ editor rows: layout and typography

On **FAQ Sets** in caladmin, and on the FAQ card in the event editor. The
**question sits above the answer** and is full width. The answer box is **about
a paragraph tall** and can be **dragged taller from the grip at its bottom
right**. The text inside it is **Merriweather**, the serif, not the browser
default. Add three or four rows and check they are still readable as separate
rows.

Check the same on the **staff request form** and the **community submission
form**, which draw the same repeater, and in **wp-admin** on a series.

### 1.8 FAQ rows: the ground and the remove button

On **FAQ Sets**, the event editor, both public forms and **wp-admin** on a
series. Each row sits on a light gray ground with its **fields white inside
it**, and four rows read as four rows.

**Remove is a labelled button under the row.** On an **empty** row it removes
with no dialog. On a row where **either** the question or the answer has
anything in it, it asks first. **Type a paragraph into the answer and press
remove without clicking away** — the dialog must still appear, which is the case
that depends on reading the editor rather than the textarea behind it.

### 1.9 The form link and the tab comparison (3.49.0)

Open Pending, press **Get a form link**, then compare a caladmin tab against a
resources tab. Four tabs with the counts you expect, imports and submissions in
one list; both links open in a private window.

**The favicon note here changed in 3.66.0.** The calendar mark is now expected
on caladmin AND on both forms and the notice page, which is item 1.27. What
would still be reaching too far is an ordinary resources.sfaf.org page changing
icon. Check the dialog says **Event Series** rather than Campaign while it is
open.

### 1.10 The three filter toggles and the organizer dropdown (3.50.0)

Regenerate an embed block and try the three filter toggles. Then use the
organizer dropdown, here and in an embed. With only Series on, pills must appear
with no category row above them, and choosing one must change the **count**, not
just the visible rows. The organizer filter never worked before 3.50.0.

### 1.11 The combined view in a browser, on the embed

Not only on sfaf.org. Six releases shipped a fault the suite passed, and four of
them were embed-only. The five things to look at are in `PROJECT.md` §1.

### 1.12 The closure treatment, in a browser, at three widths (3.60.0)

Nothing in the build can see a rendered stripe. Put a closure on a day that
**already has two or three events**, then look at the month grid:

- **Full width.** Pale pink with faint diagonal stripes on the cell (3.151.1), a CLOSED chip with the
  closure's name under it, and **the events still legible on their own white
  panels below it**. The cell should have grown rather than crowded.
- **Narrow the window until the grid collapses to dots** (560px of the
  calendar's own column). The name line goes, CLOSED stays.
- **Narrower still.** CLOSED should still be on a solid patch, never read
  directly over the stripes.

Then the **list** view: one card for the whole span, the same two-line label,
the same stripes, the date range beside it. **The grid and the list must look
like the same thing.**

**Check the embed too**, not only sfaf.org. It gets this by calling the same
renderers, and that is exactly the kind of assumption that has broken before.

### 1.13 The rebuilt filter bar, on the EMBED first (3.61.0)

Everything here is a rendered outcome, and the build can see none of it. **Look
at the embed on sfaf.org before looking at the calendar site**, because four of
the six past faults in this area were embed-only and looked correct here.

- **The dropdown against the search field.** They must not be the same object.
  The dropdown has a chevron and a hairline end-cap; the field has a magnifier
  and neither. Open the dropdown: the chevron must turn over and stay turned
  while the menu is open.
- **The chevron and the magnifier are there at all.** Both are elements now, so
  a theme cannot reset them away, but that is the claim being tested. **Two
  arrows on the dropdown means `appearance: none` lost to a host rule** and
  wants a third class; report it rather than working around it.
- **The panel has a ground.** The bar and the groups row are one tinted panel
  with a hairline seam, not two floating rows. If they are two rounded boxes
  with a gap between them, the browser has no `:has()` and that is the
  documented fallback, not a fault.
- **The two pill rows read as different kinds of filter.** Categories are
  rounded and carry a colour dot; groups are square-cornered and carry none. A
  chosen category fills solid; a chosen group gets a tick. Choosing two groups
  must still show two ticks.
- **The category dots match the cards.** The dot on Fundraising must be the
  colour Fundraising events already carry below.
- **The narrow embed, which is the one that has never worked.** Put the block
  in a sidebar column of about 280px on a wide desktop. The search field and
  the dropdown must **stack full width**. If they sit side by side and overflow,
  the container query is not reaching, and that is the exact fault this release
  claims to have fixed.
- **A phone or tablet.** Every chip, pill and field must be at least 44px tall
  there and unchanged on a desktop.
- **Nothing about behaviour changed, so confirm nothing did.** Searching,
  choosing a category and choosing an organizer must each change the **count**,
  not just the visible rows, and must still work past page one.

### 1.14 An online event, everywhere a location renders (3.62.0)

Make one event online, with a real Zoom link, and tick both delivery boxes. Then
**look at every public surface** and confirm the same two words and nothing else.

- **"Online Event" on the event page**, in the sidebar facts, with a video glyph
  rather than a map pin, and **not a link**. There must be **no "Getting there"
  section and no map** anywhere on that page.
- **The cards, the sidebar rows and the month grid** say "Online Event" where
  they used to say a street.
- **View source and search the page for `zoom.us`.** Nothing. Do the same on the
  embed on sfaf.org, and on the JSON-LD block in the head, which must read
  `OnlineEventAttendanceMode` and a `VirtualLocation`.
- **Untick it and confirm the address does NOT come back.** That is the designed
  behaviour and the control says so; what is being checked is that the screen
  agrees with the sentence.
- **With scripting off** the venue picker and the meeting link are both visible
  and both submit, and saving with the tick on still clears the address.

### 1.15 The two calendar files, one with the link and one without (3.62.0)

The `.ics` route is the only place the link leaves this site outside an email,
and it is the one route on this feature the suite can only model.

- Open the online event's page and press **Add to calendar > Apple / Outlook**.
  That file is the PUBLIC one: **it must not contain the link.** Open it in a
  text editor; `LOCATION` reads `Online Event` and there is no `CONFERENCE` line.
- **Then take the .ics link out of the confirmation email** somebody actually
  received and open that. It carries `CONFERENCE` and a `Join:` line in the
  description. **Delete the `&j=...` from the end of that URL and load it again:
  the link must vanish from the file.** If it does not, the token is not being
  checked and that is the whole gate.
- **Import the confirmation's file into Apple Calendar and into Outlook** and
  see whether either offers a Join button from `CONFERENCE`. Neither is required
  to; the description carries the link regardless. This is worth knowing, not
  fixing.

### 1.16 Duplicating a set, and the collapsed list (3.63.0)

Nothing in the build can open a `<details>`, move a caret, or see two sets at
once. On **FAQ Sets** in caladmin, with at least three sets:

- **Every set is closed on arrival**, showing its name and a count in brackets.
  Open two of them: **both stay open.** If opening the second closes the first,
  a `name` attribute has got onto the group and that is the fault.
- **With JavaScript switched off**, they still open and close. That is why they
  are `<details>` and not script.
- **Press Duplicate this set.** The page comes back with the copy **already
  open** and the **caret already in its name field**, named
  `<original> - copy`. If the page opens with nothing focused, `autofocus` is
  being ignored and the list will fill with sets called "copy".
- **Check the original is untouched:** same name, same questions, still there.
- **Rename the copy, change one of its answers, save.** Reopen the original: its
  answer must be unchanged. Then edit the original and reopen the copy: also
  unchanged. That is the copy-not-link guarantee at set level.
- **Duplicate the same set twice.** Two sets both named `<original> - copy` is
  correct and must not be refused.
- **Check an event that already used the original.** Its questions must be
  exactly what they were. Nothing in 3.63.0 touches an event's stored FAQs.

### 1.17 The event editor's FAQ card, after the removal (3.63.0)

Open any event with FAQs.

- **There is no text box and no "Save these as a set" button** in the FAQ card
  header. The header is the word FAQs and nothing else.
- **"Apply a saved FAQ set" still works**, unchanged: choose a set, press Add
  these questions, and the rows arrive underneath the ones already there.
- **On an event with no sets yet**, the panel above the form points at the FAQ
  Sets screen rather than telling somebody to press a control that no longer
  exists.

### 1.18 Walk every caladmin screen and confirm nothing lost an affordance (3.64.0)

**Fourteen rules that styled a text field were replaced by one, and nine of them
were removed rather than reconciled.** The audit proves the standard is the only
declaration left; it cannot prove that no control depended on a rule that is now
gone for something the standard does not supply. That is a looking job.

Open each screen and check every control has a visible edge, that fields and
buttons read as different things, and that nothing is the browser's own chrome:
Dashboard, Events (list and both filter bars), the event editor including the
Repeats switch, the dates picker, the notification picker and the cancel card,
Series, the schedule screen, Categories, Organizers, Venues, FAQ Sets, Pending,
Dismissed, Registrations, Opt-ins, Users and Teams, Settings, and the sign-in
box. **The sign-in box and the Users screen are the two most likely to have
moved**, because both had rules of their own that were deleted outright.

### 1.19 The select's end cap and its chevron, in Firefox and Safari (3.64.0)

The cap is a 1px `linear-gradient` layer and the chevron is a data-URI SVG, both
on the select's own `background-image`, and the chevron swaps for an upward one
on `:focus`. Chromium is what the build was written against. Check a dropdown in
Firefox and in Safari: one cap, one chevron, the chevron turning over while the
menu is open, and no second arrow from the platform.

**A native `<select>` on iOS and on Android draws its own picker**, so also open
one on a phone and confirm the control still opens normally.

### 1.20 An event that takes registrations has no Add to Calendar button (3.64.0)

The one public change in 3.64.0, and the test suite can only prove the gate is
written.

- **On an event with registrations on**, the event page shows the RSVP button
  and **no Add to Calendar button**. Register, and the confirmation email
  carries both destinations, Google and the `.ics`.
- **On an event with registrations off**, the button is there exactly as before.
- **In caladmin**, the Display card's "Add to calendar" tick is greyed while
  Accept RSVPs is ticked, with the line about the confirmation under it. Untick
  Accept RSVPs and it should become settable **without a save**.
- **The one that needs two saves.** With registrations on, tick Add to calendar
  is greyed at whatever it was; save; switch registrations off; save; the tick
  must still be where the manager left it rather than reset to off.

### 1.21 A cancelled event that takes registrations (3.64.0)

**Deliberately not settled in the build, because the rule as written decides
it and somebody should look at the result.** A cancelled event renders no RSVP
button, so nothing can be confused with Add to Calendar, but it still "takes
registrations" by the stored value, so the Add to Calendar button is absent
there too. Open a cancelled event that has registrations on and say whether an
absent button is right. Adding a cancelled event to a calendar is arguably not
wanted either, which is why this was left as it fell rather than special-cased.

### 1.22 Assign an event to a series by hand, then look at that series' schedule (3.64.1)

**THE PATH THIS EXERCISES IS CORRECT IN THE CODE AND HAS NEVER RUN.** The New
Event series control has not rendered since 3.38.0, so nobody has ever
hand-assigned an event to a series through caladmin, and the one-off-in-a-series
case has only ever existed in theory. The suite proves the control is drawn and
that a pattern edit is scoped to the recurrence group. It cannot prove what a
schedule screen looks like with a hand-added event on it, because there is no
WordPress here to make one.

Take a series that has generated dates from a pattern. Then:

- **Create an event from New Event**, choose that series from "Is this part of a
  series?", and **date it BEFORE the next generated occurrence**. That ordering
  is the whole point: it is the case that made the seed wrong.
- **Open the series' schedule screen.** The new event appears in the list,
  marked **one-off**, with its own Edit and Remove.
- **The pattern form still offers a frequency**, and the sentence at the top of
  the card still describes the real repeat. Before 3.64.1 both would have
  described a series with no pattern at all.
- **Change the pattern.** The generated dates move. **The hand-added event does
  not**, and the count in the confirmation does not include it.
- **Open the hand-added event.** It offers no "edit all upcoming occurrences"
  choice, because it is in no recurrence group. That is correct, not a fault.

### 1.23 The schedule screen's "Create a new event in this series" button (3.64.1)

It has carried the series in the URL since 3.38.0 and the editor dropped it.
Press it and confirm the New Event form opens with that series **already
chosen** in the card at the top, and that saving without touching the control
leaves the event in that series.

### 1.24 "Fill these in" with a series that has a picture (3.64.2)

Everything about this is browser behaviour over a real image URL, and the build
environment has neither. Make a series with an image, then open **New Event**
and choose it.

- **On the card**, the Image row shows a small thumbnail of that picture, not
  `something-1024x576.jpg`. Confirm the row is not noticeably taller than the
  five around it, and that a portrait original is cropped rather than stretching
  the row.
- **Press Fill these in.** The preview under **Featured Image** comes up showing
  that picture, **Remove** appears beside it, and the tag beside the label
  changes from **Placeholder** to **Event-specific**.
- **Save, reopen, and confirm the picture stuck** and the tag still says
  Event-specific. Then change the series image and confirm this event does NOT
  follow it, and that **Reset to series image** on the Edit screen puts it back.
- **Repeat with a series whose picture is a chosen library file rather than a
  pasted URL.** That is the case where the URL field is legitimately left empty
  and the preview has to come from the attachment instead. A blank preview here
  is the defect this release was about, in its other form.

### 1.25 The Display card after the reorder (3.64.2)

Open any event editor and look at the **Display** card. The order is RSVP, Add
to calendar, Donate, Social share, Follow the series. Tick **Accept RSVPs** in
the card below and confirm **Add to calendar** greys immediately, without a
save, and that the line under it reads "Because this event takes RSVPs, the
calendar link goes out with the registration confirmation instead." Untick it
and confirm the tick comes back holding the value it had, and the line goes.
Then save with registration on and reopen, and confirm the stored value is
still what the manager chose rather than "off".

### 1.26 The staff form's picture picker, INCLUDING WITH JAVASCRIPT OFF (3.65.0)

The no-script half is the point of this control and nothing in the build can see
a browser. Open the staff request form from its link (`/?uc_event_request=1`).

- **With script.** The closed control says "No picture chosen". Open it: a
  search box, and a scrollable list of thumbnails with each file name beside
  its picture. Type part of a file name and confirm the list narrows and that
  "No pictures match that" appears when nothing does. Press Escape mid-search
  and confirm it clears the box rather than closing the panel. Click a picture:
  the panel closes and the trigger now shows that picture and its name.
- **Then turn JavaScript off and reload.** This is the assertion that matters.
  **The search box should not be there at all.** The control still opens, the
  full list is still in it, a picture can still be chosen, and **submitting the
  form must attach that picture**. Check the pending row afterwards to confirm
  the right one arrived.
- **On a phone.** The list scrolls inside its own box rather than the page, and
  the rows are big enough to hit.
- **File names that are long and have no spaces** must wrap inside the row
  rather than widening the panel.
- **Look for a picture whose title is really its file name.** It should show the
  file name once, on the file-name line, and no title line above it. A row
  reading "harm reduction 2026 a" above "harm-reduction-2026-a.jpg" means the
  exact test added in 3.65.0 is not matching and wants reporting.

### 1.27 The favicon on the four self-built pages (3.66.0)

Nothing in the build can see a browser tab. Open each of these and look at the
tab: **caladmin**, the **staff request form** from its link, the
**community submission form**, and the page a **follow confirmation link** or a
**registration cancel link** lands on. All four must show the yellow calendar
mark, and it must be the same mark on all four. A blank page icon on any one of
them means that document is not calling the emitter.

**Check Safari too.** It is the reason the PNG exists beside the SVG, and a
browser that takes the SVG and one that takes the PNG must show the same thing.

### 1.28 "All Events" after filling in the Calendar home URL (3.66.0)

**Fill in Settings, Display, Calendar home URL first.** The code half of this
fix does nothing on its own. Then, from a calendar page on sfaf.org, click
through to an event and press **All Events** at the top. It must land on the
page named in that setting, not on the sfaf.org homepage and not on
resources.sfaf.org.

Then check the case that must not have broken: from **resources.sfaf.org/events/**
click an event and press All Events. It should go back to that archive, because
a same-origin referrer still carries its full path.

**A category chip on an event page uses the same resolver**, so try one and
confirm it lands on the calendar page with the filter applied rather than on the
site root.

### 1.29 The team picker on the staff form, WITH SCRIPT OFF (3.66.0)

Open the staff request form from its link. Under **Who should be able
to edit it**, tick one team and send the request. Then, as somebody who is on
that team but is not an admin, open caladmin and confirm **the pending request is
visible and editable** before anybody approves it. That is the whole point of
writing the team on a pending row.

- **Tick three teams and send.** It must come back with an error naming the
  field, with the three still ticked so you can see what you chose, and nothing
  saved.
- **Turn JavaScript off and repeat both.** Nothing here is built by script and
  nothing should behave differently.
- **Then remove yourself from that team** and confirm the event disappears from
  your list on the next page load, without anything being re-saved.

### 1.30 Heading hierarchy on both request forms (3.66.0)

Open the staff form and the community form and look at them as a whole. The
section headings must read as **headings** rather than as slightly bolder field
labels: About the event, When, Where, The picture, Registration, Who should be
able to edit it on the staff form; About you, Where it happens, Contact for the
event on the community form.

**The one thing to look at closely is the rule above a fieldset heading.** A
`<legend>` normally sits inside its fieldset's top border and cuts it, and the
fix for that is a float. If the rule above **The picture** or **Who should be
able to edit it** runs up to the heading, stops, and starts again after it, the
float has been lost. Check the same in Safari.

### 1.31 The five-address field, INCLUDING WITH JAVASCRIPT OFF (3.67.0)

Open the community form at `/?uc_event_submit=<series-slug>`. **About you** now
shows one email box and an **Add email** button.

- Press **Add email** four times. There must be **five boxes and no button at
  all**, not a greyed-out one. Nothing here removes a box, so the button does
  not come back.
- Fill the first box and one other, submit the rest of the form, and check the
  confirmation arrives **only at the first address**.
- **Turn JavaScript off and reload.** There must be exactly one box, it must
  still be required, and the form must still submit. The Add button does
  nothing without script, which is the state this form has always been in for
  one address.
- Submit with something that is not an address in the second box. It must
  refuse and say so, rather than quietly dropping it.

The validator and the button's disappearance are both proved in the suite. What
needs a person is that a real browser posts the array, that the confirmation
goes where it should, and the no-script path.

### 1.32 Approve a submission that named several addresses (3.67.0)

Send a community submission naming three addresses, then open it in **Pending**
and press **Approve**.

- The panel must name the other two addresses, in full, above the ticks.
- With the registrations tick left on, approve it, then open the event's
  notification list. **All three addresses must be on it**, once each.
- Approve a second time. There must still be one of each.
- The published notice goes to the first address only, and says they will start
  getting mail.

**This puts registrant names and email addresses in front of people outside
SFAF**, which is the whole reason the panel names them. Check the wording says
what it does.

### 1.33 The pending row shows a submitted contact (3.67.0)

Open any community submission in **Pending**. The row must show **Contact for
the listing** with the name, email and phone the submitter typed. It rendered
empty on every submission from 3.47.0 to 3.66.0, so a submission made before
this release is the case to look at: the values were stored the whole time.

Compare it with what the published event page shows under the mail icon. The
two read the same function and must say the same thing.

### 1.34 Event links open a new tab, on the embed and in the shortcode (3.67.0)

On a page carrying the calendar, and again on an embed on a different site,
click through from each of these and confirm a **new tab** opens rather than
the page navigating:

- a card title, a card picture and its **View event** button
- a row in the **Upcoming event dates** sidebar
- an event in a **month grid** day cell
- a compact card, and a row in an **"in this series"** list

Then, in the new tab, press **All Events**. It must still go to the calendar
you came from, which is what proves `rel="noopener"` was used rather than
`noreferrer`. **With a screen reader**, each of those links must announce
"opens in a new tab" as part of its name, and the hidden sentence must not be
visible on screen anywhere.

### 1.35 Both request forms, section by section (3.68.0)

Open the staff form and the community form and look at each as a whole. Every
part of both must sit inside a **panel**: a heading, a hairline edge and a light
ground, the same on every section of both forms.

- Nothing should be loose between panels except the robot check and the submit
  button on the community form.
- **The two that were broken are the picture section and the team section on the
  staff form.** They had no edge and no top padding, so they ran straight on
  from the field above. Check those two hardest.
- Nothing should have changed size or weight. If a heading now looks bigger than
  it did, a type step has crept in and the sweep did not see it.

**The heading's own position and the field widths moved to 1.39** when 3.68.1
fixed the layout fault, which covers strictly more than this item did and adds
the narrow width. Do 1.39 as well; neither replaces the other.

### 1.36 The staff form's series, first, filling the picture (3.68.0)

The series question is now the first thing on the staff form.

- Choose a series that **has a photo**. The picture chooser's closed control
  must show that photo and say **The series picture**, and the top row inside
  the list must show it too.
- Now choose a real picture from the list. The closed control must show the one
  you chose. **Go back to the series select and change the series.** The picture
  you chose must not change. That is the whole guard.
- Choose **Not part of one**. The top row must go back to a dashed empty box
  saying **No picture**.
- Send the request and check the pending row: the event must show the series
  photo without anything having been copied onto it.
- **Turn JavaScript off and reload.** The series select must still be there and
  still post; the picture row says "No picture"; the hint above still explains
  what choosing a series does. Nothing on this form may depend on the script.

### 1.37 An event with no location on the pending queue (3.68.0)

Send a staff request with **no venue and nothing in the "If somewhere else"
box**, which the form allows. On the pending queue that row must carry the amber
mark and say **Needs a location**, exactly as an import needing an image does.

Then check the two that must NOT carry it: an event with a venue, and an
**online** event. An online event has no location on purpose, and a permanent
mark on every one of them would train people to ignore the mark.

### 1.38 The private event copy, on both screens (3.68.0)

Open the private control in caladmin and again in the WordPress post editor.
Both must read the same three sentences. Confirm the third one is there: turning
it on gives the event a new link, so a link already shared stops working.

**Then prove the sentence.** On a test event, copy the public address, tick
private, save, and open the old address. It must not resolve to the event.

### 1.39 Both request forms, section by section, and at 770px (3.68.1)

**This is the half no test covers.** `.claude/section-layout-test.php` proves
the rules; it computes no geometry and opens no browser.

Open the staff form and the community form.

- **Every section's heading must sit ABOVE its first field**, not beside it.
  The two that were wrong in 3.68.0 are **When** on the staff form, where Date
  ended up in a roughly 40px column at the right, and **Where it happens** on the
  community form, where Venue did. Check every section on both forms.
- **The Date input and the Venue select must be full width**, the same width as
  Start, End, the street address and the venue website below them.
- **No hint may wrap one word per line.** The Venue select's hint was doing that
  down a narrow column.
- There must be **no large empty area under a heading**.
- **The panel's edge must draw unbroken above each heading.** If it runs up to
  the heading, stops, and starts again after it, the legend is being placed in
  the border again. Check that in **Safari**, which places legends differently.

**Then do all of it again at 770px**, which is the width these forms render at
inside a host page. Narrow is where a field that is sharing a line with a
heading has least room to hide.
### 1.40 The cancel dialog on an event nobody has registered for (3.72.0)

Open any event with no registrations and press **Cancel this event**.

- **Two buttons, not three**, and neither of them says the same thing twice.
- **Escape closes it**, and so does clicking the dim outside it. Both leave the
  event exactly as it was.
- The way out reads **Go back**.

The click-outside half is the only genuinely new behaviour; Escape has worked
since 3.42.0 and was reported as missing, so it is worth pressing to settle
which of the two was actually the problem.

### 1.41 The cancel dialog on an event that HAS registrations (3.72.0)

Same control, on an event with somebody registered. Press **Cancel and email
them** and stop at the second step.

- A box appears asking for anything to add **just for the people registered**,
  with **Go back** beside it.
- Go back returns to the three buttons with nothing lost.
- The box cannot be reached at all through **Cancel without telling them**.

Do not send. This is about whether the second step appears and returns; 2.20
covers what actually arrives.

### 1.42 A cancelled event on the three public surfaces (3.72.0)

Cancel one event, leave it listed, then look at the calendar as a visitor: the
list, the month grid, and the sidebar if the page carries one.

Each should show the word **Cancelled** above the title. Check the month grid on
a phone too, where the day panel is a copy of the cell's own markup.

### 1.43 Take a cancelled event off the calendar and put it back (3.72.0)

On a cancelled event, press **Remove from the calendar**. It should leave the
public listings, keep its own page working and still saying it is cancelled, and
say plainly that nobody was told. Press the control again to put it back.

**Nothing should arrive in any mailbox from either press.** That is the whole
point of the control existing, and it is the one thing only a person watching
mail can confirm.

### 1.44 Remove on the events list, both paths (3.72.0)

On the events list, find an event with registrations that is not cancelled: the
row should offer **Cancel instead**, not Remove. Find one with none: it should
offer Remove behind the portal's own dialog, whose wording now says the event
goes to the WordPress trash and can be restored.

Then check the trash actually holds it.

### 1.45 The publish picker on a real series (3.72.0)

Open a series with several upcoming drafts. Every eligible date should carry a
ticked box; anything ineligible should carry no box at all and say why.

Untick two and confirm the button's own count follows. Press it, then check that
exactly the ticked ones went public and the two you unticked are still drafts.

### 1.46 The FAQ set controls, and whether the editors start (3.72.0)

Open an event with FAQs on it, with the browser console open.

- **One** FAQ set control on the screen, not two, with **Manage sets** beside it.
- The answers should be editors on load rather than raw markup.
- **If they are still not editors, the console now says why.** Copy whatever it
  says and send it: that message is the whole reason this release touched the
  FAQ editors, and without it the fault cannot be diagnosed from here at all.

### 1.47 The three contact boxes on Listing detail (3.72.0)

Open a community submission that carries a public contact. The card should show
**Name**, **Email** and **Phone** filled in from what was submitted. Change one,
save, and check the **event page** shows the change.

That last step is the point: the old single box stored what was typed and the
event page went on showing something else.

### 1.48 Five-minute steps on the time fields (3.72.0)

On New Event and on both request forms, use the up arrow in a time field: it
should move five minutes at a time. Type a time that is not on a five-minute
boundary and try to submit: the browser should refuse it and name the two
nearest valid times.

Then open an imported event whose stored time is off the boundary, if there is
one, and confirm it can still be saved.

### 1.49 The staff request form's repeat section (3.72.0)

Open the staff request form. The repeat control should be the one caladmin's New
Event has: a Never/Daily/Weekly/Monthly/Custom switch, day circles, an Ends
panel and a live summary.

- Choosing **Never** should hide every field under it.
- Choosing **Weekly** and a day should make the summary say how many dates.

Submit one as a repeating request, then open it in caladmin: **the repeat
control should already be filled in with what was asked for, and no occurrences
should exist yet.** If any dates were created before you pressed Save, stop and
say so: that is the one thing this design must not do.

### 1.50 The series selector, on an edit (3.72.0)

Open an existing event. The series selector should be at the top, in its own
card, and there should be **no second one** further down in the Schedule card.

### 1.51 Help icons on series, teams and private events (3.72.0)

Open New Event and press each new glyph. Three panels, each opening under its
card's heading rather than squeezed into the tinted band.

### 1.52 "Use this image" on the pending row (3.72.0)

Find a community submission that arrived with an uploaded picture. Press **Use
this image** on the row, then open the event and confirm the picture is now its
featured image.

**Then look at how it crops on a card.** A submitted photo is whatever shape the
person had, and cards crop to 16:9, so a tall one loses its top and bottom. That
is expected and is worth seeing once before it happens on a published event.

### 1.53 An upload under 1200 pixels wide (3.72.0)

Submit the community form with a small image. It should be refused with a
message naming both the minimum and the width that arrived, and the form should
say the minimum before a file is chosen.

### 1.55 Approve and Reject on the pending queue (3.73.0)

**THESE WERE DEAD FROM 3.72.0 UNTIL THIS RELEASE** and nobody reported it, so
this is the first item to do.

Open Pending on a community submission or a staff request and press **Approve**.
The two-tick dialog should open. Press **Reject** on another: its dialog should
open, with the note box and the tick.

Then check the other two dialogs the same fault killed: **Get a form link** on
the dashboard, and a destructive control anywhere with a confirmation on it.

**Click the dim outside each one.** It should close and do nothing. That is what
3.72.0 was trying to add and never reached.

### 1.56 The events list actions, and the same list on a phone (3.73.0)

Three icons per row now: a pencil, two panels, and a red cross. Hover each and
read the tooltip.

- **No row wraps onto two lines**, whatever is in it.
- A row whose event has people registered shows a **bell with a line through
  it** instead of the cross. Press it: it should open the event **with the
  cancel panel already open and scrolled to**, and it should NOT ask which
  occurrences to edit.
- An **imported** event with registrations shows a **padlock** and nothing to
  press.

**Then open the same list on a phone or tablet.** There is no hover there, so
what matters is that the three icons are far enough apart to hit one at a time.
Try Edit on a middle row and confirm you do not land on Duplicate.

### 1.57 Bulk add a category (3.73.0)

On the events list, tick three events, choose a category, press the button.

- The button's count follows the ticks, and unticking everything disables it.
- **The events keep the categories they already had.** Check one that already
  had two.
- **Select all** ticks the page.

Then try it on a page that includes **a submission awaiting review and an
imported event**, which are both allowed on purpose, and confirm neither is
published or otherwise changed by it.

**As a contributor**, if there is an account to hand: ticking Select all should
add the category to your own events and report how many were skipped.

### 1.58 The Display RSVP tick greys (3.73.0)

Open an event. Under **Capacity**, untick **Accept RSVPs**. The **RSVP** tick
under Display should grey immediately, with a line saying why, and Add to
calendar should ungrey.

Tick Accept RSVPs again and confirm the RSVP tick comes back **as it was**
rather than unticked. Then save and reload and confirm it is still as it was:
that is the half a disabled control quietly posting nothing would have broken.

### 1.59 The FAQ answers on an event whose questions came from a set (3.73.0)

**This is the case three releases of investigation never looked at.** Open an
event that is NOT imported and apply a FAQ set to it, or type two questions by
hand, then save and reload with the console open.

The answers should be **editors on load**, not raw markup and not plain boxes.

**If they are not, copy whatever the console says.** It now names the element.
That message is the whole route to a diagnosis and there is no browser in the
build environment to get it any other way.

### 1.60 The locked FAQ answers on a GoFundMe Pro event (3.73.0)

Open a GoFundMe Pro event from Pending and look at the questions under the
padlock line.

They should read as **prose**, not as HTML tags. They are still not editable and
still say so, which is correct: a fetch owns them.

### 1.61 "Use this event's details on another date" on a series with several groups (3.73.0)

**The half of this that was fixed can only be confirmed on the site**, because
the disagreement needs a series holding more than one recurrence group and
there is no database here. PROP holds four distinct events, Coffee Social two,
Mobile Health Sites two, and the Strut community events three.

Open the schedule screen on one of those. Read the **Title for this date**
placeholder, which names the event the copy is taken from. Then add a date and
open the event it made.

**The event it copied must be the event the placeholder named**: same location,
description, times, category, organizer and questions. Before 3.73.0 the screen
preferred the next event in the recurrence group and the button took the next in
the series, so on these four series the placeholder could name one event while
the button copied another.

### 1.62 The FAQ answers after applying a set, which is the case that was wrong (3.74.0)

**This is the exact thing Mark reported and the exact thing 3.74.0 changes.**
Open a pending event that is not imported, with the console open. Apply a FAQ
set.

The answers should be **editors immediately**, without pressing anything else.
Before 3.74.0 they were plain boxes until Add a manual question was pressed.

Then press **+ Add FAQ**. The new row should get an editor and **nothing else on
the screen should change**, which is the other half: if every box on the screen
still flickers into an editor at that moment, something is still sweeping rather
than starting one row.

**If a row does not get an editor, copy whatever the console says.** It names
the element id. Silence now means something different from what it meant before:
until 3.74.0 silence meant nothing had asked, and asking is what was added.

### 1.63 The editor's buttons on four kinds of event (3.74.0)

Open one of each and read the row of buttons at the foot of the form.

```
a published event      Save changes                    and nothing else
a draft                Save draft, Publish
a pending submission   Save changes, Approve, Reject   (as a calendar admin)
a pending staff event  Save changes, Publish
```

**Approve and Reject must open the same prompts the Pending queue opens**, with
the same two ticks, and must land where approving from the queue lands. If
Approve opens nothing, or if it publishes without asking, stop and say so: the
two are meant to be the same forms.

**And there should be no Publish on a published event.** That is the whole point
of this change.

### 1.64 Delete on the event editor, and what it refuses (3.74.0)

At the foot of the editor, under the cancel card, there is a **Delete this
event** card.

- On an event with **nobody registered**: Delete asks to confirm, then the event
  goes and the list comes back without it.
- On an event **with registrations that has not been cancelled**: there is no
  button at all, only a line saying to cancel it first. That is the same refusal
  the events list makes, and the card should not offer a control that bounces.

### 1.65 Searching My events without losing letters (3.74.0)

**Type a whole phrase into the search box at an ordinary speed**, with pauses,
on the real 259-row list. Nothing typed should be lost, the caret should never
jump, and the list should update under the box while it stays exactly where it
is.

**The address bar should follow along**, so reloading lands on the same search
and the link can be sent to somebody. **Back should leave the list**, not walk
backwards through the word.

Then press a row's **Remove** icon and tick a box for the bulk category control
**after** a search has happened. Both are rebound when the results are replaced,
and if either is dead after searching, say so: that would be worse than what was
fixed.

### 1.66 The Images screen, as three different people (3.74.0)

**caladmin > Images.** It is new, so everything here is unexercised.

- **As an admin:** the grid shows the calendar folder. Tick two, choose a series,
  press Tag; both should carry it and keep anything they already had. Use the
  per-image dropdown on a third. Take a tag off with the small x and confirm the
  picture is still there. Upload a file and confirm it appears in the grid and,
  more importantly, **in the picker inside an event**.
- **As an editor:** the tagging controls are there and **Add an image is not**.
- **As a contributor:** the grid is there and **no tagging control is**.

**Then Untagged.** It is the filter the screen exists for and the one nobody has
seen work.

### 1.67 The picker inside an event opens on the event's series (3.74.0)

Open an event that is in a series with at least one tagged image and press
**Choose Image**. The library should show that series' pictures only. Press
**All calendar images** beside it and the whole folder should be there.

**On an event with no series, the second button should not be on the screen at
all**, because the first one already shows everything.

**As an editor or a contributor, the modal should have no Upload Files tab.**

### 1.68 The hover preview, including a tile on the bottom row (3.75.0)

**Nothing about this has run in a browser.** Open the calendar on a desktop,
month view, and hover an event tile.

- A panel appears after a short pause, holding the picture, the title, the
  date, the times and the place.
- **Move the mouse across a whole week without stopping.** No preview should
  appear at all until the pointer rests on one.
- **Hover a tile on the LAST ROW of the month**, with the grid scrolled so the
  tile is near the bottom of the window. The panel must flip ABOVE the tile
  rather than opening off screen. That is the case the positioning exists for.
- **Hover a tile in the leftmost and rightmost columns.** The panel must stay
  inside the window on both sides.
- **It must be over everything**, including the site header. If it appears
  behind anything at all, say so and say what: that would mean the top layer is
  not being reached, which is the one thing the build cannot check.
- **Tab through the grid with the keyboard.** The preview should follow focus.

**An event with no picture** should show the panel with no image band and no
gap where one would be.

### 1.69 The preview is absent on a phone and a tablet (3.75.0)

**This is the deliberate omission and it wants confirming rather than assuming.**
On a phone and on a touch tablet, tap an event tile in the month grid.

It must open the event **on the first tap**, with no panel appearing first. If a
panel appears, the hover gate is not doing its job and every tile on the
calendar has just become a two-tap control.

### 1.70 The new colours and icons on the category screen (3.75.0)

**caladmin > Series & Categories.** Edit a category.

- The swatches are **sixteen** now. Confirm the six new ones read as clearly
  different from the colours they are shades of, at the size they are drawn.
  They are measured to be, and it is worth one look.
- The icon list is **thirty**, grouped rather than alphabetical.
- **Give Español and Program Groups different icons**, which is the thing that
  prompted this: they have been drawing the same one.
- Save, then look at the category's placeholder on an event with no picture of
  its own: the colour and the icon should both be what was chosen.

### 1.71 What a block opens on, on the site and in an embed (3.75.0)

**In a browser that has never opened the calendar**, or a private window,
because a remembered choice beats the default and that is correct.

The calendar should open on the **month grid**, not the list. Press **List**,
reload, and it should still be the list: the choice is remembered per block.

**Then check an embed on another site** the same way. Both are supposed to open
the same way now, and four places had to agree for that to be true.

### 1.72 The event page on a phone (3.75.0)

**Open an event with registration on, on a phone.**

- **Register is near the top**, under the title and the picture, with the date,
  time and place. Not under the description and not under the FAQ.
- **The thumbnail in the list under the calendar has space against its title.**
  Tap a date in the month grid and read the panel below it.
- **Turn the phone sideways, and try a small tablet.** The page should be one
  column up to about 860px and two above it, and the switch should not leave a
  240px column of text at any width.
- **Nothing should scroll sideways.** If an event description has a table or a
  pasted video in it, that is the case to try: the table should scroll inside
  its own box and the page should not.

### 1.73 The hover preview, on the embed this time (3.76.0)

**1.68 and 1.69 were written for a feature that never ran.** 3.75.0 put it in
the shortcode's script and the calendar is only ever an embed, so everything
those two items asked for is still unseen. Do them now, on sfaf.org.

- Hover a tile: the panel appears after a short pause with the picture, title,
  date, times and place.
- **A tile on the LAST ROW**, with it near the bottom of the window: the panel
  must flip ABOVE rather than open off screen.
- **It must clear the site header.** If it appears behind anything, say what:
  that means the top layer is not being reached, which is the one thing the
  build cannot check.
- **On a phone, tapping a tile must open the event on the FIRST tap**, with no
  panel first.

### 1.74 Name the six pictures, then look at a picker (3.76.0)

**This is the item that turns "the picker shows file names" into a name.**
caladmin > Images. Each picture has a name box under it now.

Give all six a real name, then open the picture chooser on the staff request
form. It should show those names rather than `dsc_0043.jpg`.

**Then tag them with a series** from the same screen, and open the chooser on an
event in one of those series: that series' pictures should lead, under **For
this series**, with everything else below. Until something is tagged the chooser
correctly shows one ungrouped list, which is what it has been doing.

### 1.75 The icon picker, and the two folded lists (3.76.0)

**caladmin > Series & Categories.**

- The icon control is a grid of drawn icons in five labelled groups, not a
  dropdown of words. Choose one, save, and confirm the placeholder on an event
  in that category uses it.
- **Categories opens and Series is folded.** One threshold decides it, at ten
  rows, so a category list that grows past ten folds too.
- **Press each heading**, and confirm both open and shut with nothing else on
  the page moving.

### 1.76 The organizer on the staff request form (3.76.0)

Open the staff request form. **Organizer is the first section**, above Series,
above the picture.

- Choose one and send a request. The pending event should carry that organizer,
  visible in the editor.
- Send another leaving it at **Not sure**. That event must arrive with no
  organizer at all rather than a guessed one.

### 1.77 The FAQ set shows its questions (3.76.0)

On the staff request form, choose a saved set. Its questions should appear under
the select, read-only, and change when a different set is chosen.

**With JavaScript off** they should all be listed, each under a heading naming
its set. That is deliberate: the fold is an enhancement and the complete list is
the fallback.

### 1.79 Fill this in from the last one, on the staff request form (3.77.0)

**Open the staff request form and choose a series that has run before.** A panel
appears under the select offering the location, the times, the description, the
organizer, the picture and the FAQ set, each naming what it would fill in.

- **Press "Fill these in".** Every ticked field should be filled, and the form
  should say how many. Check the venue, the times and the description in
  particular.
- **Type something into the location first, then choose a series.** That row
  should say it would replace what you typed, and should still be ticked: the
  decision is yours.
- **Untick a row and press it.** That field must be left exactly as it was.
- **The date must never be filled in**, and neither must the title.
- **Press "Start from scratch".** The panel goes and nothing is written.

**Then send one.** The point of the control is the request that arrives: confirm
the pending event carries the location, times, description, organizer and FAQ
set that were filled in.

**This is the control whose caladmin twin sat dead for twenty-six releases**
without anybody noticing, so it is worth pressing rather than glancing at.

### 1.80 The preview's two targets, and the tint (3.78.0)

**This replaces 1.78, which described the panel as one link with a clickable
title. 3.78.0 made it two targets and the title is not one, so that item was
deleted rather than left describing behaviour nobody built.** Hover
a tile on the month grid.

- **The panel must not be tinted.** The date, the time and the place should read
  as ordinary text, not as teal links. That was the visible consequence of the
  whole panel being an anchor.
- **Click the picture.** It opens the event.
- **Click the View Event Details pill.** It opens the event, the same way.
- **Click the title, or the date.** Nothing should happen: they are not targets.
- **Tab through the grid.** One stop per tile, and no stop inside the panel.

### 1.81 Naming a picture after its own file (3.78.0)

**This is the case that did not work and is the reason to check rather than
assume.** caladmin > Images.

Find a picture whose file is named after what it is, `cycle-to-zero.jpg` for
instance. Type that same name into its Name box, **"Cycle To Zero"**, and Save.

**It must stick.** The card should show it, and so should the picture chooser on
the staff request form. Before this release the title was saved and then refused
on the way out, so the file name went on showing and the box looked broken.

**Then clear the box and Save again.** It should go back to the file name, which
is what an unnamed picture shows.

### 1.82 The Images screen, laid out (3.78.0)

**caladmin > Images**, on a normal desktop window.

- **Three cards across, not six**, each wide enough that the series dropdown
  shows a full name. "Mobile Health Sites" is the one to look for.
- **One Save per card**, not two. The name and the series are one form: choose a
  series, type a name, press Save once, and both should take.
- **Tag 0 images must not be yellow.** With nothing ticked it should read as a
  plain disabled button; tick one and it should turn primary and say "Tag 1
  image".
- **Add an image is folded shut** at the top. Press it to open.
- **A picture with no name says "no name yet"** beside its Name label, and one
  with a name does not.

### 1.83 The events list's two bulk actions, pressed for the first time (3.79.0)

**caladmin > Events.** The category half has existed since 3.73.0 and **has
never been usable**: the tick boxes were built into the wrong table, so nothing
on this screen could be selected. Both halves are first presses.

**Start by counting cells.** Every row should have a tick column at the far
left, and the header row should have one too. That is what was wrong: a header
cell with nothing under it.

- **Tick two events and add a category.** The button should say "Add to 2
  events" and be disabled until something is ticked. Afterwards the two rows
  should show the new category **beside the ones they already had**, not
  instead of them. This is the promise the control makes twice on screen.
- **Select all, in the header.** It should appear only once the page has
  loaded, tick every box, and show a dash rather than a tick when you then
  untick one.
- **Now the publish half.** Filter to **Status: Draft** so there is something to
  publish. The Publish button counts **only the drafts it may touch**, which
  will usually be fewer than the number ticked.
- **The two numbers should disagree, and that is the test.** Tick a past draft
  and a future one: the category button should say 2, the publish button 1. If
  they ever match when a row is marked as not publishable, the wrong subset is
  being counted and **the publish button is naming events it will skip**.
- **A draft that cannot be published says why**, in small type under its box:
  "already happened", "imported from a source", "no date yet", "a submission",
  "gone at its source". A published row says nothing, on purpose.
- **Press Publish and read the confirmation before accepting it.** It should
  name the count and what is being left out. Then read the message on the page
  afterwards: it should say how many were published and, separately, how many
  could not be and how many were not yours.
- **Then check the public calendar.** This is the only bulk action on the screen
  that reaches it, so the last step is looking at what a visitor now sees.

**With 287 drafts across 32 series, try this on one page of 25 before reaching
for Select all.**

### 1.84 The picker hiding by series, on both public forms (3.80.0)

**DO 1.74 FIRST OR THIS TEST CANNOT PASS.** With none of the six pictures
tagged, every series shows the empty message and nothing else, which is the
feature working and looks identical to it being broken. Tag at least two
pictures to one series and one to another before starting.

**On the community form** (a series' own submit URL), the picker should offer
**only that series' pictures**. Count them against what the Images screen says
is tagged to it. Nothing else may be in the list, and there must be no "For this
series" heading and no "Everything else" group: that is what 3.76.0 did and what
this replaces.

**On the staff request form**, choose a series, then open the picker. Same
answer. Then **change the series and open it again**: the list must change with
it. This half runs in the browser rather than on the server, so it is the half
that can fail on its own.

- **Choose a picture, then change the series to one that does not have it.** The
  choice should go back to "The series picture", and the banner with it. If a
  picture from the old series is still chosen, the form would post a picture
  that is not on screen.
- **Type in the picker's search box after choosing a series.** The search must
  narrow **within** that series and must never bring back a picture from
  another one. This is the specific thing that breaks if the two filters end up
  fighting over the same rows.
- **A series with nothing tagged** must show "No images are available for that
  series yet. Contact MarCom for an event image to be added." and no pictures.
  The "no picture" row stays, and the form must still submit without an image.

**With JavaScript off**, the community form should still be filtered and the
staff form should show the whole folder. That is deliberate and the reasoning is
in `PROJECT.md`.

### 1.85 The banner, and what an upload does not do (3.80.0)

**Both public forms.** The series picture should sit full width across the top.

- **Choose a different picture in the picker.** The banner should change to it,
  with a short zoom. Change it three or four times: the zoom must play every
  time, not only the first, and must not feel slow by the third.
- **On the staff form, change the series.** The banner should follow.
- **A series with no picture must show no banner at all**, not a grey box.
- **Now attach a file under "Or send your own".** The banner must **not** change.
  A thumbnail of what you attached should appear under the field with a line
  saying it has been sent for review. That is the point of the test: the upload
  is a working copy an approver decides about, and the banner would otherwise
  claim it is already the event's picture.

### 1.86 The month arrows, on the embed first (3.80.0)

**Look at the embed on sfaf.org before the calendar site.** These render inside
the host's page and the host stylesheet has caused six documented faults.

- **Previous, Today and Next are one group at the right**, with the month name
  to their left. They were at opposite ends of the header.
- **They have a visible edge.** They had none at all: a rule twenty lines below
  the one that drew it removed it, so what was there was a bare chevron. If they
  still look like floating text the host has beaten our border, and that is worth
  reporting rather than working around.
- **The chevrons are the same size and centred.** They were text characters
  taking the host's font; they are drawn icons now.
- **On a phone or tablet each button is at least 44px.** These are the only way
  to move through months.
- **Page back and forth several times.** The grid and the sidebar must move
  together, which is unchanged and worth confirming after a markup change.

### 1.87 The Upcoming event dates card in the combined view (3.80.0)

**Look at it with the month empty first**, which is the state that showed the
fault and is still easy to reach: navigate to a month with nothing published.

- **The heading band should span the top of its column** and meet the card's own
  edge, with the top-right corner rounded to match. It was inset on all four
  sides with square corners, which read as a card whose top had not been
  finished.
- **"See all events" should read as part of the column**, not as something below
  a box that closed above it.
- **Then look at a month WITH events.** It should look like the same thing with
  rows in it. If the band is right when empty and wrong when full, or the other
  way round, the escape is keyed to the wrong padding.
- **Then narrow the window until the two halves stack.** The band's top-right
  corner should go square: down there it is in the middle of the card, not at
  its corner.

### 1.88 Every tick picker, because none of them has ever run (3.81.0)

**FOUR SCREENS, AND THIS IS THE FIRST TIME ANY OF THEM COULD WORK.** `portal.js`
threw on every page from 3.77.0 to 3.80.0, which killed the script behind all of
these. The boxes always posted correctly, so anything ticked was acted on; what
was dead was the count, select-all, and the button going grey at zero.

On each of the four, tick two things and check the button says **2**, then use
**select all**, then untick everything and check the button goes grey:

- **caladmin > Images**, the Tag button. This is the one that was reported.
- **caladmin > Events**, the Add to category button.
- **caladmin > Events**, filtered to Status: Draft, the Publish button. Its count
  should be the eligible rows only, which is usually fewer than the number
  ticked.
- **A series' schedule screen**, the bulk publish list, where every row starts
  ticked.

**Also press "Fill this in from the last one" on the staff request form.** It has
never run either. `TESTING.md` 1.79 covers what it should fill in.

### 1.89 A series picture that was tagged rather than set (3.81.0)

**caladmin > Images.** Tag a picture to **El Grupo de Apoyo Latino**, or any of
the thirty series the import created, and give it a name. Do **not** go to the
series screen and set a picture.

Then open the **staff request form** and choose that series. The banner should
appear across the top, and the picker's first row should say "The series
picture" with that photograph on it. Before 3.81.0 it showed nothing, because
tagging and setting a series' picture were two different things and only one was
read.

**Then set a different picture on the series screen** and choose the series
again. The set one must win. That is the order that must not invert.

### 1.90 Remove a picture, and try to remove one in use (3.81.0)

**caladmin > Images.** Press **Remove** on a picture nothing is using. Read the
confirmation before accepting: it should say the file is not deleted.

- It should vanish from the grid and from **every picker on both public forms**.
- Choose **Removed** in the filter. It should be there, with **Put back**.
- Put it back and check it is offered again.

**Then try to remove one that is in use.** Set a picture as an event's own image,
or as a series' picture, then try. It must be **refused, naming the event or the
series**. If it removes, something can be stranded and that is the fault to
report.

### 1.91 Alt text, and what must never fill it in (3.81.0)

**caladmin > Images.** There should be **one block above the grid** saying what
Name, Alt text and Series are each for, and **nothing under each card**.

- Type alt text on a picture and press **Save once**. Both the name and the alt
  text should save together; there is one Save per card.
- **Choosing a series must never write anything into the alt text box.** If a
  programme's name ever appears there on its own, that is the fault this was
  built to avoid: a screen reader reads alt text as a description of the picture.
- Check it landed in WordPress: **wp-admin > Media**, open the picture, and the
  Alternative Text field should hold what you typed.

### 1.92 The toggle in the stacked layout, and where its calendar button goes (3.82.0)

**At 700px, which is what sfaf.org gives the block today**, so this is the
default shape rather than something to go looking for.

- **The list and calendar toggle is on screen.** It was not in the markup at all
  in the combined mode, at any width, from 3.45.0 to 3.81.0.
- **Press List.** The month grid, the month name and the upcoming dates column
  should all go, and the list view should be there in their place, paged.
- **Press the calendar button.** It must bring back **the combined layout**, the
  grid with the upcoming dates under it, not a bare month grid on its own. If it
  lands on a grid with no sidebar, the button is going to the wrong view and
  there is no way back to what the block was configured for.
- **Reload after pressing List.** It should still be the list. Reload after
  pressing the calendar button: it should be the combined layout.
- **Then widen the window** until the two panels sit side by side, and check the
  toggle still does both of those.

### 1.93 The sidebar card at 700px, third look (3.82.0)

The band and the content under it were measured into line, so this is confirming
what the numbers say rather than hunting.

- **The heading band is exactly as wide as the list, the month buttons and
  "See all events".** It was 36px wider than all three.
- **"See all events" is inside the card**, near its bottom edge, not below a rule
  with white space under it.
- **The October button row has the same left and right margin as everything
  else** in the column.
- **Check it with the month empty and with events in it.** Both should look like
  the same card with different contents.

### 1.94 Remove, and what it says when it refuses (3.82.0)

**This is the one that did not work for Mark and the code is not wrong**, so the
point of this test is to find out which branch runs.

Press **Remove** on a picture, accept the confirmation, and then **read the
message band at the top of the screen**, which is the thing to look for:

- **"Taken out of the calendar folder"** means it worked. The picture should be
  gone from the grid; choose **Removed** in the filter to see it and put it back.
- **"That picture is still being used"** means it was refused, and the message
  names the event or the series using it. That is the likely one: the
  2026-09-03 import set a featured image on every event it had one for, so a
  calendar-folder picture may well be an event's own image. Change what uses it
  first.
- **Neither message, and the picture still there**, is the case that needs
  reporting, with whatever the page says.

### 1.95 The Add an image panel's two columns (3.82.0)

**caladmin > Images > Add an image.** The **File** and **Series** labels should
sit on one line, with the two controls on the next. The hint about sizes hangs
below the File control, where a hint goes everywhere else.

### 1.96 The calendar folder rule, on a real event (3.83.0)

**This is the big one and it changes what the calendar looks like.** Every event
whose picture came from the import now falls back to its series picture, and
where a series has none, to the category placeholder. **That is expected. The
calendar will look emptier until the new pictures are in.**

- **Open an event that showed an imported picture.** Its card, its month tile,
  its hover preview and its own page should all show the series picture or the
  placeholder. **All of them, or one surface is not reading the rule.**
- **Open that event in caladmin.** The picture card should say the picture comes
  from the series, not that the event has one of its own, and the picker should
  not show the old one as the current choice. The editor and the calendar
  agreeing is the whole point.
- **Now choose a picture from the calendar folder on that event.** It should
  appear everywhere immediately and the editor should call it the event's own.
- **Nothing was deleted.** Check in **wp-admin > Media** that the old picture is
  still there.
- **An imported event from GoFundMe Pro or Eventbrite keeps its source picture.**
  Those are addresses on another site, not attachments, and the rule is not about
  them. If one of those goes blank, report it.

### 1.97 The list view at 700px (3.83.0)

**Press the list button in the stacked layout**, which is what sfaf.org gives
you today.

- **One column of event cards, full width.** It was a column about one character
  wide beside the sidebar, with a Load More button floating in the middle.
- **It should show events.** It said "No upcoming events found." while the
  sidebar beside it listed them.
- **Then press the calendar button** and check the combined layout comes back.
- **Widen the window** so the panels sit side by side, and try both again.

### 1.98 Remove says what is using a picture (3.83.0)

**caladmin > Images.** A picture that an event or a series is relying on should
now show **"In use by ..."** where the Remove button would be, naming what, and
have **no Remove button at all**.

- **A picture nothing uses should still have Remove**, and pressing it should
  take the picture out of the grid. Choose **Removed** in the filter to find it
  and put it back.
- **If a picture shows Remove and pressing it still does nothing**, that is the
  case to report, with whatever the message band at the top of the screen says.
  Every step between the press and the write has been driven in a browser and
  holds, so a failure now is somewhere none of that reaches.

---
### 1.99 A co-hosted event, requested on the staff form (3.84.0)

**The staff request form**, reached by its link. The organizer question
is **tick boxes** now rather than a dropdown, and there is no "Not sure" option:
leaving them all clear is what "not sure" means.

- **Tick two organizers and submit.** Approve it in the pending queue and open
  the event page. It should read **"Hosted by A and B"**, with no serial comma,
  in alphabetical order rather than the order they were ticked.
- **Then check the filter**, which is the reason for the whole change: the event
  should appear under **both** organizers on the public calendar, and both
  counts should include it.
- **Tick none and submit.** The event should arrive with no organizer, exactly
  as it did before this field existed.

This is the half that cannot be checked here: there is no form post, no queue
and no taxonomy write in the build environment.

---

### 1.100 The series prefill fills in every organizer (3.84.0)

**The staff request form**, choosing a series that has run before. Press **Fill
this in from the last one**.

- The organizer row's preview names the joined phrase, for example **"Black
  Brothers Esteem and The Stonewall Project"**. **Every one of those boxes
  should end up ticked**, not just the first.
- This is the exact fault being fixed: the preview promised the whole phrase and
  the form received one name. If the preview still names two and only one box
  ticks, that is the case to report.

Needs a series whose most recent event is co-hosted. If none is, tick two
organizers on any event in a series first, then use that series here.

---

### 1.101 A community submission inherits every organizer (3.84.0)

**The public form at a series' own address.** It asks nothing about organizers
and never has: it derives them from the series' most recent event.

- Use a series whose most recent event has **two** organizers. Submit, approve,
  and open the event. It should carry **both**.
- Before 3.84.0 it carried the first alphabetically only, so a co-hosted
  submission appeared under one team's filter and not the other's.

---

### 1.102 A closure note, on both surfaces (3.84.0)

**WordPress admin > the closures screen.** Add a closure with a **Note**, for
example `The 6th Street Center is open as usual`.

- **On the month grid** the note should appear under CLOSED and the closure's
  name, shortened if it is long, with an **ellipsis** marking the cut and the
  **full text on hover**. Check a crowded day too: the cell should not push the
  events out or overflow.
- **On the list view** the same closure's card should show the note **in full**,
  on its own line.
- **Write a deliberately long note**, longer than about 32 characters, and
  confirm the grid cuts it **between words** rather than mid-word, and that
  hovering still gives the whole thing.
- **An existing closure with no note must look exactly as it did.** Every
  closure on the site today has none, so this is the case that proves nothing
  regressed.
- **On a narrow phone** the note should disappear with the name line, leaving
  CLOSED, and the list card should still carry it.

---

### 1.103 A community submission carries the organizer now (3.85.0)

**This is the one to do first.** No community submission has ever carried an
organizer, and the fix is an ordering change nothing here can exercise.

- Use a series whose **most recent event has an organizer**, and submit through
  that series' public URL. Approve it and open the event.
- It should read **"Hosted by ..."** with the organizer the series' last event
  names. Before 3.85.0 it arrived with none, every time.
- **Then try a series co-hosted by two.** The submission should carry both.
- **A series with no organizer on any event still gives none**, which is correct
  and is not the fault. Nothing is invented.

---

### 1.104 An organizer is required, and the hundred are not blocked (3.85.0)

**caladmin, the event editor.** Three cases, and the third is the one that
matters most because it is the one that could stop people working.

- **A new event with no organizer ticked, pressing Publish.** It should SAVE as
  a draft and say "Saved, and not published. Tick at least one organizer, then
  publish." Nothing typed should be lost.
- **An existing event that HAS an organizer, unticking every box and saving.**
  It should refuse: "Nothing was saved. Tick at least one organizer." The event
  should be unchanged.
- **One of the roughly hundred published events with no organizer.** Open it,
  change something unrelated, for example fix a typo in the description, and
  save. **It must save normally and stay published.** If it refuses, that is the
  case to report at once, because it blocks ordinary editing.

---

### 1.105 The staff form refuses a request with no organizer (3.85.0)

**The staff request form.** Submit with no organizer ticked. It should refuse
and say "Tick everybody putting this on.", with every other answer still filled
in. Nothing typed should be lost.

---

### 1.106 The filter dropdown floats, on the real site (3.85.0)

**The public calendar.** Organizers and groups are one control now.

- **Open it. The calendar must not move.** The old groups list pushed
  everything below it down; this one floats over. It was measured in a headless
  browser, but not on sfaf.org and not inside the Teal embed, where an ancestor
  with a transform is exactly what could break it.
- **Check it inside the embed on the other site too**, at 700px, which is where
  the stacked layout lives.
- **Tick two organizers.** Both should apply, the list should narrow to events
  from either, and the closed control should say "2 selected".
- **Tick one organizer and watch the Groups half.** Groups whose events name
  other organizers should DISAPPEAR. Groups with no organizer on any event
  should STAY. That second part is deliberate and is not a bug.
- **Reopen the panel.** What is ticked should now be at the top of its list.
  While it is open, ticking things must NOT reorder under the cursor.

---

### 1.107 The filter bar with JavaScript turned off (3.85.0)

**This has never worked and is new, so it has never been seen.** Turn scripting
off in the browser and open the calendar.

- The **Organizers and groups** button should still open its panel. It is a
  native popover and needs no script. It will appear centred rather than under
  the button, which is expected: script is what positions it.
- Tick an organizer and press **Apply**. The page should reload filtered, with
  the choice in the address bar.
- **With script on, Apply should not be visible at all**, because the choices
  apply as they are made.

---
### 1.108 The filter dropdown opens under its trigger, everywhere (3.86.0)

**This is the one to do first, and it needs more than one browser.** It opened
in the top left corner of the viewport on sfaf.org. It is a `<details>` now and
is placed by the stylesheet, so there is no script and no platform feature left
to fail.

- **On sfaf.org, and inside the Teal embed at 700px.** Open it. The panel should
  appear directly under the button and the calendar below should not move.
- **In Safari and in Firefox**, which is the point of the change. Chrome alone
  proves nothing here: it supported the thing that broke.
- **Shut, it must be invisible.** A closed `<details>` does not hide an
  absolutely positioned child on its own and that was caught by measuring, so if
  the panel is ever visible before you press anything, report that.
- **Click outside it**, and press Escape. Both should close it.

---

### 1.109 The two columns hold still as groups are hidden (3.86.0)

**The filter dropdown, opened.** Organizers on the left in one third, groups on
the right in two thirds running in two sub-columns.

- **Tick an organizer.** Groups that do not match should disappear. **The two
  columns must not change width or swap places** as that happens.
- **On a phone, and in the narrow embed**, the two should stack into one column.
  The breakpoint measures the block's own column, so check it inside the embed
  rather than only by narrowing the window.

---

### 1.110 Editing a closure (3.86.0)

**WordPress admin, the closures screen.** There was no way to edit one at all
until now, so every closure Mark has made was typed once and could only be
deleted.

- **Press Edit on an existing closure.** The form above should fill in with its
  name, both dates and its note, and the button should read "Save changes".
- **Change the note and save.** The list should show one closure, changed, not
  two. Check the month grid afterwards: a multi-day closure must still mark its
  whole span once rather than appearing twice.
- **Press Cancel**, and confirm the form goes back to "Add a closure" empty.
- **This is what makes the note from 3.84.0 usable on closures that already
  exist.** Adding notes to the ones already recorded is the real test.

---

### 1.111 Search narrows the month grid and the sidebar (3.86.0)

**The public calendar, in calendar view.** Typing in the search box did nothing
to the grid or the sidebar before; it worked only in list view.

- **Type something that matches a few events.** The grid should lose the events
  that do not match, and the sidebar beside it should narrow with it.
- **The caret must stay in the box.** If focus jumps out mid-word, report it: the
  grid is refreshed without replacing the search field precisely to avoid that.
- **Search for something that matches nothing in the month on screen.** The grid
  should say it found nothing for that term rather than "Nothing scheduled",
  and should name the term back.
- **Then clear the search** and confirm the month fills back in. A stale cached
  month here would show everything again only after moving month, which is the
  thing to watch for.

---

### 1.112 Name and alt text at upload (3.86.0)

**caladmin > Images > Add an image.**

- The panel should now show **four fields on a tidy grid**, with File, Series,
  Name and Alt text, and all four labels on the same line as each other.
- **Upload with a Name that matches its own file name**, for example a file
  called `strut-clinic.jpg` named "Strut clinic". The name must STICK. If the
  grid shows the file name instead, the deliberate marker is not being set and
  that is the 3.78.0 fault returning.
- **Upload with both left blank.** It should behave exactly as before and show
  up under the untagged filter.
- **Check the alt text reached the picture**, in the grid's own alt field.

---

### 1.113 The tick boxes line up with long names (3.86.0)

**caladmin, the event editor.** Find an organizer whose name wraps to two lines
in the column. Its tick box should sit level with the FIRST line, not the middle
of the two. **Check the categories in the same way**: they share one rule, so
they should both be right or both be wrong.

---

### 1.114 The dashboard count of events with no organizer (3.86.0)

**caladmin dashboard, Needs attention.**

- It should say how many published events have no organizer. On today's data
  that is about a hundred.
- **Press the link.** It should open the events list showing only those, with a
  band saying it is narrowed and a way back to all events.
- **Set an organizer on one and come back.** The number should go down by one.
  That is the whole point of counting this one and not the others.
- **Editing one of those events must still work normally**, including saving it
  while it still has no organizer. If a save refuses, report it at once.

---
### 1.115 An image uploaded from the event editor (3.87.0)

**This is the one to do first.** It was reported as going nowhere.

- **Edit an event that belongs to a SERIES.** Press Choose Image, upload a new
  picture, and it should appear in the picker immediately and be selectable for
  that event. It should also now be tagged with that series.
- **Then edit an event with NO series** and upload. It should appear too, and
  should NOT be tagged with anything.
- **Check the Images screen afterwards.** The picture should be there with the
  series tag it was given, and in `uploads/calendar/` rather than a date folder.
- **Upload from somewhere else in WordPress** while you are at it, for example a
  page, and confirm it does NOT get filed into a calendar series.

---

### 1.116 Search in calendar view, on the real site (3.87.0)

**No code changed for this in 3.87.0 and that is deliberate.** The whole chain
was proved: typing fires a month request carrying the term, and the server puts
that term on the month query. What could not be tested here is the SQL and the
install.

- **Confirm the site is actually on 3.87.0** before judging this. Plugins > SFAF
  Calendar > Check for updates.
- **Open the browser's Network tab, type in the search box in calendar view**,
  and look for `admin-ajax.php`. There should be a request with
  `action=uc_load_month` and an `s` field carrying what you typed.
- **If that request is there and the grid does not change**, the fault is in the
  SQL or the data, and the response body is what to send back.
- **If that request is NOT there**, the script on the page is older than 3.87.0
  and the cache is the thing to chase.

---

### 1.117 The filter panel, restyled, with no Apply (3.87.0)

- **It should look lighter**: less heavy headings, more space between rows,
  rounder corners, a softer edge.
- **There should be no Apply button.** Ticking an organizer should narrow the
  groups at once and rebuild the calendar about a third of a second later.
- **Tick two or three in a row.** The panel must STAY OPEN throughout. If it
  shuts on the first tick, report that at once: it is the thing most likely to
  have gone wrong with removing the button.
- **With JavaScript off**, Apply should reappear and be the way to apply a
  filter.

---

### 1.118 The upload panel, laid out (3.87.0)

**caladmin > Images > Add an image.** The picture goes on the left and Name, Alt
text and Series on the right.

- **Choose a file.** A preview should appear in the box on the left, and
  **nothing to the right of it should move**.
- **The three labels on the right should be on the same lines as each other.**
  That is the alignment fault reported twice now.
- **Upload with a Name that matches its own file name**, which is the case that
  used to be blanked.

---
### 1.119 Search and the filter dropdown ON THE EMBED (3.88.0)

**On the embedded calendar, not on resources.sfaf.org.** That distinction is the
whole of this release: the embed has its own script and its own route, and the
two previous fixes went to the other one.

- **Type in the search box in calendar or combined view.** The month grid and
  the sidebar should both narrow. Before 3.88.0 only the hidden list changed.
- **Open the Organizers and Groups dropdown and tick an organizer.** The groups
  should narrow at once and the calendar should rebuild about a third of a
  second later. Before 3.88.0 nothing happened at all on an embed.
- **Tick two or three in a row.** The panel must stay open throughout.
- **Clear the search and confirm the month fills back in.** If it only fills in
  after moving month, a cached grid is being served and that is the thing to
  report.
- **Watch the Network tab while you do it.** There should be a request with
  `mode=month` carrying your search in `s`, as well as the `mode=items` one.

---

### 1.120 A release is visible immediately on an embed (3.88.0)

**The embed cache now retires on a plugin update**, which it never did.

- **Update the plugin, then reload a page carrying an embed**, without waiting.
  Whatever the release changed should be visible at once rather than up to ten
  minutes later.
- This is worth one deliberate check because four faults in this project have
  looked arbitrary for want of it, and because it is invisible when it works.

---

### 1.121 An empty month on the embed says why (3.88.0)

**On the embedded calendar.** Search for something that matches nothing in the
month on screen. The grid should name your term back rather than saying nothing
is scheduled. Do the same with an organizer that has no events that month.

---
### 1.122 The filter panel stays open while you tick, ON THE EMBED (3.89.0)

**On the embedded calendar.** It shut on every tick and had to be reopened
between selections.

- **Open it and tick three organizers one after another.** The panel must stay
  open the whole time and the calendar should rebuild about a third of a second
  after the last one.
- **Untick one.** Still open.
- **Watch the groups as you tick.** Groups the chosen organizers do not run
  should disappear AND STAY disappeared after the calendar redraws. If they
  come back a moment later, that is the second half of this fix and it is the
  thing to report.
- **Then the same on resources.sfaf.org**, which had the open state since
  3.87.0 but had the same re-narrowing fault.

---

### 1.123 The month grid reads well on a busy day (3.89.0)

**This is the one that needs Mark's eye rather than a check.** Each event is now
a line: a coloured category dot, the title, the time. No box, no picture.

- **Find the busiest day** and look at the whole month. The row should no longer
  push the rest of the calendar off the screen.
- **The question is whether it is CLEAN AND CLEAR**, which was the condition:
  nine lines of text must not read as a wall. Look at whether the titles line up
  down the left, whether the times line up down the right, and whether the dots
  help or just add noise.
- **A long title is cut with an ellipsis** rather than wrapping. Check that the
  time is still visible on those rows and has not been pushed out.
- **Hover a cut title**: the preview should show the whole thing.
- **On a phone**, tap a day and check the panel below the grid still shows the
  full title wrapped rather than cut.
- **If the lines read as too tight or too plain**, say so with a screenshot.
  The spacing, the dot size and the weight are all one edit; the structure is
  the part that took the work.

---

### 1.124 A stale embed.js now announces itself (3.89.0)

**This is why two releases looked broken when they were not.**

- **After the next release lands**, open an embedded page and look at the
  browser console. If the page is running an old cached `embed.js` there will be
  a warning naming both versions and saying a reload without the cache is what
  fixes it.
- **It does not fix itself**, deliberately. The warning is the fix: it tells you
  which of "the release did not work" and "this page has not got the release yet"
  you are looking at.
- **Worth one deliberate check** that the warning appears when it should and
  does NOT appear once the page has the current script.

---
### 1.125 The Cycle to Zero picture comes back (3.90.0)

**This is the fix for what Mark reported and it needs no action first.** The
series was pinned to the attachment he replaced, which no longer exists, and
that pin stopped the chain reaching the picture he tagged.

- **Open a Cycle to Zero event.** The picture should be there now, from the
  tagged one in the folder, with nothing re-saved.
- **The series page too**, and the community request form for that series.
- **Then open the series screen.** The preview should show the same picture the
  calendar shows. Before this it could show nothing while the calendar showed
  something, or the reverse.
- **Worth doing for the other series as well.** Any series whose picture was
  ever replaced was in the same state, so more than Cycle to Zero may come back
  at once.

---

### 1.126 The picker is no longer a dead end (3.90.0)

**caladmin, the series screen, Choose Image.**

- It should open on the **whole calendar folder**, not only pictures tagged to
  that series. That circularity is why it was blank.
- **"All calendar images" should be visible** beside Choose Image. It has been
  rendered hidden since 3.74.0 and has never been seen by anybody.
- **On the event editor**, Choose Image should still open on that event's series
  and the escape button should still be there beside it.
- **Find a series with nothing tagged and open the picker from the event
  editor.** The empty grid should now carry a sentence saying why it is empty
  and pointing at the escape button, rather than WordPress's bare "No media
  items found".

---

### 1.127 Setting a series picture also tags it (3.90.0)

**caladmin, the series screen.** Choose a picture and save.

- **Check the Images screen**: that picture should now carry the series tag, set
  by the save rather than by a second visit.
- **The old picture keeps its tag.** Changing a series' picture does not untag
  the previous one, deliberately: it may still belong with the series.
- **Only pictures in the calendar folder are tagged.** A pasted URL tags nothing.

---

### 1.128 A caladmin upload appears in the media library folder (3.90.0)

**This is the one that cannot be verified from the build machine**, because WP
Media Folder is not there and its taxonomy name could not be confirmed.

- **Upload a picture through caladmin > Images > Add an image.**
- **Then open the WordPress media library and look at the Calendar folder.** The
  new picture should be in it as well as in `uploads/calendar/`.
- **If it is not**, the discovery did not find the folder, and the thing to
  report is what the Calendar folder is actually called in that library. It is a
  one line correction through the `sfaf_library_folder_term` filter and needs no
  release if the name simply differs.
- **The nine already on disk and missing from the folder are NOT retrofitted.**
  This changes uploads from here on. Filing those is a separate decision.

---
### 1.129 The list view is a table now (3.91.0)

**This replaces the card list entirely.** Thumbnail, title, date and time,
venue, and nothing else.

- **On sfaf.org and in the embed**, at a wide window and at 700px. Rows should
  read as a table: the dates should line up down one column and the venues down
  another, with a hairline between rows and no boxes.
- **Scroll to the bottom.** Infinite scroll should keep working exactly as
  before; the rows are a grid of divs precisely so that did not have to change.
- **On a phone**, the row should stack beside the thumbnail rather than scroll
  sideways. If anything scrolls sideways, report it.
- **The excerpt, the big image and the View event button are gone on purpose.**
  If Mark wants any of them back, that is a decision rather than a fault.

---

### 1.130 The month tile shows the whole title (3.91.0)

- **Find the longest title on the calendar**, for example an Opioid Overdose
  Prevention and Reversal Training. It should now wrap to as many lines as it
  needs, with **no ellipsis anywhere**.
- **The time should be on its own line under the title**, not beside it.
- **The dot should sit against the FIRST line** of a three-line title, not float
  down beside the middle of it.
- **Check a busy day.** It will be taller than 3.89.0 and that is accepted; what
  matters is whether it reads.

---

### 1.131 The dropdown reads as sections and rows (3.91.0)

**The complaint was "a big blob of text and boxes", and the previous one was the
opposite, so the weights were deliberately NOT changed.**

- **Open it.** There should now be a rule under each heading, a hairline between
  rows, a divider between the Organizers and Groups columns, and a rule between
  the two group sub-columns.
- **The headings should sit clear of the first row.** They have been flush
  against it since the panel was built, which was a specificity fault rather
  than a choice.
- **A ticked row should stay visibly ticked** after the pointer moves away.
- **If it now reads as too ruled**, say so: the hairlines are one edit. The
  thing to avoid is going back to changing the weights.

### 1.132 The counts beside each name are the right numbers (3.92.0)

**Every organizer and group in the dropdown now shows `(n)`. Nothing here can be
settled without real data, because the whole question is whether the number
matches what clicking it produces.**

- **Open it and pick any name with a count.** Tick it, let the list redraw, and
  **compare the number of events against what the row said.** They must agree.
  Do this for one organizer and one group.
- **Then select a category first and open the panel again.** The counts should
  have changed: they are computed inside the category. If they did not move at
  all, the category is not reaching `who_counts()`.
- **Tick an organizer and watch the GROUP counts.** They should narrow to what
  that organizer runs. **The organizer counts should NOT all drop to zero**,
  because an organizer's own count deliberately ignores the organizer ticks.
- **Type something in the search box and open the panel.** The counts should
  narrow to the search as well.

### 1.133 Nothing reads (0), and nothing that should be there is missing (3.92.0)

**A name with nothing behind it is now hidden rather than shown as (0). Two
cases are deliberately held out of that and both need a person to confirm.**

- **Count the names in the panel against the taxonomy screens.** Nine organizers
  and twenty-five groups were the numbers given. If the panel now shows fewer,
  the missing ones have nothing upcoming, which is correct, but **check one of
  them on its taxonomy screen to be sure it really has nothing** rather than
  being hidden by a bad count.
- **A ticked name must never disappear.** Tick something, then tick a category
  that leaves it with nothing. The row should stay, reading (0), so it can be
  unticked. If it vanishes, that filter is stuck on with no way off.
- **A group whose events name no organizer must stay visible when an organizer
  is ticked**, reading (0). Roughly a third of groups were in that state while
  the hundred were being set by hand. This is the rule that a plain zero rule
  would have reversed by a side effect, so it is worth one deliberate check.

### 1.134 The panel is tighter and the scrollbar mostly does not appear (3.92.0)

- **Open it on a normal desktop window** and look for a scrollbar inside the
  panel. There should not be one: the content measures 460px and the cap is
  520px. If there is one, the content is taller than it was measured to be and
  the cap needs to go up again rather than the overflow coming off.
- **Then make the browser window short**, about 700px tall, and open it again.
  **It should scroll**, and it should still be possible to reach the last group.
  That is the case the overflow exists for.
- **The rows are 31px.** Tap one on a phone, on the NAME rather than the box.
  The whole row is the target. If only the checkbox responds, the label is
  broken and that is a real defect, not a preference.
- **Look for names broken onto two lines.** Two or three of thirty-four is
  expected and is what the longest names did before the counts existed. If most
  of them are wrapping, say so and say at what width, because the width taken
  back out of the gutters was measured against invented names rather than the
  real ones.

### 1.135 The dropdown headings, and nothing else, carry colour (3.92.0, 3.93.0)

**REWRITTEN RATHER THAN LEFT, because what it described lasted one release. It
asked about teal heading TEXT with a rule under it, which 3.93.0 replaced with a
tinted band after that was reported as not being separation. The half that has
not changed is the half worth keeping: whatever the mark is, only the headings
get it.**

- **No name, count or tick should have taken any colour.** Thirty-five teal
  names would be a field of teal with no separation in it.
- **Look at it beside the rest of the filter bar.** If the two headings now
  compete with the calendar itself, say so; the answer is the amount rather than
  the hue.
- The band itself is 1.138.

### 1.136 Check boxes are top aligned, on every screen (3.93.0)

**Fourteen rules changed and the fix is a different shape from the last two, so
this needs looking at rather than trusting.** The box should sit level with the
FIRST LINE of its label, not the middle of a two-line one.

- **caladmin, the event editor's Classification card.** Categories and
  organizers, where several names wrap. This is the one that was reported.
- **caladmin, the Access card**, the Publish list, the Prefill options and the
  Approve question. All four had their own rule and two of them disagreed with
  the base.
- **WordPress admin**, the event's Display toggles and the Pardot campaign list.
- **The public calendar's filter dropdown**, and the RSVP opt-in on an event.
- **If any box now looks too HIGH**, say so. The 2px offset puts it on the first
  line rather than at the very top of the text block, and that number is the one
  thing here that is a judgement.

### 1.137 No name in the dropdown breaks mid-word (3.93.0)

**"Transformaciones" was rendering as "Transformacione" then "s". It could not
be reproduced in isolation: measured against the real terms the column is wide
enough at every width, so the break was being forced by a property inherited
from sfaf.org's own stylesheet.**

- **Open the dropdown on sfaf.org and find Transformaciones.** It must be on one
  line. Look at the other long ones too: Health Education & Legal Assistance
  Group, Opioid Overdose Prevention and Reversal Training, The Elizabeth Taylor
  50-Plus Network.
- **Wrapping at a SPACE is fine.** Those three take two or three lines and that
  is expected. What must not happen is a word cut in half.
- **If it still breaks**, that is worth knowing immediately, because it means the
  cause is not what was measured. Say which name and at what window width.
- **Check it on a phone as well**, where the panel narrows to one column.

### 1.138 The dropdown after the band, the reorder and Clear (3.93.0)

- **Two tinted bands, one per section.** "Organizers" and "Groups" sit on a light
  teal band now rather than being teal words. If the bands read as too strong or
  too faint, say which, because 18% is the top of the range the heading text can
  stay legible on.
- **Tick something and watch where it goes. It must not move.** Ticked items used
  to jump to the top of their column; they now stay in alphabetical order.
- **Clear all is in the top right of the panel.** Tick several things, press it,
  and everything should clear at once.
- **Tab to it with the keyboard.** It should come BEFORE the checkboxes, not
  after all thirty-five of them.
- **Look for a scrollbar inside the panel on a normal desktop window.** There
  should not be one: the content measures 532px and the cap is 580px. On a short
  window it will scroll, which is what the overflow is for.

### 1.139 Five minute steps, the fourth report (3.93.0)

**Nothing was built for this and nothing was lost. The attribute has been on all
twelve time controls since 3.72.0 and a committed test checks every one. So this
item is about finding out what Mark is actually seeing.**

- **Open a request form, staff or community, and click the time field.** The
  field starts empty on a new form, so it always carries `step="300"` there. If
  the picker still offers every minute, **the attribute is not the mechanism in
  that browser** and that is the thing to report: say which browser and version.
- **Then open an EXISTING event in caladmin and check its start time.** If the
  stored time is not a multiple of five, that control deliberately has no step,
  because `step="300"` on a field holding 6:07 makes the form unsubmittable.
  **Change it to a round time, save, reopen.** The stepper should be there.
- **Confirm the install is current** before either: `SFAF_VERSION` in the plugin
  header against what the site reports.

### 1.140 A place name on both request forms (3.93.0)

- **Send a staff request with a place name and an address**, "Strut" and "470
  Castro St, San Francisco". The event page should read "Strut, 470 Castro St",
  with the name on its own line above the address.
- **Do the same on the community form**, where the name sits above Street
  address.
- **Leave the name blank** on one and confirm the page reads exactly as it did
  before, with no stray comma.
- **The pending queue row should show the NAME**, not the street number.

### 1.141 Promoting a typed place to a venue (3.93.0)

**This writes a row every future event can pick from, so it wants one careful
run before it is used in anger.**

- **On the pending row for an event with a typed place name**, there should be a
  button reading "Add <name> to venues". Press it.
- **Check the Venues screen**: the venue should be there with the address the
  submitter typed, split into its parts.
- **Check the event**: it should now POINT at that venue, with no address text of
  its own. Open it in caladmin and confirm the venue picker shows the venue and
  the address boxes are empty.
- **Now correct the venue's address on the Venues screen** and reload the event
  page. The correction must reach it. That is the whole reason to promote.
- **The button must not appear on either public form.** Check both.
- **Send a second event at the same place and promote it too.** It should reuse
  the existing venue rather than making a second one with the same name.

### 1.142 A small picture is taken and flagged (3.93.0)

- **Send a community submission with a picture under 1200 pixels wide.** The
  submission must go through. It used to be refused.
- **The pending row should show the picture and an amber sentence beside it**
  naming the real width: "That image is 768 pixels wide and needs to be at least
  1200."
- **"Use this image" should still work** on it. The warning is information, not a
  block.
- **Send one over 1200 as well** and confirm there is no warning on that row.

### 1.143 The dropdown's counts, after the move (3.94.0)

- **Open it and look down a column.** Each `(n)` should sit immediately after its
  name with the same small gap on every row, and its digits should sit on the
  same line as the name rather than higher.
- **If a count is still pinned to the right edge**, that is important: it would
  mean something other than a flex-grow on the name is doing it, and the whole
  diagnosis was wrong. Say so, and say at what window width.
- **Count the wrapped names.** Nine of thirty-five is expected against the real
  terms. If it is many more, the gutters are where to look, not truncation.

### 1.144 A ticked row can be seen at a glance (3.94.0)

- **Tick two or three things in different columns and step back from the
  screen.** Each ticked row should have a teal left edge and a light teal fill,
  and the set should be findable without reading the names.
- **If it now reads as too loud**, say so: the edge is the half carrying it and
  the fill could come down without losing the effect.
- **The tick itself should be teal**, not the browser's default blue.
- **The name must still be easy to read on the fill.** It measures 14.5:1, so
  this is a look rather than a check, but say if it is not.

### 1.145 An event description is in one font (3.94.0)

**This needs a real pasted description, which is the whole point.**

- **Find an event whose description was pasted from Word or Outlook** and open
  its public page. All of it should be in the calendar's serif.
- **Bold, italic, links, bullets and numbered lists must all survive.** Only the
  typeface is being overridden. If any of those has gone, that is a defect.
- **Paste something new from Word into the editor, save, and look at the page.**
  Same result.
- **Pasted colour and pasted text size still come through as pasted.** That is
  deliberate and not a fault. Say whether they should be next.
- **Check an FAQ answer too**, which takes the same rule.

### 1.146 Choose Image on an event uses the new picker (3.94.0)

**READ 1.74 FIRST. With none of the six pictures tagged to a series, this picker
will correctly show "No images are available for that series yet" and nothing
else. That is the feature working, and it cannot be judged until tagging is
done.**

- **Open an event in a series that has a tagged picture** and press the picture
  chooser. It should open inline, not as a WordPress modal, showing that
  series' pictures with a search box.
- **Press "All calendar images".** The rest of the folder should appear, and the
  button should go.
- **Choose one and save.** The event's picture should change. Then reopen: the
  chosen one should be selected.
- **Choose "The series picture" and save.** The event should go back to
  inheriting.
- **The Remove button should still work** on an event with its own picture.
- **There is no upload here any more.** If you need a new picture, it goes on the
  Images screen first. Confirm that reads clearly rather than looking broken.
- **The series screen still uses the old modal** and is unchanged. Check it
  still opens.

### 1.147 The three buttons at the foot of the event editor (3.94.0)

- **Save changes is green, Cancel is amber, Delete is red**, on one line.
- **Press Save.** It must still save. The row sits outside the form now and
  reaches it by id, so this is the one thing that would be quietly broken.
- **Press Cancel.** The options should appear below the three buttons rather
  than beside them, and the button should become the panel's heading.
- **Press Delete on an event with no registrations.** It should ask first, then
  delete.
- **Open an event that HAS registrations and is not cancelled.** There should be
  no Delete button at all, and a sentence saying why.
- **Open an event that is already cancelled.** The cancelled state should still
  be a prominent block with "Put it back on", not hidden behind anything.
- **Try it with a keyboard.** Tab should reach all three.

### 1.148 See all events, clear of the corner (3.94.0)

**Reported three times. The fix is on the STANDALONE sidebar, which is the one
nobody had measured.**

- **Find a page with the sidebar block on its own** and look at the bottom of
  the card. "See all events" should sit clearly inside it, with visible space
  between the link and where the card starts curving.
- **Check it with events listed AND with none.** The empty state is where it was
  first noticed.
- **Check the combined view too**, which was always 21px clear and should be
  unchanged.
- **If it still looks wrong, say which of the two you are looking at.** That
  distinction is what took three attempts.

### 1.150 The submitted picture path, with no button (3.95.0)

**"Use this image" is gone. It never worked, so nothing is lost, but the path
that replaces it has never been walked end to end by anybody.**

- **Open a pending community submission that came with a picture.** There should
  be a thumbnail and no button under it.
- **Click the thumbnail.** The full-size file should open in a new tab. Save it
  from there.
- **Add it on the Images screen**, give it a name, tag it to the series, then
  open the event and choose it in the picture picker. That is the whole path and
  it is the one Mark intends to use, so say if any step of it is awkward.
- **Open the same event in the editor.** The request panel should show the
  picture with the sentence "Download it, size it, and add it on the Images
  screen. This file is not used on the event." **It used to say "upload the
  finished one through the image picker", which stopped being possible in
  3.94.0.**
- **Check an event that had a typed image URL.** Nothing about a submitted
  picture should touch it now. The button used to delete it.
- **Send a submission with a picture under 1200 pixels wide** and look at the
  queue row. The amber warning should be a readable sentence beside the row, not
  squeezed into the narrow picture column.

### 1.151 The list view at the embed width (3.95.1)

**All three of these were measured in a headless browser and none has been seen
by a person on sfaf.org.**

- **Open the calendar on sfaf.org in list view** and read down the date column.
  Every date should be two lines, the weekday on the first and the rest on the
  second: "Wednesday," then "September 16, 2026". **Never "16, 2026" alone.**
- **Widen the browser until the calendar has more room.** At a wide enough
  column the date should draw on one line. If it stays two lines everywhere,
  say so.
- **Read down the line under each title.** The category chip and the organizer
  should be side by side on every row, including the long ones. A long organizer
  wraps inside its own space; it must not drop underneath the chip.
- **Look at where the date and the venue sit against the picture.** They should
  be centred against it, not level with its top.
- **Then look at it on a phone.** The picture should still sit beside the title
  at the top of the row, not floating against the middle of the text. That shape
  is deliberately not centred and is the one to check for a regression.

### 1.152 The ticked edge in the filter dropdown (3.95.1)

- **Tick something in Organizers and groups.** The teal edge should be a
  straight vertical line, square at both ends, running the full height of the
  row.
- **The row fill should still have its soft corners**, the same as a row you are
  hovering. If the ticked row is squared off and a hovered one is not, the wrong
  one of the two fixes went in.
- **Tick and untick while watching the rows below.** Nothing should move.

---

### 1.153 A series video on every occurrence, and one event refusing it (3.96.0)

Put a YouTube link on a series with several upcoming dates and open two of those
event pages. The same video plays above the description on both. Then open one
of them, paste a different YouTube link into its Video field, and check that
event alone changes. Then clear that field, tick **This event has no video** on
it, and check the video is gone from that one page and still on the others.

**Why it needs a person:** the resolver is unit tested, but nothing here can
open an event page on sfaf.org and watch a frame load. What is being checked is
that the page the resolver feeds is the page a visitor sees, and that a
`youtube-nocookie.com` frame is not blocked by anything on the live site.

Also paste embed code into the field and confirm it is refused with the message
naming both services, rather than stripped or accepted.

### 1.154 Two extra pictures on a submission, on both surfaces (3.96.0)

Send a community submission with a featured picture and two others. On the
pending row, check the featured one is the large thumbnail and the two others
appear under **Also sent**, each opening the full size file in a new tab. Open
the event in the editor and check the request panel shows the same three, the
featured one first.

**Then take one of them the whole way.** Download it, size it, and put it into
the event's description with **Insert image**: press the button, upload the
sized file, and check it appears in the description at the full width of the
column with rounded corners, both in the editor and on the published event page.
Then reopen Insert image and check that same picture is now offered in the list
under "Or one already uploaded".

**And check the two folders stay apart.** The picture you just added must NOT
appear in the featured picture picker or on the Images screen, and the Insert
image list must NOT offer any calendar picture or any submitted one.

**Why it needs a person:** it needs a real upload of real files through a
browser, and the folder separation is a claim about what two different pickers
show on a real media library. The build environment has no WordPress, no media
library and no browser upload.
### 1.155 The two format ticks on the real editor screen (3.97.2)

Open an event in the editor and work the two ticks in the Location card.

1. Tick **This is an online event**. The meeting link panel appears and the
   venue and address go.
2. Tick **This is a hybrid event**. The online tick must CLEAR itself, and the
   venue, the address, the meeting link and **Places online** must all be on
   screen together.
3. Untick hybrid. The address stays, the link panel and **Places online** go.
4. Now do it the other way round: hybrid first, then online. The hybrid tick
   must clear, and the address must go.

**And watch Accept RSVPs while you do it.** Start from an event with it OFF.
While hybrid is ticked it must be ticked and greyed, with the Display card's
**RSVP** toggle ticked and greyed too, each saying why. **Unticking hybrid must
give it back OFF**, not leave it ticked. Save from a hybrid state and reopen:
the event must be taking RSVPs.

**Why it needs a person:** `.claude/hybrid-live.php` drives the real `portal.js`
in headless Chrome and asserts all of this, but against markup this repository
reconstructs. What nobody has checked is that `render_event_form()` puts the
same attributes on the same real screen, with the real stylesheet, at a real
window width.

### 1.156 The calendar file on a generated occurrence whose description was edited (3.97.2)

This is the fault 3.97.2 fixed, and it needs data only the site has.

Find a REPEATING event whose **seed** has a manual excerpt, or give one an
excerpt in WP admin and regenerate. Open one of the generated dates, change its
description to something unmistakable, and save. Then, on that date's public
page, press **Add to calendar**.

Open the downloaded `.ics` in a text editor and read `DESCRIPTION`. It must be
**the text you just typed**, not the seed's. Then press the **Google Calendar**
button beside it and check its notes say the same thing.

**Why it needs a person:** it needs a real repeating event with a real seed
excerpt, which is a state no test here can construct: there is no WordPress and
no database, and the excerpt is not a field any screen in this plugin offers.

### 1.157 Count the online and hybrid events whose link delivery is switched off (3.98.0)

3.98.0 defaults both ticks under the meeting link to ON, on a new event and on
one switched to online or hybrid. **It changed no existing event**, so any that
were saved with a tick off still have it off and still send no link.

Run this against the site's database and report the number:

```sql
SELECT p.ID, p.post_title, p.post_status
FROM wp_posts p
WHERE p.post_type = 'uc_event'
  AND p.post_status IN ('publish','draft','pending','future')
  AND EXISTS (SELECT 1 FROM wp_postmeta m WHERE m.post_id = p.ID
              AND m.meta_key IN ('_uc_online','_uc_hybrid') AND m.meta_value = '1')
  AND (
    NOT EXISTS (SELECT 1 FROM wp_postmeta s WHERE s.post_id = p.ID
                AND s.meta_key = '_uc_online_send')
    OR EXISTS (SELECT 1 FROM wp_postmeta s WHERE s.post_id = p.ID
               AND s.meta_key = '_uc_online_send'
               AND (s.meta_value NOT LIKE '%confirmation%' OR s.meta_value NOT LIKE '%reminder%'))
  );
```

**Then Mark decides**, which is why this is a count rather than a migration. An
event whose ticks are off may be off on purpose: the meeting link box also holds
a link somebody keeps for their own reference and sends nowhere, which is one of
the four cases the hint under it names.

**Why it needs a person:** there is no database here, and the answer is a
decision rather than a number.

### 1.158 The nine editor and form changes, on the real screens (3.98.0)

Everything below is asserted here and measured in headless Chrome against
reconstructed markup. What nobody has seen is the real screens.

**In the event editor, on an EXISTING published event:**

1. The button row reads **Delete, Cancel event, Save changes**, with Save
   changes green and the largest control in the row. Press **Cancel event** and
   check it opens rather than doing anything.
2. **Capacity is one row** below the address and the meeting link, with one box.
   Tick **This is a hybrid event** and check a second box appears beside it,
   the two marked **In person** and **Online**, without saving.
3. Put a number in each, save, reopen, and check both came back.
4. The **Video** field: on an event whose series has a video, the box reads
   **"Don't show the series video on this event"** and the preview below the
   field is playing the series video with one line above it. On an event whose
   series has none, **the box is not there at all**.
5. Choose a different series in the picker and check the preview and the box
   both follow it, without saving.
6. Paste a YouTube link into the event's own Video field: the preview switches
   to it and the line goes.
7. Clear the description and check the line **"This event will show the series
   description"** appears under the field, and that the published page then
   shows the series description.

**Every time control**, on all of these screens: the event editor, the schedule
editor, the add-a-date row, the WP admin metabox, the staff request form and
the community form. Each is **an hour list beside a minute list**. Open the
minute list and count: **twelve entries**. Set a time, save, reopen, and check
it came back exactly.

**Then the RSVP form on the public calendar**, on a hybrid event: the format
question is one rounded control in two segments, full width, with the chosen one
filled in dark teal and white text. **Tab to it and use the arrow keys**, which
is the half that would be lost if the radios underneath had been removed.

**Why it needs a person:** there is no WordPress and no browser rendering the
real screens here. The harnesses drive the real scripts against markup this
repository reconstructs; what nobody has checked is that the renderers put the
same things on the same real screens, with the real stylesheet, at a real width.

### 1.159 A time the import left off the five-minute grid (3.98.0)

Find an event whose start or end time is not on a five-minute boundary, or set
one through the database. Open it in the editor.

The minute list must offer **thirteen** entries: the twelve fives and that
event's own minute, marked **(current)**. Save WITHOUT touching the time and
check the stored value is unchanged. Then choose a different minute, save, and
check the extra entry is gone on reopening.

**Why it needs a person:** it needs an event holding such a time, which is a
state no test here can construct, and the thing being checked is that a save
that did not touch the field did not quietly round it.

### 1.160 A category pill on the real sfaf.org embed (3.98.1)

Open a page on sfaf.org carrying the embedded calendar and **press a category
pill**. The list must narrow and **stay narrowed**: no reload, and the address
bar unchanged. Press another, then press **All Events**. Then do the same on
resources.sfaf.org, which runs the other script.

**Why it needs a person:** this is the fault as reported, on the real page,
through the real endpoint, and the one thing the headless check cannot include
is a host page. sfaf.org's own theme and its own scripts are on that page too,
and `.claude/filter-submit-live.php` has neither.

> **AND IT MAY NEED A HARD REFRESH.** embed.js is cached by the browser on the
> host page. If a pill still reloads, check the version the console warns about
> before reporting the fix as not taken.

### 1.161 A pill press with JavaScript switched off (3.98.1)

In the browser's site settings, **block JavaScript for resources.sfaf.org**, open
the calendar, and press a category pill. The page reloads, the address carries
`?uc_cat=<that category>` and the list below is that category. Press **All
Events**: `uc_cat` is empty and every event is back. Tick an organizer and press
**Apply**: the category chosen before it is still in the address and still
applied.

**Why it needs a person:** the headless check reads what the browser would send
by asking the form for it, which is the right question but is not the same thing
as a browser with scripting genuinely off rendering the page that comes back.

### 1.162 The asterisks on both public forms, on the real pages (3.99.0)

Open the community form for any series, and a staff request link. Every field
the form refuses without has an asterisk after its label, in the label's own
colour, and nothing else has one. On the community form: choose **Something
else** under Cost and "What it costs" gains a mark; choose Free and it goes.
Tick **Use my name and email** and the contact marks go with the fields. Pick a
venue and **Street address** loses its mark. The top of each form says "Fields
marked * are required."

**Why it needs a person:** `.claude/required-marks-live.php` renders these
forms in a miniature WordPress with no theme, no TinyMCE and no second plugin on
the page. The real pages have all three.

### 1.163 A screen reader on the description box (3.99.0)

With NVDA or VoiceOver, tab into the **Description** editor on either public
form. It should be announced as required. Then tab to **Who is putting this
on?** on the request form: the group should be announced with "(required)".

**Why it needs a person:** the description is a TinyMCE editor, and the
announcement comes from portal.js copying aria-required onto the editor's own
body once it starts. TinyMCE does not run in the headless check.

### 1.164 Publish a new event that is missing a category (3.99.0)

In caladmin, **New Event**: fill in everything except the category and press
**Publish**. The event is saved as a draft and the message reads "Saved, and
not published. Add a category, then publish." Tick a category, press Publish,
and it goes out. Then make another with **only a title** and press **Save
draft**: it saves, with no message about anything missing. Every field the
publish needs has an asterisk, and the top of the form says "Fields marked *
are required to publish."

**Why it needs a person:** `.claude/publish-gate-test.php` runs the real save
in a miniature WordPress; the redirect, the flash on the real screen and the
real button row are not in it.

### 1.165 Save an already-published event that has no category (3.99.0)

Find a published event with no category or no organizer (the 3.85.0 "hundred"
are the likeliest). Change one word of its description and press **Save
changes**. It must **stay published**, with the ordinary "Event saved."

**Why it needs a person:** the rule is that a publish is held, not that a live
event is taken down, and only the real data has live events missing these.

### 1.166 The EveryAction panel keeps what it is given (3.100.0)

On **Settings & Integrations**, open **EveryAction**. Type the API key, the
username and the password, and press **Save Changes**. After the reload the key
and password boxes are empty and say "Saved. Leave blank to keep it"; the hub
address reads `https://hub.sfaf.org` and the tracker ID `162570`. Change the
**Events per page** setting, save again, and press **Test connection**: it must
still log in with what was saved, not report the key or password missing.

**Why it needs a person:** the checks here save through the real
`sanitize_settings()` in a miniature WordPress; the real options screen, its
redirect and a real database are not in it.

### 1.167 Register without an email, on the live form (3.102.0)

On a live in-person event that takes RSVPs, press **RSVP**. Under the email
field read the line "We use your email only for this event: your confirmation,
a reminder, and any changes. It is never shared or added to a list." Type
something into the email field, then tick **I do not use email, or prefer not to
share it.** The field should empty and grey out, and "You will not get a
confirmation, a reminder, or notice of changes." should appear. Register with a
first name. The success screen should **not** tell you to check your inbox.
Then:

1. In caladmin, open that event's registrations: the name is there and the
   email column shows a dash.
2. Check that the notification list got the registration alert, with no Email
   line in it.
3. Register a second person the same way. Both must be listed: two people
   without an email are two registrations.
4. Open RSVP on an **online** event: the box is not there, and "Joining online
   needs an email address for the meeting link." is. On a **hybrid** event, the
   box appears for In person and disappears for Online.

**Why it needs a person:** the form was driven in headless Chrome against a
stand-in server, and the save, the alert and the registrations screen were run
in a model WordPress. The live form, a real database and a delivered alert are
not in either.

### 1.168 Preferences, and the Users screen line (3.102.0)

Sign in to caladmin as a **contributor**. **Preferences** is the last item in
the navigation. Choose **Daily**, tick one venue, save: "Preferences saved."
Reload: the choice is still there. Then sign in as an **admin** and open
**Users & Teams**: under that contributor's address it should read "Daily
digest. Venues: …". There must be no way on that screen to change it.

**Why it needs a person:** the screen was rendered through the real renderer in
a miniature WordPress and read in Chrome, but a real save to user meta, a real
reload and two real accounts are not in it.

### 1.169 Series defaults, and the note in the editor (3.103.0)

Open any series in **Series & Categories**. Under Video there are two new tick
groups, **Default categories** and **Default organizers**. Tick one of each,
save, reload: both still ticked. Then **Events, New Event**: give it a title, a
date, both times and a place, choose that series under "Is this part of a
series?" **without** touching Categories or Organizer, and press **Publish**.
It should publish, with the series' category and organizer on it, and under
each field the line "Filled in from the (series name) series." Untick that
category and tick another, save: the line under Categories goes away.

Last, change the series' default category and save the series. Open the event
from the first step: **its category must not have changed.**

**Why it needs a person:** the save, the editor and the note were run in a
miniature WordPress and read in Chrome, but not against a real database, where
term meta and term relationships are real rows.

### 1.170 Approve an event that is not complete (3.103.0)

Find a submission in **Pending** with no category, or remove its category in the
editor and save it without approving. Press **Approve** on its row and answer the
dialog. It should **not** be published: the flash reads "Not approved. It is
still waiting, and nobody has been told.", and under it a box lists the event by
name, as a link, with "needs a category". It is still in the queue, and the
person who sent it got no email. Give it a category and Approve again: it
publishes as before.

**Why it needs a person:** the route was run to its redirect in the test kit,
which has no real redirect, no real flash on the next page and no real mail.

### 1.171 The events list's bulk messages, which never showed before (3.103.0)

On **Events**, tick two drafts and use **Add to events** with a category. The
page should come back with "(category) added to 2 events. They kept the
categories they already had." Until this release **nothing** showed here, and on
PHP 8 the page may have stopped with an error. Then tick one complete draft and
one with no category and press **Publish**: "1 event published", and a box
naming the other with "needs a category".

**Why it needs a person:** the two messages were rendered in the test kit, but
whether the live site was erroring on Add to events depends on the server's PHP
version, which only the site can show.

### 1.172 The pending queue's bulk bar (3.103.0, one panel 3.104.0)

On **Pending**, every row has a tick, and above the list there is one panel:
**Series**, **Categories** and **Organizers** side by side, one **Apply** under
them, then **Publish** and **Dismiss**. With nothing ticked every button reads 0
and is greyed. Tick one row that already has a category, tick an organizer only
and press **Apply**: the row gets the organizer and **keeps its category**. Tick **Select every event in this list**: the numbers
fill in, and **Publish counts only the rows that do not say "Not ready to
publish"**. Tick one submission and press **Dismiss**: nothing is dismissed and
the box names it, "a submission, which is rejected from its own row".

**Why it needs a person:** the counts were read in headless Chrome over a
rendered copy of the page, not the live one, and the confirmation dialogs were
not pressed.

### 1.173 Publish a new event with both times, and change the times on one (3.104.0)

**Do this first after updating.** New Event: title, date, **Start 6:00 pm, End
7:30 pm**, a category, an organizer, a description, a place. Press **Publish**.
It should say it was published, not "Add a start time and an end time". Reopen
it: both times are there. Then open any published event, change its start time,
press **Save changes**, reopen: the NEW time is there. Last, a new event with a
start and no end: Publish should say "Add an end time, then publish."

**Why it needs a person:** the fault only existed on a real WordPress request.
The check drove the real editor in Chrome and ran the post through the hook the
way WordPress does, but not through WordPress itself.

### 1.174 Submit both public forms with times (3.104.0)

**From 3.98.0 until this release both forms refused every submission with
"Give a start time."** Fill in the staff request form and the community form
for a series, with a start and an end time, and submit each. Both should be
accepted and land in Pending with the times shown on the row. If anybody
reported being unable to submit an event since mid-September, this is why.

**Why it needs a person:** real forms on the real site, with Turnstile and a
real request.

### 1.175 A typed image URL beats the series picture (3.104.0)

Open an event in a series that has a picture. In **Or an image URL**, paste the
address of a picture in the media library that is NOT in the calendar folder
(one under uploads/2026/…). Save. The tag beside Featured Image should read
**Event-specific**, and the event page, its card on the calendar and its tile's
hover preview should all show that picture, not the series one. Empty the box
and save: the series picture comes back.

**Why it needs a person:** the renderers were read in the test kit, not on the
real pages or the embed on sfaf.org.

### 1.176 Existing events' emails now carry the donate line (3.105.0, moved into email in 3.106.0)

**Do this first after updating.** 3.105.0 put a Donate button on every event
page; 3.106.0 took every Donate button off the public pages and put one line in
two emails instead: "Support this work: donate to SFAF." in the confirmation and
the morning-of reminder, after the details and before the cancel line. An event
with no link of its own inherits one: its series' link, or the SFAF default in
Settings. Open three event pages and confirm **no Donate button** on any, nor on
the public list's rows. Then register yourself for one event with its own
GoFundMe link, one in a series and one on its own: each confirmation's line
goes to the event's link, the SFAF default, and the SFAF default. If the line
should not be in most emails, empty **Settings, Display, Default donation link
in emails** and save.

**Why it needs a person:** real mail through Postmark, and whether the line is
wanted in every registrant's email is Mark's call.

### 1.177 The donate list in the editor, and a series link (3.105.0)

New Event: the card's list starts on **SFAF default**. Choose **Custom**: the
link box appears. Choose a series in "Is this part of a series?" that you have
given a **Donation link** on its series screen: the first entry reads **Series
link**, and that series is also offered by name. Save one event on **None** and
one on the series, and register for each: the first's confirmation has no donate
line, the second's goes to the series link.

**Why it needs a person:** the list was driven in the test kit's browser; the
real series screen save and real mail were not.

### 1.178 A closure with what stays open (3.105.0)

**WordPress admin, Events, Closures**: edit Thanksgiving (or add a test
closure), press **Add a row**, pick a venue and hours, save, and reopen it: the
row is there. On the public calendar: the month grid's closed day shows the
line under Closed in green; on a phone, tap the day and the panel under the
grid shows it; a list view that reaches that date shows it on the closure card.

**Why it needs a person:** the real admin screen and the embed on sfaf.org.

### 1.179 The closed-day warning, and Publish's one question (3.105.0)

New Event: pick a date on a closure. A red line under the date names it. Fill
the rest in and press **Publish**: one question, "SFAF is closed on …. Hold
the event anyway?". **Cancel** leaves you on the form; **Publish** publishes.
**Save draft** on a closed date asks nothing. Then a weekly repeat across two
closures: the line names both dates.

**Why it needs a person:** a real browser's dialog, which the headless check
had to help along.

### 1.180 The line under the date on both public forms, and the pending flag (3.105.0)

On the staff request form and the community form, pick a closed date: the same
line appears under the date and nothing stops you submitting. Submit one. On
**Pending** its row shows **Closed: Thanksgiving** beside the date.

**Why it needs a person:** the real forms, with Turnstile, and a real submission.

### 1.181 Remove a registration (3.105.0)

Register yourself for a test event, once with an email and once ticking "I do
not use email". On the event's registrations list press **Remove** on each: the
question names the person; the row turns Cancelled with "Removed by" and your
name under it; the count on the events list drops; the notification list gets
the usual cancellation alert naming that person. **If Remove shows a database
error, the schema update to version 9 did not run**, and that is the thing to
report.

**Why it needs a person:** a real database, whose new column is added on the
first load after updating, and real mail.

### 1.182 Help text inside a card heading reads in sentence case (3.105.0)

New Event: press the **?** beside "Is this part of a series?". The help reads in
ordinary sentence case, not capitals. Same for the **?** on the team card of an
existing event.

**Why it needs a person:** it was measured in Chrome on the test kit's render,
not on the live caladmin with its real fonts.

### 1.183 The Settings default donation link survives a save (3.105.0)

Open **Settings**, change nothing, and save. Reopen: **Default donation link**
still holds SFAF's donation page. Empty it and save: it stays empty on reopening,
and it does not come back.

**Why it needs a person:** WordPress's own Settings save, which the kit does not
run.

### 1.184 After saving a closure, the public calendar shows it (3.106.0)

Edit a closure's still-open rows and save. Open the public calendar on sfaf.org
in a **private window** straight away: the rows are there. If they are, the
report that they were not visible was the embed's ten-minute cache, which saving
a closure now clears. **If a normal window still shows the old version**, press
Ctrl+Shift+R (Cmd+Shift+R on a Mac): that is the browser's own copy of
`embed.js`, which the plugin cannot clear. If the private window does not show
them either, report it with the closure's name, since then it is not cache.

**Why it needs a person:** the live embed on sfaf.org and a real browser cache.

### 1.185 The Email Templates screen (3.106.0)

As an administrator, open **Email Templates** in caladmin's sidebar. Click
through a few messages and switch **Language** to Spanish: the subject and the
preview change with no page load. Press **Edit** on the Waitlist confirmation,
put the cursor just after a token and press Backspace once (it turns red), then
again (it goes). Use the **Insert** bar to put it back, **Save**, and send
yourself a waitlist email by joining a full test event: your wording arrives.
**Reset to default** asks first, then puts the shipped text back. Then sign in as
a calendar manager who is not an administrator: there is no Email Templates
entry, and the address `/caladmin/email-templates` shows the dashboard.

**Why it needs a person:** the real caladmin, real fonts, and real mail.

### 1.186 The Volunteer button (3.106.0)

Give a test event a **Volunteer link** under the donation list and save. On its
event page, under the share buttons: **Volunteer for this event**, green, the
same height and shape as Register, opening the link in a new tab. Clear the link
and save: the button is gone and nothing is left in its place. Repeat on a
weekly event with "all upcoming": every date gets it. A new event in a series
starts with no link.

**Why it needs a person:** the live event page in the sfaf.org theme.

### 1.187 Email required to register (3.106.0)

On a test in-person event tick **Email required to register** and save. On its
public form the "I do not use email" box is gone, and submitting with no email
is refused. Untick it: the box is back. On an online event the tick is on and
cannot be changed. On a hybrid event with the tick off, choosing Online hides
the box and choosing In person shows it.

**Why it needs a person:** the live form and a real submission.

### 1.188 A Spanish event (3.106.0)

Give a test series **Default language: Spanish**. New Event in that series: the
**Language** field shows Spanish. Register yourself: the confirmation is in
Spanish, with the date as "jueves, 12 de noviembre de 2026" and the time as
"6–7:30 p. m., hora del Pacífico"; the calendar file's words are Spanish; the
cancel page is Spanish. The staff alert to the notification list stays English.
Set one event in that series to English: its registrants get English.

**Why it needs a person:** real mail, a real calendar app opening the `.ics`,
and a Spanish reader's eye.

### 1.189 The registrations table updated to schema 10 (3.106.0)

After updating, open any event's registrations list. **If it shows a database
error, or joining a waitlist fails, the schema update to version 10 did not
run**, and that is the thing to report. It adds three columns and a key to
`uc_rsvps`; nothing existing is changed.

**Why it needs a person:** a real database, whose columns are added on the first
load after updating. The update could not be run here against a copy of the
live table, since there is no database in the build environment.

### 1.190 No Donate button anywhere public (3.106.0)

Look for Donate on an event page, the list view, the month grid and the embed on
sfaf.org. There is none. The editor's card is **Donation link in emails** and no
longer offers a fundraising progress bar.

**Why it needs a person:** the live theme and embed.

### 1.191 No Donate tick on the Display card (3.106.1)

Open any event in caladmin. The **Display** card has four ticks: RSVP, Add to
calendar, Social share, Follow the series. There is no Donate. The **Donate**
card above it still has **Donation link in emails**. In WordPress admin, the
event's Display box has no "Show Donate Button" either. Save an event and
reopen it: nothing has changed on its page or in its emails.

**Why it needs a person:** the real editor and a real save.

### 1.192 No author on any event listing, measured on the site (3.106.1)

After updating to 3.106.1, **purge the LiteSpeed cache** (LiteSpeed, Toolbox,
Purge All): every listing cached before the update still carries the byline.
Then, on this machine, run

```
php .claude/byline-live.php --live
```

It reads the community events category and one event page as Chrome renders
them, the event's oEmbed answer, the public REST users list, and the author
archive of the login the bylines used. It ends "live: no author name or login"
when all is well; anything else is a list of what is still showing. Then open
the category page yourself: no name under any event, and a rule still between
one event and the next.

**Why it needs a person:** it can only pass once 3.106.1 is installed and the
cache purged. Before the update it found nine things, recorded in `readme.txt`.

### 1.193 Other authors keep their bylines, and the block editor still lists people (3.106.1)

Open a news or resources category on resources.sfaf.org: an article that is not
an event still shows its author. Then, signed in as an Editor, open any post in
the block editor and the **Author** list in its sidebar: calendar users are
still in it. The REST users list hides them from visitors who are not signed in
only.

**Why it needs a person:** the theme's other templates and the signed-in REST
calls the block editor makes.

### 1.194 The Notifications card on Add event (3.106.2)

Open **Add event** in caladmin. Under the RSVP settings there is a card headed
**Notifications**, the same as on Edit event: your own name ticked as the
creator, the recipient picker, Anyone else, the email ticks and Replies go to,
starting on your address. Pick one colleague, add one outside address, untick
one email, fill in the rest of the event and save. Reopen it: all of that is as
you left it.

**Why it needs a person:** the real editor and a real save.

### 1.195 Questions for registrants in the editor (3.106.2, redrawn 3.106.3)

On a test event, in the **Questions for registrants** card under the Location
card. Write the first question, choose **Pick one**, tick Required, add three
options with **+ Add option**, tick **Allow additional info** on one, drag the
last option to the top by its handle, and save. Reopen: the order is as you
dragged it. Add questions with **+ Add question** until there are five: the
button goes. Tick **This is a hybrid event**: each question offers **In person
only**. Remove an option with its x and save. Open the event's registrations
page: its settings panel shows no questions section.

**Why it needs a person:** dragging with a real mouse and a real save.

### 1.196 The questions on the event page and the registrations list (3.106.2)

On the test event from 1.195, press RSVP on its page. Under the format choice:
**Additional information** and the questions as typed. On a hybrid event the
In person only question appears only after picking In person. Submit with the
required question empty: the form says "Answer every required question to
register." Answer it, with additional info, and register. The staff alert shows
your answers under your name. On the registrations page: a line above the list
reading "[Question]: 1 of 1 answered. [Option] 1, ..." and **Details** on your
row, which opens your answers and closes again. Repeat on a phone. Set the event
to Spanish: the heading reads **Información adicional**.

**Why it needs a person:** the live theme, a real registration and real mail.

### 1.197 The answers table was created, schema 11 (3.106.2)

After updating, register for a test event that has a question. **If the form
says something went wrong, or the registrations page shows a database error,
the schema update to version 11 did not run.** It adds one table,
`uc_rsvp_answers`; nothing existing is changed.

**Why it needs a person:** a real database, updated on the first load after
updating.

### 1.198 Email Templates without the offer messages, with the new lines (3.110.0; was the offer page, 3.106.2)

In **Email Templates** the list no longer has **Waitlist offer**, **Offer
passed**, **Confirm your place page** or **Offer link, event off**. It has
**Added from the waitlist line**, the four **Agreement** lines (heading, tick,
Confirm RSVP, Cancel) and the **Text opt-in line**, each in English and Spanish,
each previewing its own words. An override saved on one of the removed messages
before the update is simply not shown.

**Why it needs a person:** the real caladmin, with whatever overrides the site
has saved.

### 1.199 The questions card by keyboard and on a phone (3.106.3)

On **Add event**, tick **Accept RSVPs** in the Registration card (from 3.107.0
the questions are a section of that card); **Questions for registrants** opens
on one empty question. Using the keyboard only: Tab into the question, type it, Tab to
Required and press Space, Tab to the x and see the ring around it, Tab on to
the options. On an option's handle, press Up and Down: the option moves and the
handle keeps focus. Save, then reopen and check the order held. Open the same
event on a phone: the question box takes its own line, Required, In person
only and the x sit on the line under it, and nothing runs off the side.

**Why it needs a person:** a real keyboard, a real screen reader reading the
three button names ("Remove question", "Remove option", "Move option up or
down"), and a real phone.

### 1.200 Schema 12 ran, and no live event became waitlist-only (3.107.0)

Before updating, note two published events that take RSVPs with **no limit**.
After updating, open each: the Capacity box is **empty**, showing No limit, and
the event page's button still says **RSVP**, not Join the waitlist. Open an
event that had a real number: the number is unchanged. **If any event that had
no limit now says Join the waitlist, the migration did not run**, and every
such event is turning registrations away into a waitlist: tell Claude at once.

**Why it needs a person:** the real database, updated on the first load after
updating; the migration's record is the option `sfaf_capacity_zero_migration`.

### 1.201 Capacity 0 sends everybody to the waitlist (3.107.0)

On a test event, set Capacity to **0** and save. The event page's button says
**Join the waitlist**, and registering puts you on the waitlist with the
waitlist confirmation. Empty the box and save: the button says **RSVP** again.
Then send one request through each public form with **0** in the capacity box
and one with it blank: approved, the first is waitlist only and the second has
no limit. The staff form's confirmation email says "Yes, waitlist only" for 0.

**Why it needs a person:** a real registration through the real form and mail,
and the two real public forms.

### 1.202 The editor's card order, Add event and Edit event (3.107.0, 3.107.1)

Open **Add event** and an existing event. Left column: Series and language,
Title, Schedule, Location, Registration, Event details, FAQs, Classification,
Notifications. Right: Links, Display (and Who can edit this on an existing
event). On Add event, choose a series with a picture: the picture in the panel
is small but recognisable, on a laptop and on a phone. Untick **Accept RSVPs**: Registration shows only the tick.
Tick it: Email required, Capacity and the questions appear. Save an event with
RSVPs on, a capacity and a question, reopen it: all three kept.

**Why it needs a person:** the real caladmin with real cards, and the real save.

### 1.203 The action bar while scrolling, on a laptop and a phone (3.107.0)

On a long event, scroll: **Save draft and Publish** (Add) or **Delete, Cancel
event and Save changes** (Edit) stay at the bottom of the window. Delete is on
the left; the green button is the largest. Open **Cancel event**: the bar stops
following, and the panel opens under the buttons. On a phone every button is
reachable without scrolling sideways. **The left-to-right order is new on
screen** (it was Save, Publish, Cancel, Delete until now).

**Why it needs a person:** a real browser height, a real phone, and Mark's eye on
an order that has not been seen before.

### 1.204 The picture list follows the series (3.107.0)

Only meaningful once **1.74** has tagged the pictures. On Add event, open
**Choose a picture**, then change **Series** without saving: the list narrows
to that series; choose Not part of a series and it shows the whole folder. Pick
a picture, then switch to a series it is not in: it stays chosen, and the line
"Not in this series. It stays chosen until you pick another." appears.

**Why it needs a person:** the real calendar folder and real tags.

### 1.205 The FAQ set follows the series, and the weekday follows the date (3.107.0)

On Add event, choose a series that has exactly one FAQ set named after it: the
set is preselected in **Apply a saved FAQ set**. Choose one with none or two:
the dropdown is empty. Then choose Weekly under Repeats, change the **Date**:
the ticked weekday moves with it. Tick another day by hand, change the date
again: the ticks stay as you left them. On Edit event, changing the date never
moves the ticks.

**Why it needs a person:** the real FAQ set names, which the match depends on.

### 1.206 One sign-out, Links, Organizer and the Notifications card (3.107.0)

Every caladmin screen has no **Log out** at the top right; **Sign out** in the
sidebar works, and on a phone it is in the menu. The **Links** card has the
donation dropdown and Volunteer link. **Organizer** shows chips and
**+ Add organizer**; add two, save, reopen: both kept. **Notifications** on Add
event shows one line, "Nobody else yet.", until somebody is added, and adding a
typed address takes it away.

**Why it needs a person:** the real caladmin, the real save, and the real people
list.

### 1.207 Add event opens on A venue (3.108.0)

Open **Add event**: Location has **A venue** selected and the venue dropdown
showing. Pick a venue, save a draft, reopen it: the venue is kept. Open a new
one, choose **A different location**, type an address, save, reopen: it opens on
A different location with the address. Open a new one, choose a series whose
last event was at an address and press **Fill these in**: A different location
is selected and filled.

**Why it needs a person:** the real venues, the real series and the real save.

### 1.208 The tour with the keyboard and a screen reader (3.108.0)

On **Add event** and an existing event, Tab to **Take the tour** and press Enter.
The screen reader announces a dialog named after the card, then the caption.
Tab and Shift+Tab stay on Back, Next and Done; nothing on the page behind is
reached. The arrow keys move between steps; Esc closes and the focus is back on
Take the tour. Add event counts 12 steps, an existing event 13.

**Why it needs a person:** a real screen reader (NVDA or VoiceOver), and a real
keyboard; the build can only dispatch key events, not press keys.

### 1.209 The tour with a mouse, and on a phone (3.108.0)

Press **Take the tour** with the mouse on a laptop: the page dims, the first card
has a teal ring, and the panel sits beside it. Click Next to the end: every
card is ringed and the panel is always fully on screen; the last step rings the
bar at the foot. Do the same on a phone: the panel sits under each card, or over
the foot of a card taller than the screen. Run it twice; reload the page: it
does not start on its own.

**Why it needs a person:** the real caladmin with the WordPress admin bar, real
fonts and a real phone browser, none of which the build's Chrome has.

### 1.210 The featured picture block, saved and reopened (3.108.1)

Open an event in a series that has its own picture. The pill on the preview
reads **Event-specific** and **Remove** sits on its top-right corner. Press
Remove: the series picture shows, the pill reads **From series**, and "Choose a
picture" names it. Save, reopen: still From series, and the event page shows the
series picture. Then open an event that had a typed image URL from before this
release: its picture still shows, as Event-specific, named by its file; there is
no box to type a URL into. Press Remove, save: the URL is gone.

**Why it needs a person:** the real save and the real event page.

### 1.211 FAQs folded, with the real answer editor (3.108.1)

On an event with several FAQs, each shows only its question with **Edit** and
an x. Open one: the answer editor (the rich one) works, and opening another
closes the first. Press **+ Add FAQ**: a new one opens with the cursor in it.
Apply a saved set: its questions arrive folded. Change an answer in a folded
FAQ, save, reopen: the change is kept.

**Why it needs a person:** the real TinyMCE answer editor, which the build has
no copy of, inside a row that opens and shuts.

### 1.212 Fill these in leaves the series picture inherited (3.108.1)

On **Add event**, choose a series with a picture and press **Fill these in**
with Image ticked. The pill reads **From series**. Publish, then change that
series' picture on the series screen: the event's picture follows. Until this
release the event kept a copy and did not follow.

**Why it needs a person:** the real series screen and a real publish.

### 1.213 The pending queue keeps its image URL box (3.108.1)

Open **Pending** on a submitted event that came with a typed image URL. The URL
box is still there with the URL in it. Change it, approve: the event shows the
new picture.

**Why it needs a person:** a real submission through a public form.

### 1.214 A private event made on Add event (3.109.0)

On **Add event**, tick **Make this event private** in the Display card and press
**Publish**. The address shown under the tick is a string of letters and
numbers, not the title. The event is not on the public calendar, the embed on
sfaf.org, the event list or the search. Open the address in a private window:
the event shows. Do the same with **Save draft**, then publish it: same result.

**Why it needs a person:** the real calendar, the real embed and the real
caches, which the build cannot reach.

### 1.215 Forgot your password, through to a new password (3.109.0)

Sign out. On the caladmin sign-in, press **Forgot your password?**, type your own
address, send. The page says "If that address has an account, a reset link is
on its way." The email arrives; its link opens a caladmin page, not a WordPress
one. Set a new password twice, and you land on the caladmin sign-in, where the
new password works. Then send for an address with no account: the page says
the same line and no email arrives.

**Why it needs a person:** real mail through wp_mail and Postmark, and a real
reset key.

### 1.216 Change password on Preferences (3.109.0)

On **Preferences**, type a wrong current password: one red line, nothing
changed. Type the right one and two different new ones: one red line. Type them
the same: "Password changed. You are still signed in." Move to another screen:
still signed in. Sign out and sign in with the new password. WordPress also
emails you that the password changed.

**Why it needs a person:** the real sign-in cookie, which is what keeps you
signed in.

### 1.217 The two logos on the real site (3.109.0)

The sign-in page shows the SFAF logo above the form, centred, on a laptop and a
phone. Inside caladmin the sidebar shows the stacked logo straight on the dark
sidebar, no white tile since 3.110.0, with "Calendar Admin" under it; on a
phone, open the menu to see it. Say whether the light grey wordmark reads well
there. Both pictures
load from resources.sfaf.org.

**Why it needs a person:** the live site, with its caching and its own copy of
the two files.

### 1.218 Schema 13 ran (3.110.0)

**Do this first after updating.** Register for any test event: the
registration must go through. Then in the database, `wp_uc_rsvps` has the
columns `agreed_at`, `text_opt_in` and `checked_in_at`, and the option
`sfaf_db_version` is 13. If a registration fails with a database error, the
columns did not arrive: report it before anything else.

**Why it needs a person:** a real database upgrading from 12.

### 1.219 Who can find this event, and Copy (3.110.0)

On **Add event**, the card **Who can find this event** sits under Display with
the tick and no link. Tick it, fill in what a publish needs and save: the
editor comes back with the card showing the event's link in a box and **Copy**.
Press Copy: it reads **Copied**. Paste the link into a private window: the
event opens. On an event that is not private, the card has no link box.

**Why it needs a person:** a real browser's clipboard, which the build's
headless browser does not have.

### 1.220 The agreement dialog with a screen reader, and on a phone (3.110.0)

On a test event, tick **Ask registrants to agree before they register** and
type a short agreement. On the event page press **RSVP**, fill in the form and
press **Register Now**. With VoiceOver or NVDA on: the dialog is announced with
its heading "Before you register", Tab stays inside it, **Confirm RSVP** is
announced as unavailable until the tick is on, and **Esc** closes it and puts
you back on Register Now with nothing sent. Then on a real phone: the dialog
fits, the agreement scrolls inside its box if it is long, and every control is
easy to press.

**Why it needs a person:** a real screen reader and a real phone.

### 1.221 A series' default agreement on Add event (3.110.0)

On a series, type a **Default registration agreement** and save. On **Add
event** choose that series: with **Ask registrants to agree** ticked, the box
shows the series' text; choose another series and it follows. Save an event
without editing the box, then change the series' text: the event's public
dialog shows the new text. Edit the box on a second event: it keeps its own
words when the series changes.

**Why it needs a person:** the real editor's rich text box and its series
dropdown.

### 1.222 The RSVP list at the door, on a phone (3.110.0)

On a phone, open the registrations list for an event with a few registrations.
The counts strip reads registered, checked in and waitlisted. Type part of a
name in **Find by name**: the list narrows as you type. Press **Check in**: the
button reads **Checked in** and the time, and the count goes up; press it again
and it goes back. Switch to **Enter a count**, type a number and **Save**: it
holds after a reload. Then check somebody in with the phone's data off: the
page reloads with the press saved, or says why not. Nothing on the page scrolls
sideways.

**Why it needs a person:** a real phone, and a real network that can drop.

### 1.223 The text opt-in on a real phone (3.110.0)

On the event page, open the RSVP form on a phone. **Text me about this event**
is not shown until a phone number is typed; type one and it appears, unticked;
clear the number and it goes. Register with it ticked: the registrations list
shows **Texts** on that row and "1 want texts" in the counts. Nothing is texted.

**Why it needs a person:** a real phone's keyboard and autofill, which fill the
field without the typing events a desk browser sends.

### 1.224 wp-admin Settings without the Logo field (3.110.0)

In wp-admin, **Calendar, Settings**: there is no Logo field and no upload
button, and **Save** still saves the other settings.

**Why it needs a person:** the real wp-admin.

### 1.225 An editor on no team, after the update (3.110.1)

**Do this straight after updating.** Sign in as an editor who is on no team and
created no event. **My events** is empty. **All events** shows every event in a
table under **Other events** with no registrations column and no Edit; a
published event's title opens its public page in a new tab. Type the address
of another event's editor (`/caladmin/events/edit/N`) and of its registrations
(`/caladmin/rsvps?event_id=N`): both open the event's public page. **Email
Opt-ins** is gone from the sidebar, and **All registrations across every
event** from the registrations page. Then, as an admin, add that editor to the
event's **Team and access** by name; on the editor's next page load the event
is in My events and its registrations open. Take the name off: gone again on
the next load.

**Why it needs a person:** real accounts with real calendar levels, which the
build has no way to sign in as.

### 1.226 Team and access on Add event, and a series default (3.110.1)

On a series, tick a team and a person under **Default team and access** and
save. On **Add event**, choose that series: the same team and person are
ticked; choose another series and they follow it. Save without touching them,
then change the series default: the event follows. On a second event, untick
the person and save: it keeps its own and stops following. As a contributor,
open the card: it names who has the event and offers no control. Try to delete
the team on **Users & Teams**: refused, naming the series.

**Why it needs a person:** the real editor's series dropdown and the real teams.

### 1.227 The RSVP list's new order, on a desk and a phone (3.110.1)

Open one event's registrations. Top to bottom: the title and buttons, "for this
event only", **Registration settings**, **Email registrants** (the same look,
closed), one search box, the counts, then the registrations card with **Check
in by name / Enter a count** at its top left. Type part of a name, then part of
an email address: the rows narrow as you type, with no Search button. Open
Email registrants: the form and the list of past sends are inside it. Repeat on
a phone.

**Why it needs a person:** the real list with real registrations.

### 1.228 Register on another site (3.110.1)

On a test event that takes registrations here with a capacity and a question,
choose **Register on another site**, paste a link and save. Accept RSVPs,
capacity, questions and the agreement are hidden. The event page's **Register**
opens the link in a new tab, and a screen reader announces that it opens in a
new tab. Its registrations page says registrations are taken on another site,
with the link. Choose **Take registrations here** again and save: capacity and
the question are as they were. On a series, set the default to another site with
a link; a new event in that series starts on it.

**Why it needs a person:** the real event page and a real screen reader.

### 1.229 Editors who used Email Opt-ins or every event's registrations (3.110.1)

Ask the editors whether they used **Email Opt-ins**, **All registrations across
every event** or the CSV of all registrations. Since 3.110.1 those are an
admin's alone. Report who needs them, so an admin can run them or the level
can be reconsidered.

**Why it needs a person:** it is a question for the people who use the screens.

### 1.230 The Users table (3.110.2)

On **Users & Teams**: people are in last-name order and the search box narrows
them by name or email as you type. Every **Save** is off. Change one person's
Role: their Save comes on; change it back: off again. A contributor's row shows
**Approval** and a **Contributor categories** link that opens the ticks under
the row; an editor's and an admin's row shows neither. Change an editor to
Contributor: both appear. Save a contributor with Auto-publish, make them an
Editor and save, then a Contributor again: Auto-publish is still chosen. On a
phone each person is two lines, name and email, then the controls, with
nothing cut off. In a team, **+ Add member** is an outlined button.

**Why it needs a person:** real accounts and a real phone.

### 1.231 Email registrants' new panel (3.110.2)

On an event's registrations, open **Email registrants**. Select a word in the
message and press **B**: it turns bold. Press **Link** and give an address: it
becomes a link. Tick **Include event team**: the number Send asks about grows.
**Send** is green; hover it, or Tab to it, and an envelope slides in from the
left of the word. With the operating system set to reduce motion, the envelope
appears without sliding.

**Why it needs a person:** a real browser's selection, keyboard focus and
motion setting.

### 1.232 The tour's Team and access step (3.110.2)

On **Add event** and on **Edit event**, run **Take the tour**. The step after
Notifications is **Team and access**, reading "Choose the team and any
individuals who should have access to this event. What they can do depends on
their level.", and its ring is on the Team and access card in the side column.

**Why it needs a person:** the real editor, which the build draws without
WordPress.

### 1.233 The rest of caladmin on a real phone (3.110.2)

On a phone, open the dashboard, the events list, Pending, the series list and
one series, Users & Teams, Images, Venues, Organizers, FAQ Sets, Email Opt-ins,
Email Templates, Preferences, and sign out to see the sign-in, forgot and reset
pages. Nothing scrolls sideways. The events list, the series list and Email
Opt-ins show one card per row, each value under its column's name. Every button
and summary is easy to press.

**Why it needs a person:** a real phone, with its own font sizes and zoom.

### 1.234 No satellite site reads the feed's registration count (3.110.2)

The REST events feed no longer carries `rsvp_count`. The search that settled
nothing reads it covered this plugin only. If any other site has ever been set
up as a satellite with the feed's key, say which, so its copy can be checked
for the field.

**Why it needs a person:** knowledge of sites outside this repository.

### 1.235 Strut's slug, and the old one, on the site (3.110.3)

After the update, open **Organizers**: Strut shows `strut`. Then open
`/event-organizer/magnet/` and a calendar page with `?uc_org=magnet` added to
its address: both land on the same address with `strut`, and show Strut's
events. If Organizers says nothing changed (the organizer with slug magnet is not
named Strut, or `strut` was taken), say what it shows.

From 3.110.4 a name that starts with Strut counts, such as "Strut SF", and a
site where 3.110.3 refused on the name gets one more try after the update. The
sidebar still linking with `magnet` on 2026-10-13 suggests the name is not
exactly Strut, so check this after 3.110.4 is installed.

**Why it needs a person:** the term lives in the site's database.

### 1.236 Read the "Slugs that are not their names" lists (3.110.3)

Open **Organizers** and **Series & Categories**. Any organizer, category or
series whose slug is not its own name is listed at the top of its section, as
"Name (slug)". Report every one, and say which are left from a retired name; for
those, change the slug under Edit. The old slug keeps working after the change.

**Why it needs a person:** only the live database says which names were retired.

### 1.237 An embed written with data-organizer="magnet" (3.110.3)

If any page, here or on another site, carries a calendar block with
`data-organizer="magnet"`, open it: it still shows Strut's events. A new block
made with the embed generator says `strut`.

**Why it needs a person:** embeds on pages outside this repository.

### 1.238 The picker on Add and Edit event, with the real library (3.110.3)

Open an event in a series and **Choose a picture**: that series' pictures, then
Other images. Change the series dropdown: the first group follows it, and with no
series it says to choose one. Type part of a file name: the list narrows. Tick
**Show active images only**: only pictures an upcoming published event uses stay.
No submitted picture is ever in the list.

**Why it needs a person:** the real folders and events.

### 1.239 Upload a picture from the event screen (3.110.3)

On an event, press **+ Upload a picture for this event** and choose a file that is
not 1200 by 675: it is refused with "Pictures must be 1200 by 675 pixels and
under 500KB." Choose one that is, under 500KB: it shows in the preview as
Event-specific. Save. On **Images**, under Other images, it is there with the
name it was chosen with, and the event shows it on the calendar. Do it once as a
contributor too.

**Why it needs a person:** a real upload, a real server and its folders.

### 1.240 The Images screen's three places, and moving a picture (3.110.3)

On **Images**, choose Series pictures, Other images and Submitted in turn; each
card says its place, a submitted one names its event. Search, and tick Show
active images only. Move a picture an event uses to Other images and back under a
series: the event still shows it after each move, and any event that held its
address as text still does.

**Why it needs a person:** a move renames files on the server's disk.

### 1.241 A wrong-size picture on both public forms (3.110.3)

On the staff request form and a community form, send an event with a picture that
is not 1200 by 675, then with an extra picture that is not. Each is refused with
"Pictures must be 1200 by 675 pixels and under 500KB." and nothing is lost from
the rest of the form. A right one goes through.

**Why it needs a person:** a real upload through the public forms.

### 1.242 Upload through a series screen's Choose Image (3.110.3)

On a series, **Choose Image**, Upload Files, and choose a file that is not
1200 by 675. The media library refuses it with the same sentence.

**Why it needs a person:** WordPress's media modal does not run here.

### 1.243 Set team on the events list (3.110.3)

As an admin, tick three events, open **Set team**, choose a team and a person,
and press **Set team on 3 events**: the confirmation names 3, and the notice says
3. Open one event's Team and access: it shows the choice. As an editor, the list
shows only their events and Set team reaches only those. As a contributor, Set
team is not there.

**Why it needs a person:** real users at three levels.

### 1.244 Change a category's slug and back (3.110.3)

On **Series & Categories**, edit a category, change its slug and save. Its
filter link with the old slug lands on the new one. Change it back: the first
slug works again and nothing is listed twice.

**Why it needs a person:** the live terms and addresses.

### 1.245 "See all events" goes to the calendar home, filtered (3.110.4)

On a page with the Strut sidebar, hover or press **See all events**. It must go
to `https://www.sfaf.org/calendar/?uc_org=strut` (or `?uc_org=magnet` if 1.235
says the rename did not run), not to resources.sfaf.org. The calendar that opens
must show only Strut's events, with Strut chosen in its organizer filter. Then
the same for a category sidebar (`?uc_cat=`) and a series sidebar
(`?uc_group=`), if any page carries one, and for the combined view's link under
the month grid.

If the calendar opens unfiltered, say whether sfaf.org/calendar/ is an embed
snippet or something else: an embed reads the filter from 3.110.4, and a page
built any other way does not.

**Why it needs a person:** the live sidebar, the live setting and the page on
sfaf.org.

### 1.246 The upload box on both public forms, before choosing a file (3.110.4)

Open the community submit form and the staff request form. Under **Or upload
one**, the line "Pictures must be 1200 by 675 pixels and under 500KB. JPEG, PNG
or WebP." is there before anything is chosen, and neither form says anywhere
that somebody will size the picture. Say whether the line is close enough to the
box on a phone.

**Why it needs a person:** the live forms on a real phone.

**From 3.111.0 the line reads** "Upload a JPEG, PNG or WebP that is 1200 by 675
pixels and under 500KB, or leave this empty." Look for that sentence instead.

### 1.247 The pending queue's line about pictures (3.110.4)

With at least one event waiting, open **Pending Events**. Beside Publish and
Dismiss: "Submissions with a picture are approved one at a time, from their own
row." on one line at desk width.

**Why it needs a person:** the live queue.

### 1.248 Restore what you were typing, after a reload (3.110.5)

On **Add event**, type a title and a few words into the **description**, then
reload the page. "Restore what you were typing?" must show above the heading
with **Restore** and **Discard**. Press Restore: the title AND the description
editor hold what you typed. Save. Open the event again: no prompt. Then type,
reload and press **Discard**: the prompt goes, and a reload does not bring it
back.

**Why it needs a person:** the description is TinyMCE, which the build stands in
for with a plain text box; only the live editor shows whether a restore reaches it.

### 1.249 Signed out with a form open (3.110.5)

Open **Edit event** in one tab and change the title. In a second tab, **Sign
out**. Back in the first, press **Save changes**. You must land on the caladmin
sign-in (never `wp-login.php`), and after signing in, back on the same event with
your title in the box and "What you were typing is back. Save to keep it." Save:
the change is kept. Nothing should have been saved before you signed in.

**Why it needs a person:** a real sign-out and a real sign-in.

### 1.250 A stale token while still signed in (3.110.5)

Open **Edit event** in one tab and change the title. In a second tab, sign out
and sign straight back in, which starts a new session. In the first tab press
**Save changes**: the page reloads on the same event with your title restored,
and nothing was saved. Press Save again: it saves.

**Why it needs a person:** WordPress tokens belong to a session, which only a
real sign-in makes.

### 1.251 The session-ended page, with scripting off (3.110.5)

Turn JavaScript off for the site, open **Edit event**, sign out in another tab,
and press **Save changes**. You must see caladmin's sign-in layout with "Your
session had ended, so that change was not saved. Sign in and your form will be
restored." and a **Sign in** button, no Weglot language switcher and nothing
from the theme. Sign in returns to the event. With scripting off nothing is
restored, so the second sentence is untrue there: say whether that matters.

**Why it needs a person:** Weglot and the theme are only on the live site.

### 1.252 A CSV download after the session ended (3.110.5)

Open an event's **RSVP list**, sign out in another tab, and press the CSV
download. You must get the same page saying "Your session had ended, so the
download did not start. Sign in and start it again." and no file.

**Why it needs a person:** the live download route.
### 1.253 A pinned event on an embed and the shortcode (3.111.0)

On a test page, paste a sidebar block and a list block from **Embed Code** with
one upcoming event ticked under **Pin an event**. Both open on that event with
"Featured" above its title, and it is not listed again further down. Load more
on the list: it does not come back on page two. Search for something that does
not match it: it goes, and clearing the search brings it back. Then pin a past
or cancelled event by editing `data-pin` by hand: nothing breaks and nothing is
marked. The same with `[sfaf_calendar view="sidebar" pin="ID"]`.

**Why it needs a person:** a real embed on another page, and real events.

### 1.254 The generator's Pin an event (3.111.0)

On **Events > Embed Code**, under each display mode: **Pin an event** shows for
List, Calendar and Sidebar and not for Combined. Type part of a title: the list
narrows. Tick two: the block gains `data-pin="ID,ID"` and the comment above it
says "with 2 pinned events first", and the preview draws them first. Say whether
the list of upcoming events is usable at the real number.

**Why it needs a person:** wp-admin on the live site with its real events.

### 1.255 No registration count anywhere public (3.111.0)

Find an event taking RSVPs with a limit and some registrations. On its event
page the card shows **Register** (or **Join the waitlist** when full) and no
bar and no number. Its list row says nothing about places, or "Full" when full.
The sidebar, the month grid and its hover preview show no number either, on
this site and in an embed. Register for it yourself: the confirmation shows no
count. Then open caladmin: the counts are still on the events list and the RSVP
list.

**Why it needs a person:** a real event with real registrations, on the live
pages.

### 1.256 A submission reviewed by its team (3.111.0)

On **Organizers**, give one organizer a **Review team** whose members include an
editor you can sign in as. Submit a community event in a series whose events
have that organizer and whose series has no default team. Signed in as that
editor: **Pending** is in the sidebar with a count, the dashboard says **To
review**, and Pending shows that submission alone, with no imports, Fetch, bulk
bar or Edit link. Approve it, answering the dialog: the same notice an admin
gets. Repeat with Reject. Then, as an editor not on that team, Pending is not
in the sidebar, and posting an approval for that event by hand is refused.
Try to delete the team on **Users & Teams**: refused, naming the organizer.

**Why it needs a person:** two real accounts and a real submission.

### 1.257 Email registrants in the description's editor (3.111.0)

On an event's RSVP list, open **Email registrants**. The message box is the
description's editor: Paragraph and Heading, bold, italic, both lists, link.
Press a token chip with the cursor in the message: `{first_name}` lands there.
Click the subject, then a chip: it lands in the subject. Paste an image into the
message, then **Preview**: no image, and the heading and lists render in the
wrapper. Send it to yourself only (an event where you are the one registrant):
check it in Gmail and Outlook, and that the plain-text part has the list items
on lines of their own.

**Why it needs a person:** TinyMCE starting inside caladmin, and real mail
clients.

### 1.258 A PDF attachment, from upload to the public page (3.111.0)

On Edit event, under Event details, **+ Upload a PDF**: choose a JPEG renamed to
.pdf, then a PDF over 5MB. Both are refused with "Attachments must be a PDF under
5MB." before Save. Choose a real PDF, type a label, Save. The event page shows
the button under the description, with your label, opening the PDF in a new tab;
the event's row in the list and in an embed shows it too. With no label it
reads "Download event flyer". Then Remove and Save: the button goes, and the
file is still in `wp-content/uploads/calendar-files/`. On a repeating event,
attach on one and use **Apply to all upcoming**: every date shows it.

**Why it needs a person:** a real upload on the live site.

### 1.259 Cost, Age range and Contact on any event (3.111.0)

On Add event: **Cost** is first in the Registration card whatever registration
is set to; **Age range** and **Contact** are in Event details; there is no Other
details card. Fill all three on a new event and publish: the event page's card
shows "Cost", "Ages" and "Contact" lines after the place, and an emptied field
takes its line away. On an event submitted before 3.111.0 with a long cost, save
something else: the cost is unchanged.

**Why it needs a person:** the live editor and event page.

### 1.260 That schema 14 ran (3.111.0)

After updating, check the option `sfaf_other_details_migration` exists (Tools
or a database view) and note its `touched`. Open an event that had an old
single contact line (submitted on 3.46.0): Contact's Name holds it and the page
shows the same line. Open a community submission that gave a registration link:
the Registration card says Register on another site with that link, and its
page shows Register going there, unless it takes RSVPs here, in which case the
link waits in the card.

**Why it needs a person:** the live database and its old events.

### 1.261 The two public forms, read (3.111.0)

On both forms: there is no **Any other pictures**, and each grey helper line is
one sentence telling somebody what to do. Say any that reads oddly. The
community form's registration link and venue website now land on the editor's
Registration and Location cards: submit one with both and look.

**Why it needs a person:** the live forms, read by somebody.

### 1.262 Notifications on an event registering elsewhere (3.111.0)

On Edit event, choose **Register on another site** with a link. The
Notifications card becomes one line, "Registrations are taken on another site,
so no registration emails are sent." Choose registrations here again without
saving: the recipients, the ticks and the Reply-to are back as they were. Save
with another site chosen, then switch back and save: they are still as they
were. Open an imported event: its Notifications card is the line alone. On an
event registering elsewhere that still has old registrations, no reminder,
count or summary arrives the next morning.

**Why it needs a person:** the live editor, and a real morning's sends.

### 1.263 The embed on 2027.cycletozero.org (3.111.0)

Generate the cycletozero block again in the embed generator with **Protect from
the host page's styles** ticked (or add `data-isolate="yes"` to the existing
code) and replace it on that page. Then open the page. The category pills must be
the calendar's own (white with a grey edge, the chosen one tinted), not the
theme's magenta with pink text, and the List and Calendar toggle must not sit in
a black box. Compare with the same block on sfaf.org: they should look the same.

**Why it needs a person:** the host's real theme.

### 1.264 The embed's fonts on a host page (3.111.0)

On cycletozero, once its block is protected (1.263), the calendar's headings and
pills must be in Montserrat and descriptions in Merriweather. In the browser's
developer tools, the Network tab should show one request to fonts.googleapis.com.

**Why it needs a person:** fonts load from Google on a real page.

### 1.265 The hover preview on a host page (3.111.0)

On cycletozero, once protected, and on sfaf.org, which is not, in the month view
rest the pointer on an event in the grid. The
preview must open beside it with the picture, the date, the time, the place and
View Event Details, in the calendar's own type, and close when the pointer leaves.

**Why it needs a person:** a real pointer on a real host.

### 1.266 The combined view's sidebar, and How many to show (3.111.0)

On a page with the combined view, the list of dates beside the month must end
with the month pills ("Oct 48") and See all events directly under them, with no
empty space below. In the embed generator, choose the combined view: **How many
to show** must be offered, and a block generated with 4 must show four dates.

**Why it needs a person:** the live generator and a real month.

### 1.267 Weglot still translates the calendar on sfaf.org (3.111.0)

On sfaf.org, whose blocks carry no `data-isolate`, switch the language with
Weglot's switcher: the calendar's text must be translated as it was in 3.110.5.
If the site tracks link clicks, click an event in the embed and say whether the
click is recorded, as before.

**Why it needs a person:** what the host sites rely on is not in this repository.

### 1.268 Tags: add, rename, archive (3.112.0; Retire is Archive since 3.112.1) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

As an Admin, on **Series & Categories**, find **Tags**. Add "Food", "Childcare"
and "Interpretation", rename one, and tick two onto an event in the editor's
Classification card under Organizer. Then archive one of the two. In the editor
it must still be ticked on that event and missing from every other event's
picker; on the event page its pill must still show; on the calendar it must be
gone from the Tags dropdown. Sign in as an Editor: the Tags section
must not offer add, rename, archive or delete.

**Why it needs a person:** real terms in a real database.

### 1.269 Tags and Location on the calendar (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

On the calendar page and on one embed on sfaf.org, open **Tags** and
**Location** beside Organizers and groups. Each must list only what the shown
events carry, each with its count. Tick one of each and check the grid, the
list and the sidebar all narrow, and that the address now carries `uc_tag` and
`uc_loc`. Copy that address into a new tab: the same events. On a phone, each
dropdown must open inside the screen. Then press a pill on an event page: the
calendar opens filtered to that tag.

**Why it needs a person:** real events with real venues and addresses, and a
real host page.

### 1.270 The generator's two new rows, and One tag (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

In the embed generator, **Tags** and **Location** are ticked under
filter rows; untick one and the pasted block must not show it. Choose **One
tag** with a tag and paste the block: only that tag's events, and
See all events on its sidebar opens the calendar filtered to it. A block scoped
to a venue: See all events opens the calendar filtered to that location.

**Why it needs a person:** the live generator, pasted into a page.

### 1.271 A multi-day event, end to end (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

Add an event, tick **Multi-day event**, and set Date and End date three days
apart, crossing a month end if you can. Repeats must disappear while it is
ticked. Try an End date before Date: it must be refused with a notice. Save and
publish, then look at it on the month grid (every day), the list, the sidebar,
the event page ("Apr 30 to May 2, 2027" form), the calendar file (it ends on
the last day at the end time) and a registration confirmation email. Untick it
and save: it must be a one-day event again.

**Why it needs a person:** a real save, a real calendar app and real mail.

### 1.272 A Spanish multi-day event with tags (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

Set a multi-day event with two tags to Spanish. The event page must read "del
21 al 23 de mayo de 2027" in that form, and a screen reader must announce the
pills as "Etiquetas". The tag names stay as typed. The filter bar's dropdown
is labelled in English on every page, and that is expected.

**Why it needs a person:** a Spanish reader, and a screen reader.

### 1.273 Drafts and Scheduled on Events (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

On **Events**, the **Drafts** and **Scheduled** tabs show counts. Each must
list only events you created, in that state, including as an Admin: nobody
else's draft. Schedule one event for next week and it must move from Drafts to
Scheduled.

**Why it needs a person:** more than one real person's drafts.

### 1.274 Replies go to (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

In the editor's **Replies go to**, search for a person and pick them: save, and
reply to a confirmation email for that event; it must go to them. Choose
**Someone else**, type an address, save: the box must still hold it when the
editor reopens. Open an event saved before 3.112.0 with a typed address: it
must show as Someone else with that address.

**Why it needs a person:** real mail to reply to.

### 1.275 Tags on both public forms (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

Fill the staff request form and the community submission form, ticking two
tags under Tags. Each submission must arrive in Pending with those two
tags ticked in the editor.

**Why it needs a person:** real submissions.

### 1.276 The two closed-day messages in Email Templates (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

In **Email Templates**, open "Event on a closed day" and its reminder. The
language select must be disabled on English. Change a sentence, save, and the
preview must show it; Restore must bring the shipped text back.

**Why it needs a person:** the live template screen.

### 1.277 Old snippets on sfaf.org and cycletozero.org after installing 3.112.2 [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

Without a hard refresh, open sfaf.org/calendar, a program page with a pinned
or narrowed block, and 2027.cycletozero.org's calendar (the isolated one).
Each must draw. In the Network tab: embed.js, then `embed-version.js?t=...`
(a static file, no PHP), then `embed-app.js?ver=3.112.2`; in the console, no
"running embed-app.js" warning. A browser that kept 3.112.0's embed.js runs
that until its cache lets go and must still draw. Then run
`curl -sI https://resources.sfaf.org/wp-content/plugins/sfaf-calendar/public/js/embed.js`
and the same for `embed-app.js?ver=3.112.2`: `max-age=300` and `max-age=86400`
mean LiteSpeed applies `public/js/.htaccess`; no Cache-Control means it does
not, which the loader does not depend on.

**Why it needs a person:** the live host pages, real caches and the LiteSpeed server.

### 1.283 The Events Calendar is still active on resources.sfaf.org (3.112.2)

Its headers are on every page there (`X-TEC-API-*`). Decide whether it is still
needed: the import from it ran long ago, and a second events plugin loads on
every request to the server the calendar shares. **Do not deactivate it as part
of any plugin install** (3.112.2 when written, 3.113.0 now); one change at a time.

**Why it needs a person:** a decision about the live site, and its admin screen.

### 1.278 Weglot still translates the calendar on sfaf.org (3.112.1) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

Open sfaf.org/calendar in Spanish through Weglot. The block (not isolated) must
be translated as before: the calendar now arrives from embed-app.js, one
request later.

**Why it needs a person:** Weglot on the live site.

### 1.279 Cancel event and Delete as dialogs (3.112.1, in 3.113.0)

On Edit event, at desktop and on a phone: **Cancel event** opens a centred
dialog with the choices and Cancel this event; Keep the event, Escape and a
click on the dim close it. On a repeating event it asks This date only or All
upcoming dates; choose all, cancel, and every upcoming date must be cancelled
and no past one, and the editor must open with no "How should this save
apply?" question. With nobody registered, Cancel this event cancels with no
second question; with somebody registered it asks whether to email them.
**Delete** opens its own dialog; on an event with registrations it is not
offered until the event is cancelled. The events list's Cancel link must
arrive with the dialog open. (A closed day's "Cancel it instead" must open the
same dialog, once events on closed days return; it is not in 3.113.0.)

**Why it needs a person:** the live editor, on a real repeating event.

### 1.280 A tag deleted from events (3.112.1) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

On Series & Categories > Tags, press **Delete** on a tag used by a few events,
one of them past. The dialog must say how many, including past ones. Delete
it: the pills must be gone from those event pages, the tag from the filter and
from any series default, and an old link with `uc_tag=<its slug>` must show the
whole calendar. The embed on sfaf.org must change at once (the browser's own
minute aside). Archive and Restore another tag: Restore must bring it back to
the pickers.

**Why it needs a person:** real terms and events, and the live embed.

### 1.281 An old free-text Age range is hidden (3.112.1, in 3.113.0)

On the calendar site, list the stored values:
`wp db query "SELECT meta_value, COUNT(*) FROM wp_postmeta WHERE meta_key = '_uc_age_restriction' GROUP BY meta_value"`.
Everything that is not All ages, 18+ or 21+ (in any case or spacing) is now
hidden; report the values and counts. Open one such event: no Ages line on its
page, and Event details shows "No age range". Save it without choosing: run
the query again and the value must still be there. Choose 21+ and save: it
must replace it.

**Why it needs a person:** the live database; the 2026-09-02 export holds no
age values at all.

### 1.282 The Asana settings (3.112.1, in 3.113.0)

On WP admin Settings, under Email Templates, **Asana** shows the address and
five ticks, all on. Untick one and save: it stays off when the page reopens,
and the others stay on. Empty the address and save: the box stays empty.

**Why it needs a person:** the live Settings screen.
### 1.284 The Notifications card's two buttons (3.113.0)

On Edit event and on Add event, in the Notifications card: **Who hears about
this event** and **Emails for this event** each show a heading, a line under it
and a grey button, Choose people and Choose emails. Press Choose people, tick
somebody: the line changes at once to name them and the total. Press Choose
emails, untick one: its line says "1 of 6 switched off." Save changes and
reopen: both lines say the same, and the emails list is open because one is
off. On a phone, both buttons fit in the card. From 3.113.1 the line reads
"1 switched off, 5 on." and two of the six have no tick (1.287).

**Why it needs a person:** the live editor with real calendar users.

### 1.285 Pending's Dismissed list starts shut (3.113.1)

**Only while 3.113.1 is installed.** 3.113.2 replaces the list with the
Rejected and dismissed tab (1.291); once 3.113.2 is on, this item has nothing
to test and can be deleted.

On a site with dismissed imports, open Pending. Under the work list there is
one grey button, **Show dismissed (N)** with a chevron pointing down, and no
list. Press it: the list opens, the button says **Hide dismissed (N)**, looks
pressed, and the chevron points up. Restore one: the page reloads with the
list shut again and N one smaller. Reload Pending: shut.

**Why it needs a person:** the live Pending queue with real dismissed imports.

### 1.286 Approve on a submission with RSVP off (3.113.1)

Take a pending community submission and switch RSVP off on it (Edit, untick,
Save changes). In Pending, press Approve: the dialog shows who submitted it,
the "Email ... that this event is published" tick, and the picture question if
it has a picture, and **no** "Send ... registrations for this event" tick or
its note. Approve: it publishes, and the event's Who hears about this event
does not gain the submitter. Then a second submission **with** RSVP on: the
tick is there, ticked, as before.

**Why it needs a person:** a real submission through the live queue.

### 1.287 The two emails that are always sent, and the events they now reach (3.113.1)

Open any event's Notifications card, Choose emails. **Confirmation to the
person who registers** and **Morning-of reminder to everybody registered** have
no tick and an "Always sent" label; the other four keep their ticks. Untick
one: the line above says "1 switched off, 5 on."

Then count the events where somebody had switched either of the two off,
since they now send. In phpMyAdmin on resources.sfaf.org (change `wp_` if the
table prefix differs):

```sql
SELECT COUNT(DISTINCT p.ID) AS events,
       COUNT(DISTINCT CASE WHEN d.meta_value >= CURDATE() THEN p.ID END) AS upcoming
FROM wp_posts p
JOIN wp_postmeta o ON o.post_id = p.ID AND o.meta_key = '_uc_notify_off'
LEFT JOIN wp_postmeta d ON d.post_id = p.ID AND d.meta_key = '_uc_event_date'
WHERE p.post_type = 'uc_event' AND p.post_status NOT IN ('trash', 'auto-draft')
  AND (o.meta_value LIKE '%"confirmation"%' OR o.meta_value LIKE '%"reminder"%');
```

Report both numbers. For each upcoming one, its registrants will now get the
confirmation and the morning-of reminder; if one of those was switched off on
purpose, say which event.

**Why it needs a person:** the live database, which the build cannot see.

### 1.288 + Add category and + Add organizer show whether they are open (3.113.1)

On Add event, Classification: each button has a chevron pointing down. Press
+ Add category: the list opens, the chevron points up and the button looks
pressed (darker grey, teal edge, sunk). Press it again: the list shuts and
the button is as it was. The same for + Add organizer, and on a phone.

**Why it needs a person:** the live editor in a real browser.

### 1.289 The contact email on the event page is a link (3.113.1)

Open the public page of an event whose Contact has an email (Edit event, Event
details, Contact). The Contact line shows the name, the email and the phone;
the email is a link in the page's link style, and clicking it opens a new
message to that address. The name and phone are plain text. On a phone, check
the email link looks like the phone number when the phone's browser makes
that a link. This is the one public-facing change in 3.113.1.

**Why it needs a person:** the live event page and a mail program.

### 1.290 Three teams on one event (3.113.1)

On an event's Team and access, there is no "Pick up to 2." Tick three teams,
Save changes, reopen: all three are ticked, and somebody on the third team has
the event under My events. On the staff Request an event form, the hint no
longer says "up to 2"; choose three teams and send: the request is accepted and
all three can open it in caladmin. **The request form half is 3.113.1's only**:
3.113.2 takes the team question off the form (1.296).

**Why it needs a person:** the live editor and request form, with real teams
and a real member of each.

### 1.291 Pending's Rejected and dismissed tab, and Delete permanently (3.113.2)

Open Pending. The last tab is **Rejected and dismissed** with a count, and
nothing dismissed is under the work list any more. Open it: the dismissed
imports (Publish, Restore, Delete permanently) and any submission rejected in
the last 30 days (Delete permanently only), each marked Dismissed or Rejected.
Press **Delete permanently** on one: a confirmation names it and says nothing
puts it back; Cancel keeps it. Confirm on a test row only: "Deleted
permanently.", the tab one smaller, and the event gone from the Events list and
from WordPress's trash. Something trashed from the Events list must not be in
this tab.

**Why it needs a person:** the live queue, and a deletion that cannot be undone.

### 1.292 A submission waiting for review has three buttons (3.113.2)

Open a pending community submission or staff request in the editor as a
calendar admin. The bar at the foot reads **Reject** (red), **Save changes**
(plain grey) and **Approve** (green, the largest), left to right on one line;
no Cancel event and no Delete anywhere on the page. Press Enter in the title
field: it saves, and nothing is approved. Approve it, reopen: Save changes is
green again and Cancel event and Delete are back. Check the bar on a phone too.

**Why it needs a person:** the live editor with a real submission.

### 1.293 Deleting every FAQ, and No FAQs for this event (3.113.2)

In caladmin, open an event with FAQs, remove every row, Save changes, reopen:
no FAQs, and none on the event page. Then tick **No FAQs for this event**: the
set picker and the rows disappear and "A series' default FAQ set is not added
to it." shows; save, reopen, still ticked. Move that event into a series that
has a default FAQ set: still no FAQs. Untick, apply a set, save: the questions
are there and the tick is off. Repeat the first and second steps in the
WordPress event editor's FAQ box (Events, edit an event).

**Why it needs a person:** the live editors and the event page.

### 1.294 The leave warning in caladmin (3.113.2)

On Edit event: open it and press the browser's Back: no warning. Type a letter
in the title, then Back: the browser asks whether to leave ("Changes you made
may not be saved" or similar; the words are the browser's). Stay, delete the
letter, Back: no warning. Change the title again and try closing the tab and
clicking Events in the sidebar: both warn. Press Save changes: no warning, and
none afterwards. The same on Add event, with Save draft and Publish. Change
something, then press Cancel event and go through the dialog: it warns, since
the change is not saved; Delete does not.

**Why it needs a person:** the leave warning is the browser's own dialog, which
a headless check cannot press.

### 1.295 The leave warning in the WordPress event editor (3.113.2)

Open an event at Events > (edit) in wp-admin and note **which editor** it is:
the block editor or the classic one. Change a date, a time or a FAQ in one of
the calendar's boxes, then Back: the browser asks whether to leave. Stay,
Update or Save: no warning afterwards. Change only the title: WordPress's own
warning, as before. In the classic editor, press Preview after a change: no
warning in the editor tab.

**Why it needs a person:** wp-admin cannot be rendered here, and which editor
the site uses is not known.

### 1.296 The staff Request an event form (3.113.2)

First, in caladmin Users and Permissions > Teams, confirm the MarCom team's
**name starts with "MarCom"** (any capitals, spaces or punctuation after it are
fine); nothing else finds it. Open the form from a fresh link: no "Who should be
able to edit it", and an RSVP section asking **Do you want RSVPs for this
event?** with Yes and No, No chosen. Send one request with Yes: the confirmation
email says you get two emails once it is published. In caladmin the pending
event takes RSVPs, Team and access shows the MarCom team only, the requester is
not added to the team, the notification list has the requester's address, and
Emails for this event has only "RSVP count, the day before" and "Who's coming,
two hours before" ticked of the four (their names from 3.113.3). Approve it: no "Send ... registrations" tick. Send one with
No: no RSVPs, nobody listed.

**Why it needs a person:** the live form, real teams and a real mailbox.

### 1.297 The RSVP card's one choice (3.113.3)

Before installing, note three events: one that takes RSVPs here, one that does
not, and one set to Register on another site. After installing, open each in
caladmin Edit event: the card is titled **RSVP** and its first control reads
**No RSVP | RSVP Here | External RSVP**, with no Accept RSVPs tick and no
"Where people register". They open on RSVP Here, No RSVP and External RSVP
respectively, and each event's page and RSVP list look as they did. Press
Save changes on each without touching the choice: nothing on its page or RSVP
list changes, and nobody registered is affected. On a test event: No RSVP hides
everything under Cost; RSVP Here shows Email required, Capacity and the
questions; External RSVP shows the Registration link box only. Save each and
reopen: the choice held. Tick Hybrid in Location: No RSVP greys out and a line
says why. On Add event, choose a series whose default is another site: the
choice moves to External RSVP. Open an imported event: no choice, the line
naming where people register.

**Why it needs a person:** real events with real registrations, and the live
editor's script.

### 1.298 The Edit event button bar (3.113.3, 3.113.4, 3.113.5)

Open a published event in caladmin Edit event. The bar at the foot is white
with a dark gray line along its top and a soft shadow above it, so it looks
like it floats over the gray page and the cards scrolling under it (3.113.5;
3.113.4's light gray bar blended into the page). Scroll the form: the bar stays
at the foot of the window and the cards pass under it. On a phone the white
runs to both edges of the screen. Add event's bar is the same. It reads, left
to right: **Delete** as red text with no box, the note, then **Cancel event**
outlined (no fill) with a dark gray edge that reads as a button (3.113.4), and
**Save changes** green and largest. Save changes is the
only filled button. Hover Cancel event: its edge turns teal and it stays
unfilled. Delete and Cancel event still open their dialogs. Press Enter in the
title: it saves. On a phone: the note, then the two buttons, then Delete on the
last line. On a draft: Delete red text, Save draft yellow, Publish green.

**Why it needs a person:** the live editor, at desktop and phone widths.

### 1.299 The event page flyer (3.113.3, 3.113.4)

Open the public page of an event with a PDF attached, first **Immigrant
services, rights & access to care**, which on 3.113.3 showed the dark "Event
flyer" card although its PDF had a picture (fixed in 3.113.4; purge LiteSpeed
Cache first): under the description, the PDF's first page as a picture, about 232px wide, and under it a solid teal
**View flyer (PDF)**, the Register button's style, (or the label typed for it). Click each: the PDF opens in a
new tab. Tab through the page: the picture is skipped and the button is
reached once. Check it on a phone. Then open the calendar list or an embed with
the same event: its row still has the old outlined button, unchanged.

**Why it needs a person:** a real event page in the site's theme. The card
without a picture shows only for a PDF that cannot be turned into a picture.
A PDF on an event with no picture yet gets one the first time its page opens
(3.113.4); every calendar PDF on the site had one on Oct. 20, so that case is
the test's alone unless one turns up.

### 1.300 The Notifications card's copy (3.113.3)

Open an event's Notifications card in caladmin. Under Who hears about this
event: "Everybody on this list gets the emails switched on below." Press
Choose emails: "Email when someone RSVPs", "RSVP count, the day before",
"Who's coming, two hours before" and "Email when someone cancels", each with
its line as in the 3.113.3 changelog, the apostrophe showing as an apostrophe.
Open an event made by the Request an event form or an import: no "This event's
creator has no usable email address on file." line. If an event made by a
person whose account has no email exists, the line is still there.

**Why it needs a person:** the live editor and real creators.

### 1.301 Requested by, on a staff request (3.113.3)

Open a pending staff request (or send one with notes and a repeat answer) in
Edit event. Near the top, one small grey line: "Requested by [name] on [date]",
the name a link that opens an email to them; no "Requested by a colleague"
card. Under it, the repeat answer, the place, who else to tell and the notes,
when the request had them. Open a community submission: its "Submitted by a
member of the public" card is unchanged.

**Why it needs a person:** a real request in the live queue.

### 1.302 The English | Español toggle on the RSVP form (3.113.6)

Open the event page of an English event that takes RSVPs here and press
Register. Top right of the form: the **English | Español** pill (3.126.0; how
it looks is 1.327), English filled; the form is no taller than before. Press
Español: the heading, every label, the placeholders, "How will you attend?" on
a hybrid event, "Información adicional" over the questions, the opt-in line and
the buttons change at once; the questions and their options stay as typed.
Press English: all back. Open a Spanish event's form (an event or series set to
Español): it opens with Español filled when the browser's language is neither
English nor Spanish (from 3.126.0; 1.328 covers the browser's language). Do the same on a phone. Then check the
theme has not restyled the two words as big buttons.

**Why it needs a person:** the live event page under the theme's own button
styles, on a real phone.

### 1.303 Schema 15 ran: a registration keeps its language (3.113.6)

After installing, register on a test event with the toggle on Español, using an
address you can read. The confirmation arrives in Spanish (dates read "de
noviembre de 2026"). Then open the RSVP list for that event in caladmin and
check the registration is there as usual. If the confirmation came in English
on an English event, the column may not have been added: look for an
"Unknown column 'lang'" line in the server's PHP error log.

**Why it needs a person:** the database upgrade only runs on the live site, and
there is no database here.

### 1.304 The RSVP form does not change height between languages (3.113.8)

Open an event page's Register form on a phone and press Español, then English,
a few times, watching Register Now and Cancel at the bottom: they do not move,
and nothing jumps. Do the same on a hybrid event with a question, and on a
desktop. Then select the text of a label by dragging over it: only the
language shown is selected.

**Why it needs a person:** the theme's own fonts and button styles on the live
event page, on a real phone.

### 1.305 Fetch and run times read Pacific time (3.113.8)

Note the time on a clock, then press Fetch updates on Pending. The fetch panel's
"Last run" and the Automation screen's last run read that time, not seven hours
later. Open Settings & Integrations > EveryAction: Last fetch reads the same.
On Pending, an item fetched this evening says "Received" today, not tomorrow.
Open an RSVP list with a registration made in the evening: its Registered time
is the evening it was made.

**Why it needs a person:** the live site's PHP clock and WordPress's own date
functions, which no check here runs.

### 1.306 An online imported event shows no map (3.113.8)

Open the event page of an Eventbrite event that is online (its location reads
"Online"). There is no Getting there heading and no map. Open an in-person
event and a hybrid one: each still has Getting there with the map of its place.

**Why it needs a person:** a real imported event, and the live Google map.

### 1.307 An imported picture is whole on the event page (3.113.8)

Open the event page of an Eventbrite or GoFundMe Pro event with a picture wider
than 16:9: it shows whole, edge to edge of the column, nothing cut off at the
sides. Its card on the list and the month grid's hover card are still 16:9.
An event whose picture was chosen in caladmin still shows it 16:9 on its page.

**Why it needs a person:** real imported pictures under the theme's styles.

### 1.308 The sidebar's month buttons on sfaf.org/calendar (3.113.8)

Open sfaf.org/calendar on a desktop and a phone. Under the right column's list:
the month buttons are teal-outlined pills with a chevron on the outer side,
that fill teal when the pointer is over them, both inside the calendar's card with space on each side, and See all
events under them inside the card too. Press the next month's: both halves move
to it.

**Why it needs a person:** the embed under sfaf.org's own stylesheet, which the
checks here only imitate.

### 1.309 The series screen's picture and its upload (3.113.8)

Open a series in caladmin, Series & Categories, Edit. Under Image: the preview
of the series' picture with Remove on it, and "Choose a picture" listing only
this series' pictures. Press **+ Upload a picture**, choose a 1200 by 675 JPEG
under 500KB and Save: the series shows it, the Images screen lists it under
this series in the calendar folder, and the media library's Calendar folder
has it. Then try a picture of another size: the save says the picture was not
added and keeps everything else. Then Remove and Save: the series has no
picture.

**Why it needs a person:** a real upload through WordPress's media handling
into the real uploads folder, which nothing here can run.

### 1.310 Editors are taken to caladmin from the WordPress event screens (3.114.0)

Sign in to wp-admin as somebody who is not a WordPress administrator (an editor
or a contributor). Open SFAF Calendar's event list, then
`/wp-admin/post-new.php?post_type=uc_event`, then an event's Edit link: each
lands on the same place in caladmin (the events list, Add event, that event's
Edit event). Then sign in as an administrator: all three open in WordPress as
before, and the Location box is greyed with "Change this on this event in the
calendar portal".

**Why it needs a person:** real WordPress roles and real admin screens, which
nothing here runs.

### 1.311 The repeated place name is gone from addresses (3.114.0)

After installing 3.114.0, open an event whose page showed its place name twice
in the address, such as "Strut, Strut, 470 Castro St" (the release report names
any found on the live site). The address reads "Strut, 470 Castro St" on the
event page and in Edit event. An administrator can list every event the repair
changed with `wp option get sfaf_location_name_migration`.

**Why it needs a person:** the real database, which the repair runs against once
on the first page load after the update.

### 1.312 An FAQ answer keeps its link after a WordPress editor save (3.114.0)

As an administrator, give an event an FAQ answer with a link and bold text in
caladmin, save, then open the same event in the WordPress editor and Update it
without touching the FAQ. Back on the event page the link and the bold are still
there.

**Why it needs a person:** WordPress's own editor screen and its save.

### 1.313 A series' RSVP choice reaches Add event (3.115.0)

As a calendar admin, open a series, choose **RSVP Here** under RSVP, and save.
Open Add event and pick that series in the dropdown: the RSVP card switches to
RSVP Here. Set another series to **External RSVP** with a link, pick it: the
card shows External RSVP with that link greyed in the box. Pick "Not part of a
series": No RSVP. Then sign in as an editor who lacks one of that series' events
(Team and access): the series page shows the choice as words, with no control.

**Why it needs a person:** real users, levels and teams on the real site.

### 1.314 The series page as cards with the bar (3.116.0)

Open a series in caladmin on a desktop and on a phone. Its fields sit in cards
in two columns (one on a phone), the green Save changes stays at the foot of the
window while you scroll, and Remove series is red text at the bar's left. Change
the description, then click Series & Categories in the sidebar: the browser asks
whether to leave. Save, and nothing is lost: name, picture, description, video,
RSVP, agreement, FAQ set, language, categories, organizers, donation link and
Team and access all as you set them.

**Why it needs a person:** the real page under the real theme, and a real save.

### 1.315 The event editor's tidy-ups (3.117.0)

On Edit event for an event with no reply-to of its own, Replies go to is empty
with the creator's address greyed in it and named under it; type another
address, save, and it stays. On Add event, Display has no Follow the series
until a series is chosen in the dropdown. A scheduled event's bar has one green
button, Schedule. Organizers is plural, and Capacity says what 0 does. A
picture can still be chosen and uploaded on Add event, Edit event and the
series page.

**Why it needs a person:** the real editor on the real site, after the old
media-box code was removed.

### 1.316 Who should get RSVP updates, and an online community event (3.118.0)

On the staff request form, choose Yes for RSVPs: your address shows under "Who
should get RSVP updates?" and you can add one more. Send it. In caladmin's
Pending, Approve shows "Send registrations for this event to [the other
address] as well"; approve with it ticked and both addresses are on the event's
Notifications. On a community form, type your email: it appears in the RSVP
updates box. Add one more and tick "This is an online event": the place fields
disappear and the form sends with no street. Approve offers both addresses even
though the event does not take RSVPs, and the event is online with no address.

**Why it needs a person:** the real forms, the token sign-in and the real
approval.

### 1.317 Series defaults reach a new event (3.119.0)

Open a series, fill in New events (a start and end time, a venue, a cost, an
age range, a contact), Notifications (a team, an address, one email unticked)
and Display (Add to calendar unticked), and save. Open Add event, choose that
series, and press Fill these in: every one of them is filled in on the form.
Then send a staff request in that series without a cost: in caladmin it has the
series' cost, age range and contact, and its Notifications include the series'
team and address beside the requester.

**Why it needs a person:** the real forms, teams and people on the site.

### 1.318 The public event page: one place name, and a Spanish event's labels (3.120.0)

Open the event page of an event at a typed place with a name (not a venue): the
name shows once, the address under it, and the map link and Getting there show
the address. Open a community submission that had a registration link: there
is one Register button and no second "Register for this event" link. Set an
event's language to Spanish and open its page: Cost / Costo, Getting there /
Cómo llegar, the RSVP button and the other labels read in both languages, the
description is as typed, and an English event's page reads as before.

**Why it needs a person:** the real page under sfaf.org's theme, and whether
the longer labels fit.

### 1.319 The series page's Previously list (3.121.0)

Open the public page of a series with many dates ahead (a weekly group
scheduled a year or more out): "Previously in this series" lists only dates
that have passed, the most recent first, and "Upcoming dates" starts today.

**Why it needs a person:** a real series with real dates on the live site.

### 1.320 View event page, the copy icon and Preview (3.122.0)

In caladmin, open Edit event on each of these and use the links at the top:

- **A published event**: View event page opens its page in a new tab. Press
  the copy icon: "Copied" shows beside it, and pasting gives the same address.
- **A private event**: the copy icon copies the private link, the same one
  "Who can find this event" shows, and View event page opens it.
- **A scheduled event**: View event page opens it marked Preview, with the date
  it goes live. Open the copied link in a private window, signed out: page not
  found until that date.
- **A draft, and a pending submission**: Preview opens the page marked Preview,
  with no copy icon. Copy the Preview address into a private window, signed
  out: page not found. Signed in as an editor who does not have that event:
  page not found too.
- **An event taking RSVPs here**: RSVP list opens its list. An event with No
  RSVP or External RSVP has no RSVP list link.

Then open a draft's Preview, sign out in that tab, and reload: page not found,
not the cached preview.

**Why it needs a person:** WordPress's own query, the site's permalinks, the
clipboard over https and LiteSpeed Cache on resources.sfaf.org; none of them is
in the build environment.

### 1.321 The tour, read against the screen (3.122.0)

Take the tour on Add event, then on Edit event for a published event in a
series, a draft, a private event, and a public submission. Each caption should
describe what that card shows on that screen, and the action bar's should name
only the buttons that are on the bar. Note any caption that reads wrong.

**Why it needs a person:** whether the words read right is a judgment, and the
check proves only that each card has a caption naming its buttons.

### 1.322 One volunteer button on the event page (3.122.0)

Open the public page of an event with a volunteer link: one green "Volunteer
for this event" button under the share buttons, no other volunteer button and
no count of spots. If any event imported as a Galaxy Digital need is still
published, open it too: one Sign Up button and no count. Then open the staff
request form: under "Who should get RSVP updates?" the line reads "They'll get
the RSVP count the day before and the list of who's coming two hours before."

**Why it needs a person:** real events on the live site under sfaf.org's theme.

### 1.323 Edit event's header on a phone, and the RSVP count (3.123.0)

On a phone, open Edit event for a published event that takes RSVPs here. The
header is two rows: Edit Event, Take the tour and Back with its chevron; then
View RSVPs (n), View event page and the copy icon across the width. Tap each:
none is hard to hit, and "Copied" appears under the copy icon without moving
anything. The n in View RSVPs should match the number of registered people the
RSVP list shows (waitlisted and cancelled not counted). Open a draft too: View
RSVPs (n) and Preview share the second row.

**Why it needs a person:** a real phone's fonts and touch, and a real event's
registrations; the check measures headless Chrome with a made-up count.

### 1.324 Stay in touch on the RSVP form, and Email Opt-ins (3.124.0)

Before any Mailchimp connection exists, open the RSVP form on any event, on a
phone and on a desktop:

- Under the email field: "We use your email for this event, and only add it to
  a list if you tick a box below."
- At the end, above Register Now: "Stay in touch", with one box, "Sign me up for
  SFAF Newsletter and Updates", unticked. Press Español: all three switch to
  Spanish and the form does not move.
- Open Edit event and the series page: no Newsletter sign-up card, and Take the
  tour has no step for one.

Register a test person with the SFAF box ticked, once in English and once in
Spanish. In caladmin, Email Opt-ins lists both under List "SFAF Newsletter",
with the event, the time and the Language, and Export CSV has the same columns.
Delete the test registrations afterwards.

**Why it needs a person:** the real form under sfaf.org's theme and the real
opt-ins table on the site.
### 1.325 My events: Series and Organizer, the date filter, and the speed (3.125.0)

Signed in as an **editor** (not an admin), open My events and time it against
3.124.0's: it should open and filter noticeably faster. The build has no
database, so the saving (two queries per event on the site, on every caladmin
page) is counted from the code and only a person can feel it.

- Series and Organizer dropdowns sit beside Categories. Pick one of each with a
  category: the list narrows to events matching all three, and a tab, a column
  sort, page 2 and the My events | All events switch all keep them.
- Search a past date from Upcoming: the list shows All with the All tab marked,
  and the event on that date is in it.
- An imported event that runs several days (EveryAction or Eventbrite, with an
  end date): search for its second day and it is listed.
- As an admin, in My events, search a date that has only somebody else's event:
  "Only your events were searched. Search all events" appears, and the link
  shows that event.

### 1.326 The staff request form's limit (3.125.0)

Send two requests from the staff form, from the office, while a colleague
sends one: none is refused. Nobody can reach 30 by hand sensibly, so this only
checks that ordinary use from one connection is never refused; the 30th and
the wording of the refusal are covered by `.claude/release-31250-test.php`.

### 1.327 The RSVP form's English | Español pill (3.126.0)

Open an event page that takes RSVPs here and press Register, on a desktop and
on a phone. Top right, above the heading: a small globe, then **English** and
**Español** in one rounded teal outline, the chosen one filled teal with white
words, the other teal words on white. The form is no taller than in 3.125.0
and the heading has not moved. Press each: the fill moves and the form's words
change at once. On the phone, each half is easy to hit with a thumb, and the
theme has not restyled the two buttons (no grey boxes, no underline, no
capitals).

**Why it needs a person:** the live event page under the theme's own button
styles, on a real phone.

### 1.328 The RSVP form opens in the browser's language (3.126.0)

Needs a browser whose language can be changed (Chrome: Settings > Languages,
move a language to the top, then reload the page).

- Browser in **English**: an English event's form and a Spanish event's form
  both open in English.
- Browser in **Spanish**: both open in Español.
- Browser in **French** (or any other): each opens in its event's language.
- With the browser in Spanish, open an English event, press English and
  register a real address: the confirmation email is in English.

**Why it needs a person:** a real browser's language setting, and real mail.

### 1.329 The series page's dates name the day (3.126.0)

Open a series' public page with upcoming and past dates, on a desktop and on a
phone. Each upcoming date reads like "Wed, Oct 28" and each past one like
"Thu, Oct 1, 2026", and the day is right (check one against a calendar). On a
series or event set to Español the date is Spanish: "mié., 28 oct.". On the
phone, a date stays on one line beside a long title. The titles now start a
few pixels apart from row to row, because the dates differ in width; say if
that reads badly.

**Why it needs a person:** the live page under the theme, on a real phone.

### 1.330 The Events date filter on sfaf.org (3.128.0)

As an admin, on caladmin Events, set a From and To a month apart and press
Filter, on My events and then on All events. Time each from the press to the
list (a phone stopwatch is enough); it should be about a second, where it was
20 seconds and more. Then try a range of a whole year, and one with only From.
Check that an imported event running several days shows for a range that
starts on its second day.

**Why it needs a person:** the site's own database, with all its events and
meta; the check measured a modelled 6,000 events on MySQL 8.4.

### 1.331 "Upcoming in this series" on an event page names the day (3.128.0)

Open an event in a series with more upcoming dates, from Edit event's View
event page. Under "Upcoming in this series" each date reads like "Wed, Oct 28",
and the day is right. On an event set to Español the date is Spanish:
"mié., 28 oct.". On a phone, a date stays on one line beside the title.

**Why it needs a person:** the live page under the theme, on a real phone.

### 1.332 The Notifications card, on an event that already has a list (3.129.0)

Open Edit event on an event whose Notifications already name people, a team
and a typed address. Under **Who gets these emails** the creator and each of
them is a chip. Type part of a colleague's name and choose them; type a team's
name and choose it; type a whole address and press Enter; take one chip off
with its x. Save, open the event again, and check the chips are what you left.
Then open **Replies go to**: the creator is first, typing narrows the list,
Someone else shows the address box. Pick a colleague, save, reopen. Do the same
on Add event, where the only chip is you, and once on a phone. The emails show
in two groups, Sent to registrants and Sent to the people above.

**Why it needs a person:** real calendar people and teams, a real save, and the
editor on a phone; the checks used invented ones.

### 1.333 The Twilio panel and Test connection (3.130.0)

WP admin > Events > Settings > Twilio. Paste the Account SID and Auth Token
from the Twilio Console's home page, press **Test connection**: it says
Connected to the account's name. Paste the Messaging Service SID (MG...) and
Save. The heading says Texts on; the token box is empty and reads "Saved,
ending" and four characters; View Source on the page and search for the token:
it is not there. Type a wrong token, Test connection: it says Twilio did not
accept them, and the message does not contain what you typed. The panel's
**Incoming message address** is the one 2.72 asks for.

**Why it needs a person:** a real Twilio account; the checks recorded the
requests and never sent one.

### 1.334 The RSVP form's Text or WhatsApp (3.130.0, as changed in 3.131.0 and 3.132.0)

Once 1.333 is done, open an event's RSVP form. From the moment it opens: the
phone is "Phone number, for event updates by text or WhatsApp (optional)", and
under it "Get event updates by:" **Text** and **WhatsApp**, neither ticked.
Tick Text: "Text me updates about this event. Message frequency varies. Msg &
data rates may apply. Reply STOP to opt out, HELP for help." and **Privacy
policy** appear under them, and the privacy link opens sfaf.org's policy in a
new tab. Press Text again: it clears and the line goes. Tick WhatsApp: the
line is "Send me WhatsApp updates about this event. Message frequency varies.
Data rates may apply. Reply STOP to opt out, HELP for help." instead, and only
that one shows. With WhatsApp ticked and the phone empty, press Register: "Enter a phone number to get updates by text
or WhatsApp." Type +52 55 1234 5678 and register: the screen says "We'll also
send WhatsApp messages to +52 55 1234 5678." Register again with a number and
nothing ticked: accepted, and the screen says nothing about texts. Press
Español: all of it is in Spanish, WhatsApp's line "Envíenme avisos de este
evento por WhatsApp. ..." and the empty-phone error "Escriba un número de
teléfono para recibir avisos por texto o WhatsApp.", and the form does not
change height. On the
RSVP list the rows show **Text** or **WhatsApp** beside the number. Do it once
on a phone.

**Why it needs a person:** the form on the real site, on a real phone; the
checks drew it in Chrome with invented events.

### 1.335 The old "Text me about this event" registrations (3.130.0)

Settings > Twilio, at the bottom: how many registrations on how many events
ticked the old box (absent when there are none). On the RSVP list of one of
those events, the row says **Old text tick** and Text registrants does not list
them. Decide whether they are asked again; until then they get email only.

**Why it needs a person:** the site's own registrations; the decision is
Mark's.

### 1.336 The RSVP list at the door, on a tablet and a phone (3.133.0)

Open a real event's RSVP list with a few dozen registrations, on a laptop,
then on a tablet held both ways, then on a phone. On the laptop every column
shows, Check in and Remove included, with nothing cut off at the right and no
sideways scrolling. On the tablet and the phone each person is a card: check
someone in with Check in beside their name and see it read "Checked in
[time]"; press it again to undo. Remove is at the foot of the card and asks
before it does anything; press Cancel. Switch to Enter a count and save a
number. Search for a name.

**Why it needs a person:** real devices, with a finger, at a real door; the
check drew the page in Chrome at 390, 768, 1024 and 1280px with invented
registrations.

### 1.337 Terms beside the privacy policy on the RSVP form (3.134.0)

On a real event page, press Register and tick **Text**: under the consent line,
"Privacy policy · Terms". Press **Terms**: the events calendar terms page on
sfaf.org opens in a new tab. Tick **WhatsApp** instead: the same two links under
its own line. Switch to **Español**: "Política de privacidad · Términos".

**Why it needs a person:** the live form with Twilio set up, on the real site's
theme and caches; the check drew it in Chrome with invented settings.

### 1.338 An ended event's page (3.134.0)

Open the page of a repeating event whose date has passed, in a private window.
Where Register was: "This event has ended.", and under it the series' next
dates, each with its weekday, each opening that date's page. No Register
button, no Add to Calendar, and no "Upcoming in this series" box lower down.
Open a past event with no later dates: the line alone. Open a Spanish event's
past date: "This event has ended. / Este evento ya terminó." Then open a page
of an event happening today, before its end time: Register is there, and
after its end time (or its start time when it has no end time) the page says
it has ended.

**Why it needs a person:** real events, real dates and the live site's page
cache, which may keep showing Register on a page cached before the event ended
until the cache is cleared.

### 1.339 Registering on a private event (3.134.0)

**First, say which event failed before**, and whether it was published,
a draft, waiting for review, or scheduled when you registered; 3.134.0 could
not reproduce the fault on a published private event. Then in caladmin, make a
draft event private and look under **Who can find this event**: the link is a
string of letters and numbers, not ?post_type=uc_event&p=, with "The link
opens the event and takes registrations once the event is published." Publish
it. Open the link in a private window, signed out, and register with your own
address and Text with your own number: it goes through, the confirmation email
and text arrive, and the email's cancel link opens the cancel page. Send
yourself a line with **Email registrants** and with **Text registrants** from
its RSVP list: both arrive. If it is an event for tomorrow, the morning-of
reminder arrives by email and text.

**Why it needs a person:** the real site's statuses, caches, mail and Twilio;
the check ran the real code on invented events.

### 1.340 One yellow per screen, and the dialogs' colours (3.135.0)

Signed in to caladmin as an administrator, open Venues, Users, Preferences,
an event's RSVP list (with Registration settings open), the Events list with
two events ticked, Organizers with one row's Edit open, FAQ sets, and Add
event with a series picked: each shows at most one yellow button, the rest
grey. On an event with people registered, press **Cancel event**: "Cancel and
email them" is red, and red again on the next step. On a series' remove
screen with people registered, "Cancel these and email the N people" is red.
Change an event's time with people registered and save: "Save and email them"
is green. Press **Publish** on a draft missing a field: the dialog's Publish
is green. Approve a community submission: the dialog's Approve is green. In
WP admin, Settings and Automation: only Save All Settings is yellow. Signed in
as a contributor, a new draft ends in a green **Submit for Review**. Open the
public request form with a series picked: Fill these in is grey. Register for
an online event with your own address: in the confirmation, Join the event is
the only yellow and Add to Google is outlined; the morning-of reminder's See
the event page is outlined too.

**Why it needs a person:** the real screens with the site's own brand colour
setting and real mail clients; the checks rendered them with the default.

### 1.341 Text registrants' count and "What can I send by WhatsApp?" (3.135.0)

On an event where somebody chose Text, open **Text registrants** and type:
under the box, "N of 600 characters." counts as you type, and "By text, about
1 piece." becomes 2 once the whole text passes 160 characters (the event's
name and the words around the message are counted too). Add one á: the pieces
go up. The box stops at 600. With WhatsApp on, **What can I send by
WhatsApp?** under the count opens the OK to send and Not OK lists and the line
about blocking; with WhatsApp off it is not there.

**Why it needs a person:** the live Twilio settings decide what shows.

### 1.342 EN and ES beside each registrant, and the RSVP pill (3.135.0, 3.136.0)

On an event with somebody who registered in Spanish: the RSVP list shows ES
beside their name and EN beside the others, and so do the lists in **Email
registrants** and **Text registrants**, and the waitlist. On the Events list,
the RSVP column of an event that takes RSVPs is a light teal pill with a person
and its count, "0 RSVPs", "1 RSVP" or "12 RSVPs", slightly darker under the
pointer, opening that event's list; signed in as an editor who does not have
an event, its pill is there and does nothing when pressed; an event with
registration switched off, or on another site, shows a dash.

**Why it needs a person:** real registrations from before 3.135.0, some with
no language stored, which show the event's.

### 1.343 R, the secondary button, on every screen (3.137.0)

In caladmin open each screen, at a desk and on a phone: Dashboard, Events (tick two events), Add event (pick a series), Edit event, Series and a series' remove screen, Organizers (open a row's Edit), Venues, Media (one image's Move and Remove), an event's RSVP list (Registration settings, Email and Text registrants, Check in on one person), Pending, FAQ sets, Preferences, Email templates (edit one), Users and Teams. Every button that is not the screen's yellow or a red action is white with a teal edge and teal words and goes light teal under the pointer; Fetch updates is the same, not solid teal; Publish N drafts, Set team on N events and Add organizer are yellow; Remove this question, Delete them anyway and Reset to default are red outlines, and Reset to default asks in red; Checked in is solid teal with white words; Media's Move to Other images and Remove are grey-edged; Discard on the restore bar is red words. In WP admin, Settings (Twilio, Mailchimp, the campaign rows), Automation, Closures and Users: the plain buttons are the same white and teal, Clear the log and a closure's Remove red outlines, the row "x" red. On the staff request form and the community form: Fill these in and + Add a question are R. The public calendar's buttons are as they were.

**Why it needs a person:** the checks measured 380 buttons on rendered copies of these screens; the live site has real data, WordPress's own admin styles beside ours, and buttons that only show with real content (the bulk row, the restore bar, campaign rows, Media's images).

### 1.344 Publish and Approve in the pending queue, dark green (3.138.0)

Open Pending in caladmin with at least one imported event and one staff request waiting, at a desk and on a phone. Publish on the imported event and Approve on the request are dark green words (#46661F), not boxes, and underline under the pointer. Open Dismissed: its Publish is the same.

**Why it needs a person:** the check measured a rendered copy of the queue; the live queue has real rows and WordPress's own styles beside ours.

### 1.345 The morning-of reminder's description on the Notifications card (3.138.0)

Open Add event and Edit event, Registration settings, the Notifications card. Under Sent to registrants, Morning-of reminder's description ends "Also sent by text or WhatsApp to anyone who chose it on the RSVP form." Check the line fits the card on a phone.

**Why it needs a person:** the check reads the rendered card, not the live editor with its real width.

### 1.346 Language in Email registrants and Text registrants (3.138.0)

On a real event with registrations in both languages (EN and ES beside the names), open its RSVP list, Email registrants and then Text registrants. Choose Language, Spanish only: exactly the people marked ES are ticked and the count under the list agrees; English only, exactly the EN ones. Choose By answer or Didn't get: Language goes back to Choose a language. Send a test to Spanish only and check under Who in the log that it went to those people only.

**Why it needs a person:** real registrations, some from before 3.135.0 with no language stored, which count as the event's.

### 1.347 Replies go to opens over the card and the save bar (3.139.0)

On Add event and on Edit event, at a desk and on a phone (an iPhone if one is to hand), scroll to the foot of the Notifications card so Replies go to sits just above the save bar. The box has a chevron at its right like the other dropdowns. Tap it: the whole list shows, above the box when there is no room below, and nothing crops it or covers it. Scroll the page with it open: it stays against the box. Pick a person, then tap the box again: it opens again. With the phone's keyboard up, the list is still on screen.

**Why it needs a person:** the check ran in desktop Chrome at phone width; Safari draws popovers and the on-screen keyboard its own way, and the live editor has real people in the list.

### 1.348 Should they be told? asks only when something moved (3.140.0)

On a real event with registrations, open Edit event and do each of these, then press Save changes: turn RSVP off and back on; change the description; change the category. None of them asks. Then move the start time: the dialog asks, and Time shows the time as it was saved (for example 10 am–12 pm), not "not set". Choose Back to the form, put the time back and save: no question. On a desktop the three choices are on one row, Back to the form a plain link at the left; on a phone the two buttons are stacked with the link under them.

**Why it needs a person:** the check ran on a rendered copy of the editor; the live one has the real RSVP card, real registrations and every other script on the page.

### 1.349 Include the waitlist in Text registrants (3.140.0)

On a real event with someone on the waitlist who chose Text or WhatsApp, open the RSVP page, Text registrants. The waitlisted person is not in the list until Include the waitlist is ticked; ticked, they appear and can be ticked. Send a test to a number you hold with the waitlist ticked and check it arrives, and that Who in the log names them.

**Why it needs a person:** a real waitlist and a real Twilio send.

### 1.350 Series & Categories in two tabs (3.140.0)

Open Series & Categories at a desk and on a phone. Two tabs, Series and Categories, each with its count. Series: the search box over the table narrows it as you type; + New series is at the top right; the line under Series reads "Each series groups an event's dates. Open one to change its schedule or details." Signed in as a calendar admin, any "Slugs that are not their names" note is at the foot; signed in as an editor, it is not shown. Categories: Create a category at the top right opens the form at the top of the card; Edit, Save and Delete on a category come back to the Categories tab; a row reads like "Pink, hand · 225 events". On a series' own page, Notifications, People is folded and says how many are chosen.

**Why it needs a person:** the check used two made-up series and categories; the live screen has the real list, its pictures and the real editors' view.

### 1.351 The staff request link opens the form (3.140.1)

In a private window, open `https://resources.sfaf.org/?uc_event_request=1`. The event request form must open straight away: no page asking for an address, and no email. **Your work email address** sits under Your name, empty, marked required. Above Send the request there is the Cloudflare Turnstile box. Send a test request with your own sfaf.org address: it reaches Pending badged Staff request, you get the copy, and the admins get theirs. Open the link again in the same window: the address is filled in. Try an address that is not sfaf.org: it is refused under the field, with nothing sent. Reject the test request afterwards.

**Why it needs a person:** the check ran on a model of WordPress with Cloudflare answering from a script; the live page has the real widget, the real mail and the real queue.

### 1.352 Turnstile is set up, or the staff form has no robot check (3.140.1)

Open WP admin, Settings, Cloudflare Turnstile. It must say **Connected**. If it says Not configured, neither request form draws the box or checks anything, and from 3.140.1 the staff form has no other gate: anybody holding the link can send requests to the pending queue, 30 an hour per sfaf.org address they type. Both keys come from the Cloudflare account Gravity Forms uses.

**Why it needs a person:** the keys live on the site, not in the repository.

### 1.353 Every main action is green, and + New Event (3.141.0)

Open caladmin's Events page: **+ New Event** is green with white words, larger
than the buttons around it, with a calendar before the words; point at it and
it rises slightly and the calendar tips. Turn on your computer's reduce-motion
setting (Windows: Settings, Accessibility, Visual effects, Animation effects
off) and reload: pointing at it only darkens it. Then look at Add event (Save
draft and Publish both green), Organizers (Add organizer), Venues (Add a venue),
Users & Teams, the sign-in page (Sign In), WP admin's Closures (Add closure) and
Settings, and both public forms (Submit this event, Send the request, a darker
green there). Say any button that is still yellow, and any yellow that is not a
button but should not be yellow either.

**Why it needs a person:** the live screens, with the site's own fonts and any
other plugin's stylesheet, and an eye on what reads as the main action.

### 1.354 Add event's team, for people on one team, two and none (3.141.0)

Sign in as an editor who is on exactly one team (or ask one) and open Add
event: under Team and access that team is ticked already; untick it, tick
another, and save: it keeps what was chosen. As an editor on two teams, and one
on none: nothing is ticked, the card says "Choose a team before saving.", and
Save draft and Publish both stay on the page with "Choose a team." until one is
ticked. Choose a series with a default team on the one-team editor's form: their
own team stays ticked beside the series'. The staff request form has no team
question.

**Why it needs a person:** real accounts on real teams, signed in.

### 1.355 Team and access and Replies go to name the creator, not you (3.141.0)

Ask somebody else to open, in caladmin, an event **you** created: Team and
access says you created it, and Replies go to's first choice is you. Open an
imported event: it says Imported from its platform, and Replies go to's first
choice is the site default, not whoever pressed Fetch updates. Open an approved
staff request: it names the requester, and replies go to their work address.
Copy one of your events while signed in as somebody else: the copy is theirs.

**Why it needs a person:** two real accounts and the live events.

### 1.356 Email registrants with nobody registered, and Text and WhatsApp (3.141.0)

Open the RSVP list of an event nobody has registered for and open Email
registrants: it says "Nobody has registered for this event yet." where the
message box was. On an event with registrants the box is there. With WhatsApp
set up, Text registrants' panel reads **What can I send by Text and WhatsApp?**

**Why it needs a person:** the live list and the live Twilio settings.

### 1.357 One arrow on the series page (3.141.0)

Open a repeating series in caladmin: Change the pattern, Extend the series, the
past dates and Copy "..." onto another date each show one arrow, which turns when
opened. Pending's "Set the fields this platform does not supply" on an imported
event still shows two; that one was not part of this release.

**Why it needs a person:** a series with a pattern and past dates, on the site.

### 1.358 Add, edit and remove an announcement, with real files (3.142.0)

In WP admin open Calendar > **Closures and announcements** (the menu and the
heading both say so; closures work as before). Add an announcement over two
days with a square PNG icon on a transparent background, a description, a
1200 by 675 picture under 500KB and a link: it lists with Icon, Description,
Image, Link. Edit it and swap the icon for a square SVG: the new icon shows on
the calendar. Then try each refusal and read the message: a PNG with a white
background (the server checks the corners only where it has GD, so say whether
this one was refused), a wide SVG, an SVG from a design tool with a `<style>`
block (it should be taken), a 1201px picture. A refused save stores no file in
the Media Library. Remove the announcement: it leaves the calendar within ten
minutes.

**Why it needs a person:** real uploads through WordPress, and the server's GD.

### 1.359 The bar, the card and the banner on sfaf.org (3.142.0)

With an announcement on today and tomorrow, open sfaf.org's calendar on a
laptop: a dark gray bar with yellow words at the top of both days, icon left.
Hover it: the card opens with the picture, description and Learn more, which
opens the link in a new tab; click it, then click elsewhere. Switch to the list:
the banner sits above that day's events. A sidebar embed shows the bar today
only. On a phone: the two days carry a thin dark strip; tap one and the bar is
under the date, and tapping it opens the card. Tab to a bar and press Enter:
Learn more is focused; Escape returns to the bar.

**Why it needs a person:** the real host page, a real phone and a real mouse.

### 1.360 Saving an announcement says so beside the form (3.142.1)

On the site, at WP admin > Calendar > Closures and announcements, add an
announcement with a title and a date only and press Add announcement: the page
lands at the announcements with "Announcement saved." just above the form, and
the list below has it. Then add one with a picture that is not 1200 by 675: the
reason shows in the same place, the title and description are still typed in,
and it says to choose the image again. Then try once more with the icon and
picture Mark used on 3.142.0, and say what the message was: that is the reason
those two saves were refused, which nothing recorded. Remove the test
announcements afterwards.

**Why it needs a person:** the real WordPress admin page with its own scripts,
the site's real upload limits and its file-type reader.

### 1.361 An event shown in a second series (3.143.0)

In caladmin, open Edit event on a published upcoming event in one series. Under
Series, "Also show this event in series…": press + Add series and check its own
series is not offered; pick two others and save. Open the public page of an
upcoming event in one of those two: under "Upcoming in this series" the event is
listed with that series' dates, in date order. Open that series' page in
caladmin: under Upcoming, "Also shown here" lists it with the teal "also shown
here" tag and its own series' name, and no Remove. Then check the event's own
page still shows its own series' picture, description and dates, and nothing
from the other two. Untick both and save: it leaves both lists.

**Why it needs a person:** the real database's meta query, the real event page
in the site's theme, and a cached page clearing.

### 1.362 Choosing a series on the calendar lists the events also shown in it (3.143.1)

Use the event from 1.361, or set an upcoming published Cycle to Zero event to
also show in World AIDS Day. On sfaf.org/calendar, open Organizers and groups and
tick World AIDS Day: the month grid and the list show World AIDS Day's own
events and that Cycle to Zero event. Its count beside World AIDS Day includes it.
Then tick Cycle to Zero instead: the event is there, World AIDS Day's own events
are not. Make the event private (or hide it as cancelled) and reload with World
AIDS Day ticked: it is gone. A block or embed scoped to one series is unchanged:
it still lists that series' own events only.

**Why it needs a person:** the real database's taxonomy and meta queries, the
real embed on sfaf.org, and LiteSpeed's cache clearing.

### 1.363 The announcement bar's new colors, with the real icons (3.143.1)

On sfaf.org/calendar, with an announcement on a day this month: the bar under
the day's number is pale yellow with a thin darker yellow edge and dark gray
words, and runs from the cell's left edge to its right; a short title is on one
line. The list's banner and, on a phone, the strip under the date are the same
colors. **Look at each announcement's icon**: icons are shown as uploaded, and
one drawn in yellow or white for the old dark bar will be faint or invisible on
the pale fill. Replace any that are. WP admin's Closures and announcements
screen still previews each icon on a dark gray square; that preview was not
changed.

**Why it needs a person:** the real icons Mark uploaded, and the real host page.

### 1.364 A long Spanish title breaks at a syllable (3.143.1)

Give a Spanish event (its own Language, or its series') a title with a long
word, such as "Transformaciones", on a day this month. On sfaf.org/calendar at
a desktop width, in Chrome, Safari and Firefox: where the word does not fit its
day, it breaks with a hyphen at a syllable ("Transfor- / maciones" or
"Transforma- / ciones"), never mid-syllable. An English title with a long
capitalised word still breaks without a hyphen in Chrome: that is Chrome's own
rule for English, measured here, not a fault. Note what Safari and Firefox do
with it.

**Why it needs a person:** each browser's own hyphenation dictionaries; Chrome
hyphenates nothing until it has downloaded them, which the build machine's
headless Chrome only does with a copied profile.

### 1.365 The red reply count is yours, and clears when you look (3.144.1)

Needs a reply on an event, such as the test reply already sent, and two people
who can edit that event (you and a teammate on its team). Signed in as
yourself, in caladmin: **Events** in the sidebar has a small red number, and
in the Events list, in My events and in All events, the event has the same red
number beside its RSVP count. Click it: the RSVP page opens with Replies open,
each new reply in yellow with **New** before its name, and the sidebar's
number already gone or smaller. Go back to the Events list: no red number
beside that event. Then ask your teammate to sign in: they still see theirs
until they open it. Someone who cannot edit the event sees no number for it.
On a phone, open the menu: the number is on Events there too.

**Why it needs a person:** real replies in the live table and two real
accounts on a team.

### 1.367 The segmented toggles have a teal edge (3.144.2)

In caladmin, open Events: My events | All events has a thin teal edge round it
and between the two, the one you are on filled teal with white words. Open Add
event: No RSVP | RSVP Here | External RSVP looks the same, and so does How often
this repeats once you choose a repeat; on an event's RSVP page, so does Check in
by name | Enter a count. Say whether the teal edge reads as one control or as
buttons, beside the white buttons with a teal edge.

**Why it needs a person:** the real screens on the site, and whether the edge
reads as a choice, which no measurement answers.

### 1.369 A series embed shows what is also shown in it (3.145.0)

On a page with an embed scoped to one series (its snippet has `series=` and a
number), pick an event of another series and, in Edit event, tick that series
under Also show this event in series. Reload the page: the event is in the
embed's list and month grid, with its own series' badge. Make it private, or
save it as a draft, and it leaves the embed. Then untick the series and it
leaves again. Say how long each change took to show, since the embed is
cached.

**Why it needs a person:** the live embed on sfaf.org, its cache, and real
events.

### 1.371 The Deleted tab and Restore (3.146.0)

As an editor on a test event's team, delete it. Then, signed in as a
contributor who is not on that team, open Events > Deleted: the event is
listed with the editor's name and the time, its title is not a link and there
is no Restore. Back as the editor, the title opens the event read only, with
Restore as a draft; press it: the event is a draft in the editor, and is gone
from Deleted. A rejected submission is not listed under Deleted.

**Why it needs a person:** WordPress's real trash and two real accounts.

### 1.372 Team admin boxes, and Calendar users folded (3.146.0)

On Users & Teams, Calendar users is shut on arrival and opens on its heading.
Open a team: each member has a box just before the x, under a Change
notifications heading (Team admin until 3.148.0). Tick two people, save, and reopen the team: both are still
ticked. Untick one person's membership and save: they are out of the team and
no longer its admin.

**Why it needs a person:** the real screen and real saves.

### 1.373 An embed of several series (3.147.0)

In WP admin, Calendar > Embed Code, set Limit to to Series and tick two series,
one of them with an event shown in it through Also show this event in series.
The preview shows the events of both, that event included, and the snippet's
comment names both. Paste the snippet into a test page on sfaf.org: the same
events, and no private, draft or past one. Then open a page whose existing
snippet names one series: it shows what it showed before installing.

**Why it needs a person:** the live endpoint, a real page on sfaf.org, and its
cache.

### 1.377 Last name required (3.149.0)

On Edit event for a test event with RSVPs, tick Last name required (beside
Email required) and save. On the event's page on sfaf.org, open the RSVP form:
the field reads Last Name *, and pressing Register with it empty says "Please
fill in your last name. An initial is enough." Switch to Español: Apellido *,
and the message in Spanish. Register with just "R": it goes through. Then
untick it, save, and reload the page: Last Name (optional), and registering
without one works. Do the same through an embed on a test page.

**Why it needs a person:** the live page, a real embed and its cache.

### 1.378 Series and categories in one embed (3.150.0)

In WP admin, Calendar > Embed Code, set Limit to to Series and categories, tick
one series and one category, and paste the snippet on a test page. The block
lists the series' dates, the events shown in that series, and the category's
events, each once, and no private or past ones. Press a category on its bar:
the list narrows to that category within those events, never adding others.
Press See all events: the whole calendar opens. Beside it, paste an existing
one-series snippet and an existing one-category snippet: each shows what it
showed before 3.150.0.

**Why it needs a person:** a real embed on another site, its cache, and real
events.

### 1.379 Keep my place, on the real Events list (3.151.0)

In caladmin, open Events, choose All events, the Archived tab, an organizer
and a search, sort by Title and go to page 2. Open an event, change nothing,
press Back: the same list and page, scrolled to that event's row, clear of
the bar at the top. Remove an event from page 2: the same list again, with
the message. Tick two events and add a category: the same list, at the first
ticked. Sign out and in again and open Events: All events is still chosen.
Ask a second person to check they still open on My events. Do the same once
on Pending, the RSVP page (with a search typed) and Images.

**Why it needs a person:** real redirects through a real server and a real
browser's scrolling, which the build has neither of.

### 1.380 New replies and Mark as read (3.151.0)

With a real event that has unread replies to texts, click the red number
beside Events in the sidebar: Events opens on New replies (n), the event
listed with its count, the newest reply's event first. Open its RSVP page:
the replies are marked New and the red number has already dropped by them.
With replies on two events, press Mark as read on one row of New replies:
that row goes and the number drops. Press Mark all as read. Ask a second person who can edit the
same event to check theirs is unchanged. Open a past event's RSVP page from
more than 14 days ago: its replies are there, and it is not on New replies.

**Why it needs a person:** real replies from Twilio, two real accounts, and
real dates.

### 1.381 A closed day on the live calendar (3.151.1)

After installing 3.151.1, open the month grid on sfaf.org and on a partner
embed, on a month with a closure that has events on it, at desktop width and
on a phone. The closed day should be pale pink with stripes you have to look
for, the CLOSED box white with red CLOSED as before, and the events' titles
and times easy to read over the stripes. Open the list view and check the
closure card's ground is the same pink. Say whether the stripes are faint
enough, or too faint to notice.

**Why it needs a person:** the look on a real screen, beside the theme, is a
judgment, and whether the embed has the new stylesheet depends on the site's
cache.

### 1.382 A report's figures, PDF and CSV (3.152.0; from Analytics since 3.153.0)

Reports became Analytics in 3.153.0, with the same figures. After installing,
open Analytics in caladmin's sidebar. Choose Last FY and a series you know
well, and press Save view as PDF. Check the figures against
what you know of that year: events held, canceled, hours, registrations, total
attendance, walk-ins, unique people, attendance rate, and English and Spanish.
Check the PDF has no name, email or phone anywhere, its table lists the year's
held events, and "Unknown" or "N entered" sits where you would expect. Then
the same as CSV, opened in Excel. Then sign in as an editor who is not an
admin and on no team with organizers: Analytics should offer only the series
and organizers of their own events, and count only those.

**Why it needs a person:** whether the figures match the real year is
something only somebody who ran the events can say, and the look of the PDF
on paper or in Acrobat is a judgment.

### 1.383 How many attended?, Exclude from reports, and a kept event (3.152.0)

On an event with No RSVP that has already happened, open Edit event: How many
attended? is at the foot of the RSVP card. Type a number and press Save
attendance: the page comes back on the box with "Attendance saved." and
nothing else on the event changed. On an upcoming No RSVP event the box is
not there. Tick Exclude from reports (Classification card) on Add event and
save; reopen it and see it ticked. Then open a past event with registrations:
there is no Delete, and the line under the bar says why; on the Events list
its row shows a padlock where Remove was. Do the same on a past No RSVP event
with How many attended? filled in and nobody registered: no Delete either.
Then open a series with a past event: the bar says "This series has past
events, so it cannot be removed." where Remove series was. A series with
only upcoming dates still offers Remove series.

**Why it needs a person:** the real editor, with the real theme's styles and
a real event's data.

### 1.384 The Analytics page, as an admin and as somebody else (3.153.0, 3.154.0)

As an admin, open Analytics: it opens on This FY, all of SFAF, in the report
style (the yellow kicker, "Calendar analytics", total attendance in yellow on
dark), and each headline figure says its change on last FY to date, or "No
figure for last FY". Pick two organizers: each is a chip with an x, the series
list offers only their series, and the bar chart and table have a row for
each. Press a bar, then a table row: each narrows the page to that one alone.
Pick two of their series: the chart becomes "by series". Press a chip's x:
only that one goes. Press a headline figure and the Gaps' counts: each lists
events, and each title opens Edit event. Press Clear filters. Choose Last FY,
then type a From date: the range turns to Custom. Switch the trend chart's
figure, then press a column: the page narrows to that month. Choose This month:
the columns are weeks. Download CSV and open it in Excel: the trend is in it, a
row a month. Then do it on a phone. Then sign in as somebody on a team with
organizers (1.385): only those organizers, their series and categories are
offered, and the page opens on them.

**Why it needs a person:** real events in real numbers, and the Gaps' counts
are only meaningful against what staff know.

### 1.385 A team's organizers, suggested and saved (3.153.0)

As an admin, open Users & Teams and unfold a team. Under its members,
"Organizers its members see on Analytics" has ticks already, from the events
the team can edit, with "Suggested from this team's events. Nothing applies
until you save." Change the ticks and press Save organizers: "Organizers
saved." and the hint is gone. Sign in as a member: Analytics opens on those
organizers. Untick every one and save: the member sees the events they can
edit, and the team does not go back to a suggestion. Check the members and
team admins did not change.

**Why it needs a person:** real teams and real events decide whether the
suggestion is right, and only Mark can say which organizers each team should
see.

### 1.386 Save view as PDF in Chrome, Edge and Safari (3.154.0)

On Analytics with two organizers chosen, press Save view as PDF: What to
include opens with every section ticked but Event list, and the trend figure
on screen ticked. Tick Event list and two more trend figures, press Save view
as PDF in the panel, and choose Save as PDF in the browser's dialog. The PDF
has the range and the filters at the top, every number at its final value (not
mid-count), the sidebar, buttons and "Show as table" gone, a chart for each
ticked figure with every month labelled, the event list at the end with no
names, and no section cut across a page. Untick a section and save again: it
is gone. Cancel the browser's dialog: the page is as it was. Do it in Chrome,
Edge and Safari, then print one page on paper, and say whether it looks like
the chat plugin's Insights PDF.

**Why it needs a person:** each browser's own print engine and dialog, a real
printer, and the comparison with the chat plugin's report.

### 1.387 The motion and the hover (3.154.0)

Open Analytics on a laptop: the numbers count up, the bars and columns grow,
and the sections lower down fade up as you scroll to them, all quickly. Point
at a bar, a column and a table row: each is highlighted and shows its exact
figure. Then turn on Reduce motion (Windows: Settings > Accessibility > Visual
effects > Animation effects off; iPhone: Settings > Accessibility > Motion) and
reload: everything is there at once, nothing moves. Do it on a phone too.
Say whether any of it is distracting.

**Why it needs a person:** a real screen at real speed, and a judgment.

### 1.388 Analytics with real numbers beside the chat plugin's (3.154.0)

Open Analytics for Last FY and the chat plugin's Insights side by side. Say
whether the two read as one family (the kicker, the lead number, the chips,
the bars, the table), and whether anything on the calendar's page reads
wrong with real figures: a very long organizer name, an organizer with one
event, a month with nothing, a split with a tiny part.

**Why it needs a person:** real data at real sizes, and the judgment that the
two reports match.

### 1.374 Add attendee, on a phone at the door (3.148.0)

On a phone, open a real event's RSVP page in caladmin and press Add attendee.
The dialog fills the screen with the first name ready to type into. Add one
person with a first and last name only: the page says they were added and
checked in, and their row says Walk-in and Checked in. Add a second with an
email, Text and a real phone of yours, and the consent tick: no confirmation
email or text arrives. Try a third with Text and no tick: it refuses, keeps
what was typed, and says why. Then do it on an event that is full: it still
adds them. Say whether the fields are big enough to use standing up.

**Why it needs a person:** a real phone, real Twilio and mail settings, and
whether nothing really is sent.

### 1.375 The CSV's check-in columns (3.148.0)

On an event with some people checked in and one walk-in, press Export CSV and
open it in Excel. Every row has Checked In (Yes or No), Check-in Time (the
time for those who came) and Walk-in (Yes for the walk-in only).

**Why it needs a person:** Excel's reading of the real file.

### 1.376 The post-event report (3.148.0)

On the same event, press Post-event report and Create PDF with both boxes
off: the PDF opens in a new tab with the SFAF logo, the event's name, date and
place, six figures and every registration by name only, walk-ins marked.
Check the figures against the RSVP page. Make it again with Include emails and
Include phone numbers ticked: those columns appear. Print one page, and open
it on a phone. Say whether it looks right beside the brand guide, and whether
a name with an accent (é, ñ) reads correctly.

**Why it needs a person:** a real PDF reader and printer, and a judgment
against the brand guide.
### 1.370 Long words in the month grid break with a hyphen in every browser (3.145.0)

On sfaf.org's calendar page, in Chrome on Windows, Chrome on Android, Safari
on an iPhone and Firefox, find a month-grid title with a long word, such as a
Spanish event's "Transformaciones": where it wraps, the first line ends in a
hyphen at a syllable ("Transfor-"), never "Transformac" and "iones". Copy a
title and paste it into a text box: say whether anything odd comes with it.

**Why it needs a person:** real browsers on real devices, and what each does
with a copied soft hyphen.

### 1.368 Replies shows what each reply answered (3.144.2)

On the event with the test reply, open its RSVP page and Replies: above the
reply is the message it answered, set in from the left like an answer, labelled
Confirmation, Reminder or "Text registrants from" the sender, with when it went.
Then send yourself a Text registrants message, reply to it twice, and reopen the
page: the message shows once, above your first reply. A reply to something sent
before 3.144.0 shows nothing above it. By WhatsApp, the words shown are the text
version's, not the approved template's: say whether the difference matters.

**Why it needs a person:** real messages through Twilio, and what WhatsApp
actually delivered beside what is shown.

### 1.366 Errors are pale red, warnings stay yellow (3.144.1)

In caladmin, make a few errors on purpose: save a category with no name (the
message at the top), type "nope" in Edit event > Replies go to's Other address
and save (the message under the field), and on Add event press Save draft with
no team ticked if you are on several. Each is a pale red box with a thin red
edge and dark words. Then leave Edit event with something typed and come
back: "Restore what you were typing?" is still yellow. The public request form's
field errors are as they were: red words, no box.

**Why it needs a person:** the real screens on the site, with WordPress's own
styles beside ours.

## 2. Needs real conditions

Waiting for an unattended job to fire, a real removal at source, or a real event
with real registrations and real mail.

### 2.20 A real cancellation, with a message for the registrants (3.72.0)

**Register a real address for a test event, then cancel it**, filling in both
boxes: the public **Why, in one line** on the form, and the registrants-only
message in the confirmation's second step.

Then read what arrives, and open the event page beside it.

- The **email** carries both, the public reason first.
- The **event page** carries the reason and **not** the second message.

That separation is the whole reason they are two fields, and it lives in two
places at once, a mail builder and a page template, so only a person with both
in front of them can settle it. `.claude/email-render-test.php` proves the mail
half and can say nothing about the page.

**This cannot be undone.** Use an address you own.

### 2.21 The rejection notice, wording first (3.72.0)

**Read the copy before anybody sends one.** It is the only message this calendar
sends that tells somebody no, it goes to a member of the public with no account,
and it has not been approved. It is in `SFAF_Submissions::send_rejected_notice()`
and the hand-off quotes it in full.

What it deliberately does not do: apologise, invite an appeal it cannot honour,
explain what this calendar is for, or open with thanks. Each of those was
written and taken out again, and each is a reasonable thing to want back.

Once the wording is settled, reject one real test submission with the tick on
and a note filled in, and read what arrives.

### 2.22 The published notice, on a community submission only (3.72.0)

Approve a real community submission with **Email ... that this event is
published** ticked, and confirm it arrives at the submitter and at nobody else,
even where the submitter named several addresses for RSVPs.

Then approve a **staff request** and confirm that tick is not on the screen at
all. A staff requester already has a confirmation saying the team will look at
it and can open caladmin; the notice exists for somebody who has neither.

### 2.23 Who is told a submission arrived (3.72.0)

**This changes who gets an existing email**, so it wants checking on the day it
installs rather than the first time somebody submits.

Open **Settings, Email, Submissions**. It defaults to `websites@sfaf.org`.
Before 3.72.0 that message went to everybody holding Admin on the calendar, so
anybody used to receiving it will stop unless their address is in that box.

Submit one test event through each form and confirm the alert lands where the
setting says and nowhere else. Emptying the box restores the old behaviour.

### 2.24 The "back on" message, wording first (3.73.0)

**Mark has not read this copy and it goes to people outside the calendar team.**
It cannot send without an explicit yes, like every other message in the
confirmation, so nothing is at risk while it waits. It is quoted in full in the
3.73.0 hand-off; this is what it says on an event whose date also moved.

```
Subject:  Back on: <event title>

<Event title> is back on.

<First name>, this event was cancelled and is happening after all.

It has also moved: it was Wednesday, September 16, 2026 and it is now
Thursday, September 17, 2026.

Your registration was kept and still holds, so there is nothing to do if the
new details suit you.

<date, time, place>

Put it back in your calendar   [ Google ]  [ Apple or Outlook ]

See the event page

Cannot make the new date? Cancel your registration so somebody else can take
your place. We will ask you to confirm.
```

On an event put back on its original date the third paragraph is absent and the
last one opens "No longer able to come?" instead. Nothing else changes.

**Then send one.** Cancel a test event with a test address registered, put it
back on, and tick the box. Confirm the message arrives, that the cancel link in
it cancels that registration, and that the calendar buttons carry the date it is
on now rather than the one it was cancelled from.

### 2.25 A real community submission, with the details tick and a chosen picture (3.74.0)

**The form changed in four places at once and only a real submission exercises
them together.** Open the community form at a real series' address.

- **Leave the new tick alone.** The three contact fields are visible; fill them
  in with something different from your own details. Submit, then read the
  pending row and the event page: the public contact must be what you typed, and
  your own address must be nowhere on the page.
- **Submit a second one with the tick ON.** The three fields disappear, and the
  event page must show your name and your email as the contact. **No phone**,
  because the form never asked you for one.
- **Choose a picture from the chooser** rather than uploading. The event should
  arrive already carrying it as its image, which an uploaded file deliberately
  does not do.
- **Read the labels while you are there.** "Enter location manually" and
  "Capacity" are new, and so is the tick's wording.

### 2.26 An upload from the Images screen, on the real server (3.74.0)

**The one thing in this release that writes a file, and the folder rule is the
part that can quietly be wrong.** Upload an image from caladmin > Images.

It must land in **`wp-content/uploads/calendar/`**, not in a dated directory. If
the screen says it went into the general media library, that message is the
check working and something is wrong with the folder filter: say so rather than
uploading more.

Then confirm the same file appears in the picker inside an event, which is the
outcome that matters and the reason the folder rule exists.

### 2.19 Open the notification card on an imported event and an imported occurrence (3.69.0)

**The one thing in the import that could reach real people.** The build proves
the code is right and cannot prove the database is, so this needs a screen.

Open any imported event, then **a generated date of the same event**, which is
the case that needed its own handling because the opt-out is not among the meta
an occurrence inherits. On both, the notification card must show **nobody at
all**, and the creator must be listed as opted out rather than absent. Then
**publish one imported event and register a test address on it**: no alert may
reach anybody, because there is nobody to alert.

If a name appears on either, stop before publishing anything else and say so.
The import's own report would have failed on it, so a name here means the check
and the database disagree.

### 2.18 Delete the import folder from the server (3.69.0)

It is three files that write content and clear events, guarded by
`manage_options` and a confirmation word. Neither guard is a reason to leave it
there after the one time it is needed.

### 2.14 The joining block in a real confirmation and a real reminder (3.62.0)

**Register a real address for an online event with both delivery boxes ticked**
and read both messages in Outlook on Windows, which is the client that renders
with Word's engine.

- The **Joining online** heading, a **Join the event** button, and the full URL
  under it as text. The URL is there so it can be copied and so a client that
  strips styling still shows it.
- **Then clear the meeting link on the event and register again.** The same
  block must appear saying **"A link to join will be sent before the event."**
  That is the fallback, and it fires off the tick rather than off the link.
- **Untick both boxes and register a third time.** Neither message may carry
  anything about joining, and everything else about both must be unchanged.
- **The morning-of reminder needs the next morning**, or an event dated
  tomorrow. Its copy to the notification list carries the link too, on purpose.

### 2.1 Follow a series, end to end

Open an event that **belongs to a series** and press **Follow this series**.
Enter your address and submit. **Confirm the email arrives**, click the link, and
press the button on the page it opens; it must then say you are following. Check
the record is **active** rather than pending. Then use the **Stop these emails**
link and confirm it asks before it acts.

**Then open a one-off event and confirm there is no button at all.** That is the
gate 3.53.0 added, and it is the half nothing in the build can see.

**Nothing will arrive after that**, because the announcement is part 2. The
confirmation email is the only thing following sends today.

### 2.2 The cancel page, which is registration and not following

Register for an event, then use the cancel link in the confirmation or the
morning-of reminder. The page must ask before it acts and say **cancel your
registration** rather than release your place. Then check the registration really
is cancelled.

**On an event with NO capacity set**, the page must NOT say "Places are
limited", and the success message must not claim the place went back to a count.
On an event **with** a capacity, both sentences belong.

**3.56.0 adds the date.** Both the question and the confirmation must name the
**date and time** on their own line. Do this on **an event in a series**, because
that is the case it exists for: three Thursdays share one title, and the page has
to say which Thursday.

### 2.3 The cancellation alert, which is the new email

Same click as 2.2. When the cancellation goes through, **everybody on that
event's notification list should get an email** naming the event, its date and
time, who cancelled, and the count now. Check the count is the number AFTER the
cancellation, not before.

Then **untick "Alert to your notification list when somebody cancels"** on an
event and confirm cancelling sends nothing, while the other four still send.
Check an event created before this release still sends it, since absent means on.

### 2.4 The staff form, end to end

**This blocks other things.** It is at `/?uc_event_request=1`; caladmin's Get a
form link gives the address. From 3.140.1 the link opens the form straight away:
fill it in with your own sfaf.org address in Your work email address, submit. Check it appears in
Pending badged **Staff request**, that opening it shows the read-only panel with
your notes, and that you and the admins each got mail. Then try a non-sfaf.org
address and confirm it is refused. **Use a test event and reject it afterwards.**

### 2.5 The staff form: a saved set, and a question of your own

On the staff form, **pick a saved set, add a question of your own, and submit.**
In Pending, the set's questions must appear FIRST with yours after them, and a
question you typed that is already in the set must appear once. Editing that set
afterwards must not change the event you just submitted.

### 2.6 Submit the community form with a photo

It must land in `uploads/calendar-submissions/` under a **generated** name rather
than the one you sent, the pending row must show the thumbnail, and the event
must NOT be visible until approved.

### 2.7 Rename a `.txt` to `.jpg` and submit it

It must be refused.

### 2.8 One real removal at source

**This blocks other things.** Until a removal has been seen behaving correctly
once, automated fetching stays manual.

**AND AUTOMATED FETCHING IS REPORTED TO BE ON ALREADY**, which is the opposite
of what this item and the Settings panel both say should happen. Either this
test was done and can be deleted, or the safeguard it covers has not been
watched and the switch is ahead of it. **Only Mark can say which**, and until he
does, neither this item nor that copy should be changed.


### 2.9 Watch for the two-hour pre-event summary, unattended

The morning-of reminder is proved; this half has never been seen.

### 2.10 Send every message type and read them in Outlook on Windows

From **Events > Automation**. Are the Add to calendar buttons the same height
with the glyph loaded, and does the changed-event message name the old value as
well as the new?

### 2.11 Teams and cancellation, both untested live

Put somebody in a team on an event they did not create: they must see that
event's registrations and nothing else. Cancel an event with a registration:
deleting must be refused before and allowed after.

### 2.13 What the import gate actually refuses, on the real campaign list (3.58.0)

**The one number nobody in the build can produce.** There is no database here,
so which of the live queue rows the new rules would have excluded can only be
read off a real run. The four rows that prompted the build — SFAF Website
Donations, SFAF Giving Status, Migrated Recurring Donations, SFAF Giving Appeal
June 2026 — all carry past dates and would go on the date rule alone; what has
never been seen is **which campaign types GoFundMe Pro actually returns for this
organization**.

Press **Fetch updates** on Pending and read the report. It now names every
refusal and its reason. Check two things:

- **Nothing that is a real event was refused.** A refusal reading "it is a
  ticketed campaign" would mean the type list is wrong. A refusal reading "its
  date has already passed" on an event that has not happened would mean
  `started_at` on a ticketed campaign is the ticket-sales opening rather than
  the event, which is the one thing the platform's spec does not settle.
- **The count is plausible.** Most GFMP campaigns are expected to be refused.

### 2.12 The fetch box on Pending, against a real scheduled run (3.57.0)

Every state of this box was proved against a stubbed run log, which leaves the
one thing a stub cannot vouch for: that a REAL fetch writes the per-source
breakdown the box reads. Open `/caladmin/pending` after the runner has fired and
confirm the box names each source and says the same thing about that run as the
Automation screen in wp-admin does.

**Then break one source on purpose**, by clearing the Eventbrite token, and
confirm the failure is named at the top of the box rather than left as one line
among several. Put the token back afterwards.

**The staleness line needs an hour of nothing working**, so it is the one state
not worth manufacturing by hand. It is proved in the suite; what a person is
confirming here is that a real log reaches it.

---


### 2.14 A hybrid event registered in both formats, end to end (3.96.0)

Create an event, tick **This is a hybrid event**, give it a venue AND a meeting
link, tick the confirmation delivery, and set **Places in person** to 1 and
**Places online** to 1. Then, from two different addresses:

1. Register choosing **In person**. The confirmation must carry the address and
   **must not carry the meeting link anywhere**, including in the calendar file
   it offers. Open that .ics and read it.
2. Register choosing **Online**. That confirmation must carry the link and say
   "Online Event" where the address would be.
3. Open the form a third time. Both options now read (full) and the form says
   so. Cancel one registration and check that format alone opens again.

**Why it needs a person:** there is no WordPress, no database, no browser and no
mail here, and this is the one path where getting it wrong sends a meeting link
to somebody who said they were coming in person. The gates are unit tested and
sixteen planted faults are caught; what a person is checking is that the message
that actually arrives in an inbox obeys them.

**Also check the morning-of summary and the registration alert.** Both WERE
built for hybrid, and the alert's half was dead until 3.97.3: it names the
registrant's format and counts that format's places, but the person object it
reads never carried a format, so it always fell through to the whole-event
count. The summary was never affected, because it reads the `format` column off
the rows rather than off a person object. Check the alert now says "Online" or
"In person" and that its count matches that format, and that neither message
carries the link.

### 2.15 A hybrid event's meeting link in the calendar file it offers (3.97.2)

3.97.2 widened the calendar file's gate from `is_online()` to
`has_online_format()`, so a HYBRID event's online registrant now gets the link
in the `.ics` attached to their confirmation. Nothing about the token changed,
and that is the half worth checking.

On a hybrid event with a meeting link and the **confirmation** delivery ticked:

1. Register choosing **Online**. Open the `.ics` the confirmation offers. It
   must carry `Join:` in the description and a `CONFERENCE` line, and the
   description must also say the event is in person and online.
2. Register choosing **In person**. That confirmation's `.ics` must carry
   **neither**, and must still carry the address.
3. Take the `?uc_ics=` URL from the ONLINE registrant's mail, strip the `j=`
   parameter, and load it in a private window. It must return the ordinary
   public file with **no link in it at all**.

**Why it needs a person:** there is no mail and no database here, and step 3 is
the one that matters: it is the check that widening WHICH events can carry a
link did not widen WHO is handed one.

### 2.16 The meeting link actually arriving, on all three messages (3.97.3)

3.97.3 fixed the fault where the format never travelled with the registrant, so
no hybrid event ever sent its meeting link. Everything about it is asserted
here and eleven planted faults are caught, but no message has left this machine.

On a hybrid event with a link entered and BOTH delivery ticks on, from two
different addresses:

1. Register **Online**. The confirmation must carry the joining block with the
   link, and must say "Online Event" where the address would be. Open the
   calendar file it offers: it must carry `Join:` and a `CONFERENCE` line.
2. Register **In person**. That confirmation must carry the street address and
   the link **nowhere**, including in its calendar file.
3. **Let the morning-of reminder run** for that event, or trigger it. The online
   registrant's reminder must carry the link; the in-person one must not; and a
   staff member on the notification list must get neither the link nor a cancel
   link, because they hold no place.

**Also read the registration alert** that went out for each. It must name the
format, "Online" or "In person", and its count must be that format's count, not
the whole event's. That sentence was built in 3.96.0 and was dead until now.

**Why it needs a person:** there is no mail here, and the reminder runs from
cron against a real event on a real day. Step 3 is the one nothing else covers:
the reminder's recipient list is a database query, and whether it carries the
format through to the message can only be settled by a message arriving.

### 2.17 Every time in a real email says the zone (3.99.0)

Register for an event, submit the community form, and send a staff request, and
read the mail each produces in a real inbox. Every time reads like "6–7:30 pm
PT". Then move an event that has a registration by an hour, and tell people:
the change email reads "time 6–7 pm PT to 7–8 pm PT". **The event page, the
cards and the calendar file show no zone**, as before.

**Why it needs real conditions:** real mail, sent by the real site, read in a
real client. `.claude/email-zone-test.php` proves every mail call site asks
for the zone and `email-render-test.php` renders the notifications; neither
sends anything.

### 2.30 The first EveryAction fetch, by hand, and one event through to its signup page (3.101.0)

**Before starting:** ideally Val has removed the tracker's duplicates (the 2027
Saturdays under two UUID runs, and the coffee social under two names), or the
queue will hold both copies. Either way, **leave Auto-Import off throughout.**

1. **Settings & Integrations, EveryAction.** Auto-Import events is off. Press
   **Test connection**: it should say Connected.
2. **Pending, Fetch updates.** The report's EveryAction line should say how many
   events were added and how many rows were checked. **If it says the list "may
   be incomplete", stop and tell me**: the tracker's page parameter is not the
   one the build guessed, and nothing past the first hundred rows was read.
3. **The queue.** Open three EveryAction rows. The coffee social should start at
   **10 am in both October and November**. A date in the evening, or one an hour
   out after early November, means the times are converted wrongly. The place
   name should read "Maxfield's House of Caffeine" with the address under it.
   Each program should sit in its own series, named after it. Descriptions are
   mostly empty and marked as needing filling in.
4. **Settings & Integrations again.** Last fetch shows the rows read and the
   number created. Signup links shows "N of M upcoming events have their own
   signup page", and **N should be most of M**. N near zero means the public
   list's markup has changed.
5. **Approve one.** Pick a coffee social date. Give it a category, an organizer,
   a description and a picture, and publish it.
6. **Its page.** The registration button should open **that date's page on
   han.sfaf.org**, not the list and not a different Saturday. Then find an
   event whose button goes to the list instead (one the public list does not show
   yet): the list should open filtered to that event's day.

Report the numbers from steps 2 and 4, the three times from step 3, and where the
two buttons in step 6 went.

**Why it needs real conditions:** the real tracker, the real public list and a
real published event. The build proved each rule against a model hub and a
saved copy of the list, but the tracker rows it used were built from the row
shape as described, because no probe body was ever recorded.
### 2.31 A real daily digest, and a real weekly one (3.102.0)

Set **Daily** on Preferences for an admin and for a contributor who organizes
something, and **Weekly** for a third person. The next morning after 6 am, each
daily subscriber should have one message, "Today: N events". Check:

1. The admin's lists every published event today; the contributor's lists only
   their own and their teams'.
2. Each event shows date, time **with PT**, place and how many have registered.
   **No registrant names anywhere**, in either the HTML or the plain text.
3. **See who has registered** opens that event's registrations in caladmin, for
   both people.
4. Nobody with nothing on today got a digest at all.
5. The Automation screen shows **Digest emails** ran, and **Run now** a second
   time sends nothing more.

On the next **Monday** after 6 am, the weekly subscriber should get "This week:
N events" covering Monday to Sunday.

**Why it needs real conditions:** an unattended run at 6 am, real accounts with
real roles, and a delivered message. The lists, the gate, the ledger and the
message were proved in a model; the real schedule and a real inbox were not.

### 2.32 The day-before count, for an event with registrations (3.102.0)

Pick an event tomorrow with at least two registrations and a notification list
holding its organizer and one typed address. After 6 am today:

1. Both receive "Tomorrow: [title], N registered", with the number and **no
   names**.
2. The organizer's button is **See who has registered** and opens the
   registrations; the typed address's is **See the event page**.
3. An event tomorrow with **nobody** registered sends nothing.
4. On another event, untick **Count of who is coming, to your notification
   list, the day before** on the notification card, save, and check that one
   sends nothing the next day.
5. The card's line reads "Everybody here is told when somebody registers or
   cancels, gets the number registered at 6 am the day before, one copy of the
   morning-of reminder, and the list of who is coming two hours before." and
   the switch count reads "all 6 are on".

**Why it needs real conditions:** an unattended run the day before a real event
with real registrations, and delivered mail to two kinds of recipient.

### 2.33 The morning-of reminder with somebody registered without an email (3.102.0)

On the morning of an event that has one registration without an email and one
with, open the event's **Reminder log** after the reminder has run. The person
with an address shows **Sent**; the person without shows "Registered without
an email" and **Not sent: no email**. Nothing else changed about the reminder.

**Why it needs real conditions:** the reminder runs unattended on the day, and
the log is a real ledger table. It was proved against a model of that table.
### 2.34 The coffee social walk: defaults, Apply a series, Publish (3.103.0)

**After 2.30**, which is what puts the coffee social dates in Pending.

1. **Series & Categories, the coffee social series.** Tick its default category
   and its default organizer. Give it a description if it has none. Save.
2. **Pending.** Tick every pending coffee social date.
3. **Choose the coffee social series in the panel**, leave Categories and
   Organizers blank, and press **Apply**. The flash should say how many it
   changed. Every ticked row should now have the category and organizer, and
   the "Not ready to publish" line should be gone from every one that had only
   those missing.
4. **Tick them again and press Publish.** The count on the button should match
   the rows that no longer say "Not ready to publish". Any row still missing
   something is listed in the box under the flash, with what it needs.
5. **The public calendar.** The published dates are live, under the category,
   with the series description on each event page.

Report the numbers from steps 3 and 4, and any row the box named.

**Why it needs real conditions:** real imported rows in the queue, a real series
and the real public calendar.

### 2.35 The waitlist, end to end (3.106.0; added straight in since 3.110.0)

A test event with **capacity 1** and RSVPs on.

1. Register person **A** with a real address you can read. The button then reads
   **Join the waitlist**.
2. Join as **B** (a real address) and as **C** (ticking "I do not use email",
   with a phone number). B's email says **You are number 1 on the waitlist**,
   and has no calendar file.
3. On the registrations list: counts under the heading, a **Waitlist** card with
   B at 1 and C at 2.
4. Cancel A with the link in A's email. **B is registered at once**: B gets the
   normal confirmation with "You were on the waitlist and a place has opened
   up.", the notification list gets the usual alert, and B's row is Registered.
   No email asks B to confirm anything.
5. Remove B on the list. C has no email: C is registered, and the notification
   list gets one email naming C, with the phone, saying C was added and could
   not be told.
6. Join as **D** and **E**, then raise the capacity by one in the editor: D is
   registered at once with the same confirmation, and E still waits. One place,
   one person.

Report any step whose email, row status or count is not as written.

**Why it needs real conditions:** real mail to real inboxes.

### 2.36 A cancellation with a waitlist (3.106.1)

A test event in a series that has **at least three published dates ahead**,
capacity 1, RSVPs on.

1. Register **A** (a real address), then join the waitlist as **B** and **C**
   (real addresses), both **Waiting**.
2. Cancel the event from the editor and choose **Cancel and email them**. The
   screen says how many people were told, then "N people on the waitlist were
   told too".
3. B and C each get **one** email: "Cancelled:" and the title, "you were on the
   waitlist", the date it was going to be, and **Next dates** with three dates,
   each a link to its event page, the soonest first. No cancel link and no
   donate line. A gets the usual cancellation.
4. Cancel a series date that has nothing published after it, with somebody
   waiting: their email has no Next dates.
5. Spanish: repeat 2 on an event set to Spanish. The email is Spanish, with
   **Próximas fechas**.

Report any message that arrives twice, any waiting person not told, or a date
in Next dates that is cancelled, private, a draft or already past.

**Why it needs real conditions:** real registrations, a real cancellation and
real mail, which cannot be recalled. Use addresses you own.

### 2.37 The first cron run after updating puts the old offers back in the queue (3.110.0; was an offer's link after a cancellation, 3.106.2)

Before updating to 3.110.0, note every registrations list that has a row reading
**Offered** or **Needs a call**. After updating, let one cron run happen (or
press the dashboard's run button). Each of those rows now reads **Waiting** in
the order its person joined, or **Registered** if a place was free, in which
case that person got the confirmation with the waitlist line. No list reads
Offered or Needs a call any more, and a second run changes nothing. If the site
had no such rows, report that, and this item is done.

**Why it needs real conditions:** the live site's own rows and its cron.

### 2.38 Cancelling an event that has only a waitlist (3.106.2)

A test event with **capacity 0**, so everybody goes to the waitlist: put **B**
and **C** (addresses you read) on it. Press **Cancel event**: the card says
"Nobody is registered. 2 people are on the waitlist." and the dialog asks
whether to email them. Choose **Cancel and email them all**. B and C each get
the waitlist's cancellation, and the screen says "2 people on the waitlist
were told."

**Why it needs real conditions:** real mail, which cannot be recalled. Use
addresses you own.

### 2.39 Deleting a series that has only a waitlist (3.106.3)

A test series with two events, one with **capacity 0**, and put **B** and **C**
(addresses you read) on its waitlist, so nobody is registered. On the series, **Remove**, choose
deleting the events, and continue: the screen offers to cancel instead, saying
"Nobody is registered, and 2 people are on a waitlist", with **Cancel these and
email the 2 people**, **Cancel these without telling them** and **Delete them
anyway**. Choose the first: B and C each get one waitlist cancellation, and the
series screen says 2 people on the waitlist were told. On a second test series
with somebody registered, the screen offers no **Delete them anyway**.

**Why it needs real conditions:** real mail, which cannot be recalled. Use
addresses you own.

### 2.40 A waitlist when a limit is taken off (3.107.0; added straight in since 3.110.0)

On a test event with a capacity of 0 and three people on the waitlist (one
registered without an email), empty the Capacity box and save. All three are
registered, in the order they joined: the two with an address each get one
confirmation with "You were on the waitlist and a place has opened up.", and
the notification list gets one alert naming the third as added and not told.
Save again without changing anything: nobody gets a second email.

**Why it needs a person:** real mail to real inboxes, in the order it arrives.

### 2.41 A scheduled event goes live on its own, and not before (3.110.0)

On a test event, tick **Schedule for a later date**, set a time about an hour
ahead and press **Schedule**. The dashboard and the events list say **Goes
live** and that time. Until then the event is on no public surface: the
calendar, the embeds, the event's own address (logged out), the Yoast sitemap,
the RSS feed and site search. After the time, with nobody touching it, it is
live on all of them. Then schedule a second event and clear the tick before the
time: it stays a draft.

**Why it needs real conditions:** WordPress's own cron, unattended, on the live
site's caching.

### 2.42 Email registrants, for real (3.110.0)

On a test event with you registered twice under two addresses, one waiting
address, and one registration without an email: open **Email registrants**,
write a subject and a body with the First name and Event page link chips, and
press **Preview**: it shows your first address's message. Press **Send**: it
asks "Send to 2 people?" once. Both addresses get one message each, greeted by
their own first name, in the standard wrapper, and replying goes to the event's
Reply-To. The line after Send names the registration without an email. Send
again with **Include the waitlist** ticked: the waiting address gets it too.
The log under the section shows both sends. Read one in Outlook on Windows.

**Why it needs real conditions:** real mail, which cannot be recalled. Use
addresses you own.

### 2.43 The registration agreement, end to end (3.110.0)

On a test event with the agreement on and capacity 1: register **A** through
the dialog. A's row in the registrations list shows, under Details, **Agreed**
and the date and time. Join the waitlist as **B**: the same dialog appears
first. On an event with RSVPs off, and on an imported event, the agreement
section is not offered and no dialog appears whatever was ticked before. Set an
event to Spanish: the dialog's heading, tick and buttons are in Spanish and the
agreement is as typed.

**Why it needs real conditions:** real registrations on the live site.
### 2.44 Who loses which events when editors stop having all of them (3.110.1)

**Before updating**, list every calendar editor and the events each works on.
**After**, for each one, check their **My events** holds those events. Where it
does not, give them the event through **Team and access**, on the event or on
its series' default, and note which. Until then they can still see the event
under All events, read-only, and open its public page.

**Why it needs real conditions:** the live calendar's people and events, and
somebody who knows who works on what.

### 2.45 An editor on a notification list but not on the event's team (3.110.1)

On a test event, put an editor who is on no team on the notification list, not
under Team and access. Register somebody: the editor's alert has **Open this
event**, the public page, and not **See who has registered**. Two hours before
the event, the pre-event summary gives them the public page too. Add them under
Team and access: the next alert links to the registrations.

**Why it needs real conditions:** real mail, and a summary that fires on its
own schedule.

### 2.46 Email registrants with the team and the organizer's copy, in real inboxes (3.110.2)

On a test event you created, with two registrations at addresses you read and a
team under Team and access holding a third address you read, write a subject,
a message with one bold word and one link, tick **Include event team** and
Send. Each address gets one message: the subject as the heading, the message's
paragraphs with the bold and the link, the event's details, then **See the
event page** as a button. You, as the organizer, get one copy, and the line
after Send says "Sent to 2 participants, 1 team member, and a copy to" your
name. Register yourself for the event and send again: you get one message, not
two. Read one in Outlook on Windows and one in Gmail on a phone.

**Why it needs real conditions:** real mail, which cannot be recalled. Use
addresses you own.

### 2.47 Apply a series' default team to its upcoming events (3.110.2)

In a test series, give one upcoming event a team of its own under Team and
access. On the series, set a **Default team and access** to a different team,
tick **Apply to all upcoming events in this series** and save. The notice
counts the events it added to. The event that had its own team now has both;
an event that followed the series has the default and was not counted; a past
event is unchanged.

**Why it needs real conditions:** a real series with real dates either side of
today.

### 2.48 The email to websites@ for an uploaded picture (3.110.3)

Upload a picture on an event (1.239) and save. websites@sfaf.org gets one
message: the event's title, who uploaded it and when, Open the event in caladmin,
and the picture shown and attached. Save the event again: nothing more arrives.
Choose the same picture on another event and save: nothing arrives.

**Why it needs real conditions:** real mail.

### 2.49 Approve a real submission that carries a picture (3.110.3)

When a community or staff submission arrives with a picture, press **Approve**:
the dialog asks Where does the picture go, with the event's series chosen. Keep
it, approve, and check the picture is under that series on **Images**, is the
event's picture on the calendar, and is gone from Submitted. Next time choose
Other images.

**Why it needs real conditions:** a real submission with a real file.

### 2.50 WP Media Folder after a move (3.110.3)

Move a picture between series pictures and Other images (1.240), then look for it
in the WordPress media library's own folders. A move does not change which WP
Media Folder folder holds it; say whether it should be filed somewhere else.

**Why it needs real conditions:** WP Media Folder is not on the build machine.

### 2.51 A rejected submission's pictures go when its event does (3.110.4)

Reject a submission that came with a picture (and, if one exists, extra
pictures). On **Images**, under Submitted, the pictures are still there and name
the event. When WordPress empties its trash (30 days after the rejection unless
the site sets otherwise), they must be gone from Submitted and from
`wp-content/uploads/calendar-submissions/`. A rejection from before 3.110.4
carries no mark, so its pictures stay; say how many of those there are.

**Why it needs real conditions:** a real rejection and the trash emptying on its
own schedule.

### 2.52 The keepalive renews a sign-in that is about to end (3.110.5; activity from 3.112.0)

Sign in **without** Remember me and leave **Edit event** open in a tab, with the
computer awake, for more than 36 hours (a sign-in lasts two days; it is renewed
when under twelve hours are left). **From 3.112.0 it renews only after a click
or a keystroke in the last thirty minutes** (set aside in 3.113.0, which renews
whenever the tab is open; the click does no harm), so at about 37 hours click somewhere
on the page and leave it open for fifteen minutes. Then, after the 48th hour,
change something and **Save changes**: it must save with no sign-in. Repeat once **with** Remember me if there is time.
If a security plugin keeps a sign-in log, look at whether the renewal shows as a
new sign-in, and say so.

**Why it needs real conditions:** two days of an open tab, and the site's own
plugins watching cookies.
### 2.53 A review team's editor gets the "new submission" email (3.111.0)

When a real submission arrives for an organizer with a Review team, the
team's editors get the email as well as the addresses on Settings, each their
own copy, and the editors' "Or go straight to this submission" link opens their
row in Pending rather than the editor. A submission with no organizer reaches
the Settings addresses alone.

**Why it needs real conditions:** a real submission and real mail.

### 2.54 A PDF goes when the last event using it does (3.111.0)

Trash a one-off event with an attachment, and one date of a repeating event
whose dates share one. When WordPress empties its trash, the one-off's PDF is
gone from `calendar-files/` and the shared one is still there.

**Why it needs real conditions:** the trash emptying on its own schedule.

### 2.55 Closing a day that has events on it (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

Make a test event of your own on a date, then add a closure covering that date
in **Closures**. You must get one email naming the event, the date and the
closure, with Keep and Cancel. Open **Keep** signed out: it must ask you to sign
in and then show the page, with nothing changed until you press Keep there.
Press it: the event leaves **Pending > On closed days**. Do it again with a
second event and **Cancel**: the cancel dialog must open, with the registrants
question. Save the closure again: no second email.

**Why it needs real conditions:** real mail, and a real sign-in.

### 2.56 The seven-day reminder for an undecided closed day (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

Leave one event on a closure undecided. Seven days before the date, its
organizer must get one reminder, and only one, from the "Events on closed days"
task.

**Why it needs real conditions:** the scheduled task running on its own.

### 2.57 A multi-day event imported (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

When Eventbrite or GFMP next brings in a ticketed event that runs over more than
one day, it must arrive with **Multi-day event** ticked and the End date set. A
GFMP donation campaign with an end date must not.

**Why it needs real conditions:** a real multi-day listing at source.

### 2.58 An untouched tab signs out (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

Sign in without Remember me, open **Edit event**, type a few words, and do not
touch the page or the keyboard for more than two days. Then press **Save
changes**: it must go to sign in, and after signing in the words must be
offered back.

**Why it needs real conditions:** two days of an open tab.

### 2.59 The morning-of reminder for a multi-day event (3.112.0) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

Register for a multi-day event. The morning-of reminder must arrive on the
first day only, and it, the confirmation and the day-before reminder must all
show the range.

**Why it needs real conditions:** the reminder jobs running on their own.

### 2.60 The Asana tasks arrive (3.112.1, in 3.113.0)

Send a staff request, a community submission and an editor picture upload;
wait for an orphan alert (remove a user who created an event) or a scheduled
task failure. Each must make exactly one task in the Asana project, with the
same subject and body the admins got, and the picture attached on its task.
The admins and websites@ must still get theirs. Replying to the request's
admin email must still go to the person who asked.

**Why it needs real conditions:** real mail into a real Asana project.

### 2.61 A cancel reaches the embed at once (3.112.1) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

With sfaf.org's calendar open, cancel an event in caladmin and reload sfaf.org
a minute later: the event must show Cancelled (or be gone, if taken off the
calendar). Put it back on: it must show as on again a minute later. Before
3.112.1 both waited up to ten minutes.

**Why it needs real conditions:** the live embed and its cache.

### 2.62 A multi-day event on the /events feed (3.112.1) [SET ASIDE in 3.113.0 with 3.112.x: test when it returns]

With the feed's key, fetch `/wp-json/sfaf-calendar/v1/events` and find a
multi-day event: `date` is its first day, `last_date` its last, `days` every
day between, `multi_day` true. A one-day event: `multi_day` false and
`last_date` the same as `date`.

**Why it needs real conditions:** the feed is dormant and needs its key.
### 2.63 Events with no organizer: upcoming only (3.113.2)

After the daily check has run on 3.113.2 (Automation shows when), the email to
calendar admins, if one is sent, lists only events today or later; nothing that
has already happened. If the earlier list had only past events in it, the next
run sends the all-clear, "Every upcoming event has an organizer", once.

**Why it needs real conditions:** the daily job, on real events whose
organizers have left.

### 2.64 An import deleted for good is not fetched again (3.113.2)

With Auto-Import still off, dismiss one EveryAction event in Pending, then open
Rejected and dismissed and Delete permanently. Press Fetch updates: the event
does not come back, and the report counts it as untouched rather than new. Then
check a rejected submission that was itself an import, after WordPress empties
the trash (30 days): the next fetch does not bring it back either.

**Why it needs real conditions:** a real fetch from the tracker, and the trash
emptying on its own.

### 2.65 The requester's two emails for a request that wanted RSVPs (3.113.2)

For a request sent with Yes (1.296), approved, with at least one registration:
the requester gets the count at 6 am the day before and the list two hours
before, and no email per registration or cancellation.

**Why it needs real conditions:** a real event, real registrations and the
scheduled runner.
### 2.67 The EveryAction fetch log after a real fetch (3.113.7)

After the next fetch (Fetch updates on Pending, with Auto-Import off as 2.30
says), open Settings & Integrations > EveryAction. The Last fetch line counts
rows read, created and updated, then the quiet ones: unchanged, not imported,
dismissed or in the trash here, deleted here for good, listed twice. Open "Rows
in the last fetch": one line per tracker row. Check three things against the
tracker: a row's Start_Time as received matches the tracker exactly, the time
read beside it is the right Pacific time (the clock change in early November is
the one to look at), and the 2027 Saturdays held twice under two UUID runs show
as two separate rows (two UUIDs are not "listed twice"; only the same UUID
twice is).

**Why it needs a person:** a real tracker, read with the real credentials.

### 2.68 Each program's EveryAction events go to the right signup page (3.113.8)

After a fetch, open the event page of an imported EveryAction event from a
program other than the 50-Plus coffee social and the community meal (a HAN
event). Press its signup button: it opens that event's own form when its
tracker row has a Public_URL, or the list on han.sfaf.org at its day when another
row of its program has one. If it opens 50plus.sfaf.org, its program's rows have
no Public_URL in the tracker: tell me, and say whether Val can fill it in or
which Series_ID values are HAN's.

**Why it needs a person:** the real tracker's rows, which have never been seen
here.

### 2.66 Every email to a Spanish registration on an English event (3.113.6)

Register on an English event that is a few days off with the toggle on Español.
Over the following days, check each message that person gets is in Spanish: the
confirmation at once, the morning-of reminder on the day, and, if the event is
changed or cancelled, that notice. Press the cancel link in the reminder: the
page is in Spanish. A message sent with Email registrants to that event stays in
English, as typed. A second person on the same event with English picked gets
everything in English. The new form words and refusals are listed in
`EMAILS.md` with the rest for the Spanish review (3.).

**Why it needs a person:** real mail, sent by the scheduled reminder on the
morning of a real event.

### 2.69 Eventbrite's full description after a real fetch (3.114.0)

After the next Eventbrite fetch, open "The roadmap to zero: Virtual event" in
caladmin and on its event page. The description is the full one from Eventbrite
(the Overview, the moderator and the speakers), with its bold, italics, line
breaks and links, and "What's next in HIV, and how we get there" appears once,
not twice. Then, as an administrator, change one word of another Eventbrite
event's description in the WordPress editor, run Fetch again, and the word stays.
The fetch report should not say that any full description could not be read.

**Why it needs a person:** Eventbrite's real API, and whether its structured
content answers this account's token the way its documentation says.

### 2.70 A real Mailchimp sign-up (3.124.0)

**Set up, in Mailchimp** (Aging Services' account, by someone who can log in to
it): Profile (the account icon, top right) > Extras > API keys > Create A Key,
name it "SFAF Calendar", and copy it; it is shown once. It ends in a dash and
the data centre, such as -us21. The audience the sign-ups go to must already
exist (Audience > All contacts); nothing here creates one. Any tags the team
wants are created in Mailchimp or typed on the editor.

**Set up, on the site:** WP admin > Events > Settings > Mailchimp > Add a
connection. Name "Aging Services", paste the key, Test connection: it says
Connected with the number of audiences and tags. Choose the Default audience,
tick the Aging Services organizer(s), optionally a tag for every sign-up, Save.
The key column then says only "Saved, ending" and four characters.

**Then:**

1. Open Edit event on an Aging Services event that takes RSVPs here: the
   Newsletter sign-up card is there with "Show Aging Services newsletter sign-up
   on the RSVP form" ticked. Add a tag, Save.
2. On its public page, the RSVP form has a second box, "Sign me up for Aging
   Services email updates", unticked. Register with an address you control that
   is not in the audience, both boxes ticked, a first and last name.
3. Within a few minutes the address is in the audience in Mailchimp, subscribed,
   with the first and last name and the tags: the connection's, the series' if
   it has any, and the one added in step 1. Not the event's name.
4. Register again on another Aging Services event with the same address and a
   different first name: in Mailchimp only the new tags are added, and the name
   is unchanged.
5. In Mailchimp, unsubscribe that address. Register once more with the box
   ticked: it stays unsubscribed, with no new tags.
6. On an event whose organizer has no connection, the form has only the SFAF box.
7. Settings > Mailchimp: "Sign-ups that did not go through" says None, and the
   connection's row counts what was sent.

Delete the test registrations and the test contact afterwards.

**Why it needs a person:** a real Mailchimp account and its API key, real
scheduled events firing on the site, and Mailchimp's own record of a contact;
the build has a fake of Mailchimp's API, not the service.

### 2.71 LiteSpeed Cache drops the embed and the event page (3.127.0)

On sfaf.org/calendar, note one published event as the block shows it, and open
its own page on resources.sfaf.org. Load both twice so LiteSpeed has them
(the response header `X-LiteSpeed-Cache: hit` on the second load, in the
browser's Network tab).

1. Change the event's time in Edit event and save. Reload sfaf.org/calendar and
   the event page: the new time shows at once, not days later.
2. Cancel the event (stay on the calendar): both show it Cancelled at once.
   Reinstate it: both show it back at once.
3. Add a closed day in Pending > On closed days: the calendar shows it at once.
4. LiteSpeed Cache > Toolbox > Purge, or its debug log if it is on: no "Purge
   All" was logged by the saves above.
5. After the next scheduled EveryAction import, a published event it changed
   shows the change on sfaf.org/calendar at once.

**Why it needs a person:** the real LiteSpeed Cache on resources.sfaf.org; the
build only has a stand-in that records what it is told.

### 2.72 A real text, from Text registrants (3.130.0)

**Set up, in Twilio** (Console > Messaging > Services > the service whose SID
is in Settings): under **Integration**, choose "Send a webhook" and paste the
panel's **Incoming message address** as the Request URL, method **HTTP POST**.
Under **Opt-Out Management**, leave STOP, START and HELP on, and set the HELP
reply to something like "SFAF event updates. For help, email
events@sfaf.org. Reply STOP to opt out." The service needs its sending number
in its Sender Pool, and that number's A2P 10DLC registration (or toll-free
verification) approved, or carriers drop the texts.

**Then:** register for a test event with your own mobile number, choosing
Text. On its RSVP list open **Text registrants**: you are in the list under the
message, ticked, with your number and Text. Type a line without a full stop at
the end; the line under the list says "Sending to 1 person: 1 by text." Send:
your phone gets
"Update from SFAF about [event]: [your line]. For questions, please email
[Replies go to]. Reply STOP to opt out." within a minute, and the log under
the box says Sent by text to 1. Register a second time with Español chosen:
that one comes in Spanish.

**Why it needs a person:** a real phone, a real Twilio number and carriers;
the checks recorded the request and never sent it.

### 2.76 Choosing who gets an email or a text (3.131.0)

On an event with a few real registrations (your own addresses), one of them
waitlisted, and a question with options: open its RSVP list, then **Email
registrants**. Everyone registered is ticked in the list under the message;
the waitlisted one shows only once Include the waitlist is ticked. Type part
of a name, an address and a phone number in Search: the list narrows and the
count under it does not change. Clear all: Send is greyed out. Pick an answer
in **By answer**: only the people who gave it are ticked. Send with two
ticked: only those two get it, and the log under it lists them under **Who**.
Send another to everyone, then pick the first send in **Didn't get**: only the
people who did not get it are ticked. Do the same in Text registrants with
two numbers that chose Text or WhatsApp.

**Why it needs a person:** real mail and texts arriving, and the real
registrations and answers; the checks rendered the lists with invented ones.

### 2.73 The morning-of reminder by text (3.130.0)

Register for an event taking place tomorrow, choosing Text, with your own
number. On the morning, at the reminder time, the email and the text arrive
together: "SFAF: Reminder: [event] is today at [time], at [place]. Event
details: [link] Can't make it? Cancel here: [link] Reply STOP to opt out."
("SFAF:" first from 3.134.0; it read "Reminder from SFAF:" before.)
Tap the cancel link: it opens the same cancel page as the confirmation
email's link, for your registration (do not confirm unless you mean to). The
next scheduled run sends nothing more. (Cancel line from 3.131.0.)

**Why it needs a person:** the real scheduled job on the site on the event's
day, and a real phone.

### 2.74 Replies, HELP and STOP (3.130.0)

From the phone in 2.72, reply "What time do doors open?": one answer, "SFAF:
Thanks, your message has been passed to the event organizer. Reply STOP to
opt out." (Mark's words from 3.144.0; "SFAF:" and the STOP line from
3.134.0), and a second question the same day gets nothing. Reply
HELP: Twilio's HELP reply set in 2.72. Reply STOP: Twilio confirms; on the RSVP
list's Text registrants you now show "Nothing: this number sent STOP", and a
Send does not reach you. Reply START: you are listed as Text again.

**Why it needs a person:** Twilio posting a real reply to the site, signed
with the real Auth Token; the checks signed requests themselves.

### 2.75 A real WhatsApp message, once Meta approves the templates (3.130.0)

**Set up, in Twilio:** Messaging > Senders > WhatsApp senders: register the
WhatsApp number against SFAF's Meta Business account, and set its webhook for
incoming messages to the panel's **Incoming message address**, HTTP POST.
Messaging > Content Template Builder: create **sfaf_event_reminder** and
**sfaf_event_update**, each in English and Spanish, category Utility, with the
words and the {{1}} to {{4}} in the order of Mark's instruction, and from
3.131.0 the reminder's {{5}}, the cancel link (`PROJECT.md`
3), and submit each for WhatsApp approval. Once all four are approved, paste
their four Content SIDs (HX...) and the WhatsApp number into Settings >
Twilio. The note above the template boxes says WhatsApp is on.

**Then:** register with your own WhatsApp number choosing WhatsApp. Text
registrants lists you as WhatsApp; Send a line: it arrives on WhatsApp in the
template's words. Reply with a question: Mark's line comes back. Reply PARAR:
"No recibirá más mensajes de SFAF sobre eventos..." comes back in the language
you registered in, and Text registrants shows you stopped. Then the morning-of
reminder for an event the next day, as 2.73.

**Before the templates are approved**, a registration that chose WhatsApp
shows "Email only: WhatsApp isn't active yet" in Text registrants, with the
line above the list saying how many.

**Why it needs a person:** Meta's approval of the templates and a real
WhatsApp account; nothing in the build can send one.

### 2.77 The confirmation by text (3.134.0)

Register for an event with your own phone, choosing **Text**, in English: the
confirmation email arrives and so does a text, "SFAF: You're registered for
[event] on [weekday, date] at [time], [place]. Details: [link] Can't make it?
Cancel here: [link] Reply STOP to opt out." Both links open: the event page,
and the cancel page for your registration. Register again for another event in
**Español**: "SFAF: Está registrado para ... Responda STOP para cancelar."
Register once with "I do not use email" ticked and Text chosen: the text
still comes. Fill a test event's places, join its waitlist choosing Text (no
text yet), then confirm yourself from its RSVP list: the text comes then.
Send a line with Text registrants: it starts "SFAF: Update about [event]:" and
ends "Reply STOP to opt out." once.

**Why it needs a person:** a real phone and Twilio's real Messaging Service;
the check recorded what would be sent.

### 2.78 The WhatsApp confirmation, once Meta approves its two templates (3.134.0)

In Twilio's Content Template Builder, create **sfaf_event_confirmation** in
English and Spanish (Utility), with Mark's words and {{1}} to {{6}}: the event,
the date with its weekday, the start time, the place, the event page and the
cancel link. Submit both. Until both Content SIDs are in **Settings > Twilio**,
the line above their boxes says "WhatsApp confirmations stay off until both
are filled in, with WhatsApp on." and nobody gets one, while the reminder and
Text registrants still go by WhatsApp. Paste both: the line says "WhatsApp
confirmations are on." Register with your own WhatsApp number choosing
WhatsApp: the confirmation arrives on WhatsApp with your own cancel link in
the last blank.

**Why it needs a person:** Meta's approval and a real WhatsApp account.

### 2.79 A long Text registrants message, by text and by WhatsApp (3.135.0)

With your own number registered twice, once choosing Text and once (another
number) WhatsApp, send a Text registrants message of about 500 characters.
By text it arrives as one message on the phone, in about the number of pieces
the count said (Twilio's log shows the segments); by WhatsApp it arrives whole
in the update template, not cut and not refused by Meta.

**Why it needs a person:** real carriers join the pieces, and Meta decides
whether a long variable is accepted.

### 2.80 The change email for a new meeting link (3.140.0)

On a test online event with the link set to go with the confirmation, register an address you can read. Change the meeting link, save, choose Save and email them. The email has "Meeting link: Changed" with the new link under Joining online, and not the old one. Set the link to go with the reminder only, change it again and send: the email says "The new link will be sent with your reminder." and carries no link.

**Why it needs a person:** real mail through Postmark, and a mail client drawing the joining block.

### 2.81 What schema 19 found and changed (3.141.0)

After installing 3.141.0, open the option `sfaf_creator_migration` (Tools or a
database view) and send Mark's chat its numbers: `recorded`, `by_account`,
`without_account`, and the four lists with their counts: `author_not_maker`
(imports, requests and submissions whose author was the person who fetched or
saved them), `replyto_creator` (Replies go to held the creator's own address
and now follows them), `replyto_viewer` (it held the fetcher's or saver's
address and was cleared) and `replyto_kept` (any other address, left alone).
Open two events from `replyto_viewer` and two from `replyto_kept`: say whether
each kept address looks chosen or looks like it came from whoever was on the
screen.

**Why it needs a person:** the live database; nothing here can read it.

### 2.82 The no-picture email, from a real publish (3.141.0)

Publish an event in no series with no picture: every calendar admin gets
"Published with no picture: ..." naming it, who added it and a link that opens
it, and Asana gets one task. Publish three dates of a series with no picture in
one go (Publish N drafts): one email naming the series and "3 dates published".
Publish another date of it later: nothing. Publish a draft into a series that
has a picture: nothing. Save a draft with no picture: nothing.

**Why it needs a person:** real mail, the Asana project, and the real queue.

### 2.83 The sidebar's announcement ends with its day (3.142.0)

Put an announcement on today only. Tomorrow, open a sidebar embed on sfaf.org:
the bar is gone, at the latest ten minutes after the first visit of the day.

**Why it needs a person:** a real day turning over, and the embed's cache.

### 2.84 A reply to Text registrants reaches the person who sent it (3.144.0)

Send a Text registrants message to a test registration with your own phone,
signed in as yourself. Reply to it from the phone three times within a minute.
**From 3.144.1:** within a minute of the first reply, **one** email arrives at
your own address, from Postmark: "Reply from [name]: [event]", with the name
from the registration, the phone number, that message and Open the RSVP page.
About five minutes after the first reply, a **second** email: "2 more replies
from [name]: [event]", with the other two in order. Note how long each took;
the second goes on the first visit to the site after five minutes, so on a
quiet evening it may be later. That button opens the RSVP page with Replies
open, and the thread is there under the person's name. The phone got "SFAF:
Thanks, your message has been passed to the event organizer. Reply STOP to opt
out." once. Reply again an hour later: an email at once, and no second
automatic answer that day. (Mark, 2026-11-22, on 3.144.0: one reply, the
automatic answer at once and the email about six minutes later.)

**Why it needs a person:** a real phone, Twilio's webhook and real mail.

### 2.85 A reply to a confirmation or a reminder reaches Replies go to (3.144.0)

Register a test phone for an event whose Replies go to is an address you can
read, choosing Text. Reply to the confirmation text: the email goes to that
address, not to anybody's own. Do the same with WhatsApp once Meta has
approved the templates.

**Why it needs a person:** a real registration, Twilio and real mail.

### 2.86 Answering from the RSVP page, by text and by WhatsApp (3.144.0)

On the RSVP page's Replies, answer the text thread from 2.84: the phone gets
"SFAF: [your answer] Reply STOP to opt out.", and the thread shows it under
your name. Reply from the phone: the email comes to whoever answered. With
WhatsApp on and approved, reply to a WhatsApp message and answer within 24
hours: it arrives as typed. Answer the same thread more than 24 hours after
the person's last WhatsApp message: it arrives as the approved update
("Update about [event]: [your answer] For questions, please email ..."), and
the box said so before sending. Note anything Twilio refuses: the page shows
Twilio's reason.

**Why it needs a person:** real phones, WhatsApp's 24-hour window and Meta's
approved template.

### 2.87 STOP, START and HELP stay out of Replies (3.144.0)

From a test phone that replied in 2.84, send HELP, then STOP, then START, by
text and by WhatsApp. None of them shows in Replies or brings an email. While
the number is stopped, its thread on the RSVP page has no box and says it sent
STOP.

**Why it needs a person:** Twilio's own handling of the keywords on a text.

### 2.88 Team admins are emailed about their team's events (3.146.0)

Make a person team admin of a team, and give a real event that team under
Team and access. Signed in as somebody else on the team, change the event's
time, then its title, then its location, cancel it, delete it, and restore it.
The team admin gets an email for each, saying who made it and what it was
before and after ("Time changed from 6 pm to 7 pm by ..."), with a link that
opens the event. Make one change as the team admin: no email to them. Change
the time on all upcoming dates of a repeating event: one email listing them.
From 3.148.0 each email ends "You're getting this because you get change
notifications for" the team's name; ticked on two teams that both have the
event, it names both.

**Why it needs a person:** the build has no WordPress, so the hooks a real save
fires were run by hand in the test; real saves and real mail.

### 2.89 Deleted calendar events stay 60 days, everything else 30 (3.146.0)

Delete a test event and trash a test page on the same day. After 31 days the
page is gone from WordPress's trash and the event is still under Deleted.
After 61 days the event is gone too.

**Why it needs a person:** WordPress's daily job over real weeks.

### 2.90 Schema 21 on install, and a big event's report (3.148.0)

After installing 3.148.0, open any event's RSVP page: it loads, and Add
attendee works (schema 21 adds the walk_in column; if it did not run, the save
fails with "Something went wrong"). Then, on the largest real event with
check-ins, make the report: say how long it took and how many pages it ran to.

**Why it needs a person:** the real database's upgrade and a real event's
size.

### 2.91 The attendance reminder, the morning after a real event (3.152.0)

Leave one real event with No RSVP and no attendance entered, and one with
registrations nobody checked in. After 9 am the next morning, check the inbox
of whoever is on its "Who gets these emails" list (or its creator, if that
list is empty) and of a Change notifications person on its team: one email
each, listing both events if they share them, each "Record attendance" link
opening the right place (the RSVP page's check-in, or Edit event's box). Enter
attendance for one of them. Three days later, at 9 am, only the other should
get "Still needed:", saying it is the last reminder; after that, nothing. Read
Scheduled tasks for "Attendance reminders" each morning.

**Why it needs a person:** a real overnight wait, real inboxes through
Postmark, and the site's real cron.

### 2.92 Message counts start on install (3.153.0)

After installing 3.153.0, open Analytics on This month: "Emails are counted
from" names the install day, and Emails sent is 0 or close to it. The next
morning, after the reminders have gone, Emails sent has grown by what went
out and the event lists under it name the events. Texts and WhatsApp messages
are counted from the first one ever sent (3.144.0), so This month's Texts sent
should match what was sent this month. Read Scheduled tasks and the database
version (22).

**Why it needs a person:** real mail through Postmark and real texts through
Twilio, over a real day.

## 3. Blocked on other people

Nothing here can move until somebody outside the build answers.

| Who | What is needed | Status |
|---|---|---|
| **Aaron** | DNS records for `calendar.sfaf.org` so `events@calendar.sfaf.org` can send | Asked. From stays `websites@sfaf.org` meanwhile. It is a setting, so nothing needs deploying when the mailbox exists. |
| **Val** | Remove the tracker's duplicates: **the 2027 Saturdays under two runs of UUIDs**, and **the coffee social under two names** ("50-Plus Saturday AM Coffee Social" and "Saturday AM Coffee Social") | Before Auto-Import goes on. The import copies what the tracker holds and de-duplicates nothing. `PROJECT.md` 3. |
| **A Spanish-speaking reviewer**, chosen by Mark | Read `EMAILS.md`: every registrant message in English and Spanish side by side, in formal usted, including **Event cancelled, waitlist** (3.106.1), **Offer link, event off** and the three form labels under Additional information (3.106.2); from 3.112.0 also "Qué incluye" for What's included and the date range "del 21 al 23 de mayo de 2027"; from 3.124.0 also the RSVP form's email line, "Sigamos en contacto" and its two sign-up boxes; from 3.130.0 also the RSVP form's consent line for texts and every text in `SFAF_Texts::words()`; from 3.132.0 also the RSVP form's WhatsApp consent line "Envíenme avisos de este evento por WhatsApp. ...", its error "Escriba un número de teléfono para recibir avisos por texto o WhatsApp.", and the text reminder's "¿No puede asistir? Cancele aquí: [link]" (in `SFAF_Texts::words()`, not in `EMAILS.md`); from 3.144.0 also the automatic answer to a reply, "Gracias, su mensaje se ha enviado al organizador del evento." Corrections go into the Email Templates screen or `class-sfaf-messages.php`, never into `EMAILS.md` | Not asked. The Spanish was written without a native reader. |
| **Meta, through Twilio** | Approve the two WhatsApp templates, `sfaf_event_reminder` and `sfaf_event_update`, each in English and Spanish, category Utility | Mark is submitting them. WhatsApp stays off until all four Content SIDs are in Settings > Twilio (2.75). |
| **Salesforce admin** | Pardot connected app: client ID and secret, Business Unit ID, service user, OAuth flow | Asked. Campaign IDs store; nothing talks to Pardot. |

---

*Delete an item when it has been done. Add one in the group that matches what it
needs from a person, not the release it came from. Keep the count at the top of
this file in step.*
