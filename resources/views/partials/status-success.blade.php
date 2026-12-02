@if (session('status'))
    <div id="creation-status-alert"
         class="mb-4 flex items-center justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 shadow-sm"
         role="status"
         aria-live="polite">
        <div class="flex items-center gap-2">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-white" aria-hidden="true">✓</span>
            <span>{{ session('status') }}</span>
        </div>
        <button type="button"
                class="rounded-md px-2 py-1 text-emerald-700 hover:bg-emerald-100"
                aria-label="Cerrar mensaje"
                onclick="document.getElementById('creation-status-alert')?.remove()">
            ×
        </button>
    </div>
    <script>
        window.setTimeout(function () {
            document.getElementById('creation-status-alert')?.remove();
        }, 5000);
    </script>
@endif
