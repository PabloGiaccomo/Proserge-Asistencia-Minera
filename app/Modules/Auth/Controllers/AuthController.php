<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuthToken;
use App\Models\Usuario;
use App\Modules\Auth\Services\LoginAttemptLimiter;
use App\Support\Rbac\PermissionMatrix;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request, LoginAttemptLimiter $attempts)
    {
        $payload = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $retryAfter = $attempts->retryAfter($payload['email'], $request->ip());
        if ($retryAfter > 0) {
            return ApiResponse::error(
                message: 'Demasiados intentos. Espera antes de volver a intentar.',
                code: 'AUTH_TOO_MANY_ATTEMPTS',
                detail: ['retry_after' => $retryAfter],
                status: 429,
            )->header('Retry-After', (string) $retryAfter);
        }

        $usuario = Usuario::query()
            ->with(['rol:id,nombre,estado,permisos', 'rolesAdicionales:id,nombre,estado,permisos'])
            ->where('email', $payload['email'])
            ->first();

        if (!$usuario || strtoupper((string) ($usuario->estado ?? 'ACTIVO')) !== 'ACTIVO' || !Hash::check($payload['password'], $usuario->password)) {
            $attempts->failed($payload['email'], $request->ip());

            return ApiResponse::error(
                message: 'Credenciales invalidas',
                code: 'AUTH_INVALID_CREDENTIALS',
                status: 401,
            );
        }

        $plainToken = Str::random(80);

        AuthToken::query()->create([
            'id' => (string) Str::uuid(),
            'usuario_id' => $usuario->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addHours(12),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
        $attempts->succeeded($payload['email'], $request->ip());

        return ApiResponse::success(
            data: [
                'access_token' => $plainToken,
                'token_type' => 'Bearer',
                'expires_at' => now()->addHours(12)->toIso8601String(),
                'usuario' => $this->buildUserPayload($usuario),
            ],
            message: 'Login exitoso',
            code: 'AUTH_LOGIN_OK',
        );
    }

    public function me(Request $request)
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        return ApiResponse::success(
            data: $this->buildUserPayload($usuario),
            message: 'Perfil obtenido',
            code: 'AUTH_ME_OK',
        );
    }

    private function buildUserPayload(Usuario $usuario): array
    {
        $usuario->loadMissing(['rol:id,nombre,estado,permisos', 'rolesAdicionales:id,nombre,estado,permisos', 'scopesMina:usuario_id,mina_id']);

        $roles = collect([$usuario->rol])
            ->merge($usuario->rolesAdicionales)
            ->filter()
            ->unique('id')
            ->values();

        return [
            'id' => $usuario->id,
            'email' => $usuario->email,
            'rol' => [
                'id' => $usuario->rol?->id,
                'nombre' => $usuario->rol?->nombre,
                'permisos' => PermissionMatrix::normalizeForRole($usuario->rol?->nombre, $usuario->rol?->permisos ?? []),
            ],
            'roles' => $roles->map(fn ($rol) => [
                'id' => $rol->id,
                'nombre' => $rol->nombre,
            ])->values(),
            'permisos_efectivos' => PermissionMatrix::forUserRoles($usuario, $roles->all()),
            'scope_minas' => $usuario->scopesMina->pluck('mina_id')->values(),
        ];
    }
}
