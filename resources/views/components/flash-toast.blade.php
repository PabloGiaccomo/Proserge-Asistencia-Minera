@props(['message' => null])

@if(filled($message))
    <div class="app-flash-toast" role="status" aria-live="polite" aria-atomic="true" data-flash-toast>
        <span class="app-flash-toast-icon" aria-hidden="true">✓</span>
        <span class="app-flash-toast-message">{{ $message }}</span>
        <button type="button" class="app-flash-toast-close" data-flash-toast-close aria-label="Cerrar aviso">×</button>
    </div>
@endif
