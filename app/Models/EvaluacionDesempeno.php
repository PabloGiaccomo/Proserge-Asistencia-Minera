<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluacionDesempeno extends Model
{
    public const ANULADA = 'ANULADA';

    public function scopeNoAnuladas(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('evaluacion_desempeno.estado_revision', '<>', self::ANULADA);
    }

    public function scopeIncluidasEnPromedio(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('evaluacion_desempeno.estado_revision', 'VALIDA');
    }

    protected $table = 'evaluacion_desempeno';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'fecha',
        'hora',
        'mina_id',
        'grupo_trabajo_id',
        'semana_parada',
        'desempeno_trabajo',
        'orden_limpieza',
        'compromiso',
        'respuesta_emocional',
        'seguridad_trabajo',
        'total',
        'observaciones',
        'supervisor_id',
        'trabajador_id',
        'tuvo_incidencia',
        'descripcion_incidencia',
        'asistencia_detalle_id',
        'asistencia_encabezado_id',
        'destino_tipo',
        'destino_id',
        'evaluado_por_usuario_id',
        'origen',
        'submission_key',
        'import_lote_id',
        'source_file',
        'source_sheet',
        'source_row',
        'source_id',
        'source_mina',
        'source_evaluador',
        'source_key',
    ];

    protected $casts = [
        'fecha' => 'date',
        'tuvo_incidencia' => 'boolean',
    ];

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'trabajador_id');
    }

    public function evaluador(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'supervisor_id');
    }

    public function mina(): BelongsTo
    {
        return $this->belongsTo(Mina::class, 'mina_id');
    }

    public function asistenciaDetalle(): BelongsTo
    {
        return $this->belongsTo(AsistenciaDetalle::class, 'asistencia_detalle_id');
    }
}
