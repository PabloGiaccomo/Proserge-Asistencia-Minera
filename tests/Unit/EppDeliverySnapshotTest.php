<?php

namespace Tests\Unit;

use App\Models\EppEntrega;
use App\Modules\Epps\Support\EppDeliverySnapshot;
use PHPUnit\Framework\TestCase;

class EppDeliverySnapshotTest extends TestCase
{
    public function test_only_absent_null_destination_columns_are_backward_compatible(): void
    {
        $delivery = new EppEntrega(['id' => 'source', 'cantidad' => 3, 'mina_destino_id' => null, 'mina_destino_nombre_snapshot' => null]);
        $snapshot = $delivery->getAttributes();
        unset($snapshot['mina_destino_id'], $snapshot['mina_destino_nombre_snapshot']);
        $this->assertTrue(EppDeliverySnapshot::matches($delivery, $snapshot));
        $delivery->mina_destino_id = 'new-destination';
        $this->assertFalse(EppDeliverySnapshot::matches($delivery, $snapshot));
        $delivery->mina_destino_id = null;
        $delivery->cantidad = 2;
        $this->assertFalse(EppDeliverySnapshot::matches($delivery, $snapshot));
    }
}
