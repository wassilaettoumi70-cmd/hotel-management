<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Détruit complètement la session (variables + cookie)
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

// Nouvelle session uniquement pour afficher le message d'au revoir
session_start();
flash('info', 'Vous avez été déconnecté. À bientôt !');
redirect('index.php');
