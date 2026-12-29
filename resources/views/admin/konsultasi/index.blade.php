@extends('admin.layouts.base')
@section('title', 'Sesi Konsultasi - CURHATIN Admin')

@section('sidebar-nav')
    {{-- Samakan dengan sidebar di halaman jadwal --}}
@endsection

@section('content')
    <h1>Sesi Konsultasi</h1>
    @include('admin.partials.alerts')

    <form method="GET" action="{{ route('admin.konsultasi.index') }}">
        <select name="status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach (['menunggu', 'berlangsung', 'selesai', 'dibatalkan'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </form>

    <table>
        <thead>
            <tr><th>#</th><th>Jadwal</th><th>Konselor</th><th>Pengguna</th><th>Status / Catatan</th></tr>
        </thead>
        <tbody>
        @forelse ($sesi as $s)
            <tr>
                <td>{{ $s->id_sesi_konsultasi }}</td>
                <td>
                    {{ \Carbon\Carbon::parse($s->jadwal->tanggal)->translatedFormat('d M Y') }},
                    {{ substr($s->jadwal->jam_mulai, 0, 5) }}
                </td>
                <td>{{ $s->konselor->nama ?? '-' }}</td>
                <td>{{ $s->user->nama_anonim ?? '-' }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.konsultasi.update', $s->id_sesi_konsultasi) }}">
                        @csrf @method('PATCH')
                        <select name="status">
                            @foreach (['menunggu', 'berlangsung', 'selesai', 'dibatalkan'] as $opt)
                                <option value="{{ $opt }}" @selected($s->status === $opt)>{{ ucfirst($opt) }}</option>
                            @endforeach
                        </select>
                        <textarea name="catatan" rows="2" maxlength="2000">{{ $s->catatan }}</textarea>
                        <button type="submit">Simpan</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada sesi.</td></tr>
        @endforelse
        </tbody>
    </table>

    {{ $sesi->links() }}
@endsection
