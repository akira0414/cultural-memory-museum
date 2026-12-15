<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class MediaInspector
{
    public function inspect(UploadedFile $file): array
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['media_file' => $message]);
        if (!$file->isValid() || $file->getSize() < 1 || $file->getSize() > 100 * 1024 * 1024) {
            $fail(__('檔案必須有效且介於 1 位元組至 100 MB。'));
        }
        $extension = strtolower($file->getClientOriginalExtension());
        $allowed = [
            'jpg' => ['照片', ['image/jpeg']], 'jpeg' => ['照片', ['image/jpeg']],
            'png' => ['照片', ['image/png']], 'webp' => ['照片', ['image/webp']],
            'mp4' => ['影片', ['video/mp4', 'application/mp4']], 'webm' => ['影片', ['video/webm']],
            'mp3' => ['音檔', ['audio/mpeg']], 'wav' => ['音檔', ['audio/x-wav', 'audio/wav', 'audio/vnd.wave']],
            'm4a' => ['音檔', ['audio/mp4', 'audio/x-m4a', 'video/mp4', 'application/mp4']],
            'ogg' => ['音檔', ['audio/ogg', 'application/ogg']],
            'pdf' => ['文檔', ['application/pdf']], 'txt' => ['文檔', ['text/plain']],
            'docx' => ['文檔', ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/octet-stream']],
        ];
        $mime = $file->getMimeType();
        if (!isset($allowed[$extension]) || !in_array($mime, $allowed[$extension][1], true)) {
            $fail(__('不支援的格式，或副檔名與實際檔案內容不符。'));
        }
        $type = $allowed[$extension][0];
        if ($type === '照片') {
            $dimensions = @getimagesize($file->getPathname());
            if (!$dimensions || $dimensions[0] * $dimensions[1] > 40000000) $fail(__('圖片無法辨識，或超過 4,000 萬像素。'));
        }
        $head = file_get_contents($file->getPathname(), false, null, 0, 16);
        if ($extension === 'pdf' && !str_starts_with($head, '%PDF-')) $fail(__('PDF 檔案內容不正確。'));
        if (in_array($extension, ['mp4', 'm4a'], true) && substr($head, 4, 4) !== 'ftyp') $fail(__('MP4／M4A 檔案內容不正確。'));
        if ($extension === 'webm' && !str_starts_with($head, "\x1a\x45\xdf\xa3")) $fail(__('WebM 檔案內容不正確。'));
        if ($extension === 'wav' && (!str_starts_with($head, 'RIFF') || substr($head, 8, 4) !== 'WAVE')) $fail(__('WAV 檔案內容不正確。'));
        if ($extension === 'ogg' && !str_starts_with($head, 'OggS')) $fail(__('OGG 檔案內容不正確。'));
        $text = null;
        if ($extension === 'txt') {
            $text = file_get_contents($file->getPathname(), false, null, 0, 524288);
            // A bounded, valid UTF-8 prefix is sufficient for the reading preview.
            $text = mb_strcut($text, 0, strlen($text), 'UTF-8');
            if (str_contains($text, "\0") || !mb_check_encoding($text, 'UTF-8')) $fail(__('文字文件請使用 UTF-8 編碼。'));
        }
        if ($extension === 'docx') $text = $this->docxText($file, $fail);
        $mime = match ($extension) { 'm4a' => 'audio/mp4', 'wav' => 'audio/wav', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', default => $mime };
        return ['extension' => $extension, 'mime_type' => $mime, 'type' => $type,
            'preview_text' => $text === null ? null : mb_substr($text, 0, 20000),
            'checksum' => hash_file('sha256', $file->getPathname())];
    }

    private function docxText(UploadedFile $file, callable $fail): string
    {
        $zip = new \ZipArchive;
        if ($zip->open($file->getPathname()) !== true) $fail(__('Word 文件無法開啟。'));
        try {
            if ($zip->numFiles > 2048) $fail(__('Word 文件內含過多項目。'));
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i); $total += $stat['size'];
                if ($stat['size'] > 20000000 || $total > 100000000 || str_ends_with(strtolower($stat['name']), 'vbaproject.bin')) {
                    $fail(__('Word 文件包含不支援的巨集或過大的解壓縮內容。'));
                }
            }
            $document = $zip->getFromName('word/document.xml', 2000001);
            $types = $zip->getFromName('[Content_Types].xml', 262144);
            if ($document === false || $types === false || strlen($document) > 2000000 || stripos($types, 'macroEnabled') !== false) $fail(__('不是可支援的 DOCX 文件。'));
            if (!mb_check_encoding($document, 'UTF-8') || stripos($document, '<!DOCTYPE') !== false || stripos($document, '<!ENTITY') !== false) $fail(__('Word 文件的 XML 內容不支援。'));
            $dom = new \DOMDocument;
            if (!$dom->loadXML($document, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) $fail(__('Word 文件內容無法解析。'));
            $lines = [];
            foreach ($dom->getElementsByTagNameNS('*', 'p') as $paragraph) {
                $line = '';
                foreach ($paragraph->getElementsByTagNameNS('*', 't') as $node) $line .= $node->textContent;
                if (trim($line) !== '') $lines[] = $line;
            }
            return implode("\n\n", $lines);
        } finally { $zip->close(); }
    }
}
