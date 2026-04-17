<?php
// ================================================
// FICHIER : login.php
// RÔLE    : Page de connexion
// ================================================
require_once 'config/database.php';
require_once 'includes/auth.php';

// Si déjà connecté, rediriger vers le bon tableau de bord
if (estConnecte()) {
    switch ($_SESSION['role']) {
        case 'admin':  header('Location: admin/index.php'); break;
        case 'gerant': header('Location: gerant/index.php'); break;
        default:       header('Location: client/index.php'); break;
    }
    exit;
}

$erreur = '';

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mdp   = trim($_POST['mot_de_passe'] ?? '');

    if (empty($email) || empty($mdp)) {
        $erreur = "Veuillez remplir tous les champs.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ? AND actif = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($mdp, $user['mot_de_passe'])) {
            // Connexion réussie
            session_regenerate_id(true);
            $_SESSION['utilisateur_id'] = $user['id'];
            $_SESSION['nom']            = $user['nom'];
            $_SESSION['prenom']         = $user['prenom'];
            $_SESSION['email']          = $user['email'];
            $_SESSION['role']           = $user['role'];

            switch ($user['role']) {
                case 'admin':  header('Location: admin/index.php'); break;
                case 'gerant': header('Location: gerant/index.php'); break;
                default:       header('Location: client/index.php'); break;
            }
            exit;
        } else {
            $erreur = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion – TechShop</title>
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
        }

        .login-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 24px;
            padding: 50px 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.4);
        }

        .brand-logo {
            font-size: 2rem;
            font-weight: 800;
            color: #fff;
            text-align: center;
            margin-bottom: 8px;
        }

        .brand-logo span { color: #7c3aed; }

        .brand-subtitle {
            text-align: center;
            color: rgba(255,255,255,0.5);
            font-size: 0.9rem;
            margin-bottom: 35px;
        }

        .form-label {
            color: rgba(255,255,255,0.8);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .form-control {
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 12px;
            color: #fff;
            padding: 14px 18px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            background: rgba(255,255,255,0.12);
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124,58,237,0.2);
            color: #fff;
        }

        .form-control::placeholder { color: rgba(255,255,255,0.3); }

        .input-group-text {
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.15);
            border-right: none;
            color: rgba(255,255,255,0.5);
            border-radius: 12px 0 0 12px;
        }

        .input-group .form-control { border-left: none; border-radius: 0 12px 12px 0; }

        .btn-login {
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            border: none;
            border-radius: 12px;
            color: #fff;
            font-weight: 600;
            font-size: 1rem;
            padding: 14px;
            width: 100%;
            transition: all 0.3s;
            letter-spacing: 0.5px;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #6d28d9, #4338ca);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(124,58,237,0.4);
        }

        .register-link {
            text-align: center;
            color: rgba(255,255,255,0.5);
            font-size: 0.9rem;
            margin-top: 20px;
        }

        .register-link a {
            color: #a78bfa;
            text-decoration: none;
            font-weight: 500;
        }

        .register-link a:hover { color: #7c3aed; }

        .alert-custom {
            background: rgba(239,68,68,0.15);
            border: 1px solid rgba(239,68,68,0.3);
            border-radius: 12px;
            color: #fca5a5;
            padding: 12px 16px;
            font-size: 0.9rem;
        }

        .demo-accounts {
            background: rgba(124,58,237,0.1);
            border: 1px solid rgba(124,58,237,0.2);
            border-radius: 12px;
            padding: 16px;
            margin-top: 20px;
        }

        .demo-accounts p {
            color: rgba(255,255,255,0.6);
            font-size: 0.8rem;
            margin: 0 0 8px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .demo-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 6px;
            font-size: 0.85rem;
            color: rgba(255,255,255,0.7);
            cursor: pointer;
            transition: color 0.2s;
        }

        .demo-item:hover { color: #a78bfa; }
        .demo-badge { padding: 2px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; }
        .badge-admin { background: rgba(239,68,68,0.2); color: #f87171; }
        .badge-gerant { background: rgba(245,158,11,0.2); color: #fbbf24; }
        .badge-client { background: rgba(16,185,129,0.2); color: #34d399; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="brand-logo">Tech<span>Shop</span></div>
        <div class="brand-subtitle">Votre destination tech de confiance</div>

        <?php if ($erreur): ?>
            <div class="alert-custom mb-3">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Adresse email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" name="email" class="form-control"
                           placeholder="exemple@email.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Mot de passe</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" name="mot_de_passe" class="form-control"
                           placeholder="Votre mot de passe" required>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt me-2"></i>Se connecter
            </button>
        </form>

        <div class="register-link">
            Pas encore de compte ? <a href="register.php">Créer un compte</a>
        </div>

        <div class="demo-accounts">
            <p>🔑 Comptes de démonstration</p>
            <div class="demo-item" onclick="fillLogin('admin@techshop.com')">
                <span class="demo-badge badge-admin">ADMIN</span>
                admin@techshop.com
            </div>
            <div class="demo-item" onclick="fillLogin('gerant@techshop.com')">
                <span class="demo-badge badge-gerant">GÉRANT</span>
                gerant@techshop.com
            </div>
            <div class="demo-item" onclick="fillLogin('client@techshop.com')">
                <span class="demo-badge badge-client">CLIENT</span>
                client@techshop.com
            </div>
            <div style="color:rgba(255,255,255,0.4);font-size:0.78rem;margin-top:8px;">
                Mot de passe pour tous : <strong style="color:#a78bfa;">password123</strong>
            </div>
        </div>
    </div>

    <script>
        function fillLogin(email) {
            document.querySelector('input[name="email"]').value = email;
            document.querySelector('input[name="mot_de_passe"]').value = 'password123';
        }
    </script>
</body>
</html>