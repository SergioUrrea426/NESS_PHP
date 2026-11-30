@extends('layouts.ness')

@section('title', 'Iniciar Sesión - NESS SOFT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
@endpush

@section('content')
<div class="ness-auth-page">
    @include('seguridad.auth.partials.background')

    <main class="ness-auth-card w-full max-w-md bg-white/95 backdrop-blur-md rounded-2xl overflow-hidden border border-slate-200 text-slate-800">
        <header class="px-8 pt-6 pb-3 text-center">
            <div class="flex justify-center mb-3">
                <img src="{{ asset('img/NESSlogoopti.png') }}" alt="NESS SOFT Logo"
                     class="ness-auth-logo h-20 w-auto object-contain transition-all duration-300 hover:scale-105">
            </div>
            <h1 class="text-xl font-bold text-[#0b3b80] tracking-tight">CRM - CORPORATIVO</h1>
            <p class="text-xs text-slate-500 mt-1 uppercase tracking-wider font-semibold">
                Bienvenido a la plataforma · Acceso Seguro
            </p>
        </header>

        <form id="loginForm" method="POST" action="{{ route('login.attempt') }}" class="ness-auth-form px-8 pb-6 space-y-3" novalidate>
            @csrf

            @if (session('status'))
                <div class="login-status-alert p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-700 font-medium">
                    <span class="login-status-check" aria-hidden="true">✓</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700 font-medium">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label for="username" class="block text-sm font-medium text-slate-700 mb-1">
                    Usuario o correo electrónico
                </label>
                <div class="relative rounded-lg shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-regular fa-user"></i>
                    </div>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                           class="input-field block w-full pl-10 pr-3 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00a2e8] focus:border-[#00a2e8] focus:bg-white @error('username') input-error @enderror"
                           placeholder="admin.ness o usuario@nesssoft.com">
                </div>
                <span id="usernameError" class="text-xs text-red-500 hidden mt-1">
                    Ingresa tu usuario o correo electrónico.
                </span>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="password" class="block text-sm font-medium text-slate-700">
                        Contraseña
                    </label>
                    <a href="mailto:soporte@nesssoft.com?subject=Recuperar%20contrase%C3%B1a"
                       class="text-xs font-semibold text-[#00a2e8] hover:text-[#0b3b80] transition-colors">
                        ¿Olvidaste tu contraseña?
                    </a>
                </div>
                <div class="relative rounded-lg shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-lock"></i>
                    </div>
                    <input type="password" id="password" name="password" required autocomplete="current-password"
                           class="input-field block w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#00a2e8] focus:border-[#00a2e8] focus:bg-white @error('password') input-error @enderror"
                           placeholder="••••••••">
                    <button type="button" id="togglePassword"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none"
                            aria-label="Mostrar u ocultar contraseña">
                        <i class="fa-regular fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
                <span id="passwordError" class="text-xs text-red-500 hidden mt-1">
                    La contraseña no puede estar vacía.
                </span>
            </div>

            <button type="submit" id="submitBtn"
                    class="login-submit-button w-full mt-2 text-white font-semibold py-2.5 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#00a2e8] focus:ring-offset-2 transition-all duration-200 text-sm flex items-center justify-center gap-2">
                <span id="btnText">Ingresar al Sistema</span>
                <i class="fa-solid fa-arrow-right text-xs" id="btnIcon"></i>
            </button>

            {{-- Acceso de Registro por Primera Vez --}}
            <div class="pt-1 text-center">
                <p class="text-xs text-slate-500 mb-2">¿Es tu primera vez en la plataforma?</p>
                <a href="{{ route('register.show') }}"
                   id="btnRegistroPrimeraVez"
                   class="w-full py-2.5 px-4 rounded-lg border border-[#0b3b80]/30 bg-slate-50 hover:bg-sky-50 text-[#0b3b80] hover:text-[#072758] font-semibold text-sm flex items-center justify-center gap-2 transition-all duration-200">
                    <i class="fa-solid fa-user-plus text-xs"></i>
                    <span>Registrarse por primera vez</span>
                </a>
            </div>

        </form>

        <footer class="px-8 py-3 bg-slate-50/80 border-t border-slate-100 text-center">
            <p class="text-xs text-slate-500">
                ¿Necesitas acceso?
                <a href="mailto:soporte@nesssoft.com" class="font-semibold text-[#0b3b80] hover:text-[#00a2e8] transition-colors">
                    Contactar a soporte
                </a>
            </p>
            <p class="login-signature">DEVELOMENT BY NESS TEAM</p>
        </footer>
    </main>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/login.js') }}" defer></script>
@endpush