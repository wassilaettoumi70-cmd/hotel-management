<?php
/**
 * Fonctions utilitaires : échappement, URLs, CSRF, messages flash,
 * authentification, formats et icônes.
 */

/* ---------- Affichage & URLs ---------- */

function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

function url(string $chemin = ''): string
{
    return BASE_URL . '/' . ltrim($chemin, '/');
}

/** URL d'un fichier statique avec version (évite les anciens caches). */
function asset(string $chemin): string
{
    $fichier = ROOT_PATH . '/' . ltrim($chemin, '/');
    $version = is_file($fichier) ? '?v=' . filemtime($fichier) : '';
    return url($chemin) . $version;
}

/** URL d'une image enregistrée en base (chemin relatif au projet). */
function image_url(?string $chemin, string $secours = 'assets/images/chambre-classique.jpg'): string
{
    $chemin = trim((string) $chemin);
    if ($chemin === '' || !is_file(ROOT_PATH . '/' . ltrim($chemin, '/'))) {
        $chemin = $secours;
    }
    return url($chemin);
}

function redirect(string $destination): never
{
    header('Location: ' . $destination);
    exit;
}

/** N'autorise que les redirections internes (anti open-redirect). */
function cible_sure(?string $cible, string $defaut): string
{
    $cible = (string) $cible;
    if ($cible !== '' && $cible[0] === '/' && !str_starts_with($cible, '//') && !str_contains($cible, '\\')) {
        return $cible;
    }
    return $defaut;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Vérifie le jeton CSRF d'une requête POST ; sinon arrête la requête. */
function csrf_check(): void
{
    $envoye = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals(csrf_token(), $envoye)) {
        http_response_code(419);
        die('Session expirée ou requête invalide. Retournez à la page précédente, actualisez-la puis réessayez.');
    }
}

function est_post(string $action = ''): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST'
        && ($action === '' || ($_POST['action'] ?? '') === $action);
}

/* ---------- Messages flash (affichés sous forme de notifications) ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ---------- Authentification ---------- */

function utilisateur_connecte(): ?array
{
    if (empty($_SESSION['utilisateur_id'])) {
        return null;
    }
    return [
        'id'     => (int) $_SESSION['utilisateur_id'],
        'nom'    => (string) ($_SESSION['utilisateur_nom'] ?? ''),
        'prenom' => (string) ($_SESSION['utilisateur_prenom'] ?? ''),
        'email'  => (string) ($_SESSION['utilisateur_email'] ?? ''),
        'role'   => (string) ($_SESSION['role'] ?? ''),
    ];
}

function accueil_du_role(string $role): string
{
    return match ($role) {
        'receptionniste' => url('receptionniste/index.php'),
        'responsable'    => url('responsable/index.php'),
        default          => url('client/index.php'),
    };
}

/** Exige une connexion (et éventuellement un rôle) sinon redirige vers la connexion. */
function exiger_role(array $rolesAutorises): array
{
    $u = utilisateur_connecte();
    if (!$u) {
        $retour = urlencode($_SERVER['REQUEST_URI'] ?? '');
        redirect(url('client/connexion.php') . '?redirect=' . $retour);
    }
    if (!in_array($u['role'], $rolesAutorises, true)) {
        http_response_code(403);
        flash('error', 'Vous n’avez pas accès à cette page.');
        redirect(accueil_du_role($u['role']));
    }
    return $u;
}

function exiger_personnel(): array
{
    return exiger_role(['receptionniste', 'responsable']);
}

function exiger_client(): array
{
    return exiger_role(['client']);
}

/* ---------- Formats ---------- */

function prix(float|int|string $montant, bool $avecDevise = true): string
{
    $texte = number_format((float) $montant, 2, ',', "\u{202F}");
    return $avecDevise ? $texte . "\u{00A0}" . DEVISE : $texte;
}

function date_fr(?string $date, bool $avecAnnee = true): string
{
    if (!$date) {
        return '—';
    }
    $t = strtotime($date);
    return $t ? date($avecAnnee ? 'd/m/Y' : 'd/m', $t) : '—';
}

function date_longue(?string $date): string
{
    if (!$date || !($t = strtotime($date))) {
        return '—';
    }
    $mois = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return date('j', $t) . ' ' . $mois[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function datetime_fr(?string $date): string
{
    return $date && ($t = strtotime($date)) ? date('d/m/Y H:i', $t) : '—';
}

function nombre_nuits(string $arrivee, string $depart): int
{
    return max(0, (int) ((strtotime($depart) - strtotime($arrivee)) / 86400));
}

function pluriel(int $n, string $singulier, ?string $pluriel = null): string
{
    return $n . ' ' . ($n > 1 ? ($pluriel ?? $singulier . 's') : $singulier);
}

function badge_statut(string $statut): string
{
    $libelle = STATUTS_RESERVATION[$statut] ?? $statut;
    return '<span class="badge badge-' . e($statut) . '">' . e($libelle) . '</span>';
}

function initiales(string $prenom, string $nom): string
{
    $a = mb_strtoupper(mb_substr(trim($prenom), 0, 1));
    $b = mb_strtoupper(mb_substr(trim($nom), 0, 1));
    return $a . $b ?: '?';
}

/* ---------- Pagination ---------- */

function pagination(int $total, int $parPage, int $page, array $params = []): string
{
    $pages = (int) ceil($total / $parPage);
    if ($pages <= 1) {
        return '';
    }
    $lien = function (int $p, string $texte, string $classe = '') use ($params): string {
        $params['page'] = $p;
        return '<a class="page-link ' . $classe . '" href="?' . e(http_build_query($params)) . '">' . $texte . '</a>';
    };
    $html = '<nav class="pagination" aria-label="Pagination">';
    if ($page > 1) {
        $html .= $lien($page - 1, '‹', 'prev');
    }
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) <= 1) {
            $html .= $lien($i, (string) $i, $i === $page ? 'active' : '');
        } elseif (abs($i - $page) === 2) {
            $html .= '<span class="page-gap">…</span>';
        }
    }
    if ($page < $pages) {
        $html .= $lien($page + 1, '›', 'next');
    }
    return $html . '</nav>';
}

/* ---------- Icônes (SVG intégrés, aucune dépendance externe) ---------- */

function icon(string $nom, string $classe = ''): string
{
    static $chemins = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'bed'       => '<path d="M3 18V6"/><path d="M3 14h18v4"/><path d="M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="1.6"/>',
        'calendar'  => '<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M8 2.5v4M16 2.5v4M3 10h18"/>',
        'users'     => '<path d="M16 20v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V20"/><circle cx="9.5" cy="7.5" r="3.5"/><path d="M21 20v-1.5a4 4 0 0 0-3-3.85M16 4.2a3.5 3.5 0 0 1 0 6.6"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'swap'      => '<path d="M4 8h14l-3-3M20 16H6l3 3"/>',
        'card'      => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19M6.5 15h3"/>',
        'x-circle'  => '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6M9 9l6 6"/>',
        'x'         => '<path d="M18 6 6 18M6 6l12 12"/>',
        'check'     => '<path d="m4.5 12.5 5 5 10-11"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 3 3 5-6"/>',
        'alert'     => '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4.5M12 17.5v.01"/>',
        'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/>',
        'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'edit'      => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/>',
        'trash'     => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        'eye'       => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
        'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 7 8.5 6 8.5-6"/>',
        'pin'       => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'wifi'      => '<path d="M2 9a15 15 0 0 1 20 0M5 12.5a10.5 10.5 0 0 1 14 0M8.5 16a5.5 5.5 0 0 1 7 0M12 19.5v.01"/>',
        'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'arrow-left'  => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'logout'    => '<path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3M16 8l4 4-4 4M20 12H9"/>',
        'login'     => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 8l-4 4 4 4M6 12h11"/>',
        'key'       => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/>',
        'shield'    => '<path d="M12 3 4.5 6v5.5c0 4.5 3.2 8 7.5 9.5 4.3-1.5 7.5-5 7.5-9.5V6L12 3Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'trending'  => '<path d="m3 17 6-6 4 4 8-9"/><path d="M15 6h6v6"/>',
        'sparkle'   => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3ZM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8L19 16Z"/>',
        'coffee'    => '<path d="M4 8h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V8ZM17 10h2a2 2 0 0 1 0 4h-2M8 3v2M12 3v2"/>',
        'snowflake' => '<path d="M12 2v20M4.2 7l15.6 10M19.8 7 4.2 17M9 3.5l3 2.5 3-2.5M9 20.5l3-2.5 3 2.5"/>',
        'tv'        => '<rect x="3" y="5" width="18" height="12" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'bath'      => '<path d="M3 12h18v2a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5v-2ZM6 12V6a2 2 0 0 1 3.5-1.3M6 19l-1 2M18 19l1 2"/>',
        'star'      => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'door'      => '<path d="M6 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17M4 21h16M14 12v.01"/>',
        'filter'    => '<path d="M3 5h18l-7 8.5V20l-4-2v-4.5L3 5Z"/>',
        'download'  => '<path d="M12 4v11M7 11l5 5 5-5M4 20h16"/>',
        'refresh'   => '<path d="M20 11a8 8 0 0 0-14.5-4M4 4v4h4M4 13a8 8 0 0 0 14.5 4M20 20v-4h-4"/>',
        'home'      => '<path d="m3 11 9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 13h18"/>',
    ];
    $contenu = $chemins[$nom] ?? $chemins['info'];
    return '<svg class="icon ' . e($classe) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . $contenu . '</svg>';
}

/* ---------- Gabarit commun : <head> et notifications ---------- */

/** Balises <head> communes (polices, styles, détection JavaScript). */
function head_commun(string $titre, string $description = '', array $feuilles = ['base', 'client']): string
{
    $html  = '<meta charset="UTF-8">' . "\n";
    $html .= '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n";
    $html .= '<title>' . e($titre) . '</title>' . "\n";
    if ($description !== '') {
        $html .= '<meta name="description" content="' . e($description) . '">' . "\n";
    }
    $html .= '<meta name="theme-color" content="#173b32">' . "\n";
    $html .= '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    $html .= '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    $html .= '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Inter:wght@400;500;600;700&display=swap">' . "\n";
    foreach ($feuilles as $feuille) {
        $html .= '<link rel="stylesheet" href="' . e(asset('assets/css/' . $feuille . '.css')) . '">' . "\n";
    }
    // Si JavaScript est indisponible, tout le contenu reste visible.
    $html .= '<script>document.documentElement.classList.replace("no-js","js");'
        . 'setTimeout(function(){if(!window.__mh){document.documentElement.classList.remove("js");document.documentElement.classList.add("no-js")}},3000)</script>' . "\n";
    return $html;
}

/** Affiche les messages flash sous forme de notifications. */
function notifications(): string
{
    $messages = flashes();
    $html = '<div class="toast-stack" role="status" aria-live="polite">';
    $icones = ['success' => 'check-circle', 'error' => 'alert', 'warning' => 'alert', 'info' => 'info'];
    foreach ($messages as $m) {
        $type = in_array($m['type'], ['success', 'error', 'warning', 'info'], true) ? $m['type'] : 'info';
        $html .= '<div class="toast toast-' . $type . '">' . icon($icones[$type])
            . '<div>' . e($m['message']) . '</div>'
            . '<button type="button" class="toast-close" aria-label="Fermer">' . icon('x') . '</button>'
            . '<span class="toast-bar"></span></div>';
    }
    return $html . '</div>';
}

/** Ouvre une modale rendue côté serveur (fermeture : lien $fermer ou touche Échap). */
function modale_debut(string $titre, string $surtitre, string $fermer, string $taille = ''): string
{
    return '<div class="modal-overlay" data-modal><div class="modal ' . e($taille) . '" role="dialog" aria-modal="true" aria-label="' . e($titre) . '">'
        . '<div class="modal-header"><p class="modal-eyebrow">' . e($surtitre) . '</p><h2 class="modal-title">' . e($titre) . '</h2>'
        . '<a href="' . e($fermer) . '" class="modal-close" data-close aria-label="Fermer">' . icon('x') . '</a></div>'
        . '<div class="modal-body">';
}

function modale_fin(): string
{
    return '</div></div></div>';
}

/** Affiche une liste d'erreurs de formulaire. */
function alerte_erreurs(array $erreurs): string
{
    if (!$erreurs) {
        return '';
    }
    $html = '<div class="alert alert-error" role="alert">' . icon('alert') . '<div>';
    $html .= count($erreurs) === 1 ? e($erreurs[0]) : '<ul><li>' . implode('</li><li>', array_map('e', $erreurs)) . '</li></ul>';
    return $html . '</div></div>';
}
