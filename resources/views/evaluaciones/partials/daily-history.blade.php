@if($items->isEmpty())
    <div class="eval-empty">Aún no hay evaluaciones diarias registradas.</div>
@else
    @php
        $actions = app(\App\Modules\Evaluaciones\Services\EvaluacionDesempenoService::class);
        $permissions = session('user.permissions', []);
        $showActions = \App\Support\Rbac\PermissionMatrix::allowsDirectAny($permissions, 'evaluaciones', ['editar', 'eliminar']);
    @endphp
    <div class="eval-table-wrap"><table class="eval-table"><thead><tr><th>Fecha</th><th>Evaluado</th><th>Mina</th><th>Evaluador</th><th>Total</th><th>Incidencia</th>@if($showActions)<th>Acciones</th>@endif</tr></thead><tbody>
    @foreach($items as $item)
        <tr>
            <td>{{ $item->fecha?->format('d/m/Y') }}@if($item->origen === 'HISTORICA')<small>Carga histórica</small>@elseif($item->origen === 'DIRECTA')<small>Evaluación directa</small>@endif</td>
            <td><strong>{{ $item->trabajador?->nombre_completo ?? '-' }}</strong><small>{{ $item->trabajador?->puesto }}</small></td>
            <td>{{ $item->mina?->nombre ?? ($item->origen === 'HISTORICA' ? 'Sin mina vinculada' : '-') }}@if($item->origen === 'HISTORICA' && $item->source_mina)<small>Origen: {{ $item->source_mina }}</small>@endif</td>
            <td>{{ $item->evaluador?->nombre_completo ?? $item->source_evaluador ?? '-' }}</td>
            <td>
                <span class="eval-score-badge">{{ $item->total }} / 20</span>
                @if($item->estado_revision === 'PENDIENTE_REVISION')
                    <small>Pendiente de revisión por su evaluador</small>
                @elseif($item->estado_revision === 'EXCLUIDA')
                    <small>Excluida de promedios</small>
                @endif
            </td>
            <td>{{ $item->tuvo_incidencia ? 'Sí' : 'No' }}</td>
            @if($showActions)
                <td>
                    @if($item->estado_revision === 'VALIDA' && !($item->origen === 'HISTORICA' && $item->import_lote_id) && $actions->canManageDaily($user, $item, 'editar'))
                        <a class="btn btn-outline" href="{{ route('evaluaciones.desempeno.edit', $item->id) }}">Editar</a>
                    @endif
                    @if($actions->canManageDaily($user, $item, 'eliminar'))
                        <details>
                            <summary>Eliminar</summary>
                            <form action="{{ route('evaluaciones.desempeno.destroy', $item->id) }}" method="POST" class="eval-form">
                                @csrf
                                @method('DELETE')
                                <label>Motivo de eliminación
                                    <textarea name="motivo" rows="2" maxlength="1000" required></textarea>
                                </label>
                                <button type="submit" class="btn btn-danger">Confirmar eliminación</button>
                            </form>
                        </details>
                    @endif
                </td>
            @endif
        </tr>
    @endforeach
    </tbody></table></div>
@endif
@if($items instanceof \Illuminate\Contracts\Pagination\Paginator && $items->hasPages())
    {{ $items->links() }}
@endif
