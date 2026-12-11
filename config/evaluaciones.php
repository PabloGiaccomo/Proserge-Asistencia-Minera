<?php

return [
    'historical_import_enabled' => (bool) env('EVALUACIONES_HISTORICAL_IMPORT_ENABLED', false),
    'daily_historical_import_enabled' => (bool) env('EVALUACIONES_DAILY_HISTORICAL_IMPORT_ENABLED', true),
];
