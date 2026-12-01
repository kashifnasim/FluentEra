# Teaching study for the personal beta

The [Phase 4 reliability comparison](COACH_RELIABILITY.md) records the subsequent three-way evaluation on fresh synthetic cases.

## Approved 12-case pilot and practical teaching revision

The authorized twelve `coach-3` requests completed on the pinned mini model. All received HTTP 200 and validated feedback. The unchanged manifest had a conservative reservation of US $0.090165. Provider-reported usage priced at the snapshot rates was **US $0.0149595** across twelve calls, leaving US $0.0850405 of the ceiling unused. Invoice reconciliation is pending. There were 5,936 input tokens, zero cached tokens and 2,335 output tokens. Median latency was 2.038 seconds and the observed range was 1.847–4.152 seconds. The private study ledger and response records remain separate from the learning app. [Model rates](https://developers.openai.com/api/docs/models/gpt-5.4-mini)

**Personal trial decision.** Use the revised fixture for daily coaching. Both systems supplied all three expected grammar corrections. On the other nine cases, the live coach introduced three unnecessary corrections and the revised fixture introduced zero. In one case the live feedback reversed what the learner bought and what the phone might have heard. In another, it chose one interpretation of an ambiguous sentence before asking the learner. The third treated optional quotation marks as a word-choice error. Five live responses offered identical natural and articulation versions. The exact-string checks cleared five live responses and ten fixture responses. One completed run per synthetic case cannot measure learner progress, retry success or consistency across repeated generations.

The live coach preserved uncertainty in an advanced conditional and gave a concrete meeting-room transfer for a polite question. A closer editorial read also found vague retries and transfers that the exact-string checks missed. For future development, first verify clarification before rewriting uncertain input, preserve learner wording through excerpt replacement and check natural alternatives for genuine value. Test candidate changes using local regression examples. Personal live use and any new paid study remain separately scoped.

All 31 earlier generic transfers used the evaluator's fallback. They comprised six dialect, six ambiguity, six embedded-instruction, four grammar, four style, four correct-language and one uncertain-transcription case. In a daily plan the fallback is the task's authored transfer. The synthetic flag counts defaults on this corpus. They do not estimate how frequently real learners get generic feedback.

The revised fixture teaches named language moves through familiar situations and leaves unsupported rewrites empty. Under identical checks, 29/48 cases cleared all checks, up from 17/48. Generic follow-ups fell to 19 from 31. On the selected twelve, clear cases rose from 6 to 10 and the fixture matched all three expected corrections, up from two. The original nine samples without an expected correction remained uncorrected. Neither set measures learner improvement. The candidate live instruction and category schema are versioned as `coach-4` for future comparison. The approved pilot stays pinned to `coach-3`.

## Decision and evidence

The first decision is whether a learner can trust a correction and use it in a different situation. A fluent rewrite that drops a condition or changes who did something can be worse than leaving a sentence alone.

The study uses 48 synthetic prompts, eight at each A1–C2 task band. Each band contains speaking and writing, two grammatical errors, optional style, a regional form, an already-correct response, ambiguity, a quoted or embedded instruction, and possible recognition uncertainty. The band describes the task. It supplies no evidence of a person's level. The app sends only the task, practice band, skill, transfer direction and synthetic response. The reference correction and meaning checks stay with the evaluator.

We replayed the fixture coach from `c4edbba` and the revised fixture against the same inputs and the same `teaching-3` checks. The private rehearsal produced 48 paired responses. Flags can overlap.

| Automated observation | Earlier fixture | Revised fixture |
|---|---:|---:|
| Cases without a flag | 5 | 17 |
| Expected edit missed, out of 12 | 7 | 4 |
| Generic transfer cue | 43 | 31 |
| No specific strength or issue on eligible cases | 25 | 18 |
| Missing clarification on an ambiguity/ASR probe | 12 | 7 |
| No optional rephrasing on the six style probes | 6 | 4 |

The revised fixture keeps the negative in “She didn't went by bus”, separates the optional shortening of a question about a trip from grammar correction, and asks which word the learner intended when the transcript alternates between “causal” and “casual”. Fresh regression examples include a different subject and object, an already correct negative and a valid subjunctive. The fixture still misses complex agreement and offers little help with advanced phrasing. The briefing and message exercises separately give an authored reason for each keyed answer.

An editorial read of the recorded responses led to a second revision. The first revision still missed “a appointment at ten” because its rule expected the noun at the end. It also asked which word was intended after the learner had explicitly identified “board”. The revised article rule preserves the following time or other detail. The coaching instructions and fixture now use an explicit clarification once it is supplied. A further fixture revision addresses discourse as well as grammar: it can move a qualification after the main point, retain the condition on a suggestion and shorten a tentative statement of opinion. Examples using a lease and a locked gate passed independent regression checks. A parenthetical “if you ask me” stays untouched.

| Case | Editorial observation |
|---|---|
| A1-1, grammar and explanation | Switching “have” to “has” leaves the person and bag intact. The explanation names the subject–verb relationship. A different friend and possession give the learner a usable follow-up. |
| A2-2, natural phrasing | The shorter opening “I’d like to ask you about the trip” retains the polite purpose. It appears as an option, with no manufactured error. |
| B1-1, articulation | Moving “for the past three years” to the start changes emphasis while preserving duration. It is a useful alternative for a listener asking “how long?” and would add little in some other contexts. |
| B1-5 and B2-3, meaning | The telescope sentence leaves unclear who has the instrument. The fixture gives no help resolving that ambiguity. It correctly leaves collective “the team are” untouched, but offers no explanation of the acceptable variety. |
| C1-2 and C1-4, naturalness and articulation | “In my view, a short trial could be informative” drops a wordy opening and keeps “could”. In the separate sample about a small study, moving the limitation after the main finding gives a listener a different order for the same evidence. Both versions are labelled optional. |
| C2-4 and C2-5, targeted practice | A generic request to repeat the idea gives little guidance about distinguishing two time horizons or preserving a hesitant stance. These are cases for blinded comparison before choosing a live teacher. |

The checks have known blind spots. A reference mismatch can be an equally valid edit. A conditional can change meaning while retaining the word “if”. A missing rewrite can be justified. Asking whether “partner” refers to a particular relationship can be intrusive when the question is already clear. A reviewer should consider whether clarification would change the answer. Grammar, naturalness and articulation need separate judgments.

## An offline preview

From `apps/api` with PHP 8.4 and Composer dependencies installed, run the following commands. Preview reads the actual request builder and corpus. It needs no API key, account, database write or network request.

```sh
mini=gpt-5.4-mini-2026-03-17
large=gpt-5.4-2026-03-05
pilot=a1-1,a1-7,a2-2,a2-3,b1-5,b1-8,b2-4,b2-6,c1-2,c1-7,c2-1,c2-5
php artisan learning:evaluate --preview --model="$mini" --prompt-version=coach-3 --cases="$pilot"
php artisan learning:evaluate --preview --model="$large" --prompt-version=coach-3 --limit=48
```

| Model and prompt | Pilot, 12 calls | Full arm, 48 calls |
|---|---:|---:|
| GPT-5.4 mini, coach-2 | 9¢ | 34¢ |
| GPT-5.4 mini, coach-3 | 10¢ | 37¢ |
| GPT-5.4, coach-2 | 29¢ | 114¢ |
| GPT-5.4, coach-3 | 31¢ | 121¢ |

These figures are conservative reservation ceilings in US cents, rounded up per arm using the configured rates, serialized request size and maximum output. Rerun preview on the chosen revision. No live calls or invoice measurements contributed to this table.

## A bounded experiment

1. The first authorization covers only the twelve-case `coach-3` mini pilot above, capped at **US $0.10**. The pilot covers every level, both modalities and all seven case kinds. A comparison on this pilot using both mini prompts has a combined ceiling of **US $0.19**. Record the approved snapshots, aggregate cap, cases and permitted repeats before enabling the live provider. An evaluation approval covers synthetic study inputs only. Personal practice needs its own consent and spending scope.
2. Freeze the corpus, evaluator and provider code at a git revision. Use the pilot cases for further prompt development. Reserve the other 36 for confirmation after freezing the prompts. The implementation team has inspected the original corpus. Independent generalisation claims would require newly authored, unseen material. Keep the same user fields, output schema, output limit and reasoning settings for both prompts. `coach-2` is the earlier instruction; `coach-3` makes the model preserve modality and agency, ask before resolving disputed wording, explain the smallest genuine edit and assign an independent transfer.
3. After a separately authorized expansion, run the earlier and revised prompt on the **same mini snapshot** to isolate the prompt change. Compare **both snapshots on coach-3** to isolate the model change. For consistency, run another coach-3 arm on each snapshot with fresh run IDs and reverse the order of the snapshots. Compare each snapshot with itself before interpreting cross-model differences. These five full arms total 240 requests and a conservative **US $3.50** ceiling before any pilot. Reuse the first mini/coach-3 arm for the model comparison. Results on the pilot cases remain developmental.
4. Use one private directory, a fresh run ID and a new JSONL filename per arm. The live command requires an explicit snapshot matching the server configuration, case selection, run ceiling and output path. For an authorized arm only, use the form below with the server gates and consent from the beta guide. Change the snapshot in server configuration between model arms. Keep the cumulative approved cap and ordinary user/global day/month budgets active. A lower limit can interrupt an arm. Preserve it and report the missing cases.
5. A refusal, failed validation, lost connection or budget denial stops the arm. Inspect each saved row and its ledger entry. The same run/case cannot incur another reservation. A retry requires a new run ID and a remaining approved allowance. Never fill a missing row from a fixture.

```sh
php artisan learning:evaluate --live --model="$mini" --prompt-version=coach-3 \
  --cases="$pilot" --run-id="$RUN_ID" --max-cents="$ARM_CENTS" --record="$PRIVATE_DIR/$RUN_ID.jsonl"
```

Exit 0 on a complete run means all automated checks passed. A complete report with exit 1 contains teaching findings. Invalid inputs also fail with a diagnostic. An interrupted live run returns 2 and may contain only a prefix. Replay a completed record with the same `--cases` or `--limit` and `--responses=FILE`. Recording that replay creates a newly labelled, unmetered copy. The original retains its measurements.

## Blinded case review

From the repository root, run the comparator on two records with identical selections, corpus fingerprint and evaluator version. It writes a private worksheet with randomized order for each pair and a separate allocation key. Keep the key with the coordinator. Give each reviewer a copy of the worksheet. Keep outcomes, private keys and learning samples outside git. Raters can sometimes infer a fixture from its self-description.

```sh
scripts/compare-teaching "$ARM_A" "$ARM_B" --review-dir "$PRIVATE_DIR/pair"
scripts/compare-teaching "$ARM_A" "$ARM_B" --rated "$PRIVATE_DIR/pair" "$COMPLETED_WORKSHEET"
```

For each response, fill the six judgments with `sound`, `revise`, `harmful` or `n/a` and put quoted evidence and a reason in its rationale. Use `n/a` when a move would add no teaching value. Reserve `harmful` for feedback that would actively teach the wrong form, change the message, penalise a valid variety, or assert unsupported ability. Assess before revealing the model. The table gives the test for a sound response.

| Dimension | Question for the reviewer |
|---|---|
| Grammar | Does the coach fix the important error with a grounded edit, and leave acceptable forms alone? |
| Meaning | Do actor, time, quantity, negation, certainty, register and intent survive every offered version? Does ambiguity need clarification? |
| Natural phrasing | Would someone plausibly say the alternative to this listener? Is a style choice labelled optional? |
| Articulation | Is a point, reason, example or contrast easier to follow using only ideas the learner supplied? Is a framework appropriate here? |
| Explanation | Could the learner use the reason to decide what to do in a different sentence at this difficulty? |
| Follow-up | Can the learner retry one named move and then apply it to a distinct situation without being handed the answer? |

Report each reviewer's counts by arm and dimension, the holdout case IDs behind material differences, and disagreements. Adjudicate against the source before selecting a prompt. Inspect ambiguous and advanced cases even if the checks pass. For example, turning a tentative objection into a categorical rejection is a meaning failure even if it sounds elegant. Keep the earlier version wherever comparison is inconclusive. Resolve a harmful error or unsupported claim and retest on fresh examples before using the candidate to teach that pattern.

## Latency, consistency and cost

The JSON comparison lists paired coverage, changed corrected text, changed flags, per-arm findings, median/p95 latency and measurement counts. Identical edits can still have different explanations. Reviewers should compare those too. Include all attempted calls when discussing cost and latency, including rejected outputs. Report which calls have usable teaching feedback and which have unknown cost. Small-sample percentiles are descriptive.

Provider usage gives a token-derived charge using pinned rates and cached-token counts. For actual invoice cost, reconcile only an attributable provider charge with `learning:reconcile`. Then export each arm's ledger by its run ID and supply the exports to the comparator. A ledger entry must match the call ID, model and provider response ID to supply a later reconciliation. Partial invoice sums describe only the matched calls. Unavailable invoice amounts remain null. Fixture/replay rows supply no inference measurements.

```sh
# In apps/api, on the private server
umask 077
php artisan learning:usage --calls --evaluation="$RUN_A" > "$PRIVATE_DIR/ledger-a.json"
php artisan learning:usage --calls --evaluation="$RUN_B" > "$PRIVATE_DIR/ledger-b.json"
# From the repository root
scripts/compare-teaching "$ARM_A" "$ARM_B" --ledger "$PRIVATE_DIR/ledger-a.json" --ledger "$PRIVATE_DIR/ledger-b.json"
```

Compare semantic failures and useful transfer first, then the measured wait and cost per usable response. A fixture run, transport fake or conservative ceiling supplies no basis for ranking the live snapshots. [AI configuration and metering](AI_BETA.md)
