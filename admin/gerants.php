<?php
// ================================================
// FICHIER : admin/gerants.php
// RÔLE    : Gérer les comptes gérants
// ================================================
$pageTitle = "Gestion des Gérants – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('admin');

$succes = $erreur = '';

// Ajouter un gérant
if (isset($_POST['ajouter'])) {
    $nom    = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email  = trim($_POST['email']);
    $mdp    = trim($_POST['mot_de_passe']);

    if (empty($nom) || empty($email) || empty($mdp)) {
        $erreur = "Tous les champs obligatoires doivent être remplis.";
    } else {
        $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $erreur = "Cet email est déjà utilisé.";
        } else {
            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES (?,?,?,?,'gerant')")
                ->execute([$nom, $prenom, $email, $hash]);
            $succes = "Gérant ajouté avec succès !";
        }
    }
}

// Supprimer un gérant
if (isset($_GET['supprimer'])) {
    $pdo->prepare("DELETE FROM utilisateurs WHERE id = ? AND role = 'gerant'")->execute([$_GET['supprimer']]);
    $succes = "Gérant supprimé.";
}

// Activer/Désactiver
if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE utilisateurs SET actif = NOT actif WHERE id = ? AND role = 'gerant'")->execute([$_GET['toggle']]);
    $succes = "Statut modifié.";
}

// Liste des gérants
$gerants = $pdo->query("
    SELECT u.*, COUNT(p.id) as nb_produits
    FROM utilisateurs u
    LEFT JOIN produits p ON p.gerant_id = u.id
    WHERE u.role = 'gerant'
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<nav class="main-navbar">
    <a href="index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <span style="color:rgba(255,255,255,0.3);margin:0 12px">|</span>
    <span style="color:#a78bfa;font-size:0.85rem;font-weight:600;">ADMIN</span>
    <div class="ms-auto d-flex gap-2">
        <a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;">
            <i class="fas fa-sign-out-alt"></i> Déconnexion
        </a>
    </div>
</nav>

<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-section-title">Navigation</div>
        <a href="index.php" class="sidebar-link"><i class="fas fa-chart-pie"></i> Dashboard</a>
        <a href="gerants.php" class="sidebar-link active"><i class="fas fa-user-tie"></i> Gérants</a>
        <a href="catalogue.php" class="sidebar-link"><i class="fas fa-box"></i> Catalogue</a>
        <div class="sidebar-section-title">Contenu</div>
        <a href="avis.php" class="sidebar-link"><i class="fas fa-star"></i> Avis clients</a>
        <a href="commandes.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Commandes</a>
        <div class="sidebar-section-title">Paramètres</div>
        <a href="marques.php" class="sidebar-link"><i class="fas fa-tag"></i> Marques</a>
        <a href="categories.php" class="sidebar-link"><i class="fas fa-th-large"></i> Catégories</a>
    </aside>

    <main class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1 class="page-title">Gestion des Gérants</h1>
                <p class="page-subtitle"><?= count($gerants) ?> gérant(s) enregistré(s)</p>
            </div>
            <button class="btn-ts-primary" data-bs-toggle="modal" data-bs-target="#modalAjout">
                <i class="fas fa-plus"></i> Ajouter un Gérant
            </button>
        </div>

        <?php if ($succes): ?>
            <div class="ts-alert ts-alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($succes) ?></div>
        <?php endif; ?>
        <?php if ($erreur): ?>
            <div class="ts-alert ts-alert-error mb-3"><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <div class="ts-card">
            <div class="table-responsive">
                <table class="ts-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nom complet</th>
                            <th>Email</th>
                            <th>Produits</th>
                            <th>Statut</th>
                            <th>Inscrit le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gerants as $g): ?>
                        <tr>
                            <td><?= $g['id'] ?></td>
                            <td>
                                <div style="font-weight:600;color:#fff;"><?= htmlspecialchars($g['prenom'] . ' ' . $g['nom']) ?></div>
                            </td>
                            <td style="color:rgba(255,255,255,0.6);"><?= htmlspecialchars($g['email']) ?></td>
                            <td>
                                <span class="ts-badge badge-client"><?= $g['nb_produits'] ?> produits</span>
                            </td>
                            <td>
                                <span class="ts-badge <?= $g['actif'] ? 'badge-actif' : 'badge-inactif' ?>">
                                    <?= $g['actif'] ? 'Actif' : 'Inactif' ?>
                                </span>
                            </td>
                            <td style="color:rgba(255,255,255,0.5);"><?= date('d/m/Y', strtotime($g['created_at'])) ?></td>
                            <td>
                                <a href="?toggle=<?= $g['id'] ?>" class="btn-ts-edit" style="margin-right:6px;">
                                    <i class="fas fa-<?= $g['actif'] ? 'ban' : 'check' ?>"></i>
                                    <?= $g['actif'] ? 'Désactiver' : 'Activer' ?>
                                </a>
                                <a href="?supprimer=<?= $g['id'] ?>"
                                   class="btn-ts-danger"
                                   onclick="return confirm('Supprimer ce gérant ?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($gerants)): ?>
                        <tr><td colspan="7" style="text-align:center;color:rgba(255,255,255,0.3);padding:30px;">Aucun gérant enregistré</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Modal Ajouter Gérant -->
<div class="modal fade ts-modal" id="modalAjout" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2" style="color:#a78bfa;"></i>Ajouter un Gérant</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="ts-label">Nom *</label>
                            <input type="text" name="nom" class="ts-form-control" placeholder="Nom" required>
                        </div>
                        <div class="col-6">
                            <label class="ts-label">Prénom</label>
                            <input type="text" name="prenom" class="ts-form-control" placeholder="Prénom">
                        </div>
                        <div class="col-12">
                            <label class="ts-label">Email *</label>
                            <input type="email" name="email" class="ts-form-control" placeholder="email@exemple.com" required>
                        </div>
                        <div class="col-12">
                            <label class="ts-label">Mot de passe *</label>
                            <input type="password" name="mot_de_passe" class="ts-form-control" placeholder="Minimum 6 caractères" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-ts-danger" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="ajouter" class="btn-ts-primary">
                        <i class="fas fa-save"></i> Créer le compte
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>