import os
import sys
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))
PY = os.path.abspath(os.path.join(HERE, '..'))
sys.path.insert(0, PY)

import pandas as pd  # noqa: E402

from desa_ds import data_gen, monitoring_analytics as mon, service_analytics as svc  # noqa: E402


class ServiceAnalyticsTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.df = data_gen.generate_requests()
        cls.clean, cls.report = svc.validate_requests(cls.df)

    def test_synthetic_data_is_obviously_fake(self):
        self.assertTrue(self.df['nik'].astype(str).str.startswith(('99', '123', '1111')).all())

    def test_validation_flags_each_injected_problem(self):
        issues = self.report['issues']
        self.assertEqual(issues['nik_invalid'], 2)        # '123' dan 1111111111111111
        self.assertEqual(issues['phone_invalid'], 2)      # kosong dan '12345'
        self.assertEqual(issues['status_invalid'], 1)
        self.assertEqual(issues['purpose_empty'], 1)
        self.assertEqual(issues['date_order'], 1)
        self.assertEqual(issues['duplicate_within_7d'], 1)
        self.assertEqual(self.report['rows'], len(self.df))
        self.assertEqual(self.report['rows_clean'] + self.report['rows_with_issue'], self.report['rows'])
        self.assertFalse(self.clean['nik'].map(svc._nik_ok).eq(False).any())

    def test_clean_data_passes_validation_again(self):
        _, again = svc.validate_requests(self.clean)
        self.assertEqual(again['rows_with_issue'], 0)

    def test_quality_score_is_between_zero_and_one(self):
        q = svc.data_quality_score(self.df, self.report)
        for value in q.values():
            self.assertTrue(0 <= value <= 1)
        self.assertGreater(q['overall'], 0.95)

    def test_statistics(self):
        stats = svc.service_statistics(self.clean)
        self.assertEqual(stats['total'], len(self.clean))
        self.assertEqual(sum(stats['by_type'].values()), stats['total'])
        self.assertEqual(sum(stats['by_status'].values()), stats['total'])
        self.assertTrue(0 <= stats['sla_compliance_rate'] <= 1)

    def test_classifier_cross_validation_and_suggestion(self):
        model, metrics = svc.train_letter_classifier(self.clean)
        self.assertGreaterEqual(metrics['accuracy'], 0.85)
        self.assertEqual(svc.suggest_letter_type(model, 'akan menikah dan butuh pengantar ke KUA')[0][0], 'N1')
        self.assertEqual(svc.suggest_letter_type(model, 'bayi lahir mengurus akta')[0][0], 'SKL')

    def test_segmentation_assigns_every_letter_type(self):
        seg = svc.segment_letter_types(self.clean)
        self.assertEqual(set(seg.index), set(self.clean['letter_type']))
        self.assertTrue(seg['segment'].notna().all())

    def test_privacy_analysis_shows_generalization_reduces_risk(self):
        privacy = svc.privacy_analysis(self.clean, k=3)
        self.assertIn('nik', privacy['direct_identifier_columns'])
        self.assertGreater(privacy['records_below_k'], 0)
        self.assertEqual(privacy['risk'], 'tinggi')
        self.assertLess(privacy['after_generalization']['records_below_k'], privacy['records_below_k'])
        self.assertEqual(privacy['after_generalization']['records_below_k'], 0)


class MonitoringAnalyticsTests(unittest.TestCase):
    def test_eda_and_kpis(self):
        programs = data_gen.generate_programs()
        kpi = mon.program_kpis(programs)
        self.assertEqual(kpi['programs'], 10)
        self.assertIn('Rehabilitasi Balai Dusun B', kpi['late_risk'])
        self.assertIn('Pembangunan Gapura Batas Desa', kpi['late_risk'])
        self.assertEqual(kpi['budget_mismatch'], ['Pembangunan Gapura Batas Desa'])
        self.assertNotIn('Pembangunan Jalan Dusun A', kpi['late_risk'])
        eda = mon.eda_summary(data_gen.generate_monthly())
        self.assertIn('letters', eda)
        self.assertLessEqual(eda['letters']['min'], eda['letters']['median'])

    def test_trend_direction(self):
        self.assertEqual(mon.trend([1, 2, 3, 4, 5, 6])['direction'], 'naik')
        self.assertEqual(mon.trend([6, 5, 4, 3, 2, 1])['direction'], 'turun')
        self.assertEqual(mon.trend([5, 5, 5, 5, 5, 5])['direction'], 'stabil')

    def test_spike_is_detected_but_a_normal_trend_is_not(self):
        monthly = data_gen.generate_monthly(spike_at=-3)
        found = mon.detect_anomalies(monthly['letters'].tolist())['consensus']
        self.assertIn(len(monthly) - 3, found)
        self.assertEqual(mon.detect_anomalies([1, 2, 3, 4, 5, 6, 7, 8, 9, 10])['consensus'], [])

    def test_forecast_picks_the_better_backtest_method(self):
        result = mon.forecast([10, 12, 14, 16, 18, 20, 22, 24], 3)
        self.assertEqual(len(result['forecast']), 3)
        self.assertEqual(result['method'], min(result['backtest_mae'], key=result['backtest_mae'].get))
        self.assertGreater(result['forecast'][0], 24 - 3)
        self.assertEqual(mon.holt_forecast([5], 2), [5.0, 5.0])

    def test_narrative_is_labelled_as_consideration(self):
        text = mon.explain('letters', [1, 2, 3, 4, 5, 6], ['a', 'b', 'c', 'd', 'e', 'f'])
        self.assertIn('bukan keputusan administratif', text)

    def test_full_reports_are_json_serialisable(self):
        import json

        json.dumps(svc.full_report(), default=str)
        json.dumps(mon.full_report(), default=str)


if __name__ == '__main__':
    unittest.main()
