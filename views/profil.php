<?php
// ====================================================================
// sikeugereja — MODUL MANAJEMEN IDENTITAS PROFIL GEREJA (TENANT SETTING)
// Pendekatan: Prosedural Murni | 100% Sinkron Struktur Mockup (Gambar image_b514c2.png)
// Hak Akses: Eksklusif Hanya Admin Utama (Admin Internal Otomatis Diblokir)
// ====================================================================
session_start();
require_once '../config/koneksi.php';

// 1. Proteksi Gerbang Otentikasi Sesi Login Global
if (!isset($_SESSION['auth_sikeugereja']) || $_SESSION['auth_sikeugereja'] !== true) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

// 2. Otorisasi Ketat: Hanya Admin Utama yang boleh mengonfigurasi Profil Gereja
if ($_SESSION['role'] !== 'Admin Utama') {
    echo "<script>alert('Akses Ditolak! Hanya Admin Utama yang berhak mengonfigurasi profil identitas gereja.'); window.location.href='dashboard_admin.php';</script>";
    exit;
}

$id_gereja_aktif = $_SESSION['id_gereja'];
$id_user_aktif   = $_SESSION['id_user'];
$page_title      = "Profil Gereja";
$active_menu     = "profil";

// ========================================================
// 3. BACKEND CONTROLLER: PROSEDURAL CRUD UPDATE TENANT
// ========================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_simpan_profil'])) {
    $nama_gereja  = mysqli_real_escape_string($koneksi, $_POST['nama_gereja']);
    $alamat       = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $telepon      = mysqli_real_escape_string($koneksi, $_POST['telepon']);
    $email_gereja = mysqli_real_escape_string($koneksi, $_POST['email_gereja']);
    $website      = mysqli_real_escape_string($koneksi, $_POST['website']);

    // Ambil info nama logo lama dari database
    $q_old_logo = mysqli_query($koneksi, "SELECT logo_gereja FROM churches WHERE id_gereja = '$id_gereja_aktif'");
    $old_logo_name = mysqli_fetch_assoc($q_old_logo)['logo_gereja'] ?? '';

    // Handler Upload File Gambar Logo Prosedural (Maks 2MB)
    if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['logo_file']['tmp_name'];
        $file_name = $_FILES['logo_file']['name'];
        $file_size = $_FILES['logo_file']['size'];
        
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['png', 'jpg', 'jpeg', 'svg'];

        if (!in_array($ext, $allowed_ext)) {
            header("Location: profil.php?status=error&msg=format_invalid");
            exit;
        }

        if ($file_size > 2 * 1024 * 1024) {
            header("Location: profil.php?status=error&msg=size_invalid");
            exit;
        }

        $new_logo_name = "logo_tenant_" . $id_gereja_aktif . "_" . time() . "." . $ext;
        $upload_dir = "../assets/img/logo/";
        
        // Buat folder otomatis jika belum ada di direktori XAMPP
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        if (move_uploaded_file($file_tmp, $upload_dir . $new_logo_name)) {
            // Hapus berkas logo lama agar hemat memori lokal
            if (!empty($old_logo_name) && file_exists($upload_dir . $old_logo_name)) {
                unlink($upload_dir . $old_logo_name);
            }
            $old_logo_name = $new_logo_name;
        }
    }

    // Eksekusi kueri pembaruan data Multi-Tenant terisolasi
    $query_update = "UPDATE churches SET 
                        nama_gereja = '$nama_gereja', 
                        alamat = '$alamat', 
                        no_telp = '$telepon', 
                        email_gereja = '$email_gereja', 
                        website = '$website',
                        logo_gereja = '$old_logo_name'
                     WHERE id_gereja = '$id_gereja_aktif'";

    if (mysqli_query($koneksi, $query_update)) {
        // 🔥 TRIGGER LOG AUDIT TRAIL: Masuk otomatis ke activity_logs kalian!
        $log_text = "Memperbarui data profil identitas dan logo resmi gereja: " . $nama_gereja;
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) 
                              VALUES ($id_user_aktif, '$log_text', NOW(), '$id_gereja_aktif')");
        
        header("Location: profil.php?status=success&msg=diperbarui");
        exit;
    }
}

// Fetch data master profil dari database real-time
$query_grj = mysqli_query($koneksi, "SELECT * FROM churches WHERE id_gereja = '$id_gereja_aktif'");
$profil = mysqli_fetch_assoc($query_grj);

include '../templates/header.php';
include '../templates/sidebar_admin.php';
?>

<?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
    <div class="mb-6 p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-xs font-semibold flex items-center gap-2 animate-in fade-in duration-200">
        <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
        <span>Identitas profil dan logo organisasi gereja berhasil diperbarui secara permanen!</span>
    </div>
<?php elseif (isset($_GET['status']) && $_GET['status'] == 'error'): ?>
    <div class="mb-6 p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-xs font-semibold flex items-center gap-2 animate-in fade-in duration-200">
        <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
        <span>
            <?php
            if ($_GET['msg'] == 'format_invalid') {
                echo "Format file tidak didukung! Hanya menerima JPG, PNG, atau SVG.";
            } elseif ($_GET['msg'] == 'size_invalid') {
                echo "Ukuran file terlalu besar! Maksimal ukuran logo adalah 2MB.";
            } else {
                echo "Gagal memperbarui profil!";
            }
            ?>
        </span>
    </div>
<?php endif; ?>

<form action="profil.php" method="POST" enctype="multipart/form-data" class="space-y-6 text-xs">
    
    <div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Profil Gereja</h1>
        <p class="text-xs text-slate-400 mt-0.5">Kelola informasi dan identitas gereja yang akan tampil pada laporan</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <div class="lg:col-span-5 space-y-6">
            
            <div class="bg-white border border-[#E2E8F0] p-6 rounded-2xl shadow-sm text-center flex flex-col items-center justify-center space-y-4">
                <h3 class="text-slate-800 font-bold text-sm w-full text-left">Logo Gereja</h3>
                
                <div class="relative group">
                    <div class="w-28 h-28 rounded-2xl bg-slate-50 border border-dashed border-slate-200 flex items-center justify-center overflow-hidden bg-cover bg-center">
                        <?php if (!empty($profil['logo_gereja']) && file_exists("../assets/img/logo/" . $profil['logo_gereja'])): ?>
                            <img src="../assets/img/logo/<?= $profil['logo_gereja']; ?>" class="w-full h-full object-contain p-2" id="imgPratinjauVisual">
                        <?php else: ?>
                            <div class="flex flex-col items-center justify-center text-slate-300" id="iconDefaultLogoPlaceholder">
                                <i data-lucide="building-2" class="w-10 h-10 stroke-[1.5]"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <label for="inputUploadLogoRaw" class="absolute -bottom-2 -right-2 w-8 h-8 rounded-full bg-[#2563EB] hover:bg-blue-700 text-white flex items-center justify-center shadow-md cursor-pointer transition-all">
                        <i data-lucide="camera" class="w-4 h-4"></i>
                    </label>
                    <input type="file" name="logo_file" id="inputUploadLogoRaw" accept="image/png, image/jpg, image/jpeg, image/svg+xml" class="hidden" onchange="previewImageProsedural(this)">
                </div>

                <div class="space-y-1">
                    <label for="inputUploadLogoRaw" class="inline-flex items-center gap-1.5 px-4 py-2 border border-slate-200 rounded-xl font-bold text-xs text-slate-700 bg-white hover:bg-slate-50 shadow-sm cursor-pointer transition-all">
                        <i data-lucide="upload-cloud" class="w-4 h-4 text-slate-500"></i> Unggah Logo
                    </label>
                    <p class="text-[10px] text-slate-400 font-medium pt-1">PNG, JPG, SVG. Maks 2MB.</p>
                </div>
            </div>

            <div class="bg-white border border-[#E2E8F0] p-6 rounded-2xl shadow-sm space-y-4">
                <h3 class="text-slate-800 font-bold text-sm">Informasi Sistem</h3>
                <div class="space-y-3 font-medium text-slate-600">
                    <div>
                        <span class="block text-[10px] text-slate-400 uppercase font-bold tracking-wider">Tenant ID</span>
                        <span class="text-xs font-mono font-bold text-blue-600 mt-0.5 block"><?= $_SESSION['id_tenant_visual'] ?? 'GRJ-0001'; ?></span>
                    </div>
                    <div>
                        <span class="block text-[10px] text-slate-400 uppercase font-bold tracking-wider">Bergabung</span>
                        <span class="text-xs text-slate-800 font-bold mt-0.5 block"><?= date('d F Y', strtotime($profil['created_at'] ?? '2026-01-15')); ?></span>
                    </div>
                    <div>
                        <span class="block text-[10px] text-slate-400 uppercase font-bold tracking-wider">Versi Platform</span>
                        <span class="text-xs text-slate-500 font-semibold mt-0.5 block">SiKeuGereja v2.1</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-7 space-y-6">
            
            <div class="bg-white border border-[#E2E8F0] p-6 rounded-2xl shadow-sm space-y-4">
                <h3 class="text-slate-800 font-bold text-sm mb-2">Data Gereja</h3>
                
                <div class="space-y-4">
                    <div>
                        <label class="text-xs font-bold text-slate-700 block mb-1.5">Nama Gereja *</label>
                        <input type="text" name="nama_gereja" id="formNamaGereja" value="<?= htmlspecialchars($profil['nama_gereja'] ?? ''); ?>" required oninput="sinkronisasiKopLaporanKanan()"
                            class="w-full p-2.5 rounded-xl border border-[#E2E8F0] bg-slate-50/40 text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-xs">
                    </div>
                    
                    <div>
                        <label class="text-xs font-bold text-slate-700 block mb-1.5">Alamat Gereja *</label>
                        <div class="relative flex items-center">
                            <i data-lucide="map-pin" class="w-4 h-4 text-slate-400 absolute left-3"></i>
                            <input type="text" name="alamat" id="formAlamatGereja" value="<?= htmlspecialchars($profil['alamat'] ?? ''); ?>" required oninput="sinkronisasiKopLaporanKanan()"
                                class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-[#E2E8F0] text-slate-700 font-medium focus:outline-none text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs font-bold text-slate-700 block mb-1.5">Nomor Telepon *</label>
                            <div class="relative flex items-center">
                                <i data-lucide="phone" class="w-4 h-4 text-slate-400 absolute left-3"></i>
                                <input type="text" name="telepon" id="formTeleponGereja" value="<?= htmlspecialchars($profil['no_telp'] ?? ''); ?>" required oninput="sinkronisasiKopLaporanKanan()"
                                    class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-[#E2E8F0] text-slate-700 font-medium focus:outline-none text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-700 block mb-1.5">Email Gereja *</label>
                            <div class="relative flex items-center">
                                <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3"></i>
                                <input type="email" name="email_gereja" id="formEmailGereja" value="<?= htmlspecialchars($profil['email_gereja'] ?? ''); ?>" required oninput="sinkronisasiKopLaporanKanan()"
                                    class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-[#E2E8F0] text-slate-700 font-medium focus:outline-none text-xs">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-bold text-slate-700 block mb-1.5">Website (opsional)</label>
                        <div class="relative flex items-center">
                            <i data-lucide="globe" class="w-4 h-4 text-slate-400 absolute left-3"></i>
                            <input type="text" name="website" id="formWebsiteGereja" value="<?= htmlspecialchars($profil['website'] ?? ''); ?>" placeholder="www.nama-gereja.id"
                                class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-[#E2E8F0] text-slate-700 font-medium focus:outline-none text-xs">
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-[#E2E8F0] p-6 rounded-2xl shadow-sm space-y-4">
                <div class="flex justify-between items-center">
                    <h3 class="text-slate-800 font-bold text-sm">Preview Header Laporan</h3>
                    <span class="px-2 py-0.5 bg-slate-100 text-slate-500 rounded font-bold text-[10px] flex items-center gap-1"><i data-lucide="eye" class="w-3 h-3"></i> Preview</span>
                </div>

                <div class="p-5 border border-slate-200/80 rounded-2xl bg-white shadow-inner relative flex flex-col space-y-4">
                    <div class="flex items-start justify-between border-b border-slate-200/80 pb-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-slate-50 border rounded-xl flex items-center justify-center overflow-hidden flex-shrink-0" id="previewContainerLogoKecil">
                                <?php if (!empty($profil['logo_gereja']) && file_exists("../assets/img/logo/" . $profil['logo_gereja'])): ?>
                                    <img src="../assets/img/logo/<?= $profil['logo_gereja']; ?>" class="w-full h-full object-contain p-1" id="imgPratinjauKecil">
                                <?php else: ?>
                                    <i data-lucide="building-2" class="w-5 h-5 text-blue-600"></i>
                                <?php endif; ?>
                            </div>
                            
                            <div class="space-y-0.5 text-[11px] font-medium text-slate-400">
                                <h4 class="font-extrabold text-sm text-slate-900 tracking-tight leading-tight" id="previewTxtNamaGereja"><?= htmlspecialchars($profil['nama_gereja'] ?? 'GMIM Tondano'); ?></h4>
                                <p class="text-slate-500" id="previewTxtAlamat"><?= htmlspecialchars($profil['alamat'] ?? 'Jalan Raya Tondano, Sulawesi Utara'); ?></p>
                                <div class="flex flex-wrap gap-x-3 gap-y-0.5 pt-0.5">
                                    <span class="flex items-center gap-1"><i data-lucide="phone" class="w-3 h-3"></i> <span id="previewTxtTelepon"><?= htmlspecialchars($profil['no_telp'] ?? '-'); ?></span></span>
                                    <span class="flex items-center gap-1"><i data-lucide="mail" class="w-3 h-3"></i> <span id="previewTxtEmail"><?= htmlspecialchars($profil['email_gereja'] ?? '-'); ?></span></span>
                                </div>
                            </div>
                        </div>

                        <div class="text-right flex flex-col items-end">
                            <span class="text-[10px] font-mono font-bold text-blue-600 tracking-wider"><?= $_SESSION['id_tenant_visual'] ?? 'GRJ-0001'; ?></span>
                            <span class="text-[9px] text-slate-400 mt-1 font-medium">Laporan Keuangan</span>
                            <span class="text-[9px] text-slate-400 font-bold"><?= date('F Y'); ?></span>
                        </div>
                    </div>

                    <div class="text-center py-2 uppercase text-[10px] font-black tracking-widest text-slate-500">
                        Laporan Keuangan Gereja — Periode <?= date('F Y'); ?>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" name="btn_simpan_profil" class="w-full sm:w-auto bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold py-3 px-6 rounded-xl shadow-md shadow-blue-500/10 flex items-center justify-center gap-1.5 transition-all">
                    <i data-lucide="save" class="w-4 h-4"></i> Simpan Profil Gereja
                </button>
            </div>

        </div>
    </div>
</form>

<script>
    // 1. Live Sync Sinkronisasi Isian Input ke Form Kertas Preview Sebelah Kanan
     Chil
    function sinkronisasiKopLaporanKanan() {
        document.getElementById("previewTxtNamaGereja").innerText = document.getElementById("formNamaGereja").value;
        document.getElementById("previewTxtAlamat").innerText     = document.getElementById("formAlamatGereja").value;
        document.getElementById("previewTxtTelepon").innerText    = document.getElementById("formTeleponGereja").value;
        document.getElementById("previewTxtEmail").innerText      = document.getElementById("formEmailGereja").value;
    }

    // 2. Fungsi Pratinjau Unggah File Foto Instan Tanpa Reload Server (Local Blob Object URL)
    function previewImageProsedural(inputSource) {
        if (inputSource.files && inputSource.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                // Bersihkan placeholder icon default jika sebelumnya kosong
                const placeholder = document.getElementById("iconDefaultLogoPlaceholder");
                if (placeholder) { placeholder.remove(); }

                // Ambil atau buat elemen img pratinjau besar kiri
                let imgBesar = document.getElementById("imgPratinjauVisual");
                if (!imgBesar) {
                    imgBesar = document.createElement("img");
                    imgBesar.id = "imgPratinjauVisual";
                    imgBesar.className = "w-full h-full object-contain p-2";
                    inputSource.parentNode.querySelector(".w-28").appendChild(imgBesar);
                }
                imgBesar.src = e.target.result;

                // Sinkronisasi otomatis ke wadah kertas surat kecil kanan (Gambar image_b514c2.png)
                const wadahKecil = document.getElementById("previewContainerLogoKecil");
                wadahKecil.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-contain p-1" id="imgPratinjauKecil">`;
            }
            reader.readAsDataURL(inputSource.files[0]);
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }
    });
</script>

<?php 
// Memanggil komponen penutup kaki halaman modular HTML
include '../templates/footer.php'; 
?>