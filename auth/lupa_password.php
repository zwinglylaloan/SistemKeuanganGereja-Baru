<?php
// ====================================================================
// sikeugereja — MODUL LUPA PASSWORD DENGAN SMTP GMAIL REAL-TIME
// Pendekatan: Prosedural Murni | Sesuai Spesifikasi SKPL Kelompok 7
// ====================================================================
session_start();
require_once '../config/koneksi.php';

$pesan_error    = "";
$email_terinput = "";
$sukses_kirim   = false;

// 1. BACKEND CONTROLLER: Memproses form saat dikirim via POST Method
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_kirim_reset'])) {
    $email_input = mysqli_real_escape_string($koneksi, trim($_POST['email_admin']));
    $email_terinput = $email_input;

    // A. QUERY: Periksa apakah alamat email terdaftar di database
    $query = mysqli_query($koneksi, "SELECT * FROM users WHERE email = '$email_input'");
    
    if ($query && mysqli_num_rows($query) === 1) {
        $user_data = mysqli_fetch_assoc($query);
        $nama_penerima = $user_data['nama'];

        // B. TOKEN GENERATOR: Membuat token acak unik untuk link verifikasi keamanan
        $token_acak = bin2hex(random_bytes(16));
        
        $id_user_target = $user_data['id_user'];

        // Bersihkan data draf token lama milik user ini (jika ada) agar database rapi
        mysqli_query($koneksi, "DELETE FROM reset_password WHERE id_user = '$id_user_target'");
        
        // Simpan token baru ke tabel reset_password
        mysqli_query($koneksi, "INSERT INTO reset_password (id_user, token, created_at, expired_at) VALUES ('$id_user_target', '$token_acak', NOW(), DATE_ADD(NOW(), INTERVAL 30 MINUTE))");

        // C. SMTP MAIL ENGINE: Mengatur struktur link dan memanggil mail_helper.php
        require_once '../config/mail_helper.php';
        
        $link_reset = "http://localhost/SistemKeuanganGereja/auth/reset_password.php?token=" . $token_acak . "&email=" . urlencode($email_input);
        
        $subjek = "Permintaan Pembaruan Kata Sandi — SiKeuGereja";
        $konten_html = "
            <div style='font-family: sans-serif; padding: 25px; color: #333; background-color: #F8FAFC; border-radius: 12px; max-width: 500px; margin: 0 auto; border: 1px solid #E2E8F0;'>
                <h2 style='color: #2563EB; font-weight: 800; margin-top: 0;'>Atur Ulang Password Anda</h2>
                <p style='font-size: 13px; color: #64748B;'>Halo <strong>{$nama_penerima}</strong>,</p>
                <p style='font-size: 13px; color: #64748B; line-height: 1.6;'>Kami menerima permintaan untuk melakukan reset kata sandi pada akun SiKeuGereja Anda. Silakan klik tombol di bawah ini untuk memperbarui password:</p>
                
                <div style='text-align: center; margin: 25px 0;'>
                    <a href='{$link_reset}' style='background-color: #2563EB; color: white; padding: 12px 24px; font-size: 13px; font-weight: bold; text-decoration: none; border-radius: 10px; display: inline-block;'>Reset Password Sekarang</a>
                </div>
                
                <p style='font-size: 11px; color: #94A3B8; border-top: 1px solid #E2E8F0; padding-top: 15px; margin-bottom: 0;'>Tautan ini berlaku selama 30 minutes. Jika Anda tidak meminta tindakan ini, silakan abaikan email ini dengan aman.</p>
            </div>
        ";

        // Eksekusi pengiriman email nyata menggunakan fungsi helper kita
        $eksekusi_email = kirimEmailSistemProsedural($email_input, $nama_penerima, $subjek, $konten_html);

        if ($eksekusi_email) {
            $sukses_kirim = true;
            
            // Catat log audit trail aktivitas sistem (KnF16)
            $id_grj = $user_data['id_gereja'];
            $log_text = "Pengguna " . $nama_penerima . " berhasil meminta tautan pemulihan kata sandi via email.";
            mysqli_query($koneksi, "INSERT INTO activity_logs (id_user, aktivitas, waktu, id_gereja) VALUES ('$id_user_target', '$log_text', NOW(), '$id_grj')");
        } else {
            $pesan_error = "Server SMTP sedang sibuk. Gagal mengirimkan surat notifikasi!";
        }
    } else {
        $pesan_error = "Alamat email tersebut tidak terdaftar di dalam sistem kami!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - SiKeuGereja</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#F8FAFC] min-h-screen flex items-center justify-center p-4">

    <div id="boxInputEmail" class="<?= $sukses_kirim ? 'hidden' : ''; ?> w-full max-w-md bg-white border border-[#E2E8F0] rounded-2xl p-6 sm:p-8 shadow-sm text-center space-y-5">
        
        <div class="flex items-center justify-center gap-2.5">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center bg-[#2563EB]">
                <i data-lucide="building-2" class="w-4 h-4 text-white"></i>
            </div>
            <span class="font-bold text-sm text-[#0F172A]">SiKeuGereja</span>
        </div>

        <div class="space-y-1.5">
            <h2 class="text-xl font-extrabold text-[#0F172A] tracking-tight">Lupa Password</h2>
            <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed px-4">
                Masukkan email akun administrator Anda. Kami akan mengirim tautan untuk mereset password.
            </p>
        </div>

        <form action="lupa_password.php" method="POST" id="formLupaPasswordUtama" autocomplete="off" class="space-y-4">
            <input type="hidden" name="btn_kirim_reset" value="1">
            
            <div class="text-left">
                <label for="emailAdmin" class="text-xs font-semibold mb-1.5 block text-[#374151]">Email Administrator</label>
                <input id="emailAdmin" name="email_admin" type="email" value="<?= htmlspecialchars($email_terinput); ?>" placeholder="email@gereja.id"
                    class="w-full px-3 py-2.5 text-xs rounded-xl border border-[#E2E8F0] focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-slate-800">
                
                <p id="errorEmail" class="<?= empty($pesan_error) ? 'hidden' : ''; ?> text-[11px] mt-1 text-[#EF4444] font-medium">
                    <?= $pesan_error; ?>
                </p>
            </div>

            <div class="space-y-3 pt-2">
                <button type="button" onclick="eksekusiKirimResetProsedural()"
                    class="w-full bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-bold py-3 px-4 rounded-xl transition-all shadow-sm">
                    Kirim Tautan Reset
                </button>
                <a href="login.php" class="text-xs font-semibold text-[#64748B] hover:text-[#0F172A] flex items-center justify-center gap-1 transition-colors">
                    ← Kembali ke halaman login
                </a>
            </div>
        </form>
    </div>

    <div id="boxEmailTerkirim" class="<?= $sukses_kirim ? '' : 'hidden'; ?> w-full max-w-md bg-white border border-[#E2E8F0] rounded-2xl p-6 sm:p-8 shadow-sm text-center space-y-6">
        
        <div class="flex items-center justify-center gap-2.5">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center bg-[#2563EB]">
                <i data-lucide="building-2" class="w-4 h-4 text-white"></i>
            </div>
            <span class="font-bold text-sm text-[#0F172A]">SiKeuGereja</span>
        </div>

        <div class="w-14 h-14 bg-emerald-50 border border-emerald-100 rounded-full flex items-center justify-center mx-auto text-emerald-500">
            <i data-lucide="mail" class="w-6 h-6"></i>
        </div>

        <div class="space-y-2">
            <h2 class="text-xl font-extrabold text-[#0F172A] tracking-tight">Email Terkirim</h2>
            <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed px-4">
                Instruksi reset password telah dikirim ke <span id="textTargetEmail" class="font-bold text-[#0F172A]"><?= htmlspecialchars($email_terinput); ?></span>. Periksa kotak masuk email Anda.
            </p>
        </div>

        <a href="login.php" class="w-full inline-flex items-center justify-center bg-[#2563EB] hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-xl text-xs transition-all shadow-sm">
            Kembali ke Login
        </a>
    </div>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
    /* global lucide */
    
    function eksekusiKirimResetProsedural() {
        const emailVal = document.getElementById("emailAdmin").value.trim();
        const errContainer = document.getElementById("errorEmail");
        
        errContainer.classList.add("hidden");
        
        // Cek format standard penulisan email
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (emailVal === "") {
            errContainer.innerText = "Alamat email wajib diisi! Tidak boleh kosong.";
            errContainer.classList.remove("hidden");
            return;
        } else if (!emailPattern.test(emailVal)) {
            errContainer.innerText = "Format penulisan email salah! Periksa kembali.";
            errContainer.classList.remove("hidden");
            return;
        }
        
        // JIKA LAYAK VALID: Kirimkan data form secara resmi menuju server PHP di atas
        document.getElementById("formLupaPasswordUtama").submit();
    }

    document.addEventListener("DOMContentLoaded", function() { 
        lucide.createIcons(); 
    });
</script>
</body>
</html>