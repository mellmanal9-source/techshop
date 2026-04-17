<?php
$pageTitle = "Mon Panier – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireConnexion();

$clientId = $_SESSION['utilisateur_id'];
$succes = $erreur = '';

// Ajouter au panier
if (isset($_GET['ajouter'])) {
    $prodId = intval($_GET['ajouter']);
    // Vérifier si déjà dans le panier
    $exist = $pdo->prepare("SELECT id, quantite FROM panier WHERE client_id=? AND produit_id=?");
    $exist->execute([$clientId, $prodId]);
    $item = $exist->fetch();

    if ($item) {
        $pdo->prepare("UPDATE panier SET quantite=quantite+1 WHERE id=?")
            ->execute([$item['id']]);
    } else {
        $pdo->prepare("INSERT INTO panier (client_id, produit_id, quantite) VALUES (?,?,1)")
            ->execute([$clientId, $prodId]);
    }
    $succes = "Produit ajouté au panier !";
}

// Supprimer du panier
if (isset($_GET['supprimer'])) {
    $pdo->prepare("DELETE FROM panier WHERE id=? AND client_id=?")
        ->execute([$_GET['supprimer'], $clientId]);
}

// Modifier quantité
if (isset($_POST['update_qty'])) {
    foreach ($_POST['qty'] as $panId => $qty) {
        $qty = max(1, intval($qty));
        $pdo->prepare("UPDATE panier SET quantite=? WHERE id=? AND client_id=?")
            ->execute([$qty, $panId, $clientId]);
    }
}

// Vider le panier
if (isset($_GET['vider'])) {
    $pdo->prepare("DELETE FROM panier WHERE client_id=?")->execute([$clientId]);
}

// Récupérer le panier
$items = $pdo->prepare("
    SELECT pan.*, p.nom, p.prix, p.prix_promo, p.image, p.stock, m.nom as marque
    FROM panier pan
    JOIN produits p ON p.id = pan.produit_id
    LEFT JOIN marques m ON m.id = p.marque_id
    WHERE pan.client_id = ?
");
$items->execute([$clientId]);
$items = $items->fetchAll();

$total = 0;
foreach ($items as $it) {
    $prix = $it['prix_promo'] ?? $it['prix'];
    $total += $prix * $it['quantite'];
}

$nbPanier = array_sum(array_column($items, 'quantite'));
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<nav class="main-navbar">
    <a href="<?= SITE_URL ?>/client/index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <div class="ms-4 d-flex gap-2">
        <a href="index.php" class="nav-link-item">Catalogue</a>
    </div>
    <div class="ms-auto d-flex align-items-center gap-3">
        <span style="color:rgba(255,255,255,0.6);font-size:0.9rem;">👤 <?= htmlspecialchars($_SESSION['prenom']) ?></span>
        <a href="panier.php" class="nav-link-item active" style="position:relative;">
            <i class="fas fa-shopping-cart"></i>
            <?php if ($nbPanier > 0): ?><span class="cart-badge"><?= $nbPanier ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</nav>

<div class="container py-4">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-shopping-cart me-2" style="color:#a78bfa;"></i>Mon Panier</h1>
        <p class="page-subtitle"><?= $nbPanier ?> article(s) dans votre panier</p>
    </div>

    <?php if ($succes): ?>
        <div class="ts-alert ts-alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= $succes ?></div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <div style="text-align:center;padding:80px 20px;">
            <div style="font-size:4rem;margin-bottom:16px;">🛒</div>
            <h3 style="color:#fff;font-weight:700;">Votre panier est vide</h3>
            <p style="color:rgba(255,255,255,0.4);">Parcourez notre catalogue et ajoutez des produits</p>
            <a href="index.php" class="btn-ts-primary" style="margin-top:16px;">
                <i class="fas fa-arrow-left"></i> Retour au catalogue
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <form method="POST">
                    <?php foreach ($items as $it): ?>
                    <?php $prix = $it['prix_promo'] ?? $it['prix']; ?>
                    <div class="cart-item">
                        <?php if ($it['image']): ?>
                            <img class="cart-item-img" src="<?= SITE_URL ?>/uploads/produits/<?= $it['image'] ?>" alt="">
                        <?php else: ?>
                            <div class="cart-item-img" style="display:flex;align-items:center;justify-content:center;background:rgba(124,58,237,0.1);color:rgba(124,58,237,0.5);font-size:1.5rem;">
                                <i class="fas fa-laptop"></i>
                            </div>
                        <?php endif; ?>

                        <div style="flex:1;">
                            <div style="color:rgba(255,255,255,0.5);font-size:0.75rem;"><?= htmlspecialchars($it['marque'] ?? '') ?></div>
                            <div style="color:#fff;font-weight:600;margin-bottom:4px;"><?= htmlspecialchars($it['nom']) ?></div>
                            <div style="color:#a78bfa;font-weight:700;"><?= number_format($prix,2,',','') ?> €</div>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <input type="number"
                                   name="qty[<?= $it['id'] ?>]"
                                   value="<?= $it['quantite'] ?>"
                                   min="1"
                                   max="<?= $it['stock'] ?>"
                                   class="ts-form-control"
                                   style="width:70px;text-align:center;">
                        </div>

                        <div style="color:#a78bfa;font-weight:700;min-width:80px;text-align:right;">
                            <?= number_format($prix * $it['quantite'], 2, ',', '') ?> €
                        </div>

                        <a href="?supprimer=<?= $it['id'] ?>" class="btn-ts-danger" style="padding:8px 10px;">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                    <?php endforeach; ?>

                    <div class="d-flex justify-content-between mt-3">
                        <a href="?vider=1" class="btn-ts-danger" onclick="return confirm('Vider le panier ?')">
                            <i class="fas fa-trash-alt"></i> Vider le panier
                        </a>
                        <button type="submit" name="update_qty" class="btn-ts-edit">
                            <i class="fas fa-sync-alt"></i> Mettre à jour
                        </button>
                    </div>
                </form>
            </div>

            <div class="col-lg-4">
                <div class="order-summary">
                    <h5 style="color:#fff;font-weight:700;margin-bottom:20px;">Récapitulatif</h5>

                    <?php foreach ($items as $it): ?>
                    <?php $prix = $it['prix_promo'] ?? $it['prix']; ?>
                    <div class="d-flex justify-content-between mb-2" style="font-size:0.85rem;">
                        <span style="color:rgba(255,255,255,0.6);"><?= htmlspecialchars(substr($it['nom'],0,25)) ?>... x<?= $it['quantite'] ?></span>
                        <span style="color:#fff;"><?= number_format($prix * $it['quantite'], 2, ',', '') ?> €</span>
                    </div>
                    <?php endforeach; ?>

                    <hr style="border-color:rgba(255,255,255,0.1);margin:16px 0;">

                    <div class="d-flex justify-content-between mb-3">
                        <span style="color:#fff;font-weight:700;font-size:1.1rem;">Total</span>
                        <span style="color:#a78bfa;font-weight:800;font-size:1.3rem;"><?= number_format($total,2,',','') ?> €</span>
                    </div>

                    <a href="commande.php" class="btn-ts-primary" style="width:100%;justify-content:center;padding:14px;">
                        <i class="fas fa-credit-card me-2"></i>Passer la commande
                    </a>

                    <a href="index.php" style="display:block;text-align:center;color:rgba(255,255,255,0.4);font-size:0.85rem;margin-top:14px;text-decoration:none;">
                        ← Continuer mes achats
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>