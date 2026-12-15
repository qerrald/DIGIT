<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityPortfolio;
use App\Models\Student;
use App\Models\User;
use App\Support\DigitScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * P-SPEC 5.6 Diskusi 2 Arah Portofolio (disimpan pada kolom JSON comments di D5 activity_portfolios).
 */
class CommentController extends Controller
{
    public function store(Request $request, int $portfolioId): JsonResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (!in_array($actor->role_id, [2, 3], true)) {
            return response()->json(['message' => 'Hanya Guru dan Orang Tua yang dapat mengirim pesan diskusi.'], 403);
        }

        $body = trim((string) $request->input('body', ''));
        if ($body === '') {
            return response()->json(['message' => 'Pesan diskusi tidak boleh kosong.'], 422);
        }

        $por = ActivityPortfolio::portfolios()->find($portfolioId);
        if (!$por) {
            return response()->json(['message' => 'Karya portofolio tidak ditemukan.'], 404);
        }

        if ($actor->role_id === 2) {
            $ok = ($por->class_name && $por->class_name === $actor->teacher_class)
                || ($por->student_id && Student::where('student_id', $por->student_id)->where('class_name', $actor->teacher_class)->exists());
            if (!$ok) {
                return response()->json(['message' => 'Karya ini tidak termasuk kelas aktif Anda.'], 403);
            }
        } else {
            if ($por->verification_status !== 'approved') {
                return response()->json(['message' => 'Karya belum disetujui untuk diskusi orang tua.'], 403);
            }
            $childIds = DigitScope::childIds($actor);
            $childClasses = Student::whereIn('student_id', $childIds ?: [-1])->pluck('class_name')->all();
            $ok = ($por->student_id && in_array((int) $por->student_id, $childIds, true))
                || ($por->class_name && in_array($por->class_name, $childClasses, true));
            if (!$ok) {
                return response()->json(['message' => 'Anda tidak memiliki akses ke portofolio ini.'], 403);
            }
        }

        $parentId = $request->input('parent_id') ? (int) $request->input('parent_id') : null;
        $replyToName = trim((string) $request->input('reply_to_name', ''));
        $rootParentId = null;

        if ($parentId) {
            $rootParentId = $por->resolveRootCommentId($parentId);
            if ($rootParentId === null) {
                return response()->json(['message' => 'Komentar yang dibalas tidak ditemukan.'], 422);
            }
        }

        $comment = DB::transaction(function () use ($por, $actor, $body, $rootParentId, $replyToName) {
            return $por->appendComment((int) $actor->user_id, $body, $rootParentId, $replyToName);
        });

        return response()->json([
            'message' => $rootParentId ? 'Balasan terkirim.' : 'Pesan diskusi terkirim.',
            'comment_id' => $comment['comment_id'],
            'db' => DigitScope::bootstrap($actor),
        ], 201);
    }
}
