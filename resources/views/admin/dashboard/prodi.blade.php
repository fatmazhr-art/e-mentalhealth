@extends('admin.layouts.base')

@section('title', $prodi['nama'] . ' — CURHATIN')
@section('meta_description', 'Ringkasan kondisi kesehatan mental mahasiswa prodi ' . $prodi['lengkap'])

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
    <link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}">
@endpush

@php
    $tingkat = [
        'normal'       => ['Normal', 'normal'],
        'ringan'       => ['Ringan', 'ringan'],
        'sedang'       => ['Sedang', 'sedang'],
        'berat'        => ['Berat', 'berat'],
        'sangat_berat' => ['Sangat Berat', 'sangat-berat'],
    ];
    $maksPenyebab = $penyebab['daftar'] ? max(array_column($penyebab['daftar'], 'persen')) : 0;
@endphp

@section('content')
<div class="dashboard-wrapper">

    <!-- Breadcrumb -->
    <nav class="dashboard-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        <span class="separator">›</span>
        <a href="{{ route('admin.dashboard') }}">Distribusi Agregat DASS-21</a>
        <span class="separator">›</span>
        <span class="current">{{ $prodi['nama'] }}</span>
    </nav>

    <!-- Header -->
    <div class="dashboard-header">
        <div>
            <h1 class="dashboard-header__title">{{ $prodi['nama'] }}</h1>
            <p class="dashboard-header__subtitle">
                Ringkasan kondisi kesehatan mental mahasiswa prodi {{ $prodi['lengkap'] }}
            </p>
        </div>
        <div>
            <button class="btn-export" onclick="window.print()">
                <span class="material-icons-round">download</span>
                <span>Export Ringkasan</span>
            </button>
        </div>
    </div>

    <!-- 3 Stat Cards Sejajar -->
    <div class="stat-cards-grid">
        <div class="stat-card">
            <div class="stat-card__label">Pengguna</div>
            <div class="stat-card__value">{{ number_format($pengguna, 0, ',', '.') }}</div>
            <div class="stat-card__subtext stat-card__subtext--italic">
                Mahasiswa {{ $prodi['nama'] }} yang terdaftar
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card__label">Tren</div>
            <div class="stat-card__value">{{ $tren['nilai'] }}</div>
            <div class="stat-card__subtext stat-card__subtext--italic">
                @if($tren['penyebab'])
                    Dipicu {{ $tren['penyebab'] }}
                @elseif($tren['nilai'] === 'Stabil')
                    Kondisi stabil
                @else
                    Belum ada data tren
                @endif
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card__label">Kasus Berat</div>
            <div class="stat-card__value">{{ number_format($kasusBerat, 0, ',', '.') }}</div>
            <div class="stat-card__subtext stat-card__subtext--italic">
                {{ number_format($persenBerat, 1, ',', '.') }}% dari {{ number_format($skrining, 0, ',', '.') }} skrining
            </div>
        </div>
    </div>

    <!-- Card: Distribusi Agregat DASS-21 prodi ini -->
    <div class="section-card">
        <h2 class="section-card__title">Distribusi Agregat DASS-21</h2>

        @foreach($distribusi as $d)
            <div class="dass-row">
                @if($d['total'] > 0)
                    <div class="dass-row__labels">
                        @foreach($tingkat as $kode => [$nama, $kelas])
                            <div class="dass-col dass-col--{{ $loop->iteration }}" style="width: {{ $d['persen'][$kode] }}%;">
                                @if($loop->first)
                                    <span class="dass-title">{{ $d['label'] }}</span>
                                @endif
                                @if($d['persen'][$kode] > 0)
                                    <span>{{ $d['persen'][$kode] }}% {{ $nama }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="stacked-bar">
                        @foreach($tingkat as $kode => [$nama, $kelas])
                            @if($d['persen'][$kode] > 0)
                                <div class="stacked-bar__seg seg--{{ $kelas }}" style="width: {{ $d['persen'][$kode] }}%;"></div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="dass-row__labels">
                        <div class="dass-col dass-col--1">
                            <span class="dass-title">{{ $d['label'] }}</span>
                            <span>Belum ada data</span>
                        </div>
                    </div>
                    <div class="stacked-bar">
                        <div class="stacked-bar__seg" style="width: 100%; background-color: #E6E0DB;"></div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Card: Penyebab Utama (di antara hasil yang sudah mengisi soal penyebab) -->
    <div class="section-card">
        <h2 class="section-card__title">Penyebab Utama</h2>

        @if($penyebab['total'] > 0)
            <div class="jurusan-bars-container">
                @foreach($penyebab['daftar'] as $p)
                    <div class="jurusan-bar-row">
                        <div class="jurusan-bar-name">{{ $p['label'] }}</div>
                        <div class="jurusan-bar-content">
                            <div class="jurusan-bar-fill"
                                 style="width: {{ $maksPenyebab > 0 ? round($p['persen'] / $maksPenyebab * 100) : 0 }}%; background-color: #700018;"></div>
                            <span class="jurusan-bar-percent">{{ $p['persen'] }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="stat-card__subtext" style="margin: 14px 4px 0; font-size: 12px;">
                Persen dari {{ number_format($penyebab['total'], 0, ',', '.') }} hasil yang sudah mengisi soal penyebab.
            </p>
        @else
            <p class="stat-card__subtext" style="margin: 8px 4px;">Belum ada jawaban soal penyebab.</p>
        @endif
    </div>

</div>
@endsection
