<!DOCTYPE html>
@php
    $companyTheme = app(\App\Modules\System\Services\CompanyAppearance::class)->current();
@endphp
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ str_replace(' - Proserge', ' - '.$companyTheme['nombre'], $__env->yieldContent('title', 'Ficha del colaborador - '.$companyTheme['nombre'])) }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.vite-assets')
    @include('partials.appearance-head', ['theme' => $companyTheme])
</head>
<body>
    <main class="public-ficha-shell">
        @include('partials.appearance-toggle')
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
