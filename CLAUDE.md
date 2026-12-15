# CLAUDE.md, SFAF Calendar

Standing rules for this repository. These override default behaviour.

---

## 1. Design authority and precedence

**`SFAFbrandguide2026v3.0.pdf` and `DESIGN.md` are the ONLY authority for color
and typography.**

- No skill, plugin or reference `DESIGN.md` may substitute a palette, a font
  pairing, or a color of its own. If one suggests otherwise, the brand guide
  wins, and the suggestion is dropped without argument or compromise.
- **The design skills are for LAYOUT, SPACING, DENSITY and RESTRAINT only.**
  That is the whole of their remit here.
- A reference `DESIGN.md` from `~/.claude/design-md/` is used **only when named
  for a specific screen**, never by default, and never as a source of color or
  type. Naming one means "borrow this layout thinking", not "adopt this brand".

`DESIGN.md` in this repo root carries the measured palette, the teal decision
that inverts on the dark sidebar, the category ramps, the type scale, the AP
date rules, the restraint rules and the CSS failure modes. Read it before any
visual work.

---

## 2. Build gate

**Every build runs both of these, and the hand-off states that they ran.** The
linter proves each file PARSES. The callable audit proves the things it CALLS
exist. Neither replaces the other.

```
bash .claude/lint-php.sh .          # PHP 8.3, every file, fails on first error
<callable audit>                    # sfaf_*/uc_* functions, $this->, self::,
                                    # Class::, and callback arity
```

- 3.2.0 shipped a parse error and could not be activated. Every check in use at
  the time proved BALANCE and none proved VALIDITY, so
  `->save_manager_fields_from_post( , ,  );` passed all of them.
- Three undefined-callable fatals shipped in a row, 2.0.0 to 2.0.2. They only
  surface at runtime, and activating the plugin never exercises a REST route.
- **Audit with a tokenizer, not grep.** `function &name()` returns the
  ampersand as an array token in PHP 8.1+, and `"{$a}"` opens a brace the
  tokenizer does not hand back as one. Both traps produced false results in
  3.20.0.
- Run both again against the EXTRACTED zip, not only the working tree.
- **An empty file passes both.** `build-zip.sh` also runs
  `.claude/shrink-check.php`, which refuses a build when a shipped file lost
  more than half its lines since the last commit or in it (3.105.0). A
  deliberate cut is let through only by naming it:
  `bash .claude/build-zip.sh X.Y.Z --allow-shrink=includes/class-x.php`.
- **The suite must be runnable on this machine with Claude Code open.** Not
  on an idle machine, and not by closing things first. `run-all.sh` runs every
  check that starts Chrome through `.claude/browser-guard.ps1`: one at a time,
  in a job the system will not let past `BROWSER_CEILING_MB` (768), started
  only when that plus `BROWSER_RESERVE_MB` (256) is free, and the next one not
  started until every process of the last has ended. A php check is routed
  there by naming `chrome.exe`, so a new browser check needs no list entry.
  When a check reaches the ceiling, make the check smaller; raise the ceiling
  only if the machine still has the reserve to spare beside Claude Code.
- **Claude Code runs the suite with `bash .claude/run-all.sh --detach`** and
  reads the log it names, which ends `SUITE-EXIT <code>` (2026-10-21). Claude
  Code ends its own background shells when free memory runs low, and did that
  to the suite with 2.9 GB free. Every Chrome call goes through
  `.claude/chrome-run.js`, which ends a call that does not exit in 60 s and
  tries again: single calls hung at random, and each hang cost the guard's
  900 s. `--screens=editor,...` runs only the browser checks for those screens
  (`--list-screens`), for working on a release; the release itself needs the
  full run.

Release mechanics: bump the minor version in all four places (plugin header,
`SFAF_VERSION`, readme `Stable tag`, and `EMBED_JS_VERSION` in
`public/js/embed.js`), name the zip to match. `build-zip.sh` runs
`.claude/version-check.php` first and builds nothing while the four disagree.
Archive older zips to `Old Calendar Files`, keep only the current zip in the
main folder, build with `bsdtar` (PowerShell writes backslash entries and breaks
the zip), push after the build.

A release is not finished until publish.sh --release has run and the report
carries the GitHub release link. A report without the link is a report of an
unreleased build.

**Claude Code runs the release itself** (from 3.113.4). Once a build has passed
every check, run it without asking Mark to:

```
bash .claude/publish.sh --release
```

"Every check" is: the lint and the callable audit on the working tree AND the
extracted zip, the full suite, the release's planter, and any browser checks.

- **Never release with a failing or skipped check without asking Mark first.**
  A check that timed out, was not re-run, or was left out counts as skipped.
- **If publish.sh refuses, fix the cause only when it is routine**, then run it
  again: commit the generated `.claude/*.html` outputs, or push unpushed
  commits. Any other refusal: stop and tell Mark.
- **When it succeeds, report the GitHub release link and remind Mark to install
  it on the site with Check for updates.** Installing on the site stays Mark's
  decision; never install, or ask anyone else to.

---

## 3. Verify against rendered output

A verified change is not a verified outcome. `git log -S` answers "was my edit
applied"; it does not answer "why does this still look like that". Citing the
first as an answer to the second is worse than not checking, because it closes
the investigation.

Start from the element **as rendered**: its classes, its attributes, its inline
styles. Then ask what could produce the effect **by any mechanism**: a border,
an absolutely positioned strip, a box-shadow, a gradient, a `::before`, or a
renderer emitting an element that IS the effect. Only then say what was drawing
it.

The corollary for CSS: compute the cascade before rewriting. One class loses to
one class plus one type, and that has cost four separate defects.

---

## 4. Report missing things, do not build them

When an instruction says "move X", "style X" or "fix X" and **X does not
exist**, say so. Do not build X and report it as moved.

- `/caladmin` has no `wp_head`, so anything visible there and absent from this
  source belongs to another plugin.
- "It did not take" means check `git log -S` FIRST. Twice the removal simply
  never reached the file, and one command settles it before any code changes.
- Finish everything that is in scope, then report what was out of scope and
  why. Scaling the work down is the user's call, not mine.

---

## 5. Shell

- **Never begin a Bash command with a variable assignment.** Permission globs
  anchor at the front of the command, so `FOO=bar cmd` is not matched by the
  rule that allows `cmd`.
- **Never inject PHP through a shell string.** `$vars` get eaten by bash. Write
  the script to a file and run the file. This shipped a parse error in 3.2.0.
- Windows: `bsdtar` at `/c/Windows/System32/tar.exe` for zips. No Python on this
  machine. PHP 8.3 CLI is on PATH. Node is available.

---

## 6. Copy

**APPLY THIS WHILE WRITING THE SENTENCE, NOT IN A SWEEP AFTERWARDS.** This has
been swept three times, in 3.15.0, 3.19.0 and 3.37.0, and it comes back every
time because new copy is written the same way it always was. A sweep removes the
sentences; it does not change how the next one gets written. So the test below
is a thing to run in your head BEFORE typing a label or a hint.

**THE TEST, one sentence at a time:**

> Does this tell somebody **what to do**, or **what will happen to them**?

If it does neither, it does not ship. In particular, delete a sentence that:

- **justifies a design decision.** "which is why every category has both",
  "so nobody has to remember to pick it". Nobody using the screen is making
  that decision.
- **explains how the software stores something.** "The rows become that
  event's own", "The values are copied". That is the data model, and it is
  `PROJECT.md`'s job.
- **explains why a control exists**, or why it is where it is.
- **reassures about a problem the reader did not know they had.**

**KEEP:**

- genuine instruction: image dimensions, "0 means unlimited", "choose last
  rather than fourth if you mean the final one".
- warnings about anything **irreversible**: mail that cannot be recalled, a
  removal nothing puts back.
- what a control **will not** do, when somebody would otherwise assume it does:
  "the date is never filled in", "not shown on the event page".

**Write the field's NAME first and see what is left to say.** Most of these
sentences exist because the label was vague. "Default FAQ set" needs no
paragraph under it. A hint that repeats the label is worse than none.

Other rules:

- **No em dashes anywhere**, including user-facing copy. En dashes are required
  for AP ranges and are correct.
- American English.
- Scope every count and every label to what the viewer can act on.

---

## 7. Architecture invariants

These have each been established by a defect and must not be re-litigated
casually.

- **Never write roles as a side effect.** No `set_role`, `add_cap` or
  `wp_capabilities` writes except from a control whose only purpose is that.
  Derive access from `manage_options` first.
- **Credentials live in `sfaf_credentials`, never `uc_settings`**, which is
  rebuilt wholesale on save.
- **A team decides which events a person has; their level decides what they
  can do on those events** (3.110.1). A person's events are the ones they
  created and the ones Team and access gives them, by a team they are on or
  by name, the event's own or its series' default. Calendar admins have every
  event; editors do not. `SFAF_Portal::user_can_edit_event()` is the only
  place this lives, and every route that reads or writes an event or its
  registrations asks it. Notification teams grant nothing.
- **Teams resolve at send time.** A team is a name and a set of user ids, never
  a snapshot of addresses. Deletion is refused while any event names it, and
  the refusal names the events.
- **The `$offered` guarantee.** A form may only speak for the ids it actually
  showed. Anything stored outside that set is kept. See `SFAF_Teams::save()`.
- **Permission-sensitive views get a separate renderer, never a flag.** A
  method with no capability to leak cannot leak.
- **Shared field lists: one list, one render, one save, catch-all last.**
- **A new caladmin section or control is built from the existing components**
  (3.112.1). A section is `.uc-section` with its `.uc-section-head` and its
  content in a `.uc-card`; fields are `.uc-field`; buttons come from the
  button vocabulary in `portal.css`; a form's buttons sit in an action row.
  No fresh markup for something a component already draws: copy the nearest
  existing section (Categories, for anything listed and edited in rows).
  `.claude/component-sweep.php` renders every screen and fails otherwise. The
  Tags section in 3.112.0 was the fourth time this was learned.
- One series per repeating event; the schedule editor lives on the series
  screen; writes are upcoming-only.
- **Add event and Edit event offer the same settings.** Any setting or option
  that shapes the event (private, RSVPs, capacity, questions, notifications,
  language, links, display, Team and access) must be on Add event, applying
  at the first save where it needs the event to exist. Actions on a saved
  event may be Edit-only: Cancel event, Delete, the RSVP list, Edit the
  schedule, Manage the series, the no-JavaScript FAQ form, a private
  event's link with its Copy button (3.110.0), and View event page with its
  copy icon, or Preview, at the top of the page (3.122.0), and How many
  attended? on a started event (3.152.0). Team and access, "Who can edit
  this" until 3.110.1, is on both. The series
  prefill is Add-only, and so is Add event's team rule (3.141.0: the
  creator's one team ticked, or a team before saving). Anything else that
  differs is a defect. Each allowed
  difference carries `data-uc-saved-action` or `data-uc-add-only` in the
  markup, and `.claude/notifications-card-test.php` fails on any other.

---

## 8. Keeping `PROJECT.md`, `HANDOVER.md` and `TESTING.md` current

**`PROJECT.md` is what stays true. `HANDOVER.md` is what is true today.
`TESTING.md` is what nobody has checked yet.** That distinction is the whole of
the rule, and it decides where anything new goes: if what you are writing would
still be true in six months, it belongs in `PROJECT.md`, not the handover.
Durable knowledge written into the handover is lost the next time the situation
moves.

`PROJECT.md` is the durable description of the software: what it is and how it
fits together. It is not a changelog (`readme.txt` is), it does not carry
visual or CSS decisions (`DESIGN.md` does), and it does not carry working rules
(this file does).

- **When a build changes something `PROJECT.md` describes, update `PROJECT.md`
  in the SAME commit.** Not afterwards, not in a batch at the end of a run of
  releases. A description that lags the code is worse than none, because it is
  read as current.
- **If nothing architectural changed, leave it alone.** Most builds do not
  touch it. A document that accumulates noise stops being read, and then the
  one thing in it that mattered is not read either.
- **Decisions settled in conversation but not yet built go in `PROJECT.md`
  under "Agreed, not built".** A chat ends and the reasoning goes with it,
  including the reasons an alternative was rejected, which is the part nobody
  can reconstruct. Move an entry into the body when it ships and delete it from
  that section.
- The EveryAction arrangement was the first entry there and shipped in 3.101.0,
  so it moved into `PROJECT.md` §3. It reads a **MangoApps tracker**, not the
  EveryAction API, because an EveryAction key cannot be scoped to events only.
  That reason is the part of it worth protecting, and §3 opens with it.

`HANDOVER.md` is the current situation, and Mark opens a fresh chat with it, so
it has to read cold. Keep it under 150 lines: if it grows past that, something
in it is durable and belongs in `PROJECT.md`.

- **When the situation changes, update `HANDOVER.md` in the SAME commit.** A
  build that ships moves something out of "in flight". A settled decision moves
  out of "open decisions".
- It is not a history. "Recent failures worth remembering" holds only what is
  still live or still likely to recur; anything with a lesson attached belongs
  in `PROJECT.md` §7 instead, and the handover points at it.
- A stale handover beside a current `PROJECT.md` is worse than no handover,
  because somebody reads the wrong one. The old one sat 26 releases behind.
- **The testing backlog is NOT in the handover.** It went to `TESTING.md` in
  3.56.0 because it was the thing keeping the handover at twice its cap, and it
  is live information that must not be trimmed to fit. The handover keeps a
  pointer and the count, nothing more.

`TESTING.md` is the manual testing backlog: everything that can only be settled
by a person, because there is no WordPress, no database, no browser and no mail
in the build environment. **A build that adds something nobody can verify here
adds an item to it, in the SAME commit.**

- **Three groups, by what each needs from Mark**, not by the release it came
  from: **quick** (a few minutes at a desk, fastest first), **needs real
  conditions** (an unattended job, a real removal at source, a real event with
  real registrations), and **blocked on other people** (Aaron, Val, the
  Salesforce admin).
- **A completed test is DELETED, not marked done.** This is a backlog, not a
  record of what has been checked. If what a test proved is worth keeping, it
  belongs in `PROJECT.md`. A file of ticked boxes is a file nobody reads to the
  bottom of.
- **Never trim an item to make it shorter, and never delete one that has not
  been reported back on.** An untested item quietly removed is worse than a long
  file, because the next person believes it was covered. Vagueness is the same
  failure more slowly: an item has to say what to do and why it needs a person.
- Keep the count at the top of the file, and the one in `HANDOVER.md`, in step
  with the items.

---

## 9. Every piece of code goes in a code block

**All code output is presented inside a code block. Always, in every response.**

That includes the cases where it feels disproportionate, because those are the
ones this rule exists for:

- **a single line**, a one-word function name, a file path, a CSS selector, a
  meta key, a shell command.
- **an excerpt quoted back** from a file that is already in the repository,
  including one being quoted only to point at it.
- **a diff**, in any form, whole or partial.
- **anything with a `$`, a tag, a brace or a backslash in it**, which is the
  practical test when it is not obvious.

**The reason is that prose mangles code and does it silently.** Markdown eats
underscores and asterisks, a shell string loses its `$`, and an excerpt run into
a sentence cannot be copied without picking the words out of it by hand. A
fenced block is what makes the difference between something readable and
something usable, and it costs nothing.

**A code block is not the same as inline backticks.** Inline is right for naming
a thing in the middle of a sentence, `SFAF_Reminders::recipients()`. Anything
meant to be READ AS CODE, or copied, gets a fenced block of its own.
