<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (!est_post()) {
    redirect('chambres.php');
}
csrf_check();

$chambreId = (int) ($_POST['chambre_id'] ?? 0);
$arrivee   = (string) ($_POST['date_arrivee'] ?? '');
$depart    = (string) ($_POST['date_depart'] ?? '');
$voyageurs = (int) ($_POST['nb_voyageurs'] ?? 1);
$notes     = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 500);

$retourDetails = 'details.php?' . http_build_query([
    'id' => $chambreId, 'arrivee' => $arrivee, 'depart' => $depart, 'voyageurs' => $voyageurs,
]) . '#reserver';

$utilisateur = utilisateur_connecte();

// Visiteur non connecté : on le renvoie vers la connexion puis vers sa sélection
if (!$utilisateur) {
    flash('info', 'Connectez-vous ou créez un compte pour finaliser votre réservation.');
    redirect('connexion.php?redirect=' . urlencode(url('client/' . $retourDetails)));
}
if ($utilisateur['role'] !== 'client') {
    flash('error', 'Les comptes du personnel créent les réservations depuis l’espace réception.');
    redirect(accueil_du_role($utilisateur['role']));
}

$resultat = creerReservation($utilisateur['id'], $chambreId, $arrivee, $depart, $voyageurs, $notes, 'en_attente', $utilisateur['id']);

if (!$resultat['ok']) {
    flash('error', $resultat['erreur']);
    redirect($retourDetails);
}

flash('success', 'Demande enregistrée (réf. ' . $resultat['reference'] . '). Notre réception la confirmera très prochainement.');
redirect('mes-reservations.php');
