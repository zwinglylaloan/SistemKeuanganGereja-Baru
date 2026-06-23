<?php
// ====================================================================
// sikeugereja — HELPER SYSTEM PENGIRIMAN EMAIL REAL-TIME VIA SMTP GMAIL
// Pendekatan: Prosedural Murni | 100% Menggunakan Jalur Absolute Path
// ====================================================================

// Mengunci jalur pemanggilan berkas secara mutlak berdasarkan folder config saat ini
require_once __DIR__ . '/../libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../libs/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Fungsi Pembantu Kirim Email Menggunakan SMTP Gmail Akun Jemaat
 * * @param string $email_tujuan  Alamat email penerima surat
 * @param string $nama_penerima Nama lengkap penerima surat
 * @param string $subjek        Judul / Perihal email
 * @param string $konten_html   Isi pesan formal dalam format HTML
 * @return bool                  Menghasilkan nilai true jika sukses terkirim
 */
function kirimEmailSistemProsedural($email_tujuan, $nama_penerima, $subjek, $konten_html) {
    $mail = new PHPMailer(true);

    try {
        // 1. KONFIGURASI GERBANG KONEKSI SMTP SERVER
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';                     // Server SMTP Gmail Resmi
        $mail->SMTPAuth   = true;                                 // Mengaktifkan otentikasi SMTP
        $mail->Username   = 'zwinglylaloan1@gmail.com';           // TULIS EMAIL GMAIL KELOMPOK/GEREJA KAMU DI SINI
        $mail->Password   = 'ifcpxncgowtcskcd';               // MASUKKAN 16 DIGIT APP PASSWORD KAMU DI SINI
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;       // Protokol enkripsi jalur TLS aman
        $mail->Port       = 587;                                  // Port default TLS Google

        // 2. SETTING IDENTITAS DATA PENGIRIM & PENERIMA
        $mail->setFrom('zwinglylaloan1@gmail.com', 'Sistem Keuangan Gereja');
        $mail->addAddress($email_tujuan, $nama_penerima);

        // 3. SETTING FORMAT KONTEN PESAN SURAT HTML
        $mail->isHTML(true);                                      // Mengizinkan render tag HTML
        $mail->Subject = $subjek;
        $mail->Body    = $konten_html;

        // Eksekusi trigger semburan email ke internet
        $mail->send();
        return true;

    } catch (Exception $e) {
        // Mencatat pesan kesalahan ke log internal XAMPP jika terjadi kegagalan jaringan
        error_log("Sistem Mailer Eror: {$mail->ErrorInfo}");
        return false;
    }
}
?>