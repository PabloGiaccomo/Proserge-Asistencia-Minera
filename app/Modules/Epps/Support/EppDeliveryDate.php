<?php

namespace App\Modules\Epps\Support;

use Carbon\CarbonImmutable;

final class EppDeliveryDate
{
    public static function fromSignedLine(array $payload, array $line): ?CarbonImmutable
    {
        if (($payload['origin'] ?? null) !== 'ENTREGAS_CAMBIOS' || ($payload['type'] ?? null) !== 'ENTREGA') {
            return null;
        }

        $date = $line['delivery_input']['fecha_entrega'] ?? $payload['date'] ?? null;

        return $date ? CarbonImmutable::parse($date) : null;
    }
}
