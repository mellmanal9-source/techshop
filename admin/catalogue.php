<?php
$pageTitle = "Catalogue – TechShop Admin";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('admin');
$succes = '';

if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE produits SET actif=NOT actif WHERE id=?")->execute([$_GET['toggle']]);
    $succes = "Statut du produit modifié.";
}
if (isset($_GET['supprimer'])) {
    $pdo->prepare("DELETE FROM produits WHERE id=?")->execute([$_GET['supprimer']]);
    $succes = "Produit supprimé.";
}

$produits = $pdo->query("
    SELECT p.*, m.nom as marque, cat.nom as categorie,
           CONCAT(u.prenom,' ',u.nom) as gerant
    FROM produits p
    LEFT JOIN marques m ON m.id=p.marque_id
    LEFT JOIN categories cat ON cat.id=p.categorie_id
    LEFT JOIN utilisateurs u ON u.id=p.gerant_id
    ORDER BY p.created_at DESC
")->fetchAll();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>
<nav class="main-navbar">
    <a href="index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <span style="color:rgba(255,255,255,0.3);margin:0 12px">|</span>
    <span style="color:#a78bfa;font-size:0.85rem;font-weight:600;">ADMIN</span>
    <div class="ms-auto"><a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;"><i class="fas fa-sign-out-alt"></i></a></div>
</nav>
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-section-title">Navigation</div>
        <a href="index.php" class="sidebar-link"><i class="fas fa-chart-pie"></i> Dashboard</a>
        <a href="gerants.php" class="sidebar-link"><i class="fas fa-user-tie"></i> Gérants</a>
        <a href="catalogue.php" class="sidebar-link active"><i class="fas fa-box"></i> Catalogue</a>
        <div class="sidebar-section-title">Contenu</div>
        <a href="avis.php" class="sidebar-link"><i class="fas fa-star"></i> Avis clients</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Commandes</a>
        <div class="sidebar-section-title">Paramètres</div>
        <a href="marques.php" class="sidebar-link"><i class="fas fa-tag"></i> Marques</a>
        <a href="categories.php" class="sidebar-link"><i class="fas fa-th-large"></i> Catégories</a>
    </aside>
    <main class="main-content">
        <div class="page-header"><h1 class="page-title">Catalogue Complet</h1><p class="page-subtitle"><?= count($produits) ?> produit(s)</p></div>
        <?php if ($succes): ?>
            <div class="ts-alert ts-alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= $succes ?></div>
        <?php endif; ?>
        <div class="ts-card">
            <div class="table-responsive">
                <table class="ts-table">
                    <thead><tr><th>Produit</th><th>Marque</th><th>Catégorie</th><th>Gérant</th><th>Prix</th><th>Stock</th><th>Statut</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($produits as $p): ?>
                        <tr>
                            <td style="color:#fff;font-weight:600;"><?= htmlspecialchars($p['nom']) ?></td>
                            <td style="color:rgba(255,255,255,0.5);"><?= htmlspecialchars($p['marque']??'–') ?></td>
                            <td style="color:rgba(255,255,255,0.5);"><?= htmlspecialchars($p['categorie']??'–') ?></td>
                            <td style="color:rgba(255,255,255,0.5);"><?= htmlspecialchars($p['gerant']??'–') ?></td>
                            <td style="color:#a78bfa;font-weight:700;"><?= number_format($p['prix'],2,',','') ?> €</td>
                            <td style="color:<?= $p['stock']<=0?'#f87171':($p['stock']<=5?'#fbbf24':'#34d399') ?>;"><?= $p['stock'] ?></td>
                            <td><span class="ts-badge <?= $p['actif']?'badge-actif':'badge-inactif' ?>"><?= $p['actif']?'Actif':'Inactif' ?></span></td>
                            <td>
                                <a href="?toggle=<?= $p['id'] ?>" class="btn-ts-edit" style="margin-right:5px;">
                                    <i class="fas fa-<?= $p['actif']?'ban':'check' ?>"></i>
                                </a>
                                <a href="?supprimer=<?= $p['id'] ?>" class="btn-ts-danger" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>