<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * D5 — Data Kegiatan, Portofolio & Diskusi (menggabungkan activities, portfolios, comments).
 */
class ActivityPortfolio extends Model
{
    public const TYPE_ACTIVITY = 'activity';
    public const TYPE_PORTFOLIO = 'portfolio';

    protected $table = 'activity_portfolios';
    protected $primaryKey = 'id';

    protected $fillable = [
        'record_type',
        'activity_id',
        'student_id',
        'class_name',
        'created_by',
        'verified_by',
        'title',
        'activity_date',
        'description',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'uploaded_at',
        'verification_status',
        'revision_note',
        'comments',
    ];

    protected function casts(): array
    {
        return [
            'activity_id' => 'integer',
            'student_id' => 'integer',
            'created_by' => 'integer',
            'verified_by' => 'integer',
            'file_size' => 'integer',
            'activity_date' => 'date:Y-m-d',
            'uploaded_at' => 'datetime:Y-m-d H:i:s',
            'comments' => 'array',
        ];
    }

    public function scopeActivities(Builder $query): Builder
    {
        return $query->where('record_type', self::TYPE_ACTIVITY);
    }

    public function scopePortfolios(Builder $query): Builder
    {
        return $query->where('record_type', self::TYPE_PORTFOLIO);
    }

    public function parentActivity()
    {
        return $this->belongsTo(self::class, 'activity_id', 'id');
    }

    public function childPortfolios()
    {
        return $this->hasMany(self::class, 'activity_id', 'id')
            ->where('record_type', self::TYPE_PORTFOLIO);
    }

    /** Format API kompatibel untuk daftar kegiatan (db.activities). */
    public function toActivityPayload(): array
    {
        return [
            'activity_id' => (int) $this->id,
            'created_by' => (int) $this->created_by,
            'activity_name' => (string) $this->title,
            'activity_date' => $this->activity_date?->format('Y-m-d') ?? '',
            'description' => $this->description ?? '',
            'class_name' => $this->class_name ?? '',
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /** Format API kompatibel untuk daftar portofolio (db.portfolios). */
    public function toPortfolioPayload(): array
    {
        return [
            'portfolio_id' => (int) $this->id,
            'activity_id' => (int) $this->activity_id,
            'student_id' => $this->student_id !== null ? (int) $this->student_id : null,
            'class_name' => $this->class_name,
            'uploaded_by' => (int) $this->created_by,
            'verified_by' => $this->verified_by !== null ? (int) $this->verified_by : null,
            'title' => (string) $this->title,
            'description' => $this->description ?? '',
            'file_path' => $this->file_path ?? '',
            'file_name' => $this->file_name ?? '',
            'file_type' => $this->file_type ?? 'image/jpeg',
            'file_size' => (int) ($this->file_size ?? 0),
            'uploaded_at' => $this->uploaded_at?->format('Y-m-d H:i:s'),
            'verification_status' => $this->verification_status ?? 'pending',
            'revision_note' => $this->revision_note ?? '',
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Format API kompatibel untuk utas diskusi portofolio (db.comments).
     *
     * @return array<int, array<string, mixed>>
     */
    public function commentPayloads(): array
    {
        $raw = is_array($this->comments) ? $this->comments : [];
        $rows = [];
        foreach ($raw as $c) {
            if (!is_array($c) || empty($c['comment_id'])) {
                continue;
            }
            $rows[] = [
                'comment_id' => (int) $c['comment_id'],
                'portfolio_id' => (int) $this->id,
                'user_id' => (int) ($c['user_id'] ?? 0),
                'parent_id' => isset($c['parent_id']) && $c['parent_id'] !== null ? (int) $c['parent_id'] : null,
                'reply_to_name' => (string) ($c['reply_to_name'] ?? ''),
                'body' => (string) ($c['body'] ?? ''),
                'created_at' => (string) ($c['created_at'] ?? ''),
                'updated_at' => (string) ($c['updated_at'] ?? ''),
            ];
        }

        usort($rows, function (array $a, array $b): int {
            $cmp = strcmp($a['created_at'], $b['created_at']);

            return $cmp !== 0 ? $cmp : ($a['comment_id'] <=> $b['comment_id']);
        });

        return $rows;
    }

    /** Mencari root parent_id (maks 10 hop) agar balasan selalu rata pada utas utama. */
    public function resolveRootCommentId(int $parentId): ?int
    {
        $byId = [];
        foreach ($this->commentPayloads() as $c) {
            $byId[$c['comment_id']] = $c;
        }
        if (!isset($byId[$parentId])) {
            return null;
        }

        $cur = $byId[$parentId];
        $guard = 0;
        while ($cur['parent_id'] !== null && $guard < 10) {
            $next = $byId[$cur['parent_id']] ?? null;
            if (!$next) {
                break;
            }
            $cur = $next;
            $guard++;
        }

        return (int) $cur['comment_id'];
    }

    /** Mencari komentar berdasarkan comment_id pada kolom JSON comments milik portofolio ini. */
    public function findComment(int $commentId): ?array
    {
        foreach ($this->commentPayloads() as $c) {
            if ($c['comment_id'] === $commentId) {
                return $c;
            }
        }

        return null;
    }

    /** Menghasilkan comment_id unik lintas seluruh portofolio pada tabel D5. */
    public static function nextCommentId(): int
    {
        $max = 0;
        foreach (self::portfolios()->whereNotNull('comments')->lockForUpdate()->get(['comments']) as $row) {
            $list = is_array($row->comments) ? $row->comments : [];
            foreach ($list as $c) {
                $cid = (int) ($c['comment_id'] ?? 0);
                if ($cid > $max) {
                    $max = $cid;
                }
            }
        }

        return $max + 1;
    }

    /** Menambahkan komentar baru pada kolom JSON comments milik portofolio ini. */
    public function appendComment(int $userId, string $body, ?int $rootParentId = null, string $replyToName = ''): array
    {
        $now = now()->format('Y-m-d H:i:s');
        $comment = [
            'comment_id' => self::nextCommentId(),
            'portfolio_id' => (int) $this->id,
            'user_id' => $userId,
            'parent_id' => $rootParentId,
            'reply_to_name' => $rootParentId ? $replyToName : '',
            'body' => $body,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $list = is_array($this->comments) ? $this->comments : [];
        $list[] = $comment;
        $this->comments = $list;
        $this->save();

        return $comment;
    }
}
