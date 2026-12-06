<?php
// baseurl.php

$sitename = 'BEM-KM-UMLA';

// Alamat situs di server (tanpa garis miring di akhir).
$baseurl = rtrim(getenv('BEM_BASE_URL') ?: 'https://devaditya.my.id/BEM-KM-UMLA', '/');
?>
