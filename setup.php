<?php
// ================================================
// FICHIER : setup.php
// RÔLE    : Initialiser la base de données TechShop
// ================================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbname = 'techshop_db';

// Connexion sans BD pour créer la BD
try {
    $pdo = new PDO("mysql:host=$host;port=3306;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("<h2>❌ Erreur de connexion MySQL</h2><p>" . $e->getMessage() . "</p><p>Assurez-vous que MySQL (XAMPP) est démarré.</p>");
}

$success = [];
$errors = [];

// 1. Créer la base de données
try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE $dbname");
    $success[] = "✓ Base de données créée";
} catch (Exception $e) {
    $errors[] = "✗ BD: " . $e->getMessage();
}

// 2. Créer les tables
$tables = [
    "CREATE TABLE IF NOT EXISTS utilisateurs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nom VARCHAR(100) NOT NULL,
        prenom VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        mot_de_passe VARCHAR(255) NOT NULL,
        role ENUM('client','gerant','admin') DEFAULT 'client',
        actif TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS categories (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nom VARCHAR(100) UNIQUE NOT NULL,
        description TEXT,
        image VARCHAR(255),
        actif TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS marques (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nom VARCHAR(100) UNIQUE NOT NULL,
        logo VARCHAR(255),
        actif TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS produits (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nom VARCHAR(255) NOT NULL,
        description TEXT,
        prix DECIMAL(10,2) NOT NULL,
        prix_promo DECIMAL(10,2),
        stock INT DEFAULT 0,
        image VARCHAR(255),
        categorie_id INT,
        marque_id INT,
        gerant_id INT,
        actif TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (categorie_id) REFERENCES categories(id),
        FOREIGN KEY (marque_id) REFERENCES marques(id),
        FOREIGN KEY (gerant_id) REFERENCES utilisateurs(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS panier (
        id INT PRIMARY KEY AUTO_INCREMENT,
        client_id INT NOT NULL,
        produit_id INT NOT NULL,
        quantite INT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES utilisateurs(id),
        FOREIGN KEY (produit_id) REFERENCES produits(id),
        UNIQUE KEY unique_panier (client_id, produit_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS commandes (
        id INT PRIMARY KEY AUTO_INCREMENT,
        client_id INT NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        statut ENUM('en_attente','confirmee','livree','annulee') DEFAULT 'en_attente',
        adresse_livraison TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES utilisateurs(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS commande_details (
        id INT PRIMARY KEY AUTO_INCREMENT,
        commande_id INT NOT NULL,
        produit_id INT NOT NULL,
        quantite INT NOT NULL,
        prix_unitaire DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (commande_id) REFERENCES commandes(id),
        FOREIGN KEY (produit_id) REFERENCES produits(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS avis (
        id INT PRIMARY KEY AUTO_INCREMENT,
        produit_id INT NOT NULL,
        client_id INT NOT NULL,
        note INT CHECK (note >= 1 AND note <= 5),
        commentaire TEXT,
        actif TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (produit_id) REFERENCES produits(id),
        FOREIGN KEY (client_id) REFERENCES utilisateurs(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($tables as $sql) {
    try {
        $pdo->exec($sql);
    } catch (Exception $e) {
        $errors[] = "✗ Table: " . $e->getMessage();
    }
}
$success[] = "✓ Tables créées";

// 3. Insérer un compte administrateur
try {
    $pdo->exec("USE $dbname");
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT IGNORE INTO utilisateurs (id, nom, prenom, email, mot_de_passe, role) 
                   VALUES (1, 'Admin', 'TechShop', 'admin@techshop.local', ?, 'admin')")
        ->execute([$hash]);
    $success[] = "✓ Compte Admin créé (admin@techshop.local / admin123)";
} catch (Exception $e) {
    $errors[] = "✗ Admin: " . $e->getMessage();
}

// 4. Insérer un compte gérant test
try {
    $pdo->exec("USE $dbname");
    $hash = password_hash('gerant123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT IGNORE INTO utilisateurs (id, nom, prenom, email, mot_de_passe, role) 
                   VALUES (2, 'Dupont', 'Jean', 'gerant@techshop.local', ?, 'gerant')")
        ->execute([$hash]);
    $success[] = "✓ Compte Gérant créé (gerant@techshop.local / gerant123)";
} catch (Exception $e) {
    $errors[] = "✗ Gérant: " . $e->getMessage();
}

// 5. Insérer un compte client test
try {
    $pdo->exec("USE $dbname");
    $hash = password_hash('client123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT IGNORE INTO utilisateurs (id, nom, prenom, email, mot_de_passe, role) 
                   VALUES (3, 'Martin', 'Marie', 'client@techshop.local', ?, 'client')")
        ->execute([$hash]);
    $success[] = "✓ Compte Client créé (client@techshop.local / client123)";
} catch (Exception $e) {
    $errors[] = "✗ Client: " . $e->getMessage();
}

// 6. Insérer des données de test
try {
    $pdo->exec("USE $dbname");
    
    $pdo->exec("INSERT IGNORE INTO marques (id, nom) VALUES 
        (1, 'Apple'),
        (2, 'Samsung'),
        (3, 'Intel'),
        (4, 'NVIDIA'),
        (5, 'Sony')");
    
    $pdo->exec("INSERT IGNORE INTO categories (id, nom, description) VALUES 
        (1, 'Ordinateurs', 'Portable, Desktop, Gaming'),
        (2, 'Téléphones', 'Smartphones et accessoires'),
        (3, 'Composants', 'CPU, GPU, RAM, SSD'),
        (4, 'Accessoires', 'Claviers, souris, casques'),
        (5, 'Consoles', 'Gaming consoles')");
    
    $success[] = "✓ Données de test insérées";
} catch (Exception $e) {
    $errors[] = "✗ Données test: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup TechShop</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; text-align: center; }
        .success { color: #28a745; margin: 10px 0; padding: 10px; background: #f0f8f0; border-left: 4px solid #28a745; }
        .error { color: #dc3545; margin: 10px 0; padding: 10px; background: #f8f0f0; border-left: 4px solid #dc3545; }
        .next-steps { margin-top: 30px; padding: 20px; background: #e8f4f8; border-radius: 8px; }
        .next-steps h3 { color: #0066cc; }
        .next-steps a { color: #0066cc; text-decoration: none; font-weight: bold; }
        .next-steps a:hover { text-decoration: underline; }
        .credentials { background: #fff3cd; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .credentials p { margin: 5px 0; font-family: monospace; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Setup TechShop</h1>
        
        <?php if (count($success) > 0): ?>
            <h2 style="color: #28a745;">✓ Succès</h2>
            <?php foreach ($success as $msg): ?>
                <div class="success"><?= $msg ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (count($errors) > 0): ?>
            <h2 style="color: #dc3545;">✗ Erreurs</h2>
            <?php foreach ($errors as $msg): ?>
                <div class="error"><?= $msg ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (count($errors) == 0 && count($success) > 3): ?>
            <div class="next-steps">
                <h3>✅ Base de données initialisée avec succès !</h3>
                
                <h4>📋 Comptes de test créés:</h4>
                <div class="credentials">
                    <p><strong>Admin:</strong> admin@techshop.local / admin123</p>
                    <p><strong>Gérant:</strong> gerant@techshop.local / gerant123</p>
                    <p><strong>Client:</strong> client@techshop.local / client123</p>
                </div>

                <h4>🔗 Liens utiles:</h4>
                <p><a href="http://localhost/techshop/login.php">→ Aller à la page de connexion</a></p>
                <p><a href="http://localhost/techshop/">→ Aller à l'accueil</a></p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
