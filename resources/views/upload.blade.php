@extends('layouts.app')
@section('title', __('分享你的記憶'))
@section('content')
@php
$fields = $record ? ['title'=>$record->title, 'type'=>$record->media_type, 'quantity'=>$record->quantity, 'category'=>$record->category, 'time'=>$record->period_text, 'year_start'=>$record->year_start, 'year_end'=>$record->year_end, 'place'=>$record->place, 'source'=>$record->source, 'recorder'=>$record->recorder, 'people'=>$record->people, 'event'=>$record->event, 'keywords'=>implode('，', $record->keywords ?? []), 'interviewer'=>$record->interviewer, 'interviewDate'=>$record->interview_date?->format('Y-m-d'), 'description'=>$record->description, 'notes'=>$record->notes, 'license'=>$record->license] : [];
@endphp
<div class="container ref-upload-page"><header class="ref-page-title"><div><div class="breadcrumb"><a href="{{ route('home') }}">{{ __('首頁') }}</a><span>/</span><span>{{ __('分享你的記憶') }}</span></div><div class="eyebrow">SHARE YOUR MEMORIES</div><h1>{{ $record ? __('編輯館藏草稿') : __('分享你的記憶｜上傳館藏') }}</h1><p>{{ __('從一份檔案開始，寫下它的來源、脈絡與你想留下的故事。') }}</p></div><a class="text-link" href="{{ route('collections.index') }}">{{ __('返回探索館藏') }} <x-icon type="arrow-right" /></a></header>
<div class="notice">{{ __('檔案與編目會實際儲存在網站。可先存草稿；送審後，只有管理員通過審核的資料才會出現在公開搜尋。') }}</div>
@include('components.server-errors')
@if ($record?->review_note)<div class="notice">{{ __('補件說明：') }}{{ $record->review_note }}</div>@endif
<div class="upload-form"><form id="upload-form" method="POST" enctype="multipart/form-data" action="{{ $record ? route('member.update', $record) : route('upload.store') }}" data-has-file="{{ $record?->media ? 'true' : 'false' }}" novalidate data-restart-url="{{ route('upload') }}" data-collections-url="{{ route('collections.index') }}"><div id="form-errors" class="form-errors" role="alert" tabindex="-1" hidden></div>@csrf @if ($record) @method('PATCH') @endif <fieldset id="upload-fields">
<section class="form-panel"><h2><span>01</span> {{ __('選擇數位檔案') }}</h2><p class="panel-intro">{{ __('每份館藏一個檔案，上限 100 MB。支援照片、影片、文檔與音檔；文檔可產生文字閱讀預覽，其他媒體依瀏覽器支援情況預覽。') }}</p><label class="drop-zone" id="drop-zone"><div class="upload-icon" aria-hidden="true"><x-icon type="upload" /></div><strong>{{ __('將檔案拖曳至此，或點選下方按鈕') }}</strong><span>{{ __('照片 · 影片 · 文檔 · 音檔') }}</span><span class="file-picker">{{ __('選擇檔案') }}</span><input id="file-input" name="media_file" type="file" accept=".jpg,.jpeg,.png,.webp,.mp4,.webm,.pdf,.txt,.docx,.mp3,.wav,.m4a,.ogg" @required(!$record?->media) aria-label="{{ __('選擇要預覽的檔案') }}"></label>@if ($record?->media)<p class="notice">{{ __('已儲存：') }}{{ $record->media->original_name }}{{ __('。保留原檔即可不再選取；重新選擇將取代原檔。') }}</p>@endif<div id="file-preview" class="file-preview" role="status" aria-live="polite"></div></section>
<section class="form-panel"><h2><span>02</span> {{ __('填寫編目資訊') }}</h2><p class="panel-intro">{{ __('帶有 * 的欄位為送審必填；草稿可先只填名稱。若知道確定的年份，可填下方起訖年份以供年代篩選；不確定的時間保留原始描述。') }}</p><div class="form-grid">
<x-field label="{{ __('資料名稱') }}" name="title" :value="$fields['title'] ?? null" :required="true" :wide="true" placeholder="{{ __('為這份記憶取個名字') }}" />
<x-field label="{{ __('資料類型') }}" name="type" :value="$fields['type'] ?? null" type="select" :required="true" :values="['請選擇', '照片', '影片', '文檔', '音檔']" />
<x-field label="{{ __('數量') }}" name="quantity" :value="$fields['quantity'] ?? null" type="number" :required="true" />
<x-field label="{{ __('類別補充說明') }}" name="category" :value="$fields['category'] ?? null" :wide="true" placeholder="{{ __('例如：家族照片、田野紀錄、生活手稿') }}" />
<x-field label="{{ __('時間／年代') }}" name="time" :value="$fields['time'] ?? null" placeholder="{{ __('例如：約 1960 年代，或年代待考') }}" help="{{ __('保留原始描述，不必推算無法確認的年份。') }}" />
<x-field label="{{ __('起始年份（西元）') }}" name="year_start" :value="$fields['year_start'] ?? null" type="year" />
<x-field label="{{ __('結束年份（選填）') }}" name="year_end" :value="$fields['year_end'] ?? null" type="year" />
<x-field label="{{ __('地點') }}" name="place" :value="$fields['place'] ?? null" placeholder="{{ __('例如：臺北市大同區') }}" />
<x-field label="{{ __('資料來源') }}" name="source" :value="$fields['source'] ?? null" :required="true" placeholder="{{ __('例如：家族收藏、本人拍攝') }}" />
<x-field label="{{ __('紀錄者') }}" name="recorder" :value="$fields['recorder'] ?? null" />
<x-field label="{{ __('人物') }}" name="people" :value="$fields['people'] ?? null" />
<x-field label="{{ __('事件') }}" name="event" :value="$fields['event'] ?? null" />
<x-field label="{{ __('關鍵字') }}" name="keywords" :value="$fields['keywords'] ?? null" :wide="true" placeholder="{{ __('例如：老街、商行、家族（以逗號分隔）') }}" />
<x-field label="{{ __('訪談者') }}" name="interviewer" :value="$fields['interviewer'] ?? null" />
<x-field label="{{ __('訪談日期') }}" name="interviewDate" :value="$fields['interviewDate'] ?? null" type="date" />
</div></section>
<section class="form-panel"><h2><span>03</span> {{ __('補充故事與編目備註') }}</h2><p class="panel-intro">{{ __('說明「資料裡有什麼」，也記錄「哪些細節仍待確認」。兩者分開，方便未來查找與整理。') }}</p><div class="form-grid"><x-field label="{{ __('資料說明') }}" name="description" :value="$fields['description'] ?? null" type="textarea" :wide="true" placeholder="{{ __('描述背景故事、拍攝場景或內容重點…') }}" /><x-field label="{{ __('編目備註') }}" name="notes" :value="$fields['notes'] ?? null" type="textarea" :wide="true" placeholder="{{ __('補充整理細節、保存狀況、待考證的人物或年代…') }}" /></div></section>
<section class="form-panel"><h2><span>04</span> {{ __('確認公開與授權') }}</h2><p class="panel-intro">{{ __('公開瀏覽不代表可以自由轉載。正式投稿時，須確認來源、授權及受訪者同意後才能送審公開。') }}</p><div class="form-grid"><x-field label="{{ __('公開授權情況') }}" name="license" :value="$fields['license'] ?? null" type="select" :required="true" :wide="true" :values="['請選擇', '同意公開瀏覽，其他利用須另行取得授權', 'CC BY 4.0（姓名標示）', 'CC BY-NC 4.0（姓名標示－非商業性）', '授權尚待確認（正式版不公開）']" /></div><p id="license-preview-note" class="license-preview-note" hidden>{{ __('授權待確認的資料，在正式版只能保留為草稿。確認授權後才可送審與公開。') }}</p><label class="check-field"><input type="checkbox" name="agreement" value="1" @checked(old('agreement', $record?->rights_confirmed)) required><span>{{ __('我確認有權提供這份資料，已確認來源、授權及涉及人物的個資同意，並了解資料須經審核後才會公開。') }} <em>*</em></span></label></section>
<div class="form-actions"><span class="preview-reminder">{{ __('送出後會實際儲存檔案與資料。') }}</span><a class="button outline" href="{{ route('collections.index') }}">{{ __('取消') }}</a><button class="button outline" type="submit" name="intent" value="draft" formnovalidate>{{ __('存為草稿') }}</button><button class="button teal" type="submit" name="intent" value="submit" id="submit-collection">{{ __('送出審核') }} <x-icon type="arrow-right" /></button><p id="upload-status" role="status" hidden>{{ __('正在傳送並儲存，請稍候…') }}</p></div>
</fieldset></form><noscript><p class="notice">{{ __('目前可直接送出表單；啟用 JavaScript 可取得檔案預覽與即時提示。') }}</p></noscript></div></div>
@endsection
