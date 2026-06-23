<?php
// ====================================================================
// sikeugereja — MODUL LOG AKTIVITAS / AUDIT TRAIL DATA SEMESTA
// Pendekatan: Prosedural Murni | 100% Server-Side Search & Filter Dinamis
// Hak Akses: Eksklusif Hanya Admin Utama (Admin Internal Otomatis Diblokir)
// REVISI: Pembersihan Fitur Ekspor Log & Perbaikan Sintaks Baris Tabel
// ====================================================================
session_start();
require_once '../config/koneksi.php';

// 1. Proteksi Gerbang Otentikasi Sesi Login Global
if (!isset($_SESSION['auth_sikeugereja']) || $_SESSION['auth_sikeugereja'] !== true) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

// 2. Otorisasi Ketat: Hanya Admin Utama yang boleh melihat Jejak Audit
if ($_SESSION['role'] !== 'Admin Utama') {
    echo "<script>alert('Akses Ditolak! Hanya Admin Utama yang berhak melihat log aktivitas sistem.'); window.location.href='dashboard_admin.php';</script>";
    exit;
}

$id_gereja_aktif = $_SESSION['id_gereja'];
$page_title      = "Log Aktivitas";
$active_menu     = "log";

// ====================================================================
// 3. MENANGKAP INPUTAN SEARCH & FILTER DARI URL GET (SERVER-SIDE SUBMIT)
// ====================================================================
$s_keyword = isset($_GET['search_log']) ? trim(mysqli_real_escape_string($koneksi, $_GET['search_log'])) : '';
$s_modul   = isset($_GET['modul_log']) ? trim(mysqli_real_escape_string($koneksi, $_GET['modul_log'])) : 'Semua';
$s_user    = isset($_GET['user_log']) ? trim(mysqli_real_escape_string($koneksi, $_GET['user_log'])) : 'Semua';

// Membangun klausa WHERE secara dinamis untuk isolasi multi-tenant jemaat
$where_clause = "WHERE l.id_gereja = '$id_gereja_aktif'";

if ($s_keyword !== '') {
    $where_clause .= " AND l.aktivitas LIKE '%$s_keyword%'";
}

if ($s_modul !== 'Semua') {
    if ($s_modul === 'Transaksi') {
        $where_clause .= " AND (l.aktivitas LIKE '%transaksi%' OR l.aktivitas LIKE '%Transaksi%' OR l.aktivitas REGEXP '\\\\bkas\\\\b')";
    } elseif ($s_modul === 'Laporan') {
        $where_clause .= " AND (l.aktivitas LIKE '%laporan%' OR l.aktivitas LIKE '%Laporan%' OR l.aktivitas LIKE '%arsip%')";
    } elseif ($s_modul === 'Kategori') {
        $where_clause .= " AND (l.aktivitas LIKE '%kategori%' OR l.aktivitas LIKE '%Kategori%')";
    } elseif ($s_modul === 'Autentikasi') {
        $where_clause .= " AND (l.aktivitas LIKE '%otentikasi%' OR l.aktivitas LIKE '%login%' OR l.aktivitas LIKE '%Login%' OR l.aktivitas LIKE '%keluar%' OR l.aktivitas LIKE '%logout%' OR l.aktivitas LIKE '%pemulihan%' OR l.aktivitas LIKE '%password%' OR l.aktivitas LIKE '%sandi%')";
    } elseif ($s_modul === 'Profil') {
        $where_clause .= " AND (l.aktivitas LIKE '%profil%' OR l.aktivitas LIKE '%logo%' OR l.aktivitas LIKE '%gereja%')";
    } elseif ($s_modul === 'Pengguna') {
        $where_clause .= " AND (l.aktivitas LIKE '%pengguna%' OR l.aktivitas LIKE '%Pengguna%' OR l.aktivitas LIKE '%user%')";
    }
}

if ($s_user !== 'Semua') {
    $where_clause .= " AND u.nama = '$s_user'";
}

// ====================================================================
// 4. BACKEND AGREGASI METRIK 4 KARTU ATAS (100% SINKRON TAMPILAN)
// ====================================================================
// Kartu 1: Total Seluruh Aktivitas Tenant Gereja Ini
$q_total_act = mysqli_query($koneksi, "SELECT COUNT(id_log) as total FROM activity_logs WHERE id_gereja = '$id_gereja_aktif'");
$total_aktivitas = mysqli_fetch_assoc($q_total_act)['total'] ?? 0;

// Kartu 2: Aktivitas yang terjadi Hari Ini
$q_hari_ini = mysqli_query($koneksi, "SELECT COUNT(id_log) as total FROM activity_logs WHERE id_gereja = '$id_gereja_aktif' AND DATE(waktu) = CURDATE()");
$hari_ini_total = mysqli_fetch_assoc($q_hari_ini)['total'] ?? 0;

// Kartu 3: Total Login Berhasil
$q_login_success = mysqli_query($koneksi, "SELECT COUNT(id_log) as total FROM activity_logs WHERE id_gereja = '$id_gereja_aktif' AND (aktivitas LIKE '%otentikasi%' OR aktivitas LIKE '%login%' OR aktivitas LIKE '%Login%')");
$login_berhasil = mysqli_fetch_assoc($q_login_success)['total'] ?? 0;

// Kartu 4: Total Perubahan Data
$q_perubahan = mysqli_query($koneksi, "SELECT COUNT(id_log) as total FROM activity_logs WHERE id_gereja = '$id_gereja_aktif' AND (aktivitas LIKE '%Membuat%' OR aktivitas LIKE '%Menambahkan%' OR aktivitas LIKE '%Memperbarui%' OR aktivitas LIKE '%Hapus%' OR aktivitas LIKE '%Menghapus%')");
$perubahan_data = mysqli_fetch_assoc($q_perubahan)['total'] ?? 0;

include '../templates/header.php';
include '../templates/sidebar_admin.php';
?>

<div class="space-y-6">
    
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Log Aktivitas</h1>
            <p class="text-xs text-slate-400 mt-0.5">Riwayat seluruh aktivitas pengguna dalam sistem</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-1.5">
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Total Aktivitas</p>
            <h3 class="text-2xl font-black text-blue-600 tracking-tight"><?= $total_aktivitas; ?></h3>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-1.5">
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Hari Ini</p>
            <h3 class="text-2xl font-black text-emerald-600 tracking-tight"><?= $hari_ini_total; ?></h3>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-1.5">
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Login Berhasil</p>
            <h3 class="text-2xl font-black text-amber-500 tracking-tight"><?= $login_berhasil; ?></h3>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-1.5">
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Perubahan Data</p>
            <h3 class="text-2xl font-black text-purple-600 tracking-tight"><?= $perubahan_data; ?></h3>
        </div>
    </div>

    <form method="GET" action="" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="relative flex items-center">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none"></i>
            <input type="text" name="search_log" value="<?= htmlspecialchars($s_keyword); ?>" 
                onkeydown="if(event.key === 'Enter') { this.form.submit(); }"
                placeholder="Cari aktivitas lalu tekan enter..." 
                class="w-full pl-10 pr-3 py-2.5 bg-white border border-[#E2E8F0] rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500/10 placeholder-slate-400">
        </div>
        <div>
            <select name="modul_log" onchange="this.form.submit()" class="w-full px-3 py-2.5 bg-white border border-[#E2E8F0] rounded-xl text-xs font-bold text-slate-700 focus:outline-none shadow-sm">
                <option value="Semua" <?= $s_modul === 'Semua' ? 'selected' : ''; ?>>Semua Modul</option>
                <option value="Transaksi" <?= $s_modul === 'Transaksi' ? 'selected' : ''; ?>>Transaksi</option>
                <option value="Laporan" <?= $s_modul === 'Laporan' ? 'selected' : ''; ?>>Laporan</option>
                <option value="Kategori" <?= $s_modul === 'Kategori' ? 'selected' : ''; ?>>Kategori</option>
                <option value="Profil" <?= $s_modul === 'Profil' ? 'selected' : ''; ?>>Profil</option>
                <option value="Pengguna" <?= $s_modul === 'Pengguna' ? 'selected' : ''; ?>>Pengguna</option>
                <option value="Autentikasi" <?= $s_modul === 'Autentikasi' ? 'selected' : ''; ?>>Autentikasi</option>
            </select>
        </div>
        <div class="flex gap-2">
            <select name="user_log" onchange="this.form.submit()" class="w-full px-3 py-2.5 bg-white border border-[#E2E8F0] rounded-xl text-xs font-bold text-slate-700 focus:outline-none shadow-sm">
                <option value="Semua" <?= $s_user === 'Semua' ? 'selected' : ''; ?>>Semua Pengguna</option>
                <?php
                $q_opt_user = mysqli_query($koneksi, "SELECT DISTINCT u.nama FROM activity_logs l JOIN users u ON l.id_user = u.id_user WHERE l.id_gereja = '$id_gereja_aktif'");
                while($opt_u = mysqli_fetch_assoc($q_opt_user)) {
                    $selected_usr = ($s_user === $opt_u['nama']) ? 'selected' : '';
                    echo "<option value='".htmlspecialchars($opt_u['nama'])."' $selected_usr>".htmlspecialchars($opt_u['nama'])."</option>";
                }
                ?>
            </select>
            <?php if($s_keyword !== '' || $s_modul !== 'Semua' || $s_user !== 'Semua'): ?>
                <a href="log_aktivitas.php" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl flex items-center justify-center shadow-sm transition-all">
                    Reset
                </a>
            <?php endif; ?>
        </div>
    </form>

    <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs whitespace-nowrap" id="tabelMasterAuditLogs">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[#64748B] font-bold text-[10px] tracking-wider uppercase">
                        <th class="p-4 w-44">WAKTU</th>
                        <th class="p-4 w-48">PENGGUNA</th>
                        <th class="p-4">AKTIVITAS</th>
                        <th class="p-4 w-32">MODUL</th>
                        <th class="p-4 w-52">DETAIL</th>
                        <th class="p-4 w-32">TENANT ID</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600 font-medium" id="bodyRowDataLogs">
                    <?php
                    // Tarik data gabungan yang sudah disaring via klausa WHERE di database server
                    $query_audit = "SELECT l.*, u.nama, u.role FROM activity_logs l 
                                    JOIN users u ON l.id_user = u.id_user 
                                    $where_clause 
                                    ORDER BY l.id_log DESC";
                    $res_audit = mysqli_query($koneksi, $query_audit);

                    if ($res_audit && mysqli_num_rows($res_audit) > 0) {
                        while ($log = mysqli_fetch_assoc($res_audit)) {
                            $txt_act = $log['aktivitas'];
                            $modul_label = "Lainnya";
                            $bg_badge = "bg-slate-50 text-slate-500 border-slate-100";
                            $detail_desc = "Aktivitas sistem umum";

                            if (strpos($txt_act, 'otentikasi') !== false || strpos($txt_act, 'login') !== false || strpos($txt_act, 'Login') !== false || strpos($txt_act, 'keluar') !== false || strpos($txt_act, 'logout') !== false || strpos($txt_act, 'pemulihan') !== false || strpos($txt_act, 'password') !== false || strpos($txt_act, 'sandi') !== false) {
                                $modul_label = "Autentikasi";
                                $bg_badge = "bg-slate-50 text-slate-500 border-slate-100";
                                $detail_desc = "Sesi operasional browser berjalan";
                            } elseif (strpos($txt_act, 'transaksi') !== false || strpos($txt_act, 'Transaksi') !== false || preg_match('/\bkas\b/i', $txt_act)) {
                                $modul_label = "Transaksi";
                                $bg_badge = "bg-blue-50 text-blue-600 border-blue-100";
                                $detail_desc = "Mutasi kas finansial jemaat";
                            } elseif (strpos($txt_act, 'laporan') !== false || strpos($txt_act, 'Laporan') !== false || strpos($txt_act, 'arsip') !== false) {
                                $modul_label = "Laporan";
                                $bg_badge = "bg-purple-50 text-purple-600 border-purple-100";
                                $detail_desc = "Arsip berkas rekap laporan keuangan";
                            } elseif (strpos($txt_act, 'kategori') !== false || strpos($txt_act, 'Kategori') !== false) {
                                $modul_label = "Kategori";
                                $bg_badge = "bg-amber-50 text-amber-600 border-amber-100";
                                $detail_desc = "Pengelompokan pos anggaran kas";
                            } elseif (strpos($txt_act, 'profil') !== false || strpos($txt_act, 'logo') !== false || strpos($txt_act, 'gereja') !== false) {
                                $modul_label = "Profil";
                                $bg_badge = "bg-teal-50 text-teal-600 border-teal-100";
                                $detail_desc = "Pengaturan profil gereja";
                            } elseif (strpos($txt_act, 'pengguna') !== false || strpos($txt_act, 'Pengguna') !== false || strpos($txt_act, 'user') !== false) {
                                $modul_label = "Pengguna";
                                $bg_badge = "bg-rose-50 text-rose-600 border-rose-100";
                                $detail_desc = "Manajemen akses pengguna";
                            }
                            ?>
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="p-4">
                                    <div class="text-slate-700 font-semibold"><?= date('d M Y,', strtotime($log['waktu'])); ?></div>
                                    <div class="text-slate-500 font-medium mt-0.5"><?= date('H:i:s', strtotime($log['waktu'])); ?></div>
                                    <div class="text-[10px] font-mono text-slate-300 uppercase mt-0.5">LOG-<?= str_pad($log['id_log'], 4, "0", STR_PAD_LEFT); ?></div>
                                </td>

                                <td class="p-4">
                                    <div class="font-extrabold text-slate-900 text-sm"><?= htmlspecialchars($log['nama']); ?></div>
                                    <div class="text-[10px] text-slate-400 mt-0.5 font-medium"><?= $log['role']; ?></div>
                                </td>

                                <td class="p-4 text-slate-700 font-normal leading-relaxed whitespace-pre-line"><?= htmlspecialchars($log['aktivitas']); ?></td>

                                <td class="p-4">
                                    <span class="px-2.5 py-1 rounded-full font-bold text-[10px] border <?= $bg_badge; ?>">
                                        <?= $modul_label; ?>
                                    </span>
                                </td>

                                <td class="p-4 text-slate-400 font-normal max-w-xs truncate"><?= $detail_desc; ?></td>

                                <td class="p-4 font-mono font-bold text-blue-500 tracking-wider">
                                    <?= $_SESSION['id_tenant_visual']; ?>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr><td colspan="6" class="p-12 text-center text-slate-400 font-medium bg-slate-50/10">Belum ada rekam jejak aktivitas finansial yang cocok dengan kriteria pencarian.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        if(typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

<?php include '../templates/footer.php'; ?>