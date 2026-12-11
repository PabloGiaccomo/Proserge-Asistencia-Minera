<?php

namespace App\Modules\System\Services;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Scoped]
class CompanyAppearance
{
    private const DEFAULTS = [
        'nombre' => 'Proserge', 'subtitulo' => 'Asistencia Minera', 'acento_claro' => '#19D3C5',
        'acento_oscuro' => '#63E6DC', 'barra' => '#0A223D', 'logo_hash' => null, 'logo_mime' => null,
    ];

    private ?array $current = null;

    public function current(): array
    {
        try {
            return $this->current ??= Schema::hasTable('company_appearance')
                ? ((array) DB::table('company_appearance')->where('id', 1)->first(array_keys(self::DEFAULTS))) + self::DEFAULTS
                : self::DEFAULTS;
        } catch (QueryException) {
            return $this->current = self::DEFAULTS;
        }
    }

    public function update(string $actorId, array $data, ?UploadedFile $logo, bool $removeLogo): void
    {
        $changes = [
            'nombre' => $data['nombre'], 'subtitulo' => $data['subtitulo'],
            'acento_claro' => strtoupper($data['acento_claro']), 'acento_oscuro' => strtoupper($data['acento_oscuro']),
            'barra' => strtoupper($data['barra']),
        ];
        if ($logo) {
            $bytes = $logo->get();
            $changes += ['logo_hash' => hash('sha256', $bytes), 'logo_mime' => $logo->getMimeType(), 'logo_data' => base64_encode($bytes)];
        } elseif ($removeLogo) {
            $changes += ['logo_hash' => null, 'logo_mime' => null, 'logo_data' => null];
        }

        DB::transaction(function () use ($actorId, $changes): void {
            $scope = DB::table('company_appearance')->where('id', 1);
            $before = (array) (clone $scope)->lockForUpdate()->first(array_keys(self::DEFAULTS));
            $after = array_replace($before, array_intersect_key($changes, self::DEFAULTS));
            if ($before !== $after) {
                $scope->update($changes);
                DB::table('company_appearance_events')->insert([
                    'actor_id' => $actorId, 'antes' => json_encode($before, JSON_THROW_ON_ERROR),
                    'despues' => json_encode($after, JSON_THROW_ON_ERROR), 'created_at' => now(),
                ]);
            }
        });
        $this->current = null;
    }

    public function foreground(string $color): string
    {
        $channels = array_map(static function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($color, 1), 2));
        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        return $luminance >= 0.179 ? '#000000' : '#FFFFFF';
    }
}
