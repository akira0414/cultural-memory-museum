@if ($errors->any())<div class="form-errors" role="alert"><p>請確認以下內容</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
