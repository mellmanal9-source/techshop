<?php
// ================================================
// FICHIER : config/database.php
// RÔLE    : Connexion PDO avec port 4306
// ================================================

// Activation des erreurs PHP (pour déboguer)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '4306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'techshop_db');
define('SITE_URL', 'http://localhost/techshop');
define('SITE_NAME', 'TechShop');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;background:#1a0a0a;color:#f87171;padding:30px;border-radius:12px;margin:30px;border:1px solid #ef4444;'>
        <h2>❌ Erreur de connexion MySQL</h2>
        <p><strong>Message :</strong> " . $e->getMessage() . "</p>
        <p><strong>Solutions :</strong></p>
        <ul>
            <li>Vérifiez que MySQL est démarré dans XAMPP</li>
            <li>Vérifiez que le port est bien 4306</li>
            <li>Vérifiez que la base <strong>techshop_db</strong> existe</li>
        </ul>
    </div>");
}
?>