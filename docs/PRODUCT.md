# Product requirements — MVP v0.1

## Vision
FluentEra — Enter your era of fluency. A daily adaptive AI English and communication coach. Adult learners (initially working professionals, immigrants and other independent learners) want to understand their abilities, speak without translating, express ideas coherently and progress toward a selected CEFR goal. The product combines language learning and articulation; it is not a certification service.

## Core journey
1. Sign in; choose goal, timezone, interests, preferred daily duration (15/20/30 minutes, default 20), and target CEFR. Explain privacy and obtain explicit microphone/AI processing consent. Users may skip diagnostic and practice provisionally; no invented level.
2. Complete a resumable diagnostic in speaking, writing, listening, reading (about 25 minutes as a design target, not guaranteed). Adapt difficulty independently. Show per-skill estimated level, uncertainty, observed strengths, next abilities and retest option. Insufficient evidence remains unknown or a range.
3. Today screen: prioritized daily plan, time estimate, continue/resume, progress by tasks completed. Allocate more time to weak skills and learner goals while maintaining all four skills over a week. Offer lighter session without penalty.
4. Complete exercises, receive specific feedback, replay original audio or listen to a model answer, retry and apply one correction to an unfamiliar context. Keep daily sessions free of numerical grades, percentages of fluency or leaderboards.
5. History: timeline of completed sessions, corrections, reviewed patterns, optional recordings, milestones with supporting evidence. Compare prior and fresh samples. Reassess approximately every 2–4 weeks or after sufficient fresh evidence; no automatic promotions from completion alone.
6. Settings: manage goal, duration, reminders (opt-in), audio retention, account export/deletion, subscription, support.

## MVP screens
Onboarding, authentication, diagnostic hub and four exercise types, skill results, Today/session runner, feedback/retry, history/progress, settings/privacy, subscription/restore. Accessible controls, captions for practice audio (not during independent listening test), clear loading/offline/retry states, no shame-based UX. Allow skipping a denied microphone task; show speaking unassessed.

## Exercise types
Speaking: one-minute recording, self-talk prompts, think-in-English short responses, listen and shadow, paraphrase a forgotten word, picture description, story using three words, short opinion, structured articulation (PREP, STAR, what/why/how). Writing: everyday messages, emails, explanations, opinions, revisions. Listening: short dialogues/announcements, main idea, details, inference, optional shadowing after response. Reading: progressively complex texts and comprehension, main idea, detail, inference. All stimuli original/licensed; use curated assessment items and reviewed daily templates. Do not reproduce commercial exam content.

## Feedback contract
Original excerpt -> genuine correction if needed -> short explanation -> optional natural rewrite -> optional more articulate rewrite that preserves intended meaning -> one targeted retry -> transfer prompt. Prioritize 1–3 actionable points; acknowledge what worked. Do not imply correct variants are wrong. Do not invent extra facts or personal experiences. For reading/listening, explain answers using evidence from source; do not reveal answers before independent attempt.

## Subscription
USD 9.99/month proposed; free diagnostic preview and limited practice are hypotheses. Use StoreKit via RevenueCat (proposed) for iOS digital services. Entitlements verified server-side; free users receive a meaningful preview, subscribers a transparent usage allowance that covers a normal daily routine; no unlimited-cost promises. Restore and manage subscription. Display localized store price, terms, cancellation and privacy. No live purchases or release without approval.

## MVP scope and exclusions
iOS-first closed beta, all four skills, CEFR estimate, adaptive practice, feedback, review history, privacy and sandbox subscription. No live voice companion, social feed, leaderboards, language marketplace, official certificates, exam-specific scoring, Android launch, or advanced pronunciation claims without validated audio capabilities. Public App Store launch is a separate gate.

## Success metrics (hypotheses)
First-session completion, diagnostic completion, weekly active practice, repeat attempts, recurring error reduction on unseen prompts, 7/30-day retention, conversion, refund and AI cost per active subscriber. Collect only privacy-safe operational events; avoid tracking raw learner content. Pilot with consenting adults and seek evidence of learning value, not just engagement.

## Speaking privacy and offline practice

Learners can record and review a response offline before signing in. Signed-in speaking tasks offer a preview of recognized text and descriptive timing before the learner submits it. A learner can correct a transcript during practice, flag a disputed transcript or skip an independent task. Insufficient evidence leaves speaking unassessed. The original audio stays on the device. The default is deletion at the end of review. The learner may retain individual takes locally for seven days or indefinitely, replay them for comparison, or delete one or all saved takes. Settings also supports export, separate erasure of submitted speaking history and deletion of the account. [Speech decision](decisions/0001-device-speech.md)
