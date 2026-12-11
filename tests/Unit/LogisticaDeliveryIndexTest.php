<?php

namespace Tests\Unit;

use App\Models\EppEntrega;
use App\Models\Mina;
use App\Models\Personal;
use App\Models\PersonalMina;
use App\Modules\Logistica\Services\LogisticaDashboardService;
use Carbon\Carbon;
use Tests\TestCase;

class LogisticaDeliveryIndexTest extends TestCase
{
    public function test_projections_preserve_latest_variant_ties_coverage_and_missing_workers(): void
    {
        Carbon::setTestNow('2026-11-25 12:00:00');
        try {
            $workers = collect([$this->worker('worker-a'), $this->worker('worker-b'), $this->worker('worker-c')]);
            $catalog = collect([
                $this->item('combined', ['epp-a', 'epp-b']),
                $this->item('overlap', ['epp-b']),
                $this->item('empty', []),
            ]);
            $deliveries = collect([
                $this->delivery('old', 'worker-a', 'epp-a', '2026-10-01', '2027-01-01'),
                $this->delivery('tie-first', 'worker-a', 'epp-b', '2026-11-20', '2026-11-01'),
                $this->delivery('tie-second', 'worker-a', 'epp-a', '2026-11-20', '2027-01-01'),
                $this->delivery('consumed', 'worker-b', 'epp-b', '2026-11-21', null),
            ]);
            $service = app(LogisticaDashboardService::class);
            $index = $this->project($service, 'indexActiveDeliveries', [$deliveries, $catalog]);
            self::assertSame($deliveries[1], $index['workers']['worker-a']['combined'], 'The index must retain the original first model on tied dates.');
            self::assertSame($deliveries[1], $index['items']['overlap']['worker-a']);
            $rows = $this->project($service, 'workerEppRows', [$workers, $catalog, $deliveries, ['epp_estado' => []]])->keyBy('personal_id');
            self::assertSame('VENCIDO', $rows['worker-a']['items']['combined']['estado']);
            self::assertSame('VENCIDO', $rows['worker-a']['items']['overlap']['estado']);
            self::assertSame('ENTREGADO', $rows['worker-b']['items']['combined']['estado']);
            self::assertSame('SIN_STOCK', $rows['worker-c']['items']['combined']['estado']);
            self::assertSame('01/11/2026', $rows['worker-a']['proximo_vencimiento']);
            self::assertSame(7.5, $rows['worker-c']['costo_pendiente']);
            $filtered = $this->project($service, 'workerEppRows', [$workers, $catalog, $deliveries, ['epp_estado' => ['VENCIDO']]]);
            self::assertSame(['worker-a'], $filtered->pluck('personal_id')->all());

            $coverage = $this->project($service, 'coverageByItem', [$catalog, $workers, $deliveries]);
            $requirements = $this->project($service, 'requirements', [$workers, $catalog, $deliveries]);
            foreach ($catalog as $index => $item) {
                // Independent legacy selection: filter each item, then each worker, and sort ties stably.
                $selected = $deliveries->filter(fn ($row) => collect($item['ids'])->contains($row->epp_id));
                $latest = $selected->groupBy('personal_id')->map(fn ($group) => $group->sortByDesc('fecha_entrega')->first());
                $expired = $latest->filter(fn ($row) => $row->fecha_vencimiento_calendario && $row->fecha_vencimiento_calendario->lt(today()))->count();
                self::assertSame($latest->count(), $coverage[$index]['entregado']);
                self::assertSame($expired, $coverage[$index]['vencido']);
                self::assertSame(3 - $latest->count(), $coverage[$index]['pendiente']);
                self::assertSame($selected->pluck('personal_id')->unique()->count(), $requirements[$index]['entregado']);
                self::assertSame((3 - $latest->count()) * 2.5, $requirements[$index]['costo_pendiente']);
            }
            $missing = $this->project($service, 'missingWorkers', [$workers, $catalog, $deliveries]);
            self::assertSame(['empty'], $missing[0]['faltantes']->all());
            self::assertSame(['combined', 'overlap', 'empty'], $missing[2]['faltantes']->all());
            $none = $this->project($service, 'coverageByItem', [$catalog, $workers, collect()]);
            self::assertSame([3, 3, 3], $none->pluck('pendiente')->all());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_delivery_inspections_do_not_multiply_by_workers_and_catalog_items(): void
    {
        $workers = collect();
        $catalog = collect();
        $deliveries = collect();
        for ($item = 0; $item < 12; $item++) {
            $catalog->push($this->item('item-'.$item, ['epp-'.$item]));
        }
        for ($worker = 0; $worker < 30; $worker++) {
            $workers->push($this->worker('worker-'.$worker));
            for ($item = 0; $item < 12; $item++) {
                for ($revision = 0; $revision < 3; $revision++) {
                    $deliveries->push($this->delivery("$worker-$item-$revision", 'worker-'.$worker, 'epp-'.$item, '2026-11-'.(10 + $revision), null));
                }
            }
        }
        CountingLogisticaDelivery::$itemReads = 0;
        $service = app(LogisticaDashboardService::class);
        $this->project($service, 'workerEppRows', [$workers, $catalog, $deliveries, ['epp_estado' => []]]);
        $this->project($service, 'coverageByItem', [$catalog, $workers, $deliveries]);
        $this->project($service, 'requirements', [$workers, $catalog, $deliveries]);
        $this->project($service, 'missingWorkers', [$workers, $catalog, $deliveries]);
        self::assertLessThanOrEqual(8 * $deliveries->count(), CountingLogisticaDelivery::$itemReads, 'Delivery inspections must be linear across the four projections.');
        CountingLogisticaDelivery::$itemReads = 0;
        $index = $this->project($service, 'indexActiveDeliveries', [$deliveries, $catalog]);
        $this->project($service, 'workerEppRows', [$workers, $catalog, $deliveries, ['epp_estado' => []], $index]);
        $this->project($service, 'coverageByItem', [$catalog, $workers, $deliveries, $index]);
        $this->project($service, 'requirements', [$workers, $catalog, $deliveries, $index]);
        $this->project($service, 'missingWorkers', [$workers, $catalog, $deliveries, $index]);
        self::assertSame($deliveries->count(), CountingLogisticaDelivery::$itemReads, 'A shared index must inspect each delivery item only once.');
    }

    private function project(object $service, string $method, array $arguments): mixed
    {
        return (new \ReflectionMethod($service, $method))->invokeArgs($service, $arguments);
    }

    private function worker(string $id): Personal
    {
        $worker = new Personal(['id' => $id, 'nombre_completo' => $id, 'dni' => $id, 'puesto' => 'Operario']);
        $relation = (new PersonalMina(['mina_id' => 'mine']))->setRelation('mina', new Mina(['nombre' => 'Mina prueba']));

        return $worker->setRelation('relacionesMina', collect([$relation]))->setRelation('fichaColaborador', null);
    }

    private function item(string $key, array $ids): array
    {
        return ['key' => $key, 'label' => $key, 'ids' => collect($ids), 'stock' => 0, 'precio_unitario' => 2.5];
    }

    private function delivery(string $id, string $worker, string $epp, string $date, ?string $expiration): EppEntrega
    {
        return new CountingLogisticaDelivery(['id' => $id, 'personal_id' => $worker, 'epp_id' => $epp, 'fecha_entrega' => $date, 'fecha_vencimiento_calendario' => $expiration, 'cantidad' => 5, 'cantidad_pendiente_devolucion' => 2, 'estado' => $id === 'consumed' ? 'CONSUMIDO' : 'ENTREGADO', 'operacion_id' => $id === 'consumed' ? 'signed-operation' : null]);
    }
}

class CountingLogisticaDelivery extends EppEntrega
{
    public static int $itemReads = 0;

    public function getAttribute($key)
    {
        if ($key === 'epp_id') {
            self::$itemReads++;
        }

        return parent::getAttribute($key);
    }
}
