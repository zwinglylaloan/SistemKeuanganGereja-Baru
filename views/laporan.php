<?php
// ====================================================================
// sikeugereja — MODUL ARSIP & GENERATE LAPORAN KEUANGAN JEMAAT
// Pendekatan: Prosedural Murni | Sesuai Spesifikasi SKPL & DPPL v2.1
// REVISI: Pembuangan Fitur Unduh PDF & Pembersihan Kode Media Print
// ====================================================================
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['auth_sikeugereja']) || $_SESSION['auth_sikeugereja'] !== true) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

$id_gereja_aktif = $_SESSION['id_gereja'];
$id_user_aktif   = $_SESSION['id_user'];
$page_title      = "Laporan Keuangan";
$active_menu     = "laporan";

// Definisikan nama pembuat laporan secara global di atas agar tidak memicu Undefined Variable
$creator_name = $_SESSION['nama'] ?? 'Jhosua Tooleng';

// Array Nama Bulan Indonesia untuk kebutuhan penulisan string periode
$nama_bulan_id = ["", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];

// ========================================================
// 2. LOGIKA EXPORT INJECTION HANDLER
// ========================================================
if (isset($_GET['export_mode']) && $_GET['export_mode'] == 'excel' && isset($_GET['action_id'])) {
    $id_lap_export = (int)$_GET['action_id'];
    
    $q_metadata = mysqli_query($koneksi, "SELECT * FROM reports WHERE id_laporan = $id_lap_export AND id_gereja = '$id_gereja_aktif'");
    if (mysqli_num_rows($q_metadata) > 0) {
        $meta = mysqli_fetch_assoc($q_metadata);
        $txt_periode = $meta['periode'];
        $jenis_rep = $meta['jenis_laporan'] ?? 'Bulanan';
        
        header("Content-Type: application/vnd-ms-excel");
        header("Content-Disposition: attachment; filename=Laporan_Keuangan_Jemaat_Periode_".str_replace(' ', '_', $txt_periode).".xls");
        header("Pragma: no-cache");
        header("Expires: 0");
        
        echo "<h3>LAPORAN KEUANGAN RESMI (".strtoupper($jenis_rep).") - PERIODE $txt_periode</h3>";
        echo "<table border='1'>
                <thead>
                    <tr bgcolor='#F1F5F9'>
                        <th>ID TRANSAKSI</th>
                        <th>TANGGAL</th>
                        <th>JENIS</th>
                        <th>KATEGORI</th>
                        <th>KETERANGAN</th>
                        <th>NOMINAL (Rp)</th>
                    </tr>
                </thead>
                <tbody>";
        
        if ($jenis_rep == 'Tahunan') {
            $q_trx_raw = mysqli_query($koneksi, "SELECT t.*, c.nama_kategori FROM transactions t LEFT JOIN categories c ON t.id_kategori = c.id_kategori WHERE t.id_gereja='$id_gereja_aktif' AND YEAR(t.tanggal)='$txt_periode' ORDER BY t.tanggal ASC");
        } else if ($jenis_rep == 'Mingguan') {
            $parts_tgl = explode(' - ', $txt_periode);
            $tgl_awal_raw = date('Y-m-d', strtotime($parts_tgl[0]));
            $tgl_akhir_raw = date('Y-m-d', strtotime($parts_tgl[1]));
            $q_trx_raw = mysqli_query($koneksi, "SELECT t.*, c.nama_kategori FROM transactions t LEFT JOIN categories c ON t.id_kategori = c.id_kategori WHERE t.id_gereja='$id_gereja_aktif' AND t.tanggal BETWEEN '$tgl_awal_raw' AND '$tgl_akhir_raw' ORDER BY t.tanggal ASC");
        } else {
            $parts = explode(' ', $txt_periode);
            $b_num = array_search($parts[0], $nama_bulan_id);
            $t_num = $parts[1];
            $q_trx_raw = mysqli_query($koneksi, "SELECT t.*, c.nama_kategori FROM transactions t LEFT JOIN categories c ON t.id_kategori = c.id_kategori WHERE t.id_gereja='$id_gereja_aktif' AND MONTH(t.tanggal)='$b_num' AND YEAR(t.tanggal)='$t_num' ORDER BY t.tanggal ASC");
        }

        while ($t_row = mysqli_fetch_assoc($q_trx_raw)) {
            echo "<tr>
                    <td>TRX-".str_pad($t_row['id_transaksi'], 4, "0", STR_PAD_LEFT)."</td>
                    <td>".$t_row['tanggal']."</td>
                    <td>".$t_row['jenis']."</td>
                    <td>".(!empty($t_row['nama_kategori']) ? $t_row['nama_kategori'] : 'Tanpa Kategori')."</td>
                    <td>".$t_row['keterangan']."</td>
                    <td>".$t_row['jumlah']."</td>
                  </tr>";
        }
        echo "</tbody></table>";
        exit;
    }
}

// ========================================================
// 3. BACKEND ENGINE MASTER CRUD LAPORAN
// ========================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_generate_report'])) {
    $jenis_laporan = mysqli_real_escape_string($koneksi, $_POST['jenis_laporan']);
    
    if ($jenis_laporan == 'Mingguan') {
        $tgl_mulai  = mysqli_real_escape_string($koneksi, $_POST['tanggal_mulai']);
        $tgl_akhir  = mysqli_real_escape_string($koneksi, $_POST['tanggal_akhir']);
        
        if (strtotime($tgl_mulai) > strtotime($tgl_akhir)) {
            echo "<script>alert('Logika tanggal tidak valid! Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.'); window.location.href = 'laporan.php';</script>";
            exit;
        }
        
        $string_periode = date('d M Y', strtotime($tgl_mulai)) . " - " . date('d M Y', strtotime($tgl_akhir));
        $where_calc = "WHERE id_gereja = '$id_gereja_aktif' AND tanggal BETWEEN '$tgl_mulai' AND '$tgl_akhir'";
    } else if ($jenis_laporan == 'Tahunan') {
        $param_tahun = mysqli_real_escape_string($koneksi, $_POST['param_tahun']);
        $string_periode = $param_tahun;
        $where_calc = "WHERE id_gereja = '$id_gereja_aktif' AND YEAR(tanggal) = '$param_tahun'";
    } else {
        $param_bulan = mysqli_real_escape_string($koneksi, $_POST['param_bulan']);
        $param_tahun = mysqli_real_escape_string($koneksi, $_POST['param_tahun']);
        $string_periode = $nama_bulan_id[(int)$param_bulan] . " " . $param_tahun;
        $where_calc = "WHERE id_gereja = '$id_gereja_aktif' AND MONTH(tanggal) = '$param_bulan' AND YEAR(tanggal) = '$param_tahun'";
    }
    
    $sum_in  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions $where_calc AND jenis='Pemasukan'"))['total'] ?? 0;
    $sum_out = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions $where_calc AND jenis='Pengeluaran'"))['total'] ?? 0;
    $saldo_total = $sum_in - $sum_out;
    
    mysqli_query($koneksi, "DELETE FROM reports WHERE periode='$string_periode' AND jenis_laporan='$jenis_laporan' AND id_gereja='$id_gereja_aktif'");
    
    $q_insert_rep = "INSERT INTO reports (periode, jenis_laporan, total_pemasukan, total_pengeluaran, saldo_akhir, id_gereja, created_at) 
                     VALUES ('$string_periode', '$jenis_laporan', $sum_in, $sum_out, $saldo_total, '$id_gereja_aktif', NOW())";
    
    if (mysqli_query($koneksi, $q_insert_rep)) {
        $log_text = "Men-generate arsip dokumen laporan " . $jenis_laporan . " resmi untuk periode: " . $string_periode;
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log_text', NOW(), '$id_gereja_aktif')");
        
        echo "<script>window.location.href = 'laporan.php';</script>";
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action_execute_delete_report'])) {
    $id_rep_del = (int)$_POST['id_laporan_target'];
    $check_rep = mysqli_query($koneksi, "SELECT periode FROM reports WHERE id_laporan = $id_rep_del AND id_gereja = '$id_gereja_aktif'");
    if (mysqli_num_rows($check_rep) > 0) {
        $p_name = mysqli_fetch_assoc($check_rep)['periode'];
        mysqli_query($koneksi, "DELETE FROM reports WHERE id_laporan = $id_rep_del");
        
        $log_text = "Menghapus arsip dokumen riwayat laporan periode: " . $p_name;
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log_text', NOW(), '$id_gereja_aktif')");
        header("Location: laporan.php?status=success&msg=dihapus");
        exit;
    }
}

$total_arsip_laporan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_laporan) as total FROM reports WHERE id_gereja='$id_gereja_aktif'"))['total'] ?? 0;
$total_lap_bulanan   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_laporan) as total FROM reports WHERE id_gereja='$id_gereja_aktif' AND jenis_laporan='Bulanan'"))['total'] ?? 0;
$total_lap_tahunan   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_laporan) as total FROM reports WHERE id_gereja='$id_gereja_aktif' AND jenis_laporan='Tahunan'"))['total'] ?? 0;
$total_lap_mingguan  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_laporan) as total FROM reports WHERE id_gereja='$id_gereja_aktif' AND jenis_laporan='Mingguan'"))['total'] ?? 0;

include '../templates/header.php';
include '../templates/sidebar_admin.php';

$view_detail_mode = (isset($_GET['mode']) && $_GET['mode'] == 'detail' && isset($_GET['id']));

// Ambil data gereja aktif dari database
$q_gereja_aktif = mysqli_query($koneksi, "SELECT nama_gereja, alamat FROM churches WHERE id_gereja = '$id_gereja_aktif'");
$data_gereja_aktif = mysqli_fetch_assoc($q_gereja_aktif);
$nama_gereja_tampil = $data_gereja_aktif['nama_gereja'] ?? ($_SESSION['nama_gereja'] ?? 'Nama Gereja');
$alamat_gereja_tampil = $data_gereja_aktif['alamat'] ?? '-';
?>

<?php if ($view_detail_mode): 
    $id_lap_view = (int)$_GET['id'];
    $q_view = mysqli_query($koneksi, "SELECT * FROM reports WHERE id_laporan = $id_lap_view AND id_gereja = '$id_gereja_aktif'");
    $rep_data = mysqli_fetch_assoc($q_view);
    $type_lap = $rep_data['jenis_laporan'] ?? 'Bulanan';
    
    $arr_label_chart = [];
    $arr_masuk_chart = [];
    $arr_keluar_chart = [];
    
    if ($type_lap == 'Tahunan') {
        $where_sub = "WHERE t.id_gereja='$id_gereja_aktif' AND YEAR(t.tanggal)='".$rep_data['periode']."'";
    } else if ($type_lap == 'Mingguan') {
        $parts_tgl = explode(' - ', $rep_data['periode']);
        $tgl_awal_raw = date('Y-m-d', strtotime($parts_tgl[0]));
        $tgl_akhir_raw = date('Y-m-d', strtotime($parts_tgl[1]));
        $where_sub = "WHERE t.id_gereja='$id_gereja_aktif' AND t.tanggal BETWEEN '$tgl_awal_raw' AND '$tgl_akhir_raw'"; 
    } else {
        $parts_p = explode(' ', $rep_data['periode']);
        $b_query = array_search($parts_p[0], $nama_bulan_id);
        $t_query = $parts_p[1];
        $where_sub = "WHERE t.id_gereja='$id_gereja_aktif' AND MONTH(t.tanggal)='$b_query' AND YEAR(t.tanggal)='$t_query'";
    }

    $q_categories = mysqli_query($koneksi, "SELECT c.id_kategori, c.nama_kategori FROM categories c WHERE c.id_gereja='$id_gereja_aktif' OR c.id_gereja IS NULL OR c.id_gereja = 0");
    while($cat = mysqli_fetch_assoc($q_categories)) {
        $id_cat = $cat['id_kategori'];
        
        $sum_m = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions t $where_sub AND t.id_kategori='$id_cat' AND t.jenis='Pemasukan'"))['total'] ?? 0;
        $sum_k = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM transactions t $where_sub AND t.id_kategori='$id_cat' AND t.jenis='Pengeluaran'"))['total'] ?? 0;
        
        if($sum_m > 0 || $sum_k > 0) {
            $arr_label_chart[] = $cat['nama_kategori'];
            $arr_masuk_chart[] = $sum_m;
            $arr_keluar_chart[] = $sum_k;
        }
    }
    ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="laporan.php" class="p-2 border rounded-xl bg-white hover:bg-slate-50 text-slate-500 shadow-sm transition-all"><i data-lucide="arrow-left" class="w-4 h-4"></i></a>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Detail Laporan</h1>
                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-600 font-bold text-[10px]"><?= $type_lap; ?></span>
                    </div>
                    <p class="text-xs text-slate-400 mt-0.5">LAP-<?= $rep_data['id_laporan']; ?> - <?= $rep_data['periode']; ?></p>
                </div>
            </div>
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <a href="laporan.php?export_mode=excel&action_id=<?= $id_lap_view; ?>" class="w-full sm:w-auto text-center px-4 py-2.5 border rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 shadow-sm flex items-center justify-center gap-1.5 transition-all">
                    <i data-lucide="download" class="w-4 h-4 text-slate-500"></i> Unduh Excel
                </a>
            </div>
        </div>

        <div id="boxNotaPrintResmi" class="space-y-6">
            <div class="space-y-6">
                <div class="bg-[#1E293B] text-white rounded-3xl p-6 shadow-sm relative overflow-hidden">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-blue-600 text-white flex items-center justify-center shadow-md flex-shrink-0">
                                <i data-lucide="building-2" class="w-6 h-6"></i>
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-lg font-black uppercase tracking-tight truncate"><?= htmlspecialchars($nama_gereja_tampil); ?></h2>
                                <p class="text-xs text-slate-400 mt-0.5"><?= htmlspecialchars($alamat_gereja_tampil); ?></p>
                                <div class="flex items-center gap-2 mt-2">
                                    <span class="px-2 py-0.5 rounded bg-slate-700 text-[10px] font-mono font-bold tracking-wider text-blue-400"><?= $_SESSION['id_tenant_visual'] ?? ('GRJ-'.str_pad($id_gereja_aktif, 4, '0', STR_PAD_LEFT)); ?></span>
                                    <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 text-[10px] font-bold"><?= $type_lap; ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-x-6 gap-y-3 text-xs border-t md:border-t-0 md:border-l border-slate-700 pt-4 md:pt-0 md:pl-6">
                            <div>
                                <p class="text-slate-400 text-[10px] font-bold uppercase tracking-wider">No. Laporan</p>
                                <p class="font-bold text-slate-200 mt-0.5">LAP-<?= $rep_data['id_laporan']; ?></p>
                            </div>
                            <div>
                                <p class="text-slate-400 text-[10px] font-bold uppercase tracking-wider">Periode</p>
                                <p class="font-bold text-slate-200 mt-0.5"><?= $rep_data['periode']; ?></p>
                            </div>
                            <div>
                                <p class="text-slate-400 text-[10px] font-bold uppercase tracking-wider">Tanggal Dibuat</p>
                                <p class="font-bold text-slate-200 mt-0.5"><?= date('d M Y', strtotime($rep_data['created_at'])); ?></p>
                            </div>
                            <div>
                                <p class="text-slate-400 text-[10px] font-bold uppercase tracking-wider">Dibuat Oleh</p>
                                <p class="font-bold text-slate-200 mt-0.5 truncate"><?= $creator_name; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Ringkasan Keuangan</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm">
                            <div class="flex items-center gap-2 text-emerald-600">
                                <i data-lucide="trending-up" class="w-4 h-4"></i>
                                <p class="text-[11px] font-bold uppercase tracking-wider">Total Pemasukan</p>
                            </div>
                            <p class="text-2xl font-black text-emerald-600 mt-2">Rp <?= number_format($rep_data['total_pemasukan'], 0, ',', '.'); ?></p>
                        </div>
                        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm">
                            <div class="flex items-center gap-2 text-red-500">
                                <i data-lucide="trending-down" class="w-4 h-4"></i>
                                <p class="text-[11px] font-bold uppercase tracking-wider">Total Pengeluaran</p>
                            </div>
                            <p class="text-2xl font-black text-red-500 mt-2">Rp <?= number_format($rep_data['total_pengeluaran'], 0, ',', '.'); ?></p>
                        </div>
                        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm">
                            <div class="flex items-center gap-2 text-blue-600">
                                <i data-lucide="wallet" class="w-4 h-4"></i>
                                <p class="text-[11px] font-bold uppercase tracking-wider">Saldo Akhir</p>
                            </div>
                            <p class="text-2xl font-black text-blue-600 mt-2">Rp <?= number_format($rep_data['saldo_akhir'], 0, ',', '.'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-slate-200 rounded-3xl p-5 space-y-4 shadow-sm">
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Grafik Keuangan</p>
                        <h4 class="text-sm font-black text-slate-800 mt-1">Pemasukan & Pengeluaran per Kategori</h4>
                    </div>
                    <div class="h-64 relative w-full flex items-center justify-center">
                        <canvas id="canvasChartLaporanBatang"></canvas>
                    </div>
                </div>
            </div>

            <div class="space-y-4 pt-2">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Daftar Item Transaksi Kas</p>
                </div>

                <div class="border border-slate-200 rounded-2xl overflow-hidden bg-white shadow-sm">
                    <div class="w-full overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs min-w-[620px]">
                            <thead>
                                <tr class="bg-slate-50/70 border-b text-slate-400 font-bold uppercase tracking-wider text-[10px]">
                                    <th class="p-4">Tanggal</th>
                                    <th class="p-4">Kategori</th>
                                    <th class="p-4">Keterangan</th>
                                    <th class="p-4">Jenis</th>
                                    <th class="p-4 text-right">Nominal</th>
                                </tr>
                            </thead> 
                            <tbody class="divide-y divide-slate-100 text-slate-600 font-medium">
                                <?php
                                $q_item_trx = mysqli_query($koneksi, "SELECT t.*, c.nama_kategori FROM transactions t LEFT JOIN categories c ON t.id_kategori = c.id_kategori $where_sub ORDER BY t.tanggal ASC, t.id_transaksi ASC");
                                if (mysqli_num_rows($q_item_trx) > 0) {
                                    while ($item = mysqli_fetch_assoc($q_item_trx)) {
                                        $is_masuk = ($item['jenis'] == 'Pemasukan');
                                        ?>
                                        <tr class="hover:bg-slate-50/40 transition-colors font-medium">
                                            <td class="p-4 text-slate-400"><?= date('d M Y', strtotime($item['tanggal'])); ?></td>
                                            <td class="p-4 font-bold text-slate-800"><?= !empty($item['nama_kategori']) ? $item['nama_kategori'] : '<span class="text-slate-400 italic">Tanpa Kategori</span>'; ?></td>
                                            <td class="p-4 text-slate-500 font-normal leading-relaxed whitespace-normal max-w-xs break-words"><?= !empty($item['keterangan']) ? htmlspecialchars($item['keterangan']) : '-'; ?></td>
                                            <td class="p-4">
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $is_masuk ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-500'; ?> inline-flex items-center gap-1">
                                                    <span class="w-1 h-1 rounded-full <?= $is_masuk ? 'bg-emerald-500' : 'bg-red-400'; ?>"></span><?= $item['jenis']; ?>
                                                </span>
                                            </td>
                                            <td class="p-4 text-right font-black text-sm <?= $is_masuk ? 'text-emerald-500' : 'text-rose-500'; ?>">
                                                <?= $is_masuk ? '+Rp ' : '-Rp '; ?><?= number_format($item['jumlah'], 0, ',', '.'); ?>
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
                                                    <span class="text-xs sm:text-sm font-black text-emerald-600">Rp <?= number_format($rep_data['total_pemasukan'], 0, ',', '.'); ?></span>
                                                </div>
                                                <div class="text-right">
                                                    <span class="block text-[9px] uppercase text-rose-500 tracking-wider">Keluar</span>
                                                    <span class="text-xs sm:text-sm font-black text-rose-500">Rp <?= number_format($rep_data['total_pengeluaran'], 0, ',', '.'); ?></span>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                } else {
                                    echo "<tr><td colspan='5' class='p-12 text-center text-slate-400 font-medium bg-slate-50/10'>Tidak ada rincian item transaksi kas untuk laporan ini.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table> 
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-3xl p-6 text-center space-y-3 shadow-sm pt-4">
                <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                    Laporan ini dibuat secara otomatis oleh <span class="font-bold text-slate-800">Sistem Informasi Pencatatan Keuangan Gereja</span>.
                </p>
                <p class="text-[10px] text-slate-400 font-mono">Terakhir diperbarui: <?= date('d M Y, H.i', strtotime($rep_data['created_at'])); ?> WITA · LAP-<?= $rep_data['id_laporan']; ?></p>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctxBarRep = document.getElementById('canvasChartLaporanBatang').getContext('2d');
        new Chart(ctxBarRep, {
            type: 'bar',
            data: {
                labels: <?= json_encode($arr_label_chart); ?>,
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: <?= json_encode($arr_masuk_chart); ?>,
                        backgroundColor: '#10B981', 
                        borderRadius: 6,
                        barPercentage: 0.5,
                        categoryPercentage: 0.5
                    },
                    {
                        label: 'Pengeluaran',
                        data: <?= json_encode($arr_keluar_chart); ?>,
                        backgroundColor: '#EF4444', 
                        borderRadius: 6,
                        barPercentage: 0.5,
                        categoryPercentage: 0.5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: { boxWidth: 10, font: { size: 10, weight: 'bold' } }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#F1F5F9' },
                        ticks: {
                            callback: function(value) {
                                if(value >= 1000000) return (value/1000000) + 'Jt';
                                return value;
                            },
                            font: { size: 9 }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 9 } }
                    }
                }
            }
        });
    });
    </script>
<?php endif; ?>

<?php if (!$view_detail_mode): ?>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Laporan Keuangan</h1>
            <p class="text-xs text-slate-400 mt-0.5">Generate, arsipkan, dan kelola seluruh laporan keuangan internal gereja</p>
        </div>

        <div class="bg-white border border-[#E2E8F0] p-5 rounded-3xl shadow-sm space-y-4">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide flex items-center gap-1.5"><span class="w-1 h-3 bg-blue-600 rounded-full"></span> Generate Laporan</h3>
            
            <div class="flex bg-slate-100 p-1 rounded-xl text-xs font-bold text-slate-500 gap-1 w-full sm:w-fit overflow-x-auto">
                <button type="button" onclick="pilihTipeLaporanWizard('Mingguan')" id="btnTabMingguan" class="flex-1 sm:flex-none text-center px-4 py-1.5 rounded-lg transition-all text-slate-500">Mingguan</button>
                <button type="button" onclick="pilihTipeLaporanWizard('Bulanan')" id="btnTabBulanan" class="flex-1 sm:flex-none text-center px-4 py-1.5 rounded-lg bg-white text-blue-600 shadow-sm transition-all">Bulanan</button>
                <button type="button" onclick="pilihTipeLaporanWizard('Tahunan')" id="btnTabTahunan" class="flex-1 sm:flex-none text-center px-4 py-1.5 rounded-lg transition-all text-slate-500">Tahunan</button>
            </div>

            <form method="POST" action="laporan.php" class="space-y-4">
                <input type="hidden" name="jenis_laporan" id="inputHiddenJenisLaporan" value="Bulanan">
                
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                    <div id="wrapperFilterMingguan" class="hidden sm:col-span-2 grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs font-bold text-slate-600 block mb-1.5">Tanggal Mulai</label>
                            <input type="date" name="tanggal_mulai" id="tgl_mulai_input" class="w-full p-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none">
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-600 block mb-1.5">Tanggal Akhir</label>
                            <input type="date" name="tanggal_akhir" id="tgl_akhir_input" class="w-full p-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none">
                        </div>
                    </div>

                    <div id="wrapperFilterBulan" class="w-full">
                        <label class="text-xs font-bold text-slate-600 block mb-1.5">Pilih Rentang Bulan *</label>
                        <select name="param_bulan" id="bulan_select_input" class="w-full p-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none bg-white">
                            <?php for($m=1; $m<=12; $m++): ?>
                                <option value="<?= $m; ?>" <?= (int)date('m') == $m ? 'selected' : ''; ?>><?= $nama_bulan_id[$m]; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div id="wrapperFilterTahun" class="w-full">
                        <label class="text-xs font-bold text-slate-600 block mb-1.5">Pilih Rentang Tahun *</label>
                        <select name="param_tahun" id="tahun_select_input" class="w-full p-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none bg-white">
                            <?php 
                            $thn_skrg = (int)date('Y');
                            for($y = $thn_skrg; $y >= $thn_skrg-5; $y--): 
                            ?>
                                <option value="<?= $y; ?>"><?= $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="w-full">
                        <button type="submit" name="btn_generate_report" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
                            <i data-lucide="file-text" class="w-4 h-4"></i> Buat Laporan
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-[#E2E8F0] p-4 rounded-2xl shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Arsip Laporan</p>
                    <h3 class="text-xl font-black text-blue-600 mt-1"><?= $total_arsip_laporan; ?> <span class="text-xs font-semibold text-slate-400">Laporan</span></h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0"><i data-lucide="archive" class="w-5 h-5"></i></div>
            </div>
            <div class="bg-white border border-[#E2E8F0] p-4 rounded-2xl shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Laporan Bulanan</p>
                    <h3 class="text-xl font-black text-emerald-600 mt-1"><?= $total_lap_bulanan; ?> <span class="text-xs font-semibold text-slate-400">Arsip</span></h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0"><i data-lucide="calendar-days" class="w-5 h-5"></i></div>
            </div>
            <div class="bg-white border border-[#E2E8F0] p-4 rounded-2xl shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Laporan Tahunan</p>
                    <h3 class="text-xl font-black text-purple-600 mt-1"><?= $total_lap_tahunan; ?> <span class="text-xs font-semibold text-slate-400">Arsip</span></h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0"><i data-lucide="milestone" class="w-5 h-5"></i></div>
            </div>
            <div class="bg-white border border-[#E2E8F0] p-4 rounded-2xl shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Laporan Mingguan</p>
                    <h3 class="text-xl font-black text-amber-500 mt-1"><?= $total_lap_mingguan; ?> <span class="text-xs font-semibold text-slate-400">Arsip</span></h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center flex-shrink-0"><i data-lucide="calendar-range" class="w-5 h-5"></i></div>
            </div>
        </div>

        <div class="space-y-4">
            <h3 class="text-sm font-black text-slate-800 uppercase tracking-wide flex items-center gap-1.5">
                <span class="w-1 h-3 bg-emerald-500 rounded-full"></span> Riwayat Laporan
            </h3>

            <div class="bg-white border border-[#E2E8F0] p-4 rounded-3xl shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center justify-between">
                    <div>
                        <p class="text-base font-extrabold text-slate-800">Riwayat Laporan</p>
                        <p class="text-xs text-slate-400 mt-0.5">Daftar laporan keuangan yang pernah dibuat jemaat.</p>
                    </div>
                    <div>
                        <span class="px-3 py-1.5 bg-blue-50 text-blue-600 font-bold text-xs rounded-full shadow-sm">
                            <?= $total_arsip_laporan; ?> laporan tersimpan
                        </span>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 print:hidden">
                    <div class="relative flex-1 w-full">
                        <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-3 text-slate-400"></i>
                        <input type="text" id="inputCariRiwayat" placeholder="Cari periode, jenis, atau nama pembuat..." class="w-full pl-10 pr-4 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-blue-400 transition-all">
                    </div>
                    <div class="flex gap-2 w-full sm:w-auto">
                        <select id="filterJenisRiwayat" class="flex-1 sm:flex-none p-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none text-slate-600 font-bold">
                            <option value="">Semua Jenis</option>
                            <option value="Mingguan">Mingguan</option>
                            <option value="Bulanan">Bulanan</option>
                            <option value="Tahunan">Tahunan</option>
                        </select>
                    </div>
                </div>

                <div class="border border-slate-100 rounded-2xl bg-white w-full overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs whitespace-nowrap min-w-[700px]">
                        <thead>
                            <tr class="bg-slate-50/70 border-b text-slate-400 font-bold uppercase tracking-wider text-[10px]">
                                <th class="p-4 text-center w-12">NO</th>
                                <th class="p-4">PERIODE</th>
                                <th class="p-4">JENIS LAPORAN</th>
                                <th class="p-4">TANGGAL DIBUAT</th>
                                <th class="p-4">DIBUAT OLEH</th>
                                <th class="p-4">RINGKASAN</th>
                                <th class="p-4 text-center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyRiwayatLaporan" class="divide-y divide-slate-100 text-slate-600 font-medium">
                            <?php
                            $q_list_reports = mysqli_query($koneksi, "SELECT * FROM reports WHERE id_gereja='$id_gereja_aktif' ORDER BY created_at DESC, id_laporan DESC");
                            if (mysqli_num_rows($q_list_reports) > 0) {
                                $no = 1;
                                while ($rep = mysqli_fetch_assoc($q_list_reports)) {
                                    $bg_badge = 'bg-emerald-50 text-emerald-600';
                                    if ($rep['jenis_laporan'] == 'Mingguan') { $bg_badge = 'bg-blue-50 text-blue-600'; }
                                    elseif ($rep['jenis_laporan'] == 'Tahunan') { $bg_badge = 'bg-purple-50 text-purple-600'; }
                                    ?>
                                    <tr class="hover:bg-slate-50/40 transition-colors row-laporan-item" 
                                        data-periode="<?= strtolower($rep['periode']); ?>" 
                                        data-jenis="<?= $rep['jenis_laporan']; ?>">
                                        
                                        <td class="p-4 text-center text-slate-400 font-normal"><?= $no++; ?></td>
                                        <td class="p-4">
                                            <div class="font-bold text-slate-800 text-sm"><?= $rep['periode']; ?></div>
                                            <div class="text-[10px] text-slate-400 font-mono mt-0.5">LAP-<?= str_pad($rep['id_laporan'], 4, "0", STR_PAD_LEFT); ?></div>
                                        </td>
                                        <td class="p-4">
                                            <span class="px-2.5 py-1 rounded-md text-[11px] font-bold <?= $bg_badge; ?>">
                                                <?= $rep['jenis_laporan']; ?>
                                            </span>
                                        </td>
                                        <td class="p-4 text-slate-500 font-normal">
                                            <div class="flex items-center gap-1.5">
                                                <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-400"></i>
                                                <?= date('d M Y, H.i', strtotime($rep['created_at'])); ?>
                                            </div>
                                        </td>
                                        <td class="p-4 text-slate-700 font-semibold">
                                            <div class="flex items-center gap-1.5">
                                                <i data-lucide="user" class="w-3.5 h-3.5 text-slate-400"></i>
                                                <?= $creator_name; ?>
                                            </div>
                                        </td>
                                        <td class="p-4 font-semibold text-[11px]">
                                            <div class="grid grid-cols-[50px_1fr] gap-x-2 gap-y-0.5 leading-tight">
                                                <span class="text-slate-400">Masuk:</span>
                                                <span class="text-emerald-600 text-right">Rp <?= number_format($rep['total_pemasukan'], 0, ',', '.'); ?></span>
                                                <span class="text-slate-400">Keluar:</span>
                                                <span class="text-red-500 text-right">Rp <?= number_format($rep['total_pengeluaran'], 0, ',', '.'); ?></span>
                                                <span class="text-slate-500 font-bold border-t border-slate-100 pt-0.5">Saldo:</span>
                                                <span class="text-blue-600 font-bold text-right border-t border-slate-100 pt-0.5">Rp <?= number_format($rep['saldo_akhir'], 0, ',', '.'); ?></span>
                                            </div>
                                        </td>
                                        <td class="p-4 text-center">
                                            <div class="flex items-center justify-center gap-1">
                                                <a href="laporan.php?mode=detail&id=<?= $rep['id_laporan']; ?>" class="p-1.5 border border-slate-100 rounded-lg bg-white hover:bg-slate-50 text-blue-500 shadow-sm transition-all" title="Lihat Detail">
                                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                                </a>
                                                <a href="laporan.php?export_mode=excel&action_id=<?= $rep['id_laporan']; ?>" class="p-1.5 border border-slate-100 rounded-lg bg-white hover:bg-slate-50 text-emerald-500 shadow-sm transition-all" title="Unduh Excel">
                                                    <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                                                </a>
                                                <button type="button" onclick="bukaModalHapusLaporan(<?= $rep['id_laporan']; ?>, '<?= $rep['periode']; ?>')" class="p-1.5 border border-slate-100 rounded-lg bg-white hover:bg-slate-50 text-red-500 shadow-sm transition-all" title="Hapus Arsip">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                echo "<tr><td colspan='7' class='p-8 text-center text-slate-400 font-medium bg-slate-50/50'>Belum ada riwayat dokumen laporan kas yang diarsipkan.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div id="modalHapusLaporan" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-xl space-y-4 transform scale-95 transition-all">
            <div class="text-center space-y-2">
                <div class="w-12 h-12 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto shadow-sm">
                    <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                </div>
                <h4 class="text-base font-black text-slate-800">Hapus Arsip Laporan?</h4>
                <p class="text-xs text-slate-500 leading-relaxed">Tindakan ini hanya menghapus dokumen berkas historis rekap periode <span id="txtPeriodeHapusTarget" class="font-bold text-slate-700"></span>. Data transaksi asli aman.</p>
            </div>
            <form method="POST" action="laporan.php" class="flex gap-2 pt-2">
                <input type="hidden" name="id_laporan_target" id="inputHiddenIdLaporanHapus">
                <button type="button" onclick="tutupModalHapusLaporan()" class="flex-1 py-2.5 border rounded-xl text-xs font-bold text-slate-500 bg-white hover:bg-slate-50 transition-all">Batal</button>
                <button type="submit" name="action_execute_delete_report" class="flex-1 py-2.5 bg-red-500 hover:bg-red-600 text-white text-xs font-bold rounded-xl shadow-md transition-all">Ya, Hapus</button>
            </form>
        </div>
    </div>

    <script>
    function pilihTipeLaporanWizard(tipe) {
        document.getElementById('inputHiddenJenisLaporan').value = tipe;
        const tabs = ['Mingguan', 'Bulanan', 'Tahunan'];
        tabs.forEach(t => {
            const btn = document.getElementById('btnTab' + t);
            if(t === tipe) {
                btn.className = "px-4 py-1.5 rounded-lg bg-white text-blue-600 shadow-sm transition-all";
            } else {
                btn.className = "px-4 py-1.5 rounded-lg transition-all text-slate-500";
            }
        });

        if(tipe === 'Mingguan') {
            document.getElementById('wrapperFilterMingguan').classList.remove('hidden');
            document.getElementById('wrapperFilterBulan').classList.add('hidden');
            document.getElementById('wrapperFilterTahun').classList.add('hidden');
            document.getElementById('tgl_mulai_input').required = true;
            document.getElementById('tgl_akhir_input').required = true;
        } else if(tipe === 'Tahunan') {
            document.getElementById('wrapperFilterMingguan').classList.add('hidden');
            document.getElementById('wrapperFilterBulan').classList.add('hidden');
            document.getElementById('wrapperFilterTahun').classList.remove('hidden');
            document.getElementById('tgl_mulai_input').required = false;
            document.getElementById('tgl_akhir_input').required = false;
        } else {
            document.getElementById('wrapperFilterMingguan').classList.add('hidden');
            document.getElementById('wrapperFilterBulan').classList.remove('hidden');
            document.getElementById('wrapperFilterTahun').classList.remove('hidden');
            document.getElementById('tgl_mulai_input').required = false;
            document.getElementById('tgl_akhir_input').required = false;
        }
    }

    function bukaModalHapusLaporan(id, periode) {
        document.getElementById('inputHiddenIdLaporanHapus').value = id;
        document.getElementById('txtPeriodeHapusTarget').innerText = periode;
        const modal = document.getElementById('modalHapusLaporan');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModalHapusLaporan() {
        const modal = document.getElementById('modalHapusLaporan');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('inputCariRiwayat')?.addEventListener('input', jalankanFilterRiwayat);
    document.getElementById('filterJenisRiwayat')?.addEventListener('change', jalankanFilterRiwayat);

    function jalankanFilterRiwayat() {
        const kataKunci = document.getElementById('inputCariRiwayat').value.toLowerCase();
        const jenisDipilih = document.getElementById('filterJenisRiwayat').value;
        const barisLaporan = document.querySelectorAll('.row-laporan-item');

        barisLaporan.forEach(row => {
            const textPeriode = row.getAttribute('data-periode');
            const textJenis = row.getAttribute('data-jenis');
            const cocokKataKunci = textPeriode.includes(kataKunci);
            const cocokJenis = jenisDipilih === "" || textJenis === jenisDipilih;

            if(cocokKataKunci && cocokJenis) { row.style.display = ""; } 
            else { row.style.display = "none"; }
        });
    }
    </script>
<?php endif; ?>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        if(typeof lucide !== 'undefined') { lucide.createIcons(); }
    });
</script>

<?php include '../templates/footer.php'; ?>