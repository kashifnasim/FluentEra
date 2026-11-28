"""Generate synthetic AAC reference recordings offline for independent assessment tests."""
import hashlib
import json
from pathlib import Path
import subprocess

api = Path(__file__).resolve().parents[1] / "apps/api"
fixtures = api / "tests/Fixtures"
curriculum = api / "resources/curriculum"
bank = json.loads((curriculum / "production.json").read_text())
transcripts = {}


def record(name, text):
    path = fixtures / (name + ".m4a")
    # Keep the two original diagnostic fingerprints valid for previously uploaded samples.
    if name not in ("diagnostic-2", "diagnostic-3"):
        speech = subprocess.check_output(["espeak-ng", "--stdout", "-v", "en", "-s", "153", text])
        subprocess.run(["ffmpeg", "-v", "error", "-y", "-i", "pipe:0", "-c:a", "aac",
                        "-b:a", "48k", "-fflags", "+bitexact", "-flags:a", "+bitexact",
                        str(path)], input=speech, check=True)
    transcripts[hashlib.sha256(path.read_bytes()).hexdigest()] = text


for pool in ("diagnostic", "followup", "checkpoint"):
    context = bank["contexts"][pool]["speaking"]
    for level, (_, reference) in enumerate(bank["tasks"]):
        record(f"{pool}-{level}", reference % context)
    record(f"{pool}-partial-2", bank["partial_examples"][2][0] % context)

practice = (fixtures / "since.m4a").read_bytes()
transcripts[hashlib.sha256(practice).hexdigest()] = "I have lived here since three years."
(curriculum / "transcripts.json").write_text(json.dumps(transcripts, indent=2) + "\n")
