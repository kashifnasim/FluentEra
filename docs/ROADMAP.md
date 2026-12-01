# MVP execution roadmap

Implement sequentially, with independently runnable vertical slices. Track evidence and blockers in STATUS.md. Phase readiness is not equivalent to App Store approval.

| ID | Deliverable | Acceptance gate |
|---|---|---|
| M0 | Bootstrap monorepo, local infrastructure, app shell, CI, dev docs | Clean clone can start API/db/mobile; example env contains no secrets; lint/typecheck/tests run; fixture mode default |
| M1 | Authentication, onboarding, consent, learner profile, Today navigation | New learner can sign in, set goals/duration/timezone, revoke session; ownership and permission tests pass |
| M2 | Diagnostic engine and four skill tasks | Versioned original item bank for A1–C2; adaptive per-skill flow, resumable attempts, answer-key isolation, unknown/range handling, fixture results with evidence; no false certification |
| M3 | Speaking vertical slice and feedback | Private device recording, local recognition, acoustic measurements, replay, automatic deletion, async text coaching, corrected/natural/articulate feedback, retry/transfer, denied mic and failure recovery; fixture E2E; real-device offline and audio checks where available |
| M4 | Writing, reading, listening learning flows | Original prompts/stimuli, typed responses, playback, deterministic comprehension grading, explanation and retry, no answer leakage; test all skill paths |
| M5 | Adaptive daily plan, review memory, progress | Timezone-safe idempotent plan, adjustable duration, all skills across week, spaced review, fresh task-based reassessment, independent level history; tests for repeated vs fresh evidence |
| M6 | Subscription and operational controls | Sandbox store flow/restore where credentials available, verified server entitlements, quota reservation, provider cost ledger, failure/retry, local audio retention, separate speech erasure, export/delete, privacy consent; no production spend |
| M7 | MVP hardening and beta handoff | Clean setup verified; CI and E2E green; iOS smoke test evidence; accessibility, security, failure states; release checklist and explicit outstanding external gates; draft PR and handoff |

## Definition of done
Every milestone includes working UI and backend where relevant, tests for happy path and failure/abuse, documented commands, no fake success, no exposed secrets, actual status. If a milestone has blocked external verification, mark it PARTIAL; continue independent tasks. Do not silently replace required functionality with placeholders.

## MVP exit gate
All M0–M7 implementation acceptance criteria pass, including four-skill diagnostic to daily routine to feedback/retry to progress and deletion, with reproducible fixture end-to-end. For a live closed beta additionally require owner-authorized bounded AI smoke tests, real iOS device audio and purchase sandbox tests, reviewed content, privacy/deletion verification and provider budgets. Official CEFR claims and public launch remain separate. Report local MVP, live beta and public release readiness independently.

The revised M3 gate includes an installed-model offline proof, independent acoustic controls, missing-model behavior, retention expiry and interrupted-take cleanup. M7 records simulator, Mac and physical-device evidence separately. The physical iPhone acceptance matrix is in [RELEASE.md](RELEASE.md).

## Phase 2 personal iPhone beta

The personal beta adds a verified owner entitlement, configurable external text coaching, fresh daily activities, controlled provider spending and a development-signed installation path. Run the synthetic quality evaluation before approving a model trial. Device signing, private connectivity, a funded trial and independent assessment calibration have separate evidence gates. [Current status](STATUS.md) · [Physical test procedure](PERSONAL_BETA.md) · [AI evaluation](AI_BETA.md)
