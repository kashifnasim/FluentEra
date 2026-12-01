# Hybrid verification and the personal iPhone beta

Start the phone trial with the stable local fixture. Sign-in, offline speech capture, navigation, feedback, retry, transfer and erasure can be tested now on a properly signed device. The experimental verifier is available only through the synthetic research command. The device labels fixture limitations in practice and assessment. A fixture range cannot establish someone’s CEFR level. [Installation](PERSONAL_BETA.md) · [14-day schedule](PERSONAL_TRIAL.md)

The subsequent [final 11-call evaluation](PHASE7_FINAL.md) records the approved run, actual spending and the physical trial decision. This page preserves the earlier design and preflight.

## Evidence from the frozen comparison

The independently authored **synthetic** cohort was sealed at commit c337788 before candidate 5ae59a6. A separate AI author supplied the examples and reference readings. An experienced adult English teacher has yet to judge them. The cohort has 12 situations with five necessary repairs, four acceptable utterances and three situations requiring clarification. It includes workplace and conversational tasks, Canadian, British and American usages and two multi-error utterances. Only the learner text and task context enter the request. We retained the candidate after opening the cohort. [Case-level results](evaluation/phase7-offline.csv) · [Teacher worksheet](TEACHER_REVIEW.md)

| Evidence on 12 fresh situations | Observed result |
|---|---|
| Local LanguageTool 6.8, declared variety, offline | 2/5 required repairs had a complete acceptable suggestion. It caught one of three errors in a parcel update. It missed an embedded question and a question containing two agreement errors. |
| Four acceptable utterances | No flags on any of the four, including the Canadian washroom, British torch and American check examples. Four successes cannot establish regional coverage. |
| Three clarification situations | The common front end withheld the disputed transcript from all four arms. LanguageTool raised no flags and supplied no clarification on the parcel referent or the scheduling ambiguity. |
| Mini alone, hybrid, and hybrid plus teaching | Eleven responses per arm await approved inference. All three arms will share the same eleven recorded completions. None of those fresh responses, exercises or judgments exist yet. |
| Latency and spending | 3.606 seconds for the fresh local batch, including JVM startup and all three variety checks. New provider requests and spending were both zero. |

We also replayed the **30 archived** Phase 6 coach-4 responses using the original prompts. These data had already informed development. They describe the verifier’s behaviour on known inputs.

| Arm on archived inputs | Required repairs (18) | Other turns (12) | Teaching evidence |
|---|---|---|---|
| Mini with coach-4 | 16 faithful repairs under the earlier editorial rubric. Fifteen match the listed repair string. | One false correction of deliberate narrative present. | The earlier editorial study judged four independent transfers sound across 18 necessary repairs. |
| Local checker | Its suggestions included a listed full repair in 13 cases and flagged 14. | One spelling flag on the Canadian choir sentence under the historical default US locale. | Stock rule messages, without targeted production or delayed practice. |
| Hybrid verification | Eight complete, reference-matching repairs. It withheld nine model proposals and made no edit on one missed error. | Zero false corrections. It asked the two necessary questions and an unnecessary question for an explicit lesson request. | Supplies a decision, proposed edit, evidence and the verified correction. |
| Same verifier plus teaching | The identical eight repairs. | The same false correction and clarification outcomes as the verifier. | Eight grounded exercise sets across six patterns. Ten required repairs received no practice set. |

For the envelope with “both estimates,” the model also added “copies.” The hybrid retained evidence for the article and withheld the entire rewrite. The same safeguard withheld several sound repairs when two recognizers agreed on the wording but the semantic verifier lacked a suitable proof. Stock LanguageTool alone also has no way to decide whether a discrepancy comes from the speaker or the transcript. The historical local batch took 3.439 seconds. The original mini calls took 1.515 seconds at the median and 2.224 seconds at p95 and cost US$0.03568275 for that arm in Phase 6. These are separate from this phase’s spending. [Original editorial comparison](RECOGNITION_STUDY.md)

## How a research turn works

1. **Recognise.** Read task, audience, English variety and source text. A disputed transcript stops here for confirmation. Keep each model decision, local rule suggestion and evidence of a missed decision separate.
2. **Propose.** Use coach-4’s source-anchored, nonoverlapping minimal spans. Reconstruct the original sentence with each single edit and the whole set. A qualifying local article suggestion can also nominate an edit when mini calls the sentence correct. Optional style and articulation are separate decisions.
3. **Corroborate.** Run the installed stock checker locally, with network calls denied. Compare the exact proposed single edit across Canadian, British and American checkers, then check that the same rule clears in the revised text. A remaining flag, missing locale or disagreeing surface form supplies no cross-variety agreement. A match is one piece of evidence. Local suggestions and replacements for multiple mistakes stay visible to the researcher.
4. **Verify meaning.** Reuse the existing grammatical-form proofs. They can license a narrowly scoped edit even when LanguageTool is silent. For an independently corroborated indefinite-article change, accept only a single a/an substitution with all surrounding bytes preserved, subject to exclusions for variable pronunciation and quotation. An edit affecting the time, quantity, person, condition, negation or modal cannot pass on tool agreement alone. Each accepted change needs evidence. Withhold the entire correction if one change lacks it. These are bounded checks. They do not establish general semantic equivalence.
5. **Retrieve.** Use the verified edit’s pattern ID to retrieve an existing source-checked card. A verified form outside the library gets no sourced lesson. A withheld hypothesis creates no learning record. The catalogue still contains 15 patterns.
6. **Teach.** Preserve the original message for retry, then offer two constrained choices, a new production task and a later uncued task. The app’s normal practice and assessment routes have no dependency on this experiment.

An upstream missed error can still pass untouched. An unmatched article or expression can be perfectly idiomatic. Automatic corroboration currently adds productive coverage mainly for indefinite articles. Local rules cannot resolve a workplace referent, decide the intended sense of a modal, or infer which pronunciation an individual uses. The archived “should” task still allows both hindsight and expectation even though the speaker was discussing a missed precaution. Teacher adjudication and real-device usability take priority over writing more individual exceptions.

## Measuring practice

The two constrained choices explicitly elicit the form. A separate message requires the learner to supply new content. Finishing the slots never qualifies as independent use. Empty messages stay pending. Every free response requires a teacher judgment, including evasive answers like “okay.” An idiomatic alternative earns credit for communication and can leave the target unobserved.

A desk review of the eight historical exercise sets found four production instructions that explicitly demanded the source distinction in a new context (reporting a message, duration versus start, past denial, and subject agreement). The negative and conditional modal tasks preserve an important meaning, but a learner can evade the perfect form in the free message. The hindsight task allows a switch in meaning and the “been” task allows a switch away from plural agreement. Treat these four as needing review. These are observations about prompts. No learner supplied responses and no increase in transfer effectiveness has been measured.

After at least 72 hours, the research helper releases just a different scenario. Withhold the pattern name, hint, model answer and earlier production. Capture the first opportunity for unaided use and the teacher’s reading before offering feedback. A no-opportunity response is inconclusive. For the physical trial, a teacher can administer the paper cues on days 5–14 independently of the fixture. The existing reminder schedule and assessment ledger stay separate. [Paper prompts and judgment form](TEACHER_REVIEW.md)

## Proposed one-time evaluation

Use one immutable coach-4 request per eligible synthetic case with gpt-5.4-mini-2026-03-17, standard service tier, reasoning effort none, 1,100 output tokens maximum, with storage disabled. Reuse each recorded response for the three model-based arms. The local-only arm costs zero inference dollars. The withheld transcript has no request. Compare four outputs within each case. Shuffle presentation order per case and remove model, rule-engine and edition labels from the teacher’s first pass. Record the teacher’s own reference first and retain disagreement or alternative repairs. The experience of receiving a lesson may identify an arm despite masking.

The exact conservative reservation is **US$0.08689875** for **11 requests**. Proposed aggregate spending ceiling **US$0.09**. For scale, 11 calls at the average of the historical mini arm would cost about US$0.0131. Actual token counts and charges for the new run are unknown. Each reservation uses the full serialized request byte count plus a 512-token allowance at the uncached input rate, plus the full output cap. Verified prices per million tokens were US$0.75 input, US$0.075 cached input and US$4.50 output. [Official model pricing](https://developers.openai.com/api/docs/models/gpt-5.4-mini) · [Exact per-case reservations and request digests](evaluation/phase7-reservation.json)

Before any authorized dispatch, recheck the published rates, compare all eleven body digests, and atomically reserve the entire manifest under one dedicated budget. Persist case and request hash before network I/O. At most one submission per case. Record response ID, uncached/cached/output counts, elapsed time, charge and outcome. Keep uncertain submissions reserved until reconciled. Never automatically retry. The current command has no network transport to an AI provider. New approval and a metered dispatch matching the manifest are prerequisites.

Run from the repository root with PHP 8.4 and the existing API dependencies. Set LT_LIBEXEC to the extracted stock LanguageTool 6.8 libexec directory. The Java batch adapter uses the macOS network-denying sandbox and a bounded process timeout. No cloud LanguageTool endpoint, account or subscription is used.

~~~sh
php scripts/hybrid-study.php preview
php scripts/hybrid-study.php local "$LT_LIBEXEC"
php scripts/hybrid-study.php archive "$LT_LIBEXEC" "$PHASE6_ARCHIVE"
php scripts/hybrid-study.php replay "$LT_LIBEXEC" "$APPROVED_RECORDS" > "$PRIVATE_STUDY/replay.json"
scripts/hybrid-review "$PRIVATE_STUDY/replay.json" "$PRIVATE_STUDY/new-teacher-packet"
~~~

The replay command consumes an offline bundle with manifest and records. Each record contains id, model, request_sha256, decoded coach-4 JSON and measurement.state. Keep raw provider receipts in the private study folder. The review command creates a new private directory with a plain-text worksheet and a separate random allocation key. The archived rehearsal produced 30 masked four-way sets. Give the teacher only the worksheet. The replay rejects wrong request hashes, model or case selection. Withheld and unusable results remain in the denominators. Record whole and per-error recall, false corrections, changed meaning, appropriate clarification, unnecessary interruption, and latency and cost per billed request. For teaching, report explanation accuracy, same-distinction retry, required novel production, delayed opportunity and actual first unaided use separately. Do not count an absent correction, exercise or response as a success. Record “unavailable” when an arm only supplies flags.

## Private shadow mode and release decision

**Recommendation for this trial:** use fixture-only device sessions. If a later private shadow study is approved, keep the learner-facing response, assessment evidence and mistake history independent of the experimental output. A local-only teacher review of a fictional example is available today.

A future personal shadow session needs separate explicit consent specifying the processor, selected text, purpose, retention window and who can review it, plus a separately approved personal budget. Default off. Show exactly which confirmed text and minimal task context would leave the phone. Exclude raw audio, names/account identifiers, disputed transcripts and assessment answers. Revoking consent must cancel queued work before dispatch and remove retained research material through existing account erasure. Require owner access, a per-turn idempotency key, a shared budget reservation, and private access and deletion tests before enabling the first dispatch. Do not mirror text or draft corrections into telemetry or notifications. Local LanguageTool can run on the private Mac using loopback or a subprocess. Benchmark device-to-Mac latency before considering that architecture for mobile.

**Gate for showing any experimental teaching.** An experienced teacher must review the proposed subset, adjudicate alternatives, and find zero harmful semantic edits, false regional corrections or edits to disputed transcripts in that subset. Each exposed lesson must elicit the same distinction on retry and independent production. The reviewer must be able to distinguish a legitimate paraphrase from evidence for the specific target, and flag a no-opportunity probe. Verify explicit consent, budgets, revocation, deletion and isolation from assessments on the physical device. Limit any subsequent opt-in to reviewed patterns and keep the fixture available. Broader access requires additional evidence that ordinary errors are reliably found and unaided later performance has actually been observed. Current results do not clear these gates.
