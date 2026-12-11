<?php

namespace App\Modules\Epps\Support;

use App\Models\EppEntrega;

final class EppDeliverySnapshot
{
    public static function matches(EppEntrega $delivery, array $snapshot): bool
    {
        $current = $delivery->getAttributes();
        // Pre-destination reviews do not contain the two additive nullable fields.
        // Only absent NULL fields are compatible; a recorded destination still invalidates review.
        foreach (['mina_destino_id', 'mina_destino_nombre_snapshot'] as $column) {
            if (! array_key_exists($column, $snapshot) && ($current[$column] ?? null) === null) {
                unset($current[$column]);
            }
        }

        return EppCanonicalPayload::json($current) === EppCanonicalPayload::json($snapshot);
    }
}
