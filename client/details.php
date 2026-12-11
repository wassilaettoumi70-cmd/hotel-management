<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$id      = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$chambre = $id ? getChambreById($id) : null;

if (!$chambre) {
    http_response_code(404);
    flash('error', 'Cette chambre est introuvable.');
    redirect('chambres.php');
}

$utilisateur = utilisateur_connecte();
$estClient   = $utilisateur && $utilisateur['role'] === 'client';
$reservable  = (int) $chambre['disponible'] === 1;

// Valeurs pré-remplies (retour de recherche ou d'une tentative échouée)
$valeur = function (string $cle): string {
    $v = (string) ($_GET[$cle] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : '';
};
$arrivee   = $valeur('arrivee');
$depart    = $valeur('depart');
$voyageurs = min((int) $chambre['capacite'], max(1, (int) ($_GET['voyageurs'] ?? 2)));

$occupees = array_map(
    fn ($p) => ['debut' => $p['date_arrivee'], 'fin' => $p['date_depart']],
    periodesOccupees((int) $chambre['id'])
);

// Autres chambres à suggérer
$autres = array_values(array_filter(
    getChambres('', '', '1'),
    fn ($c) => (int) $c['id'] !== (int) $chambre['id']
));
usort($autres, fn ($a, $b) => ($b['type'] === $chambre['type']) <=> ($a['type'] === $chambre['type']));
$autres = array_slice($autres, 0, 3);

$equipements = [
    ['wifi', 'Wi-Fi haut débit gratuit'],
    ['snowflake', 'Climatisation réversible'],
    ['tv', 'Télévision écran plat'],
    ['bath', 'Salle de bain privée'],
    ['coffee', 'Plateau thé & café'],
    ['key', 'Coffre-fort en chambre'],
];

$pageTitle = $chambre['type'] . ' n° ' . $chambre['numero'];
$bodyClass = 'page-detail';
require __DIR__ . '/includes/header.php';
?>

<main class="container detail-page">

    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <a href="chambres.php"><?= icon('arrow-left') ?> Toutes les chambres</a>
    </nav>

    <div class="detail-grid">
        <div class="detail-main">
            <div class="detail-image media" data-reveal="zoom">
                <img src="<?= e(image_url($chambre['image'])) ?>" alt="<?= e($chambre['type']) ?> n° <?= e($chambre['numero']) ?>" loading="eager">
                <?php if (!$reservable): ?><span class="detail-flag">Indisponible</span><?php endif; ?>
            </div>

            <div class="detail-head" data-reveal>
                <p class="eyebrow">Chambre n° <?= e($chambre['numero']) ?></p>
                <h1><?= e($chambre['type']) ?></h1>
                <ul class="room-features big">
                    <li><?= icon('users') ?> <?= pluriel((int) $chambre['capacite'], 'voyageur') ?></li>
                    <li><?= icon('wifi') ?> Wi-Fi</li>
                    <li><?= icon('snowflake') ?> Climatisation</li>
                </ul>
            </div>

            <div class="detail-block" data-reveal>
                <h2>Description</h2>
                <p><?= nl2br(e(trim((string) $chambre['description']) !== '' ? $chambre['description'] : 'Aucune description disponible pour cette chambre.')) ?></p>
            </div>

            <div class="detail-block" data-reveal>
                <h2>Équipements</h2>
                <ul class="amenities" data-reveal-group="60">
                    <?php foreach ($equipements as [$ico, $texte]): ?>
                        <li><?= icon($ico) ?> <span><?= e($texte) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <?php if ($occupees): ?>
                <div class="detail-block" data-reveal>
                    <h2>Périodes déjà réservées</h2>
                    <ul class="busy-list">
                        <?php foreach ($occupees as $p): ?>
                            <li><?= icon('calendar') ?> Du <?= e(date_longue($p['debut'])) ?> au <?= e(date_longue($p['fin'])) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>

        <!-- Carte de réservation -->
        <aside class="booking-card" id="reserver" data-reveal="right">
            <div class="booking-price">
                <span class="price"><?= e(prix($chambre['prix'])) ?></span>
                <span class="per-night">par nuit</span>
            </div>

            <?php if (!$reservable): ?>
                <div class="alert alert-warning"><?= icon('alert') ?><div>Cette chambre n’est pas réservable pour le moment.</div></div>
                <a href="chambres.php" class="btn btn-primary btn-block">Voir d’autres chambres</a>

            <?php elseif ($utilisateur && !$estClient): ?>
                <div class="alert alert-info"><?= icon('info') ?><div>Les comptes du personnel réservent depuis l’espace réception.</div></div>
                <a href="<?= e(url('receptionniste/reservations.php?ajouter=1&chambre=' . (int) $chambre['id'])) ?>" class="btn btn-primary btn-block">Créer une réservation</a>

            <?php else: ?>
                <form method="post" action="reserver.php" class="booking-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="chambre_id" value="<?= (int) $chambre['id'] ?>">

                    <div data-booking data-prix="<?= e((float) $chambre['prix']) ?>" data-busy="<?= e(json_encode($occupees)) ?>">
                        <div class="form-grid">
                            <div class="field">
                                <label for="date_arrivee">Arrivée</label>
                                <input type="date" id="date_arrivee" name="date_arrivee" value="<?= e($arrivee) ?>" required>
                            </div>
                            <div class="field">
                                <label for="date_depart">Départ</label>
                                <input type="date" id="date_depart" name="date_depart" value="<?= e($depart) ?>" required>
                            </div>
                            <div class="field span-2">
                                <label for="nb_voyageurs">Voyageurs</label>
                                <select id="nb_voyageurs" name="nb_voyageurs">
                                    <?php foreach (range(1, (int) $chambre['capacite']) as $n): ?>
                                        <option value="<?= $n ?>" <?= $n === $voyageurs ? 'selected' : '' ?>><?= pluriel($n, 'voyageur') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field span-2">
                                <label for="notes">Demande particulière</label>
                                <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="Arrivée tardive, lit bébé…"></textarea>
                            </div>
                        </div>

                        <p class="alert alert-error booking-msg" data-booking-msg hidden role="alert"></p>

                        <dl class="booking-summary">
                            <div><dt>Durée</dt><dd data-nuits>—</dd></div>
                            <div class="total"><dt>Total</dt><dd data-total>—</dd></div>
                        </dl>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg btn-block">
                        <?= $utilisateur ? 'Réserver maintenant' : 'Réserver' ?> <?= icon('arrow-right', 'icon-arrow') ?>
                    </button>
                    <p class="booking-note">
                        <?= $utilisateur ? 'Votre demande sera confirmée par notre réception.' : 'Vous serez invité à vous connecter ou à créer un compte.' ?>
                        Aucun paiement en ligne.
                    </p>
                </form>
            <?php endif; ?>
        </aside>
    </div>

    <?php if ($autres): ?>
        <section class="related" data-reveal>
            <h2>Vous aimerez aussi</h2>
            <div class="rooms-grid" data-reveal-group="120">
                <?php foreach ($autres as $c): ?>
                    <article class="room-card">
                        <a href="details.php?id=<?= (int) $c['id'] ?>" class="room-card-image media" aria-label="<?= e($c['type']) ?>">
                            <img src="<?= e(image_url($c['image'])) ?>" alt="<?= e($c['type']) ?>" loading="lazy">
                            <span class="room-badge"><?= pluriel((int) $c['capacite'], 'voyageur') ?></span>
                        </a>
                        <div class="room-content">
                            <p class="room-category"><?= e(prix($c['prix'])) ?> / nuit</p>
                            <h3><?= e($c['type']) ?> · n° <?= e($c['numero']) ?></h3>
                            <a href="details.php?id=<?= (int) $c['id'] ?>" class="link-arrow">Voir la chambre <?= icon('arrow-right') ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
