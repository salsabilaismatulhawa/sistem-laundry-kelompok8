<?php
echo "PHP berhasil dijalankan!<br>";

echo "Versi PHP: " . phpversion() . "<br>";

echo "PostgreSQL: ";
echo extension_loaded('pgsql') ? "AKTIF<br>" : "TIDAK AKTIF<br>";

echo "PDO PostgreSQL: ";
echo extension_loaded('pdo_pgsql') ? "AKTIF" : "TIDAK AKTIF";
?>