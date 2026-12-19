@extends('layouts.app')
@section('title', $title)
@section('content')
    <div class="dashboard-card text-center py-5">
        <i class="bi bi-tools display-4 text-secondary"></i>
        <h4 class="fw-bold mt-3">
            {{ $title }}
        </h4>
        <p class="text-secondary">
            Halaman ini sedang dalam tahap pengembangan.
        </p>
        <a href="{{ route('dashboard') }}" class="btn btn-teal mt-2">
            Kembali ke Dashboard
        </a>
    </div>
@endsection
