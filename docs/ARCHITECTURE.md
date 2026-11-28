# Proposed technical architecture

## Stack and layout
iOS-first React Native + Expo (development build, not reliance on Expo Go for native integrations), TypeScript, Expo Router; Laravel API (supported PHP/Laravel versions verified during bootstrap), PostgreSQL, Redis queues and rate limiting, S3-compatible private audio storage, RevenueCat + StoreKit, provider-agnostic AI adapters. Local Docker Compose for dependencies, fixture providers by default. Choose compatible pinned dependencies, record actual versions and rationale in STATUS. Monorepo apps/mobile, apps/api, docs, infra, scripts. Avoid extra services initially.

## Data model
users, learner_profiles (timezone, goals, consent version, duration), skill_estimates (skill, level range, confidence reason, evidence refs, rubric version), competencies, assessment_runs, assessment_items/version, attempts (independent vs practice, original input, state), feedback (validated structured payload, prompt/model version), daily_plans, plan_tasks, review_items (pattern, due date, evidence), recordings (owner, object key, duration, expiry), entitlements, provider_usage/reservations, deletion_jobs, privacy-safe events. UUIDs, foreign keys, ownership, unique idempotency keys, timestamps, indexes, migrations. Separate sensitive content from operational metrics. No real learner data in seeds. Level progression should be auditable.

## API v1 (proposed)
Auth via established token-based mobile auth, secure device storage; verify email and provide sign out/revocation. Evaluate Sign in with Apple when needed. Use explicit policies and consistent JSON errors.
- GET/PATCH /me/profile; POST /me/consents; GET /me/skills; GET /me/history; POST /me/export; DELETE /me
- POST /assessments; GET /assessments/{id}; GET next item; POST attempts; POST finish
- GET /daily-plans/today; GET plan; POST task attempts; GET review queue; POST review attempts
- POST /recordings/upload-intent; POST finalize; GET authorized playback URL; DELETE recording
- GET /attempts/{id}; POST retry; GET feedback/status
- GET /entitlements; POST verified provider webhook (not client-trusted entitlement)
Define exact routes, payloads, state transitions and OpenAPI during implementation. Idempotency for uploads, attempts, plan generation and webhooks. Never serialize answer keys before submission. Use cursor pagination for history. All timestamps UTC, daily plan uniqueness by learner/local date with timezone handling.

## Async AI pipeline
Client requests authenticated upload intent; validates duration/type and obtains short-lived scoped upload URL. Server verifies object, ownership, size, MIME and duration before processing. Attempt state pending -> queued -> processing -> completed/failed; retries bounded, timeout, dead-letter/recovery, deduplicate by attempt and version. Server transcribes via provider, evaluates/coach via separate adapters, validates structured schema, persists feedback and updates learning signals transactionally. Poll with backoff, clear error and retry UX. User can review transcript and flag errors; corrected transcripts are not independent audio evidence. Cache reusable licensed TTS assets by content/version, not sensitive responses. Use deterministic fixtures for all flows and separate optional live integration.

## Cost guardrails
Configurable daily/monthly allowance and recording max length (initial proposal 90 seconds practice, longer assessment if budget allows), free-tier quotas, server-side per-user and global budgets, atomic estimated cost reservation before dispatch, reconcile actual provider usage, retry caps, idempotent billing, max tokens, rate limits, circuit breaker, privacy-safe usage dashboard. Default live spend disabled. Model target USD 1.50–2.00 AI per active paid user/month as hypothesis, not provider quote. At USD 9.99 with illustrative 15% store fee, $8.49 before AI/other costs; at $2 AI, $6.49 remains before infrastructure, tax, refunds and acquisition. Verify pricing and measured costs across median and high-use cohorts; do not promise unlimited usage.

## Security and privacy
TLS, password hashing via framework, token rotation/revocation, request validation, object ownership, scoped expiring signed URLs, encryption at rest where supported, no public bucket, no model keys on device, secure token storage, secrets through env or secret manager, minimal logs with redaction, dependency audits. Explicit recording and external AI consent, retention policy and delete/export workflows including derived transcripts and backups lifecycle. Draft policy: raw audio auto-delete after 30 days unless user explicitly chooses to save (configurable), delete on request and disclose backup expiry. Ensure deletion wins over queued jobs and webhook replay. Do not use learner content for training without separate explicit opt-in; verify vendor terms. MVP adults only. Validate privacy and jurisdiction requirements before public launch.

## Testing and operations
Backend unit/integration (auth, policies, migration, scheduling, scoring rules, job replay, quotas, deletion); mobile tests (states, accessibility, resume, audio denied, retry, billing UI); fixture end-to-end covering all four skills from onboarding to progress; human evaluation corpus outside repo. CI lint/typecheck/test/build with no secrets. Run iOS simulator/device checks, document toolchain gaps. Structured redacted monitoring for queue latency, errors, cost and webhook events. Backup/restore test before release. No production deployment by coding agent.
