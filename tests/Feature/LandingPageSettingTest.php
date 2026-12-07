<?php

namespace Tests\Feature;

use App\Models\Dinas;
use App\Models\LandingPageSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LandingPageSettingTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinasA;
    private Dinas $dinasB;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $this->dinasA = Dinas::create([
            'nama' => 'Dinas Pendidikan Garut',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
            'pimpinan_nama' => 'Dr. Pimpinan A',
            'pimpinan_jabatan' => 'KEPALA DINAS',
        ]);

        $this->dinasB = Dinas::create([
            'nama' => 'Dinas Lain',
            'kode_surat' => '421.9/LAIN',
            'kabupaten' => 'Bandung',
            'pimpinan_nama' => 'Dr. Pimpinan B',
            'pimpinan_jabatan' => 'KEPALA DINAS',
        ]);

        $this->superAdmin = User::factory()->create([
            'dinas_id' => $this->dinasA->id,
            'name' => 'Super Admin',
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole('super_admin');
    }

    public function test_update_saves_stats_rata_hari_toggles_login_button_and_blocks_dinas_spoofing(): void
    {
        $setting = LandingPageSetting::create([
            'dinas_id' => $this->dinasA->id,
            'hero_title' => 'Judul Awal',
            'show_login_button' => true,
            'stats_izin_aktif' => 10,
            'stats_proses_bulan_ini' => 5,
            'stats_rata_hari' => 14,
        ]);

        // Uncheck show_login_button (value 0), change stats_rata_hari, attempt dinas_id spoofing
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.landing_page.update'), [
                'dinas_id' => $this->dinasB->id,
                'hero_title' => 'Layanan <span class="text-primary">Digital</span>',
                'stats_izin_aktif' => 120,
                'stats_proses_bulan_ini' => 15,
                'stats_rata_hari' => 7,
                'show_login_button' => '0',
                'faq' => [
                    ['question' => 'Bagaimana cara daftar?', 'answer' => 'Melalui portal resmi.'],
                    ['question' => '   ', 'answer' => ''],
                ],
                'license_types' => [
                    ['title' => 'Izin PKBM', 'icon' => 'school', 'description' => 'Operasional PKBM'],
                    ['title' => '', 'icon' => 'add_card', 'description' => '   '],
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $setting->refresh();
        $this->assertSame($this->dinasA->id, $setting->dinas_id);
        $this->assertFalse($setting->show_login_button);
        $this->assertSame(7, $setting->stats_rata_hari);
        $this->assertSame(120, $setting->stats_izin_aktif);
        $this->assertCount(1, $setting->faq);
        $this->assertSame('Bagaimana cara daftar?', $setting->faq[0]['question']);
        $this->assertCount(1, $setting->license_types);
        $this->assertSame('Izin PKBM', $setting->license_types[0]['title']);
    }

    public function test_sanitizes_hero_title_and_validates_google_maps_embed_against_xss(): void
    {
        // Reject malicious non-Google Maps iframe / script
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.landing_page.update'), [
                'hero_title' => 'Judul Aman',
                'stats_izin_aktif' => 10,
                'stats_proses_bulan_ini' => 2,
                'stats_rata_hari' => 5,
                'google_maps_embed' => '<script>alert("xss")</script><iframe src="https://evil.example.com/embed"></iframe>',
            ])
            ->assertSessionHasErrors('google_maps_embed');

        // Valid Google Maps iframe + XSS attempt in hero_title -> hero_title sanitized, maps rebuilt cleanly
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.landing_page.update'), [
                'hero_title' => 'Portal <span class="text-primary" onclick="alert(1)">Garut</span><script>evil()</script>',
                'stats_izin_aktif' => 10,
                'stats_proses_bulan_ini' => 2,
                'stats_rata_hari' => 5,
                'google_maps_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12" onload="alert(1)"></iframe>',
                'show_login_button' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $setting = LandingPageSetting::where('dinas_id', $this->dinasA->id)->first();
        $this->assertSame('Portal <span class="text-primary">Garut</span>', $setting->hero_title);
        $this->assertStringNotContainsString('onclick', $setting->hero_title);
        $this->assertStringNotContainsString('<script>', $setting->hero_title);

        $this->assertNotNull($setting->google_maps_embed);
        $this->assertStringContainsString('https://www.google.com/maps/embed?pb=!1m18!1m12', $setting->google_maps_embed);
        $this->assertStringNotContainsString('onload', $setting->google_maps_embed);

        // Public landing renders clean <title> without raw <span> tag
        $response = $this->get(route('landing'));
        $response->assertOk();
        $response->assertSee('<title>Portal Garut |', false);
        $response->assertSee('Portal <span class="text-primary">Garut</span>', false);
    }
}
