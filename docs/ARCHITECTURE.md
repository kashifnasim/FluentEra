# Technical architecture

## Stack and layout
Expo Router, TypeScript and a local Swift Expo module implement the iOS client. Laravel, PostgreSQL, Redis rate limits and a transactional database queue provide the learning API. Local Docker Compose supplies the database, cache and verification inbox. Billing uses fixtures by default with a separate optional RevenueCat sandbox. [Speech architecture decision](decisions/0001-device-speech.md)

## Data boundaries

FluentEra owns assessments, coaching, recurring-pattern detection and personal practice. Video production belongs to the separate `youtube-automation` repository. A future integration may read a versioned lesson catalogue and match editorial topics to recurring patterns inside FluentEra. Learner information stays in FluentEra. Each project owns its database, configuration, credentials, budget and deployment. The iPhone app and learning API operate independently of the catalogue.

The signed-in user owns their profile, local-date plans, practice attempts, spaced reviews, assessment evidence and entitlements. The device keeps AAC in an account-scoped, protected and backup-excluded directory. SpeechAnalyzer uses installed English assets. The compatibility recognizer explicitly requires on-device processing. AVSpeechSynthesizer reads local practice examples. Offline rehearsal processes a take without a server session.

PostgreSQL stores encrypted submitted transcripts, segment times, metrics, feedback and independent assessment evidence. Historical encrypted server audio remains accessible through its existing ownership and expiry checks. The API accepts no new audio uploads. A raw recording or file URI is outside the new speech contract. Operational records contain identifiers and aggregates. Keep learner content out of logs.

## Learning API

Verified email and scoped bearer tokens protect private routes. Sessions use device-only Keychain storage on iOS. The [OpenAPI contract](openapi.json) specifies routes and payloads. Submit approved structured observations with a speaking assessment response or practice attempt. The server validates the schema, bounds and timestamp consistency. Treat all client observations and learner strings as untrusted. Assessment ranges require independent task evidence. Client timing and recognition confidence supply no CEFR level.

Attempt submission, budget reservation and queue insertion share a transaction. The worker validates feedback, updates learning signals and settles the reservation. Clients poll with backoff and recover bounded failures. The coach consumes agreed text and descriptive context. Corrected transcripts can support new practice feedback. Separate speech erasure removes speaking attempts, extracted data and speaking assessment evidence while preserving other skills. Per-account export and deletion include the derived data.

## Personal beta provider

The per-account development grant follows the verified owner’s UUID and requires local or test mode. A separate consent field authorizes sending learning text to OpenAI. The server pins the selected model and retains the provider identity on every productive attempt and assessment run. Daily generation uses the last three generated plans, current independent skill levels, learner interests and spaced review categories. It stores the accepted lesson and hidden comprehension keys encrypted on the owner’s plan. Assessment always draws from the versioned held-out bank.

The OpenAI adapter reserves its maximum charge before sending a request. An independent PostgreSQL transaction and shared advisory lock protect the budget through process failures and domain rollbacks. The meter retains counts, timings and an opaque response identifier for reconciliation. The operations report distinguishes reservation, token-derived charge and attributable invoice amount. The fixture adapter remains the default. [Provider configuration and cost assumptions](AI_BETA.md)

## Cost guardrails
Configurable daily/monthly allowance and recording max length (initial proposal 90 seconds practice, longer assessment if budget allows), free-tier quotas, server-side per-user and global budgets, atomic estimated cost reservation before dispatch, reconcile actual provider usage, retry caps, idempotent billing, max tokens, rate limits, circuit breaker, privacy-safe usage dashboard. Default live spend disabled. Model target USD 1.50–2.00 AI per active paid user/month as hypothesis, not provider quote. At USD 9.99 with illustrative 15% store fee, $8.49 before AI/other costs; at $2 AI, $6.49 remains before infrastructure, tax, refunds and acquisition. Verify pricing and measured costs across median and high-use cohorts; do not promise unlimited usage.

## Security and privacy
Use TLS outside loopback, framework password hashing, device-only secure tokens, owner checks, encryption at rest and redacted exceptions. The default local file expires at the end of immediate review. Optional seven-day retention is enforced before library access and on app startup or foregrounding. Individually kept files remain until deletion. Submit speech only with learner consent. Exported copies and offline devices need separate lifecycle treatment. Set and document backup expiry and reapply erasure after server restore before beta. External providers, learner data collection and production deployment require owner approval.

## Testing and operations
Backend unit/integration (auth, policies, migration, scheduling, scoring rules, job replay, quotas, deletion); mobile tests (states, accessibility, resume, audio denied, retry, billing UI); fixture end-to-end covering all four skills from onboarding to progress; human evaluation corpus outside repo. CI lint/typecheck/test/build with no secrets. Run iOS simulator/device checks, document toolchain gaps. Structured redacted monitoring for queue latency, errors, cost and webhook events. Backup/restore test before release. No production deployment by coding agent.
