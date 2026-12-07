<?php
/**
 * Veritabanı bağlantısı (PDO).
 *
 * Bağlantı bilgileri bu dosyada tutulmaz. Sırasıyla şuralardan okunur:
 *   1) config/config.local.php  (git'e yüklenmez, config.example.php'den kopyalanır)
 *   2) DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS ortam değişkenleri
 *   3) Aşağıdaki varsayılanlar (XAMPP/WAMP için: root, şifresiz)
 */

date_default_timezone_set('Europe/Istanbul');

$dbConfig = [
    'host' => 'localhost',
    'port' => '3306',
    'name' => 'kampus_etkinlik_db',
    'user' => 'root',
    'pass' => '',
];

$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $dbConfig = array_merge($dbConfig, (array) require $localFile);
}

$envMap = ['DB_HOST' => 'host', 'DB_PORT' => 'port', 'DB_NAME' => 'name', 'DB_USER' => 'user', 'DB_PASS' => 'pass'];
foreach ($envMap as $envKey => $cfgKey) {
    $value = getenv($envKey);
    if ($value !== false && $value !== '') {
        $dbConfig[$cfgKey] = $value;
    }
}

try {
    $conn = new PDO(
        'mysql:host=' . $dbConfig['host'] . ';port=' . (int) $dbConfig['port'] . ';dbname=' . $dbConfig['name'] . ';charset=utf8mb4',
        $dbConfig['user'],
        $dbConfig['pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    $conn->exec("SET time_zone = '+03:00'");
} catch (PDOException $e) {
    // Ayrıntı kullanıcıya gösterilmez (bilgi sızıntısını önler), sunucu günlüğüne yazılır.
    error_log('Veritabanı bağlantı hatası: ' . $e->getMessage());
    http_response_code(500);
    die('Veritabanına bağlanılamadı. config/config.local.php dosyasındaki bilgileri kontrol edin.');
}
