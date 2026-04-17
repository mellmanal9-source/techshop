<?php
// ================================================
// FICHIER : admin/index.php
// RÔLE    : Tableau de bord administrateur
// ================================================
$pageTitle = "Dashboard Admin – TechShop";
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/auth.php';
requireRole('admin');

// Statistiques
$stats = [
    'utilisateurs' => $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn(),
    'gerants'      => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='gerant'")->fetchColumn(),
    'clients'      => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='client'")->fetchColumn(),
    'produits'     => $pdo->query("SELECT COUNT(*) FROM produits")->fetchColumn(),
    'commandes'    => $pdo->query("SELECT COUNT(*) FROM commandes")->fetchColumn(),
    'ca'           => $pdo->query("SELECT COALESCE(SUM(total),0) FROM commandes WHERE statut='livree'")->fetchColumn(),
];

// Dernières commandes
$dernieresCommandes = $pdo->query("
    SELECT c.*, u.nom, u.prenom
    FROM commandes c
    JOIN utilisateurs u ON u.id = c.client_id
    ORDER BY c.created_at DESC LIMIT 5
")->fetchAll();
?>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/header.php'; ?>

<nav class="main-navbar">
    <a href="<?= SITE_URL ?>/admin/index.php" class="navbar-brand-logo">Tech<span>Shop</span></a>
    <span style="color:rgba(255,255,255,0.3);margin:0 12px">|</span>
    <span style="color:#a78bfa;font-size:0.85rem;font-weight:600;">ADMIN</span>
    <div class="ms-auto d-flex align-items-center gap-3">
        <span style="color:rgba(255,255,255,0.6);font-size:0.9rem;">
            👤 <?= htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']) ?>
        </span>
        <a href="<?= SITE_URL ?>/logout.php" class="btn-ts-danger" style="padding:7px 14px;font-size:0.85rem;">
            <i class="fas fa-sign-out-alt"></i> Déconnexion
        </a>
    </div>
</nav>

<div class="app-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-section-title">Navigation</div>
        <a href="index.php" class="sidebar-link active">
            <i class="fas fa-chart-pie"></i> Dashboard
        </a>
        <a href="gerants.php" class="sidebar-link">
            <i class="fas fa-user-tie"></i> Gérants
        </a>
        <a href="catalogue.php" class="sidebar-link">
            <i class="fas fa-box"></i> Catalogue
        </a>
        <div class="sidebar-section-title">Contenu</div>
        <a href="avis.php" class="sidebar-link">
            <i class="fas fa-star"></i> Avis clients
        </a>
        <a href="commandes.php" class="sidebar-link">
            <i class="fas fa-shopping-bag"></i> Commandes
        </a>
        <div class="sidebar-section-title">Paramètres</div>
        <a href="marques.php" class="sidebar-link">
            <i class="fas fa-tag"></i> Marques
        </a>
        <a href="categories.php" class="sidebar-link">
            <i class="fas fa-th-large"></i> Catégories
        </a>
    </aside>

    <!-- Contenu principal -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Tableau de Bord</h1>
            <p class="page-subtitle">Vue d'ensemble de votre plateforme TechShop</p>
        </div>

        <!-- Statistiques -->
        <div class="row g-3 mb-4">
            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="stat-value"><?= $stats['utilisateurs'] ?></div>
                        <div class="stat-label">Utilisateurs</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-user-tie"></i></div>
                    <div>
                        <div class="stat-value"><?= $stats['gerants'] ?></div>
                        <div class="stat-label">Gérants</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-user"></i></div>
                    <div>
                        <div class="stat-value"><?= $stats['clients'] ?></div>
                        <div class="stat-label">Clients</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-laptop"></i></div>
                    <div>
                        <div class="stat-value"><?= $stats['produits'] ?></div>
                        <div class="stat-label">Produits</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-shopping-cart"></i></div>
                    <div>
                        <div class="stat-value"><?= $stats['commandes'] ?></div>
                        <div class="stat-label">Commandes</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-euro-sign"></i></div>
                    <div>
                        <div class="stat-value"><?= number_format($stats['ca'], 0, ',', ' ') ?>€</div>
                        <div class="stat-label">CA Total</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dernières commandes -->
        <div class="ts-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 style="color:#fff;font-weight:700;margin:0;">Dernières Commandes</h5>
                <a href="commandes.php" class="btn-ts-primary" style="padding:8px 16px;font-size:0.85rem;">
                    Voir tout <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="ts-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Client</th>
                            <th>Total</th>
                            <th>Statut</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dernieresCommandes as $cmd): ?>
                        <tr>
                            <td><span style="color:#a78bfa;font-weight:600;">#<?= $cmd['id'] ?></span></td>
                            <td><?= htmlspecialchars($cmd['prenom'] . ' ' . $cmd['nom']) ?></td>
                            <td style="font-weight:700;color:#fff;"><?= number_format($cmd['total'], 2, ',', ' ') ?> €</td>
                            <td>
                                <?php
                                $colors = [
                                    'en_attente' => 'badge-gerant',
                                    'confirmee'  => 'badge-client',
                                    'expediee'   => 'badge-admin',
                                    'livree'     => 'badge-actif',
                                    'annulee'    => 'badge-inactif',
                                ];
                                $labels = [
                                    'en_attente' => 'En attente',
                                    'confirmee'  => 'Confirmée',
                                    'expediee'   => 'Expédiée',
                                    'livree'     => 'Livrée',
                                    'annulee'    => 'Annulée',
                                ];
                                ?>
                                <span class="ts-badge <?= $colors[$cmd['statut']] ?? '' ?>">
                                    <?= $labels[$cmd['statut']] ?? $cmd['statut'] ?>
                                </span>
                            </td>
                            <td style="color:rgba(255,255,255,0.5);"><?= date('d/m/Y', strtotime($cmd['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($dernieresCommandes)): ?>
                        <tr><td colspan="5" style="text-align:center;color:rgba(255,255,255,0.3);padding:30px;">Aucune commande pour l'instant</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/techshop/includes/footer.php'; ?>