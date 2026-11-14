# Navigation layout update

Latest direction: the sidebar arrangement below is superseded by the user's horizontal-navigation reference. The shared shell now uses a white identity/search/account row and a dark horizontal navigation row. On phones navigation scrolls within its row; the page does not overflow. The tracking map remains a separate view.

The shared app topbar has been removed. Search lives below the sidebar brand; account details, session time and logout live in its footer. Page titles remain in the main page content so the dashboard starts directly with its banner.

On narrow screens a Menu button opens the sidebar, with a dismissing backdrop and Escape handling. Navigation updates reset its expanded state. Logout confirmation uses the stable logout-form ID after relocation.

Validation: Blade rendered for administrator, operator and customer with one instance each of search, clock, logout and menu controls, and no topbar. JavaScript syntax and Blade compilation passed. Node checks exercised sidebar state and the existing global-search submission handler. A temporary preview of the rendered template and actual administrator dashboard renderer was used to inspect desktop/mobile layout and confirm logout cancellation and menu Escape handling in-browser. The preview used empty shipment data and was removed afterwards.
