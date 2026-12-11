<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exiger_personnel();

$retour = cible_sure($_POST['retour'] ?? '', url('receptionniste/reservations.php'));
if (!est_post()) {
    redirect($retour);
}
csrf_check();

$id      = (int) ($_POST['id'] ?? 0);
$nouveau = (string) ($_POST['nouveau'] ?? '');
$motif   = isset($_POST['motif']) ? trim((string) $_POST['motif']) : null;

if (!array_key_exists($nouveau, STATUTS_RESERVATION)) {
    flash('error', 'Statut invalide.');
    redirect($retour);
}

$r = changerStatutReservation($id, $nouveau, $motif);
$messages = [
    'confirmee' => 'Réservation confirmée.',
    'arrivee'   => 'Arrivée enregistrée : le client est en séjour.',
    'terminee'  => 'Départ enregistré. Séjour terminé.',
    'annulee'   => 'Réservation annulée.',
];
$r['ok'] ? flash('success', $messages[$nouveau] ?? 'Statut mis à jour.') : flash('error', $r['erreur'] ?? 'Action impossible.');
redirect($retour);
