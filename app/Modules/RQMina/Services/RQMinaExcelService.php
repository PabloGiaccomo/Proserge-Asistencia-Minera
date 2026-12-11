<?php

namespace App\Modules\RQMina\Services;

use App\Models\RQMina;
use App\Models\RQMinaActividadTransporte;
use App\Models\RQMinaPlan;
use DateTimeInterface;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RQMinaExcelService
{
    public function download(RQMina $rq): StreamedResponse
    {
        $destino = $rq->destino_nombre ?: $rq->mina?->nombre;
        $nombre = implode(' - ', array_filter([$destino, $rq->area])) ?: 'Parada';
        $slug = Str::limit(Str::slug($nombre, '_'), 100, '') ?: 'rq_mina';
        $filename = 'parada_'.$slug.'_'.substr($rq->id, 0, 8).'.xlsx';

        return response()->streamDownload(function () use ($rq, $nombre): void {
            $book = new Spreadsheet;

            try {
                $this->populate($book, $rq, $nombre);
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function populate(Spreadsheet $book, RQMina $rq, string $nombre): void
    {
        $summary = $this->sheet($book->getActiveSheet(), 'Resumen', $nombre, ['Dato' => 37, 'Valor' => 70]);
        $personnel = $this->sheet($book->createSheet(), 'Personal solicitado', $nombre, [
            'Cargo' => 38, 'Titulares' => 16, 'Backup' => 16, 'Total solicitado' => 21, 'Atendido' => 16,
        ]);
        $plans = $this->sheet($book->createSheet(), 'Planes', $nombre, [
            'Código' => 16, 'Plan' => 32, 'Versión' => 14, 'Inicio' => 15, 'Fin' => 15,
            'Semana de referencia' => 24, 'Observaciones' => 48, 'Estado' => 18,
        ]);
        $planColumns = ['Código del plan' => 19, 'Plan' => 31, 'N.º grupo' => 13, 'Grupo' => 29];
        $activityColumns = $planColumns + ['N.º actividad' => 17, 'SAIT' => 17];
        $groups = $this->sheet($book->createSheet(), 'Grupos', $nombre, $planColumns + [
            'Área operativa' => 23, 'Módulo' => 23, 'Observaciones' => 48, 'Estado del plan' => 21,
        ]);
        $activities = $this->sheet($book->createSheet(), 'Actividades', $nombre, $activityColumns + [
            'Sector' => 21, 'Área' => 24, 'AIT / trabajo' => 37, 'OT obligatorio' => 20,
            'Trabajos relevantes' => 47, 'Supervisor de campo (día)' => 26,
            'Supervisor de campo (noche)' => 26, 'Supervisor de seguridad (día)' => 26,
            'Supervisor de seguridad (noche)' => 26,
        ]);
        $shifts = $this->sheet($book->createSheet(), 'Turnos', $nombre, $activityColumns + [
            'Fecha' => 15, 'Día' => 15, 'Plan día' => 16, 'Real día' => 16, 'Plan noche' => 16, 'Real noche' => 16,
        ]);
        $transport = $this->sheet($book->createSheet(), 'Transporte', $nombre, $activityColumns + [
            'Alcance' => 17, 'Unidad de carga' => 26, 'Fecha' => 15, 'Turno' => 15, 'Tipo de transporte' => 22,
            'Capacidad requerida' => 24, 'Unidades requeridas' => 24, 'Origen de la unidad' => 23,
            'Punto de origen' => 28, 'Destino' => 28, 'Unidades de transporte' => 26, 'Placas asignadas' => 25,
            'Capacidad del camión' => 23, 'Inicio de uso' => 17, 'Fin de uso' => 17, 'Días de uso' => 17,
            'Estado logístico' => 20, 'Indicaciones' => 37, 'Observaciones' => 37, 'Comentario de cambio' => 37,
            'Incidencia operativa' => 37, 'Fecha de recepción' => 21, 'Estado de recepción' => 25,
            'Observación de recepción' => 37,
        ]);
        $legacyTransport = $this->sheet($book->createSheet(), 'Transporte anterior', $nombre, [
            'Transporte' => 46, 'Cantidad' => 17,
        ]);

        $totals = ['titulares' => 0, 'backup' => 0, 'solicitados' => 0, 'atendidos' => 0];
        $row = 5;
        foreach ($rq->detalle as $detail) {
            $titulares = (int) $detail->cantidad;
            $backup = (int) $detail->cantidad_backup;
            $solicitados = $detail->cantidad_total ?: $titulares + $backup;
            $atendidos = (int) $detail->cantidad_atendida;
            $this->writeRow($personnel, $row++, [$detail->puesto, $titulares, $backup, $solicitados, $atendidos]);
            $totals['titulares'] += $titulares;
            $totals['backup'] += $backup;
            $totals['solicitados'] += $solicitados;
            $totals['atendidos'] += $atendidos;
        }

        foreach ($rq->planes as $index => $plan) {
            $this->writeRow($plans, $index + 5, [
                $plan->codigo, $plan->nombre, $plan->version, $plan->fecha_inicio, $plan->fecha_fin,
                $plan->semana_referencia, $plan->observaciones, $this->stateLabel($plan->estado),
            ]);
        }

        $plansById = $rq->planes->keyBy('id');
        $activityRow = $shiftRow = $transportRow = 5;
        $transportUnits = 0;
        foreach ($rq->actividadGrupos as $index => $group) {
            $plan = $plansById->get($group->rq_mina_plan_id);
            $groupReference = [$plan?->codigo, $plan?->nombre ?? 'Sin plan asignado', $index + 1, $group->nombre];
            $this->writeRow($groups, $index + 5, [
                ...$groupReference, $group->area_operativa, $group->modulo, $group->observaciones,
                $plan ? $this->stateLabel($plan->estado) : null,
            ]);

            $activityReferences = [];
            foreach ($group->actividades as $activity) {
                $activityReference = [$activityRow - 4, $activity->sait];
                $activityReferences[$activity->id] = $activityReference;
                $reference = [...$groupReference, ...$activityReference];
                $this->writeRow($activities, $activityRow++, [
                    ...$reference, $activity->sector, $activity->area, $activity->ait_trabajo,
                    $activity->ot_obligatorio, $activity->detalle_trabajos_relevantes,
                    $activity->supervisor_campo_dia, $activity->supervisor_campo_noche,
                    $activity->supervisor_seguridad_dia, $activity->supervisor_seguridad_noche,
                ]);

                foreach ($activity->turnos as $shift) {
                    $this->writeRow($shifts, $shiftRow++, [
                        ...$reference, $shift->fecha, $shift->dia_label,
                        $this->shiftValue($shift->turno_a), $this->shiftValue($shift->real_turno_a),
                        $this->shiftValue($shift->turno_b), $this->shiftValue($shift->real_turno_b ?? $shift->real),
                    ]);
                }
            }

            foreach ($group->transportes as $request) {
                $activityReference = $activityReferences[$request->actividad_id] ?? [null, null];
                $this->writeRow($transport, $transportRow++, [
                    ...$groupReference, ...$activityReference,
                    $this->stateLabel($request->alcance), $request->unidad_carga, $request->fecha,
                    $this->stateLabel($request->turno), $this->stateLabel($request->tipo_transporte),
                    $request->capacidad_requerida, $request->cantidad_unidades_requeridas,
                    RQMinaActividadTransporte::origenLabel($request->origen),
                    $request->origen_snapshot, $request->destino_snapshot, $request->unidades_transporte,
                    $request->placas_asignadas, $request->capacidad_camion, $request->fecha_inicio,
                    $request->fecha_fin, $request->dias_uso,
                    RQMinaActividadTransporte::estadoLogisticoLabel($request->estado_logistico),
                    $request->indicaciones, $request->observaciones, $request->comentario_cambio,
                    $request->incidencia_operativa, $request->recepcion_fecha,
                    RQMinaActividadTransporte::recepcionEstadoLabel($request->recepcion_estado),
                    $request->recepcion_observacion,
                ]);
                $transportUnits += (int) $request->cantidad_unidades_requeridas;
            }
        }

        foreach ($rq->transportes as $index => $request) {
            $this->writeRow($legacyTransport, $index + 5, [$request->transporte, (int) $request->cantidad]);
        }

        $summaryRows = [
            ['Parada', $nombre],
            ['Mina', $rq->mina?->nombre],
            ['Destino', $rq->destino_nombre ?: $rq->mina?->nombre],
            ['Estado', $this->stateLabel($rq->estado)],
            ['Inicio', $rq->fecha_inicio],
            ['Fin', $rq->fecha_fin],
            ['Creado por', $rq->creador?->personal?->nombre_completo ?? $rq->creador?->email],
            ['Supervisor', $rq->supervisor?->nombre_completo ?? 'Pendiente'],
            ['Supervisor PETS', $rq->supervisorPets?->nombre_completo],
            ['Observaciones', $rq->observaciones],
            ['Cargos solicitados', $rq->detalle->count()],
            ['Titulares', $totals['titulares']],
            ['Backup', $totals['backup']],
            ['Total solicitado', $totals['solicitados']],
            ['Total atendido', $totals['atendidos']],
            ['Planes', $rq->planes->count()],
            ['Planes archivados', $rq->planes->where('estado', RQMinaPlan::ESTADO_ARCHIVADO)->count()],
            ['Grupos', $rq->actividadGrupos->count()],
            ['Actividades', $activityRow - 5],
            ['Registros de turnos', $shiftRow - 5],
            ['Solicitudes de transporte', $transportRow - 5],
            ['Unidades requeridas', $transportUnits],
            ['Registros de transporte anterior', $rq->transportes->count()],
        ];
        foreach ($summaryRows as $index => $values) {
            $this->writeRow($summary, $index + 5, $values);
        }
        $summary->getStyle('A5:A'.$summary->getHighestDataRow())->getFont()->setBold(true);

        foreach ($book->getAllSheets() as $sheet) {
            $lastRow = $sheet->getHighestDataRow();
            $end = $sheet->getHighestColumn();
            if ($lastRow === 4) {
                $this->writeRow($sheet, 5, ['Sin registros']);

                continue;
            }

            $sheet->getStyle("A5:{$end}{$lastRow}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
            if ($sheet !== $summary) {
                $sheet->setAutoFilter("A4:{$end}{$lastRow}");
            }
        }
    }

    private function sheet(Worksheet $sheet, string $title, string $subtitle, array $columns): Worksheet
    {
        $sheet->setTitle($title);
        $sheet->setShowGridlines(false);
        $end = Coordinate::stringFromColumnIndex(count($columns));
        $sheet->mergeCells("A1:{$end}1");
        $sheet->mergeCells("A2:{$end}2");
        $this->writeRow($sheet, 1, [$title]);
        $this->writeRow($sheet, 2, [$subtitle]);
        $this->writeRow($sheet, 4, array_keys($columns));

        $sheet->getStyle("A1:{$end}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('16324F');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A2')->getFont()->getColor()->setRGB('475569');
        $sheet->getStyle("A4:{$end}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCEAF3');
        $sheet->getStyle("A4:{$end}4")->getFont()->setBold(true)->getColor()->setRGB('16324F');
        $sheet->getStyle("A4:{$end}4")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getRowDimension(4)->setRowHeight(34);

        foreach (array_values($columns) as $index => $width) {
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth($width);
        }

        $sheet->freezePane('A5');

        return $sheet;
    }

    private function writeRow(Worksheet $sheet, int $row, array $values): void
    {
        foreach ($values as $index => $value) {
            if ($value === null) {
                continue;
            }

            $cell = [$index + 1, $row];
            if ($value instanceof DateTimeInterface) {
                $sheet->setCellValueExplicit($cell, Date::PHPToExcel($value), DataType::TYPE_NUMERIC);
                $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            } elseif (is_int($value)) {
                $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);
            } else {
                $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
            }
        }
    }

    private function stateLabel(?string $value): string
    {
        return match ($value) {
            'ENVIADO' => 'Pedido registrado en RR.HH.',
            'EN_ATENCION' => 'En atención',
            default => Str::ucfirst(Str::lower(str_replace('_', ' ', $value ?? ''))),
        };
    }

    private function shiftValue(?string $value): int|string|null
    {
        return ctype_digit(trim($value ?? '')) ? (int) $value : $value;
    }
}
