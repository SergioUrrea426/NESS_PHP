<svg class="icon-sprite" aria-hidden="true" focusable="false">
    <symbol id="icon-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M5 21a7 7 0 0 1 14 0"></path></symbol>
    <symbol id="icon-dashboard" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="1.5"></rect><rect x="13" y="3" width="8" height="5" rx="1.5"></rect><rect x="13" y="10" width="8" height="11" rx="1.5"></rect><rect x="3" y="13" width="8" height="8" rx="1.5"></rect></symbol>
    <symbol id="icon-users" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path></symbol>
    <symbol id="icon-file-text" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h8"></path></symbol>
    <symbol id="icon-package" viewBox="0 0 24 24"><path d="m7.5 4.27 9 5.15"></path><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><path d="M3.3 7 12 12l8.7-5M12 22V12"></path></symbol>
    <symbol id="icon-target" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="12" r="5"></circle><circle cx="12" cy="12" r="1"></circle></symbol>
    <symbol id="icon-scale" viewBox="0 0 24 24"><path d="m16 16 3-8 3 8c0 1.7-1.3 3-3 3s-3-1.3-3-3Z"></path><path d="m2 16 3-8 3 8c0 1.7-1.3 3-3 3s-3-1.3-3-3Z"></path><path d="M7 21h10M12 3v18M3 7h2c2.2 0 4-1.8 4-4M21 7h-2c-2.2 0-4-1.8-4-4"></path></symbol>
    <symbol id="icon-user-cog" viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"></circle><path d="M2 21v-2a7 7 0 0 1 10.5-6.06M19.4 15a1.7 1.7 0 0 0-2.8 0l-.2.4"></path></symbol>
    <symbol id="icon-shield-check" viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"></path><path d="m9 12 2 2 4-4"></path></symbol>
    <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"></path></symbol>
    <symbol id="icon-log-out" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></symbol>
</svg>

@php
    $usuarioActual = auth()->user();
    $puedeGestionarUsuarios = \Illuminate\Support\Facades\Gate::allows('gestionar-usuarios');
    $puedeVerCiberseguridad = \Illuminate\Support\Facades\Gate::allows('ver-ciberseguridad');
    $puedeVerRendimientoComercial = \Illuminate\Support\Facades\Gate::allows('ver-rendimiento-comercial');
    $nombreUsuario = trim((string) ($usuarioActual?->nombres ?? $usuarioActual?->name ?? 'Administrador'));
    $palabrasUsuario = preg_split('/\s+/', $nombreUsuario) ?: [];
    $iniciales = strtoupper(
        mb_substr($palabrasUsuario[0] ?? 'A', 0, 1)
        .mb_substr($palabrasUsuario[1] ?? '', 0, 1)
    );
@endphp

<button type="button" class="mobile-sidebar-toggle" id="mobile-sidebar-toggle" aria-label="Abrir navegación" aria-expanded="false">
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M4 6h16M4 12h16M4 18h16"></path>
    </svg>
</button>
<button type="button" class="sidebar-backdrop" id="sidebar-backdrop" aria-label="Cerrar navegación"></button>

<aside class="sidebar" aria-label="Navegación principal">
    <button type="button" class="sidebar-collapse-toggle toggle-btn" id="sidebar-collapse-toggle" aria-label="Colapsar navegación" aria-expanded="true">
        <svg class="collapse-icon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="m14 6-6 6 6 6"></path>
        </svg>
    </button>

    <div class="sidebar-main">
        <div class="brand-container">
            <img src="{{ asset('img/NESSlogoopti.png') }}" alt="NESS SOFT" class="brand-logo-img" onerror="this.style.display='none';">
            <img src="{{ asset('img/ness-isotipo.jpg') }}" alt="" class="brand-isotipo-image" aria-hidden="true">
        </div>
        <div class="user-card">
            <div class="user-avatar">
                <span>{{ $iniciales }}</span>
                <span class="avatar-status" aria-label="En línea"></span>
            </div>
            <div class="user-info">
                <div class="name">
                    <span title="{{ $nombreUsuario }}">{{ $nombreUsuario }}</span>
                </div>
                <div class="profile-meta">
                    <span class="role-badge">{{ $usuarioActual?->rol?->codigo ?? 'Usuario' }}</span>
                    <span class="profile-online">En línea</span>
                </div>
            </div>
        </div>
        <nav class="sidebar-navigation" aria-label="Secciones principales">
            <div class="sidebar-nav-group sidebar-nav-group-primary">
                <p class="nav-section-title">Navegación</p>
                <ul class="nav-menu">
                    <li><a href="{{ route('dashboard') }}" class="nav-link @if(($activePage ?? '') === 'dashboard') active @endif" data-tooltip="Dashboard"><svg class="icon" aria-hidden="true"><use href="#icon-dashboard"></use></svg><span>Dashboard</span></a></li>
                    <li><a href="{{ route('comercial.clientes.index') }}" class="nav-link @if(($activePage ?? '') === 'clientes') active @endif" data-tooltip="Clientes"><svg class="icon" aria-hidden="true"><use href="#icon-users"></use></svg><span>Clientes</span></a></li>
                    <li><a href="{{ route('comercial.productos.index') }}" class="nav-link @if(($activePage ?? '') === 'productos') active @endif" data-tooltip="Productos"><svg class="icon" aria-hidden="true"><use href="#icon-package"></use></svg><span>Productos</span></a></li>
                    <li><a href="{{ route('comercial.cotizaciones.index') }}" class="nav-link @if(($activePage ?? '') === 'cotizaciones') active @endif" data-tooltip="Cotizaciones"><svg class="icon" aria-hidden="true"><use href="#icon-file-text"></use></svg><span>Cotizaciones</span></a></li>
                    <li><a href="{{ route('comercial.oportunidades.index') }}" class="nav-link @if(($activePage ?? '') === 'oportunidades') active @endif" data-tooltip="Oportunidades"><svg class="icon" aria-hidden="true"><use href="#icon-target"></use></svg><span>Oportunidades</span></a></li>
                    @if ($puedeVerRendimientoComercial && Route::has('comercial.rendimiento.index'))
                        <li><a href="{{ route('comercial.rendimiento.index') }}" class="nav-link @if(($activePage ?? '') === 'rendimiento') active @endif" data-tooltip="Análisis comercial"><svg class="icon" aria-hidden="true"><use href="#icon-scale"></use></svg><span>Análisis comercial</span></a></li>
                    @endif
                </ul>
            </div>
            <div class="nav-divider"></div>
            @if ($puedeGestionarUsuarios || $puedeVerCiberseguridad)
                <div class="sidebar-nav-group sidebar-nav-group-settings">
                    <p class="nav-section-title">Configuración</p>
                    <ul class="nav-menu">
                    @if ($puedeGestionarUsuarios && Route::has('seguridad.usuarios.index'))
                        <li><a href="{{ route('seguridad.usuarios.index') }}" class="nav-link @if(($activePage ?? '') === 'usuarios') active @endif" data-tooltip="Usuarios y roles"><svg class="icon" aria-hidden="true"><use href="#icon-user-cog"></use></svg><span>Usuarios y roles</span></a></li>
                    @endif
                    @if ($puedeVerCiberseguridad && Route::has('seguridad.ciberseguridad.index'))
                        <li><a href="{{ route('seguridad.ciberseguridad.index') }}" class="nav-link @if(($activePage ?? '') === 'ciberseguridad') active @endif" data-tooltip="Ciberseguridad"><svg class="icon" aria-hidden="true"><use href="#icon-shield-check"></use></svg><span>Ciberseguridad</span></a></li>
                    @endif
                    </ul>
                </div>
            @endif
        </nav>
    </div>
    <div class="sidebar-footer-stack">
        <form method="POST" action="{{ route('logout') }}" class="logout-form">@csrf<button type="submit" class="btn-sidebar-logout"><svg class="icon" aria-hidden="true"><use href="#icon-log-out"></use></svg><span>Cerrar sesión</span></button></form>
    </div>
</aside>

<script>
    (() => {
        const storageKey = 'ness_sidebar_collapsed';
        const body = document.body;
        const sidebar = document.querySelector('.sidebar');
        const collapseToggle = document.getElementById('sidebar-collapse-toggle');
        const mobileToggle = document.getElementById('mobile-sidebar-toggle');
        const backdrop = document.getElementById('sidebar-backdrop');

        if (!sidebar) return;

        const applyCollapsedState = (collapsed) => {
            body.classList.toggle('sidebar-collapsed', collapsed);
            if (collapseToggle) {
                collapseToggle.setAttribute('aria-expanded', String(!collapsed));
                collapseToggle.setAttribute('aria-label', collapsed ? 'Expandir navegación' : 'Colapsar navegación');
            }
        };

        applyCollapsedState(window.localStorage.getItem(storageKey) === 'true');

        sidebar.querySelectorAll('.nav-link').forEach((link) => {
            const positionTooltip = () => {
                const bounds = link.getBoundingClientRect();
                link.style.setProperty('--sidebar-tooltip-top', `${bounds.top + bounds.height / 2}px`);
            };

            link.addEventListener('mouseenter', positionTooltip);
            link.addEventListener('focus', positionTooltip);
        });

        collapseToggle?.addEventListener('click', () => {
            if (window.innerWidth < 768) return;
            const collapsed = !body.classList.contains('sidebar-collapsed');
            applyCollapsedState(collapsed);
            window.localStorage.setItem(storageKey, String(collapsed));
        });

        const openMobile = () => {
            body.classList.add('sidebar-mobile-open');
            mobileToggle?.setAttribute('aria-expanded', 'true');
        };

        const closeMobile = () => {
            body.classList.remove('sidebar-mobile-open');
            mobileToggle?.setAttribute('aria-expanded', 'false');
        };

        mobileToggle?.addEventListener('click', openMobile);
        backdrop?.addEventListener('click', closeMobile);
        sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
            if (window.innerWidth < 768) closeMobile();
        }));
        window.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeMobile();
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) closeMobile();
        });
    })();
</script>
