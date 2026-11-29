# Codex execution prompts

## Master prompt (paste into Codex at repo root)
You are the lead engineer for FluentEra. Read AGENTS.md and every document linked in README.md, especially docs/STATUS.md. Inspect the repository and preserve existing changes. Implement the MVP end-to-end in the order M0–M7 in docs/ROADMAP.md. Work on a feature branch and use the proposed stack unless compatibility requires a documented adjustment. Do not stop after scaffolding or merely return a plan. For each milestone, build working vertical slices, run tests, fix defects, update STATUS with exact evidence, commit, and continue to the next unblocked task. Use deterministic AI/billing fixtures by default; do not spend money, activate live billing, deploy or publish without owner approval. If a dependency is blocked, record the exact blocker, implement/test all independent work, and continue. When execution limits require stopping, checkpoint with a concrete next action. Stop only when the implementation exit gate is genuinely met or no unblocked work remains; report local, live-beta and release status separately. Push feature branch and open/update a draft PR if permitted; never merge without approval. Never claim a check that was not run.

## Phase prompts (use if a session needs a narrower objective)
M0: Bootstrap the compatible Expo iOS app and Laravel API, PostgreSQL/Redis, Docker Compose, fixture configuration, CI and clean setup. Run and record actual commands. Then continue.
M1–M2: Build secure onboarding and per-skill adaptive assessment with original versioned content, independent evidence, uncertainty, answer isolation and resumability. Test unknown levels and the separation of edited transcripts from independent evidence. Then continue.
M3–M4: Build four learning flows, starting with device recording, offline Apple recognition, review, deletion and text coaching. Add writing, keyed comprehension, TTS/listening and reading. Validate output schemas; never infer pronunciation from transcripts. Then continue.
M5: Implement deterministic adaptive daily planning, due review, transfer, framework lessons, skill history and conservative reassessment using fresh tasks. Test timezone, idempotency, missing data and no score UX. Then continue.
M6: Add sandbox subscription, server entitlements, cost limits, secure deletion/export, provider failures and operational visibility. Default to no live spending. Then continue.
M7: Conduct an independent defect/security/accessibility review, fix findings, run full regression and clean setup, verify iOS where available, run the Apple speech proof and record which environments were exercised, then produce the beta handoff and draft PR with exact test evidence and unresolved gates.

## Resume prompt
Read AGENTS.md, docs/STATUS.md and roadmap; inspect git and actual test results. Continue from the first incomplete/unblocked acceptance criterion. Do not redo completed work or assume prior claims are verified. Follow the master execution loop; checkpoint and continue until MVP exit gate or genuine blocker.

## Independent reviewer prompt
Review the current branch against all acceptance criteria, not just the diff. Focus on real end-to-end behavior, ownership, answer leakage, CEFR uncertainty, feedback quality, idempotency, cost caps, retention/deletion, audio limitations, subscription restore and accessibility. Reproduce failures and list severity, file/line, steps and suggested fix. Do not approve if a critical path is untested. Distinguish fixture from live evidence. After review, switch to implementation mode, fix and retest, update STATUS.

## Owner approval gates
Stop and request approval before paid provider tests, live purchase activation, production deployment, App Store submission, collecting actual learner data, or merging. Missing credentials should not stop local fixture development. Codex runs are bounded by environment permissions and time; this file does not schedule or launch them automatically.
