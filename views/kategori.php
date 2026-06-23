<?php
// ====================================================================
// POTONGAN KODE BARIS ATAS PADA FILE: views/kategori.php
// ====================================================================
session_start();
require_once '../config/koneksi.php';

// 1. Proteksi Global: Wajib login terlebih dahulu
if (!isset($_SESSION['auth_sikeugereja']) || $_SESSION['auth_sikeugereja'] !== true) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

// 2. REVISI UTAMA: Izinkan 'Admin Utama' DAN 'Admin Internal' untuk masuk ke halaman ini
if ($_SESSION['role'] !== 'Admin Utama' && $_SESSION['role'] !== 'Admin Internal') {
    echo "<script>alert('Akses Ditolak! Anda tidak memiliki otoritas membuka halaman ini.'); window.location.href='dashboard_admin.php';</script>";
    exit;
}

// ... lanjutkan ke sisa kode bawaan kategori.php kamu di bawahnya ...


$id_gereja_aktif = $_SESSION['id_gereja'];
$id_user_aktif   = $_SESSION['id_user'];
$page_title      = "Kategori Transaksi";
$active_menu     = "kategori";

// ========================================================
// 2. REVISI BACKEND ENGINE (PROSEDURAL CRUD KATEGORI + WARNA)
// ========================================================

// Handler A: Tambah Kategori Baru dengan Simpan Warna (Gambar 2)
if (isset($_GET['action']) && $_GET['action'] == 'insert' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_kategori  = mysqli_real_escape_string($koneksi, $_POST['nama_kategori']);
    $deskripsi      = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $warna_kategori = mysqli_real_escape_string($koneksi, $_POST['warna_kategori']);
    
    $query_ins = "INSERT INTO categories (nama_kategori, deskripsi, warna_kategori, id_gereja, created_at) 
                  VALUES ('$nama_kategori', '$deskripsi', '$warna_kategori', '$id_gereja_aktif', NOW())";
    if (mysqli_query($koneksi, $query_ins)) {
        $log = "Menambahkan kategori baru: " . $nama_kategori;
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log', NOW(), '$id_gereja_aktif')");
        header("Location: kategori.php?status=success&msg=ditambahkan");
        exit;
    }
}

// Handler B: Edit Kategori Berbasis Update Data & Warna (Gambar 3)
if (isset($_GET['action']) && $_GET['action'] == 'update' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kategori    = (int)$_POST['id_kategori'];
    $nama_kategori  = mysqli_real_escape_string($koneksi, $_POST['nama_kategori']);
    $deskripsi      = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $warna_kategori = mysqli_real_escape_string($koneksi, $_POST['warna_kategori']);
    
    $query_upd = "UPDATE categories SET nama_kategori='$nama_kategori', deskripsi='$deskripsi', warna_kategori='$warna_kategori', updated_at=NOW() WHERE id_kategori=$id_kategori AND id_gereja='$id_gereja_aktif'";
    if (mysqli_query($koneksi, $query_upd)) {
        $log = "Memperbarui data kategori: " . $nama_kategori;
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log', NOW(), '$id_gereja_aktif')");
        header("Location: kategori.php?status=success&msg=diperbarui");
        exit;
    }
}

// Handler C: Hapus Kategori Berfungsi Mutlak (Gambar 4)
if (isset($_GET['action']) && $_GET['action'] == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_del = (int)$_POST['id_kategori_hapus'];
    
    // VALIDASI: Cek apakah kategori ini sedang dipakai di tabel transaksi
    $cek_relasi = mysqli_query($koneksi, "SELECT id_transaksi FROM transactions WHERE id_kategori = $id_del AND id_gereja = '$id_gereja_aktif' LIMIT 1");
    if (mysqli_num_rows($cek_relasi) > 0) {
        // Jika ada transaksi yang memakai kategori ini, tolak penghapusan
        header("Location: kategori.php?status=error&msg=dipakai");
        exit;
    }
    
    $res_name = mysqli_query($koneksi, "SELECT nama_kategori FROM categories WHERE id_kategori=$id_del AND id_gereja='$id_gereja_aktif'");
    if (mysqli_num_rows($res_name) > 0) {
        $nama_kat_del = mysqli_fetch_assoc($res_name)['nama_kategori'];
        mysqli_query($koneksi, "DELETE FROM categories WHERE id_kategori=$id_del");
        
        $log = "Menghapus kategori pos kas: " . $nama_kat_del;
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log', NOW(), '$id_gereja_aktif')");
        header("Location: kategori.php?status=success&msg=dihapus");
        exit;
    }
}

// Handler D: AJAX Fetch Data Tunggal
if (isset($_GET['action']) && $_GET['action'] == 'get_data' && isset($_GET['id'])) {
    $id_ajax = (int)$_GET['id'];
    $query_ajax = mysqli_query($koneksi, "SELECT * FROM categories WHERE id_kategori=$id_ajax AND id_gereja='$id_gereja_aktif'");
    echo json_encode(mysqli_fetch_assoc($query_ajax));
    exit;
}

// 3. KOTAK METRIK ATAS
$total_kategori_box = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_kategori) as total FROM categories WHERE id_gereja='$id_gereja_aktif'"))['total'] ?? 0;
$total_pemasukan_box = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions WHERE jenis='Pemasukan' AND id_gereja='$id_gereja_aktif'"))['total'] ?? 0;
$total_pengeluaran_box = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions WHERE jenis='Pengeluaran' AND id_gereja='$id_gereja_aktif'"))['total'] ?? 0;

include '../templates/header.php';
include '../templates/sidebar_admin.php';
?>

<div class="space-y-6">
    
    <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-xs font-semibold flex items-center gap-2 animate-in fade-in duration-200">
            <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
            <span>Data kategori pos keuangan berhasil <?= htmlspecialchars($_GET['msg']); ?>!</span>
        </div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] == 'error' && $_GET['msg'] == 'dipakai'): ?>
        <div class="p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-xs font-semibold flex items-center gap-2 animate-in fade-in duration-200">
            <i data-lucide="alert-triangle" class="w-4 h-4 flex-shrink-0"></i>
            <span>Gagal menghapus! Kategori ini tidak bisa dihapus karena masih digunakan oleh satu atau lebih transaksi keuangan.</span>
        </div>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Kategori Transaksi</h1>
            <p class="text-xs text-slate-400 mt-0.5">Kelola kategori untuk mengklasifikasikan transaksi keuangan</p>
        </div>
        <button onclick="bukaModalTambahKategori()" class="bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold py-2.5 px-4 rounded-xl shadow-md flex items-center gap-1.5 transition-all">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Kategori
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm">
            <p class="text-[11px] text-slate-400 font-semibold">Total Kategori</p>
            <p class="text-xl font-extrabold text-blue-600 mt-1"><?= $total_kategori_box; ?> Kategori</p>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm">
            <p class="text-[11px] text-slate-400 font-semibold">Total Pemasukan</p>
            <p class="text-xl font-extrabold text-emerald-600 mt-1">Rp <?= number_format($total_pemasukan_box, 0, ',', '.'); ?></p>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm">
            <p class="text-[11px] text-slate-400 font-semibold">Total Pengeluaran</p>
            <p class="text-xl font-extrabold text-red-500 mt-1">Rp <?= number_format($total_pengeluaran_box, 0, ',', '.'); ?></p>
        </div>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[#64748B] font-bold">
                        <th class="p-4 w-52">KATEGORI</th>
                        <th class="p-4">DESKRIPSI</th>
                        <th class="p-4 w-40 text-center">JUMLAH TRANSAKSI</th>
                        <th class="p-4 w-44 text-right">TOTAL SALDO</th>
                        <th class="p-4 w-28 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php
                    $query_list = "SELECT * FROM categories WHERE id_gereja = '$id_gereja_aktif' ORDER BY id_kategori ASC";
                    $res_list = mysqli_query($koneksi, $query_list);

                    if (mysqli_num_rows($res_list) > 0) {
                        while ($row = mysqli_fetch_assoc($res_list)) {
                            $id_kat_loop = $row['id_kategori'];
                            $warna_badges = $row['warna_kategori'] ?: 'bg-blue-500';

                            // Agregasi jumlah transaksi dan saldo
                            $jumlah_transaksi_kategori = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_transaksi) as total FROM transactions WHERE id_kategori=$id_kat_loop AND id_gereja='$id_gereja_aktif'"))['total'] ?? 0;
                            $sum_in  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions WHERE id_kategori=$id_kat_loop AND jenis='Pemasukan' AND id_gereja='$id_gereja_aktif'"))['total'] ?? 0;
                            $sum_out = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions WHERE id_kategori=$id_kat_loop AND jenis='Pengeluaran' AND id_gereja='$id_gereja_aktif'"))['total'] ?? 0;
                            $saldo_bersih_kategori = $sum_in - $sum_out;
                            ?>
                            <tr class="hover:bg-slate-50/40">
                                <td class="p-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-xl <?= $warna_badges; ?> text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                                            <i data-lucide="tag" class="w-4 h-4"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800"><?= $row['nama_kategori']; ?></p>
                                            <p class="text-[10px] text-slate-400 font-mono mt-0.5">KAT-<?= str_pad($row['id_kategori'], 3, "0", STR_PAD_LEFT); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 text-slate-500 font-medium leading-relaxed"><?= $row['deskripsi'] ?: '-'; ?></td>
                                <td class="p-4 text-center font-semibold text-slate-700"><?= $jumlah_transaksi_kategori; ?> transaksi</td>
                                <td class="p-4 text-right font-bold text-[13px] <?= $saldo_bersih_kategori >= 0 ? 'text-emerald-600' : 'text-red-500'; ?>">
                                    <?= $saldo_bersih_kategori >= 0 ? '+Rp ' : '-Rp '; ?><?= number_format(abs($saldo_bersih_kategori), 0, ',', '.'); ?>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center justify-center gap-3 text-slate-400">
                                        <button onclick="bukaModalEditKategori(<?= $row['id_kategori']; ?>)" class="hover:text-amber-600 transition-colors"><i data-lucide="edit-3" class="w-4 h-4"></i></button>
                                        <button onclick="bukaModalHapusKategori(<?= $row['id_kategori']; ?>, '<?= $row['nama_kategori']; ?>')" class="hover:text-red-600 transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo "<tr><td colspan='5' class='p-12 text-center text-slate-400 font-medium bg-slate-50/10'>Belum ada data kategori.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="modalTambahKategori" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-6 relative animate-in fade-in zoom-in-95 duration-150">
        <button onclick="tutupModalTambahKategori()" class="absolute right-4 top-4 p-1.5 rounded-full text-slate-400 bg-slate-50 hover:bg-slate-100 transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        <h3 class="text-base font-bold text-slate-900 border-b pb-3 tracking-tight">Tambah Kategori Baru</h3>
        
        <form action="kategori.php?action=insert" method="POST" class="space-y-4 pt-4">
            <input type="hidden" name="warna_kategori" id="formAddWarnaValue" value="bg-blue-500">
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Nama Kategori *</label>
                <input type="text" name="nama_kategori" placeholder="Contoh: Kolekte Umum" required
                    class="w-full p-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-800 font-medium">
            </div>
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Deskripsi</label>
                <textarea name="deskripsi" rows="3" placeholder="Deskripsi singkat kategori ini..."
                    class="w-full p-3 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 resize-none text-slate-700 leading-relaxed"></textarea>
            </div>
            
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-2">Warna Kategori</label>
                <div class="flex flex-wrap gap-2.5 items-center" id="wadahPaletWarnaAdd">
                    <button type="button" onclick="pilihWarnaProsedural('add', 'bg-blue-500', this)" class="w-6 h-6 rounded-full bg-blue-500 ring-4 ring-blue-500/30 transition-all"></button>
                    <button type="button" onclick="pilihWarnaProsedural('add', 'bg-emerald-500', this)" class="w-6 h-6 rounded-full bg-emerald-500 transition-all"></button>
                    <button type="button" onclick="pilihWarnaProsedural('add', 'bg-amber-500', this)" class="w-6 h-6 rounded-full bg-amber-500 transition-all"></button>
                    <button type="button" onclick="pilihWarnaProsedural('add', 'bg-red-500', this)" class="w-6 h-6 rounded-full bg-red-500 transition-all"></button>
                    <button type="button" onclick="pilihWarnaProsedural('add', 'bg-purple-500', this)" class="w-6 h-6 rounded-full bg-purple-500 transition-all"></button>
                    <button type="button" onclick="pilihWarnaProsedural('add', 'bg-sky-500', this)" class="w-6 h-6 rounded-full bg-sky-500 transition-all"></button>
                    <button type="button" onclick="pilihWarnaProsedural('add', 'bg-pink-500', this)" class="w-6 h-6 rounded-full bg-pink-500 transition-all"></button>
                    <button type="button" onclick="pilihWarnaProsedural('add', 'bg-teal-500', this)" class="w-6 h-6 rounded-full bg-teal-500 transition-all"></button>
                    <button type="button" onclick="pilihWarnaProsedural('add', 'bg-slate-500', this)" class="w-6 h-6 rounded-full bg-slate-500 transition-all"></button>
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="tutupModalTambahKategori()" class="flex-1 py-2.5 border border-slate-200 rounded-xl text-xs font-bold text-slate-500 hover:bg-slate-50">Batal</button>
                <button type="submit" class="flex-1 py-2.5 bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-md flex items-center justify-center gap-1"><i data-lucide="check" class="w-4 h-4"></i> Tambah Kategori</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEditKategori" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-6 relative animate-in fade-in zoom-in-95 duration-150">
        <button onclick="tutupModalEditKategori()" class="absolute right-4 top-4 p-1.5 rounded-full text-slate-400 bg-slate-50 hover:bg-slate-100 transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        <h3 class="text-base font-bold text-slate-900 border-b pb-3 tracking-tight">Edit Kategori</h3>
        
        <form action="kategori.php?action=update" method="POST" class="space-y-4 pt-4">
            <input type="hidden" name="id_kategori" id="formEditId">
            <input type="hidden" name="warna_kategori" id="formEditWarnaValue" value="bg-blue-500">
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Nama Kategori *</label>
                <input type="text" name="nama_kategori" id="formEditNama" required
                    class="w-full p-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-800 font-medium">
            </div>
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Deskripsi</label>
                <textarea name="deskripsi" id="formEditDeskripsi" rows="3"
                    class="w-full p-3 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 resize-none text-slate-700 leading-relaxed"></textarea>
            </div>
            
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-2">Warna Kategori</label>
                <div class="flex flex-wrap gap-2.5 items-center" id="wadahPaletWarnaEdit">
                    <button type="button" data-color="bg-blue-500" onclick="pilihWarnaProsedural('edit', 'bg-blue-500', this)" class="w-6 h-6 rounded-full bg-blue-500 transition-all"></button>
                    <button type="button" data-color="bg-emerald-500" onclick="pilihWarnaProsedural('edit', 'bg-emerald-500', this)" class="w-6 h-6 rounded-full bg-emerald-500 transition-all"></button>
                    <button type="button" data-color="bg-amber-500" onclick="pilihWarnaProsedural('edit', 'bg-amber-500', this)" class="w-6 h-6 rounded-full bg-amber-500 transition-all"></button>
                    <button type="button" data-color="bg-red-500" onclick="pilihWarnaProsedural('edit', 'bg-red-500', this)" class="w-6 h-6 rounded-full bg-red-500 transition-all"></button>
                    <button type="button" data-color="bg-purple-500" onclick="pilihWarnaProsedural('edit', 'bg-purple-500', this)" class="w-6 h-6 rounded-full bg-purple-500 transition-all"></button>
                    <button type="button" data-color="bg-sky-500" onclick="pilihWarnaProsedural('edit', 'bg-sky-500', this)" class="w-6 h-6 rounded-full bg-sky-500 transition-all"></button>
                    <button type="button" data-color="bg-pink-500" onclick="pilihWarnaProsedural('edit', 'bg-pink-500', this)" class="w-6 h-6 rounded-full bg-pink-500 transition-all"></button>
                    <button type="button" data-color="bg-teal-500" onclick="pilihWarnaProsedural('edit', 'bg-teal-500', this)" class="w-6 h-6 rounded-full bg-teal-500 transition-all"></button>
                    <button type="button" data-color="bg-slate-500" onclick="pilihWarnaProsedural('edit', 'bg-slate-500', this)" class="w-6 h-6 rounded-full bg-slate-500 transition-all"></button>
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="tutupModalEditKategori()" class="flex-1 py-2.5 border border-slate-200 rounded-xl text-xs font-bold text-slate-500 hover:bg-slate-50">Batal</button>
                <button type="submit" class="flex-1 py-2.5 bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-md flex items-center justify-center gap-1"><i data-lucide="check" class="w-4 h-4"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<div id="modalHapusKategori" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl p-6 text-center space-y-5 relative animate-in fade-in zoom-in-95 duration-150">
        <button type="button" onclick="tutupModalHabor() /* penormalan */ ;tutupModalHapusKategori()" class="absolute right-4 top-4 text-slate-400 p-1.5 hover:bg-slate-100 bg-slate-50 rounded-full transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        <div class="w-12 h-12 rounded-full bg-red-50 border border-red-100 text-red-500 flex items-center justify-center mx-auto"><i data-lucide="alert-circle" class="w-5 h-5"></i></div>
        <div>
            <h3 class="text-base font-bold text-slate-900 tracking-tight">Hapus Kategori</h3>
            <p class="text-[11px] text-[#64748B] mt-0.5">Tindakan ini tidak dapat dibatalkan.</p>
        </div>
        <p class="text-xs text-slate-500 leading-relaxed px-1">Apakah Anda yakin ingin menghapus kategori <span id="textTargetLabelHapus" class="font-bold text-slate-900"></span>? Tindakan ini tidak dapat dibatalkan.</p>
        
        <form action="kategori.php?action=delete" method="POST">
            <input type="hidden" name="id_kategori_hapus" id="formHapusId">
            <div class="flex gap-3 pt-1">
                <button type="button" onclick="tutupModalHapusKategori()" class="flex-1 py-2.5 border border-slate-200 rounded-xl text-xs font-bold text-slate-500 hover:bg-slate-50 transition-all">Batal</button>
                <button type="submit" class="flex-1 py-2.5 bg-red-500 hover:bg-red-600 text-white text-xs font-bold rounded-xl shadow-md flex items-center justify-center gap-1 transition-all"><i data-lucide="trash-2" class="w-4 h-4"></i> Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaModalTambahKategori() {
        document.getElementById("modalTambahKategori").classList.remove("hidden");
    }
    function tutupModalTambahKategori() {
        document.getElementById("modalTambahKategori").classList.add("hidden");
    }

    // Fungsi pengatur ring cincin fokus saat warna di-tap (Gambar 2 & 3)
    function pilihWarnaProsedural(scope, warnaClass, elementTombol) {
        if (scope === 'add') {
            document.getElementById("formAddWarnaValue").value = warnaClass;
            const tombols = document.getElementById("wadahPaletWarnaAdd").getElementsByTagName('button');
            for (let i = 0; i < tombols.length; i++) { tombols[i].classList.remove('ring-4', 'ring-blue-500/30'); }
        } else {
            document.getElementById("formEditWarnaValue").value = warnaClass;
            const tombols = document.getElementById("wadahPaletWarnaEdit").getElementsByTagName('button');
            for (let i = 0; i < tombols.length; i++) { tombols[i].classList.remove('ring-4', 'ring-blue-500/30'); }
        }
        elementTombol.classList.add('ring-4', 'ring-blue-500/30');
    }

    function bukaModalEditKategori(id) {
        fetch('kategori.php?action=get_data&id=' + id)
            .then(res => res.json())
            .then(data => {
                document.getElementById("formEditId").value = data.id_kategori;
                document.getElementById("formEditNama").value = data.nama_kategori;
                document.getElementById("formEditDeskripsi").value = data.deskripsi;
                document.getElementById("formEditWarnaValue").value = data.warna_kategori;
                
                // Set cincin fokus pada warna bawaan database
                const tombols = document.getElementById("wadahPaletWarnaEdit").getElementsByTagName('button');
                for (let i = 0; i < tombols.length; i++) {
                    tombols[i].classList.remove('ring-4', 'ring-blue-500/30');
                    if (tombols[i].getAttribute('data-color') === data.warna_kategori) {
                        tombols[i].classList.add('ring-4', 'ring-blue-500/30');
                    }
                }
                document.getElementById("modalEditKategori").classList.remove("hidden");
            });
    }
    function tutupModalEditKategori() {
        document.getElementById("modalEditKategori").classList.add("hidden");
    }

    function bukaModalHapusKategori(id, nama) {
        document.getElementById("formHapusId").value = id;
        document.getElementById("textTargetLabelHapus").innerText = '"' + nama + '"';
        document.getElementById("modalHapusKategori").classList.remove("hidden");
    }
    function tutupModalHapusKategori() {
        document.getElementById("modalHapusKategori").classList.add("hidden");
    }
    function tutupModalHabor(){ /* safety bridge wrapper */ }
</script>

<?php include '../templates/footer.php'; ?>