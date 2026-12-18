/**
 * CURHATIN Admin — Assesmen DASS-21 Script
 *
 * Menangani interaksi pada halaman Asesmen DASS-21:
 * - Modal Tambah Soal (hanya soal penyebab; DASS-21 tetap 21 butir)
 * - Switch Tipe Jawaban (Pilihan Ganda vs Skala 1 - 5)
 * - Interaktivitas Tag Chips (Hapus & Tambah dinamis)
 * - Edit dan Hapus soal (terhubung ke AdminAssesmenController lewat fetch)
 *
 * KEAMANAN & PRIVASI:
 * Halaman ini menampilkan data kesehatan mental mahasiswa yang bersifat rahasia.
 * Akses dibatasi middleware admin.auth di sisi server; semua validasi tetap dilakukan di server.
 */

/* ==============================================================
   0. Utilitas: alamat server, CSRF, dan pengiriman JSON
   ============================================================== */
// Halaman ini berada di /admin/assesmen, jadi alamat dasarnya sama dengan alamat halaman.
const ASESMEN_BASE = window.location.pathname.replace(/\/+$/, '');

// Nama skala di form -> kode di database
const KODE_SKALA = { depresi: 'depresi', kecemasan: 'cemas', stress: 'stres' };

let soalEdit = null;   // { id, no, pertanyaan, skala, jenis, aktif } soal yang sedang diedit
let soalHapus = null;  // { id, no, pertanyaan, skala, jenis } soal yang akan dihapus
let sedangMengirim = false;

function ambilCsrf() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) return meta.content;
    const input = document.querySelector('#formTambahSoal input[name="_token"]');
    return input ? input.value : '';
}

/** Kirim JSON ke server. Selalu mengembalikan { ok, status, data }. */
async function kirimJson(url, method, payload) {
    try {
        const res = await fetch(url, {
            method: method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': ambilCsrf(),
            },
            body: payload ? JSON.stringify(payload) : undefined,
        });

        const jenis = res.headers.get('content-type') || '';
        if (!jenis.includes('application/json')) {
            // biasanya sesi admin habis lalu diarahkan ke halaman login (HTML)
            return {
                ok: false,
                status: res.status,
                data: { message: 'Sesi admin berakhir atau server tidak merespons. Muat ulang halaman lalu masuk lagi.' },
            };
        }

        return { ok: res.ok, status: res.status, data: await res.json() };
    } catch (e) {
        return { ok: false, status: 0, data: { message: 'Tidak bisa terhubung ke server. Periksa koneksi lalu coba lagi.' } };
    }
}

/** Ambil pesan galat yang paling berguna dari balasan server. */
function pesanGalat(hasil) {
    const data = hasil.data || {};
    if (data.errors) {
        const pertama = Object.values(data.errors)[0];
        if (pertama && pertama.length) return pertama[0];
    }
    if (data.message) return data.message;
    if (hasil.status === 419) return 'Sesi habis. Muat ulang halaman lalu coba lagi.';
    return 'Terjadi kesalahan (kode ' + hasil.status + '). Muat ulang halaman lalu coba lagi.';
}

function kunciTombol(form, kunci) {
    sedangMengirim = kunci;
    if (!form) return;
    form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = kunci; });
}

function muatUlangKonfigurasi() {
    window.location.href = ASESMEN_BASE + '?tab=konfigurasi';
}

/* ==============================================================
   1. Modal Tambah Soal Open & Close
   ============================================================== */
function openTambahSoalModal() {
    const modal = document.getElementById('modalTambahSoal');
    if (!modal) return;

    siapkanFormTambah();
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('btnTambahSoalTarget');
    if (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            openTambahSoalModal();
        });
    }

    suntikStyleChip();

    // Klik nama kategori pada soal bertipe skala = memilih kategori (hanya satu)
    const wadahOpsi = document.getElementById('containerOpsiJawaban');
    if (wadahOpsi) {
        wadahOpsi.addEventListener('click', function (e) {
            const teks = e.target.closest('.tag-chip > span');
            if (!teks) return;
            if (document.getElementById('inputTipeJawaban').value !== 'skala') return;

            const chip = teks.closest('.tag-chip');
            wadahOpsi.querySelectorAll('.tag-chip').forEach(function (c) { c.classList.remove('is-selected'); });
            chip.classList.add('is-selected');
        });
    }
});

function closeTambahSoalModal(event) {
    if (event && event.target !== event.currentTarget) {
        return;
    }
    const modal = document.getElementById('modalTambahSoal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

/** Isi awal form tambah: soal penyebab (DASS-21 tidak bisa ditambah), bidang dikosongkan. */
function siapkanFormTambah() {
    const btnDass = document.getElementById('btnJenisDass');
    if (btnDass) {
        btnDass.disabled = true;
        btnDass.style.opacity = '0.5';
        btnDass.style.cursor = 'not-allowed';
        btnDass.title = 'DASS-21 tetap 21 butir dan tidak bisa ditambah';
    }

    setJenisSoal('penyebab');

    const teks = document.getElementById('teksPertanyaan');
    if (teks) teks.value = '';

    const urutan = document.getElementById('nomorUrutPenyebab');
    if (urutan) {
        urutan.value = '';
        urutan.placeholder = 'Otomatis';
    }

    setTipeJawaban(document.getElementById('inputTipeJawaban').value || 'pilihan_ganda');
}

/* ==============================================================
   2. Switcher Jenis Soal: DASS-21 vs Soal Penyebab
   ============================================================== */
function setJenisSoal(jenis) {
    const btnDass = document.getElementById('btnJenisDass');
    const btnPenyebab = document.getElementById('btnJenisPenyebab');
    const sectionDass = document.getElementById('sectionDass');
    const sectionPenyebab = document.getElementById('sectionPenyebab');
    const inputJenis = document.getElementById('inputJenisSoal');

    if (jenis === 'dass') {
        // DASS-21 harus tetap 21 butir (7 per skala): soal DASS tidak bisa ditambah dari sini.
        alert('Soal DASS-21 tetap 21 butir (7 per skala) dan tidak bisa ditambah. Gunakan "Soal Penyebab" untuk menambah soal.');
        return;
    }

    btnPenyebab.classList.add('is-active');
    btnDass.classList.remove('is-active');
    sectionPenyebab.style.display = 'block';
    sectionDass.style.display = 'none';
    if (inputJenis) inputJenis.value = 'penyebab';
}

/* ==============================================================
   3. Skala DASS-21 (Depresi | Kecemasan | Stress)
   ============================================================== */
function setSkalaDass(btn, skala) {
    const group = btn.closest('.pill-group');
    if (group) {
        group.querySelectorAll('.pill-btn').forEach(b => b.classList.remove('is-active'));
    }
    btn.classList.add('is-active');
    const input = document.getElementById('inputSkalaDass');
    if (input) input.value = skala;
}

/* ==============================================================
   4. Switcher Tipe Jawaban Soal Penyebab: Pilihan Ganda vs Skala 1 - 5
   ============================================================== */
function setTipeJawaban(tipe) {
    const btnPG = document.getElementById('btnTipePilihanGanda');
    const btnSkala = document.getElementById('btnTipeSkala');
    const cardSubKategori = document.getElementById('cardSubKategoriLainnya');
    const cardSkalaLabels = document.getElementById('cardSkalaLabels');
    const noteSkala = document.getElementById('noteSkalaPenyebab');
    const labelOpsi = document.getElementById('labelOpsiJawaban');
    const inputTipe = document.getElementById('inputTipeJawaban');
    const wadahOpsi = document.getElementById('containerOpsiJawaban');

    let petunjuk = document.getElementById('petunjukKategoriPenyebab');
    if (!petunjuk && wadahOpsi) {
        petunjuk = document.createElement('p');
        petunjuk.id = 'petunjukKategoriPenyebab';
        petunjuk.className = 'skala-note-text';
        petunjuk.textContent = 'Klik salah satu kategori untuk memilih kategori soal ini.';
        wadahOpsi.after(petunjuk);
    }

    if (wadahOpsi) wadahOpsi.dataset.tipe = tipe;

    if (tipe === 'pilihan_ganda') {
        btnPG.classList.add('is-active');
        btnSkala.classList.remove('is-active');
        cardSubKategori.style.display = 'block';
        cardSkalaLabels.style.display = 'none';
        noteSkala.style.display = 'none';
        if (petunjuk) petunjuk.style.display = 'none';
        if (labelOpsi) labelOpsi.textContent = 'Opsi Jawaban';
        if (inputTipe) inputTipe.value = 'pilihan_ganda';
        if (wadahOpsi) wadahOpsi.querySelectorAll('.tag-chip').forEach(function (c) { c.classList.remove('is-selected'); });
    } else {
        btnSkala.classList.add('is-active');
        btnPG.classList.remove('is-active');
        cardSubKategori.style.display = 'none';
        cardSkalaLabels.style.display = 'block';
        noteSkala.style.display = 'block';
        if (petunjuk) petunjuk.style.display = 'block';
        if (labelOpsi) labelOpsi.textContent = 'Kategori Penyebab';
        if (inputTipe) inputTipe.value = 'skala';
    }
}

/* ==============================================================
   5. Multi-Select Skala Tertinggi (Depresi, Kecemasan, Stress)
   ============================================================== */
function toggleMultiSkala(btn) {
    btn.classList.toggle('is-active');
}

/* ==============================================================
   6. Interaktivitas Tag Chips (Opsi Jawaban & Sub-kategori)
   ============================================================== */
function suntikStyleChip() {
    if (document.getElementById('styleChipTerpilih')) return;
    const style = document.createElement('style');
    style.id = 'styleChipTerpilih';
    style.textContent =
        '.tag-chip.is-selected{background:#80001E;border-color:#80001E;}' +
        '.tag-chip.is-selected > span{color:#fff;}' +
        '#containerOpsiJawaban[data-tipe="skala"] .tag-chip > span{cursor:pointer;}';
    document.head.appendChild(style);
}

function removeTagChip(delBtn) {
    const chip = delBtn.closest('.tag-chip');
    if (chip) {
        chip.remove();
    }
}

function createTagChipElement(text) {
    const chip = document.createElement('span');
    chip.className = 'tag-chip';

    const label = document.createElement('span');
    label.textContent = text; // textContent, bukan innerHTML, agar teks tidak dijalankan sebagai HTML

    const del = document.createElement('button');
    del.type = 'button';
    del.className = 'tag-chip__del';
    del.innerHTML = '&times;';
    del.setAttribute('onclick', 'removeTagChip(this)');

    chip.appendChild(label);
    chip.appendChild(del);
    return chip;
}

function tambahOpsiJawabanPrompt() {
    const text = prompt('Masukkan nama opsi / kategori baru:');
    if (text && text.trim()) {
        const container = document.getElementById('containerOpsiJawaban');
        const addBtn = container.querySelector('.btn-tambah-tag');
        const newChip = createTagChipElement(text.trim());
        container.insertBefore(newChip, addBtn);
    }
}

function tambahSubKategoriPrompt() {
    const text = prompt('Masukkan nama sub-kategori baru:');
    if (text && text.trim()) {
        const container = document.getElementById('containerSubKategori');
        const addBtn = container.querySelector('.btn-tambah-tag');
        const newChip = createTagChipElement(text.trim());
        container.insertBefore(newChip, addBtn);
    }
}

function ambilLabelChip(idWadah) {
    const wadah = document.getElementById(idWadah);
    if (!wadah) return [];
    return Array.from(wadah.querySelectorAll('.tag-chip > span:first-child'))
        .map(function (s) { return s.textContent.trim(); })
        .filter(Boolean);
}

/* ==============================================================
   7. Submit Handler Tambah Soal (soal penyebab)
   ============================================================== */
/** Kumpulkan isian form. Mengembalikan objek payload, atau string pesan jika isian belum lengkap. */
function kumpulkanPayloadPenyebab() {
    const pertanyaan = (document.getElementById('teksPertanyaan').value || '').trim();
    if (!pertanyaan) return 'Teks pertanyaan wajib diisi.';

    const tipe = document.getElementById('inputTipeJawaban').value;

    const tampil = Array.from(document.querySelectorAll('#sectionPenyebab .pill-btn--multi.is-active'))
        .map(function (b) { return KODE_SKALA[b.textContent.trim().toLowerCase()]; })
        .filter(Boolean);
    if (!tampil.length) return 'Pilih minimal satu skala pada "Tampil untuk skala tertinggi".';

    const payload = {
        jenis: 'penyebab',
        pertanyaan: pertanyaan,
        tipe_jawaban: tipe,
        tampil_untuk: tampil,
        aktif: document.getElementById('aktifPenyebab').checked,
    };

    const urutan = (document.getElementById('nomorUrutPenyebab').value || '').trim();
    if (urutan) payload.urutan = parseInt(urutan, 10);

    if (tipe === 'skala') {
        const terpilih = document.querySelector('#containerOpsiJawaban .tag-chip.is-selected > span:first-child');
        if (!terpilih) return 'Klik salah satu kategori penyebab untuk soal skala ini.';
        payload.kategori_penyebab = terpilih.textContent.trim();

        payload.label_skala_min = (document.querySelector('[name="label_skala_1"]').value || '').trim();
        payload.label_skala_maks = (document.querySelector('[name="label_skala_5"]').value || '').trim();
        if (!payload.label_skala_min || !payload.label_skala_maks) return 'Label angka 1 dan angka 5 wajib diisi.';
    } else {
        const opsi = ambilLabelChip('containerOpsiJawaban').map(function (label) {
            const o = { label: label };
            if (label.toLowerCase() === 'lainnya') {
                const sub = ambilLabelChip('containerSubKategori');
                if (sub.length) o.sub_kategori = sub.map(function (l) { return { label: l }; });
                if (document.getElementById('checkIsianSingkat').checked) o.isian = true;
            }
            return o;
        });
        if (opsi.length < 2) return 'Tambahkan minimal 2 opsi jawaban.';
        payload.opsi = opsi;

        if (opsi.some(function (o) { return o.isian; })) {
            payload.batas_karakter = parseInt(document.getElementById('batasKarakter').value, 10);
            payload.wajib_isi = document.getElementById('checkWajibDiisi').checked;
        }
    }

    return payload;
}

async function handleSimpanSoal(event) {
    event.preventDefault();
    if (sedangMengirim) return;

    const payload = kumpulkanPayloadPenyebab();
    if (typeof payload === 'string') {
        alert(payload);
        return;
    }

    const form = event.target;
    kunciTombol(form, true);
    const hasil = await kirimJson(ASESMEN_BASE, 'POST', payload);
    kunciTombol(form, false);

    if (!hasil.ok) {
        alert(pesanGalat(hasil));
        return;
    }

    alert(hasil.data.message || 'Soal penyebab berhasil ditambahkan.');
    muatUlangKonfigurasi();
}

/* ==============================================================
   8. Modal Edit Soal
   ============================================================== */
/**
 * Dipanggil dari tombol EDIT dengan atribut data-*:
 *   onclick="openEditSoalModal(this)"
 * (bentuk lama dengan parameter terpisah masih didukung, tetapi tidak bisa menyimpan tanpa id).
 */
function openEditSoalModal(a, pertanyaan, skala, id, jenis, aktif) {
    let info;
    if (a && a.dataset) {
        info = {
            id: a.dataset.id,
            no: a.dataset.no,
            pertanyaan: a.dataset.pertanyaan,
            skala: a.dataset.skala,
            jenis: a.dataset.jenis || 'dass',
            aktif: a.dataset.aktif !== '0',
        };
    } else {
        info = { id: id, no: a, pertanyaan: pertanyaan, skala: skala, jenis: jenis || 'dass', aktif: aktif !== false };
    }
    soalEdit = info;

    const modal = document.getElementById('modalEditSoal');
    if (!modal) return;

    const sub = document.getElementById('editModalSub');
    if (sub) {
        sub.textContent = info.jenis === 'dass'
            ? 'Soal DASS-21 nomor ' + info.no
            : 'Soal Penyebab nomor ' + info.no;
    }
    document.getElementById('editTeksPertanyaan').value = info.pertanyaan;

    const grup = document.getElementById('editSkalaGroup');
    const seksiSkala = grup ? grup.closest('.form-section') : null;
    const toggle = document.getElementById('editStatusToggle');
    const badge = modal.querySelector('.edit-status-box .badge-status-aktif');
    const catatan = pastikanCatatanKunci();

    if (info.jenis === 'dass') {
        // skala dan status soal DASS-21 dikunci
        if (seksiSkala) seksiSkala.style.display = '';
        if (grup) {
            grup.querySelectorAll('.pill-btn').forEach(function (b) {
                b.classList.toggle('is-active', b.textContent.trim().toLowerCase() === (info.skala || '').toLowerCase());
                b.style.pointerEvents = 'none';
                b.style.opacity = '0.7';
            });
        }
        toggle.checked = true;
        toggle.disabled = true;
        catatan.style.display = 'block';
    } else {
        // soal penyebab: tidak punya skala DASS, status boleh diubah
        if (seksiSkala) seksiSkala.style.display = 'none';
        toggle.disabled = false;
        toggle.checked = info.aktif;
        catatan.style.display = 'none';
    }

    if (badge) badge.textContent = toggle.checked ? 'Aktif' : 'Nonaktif';
    toggle.onchange = function () { if (badge) badge.textContent = toggle.checked ? 'Aktif' : 'Nonaktif'; };

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function pastikanCatatanKunci() {
    let n = document.getElementById('editKunciNote');
    if (!n) {
        n = document.createElement('p');
        n.id = 'editKunciNote';
        n.className = 'edit-soal-helper';
        n.style.marginTop = '8px';
        n.textContent = 'Skala dan status soal DASS-21 dikunci karena DASS-21 harus tetap 21 butir (7 per skala).';
        const grup = document.getElementById('editSkalaGroup');
        if (grup) grup.after(n);
    }
    return n;
}

function closeEditSoalModal(event) {
    if (event && event.target !== event.currentTarget) {
        return;
    }
    const modal = document.getElementById('modalEditSoal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function setEditSkala(btn) {
    const group = document.getElementById('editSkalaGroup');
    if (group) {
        group.querySelectorAll('.pill-btn').forEach(b => b.classList.remove('is-active'));
    }
    btn.classList.add('is-active');
}

async function handleSimpanEdit(event) {
    event.preventDefault();
    if (sedangMengirim) return;

    if (!soalEdit || !soalEdit.id) {
        alert('Soal tidak dikenali. Muat ulang halaman lalu coba lagi.');
        return;
    }

    const pertanyaan = (document.getElementById('editTeksPertanyaan').value || '').trim();
    if (!pertanyaan) {
        alert('Teks pertanyaan wajib diisi.');
        return;
    }

    const payload = { pertanyaan: pertanyaan };
    if (soalEdit.jenis === 'penyebab') {
        payload.aktif = document.getElementById('editStatusToggle').checked;
    }

    const form = event.target;
    kunciTombol(form, true);
    const hasil = await kirimJson(ASESMEN_BASE + '/' + encodeURIComponent(soalEdit.id), 'PUT', payload);
    kunciTombol(form, false);

    if (!hasil.ok) {
        alert(pesanGalat(hasil));
        return;
    }

    alert(hasil.data.message || 'Perubahan soal berhasil disimpan.');
    muatUlangKonfigurasi();
}

/* ==============================================================
   9. Modal Hapus Soal
   ============================================================== */
/**
 * Dipanggil dari tombol HAPUS dengan atribut data-*:
 *   onclick="openHapusSoalModal(this)"
 */
function openHapusSoalModal(a, pertanyaan, skala, id, jenis) {
    let info;
    if (a && a.dataset) {
        info = {
            id: a.dataset.id,
            no: a.dataset.no,
            pertanyaan: a.dataset.pertanyaan,
            skala: a.dataset.skala,
            jenis: a.dataset.jenis || 'dass',
        };
    } else {
        info = { id: id, no: a, pertanyaan: pertanyaan, skala: skala, jenis: jenis || 'dass' };
    }
    soalHapus = info;

    const modal = document.getElementById('modalHapusSoal');
    if (!modal) return;

    const preview = document.getElementById('hapusSoalPreviewText');
    if (preview) preview.textContent = info.pertanyaan;

    const judul = modal.querySelector('.hapus-soal-title');
    const desc = modal.querySelector('.hapus-soal-desc');
    const subdesc = modal.querySelector('.hapus-soal-subdesc');
    const tombolYa = modal.querySelector('.btn-modal-submit');

    if (info.jenis === 'dass') {
        // soal DASS-21 tidak bisa dihapus: jelaskan alasannya, jangan tawarkan tombol hapus
        if (judul) judul.textContent = 'Soal DASS-21 Tidak Bisa Dihapus';
        if (desc) desc.textContent = 'DASS-21 harus tetap 21 butir (7 per skala) agar skor dan kategorinya tetap valid.';
        if (subdesc) subdesc.textContent = 'Untuk memperbaiki isinya, gunakan Edit untuk mengubah teks pertanyaan.';
        if (tombolYa) tombolYa.style.display = 'none';
    } else {
        if (judul) judul.textContent = 'Hapus Soal Ini?';
        if (desc) desc.textContent = 'Soal akan dihapus. Jika soal ini sudah pernah dijawab mahasiswa, soal hanya dinonaktifkan agar jawaban lama tidak hilang.';
        if (subdesc) subdesc.textContent = 'Jika hanya ingin menyembunyikannya sementara, ubah status menjadi nonaktif lewat Edit.';
        if (tombolYa) tombolYa.style.display = '';
    }

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeHapusSoalModal(event) {
    if (event && event.target !== event.currentTarget) {
        return;
    }
    const modal = document.getElementById('modalHapusSoal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

async function handleConfirmHapus() {
    if (sedangMengirim) return;

    if (!soalHapus || !soalHapus.id) {
        alert('Soal tidak dikenali. Muat ulang halaman lalu coba lagi.');
        return;
    }
    if (soalHapus.jenis === 'dass') {
        alert('Soal DASS-21 tidak bisa dihapus.');
        return;
    }

    sedangMengirim = true;
    const hasil = await kirimJson(ASESMEN_BASE + '/' + encodeURIComponent(soalHapus.id), 'DELETE');
    sedangMengirim = false;

    if (!hasil.ok) {
        alert(pesanGalat(hasil));
        return;
    }

    alert(hasil.data.message || 'Soal berhasil dihapus.');
    muatUlangKonfigurasi();
}

/* ==============================================================
   10. Global Keydown Listener (ESC untuk tutup semua modal)
   ============================================================== */
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeTambahSoalModal();
        closeEditSoalModal();
        closeHapusSoalModal();
    }
});
