# Personal beta AI

## Provider decision · November 30, 2026

The proposed first trial uses the pinned GPT-5.4 mini snapshot through OpenAI's Responses API. The deciding factors were strict structured text output, availability of a non-reasoning setting for short interactions, and cost for daily use. The models below have no measured FluentEra teaching-quality or latency comparison yet. Model positioning and published standard US-dollar prices informed this selection.

| Candidate | Input / cached input / output per million tokens | Teaching and latency hypothesis |
|---|---|---|
| GPT-5.4 mini, 2026-03-17 | $0.75 / $0.075 / $4.50 | Candidate for interactive feedback and daily generation. Its short responses and disabled reasoning should favor latency. [Model specification](https://developers.openai.com/api/docs/models/gpt-5.4-mini) |
| GPT-5.4, 2026-03-05 | $2.50 / $0.25 / $15 | Available comparison for nuanced register, ambiguity and C1–C2 evidence. Check whether any human-rated gain justifies the higher cost. [Model specification](https://developers.openai.com/api/docs/models/gpt-5.4) |
| GPT-6.2 Sol | $2 / $0.10 / $10, with additional cache-write pricing | Future comparison. It requires reasoning and has different cache pricing. The current adapter supports the two pinned 5.4 snapshots. [Model specification](https://developers.openai.com/api/docs/models/gpt-6.2-sol) |

All three advertise structured outputs. The adapter uses a fixed HTTPS endpoint, a separate instruction field, strict per-operation JSON schemas, a capped response, no tools and no automatic HTTP retries. It validates the returned model, evidence excerpts, correction boundaries and comprehension keys locally. Production and unverified accounts cannot enable the private beta provider. The server keeps the provider secret. [Responses quickstart](https://developers.openai.com/api/docs/quickstart) · [Structured outputs](https://developers.openai.com/api/docs/guides/structured-outputs)

The provider receives learning text, goal, level or task descriptor and relevant patterns. Speaking coaching may include descriptive timing. Daily generation receives topic preferences and category names. Audio, account IDs, email, raw recordings and credentials are excluded from the learning payload. Requests set `store=false`. OpenAI's default API policy excludes training absent opt-in, and default abuse-monitoring logs may retain content for up to 30 days. Special retention arrangements depend on account eligibility. Local erasure cannot recall a completed external transmission. [API data controls](https://developers.openai.com/api/docs/guides/your-data)

## Runtime configuration

Keep `LEARNING_PROVIDER=fixture`, `AI_LIVE_APPROVED=false` and `AI_APPROVED_TOTAL_CENTS=0` while testing without spend. The automated tests fake the HTTP transport. They do not need an API key. After explicit approval of the provider, model and total budget, configure the verified owner and private network as described in [Personal iPhone installation](PERSONAL_BETA.md). On the server only, select `LEARNING_PROVIDER=openai`, the approved `AI_MODEL`, the server project key, the approve switch and cap in integer US cents. Use PostgreSQL, the database queue, and `APP_DEBUG=false`. Migrate, reload configuration and restart workers before switching providers. The owner must separately opt into external processing in learning preferences. Existing fixture consent does not authorize sending data externally.

The independent PostgreSQL metering transaction reserves a conservative bound using request bytes plus a framing allowance, configured token prices and maximum output tokens. It serializes competing reservations across processes. Per-user and global day/month caps apply in UTC in addition to the cumulative approved cap. The normal enqueue reservation, entitlement limits and explicit retry limit also apply. Uncertain calls retain their maximum against the cap after disconnects and crashes. Keep the provider project scoping and provider-side spend alerts in place. The metering database contains counters and keyed operation identifiers.

Run `php artisan learning:usage --operations` to see purpose, model, state, request count, input/cached/output tokens, latency, maximum reserved estimate, cost computed from returned usage and reconciled invoice cost. Currency fields ending in `nusd` use billionths of one US dollar. Unknown cost remains null. When an invoice or billing export identifies a call's actual charge, a server operator can run `php artisan learning:reconcile CALL_ID NANODOLLARS` once for that call. Do not attribute aggregate discounts to individual calls without billing evidence.

## Subscription scenario

This is a planning scenario with zero measured live usage. At 180 coach calls/month (1,200 input and 400 output tokens each), 30 daily plans (900/1,200) and eight productive assessments (500/150), standard uncached mini inference would cost **$0.68/month**. The flagship comparison is **$2.26/month**. At 700 mini coach calls plus the same plans and assessments, the estimate rises to **$2.08/month**, above the default $2 per-user monthly budget. Model retries, longer responses and provider pricing changes can alter these figures.

At a hypothetical $9.99 subscription and illustrative 15% store fee, about $7.81 remains after normal mini inference; with a 30% fee, about $6.32 remains. This excludes infrastructure, taxes, support, refunds, acquisition and regional costs. A paid pilot must measure tokens, duration, latency and actual charges before setting a commercial allowance.

## Teaching and assessment validation

The 48 original synthetic cases in `apps/api/resources/evaluation/teaching.json` cover eight examples per A1–C2 task band. The bands describe the exercises. The corpus includes genuine errors, optional style, dialect, correct language, ambiguity, quoted instructions and speech-recognition uncertainty. Expected edits and meaning anchors are authored proxies. They can reject a legitimate alternative, and a matching anchor cannot establish semantic equivalence.

Run `php artisan learning:evaluate` for the deterministic baseline. A nonzero exit identifies cases with findings. To evaluate saved synthetic model outputs, use `php artisan learning:evaluate --responses=/private/path/responses.jsonl`; each row contains a case ID and a full feedback object. For an approved trial select an explicit sample size and run identity, for example `php artisan learning:evaluate --live --limit=2 --run-id=approved-pilot-01`. The same account, consent and budget gates apply. Use a balanced full run only within the approved cap.

On this corpus the fixture baseline met every automated check on **5/48** examples. Many cases received generic practice or no specific teaching, and seven of the twelve expected grammatical edits were missed. This baseline describes deterministic coverage. The mocked OpenAI tests verify transport, output controls and persistence. Live model accuracy, consistency, latency and teaching usefulness remain unmeasured.

For the human comparison, blind the model identity, repeat the same synthetic inputs, and have qualified raters independently record each unsupported edit, changed fact, missed important error, dialect penalty and unsupported speech claim. Check the clarity of explanations, level suitability, specificity of repetition, novelty of transfer and consistency between runs. Resolve disagreements against the source text. Separately review the held-out assessment items for ambiguity, accessibility, descriptor alignment and model–assessor agreement. Proficiency estimates remain provisional.
