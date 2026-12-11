<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Une chambre représentative par type (la moins chère), pour la vitrine
$vitrine = [];
foreach (getChambres('', '', '1') as $chambre) {
    $t = $chambre['type'];
    if (!isset($vitrine[$t]) || (float) $chambre['prix'] < (float) $vitrine[$t]['prix']) {
        $vitrine[$t] = $chambre;
    }
}
usort($vitrine, fn ($a, $b) => (float) $a['prix'] <=> (float) $b['prix']);
$vitrine = array_slice($vitrine, 0, 3);

$totalChambres = countChambres();

$pageTitle       = 'Accueil';
$metaDescription = 'Découvrez Maison Héritage, un hôtel élégant proposant chambres et suites pour un séjour inoubliable au Maroc.';
$heroPage        = true;
require __DIR__ . '/includes/header.php';
?>

<main>
    <!-- HERO -->
    <section class="hero">
        <div class="hero-bg media" data-parallax><img src="<?= e(asset('assets/images/hero-hotel.jpg')) ?>" alt="" loading="eager" fetchpriority="high"></div>
        <div class="hero-overlay"></div>

        <div class="hero-content">
            <p class="eyebrow hero-anim" style="--i:0">L’art de recevoir à la marocaine</p>
            <h1 class="hero-anim" style="--i:1">Votre parenthèse <em>d’exception</em></h1>
            <p class="hero-description hero-anim" style="--i:2">
                Un hôtel où l’élégance rencontre le confort, pour une expérience qui reste en mémoire.
            </p>
            <div class="hero-cta hero-anim" style="--i:3">
                <a href="chambres.php" class="btn btn-gold btn-lg">Découvrir nos chambres <?= icon('arrow-right', 'icon-arrow') ?></a>
                <a href="#histoire" class="btn btn-outline-light btn-lg">Notre histoire</a>
            </div>
        </div>

        <!-- Recherche rapide -->
        <form class="quick-search hero-anim" style="--i:4" action="chambres.php" method="get" data-no-loading>
            <div class="field">
                <label for="qs-arrivee">Arrivée</label>
                <input type="date" id="qs-arrivee" name="arrivee" data-min-today>
            </div>
            <div class="field">
                <label for="qs-depart">Départ</label>
                <input type="date" id="qs-depart" name="depart" data-min-today>
            </div>
            <div class="field">
                <label for="qs-voyageurs">Voyageurs</label>
                <select id="qs-voyageurs" name="voyageurs">
                    <?php foreach (range(1, 6) as $n): ?>
                        <option value="<?= $n ?>" <?= $n === 2 ? 'selected' : '' ?>><?= pluriel($n, 'voyageur') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-lg"><?= icon('search') ?> Rechercher</button>
        </form>
    </section>

    <!-- HISTOIRE -->
    <section class="section intro-section" id="histoire">
        <div class="container intro-grid">
            <div class="intro-image" data-reveal="left">
                <div class="media"><img src="<?= e(asset('assets/images/hotel-intro.jpg')) ?>" alt="Façade élégante de <?= e(HOTEL_NAME) ?>" loading="lazy"></div>
                <div class="image-label"><?= icon('sparkle') ?> L’esprit Héritage</div>
            </div>

            <div class="intro-content" data-reveal="right">
                <p class="eyebrow">Notre histoire</p>
                <h2>Une maison élégante, <em>un esprit unique.</em></h2>
                <p>Bienvenue chez <?= e(HOTEL_NAME) ?>, un lieu pensé pour vous offrir calme, confort et sérénité. Un cadre raffiné, un accueil chaleureux et des espaces adaptés à toutes vos envies.</p>
                <p>Que votre séjour soit professionnel ou personnel, notre équipe s’engage à rendre chaque instant agréable.</p>

                <dl class="key-figures">
                    <div><dt data-count="<?= $totalChambres ?>">0</dt><dd>Chambres &amp; suites</dd></div>
                    <div><dt data-count="24" data-suffix="h/24">0</dt><dd>Réception</dd></div>
                    <div><dt data-count="4.9" data-decimals="1">0</dt><dd>Satisfaction clients</dd></div>
                </dl>

                <a href="chambres.php" class="btn btn-outline">Découvrir nos chambres</a>
            </div>
        </div>
    </section>

    <!-- SERVICES -->
    <section class="section services-section">
        <div class="container">
            <div class="section-heading" data-reveal>
                <p class="eyebrow">L’expérience Héritage</p>
                <h2>Chaque détail pensé <em>pour votre bien-être</em></h2>
                <p>Des attentions discrètes et des services pour rendre votre séjour parfait.</p>
            </div>

            <div class="services-grid" data-reveal-group="110">
                <article class="service-card">
                    <div class="service-icon"><?= icon('sparkle') ?></div>
                    <h3>Confort &amp; élégance</h3>
                    <p>Des espaces accueillants et soignés, conçus pour votre repos.</p>
                </article>
                <article class="service-card">
                    <div class="service-icon"><?= icon('bed') ?></div>
                    <h3>Chambres raffinées</h3>
                    <p>Plusieurs catégories de chambres et suites selon vos besoins.</p>
                </article>
                <article class="service-card">
                    <div class="service-icon"><?= icon('coffee') ?></div>
                    <h3>Accueil chaleureux</h3>
                    <p>Une équipe attentive, disponible à toute heure du jour et de la nuit.</p>
                </article>
                <article class="service-card">
                    <div class="service-icon"><?= icon('shield') ?></div>
                    <h3>Réservation simple</h3>
                    <p>Choisissez vos dates, réservez en ligne et gérez votre séjour.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- CHAMBRES -->
    <section class="section rooms-section">
        <div class="container">
            <div class="rooms-heading" data-reveal>
                <div>
                    <p class="eyebrow">Nos espaces</p>
                    <h2>Nos chambres <em>&amp; suites</em></h2>
                </div>
                <a href="chambres.php" class="link-arrow">Voir toutes les chambres <?= icon('arrow-right') ?></a>
            </div>

            <div class="rooms-grid" data-reveal-group="130">
                <?php foreach ($vitrine as $chambre): ?>
                    <article class="room-card">
                        <a href="details.php?id=<?= (int) $chambre['id'] ?>" class="room-card-image media" aria-label="<?= e($chambre['type']) ?>">
                            <img src="<?= e(image_url($chambre['image'])) ?>" alt="<?= e($chambre['type']) ?>" loading="lazy">
                            <span class="room-badge"><?= pluriel((int) $chambre['capacite'], 'voyageur') ?></span>
                        </a>
                        <div class="room-content">
                            <p class="room-category">À partir de <?= e(prix($chambre['prix'])) ?> / nuit</p>
                            <h3><?= e($chambre['type']) ?></h3>
                            <p><?= e(mb_strimwidth((string) $chambre['description'], 0, 120, '…')) ?></p>
                            <a href="details.php?id=<?= (int) $chambre['id'] ?>" class="link-arrow">Découvrir <?= icon('arrow-right') ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- APPEL À L'ACTION -->
    <section class="cta-section">
        <div class="cta-inner" data-reveal="zoom">
            <p class="eyebrow">Votre prochain séjour</p>
            <h2>Le confort commence <em>ici.</em></h2>
            <p>Découvrez nos chambres et choisissez l’espace qui vous correspond.</p>
            <a href="chambres.php" class="btn btn-gold btn-lg">Voir les disponibilités <?= icon('arrow-right', 'icon-arrow') ?></a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
