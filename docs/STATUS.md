# Implementation status

## Phase 3 · November 30, 2026

### Curriculum and learner journey

On `codex/fluentera-mvp`, finishing the baseline anchors the next thirteen local dates of speaking practice. The first week includes all seven techniques. Each framework has a worked example, first attempt and different transfer situation. The three-word story now uses a stable set of words for each learner and day. Existing saved plans reopen with their original tasks. Today surfaces the baseline action. Feedback has accessible section headings, and retries reopen the original task with its coaching cue. Transfer hides the earlier model answer. External coaching receives the attempt phase, response source and eligible prior focus.

- API: `cd apps/api && vendor/bin/pint --test && composer test` passed 49 tests and 1,592 assertions on PHP 8.4. The trial sequence test crosses the Edmonton daylight-saving transition and reopens every plan.
- Mobile: `cd apps/mobile && npm run lint && npm run typecheck && npm test && CI=1 EXPO_NO_TELEMETRY=1 npm run bundle` passed, including 23 Jest tests and an iOS Release JavaScript export. These checks exercised baseline discovery, retry guidance and navigation in the test renderer.
- Physical preflight: `scripts/ios-personal --check` reported missing full Xcode/iPhoneOS SDK, Apple Development signing identity, CocoaPods and private HTTPS configuration. Pairing requires Xcode for verification. One mobile branch push requests the outstanding hosted simulator check. The live teaching study still requires model and spend approval.

### Two-week personal trial

The usual 20-minute plan now includes a different writing audience and situation on each day of the cycle, with six levels of guidance. After baseline, reading and listening use separate 14-topic banks, each with three difficulty bands. The 84 original receptive items have an authored explanation and three response options. Options and captions travel to the phone; answer keys and rationales stay on the server until submission. Adjacent bands share material. A practice transfer can reappear a week later for retrieval. Previously saved tasks continue to resolve. The personal trial starts and ends on separate independent, four-skill assessment pools.

- `vendor/bin/phpunit --filter PlannerTest` exercises the fourteen-day schedule, user-local dates, original/transfer tasks, question keys, rationale visibility and skill prioritisation. It passed 7 tests and 1,860 assertions.
- `node scripts/journey.mjs` passed on a temporary PostgreSQL database, loopback API, Mailpit and a real database worker. It covered sign-in, four independent fixture ranges, daily practice, retry, transfer, fresh reassessment, export and deletion. `scripts/check-restore` restored and decrypted the synthetic profile.
- The personal trial guide includes a private observation template, practical cues for every speaking technique and framework, and four separate comparisons for the two assessments. Actual personal performance, physical microphone use, VoiceOver navigation and Dynamic Type remain for the owner trial. [14-day trial](PERSONAL_TRIAL.md) · [Private installation and preflight](PERSONAL_BETA.md)

### Bounded teaching study

The earlier fixture and revised fixture were run against all 48 synthetic cases using identical inputs and the same evaluator. Cases clearing every automated check rose from 5 to 14. Expected-edit misses fell from 7 to 4, generic follow-ups from 43 to 34, missing clarifications from 12 to 7 and absent style suggestions from 6 to 5. The revision also handles a word the learner has already clarified. An editorial read found remaining weaknesses with advanced agreement, ambiguity and articulation. A matching rewrite or a successful retry cannot establish language proficiency. [Case evidence, review rubric and commands](TEACHING_STUDY.md)

- The server retains `coach-2` for comparison and uses `coach-3` for new coaching when live operation is separately enabled. The revised prompt targets preservation of meaning, useful explanations, clarification when needed and transfer to a new listener. The output guard now also checks optional rewrites and detects common unsupported CEFR or improvement claims. On a generated story day, an exercise that drops a required seed word uses the scheduled authored speaking prompt and transfer.
- Offline preview and actual reservation share one request builder. Each study arm records its snapshot, prompt, corpus hash, selection, evaluator, findings, and available ledger measurements. Refusal or a blocked request stops the arm. The comparator preserves partial cases, produces a blinded worksheet, distinguishes pilot and holdout, reports repeat differences and supports attributable invoice reconciliation.
- `cd apps/api && vendor/bin/pint --test && composer test` passed **57 tests and 3,387 assertions** on PHP 8.4. `scripts/check-beta-meter` passed **12 tests and 177 assertions** on temporary PostgreSQL with HTTP fakes. An initial regression test found the run-specific report querying the application connection instead of the metering connection. The corrected path reads the same durable ledger used for reservations and passes on SQLite and PostgreSQL.
- The private fixture rehearsal produced 48 paired records and a blinded worksheet. Three corrected texts and nine cases' automated findings differed. `learning:evaluate` exited 1 for the documented teaching findings, and the offline model previews exited 0. Private artifacts contain synthetic examples. No paid provider call was made.
- The offline 12-case `gpt-5.4-mini-2026-03-17` / `coach-3` pilot ceiling is **US $0.10** under the configured rates. Owner approval of the exact snapshot and spend cap is the next dependency for that run. Live model quality, latency, attributable invoices, independent educator review and personal learning outcomes remain unmeasured.
- Mobile review covered scrollable screens, 48-point minimum buttons, labelled fields, readable feedback sections and return/resume behaviour. Calculated contrast for normal body text on the page and cards was 13.36 and 12.48 to one. The primary and secondary button text colours gave 7.85 and 6.47 to one. Device testing still needs to cover large text, VoiceOver focus order and handling a real interrupted recording.

## Phase 2 · November 30, 2026

**Personal beta implementation and verification.** On `codex/fluentera-mvp`, the external adapter requires explicit enablement. The queue rechecks provider identity and consent, debug mode prevents live transmission, and the ledger keeps attributable charges when assessment validation rolls back. A generated plan compares the initial and transfer activities with the owner’s three recent generated plans. Exact repeated openings are rejected. Engineering checks covered all 144 Bank items across held-out and practice pools, distinct task/stimulus combinations, keyed answers and listening assets. A subsequent content read found that the original productive pools reused a common prompt and anchor structure. The `personal-2` edition now has 72 distinct original tasks across the four skills, including 18 new listening recordings. New runs and adaptive plan evidence are scoped by provider and edition. Prior fixture results remain accessible and labelled. All 18 audio assets decoded with ffmpeg. The edition migration and PostgreSQL restore passed. Independent educator review of the items and proficiency estimates is pending.

| Latest check | Observed result |
|---|---|
| API and model contracts | `cd apps/api && vendor/bin/pint --test && composer test` passed **48 tests, 1,523 assertions**. Two regressions initially failed on valid independent tense edits that swap verb forms and on an unsupported accent judgment attached to a real assessment quote. Both now pass. Clean-checkout CI at c8e8562 also exposed a test assumption that local setup had created the Laravel storage directory. The replay test now uses the checkout’s existing bootstrap cache and verifies creation before decoding output. Refusals, incomplete or malformed responses, missing evidence, grade and pronunciation claims, consent, debug mode and provider switching are covered using simulated HTTP. |
| Provider metering and queue | `scripts/check-beta-meter` passed **9 tests, 124 assertions** against temporary PostgreSQL. The four-skill simulated personal day completed all four generated activities. The outbound speaking request contained the confirmed transcript and five allowed timing fields. Segment text, confidence, engine identity and audio were excluded. A real database worker processed mocked AI feedback. The reporting command read the durable response ID after a rejected assessment, and the synthetic invoice amount could be reconciled once. |
| Four-skill journey and privacy | The three Phase 2 migrations applied on local PostgreSQL. `node scripts/journey.mjs` passed using a fresh loopback API and dedicated fixture worker. The `SPEECH_OBSERVATIONS_PATH` variant passed with previously measured Apple synthetic observations. `scripts/check-restore` restored and decrypted a synthetic profile. All **29** OpenAPI method/path pairs matched Laravel. The first ad hoc PHP server launched outside the public directory and returned HTML. Running Laravel’s router from its public directory produced JSON health and both successful journeys. |
| Dependency audit | `composer audit --locked --format=summary` reported no security advisories. `npm audit --audit-level=moderate` reported zero vulnerabilities. |
| iPhone preparation | `bash -n scripts/ios-personal` passed. `scripts/ios-personal --check` correctly exited 1 for missing SDK, signing identity, CocoaPods and configured private URL. Device discovery requires full Xcode. Mobile lint, typecheck, **23 tests** and iOS bundle export passed locally. |
| Teaching evaluation | `php artisan learning:evaluate` exited 1 as designed for corpus findings. **5/48** cases passed every fixture check. Responses can be recorded to a new private JSONL file and replayed or sampled by case ID. No live inference was performed. |

The first Phase 2 simulator run built and passed authenticated practice, then stopped before recording. The trace reported a tap on offline consent, but the retained screenshot showed the switch off. The native test now waits for the transition, retries an unregistered tap and requires the recording control to appear after consent. The earlier run at 521f5d6 passed capture, replay, file deletion and forced-quit cleanup after a Release build and authenticated practice. [Simulator evidence](https://github.com/kashifnasim/FluentEra/actions/runs/46451725125). Both [branch CI](https://github.com/kashifnasim/FluentEra/actions/runs/46455665289) and [draft PR CI](https://github.com/kashifnasim/FluentEra/actions/runs/46455679913) passed at d876eb9.

At 610c0c1 the first simulator attempt ended before checkout because GitHub could not assign a macOS runner. The retry built the Release app and passed both offline speech and cleanup checks. The separate sign-in flow timed out matching the heading, while the failure screenshot showed the sign-in form. The sign-in flow now waits for the email input identifier. The Release smoke test independently checks visible heading and fields using screenshot OCR. The account screen also explains daily plans and offline practice before the server has identified the account’s provider. [Native run and artifacts](https://github.com/kashifnasim/FluentEra/actions/runs/46457589835/attempts/2)

**Final native verification is blocked on runner capacity.** At d53095f, mobile lint, TypeScript, 23 Jest tests, the iOS Release bundle export and both clean-checkout fixture workflows passed. GitHub made two attempts to allocate a macOS arm64 runner for the updated sign-in test. Both expired after 15 minutes with zero executed steps. No new simulator sign-in result exists for this revision. When a hosted runner becomes available, run `gh run rerun 46467807700 --failed`, inspect all three simulator steps and record the result here. Local execution requires full Xcode. [Branch checks](https://github.com/kashifnasim/FluentEra/actions/runs/46467807733) · [PR checks](https://github.com/kashifnasim/FluentEra/actions/runs/46467820587) · [Native runner annotation](https://github.com/kashifnasim/FluentEra/actions/runs/46467807700/attempts/2)

**Next externally gated actions.** Install full Xcode and CocoaPods, provision a development identity, pair the phone and verify the private HTTPS origin. Run `scripts/ios-personal --check`, then the device matrix in the [installation guide](PERSONAL_BETA.md). A live synthetic trial separately requires the owner’s selected provider, model, approved total spend, server credential and account consent. Run the bounded evaluation, inspect attributable cost and obtain human review before making any teaching-quality or proficiency claims. [Trial configuration and evaluation](AI_BETA.md)

### Implementation history

| Commit | Decision and verification |
|---|---|
| de20d66 | Scoped personal access to the verified owner UUID in local development. Grant tests covered owner, other accounts, production and fixture billing. |
| 7590a34 | Added OpenAI Responses coaching, assessment observations, daily generation and an independent PostgreSQL spend ledger. Five synthetic provider route tests passed with 49 assertions. [Branch checks](https://github.com/kashifnasim/FluentEra/actions/runs/46450565201) |
| a87f2bc and 521f5d6 | Added the 48-case teaching evaluation and subscription scenario, then gated productive mobile submissions on external-processing consent. Receptive assessment and skipping remained available. |
| b634b3f through 215a1ca | Added private-device preflight, evidence replay and invoice reconciliation. Corrected independent text edits, unsupported assessment judgments and clean-checkout evaluation recording. [Clean-checkout verification](https://github.com/kashifnasim/FluentEra/actions/runs/46453879240) |
| b8db4cb and d876eb9 | Added the frozen personal assessment edition, an existing-account upgrade path and a full generated four-skill day through the simulated provider. |
| 610c0c1 | Hardened the native test’s consent interaction. Both [branch](https://github.com/kashifnasim/FluentEra/actions/runs/46457589729) and [PR](https://github.com/kashifnasim/FluentEra/actions/runs/46457603414) fixture workflows passed. |

## Fixture MVP acceptance · November 28, 2026

The revised local fixture MVP first passed M0–M7 at e01b384. The subsequent acceptance review on `codex/fluentera-mvp` corrected assessment branching, conflicting retries, text-only practice consent and planning after partial reassessment. The [draft PR](https://github.com/kashifnasim/FluentEra/pull/1) contains the implementation and the [on-device speech decision](decisions/0001-device-speech.md).

| Check | Latest evidence |
|---|---|
| Resumed fixture acceptance | Both `node scripts/journey.mjs` and its `SPEECH_OBSERVATIONS_PATH` variant passed against a fresh loopback API and dedicated database worker on local PostgreSQL. The deterministic journey disabled recording consent, corrected a disputed transcript as text and received feedback through the queue. The recognized-speech journey preserved segment evidence and verified independent erasure. All 29 OpenAPI route/method pairs matched `php artisan route:list --json --path=api/v1`. At c6c4cef, fresh GitHub checkouts passed Pint, 30 API tests (624 assertions), mobile lint, TypeScript, 21 mobile tests, iOS export, the deterministic HTTP journey and PostgreSQL restore. [Branch checks](https://github.com/kashifnasim/FluentEra/actions/runs/46218774713) · [Draft PR checks](https://github.com/kashifnasim/FluentEra/actions/runs/46218778895) |
| M2 adaptive diagnostic | On `codex/fluentera-mvp`, a route-level regression reproduced a resumed writing diagnostic ending immediately after a supported B1 response and a B2 omission. It now offers the unused A2 item. Supporting A2 yields an estimated A2–B1 range, with all three observations retained and other skills independent. `vendor/bin/phpunit --filter test_resume_offers_an_unused_neighbour` initially failed with a null next task. After the fix, `vendor/bin/pint --test && composer test` passed 26 tests and 546 assertions. |
| M2 saved responses | Resubmitting the same diagnostic item with a changed answer or skip previously returned 200 and silently discarded the change. The API now returns 409 and preserves the first response. Identical retries still succeed after finishing. Reordered speech object fields are equivalent, while changes to transcript text, segment text or sequence represent a different response. Practice uses the same comparison. `vendor/bin/phpunit --filter test_adaptive_resume_isolation` reproduced the incorrect 200. `vendor/bin/pint --test && composer test` passed 30 tests and 624 assertions after correction. |
| M3 practice consent | The API returned 403 for a typed speaking response with AI processing enabled and recording disabled. The correction screen also hid the text retry. Both regressions now pass. The worker checks recording consent for device observations and legacy recordings, including when consent changes while a job is queued. Typed practice produces language feedback and contributes no speaking assessment evidence. `vendor/bin/pint --test && composer test` passed 27 tests and 562 assertions. In `apps/mobile`, `npm run lint && npm run typecheck && npm test && CI=1 EXPO_NO_TELEMETRY=1 npm run bundle` passed 21 tests and exported the iOS bundle. |
| M5 partial reassessment | A follow-up could reset reading and listening practice to B1 when those skills were skipped or untouched. New plans now use the most recent substantive assessment for each skill. Fresh inconclusive responses start provisional practice. The dated assessment still reports each skill independently, and a saved plan keeps its assigned tasks. Tests exercise adjacent days and tied timestamps through the API. `vendor/bin/phpunit --filter test_partial_reassessment_changes_only` reproduced the incorrect task level. After the fix, `vendor/bin/pint --test && composer test` passed 29 tests and 612 assertions. |
| Independent checkout | At a50fe14, `scripts/setup-api`, PostgreSQL restore/decryption, Pint and all 25 API tests (533 assertions) passed. Mobile lint, TypeScript, all 19 interaction tests and iOS export passed. Composer and npm reported zero advisories. [GitHub fixture jobs](https://github.com/kashifnasim/FluentEra/actions/runs/46213450270) |
| Learning and privacy | `node scripts/journey.mjs` passed the two four-skill fixture assessments, coaching, retry, transfer, progress, export and deletion. Repeating it with `SPEECH_OBSERVATIONS_PATH` passed with genuine Apple-recognized synthetic audio evidence, preserved timing and separate speaking-history erasure. All 29 OpenAPI route/method pairs matched Laravel. |
| Apple host proof | `scripts/check-device-speech <directory> --offline` passed for installed-model transcription, AAC playback, synthesis, acoustic controls and local retention. The Mac process had network access denied. Synthetic-voice accuracy varied, particularly in the older assessment recordings. [Measurements](decisions/0001-device-speech.md) |
| iPhone simulator | At a5856ed, the iPhone 17 Pro simulator on iOS 26.5 built and launched the app, restored its session, completed writing feedback and retry, then launched offline practice with the API stopped. Native capture, analysis and replay passed. The test inspected the app container after default deletion and after force-quitting during a second take and relaunching. Both checks passed. The mobile source and native flow scripts are identical at c6c4cef. [Passing iPhone run](https://github.com/kashifnasim/FluentEra/actions/runs/46218325390) |
| Closed beta | Physical iPhone airplane mode, the compatibility decoder, human accent and microphone conditions, audible feedback and file protection while locked need device validation. Human CEFR calibration, an approved live provider and Apple sandbox purchase/restore with webhook delivery remain external gates. [Release procedure](RELEASE.md) |

The next hardware check requires a development-signed iPhone and the release protocol’s offline speech matrix. The development host has Command Line Tools and no detected USB iPhone. All coaching and billing runs used fixtures. The local ledger reported zero actual provider cost.

## On-device architecture revision · November 28, 2026

The local-first implementation supersedes the historical audio design below. The [decision record](decisions/0001-device-speech.md) defines compatibility, retention, the speech measurements and their limits. The existing draft branch is the integration branch.

- The Swift proof measured synthetic silence and known acoustic intervals, tested fillers, repeated phrases and account-isolated file expiry, and removed interrupted review files on restart. The Apple Silicon Mac ran macOS 27.2.1 with Swift 6.4.2 and SDK 27.2. It initially reported a downloadable analyzer model and an available local compatibility recognizer. The legacy recognizer reported on-device support and undetermined speech authorization. Its decoder was not exercised. Apple’s free English model installed successfully.
- Installed SpeechAnalyzer transcribed synthetic American, British and Australian voices at varying speeds and a noisy rendition. They yielded 10, 10, 11 and 10 timestamped segments. It recognized the intended “um” in one of the four renditions. The same results were observed when the proof process was denied network access. Operating-system services ran normally. These measurements are from macOS. Physical iPhone accuracy, interruption behavior and airplane-mode recognition remain unverified.
- The revised real HTTP journey passed all three groups on PostgreSQL using the durable worker. It submitted synthetic structured speech, completed both four-skill assessments, exported encrypted-at-rest observations, erased speech independently of other skills and deleted the account. New media upload endpoints are absent. The additive migration ran on the local fixture database.
- The synthetic 11-word inputs had one, one, zero and one word edits against their script. A noise-only control exposed a false estimate of two active seconds. Removing the upper cap on the noise threshold reduced this to zero. Known 1.2 seconds of activity and a 0.4-second pause remained within 50 and 30 ms. The Apple detector comparison produced no usable positive intervals in these controls. The app labels timing and recognized filler observations as estimates.
- Signed-in offline practice can retain individual recordings and reopen the current account’s local library. A changed local session cannot open the previous account’s library. Guest practice defaults to ephemeral review. Workshop feedback labels optional sentence alternatives, offers the selected communication framework and uses a reviewed vocabulary correction for follow-up practice.
- `vendor/bin/pint --test && composer test` passed 23 tests and 516 assertions. All 29 OpenAPI route/method pairs matched Laravel. Mobile lint, typecheck, 17 interaction tests and the iOS Hermes export (1,275 modules) passed. Composer and npm audits reported zero advisories. Expo autolinking resolved FluentSpeech. The [Linux fixture workflow](https://github.com/kashifnasim/FluentEra/actions/runs/46210722366) passed on 64bb2f8. The independent checkout at d25012b passed the migration, synthetic PostgreSQL restore/decryption, full HTTP journey, mobile and backend suites and both audits. The [fixture CI at d25012b](https://github.com/kashifnasim/FluentEra/actions/runs/46211478129) passed all three jobs. The revised simulator build launched and passed writing, retry and session restoration. The first offline flow stopped at the iOS custom-link confirmation before entering the app. The retained screenshot showed the system Open button. The revised test cold-launches the app with its fixture API shut down, enters offline practice through the learner-facing control, checks default review deletion and interrupts a second native recording for a restart sweep. There is no local full Xcode installation or detected USB iPhone.

A subsequent network-denied Mac proof also verified backup exclusion, native-format AAC transcription (ten timestamped segments), muted playback and AVSpeechSynthesizer rendering (41,899 PCM frames). The older synthetic assessment recordings had 6–18 word edits each against 13–27-word references. The installed model's actual observations passed through the local API and database worker. A diagnostic and a follow-up both withheld a speaking estimate with insufficient evidence. Segment timing survived export and speaking erasure removed the samples. This test and the deterministic four-skill journey both passed. The fixture also handles the recognized form “I've lived here since 3 years.” while preserving meaning. A queued pre-revision job can still read a known local fixture fingerprint, and expired legacy data releases its reservation immediately. The new provider interface accepts text and structured context. Fresh backend checks passed 24 tests and 522 assertions.

The independent checkout at 80f5bf9 passed both recognition-to-API and deterministic journeys, PostgreSQL restore, Pint and 24 API tests. Both [branch checks](https://github.com/kashifnasim/FluentEra/actions/runs/46212007149) and the pull-request checks passed. Retrying local file deletion after foregrounding now preserves multiple pending owners and signs out a deleted account even when iOS has locked an audio file. Nineteen mobile tests, lint, types and iOS bundling passed. The updated offline flow was queued at that checkpoint. See current acceptance above.

The real Apple transcript “I've lived here since 3 years.” exposed a word-count omission. The original measurement counted five tokens. `local-speech-2` also counts the recognized numeral and reports six. The prior version remains readable. The network-denied Swift proof passed normalized numbers, punctuation-only output and account-isolated delete-all, and the API journey passed with the regenerated version-two observations. Pint and all 24 backend tests passed with 523 assertions. All 19 mobile tests and TypeScript passed.

Erasure testing found that a pattern withdrawn after a disputed transcript could survive in export with no remaining source. Speaking erasure now removes that orphan and clears its cached plan prompts. A mixed-source review retains the writing evidence and updates its recurrence label. The end-to-end export retained the unrelated writing pattern. The API also rejects string-encoded measurements before they reach numeric renderers. The two regressions first failed as expected, then passed with Pint, 25 API tests (533 assertions), the deterministic journey and the Apple-recognized journey. [Fixture CI for the versioned observations](https://github.com/kashifnasim/FluentEra/actions/runs/46213169777)

On the version-two simulator build, Maestro timed out while starting its iOS driver before the writing flow ran. The build and launch succeeded. The runner now allows five minutes for driver startup and retries that specific pre-flow timeout once. A failed application assertion still fails immediately. The offline flow can run independently after a successful build. [Failure record](https://github.com/kashifnasim/FluentEra/actions/runs/46213169785) · [Successful version-two rerun](https://github.com/kashifnasim/FluentEra/actions/runs/46215314093) · [Maestro environment variables](https://docs.maestro.dev/maestro-cli/environment-variables)

## Earlier MVP milestone evidence

The original fixture MVP passed its local exit gate at b7d1065. The server recording and upload results below describe that earlier architecture.

| Milestone | Evidence and status |
|---|---|
| M0 | Clean checkout, isolated database migrations, development mail, Redis, mobile bundle and CI passed. |
| M1 | Verified email, private onboarding, consent and token revocation passed. |
| M2 | Resumable four-skill diagnostic and two held-out pools passed fixture checks. External validation is PARTIAL pending human calibration. |
| M3 | Speaking upload, replay, async fixture feedback, retry and transfer passed. Device verification is PARTIAL pending physical iPhone audio. |
| M4 | Writing, listening and reading passed the original-task, retry and transfer checks. |
| M5 | Local-date plans, time allocation, microphone skips, recurring patterns, spaced review and evidence history passed. |
| M6 | Local entitlement, recovery, budget reservation, export and deletion passed. Store verification is PARTIAL pending Apple sandbox purchase, restore and actual webhook delivery. |
| M7 | Clean setup, fixture HTTP journey, database restore, accessibility component checks, audits and the iPhone simulator writing journey passed. |

## Local acceptance and beta handoff

- `vendor/bin/pint --test && composer test` passed 22 backend tests with 501 assertions. `npm run lint && npm run typecheck && npm test && npm run bundle` passed 12 mobile tests and exported the iOS bundle. `composer audit` and `npm audit` reported zero known vulnerabilities. [Final fixture CI](https://github.com/kashifnasim/FluentEra/actions/runs/46206836182)
- `node scripts/journey.mjs` completed verified registration, onboarding, two independent four-skill assessments with distinct evidence, personalized practice, recording upload, feedback, retry, transfer, history, fixture restore, export, deletion and access revocation. `scripts/check-restore` restored and decrypted a synthetic profile in a separate PostgreSQL database. The local operations ledger reported 32 settled reservations, zero actual provider cost and no queued or failed attempts.
- `scripts/ios-smoke` and `scripts/ios-practice-check` passed on an iPhone 17 Pro simulator with Xcode 26.6. The app authenticated, restored its session from Keychain after relaunch, opened writing practice, displayed the correction “Yesterday I went to work.”, accepted the revised sentence and reopened the saved feedback from Today. The workflow captured the sign-in and resumed feedback screens. [Passing native run](https://github.com/kashifnasim/FluentEra/actions/runs/46206836174)
- The fixture provider recognizes reviewed synthetic speaking and writing references. Unknown samples can remain unassessed. Human learning outcomes and CEFR calibration require a qualified assessor and a consenting pilot.
- The next device check requires a development-signed physical iPhone. Follow the microphone denial, capture, replay, retry and deletion procedure in [RELEASE.md](RELEASE.md). Apple sandbox purchase, restore and webhook delivery require configured test accounts and products. Live AI requires a selected server adapter, test credentials and an explicitly approved budget. Complete the external privacy, assessment and release reviews before inviting learners.

## November 28, 2026 · M0

The clean baseline was d86285a. Locked Laravel 13.44.1, Sanctum 4.5.0 and Expo 58.1.0 with React Native 0.88.1. Laravel supports PHP 8.4. Expo’s SDK template determines the native versions. PHP 8.4.28, Node 26.3.1 and npm 12.0.2 were used locally. PHP 8.4/Node 24 are configured for CI. Local credentials are generated by scripts/setup-api. The API fails closed if a non-fixture provider is selected.

- `scripts/setup-api` brought PostgreSQL and Redis to healthy and initialized the PostgreSQL migration table. Docker’s automatic address pools were exhausted. A configurable project subnet resolved this without removing existing networks.
- In apps/api, `vendor/bin/pint && composer test` passed (1 test, 2 assertions).
- In apps/mobile, `npm run lint && npm run typecheck && CI=1 EXPO_NO_TELEMETRY=1 npm run bundle` passed. Metro exported an iOS Hermes bundle (1,129 modules).
- `xcodebuild -version` reports CommandLineTools only. No simulator or physical-device evidence. npm reported three moderate dependency advisories for review at M7.
- Next action: implement verified email sign-in, onboarding and consent.

## November 28, 2026 · M1

Email registration requires adult confirmation, an expiring hashed code and the original passphrase. Development mail is captured on loopback by Mailpit. Sanctum stores hashed expiring tokens; Expo uses device-only Keychain storage. Learners can save timezone, duration, goals, interests, separate microphone/AI permissions and retention preferences. Authenticated profile routes derive identity from the bearer and ignore client identity fields.

- `scripts/setup-api` reported all three services healthy and the learner migration DONE on PostgreSQL.
- `vendor/bin/pint && composer test` passed (3 tests, 16 assertions). Covers registration, denied access, verification, encrypted profile persistence and session revocation.
- `npm run lint && npm run typecheck` passed after moving session restoration into an asynchronous effect with an unmount guard. Native UI awaits iOS verification.
- Next action: add versioned four-skill assessment content, independent evidence and resume.

## November 28, 2026 · M2

Each skill has its own versioned adaptive sequence starting at B1. An independent response moves difficulty by one level; reversals, pool boundaries, skipped skills and a four-item cap stop sampling. A range requires evidence on two adjacent levels. Completion and unsupported productive responses yield no level. The fixture productive assessor recognizes only task-specific synthetic anchors. Mobile presents observations, limitations and a separate held-out follow-up. Original listening audio is generated offline by scripts/render-stimuli. Independent listening payloads omit transcripts and answer keys.

- `vendor/bin/pint && composer test` passed (5 tests, 229 assertions), including every pool/skill/level, valid keys, audio assets, resume, duplicate submissions and ownership.
- `npm run lint && npm run typecheck` passed.
- Speaking capture and audio-backed evidence are the next M3 dependency. Content and CEFR calibration require qualified external review. The held-out pool supports one fresh reassessment per account.

## November 28, 2026 · M3

Expo records and replays AAC, supports permission denial and retry, and uploads to an authenticated expiring intent. The server probes the actual container/codec/duration, caps file size and verifies ownership. Finalization and upload share one transaction. Capped encrypted PostgreSQL storage replaces an object-store dependency for this fixture MVP. Playback links expire. Speaking diagnostics accept actual recording IDs; only known synthetic audio can supply fixture transcript evidence.

The durable worker receives an attempt ID only. Speaking practice supports optional learner-entered transcript, grounded corrections, optional phrasing, retry and transfer. Unknown audio remains untranscribed. Failure recovery is bounded. Database queue insertion shares the write transaction. Device microphone/replay and native permission handling await iOS hardware.

- `vendor/bin/pint && composer test` passed (7 tests, 253 assertions). A real synthetic AAC file traversed upload, ffprobe validation, signed playback, coaching, replay, retry, transfer and deletion.
- `npm run lint && npm run typecheck` passed. This is source verification, not an iOS device run.
- Next action: extend practice to original writing, reading and listening tasks and source-grounded explanations.

## November 28, 2026 · M4

Today now opens all four practice modes. Reading/listening offer keyed options and source-supported explanations after submission. Separate original transfer stimuli test a new context. Independent listening keeps captions hidden; practice can reveal them. Writing and speaking distinguish genuine corrections from optional rewrites. All flows use the same durable attempt lifecycle.

- `scripts/render-stimuli` rendered 24 original listening assets. `vendor/bin/pint && composer test` passed (8 tests, 303 assertions), including wrong and supported options, writing corrections, retry/transfer and absence of a daily score.
- `npm run lint && npm run typecheck` passed. Real device playback is pending.
- Next action: personalize the Today plan and add recurring-pattern reviews and evidence history.

## November 28, 2026 · M5

Today persists a plan per learner/local date, prioritizes missing or lower independent evidence, rotates coverage, adapts to duration/goal and offers lighter sessions. Learners can use their interests for productive tasks. Speaking workshops teach one framework at a time. Distinct initial task contexts establish a recurring pattern. Reviews use unseen prompts and intervals of 1/3/7/14 days. Retries cannot advance CEFR. History includes original/revised samples, playback, corrections, fresh review results, independent estimates and a two-sample comparison.

- `vendor/bin/pint && composer test` passed (10 tests, 338 assertions), including local midnight/DST, idempotent plan identity, daily time allocation, seven-day coverage, distinct versus repeated errors and exactly-once review advancement.
- `npm run lint && npm run typecheck` passed.
- Next action: implement verified fixture subscriptions, cost reservations, complete export/deletion and retention.

## November 28, 2026 · M6

The server grants fixture access locally and authenticates optional RevenueCat sandbox events by authorization header, app, store, product, entitlement and environment. Duplicate and stale events are harmless. Expo supports local simulation, restore and a development-only RevenueCat Test Store offering. The plan price in fixture mode is illustrative. No store credentials or transactions were used.

The worker reserves per-user/global day and month budgets before dispatch, settles fixture actuals at zero and releases failed reservations. The API enforces tier quotas, a circuit breaker and bounded recovery. Export streams private JSON with original audio. Deletion requires the passphrase and removes owned content, tokens, entitlements and links. Retention cleanup runs hourly via the documented scheduler. Local reminders are opt-in.

- `vendor/bin/pint && composer test` passed (12 tests, 367 assertions). A test caught shared rate-limit keys causing normal activity to block export. Independent limiter prefixes resolved it. Covered reservation rollback, failure recovery, export, deletion, replay and sandbox event ordering.
- `npm run lint && npm run typecheck` passed. StoreKit, real RevenueCat delivery, hardware and backup expiry remain unverified.
- Next action: run clean-clone migrations and HTTP journey with an actual database worker, exercise mobile components, audit dependencies and prepare the draft PR.

## November 28, 2026 · M7 integration checkpoint

- `node scripts/journey.mjs` passed three end-to-end groups on the local PostgreSQL/Redis/Mailpit stack and a separate database worker. Used a synthetic account, real AAC bytes, all four skill ranges, plan completion, retry/transfer, held-out assessment, export and deletion. Both the token and an existing signed playback link stopped working after deletion.
- PostgreSQL exposed foreign-key creation order that SQLite accepted. Deferring the self-reference until the attempts table has a primary key fixed the migration; all outstanding PostgreSQL migrations ran successfully.
- `npm test` passed four React Native interaction tests covering microphone denial/skip, response and retry, an offline plan recovery and accessible sign-in errors.
- Earlier remote PHP lint failed on four files; a fresh Pint cache identified and corrected their formatting. Removed an unused server-component peer from test dependencies and replaced a vulnerable glob dependency chain with the React Native Jest preset. npm reported zero advisories. Draft PR #1 is open. Native simulator CI and clean-checkout verification are next.

## M7 hardening and native dependency correction

The first macOS 26/Xcode 26.6 simulator job could not install RevenueCat 12's required PurchasesHybridCommon 21.0.0. CocoaPods trunk had published through 20.15.0. RevenueCat React Native 11.1.0 pins that version and supports Test Store. Its types and the full npm audit pass.

Hardening added account-level consent checks before native capture, HTTPS enforcement outside loopback, redacted exception logging, mode-isolated entitlements, malformed/refused coach output rejection and recovery, original model audio, picture description, shadowing, sample resume, a second held-out reassessment, and lower-boundary diagnostic corroboration. A second practice pool varies the learning context. The Today screen offers a fresh check after two weeks or six distinct completed contexts. After both held-out pools are used, additional calibrated items are needed.

- `composer test` passed 15 tests and 395 assertions. Newly covers malformed provider output, invalid media, cross-owner writes, expiry pruning, beginner ranges and held-out exhaustion.
- `scripts/check-restore` passed on PostgreSQL. It created two temporary scratch databases, backed up a synthetic encrypted learner profile, restored and decrypted it, and removed both scratch databases.
- `npm audit` reported zero vulnerabilities; `npm run lint && npm run typecheck` and four mobile interaction tests passed. The earlier branch's Linux API and iOS bundle jobs passed. Simulator evidence for the corrected dependency is pending.

## M7 clean checkout and learning acceptance

At 86c843e a fresh GitHub clone on Lexar installed both lockfiles, initialized isolated PostgreSQL, Redis and Mailpit, applied all five then-current migrations and passed restore/decryption, fresh Pint, 15 API tests (395 assertions), four mobile tests, lint, types, npm audit, iOS Hermes export and all three HTTP journey groups. GitHub's API, mobile bundle and full fixture journey also passed on that revision.

Additional acceptance work preserves the original practice prompt and bank version with each response. Targeted retries and transfers now cover embedded-question word order and verb patterns. Idempotency conflicts reject a changed payload, and quotations stay outside the narrow fixture correction rules. The OpenAPI contract documents the implemented routes. Added an unsigned native writing/feedback/retry flow using a seeded synthetic verified account and ephemeral SQLite API on the macOS runner. No actual learner or store account is used.

- `composer test` passed 17 tests and 407 assertions. `npm test` passed six component tests including server-side subscription restore and withheld microphone consent; lint and typecheck passed. The additional native interaction run awaits CI.

## Daily review and microphone acceptance

Today reserves three minutes for a due review inside the selected session length. The same prompt remains attached to that local day's plan after completion. Skipping speaking leaves the task available to resume and creates no attempt or proficiency evidence. Existing plans and fresh migrations are supported.

- `composer test` passed 18 tests and 415 assertions, including persisted review allocation, idempotent microphone skip and rejection of an ineligible skip. `vendor/bin/pint --test` passed with a fresh cache. Mobile lint, typecheck and all six component tests passed.

At 8e5e9f0 the isolated validation checkout applied both subsequent PostgreSQL migrations, passed all three HTTP journey groups, restored and decrypted the synthetic profile, and passed fresh Pint, 18 tests / 415 assertions and Composer audit. [GitHub fixture verification](https://github.com/kashifnasim/FluentEra/actions/runs/46194072784)

Sandbox restore now configures the learner's SDK identity independently of the current offering. Both the RevenueCat Test Store and development-signed Apple sandbox paths passed mocked native SDK restore tests. `npm run lint && npm run typecheck && npm test` passed with eight mobile tests. External purchase and webhook verification still require the account and device prerequisites in RELEASE.md.

## Independent reassessment verification

The HTTP journey now finishes a second four-skill assessment on unseen items, then reads both results and their disjoint task evidence from history. The synthetic responses support B1–B2 initially and B2–C1 on the follow-up. This comparison verifies the evidence pipeline. Learning efficacy in people requires a pilot.

Original synthetic recordings cover all six levels in each independent speaking pool. The fixture assessor recognizes exact full and partial references. A known omission can select an easier task and cites the missing element. An unrecognized response stops sampling that skill and supplies no evidence to lower an estimate. The original recording fingerprints remain valid.

- `python3 scripts/render-assessment-fixtures.py` rendered the additional AAC files offline. Fresh Pint and `composer test` passed (20 tests, 462 assertions).
- `node scripts/journey.mjs` passed all three groups on local PostgreSQL, Redis and Mailpit with a separate queue worker, including both completed assessments and export of six playable recordings.
- In the clean checkout, `npm ci && npm run lint && npm run typecheck && npm test && npm run bundle && npm audit` passed. Eight mobile tests ran, Metro exported 1,271 iOS modules and npm reported zero vulnerabilities.

The independent checkout repeated both completed assessments and matched all 29 OpenAPI route/method pairs to Laravel's router at be3213d. The [GitHub API, mobile and HTTP journey jobs](https://github.com/kashifnasim/FluentEra/actions/runs/46194585987) passed.

`php artisan learning:usage --operations` now includes queue wait, completion latency, failed attempt counts and accepted sandbox events alongside cost. Only timestamps, durations and aggregates are selected. The local PostgreSQL run reported zero waiting or failed attempts and zero actual cost. `composer test` passed 21 tests / 473 assertions, including a timed nine-second queue lifecycle and privacy checks on the output. Fresh Pint passed.

The [first corrected native build](https://github.com/kashifnasim/FluentEra/actions/runs/46193228293) installed and launched on an iPhone 17 Pro simulator. The screenshot assertion failed to identify all sign-in controls; the original workflow did not retain its failure image. Native UI acceptance is still pending. The revised runner uses local simulator signing, CPU-based text recognition, captures pre-login diagnostics and retains the screenshot on failure. The authenticated interaction check also runs after a visual assertion failure so both kinds of evidence are available.

At [2665043 on Xcode 26.6](https://github.com/kashifnasim/FluentEra/actions/runs/46196071974), the iPhone 17 Pro simulator passed the visual sign-in assertions and Maestro reached Today after signing in. Maestro timed out scrolling to writing. A local HTTP reproduction of the same seeded SQLite account returned all four tasks. The revised native test waits for a loaded plan, targets a stable accessibility identifier, and uses a writing goal to exercise personalization. It retains a failure screenshot. The default local API, worker and scheduler were started together and the entire two-assessment HTTP journey passed there.

## Transcript review and correction

Learners can flag a provider transcript from speaking feedback or history. FluentEra preserves the original for export, withdraws its pattern evidence and suppresses unsupported corrections. A retry can use the same recording with a learner-entered transcript. Independent assessment history remains separate. Existing review records keep their eligibility, and previously completed fresh reviews remain in history.

- `composer test` passed 21 tests / 485 assertions. Coverage includes ownership, duplicate flags, removing a disputed item from a saved daily plan, and preserving prior review records. Fresh Pint passed.
- `npm run lint && npm run typecheck && npm test && npm run bundle` passed. Nine interaction tests include correcting a transcript against the original recording. The iOS bundle contains 1,271 modules.
- `php artisan migrate --force` applied the review migration to local PostgreSQL. `node scripts/journey.mjs` passed with the new transcript dispute and linked retry, both four-skill assessments, and deletion. All 30 OpenAPI route/method pairs matched Laravel.

At [b17cb48](https://github.com/kashifnasim/FluentEra/actions/runs/46199447309), the iPhone simulator passed visual sign-in, authentication, loaded-plan and writing-button checks. The retained failure image shows the writing exercise open behind Apple's Save Password sheet. The Maestro flow now declines that optional system prompt after sign-in and again at the transition into writing. The app retains normal iOS password-manager behavior. The separate clean checkout and [Linux CI](https://github.com/kashifnasim/FluentEra/actions/runs/46199454863) passed the final HTTP journey, all automated suites and PostgreSQL restore.

At [feb4282](https://github.com/kashifnasim/FluentEra/actions/runs/46201784772), the simulator passed the visual smoke check again. The retained screenshot showed a canceled sign-in request with the login form still open. The learner now receives an actionable connection message. The simulator fixture serves concurrent connections and retries once only when that message is visible. The test verifies the app used its new session on the API, terminates the app to clear the transient password sheet and exercises Keychain restoration on the next launch. `bash -n scripts/ios-practice-check` and parsing all three native flows passed. `npm run lint && npm run typecheck && npm test` passed with ten tests.

Listening practice now offers optional captions for the new recording in a transfer exercise. Independent listening assessments keep their transcript private. Retrying a saved transfer restores the original personalized prompt, including when preferences have since changed. `vendor/bin/pint --test && composer test` passed 21 tests and 489 assertions. Mobile lint, typecheck and all 12 tests passed, including both new learner interactions. The OpenAPI 3.1 document parsed successfully.

The isolated Lexar checkout at f790f7b passed setup, PostgreSQL restore and decryption, both dependency audits, iOS export, mobile and backend suites, and all three HTTP journey groups. The [GitHub fixture workflow](https://github.com/kashifnasim/FluentEra/actions/runs/46204386767) also passed all three jobs.

An expired, unverified registration could prevent the email owner from restarting with a different passphrase. The regression test first observed only one verification email after expiration. Registration now issues a new challenge under a database lock, accepts a replacement passphrase only after expiry and requires fresh proof of email access. Verified accounts keep their credentials. `vendor/bin/phpunit --filter test_expired_unverified_signup` passed 12 assertions. Pint and the full backend suite passed 22 tests and 501 assertions.

At [55cf557](https://github.com/kashifnasim/FluentEra/actions/runs/46204215400) the native test confirmed one issued and used session, restored the account from Keychain on relaunch, opened the loaded daily plan and entered the original writing response. Maestro failed at its generic keyboard-dismiss command. The retained screenshot shows the enabled Get feedback button above the multiline keyboard. The native flow now taps that button with the keyboard open. The [fixture CI at 299ad26](https://github.com/kashifnasim/FluentEra/actions/runs/46204620454), independent PHP suite and development HTTP journey passed.
