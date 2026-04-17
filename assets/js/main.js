// ================================================
// FICHIER : assets/js/main.js
// RÔLE    : Scripts JavaScript personnalisés
// ================================================

// Auto-dismiss des alertes après 4 secondes
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.ts-alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });
});