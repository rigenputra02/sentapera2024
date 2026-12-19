<div class="dashboard-card mb-4">
    <h5 class="fw-bold mb-1">
        Metodologi Penelitian
    </h5>
    <p class="small text-secondary mb-4">
        Tahapan pengolahan data hingga implementasi model.
    </p>
    <div class="methodology-timeline">
        @foreach ([
        ['Pengumpulan Data', 'Pengumpulan opini masyarakat dari media sosial X.', 'bi-database'],
        ['Pelabelan Data', 'Pelabelan manual menjadi sentimen positif dan negatif.', 'bi-tags'],
        [
            'Text Preprocessing',
            'Cleansing, normalisasi, tokenisasi, stopword removal,
                dan stemming.',
            'bi-funnel',
        ],
        [
            'Pembagian Dataset',
            'Pembagian data training dan testing dengan rasio
                6:4, 7:3, 8:2, dan 9:1.',
            'bi-pie-chart',
        ],
        [
            'Pelatihan dan Cross-Validation',
            'Optimasi hyperparameter menggunakan GridSearchCV
                dan Stratified 5-Fold Cross-Validation.
                Pipeline mencakup TF-IDF, Information Gain
                opsional, dan klasifikasi CNB atau SVM.',
            'bi-cpu',
        ],
        [
            'Evaluasi Model',
            'Pengujian model pada data testing menggunakan
                Confusion Matrix, Accuracy, Precision,
                Recall, dan F1-score.',
            'bi-clipboard-data',
        ],
        [
            'Deployment',
            'Integrasi model Joblib melalui FastAPI
                dengan aplikasi web Laravel.',
            'bi-cloud-check',
        ],
    ] as [$title, $description, $icon])
            <div class="methodology-step">
                <div class="methodology-number">
                    {{ $loop->iteration }}
                </div>
                <div class="methodology-content">
                    <h6 class="fw-bold">
                        <i class="bi {{ $icon }}
                            text-teal me-2"></i>
                        {{ $title }}
                    </h6>
                    <p class="text-secondary mb-0">
                        {{ $description }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>
</div>
