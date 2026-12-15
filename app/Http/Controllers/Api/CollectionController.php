<?php

namespace App\Http\Controllers\Api;

use App\Models\ArchiveItem;
use App\Services\CollectionRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use App\Support\CollectionFilters;

class CollectionController
{
    public function __construct(private CollectionRepository $collections) {}

    /**
     * 顯示館藏列表。
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $filters = CollectionFilters::validate($request->query(), allowPageSize: true);
        $page = $this->collections->query($filters)->paginate((int) ($filters['per_page'] ?? CollectionFilters::PAGE_SIZE),
            page: (int) ($filters['page'] ?? 1));
        return response()->json([
            'data' => $page->getCollection()->map(fn ($item) => $this->fields($item)),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(), 'total' => $page->total(),
            ],
        ]);
    }

    /**
     * 顯示館藏詳情。
     * @param string $id
     */
    public function show(string $id): JsonResponse
    {
        $item = $this->collections->query()->find($id);
        abort_unless($item, 404, '找不到館藏。');
        return response()->json(['data' => $this->fields($item) + [
            'description' => $item->description,
            'source' => $item->source,
            'event' => $item->event,
            'people' => $item->people,
            'preview_text' => $item->media?->preview_text,
        ]]);
    }

    /**
     * 取得館藏的必要欄位。
     * @param \App\Models\ArchiveItem $item
     * @return array
     */
    private function fields(ArchiveItem $item): array
    {
        $data = Arr::only($this->collections->present($item), [
            'id', 'title', 'type', 'year', 'year_label', 'place', 'person', 'keywords',
            'license', 'image', 'preview_url', 'is_demo',
        ]);
        $data['image'] = url($data['image']);
        $data['year_label'] = (string) $data['year_label'];
        return $data;
    }
}
