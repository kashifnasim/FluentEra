// Synthetic HTTP journey for the dedicated loopback development stack.
import assert from "node:assert/strict";
import { randomUUID } from "node:crypto";
import { readFile } from "node:fs/promises";
import { setTimeout as delay } from "node:timers/promises";

const origin =
  "http://127.0.0.1:" + Number(process.env.JOURNEY_API_PORT || 8187);
const inbox =
  "http://127.0.0.1:" +
  Number(process.env.INBOX_HTTP_PORT || 58087) +
  "/api/v1";
const email = randomUUID() + "@example.test",
  password = randomUUID();
const bank = JSON.parse(
  await readFile(
    new URL("../apps/api/resources/curriculum/reception.json", import.meta.url),
  ),
);
const writing = JSON.parse(
  await readFile(
    new URL(
      "../apps/api/resources/curriculum/production.json",
      import.meta.url,
    ),
  ),
);
let token,
  message,
  deleted = false;
async function request(url, method = "GET", body, expected = 200) {
  const form = body instanceof FormData;
  const r = await fetch(url, {
    method,
    headers: {
      Accept: "application/json",
      ...(!form && body ? { "Content-Type": "application/json" } : {}),
      ...(token && url.startsWith(origin + "/api/")
        ? { Authorization: "Bearer " + token }
        : {}),
    },
    body: body === undefined ? undefined : form ? body : JSON.stringify(body),
    signal: AbortSignal.timeout(15000),
  });
  assert.equal(
    r.status,
    expected,
    method + " " + new URL(url).pathname + " returned " + r.status,
  );
  return r;
}
async function api(route, method, body, status) {
  const r = await request(origin + "/api/v1" + route, method, body, status);
  return r.status === 204 ? null : r.json();
}
function speechFixture(transcript) {
  const words = transcript.trim().split(/\s+/).length;
  return {
    version: "local-speech-1",
    engine: "apple-analyzer",
    transcript,
    segments: [{ text: transcript, start: 0, end: 4 }],
    duration: 5,
    speakingSeconds: 4,
    wordCount: words,
    wpm: words * 12,
    pauseDurations: [],
    longestPause: 0,
    fillers: {},
    repetitions: {},
  };
}
async function coach(task, plan, phase, answer, parent_id, speech) {
  const v = {
    request_id: randomUUID(),
    task: task.id,
    plan_id: plan,
    phase,
    answer,
    parent_id,
    speech,
  };
  let a = await api("/attempts", "POST", v);
  assert.equal((await api("/attempts", "POST", v)).id, a.id);
  for (let i = 0; a.state === "queued" && i < 40; i++) {
    await delay(250);
    a = await api("/attempts/" + a.id);
  }
  assert.equal(
    a.state,
    "completed",
    "Start the database queue worker before this journey.",
  );
  assert.ok(!Object.hasOwn(a.feedback, "score"));
  return a;
}
async function assess(options, levels, expected) {
  let run = await api("/assessments", "POST", options);
  const path = "/assessments/" + run.id;
  for (const skill of ["speaking", "writing", "listening", "reading"]) {
    for (const index of levels) {
      const item = run.next[skill];
      assert.ok(
        !("answer" in item) && !("anchor" in item) && !("partial" in item),
      );
      const data = { skill, item: item.id };
      if (skill === "speaking") {
        data.speech = speechFixture(
          writing.tasks[index][1].replace(
            "%s",
            writing.contexts[run.pool].speaking,
          ),
        );
      } else if (skill === "writing") {
        data.answer = writing.tasks[index][1].replace(
          "%s",
          writing.contexts[run.pool].writing,
        );
      } else {
        data.answer = bank[run.pool][skill][index][2];
        if (skill === "listening") {
          assert.ok(!item.passage);
          await request(origin + item.audio);
        }
      }
      run = await api(path + "/attempts", "POST", data);
    }
  }
  const finished = await api(path + "/finish", "POST");
  for (const result of Object.values(finished.results))
    assert.deepEqual(result.range, expected);
  return finished;
}
try {
  assert.equal((await api("/health")).provider, "fixture");
  await api("/register", "POST", { email, password, adult: true }, 202);
  for (let n = 0; n < 12 && !message; n++) {
    const list = await (
      await request(
        inbox + "/search?query=" + encodeURIComponent("to:" + email),
      )
    ).json();
    message = list.messages?.find((m) =>
      m.To.some((recipient) => recipient.Address === email),
    );
    if (!message) await delay(250);
  }
  assert.ok(message, "Verification mail did not arrive at the local inbox.");
  const mail = await (await request(inbox + "/message/" + message.ID)).json();
  token = (
    await api("/login", "POST", {
      email,
      password,
      code: mail.Text.match(/\b\d{6}\b/)[0],
    })
  ).token;
  await api("/me/profile", "PATCH", {
    goal: "Explain a proposal",
    interests: "gardening",
    minutes: 20,
    timezone: "America/Edmonton",
    target: "B2",
    adult: true,
    microphone: true,
    ai: true,
    save_audio: false,
  });
  if (process.env.SPEECH_OBSERVATIONS_PATH) {
    const observations = JSON.parse(
      await readFile(process.env.SPEECH_OBSERVATIONS_PATH),
    );
    await recognizedJourney(observations);
  } else await fixtureJourney();
} finally {
  if (token && !deleted) await api("/me", "DELETE", { password }, 204);
  if (message)
    await fetch(inbox + "/messages", {
      method: "DELETE",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ IDs: [message.ID] }),
    });
}

async function fixtureJourney() {
  const initial = await assess({}, [2, 3], ["B1", "B2"]);
  console.log(
    "PASS verified sign-in, consent, four independent fixture ranges and independent device transcript evidence",
  );
  const plan = await api("/daily-plans/today");
  const observed = speechFixture("I have lived here since three years.");
  await api("/recordings", "POST", { request_id: randomUUID() }, 404);
  for (const task of plan.tasks) {
    const keyed = ["listening", "reading"].includes(task.skill);
    const i = ["A1", "A2", "B1", "B2", "C1", "C2"].indexOf(task.level);
    const answer = keyed
      ? bank[task.id.split(".")[0]][task.skill][i][2]
      : task.skill === "writing"
        ? "Yesterday I go to work."
        : null;
    const a = await coach(
      task,
      plan.id,
      "initial",
      answer,
      null,
      task.skill === "speaking" ? observed : null,
    );
    if (task.skill === "speaking") {
      const flagged = await api(
        "/attempts/" + a.id + "/flag-transcript",
        "POST",
      );
      assert.ok(flagged.feedback.transcript_flagged_at);
      const profile = await api("/me/profile");
      await api("/me/profile", "PATCH", { ...profile, microphone: false });
      const revision = await coach(
        task,
        plan.id,
        "retry",
        "I have lived here for three years.",
        a.id,
        null,
      );
      assert.equal(revision.feedback.transcript_source, "learner-entered");
      assert.equal(revision.speech, null);
      await api("/me/profile", "PATCH", profile);
    }
    if (task.skill === "writing") {
      assert.equal(a.feedback.corrected_text, "Yesterday I went to work.");
      await coach(
        task,
        plan.id,
        "retry",
        "Yesterday I went to work.",
        a.id,
        null,
      );
      await coach(
        task,
        plan.id,
        "transfer",
        "Yesterday I went to school.",
        a.id,
        null,
      );
    }
  }
  assert.ok((await api("/daily-plans/today")).tasks.every((t) => t.done));
  assert.equal((await api("/me/history")).samples.length, 7);
  const follow = await assess({ after: initial.id }, [2, 3, 4], ["B2", "C1"]);
  const history = (await api("/me/history")).assessments;
  assert.deepEqual(
    history.map((assessment) => assessment.id),
    [initial.id, follow.id],
  );
  for (const skill of Object.keys(initial.results)) {
    assert.deepEqual(history[0].results[skill].range, ["B1", "B2"]);
    assert.deepEqual(history[1].results[skill].range, ["B2", "C1"]);
    const prior = new Set(
      initial.results[skill].observations.map(
        (observation) => observation.task,
      ),
    );
    assert.ok(
      follow.results[skill].observations.every(
        (observation) => !prior.has(observation.task),
      ),
    );
  }
  console.log(
    "PASS PostgreSQL daily plan, queued coach, text retry with recording disabled, keyed practice, transfer, progress and fresh reassessment",
  );
  const grant = await api("/billing/fixture", "POST", {
    request_id: randomUUID(),
    action: "subscribe",
  });
  assert.equal(grant.tier, "subscriber");
  assert.equal((await api("/entitlements")).tier, "subscriber");
  const exported = await api("/me/export");
  assert.equal(exported.recordings.length, 0);
  assert.ok(exported.attempts.some((a) => a.speech?.segments.length));
  assert.ok(
    exported.assessments.every((a) =>
      a.evidence.speaking.some((e) => e.speech),
    ),
  );
  await api("/me/speech", "DELETE", { password }, 204);
  const erased = await api("/me/export");
  assert.ok(erased.attempts.every((a) => a.skill !== "speaking"));
  assert.ok(erased.patterns.every((item) => item.pattern !== "since_duration"));
  assert.ok(erased.patterns.some((item) => item.pattern === "past_time"));
  assert.ok(
    erased.assessments.every(
      (a) =>
        !a.evidence.speaking &&
        !a.results.speaking.range &&
        a.results.reading.range,
    ),
  );
  await api("/me", "DELETE", { password }, 204);
  deleted = true;
  await request(origin + "/api/v1/me/profile", "GET", undefined, 401);
  console.log(
    "PASS fixture restore, populated export, account deletion, token revocation and separate speech erasure",
  );
}

async function recognizedJourney(samples) {
  const recording = samples.since;
  assert.equal(recording.engine, "apple-analyzer");
  const attempt = await coach(
    { id: "duration-speaking" },
    null,
    "initial",
    null,
    null,
    recording,
  );
  assert.equal(attempt.feedback.transcript, recording.transcript);
  assert.deepEqual(attempt.speech.segments, recording.segments);
  assert.equal(attempt.speech.speakingSeconds, recording.speakingSeconds);
  if (recording.transcript === "I've lived here since 3 years.") {
    assert.equal(
      attempt.feedback.corrected_text,
      "I've lived here for 3 years.",
    );
  }
  for (const pool of ["diagnostic", "followup"]) {
    let run = await api("/assessments", "POST", {
      followup: pool === "followup",
    });
    const path = "/assessments/" + run.id;
    const item = run.next.speaking;
    const speech = samples[pool + "-2"];
    run = await api(path + "/attempts", "POST", {
      skill: "speaking",
      item: item.id,
      speech,
    });
    const completed = await api(path + "/finish", "POST");
    assert.equal(completed.results.speaking.range, null);
    assert.equal(
      completed.results.speaking.observations[0].excerpt,
      speech.transcript,
    );
    assert.equal(completed.results.reading.range, null);
  }
  const exported = await api("/me/export");
  assert.equal(exported.recordings.length, 0);
  assert.equal(exported.attempts[0].speech.transcript, recording.transcript);
  assert.deepEqual(
    exported.assessments[0].evidence.speaking[0].speech.segments,
    samples["diagnostic-2"].segments,
  );
  await api("/me/speech", "DELETE", { password }, 204);
  const erased = await api("/me/export");
  assert.equal(erased.attempts.length, 0);
  assert.ok(erased.assessments.every((run) => !run.evidence.speaking));
  console.log(
    "PASS Apple-recognized practice and two independent speaking samples, segment persistence, limited-evidence assessment, export and erasure",
  );
}
