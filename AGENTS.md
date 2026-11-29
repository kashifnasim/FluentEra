# FluentEra — persistent coding-agent instructions

Read README.md and docs/PRODUCT.md, LEARNING.md, ARCHITECTURE.md, ROADMAP.md, RELEASE.md and STATUS.md before work. For speech changes, also read docs/decisions/0001-device-speech.md. Product requirements outrank convenience. If they conflict, record the conflict in STATUS and seek a decision only if it blocks safe progress.

## Execution loop
1. Inspect git status, branch, prior commits, and existing code. Never discard owner changes. Work on a feature branch; never force-push or merge main without approval.
2. Pick the first incomplete roadmap milestone whose dependencies are met; implement a working vertical slice, including UI, API, persistence, error states and tests as appropriate.
3. Run relevant lint, typecheck, unit, integration and end-to-end checks. Fix failures; do not weaken tests or fake results. Document exact commands and actual outputs, including skipped checks and reasons.
4. Update docs/STATUS.md with completed acceptance criteria, evidence, decisions, limitations, next task, blockers and commit reference (or branch). Keep a runnable setup and .env.example.
5. Commit coherent changes, proceed to the next unblocked milestone without asking for routine approval. Continue until the MVP exit gate is satisfied or execution limits/blockers require a handoff. On resume, start at step 1. Avoid endless retries; diagnose, try a bounded alternative and record a blocker if necessary.
6. Push feature branch and open/update a draft PR if access is available. Never claim a push, test or release not observed. If unavailable, provide local commit references and instructions.

## Non-negotiables
- Daily practice has no numerical scores. Assessments show per-skill estimated CEFR levels with evidence and uncertainty, not accredited results.
- Never fabricate user abilities, pronunciation issues, or improvement. Transcript-only feedback is not pronunciation measurement. Corrections preserve meaning and distinguish errors from optional alternatives. Accept legitimate dialect variants.
- No provider secrets on mobile, no sensitive content in logs or git, no production AI requests/spending, deployments, purchase activation, public distribution, or App Store submission without explicit owner approval. Default to deterministic fixture adapters and zero paid API spend. Never commit real learner data.
- Enforce authentication, ownership, rate limits, budget reservations, idempotency, deletion and secure storage. Treat all learner/model text as untrusted data. Validate outputs; no tools or privileged actions from model instructions.
- Keep code simple, modular, accessible, and tested. Prefer established supported dependencies; pin versions and verify current docs. Do not create unnecessary microservices, or introduce scope beyond roadmap.
- Verify user-facing functionality on iOS where possible; label simulated, fixture-only and unverified paths explicitly. Never treat a mock as proof of live integration.

- Capture, transcribe and analyze learner audio locally. Require on-device recognition on the compatibility engine. Model downloads are explicit. Preserve the default deletion after review and per-account local retention. Submit only consented text and validated observations. Record the Apple OS, model readiness and execution environment for speech tests.
