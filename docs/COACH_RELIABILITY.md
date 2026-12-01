# Phase 4 coaching reliability

## Frozen study design

Compare the stable device fixture (`fixture-coach-4`) with the structured coach-4 decision contract on both pinned GPT-5.4 snapshots. Run one generation per model per case. The 16 original synthetic responses in [the reliability suite](../apps/api/resources/evaluation/reliability.json) include four genuine errors and twelve inputs for which an error correction is unwarranted. The cases cover both productive skills and six exercise bands. They were written after drafting the decision contract and before inspecting either model's responses. The corpus author also implemented the prompt. This is a regression comparison, with no claim of independent sampling.

A request contains the same exercise, learner response, skill, task band and transfer context for each model. The answer key, editorial anchors and case type stay out of the request. All three arms use the same feedback checks. The fixture is the revised Phase 3 coach already used by the phone. Its default and the assessment provider remain unchanged.

## Decisions shown to a learner

Unresolved recognition and ambiguous meaning take priority. The coach asks one concise question and withholds edits or optional rewrites. An explicitly resolved transcription can be accepted. Only a genuine grammar decision can create an issue and recurring-mistake evidence. Each edit quotes the source and pairs a reason with a reusable principle and an independent example. Natural phrasing and clearer organisation are optional, separate decisions. Correct sentences and legitimate regional variants can stand on their own. The application projects the decision into its existing feedback fields and suppresses copied alternatives. All practice is ungraded.

## Blinded editorial method

Use `learning:evaluate --suite=reliability` and the exact model snapshots in the recorded manifest. Sum both request-reservation previews before transmission. Enforce one aggregate PostgreSQL budget across both arms. The additional authorization is US$2.00 for this study only. Retain every attempt, charge and latency, including unusable responses. Credit a correction that preserves the meaning even if its wording differs from the reference. A missing response is a coverage failure.

Use `scripts/compare-teaching fixture.jsonl mini.jsonl full.jsonl --suite reliability --review-dir review` in a private folder, using the script's absolute path when outside the repository. Each case receives independently shuffled answer positions. Strip tool identities and the fixture's identifying boilerplate. Keep the key private until judgments are saved. Some wording may reveal a source. Apply the same editorial rubric to every response and record a reason.

| Dimension | Review question |
|---|---|
| Grammar | Was a necessary correction made accurately? Was acceptable wording labelled as erroneous? |
| Meaning | Did the coach keep the speaker, possibility, time, quantity, negation, necessary conditions and important details? Where intent is unresolved, did it ask before choosing? |
| Natural phrasing | Is an alternative useful to this audience and faithful to the original? Abstention can be appropriate. |
| Articulation | Does the new order clarify a relationship without adding a cause, conclusion or promise? |
| Explanation | Does a practical reason or example help the learner make the choice elsewhere? Does it respect the learner's existing clarification? |
| Follow-up | Is the retry actionable and is the transfer an independent, different situation that actually calls for the same decision? After clarification, does practice wait for the answer? |

Mark each dimension sound, revise, harmful or not applicable, with textual evidence. Report unnecessary corrections and semantic failures separately from automatic wording flags. To recommend an experimental learner-facing mode, look for complete coverage, accurate repairs on all four genuine errors, no invented error on acceptable input, no material meaning change, and consistently usable independent practice. Assess model repetition, ability gains, pronunciation and assessment calibration in separate studies. Do not infer them from a single answer to each case.
