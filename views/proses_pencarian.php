<?php
session_start();
// Keluar dari folder views (..), lalu masuk ke config/koneksi.php
include '../config/koneksi.php';

// Pastikan user sudah login dan session id_gereja tersedia
if (!isset($_SESSION['id_gereja'])) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit;
}

$id_gereja_aktif = $_SESSION['id_gereja'];
$q = isset($_GET['q']) ? mysqli_real_escape_string($koneksi, $_GET['q']) : '';

$hasil = [];

if ($q !== '') {
    
    // 1. PENCARIAN PADA TABEL TRANSAKSI (transactions)
    // Mencari berdasarkan kolom 'keterangan'
    $query_tx = mysqli_query($koneksi, "
        SELECT id_transaksi, jenis, jumlah, keterangan, tanggal 
        FROM transactions 
        WHERE id_gereja = '$id_gereja_aktif' 
          AND keterangan LIKE '%$q%' 
        ORDER BY tanggal DESC 
        LIMIT 5
    ");
    
    while ($row = mysqli_fetch_assoc($query_tx)) {
        // Tentukan warna badge ikon berdasarkan jenis transaksi (Pemasukan / Pengeluaran)
        $kelasTipe = ($row['jenis'] == 'Pemasukan') ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600';
        
        $hasil[] = [
            'url'       => 'transaksi.php?id=' . $row['id_transaksi'],
            'judul'     => $row['keterangan'],
            'info'      => $row['jenis'] . ' • Rp ' . number_format($row['jumlah'], 0, ',', '.') . ' (' . date('d M Y', strtotime($row['tanggal'])) . ')',
            'ikon'      => 'arrow-left-right',
            'kelasTipe' => $kelasTipe
        ];
    }

    // 2. PENCARIAN PADA TABEL LAPORAN (reports)
    // Mencari berdasarkan kolom 'periode' atau 'jenis_laporan'
    $query_rep = mysqli_query($koneksi, "
        SELECT id_laporan, periode, jenis_laporan, saldo_akhir 
        FROM reports 
        WHERE id_gereja = '$id_gereja_aktif' 
          AND (periode LIKE '%$q%' OR jenis_laporan LIKE '%$q%') 
        ORDER BY created_at DESC 
        LIMIT 3
    ");
    
    while ($row = mysqli_fetch_assoc($query_rep)) {
        $hasil[] = [
            'url'       => 'laporan.php',
            'judul'     => 'Laporan ' . $row['jenis_laporan'] . ' - ' . $row['periode'],
            'info'      => 'Saldo Akhir: Rp ' . number_format($row['saldo_akhir'], 0, ',', '.'),
            'ikon'      => 'file-text',
            'kelasTipe' => 'bg-purple-50 text-purple-600'
        ];
    }

    // 3. PENCARIAN PADA TABEL KATEGORI (categories)
    // Mencari berdasarkan kolom 'nama_kategori' atau 'deskripsi'
    $query_cat = mysqli_query($koneksi, "
        SELECT id_kategori, nama_kategori, warna_kategori, deskripsi 
        FROM categories 
        WHERE id_gereja = '$id_gereja_aktif' 
          AND (nama_kategori LIKE '%$q%' OR deskripsi LIKE '%$q%') 
        LIMIT 3
    ");
    
    while ($row = mysqli_fetch_assoc($query_cat)) {
        // Gunakan warna_kategori dari database sebagai bayangan kelas Tailwind (default fallback amber)
        $warna_db = !empty($row['warna_kategori']) ? $row['warna_kategori'] : 'blue-500';
        
        $hasil[] = [
            'url'       => 'kategori.php',
            'judul'     => $row['nama_kategori'],
            'info'      => !empty($row['deskripsi']) ? $row['deskripsi'] : 'Kategori Transaksi',
            'ikon'      => 'tag',
            // Kita bungkus warna teks agar serasi dengan skema CSS palette Anda
            'kelasTipe' => 'bg-amber-50 text-amber-600' 
        ];
    }
}

// Kembalikan data dalam format JSON murni
header('Content-Type: application/json');
echo json_encode($hasil);
exit;