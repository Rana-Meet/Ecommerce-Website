@if(session('success') || session('error') || session('warning') || session('status') || $errors->any())
<div class="alerts">
    @if(session('success'))<div class="alert alert-success"><span>{{ session('success') }}</span><button class="x" type="button">×</button></div>@endif
    @if(session('status'))<div class="alert alert-info"><span>{{ session('status') }}</span><button class="x" type="button">×</button></div>@endif
    @if(session('warning'))<div class="alert alert-warning"><span>{{ session('warning') }}</span><button class="x" type="button">×</button></div>@endif
    @if(session('error'))<div class="alert alert-error"><span>{{ session('error') }}</span><button class="x" type="button">×</button></div>@endif
    @if($errors->any())
        <div class="alert alert-error"><div><b>Please fix the following:</b>
            <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div><button class="x" type="button">×</button></div>
    @endif
</div>
@endif
