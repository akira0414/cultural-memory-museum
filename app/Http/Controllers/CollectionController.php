<?php

namespace App\Http\Controllers;

use App\Services\CollectionRepository;
use App\Models\ArchiveItem;
use Illuminate\Http\Request;
use App\Support\CollectionFilters;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CollectionController
{
    public function __construct(private CollectionRepository $collections) {}

    /**
     * 顯示首頁，包含最新的 8 筆檔案與檔案總數。
     * @throws \Illuminate\Validation\ValidationException
     * @return \Illuminate\View\View
     */
    public function home(Request $request): View
    {
        $type = $request->query('type', '');
        $type = is_string($type) && in_array($type, ArchiveItem::TYPES, true) ? $type : '';

        return view('home', [
            'items' => $this->collections->query(['type' => $type])->limit(8)->get()->map(fn ($item) => $this->collections->present($item)),
            'activeType' => $type,
            'total' => ArchiveItem::where('status', 'published')->count(),
        ]);
    }

    /**
     * 顯示檔案列表，支援搜尋、篩選與排序。
     * @throws \Illuminate\Validation\ValidationException
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        try {
            $filters = CollectionFilters::validate($request->query());
        } catch (ValidationException) {
            abort(422, __('search.invalid_filters'));
        }

        $pagination = $this->collections->query($filters)->paginate(CollectionFilters::PAGE_SIZE)->withQueryString();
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

    /**
     * 顯示單一檔案的詳細頁面，包含檔案資訊、相關檔案與文字預覽。
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     * @return \Illuminate\View\View
     */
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
            $chunks = $text === '' ? [__('collection.no_text')] : mb_str_split($text, 3000);
            $documents = array_map(fn ($chunk) => [__('collection.text_preview'), $chunk, __('collection.preview_limit')], $chunks);
        }
        abort_if($page > count($documents), 404);

        return view('collections.show', [
            'item' => $item,
            'related' => $this->collections->related($item),
            'page' => $page,
            'documents' => $documents,
            'returnTo' => $returnTo,
            'documentPages' => count($documents),
        ]);
    }
}
