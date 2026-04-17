<?php
// ================================================
// FICHIER : gerant/produits.php
// RÔLE    : CRUD complet des produits pour le gérant
// ================================================
$pageTitle = "Mes Produits – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('gerant');

$gid = $_SESSION['utilisateur_id'];
$succes = $erreur = '';

// Fonction upload image
function uploadImage($file, $dossier = 'produits') {
    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/techshop/uploads/' . $dossier . '/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed)) return null;
    $filename = uniqid() . '_' . time() . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        return $filename;
    }
    return null;
}

// AJOUTER un produit
if (isset($_POST['ajouter'])) {
    $nom      = trim($_POST['nom']);
    $desc     = trim($_POST['description']);
    $prix     = floatval($_POST['prix']);
    $stock    = intval($_POST['stock']);
    $marque   = intval($_POST['marque_id']);
    $categorie= intval($_POST['categorie_id']);
    $image    = null;

    if (!empty($_FILES['image']['name'])) {
        $image = uploadImage($_FILES['image']);
    }

    if (empty($nom) || $prix <= 0) {
        $erreur = "Le nom et le prix sont obligatoires.";
    } else {
        $pdo->prepare("INSERT INTO produits (nom, description, prix, stock, marque_id, categorie_id, gerant_id, image)
                       VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$nom, $desc, $prix, $stock, $marque ?: null, $categorie ?: null, $gid, $image]);
        $succes = "Produit ajouté avec succès !";
    }
}

// SUPPRIMER
if (isset($_GET['supprimer'])) {
    $pdo->prepare("DELETE FROM produits WHERE id=? AND gerant_id=?")->execute([$_GET['supprimer'], $gid]);
    $succes = "Produit supprimé.";
}

// MODIFIER
if (isset($_POST['modifier'])) {
    $id    = intval($_POST['id']);
    $nom   = trim($_POST['nom']);
    $desc  = trim($_POST['description']);
    $prix  = floatval($_POST['prix']);
    $stock = intval($_POST['stock']);
    $marque = intval($_POST['marque_id']);
    $categorie = intval($_POST['categorie_id']);

    $imgUpdate = "";
    $params = [$nom, $desc, $prix, $stock, $marque ?: null, $categorie ?: null];

    if (!empty($_FILES['image']['name'])) {
        $img = uploadImage($_FILES['image']);
        if ($img) { $imgUpdate = ", image=?"; $params[] = $img; }
    }

    $params[] = $id;
    $params[] = $gid;
    $pdo->prepare("UPDATE produits SET nom=?, description=?, prix=?, stock=?, marque_id=?, categorie_id=? $imgUpdate WHERE id=? AND gerant_id=?")
        ->execute($params);
    $succes = "Produit modifié avec succès !";
}

// Charger produit pour édition
$produitEdit = null;
if (isset($_GET['editer'])) {
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id=? AND gerant_id=?");
    $stmt->execute([$_GET['editer'], $gid]);
    $produitEdit = $stmt->fetch();
}

// Listes
$produits  = $pdo->prepare("SELECT p.*, m.nom as marque, cat.nom as categorie FROM produits p LEFT JOIN marques m ON m.id=p.marque_id LEFT JOIN categories cat ON cat.id=p.categorie_id WHERE p.gerant_id=? ORDER BY p.created_at DESC");
$produits->execute([$gid]);
$produits  = $produits->fetchAll();

$marques    = $pdo->query("SELECT * FROM marques ORDER BY nom")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<nav class="main-navbar">
    <a href="index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <span style="color:rgba(255,255,255,0.3);margin:0 12px">|</span>
    <span style="color:#fbbf24;font-size:0.85rem;font-weight:600;">GÉRANT</span>
    <div class="ms-auto">
        <a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;">
            <i class="fas fa-sign-out-alt"></i> Déconnexion
        </a>
    </div>
</nav>

<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-section-title">Mon espace</div>
        <a href="index.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Dashboard</a>
        <a href="produits.php" class="sidebar-link active"><i class="fas fa-box"></i> Mes Produits</a>
        <a href="stocks.php" class="sidebar-link"><i class="fas fa-warehouse"></i> Stocks</a>
        <a href="promotions.php" class="sidebar-link"><i class="fas fa-percent"></i> Promotions</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Commandes</a>
    </aside>

    <main class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1 class="page-title">Mes Produits</h1>
                <p class="page-subtitle"><?= count($produits) ?> produit(s) dans votre catalogue</p>
            </div>
            <button class="btn-ts-primary" data-bs-toggle="modal" data-bs-target="#modalAjout">
                <i class="fas fa-plus"></i> Nouveau Produit
            </button>
        </div>

        <?php if ($succes): ?>
            <div class="ts-alert ts-alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($succes) ?></div>
        <?php endif; ?>
        <?php if ($erreur): ?>
            <div class="ts-alert ts-alert-error mb-3"><i class="fas fa-times-circle me-2"></i><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <div class="ts-card">
            <div class="table-responsive">
                <table class="ts-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Nom du produit</th>
                            <th>Marque</th>
                            <th>Catégorie</th>
                            <th>Prix</th>
                            <th>Stock</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produits as $p): ?>
                        <tr>
                            <td>
                                <?php if ($p['image']): ?>
                                    <img src="<?= SITE_URL ?>/uploads/produits/<?= $p['image'] ?>"
                                         style="width:50px;height:50px;border-radius:8px;object-fit:cover;">
                                <?php else: ?>
                                    <div style="width:50px;height:50px;border-radius:8px;background:rgba(124,58,237,0.1);display:flex;align-items:center;justify-content:center;color:rgba(124,58,237,0.5);">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight:600;color:#fff;"><?= htmlspecialchars($p['nom']) ?></td>
                            <td style="color:rgba(255,255,255,0.5);"><?= htmlspecialchars($p['marque'] ?? '–') ?></td>
                            <td style="color:rgba(255,255,255,0.5);"><?= htmlspecialchars($p['categorie'] ?? '–') ?></td>
                            <td style="color:#a78bfa;font-weight:700;"><?= number_format($p['prix'],2,',','') ?> €</td>
                            <td>
                                <?php if ($p['stock'] <= 0): ?>
                                    <span class="stock-out">0 - Épuisé</span>
                                <?php elseif ($p['stock'] <= 5): ?>
                                    <span class="stock-low"><?= $p['stock'] ?> ⚠️</span>
                                <?php else: ?>
                                    <span style="color:#34d399;"><?= $p['stock'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="ts-badge <?= $p['actif'] ? 'badge-actif' : 'badge-inactif' ?>"><?= $p['actif'] ? 'Actif' : 'Inactif' ?></span></td>
                            <td>
                                <a href="?editer=<?= $p['id'] ?>" class="btn-ts-edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?supprimer=<?= $p['id'] ?>"
                                   class="btn-ts-danger"
                                   onclick="return confirm('Supprimer ce produit ?')"
                                   style="margin-left:6px;">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($produits)): ?>
                        <tr><td colspan="8" style="text-align:center;color:rgba(255,255,255,0.3);padding:30px;">Aucun produit pour l'instant</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Modal Ajouter Produit -->
<div class="modal fade ts-modal" id="modalAjout" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2" style="color:#a78bfa;"></i>Nouveau Produit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="ts-label">Nom du produit *</label>
                            <input type="text" name="nom" class="ts-form-control" placeholder="Ex: MacBook Pro 14 pouces" required>
                        </div>
                        <div class="col-md-6">
                            <label class="ts-label">Marque</label>
                            <select name="marque_id" class="ts-form-control">
                                <option value="">– Sélectionner –</option>
                                <?php foreach ($marques as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="ts-label">Catégorie</label>
                            <select name="categorie_id" class="ts-form-control">
                                <option value="">– Sélectionner –</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="ts-label">Prix (€) *</label>
                            <input type="number" name="prix" class="ts-form-control" step="0.01" min="0" placeholder="0.00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="ts-label">Stock initial</label>
                            <input type="number" name="stock" class="ts-form-control" min="0" value="0">
                        </div>
                        <div class="col-12">
                            <label class="ts-label">Description</label>
                            <textarea name="description" class="ts-form-control" rows="3" placeholder="Description du produit..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="ts-label">Image du produit</label>
                            <input type="file" name="image" class="ts-form-control" accept="image/*">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-ts-danger" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="ajouter" class="btn-ts-primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Modifier (si produit en édition) -->
<?php if ($produitEdit): ?>
<div class="modal fade ts-modal show" id="modalModif" tabindex="-1" style="display:block;background:rgba(0,0,0,0.7);">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2" style="color:#fbbf24;"></i>Modifier le Produit</h5>
                <a href="produits.php" class="btn-close"></a>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $produitEdit['id'] ?>">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="ts-label">Nom *</label>
                            <input type="text" name="nom" class="ts-form-control" value="<?= htmlspecialchars($produitEdit['nom']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="ts-label">Marque</label>
                            <select name="marque_id" class="ts-form-control">
                                <option value="">– Sélectionner –</option>
                                <?php foreach ($marques as $m): ?>
                                    <option value="<?= $m['id'] ?>" <?= $produitEdit['marque_id']==$m['id']?'selected':'' ?>>
                                        <?= htmlspecialchars($m['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="ts-label">Catégorie</label>
                            <select name="categorie_id" class="ts-form-control">
                                <option value="">– Sélectionner –</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $produitEdit['categorie_id']==$c['id']?'selected':'' ?>>
                                        <?= htmlspecialchars($c['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="ts-label">Prix (€) *</label>
                            <input type="number" name="prix" class="ts-form-control" step="0.01" value="<?= $produitEdit['prix'] ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="ts-label">Stock</label>
                            <input type="number" name="stock" class="ts-form-control" value="<?= $produitEdit['stock'] ?>">
                        </div>
                        <div class="col-12">
                            <label class="ts-label">Description</label>
                            <textarea name="description" class="ts-form-control" rows="3"><?= htmlspecialchars($produitEdit['description']) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="ts-label">Nouvelle image (optionnel)</label>
                            <input type="file" name="image" class="ts-form-control" accept="image/*">
                            <?php if ($produitEdit['image']): ?>
                                <img src="<?= SITE_URL ?>/uploads/produits/<?= $produitEdit['image'] ?>"
                                     style="margin-top:8px;height:60px;border-radius:8px;">
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="produits.php" class="btn-ts-danger">Annuler</a>
                    <button type="submit" name="modifier" class="btn-ts-primary">
                        <i class="fas fa-save"></i> Sauvegarder
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>