# Phase 4 coaching reliability

## Results and model selection

**Keep the personal iPhone trial on the stable fixture.** Mini is the better candidate for the next reliability study. It delivered all four expected grammar repairs, returned usable feedback on every case and drew no harmful meaning judgment. Full produced more actionable teaching and transfers, but one paid call failed validation and two feedback messages made materially unsupported claims about the learner's meaning. Neither met the combined teaching and meaning-preservation criteria for a device experiment.

The compared prompt, schema, fixture, corpus and editorial criteria were frozen at `5c981ed`. All 32 planned live cases were sent once. The initial full-model run stopped after a paid validation rejection on the article case (`r07`). The ledger showed a successful transport with reported usage but unusable model output. The precise validation condition was not retained. After verifying the original plan, the case operation IDs and the remaining ceiling, the nine unattempted cases were sent with the same model, prompt, inputs and run ID. The rejected case was never resubmitted. There are 15 complete three-way pairs and 47 usable responses for individual review.

| Measure | Revised fixture | GPT-5.4 mini | GPT-5.4 |
|---|---:|---:|---:|
| Usable responses | 16/16 | 16/16 | 15/16 |
| Required grammar repairs delivered | 1/4 | 4/4 | 3/4 |
| Unnecessary displayed corrections | 0/12 | 0/12 | 0/12 |
| Meaning judged sound / revise / harmful | 13 / 3 / 0 | 13 / 3 / 0 | 11 / 2 / 2 |
| Explanations judged sound | 1/16 | 6/16 | 11/15 |
| Combined retry and transfer judged sound | 1/16 | 5/16 | 10/15 |
| Independent transfer alone judged sound | 0/16 | 10/16 | 14/15 |
| Input / cached / output tokens | — | 9,488 / 0 / 2,247 | 9,488 / 0 / 2,383 |
| Measured latency, median / nearest-rank p95 | — | 1.655 / 2.549 s | 3.819 / 6.617 s |
| Metered US dollars | 0 | 0.0172275 | 0.0594650 |

The preflight maximum was **US$0.5470545** across both model arms. The actual token-derived total, including the rejected response, was **US$0.0766925** of the additional US$2.00. The unused allowance is US$1.9233075. Neither arm has an attributable invoice reconciliation. One generation per case cannot establish repeatability. [Mini pricing](https://developers.openai.com/api/docs/models/gpt-5.4-mini) · [Full model pricing](https://developers.openai.com/api/docs/models/gpt-5.4)

### What the checks missed

- **Who sends the schedule?** Both models praised the clarity of “Rosa told Nia that she would send the schedule.” Full explicitly claimed the sender had been identified. Both avoided a grammar edit, yet neither asked which person would send it.
- **What depends on the auditors?** The learner made the *recommendation* conditional on both auditors agreeing. Full's feedback made *renewal itself* depend on the agreement and added a time limit. An articulate sentence can still communicate the wrong decision. Mini preserved the scope but offered little concrete restructuring.
- **Recognition and regional variation.** Both models asked about the disputed fifteen/fifty crate count and accepted the regional boot and bus expressions. Full asked again about “bass” after the learner explicitly identified the instrument. Mini correctly used that clarification.
- **Examples and practice.** Mini sometimes repeated the corrected sentence as its teaching example or offered a setting that did not require the target word form. Full supplied a strong warehouse transfer for distinguishing observation from causation. On a reported-speech case, one full-model explanation put the verb “after an object” before giving the correct word order. A valid repair is insufficient evidence of a reliable explanation.
- **Fixture limits.** On 15 responses its default follow-up reproduced the evaluation's generic transfer cue. The real daily queue supplies authored task contexts. This comparison measures the text coach on identical synthetic inputs and does not measure the prevalence of generic tasks on a learner's phone.

The single developer reviewer saved judgments and reasons before opening the per-case allocation. Some fixture wording was recognizable. A harmful rating includes false assurances about meaning as well as actual altered wording. The full-model auditors example altered the claim; its pronoun example falsely promised clarity. The fixture and mini also left unresolved meanings. A zero false-correction count measures delivered feedback after server projection, not the model's hidden decision quality. No learner outcomes or pronunciation were measured.

### Changes following the review

Independent of the measured arms, a narrow server-side check now asks about named pronoun referents and calendar changes with unstated dates, accepts simple explicit caption corrections, and keeps `only if … would I/we recommend` attached to the speaker’s recommendation. An offline replay of the original usable responses changed four cases per live arm (`r02`, `r08`, `r12`, `r13`). These were informed by the review and are not fresh validation results. Separate regression examples include an interview moved by an hour, an explicitly named sender and a stated old/new date. The checks cover specific constructions. Broader ambiguity, unnecessary reconfirmation and unrestricted semantic equivalence remain open. Test fresh paraphrases and ask an independent teacher to review the result before recommending live personal coaching.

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

## Reproducing the preparation

Run `php artisan learning:compare-reliability /path/to/private-directory --max-cents=200 --preview` from `apps/api` for a local preflight. The directory must already be private. The preview sends no requests. The completed evaluation used an isolated process, a verified synthetic account, the durable PostgreSQL meter and one shared ledger for both model arms. A repeated paid run requires its own authorization. The comparison command retains per-case records, blocks reusing an existing study directory and restores the original process model afterward.
