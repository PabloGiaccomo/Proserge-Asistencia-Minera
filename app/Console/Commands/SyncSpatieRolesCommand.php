<?php

namespace App\Console\Commands;

use App\Modules\Seguridad\Services\SpatieRoleProjection;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Schema;

class SyncSpatieRolesCommand extends Command
{
    protected $signature = 'roles:spatie-sync {--apply : Actualiza la copia de roles de Spatie}';

    protected $description = 'Compara los roles de Proserge con su copia en Spatie';

    public function handle(SpatieRoleProjection $projection): int
    {
        foreach (config('permission.table_names') as $table) {
            if (! Schema::hasTable($table)) {
                $this->error('Faltan tablas de Spatie. Aplica la migración de roles antes de ejecutar la comparación.');

                return self::FAILURE;
            }
        }

        try {
            $report = $projection->compare((bool) $this->option('apply'));
        } catch (LockTimeoutException) {
            $this->error('Hay otra sincronización de roles en curso.');

            return self::FAILURE;
        }
        $this->table(['Datos', 'Faltan o difieren', 'Sobran'], $report);

        return $projection->hasDifferences($report) ? self::FAILURE : self::SUCCESS;
    }
}
