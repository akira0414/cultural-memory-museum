<?php

namespace App\Http\Controllers;

use App\Services\CollectionRepository;
use App\Models\ArchiveItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CollectionController
{
    public function __construct(private CollectionRepository $collections) {}

    public function home(Request $request): View
    {
        $type = $request->query('type', '');
        $type = is_string($type) && in_array($type, ['照片', '影片', '文檔', '音檔'], true) ? $type : '';

        return view('home', [
            'items' => $this->collections->query(['type' => $type])->limit(8)->get()->map(fn ($item) => $this->collections->present($item)),
            'activeType' => $type,
            'counts' => ArchiveItem::where('status', 'published')->selectRaw('media_type, COUNT(*) AS total')->groupBy('media_type')->pluck('total', 'media_type'),
            'total' => ArchiveItem::where('status', 'published')->count(),
        ]);
    }

    public function index(Request $request): View
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:200'],
            'type' => ['nullable', Rule::in(['照片', '影片', '文檔', '音檔'])],
            'era' => ['nullable', 'integer', 'min:1000', 'max:2090', 'multiple_of:10'],
            'place' => ['nullable', 'string', 'max:200'],
            'sort' => ['nullable', Rule::in(['default', 'year-desc', 'year-asc', 'title'])],
            'yearFrom' => ['nullable', 'integer', 'min:1000', 'max:2100'],
            'yearTo' => ['nullable', 'integer', 'min:1000', 'max:2100'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        if ($validator->fails()) {
            abort(422, '搜尋條件格式不正確，請清除條件後重試。');
        }

        $filters = array_map(fn ($value) => $value ?? '', $validator->validated());
        $filters = array_merge(['q' => '', 'type' => '', 'era' => '', 'place' => '', 'sort' => 'default', 'yearFrom' => '', 'yearTo' => ''], $filters);
        abort_if($filters['yearFrom'] !== '' && $filters['yearTo'] !== '' && (int) $filters['yearFrom'] > (int) $filters['yearTo'], 422);

        $pagination = $this->collections->query($filters)->paginate(24)->withQueryString();
        return view('collections.index', [
            'items' => $pagination->getCollection()->map(fn ($item) => $this->collections->present($item)),
            'filters' => $filters,
            'pagination' => $pagination,
            'typeCounts' => ArchiveItem::where('status', 'published')->selectRaw('media_type, COUNT(*) AS total')->groupBy('media_type')->pluck('total', 'media_type'),
            'archiveTotal' => ArchiveItem::where('status', 'published')->count(),
            'decades' => ArchiveItem::where('status', 'published')->whereNotNull('year_start')->pluck('year_start')->map(fn ($year) => (int) (floor($year / 10) * 10))->unique()->sort()->values(),
            'locations' => ArchiveItem::where('status', 'published')->whereNotNull('place')->distinct()->orderBy('place')->pluck('place'),
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $item = $this->collections->find($id, $request->user());
        abort_unless($item, 404);

        $page = filter_var($request->query('page', 1), FILTER_VALIDATE_INT);
        abort_if($page === false || $page < 1, 404);
        $returnTo = $request->query('return');
        $returnTo = is_string($returnTo) && preg_match('~^/collections(?:\?[^\r\n#]*)?$~D', $returnTo)
            ? $returnTo : route('collections.index', absolute: false);
        $documents = [
            ['地方生活手記', '清晨的街道慢慢醒來，店家拉開門，巷口傳來熟悉的招呼。生活中的每一件小事，都是一個地方獨有的記憶。', '這份文字為網站閱讀器示例，並非真實歷史檔案。'],
            ['街坊與日常', '午後，人們在騎樓下歇腳，談著天氣、家人與明天的工作。留下這些故事，讓後來的人也能想像那時的日常。', '正式文件可逐頁閱讀，並附上來源、作者與授權說明。'],
            ['將故事留給未來', '記憶或許片段，卻能彼此連結。一張照片、一段聲音，或幾句寫在紙上的文字，都能成為認識生活的入口。', '本文件共三頁，內容與圖像均為原創示範。'],
        ];

        if (!$item['is_demo']) {
            $text = $item['media']?->preview_text ?? '';
            $chunks = $text === '' ? ['此文件沒有可擷取的文字內容。'] : mb_str_split($text, 3000);
            $documents = array_map(fn ($chunk) => ['文字閱讀預覽', $chunk, '文字預覽最多節錄 20,000 字；完整檔案由投稿者與管理員管理。'], $chunks);
        }
        abort_if($page > count($documents), 404);

        return view('collections.show', [
            'item' => $item,
            'related' => $this->collections->related($item),
            'page' => $page,
            'document' => $documents[$page - 1],
            'returnTo' => $returnTo,
            'documentPages' => count($documents),
        ]);
    }
}
