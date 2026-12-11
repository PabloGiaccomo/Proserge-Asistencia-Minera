<?php

namespace App\Modules\Evaluaciones\Services;

use App\Models\EvaluacionSupervisor;
use App\Models\Mina;
use App\Modules\Evaluaciones\Support\SupervisorEvaluationTemplate;
use App\Modules\Personal\Support\PersonalNormalizer;
use Illuminate\Support\Facades\DB;

class EvaluacionesHistoricalMapper
{
    public function map(array $manifest, bool $dailyOnly = false): array
    {
        $mapped = [];
        $blocked = $manifest['blocked'] ?? [];
        $warnings = $manifest['warnings'] ?? [];
        $unchanged = $manifest['unchanged'] ?? [];
        $mines = $dailyOnly ? $this->mineIndex() : [];
        $residentPeriods = [];

        foreach ($manifest['proposed'] ?? [] as $entry) {
            $type = $entry['type'] ?? null;
            $values = $entry['values'] ?? [];
            $reason = null;
            $payload = [];

            if ($type === 'daily') {
                $incident = mb_strtoupper(trim((string) ($entry['tuvo_incidencia'] ?? '')));
                $sourceTotal = trim((string) ($entry['source_total'] ?? ''));
                if ($dailyOnly && ! in_array($incident, ['', '0', '1', 'SÍ', 'SI', 'NO', 'TRUE', 'FALSE'], true)) {
                    $reason = 'Indicador de incidencia no reconocido.';
                } elseif ($dailyOnly && $sourceTotal !== '' && (! is_numeric($sourceTotal) || (float) $sourceTotal !== (float) array_sum($entry['scores']))) {
                    $reason = 'El total del Excel no coincide con las cinco notas.';
                }
                $payload = [
                    'origen' => 'HISTORICA',
                    'trabajador_id' => $entry['trabajador_id'],
                    'fecha' => $entry['date'],
                    'hora' => null,
                    'desempeno_trabajo' => $entry['scores'][0],
                    'orden_limpieza' => $entry['scores'][1],
                    'compromiso' => $entry['scores'][2],
                    'respuesta_emocional' => $entry['scores'][3],
                    'seguridad_trabajo' => $entry['scores'][4],
                    'total' => array_sum($entry['scores']),
                    'observaciones' => $entry['observaciones'] ?? null,
                    'supervisor_id' => $entry['evaluador_id'] ?? null,
                    'tuvo_incidencia' => in_array($incident, ['1', 'SÍ', 'SI', 'TRUE'], true),
                    'descripcion_incidencia' => $entry['descripcion_incidencia'] ?? null,
                    'source_mina' => $entry['mine'] ?? null,
                    'source_evaluador' => $entry['evaluator_name'] ?? $entry['evaluator_ref'] ?? null,
                ];
                if ($dailyOnly) {
                    $hour = trim((string) ($entry['hora'] ?? ''));
                    $payload['hora'] = $this->historicalTime($hour);
                    if ($hour !== '' && $payload['hora'] === null) {
                        $reason ??= 'Hora histórica no reconocida.';
                    }
                    $mine = trim((string) ($entry['mine'] ?? ''));
                    $matches = $mines[PersonalNormalizer::normalizeKey($mine)] ?? [];
                    if (count($matches) === 1) {
                        $payload += ['mina_id' => array_key_first($matches), 'destino_tipo' => 'MINA', 'destino_id' => array_key_first($matches)];
                    } elseif ($mine !== '') {
                        $warnings[] = [...$entry, 'reason' => 'Mina sin coincidencia única. Se conserva el valor del Excel sin asignar una mina.'];
                    }
                    if (! $payload['tuvo_incidencia'] && trim((string) $payload['descripcion_incidencia']) !== '') {
                        $warnings[] = [...$entry, 'reason' => 'La fila incluye descripción de incidencia sin un indicador afirmativo. Revisa el Excel.'];
                    }
                }
            } elseif ($type === 'attendance') {
                $payload = [
                    'trabajador_id' => $entry['trabajador_id'],
                    'fecha' => $entry['date'],
                    'presente' => true,
                    'source_mina' => $entry['mine'] ?? null,
                ];
            } elseif ($type === 'supervisor') {
                $responses = [];
                $missing = [];
                foreach (array_keys(SupervisorEvaluationTemplate::WEIGHTS) as $index => $key) {
                    $raw = $values[$index + 5] ?? null;
                    if ($raw !== null && trim((string) $raw) !== '' && ! preg_match('/^[1-5]$/', trim((string) $raw))) {
                        $reason = 'Respuesta de supervisor fuera de rango.';
                        break;
                    }
                    $responses[$key] = $raw === null || trim((string) $raw) === '' ? 0 : (int) $raw;
                    if ($raw === null || trim((string) $raw) === '') {
                        $missing[] = $key;
                    }
                }
                $score = $this->score($values[31] ?? null, 100);
                if ($score === null) {
                    $reason = 'Total historico de supervisor invalido.';
                }
                $payload = [
                    'evaluado_id' => $entry['trabajador_id'],
                    'evaluador_id' => $entry['evaluador_id'] ?? null,
                    'fecha' => $entry['date'],
                    'respuestas' => $responses,
                    'resultado_final' => $score,
                    'calculo_version' => 'HISTORICA',
                    'estado' => $missing ? EvaluacionSupervisor::PENDING_REGULARIZATION : 'REGISTRADA',
                    'source_payload' => $values,
                    'source_mina' => $values[4] ?? null,
                    'source_evaluador' => $entry['evaluator_ref'] ?? null,
                    'comentarios_finales' => $values[32] ?? null,
                    'aspectos_positivos' => $values[33] ?? null,
                    'capacitaciones_recomendadas' => $values[34] ?? null,
                ];
                if ($missing) {
                    $warnings[] = [...$entry, 'reason' => 'Pendiente de regularizacion: criterios sin dato '.implode(', ', $missing).'. Se conserva la nota original, fuera de indicadores hasta completar la revision.'];
                }
            } elseif ($type === 'resident') {
                $score = $this->score($values[10] ?? null, 20);
                $leadership = $values[6] ?? null;
                if ($score === null || ! preg_match('/^[1-4]$/', trim((string) $leadership))) {
                    $reason = 'Total o liderazgo historico de residente invalido.';
                }
                $period = substr((string) $entry['date'], 0, 7).'-01';
                $periodKey = $entry['trabajador_id'].'|'.$period;
                $residentPeriods[$periodKey][] = $entry['source_key'];
                $payload = [
                    'residente_id' => $entry['trabajador_id'],
                    'evaluador_id' => $entry['evaluador_id'] ?? null,
                    'fecha' => $entry['date'],
                    'periodo_mes' => $period,
                    'indicadores_kpi_items' => null,
                    'costos_servicio_items' => null,
                    'eventos_seguridad_respuesta' => $values[4] ?? null,
                    'reportes_calidad_respuesta' => $values[5] ?? null,
                    'liderazgo_gestion_innovacion' => $leadership,
                    'indicadores_kpi' => null,
                    'costos_servicio' => null,
                    'eventos_seguridad' => null,
                    'reportes_calidad' => null,
                    'liderazgo_gestion' => null,
                    'innovacion' => null,
                    'total' => $score,
                    'calculo_version' => 'HISTORICA',
                    'source_payload' => $values,
                    'source_evaluador' => $entry['evaluator_ref'] ?? null,
                    'comentarios' => $values[9] ?? null,
                ];
            } else {
                $reason = 'Tipo historico no reconocido.';
            }

            $payload += [
                'source_key' => $entry['source_key'] ?? null,
                'source_file' => $entry['source_file'] ?? null,
                'source_sheet' => $entry['source_sheet'] ?? null,
                'source_row' => $entry['source_row'] ?? null,
                'source_id' => $entry['source_id'] ?? null,
            ];

            if (isset($entry['existing_daily_source'])) {
                $existing = $entry['existing_daily_source'];
                unset($entry['existing_daily_source']);
                $differences = $this->differentDailyFields($payload, $existing);
                if ($reason === null && $differences === []) {
                    $unchanged[] = [...$entry, 'payload' => $payload];

                    continue;
                }
                $entry['different_fields'] = $differences;
                $entry['existing_evaluation_ids'] = [$existing['id']];
                $reason ??= 'La fuente ya existe con datos diferentes: '.implode(', ', str_replace('_', ' ', $differences)).'.';
            }

            if ($reason !== null) {
                $blocked[] = [...$entry, 'reason' => $reason];
            } else {
                $mapped[] = [...$entry, 'payload' => $payload];
            }
        }

        $existingPeriods = [];
        if ($residentPeriods) {
            foreach (DB::table('evaluacion_residente')->whereIn('residente_id', array_unique(array_map(
                fn ($key) => explode('|', $key)[0], array_keys($residentPeriods)
            )))->get(['residente_id', 'periodo_mes']) as $record) {
                $existingPeriods[$record->residente_id.'|'.substr((string) $record->periodo_mes, 0, 10)] = true;
            }
        }

        $proposed = [];
        foreach ($mapped as $entry) {
            if ($entry['type'] === 'resident') {
                $key = $entry['trabajador_id'].'|'.$entry['payload']['periodo_mes'];
                if (count($residentPeriods[$key]) > 1 || isset($existingPeriods[$key])) {
                    $blocked[] = [...$entry, 'reason' => 'El residente ya tiene una evaluacion en ese periodo.'];

                    continue;
                }
            }
            $proposed[] = $entry;
        }

        if ($dailyOnly) {
            $this->appendDailyDuplicateWarnings($proposed, $warnings);
            foreach ($warnings as &$warning) {
                unset($warning['existing_daily_source']);
            }
            unset($warning);
        }

        return [...$manifest, 'proposed' => $proposed, 'blocked' => $blocked, 'warnings' => $warnings, 'unchanged' => $unchanged];
    }

    private function mineIndex(): array
    {
        $index = [];
        foreach (Mina::query()->operationalCatalog()->get(['id', 'nombre', 'unidad_minera']) as $mine) {
            foreach ([$mine->id, $mine->nombre, $mine->unidad_minera] as $alias) {
                $key = PersonalNormalizer::normalizeKey((string) $alias);
                if ($key !== '') {
                    $index[$key][$mine->id] = true;
                }
            }
        }

        return $index;
    }

    private function historicalTime(string $value): ?string
    {
        if (is_numeric($value) && (float) $value >= 0 && (float) $value < 1) {
            return gmdate('H:i:s', min(86399, (int) round((float) $value * 86400)));
        }
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/D', $value, $parts)) {
            return sprintf('%02d:%02d:%02d', $parts[1], $parts[2], $parts[3] ?? 0);
        }

        return null;
    }

    private function differentDailyFields(array $payload, array $existing): array
    {
        $skip = array_fill_keys(['origen', 'source_key', 'source_file', 'source_sheet', 'source_row', 'source_id'], true);
        $fields = array_diff_key($payload + ['mina_id' => null, 'destino_tipo' => null, 'destino_id' => null], $skip);

        return array_keys(array_filter($fields, fn ($value, $field) => $field === 'tuvo_incidencia'
            ? (bool) $value !== (bool) ($existing[$field] ?? false)
            : trim((string) $value) !== trim((string) ($existing[$field] ?? null)), ARRAY_FILTER_USE_BOTH));
    }

    private function appendDailyDuplicateWarnings(array $proposed, array &$warnings): void
    {
        if ($proposed === []) {
            return;
        }

        $criteria = ['desempeno_trabajo', 'orden_limpieza', 'compromiso', 'respuesta_emocional', 'seguridad_trabajo'];
        $key = static fn (array $row) => implode('|', [$row['trabajador_id'], $row['fecha'], ...array_map(fn ($field) => (int) $row[$field], $criteria)]);
        $groups = collect($proposed)->groupBy(fn ($row) => $key($row['payload']));
        $dates = array_column($proposed, 'date');
        $existing = [];
        foreach (array_chunk(array_values(array_unique(array_column($proposed, 'trabajador_id'))), 500) as $workers) {
            $records = DB::table('evaluacion_desempeno')->whereIn('trabajador_id', $workers)
                ->whereBetween('fecha', [min($dates), max($dates)])->orderBy('id')
                ->select(['id', 'trabajador_id', 'fecha', ...$criteria])->cursor();
            foreach ($records as $row) {
                $signature = $key((array) $row);
                if (isset($groups[$signature]) && count($existing[$signature] ?? []) < 10) {
                    $existing[$signature][] = $row->id;
                }
            }
        }

        foreach ($groups as $signature => $group) {
            $ids = $existing[$signature] ?? [];
            foreach ($group as $row) {
                if ($group->count() > 1 || $ids !== []) {
                    $warnings[] = [...$row, 'existing_evaluation_ids' => $ids,
                        'related_excel_rows' => $group->pluck('source_row')->reject(fn ($line) => $line === $row['source_row'])->take(10)->values()->all(),
                        'reason' => 'Posible duplicado: mismo trabajador, fecha y notas. Verifica las referencias antes de confirmar.'];
                }
            }
        }
    }

    private function score(mixed $value, int $maximum): ?float
    {
        if (! is_numeric($value) || (float) $value < 0 || (float) $value > $maximum) {
            return null;
        }

        return round((float) $value, 2);
    }
}
