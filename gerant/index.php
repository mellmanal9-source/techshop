<?php
$pageTitle = "Dashboard Gérant – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('gerant');

$gid = $_SESSION['utilisateur_id'];

$stats = [
    'produits'    => $pdo->prepare("SELECT COUNT(*) FROM produits WHERE gerant_id=?"),
    'commandes'   => $pdo->prepare("SELECT COUNT(DISTINCT cd.commande_id) FROM commande_details cd JOIN produits p ON p.id=cd.produit_id WHERE p.gerant_id=?"),
    'stock_faible'=> $pdo->prepare("SELECT COUNT(*) FROM produits WHERE gerant_id=? AND stock <= 5 AND actif=1"),
    'ca'          => $pdo->prepare("SELECT COALESCE(SUM(cd.quantite*cd.prix_unitaire),0) FROM commande_details cd JOIN produits p ON p.id=cd.produit_id JOIN commandes c ON c.id=cd.commande_id WHERE p.gerant_id=? AND c.statut='livree'"),
];

foreach ($stats as $key => $stmt) {
    $stmt->execute([$gid]);
    $stats[$key] = $stmt->fetchColumn();
}

$mesProduits = $pdo->prepare("
    SELECT p.*, m.nom as marque, cat.nom as categorie
    FROM produits p
    LEFT JOIN marques m ON m.id=p.marque_id
    LEFT JOIN categories cat ON cat.id=p.categorie_id
    WHERE p.gerant_id=?
    ORDER BY p.created_at DESC LIMIT 8
");
$mesProduits->execute([$gid]);
$mesProduits = $mesProduits->fetchAll();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<nav class="main-navbar">
    <a href="index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <span style="color:rgba(255,255,255,0.3);margin:0 12px">|</span>
    <span style="color:#fbbf24;font-size:0.85rem;font-weight:600;">GÉRANT</span>
    <div class="ms-auto d-flex align-items-center gap-3">
        <span style="color:rgba(255,255,255,0.6);font-size:0.9rem;">
            👤 <?= htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']) ?>
        </span>
        <a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;">
            <i class="fas fa-sign-out-alt"></i> Déconnexion
        </a>
    </div>
</nav>

<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-section-title">Mon espace</div>
        <a href="index.php" class="sidebar-link active"><i class="fas fa-chart-bar"></i> Dashboard</a>
        <a href="produits.php" class="sidebar-link"><i class="fas fa-box"></i> Mes Produits</a>
        <a href="stocks.php" class="sidebar-link"><i class="fas fa-warehouse"></i> Stocks</a>
        <a href="promotions.php" class="sidebar-link"><i class="fas fa-percent"></i> Promotions</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Commandes</a>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Bonjour, <?= htmlspecialchars($_SESSION['prenom']) ?> 👋</h1>
            <p class="page-subtitle">Voici l'état de votre activité</p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-box"></i></div>
                    <div><div class="stat-value"><?= $stats['produits'] ?></div><div class="stat-label">Mes produits</div></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-shopping-cart"></i></div>
                    <div><div class="stat-value"><?= $stats['commandes'] ?></div><div class="stat-label">Commandes</div></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-exclamation-triangle"></i></div>
                    <div><div class="stat-value"><?= $stats['stock_faible'] ?></div><div class="stat-label">Stock faible</div></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-euro-sign"></i></div>
                    <div><div class="stat-value"><?= number_format($stats['ca'], 0, ',', ' ') ?>€</div><div class="stat-label">Mon CA</div></div>
                </div>
            </div>
        </div>

        <div class="ts-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 style="color:#fff;font-weight:700;margin:0;">Mes Derniers Produits</h5>
                <a href="produits.php" class="btn-ts-primary" style="padding:8px 16px;font-size:0.85rem;">
                    Gérer <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="ts-table">
                    <thead><tr><th>Produit</th><th>Marque</th><th>Prix</th><th>Stock</th><th>Statut</th></tr></thead>
                    <tbody>
                        <?php foreach ($mesProduits as $p): ?>
                        <tr>
                            <td style="color:#fff;font-weight:600;"><?= htmlspecialchars($p['nom']) ?></td>
                            <td style="color:rgba(255,255,255,0.5);"><?= htmlspecialchars($p['marque'] ?? '–') ?></td>
                            <td style="color:#a78bfa;font-weight:700;">
                                <?php if ($p['prix_promo']): ?>
                                    <span style="text-decoration:line-through;color:rgba(255,255,255,0.3);font-size:0.85rem;"><?= number_format($p['prix'],2,',','') ?>€</span>
                                    <?= number_format($p['prix_promo'],2,',','') ?>€
                                <?php else: ?>
                                    <?= number_format($p['prix'],2,',','') ?>€
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['stock'] <= 0): ?>
                                    <span class="stock-out"><i class="fas fa-times-circle"></i> Épuisé</span>
                                <?php elseif ($p['stock'] <= 5): ?>
                                    <span class="stock-low"><i class="fas fa-exclamation-triangle"></i> <?= $p['stock'] ?></span>
                                <?php else: ?>
                                    <span style="color:#34d399;"><?= $p['stock'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="ts-badge <?= $p['actif'] ? 'badge-actif' : 'badge-inactif' ?>"><?= $p['actif'] ? 'Actif' : 'Inactif' ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($mesProduits)): ?>
                        <tr><td colspan="5" style="text-align:center;color:rgba(255,255,255,0.3);padding:25px;">Vous n'avez pas encore ajouté de produits</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>