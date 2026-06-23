<?php
// ====================================================================
// sikeugereja — MODUL MANAJEMEN PUBLIKASI TRANSPARANSI JEMAAT
// Pendekatan: Prosedural Murni | Sesuai Spesifikasi SKPL & DPPL v2.1
// FIX TOTAL: Perbaikan Responsivitas Dropdown & Pop-Up Form di HP Seluler
// ====================================================================
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['auth_sikeugereja']) || $_SESSION['auth_sikeugereja'] !== true) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

$id_gereja_aktif = $_SESSION['id_gereja'];
$id_user_aktif   = $_SESSION['id_user'];
$page_title      = "Transparansi Jemaat";
$active_menu     = "transparansi";

// ========================================================
// 2. BACKEND ENGINE MASTER CRUD TRANSPARANSI (SINKRON DATA)
// ========================================================

// Handler A: Aksi Simpan Tautan Transparansi Baru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_GET['action']) && $_GET['action'] == 'insert') {
    $nama_laporan = mysqli_real_escape_string($koneksi, $_POST['nama_laporan']);
    $token_acak   = "qrc-" . strtolower(str_replace(' ', '', $nama_laporan)) . "-" . rand(10, 99);
    $status       = mysqli_real_escape_string($koneksi, $_POST['status']);
    $id_laporan_ref = isset($_POST['id_laporan']) ? (int)$_POST['id_laporan'] : 0;

    $q_insert = "INSERT INTO transparency_links (token, id_laporan, id_gereja, status, total_views, created_at) 
                 VALUES ('$token_acak', $id_laporan_ref, '$id_gereja_aktif', '$status', 0, NOW())";
    
    if (mysqli_query($koneksi, $q_insert)) {
        $log_text = "Membuat tautan transparansi jemaat baru untuk: " . $nama_laporan;
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log_text', NOW(), '$id_gereja_aktif')");
        header("Location: transparansi.php?status=success&msg=dibuat");
        exit;
    }
}

// Handler B: Ubah Status Aktif / Nonaktif Tautan Seketika
if (isset($_GET['action']) && $_GET['action'] == 'toggle' && isset($_GET['id'])) {
    $id_target = (int)$_GET['id'];
    $current_status = mysqli_real_escape_string($koneksi, $_GET['current']);
    $new_status = ($current_status == 'Aktif') ? 'Nonaktif' : 'Aktif';

    mysqli_query($koneksi, "UPDATE transparency_links SET status='$new_status' WHERE id_tautan=$id_target AND id_gereja='$id_gereja_aktif'");
    header("Location: transparansi.php");
    exit;
}

// Handler C: AJAX Fetch Data Tunggal untuk Pop-Up QR
if (isset($_GET['action']) && $_GET['action'] == 'get_qr_data' && isset($_GET['id'])) {
    $id_qr = (int)$_GET['id'];
    $query_qr = mysqli_query($koneksi, "SELECT tl.*, r.periode, r.jenis_laporan FROM transparency_links tl LEFT JOIN reports r ON tl.id_laporan = r.id_laporan WHERE tl.id_tautan = $id_qr AND tl.id_gereja = '$id_gereja_aktif'");
    echo json_encode(mysqli_fetch_assoc($query_qr));
    exit;
}

// ========================================================
// E. Agregasi Counter Atas (SINKRON DATA NYATA)
// ========================================================
$total_tautan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_tautan) as total FROM transparency_links WHERE id_gereja='$id_gereja_aktif'"))['total'] ?? 0;
$total_tautan_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_tautan) as total FROM transparency_links WHERE status='Aktif' AND id_gereja='$id_gereja_aktif'"))['total'] ?? 0;
$total_tampilan_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(total_views) as total FROM transparency_links WHERE id_gereja='$id_gereja_aktif'"))['total'] ?? 0;

$ambil_grj = mysqli_query($koneksi, "SELECT nama_gereja FROM churches WHERE id_gereja = '$id_gereja_aktif'");
$data_grj  = mysqli_fetch_assoc($ambil_grj);

include '../templates/header.php';
include '../templates/sidebar_admin.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<div class="space-y-6">

    <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-xs font-semibold flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
            <span>Tautan Publikasi Transparansi Jemaat Berhasil Diperbarui!</span>
        </div>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Transparansi Jemaat</h1>
            <p class="text-xs text-slate-400 mt-0.5">Kelola tautan dan QR Code laporan keuangan publik</p>
        </div>
        <button onclick="bukaModalBuatTautan()" class="w-full sm:w-auto justify-center bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold py-2.5 px-4 rounded-xl shadow-md flex items-center gap-1.5 transition-all">
            <i data-lucide="plus" class="w-4 h-4"></i> Buat Tautan Baru
        </button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm">
            <p class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Total Tautan</p>
            <h3 class="text-xl font-black text-blue-600 mt-1"><?= $total_tautan; ?> <span class="text-xs font-medium text-slate-400">tautan dibuat</span></h3>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm">
            <p class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Tautan Aktif</p>
            <h3 class="text-xl font-black text-emerald-600 mt-1"><?= $total_tautan_aktif; ?> <span class="text-xs font-medium text-slate-400">tautan aktif</span></h3>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm">
            <p class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Total Tampilan</p>
            <h3 class="text-xl font-black text-purple-600 mt-1"><?= number_format($total_tampilan_data, 0, ',', '.'); ?> <span class="text-xs font-medium text-slate-400">total akses jemaat</span></h3>
        </div>
    </div>

    <div class="bg-white border border-[#E2E8F0] p-4 sm:p-6 rounded-3xl shadow-sm space-y-4">
        <h3 class="text-base font-extrabold text-slate-800">Daftar Tautan Transparansi</h3>
        <div class="overflow-x-auto w-full -mx-4 px-4 sm:mx-0 sm:px-0">
            <table class="w-full text-left border-collapse text-xs whitespace-nowrap min-w-[600px]">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[#64748B] font-bold uppercase tracking-wider text-[10px]">
                        <th class="p-4">NAMA / LAPORAN</th>
                        <th class="p-4">TOKEN TAUTAN</th>
                        <th class="p-4">DIBUAT</th>
                        <th class="p-4">TAMPILAN</th>
                        <th class="p-4">STATUS</th>
                        <th class="p-4 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600 font-medium">
                    <?php
                    $q_list = mysqli_query($koneksi, "SELECT tl.*, r.periode, r.jenis_laporan FROM transparency_links tl LEFT JOIN reports r ON tl.id_laporan = r.id_laporan WHERE tl.id_gereja = '$id_gereja_aktif' ORDER BY tl.id_tautan DESC");
                    if (mysqli_num_rows($q_list) > 0) {
                        while ($row = mysqli_fetch_assoc($q_list)) {
                            $is_aktif = ($row['status'] == 'Aktif');
                            $nama_tampilan_lap = ($row['jenis_laporan'] ?? 'Bulanan') . " - " . ($row['periode'] ?? 'Umum');
                            ?>
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="p-4">
                                    <div class="font-bold text-slate-800 text-sm">Laporan <?= htmlspecialchars($row['periode'] ?? 'Internal'); ?></div>
                                    <div class="text-[10px] text-slate-400 mt-0.5"><?= htmlspecialchars($nama_tampilan_lap); ?></div>
                                </td>
                                <td class="p-4">
                                    <div class="inline-flex items-center gap-2 bg-slate-50 px-2.5 py-1 rounded-lg border text-slate-500 font-mono text-[11px]">
                                        <span>/<?= htmlspecialchars($row['token']); ?></span>
                                    </div>
                                </td>
                                <td class="p-4 text-slate-400 font-normal"><?= date('d M Y', strtotime($row['created_at'])); ?></td>
                                <td class="p-4 font-bold text-slate-700"><?= number_format($row['total_views'], 0, ',', '.'); ?></td>
                                <td class="p-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $is_aktif ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400'; ?>">
                                        <?= htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button type="button" onclick="pemicuQrModalGenerator(<?= $row['id_tautan']; ?>)" class="text-purple-500 hover:text-purple-700 p-1 transition-colors">
                                            <i data-lucide="qr-code" class="w-4 h-4"></i>
                                        </button>
                                        <button type="button" onclick="bukaDirectLinkJemaat('<?= $row['token']; ?>')" class="text-blue-500 hover:text-blue-700 p-1 transition-colors" title="Preview Halaman Jemaat">
                                            <i data-lucide="external-link" class="w-4 h-4"></i>
                                        </button>
                                        <a href="transparansi.php?action=toggle&id=<?= $row['id_tautan']; ?>&current=<?= $row['status']; ?>" class="<?= $is_aktif ? 'text-emerald-500' : 'text-slate-300'; ?> hover:scale-110 transition-transform">
                                            <i data-lucide="<?= $is_aktif ? 'toggle-right' : 'toggle-left'; ?>" class="w-5 h-5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo "<tr><td colspan='6' class='p-12 text-center text-slate-400 font-medium bg-slate-50/20'>Belum ada tautan transparansi jemaat yang diaktifkan.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="modalBuatTautan" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-5 sm:p-6 relative animate-in fade-in zoom-in-95 duration-150">
        <button type="button" onclick="tutupModalBuatTautan()" class="absolute right-4 top-4 text-slate-400 p-1.5 hover:bg-slate-100 bg-slate-50 rounded-full transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        <h3 class="text-base font-bold text-slate-900 border-b pb-3 tracking-tight">Buat Tautan Transparansi Baru</h3>
        
        <form action="transparansi.php?action=insert" method="POST" class="space-y-4 pt-4 text-xs">
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Nama Tautan *</label>
                <input type="text" name="nama_laporan" placeholder="Contoh: Laporan Juni 2026" required
                    class="w-full p-2.5 rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-800 font-medium text-xs">
            </div>
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Pilih Dokumen Arsip Laporan *</label>
                <select name="id_laporan" required class="w-full max-w-full p-2.5 rounded-xl border border-[#E2E8F0] bg-white text-slate-700 font-medium focus:outline-none text-xs block truncate">
                    <option value="">Pilih laporan yang akan dibagikan...</option>
                    <?php
                    $q_rep_opt = mysqli_query($koneksi, "SELECT id_laporan, periode, jenis_laporan FROM reports WHERE id_gereja='$id_gereja_aktif' ORDER BY id_laporan DESC");
                    while($opt = mysqli_fetch_assoc($q_rep_opt)) {
                        echo "<option value='".$opt['id_laporan']."'>".$opt['jenis_laporan']." — ".$opt['periode']."</option>";
                    }
                    ?>
                </select>
            </div>
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Status Akses Awal *</label>
                <select name="status" required class="w-full max-w-full p-2.5 rounded-xl border border-[#E2E8F0] bg-white text-slate-700 font-medium focus:outline-none text-xs block">
                    <option value="Aktif">Aktif (Dapat Di-scan Jemaat)</option>
                    <option value="Nonaktif">Nonaktif (Tutup Akses)</option>
                </select>
            </div>
            
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="tutupModalBuatTautan()" class="flex-1 py-2.5 border border-slate-200 rounded-xl font-bold text-slate-500 hover:bg-slate-50 text-xs">Batal</button>
                <button type="submit" class="flex-1 py-2.5 bg-[#2563EB] hover:bg-blue-700 text-white font-bold rounded-xl shadow-md flex items-center justify-center gap-1.5 text-xs"><i data-lucide="check" class="w-4 h-4"></i> Buat Tautan</button>
            </div>
        </form>
    </div>
</div>

<div id="modalQrCodeDisplay" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl p-5 sm:p-6 text-center space-y-5 relative animate-in fade-in zoom-in-95 duration-150">
        <button type="button" onclick="tutupModalQrDisplay()" class="absolute right-4 top-4 text-slate-400 p-1.5 hover:bg-slate-100 bg-slate-50 rounded-full transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        
        <div>
            <h3 class="text-base font-black text-slate-900 tracking-tight" id="labelTxtNamaLaporanQr">Laporan Transparansi</h3>
            <p id="labelTxtSubJenis" class="text-[11px] text-slate-400 mt-0.5 font-medium">Bulanan - Juni 2026</p>
        </div>

        <div class="bg-white border border-slate-100 rounded-2xl p-4 w-44 h-44 mx-auto flex items-center justify-center shadow-sm" id="wadahInjeksiEngineQrCanvas">
        </div>

        <div class="text-blue-500 font-mono text-[10px] sm:text-[11px] select-all break-all text-center underline px-2" id="labelTxtAlamatLinkTautan">
            https://app.sikeugereja.id/transparansi/...
        </div>

        <div class="flex gap-2 pt-1">
            <button onclick="eksekusiSalinTautanClipboard()" class="flex-1 py-2 border rounded-xl text-[11px] font-bold text-slate-600 bg-white hover:bg-slate-50 transition-all flex items-center justify-center gap-1"><i data-lucide="copy" class="w-3.5 h-3.5"></i> Salin Tautan</button>
            <button onclick="eksekusiUnduhQrImage()" class="flex-1 py-2 bg-[#2563EB] hover:bg-blue-700 text-white text-[11px] font-bold rounded-xl shadow-md flex items-center justify-center gap-1"><i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh QR</button>
        </div>
        <button type="button" onclick="bukaPreviewHalamanJemaat()" class="w-full py-2 border border-slate-100 rounded-xl text-xs font-bold text-blue-500 bg-blue-50/50 hover:bg-blue-100/80 transition-all">Preview Halaman Jemaat</button>
    </div>
</div>

<script>
    function bukaModalBuatTautan() { document.getElementById("modalBuatTautan").classList.remove("hidden"); }
    function tutupModalBuatTautan() { document.getElementById("modalBuatTautan").classList.add("hidden"); }

    function dapatkanUrlBaseJemaat(token) {
        let currentPath = window.location.pathname;
        let folderPath = currentPath.substring(0, currentPath.lastIndexOf('/'));
        return window.location.origin + folderPath + "/jemaat_view.php?token=" + token;
    }

    function bukaDirectLinkJemaat(token) {
        let urlHalamanJemaat = dapatkanUrlBaseJemaat(token);
        window.open(urlHalamanJemaat, '_blank');
    }

    function pemicuQrModalGenerator(id) {
        fetch('transparansi.php?action=get_qr_data&id=' + id)
            .then(res => res.json())
            .then(data => {
                if(!data) {
                    alert('Gagal mengambil data QR Code.');
                    return;
                }
                document.getElementById("labelTxtNamaLaporanQr").innerText = "Laporan " + (data.periode || 'Internal');
                document.getElementById("labelTxtSubJenis").innerText = (data.jenis_laporan || 'Bulanan') + " - " + (data.periode || '');
                
                let absoluteUrl = dapatkanUrlBaseJemaat(data.token);
                
                document.getElementById("labelTxtAlamatLinkTautan").innerText = absoluteUrl;
                document.getElementById("wadahInjeksiEngineQrCanvas").innerHTML = "";

                new QRCode(document.getElementById("wadahInjeksiEngineQrCanvas"), {
                    text: absoluteUrl,
                    width: 150,
                    height: 150,
                    colorDark : "#0F172A",
                    colorLight : "#FFFFFF",
                    correctLevel : QRCode.CorrectLevel.H
                });

                document.getElementById("modalQrCodeDisplay").classList.remove("hidden");
                if(typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            })
            .catch(err => {
                console.error('Error fetching QR data:', err);
                alert('Terjadi kesalahan koneksi server saat memuat QR.');
            });
    }

    function tutupModalQrDisplay() { document.getElementById("modalQrCodeDisplay").classList.add("hidden"); }

    function eksekusiSalinTautanClipboard() {
        let textLink = document.getElementById("labelTxtAlamatLinkTautan").innerText;
        navigator.clipboard.writeText(textLink).then(() => {
            alert("Tautan transparansi jemaat berhasil disalin ke clipboard!");
        }).catch(err => {
            alert("Gagal menyalin tautan otomatis.");
        });
    }

    function eksekusiUnduhQrImage() {
        let imgTag = document.getElementById("wadahInjeksiEngineQrCanvas").getElementsByTagName('img')[0];
        if (imgTag) {
            let aLink = document.createElement('a');
            aLink.download = 'QR_' + document.getElementById("labelTxtNamaLaporanQr").innerText.replace(/ /g, '_') + '.png';
            aLink.href = imgTag.src;
            aLink.click();
        } else {
            alert("Gambar QR belum selesai dimuat. Silakan coba lagi.");
        }
    }

    function bukaPreviewHalamanJemaat() {
        let targetUrl = document.getElementById("labelTxtAlamatLinkTautan").innerText;
        window.open(targetUrl, '_blank');
    }
</script>

<?php include '../templates/footer.php'; ?>