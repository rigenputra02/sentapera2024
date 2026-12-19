<?php
namespace App\Http\Controllers;
use App\Models\ResearchDataset;
class AboutController extends Controller
{
    public function index()
    {
        $research = [
            'application'        => 'Sentapera',
            'title'              => 'Analisis Sentimen Masyarakat terhadap
                Kebijakan Tabungan Perumahan Rakyat
                Berdasarkan Data Media Sosial X
                Menggunakan Metode Complement Naive Bayes
                dengan Seleksi Fitur Information Gain',
            'researcher'         => 'Rigen Ferdian Saputra',
            'nim'                => '',
            'program'            => 'Teknik Informatika',
            'faculty'            => 'Sains dan Teknologi',
            'university'         => 'UIN Maulana Malik Ibrahim Malang',
            'year'               => '2026',
            'primary_method'     => 'Complement Naive Bayes',
            'comparison_method'  => 'Support Vector Machine',
            'feature_extraction' => 'TF-IDF',
            'feature_selection'  => 'Information Gain',
            'validation'         => 'Stratified 5-Fold Cross-Validation',
        ];
        $statistics = [
            'dataset' => ResearchDataset::count(),
            'models'  => 16,
            'ratios'  => 4,
            'folds'   => 5,
            'classes' => 2,
        ];
        $technologies = [
            [
                'name'  => 'Laravel 12',
                'role'  => 'Web Application',
                'icon'  => 'bi-code-slash',
                'color' => 'danger',
            ],
            [
                'name'  => 'FastAPI',
                'role'  => 'Machine Learning API',
                'icon'  => 'bi-lightning-charge',
                'color' => 'success',
            ],
            [
                'name'  => 'Python',
                'role'  => 'Natural Language Processing',
                'icon'  => 'bi-terminal',
                'color' => 'primary',
            ],
            [
                'name'  => 'Scikit-learn',
                'role'  => 'Machine Learning',
                'icon'  => 'bi-cpu',
                'color' => 'warning',
            ],
            [
                'name'  => 'MySQL',
                'role'  => 'Database Management',
                'icon'  => 'bi-database',
                'color' => 'info',
            ],
            [
                'name'  => 'Docker',
                'role'  => 'Containerization',
                'icon'  => 'bi-box-seam',
                'color' => 'primary',
            ],
            [
                'name'  => 'Bootstrap 5',
                'role'  => 'User Interface',
                'icon'  => 'bi-window',
                'color' => 'secondary',
            ],
            [
                'name'  => 'Chart.js',
                'role'  => 'Data Visualization',
                'icon'  => 'bi-bar-chart',
                'color' => 'danger',
            ],
        ];
        return view('pages.about.index', compact(
            'research',
            'statistics',
            'technologies'
        ));
    }
}
