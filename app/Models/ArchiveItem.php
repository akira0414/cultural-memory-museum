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
    public const STATUSES = [
        'draft' => 'collection.status_draft',
        'pending' => 'collection.status_pending',
        'published' => 'collection.status_published',
        'rejected' => 'collection.status_rejected',
    ];

    // Form values and stored metadata stay in their original language.
    public const TYPE_KEYS = [
        '照片' => 'collection.photo',
        '影片' => 'collection.video',
        '文檔' => 'collection.document',
        '音檔' => 'collection.audio',
    ];

    public static function optionLabel(?string $value): string
    {
        $key = self::TYPE_KEYS[$value] ?? match ($value) {
            '請選擇' => 'upload.choose',
            '同意公開瀏覽，其他利用須另行取得授權' => 'collection.license_view_only',
            'CC BY 4.0（姓名標示）' => 'collection.license_by',
            'CC BY-NC 4.0（姓名標示－非商業性）' => 'collection.license_by_nc',
            '授權尚待確認（正式版不公開）' => 'collection.license_unconfirmed',
            '僅供本網站概念展示' => 'collection.demo_license',
            default => null,
        };

        return $key ? __($key) : (string) $value;
    }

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
