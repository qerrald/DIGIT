<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /* D3: Data Perkembangan Anak */
        Schema::create('development', function (Blueprint $table) {
            $table->id('development_id');
            $table->foreignId('student_id')->constrained('students', 'student_id')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users', 'user_id')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->date('record_date');
            $table->string('development_aspect', 40);
            $table->text('assessment');
            $table->enum('verification_status', ['pending', 'approved', 'revision'])->default('pending');
            $table->text('revision_note')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'verification_status']);
            $table->index('record_date');
        });

        /* D4: Data Absensi */
        Schema::create('attendance', function (Blueprint $table) {
            $table->id('attendance_id');
            $table->foreignId('student_id')->constrained('students', 'student_id')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users', 'user_id')->restrictOnDelete();
            $table->date('attendance_date');
            $table->enum('attendance_status', ['present', 'excused', 'sick', 'absent']);
            $table->string('notes', 255)->default('');
            $table->timestamps();

            $table->unique(['student_id', 'attendance_date']);
            $table->index('attendance_date');
        });

        /* D5: Data Kegiatan, Portofolio & Diskusi (menggabungkan activities, portfolios, comments) */
        Schema::create('activity_portfolios', function (Blueprint $table) {
            $table->id('id');
            $table->enum('record_type', ['activity', 'portfolio']);
            $table->foreignId('activity_id')->nullable()->constrained('activity_portfolios', 'id')->restrictOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students', 'student_id')->restrictOnDelete();
            $table->string('class_name', 30)->nullable();
            $table->foreignId('created_by')->constrained('users', 'user_id')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->string('title', 150);
            $table->date('activity_date')->nullable();
            $table->text('description')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('file_name', 180)->nullable();
            $table->string('file_type', 60)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->enum('verification_status', ['pending', 'approved', 'revision'])->nullable();
            $table->text('revision_note')->nullable();
            $table->json('comments')->nullable();
            $table->timestamps();

            $table->index(['record_type', 'activity_date']);
            $table->index(['record_type', 'verification_status', 'uploaded_at'], 'ap_type_status_uploaded_idx');
            $table->index(['record_type', 'class_name']);
            $table->index(['record_type', 'student_id']);
            $table->index('activity_id');
        });

        /* D6: Data Rapor Semester */
        Schema::create('student_reports', function (Blueprint $table) {
            $table->id('report_id');
            $table->foreignId('student_id')->constrained('students', 'student_id')->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->string('class_name', 30);
            $table->string('semester', 40);
            $table->enum('status', ['draft', 'pending', 'approved', 'revision'])->default('draft');
            $table->json('scores');
            $table->json('snapshot');
            $table->text('revision_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'semester']);
            $table->index(['status', 'class_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_reports');
        Schema::dropIfExists('activity_portfolios');
        Schema::dropIfExists('attendance');
        Schema::dropIfExists('development');
    }
};
