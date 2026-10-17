"""DESA SERVICE DATA SCIENCE (Member 2): pembersihan & validasi data layanan, statistik,
klasifikasi sederhana (saran jenis surat dari teks keperluan), segmentasi layanan,
skor kualitas data, dan analisis privasi (k-anonymity)."""
from __future__ import annotations

import re
import sys
import os
from typing import Dict, List, Tuple

import numpy as np
import pandas as pd

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), '..'))
from desa_ai.text import tokens  # noqa: E402

VALID_STATUS = {'submitted', 'verified', 'processing', 'needs_revision', 'approved', 'completed', 'rejected'}
NIK_RE = re.compile(r'^\d{16}$')
PHONE_RE = re.compile(r'^08\d{8,12}$')


def _nik_ok(nik) -> bool:
    nik = '' if nik is None or (isinstance(nik, float) and np.isnan(nik)) else str(nik)
    return bool(NIK_RE.match(nik)) and len(set(nik)) > 1


def _phone_ok(phone) -> bool:
    return isinstance(phone, str) and bool(PHONE_RE.match(phone))


def validate_requests(df: pd.DataFrame) -> Tuple[pd.DataFrame, Dict]:
    """Mengembalikan (df bersih, laporan). Baris bermasalah ditandai, bukan diam-diam dibuang."""
    df = df.copy()
    issues = {
        'nik_invalid': ~df['nik'].map(_nik_ok),
        'phone_invalid': ~df['phone'].map(_phone_ok),
        'status_invalid': ~df['status'].isin(VALID_STATUS),
        'purpose_empty': df['purpose'].fillna('').str.strip().eq(''),
        'date_order': df['completed_at'].notna() & (df['completed_at'] < df['submitted_at']),
    }
    key = df['nik'].astype(str) + '|' + df['letter_type'].astype(str)
    order = df.sort_values('submitted_at')
    dup = pd.Series(False, index=df.index)
    for _, group in order.groupby(key.loc[order.index]):
        previous = None
        for idx, ts in group['submitted_at'].items():
            if previous is not None and (ts - previous).days < 7:
                dup[idx] = True
            previous = ts
    issues['duplicate_within_7d'] = dup

    flags = pd.DataFrame(issues)
    df['has_issue'] = flags.any(axis=1)
    report = {
        'rows': int(len(df)),
        'rows_with_issue': int(df['has_issue'].sum()),
        'issues': {name: int(mask.sum()) for name, mask in issues.items()},
        'issue_rows': {name: [str(x) for x in df.loc[mask, 'request_number'].tolist()] for name, mask in issues.items() if mask.any()},
    }
    clean = df[~df['has_issue']].drop(columns='has_issue').reset_index(drop=True)
    report['rows_clean'] = int(len(clean))
    return clean, report


def data_quality_score(df: pd.DataFrame, report: Dict) -> Dict[str, float]:
    n = max(1, len(df))
    completeness = 1 - df[['nik', 'phone', 'purpose', 'letter_type']].replace('', np.nan).isna().sum().sum() / (n * 4)
    validity = 1 - (report['issues']['nik_invalid'] + report['issues']['phone_invalid'] + report['issues']['status_invalid'] + report['issues']['date_order']) / (n * 4)
    uniqueness = 1 - report['issues']['duplicate_within_7d'] / n
    return {'completeness': round(completeness, 3), 'validity': round(validity, 3), 'uniqueness': round(uniqueness, 3),
            'overall': round((completeness + validity + uniqueness) / 3, 3)}


def service_statistics(df: pd.DataFrame) -> Dict:
    done = df[df['status'].eq('completed') & df['completed_at'].notna()].copy()
    done['days'] = (done['completed_at'] - done['submitted_at']).dt.total_seconds() / 86400
    done['within_sla'] = done['days'] <= done['sla_days']
    by_type = df.groupby('letter_type').size().sort_values(ascending=False)
    monthly = df.set_index('submitted_at').resample('MS').size()
    return {
        'total': int(len(df)),
        'by_type': {k: int(v) for k, v in by_type.items()},
        'by_status': {k: int(v) for k, v in df['status'].value_counts().items()},
        'avg_days_completed': round(float(done['days'].mean()), 2) if len(done) else None,
        'median_days_completed': round(float(done['days'].median()), 2) if len(done) else None,
        'sla_compliance_rate': round(float(done['within_sla'].mean()), 3) if len(done) else None,
        'revision_rate': round(float(df['status'].eq('needs_revision').mean()), 3),
        'monthly': {str(k.date()): int(v) for k, v in monthly.items()},
    }


def train_letter_classifier(df: pd.DataFrame, seed: int = 0):
    """TF-IDF + Regresi Logistik: sarankan jenis surat dari teks keperluan (form assistance).
    Mengembalikan (model, metrik hasil validasi silang 5-lipatan)."""
    from sklearn.feature_extraction.text import TfidfVectorizer
    from sklearn.linear_model import LogisticRegression
    from sklearn.model_selection import StratifiedKFold, cross_val_predict
    from sklearn.metrics import accuracy_score, f1_score
    from sklearn.pipeline import make_pipeline

    data = df[df['purpose'].fillna('').str.strip().ne('')]
    pipeline = make_pipeline(TfidfVectorizer(analyzer=lambda s: tokens(s), sublinear_tf=True), LogisticRegression(max_iter=1000, C=5.0, random_state=seed))
    counts = data['letter_type'].value_counts()
    folds = int(max(2, min(5, counts.min())))
    predictions = cross_val_predict(pipeline, data['purpose'], data['letter_type'], cv=StratifiedKFold(folds, shuffle=True, random_state=seed))
    metrics = {'samples': int(len(data)), 'folds': folds,
               'accuracy': round(float(accuracy_score(data['letter_type'], predictions)), 3),
               'macro_f1': round(float(f1_score(data['letter_type'], predictions, average='macro')), 3)}
    pipeline.fit(data['purpose'], data['letter_type'])
    return pipeline, metrics


def suggest_letter_type(model, text: str, top: int = 2) -> List[Tuple[str, float]]:
    probs = model.predict_proba([text])[0]
    order = np.argsort(-probs)[:top]
    return [(str(model.classes_[i]), round(float(probs[i]), 3)) for i in order]


def segment_letter_types(df: pd.DataFrame, k: int = 3, seed: int = 0) -> pd.DataFrame:
    """KMeans atas (volume, rata-rata hari selesai, tingkat perbaikan) per jenis surat."""
    from sklearn.cluster import KMeans
    from sklearn.preprocessing import StandardScaler

    done = df[df['status'].eq('completed') & df['completed_at'].notna()].copy()
    done['days'] = (done['completed_at'] - done['submitted_at']).dt.total_seconds() / 86400
    feats = pd.DataFrame({
        'volume': df.groupby('letter_type').size(),
        'avg_days': done.groupby('letter_type')['days'].mean(),
        'revision_rate': df.assign(r=df['status'].eq('needs_revision')).groupby('letter_type')['r'].mean(),
    }).fillna(0)
    k = min(k, len(feats))
    X = StandardScaler().fit_transform(feats)
    feats['cluster'] = KMeans(n_clusters=k, n_init=10, random_state=seed).fit_predict(X)
    medians = feats.groupby('cluster')[['volume', 'avg_days']].mean()
    names = {}
    for cluster, row in medians.iterrows():
        if row['volume'] >= medians['volume'].max() - 1e-9:
            names[cluster] = 'Layanan volume tinggi'
        elif row['avg_days'] >= medians['avg_days'].max() - 1e-9:
            names[cluster] = 'Layanan proses lambat'
        else:
            names[cluster] = 'Layanan reguler'
    feats['segment'] = feats['cluster'].map(names)
    return feats.round(2)


def privacy_analysis(df: pd.DataFrame, k: int = 3) -> Dict:
    """Identifikasi kolom pengenal langsung dan ukur risiko re-identifikasi (k-anonymity)
    bila data dipublikasikan sebagai agregat per RT/RW/kelompok umur/jenis kelamin."""
    direct = [c for c in ('nik', 'name', 'phone', 'address') if c in df.columns]
    data = df.copy()
    data['age_group'] = pd.cut(2026 - data['birth_year'], bins=[0, 17, 29, 44, 59, 200], labels=['<18', '18-29', '30-44', '45-59', '60+']).astype(str)
    quasi = ['rt', 'rw', 'gender', 'age_group']
    sizes = data.groupby(quasi).size()
    small = sizes[sizes < k]
    records_below_k = int(small.sum())
    coarse = data.groupby(['rw', 'age_group']).size()
    return {
        'direct_identifier_columns': direct,
        'quasi_identifiers': quasi,
        'k_target': k,
        'min_group_size': int(sizes.min()),
        'groups': int(len(sizes)),
        'groups_below_k': int(len(small)),
        'records_below_k': records_below_k,
        'share_records_below_k': round(records_below_k / len(data), 3),
        'risk': 'tinggi' if records_below_k / len(data) > 0.3 else ('sedang' if records_below_k else 'rendah'),
        'after_generalization': {'quasi_identifiers': ['rw', 'age_group'], 'min_group_size': int(coarse.min()),
                                 'records_below_k': int(coarse[coarse < k].sum())},
        'recommendation': 'Publikasikan hanya agregat; hapus kolom pengenal langsung; gabungkan RT ke RW dan batasi kelompok umur; '
                          'sembunyikan sel dengan jumlah < %d.' % k,
    }


def full_report(df: pd.DataFrame | None = None) -> Dict:
    from .data_gen import generate_requests

    df = generate_requests() if df is None else df
    clean, validation = validate_requests(df)
    model, clf = train_letter_classifier(clean)
    return {
        'validation': validation,
        'quality': data_quality_score(df, validation),
        'statistics': service_statistics(clean),
        'classifier': clf,
        'example_suggestion': suggest_letter_type(model, 'mau melamar kerja dan butuh pengantar'),
        'segments': segment_letter_types(clean).reset_index().to_dict(orient='records'),
        'privacy': privacy_analysis(clean),
    }
