<?php
// ====================================================================
// sikeugereja — MODUL MANAJEMEN AKUN PERSONAL PENGGUNA (PROFIL SAYA)
// Pendekatan: Prosedural Murni | Sesuai Spesifikasi Menu Dropdown Atas
// Hak Akses: Terbuka Untuk Semua Level Pengguna Pengurus (Multi-Role)
// ====================================================================
session_start();
require_once '../config/koneksi.php';

// 1. Proteksi Gerbang Otentikasi Sesi Login Global
if (!isset($_SESSION['auth_sikeugereja']) || $_SESSION['auth_sikeugereja'] !== true) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

$id_gereja_aktif = $_SESSION['id_gereja'];
$id_user_aktif   = $_SESSION['id_user'];
$page_title      = "Profil Saya";
$active_menu     = "profil_saya"; // Penanda menu independen

// ========================================================
// 2. BACKEND ENGINE (PROSEDURAL UPDATE DATA PERSONAL USER)
// ========================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_simpan_akun'])) {
    $nama  = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email_user']);
    
    // Logika Kondisional Kata Sandi: Jika diisi maka diubah, jika kosong abaikan
    if (!empty($_POST['password_baru'])) {
        $password_raw = $_POST['password_baru'];
        // Enkripsi aman dengan standar Bcrypt
        $password_secure = password_hash($password_raw, PASSWORD_BCRYPT);
        
        $query_update = "UPDATE users SET nama = '$nama', email = '$email', password = '$password_secure' WHERE id_user = $id_user_aktif AND id_gereja = '$id_gereja_aktif'";
    } else {
        $query_update = "UPDATE users SET nama = '$nama', email = '$email' WHERE id_user = $id_user_aktif AND id_gereja = '$id_gereja_aktif'";
    }

    if (mysqli_query($koneksi, $query_update)) {
        // Segarkan data session global aplikasi secara real-time
        $_SESSION['nama']  = $nama;
        $_SESSION['email'] = $email;

        // 🔥 Pemicu Log Audit Trail Otomatis
        $log_text = "Memperbarui data informasi personal akun dan kredensial pengurus.";
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log_text', NOW(), '$id_gereja_aktif')");
        
        header("Location: profil_saya.php?status=success");
        exit;
    }
}

// 3. Tarik data riil profil pengguna dari database
$query_user = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = $id_user_aktif AND id_gereja = '$id_gereja_aktif'");
$user = mysqli_fetch_assoc($query_user);

include '../templates/header.php';
include '../templates/sidebar_admin.php';
?>

<main class="flex-1 overflow-y-auto p-4 md:p-6 mb-8 flex justify-center">
    <div class="space-y-6 w-full max-w-2xl">

        <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
            <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-xs font-semibold flex items-center gap-2 animate-in fade-in duration-150">
                <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
                <span>Data informasi kredensial personal akun Anda berhasil diperbarui!</span>
            </div>
        <?php endif; ?>

        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Profil Saya</h1>
            <p class="text-xs text-slate-400 mt-0.5">Kelola informasi data personal, alamat email, dan kata sandi pengaman akun Anda</p>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm p-6 sm:p-8">
            <form action="profil_saya.php" method="POST" class="space-y-5 text-xs">
                
                <div class="flex items-center gap-4 border-b border-slate-50 pb-4">
                    <div class="w-14 h-14 rounded-full bg-blue-600 text-white font-mono font-black text-lg flex items-center justify-center shadow-inner uppercase">
                        <?= substr($user['nama'] ?? 'U', 0, 2); ?>
                    </div>
                    <div>
                        <h3 class="text-slate-900 font-extrabold text-base leading-tight"><?= htmlspecialchars($user['nama'] ?? 'User'); ?></h3>
                        <p class="text-[11px] text-slate-400 font-medium mt-0.5 flex items-center gap-1">
                            <span class="px-1.5 py-0.5 bg-slate-100 text-slate-600 rounded font-bold text-[10px]"><?= $user['role'] ?? 'Pengurus'; ?></span>
                            <span class="text-slate-200">•</span>
                            <span>Tenant ID: <?= $_SESSION['id_tenant_visual'] ?? 'N/A'; ?></span>
                        </p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="text-xs font-bold text-slate-700 block mb-1.5">Nama Lengkap Anda *</label>
                        <div class="relative flex items-center">
                            <i data-lucide="user" class="w-4 h-4 text-slate-400 absolute left-3"></i>
                            <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($user['nama'] ?? ''); ?>" required
                                class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-[#E2E8F0] font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs font-bold text-slate-700 block mb-1.5">Username Login (Terkunci)</label>
                            <div class="relative flex items-center">
                                <i data-lucide="at-sign" class="w-4 h-4 text-slate-400 absolute left-3"></i>
                                <input type="text" value="<?= htmlspecialchars($user['username'] ?? ''); ?>" disabled
                                    class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-100 bg-slate-50 font-mono text-slate-400 cursor-not-allowed text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-700 block mb-1.5">Alamat Email Personal *</label>
                            <div class="relative flex items-center">
                                <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3"></i>
                                <input type="email" name="email_user" value="<?= htmlspecialchars($user['email'] ?? ''); ?>" required
                                    class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-[#E2E8F0] text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-xs">
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-50">
                        <label class="text-xs font-bold text-slate-700 block mb-1.5">Ganti Password Baru (Kosongkan jika tidak ingin diganti)</label>
                        <div class="relative flex items-center">
                            <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3"></i>
                            <input type="password" name="password_baru" placeholder="Masukkan kata sandi baru minimal 6 karakter..." minlength="6"
                                class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-xs">
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end">
                    <button type="submit" name="btn_simpan_akun" class="bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold py-2.5 px-5 rounded-xl shadow-md flex items-center gap-1.5 transition-all">
                        <i data-lucide="check" class="w-4 h-4"></i> Simpan Perubahan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        if(typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

<?php include '../templates/footer.php'; ?>