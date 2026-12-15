<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityPortfolio;
use App\Models\User;
use App\Support\DigitScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * P-SPEC 5.1 Kelola Kegiatan Pembelajaran (Tambah & Ubah oleh Guru — D5 activity_portfolios).
 */
class ActivityController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        return $this->saveActivity($request, null);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $act = ActivityPortfolio::activities()->find($id);
        if (!$act) {
            return response()->json(['message' => 'Kegiatan tidak ditemukan.'], 404);
        }

        /** @var User $actor */
        $actor = Auth::user();
        if (($act->class_name ?? '') !== '' && $act->class_name !== $actor->teacher_class) {
            return response()->json(['message' => 'Anda hanya dapat mengubah kegiatan pada kelas aktif Anda.'], 403);
        }

        return $this->saveActivity($request, $act);
    }

    private function saveActivity(Request $request, ?ActivityPortfolio $act): JsonResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        $name = trim((string) $request->input('activity_name', ''));
        $date = trim((string) $request->input('activity_date', ''));
        $desc = trim((string) $request->input('description', ''));

        if ($name === '' || $date === '') {
            return response()->json(['message' => 'Nama kegiatan dan tanggal kegiatan wajib diisi.'], 422);
        }

        $attrs = [
            'record_type' => ActivityPortfolio::TYPE_ACTIVITY,
            'title' => $name,
            'activity_date' => $date,
            'description' => $desc,
            'class_name' => $actor->teacher_class,
        ];

        $isNew = $act === null;
        if ($isNew) {
            $act = ActivityPortfolio::create(array_merge($attrs, ['created_by' => $actor->user_id]));
        } else {
            $act->update($attrs);
        }

        return response()->json([
            'message' => $isNew ? 'Kegiatan baru disimpan.' : 'Kegiatan diperbarui.',
            'activity_id' => $act->id,
            'db' => DigitScope::bootstrap($actor),
        ], $isNew ? 201 : 200);
    }
}
