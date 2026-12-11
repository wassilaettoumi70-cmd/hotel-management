<?php
/**
 * Configuration générale de l'application.
 * Modifiez uniquement ce fichier pour changer le nom de l'hôtel,
 * la devise ou les types de chambres proposés.
 */

const HOTEL_NAME     = 'Maison Héritage';
const HOTEL_SUBTITLE = 'Hôtel & Spa · Maroc';
const HOTEL_EMAIL    = 'maisonheritage@gmail.com';
const HOTEL_PHONE    = ' 05 00 00 00 00';
const HOTEL_ADDRESS  = 'Rabat, Maroc';
const DEVISE         = 'DH';

/** Types de chambres proposés dans les formulaires. */
const TYPES_CHAMBRES = ['Classique', 'Supérieure', 'Familiale', 'Suite Junior', 'Suite Prestige'];

/** Libellés des statuts de réservation. */
const STATUTS_RESERVATION = [
    'en_attente' => 'En attente',
    'confirmee'  => 'Confirmée',
    'arrivee'    => 'En séjour',
    'terminee'   => 'Terminée',
    'annulee'    => 'Annulée',
];

const MODES_PAIEMENT = [
    'especes'  => 'Espèces',
    'carte'    => 'Carte bancaire',
    'virement' => 'Virement',
];

/**
 * URL de base du projet (ex. "/hotel-management" sous XAMPP, "" à la racine).
 * Détectée automatiquement à partir du dossier d'installation.
 */
(function () {
    $racine = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $doc    = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $base   = ($doc !== '' && str_starts_with($racine, $doc))
        ? substr($racine, strlen($doc))
        : '/hotel-management';
    define('BASE_URL', rtrim($base, '/'));
    define('ROOT_PATH', $racine);
})();
