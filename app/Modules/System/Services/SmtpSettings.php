<?php

namespace App\Modules\System\Services;

use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use JsonException;
use RuntimeException;
use Throwable;

class SmtpSettings
{
    public function status(): array
    {
        $row = $this->record();
        $draft = $this->decode($row?->draft);

        return [
            'fields' => Arr::except($draft, ['password']),
            'has_password' => filled($draft['password'] ?? null),
            'has_draft' => $draft !== [],
            'active' => $this->activeSettings($row) !== [],
            'pending' => $row?->draft !== $row?->active,
        ];
    }

    public function save(string $actorId, array $data): void
    {
        $data['host'] = strtolower($data['host']);
        $this->assertApprovedHost($data['host']);

        DB::transaction(function () use ($data, $actorId): void {
            $scope = DB::table('system_smtp')->where('id', 1);
            $row = (clone $scope)->lockForUpdate()->first();
            $draft = $this->decode($row->draft);
            $data['password'] = $data['password'] ?? $draft['password'] ?? null;
            if ($data !== $draft) {
                $scope->update(['draft' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR))]);
                $this->audit($actorId, 'GUARDADO');
            }
        });
    }

    public function testAndActivate(string $actorId): void
    {
        $row = $this->record();
        $draft = $this->decode($row?->draft);
        $recipient = (string) config('mail.smtp_test_recipient');
        if ($draft === [] || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['smtp' => 'Guarda la configuración y define el destinatario de prueba del ambiente.']);
        }
        $this->assertApprovedHost($draft['host']);

        try {
            $sent = $this->build($draft)->raw('Prueba de configuración SMTP de Proserge.', fn ($message) => $message->to($recipient)->subject('Prueba SMTP'));
            if ($sent === null) {
                throw new RuntimeException('El envío fue cancelado.');
            }
        } catch (Throwable) {
            $this->audit($actorId, 'PRUEBA_FALLIDA');
            throw ValidationException::withMessages(['smtp' => 'No se pudo entregar el correo de prueba. Revisa el servidor, puerto y credenciales.']);
        }

        DB::transaction(function () use ($row, $actorId): void {
            $scope = DB::table('system_smtp')->where('id', 1);
            $current = (clone $scope)->lockForUpdate()->value('draft');
            if ($current !== $row->draft) {
                throw ValidationException::withMessages(['smtp' => 'La configuración cambió durante la prueba. Vuelve a probarla.']);
            }
            $scope->update(['active' => $current]);
            $this->audit($actorId, 'ACTIVADO');
        });
    }

    public function ready(): bool
    {
        return $this->activeSettings($this->record()) !== [] || ! in_array(config('mail.default', 'log'), ['log', 'array'], true);
    }

    public function mailer(): Mailer
    {
        $active = $this->activeSettings($this->record());

        return $active === [] ? Mail::mailer() : $this->build($active);
    }

    private function build(array $settings): Mailer
    {
        $mailer = app('mail.manager')->build(Arr::only($settings, ['host', 'port', 'scheme', 'username', 'password']) + [
            'transport' => 'smtp', 'timeout' => 8, 'require_tls' => true,
        ]);
        $mailer->alwaysFrom($settings['from_address'], $settings['from_name']);

        return $mailer;
    }

    private function record(): ?object
    {
        return Schema::hasTable('system_smtp') ? DB::table('system_smtp')->where('id', 1)->first() : null;
    }

    private function activeSettings(?object $row): array
    {
        $settings = $this->decode($row?->active);

        return $this->approvedHost($settings['host'] ?? '') ? $settings : [];
    }

    private function assertApprovedHost(string $host): void
    {
        if (! $this->approvedHost($host)) {
            throw ValidationException::withMessages(['host' => 'El servidor SMTP no está aprobado en la configuración del ambiente.']);
        }
    }

    private function approvedHost(string $host): bool
    {
        return $host !== '' && in_array($host, config('mail.approved_smtp_hosts', []), true);
    }

    private function decode(?string $value): array
    {
        try {
            return $value === null ? [] : json_decode(Crypt::decryptString($value), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return [];
        }
    }

    private function audit(string $actorId, string $action): void
    {
        DB::table('system_smtp_events')->insert(['actor_id' => $actorId, 'accion' => $action, 'created_at' => now()]);
    }
}
