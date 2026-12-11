<?php

namespace App\Modules\RQMina\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RQMinaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mina_id' => $this->mina_id,
            'destino_tipo' => $this->destino_tipo ?? 'MINA',
            'destino_id' => $this->destino_id ?? $this->mina_id,
            'destino_nombre' => $this->destino_nombre ?? $this->mina?->nombre,
            'area' => $this->area,
            'fecha_inicio' => optional($this->fecha_inicio)->toDateString(),
            'fecha_fin' => optional($this->fecha_fin)->toDateString(),
            'observaciones' => $this->observaciones,
            'estado' => $this->estado,
            'supervisor_id' => $this->supervisor_id,
            'supervisor_pets_id' => $this->supervisor_pets_id,
            'created_by_usuario_id' => $this->created_by_usuario_id,
            'enviado_at' => optional($this->enviado_at)->toIso8601String(),
            'created_at' => optional($this->created_at)->toIso8601String(),
            'updated_at' => optional($this->updated_at)->toIso8601String(),
            'mina' => $this->whenLoaded('mina', fn (): array => [
                'id' => $this->mina?->id,
                'nombre' => $this->mina?->nombre,
            ]),
            'creador' => $this->whenLoaded('creador', fn (): array => [
                'id' => $this->creador?->id,
                'email' => $this->creador?->email,
                'nombre' => $this->creador?->personal?->nombre_completo ?? $this->creador?->name ?? $this->creador?->email,
            ]),
            'supervisor' => $this->whenLoaded('supervisor', fn (): ?array => $this->supervisor ? [
                'id' => $this->supervisor->id,
                'nombre' => $this->supervisor->nombre_completo,
                'dni' => $this->supervisor->dni,
                'puesto' => $this->supervisor->puesto,
                'es_supervisor' => (bool) $this->supervisor->es_supervisor,
            ] : null),
            'supervisor_pets' => $this->whenLoaded('supervisorPets', fn (): ?array => $this->supervisorPets ? [
                'id' => $this->supervisorPets->id,
                'nombre' => $this->supervisorPets->nombre_completo,
                'dni' => $this->supervisorPets->dni,
                'puesto' => $this->supervisorPets->puesto,
                'es_supervisor' => (bool) $this->supervisorPets->es_supervisor,
            ] : null),
            'detalle' => $this->whenLoaded('detalle', function (): array {
                return $this->detalle->map(function ($item): array {
                    $cantidad = (int) $item->cantidad;
                    $backup = (int) ($item->cantidad_backup ?? round($cantidad * 0.2));

                    return [
                        'id' => $item->id,
                        'puesto' => $item->puesto,
                        'cantidad' => $cantidad,
                        'cantidad_backup' => $backup,
                        'cantidad_total' => (int) ($item->cantidad_total ?? ($cantidad + $backup)),
                        'cantidad_atendida' => (int) $item->cantidad_atendida,
                    ];
                })->values()->all();
            }),
            'transporte' => $this->whenLoaded('transportes', function (): array {
                return $this->transportes->map(fn ($item): array => [
                    'id' => $item->id,
                    'transporte' => $item->transporte,
                    'cantidad' => (int) $item->cantidad,
                ])->values()->all();
            }),
            'plan_inicial_id' => $this->whenLoaded('planes', fn (): ?string => $this->planes
                ->first(fn ($plan): bool => (string) $plan->codigo === 'PLAN-001' && (int) $plan->version === 1)
                ?->id),
            'plans' => $this->whenLoaded('planes', function (): array {
                return $this->planes->map(fn ($plan): array => [
                    'id' => $plan->id,
                    'codigo' => $plan->codigo,
                    'nombre' => $plan->nombre,
                    'version' => (int) $plan->version,
                    'fecha_inicio' => optional($plan->fecha_inicio)->toDateString(),
                    'fecha_fin' => optional($plan->fecha_fin)->toDateString(),
                    'semana_referencia' => $plan->semana_referencia,
                    'estado' => $plan->estado,
                    'observaciones' => $plan->observaciones,
                    'grupos' => $this->groupsForPlan($plan)->map(fn ($group): array => $this->planGroupToArray($group))->values()->all(),
                ])->values()->all();
            }),
            'plan_operativo' => $this->whenLoaded('actividadGrupos', function (): array {
                return $this->actividadGrupos->map(fn ($group): array => $this->planGroupToArray($group))->values()->all();
            }),
        ];
    }

    private function planGroupToArray($group): array
    {
        return [
            'id' => $group->id,
            'rq_mina_plan_id' => $group->rq_mina_plan_id,
            'area_operativa' => $group->area_operativa,
            'modulo' => $group->modulo,
            'nombre' => $group->nombre,
            'observaciones' => $group->observaciones,
            'actividades' => $group->actividades->map(fn ($activity): array => [
                'id' => $activity->id,
                'sait' => $activity->sait,
                'sector' => $activity->sector,
                'area' => $activity->area,
                'ait_trabajo' => $activity->ait_trabajo,
                'ot_obligatorio' => $activity->ot_obligatorio,
                'detalle_trabajos_relevantes' => $activity->detalle_trabajos_relevantes,
                'supervisor_campo_dia' => $activity->supervisor_campo_dia,
                'supervisor_campo_noche' => $activity->supervisor_campo_noche,
                'supervisor_seguridad_dia' => $activity->supervisor_seguridad_dia,
                'supervisor_seguridad_noche' => $activity->supervisor_seguridad_noche,
                'turnos' => $activity->turnos->map(fn ($turno): array => [
                    'fecha' => optional($turno->fecha)->toDateString(),
                    'dia_label' => $turno->dia_label,
                    'turno_a' => $turno->turno_a,
                    'real_turno_a' => $turno->real_turno_a,
                    'turno_b' => $turno->turno_b,
                    'real_turno_b' => $turno->real_turno_b ?? $turno->real,
                    'real' => $turno->real_turno_b ?? $turno->real,
                ])->values()->all(),
            ])->values()->all(),
            'transportes' => $group->transportes->map(fn ($transport): array => [
                'id' => $transport->id,
                'actividad_id' => $transport->actividad_id,
                'alcance' => $transport->alcance,
                'unidad_carga' => $transport->unidad_carga,
                'origen' => $transport->origen,
                'unidades_transporte' => $transport->unidades_transporte,
                'placas_asignadas' => $transport->placas_asignadas,
                'fecha_inicio' => optional($transport->fecha_inicio)->toDateString(),
                'fecha_fin' => optional($transport->fecha_fin)->toDateString(),
                'dias_uso' => $transport->dias_uso,
                'estado_logistico' => $transport->estado_logistico,
                'indicaciones' => $transport->indicaciones,
                'comentario_cambio' => $transport->comentario_cambio,
                'incidencia_operativa' => $transport->incidencia_operativa,
                'recepcion_fecha' => optional($transport->recepcion_fecha)->toDateString(),
                'recepcion_estado' => $transport->recepcion_estado,
                'recepcion_observacion' => $transport->recepcion_observacion,
            ])->values()->all(),
        ];
    }

    private function groupsForPlan($plan)
    {
        $groups = $plan->grupos;

        if ((string) $plan->codigo !== 'PLAN-001' || (int) $plan->version !== 1 || !$this->relationLoaded('actividadGrupos')) {
            return $groups;
        }

        return $groups
            ->concat($this->actividadGrupos->filter(fn ($group): bool => empty($group->rq_mina_plan_id)))
            ->unique('id')
            ->sortBy('orden')
            ->values();
    }
}
