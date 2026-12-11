<?php

namespace App\Modules\Seguridad\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Modules\Seguridad\Services\BulkRoleAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BulkRoleAssignmentController extends Controller
{
    public function index(Request $request, BulkRoleAssignment $assignment): View
    {
        $search = trim($request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? '');
        $pattern = '%'.addcslashes($search, '\\%_').'%';
        $users = Usuario::query()->with('personal:id,nombre_completo')->where('estado', 'ACTIVO')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($pattern): void {
                $query->where('email', 'like', $pattern)
                    ->orWhereHas('personal', fn ($person) => $person->where('nombre_completo', 'like', $pattern));
            }))
            ->orderBy('email')->orderBy('id')->paginate(35)->withQueryString();

        return view('seguridad.usuarios.asignar-roles', [
            'usuarios' => $users, 'roles' => $assignment->assignableRoles(), 'search' => $search,
        ]);
    }

    public function preview(Request $request, BulkRoleAssignment $assignment): View
    {
        $selection = $request->validate([
            'usuarios' => ['required', 'array', 'min:1', 'max:35'],
            'usuarios.*' => ['required', 'uuid', 'distinct', 'exists:usuarios,id'],
            'roles' => ['required', 'array', 'min:1', 'max:15'],
            'roles.*' => ['required', 'uuid', 'distinct'],
            'tipo' => ['required', 'in:area,cargo'],
            'motivo' => ['required', 'string', 'max:240'],
        ]);

        return view('seguridad.usuarios.asignar-roles', ['preview' => $assignment->preview($request->user(), $selection)]);
    }

    public function confirm(Request $request, BulkRoleAssignment $assignment): View|RedirectResponse
    {
        try {
            $data = $request->validate(['revision' => ['required', 'string', 'max:12000']]);
            $result = $assignment->confirm($request->user(), $data['revision']);
        } catch (ValidationException $exception) {
            return redirect()->route('usuarios.asignar-roles.index')->withErrors($exception->errors());
        }

        return view('seguridad.usuarios.asignar-roles', ['result' => $result]);
    }
}
