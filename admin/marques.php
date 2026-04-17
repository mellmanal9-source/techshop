<?php
$pageTitle = "Marques – TechShop Admin";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('admin');
$succes = $erreur = '';

if (isset($_POST['ajouter'])) {
    $nom = trim($_POST['nom']);
    $desc = trim($_POST['description']);
    if (empty($nom)) { $erreur = "Le nom est obligatoire."; }
    else {
        $pdo->prepare("INSERT INTO marques (nom, description) VALUES (?,?)")->execute([$nom, $desc]);
        $succes = "Marque ajoutée !";
    }
}
if (isset($_GET['supprimer'])) {
    $pdo->prepare("DELETE FROM marques WHERE id=?")->execute([$_GET['supprimer']]);
    $succes = "Marque supprimée.";
}

$marques = $pdo->query("SELECT m.*, COUNT(p.id) as nb FROM marques m LEFT JOIN produits p ON p.marque_id=m.id GROUP BY m.id ORDER BY m.nom")->fetchAll();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>
<nav class="main-navbar">
    <a href="index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <span style="color:rgba(255,255,255,0.3);margin:0 12px">|</span><span style="color:#a78bfa;font-size:0.85rem;font-weight:600;">ADMIN</span>
    <div class="ms-auto"><a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;"><i class="fas fa-sign-out-alt"></i></a></div>
</nav>
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-section-title">Navigation</div>
        <a href="index.php" class="sidebar-link"><i class="fas fa-chart-pie"></i> Dashboard</a>
        <a href="gerants.php" class="sidebar-link"><i class="fas fa-user-tie"></i> Gérants</a>
        <a href="catalogue.php" class="sidebar-link"><i class="fas fa-box"></i> Catalogue</a>
        <div class="sidebar-section-title">Contenu</div>
        <a href="avis.php" class="sidebar-link"><i class="fas fa-star"></i> Avis clients</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Commandes</a>
        <div class="sidebar-section-title">Paramètres</div>
        <a href="marques.php" class="sidebar-link active"><i class="fas fa-tag"></i> Marques</a>
        <a href="categories.php" class="sidebar-link"><i class="fas fa-th-large"></i> Catégories</a>
    </aside>
    <main class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1 class="page-title">Marques</h1><p class="page-subtitle"><?= count($marques) ?> marque(s)</p></div>
            <button class="btn-ts-primary" data-bs-toggle="modal" data-bs-target="#modalAjout"><i class="fas fa-plus"></i> Ajouter</button>
        </div>
        <?php if ($succes): ?><div class="ts-alert ts-alert-success mb-3"><?= $succes ?></div><?php endif; ?>
        <?php if ($erreur): ?><div class="ts-alert ts-alert-error mb-3"><?= $erreur ?></div><?php endif; ?>
        <div class="ts-card">
            <div class="table-responsive">
                <table class="ts-table">
                    <thead><tr><th>#</th><th>Nom</th><th>Description</th><th>Produits</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($marques as $m): ?>
                        <tr>
                            <td><?= $m['id'] ?></td>
                            <td style="color:#fff;font-weight:600;"><?= htmlspecialchars($m['nom']) ?></td>
                            <td style="color:rgba(255,255,255,0.5);"><?= htmlspecialchars(substr($m['description']??'',0,60)) ?></td>
                            <td><span class="ts-badge badge-client"><?= $m['nb'] ?></span></td>
                            <td><a href="?supprimer=<?= $m['id'] ?>" class="btn-ts-danger" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<div class="modal fade ts-modal" id="modalAjout" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Ajouter une Marque</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3"><label class="ts-label">Nom *</label><input type="text" name="nom" class="ts-form-control" required></div>
                    <div class="mb-3"><label class="ts-label">Description</label><textarea name="description" class="ts-form-control" rows="2"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-ts-danger" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="ajouter" class="btn-ts-primary"><i class="fas fa-save"></i> Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>