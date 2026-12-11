<?php

namespace App\Modules\Seguridad\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Mina;
use App\Models\NotificationPreference;
use App\Models\NotificationType;
use App\Models\NotificationUserSetting;
use App\Models\Personal;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\UsuarioMinaScope;
use App\Modules\Notificaciones\Services\NotificationService;
use App\Modules\Seguridad\Services\AdminProtectionService;
use App\Modules\Seguridad\Services\RoleManagementService;
use App\Modules\Seguridad\Services\SpatieRoleProjection;
use App\Modules\Seguridad\Services\UsuarioTrabajadorSearchService;
use App\Shared\Support\SearchTerms;
use App\Support\Rbac\PermissionMatrix;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UsuarioPageController extends Controller
{
    public function __construct(
        private readonly RoleManagementService $roleService,
        private readonly NotificationService $notificationService,
        private readonly AdminProtectionService $adminProtection,
        private readonly SpatieRoleProjection $roleProjection,
    )
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate(['page' => ['nullable', 'integer', 'min:1'], 'search' => ['nullable', 'string', 'max:120']]);
        $search = trim($filters['search'] ?? '');
        $estado = strtoupper(trim((string) $request->query('estado', '')));

        $query = Usuario::query()
            ->with([
                'personal:id,dni,nombre_completo,puesto',
                'rol:id,nombre',
                'rolesAdicionales:id,nombre',
                'scopesMina:id,usuario_id,mina_id',
            ]);

        foreach (SearchTerms::terms($search) as $term) {
            $needle = '%'.addcslashes(mb_strtolower($term), '\\%_').'%';

            $query->where(function ($sub) use ($needle): void {
                $sub->whereRaw('LOWER(email) LIKE ?', [$needle])
                    ->orWhereHas('personal', function ($personalQuery) use ($needle): void {
                        $personalQuery->whereRaw('LOWER(nombre_completo) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(dni) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(puesto) LIKE ?', [$needle]);
                    })
                    ->orWhereHas('rol', function ($rolQuery) use ($needle): void {
                        $rolQuery->whereRaw('LOWER(nombre) LIKE ?', [$needle]);
                    })
                    ->orWhereHas('rolesAdicionales', function ($rolQuery) use ($needle): void {
                        $rolQuery->whereRaw('LOWER(nombre) LIKE ?', [$needle]);
                    });
            });
        }

        if ($this->hasEstadoColumn() && in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            $query->where('estado', $estado);
        }

        $usuarios = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('seguridad.usuarios.index', [
            'usuarios' => $usuarios,
            'filters' => [
                'search' => $search,
                'estado' => $estado,
            ],
            'hasEstadoColumn' => $this->hasEstadoColumn(),
            'isSuperAdmin' => $this->isSuperAdmin(),
            'currentUserId' => (string) (session('user_id') ?: session('user.id') ?: ''),
        ]);
    }

    public function create(Request $request, UsuarioTrabajadorSearchService $searchService): View
    {
        $this->assertDirectPermission('usuarios', 'crear');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
            'trabajador_id' => ['nullable', 'string', 'max:36'],
        ]);
        $search = trim($filters['search'] ?? '');
        $trabajadorId = trim($filters['trabajador_id'] ?? '');
        $canAssignRoles = PermissionMatrix::allowsDirect(session('user.permissions', []), 'usuarios', 'asignar');
        $roles = $this->roleService->active();

        $trabajadorSeleccionado = null;
        $emailSugerido = null;
        if ($trabajadorId !== '') {
            $trabajadorSeleccionado = Personal::query()
                ->with('usuario:id,personal_id')
                ->find($trabajadorId, ['id', 'dni', 'nombre_completo', 'puesto']);
            if ($canAssignRoles && $trabajadorSeleccionado && ! $trabajadorSeleccionado->usuario) {
                $emailSugerido = $searchService->rowsForIds([$trabajadorId])[0]['correo_sugerido'] ?? null;
            }
        }

        return view('seguridad.usuarios.create', [
            'roles' => $roles,
            'roleBuckets' => $this->roleBuckets($roles),
            'trabajadores' => $searchService->search($search, $canAssignRoles),
            'trabajadorSeleccionado' => $trabajadorSeleccionado,
            'emailSugerido' => $emailSugerido,
            'search' => $search,
            'hasEstadoColumn' => $this->hasEstadoColumn(),
        ]);
    }

    public function buscarTrabajadores(Request $request, UsuarioTrabajadorSearchService $searchService): JsonResponse
    {
        $this->assertDirectPermission('usuarios', 'crear');

        $filters = $request->validate(['search' => ['nullable', 'string', 'max:191']]);
        $canAssignRoles = PermissionMatrix::allowsDirect(session('user.permissions', []), 'usuarios', 'asignar');

        return response()->json([
            'trabajadores' => $searchService->search($filters['search'] ?? '', $canAssignRoles),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertDirectPermission('usuarios', 'crear');

        $validated = $request->validate([
            'personal_id' => [
                'required',
                'string',
                'size:36',
                'exists:personal,id',
                Rule::unique('usuarios', 'personal_id'),
            ],
            'email' => ['required', 'email', 'max:191', Rule::unique('usuarios', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'rol_id' => ['required', 'string', 'size:36', 'exists:roles,id'],
            'area_role_ids' => ['nullable', 'array'],
            'area_role_ids.*' => ['string', 'size:36', 'exists:roles,id'],
            'cargo_role_ids' => ['nullable', 'array'],
            'cargo_role_ids.*' => ['string', 'size:36', 'exists:roles,id'],
            'estado' => ['nullable', 'string', Rule::in(['ACTIVO', 'INACTIVO'])],
        ], [
            'personal_id.unique' => 'Este trabajador ya tiene un usuario registrado.',
        ]);

        $this->assertDirectPermission('usuarios', 'asignar');

        $trabajador = Personal::query()->findOrFail($validated['personal_id']);

        if (Usuario::query()->where('personal_id', $trabajador->id)->exists()) {
            return redirect()
                ->route('usuarios.create', ['trabajador_id' => $trabajador->id])
                ->with('error', 'Este trabajador ya tiene un usuario registrado.');
        }

        $payload = [
            'id' => (string) Str::uuid(),
            'personal_id' => $trabajador->id,
            'email' => mb_strtolower($validated['email']),
            'password' => $validated['password'],
            'rol_id' => $validated['rol_id'],
        ];

        if ($this->hasEstadoColumn()) {
            $payload['estado'] = strtoupper((string) ($validated['estado'] ?? 'ACTIVO'));
        }

        $usuario = $this->roleProjection->mutate(function () use ($payload, $validated): Usuario {
            $usuario = Usuario::query()->create($payload);

            $this->syncAdditionalRoles(
                $usuario,
                $validated['rol_id'],
                $this->normalizeRoleSelection($validated['area_role_ids'] ?? []),
                $this->normalizeRoleSelection($validated['cargo_role_ids'] ?? []),
            );

            return $usuario;
        });

        $this->notificationService->emit('usuario_creado', [
            'actor_user_id' => session('user.id'),
            'entity_type' => 'usuario',
            'entity_id' => $usuario->id,
            'title' => 'Nuevo usuario creado',
            'message' => sprintf('Se creo el usuario %s con rol asignado.', $usuario->email),
            'target_user_ids' => $this->securityAudience('usuarios', ['crear', 'administrar']),
            'dedupe_key' => 'usuario_creado:' . $usuario->id,
            'priority' => 'high',
            'category' => 'seguridad',
        ]);

        return redirect()
            ->route('usuarios.show', $usuario->id)
            ->with('success', 'Usuario creado correctamente y vinculado al trabajador seleccionado.');
    }

    public function show(string $id): View
    {
        $usuario = $this->findUsuarioOrFail($id);

        $notificationPreferencesCount = NotificationPreference::query()
            ->where('usuario_id', $usuario->id)
            ->where('in_app_enabled', true)
            ->count();
        $notificationUserSetting = Schema::hasTable('notification_user_settings')
            ? NotificationUserSetting::query()->where('usuario_id', $usuario->id)->first()
            : null;

        return view('seguridad.usuarios.show', [
            'usuario' => $usuario,
            'hasEstadoColumn' => $this->hasEstadoColumn(),
            'notificationPreferencesCount' => $notificationPreferencesCount,
            'notificationUserSetting' => $notificationUserSetting,
            'isSuperAdmin' => $this->isSuperAdmin(),
            'currentUserId' => (string) (session('user_id') ?: session('user.id') ?: ''),
        ]);
    }

    public function edit(string $id): View
    {
        $this->assertAnyDirectPermission('usuarios', ['editar', 'actualizar', 'asignar', 'configurar']);

        $usuario = $this->findUsuarioOrFail($id);

        $roles = $this->roleService->active();
        $roleBuckets = $this->roleBuckets($roles);
        $notificationTypes = NotificationType::query()
            ->where('is_active', true)
            ->orderBy('module')
            ->orderBy('default_title')
            ->get();
        $notificationPreferences = NotificationPreference::query()
            ->where('usuario_id', $usuario->id)
            ->get()
            ->keyBy(fn (NotificationPreference $preference) => (string) $preference->notification_type_id);
        $notificationUserSetting = Schema::hasTable('notification_user_settings')
            ? NotificationUserSetting::query()->where('usuario_id', $usuario->id)->first()
            : null;

        return view('seguridad.usuarios.edit', [
            'usuario' => $usuario,
            'roles' => $roles,
            'roleBuckets' => $roleBuckets,
            'hasEstadoColumn' => $this->hasEstadoColumn(),
            'notificationTypes' => $notificationTypes,
            'notificationPreferences' => $notificationPreferences,
            'notificationUserSetting' => $notificationUserSetting,
            'isSuperAdmin' => $this->isSuperAdmin(),
            'currentUserId' => (string) (session('user_id') ?: session('user.id') ?: ''),
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $usuario = $this->findUsuarioOrFail($id);

        $rules = [
            'email' => ['required', 'email', 'max:191', Rule::unique('usuarios', 'email')->ignore($usuario->id, 'id')],
            'rol_id' => ['required', 'string', 'size:36', 'exists:roles,id'],
            'area_role_ids' => ['nullable', 'array'],
            'area_role_ids.*' => ['string', 'size:36', 'exists:roles,id'],
            'cargo_role_ids' => ['nullable', 'array'],
            'cargo_role_ids.*' => ['string', 'size:36', 'exists:roles,id'],
        ];

        if ($this->hasEstadoColumn()) {
            $rules['estado'] = ['required', 'string', Rule::in(['ACTIVO', 'INACTIVO'])];
        }

        $validated = $request->validate($rules);

        $this->roleProjection->mutate(function () use ($usuario, $validated): void {
            $lockedUsuario = Usuario::query()
                ->lockForUpdate()
                ->with(['rol:id,nombre,estado', 'rolesAdicionales:id,nombre,estado'])
                ->findOrFail($usuario->id);

            $nextAreaRoleIds = $this->normalizeRoleSelection($validated['area_role_ids'] ?? []);
            $nextCargoRoleIds = $this->normalizeRoleSelection($validated['cargo_role_ids'] ?? []);
            $currentAreaRoleIds = $this->roleIdsByType($lockedUsuario, 'area');
            $currentCargoRoleIds = $this->roleIdsByType($lockedUsuario, 'cargo');

            $emailChanged = mb_strtolower((string) $lockedUsuario->email) !== mb_strtolower((string) $validated['email']);
            $rolesChanged = (string) $lockedUsuario->rol_id !== (string) $validated['rol_id']
                || !$this->sameRoleIds($currentAreaRoleIds, $nextAreaRoleIds)
                || !$this->sameRoleIds($currentCargoRoleIds, $nextCargoRoleIds);

            if ($emailChanged) {
                $this->assertAnyDirectPermission('usuarios', ['editar', 'actualizar']);
            }

            if ($rolesChanged) {
                $this->assertDirectPermission('usuarios', 'asignar');
            }

            if ($this->hasEstadoColumn()) {
                $currentEstado = strtoupper((string) $lockedUsuario->estado);
                $nextEstado = strtoupper((string) $validated['estado']);
                if ($currentEstado !== $nextEstado) {
                    $this->assertDirectPermission('usuarios', $nextEstado === 'ACTIVO' ? 'activar' : 'desactivar');
                }
            }

            $this->adminProtection->assertUserUpdateAllowed($lockedUsuario, $validated);

            $lockedUsuario->email = mb_strtolower($validated['email']);
            $lockedUsuario->rol_id = $validated['rol_id'];

            if ($this->hasEstadoColumn()) {
                $lockedUsuario->estado = strtoupper((string) $validated['estado']);
            }

            $lockedUsuario->save();

            $this->syncAdditionalRoles(
                $lockedUsuario,
                $validated['rol_id'],
                $nextAreaRoleIds,
                $nextCargoRoleIds,
            );
        });

        return redirect()->route('usuarios.show', $usuario->id)->with('success', 'Usuario actualizado correctamente.');
    }

    public function updatePassword(Request $request, string $id): RedirectResponse
    {
        $usuario = $this->findUsuarioOrFail($id);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $usuario->password = $validated['password'];
        $usuario->save();

        return redirect()->route('usuarios.show', $usuario->id)->with('success', 'Contraseña actualizada correctamente.');
    }

    public function updateNotificationPreferences(Request $request, string $id): RedirectResponse
    {
        $usuario = $this->findUsuarioOrFail($id);

        $validated = $request->validate([
            'notifications_allowed' => ['nullable', 'string', Rule::in(['1', '0'])],
            'notification_type_ids' => ['nullable', 'array'],
            'notification_type_ids.*' => ['string', 'size:36', 'exists:notification_types,id'],
            'preferences' => ['nullable', 'array'],
            'preferences.*' => ['array:in_app_enabled,minimum_priority'],
            'preferences.*.in_app_enabled' => ['sometimes', 'boolean'],
            'preferences.*.minimum_priority' => ['nullable', 'string', Rule::in(['low', 'medium', 'high', 'critical'])],
        ]);

        $typeIds = collect($validated['notification_type_ids'] ?? [])
            ->map(fn ($typeId) => (string) $typeId)
            ->filter()
            ->unique()
            ->values();
        $preferences = $validated['preferences'] ?? [];
        $notificationsAllowed = (string) ($validated['notifications_allowed'] ?? '1') === '1';

        DB::transaction(function () use ($usuario, $typeIds, $preferences, $notificationsAllowed): void {
            if (Schema::hasTable('notification_user_settings')) {
                $settingId = NotificationUserSetting::query()
                    ->where('usuario_id', $usuario->id)
                    ->value('id') ?? (string) Str::uuid();

                NotificationUserSetting::query()->updateOrCreate(
                    ['usuario_id' => $usuario->id],
                    [
                        'id' => $settingId,
                        'in_app_enabled' => $notificationsAllowed,
                        'email_enabled' => false,
                        'updated_by_usuario_id' => session('user.id') ?: session('user_id'),
                    ],
                );
            }

            foreach ($typeIds as $typeId) {
                $preferenceId = NotificationPreference::query()
                    ->where('usuario_id', $usuario->id)
                    ->where('notification_type_id', $typeId)
                    ->value('id') ?? (string) Str::uuid();

                NotificationPreference::query()->updateOrCreate(
                    [
                        'usuario_id' => $usuario->id,
                        'notification_type_id' => $typeId,
                    ],
                    [
                        'id' => $preferenceId,
                        'in_app_enabled' => (bool) data_get($preferences, $typeId . '.in_app_enabled', false),
                        'email_enabled' => false,
                        'minimum_priority' => (string) (data_get($preferences, $typeId . '.minimum_priority') ?? 'low'),
                    ]
                );
            }
        });

        return redirect()
            ->route('usuarios.show', $usuario->id)
            ->with('success', 'Preferencias de notificaciones actualizadas correctamente.');
    }

    public function toggleEstado(string $id): RedirectResponse
    {
        $usuario = $this->findUsuarioOrFail($id);

        if (!$this->hasEstadoColumn()) {
            return redirect()->route('usuarios.index')->with('error', 'La tabla de usuarios aun no tiene columna de estado. Ejecuta las migraciones pendientes.');
        }

        try {
            $usuario = $this->roleProjection->mutate(function () use ($usuario): Usuario {
                $lockedUsuario = Usuario::query()
                    ->lockForUpdate()
                    ->with(['rol:id,nombre,estado', 'rolesAdicionales:id,nombre,estado'])
                    ->findOrFail($usuario->id);

                $this->adminProtection->assertUserToggleAllowed($lockedUsuario);

                $targetAction = strtoupper((string) $lockedUsuario->estado) === 'ACTIVO' ? 'desactivar' : 'activar';
                $this->assertDirectPermission('usuarios', $targetAction);

                $lockedUsuario->estado = strtoupper((string) $lockedUsuario->estado) === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO';
                $lockedUsuario->save();

                return $lockedUsuario;
            });
        } catch (ValidationException $exception) {
            return redirect()->route('usuarios.index')->with('error', $this->validationMessage($exception));
        }

        if (strtoupper((string) $usuario->estado) === 'INACTIVO') {
            $this->notificationService->emit('usuario_desactivado', [
                'actor_user_id' => session('user.id'),
                'entity_type' => 'usuario',
                'entity_id' => $usuario->id,
                'title' => 'Usuario desactivado',
                'message' => sprintf('El usuario %s fue desactivado.', $usuario->email),
                'target_user_ids' => $this->securityAudience('usuarios', ['administrar']),
                'dedupe_key' => 'usuario_desactivado:' . $usuario->id . ':' . now()->format('YmdHi'),
                'priority' => 'high',
                'category' => 'seguridad',
            ]);
        }

        return redirect()->route('usuarios.index')->with('success', 'Estado del usuario actualizado correctamente.');
    }

    public function editarScope(string $usuarioId): View
    {
        $this->assertDirectPermission('usuarios', 'scope');

        $usuario = $this->findUsuarioOrFail($usuarioId);
        $minas = Mina::query()->orderBy('nombre')->get(['id', 'nombre', 'estado']);
        $scopeIds = $usuario->scopesMina->pluck('mina_id')->all();

        return view('seguridad.usuarios.scope', [
            'usuario' => $usuario,
            'minas' => $minas,
            'scopeIds' => $scopeIds,
        ]);
    }

    public function syncScope(Request $request, string $usuarioId): RedirectResponse
    {
        $this->assertDirectPermission('usuarios', 'scope');

        $usuario = $this->findUsuarioOrFail($usuarioId);

        $validated = $request->validate([
            'mina_ids' => ['nullable', 'array'],
            'mina_ids.*' => ['string', 'size:36', 'exists:minas,id'],
        ]);

        $minaIds = collect($validated['mina_ids'] ?? [])
            ->map(fn (string $id) => trim($id))
            ->filter(fn (string $id) => $id !== '')
            ->unique()
            ->values();

        DB::transaction(function () use ($usuario, $minaIds): void {
            UsuarioMinaScope::query()->where('usuario_id', $usuario->id)->delete();

            if ($minaIds->isEmpty()) {
                return;
            }

            UsuarioMinaScope::query()->insert(
                $minaIds->map(fn (string $minaId) => [
                    'id' => (string) Str::uuid(),
                    'usuario_id' => $usuario->id,
                    'mina_id' => $minaId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all()
            );
        });

        $count = $minaIds->count();
        $message = $count === 0
            ? 'Scope Mina actualizado: 0 minas asignadas. El usuario operará únicamente con acceso local a su mina de adscripción.'
            : "Scope Mina actualizado: {$count} mina(s) asignada(s) correctamente.";

        return redirect()->route('usuarios.show', $usuario->id)->with('success', $message);
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $this->assertDirectPermission('usuarios', 'eliminar');

        if (!$this->isSuperAdmin()) {
            abort(403, 'La eliminación de usuarios está restringida estrictamente al rol SUPERADMIN.');
        }

        $usuario = $this->findUsuarioOrFail($id);

        $currentUserId = (string) (session('user_id') ?: session('user.id') ?: '');
        if ((string) $usuario->id === $currentUserId) {
            return redirect()->route('usuarios.index')->with('error', 'No puedes eliminar tu propia cuenta de usuario.');
        }

        $conflicts = $this->adminProtection->getTransactionalDependencies($usuario);
        if (!empty($conflicts)) {
            return redirect()->route('usuarios.index')->with(
                'error',
                'No se puede eliminar el usuario porque registra actividad histórica en el sistema (' . implode(', ', $conflicts) . '). Para suspender su acceso, desactiva la cuenta.'
            );
        }

        $email = $usuario->email;

        try {
            $this->roleProjection->mutate(function () use ($usuario, $currentUserId): void {
                $locked = Usuario::query()->whereIn('id', [$currentUserId, $usuario->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $actor = $locked->get($currentUserId);
                abort_unless($actor && strtoupper($actor->estado ?? 'ACTIVO') === 'ACTIVO'
                    && PermissionMatrix::userCanDirect($actor, 'usuarios', 'eliminar') && $this->adminProtection->isSuperAdminUser($actor), 403);
                $usuario = $locked->get($usuario->id);
                abort_unless($usuario, 404);
                $this->adminProtection->assertUserDeleteAllowed($usuario);

                if (Schema::hasTable('usuario_roles')) {
                    DB::table('usuario_roles')->where('usuario_id', $usuario->id)->delete();
                }

                if (Schema::hasTable('usuario_mina_scope')) {
                    DB::table('usuario_mina_scope')->where('usuario_id', $usuario->id)->delete();
                }

                if (Schema::hasTable('notification_preferences')) {
                    DB::table('notification_preferences')->where('usuario_id', $usuario->id)->delete();
                }

                if (Schema::hasTable('notification_user_settings')) {
                    DB::table('notification_user_settings')->where('usuario_id', $usuario->id)->delete();
                }

                if (Schema::hasTable('notification_recipients')) {
                    DB::table('notification_recipients')->where('usuario_id', $usuario->id)->delete();
                }

                if (Schema::hasTable('auth_tokens')) {
                    DB::table('auth_tokens')->where('usuario_id', $usuario->id)->delete();
                }

                $usuario->delete();
            });
        } catch (ValidationException $exception) {
            return redirect()->route('usuarios.index')->with('error', $this->validationMessage($exception));
        }

        $this->notificationService->emit('usuario_eliminado', [
            'actor_user_id' => session('user.id'),
            'entity_type' => 'usuario',
            'entity_id' => $usuario->id,
            'title' => 'Usuario eliminado',
            'message' => sprintf('El usuario %s fue eliminado permanentemente por el SUPERADMIN.', $email),
            'target_user_ids' => $this->securityAudience('usuarios', ['administrar']),
            'dedupe_key' => 'usuario_eliminado:' . $usuario->id . ':' . now()->format('YmdHi'),
            'priority' => 'critical',
            'category' => 'seguridad',
        ]);

        return redirect()->route('usuarios.index')->with(
            'success',
            "El usuario {$email} fue eliminado permanentemente. El trabajador asociado ha quedado libre para una nueva vinculación si fuera necesario."
        );
    }

    public function isSuperAdmin(): bool
    {
        $usuario = request()->user();
        return $usuario instanceof Usuario && $this->adminProtection->isSuperAdminUser($usuario);
    }

    private function findUsuarioOrFail(string $id): Usuario
    {
        return Usuario::query()
            ->with([
                'personal:id,dni,nombre_completo,puesto,correo,estado',
                'rol:id,nombre,estado',
                'rolesAdicionales:id,nombre,estado',
                'scopesMina.mina:id,nombre',
            ])
            ->findOrFail($id);
    }

    private function roleBuckets(Collection $roles): array
    {
        $areaKeywords = ['OPERACIONES', 'RRHH', 'BIENESTAR', 'EVALUACIONES', 'ASISTENCIA', 'FALTAS', 'MAN_POWER'];
        $cargoKeywords = ['SUPERVISOR', 'USUARIO', 'COORDINADOR', 'PLANNER', 'ANALISTA', 'JEFE'];

        $roles = $roles->filter(function (Rol $rol): bool {
            return !in_array(strtoupper((string) $rol->nombre), ['ADMIN', 'SUPERADMIN', 'ADMIN_COPIA'], true);
        })->values();

        $areas = $roles->filter(function (Rol $rol) use ($areaKeywords): bool {
            $name = strtoupper((string) $rol->nombre);
            foreach ($areaKeywords as $keyword) {
                if (str_contains($name, $keyword)) {
                    return true;
                }
            }

            return str_starts_with($name, 'AREA_');
        })->values();

        $cargos = $roles->reject(function (Rol $rol) use ($areas, $cargoKeywords): bool {
            if ($areas->contains(fn (Rol $item) => $item->id === $rol->id)) {
                return true;
            }

            $name = strtoupper((string) $rol->nombre);
            if (str_starts_with($name, 'CARGO_')) {
                return false;
            }

            foreach ($cargoKeywords as $keyword) {
                if (str_contains($name, $keyword)) {
                    return false;
                }
            }

            return false;
        })->values();

        return [
            'areas' => $areas,
            'cargos' => $cargos,
        ];
    }

    private function normalizeRoleSelection(array $roleIds): Collection
    {
        return collect($roleIds)
            ->map(fn ($id) => trim((string) $id))
            ->filter(fn (string $id) => $id !== '')
            ->unique()
            ->values();
    }

    private function roleIdsByType(Usuario $usuario, string $type): Collection
    {
        return $this->normalizeRoleSelection(
            $usuario->rolesAdicionales
                ->filter(fn (Rol $rol): bool => ($rol->pivot->tipo ?? null) === $type)
                ->pluck('id')
                ->all()
        );
    }

    private function sameRoleIds(Collection $first, Collection $second): bool
    {
        return $first->sort()->values()->all() === $second->sort()->values()->all();
    }

    private function syncAdditionalRoles(Usuario $usuario, string $primaryRoleId, Collection $areaRoleIds, Collection $cargoRoleIds): void
    {
        if (!Schema::hasTable('usuario_roles')) {
            return;
        }

        $blockedRoleIds = Rol::query()->whereIn('id', $areaRoleIds->merge($cargoRoleIds)->unique())
            ->get(['id', 'nombre', 'permisos'])
            ->reject(fn (Rol $role): bool => RoleManagementService::allowsAdditionalAssignment($role))
            ->pluck('id')
            ->all();
        $existingRoleIds = $usuario->rolesAdicionales()->pluck('roles.id')->all();
        if (array_diff($blockedRoleIds, $existingRoleIds) !== []) {
            throw ValidationException::withMessages(['roles' => 'Los roles administrativos no pueden agregarse como roles adicionales.']);
        }

        $areaRoleIds = $areaRoleIds->reject(fn (string $id) => $id === $primaryRoleId)->values();
        $cargoRoleIds = $cargoRoleIds->reject(fn (string $id) => $id === $primaryRoleId)->values();
        $cargoRoleIds = $cargoRoleIds->diff($areaRoleIds)->values();

        DB::table('usuario_roles')->where('usuario_id', $usuario->id)->delete();

        $rows = $areaRoleIds->map(fn (string $rolId): array => [
            'id' => (string) Str::uuid(),
            'usuario_id' => $usuario->id,
            'rol_id' => $rolId,
            'tipo' => 'area',
            'created_at' => now(),
            'updated_at' => now(),
        ])->merge($cargoRoleIds->map(fn (string $rolId): array => [
            'id' => (string) Str::uuid(),
            'usuario_id' => $usuario->id,
            'rol_id' => $rolId,
            'tipo' => 'cargo',
            'created_at' => now(),
            'updated_at' => now(),
        ]))->all();

        if (!empty($rows)) {
            DB::table('usuario_roles')->insert($rows);
        }
    }

    private function hasEstadoColumn(): bool
    {
        return Schema::hasTable('usuarios') && Schema::hasColumn('usuarios', 'estado');
    }

    private function securityAudience(string $module, array $actions): array
    {
        $query = Usuario::query()
            ->with(['rol:id,nombre,permisos', 'rolesAdicionales:id,nombre,permisos']);

        if ($this->hasEstadoColumn()) {
            $query->where('estado', 'ACTIVO');
        }

        return $query->get()
            ->filter(fn (Usuario $usuario) => PermissionMatrix::userCanDirectAny($usuario, $module, $actions))
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();
    }

    private function validationMessage(ValidationException $exception): string
    {
        return (string) (collect($exception->errors())->flatten()->first() ?: 'No se pudo completar la accion.');
    }

    private function assertDirectPermission(string $module, string $action): void
    {
        abort_unless(
            PermissionMatrix::allowsDirect(session('user.permissions', []), $module, $action),
            403,
            'No tienes permiso para realizar esta accion.'
        );
    }

    private function assertAnyDirectPermission(string $module, array $actions): void
    {
        abort_unless(
            PermissionMatrix::allowsDirectAny(session('user.permissions', []), $module, $actions),
            403,
            'No tienes permiso para realizar esta accion.'
        );
    }
}
