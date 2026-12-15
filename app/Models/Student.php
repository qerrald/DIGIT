<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * D2 — Data Siswa & Wali (menggabungkan students & relasi student_guardians dalam JSON guardians).
 */
class Student extends Model
{
    protected $table = 'students';
    protected $primaryKey = 'student_id';

    protected $fillable = [
        'student_number',
        'full_name',
        'birth_date',
        'gender',
        'class_name',
        'status',
        'photo_url',
        'guardians',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
            'guardians' => 'array',
        ];
    }

    public function guardians()
    /**
     * Daftar entri wali yang terhubung ke siswa ini dalam format kompatibel API.
     *
     * @return array<int, array{student_id:int, user_id:int, relationship:string}>
     */
    public function guardianEntries(): array
    {
        return $this->hasMany(StudentGuardian::class, 'student_id', 'student_id');
        $raw = is_array($this->guardians) ? $this->guardians : [];
        $rows = [];
        foreach ($raw as $entry) {
            $uid = (int) ($entry['user_id'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            $rel = (string) ($entry['relationship'] ?? 'guardian');
            if (!in_array($rel, ['father', 'mother', 'guardian'], true)) {
                $rel = 'guardian';
            }
            $rows[] = [
                'student_id' => (int) $this->student_id,
                'user_id' => $uid,
                'relationship' => $rel,
            ];
        }

        return $rows;
    }

    public function hasGuardian(int $userId): bool
    {
        foreach ($this->guardianEntries() as $entry) {
            if ($entry['user_id'] === $userId) {
                return true;
            }
        }

        return false;
    }

    public function attachGuardian(int $userId, string $relationship = 'guardian'): void
    {
        $validRel = in_array($relationship, ['father', 'mother', 'guardian'], true) ? $relationship : 'guardian';
        $entries = array_values(array_filter(
            is_array($this->guardians) ? $this->guardians : [],
            fn ($g) => (int) ($g['user_id'] ?? 0) !== $userId && (int) ($g['user_id'] ?? 0) > 0
        ));
        $entries[] = [
            'user_id' => $userId,
            'relationship' => $validRel,
        ];
        $this->guardians = $entries;
        $this->save();
    }

    public function detachGuardian(int $userId): void
    {
        $current = is_array($this->guardians) ? $this->guardians : [];
        $filtered = array_values(array_filter(
            $current,
            fn ($g) => (int) ($g['user_id'] ?? 0) !== $userId
        ));
        if (count($filtered) !== count($current)) {
            $this->guardians = $filtered;
            $this->save();
        }
    }

    /**
     * Sinkronisasi daftar anak yang terhubung ke satu akun orang tua/wali.
     *
     * @param int[] $studentIds
     */
    public static function syncGuardiansForUser(int $userId, array $studentIds, string $relationship = 'mother'): void
    {
        $targetIds = array_values(array_unique(array_filter(array_map('intval', $studentIds), fn ($id) => $id > 0)));
        $validRel = in_array($relationship, ['father', 'mother', 'guardian'], true) ? $relationship : 'mother';

        foreach (self::all() as $student) {
            $shouldHave = in_array((int) $student->student_id, $targetIds, true);
            if ($shouldHave) {
                $student->attachGuardian($userId, $validRel);
            } else {
                $student->detachGuardian($userId);
            }
        }
    }

    /** @return int[] */
    public static function studentIdsForGuardian(int $userId): array
    {
        $ids = [];
        foreach (self::orderBy('student_id')->get() as $student) {
            if ($student->hasGuardian($userId)) {
                $ids[] = (int) $student->student_id;
            }
        }

        return $ids;
    }

    /** @return array<int, array{student_id:int, user_id:int, relationship:string}> */
    public static function guardianRowsForUser(int $userId): array
    {
        $rows = [];
        foreach (self::orderBy('student_id')->get() as $student) {
            foreach ($student->guardianEntries() as $entry) {
                if ($entry['user_id'] === $userId) {
                    $rows[] = $entry;
                }
            }
        }

        return $rows;
    }

    /**
     * @param iterable<Student> $students
     * @return array<int, array{student_id:int, user_id:int, relationship:string}>
     */
    public static function guardianRowsForStudents(iterable $students): array
    {
        $rows = [];
        foreach ($students as $student) {
            foreach ($student->guardianEntries() as $entry) {
                $rows[] = $entry;
            }
        }

        return $rows;
    }
}
