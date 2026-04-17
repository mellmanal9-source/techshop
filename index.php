<?php
// ================================================
// FICHIER : index.php
// RÔLE    : Page d'accueil publique
// ================================================
require_once 'config/database.php';
require_once 'includes/auth.php';

// Si connecté, rediriger
if (estConnecte()) {
    switch ($_SESSION['role']) {
        case 'admin':  header('Location: admin/index.php'); break;
        case 'gerant': header('Location: gerant/index.php'); break;
        default:       header('Location: client/index.php'); break;
    }
    exit;
}

// Produits mis en avant
$vedette = $pdo->query("SELECT p.*, m.nom as marque FROM produits p LEFT JOIN marques m ON m.id=p.marque_id WHERE p.actif=1 AND p.stock>0 ORDER BY RAND() LIMIT 6")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechShop – Votre destination tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .hero {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            width: 600px; height: 600px;
            background: radial-gradient(circle, rgba(124,58,237,0.15) 0%, transparent 70%);
            top: -100px; left: -100px;
        }
        .hero::after {
            content: '';
            position: absolute;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(79,70,229,0.12) 0%, transparent 70%);
            bottom: -50px; right: -50px;
        }
        .hero-content { position: relative; z-index: 1; }
        .hero-badge {
            display: inline-block;
            background: rgba(124,58,237,0.2);
            border: 1px solid rgba(124,58,237,0.4);
            color: #a78bfa;
            padding: 6px 18px;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 24px;
            letter-spacing: 1px;
        }
        .hero-title {
            font-size: clamp(2.5rem, 6vw, 4.5rem);
            font-weight: 900;
            color: #fff;
            line-height: 1.1;
            margin-bottom: 20px;
        }
        .hero-title span {
            background: linear-gradient(135deg, #7c3aed, #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-subtitle {
            color: rgba(255,255,255,0.6);
            font-size: 1.1rem;
            max-width: 500px;
            margin: 0 auto 40px;
        }
        .hero-btns { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; }
        .btn-hero-primary {
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            color: #fff;
            padding: 16px 36px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 1rem;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-hero-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(124,58,237,0.45);
            color: #fff;
        }
        .btn-hero-secondary {
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.15);
            color: #fff;
            padding: 16px 36px;
            border-radius: 14px;
            font-weight: 600;
            font-size: 1rem;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-hero-secondary:hover {
            background: rgba(255,255,255,0.12);
            color: #fff;
        }
        .features { background: #0d0b1e; padding: 80px 0; }
        .feature-card {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 20px;
            padding: 32px;
            text-align: center;
            transition: all 0.3s;
        }
        .feature-card:hover {
            border-color: rgba(124,58,237,0.3);
            transform: translateY(-5px);
        }
        .feature-icon {
            width: 65px; height: 65px;
            background: rgba(124,58,237,0.15);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #a78bfa;
            margin: 0 auto 20px;
        }
        .products-section { background: #0a091a; padding: 80px 0; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav style="position:fixed;top:0;left:0;right:0;z-index:1000;background:rgba(15,12,41,0.95);backdrop-filter:blur(20px);border-bottom:1px solid rgba(255,255,255,0.06);padding:16px 40px;display:flex;align-items:center;justify-content:space-between;">
        <div style="font-size:1.5rem;font-weight:800;color:#fff;">Tech<span style="color:#7c3aed;">Shop</span></div>
        <div style="display:flex;gap:12px;">
            <a href="login.php" style="color:rgba(255,255,255,0.7);text-decoration:none;padding:8px 18px;border-radius:10px;border:1px solid rgba(255,255,255,0.15);font-weight:500;font-size:0.9rem;transition:all 0.2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,0.7)'">Se connecter</a>
            <a href="register.php" style="background:linear-gradient(135deg,#7c3aed,#4f46e5);color:#fff;text-decoration:none;padding:8px 18px;border-radius:10px;font-weight:600;font-size:0.9rem;">S'inscrire</a>
        </div>
    </nav>

    <!-- Hero -->
    <section class="hero" style="padding-top:70px;">
        <div class="hero-content container">
            <div class="hero-badge">🚀 La meilleure destination tech du Maroc</div>
            <h1 class="hero-title">
                Votre Tech,<br><span>Votre Style</span>
            </h1>
            <p class="hero-subtitle">
                Découvrez des centaines de produits informatiques premium. Laptops, smartphones, accessoires et bien plus encore.
            </p>
            <div class="hero-btns">
                <a href="register.php" class="btn-hero-primary">
                    <i class="fas fa-shopping-bag me-2"></i>Commencer maintenant
                </a>
                <a href="login.php" class="btn-hero-secondary">
                    <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                </a>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="features">
        <div class="container">
            <div class="text-center mb-5">
                <h2 style="color:#fff;font-weight:800;font-size:2rem;">Pourquoi TechShop ?</h2>
                <p style="color:rgba(255,255,255,0.5);">Une expérience d'achat tech comme nulle part ailleurs</p>
            </div>
            <div class="row g-4">
                <div class="col-md-3">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                        <h5 style="color:#fff;font-weight:700;">100% Sécurisé</h5>
                        <p style="color:rgba(255,255,255,0.5);font-size:0.9rem;margin:0;">Paiements sécurisés et données protégées</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-truck"></i></div>
                        <h5 style="color:#fff;font-weight:700;">Livraison Rapide</h5>
                        <p style="color:rgba(255,255,255,0.5);font-size:0.9rem;margin:0;">Partout au Maroc en 24-48h</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-star"></i></div>
                        <h5 style="color:#fff;font-weight:700;">Avis Vérifiés</h5>
                        <p style="color:rgba(255,255,255,0.5);font-size:0.9rem;margin:0;">Acheteurs réels, avis authentiques</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-percent"></i></div>
                        <h5 style="color:#fff;font-weight:700;">Meilleures Promos</h5>
                        <p style="color:rgba(255,255,255,0.5);font-size:0.9rem;margin:0;">Des offres exclusives chaque jour</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer simple -->
    <footer style="background:#080715;border-top:1px solid rgba(255,255,255,0.06);padding:30px;text-align:center;">
        <p style="color:rgba(255,255,255,0.3);margin:0;font-size:0.85rem;">
            © <?= date('Y') ?> Tech<span style="color:#7c3aed;">Shop</span> – Tous droits réservés
        </p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>