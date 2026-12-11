<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$recherche  = trim($_GET['recherche'] ?? '');
$typeChoisi = trim($_GET['type'] ?? '');
$tri        = $_GET['tri'] ?? 'prix_croissant';
$budgetMax  = isset($_GET['budget']) && $_GET['budget'] !== '' ? max(0, (float) $_GET['budget']) : 0;
$voyageurs  = max(0, (int) ($_GET['voyageurs'] ?? 0));

// Dates : valides, cohérentes, jamais dans le passé
$arrivee = $depart = '';
$messageDates = '';
foreach (['arrivee', 'depart'] as $champ) {
    $v = (string) ($_GET[$champ] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $v);
    if ($d && $d->format('Y-m-d') === $v) {
        $$champ = $v;
    }
}
if ($arrivee !== '' && $arrivee < date('Y-m-d')) {
    $arrivee = '';
    $messageDates = 'La date d’arrivée ne peut pas être dans le passé.';
}
if ($arrivee !== '' && $depart !== '' && $depart <= $arrivee) {
    $depart = '';
    $messageDates = 'La date de départ doit être postérieure à l’arrivée.';
}
$periode = $arrivee !== '' && $depart !== '';

// Seules les chambres réservables sont proposées aux clients
$chambres = getChambres($recherche, $typeChoisi, '1', $periode ? $arrivee : null, $periode ? $depart : null, $voyageurs);

if ($budgetMax > 0) {
    $chambres = array_values(array_filter($chambres, fn ($c) => (float) $c['prix'] <= $budgetMax));
}
usort($chambres, match ($tri) {
    'prix_decroissant' => fn ($a, $b) => (float) $b['prix'] <=> (float) $a['prix'],
    'capacite'         => fn ($a, $b) => (int) $b['capacite'] <=> (int) $a['capacite'],
    default            => fn ($a, $b) => (float) $a['prix'] <=> (float) $b['prix'],
});

$types = getTypesChambres();
$nuits = $periode ? nombre_nuits($arrivee, $depart) : 0;
$filtresActifs = $recherche !== '' || $typeChoisi !== '' || $budgetMax > 0 || $voyageurs > 0 || $periode;

if ($messageDates !== '') {
    flash('warning', $messageDates);
}

$pageTitle = 'Chambres & suites';
$bodyClass = 'page-rooms';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="page-hero-inner">
        <p class="eyebrow hero-anim" style="--i:0">Votre séjour</p>
        <h1 class="hero-anim" style="--i:1">Chambres <em>&amp; suites</em></h1>
        <p class="hero-anim" style="--i:2">Des espaces singuliers, pensés pour votre sérénité.</p>
    </div>
</section>

<main class="container rooms-page">

    <form method="get" action="chambres.php" class="filters-bar" data-reveal data-no-loading>
        <div class="field">
            <label for="arrivee">Arrivée</label>
            <input type="date" id="arrivee" name="arrivee" value="<?= e($arrivee) ?>" data-min-today>
        </div>
        <div class="field">
            <label for="depart">Départ</label>
            <input type="date" id="depart" name="depart" value="<?= e($depart) ?>" data-min-today>
        </div>
        <div class="field">
            <label for="voyageurs">Voyageurs</label>
            <select id="voyageurs" name="voyageurs">
                <option value="0">Indifférent</option>
                <?php foreach (range(1, 6) as $n): ?>
                    <option value="<?= $n ?>" <?= $voyageurs === $n ? 'selected' : '' ?>><?= pluriel($n, 'voyageur') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="type">Type</label>
            <select id="type" name="type">
                <option value="">Tous les types</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= e($t) ?>" <?= $typeChoisi === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="budget">Budget max (<?= e(DEVISE) ?>)</label>
            <input type="number" id="budget" name="budget" min="0" step="50" placeholder="Ex. 800" value="<?= $budgetMax > 0 ? e($budgetMax) : '' ?>">
        </div>
        <div class="field">
            <label for="tri">Trier par</label>
            <select id="tri" name="tri" data-autosubmit>
                <option value="prix_croissant" <?= $tri === 'prix_croissant' ? 'selected' : '' ?>>Prix croissant</option>
                <option value="prix_decroissant" <?= $tri === 'prix_decroissant' ? 'selected' : '' ?>>Prix décroissant</option>
                <option value="capacite" <?= $tri === 'capacite' ? 'selected' : '' ?>>Capacité</option>
            </select>
        </div>
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary"><?= icon('search') ?> Rechercher</button>
            <?php if ($filtresActifs): ?>
                <a href="chambres.php" class="btn btn-ghost">Réinitialiser</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="results-heading" data-reveal>
        <h2>Nos chambres</h2>
        <span class="results-count">
            <?= pluriel(count($chambres), 'chambre') ?> <?= count($chambres) > 1 ? 'trouvées' : 'trouvée' ?>
            <?php if ($periode): ?> · <?= e(date_longue($arrivee)) ?> → <?= e(date_longue($depart)) ?> (<?= pluriel($nuits, 'nuit') ?>)<?php endif; ?>
        </span>
    </div>

    <section class="room-list" data-reveal-group="100">
        <?php if (!$chambres): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= icon('bed') ?></div>
                <h3>Aucune chambre trouvée</h3>
                <p>Aucune chambre ne correspond à vos critères<?= $periode ? ' sur ces dates' : '' ?>. Essayez de modifier vos filtres ou vos dates.</p>
                <a href="chambres.php" class="btn btn-primary">Voir toutes les chambres</a>
            </div>
        <?php else: ?>
            <?php foreach ($chambres as $chambre):
                $lien = 'details.php?id=' . (int) $chambre['id'] . ($periode ? '&arrivee=' . e($arrivee) . '&depart=' . e($depart) : '');
            ?>
                <article class="room-row">
                    <a href="<?= $lien ?>" class="room-row-image media" aria-label="Voir <?= e($chambre['type']) ?> n° <?= e($chambre['numero']) ?>">
                        <img src="<?= e(image_url($chambre['image'])) ?>" alt="<?= e($chambre['type']) ?>" loading="lazy">
                    </a>

                    <div class="room-row-info">
                        <p class="room-number">Chambre n° <?= e($chambre['numero']) ?></p>
                        <h3><a href="<?= $lien ?>"><?= e($chambre['type']) ?></a></h3>
                        <p class="room-description"><?= e(trim((string) $chambre['description']) !== '' ? $chambre['description'] : 'Aucune description disponible pour cette chambre.') ?></p>
                        <ul class="room-features">
                            <li><?= icon('users') ?> <?= pluriel((int) $chambre['capacite'], 'voyageur') ?></li>
                            <li><?= icon('wifi') ?> Wi-Fi</li>
                            <li><?= icon('snowflake') ?> Climatisation</li>
                            <li><?= icon('bath') ?> Salle de bain privée</li>
                        </ul>
                    </div>

                    <aside class="room-row-side">
                        <span class="price-caption">Dès</span>
                        <span class="price"><?= e(prix($chambre['prix'])) ?></span>
                        <span class="per-night">par nuit</span>
                        <?php if ($periode): ?>
                            <span class="price-total">Séjour : <strong><?= e(prix($nuits * (float) $chambre['prix'])) ?></strong></span>
                        <?php endif; ?>
                        <a href="<?= $lien ?>" class="btn btn-outline btn-sm">Voir détails</a>
                        <a href="<?= $lien ?>#reserver" class="btn btn-primary btn-sm">Réserver</a>
                    </aside>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
