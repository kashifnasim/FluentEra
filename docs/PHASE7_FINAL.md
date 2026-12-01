# Final synthetic evaluation and the personal trial

**Use the stable fixture for the physical trial.** On the fresh comparison, mini supplied four of five needed repairs. The hybrid supplied none. Neither system delivered an exercise that required independent use of the original distinction across the five repair situations. The next evidence should come from an adult English teacher and from actual device use. [Private iPhone checklist](PERSONAL_BETA.md) · [14-day journal](PERSONAL_TRIAL_JOURNAL.md)

## Four arms, twelve situations

There were five situations requiring grammar repairs, four acceptable sentences and three requiring clarification. Two errors involved several edits. The original task, audience and regional English were available to each arm. Eleven turns went to the pinned mini snapshot. The common front end kept the disputed transcript local. The mini, hybrid and grounded arms shared each recorded response. The local LanguageTool 6.8 arm used the declared variety. [Frozen design](HYBRID_BETA.md) · [Case-level results and usage](evaluation/phase7-final.csv)

| Outcome | GPT-5.4 mini with coach-4 | LanguageTool alone | Hybrid verifier | Hybrid with teaching |
|---|---|---|---|---|
| Complete, faithful repairs / 5 required | 4/5 | 2/5, plus one partial | 0/5 | 0/5 |
| Individual errors repaired / 8 | 6/8 | 3/8 | 0/8 | 0/8 |
| False corrections / 4 acceptable sentences | 0/4 | 0/4 | 0/4 | 0/4 |
| Appropriate clarifications / 3 | 3/3 | 1/3, from the shared transcript gate | 3/3 | 3/3 |
| Meaning in delivered edits | All 4 preserved the speaker’s facts and intent | Both complete suggestions and the partial edit preserved meaning | No edits to assess | No edits to assess |
| Accurate explanation of the main distinction / 5 repair situations | 4/5 | 1/5 complete, one partial, one incorrect description | No explanations delivered | No lessons retrieved |
| Sound independent production tasks / 5 repair situations | 0/5 under the stated rubric. One promising partial task | No tasks | No tasks | No tasks |

A complete repair had to resolve the whole utterance. The eight individual errors comprise one embedded-question repair, three parcel-report edits, one verb-complement edit, two bus-question edits and one past-negative edit. A valid alternative could receive credit without an exact reference match. None of the four arms corrected a sentence on any of the seven accept-or-clarify turns. Zero false corrections offers little assurance from such a small sample, especially for a verifier that withheld every grammar repair.

**Where feedback helped.** Mini restored “where we parked” inside a polite request. Its word-order explanation was accurate, although it left the move from *did … park* to *parked* implicit. It preserved both quantities in the parcel report and the earlier move in “I didn’t know the studio had moved.” All model-based arms asked which parcel to return and which Friday the scheduler meant. The raw language checker could not resolve those intentions. Its interview suggestion supplied *hearing* correctly, but its explanation called *to* a verb.

**Where teaching broke down.** The coworker-meeting prompt can be answered with the direct question “When does the meeting start?” The presentation prompt accepts a noun after *look forward to* and never requires an activity verb. The client prompt supplies *didn’t notice* in the instruction itself. The reports prompt comes closest to independent transfer by eliciting two past events and quantities, but a short count or a report about a single item avoids part of the original distinction. Mini also offered a further exercise on the two ambiguous written turns while the speaker’s clarification was still pending.

**One rejected response.** For the plural-buses question, mini proposed both necessary changes and also submitted *after ten* as a correction to the identical phrase *after ten*. The unchanged span failed the frozen contract. Its second explanation attributed *stop* to a plural main verb, where the relevant principle is the base form after *do*. The raw receipt was retained and billed. All three model-based arms count this turn as unusable. The four other repair candidates were withheld by the hybrid verifier. Consequently this sample gives no observations of the grounded teaching arm delivering a lesson. The library remains at 15 patterns.

## Spending and review

The twelve-case corpus froze at c337788 and the hybrid design at 5ae59a6. Dispatch used the verified revision 2e05190. Before sending, all eleven serialized request hashes matched the committed manifest, including the same 1,100-token output cap and standard service tier. An isolated PostgreSQL transaction reserved all eleven requests before the first network call. A rolled-back preflight demonstrated aggregate-cap and duplicate rejection. Each request body was journalled before dispatch. All eleven received one HTTP 200 receipt, ten passed local validation, and none were retried. [Frozen request reservations](evaluation/phase7-reservation.json)

| Measure | Observed |
|---|---|
| Approved aggregate ceiling / maximum reserved | US$0.09 / US$0.08689875 |
| Reported tokens | 6,595 input, 0 cached input, 2,061 output |
| Actual usage at verified standard rates | **US$0.01422075** = US$0.00494625 input + US$0.00927450 output |
| Per-request HTTP round trip | Median 2.343 s, nearest-rank p95 3.431 s, range 1.342–3.431 s |
| Local three-variety replay | 3.694 s for the batch including JVM startup |

All eleven charges were recomputed from provider usage and matched the private ledger. Each request hash, response ID and usage record was reconciled with its receipt. An itemised invoice was unavailable. New model inference for the other three arms cost zero. [Official model and pricing](https://developers.openai.com/api/docs/models/gpt-5.4-mini)

The reviewer saw 48 entries with arm labels shuffled within each case and recorded editorial judgments before opening the allocation key. Output style can identify a system. This was an AI desk review. An independent teacher can use the retained masked worksheet, record disagreements and preserve alternative valid answers. No learner participated in this evaluation. There are no observations of delayed recall, pronunciation change or language-learning gains. [Teacher instructions](TEACHER_REVIEW.md)

The private Lexar study folder is named `fluentera-phase7-final-11`. It retains the exact request bodies, receipts, metering, source validation failure, frozen replay bundle, masked worksheet, separate allocation key and editorial notes. The repository includes the synthetic case summary without provider identifiers.

## Physical beta and release decision

| Check | Evidence available | Still to verify on the owner’s iPhone |
|---|---|---|
| Sign-in and navigation | Simulator sign-in and signed-in practice passed. The Mac fixture API exercised verification and consent. | Sign in, move between Today, progress and privacy, relaunch and resume. |
| Consecutive offline recordings, replay and deletion | The final simulator completed a first take and started a second, then verified cold-launch cleanup after interruption. An earlier run missed the second tap. | Complete and replay two takes offline. Finish default review and check the local library. Repeat with an interrupted take. |
| Local transcription | On macOS 27.2.1, Apple SpeechAnalyzer reported an installed model. The network-denied process transcribed synthetic AAC and WAV samples with timestamps. Voice and noise renditions produced 10–11 recognised words for an 11-word reference. | Record the iPhone model, OS, language and asset status. Consent to on-device recording, explicitly install any needed language asset, turn off Wi-Fi in airplane mode and check the actual words. |
| Daily practice, feedback, retry and progress | The fixture HTTP journey passed the daily plan, retry, transfer, progress and fresh reassessment. The simulator reopened saved writing feedback. | Complete a day, retry an activity and inspect its saved history on the phone. |
| Account export and erasure | On a disposable fixture account the API verified populated export, speech erasure, account deletion and token revocation. | Use a separate disposable account to test the share sheet and erasure. Keep the real trial account and journal available through day 14. |

The retained simulator run used Xcode 26.6 and an iPhone 17 Pro simulator running iOS 26.5. It verified capture and file handling. The installed-model transcription evidence came from the separate Mac test. The fixture journey also imported those Apple-generated synthetic observations and verified segment persistence, export and erasure.

The private fixture API was restored on loopback. Mac App Store installation of full Xcode required local administrator authentication. Signing, trust, Developer Mode, private HTTPS connectivity and actual device behaviour remain open. Public release also retains the existing calibration, privacy and store sandbox gates. Personal shadow processing is off and would need its own explicit consent and spending approval. Triage the first reproducible device issue and review actual examples with a teacher before making further coaching changes. [Simulator evidence](https://github.com/kashifnasim/FluentEra/actions/runs/46566029034) · [Release gates](RELEASE.md)
