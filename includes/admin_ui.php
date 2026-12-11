<?php
/** Composants d'interface réutilisables de l'espace d'administration. */

function entete_page(string $surtitre, string $titre, string $description = '', string $actions = ''): string
{
    return '<div class="page-title-row" data-reveal="fade"><div><p class="eyebrow">' . e($surtitre) . '</p>'
        . '<h1 class="page-heading">' . e($titre) . '</h1>'
        . ($description !== '' ? '<p class="page-description">' . e($description) . '</p>' : '')
        . '</div>' . ($actions !== '' ? '<div class="page-actions">' . $actions . '</div>' : '') . '</div>';
}

/**
 * Petit formulaire POST qui change le statut d'une réservation
 * (traité par receptionniste/action-reservation.php).
 */
function form_statut(array $resa, string $nouveau, string $libelle, string $classe, string $icone, string $retour, ?string $confirmation = null, bool $motif = false, string $titreConfirm = 'Confirmer'): string
{
    $attrs = '';
    if ($confirmation) {
        $attrs = ' data-confirm="' . e($confirmation) . '" data-confirm-title="' . e($titreConfirm) . '" data-confirm-ok="' . e($libelle) . '"'
            . ($motif ? ' data-confirm-reason' : '')
            . ($classe === 'btn-soft-success' ? ' data-confirm-variant="info"' : '');
    }
    return '<form method="post" action="' . e(url('receptionniste/action-reservation.php')) . '" class="inline-form"' . $attrs . '>'
        . csrf_field()
        . '<input type="hidden" name="id" value="' . (int) $resa['id'] . '">'
        . '<input type="hidden" name="nouveau" value="' . e($nouveau) . '">'
        . '<input type="hidden" name="retour" value="' . e($retour) . '">'
        . ($motif ? '<input type="hidden" name="motif" value="">' : '')
        . '<button type="submit" class="btn btn-sm ' . e($classe) . '">' . icon($icone) . ' ' . e($libelle) . '</button></form>';
}

/** Actions possibles selon le statut. */
function actions_reservation(array $r, string $retour): string
{
    $h = '';
    switch ($r['statut']) {
        case 'en_attente':
            $h .= form_statut($r, 'confirmee', 'Confirmer', 'btn-soft-success', 'check', $retour);
            $h .= form_statut($r, 'annulee', 'Annuler', 'btn-soft-danger', 'x', $retour, 'La réservation ' . $r['reference'] . ' sera annulée.', true, 'Annuler la réservation ?');
            break;
        case 'confirmee':
            $h .= form_statut($r, 'arrivee', 'Arrivée', 'btn-soft-success', 'login', $retour);
            $h .= form_statut($r, 'annulee', 'Annuler', 'btn-soft-danger', 'x', $retour, 'La réservation ' . $r['reference'] . ' sera annulée.', true, 'Annuler la réservation ?');
            break;
        case 'arrivee':
            $h .= form_statut($r, 'terminee', 'Départ', 'btn-soft-success', 'logout', $retour,
                soldeReservation($r) > 0 ? 'Attention : il reste ' . prix(soldeReservation($r)) . ' à régler. Enregistrer le départ quand même ?' : 'Enregistrer le départ du client ?',
                false, 'Enregistrer le départ');
            break;
        case 'annulee':
            $h .= form_statut($r, 'confirmee', 'Réactiver', 'btn-soft-success', 'refresh', $retour, 'La réservation sera de nouveau confirmée si la chambre est libre.', false, 'Réactiver ?');
            break;
    }
    return $h;
}

function champ_recherche(string $nom, string $valeur, string $placeholder): string
{
    return '<div class="search-field">' . icon('search') . '<input type="search" name="' . e($nom) . '" value="' . e($valeur) . '" placeholder="' . e($placeholder) . '"></div>';
}

function carte_stat(string $libelle, string|int|float $valeur, string $detail, string $ico, array $opts = []): string
{
    $dec = $opts['decimals'] ?? 0;
    $suffixe = $opts['suffix'] ?? '';
    $ton = $opts['ton'] ?? '';
    return '<div class="stat-card ' . e($ton) . '"><div class="stat-icon">' . icon($ico) . '</div>'
        . '<p>' . e($libelle) . '</p>'
        . '<h2 data-count="' . e($valeur) . '" data-decimals="' . (int) $dec . '" data-suffix="' . e($suffixe) . '">' . e($valeur) . '</h2>'
        . '<span class="stat-description">' . e($detail) . '</span></div>';
}
