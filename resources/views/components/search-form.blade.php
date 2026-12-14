@props(['q' => '', 'type' => ''])
<form class="search-panel" method="GET" action="{{ route('collections.index') }}" role="search">
<div class="search-line"><select name="type" aria-label="搜尋資料類型">@foreach (['' => '全部類型', '照片' => '照片', '影片' => '影片', '文檔' => '文檔', '音檔' => '音檔'] as $value => $label)<option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>@endforeach</select><input name="q" aria-label="搜尋關鍵字" type="search" maxlength="200" placeholder="搜尋名稱、地點或關鍵字" value="{{ $q }}"><button class="button teal" type="submit"><x-icon type="search" /><span>搜尋館藏</span></button></div>
<div class="search-hints"><span>試著找找</span><a href="{{ route('collections.index', ['q' => '老街']) }}"># 老街生活</a><a href="{{ route('collections.index', ['q' => '港口']) }}"># 港口故事</a><a href="{{ route('collections.index', ['q' => '手寫']) }}"># 手寫記憶</a><span class="hint-right">每一段記憶，都值得被收藏。</span></div>
</form>
