import runpy
import unittest
from pathlib import Path

compare = runpy.run_path(str(Path(__file__).resolve().parents[2] / 'scripts/corroborate-teaching'))['compare']


class IndependentFormsTest(unittest.TestCase):
    def test_agreement_requires_the_whole_repair_and_resolution_of_the_rule(self):
        def match(rule, *suggestions):
            return {'rule': rule, 'suggestions': list(suggestions)}

        fixed = 'We did not eat at noon.'
        rows = {'a': [match('VERB', fixed)], 'repair/a': [],
                'b': [match('VERB', fixed)], 'repair/b': [match('VERB')],
                'c': [match('VERB', fixed)], 'repair/c': [],
                'd': [match('VERB', fixed)]}
        holdout = [{'id': 'd', 'expected_action': 'abstain', 'accepted_repairs': []}]
        results = compare(rows, {'a': fixed, 'b': fixed, 'c': 'We did not eat until noon.'}, holdout)
        self.assertEqual({'a': ['VERB'], 'b': [], 'c': []}, results['matching_rules_by_proposed_edit'])
        self.assertEqual([], results['holdout_reference_hits'])
        self.assertEqual(['d'], results['holdout_nonrepair_turns_flagged'])
