@extends('layouts.app')
@section('title', $item['title'])
@section('content')
<div class="container detail-page"><div class="breadcrumb"><a href="{{ route('home') }}">首頁</a><span>/</span><a href="{{ route('collections.index') }}">探索館藏</a><span>/</span><span>{{ $item['title'] }}</span></div>@if ($item['status'] !== 'published')<div class="member-alert">目前狀態：{{ $item['status_label'] }}。這份資料尚未公開，僅投稿者與管理員可見。</div>@endif<div class="detail-title"><div><div class="eyebrow">COLLECTION / {{ str_pad($item['id'], 4, '0', STR_PAD_LEFT) }}</div><h1>{{ $item['title'] }}</h1></div><a class="button outline small" href="{{ $returnTo }}#search-results"><x-icon type="arrow-left" /> 返回館藏</a></div>
<div class="detail-grid"><aside class="metadata"><h2>館藏編目資訊</h2><dl>
@foreach ([['資料名稱', $item['title']], ['資料類型', $item['type']], ['館藏編號', ($item['is_demo'] ? 'DEMO-' : 'ARCH-').str_pad($item['id'], 4, '0', STR_PAD_LEFT)], ['數量', $item['quantity']], ['年代', $item['year_label']], ['地點', $item['place']], ['人物', $item['people']], ['事件', $item['event']], ['關鍵字', $item['topic']], ['資料來源', $item['source'] ?? '本網站原創示意素材'], ['提供者', $item['person'].($item['is_demo'] ? '（虛構）' : '')], ['紀錄者', $item['recorder']], ['訪談者', $item['interviewer']], ['訪談日期', $item['interviewDate']], ['公開權限', $item['status'] === 'published' ? '公開瀏覽' : '尚未公開'], ['授權說明', $item['license']]] as [$label, $value])<dt>{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach
</dl><div class="rights-note"><strong>公開瀏覽與其他利用分開說明</strong>請依提供者標示的授權條款利用資料；公開預覽不代表可以自由轉載。</div>@if ($item['media'] && auth()->check() && (auth()->user()->is_admin || $item['media']->item->user_id === auth()->id()))<a class="button outline full" style="margin-top:16px" href="{{ route('media.download', $item['media']) }}">下載你的原始檔</a>@endif</aside><div class="viewer-area"><section class="viewer" id="media-viewer" aria-label="館藏內容預覽">
@if (!$item['is_demo'] && !$item['media'])<div class="empty"><h2>尚未選取檔案</h2><p>你可以回到我的投稿繼續編輯草稿。</p></div>
@elseif ($item['type'] === '照片')
<img src="{{ asset($item['image'] ?? 'images/collection-'.$item['id'].'.svg') }}" alt="{{ $item['title'] }}{{ $item['is_demo'] ? '，介面示範圖片' : '，館藏圖片' }}"><div class="viewer-controls"><span>{{ $item['is_demo'] ? '示範素材 · 僅供介面展示' : '圖片閱讀預覽' }}</span><button data-zoom data-src="{{ asset($item['image'] ?? 'images/collection-'.$item['id'].'.svg') }}" data-title="{{ $item['title'] }}"><x-icon type="maximize" /> 放大檢視</button></div>
@elseif ($item['type'] === '影片')
<video controls preload="metadata" playsinline poster="{{ asset($item['image']) }}" src="{{ $item['preview_url'] ?? asset('assets/harbor-demo.webm') }}" aria-label="{{ $item['title'] }}影片播放">@if ($item['is_demo'])<track kind="captions" srclang="zh-Hant" label="中文說明" src="{{ asset('assets/harbor-demo.vtt') }}" default>@endif</video><div class="viewer-controls"><span>{{ $item['is_demo'] ? '原創插畫動畫 · 6 秒 · 無聲示範' : '影片閱讀預覽' }}</span>@if ($item['is_demo'])<span>示範素材</span>@endif</div>
@elseif ($item['type'] === '音檔')
<div class="audio-view"><svg class="audio-wave" viewBox="0 0 360 80" aria-hidden="true"><rect x="10" y="31" width="7" height="18" rx="3.5" fill="#dfae45" opacity=".8"/><rect x="24.5" y="24" width="7" height="32" rx="3.5" fill="currentColor" opacity=".8"/><rect x="39" y="14" width="7" height="52" rx="3.5" fill="currentColor" opacity=".8"/><rect x="53.5" y="28" width="7" height="24" rx="3.5" fill="currentColor" opacity=".8"/><rect x="68" y="7" width="7" height="66" rx="3.5" fill="#dfae45" opacity=".8"/><rect x="82.5" y="20" width="7" height="40" rx="3.5" fill="currentColor" opacity=".8"/><rect x="97" y="11" width="7" height="58" rx="3.5" fill="currentColor" opacity=".8"/><rect x="111.5" y="26" width="7" height="28" rx="3.5" fill="currentColor" opacity=".8"/><rect x="126" y="17" width="7" height="46" rx="3.5" fill="#dfae45" opacity=".8"/><rect x="140.5" y="5" width="7" height="70" rx="3.5" fill="currentColor" opacity=".8"/><rect x="155" y="23" width="7" height="34" rx="3.5" fill="currentColor" opacity=".8"/><rect x="169.5" y="13" width="7" height="54" rx="3.5" fill="currentColor" opacity=".8"/><rect x="184" y="29" width="7" height="22" rx="3.5" fill="#dfae45" opacity=".8"/><rect x="198.5" y="16" width="7" height="48" rx="3.5" fill="currentColor" opacity=".8"/><rect x="213" y="22" width="7" height="36" rx="3.5" fill="currentColor" opacity=".8"/><rect x="227.5" y="10" width="7" height="60" rx="3.5" fill="currentColor" opacity=".8"/><rect x="242" y="26" width="7" height="28" rx="3.5" fill="#dfae45" opacity=".8"/><rect x="256.5" y="18" width="7" height="44" rx="3.5" fill="currentColor" opacity=".8"/><rect x="271" y="30" width="7" height="20" rx="3.5" fill="currentColor" opacity=".8"/><rect x="285.5" y="23" width="7" height="34" rx="3.5" fill="currentColor" opacity=".8"/><rect x="300" y="15" width="7" height="50" rx="3.5" fill="#dfae45" opacity=".8"/><rect x="314.5" y="27" width="7" height="26" rx="3.5" fill="currentColor" opacity=".8"/><rect x="329" y="19" width="7" height="42" rx="3.5" fill="currentColor" opacity=".8"/><rect x="343.5" y="31" width="7" height="18" rx="3.5" fill="currentColor" opacity=".8"/></svg><h3>{{ $item['title'] }}</h3><p>{{ $item['is_demo'] ? '合成音訊 · 8 秒 · 示範素材' : '音訊閱讀預覽' }}</p><audio controls preload="metadata" src="{{ $item['preview_url'] ?? asset('assets/sound-demo.wav') }}" aria-label="{{ $item['title'] }}音訊播放"></audio></div><div class="viewer-controls"><span>{{ $item['is_demo'] ? '此聲音為合成音訊，並非歷史錄音。' : $item['license'] }}</span></div>
@elseif ($item['media']?->extension === 'pdf')<iframe class="pdf-frame" src="{{ $item['preview_url'] }}" title="{{ $item['title'] }} PDF 閱讀器"></iframe><div class="viewer-controls"><span>PDF 閱讀預覽</span><a class="viewer-button" href="{{ $item['preview_url'] }}" target="_blank" rel="noopener">另開閱讀器 <x-icon type="arrow-up-right" /></a></div>
@else
<div class="document-reader" data-document-reader data-current-page="{{ $page }}">
    @foreach (['上方', '下方'] as $position)
        <nav class="viewer-controls document-toolbar" aria-label="文檔{{ $position }}翻頁">
            <a class="viewer-button" data-document-step="-1" @if ($page > 1) href="{{ route('collections.show', ['id' => $item['id'], 'page' => $page - 1, 'return' => $returnTo]) }}#media-viewer" @else aria-disabled="true" @endif><x-icon type="arrow-left" /> 上一頁</a>
            <span data-document-status @if ($loop->first) role="status" @endif>第 {{ $page }} / {{ $documentPages }} 頁</span>
            <a class="viewer-button" data-document-step="1" @if ($page < $documentPages) href="{{ route('collections.show', ['id' => $item['id'], 'page' => $page + 1, 'return' => $returnTo]) }}#media-viewer" @else aria-disabled="true" @endif>下一頁 <x-icon type="arrow-right" /></a>
        </nav>
        @if ($loop->first)
            <div class="doc-wrap document-track" tabindex="0" role="region" aria-label="文檔紙頁，可向左或向右翻頁">
                @foreach ($documents as [$heading, $body, $note])
                    <div class="document-slide" data-page-url="{{ route('collections.show', ['id' => $item['id'], 'page' => $loop->iteration, 'return' => $returnTo]) }}#media-viewer" @if ($loop->iteration !== $page) hidden @endif>
                        <div class="doc-page">
                            <div class="doc-caption">{{ $item['is_demo'] ? '文化記憶 · 示範手稿' : '文檔文字預覽' }}</div>
                            <h3>{{ $heading }}</h3>
                            <p class="document-text">{{ $body }}</p>
                            <p>{{ $note }}</p>
                            <div class="doc-no">— {{ $loop->iteration }} —</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endforeach
</div>
@endif
</section><p class="viewer-caption">{{ $item['is_demo'] ? '示範資料｜素材與故事為展示用途，並非真實歷史館藏。' : '提供者：'.$item['person'].' · '.$item['license'] }}</p><section class="detail-notes"><h2>資料說明</h2><p>{{ $item['desc'] }}</p><div class="catalog-notes"><h2>編目備註</h2><p>{{ $item['notes'] }}</p></div><div class="tags"><a class="tag" href="{{ route('collections.index', ['q' => $item['topic']]) }}"># {{ $item['topic'] }}</a><a class="tag" href="{{ route('collections.index', ['place' => $item['place']]) }}"># {{ $item['place'] }}</a>@if ($item['is_demo'])<span class="tag"># 示範館藏</span>@endif</div></section></div></div>
<section class="section"><div class="section-head"><div><div class="eyebrow">MORE MEMORIES TO DISCOVER</div><h2>與這段記憶相遇的故事</h2></div><a class="text-link" href="{{ route('collections.index') }}">更多館藏 <x-icon type="arrow-up-right" /></a></div><div class="cards">@foreach ($related as $other)<x-card :item="$other" />@endforeach</div></section></div>
@endsection
