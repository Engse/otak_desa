"""DESA MONITORING DATA SCIENCE (Member 3): EDA, KPI, tren, deteksi anomali (konsensus
z-score/IQR/IsolationForest), prakiraan (linear vs Holt, dipilih lewat backtest), dan
narasi tren berbasis aturan (bahan pertimbangan, bukan keputusan)."""
from __future__ import annotations

from typing import Dict, List, Sequence

import numpy as np
import pandas as pd

from .series import detrend, forecast_linear, iqr_anomalies, zscore_anomalies


def eda_summary(df: pd.DataFrame) -> Dict[str, Dict[str, float]]:
    num = df.select_dtypes('number')
    desc = num.describe(percentiles=[.25, .5, .75]).T
    out = {}
    for col, row in desc.iterrows():
        out[col] = {'mean': round(row['mean'], 2), 'std': round(row['std'], 2), 'min': row['min'], 'q1': row['25%'],
                    'median': row['50%'], 'q3': row['75%'], 'max': row['max'],
                    'cv': round(row['std'] / row['mean'], 3) if row['mean'] else None}
    return out


def program_kpis(programs: pd.DataFrame) -> Dict:
    """KPI pembangunan: SPI (progres/waktu terpakai), serapan, dan penanda risiko."""
    p = programs.copy()
    p['spi'] = np.where(p['elapsed_pct'] > 0, p['progress'] / p['elapsed_pct'], np.nan)
    p['absorption_gap'] = p['realized_pct'] - p['progress']
    p['late_risk'] = (p['elapsed_pct'] - p['progress'] >= 20) & (p['progress'] < 100)
    p['budget_mismatch'] = p['absorption_gap'] >= 25
    weights = p['budget'] / p['budget'].sum()
    return {
        'programs': int(len(p)),
        'avg_progress': round(float(p['progress'].mean()), 1),
        'weighted_progress': round(float((p['progress'] * weights).sum()), 1),
        'weighted_absorption': round(float((p['realized_pct'] * weights).sum()), 1),
        'avg_spi': round(float(p['spi'].mean()), 2),
        'late_risk': p.loc[p['late_risk'], 'program'].tolist(),
        'budget_mismatch': p.loc[p['budget_mismatch'], 'program'].tolist(),
        'table': p.round(2).to_dict(orient='records'),
    }


def trend(values: Sequence[float]) -> Dict:
    y = np.asarray(values, dtype=float)
    x = np.arange(len(y))
    slope = float(np.polyfit(x, y, 1)[0]) if len(y) >= 2 else 0.0
    first, last = float(y[:3].mean()), float(y[-3:].mean())
    change = (last - first) / first * 100 if first else None
    direction = 'naik' if slope > 0.15 else ('turun' if slope < -0.15 else 'stabil')
    return {'slope_per_period': round(slope, 3), 'direction': direction, 'pct_change_first3_vs_last3': round(change, 1) if change is not None else None}


def detect_anomalies(values: Sequence[float]) -> Dict:
    """Konsensus: indeks ditandai bila >=2 dari 3 metode setuju (mengurangi alarm palsu)."""
    from sklearn.ensemble import IsolationForest

    y = np.asarray(values, dtype=float)
    residuals = np.asarray(detrend(list(y)))  # tren dihilangkan dulu agar kenaikan wajar bukan "anomali"
    z = {a['index'] for a in zscore_anomalies(list(y))}
    q = set(iqr_anomalies(list(residuals)))
    iso = set()
    if len(y) >= 8:
        model = IsolationForest(n_estimators=200, contamination='auto', random_state=0).fit(residuals.reshape(-1, 1))
        scores = model.score_samples(residuals.reshape(-1, 1))
        threshold = np.percentile(scores, 12)
        iso = {int(i) for i in np.where(scores <= threshold)[0]}
    votes = {i: sum(i in s for s in (z, q, iso)) for i in z | q | iso}
    return {'zscore': sorted(z), 'iqr': sorted(q), 'isolation_forest': sorted(iso),
            'consensus': sorted(i for i, v in votes.items() if v >= 2)}


def holt_forecast(values: Sequence[float], ahead: int = 3, alpha: float = 0.5, beta: float = 0.3) -> List[float]:
    y = list(map(float, values))
    if len(y) < 2:
        return [y[-1] if y else 0.0] * ahead
    level, slope = y[0], y[1] - y[0]
    for value in y[1:]:
        last_level = level
        level = alpha * value + (1 - alpha) * (level + slope)
        slope = beta * (level - last_level) + (1 - beta) * slope
    return [round(max(0.0, level + slope * (i + 1)), 1) for i in range(ahead)]


def backtest_mae(values: Sequence[float], method, holdout: int = 3) -> float:
    errors = []
    for cut in range(len(values) - holdout, len(values)):
        if cut < 4:
            continue
        pred = method(values[:cut], 1)[0]
        errors.append(abs(pred - values[cut]))
    return float(np.mean(errors)) if errors else float('inf')


def forecast(values: Sequence[float], ahead: int = 3) -> Dict:
    methods = {'linear': forecast_linear, 'holt': holt_forecast}
    scores = {name: backtest_mae(list(values), fn) for name, fn in methods.items()}
    best = min(scores, key=scores.get)
    return {'method': best, 'backtest_mae': {k: round(v, 2) for k, v in scores.items()}, 'forecast': methods[best](list(values), ahead),
            'note': 'Prakiraan indikatif berdasarkan pola historis; bukan jaminan.'}


def explain(name: str, values: Sequence[float], labels: Sequence[str]) -> str:
    t, a = trend(values), detect_anomalies(values)
    parts = ['%s cenderung %s (kemiringan %+.2f per periode)' % (name, t['direction'], t['slope_per_period'])]
    if t['pct_change_first3_vs_last3'] is not None:
        parts.append('rata-rata 3 periode terakhir %+.0f%% dibanding 3 periode awal' % t['pct_change_first3_vs_last3'])
    if a['consensus']:
        parts.append('anomali pada ' + ', '.join('%s (%g)' % (labels[i], values[i]) for i in a['consensus']))
    return '; '.join(parts) + '. (Bahan pertimbangan, bukan keputusan administratif.)'


def full_report(monthly: pd.DataFrame | None = None, programs: pd.DataFrame | None = None) -> Dict:
    from .data_gen import generate_monthly, generate_programs

    monthly = generate_monthly() if monthly is None else monthly
    programs = generate_programs() if programs is None else programs
    labels = monthly['month'].tolist()
    report = {'eda': eda_summary(monthly), 'kpi': program_kpis(programs).copy()}
    report['kpi'].pop('table')
    for col in ('letters', 'complaints'):
        values = monthly[col].tolist()
        report[col] = {'trend': trend(values), 'anomalies': detect_anomalies(values), 'forecast': forecast(values), 'narrative': explain(col, values, labels)}
    return report
