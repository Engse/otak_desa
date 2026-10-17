import json
from pathlib import Path
import os
import sys
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))
PY = os.path.abspath(os.path.join(HERE, '..'))
ROOT = os.path.abspath(os.path.join(PY, '..'))
sys.path.insert(0, PY)

from desa_ds import series  # noqa: E402


class SeriesTests(unittest.TestCase):
    def test_linear_forecast(self):
        self.assertEqual(series.forecast_linear([1, 2, 3, 4, 5, 6], 3), [7.0, 8.0, 9.0])
        self.assertEqual(series.forecast_linear([6, 4, 2], 2), [0.0, 0.0])
        self.assertEqual(series.forecast_linear([5], 2), [5.0, 5.0])
        self.assertEqual(series.forecast_linear([], 1), [0.0])

    def test_anomalies(self):
        self.assertEqual([a['index'] for a in series.zscore_anomalies([5, 5, 5, 5, 5, 30])], [5])
        self.assertEqual(series.zscore_anomalies([1, 2, 3, 4, 5, 6, 7, 8]), [])
        self.assertEqual([a['index'] for a in series.zscore_anomalies([2, 3, 4, 5, 6, 7, 8, 30])], [7])
        self.assertEqual(series.zscore_anomalies([4, 4, 4, 4, 4]), [])
        self.assertEqual(series.zscore_anomalies([1, 100]), [])

    def test_iqr(self):
        self.assertEqual(series.iqr_anomalies([10, 11, 10, 12, 11, 10, 60]), [6])

    def test_shared_fixture_cases(self):
        fx = json.loads(Path(os.path.join(ROOT, 'tests', 'fixtures', 'shared_cases.json')).read_text(encoding='utf-8'))
        for case in fx['series']:
            self.assertEqual(series.forecast_linear(case['values'], 3), case['forecast'])
            self.assertEqual(series.zscore_anomalies(case['values']), case['anomalies'])
            for got, want in zip(series.detrend(case['values']), case['detrend']):
                self.assertAlmostEqual(got, want, places=5)


if __name__ == '__main__':
    unittest.main()
