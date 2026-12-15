<?php

namespace Database\Seeders;

use App\Models\ActivityPortfolio;
use App\Models\Attendance;
use App\Models\Development;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /* D1: Data Pengguna & Hak Akses (roles + users + admins terpadu) */
        $users = [
            [
                'user_id' => 1,
                'role_id' => 1,
                'role_name' => 'Admin',
                'full_name' => 'Budi Santoso',
                'username' => 'budi.santoso',
                'email' => 'budi.santoso@tk-telkom.local',
                'password_hash' => Hash::make('admin123'),
                'status' => 'active',
                'must_change_password' => false,
                'teacher_class' => '',
                'nip' => '198504122010011001',
                'position' => 'Administrator TK',
            ],
            [
                'user_id' => 2,
                'role_id' => 2,
                'role_name' => 'Guru',
                'full_name' => 'Bu Rina Wulandari',
                'username' => 'rina.wulandari',
                'email' => 'rina.wulandari@tk-telkom.local',
                'password_hash' => Hash::make('guru123'),
                'status' => 'active',
                'must_change_password' => false,
                'teacher_class' => '',
                'nip' => null,
                'position' => null,
            ],
            [
                'user_id' => 3,
                'role_id' => 3,
                'role_name' => 'Orang Tua',
                'full_name' => 'Ibu Sari Dewi',
                'username' => 'sari.dewi',
                'email' => 'sari.dewi@tk-telkom.local',
                'password_hash' => Hash::make('ortu123'),
                'status' => 'active',
                'must_change_password' => false,
                'teacher_class' => '',
                'nip' => null,
                'position' => null,
            ],
            [
                'user_id' => 4,
                'role_id' => 4,
                'role_name' => 'Kepala Sekolah',
                'full_name' => 'Ibu Hj. Maria Kusuma',
                'username' => 'maria.kusuma',
                'email' => 'maria.kusuma@tk-telkom.local',
                'password_hash' => Hash::make('kepsek123'),
                'status' => 'active',
                'must_change_password' => false,
                'teacher_class' => '',
                'nip' => null,
                'position' => null,
            ],
            [
                'user_id' => 5,
                'role_id' => 2,
                'role_name' => 'Guru',
                'full_name' => 'Pak Dani Setiawan',
                'username' => 'dani.setiawan',
                'email' => 'dani.setiawan@tk-telkom.local',
                'password_hash' => Hash::make('guru2123'),
                'status' => 'pending',
                'must_change_password' => false,
                'teacher_class' => '',
                'nip' => null,
                'position' => null,
            ],
        ];
        foreach ($users as $u) {
            User::updateOrCreate(['user_id' => $u['user_id']], $u);
        }

        /* D2: Data Siswa & Wali (relasi wali tersimpan di kolom JSON guardians) */
        $students = [
            [
                'student_id' => 1,
                'student_number' => '1001',
                'full_name' => 'Aisyah Putri',
                'birth_date' => '2020-03-14',
                'gender' => 'female',
                'class_name' => 'TK A',
                'status' => 'active',
                'photo_url' => '',
                'guardians' => [
                    ['user_id' => 3, 'relationship' => 'mother'],
                ],
            ],
            [
                'student_id' => 2,
                'student_number' => '1002',
                'full_name' => 'Bima Pratama',
                'birth_date' => '2020-07-02',
                'gender' => 'male',
                'class_name' => 'TK A',
                'status' => 'active',
                'photo_url' => '',
                'guardians' => [],
            ],
            [
                'student_id' => 3,
                'student_number' => '1003',
                'full_name' => 'Citra Lestari',
                'birth_date' => '2019-11-21',
                'gender' => 'female',
                'class_name' => 'TK B',
                'status' => 'active',
                'photo_url' => '',
                'guardians' => [],
            ],
        ];
        foreach ($students as $s) {
            Student::updateOrCreate(['student_id' => $s['student_id']], $s);
        }

        /* D3: Data Perkembangan Anak */
        $devs = [
            ['development_id' => 1, 'student_id' => 1, 'created_by' => 2, 'verified_by' => 4, 'record_date' => '2026-10-20', 'development_aspect' => 'Bahasa', 'assessment' => 'Mulai mengenal huruf vokal dan dapat menyebutkan nama benda di sekitar.', 'verification_status' => 'approved', 'revision_note' => ''],
            ['development_id' => 2, 'student_id' => 1, 'created_by' => 2, 'verified_by' => null, 'record_date' => '2026-10-27', 'development_aspect' => 'Motorik Halus', 'assessment' => 'Dapat menggunting mengikuti garis lurus dengan rapi.', 'verification_status' => 'pending', 'revision_note' => ''],
            ['development_id' => 3, 'student_id' => 2, 'created_by' => 2, 'verified_by' => 4, 'record_date' => '2026-10-22', 'development_aspect' => 'Sosial-Emosional', 'assessment' => 'Mau berbagi mainan dengan teman.', 'verification_status' => 'approved', 'revision_note' => ''],
        ];
        foreach ($devs as $d) {
            Development::updateOrCreate(['development_id' => $d['development_id']], $d);
        }

        /* D4: Data Absensi */
        $atts = [
            ['attendance_id' => 1, 'student_id' => 1, 'recorded_by' => 2, 'attendance_date' => '2026-10-26', 'attendance_status' => 'present', 'notes' => ''],
            ['attendance_id' => 2, 'student_id' => 1, 'recorded_by' => 2, 'attendance_date' => '2026-10-27', 'attendance_status' => 'sick', 'notes' => 'Demam'],
            ['attendance_id' => 3, 'student_id' => 2, 'recorded_by' => 2, 'attendance_date' => '2026-10-26', 'attendance_status' => 'present', 'notes' => ''],
        ];
        foreach ($atts as $a) {
            Attendance::updateOrCreate(['attendance_id' => $a['attendance_id']], $a);
        }

        /* D5: Data Kegiatan, Portofolio & Diskusi */
        $acts = [
            [
                'id' => 1,
                'record_type' => ActivityPortfolio::TYPE_ACTIVITY,
                'activity_id' => null,
                'student_id' => null,
                'class_name' => 'TK A',
                'created_by' => 2,
                'verified_by' => null,
                'title' => 'Mewarnai bersama',
                'activity_date' => '2026-10-21',
                'description' => 'Kegiatan mewarnai gambar hewan untuk melatih motorik halus.',
            ],
            [
                'id' => 2,
                'record_type' => ActivityPortfolio::TYPE_ACTIVITY,
                'activity_id' => null,
                'student_id' => null,
                'class_name' => 'TK A',
                'created_by' => 2,
                'verified_by' => null,
                'title' => 'Hari Kartini',
                'activity_date' => '2026-10-28',
                'description' => 'Peringatan Hari Kartini dengan pakaian adat.',
            ],
        ];
        foreach ($acts as $act) {
            ActivityPortfolio::updateOrCreate(['id' => $act['id']], $act);
        }
    }
}
