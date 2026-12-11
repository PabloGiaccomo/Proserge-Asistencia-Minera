<?php

namespace App\Support\Rbac;

use App\Models\Usuario;
use App\Modules\Seguridad\Services\SpatieAuthorization;

class PermissionMatrix
{
    private const EXPLICIT_ACTIONS = [
        'epps' => [
            'ver_operaciones', 'preparar_entrega', 'confirmar_entrega',
            'preparar_devolucion', 'confirmar_devolucion', 'ver_evidencia',
            'descargar_constancia', 'gestionar_inventario', 'ajustar_inventario',
            'corregir', 'anular', 'aprobar_excepcion_firma',
        ],
        'evaluaciones' => [
            'ver_todas_evaluaciones',
            'ver_desempeno',
            'evaluar_desempeno',
            'ver_supervisores',
            'evaluar_supervisores',
            'ver_residentes',
            'evaluar_residentes',
            'habilitar_evaluacion_residentes',
            'eliminar',
        ],
    ];

    public static function normalize(mixed $rawPermissions): array
    {
        $matrix = PermissionCatalog::emptyMatrix();

        if (! is_array($rawPermissions)) {
            return $matrix;
        }

        if (isset($rawPermissions['matrix']) && is_array($rawPermissions['matrix'])) {
            $rawPermissions = $rawPermissions['matrix'];
        }

        if (self::isLegacyFlatList($rawPermissions)) {
            return self::applyDerivedPermissions(self::normalizeLegacyList($rawPermissions, $matrix));
        }

        foreach ($rawPermissions as $module => $actions) {
            if (! isset($matrix[$module]) || ! is_array($actions)) {
                continue;
            }

            foreach ($actions as $action => $allowed) {
                if (isset($matrix[$module][$action])) {
                    $matrix[$module][$action] = filter_var($allowed, FILTER_VALIDATE_BOOL);
                }
            }

            if (array_key_exists('dashboards', $matrix[$module])
                && ! array_key_exists('dashboards', $actions)
                && (($matrix[$module]['ver'] ?? false) === true)
            ) {
                $matrix[$module]['dashboards'] = true;
            }

            if (self::hasOperationalPermission($matrix[$module])) {
                if (! array_key_exists('ver', $actions)) {
                    $matrix[$module]['ver'] = true;
                }

                if (array_key_exists('dashboards', $matrix[$module]) && ! array_key_exists('dashboards', $actions)) {
                    $matrix[$module]['dashboards'] = true;
                }
            }

            if ($module === 'logistica' && (($matrix[$module]['ver'] ?? false) === true)) {
                $tabActions = array_values(PermissionCatalog::logisticsTabActions());
                $hasExplicitTabVisibility = collect($tabActions)
                    ->contains(fn (string $tabAction): bool => array_key_exists($tabAction, $actions));

                if (! $hasExplicitTabVisibility) {
                    foreach ($tabActions as $tabAction) {
                        if (array_key_exists($tabAction, $matrix[$module])) {
                            $matrix[$module][$tabAction] = true;
                        }
                    }
                }
            }
        }

        $explicitEpp = $rawPermissions['epps'] ?? [];
        $matrix = self::normalizeLegacyEppGrants($matrix, is_array($explicitEpp) ? $explicitEpp : []);

        return self::applyDerivedPermissions($matrix, $rawPermissions);
    }

    public static function normalizeForRole(?string $roleName, mixed $rawPermissions): array
    {
        $matrix = self::normalize($rawPermissions);

        if (self::isPrivilegedRole($roleName)) {
            return PermissionCatalog::fullAccessMatrix();
        }

        return $matrix;
    }

    public static function normalizeForRoles(array $roles): array
    {
        $matrices = [];
        $hasPrivileged = false;

        foreach (self::activeRoles($roles) as $role) {
            $roleName = is_array($role) ? ($role['nombre'] ?? null) : ($role->nombre ?? null);
            $permissions = is_array($role) ? ($role['permisos'] ?? []) : ($role->permisos ?? []);

            $normalized = self::normalizeForRole(is_string($roleName) ? $roleName : null, $permissions);
            $matrices[] = $normalized;

            if (self::isPrivilegedRole(is_string($roleName) ? $roleName : null)) {
                $hasPrivileged = true;
            }
        }

        if ($hasPrivileged) {
            return PermissionCatalog::fullAccessMatrix();
        }

        return self::mergeMatrices($matrices);
    }

    public static function activeRoleNames(Usuario $usuario): array
    {
        if ($usuario->exists) {
            $usuario->loadMissing(['rol', 'rolesAdicionales']);
        }
        $roles = $usuario->rol ? [$usuario->rol] : [];
        if ($usuario->relationLoaded('rolesAdicionales')) {
            $roles = array_merge($roles, $usuario->rolesAdicionales->all());
        }
        return array_values(array_unique(array_map(
            fn ($role) => strtoupper(trim((string) (is_array($role) ? ($role['nombre'] ?? '') : ($role->nombre ?? '')))),
            self::activeRoles($roles))));
    }

    private static function activeRoles(array $roles): array
    {
        $active = [];
        foreach ($roles as $role) {
            if ($role instanceof \App\Models\Rol && $role->exists
                && (!array_key_exists('estado', $role->getAttributes()) || !array_key_exists('permisos', $role->getAttributes()))) {
                $role = $role->fresh();
                if (!$role) {
                    continue;
                }
            }
            $state = is_array($role) ? ($role['estado'] ?? 'ACTIVO') : ($role->estado ?? 'ACTIVO');
            if (strtoupper(trim((string) $state)) !== 'ACTIVO') {
                continue;
            }
            $active[] = $role;
        }

        return $active;
    }

    public static function effectivePermissions(?Usuario $usuario): array
    {
        if (! $usuario) {
            return PermissionCatalog::emptyMatrix();
        }

        if ($usuario->exists) {
            $usuario->loadMissing(['rol', 'rolesAdicionales']);
        }

        $roles = [];
        if ($usuario->rol) {
            $roles[] = $usuario->rol;
        }

        if ($usuario->relationLoaded('rolesAdicionales')) {
            foreach ($usuario->rolesAdicionales as $rol) {
                $roles[] = $rol;
            }
        }

        if (empty($roles)) {
            return self::normalize(session('user.permissions', []));
        }

        return self::forUserRoles($usuario, $roles);
    }

    public static function forUserRoles(Usuario $usuario, array $roles): array
    {
        $legacy = self::normalizeForRoles($roles);

        return config('permission.proserge_authorization')
            ? app(SpatieAuthorization::class)->resolve($usuario, $legacy)
            : $legacy;
    }

    public static function allows(mixed $rawPermissions, string $module, string $action = 'ver'): bool
    {
        $matrix = self::normalize($rawPermissions);

        if (self::hasExplicitPermission($rawPermissions, $module, $action)) {
            return $matrix[$module][$action] ?? false;
        }

        if (self::matrixAllows($matrix, $module, $action)) {
            return true;
        }

        foreach (self::fallbackPermissionChecks($module, $action) as [$fallbackModule, $fallbackAction]) {
            if (self::matrixAllows($matrix, $fallbackModule, $fallbackAction)) {
                return true;
            }
        }

        return false;
    }

    public static function allowsDirect(mixed $rawPermissions, string $module, string $action = 'ver'): bool
    {
        $matrix = self::normalize($rawPermissions);

        if (($matrix[$module][$action] ?? false) === true) {
            return true;
        }

        return ! self::hasExplicitPermission($rawPermissions, $module, $action)
            && $action !== 'administrar'
            && ! self::requiresExplicitGrant($module, $action)
            && (($matrix[$module]['administrar'] ?? false) === true);
    }

    public static function allowsDirectAny(mixed $rawPermissions, string $module, array $actions): bool
    {
        foreach ($actions as $action) {
            if (self::allowsDirect($rawPermissions, $module, $action)) {
                return true;
            }
        }

        return false;
    }

    public static function allowsAny(mixed $rawPermissions, string $module, array $actions): bool
    {
        foreach ($actions as $action) {
            if (self::allows($rawPermissions, $module, $action)) {
                return true;
            }
        }

        return false;
    }

    public static function userCan(?Usuario $usuario, string $module, string $action = 'ver'): bool
    {
        if (! $usuario) {
            return false;
        }

        return self::allows(self::effectivePermissions($usuario), $module, $action);
    }

    public static function userCanDirect(?Usuario $usuario, string $module, string $action = 'ver'): bool
    {
        if (! $usuario) {
            return false;
        }

        return self::allowsDirect(self::effectivePermissions($usuario), $module, $action);
    }

    public static function userCanAny(?Usuario $usuario, string $module, array $actions): bool
    {
        if (! $usuario) {
            return false;
        }

        return self::allowsAny(self::effectivePermissions($usuario), $module, $actions);
    }

    public static function userCanDirectAny(?Usuario $usuario, string $module, array $actions): bool
    {
        if (! $usuario) {
            return false;
        }

        return self::allowsDirectAny(self::effectivePermissions($usuario), $module, $actions);
    }

    private static function matrixAllows(array $matrix, string $module, string $action): bool
    {
        if (! isset($matrix[$module][$action])) {
            return false;
        }

        return $matrix[$module][$action] === true
            || ($action !== 'administrar'
                && ! self::requiresExplicitGrant($module, $action)
                && ($matrix[$module]['administrar'] ?? false) === true);
    }

    private static function hasExplicitPermission(mixed $rawPermissions, string $module, string $action): bool
    {
        if (! is_array($rawPermissions)) {
            return false;
        }

        $permissions = $rawPermissions['matrix'] ?? $rawPermissions;

        return is_array($permissions) && isset($permissions[$module])
            && is_array($permissions[$module]) && array_key_exists($action, $permissions[$module]);
    }

    private static function applyDerivedPermissions(array $matrix, array $explicit = []): array
    {
        if (($matrix['logistica']['ver_logistica_entregas'] ?? false) === true
            && ! self::hasExplicitPermission($explicit, 'epps', 'ver')) {
            $matrix['epps']['ver'] = true;
        }

        return $matrix;
    }

    private static function requiresExplicitGrant(string $module, string $action): bool
    {
        return in_array($action, self::EXPLICIT_ACTIONS[$module] ?? [], true);
    }

    private static function fallbackPermissionChecks(string $module, string $action): array
    {
        if ($module === 'epps' && self::requiresExplicitGrant($module, $action)) {
            return [];
        }

        $checks = [];

        foreach (self::fallbackActionsFor($action) as $fallbackAction) {
            if ($fallbackAction !== $action) {
                $checks[] = [$module, $fallbackAction];
            }
        }

        $parentModule = self::parentModuleFor($module);
        if ($parentModule !== null) {
            $checks[] = [$parentModule, $action];

            foreach (self::fallbackActionsFor($action) as $fallbackAction) {
                $checks[] = [$parentModule, $fallbackAction];
            }
        }

        foreach (self::relatedModulesFor($module) as $relatedModule) {
            $checks[] = [$relatedModule, $action];

            foreach (self::fallbackActionsFor($action) as $fallbackAction) {
                $checks[] = [$relatedModule, $fallbackAction];
            }
        }

        return collect($checks)
            ->unique(fn (array $check) => $check[0].'.'.$check[1])
            ->values()
            ->all();
    }

    private static function parentModuleFor(string $module): ?string
    {
        return match ($module) {
            'personal_ingresos',
            'personal_documentos',
            'personal_contratos',
            'vencimientos',
            'personal_vencimientos',
            'personal_puestos',
            'personal_lista_negra',
            'habilitacion_minera' => 'personal',
            'transportes' => 'rq_mina',
            default => null,
        };
    }

    private static function relatedModulesFor(string $module): array
    {
        return match ($module) {
            'vencimientos' => ['personal_vencimientos'],
            'personal_vencimientos' => ['vencimientos'],
            'logistica' => ['epps', 'herramientas', 'transportes'],
            'epps',
            'herramientas',
            'transportes' => ['logistica'],
            default => [],
        };
    }

    private static function fallbackActionsFor(string $action): array
    {
        return match ($action) {
            'ver', 'dashboards', 'descargar' => ['ver'],
            'ver_detalle',
            'ver_ingresos',
            'ver_ficha',
            'ver_documentos',
            'ver_contratos',
            'ver_motivo',
            'ver_datos_sensibles',
            'editar_datos_contrato',
            'exportar_excel',
            'importar_master_general',
            'activar_trabajador',
            'cesar_trabajador',
            'descargar_documentos',
            'descargar_formato_contrato',
            'subir_contrato_firmado',
            'gestionar_lista_negra',
            'gestionar_puestos',
            'eliminar' => [$action],
            'activar',
            'desactivar',
            'rechazar',
            'crear',
            'editar',
            'actualizar',
            'registrar',
            'programar',
            'completar',
            'entregar',
            'recepcionar',
            'devolver',
            'sincronizar',
            'comunicar',
            'desasignar',
            'convalidar',
            'subir',
            'enviar',
            'duplicar',
            'corregir',
            'reabrir',
            'scope' => [$action, 'actualizar', 'editar'],
            'renovar',
            'regularizar',
            'reingresar',
            'anular',
            'cerrar',
            'marcar_no_aplica',
            'observar',
            'aprobar' => [$action, 'actualizar', 'aprobar'],
            'administrar' => ['administrar'],
            default => [$action, 'actualizar'],
        };
    }

    private static function mergeMatrices(array $matrices): array
    {
        $merged = PermissionCatalog::emptyMatrix();

        foreach ($matrices as $matrix) {
            $normalized = self::normalize($matrix);
            foreach ($merged as $module => $actions) {
                foreach ($actions as $action => $value) {
                    if (($normalized[$module][$action] ?? false) === true) {
                        $merged[$module][$action] = true;
                    }
                }
            }
        }

        return $merged;
    }

    private static function isLegacyFlatList(array $rawPermissions): bool
    {
        return array_is_list($rawPermissions);
    }

    private static function normalizeLegacyList(array $rawPermissions, array $matrix): array
    {
        $explicitEpp = [];

        foreach ($rawPermissions as $permission) {
            if (! is_string($permission) || trim($permission) === '') {
                continue;
            }

            $permission = trim($permission);
            if ($permission === '*') {
                return PermissionCatalog::fullAccessMatrix();
            }

            [$module, $legacyAction] = array_pad(explode('.', $permission, 2), 2, null);

            $module = self::normalizeModule((string) $module);
            if (! isset($matrix[$module]) || $legacyAction === null) {
                continue;
            }

            foreach (self::mapLegacyAction($legacyAction) as $mappedAction) {
                if (isset($matrix[$module][$mappedAction])) {
                    $matrix[$module][$mappedAction] = true;
                    if ($module === 'epps') {
                        $explicitEpp[$mappedAction] = true;
                    }
                }
            }
        }

        return self::normalizeLegacyEppGrants($matrix, $explicitEpp);
    }

    private static function normalizeModule(string $module): string
    {
        return match ($module) {
            'rq_mina' => 'rq_mina',
            'rq_proserge' => 'rq_proserge',
            default => $module,
        };
    }

    /**
     * Only explicit historical EPP grants migrate to operation capabilities.
     * Logistics/tab permissions never migrate. A persisted explicit false wins;
     * repeated normalization is idempotent. Witness approval always needs its
     * own grant (or a privileged role), never a legacy write/admin grant.
     * The source is the input payload, never the matrix where view permission
     * may already have been derived from an unrelated operation capability.
     */
    private static function normalizeLegacyEppGrants(array $matrix, array $explicit): array
    {
        $mapping = [
            'ver' => ['ver_operaciones'],
            'registrar' => ['preparar_entrega', 'confirmar_entrega'],
            'devolver' => ['preparar_devolucion', 'confirmar_devolucion'],
            'editar' => ['corregir'],
            'actualizar' => ['corregir'],
            'eliminar' => ['anular'],
            'configurar' => ['gestionar_inventario'],
            'administrar' => array_diff(self::EXPLICIT_ACTIONS['epps'], ['aprobar_excepcion_firma']),
        ];

        foreach ($mapping as $legacy => $actions) {
            if (! filter_var($explicit[$legacy] ?? false, FILTER_VALIDATE_BOOL)) {
                continue;
            }
            foreach ($actions as $action) {
                if (! array_key_exists($action, $explicit)) {
                    $matrix['epps'][$action] = true;
                }
            }
        }

        return $matrix;
    }

    private static function mapLegacyAction(string $legacyAction): array
    {
        return match ($legacyAction) {
            'read' => ['ver'],
            'write' => [
                'crear',
                'editar',
                'actualizar',
                'importar',
                'exportar',
                'configurar',
                'registrar',
                'programar',
                'asignar',
                'desasignar',
                'completar',
                'entregar',
                'recepcionar',
                'devolver',
                'subir',
                'enviar',
                'duplicar',
                'corregir',
                'reabrir',
                'renovar',
                'regularizar',
                'reingresar',
                'anular',
                'cerrar',
                'marcar_no_aplica',
                'observar',
                'aprobar',
                'comunicar',
                'convalidar',
            ],
            'manage', 'admin' => ['administrar'],
            default => [],
        };
    }

    private static function isEmptyMatrix(array $matrix): bool
    {
        foreach ($matrix as $actions) {
            foreach ($actions as $allowed) {
                if ($allowed === true) {
                    return false;
                }
            }
        }

        return true;
    }

    private static function hasOperationalPermission(array $actions): bool
    {
        foreach ($actions as $action => $allowed) {
            if ($action !== 'ver' && $action !== 'dashboards' && $allowed === true) {
                return true;
            }
        }

        return false;
    }

    private static function isPrivilegedRole(?string $roleName): bool
    {
        return in_array(strtoupper(trim((string) $roleName)), ['ADMIN', 'SUPERADMIN'], true);
    }
}
