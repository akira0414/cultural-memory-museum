<?php

namespace App\Http\Controllers;

use App\Models\StoredMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController
{
    /**
     * 預覽媒體文件。
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\StoredMedia $media
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function preview(Request $request, StoredMedia $media): BinaryFileResponse
    {
        abort_unless($media->item->visibleTo($request->user()), 404);
        abort_unless(in_array($media->extension, ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'webm', 'mp3', 'wav', 'm4a', 'ogg', 'pdf'], true), 404);
        abort_unless(Storage::disk('local')->exists($media->path), 404);
        return response()->file(Storage::disk('local')->path($media->path), [
            'Content-Type' => $media->mime_type, 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'same-origin',
        ]);
    }

    /**
     * 下載媒體文件。
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\StoredMedia $media
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function download(Request $request, StoredMedia $media): BinaryFileResponse
    {
        abort_unless($request->user()->is_admin || $media->item->user_id === $request->user()->id, 404);
        abort_unless(Storage::disk('local')->exists($media->path), 404);
        return response()->download(Storage::disk('local')->path($media->path), $media->original_name,
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
