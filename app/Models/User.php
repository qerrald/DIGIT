<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * D1 — Data Pengguna & Hak Akses (menggabungkan roles, users, admins).
 */
class User extends Authenticatable
{
    public const ROLES = [
        1 => ['role_id' => 1, 'role_name' => 'Admin', 'description' => 'Mengelola akun dan data induk sekolah'],
        2 => ['role_id' => 2, 'role_name' => 'Guru', 'description' => 'Mencatat perkembangan, absensi, kegiatan, dan portofolio'],
        3 => ['role_id' => 3, 'role_name' => 'Orang Tua', 'description' => 'Memantau perkembangan anak'],
        4 => ['role_id' => 4, 'role_name' => 'Kepala Sekolah', 'description' => 'Memverifikasi dan membuat laporan'],
    ];

    protected $table = 'users';
    protected $primaryKey = 'user_id';

    protected $fillable = [
        'role_id',
        'role_name',
        'full_name',
        'username',
        'email',
        'password_hash',
        'status',
        'must_change_password',
        'teacher_class',
        'nip',
        'position',
        'failed_attempts',
        'locked_until',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'role_id' => 'integer',
            'must_change_password' => 'boolean',
            'failed_attempts' => 'integer',
            'locked_until' => 'datetime:Y-m-d H:i:s',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $roleId = (int) $user->role_id;
            $user->role_name = self::ROLES[$roleId]['role_name'] ?? 'Pengguna';
            if ($roleId !== 1) {
                $user->nip = null;
                $user->position = null;
            }
        });
    }

    /** @return array<int, array{role_id:int, role_name:string, description:string}> */
    public static function roleCatalog(): array
    {
        return array_values(self::ROLES);
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && now()->lt($this->locked_until);
    }

    /** @return array{admin_id:int, user_id:int, nip:string, position:string}|null */
    public function toAdminPayload(): ?array
    {
        if ((int) $this->role_id !== 1) {
            return null;
        }

        return [
            'admin_id' => (int) $this->user_id,
            'user_id' => (int) $this->user_id,
            'nip' => $this->nip ?: '-',
            'position' => $this->position ?: 'Administrator TK',
        ];
    }
}
