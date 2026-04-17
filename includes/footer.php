<!-- ================================================
     FICHIER : includes/footer.php
     RÔLE    : Pied de page commun
     ================================================ -->
<footer class="main-footer mt-auto">
    <div class="container">
        <div class="row align-items-center py-4">
            <div class="col-md-4">
                <div class="footer-brand">Tech<span>Shop</span></div>
                <p class="footer-desc">Votre destination tech de confiance.</p>
            </div>
            <div class="col-md-4 text-center">
                <p class="footer-copy">&copy; <?= date('Y') ?> TechShop. Tous droits réservés.</p>
            </div>
            <div class="col-md-4 text-end">
                <a href="#" class="footer-link"><i class="fab fa-facebook"></i></a>
                <a href="#" class="footer-link"><i class="fab fa-instagram"></i></a>
                <a href="#" class="footer-link"><i class="fab fa-twitter"></i></a>
            </div>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>