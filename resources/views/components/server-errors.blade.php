@php($summaryErrors = collect($errors->getMessages())->except($inlineFields ?? [])->flatten())
@if ($summaryErrors->isNotEmpty())<div class="form-errors" role="alert"><p>{{ __('請確認以下內容') }}</p><ul>@foreach ($summaryErrors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
