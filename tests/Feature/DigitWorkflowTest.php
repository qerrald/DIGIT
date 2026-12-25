<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\StudentReportController;
use App\Models\ActivityPortfolio;
use App\Models\Development;
use App\Models\Student;
use App\Models\StudentReport;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DigitWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private string $tinyPng;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->tinyPng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );
    }

    private function fakePng(string $name = 'karya.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $this->tinyPng);
    }

    public function test_public_pages_and_guest_redirects(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('TK Telkom Mojokerto');
        $this->get('/login')->assertStatus(200)
            ->assertDontSee('Akses cepat akun demo')
            ->assertDontSee('parent-role-wrap');
        $this->get('/daftar')->assertStatus(200);

        $this->get('/dashboard-admin')->assertRedirect('/login');
        $this->get('/dashboard-guru')->assertRedirect('/login');
        $this->get('/dashboard-ortu')->assertRedirect('/login');
        $this->get('/dashboard-kepsek')->assertRedirect('/login');
        $this->get('/kelola-akun')->assertRedirect('/login');

        $this->getJson('/api/bootstrap')->assertStatus(401);
    }

    public function test_login_lockout_after_three_failures_and_admin_unlock(): void
    {
        for ($i = 1; $i <= 2; $i++) {
            $this->postJson('/api/auth/login', [
                'identifier' => 'rina.wulandari',
                'password' => 'salah-terus',
            ])->assertStatus(422);
        }

        /* Percobaan gagal ke-3 -> 423 Locked selama 15 menit (ST-4 / P-SPEC 1.1) */
        $this->postJson('/api/auth/login', [
            'identifier' => 'rina.wulandari',
            'password' => 'salah-terus',
        ])->assertStatus(423);

        /* Meskipun password benar, tetap terkunci sebelum 15 menit atau dibuka Admin */
        $this->postJson('/api/auth/login', [
            'identifier' => 'rina.wulandari',
            'password' => 'guru123',
        ])->assertStatus(423);

        /* Login Admin lalu buka kunci akun Guru */
        $this->postJson('/api/auth/login', [
            'identifier' => 'budi.santoso',
            'password' => 'admin123',
        ])->assertStatus(200)->assertJsonPath('redirect', '/dashboard-admin');

        $this->postJson('/api/accounts/2/unlock')->assertStatus(200);
        $this->postJson('/api/auth/logout')->assertStatus(200);

        /* Guru kini dapat login kembali dan failed_attempts ter-reset */
        $this->postJson('/api/auth/login', [
            'identifier' => 'rina.wulandari',
            'password' => 'guru123',
        ])->assertStatus(200)->assertJsonPath('redirect', '/dashboard-guru');

        $guru = User::find(2);
        $this->assertSame(0, $guru->failed_attempts);
        $this->assertNull($guru->locked_until);
    }

    public function test_self_registration_requires_admin_approval_for_all_roles(): void
    {
        /* Role Admin (1) dilarang mendaftar mandiri */
        $this->postJson('/api/auth/register', [
            'role_id' => 1,
            'full_name' => 'Admin Palsu',
            'username' => 'fakeadmin',
            'email' => 'fake@tk-telkom.local',
            'password' => 'rahasia123',
        ])->assertStatus(422);

        /* Pendaftaran Orang Tua dengan NIS & tanggal lahir salah ditolak */
        $this->postJson('/api/auth/register', [
            'role_id' => 3,
            'full_name' => 'Bapak Bima',
            'username' => 'ortu_bima',
            'email' => 'bima.ortu@tk-telkom.local',
            'password' => 'rahasia123',
            'password2' => 'rahasia123',
            'nis' => '1002',
            'dob' => '2019-01-01',
            'relationship' => 'father',
        ])->assertStatus(422);

        /* Pendaftaran Orang Tua valid -> status PENDING (Keputusan A1) + student_guardians terbuat */
        $res = $this->postJson('/api/auth/register', [
            'role_id' => 3,
            'full_name' => 'Bapak Bima',
            'username' => 'ortu_bima',
            'email' => 'bima.ortu@tk-telkom.local',
            'password' => 'rahasia123',
            'password2' => 'rahasia123',
            'nis' => '1002',
            'dob' => '2020-07-02',
            'relationship' => 'father',
        ])->assertStatus(201);

        $parent = User::where('username', 'ortu_bima')->firstOrFail();
        $this->assertSame('pending', $parent->status);
        $this->assertTrue(Student::findOrFail(2)->hasGuardian((int) $parent->user_id));

        /* Belum bisa login sebelum disetujui Admin */
        $this->postJson('/api/auth/login', [
            'identifier' => 'ortu_bima',
            'password' => 'rahasia123',
        ])->assertStatus(403);

        /* Admin menyetujui akun orang tua */
        $this->actingAs(User::find(1))
            ->postJson('/api/accounts/' . $parent->user_id . '/status', ['status' => 'active'])
            ->assertStatus(200);

        /* Kini dapat login ke dashboard orang tua cukup dengan username + sandi */
        auth()->logout();
        $this->postJson('/api/auth/login', [
            'identifier' => 'ortu_bima',
            'password' => 'rahasia123',
        ])->assertStatus(200)->assertJsonPath('redirect', '/dashboard-ortu');
    }

    public function test_admin_guard_last_admin_and_forced_password_change(): void
    {
        $admin = User::find(1);

        /* Tidak boleh menonaktifkan Admin aktif terakhir */
        $this->actingAs($admin)
            ->postJson('/api/accounts/1/status', ['status' => 'inactive'])
            ->assertStatus(422);

        /* Buat akun Guru baru -> must_change_password = true */
        $create = $this->actingAs($admin)->postJson('/api/accounts', [
            'role_id' => 2,
            'full_name' => 'Bu Maya',
            'username' => 'maya',
            'email' => 'maya@tk-telkom.local',
            'password' => 'awal123',
            'status' => 'active',
        ])->assertStatus(201);

        $maya = User::find($create->json('user_id'));
        $this->assertTrue($maya->must_change_password);

        /* Login sebagai Bu Maya -> diarahkan ke /ubah-sandi dan diblokir akses dashboard */
        auth()->logout();
        $this->postJson('/api/auth/login', [
            'identifier' => 'maya',
            'password' => 'awal123',
        ])->assertStatus(200)->assertJsonPath('redirect', '/ubah-sandi');

        $this->get('/dashboard-guru')->assertRedirect('/ubah-sandi');

        /* Ubah sandi wajib */
        $this->postJson('/api/auth/change-password', [
            'current' => 'awal123',
            'baru' => 'baru1234',
            'konfirmasi' => 'baru1234',
        ])->assertStatus(200)->assertJsonPath('redirect', '/dashboard-guru');

        $this->assertFalse(User::find($maya->user_id)->must_change_password);
    }

    public function test_student_crud_photo_upload_and_delete_guard_with_student_reports(): void
    {
        Storage::fake('public');
        $admin = User::find(1);

        /* Tambah siswa baru dengan foto */
        $create = $this->actingAs($admin)->post('/api/students', [
            'full_name' => 'Dafa Nugraha',
            'student_number' => '1009',
            'class_name' => 'TK A',
            'birth_date' => '2020-05-10',
            'gender' => 'male',
            'status' => 'active',
            'photo' => $this->fakePng('dafa.png'),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $sid = $create->json('student_id');
        $student = Student::findOrFail($sid);
        $this->assertStringStartsWith('/storage/students/', $student->photo_url);

        /* Buat 1 student_report untuk Dafa (tanpa dev/att/portfolio) -> hapus HARUS ditolak! */
        StudentReport::create([
            'student_id' => $sid,
            'teacher_id' => 2,
            'class_name' => 'TK A',
            'semester' => StudentReportController::currentSemester(),
            'status' => 'draft',
            'scores' => ['Bahasa' => 8],
            'snapshot' => [],
        ]);

        $this->actingAs($admin)
            ->deleteJson('/api/students/' . $sid)
            ->assertStatus(422);

        /* Hapus student_report, kini siswa dapat dihapus dan foto ikut terhapus */
        StudentReport::where('student_id', $sid)->delete();
        $photoRel = substr($student->photo_url, strlen('/storage/'));
        Storage::disk('public')->assertExists($photoRel);

        $this->actingAs($admin)
            ->deleteJson('/api/students/' . $sid)
            ->assertStatus(200);

        $this->assertNull(Student::find($sid));
        Storage::disk('public')->assertMissing($photoRel);
    }

    public function test_teacher_attendance_development_and_strict_principal_verification(): void
    {
        $guru = User::find(2);
        $kepsek = User::find(4);

        /* Guru belum pilih kelas -> redirect ke /dashboard-guru saat akses /absensi */
        $this->actingAs($guru)->get('/absensi')->assertRedirect('/dashboard-guru');

        /* Pilih kelas TK A */
        $this->actingAs($guru)
            ->postJson('/api/auth/teacher-class', ['teacher_class' => 'TK A'])
            ->assertStatus(200);
        $guru->refresh();

        /* Batch Roll-Call upsert (P-SPEC 4.2) */
        $today = now()->toDateString();
        $this->actingAs($guru)->postJson('/api/attendance/batch', [
            'attendance_date' => $today,
            'items' => [
                ['student_id' => 1, 'attendance_status' => 'present', 'notes' => ''],
                ['student_id' => 2, 'attendance_status' => 'excused', 'notes' => 'Izin keluarga'],
            ],
        ])->assertStatus(200);

        /* Input perkembangan baru -> status pending */
        $devRes = $this->actingAs($guru)->postJson('/api/development', [
            'student_id' => 1,
            'record_date' => $today,
            'development_aspect' => 'Kognitif',
            'assessment' => 'Mampu membilang benda 1 sampai 10 secara mandiri.',
        ])->assertStatus(201);
        $devId = $devRes->json('development_id');

        /* Kepsek meminta revisi tanpa catatan -> ditolak */
        $this->actingAs($kepsek)->postJson("/api/development/{$devId}/verify", [
            'decision' => 'revision',
            'revision_note' => '',
        ])->assertStatus(422);

        /* Kepsek meminta revisi dengan catatan -> berhasil */
        $this->actingAs($kepsek)->postJson("/api/development/{$devId}/verify", [
            'decision' => 'revision',
            'revision_note' => 'Mohon tambahkan konteks media belajar.',
        ])->assertStatus(200);

        /* Verifikasi ulang item yang bukan pending -> ditolak ketat (Keputusan A4) */
        $this->actingAs($kepsek)->postJson("/api/development/{$devId}/verify", [
            'decision' => 'approved',
        ])->assertStatus(422);

        /* Guru memperbaiki catatan -> status otomatis kembali pending */
        $this->actingAs($guru)->putJson("/api/development/{$devId}", [
            'student_id' => 1,
            'record_date' => $today,
            'development_aspect' => 'Kognitif',
            'assessment' => 'Mampu membilang balok kayu 1 sampai 10 secara mandiri.',
        ])->assertStatus(200);
        $this->assertSame('pending', Development::find($devId)->verification_status);

        /* Kepsek kini menyetujui */
        $this->actingAs($kepsek)->postJson("/api/development/{$devId}/verify", [
            'decision' => 'approved',
        ])->assertStatus(200);
        $this->assertSame('approved', Development::find($devId)->verification_status);
    }

    public function test_portfolio_upload_xor_verification_and_two_way_discussion(): void
    {
        Storage::fake('public');
        $guru = User::find(2);
        $guru->update(['teacher_class' => 'TK A']);
        $ortu = User::find(3);
        $kepsek = User::find(4);

        /* File non-gambar ditolak (Keputusan A3: khusus gambar maks 5 MB) */
        $this->actingAs($guru)->post('/api/portfolios', [
            'activity_id' => 1,
            'title' => 'PDF Tidak Valid',
            'description' => 'Seharusnya ditolak',
            'target' => 'student',
            'student_id' => 1,
            'file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        /* Upload gambar valid untuk Aisyah (student_id=1) */
        $res = $this->actingAs($guru)->post('/api/portfolios', [
            'activity_id' => 1,
            'title' => 'Lukisan Bunga Matahari',
            'description' => 'Aisyah memadukan warna kuning dan hijau.',
            'target' => 'student',
            'student_id' => 1,
            'file' => $this->fakePng('bunga.png'),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $pid = $res->json('portfolio_id');
        $por = ActivityPortfolio::portfolios()->findOrFail($pid);
        $this->assertSame('pending', $por->verification_status);
        $this->assertNull($por->class_name);
        $this->assertStringStartsWith('/storage/portfolios/', $por->file_path);

        /* Orang Tua tidak boleh berkomentar saat karya masih pending */
        $this->actingAs($ortu)->postJson("/api/portfolios/{$pid}/comments", [
            'body' => 'Belum diverifikasi',
        ])->assertStatus(403);

        /* Kepala Sekolah menyetujui karya */
        $this->actingAs($kepsek)->postJson("/api/portfolios/{$pid}/verify", [
            'decision' => 'approved',
        ])->assertStatus(200);

        /* Diskusi 2 Arah (P-SPEC 5.6): Orang Tua memulai diskusi PERTAMA saat 0 komentar */
        $c1 = $this->actingAs($ortu)->postJson("/api/portfolios/{$pid}/comments", [
            'body' => 'MasyaAllah bagus sekali lukisan Aisyah!',
        ])->assertStatus(201);
        $rootId = $c1->json('comment_id');

        /* Guru membalas komentar Orang Tua */
        $c2 = $this->actingAs($guru)->postJson("/api/portfolios/{$pid}/comments", [
            'body' => 'Terima kasih Ibu Sari, Aisyah sangat antusias hari ini.',
            'parent_id' => $rootId,
            'reply_to_name' => 'Ibu Sari Dewi',
        ])->assertStatus(201);

        /* Orang Tua membalas balik pesan Guru (tetap terjaga ke root thread) */
        $c3 = $this->actingAs($ortu)->postJson("/api/portfolios/{$pid}/comments", [
            'body' => 'Terima kasih banyak Bu Rina atas bimbingannya!',
            'parent_id' => $c2->json('comment_id'),
            'reply_to_name' => 'Bu Rina Wulandari',
        ])->assertStatus(201);

        $por->refresh();
        $c3Record = collect($por->commentPayloads())->firstWhere('comment_id', $c3->json('comment_id'));
        $this->assertNotNull($c3Record);
        $this->assertSame($rootId, $c3Record['parent_id']);

        /* Kepala Sekolah tidak memiliki akses mengirim komentar */
        $this->actingAs($kepsek)->postJson("/api/portfolios/{$pid}/comments", [
            'body' => 'Kepsek tidak boleh komentar',
        ])->assertStatus(403);

        /* Hapus portofolio -> file fisik dan seluruh komentar ikut terhapus */
        $rel = substr($por->file_path, strlen('/storage/'));
        $this->actingAs($guru)->deleteJson("/api/portfolios/{$pid}")->assertStatus(200);
        Storage::disk('public')->assertMissing($rel);
        $this->assertNull(ActivityPortfolio::portfolios()->find($pid));
    }

    public function test_semester_report_workflow_and_parent_data_isolation(): void
    {
        $guru = User::find(2);
        $guru->update(['teacher_class' => 'TK A']);
        $ortu = User::find(3);
        $kepsek = User::find(4);
        $semester = StudentReportController::currentSemester();

        $scores = [
            'Agama & Moral' => 8,
            'Kognitif' => 9,
            'Bahasa' => 9,
            'Motorik Kasar' => 8,
            'Motorik Halus' => 8,
            'Sosial-Emosional' => 9,
            'Seni' => 10,
        ];

        /* Simpan draft Aisyah (student_id=1), Bima (student_id=2) belum diisi */
        $r1 = $this->actingAs($guru)->postJson('/api/reports/draft', [
            'student_id' => 1,
            'semester' => $semester,
            'scores' => $scores,
        ])->assertStatus(200);
        $rep1Id = $r1->json('report_id');

        /* Ajukan kelas -> HARUS gagal karena Bima belum punya draft */
        $this->actingAs($guru)->postJson('/api/reports/submit-class', [
            'semester' => $semester,
        ])->assertStatus(422);

        /* Simpan draft Bima (student_id=2) -> kini ajukan kelas berhasil */
        $this->actingAs($guru)->postJson('/api/reports/draft', [
            'student_id' => 2,
            'semester' => $semester,
            'scores' => $scores,
        ])->assertStatus(200);

        $this->actingAs($guru)->postJson('/api/reports/submit-class', [
            'semester' => $semester,
        ])->assertStatus(200)->assertJsonPath('submitted_count', 2);

        /* Orang Tua belum melihat rapor sebelum disetujui Kepsek */
        $bootBefore = $this->actingAs($ortu)->getJson('/api/bootstrap')->assertStatus(200)->json();
        $this->assertCount(0, $bootBefore['student_reports']);

        /* Isolasi data Orang Tua: tidak melihat development pending (id=2) maupun data Bima (student_id=2) */
        $devIds = collect($bootBefore['development'])->pluck('development_id')->all();
        $this->assertEquals([1], $devIds);
        $this->assertArrayNotHasKey('password_hash', $bootBefore['users'][0]);
        $this->assertArrayNotHasKey('email', $bootBefore['users'][0]);

        /* Kepsek menyetujui rapor Aisyah */
        $this->actingAs($kepsek)->postJson("/api/reports/{$rep1Id}/verify", [
            'decision' => 'approved',
        ])->assertStatus(200);

        /* Kini Orang Tua melihat rapor Aisyah yang sudah disetujui */
        $bootAfter = $this->actingAs($ortu)->getJson('/api/bootstrap')->assertStatus(200)->json();
        $this->assertCount(1, $bootAfter['student_reports']);
        $this->assertSame($rep1Id, $bootAfter['student_reports'][0]['report_id']);
    }

    public function test_all_18_pages_render_cleanly_for_authorized_roles(): void
    {
        $admin = User::find(1);
        $guru = User::find(2);
        $guru->update(['teacher_class' => 'TK A']);
        $ortu = User::find(3);
        $kepsek = User::find(4);

        /* Publik (3 halaman) */
        $this->get('/')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
        $this->get('/daftar')->assertStatus(200);

        /* Admin (4 halaman) */
        foreach (['/dashboard-admin', '/kelola-akun', '/data-siswa', '/ubah-sandi'] as $url) {
            $this->actingAs($admin)->get($url)->assertStatus(200)->assertSee('__DIGIT_BOOTSTRAP__');
        }

        /* Guru (7 halaman) */
        foreach (['/dashboard-guru', '/data-siswa', '/absensi', '/perkembangan', '/kegiatan', '/portofolio', '/laporan-guru'] as $url) {
            $this->actingAs($guru)->get($url)->assertStatus(200)->assertSee('__DIGIT_BOOTSTRAP__');
        }

        /* Orang Tua (5 halaman) */
        foreach (['/dashboard-ortu', '/absensi', '/perkembangan', '/portofolio', '/laporan-ortu'] as $url) {
            $this->actingAs($ortu)->get($url)->assertStatus(200)->assertSee('__DIGIT_BOOTSTRAP__');
        }

        /* Kepala Sekolah (7 halaman) */
        foreach (['/dashboard-kepsek', '/data-siswa', '/absensi', '/perkembangan', '/kegiatan', '/portofolio', '/verifikasi-laporan', '/laporan'] as $url) {
            $this->actingAs($kepsek)->get($url)->assertStatus(200)->assertSee('__DIGIT_BOOTSTRAP__');
        }

        /* Role isolation: Orang Tua tidak boleh membuka /kelola-akun atau /laporan */
        $this->actingAs($ortu)->get('/kelola-akun')->assertRedirect('/dashboard-ortu');
        $this->actingAs($ortu)->get('/laporan')->assertRedirect('/dashboard-ortu');
    }

    public function test_exactly_six_business_data_stores_and_activity_crud(): void
    {
        /* Pastikan hanya tepat 6 tabel bisnis D1-D6 yang ada di skema database */
        $expectedSix = ['users', 'students', 'development', 'attendance', 'activity_portfolios', 'student_reports'];
        foreach ($expectedSix as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} wajib ada.");
        }

        $removedLegacy = ['roles', 'admins', 'student_guardians', 'activities', 'portfolios', 'comments'];
        foreach ($removedLegacy as $legacy) {
            $this->assertFalse(Schema::hasTable($legacy), "Tabel lama {$legacy} tidak boleh ada pada skema 6 data store.");
        }

        /* Uji Admin edit akun (NIP/position di users & sync guardians di students) */
        $admin = User::findOrFail(1);
        $this->actingAs($admin)->putJson('/api/accounts/3', [
            'role_id' => 3,
            'full_name' => 'Ibu Sari Dewi',
            'username' => 'sari.dewi',
            'email' => 'sari.dewi@tk-telkom.local',
            'status' => 'active',
            'relationship' => 'mother',
            'children' => [1, 2],
        ])->assertStatus(200);

        $this->assertEquals([1, 2], Student::studentIdsForGuardian(3));

        /* Uji Guru tambah & ubah kegiatan pada D5 activity_portfolios */
        $guru = User::findOrFail(2);
        $guru->update(['teacher_class' => 'TK A']);

        $actCreate = $this->actingAs($guru)->postJson('/api/activities', [
            'activity_name' => 'Senam Ceria Pagi',
            'activity_date' => now()->toDateString(),
            'description' => 'Senam bersama di halaman sekolah.',
        ])->assertStatus(201);

        $actId = $actCreate->json('activity_id');
        $this->actingAs($guru)->putJson("/api/activities/{$actId}", [
            'activity_name' => 'Senam Ceria Pagi TK A',
            'activity_date' => now()->toDateString(),
            'description' => 'Diperbarui oleh guru kelas.',
        ])->assertStatus(200);

        $act = ActivityPortfolio::activities()->findOrFail($actId);
        $this->assertSame('Senam Ceria Pagi TK A', $act->title);
    }

    public function test_regression_rejected_parent_guardian_detached_and_pending_hidden_from_staff(): void
    {
        $this->postJson('/api/auth/register', [
            'role_id' => 3,
            'full_name' => 'Calon Wali Bima',
            'username' => 'calon.bima',
            'email' => 'calon.bima@tk-telkom.local',
            'password' => 'rahasia123',
            'password2' => 'rahasia123',
            'nis' => '1002',
            'dob' => '2020-07-02',
            'relationship' => 'father',
        ])->assertStatus(201);

        $pendingParent = User::where('username', 'calon.bima')->firstOrFail();

        /* Guru & Kepsek tidak melihat wali yang masih berstatus pending */
        $guru = User::findOrFail(2);
        $guru->update(['teacher_class' => 'TK A']);
        $guruBoot = $this->actingAs($guru)->getJson('/api/bootstrap')->assertStatus(200)->json();
        $guruGuardianUids = collect($guruBoot['student_guardians'])->pluck('user_id')->all();
        $this->assertNotContains($pendingParent->user_id, $guruGuardianUids);

        /* Admin menolak pendaftaran -> relasi wali otomatis dilepas dari D2 students.guardians */
        $admin = User::findOrFail(1);
        $this->actingAs($admin)
            ->postJson('/api/accounts/' . $pendingParent->user_id . '/status', ['status' => 'rejected'])
            ->assertStatus(200);

        $this->assertFalse(Student::findOrFail(2)->hasGuardian((int) $pendingParent->user_id));
    }

    public function test_regression_invalid_dates_and_oversized_strings_return_422(): void
    {
        $admin = User::findOrFail(1);
        $guru = User::findOrFail(2);
        $guru->update(['teacher_class' => 'TK A']);

        /* Tanggal kalender tidak valid -> 422 (bukan 500) */
        $this->postJson('/api/auth/register', [
            'role_id' => 3,
            'full_name' => 'Wali Tanggal Salah',
            'username' => 'wali.salah',
            'email' => 'wali.salah@tk-telkom.local',
            'password' => 'rahasia123',
            'password2' => 'rahasia123',
            'nis' => '1002',
            'dob' => '2020-02-31',
            'relationship' => 'mother',
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/students', [
            'full_name' => 'Siswa Tanggal Salah',
            'student_number' => '9901',
            'class_name' => 'TK A',
            'birth_date' => '2020-02-31',
            'gender' => 'male',
            'status' => 'active',
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/students', [
            'full_name' => 'Siswa NIS Kepanjangan',
            'student_number' => str_repeat('9', 31),
            'class_name' => 'TK A',
            'birth_date' => '2020-05-10',
            'gender' => 'male',
            'status' => 'active',
        ])->assertStatus(422);

        $this->actingAs($guru)->postJson('/api/development', [
            'student_id' => 1,
            'record_date' => '2020-99-99',
            'development_aspect' => 'Bahasa',
            'assessment' => 'Tes tanggal salah',
        ])->assertStatus(422);

        $this->actingAs($guru)->postJson('/api/attendance', [
            'student_id' => 1,
            'attendance_date' => '2020-02-30',
            'attendance_status' => 'present',
            'notes' => '',
        ])->assertStatus(422);

        $this->actingAs($guru)->postJson('/api/attendance', [
            'student_id' => 1,
            'attendance_date' => now()->toDateString(),
            'attendance_status' => 'present',
            'notes' => str_repeat('a', 256),
        ])->assertStatus(422);

        $this->actingAs($guru)->postJson('/api/activities', [
            'activity_name' => 'Kegiatan Tanggal Salah',
            'activity_date' => 'bukan-tanggal',
            'description' => '',
        ])->assertStatus(422);

        $this->actingAs($guru)->postJson('/api/activities', [
            'activity_name' => str_repeat('x', 151),
            'activity_date' => now()->toDateString(),
            'description' => '',
        ])->assertStatus(422);
    }

    public function test_regression_comment_reply_to_name_cannot_be_spoofed(): void
    {
        Storage::fake('public');
        $guru = User::findOrFail(2);
        $guru->update(['teacher_class' => 'TK A']);
        $ortu = User::findOrFail(3);
        $kepsek = User::findOrFail(4);

        $porRes = $this->actingAs($guru)->post('/api/portfolios', [
            'activity_id' => 1,
            'title' => 'Karya Anti Spoof',
            'description' => 'Tes komentar',
            'target' => 'student',
            'student_id' => 1,
            'file' => $this->fakePng('spoof.png'),
        ], ['Accept' => 'application/json'])->assertStatus(201);
        $pid = $porRes->json('portfolio_id');

        $this->actingAs($kepsek)->postJson("/api/portfolios/{$pid}/verify", ['decision' => 'approved'])->assertStatus(200);

        $c1 = $this->actingAs($ortu)->postJson("/api/portfolios/{$pid}/comments", [
            'body' => 'Komentar awal ibu',
        ])->assertStatus(201);

        $c2 = $this->actingAs($guru)->postJson("/api/portfolios/{$pid}/comments", [
            'body' => 'Balasan guru',
            'parent_id' => $c1->json('comment_id'),
            'reply_to_name' => 'Nama Palsu Spoofed',
        ])->assertStatus(201);

        $por = ActivityPortfolio::portfolios()->findOrFail($pid);
        $reply = $por->findComment((int) $c2->json('comment_id'));
        $this->assertNotNull($reply);
        $this->assertSame('Ibu Sari Dewi', $reply['reply_to_name']);
    }

    public function test_regression_cross_class_activity_isolation_and_school_wide_preservation(): void
    {
        Storage::fake('public');
        $guru = User::findOrFail(2);
        $guru->update(['teacher_class' => 'TK A']);

        /* Kegiatan milik TK B tidak boleh dipakai Guru TK A untuk portofolio */
        $actTkb = ActivityPortfolio::create([
            'record_type' => ActivityPortfolio::TYPE_ACTIVITY,
            'class_name' => 'TK B',
            'created_by' => 2,
            'title' => 'Khusus TK B',
            'activity_date' => now()->toDateString(),
            'description' => 'Agenda TK B',
        ]);

        $this->actingAs($guru)->post('/api/portfolios', [
            'activity_id' => $actTkb->id,
            'title' => 'Coba lintas kelas',
            'target' => 'student',
            'student_id' => 1,
            'file' => $this->fakePng('lintas.png'),
        ], ['Accept' => 'application/json'])->assertStatus(403);

        /* Kegiatan umum (class_name = '') tidak berubah menjadi TK A saat diedit Guru TK A */
        $actAll = ActivityPortfolio::create([
            'record_type' => ActivityPortfolio::TYPE_ACTIVITY,
            'class_name' => '',
            'created_by' => 2,
            'title' => 'Upacara Bersama',
            'activity_date' => now()->toDateString(),
            'description' => 'Seluruh sekolah',
        ]);

        $this->actingAs($guru)->putJson("/api/activities/{$actAll->id}", [
            'activity_name' => 'Upacara Bersama Diperbarui',
            'activity_date' => now()->toDateString(),
            'description' => 'Tetap untuk seluruh kelas',
        ])->assertStatus(200);

        $this->assertSame('', ActivityPortfolio::activities()->findOrFail($actAll->id)->class_name);
    }

    public function test_regression_report_snapshot_by_activity_id_class_transfer_and_revision_guard(): void
    {
        $admin = User::findOrFail(1);
        $guru = User::findOrFail(2);
        $guru->update(['teacher_class' => 'TK A']);
        $kepsek = User::findOrFail(4);
        $semester = StudentReportController::currentSemester();

        /* Buat kegiatan di TK B dengan judul SAMA persis seperti kegiatan #1 di TK A ("Mewarnai bersama") */
        $sameTitleTkb = ActivityPortfolio::create([
            'record_type' => ActivityPortfolio::TYPE_ACTIVITY,
            'class_name' => 'TK B',
            'created_by' => 2,
            'title' => 'Mewarnai bersama',
            'activity_date' => now()->toDateString(),
            'description' => 'Kegiatan TK B saja',
        ]);

        $scores = [
            'Agama & Moral' => 8,
            'Kognitif' => 8,
            'Bahasa' => 9,
            'Motorik Kasar' => 8,
            'Motorik Halus' => 8,
            'Sosial-Emosional' => 9,
            'Seni' => 9,
        ];

        /* Semester kosong wajib ditolak 422 */
        $this->actingAs($guru)->postJson('/api/reports/draft', [
            'student_id' => 1,
            'semester' => '   ',
            'scores' => $scores,
        ])->assertStatus(422);

        $this->actingAs($guru)->postJson('/api/reports/submit-class', [
            'semester' => '',
        ])->assertStatus(422);

        /* Simpan draft Aisyah & Bima -> snapshot Aisyah tidak boleh membocorkan kegiatan TK B */
        $r1 = $this->actingAs($guru)->postJson('/api/reports/draft', [
            'student_id' => 1,
            'semester' => $semester,
            'scores' => $scores,
        ])->assertStatus(200);

        $rep1 = StudentReport::findOrFail($r1->json('report_id'));
        $snapActIds = collect($rep1->snapshot['activities'] ?? [])->pluck('activity_id')->all();
        $this->assertNotContains($sameTitleTkb->id, $snapActIds);

        $this->actingAs($guru)->postJson('/api/reports/draft', [
            'student_id' => 2,
            'semester' => $semester,
            'scores' => $scores,
        ])->assertStatus(200);

        $this->actingAs($guru)->postJson('/api/reports/submit-class', [
            'semester' => $semester,
        ])->assertStatus(200);

        /* Kepsek mengembalikan rapor Aisyah untuk revisi */
        $this->actingAs($kepsek)->postJson("/api/reports/{$rep1->report_id}/verify", [
            'decision' => 'revision',
            'revision_note' => 'Periksa kembali nilai kognitif.',
        ])->assertStatus(200);

        /* Guru TIDAK boleh langsung ajukan ulang sebelum memperbaiki/menyimpan draft */
        $this->actingAs($guru)->postJson('/api/reports/submit-class', [
            'semester' => $semester,
        ])->assertStatus(422);

        /* Setelah Guru menyimpan revisi (status kembali draft), ajukan ulang berhasil */
        $scores['Kognitif'] = 9;
        $this->actingAs($guru)->postJson('/api/reports/draft', [
            'student_id' => 1,
            'semester' => $semester,
            'scores' => $scores,
        ])->assertStatus(200);

        /* Pindahkan siswa #1 dari TK A ke TK B -> draft class_name ikut berpindah & terlihat oleh Guru TK B */
        $this->actingAs($admin)->postJson('/api/students/1', [
            'full_name' => 'Aisyah Putri',
            'student_number' => '1001',
            'class_name' => 'TK B',
            'birth_date' => '2020-03-14',
            'gender' => 'female',
            'status' => 'active',
        ])->assertStatus(200);

        $this->assertSame('TK B', StudentReport::findOrFail($rep1->report_id)->class_name);

        $guru->update(['teacher_class' => 'TK B']);
        $bootTkb = $this->actingAs($guru)->getJson('/api/bootstrap')->assertStatus(200)->json();
        $this->assertContains($rep1->report_id, collect($bootTkb['student_reports'])->pluck('report_id')->all());
    }

    public function test_regression_account_status_guards_teacher_class_reset_and_auth_hardening(): void
    {
        $admin = User::findOrFail(1);

        /* Tidak boleh membuat akun baru langsung berstatus rejected atau mengubah akun aktif ke rejected */
        $this->actingAs($admin)->postJson('/api/accounts', [
            'role_id' => 2,
            'full_name' => 'Ditolak Langsung',
            'username' => 'ditolak.langsung',
            'email' => 'ditolak@tk-telkom.local',
            'password' => 'rahasia123',
            'status' => 'rejected',
        ])->assertStatus(422);

        $this->actingAs($admin)->putJson('/api/accounts/2', [
            'role_id' => 2,
            'full_name' => 'Bu Rina Wulandari',
            'username' => 'rina.wulandari',
            'email' => 'rina.wulandari@tk-telkom.local',
            'status' => 'rejected',
        ])->assertStatus(422);

        /* Mengubah peran Guru yang punya teacher_class -> teacher_class dibersihkan */
        $guru = User::findOrFail(2);
        $guru->update(['teacher_class' => 'TK A']);

        $this->actingAs($admin)->putJson('/api/accounts/2', [
            'role_id' => 4,
            'full_name' => 'Bu Rina Wulandari',
            'username' => 'rina.wulandari',
            'email' => 'rina.wulandari@tk-telkom.local',
            'status' => 'active',
        ])->assertStatus(200);
        $this->assertSame('', User::findOrFail(2)->teacher_class);

        /* Login sandi salah pada akun pending tidak menaikkan failed_attempts dan tidak membocorkan enumerasi */
        auth()->logout();
        $rMissing = $this->postJson('/api/auth/login', [
            'identifier' => 'tidak.ada',
            'password' => 'salah',
        ])->assertStatus(422);

        $rPendingWrong = $this->postJson('/api/auth/login', [
            'identifier' => 'dani.setiawan',
            'password' => 'salah',
        ])->assertStatus(422);

        $rActiveWrong = $this->postJson('/api/auth/login', [
            'identifier' => 'budi.santoso',
            'password' => 'salah',
        ])->assertStatus(422);

        $this->assertSame($rMissing->json('message'), $rPendingWrong->json('message'));
        $this->assertSame($rMissing->json('message'), $rActiveWrong->json('message'));
        $this->assertSame(0, User::findOrFail(5)->failed_attempts);

        /* Guru dengan must_change_password = true dilarang memanggil /api/auth/teacher-class */
        $guruBaru = User::create([
            'role_id' => 2,
            'full_name' => 'Guru Wajib Sandi',
            'username' => 'guru.sandi',
            'email' => 'guru.sandi@tk-telkom.local',
            'password_hash' => bcrypt('awal123'),
            'status' => 'active',
            'must_change_password' => true,
            'teacher_class' => '',
        ]);

        $this->actingAs($guruBaru)
            ->postJson('/api/auth/teacher-class', ['teacher_class' => 'TK A'])
            ->assertStatus(403);
    }
}
