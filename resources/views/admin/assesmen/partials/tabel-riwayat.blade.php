{{--
    Tabel Riwayat Asesmen DASS-21
    Sesuai Desain TARGET:
    - Dibungkus kartu: background #FAF6F3, border #D9D4D0, radius ~24px
    - Kolom: ID | NAMA/IDENTITAS | SKOR DEPRESI | SKOR KECEMASAN | SKOR STRES | STATUS
    - Header kapital, rata tengah, garis pemisah #333333 (1px)
    - Tinggi baris lega (~100-120px), konten rata tengah vertikal
    - Scroll vertikal (header sticky) dan scroll horizontal di dalam kartu
--}}
<div style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:16px;">
    <input type="search" id="cari" placeholder="Cari ID, nama, atau prodi..."
           style="flex:1; min-width:220px; padding:12px 16px; border:1px solid #D9D4D0; border-radius:8px;">

    <select id="prodi" style="padding:12px; border:1px solid #D9D4D0; border-radius:10px;">
    <option value="">Semua prodi</option>
    <option value="Teknik Informatika">Teknik Informatika</option>
    <option value="Teknologi Rekayasa Multimedia">Teknologi Rekayasa Multimedia</option>
    <option value="Teknologi Geomatika">Teknologi Geomatika</option>
    <option value="Animasi">Animasi</option>
    <option value="Rekayasa Keamanan Siber">Rekayasa Keamanan Siber</option>
    <option value="Teknologi Rekayasa Perangkat Lunak">Teknologi Rekayasa Perangkat Lunak</option>
    <option value="Teknologi Permainan">Teknologi Permainan</option>
</select>

    <select id="skala" style="padding:12px; border:1px solid #D9D4D0; border-radius:10px;">
        <option value="">Semua skala</option>
        <option value="depresi">Depresi</option>
        <option value="kecemasan">Kecemasan</option>
        <option value="stres">Stres</option>
    </select>

    <select id="tingkat" style="padding:12px; border:1px solid #D9D4D0; border-radius:10px;">
        <option value="">Semua tingkat</option>
        <option value="normal">Normal</option>
        <option value="ringan">Ringan</option>
        <option value="sedang">Sedang</option>
        <option value="berat">Berat</option>
        <option value="sangat berat">Sangat berat</option>
    </select>

    <button type="button" id="reset"
            style="padding:12px 20px; border:1px solid #800020; color:#800020; background:#fff; border-radius:10px;">Reset</button>

    <div id="info" style="width:100%; font-size:14px;"></div>
</div>

<div class="assesmen-table-card">
    <div class="assesmen-table-scroll-wrap">
        <table class="assesmen-target-table" role="table" aria-label="Daftar Riwayat Asesmen">
            <thead>
                <tr>
                    <th scope="col" class="th-id">ID</th>
                    <th scope="col" class="th-identitas">NAMA/IDENTITAS</th>
                    <th scope="col" class="th-skor">SKOR DEPRESI</th>
                    <th scope="col" class="th-skor">SKOR KECEMASAN</th>
                    <th scope="col" class="th-skor">SKOR STRES</th>
                    <th scope="col" class="th-status">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayat as $item)
                    <tr data-cari="{{ mb_strtolower($item['id'].' '.$item['nama'].' '.$item['prodi']) }}"
                        data-prodi="{{ $item['prodi'] }}"
                        data-depresi="{{ mb_strtolower($item['badge_depresi']['label']) }}"
                        data-kecemasan="{{ mb_strtolower($item['badge_kecemasan']['label']) }}"
                        data-stres="{{ mb_strtolower($item['badge_stres']['label']) }}">

                        <td class="td-id">{{ $item['id'] }}</td>

                        <td class="td-identitas">
                            <div class="user-identitas">
                                <span class="user-identitas__nama">{{ $item['nama'] }}</span>
                                <span class="user-identitas__prodi">{{ $item['prodi'] }}</span>
                            </div>
                        </td>

                        @foreach(['depresi', 'kecemasan', 'stres'] as $s)
                            <td class="td-skor">
                                <div class="skor-item">
                                    <span class="skor-item__angka">{{ $item[$s] }}</span>
                                    <span class="skor-badge" style="background-color: {{ $item['badge_'.$s]['bg'] }}; color: {{ $item['badge_'.$s]['text'] }};">
                                        {{ $item['badge_'.$s]['label'] }}
                                    </span>
                                </div>
                            </td>
                        @endforeach

                        <td class="td-status">
                            <div class="status-pill">{{ $item['status'] }}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="td-empty">Belum ada riwayat asesmen</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(() => {
    const el = id => document.getElementById(id);
    const rows = [...document.querySelectorAll('.assesmen-target-table tr[data-cari]')];
    const input = ['cari', 'prodi', 'skala', 'tingkat'].map(el);
    const [cari, prodi, skala, tingkat] = input;

    function saring() {
        const q = cari.value.trim().toLowerCase();
        const daftar = skala.value ? [skala.value] : ['depresi', 'kecemasan', 'stres'];
        let tampil = 0;

        rows.forEach(r => {
            const cocok = r.dataset.cari.includes(q)
                && (!prodi.value || r.dataset.prodi.toLowerCase().includes(prodi.value.toLowerCase()))
                && (!tingkat.value || daftar.some(s => r.dataset[s] === tingkat.value));
            r.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });

        el('info').textContent = tampil
            ? `Menampilkan ${tampil} dari ${rows.length} data`
            : 'Data tidak ditemukan';
    }

    input.forEach(i => i.addEventListener('input', saring));
    el('reset').addEventListener('click', () => {
        input.forEach(i => i.value = '');
        saring();
    });
    saring();
})();
</script>
