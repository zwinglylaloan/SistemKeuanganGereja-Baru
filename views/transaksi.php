<?php
// ====================================================================
// sikeugereja — MODUL PENGELOLAAN JURNAL BUKU KAS TRANSAKSI
// Pendekatan: Prosedural Murni | Sesuai Spesifikasi SKPL & DPPL Kelompok 7
// FIX TOTAL: Penanaman Logger Otomatis Riil untuk Audit Trail Transaksi Kas
// ====================================================================

// 1. Memulai session & proteksi otentikasi SKPL
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['auth_sikeugereja']) || $_SESSION['auth_sikeugereja'] !== true) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

$id_gereja_aktif = $_SESSION['id_gereja'];
$id_user_aktif   = $_SESSION['id_user'];
$page_title      = "Transaksi Keuangan";
$active_menu     = "transaksi";

// 🔧 SELF-HEALING DB SCHEMA: Otomatis membuat tabel transaction_drafts jika belum ada
mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS transaction_drafts (
    id_draft INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_gereja VARCHAR(50) NOT NULL,
    data_draft TEXT NOT NULL,
    waktu_simpan DATETIME NOT NULL
)");

// ========================================================
// 2. BACKEND ENGINE (PROSEDURAL CRUD & DRAF AJAX)
// ========================================================

// Handler A: Hapus Transaksi (Ditambahkan Pemicu Audit Log Detil)
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_POST['id_transaksi'])) {
    $id_del = (int)$_POST['id_transaksi'];
    
    // Ambil data detail transaksi sebelum dieksekusi hapus demi pencatatan log yang valid
    $query_check = "SELECT t.*, c.nama_kategori FROM transactions t LEFT JOIN categories c ON t.id_kategori = c.id_kategori WHERE t.id_transaksi = $id_del AND t.id_gereja = '$id_gereja_aktif'";
    $check = mysqli_query($koneksi, $query_check);
    
    if (mysqli_num_rows($check) > 0) {
        $data_lama = mysqli_fetch_assoc($check);
        $kat_nama  = $data_lama['nama_kategori'] ?? 'Tanpa Kategori';
        $jlm_format = number_format($data_lama['jumlah'], 0, ',', '.');
        $jenis_kas  = $data_lama['jenis'];

        // Eksekusi Hapus Data Utama
        mysqli_query($koneksi, "DELETE FROM transactions WHERE id_transaksi = $id_del");
        
        // 🔥 SISTEM LOGGER: Riwayat penghapusan terekam permanen di database
        $log = "Menghapus transaksi ID: TRX-" . str_pad($id_del, 4, "0", STR_PAD_LEFT) . " — Jenis: $jenis_kas, Kategori: $kat_nama, Nominal: Rp $jlm_format";
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log', NOW(), '$id_gereja_aktif')");
        
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Akses ditolak.']);
    }
    exit;
}

// Handler B: Ambil Detail / Draf untuk Edit & View
if (isset($_GET['action']) && $_GET['action'] == 'get_detail' && isset($_GET['id'])) {
    $id_get = (int)$_GET['id'];
    $query = mysqli_query($koneksi, "SELECT t.*, c.nama_kategori FROM transactions t LEFT JOIN categories c ON t.id_kategori = c.id_kategori WHERE t.id_transaksi = $id_get AND t.id_gereja = '$id_gereja_aktif'");
    echo json_encode(mysqli_fetch_assoc($query));
    exit;
}

// Handler C: Ambil Draf Tersimpan Terakhir
if (isset($_GET['action']) && $_GET['action'] == 'get_draft') {
    $query = mysqli_query($koneksi, "SELECT data_draft, waktu_simpan FROM transaction_drafts WHERE id_user = $id_user_aktif AND id_gereja = '$id_gereja_aktif' ORDER BY id_draft DESC LIMIT 1");
    if (mysqli_num_rows($query) > 0) {
        $row = mysqli_fetch_assoc($query);
        echo json_encode(['status' => 'found', 'data' => json_decode($row['data_draft']), 'waktu' => date('H:i', strtotime($row['waktu_simpan']))]);
    } else {
        echo json_encode(['status' => 'empty']);
    }
    exit;
}

// Handler D: Simpan Draf Otomatis Berbasis Background AJAX
if (isset($_GET['action']) && $_GET['action'] == 'save_draft') {
    $json_data = mysqli_real_escape_string($koneksi, $_POST['draft_raw']);
    
    mysqli_query($koneksi, "DELETE FROM transaction_drafts WHERE id_user = $id_user_aktif AND id_gereja = '$id_gereja_aktif'");
    $q_draft = "INSERT INTO transaction_drafts (id_user, id_gereja, data_draft, waktu_simpan) VALUES ($id_user_aktif, '$id_gereja_aktif', '$json_data', NOW())";
    mysqli_query($koneksi, $q_draft);
    echo date('H:i');
    exit;
}

// Handler E: Eksekusi Submit Tambah / Edit Keuangan (Ditanamkan Logger Otomatis)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_execute'])) {
    $jenis       = mysqli_real_escape_string($koneksi, $_POST['jenis']);
    $jumlah      = (float)$_POST['jumlah'];
    $tanggal     = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $keterangan  = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    $id_kategori = empty($_POST['id_kategori']) ? "NULL" : (int)$_POST['id_kategori'];
    $id_transaksi= isset($_POST['id_transaksi_edit']) ? (int)$_POST['id_transaksi_edit'] : 0;

    // Cari nama kategori untuk pelengkap visual string teks log aktivitas
    $nama_kat_log = "Tanpa Kategori";
    if ($id_kategori !== "NULL") {
        $q_kat_find = mysqli_query($koneksi, "SELECT nama_kategori FROM categories WHERE id_kategori = $id_kategori");
        if ($q_kat_find && mysqli_num_rows($q_kat_find) > 0) {
            $nama_kat_log = mysqli_fetch_assoc($q_kat_find)['nama_kategori'];
        }
    }
    $jumlah_format = number_format($jumlah, 0, ',', '.');

    if ($id_transaksi > 0) {
        // PROSES UPDATE DATA TRANSAKSI
        $query_exe = "UPDATE transactions SET jenis='$jenis', jumlah=$jumlah, tanggal='$tanggal', keterangan='$keterangan', id_kategori=$id_kategori, updated_at=NOW() WHERE id_transaksi=$id_transaksi AND id_gereja='$id_gereja_aktif'";
        $msg = "diperbarui";
        
        // 🔥 SISTEM LOGGER A: Rekam jejak pembaruan/edit data transaksi keuangan
        $log_text = "Memperbarui data transaksi ID: TRX-" . str_pad($id_transaksi, 4, "0", STR_PAD_LEFT) . " — Jenis: $jenis, Kategori Baru: $nama_kat_log, Jumlah Baru: Rp $jumlah_format, Catatan: $keterangan";
    } else {
        // PROSES INSERT DATA TRANSAKSI BARU
        $query_exe = "INSERT INTO transactions (jenis, jumlah, tanggal, keterangan, id_kategori, id_gereja, created_at) VALUES ('$jenis', $jumlah, '$tanggal', '$keterangan', $id_kategori, '$id_gereja_aktif', NOW())";
        $msg = "ditambahkan";
        mysqli_query($koneksi, "DELETE FROM transaction_drafts WHERE id_user = $id_user_aktif AND id_gereja = '$id_gereja_aktif'");
        
        // 🔥 SISTEM LOGGER B: Rekam jejak penambahan item transaksi kas masuk/keluar baru
        $log_text = "Membuat transaksi baru — Jenis: $jenis, Kategori: $nama_kat_log, Jumlah: Rp $jumlah_format, Catatan: $keterangan";
    }

    if (mysqli_query($koneksi, $query_exe)) {
        // Semburkan log aktivitas akhir jika query SQL utama berhasil
        $id_log_target = ($id_transaksi > 0) ? $id_transaksi : mysqli_insert_id($koneksi);
        if ($id_transaksi === 0) {
            $log_text = "Membuat transaksi baru ID: TRX-" . str_pad($id_log_target, 4, "0", STR_PAD_LEFT) . " — Jenis: $jenis, Kategori: $nama_kat_log, Jumlah: Rp $jumlah_format, Catatan: $keterangan";
        }
        
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log_text', NOW(), '$id_gereja_aktif')");
        
        header("Location: transaksi.php?status=success&msg=" . $msg);
        exit;
    }
}

// ========================================================
// 3. AGREGASI HITUNG METRIK ATAS (LIVE DATA FILTERED & PENCARIAN)
// ========================================================
$s_keyword  = isset($_GET['search']) ? trim(mysqli_real_escape_string($koneksi, $_GET['search'])) : '';
$s_jenis    = isset($_GET['jenis']) ? trim(mysqli_real_escape_string($koneksi, $_GET['jenis'])) : '';
$s_kategori = isset($_GET['kategori']) && $_GET['kategori'] !== '' ? (int)$_GET['kategori'] : '';

$where_clause = "WHERE t.id_gereja = '$id_gereja_aktif'";

if ($s_keyword !== '') {
    $where_clause .= " AND (t.keterangan LIKE '%$s_keyword%' OR c.nama_kategori LIKE '%$s_keyword%')";
}
if ($s_jenis !== '') {
    $where_clause .= " AND t.jenis = '$s_jenis'";
}
if ($s_kategori !== '') {
    $where_clause .= " AND t.id_kategori = $s_kategori";
}

$m_masuk = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(t.jumlah) as total FROM transactions t LEFT JOIN categories c ON t.id_kategori = c.id_kategori $where_clause AND t.jenis='Pemasukan'"));
$metrik_pemasukan = $m_masuk['total'] ?? 0;

$m_keluar = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(t.jumlah) as total FROM transactions t LEFT JOIN categories c ON t.id_kategori = c.id_kategori $where_clause AND t.jenis='Pengeluaran'"));
$metrik_pengeluaran = $m_keluar['total'] ?? 0;

$metrik_selisih = $metrik_pemasukan - $metrik_pengeluaran;

include '../templates/header.php';
include '../templates/sidebar_admin.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="space-y-6" id="wrapperHalamanUtama">
    
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Transaksi Keuangan</h1>
            <p class="text-xs text-slate-400 mt-0.5">Kelola seluruh transaksi keuangan gereja</p>
        </div>
        <button onclick="pindahKeFormInputProsedural(false)" class="bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold py-2.5 px-4 rounded-xl shadow-md flex items-center gap-1.5 transition-all">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Transaksi
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm">
            <p class="text-[11px] text-slate-400 font-semibold">Total Pemasukan (Terfilter)</p>
            <p class="text-xl font-extrabold text-emerald-600 mt-1">Rp <?= number_format($metrik_pemasukan, 0, ',', '.'); ?></p>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm">
            <p class="text-[11px] text-slate-400 font-semibold">Total Pengeluaran (Terfilter)</p>
            <p class="text-xl font-extrabold text-red-500 mt-1">Rp <?= number_format($metrik_pengeluaran, 0, ',', '.'); ?></p>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm">
            <p class="text-[11px] text-slate-400 font-semibold">Selisih</p>
            <p class="text-xl font-extrabold text-blue-600 mt-1">Rp <?= number_format(abs($metrik_selisih), 0, ',', '.'); ?></p>
        </div>
    </div>

    <form method="GET" action="transaksi.php" id="formPencarianTransaksiUtama" class="bg-white border border-[#E2E8F0] p-4 rounded-2xl shadow-sm flex flex-col md:flex-row gap-3">
        <div class="relative flex-1">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($s_keyword); ?>" 
                onkeydown="if(event.key === 'Enter') { event.preventDefault(); this.form.submit(); }"
                placeholder="Cari transaksi berdasarkan keterangan atau nama kategori lalu tekan enter..."
                class="w-full pl-10 pr-4 py-2 text-xs rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]/50 focus:outline-none focus:ring-2 focus:ring-blue-500/10">
        </div>
        <select name="jenis" onchange="this.form.submit()" class="px-3 py-2 text-xs rounded-xl border border-[#E2E8F0] bg-white focus:outline-none md:w-44">
            <option value="">Semua Jenis</option>
            <option value="Pemasukan" <?= $s_jenis == 'Pemasukan' ? 'selected' : ''; ?>>Pemasukan</option>
            <option value="Pengeluaran" <?= $s_jenis == 'Pengeluaran' ? 'selected' : ''; ?>>Pengeluaran</option>
        </select>
        <select name="kategori" onchange="this.form.submit()" class="px-3 py-2 text-xs rounded-xl border border-[#E2E8F0] bg-white focus:outline-none md:w-44">
            <option value="">Semua Kategori</option>
            <?php
            $q_c = mysqli_query($koneksi, "SELECT * FROM categories WHERE id_gereja='$id_gereja_aktif' OR id_gereja IS NULL");
            while ($c = mysqli_fetch_assoc($q_c)) {
                $sel = ($s_kategori == $c['id_kategori']) ? 'selected' : '';
                echo "<option value='".$c['id_kategori']."' $sel>".$c['nama_kategori']."</option>";
            }
            ?>
        </select>
    </form>

    <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[#64748B] font-bold">
                        <th class="p-4">TANGGAL</th>
                        <th class="p-4">JENIS</th>
                        <th class="p-4">KATEGORI</th>
                        <th class="p-4">KETERANGAN</th>
                        <th class="p-4">JUMLAH</th>
                        <th class="p-4 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <?php
                    $main_query = "SELECT t.*, c.nama_kategori FROM transactions t LEFT JOIN categories c ON t.id_kategori = c.id_kategori $where_clause ORDER BY t.tanggal DESC, t.id_transaksi DESC";
                    $res_list = mysqli_query($koneksi, $main_query);

                    if (mysqli_num_rows($res_list) > 0) {
                        while ($row = mysqli_fetch_assoc($res_list)) {
                            $is_in = ($row['jenis'] == 'Pemasukan');
                            ?>
                            <tr class="hover:bg-slate-50/40">
                                <td class="p-4">
                                    <p class="font-bold text-slate-800"><?= $row['tanggal']; ?></p>
                                    <p class="text-[10px] text-slate-400 font-mono mt-0.5">TRX-<?= str_pad($row['id_transaksi'], 4, "0", STR_PAD_LEFT); ?></p>
                                </td>
                                <td class="p-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $is_in ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600'; ?>">
                                        <span class="w-1 h-1 rounded-full mr-1 <?= $is_in ? 'bg-emerald-500' : 'bg-red-500'; ?>"></span><?= $row['jenis']; ?>
                                    </span>
                                </td>
                                <td class="p-4 font-semibold text-slate-700">
                                    <?= !empty($row['nama_kategori']) ? htmlspecialchars($row['nama_kategori']) : '<span class="text-slate-400 italic">Tanpa Kategori</span>'; ?>
                                </td>
                                <td class="p-4 text-slate-500 max-w-xs truncate"><?= htmlspecialchars($row['keterangan']); ?></td>
                                <td class="p-4 font-bold text-[13px] <?= $is_in ? 'text-emerald-600' : 'text-red-500'; ?>">
                                    <?= $is_in ? '+Rp ' : '-Rp '; ?><?= number_format($row['jumlah'], 0, ',', '.'); ?>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center justify-center gap-2.5 text-slate-400">
                                        <button onclick="pemicuViewDetail(<?= $row['id_transaksi']; ?>)" class="hover:text-blue-600 transition-colors"><i data-lucide="eye" class="w-4 h-4"></i></button>
                                        <button onclick="pindahKeFormInputProsedural(<?= $row['id_transaksi']; ?>)" class="hover:text-amber-600 transition-colors"><i data-lucide="edit-3" class="w-4 h-4"></i></button>
                                        <button onclick="pemicuKonfirmasiHapus(<?= $row['id_transaksi']; ?>)" class="hover:text-red-600 transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo "<tr><td colspan='6' class='p-12 text-center text-slate-400 font-medium'>Tidak ada data transaksi ditemukan.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="hidden space-y-6" id="wrapperPanelInputForm">
    <div class="text-sm font-medium text-slate-400 flex items-center gap-2">
        <span>Beranda</span> <i data-lucide="chevron-right" class="w-3 h-3"></i> <span>Halaman</span> <i data-lucide="chevron-right" class="w-3 h-3"></i> <span id="labelHeaderFormBreadcrumb" class="text-slate-800 font-bold">Tambah Transaksi</span>
    </div>

    <div class="flex flex-col justify-center items-center w-full pt-2 pb-12">
        <div class="w-full max-w-2xl bg-white border border-[#E2E8F0] rounded-3xl shadow-xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
            
            <div class="px-6 py-5 bg-slate-50/50 border-b border-slate-100 flex items-center gap-4">
                <button type="button" onclick="kembaliKeTabelUtama()" class="p-2 border rounded-xl bg-white hover:bg-slate-50 text-slate-600 shadow-sm transition-all">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </button>
                <div>
                    <h2 id="labelHeaderFormTitle" class="text-lg font-extrabold text-slate-900 tracking-tight">Tambah Transaksi</h2>
                    <p id="labelHeaderFormSub" class="text-xs text-slate-400 mt-0.5">Catat transaksi pemasukan atau pengeluaran baru</p>
                </div>
            </div>

            <form action="transaksi.php" method="POST" id="formSubmitTransaksiUtama" class="p-6 space-y-5">
                <input type="hidden" name="submit_execute" value="1">
                <input type="hidden" name="id_transaksi_edit" id="formInputIdEdit" value="0">
                <input type="hidden" name="jenis" id="formInputJenisHidden" value="Pemasukan">

                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-2">Jenis Transaksi *</label>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" id="btnTabPemasukan" onclick="setJenisTransaksiForm('Pemasukan')" 
                            class="p-3 border-2 border-emerald-500 bg-emerald-50/40 text-emerald-700 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all">
                            <i data-lucide="trending-up" class="w-4 h-4"></i> Pemasukan
                        </button>
                        <button type="button" id="btnTabPengeluaran" onclick="setJenisTransaksiForm('Pengeluaran')" 
                            class="p-3 border border-slate-200 text-slate-500 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all">
                            <i data-lucide="trending-down" class="w-4 h-4"></i> Pengeluaran
                        </button>
                    </div>
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-2">Kategori *</label>
                    <select name="id_kategori" id="formInputKategori" class="w-full p-3 text-xs rounded-xl border border-[#E2E8F0] bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-700 font-medium">
                        <option value="">Pilih kategori transaksi (Opsional)...</option>
                        <?php
                        $q_cat_fetch = mysqli_query($koneksi, "SELECT * FROM categories WHERE id_gereja='$id_gereja_aktif' OR id_gereja IS NULL");
                        while($cat = mysqli_fetch_assoc($q_cat_fetch)) {
                            echo "<option value='".$cat['id_kategori']."'>".$cat['nama_kategori']."</option>";
                        }
                        ?>
                    </select>
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-2">Jumlah (Rp) *</label>
                    <div class="relative">
                        <span class="absolute left-4 top-3 text-xs font-bold text-slate-400">Rp</span>
                        <input type="number" name="jumlah" id="formInputJumlah" required value="0" min="0"
                            class="w-full pl-10 pr-4 py-2.5 text-xs font-extrabold text-slate-800 rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10">
                    </div>
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-2">Tanggal *</label>
                    <input type="date" name="tanggal" id="formInputTanggal" required value="<?= date('Y-m-d'); ?>"
                        class="w-full p-3 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-700 font-medium">
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-2">Keterangan</label>
                    <textarea name="keterangan" id="formInputKeterangan" rows="3" placeholder="Tambahkan keterangan transaksi (opsional)..."
                        class="w-full p-3 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 resize-none leading-relaxed text-slate-700"></textarea>
                </div>

                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-100/70 flex items-center gap-2 text-[11px] text-emerald-600 font-semibold">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span>Draf tersimpan otomatis — <span id="labelTeksWaktuDraft" class="font-bold">baru saja</span></span>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="kembaliKeTabelUtama()" class="flex-1 py-2.5 border border-slate-200 rounded-xl text-xs font-bold text-slate-500 hover:bg-slate-50 transition-all">Batal</button>
                    <button type="submit" id="btnSubmitFormTransaksi" class="flex-1 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-xl transition-all shadow-md shadow-emerald-100 flex items-center justify-center gap-1">
                        <i data-lucide="check" class="w-4 h-4"></i> <span id="labelTeksTombolSubmit">Simpan Transaksi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="modalDetailTransaksi" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-6 space-y-6 relative animate-in fade-in zoom-in-95 duration-150">
        <button onclick="closeModalDetail()" class="absolute right-4 top-4 p-1.5 rounded-full text-slate-400 bg-slate-50 hover:bg-slate-100 transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        <h3 class="text-sm font-bold text-slate-900 border-b pb-3 tracking-tight">Detail Transaksi</h3>
        
        <div id="mViewBannerContainer" class="p-4 rounded-2xl flex items-center gap-3">
            <div id="mViewIconBox" class="w-9 h-9 rounded-xl flex items-center justify-center"></div>
            <div>
                <p id="mViewJenisLabel" class="text-[10px] font-bold uppercase tracking-wider"></p>
                <p id="mViewJumlahLabel" class="text-xl font-black tracking-tight"></p>
            </div>
        </div>

        <div class="space-y-3.5 text-xs text-slate-600">
            <div class="flex justify-between border-b border-slate-50 pb-2"><span class="text-slate-400">ID Transaksi</span><span class="font-mono font-bold text-slate-800" id="mViewId"></span></div>
            <div class="flex justify-between border-b border-slate-50 pb-2"><span class="text-slate-400">Tanggal</span><span class="font-semibold text-slate-800" id="mViewTanggal"></span></div>
            <div class="flex justify-between border-b border-slate-50 pb-2"><span class="text-slate-400">Kategori</span><span class="font-bold text-blue-600" id="mViewKategori"></span></div>
            <div class="flex flex-col gap-1.5"><span class="text-slate-400">Keterangan</span><p class="font-medium text-slate-700 bg-slate-50 p-3 rounded-2xl leading-relaxed" id="mViewKeterangan"></p></div>
        </div>

        <div class="flex gap-3 pt-1">
            <button id="btnEditDariModal" class="flex-1 py-2.5 text-xs font-bold border rounded-xl text-slate-600 hover:bg-slate-50 flex items-center justify-center gap-1 transition-all"><i data-lucide="edit-2" class="w-3.5 h-3.5"></i> Edit</button>
            <button onclick="closeModalDetail()" class="flex-1 py-2.5 text-xs font-bold bg-[#2563EB] hover:bg-blue-700 text-white rounded-xl shadow-md transition-all">Tutup</button>
        </div>
    </div>
</div>

<div id="modalKonfirmasiHapus" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl p-6 text-center space-y-5 relative animate-in fade-in zoom-in-95 duration-150">
        <button onclick="closeModalHapus()" class="absolute right-4 top-4 text-slate-400 p-1.5 hover:bg-slate-100 bg-slate-50 rounded-full transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        <div class="w-12 h-12 rounded-full bg-red-50 border border-red-100 text-red-500 flex items-center justify-center mx-auto"><i data-lucide="alert-circle" class="w-5 h-5"></i></div>
        <div>
            <h3 class="text-base font-bold text-slate-900 tracking-tight">Hapus Transaksi</h3>
            <p class="text-[11px] text-[#64748B] mt-0.5">Tindakan ini tidak dapat dibatalkan.</p>
        </div>
        <p class="text-xs text-slate-500 leading-relaxed px-1">Apakah Anda yakin ingin menghapus transaksi <span id="textIdTargetHapus" class="font-mono font-bold text-slate-900"></span>? Data yang sudah dihapus tidak dapat dipulihkan.</p>
        <div class="flex gap-3 pt-1">
            <button onclick="closeModalHapus()" class="flex-1 py-2.5 border border-slate-200 rounded-xl text-xs font-bold text-slate-500 hover:bg-slate-50 transition-all">Batal</button>
            <button id="btnEksekusiHapusMutlak" class="flex-1 py-2.5 bg-red-500 hover:bg-red-600 text-white text-xs font-bold rounded-xl shadow-md flex items-center justify-center gap-1 transition-all"><i data-lucide="trash-2" class="w-4 h-4"></i> Hapus Transaksi</button>
        </div>
    </div>
</div>

<script>
    let drafTimerInterval;
    let targetIdTransaksiHapus = 0;

    function pindahKeFormInputProsedural(idTransaksi = false) {
        document.getElementById("wrapperHalamanUtama").classList.add("hidden");
        document.getElementById("wrapperPanelInputForm").classList.remove("hidden");
        
        if (idTransaksi) {
            document.getElementById("labelHeaderFormBreadcrumb").innerText = "Halaman";
            document.getElementById("labelHeaderFormTitle").innerText = "Edit Transaksi";
            document.getElementById("labelHeaderFormSub").innerText = "Edit transaksi TRX-" + String(idTransaksi).padStart(4, '0');
            document.getElementById("labelTeksTombolSubmit").innerText = "Perbarui Transaksi";
            document.getElementById("formInputIdEdit").value = idTransaksi;

            fetch('transaksi.php?action=get_detail&id=' + idTransaksi)
                .then(response => response.json())
                .then(data => {
                    setJenisTransaksiForm(data.jenis);
                    document.getElementById("formInputKategori").value = data.id_kategori !== null ? data.id_kategori : "";
                    document.getElementById("formInputJumlah").value = data.jumlah;
                    document.getElementById("formInputTanggal").value = data.tanggal;
                    document.getElementById("formInputKeterangan").value = data.keterangan;
                });
        } else {
            document.getElementById("labelHeaderFormBreadcrumb").innerText = "Tambah Transaksi";
            document.getElementById("labelHeaderFormTitle").innerText = "Tambah Transaksi";
            document.getElementById("labelHeaderFormSub").innerText = "Catat transaksi pemasukan atau pengeluaran baru";
            document.getElementById("labelTeksTombolSubmit").innerText = "Simpan Transaksi";
            document.getElementById("formInputIdEdit").value = 0;
            
            fetch('transaksi.php?action=get_draft')
                .then(response => response.json())
                .then(res => {
                    if (res.status === 'found') {
                        setJenisTransaksiForm(res.data.jenis);
                        document.getElementById("formInputKategori").value = res.data.id_kategori;
                        document.getElementById("formInputJumlah").value = res.data.jumlah;
                        document.getElementById("formInputTanggal").value = res.data.tanggal;
                        document.getElementById("formInputKeterangan").value = res.data.keterangan;
                        document.getElementById("labelTeksWaktuDraft").innerText = res.waktu;
                    } else {
                        setJenisTransaksiForm('Pemasukan');
                        document.getElementById("formInputKategori").value = "";
                        document.getElementById("formInputJumlah").value = 0;
                        document.getElementById("formInputTanggal").value = "<?= date('Y-m-d'); ?>";
                        document.getElementById("formInputKeterangan").value = "";
                        document.getElementById("labelTeksWaktuDraft").innerText = "baru saja";
                    }
                });

            drafTimerInterval = setInterval(eksekusiBackgroundSaveDraftProsedural, 8000);
        }
    }

    function kembaliKeTabelUtama() {
        clearInterval(drafTimerInterval);
        document.getElementById("wrapperPanelInputForm").classList.add("hidden");
        document.getElementById("wrapperHalamanUtama").classList.remove("hidden");
    }

    function setJenisTransaksiForm(jenis) {
        document.getElementById("formInputJenisHidden").value = jenis;
        const btnMasuk = document.getElementById("btnTabPemasukan");
        const btnKeluar = document.getElementById("btnTabPengeluaran");
        const btnSubmit = document.getElementById("btnSubmitFormTransaksi");

        if (jenis === 'Pemasukan') {
            btnMasuk.className = "p-3 border-2 border-emerald-500 bg-emerald-50/40 text-emerald-700 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all";
            btnKeluar.className = "p-3 border border-slate-200 text-slate-500 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all";
            btnSubmit.className = "flex-1 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-xl transition-all shadow-md flex items-center justify-center gap-1";
        } else {
            btnMasuk.className = "p-3 border border-slate-200 text-slate-500 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all";
            btnKeluar.className = "p-3 border-2 border-red-500 bg-red-50/40 text-red-700 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all";
            btnSubmit.className = "flex-1 py-2.5 bg-red-500 hover:bg-red-600 text-white text-xs font-bold rounded-xl transition-all shadow-md flex items-center justify-center gap-1";
        }
    }

    function eksekusiBackgroundSaveDraftProsedural() {
        const idEditVal = parseInt(document.getElementById("formInputIdEdit").value);
        if (idEditVal > 0) return;

        const paketDraft = {
            jenis: document.getElementById("formInputJenisHidden").value,
            id_kategori: document.getElementById("formInputKategori").value,
            jumlah: document.getElementById("formInputJumlah").value,
            tanggal: document.getElementById("formInputTanggal").value,
            keterangan: document.getElementById("formInputKeterangan").value
        };

        const formData = new FormData();
        formData.append('draft_raw', JSON.stringify(paketDraft));

        fetch('transaksi.php?action=save_draft', { method: 'POST', body: formData })
            .then(response => response.text())
            .then(waktu => {
                document.getElementById("labelTeksWaktuDraft").innerText = waktu;
            });
    }

    function pemicuViewDetail(id) {
        fetch('transaksi.php?action=get_detail&id=' + id)
            .then(response => response.json())
            .then(data => {
                document.getElementById("mViewId").innerText = "TRX-" + String(data.id_transaksi).padStart(4, '0');
                document.getElementById("mViewTanggal").innerText = data.tanggal;
                document.getElementById("mViewKategori").innerText = data.nama_kategori || "Tanpa Kategori";
                document.getElementById("mViewKeterangan").innerText = data.keterangan || "Tidak ada keterangan tambahan.";
                
                const bContainer = document.getElementById("mViewBannerContainer");
                const iconBox = document.getElementById("mViewIconBox");
                
                document.getElementById("mViewJenisLabel").innerText = data.jenis;
                document.getElementById("mViewJumlahLabel").innerText = "Rp " + parseInt(data.jumlah).toLocaleString('id-ID');

                if (data.jenis === 'Pemasukan') {
                    bContainer.className = "p-4 rounded-2xl flex items-center gap-3 bg-emerald-50 text-emerald-700";
                    iconBox.className = "w-9 h-9 rounded-xl flex items-center justify-center bg-emerald-500 text-white";
                    iconBox.innerHTML = '<i data-lucide="trending-up" class="w-5 h-5"></i>';
                } else {
                    bContainer.className = "p-4 rounded-2xl flex items-center gap-3 bg-red-50 text-red-700";
                    iconBox.className = "w-9 h-9 rounded-xl flex items-center justify-center bg-red-500 text-white";
                    iconBox.innerHTML = '<i data-lucide="trending-down" class="w-5 h-5"></i>';
                }

                document.getElementById("btnEditDariModal").onclick = function() {
                    closeModalDetail();
                    pindahKeFormInputProsedural(data.id_transaksi);
                };

                document.getElementById("modalDetailTransaksi").classList.remove("hidden");
                lucide.createIcons();
            });
    }

    function closeModalDetail() { document.getElementById("modalDetailTransaksi").classList.add("hidden"); }

    function pemicuKonfirmasiHapus(id) {
        targetIdTransaksiHapus = id;
        document.getElementById("textIdTargetHapus").innerText = "TRX-" + String(id).padStart(4, '0');
        document.getElementById("modalKonfirmasiHapus").classList.remove("hidden");
    }

    function closeModalHapus() { document.getElementById("modalKonfirmasiHapus").classList.add("hidden"); }

    document.getElementById("btnEksekusiHapusMutlak").onclick = function() {
        const fData = new FormData();
        fData.append('id_transaksi', targetIdTransaksiHapus);

        fetch('transaksi.php?action=delete', { method: 'POST', body: fData })
            .then(res => res.json())
            .then(json => {
                if (json.status === 'success') {
                    window.location.href = "transaksi.php?status=success&msg=dihapus";
                }
            });
    };
</script>

<?php 
include '../templates/footer.php'; 
?>