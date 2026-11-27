# Rekap & Laporan UI Refinement

## Current: One Page Without Tabs - 26 November 2026

Latest owner instruction supersedes the earlier tab layout below. The page always displays employee recap; opening an employee reveals aspect averages and that employee's individual reports, including excluded reports. Opening a report reveals raw aspect answers. Report lists are grouped once by evaluatee ID from already authorized/filtered data; no additional queries or calculation changes. Unique employee heading IDs and report detail IDs preserve accessible disclosure targets. CSV/print remain on the main header. Legacy /admin/reports redirects to the unified page with filters and without tab; old tab parameters on summary no longer change the view. Filter forms no longer emit tab fields. PRD and demo/prompt documents were updated.

Verification: 107 PHP tests / 894 assertions and 17 JavaScript tests passed. Coverage includes report grouping under the correct employee, excluded reports, filters, legacy links and OPD boundaries. Playwright at 390x900 and 1366x900 confirmed no tabs, employee/report disclosure expansion, no document overflow and no axe violations in both collapsed and expanded states. Desktop expanded screenshot inspected. Browser evidence is in temporary results/unified-reports*. Server audit stopped after checking; production data unchanged. No new build required for these Blade/public CSS changes. NVDA and large datasets remain untested.

## Reference Layout Update - 26 November 2026

Reworked the reports screen following the owner's latest reference. Header actions now contain print/PDF and a primary CSV download; both are still scoped to the recap tab and preserve filters. Navigation tabs remain separate URLs. A continuous white workspace groups filters, period/instrument context and the table. No new calculation or data source was introduced.

The recap now has six columns: identity plus historical department, valid/excluded reports, raw average, temporary conversion, evaluator opinions and disclosure. Low-report counts and percentages remain in each employee's expandable detail. The calculation warning moved to a footer disclosure, not removed. No aggregate conclusion block was added. Individual report details and both tab flows remain available. A duplicated visible heading on the individual tab was made screen-reader-only.

Verification: 47 AssessmentTest cases / 244 assertions and the report-filter JavaScript regression passed. Browser checks on both tabs at 390x900 and 1366x900 found no axe violations or document overflow; employee/report disclosures opened successfully. Screenshots were inspected for recap desktop/mobile and individual reports desktop. The final heading-only cleanup was source-reviewed. Existing export feature coverage passed in AssessmentTest; actual exported files were not downloaded in this browser check. Other viewport sizes, NVDA and large datasets were not checked. Temporary browser evidence: `%LOCALAPPDATA%/Temp/sikap-ui-audit/results/reports-new*`.

Updated 19 November 2026. Implements the owner's approved UI UX Pro Max review, using the existing Laravel/Blade/Bootstrap interface and SIKAP tokens. No new dependencies, calculations, access rules, export formats, or workflow changes.

## Changes

- Show the selected period/OPD and active department/employee context above the two existing navigation tabs. Employee scope remains preserved in filter submission and tab links.
- Scope typography and responsive rules to reports.css and reports-page. Table headings use 12px sentence case; numeric columns use right alignment and tabular figures.
- Keep table scrolling local. A sticky identity column remains visible; in individual reports, evaluatee identity is now first, followed by evaluator and date. Collapsed detail rows are not sticky.
- Retain both existing exports on the recap tab, all per-report details, recommendation opinions, and original period/category warnings. No aggregate conclusion section is reintroduced.
- Valid individual scores show numeric values and category text using the existing unrounded boundary comparisons. Invalid reports use neutral text, never a low-score badge. Their original details remain inspectable.
- Add explicit table/scroll-region names and row/column header scopes. The shared layout now preserves explicit region names instead of adding a competing generic label.
- Detail controls and page tabs have 44px minimum height; filters stack on smaller screens. Existing native links, disclosure semantics, focus outlines, and keyboard-scroll regions are retained.

## Verification

99 PHP tests / 840 assertions and 13 JavaScript tests passed. Production Vite build passed, with an existing nonblocking Browserslist-data warning. Feature coverage checks visible employee context on both tabs, header semantics, score categories, neutral invalid state, and preserved disclosure targets; the full suite also covers exports and OPD isolation. git diff --check passed.

Screenshot geometry, actual sticky-column behavior, zoom, screen-reader announcement, and physical keyboard navigation require a live browser review. No claim of pixel parity, measured accessibility conformance, or a complete device audit.
