#!/usr/bin/env python3
"""Menjalankan analitik Data Science Desa pada data sintetis (atau CSV hasil ekspor).

  python3 python/run_analytics.py service      # Member 2
  python3 python/run_analytics.py monitoring   # Member 3
  python3 python/run_analytics.py all --json python/reports/analytics.json
"""
import argparse
import json
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from desa_ds import monitoring_analytics, service_analytics  # noqa: E402


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('what', choices=['service', 'monitoring', 'all'])
    parser.add_argument('--json', help='simpan keluaran JSON')
    args = parser.parse_args()

    result = {}
    if args.what in ('service', 'all'):
        result['service'] = service_analytics.full_report()
    if args.what in ('monitoring', 'all'):
        result['monitoring'] = monitoring_analytics.full_report()

    text = json.dumps(result, ensure_ascii=False, indent=2, default=str)
    if args.json:
        os.makedirs(os.path.dirname(os.path.abspath(args.json)), exist_ok=True)
        with open(args.json, 'w', encoding='utf-8') as fh:
            fh.write(text)
        print('Laporan disimpan ke', args.json)
    else:
        print(text)


if __name__ == '__main__':
    main()
