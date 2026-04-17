<?php
$pageTitle = "Mes Commandes – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('gerant');
$gid = $_SESSION['utilisateur_id'];

$commandes = $pdo->prepare("
    SELECT DISTINCT c.*, CONCAT(u.prenom,' ',u.nom) as client
    FROM commandes c
    JOIN commande_details cd ON cd.commande_id=c.id
    JOIN produits p ON p.id=cd.produit_id
    JOIN utilisateurs u ON u.id=c.client_id
    WHERE p.gerant_id=?
    ORDER BY c.created_at DESC
");
$commandes->execute([$gid]);
$commandes = $commandes->fetchAll();

$labelsStatut = ['en_attente'=>'En attente','confirmee'=>'Confirmée','expediee'=>'Expédiée','livree'=>'Livrée','annulee'=>'Annulée'];
$colorsStatut = ['en_attente'=>'badge-gerant','confirmee'=>'badge-client','expediee'=>'badge-admin','livree'=>'badge-actif','annulee'=>'badge-inactif'];
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>
<nav class="main-navbar">
    <a href="index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <span style="color:rgba(255,255,255,0.3);margin:0 12px">|</span>
    <span style="color:#fbbf24;font-size:0.85rem;font-weight:600;">GÉRANT</span>
    <div class="ms-auto"><a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;"><i class="fas fa-sign-out-alt"></i></a></div>
</nav>
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-section-title">Mon espace</div>
        <a href="index.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Dashboard</a>
        <a href="produits.php" class="sidebar-link"><i class="fas fa-box"></i> Mes Produits</a>
        <a href="stocks.php" class="sidebar-link"><i class="fas fa-warehouse"></i> Stocks</a>
        <a href="promotions.php" class="sidebar-link"><i class="fas fa-percent"></i> Promotions</a>
        <a href="commandes.php" class="sidebar-link active"><i class="fas fa-shopping-bag"></i> Commandes</a>
    </aside>
    <main class="main-content">
        <div class="page-header"><h1 class="page-title">Commandes liées à mes produits</h1><p class="page-subtitle"><?= count($commandes) ?> commande(s)</p></div>
        <div class="ts-card">
            <div class="table-responsive">
                <table class="ts-table">
                    <thead><tr><th>#</th><th>Client</th><th>Total</th><th>Statut</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($commandes as $c): ?>
                        <tr>
                            <td style="color:#a78bfa;font-weight:600;">#<?= $c['id'] ?></td>
                            <td style="color:#fff;"><?= htmlspecialchars($c['client']) ?></td>
                            <td style="font-weight:700;color:#fff;"><?= number_format($c['total'],2,',','') ?> €</td>
                            <td><span class="ts-badge <?= $colorsStatut[$c['statut']] ?? '' ?>"><?= $labelsStatut[$c['statut']] ?? $c['statut'] ?></span></td>
                            <td style="color:rgba(255,255,255,0.4);"><?= date('d/m/Y',strtotime($c['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($commandes)): ?>
                        <tr><td colspan="5" style="text-align:center;color:rgba(255,255,255,0.3);padding:30px;">Aucune commande liée à vos produits</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>