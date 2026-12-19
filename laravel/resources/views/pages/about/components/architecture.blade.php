<div class="dashboard-card mb-4">
    <h5 class="fw-bold mb-1">
        Arsitektur Sistem
    </h5>
    <p class="small text-secondary mb-4">
        Integrasi aplikasi web, machine learning API,
        dan database menggunakan Docker.
    </p>
    <div class="architecture-diagram">
        <div class="architecture-node">
            <i class="bi bi-display fs-2"></i>
            <h6 class="fw-bold mt-2">
                Web Browser
            </h6>
            <small>Pengguna / Penguji</small>
        </div>
        <div class="architecture-arrow">
            <i class="bi bi-arrow-down-up"></i>
            <small>HTTP :8010</small>
        </div>
        <div class="architecture-network">
            <div class="small fw-semibold
                text-secondary mb-3">
                <i class="bi bi-box-seam me-2"></i>
                Docker Network — sentapera_network
            </div>
            <div class="architecture-node
                architecture-laravel">
                <i class="bi bi-code-square fs-2"></i>
                <h6 class="fw-bold mt-2">
                    Laravel
                </h6>
                <small>
                    Blade, Controller, Service, Eloquent
                </small>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="architecture-arrow">
                        <i class="bi bi-arrow-down-up"></i>
                        <small>REST API</small>
                    </div>
                    <div class="architecture-node
                        architecture-api">
                        <i class="bi bi-lightning-charge fs-2"></i>
                        <h6 class="fw-bold mt-2">
                            FastAPI
                        </h6>
                        <small>Python & Scikit-learn</small>
                        <div class="mt-2">
                            <code>api:8000</code>
                        </div>
                    </div>
                    <div class="architecture-arrow">
                        <i class="bi bi-arrow-down-up"></i>
                    </div>
                    <div class="architecture-node">
                        <i class="bi bi-files fs-3"></i>
                        <h6 class="fw-bold mt-2">
                            Model & Resources
                        </h6>
                        <small>
                            Joblib, Metrics JSON, Kamus
                        </small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="architecture-arrow">
                        <i class="bi bi-arrow-down-up"></i>
                        <small>SQL</small>
                    </div>
                    <div class="architecture-node
                        architecture-database">
                        <i class="bi bi-database fs-2"></i>
                        <h6 class="fw-bold mt-2">
                            MySQL
                        </h6>
                        <small>Database Sentapera</small>
                        <div class="mt-2">
                            <code>db:3306</code>
                        </div>
                    </div>
                    <div class="architecture-arrow">
                        <i class="bi bi-arrow-down-up"></i>
                    </div>
                    <div class="architecture-node">
                        <i class="bi bi-table fs-3"></i>
                        <h6 class="fw-bold mt-2">
                            Database Tables
                        </h6>
                        <small>
                            Research Dataset & Prediction History
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
