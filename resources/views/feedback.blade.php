@if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <p class="fw-semibold mb-1">Confira os campos e tente novamente.</p>
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
