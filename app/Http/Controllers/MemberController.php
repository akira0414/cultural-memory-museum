<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCollectionRequest;
use App\Models\ArchiveItem;
use App\Services\CollectionWriter;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MemberController
{
    /**
     * 顯示會員中心頁面。
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        return view('member.index', ['items' => $request->user()->items()->with('media')->latest()->paginate(12)]);
    }
    /**
     * 顯示上傳表單。
     * @return \Illuminate\View\View
     */
    public function create(): View { return view('upload', ['record' => null]); }

    /**
     * 顯示編輯表單。
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\ArchiveItem $item
     * @return \Illuminate\View\View
     */
    public function edit(Request $request, ArchiveItem $item): View
    {
        abort_unless($item->editableBy($request->user()), 403);
        return view('upload', ['record' => $item->load('media')]);
    }

    /**
     * 儲存新的投稿。
     * @param \App\Http\Requests\StoreCollectionRequest $request
     * @param \App\Services\CollectionWriter $writer
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StoreCollectionRequest $request, CollectionWriter $writer): RedirectResponse
    {
        $item = $writer->save($request->user(), $request->validated(), $request->file('media_file'));
        return redirect()->route('member')->with('status', $item->status === 'pending' ? __('member.submitted') : __('member.saved'));
    }

    /**
     * 更新投稿。
     * @param \App\Http\Requests\StoreCollectionRequest $request
     * @param \App\Models\ArchiveItem $item
     * @param \App\Services\CollectionWriter $writer
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(StoreCollectionRequest $request, ArchiveItem $item, CollectionWriter $writer): RedirectResponse
    {
        abort_unless($item->editableBy($request->user()), 403);
        $writer->save($request->user(), $request->validated(), $request->file('media_file'), $item);
        return redirect()->route('member')->with('status', $request->input('intent') === 'submit' ? __('member.resubmitted') : __('member.updated_draft'));
    }
}
