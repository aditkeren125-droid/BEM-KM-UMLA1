<?php
// function.php
// Kompatibilitas modul lama. Helper utama berada di config.php.

if (!function_exists('esc')) {
    function esc($value): string
    {
        return e($value);
    }
}
?>
