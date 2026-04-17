<?php
// ================================================
// FICHIER : client/produit.php
// RÔLE    : Page détail d'un produit
// ================================================
ini_set('display_errors', 1);
error_reporting(E_ALL);

$pageTitle = "Détail Produit – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireConnexion();

$clientId = $_SESSION['utilisateur_id'];
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Récupérer le produit
$stmt = $pdo->prepare("
    SELECT p.*,
           m.nom  AS marque_nom,
           c.nom  AS categorie_nom,
           CONCAT(u.prenom,' ',u.nom) AS gerant_nom
    FROM produits p
    LEFT JOIN marques m    ON m.id = p.marque_id
    LEFT JOIN categories c ON c.id = p.categorie_id
    LEFT JOIN utilisateurs u ON u.id = p.gerant_id
    WHERE p.id = ? AND p.actif = 1
");
$stmt->execute([$id]);
$produit = $stmt->fetch();

if (!$produit) {
    header('Location: index.php?erreur=produit_introuvable');
    exit;
}

// Avis du produit
$avis = $pdo->prepare("
    SELECT a.*, CONCAT(u.prenom,' ',u.nom) AS auteur
    FROM avis a
    JOIN utilisateurs u ON u.id = a.client_id
    WHERE a.produit_id = ? AND a.visible = 1
    ORDER BY a.created_at DESC
");
$avis->execute([$id]);
$avis = $avis->fetchAll();

$noteAvg = 0;
if (!empty($avis)) {
    $noteAvg = round(array_sum(array_column($avis, 'note')) / count($avis), 1);
}

// Produits similaires
$similaires = $pdo->prepare("
    SELECT p.*, m.nom AS marque_nom
    FROM produits p
    LEFT JOIN marques m ON m.id = p.marque_id
    WHERE p.categorie_id = ? AND p.id != ? AND p.actif = 1 AND p.stock > 0
    LIMIT 4
");
$similaires->execute([$produit['categorie_id'], $id]);
$similaires = $similaires->fetchAll();

// Nb articles panier
$nbPanier = $pdo->prepare("SELECT COALESCE(SUM(quantite),0) FROM panier WHERE client_id=?");
$nbPanier->execute([$clientId]);
$nbPanier = $nbPanier->fetchColumn();

// Prix affiché
$prixAffiche = $produit['prix_promo'] ?? $produit['prix'];
$reduction   = $produit['prix_promo']
    ? round((($produit['prix'] - $produit['prix_promo']) / $produit['prix']) * 100)
    : 0;
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<!-- Navbar -->
<nav class="main-navbar">
    <a href="<?= SITE_URL ?>/client/index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <div class="ms-4 d-flex gap-2">
        <a href="index.php" class="nav-link-item">Catalogue</a>
    </div>
    <div class="ms-auto d-flex align-items-center gap-3">
        <span style="color:rgba(255,255,255,0.6);font-size:0.9rem;">
            👤 <?= htmlspecialchars($_SESSION['prenom']) ?>
        </span>
        <a href="panier.php" class="nav-link-item" style="position:relative;">
            <i class="fas fa-shopping-cart"></i>
            <?php if ($nbPanier > 0): ?>
                <span class="cart-badge"><?= $nbPanier ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger"
           style="padding:7px 14px;font-size:0.85rem;">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</nav>

<div class="container py-5">

    <!-- Fil d'Ariane -->
    <nav style="margin-bottom:28px;">
        <span style="color:rgba(255,255,255,0.35);font-size:0.85rem;">
            <a href="index.php" style="color:#a78bfa;text-decoration:none;">Catalogue</a>
            <span style="margin:0 8px;">›</span>
            <?php if ($produit['categorie_nom']): ?>
                <a href="index.php?categorie=<?= $produit['categorie_id'] ?>"
                   style="color:#a78bfa;text-decoration:none;">
                    <?= htmlspecialchars($produit['categorie_nom']) ?>
                </a>
                <span style="margin:0 8px;">›</span>
            <?php endif; ?>
            <span style="color:rgba(255,255,255,0.6);"><?= htmlspecialchars($produit['nom']) ?></span>
        </span>
    </nav>

    <!-- Détail produit -->
    <div class="row g-5 mb-5">

        <!-- Image -->
        <div class="col-md-5">
            <div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);
                        border-radius:24px;padding:30px;text-align:center;position:relative;">
                <?php if ($reduction > 0): ?>
                    <div class="promo-badge">-<?= $reduction ?>%</div>
                <?php endif; ?>

                <?php
                $imgSrc = '';
                if ($produit['image']) {
                    if (str_starts_with($produit['image'], 'http')) {
                        $imgSrc = $produit['image'];
                    } else {
                        $imgSrc = SITE_URL . '/uploads/produits/' . $produit['image'];
                    }
                }
                ?>

                <?php if ($imgSrc): ?>
                    <img src="<?= $imgSrc ?>"
                         alt="<?= htmlspecialchars($produit['nom']) ?>"
                         style="max-width:100%;max-height:380px;object-fit:contain;border-radius:12px;">
                <?php else: ?>
                    <div style="height:380px;display:flex;align-items:center;justify-content:center;
                                flex-direction:column;gap:12px;">
                        <i class="fas fa-laptop" style="font-size:5rem;color:rgba(124,58,237,0.3);"></i>
                        <span style="color:rgba(255,255,255,0.3);font-size:0.85rem;">Pas d'image disponible</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Infos produit -->
        <div class="col-md-7">
            <div style="padding:10px 0;">

                <!-- Badges -->
                <div class="d-flex gap-2 flex-wrap mb-3">
                    <?php if ($produit['marque_nom']): ?>
                        <span class="ts-badge" style="background:rgba(124,58,237,0.15);color:#a78bfa;font-size:0.85rem;">
                            <?= htmlspecialchars($produit['marque_nom']) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($produit['categorie_nom']): ?>
                        <span class="ts-badge badge-client">
                            <?= htmlspecialchars($produit['categorie_nom']) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($produit['prix_promo']): ?>
                        <span class="ts-badge badge-promo">
                            <i class="fas fa-tag me-1"></i>PROMO
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Nom -->
                <h1 style="color:#fff;font-weight:800;font-size:1.8rem;line-height:1.2;margin-bottom:16px;">
                    <?= htmlspecialchars($produit['nom']) ?>
                </h1>

                <!-- Note moyenne -->
                <?php if (!empty($avis)): ?>
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="stars">
                        <?php for ($i=1; $i<=5; $i++): ?>
                            <span class="<?= $i <= $noteAvg ? '' : 'star-empty' ?>">★</span>
                        <?php endfor; ?>
                    </div>
                    <span style="color:rgba(255,255,255,0.5);font-size:0.9rem;">
                        <?= $noteAvg ?>/5 (<?= count($avis) ?> avis)
                    </span>
                </div>
                <?php endif; ?>

                <!-- Prix -->
                <div class="mb-4">
                    <span style="font-size:2.2rem;font-weight:900;color:#a78bfa;">
                        <?= number_format($prixAffiche, 2, ',', ' ') ?> €
                    </span>
                    <?php if ($produit['prix_promo']): ?>
                        <span style="font-size:1.1rem;text-decoration:line-through;
                                     color:rgba(255,255,255,0.3);margin-left:12px;">
                            <?= number_format($produit['prix'], 2, ',', ' ') ?> €
                        </span>
                        <span style="background:rgba(239,68,68,0.2);color:#f87171;font-size:0.85rem;
                                     padding:4px 10px;border-radius:20px;margin-left:8px;font-weight:700;">
                            Vous économisez <?= number_format($produit['prix'] - $produit['prix_promo'], 2, ',', ' ') ?> €
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Description -->
                <?php if ($produit['description']): ?>
                <div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07);
                            border-radius:14px;padding:20px;margin-bottom:24px;">
                    <p style="color:rgba(255,255,255,0.7);font-size:0.95rem;line-height:1.7;margin:0;">
                        <?= nl2br(htmlspecialchars($produit['description'])) ?>
                    </p>
                </div>
                <?php endif; ?>

                <!-- Stock -->
                <div class="mb-4">
                    <?php if ($produit['stock'] <= 0): ?>
                        <span class="ts-badge" style="background:rgba(239,68,68,0.15);color:#f87171;font-size:0.9rem;padding:8px 16px;">
                            <i class="fas fa-times-circle me-2"></i>Rupture de stock
                        </span>
                    <?php elseif ($produit['stock'] <= 5): ?>
                        <span class="ts-badge" style="background:rgba(245,158,11,0.15);color:#fbbf24;font-size:0.9rem;padding:8px 16px;">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Plus que <?= $produit['stock'] ?> en stock — Dépêchez-vous !
                        </span>
                    <?php else: ?>
                        <span class="ts-badge" style="background:rgba(16,185,129,0.15);color:#34d399;font-size:0.9rem;padding:8px 16px;">
                            <i class="fas fa-check-circle me-2"></i>En stock (<?= $produit['stock'] ?> disponibles)
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Boutons d'action -->
                <div class="d-flex gap-3 flex-wrap">
                    <?php if ($produit['stock'] > 0): ?>
                        <a href="panier.php?ajouter=<?= $produit['id'] ?>"
                           class="btn-ts-primary"
                           style="padding:14px 28px;font-size:1rem;">
                            <i class="fas fa-cart-plus me-2"></i>Ajouter au panier
                        </a>
                        <a href="panier.php?ajouter=<?= $produit['id'] ?>&redirect=commande"
                           class="btn-ts-edit"
                           style="padding:14px 28px;font-size:1rem;">
                            <i class="fas fa-bolt me-2"></i>Commander maintenant
                        </a>
                    <?php else: ?>
                        <button disabled
                                style="background:rgba(107,114,128,0.2);border:1px solid rgba(107,114,128,0.3);
                                       color:#6b7280;padding:14px 28px;border-radius:12px;font-size:1rem;cursor:not-allowed;">
                            <i class="fas fa-ban me-2"></i>Indisponible
                        </button>
                    <?php endif; ?>

                    <a href="index.php"
                       style="padding:14px 20px;border-radius:12px;border:1px solid rgba(255,255,255,0.1);
                              color:rgba(255,255,255,0.5);text-decoration:none;font-size:0.9rem;
                              display:inline-flex;align-items:center;gap:8px;transition:all 0.2s;"
                       onmouseover="this.style.borderColor='rgba(255,255,255,0.25)';this.style.color='#fff'"
                       onmouseout="this.style.borderColor='rgba(255,255,255,0.1)';this.style.color='rgba(255,255,255,0.5)'">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Section Avis -->
    <div class="ts-card mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 style="color:#fff;font-weight:800;margin:0;">
                <i class="fas fa-star me-2" style="color:#fbbf24;"></i>
                Avis Clients
                <?php if (!empty($avis)): ?>
                    <span style="font-size:1rem;color:rgba(255,255,255,0.4);font-weight:400;">
                        (<?= count($avis) ?> avis — Moyenne : <?= $noteAvg ?>/5)
                    </span>
                <?php endif; ?>
            </h3>
            <a href="avis.php" class="btn-ts-primary" style="padding:9px 18px;font-size:0.85rem;">
                <i class="fas fa-pen me-1"></i> Laisser un avis
            </a>
        </div>

        <?php if (empty($avis)): ?>
            <div style="text-align:center;padding:40px;color:rgba(255,255,255,0.3);">
                <i class="fas fa-comment-slash" style="font-size:2.5rem;margin-bottom:12px;display:block;"></i>
                Aucun avis pour l'instant. Soyez le premier à donner votre avis !
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($avis as $av): ?>
                <div class="col-md-6">
                    <div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07);
                                border-radius:14px;padding:18px;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <span style="color:#fff;font-weight:600;font-size:0.95rem;">
                                    <?= htmlspecialchars($av['auteur']) ?>
                                </span>
                            </div>
                            <div class="stars" style="font-size:1rem;">
                                <?php for ($i=1; $i<=5; $i++): ?>
                                    <span class="<?= $i <= $av['note'] ? '' : 'star-empty' ?>">★</span>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <p style="color:rgba(255,255,255,0.65);font-size:0.9rem;margin:0 0 8px;">
                            <?= htmlspecialchars($av['commentaire']) ?>
                        </p>
                        <span style="color:rgba(255,255,255,0.3);font-size:0.78rem;">
                            <?= date('d/m/Y', strtotime($av['created_at'])) ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Produits similaires -->
    <?php if (!empty($similaires)): ?>
    <div>
        <h3 style="color:#fff;font-weight:800;margin-bottom:24px;">
            <i class="fas fa-th-large me-2" style="color:#a78bfa;"></i>Produits similaires
        </h3>
        <div class="row g-3">
            <?php foreach ($similaires as $s): ?>
            <?php
            $sImg = '';
            if ($s['image']) {
                $sImg = str_starts_with($s['image'], 'http')
                    ? $s['image']
                    : SITE_URL . '/uploads/produits/' . $s['image'];
            }
            $sPrix = $s['prix_promo'] ?? $s['prix'];
            ?>
            <div class="col-sm-6 col-lg-3">
                <div class="product-card h-100">
                    <?php if ($sImg): ?>
                        <img class="product-img" src="<?= $sImg ?>" alt="<?= htmlspecialchars($s['nom']) ?>">
                    <?php else: ?>
                        <div class="product-img-placeholder"><i class="fas fa-laptop"></i></div>
                    <?php endif; ?>
                    <div class="product-body">
                        <div class="product-brand"><?= htmlspecialchars($s['marque_nom'] ?? '') ?></div>
                        <div class="product-name"><?= htmlspecialchars($s['nom']) ?></div>
                        <div class="product-price"><?= number_format($sPrix,2,',','') ?> €</div>
                        <div class="d-flex gap-2 mt-3">
                            <a href="produit.php?id=<?= $s['id'] ?>" class="btn-ts-primary"
                               style="flex:1;justify-content:center;padding:9px;">
                                <i class="fas fa-eye"></i> Voir
                            </a>
                            <a href="panier.php?ajouter=<?= $s['id'] ?>" class="btn-ts-edit"
                               style="padding:9px 12px;">
                                <i class="fas fa-cart-plus"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>