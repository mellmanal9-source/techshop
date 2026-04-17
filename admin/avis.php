<?php
$pageTitle = "Modération des Avis – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('admin');

$succes = '';

if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE avis SET visible = NOT visible WHERE id=?")->execute([$_GET['toggle']]);
    $succes = "Visibilité modifiée.";
}
if (isset($_GET['supprimer'])) {
    $pdo->prepare("DELETE FROM avis WHERE id=?")->execute([$_GET['supprimer']]);
    $succes = "Avis supprimé.";
}

$avis = $pdo->query("
    SELECT a.*, p.nom as produit,
           CONCAT(u.prenom,' ',u.nom) as client
    FROM avis a
    JOIN produits p ON p.id=a.produit_id
    JOIN utilisateurs u ON u.id=a.client_id
    ORDER BY a.created_at DESC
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
        <a href="catalogue.php" class="sidebar-link"><i class="fas fa-box"></i> Catalogue</a>
        <div class="sidebar-section-title">Contenu</div>
        <a href="avis.php" class="sidebar-link active"><i class="fas fa-star"></i> Avis clients</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Commandes</a>
        <div class="sidebar-section-title">Paramètres</div>
        <a href="marques.php" class="sidebar-link"><i class="fas fa-tag"></i> Marques</a>
        <a href="categories.php" class="sidebar-link"><i class="fas fa-th-large"></i> Catégories</a>
    </aside>
    <main class="main-content">
        <div class="page-header"><h1 class="page-title">Modération des Avis</h1><p class="page-subtitle"><?= count($avis) ?> avis au total</p></div>
        <?php if ($succes): ?>
            <div class="ts-alert ts-alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= $succes ?></div>
        <?php endif; ?>
        <div class="ts-card">
            <div class="table-responsive">
                <table class="ts-table">
                    <thead><tr><th>Client</th><th>Produit</th><th>Note</th><th>Commentaire</th><th>Visibilité</th><th>Date</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($avis as $av): ?>
                        <tr>
                            <td style="color:#fff;"><?= htmlspecialchars($av['client']) ?></td>
                            <td style="color:rgba(255,255,255,0.6);"><?= htmlspecialchars(substr($av['produit'],0,30)) ?>...</td>
                            <td>
                                <span class="stars">
                                    <?php for ($i=1;$i<=5;$i++) echo '<span class="'.($i<=$av['note']?'':'star-empty').'">★</span>'; ?>
                                </span>
                            </td>
                            <td style="color:rgba(255,255,255,0.7);font-size:0.85rem;"><?= htmlspecialchars(substr($av['commentaire'],0,80)) ?>...</td>
                            <td><span class="ts-badge <?= $av['visible']?'badge-actif':'badge-inactif' ?>"><?= $av['visible']?'Visible':'Masqué' ?></span></td>
                            <td style="color:rgba(255,255,255,0.4);"><?= date('d/m/Y',strtotime($av['created_at'])) ?></td>
                            <td>
                                <a href="?toggle=<?= $av['id'] ?>" class="btn-ts-edit" style="margin-right:5px;">
                                    <i class="fas fa-eye<?= $av['visible']?'-slash':'' ?>"></i>
                                </a>
                                <a href="?supprimer=<?= $av['id'] ?>" class="btn-ts-danger" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($avis)): ?>
                        <tr><td colspan="7" style="text-align:center;color:rgba(255,255,255,0.3);padding:30px;">Aucun avis</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>