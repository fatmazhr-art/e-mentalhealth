@extends('admin.layouts.base')

@section('title', 'Detail ' . $kategori . ' — CURHATIN')
@section('meta_description', 'Sebaran tingkat ' . strtolower($kategori) . ' mahasiswa yang menyelesaikan skrining')

@section('sidebar-nav')
    <a href="{{ route('admin.dashboard') }}" class="sidebar-nav__item active">
        <span class="material-icons-round">dashboard</span>
        <span>Dashboard</span>
    </a>
    <a href="{{ route('admin.assesmen.index') }}" class="sidebar-nav__item">
        <span class="material-icons-round">assignment</span>
        <span>Asesmen DASS-21</span>
    </a>
    <a href="{{ route('admin.rehat.index') }}" class="sidebar-nav__item">
        @include('admin.partials.icon-rehat')
        <span>Rehat</span>
    </a>
    <a href="{{ route('admin.forum.index') }}" class="sidebar-nav__item">
        <span class="material-icons-round">groups</span>
        <span>Forum Anonim</span>
    </a>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/pages/detail-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/pages/detail-dashboard-cards.css') }}">
@endpush

@php
    $tingkat = [
        'normal'       => 'Normal',
        'ringan'       => 'Ringan',
        'sedang'       => 'Sedang',
        'berat'        => 'Berat',
        'sangat_berat' => 'Sangat Berat',
    ];
    $maksPenyebab = $penyebab['daftar'] ? max(array_column($penyebab['daftar'], 'persen')) : 0;
    $tinggiMaks   = 170; // tinggi batang tertinggi pada grafik tren (px)
@endphp

@section('content')
<div class="detail-dashboard-wrapper">

    <!-- 1. Breadcrumb Kecil -->
    <nav class="detail-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        <span class="separator">›</span>
        <a href="{{ route('admin.dashboard') }}">Distribusi Agregat DASS-21</a>
        <span class="separator">›</span>
        <span class="current">{{ $kategori }}</span>
    </nav>

    <!-- 2. Judul Besar & Subjudul + Tombol Export Ringkasan -->
    <div class="detail-header">
        <div>
            <h1 class="detail-header__title">Detail {{ $kategori }}</h1>
            <p class="detail-header__subtitle">
                Sebaran tingkat {{ strtolower($kategori) }} mahasiswa yang menyelesaikan skrining
            </p>
        </div>
        <div>
            <button class="btn-export" onclick="window.print()">
                <span class="material-icons-round">download</span>
                <span>Export Ringkasan</span>
            </button>
        </div>
    </div>

    <!-- 3. Baris Kontrol: Kategori Pills (Kiri) & Periode Toggle (Kanan) -->
    <div class="detail-controls">
        <div class="category-pills">
            <a href="{{ route('admin.dashboard.detail', ['kategori' => 'depresi', 'periode' => $periode]) }}"
               class="category-pill {{ $kategoriSlug === 'depresi' ? 'active' : '' }}">
                Depresi
            </a>
            <a href="{{ route('admin.dashboard.detail', ['kategori' => 'kecemasan', 'periode' => $periode]) }}"
               class="category-pill {{ $kategoriSlug === 'kecemasan' ? 'active' : '' }}">
                Kecemasan
            </a>
            <a href="{{ route('admin.dashboard.detail', ['kategori' => 'stress', 'periode' => $periode]) }}"
               class="category-pill {{ $kategoriSlug === 'stress' ? 'active' : '' }}">
                Stress
            </a>
        </div>

        {{-- Formulir GET: tombol periode mengirim ?periode=... ke halaman ini --}}
        <form method="GET"
              action="{{ route('admin.dashboard.detail', $kategoriSlug) }}"
              class="period-toggle"
              role="group"
              aria-label="Pilih Periode">
            <button type="submit" name="periode" value="1 bulan"
                    class="period-btn {{ $periode === '1 bulan' ? 'active' : '' }}"
                    data-period="1 bulan">
                1 bulan
            </button>
            <button type="submit" name="periode" value="7 Hari"
                    class="period-btn {{ $periode === '7 Hari' ? 'active' : '' }}"
                    data-period="7 Hari">
                7 Hari
            </button>
        </form>
    </div>

    <!-- 4. Kartu Distribusi Tingkat (bar bertumpuk + tabel rentang skor) -->
    <div class="dd-card">
        <h2 class="dd-card__title">Distribusi Tingkat {{ $kategori }}</h2>

        @if($distribusi['total'] > 0)
            <div class="dd-stack">
                @foreach($tingkat as $kode => $nama)
                    @if($distribusi['persen'][$kode] > 0)
                        <div class="dd-seg dd-seg--{{ $kode }}" style="width: {{ $distribusi['persen'][$kode] }}%;">
                            {{ $distribusi['persen'][$kode] }}%
                        </div>
                    @endif
                @endforeach
            </div>
        @else
            <p class="dd-empty">Belum ada data skrining pada periode ini.</p>
        @endif

        <table class="dd-table">
            <thead>
                <tr>
                    <th>KATEGORI</th>
                    <th>RENTANG SKOR</th>
                    <th>PERSENTASE</th>
                </tr>
            </thead>
            <tbody>
                @foreach($tingkat as $kode => $nama)
                    <tr>
                        <td><span class="dd-dot dd-dot--{{ $kode }}"></span>{{ $nama }}</td>
                        <td>{{ $rentang[$kode] }}</td>
                        <td>{{ $distribusi['persen'][$kode] }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="dd-note">
            Dari {{ number_format($distribusi['total'], 0, ',', '.') }} skrining
            ({{ $periode === '7 Hari' ? '7 hari terakhir' : '4 minggu terakhir' }}).
        </p>
    </div>

    <!-- 5. Dua kartu sejajar: Tren Berat + Sangat Berat & Penyebab Utama -->
    <div class="dd-grid">
        <div class="dd-card">
            <h2 class="dd-card__title">Tren Berat + Sangat Berat</h2>

            <div class="dd-trend">
                @foreach($tren as $titik)
                    <div class="dd-trend__col">
                        <span class="dd-trend__val">{{ $titik['persen'] }}%</span>
                        <div class="dd-trend__bar"
                             style="height: {{ $maksTren > 0 ? max(3, (int) round($titik['persen'] / $maksTren * $tinggiMaks)) : 3 }}px;"
                             title="{{ $titik['total'] }} skrining"></div>
                        <span class="dd-trend__label">{{ $titik['label'] }}</span>
                    </div>
                @endforeach
            </div>

            <p class="dd-note">Persen skrining berkategori Berat atau Sangat Berat pada tiap titik waktu.</p>
        </div>

        <div class="dd-card">
            <h2 class="dd-card__title">Penyebab Utama</h2>

            @if($penyebab['total'] > 0)
                @foreach($penyebab['daftar'] as $p)
                    <div class="dd-bar-row">
                        <span class="dd-bar-row__name">{{ $p['label'] }}</span>
                        <div class="dd-bar-row__track">
                            <div class="dd-bar-row__fill"
                                 style="width: {{ $maksPenyebab > 0 ? round($p['persen'] / $maksPenyebab * 100) : 0 }}%;"></div>
                        </div>
                        <span class="dd-bar-row__val">{{ $p['persen'] }}%</span>
                    </div>
                @endforeach
                <p class="dd-note">
                    Dari {{ number_format($penyebab['total'], 0, ',', '.') }} hasil terindikasi {{ strtolower($kategori) }}
                    yang sudah mengisi soal penyebab.
                </p>
            @else
                <p class="dd-empty">Belum ada jawaban soal penyebab pada periode ini.</p>
            @endif
        </div>
    </div>

</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/pages/detail-dashboard.js') }}"></script>
@endpush
