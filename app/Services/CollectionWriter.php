<?php

namespace App\Services;

use App\Models\ArchiveItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CollectionWriter
{
    public function __construct(private MediaInspector $inspector) {}

    public function save(User $user, array $data, ?UploadedFile $file, ?ArchiveItem $existing = null): ArchiveItem
    {
        $info = $file ? $this->inspector->inspect($file) : null;
        if ($info && !empty($data['type']) && $info['type'] !== $data['type']) {
            throw ValidationException::withMessages(['type' => __('資料類型與檔案實際內容不符。')]);
        }
        if ($existing && !$existing->editableBy($user)) abort(403);
        if (!$file && $existing?->media && !empty($data['type']) && $existing->media_type !== $data['type']) {
            throw ValidationException::withMessages(['type' => __('變更資料類型時請重新選擇對應檔案。')]);
        }
        $keywords = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,，\n]/u', $data['keywords'] ?? '')))));
        if (count($keywords) > 20 || collect($keywords)->contains(fn ($tag) => mb_strlen($tag) > 40)) {
            throw ValidationException::withMessages(['keywords' => __('最多 20 個關鍵字，每個最多 40 字。')]);
        }
        $path = $file ? Storage::disk('local')->putFileAs('originals', $file, Str::uuid().'.'.$info['extension']) : null;
        $oldPath = null;
        try {
            $item = DB::transaction(function () use ($user, $data, $file, $info, $path, $existing, $keywords, &$oldPath): ArchiveItem {
                // Lock and recheck so an item cannot be edited after another request submits it.
                $item = $existing ? ArchiveItem::lockForUpdate()->findOrFail($existing->id) : new ArchiveItem;
                if ($existing && !$item->editableBy($user)) abort(403);
                $item->fill([
                    'user_id' => $user->id, 'title' => $data['title'],
                    'media_type' => $info['type'] ?? ($data['type'] ?? null),
                    'quantity' => $data['quantity'], 'category' => $data['category'] ?? null,
                    'period_text' => $data['time'] ?? null, 'year_start' => $data['year_start'] ?? null,
                    'year_end' => $data['year_end'] ?? null, 'place' => $data['place'] ?? null,
                    'people' => $data['people'] ?? null, 'event' => $data['event'] ?? null,
                    'source' => $data['source'] ?? null, 'recorder' => $data['recorder'] ?? null,
                    'interviewer' => $data['interviewer'] ?? null, 'interview_date' => $data['interviewDate'] ?? null,
                    'keywords' => $keywords, 'description' => $data['description'] ?? null,
                    'notes' => $data['notes'] ?? null, 'license' => $data['license'] ?? null,
                    'rights_confirmed' => !empty($data['agreement']), 'is_demo' => false,
                    'status' => $data['intent'] === 'submit' ? 'pending' : 'draft',
                    'review_note' => null, 'reviewed_by' => null,
                ]);
                $item->save();
                if ($file) {
                    $oldPath = $item->media?->path;
                    $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                    $item->media()->updateOrCreate([], [
                        'path' => $path, 'original_name' => mb_substr($name, 0, 200),
                        'size' => $file->getSize(), 'mime_type' => $info['mime_type'],
                        'extension' => $info['extension'], 'checksum' => $info['checksum'],
                        'preview_text' => $info['preview_text'],
                    ]);
                }
                return $item;
            });
        } catch (\Throwable $exception) {
            if ($path) Storage::disk('local')->delete($path);
            throw $exception;
        }
        if ($oldPath && $oldPath !== $path) Storage::disk('local')->delete($oldPath);
        return $item;
    }
}
