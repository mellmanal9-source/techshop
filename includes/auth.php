<?php
// ================================================
// FICHIER : includes/auth.php
// RÔLE    : Gestion des sessions et des rôles
// ================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifie si l'utilisateur est connecté
function estConnecte() {
    return isset($_SESSION['utilisateur_id']);
}

// Vérifie le rôle de l'utilisateur
function aLRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Redirige si pas connecté
function requireConnexion() {
    if (!estConnecte()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

// Redirige si pas le bon rôle
function requireRole($role) {
    requireConnexion();
    if (!aLRole($role)) {
        header('Location: ' . SITE_URL . '/index.php?erreur=acces_refuse');
        exit;
    }
}

// Récupère les infos de l'utilisateur connecté
function utilisateurConnecte() {
    if (!estConnecte()) return null;
    return [
        'id'     => $_SESSION['utilisateur_id'],
        'nom'    => $_SESSION['nom'],
        'prenom' => $_SESSION['prenom'],
        'email'  => $_SESSION['email'],
        'role'   => $_SESSION['role'],
    ];
}
?>