<?php
$pageTitle = "Commandes – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('admin');
$succes = '';

if (isset($_POST['update_statut'])) {
    $pdo->prepare("UPDATE commandes SET statut=? WHERE id=?")
        ->execute([$_POST['statut'], $_POST['commande_id']]);
    $succes = "Statut mis à jour.";
}

$commandes = $pdo->query("
    SELECT c.*, CONCAT(u.prenom,' ',u.nom) as client, u.email
    FROM commandes c
    JOIN utilisateurs u ON u.id=c.client_id
    ORDER BY c.created_at DESC
")->fetchAll();

$statuts = ['en_attente','confirmee','expediee','livree','annulee'];
$labelsStatut = ['en_attente'=>'En attente','confirmee'=>'Confirmée','expediee'=>'Expédiée','livree'=>'Livrée','annulee'=>'Annulée'];
$colorsStatut = ['en_attente'=>'badge-gerant','confirmee'=>'badge-client','expediee'=>'badge-admin','livree'=>'badge-actif','annulee'=>'badge-inactif'];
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
        <a href="avis.php" class="sidebar-link"><i class="fas fa-star"></i> Avis clients</a>
        <a href="commandes.php" class="sidebar-link active"><i class="fas fa-shopping-bag"></i> Commandes</a>
        <div class="sidebar-section-title">Paramètres</div>
        <a href="marques.php" class="sidebar-link"><i class="fas fa-tag"></i> Marques</a>
        <a href="categories.php" class="sidebar-link"><i class="fas fa-th-large"></i> Catégories</a>
    </aside>
    <main class="main-content">
        <div class="page-header"><h1 class="page-title">Toutes les Commandes</h1><p class="page-subtitle"><?= count($commandes) ?> commande(s)</p></div>
        <?php if ($succes): ?>
            <div class="ts-alert ts-alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= $succes ?></div>
        <?php endif; ?>
        <div class="ts-card">
            <div class="table-responsive">
                <table class="ts-table">
                    <thead><tr><th>#</th><th>Client</th><th>Total</th><th>Adresse</th><th>Statut</th><th>Date</th><th>Modifier statut</th></tr></thead>
                    <tbody>
                        <?php foreach ($commandes as $c): ?>
                        <tr>
                            <td style="color:#a78bfa;font-weight:600;">#<?= $c['id'] ?></td>
                            <td>
                                <div style="color:#fff;font-weight:600;"><?= htmlspecialchars($c['client']) ?></div>
                                <div style="color:rgba(255,255,255,0.4);font-size:0.8rem;"><?= htmlspecialchars($c['email']) ?></div>
                            </td>
                            <td style="color:#fff;font-weight:700;"><?= number_format($c['total'],2,',','') ?> €</td>
                            <td style="color:rgba(255,255,255,0.5);font-size:0.85rem;"><?= htmlspecialchars(substr($c['adresse_livraison']??'',0,40)) ?></td>
                            <td><span class="ts-badge <?= $colorsStatut[$c['statut']] ?? '' ?>"><?= $labelsStatut[$c['statut']] ?? $c['statut'] ?></span></td>
                            <td style="color:rgba(255,255,255,0.4);"><?= date('d/m/Y H:i',strtotime($c['created_at'])) ?></td>
                            <td>
                                <form method="POST" class="d-flex gap-2 align-items-center">
                                    <input type="hidden" name="commande_id" value="<?= $c['id'] ?>">
                                    <select name="statut" class="ts-form-control" style="width:auto;padding:6px 10px;font-size:0.85rem;">
                                        <?php foreach ($statuts as $s): ?>
                                            <option value="<?= $s ?>" <?= $c['statut']==$s?'selected':'' ?>><?= $labelsStatut[$s] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_statut" class="btn-ts-primary" style="padding:7px 12px;font-size:0.85rem;">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($commandes)): ?>
                        <tr><td colspan="7" style="text-align:center;color:rgba(255,255,255,0.3);padding:30px;">Aucune commande</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>