# Release, validation and business gates

## Local MVP
Clean-clone setup; all four skills with independent evidence, daily routine, feedback without scores, retry, history, reassessment, consent, privacy and deletion; fixture billing and budget controls; tests and security review. Clearly label any mocks. No public release.

## Live closed beta
Owner approves capped AI budget and test credentials; run actual provider tests with synthetic/consented samples; verify recording/playback/permissions on iOS device, sandbox subscription and restore, real webhook verification, latency, job recovery, cost reconciliation and account deletion across storage/queues. Use reviewed original content and pilot with consenting adult learners only. Establish assessment uncertainty and human review. Measure learning on fresh tasks and review bias. No official CEFR certification.

## App Store launch gate
Verify current Apple guidelines https://developer.apple.com/app-store/review/guidelines/ and current SDK/store requirements, supported regions and pricing. Confirm app name/trademark/domain, publisher account, bundle identifier, signing, privacy policy/support URLs, data disclosures, microphone purpose text, age rating, account deletion, subscription terms and restore/manage UI, accessibility, screenshots, review notes and sandbox reviewer access. Review privacy law and vendor retention/data processing terms, incident response, backups/restores and support. Verify applicable Apple fee rather than assume 15%; set price in local currencies using store. No live purchase activation or submission without owner approval.

## Business validation
USD 9.99/month is a pricing hypothesis. At 1,000 paying users gross MRR is USD 9,990; before platform fees, AI, infrastructure, taxes, refunds, support and acquisition. Test willingness to pay, retention, competitor positioning and distribution before claiming viability. Measure cost per median/high-use subscriber, set transparent fair-use limits, and verify gross contribution margin; no guaranteed revenue or learning timeline. Test personal daily use and a small closed cohort before scaling. Owner to verify legal authorization for any commercial activity where applicable.

## Reproducing and supporting the fixture build

1. From a fresh checkout of the draft branch, run the setup, API, mobile and worker commands in [README.md](../README.md). Keep the scheduler running for retention. Use separate Compose project names, ports and subnets for independent test stacks.
2. Run `node scripts/journey.mjs` against the local API and verification inbox. It creates a synthetic learner, exercises all four skills and removes the account. Run `scripts/check-restore` against the local PostgreSQL service. Both tests use synthetic data.
3. For a delayed response, inspect `php artisan queue:failed` and `php artisan learning:usage --operations` from apps/api. The report shows waiting jobs, the oldest wait, current failed attempts, median turnaround for up to 100 recent completions, ledger totals and accepted sandbox events. Check that the worker is running, then use the learner's retry action. Collect the screen, time and attempt state for support. Keep learner text, addresses, tokens and audio out of issue reports. `FIXTURE_QUEUE_ENABLED=false` stops new reservations.
4. To compare an earlier revision, use a separate checkout and local database. Preserve the original database, its application encryption key and its matching code revision. The restore check verifies decryptability of synthetic content. Before live use, define backup access, expiry and how deletion is reapplied after restore.

## Device and sandbox verification

Use a development-signed app, a physical iPhone and synthetic practice material. Record the OS version, device model, engine, locale and asset status. Perform the following before a closed beta.

1. With connectivity, explicitly install the English model. Enable airplane mode and turn Wi-Fi off. Cold-launch Offline speaking practice. Record, transcribe, inspect timestamps, replay and finish review. Verify deletion in the app container. Repeat on a compatible older phone using the local-only recognizer. Test a denied permission and unavailable assets.
2. Check quiet and noisy rooms, silence, natural pauses, two speaking rates and different English accents. Compare recognized words and boundaries with the known script and timed references. Record omissions and false activity. Use consented human samples for any human accuracy claim.
3. Interrupt a take, background and force-quit the app, reopen it, and check for abandoned files. Exercise default, seven-day and selected retention, account isolation, individual deletion and delete-all. Inspect backup exclusion and iOS file protection with the device locked. Test a fresh installation and a previously retained recording.
4. Inspect a synthetic signed-in submission. Verify that only the approved transcript and structured data reach the API, the export includes that evidence, and speech erasure removes the affected feedback and estimates. Delete the account and check token revocation and cleanup on the initiating phone. Record the backup expiry policy and erasure procedure for restored backups.
5. Evaluate synthesized examples with VoiceOver, the mute switch, speaker and headphones. Confirm independent listening retains its sealed original passages. Record the difference between synthetic host tests and physical-device acceptance.

For Apple sandbox billing, configure the monthly product and a Sandbox Apple Account. Select the Apple public SDK key in the development build and configure the matching RevenueCat app and webhook on the test API. Verify Apple's purchase sheet displays the sandbox environment, then check localized price, purchase, event delivery, restore after a reinstall, cancellation and expiry. Only the server entitlement grants access. Keep test identifiers in private evidence. [Apple sandbox instructions](https://developer.apple.com/documentation/storekit/testing-in-app-purchases-with-sandbox)

The OpenAI text adapter is available for the private owner beta. Start with the default fixture configuration. After the owner approves the model and a cumulative cap, run a bounded synthetic trial, inspect the operations report and compare results against independent human ratings per skill. Record observed latency, attributable costs, error recovery and retention before inviting a cohort. [AI configuration and evaluation](AI_BETA.md) · [Personal iPhone build](PERSONAL_BETA.md)

## Release evidence template
- Commit / build / environment / test date
- Test commands, results, known defects
- Fixture, live AI, device, sandbox purchase and deletion evidence separately
- Privacy/content/assessment review status
- Cost report and budget controls
- Owner approvals and remaining launch gates
- Rollback and support instructions
