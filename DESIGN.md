---
version: 1.0
name: SFAF Calendar
description: "San Francisco AIDS Foundation calendar plugin. Two surfaces: a public events calendar rendered into sfaf.org and embedded on partner pages, and /caladmin, a standalone front-end portal where staff manage events. The system is restrained by mandate: one accent, one primary action per view, minimal rules and boxes, and a fixed brand palette that is not open to reinterpretation. Montserrat carries every heading and all portal chrome; Merriweather carries body prose on public surfaces only. Type, weight and space do the work that borders and color are not allowed to do."
authority: SFAFbrandguide2026v3.0.pdf
colors:
  yellow: "#FFD900"
  orange: "#F7921E"
  red: "#F04937"
  burgundy: "#A30C33"
  pink: "#F1668C"
  purple: "#8D54A2"
  green: "#8CC745"
  teal: "#16BECF"
  light-gray: "#D1D3D4"
  dark-gray: "#373433"
  teal-text-on-light: "#0E7680"
  ink-public: "#1A1D21"
  ink-portal: "#373433"
  muted-portal: "#6B6764"
  secondary-public: "#6B7280"
  canvas-portal: "#F5F6F7"
  sidebar: "#373433"
  sidebar-text: "#D1D3D4"
fonts:
  heading: "Montserrat"
  body: "Merriweather"
---

# DESIGN.md, SFAF Calendar

## What this document is

The visual authority for this repository. It is transcribed from
**SFAFbrandguide2026v3.0.pdf** and from decisions settled and measured across
releases 3.1.0 to 3.20.0.

**The brand guide and this file are the only authority for color and
typography.** No skill, plugin or reference `DESIGN.md` may substitute a
palette, a font pairing or a color of its own. Design tooling is for layout,
spacing, density and restraint. If a tool proposes a different palette or a
different type pairing, the brand guide wins and the proposal is discarded
without discussion. **The one exception is Analytics**, drawn in the report
style of `SFAF-Report-Style-Guide.md` (section 6), and nothing else.

Every ratio below was measured, not estimated: sRGB linearised, luminance
`0.2126R + 0.7152G + 0.0722B`, contrast `(L1 + 0.05) / (L2 + 0.05)`. Translucent
fills are pre-flattened to a hex before measuring, because a fill over an
unknown backdrop cannot be contrast-checked.

---

## 1. Color

### The approved palette, and nothing else

| Name | Hex | Role |
|---|---|---|
| Yellow | `#FFD900` | Highlights and notices. Never a button (3.141.0) |
| Orange | `#F7921E` | Category only |
| Red | `#F04937` | Category, and destructive state |
| Burgundy | `#A30C33` | Category only |
| Pink | `#F1668C` | Category only |
| Purple | `#8D54A2` | Category only |
| Green | `#8CC745` | Category, success state; its ink `#46661F` is the public forms' main action (3.141.0) |
| Teal | `#16BECF` | The single structural accent |
| Light Gray | `#D1D3D4` | Hairlines and text on dark surfaces (the secondary button's face until 3.137.0) |
| Dark Gray | `#373433` | Body text, and the portal sidebar |

Nothing outside this list is a brand color. Neutrals derived for surfaces
(`#F5F6F7` portal canvas, `#E2E5EA` hairline, `#6B6764` portal muted) are
tooling, not palette, and may not be presented as brand colors.

### Teal is one color with three different correct answers

This is the rule that has been got wrong most often, because the arithmetic
inverts depending on the surface underneath.

| Pairing | Ratio | Verdict |
|---|---|---|
| Brand teal `#16BECF` on white | **2.26:1** | **BANNED for text** |
| White on brand teal `#16BECF` | **2.26:1** | **BANNED. Never use it.** |
| Guide's darkened teal `#0E818C` on white | 4.63:1 | Passes, barely |
| `#0E818C` on the card band `#E8F9FA` | **4.27:1** | **FAILS** |
| `#0E818C` on the page band `#DFF0F3` | **3.94:1** | **FAILS** |
| Ours `#0E7680` on white | 5.35:1 | Correct |
| `#0E7680` on the page background `#F5F6F7` | 4.95:1 | Correct |
| `#0E7680` on the card band `#E8F9FA` | 4.94:1 | Correct |
| `#0E7680` on the page band `#DFF0F3` | 4.56:1 | Correct |
| `#0E7680` on the dark sidebar `#373433` | **2.30:1** | **BANNED there** |
| Brand teal `#16BECF` on the dark sidebar | 5.47:1 | **Correct there** |

Read as three rules:

1. **Brand teal never carries text on a light surface, and never has text on
   it.** The guide permits darker variations (p.18); it does not permit white
   on the brand value.
2. **`#0E7680` exists because `#0E818C` is not enough.** The guide's own
   darkened teal clears 4.5:1 on plain white and then fails the moment it lands
   on a tinted heading band, which is exactly where teal text lives in this
   product. `#0E7680` is the darkening that survives all four light surfaces.
3. **On the dark sidebar the logic inverts.** `#0E7680` collapses to 2.30:1
   there and is banned; brand teal at full value is the correct choice at
   5.47:1. A rule that is right on white is not automatically right on
   `#373433`, and vice versa.

### The main action is green. Yellow is a highlight, never a button (3.141.0)

**MARK'S DECISION, 3.141.0.** Every main action, the button that creates, saves,
publishes, adds, submits or approves, is green in caladmin, WP admin and the two
public forms. Yellow stays for what is not a button: the sidebar's Pending count,
the pager's current page, the restore bar's "Restore what you were typing?" and
other highlights and notices.

| Where | Face | Hover | White words |
|---|---|---|---|
| caladmin and WP admin | `#15803D`, the Publish green | `#12652F` | 5.02:1, 7.17:1 |
| the two public forms | `#46661F`, the Green family's ink | `#37511A` | 6.60:1, 8.92:1 |

**TWO VALUES, ONE TOKEN.** `portal.css` declares `--p-main` and `--p-main-hover`:
the palette's ink at `:root`, caladmin's green on `.uc-portal`, and the palette's
again on `.uc-request-page`. **The public forms are documents of their own whose
body is `uc-portal uc-request-page`**, so a rule on `.uc-portal` alone reaches
them; that is why the third declaration exists, and why system colour still
never reaches a public page. WP admin's `.button-primary` inside our wrap is
`#15803D` in `admin.css`.

**CHECKED, NOT ASSERTED.** `control-standard-audit.php` check 8 resolves every
`var()` to its value and fails any button selector (`.uc-btn*`, `.button*`, a
toggle, `button`, the form-link pill, a submit) with a yellow face or edge, and
fails `.uc-btn-primary` unless it resolves to `#15803D` in caladmin and `#46661F`
on the forms. Every yellow button in 3.140.1 was yellow through a token, never a
literal, which is what the resolving is for. `release-31410-live.php` reads every
caladmin screen, both forms and WP admin's Closures in Chrome and fails a
yellow button by its computed colour.

**The rest of this section is the yellow rule it replaces**, kept so the
reversal is visible. Where it says yellow for a button, read green.

Yellow means "this is the thing to act on". It appears once on a form, once in
the sidebar (the pending queue), and nowhere decorative.

- Dark Gray `#373433` on Yellow: **8.92:1**. This is the only text color on
  yellow.
- White on Yellow: **1.38:1**. Never.

#### The one exception: the event editor's button row (3.97.0, 3.98.0)

**On that row GREEN marks the main action and YELLOW the in-between one, and
that is Mark's decision.** It is written down here because it inverts the rule
above, and a later pass reading only the rule would "correct" it back.

**THERE ARE THREE ROWS, AND ONE RULE COVERS THEM.**

```
a draft         Delete          Save draft       Publish
                red text link   YELLOW           GREEN, largest
                #c0392b         #FFD900          #15803D
                white 5.44:1    dark gray 8.92:1 white 5.02:1

an existing     Delete          Cancel event     Save changes      (3.113.3)
event           red text link   outlined         GREEN, largest
                #c0392b on      #6B6764 edge     #15803D
                white 5.44:1    (3.113.4),       white 5.02:1
                (3.113.5)       5.60:1 on the
                                white bar,
                                dark ink

a submission    Reject          Save changes     Approve           (3.113.2)
waiting for     red             plain secondary  GREEN, largest
review          #c0392b         face, no colour  #15803D
                white 5.44:1                     white 5.02:1
```

On a submission waiting for review Approve is what puts the event in front of
people, so it takes the green and the size and Save changes goes plain; there is
no Cancel event or Delete until it is approved. Above 600px the caption beside
the row shrinks so Approve stays on the line.

**GREEN AND LARGEST MARK WHATEVER PUTS THE EVENT IN FRONT OF PEOPLE.** On a
draft that is Publish. On an existing event there IS no Publish, so it is Save
changes, which was yellow until 3.98.0 and left that row with a red Delete, a
red Cancel event and its only safe button the quietest thing on screen.

**YELLOW MARKS THE IN-BETWEEN ACTION**, the one somebody presses while they are
still working, over and over. It appears only on the draft row, beside the green
that is not it. Green for the thing that goes out and yellow for the thing you
press on the way there reads as a traffic sequence rather than as two competing
primaries.

**ONE SOLID BUTTON ON AN EXISTING EVENT'S BAR (3.113.3), Mark's brief.** Delete
is a red text link (`.uc-link-danger`) at the far left, ahead of the note,
whose auto margin sets it apart; below 600px it takes the last line. Cancel
event is `.uc-btn` with no face and dark ink, transparent at rest and on
hover. **Its edge is `--p-muted` #6B6764, not the control edge (3.113.4)**: on
the grey bar `--p-border-strong` measured 3.07:1 and, Mark reported, did not
read as a button; #6B6764 was 5.18:1 there, and is 5.60:1 on the white bar of
3.113.5. Hover still turns it teal. Both open their dialogs, which carry the red. What follows
is the 3.98.0 reasoning for two reds, kept so the reversal is visible.

**CANCEL EVENT WAS RED, NOT AMBER (3.98.0), until 3.113.3.** It takes the event off the public
calendar and mails everybody who registered, which is Delete's neighbourhood of
consequence rather than "careful". The two reds are told apart by their labels;
since 3.112.1 both open a dialog, so neither carries a chevron.

**THE MAIN ACTION CARRIES "MAIN" BY SIZE, NOT BY HUE.** It is the largest
control in its row, which is what the yellow used to be saying on its own.

**Caladmin is where this is allowed at all.** The system colours on that row are
states rather than brand, for the reason the block above gives: what a visitor
sees on the public calendar is the palette's business, and caladmin is a set of
controls for one person doing a job. **Nothing on the public side changes**, and
yellow stays the single primary action there.

**A contributor's draft row (3.135.0)** ends in Submit for Review where it would
end in Publish, so it takes Publish's green and size; Save draft keeps the
in-between yellow.

**SAVE DRAFT IS GREEN FROM 3.141.0**, Mark's call: there is no in-between yellow
any more. Publish and Submit for Review keep the size that says which green is
the main one; Save draft is `.uc-btn-primary` at the ordinary size.

#### The yellow audit (3.135.0), Mark's call on each

Superseded for buttons by 3.141.0: every yellow named here as a screen's main
action is green now. The secondaries it made stay R.

- **A dialog's confirming button takes its trigger's colour.** Publish, Approve
  and Save and email them confirm in green `.uc-btn-go`; Reject in red. Mail
  that goes with a cancellation is red `.uc-btn-danger` on both steps: Cancel and
  email them, and the series' Cancel these and email the N people. Reassign and
  remove is red. Put it back on and tell them stays yellow.
- **One yellow per screen; the rest are the secondary**, R from 3.137.0 (the
  control standard, below). Secondary since 3.135.0: the Save on every Venues
  and Users row, Preferences' password Save, the RSVP list's Export CSV, Save
  settings and Save attendance, Organizers' row Save, FAQ sets' Create set and
  Save set, Add event's Fill these in and Restore, the form links' Done, and the
  request form's Fill these in. In WP admin the plain `.button`: Save Twilio
  settings, Mailchimp's Save connection, and Automation's Run now and Send it.
- **Yellow again in 3.137.0, as the screen's main action, Mark's call**: the
  Events list's Publish N drafts and Set team on N events, and Organizers' Add
  organizer. Put it back on and tell them has been yellow throughout.
### Announcements: Dark Gray words on Yellow's tint (3.143.1, 3.143.2)

**MARK'S BRIEF, 3.143.1, replacing 3.142.0's dark gray bar with yellow
words.** The fill is Yellow's own tint `#FFFAE0` and the words Dark Gray
`#373433`, Yellow's approved stops (`sfaf_category_shades()`, measured by
`palette-audit.php`). The words measure **11.76:1** on the fill and
**11.52:1** on the hover and open fill `#FFF8D1`, Yellow's media stop.

**MARK'S BRIEF, 3.143.2, replacing 3.143.1's edge of Yellow's ink `#705F00`.**
No side edges: a 1px line along the top and the bottom only, each a
horizontal gradient from Light Gray `#D1D3D4` at the ends to Dark Gray
`#373433` in the middle. The lines are two background images over the fill,
not borders, so the 3px corners stay rounded and the ends fade into them.
The hover and open state set `background-color` only: the `background`
shorthand would take the lines away. The words are 500, medium, not 700. It is a
highlight, not a button colour: where the bar opens a card it is a `<button>`,
and its face is still the tint. The list banner, the sidebar's bar, the phone
strip and the day panel's bar are the same bar and wear the same colours.

**The cell's bar sits 3px in from each side of the cell** (3.143.2), 2px into
its 5px padding, with 3px sides and a 4px gap after the icon, so "Pride week"
is one line in sfaf.org's 700px block.

**An icon drawn for the dark bar may vanish on the tint.** Icons are shown as
uploaded; a yellow or white one needs replacing (`TESTING.md` 1.363).

| Where | Size | Height |
|---|---|---|
| month grid cell, under the day's number, 3px in from each side | 11px/500, a 14px icon | about 20px |
| list banner, above the first event on or after its day | 13px/500, an 18px icon, the dates right | 32px, the list's width |
| sidebar, today's only, above the rows | 12px/500, a 16px icon, the dates under | 28px |
| phone-width cell (560px container, 640px viewport) | a strip: the tint between the two lines, no words | 6px |
| the day panel under a phone-width grid | as the list banner | 32px |

The icon sits left of the title and carries no `alt`: the title beside it says
what it is. **Not the closure treatment**: no hatch, no word Closed, and the day
keeps its own state. The card is white with the preview's edge and shadow, the
picture 16:9, the title 15/700, the dates 13 in the secondary grey, the
description 14 in Merriweather, and Learn more in the preview's teal pill.

### Teal is the single structural accent

One accent, used for structure: focus rings, the active indicator, heading
bands, the accent edge on a card. A second structural accent is not available.
Category color is a separate system and is not an accent.

### Text on a category color uses the darkest stop of that same family

Each category color carries a three-stop ramp: a tint for chips, a media tone
for placeholder tiles, and an ink for text on both.

| Family | Base | Tint | Ink | Ink on tint |
|---|---|---|---|---|
| Yellow | `#FFD900` | `#FFFAE0` | `#705F00` | 6.01:1 |
| Orange | `#F7921E` | `#FEF2E4` | `#8A4C05` | 6.11:1 |
| Red | `#F04937` | `#FDE9E7` | `#AD1C0D` | 6.10:1 |
| Burgundy | `#A30C33` | `#F4E2E7` | `#A30C33` | 6.35:1 |
| Pink | `#F1668C` | `#FDEDF1` | `#B3103D` | 6.07:1 |
| Purple | `#8D54A2` | `#F1EAF4` | `#7F3A98` | 6.02:1 |
| Teal | `#16BECF` | `#E3F7F9` | `#0C666F` | 6.02:1 |
| Green | `#8CC745` | `#F1F8E9` | `#46661F` | 6.08:1 |
| Light Gray | `#D1D3D4` | `#F9FAFA` | `#373433` | 11.80:1 |
| Dark Gray | `#373433` | `#E7E7E7` | `#373433` | 9.98:1 |

**Never black, never gray**, and the two have different reasons:

- Near-black `#1A1D21` on the teal tint measures 15.25:1, so it passes contrast
  and is still wrong. A chip in ten families with black text on all ten is ten
  colored boxes saying one thing. The family stop is what keeps the chip
  legible AND identifiably that category.
- Muted gray `#6B7280` on the same tint measures **4.36:1** and fails outright.

Red and Pink are large-text only where used as text. Burgundy's ink is its own
base value, which is already dark enough.

### What stays open on a closed day is the green family's ink (3.105.0)

A closure's still-open line, "Strut Pharmacy open 10 am–2 pm", is set in
`#46661F`, the Green family's ink from the ramp above, as the token
`--uc-open-ink` in `calendar.css`. **Never the brand green as text.**

| Pairing | Ratio | Verdict |
|---|---|---|
| `#46661F` on white, the panel every closure puts its text on | **6.60:1** | Correct |
| `#46661F` on the green tint `#F1F8E9` | 6.08:1 | Correct |
| Brand green `#8CC745` on white | **2.02:1** | **BANNED as text** |

Green because the palette gives it "success state" and the line is the good
news on a red day; the words carry the fact and the colour agrees. The line
never sits on the hatch: in the cell, the day panel and the card it is on the
closure's solid white panel, which is what it is measured against.
`closure-live.php` reads the rendered colour of every line in Chrome and
measures it against the nearest opaque background.

**The Volunteer button is the same green family (3.106.0)**: white on
`--uc-green-ink` `#46661F` (6.60:1), and on hover or focus the ink on
`--uc-green-tint` `#F1F8E9` (6.08:1) with an ink border. It is Register's size
and shape (height, radius, padding and type measured equal in Chrome), and
green rather than yellow because yellow is the one primary action per view,
which on the event page is Register. `--uc-green-ink` is the one declaration of
`#46661F` in `calendar.css`; `--uc-open-ink` refers to it.

**Publish and Approve in caladmin's pending queue are the same ink (3.138.0)**:
`.uc-link-ok` is `--p-ok-ink` `#46661F` in `portal.css`, 6.60:1 on the queue's
white card, measured in Chrome by `release-31380-live.php`. They were the
brand green, 2.02:1. Still links: no fill, no border, underlined on hover.

**The closed-day warning under a date field is the Red family's ink**, `#AD1C0D`,
the closure's own colour: 7.12:1 on white, 6.58:1 on caladmin's `#F5F6F7`, and
6.10:1 on the tint `#FDE9E7` that the pending row's "Closed: Thanksgiving" flag
sits on. **Not caladmin's system amber**, because `portal.css` also dresses the
two public forms, where only palette colours are allowed.

### Every error in caladmin is one look (3.144.1)

**MARK'S DECISION, 3.144.1.** An error message anywhere in caladmin is a box in
the Red family's tint `#FDE9E7` (`--p-error-tint`) with a 1px brand red
`#F04937` edge (`--p-danger`) and Dark Gray words `#373433` (`--p-text`).

| Pairing | Ratio | Floor |
|---|---|---|
| `#373433` words on `#FDE9E7` | **10.57:1** | 4.5:1, text |
| `#F04937` edge on `#FDE9E7` | 3.15:1 | 3:1, a shape |
| `#F04937` edge on white | 3.68:1 | 3:1, a shape |

It covers every class that says something failed or was refused:
`.uc-flash-error` (the banner after a save, including the event save's and the
failure keys in `SFAF_Portal::FLASH_ERRORS`, which drew as the green flash
until 3.144.1), `.uc-action-error` (the editor's save error), `.uc-notice-error`,
`.uc-login-error`, `.uc-field-error` and `.uc-hint-error` under a field (6px
10px, 6px radius), the fetch report's `.uc-fetch-fail` row and the pending
screen's `.uc-lastrun-alarm`. One rule in `portal.css`, scoped
`.uc-portal:not(.uc-request-page)`, so **the two public forms keep their own
field errors**. An empty error box is `display: none`.

**Warnings and notices stay yellow and amber**: "Restore what you were
typing?" and the other `.uc-flash-attention` banners, `.uc-flash-warn`,
`.uc-hint-warn`. A red box means it did not happen; yellow means look before
going on. A status word in a table (`.uc-cron-failed`) and a cancelled event are
neither, and keep their own red text.

### New replies: a red count (3.144.1)

**MARK'S DECISION, 3.144.1.** Replies by text or WhatsApp that a person has not
seen are counted in a red badge: on the sidebar's Events, and beside the RSVP
count of each event in the Events list (My events and All events), linked to
the event's Replies. The count is per person and only over the events they may
edit.

| Pairing | Ratio | Floor |
|---|---|---|
| White figures on the Red family's ink `#AD1C0D` | **7.12:1** | 4.5:1, text |
| Brand red `#F04937` under white figures | 3.68:1 | **FAILS**, not used |
| The `#AD1C0D` badge against the sidebar `#373433` | 1.73:1 | none: the figures carry it |

The badge is the Pending badge's shape (22px minimum, 1px 7px, 99px radius,
12px/700), `.uc-reply-badge`, with `--p-error-ink` behind white. **Pending
stays yellow**: it is a queue to work through; red is somebody waiting for an
answer.

**Under Replies, a reply new to the viewer** is highlighted in Yellow's tint
`#FFFAE0` with a 1px Yellow `#FFD900` edge, 8px 10px, 8px radius, and the word
**New** before its name in Yellow's ink `#705F00` (6.01:1), so the colour is
never the only carrier. The meta line stays `--p-muted`, 5.34:1 on the tint.
Replies opens by itself when one is new.

### Contrast floors

4.5:1 wherever there is text. 3:1 for anything that is only a shape: an icon
without a label, an indicator bar, a control boundary. State which floor
applies when reporting a measurement, because reporting an icon against 4.5:1
produces a false failure.

---

## 2. Typography

### The faces

- **Montserrat** for every heading, and for all `/caladmin` chrome. The portal
  is a tool; it is Montserrat throughout.
- **Merriweather** for body prose on public surfaces only. It is not used in
  the portal.

**The one place inside `/caladmin` that is Merriweather, and why it is not an
exception.** The rich text editor's own frame, from 3.54.0. TinyMCE draws into
an iframe with its own document, and what that document holds is not portal
chrome: it is a draft of body prose that will render on the public event page in
exactly this face. Showing somebody a sans-serif draft of something a visitor
reads in a serif is the version of this rule that gets broken, not the version
where the preview matches. The chrome around the frame stays Montserrat, and
`public/css/editor-content.css` is the only thing that styles inside it.

Fallbacks are stated, never assumed: `-apple-system, BlinkMacSystemFont,
'Segoe UI', Roboto, Helvetica, Arial, sans-serif` for Montserrat and
`Georgia, 'Times New Roman', serif` for Merriweather.

### The stylesheet loads them itself

**Neither face was loaded at all until 3.17.0**, because a comment asserted the
host theme already provided them and nobody checked. Every heading on every
public surface had been rendering in the fallback for the entire life of the
brand pass.

The rule that follows: **this plugin loads its own webfonts and never assumes
the host does.** `calendar.css` imports both faces; the portal head loads
Montserrat only, because Merriweather has no role in the chrome; the editor
frame asks for its own face in its own stylesheet, so that carve-out costs the
portal document nothing. A comment claiming
something is provided elsewhere is not evidence that it is.

### The scale, and every step is visibly different

| Step | Size | Weight | Treatment |
|---|---|---|---|
| Page title | 24px | 800 | `h1`, tight tracking |
| Section | 20px | 700 | section head |
| Card heading | 14px | 600 | UPPERCASE, `0.06em` tracked, on the tinted band |
| Subhead | 16px | 600 | 22px of space above |
| Field label | 13px | 600 | |
| Body | 14px | 400 | |
| Helper | 12px | 400 | muted |

**The card heading is deliberately smaller than the subhead.** Size is not what
makes it dominant: uppercase, letter-spacing and the colored band across the
card are. Nothing may sit between two steps. If a new element needs a size that
is not on this ladder, it is the wrong element, not a missing step.

A heading at the top of a card **is** that card's heading and takes the band
automatically. It is not a class somebody has to remember to add, because for
sixteen of thirty-nine cards they did not. Both kinds of card carry that rule
now: `.uc-card` since 3.17.0 and `.uc-bento-card` since 3.41.0, which had only
escaped the same fate because every one of its headings happened to carry
`.uc-bento-title`.

**THE TREATMENT IS THE HEADING'S OWN WORDS AND NOTHING INSIDE IT (3.105.0).**
`text-transform` and `letter-spacing` inherit, so a help panel that opens
inside a card title rendered a paragraph in tracked capitals: the help under
"Is this part of a series?" and on the team card. The fix is at the treatment,
not the panel: a zero-specificity rule beside the heading rules in `portal.css`
gives case and spacing back to help, hints, labels, controls and sentences
inside any card heading. **Capitals outside a heading are six named treatments
and nothing else**: the word Closed, the weekday and month on a date badge, the
word Cancelled, the access level in caladmin's sidebar, the filter bar's group
label, and the section headings of the organizers and groups panel.
`caps-sweep-live.php` reads every caladmin screen, the public calendar and both
public forms in Chrome, hidden help panels included, and fails on anything else.

**The ladder is checked, not asserted.** `php .claude/type-scale-sweep.php`
reports every rule in `portal.css` that sets a size and a weight that is not one
of the seven steps; the count is zero and a build that raises it fails. Run it
with `--self-test` first, which plants eleven cases and proves it can reject
them. Chrome is exempt BY SELECTOR and every exemption carries its reason, so
widening the ladder is a decision somebody writes down.

**The first version of it could not see a half pixel, which is the one value the
ladder exists to forbid.** It matched `(\d+)px`, and the digits in `13.5px` are
not followed by `px`, so every fractional rule was skipped rather than judged,
and its self-test passed because every case in it was a whole number. Six real
rules were hiding behind that: `.uc-field-error` and `.uc-reassign-form label`
at 12.5px/600, `.uc-cancel-state` at 13.5px/700, `.uc-cancel-visibility legend`
at 12.5px/700, and two now exempt by name. So the cancel card was carrying two
of them, the reassign form one and every field error one, which is what "the
scale was applied to headings and not to what sits under them" looks like away
from the card that got reported.

**The scale was applied to headings and not to what sits under them, which is
why the complaint came back.** Twelve rules were between two steps. The one that
was reported was the Classification card reading heavier than every other card
in the editor: its heading is the same `.uc-bento-title` as all of them, but the
card is almost entirely checkbox labels, and `.uc-check` was 14px/500. Half a
step above body, and inside `.uc-check-grid` it was shrunk to 13px with the 500
left, which is the FIELD LABEL's own size. A card with thirty of those reads as
a wall no matter what its heading does. A checkbox label is a choice, so it is
body: 14px/400.

---

## 3. Dates and times, AP style

Per the guide. **One formatter, `sfaf_ap_date()` / `sfaf_ap_datetime()` /
`sfaf_ap_time()` / `sfaf_ap_time_range()` / `sfaf_ap_date_range()`. Never format
a date at the call site.**

- **No ordinals.** "August 4", never "August 4th".
- **Lowercase `am` and `pm`, set off by one space.** "6 pm", not "6PM" or
  "6 p.m."
- **`:00` is dropped.** "6 pm", not "6:00 pm".
- **Ranges use an en dash** (U+2013), not a hyphen and not an em dash.
- **The first meridiem is omitted when the range shares it.** "6–7:30 pm". When
  it does not, both are said: "11 am–1 pm".
- **Date ranges say the month once** when both ends share it: "1–31 Aug".

Times stored as raw meta (`18:00-19:30`) must never reach a screen. That
shipped in the pending queue and was fixed in 3.18.0.

**The rule is checked, not asserted.** `php .claude/date-callsite-sweep.php`
tokenises every PHP file and prints every human-facing date format outside the
formatter; the count is zero and a build that raises it fails the check. The
rule was set in 3.17.0 and fifteen call sites were still in place seven builds
later, two of them added after it, which is the whole argument for a checker
over a paragraph. Run it with `--self-test` first: it plants nine cases and
proves it can reject them.

**A missing style is why a call site writes its own format**, so add the style
rather than the format. `short_year` and `month_year` exist for that reason.

**Machine formats are not this rule's business.** `Y-m-d` keys, `Y-m` slugs, the
ICS stamp, `H:i` meta and the `w` weekday numbers the recurrence engine compares
are storage and protocol. Putting them through a localised formatter breaks
them, and the sweep classifies them apart on purpose.

**Two traps, both of which have shipped as wrong days rather than wrong
formats.** PHP's `date()` reads the SERVER clock, and WordPress runs it in UTC,
so an evening event or an evening registration renders as tomorrow: always
`date_i18n()`, which is what the formatter uses. And `strtotime( '2026-08-04' )`
is midnight UTC, which a site-timezone formatter renders as the 3rd anywhere
west of Greenwich: hand `sfaf_ap_date()` the stored date STRING, which it
anchors at midday for exactly this reason, rather than a timestamp made from it.

**Two engines, one wording.** `SFAF_Recurrence::pattern_label()` has a mirror in
`public/js/portal.js`, so a copy change is two files and
`.claude/recurrence-crosscheck.php` is what proves they still agree.

---

## 4. Layout and restraint

> "Less is more, employ minimal use of boxes, rules, and other graphic
> embellishments that compartmentalize text and clutter up layouts."
>
> SFAF brand guide 2026 v3.0

Contrast is made with **weight and size**, not with rules and color. That is the
governing instruction, and the four faults below are the specific ways this
project keeps breaking it. They are named because each one has shipped.

### No explanatory paragraph under a control

Helper text tells somebody **what to do** or **what will happen to them**. If a
sentence justifies a design decision, it does not ship.

- Ships: "Open the team once it exists to add people to it."
- Ships: "Taking somebody out of a team stops their notifications for every
  event naming it."
- Does not ship: any sentence explaining why the screen is arranged as it is.

Apply the test to every sentence, not to the paragraph. This was applied in
3.15.0 and again in 3.19.0 and 3.20.0, and each time the offending sentence had
survived several passes because the paragraph around it was useful.

### No boxes inside boxes

A card inside a card inside a bordered list is three borders saying one thing.
If content needs separating inside a card, use space, then a hairline, then a
tint, in that order. Reach for a border last and usually not at all.

### White has to mean something, or it means nothing

A row of controls on a white page, each of them a white box with a thin
outline, tells a visitor nothing about which is which. That was the public
filter bar until 3.61.0: a search field, a dropdown, category chips and group
pills, four different kinds of control and one appearance between them.

The fix is not more outlines. **Put a tint under the group and let white become
a statement:**

- **white fill and a boundary** — you type in this, or it opens
- **no fill and a boundary** — you press this

That is the tint step of the escalation above, used at the level of a whole
control group rather than inside one card, and it does more work than any
amount of bordering because it makes white *informative* instead of default.

Two things follow from it and are worth keeping:

- **Differentiate by shape and mark before colour.** A pick-one row is
  round-cornered and its chosen item fills; a pick-any row is square-cornered
  and its chosen items get ticks. Those read at a glance, survive a
  colour-blind viewer and do not spend a hue. Contrast made of weight and
  shape is what the brand guide asks for; colour is the last instrument, not
  the first.
- **An affordance belongs in the markup, not in a background.** A chevron or a
  magnifier drawn as `background-image` is deleted by any host rule that says
  `background:` anything, which is how WordPress's select arrow was lost in
  3.18.0. Drawn as an element, and placed on the wrapper rather than on the
  control, no rule about `select` or `input` can reach it at all.

### The control standard (3.64.0)

The rule above was settled on the public filter bar and then applied to one
surface. `/caladmin` kept the first half of it and not the second: a text field
was white with a boundary, and so was a secondary button, so **the two were the
same object with a different font-weight**. It was reported three times, on
three screens, and fixed twice by restyling the screen it was reported on.

**Fixing instances is what makes the next instance.** The defect is not "this
button looks wrong"; it is that one kind of control had several definitions and
the one that reached the screen was decided by which wrapper the control
happened to sit in. A text field's appearance was declared in **fourteen**
places, nine of which handed it the decorative hairline instead of a boundary.

**One definition per kind, and the kinds are these.**

| Kind | Fill | Boundary | Says |
|---|---|---|---|
| Text input, select, textarea | white | `--p-border-strong` | you type in this |
| Select | white, plus a chevron **and an end cap** | `--p-border-strong` | it opens a list |
| Secondary button, "R" | white, ink `#0E7680` | `#0E7680`; hover fills `#E8F9FA` | you press this |
| Primary button | Green (3.141.0): `#15803D` in caladmin and WP admin, `#46661F` on the public forms, white ink | its face | this is THE action. One per view |
| Destructive button | `#c0392b`, white ink | its own | behind a disclosure |
| Destructive outline | white, ink `#c0392b` | `#c0392b`; hover fills `#FEF2F2` | removes or deletes from a row or form |
| Quiet action | none | none | a verb in a row of verbs |
| Segmented option group | white, chosen fills `#0E7680` | one `#0E7680` boundary, seams inside the same (3.144.2) | pick one of these |
| Option card | white | `--p-border-strong` | pick one, with its consequence under it |
| Disclosure | inherits | none, or a ring on a card head | this opens |

**THE SECONDARY BUTTON IS "R" (3.137.0), MARK'S DECISION**, the look of Set
team on the Events list: white, a 1px `#0E7680` edge, `#0E7680` semibold ink,
8px corners, and `#E8F9FA` (`--uc-band`) under the pointer. It replaces the
Light Gray face of 3.64.0 to 3.136.0, which answered "a white box with a grey
edge is a text field". R answers it with colour instead of a fill: a field's
edge is the grey `--p-border-strong` and its ink Dark Gray, a button's edge and
words are teal. **A teal outline always means secondary**, but for the segmented option group, whose teal boundary and seams (3.144.2, Mark's decision) hold options that pick a value, one of them always filled: the solid teal
utility button (Fetch updates, Refresh from source) became R in the same
release. Measured, in `.claude/control-standard-audit.php`:

| Pairing | Ratio |
|---|---|
| `#0E7680` ink on white | 5.35:1 |
| `#0E7680` ink on the hover `#E8F9FA` | 4.94:1 |
| `#0E7680` edge against a white card | 5.35:1 |
| `#0E7680` edge against the page `#F5F6F7` | 4.95:1 |

**The edge is the boundary**, past WCAG 1.4.11's 3:1 on either surface.

**Its relatives, all in R's shape** (3.137.0):

- **The destructive outline**, `.uc-btn-danger-outline` (WP admin
  `.uc-button-danger-outline`): white, `#c0392b` edge and ink, 5.44:1, the
  pale `#FEF2F2` on hover, 4.96:1. Remove this question, Delete them anyway,
  Reset to default, Clear the log, a closure's Remove. WP admin's row "x" is
  red ink alone.
- **The quiet button**, `.uc-btn-quiet`: white, `#6B6764` edge and ink,
  5.60:1, the band on hover with Dark Gray ink. Media's Move to Other images and
  Remove.
- **Check in** is R; **Checked in** is solid `#0E7680` with white ink, 5.35:1.
- **Discard** on the restore bar is the quiet red text link.
- WP admin's plain `.button` inside our wrap is R too.

**It must not read as disabled.** A disabled control here is a pale fill with
muted ink, `#F3F4F6` with `#6B7280`; R keeps a white face with a coloured edge
and full-strength teal words.

**One hover for an outlined button, the band**, in caladmin, WP admin and the
two public forms. The public site's outlined `.uc-actionbtn-secondary`, on the
cards, the sidebar and the event page, keeps its bright-teal hover: Mark dropped
one hover everywhere from 3.137.0, because the rule is in the embed's stylesheet
and the embed and every public file had to stay 3.136.0's.

**An option group is not a row of buttons.** Pressing a segment picks a value;
it does not do a thing. So a pick-one group wears **one** boundary with seams
inside it and its chosen item fills, and a choice with a consequence written
under it is an **option card** with the white "you are working in this" fill,
never the button face. The moment either takes a button surface, the screen has
stopped saying which things do something.

**A disclosure has one mark, and the plain glyph is the default.** The ring is
for a `<summary>` that IS a card's head band, where the band is a surface and
the ring is a control on it. Everywhere else the chevron inherits its colour
from the line it sits in, so no disclosure needs a rule about its own marker.

**And the affordance rule above has a boundary of its own.** `/caladmin` has no
host page: `portal.css` is the only stylesheet on it, and the one rule that
could delete a `background-image` affordance is the `background` shorthand,
which the baseline bans and the audit checks. So the select's chevron and end
cap are background layers there, and elements on the public calendar, and that
difference is a decision rather than a drift. The idea is the same one either
way: a chevron says it opens, and an end cap makes the right-hand end a part of
the control rather than more of the field.

### No diagnostic or developer output on a manager's screen

Raw ids, stored meta, timezone strings that never differ, serialized values,
counts nobody can act on. `/caladmin` is used by staff running programmes, not
by developers. A number on that screen must be one the reader can do something
about, and it must be scoped to what they can act on: an unscoped count is
always the one that went round the query layer straight to `$wpdb`.

### Something must lead

Nothing at the same visual weight as everything else. Every screen has a
primary thing, and the type scale, the single yellow action and the one accent
are the instruments for saying which. Five columns giving a title, a badge, a
timezone, an address and two verbs equal weight is a table with no answer in
it.

**When the instruments are already spent, use position and space** (3.42.1). The
event editor's Save and Publish were a right-aligned pair under a hairline,
between the last card and the cancel card, wearing the same border as every
divider on the page. The obvious fix is more colour, and it was not available:
Publish already carries the one yellow, and tinting the row it sits on would put
two signals in one place competing to be the answer. So the row became a BAND
with its own surface, set clear of the cards on both sides, with the largest
buttons on the page. Surface, separation and size are the fourth instrument and
they cost nothing from the palette.

**And emphasis given everywhere is emphasis spent.** Only the event editor's row
gets this. Every other screen's actions sit in a small form where they are
already the obvious next thing, and a band on all of them would make the band
mean nothing.

**A destructive control is reached deliberately, not scrolled into** (3.42.1).
Cancelling an event was a card in the same rhythm as the cards above it, so
somebody scrolling past Save landed in radio buttons and a red button. It is a
closed disclosure now, and the red only appears once it is open, on the control
that does the thing: a closed disclosure that shouts is the same problem in a
smaller box.

> **A STATE IS NOT AN ACTION, and the two want opposite treatments.** The same
> renderer shows a cancelled event's status and its Reinstate control, and that
> is NOT hidden. Nobody needs protecting from it, it is the most important fact
> on the screen, and it is what somebody came to press. Hiding a status behind a
> disclosure is how somebody edits a cancelled event without noticing it is
> cancelled.

### No color a reader cannot decode

> "Too many colors create a kaleidoscope effect. A neutral base with one or two
> accents is the rule."
>
> SFAF brand guide 2026 v3.0

**If nothing on the page says what a hue means, the hue is decoration wearing
the clothes of information.** A reader who can see that two things are colored
differently, and cannot find out why, has been given a key with no legend. That
is worse than no color, because it invites the belief that something has been
communicated.

**The test: can a visitor learn what this color means without leaving the
screen?** If yes, it is carrying information and it must clear 3:1 as a non-text
graphic. If no, it is decoration and it should be neutral.

**The closure hatch (3.60.0) passes that test rather than being exempt from
it.** A closed day's ground is the Pink family's tint `#FDEDF1`, flat, with the
brand Pink `#F1668C` striped over it at 5%, `#FCE6EC` at its darkest (3.151.1,
Mark's decision: the Red tint under brand Red at 14% read as too strong). The
word CLOSED stays the Red family's ink `#AD1C0D` on the label's white panel,
and that box is unchanged. **Every word drawn on the ground clears 4.5:1 at the
darkest stripe**, measured in Chrome by `release-31511-live.php`: a title
`#1A1D21` 14.26:1, a cancelled title `#6B6764` 4.72:1, Cancelled `#AD1C0D`
6.01:1. The time's usual `#6B7280` is 4.27:1 on the flat tint alone, so on a
closed day the time and an out-of-month day's number are Dark Gray `#373433`,
10.41:1. Every closure also says the word "Closed" in text, in
both renderers, with the grid cell's `aria-label` carrying the whole sentence
before its event count. The stripes agree with something already legible instead
of encoding it, so a reader who cannot see the color loses nothing. **Red is the
palette's own "destructive state" role**, which is what a closure is: the
message is do not come. Grey was not available, because the month grid already
spends grey on out-of-month days and two greys meaning two things is worse than
one highlight. The reasoning is repeated in `calendar.css` at the tokens
themselves, so a decoration audit finds it where it would do the removing.

**3.49.0 removed the month grid's category ring under this rule, reversing half
of 3.31.0, and the reasoning is recorded rather than deleted because it is the
kind somebody restores from.** 3.31.0 was fixing a real defect: the accent bar
it replaced was the raw category color, and six of the ten measure under 3:1 on
white (Yellow 1.38, Light Gray 1.50, Green 2.02, Teal 2.26, Orange 2.31, Pink
2.99). Its answer was a ring in `--cat-ink`, the darkened half of the pair, and
**that answer was right about which color to use**. What it never established
was that a color belonged there at all: ten inks around ten thumbnails in one
cell, and no legend anywhere on the grid.

The thumbnails now take a **neutral 1px hairline in `--uc-border` (#E2E5EA)**,
measured **1.26:1 on a white cell and 1.17:1 on an out-of-month or hovered one**.
Those numbers are not failures of the 3:1 floor: **the floor applies to a graphic
that carries information, and a hairline that distinguishes nothing is not asked
to distinguish anything.** Its job is to bound a photograph with pale edges, and
it is the same token every other edge in the calendar uses.

**What keeps its color, and why the rule does not sweep further:**

- **The category chip.** It carries the category NAME immediately beside it, so
  the color is labeled on the spot.
- **The placeholder tile.** It needs a fill, and its icon is the category's own.

Both are checked, in the same file that measures the ink, so a later sweep
toward "make it neutral" cannot quietly take them.

**Apply an edge to the CONTAINER, not to the picture.** One hairline and one
radius then serve both the photograph and the placeholder, so the two cannot
drift apart, and the declaration is not sitting on the one element in the row
that every host stylesheet writes a rule for.

---

### Colour on two headings, not on thirty-four rows (3.92.0)

The Organizers and groups panel holds thirty-four names in two sections. The
section headings carry `--uc-teal-text`, the measured #0E7680, with the rule
under each mixed from the same token at 22% so the word and its line read as one
mark. **Nothing else in the panel took colour.**

> **The amount is the decision, not the hue.** Two coloured words separate two
> sections. Thirty-four coloured rows are a field of teal with no separation in
> it at all, and the names stop being names. There is an assertion against the
> rows taking the heading colour, because that is the edit that looks like
> consistency and is not.

**The count beside each name stays `--uc-secondary`.** It is a second piece of
information on a row that already has one, and it must lose.

### A tap target is the row, and the row is the label (3.92.0)

The panel's rows came down from 37px to 31px, which is 5px of vertical padding
around one 19.6px line. That is under any reading of a 44px touch target and it
is fine, because **the whole row is the `<label>`**: the hit area is 220 by 31
CSS pixels in the organizers column and 202 by 31 in each group sub-column,
against the 24 by 24 that WCAG 2.5.8 asks for.

> **The checkbox is 13px and has never met that on its own.** Any measurement
> that looks at the box is measuring the wrong element. What makes this safe is
> a structural decision made long before the padding one, and it is the reason
> not to replace the label with a div and a click handler.

**5px is the floor.** Below it a row stops reading as a band and becomes text
with a rule through it, which is the complaint this panel has already had once.
The assertion captures the number and checks the range rather than matching a
literal, so 6px passes and 2px does not.

### Width taken from a gutter is free, width taken from a name is not (3.92.0)

Adding `(12)` to every row in that panel cost each name about 26px, and at the
embed width that wrapped **eleven names of thirty-four onto a second line**. A
wrapped row is 50px against 31px, so the list goes ragged rather than dense,
which is the opposite of what a count is for.

**The 26px came back out of the spacing, not out of the names.** The column gap,
the divider padding and the sub-column gap each went 18px to 14px, the row's
side padding 12px to 10px, the label gap 11px to 8px, the count to 11px. That
put it at three, which is the two that wrapped before counts existed plus one.

> **Once a line is drawn, the space around it is only breathing room.** The
> dividers added in 3.91.0 are what make the narrower gutters affordable: a gap
> alone has to be wide to read as a boundary, a hairline does not.

**Nothing is truncated.** The alternative was an ellipsis, and that is the thing
3.91.0 reversed in the month tiles for the same reason: a column of cut-off
names tells nobody what anything is.

### A scrollbar that fires makes the thing it is scrolling taller (3.92.0)

The panel capped at `min(70vh, 460px)` and its content wanted 460px, so it
clipped by a hair and drew a scrollbar. **The scrollbar then took 15px of width
off every row, which wrapped three more names, which made the content taller
still.** A loop, started by a cap set one pixel too low.

The cap is 520px now. Measured at the embed width with nine organizers and
twenty-five groups:

```
900px viewport   cap 520px   content 460px   no scroll region at all
630px viewport   cap 442px   content 461px   scrolls
```

**The overflow cannot be removed, and the second row is why.** `70vh` is what
binds on a short window: a 1366x768 laptop has about 630px of viewport and 70vh
of that is 441px. Taking the overflow away there would not make the panel fit,
it would put the last few groups past the bottom edge with nothing to reach them
by. **Measure the content and the cap separately before deciding a scrollbar is
unnecessary; "it looks like it fits" is a statement about one window.**

### A parent's suggestion is not a rule: align the box, not the row (3.93.0)

A check box against a label that can wrap to two lines belongs at the TOP. This
was fixed in 3.86.0, fixed again, and reported a third time, and the reason is
the shape of the fix rather than the value in it.

**Both previous fixes set `align-items` on the ROW.** That is a suggestion the
parent makes about its children, and any later rule naming that row takes it
back. By the third report there were **twenty-two rules across three
stylesheets** setting alignment on a box-bearing class, fourteen of them centre
or baseline, and the comment above the 3.86.0 one still said "this is the one
place it is decided".

> **`align-self` on the box beats `align-items` on the container, and not on
> specificity.** They are different properties on different elements, so there
> is no contest to lose. A row written tomorrow with `align-items: center` gets
> a centred row and a top-aligned box.

**When a rule keeps coming back, ask whether it is the kind of rule that can be
taken back.** Specificity is the usual answer and it is the wrong one here: a
higher-specificity `align-items` would have lost to the next higher one. The
property that cannot be overruled from the parent is the fix.

**And the checker reads the source rather than holding a list.**
`.claude/checkbox-align-test.php` finds every element that wraps an
`input[type=checkbox|radio]`, collects its classes, and checks the stylesheets
against that set, exempting the hidden-input controls by reading the stylesheet
for `position: absolute` or `opacity: 0`. A list in a checker is a list somebody
has to remember to add to, which is the same failure as a rule somebody has to
remember to apply.

### An inherited property you do not declare is one the host page sets (3.93.0)

A name in the filter dropdown was breaking mid-word on sfaf.org: "Transformacione"
then "s". Measured against the real terms, the column was never too narrow. The
longest single word in either list is **123.6px in Merriweather at 14px, 145.6px
with its count**, and the sub-column gives a name **161.5px** at the embed width
and 251px stacked. It fits at every width, scrollbar in or out.

**`word-break`, `overflow-wrap`, `hyphens` and `line-break` are inherited.** This
panel renders inside somebody else's page, so not declaring them is not a neutral
choice: it is taking the host's. A theme with `overflow-wrap: break-word` on its
body reaches every name in the panel.

> **The same class of fault as "an `<img>` is what the host styles".** Not a
> cascade fight we lost. A value we never wrote down. The remedy is the same:
> declare it on our own element.

**And put a floor under the thing that would make it real.** `columns: 190px 2`
is a minimum width and a maximum count: two sub-columns wherever two will hold a
name, one where they will not. `columns: 2` alone put no floor under the column
at all, so the arithmetic could have become the cause even after the inherited
rule stopped being it.

**The month grid's titles hyphenate (3.143.1).** `.uc-day-event-title` declares
`hyphens: auto` and each title carries its event's `lang` (`en` or `es`), so a
word too long for its cell breaks at a syllable with a hyphen: "Transfor- /
maciones" in sfaf.org's 700px block. `overflow-wrap: anywhere` stays as the
fallback for a word with no dictionary. Two limits, both the browser's, measured
in Chrome 158: **Chrome hyphenates nothing until it has fetched its dictionaries**
(the `hyphen-data` component), and **it never hyphenates a capitalised English
word**, so a Title Case English title still breaks anywhere. Spanish capitalised
words do hyphenate. Every other list here keeps `hyphens: manual`.

**And they carry soft hyphens (3.145.0)**, so the break no longer waits on a
dictionary. `sfaf_soft_hyphens()` puts U+00AD at the syllable breaks of every
word of 8 letters or more, by vowel and consonant rather than by dictionary
(V-CV, VC-CV, and before a pair that opens a syllable: bl, br, ch, tr and the
rest), at least 3 letters at each end, never between two vowels, never in a
word in capitals or straight after an `&`. Every browser honours a soft
hyphen whether or not it holds a dictionary for the title's `lang`: in a
Chrome with none, "Transformaciones" breaks "Transfor- / maciones" with the
soft hyphens and "Transforma / ciones" with no hyphen without them
(`release-31450-live.php`). A soft hyphen draws nothing unless the word
breaks there. Only the grid's titles carry them; the `lang` and the CSS are
3.143.1's.

### Coloured text is not separation; a band is (3.93.0)

3.92.0 gave the dropdown's two section headings the palette teal. The report on
it: that is not separation, it is coloured text. Correct. **A word in a different
colour above a list still floats above the list. A filled band is a boundary,
because the eye reads an area before it reads a hue.**

The band is brand teal at 18% over white, flattened to **#D5F3F6**, and the
strength is a measured ceiling rather than a preference:

```
10%  #E8F9FA   band 1.08:1 on white   heading 4.94:1
18%  #D5F3F6   band 1.17:1 on white   heading 4.58:1
20%  #D0F2F5   band 1.19:1 on white   heading 4.51:1
24%  #C7EFF3   band 1.23:1 on white   heading 4.35:1  FAILS
```

The heading is 11px, so it is small text at a 4.5:1 floor. **20% clears it by
0.01, which is not a margin.** 18% is the strongest band this text can sit on.

**The rule under the heading went when the band arrived.** A band and a hairline
under the band are two boundaries for one section, which is the "boxes inside
boxes" rule applied to a heading.

### Selection-first is for a list you cannot see all of (3.93.0)

Ticked items floated to the top of the dropdown's columns, and a reorder-on-open
existed so the sort could never move a row out from under the cursor between one
press and the next. Both are gone.

**The behaviour is right in a long scrolling list**, where what somebody just
ticked would otherwise be out of sight and they would have no way to see what is
running. **This panel shows all thirty-five options at once in two columns**, so
it bought nothing and cost somebody their place in a list of names they were
reading down.

> **When you remove a behaviour, remove what was built to protect it.** The
> on-open timing had no purpose but the sort. A function that carefully reorders
> nothing is worse than no function, because the next person has to work out
> what it is for.

### Out of flow costs the list nothing, and the tab order does not move (3.93.0)

The dropdown's Clear sat in a footer row, which cost the list **46px** at exactly
the point where height decides whether the panel scrolls. It is absolutely
positioned in the panel's top right now.

**It is written FIRST in the markup.** Absolute positioning moves a control
visually and changes nothing about where a keyboard reaches it, so a control
drawn at the top and written at the bottom arrives after thirty-five checkboxes.

**An empty container still costs its own padding and margin.** The footer now
renders inside `<noscript>` in its entirety, not just the button in it: leaving
the div outside would have moved the control and kept the height.

Measured with the real terms at the embed width:

```
plain heading and a footer      582px
the heading band alone          578px    (the band saves 4px)
Clear out of the footer alone   536px    (46px)
both                            532px
```

**And a cap measured against invented data is a cap measured against nothing.**
520px was set in 3.92.0 from made-up names; the real ones are much longer, eleven
of thirty-five take two lines and three take three. The cap is 580px.

### A flex item is something a host page can move (3.94.0)

The count beside each name in the filter dropdown was a sibling of the name in a
flex row. **Measured in a browser it sat a constant 10px after the name on every
row. On sfaf.org it was pinned to the column's right edge**, and the only thing
that does that is a rule giving the name a flex-grow, which nothing in this
plugin does.

> **Third time this panel has been hit by a value set outside it**, after an
> inherited `word-break` splitting a name in half and a theme's rule reaching our
> `<img>`. The pattern is the same each time: a property we never declared, or a
> layout role we left available for something else to fill.

**The count is inline inside the name now**, and that fixes a second fault at
the same time: as a flex item it took the row's `align-items: flex-start`, so an
11px count and a 14px name had their box tops level and their text on different
lines. **Inline text shares the name's baseline because it is in the same line
box.** No property has to be set for that and none can be overridden.

**The space before it is a real space in the markup**, for the same reason a
margin was wrong: a margin is a property, and a property is a thing something
else can take away.

### A tint cannot carry a selection on its own (3.94.0)

A ticked row in the dropdown carried `--uc-bg`, which measures **1.06:1**
against the panel. That is not a light background, it is white with a rounding
error, and with thirty-five rows in two columns nobody could see what they had
picked.

**And no tint was going to fix it.** Brand teal over white tops out near 1.3:1
before the name starts losing contrast:

```
10%  #E8F9FA   1.08:1 on white
18%  #D5F3F6   1.17:1
36%  #ABE8EE   1.35:1, and by here the tint is doing the reading
```

**So the fill says which row and a solid edge says that it is picked.** A 3px
rule down the left in `--uc-teal-text` is 5.35:1 against the panel and clears
the 3:1 WCAG asks of a non-text indicator with room; the brand fill #16BECF
would have been 2.26:1 and failed it. **Shape and mark before colour**, which
this file already asks for, applied to a state rather than to a control.

**An inset shadow, not a border**, so the edge costs no layout and ticking does
not shift the list sideways.

### System colour is allowed in caladmin and nowhere public (3.94.0)

The three actions at the foot of the event editor are Save, Cancel and Delete.
**Cancel and Delete were both red**, which is the real fault under "it reads as
a mess": the two actions with the most different consequences on the screen
looked identical. One is reversible and keeps every registration; the other
keeps nothing and tells nobody.

Green, amber and red are **system states, not brand**. The palette rule in
CLAUDE.md is about what a visitor sees; caladmin is a set of controls for one
person doing a job, and going outside the palette is allowed there and only
there.

**Measure green and amber, because those two are usually wrong:**

```
#16A34A green 600   white text 3.30:1   FAILS
#D97706 amber 600   white text 3.19:1   FAILS
#15803D green 700   white text 5.02:1
#B45309 amber 700   white text 5.02:1
#c0392b the red already in use   white text 5.44:1
```

The 600 weights are what a palette hands you first and neither survives white
text. **One weight across the three** so the row is one family rather than three
borrowed palettes, and the amber was already on this screen at that value.

**The waitlist's pills (3.106.0)** keep their case, because "Needs a call" in
capitals reads as three shouted words. Waiting and Offer passed are the pill's
own grey. **Offered** is `--uc-accent-text` on `--uc-band` (4.94:1): teal, since
it is the calendar's own state, somebody holding a place. **Needs a call** is
the system amber `#92400E` on `#FFFBEB` (7.53:1), the pair `.uc-hint-warn`
already uses, because it is a step a person must take.

**The Email Templates screen's token chips (3.106.0)** are `--uc-accent-text` on
`--uc-band`, weight 600, and the message chosen in the list is drawn the same
way. A chip the next Backspace will remove gains a `--p-danger-text` border and
nothing else: the colour warns, the second press acts. The editors and the
token buttons take the control edge `--p-border-strong`.

### A corner is a square, not a point (3.94.0)

"See all events sits on the rounded corner" was reported three times and
diagnosed twice, and **both diagnoses measured the wrong element**: the combined
view, where the sidebar has `border: 0` and `padding: 0` because the panel
carries the box, and where the link clears the card by 21px and always has.
**The standalone sidebar, which carries its own box, had never been measured.**

```
card radius                14px, so 13px on the padding box
link bottom to that edge   15px
clearance                  2px
```

**A 14px radius means the card is still coming in for the whole last 14px**, so
a full-width element ending 2px above that has its own bottom corners inside the
curve's square. Two pixels is a coincidence, not a clearance. Bottom padding is
20px now: 21px of clearance, which is the number the other mode has always had.

> **When an explanation has failed three times against what somebody sees, the
> thing to check is whether it is about the element they are looking at.** All
> three fixes were correct about the component they measured.

### The required mark is an asterisk in the label's own ink (3.99.0)

`.uc-req`: an asterisk after the label, `color: inherit`, `font-weight:
inherit`, a 0.2em gap. **Never red.** Red is what an error says, and a required
field is not an error; a red mark on an empty form reads as a form that is
already wrong. The mark is decoded by one line at the top of the form, "Fields
marked * are required." ("... required to publish." on the editor), which is
what makes it information rather than decoration: the test in "No color a reader
cannot decode" applied to a glyph.

It is `aria-hidden`. A screen reader hears `required` from the control, or
"(required)" from a legend where the controls cannot carry it, and a spoken
"star" adds nothing. The mark is drawn from the form's required list, never
typed onto a label; `PROJECT.md` 1 has the lists.

### Questions for registrants: no new box, no new colour (3.106.2)

Three surfaces, and each is made from what is already on it. Measured in Chrome
by `.claude/release-31062-live.php` and, for the editor from 3.106.3,
`.claude/release-31063-live.php`, at 1280px and 390px.

**The editor (redrawn 3.106.3).** Screenshots:
`.claude/screens/questions-card-1280.png` (three questions) and
`.claude/screens/questions-card-390.png` (one question, four options).

| Part | What it is | Measured |
|---|---|---|
| The section | from 3.107.0 a section of the Registration card (the RSVP card from 3.113.3) under a 16px subhead "Questions for registrants", a hairline above it, the helper inside | the card is `--p-border` 1px, 18px padding, 12px radius |
| A question | a sub-card | `--p-bg` fill, `--p-border` 1px, 8px radius, 12px padding, 12px between sub-cards |
| Its top row | the question box taking the width the ticks leave, then Required, In person only (hybrid only) and remove | under about 540px of row the box takes its own line, the ticks and remove the next |
| Answer style | the segmented control, Pick any and Pick one | chosen white on `--uc-accent-text`, 5.35:1 |
| An option | grip, box, Allow additional info, remove; 40px row | on a narrow row the tick and remove wrap together to the right |
| Icon buttons | the remove `x` and the grip, wordless, labelled "Remove question", "Remove option", "Move option up or down" | 32px, `--p-muted` on the tint (5.18:1, over the 3:1 a glyph needs), 2px `--uc-accent-text` focus ring |
| + Add option | a text button in the link colour, in line with the option boxes | 13px/600 `--uc-accent-text`, 40px in (grip plus gap) |
| + Add question | an outlined button at its own width, on the left | 1px `--uc-accent-text` edge and text, `--uc-band` on hover |

**The outlined button is the secondary button** from 3.137.0 (R, in the
control standard above); until then the secondary face was Light Gray and this
outline was the exception. White with a grey boundary still means "you type in
this"; white with a teal one means "press this". The grip moves an option with Up and Down as
well as by dragging.

**The public form.** "Additional information" is the form's subhead step,
16px/600 `--uc-text` (16.91:1 on the white modal); each question's legend is
13px/600, the same as every other label on the form; an option's words are a
choice and so **body weight, 13px/400**. Pick any is the square box and pick one
the round one, as on the rest of the calendar, both with the opt-in row's
`--uc-teal-text` accent. "Additional info" is 12px/400 `--uc-secondary`
(4.83:1), above its line, and the line sits beside the option until the row is
too narrow, then drops under it.

**The registrations list.** The totals strip is body, 14px/400 `--sfaf-darkgray`,
between the counts line and the list, with nothing around it. **Details** is a
quiet action, 13px/600 `--uc-accent-text` (5.35:1), and the row it opens takes
the page tint `--p-bg`, with each question 13px/600 and any additional info
12px/400 `--p-muted` (5.18:1 on the tint).

### The event editor's layout (3.107.0)

Measured in Chrome by `.claude/release-3107-live.php` on Add event and Edit
event at 1280px and 390px, each page in a 900px-tall frame so the window
scrolls. Screenshots: `.claude/screens/editor-3107-add-desktop.png`,
`editor-3107-add-phone.png` (Registration closed),
`editor-3107-edit-desktop.png` and `editor-3107-edit-phone.png` (Registration
open, a picture outside the series chosen, the weekday ticks after the probe).
Retaken for 3.107.1 with the series card first in the main column.

**The card order, and the names a guided tour targets.** Every card carries
`data-uc-card`. The names are stable: change one here and in
`render_event_form()` together.

| Column | Order | `data-uc-card` |
|---|---|---|
| Main | Series and language (3.107.1) | `series` |
| | Title | `title` |
| | Schedule | `schedule` |
| | Location | `location` |
| | Registration (Cost first, from 3.111.0) | `registration` |
| | Event details (Age range, Contact and the Attachment last, from 3.111.0) | `details` |
| | FAQs | `faqs` |
| | Classification | `classification` |
| | Notifications (native events) | `notifications` |
| Side | Links | `links` |
| | Display | `display` |
| | Who can find this event (3.110.0) | `privacy` |
| | Team and access ("Who can edit this", Edit event only, until 3.110.1; both editors since) | `access` |
| Foot | The action bar, not a card | `actions` |

**Every card is the standard card**: `--p-border` 1px, 18px padding, 12px
radius, 16px between cards. The brief placed eleven cards; **Team and access
was not named and stays last in the side column**, and the catch-all stays last
in the main one, because it must be the last call that places a field.

**The series card is first in the main column (3.107.1)**, its full width and
16px above Title, with no margin of its own: the 18px `.uc-series-first` used
to add made that gap 34px. **Its thumbnail**, the picture in the prefill panel
on Add event, is **160 x 90, cropped 16:9, with the cards' 12px radius** and a
`--p-border` edge (3.108.1; it was 56 x 32 at 4px from 3.64.2). Edit event draws
no picture in this card.

**Registration is the tick alone until it is ticked.** The body (Email
required, Capacity, Questions for registrants) is visible in the markup and
hidden by `portal.js`, so with no script everything still shows and posts. The
questions are a section of the card: a 16px subhead, space, and one
`--p-border` hairline above, not a card inside a card.

**The action bar** is `position: sticky; bottom: 0` inside the content column,
so it is the editor's full width and never covers the sidebar: **white
`--p-panel` under one 1px Dark Gray #373433 rule, with a soft shadow cast
upward**, `0 -4px 12px rgba(55, 52, 51, 0.12)`, so it floats over the page; no
side borders, no radius (3.113.5). **The rule is Dark Gray because Light Gray is
the faint line it replaced**, and the brand has no neutral between the two:
12.34:1 on the white bar, 11.41:1 against the grey page. Below 600px it runs out
through the 18px gutter to both edges of the window. **3.113.4 made it the canvas
grey `--p-bg` under a Light Gray #D1D3D4 rule** and it blended into the grey page
behind the cards; **before that it was white under a `--p-border` hairline**,
which did not tell it from the white cards. Add event's bar is the same bar. The note in it is 12px `--p-muted`. At 390px the note takes its own
line and every button sits inside the window. Cancel event and Delete open
centred dialogs (3.112.1), so the bar stays where it is.
Buttons keep the colours in "The one exception" above. **Their left-to-right
order rendered for the first time in 3.107.0**: the `order` rules and the main
action's larger size select on `.uc-editor-actions`, which no markup carried
until the bar did, so until then the row drew in document order (Save, Publish,
Cancel, Delete).

**Labels as placeholders.** The one-off address boxes are labelled by their
placeholders, Place name, Street, City, State, ZIP, in `--p-muted` (5.60:1 on
white, measured as the `::placeholder` colour), with a visually hidden label
each. Place name takes its own row above 900px so its label is never cut.

**Insert image** is the outlined button "+ Add question" uses: 1px
`--uc-accent-text` edge and text, `--uc-band` on hover, no chevron.
**Organizer** uses the category chips and "+ Add organizer"; its chips are
neutral, tinted from `--p-text`, because an organizer has no colour to mean.
**One sign-out**: Sign out in the sidebar foot; the top bar now shows only
below 720px, where it holds the menu button.

**Location opens on A venue on Add event (3.108.0)**, with the dropdown
showing. Edit event opens on what the event has. With no venues at all there
is no venue radio and the address is the only choice.

### The event editor's tour (3.108.0)

Measured in Chrome by `.claude/release-3108-live.php` on Add event and Edit
event at 1280px and 390px, each page in a 900px-tall frame. Screenshots in
`.claude/screens/`: `editor-tour-add-first-desktop.png`, `-phone.png`
(step one), `editor-tour-add-last-desktop.png`, `-phone.png` (the action bar),
and the same four for `edit`.

| Part | What it is | Values |
|---|---|---|
| Take the tour | a `<button>` drawn as a text link, between the page title and Back | 14px/600 `--uc-accent-text` (5.35:1), underlined at 3px offset, 2px thickness on hover, the 2px accent focus ring; 16px to Back |
| The dim | the ring's own box-shadow, so the card stays undimmed | `--p-scrim`, the confirm dialog's backdrop value, now a token |
| The ring | 6px outside the card on every side, so the page between ring and card is undimmed and the ring reads against `--p-bg` (4.95:1) | 3px `--uc-accent-text`, 16px radius |
| The panel | the standard card, a modal dialog | `--p-panel`, 1px `--p-border`, 12px radius, 16px padding, `--p-shadow-raised`; 320px or the window less 24px |
| Count, name, caption | "3 of 12", the card's name, Mark's caption | Helper, 12px/400 `--p-muted`; Subhead, 16px/600 `--p-text`; Body, 14px/400 `--p-text` at 1.5 |
| Buttons | Back, Next, Done, the standard small button; Done pushed right | `.uc-btn .uc-btn-sm`; a disabled one keeps `.uc-btn[disabled]`'s .65 opacity |

**Where the panel goes.** 720px and wider: beside the card, to the right when
it fits, otherwise to the left, top-aligned with it. Narrower: below the card.
When below will not fit, above; when neither fits (a card taller than the
window), held 12px above the window's foot over the card. Always clamped 12px
inside the window. Each card is scrolled to 80px from the window's top, clear
of the phone's top bar; the action bar is not scrolled, being stuck to the
window's foot already, so its panel goes above it.

**Steps.** One per `data-uc-card` in the 3.107.1 order (table above) that is
on the page and drawn, then the action bar: 14 on Add event. Edit event from
3.122.0 starts with **Event page** (or **Event page and RSVP list**, or **RSVP
list**), the links beside Take the tour, and an imported event or a public
submission adds **Imported event** or **Submitted by a member of the public**,
the panel above the form, so a published event in a series has 15. The bar's
step is named **Action bar**, the name the brief gave it. Every caption reads
the event, so the same card can say different things on two events.

**While it runs** every child of `<body>` but the tour is `inert`, and Tab and
Shift+Tab cycle Back, Next and Done by hand (a disabled button drops out).
Arrow Right and Down go forward, Left and Up back, Esc and Done close and focus
returns to Take the tour. Nothing is stored. Focus opens on Next.

### Edit event's links and the Preview band (3.122.0)

Built from components already on the page; nothing here is a new colour.

| Part | What it is | Values |
|---|---|---|
| View RSVPs (n) | `.uc-btn`, drawn as View event page, before it (3.123.0) | the standard secondary button; n is the confirmed registrations |
| View event page, Preview | `.uc-btn`, Back's button, with a ↗ for the new tab | the standard secondary button |
| The copy icon | the questions' icon button with the `copy` glyph, a clipboard, 18px | `.uc-icon-btn`: 32px square, 6px radius, `--p-muted`, `--p-text` on `--p-border` on hover, the 2px accent focus ring; 44px square on a phone |
| Copied | under the icon for two seconds, out of the row so it moves nothing (3.123.0), and the status a screen reader hears | 13px/600 `--uc-accent-text` |
| Back | `.uc-btn.uc-back-btn`: the `chevron-left` icon, 16px at the set's stroke 2, then "Back" (3.123.0) | the standard secondary button, 4px gap, 12px left padding |
| The group | `.uc-page-links`, in the head's action row | inline flex, 8px gap, wraps |

**The copy glyph is a clipboard, not two sheets**, which the icon set keeps for
Duplicate. The order is Take the tour, View RSVPs, View event page or Preview,
the copy icon, Back.
**Below 600px the head is two rows** (3.123.0, `.uc-editor-head`, a grid with
the actions as `display: contents`): the title, Take the tour and Back; then
the group across the full width, its buttons sharing it, never wrapping, every
target 44px. Measured at 390px and 430px by `.claude/release-31230-live.php`;
pictures in `.claude/screens/editor-head-*.png`. The reading order is the
source's, Take the tour, the group, Back; on a phone Back is drawn on the
first row, which changes no meaning.

**The Preview band** is the first thing on an event page a member of staff
opens before it is public: the cancelled notice's shape, 16px 20px, 12px
radius, 24px below, a 1px `--uc-teal-text` edge on `--uc-band`. "Preview" is
18px/800 `--uc-teal-text` (4.94:1 on the band); the line under it 14px/400
`--uc-text` at 1.6 (15.59:1), at most 70ch. Its style is printed with it, not
in `calendar.css`, which the embed loads.
### The editors' picture, FAQs, notices and emails row (3.108.1)

Measured in Chrome by `.claude/release-31081-live.php` at 1280px and 390px.
Screenshots in `.claude/screens/`, each `-desktop.png` and `-phone.png`:
`editor-31081-series-panel` (the prefill panel with its picture),
`editor-31081-image-own` and `editor-31081-image-series` (the picture block
before and after Remove), `editor-31081-faqs-closed` and
`editor-31081-faqs-open` (four FAQs, then one open), and
`editor-31081-notifications`.

**The featured picture is one block.** The preview on top, at most 280px wide
and 16:9, with a 10px radius. On it:

| Part | Where | Values |
|---|---|---|
| The pill | 8px in from the top-left corner (9px on the empty tile, inside its border) | Helper, 12px/400 `--p-text` on `--p-panel` (11.80:1), 1px `--p-border`, 99px radius, 2px 8px |
| Remove | 8px in from the top-right corner, only while the picture is the event's own | 13px/600 `--p-text` on `--p-panel`, 1px `--p-border-strong` (3.33:1), 8px radius, 3px 10px, `--p-bg` on hover, the 2px accent focus ring |
| The empty tile | instead of a picture | 16:9, `--p-bg`, 1px `--p-border` |

The pill reads **Event-specific**, **From series** or **Placeholder**; an imported
picture keeps the server's **From source** or **Synced**. "Choose a picture"
sits under the preview and names the picture, the inherited one included, as
the picker lists it (its title where it has a real one, otherwise its file).
**Inside the block the picker draws no thumbnail of its own**, because the
preview above it is that picture. The size line and the Images screen line stay
under the block.

**FAQs, folded.** Each FAQ keeps the row's ground (`--p-bg`, 1px `--p-border`,
10px radius) at 6px 6px 6px 14px, with a 32px head: the question in Body, 14px/400
`--p-text`, or "New question" in `--p-muted`; then **Edit** (Close when open),
a text button, 13px/600 `--uc-accent-text`; then the remove icon, the 32px
`--p-muted` icon button the registration questions use, `--p-text` on
`--p-border` on hover. Open, the question and answer sit 10px under the head and
the row pads to 14px.

**One inline notice.** `.uc-notice`: `--p-ok-ink` `#46661F` on `--p-ok-tint`
`#F1F8E9` (6.08:1), the palette's success state; 10px 14px, 8px radius, 10px
above; Field label, 13px/600 at 1.45. A failure in the same place is caladmin's
one error look (3.144.1, §1, "Every error in caladmin is one look"). It is what
the series prefill, the FAQ set and Insert image say after they act.
**Caladmin's page-level `.uc-flash` banners keep their own greens**; a failure
banner is the error look.

**The Notifications card (3.129.0)**: Who gets these emails, the emails in two
groups, then Replies go to. Measured in Chrome by
`.claude/release-31290-live.php` at 1280px and 390px.

| Part | Values |
|---|---|
| Who gets these emails | the field label, then the chips, then a full-width text box. Chips are the address pills (`.uc-email-pill`): `--uc-band`, the `--p-border-strong` edge, 99px radius, 13px/500, the x after the text; a note after the name in `--p-muted` 400 (", creator", ", team, 2 people") |
| Suggestions | a list under the box, inside the card: `--p-panel`, the `--p-border-strong` edge, 8px radius, `--p-shadow-raised`, 264px tall at most. Rows 14px at 1.4, 8px 12px padding; the highlighted row on `--uc-band`. "Add name@example.org" in 600 |
| The fold | "Add people or teams", a `<details>` of unticked pills, drawn plain (no strike, no x). What the field is with no script; hidden with it |
| Email groups | `.uc-notify-subhead` "Sent to registrants" and "Sent to the people above". The two always sent have no box and start at the edge, `.uc-pill` "Always sent" 6px after the name; the four keep their box and the note under the label text |
| Replies go to | the field label, a text box showing the choice with the select's end cap and chevron (pointing up while open, 3.139.0), the same suggestion list, the address box only for Someone else, and the 12px hint under it. Its list floats over the card's border and the save bar, the box's width, under the box or over it when there is more room above; measured by `.claude/release-31390-live.php` |

The section's 10px gap is the space between the rows.

**A button that shows or hides a list shows which (3.113.1).** + Add category,
+ Add organizer (and Pending's Show dismissed, until 3.113.2 made it a tab) carry the 14px chevron, which points
down while the list is shut and up while it is open (the glyph is drawn pointing
right, so 90deg and -90deg). Open, the button keeps the secondary shape and wears
the hover face `--p-btn-face-hover`, the `--uc-accent-text` edge and an inset
shadow, `inset 0 2px 3px rgba(55, 52, 51, 0.22)`, so it reads as pressed; a
second press puts all three back. Keyed on `aria-expanded="true"` for a
button and `[open]` for a `<summary>`. Measured by
`.claude/release-31131-live.php`.

### Restore what you were typing, and the session-ended page (3.110.5)

Measured in Chrome by `.claude/release-31105-live.php` at 1280px and 390px;
screenshots `caladmin-31105-prompt-*` and `caladmin-31105-ended-*` in
`.claude/screens/`. **Nothing new in colour.**

**The restore prompt** is the page-level `.uc-flash-attention` banner, first in
`.uc-portal-content` where the server's own flash lines go: "Restore what you
were typing?" left, **Restore** (`.uc-btn-primary`) and **Discard** (`.uc-btn`)
together at the right, wrapping under the words on a phone, 44px tall there.
After a restore, the plain `.uc-flash` says "What you were typing is back. Save
to keep it."

**The session-ended page is the sign-in layout** from 3.109.0: the logo, "SFAF
Calendar Admin", the sentence as the failure pair (`.uc-login-error`), because
a change was not saved, and **Sign in** as the full-width yellow button.

### The embed is the same on every host, and the combined sidebar ends at its content (3.111.0)

Measured in Chrome by `.claude/embed-isolation-live.php` at 1280px and 390px.

**An embed with `data-isolate="yes"` is drawn in a shadow root** (`PROJECT.md` 1),
so a host theme's rules on buttons, links and spans do not reach it; without the
attribute it is drawn in the page as before and a host's rules do. Under a
stylesheet setting color,
background, border, font, text-transform, box-shadow, line-height,
letter-spacing and text-decoration on all three, every measured value inside the
block and inside the hover preview is the same as on a clean page. The block's
own base is stated on its wrapper: Montserrat, 16px, line-height 1.5, `#373433`,
no transform, normal spacing.

**The combined view's sidebar ends at its content** (reversing 3.81.0): the
dates, the month pills, then See all events directly under them, with no gap to
the foot of the card. The divider stays on the grid's side and runs the full
height. **The month pills show the short month**, "Oct 48", so they never
truncate; the full month and year are the pill's accessible name.

**The month pills are secondary buttons (3.113.8)**, `.uc-actionbtn
.uc-actionbtn-secondary`: the 1px `#0E7680` outline and label on white (5.35:1
for both), the full pill radius, and the brand teal fill with Dark Gray ink on
hover; the count takes the button's ink. **A chevron on the outer side**, before
the earlier month and after the later one: the house `chevron` icon's path as a
14px mask in `currentColor`, drawn in CSS so the embed's markup gains nothing
but the two classes. A white box with the `#E2E5EA`
hairline did not read as something to press. **In the combined view the sidebar
draws no card of its own**: no lift, no corner. The standalone block's shadow
had stayed on when its border and padding went, and drew an edge flush with
the pills and See all events. Measured by `.claude/release-31138-pages-live.php`
at 1280px, 700px and 390px: both sit 19px or more inside the shared card.

### Imported pictures on the event page (3.113.8)

A picture from an import (`sfaf_event_image_source()` is `source` or `remote`)
is drawn whole at its own shape on the event page, the column's width and no
taller than 80% of the window, with the 14px radius on the picture itself. One
chosen for this calendar keeps the 16:9 crop. List rows, the month grid's card,
the sidebar and the embed keep 16:9 everywhere.
### Private in the Display card, the sign-in pages and the logos (3.109.0)

Measured in Chrome by `.claude/release-3109-live.php` at 1280px and 390px.
Screenshots in `.claude/screens/`, each `-desktop.png` and `-phone.png`:
`caladmin-3109-signin`, `caladmin-3109-forgot`, `caladmin-3109-prefs` (with the
wrong-password line) and `caladmin-3109-edit` (the sidebar tile and the Display
card).

**Make this event private** was the last tick in the Display card in 3.109.0;
since 3.110.0 it is a card of its own, below.

**The sign-in, forgotten-password and reset pages are one layout**: the dark
wrap, `--sfaf-black` to `--sfaf-darkgray` at 135deg; the card on `--p-panel`,
400px, 40px padding, 16px radius, `--p-shadow-raised`; the logo; a 22px heading
and a `--p-muted` line; the form; a quiet link under it, 13px/600
`--uc-accent-text` ("Forgot your password?", "Back to sign in", "Ask for a new
link"). A failure is the error look (§1, 3.144.1); the sent line and
"Your password is set" are the `.uc-notice` from 3.108.1.

**The wide logo above the form** is `sfaf-logo.webp` from resources.sfaf.org,
348 x 91 natural, the Yellow + Black logo with the Gray wordmark, which the
logo guide puts on white. **It is as wide as the form and never wider than
320px**: 320 x 84 at 1280px, and the form's whole width at 390px (262px).
Centred. The logo guide (v2, March 2026) sets no clear space or minimum size,
so the card's 40px is its space on three sides and 24px separates it from the
heading.

**The sidebar's stacked logo** is
`SFAF-heritage-logo_stacked-Yellow-15Gray-preview.webp`, 1470 x 901 natural.
**Since 3.110.0 there is no tile**: the file is transparent and sits straight on
`--p-sidebar`, in a box with no fill and no radius and 12px of padding on every
side, as wide as the sidebar's content (200px), so the logo is 176px wide.
"Calendar Admin" sits under it, as before. At 390px the same, in the opened
menu. **Its wordmark is the file's 15% gray**, which reads light on the dark
sidebar; the logo guide shows the logo on white and on black only, so this
placement is Mark's call, made in the 3.110.0 brief.

**Change password** is a second card on Preferences: Current password, New
password, New password again, then Save. A refusal is one `.uc-field-error`
line at the top of the card; success is the page's flash, "Password changed.
You are still signed in."

### Who can find this event, the agreement, the RSVP list and the phone pass (3.110.0)

Measured in Chrome by `.claude/release-3110-live.php` at 1280px, 390px and
430px. Screenshots in `.claude/screens/`: `caladmin-3110-private-desktop` (the
card with its link), `caladmin-3110-add-phone`, `caladmin-3110-rsvps-desktop`
and `-phone`, and `caladmin-3110-public-desktop`, `-phone` and `-wide` (the
event page with the agreement dialog open).

**Who can find this event** is its own `.uc-bento-card`, straight after
Display, on Add event and Edit event: the card heading with its "?" help, the
"Make this event private" tick, and one hint. Once the event is saved private
the card adds the link in a read-only field with a Copy button beside it, the
standard `.uc-btn`; pressed, the button reads "Copied" for two seconds. Before
that save there is no link row at all. The pending queue keeps the headed field
in its panel.

**The agreement dialog** is a second modal `<dialog>` over the RSVP form, in
the form's own panel: the heading, the agreement in a box with a 1px
`--uc-border` edge, 10px radius, 12px 14px padding, 15px/1.5 `--uc-text`, its
paragraphs 10px apart and at most 40vh tall before it scrolls; the tick in the
form's tick style; then Confirm RSVP over Cancel, the form's own two buttons at
full width. Confirm RSVP wears the form's disabled state until the tick is on.
Nothing new is coloured.

**The RSVP list for one event** opens with a counts line (registered, checked
in or attended, waitlisted, and "want texts" when anybody does), then the
check-in choice as the segmented control, Check in by name or Enter a count,
then Find by name. Email registrants is a closed `.uc-picker` disclosure; the
log of what was sent is a card under it. A row that opted in to texts carries
a small "Texts" mark beside the phone: 12px/400 `--p-muted` on `--p-bg`, 1px
`--p-border`, 99px radius. Check in is a `.uc-btn uc-btn-sm`; checked in, it
reads "Checked in [time]" in `--uc-accent-text` on `--uc-band` with an accent
edge, `aria-pressed="true"`.

**The RSVP list at every width (3.133.0; 600px and under from 3.110.0).** The
page is `.uc-portal-content-wide`, the full width beside the sidebar, because
`.uc-card` clips what overflows it and the table was losing Remove and Check
in off its right edge. Above 1024px it is the table: one Name column, the
short date, name 20%, email 25% and phone 13% of the width and wrapping
anywhere, and Check in above Details and Remove in the last cell. At 1024px
and under, a tablet either way up and a phone, each person is a card: the
name and Check in (48px, at least 128px wide) on one line, the name taking
what the button leaves; then email and phone in 14px `--p-muted`; status,
the updates mark and "Registered [date]"; then Details, and Remove at the
far side. The header row goes, and so does any empty cell. The waitlist
table stacks the same way, losing Joined. Every button in a row is 44px
tall. `.claude/release-31330-live.php` measures it at 390, 768, 1024 and
1280px.

**The phone pass.** Add event, Edit event, the RSVP list and the event page
with the dialog open were measured at 390px and 430px: no element past the
right edge, no sideways scroll, and every button, field, select, summary and
tick-box label at least 44px tall. Where the pass found less, a block at the
end of `portal.css` and of `calendar.css` raises it under `@media (pointer:
coarse), (max-width: 600px)`: a finger, as the calendar already decides it, or
a narrow window, which is what the pass measures.

- caladmin: fields and selects (40px), `.uc-btn` (32 to 42px), the picker tabs,
  token chips, link buttons, the tour link, the questions' icon buttons (also
  44px wide), the image summary, the segmented options (36px) and every
  `.uc-check` and `.uc-radio-row` label (22px) take `min-height: 44px`. A tick
  label grows by 11px of padding above and below, never by centring, so its
  box stays on the first line (`.claude/checkbox-align-test.php`), and drops
  its 8px bottom margin, the 44px being its own air. The RSVP form's and the
  dialog's tick labels do the same.
- The "?" help glyph stays a 16px circle. Its target is a `::after` 14px
  outside it on every side, 44 by 44, which is what the pass measures for it.
- The RSVP form: the fields (42px), the tick labels (19 to 38px), Cancel (38px)
  and the event page's Join the waitlist (34px).
- What the pass found running past the edge: the RSVP list's waitlist table
  (692px wide in 390px) and, inside a closed disclosure, nothing; the cancel
  options it first reported were in Cancel event's closed `<details>`, which the
  probe now skips as unseen.

### The RSVP list's order, Team and access, and Register on another site (3.110.1)

Measured in Chrome by `.claude/release-31101-live.php` at 1280px, 430px and
390px. Screenshots in `.claude/screens/`: `caladmin-31101-rsvps-desktop`,
`-wide` and `-phone`, `caladmin-31101-away-desktop` (an event registering
elsewhere), `caladmin-31101-allevents-desktop` (All events as an editor) and
`caladmin-31101-edit-desktop`.

**The RSVP list for one event, top to bottom**: the heading and its buttons; the
"Registrations for this event only" line; the Registration settings panel; the
Email registrants panel; the one search box; the counts strip; the
registrations card, whose first row under its heading is the check-in control,
at the card's left edge, then the table. Nothing runs past the right edge at
any of the three widths.

- **Email registrants is the Registration settings panel's component**: the
  same `<details class="uc-card uc-rsvp-settings">`, the same circle chevron,
  the name in bold over the muted line "Send a message to everyone
  registered.", the same fill and edge, closed by default, 16px under the
  settings panel. Its log of sends is inside it, under the form, headed by a
  `.uc-subhead`.
- **One search box**, "Search name or email", the page's own GET form, full
  width. With a script it narrows the rows as you type, by name or by email,
  and its Search button is hidden (`.uc-filters-bar .uc-btn[hidden]`, because
  `.uc-btn` sets `display`); with none, the button asks the server.

**Team and access** is a standard side-column card on both editors, last in the
column: the organizer line, "Calendar admins can open every event.", then two
fieldsets 12px below it, Teams (a tick each, with its member count in
`--p-muted`) and People (a list of ticks that scrolls past 260px, on
`--p-panel` with a 1px `--p-border` and 8px radius), then the notify tick
under its rule. A contributor sees one muted line naming who else has it.

**The RSVP card (3.113.3) opens on one segmented control** (`.uc-seg`), No RSVP,
RSVP Here, External RSVP, the first thing in the card, under its title "RSVP",
with a visually hidden legend. Cost follows it under every choice; RSVP Here
shows the RSVP settings under Cost, External RSVP the Registration link box
above Cost. On a hybrid event No RSVP is disabled and one `.uc-hint-spec` line
says it is not available. The series screen keeps "Where people register", the
two-way control, as its default. On the RSVP list an event
registering elsewhere has one `.uc-notice` line with the link. On the event
page the Register button is the standard primary `.uc-actionbtn`, with the
external-link treatment the source button already has.

**All events for anybody but an admin** is two tables in one card: their own
events in the full table, then a Subhead, 16px/600 `--p-text`, "Other events" 20px
below, and the public table, whose titles are `.uc-tlink` links to the public
page where there is one. No count column, no action column.

### The RSVP form's English | Español toggle (3.113.6)

Measured in Chrome by `.claude/release-31136-live.php` at 1280px and 390px.
Two words in the modal's top right corner, **inside its 32px top padding**, so
on a desktop the form is exactly as tall as before (measured: 0px taller) and
the heading does not move. **On a phone (600px and under) each word is 44px
tall**, the tap target every control on this form has there (3.110.0), so the
toggle joins the flow pulled 28px up into the padding: the form is 16px taller
and the toggle still ends above the heading. 13px Montserrat. The language the form is in is bold `#1A1D21`
(16.9:1 on white) with no underline; the other is a 600-weight `#0E7680` link
with an underline (5.35:1), the calendar's own link colour. A `|` in
`#6B7280` between them. Each word is a button 24px tall on a desktop, the WCAG target size,
`aria-pressed` saying which is on, and takes the modal's teal focus ring.
**Its styles are injected by `calendar.js`, not written in `calendar.css`**,
because the embed loads `calendar.css` and never draws this form.

**The form is one height in both languages (3.113.8).** Each phrase that
switches holds the other language's words, invisible, in the same grid cell,
so a line is as tall as the longer of the two. Measured by
`.claude/release-31138-live.php`: 0px between English and Spanish at 1280px,
390px, 360px and 320px, a plain form and a hybrid one with a question. The
English form on a phone is the Spanish one's height, up to 60px taller than in
3.113.7.

**A pill from 3.126.0.** Measured by `.claude/release-31260-live.php` at
1280px and 390px. A 14px globe in `#6B7280`, 6px, then both buttons in one 1px
`#0E7680` outline at the full radius, with no `|`. The chosen language is white on
`#0E7680` and the other `#0E7680` on white (5.35:1 both), 13px/600; hover on the
other is the secondary button's brand teal fill with Dark Gray ink. The outline
is the pill's `::before`, so each button is its whole target. **Desktop**: 24px
tall, in the same place in the top padding. **Phone**: each button 44px tall
with its fill clipped (`background-clip: padding-box`) inside 9px of transparent
border, so the pill shows 28px tall; the focus ring is pulled in to 2px outside
it. The form is exactly 3.125.0's height at both widths. **The fill is
`background-color`, never the `background` shorthand**, which resets the clip
and fills the whole 44px.

### Stay in touch, and the Newsletter sign-up card (3.124.0)

**On the RSVP form** the sign-up boxes are a `fieldset.uc-rsvp-stay` at the end,
after Phone and before Register Now: no border, 2px above it, the legend "Stay
in touch" in the other labels' 13px/600 `--uc-text` at 1.4, and each box the
`.uc-rsvp-optin` the SFAF box always was (13px, 16px teal-accented box, 44px tall
on a phone). Its style is injected by `calendar.js` with the toggle's, never in
`calendar.css`. Measured by `.claude/release-31240-live.php` against 3.123.0's
form on the same button: with no team box **18px taller at 1280px, 390px and
320px** (the legend; the SFAF line no longer wraps); each team box adds its row,
**41 to 42px at 1280px and 63 to 64px on a phone**, because a row holds the room
of its longer language and "Quiero recibir las novedades por correo de ..."
wraps where the English does not. English and Spanish stay one height.

**On the editors and the series page** the card is `Newsletter sign-up`, a
standard bento card after Notifications (FAQs on the series page). One block
per connection, its team's name a `.uc-subhead`, a 1px `--p-border` rule
between two. The tick is `.uc-check`; the audience a standard select; the tags
the categories' chips with "+ Add tag" opening a 320px search box over a
scrolling `.uc-check-grid` (220px at most) and a New tag field with Add.
"Also added:" names the connection's and the series' tags in `.uc-hint`.
Pictures: `.claude/screens/rsvp-stay-*.png` (3.123.0's beside it as
`rsvp-stay-3123-*.png`) and `editor-mailchimp-desktop.png`, `-phone.png`.

### The rest of caladmin on a phone, the users table and Send (3.110.2)

Measured in Chrome by `.claude/release-31102-live.php` at 390px and 430px (and
1280px for the users table and the RSVP list). Every screen below has no
element past the right edge, no sideways scroll and no tap target under 44px
at both widths. Screenshots in `.claude/screens/`, each
`caladmin-31102-<screen>-phone.png` at 390px:

| Screen | Screenshot | What the pass changed |
|---|---|---|
| Dashboard | `dashboard-phone` | Get a form link reaches 44px; the next events table is cards |
| Events list | `events-phone` | the table is cards; the row icons (Duplicate, Remove) and the tick-all reach 44px |
| Pending queue | `pending-phone` | Publish, Dismiss and Restore reach 44px; the fields summary too |
| Series list | `serieslist-phone` | the table is cards |
| A series | `series-phone` | its Copy summary reaches 44px |
| Users and Teams | `users-phone`, `users-desktop` | the new table; What each access level can do reaches 44px |
| Images | `images-phone` | nothing needed |
| Venues | `venues-phone` | Add a venue reaches 44px |
| Organizers | `organizers-phone` | Add an organizer and each Edit reach 44px |
| FAQ Sets | `faqsets-phone` | Create a set reaches 44px |
| Email Opt-ins | `optins-phone` | the table is cards |
| Email Templates | `templates-phone` | every message and variant in the picker reaches 44px |
| Preferences | `prefs-phone` | nothing needed |
| Sign-in, forgot, reset | `signin-phone`, `forgot-phone`, `reset-phone` | Remember me reaches 44px |
| The RSVP list | `rsvps-phone` | the send log is cards |
| The tour on Add event | `tour-phone` | the panel inside the screen, its buttons 44px |

There is no Settings screen in caladmin: the plugin's settings are in
WordPress admin, which WordPress styles.

**Tables as cards.** A table marked `.uc-table-cards` is one card a row below
600px: no heading row, each value on its own line after its column's name in
Helper type, `--p-muted`, 96px wide (`data-label`, set by portal.js from the
heading row), the first cell as the card's title at 16px, a 1px `--p-border`
between cards. The RSVP list, its waitlist and the users table have layouts of
their own and are not marked.

**44px, the rest.** Every `summary` in caladmin, `.uc-icon-action` (44 by 44),
`.uc-link-ok`, `.uc-action-link`, `.uc-tpl-pick`, the events list's tick-all and
the sign-in's Remember me, under the same `(pointer: coarse), (max-width:
600px)` query as 3.110.0's block.

**The users table.** One row a person: name over email in Helper `--p-muted`,
and, on a contributor's row only, a Contributor categories link under them
that opens a row of category ticks on `--p-bg` below; Role and Approval as the
standard select; teams as pills at Helper size on `--p-bg` with a 1px
`--p-border`; Save (`.uc-btn-sm .uc-btn-primary`, at half opacity while off)
and Remove at the right. A search box, 420px at most, sits above the table.
Below 600px a row is two lines: who, then the controls, wrapping, nothing cut
off. **+ Add member** in a team is the outlined control, `.uc-outline-btn`.

**Send in Email registrants** is `.uc-btn-go`, the Publish green. On hover and
on keyboard focus an envelope (`sfaf_icon( 'mail' )`, 16px) opens in front of
the label: width 0 to 16px, an 8px gap, opacity 0 to 1 and an 8px slide from
the left, over 150ms. With `prefers-reduced-motion: reduce` it appears with no
transition and no slide. Bold and Link sit at the end of the token buttons in
the same chip style.

**The tour's Team and access step** comes after Notifications on both editors,
though the card is in the side column.

### Pictures in three places, the upload, the approval question and Set team (3.110.3)

Measured in Chrome by `.claude/release-31103-live.php` at 1280px, 430px and
390px. Screenshots in `.claude/screens/`, `caladmin-31103-<page>-<width>.png`,
taken after the probe has run (the picker open, a refused file's sentence
showing): `edit`, `add`, `images`, `imgseries`, `imgother`, `imgsub`, `pending`,
`events`, each `-desktop`, `-wide` and `-phone`.

**The editor's picker, two groups.** One list: the series picture row, then
**Series pictures**, then **Other images**. A group's name is the Field label
step, 13/600 at 1.45, in `--p-muted`, with a 1px `--p-border` hairline above and
10px over it; no box per group. An empty group says so in one line, 13px muted
("Choose a series to see its pictures.", "No other images yet."). Above the list,
on one row that wraps: the search box (`.uc-picker-filter`, growing from 220px)
and **Show active images only**, 13px, the standard tick. Both appear only once
the script is live, like the search box before them.

**+ Upload a picture for this event** is the outlined control, `.uc-outline-btn`
(1px `--uc-accent-text` edge and text, `--uc-band` on hover), 10px under the
picker, its file input hidden inside it and the 2px accent ring on the label
while the input has focus. A refusal is `.uc-field-error` under it. The size line
under the block now reads the rule's own sentence, bold.

**The Images screen.** The filter row takes the place select, the search box
(320px at most) and the active tick, then Show. Each card carries its place as a
pill under the picture: Helper 12px, `--p-text` on `--p-bg`, 1px `--p-border`,
99px radius, 2px 8px. **Active** is the same pill in the success pair,
`--p-ok-ink` on `--p-ok-tint` (6.08:1). A submitted card is the picture, its
pill, its file name and one line naming its event, with no controls.

**The approval question** is a section of the approval panel under a hairline:
"Where does the picture go?" as the field label, the picture at 160px wide,
16:9, 6px radius, then the two choices as standard radios with the series select
(280px at most) indented 24px under the first.

**Set team** is a `summary.uc-outline-btn` on its own row of the events list's
bulk bar; open, the Team and access choices sit on `--p-bg`, 12px 14px, 10px
radius, people wrapping in rows, and the primary **Set team on N events** under
them.

**Slug** is a standard text field with one hint, under Name on an organizer, a
category and a series. A list of slugs that are not their names is the amber
`.uc-field-note-attention` line at the top of its section, the same mark and
colour as every other step-in-the-job note.

**44px, more of it.** Under `(pointer: coarse), (max-width: 600px)`: an Images
card's tick and a tag's x, the editor's picture Remove and a chip's x reach 44px
with an absolute `::after` hit area, the "?" buttons' method, so nothing changes
size; the upload control and both active ticks have a 44px minimum height.

### Pins, the PDF, three detail lines, a reviewer's Pending (3.111.0)

Measured in Chrome by `.claude/release-31110-live.php` at 1280px, 430px and
390px: the sidebar and the list with a pinned event, the event page with an
attachment and the three detail lines, both public forms, Edit event and a
reviewer's Pending. Screenshots in `.claude/screens/`,
`release-31110-<page>-<width>.png`.

**Featured** is the Cancelled label's shape in the teal ink: Montserrat 12/800,
0.04em tracking, uppercase, `--uc-teal-text` (5.4:1 on white), a block above the
title of the sidebar row, the list row or the compact card. The word carries it;
no tint, edge, badge or icon is added, because DESIGN.md's decoration rule keeps
colour where colour is the sole carrier, and here the word is.

**The attachment button** is the secondary action button, `.uc-actionbtn-secondary`:
1px `--uc-teal-text` edge and label on white, the teal fill on hover, Register's
height (34px on a desktop, 44px under the phone rule). Under the description on
the event page, 20px above it; under the byline on a list row, 8px above it. It
wraps rather than running off a narrow column.

**Cost, Ages and Contact** are three more lines of the event card's fact list,
each with its word in 700 before the value in the value's own colour, after the
place. Nothing else changed in the list.

**No count.** The capacity bar and its line are gone from the event card; the
card is the button alone. A list row's note says "Full" in the note's existing
style, and nothing when there are places.

**The Attachment control** in Event details is the picture upload's outlined
label, `.uc-outline-btn.uc-image-upload` with the file input hidden inside it,
"+ Upload a PDF" or "Replace the PDF", then the rule's sentence as a hint and a
standard text field for the label. A chosen file is named in a hint under it.

**A reviewer's Pending** is the queue's own row with no tick, no edit link and
no manager panel: the picture, the title and its badge, the meta line, "Read the
description" as a standard disclosure, and Approve and Reject with their
dialogs. **To review** on the dashboard is a stat card that is a link: the
accent number and label, the card's edge turning `--uc-accent-text` on hover and
focus.

**The Notifications card, registrations elsewhere**, is one `.uc-hint` line in
place of its fields, nothing else; the fields are hidden, not removed.

**The generator's Pin an event** is a search box over a list of upcoming events,
220px tall at most and scrolling, one standard tick per event with its date at
the right of the row.

### Tag pills, two more dropdowns, Multi-day and On closed days (3.112.0)

> **SET ASIDE IN 3.113.0** with the rest of 3.112.x (`PROJECT.md` 8). None of
> this is on screen until the release that brings each part back; it is kept
> because it is the design that release will ship.

Measured in Chrome by `.claude/release-31120-live.php` at 1280px, 430px and
390px: the filter bar with all three dropdowns, each opened in turn, an event
page with pills, Edit event with Multi-day ticked, and Pending > On closed days.
Screenshots in `.claude/screens/`, `release-31120-<page>-<width>.png`.

**What's included and Location** are the Organizers and groups control with one
list: the same trigger, the same panel at its 340px single-column width, the
same option rows with the quiet count. They sit after it on the bar, in that
order, and wrap with it. **Under `pointer: coarse` all three now take 44px**:
the trigger, every option row (12px above and below) and Clear all, which moves
to the panel's corner to make the room. The who control had been missing from
that rule since 3.85.0.

**A tag pill is the neutral pill**: `--uc-text` on white inside the
`--uc-border-strong` hairline, Montserrat 12/600, 3px 10px, fully round, the
teal text ink on hover and focus. **It carries no category colour, because a
tag is not a category**, and a category chip beside it must stay the only thing
on the row with a hue. On the event page the pills sit under Hosted by, 8px
below it; on a list row under the meta line, 6px below. They are inline links,
like the category chip, and are held to 24px rather than 44px.

**A date range** is the date line's own type, "Oct 24 to 26, 2026", short month
names as AP style has them, never a dash.

**Multi-day event** is a standard tick under the Date row. Ticked, End date
appears beside Date in the same two-column row (stacking on a phone like every
row in the card), and Repeats is hidden. The swap is `:has()`; without it all
three show.

**Replies go to** (set aside with 3.112.x) was the notification picker's closed
row and panel; 3.129.0 built it again as a searchable box ("The Notifications
card", above).

**On closed days** is the queue card with its band ("ON CLOSED DAYS" and the
yellow count): per row, the event as a teal link in 600, then "Tuesday, November
3, 2026, closed for Thanksgiving" in the muted ink, then **Keep**, the secondary
grey button, and **Cancel**, the danger button. They wrap under the text on a
phone. Nothing in it is a new colour.

### The centred dialogs, and Tags built as Categories (3.112.1)

**One dialog for Cancel event, Delete and a tag's Delete**, on the confirm
dialog's surface (`.uc-confirm-modal`): white, 12px radius, the raised shadow,
the `--p-scrim` dim. Wider than a confirmation because it holds a form:
`min(560px, 100vw - 32px)`, its panel 22px 24px 20px, and never taller than the
window less 48px, scrolling inside.

| Part | Values |
|---|---|
| Title | Section, 20px/700 `--p-text`, at two classes (`.uc-dialog-panel .uc-dialog-title`), because `.uc-portal h2` is (0,1,1) and set it at 16px under a 15px lead |
| Lead | 15px/400 at 1.5, the irreversible part said plainly: "This cannot be undone." |
| Choices | the cancel card's existing radio blocks, unchanged; Which dates? first |
| Actions | right-aligned, 10px apart, 18px above: Keep (the secondary grey) then the button that acts: amber `.uc-btn-caution` for Cancel this event, red `.uc-btn-danger` for Delete |

**Keep has the focus when it opens**, so Return keeps. With no script the panel
is drawn in the page as a card (1px `--p-border`, 12px radius, 18px 20px) under
the row it belongs to, and Keep, which only closes a dialog, is hidden.

**Tags is the Categories section, row for row** (set aside in 3.113.0 with Tags;
the dialogs above shipped in 3.113.0 on Edit event): the fold card with "N TAGS" in
its band, the hint, `.uc-cat-row` rows with Rename and Archive as the small
secondary button and Delete as the red text link, and the new-tag form in
`.uc-cat-new` with Add tag the primary yellow in its own action row, 14px under
the field. `component-sweep.php` holds every screen to this (CLAUDE.md 7).

### The language tag, the RSVP count and Text registrants' count (3.135.0, the count a pill from 3.136.0)

Built from components already on the page; nothing here is a new colour.

| Part | What it is | Values |
|---|---|---|
| EN or ES | `.uc-lang-tag`, the `.uc-texts-mark` pill, after the name on the RSVP list, its waitlist and both recipient lists | 12px/600, `--p-muted` on `--p-bg`, `--p-border` edge, .04em tracking; "English" or "Spanish" for a screen reader |
| 0 RSVPs, 1 RSVP, 12 RSVPs | the Events list's RSVP cell, `.uc-rsvp-pill` (3.136.0): the status pill's shape with a 14px `person` icon, always with its number; a link to the list for whoever may open it, plain text for anyone else; a dash where the event takes none here | 12px/600, 4px by 10px, 99px radius, `--uc-band` #E8F9FA with `--uc-accent-text` ink, 4.94:1; the link's hover #D9F2F4 with #0C666F, 5.71:1; 26px tall |
| 0 of 600 characters. By text, about 1 piece. | `.uc-hint.uc-tr-count` under the message box | the hint's type |
| What can I send by Text and WhatsApp? (3.141.0) | a closed `details` under the count, the chevron then the words | 13px/600 `--uc-accent-text`; open, a `--p-border` box, 8px radius, 12px by 14px |

### Should they be told?, Series & Categories, the series People (3.140.0)

Built from components already on the page; nothing here is a new colour.
Measured in Chrome by `.claude/release-31400-live.php` at 1280px and 390px.

| Part | What it is | Values |
|---|---|---|
| Should they be told? | the notify dialog, `.uc-notify-quiet-back`, 620px wide on a desktop | one row: Back to the form, the quiet `.uc-action-link`, at the left (`margin-right: auto`); Save without telling them, R; Save and email them, `.uc-btn-go` #15803D. At 600px and under the two buttons stack full width, the outline first, and the link sits centred under them |
| A meeting link change | a row of the dialog's change list with one value, no strike and no arrow | "Meeting link", then Added, Removed or Changed |
| Series and Categories | `.uc-view-tabs`, Pending's tabs, the count after each name | the tab is in the URL (`?tab=categories`); no list folds on either |
| + New series, Create a category | the primary, green from 3.141.0, `.uc-btn-sm`, at the right of the section head (`.uc-section-head-act`) | under the heading and its line on a phone |
| The series search | `.uc-filters-bar` in the card, over the table; `data-uc-filter` narrows the rows as you type, `?q=` without a script | "No series match." in `.uc-empty` when nothing does |
| A category's line | `.uc-muted` under the name | "Pink, hand · 225 events" |
| Slugs that are not their names | the attention note, at the foot of the Series tab, for calendar admins only | unchanged |
| People, on the series page | `.uc-rcpt-more` `details`, closed: "People", the count in `--p-muted` 400 ("1 chosen"), the chevron | the boxes under it, 6px apart; the count follows the ticks |

### + New Event, the team rule, the creator line, one arrow (3.141.0)

Built from components already on the page. Measured in Chrome by
`.claude/release-31410-live.php` at 1280px, 430px and 390px.

| Part | What it is | Values |
|---|---|---|
| + New Event | the Events page's main action, `.uc-btn-primary.uc-btn-new-event`, a 20px `calendar` icon before "+ New Event" | 16px/600 (the subhead step), 12px by 22px, 10px gap, `#15803D` with white; 51px tall where the next primary is 32px |
| Its hover | the button rises 1px with a soft green shadow, the calendar tips -10deg and grows 8%, over 180ms; focus does the same | **reduced motion: only the colour changes**, the transition names no transform |
| A team before saving | Add event, somebody on several teams or none: "Choose a team before saving." in `.uc-hint` under the choices; pressing Save draft or Publish with none ticked shows "Choose a team." in `.uc-field-error` and moves to the first team | no asterisk: the editor's * means "required to publish", and this is required to save |
| The creator line | Team and access's first line, `.uc-access-organizer`: the creator's name in 600, what they did in `--p-muted` | "Eli One created this event.", "Pat Reed asked for this event on the staff request form.", "Imported from EveryAction."; who can always edit it on a second line only when a reassign has made that somebody else |
| One arrow | `:where(summary:has(> .uc-disclosure-chevron))` takes `list-style` and `::-webkit-details-marker` away | zero specificity, so a summary that styles its own marker still wins; **the Pending queue's import panel does (`list-style: revert`) and still shows two, reported in 3.141.0 and left on the brief's "nothing else"** |
| Add a venue | the add toggle on Venues | `.uc-venue-new > summary` set teal ink at (0,1,1) over the toggle's (0,1,0): teal on yellow before, teal on green would have been unreadable; the wrapper rule keeps only the cursor now |

---

## 5. CSS discipline

Six separate defects where a rule was correct and never reached the screen.
These are not style preferences; they are the failure modes this codebase
actually has.

### Verify against rendered output, not against the rule you wrote

A verified change is not a verified outcome. `git log -S` answers "was my edit
applied". It does not answer "why does this still look like that". Start from
the element as rendered: its classes, its attributes, its inline styles. Then
ask what could produce the effect **by any mechanism**.

### One class loses to one class plus one type

`.uc-portal a` is (0,1,1). `.uc-nav-item` is (0,1,0). The second never wins.
This has bitten four times: the sidebar nav rendering at 2.30:1 for two
releases, the embed heading losing its margin, padding and hairline, the
thumbnail losing its aspect ratio, and the public calendar's filter pills
losing `border-radius: 99px` to a reset's `0`.

Host-proofing resets must be scoped as `.root element`, which is exactly the
shape that outranks a bare component class. When they collide: raise the
component to two classes, or drop the base rule to zero specificity, whichever
matches intent.

### Baselines go at zero specificity with `:where()`

A catch-all must always lose to a class rule. `:where()` contributes zero, so
`:where(.uc-portal) a` is (0,0,1) and anything naming a color of its own wins by
naming it once. Written `.uc-portal a` the same rule repainted nine components.

Two constraints on such a rule: never put `display` in one blind, and key it on
what the thing **is** rather than on a class somebody must remember to add.
`[class*="-actions"]` follows the naming convention already in use, so a row
added tomorrow is spaced the moment it is named.

### Watch shorthand

`background: #fff` resets `background-image` to `none`. That deleted
WordPress's select arrow while `appearance: none` stayed, leaving a white box
that happens to open a menu. A fully styled control can still lose an
affordance, and no container audit finds it, because nothing is unstyled.

### A visual element may not be CSS at all

The sidebar stripe was `<div class="uc-compact-accent">`, absolutely positioned,
with its color written as an inline style in PHP. The stylesheet only sized and
placed it. Every search for `border-left` came back clean and every one of those
searches was answering a question about the wrong thing. Check the renderers for
an element that **is** the effect.

### `container-type: inline-size` erases the element's intrinsic size

**Never put `container-type` on an element whose width can come from its
contents, and an embed handed to other sites can never guarantee it will not.**

`container-type: inline-size` is not only a way to ask questions. It applies
**size containment in the inline axis**, and size containment means the
element's intrinsic sizes are computed *as if it had no contents*. Its
min-content and max-content contributions both collapse to whatever its own
border and padding come to.

That is harmless when the width arrives from the parent, which is the case
everybody tests. It is fatal when the parent sizes itself from its contents,
and there are more of those than you think:

- a table cell
- a float
- an `inline-block`
- a flex item, or a grid track sized `auto` / `min-content` / `max-content`
- an absolutely positioned box with no width

3.24.0 put `container-type` on `.uc-sidebar`, which lives inside whatever
markup a host page happens to have. On the live test page that was a table.
The card's min-content contribution fell from about 150px, a 60px thumbnail
plus the longest word in a title, to 30px of border and padding. Every column
in that table collapsed, every card fell under the 240px breakpoint its own
container queries used, and the thumbnail disappeared from all four columns
including the one labelled 400px. Nobody could reproduce it from the CSS,
because the CSS was correct: the element it was measuring had been erased.

Two remedies, and pick by whether the element needs to be a container at all:

- **It does not.** Take `container-type` off and make the component reflow
  intrinsically, with `flex-wrap` and a declared basis on the column that
  should win. That is what the sidebar row does now, and it cannot be defeated
  by any parent, because it asks nothing about width.
- **It does.** Keep it and give the element a definite `min-width`. A definite
  `min-width` does contribute to intrinsic sizing, so the parent has a floor to
  size from again. `.uc-calendar` carries `min-width: 260px` for exactly this,
  and it overrides the general rule that these blocks never enforce a minimum:
  without it the block does not get cramped, it gets destroyed and takes the
  host's layout with it.

### A floor nobody declared is a floor nobody chose

**Every block handed to a host page states its own `min-width`, whether or not
it is a query container.** The containment case above is the dramatic one. The
quiet one is a block with no floor at all: in a content-sized parent the browser
still asks it how narrow it can be, and it still answers. `.uc-sidebar` answered
196px, which was the longest word in its heading plus the one date span carrying
`white-space: nowrap` plus 30px of border and padding, in whatever face the page
had loaded. Nothing about that number was a decision, and shortening the heading
would have moved it under the width the readme publishes as supported. It
carries `min-width: 200px` since 3.24.2, which is the published number.

**A floor is not a way to make a parent honour a width it has not got, and
raising one makes that case worse.** Four columns asking 180 + 220 + 280 + 400
are asking for 1080px; in a 700px content area the auto table algorithm has
nothing to distribute and pins every column at its floor, so they all render
identically. That is arithmetic. Measure it across page widths before treating
"all the columns are the same" as a fault in the block.

### An `<img>` is the one element a host page is certain to have a rule for

**Never let a picture's fill depend on `width` / `height` when the same slot can
hold a `<span>`.** The sidebar row's placeholder is a span, which no theme
targets, and its photograph is an `<img>`, which every WordPress theme targets
with some form of `img { width: auto; height: auto }` for responsive images. A
component rule at `(0,2,0)` outranks a bare `img` and loses outright to the same
rule carrying `!important`, and when it loses the picture falls back to its
intrinsic size. A 150px crop in a 210px band is not obviously a cascade problem
when you look at it: it looks like a small picture, and the band around it
measures perfectly correct.

The remedy is layout, not specificity: make the slot a flex container and the
media a flex item that grows and stretches, so the used size comes from flexing
and `align-self` rather than from properties on the element. That holds against
rules nobody has seen yet, which `!important` does not.

**And when two things share a slot, test both with the difference intact.** The
probe that cleared this pair in 3.24.1 used a 1x1 GIF as its photograph. An
image with no intrinsic size fills any box whatever the cascade does to it, so
the one property that distinguishes an `<img>` from a `<span>` was the one the
probe had removed. It measured the band and never the picture inside it.

### The shape of the error, which is worth more than the rule

The comment above that declaration read **"SAFE, BECAUSE OF WHAT IS NOT IN
HERE"** and then reasoned, carefully and correctly, about absolutely positioned
descendants: containment makes an element their containing block, so every
absolute box inside was traced to a nearer `position: relative` ancestor and the
RSVP modal was confirmed to live on `<body>`. All of that was true. None of it
was about size.

**One mechanism was verified, the element was declared safe, and the conclusion
was generalised to a mechanism nobody had checked.** That is the same move as
citing `git log -S` to answer "why does this still look like that": real
evidence, answering a question next to the one being asked. When a property
brings several behaviours with it, the checklist is the behaviours, not the one
that came to mind. Write down which ones you checked, so the ones you did not
are visible as a gap rather than covered by the word "safe".

The corollary for published numbers: **`readme.txt`'s minimum widths are
measured, not calculated.** 3.24.0 derived them by arithmetic and shipped a
220px sidebar minimum in the same build that made the thumbnail vanish below
270px. `.claude/embed-width-probe.html` renders every mode at eleven widths in
three kinds of parent, including a table cell and a flex item, and prints what
it measures. Run it before changing a published number.

---

## 6. Surfaces

| Surface | Canvas | Body face | Notes |
|---|---|---|---|
| Public calendar | white on `#F7F8FA` | Merriweather | Rendered into sfaf.org |
| Embedded blocks | white card, own border | Merriweather | Inside a host page we cannot see; state every property |
| `/caladmin` portal | `#F5F6F7` | Montserrat | Staff tool, Montserrat throughout |
| Portal sidebar | `#373433` | Montserrat | Contrast logic inverts here; see teal |
| caladmin's Analytics | white | Benton Sans, Montserrat, Arial | The report style, below: the one exception to caladmin's look |
| WordPress admin | core | core | Core's `input[type=text]` is (0,1,1), so `:where()` does nothing; scope to our own roots |

An embedded block renders inside somebody else's page. Every property is stated
including the ones that look like defaults, because an `h3` in a host theme
routinely arrives with a serif face, a border, uppercase, letter-spacing, a top
margin and a color of its own.

### The report style: Analytics, and nothing else (3.154.0)

**Analytics is drawn in the report style, the one exception to caladmin's
look.** Its authority is `SFAF-Report-Style-Guide.md` beside this file, taken
from the SFAF Chat plugin's Insights page so the two reports match, and it is
followed exactly there: its colors (ink `#373433` and Yellow carry the page,
red marks gaps, green marks actions and good outcomes, and its hairline
`#dcdad8`, track `#efeeec` and muted `#625e5c`), its type (Benton Sans, then
Montserrat from `admin/fonts/`, then Arial), its layout and components, the
9.5 degree chips, square corners, flat color, bars in plain HTML, the
`sfaf-cal-` prefix and its print rules. **None of it reaches another screen**,
and none of caladmin's components (`.uc-section`, `.uc-card`, the teal accent)
goes inside the report. **Save view as PDF stays a green main action**
(section 1), and links inside the report are ink, not teal.

Where the calendar departs from the guide, and why:

- **Column counts are written upward on a screen under 782px**, where the
  guide hides them, because the brief keeps every number visible. On paper
  they stay flat, and every month is labelled, though a letter page is
  narrower than 782px too: the upright rule is `@media screen` only.
- **A split part under 9% leaves its number to the key** under the bar,
  which always carries it; the part is too narrow to hold it.
- **Meters and split bars have "Show as table" too**, as the bar lists and
  the trend do, hidden on paper.
- **The guide's print rules name WordPress admin's chrome**; caladmin has none
  of it, so on paper they hide caladmin's sidebar, page head and flash
  messages, and stop caladmin's own entrance animation, which otherwise
  printed the masthead mid-rise.
- **Motion** is the calendar's, not the guide's: counts, growing bars and
  columns, sections fading up, a highlighted row with its exact figure. Under
  a second, keyed on `html.uc-anim` so `data-uc-motion` and reduced motion
  switch it off, never on paper.

---

## 7. Email

**An email is not a web page and the rules do not carry over.** Outlook on
Windows renders with Word's engine. There is no flexbox, no grid, no reliable
`border-radius`, and a stylesheet in `<head>` is unreliable across clients
generally. Everything below is enforced by `.claude/email-render-test.php`,
which builds every message and fails on any of it.

- **Tables for layout, inline styles for everything.** A div with modern CSS
  renders as a stack of full-width blocks in the client a large share of these
  recipients use. The only `<div>` in a message is the hidden preheader.
- **600px, stated twice**: `width="600"` for Outlook and `max-width:600px` for
  everyone else.
- **The banner is the header.** No yellow rule under it: the band would be a
  second header competing with the first, and yellow means "act on this", which
  a stripe does not. It carries real alt text, because many clients block
  images and the message has to read without it.
- **Every message has a plain-text alternative.** Not optional. A text-only
  client shows an empty message without one, and it scores badly with filters.
  The test checks that every fact in the HTML is also in the text.
- **One yellow button per message**, and `#373433` is the only text color on it.
  Links and the outline button are `#0E7680`. An online event's Join the event
  is the yellow; Add to Google and See the event page after it are outlined
  (3.135.0, `SFAF_Email::has_primary()`). The palette is closed, and the
  test rejects any hex outside it.
- **A picture of the event does not go in.** Two large images push the date,
  the time and the address below the fold on a phone, which is the part
  somebody opens the email to re-read, and half the imported events have no
  photograph and would render a flat color block.

**Delivery is somebody else's job.** Everything goes through `wp_mail()` and
stops there. The site has a Postmark plugin that overrides `wp_mail()`, so no
SMTP layer, no transport and no second delivery path may be added here.

**The one thing that cannot be checked from here.** WordPress attaches a
text alternative by setting `AltBody` on the `phpmailer_init` action, and a
plugin that replaces `wp_mail()` outright and talks to an HTTP API never
constructs PHPMailer, so the action never fires. Whether a `text/plain` part
survives on this site is a fact about the transport, visible only in a
delivered message. Automation > Send a test email exists to answer it.

### Copy

Per the SFAF editorial style guide: short sentences, strong verbs, active
voice, second person, warm rather than stuffy, person first. Straightforward
beats creative in a subject line.

**SFAF uses the serial comma.** "Monday, Wednesday, and Friday". Two items take
no comma. The list-joining helpers are the place this is decided, not the call
sites: `SFAF_Recurrence::join_words()`, `SFAF_Sources::field_phrase()`, and
their mirrors `ucJoinWords()` and `phrase()` in `portal.js`. Change one, change
its pair, and the recurrence cross-check will tell you if you did not.
