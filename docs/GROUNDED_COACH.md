# Phase 5 · Knowledge-grounded English coaching

**Keep the personal trial on the fixture.** The offline prototype can explain a supported correction using a named source and can teach a topic the learner requests. Its largest limitation is recognizing valid opportunities to teach. On 30 fresh synthetic turns it repaired nine of sixteen in-library errors and abstained on both errors outside the library. There were no Phase 5 provider requests.

## One turn through the coach

Suppose a learner writes *They has been quiet since the vote.* The local evidence identifies the mismatch between *they* and *has been*. Only that helper changes. The resulting sentence keeps the same people, state and starting event. The coach retrieves the **perfect_been** card, explains how the viewpoint selects *have been* or *had been*, demonstrates a repair, and asks the learner to rebuild their own sentence. For a workplace transfer it asks the learner to describe two colleagues’ shift from now and then from a past handover. At a later session the learner can apply the distinction to another wait. A teacher can inspect the card, references and exercise independently of the detection decision. [Teaching edition](../apps/api/resources/curriculum/patterns-1.json)

| Stage | Research implementation |
|---|---|
| Understand | Reuse the fixture’s evidence and coach-4 reading protections. Two additional checks cover modal plus *have* and pronoun agreement before *been*. Keep the source excerpt and full repaired sentence. Quoted or multi-sentence input abstains from correction. |
| Identify | An optional GPT-5.4 mini selector receives task context, the response and a small index of titles. Its output is a decision, an allowlisted ID and an exact source cue. Research supports offline selector replay. The no-model path uses local evidence alone. |
| Decide | A proposed repair needs agreement between the local evidence and the proposed pattern. The cue must occur exactly once and change in the local repair. The model supplies no replacement text. A disputed recording defers practice. A material ambiguity can trigger a single question. The same wording can pass during casual conversation. |
| Explain and demonstrate | Retrieve the matching edition and show its practical logic, grammatical rule and original example pair. The example belongs to the lesson. The repair belongs to the learner. An explicit lesson request can retrieve a card without declaring a mistake. |
| Retry and transfer | Keep the initial idea in the retry. Choose the card’s everyday or work situation from the context. The research CLI exposes both templates. A replayed selector can nominate the topic for an explicit study request. |
| Revisit | Every card has a delayed open prompt. Cards with existing keyed review exercises also preview an actual exercise from the shared review bank. The experiment creates no review evidence. In the device path, the existing worker records eligible initial issues, deduplicates task sources and schedules the existing 1/3/7/14-day intervals. |

An explicit missing topic or an unsupported model decision returns `outside_library`. With insufficient local evidence, `abstain` means the prototype has no supported correction. It is silent about the learner’s proficiency. Optional style and articulation decisions also pass through without an invented rewrite. This conservative prototype therefore misses useful conversational feedback. Card difficulty describes teaching complexity only. The independent assessment path still requires neighbouring task evidence for each skill and labels an estimate uncalibrated. [Coach](../apps/api/app/Learning/GroundedCoach.php) · [Review memory](../apps/api/app/Learning/Review.php) · [Assessment](../apps/api/app/Learning/Diagnostic.php)

## Teaching edition and sourcing

The 15 stable IDs reuse the ten fixture categories and the existing time-preposition review ID. New IDs cover perfect *been*, borrowing/lending, amounts of advice and comparisons. The broad historical `word_choice` category includes unrelated vocabulary, so deriving a loan lesson from that category alone would be unjustified.

Each card records a practical explanation, rule, common mistake, example pair, alternative expression, exception, clarification condition, difficulty, two transfer settings, delayed practice and primary references. A null regional note means this edition records no special variant for that card. A null `lesson_id` is valid. A future external catalogue could resolve an opaque lesson ID independently. The research and mobile paths need no external content service.

| Patterns | What the source check covered |
|---|---|
| Reporting speech and embedded questions | Recipient after *tell*, a *to*-phrase after *say*, fixed expressions, and statement order inside reported questions. [Say or tell](https://dictionary.cambridge.org/grammar/british-grammar/say-or-tell) · [Indirect speech](https://dictionary.cambridge.org/grammar/british-grammar/reported-speech-indirect-speech) |
| Past modals and perfect *been* | Imagined results, past possibilities and hindsight or expectation. *Has/have been* looks back from now, *had been* from a past viewpoint. The complement can describe a state as well as an activity. [Hypotheses](https://learnenglish.britishcouncil.org/free-resources/grammar/english-grammar-reference/wishes-hypotheses) · [Could](https://dictionary.cambridge.org/grammar/british-grammar/could) · [Should](https://dictionary.cambridge.org/grammar/british-grammar/should) · [Present perfect](https://learnenglish.britishcouncil.org/free-resources/grammar/english-grammar-reference/present-perfect) · [Past perfect](https://learnenglish.britishcouncil.org/free-resources/grammar/english-grammar-reference/past-perfect) |
| Duration, past negative and completed past events | Duration versus start, *did* plus base form and the narrative-present exception. [For or since](https://dictionary.cambridge.org/grammar/british-grammar/for-or-since) · [Past simple](https://learnenglish.britishcouncil.org/free-resources/grammar/english-grammar-reference/past-simple) · [Narrative present](https://dictionary.cambridge.org/uk/grammar/british-grammar/present-verb-forms-referring-to-the-past) |
| Agreement and articles | Agreement with the subject, group-noun flexibility and choice of article by the first sound. [Agreement](https://dictionary.cambridge.org/grammar/british-grammar/subject-verb-agreement) · [Indefinite article](https://learnenglish.britishcouncil.org/free-resources/grammar/english-grammar-reference/indefinite-article) · [Regional pronunciation of herb](https://dictionary.cambridge.org/pronunciation/english/herb) |
| Decisions, anticipation and time prepositions | Conventional verb–noun combinations, nominal or *-ing* complements, clock times and days. Accept *take a decision* and regional weekend expressions. [Decision](https://dictionary.cambridge.org/dictionary/english/decision) · [British Council collocations, p. 76](https://www.teachingenglish.org.uk/sites/teacheng/files/pub_F044%20ELT-32%20Dictionaries%2C%20Lexicography%20and%20Language%20Learning_v3.pdf#page=76) · [Look forward to](https://dictionary.cambridge.org/grammar/british-grammar/look-forward-to) · [Time prepositions](https://dictionary.cambridge.org/grammar/british-grammar/at-on-in-time) |
| Loans, advice and comparing choices | Direction of temporary possession, counting pieces of advice and avoiding a double comparative in standard edited English. [Borrow or lend](https://dictionary.cambridge.org/grammar/british-grammar/borrow-or-lend) · [Countability](https://dictionary.cambridge.org/uk/grammar/british-grammar/countable-uncountable) · [Comparatives](https://dictionary.cambridge.org/grammar/british-grammar/comparison-adjectives-bigger-biggest-more-interesting) |

All lesson wording and exercises are original. The references support usage. They do not establish that an exercise produces learning. To extend the library, keep the ID stable for the same meaning, publish a new edition, review exceptions and regional usage, and add a fresh paraphrase and an acceptable near-neighbour. Cards may ship for on-demand study before there is adequate evidence for automatic correction.

## Reproduce offline

Run from `apps/api` with PHP 8.4. Use synthetic text at the command line.

```sh
php artisan learning:grounding --text='They has been waiting since noon.' --setting=work
php artisan learning:grounding --text='Teach me about borrowing equipment.' --study-request --proposal='{"decision":"correct","pattern":"borrow_lend","cue":null}'
php artisan learning:grounding
php artisan learning:grounding --rows
php artisan learning:grounding --preview
php artisan learning:grounding-replay /path/to/private/phase-4/mini.jsonl
```

## What the comparison measured

The fresh set contains 30 turns and 29 distinct response strings. One ambiguity deliberately uses identical wording with two conversational goals. Tests exclude verbatim reuse of earlier study inputs and card example pairs. The corpus and prototype were written by the same author. Spelling checks, expected repairs and the results below are regression evidence. New independently authored texts are needed for a generalization claim. [Corpus and editorial anchors](../apps/api/resources/evaluation/grounding-1.json)

| Fresh-set measure | Fixture with coach-4 reading guard | Local grounded coach |
|---|---:|---:|
| Correct pattern on the sixteen in-library error turns | 5 | 9 |
| Necessary edits matching reference, including two outside the library | 5/18 | 9/18 |
| False edits on turns requiring no correction | 0/12 | 0/12 |
| Asked when clarification mattered | 1/2 | 2/2 |
| Interrupted another turn with a question | 1 | 0 |
| Supplied a correction on either out-of-library error | 0/2 | 0/2 |

The first column runs the stable fixture followed by the actual coach-4 reading guard. Neither column measures fresh GPT inference. The fixture accepts a transcript and a transfer prompt. The grounded arm can also read the task’s precision requirement and the learner’s disputed-transcript flag, which matters for interpreting the clarification counts. On the fresh set, the locally accepted edits retained the stated uncertainty, conditions, dates and participants in all nine repairs inspected. Both systems missed the longer *say/tell* paraphrase. The grounded coach missed *eleven months*, the embedded shuttle question and several other variants despite having appropriate cards. It abstained on both unsupported errors and explicitly identified the unavailable requested lesson. Determining that a particular uncaught error is outside the library still requires a selector or an explicit requested ID.

**Teaching quality on the nine delivered lessons.** The author inspected the visible rule, example, retry and transfer for each. Every repair had a source-linked explanation and a specific retry instruction. The *been* example explained both agreement and viewpoint. The negated *could have* case retained the negation in the repair, but the picnic exercise invited an available option and a regret. It did not test an impossible outcome. The workplace article exercise could be answered with a plural noun or without an indefinite article. Transfers exist in all nine cases. Their mere presence overstates how often they require the learner to make the intended choice. Actual learner retries and delayed transfer were not observed.

**Actual archived model comparison.** The Phase 4 archive contains sixteen metered coach-4 mini answers, including four sound repairs. Replaying its actual error category and cue through the grounded gate accepted one of the four. The model grouped two errors under the broader “verb pattern” category, and the local detector did not cover every remaining form. The archive retains the projected feedback, so its original non-error decisions cannot be reconstructed. This replay tests interoperability and exposes a recall regression. It is separate from the fresh set. A deliberately injected *may → will* edit also passes the original schema and span checks but is withheld by the grounded gate. This last result tests a validator and says nothing about how often a model would make that edit. [Prior model results](COACH_RELIABILITY.md)

## Independent editorial review

A reviewer experienced in teaching adult English should receive the task, audience, source sentence and visible responses with provider labels and source metadata hidden. Randomise answer positions independently by case and retain the allocation key separately. First have the reviewer write acceptable readings and any necessary edit. Then show the responses. Accept a valid alternative, including one absent from the answer key. Record **sound**, **revise**, **harmful** or **inapplicable** for each dimension, with the words that support that judgment. Obtain a second reading for any disagreement about dialect, harm or meaning. Independent ratings are pending.

| Decision | Reviewer question |
|---|---|
| Identification and edit | Does the retrieved card explain the actual issue? Was an edit required, sufficient and idiomatic? Count missed errors and unwarranted edits separately. |
| Meaning and clarification | Check agent, audience, tense, certainty, condition, quantity and negation. Would a different reading change this task? Does one question resolve it without choosing for the learner? |
| Explanation and demonstration | Does the example illustrate the same distinction? Would the principle wrongly rule out a regional variant, a different sense or an exception? |
| Retry | Can the learner repair their original message without copying? Record whether a fresh attempt actually demonstrates the point if learner evidence is available. |
| Transfer and revisit | Does the new situation require the original language choice, including polarity or viewpoint, without revealing the answer? Use a new delayed situation to check independent use. |
| Unsupported material | Can a learner tell the difference between a verified lesson, an unanswered question and an inference? Does abstention avoid unsupported praise or a recurring-error record? |

## Cost, latency and next decision

The proposed paired study uses `gpt-5.4-mini-2026-03-17` once per arm on each of the 30 turns. Both arms receive the same learner text and task details. Only the grounded arm receives the library index. Neither receives the answer key. The existing reservation formula prices serialized bytes plus 512 as a conservative input-token allowance and reserves the full output cap. The proposed cases hash to `aff685f630013775d78d6d4f0c8f30941f04633a292dd1bab11afa62d3f28149`.

| Proposed arm | Requests | Max output tokens per call | Reservation in USD |
|---|---:|---:|---:|
| Coach-4 mini | 30 | 1,100 | 0.23449275 |
| Mini selector plus local lessons | 30 | 128 | 0.08023275 |
| **Aggregate** | **60** | | **0.31472550** |

The requested aggregate ceiling is **US$0.32**. Phase 5 spend so far is **US$0.00**. As an illustrative usage estimate, repeating the previous mini arm’s average would cost about $0.0323 for 30 coach-4 calls. At 400–750 input and 25–65 output tokens, 30 selector calls would cost about $0.0124–$0.0257 at uncached rates. Selector token counts are assumptions. Recheck official rates and recompute exact request reservations before execution. Use one durable study budget, reserve before each transmission, retain uncertain attempts, and do not automatically resend them. The prototype command has no live transport. Connecting the research runner to the existing meter and obtaining new authorization precede any transmission. [Mini model and pricing](https://developers.openai.com/api/docs/models/gpt-5.4-mini)

Each arm requires one remote round trip. The previous mini study had median 1.655 s and p95 2.549 s. Allow roughly 1–4 s per call for planning. No new network latency was measured. Local processing alone on this Mac, across the 30 turns in one warm PHP process including the first card load, had median 0.005 ms and nearest-rank p95 0.486 ms. It excludes app startup, networking and queueing.

1. Have an independent editor check missed in-library errors and weak transfers. Freeze a second, independently authored holdout before changing detection or practice.
2. With explicit approval, connect the two research arms to the shared durable meter and run the 60-call comparison. Blind the outputs, report denominator and coverage for each dimension, and retain rejected replies and costs. Prioritise preserving meaning and avoiding false corrections alongside recall.
3. Consider a private experiment only after the fresh comparison and independent review. Keep the physical iPhone trial focused on launch, recording, retry, transfer, deletion and understandable feedback. Check learning separately with new, independently judged work. [Installation](PERSONAL_BETA.md) · [14-day trial](PERSONAL_TRIAL.md)
