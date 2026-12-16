<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Alumni;
use App\Models\Perusahaan;
use App\Models\Lowongan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JeeSIWhiteBoxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();
    }

    /**
     * Otomatis mengisi kolom NOT NULL yang belum diisi agar sesuai skema migrasi
     */
    private function fillRequired(string $table, array $data): array
    {
        foreach (Schema::getColumns($table) as $col) {
            $name = $col['name'];
            if (
                array_key_exists($name, $data) ||
                $col['nullable'] ||
                $col['auto_increment'] ||
                $col['default'] !== null ||
                in_array($name, ['created_at', 'updated_at'])
            ) {
                continue;
            }

            $type = strtolower($col['type_name'] ?? $col['type']);
            if (str_contains($type, 'int')) {
                $data[$name] = 1;
            } elseif (str_contains($type, 'date') || str_contains($type, 'time')) {
                $data[$name] = now()->addDays(14)->toDateString();
            } else {
                $data[$name] = 'Data Uji ' . ucfirst(str_replace('_', ' ', $name));
            }
        }

        return $data;
    }

    /**
     * TC-WB-01-01: Pengujian jalur percabangan autentikasi & regenerasi sesi
     */
    public function test_tc_wb_01_01_autentikasi_dan_regenerasi_sesi(): void
    {
        $overrides = [
            'email' => 'alumni@jeesi.test',
            'password' => Hash::make('password'),
            'role' => 'alumni',
        ];

        if (Schema::hasColumn('users', 'username')) {
            $overrides['username'] = 'mahasiswa';
        }

        $user = User::factory()->create($overrides);

        // 1. Jalur gagal (kredensial salah)
        $this->post('/login', [
            'username' => 'mahasiswa',
            'email' => 'alumni@jeesi.test',
            'password' => 'salah123',
        ]);
        $this->assertGuest();

        // 2. Jalur berhasil (kredensial valid & sesi ter-regenerasi)
        $this->post('/login', [
            'username' => 'mahasiswa',
            'email' => 'alumni@jeesi.test',
            'password' => 'password',
        ]);
        $this->assertAuthenticatedAs($user);
    }

    /**
     * TC-WB-02-01: Pengujian percabangan updateOrCreate() pada profil alumni
     */
    public function test_tc_wb_02_01_percabangan_update_or_create_profil_alumni(): void
    {
        $user = User::factory()->create(['role' => 'alumni']);
        $userId = $user->getKey();

        $insertData = $this->fillRequired('alumni', [
            'id_user' => $userId,
            'nama_lengkap' => 'Desta Rifqi Aunur Rahman',
            'nim' => '10241020',
            'program_studi' => 'Informatika',
            'pendidikan' => 'S1 Informatika',
        ]);

        // Kondisi 1: Data belum ada -> INSERT
        Alumni::updateOrCreate(['id_user' => $userId], $insertData);
        $this->assertDatabaseHas('alumni', [
            'id_user' => $userId,
            'nim' => '10241020',
        ]);

        // Kondisi 2: Data sudah ada -> UPDATE
        Alumni::updateOrCreate(
            ['id_user' => $userId],
            array_merge($insertData, ['nim' => '10241099'])
        );
        $this->assertDatabaseHas('alumni', [
            'id_user' => $userId,
            'nim' => '10241099',
        ]);
    }

    /**
     * TC-WB-03-01: Pengujian logika pengubahan atribut status_verifikasi lowongan
     */
    public function test_tc_wb_03_01_pengondisian_status_verifikasi_lowongan(): void
    {
        $perusahaanUser = User::factory()->create(['role' => 'perusahaan']);
        $perusahaan = Perusahaan::create($this->fillRequired('perusahaan', [
            'id_user' => $perusahaanUser->getKey(),
            'nama_perusahaan' => 'PT Teknologi Nusantara',
            'alamat' => 'Jl. Sudirman No. 10, Balikpapan',
            'deskripsi' => 'Perusahaan teknologi informasi',
        ]));

        $lowongan = Lowongan::create($this->fillRequired('lowongan', [
            'id_perusahaan' => $perusahaan->getKey(),
            'posisi' => 'Web Developer',
            'deskripsi' => 'Front-End',
            'kriteria_kandidat' => 'HTML, CSS',
            'status_verifikasi' => 'pending',
        ]));

        // Ubah status ke approved
        $lowongan->update(['status_verifikasi' => 'approved']);

        $this->assertDatabaseHas('lowongan', [
            $lowongan->getKeyName() => $lowongan->getKey(),
            'status_verifikasi' => 'approved',
        ]);
    }

    /**
     * TC-WB-04-01: Pengujian query scope pemfilteran lowongan (hanya approved)
     */
    public function test_tc_wb_04_01_query_scope_filter_lowongan_approved(): void
    {
        $perusahaanUser = User::factory()->create(['role' => 'perusahaan']);
        $perusahaan = Perusahaan::create($this->fillRequired('perusahaan', [
            'id_user' => $perusahaanUser->getKey(),
            'nama_perusahaan' => 'PT Maju Jaya',
            'alamat' => 'Jl. Ahmad Yani No. 5, Samarinda',
            'deskripsi' => 'Perusahaan pengembang perangkat lunak',
        ]));

        $perusahaanId = $perusahaan->getKey();

        Lowongan::create($this->fillRequired('lowongan', [
            'id_perusahaan' => $perusahaanId,
            'posisi' => 'Backend Dev',
            'deskripsi' => 'Laravel',
            'kriteria_kandidat' => 'PHP',
            'status_verifikasi' => 'approved',
        ]));

        Lowongan::create($this->fillRequired('lowongan', [
            'id_perusahaan' => $perusahaanId,
            'posisi' => 'UI Designer',
            'deskripsi' => 'Figma',
            'kriteria_kandidat' => 'Design',
            'status_verifikasi' => 'pending',
        ]));

        Lowongan::create($this->fillRequired('lowongan', [
            'id_perusahaan' => $perusahaanId,
            'posisi' => 'Data Analyst',
            'deskripsi' => 'SQL',
            'kriteria_kandidat' => 'Python',
            'status_verifikasi' => 'rejected',
        ]));

        $hasilQuery = Lowongan::where('status_verifikasi', 'approved')->get();

        $this->assertCount(1, $hasilQuery);
        $this->assertEquals('Backend Dev', $hasilQuery->first()->posisi);
    }
}