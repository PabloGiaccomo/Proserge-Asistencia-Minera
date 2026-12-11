export function initFlashToasts(root = document) {
    root.querySelectorAll('[data-flash-toast]').forEach(toast => {
        if (toast.dataset.toastReady) return;
        toast.dataset.toastReady = 'true';
        let timer;
        const pause = () => window.clearTimeout(timer);
        const dismiss = () => {
            pause();
            toast.remove();
        };
        const resume = () => {
            pause();
            if (!toast.matches(':hover') && !toast.contains(document.activeElement)) {
                timer = window.setTimeout(dismiss, 6000);
            }
        };
        toast.querySelector('[data-flash-toast-close]')?.addEventListener('click', dismiss);
        toast.addEventListener('mouseenter', pause);
        toast.addEventListener('mouseleave', resume);
        toast.addEventListener('focusin', pause);
        toast.addEventListener('focusout', () => window.setTimeout(resume, 0));
        resume();
    });
}
