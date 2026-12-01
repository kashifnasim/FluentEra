# FluentEra

**Enter your era of fluency.**

FluentEra is an AI-powered English learning and communication coach for adults. It estimates proficiency separately in speaking, writing, listening and reading, then creates a daily learning routine that targets the next achievable CEFR milestone. It helps learners communicate clearly, naturally and confidently, not merely memorize grammar.

## Product principles

- All six CEFR levels: A1, A2, B1, B2, C1, C2.
- Independent skill profiles; no forced single overall level.
- Diagnostic and periodic assessments show estimated levels; everyday practice offers constructive feedback, not numerical grades.
- Correct genuine errors, distinguish optional stylistic improvements, preserve meaning, and ask learners to retry and transfer the pattern to a new situation.
- Speaking, articulation and confidence are central; all four language skills are supported.
- Daily practice is adaptive, with an initial 20-minute default and selectable 15/20/30-minute sessions.
- Progress is demonstrated through fresh evidence, not streaks alone.
- iOS-first, adult learners; proposed subscription USD 9.99/month, subject to validation.

## Developer starting point

1. Read [AGENTS.md](AGENTS.md) for persistent engineering instructions.
2. Read the [product specification](docs/PRODUCT.md), [learning and assessment design](docs/LEARNING.md), [architecture](docs/ARCHITECTURE.md), and [MVP roadmap](docs/ROADMAP.md).
3. Use [Codex prompts](docs/CODEX.md) and resume from [implementation status](docs/STATUS.md).
4. Consult [release and validation gates](docs/RELEASE.md). For Phase 2, use the [personal iPhone installation guide](docs/PERSONAL_BETA.md) and [AI configuration and metering](docs/AI_BETA.md). For Phase 3, use the [bounded teaching study](docs/TEACHING_STUDY.md) and the [14-day personal learning trial](docs/PERSONAL_TRIAL.md). The [Phase 4 reliability comparison](docs/COACH_RELIABILITY.md) explains the coaching decisions and model selection for device testing. The [Phase 5 grounded coaching study](docs/GROUNDED_COACH.md) includes the research CLI, verified teaching cards, offline results and paired-study cost preflight. The [Phase 6 paired comparison](docs/RECOGNITION_STUDY.md) reports the paid results, independent holdout and offline verification experiments. The [Phase 7 hybrid study](docs/HYBRID_BETA.md) reports the offline comparison, the [teacher review sheet](docs/TEACHER_REVIEW.md), and the remaining device and coaching decisions.

For the personal trial, see the [final four-arm comparison](docs/PHASE7_FINAL.md), [iPhone installation checklist](docs/PERSONAL_BETA.md) and [daily practice journal](docs/PERSONAL_TRIAL_JOURNAL.md).

## Run locally

Install PHP 8.4 with PDO PostgreSQL and SQLite, Composer 2, Docker with Compose, Node 24 LTS or newer and npm. On Homebrew installations with multiple PHP versions, put the PHP 8.4 bin directory first on PATH. Install Xcode 26 or newer and CocoaPods for the iOS development build. The standalone Mac audio proof also uses ffmpeg.

```sh
./scripts/setup-api
cd apps/api
php artisan serve --host=127.0.0.1 --port=8187
```

Keep the API running. From the repository root, start each of the following in a separate terminal.

| Process | Command |
|---|---|
| Feedback worker | `cd apps/api && php artisan queue:work database --tries=3 --timeout=20` |
| Retention scheduler | `cd apps/api && php artisan schedule:work` |
| iOS development app | `cd apps/mobile && npm ci && npm run ios` |

The simulator uses the API on loopback. Open the local verification inbox at `http://127.0.0.1:58087`. Use synthetic inputs. The example environment has no live credentials. Local state persists across restarts. If you choose custom Compose ports, use the same port settings in each process. Run `composer test` and `vendor/bin/pint --test` from apps/api, and `npm run lint && npm run typecheck && npm test && npm run bundle` from apps/mobile. See [implementation status](docs/STATUS.md) for native device and release evidence.

This is a public repository. Never commit secrets, actual learner recordings, transcripts, private datasets, or personal information. All committed examples must be synthetic or appropriately licensed.

## Speaking on this device

Open **Offline speaking practice** on the sign-in screen to record, analyze and replay a response without an account or API connection. Install an English speech model before going offline if the app offers that option. After review the app deletes the recording. From a signed-in session, including offline practice, you can keep an individual take for seven days or until you delete it from Account and privacy. The local library is specific to each account and device.

Signed-in assessments and coaching submit a transcript and versioned observations after your confirmation. Laravel encrypts the submitted speech data, queues feedback transactionally, and supports export, separate speaking-history erasure and account deletion. Existing server recordings retain their private playback and deletion controls. New audio stays on the device. Redis handles rate limits. The fixture coach runs without paid inference.

For the Apple proof, run `scripts/check-device-speech <existing-output-directory>` on macOS. Append `--install-model` to request Apple’s system-managed English asset, then run again with `--offline` to deny network access to the proof process. Pass the resulting synthetic JSON path as `SPEECH_OBSERVATIONS_PATH` when running `node scripts/journey.mjs` to exercise real recognized output against the local fixture backend. [Architecture decision and metric definitions](docs/decisions/0001-device-speech.md)

Run `php artisan schedule:work` alongside the worker to prune legacy server recordings and expired sessions, or invoke `php artisan learning:prune` manually. `php artisan learning:usage` returns aggregate queue reservations and actual fixture cost. The default configuration disables external calls. The opt-in personal-beta adapter requires the verified owner, explicit external-processing consent, an approved model, a positive budget and a durable worker. From apps/api, run `php artisan learning:usage --operations` for metered activity and `php artisan learning:evaluate` for the synthetic teaching baseline. The free fixture allowance includes 12 responses daily and 90 monthly. Plus includes 40 daily and 700 monthly. Daily/period limits and simulated reservation budgets live in apps/api/config/learning.php.

Billing defaults to the local simulation. The iOS development build supports the `fluentera_monthly` product with the `plus` entitlement. Set exactly one public SDK key in the mobile environment for optional sandbox testing. Use `EXPO_PUBLIC_RC_TEST_KEY` for RevenueCat Test Store or `EXPO_PUBLIC_RC_APPLE_SANDBOX_KEY` for an Apple development-signed build with a Sandbox Apple Account. The API requires `BILLING_MODE=sandbox`, the corresponding `RC_SANDBOX_APP` and server-only webhook authorization `RC_SANDBOX_AUTH`. Access is read from the server after authenticated SANDBOX events. The default setup needs no store credentials. See the [sandbox verification procedure](docs/RELEASE.md).

The [API contract](docs/openapi.json) covers public, bearer-authenticated, signed-media and sandbox webhook routes. With the local API and worker running, use `node scripts/journey.mjs` at the repository root to exercise the complete fixture journey. It creates and deletes a synthetic learner and uses only loopback services. `scripts/check-restore` verifies a PostgreSQL dump and restore on two throwaway databases. Mobile interaction tests run with `npm test` in apps/mobile. The macOS CI workflow builds a locally signed simulator app, verifies the sign-in screen and exercises the authenticated practice flow.
