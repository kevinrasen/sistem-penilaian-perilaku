# Visualisasi Penilaian

Updated 19 November 2026. Direction: owner's Analisis Perilaku Pegawai screenshot. The Figma Make link could not be read through available tools; no claim of inspecting its source or exact pixel parity. Antislop during mode continues the existing session choice, with DESIGN.md's ENERGY 1 / RHYTHM 2 / MOTION 1.

## Layout

Filters, profile summary, radar with adjacent insights, and aspect table follow the supplied hierarchy. White sections remain unframed bands rather than nested floating cards. Existing OPD/period/department/employee filters, question bubbles, employee bubbles, and exploration threshold remain available. On narrower screens the analysis columns stack; only the detailed table has local horizontal scrolling.

## Data Contract

- AssessmentCalculator first excludes incomplete reports, answers outside the instrument range, and reports whose aspect IDs do not exactly match the selected version.
- The profile uses the current employee/department filters. With no employee selected it aggregates all valid reports in that scope.
- Overall score is the mean of valid report averages, with equal weight per report, not equal weight per employee. Aspect scores use the corresponding raw answers.
- The benchmark is all valid reports in the same authorized period and instrument version, across departments. It includes the selected employee and deliberately ignores employee/department filters. Different OPDs, periods, and scales are not pooled.
- Recommendation percentage is the number of valid reports suggesting promotion divided by valid report count. It is evaluator opinion, not an automated eligibility decision or system recommendation.
- Categories use unrounded values and the version's configured boundaries; displayed scores have two decimals. Boundaries and formulas remain provisional pending institutional approval.
- All tied highest/lowest aspects are retained. When all aspect means match, insights say the profile is balanced rather than inventing a unique strength or weakness.
- Missing data stays null with an explicit empty state. It is not plotted as zero. Instruments with fewer than three aspects use bars instead of radar.
- Chart.js renders the profile in blue and the period benchmark as a dashed line. The accompanying HTML table provides the same values without relying on canvas or color alone.
- Recap navigation preserves the selected period, OPD, department, employee, and exploration threshold.

## Verification

- PHP suite: 98 tests, 815 assertions passed after these changes. Includes report weighting, empty data, boundary precision, ties, valid-report filtering, scoped profile vs full-period benchmark, and existing authorization regressions.
- JavaScript suite: 12 tests passed, including radar/bar selection, instrument bounds, ID alignment, null handling, and existing bubble/monitoring logic.
- Production Vite build completed. Browserslist printed a nonblocking outdated compatibility-data warning; dependency metadata was not changed for this UI task.
- git diff --check passed.
- Browser access host is unavailable. Desktop/mobile screenshot comparison, actual canvas painting, tooltip interaction, keyboard walkthrough, and geometry checks remain unverified. No exhaustive accessibility or Core Web Vitals claim.
