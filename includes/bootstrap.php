<?php
/**
 * Point d'entrée commun à toutes les pages :
 * session sécurisée, configuration, base de données et fonctions utilitaires.
 */
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/admin_ui.php';
