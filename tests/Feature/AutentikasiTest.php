<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AutentikasiTest extends TestCase
{
    use DataIlustrasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataIlustrasi();
        RateLimiter::clear('ops01|127.0.0.1');
    }

    public function test_login_dengan_username_mengarah_ke_portal_sesuai_role(): void
    {
        $this->post('/login', ['username' => 'ops01', 'password' => 'Ilustrasi#2026'])
            ->assertRedirect(route('portal'));
        $this->get('/portal')->assertRedirect(route('tjsl.dashboard'));

        $this->post('/logout');

        $this->post('/login', ['username' => 'PK5089', 'password' => 'Ilustrasi#2026'])
            ->assertRedirect(route('portal'));
        $this->get('/portal')->assertRedirect(route('mitra.beranda'));
    }

    public function test_login_dikunci_setelah_lima_kali_gagal(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'ops01', 'password' => 'salah'])
                ->assertSessionHasErrors('username');
        }

        $this->post('/login', ['username' => 'ops01', 'password' => 'Ilustrasi#2026'])
            ->assertSessionHasErrors('username');

        // Sisa detik bergantung kecepatan komputer (60, 59, ...), jadi yang diperiksa awal pesannya.
        $this->assertStringStartsWith(
            'Terlalu banyak percobaan login. Coba lagi dalam',
            session('errors')->first('username'),
        );

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $this->pengguna('akt01')->update(['aktif' => false]);

        $this->post('/login', ['username' => 'akt01', 'password' => 'Ilustrasi#2026'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_akun_yang_dinonaktifkan_saat_login_langsung_dikeluarkan(): void
    {
        $user = $this->pengguna('ops01');
        $this->actingAs($user);
        $user->update(['aktif' => false]);

        $this->getJson('/tjsl/notifikasi/ringkas')->assertForbidden();
    }

    public function test_wajib_ganti_password_sebelum_memakai_fitur(): void
    {
        $user = $this->pengguna('PK5089');
        $user->update(['harus_ganti_password' => true]);

        $this->actingAs($user)->get('/mitra')->assertRedirect(route('password.edit'));

        $this->put('/ganti-password', [
            'password_lama' => 'Ilustrasi#2026',
            'password' => 'SandiBaru123',
            'password_confirmation' => 'SandiBaru123',
        ])->assertRedirect(route('portal'));

        $this->assertFalse($user->refresh()->harus_ganti_password);
    }

    public function test_mitra_tidak_bisa_membuka_portal_tjsl_dan_sebaliknya(): void
    {
        $this->actingAs($this->pengguna('PK5089'))
            ->getJson('/tjsl/notifikasi/ringkas')
            ->assertForbidden();

        $this->actingAs($this->pengguna('ops01'))
            ->post('/mitra/kritik-saran', ['jenis' => 'Saran', 'judul' => 'x', 'isi' => 'isi yang cukup panjang'])
            ->assertForbidden();
    }

    public function test_manager_tidak_boleh_memverifikasi_konfirmasi(): void
    {
        $konfirmasi = $this->konfirmasiMenungguTedi();

        $this->actingAs(User::query()->where('username', 'manager01')->firstOrFail())
            ->post("/tjsl/verifikasi/{$konfirmasi->id_konfirmasi}/terima", [
                'no_kontrak' => 'PK5108',
                'referensi_mutasi' => 'REF-MGR-1',
                'tanggal_mutasi' => now()->toDateString(),
            ])
            ->assertForbidden();
    }
}
