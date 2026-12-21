@extends('admin.layouts.base')

@section('title', 'Dashboard — CURHATIN')
@section('meta_description', 'Pemantauan kesehatan mental mahasiswa dan kesiagaan psikolog secara berkala')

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
    // lima tingkat keparahan: kode di database => [label, kelas warna di dashboard.css]
    $tingkat = [
        'normal'       => ['Normal', 'normal'],
        'ringan'       => ['Ringan', 'ringan'],
        'sedang'       => ['Sedang', 'sedang'],
        'berat'        => ['Berat', 'berat'],
        'sangat_berat' => ['Sangat Berat', 'sangat-berat'],
    ];
@endphp

@section('content')
<div class="dashboard-wrapper">

    <!-- Header -->
    <div class="dashboard-header">
        <div>
            <h1 class="dashboard-header__title">Dashboard</h1>
            <p class="dashboard-header__subtitle">
                Pemantauan kesehatan mental mahasiswa dan kesiagaan psikolog secara berkala
            </p>
        </div>
        <div>
            <button class="btn-export" onclick="window.print()">
                <span class="material-icons-round">download</span>
                <span>Export Ringkasan</span>
            </button>
        </div>
    </div>

    <!-- Dua Card Statistik Sejajar (semua angka dari database) -->
    <div class="kpi-grid-two">
        <div class="stat-card">
            <div class="stat-card__label">TOTAL PENGGUNA</div>
            <div class="stat-card__value">{{ number_format($totalPengguna, 0, ',', '.') }}</div>
            <div class="stat-card__subtext stat-card__subtext--italic">{{ $persenAnonim }}% Mode anonim</div>
        </div>

        <div class="stat-card">
            <div class="stat-card__label">SKRINING DASS-21 SELESAI</div>
            <div class="stat-card__value">{{ number_format($totalSkrining, 0, ',', '.') }}</div>
            <div class="stat-card__subtext">{{ $labelRataRata }}</div>
        </div>
    </div>

    <!-- Card: Distribusi Agregat DASS-21 (klik salah satu untuk melihat detailnya) -->
    <div class="section-card">
        <h2 class="section-card__title">Distribusi Agregat DASS-21</h2>

        @foreach($distribusi as $d)
            <a href="{{ route('admin.dashboard.detail', $d['slug']) }}"
               style="display: block; color: inherit; text-decoration: none;"
               title="Lihat detail {{ $d['label'] }}">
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
            </a>
        @endforeach
    </div>

    <!-- Card: Kasus per Prodi, Jurusan {{ $jurusan }} (klik nama prodi untuk melihat detailnya) -->
    <div class="section-card">
        <h2 class="section-card__title">Distribusi Agregat DASS-21</h2>

        <div class="table-container">
            <table class="curhatin-table">
                <thead>
                    <tr>
                        <th style="width: 34%;">PRODI</th>
                        <th style="width: 25%;">KASUS BERAT</th>
                        <th style="width: 25%;">TREN</th>
                        <th style="width: 16%;">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tabelProdi as $p)
                        <tr>
                            <td>
                                <a href="{{ route('admin.dashboard.prodi', $p['slug']) }}" class="jurusan-name-link">
                                    {{ $p['nama'] }}
                                </a>
                            </td>
                            <td class="kasus-value">
                                {{ number_format($p['kasus_berat'], 0, ',', '.') }}
                                ({{ number_format($p['persen_berat'], 1, ',', '.') }}%)
                            </td>
                            <td>
                                <span class="{{ $p['tren']['arah'] === 'naik' ? 'trend-text--danger' : 'trend-text--neutral' }}">
                                    {{ $p['tren']['nilai'] }}{{ $p['tren']['penyebab'] ? ' ' . $p['tren']['penyebab'] : '' }}
                                </span>
                            </td>
                            <td>
                                @if($p['status'])
                                    <span class="status-badge status-badge--{{ $p['status']['kelas'] }}">{{ $p['status']['teks'] }}</span>
                                @else
                                    <span class="trend-text--neutral">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="stat-card__subtext" style="margin: 14px 4px 0; font-size: 12px;">
            Persen kasus berat dihitung dari jumlah skrining pada prodi itu.
            @if($jumlahAnonim > 0)
                {{ number_format($jumlahAnonim, 0, ',', '.') }} hasil anonim tidak memiliki prodi, jadi tidak masuk tabel ini.
            @endif
        </p>
    </div>

</div>
@endsection
