#!/usr/bin/env bash
# Smoke test endpoint penting Otak Desa (butuh server berjalan: php artisan serve).
#   scripts/demo-check.sh [BASE_URL]        # default http://127.0.0.1:8000
# Memeriksa: halaman publik, login Kades, dashboard, CMS berita (buat -> terbit -> tampil di warga),
# AI Desa (jawaban + "tidak ditemukan"), draft berita AI, API, sitemap/robots, dan proteksi akses.
set -u
BASE="${1:-http://127.0.0.1:8000}"
JAR="$(mktemp)"; trap 'rm -f "$JAR"' EXIT
PASS=0; FAIL=0

ok()   { PASS=$((PASS+1)); printf '  \033[32m✔\033[0m %s\n' "$1"; }
bad()  { FAIL=$((FAIL+1)); printf '  \033[31m✘\033[0m %s\n' "$1"; }
code() { curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$@"; }
body() { curl -s -b "$JAR" -c "$JAR" "$@"; }
expect() { # nama status url [opsi curl...]
  local name="$1" want="$2" url="$3"; shift 3
  local got; got=$(code "$@" "$BASE$url")
  [ "$got" = "$want" ] && ok "$name ($got)" || bad "$name — diharapkan $want, dapat $got"
}
contains() { # nama teks <<< isi
  local name="$1" needle="$2" text; text=$(cat)
  case "$text" in *"$needle"*) ok "$name";; *) bad "$name — tidak memuat: $needle";; esac
}

echo "== Halaman publik =="
for p in / /berita /dokumen /layanan /layanan/ajukan /layanan/status /pengaduan /pengaduan/status /agenda /galeri /ai-desa \
         /statistik/penduduk /statistik/pelayanan /statistik/pembangunan /sakip/2026 /halaman/ppid/profil-ppid /halaman/zona-integritas/anti-korupsi \
         "/cari?q=jalan" /sitemap.xml /robots.txt; do
  expect "GET $p" 200 "$p"
done
expect "404 kustom" 404 /halaman-tidak-ada

echo "== Proteksi akses =="
expect "dashboard staff tanpa login dialihkan" 302 /staff/dashboard
expect "kades dashboard tanpa login dialihkan" 302 /kades/dashboard

echo "== Login Kades =="
TOKEN=$(body "$BASE/" | grep -o 'name="csrf-token" content="[^"]*"' | head -1 | sed 's/.*content="//;s/"$//')
[ -n "$TOKEN" ] && ok "CSRF token ditemukan" || bad "CSRF token tidak ditemukan"
got=$(code -X POST -d "_token=$TOKEN" -d "email=kades@penambangan.test" -d "password=password" "$BASE/staff-login")
[ "$got" = "302" ] && ok "login kades (302)" || bad "login kades — $got"
for p in /kades/dashboard /staff/dashboard /staff/berita /staff/berita/create /staff/media /staff/knowledge /staff/ai-desa /staff/pelayanan \
         /staff/arsip /staff/kantor/pengaduan /staff/monitoring /staff/monitoring/anggaran /staff/data-science /staff/audit-log /staff/notifikasi; do
  expect "GET $p" 200 "$p"
done
body "$BASE/kades/dashboard" | contains "AI Insight di dashboard Kades" "AI Insight"

echo "== CMS berita: buat -> terbitkan -> tampil di website warga =="
TOKEN=$(body "$BASE/staff/berita/create" | grep -o 'name="csrf-token" content="[^"]*"' | head -1 | sed 's/.*content="//;s/"$//')
CAT=$(body "$BASE/staff/berita/create" | grep -o '<option value="[0-9]\+"' | head -1 | grep -o '[0-9]\+')
TITLE="Uji Otomatis demo-check $(date +%s)"
got=$(code -X POST --data-urlencode "_token=$TOKEN" --data-urlencode "title=$TITLE" --data-urlencode "category_id=$CAT" \
      --data-urlencode "content=<p>Berita uji otomatis dari skrip demo-check.</p>" --data-urlencode "action=publish" "$BASE/staff/berita")
[ "$got" = "302" ] && ok "berita dibuat & diterbitkan (302)" || bad "buat berita — $got"
body "$BASE/berita" | contains "berita muncul di daftar publik" "$TITLE"

echo "== AI Desa =="
reply=$(body -X POST -H "Content-Type: application/json" -H "Accept: application/json" -H "X-CSRF-TOKEN: $TOKEN" \
        -d '{"message":"Berapa anggaran pembangunan jalan?"}' "$BASE/api/ai-chat")
echo "$reply" | contains "jawaban memuat angka dari dokumen" "350.000.000"
echo "$reply" | contains "jawaban menyertakan sumber" '"sources":[{'
nf=$(body -X POST -H "Content-Type: application/json" -H "Accept: application/json" -H "X-CSRF-TOKEN: $TOKEN" \
     -d '{"message":"Siapa presiden Amerika Serikat?"}' "$BASE/api/ai-chat")
echo "$nf" | contains "pertanyaan di luar dokumen -> tidak ditemukan" "Saya tidak menemukan informasi tersebut pada dokumen yang tersedia."
draft=$(body -X POST -H "Content-Type: application/json" -H "Accept: application/json" -H "X-CSRF-TOKEN: $TOKEN" \
        -d '{"activity":"Kerja bakti RT 02","location":"RT 02"}' "$BASE/staff/berita/ai-draft")
echo "$draft" | contains "draft berita AI dibuat" '"ok":true'

echo "== API publik =="
for p in /api/news /api/documents /api/programs /api/statistics; do expect "GET $p" 200 "$p" -H "Accept: application/json"; done

echo
echo "Hasil: $PASS lulus, $FAIL gagal"
[ "$FAIL" -eq 0 ]
