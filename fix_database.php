<?php
$koneksi = mysqli_connect("127.0.0.1", "root", "", "sistemkeuangangereja_db", 3307);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

$queries = [
    "ALTER TABLE `transparency_links` CHANGE COLUMN `id_link` `id_tautan` INT(11) NOT NULL AUTO_INCREMENT;",
    "ALTER TABLE `transparency_links` ADD `created_at` DATETIME NULL DEFAULT NULL AFTER `total_views`;"
];

$success_count = 0;
$fail_count = 0;

foreach ($queries as $q) {
    if (mysqli_query($koneksi, $q)) {
        echo "SUCCESS: $q\n";
        $success_count++;
    } else {
        echo "FAILED: $q \nError: " . mysqli_error($koneksi) . "\n";
        $fail_count++;
    }
}

echo "\nCompleted. Success: $success_count, Failed: $fail_count\n";

mysqli_close($koneksi);
?>
