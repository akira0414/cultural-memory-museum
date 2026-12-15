<?php

namespace App\Http\Controllers;

use App\Models\ArchiveItem;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModerationController
{
    /**
     * 顯示審核頁面。
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_admin, 403);
        return view('admin.index', ['items' => ArchiveItem::where('status', 'pending')->with(['user', 'media'])->oldest()->paginate(12)]);
    }

    /**
     * 審核投稿。
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\ArchiveItem $item
     * @return \Illuminate\Http\RedirectResponse
     */
    public function review(Request $request, ArchiveItem $item): RedirectResponse
    {
        abort_unless($request->user()->is_admin, 403);
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])], 'review_note' => ['required_if:decision,reject', 'nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($request, $item, $data): void {
            $locked = ArchiveItem::lockForUpdate()->findOrFail($item->id);
            abort_unless($locked->status === 'pending', 409, __('admin.conflict'));
            if ($data['decision'] === 'approve') abort_unless($locked->media && $locked->rights_confirmed
                && in_array($locked->license, array_slice(ArchiveItem::LICENSES, 0, 3), true)
                && \Illuminate\Support\Facades\Storage::disk('local')->exists($locked->media->path), 422);
            $locked->update(['status' => $data['decision'] === 'approve' ? 'published' : 'rejected',
                'published_at' => $data['decision'] === 'approve' ? now() : null,
                'reviewed_by' => $request->user()->id, 'review_note' => $data['review_note'] ?? null]);
        });
        return redirect()->route('admin')->with('status', $data['decision'] === 'approve' ? __('admin.published') : __('admin.returned'));
    }
}
