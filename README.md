# Sentapera

Sentapera merupakan aplikasi berbasis web untuk analisis sentimen masyarakat terhadap kebijakan Tabungan Perumahan Rakyat (TAPERA) berdasarkan data media sosial X.

Aplikasi ini dikembangkan sebagai implementasi penelitian menggunakan metode Complement Naive Bayes dengan seleksi fitur Information Gain serta Support Vector Machine sebagai metode pembanding.

## Research Overview

| Parameter            | Description                |
| -------------------- | -------------------------- |
| Primary Algorithm    | Complement Naive Bayes     |
| Comparison Algorithm | Support Vector Machine     |
| Feature Extraction   | TF-IDF                     |
| Feature Selection    | Information Gain           |
| Classification       | Positive and Negative      |
| Dataset              | 2,545 records              |
| Train-Test Ratios    | 60:40, 70:30, 80:20, 90:10 |
| Cross-Validation     | Stratified 5-Fold          |
| Model Configurations | 16                         |

## Features

- Research dashboard
- Dataset exploration and CSV export
- Text preprocessing visualization
- Sentiment classification
- Model comparison
- Model performance evaluation
- Confusion matrix and classification report
- Cross-validation visualization
- Prediction history
- Research documentation

## Technology Stack

- Laravel 12
- PHP 8.4
- Python 3.12
- FastAPI
- Scikit-learn
- MySQL 8.4
- Docker Compose
- Bootstrap 5
- Chart.js

## Feature Extraction and Selection

Sentapera provides an interactive visualization
of TF-IDF feature extraction and Information Gain
feature selection using trained machine learning
pipelines.
Supported Models

- Complement Naive Bayes with Information Gain
- Complement Naive Bayes without Information Gain
- Support Vector Machine with Information Gain
- Support Vector Machine without Information Gain
  Each model supports four train-test ratios:
- 60:40
- 70:30
- 80:20
- 90:10
  Total: 16 trained model configurations.
  Feature Visualization
- TF-IDF parameter inspection
- Term frequency calculation
- Sublinear TF transformation
- Trained IDF values
- Raw TF-IDF weighting
- L2 normalization
- Information Gain ranking
- Feature selection status
- Vocabulary reduction
- Active feature reduction
- Sparse vector transformation
  CSV Export
- TF-IDF weights
- Information Gain selection
- Available global Information Gain ranking
- Initial sparse feature vector
- Selected sparse feature vector
- Feature analysis summary
  Integrated Workflow
  Preprocessing
  → Feature Extraction and Selection
  → Sentiment Classification
  → Prediction History
  API Endpoint
  POST /features/analyze
  Integration Testing
  Run from the project root:

powershell -NoProfile -ExecutionPolicy Bypass
-File .\scripts\test-feature-integration.ps1

## System Architecture

Laravel provides the web interface, database management, and application services. FastAPI handles text preprocessing and machine learning inference using pretrained Joblib pipelines. MySQL stores research datasets and prediction history.

## Requirements

- Docker Engine with Docker Compose
- Git
- Internet connection for the initial dependency installation and image build
- Authorized research dataset and pretrained model files

## Installation

1. Clone or obtain the project source.
2. Copy the root `.env.example` to `.env`.
3. Copy `laravel/.env.example` to `laravel/.env`.
4. Configure database credentials and FastAPI connection settings.
5. Place the pretrained models, dictionaries, and evaluation resources in `python-api`.
6. Run `docker compose build`.
7. Install Laravel dependencies using `docker compose run --rm --no-deps app composer install`.
8. Run `docker compose up -d`.
9. Generate the Laravel application key using `docker compose exec app php artisan key:generate` for a new installation.
10. Run `docker compose exec app php artisan migrate`.
11. Import the authorized research dataset using `docker compose exec app php artisan dataset:import dataset.csv`.

## Application Access

| Service           | Address                    |
| ----------------- | -------------------------- |
| Laravel           | http://localhost:8010      |
| FastAPI           | http://localhost:8011      |
| API Documentation | http://localhost:8011/docs |
| phpMyAdmin        | http://localhost:8086      |

## Windows Launcher

Run `START-SENTAPERA.bat` to start the application.

Run `STOP-SENTAPERA.bat` to stop the application without deleting database volumes.

## Model Testing

Run `scripts/test-models.ps1` to verify inference across all 16 model configurations.

## Backup

Run `scripts/backup-database.ps1` to create a database backup.

Pretrained models, evaluation resources, source code, and research notebooks should be backed up separately.

## Limitations

- The application is designed for sentiment analysis related to TAPERA.
- Classification is limited to positive and negative sentiment.
- Neutral sentiment is not supported.
- Predictions may be inaccurate for ambiguous, sarcastic, or context-dependent text.
- Model training is performed separately from the web application.
- The application is intended for academic demonstration in a trusted local environment.
- Research data and pretrained models are subject to their respective access and distribution restrictions.

## Researcher

Rigen Ferdian Saputra

Informatics Engineering  
Faculty of Science and Technology  
Universitas Islam Negeri Maulana Malik Ibrahim Malang

2026

## Disclaimer

This application is developed for academic research and demonstration purposes. Model predictions do not represent official government assessments or verified public opinion measurements.
