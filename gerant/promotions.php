<?php
$pageTitle = "Promotions – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('gerant');
$gid = $_SESSION['utilisateur_id'];
$succes = $erreur = '';

if (isset($_POST['appliquer_promo'])) {
    $id         = intval($_POST['produit_id']);
    $prixPromo  = floatval($_POST['prix_promo']);

    $stmt = $pdo->prepare("SELECT prix FROM produits WHERE id=? AND gerant_id=?");
    $stmt->execute([$id, $gid]);
    $produit = $stmt->fetch();

    if (!$produit) {
        $erreur = "Produit introuvable.";
    } elseif ($prixPromo <= 0 || $prixPromo >= $produit['prix']) {
        $erreur = "Le prix promo doit être inférieur au prix normal et supérieur à 0.";
    } else {
        $pdo->prepare("UPDATE produits SET prix_promo=? WHERE id=? AND gerant_id=?")
            ->execute([$prixPromo, $id, $gid]);
        $succes = "Promotion appliquée !";
    }
}

if (isset($_GET['retirer'])) {
    $pdo->prepare("UPDATE produits SET prix_promo=NULL WHERE id=? AND gerant_id=?")
        ->execute([$_GET['retirer'], $gid]);
    $succes = "Promotion retirée.";
}

$produits = $pdo->prepare("SELECT * FROM produits WHERE gerant_id=? AND actif=1 ORDER BY nom");
$produits->execute([$gid]);
$produits = $produits->fetchAll();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<nav class="main-navbar">
    <a href="index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <span style="color:rgba(255,255,255,0.3);margin:0 12px">|</span>
    <span style="color:#fbbf24;font-size:0.85rem;font-weight:600;">GÉRANT</span>
    <div class="ms-auto">
        <a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</nav>

<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-section-title">Mon espace</div>
        <a href="index.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Dashboard</a>
        <a href="produits.php" class="sidebar-link"><i class="fas fa-box"></i> Mes Produits</a>
        <a href="stocks.php" class="sidebar-link"><i class="fas fa-warehouse"></i> Stocks</a>
        <a href="promotions.php" class="sidebar-link active"><i class="fas fa-percent"></i> Promotions</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Commandes</a>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Gestion des Promotions</h1>
            <p class="page-subtitle">Définissez des prix promotionnels pour vos produits</p>
        </div>

        <?php if ($succes): ?>
            <div class="ts-alert ts-alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($succes) ?></div>
        <?php endif; ?>
        <?php if ($erreur): ?>
            <div class="ts-alert ts-alert-error mb-3"><i class="fas fa-times-circle me-2"></i><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <!-- Formulaire promo -->
        <div class="ts-card mb-4">
            <h5 style="color:#fff;font-weight:700;margin-bottom:20px;"><i class="fas fa-tag me-2" style="color:#a78bfa;"></i>Appliquer une Promotion</h5>
            <form method="POST" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="ts-label">Produit</label>
                    <select name="produit_id" class="ts-form-control" required>
                        <option value="">– Choisir un produit –</option>
                        <?php foreach ($produits as $p): ?>
                            <option value="<?= $p['id'] ?>">
                                <?= htmlspecialchars($p['nom']) ?> — Prix normal: <?= number_format($p['prix'],2,',','') ?>€
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="ts-label">Prix promotionnel (€)</label>
                    <input type="number" name="prix_promo" class="ts-form-control" step="0.01" min="0" placeholder="0.00" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" name="appliquer_promo" class="btn-ts-primary">
                        <i class="fas fa-check"></i> Appliquer la promo
                    </button>
                </div>
            </form>
        </div>

        <!-- Produits en promo -->
        <div class="ts-card">
            <h5 style="color:#fff;font-weight:700;margin-bottom:20px;">Produits en Promotion</h5>
            <div class="table-responsive">
                <table class="ts-table">
                    <thead><tr><th>Produit</th><th>Prix normal</th><th>Prix promo</th><th>Réduction</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php $hasPromo = false; foreach ($produits as $p): if (!$p['prix_promo']) continue; $hasPromo = true; ?>
                        <tr>
                            <td style="color:#fff;font-weight:600;"><?= htmlspecialchars($p['nom']) ?></td>
                            <td style="text-decoration:line-through;color:rgba(255,255,255,0.4);"><?= number_format($p['prix'],2,',','') ?> €</td>
                            <td style="color:#f87171;font-weight:700;"><?= number_format($p['prix_promo'],2,',','') ?> €</td>
                            <td>
                                <span class="ts-badge badge-promo">
                                    -<?= round((($p['prix']-$p['prix_promo'])/$p['prix'])*100) ?>%
                                </span>
                            </td>
                            <td>
                                <a href="?retirer=<?= $p['id'] ?>" class="btn-ts-danger">
                                    <i class="fas fa-times"></i> Retirer
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$hasPromo): ?>
                        <tr><td colspan="5" style="text-align:center;color:rgba(255,255,255,0.3);padding:25px;">Aucune promotion active</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>