<?php
$koneksi = mysqli_connect("127.0.0.1", "root", "", "sistemkeuangangereja_db", 3307);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

$sql = "ALTER TABLE `users` ADD `last_login` DATETIME NULL DEFAULT NULL AFTER `updated_at`;";

if (mysqli_query($koneksi, $sql)) {
    echo "Kolom last_login berhasil ditambahkan.";
} else {
    echo "Error: " . mysqli_error($koneksi);
}

mysqli_close($koneksi);
?>
