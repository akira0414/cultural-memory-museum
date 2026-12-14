<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ArchiveItem extends Model
{
    public const TYPES = ['照片', '影片', '文檔', '音檔'];
    public const LICENSES = [
        '同意公開瀏覽，其他利用須另行取得授權',
        'CC BY 4.0（姓名標示）',
        'CC BY-NC 4.0（姓名標示－非商業性）',
        '授權尚待確認（正式版不公開）',
    ];
    public const STATUSES = ['draft' => '草稿', 'pending' => '待審核', 'published' => '已發布', 'rejected' => '待補件'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'keywords' => 'array', 'demo_data' => 'array', 'is_demo' => 'boolean',
            'rights_confirmed' => 'boolean', 'published_at' => 'datetime', 'interview_date' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            $item->search_text = mb_strtolower(implode(' ', array_filter([
                $item->title, $item->description, $item->notes, $item->people,
                $item->event, $item->place, $item->period_text, $item->year_start,
                $item->category, $item->source, $item->recorder, $item->interviewer,
                implode(' ', $item->keywords ?? []), $item->media_type,
            ], fn ($value) => $value !== null && $value !== '')));
        });
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function media(): HasOne { return $this->hasOne(StoredMedia::class); }
    public function visibleTo(?User $user): bool
    {
        return $this->status === 'published' || ($user && ($user->is_admin || $this->user_id === $user->id));
    }
    public function editableBy(User $user): bool
    {
        return $this->user_id === $user->id && in_array($this->status, ['draft', 'rejected'], true);
    }
}
