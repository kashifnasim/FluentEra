"""Masking and cohort-integrity checks for the offline four-arm teacher packet."""
from pathlib import Path
import runpy
import unittest

study = runpy.run_path(str(Path(__file__).resolve().parents[2] / 'scripts/hybrid-review'))


class HybridReviewTest(unittest.TestCase):
    def test_one_assignment_per_arm_and_no_verifier_provenance_in_worksheet(self):
        disputed = {'action': 'clarify', 'question': 'Which day did you mean?',
                    'evidence': ['INTERNAL_RULE_NAME']}
        row = {arm: disputed for arm in study['ARMS']}
        run = {'mode': 'replay', 'manifest': {'corpus_sha256': 'edition'}, 'rows': {'case': row}}
        cases = [{'id': 'case', 'context': {'task': 'Confirm receipt.'}, 'text': 'I will bring it.'}]
        sheet, key = study['worksheet'](run, cases, 'edition')
        self.assertCountEqual(key['case'].values(), study['ARMS'])
        self.assertEqual(sheet.count('Which day did you mean?'), 4)
        self.assertNotIn('INTERNAL_RULE_NAME', sheet)
        self.assertNotIn('grounded', sheet)
        with self.assertRaises(ValueError):
            study['worksheet'](run, cases, 'other')
        with self.assertRaises(ValueError):
            study['worksheet'](dict(run, mode='local'), cases, 'edition')
