<header class="topbar app-fixed-header" id="appHeader">

    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-light" id="sidebarToggle" aria-label="Toggle sidebar" type="button">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="breadcrumb-text">
            <span class="header-workspace">Workspace
                <i class="bi bi-chevron-right mx-2"></i>
            </span>
            <span>@yield('title', 'Dashboard')</span>
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="d-none d-md-block text-end">
            <div class="fw-semibold small">
                Sentapera
            </div>
            <small class="text-secondary header-subtitle">
                Research Dashboard
            </small>
        </div>
        <div class="avatar">
            <i class="bi bi-person"></i>
        </div>
    </div>

</header>
