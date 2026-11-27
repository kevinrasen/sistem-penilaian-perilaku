# Rekap & Laporan Implementation Plan

**Goal:** Apply the owner's approved design: remove Kesimpulan Hasil and combine summary/report navigation without losing either dataset.

**Architecture:** Keep admin.summary as the canonical URL with server-rendered rekap and individual-report tabs. Redirect admin.reports to the individual tab, preserving filters after scope authorization. Reuse the existing report table as a partial.

**Tech Stack:** Laravel, Blade, Bootstrap; no new dependencies or schema changes.

**Approved Design:** One sidebar item Rekap & Laporan; shared filters; two tabs; preserve exports and detail disclosure. Remove the aggregate conclusion from dashboard and summary, not individual aspect details or visualizations.

## Tasks

- [x] Update feature tests for both tabs, filter-preserving legacy redirect, removed conclusions, and unchanged access restrictions; run to confirm failure.
- [x] Extract individual table; add canonical tabs and shared filters; preserve selected tab on filter submission; consolidate navigation labels; remove aggregate conclusion includes.
- [x] Run PHP/JS suites and build; check diff and local server. Browser validation is subject to the available UI connection.

## Constraints and Review Focus

Preserve OPD isolation and all existing edits. No scoring changes, dependencies, commits, or push. Legacy links must not drop employee/period/department filters. Invalid tab values must not load arbitrary views. Empty states remain specific to the selected tab. Individual details and exports retain existing authorization. Shared filters must retain tab selection.

## Verification

PHP: 98 tests / 826 assertions passed. JavaScript: 13 tests passed. Production Vite build passed (nonblocking stale Browserslist data warning). Local landing returned HTTP 200; git diff --check passed. Browser screenshot/keyboard verification remains pending because the browser host was unavailable in this session. Filter changes clear the prior employee and threshold when changing period or OPD to avoid submitting values from a different instrument scale. No data/schema/scoring changes.
