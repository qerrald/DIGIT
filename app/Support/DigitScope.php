<?php

namespace App\Support;

use App\Models\ActivityPortfolio;
use App\Models\Attendance;
use App\Models\Development;
use App\Models\Student;
use App\Models\StudentReport;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Layanan isolasi hak akses & bootstrap payload API untuk arsitektur 6 Data Store (D1-D6).
 */
class DigitScope
{
    public const ASPECTS = [
        'Agama & Moral',
        'Kognitif',
        'Bahasa',
        'Motorik Kasar',
        'Motorik Halus',
        'Sosial-Emosional',
        'Seni',
    ];

    public const HOME_ROUTES = [
        1 => '/dashboard-admin',
        2 => '/dashboard-guru',
        3 => '/dashboard-ortu',
        4 => '/dashboard-kepsek',
    ];

    public static function homeFor(int $roleId): string
    {
        return self::HOME_ROUTES[$roleId] ?? '/login';
    }

    /** @return int[] */
    public static function childIds(User $u): array
    {
        return Student::studentIdsForGuardian((int) $u->user_id);
    }

    /** @return int[] */
    public static function allowedStudentIds(User $u): array
    {
        if ($u->role_id === 3) {
            return self::childIds($u);
        }
        if ($u->role_id === 2) {
            if (!$u->teacher_class) {
                return [];
            }

            return Student::where('class_name', $u->teacher_class)
                ->pluck('student_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return Student::pluck('student_id')->map(fn ($id) => (int) $id)->all();
    }

    /** @return string[] */
    public static function availableClasses(): array
    {
        $fromDb = Student::query()
            ->distinct()
            ->pluck('class_name')
            ->filter()
            ->values()
            ->all();

        $merged = array_values(array_unique(array_merge($fromDb, ['TK A', 'TK B'])));
        sort($merged);

        return $merged;
    }

    public static function isValidDate(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $value));

        return checkdate($m, $d, $y);
    }

    public static function deletePublicUrl(?string $url): void
    {
        if (!$url || !str_starts_with($url, '/storage/')) {
            return;
        }
        $relative = substr($url, strlen('/storage/'));
        if ($relative !== '' && Storage::disk('public')->exists($relative)) {
            Storage::disk('public')->delete($relative);
        }
    }

    public static function bootstrap(User $u): array
    {
        $u->refresh();
        $roles = User::roleCatalog();
        $studentIds = self::allowedStudentIds($u);

        $studentModels = match ($u->role_id) {
            3 => empty($studentIds)
                ? collect()
                : Student::whereIn('student_id', $studentIds)->orderBy('student_id')->get(),
            2 => $u->teacher_class
                ? Student::where('class_name', $u->teacher_class)->orderBy('student_id')->get()
                : collect(),
            default => Student::orderBy('student_id')->get(),
        };

        $studentClasses = $studentModels->pluck('class_name')->unique()->filter()->values()->all();

        $guardians = match ($u->role_id) {
            3 => Student::guardianRowsForUser((int) $u->user_id),
            1 => Student::guardianRowsForStudents($studentModels),
            default => (function () use ($studentModels): array {
                $activeUserIds = User::where('status', 'active')
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $activeMap = array_flip($activeUserIds);

                return array_values(array_filter(
                    Student::guardianRowsForStudents($studentModels),
                    fn (array $row) => isset($activeMap[(int) $row['user_id']])
                ));
            })(),
        };

        $students = $studentModels->map(fn (Student $s) => [
            'student_id' => (int) $s->student_id,
            'student_number' => $s->student_number,
            'full_name' => $s->full_name,
            'birth_date' => $s->birth_date?->format('Y-m-d'),
            'gender' => $s->gender,
            'class_name' => $s->class_name,
            'status' => $s->status,
            'photo_url' => $s->photo_url ?? '',
        ])->values();

        if ($u->role_id === 1) {
            $allUsers = User::orderBy('user_id')->get();
            $users = $allUsers->map(fn (User $x) => [
                'user_id' => $x->user_id,
                'role_id' => $x->role_id,
                'role_name' => $x->role_name,
                'full_name' => $x->full_name,
                'username' => $x->username,
                'email' => $x->email,
                'status' => $x->status,
                'must_change_password' => $x->must_change_password,
                'teacher_class' => $x->teacher_class,
                'failed_attempts' => $x->failed_attempts,
                'locked_until' => $x->locked_until?->format('Y-m-d H:i:s'),
                'is_locked' => $x->isLocked(),
            ])->values();
            $admins = $allUsers
                ->filter(fn (User $x) => (int) $x->role_id === 1)
                ->map(fn (User $x) => $x->toAdminPayload())
                ->values();
        } else {
            /* Minimal non-PII user directory for resolving author/teacher/verifier names */
            $users = User::orderBy('user_id')->get()->map(fn (User $x) => [
                'user_id' => $x->user_id,
                'role_id' => $x->role_id,
                'full_name' => $x->full_name,
                'status' => $x->status,
                'teacher_class' => $x->user_id === $u->user_id ? $x->teacher_class : '',
                'must_change_password' => $x->user_id === $u->user_id ? $x->must_change_password : false,
            ])->values();
            $admins = collect();
        }

        if ($u->role_id === 1) {
            $development = collect();
            $attendance = collect();
            $activities = collect();
            $portfolios = collect();
            $comments = collect();
            $reports = collect();
        } else {
            $devQuery = Development::query();
            if ($u->role_id === 3) {
                $devQuery->whereIn('student_id', $studentIds ?: [-1])->where('verification_status', 'approved');
            } elseif ($u->role_id === 2) {
                $devQuery->whereIn('student_id', $studentIds ?: [-1]);
            }
            $development = $devQuery->orderByDesc('record_date')->orderByDesc('development_id')->get();

            $attQuery = Attendance::query();
            if ($u->role_id === 2 || $u->role_id === 3) {
                $attQuery->whereIn('student_id', $studentIds ?: [-1]);
            }
            $attendance = $attQuery->orderByDesc('attendance_date')->orderByDesc('attendance_id')->get();

            /* D5: Portofolio & Diskusi */
            $porQuery = ActivityPortfolio::portfolios();
            if ($u->role_id === 3) {
                $porQuery->where('verification_status', 'approved')
                    ->where(function ($q) use ($studentIds, $studentClasses) {
                        $q->whereIn('student_id', $studentIds ?: [-1])
                            ->orWhereIn('class_name', $studentClasses ?: ['__none__']);
                    });
            } elseif ($u->role_id === 2) {
                if (!$u->teacher_class) {
                    $porQuery->whereRaw('1 = 0');
                } else {
                    $porQuery->where(function ($q) use ($studentIds, $u) {
                        $q->whereIn('student_id', $studentIds ?: [-1])
                            ->orWhere('class_name', $u->teacher_class);
                    });
                }
            }
            $portfolioModels = $porQuery->orderByDesc('uploaded_at')->orderByDesc('id')->get();
            $portfolios = $portfolioModels->map(fn (ActivityPortfolio $p) => $p->toPortfolioPayload())->values();

            $flatComments = [];
            foreach ($portfolioModels as $pm) {
                foreach ($pm->commentPayloads() as $c) {
                    $flatComments[] = $c;
                }
            }
            usort($flatComments, function (array $a, array $b): int {
                $cmp = strcmp($a['created_at'], $b['created_at']);

                return $cmp !== 0 ? $cmp : ($a['comment_id'] <=> $b['comment_id']);
            });
            $comments = collect($flatComments);

            /* D5: Kegiatan */
            if ($u->role_id === 3) {
                $actIds = $portfolioModels->pluck('activity_id')->filter()->unique()->all();
                $activityModels = empty($actIds)
                    ? collect()
                    : ActivityPortfolio::activities()->whereIn('id', $actIds)->orderByDesc('activity_date')->get();
            } elseif ($u->role_id === 2) {
                $actIdsFromPor = $portfolioModels->pluck('activity_id')->filter()->unique()->all();
                $activityModels = ActivityPortfolio::activities()->where(function ($q) use ($u, $actIdsFromPor) {
                    $q->where('class_name', $u->teacher_class)
                        ->orWhere('class_name', '')
                        ->orWhereNull('class_name')
                        ->orWhereIn('id', $actIdsFromPor ?: [-1]);
                })->orderByDesc('activity_date')->get();
            } else {
                $activityModels = ActivityPortfolio::activities()->orderByDesc('activity_date')->get();
            }
            $activities = $activityModels->map(fn (ActivityPortfolio $a) => $a->toActivityPayload())->values();

            /* D6: Rapor Semester */
            $repQuery = StudentReport::query();
            if ($u->role_id === 3) {
                $repQuery->whereIn('student_id', $studentIds ?: [-1])->where('status', 'approved');
            } elseif ($u->role_id === 2) {
                $repQuery->whereIn('student_id', $studentIds ?: [-1]);
            }
            $reports = $repQuery->orderByDesc('report_id')->get();
        }

        $classCounts = Student::where('status', 'active')
            ->selectRaw('class_name, COUNT(*) as cnt')
            ->groupBy('class_name')
            ->pluck('cnt', 'class_name')
            ->map(fn ($v) => (int) $v)
            ->all();

        return [
            'current_user' => [
                'user_id' => $u->user_id,
                'role_id' => $u->role_id,
                'full_name' => $u->full_name,
                'username' => $u->username,
                'email' => $u->email,
                'status' => $u->status,
                'must_change_password' => $u->must_change_password,
                'teacher_class' => $u->teacher_class,
            ],
            'available_classes' => self::availableClasses(),
            'class_counts' => $classCounts,
            'roles' => $roles,
            'users' => $users,
            'admins' => $admins,
            'students' => $students,
            'student_guardians' => $guardians,
            'development' => $development,
            'attendance' => $attendance,
            'activities' => $activities,
            'portfolios' => $portfolios,
            'comments' => $comments,
            'student_reports' => $reports,
        ];
    }
}
