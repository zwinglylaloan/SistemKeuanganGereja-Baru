<?php
// ====================================================================
// sikeugereja — MODUL MANAJEMEN PENGGUNA INTERNAL (USER MANAGEMENT)
// Pendekatan: Prosedural Murni | 100% Sinkron Struktur Mockup (Gambar 1, 2, 3, 4)
// Hak Akses: Eksklusif Hanya Admin Utama (Admin Internal Otomatis Diblokir)
// REVISI: Penambahan Otomatisasi Email Notifikasi Kredensial Pengguna Baru
// ====================================================================
session_start();
require_once '../config/koneksi.php';

// 1. Gerbang Proteksi Keamanan Otentikasi & Otorisasi Global (Aturan SKPL)
if (!isset($_SESSION['auth_sikeugereja']) || $_SESSION['auth_sikeugereja'] !== true) {
    header("Location: ../auth/login.php?pesan=belum_login");
    exit;
}

if ($_SESSION['role'] !== 'Admin Utama') {
    echo "<script>alert('Akses Ditolak! Hanya Admin Utama yang berhak mengelola pengguna internal.'); window.location.href='dashboard_admin.php';</script>";
    exit;
}

$id_gereja_aktif = $_SESSION['id_gereja'];
$id_user_aktif   = $_SESSION['id_user'];
$page_title      = "Pengguna Internal";
$active_menu     = "pengguna";

// ========================================================
// 2. BACKEND ENGINE CONTROL (PROSEDURAL CRUD MULTI-TENANT)
// ========================================================

// Handler A: Tambah Pengguna Internal Baru + AUTO SEND EMAIL NOTIFICATION (Gambar 2)
if (isset($_GET['action']) && $_GET['action'] == 'insert' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama        = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $username    = mysqli_real_escape_string($koneksi, strtolower(trim($_POST['username'])));
    $email       = mysqli_real_escape_string($koneksi, trim($_POST['email']));
    $password_in = $_POST['password'];
    $role        = mysqli_real_escape_string($koneksi, $_POST['role']);
    
    // Cek duplikasi username secara multi-tenant
    $cek_username = mysqli_query($koneksi, "SELECT id_user FROM users WHERE username = '$username'");
    if (mysqli_num_rows($cek_username) > 0) {
        header("Location: pengguna.php?status=error&msg=username_kembar");
        exit;
    }
    
    $password_secure = password_hash($password_in, PASSWORD_BCRYPT);
    
    $query_add = "INSERT INTO users (nama, username, email, password, role, status_akun, id_gereja, created_at) 
                  VALUES ('$nama', '$username', '$email', '$password_secure', '$role', 'Aktif', '$id_gereja_aktif', NOW())";
    
    if (mysqli_query($koneksi, $query_add)) {
        // -----------------------------------------------------------------
        // 🔥 INTEGRASI UTAMA EMAIL: Mengirim Kredensial ke Email Pengguna Baru
        // -----------------------------------------------------------------
        require_once '../config/mail_helper.php';
        
        $subjek_user = "Akun Pengurus Baru SiKeuGereja Telah Aktif";
        $pesan_user = "
            <div style='font-family: sans-serif; padding: 25px; color: #333; background-color: #F8FAFC; border-radius: 12px; max-width: 500px; margin: 0 auto; border: 1px solid #E2E8F0;'>
                <h3 style='color: #2563EB; font-weight: 800; margin-top: 0;'>Halo, {$nama}</h3>
                <p style='font-size: 13px; color: #64748B;'>Anda telah didaftarkan oleh Administrator Utama sebagai pengurus jemaat dengan peran <strong>{$role}</strong> pada platform SiKeuGereja.</p>
                <p style='font-size: 13px; color: #64748B;'>Berikut adalah draf kredensial identitas akun Anda untuk masuk ke sistem:</p>
                
                <div style='background: #FFFBEB; border: 1px solid #FDE68A; padding: 15px; border-radius: 10px; margin: 15px 0;'>
                    <table style='font-size: 13px; color: #1E293B; width: 100%; border-collapse: collapse;'>
                        <tr><td style='padding: 4px 0; width: 40%; font-weight: bold; color: #475569;'>Tenant ID</td><td style='padding: 4px 0;'>: <strong style='font-family: monospace; color: #2563EB;'> " . $_SESSION['id_tenant_visual'] . "</strong></td></tr>
                        <tr><td style='padding: 4px 0; font-weight: bold; color: #475569;'>Username Login</td><td style='padding: 4px 0;'>: <strong style='font-family: monospace;'>@{$username}</strong></td></tr>
                        <tr><td style='padding: 4px 0; font-weight: bold; color: #475569;'>Password Sementara</td><td style='padding: 4px 0;'>: <span style='background: #FEF3C7; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-weight: bold; color: #B45309;'>{$password_in}</span></td></tr>
                    </table>
                </div>
                
                <p style='font-size: 11px; color: #EF4444; font-weight: 600; line-height: 1.5;'>
                    * Penting: Demi menjaga privasi buku jurnal kas gereja, harap segera memperbarui password sementara di atas melalui menu 'Profil Saya' setelah Anda berhasil melakukan login.
                </p>
                <hr style='border: none; border-top: 1px solid #E2E8F0; margin: 15px 0;'>
                <p style='font-size: 11px; color: #94A3B8; text-align: center; margin-bottom: 0;'>Email ini dikirim otomatis oleh Sistem Otentikasi Keuangan Jemaat.</p>
            </div>
        ";

        // Eksekusi kirim surat notifikasi akun baru ke alamat email target jemaat
        kirimEmailSistemProsedural($email, $nama, $subjek_user, $pesan_user);

        // Record log aktivitas audit trail (KnF16)
        $log_text = "Menambahkan pengguna internal baru: " . $nama . " (" . $role . ") dan mengirim rincian akun ke email.";
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log_text', NOW(), '$id_gereja_aktif')");
        
        header("Location: pengguna.php?status=success&msg=ditambahkan");
        exit;
    }
}

// Handler B: Edit Ubah Data Pengguna Internal (Gambar 3)
if (isset($_GET['action']) && $_GET['action'] == 'update' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_user_edit = (int)$_POST['id_user'];
    $nama         = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $username     = mysqli_real_escape_string($koneksi, strtolower(trim($_POST['username'])));
    $email        = mysqli_real_escape_string($koneksi, trim($_POST['email']));
    $role         = mysqli_real_escape_string($koneksi, $_POST['role']);
    
    if (!empty($_POST['password'])) {
        $pass_new = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $query_upd = "UPDATE users SET nama='$nama', username='$username', email='$email', password='$pass_new', role='$role' WHERE id_user=$id_user_edit AND id_gereja='$id_gereja_aktif'";
    } else {
        $query_upd = "UPDATE users SET nama='$nama', username='$username', email='$email', role='$role' WHERE id_user=$id_user_edit AND id_gereja='$id_gereja_aktif'";
    }
    
    if (mysqli_query($koneksi, $query_upd)) {
        $log_text = "Memperbarui profil data kredensial pengguna internal: " . $nama;
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log_text', NOW(), '$id_gereja_aktif')");
        header("Location: pengguna.php?status=success&msg=diperbarui");
        exit;
    }
}

// Handler F: AJAX Toggle Nonaktifkan / Aktifkan Akun Pengguna (Gambar 4)
if (isset($_GET['action']) && $_GET['action'] == 'toggle_status' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_user_toggle = (int)$_POST['id_user'];
    
    $res_user = mysqli_query($koneksi, "SELECT nama, status_akun FROM users WHERE id_user = $id_user_toggle AND id_gereja = '$id_gereja_aktif'");
    if (mysqli_num_rows($res_user) > 0) {
        $u_data = mysqli_fetch_assoc($res_user);
        $status_baru = ($u_data['status_akun'] == 'Aktif') ? 'Nonaktif' : 'Aktif';
        
        mysqli_query($koneksi, "UPDATE users SET status_akun = '$status_baru' WHERE id_user = $id_user_toggle");
        
        $log_text = "Mengubah status akun " . $u_data['nama'] . " menjadi " . $status_baru;
        mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ($id_user_aktif, '$log_text', NOW(), '$id_gereja_aktif')");
        
        echo json_encode(['status' => 'success', 'status_baru' => $status_baru]);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit;
}

// Handler C: AJAX Fetch Data Tunggal untuk Pengisian Form Edit
if (isset($_GET['action']) && $_GET['action'] == 'get_user_data' && isset($_GET['id'])) {
    $id_ajax = (int)$_GET['id'];
    $query_ajax = mysqli_query($koneksi, "SELECT id_user, nama, username, email, role, status_akun FROM users WHERE id_user=$id_ajax AND id_gereja='$id_gereja_aktif'");
    echo json_encode(mysqli_fetch_assoc($query_ajax));
    exit;
}

// 3. AGREGASI HITUNG STATISTIK KARTU ATAS (Gambar 1)
$total_staff = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_user) as total FROM users WHERE id_gereja='$id_gereja_aktif'"))['total'] ?? 0;
$staff_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_user) as total FROM users WHERE status_akun='Aktif' AND id_gereja='$id_gereja_aktif'"))['total'] ?? 0;
$staff_non   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(id_user) as total FROM users WHERE status_akun='Nonaktif' AND id_gereja='$id_gereja_aktif'"))['total'] ?? 0;

include '../templates/header.php';
include '../templates/sidebar_admin.php';
?>

<div class="space-y-6">

    <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-xs font-semibold flex items-center gap-2 animate-in fade-in duration-150">
            <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
            <span>Data otentikasi akun pengguna internal berhasil <?= htmlspecialchars($_GET['msg']); ?>!</span>
        </div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] == 'error' && $_GET['msg'] == 'username_kembar'): ?>
        <div class="p-3 bg-rose-50 border border-rose-200 text-rose-600 rounded-xl text-xs font-semibold flex items-center gap-2 animate-in fade-in duration-150">
            <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
            <span>Gagal: Username sudah terdaftar di sistem. Silakan pilih username unik!</span>
        </div>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pengguna Internal</h1>
            <p class="text-xs text-slate-400 mt-0.5">Kelola akun administrator dan pengguna internal gereja</p>
        </div>
        <button onclick="bukaModalTambahUser()" class="bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold py-2.5 px-4 rounded-xl shadow-md flex items-center gap-1.5 transition-all">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Pengguna
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-1">
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Total Pengguna</p>
            <h3 class="text-2xl font-black text-blue-600 tracking-tight"><?= $total_staff; ?></h3>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-1">
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Akun Aktif</p>
            <h3 class="text-2xl font-black text-emerald-600 tracking-tight"><?= $staff_aktif; ?></h3>
        </div>
        <div class="bg-white border border-[#E2E8F0] p-5 rounded-2xl shadow-sm space-y-1">
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Akun Nonaktif</p>
            <h3 class="text-2xl font-black text-rose-500 tracking-tight"><?= $staff_non; ?></h3>
        </div>
    </div>

    <div class="bg-white border border-[#E2E8F0] rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs whitespace-nowrap">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[#64748B] font-bold uppercase tracking-wider text-[10px]">
                        <th class="p-4">PENGGUNA</th>
                        <th class="p-4">USERNAME</th>
                        <th class="p-4">PERAN</th>
                        <th class="p-4">STATUS</th>
                        <th class="p-4">LOGIN TERAKHIR</th>
                        <th class="p-4 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600 font-medium">
                    <?php
                    $query_user = "SELECT * FROM users WHERE id_gereja = '$id_gereja_aktif' ORDER BY id_user ASC";
                    $res_user = mysqli_query($koneksi, $query_user);

                    if (mysqli_num_rows($res_user) > 0) {
                        while ($row = mysqli_fetch_assoc($res_user)) {
                            $is_active = ($row['status_akun'] == 'Aktif');
                            $is_utama = ($row['role'] == 'Admin Utama');
                            ?>
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="p-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs uppercase">
                                            <?= substr($row['nama'], 0, 2); ?>
                                        </div>
                                        <div>
                                            <div class="font-extrabold text-slate-800 text-sm"><?= htmlspecialchars($row['nama']); ?></div>
                                            <div class="text-[10px] text-slate-400 font-medium mt-0.5"><?= htmlspecialchars($row['email'] ?? 'tidak_ada@gmail.com'); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 font-mono text-slate-500 font-medium"><?= htmlspecialchars($row['username']); ?></td>
                                <td class="p-4">
                                    <span class="px-2.5 py-1 rounded-full font-bold text-[10px] <?= $is_utama ? 'bg-blue-50 text-blue-600 border border-blue-100' : 'bg-purple-50 text-purple-600 border border-purple-100'; ?>">
                                        <?= $row['role']; ?>
                                    </span>
                                </td>
                                <td class="p-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400'; ?>">
                                        <?= $row['status_akun']; ?>
                                    </span>
                                </td>
                                <td class="p-4 text-slate-400 font-normal">
                                    <div class="flex items-center gap-1.5">
                                        <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-300"></i>
                                        <span><?= !empty($row['last_login']) ? date('d M Y, H:i', strtotime($row['last_login'])) : 'Belum pernah'; ?></span>
                                    </div>
                                </td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2.5 text-slate-400">
                                        <button onclick="bukaModalEditUser(<?= $row['id_user']; ?>)" class="text-blue-500 hover:text-blue-700 transition-colors">
                                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                                        </button>
                                        
                                        <?php if ($row['id_user'] != $id_user_aktif): ?>
                                            <button onclick="pemicuToggleStatusModal(<?= $row['id_user']; ?>, '<?= htmlspecialchars($row['nama']); ?>', '<?= $row['status_akun']; ?>')" class="transition-all focus:outline-none">
                                                <i data-lucide="<?= $is_active ? 'toggle-right' : 'toggle-left'; ?>" class="w-5 h-5 <?= $is_active ? 'text-emerald-500' : 'text-slate-300'; ?>"></i>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-[10px] text-slate-400 italic font-normal">Sesi Aktif</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        }
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="modalTambahUser" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-6 relative animate-in fade-in zoom-in-95 duration-150">
        <button type="button" onclick="tutupModalTambahUser()" class="absolute right-4 top-4 text-slate-400 p-1.5 hover:bg-slate-100 bg-slate-50 rounded-full transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        <h3 class="text-base font-bold text-slate-900 border-b pb-3 tracking-tight">Tambah Pengguna Baru</h3>
        
        <form action="pengguna.php?action=insert" method="POST" class="space-y-4 pt-4 text-xs">
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Nama Lengkap *</label>
                <input type="text" name="nama" placeholder="Nama lengkap" required
                    class="w-full p-2.5 rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-800 font-medium text-xs">
            </div>
            
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1.5">Username *</label>
                    <input type="text" name="username" placeholder="username" required
                        class="w-full p-2.5 rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-800 text-xs">
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1.5">Peran *</label>
                    <select name="role" required class="w-full p-2.5 rounded-xl border border-[#E2E8F0] bg-white text-slate-700 font-bold focus:outline-none text-xs">
                        <option value="Admin Internal">Admin Internal</option>
                        <option value="Admin Utama">Admin Utama</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Email *</label>
                <input type="email" name="email" placeholder="email@gereja.id" required
                    class="w-full p-2.5 rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-700 text-xs">
            </div>

            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Password Sementara *</label>
                <div class="relative">
                    <input type="password" name="password" id="inputPassAdd" placeholder="Buat password sementara" required minlength="6"
                        class="w-full p-2.5 pr-10 rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-xs">
                    <button type="button" onclick="toggleMaskPasswordDinamis('inputPassAdd', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 p-1">
                        <i data-lucide="eye" class="w-4 h-4"></i>
                    </button>
                </div>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Password akan dikirim ke email pengguna</p>
            </div>
            
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="tutupModalTambahUser()" class="flex-1 py-2.5 border border-slate-200 rounded-xl font-bold text-slate-500 hover:bg-slate-50 text-xs">Batal</button>
                <button type="submit" class="flex-1 py-2.5 bg-[#2563EB] hover:bg-blue-700 text-white font-bold rounded-xl shadow-md flex items-center justify-center gap-1.5 text-xs"><i data-lucide="check" class="w-4 h-4"></i> Tambah Pengguna</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEditUser" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-6 relative animate-in fade-in zoom-in-95 duration-150">
        <button type="button" onclick="tutupModalEditUser()" class="absolute right-4 top-4 text-slate-400 p-1.5 hover:bg-slate-100 bg-slate-50 rounded-full transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        <h3 class="text-base font-bold text-slate-900 border-b pb-3 tracking-tight">Edit Pengguna</h3>
        
        <form action="pengguna.php?action=update" method="POST" class="space-y-4 pt-4 text-xs">
            <input type="hidden" name="id_user" id="formEditIdUser">
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Nama Lengkap *</label>
                <input type="text" name="nama" id="formEditNama" required
                    class="w-full p-2.5 rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-800 font-bold text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1.5">Username *</label>
                    <input type="text" name="username" id="formEditUsername" required
                        class="w-full p-2.5 rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-800 text-xs">
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1.5">Peran *</label>
                    <select name="role" id="formEditRole" required class="w-full p-2.5 rounded-xl border border-[#E2E8F0] bg-white text-slate-700 font-bold focus:outline-none text-xs">
                        <option value="Admin Internal">Admin Internal</option>
                        <option value="Admin Utama">Admin Utama</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1.5">Email *</label>
                <input type="email" name="email" id="formEditEmail" required
                    class="w-full p-2.5 rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/10 text-slate-700 text-xs">
            </div>
            
            <div class="flex gap-3 pt-4 border-t border-slate-100">
                <button type="button" onclick="tutupModalEditUser()" class="flex-1 py-2.5 border border-slate-200 rounded-xl font-bold text-slate-500 hover:bg-slate-50 text-xs">Batal</button>
                <button type="submit" class="flex-1 py-2.5 bg-[#2563EB] hover:bg-blue-700 text-white font-bold rounded-xl shadow-md flex items-center justify-center gap-1.5 text-xs"><i data-lucide="check" class="w-4 h-4"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<div id="modalToggleStatus" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center px-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl p-6 text-center space-y-4 relative animate-in fade-in zoom-in-95 duration-150">
        <button type="button" onclick="tutupModalToggleStatus()" class="absolute right-4 top-4 text-slate-400 p-1.5 hover:bg-slate-100 bg-slate-50 rounded-full transition-all"><i data-lucide="x" class="w-4 h-4"></i></button>
        
        <div class="w-12 h-12 rounded-full bg-rose-50 border border-rose-100 text-rose-500 flex items-center justify-center mx-auto">
            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
        </div>
        
        <div>
            <h3 id="labelToggleTitle" class="text-base font-bold text-slate-900 tracking-tight">Nonaktifkan Akun</h3>
            <p class="text-[10px] text-slate-400 mt-0.5 font-medium">Sesi login pengguna akan segera diputus</p>
        </div>
        
        <p id="labelToggleBodyText" class="text-xs text-slate-500 leading-relaxed px-2">
            Apakah Anda yakin ingin menonaktifkan akun <span id="txtTargetNamaToggle" class="font-bold text-slate-800"></span>? Pengguna tidak akan dapat login ke sistem.
        </p>
        
        <div class="flex gap-3 pt-2">
            <button type="button" onclick="tutupModalToggleStatus()" class="flex-1 py-2.5 border border-slate-200 rounded-xl font-bold text-slate-500 hover:bg-slate-50 text-xs">Batal</button>
            <button type="button" id="btnConfirmToggleExecute" class="flex-1 py-2.5 bg-rose-500 hover:bg-rose-600 text-white font-bold rounded-xl shadow-md text-xs">Nonaktifkan</button>
        </div>
    </div>
</div>

<script>
    let targetUserIdToggle = 0;

    function bukaModalTambahUser() { 
        document.getElementById("modalTambahUser").classList.remove("hidden"); 
    }
    
    function tutupModalTambahUser() { 
        document.getElementById("modalTambahUser").classList.add("hidden"); 
        document.getElementById("inputPassAdd").value = "";
    }
    
    function tutupModalEditUser() { 
        document.getElementById("modalEditUser").classList.add("hidden"); 
    }
    
    function tutupModalToggleStatus() { 
        document.getElementById("modalToggleStatus").classList.add("hidden"); 
    }

    function bukaModalEditUser(id) {
        fetch('pengguna.php?action=get_user_data&id=' + id)
            .then(res => res.json())
            .then(data => {
                document.getElementById("formEditIdUser").value   = data.id_user;
                document.getElementById("formEditNama").value     = data.nama;
                document.getElementById("formEditUsername").value = data.username;
                document.getElementById("formEditEmail").value    = data.email;
                document.getElementById("formEditRole").value     = data.role;
                
                document.getElementById("modalEditUser").classList.remove("hidden");
            });
    }

    function pemicuToggleStatusModal(id, nama, statusSekarang) {
        targetUserIdToggle = id; 
        document.getElementById("txtTargetNamaToggle").innerText = nama;
        
        const titleLabel = document.getElementById("labelToggleTitle");
        const bodyLabel  = document.getElementById("labelToggleBodyText");
        const btnExecute = document.getElementById("btnConfirmToggleExecute");

        if (statusSekarang === 'Aktif') {
            titleLabel.innerText = "Nonaktifkan Akun";
            bodyLabel.innerHTML  = `Apakah Anda yakin ingin menonaktifkan akun <span class="font-bold text-slate-800">${nama}</span>? Pengguna tidak akan dapat login ke sistem.`;
            btnExecute.innerText = "Nonaktifkan";
            btnExecute.className = "flex-1 py-2.5 bg-rose-500 hover:bg-rose-600 text-white font-bold rounded-xl shadow-md text-xs transition-colors";
        } else {
            titleLabel.innerText = "Aktifkan Akun Kembali";
            bodyLabel.innerHTML  = `Apakah Anda yakin ingin mengaktifkan kembali akses akun <span class="font-bold text-slate-800">${nama}</span>? Pengguna akan dapat mengedit kas jemaat lagi.`;
            btnExecute.innerText = "Aktifkan Akun";
            btnExecute.className = "flex-1 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white font-bold rounded-xl shadow-md text-xs transition-colors";
        }

        document.getElementById("modalToggleStatus").classList.remove("hidden");
        if(typeof lucide !== 'undefined') { lucide.createIcons(); }
    }

    document.getElementById("btnConfirmToggleExecute").onclick = function() {
        const formData = new FormData();
        formData.append('id_user', targetUserIdToggle);

        fetch('pengguna.php?action=toggle_status', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(json => {
                if (json.status === 'success') {
                    window.location.href = "pengguna.php?status=success&msg=diubah_status_akses";
                } else {
                    alert("Gagal mengubah status akun. Periksa koneksi database!");
                }
            })
            .catch(err => {
                console.error("Error:", err);
                alert("Terjadi kesalahan sistem internal!");
            });
    };

    function toggleMaskPasswordDinamis(fieldId, elementTombol) {
        const pField = document.getElementById(fieldId);
        if (pField.type === "password") {
            pField.type = "text";
            elementTombol.innerHTML = '<i data-lucide="eye-off" class="w-4 h-4"></i>';
        } else {
            pField.type = "password";
            elementTombol.innerHTML = '<i data-lucide="eye" class="w-4 h-4"></i>';
        }
        if(typeof lucide !== 'undefined') { lucide.createIcons(); }
    }

    document.addEventListener("DOMContentLoaded", function() {
        if(typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

<?php include '../templates/footer.php'; ?>