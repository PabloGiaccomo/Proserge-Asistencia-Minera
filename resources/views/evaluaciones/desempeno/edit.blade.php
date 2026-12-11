@extends('layouts.app')

@section('title', 'Editar evaluación diaria')

@section('content')
<div class="page-header">
    <div class="page-header-content">
        <div>
            <h1 class="page-title">Editar evaluación diaria</h1>
            <p class="page-subtitle">{{ $item->trabajador?->nombre_completo ?? 'Trabajador' }} · {{ $item->fecha?->format('d/m/Y') }}</p>
        </div>
    </div>
</div>

<form action="{{ route('evaluaciones.desempeno.update', $item->id) }}" method="POST" class="eval-form">
    @csrf
    @method('PUT')
    @if($errors->any())
        <div role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="eval-form-grid">
        @foreach([
            'desempeno_trabajo' => 'Desempeño del trabajo',
            'orden_limpieza' => 'Orden y limpieza',
            'compromiso' => 'Compromiso',
            'respuesta_emocional' => 'Respuesta emocional',
            'seguridad_trabajo' => 'Seguridad en el trabajo',
        ] as $field => $label)
            <label for="{{ $field }}">{{ $label }}
                <select id="{{ $field }}" name="{{ $field }}" required>
                    <option value="">Selecciona una nota</option>
                    @foreach(range(1, 4) as $score)
                        <option value="{{ $score }}" @selected((int) old($field, $item->{$field}) === $score)>{{ $score }} / 4</option>
                    @endforeach
                </select>
            </label>
        @endforeach
    </div>
    <label for="observaciones">Observaciones
        <textarea name="observaciones" id="observaciones" rows="3">{{ old('observaciones', $item->observaciones) }}</textarea>
    </label>
    <label for="tuvo_incidencia">Tuvo incidencia
        <select name="tuvo_incidencia" id="tuvo_incidencia">
            <option value="0" @selected(!old('tuvo_incidencia', $item->tuvo_incidencia))>No</option>
            <option value="1" @selected(old('tuvo_incidencia', $item->tuvo_incidencia))>Sí</option>
        </select>
    </label>
    <label for="descripcion_incidencia">Descripción de la incidencia
        <textarea name="descripcion_incidencia" id="descripcion_incidencia" maxlength="2000" rows="3">{{ old('descripcion_incidencia', $item->descripcion_incidencia) }}</textarea>
    </label>
    <div class="form-actions">
        <a href="{{ route('evaluaciones.index', ['tipo' => 'desempeno']) }}" class="btn btn-outline">Volver al historial</a>
        @allowed('evaluaciones', 'actualizar')
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        @endallowed
    </div>
</form>
@endsection
