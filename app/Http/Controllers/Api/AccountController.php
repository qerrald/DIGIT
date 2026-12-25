<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Support\DigitScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * P-SPEC 1.3 Kelola Data Akun (Khusus Admin) + Guard Last Admin + Unlock Lockout.
 */
class AccountController extends Controller
{
    private function guardLastAdmin(User $target, string $newStatus, int $newRole): ?string
    {
        $activeAdmins = User::where('role_id', 1)->where('status', 'active')->count();
        if (
            $target->role_id === 1 &&
            $target->status === 'active' &&
            $activeAdmins === 1 &&
            ($newStatus !== 'active' || $newRole !== 1)
        ) {
            return 'Admin aktif terakhir tidak boleh dinonaktifkan atau diubah perannya.';
        }

        return null;
    }

    public function store(Request $request): JsonResponse
    {
        return $this->saveAccount($request, null);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $target = User::find($id);
        if (!$target) {
            return response()->json(['message' => 'Akun pengguna tidak ditemukan.'], 404);
        }

        return $this->saveAccount($request, $target);
    }

    private function saveAccount(Request $request, ?User $target): JsonResponse
    {
        $isNew = $target === null;
        $fullName = trim((string) $request->input('full_name', ''));
        $username = trim((string) $request->input('username', ''));
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $roleId = (int) $request->input('role_id', 2);
        $status = (string) $request->input('status', 'active');
        $nip = trim((string) $request->input('nip', '-'));
        $position = trim((string) $request->input('position', 'Administrator TK'));
        $relationship = (string) $request->input('relationship', 'mother');
        $children = array_values(array_unique(array_map('intval', (array) $request->input('children', []))));

        if ($fullName === '' || $username === '' || $email === '') {
            return response()->json(['message' => 'Nama lengkap, username, dan email wajib diisi.'], 422);
        }
        if (mb_strlen($fullName) > 120) {
            return response()->json(['message' => 'Nama lengkap maksimal 120 karakter.'], 422);
        }
        if (mb_strlen($username) > 60) {
            return response()->json(['message' => 'Username maksimal 60 karakter.'], 422);
        }
        if (mb_strlen($email) > 120) {
            return response()->json(['message' => 'Alamat email maksimal 120 karakter.'], 422);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['message' => 'Format email tidak valid.'], 422);
        }
        if (!in_array($roleId, [1, 2, 3, 4], true)) {
            return response()->json(['message' => 'Peran tidak valid.'], 422);
        }
        if (mb_strlen($nip) > 50) {
            return response()->json(['message' => 'NIP maksimal 50 karakter.'], 422);
        }
        if (mb_strlen($position) > 100) {
            return response()->json(['message' => 'Jabatan maksimal 100 karakter.'], 422);
        }
        if (!in_array($status, ['pending', 'active', 'inactive', 'rejected'], true)) {
            return response()->json(['message' => 'Status akun tidak valid.'], 422);
        }
        if ($status === 'rejected' && ($isNew || !in_array($target->status, ['pending', 'rejected'], true))) {
            return response()->json(['message' => 'Status ditolak hanya berlaku untuk akun pendaftar berstatus menunggu.'], 422);
        }
        if ($isNew && mb_strlen($password) < 6) {
            return response()->json(['message' => 'Kata sandi minimal 6 karakter.'], 422);
        }
        if (!$isNew && $password !== '' && mb_strlen($password) < 6) {
            return response()->json(['message' => 'Kata sandi minimal 6 karakter.'], 422);
        }

        $dupQuery = User::whereRaw('(LOWER(username) = ? OR LOWER(email) = ?)', [
            mb_strtolower($username),
            mb_strtolower($email),
        ]);
        if (!$isNew) {
            $dupQuery->where('user_id', '!=', $target->user_id);
        }
        if ($dupQuery->exists()) {
            return response()->json(['message' => 'Username atau email sudah terdaftar.'], 422);
        }

        if (!$isNew) {
            $guard = $this->guardLastAdmin($target, $status, $roleId);
            if ($guard) {
                return response()->json(['message' => $guard], 422);
            }
        }

        DB::transaction(function () use (
            $isNew, &$target, $roleId, $fullName, $username, $email, $status, $password, $nip, $position, $relationship, $children
        ) {
            if ($isNew) {
                $target = User::create([
                    'role_id' => $roleId,
                    'full_name' => $fullName,
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => Hash::make($password),
                    'status' => $status,
                    'must_change_password' => true,
                    'teacher_class' => '',
                    'nip' => $roleId === 1 ? ($nip ?: '-') : null,
                    'position' => $roleId === 1 ? ($position ?: 'Admin') : null,
                ]);
            } else {
                $target->role_id = $roleId;
                $target->full_name = $fullName;
                $target->username = $username;
                $target->email = $email;
                $target->status = $status;
                if ($roleId !== 2) {
                    $target->teacher_class = '';
                }
                $target->nip = $roleId === 1 ? ($nip ?: '-') : null;
                $target->position = $roleId === 1 ? ($position ?: 'Admin') : null;
                if ($password !== '') {
                    $target->password_hash = Hash::make($password);
                    $target->must_change_password = true;
                }
                if ($status === 'active') {
                    $target->failed_attempts = 0;
                    $target->locked_until = null;
                }
                $target->save();
            }

            $validRel = in_array($relationship, ['father', 'mother', 'guardian'], true) ? $relationship : 'mother';
            Student::syncGuardiansForUser(
                (int) $target->user_id,
                $roleId === 3 && $status !== 'rejected' ? $children : [],
                $validRel
            );
        });

        return response()->json([
            'message' => $isNew ? 'Akun baru ditambahkan.' : 'Data akun diperbarui.',
            'user_id' => $target->user_id,
            'db' => DigitScope::bootstrap(Auth::user()),
        ], $isNew ? 201 : 200);
    }

    public function setStatus(Request $request, int $id): JsonResponse
    {
        $target = User::find($id);
        if (!$target) {
            return response()->json(['message' => 'Akun pengguna tidak ditemukan.'], 404);
        }

        $newStatus = (string) $request->input('status', '');
        if (!in_array($newStatus, ['active', 'inactive', 'rejected'], true)) {
            return response()->json(['message' => 'Status akun tidak valid.'], 422);
        }
        if ($newStatus === 'rejected' && $target->status !== 'pending') {
            return response()->json(['message' => 'Hanya akun pendaftar berstatus menunggu yang dapat ditolak.'], 422);
        }

        $guard = $this->guardLastAdmin($target, $newStatus, (int) $target->role_id);
        if ($guard) {
            return response()->json(['message' => $guard], 422);
        }

        DB::transaction(function () use ($target, $newStatus): void {
            $target->status = $newStatus;
            if ($newStatus === 'active') {
                $target->failed_attempts = 0;
                $target->locked_until = null;
            }
            $target->save();

            if ($newStatus === 'rejected') {
                Student::syncGuardiansForUser((int) $target->user_id, []);
            }
        });

        return response()->json([
            'message' => 'Status akun diperbarui.',
            'db' => DigitScope::bootstrap(Auth::user()),
        ]);
    }

    public function unlock(int $id): JsonResponse
    {
        $target = User::find($id);
        if (!$target) {
            return response()->json(['message' => 'Akun pengguna tidak ditemukan.'], 404);
        }

        $target->failed_attempts = 0;
        $target->locked_until = null;
        $target->save();

        return response()->json([
            'message' => "Kunci login untuk {$target->full_name} telah dibuka.",
            'db' => DigitScope::bootstrap(Auth::user()),
        ]);
    }
}
