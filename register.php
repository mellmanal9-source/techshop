<?php
// ================================================
// FICHIER : register.php
// RÔLE    : Page d'inscription client
// ================================================
require_once 'config/database.php';
require_once 'includes/auth.php';

if (estConnecte()) {
    header('Location: client/index.php'); exit;
}

$erreur  = '';
$succes  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom    = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $mdp    = trim($_POST['mot_de_passe'] ?? '');
    $mdp2   = trim($_POST['confirmer_mdp'] ?? '');

    if (empty($nom) || empty($prenom) || empty($email) || empty($mdp)) {
        $erreur = "Tous les champs sont obligatoires.";
    } elseif ($mdp !== $mdp2) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($mdp) < 6) {
        $erreur = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        // Vérifier si email déjà utilisé
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $erreur = "Cet email est déjà utilisé.";
        } else {
            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES (?,?,?,?,'client')");
            $stmt->execute([$nom, $prenom, $email, $hash]);
            $succes = "Compte créé avec succès ! Vous pouvez vous connecter.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription – TechShop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }
        .register-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 24px;
            padding: 45px 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.4);
        }
        .brand-logo { font-size: 1.8rem; font-weight: 800; color: #fff; text-align: center; margin-bottom: 5px; }
        .brand-logo span { color: #7c3aed; }
        .brand-subtitle { text-align: center; color: rgba(255,255,255,0.5); font-size: 0.9rem; margin-bottom: 30px; }
        .form-label { color: rgba(255,255,255,0.8); font-weight: 500; font-size: 0.9rem; }
        .form-control {
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 12px;
            color: #fff;
            padding: 12px 16px;
        }
        .form-control:focus {
            background: rgba(255,255,255,0.12);
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124,58,237,0.2);
            color: #fff;
        }
        .form-control::placeholder { color: rgba(255,255,255,0.3); }
        .btn-register {
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            border: none;
            border-radius: 12px;
            color: #fff;
            font-weight: 600;
            padding: 13px;
            width: 100%;
            transition: all 0.3s;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(124,58,237,0.4);
            color: #fff;
        }
        .login-link { text-align: center; color: rgba(255,255,255,0.5); font-size: 0.9rem; margin-top: 15px; }
        .login-link a { color: #a78bfa; text-decoration: none; font-weight: 500; }
        .alert-danger-custom {
            background: rgba(239,68,68,0.15);
            border: 1px solid rgba(239,68,68,0.3);
            border-radius: 12px;
            color: #fca5a5;
            padding: 12px 16px;
        }
        .alert-success-custom {
            background: rgba(16,185,129,0.15);
            border: 1px solid rgba(16,185,129,0.3);
            border-radius: 12px;
            color: #6ee7b7;
            padding: 12px 16px;
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="brand-logo">Tech<span>Shop</span></div>
        <div class="brand-subtitle">Créez votre compte client</div>

        <?php if ($erreur): ?>
            <div class="alert-danger-custom mb-3"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>
        <?php if ($succes): ?>
            <div class="alert-success-custom mb-3"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($succes) ?>
                <a href="login.php" style="color:#a78bfa;">Se connecter →</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="form-label">Nom</label>
                    <input type="text" name="nom" class="form-control" placeholder="Votre nom" required>
                </div>
                <div class="col-6">
                    <label class="form-label">Prénom</label>
                    <input type="text" name="prenom" class="form-control" placeholder="Votre prénom" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="exemple@email.com" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Mot de passe</label>
                <input type="password" name="mot_de_passe" class="form-control" placeholder="Minimum 6 caractères" required>
            </div>
            <div class="mb-4">
                <label class="form-label">Confirmer le mot de passe</label>
                <input type="password" name="confirmer_mdp" class="form-control" placeholder="Répétez le mot de passe" required>
            </div>
            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus me-2"></i>Créer mon compte
            </button>
        </form>

        <div class="login-link">
            Déjà un compte ? <a href="login.php">Se connecter</a>
        </div>
    </div>
</body>
</html>