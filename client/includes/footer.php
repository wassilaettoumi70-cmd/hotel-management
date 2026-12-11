</div><!-- /.page-shell -->

<footer class="site-footer" id="contact">
    <div class="footer-container">

        <div class="footer-brand" data-reveal>
            <a href="<?= e(url('client/index.php')) ?>" class="logo footer-logo-link">
                <span class="logo-icon">H</span>
                <span class="logo-text"><strong><?= e(HOTEL_NAME) ?></strong><small><?= e(HOTEL_SUBTITLE) ?></small></span>
            </a>
            <p>Une expérience unique où l’élégance, le confort et l’hospitalité se rencontrent.</p>
        </div>

        <div class="footer-column" data-reveal data-delay="80">
            <h3>La maison</h3>
            <a href="<?= e(url('client/index.php')) ?>">Accueil</a>
            <a href="<?= e(url('client/chambres.php')) ?>">Chambres &amp; suites</a>
            <a href="<?= e(url('client/index.php')) ?>#histoire">Notre histoire</a>
            <a href="<?= e(url('client/mes-reservations.php')) ?>">Mes réservations</a>
        </div>

        <div class="footer-column" data-reveal data-delay="160">
            <h3>Nous contacter</h3>
            <p><?= icon('pin') ?> <?= e(HOTEL_ADDRESS) ?></p>
            <a href="tel:<?= e(preg_replace('/\s+/', '', HOTEL_PHONE)) ?>"><?= icon('phone') ?> <?= e(HOTEL_PHONE) ?></a>
            <a href="mailto:<?= e(HOTEL_EMAIL) ?>"><?= icon('mail') ?> <?= e(HOTEL_EMAIL) ?></a>
            <p class="muted">Réception ouverte 24h/24</p>
        </div>

        <div class="footer-column footer-newsletter" data-reveal data-delay="240">
            <h3>La lettre Héritage</h3>
            <p>Actualités et offres exclusives, directement dans votre boîte mail.</p>
            <form action="<?= e(url('client/newsletter.php')) ?>" method="post" data-no-loading>
                <?= csrf_field() ?>
                <input type="hidden" name="retour" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
                <input type="email" name="email" placeholder="Votre adresse e-mail" aria-label="Votre adresse e-mail" required>
                <button type="submit" aria-label="S’abonner"><?= icon('arrow-right') ?></button>
            </form>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= e(HOTEL_NAME) ?>. Tous droits réservés.</p>
        <div class="footer-legal">
            <a href="<?= e(url('client/confidentialite.php')) ?>">Confidentialité</a>
            <a href="<?= e(url('client/mentions-legales.php')) ?>">Mentions légales</a>
        </div>
    </div>
</footer>

<script src="<?= e(asset('assets/js/main.js')) ?>" defer></script>
</body>
</html>
