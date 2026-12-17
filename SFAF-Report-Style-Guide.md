# SFAF Report Style Guide (for the Calendar analytics page)

Taken from the actual CSS of the SFAF Chat plugin's Insights page (admin/css/admin.css, version 1.37.5), so the calendar's analytics page can match it exactly. Class names are renamed from `sfaf-report`, `sfaf-r-`, `sfaf-bar` and so on to `sfaf-cal-...` so the two plugins never collide in WordPress admin.

## 1. Principles

- Laid out like a printed page, because it is shown in team meetings and saved as PDF.
- SFAF brand guide rules: square corners everywhere (border-radius 0), flat color, no soft shadows, no gradients.
- Ink #373433 and yellow #FFD900 carry the page. Brand red #F04937 marks gaps or problems. Brand green #8CC745 marks actions or good outcomes.
- The 9.5 degree angle of the SFAF logo is the one motif, used in only three places: the yellow band behind the kicker, the stripe on the lead number, and the small chips beside each heading and figure. The brand guide says not to overdo it, so it is used nowhere else.
- Bars and charts are plain HTML, not images or canvas, so they print exactly.

## 2. Colors (CSS variables on the wrapper)

| Variable | Value | Use |
|---|---|---|
| --r-ink | #373433 | Text, dark panel, table head rule, neutral chips |
| --r-yellow | #FFD900 | Kicker band, lead number, heading chips, default bars, active preset underline |
| --r-red | #F04937 | Gaps and problems: chips and bars |
| --r-green | #8CC745 | Actions and good outcomes: chips, bars, rate bars |
| --r-line | #dcdad8 | Hairline borders and row dividers |
| --r-track | #efeeec | Empty part of a bar |
| --r-muted | #625e5c | Secondary text, notes, axis labels |
| (none) | #ffffff | Page background, text on the dark panel |
| (none) | #d1d3d4 | Sub-label on the dark panel (brand Cool Gray 3) |

Green is never used for text on white; it is too light to read.

## 3. Typography

Font stack: `"Benton Sans", "BentonSans", "SFAF Cal Report Sans", Arial, sans-serif`
- Benton Sans (brand print face) if the computer has it.
- Otherwise Montserrat, bundled locally as `montserrat-latin.woff2` (SIL Open Font License), so screen and PDF match on any computer and nothing is requested from Google. Copy `admin/fonts/montserrat-latin.woff2` and `admin/fonts/OFL.txt` from the chat plugin into the calendar plugin's `admin/fonts/`.
- Arial is the brand guide's stand-in.

Base: 14px, line-height 1.45. Numbers use `font-variant-numeric: tabular-nums`.

| Element | Size | Weight | Other |
|---|---|---|---|
| Kicker (above title) | 11.5px | 800 | Uppercase, letter-spacing .14em, on angled yellow band |
| Page title (h2) | 34px (26px mobile) | 800 | line-height 1.12, letter-spacing -.01em |
| Date range under title | 15px | 500 | Muted |
| Lead number | 104px (76px mobile) | 800 | Yellow on ink, line-height .9, letter-spacing -.035em |
| Lead label | 20px | 700 | White |
| Lead sub-label | 13.5px | 400 | #d1d3d4 |
| KPI / figure number | 38px (32px mobile) | 800 | line-height 1, letter-spacing -.02em |
| KPI / figure label | 15px | 700 | |
| KPI / figure sub | 12.5px | 400 | Muted |
| Section heading (h3) | 20px | 800 | line-height 1.25, angled chip to its left |
| Sub-heading (h4) | 12px | 800 | Uppercase, letter-spacing .1em |
| Section lead text | 14px | 400 | Muted |
| Note / footnote | 12.5px | 400 | Muted |
| Bar label | 14px | 500 | |
| Bar count | 15px | 800 | Right aligned |
| Table head | 11.5px | 800 | Uppercase, letter-spacing .1em |
| Table body | 14px | 400 (row heading 700, last column 800) | |
| Footer | 12px | 400 | Muted, hairline above |

## 4. Layout

- Report card: white, max-width 980px, padding 40px 44px 30px (24px 16px on mobile), 1px hairline border, square.
- Controls row above the card: date range, presets, filters, Print button pushed right.
- Masthead: kicker, title, date range; 28px below.
- Hero: two columns (1.15fr and 1fr, 36px gap). Left: the dark lead panel. Right: three KPIs stacked.
- Sections: 36px apart, never split across a printed page.
- Pair: two equal columns, 48px gap, for side-by-side panels.
- Figures row: three equal columns, 28px gap.
- Mobile breakpoint: 782px (WordPress admin's own). Everything stacks to one column.

## 5. Components

### Masthead
```html
<header class="sfaf-cal-report-head">
  <p class="sfaf-cal-report-kicker"><span>SFAF events calendar</span></p>
  <h2>Calendar insights</h2>
  <p class="sfaf-cal-report-range">December 1, 2026 to December 31, 2026</p>
</header>
```

### Hero: lead number and three KPIs
The lead panel is ink with a yellow number and a yellow angled stripe at the right edge. Each KPI has an angled chip on the left: ink by default, red with `-gap`, green with `-action`.
```html
<div class="sfaf-cal-r-hero">
  <div class="sfaf-cal-r-primary">
    <span class="sfaf-cal-tile-n sfaf-cal-r-primary-n">1,284</span>
    <span class="sfaf-cal-r-primary-l">Event views</span>
    <span class="sfaf-cal-r-primary-sub">Across 42 events</span>
  </div>
  <ul class="sfaf-cal-r-kpis">
    <li class="sfaf-cal-r-kpi"><span class="sfaf-cal-tile-n">87%</span><span class="sfaf-cal-r-kpi-l">Label</span><span class="sfaf-cal-r-kpi-sub">Detail</span></li>
    <li class="sfaf-cal-r-kpi sfaf-cal-r-kpi-gap">...</li>
    <li class="sfaf-cal-r-kpi sfaf-cal-r-kpi-action">...</li>
  </ul>
</div>
```

### Section with heading chip
The chip is yellow by default. Add `sfaf-cal-r-gaps` for red, `sfaf-cal-r-actions` or `sfaf-cal-r-conversion` for green.
```html
<section class="sfaf-cal-report-section">
  <h3>Most viewed events</h3>
  <p class="sfaf-cal-report-lead">One line saying what this shows.</p>
  ...
  <p class="sfaf-cal-report-note">Footnote or caveat.</p>
</section>
```
Empty state: `<p class="sfaf-cal-report-empty">No events in this range.</p>`

### Bar list
Yellow by default; `sfaf-cal-bars-gap` for red, `sfaf-cal-bars-action` for green. Width is the percentage of the largest value. Inside a `.sfaf-cal-r-pair` the label and count sit above a thinner bar.
```html
<ol class="sfaf-cal-bars sfaf-cal-bars-action">
  <li><span class="sfaf-cal-bar-label">Strut</span><span class="sfaf-cal-bar-track"><span class="sfaf-cal-bar" style="width:72%"></span></span><span class="sfaf-cal-bar-n">318</span></li>
</ol>
```

### Two panels side by side
```html
<div class="sfaf-cal-r-pair">
  <section class="sfaf-cal-report-section sfaf-cal-r-gaps">...</section>
  <section class="sfaf-cal-report-section sfaf-cal-r-actions">...</section>
</div>
```

### Three smaller figures
Chip ink by default, red with `-gap`.
```html
<ul class="sfaf-cal-r-figs">
  <li class="sfaf-cal-r-fig"><span class="sfaf-cal-r-fig-n">12</span><span class="sfaf-cal-r-fig-l">Label</span><span class="sfaf-cal-r-fig-sub">Detail</span></li>
  <li class="sfaf-cal-r-fig sfaf-cal-r-fig-gap">...</li>
  <li class="sfaf-cal-r-fig">...</li>
</ul>
```

### Table
Heavy 3px ink rule under the head, hairlines between rows, no zebra striping. Optional green rate bar in a cell.
```html
<table class="sfaf-cal-conv">
  <thead><tr><th>Program</th><th>Events</th><th>Rate</th></tr></thead>
  <tbody>
    <tr><th>Strut</th><td>14</td><td><span class="sfaf-cal-rate"><span style="width:40%"></span></span>40%</td></tr>
  </tbody>
</table>
```

### Column chart (24 columns, for hour of day; adapt for days)
Flat square yellow columns on a 3px ink baseline, count above each column, axis labels below. Include a hidden-on-print "Show as table" details block for accessibility.
```html
<div class="sfaf-cal-hours" role="img" aria-label="Describe the chart">
  <div class="sfaf-cal-hour"><span class="sfaf-cal-hour-n">3</span><span class="sfaf-cal-hour-bar" style="height:40%"></span></div>
  ...
</div>
<div class="sfaf-cal-hours-axis" aria-hidden="true"><span>12 am</span>...</div>
```
If used for something other than 24 hours, change `repeat(24, ...)` in both rules to the number of columns.

### Controls and presets
```html
<form class="sfaf-cal-report-controls">
  <label>From <input type="date"></label>
  <label>To <input type="date"></label>
  <span class="sfaf-cal-report-presets"><a href="#" aria-current="page">30 days</a><a href="#">90 days</a></span>
  <button type="button" class="button button-primary sfaf-cal-report-print">Print / Save as PDF</button>
</form>
```
The active preset gets a 3px yellow underline.

### Footer
`<footer class="sfaf-cal-report-foot">Source and data notes.</footer>`

## 6. Page structure

```html
<div class="wrap sfaf-cal-report-wrap">
  <h1 class="sfaf-cal-report-screen-title">Calendar insights</h1>
  <form class="sfaf-cal-report-controls">...</form>
  <article class="sfaf-cal-report" id="sfaf-cal-report">
    masthead, hero, sections, footer
  </article>
</div>
```
The color variables live on `.sfaf-cal-report-wrap`, so everything must sit inside it.

## 7. Print / Save as PDF

- US Letter, margins 13mm top and bottom, 12mm sides.
- Only the report prints: WordPress menus, admin bar, notices, the controls row, the screen title and the "Show as table" block are hidden.
- The card loses its border and padding; the screen layout is kept since it is already a page.
- `print-color-adjust: exact` keeps every fill (bars, chips, dark panel) on paper.
- Sections, bar rows, table rows and the hero never split across pages; headings never end a page.
- Heading chips move inside the margin on paper.
- The Print button calls `window.print()`.

## 8. Do not copy from the chat plugin

- The question log, Recent exchanges and unanswered tables, the Insights banner, key status, and the chat Appearance preview are chat-specific and are left out below.
- Anything about Gemini, tokens or speed.
- WordPress's default admin styles for settings forms stay as they are; this look applies to the report only.

## 9. CSS (copy into the calendar plugin's admin stylesheet)

The font URL assumes the CSS file is in `admin/css/` and the font in `admin/fonts/`.

```css
@font-face {
  font-family: "SFAF Cal Report Sans";
  font-style: normal;
  font-weight: 400 800;
  font-display: swap;
  src: url("../fonts/montserrat-latin.woff2") format("woff2");
}
.sfaf-cal-report-wrap { --r-ink: #373433; --r-yellow: #FFD900; --r-green: #8CC745; --r-red: #F04937; --r-line: #dcdad8;
  --r-track: #efeeec; --r-muted: #625e5c; --r-angle: -9.5deg;
  --r-font: "Benton Sans", "BentonSans", "SFAF Cal Report Sans", Arial, sans-serif; }
.sfaf-cal-report-controls { display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: flex-end; margin: 16px 0; max-width: 980px; }
.sfaf-cal-report-controls label { display: flex; flex-direction: column; gap: 4px; font-weight: 600; }
.sfaf-cal-report-controls select, .sfaf-cal-report-controls input[type="date"] { font-weight: 400; min-height: 32px; }
.sfaf-cal-report-presets { display: flex; gap: 12px; align-items: center; min-height: 32px; }
.sfaf-cal-report-print { margin-left: auto !important; }

.sfaf-cal-report { background: #fff; color: var(--r-ink); max-width: 980px; padding: 40px 44px 30px; border: 1px solid var(--r-line);
  border-radius: 0; box-sizing: border-box; font-family: var(--r-font); font-size: 14px; line-height: 1.45; }
.sfaf-cal-report h2, .sfaf-cal-report h3, .sfaf-cal-report h4 { font-family: var(--r-font); color: var(--r-ink); }

/* Masthead: the kicker sits on a yellow band cut at the logo's angle. */
.sfaf-cal-report-head { margin-bottom: 28px; }
.sfaf-cal-report-kicker { margin: 0 0 12px; display: inline-block; position: relative; padding: 5px 18px 5px 12px;
  font-size: 11.5px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: var(--r-ink); }
.sfaf-cal-report-kicker::before { content: ""; position: absolute; inset: 0; background: var(--r-yellow); transform: skewX(var(--r-angle)); transform-origin: 0 100%; z-index: 0; }
.sfaf-cal-report-kicker span { position: relative; z-index: 1; }
.sfaf-cal-report-head h2 { margin: 0; font-size: 34px; line-height: 1.12; font-weight: 800; letter-spacing: -.01em; }
.sfaf-cal-report-range { margin: 6px 0 0; font-size: 15px; font-weight: 500; color: var(--r-muted); }

/* Headline numbers: one lead figure, three smaller ones beside it. */
.sfaf-cal-r-hero { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: 0 36px; align-items: stretch; margin-bottom: 8px; }
.sfaf-cal-r-primary { position: relative; overflow: hidden; background: var(--r-ink); color: #fff; padding: 26px 64px 24px 28px;
  display: flex; flex-direction: column; justify-content: flex-end; min-height: 210px; }
.sfaf-cal-r-primary::after { content: ""; position: absolute; top: -2px; bottom: -2px; right: 26px; width: 16px; background: var(--r-yellow);
  transform: skewX(var(--r-angle)); }
.sfaf-cal-r-primary-n { display: block; font-size: 104px; line-height: .9; font-weight: 800; letter-spacing: -.035em; color: var(--r-yellow);
  font-variant-numeric: tabular-nums; }
.sfaf-cal-r-primary-l { display: block; margin-top: 14px; font-size: 20px; font-weight: 700; }
.sfaf-cal-r-primary-sub { display: block; margin-top: 2px; font-size: 13.5px; color: #d1d3d4; }

.sfaf-cal-r-kpis { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; justify-content: space-between; }
.sfaf-cal-r-kpi { position: relative; margin: 0; padding: 12px 0 12px 26px; border-bottom: 1px solid var(--r-line);
  display: grid; grid-template-columns: 104px 1fr; grid-template-areas: "n l" "n sub"; column-gap: 12px; align-items: center; }
.sfaf-cal-r-kpi:first-child { padding-top: 2px; }
.sfaf-cal-r-kpi:last-child { border-bottom: 0; padding-bottom: 2px; }
.sfaf-cal-r-kpi::before { content: ""; position: absolute; left: 4px; top: 14px; bottom: 14px; width: 8px; background: var(--r-ink); transform: skewX(var(--r-angle)); }
.sfaf-cal-r-kpi:first-child::before { top: 4px; }
.sfaf-cal-r-kpi:last-child::before { bottom: 4px; }
.sfaf-cal-r-kpi-gap::before { background: var(--r-red); }
.sfaf-cal-r-kpi-action::before { background: var(--r-green); }
.sfaf-cal-r-kpi .sfaf-cal-tile-n { grid-area: n; min-width: 2.6ch; font-size: 38px; line-height: 1; font-weight: 800; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
.sfaf-cal-r-kpi-l { grid-area: l; align-self: end; font-size: 15px; font-weight: 700; }
.sfaf-cal-r-kpi-sub { grid-area: sub; align-self: start; font-size: 12.5px; color: var(--r-muted); }

/* Sections. Each heading carries a small chip in its color, at the logo's angle. */
.sfaf-cal-report-section { margin-top: 36px; break-inside: avoid; page-break-inside: avoid; }
.sfaf-cal-report-section h3 { position: relative; font-size: 20px; line-height: 1.25; font-weight: 800; margin: 0 0 4px; }
.sfaf-cal-report-section h3::before { content: ""; position: absolute; left: -21px; top: 3px; bottom: 3px; width: 9px; background: var(--r-yellow); transform: skewX(var(--r-angle)); }
.sfaf-cal-r-gaps h3::before { background: var(--r-red); }
.sfaf-cal-r-actions h3::before, .sfaf-cal-r-conversion h3::before { background: var(--r-green); }
.sfaf-cal-report-section h4 { font-size: 12px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; margin: 22px 0 10px; }
.sfaf-cal-report-lead { margin: 0 0 16px; color: var(--r-muted); }
.sfaf-cal-report-note { font-size: 12.5px; color: var(--r-muted); margin: 12px 0 0; }
.sfaf-cal-report-empty { color: var(--r-muted); margin: 6px 0; }

/* Two panels side by side: what went wrong, and what people did. */
.sfaf-cal-r-pair { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 0 48px; }

/* Bars: flat and square. Wide sections put label, bar and count on one line; the two
   side-by-side panels put the label and count over the bar. */
.sfaf-cal-bars { list-style: none; margin: 0; padding: 0; }
.sfaf-cal-bars li { display: grid; grid-template-columns: minmax(150px, 30%) 1fr 48px; gap: 14px; align-items: center; margin: 0 0 8px; }
.sfaf-cal-bar-label { font-size: 14px; font-weight: 500; overflow-wrap: anywhere; }
.sfaf-cal-bar-track { background: var(--r-track); height: 20px; display: block; }
.sfaf-cal-bar { display: block; height: 100%; background: var(--r-yellow); }
.sfaf-cal-bars-gap .sfaf-cal-bar { background: var(--r-red); }
.sfaf-cal-bars-action .sfaf-cal-bar { background: var(--r-green); }
.sfaf-cal-bar-n { font-size: 15px; font-weight: 800; text-align: right; font-variant-numeric: tabular-nums; }
.sfaf-cal-r-pair .sfaf-cal-bars li { grid-template-columns: 1fr auto; grid-template-areas: "label n" "track track"; gap: 3px 10px; margin-bottom: 11px; }
.sfaf-cal-r-pair .sfaf-cal-bar-label { grid-area: label; }
.sfaf-cal-r-pair .sfaf-cal-bar-n { grid-area: n; }
.sfaf-cal-r-pair .sfaf-cal-bar-track { grid-area: track; height: 12px; }

/* Conversion table: a heavy rule under the head, hairlines between rows. */
.sfaf-cal-conv { border-collapse: collapse; width: 100%; font-size: 14px; font-family: var(--r-font); }
.sfaf-cal-conv th, .sfaf-cal-conv td { text-align: left; padding: 9px 10px; border-bottom: 1px solid var(--r-line); }
.sfaf-cal-conv thead th { border-bottom: 3px solid var(--r-ink); font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .1em; }
.sfaf-cal-conv tbody th { font-weight: 700; }
.sfaf-cal-conv td { font-variant-numeric: tabular-nums; }
.sfaf-cal-conv td:last-child { font-weight: 800; white-space: nowrap; }
.sfaf-cal-rate { display: inline-block; width: 120px; height: 12px; background: var(--r-track); margin-right: 10px; vertical-align: -1px; }
.sfaf-cal-rate span { display: block; height: 100%; background: var(--r-green); }

.sfaf-cal-report-foot { margin-top: 36px; padding-top: 12px; border-top: 1px solid var(--r-line); font-size: 12px; color: var(--r-muted); }


.sfaf-cal-report-presets a[aria-current] { color: var(--r-ink); font-weight: 700; text-decoration: none; border-bottom: 3px solid var(--r-yellow); }

/* Three smaller figures from the log, each with a chip like the KPIs. Not .sfaf-cal-tile-n. */
.sfaf-cal-r-figs { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 28px; }
.sfaf-cal-r-fig { position: relative; margin: 0; padding: 4px 0 4px 26px; display: flex; flex-direction: column; }
.sfaf-cal-r-fig::before { content: ""; position: absolute; left: 4px; top: 6px; bottom: 6px; width: 8px; background: var(--r-ink); transform: skewX(var(--r-angle)); }
.sfaf-cal-r-fig-gap::before { background: var(--r-red); }
.sfaf-cal-r-fig-n { font-size: 38px; line-height: 1; font-weight: 800; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
.sfaf-cal-r-fig-l { margin-top: 6px; font-size: 15px; font-weight: 700; }
.sfaf-cal-r-fig-sub { font-size: 12.5px; color: var(--r-muted); }

/* By hour: 24 flat, square columns on a heavy baseline, each count above its column. */
.sfaf-cal-hours { display: grid; grid-template-columns: repeat(24, minmax(0, 1fr)); gap: 3px; height: 170px; align-items: end; border-bottom: 3px solid var(--r-ink); }
.sfaf-cal-hour { height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: stretch; }
.sfaf-cal-hour-n { font-size: 10.5px; font-weight: 800; text-align: center; font-variant-numeric: tabular-nums; min-height: 14px; }
.sfaf-cal-hour-bar { display: block; background: var(--r-yellow); max-height: calc(100% - 14px); }
.sfaf-cal-hours-axis { display: grid; grid-template-columns: repeat(24, minmax(0, 1fr)); gap: 3px; margin-top: 4px; }
.sfaf-cal-hours-axis span { font-size: 11px; color: var(--r-muted); text-align: left; white-space: nowrap; }
.sfaf-cal-hours-table { margin-top: 12px; }
.sfaf-cal-hours-table summary { cursor: pointer; font-weight: 600; }
.sfaf-cal-hours-table > div { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 0 16px; margin-top: 8px; }
.sfaf-cal-hours-table > div > div { display: flex; justify-content: space-between; border-bottom: 1px solid var(--r-line); padding: 4px 0; font-variant-numeric: tabular-nums; }


@media (max-width: 782px) {
  .sfaf-cal-report { padding: 24px 16px; }
  .sfaf-cal-report-head h2 { font-size: 26px; }
  .sfaf-cal-r-hero, .sfaf-cal-r-pair { grid-template-columns: minmax(0, 1fr); }
  .sfaf-cal-r-primary { min-height: 0; margin-bottom: 18px; }
  .sfaf-cal-r-primary-n { font-size: 76px; }
  .sfaf-cal-report-section h3 { padding-left: 20px; }
  .sfaf-cal-report-section h3::before { left: 1px; }
  .sfaf-cal-r-kpi { grid-template-columns: 84px 1fr; }
  .sfaf-cal-r-kpi .sfaf-cal-tile-n { font-size: 32px; }
  .sfaf-cal-bars li { grid-template-columns: minmax(100px, 40%) 1fr 40px; }
  .sfaf-cal-rate { width: 60px; }
  .sfaf-cal-report-print { margin-left: 0 !important; }
  .sfaf-cal-r-figs { grid-template-columns: minmax(0, 1fr); gap: 14px; }
  .sfaf-cal-hour-n { visibility: hidden; }
  .sfaf-cal-hours-axis span:nth-child(3n+2) { visibility: hidden; }
}

/* Print / Save as PDF: the report alone, on white, with its colors. The screen layout
   is kept (it is already a page), only a little tighter. */
@media print {
  @page { size: letter; margin: 13mm 12mm; }
  html, body, #wpwrap, #wpcontent, #wpbody, #wpbody-content { background: #fff !important; }
  #adminmenumain, #adminmenuback, #adminmenuwrap, #wpadminbar, #wpfooter, #screen-meta, #screen-meta-links,
  .notice, .update-nag, .sfaf-cal-report-controls, .sfaf-cal-report-screen-title, .sfaf-cal-hours-table { display: none !important; }
  #wpcontent, #wpbody-content { margin: 0 !important; padding: 0 !important; }
  html.wp-toolbar { padding-top: 0 !important; }
  .wrap { margin: 0 !important; }
  .sfaf-cal-report { border: 0; padding: 0; max-width: none; }
  .sfaf-cal-report, .sfaf-cal-report *, .sfaf-cal-report *::before, .sfaf-cal-report *::after { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .sfaf-cal-r-hero { grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); }
  .sfaf-cal-r-pair { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
  .sfaf-cal-r-hero, .sfaf-cal-r-pair > .sfaf-cal-report-section, .sfaf-cal-bars li, .sfaf-cal-conv tr, .sfaf-cal-r-figs, .sfaf-cal-r-hours { break-inside: avoid; page-break-inside: avoid; }
  .sfaf-cal-r-figs { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .sfaf-cal-report-section h3, .sfaf-cal-report-section h4 { break-after: avoid; page-break-after: avoid; }
  /* Paper has no margin to hang the heading chips in, so they move inside. */
  .sfaf-cal-report-section h3 { padding-left: 20px; }
  .sfaf-cal-report-section h3::before { left: 1px; }
}
```
