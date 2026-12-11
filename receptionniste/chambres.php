<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exiger_personnel();

const DOSSIER_IMAGES = ROOT_PATH . '/assets/images/chambres/';
const URL_IMAGES     = 'assets/images/chambres/';

/** Enregistre l'image envoyée. Retourne [chemin|null, erreur|null]. */
function traiterImage(array $fichier): array
{
    if ($fichier['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Le téléchargement de l’image a échoué.'];
    }
    if ($fichier['size'] > 3 * 1024 * 1024) {
        return [null, 'L’image ne doit pas dépasser 3 Mo.'];
    }
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$type]) || @getimagesize($fichier['tmp_name']) === false) {
        return [null, 'Format d’image non autorisé (JPG, PNG ou WebP).'];
    }
    if (!is_dir(DOSSIER_IMAGES) && !mkdir(DOSSIER_IMAGES, 0755, true)) {
        return [null, 'Impossible de créer le dossier des images.'];
    }
    $nom = bin2hex(random_bytes(16)) . '.' . $extensions[$type];
    if (!move_uploaded_file($fichier['tmp_name'], DOSSIER_IMAGES . $nom)) {
        return [null, 'Impossible d’enregistrer l’image.'];
    }
    return [URL_IMAGES . $nom, null];
}

/** Supprime une image uploadée par l'application (jamais les images du thème). */
function supprimerFichierImage(?string $chemin): void
{
    if ($chemin && str_starts_with($chemin, URL_IMAGES) && basename($chemin) === substr($chemin, strlen(URL_IMAGES))) {
        $fichier = ROOT_PATH . '/' . $chemin;
        if (is_file($fichier)) {
            @unlink($fichier);
        }
    }
}

function lireFormulaireChambre(): array
{
    return [
        'numero'      => trim($_POST['numero'] ?? ''),
        'type'        => trim($_POST['type'] ?? ''),
        'prix'        => str_replace(',', '.', trim($_POST['prix'] ?? '')),
        'capacite'    => trim($_POST['capacite'] ?? ''),
        'disponible'  => ($_POST['disponible'] ?? '1') === '0' ? 0 : 1,
        'description' => trim($_POST['description'] ?? ''),
    ];
}

function validerChambre(array $d): array
{
    $e = [];
    if ($d['numero'] === '' || mb_strlen($d['numero']) > 20) {
        $e[] = 'Le numéro de chambre est obligatoire (20 caractères max).';
    }
    if ($d['type'] === '' || mb_strlen($d['type']) > 50) {
        $e[] = 'Le type de chambre est obligatoire.';
    }
    if (!is_numeric($d['prix']) || (float) $d['prix'] <= 0) {
        $e[] = 'Le prix doit être un nombre supérieur à 0.';
    }
    if (!ctype_digit($d['capacite']) || (int) $d['capacite'] < 1 || (int) $d['capacite'] > 12) {
        $e[] = 'La capacité doit être comprise entre 1 et 12 voyageurs.';
    }
    if (mb_strlen($d['description']) > 2000) {
        $e[] = 'La description est trop longue (2000 caractères max).';
    }
    return $e;
}

$erreurs = [];
$donnees = ['numero' => '', 'type' => '', 'prix' => '', 'capacite' => '2', 'disponible' => 1, 'description' => ''];
$modalOuverte = null; // 'ajouter' | 'modifier'
$chambreEdit = null;

/* ---------- Traitements POST ---------- */
if (est_post('ajouter')) {
    csrf_check();
    $donnees = lireFormulaireChambre();
    $erreurs = validerChambre($donnees);
    [$image, $erreurImage] = traiterImage($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
    if ($erreurImage) {
        $erreurs[] = $erreurImage;
    }
    if (!$erreurs) {
        if (ajouterChambre($donnees['numero'], $donnees['type'], (float) $donnees['prix'], (int) $donnees['capacite'], $donnees['disponible'], $donnees['description'], $image ?? '')) {
            flash('success', 'La chambre ' . $donnees['numero'] . ' a été ajoutée.');
            redirect('chambres.php');
        }
        supprimerFichierImage($image);
        $erreurs[] = 'Une chambre avec ce numéro existe déjà.';
    } else {
        supprimerFichierImage($image);
    }
    $modalOuverte = 'ajouter';
}

if (est_post('modifier')) {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $chambreEdit = getChambreById($id);
    if (!$chambreEdit) {
        flash('error', 'Chambre introuvable.');
        redirect('chambres.php');
    }
    $donnees = lireFormulaireChambre();
    $erreurs = validerChambre($donnees);
    [$image, $erreurImage] = traiterImage($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
    if ($erreurImage) {
        $erreurs[] = $erreurImage;
    }
    if (!$erreurs) {
        if (modifierChambre($id, $donnees['numero'], $donnees['type'], (float) $donnees['prix'], (int) $donnees['capacite'], $donnees['disponible'], $donnees['description'], $image)) {
            if ($image) {
                supprimerFichierImage($chambreEdit['image']);
            }
            flash('success', 'La chambre ' . $donnees['numero'] . ' a été modifiée.');
            redirect('chambres.php');
        }
        supprimerFichierImage($image);
        $erreurs[] = 'Ce numéro est déjà utilisé par une autre chambre.';
    } else {
        supprimerFichierImage($image);
    }
    $modalOuverte = 'modifier';
}

if (est_post('supprimer')) {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $c = getChambreById($id);
    if (!$c) {
        flash('error', 'Chambre introuvable.');
    } elseif (chambreADesReservations($id)) {
        flash('error', 'La chambre ' . $c['numero'] . ' a des réservations : elle ne peut pas être supprimée. Marquez-la plutôt comme indisponible.');
    } elseif (supprimerChambre($id)) {
        supprimerFichierImage($c['image']);
        flash('success', 'La chambre ' . $c['numero'] . ' a été supprimée.');
    }
    redirect('chambres.php');
}

if (est_post('basculer')) {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    if ($c = getChambreById($id)) {
        $nouveau = (int) $c['disponible'] === 1 ? 0 : 1;
        db()->prepare('UPDATE chambres SET disponible = ? WHERE id = ?')->execute([$nouveau, $id]);
        flash('success', 'Chambre ' . $c['numero'] . ($nouveau ? ' remise en service.' : ' mise hors service.'));
    }
    redirect('chambres.php');
}

/* ---------- Ouverture des modales (GET) ---------- */
if (!$modalOuverte && isset($_GET['ajouter'])) {
    $modalOuverte = 'ajouter';
}
if (!$modalOuverte && isset($_GET['modifier'])) {
    $chambreEdit = getChambreById((int) $_GET['modifier']);
    if ($chambreEdit) {
        $donnees = array_merge($donnees, $chambreEdit, ['prix' => (string) (float) $chambreEdit['prix'], 'capacite' => (string) $chambreEdit['capacite']]);
        $modalOuverte = 'modifier';
    }
}

/* ---------- Liste filtrée ---------- */
$recherche = trim($_GET['recherche'] ?? '');
$type      = trim($_GET['type'] ?? '');
$dispo     = $_GET['disponibilite'] ?? '';
$dispo     = in_array($dispo, ['0', '1'], true) ? $dispo : '';
$chambres  = getChambres($recherche, $type, $dispo);
$total     = countChambres();
$nbDispo   = count(array_filter(getChambres(), fn ($c) => (int) $c['disponible'] === 1));
$types     = getTypesChambres();

$pageTitle = 'Gestion des chambres';
$active = 'chambres';
require __DIR__ . '/../includes/header.php';

echo entete_page('Hébergement', 'Gestion des chambres', 'Ajoutez, modifiez et mettez en service les chambres de l’hôtel.',
    '<a href="?ajouter=1" class="btn btn-primary">' . icon('plus') . ' Ajouter une chambre</a>');
?>

<div class="dashboard-stats small" data-reveal-group="80">
    <?= carte_stat('Total des chambres', $total, 'Toutes catégories', 'bed') ?>
    <?= carte_stat('Réservables', $nbDispo, 'En service', 'check-circle', ['ton' => 'is-success']) ?>
    <?= carte_stat('Hors service', $total - $nbDispo, 'Indisponibles à la réservation', 'alert', ['ton' => $total - $nbDispo ? 'is-warning' : '']) ?>
</div>

<section class="panel" data-reveal>
    <form method="get" class="filters" data-no-loading>
        <?= champ_recherche('recherche', $recherche, 'Rechercher un numéro, un type…') ?>
        <div class="field"><select name="type" aria-label="Type" data-autosubmit>
            <option value="">Tous les types</option>
            <?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select></div>
        <div class="field"><select name="disponibilite" aria-label="Disponibilité" data-autosubmit>
            <option value="">Toutes</option>
            <option value="1" <?= $dispo === '1' ? 'selected' : '' ?>>Réservables</option>
            <option value="0" <?= $dispo === '0' ? 'selected' : '' ?>>Hors service</option>
        </select></div>
        <button class="btn btn-primary btn-sm" type="submit">Filtrer</button>
        <?php if ($recherche !== '' || $type !== '' || $dispo !== ''): ?><a href="chambres.php" class="btn btn-ghost btn-sm">Réinitialiser</a><?php endif; ?>
    </form>

    <?php if (!$chambres): ?>
        <div class="empty-state small"><div class="empty-icon"><?= icon('bed') ?></div><p>Aucune chambre ne correspond à votre recherche.</p></div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table responsive">
            <thead><tr><th>Chambre</th><th>Type</th><th>Prix / nuit</th><th>Capacité</th><th>État</th><th class="col-actions">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($chambres as $c): ?>
                <tr>
                    <td data-label="Chambre">
                        <div class="cell-media">
                            <div class="thumb media"><img src="<?= e(image_url($c['image'])) ?>" alt="" loading="lazy"></div>
                            <div><strong>N° <?= e($c['numero']) ?></strong><small><?= e(mb_strimwidth((string) $c['description'], 0, 60, '…')) ?></small></div>
                        </div>
                    </td>
                    <td data-label="Type"><?= e($c['type']) ?></td>
                    <td data-label="Prix / nuit"><strong><?= e(prix($c['prix'])) ?></strong></td>
                    <td data-label="Capacité"><?= pluriel((int) $c['capacite'], 'pers.', 'pers.') ?></td>
                    <td data-label="État">
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?><input type="hidden" name="action" value="basculer"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <button type="submit" class="switch <?= $c['disponible'] ? 'on' : '' ?>" role="switch" aria-checked="<?= $c['disponible'] ? 'true' : 'false' ?>" title="Cliquer pour changer" data-no-loading>
                                <span class="switch-knob"></span><span class="switch-text"><?= $c['disponible'] ? 'En service' : 'Hors service' ?></span>
                            </button>
                        </form>
                    </td>
                    <td data-label="Actions" class="col-actions">
                        <div class="row-actions">
                            <a href="?modifier=<?= (int) $c['id'] ?>" class="btn btn-sm"><?= icon('edit') ?> Modifier</a>
                            <form method="post" class="inline-form" data-confirm="La chambre <?= e($c['numero']) ?> sera supprimée définitivement." data-confirm-title="Supprimer la chambre ?" data-confirm-ok="Supprimer">
                                <?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-soft-danger" aria-label="Supprimer la chambre <?= e($c['numero']) ?>"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php if ($modalOuverte):
    $edition = $modalOuverte === 'modifier';
    echo modale_debut($edition ? 'Modifier la chambre' : 'Ajouter une chambre', $edition ? 'Chambre n° ' . ($chambreEdit['numero'] ?? '') : 'Nouvelle chambre', 'chambres.php');
    echo alerte_erreurs($erreurs);
?>
    <form method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edition ? 'modifier' : 'ajouter' ?>">
        <?php if ($edition): ?><input type="hidden" name="id" value="<?= (int) $chambreEdit['id'] ?>"><?php endif; ?>

        <div class="form-grid">
            <div class="field"><label for="numero">Numéro <span class="req">*</span></label><input type="text" id="numero" name="numero" maxlength="20" value="<?= e($donnees['numero']) ?>" required></div>
            <div class="field"><label for="type-ch">Type <span class="req">*</span></label>
                <select id="type-ch" name="type" required>
                    <option value="">Choisir…</option>
                    <?php foreach (typesPourFormulaire($donnees['type'] ?: null) as $t): ?>
                        <option value="<?= e($t) ?>" <?= $donnees['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="prix">Prix par nuit (<?= e(DEVISE) ?>) <span class="req">*</span></label><input type="number" id="prix" name="prix" min="1" step="0.01" value="<?= e($donnees['prix']) ?>" required></div>
            <div class="field"><label for="capacite">Capacité (voyageurs) <span class="req">*</span></label><input type="number" id="capacite" name="capacite" min="1" max="12" value="<?= e($donnees['capacite']) ?>" required></div>
            <div class="field span-2"><label for="disponible">État</label>
                <select id="disponible" name="disponible">
                    <option value="1" <?= (int) $donnees['disponible'] === 1 ? 'selected' : '' ?>>En service (réservable)</option>
                    <option value="0" <?= (int) $donnees['disponible'] === 0 ? 'selected' : '' ?>>Hors service (maintenance)</option>
                </select></div>
            <div class="field span-2"><label for="description">Description</label><textarea id="description" name="description" maxlength="2000"><?= e($donnees['description']) ?></textarea></div>
            <div class="field span-2"><label for="image">Photo <?= $edition ? '(laisser vide pour conserver l’actuelle)' : '' ?></label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG ou WebP · 3 Mo maximum.</small></div>
        </div>
        <div class="modal-actions">
            <a href="chambres.php" class="btn" data-close>Annuler</a>
            <button type="submit" class="btn btn-primary"><?= $edition ? 'Enregistrer' : 'Ajouter la chambre' ?></button>
        </div>
    </form>
<?php echo modale_fin(); endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
