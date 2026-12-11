@php
    $ingresoPermissions = session('user.permissions', []);
    $canEditIngresos = \App\Support\Rbac\PermissionMatrix::allowsDirect($ingresoPermissions, 'personal', 'editar');
    $canUpdateIngresos = \App\Support\Rbac\PermissionMatrix::allowsDirect($ingresoPermissions, 'personal', 'actualizar');
    $canDeleteIngresos = \App\Support\Rbac\PermissionMatrix::allowsDirect($ingresoPermissions, 'personal', 'eliminar');
@endphp

    @forelse($rows as $ingreso)
        @php
            $data = is_array($ingreso->datos_json) ? $ingreso->datos_json : [];
            $name = trim(collect([$data['apellido_paterno'] ?? '', $data['apellido_materno'] ?? '', $data['nombres'] ?? ''])->filter()->implode(' '));
            $statusClass = $ingresosService->statusClass((string) $ingreso->estado);
            $existing = $ingreso->personalExistente ?: $ingreso->personalCreado;
            $isUpdate = $ingreso->proposito === \App\Modules\Personal\Support\PersonalIngresoPurpose::ACTUALIZACION;
            if ($isUpdate) {
                $name = $existing?->nombre_completo ?? '';
            }
            $workerName = $name !== '' ? $name : 'Sin nombre';
            $locked = in_array($ingreso->estado, ['ACEPTADA', 'CONTRATO_NO_FIRMADO'], true);
        @endphp
        <tr>
            @if($canReviewBatch)
                <td class="ingresos-select-cell">
                    @if(in_array($ingreso->estado, ['FICHA_RECIBIDA', 'FALTA_REVISION'], true))
                        <label class="ingresos-batch-select">
                            <input
                                type="checkbox"
                                value="{{ $ingreso->id }}"
                                aria-label="Seleccionar ficha de {{ $workerName }}"
                                data-ingreso-batch
                                data-nombre="{{ $ingreso->personalExistente?->nombre_completo ?: $workerName }}"
                                data-proposito="{{ $ingreso->proposito ?? 'ALTA' }}"
                            >
                        </label>
                    @endif
                </td>
            @endif
            <td class="ingresos-worker-cell">
                <strong>{{ $workerName }}</strong>
                @if($isUpdate || $existing)
                    <div class="ingresos-worker-tags">
                        @if($isUpdate)
                            <span class="ingresos-existing">Actualización</span>
                        @endif
                        @if($existing)
                            <span class="ingresos-existing">Trabajador existente</span>
                        @endif
                    </div>
                @endif
            </td>
            <td class="ingresos-document-cell">{{ $ingreso->tipo_documento }} {{ $ingreso->numero_documento }}</td>
            <td class="ingresos-position-cell">{{ $data['puesto'] ?? '-' }}</td>
            <td class="ingresos-contact-cell">
                {{ $data['correo'] ?? '-' }}<br>
                <span class="ingresos-secondary">{{ $data['telefono'] ?? '-' }}</span>
            </td>
            <td class="ingresos-status-cell">
                <span class="ingresos-status {{ $statusClass }}">
                    @if($isUpdate)
                        {{ match ($ingreso->estado) {
                            'ACEPTADA' => 'Actualización aceptada',
                            'OBSERVADO' => 'Actualización observada',
                            default => 'Actualización recibida',
                        } }}
                    @else
                        {{ $ingresosService->statusLabel((string) $ingreso->estado) }}
                    @endif
                </span>
                @if($isUpdate && $ingreso->estado === 'FICHA_RECIBIDA' && ($ingreso->completitud_json['complete'] ?? false))
                    <div class="ingresos-secondary">Completa para revisión</div>
                @endif
            </td>
            <td class="ingresos-date-cell">{{ optional($ingreso->submitted_at)->format('d/m/Y H:i') ?: '-' }}</td>
            <td class="ingresos-actions-cell">
                <div class="ingresos-actions">
                    @if($isUpdate)
                        <a class="btn btn-outline btn-sm" href="{{ route('personal.ingresos.actualizacion.show', $ingreso->id) }}">Revisar actualización</a>
                    @else
                        <a class="btn btn-outline btn-sm" href="{{ route('personal.ingresos.show', $ingreso->id) }}">Ver ficha</a>
                        @if(!$locked)
                            @if($canEditIngresos)
                                <a class="btn btn-outline btn-sm" href="{{ route('personal.ingresos.edit', $ingreso->id) }}">Editar</a>
                            @endif
                            @if($canUpdateIngresos)
                                <button
                                    class="btn btn-primary btn-sm"
                                    type="button"
                                    data-open-contract-ingreso
                                    data-action="{{ route('personal.ingresos.accept', $ingreso->id) }}"
                                    data-worker="{{ $workerName }}"
                                    data-document="{{ trim(($ingreso->tipo_documento ?: 'DNI') . ' ' . $ingreso->numero_documento) }}"
                                >Agregar a Personal</button>
                            @endif
                            @if($canUpdateIngresos || $canDeleteIngresos)
                                <details class="ingresos-more-actions">
                                    <summary class="btn btn-outline btn-sm" aria-label="Más acciones para {{ $workerName }}">Más</summary>
                                    <div class="ingresos-more-actions-list">
                                        @if($canUpdateIngresos)
                                            <form method="POST" action="{{ route('personal.ingresos.contract-not-signed', $ingreso->id) }}">
                                                @csrf
                                                <button class="btn btn-outline btn-sm" type="submit">No firmó contrato</button>
                                            </form>
                                        @endif
                                        @if($canDeleteIngresos)
                                            <form method="POST" action="{{ route('personal.ingresos.destroy', $ingreso->id) }}" class="js-delete-ingreso-form">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-outline btn-sm ingresos-action-danger" type="button" data-open-delete-ingreso>Ficha errónea</button>
                                            </form>
                                        @endif
                                    </div>
                                </details>
                            @endif
                        @elseif($existing)
                            <a class="btn btn-outline btn-sm" href="{{ route('personal.edit', $existing->id) }}">Ver en Personal</a>
                        @endif
                    @endif
                </div>
            </td>
        </tr>
    @empty
        <tr>
            <td class="ingresos-empty" colspan="{{ $canReviewBatch ? 8 : 7 }}">No hay fichas recibidas con esos filtros.</td>
        </tr>
    @endforelse
