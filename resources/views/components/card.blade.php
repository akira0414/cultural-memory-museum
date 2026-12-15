@props(['item', 'returnTo' => null])
<article class="card"><a href="{{ route('collections.show', array_filter(['id' => $item['id'], 'return' => $returnTo])) }}" aria-label="{{ __('瀏覽') }}{{ $item['title'] }}">
<div class="card-media"><img src="{{ asset($item['image'] ?? 'images/collection-'.$item['id'].'.svg') }}" alt="{{ $item['title'] }}{{ __('的示範縮圖') }}" loading="lazy">@if (!empty($item['duration']))<span class="media-length">{{ $item['duration'] }}</span>@endif</div><span class="media-badge" data-media-type="{{ $item['type'] }}"><x-icon :type="$item['type']" />{{ __($item['type']) }}</span>
<div class="card-body"><div class="catalog-index"><span>CAT. {{ str_pad((string)$item['id'], 4, '0', STR_PAD_LEFT) }}</span><span>{{ __($item['type']) }}</span></div><div class="card-meta"><span>{{ $item['year_label'] }}</span><span>{{ $item['place'] }}</span></div><h3>{{ $item['title'] }}</h3><p class="card-desc">{{ $item['desc'] }}</p><div class="card-foot"><span class="card-license">{{ __($item['license']) }}</span>@if ($item['is_demo'])<span class="demo-label"><span>{{ __('示範') }}</span><span>{{ __('館藏') }}</span></span>@endif</div></div>
</a></article>

