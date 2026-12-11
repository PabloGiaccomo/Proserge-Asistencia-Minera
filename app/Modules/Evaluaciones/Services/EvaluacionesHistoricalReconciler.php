<?php

namespace App\Modules\Evaluaciones\Services;

use App\Modules\Personal\Support\PersonalNormalizer;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;

class EvaluacionesHistoricalReconciler
{
    public function reconcile(array $read, bool $dailyOnly = false): array
    {
        $map = $read['personal_map'] ?? [];
        $rows = $read['rows'] ?? [];
        $references = [];
        foreach ($rows as $row) {
            foreach (['dni_ref', 'evaluator_ref'] as $field) {
                $raw = trim((string) ($row[$field] ?? ''));
                $references[] = $raw;
                if (isset($map[$raw])) {
                    $references[] = trim((string) $map[$raw]);
                }
            }
        }
        $uuidReferences = array_values(array_unique(array_filter($references,
            fn ($value) => preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i', $value))));
        $idDni = [];
        foreach (array_chunk($uuidReferences, 500) as $chunk) {
            foreach (DB::table('personal')->whereIn('id', $chunk)->get(['id', 'dni']) as $person) {
                $idDni[strtolower((string) $person->id)] = $this->normalizeDni($person->dni);
            }
        }
        $dniByRow = [];
        $evaluatorDniByRow = [];
        foreach ($rows as $index => $row) {
            $dniByRow[$index] = $this->dni($row['dni_ref'] ?? null, $map, $idDni);
            $evaluatorDniByRow[$index] = $this->dni($row['evaluator_ref'] ?? null, $map, $idDni);
        }

        $people = [];
        foreach (array_chunk(array_values(array_unique(array_filter([...$dniByRow, ...$evaluatorDniByRow]))), 500) as $chunk) {
            $query = DB::table('personal')->whereIn('dni', $chunk);
            if ($dailyOnly) {
                $query->orWhereIn('numero_documento', $chunk);
            }
            $documents = array_fill_keys($chunk, true);
            foreach ($query->get($dailyOnly ? ['id', 'dni', 'nombre_completo', 'numero_documento', 'tipo_documento'] : ['id', 'dni', 'nombre_completo']) as $person) {
                foreach (array_unique([$person->dni, $person->numero_documento ?? null]) as $number) {
                    if (isset($documents[$number])) {
                        $people[$number][] = $person;
                    }
                }
            }
        }
        $historicNames = $dailyOnly ? $this->historicalNames($read['personal_identity'] ?? [], $map) : [];

        $names = [];
        foreach ($rows as $index => $row) {
            if (count($people[$dniByRow[$index] ?? ''] ?? []) !== 1 && ! empty($row['name'])) {
                $names[] = mb_strtoupper(trim((string) $row['name']), 'UTF-8');
            }
        }
        $suggestions = [];
        foreach (array_chunk(array_values(array_unique($names)), 500) as $chunk) {
            foreach (DB::table('personal')->whereIn('nombre_completo', $chunk)->get(['id', 'dni', 'nombre_completo']) as $person) {
                $key = PersonalNormalizer::normalizeKey((string) $person->nombre_completo);
                if (count($suggestions[$key] ?? []) < 5) {
                    $suggestions[$key][] = (array) $person;
                }
            }
        }

        $prepared = [];
        $blocked = [];
        $warnings = [];
        foreach ($rows as $index => $row) {
            $dni = $dniByRow[$index];
            $person = $dni ? ($people[$dni] ?? []) : [];
            $historicName = $person === [] ? ($historicNames[$dni] ?? null) : null;
            $uniqueDni = count($person) === 1 && (! $dailyOnly || in_array($person[0]->tipo_documento, [null, '', 'DNI'], true));
            $date = $this->date($row['date'] ?? null);
            $reason = match (true) {
                $dni === null => 'DNI o ID interno no reconocido.',
                ! $uniqueDni && $historicName === null => 'DNI inexistente o ambiguo en Personal.',
                $date === null => 'Fecha no interpretable.',
                default => null,
            };

            if ($reason === null && ($row['type'] ?? '') === 'daily') {
                $scores = $row['scores'] ?? [];
                if (count($scores) !== 5 || collect($scores)->contains(fn ($score) => ! preg_match('/^[1-4]$/', trim((string) $score)))) {
                    $reason = 'Las cinco notas deben estar entre 1 y 4.';
                }
            }

            if ($reason === null && ($row['type'] ?? '') === 'attendance'
                && ! array_key_exists(trim((string) ($row['header_id'] ?? '')), $read['attendance_headers'] ?? [])) {
                $reason = 'Encabezado historico de asistencia inexistente.';
            }

            $entry = [
                ...$row, 'dni' => $dni, 'date' => $date,
                'trabajador_id' => $uniqueDni ? (string) $person[0]->id : ($historicName === null ? null : 'DNI:'.$dni),
                'personal_name' => $uniqueDni ? (string) $person[0]->nombre_completo : $historicName,
                'evaluador_id' => count($people[$evaluatorDniByRow[$index] ?? ''] ?? []) === 1
                    ? (string) $people[$evaluatorDniByRow[$index]][0]->id : null,
                'source_key' => hash('sha256', implode('|', [
                    $row['source_file'] ?? '', $row['source_sheet'] ?? '',
                    trim((string) ($row['source_id'] ?? '')) ?: 'fila:'.($row['source_row'] ?? ''),
                ])),
            ];
            if ($historicName !== null) {
                $entry['new_historical_person'] = $historicName;
            }
            if ($reason !== null) {
                if (count($person) !== 1 && ! empty($row['name'])) {
                    $entry['identity_suggestions'] = $suggestions[PersonalNormalizer::normalizeKey((string) $row['name'])] ?? [];
                }
                $blocked[] = [...$entry, 'reason' => $reason];

                continue;
            }

            if (($row['type'] ?? '') === 'daily') {
                $entry['scores'] = array_map('intval', $row['scores']);
                $entry['total'] = array_sum($entry['scores']);
            }

            if (! empty($row['name']) && PersonalNormalizer::normalizeKey((string) $row['name'])
                !== PersonalNormalizer::normalizeKey((string) $entry['personal_name'])) {
                $warnings[] = [...$entry, 'reason' => 'Nombre de Excel distinto al de Personal.'];
            }

            $prepared[] = $entry;
        }

        $keyCounts = collect($prepared)->countBy('source_key');
        $prepared = array_values(array_filter($prepared, function (array $entry) use ($keyCounts, &$blocked): bool {
            if ($keyCounts[$entry['source_key']] > 1) {
                $blocked[] = [...$entry, 'reason' => 'Identificador de origen repetido en el archivo.'];

                return false;
            }

            return true;
        }));

        $attendanceById = [];
        $sourceAttendance = [];
        if ($dailyOnly) {
            foreach ($rows as $index => $row) {
                if ($row['type'] === 'attendance') {
                    $sourceAttendance[(string) $row['source_id']][] = [
                        'sheet' => $row['source_sheet'], 'row' => $row['source_row'], 'dni' => $dniByRow[$index],
                        'reference' => $row['dni_ref'], 'date' => $this->date($row['date'] ?? null),
                    ];
                }
            }
        }
        foreach ($prepared as $entry) {
            if ($entry['type'] === 'attendance' && filled($entry['source_id'] ?? null)) {
                $attendanceById[(string) $entry['source_id']] = $entry;
            }
        }
        $valid = [];
        foreach ($prepared as $entry) {
            if ($entry['type'] === 'daily' && $entry['source_file'] === 'control' && filled($entry['detail_ref'] ?? null)) {
                $reference = (string) $entry['detail_ref'];
                $detail = $attendanceById[$reference] ?? null;
                if ($dailyOnly) {
                    $entry['attendance_matches'] = $sourceAttendance[$reference] ?? [];
                }
                if ($dailyOnly && ! isset($sourceAttendance[$reference])) {
                    $warnings[] = [...$entry, 'reason' => 'La referencia de asistencia no está en el libro. Se conserva la evaluación sin vincular asistencia.'];
                } elseif (! $detail || $detail['trabajador_id'] !== $entry['trabajador_id'] || (! $dailyOnly && $detail['date'] !== $entry['date'])) {
                    $blocked[] = [...$entry, 'reason' => 'Referencia de asistencia incompatible con DNI o fecha.'];

                    continue;
                } elseif ($dailyOnly && $detail['date'] !== $entry['date']) {
                    $warnings[] = [...$entry, 'reason' => 'La evaluación y la asistencia tienen fechas distintas. Se conserva la fecha de la evaluación.'];
                }
            }
            $valid[] = $entry;
        }

        $proposed = [];
        $unchanged = [];
        $dailyGroups = [];
        foreach ($valid as $entry) {
            if ($entry['type'] === 'daily') {
                $dailyGroups[$entry['trabajador_id'].'|'.$entry['date']][] = $entry;
            } else {
                $proposed[] = $entry;
            }
        }

        foreach ($dailyGroups as $group) {
            $control = array_values(array_filter($group, fn ($entry) => $entry['source_file'] === 'control'));
            $consolidado = array_values(array_filter($group, fn ($entry) => $entry['source_file'] === 'consolidado'));
            if ($control && $consolidado) {
                $signature = fn ($items) => collect($items)->map(fn ($entry) => implode(',', $entry['scores']))->sort()->values()->all();
                if ($signature($control) !== $signature($consolidado)) {
                    foreach ($group as $entry) {
                        $blocked[] = [...$entry, 'reason' => 'Conflicto entre libros para DNI, fecha o notas.'];
                    }

                    continue;
                }
                array_push($unchanged, ...$consolidado);
                array_push($proposed, ...$control);
            } else {
                array_push($proposed, ...$group);
            }
        }

        $existingDaily = [];
        $existingAttendance = [];
        $existingSupervisor = [];
        $existingResident = [];
        foreach (array_chunk(array_values(array_unique(array_column($proposed, 'source_key'))), 500) as $keys) {
            foreach (DB::table('evaluacion_desempeno')->whereIn('source_key', $keys)->get() as $existing) {
                $existingDaily[$existing->source_key] = $existing;
            }
            foreach (DB::table('asistencia_historica')->whereIn('source_key', $keys)->get() as $existing) {
                $existingAttendance[$existing->source_key] = $existing;
            }
            foreach (DB::table('evaluacion_supervisor')->whereIn('source_key', $keys)->get() as $existing) {
                $existingSupervisor[$existing->source_key] = $existing;
            }
            foreach (DB::table('evaluacion_residente')->whereIn('source_key', $keys)->get() as $existing) {
                $existingResident[$existing->source_key] = $existing;
            }
        }

        $newRows = [];
        foreach ($proposed as $entry) {
            $existing = match ($entry['type']) {
                'daily' => $existingDaily[$entry['source_key']] ?? null,
                'attendance' => $existingAttendance[$entry['source_key']] ?? null,
                'supervisor' => $existingSupervisor[$entry['source_key']] ?? null,
                'resident' => $existingResident[$entry['source_key']] ?? null,
                default => null,
            };
            if (! $existing) {
                $newRows[] = $entry;

                continue;
            }

            if ($dailyOnly && $entry['type'] === 'daily') {
                $newRows[] = [...$entry, 'existing_daily_source' => (array) $existing];

                continue;
            }

            $targetColumn = match ($entry['type']) {
                'supervisor' => 'evaluado_id',
                'resident' => 'residente_id',
                default => 'trabajador_id',
            };
            $same = (string) $existing->{$targetColumn} === $entry['trabajador_id']
                && substr((string) $existing->fecha, 0, 10) === $entry['date'];
            if ($same && $entry['type'] === 'daily') {
                $same = [(int) $existing->desempeno_trabajo, (int) $existing->orden_limpieza,
                    (int) $existing->compromiso, (int) $existing->respuesta_emocional,
                    (int) $existing->seguridad_trabajo] === $entry['scores'];
            }
            if ($same && $entry['type'] === 'supervisor') {
                $same = (float) $existing->resultado_final === (float) ($entry['values'][31] ?? null);
            }
            if ($same && $entry['type'] === 'resident') {
                $same = (float) $existing->total === (float) ($entry['values'][10] ?? null);
            }
            if ($same && in_array($entry['type'], ['supervisor', 'resident'], true)) {
                $same = json_decode((string) ($existing->source_payload ?? 'null'), true) === ($entry['values'] ?? []);
            }

            if ($same) {
                $unchanged[] = $entry;
            } else {
                $blocked[] = [...$entry, 'reason' => 'La fuente ya existe con datos diferentes.'];
            }
        }

        foreach ($read['issues'] ?? [] as $issue) {
            $blocked[] = ['source_file' => $issue['source'], 'reason' => $issue['message']];
        }

        return ['proposed' => $newRows, 'unchanged' => $unchanged, 'blocked' => $blocked, 'warnings' => $warnings];
    }

    private function historicalNames(array $identities, array $map): array
    {
        $names = [];
        foreach ($identities as $identity) {
            $dni = $this->normalizeDni($identity['dni']);
            if ($dni === null || ($map[$identity['id']] ?? null) !== $identity['dni']) {
                continue;
            }
            $names[$dni][PersonalNormalizer::normalizeKey($identity['name'])] = $identity['name'];
        }

        $verified = [];
        foreach ($names as $dni => $candidates) {
            $name = reset($candidates);
            if (count($candidates) === 1 && mb_strlen($name) <= 191
                && ! preg_match('/^(\d)\1{7}$/', (string) $dni)
                && preg_match('/^\p{L}[\p{L}\p{M} .\x{27}\x{2019}-]* +\p{L}[\p{L}\p{M} .\x{27}\x{2019}-]*$/u', $name)) {
                $verified[$dni] = $name;
            }
        }

        return $verified;
    }

    private function dni(mixed $value, array $map, array $idDni): ?string
    {
        $raw = trim((string) $value);
        $direct = $idDni[strtolower($raw)] ?? null;
        if (array_key_exists($raw, $map)) {
            $mapped = trim((string) $map[$raw]);
            $dni = $idDni[strtolower($mapped)] ?? $this->normalizeDni($mapped);

            // Una referencia contradictoria no debe asignarse silenciosamente.
            return $direct !== null && $direct !== $dni ? null : $dni;
        }

        return $direct ?? $this->normalizeDni($raw);
    }

    private function normalizeDni(mixed $value): ?string
    {
        $raw = trim((string) $value);
        $raw = preg_replace('/^\x27/', '', $raw);
        if (preg_match('/^(\d+)(?:\.(\d+))?[eE]\+?(\d+)$/', $raw, $parts)) {
            $exponent = (int) $parts[3];
            if ($exponent > 16) {
                return null;
            }
            $digits = $parts[1].($parts[2] ?? '');
            $position = strlen($parts[1]) + $exponent;
            $whole = ltrim(substr(str_pad($digits, $position, '0'), 0, $position), '0');
            if (strlen($whole) !== 8 || trim(substr($digits, $position), '0') !== '') {
                return null;
            }
            $raw = $whole;
        }
        $raw = preg_replace('/^(\d{8})\.0+$/', '$1', $raw);
        if (! preg_match('/^[\d\s.\-]+$/u', $raw)) {
            return null;
        }
        $digits = preg_replace('/[\s.\-]+/u', '', $raw);

        return preg_match('/^\d{8}$/', $digits) ? $digits : null;
    }

    private function date(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_numeric($value) && (float) $value >= 20000 && (float) $value <= 80000) {
            return SpreadsheetDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        $raw = trim((string) $value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $raw);
            if ($date && $date->format($format) === $raw) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }
}
