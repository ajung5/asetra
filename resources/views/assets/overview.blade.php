@extends('layout')
@section('content')
    <div class="dark-hero">
        <div>
            <p class="dark-eyebrow">Asetra / Dashboard</p>
            <h1>Dashboard aset</h1>
            <p class="text-slate-400">Ringkasan statistik dan aktivitas aset berdasarkan filter dan hak akses Anda.</p>
        </div>
        <a class="btn h-fit" href="{{ route('assets.index', request()->only(['q', 'category', 'status', 'lifecycle', 'condition', 'opd_id'])) }}">
            <x-icon name="box" />Lihat daftar aset sesuai filter
        </a>
    </div>
    <section class="panel mb-5" aria-labelledby="dashboard-filter-heading">
        <h2 id="dashboard-filter-heading">Filter dashboard</h2>
        @include('assets.filters', ['filterRoute' => 'dashboard', 'showPerPage' => false])
    </section>
    @include('assets.dashboard')
@endsection
