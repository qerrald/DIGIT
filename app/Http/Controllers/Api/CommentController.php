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

        $parentId = $request->input('parent_id') ? (int) $request->input('parent_id') : null;

        $result = DB::transaction(function () use ($actor, $portfolioId, $body, $parentId): array {
            $por = ActivityPortfolio::portfolios()
                ->where('id', $portfolioId)
                ->lockForUpdate()
                ->first();
            if (!$por) {
                return ['error' => response()->json(['message' => 'Karya portofolio tidak ditemukan.'], 404)];
            }

            if ($actor->role_id === 2) {
                $ok = ($por->class_name && $por->class_name === $actor->teacher_class)
                    || ($por->student_id && Student::where('student_id', $por->student_id)->where('class_name', $actor->teacher_class)->exists());
                if (!$ok) {
                    return ['error' => response()->json(['message' => 'Karya ini tidak termasuk kelas aktif Anda.'], 403)];
                }
            } else {
                if ($por->verification_status !== 'approved') {
                    return ['error' => response()->json(['message' => 'Karya belum disetujui untuk diskusi orang tua.'], 403)];
                }
                $childIds = DigitScope::childIds($actor);
                $childClasses = Student::whereIn('student_id', $childIds ?: [-1])->pluck('class_name')->all();
                $ok = ($por->student_id && in_array((int) $por->student_id, $childIds, true))
                    || ($por->class_name && in_array($por->class_name, $childClasses, true));
                if (!$ok) {
                    return ['error' => response()->json(['message' => 'Anda tidak memiliki akses ke portofolio ini.'], 403)];
                }
            }

            $rootParentId = null;
            $replyToName = '';
            if ($parentId) {
                $parentComment = $por->findComment($parentId);
                $rootParentId = $por->resolveRootCommentId($parentId);
                if (!$parentComment || $rootParentId === null) {
                    return ['error' => response()->json(['message' => 'Komentar yang dibalas tidak ditemukan.'], 422)];
                }
                $parentAuthor = User::find((int) $parentComment['user_id']);
                $replyToName = $parentAuthor ? $parentAuthor->full_name : '';
            }

            $comment = $por->appendComment((int) $actor->user_id, $body, $rootParentId, $replyToName);

            return ['comment' => $comment, 'rootParentId' => $rootParentId];
        });

        if (isset($result['error'])) {
            return $result['error'];
        }

        return response()->json([
            'message' => $result['rootParentId'] ? 'Balasan terkirim.' : 'Pesan diskusi terkirim.',
            'comment_id' => $result['comment']['comment_id'],
            'db' => DigitScope::bootstrap($actor),
        ], 201);
    }
}
