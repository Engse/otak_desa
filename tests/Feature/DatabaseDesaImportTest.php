<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Resident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Alur import CSV: unggah -> pratinjau (error per baris) -> konfirmasi -> simpan transaksi -> ringkasan.
 * Ditulis tanpa dapat dijalankan (tidak ada PHP di environment pembuat); jalankan pada mesin ber-PHP.
 */
class DatabaseDesaImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'nik,nama,jenis_kelamin,tempat_lahir,tanggal_lahir,agama,pendidikan,pekerjaan,status_kawin,hubungan_keluarga,id_keluarga,rt,rw,dusun';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    private function family(): Family
    {
        $family = Family::create(['no_kk' => '9950000000000001', 'head_name' => 'Kepala Uji', 'address' => 'Jl. Uji', 'rt' => '01', 'rw' => '01', 'dusun' => 'Dusun A']);
        $family->update(['demo_id' => Family::demoIdFor($family->id)]);

        return $family->fresh();
    }

    private function upload(string $csv, string $name = 'penduduk.csv')
    {
        return $this->post(route('staff.database.import.upload'), ['file' => UploadedFile::fake()->createWithContent($name, $csv)]);
    }

    private function mixedCsv(string $kk): string
    {
        return implode("\n", [
            self::HEADER,
            "9900000000008001,Import Satu,L,Sidoarjo,1990-01-02,Islam,SMA/Sederajat,Guru,Kawin,Kepala Keluarga,{$kk},01,01,Dusun A",
            "9900000000008002,Import Dua,P,Surabaya,1992-02-03,Islam,Sarjana (S1),Perawat,Kawin,Istri/Suami,{$kk},01,01,Dusun A",
            "123,NIK Salah,L,Sidoarjo,1990-01-02,Islam,SMA/Sederajat,Guru,Kawin,Anak,{$kk},01,01,Dusun A",
            "9900000000008001,NIK Kembar Dalam Berkas,L,Sidoarjo,1990-01-02,Islam,SMA/Sederajat,Guru,Kawin,Anak,{$kk},01,01,Dusun A",
            '9900000000008005,Keluarga Tidak Ada,L,Sidoarjo,1990-01-02,Islam,SMA/Sederajat,Guru,Kawin,Anak,DEMO-KK-9999,01,01,Dusun A',
            "9900000000008006,RT Berbeda,L,Sidoarjo,1990-01-02,Islam,SMA/Sederajat,Guru,Kawin,Anak,{$kk},03,01,Dusun A",
        ])."\n";
    }

    public function test_only_users_with_import_permission_can_upload(): void
    {
        $kk = $this->family()->demo_id;

        foreach (['staff@penambangan.test', 'administrasi@penambangan.test', 'berita@penambangan.test'] as $email) {
            $this->loginAs($email);
            $this->upload($this->mixedCsv($kk))->assertForbidden();
            $this->get(route('staff.database.import.preview'))->assertForbidden();
            $this->post(route('staff.database.import.commit'))->assertForbidden();
        }
        $this->assertDatabaseCount('residents', 0);
    }

    public function test_preview_flags_each_invalid_row_and_saves_nothing(): void
    {
        $this->loginAs('database@penambangan.test');
        $kk = $this->family()->demo_id;

        $this->upload($this->mixedCsv($kk))->assertRedirect(route('staff.database.import.preview'));

        $this->get(route('staff.database.import.preview'))->assertOk()
            ->assertSee('Import Satu')->assertSee('NIK Salah')
            ->assertViewHas('parsed', fn ($p) => $p['valid'] === 2 && $p['invalid'] === 4 && count($p['rows']) === 6);

        $this->assertDatabaseCount('residents', 0); // pratinjau tidak menyimpan apa pun
    }

    public function test_preview_reports_specific_reasons(): void
    {
        $this->loginAs('database@penambangan.test');
        $kk = $this->family()->demo_id;

        $this->upload($this->mixedCsv($kk));
        $rows = $this->get(route('staff.database.import.preview'))->viewData('parsed')['rows'];

        $reasons = collect($rows)->mapWithKeys(fn ($r) => [$r['data']['name'] => implode(' | ', $r['errors'])]);

        $this->assertSame('', $reasons['Import Satu']);
        $this->assertStringContainsString('NIK', $reasons['NIK Salah']);
        $this->assertStringContainsString('baris 2', $reasons['NIK Kembar Dalam Berkas']);
        $this->assertStringContainsString('DEMO-KK-9999', $reasons['Keluarga Tidak Ada']);
        $this->assertStringContainsString('RT/RW', $reasons['RT Berbeda']);
    }

    public function test_commit_saves_only_valid_rows_in_one_go_and_is_audited(): void
    {
        $this->loginAs('database@penambangan.test');
        $family = $this->family();

        $this->upload($this->mixedCsv($family->demo_id));
        $this->post(route('staff.database.import.commit'))->assertRedirect()->assertSessionHas('success');

        $this->assertSame(2, Resident::count());
        $one = Resident::where('nik', '9900000000008001')->firstOrFail();
        $this->assertSame($family->id, $one->family_id);
        $this->assertSame('needs_verification', $one->data_status);
        $this->assertTrue($one->is_active);
        $this->assertSame(Resident::demoIdFor($one->id), $one->demo_id);
        $this->assertDatabaseMissing('residents', ['nik' => '9900000000008005']);

        $this->assertDatabaseHas('audit_logs', ['module' => 'penduduk', 'action' => 'import']);
        $this->assertEmpty(Storage::disk('local')->allFiles('imports')); // berkas sementara dihapus

        // sesi impor sudah bersih: konfirmasi ulang tidak menggandakan data
        $this->post(route('staff.database.import.commit'))->assertRedirect(route('staff.database.import.form'));
        $this->assertSame(2, Resident::count());
    }

    public function test_cancel_removes_the_temporary_file(): void
    {
        $this->loginAs('database@penambangan.test');
        $this->upload($this->mixedCsv($this->family()->demo_id));
        $this->assertNotEmpty(Storage::disk('local')->allFiles('imports'));

        $this->delete(route('staff.database.import.cancel'))->assertRedirect(route('staff.database.import.form'));

        $this->assertEmpty(Storage::disk('local')->allFiles('imports'));
        $this->get(route('staff.database.import.preview'))->assertRedirect(route('staff.database.import.form'));
    }

    public function test_existing_nik_in_database_is_rejected(): void
    {
        $this->loginAs('database@penambangan.test');
        $family = $this->family();
        Resident::create(['nik' => '9900000000008001', 'name' => 'Sudah Ada', 'gender' => 'L', 'rt' => '01', 'rw' => '01', 'family_id' => $family->id, 'is_active' => true]);

        $this->upload($this->mixedCsv($family->demo_id));
        $this->post(route('staff.database.import.commit'));

        $this->assertSame(1 + 1, Resident::count()); // 'Import Satu' ditolak (NIK ada), hanya 'Import Dua' masuk
        $this->assertDatabaseHas('residents', ['nik' => '9900000000008002']);
    }

    public function test_second_head_of_family_in_file_is_rejected(): void
    {
        $this->loginAs('database@penambangan.test');
        $kk = $this->family()->demo_id;
        $csv = implode("\n", [
            self::HEADER,
            "9900000000008011,Kepala Satu,L,Sidoarjo,1980-01-02,Islam,SMA/Sederajat,Guru,Kawin,Kepala Keluarga,{$kk},01,01,Dusun A",
            "9900000000008012,Kepala Dua,L,Sidoarjo,1981-01-02,Islam,SMA/Sederajat,Guru,Kawin,Kepala Keluarga,{$kk},01,01,Dusun A",
        ])."\n";

        $this->upload($csv);
        $this->get(route('staff.database.import.preview'))->assertViewHas('parsed', fn ($p) => $p['valid'] === 1 && $p['invalid'] === 1);
    }

    public function test_semicolon_delimited_and_bom_files_are_supported(): void
    {
        $this->loginAs('database@penambangan.test');
        $kk = $this->family()->demo_id;
        $csv = "\xEF\xBB\xBF".str_replace(',', ';', self::HEADER)."\n"
            ."9900000000008021;Titik Koma;P;Sidoarjo;1995-05-05;Islam;SMA/Sederajat;Guru;Belum Kawin;Anak;{$kk};01;01;Dusun A\n";

        $this->upload($csv);
        $this->get(route('staff.database.import.preview'))->assertViewHas('parsed', fn ($p) => $p['valid'] === 1 && $p['fatal'] === null);
    }

    public function test_missing_header_columns_are_reported_clearly(): void
    {
        $this->loginAs('database@penambangan.test');

        $this->upload("nik,nama\n9900000000008031,Hanya Dua Kolom\n");

        $this->get(route('staff.database.import.preview'))->assertOk()
            ->assertViewHas('parsed', fn ($p) => $p['fatal'] !== null && str_contains($p['fatal'], 'Kolom wajib'))
            ->assertSee('Kolom wajib');
        $this->post(route('staff.database.import.commit'))->assertRedirect(route('staff.database.import.preview'))->assertSessionHas('error');
        $this->assertDatabaseCount('residents', 0);
    }

    public function test_upload_validates_file_type_and_presence(): void
    {
        $this->loginAs('database@penambangan.test');

        $this->post(route('staff.database.import.upload'), [])->assertSessionHasErrors('file');
        $this->post(route('staff.database.import.upload'), ['file' => UploadedFile::fake()->create('virus.exe', 5, 'application/x-msdownload')])->assertSessionHasErrors('file');
        $this->post(route('staff.database.import.upload'), ['file' => UploadedFile::fake()->create('besar.csv', 2048, 'text/csv')])->assertSessionHasErrors('file'); // > 1 MB
        $this->assertEmpty(Storage::disk('local')->allFiles('imports'));
    }

    public function test_commit_without_upload_is_safe(): void
    {
        $this->loginAs('database@penambangan.test');

        $this->post(route('staff.database.import.commit'))->assertRedirect(route('staff.database.import.form'))->assertSessionHas('error');
        $this->assertDatabaseCount('residents', 0);
    }

    public function test_template_download_matches_the_expected_header(): void
    {
        $this->loginAs('database@penambangan.test');

        $csv = $this->get(route('staff.database.import.template'))->assertOk()->streamedContent();

        $this->assertStringContainsString(self::HEADER, $csv);
        $this->assertStringContainsString('DEMO-KK-0001', $csv);
    }

    public function test_template_itself_passes_validation_when_family_exists(): void
    {
        $this->loginAs('database@penambangan.test');
        $family = Family::create(['no_kk' => '9950000000000009', 'head_name' => 'Kepala Contoh', 'rt' => '01', 'rw' => '01', 'dusun' => 'Dusun A']);
        $family->update(['demo_id' => 'DEMO-KK-0001']); // id demo yang dirujuk berkas contoh

        $csv = $this->get(route('staff.database.import.template'))->streamedContent();
        $this->upload($csv);

        $this->get(route('staff.database.import.preview'))->assertViewHas('parsed', fn ($p) => $p['valid'] === 2 && $p['invalid'] === 0);
    }
}
