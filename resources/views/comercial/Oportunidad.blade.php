<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NESS SOFT - Oportunidades</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="clients-page">

    @include('partials.commercial-sidebar', ['activePage' => 'oportunidades'])

    <main class="main-wrapper">
        <header class="top-header">
            <div class="header-title">
                <h1>Pipeline de Oportunidades</h1>
                <p>Seguimiento de negocios en negociación</p>
            </div>
            <div class="header-controls">
                <button class="btn-primary" type="button" id="btn-nueva-oportunidad"><i data-lucide="plus"></i> Nueva oportunidad</button>
            </div>
        </header>

        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon"><i data-lucide="target"></i></div>
                <div>
                    <span class="kpi-label">Prospección</span>
                    <h2 id="kpi-prospeccion">{{ $resumen['PROSPECCION'] ?? 0 }}</h2>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon"><i data-lucide="trending-up"></i></div>
                <div>
                    <span class="kpi-label">Negociación</span>
                    <h2 id="kpi-negociacion">{{ $resumen['NEGOCIACION'] ?? 0 }}</h2>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon"><i data-lucide="badge-check"></i></div>
                <div><span class="kpi-label">Ganadas</span><h2 id="kpi-ganadas">{{ $resumen['GANADA'] ?? 0 }}</h2></div>
            </div>
        </section>

        <div id="opportunities-alert" class="opportunities-alert" role="status" aria-live="polite"></div>
    </main>

    <script src="../js/oportunidades.js"></script>
    <script>lucide.createIcons();</script>
</body>
</html>