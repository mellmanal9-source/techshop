<?php
$pageTitle = "Gestion des Stocks – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('gerant');
$gid = $_SESSION['utilisateur_id'];
$succes = '';

if (isset($_POST['update_stock'])) {
    foreach ($_POST['stocks'] as $id => $qty) {
        $pdo->prepare("UPDATE produits SET stock=? WHERE id=? AND gerant_id=?")
            ->execute([max(0, intval($qty)), $id, $gid]);
    }
    $succes = "Stocks mis à jour avec succès !";
}

$produits = $pdo->prepare("SELECT * FROM produits WHERE gerant_id=? ORDER BY stock ASC");
$produits->execute([$gid]);
$produits = $produits->fetchAll();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<nav class="main-navbar">
    <a href="index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <span style="color:rgba(255,255,255,0.3);margin:0 12px">|</span>
    <span style="color:#fbbf24;font-size:0.85rem;font-weight:600;">GÉRANT</span>
    <div class="ms-auto">
        <a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</nav>

<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-section-title">Mon espace</div>
        <a href="index.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Dashboard</a>
        <a href="produits.php" class="sidebar-link"><i class="fas fa-box"></i> Mes Produits</a>
        <a href="stocks.php" class="sidebar-link active"><i class="fas fa-warehouse"></i> Stocks</a>
        <a href="promotions.php" class="sidebar-link"><i class="fas fa-percent"></i> Promotions</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Commandes</a>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Gestion des Stocks</h1>
            <p class="page-subtitle">Mettez à jour les quantités disponibles</p>
        </div>

        <?php if ($succes): ?>
            <div class="ts-alert ts-alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= $succes ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="ts-card">
                <div class="table-responsive">
                    <table class="ts-table">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Prix</th>
                                <th>Stock actuel</th>
                                <th>Nouveau stock</th>
                                <th>État</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produits as $p): ?>
                            <tr>
                                <td style="font-weight:600;color:#fff;"><?= htmlspecialchars($p['nom']) ?></td>
                                <td style="color:#a78bfa;"><?= number_format($p['prix'],2,',','') ?> €</td>
                                <td style="color:#fff;font-weight:700;"><?= $p['stock'] ?></td>
                                <td>
                                    <input type="number"
                                           name="stocks[<?= $p['id'] ?>]"
                                           class="ts-form-control"
                                           style="width:100px;"
                                           value="<?= $p['stock'] ?>"
                                           min="0">
                                </td>
                                <td>
                                    <?php if ($p['stock'] <= 0): ?>
                                        <span class="ts-badge" style="background:rgba(239,68,68,0.2);color:#f87171;">
                                            <i class="fas fa-times-circle me-1"></i>Épuisé
                                        </span>
                                    <?php elseif ($p['stock'] <= 5): ?>
                                        <span class="ts-badge" style="background:rgba(245,158,11,0.2);color:#fbbf24;">
                                            <i class="fas fa-exclamation-triangle me-1"></i>Faible
                                        </span>
                                    <?php elseif ($p['stock'] <= 15): ?>
                                        <span class="ts-badge" style="background:rgba(16,185,129,0.2);color:#34d399;">
                                            <i class="fas fa-check-circle me-1"></i>Normal
                                        </span>
                                    <?php else: ?>
                                        <span class="ts-badge" style="background:rgba(79,70,229,0.2);color:#818cf8;">
                                            <i class="fas fa-check-double me-1"></i>Abondant
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 text-end">
                    <button type="submit" name="update_stock" class="btn-ts-primary">
                        <i class="fas fa-save"></i> Sauvegarder les stocks
                    </button>
                </div>
            </div>
        </form>
    </main>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>