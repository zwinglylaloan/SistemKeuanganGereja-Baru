<?php
// ====================================================================
// sikeugereja — DASHBOARD TRANSPARANSI PUBLIK READ-ONLY UNTUK JEMAAT
// Pendekatan: Prosedural Murni | 100% Otomatis Sinkron Data Riil Transaksi
// FIX DATABASE RELASI: Sinkronisasi Akurat Berdasarkan id_laporan Induk
// ====================================================================
require_once '../config/koneksi.php';

// Array Nama Bulan Indonesia
$nama_bulan_id = ["", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];

// 1. Ambil token dari URL (?token=qrc-xxx)
if (!isset($_GET['token']) || empty($_GET['token'])) {
    die("<div style='text-align:center; margin-top:50px; font-family:sans-serif; padding:20px;'><h3>Akses Ditolak: Token publikasi tidak valid atau tidak ditemukan.</h3></div>");
}

$token = mysqli_real_escape_string($koneksi, $_GET['token']);

// 2. Query mencari data token transparansi dan kaitkan langsung dengan tabel reports induk
$query_link = "SELECT tl.*, c.nama_gereja, c.id_gereja, r.periode as periode_laporan, r.jenis_laporan, r.id_laporan as id_laporan_arsip
               FROM transparency_links tl 
               LEFT JOIN churches c ON tl.id_gereja = c.id_gereja 
               LEFT JOIN reports r ON tl.id_laporan = r.id_laporan
               WHERE tl.token = '$token'";

$result_link = mysqli_query($koneksi, $query_link);
$data_link = mysqli_fetch_assoc($result_link);

if (!$data_link) {
    die("<div style='text-align:center; margin-top:50px; font-family:sans-serif; padding:20px;'><h3>Laporan transparansi jemaat tidak ditemukan.</h3></div>");
}

if ($data_link['status'] !== 'Aktif') {
    die("<div style='text-align:center; margin-top:50px; font-family:sans-serif; padding:20px;'><h3>Akses Ditutup: Berkas publikasi ini sedang dinonaktifkan sementara oleh admin.</h3></div>");
}

// Update Counter Tampilan otomatis saat jemaat membuka halaman
mysqli_query($koneksi, "UPDATE transparency_links SET total_views = total_views + 1 WHERE token = '$token'");

$id_gereja_aktif = $data_link['id_gereja'];
$id_laporan_arsip = (int)$data_link['id_laporan_arsip'];
$jenis_laporan_induk = $data_link['jenis_laporan'] ?? 'Bulanan';
$string_periode = $data_link['periode_laporan'] ?? date('F Y');
$periode_tampilan = $string_periode;

// ====================================================================
// CORE FIX RELATION SQL LOGIC: Ambil Bulan & Tahun dari String Rekap Untuk Query Filter Kas Riil
// ====================================================================
if ($jenis_laporan_induk == 'Tahunan') {
    $where_sub = "WHERE t.id_gereja = '$id_gereja_aktif' AND YEAR(t.tanggal) = '$string_periode'";
} else if ($jenis_laporan_induk == 'Mingguan') {
    $parts_tgl = explode(' - ', $string_periode);
    $tgl_awal_raw = date('Y-m-d', strtotime($parts_tgl[0]));
    $tgl_akhir_raw = date('Y-m-d', strtotime($parts_tgl[1]));
    $where_sub = "WHERE t.id_gereja = '$id_gereja_aktif' AND t.tanggal BETWEEN '$tgl_awal_raw' AND '$tgl_akhir_raw'";
} else {
    $parts_periode = explode(' ', $string_periode);
    $bulan_aktif = array_search($parts_periode[0], $nama_bulan_id);
    if ($bulan_aktif === false) { $bulan_aktif = (int)date('m'); }
    $tahun_aktif = isset($parts_periode[1]) ? (int)$parts_periode[1] : (int)date('Y');
    $where_sub = "WHERE t.id_gereja = '$id_gereja_aktif' AND MONTH(t.tanggal) = $bulan_aktif AND YEAR(t.tanggal) = $tahun_aktif";
}

// 3. Perhitungan Akumulasi Ringkasan Saldo Utama (Forced Type Casting to Float)
$q_masuk = mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions t $where_sub AND t.jenis = 'Pemasukan'");
$total_pemasukan = (float)(mysqli_fetch_assoc($q_masuk)['total'] ?? 0);

$q_keluar = mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions t $where_sub AND t.jenis = 'Pengeluaran'");
$total_pengeluaran = (float)(mysqli_fetch_assoc($q_keluar)['total'] ?? 0);

$saldo_akhir = $total_pemasukan - $total_pengeluaran;

// 4. AGREGASI AMBIL DATA KATEGORI UNTUK DONUT CHART (100% SINKRON SISI ADMIN - FIGMA READY)
$q_kategori = mysqli_query($koneksi, "SELECT k.nama_kategori, SUM(t.jumlah) as total 
                                      FROM transactions t 
                                      LEFT JOIN categories k ON t.id_kategori = k.id_kategori 
                                      $where_sub 
                                      GROUP BY t.id_kategori ORDER BY total DESC");
$kategori_labels = [];
$kategori_data   = [];
$kategori_list   = [];
if ($q_kategori) {
    while ($kat = mysqli_fetch_assoc($q_kategori)) {
        $kat['nama_kategori'] = !empty($kat['nama_kategori']) ? $kat['nama_kategori'] : 'Tanpa Kategori';
        $kategori_labels[] = $kat['nama_kategori'];
        $kategori_data[]   = (float)$kat['total'];
        $kategori_list[]   = $kat;
    }
}

// 5. DATA TREN HISTORIS ARUS KAS 6 BULAN TERAKHIR (LINE CHART)
$arr_tren_bulan = []; $arr_tren_masuk = []; $arr_tren_keluar = [];
$tahun_proses_tren = isset($tahun_aktif) ? $tahun_aktif : (int)date('Y');
for ($i = 5; $i >= 0; $i--) {
    $time_target = strtotime("-$i month");
    $m_id = date('m', $time_target);
    $m_name = date('M', $time_target);
    $y_id = date('Y', $time_target);
    $arr_tren_bulan[] = $m_name;
    
    $m_id_int = (int)$m_id;
    $q_m_hist = mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions WHERE id_gereja='$id_gereja_aktif' AND MONTH(tanggal)=$m_id_int AND YEAR(tanggal)=$y_id AND jenis='Pemasukan'");
    $res_m_hist = ($q_m_hist) ? mysqli_fetch_assoc($q_m_hist) : null;
    $arr_tren_masuk[] = (float)($res_m_hist['total'] ?? 0);
    
    $q_k_hist = mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions WHERE id_gereja='$id_gereja_aktif' AND MONTH(tanggal)=$m_id_int AND YEAR(tanggal)=$y_id AND jenis='Pengeluaran'");
    $res_k_hist = ($q_k_hist) ? mysqli_fetch_assoc($q_k_hist) : null;
    $arr_tren_keluar[] = (float)($res_k_hist['total'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Laporan Keuangan Jemaat - <?= htmlspecialchars($data_link['nama_gereja']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#F8FAFC] text-[#334155] antialiased min-h-screen flex flex-col justify-between">

    <header class="bg-white border-b border-slate-100 sticky top-0 z-50 shadow-sm flex-shrink-0">
        <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white shadow-md flex-shrink-0">
                    <i data-lucide="church" class="w-4.5 h-4.5"></i>
                </div>
                <div class="min-w-0">
                    <h1 class="font-extrabold text-xs sm:text-sm text-slate-900 tracking-tight leading-tight truncate"><?= htmlspecialchars($data_link['nama_gereja']); ?></h1>
                    <p class="text-[10px] text-slate-400 font-medium tracking-wide mt-0.5">Transparansi Keuangan Jemaat</p>
                </div>
            </div>
            <div class="flex-shrink-0">
                <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-600 text-[10px] sm:text-xs font-bold px-2.5 py-1 rounded-full border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <span class="hidden sm:inline">Akses</span> Read-Only
                </span>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto p-4 sm:p-6 space-y-6">
        
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b pb-5 border-slate-200/60">
            <div>
                <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Laporan Keuangan Jemaat</h2>
                <p class="text-xs text-slate-400 mt-1 flex items-center gap-1">
                    <i data-lucide="clock" class="w-3.5 h-3.5 flex-shrink-0"></i> 
                    <span>Arsip Periode: <strong><?= htmlspecialchars($periode_tampilan); ?></strong></span>
                </p>
            </div>
        </div>

        <div class="p-4 bg-blue-50/60 border border-blue-100 rounded-2xl flex items-start gap-3">
            <div class="p-1.5 bg-blue-50 rounded-lg text-blue-600 flex-shrink-0"><i data-lucide="info" class="w-4 h-4"></i></div>
            <div class="text-xs">
                <h4 class="font-bold text-blue-900">Keterangan Dokumen Publik</h4>
                <p class="text-blue-700/80 mt-0.5 leading-relaxed">Ini adalah lembar transparansi keuangan resmi yang dirilis secara terbuka untuk seluruh jemaat. Mutasi anggaran disinkronisasikan langsung oleh bendahara jemaat secara akurat.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-sm flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-slate-400">
                        <div class="p-1.5 bg-emerald-50 rounded-lg text-emerald-500"><i data-lucide="trending-up" class="w-3.5 h-3.5"></i></div>
                        <span class="text-[10px] font-bold uppercase tracking-wider">Total Pemasukan</span>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-black text-emerald-600 tracking-tight">Rp <?= number_format($total_pemasukan, 0, ',', '.'); ?></h3>
                </div>
                <p class="text-[10px] text-slate-400 font-medium">Penerimaan kas masuk jemaat</p>
            </div>
            <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-sm flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-slate-400">
                        <div class="p-1.5 bg-rose-50 rounded-lg text-rose-500"><i data-lucide="trending-down" class="w-3.5 h-3.5"></i></div>
                        <span class="text-[10px] font-bold uppercase tracking-wider">Total Pengeluaran</span>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-black text-rose-600 tracking-tight">Rp <?= number_format($total_pengeluaran, 0, ',', '.'); ?></h3>
                </div>
                <p class="text-[10px] text-slate-400 font-medium">Alokasi biaya keluar jemaat</p>
            </div>
            <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-sm flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-slate-400">
                        <div class="p-1.5 bg-blue-50 rounded-lg text-blue-500"><i data-lucide="wallet" class="w-3.5 h-3.5"></i></div>
                        <span class="text-[10px] font-bold uppercase tracking-wider">Saldo Akhir</span>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-black text-blue-600 tracking-tight">Rp <?= number_format($saldo_akhir, 0, ',', '.'); ?></h3>
                </div>
                <p class="text-[10px] text-slate-400 font-medium">Saldo bersih operasional jemaat</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white border border-slate-200/80 p-4 sm:p-5 rounded-2xl shadow-sm lg:col-span-2 space-y-4">
                <h3 class="text-xs sm:text-sm font-extrabold text-slate-800 tracking-tight">Tren Pemasukan vs Pengeluaran</h3>
                <div class="h-56 sm:h-64 w-full relative">
                    <canvas id="chartTrenKeuanganJemaat"></canvas>
                </div>
            </div>

            <div class="bg-white border border-slate-200/80 p-4 sm:p-5 rounded-2xl shadow-sm space-y-4 flex flex-col justify-between">
                <h3 class="text-xs sm:text-sm font-extrabold text-slate-800 tracking-tight">Distribusi per Kategori</h3>
                <div class="w-36 h-36 sm:w-40 sm:h-40 mx-auto relative flex items-center justify-center">
                    <canvas id="chartDonutKategoriJemaat"></canvas>
                </div>
                
                <div class="text-[11px] space-y-2 font-medium text-slate-600 mt-2 max-h-28 overflow-y-auto pr-1">
                    <?php if(empty($kategori_list)): ?>
                        <p class="text-slate-400 text-center py-4 italic">Belum ada distribusi anggaran pos kas.</p>
                    <?php else: ?>
                        <?php 
                        $colors_palette = ['#2563EB', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#64748B'];
                        foreach($kategori_list as $index => $k_item): 
                            $warna_sekarang = $colors_palette[$index] ?? '#64748B';
                        ?>
                            <div class="flex items-center justify-between border-b border-slate-50 pb-1">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: <?= $warna_sekarang; ?>;"></span>
                                    <span class="truncate text-slate-700 font-bold"><?= htmlspecialchars($k_item['nama_kategori']); ?></span>
                                </div>
                                <span class="font-extrabold text-slate-800 flex-shrink-0">Rp <?= number_format($k_item['total'], 0, ',', '.'); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/50 flex flex-col gap-1">
                <h3 class="text-xs sm:text-sm font-extrabold text-slate-800 tracking-tight">Rincian Transaksi — <?= htmlspecialchars($periode_tampilan); ?></h3>
                <p class="text-[11px] text-slate-400 font-medium">Data bersifat read-only. Hanya administrator yang dapat mengubah data.</p>
            </div>
            
            <div class="w-full overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs min-w-[650px]">
                    <thead>
                        <tr class="bg-slate-50/70 border-b border-slate-100 text-slate-400 font-bold uppercase text-[9px] sm:text-[10px] tracking-wider">
                            <th class="p-4 w-32">TANGGAL</th>
                            <th class="p-4 w-44">KATEGORI</th>
                            <th class="p-4">KETERANGAN</th>
                            <th class="p-4 w-28">JENIS</th>
                            <th class="p-4 text-right w-40">JUMLAH</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-600 font-semibold">
                        <?php
                        $q_tx_list = mysqli_query($koneksi, "SELECT t.*, k.nama_kategori FROM transactions t LEFT JOIN categories k ON t.id_kategori = k.id_kategori $where_sub ORDER BY t.tanggal ASC, t.id_transaksi ASC");
                        if ($q_tx_list && mysqli_num_rows($q_tx_list) > 0) {
                            while ($tx = mysqli_fetch_assoc($q_tx_list)) {
                                $is_pemasukan = ($tx['jenis'] == 'Pemasukan');
                                ?>
                                <tr class="hover:bg-slate-50/40 transition-colors font-medium">
                                    <td class="p-4 text-slate-400 font-normal"><?= date('d M Y', strtotime($tx['tanggal'])); ?></td>
                                    <td class="p-4 font-bold text-slate-800"><?= htmlspecialchars($tx['nama_kategori'] ?? 'Tanpa Kategori'); ?></td>
                                    <td class="p-4 text-slate-500 font-normal leading-relaxed whitespace-normal max-w-xs break-words"><?= !empty($tx['keterangan']) ? htmlspecialchars($tx['keterangan']) : '-'; ?></td>
                                    <td class="p-4">
                                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold <?= $is_pemasukan ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-red-500'; ?>">
                                            <?= htmlspecialchars($tx['jenis']); ?>
                                        </span>
                                    </td>
                                    <td class="p-4 text-right font-black text-sm <?= $is_pemasukan ? 'text-emerald-500' : 'text-rose-500'; ?>">
                                        <?= $is_pemasukan ? '+Rp ' : '-Rp '; ?><?= number_format($tx['jumlah'], 0, ',', '.'); ?>
                                    </td>
                                </tr>
                                <?php
                            }
                            ?>
                            <tr class="bg-slate-50/50 font-bold border-t border-slate-200 text-xs">
                                <td colspan="3" class="p-4 text-slate-900 font-black text-sm">Total Akumulasi Periode</td>
                                <td colspan="2" class="p-4 text-right">
                                    <div class="inline-flex gap-8 text-right font-bold">
                                        <div class="text-right">
                                            <span class="block text-[9px] uppercase text-emerald-500 tracking-wider">Masuk</span>
                                            <span class="text-xs sm:text-sm font-black text-emerald-600">Rp <?= number_format($total_pemasukan, 0, ',', '.'); ?></span>
                                        </div>
                                        <div class="text-right">
                                            <span class="block text-[9px] uppercase text-rose-500 tracking-wider">Keluar</span>
                                            <span class="text-xs sm:text-sm font-black text-rose-500">Rp <?= number_format($total_pengeluaran, 0, ',', '.'); ?></span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        } else {
                            echo "<tr><td colspan='5' class='p-12 text-center text-slate-400 font-medium bg-slate-50/10'>Belum ada rincian mutasi transaksi untuk dokumen laporan ini.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <footer class="bg-white border-t border-slate-100 py-4 flex-shrink-0">
        <div class="max-w-6xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-[10px] sm:text-[11px] text-slate-400 font-medium text-center sm:text-left">
            <div class="flex items-center gap-1.5"><i data-lucide="church" class="w-3.5 h-3.5 text-slate-300"></i> <?= htmlspecialchars($data_link['nama_gereja']); ?> — GRJ-<?= str_pad($data_link['id_gereja'], 4, "0", STR_PAD_LEFT); ?></div>
            <div>&copy; 2026 SiKeuGereja. Hak Cipta Perangkat Lunak Kelompok 7.</div>
        </div>
    </footer>

    <script>
        lucide.createIcons();

        // 1. Line Chart Tren Finansial Real-time
        const ctxTren = document.getElementById('chartTrenKeuanganJemaat').getContext('2d');
        new Chart(ctxTren, {
            type: 'line',
            data: {
                labels: <?= json_encode($arr_tren_bulan); ?>,
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: <?= json_encode($arr_tren_masuk); ?>,
                        borderColor: '#10B981',
                        backgroundColor: 'rgba(16, 185, 129, 0.01)',
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: 'Pengeluaran',
                        data: <?= json_encode($arr_tren_keluar); ?>,
                        borderColor: '#EF4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.01)',
                        tension: 0.3,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: true, position: 'top', labels: { boxWidth: 10, font: { size: 10 } } } },
                scales: {
                    y: { grid: { color: '#F1F5F9' }, ticks: { font: { size: 9 } } },
                    x: { grid: { display: false }, ticks: { font: { size: 9 } } }
                }
            }
        });

        // 2. Donut Chart Distribusi Anggaran Kategori Kas
        const ctxDonut = document.getElementById('chartDonutKategoriJemaat').getContext('2d');
        <?php if(!empty($kategori_data)): ?>
        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($kategori_labels); ?>,
                datasets: [{
                    data: <?= json_encode($kategori_data); ?>,
                    backgroundColor: ['#2563EB', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#64748B'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                cutout: '72%'
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>