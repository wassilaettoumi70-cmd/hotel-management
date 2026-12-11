<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$retour = cible_sure($_POST['retour'] ?? '', url('client/index.php'));

if (!est_post()) {
    redirect($retour);
}
csrf_check();

$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('error', 'Veuillez saisir une adresse e-mail valide.');
} else {
    try {
        abonnerNewsletter($email)
            ? flash('success', 'Merci ! Vous êtes inscrit(e) à la lettre Héritage.')
            : flash('info', 'Cette adresse est déjà inscrite à notre lettre.');
    } catch (PDOException $e) {
        error_log('Newsletter : ' . $e->getMessage());
        flash('error', 'Impossible de vous inscrire pour le moment.');
    }
}
redirect($retour);
