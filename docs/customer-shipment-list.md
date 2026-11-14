# Customer shipment list

The portal now shows a compact shipment list rather than large cards. Each row includes number, transport mode, cargo, origin, destination, status and ETA. Carrier and declared value remain in shipment details. Both the shipment number and Rincian action retain the existing data-open handler.

On screens below 900px each row reflows into labeled fields. Status names are localized, delay information appears only when relevant, unknown transport modes stay explicitly unknown and the empty-filter state remains available. Filter controls expose their selected state with aria-pressed; the old Ada Kendala label is now Terlambat because it filters ETA delay rather than all exception types.

Checks passed for rendering, HTML escaping, missing data and empty state. Browser previews using three records transcribed from the supplied screenshot verified the delay filter, empty delivered filter and mobile layout without horizontal page overflow at 390×844. No console errors were observed. The temporary preview was removed. No shipment data or backend detail endpoints were changed.
