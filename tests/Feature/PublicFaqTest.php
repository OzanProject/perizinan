<?php

namespace Tests\Feature;

use App\Models\Dinas;
use App\Models\LandingPageSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicFaqTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;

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
    }

    public function test_faq_renders_sanitized_items_json_ld_search_and_normalized_whatsapp(): void
    {
        LandingPageSetting::create([
            'dinas_id' => $this->dinas->id,
            'faq_title' => 'PUSAT BANTUAN',
            'faq_subtitle' => 'Pertanyaan Umum Perizinan',
            'contact_phone' => '0812-3456-7890',
            'contact_email' => 'layanan@garut.go.id',
            'contact_address' => 'Jl. Pembangunan No. 179 Garut',
            'faq' => [
                [
                    'question' => 'Bagaimana cara mengajukan izin PKBM?',
                    'answer' => "1. Masuk akun lembaga.\n2. Pilih jenis izin dan unggah berkas.",
                ],
                [
                    'question' => 'Berapa lama proses verifikasi?',
                    'answer' => 'Estimasi 14 hari kerja sejak berkas lengkap.',
                ],
                // Entry rusak/kosong harus diabaikan dengan aman tanpa 500
                ['question' => '', 'answer' => 'Tanpa pertanyaan'],
                ['question' => 'Tanpa jawaban'],
            ],
        ]);

        // Halaman utama FAQ
        $this->get(route('landing.faq'))
            ->assertOk()
            ->assertSee('Bagaimana cara mengajukan izin PKBM?')
            ->assertSee('Berapa lama proses verifikasi?')
            ->assertDontSee('Tanpa pertanyaan')
            ->assertDontSee('Tanpa jawaban')
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('aria-controls="faq-1-panel"', false)
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('mailto:layanan@garut.go.id', false);

        // Pencarian server-side ?q=
        $this->get(route('landing.faq', ['q' => 'verifikasi']))
            ->assertOk()
            ->assertSee('Berapa lama proses verifikasi?')
            ->assertDontSee('Bagaimana cara mengajukan izin PKBM?');

        // Pencarian kosong
        $this->get(route('landing.faq', ['q' => 'kata-tidak-ada-xyz']))
            ->assertOk()
            ->assertSee('Pertanyaan Tidak Ditemukan');
    }

    public function test_faq_hides_broken_whatsapp_and_invalid_email_links(): void
    {
        LandingPageSetting::create([
            'dinas_id' => $this->dinas->id,
            'contact_phone' => '1-800-PKBM-LICENSE',
            'contact_email' => 'bukan-email-valid',
            'faq' => [
                [
                    'question' => 'Apakah layanan gratis?',
                    'answer' => 'Ya, seluruh pengajuan daring tidak dipungut biaya.',
                ],
            ],
        ]);

        $this->get(route('landing.faq'))
            ->assertOk()
            ->assertSee('Apakah layanan gratis?')
            ->assertDontSee('https://wa.me/', false)
            ->assertDontSee('mailto:', false);
    }
}
