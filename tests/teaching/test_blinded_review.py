import json
from pathlib import Path
import runpy
import tempfile
import unittest


comparison = runpy.run_path(str(Path(__file__).resolve().parents[2] / 'scripts/compare-teaching'))


class BlindedReviewTest(unittest.TestCase):
    def test_three_arms_shuffle_strip_identity_and_unblind_only_the_saved_packet(self):
        corpus = {'a': dict(id='a', skill='writing', level='A2', prompt='Ask.', text='Hi.', editorial_anchor='Keep the greeting.')}
        manifests = [dict(model=name) for name in ('fixture', 'mini', 'full')]
        runs = []
        for arm in range(3):
            feedback = dict.fromkeys(comparison['FIELDS'])
            feedback.update(transfer_prompt=f'scene {arm}', provider=f'private-{arm}',
                            evidence_limitations=['Fixture feedback covers a small set of reviewed language patterns.', 'Limited evidence.'])
            runs.append({'a': {'feedback': feedback}})
        with tempfile.TemporaryDirectory() as temp:
            directory = Path(temp) / 'review'
            comparison['review_packet'](directory, corpus, ['a'], runs, manifests)
            packet = json.loads((directory / 'worksheet.json').read_text())
            answers = packet[0]['responses']
            self.assertEqual({f['transfer_prompt'] for f in answers}, {'scene 0', 'scene 1', 'scene 2'})
            for response in answers:
                self.assertNotIn('provider', response)
                self.assertEqual(['Limited evidence.'], response['evidence_limitations'])
            packet[0]['rationale'] = ['Inspected the response.'] * 3
            for side, response in enumerate(answers):
                value = 'harmful' if response['transfer_prompt'] == 'scene 2' else 'sound'
                packet[0]['judgments'][side] = dict.fromkeys(comparison['DIMENSIONS'], value)
            rated = directory / 'rated.json'
            rated.write_text(json.dumps(packet))
            counts = comparison['summarize_review'](directory, rated, ['a'], manifests)
            self.assertEqual(1, counts[2]['meaning']['harmful'])
            packet[0]['responses'][0]['corrected_text'] = 'tampered'
            rated.write_text(json.dumps(packet))
            with self.assertRaises(ValueError):
                comparison['summarize_review'](directory, rated, ['a'], manifests)

    def test_unavailable_response_is_visible_and_cannot_receive_a_grade(self):
        manifests = [dict(model=name) for name in ('fixture', 'mini', 'full')]
        corpus = {'case': dict(id='case', text='Hello.', prompt='Greet.', level='A1', skill='speaking')}
        feedback = dict.fromkeys(comparison['FIELDS'])
        feedback['evidence_limitations'] = []
        runs = [{'case': {'feedback': feedback}}, {'case': {'feedback': feedback}}, {'case': {'feedback': None}}]
        with tempfile.TemporaryDirectory() as temp:
            directory = Path(temp) / 'packet'
            comparison['review_packet'](directory, corpus, ['case'], runs, manifests)
            packet = json.loads((directory / 'worksheet.json').read_text())
            missing = packet[0]['responses'].index(None)
            self.assertIsNone(packet[0]['judgments'][missing])
            for i, response in enumerate(packet[0]['responses']):
                if response is not None:
                    packet[0]['judgments'][i] = dict.fromkeys(comparison['DIMENSIONS'], 'sound')
                    packet[0]['rationale'][i] = 'Observed.'
            rated = directory / 'rated.json'
            rated.write_text(json.dumps(packet))
            counts = comparison['summarize_review'](directory, rated, ['case'], manifests)
            self.assertEqual(0, sum(counts[2]['meaning'].values()))
            packet[0]['judgments'][missing] = dict.fromkeys(comparison['DIMENSIONS'], 'sound')
            rated.write_text(json.dumps(packet))
            with self.assertRaises(ValueError):
                comparison['summarize_review'](directory, rated, ['case'], manifests)
