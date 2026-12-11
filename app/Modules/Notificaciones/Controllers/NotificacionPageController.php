<?php

namespace App\Modules\Notificaciones\Controllers;

use App\Http\Controllers\Controller;
use App\Models\NotificationRecipient;
use App\Models\PersonalFicha;
use App\Models\Usuario;
use App\Modules\Notificaciones\Policies\NotificacionesPolicy;
use App\Modules\Notificaciones\Services\NotificationInboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class NotificacionPageController extends Controller
{
    public function __construct(private readonly NotificationInboxService $inbox, private readonly NotificacionesPolicy $policy) {}

    public function index(Request $request): RedirectResponse
    {
        if (! $this->notificationTablesReady()) {
            return redirect()->route('inicio')->with('error', 'Debes crear las tablas de notificaciones antes de abrir la bandeja.');
        }

        $userId = (string) session('user.id', '');
        abort_if($userId === '', 401);

        return redirect()
            ->route('inicio', ['open_notifications' => 1] + $request->query())
            ->with('info', 'Bandeja de notificaciones abierta.');
    }

    public function count(Request $request): JsonResponse
    {
        if (! $this->notificationTablesReady()) {
            return response()->json(['count' => 0]);
        }

        $userId = (string) session('user.id', '');
        if ($userId === '') {
            return response()->json(['count' => 0]);
        }

        return response()->json(['count' => $this->inbox->unreadCount($userId)]);
    }

    public function markRead(Request $request, string $recipientId): RedirectResponse|JsonResponse
    {
        if (! $this->notificationTablesReady()) {
            return $this->notificationErrorResponse($request, 'No existen tablas de notificaciones en la base de datos.');
        }

        $recipient = $this->findRecipientForCurrentUser($recipientId);
        $this->inbox->markAsRead($recipient);

        return $this->notificationSuccessResponse($request, 'Notificacion marcada como leida.');
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        if (! $this->notificationTablesReady()) {
            return $this->notificationErrorResponse($request, 'No existen tablas de notificaciones en la base de datos.');
        }

        $userId = (string) session('user.id', '');
        abort_if($userId === '', 401);

        $updated = $this->inbox->markAllAsRead($userId);

        return $this->notificationSuccessResponse($request, sprintf('Se marcaron %d notificaciones como leidas.', $updated), [
            'updated' => $updated,
        ]);
    }

    public function archive(Request $request, string $recipientId): RedirectResponse|JsonResponse
    {
        if (! $this->notificationTablesReady()) {
            return $this->notificationErrorResponse($request, 'No existen tablas de notificaciones en la base de datos.');
        }

        $recipient = $this->findRecipientForCurrentUser($recipientId);
        $this->inbox->archive($recipient);

        return $this->notificationSuccessResponse($request, 'Notificacion archivada.');
    }

    public function openAction(string $recipientId): RedirectResponse
    {
        if (! $this->notificationTablesReady()) {
            return redirect()->route('inicio')->with('error', 'No existen tablas de notificaciones en la base de datos.');
        }

        $recipient = $this->findRecipientForCurrentUser($recipientId, 'ver');

        $route = $this->resolveActionRoute($recipient);

        if (! $route) {
            return redirect()->route('notificaciones.index');
        }

        return redirect($route);
    }

    private function findRecipientForCurrentUser(string $recipientId, string $action = 'actualizar'): NotificationRecipient
    {
        $userId = (string) session('user.id', '');
        abort_if($userId === '', 401);

        $recipient = $this->inbox->findForUser($userId, $recipientId, $action);
        abort_if(! $recipient, 404);

        return $recipient;
    }

    private function resolveActionRoute(NotificationRecipient $recipient): ?string
    {
        $event = $recipient->event;
        $route = (string) ($event?->action_route ?? '');
        $title = mb_strtolower((string) ($event?->title ?? ''));
        $label = mb_strtolower((string) ($event?->action_label ?? ''));
        $payload = is_array($event?->payload ?? null) ? $event->payload : [];

        if ($event?->type?->code === 'personal_ficha_aprobada_falta_contrato') {
            $personalId = (string) ($payload['personal_id'] ?? $event->entity_id ?? '');

            return $personalId !== '' ? route('personal.contrato-datos.edit', $personalId) : null;
        }

        $looksLikeFichaReview = $event?->entity_type === PersonalFicha::class
            || str_contains($route, '/personal/fichas/')
            || str_contains($label, 'revisar ficha')
            || str_contains($title, 'ficha');

        if ($looksLikeFichaReview) {
            $fichaId = $this->resolveFichaIdFromNotification($event?->entity_id, $route, $payload);
            if ($fichaId) {
                return route('personal.fichas.review', $fichaId);
            }
        }

        if ($route === '') {
            return null;
        }

        return str_replace('/revision', '/revisar', $route);
    }

    private function resolveFichaIdFromNotification(?string $entityId, string $route, array $payload): ?string
    {
        if (filled($entityId) && PersonalFicha::query()->whereKey((string) $entityId)->exists()) {
            return (string) $entityId;
        }

        if ($route !== '' && preg_match('#/personal/fichas/([^/]+)#', $route, $matches) === 1) {
            $routeFichaId = (string) ($matches[1] ?? '');
            if ($routeFichaId !== '' && PersonalFicha::query()->whereKey($routeFichaId)->exists()) {
                return $routeFichaId;
            }
        }

        $payloadFichaId = (string) ($payload['ficha_id'] ?? '');
        if ($payloadFichaId !== '' && PersonalFicha::query()->whereKey($payloadFichaId)->exists()) {
            return $payloadFichaId;
        }

        $personalId = (string) ($payload['personal_id'] ?? '');
        if ($personalId !== '') {
            return PersonalFicha::query()
                ->where('personal_id', $personalId)
                ->orderByDesc('created_at')
                ->value('id');
        }

        return null;
    }

    private function notificationTablesReady(): bool
    {
        return Schema::hasTable('notification_types')
            && Schema::hasTable('notification_events')
            && Schema::hasTable('notification_recipients');
    }

    public function poll(Request $request): JsonResponse
    {
        if (! $this->notificationTablesReady()) {
            Log::warning('notificaciones.poll_tables_not_ready', [
                'session_user_id' => session('user.id'),
            ]);

            return response()->json([
                'ok' => false,
                'error' => 'NOTIFICATION_TABLES_NOT_READY',
                'count' => 0,
                'items' => [],
                'timestamp' => now()->timestamp,
            ], 200);
        }

        $userId = (string) session('user.id', '');
        if ($userId === '') {
            Log::warning('notificaciones.poll_missing_session_user', [
                'session_user' => session('user'),
                'session_user_id' => session('user_id'),
            ]);

            return response()->json([
                'ok' => false,
                'error' => 'SESSION_USER_NOT_FOUND',
                'message' => 'No hay usuario en sesion',
                'count' => 0,
                'items' => [],
                'timestamp' => now()->timestamp,
            ], 401);
        }

        $limit = max(1, min(20, (int) $request->integer('limit', 10)));

        $snapshot = $this->inbox->headerSnapshot($userId, $limit);
        $notifications = $snapshot['items'];
        $count = $snapshot['count'];
        $user = $request->user();
        $canUpdate = $user instanceof Usuario && $this->policy->canUse($user, 'actualizar');

        $items = $notifications->map(function (NotificationRecipient $recipient) use ($canUpdate): array {
            $event = $recipient->event;

            return [
                'id' => (string) $recipient->id,
                'title' => (string) ($event?->title ?? ''),
                'message' => (string) ($event?->message ?? ''),
                'module' => (string) ($event?->module ?? ''),
                'priority' => (string) ($event?->priority ?? 'medium'),
                'status' => (string) $recipient->status,
                'created_at' => $recipient->created_at?->toIso8601String(),
                'occurred_at' => $event?->occurred_at?->toIso8601String(),
                'action_label' => (string) ($event?->action_label ?? 'Abrir'),
                'action_url' => ! empty($event?->action_route) ? route('notificaciones.action', $recipient->id) : null,
                'mark_read_url' => $canUpdate ? route('notificaciones.mark-read', $recipient->id) : null,
                'archive_url' => $canUpdate ? route('notificaciones.archive', $recipient->id) : null,
            ];
        })->values()->all();

        Log::info('notificaciones.poll_success', [
            'session_user_id' => $userId,
            'unread_count' => $count,
            'items_count' => count($items),
            'item_ids' => array_map(static fn (array $item): string => (string) ($item['id'] ?? ''), $items),
        ]);

        return response()->json([
            'ok' => true,
            'count' => $count,
            'items' => $items,
            'can_update' => $canUpdate,
            'timestamp' => now()->timestamp,
        ]);
    }

    private function notificationSuccessResponse(Request $request, string $message, array $extra = []): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                ...$extra,
            ]);
        }

        return back()->with('success', $message);
    }

    private function notificationErrorResponse(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => false,
                'error' => $message,
            ], 422);
        }

        return back()->with('error', $message);
    }
}
