<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Lowongan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * White-Box Testing JeeSI (PHPUnit, branch coverage).
 * Semua test memanggil route/controller asli, bukan Eloquent langsung.
 *
 * WB-TS-01  LoginController::prosesLogin()
 * WB-TS-02  Alumni\ProfileController::update()
 * WB-TS-03  Admin\AdminLowonganController::setujuiLowongan() / tolakLowongan()
 * WB-TS-04  Alumni\DashboardController::index()
 * WB-TS-05  Perusahaan\LowonganController::store()
 */
class JeeSIWhiteBoxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // ----------------------------- helper -----------------------------

    private function user(string $role, array $atribut = []): User
    {
        return User::factory()->create(array_merge(['role' => $role], $atribut));
    }

    private function perusahaan(?User $user = null)
    {
        return ($user ?? $this->user('perusahaan'))->perusahaan()->create([
            'nama_perusahaan' => 'PT Teknologi Nusantara',
            'alamat' => 'Jl. Sudirman No. 10, Balikpapan',
            'deskripsi' => 'Perusahaan teknologi informasi',
        ]);
    }

    private function lowongan($perusahaan, string $status, string $posisi = 'Web Developer'): Lowongan
    {
        return $perusahaan->lowongan()->create([
            'posisi' => $posisi, 'deskripsi' => 'Front-End', 'kriteria_kandidat' => 'HTML, CSS',
            'status_verifikasi' => $status, 'catatan_admin' => '',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ------------------------------------------------------------------
    // WB-TS-01  LoginController::prosesLogin()
    // Cabang: kredensial salah (ValidationException) | berhasil (Auth::login + regenerasi sesi)
    // ------------------------------------------------------------------
    public function test_tc_wb_01_01_autentikasi_dan_regenerasi_sesi(): void
    {
        $user = $this->user('alumni', ['username' => 'mahasiswa']);

        // Jalur gagal
        $this->post('/login', ['username' => 'mahasiswa', 'password' => 'salah123'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        // Jalur berhasil
        $this->startSession();
        $idSesiLama = session()->getId();

        $this->post('/login', ['username' => 'mahasiswa', 'password' => 'password'])
            ->assertRedirect(route('alumni.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($idSesiLama, session()->getId());
    }

    // ------------------------------------------------------------------
    // WB-TS-02  Alumni\ProfileController::update()
    // Cabang updateOrCreate(): INSERT jika profil belum ada, UPDATE jika sudah ada
    // ------------------------------------------------------------------
    public function test_tc_wb_02_01_percabangan_update_or_create_profil_alumni(): void
    {
        $user = $this->user('alumni');
        $payload = [
            'nama_lengkap' => 'Desta Rifqi Aunur Rahman', 'nim' => '10241020',
            'program_studi' => 'Informatika', 'pendidikan' => 'S1 Informatika',
            'kompetensi' => 'Laravel, React', 'minat_studi' => 'Back-End Development',
        ];

        // INSERT
        $this->actingAs($user)->put('/alumni/profil', $payload)
            ->assertRedirect(route('alumni.profile.edit'));
        $this->assertDatabaseHas('alumni', ['id_user' => $user->id_user, 'nim' => '10241020']);

        // UPDATE (muat ulang user agar relasi alumni tidak tersimpan sebagai null dari request pertama)
        $user = $user->fresh();
        $this->actingAs($user)->put('/alumni/profil', array_merge($payload, ['kompetensi' => 'Vue, Go']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('alumni', ['id_user' => $user->id_user, 'kompetensi' => 'Vue, Go']);
        $this->assertSame(1, Alumni::where('id_user', $user->id_user)->count());
    }

    // ------------------------------------------------------------------
    // WB-TS-03  AdminLowonganController
    // Cabang: setujuiLowongan() -> approved | tolakLowongan() -> rejected
    // ------------------------------------------------------------------
    public function test_tc_wb_03_01_pengondisian_status_verifikasi_lowongan(): void
    {
        $admin = $this->user('admin');
        $perusahaan = $this->perusahaan();
        $untukDisetujui = $this->lowongan($perusahaan, 'pending');
        $untukDitolak = $this->lowongan($perusahaan, 'pending', 'UI Designer');

        $this->actingAs($admin)->patch(route('admin.verifikasi.setujui', $untukDisetujui))
            ->assertRedirect(route('admin.verifikasi.index'));
        $this->assertDatabaseHas('lowongan', [
            'id_lowongan' => $untukDisetujui->id_lowongan, 'status_verifikasi' => 'approved',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.verifikasi.tolak', $untukDitolak), ['catatan_admin' => 'Deskripsi tidak jelas'])
            ->assertRedirect(route('admin.verifikasi.index'));
        $this->assertDatabaseHas('lowongan', [
            'id_lowongan' => $untukDitolak->id_lowongan, 'status_verifikasi' => 'rejected',
        ]);
    }

    // ------------------------------------------------------------------
    // WB-TS-04  Alumni\DashboardController::index()
    // Query where('status_verifikasi', 'approved'): hanya lowongan terverifikasi yang tampil
    // ------------------------------------------------------------------
    public function test_tc_wb_04_01_query_filter_lowongan_approved(): void
    {
        $perusahaan = $this->perusahaan();
        $this->lowongan($perusahaan, 'approved', 'Backend Dev');
        $this->lowongan($perusahaan, 'pending', 'UI Designer');
        $this->lowongan($perusahaan, 'rejected', 'Data Analyst');

        $alumni = $this->user('alumni');

        $this->actingAs($alumni)->get('/alumni/dashboard')
            ->assertOk()
            ->assertViewHas('lowongan', fn ($daftar) => $daftar->pluck('posisi')->all() === ['Backend Dev']);
    }

    // ------------------------------------------------------------------
    // WB-TS-05  Perusahaan\LowonganController::store()
    // Lowongan baru otomatis berstatus 'pending' (menunggu verifikasi Admin)
    // ------------------------------------------------------------------
    public function test_tc_wb_05_01_lowongan_baru_berstatus_pending(): void
    {
        $user = $this->user('perusahaan');
        $perusahaan = $this->perusahaan($user);

        $this->actingAs($user)->post('/perusahaan/lowongan', [
            'posisi' => 'Web Developer',
            'deskripsi' => 'Lebih fokus di Front-End',
            'kriteria_kandidat' => 'Menguasai HTML, CSS, punya pengalaman',
        ])->assertRedirect(route('perusahaan.lowongan.index'));

        $this->assertDatabaseHas('lowongan', [
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'posisi' => 'Web Developer',
            'status_verifikasi' => 'pending',
        ]);
    }
}
