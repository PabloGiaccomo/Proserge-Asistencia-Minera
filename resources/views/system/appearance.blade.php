@extends('layouts.app')

@section('title', 'Empresa y apariencia')

@section('content')
<div class="module-page">
    <h1 class="page-title">Empresa y apariencia</h1>
    @if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())
        <div class="alert alert-error" role="alert">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    @php
        $canUpdate = \App\Support\Rbac\PermissionMatrix::allowsDirect(session('user.permissions', []), 'apariencia', 'actualizar');
    @endphp
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('appearance.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <fieldset @disabled(!$canUpdate)>
                    <div class="form-group">
                        <label class="form-label" for="nombre">Nombre de la empresa</label>
                        <input class="form-control" id="nombre" name="nombre" value="{{ old('nombre', $appearance['nombre']) }}" maxlength="80" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="subtitulo">Subtítulo</label>
                        <input class="form-control" id="subtitulo" name="subtitulo" value="{{ old('subtitulo', $appearance['subtitulo']) }}" maxlength="100" required>
                    </div>
                    <div class="form-row">
                        @foreach(['acento_claro' => 'Color del modo claro', 'acento_oscuro' => 'Color del modo oscuro', 'barra' => 'Color del menú lateral'] as $key => $label)
                            <div class="form-group">
                                <label class="form-label" for="{{ $key }}">{{ $label }}</label>
                                <input type="color" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $appearance[$key]) }}">
                            </div>
                        @endforeach
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="logo">Logotipo</label>
                        <input class="form-control" id="logo" name="logo" type="file" accept="image/png,image/jpeg" aria-describedby="logo-format">
                        <p id="logo-format">PNG o JPEG, hasta 300 KB.</p>
                        @if($appearance['logo_hash'])
                            <label><input type="checkbox" name="quitar_logo" value="1"> Quitar logotipo personalizado</label>
                        @endif
                    </div>
                </fieldset>
                @if($canUpdate)<button type="submit" class="btn btn-primary">Guardar apariencia</button>@endif
            </form>
        </div>
    </div>
</div>
@endsection
