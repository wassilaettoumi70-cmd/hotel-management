<?php
/**
 * Couche d'accès aux données (chambres, réservations, clients, paiements, statistiques).
 * Toutes les requêtes sont préparées (protection contre l'injection SQL).
 */

function db(): PDO
{
    global $pdo;
    return $pdo;
}

/** Statuts qui bloquent une chambre sur une période. */
const STATUTS_ACTIFS = ['en_attente', 'confirmee', 'arrivee'];

/* =====================================================================
   CHAMBRES
   ===================================================================== */

/**
 * Récupérer les chambres selon les filtres.
 * $arrivee/$depart : ne garde que les chambres libres sur la période.
 */
function getChambres(
    string $recherche = '',
    string $type = '',
    string $disponibilite = '',
    ?string $arrivee = null,
    ?string $depart = null,
    int $voyageurs = 0
): array {
    $sql = "SELECT c.* FROM chambres c WHERE 1=1";
    $params = [];

    if ($recherche !== '') {
        $sql .= " AND (c.numero LIKE :r1 OR c.type LIKE :r2 OR c.description LIKE :r3)";
        $params['r1'] = $params['r2'] = $params['r3'] = '%' . $recherche . '%';
    }
    if ($type !== '') {
        $sql .= " AND c.type = :type";
        $params['type'] = $type;
    }
    if ($disponibilite !== '') {
        $sql .= " AND c.disponible = :dispo";
        $params['dispo'] = (int) $disponibilite;
    }
    if ($voyageurs > 0) {
        $sql .= " AND c.capacite >= :voy";
        $params['voy'] = $voyageurs;
    }
    if ($arrivee && $depart) {
        $sql .= " AND NOT EXISTS (
                    SELECT 1 FROM reservations r
                    WHERE r.chambre_id = c.id
                      AND r.statut IN ('en_attente','confirmee','arrivee')
                      AND r.date_arrivee < :depart AND r.date_depart > :arrivee)";
        $params['arrivee'] = $arrivee;
        $params['depart'] = $depart;
    }

    $stmt = db()->prepare($sql . " ORDER BY c.numero ASC");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getTypesChambres(): array
{
    $types = db()->query("SELECT DISTINCT type FROM chambres ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
    return $types ?: [];
}

/** Types proposés dans les formulaires (liste officielle + types déjà présents en base). */
function typesPourFormulaire(?string $typeActuel = null): array
{
    $types = TYPES_CHAMBRES;
    foreach (array_merge(getTypesChambres(), $typeActuel ? [$typeActuel] : []) as $t) {
        if (!in_array($t, $types, true)) {
            $types[] = $t;
        }
    }
    return $types;
}

function countChambres(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM chambres")->fetchColumn();
}

function getChambreById(int $id): ?array
{
    $stmt = db()->prepare("SELECT * FROM chambres WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Ajouter une chambre. Retourne false si le numéro existe déjà. */
function ajouterChambre(
    string $numero,
    string $type,
    float $prix,
    int $capacite,
    int $disponible,
    string $description = '',
    string $image = ''
): bool {
    $stmt = db()->prepare("SELECT COUNT(*) FROM chambres WHERE numero = ?");
    $stmt->execute([$numero]);
    if ((int) $stmt->fetchColumn() > 0) {
        return false;
    }

    $stmt = db()->prepare(
        "INSERT INTO chambres (numero, type, prix, capacite, disponible, description, image)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$numero, $type, $prix, $capacite, $disponible, $description, $image !== '' ? $image : null]);
    return true;
}

/** Modifier une chambre. Retourne false si le numéro appartient à une autre chambre. */
function modifierChambre(
    int $id,
    string $numero,
    string $type,
    float $prix,
    int $capacite,
    int $disponible,
    string $description = '',
    ?string $image = null
): bool {
    $stmt = db()->prepare("SELECT COUNT(*) FROM chambres WHERE numero = ? AND id != ?");
    $stmt->execute([$numero, $id]);
    if ((int) $stmt->fetchColumn() > 0) {
        return false;
    }

    if ($image !== null) {
        $stmt = db()->prepare(
            "UPDATE chambres SET numero=?, type=?, prix=?, capacite=?, disponible=?, description=?, image=? WHERE id=?"
        );
        $stmt->execute([$numero, $type, $prix, $capacite, $disponible, $description, $image, $id]);
    } else {
        $stmt = db()->prepare(
            "UPDATE chambres SET numero=?, type=?, prix=?, capacite=?, disponible=?, description=? WHERE id=?"
        );
        $stmt->execute([$numero, $type, $prix, $capacite, $disponible, $description, $id]);
    }
    return true;
}

/** Supprimer une chambre (échoue si elle a des réservations : clé étrangère). */
function supprimerChambre(int $id): bool
{
    $stmt = db()->prepare("DELETE FROM chambres WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

function chambreADesReservations(int $id): bool
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM reservations WHERE chambre_id = ?");
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn() > 0;
}

/** Une chambre est-elle libre sur la période ? (hors réservation ignorée) */
function chambreEstLibre(int $chambreId, string $arrivee, string $depart, ?int $ignorer = null): bool
{
    $sql = "SELECT COUNT(*) FROM reservations
            WHERE chambre_id = ? AND statut IN ('en_attente','confirmee','arrivee')
              AND date_arrivee < ? AND date_depart > ?";
    $params = [$chambreId, $depart, $arrivee];
    if ($ignorer) {
        $sql .= " AND id != ?";
        $params[] = $ignorer;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() === 0;
}

/** Périodes déjà réservées d'une chambre (à venir). */
function periodesOccupees(int $chambreId): array
{
    $stmt = db()->prepare(
        "SELECT date_arrivee, date_depart FROM reservations
         WHERE chambre_id = ? AND statut IN ('en_attente','confirmee','arrivee') AND date_depart >= CURDATE()
         ORDER BY date_arrivee"
    );
    $stmt->execute([$chambreId]);
    return $stmt->fetchAll();
}

/* =====================================================================
   RÉSERVATIONS
   ===================================================================== */

const SQL_RESERVATION = "SELECT r.*, c.numero, c.type, c.image, c.prix AS prix_nuit,
        u.nom, u.prenom, u.email, u.telephone,
        COALESCE((SELECT SUM(p.montant) FROM paiements p WHERE p.reservation_id = r.id), 0) AS paye
    FROM reservations r
    JOIN chambres c ON c.id = r.chambre_id
    JOIN utilisateurs u ON u.id = r.client_id";

function clauseReservations(array $f, array &$params): string
{
    $where = ' WHERE 1=1';

    if (!empty($f['q'])) {
        $where .= " AND (r.reference LIKE :q1 OR u.nom LIKE :q2 OR u.prenom LIKE :q3
                    OR u.email LIKE :q4 OR c.numero LIKE :q5
                    OR CONCAT(u.prenom,' ',u.nom) LIKE :q6)";
        foreach (['q1', 'q2', 'q3', 'q4', 'q5', 'q6'] as $k) {
            $params[$k] = '%' . $f['q'] . '%';
        }
    }
    if (!empty($f['statut'])) {
        $liste = (array) $f['statut'];
        $marques = [];
        foreach ($liste as $i => $s) {
            $marques[] = ':st' . $i;
            $params['st' . $i] = $s;
        }
        $where .= ' AND r.statut IN (' . implode(',', $marques) . ')';
    }
    if (!empty($f['client_id'])) {
        $where .= ' AND r.client_id = :client';
        $params['client'] = (int) $f['client_id'];
    }
    if (!empty($f['chambre_id'])) {
        $where .= ' AND r.chambre_id = :chambre';
        $params['chambre'] = (int) $f['chambre_id'];
    }
    if (!empty($f['du'])) {
        $where .= ' AND r.date_arrivee >= :du';
        $params['du'] = $f['du'];
    }
    if (!empty($f['au'])) {
        $where .= ' AND r.date_arrivee <= :au';
        $params['au'] = $f['au'];
    }
    if (!empty($f['arrive_le'])) {
        $where .= ' AND r.date_arrivee = :arrive_le';
        $params['arrive_le'] = $f['arrive_le'];
    }
    if (!empty($f['part_le'])) {
        $where .= ' AND r.date_depart = :part_le';
        $params['part_le'] = $f['part_le'];
    }
    return $where;
}

function getReservations(array $filtres = [], int $limite = 0, int $decalage = 0, string $ordre = 'r.created_at DESC'): array
{
    $params = [];
    $sql = SQL_RESERVATION . clauseReservations($filtres, $params) . ' ORDER BY ' . $ordre;
    if ($limite > 0) {
        $sql .= ' LIMIT ' . (int) $limite . ' OFFSET ' . (int) $decalage;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function countReservations(array $filtres = []): int
{
    $params = [];
    $sql = "SELECT COUNT(*) FROM reservations r
            JOIN chambres c ON c.id = r.chambre_id
            JOIN utilisateurs u ON u.id = r.client_id" . clauseReservations($filtres, $params);
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function getReservationById(int $id): ?array
{
    $stmt = db()->prepare(SQL_RESERVATION . ' WHERE r.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function soldeReservation(array $reservation): float
{
    return max(0, round((float) $reservation['montant_total'] - (float) $reservation['paye'], 2));
}

/**
 * Créer une réservation (transaction + verrou sur la chambre : pas de double réservation).
 * @return array{ok:bool, erreur?:string, id?:int, reference?:string}
 */
function creerReservation(
    int $clientId,
    int $chambreId,
    string $arrivee,
    string $depart,
    int $voyageurs,
    ?string $notes = null,
    string $statut = 'en_attente',
    ?int $creePar = null,
    bool $autoriserPasse = false
): array {
    $dA = DateTime::createFromFormat('Y-m-d', $arrivee);
    $dD = DateTime::createFromFormat('Y-m-d', $depart);
    if (!$dA || !$dD || $dA->format('Y-m-d') !== $arrivee || $dD->format('Y-m-d') !== $depart) {
        return ['ok' => false, 'erreur' => 'Veuillez saisir des dates valides.'];
    }
    if (!$autoriserPasse && $arrivee < date('Y-m-d')) {
        return ['ok' => false, 'erreur' => 'La date d’arrivée ne peut pas être dans le passé.'];
    }
    if ($depart <= $arrivee) {
        return ['ok' => false, 'erreur' => 'La date de départ doit être postérieure à la date d’arrivée.'];
    }
    $nuits = nombre_nuits($arrivee, $depart);
    if ($nuits > 60) {
        return ['ok' => false, 'erreur' => 'Un séjour ne peut pas dépasser 60 nuits.'];
    }

    $pdo = db();
    $propre = !$pdo->inTransaction(); // sinon, la transaction de l'appelant est utilisée
    try {
        if ($propre) {
            $pdo->beginTransaction();
        }

        $stmt = $pdo->prepare("SELECT * FROM chambres WHERE id = ? FOR UPDATE");
        $stmt->execute([$chambreId]);
        $chambre = $stmt->fetch();

        if (!$chambre) {
            if ($propre) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'erreur' => 'Cette chambre est introuvable.'];
        }
        if ((int) $chambre['disponible'] !== 1) {
            if ($propre) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'erreur' => 'Cette chambre n’est pas réservable actuellement.'];
        }
        if ($voyageurs < 1 || $voyageurs > (int) $chambre['capacite']) {
            if ($propre) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'erreur' => 'Cette chambre accueille de 1 à ' . (int) $chambre['capacite'] . ' voyageur(s).'];
        }
        if (!chambreEstLibre($chambreId, $arrivee, $depart)) {
            if ($propre) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'erreur' => 'Cette chambre est déjà réservée sur ces dates. Choisissez d’autres dates.'];
        }

        $reference = 'MH-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $montant = $nuits * (float) $chambre['prix'];

        $stmt = $pdo->prepare(
            "INSERT INTO reservations
             (reference, client_id, chambre_id, date_arrivee, date_depart, nb_voyageurs, montant_total, statut, notes, cree_par)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $reference, $clientId, $chambreId, $arrivee, $depart, $voyageurs,
            $montant, $statut, ($notes !== null && trim($notes) !== '') ? trim($notes) : null, $creePar,
        ]);
        $id = (int) $pdo->lastInsertId();
        if ($propre) {
            $pdo->commit();
        }

        return ['ok' => true, 'id' => $id, 'reference' => $reference];
    } catch (Throwable $e) {
        if ($propre && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('creerReservation : ' . $e->getMessage());
        return ['ok' => false, 'erreur' => 'Impossible d’enregistrer la réservation. Veuillez réessayer.'];
    }
}

/**
 * Changer le statut d'une réservation en respectant le cycle de vie :
 * en_attente → confirmee → arrivee → terminee (annulation possible avant l'arrivée).
 * @return array{ok:bool, erreur?:string}
 */
function changerStatutReservation(int $id, string $nouveau, ?string $motif = null): array
{
    $resa = getReservationById($id);
    if (!$resa) {
        return ['ok' => false, 'erreur' => 'Réservation introuvable.'];
    }

    $transitions = [
        'en_attente' => ['confirmee', 'annulee'],
        'confirmee'  => ['arrivee', 'annulee'],
        'arrivee'    => ['terminee'],
        'annulee'    => ['confirmee'],
        'terminee'   => [],
    ];
    if (!in_array($nouveau, $transitions[$resa['statut']] ?? [], true)) {
        return ['ok' => false, 'erreur' => 'Ce changement de statut n’est pas possible.'];
    }

    if ($resa['statut'] === 'annulee' && !chambreEstLibre((int) $resa['chambre_id'], $resa['date_arrivee'], $resa['date_depart'], $id)) {
        return ['ok' => false, 'erreur' => 'La chambre a été réservée par un autre client sur ces dates : réactivation impossible.'];
    }

    $sql = "UPDATE reservations SET statut = :statut";
    $params = ['statut' => $nouveau, 'id' => $id];

    if ($nouveau === 'arrivee') {
        $sql .= ", arrivee_le = NOW()";
    } elseif ($nouveau === 'terminee') {
        $sql .= ", depart_le = NOW()";
    } elseif ($nouveau === 'annulee') {
        $sql .= ", annulee_le = NOW(), motif_annulation = :motif";
        $params['motif'] = $motif !== null && trim($motif) !== '' ? mb_substr(trim($motif), 0, 255) : null;
    } elseif ($resa['statut'] === 'annulee') {
        $sql .= ", annulee_le = NULL, motif_annulation = NULL";
    }

    $stmt = db()->prepare($sql . " WHERE id = :id");
    $stmt->execute($params);
    return ['ok' => true];
}

/** Annulation par le client : uniquement avant l'arrivée. */
function annulerReservationClient(int $id, int $clientId): array
{
    $resa = getReservationById($id);
    if (!$resa || (int) $resa['client_id'] !== $clientId) {
        return ['ok' => false, 'erreur' => 'Réservation introuvable.'];
    }
    if (!in_array($resa['statut'], ['en_attente', 'confirmee'], true) || $resa['date_arrivee'] <= date('Y-m-d')) {
        return ['ok' => false, 'erreur' => 'Cette réservation ne peut plus être annulée en ligne. Contactez la réception.'];
    }
    return changerStatutReservation($id, 'annulee', 'Annulée par le client');
}

/* =====================================================================
   PAIEMENTS
   ===================================================================== */

function clausePaiements(array $f, array &$params): string
{
    $where = ' WHERE 1=1';
    if (!empty($f['q'])) {
        $where .= " AND (r.reference LIKE :q1 OR u.nom LIKE :q2 OR u.prenom LIKE :q3 OR c.numero LIKE :q4)";
        foreach (['q1', 'q2', 'q3', 'q4'] as $k) {
            $params[$k] = '%' . $f['q'] . '%';
        }
    }
    if (!empty($f['methode'])) {
        $where .= ' AND p.methode = :methode';
        $params['methode'] = $f['methode'];
    }
    if (!empty($f['du'])) {
        $where .= ' AND DATE(p.created_at) >= :du';
        $params['du'] = $f['du'];
    }
    if (!empty($f['au'])) {
        $where .= ' AND DATE(p.created_at) <= :au';
        $params['au'] = $f['au'];
    }
    return $where;
}

const SQL_PAIEMENT_JOINTURES = " FROM paiements p
    JOIN reservations r ON r.id = p.reservation_id
    JOIN utilisateurs u ON u.id = r.client_id
    JOIN chambres c ON c.id = r.chambre_id";

function getPaiements(array $filtres = [], int $limite = 0, int $decalage = 0): array
{
    $params = [];
    $sql = "SELECT p.*, r.reference, r.montant_total, u.nom, u.prenom, c.numero,
                   (SELECT CONCAT(prenom,' ',nom) FROM utilisateurs WHERE id = p.enregistre_par) AS agent"
        . SQL_PAIEMENT_JOINTURES . clausePaiements($filtres, $params) . ' ORDER BY p.created_at DESC, p.id DESC';
    if ($limite > 0) {
        $sql .= ' LIMIT ' . (int) $limite . ' OFFSET ' . (int) $decalage;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function countPaiements(array $filtres = []): int
{
    $params = [];
    $stmt = db()->prepare("SELECT COUNT(*)" . SQL_PAIEMENT_JOINTURES . clausePaiements($filtres, $params));
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function totalPaiements(array $filtres = []): float
{
    $params = [];
    $stmt = db()->prepare("SELECT COALESCE(SUM(p.montant),0)" . SQL_PAIEMENT_JOINTURES . clausePaiements($filtres, $params));
    $stmt->execute($params);
    return (float) $stmt->fetchColumn();
}

function getPaiementsReservation(int $reservationId): array
{
    $stmt = db()->prepare(
        "SELECT p.*, (SELECT CONCAT(prenom,' ',nom) FROM utilisateurs WHERE id = p.enregistre_par) AS agent
         FROM paiements p WHERE p.reservation_id = ? ORDER BY p.created_at DESC, p.id DESC"
    );
    $stmt->execute([$reservationId]);
    return $stmt->fetchAll();
}

/** Réservations sur lesquelles un paiement est encore possible (solde > 0). */
function reservationsAvecSolde(): array
{
    $liste = getReservations(['statut' => ['en_attente', 'confirmee', 'arrivee', 'terminee']], 0, 0, 'r.date_arrivee DESC');
    return array_values(array_filter($liste, fn ($r) => soldeReservation($r) > 0));
}

function ajouterPaiement(int $reservationId, float $montant, string $methode, ?string $note, ?int $agentId): array
{
    $resa = getReservationById($reservationId);
    if (!$resa) {
        return ['ok' => false, 'erreur' => 'Réservation introuvable.'];
    }
    if ($resa['statut'] === 'annulee') {
        return ['ok' => false, 'erreur' => 'Impossible d’encaisser un paiement sur une réservation annulée.'];
    }
    if (!isset(MODES_PAIEMENT[$methode])) {
        return ['ok' => false, 'erreur' => 'Mode de paiement invalide.'];
    }
    if ($montant <= 0) {
        return ['ok' => false, 'erreur' => 'Le montant doit être supérieur à 0.'];
    }
    $solde = soldeReservation($resa);
    if ($montant - $solde > 0.009) {
        return ['ok' => false, 'erreur' => 'Le montant dépasse le solde restant (' . prix($solde) . ').'];
    }

    $stmt = db()->prepare(
        "INSERT INTO paiements (reservation_id, montant, methode, note, enregistre_par) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $reservationId, round($montant, 2), $methode,
        $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 255) : null,
        $agentId,
    ]);
    return ['ok' => true];
}

/* =====================================================================
   CLIENTS
   ===================================================================== */

function getClients(string $recherche = '', int $limite = 0, int $decalage = 0): array
{
    $params = [];
    $sql = "SELECT u.*,
                   (SELECT COUNT(*) FROM reservations r WHERE r.client_id = u.id AND r.statut <> 'annulee') AS nb_reservations,
                   (SELECT COALESCE(SUM(p.montant),0) FROM paiements p JOIN reservations r ON r.id = p.reservation_id
                     WHERE r.client_id = u.id) AS total_paye
            FROM utilisateurs u WHERE u.role = 'client'";
    if ($recherche !== '') {
        $sql .= " AND (u.nom LIKE :a OR u.prenom LIKE :b OR u.email LIKE :c OR u.telephone LIKE :d
                       OR CONCAT(u.prenom,' ',u.nom) LIKE :e)";
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $params[$k] = '%' . $recherche . '%';
        }
    }
    $sql .= " ORDER BY u.created_at DESC, u.id DESC";
    if ($limite > 0) {
        $sql .= ' LIMIT ' . (int) $limite . ' OFFSET ' . (int) $decalage;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function countClients(string $recherche = ''): int
{
    $params = [];
    $sql = "SELECT COUNT(*) FROM utilisateurs u WHERE u.role = 'client'";
    if ($recherche !== '') {
        $sql .= " AND (u.nom LIKE :a OR u.prenom LIKE :b OR u.email LIKE :c OR u.telephone LIKE :d
                       OR CONCAT(u.prenom,' ',u.nom) LIKE :e)";
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $params[$k] = '%' . $recherche . '%';
        }
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function getUtilisateurById(int $id): ?array
{
    $stmt = db()->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function emailExiste(string $email, ?int $sauf = null): bool
{
    $sql = "SELECT COUNT(*) FROM utilisateurs WHERE email = ?";
    $params = [$email];
    if ($sauf) {
        $sql .= " AND id != ?";
        $params[] = $sauf;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Valide les champs communs d'un utilisateur. Retourne la liste des erreurs.
 */
function validerIdentite(string $nom, string $prenom, string $email, string $telephone, bool $emailObligatoire, ?int $sauf = null): array
{
    $erreurs = [];
    if ($nom === '' || $prenom === '') {
        $erreurs[] = 'Le nom et le prénom sont obligatoires.';
    }
    if (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100) {
        $erreurs[] = 'Le nom et le prénom ne doivent pas dépasser 100 caractères.';
    }
    if ($email === '' && $emailObligatoire) {
        $erreurs[] = 'L’adresse e-mail est obligatoire.';
    } elseif ($email !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'Veuillez saisir une adresse e-mail valide.';
        } elseif (emailExiste($email, $sauf)) {
            $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
        }
    }
    if ($telephone !== '' && !preg_match('/^[0-9+().\s-]{6,30}$/', $telephone)) {
        $erreurs[] = 'Le numéro de téléphone est invalide.';
    }
    return $erreurs;
}

/** Crée un client (avec ou sans compte de connexion). Retourne l'id. */
function creerClient(string $nom, string $prenom, ?string $email, ?string $telephone, ?string $motDePasse = null): int
{
    $stmt = db()->prepare(
        "INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role)
         VALUES (?, ?, ?, ?, ?, 'client')"
    );
    $stmt->execute([
        $nom, $prenom,
        $email !== null && $email !== '' ? $email : null,
        $telephone !== null && $telephone !== '' ? $telephone : null,
        $motDePasse ? password_hash($motDePasse, PASSWORD_DEFAULT) : null,
    ]);
    return (int) db()->lastInsertId();
}

function modifierUtilisateur(int $id, string $nom, string $prenom, ?string $email, ?string $telephone): void
{
    $stmt = db()->prepare("UPDATE utilisateurs SET nom=?, prenom=?, email=?, telephone=? WHERE id=?");
    $stmt->execute([
        $nom, $prenom,
        $email !== null && $email !== '' ? $email : null,
        $telephone !== null && $telephone !== '' ? $telephone : null,
        $id,
    ]);
}

function supprimerClient(int $id): array
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM reservations WHERE client_id = ?");
    $stmt->execute([$id]);
    if ((int) $stmt->fetchColumn() > 0) {
        return ['ok' => false, 'erreur' => 'Ce client possède des réservations : il ne peut pas être supprimé.'];
    }
    $stmt = db()->prepare("DELETE FROM utilisateurs WHERE id = ? AND role = 'client'");
    $stmt->execute([$id]);
    return ['ok' => $stmt->rowCount() > 0, 'erreur' => 'Client introuvable.'];
}

function changerMotDePasse(int $id, string $nouveau): void
{
    $stmt = db()->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?");
    $stmt->execute([password_hash($nouveau, PASSWORD_DEFAULT), $id]);
}

/** Ouvre la session d'un utilisateur authentifié. */
function ouvrirSession(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['utilisateur_id']     = (int) $u['id'];
    $_SESSION['utilisateur_nom']    = $u['nom'];
    $_SESSION['utilisateur_prenom'] = $u['prenom'];
    $_SESSION['utilisateur_email']  = $u['email'];
    $_SESSION['role']               = $u['role'];
}

/* =====================================================================
   PERSONNEL (réceptionnistes et responsables)
   ===================================================================== */

function getPersonnel(): array
{
    return db()->query(
        "SELECT * FROM utilisateurs WHERE role IN ('receptionniste','responsable') ORDER BY role DESC, nom, prenom"
    )->fetchAll();
}

function creerPersonnel(string $nom, string $prenom, string $email, ?string $telephone, string $role, string $motDePasse): int
{
    $stmt = db()->prepare(
        "INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role) VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $nom, $prenom, $email,
        $telephone !== null && $telephone !== '' ? $telephone : null,
        password_hash($motDePasse, PASSWORD_DEFAULT), $role,
    ]);
    return (int) db()->lastInsertId();
}

function modifierRolePersonnel(int $id, string $role): void
{
    $stmt = db()->prepare("UPDATE utilisateurs SET role = ? WHERE id = ? AND role <> 'client'");
    $stmt->execute([$role, $id]);
}

function basculerActifUtilisateur(int $id): void
{
    $stmt = db()->prepare("UPDATE utilisateurs SET actif = 1 - actif WHERE id = ?");
    $stmt->execute([$id]);
}

function nombreResponsablesActifs(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM utilisateurs WHERE role='responsable' AND actif = 1")->fetchColumn();
}

/* =====================================================================
   NEWSLETTER
   ===================================================================== */

function abonnerNewsletter(string $email): bool
{
    $stmt = db()->prepare("INSERT IGNORE INTO newsletter_abonnes (email) VALUES (?)");
    $stmt->execute([$email]);
    return $stmt->rowCount() > 0;
}

/* =====================================================================
   STATISTIQUES
   ===================================================================== */

function statsTableauDeBord(): array
{
    $pdo = db();
    $aujourdhui = date('Y-m-d');
    $debutMois  = date('Y-m-01');

    $un = fn (string $sql, array $p = []) => (function () use ($pdo, $sql, $p) {
        $s = $pdo->prepare($sql);
        $s->execute($p);
        return $s->fetchColumn();
    })();

    $totalChambres = (int) $un("SELECT COUNT(*) FROM chambres");
    $disponibles   = (int) $un("SELECT COUNT(*) FROM chambres WHERE disponible = 1");
    $enSejour      = (int) $un("SELECT COUNT(*) FROM reservations WHERE statut = 'arrivee'");

    $stats = [
        'total_chambres'    => $totalChambres,
        'chambres_dispo'    => $disponibles,
        'chambres_indispo'  => $totalChambres - $disponibles,
        'en_sejour'         => $enSejour,
        'occupation'        => $disponibles > 0 ? min(100, (int) round($enSejour / $disponibles * 100)) : 0,
        'arrivees_jour'     => (int) $un("SELECT COUNT(*) FROM reservations WHERE date_arrivee = ? AND statut IN ('en_attente','confirmee')", [$aujourdhui]),
        'departs_jour'      => (int) $un("SELECT COUNT(*) FROM reservations WHERE date_depart = ? AND statut = 'arrivee'", [$aujourdhui]),
        'en_attente'        => (int) $un("SELECT COUNT(*) FROM reservations WHERE statut = 'en_attente'"),
        'total_reservations'=> (int) $un("SELECT COUNT(*) FROM reservations"),
        'annulees'          => (int) $un("SELECT COUNT(*) FROM reservations WHERE statut = 'annulee'"),
        'total_clients'     => (int) $un("SELECT COUNT(*) FROM utilisateurs WHERE role = 'client'"),
        'encaisse_jour'     => (float) $un("SELECT COALESCE(SUM(montant),0) FROM paiements WHERE DATE(created_at) = ?", [$aujourdhui]),
        'encaisse_mois'     => (float) $un("SELECT COALESCE(SUM(montant),0) FROM paiements WHERE DATE(created_at) >= ?", [$debutMois]),
        'a_encaisser'       => (float) $un(
            "SELECT COALESCE(SUM(r.montant_total - COALESCE(p.paye,0)),0)
             FROM reservations r
             LEFT JOIN (SELECT reservation_id, SUM(montant) AS paye FROM paiements GROUP BY reservation_id) p ON p.reservation_id = r.id
             WHERE r.statut IN ('confirmee','arrivee','terminee','en_attente')"
        ),
    ];
    return $stats;
}

/** Montants encaissés sur les N derniers mois (mois manquants = 0). */
function encaissementsParMois(int $nombre = 6): array
{
    $mois = ['', 'Janv', 'Févr', 'Mars', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc'];
    $resultat = [];
    for ($i = $nombre - 1; $i >= 0; $i--) {
        $t = strtotime(date('Y-m-01') . " -$i months");
        $resultat[date('Y-m', $t)] = ['label' => $mois[(int) date('n', $t)], 'total' => 0.0, 'reservations' => 0];
    }
    $debut = date('Y-m-01', strtotime(date('Y-m-01') . ' -' . ($nombre - 1) . ' months'));

    $stmt = db()->prepare(
        "SELECT DATE_FORMAT(created_at,'%Y-%m') AS m, SUM(montant) AS total
         FROM paiements WHERE DATE(created_at) >= ? GROUP BY m"
    );
    $stmt->execute([$debut]);
    foreach ($stmt->fetchAll() as $l) {
        if (isset($resultat[$l['m']])) {
            $resultat[$l['m']]['total'] = (float) $l['total'];
        }
    }

    $stmt = db()->prepare(
        "SELECT DATE_FORMAT(date_arrivee,'%Y-%m') AS m, COUNT(*) AS n
         FROM reservations WHERE statut <> 'annulee' AND date_arrivee >= ? GROUP BY m"
    );
    $stmt->execute([$debut]);
    foreach ($stmt->fetchAll() as $l) {
        if (isset($resultat[$l['m']])) {
            $resultat[$l['m']]['reservations'] = (int) $l['n'];
        }
    }
    return array_values($resultat);
}

/** Répartition par type de chambre : réservations (hors annulées) et chiffre d'affaires réservé. */
function repartitionParType(?string $du = null, ?string $au = null): array
{
    $sql = "SELECT c.type, COUNT(r.id) AS nb, COALESCE(SUM(r.montant_total),0) AS montant,
                   COALESCE(SUM(DATEDIFF(r.date_depart, r.date_arrivee)),0) AS nuits
            FROM chambres c
            LEFT JOIN reservations r ON r.chambre_id = c.id AND r.statut <> 'annulee'";
    $params = [];
    if ($du) {
        $sql .= " AND r.date_arrivee >= :du";
        $params['du'] = $du;
    }
    if ($au) {
        $sql .= " AND r.date_arrivee <= :au";
        $params['au'] = $au;
    }
    $stmt = db()->prepare($sql . " GROUP BY c.type ORDER BY montant DESC");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function meilleursClients(int $nombre = 5): array
{
    $stmt = db()->prepare(
        "SELECT u.id, u.nom, u.prenom, COUNT(r.id) AS nb, COALESCE(SUM(r.montant_total),0) AS montant
         FROM utilisateurs u JOIN reservations r ON r.client_id = u.id AND r.statut <> 'annulee'
         WHERE u.role = 'client' GROUP BY u.id ORDER BY montant DESC LIMIT " . (int) $nombre
    );
    $stmt->execute();
    return $stmt->fetchAll();
}
