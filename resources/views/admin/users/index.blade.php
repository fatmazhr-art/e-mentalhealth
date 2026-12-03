@extends('admin.layouts.base')

@section('title', 'KELOLA PENGGUNA — CURHATIN')
@section('meta_description', 'Kelola daftar akun admin, konselor, dan mahasiswa CURHATIN')

@section('sidebar-nav')
    <a href="{{ route('admin.dashboard') }}" class="sidebar-nav__item">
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
    <a href="{{ route('admin.users.index') }}" class="sidebar-nav__item is-active">
        <span class="material-icons-round">manage_accounts</span>
        <span>Pengguna</span>
    </a>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/users.css') }}">
@endpush

@section('content')
<div class="users-page-wrap">
    <div class="users-header">
        <h1 class="users-title">KELOLA PENGGUNA</h1>
        <p class="users-desc">Kelola data akun admin, konselor, dan mahasiswa pada sistem CURHATIN.</p>
    </div>

    @if(session('success'))
        <div style="background-color: #D4EDDA; border: 1px solid #C3E6CB; color: #155724; padding: 12px 18px; border-radius: 10px; margin-bottom: 18px; font-weight: 600; font-size: 13.5px;">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background-color: #F8D7DA; border: 1px solid #F5C6CB; color: #721C24; padding: 12px 18px; border-radius: 10px; margin-bottom: 18px; font-size: 13.5px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Ringkasan Jumlah per Role -->
    <div class="users-stats-grid">
        <div class="users-stat-card">
            <div class="users-stat-label">Total Pengguna</div>
            <div class="users-stat-value">{{ $totalSemua }}</div>
        </div>
        <div class="users-stat-card">
            <div class="users-stat-label">Mahasiswa (User)</div>
            <div class="users-stat-value">{{ $totalUser }}</div>
        </div>
        <div class="users-stat-card">
            <div class="users-stat-label">Konselor</div>
            <div class="users-stat-value">{{ $totalKonselor }}</div>
        </div>
        <div class="users-stat-card">
            <div class="users-stat-label">Admin</div>
            <div class="users-stat-value">{{ $totalAdmin }}</div>
        </div>
    </div>

    <!-- Pencarian & Filter -->
    <div class="users-toolbar">
        <form method="GET" action="{{ route('admin.users.index') }}" class="users-filter-form">
            <input type="text"
                   name="q"
                   value="{{ $q }}"
                   class="users-input users-input--search"
                   placeholder="Cari nama, email, atau NIM...">

            <select name="role" class="users-input">
                <option value="">Semua Role</option>
                <option value="user" @selected($role === 'user')>User</option>
                <option value="konselor" @selected($role === 'konselor')>Konselor</option>
                <option value="admin" @selected($role === 'admin')>Admin</option>
            </select>

            <button type="submit" class="users-btn users-btn--primary">
                <span class="material-icons-round" style="font-size: 18px;">search</span>
                <span>Filter</span>
            </button>

            @if($q !== '' || $role !== '')
                <a href="{{ route('admin.users.index') }}" class="users-btn users-btn--secondary">Reset</a>
            @endif
        </form>
    </div>

    <!-- Tabel Pengguna -->
    <div class="users-table-card">
        <table class="users-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>NIM / SIP</th>
                    <th>No. HP</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->nama }}</strong>
                            @if($item->nama_anonim)
                                <div style="font-size: 12px; color: #7D6A60;">Anonim: {{ $item->nama_anonim }}</div>
                            @endif
                        </td>
                        <td>{{ $item->email }}</td>
                        <td>
                            <span class="users-role-badge users-role-badge--{{ $item->role }}">
                                {{ $item->role }}
                            </span>
                        </td>
                        <td>{{ $item->nim ?: ($item->sip ?: '-') }}</td>
                        <td>{{ $item->no_hp ?: '-' }}</td>
                        <td>
                            <div class="users-actions">
                                <button type="button"
                                        class="users-btn users-btn--secondary users-btn--sm"
                                        onclick="openEditModal({{ $item->id_user }})">
                                    Edit
                                </button>

                                @if((int) $item->id_user !== (int) $currentAdminId)
                                    <button type="button"
                                            class="users-btn users-btn--danger users-btn--sm"
                                            onclick="openDeleteModal({{ $item->id_user }}, @js($item->nama))">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 28px; color: #7D6A60;">
                            Tidak ada data pengguna yang sesuai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="users-pagination">
        {{ $users->links() }}
    </div>
</div>

<!-- Modal Edit Pengguna -->
<div class="users-modal" id="editUserModal">
    <div class="users-modal__dialog">
        <h2 class="users-modal__title">Edit Pengguna</h2>
        <form id="editUserForm" method="POST">
            @csrf
            @method('PUT')
            <div class="users-modal__grid">
                <div class="users-modal__field">
                    <label for="editNama">Nama Lengkap</label>
                    <input type="text" id="editNama" name="nama" class="users-input" required>
                </div>
                <div class="users-modal__field">
                    <label for="editEmail">Email</label>
                    <input type="email" id="editEmail" name="email" class="users-input" required>
                </div>
                <div class="users-modal__field">
                    <label for="editRole">Role</label>
                    <select id="editRole" name="role" class="users-input" required>
                        <option value="user">user</option>
                        <option value="konselor">konselor</option>
                        <option value="admin">admin</option>
                    </select>
                </div>
                <div class="users-modal__field">
                    <label for="editNoHp">No. HP</label>
                    <input type="text" id="editNoHp" name="no_hp" class="users-input">
                </div>
                <div class="users-modal__field">
                    <label for="editNim">NIM</label>
                    <input type="text" id="editNim" name="nim" class="users-input">
                </div>
                <div class="users-modal__field">
                    <label for="editSip">SIP</label>
                    <input type="text" id="editSip" name="sip" class="users-input">
                </div>
                <div class="users-modal__field">
                    <label for="editProdi">Prodi</label>
                    <input type="text" id="editProdi" name="prodi" class="users-input">
                </div>
                <div class="users-modal__field">
                    <label for="editJurusan">Jurusan</label>
                    <input type="text" id="editJurusan" name="jurusan" class="users-input">
                </div>
            </div>

            <div class="users-modal__footer">
                <button type="button" class="users-btn users-btn--secondary" onclick="closeModal('editUserModal')">Batal</button>
                <button type="submit" class="users-btn users-btn--primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="users-modal" id="deleteUserModal">
    <div class="users-modal__dialog">
        <h2 class="users-modal__title">Hapus Pengguna</h2>
        <p style="margin: 0; font-size: 14px; color: #3D312B;">
            Apakah Anda yakin ingin menghapus akun <strong id="deleteUserName"></strong>?
        </p>
        <div class="users-warning-box">
            <strong>Peringatan:</strong> Penghapusan pengguna akan ikut menghapus seluruh data terkait (riwayat asesmen, mood tracker, forum, sesi konsultasi, dan notifikasi) secara permanen melalui cascade database.
        </div>
        <form id="deleteUserForm" method="POST">
            @csrf
            @method('DELETE')
            <div class="users-modal__footer">
                <button type="button" class="users-btn users-btn--secondary" onclick="closeModal('deleteUserModal')">Batal</button>
                <button type="submit" class="users-btn users-btn--danger">Ya, Hapus Pengguna</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function closeModal(id) {
        document.getElementById(id).classList.remove('is-open');
    }

    async function openEditModal(id) {
        const res = await fetch(`{{ url('/admin/users') }}/${id}`, {
            headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) return;
        const json = await res.json();
        const u = json.data;

        document.getElementById('editUserForm').action = `{{ url('/admin/users') }}/${id}`;
        document.getElementById('editNama').value = u.nama ?? '';
        document.getElementById('editEmail').value = u.email ?? '';
        document.getElementById('editRole').value = u.role ?? 'user';
        document.getElementById('editNoHp').value = u.no_hp ?? '';
        document.getElementById('editNim').value = u.nim ?? '';
        document.getElementById('editSip').value = u.sip ?? '';
        document.getElementById('editProdi').value = u.prodi ?? '';
        document.getElementById('editJurusan').value = u.jurusan ?? '';

        document.getElementById('editUserModal').classList.add('is-open');
    }

    function openDeleteModal(id, nama) {
        document.getElementById('deleteUserForm').action = `{{ url('/admin/users') }}/${id}`;
        document.getElementById('deleteUserName').textContent = nama;
        document.getElementById('deleteUserModal').classList.add('is-open');
    }
</script>
@endpush
