<?php

$conn = pg_connect(
    "host=localhost
    port=5432
    dbname=sistemlaundry
    user=postgres
    password=Nanas210507"
);

if (!$conn) {
    die("Koneksi database gagal!");
}

?>