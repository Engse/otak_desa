# Smoke test Otak Desa untuk Windows PowerShell (server harus berjalan: php artisan serve).
#   powershell -ExecutionPolicy Bypass -File scripts\demo-check.ps1 [-Base http://127.0.0.1:8000]
param([string]$Base = "http://127.0.0.1:8000")
$ErrorActionPreference = "Continue"
$pass = 0; $fail = 0
$session = New-Object Microsoft.PowerShell.Commands.WebRequestSession

function Check($name, $ok) { if ($ok) { $script:pass++; Write-Host "  [OK]   $name" -ForegroundColor Green } else { $script:fail++; Write-Host "  [GAGAL] $name" -ForegroundColor Red } }
function Get-Status($path, $maxRedirect = 0) {
    try { (Invoke-WebRequest -Uri "$Base$path" -WebSession $session -MaximumRedirection $maxRedirect -UseBasicParsing -ErrorAction Stop).StatusCode }
    catch { if ($_.Exception.Response) { [int]$_.Exception.Response.StatusCode } else { 0 } }
}

Write-Host "== Halaman publik =="
foreach ($p in "/", "/berita", "/dokumen", "/layanan", "/layanan/ajukan", "/pengaduan", "/agenda", "/galeri", "/ai-desa", "/statistik/penduduk", "/sakip/2026", "/halaman/ppid/profil-ppid", "/cari?q=jalan", "/sitemap.xml", "/robots.txt") {
    Check "GET $p" ((Get-Status $p) -eq 200)
}
Check "404 kustom" ((Get-Status "/halaman-tidak-ada") -eq 404)
Check "dashboard staff tanpa login dialihkan" ((Get-Status "/staff/dashboard") -eq 302)

Write-Host "== Login Kades =="
$home = Invoke-WebRequest -Uri "$Base/" -WebSession $session -UseBasicParsing
$token = [regex]::Match($home.Content, 'name="csrf-token" content="([^"]+)"').Groups[1].Value
Check "CSRF token ditemukan" ($token.Length -gt 10)
try {
    Invoke-WebRequest -Uri "$Base/staff-login" -Method Post -WebSession $session -MaximumRedirection 0 -UseBasicParsing -ErrorAction Stop `
        -Body @{ _token = $token; email = "kades@penambangan.test"; password = "password" } | Out-Null
} catch { }
foreach ($p in "/kades/dashboard", "/staff/dashboard", "/staff/berita", "/staff/berita/create", "/staff/media", "/staff/knowledge", "/staff/ai-desa", "/staff/pelayanan", "/staff/data-science", "/staff/audit-log") {
    Check "GET $p" ((Get-Status $p) -eq 200)
}

Write-Host "== AI Desa =="
$page = Invoke-WebRequest -Uri "$Base/staff/berita/create" -WebSession $session -UseBasicParsing
$token = [regex]::Match($page.Content, 'name="csrf-token" content="([^"]+)"').Groups[1].Value
$headers = @{ "X-CSRF-TOKEN" = $token; "Accept" = "application/json" }
$ai = Invoke-RestMethod -Uri "$Base/api/ai-chat" -Method Post -WebSession $session -Headers $headers -ContentType "application/json" -Body '{"message":"Berapa anggaran pembangunan jalan?"}'
Check "jawaban memuat angka dari dokumen" ($ai.reply -like "*350.000.000*")
Check "jawaban menyertakan sumber" ($ai.sources.Count -ge 1)
$nf = Invoke-RestMethod -Uri "$Base/api/ai-chat" -Method Post -WebSession $session -Headers $headers -ContentType "application/json" -Body '{"message":"Siapa presiden Amerika Serikat?"}'
Check "pertanyaan di luar dokumen -> tidak ditemukan" ($nf.found -eq $false)

Write-Host "== API publik =="
foreach ($p in "/api/news", "/api/documents", "/api/programs", "/api/statistics") { Check "GET $p" ((Get-Status $p) -eq 200) }

Write-Host ""
Write-Host "Hasil: $pass lulus, $fail gagal"
if ($fail -gt 0) { exit 1 }
