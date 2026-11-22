# Release audit: 20 November 2026

Scope: authentication and role boundaries, customer bookings, simulated payment/invoice flow, operational shipment integration, dependency advisories and the locally prepared Wasmer package. Source review and tests were used; the codebase graph service was unavailable. This is a scoped release check, not a claim that every possible screen or failure has been exhausted.

## Findings corrected

| Priority | Finding | Resolution |
| --- | --- | --- |
| High | The existing 17 November build did not contain the booking service, booking migrations or simulator. | The production package was rebuilt from final sources, including the readiness command and fresh checksums. |
| High | Windows `Compress-Archive` produced backslash-separated ZIP entry names, which are not portable paths for Linux extraction. | The builder now writes ZIP entries explicitly using forward slashes. Archive entry paths and every staged/archived file hash are verified. |
| Low | The checksum manifest included a local build-ownership marker that was not part of the upload. | The marker stays local and is excluded from the upload manifest so it describes exactly the packaged files. |
| Medium | An order linked to a soft-deleted shipment dereferenced an unavailable relation and offered a broken tracking link. | Order history retains the archived shipment reference, displays an archive notice and removes the active tracking link. The paid test invoice remains available. A regression test exercises administrator archiving and customer/staff access. |
| Medium | Deployment readiness treated the optional assistant key as mandatory, blocking a core-only demonstration. | Missing Groq configuration is informational; core checks continue. This does not make the assistant functional without a valid key. |
| Medium | Database readiness checked only part of the domain schema and did not detect the absence of an active administrator. | It now checks master data, tracking, exceptions and booking/payment tables, and requires an active administrator when `--database` is supplied. Tests cover the positive and missing-admin cases. |
| Low | The release-command helper did not offer the optional booking-tariff initialization command. | The exact command is allowed explicitly and documented for the owner. It is never run automatically against a cloud database. |

## Verification

- Full backend suite: **100 tests / 1,466 assertions passed** on native PHP 8.5.12 with SQLite test data. No working MySQL records were changed by this audit.
- Existing UI renderer/source smoke: **48 checks passed**. Globe/ten-language geometry/localization and shared vehicle-motion checks passed. These checks do not replace a full new visual browser review of every screen; the earlier browser checks are documented in the booking/role QA notes.
- Production dependencies: `composer audit --locked --no-dev --format=json` returned no advisories or abandoned packages on this date. `composer validate --strict --no-check-publish` passed.
- Native-PHP HTTP smoke against the staged production app passed: health, private source-file protection, booking assets, customer login/quote/order/test payment/PDF, staff scheduling and administrator tariff access. Sessions and cache used database drivers; session encryption was enabled. The disposable SQLite database and writable storage stayed outside the upload directory. This localhost test does not prove public TLS or managed MySQL behavior.
- The release ZIP contains production dependencies, booking code/migrations and the final readiness command. **7,041 staged/archived files** matched their SHA-256 manifest entries, with standard forward-slash paths and no `.env`, SQL/SQLite data, logs or private key files. The read-only `tools/verify-wasmer.ps1` command makes these checks repeatable for the owner.

## Payment status

This release uses an **internal simulator**, with explicit test notices and a test invoice. There is no bank/gateway integration, payment-provider account or API key to configure. Customers can select successful, failed or expired test outcomes. A simulated success does not represent revenue or dispatch goods; staff still assign the operational carrier and schedule.

Real payments are outside this release. They require a payment-provider integration, verified server callbacks, reconciliation, approved pricing and cancellation/refund handling. Do not present the simulator as a functioning payment gateway.

## Remaining boundaries before declaring the hosted release verified

1. The owner must publish and verify the actual Wasmer PHP runtime, managed MySQL/TLS, resource limits and the assigned HTTPS URL. Earlier Windows Wasmer execution failed before the application ran; native-PHP results cannot establish Edge runtime compatibility.
2. Provision the database schema and an active administrator, set the stable deployment key/HTTPS URL, then run `cargotrace:check-deploy --database` and the hosted customer/staff workflows. `/up` alone does not prove login/database readiness.
3. Booking tariffs are internal examples, addresses require staff serviceability checks and shipment movement illustrates routes rather than live GPS. These are appropriate for the labelled project demonstration, not an operational freight service.
4. The ten-language interface retains English fallback for untranslated booking copy; invoices are English. Full translation coverage, real tracking feeds and commercial payment features remain separate improvements.

No Git commit/push, Wasmer login, cloud provisioning, production database initialization or deployment was performed.
