<?php
// ====================================================================
// sikeugereja — DASHBOARD ADMINISTRASI KAS JEMAAT UTAMA (GABUNGAN)
// Pendekatan: Prosedural Murni | Sesuai Spesifikasi SKPL & DPPL Kelompok 7
// Kepatuhan: Terbuka & Sinkron untuk Admin Utama & Admin Internal
// ====================================================================

// 1. Memulai session untuk membaca data pengguna yang sedang login
session_start();

// 2. Menghubungkan ke koneksi database dari folder config
require_once '../config/koneksi.php';

// Proteksi halaman: Jika tidak ada session auth yang aktif, tendang paksa ke gerbang login
if (!isset($_SESSION['auth_sikeugereja']) || $_SESSION['auth_sikeugereja'] !== true) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

// 3. ISOLASI DATA MULTI-TENANT (Membaca ID Gereja dari user yang sedang login aktif)
$id_gereja_aktif = $_SESSION['id_gereja'];
$nama_user_aktif = $_SESSION['nama'];
$role_user_aktif = $_SESSION['role'];

// Ambil data spesifik gereja yang sedang login saat ini
$ambil_grj = mysqli_query($koneksi, "SELECT nama_gereja FROM churches WHERE id_gereja = '$id_gereja_aktif'");
$data_grj = mysqli_fetch_assoc($ambil_grj);

// 4. Set variabel penanda halaman aktif untuk template modular sidebar
$page_title  = "Dashboard";
$active_menu = "dashboard";

// 5. AGREGASI DATA BACKEND (Menghitung Nilai Statistik Kas Secara Prosedural)
$bulan_ini   = date('m');
$tahun_ini   = date('Y');

// Penentuan parameter bulan lalu secara presisi untuk pergantian tahun
$bulan_lalu  = date('m', strtotime("-1 month"));
$tahun_lalu  = date('Y', strtotime("-1 month"));

// ========================================================
// KALKULATOR REAL-TIME METRIK KAS 1: PEMASUKAN
// ========================================================
$query_masuk  = "SELECT SUM(jumlah) AS total FROM transactions WHERE jenis = 'Pemasukan' AND id_gereja = '$id_gereja_aktif'";
$total_pemasukan = mysqli_fetch_assoc(mysqli_query($koneksi, $query_masuk))['total'] ?? 0;

$query_masuk_lalu = "SELECT SUM(jumlah) AS total FROM transactions WHERE jenis = 'Pemasukan' AND MONTH(tanggal) = '$bulan_lalu' AND YEAR(tanggal) = '$tahun_lalu' AND id_gereja = '$id_gereja_aktif'";
$pemasukan_lalu = mysqli_fetch_assoc(mysqli_query($koneksi, $query_masuk_lalu))['total'] ?? 0;

// Rumus Mutasi Real-Time Pemasukan
if ($pemasukan_lalu > 0) {
    $persen_masuk = (($total_pemasukan - $pemasukan_lalu) / $pemasukan_lalu) * 100;
} else {
    $persen_masuk = $total_pemasukan > 0 ? 100 : 0;
}

// ========================================================
// KALKULATOR REAL-TIME METRIK KAS 2: PENGELUARAN
// ========================================================
$query_keluar = "SELECT SUM(jumlah) AS total FROM transactions WHERE jenis = 'Pengeluaran' AND id_gereja = '$id_gereja_aktif'";
$total_pengeluaran = mysqli_fetch_assoc(mysqli_query($koneksi, $query_keluar))['total'] ?? 0;

$query_keluar_lalu = "SELECT SUM(jumlah) AS total FROM transactions WHERE jenis = 'Pengeluaran' AND MONTH(tanggal) = '$bulan_lalu' AND YEAR(tanggal) = '$tahun_lalu' AND id_gereja = '$id_gereja_aktif'";
$pengeluaran_lalu = mysqli_fetch_assoc(mysqli_query($koneksi, $query_keluar_lalu))['total'] ?? 0;

// Rumus Mutasi Real-Time Pengeluaran
if ($pengeluaran_lalu > 0) {
    $persen_keluar = (($total_pengeluaran - $pengeluaran_lalu) / $pengeluaran_lalu) * 100;
} else {
    $persen_keluar = $total_pengeluaran > 0 ? 100 : 0;
}

// ========================================================
// KALKULATOR REAL-TIME METRIK KAS 3: SALDO AKHIR
// ========================================================
$saldo_akhir = $total_pemasukan - $total_pengeluaran;
$saldo_lalu  = $pemasukan_lalu - $pengeluaran_lalu;

// Rumus Mutasi Real-Time Saldo
if ($saldo_lalu > 0) {
    $persen_saldo = (($saldo_akhir - $saldo_lalu) / $saldo_lalu) * 100;
} else {
    $persen_saldo = $saldo_akhir > 0 ? 100 : 0;
}

// ========================================================
// KALKULATOR REAL-TIME METRIK KAS 4: JUMLAH TRANSAKSI
// ========================================================
$query_count = "SELECT COUNT(id_transaksi) AS total_trx FROM transactions WHERE MONTH(tanggal) = '$bulan_ini' AND YEAR(tanggal) = '$tahun_ini' AND id_gereja = '$id_gereja_aktif'";
$total_transaksi = mysqli_fetch_assoc(mysqli_query($koneksi, $query_count))['total_trx'] ?? 0;

$query_count_lalu = "SELECT COUNT(id_transaksi) AS total_trx FROM transactions WHERE MONTH(tanggal) = '$bulan_lalu' AND YEAR(tanggal) = '$tahun_lalu' AND id_gereja = '$id_gereja_aktif'";
$transaksi_lalu = mysqli_fetch_assoc(mysqli_query($koneksi, $query_count_lalu))['total_trx'] ?? 0;

$selisih_trx = $total_transaksi - $transaksi_lalu;

// Nama Bulan Terjemahan Bahasa Indonesia untuk Periode Visual
$nama_bulan = ["", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
$periode_teks = $nama_bulan[(int)$bulan_ini] . " " . $tahun_ini;

// ========================================================
// LOGIKA GRAFIK 1: TREN 6 BULAN TERAKHIR (LINE CHART)
// ========================================================
$bulan_grafik = [];
$data_pemasukan_grafik = [];
$data_pengeluaran_grafik = [];

for ($i = 5; $i >= 0; $i--) {
    $m = date('m', strtotime("-$i month"));
    $y = date('Y', strtotime("-$i month"));
    $bulan_grafik[] = $nama_bulan[(int)$m];

    $q_m = "SELECT SUM(jumlah) as total FROM transactions WHERE jenis='Pemasukan' AND MONTH(tanggal)='$m' AND YEAR(tanggal)='$y' AND id_gereja='$id_gereja_aktif'";
    $res_m = mysqli_fetch_assoc(mysqli_query($koneksi, $q_m));
    $data_pemasukan_grafik[] = $res_m['total'] ?? 0;

    $q_k = "SELECT SUM(jumlah) as total FROM transactions WHERE jenis='Pengeluaran' AND MONTH(tanggal)='$m' AND YEAR(tanggal)='$y' AND id_gereja='$id_gereja_aktif'";
    $res_k = mysqli_fetch_assoc(mysqli_query($koneksi, $q_k));
    $data_pengeluaran_grafik[] = $res_k['total'] ?? 0;
}

// ========================================================
// LOGIKA GRAFIK 2: PERSENTASE PER KATEGORI BULAN INI (DOUGHNUT)
// ========================================================
$labels_kategori = [];
$jumlah_kategori = [];
$query_pie = "SELECT c.nama_kategori, SUM(t.jumlah) as total FROM transactions t 
              LEFT JOIN categories c ON t.id_kategori = c.id_kategori 
              WHERE t.id_gereja = '$id_gereja_aktif' AND MONTH(t.tanggal) = '$bulan_ini' AND YEAR(t.tanggal) = '$tahun_ini'
              GROUP BY t.id_kategori";
$result_pie = mysqli_query($koneksi, $query_pie);
while($pie = mysqli_fetch_assoc($result_pie)) {
    $labels_kategori[] = !empty($pie['nama_kategori']) ? $pie['nama_kategori'] : 'Tanpa Kategori';
    $jumlah_kategori[] = $pie['total'];
}

// 6. Memanggil komponen header pelindung session
include '../templates/header.php';

// 7. Memanggil komponen sidebar + top navbar responsif
include '../templates/sidebar_admin.php';
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Selamat datang, <?= $nama_user_aktif; ?>!</h1>
                <span class="px-2 py-0.5 text-[10px] font-bold bg-blue-50 text-blue-600 rounded border border-blue-100"><?= $role_user_aktif; ?></span>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mt-1">
                <i data-lucide="building" class="w-3.5 h-3.5"></i>
                <span><?= $data_grj['nama_gereja']; ?></span>
                <span class="text-slate-200">•</span>
                <span class="font-mono bg-slate-100 px-1.5 py-0.2 rounded text-[10px] text-slate-500"><?= $_SESSION['id_tenant_visual']; ?></span>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <span class="hidden sm:flex items-center gap-1.5 text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1.5 rounded-xl border border-emerald-100">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Semua sistem normal
            </span>
            <a href="transaksi.php?aksi=tambah" class="bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold py-2.5 px-4 rounded-xl shadow-md flex items-center gap-1.5 transition-all">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Transaksi
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-3">
            <div class="flex justify-between items-start">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i data-lucide="trending-up" class="w-5 h-5"></i></div>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full <?= $persen_masuk >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600'; ?>">
                    <?= $persen_masuk >= 0 ? '+' : ''; ?><?= number_format($persen_masuk, 1); ?>%
                </span>
            </div>
            <div>
                <p class="text-xs text-slate-400 font-medium">Total Pemasukan</p>
                <p class="text-lg sm:text-xl font-extrabold text-emerald-600 mt-0.5">Rp <?= number_format($total_pemasukan, 0, ',', '.'); ?></p>
                <p class="text-[10px] text-slate-400 mt-1">Periode: <?= $periode_teks; ?></p>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-3">
            <div class="flex justify-between items-start">
                <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 flex items-center justify-center"><i data-lucide="trending-down" class="w-5 h-5"></i></div>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full <?= $persen_keluar <= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600'; ?>">
                    <?= $persen_keluar >= 0 ? '+' : ''; ?><?= number_format($persen_keluar, 1); ?>%
                </span>
            </div>
            <div>
                <p class="text-xs text-slate-400 font-medium">Total Pengeluaran</p>
                <p class="text-lg sm:text-xl font-extrabold text-red-500 mt-0.5">Rp <?= number_format($total_pengeluaran, 0, ',', '.'); ?></p>
                <p class="text-[10px] text-slate-400 mt-1">Periode: <?= $periode_teks; ?></p>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-3">
            <div class="flex justify-between items-start">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center"><i data-lucide="wallet" class="w-5 h-5"></i></div>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full <?= $persen_saldo >= 0 ? 'bg-blue-50 text-blue-600' : 'bg-red-50 text-red-600'; ?>">
                    <?= $persen_saldo >= 0 ? '+' : ''; ?><?= number_format($persen_saldo, 1); ?>%
                </span>
            </div>
            <div>
                <p class="text-xs text-slate-400 font-medium">Saldo Akhir</p>
                <p class="text-lg sm:text-xl font-extrabold text-blue-600 mt-0.5">Rp <?= number_format($saldo_akhir, 0, ',', '.'); ?></p>
                <p class="text-[10px] text-slate-400 mt-1">Periode: <?= $periode_teks; ?></p>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-3">
            <div class="flex justify-between items-start">
                <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center"><i data-lucide="hash" class="w-5 h-5"></i></div>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-purple-50 text-purple-600">
                    <?= $selisih_trx >= 0 ? '+' : ''; ?><?= $selisih_trx; ?> baru
                </span>
            </div>
            <div>
                <p class="text-xs text-slate-400 font-medium">Transaksi Bulan Ini</p>
                <p class="text-lg sm:text-xl font-extrabold text-purple-600 mt-0.5"><?= $total_transaksi; ?> Transaksi</p>
                <p class="text-[10px] text-slate-400 mt-1">Periode: <?= $periode_teks; ?></p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="transaksi.php?aksi=tambah" class="p-3.5 bg-white border border-[#E2E8F0] hover:bg-slate-50 rounded-xl font-bold text-xs text-slate-800 flex items-center gap-3 transition-colors">
            <div class="w-7 h-7 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center"><i data-lucide="plus-circle" class="w-4 h-4"></i></div> Tambah Transaksi
        </a>
        <a href="laporan.php" class="p-3.5 bg-white border border-[#E2E8F0] hover:bg-slate-50 rounded-xl font-bold text-xs text-slate-800 flex items-center gap-3 transition-colors">
            <div class="w-7 h-7 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center"><i data-lucide="file-spreadsheet" class="w-4 h-4"></i></div> Generate Laporan
        </a>
        <a href="transparansi.php" class="p-3.5 bg-white border border-[#E2E8F0] hover:bg-slate-50 rounded-xl font-bold text-xs text-slate-800 flex items-center gap-3 transition-colors">
            <div class="w-7 h-7 bg-purple-50 text-purple-600 rounded-lg flex items-center justify-center"><i data-lucide="qr-code" class="w-4 h-4"></i></div> Buat QR Code
        </a>
        <a href="laporan.php" class="p-3.5 bg-white border border-[#E2E8F0] hover:bg-slate-50 rounded-xl font-bold text-xs text-slate-800 flex items-center gap-3 transition-colors">
            <div class="w-7 h-7 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center"><i data-lucide="download" class="w-4 h-4"></i></div> Ekspor Laporan
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm p-5 lg:col-span-2 space-y-4">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Tren Keuangan</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Pemasukan vs Pengeluaran (6 Bulan Terakhir)</p>
                </div>
                <a href="laporan.php" class="text-xs font-bold text-[#2563EB] hover:underline flex items-center gap-0.5">Lihat Laporan <i data-lucide="external-link" class="w-3 h-3"></i></a>
            </div>
            <div class="h-64 relative w-full">
                <canvas id="canvasLineChart"></canvas>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm p-5 space-y-4 flex flex-col justify-between">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Per Kategori</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Distribusi arus kas bulan ini</p>
            </div>
            <div class="h-44 relative w-full flex items-center justify-center">
                <?php if(empty($labels_kategori)): ?>
                    <p class="text-xs text-slate-400 font-medium">Belum ada data transaksi bulan ini.</p>
                <?php else: ?>
                    <canvas id="canvasDoughnutChart"></canvas>
                <?php endif; ?>
            </div>
            <div class="text-[10px] text-slate-400 text-center font-medium pt-2">
                Grafik otomatis diperbarui berdasarkan entri pos kategori
            </div>
        </div>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex justify-between items-center">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900">Transaksi Terbaru</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">5 transaksi terakhir yang dicatat oleh bendahara.</p>
            </div>
            <a href="transaksi.php" class="text-xs font-bold text-[#2563EB] hover:underline flex items-center gap-1">Lihat Semua <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[#64748B] font-bold">
                        <th class="p-4">ID</th>
                        <th class="p-4">TANGGAL</th>
                        <th class="p-4">JENIS</th>
                        <th class="p-4">KATEGORI</th>
                        <th class="p-4">KETERANGAN</th>
                        <th class="p-4 text-right">JUMLAH</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $query_trx = "SELECT t.*, c.nama_kategori FROM transactions t 
                                  LEFT JOIN categories c ON t.id_kategori = c.id_kategori
                                  WHERE t.id_gereja = '$id_gereja_aktif' 
                                  ORDER BY t.tanggal DESC, t.id_transaksi DESC LIMIT 5";
                    $result_trx = mysqli_query($koneksi, $query_trx);

                    if (mysqli_num_rows($result_trx) > 0) {
                        while ($row = mysqli_fetch_assoc($result_trx)) {
                            $is_pemasukan = ($row['jenis'] == 'Pemasukan');
                            ?>
                            <tr class="hover:bg-slate-50/50 text-slate-700">
                                <td class="p-4 font-mono font-bold text-[11px] text-slate-400">TRX-<?= str_pad($row['id_transaksi'], 3, "0", STR_PAD_LEFT); ?></td>
                                <td class="p-4 font-medium"><?= date('d M Y', strtotime($row['tanggal'])); ?></td>
                                <td class="p-4">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $is_pemasukan ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600'; ?>">
                                        <i data-lucide="<?= $is_pemasukan ? 'arrow-up-right' : 'arrow-down-left'; ?>" class="w-3 h-3"></i> <?= $row['jenis']; ?>
                                    </span>
                                </td>
                                <td class="p-4 font-semibold text-slate-800"><?= !empty($row['nama_kategori']) ? $row['nama_kategori'] : '<span class="text-slate-400 italic">Tanpa Kategori</span>'; ?></td>
                                <td class="p-4 text-slate-500 max-w-xs truncate"><?= $row['keterangan']; ?></td>
                                <td class="p-4 text-right font-bold text-[13px] <?= $is_pemasukan ? 'text-emerald-600' : 'text-red-500'; ?>">
                                    <?= $is_pemasukan ? '+Rp ' : '-Rp '; ?><?= number_format($row['jumlah'], 0, ',', '.'); ?>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr><td colspan="6" class="p-8 text-center text-slate-400 font-medium">Belum ada data transaksi kas yang tercatat.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm p-5 space-y-4">
            <div class="flex justify-between items-center">
                <h4 class="text-sm font-bold text-slate-900">Status Transparansi Jemaat</h4>
                <a href="transparansi.php" class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-1.5 px-3 rounded-lg transition-all">Kelola</a>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <?php
                // Tarik log tautan aktif real-time dari database jemaat
                $q_dash_link = mysqli_query($koneksi, "SELECT token, status, created_at FROM transparency_links WHERE id_gereja='$id_gereja_aktif' ORDER BY id_tautan DESC LIMIT 2");
                if ($q_dash_link && mysqli_num_rows($q_dash_link) > 0) {
                    while($d_link = mysqli_fetch_assoc($q_dash_link)) {
                        $act_badge = ($d_link['status'] == 'Aktif');
                        ?>
                        <div class="py-3 flex justify-between items-center">
                            <div>
                                <p class="font-bold text-slate-800">Laporan <?= date('F Y', strtotime($d_link['created_at'])); ?></p>
                                <p class="text-slate-400 text-[10px] font-mono">/<?= $d_link['token']; ?></p>
                            </div>
                            <span class="px-2 py-0.5 font-bold rounded <?= $act_badge ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400'; ?> text-[10px]"><?= $d_link['status']; ?></span>
                        </div>
                        <?php
                    }
                } else {
                    echo '<p class="text-xs text-slate-400 text-center py-4">Belum ada tautan QR Code dibuat.</p>';
                }
                ?>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm p-5 space-y-4">
            <div class="flex justify-between items-center">
                <h4 class="text-sm font-bold text-slate-900">Aktivitas Terkini</h4>
                <?php if($_SESSION['role'] === 'Admin Utama'): ?>
                    <a href="log_aktivitas.php" class="text-xs text-slate-400 hover:text-slate-600 font-semibold">Lihat Log</a>
                <?php endif; ?>
            </div>
            <div class="space-y-3.5 max-h-40 overflow-y-auto pr-1">
                <?php
                $query_log = "SELECT l.*, u.nama FROM activity_logs l 
                              JOIN users u ON l.id_user = u.id_user 
                              WHERE l.id_gereja = '$id_gereja_aktif'
                              ORDER BY l.id_log DESC LIMIT 3";
                $result_log = mysqli_query($koneksi, $query_log);

                if ($result_log && mysqli_num_rows($result_log) > 0) {
                    while ($log = mysqli_fetch_assoc($result_log)) {
                        ?>
                        <div class="flex items-start gap-3 text-xs">
                            <div class="w-6 h-6 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0 mt-0.5"><i data-lucide="circle-dot" class="w-3.5 h-3.5"></i></div>
                            <div>
                                <p class="text-slate-700 font-medium leading-normal"><?= $log['aktivitas']; ?></p>
                                <p class="text-[10px] text-slate-400 mt-0.5 font-mono"><?= date('H:i', strtotime($log['waktu'])); ?> WITA · oleh <?= $log['nama']; ?></p>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    echo '<p class="text-xs text-slate-400 text-center py-4">Belum ada rekaman log aktivitas.</p>';
                }
                ?>
            </div>
        </div>
    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctxLine = document.getElementById('canvasLineChart').getContext('2d');
    new Chart(ctxLine, {
        type: 'line',
        data: {
            labels: <?= json_encode($bulan_grafik); ?>,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: <?= json_encode($data_pemasukan_grafik); ?>,
                    borderColor: '#10B981',
                    backgroundColor: '#10B981',
                    tension: 0.3,
                    borderWidth: 3,
                    pointRadius: 4
                },
                {
                    label: 'Pengeluaran',
                    data: <?= json_encode($data_pengeluaran_grafik); ?>,
                    borderColor: '#EF4444',
                    backgroundColor: '#EF4444',
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: true, position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#F1F5F9' }, ticks: { font: { size: 10 } } },
                x: { grid: { display: false }, ticks: { font: { size: 10 } } }
            }
        }
    });

    <?php if(!empty($labels_kategori)): ?>
    const ctxPie = document.getElementById('canvasDoughnutChart').getContext('2d');
    new Chart(ctxPie, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($labels_kategori); ?>,
            datasets: [{
                data: <?= json_encode($jumlah_kategori); ?>,
                backgroundColor: ['#2563EB', '#10B981', '#F59E0B', '#8B5CF6', '#64748B', '#EC4899'],
                borderWidth: 2,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: { boxWidth: 10, padding: 10, font: { size: 10 } }
                }
            },
            cutout: '70%'
        }
    });
    <?php endif; ?>
});
</script>

<?php
include '../templates/footer.php';
?>