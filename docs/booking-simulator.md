# Customer bookings and internal payment simulator

CargoTrace can demonstrate a customer booking from price calculation through test payment and staff scheduling. It does not connect to a bank, card network or payment gateway. Never enter actual card details, pay a QR code or transfer funds for this flow.

## Enable locally

From the repository root, after the normal README installation:

```powershell
php artisan migrate
php artisan db:seed --class=GlobalNetworkSeeder
php artisan cargotrace:seed-booking-rates
```

The migration adds `booking_rates`, `shipment_orders` and `simulated_payments`. It does not reset existing shipments. The global network seeder adds Indonesian city and port references across major island groups alongside worldwide ports and airports. The optional rate command adds ten example corridors. Both preserve existing rates, accounts and shipment histories when rerun. Generated prices are distance-based estimates, not carrier quotes. City hubs represent approximate city centers rather than contracted collection depots.

No API key, payment-provider account or additional gateway dependency is required. Standard hosting and database costs are separate. The Wasmer preparation script includes the new application code, migrations and command; its owner must rebuild the package and run migrations separately before using the new pages. This task does not publish anything.

## Customer flow

1. Open **Orders & payments** in the workspace, then **Book a shipment**.
2. Select origin, destination and transport mode, then enter one consignment's weight, outer dimensions, collection/delivery contacts and addresses. Sea mode requires ports at both ends; land mode is limited to one country. Addresses must belong to the selected cities; staff must verify serviceability. Multiple parcels, dangerous goods, insurance and customs processing are outside this demonstration.
3. Choose optional packing and calculate the quote. The server calculates volumetric kilograms as `length × width × height / divisor`, takes the greater of actual and volumetric weight and rounds up to a whole kilogram. Total IDR is `base charge + billable kg × per-kg charge + optional packing`.
4. Review the breakdown and create an order. A quote expires after 30 minutes; recalculating replaces the previous quote in that session. Editing the form disables its old confirmation button. The server rejects expired/replaced quotes and tariff changes regardless of browser behavior.
5. Choose QRIS, virtual account, card or crypto and select **Confirm payment**. Each method records the order amount internally. No bank details, wallet connection or transfer is needed. After the payment deadline, create a new booking.
6. **Paid** orders unlock **Download invoice**. The PDF identifies the internal record and states that no funds were transferred. Staff can filter orders by the latest payment method and inspect the reference, amount and time. Confirmed booking value measures order value, not cash receipts. Staff schedule dispatch separately.

The quote, order and payment total are calculated on the server. Posted prices, customer IDs and payment-status overrides do not control the order. Customer records and invoices are owner-scoped; successful payments cannot be downgraded by another simulator attempt. Unique quote/payment keys and database locks protect repeated submissions.

## Staff and administrator flow

Operators and administrators can inspect bookings, contact details, saved prices and payment history. After a successful test payment they assign an active carrier and UTC departure/arrival schedule. This creates exactly one operational shipment in `CREATED`, using the existing shipment service, initial tracking event, customer notification and audit trail. Existing operational status-transition rules still apply.

Administrators can add tariffs and activate/deactivate them under **Booking tariffs**. Operators can inspect tariffs but cannot change them. Active administrator tariffs take precedence; otherwise a distance-based estimate is calculated and saved for the selected pair and mode. The quote marks domestic, Indonesian export/import or other cross-border movement. The mode and route need staff review: the application does not validate road connectivity, carrier schedules, customs eligibility or actual service coverage. Stored order prices stay unchanged when a rate is disabled or a replacement rate is added.

## Interface and boundaries

The pages reuse CargoTrace's logo, teal/peach identity and existing styles, with a separate responsive booking stylesheet. The quote total is the primary focus; contact fields remain grouped together and the route/price breakdown is retained beside the form on desktop. No decorative animation is added to payment decisions. Visual dials: energy 1, rhythm 2, motion 0. Form reflow, visible focus, labelled fields and native POST forms support keyboard and narrow-screen use.

The ten-language selector and saved language preference are retained. Main booking navigation/actions have ten-language translations; additional booking labels have Indonesian translations and otherwise fall back to English. Transaction records, entered addresses and generated PDF content are not automatically translated. This is not a fully translated checkout for all ten locales.

Before any future real-payment release, replace the simulator endpoint with a verified gateway flow, signed callbacks, reconciliation and real refund/cancellation handling, and replace example tariffs with approved service/pricing rules. Keep this simulator visibly labelled and do not treat its `PAID` records as real revenue.

## Verification

`tests/Feature/BookingTest.php` contains 13 tests exercising quote math and tamper resistance, route/input validation, JSON session serialization, quote expiry and rate changes, repeated submissions, payment retries/deadlines, invoice access, cross-customer isolation, role boundaries, sample-rate preservation and staff fulfillment through the existing tracking service. It uses SQLite in memory, not the working MySQL database. The full backend suite passed with 97 tests and 1,442 assertions. The existing 48 UI source checks, motion checks and globe/locale checks also passed.

Browser QA used separate SQLite data and real form submissions: quote/edit/recalculate, failed then successful test payment, PDF download, staff carrier assignment and read-only operator tariffs. Desktop, 768 px and 390 px layouts were inspected; Indonesian navigation and Arabic RTL were exercised without page overflow. No browser JavaScript exceptions occurred. Remaining booking copy outside the translated labels falls back to English as described above.

```powershell
php vendor/phpunit/phpunit/phpunit --filter BookingTest
```
