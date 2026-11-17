# CargoTrace Assistant

## Setup and use

Add `GROQ_API_KEY` to the local `.env`. `GROQ_MODEL` defaults to `openai/gpt-oss-20b`; select a model available to your own Groq account. The key stays server-side in `config/services.php` and is not emitted in Blade, responses, assets or browser requests. `.env` is ignored by Git and `.env.example` contains only an empty key placeholder. If Laravel configuration has been cached, run `php artisan config:clear` after changes. The database and configured cache store must be available. The assistant needs no additional migration or SDK dependency.

After signing in, open the robot-aircraft button in the lower corner. Ask a question, select a suggestion, use Enter to send or Shift+Enter for a line break. Closing the panel preserves the current page conversation. New conversation and page reload clear it. Escape closes the panel when keyboard focus is inside it. The panel is non-modal so keyboard users may still reach the application. It is hidden during the opening globe animation.

The selected interface language is sent as a validated language code. New replies follow it; earlier messages retain their original language. Assistant interface copy has all ten locale variants. The SVG robot combines a cargo parcel, cockpit visor and aircraft wings using the existing teal/peach colors. It has no continuous animation. The launcher has a small hover response that is disabled under reduced motion.

## Request and data flow

`POST /api/assistant/chat` runs behind Sanctum authentication, the active-user middleware and an eight-requests-per-minute user throttle. `AssistantController` validates the message, locale, optional selected shipment and at most six previous conversation messages. It calls `AssistantContextService`, then `GroqAssistantService` using Laravel's HTTP client and a fixed HTTPS Groq endpoint.

The context service applies the customer ownership scope before any lookup. Shipment policies are also enforced. Staff use the same shipment access they already have. Soft-deleted shipments are excluded by Eloquent. A typed CT reference takes precedence over the shipment page currently open; display references such as CT-AIR-01 also match stored CT-DEMO-AIR-01 numbers. A missing/inaccessible explicit ID returns 404 before contacting Groq. Missing typed references yield no matching records without disclosing whether another customer's shipment exists. Follow-up references can be resolved from bounded user history; assistant history is not trusted as shipment evidence.

Record lists are capped at five. Context contains scoped status counts and limited shipment facts: origin/destination names and cities, mode, carrier/vehicle name, schedule/ETA, latest event and up to three active exceptions. Notes are truncated. Account emails, passwords, financial valuations and precise coordinates are not added by the context builder. Free-text messages and record notes may themselves contain information typed by users; they are treated as untrusted data. General guide questions without a current/referenced shipment send no shipment records. The selected detail page or inspected map shipment can provide context for a follow-up question.

The message, bounded history and selected context are transmitted to Groq to produce the answer. No claim is made that this is an offline assistant or that the provider retains no data. See [Groq data controls](https://console.groq.com/docs/your-data). Chat text is held in page memory; this feature does not create a conversation table or write prompts/answers to application logs. Existing infrastructure/provider logging policies still apply.

The model receives no database tools or mutation capability. Prompt instructions distinguish records from user text, require UTC event times, describe illustrative map movement honestly, and forbid invented shipment facts or actions. These instructions reduce mistakes but do not guarantee perfect model answers. Related-shipment links are generated from scoped server records, never from model-provided URLs. All model text is rendered with `textContent`, not HTML or a permissive Markdown renderer. Guide replies are labelled AI-generated; record replies show the retrieval time.

## Quota and failures

Messages are limited to 1,600 characters. History is limited to six messages of at most 2,000 characters each. Model output is bounded by 1,400 completion tokens and 12,000 returned characters. GPT-OSS uses low reasoning effort. There are no automatic request retries. A shared-cache limiter provides a 25-call-per-minute application budget; actual Groq Free Plan limits can be lower and depend on the account/model. In multi-instance deployment the limiter needs a shared cache.

Timeouts, empty replies, provider errors, missing keys, rejected keys/models and HTTP 429 become controlled responses. Provider bodies and authorization headers are not returned to the browser. The UI preserves a failed question and offers a retry where appropriate. Clearing a conversation aborts its pending browser request and ignores stale results.

## Verification and limits

- PHP suite: 80 tests, 1,289 assertions passed on in-memory SQLite, including 14 assistant tests.
- Assistant tests cover authentication/active status, customer isolation, scoped counts and sources, foreign IDs, typed foreign references, forged conversation history, normalized reference numbers, latest-event selection, staff access, typed-reference priority, record-free guide questions, missing/rejected keys, empty replies, provider 429, connection failures, the application budget and input validation. All automated provider calls are mocked.
- Existing UI source checks: 42 across three roles; map-motion and globe/locale checks pass. These do not certify complete browser behavior or translation quality.
- Live Groq model-list check succeeded with the saved key and default model. A real generic PDF-help request succeeded in Indonesian, both through the service and the browser panel, without shipment records.
- The browser showed the custom robot launcher, translated suggestions, request/answer states and the distinction between guidance and record-based responses. Live browser submission of a shipment-location question was rejected by automatic approval review because it could transmit private shipment context to Groq. It was not retried or rerouted; shipment retrieval/isolation is verified by mocked-provider tests rather than a claimed live end-to-end shipment check.
- During setup the working MySQL service was unavailable, so browser QA used a disposable seeded SQLite database and a process-local file cache. No working database was migrated or reseeded.

## Scoped UI delivery gate

Design read: a shipment-help panel for authenticated logistics users, using the established CargoTrace teal/peach visual language, ENERGY 1 / RHYTHM 1 / MOTION 1. The requested robot-aircraft is the only new visual motif. Existing banner, map composition and PDF feature are retained.

- Function PASS: real backend route, scoped sources, validation, controlled failure states, open/close, suggestions, send/reset and Escape behavior exist. Real record-free Groq guidance was exercised.
- Purpose PASS: the aircraft robot belongs to cargo transport; the dark header distinguishes the assistant from its message area. Shadow indicates an opened floating panel. No ornamental arrows, fabricated statistics or testimonials were added.
- Responsiveness PASS: at a 390 × 844 browser viewport (375 px content width with scrollbar), the mobile panel spans x=14 to x=361.2 and y=106 to y=756, without page overflow. The scrollable conversation preserves composer access. Reload resets history; New conversation clears the draft; Escape closes the panel and returns focus to the launcher. Reduced motion disables the launcher hover transform.
- Preservation PASS: existing tests remain green and PDF controllers/templates are unchanged. Live shipment-data testing is explicitly unverified rather than presented as passed.

No GitHub push or deployment is performed. The project owner controls final publication.
