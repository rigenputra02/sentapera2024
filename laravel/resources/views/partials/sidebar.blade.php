<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-graph-up-arrow"></i>
        </div>
        <div>
            <h5 class="brand-name">Sentapera</h5>
            <small>Sentiment Analysis</small>
        </div>
    </div>
    <div class="sidebar-menu">
        <div class="menu-label">MENU UTAMA</div>
        @php
            $menus = [
                ['dashboard', 'bi-grid', 'Dashboard'],
                ['dataset', 'bi-database', 'Dataset'],
                ['preprocessing', 'bi-funnel', 'Preprocessing'],
                ['features', 'bi-layers', 'Ekstraksi Fitur'],
                ['sentiment', 'bi-chat-square-text', 'Analisis Sentimen'],
                ['comparison', 'bi-bar-chart', 'Perbandingan Model'],
                ['evaluation', 'bi-clipboard-data', 'Evaluasi Model'],
                ['history', 'bi-clock-history', 'Riwayat Prediksi'],
                ['about', 'bi-info-circle', 'Tentang Penelitian'],
            ];
        @endphp
        @foreach ($menus as [$route, $icon, $label])
            <a href="{{ route($route) }}"
                class="sidebar-link
                {{ request()->routeIs($route, $route . '.*') ? 'active' : '' }}">
                <i class="bi {{ $icon }}"></i>
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </div>
    <div class="sidebar-footer">
        <div class="small fw-semibold">
            Research Project
        </div>
        <small>Sentapera v1.0</small>
    </div>
</aside>
