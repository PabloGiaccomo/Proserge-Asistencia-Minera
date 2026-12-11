@extends('layouts.app')

@section('title', 'Asignar roles en lote - Proserge')

@section('content')
<div class="module-page">
    <div class="page-header">
        <div class="page-header-top">
            <h1 class="page-title">Asignar roles en lote</h1>
            @allowed('usuarios', 'ver')
                <a href="{{ route('usuarios.index') }}" class="btn btn-outline">Volver a Usuarios</a>
            @endallowed
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @isset($result)
        <div class="card">
            <div class="card-body">
                <p role="status"><strong>{{ $result['agregadas'] }} asignaciones agregadas</strong></p>
                <p>{{ $result['existentes'] }} asignaciones ya existían.</p>
                <p>{{ $result['omitidos'] }} usuarios omitidos porque dejaron de estar activos o disponibles.</p>
                <a href="{{ route('usuarios.asignar-roles.index') }}" class="btn btn-primary">Preparar otro lote</a>
            </div>
        </div>
    @elseif(isset($preview))
        <div class="card">
            <div class="card-body">
                <h2>Revisar asignación</h2>
                <p>{{ $preview['resultado']['agregadas'] }} asignaciones por agregar · {{ $preview['resultado']['existentes'] }} ya existen · {{ $preview['resultado']['omitidos'] }} usuarios omitidos</p>
                <p>Tipo de asignación: {{ $preview['tipo'] === 'area' ? 'Área' : 'Cargo' }}</p>
                <p>Motivo: {{ $preview['motivo'] }}</p>
                <h3>Asignaciones por usuario</h3>
                <ul>
                    @foreach($preview['usuarios'] as $usuario)
                        <li>
                            <strong>{{ $usuario->personal?->nombre_completo ?? $usuario->email }}</strong>
                            @if(strtoupper($usuario->estado ?? 'ACTIVO') !== 'ACTIVO')
                                <span>Usuario inactivo. Se omitirá.</span>
                            @else
                                @php
                                    $nuevosRoles = $preview['roles']->whereIn('id', $preview['por_usuario']->get($usuario->id, []))->pluck('nombre');
                                @endphp
                                <span>{{ $nuevosRoles->isEmpty() ? 'Ya tiene los roles seleccionados.' : $nuevosRoles->implode(', ') }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('usuarios.asignar-roles.confirm') }}" class="form-row">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $preview['token'] }}">
                    <a href="{{ route('usuarios.asignar-roles.index') }}" class="btn btn-outline">Volver a seleccionar</a>
                    <button type="submit" class="btn btn-primary">Confirmar asignación</button>
                </form>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-body">
                <form method="GET" action="{{ route('usuarios.asignar-roles.index') }}" class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="buscar-usuarios">Buscar usuario</label>
                        <input class="form-control" id="buscar-usuarios" name="q" value="{{ $search }}" placeholder="Nombre o correo">
                    </div>
                    <button class="btn btn-outline" type="submit">Buscar</button>
                </form>

                <form method="POST" action="{{ route('usuarios.asignar-roles.preview') }}">
                    @csrf
                    <fieldset class="form-group">
                        <legend>Usuarios de esta página</legend>
                        @forelse($usuarios as $usuario)
                            <p><label><input type="checkbox" name="usuarios[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, old('usuarios', []), true))> {{ $usuario->personal?->nombre_completo ?? $usuario->email }} @if($usuario->personal) ({{ $usuario->email }}) @endif</label></p>
                        @empty
                            <p>No se encontraron usuarios activos.</p>
                        @endforelse
                    </fieldset>
                    {{ $usuarios->links() }}

                    <fieldset class="form-group">
                        <legend>Roles adicionales</legend>
                        @forelse($roles as $rol)
                            <p><label><input type="checkbox" name="roles[]" value="{{ $rol->id }}" @checked(in_array($rol->id, old('roles', []), true))> {{ $rol->nombre }}</label></p>
                        @empty
                            <p>No hay roles disponibles para asignar.</p>
                        @endforelse
                    </fieldset>
                    <fieldset class="form-group">
                        <legend>Tipo de rol adicional</legend>
                        <label><input type="radio" name="tipo" value="cargo" required @checked(old('tipo', 'cargo') === 'cargo')> Cargo</label>
                        <label><input type="radio" name="tipo" value="area" required @checked(old('tipo') === 'area')> Área</label>
                    </fieldset>
                    <div class="form-group">
                        <label class="form-label" for="motivo">Motivo de la asignación</label>
                        <input id="motivo" class="form-control" name="motivo" maxlength="240" value="{{ old('motivo') }}" required>
                    </div>
                    <button type="submit" class="btn btn-primary" @disabled($usuarios->isEmpty() || $roles->isEmpty())>Revisar asignación</button>
                </form>
            </div>
        </div>
    @endisset
</div>
@endsection
