# First-screen banner and video

The corrected user preference is a vertical composition: wide banner first, staff page heading second, video panel third. The customer welcome banner likewise sits above its video panel. The video panel retains explanatory copy beside the video on desktop and above it on phones. The banner uses the approved panoramic image crop; the video preserves its full frame.

The intro measures available viewport space after navigation, budgets height for banner, heading, gaps and panel padding, and assigns the remaining space to the video while keeping its 16:9 proportions. It recalculates after rendering, navigation resizing and font loading. Dashboard/view navigation resets the page scroll to the top.

Validation: all three role templates and dashboard renderers passed checks. Browser previews exercised production styling and experience script with empty data, excluding authentication and unrelated API calls. On the default 1280×720 display, the administrator video bottom was approximately 684px. On 390×667 phone previews, the operator video bottom was approximately 615px and the customer video bottom 634px. All started at scrollY=0 with the banner above the video. No console errors were observed. Syntax checks and Blade compilation passed. Temporary preview pages were removed.
