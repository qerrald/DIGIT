<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /* D1: Data Pengguna & Hak Akses (menggabungkan roles, users, admins) */
        Schema::create('users', function (Blueprint $table) {
            $table->id('user_id');
            $table->unsignedTinyInteger('role_id'); // 1=Admin, 2=Guru, 3=Orang Tua, 4=Kepala Sekolah
            $table->string('role_name', 50)->default('Orang Tua');
            $table->string('full_name', 120);
            $table->string('username', 60)->unique();
            $table->string('email', 120)->unique();
            $table->string('password_hash', 255);
            $table->enum('status', ['pending', 'active', 'inactive', 'rejected'])->default('pending');
            $table->boolean('must_change_password')->default(false);
            $table->string('teacher_class', 30)->default('');
            $table->string('nip', 50)->nullable();
            $table->string('position', 100)->nullable();
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();

            $table->index(['role_id', 'status']);
        });

        /* D2: Data Siswa & Wali (menggabungkan students dan relasi student_guardians dalam JSON guardians) */
        Schema::create('students', function (Blueprint $table) {
            $table->id('student_id');
            $table->string('student_number', 30)->unique();
            $table->string('full_name', 120);
            $table->date('birth_date');
            $table->enum('gender', ['male', 'female']);
            $table->string('class_name', 30);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->string('photo_url', 255)->default('');
            $table->json('guardians')->nullable();
            $table->timestamps();

            $table->index(['class_name', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
        Schema::dropIfExists('users');
    }
};
