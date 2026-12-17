#!/usr/bin/env bash
# Run every check in .claude and report one line each. Non-zero exit if any fail.
#
#     bash .claude/run-all.sh                    every check: what a release needs
#     bash .claude/run-all.sh --detach           the same, in a process of its own,
#                                                written to .claude/suite-logs/
#     bash .claude/run-all.sh --screens=editor,rsvp-form
#                                                every check that starts no browser,
#                                                and only the browser checks that
#                                                draw one of those screens
#     bash .claude/run-all.sh --browser-only     the browser checks alone
#     bash .claude/run-all.sh --no-browser       everything else alone
#     bash .claude/run-all.sh --list-screens     which browser check draws what
#
# --screens, --browser-only and --no-browser are for working on a release. A
# release still needs one run with none of them (CLAUDE.md 2): a check left out
# is a check skipped, and the summary line says how many were.
#
# --detach IS HOW CLAUDE CODE RUNS THE SUITE (2026-10-21). Claude Code ends a
# background shell of its own when the machine's free memory runs low while the
# session is idle, and it did that to the suite with 2.9 GB of 16 GB free, none
# of it the suite's: Chrome peaked near 370 MB, the guard near 90 MB. The wrapper
# died and run-all.sh carried on orphaned. Detached, the suite is not Claude
# Code's to end. The log is the one line per check, then "SUITE-EXIT <code>".
cd "$(dirname "$0")/.." || exit 1
fails=0
pass=0
skipped=0

MODE=all
SCREENS=''
LOG=''
for arg in "$@"; do
  case "$arg" in
    --browser-only) MODE=browser ;;
    --no-browser)   MODE=nobrowser ;;
    --screens=*)    SCREENS="${arg#--screens=}" ;;
    --list-screens) MODE=list ;;
    --detach)       MODE=detach ;;
    --log=*)        LOG="${arg#--log=}" ;;
    *) echo "unknown option: $arg"; exit 2 ;;
  esac
done

# WHICH SCREEN A BROWSER CHECK DRAWS, read from its own source: what it renders,
# loads or drives. Nothing to keep up to date by hand, so a new check is in the
# right group the day it is written. A check matching none is run only by the
# full suite, --browser-only, or --screens=all.
screen_patterns() { # name -> extended regex over the check's source
  case "$1" in
    editor)      echo "render_event_form" ;;
    rsvps)       echo "'render_rsvps'|render_registrant_mail|render_text_registrants" ;;
    rsvp-form)   echo "sfaf_rsvp_block|calendar\\.js|uc-rsvp" ;;
    everyaction) echo "SFAF_EveryAction|everyaction" ;;
    embed)       echo "embed\\.js|render_calendar_block|render_sidebar|render_month_|calendar\\.css" ;;
    event-page)  echo "single-uc_event|byline" ;;
    pending)     echo "render_pending" ;;
    series)      echo "render_series" ;;
    forms)       echo "SFAF_Request|SFAF_Submit|'render_form'" ;;
    sign-in)     echo "render_login|render_forgot|render_reset|render_preferences" ;;
    templates)   echo "render_email_templates" ;;
    media)       echo "render_media|media-" ;;
    caladmin)    echo "render_dashboard|'render_events'|render_users|render_venues|render_organizers|render_faq_sets|render_optins|render_analytics|analytics-report" ;;
    all)         echo "." ;;
    *)           echo "" ;;
  esac
}
SCREEN_NAMES="editor rsvps rsvp-form everyaction embed event-page pending series forms sign-in templates media caladmin"
if [ -n "$SCREENS" ]; then
  SCREEN_RE=''
  for s in ${SCREENS//,/ }; do
    p="$(screen_patterns "$s")"
    if [ -z "$p" ]; then echo "unknown screen: $s (one of: $SCREEN_NAMES all)"; exit 2; fi
    SCREEN_RE="${SCREEN_RE:+$SCREEN_RE|}$p"
  done
fi

if [ "$MODE" = list ]; then
  for f in $(grep -l 'chrome\.exe' .claude/*.php); do
    hit=''
    for s in $SCREEN_NAMES; do grep -qE "$(screen_patterns "$s")" "$f" && hit="$hit $s"; done
    printf '%-28s%s\n' "$(basename "$f" .php)" "${hit:- (none: full suite only)}"
  done
  exit 0
fi

if [ "$MODE" = detach ]; then
  mkdir -p .claude/suite-logs
  log=".claude/suite-logs/suite-$(date +%Y%m%d-%H%M%S).log"
  rest=''
  for arg in "$@"; do [ "$arg" = --detach ] || rest="$rest $arg"; done
  powershell.exe -NoProfile -Command "Start-Process -WindowStyle Hidden -FilePath '$(cygpath -w "$(command -v bash)")' -WorkingDirectory '$(cygpath -w "$PWD")' -ArgumentList '.claude/run-all.sh --log=$log$rest'" || exit 1
  echo "$log"
  exit 0
fi
if [ -n "$LOG" ]; then
  exec > "$LOG" 2>&1
  trap 'echo "SUITE-EXIT $?"' EXIT
fi

# EVERY CHROME CALL HAS A TIME LIMIT (2026-10-21). A single headless call
# sometimes never exits; chrome-run.js ends it after CHROME_RUN_TIMEOUT seconds
# and tries again, and ends anything it left. CHROME_RUN_LOG collects one line
# per call it had to end, which the summary counts.
SFAF_CHROME="$(cygpath -w "$PWD/.claude/chrome-run.cmd")"
CHROME_RUN_LOG="$(cygpath -w "$PWD/.claude/suite-logs")\\chrome-run-$$.log"
mkdir -p .claude/suite-logs
export SFAF_CHROME CHROME_RUN_LOG

# THE SUITE RUNS WITH CLAUDE CODE OPEN. Every check that starts Chrome, which is
# every php check whose file names chrome.exe, runs through browser-guard.ps1:
# one at a time, inside a job the system will not let past BROWSER_CEILING_MB
# committed, and not started until the ceiling plus BROWSER_RESERVE_MB is free
# (waiting up to ten minutes for it: free memory here swings by 600 MB).
# The next check does not start until every process of the last one has ended.
# Measured on 3.110.2: the heaviest check peaks at 472 MB, most near 380, and
# nine of them left a Chrome process running after they returned. 1024 + 512
# could not start on this machine with Edge, Claude Code and Asana open (about
# 1 GB available), so 768 + 256: 1.6 times the heaviest peak, and 1 GB to start.
BROWSER_CEILING_MB=768
BROWSER_RESERVE_MB=256

run() { # label, command...
  local label="$1"; shift
  local out rc browser=0
  if [ "$1" = php ] && [ -f "$2" ] && grep -q 'chrome\.exe' "$2"; then browser=1; fi
  if { [ "$MODE" = browser ] && [ $browser -eq 0 ]; } || { [ "$MODE" = nobrowser ] && [ $browser -eq 1 ]; } \
     || { [ -n "$SCREENS" ] && [ $browser -eq 1 ] && ! grep -qE "$SCREEN_RE" "$2"; }; then
    skipped=$((skipped+1))
    return
  fi
  if [ $browser -eq 1 ]; then
    set -- powershell.exe -NoProfile -ExecutionPolicy Bypass -File .claude/browser-guard.ps1 \
      -CeilingMB "$BROWSER_CEILING_MB" -ReserveMB "$BROWSER_RESERVE_MB" -WaitSeconds 600 -Command "$*"
  fi
  out="$("$@" 2>&1)"; rc=$?
  if [ $rc -eq 0 ]; then
    printf 'PASS  %-32s %s\n' "$label" "$(printf '%s' "$out" | tail -1 | cut -c1-72)"
    pass=$((pass+1))
  else
    printf 'FAIL  %-32s rc=%s\n' "$label" "$rc"
    # HEAD AND TAIL, BECAUSE NEITHER ALONE IS THE FAILURE. This showed only the
    # tail, and the checks here disagree about where they put the bad news: the
    # test harnesses print their problems last, date-callsite-sweep prints its
    # count FIRST and then two long benign listings. So a tail of that sweep is
    # a page of things that are fine, which is how 3.57.0 came to report its own
    # regression as a pre-existing failure in files it had never touched.
    lines=$( printf '%s\n' "$out" | wc -l )
    if [ "$lines" -le 26 ]; then
      printf '%s\n' "$out" | sed 's/^/        /'
    else
      printf '%s\n' "$out" | head -10 | sed 's/^/        /'
      printf '        ... %s more lines ...\n' "$(( lines - 24 ))"
      printf '%s\n' "$out" | tail -14 | sed 's/^/        /'
    fi
    fails=$((fails+1))
  fi
}

echo "=== PHP harnesses ==="
for f in .claude/*.php; do
  case "$(basename "$f")" in
    audit-callables.php) continue ;;   # run separately, with its self-test
    clock-shift-check.php) continue ;; # run below, after the glob, with its self-test
    plant-one.php) continue ;;         # a fault planter, not a check
    plant-follow.php) continue ;;      # likewise, for follow-test.php
    plant-filter-submit.php) continue ;; # likewise, and it drives Chrome a dozen times
    # Run below with --run instead. Without it the page is only written and the
    # thing it exists to measure, what a press does in a browser, never happens.
    filter-submit-live.php) continue ;;
    required-marks-live.php) continue ;;
    wp-kit.php) continue ;;            # the miniature WordPress the 3.99.0 checks load, not a check
    everyaction-hub.php) continue ;;   # the model hub the EveryAction checks load, not a check
    everyaction-live.php) continue ;;  # run below with --run
    version-check.php) continue ;;     # the build gate itself; version-check-test.php runs it
    shrink-check.php) continue ;;      # likewise; shrink-check-test.php runs it
    mail-kit.php) continue ;;          # the miniature WordPress the 3.102.0 mail checks load, not a check
    rsvp-noemail-live.php) continue ;; # run below with --run
    preferences-live.php) continue ;;  # run below with --run
    publish-times-live.php) continue ;; # run below with --run
    series-defaults-live.php) continue ;; # run below with --run
    closure-live.php) continue ;;      # run below with --run
    caps-sweep-live.php) continue ;;   # run below with --run
    release-3106-live.php) continue ;; # run below with --run
    plant-3106.php) continue ;;        # a fault planter for release-3106-live, not a check
    release-31062-live.php) continue ;; # run below with --run
    release-31063-live.php) continue ;; # run below with --run
    release-3107-live.php) continue ;;  # run below with --run
    plant-3107.php) continue ;;        # a fault planter for the 3.107.0 checks, not a check
    plant-31071.php) continue ;;       # a fault planter for the 3.107.1 checks, not a check
    release-3108-live.php) continue ;;  # run below with --run
    plant-3108.php) continue ;;        # a fault planter for the 3.108.0 checks, not a check
    release-31081-live.php) continue ;; # run below with --run
    plant-31081.php) continue ;;       # a fault planter for the 3.108.1 checks, not a check
    release-3109-live.php) continue ;;  # run below with --run
    plant-3109.php) continue ;;        # a fault planter for the 3.109.0 checks, not a check
    release-3110-live.php) continue ;;  # run below with --run
    plant-3110.php) continue ;;        # a fault planter for the 3.110.0 checks, not a check
    release-31101-live.php) continue ;;  # run below with --run
    plant-31101.php) continue ;;       # a fault planter for the 3.110.1 checks, not a check
    release-31102-live.php) continue ;;  # run below with --run
    plant-31102.php) continue ;;       # a fault planter for the 3.110.2 checks, not a check
    release-31103-live.php) continue ;;  # run below with --run
    plant-31103.php) continue ;;       # a fault planter for the 3.110.3 checks, not a check
    release-31105-live.php) continue ;;  # run below with --run
    plant-31105.php) continue ;;       # a fault planter for the 3.110.5 checks, not a check
    release-31110-live.php) continue ;;  # run below with --run
    release-3113-live.php) continue ;;   # run below with --run
    plant-31110.php) continue ;;       # a fault planter for the 3.111.0 checks, not a check
    plant-3113.php) continue ;;        # a fault planter for the 3.113.0 checks, not a check
    release-31131-live.php) continue ;;  # run below with --run
    plant-31131.php) continue ;;       # a fault planter for the 3.113.1 checks, not a check
    release-31132-live.php) continue ;;  # run below with --run
    plant-31132.php) continue ;;       # a fault planter for the 3.113.2 checks, not a check
    # Missing from this list in 3.113.3, so that suite ran it as a check, planting
    # faults in source while the other checks read it. Added in 3.113.4.
    plant-31133.php) continue ;;       # a fault planter for the 3.113.3 checks, not a check
    plant-31134.php) continue ;;       # a fault planter for the 3.113.4 checks, not a check
    plant-31135.php) continue ;;       # a fault planter for the 3.113.5 checks, not a check
    release-31135-live.php) continue ;;  # run below with --run
    plant-31136.php) continue ;;       # a fault planter for the 3.113.6 checks, not a check
    release-31136-live.php) continue ;;  # run below with --run
    plant-31137.php) continue ;;       # a fault planter for the 3.113.7 checks, not a check
    release-31137-live.php) continue ;;  # run below with --run
    plant-31138.php) continue ;;       # a fault planter for the 3.113.8 checks, not a check
    plant-31140.php) continue ;;       # a fault planter for the 3.114.0 checks, not a check
    plant-31150.php) continue ;;       # a fault planter for the 3.115.0 checks, not a check
    release-31150-live.php) continue ;;  # run below with --run
    plant-31160.php) continue ;;       # a fault planter for the 3.116.0 checks, not a check
    release-31160-live.php) continue ;;  # run below with --run
    plant-31170.php) continue ;;       # a fault planter for the 3.117.0 checks, not a check
    release-31170-live.php) continue ;;  # run below with --run
    plant-31180.php) continue ;;       # a fault planter for the 3.118.0 checks, not a check
    release-31180-live.php) continue ;;  # run below with --run
    plant-31190.php) continue ;;       # a fault planter for the 3.119.0 checks, not a check
    release-31190-live.php) continue ;;  # run below with --run
    plant-31200.php) continue ;;       # a fault planter for the 3.120.0 checks, not a check
    plant-31210.php) continue ;;       # a fault planter for the 3.121.0 check, not a check
    plant-31220.php) continue ;;       # a fault planter for the 3.122.0 check, not a check
    plant-31230.php) continue ;;       # a fault planter for the 3.123.0 check, not a check
    release-31230-live.php) continue ;;  # run below with --run
    plant-31240.php) continue ;;       # a fault planter for the 3.124.0 checks, not a check
    plant-31250.php) continue ;;       # a fault planter for the 3.125.0 check, not a check
    plant-31260.php) continue ;;       # a fault planter for the 3.126.0 checks, not a check
    plant-31270.php) continue ;;       # a fault planter for the 3.127.0 check, not a check
    plant-31280.php) continue ;;       # a fault planter for the 3.128.0 check, not a check
    plant-31290.php) continue ;;       # a fault planter for the 3.129.0 checks, not a check
    release-31290-live.php) continue ;;  # run below with --run
    # 3.131.0's was in the glob until 3.133.0, which ran it without --run: it
    # wrote its pages and drove nothing. Its planter ran it, faults planted.
    release-31310-live.php) continue ;;  # run below with --run
    release-31330-live.php) continue ;;  # run below with --run
    plant-31330.php) continue ;;       # a fault planter for the 3.133.0 check, not a check
    release-31340-live.php) continue ;;  # run below with --run
    plant-31340.php) continue ;;       # a fault planter for the 3.134.0 checks, run with the release, and it drives Chrome
    release-31350-live.php) continue ;;  # run below with --run
    plant-31350.php) continue ;;       # a fault planter for the 3.135.0 checks, run with the release, and it drives Chrome
    release-31360-live.php) continue ;;  # run below with --run
    plant-31360.php) continue ;;       # a fault planter for the 3.136.0 checks, run with the release, and it drives Chrome
    release-31400-live.php) continue ;;  # run below with --run
    plant-31400.php) continue ;;       # a fault planter for the 3.140.0 checks, run with the release, and it drives Chrome
    plant-31401.php) continue ;;       # a fault planter for the 3.140.1 checks, not a check
    release-31410-live.php) continue ;;  # run below with --run
    plant-31410.php) continue ;;       # a fault planter for the 3.141.0 checks, run with the release, and it drives Chrome
    release-31420-live.php) continue ;;  # run below with --run
    plant-31420.php) continue ;;       # a fault planter for the 3.142.0 checks, run with the release, and it drives Chrome
    release-31421-live.php) continue ;;  # run below with --run
    plant-31421.php) continue ;;       # a fault planter for the 3.142.1 checks, run with the release, and it drives Chrome
    release-31430-live.php) continue ;;  # run below with --run
    plant-31430.php) continue ;;       # a fault planter for the 3.143.0 checks, run with the release, and it drives Chrome
    series-query-kit.php) continue ;;  # loaded by the 3.143.0 checks, not a check
    release-31431-live.php) continue ;;  # run below with --run
    plant-31431.php) continue ;;       # a fault planter for the 3.143.1 checks, run with the release, and it drives Chrome
    plant-31432.php) continue ;;       # a fault planter for the 3.143.2 checks, run with the release, and it drives Chrome
    release-31440-live.php) continue ;;  # run below with --run
    plant-31440.php) continue ;;       # a fault planter for the 3.144.0 checks, run with the release, and it drives Chrome
    text-inbox-kit.php) continue ;;    # loaded by the 3.144.0 checks, not a check
    release-31441-live.php) continue ;;  # run below with --run
    plant-31441.php) continue ;;       # a fault planter for the 3.144.1 checks, run with the release, and it drives Chrome
    release-31442-live.php) continue ;;  # run below with --run
    plant-31442.php) continue ;;       # a fault planter for the 3.144.2 checks, run with the release, and it drives Chrome
    release-31450-live.php) continue ;;  # run below with --run
    plant-31450.php) continue ;;       # a fault planter for the 3.145.0 checks, run with the release, and it drives Chrome
    release-31460-live.php) continue ;;  # run below with --run
    plant-31460.php) continue ;;       # a fault planter for the 3.146.0 checks, run with the release, and it drives Chrome
    release-31470-live.php) continue ;;  # run below with --run
    plant-31470.php) continue ;;       # a fault planter for the 3.147.0 checks, run with the release, and it drives Chrome
    release-31480-live.php) continue ;;  # run below with --run
    plant-31480.php) continue ;;       # a fault planter for the 3.148.0 checks, run with the release, and it drives Chrome
    release-31490-live.php) continue ;;  # run below with --run
    plant-31490.php) continue ;;       # a fault planter for the 3.149.0 checks, run with the release, and it drives Chrome
    release-31500-live.php) continue ;;  # run below with --run
    plant-31500.php) continue ;;       # a fault planter for the 3.150.0 checks, run with the release, and it drives Chrome
    release-31510-live.php) continue ;;  # run below with --run
    plant-31510.php) continue ;;       # a fault planter for the 3.151.0 checks, run with the release, and it drives Chrome
    release-31511-live.php) continue ;;  # run below with --run
    plant-31511.php) continue ;;       # a fault planter for the 3.151.1 checks, run with the release, and it drives Chrome
    release-31520-live.php) continue ;;  # run below with --run
    plant-31520.php) continue ;;       # a fault planter for the 3.152.0 checks, run with the release, and it drives Chrome
    release-31530-live.php) continue ;;  # run below with --run
    plant-31530.php) continue ;;       # a fault planter for the 3.153.0 checks, run with the release, and it drives Chrome
    release-31540-live.php) continue ;;  # run below with --run
    plant-31540.php) continue ;;       # a fault planter for the 3.154.0 checks, run with the release, and it drives Chrome
    series-filter-kit.php) continue ;;  # loaded by the 3.143.1 checks, not a check
    release-31390-live.php) continue ;;  # run below with --run
    plant-31390.php) continue ;;       # a fault planter for the 3.139.0 check, run with the release, and it drives Chrome
    release-31380-live.php) continue ;;  # run below with --run
    plant-31380.php) continue ;;       # a fault planter for the 3.138.0 checks, run with the release, and it drives Chrome
    release-31370-live.php) continue ;;  # run below with --run
    plant-31370.php) continue ;;       # a fault planter for the 3.137.0 checks, run with the release, and it drives Chrome
    release-31260-live.php) continue ;;  # run below with --run
    release-31240-live.php) continue ;;  # run below with --run
    release-31138-live.php) continue ;;  # run below with --run
    release-31138-pages-live.php) continue ;;  # run below with --run
    series-picture-live.php) continue ;;  # run below with --run
    core-media.php) continue ;;        # core's media lookups the checks load (3.113.4), not a check
    embed-identity-probe.php) continue ;; # run by embed-identity-test.php in two trees, not a check
    embed-isolation-live.php) continue ;; # run below with --run
    # SET ASIDE WITH 3.112.x (3.113.0). 3.113.0 is built from 3.111.0, and these
    # check what 3.112.0 to 3.112.2 built and it does not have: Tags, Location,
    # multi-day, the closed-days review, the loader, the cache retired on cancel
    # and the query budget. Each comes back into the suite with the release that
    # brings its feature back (PROJECT.md, "Agreed, not built"). Kept, not deleted.
    release-31120-live.php|release-31120-test.php|plant-31120.php) continue ;;
    release-31121-live.php|release-31121-test.php|plant-31121.php) continue ;;
    plant-31122.php|embed-budget-test.php|embed-loader-live.php) continue ;;
    tag-scope-test.php|feed-multiday-test.php|cache-flush-test.php|multiday-shim.php) continue ;;
    login-check.php) continue ;;       # run last, after every capture is rewritten
    byline-live.php) continue ;;       # run below with --run; --live checks the site itself
  esac
  run "$(basename "$f" .php)" php "$f"
done

echo
echo "=== callable audit ==="
run "audit-callables --self-test" php .claude/audit-callables.php --self-test
# The matcher under the build's login check (3.106.2); the glob ran the check.
run "login-check --self-test" php .claude/login-check.php --self-test
run "audit-callables ."          php .claude/audit-callables.php .

echo
# The glob above already ran this one against the real sources. This is its
# self-test, which is the half that proves the specificity arithmetic under it,
# and it caught a wrong expectation of mine the first time it ran.
echo "=== cascade arithmetic ==="
run "filter-bar-test --self-test" php .claude/filter-bar-test.php --self-test

echo
# The DOM reader under request-picture-picker-test, for the same reason: the
# picker is decided by parsing what was rendered, so a parser that cannot see a
# control would report its absence rather than its own mistake.
echo "=== the picker's reader ==="
run "picture-picker --self-test" php .claude/request-picture-picker-test.php --self-test

echo
# The icon-link reader and the function slicer under self-built-pages-test.
echo "=== the self-built pages' reader ==="
run "self-built-pages --self-test" php .claude/self-built-pages-test.php --self-test

echo
# The stylesheet reader under section-layout-test, which checks for the ABSENCE
# of a declaration over a file that explains the absence at length in prose.
echo "=== the section reader ==="
run "section-layout --self-test" php .claude/section-layout-test.php --self-test

echo
# EMAILS.md. The glob above ran its --check; this proves the check can fail.
echo "=== the EMAILS.md check ==="
run "emails-md --self-test" php .claude/emails-md.php --self-test

echo
# The bulk publish rule, which is the only thing on the schedule screen that
# reaches the public calendar and acts on a whole series at once.
echo "=== the bulk publish rule ==="
run "series-publish --self-test" php .claude/series-publish-test.php --self-test

echo
# The modal check, which is the only thing in the build that would notice the
# registration dialog going back under the theme's header. There is no browser
# here, so a <dialog> quietly becoming a <div> passes everything else.
echo "=== the modal reader ==="
run "modal-toplayer --self-test" php .claude/modal-toplayer-test.php --self-test

echo
# THE UPDATER, which is the one subsystem whose failure is invisible on the
# site: a release goes out, nothing offers it, and every static check passes.
# 3.72.0 shipped correctly and was not offered for exactly that reason, so this
# runs the forced check and reads the transients afterwards rather than reading
# the source and believing it.
echo "=== the updater ==="
run "updater --self-test" php .claude/updater-test.php --self-test
# The zone sweep reads every call to the range formatter with the tokenizer;
# its self-test proves it tells mail from a page, including a by-ref function.
run "email-zone --self-test" php .claude/email-zone-test.php --self-test

echo
# JAVASCRIPT SCOPE. portal.js is four top-level IIFEs and a helper declared in
# one is invisible to the others. 3.72.0 did exactly that and killed Approve,
# Reject and Get a form link; node --check proves a file parses and a
# ReferenceError is a runtime fact, so nothing else here could see it.
echo "=== javascript scope ==="
run "js-scope --self-test" node .claude/js-scope-test.js --self-test

echo
# The FAQ answers, at page load rather than after Add FAQ.
echo "=== rich text at load ==="
run "rich-text-start --self-test" node .claude/rich-text-start-test.js --self-test

echo
# "Fill this in from the last one" on the staff form, run rather than read.
# Its caladmin twin sat dead for twenty-six releases because nothing ran it.
echo "=== the request form's prefill ==="
run "request-prefill --self-test" node .claude/request-prefill-test.js --self-test

echo
# The month grid's hover preview: the top layer, desktop only, and no z-index.
echo "=== the hover preview ==="
run "hover-preview --self-test" php .claude/hover-preview-test.php --self-test

echo
# The category palette: every colour can carry its icon, and no two are a coin
# toss in the picker.
echo "=== the palette ==="
run "palette --self-test" php .claude/palette-audit.php --self-test

echo
# Series as image tags, and the guarantee that deleting a series leaves the
# images alone.
echo "=== image tags ==="
run "media-tags --self-test" php .claude/media-tags-test.php --self-test

echo
# An hour list beside a minute list, twelve five-minute entries, and the same
# value out as in. The glob above ran the renderer and the round trip against
# the real sources; this is its self-test, which is the half that proves the
# reader can see an off-grid value at all.
#
# time-step-test.php went with the control it was about in 3.98.0: it asserted
# that every <input type="time"> carried sfaf_time_step_attr(), and with no time
# inputs left it passed on zero controls.
echo "=== time controls ==="
run "time-control --self-test" php .claude/time-control-test.php --self-test

echo
# The event video: what the field accepts, and which of the three possible
# videos an event actually shows.
echo "=== the event video ==="
run "video --self-test" php .claude/video-test.php --self-test

echo
# The third format: three modes, two capacities, and the rule that no message
# carries both the address and the meeting link.
echo "=== hybrid events ==="
run "hybrid --self-test" php .claude/hybrid-test.php --self-test
# The JOIN between the registration row and the gate: the glob above ran this
# against the real sources, and this is its self-test, which is the half that
# proves the reader can tell a person object WITH a format from one without.
# The fault it was built for passed every check that read either end alone.
run "link-delivery --self-test" php .claude/hybrid-link-delivery-test.php --self-test

echo
# The RSVP toggle after the controls moved card: it still decides which of the
# two calendar routes an event has.
echo "=== the RSVP toggle and the calendar file ==="
run "rsvp-toggle-calendar --self-test" php .claude/rsvp-toggle-calendar-test.php --self-test

echo
# Pictures inside a description: three folders that do not overlap, and the
# rule that every picture in a description came through the button.
echo "=== pictures in descriptions ==="
run "desc-images --self-test" php .claude/desc-images-test.php --self-test

echo
# Registrations on a third-party event belong to the source, and the editor's
# button row reads destructive to primary without Delete taking the Enter key.
echo "=== third-party RSVPs, and the button row ==="
run "source-rsvps --self-test" php .claude/source-rsvps-test.php --self-test

echo
# Every submit button resolves to a form on its own page. The 3.94.0 fault was
# a relationship between two elements, which no question asked one element at a
# time could see.
echo "=== form owners ==="
run "form-owner --self-test" php .claude/form-owner-audit.php --self-test

echo
# Every caladmin screen built from the shared components (3.112.1). The glob
# above ran the sweep; this proves each of its rules can fail.
echo "=== the component sweep ==="
run "component-sweep --self-test" php .claude/component-sweep.php --self-test

echo
echo "=== PHP lint ==="
run "lint-php" bash .claude/lint-php.sh .

echo
echo "=== JS ==="
for f in .claude/*.js; do
  case "$(basename "$f")" in
    build-email-icons.js) continue ;;  # a generator, not a test
    build-favicon.js) continue ;;      # likewise; its check is --preview
    chrome-run.js) continue ;;         # how the browser checks start Chrome, not a check
  esac
  run "$(basename "$f")" node "$f"
done
for f in public/js/*.js admin/js/*.js; do
  run "node --check $(basename "$f")" node --check "$f"
done
# The DOM stub and the selector matcher under prefill-image-test.js, proved
# before the assertions above are allowed to rest on them. Same reason
# filter-bar-test carries one: a reader that cannot see the thing it is
# checking reports its absence rather than its own mistake.
run "prefill-image-test --self-test" node .claude/prefill-image-test.js --self-test
# And the DOM stub under repeater-max-test.js, for the same reason: it decides
# whether a button is IN the document, which is the whole assertion there.
run "repeater-max-test --self-test" node .claude/repeater-max-test.js --self-test

echo
# THE ONE THING ONLY A BROWSER CAN ANSWER. A <button> with no type submits the
# form round it, and there is no attribute to grep for, no handler to find and
# no navigation written anywhere: the fault is a DEFAULT. This clicks every
# control on the filter bar in headless Chrome, under each script in turn, and
# asserts that none of them takes the page anywhere.
echo "=== the filter bar, in a browser ==="
run "filter-submit-live --run" php .claude/filter-submit-live.php --run

echo
echo "=== the required marks, in a browser ==="
run "required-marks-live --run" php .claude/required-marks-live.php --run

echo
echo "=== the EveryAction panel, in a browser ==="
run "everyaction-live --run" php .claude/everyaction-live.php --run

echo
echo "=== the RSVP form without an email, and Preferences, in a browser ==="
run "rsvp-noemail-live --run" php .claude/rsvp-noemail-live.php --run
run "preferences-live --run"  php .claude/preferences-live.php --run
run "series-defaults-live --run" php .claude/series-defaults-live.php --run
run "publish-times-live --run" php .claude/publish-times-live.php --run

echo
echo "=== closures, the warning, Remove, the donate list, in a browser ==="
run "closure-live --run" php .claude/closure-live.php --run
# Every caladmin screen, the public calendar and both public forms, read for
# text in capitals that is not a heading (3.105.0).
run "caps-sweep-live --run" php .claude/caps-sweep-live.php --run
# The Templates screen, the Volunteer button, the waitlist and the RSVP list
# (3.106.0); phone pages run in a 390px frame, since headless will not go under 504.
run "release-3106-live --run" php .claude/release-3106-live.php --run
# No author name or login on an event page (3.106.1): the captured category
# and event pages before and after the strip, in Chrome.
run "byline-live --run" php .claude/byline-live.php --run
# Questions for registrants, the Notifications card on Add event and the cancel
# dialog counting the waitlist (3.106.2), at desktop and 390px.
run "release-31062-live --run" php .claude/release-31062-live.php --run
# The questions card redrawn, and the series removal screen with a waitlist (3.106.3).
run "release-31063-live --run" php .claude/release-31063-live.php --run
# The editor's layout and behaviour pass (3.107.0): card order, Registration,
# the sticky bar, the picker and the weekday following, at 1280px and 390px.
run "release-3107-live --run" php .claude/release-3107-live.php --run
# A venue by default, and the editor's tour (3.108.0), at 1280px and 390px.
run "release-3108-live --run" php .claude/release-3108-live.php --run
# The editors' picture block, folded FAQs, one notice, the emails row (3.108.1).
run "release-31081-live --run" php .claude/release-31081-live.php --run
# Private in the Display card, the password pages and the two logos (3.109.0).
run "release-3109-live --run" php .claude/release-3109-live.php --run
# Who can find this event, the agreement dialog, check-in and the phone pass (3.110.0).
run "release-3110-live --run" php .claude/release-3110-live.php --run
# The RSVP list's order, Team and access, and Register on another site (3.110.1).
run "release-31101-live --run" php .claude/release-31101-live.php --run
# The rest of caladmin on a phone, the users table and Send (3.110.2).
run "release-31102-live --run" php .claude/release-31102-live.php --run
# The picker in two groups, the upload, Images in three places, the approval
# question and Set team (3.110.3), at 1280px, 430px and 390px.
run "release-31103-live --run" php .claude/release-31103-live.php --run
# Drafts, the check before a post and the session-ended page (3.110.5), at
# 1280px and 390px.
run "release-31105-live --run" php .claude/release-31105-live.php --run
# 3.111.0: the pinned sidebar and list, the event page's attachment and three
# lines, both forms, the editor's new fields and a reviewer's Pending.
run "release-31110-live --run" php .claude/release-31110-live.php --run
# Cancel event and Delete as centred dialogs, and the Notifications card's two
# rows as a status line and a button (3.113.0), at 1280px and 390px, with and
# without the script.
run "release-3113-live --run" php .claude/release-3113-live.php --run
# The add buttons' chevron and pressed face (3.113.1; the Dismissed fold went in
# 3.113.2), at 1280px and 390px, with and without the script.
run "release-31131-live --run" php .claude/release-31131-live.php --run
# The leave warning, No FAQs, a submission's three buttons and the Rejected and
# dismissed tab (3.113.2), at 1280px and 390px.
run "release-31132-live --run" php .claude/release-31132-live.php --run
# The editor's bar white under a Dark Gray rule, floating over the grey page
# while the form scrolls (3.113.5), at 1280px and 390px.
run "release-31135-live --run" php .claude/release-31135-live.php --run
# The RSVP form's English | Español toggle (3.113.6): no taller, every word at
# once, the questions as typed, the choice posted, at 1280px and 390px.
run "release-31136-live --run" php .claude/release-31136-live.php --run
# The EveryAction fetch log, folded under Last fetch and scrolling in its own
# box, the outcome in view (3.113.7), at 1280px and 782px.
run "release-31137-live --run" php .claude/release-31137-live.php --run
# The RSVP form the same height in English and Spanish (3.113.8), a plain form
# and a busy one, at 1280px, 390px, 360px and 320px.
run "release-31138-live --run" php .claude/release-31138-live.php --run
# The sidebar's month buttons as secondary buttons inside the combined card, and
# an imported picture at its own shape on the event page (3.113.8).
run "release-31138-pages-live --run" php .claude/release-31138-pages-live.php --run
# The series screen's picture: the event editor's block, this series' pictures
# only, Remove and choose, and the upload (3.113.8).
run "series-picture-live --run" php .claude/series-picture-live.php --run
# The RSVP choice on the series page and Add event (3.115.0).
run "release-31150-live --run" php .claude/release-31150-live.php --run
# The series page built like the event editor, at 1280px and 390px (3.116.0).
run "release-31160-live --run" php .claude/release-31160-live.php --run
# Follow the series follows the series dropdown on Add event (3.117.0).
run "release-31170-live --run" php .claude/release-31170-live.php --run
# The community form's RSVP updates box and online tick (3.118.0).
run "release-31180-live --run" php .claude/release-31180-live.php --run
# Series defaults through Fill these in on Add event (3.119.0).
run "release-31190-live --run" php .claude/release-31190-live.php --run
# Edit event's header: the chevron, View RSVPs (n) and two rows at 390px (3.123.0).
run "release-31230-live --run" php .claude/release-31230-live.php --run
# Stay in touch on the RSVP form against 3.123.0's, and the Newsletter sign-up card (3.124.0).
run "release-31240-live --run" php .claude/release-31240-live.php --run
# The RSVP form's language pill against 3.125.0's, and the language it opens in (3.126.0).
run "release-31260-live --run" php .claude/release-31260-live.php --run
run "release-31290-live --run" php .claude/release-31290-live.php --run
run "release-31310-live --run" php .claude/release-31310-live.php --run
# The RSVP list at 390, 768, 1024 and 1280px (3.133.0).
run "release-31330-live --run" php .claude/release-31330-live.php --run
# The Terms link on the RSVP form, and an ended event's page (3.134.0).
run "release-31340-live --run" php .claude/release-31340-live.php --run
run "release-31350-live --run" php .claude/release-31350-live.php --run
run "release-31360-live --run" php .claude/release-31360-live.php --run
run "release-31370-live --run" php .claude/release-31370-live.php --run
run "release-31380-live --run" php .claude/release-31380-live.php --run
run "release-31390-live --run" php .claude/release-31390-live.php --run
run "release-31400-live --run" php .claude/release-31400-live.php --run
run "release-31410-live --run" php .claude/release-31410-live.php --run
run "release-31420-live --run" php .claude/release-31420-live.php --run
run "release-31421-live --run" php .claude/release-31421-live.php --run
run "release-31430-live --run" php .claude/release-31430-live.php --run
run "release-31431-live --run" php .claude/release-31431-live.php --run
run "release-31440-live --run" php .claude/release-31440-live.php --run
run "release-31441-live --run" php .claude/release-31441-live.php --run
run "release-31442-live --run" php .claude/release-31442-live.php --run
run "release-31450-live --run" php .claude/release-31450-live.php --run
run "release-31460-live --run" php .claude/release-31460-live.php --run
run "release-31470-live --run" php .claude/release-31470-live.php --run
run "release-31480-live --run" php .claude/release-31480-live.php --run
run "release-31490-live --run" php .claude/release-31490-live.php --run
run "release-31500-live --run" php .claude/release-31500-live.php --run
run "release-31510-live --run" php .claude/release-31510-live.php --run
run "release-31511-live --run" php .claude/release-31511-live.php --run
run "release-31520-live --run" php .claude/release-31520-live.php --run
run "release-31530-live --run" php .claude/release-31530-live.php --run
# Analytics in the report style (3.154.0): the look, the charts, the picker,
# What to include and the page printed, motion and reduced motion, 1280 to 390px.
run "release-31540-live --run" php .claude/release-31540-live.php --run
# The embed in its shadow root under a hostile host stylesheet, and the combined
# sidebar ending at its content (3.111.0 J and K), at 1280px and 390px.
run "embed-isolation-live --run" php .claude/embed-isolation-live.php --run

echo
# No real name or login in a tracked file (3.106.2). Last, because the browser
# checks above rewrite the captures it reads.
echo "=== dates that will go stale ==="
# Every PHP check run again with PHP's clock 30, 400 and 1500 days ahead (2026-12-16).
# A check that passes today and fails ahead holds a fixed date that will go
# stale; nine did between 3.146.0 and 3.153.0. --browser does the same for
# the Chrome checks, one at a time, and is run by hand: see PROJECT.md 7.
run "clock-shift-check --self-test" php .claude/clock-shift-check.php --self-test
run "clock-shift-check" php .claude/clock-shift-check.php

echo "=== the login check ==="
run "login-check" php .claude/login-check.php

echo
echo "=== shell guards ==="
run "guard-test" bash .claude/guard-test.sh .claude/guard-destructive.sh
run "browser-guard-test" bash .claude/browser-guard-test.sh
run "chrome-run-test" bash .claude/chrome-run-test.sh
run "private-slug-fault-check" bash .claude/private-slug-fault-check.sh

echo
echo "-------------------------------------------"
ended=0
[ -f "$(cygpath -u "$CHROME_RUN_LOG")" ] && ended=$(wc -l < "$(cygpath -u "$CHROME_RUN_LOG")")
echo "passed: $pass   failed: $fails   left out: $skipped   Chrome calls ended at the time limit and retried: $ended"
[ $fails -eq 0 ] || exit 1
