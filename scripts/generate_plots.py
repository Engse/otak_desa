import sys
import os

# Tambahkan path modul python desa
base_dir = os.path.dirname(os.path.abspath(__file__))
possible_python_paths = [
    os.path.join(base_dir, '..', 'python'),
    os.path.join(base_dir, 'python'),
    os.path.join(base_dir, 'Smart-Desa-Penambangan-Data-Science-Generative-AI-Project-', 'python'),
]
for p in possible_python_paths:
    if os.path.exists(p) and p not in sys.path:
        sys.path.insert(0, p)


import matplotlib.pyplot as plt
import numpy as np
import pandas as pd
from desa_ds.data_gen import generate_monthly, generate_programs
from desa_ds.series import zscore_anomalies, forecast_linear

def safe_save(fig, path):
    if os.path.exists(path):
        try:
            os.remove(path)
        except Exception:
            pass
    fig.savefig(path, dpi=300)

def generate_eda_plots():
    df_monthly = generate_monthly()
    fig, axes = plt.subplots(1, 2, figsize=(10, 4.5))

    axes[0].hist(df_monthly['letters'], bins=6, color='#1d6fd6', edgecolor='black', alpha=0.7)
    axes[0].set_title('Histogram Distribusi Layanan Surat')
    axes[0].set_xlabel('Jumlah Surat per Bulan')
    axes[0].set_ylabel('Frekuensi (Bulan)')
    axes[0].grid(axis='y', linestyle='--', alpha=0.7)

    axes[1].boxplot([df_monthly['letters'], df_monthly['complaints']], tick_labels=['Surat', 'Pengaduan'], patch_artist=True,
                    boxprops=dict(facecolor='#dbeafe', color='#1d6fd6'),
                    medianprops=dict(color='#b91c1c', linewidth=2))
    axes[1].set_title('Boxplot Distribusi Layanan & Pengaduan')
    axes[1].set_ylabel('Jumlah per Bulan')
    axes[1].grid(axis='y', linestyle='--', alpha=0.7)

    plt.tight_layout()
    eda_path = os.path.join(base_dir, 'grafik_eda.png')
    safe_save(plt, eda_path)
    plt.close()
    print(f"[✓] Grafik EDA tersimpan di: {eda_path}")

def generate_budget_plots():
    programs = generate_programs()
    fig, ax = plt.subplots(figsize=(10, 5))
    y_pos = range(len(programs))
    ax.barh(y_pos, programs['budget'] / 1e6, alpha=0.3, color='gray', label='Anggaran Rencana (Juta Rp)')
    ax.barh(y_pos, (programs['budget'] * programs['realized_pct'] / 100) / 1e6, alpha=0.8, color='#10b981', label='Realisasi (Juta Rp)')
    ax.set_yticks(y_pos)
    ax.set_yticklabels(programs['program'])
    ax.invert_yaxis()
    ax.set_xlabel('Juta Rupiah')
    ax.set_title('Rencana vs Realisasi Anggaran per Program Pembangunan Desa')
    ax.legend()

    plt.tight_layout()
    budget_path = os.path.join(base_dir, 'grafik_realisasi_anggaran.png')
    safe_save(plt, budget_path)
    plt.close()
    print(f"[✓] Grafik Anggaran tersimpan di: {budget_path}")

def generate_anomaly_plots():
    df = generate_monthly()
    anomalies = zscore_anomalies(df['letters'])

    fig, ax = plt.subplots(figsize=(10, 5.5))
    ax.plot(df['month'], df['letters'], marker='o', markersize=6, color='#1d6fd6', linewidth=2, label='Deret Waktu Permohonan Surat')

    # Garis tren normal
    x = np.arange(len(df))
    poly = np.polyfit(x, df['letters'], 1)
    p = np.poly1d(poly)
    ax.plot(df['month'], p(x), '--', color='#64748b', linewidth=1.5, label='Tren Pola Normal', alpha=0.8)

    # Tandai titik anomali
    for i, a in enumerate(anomalies):
        idx = a['index']
        val = a['value']
        month = df['month'].iloc[idx]
        z_score = a['z']
        
        ax.scatter([month], [val], color='#ef4444', s=220, zorder=5, edgecolors='black', linewidth=1.5,
                   label='Titik Anomali (Terdeteksi)' if i == 0 else '')
        
        ax.annotate(
            f"ANOMALI TERDETEKSI!\nBulan: {month}\nJumlah: {int(val)} surat (Lonjakan tidak wajar)\nz-score: +{z_score}",
            xy=(month, val),
            xytext=(idx - 2.8, val + 5),
            arrowprops=dict(facecolor='#ef4444', edgecolor='#b91c1c', shrink=0.08, width=2, headwidth=9),
            bbox=dict(boxstyle='round,pad=0.6', facecolor='#fee2e2', edgecolor='#ef4444', alpha=0.95),
            fontsize=9.5, fontweight='bold', color='#991b1b'
        )

    ax.set_title('Grafik Deteksi Anomali Deret Waktu Pelayanan Surat Desa\n(Metode: Z-Score Residual Theil-Sen)', fontsize=12, fontweight='bold', pad=12)
    ax.set_xlabel('Periode Bulan', fontsize=10, fontweight='bold')
    ax.set_ylabel('Jumlah Permohonan Surat', fontsize=10, fontweight='bold')
    ax.set_ylim(0, max(df['letters']) + 15)
    plt.xticks(rotation=30)
    ax.grid(True, linestyle='--', alpha=0.5)
    ax.legend(loc='upper left', framealpha=0.9)

    plt.tight_layout()
    anomaly_path = os.path.join(base_dir, 'grafik_deteksi_anomali.png')
    safe_save(plt, anomaly_path)
    plt.close()
    print(f"[✓] Grafik Deteksi Anomali tersimpan di: {anomaly_path}")

def generate_forecasting_plots():
    df = generate_monthly()
    
    # Hitung forecasting 3 bulan ke depan
    fc_letters = forecast_linear(df['letters'], ahead=3)
    fc_complaints = forecast_linear(df['complaints'], ahead=3)
    
    # Label bulan mendatang
    last_month = pd.Period(df['month'].iloc[-1], freq='M')
    forecast_months = [(last_month + i).strftime('%Y-%m') for i in range(1, 4)]
    
    all_months = list(df['month']) + forecast_months
    
    fig, ax = plt.subplots(figsize=(11, 5.5))
    
    # 1. Garis Data Aktual
    ax.plot(df['month'], df['letters'], marker='o', markersize=6, color='#1d6fd6', linewidth=2.2, label='Aktual Permohonan Layanan (Surat)')
    ax.plot(df['month'], df['complaints'], marker='s', markersize=5, color='#7c5cff', linewidth=2.0, label='Aktual Pengaduan Warga')
    
    # 2. Garis Prediksi / Forecasting (menyambung dari titik aktual terakhir)
    bridge_months_letters = [df['month'].iloc[-1]] + forecast_months
    bridge_vals_letters = [df['letters'].iloc[-1]] + fc_letters
    ax.plot(bridge_months_letters, bridge_vals_letters, marker='D', markersize=6, color='#1d6fd6', linestyle='--', linewidth=2.2, label='Prediksi Layanan (3 Bulan ke Depan)')
    
    bridge_months_comp = [df['month'].iloc[-1]] + forecast_months
    bridge_vals_comp = [df['complaints'].iloc[-1]] + fc_complaints
    ax.plot(bridge_months_comp, bridge_vals_comp, marker='^', markersize=6, color='#7c5cff', linestyle='--', linewidth=2.0, label='Prediksi Pengaduan (3 Bulan ke Depan)')
    
    # Garis pemisah antara data aktual dan area forecasting
    ax.axvline(x=len(df['month']) - 0.5, color='#f59e0b', linestyle=':', linewidth=1.8, label='Batas Wilayah Prediksi')
    ax.axvspan(len(df['month']) - 0.5, len(all_months) - 0.5, color='#fef3c7', alpha=0.35)
    
    # Anotasi teks di area prediksi
    ax.text(len(df['month']) + 0.5, max(fc_letters) + 2, 'AREA PREDIKSI\n(Periode Berikutnya)',
            fontsize=9.5, fontweight='bold', color='#b45309', ha='center',
            bbox=dict(boxstyle='round,pad=0.4', facecolor='#fef3c7', edgecolor='#f59e0b', alpha=0.9))

    ax.set_title('Grafik Tren Pelayanan & Pengaduan + Forecasting 3 Periode Berikutnya\n(Metode: Regresi Linear Sederhana Least Squares)', fontsize=12, fontweight='bold', pad=12)
    ax.set_xlabel('Periode Bulan', fontsize=10, fontweight='bold')
    ax.set_ylabel('Jumlah Volume Layanan / Pengaduan', fontsize=10, fontweight='bold')
    ax.set_xticks(range(len(all_months)))
    ax.set_xticklabels(all_months, rotation=35)
    ax.set_ylim(0, max(max(df['letters']), max(fc_letters)) + 8)
    ax.grid(True, linestyle='--', alpha=0.5)
    ax.legend(loc='upper left', framealpha=0.95)

    plt.tight_layout()
    fc_path = os.path.join(base_dir, 'grafik_forecasting.png')
    safe_save(plt, fc_path)
    plt.close()
    print(f"[✓] Grafik Forecasting tersimpan di: {fc_path}")

if __name__ == '__main__':
    generate_eda_plots()
    generate_budget_plots()
    generate_anomaly_plots()
    generate_forecasting_plots()
