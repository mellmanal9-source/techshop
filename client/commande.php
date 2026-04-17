<?php
$pageTitle = "Passer Commande – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireConnexion();

$clientId = $_SESSION['utilisateur_id'];

// Récupérer le panier
$items = $pdo->prepare("
    SELECT pan.*, p.nom, p.prix, p.prix_promo, p.stock
    FROM panier pan
    JOIN produits p ON p.id = pan.produit_id
    WHERE pan.client_id = ?
");
$items->execute([$clientId]);
$items = $items->fetchAll();

if (empty($items)) {
    header('Location: panier.php'); exit;
}

$total = 0;
foreach ($items as $it) {
    $prix = $it['prix_promo'] ?? $it['prix'];
    $total += $prix * $it['quantite'];
}

$succes = $erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adresse = trim($_POST['adresse_livraison'] ?? '');
    if (empty($adresse)) {
        $erreur = "Veuillez saisir votre adresse de livraison.";
    } else {
        try {
            $pdo->beginTransaction();

            // Créer la commande
            $pdo->prepare("INSERT INTO commandes (client_id, total, adresse_livraison) VALUES (?,?,?)")
                ->execute([$clientId, $total, $adresse]);
            $cmdId = $pdo->lastInsertId();

            // Insérer les détails
            foreach ($items as $it) {
                $prix = $it['prix_promo'] ?? $it['prix'];

                // Vérifier le stock
                if ($it['stock'] < $it['quantite']) {
                    throw new Exception("Stock insuffisant pour : " . $it['nom']);
                }

                $pdo->prepare("INSERT INTO commande_details (commande_id, produit_id, quantite, prix_unitaire) VALUES (?,?,?,?)")
                    ->execute([$cmdId, $it['produit_id'], $it['quantite'], $prix]);

                // Décrémenter le stock
                $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id=?")
                    ->execute([$it['quantite'], $it['produit_id']]);
            }

            // Vider le panier
            $pdo->prepare("DELETE FROM panier WHERE client_id=?")->execute([$clientId]);

            $pdo->commit();
            $succes = "Commande #$cmdId passée avec succès ! Merci pour votre achat. 🎉";
            $items = [];
            $total = 0;

        } catch (Exception $e) {
            $pdo->rollBack();
            $erreur = $e->getMessage();
        }
    }
}

// Info client
$client = $pdo->prepare("SELECT * FROM utilisateurs WHERE id=?");
$client->execute([$clientId]);
$client = $client->fetch();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<nav class="main-navbar">
    <a href="<?= SITE_URL ?>/client/index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <div class="ms-auto d-flex align-items-center gap-3">
        <span style="color:rgba(255,255,255,0.6);font-size:0.9rem;">👤 <?= htmlspecialchars($_SESSION['prenom']) ?></span>
        <a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</nav>

<div class="container py-4" style="max-width:800px;">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-credit-card me-2" style="color:#a78bfa;"></i>Finaliser la Commande</h1>
    </div>

    <?php if ($succes): ?>
        <div class="ts-card" style="text-align:center;padding:50px;">
            <div style="font-size:4rem;margin-bottom:16px;">✅</div>
            <h2 style="color:#fff;font-weight:800;"><?= htmlspecialchars($succes) ?></h2>
            <p style="color:rgba(255,255,255,0.5);margin-top:10px;">Votre commande est en cours de traitement.</p>
            <a href="index.php" class="btn-ts-primary" style="margin-top:20px;">
                <i class="fas fa-arrow-left"></i> Retour au catalogue
            </a>
        </div>
    <?php elseif ($erreur): ?>
        <div class="ts-alert ts-alert-error mb-3"><i class="fas fa-times-circle me-2"></i><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <?php if (!empty($items)): ?>
    <div class="ts-card mb-4">
        <h5 style="color:#fff;font-weight:700;margin-bottom:16px;">Récapitulatif</h5>
        <?php foreach ($items as $it): ?>
        <?php $prix = $it['prix_promo'] ?? $it['prix']; ?>
        <div class="d-flex justify-content-between align-items-center py-2" style="border-bottom:1px solid rgba(255,255,255,0.05);">
            <span style="color:rgba(255,255,255,0.8);"><?= htmlspecialchars($it['nom']) ?> × <?= $it['quantite'] ?></span>
            <span style="color:#a78bfa;font-weight:700;"><?= number_format($prix * $it['quantite'], 2, ',', '') ?> €</span>
        </div>
        <?php endforeach; ?>
        <div class="d-flex justify-content-between mt-3">
            <span style="color:#fff;font-weight:800;font-size:1.1rem;">Total</span>
            <span style="color:#a78bfa;font-weight:800;font-size:1.4rem;"><?= number_format($total, 2, ',', '') ?> €</span>
        </div>
    </div>

    <div class="ts-card">
        <h5 style="color:#fff;font-weight:700;margin-bottom:20px;">Informations de livraison</h5>
        <form method="POST">
            <div class="mb-3">
                <label class="ts-label">Nom complet</label>
                <input type="text" class="ts-form-control" value="<?= htmlspecialchars($client['prenom'] . ' ' . $client['nom']) ?>" readonly style="opacity:0.6;">
            </div>
            <div class="mb-3">
                <label class="ts-label">Adresse de livraison *</label>
                <textarea name="adresse_livraison" class="ts-form-control" rows="3"
                          placeholder="Numéro, rue, ville, code postal..."
                          required><?= htmlspecialchars($client['adresse'] ?? '') ?></textarea>
            </div>
            <div class="d-flex gap-3 justify-content-between">
                <a href="panier.php" class="btn-ts-danger">
                    <i class="fas fa-arrow-left"></i> Retour au panier
                </a>
                <button type="submit" class="btn-ts-primary" style="padding:13px 28px;">
                    <i class="fas fa-check me-2"></i>Confirmer la commande
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>