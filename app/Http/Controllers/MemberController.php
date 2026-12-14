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
    public function index(Request $request): View
    {
        return view('member.index', ['items' => $request->user()->items()->with('media')->latest()->paginate(12)]);
    }
    public function create(): View { return view('upload', ['record' => null]); }
    public function edit(Request $request, ArchiveItem $item): View
    {
        abort_unless($item->editableBy($request->user()), 403);
        return view('upload', ['record' => $item->load('media')]);
    }
    public function store(StoreCollectionRequest $request, CollectionWriter $writer): RedirectResponse
    {
        $item = $writer->save($request->user(), $request->validated(), $request->file('media_file'));
        return redirect()->route('member')->with('status', $item->status === 'pending' ? '投稿已儲存並送交審核；通過後會公開。' : '草稿已儲存，可於我的投稿繼續編輯。');
    }
    public function update(StoreCollectionRequest $request, ArchiveItem $item, CollectionWriter $writer): RedirectResponse
    {
        abort_unless($item->editableBy($request->user()), 403);
        $writer->save($request->user(), $request->validated(), $request->file('media_file'), $item);
        return redirect()->route('member')->with('status', $request->input('intent') === 'submit' ? '已重新送交審核。' : '草稿已更新。');
    }
}
