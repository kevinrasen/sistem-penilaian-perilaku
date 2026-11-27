# SIKAP Design Direction

## Identity and Audience

Sistem Penilaian Perilaku Pegawai, BKPSDM Kota Bekasi. Primary users are BKPSDM administrators, OPD monitoring administrators, and employees completing assigned assessments.

Direction comes from the owner's Figma screenshots and the existing SIKAP interface, not a new visual identity. Keep the uploaded Diskom logo and actual Bekasi photograph. No new brand assets or invented employee imagery.

## Design Read

ENERGY 1 / RHYTHM 2 / MOTION 1. Quiet administrative work, with hierarchy changing according to the task: OPD/instrument master-detail, employee tables, period comparison cards, and assessment questions. Motion is limited to interaction feedback and disclosure; honor reduced motion.

Blue is reserved for primary actions and selected navigation. Navy anchors navigation; pale neutral surfaces support dense scanning. Green, amber, and red communicate explicit, text-labelled states and score categories, never decoration. Keep category thresholds tied to instrument versions.

Inter with Arial fallback supports compact Indonesian labels, numerals, and repeated table scanning. No negative or expanded tracking. Readable supporting text takes priority over matching the tiny labels in a reference screenshot.

## Composition

- Sidebar navigation remains available on every signed-in page; mobile uses an accessible offcanvas.
- Unframed page sections and restrained white work surfaces, without floating section cards or stacked card shells.
- Cards are individual repeated entities, such as periods, with radius at most 8px. Equal period anatomy enables comparison of dates, instrument, task counts, and lifecycle actions.
- Focus every screen on its real job. Periods answer which evaluation is running, what remains, and what lifecycle action is allowed.
- Tables may scroll within their own labelled region on narrow screens; the page itself must not overflow.
- Forms keep visible labels, native controls, readable validation, and explicit save/cancel actions.
- Bootstrap Icons remain the established icon set; calendars, pencils, filters, and tables describe real actions. Icon-only controls need names and tooltips.

## Evidence and Safety

No invented metrics, automatic promotion decisions, security claims, or fabricated trends. Task progress counts saved reports matching assigned pairs. Draft tasks do not exist yet; legacy completion may be unknown. Empty does not mean zero performance.

Preserve role boundaries, instrument immutability, snapshot history, all existing dropdowns, pagination, and CSRF protections. Use isolated synthetic data for browser checks and record verification limits instead of claiming full accessibility certification.
