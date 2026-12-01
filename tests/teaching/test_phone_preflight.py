"""Exercise the physical fixture installer using simulated discovery, TLS response and build command."""
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest


class FixtureInstallTest(unittest.TestCase):
    def test_fixture_install_requires_a_unique_target_and_a_fixture_endpoint(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp)
            (root / 'scripts').mkdir()
            helper = root / 'scripts/ios-personal'
            shutil.copy2(Path(__file__).resolve().parents[2] / 'scripts/ios-personal', helper)
            bin_path = root / 'bin'
            bin_path.mkdir()

            def executable(path, script):
                path.write_text('#!/bin/sh\n' + script)
                path.chmod(0o700)

            executable(bin_path / 'uname', 'echo Darwin')
            executable(bin_path / 'pod', 'exit 0')
            executable(bin_path / 'security', """echo '"Apple Development: Synthetic"'""")
            executable(bin_path / 'xcrun', 'if [ "$1" = xcdevice ]; then echo "$PHONES"; fi')
            expo = root / 'apps/mobile/node_modules/.bin/expo'
            expo.parent.mkdir(parents=True)
            executable(expo, 'echo "$*" > "$LOG"')
            (root / 'fake.cjs').write_text(
                'global.fetch=async()=>({ok:true,json:async()=>({service:"FluentEra",provider:process.env.MODE})})')
            phone = '{"available":true,"simulator":false,"platform":"com.apple.platform.iphoneos","modelCode":"iPhone","identifier":"one"}'
            for mode, devices, args, ok in [
                    ('fixture', phone, [], True), ('openai', phone, [], False),
                    ('fixture', phone + ',' + phone.replace('"one"}','"two"}'), [], False),
                    ('fixture', phone, ['unknown'], False)]:
                log = root / 'called'
                log.unlink(missing_ok=True)
                env = dict(os.environ, PATH=str(bin_path) + ':' + os.environ['PATH'],
                           MODE=mode, PHONES='[' + devices + ']', LOG=str(log),
                           NODE_OPTIONS=f'--require="{root / "fake.cjs"}"', EXPO_PUBLIC_API_URL='https://example.invalid/api/v1')
                run = subprocess.run([helper, '--install-fixture', *args], env=env, capture_output=True)
                self.assertEqual(ok, run.returncode == 0, run.stderr)
                self.assertEqual(ok, log.exists())
                if ok:
                    self.assertIn('--configuration Release --device one', log.read_text())
