<?php
// ================================================
// FICHIER : logout.php
// RÔLE    : Déconnexion de l'utilisateur
// ================================================
session_start();
session_destroy();
header('Location: login.php');
exit;
?>