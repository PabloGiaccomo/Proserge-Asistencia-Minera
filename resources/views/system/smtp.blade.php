@extends('layouts.app')

@section('title', 'Correo SMTP')

@section('content')
@php
    $permissions = session('user.permissions', []);
    $canUpdate = \App\Support\Rbac\PermissionMatrix::allowsDirect($permissions, 'smtp', 'actualizar');
    $canTest = \App\Support\Rbac\PermissionMatrix::allowsDirect($permissions, 'smtp', 'probar');
@endphp
<div class="module-page">
    <h1 class="page-title">Correo SMTP</h1>
    @if(session('success'))<p class="alert alert-success" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())
        <div class="alert alert-error" role="alert">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif
    <p>{{ $smtp['active'] ? 'Configuración SMTP activa.' : 'Se usa el correo del ambiente.' }}</p>
    @if($smtp['pending'])<p>Hay un borrador pendiente de prueba.</p>@endif
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('smtp.update') }}">
                @csrf
                @method('PUT')
                <fieldset @disabled(!$canUpdate)>
                    <div class="form-row">
                        @foreach(['host' => 'Servidor SMTP', 'port' => 'Puerto', 'username' => 'Usuario SMTP', 'from_address' => 'Correo remitente', 'from_name' => 'Nombre remitente'] as $key => $label)
                            <div class="form-group">
                                <label class="form-label" for="smtp-{{ $key }}">{{ $label }}</label>
                                <input class="form-control" id="smtp-{{ $key }}" name="{{ $key }}" value="{{ old($key, $smtp['fields'][$key] ?? '') }}" @required($key !== 'username')>
                            </div>
                        @endforeach
                    </div>
                    <fieldset class="form-group">
                        <legend>Cifrado</legend>
                        <label><input type="radio" name="scheme" value="smtp" @checked(old('scheme', $smtp['fields']['scheme'] ?? 'smtp') === 'smtp')> STARTTLS</label>
                        <label><input type="radio" name="scheme" value="smtps" @checked(old('scheme', $smtp['fields']['scheme'] ?? 'smtp') === 'smtps')> TLS directo</label>
                    </fieldset>
                    <div class="form-group">
                        <label class="form-label" for="smtp-password">Contraseña SMTP</label>
                        <input class="form-control" id="smtp-password" name="password" type="password" autocomplete="new-password">
                        @if($smtp['has_password'])<p>Hay una contraseña guardada. Deja este campo vacío para conservarla.</p>@endif
                    </div>
                </fieldset>
                @if($canUpdate)<button type="submit" class="btn btn-primary">Guardar borrador</button>@endif
            </form>
            @if($canTest && $smtp['has_draft'])
                <form action="{{ route('smtp.test') }}" method="POST">
                    @csrf
                    <button class="btn btn-outline" type="submit">Enviar prueba y activar</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
