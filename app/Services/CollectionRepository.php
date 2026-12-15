<?php

namespace App\Services;

use App\Models\ArchiveItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CollectionRepository
{
    public function all(): Collection
    {
        return $this->query()->get()->map(fn ($item) => $this->present($item));
    }

    public function find(int $id, ?User $user = null): ?array
    {
        $item = ArchiveItem::with(['user', 'media'])->find($id);
        return $item && $item->visibleTo($user) ? $this->present($item) : null;
    }

    public function query(array $filters = []): Builder
    {
        $query = ArchiveItem::query()->where('status', 'published')->with(['user', 'media']);
        $terms = preg_split('/\s+/u', mb_strtolower(trim($filters['q'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($terms as $term) {
            $literal = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
            $query->whereRaw("search_text LIKE ? ESCAPE '!'", ['%'.$literal.'%']);
        }
        if (!empty($filters['type'])) $query->where('media_type', $filters['type']);
        if (!empty($filters['place'])) $query->where('place', $filters['place']);
        if (!empty($filters['era'])) $query->whereNotNull('year_start')->where('year_start', '<=', (int) $filters['era'] + 9)->whereRaw('COALESCE(year_end, year_start) >= ?', [(int) $filters['era']]);
        if (!empty($filters['yearFrom'])) $query->whereNotNull('year_start')->whereRaw('COALESCE(year_end, year_start) >= ?', [(int) $filters['yearFrom']]);
        if (!empty($filters['yearTo'])) $query->whereNotNull('year_start')->where('year_start', '<=', (int) $filters['yearTo']);
        return match ($filters['sort'] ?? 'default') {
            'year-desc' => $query->orderByRaw('year_start IS NULL')->orderByDesc('year_start')->orderBy('id'),
            'year-asc' => $query->orderByRaw('year_start IS NULL')->orderBy('year_start')->orderBy('id'),
            'title' => $query->orderBy('title')->orderBy('id'),
            default => $query->orderByDesc('published_at')->orderBy('id'),
        };
    }

    public function search(array $filters): Collection { return $this->query($filters)->get()->map(fn ($item) => $this->present($item)); }

    public function related(array $item): Collection
    {
        return ArchiveItem::where('status', 'published')->where('id', '!=', $item['id'])
            ->with(['user', 'media'])->orderByRaw('CASE WHEN media_type = ? THEN 0 ELSE 1 END', [$item['type']])
            ->latest('published_at')->limit(4)->get()->map(fn ($other) => $this->present($other));
    }

    public function present(ArchiveItem $item): array
    {
        $demo = $item->demo_data ?? [];
        $media = $item->media;
        $fallback = match ($item->media_type) { '音檔' => 4, '文檔' => 3, default => 2 };
        $image = $item->is_demo ? ($demo['image'] ?? 'images/collection-'.($demo['id'] ?? $fallback).'.svg')
            : ($media && $item->media_type === '照片' ? route('media.preview', $media) : 'images/placeholder-'.($item->media_type ?? '文檔').'.svg');
        return [
            'id' => $item->id, 'title' => $item->title, 'type' => $item->media_type ?? __('collection.unspecified'),
            'year' => $item->year_start, 'year_label' => $item->is_demo && $item->period_text === $item->year_start.' 年（示例）'
                ? __('collection.demo_year', ['year' => $item->year_start])
                : ($item->period_text ?: ($item->year_start ?: __('collection.undated'))),
            'place' => $item->place ?: __('collection.unknown_place'), 'desc' => $item->description ?? '', 'notes' => $item->notes ?? '',
            'person' => $item->is_demo ? ($demo['person'] ?? __('collection.demo_contributor')) : ($item->user?->name ?? __('collection.unspecified')),
            'event' => $item->event ?: __('collection.unspecified'), 'people' => $item->people ?: __('collection.unspecified'),
            'topic' => $item->keywords[0] ?? ($item->category ?: __('collection.default_topic')), 'keywords' => $item->keywords ?? [],
            'image' => $image, 'duration' => $item->is_demo ? ($demo['duration'] ?? '') : '',
            'source' => $item->source ?: __('collection.unspecified'), 'license' => $item->license ?: __('collection.rights_pending'),
            'is_demo' => $item->is_demo, 'status' => $item->status, 'status_label' => __(ArchiveItem::STATUSES[$item->status]),
            'recorder' => $item->recorder ?: __('collection.unspecified'), 'interviewer' => $item->interviewer ?: __('collection.not_applicable'),
            'interviewDate' => $item->interview_date?->format('Y-m-d') ?? __('collection.not_applicable'),
            'quantity' => $item->quantity, 'media' => $media,
            'preview_url' => $media && !in_array($media->extension, ['txt', 'docx'], true) ? route('media.preview', $media) : null,
        ];
    }
}
