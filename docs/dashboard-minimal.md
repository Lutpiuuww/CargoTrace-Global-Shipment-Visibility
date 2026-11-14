# Minimal dashboard and horizontal navigation

Only the horizontal navigation from the supplied reference is adopted. Maps stay on their existing page. The shared horizontal shell applies to administrator, operator and customer roles with their existing visibility rules.

The staff dashboard uses one quiet metric strip, two labeled horizontal comparisons and an optional advanced-analysis disclosure. Five shipment statuses use the five selected palette colors; air, sea and land use distinct colors. Records without a mode form a separate labeled category so totals remain reconcilable. ETA labels refer to delays rather than claiming arrival performance.

Cargo records are grouped by commodity, with shipment count and summed declared value. Expanding a group exposes the individual shipment links. Three groups and three active issues are shown initially, with existing links to full lists. Repeated nested cards, colored category blocks and strong shadows are removed. Error severity keeps readable text and distinct colors.

Validation: actual local workspace responses were read without data changes. All three role templates rendered successfully. Node checks verified staff rendering, distinct chart colors, reconciliation of mode totals and lazy chart initialization. Browser previews verified advanced analysis, cargo expansion, horizontal navigation and no page overflow at 390×844. No console errors were observed. Preview files and local response snapshots were removed after checking.
