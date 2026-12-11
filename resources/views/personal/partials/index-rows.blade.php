@php
    $personalPermissions = session('user.permissions', []);
    $canViewDetail = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'ver_detalle');
    $canViewFicha = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'ver_ficha');
    $canViewDocuments = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'ver_documentos')
        || \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal_documentos', 'ver');
    $canViewContracts = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'ver_contratos')
        || \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal_contratos', 'ver');
    $canEditPersonal = \App\Support\Rbac\PermissionMatrix::allowsDirectAny($personalPermissions, 'personal', ['editar', 'actualizar', 'editar_ficha']);
    $canEditContractData = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'editar_datos_contrato');
    $canActivatePersonal = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'activar_trabajador');
    $canCeasePersonal = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'cesar_trabajador');
    $canDownloadDocuments = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'descargar_documentos')
        || \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal_documentos', 'descargar');
    $canUploadSignedContract = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'subir_contrato_firmado');
    $canViewReason = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'ver_motivo');
    $canManageBlacklist = \App\Support\Rbac\PermissionMatrix::allowsDirect($personalPermissions, 'personal', 'gestionar_lista_negra');
@endphp
                            @foreach($trabajadores as $trabajador)
                                @php
                                    $estadoRaw = strtoupper((string) ($trabajador['estado'] ?? 'ACTIVO'));
                                    $estadoText = \App\Modules\Personal\Support\PersonalFichaCatalog::stateLabel($estadoRaw);
                                    $situacionKey = (string) ($trabajador['situacion'] ?? 'habilitado');
                                    $situacionLabel = (string) ($trabajador['situacion_label'] ?? 'Habilitado');
                                    $estadoClass = match (mb_strtolower($estadoText)) {
                                        'falta contrato' => 'dg-pill-estado-contrato',
                                        'no firmo contrato' => 'dg-pill-estado-no-firmo',
                                        'activo' => 'dg-pill-estado-activo',
                                        'ficha enviada', 'ficha observada', 'pendiente completar ficha', 'link vencido' => 'dg-pill-estado-contrato',
                                        'inactivo' => 'dg-pill-estado-inactivo',
                                        'cesado' => 'dg-pill-estado-cesado',
                                        default => 'dg-pill-neutral',
                                    };

                                    $contratoText = trim((string) ($trabajador['tipo_contrato'] ?? '-'));
                                    $contratoLower = mb_strtolower($contratoText);
                                    $contratoClass = 'dg-pill-neutral';
                                    if ($contratoText !== '-' && $contratoText !== '') {
                                        if (str_contains($contratoLower, 'indef') || str_contains($contratoLower, 'planilla') || str_contains($contratoLower, 'fijo')) {
                                            $contratoClass = 'dg-pill-contrato-indefinido';
                                        } elseif (str_contains($contratoLower, 'temporal') || str_contains($contratoLower, 'plazo') || str_contains($contratoLower, 'eventual')) {
                                            $contratoClass = 'dg-pill-contrato-temporal';
                                        } elseif (str_contains($contratoLower, 'servicio') || str_contains($contratoLower, 'locaci') || str_contains($contratoLower, 'tercer')) {
                                            $contratoClass = 'dg-pill-contrato-servicio';
                                        } elseif (str_contains($contratoLower, 'practic') || str_contains($contratoLower, 'intern')) {
                                            $contratoClass = 'dg-pill-contrato-practicante';
                                        }
                                    }

                                    $situacionClass = match ($situacionKey) {
                                        'parada' => 'dg-pill-situacion-parada',
                                        'oficina', 'taller', 'habilitado' => 'dg-pill-situacion-activo',
                                        'no_habilitado' => 'dg-pill-situacion-bloqueo',
                                        'vacaciones' => 'dg-pill-situacion-vacaciones',
                                        'revisar_ficha', 'ficha_observada', 'falta_contrato', 'no_firmo_contrato' => 'dg-pill-situacion-revision',
                                        'descanso_medico' => 'dg-pill-situacion-descanso',
                                        'gestacion' => 'dg-pill-situacion-gestacion',
                                        'terminar_ficha' => 'dg-pill-situacion-inactivo',
                                        default => 'dg-pill-situacion-inactivo',
                                    };

                                    $ocupAll = $trabajador['minas'] ?? [];
                                    $ocupMinas = array_values(array_filter($ocupAll, function ($item) {
                                        $lower = mb_strtolower((string) $item);
                                        return !str_contains($lower, 'oficina') && !str_contains($lower, 'taller');
                                    }));
                                    $ocupOficinas = array_values(array_filter($ocupAll, fn ($item) => str_contains(mb_strtolower((string) $item), 'oficina')));
                                    $ocupTalleres = array_values(array_filter($ocupAll, fn ($item) => str_contains(mb_strtolower((string) $item), 'taller')));

                                    $ocupPrincipal = $ocupAll[0] ?? null;
                                    $documentDisplay = trim((string) (($trabajador['tipo_documento'] ?? 'DNI') . ' ' . ($trabajador['numero_documento'] ?? $trabajador['dni'] ?? '')));
                                    $pendienteContratoFirmado = (bool) ($trabajador['pendiente_contrato_firmado'] ?? false);
                                    $sinContratosLaborales = ((int) ($trabajador['contratos_count'] ?? 0)) === 0;
                                    $contratoAttentionCellClass = $sinContratosLaborales
                                        ? 'contract-attention-cell'
                                        : ($pendienteContratoFirmado ? 'contract-file-pending-cell' : '');
                                    $enListaNegra = (bool) ($trabajador['en_lista_negra'] ?? false);
                                @endphp
                                <tr class="js-person-row {{ !$trabajador['activo'] ? 'inactive' : '' }} {{ $sinContratosLaborales ? 'contract-missing' : '' }} {{ $pendienteContratoFirmado && !$sinContratosLaborales ? 'contract-file-pending' : '' }} {{ $enListaNegra ? 'blacklisted-worker' : '' }}"
                                    style="{{ $canViewDetail ? 'cursor:pointer;' : '' }}"
                                    data-worker='@json($trabajador)'
                                    data-nombre="{{ $trabajador['nombre'] ?? '' }}"
                                    data-dni="{{ $trabajador['numero_documento'] ?? $trabajador['dni'] ?? '' }}"
                                    data-puesto="{{ $trabajador['puesto'] ?? '' }}"
                                    data-correo="{{ $trabajador['correo'] ?? ($trabajador['email'] ?? '') }}"
                                    data-telefono="{{ $trabajador['telefono'] ?? '' }}"
                                    data-telefono-1="{{ $trabajador['telefono_1'] ?? '' }}"
                                    data-telefono-2="{{ $trabajador['telefono_2'] ?? '' }}"
                                    data-fecha-ingreso="{{ $trabajador['fecha_ingreso'] ?? '' }}"
                                    data-contrato="{{ $trabajador['tipo_contrato'] ?? '' }}"
                                    data-minas="{{ implode(' ', $trabajador['minas'] ?? []) }}"
                                    data-estado="{{ $trabajador['estado_actual'] ?? mb_strtolower($estadoText) }}"
                                    data-bienestar="{{ $situacionKey }}"
                                    data-lista-negra="{{ $enListaNegra ? '1' : '0' }}"
                                    data-ocup-minas="{{ implode(' ', $ocupMinas) }}"
                                    data-ocup-minas-list="{{ implode('||', $ocupMinas) }}"
                                    data-ocup-oficina="{{ implode(' ', $ocupOficinas) }}"
                                    data-ocup-taller="{{ implode(' ', $ocupTalleres) }}"
                                    @if($canViewDetail) onclick="showWorkerDetail(this)" @endif>
                                    @if($canDownloadDocuments)
                                        <td data-column="seleccion" data-label="Seleccion" onclick="event.stopPropagation()">
                                            <input
                                                type="checkbox"
                                                class="personal-select-check js-personal-document-check"
                                                value="{{ $trabajador['id'] ?? '' }}"
                                                data-worker-name="{{ $trabajador['nombre'] ?? 'Trabajador' }}"
                                                aria-label="Seleccionar {{ $trabajador['nombre'] ?? 'trabajador' }} para descarga documental">
                                        </td>
                                    @endif
                                    <td data-column="acciones" data-label="Acciones" onclick="event.stopPropagation()">
                                        <div class="personal-action-buttons">
                                            @if($canEditPersonal)
                                                <a
                                                    href="{{ route('personal.edit', $trabajador['id'] ?? '') }}"
                                                    class="btn btn-outline btn-xs personal-icon-btn"
                                                    title="Editar trabajador"
                                                    aria-label="Editar trabajador">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M12 20h9"/>
                                                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/>
                                                    </svg>
                                                </a>
                                            @endif
                                            @if($canViewFicha && !empty($trabajador['ficha_id']))
                                                <a
                                                    href="{{ route('personal.fichas.review', $trabajador['ficha_id']) }}"
                                                    class="btn btn-outline btn-xs personal-icon-btn"
                                                    title="Ver ficha"
                                                    aria-label="Ver ficha">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                                        <path d="M14 2v6h6"/>
                                                        <path d="M16 13H8"/>
                                                        <path d="M16 17H8"/>
                                                        <path d="M10 9H8"/>
                                                    </svg>
                                                </a>
                                            @endif
                                            @if($canViewDocuments)
                                                <a
                                                    href="{{ route('personal.documentos.index', $trabajador['id'] ?? '') }}"
                                                    class="btn btn-outline btn-xs personal-icon-btn"
                                                    title="Ver documentos"
                                                    aria-label="Ver documentos">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M4 4h16v16H4z"/>
                                                        <path d="M8 2v4"/>
                                                        <path d="M16 2v4"/>
                                                        <path d="M8 11h8"/>
                                                        <path d="M8 15h5"/>
                                                    </svg>
                                                </a>
                                            @endif
                                            @if($canViewContracts)
                                                <a
                                                    href="{{ route('personal.contratos.index', $trabajador['id'] ?? '') }}"
                                                    class="btn btn-outline btn-xs personal-icon-btn"
                                                    title="Visualizar contratos"
                                                    aria-label="Visualizar contratos">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                                        <path d="M14 2v6h6"/>
                                                        <path d="M9 15s1.2-2 3-2 3 2 3 2-1.2 2-3 2-3-2-3-2z"/>
                                                        <circle cx="12" cy="15" r="1"/>
                                                    </svg>
                                                </a>
                                            @endif
                                            @if($enListaNegra && $canViewReason)
                                                <button
                                                    type="button"
                                                    class="btn btn-outline btn-xs personal-icon-btn"
                                                    title="Ver motivo de lista negra"
                                                    aria-label="Ver motivo de lista negra"
                                                    onclick="event.stopPropagation(); showListaNegraReasonFromRow(this.closest('tr'))">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                                        <path d="M12 9v4"/>
                                                        <path d="M12 17h.01"/>
                                                    </svg>
                                                </button>
                                            @elseif(!$enListaNegra && $canManageBlacklist)
                                                <button
                                                    type="button"
                                                    class="btn btn-outline btn-xs personal-icon-btn"
                                                    title="Agregar a lista negra"
                                                    aria-label="Agregar a lista negra"
                                                    onclick="event.stopPropagation(); openListaNegraModalFromRow(this.closest('tr'))">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                                        <path d="M12 9v4"/>
                                                        <path d="M12 17h.01"/>
                                                    </svg>
                                                </button>
                                            @endif
                                            @if($canEditContractData && ($estadoRaw === 'FALTA_CONTRATO' || $pendienteContratoFirmado))
                                                <a
                                                    href="{{ route('personal.contrato-datos.edit', $trabajador['id'] ?? '') }}"
                                                    class="btn btn-outline btn-xs personal-icon-btn"
                                                    title="Datos de contrato"
                                                    aria-label="Datos de contrato">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                                        <path d="M14 2v6h6"/>
                                                        <path d="M8 13h8"/>
                                                        <path d="M8 17h5"/>
                                                    </svg>
                                                </a>
                                                @if($canUploadSignedContract && !empty($trabajador['contrato_datos']) && empty($trabajador['contrato_firmado']))
                                                    <button
                                                        type="button"
                                                        class="btn btn-outline btn-xs personal-icon-btn"
                                                        title="Subir contrato firmado"
                                                        aria-label="Subir contrato firmado"
                                                        onclick="event.stopPropagation(); openSignedContractModal(this.closest('tr'))">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <path d="M20 6 9 17l-5-5"/>
                                                        </svg>
                                                    </button>
                                                @endif
                                            @endif
                                            @if($estadoRaw === 'CESADO')
                                                @if($canViewReason)
                                                    <button
                                                        type="button"
                                                        class="btn btn-outline btn-xs personal-icon-btn"
                                                        title="Ver motivo de cese"
                                                        aria-label="Ver motivo de cese"
                                                        onclick="event.stopPropagation(); showCeaseReasonFromRow(this.closest('tr'))">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <circle cx="12" cy="12" r="10"/>
                                                            <path d="M12 16v-4"/>
                                                            <path d="M12 8h.01"/>
                                                        </svg>
                                                    </button>
                                                @endif
                                                @if($canActivatePersonal && !empty($trabajador['puede_activar']))
                                                    <button
                                                        type="button"
                                                        class="btn btn-outline btn-xs personal-icon-btn"
                                                        title="Activar trabajador"
                                                        aria-label="Activar trabajador"
                                                        onclick="event.stopPropagation(); openActivateWorkerFromRow(this.closest('tr'))">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                                            <circle cx="9" cy="7" r="4"/>
                                                            <path d="M19 8v6"/>
                                                            <path d="M22 11h-6"/>
                                                        </svg>
                                                    </button>
                                                @endif
                                            @elseif($canCeasePersonal && !empty($trabajador['puede_cesar']))
                                                <form method="POST" action="{{ route('personal.cease', $trabajador['id'] ?? '') }}" data-worker-name="{{ $trabajador['nombre'] ?? 'este trabajador' }}" onsubmit="return requestCeaseReason(this);">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="btn btn-outline btn-xs personal-icon-btn"
                                                        title="Cesar trabajador"
                                                        aria-label="Cesar trabajador">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <circle cx="12" cy="12" r="9"/>
                                                            <path d="M8 8l8 8"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                            @if($canViewDetail)
                                                <button
                                                    type="button"
                                                    class="btn btn-outline btn-xs personal-icon-btn"
                                                    title="Mostrar detalle"
                                                    aria-label="Mostrar detalle"
                                                    onclick="event.stopPropagation(); showWorkerDetail(this.closest('tr'))">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                        <circle cx="12" cy="12" r="3"/>
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                    <td data-column="trabajador" data-label="Trabajador">
                                        <span class="personal-worker-name">{{ $trabajador['nombre'] ?? 'Sin nombre' }}</span>
                                    </td>
                                    <td data-column="documento" data-label="Documento">{{ $documentDisplay !== '' ? $documentDisplay : '-' }}</td>
                                    <td data-column="celular" data-label="Celular">{{ $trabajador['telefono'] ?? ($trabajador['telefono_1'] ?? '-') }}</td>
                                    <td data-column="correo" data-label="Correo">{{ $trabajador['correo'] ?? ($trabajador['email'] ?? '-') }}</td>
                                    <td data-column="puesto" data-label="Puesto">{{ $trabajador['puesto'] ?? '-' }}</td>
                                    <td data-column="contrato" data-label="Contrato" class="{{ $contratoAttentionCellClass }}"><span class="dg-pill {{ $contratoClass }}">{{ $contratoText !== '' ? $contratoText : '-' }}</span></td>
                                    <td data-column="estado" data-label="Estado">
                                        @if($canEditContractData && ($estadoRaw === 'FALTA_CONTRATO' || $pendienteContratoFirmado))
                                            <a
                                                href="{{ route('personal.contrato-datos.edit', $trabajador['id'] ?? '') }}"
                                                class="dg-pill dg-pill-button {{ $estadoClass }}"
                                                title="Editar datos de contrato"
                                                onclick="event.stopPropagation();">
                                                {{ $estadoText }}
                                            </a>
                                        @elseif($estadoRaw === 'CESADO' && $canViewReason)
                                            <button
                                                type="button"
                                                class="dg-pill dg-pill-button {{ $estadoClass }}"
                                                onclick="event.stopPropagation(); showCeaseReasonFromRow(this.closest('tr'))">
                                                {{ $estadoText }}
                                            </button>
                                        @else
                                            <span class="dg-pill {{ $estadoClass }}">{{ $estadoText }}</span>
                                        @endif
                                        @if($pendienteContratoFirmado && $canUploadSignedContract)
                                            <button
                                                type="button"
                                                class="personal-contract-warning dg-pill-button"
                                                title="Subir contrato firmado"
                                                aria-label="Subir contrato firmado"
                                                onclick="event.stopPropagation(); openSignedContractModal(this.closest('tr'))">
                                                Adjuntar contrato firmado
                                            </button>
                                        @elseif($pendienteContratoFirmado)
                                            <span class="personal-contract-warning">Adjuntar contrato firmado</span>
                                        @endif
                                    </td>
                                    <td data-column="situacion" data-label="Situacion">
                                        <span class="dg-pill {{ $situacionClass }}">{{ $situacionLabel }}</span>
                                    </td>
                                    <td data-column="ocupacion" data-label="Minas / habilitacion">
                                        @if(count($ocupAll) > 0)
                                            <div class="dg-ocup-flat">
                                                @foreach(($catalogMinas ?? []) as $ocup)
                                                    @php
                                                        $hasOcup = in_array($ocup, $ocupMinas, true);
                                                        $ocupState = (string) (($trabajador['minas_estado'][$ocup] ?? 'habilitado'));
                                                        $ocupClass = !$hasOcup
                                                            ? 'dg-ocup-cell-empty'
                                                            : match ($ocupState) {
                                                                'proceso' => 'dg-ocup-cell-mina-proceso',
                                                                'no_habilitado' => 'dg-ocup-cell-mina-no-habilitado',
                                                                default => 'dg-ocup-cell-mina',
                                                            };
                                                        $ocupPrimaryClass = $ocup === $ocupPrincipal && $hasOcup ? ' dg-pill-ocup-primary' : '';
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        class="dg-ocup-chip-btn"
                                                        data-ocup-item-key="{{ $ocup }}"
                                                        data-ocup-item-category="mina"
                                                        data-ocup-item-state="{{ $hasOcup ? $ocupState : 'no_habilitado' }}"
                                                        data-ocup-item-present="{{ $hasOcup ? '1' : '0' }}"
                                                        data-ocup-filter-type="ocupMina"
                                                        data-ocup-filter-value="{{ $ocup }}"
                                                        title="Filtrar por {{ $ocup }}"
                                                        onclick="event.stopPropagation();">
                                                        <span class="dg-ocup-cell {{ $ocupClass }}{{ $ocupPrimaryClass }}">{{ $ocup }}</span>
                                                    </button>
                                                @endforeach
                                                @foreach(($catalogOficinas ?? []) as $ocup)
                                                    @php
                                                        $hasOcup = in_array($ocup, $ocupOficinas, true);
                                                        $ocupClass = $hasOcup ? 'dg-ocup-cell-oficina' : 'dg-ocup-cell-empty';
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        class="dg-ocup-chip-btn"
                                                        data-ocup-item-key="{{ $ocup }}"
                                                        data-ocup-item-category="oficina"
                                                        data-ocup-item-present="{{ $hasOcup ? '1' : '0' }}"
                                                        data-ocup-filter-type="ocupOffice"
                                                        data-ocup-filter-value="{{ $ocup }}"
                                                        title="Filtrar por {{ $ocup }}"
                                                        onclick="event.stopPropagation();">
                                                        <span class="dg-ocup-cell {{ $ocupClass }}">{{ $ocup }}</span>
                                                    </button>
                                                @endforeach
                                                @foreach(($catalogTalleres ?? []) as $ocup)
                                                    @php
                                                        $hasOcup = in_array($ocup, $ocupTalleres, true);
                                                        $ocupClass = $hasOcup ? 'dg-ocup-cell-taller' : 'dg-ocup-cell-empty';
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        class="dg-ocup-chip-btn"
                                                        data-ocup-item-key="{{ $ocup }}"
                                                        data-ocup-item-category="taller"
                                                        data-ocup-item-present="{{ $hasOcup ? '1' : '0' }}"
                                                        data-ocup-filter-type="ocupWorkshop"
                                                        data-ocup-filter-value="{{ $ocup }}"
                                                        title="Filtrar por {{ $ocup }}"
                                                        onclick="event.stopPropagation();">
                                                        <span class="dg-ocup-cell {{ $ocupClass }}">{{ $ocup }}</span>
                                                    </button>
                                                @endforeach
                                            </div>
                                            <div class="dg-ocup-board">
                                                <div class="dg-ocup-row" data-ocup-section="mina">
                                                    <span class="dg-ocup-label">Minas</span>
                                                    <div class="dg-ocup-values">
                                                        @forelse($ocupMinas as $ocup)
                                                            @php
                                                                $ocupState = (string) (($trabajador['minas_estado'][$ocup] ?? 'habilitado'));
                                                                $ocupClass = match ($ocupState) {
                                                                    'proceso' => 'dg-pill-ocup-mina-proceso',
                                                                    'no_habilitado' => 'dg-pill-ocup-mina-no-habilitado',
                                                                    default => 'dg-pill-ocup-mina',
                                                                };
                                                                $ocupPrimaryClass = $ocup === $ocupPrincipal ? ' dg-pill-ocup-primary' : '';
                                                            @endphp
                                                            <button
                                                                type="button"
                                                                class="dg-ocup-chip-btn"
                                                                data-ocup-item-key="{{ $ocup }}"
                                                                data-ocup-item-category="mina"
                                                                data-ocup-item-state="{{ $ocupState }}"
                                                                data-ocup-item-present="1"
                                                                data-ocup-filter-type="ocupMina"
                                                                data-ocup-filter-value="{{ $ocup }}"
                                                                title="Filtrar por {{ $ocup }}"
                                                                onclick="event.stopPropagation();">
                                                                <span class="dg-pill {{ $ocupClass }}{{ $ocupPrimaryClass }}">{{ $ocup }}</span>
                                                            </button>
                                                        @empty
                                                            <span class="dg-ocup-empty">-</span>
                                                        @endforelse
                                                    </div>
                                                </div>
                                                <div class="dg-ocup-row" data-ocup-section="oficina">
                                                    <span class="dg-ocup-label">Oficinas</span>
                                                    <div class="dg-ocup-values">
                                                        @forelse($ocupOficinas as $ocup)
                                                            <button
                                                                type="button"
                                                                class="dg-ocup-chip-btn"
                                                                data-ocup-item-key="{{ $ocup }}"
                                                                data-ocup-item-category="oficina"
                                                                data-ocup-item-present="1"
                                                                data-ocup-filter-type="ocupOffice"
                                                                data-ocup-filter-value="{{ $ocup }}"
                                                                title="Filtrar por {{ $ocup }}"
                                                                onclick="event.stopPropagation();">
                                                                <span class="dg-pill dg-pill-ocup-oficina">{{ $ocup }}</span>
                                                            </button>
                                                        @empty
                                                            <span class="dg-ocup-empty">-</span>
                                                        @endforelse
                                                    </div>
                                                </div>
                                                <div class="dg-ocup-row" data-ocup-section="taller">
                                                    <span class="dg-ocup-label">Talleres</span>
                                                    <div class="dg-ocup-values">
                                                        @forelse($ocupTalleres as $ocup)
                                                            <button
                                                                type="button"
                                                                class="dg-ocup-chip-btn"
                                                                data-ocup-item-key="{{ $ocup }}"
                                                                data-ocup-item-category="taller"
                                                                data-ocup-item-present="1"
                                                                data-ocup-filter-type="ocupWorkshop"
                                                                data-ocup-filter-value="{{ $ocup }}"
                                                                title="Filtrar por {{ $ocup }}"
                                                                onclick="event.stopPropagation();">
                                                                <span class="dg-pill dg-pill-ocup-taller">{{ $ocup }}</span>
                                                            </button>
                                                        @empty
                                                            <span class="dg-ocup-empty">-</span>
                                                        @endforelse
                                                    </div>
                                                </div>
                                            </div>
                                        @else
                                            <span class="dg-pill dg-pill-neutral">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
