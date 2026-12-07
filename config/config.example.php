<?php
/**
 * Bu dosyayı "config.local.php" adıyla kopyalayıp kendi bilgilerinizi yazın.
 * config.local.php .gitignore içinde olduğu için GitHub'a yüklenmez.
 */
return [
    'host' => 'localhost',
    'port' => 3306,   // Laragon'da MySQL 3307 ise burayı 3307 yapın
    'name' => 'kampus_etkinlik_db',
    'user' => 'root',
    'pass' => '',   // kendi veritabanı şifreniz
];
