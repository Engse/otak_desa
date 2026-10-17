"""Deret waktu: prakiraan linear & deteksi anomali (port dari app/Support/Series.php)."""
from __future__ import annotations

import math
from typing import List, Sequence


def forecast_linear(values: Sequence[float], ahead: int = 3) -> List[float]:
    """Regresi linear (least squares). Identik dengan Series::forecast() di PHP."""
    n = len(values)
    if n < 3:
        return [float(values[-1]) if n else 0.0] * ahead
    sum_x = sum_y = sum_xy = sum_xx = 0.0
    for x, y in enumerate(values):
        sum_x += x; sum_y += y; sum_xy += x * y; sum_xx += x * x
    denominator = n * sum_xx - sum_x * sum_x
    slope = (n * sum_xy - sum_x * sum_y) / denominator if denominator != 0 else 0.0
    intercept = (sum_y - slope * sum_x) / n
    return [round(max(0.0, intercept + slope * (n + i)), 1) for i in range(ahead)]


def _median(values: Sequence[float]) -> float:
    ordered = sorted(values)
    n = len(ordered)
    mid = n // 2
    return float(ordered[mid]) if n % 2 else (ordered[mid - 1] + ordered[mid]) / 2


def detrend(values: Sequence[float]) -> List[float]:
    """Residual terhadap garis tren Theil-Sen (identik dengan Series::detrend() di PHP)."""
    y = [float(v) for v in values]
    n = len(y)
    if n < 2:
        return y
    slopes = [(y[j] - y[i]) / (j - i) for i in range(n - 1) for j in range(i + 1, n)]
    slope = _median(slopes)
    intercept = _median([v - slope * i for i, v in enumerate(y)])
    return [v - (intercept + slope * i) for i, v in enumerate(y)]


def zscore_anomalies(values: Sequence[float], threshold: float = 1.5) -> List[dict]:
    """Identik dengan Series::anomalies() di PHP: z-score atas residual hasil detrending."""
    n = len(values)
    if n < 4:
        return []
    residuals = detrend(values)
    mean = sum(residuals) / n
    std = math.sqrt(sum((v - mean) ** 2 for v in residuals) / n)
    if std < 0.0001:
        return []
    out = []
    for i, r in enumerate(residuals):
        z = (r - mean) / std
        if abs(z) >= threshold:
            out.append({'index': i, 'value': float(values[i]), 'z': round(z, 2)})
    return out


def iqr_anomalies(values: Sequence[float], k: float = 1.5) -> List[int]:
    if len(values) < 4:
        return []
    ordered = sorted(values)

    def quantile(q: float) -> float:
        pos = (len(ordered) - 1) * q
        lo, hi = math.floor(pos), math.ceil(pos)
        return ordered[lo] + (ordered[hi] - ordered[lo]) * (pos - lo)

    q1, q3 = quantile(0.25), quantile(0.75)
    iqr = q3 - q1
    low, high = q1 - k * iqr, q3 + k * iqr
    return [i for i, v in enumerate(values) if v < low or v > high]
