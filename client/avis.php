<?php
$pageTitle = "Laisser un Avis – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireConnexion();

$clientId = $_SESSION['utilisateur_id'];
$succes = $erreur = '';

// Soumettre un avis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prodId  = intval($_POST['produit_id']);
    $note    = intval($_POST['note']);
    $comment = trim($_POST['commentaire']);

    if ($note < 1 || $note > 5) {
        $erreur = "La note doit être entre 1 et 5.";
    } elseif (empty($comment)) {
        $erreur = "Le commentaire est obligatoire.";
    } else {
        // Vérifier si déjà un avis
        $exist = $pdo->prepare("SELECT id FROM avis WHERE client_id=? AND produit_id=?");
        $exist->execute([$clientId, $prodId]);
        if ($exist->fetch()) {
            $erreur = "Vous avez déjà laissé un avis pour ce produit.";
        } else {
            $pdo->prepare("INSERT INTO avis (client_id, produit_id, note, commentaire) VALUES (?,?,?,?)")
                ->execute([$clientId, $prodId, $note, $comment]);
            $succes = "Merci pour votre avis ! Il sera visible après validation.";
        }
    }
}

// Produits commandés par ce client (pour l'avis)
$produitsCmds = $pdo->prepare("
    SELECT DISTINCT p.id, p.nom
    FROM commande_details cd
    JOIN commandes c ON c.id = cd.commande_id
    JOIN produits p ON p.id = cd.produit_id
    WHERE c.client_id = ? AND c.statut = 'livree'
");
$produitsCmds->execute([$clientId]);
$produitsCmds = $produitsCmds->fetchAll();

// Mes avis
$mesAvis = $pdo->prepare("
    SELECT a.*, p.nom as produit
    FROM avis a
    JOIN produits p ON p.id = a.produit_id
    WHERE a.client_id = ?
    ORDER BY a.created_at DESC
");
$mesAvis->execute([$clientId]);
$mesAvis = $mesAvis->fetchAll();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<nav class="main-navbar">
    <a href="<?= SITE_URL ?>/client/index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <div class="ms-4 d-flex gap-2">
        <a href="index.php" class="nav-link-item">Catalogue</a>
    </div>
    <div class="ms-auto d-flex align-items-center gap-3">
        <span style="color:rgba(255,255,255,0.6);font-size:0.9rem;">👤 <?= htmlspecialchars($_SESSION['prenom']) ?></span>
        <a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</nav>

<div class="container py-4" style="max-width:700px;">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-star me-2" style="color:#fbbf24;"></i>Mes Avis</h1>
    </div>

    <?php if ($succes): ?>
        <div class="ts-alert ts-alert-success mb-3"><i class="fas fa-check-circle me-2"></i><?= $succes ?></div>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <div class="ts-alert ts-alert-error mb-3"><i class="fas fa-times-circle me-2"></i><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <!-- Formulaire avis -->
    <?php if (!empty($produitsCmds)): ?>
    <div class="ts-card mb-4">
        <h5 style="color:#fff;font-weight:700;margin-bottom:20px;">Laisser un avis</h5>
        <form method="POST">
            <div class="mb-3">
                <label class="ts-label">Produit *</label>
                <select name="produit_id" class="ts-form-control" required>
                    <option value="">– Choisir un produit livré –</option>
                    <?php foreach ($produitsCmds as $pc): ?>
                        <option value="<?= $pc['id'] ?>"><?= htmlspecialchars($pc['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="ts-label">Note *</label>
                <div class="d-flex gap-2" id="starRating">
                    <?php for ($i=1; $i<=5; $i++): ?>
                        <label style="cursor:pointer;font-size:1.8rem;color:rgba(255,255,255,0.2);transition:color 0.2s;"
                               data-star="<?= $i ?>"
                               onmouseover="highlightStars(<?= $i ?>)"
                               onmouseout="resetStars()"
                               onclick="selectStar(<?= $i ?>)">★</label>
                    <?php endfor; ?>
                </div>
                <input type="hidden" name="note" id="noteVal" value="0">
            </div>
            <div class="mb-3">
                <label class="ts-label">Commentaire *</label>
                <textarea name="commentaire" class="ts-form-control" rows="3" placeholder="Partagez votre expérience avec ce produit..." required></textarea>
            </div>
            <button type="submit" class="btn-ts-primary">
                <i class="fas fa-paper-plane"></i> Envoyer mon avis
            </button>
        </form>
    </div>
    <?php else: ?>
    <div class="ts-alert ts-alert-warning mb-4">
        <i class="fas fa-info-circle me-2"></i>
        Vous pourrez laisser des avis après avoir reçu une commande livrée.
    </div>
    <?php endif; ?>

    <!-- Mes avis publiés -->
    <?php if (!empty($mesAvis)): ?>
    <div class="ts-card">
        <h5 style="color:#fff;font-weight:700;margin-bottom:16px;">Mes avis publiés</h5>
        <?php foreach ($mesAvis as $av): ?>
        <div style="border-bottom:1px solid rgba(255,255,255,0.06);padding:16px 0;">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span style="color:#fff;font-weight:600;"><?= htmlspecialchars($av['produit']) ?></span>
                <div class="stars">
                    <?php for ($i=1; $i<=5; $i++): ?>
                        <span class="<?= $i<=$av['note'] ? '' : 'star-empty' ?>">★</span>
                    <?php endfor; ?>
                </div>
            </div>
            <p style="color:rgba(255,255,255,0.6);font-size:0.9rem;margin:4px 0;"><?= htmlspecialchars($av['commentaire']) ?></p>
            <span style="color:rgba(255,255,255,0.3);font-size:0.8rem;"><?= date('d/m/Y', strtotime($av['created_at'])) ?></span>
            <span class="ts-badge ms-2 <?= $av['visible'] ? 'badge-actif' : 'badge-inactif' ?>">
                <?= $av['visible'] ? 'Visible' : 'En attente' ?>
            </span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
let selectedStar = 0;
function highlightStars(n) {
    document.querySelectorAll('#starRating label').forEach((el,i) => {
        el.style.color = i < n ? '#fbbf24' : 'rgba(255,255,255,0.2)';
    });
}
function resetStars() {
    highlightStars(selectedStar);
}
function selectStar(n) {
    selectedStar = n;
    document.getElementById('noteVal').value = n;
    highlightStars(n);
}
</script>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>