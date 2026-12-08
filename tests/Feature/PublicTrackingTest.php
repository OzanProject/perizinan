<?php

namespace Tests\Feature;

use App\Enums\PerizinanStatus;
use App\Models\Dinas;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\PerizinanDiscussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicTrackingTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private Lembaga $lembaga;
    private JenisPerizinan $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Garut',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
            'pimpinan_nama' => 'Dr. Pimpinan',
            'pimpinan_jabatan' => 'KEPALA DINAS',
        ]);

        $this->lembaga = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM Harapan Bangsa',
            'npsn' => 'P9901234',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Tarogong Kidul',
            'alamat' => 'Jl. Pembangunan No. 1',
        ]);

        $this->jenis = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 5,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);
    }

    public function test_lacak_status_page_renders_without_swal_and_prefills_query(): void
    {
        $this->get(route('landing.track', ['q' => 'P9901234']))
            ->assertOk()
            ->assertSee('Pantau Status')
            ->assertSee('value="P9901234"', false)
            ->assertDontSee('Swal.fire');
    }

    public function test_track_validates_minimum_length_and_blocks_short_enumeration(): void
    {
        $this->getJson(route('track.check'))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->getJson(route('track.check', ['id' => 'ab']))
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_track_hides_drafts_and_never_leaks_internal_notes_or_discussions(): void
    {
        $staff = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'name' => 'Petugas Rahasia Internal',
            'is_active' => true,
        ]);

        // Draft tidak boleh muncul di publik
        Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $this->jenis->id,
            'status' => PerizinanStatus::DRAFT->value,
        ]);

        // Pengajuan perbaikan dengan catatan internal & diskusi internal
        $revision = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $this->jenis->id,
            'status' => PerizinanStatus::PERBAIKAN->value,
            'catatan_verifikator' => 'RAHASIA: KTP ketua buram dan NPWP tidak cocok',
        ]);

        PerizinanDiscussion::create([
            'perizinan_id' => $revision->id,
            'user_id' => $staff->id,
            'message' => 'DISKUSI PRIVAT: Tolong kirim ulang scan KTP asli',
        ]);

        $response = $this->getJson(route('track.check', ['id' => 'P9901234']))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'total' => 1,
            ]);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame($revision->id, $data[0]['id']);
        $this->assertSame(PerizinanStatus::PERBAIKAN->value, $data[0]['status_code']);
        $this->assertNull($data[0]['latest_discussion']);
        $this->assertNull($data[0]['verify_url']);
        $this->assertNull($data[0]['nomor_surat']);

        // Pastikan tidak ada kebocoran teks rahasia di seluruh body JSON
        $rawBody = $response->getContent();
        $this->assertStringNotContainsString('RAHASIA:', $rawBody);
        $this->assertStringNotContainsString('DISKUSI PRIVAT', $rawBody);
        $this->assertStringNotContainsString('Petugas Rahasia Internal', $rawBody);
    }

    public function test_track_supports_explicit_request_id_nomor_surat_and_verify_url_when_ready(): void
    {
        $issued = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $this->jenis->id,
            'status' => PerizinanStatus::SELESAI->value,
            'nomor_surat' => '421.9/0099/DISDIK/2026',
            'document_hash' => str_repeat('a', 64),
        ]);

        // Cari dengan format #ID eksplisit (meski < 3 karakter)
        $this->getJson(route('track.check', ['id' => '#' . $issued->id]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $issued->id)
            ->assertJsonPath('data.0.is_ready', true)
            ->assertJsonPath('data.0.nomor_surat', '421.9/0099/DISDIK/2026')
            ->assertJsonPath('data.0.verify_url', route('perizinan.verify', str_repeat('a', 64)));

        // Cari dengan nomor surat
        $this->getJson(route('track.check', ['id' => '0099/DISDIK']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $issued->id);

        // Tidak ditemukan -> 404 JSON bersih
        $this->getJson(route('track.check', ['id' => 'NPSN-TIDAK-ADA']))
            ->assertNotFound()
            ->assertJson([
                'success' => false,
                'data' => [],
            ]);
    }
}
