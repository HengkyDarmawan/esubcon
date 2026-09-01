<?php

if (! function_exists('db_bool')) {
    /**
     * Normalisasi nilai boolean dari database ke PHP bool.
     *
     * Driver pgsql mengembalikan kolom boolean sebagai string 't'/'f' —
     * `empty('f')` bernilai false sehingga cek `empty($row['is_manual'])`
     * salah di PostgreSQL. Helper ini aman untuk kedua driver
     * (MySQL: 1/0/'1'/'0', PostgreSQL: 't'/'f'/true/false, NULL).
     */
    function db_bool(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }
        if (is_bool($value)) {
            return $value;
        }
        return in_array($value, ['t', 'true', '1', 1], true);
    }
}
