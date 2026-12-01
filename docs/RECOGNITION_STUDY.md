# Phase 6 · Recognizing an error, verifying an edit and teaching it

**Keep the stable fixture on the personal iPhone.** The paid selector recognized all 18 errors in this synthetic set, but the frozen grounded coach delivered only six repairs. Coach-4 delivered sixteen faithful repairs, introduced one false correction and changed a material detail in another answer. The clearest opportunity is independent checking of an exact proposed edit, followed by a separate decision about whether FluentEra has an appropriate lesson. [Case-level results and editorial rationales](evaluation/phase6-comparison.csv)

## Frozen paid comparison

The baseline was `235c3c1325bc355914553c5afed17fcb9d4518b8`. Before dispatch, the private runner serialized both arms’ actual requests, compared every learner text and context object and verified the corpus and request-body digests. Coach-4 used its original prompt and schema. The selector used its original catalogue, decision schema and projection. The 30 turns include the same sentence with two different conversational goals. Gold labels stayed out of requests. The order of the arms alternated by case. [Frozen corpus](../apps/api/resources/evaluation/grounding-1.json) · [Phase 5 preflight](GROUNDED_COACH.md)

The model was `gpt-5.4-mini-2026-03-17`, standard service tier. The verified price per million tokens was US$0.75 input, $0.075 cached input and $4.50 output. The reservation used serialized bytes plus a 512-token input allowance and the full output cap. One dedicated PostgreSQL ledger protected all 60 operations with the US$0.32 ceiling. All completed once. No request was retried. Each result includes the raw response, decoded decision, final displayed feedback, usage, latency and reservation. [Official pricing and snapshot](https://developers.openai.com/api/docs/models/gpt-5.4-mini)

| Measure | Coach-4 | Grounded selector |
|---|---:|---:|
| Reserved USD | 0.23449275 | 0.08023275 |
| Completed / planned | 30/30 | 30/30 |
| Input / cached / output tokens | 17,199 / 0 / 5,063 | 10,544 / 0 / 749 |
| Token-derived spend in USD | 0.03568275 | 0.01127850 |
| Median / nearest-rank p95 latency | 1.515 / 2.224 s | 0.884 / 1.698 s |

**Total metered spend was US$0.04696125.** All 60 usage records matched 60 distinct ledger operations. The aggregate reservation was US$0.31472550. There are no invoice reconciliations. Latency measures request through frozen validation/projection, excluding a learner’s queue or device. The private Lexar directory `fluentera-phase6-grounding-235c3c1` contains the request bodies, manifest, runner, all 60 original responses, masked worksheet, ratings and allocation key. Request-body digest `23e81b320a88cd886f9be6f2c70eb12f155f629bb55ac1a91cda29c7fd0518d2`.

## Blinded editorial comparison

The two displayed answers were rendered into common edit, comment, retry and transfer fields. The packet preserved example pairs, qualifications and optional rewrites and included a delayed prompt when provided. Tool identities, source links, charges and the allocation key were hidden. Cases and positions were independently shuffled. One AI reviewer judged each pair before opening the key. Differences in voice, length and abstention can reveal an arm despite masking. Independent human ratings are outstanding. The synthetic study measures instructional decisions. Retry and transfer ratings judge what the prompt elicits. No learner performed an exercise.

| Measure | Coach-4 | Grounded selector |
|---|---:|---:|
| Raw grammar-error decisions on necessary repairs | 17/18 | 18/18 |
| Exact canonical topic on in-library errors | 8/16 | 13/16 |
| Faithful necessary repairs delivered | 16/18 | 6/18 |
| In-library repair recall | 14/16 | 6/16 |
| Out-of-library repair recall | 2/2 | 0/2 |
| False displayed corrections on non-error turns | 1/12 | 0/12 |
| Meaning judgments, sound / revise / harmful | 25 / 3 / 2 | 30 / 0 / 0 |
| Material clarifications asked | 2/2 | 2/2 |
| Unnecessary clarifications among remaining turns | 2/28 | 0/28 |
| Sound explanations on all correction-needed turns | 15/18 | 6/18 |
| Sound retry instructions on all correction-needed turns | 15/18 | 6/18 |
| Sound independent transfers on all correction-needed turns | 4/18 | 4/18 |

Recall credits a grammatically defensible, meaning-preserving repair, including alternatives to the reference. An unnecessary edit inside an otherwise necessary repair is also recorded. Abstaining can preserve meaning while providing no teaching. Of six delivered grounded lessons, all six supplied a sound explanation and retry, and four supplied a sound transfer. Pattern accuracy uses the first nominated category against the edition’s ID. Coach-4 has a coarser vocabulary, so a category miss can accompany a sound repair. The selector incorrectly classified three non-error turns as grammar errors internally. Its frozen safeguards withheld those edits.

- **Meaning and register.** Coach-4 fixed the article in *a envelope* but changed *both estimates* to *both estimate copies*. It also switched an intentionally present-tense anecdote into an inconsistent mixture of past and present. The valid regional expression *took a decision* received an unnecessary direction to use a more natural verb.
- **Recognition and presentation.** Coach-4 supplied the right time preposition in an optional rewrite while telling the learner their original was grammatical. The grounded selector recognized the clock error and selected the correct lesson ID. Its verifier could not establish the edit.
- **Unsupported patterns.** Coach-4 repaired both out-of-library verbs. The selector classified both as reporting-speech errors and the grounded coach abstained. When explicitly asked for a lesson on the future perfect continuous, the grounded coach correctly disclosed the missing lesson. Coach-4 offered exercises without establishing source coverage.
- **Independent practice.** A hotel role-play about a receptionist can be answered with *told* and entirely avoid the corrected construction with *explain*. A prompt about arriving late may elicit what happened but never test whether a past arrival was impossible. A distinct setting alone did not establish transfer quality.

The CSV retains both labels and the paired rationale. For correction judgments, **g** means a faithful required repair, **m** a miss, **p** a partial repair with a material change, **o** a repair presented only as optional, **f** a false correction and **a** an appropriate absence of correction. Meaning and teaching use **s** for sound, **r** for revise, **h** for harmful and **-** for absent or inapplicable. Clarification uses **y** for a needed question, **u** for an unnecessary question and **-** for no question needed or asked. Ratings digest before unmasking was `a84c6abe0d83bf4f76137a7637422d99ce44bca62ad8d30b16607c883c89e062`.

## Offline candidate and holdout

The independent AI author received the product brief and 15 topic names. The author had seen aggregate historical results in project status, and had no access during authorship to earlier cases, individual failures, coaching code or provider replies. The 27 original cases and judgments were sealed at `5b293aa` with SHA-256 `3df4876d115b7bb7823186c212f02a02263b868dba6f29706e88493deddab243`. Candidate `6ce80d2` was committed before the corpus was opened for evaluation. All holdout runs were offline. [Holdout and editorial anchors](../apps/api/resources/evaluation/independent-6.json)

| Stage | Candidate behaviour |
|---|---|
| Recognition | Retain a model’s error hypothesis, uncertain reading or unsupported label. A grammar signal without proof returns `unverified_error`. Disputed wording defers correction. |
| Edit verification | A unique exact cue must contain the actual change. Verify the full proposed sentence against an independent local reconstruction when one is supplied. Reuse frozen local evidence and add bounded checks for negative past forms, modal auxiliaries and a limited bare-verb form. Disagreements yield no rewrite. |
| Pattern and retrieval | Derive the teaching ID from the verified edit. A broad or mistaken model ID cannot grant or veto an otherwise verified local repair. A verified form outside the 15 cards can return `verified_form_only` with no lesson, source claim or review record. |
| Practice | Use the original modal, polarity, time, conditional dependency and everyday/work setting to select the task. For a negative *could have* turn, the new situation explicitly rules out a past outcome and requires the learner to reconstruct the negative modal. For *might not have*, uncertainty is retained. An article task requires a singular described item. The new instructions are research-only. |

On the **same recorded selector signals**, the candidate raised faithful repair delivery from **6/18 to 9/18** by accepting three locally verifiable forms despite their broad category labels. Both out-of-library reports remained unverified. On the **previous four archived mini repairs**, agreement rose from **1/4 to 3/4**. The missing parcel negative and the delayed refund modal were verified. The report with a named speaker and listener still lacked proof. These are retrospective replays. [Candidate](../apps/api/app/Learning/RecognitionCoach.php) · [Edit verification](../apps/api/app/Learning/FormVerification.php) · [Transfer selection](../apps/api/app/Learning/TargetPractice.php)

A separate, unblinded inspection of the nine candidate transfers confirmed that the impossible-outcome exercise now requires a negative past modal, the counterfactual exercise keeps its condition, and the article exercise requires a singular noun phrase. The hindsight task still gives the learner a choice between advice and expectation. The duration exercise gives overlapping instructions. Setting-based personalization is limited, and explicitly naming a modal scaffolds production. An unprompted task on a different day is needed to assess independent choice.

**On the independent holdout, both local-only versions repaired 0/17 errors.** They made no false correction on the other ten turns. Both deferred on the two disputed transcripts and missed the two material meaning clarifications. No live model was run on this set. The author's labels assigned 15 errors to catalogue topic names and two to no topic. Actual card content is narrower for some names. For example, `preposition` teaches clock times, days and months, while the held-out construction concerned dependence. Reporting these as fully covered would overstate the library. This result argues against adding another handful of lexical exceptions.

## Independent form corroboration

As a separate exploratory check after candidate freeze and holdout opening, LanguageTool 6.8 ran locally with its stock US English rules, Java 21 and OS-level network denial. The Homebrew arm64 Golden Gate bottle had the published SHA-256 `b4dd787dcc302d74d8401ba84ba6215be50efa0036eeb0661a607973f7755fd9`. Its binaries and caches live in the private research directory. The optional research script requires no app installation or external grammar service. [Homebrew version and package digest](https://formulae.brew.sh/api/formula/languagetool.json) · [LanguageTool Java API](https://dev.languagetool.org/java-api.html)

For each coach-4 proposed edit, the checker examined the source and the full revised sentence independently. A corroborated edit had to equal one of the first five replacements for a source rule, and that rule had to clear on the revised sentence. This procedure rejected the estimates-to-copies change and the forced narrative-tense change. **Thirteen of the 18 proposed edits matched exactly.** All thirteen had already been judged faithful in the blinded review, including the two out-of-library repairs. Three other faithful edits lacked exact agreement. This is evidence for an offline review queue, with little evidence yet about its false-positive rate.

On the holdout the stock checker independently offered an accepted repair on **7/17** genuine errors as a top-five whole-sentence suggestion. No model corroboration was available for these new cases. It also suggested a repair on a disputed transcript. On the original study the US spelling dictionary flagged valid Canadian *practise*. Surface agreement cannot establish intended meaning, audience, dialect or the reliability of recognition. [Verifier script](../scripts/corroborate-teaching) · [Modal form reference](https://dictionary.cambridge.org/grammar/british-grammar/modality) · [Negative past forms](https://learnenglish.britishcouncil.org/free-resources/grammar/english-grammar-reference/past-simple)

From the repository root, use PHP 8.4 for the first three commands. The final optional command reads the already installed research checker on this Mac. All four run offline.

```sh
php scripts/audit-recognition.php holdout
php scripts/audit-recognition.php paired "$PRIVATE_PHASE6_STUDY"
php scripts/audit-recognition.php archive "$PHASE4_MINI_JSONL"
scripts/corroborate-teaching "$PRIVATE_PHASE6_STUDY" "$LANGUAGETOOL_LIBEXEC"
```

## Product decision

1. Use mini as a research recognizer. Separate edit verification from topic selection and preserve the exact source, proposed repair, verifier evidence and coverage state.
2. Prioritise a larger independently authored set for dialect, quotations, ambiguity, modality and multiple edits, with independent educator adjudication. Compare a constrained correction proposal plus the offline checker against English teachers’ judgments of accuracy and intended meaning. Keep corroborated edits pending semantic review until there is evidence that they preserve intended readings. Measure recall on fresh texts, including outside-card cases.
3. Keep the 15 cards for now. Test whether a learner actually uses the same polarity, viewpoint and construction on an unprompted delayed task. Recognition counts and exercise judgments cannot establish improvement.
4. The physical trial continues on the fixture with ungraded practice and separate per-skill evidence. Full Xcode, device signing, pairing and private HTTPS remain installation prerequisites. Any further provider-backed evaluation requires a new authorization. [Personal iPhone installation](PERSONAL_BETA.md) · [Trial](PERSONAL_TRIAL.md)
