# Monitoring UI

Updated 19 November 2026. Direction: owner's monitoring reference; Antislop during mode from the existing conversation. ENERGY 1 / RHYTHM 2 / MOTION 1 as in DESIGN.md.

## Layout and Purpose

- Three-part overview: real task completion, evaluator group count, selected version's scale.
- The circular indicator encodes actual completion; it is not a decorative orb. The same number/count is provided as accessible text beside it.
- The white list surface is unframed, not nested floating cards. Desktop columns align evaluator identity, frozen level/department, progress, status, and disclosure.
- Native details/summary keep target lists inline and keyboard-operable. Pending and completed states use text as well as color. The chevron has a fixed target area and rotates only on disclosure.
- All previous filters remain, including super-admin OPD, evaluator department and level snapshots, search, task status, and page size 10/25/50/100.
- The footer page-size select belongs to the existing GET filter form and resets pagination through a fresh submission. Pagination continues to count evaluators, not individual tasks.
- Per-department progress and the super-admin reminder command remain below the main list; OPD administrators do not gain write privileges.

## Count Semantics

The overview uses scopedTasks: period + evaluator department + evaluator level. Search/status narrow groups and visible target lists without changing period completion. Each evaluator's progress/status uses all their scoped assignments, while expanded rows show matching targets only. The on-page caption makes this distinction explicit.

Unknown legacy progress and periods without tasks display a dash, not a fabricated zero-percent performance score. No backend scoring or authorization changes.

## Printing

Cetak invokes the browser print dialog for the current paginator page. Before printing, evaluator details on that page are temporarily opened; after printing/cancelling, their original state is restored. Print output names the selected period/OPD, page number, WIB timestamp, and current-page scope. No claim of a full-period export or server-generated PDF.

## Verification Gate

- Hard Gate: PHP render/feature coverage verifies real counts, status/search filters, page-size association, inline detail markup, unknown legacy progress, frozen snapshot filtering, and existing role isolation. Visual browser and print-dialog verification are pending because the browser access host is unavailable.
- Purpose-Gate PASS for source changes: icons map to print/search/disclosure actions; ring is data-driven; badges carry task state; no decorative assets or synthetic numbers added.
- Liveliness PASS for source direction: supplied SIKAP identity retained; summary/list/detail hierarchy follows the monitoring task, not a new marketing composition.
- Craftsmanship: automated test results reported in the task response; no claim of pixel equivalence, exhaustive accessibility compliance, or tested physical print output. Browser screenshot, responsive geometry, and actual beforeprint/afterprint behavior still need interactive verification.
