<?php
// ================================================
// FICHIER : client/index.php
// RÔLE    : Catalogue produits — version corrigée
// ================================================
ini_set('display_errors', 1);
error_reporting(E_ALL);

$pageTitle = "Catalogue – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireConnexion();

$clientId = $_SESSION['utilisateur_id'];

// Filtres
$recherche = trim($_GET['q'] ?? '');
$catId     = intval($_GET['categorie'] ?? 0);
$marqueId  = intval($_GET['marque'] ?? 0);

// Requête produits
$sql    = "SELECT p.*, m.nom AS marque_nom, cat.nom AS cat_nom
           FROM produits p
           LEFT JOIN marques m ON m.id = p.marque_id
           LEFT JOIN categories cat ON cat.id = p.categorie_id
           WHERE p.actif = 1 AND p.stock > 0";
$params = [];

if ($recherche) {
    $sql     .= " AND (p.nom LIKE ? OR p.description LIKE ?)";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
}
if ($catId)    { $sql .= " AND p.categorie_id = ?"; $params[] = $catId; }
if ($marqueId) { $sql .= " AND p.marque_id = ?";    $params[] = $marqueId; }
$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
$marques    = $pdo->query("SELECT * FROM marques ORDER BY nom")->fetchAll();

// Nb articles panier
$nbPanierStmt = $pdo->prepare("SELECT COALESCE(SUM(quantite),0) FROM panier WHERE client_id=?");
$nbPanierStmt->execute([$clientId]);
$nbPanier = $nbPanierStmt->fetchColumn();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<!-- Navbar client -->
<nav class="main-navbar">
    <a href="<?= SITE_URL ?>/client/index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <div class="ms-4 d-flex gap-2">
        <a href="index.php" class="nav-link-item active">Catalogue</a>
        <a href="avis.php" class="nav-link-item">Mes Avis</a>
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

<div class="container-fluid py-4 px-4">

    <!-- Barre de recherche -->
    <div class="row mb-4">
        <div class="col-md-8 mx-auto">
            <form method="GET" action="">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q"
                           value="<?= htmlspecialchars($recherche) ?>"
                           placeholder="Rechercher un produit, une marque..."
                           style="font-size:1rem;padding:14px 18px 14px 48px;">
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        <!-- Sidebar filtres -->
        <div class="col-md-3 col-lg-2">
            <div class="ts-card mb-3">
                <h6 style="color:#a78bfa;font-weight:700;text-transform:uppercase;
                           font-size:0.75rem;letter-spacing:1px;margin-bottom:12px;">
                    Catégories
                </h6>
                <a href="?" class="sidebar-link <?= !$catId ? 'active' : '' ?>"
                   style="padding:8px 10px;">Toutes</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="?categorie=<?= $cat['id'] ?>&q=<?= urlencode($recherche) ?>"
                       class="sidebar-link <?= $catId==$cat['id'] ? 'active' : '' ?>"
                       style="padding:8px 10px;font-size:0.85rem;">
                        <?= htmlspecialchars($cat['nom']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="ts-card">
                <h6 style="color:#a78bfa;font-weight:700;text-transform:uppercase;
                           font-size:0.75rem;letter-spacing:1px;margin-bottom:12px;">
                    Marques
                </h6>
                <a href="?" class="sidebar-link <?= !$marqueId ? 'active' : '' ?>"
                   style="padding:8px 10px;">Toutes</a>
                <?php foreach ($marques as $m): ?>
                    <a href="?marque=<?= $m['id'] ?>&q=<?= urlencode($recherche) ?>"
                       class="sidebar-link <?= $marqueId==$m['id'] ? 'active' : '' ?>"
                       style="padding:8px 10px;font-size:0.85rem;">
                        <?= htmlspecialchars($m['nom']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Grille produits -->
        <div class="col-md-9 col-lg-10">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p style="color:rgba(255,255,255,0.5);font-size:0.9rem;margin:0;">
                    <?= count($produits) ?> produit(s)
                    <?= $recherche ? ' pour "' . htmlspecialchars($recherche) . '"' : '' ?>
                </p>
            </div>

            <?php if (empty($produits)): ?>
                <div style="text-align:center;padding:80px 20px;">
                    <div style="font-size:4rem;margin-bottom:16px;">🔍</div>
                    <h3 style="color:#fff;font-weight:700;">Aucun produit trouvé</h3>
                    <p style="color:rgba(255,255,255,0.4);">Essayez d'autres filtres</p>
                    <a href="?" class="btn-ts-primary" style="margin-top:12px;">Voir tout</a>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($produits as $p): ?>
                    <?php
                    // Gestion image : URL externe ou fichier local
                    $imgSrc = '';
                    if ($p['image']) {
                        if (str_starts_with($p['image'], 'http')) {
                            $imgSrc = $p['image'];
                        } else {
                            $imgSrc = SITE_URL . '/uploads/produits/' . $p['image'];
                        }
                    }
                    $prixAff = $p['prix_promo'] ?? $p['prix'];
                    $red = $p['prix_promo']
                        ? round((($p['prix'] - $p['prix_promo']) / $p['prix']) * 100)
                        : 0;
                    ?>
                    <div class="col-sm-6 col-lg-4 col-xl-3">
                        <div class="product-card h-100">
                            <?php if ($red > 0): ?>
                                <div class="promo-badge">-<?= $red ?>%</div>
                            <?php endif; ?>

                            <?php if ($imgSrc): ?>
                                <img class="product-img"
                                     src="<?= htmlspecialchars($imgSrc) ?>"
                                     alt="<?= htmlspecialchars($p['nom']) ?>"
                                     onerror="this.parentElement.innerHTML='<div class=\'product-img-placeholder\'><i class=\'fas fa-laptop\'></i></div>'">
                            <?php else: ?>
                                <div class="product-img-placeholder">
                                    <i class="fas fa-laptop"></i>
                                </div>
                            <?php endif; ?>

                            <div class="product-body">
                                <div class="product-brand">
                                    <?= htmlspecialchars($p['marque_nom'] ?? '') ?>
                                </div>
                                <div class="product-name">
                                    <?= htmlspecialchars($p['nom']) ?>
                                </div>

                                <div class="d-flex align-items-center justify-content-between mt-2">
                                    <div>
                                        <?php if ($p['prix_promo']): ?>
                                            <span class="product-price">
                                                <?= number_format($prixAff, 2, ',', '') ?> €
                                            </span>
                                            <span class="product-price-original">
                                                <?= number_format($p['prix'], 2, ',', '') ?> €
                                            </span>
                                        <?php else: ?>
                                            <span class="product-price">
                                                <?= number_format($p['prix'], 2, ',', '') ?> €
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if ($p['stock'] <= 5): ?>
                                    <div class="stock-low mt-1">
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        Plus que <?= $p['stock'] ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex gap-2 mt-3">
                                    <!-- ✅ LIEN CORRIGÉ : produit.php?id= -->
                                    <a href="produit.php?id=<?= $p['id'] ?>"
                                       class="btn-ts-primary"
                                       style="flex:1;justify-content:center;padding:9px;">
                                        <i class="fas fa-eye"></i> Voir
                                    </a>
                                    <a href="panier.php?ajouter=<?= $p['id'] ?>"
                                       class="btn-ts-edit"
                                       style="padding:9px 12px;">
                                        <i class="fas fa-cart-plus"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>