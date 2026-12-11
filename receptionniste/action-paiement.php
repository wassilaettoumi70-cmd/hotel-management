<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = exiger_personnel();

$retour = cible_sure($_POST['retour'] ?? '', url('receptionniste/paiements.php'));
if (!est_post()) {
    redirect($retour);
}
csrf_check();

$montant = (float) str_replace(',', '.', (string) ($_POST['montant'] ?? '0'));
$r = ajouterPaiement(
    (int) ($_POST['reservation_id'] ?? 0),
    $montant,
    (string) ($_POST['methode'] ?? ''),
    $_POST['note'] ?? null,
    $u['id']
);
$r['ok'] ? flash('success', 'Paiement de ' . prix($montant) . ' enregistré.') : flash('error', $r['erreur'] ?? 'Paiement impossible.');
redirect($retour);
