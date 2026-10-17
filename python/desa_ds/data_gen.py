"""Pembuat data SINTETIS deterministik untuk demo/uji analitik (bukan data pribadi nyata)."""
from __future__ import annotations

import random
from datetime import datetime, timedelta

import numpy as np
import pandas as pd

LETTER_TYPES = {
    'SKD': ('Surat Keterangan Domisili', 1, ['mengurus domisili untuk pekerjaan baru', 'pindah rumah dan perlu keterangan tempat tinggal', 'syarat membuka rekening bank alamat tinggal', 'keterangan domisili untuk sekolah anak']),
    'SKU': ('Surat Keterangan Usaha', 3, ['membuka usaha warung makanan', 'mengajukan pinjaman modal usaha kecil', 'izin usaha toko kelontong', 'usaha katering rumahan perlu surat keterangan']),
    'SKTM': ('Surat Keterangan Tidak Mampu', 2, ['keringanan biaya sekolah anak', 'bantuan berobat rumah sakit', 'beasiswa keluarga kurang mampu', 'keringanan biaya kuliah']),
    'N1': ('Surat Pengantar Nikah', 2, ['pengantar nikah ke KUA', 'akan menikah bulan depan', 'syarat pernikahan calon pengantin', 'pengantar menikah di KUA kecamatan']),
    'SKCK': ('Pengantar SKCK', 1, ['melamar kerja pabrik', 'syarat mendaftar pegawai', 'kelengkapan berkas kerja', 'pengantar SKCK ke kepolisian']),
    'SKL': ('Surat Keterangan Kelahiran', 2, ['akta kelahiran anak baru', 'bayi lahir di rumah bidan', 'mengurus kelahiran anak kedua', 'keterangan lahir untuk akta']),
    'SKM': ('Surat Keterangan Kematian', 1, ['mengurus kematian anggota keluarga', 'surat kematian untuk warisan', 'akta kematian ayah', 'keterangan meninggal dunia']),
}
STATUSES = ['submitted', 'verified', 'processing', 'needs_revision', 'approved', 'completed', 'rejected']


def generate_requests(n: int = 160, seed: int = 7, dirty: bool = True, now: datetime | None = None) -> pd.DataFrame:
    rng = random.Random(seed)
    now = now or datetime(2026, 9, 29, 12, 0)
    codes = list(LETTER_TYPES)
    weights = [30, 18, 12, 8, 14, 10, 8]
    rows = []
    for i in range(n):
        code = rng.choices(codes, weights)[0]
        _, sla, purposes = LETTER_TYPES[code]
        submitted = now - timedelta(days=rng.randint(0, 120), hours=rng.randint(0, 9))
        status = rng.choices(STATUSES, [6, 5, 7, 5, 4, 66, 7])[0]
        days_taken = max(0.2, rng.gauss(sla + 0.6, 1.2)) if code != 'SKU' else max(0.5, rng.gauss(sla + 2.0, 1.8))
        completed = submitted + timedelta(days=days_taken) if status == 'completed' else None
        rw = '%02d' % rng.randint(1, 3)
        rows.append({
            'request_number': 'SRT-2026-%04d' % (i + 1),
            'nik': '99' + '%014d' % (30000000000000 + i * 13),
            'name': 'Warga Dummy %03d' % (i + 1),
            'phone': '08123%07d' % (1000000 + i),
            'letter_type': code,
            'purpose': rng.choice(purposes) + rng.choice(['', ' segera', ' mohon dibantu', ' untuk keperluan keluarga']),
            'rt': '%02d' % rng.randint(1, 4), 'rw': rw, 'gender': rng.choice(['L', 'P']),
            'birth_year': rng.randint(1958, 2004),
            'status': status, 'submitted_at': submitted, 'completed_at': completed, 'sla_days': sla,
        })
    df = pd.DataFrame(rows)

    if dirty:  # sisipkan masalah kualitas data yang realistis
        df.loc[3, 'nik'] = '123'
        df.loc[11, 'nik'] = '1111111111111111'
        df.loc[17, 'phone'] = None
        df.loc[23, 'phone'] = '12345'
        df.loc[29, 'status'] = 'selesai'
        df.loc[35, 'status'] = 'completed'
        df.loc[35, 'completed_at'] = df.loc[35, 'submitted_at'] - timedelta(days=2)
        df.loc[41, 'purpose'] = ''
        dup = df.iloc[50].copy(); dup['request_number'] = 'SRT-2026-DUP1'; dup['submitted_at'] = dup['submitted_at'] + timedelta(days=1)
        df = pd.concat([df, dup.to_frame().T], ignore_index=True)
        for col in ('submitted_at', 'completed_at'):
            df[col] = pd.to_datetime(df[col])
    return df


def generate_monthly(months: int = 12, seed: int = 11, spike_at: int = -3) -> pd.DataFrame:
    rs = np.random.RandomState(seed)
    base = np.linspace(8, 20, months) + rs.normal(0, 1.2, months)
    complaints = np.maximum(0, np.linspace(5, 9, months) + rs.normal(0, 1.0, months))
    letters = np.maximum(0, base).round()
    complaints = complaints.round()
    letters[spike_at] += 25
    index = pd.period_range(end='2026-09', periods=months, freq='M').astype(str)
    return pd.DataFrame({'month': index, 'letters': letters.astype(int), 'complaints': complaints.astype(int)})


def generate_programs() -> pd.DataFrame:
    rows = [
        # name, budget, progress, elapsed%, realized%
        ('Pembangunan Jalan Dusun A', 350_000_000, 72, 75, 72),
        ('Pembangunan Drainase RT 03 RW 02', 120_000_000, 55, 67, 55),
        ('Rehabilitasi Balai Dusun B', 180_000_000, 30, 100, 47),
        ('Penerangan Jalan Umum', 95_000_000, 100, 100, 100),
        ('Pelatihan UMKM Digital', 45_000_000, 60, 77, 60),
        ('Posyandu dan Gizi Balita', 60_000_000, 65, 67, 65),
        ('Pembangunan Gapura Batas Desa', 55_000_000, 20, 50, 60),
        ('Pengembangan Sistem Informasi Desa', 40_000_000, 80, 90, 75),
        ('Pengerasan Jalan Usaha Tani', 210_000_000, 40, 70, 40),
        ('Bantuan Langsung Tunai Dana Desa', 180_000_000, 75, 71, 83),
    ]
    return pd.DataFrame(rows, columns=['program', 'budget', 'progress', 'elapsed_pct', 'realized_pct'])
