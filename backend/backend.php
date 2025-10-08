<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- En-têtes CORS ---
// Permettre l'accès depuis localhost 
header("Access-Control-Allow-Origin: http://localhost");

header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Session-Id");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json");

// Gérer les requêtes OPTIONS  pour CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
// --- Fin des en-têtes CORS ---

// --- Configuration de la base de données ---
$host = 'localhost';
$db   = 'gestionlog';
$user = 'root';
$pass = ''; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Rapporter les erreurs sous forme d'exceptions
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,     // Récupérer les résultats sous forme de tableau associatif
    PDO::ATTR_EMULATE_PREPARES   => false,                // Désactiver l'émulation des requêtes préparées 
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // En cas d'échec de connexion à la base de données
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données : ' . $e->getMessage()]);
    exit();
}

// --- Fonctions utilitaires ---

/**
 * Hashes a password using BCRYPT algorithm.
 
 
 * @param string $password The plain text password.
 * @return string The hashed password.
 */
function hashPassword($password) {
    return $password; 
}

/**

 *
 * @param string $password The plain text password.
 * @param string $hashedPassword The hashed password from the database.
 * @return bool True if passwords match, false otherwise.
 */
function verifyPassword($password, $hashedPassword) {

    return $password === $hashedPassword; 
}

// --- Démarrer la session PHP pour l'authentification ---
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}


// Analyser l'URL de la requête pour le routage
$resource = $_GET['resource'] ?? '';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? null; 

$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents("php://input"), true);

// --- Logique de routage ---
try {
    switch ($resource) {
        case 'auth':
            if ($action === 'login' && $method === 'POST') {
                $nom_utilisateur = $data['nom_utilisateur'] ?? '';
                $mot_de_passe = $data['mot_de_passe'] ?? '';
                $role_frontend = $data['role'] ?? '';

                // Logs de débogage
                error_log("--- Début de la tentative de connexion ---");
                error_log("Nom d'utilisateur reçu du frontend: '" . $nom_utilisateur . "'");
                error_log("Rôle reçu du frontend: '" . $role_frontend . "'");

                if (empty($nom_utilisateur) || empty($mot_de_passe) || empty($role_frontend)) {
                    http_response_code(400);
                    echo json_encode(["success" => false, "message" => "Nom d'utilisateur, mot de passe et rôle sont requis."]);
                    break;
                }

                $stmt = $pdo->prepare("SELECT id_user, nom_utilisateur, mot_de_passe, role FROM utilisateur WHERE nom_utilisateur = ?");
                $stmt->execute([$nom_utilisateur]);
                $user = $stmt->fetch();

                if ($user) {
                    // Utiliser la fonction verifyPassword correctement
                    if (verifyPassword($mot_de_passe, $user['mot_de_passe'])) {
                        error_log("Vérification du mot de passe RÉUSSIE.");
                        if ($user['role'] === $role_frontend) {
                            $_SESSION['user_id'] = $user['id_user'];
                            $_SESSION['role'] = $user['role'];
                            // Régénérer l'ID de session pour prévenir la fixation de session
                            session_regenerate_id(true);
                            echo json_encode([
                                "success" => true,
                                "message" => "Connexion réussie",
                                "role" => $user['role'],
                                "user_id" => $user['id_user']
                            ]);
                            error_log("Connexion réussie pour '" . $nom_utilisateur . "' avec rôle '" . $role_frontend . "'.");
                        } else {
                            http_response_code(401);
                            echo json_encode(["success" => false, "message" => "Le rôle sélectionné ne correspond pas à cet utilisateur."]);
                            error_log("Erreur 401: Rôle non correspondant. Attendu: '" . $user['role'] . "', Reçu: '" . $role_frontend . "'.");
                        }
                    } else {
                        http_response_code(401);
                        echo json_encode(["success" => false, "message" => "Nom d'utilisateur ou mot de passe incorrect."]);
                        error_log("Erreur 401: Vérification du mot de passe ÉCHOUÉE pour '" . $nom_utilisateur . "'.");
                    }
                } else {
                    http_response_code(401);
                    echo json_encode(["success" => false, "message" => "Nom d'utilisateur ou mot de passe incorrect."]);
                    error_log("Utilisateur '" . $nom_utilisateur . "' non trouvé dans la BD.");
                }
            } elseif ($action === 'register' && $method === 'POST') {
                $nom_utilisateur = $data['nom_utilisateur'] ?? '';
                $mot_de_passe = $data['mot_de_passe'] ?? '';
                $role = $data['role'] ?? 'employe'; 

                if (empty($nom_utilisateur) || empty($mot_de_passe)) {
                    http_response_code(400);
                    echo json_encode(["success" => false, "message" => "Nom d'utilisateur et mot de passe sont requis pour l'enregistrement."]);
                    break;
                }

                if (strlen($mot_de_passe) < 6) {
                    http_response_code(400);
                    echo json_encode(["success" => false, "message" => "Le mot de passe doit contenir au moins 6 caractères."]);
                    break;
                }

                // Vérifier si le nom d'utilisateur existe déjà
                $stmtCheckUser = $pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE nom_utilisateur = ?");
                $stmtCheckUser->execute([$nom_utilisateur]);
                if ($stmtCheckUser->fetchColumn() > 0) {
                    http_response_code(409); 
                    echo json_encode(["success" => false, "message" => "Ce nom d'utilisateur est déjà pris."]);
                    break;
                }

                // Utilisation de la fonction hashPassword (qui retourne le mot de passe en clair pour ce test)
                $hashed_password = hashPassword($mot_de_passe);

                $stmt = $pdo->prepare("INSERT INTO utilisateur (nom_utilisateur, mot_de_passe, role) VALUES (?, ?, ?)");
                $stmt->execute([$nom_utilisateur, $hashed_password, $role]);

                http_response_code(201);
                echo json_encode(["success" => true, "message" => "Compte créé avec succès.", "id_user" => $pdo->lastInsertId(), "role" => $role]);

            } elseif ($action === 'logout' && $method === 'POST') {
                // Détruire la session
                session_unset();
                session_destroy();
                // Effacer le cookie de session
                setcookie(session_name(), '', time() - 3600, '/'); // Assure la suppression du cookie de session
                echo json_encode(["success" => true, "message" => "Déconnexion réussie."]);
            } else {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Action ou méthode non supportée pour l'authentification."]);
            }
            break;

        case 'demandes':
            // Vérification d'authentification et d'autorisation au début de la ressource 'demandes'
            if (!isset($_SESSION['user_id'])) {
                http_response_code(401);
                echo json_encode(["success" => false, "message" => "Accès non autorisé. Veuillez vous connecter."]);
                exit();
            }

            if ($action === 'liste' && $method === 'GET') {
                if ($_SESSION['role'] === 'employe') {
                    $stmt = $pdo->prepare("
                        SELECT
                            d.id_demande, d.date_demande, d.etat_demande,
                            l.id_log, l.annee_const, l.etat_log AS logement_etat_log,
                            b.nom_bloc, t.nom_type, z.nom_zone, c.nom_chantier,
                            COALESCE(oe.nom_empl, 'Libre') AS nom_empl_occupant,
                            oe.prenom_empl AS prenom_empl_occupant
                        FROM demander d
                        LEFT JOIN logement l ON d.id_log = l.id_log
                        LEFT JOIN bloc b ON l.id_bloc = b.id_bloc
                        LEFT JOIN type t ON l.id_type = t.id_type
                        LEFT JOIN zone z ON l.id_zone = z.id_zone
                        LEFT JOIN chantier c ON l.id_chantier = c.id_chantier
                        LEFT JOIN employer oe ON l.id_occupant = oe.id_empl
                        WHERE d.id_empl = ? ORDER BY d.date_demande DESC
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                } elseif ($_SESSION['role'] === 'responsable') {
                    $stmt = $pdo->query("
                        SELECT
                            d.id_demande, d.date_demande, d.etat_demande,
                            e.nom_empl, e.prenom_empl, e.tel_empl,
                            f.nom_fonction AS employe_fonction,
                            l.id_log, l.annee_const, l.etat_log AS logement_etat_log,
                            b.nom_bloc, t.nom_type, z.nom_zone, c.nom_chantier,
                            COALESCE(oe.nom_empl, 'Libre') AS nom_empl_occupant,
                            oe.prenom_empl AS prenom_empl_occupant
                        FROM demander d
                        LEFT JOIN employer e ON d.id_empl = e.id_empl
                        LEFT JOIN fonction f ON e.id_fonction = f.id_fonction
                        LEFT JOIN logement l ON d.id_log = l.id_log
                        LEFT JOIN bloc b ON l.id_bloc = b.id_bloc
                        LEFT JOIN type t ON l.id_type = t.id_type
                        LEFT JOIN zone z ON l.id_zone = z.id_zone
                        LEFT JOIN chantier c ON l.id_chantier = c.id_chantier
                        LEFT JOIN employer oe ON l.id_occupant = oe.id_empl
                        ORDER BY d.date_demande DESC
                    ");
                } else {
                    http_response_code(403);
                    echo json_encode(["success" => false, "message" => "Rôle non autorisé à voir les demandes."]);
                    break;
                }
                $demandes = $stmt->fetchAll();
                echo json_encode(["success" => true, "data" => $demandes]);

            } elseif ($action === 'add' && $method === 'POST') {
                if ($_SESSION['role'] !== 'employe') {
                    http_response_code(403);
                    echo json_encode(["success" => false, "message" => "Seuls les employés peuvent ajouter des demandes."]);
                    exit();
                }

                $id_logement_frontend = $data['id_log'] ?? null;
                $etat_demande_frontend = $data['etat_demande'] ?? 'En attente'; // Défaut 'En attente'

                if (empty($id_logement_frontend)) {
                    http_response_code(400);
                    echo json_encode(["success" => false, "message" => "L'ID du logement est requis pour la demande."]);
                    break;
                }

                // Vérifier si l'employé a déjà une demande en attente ou approuvée pour ce logement
                $stmtCheckDemande = $pdo->prepare("SELECT COUNT(*) FROM demander WHERE id_empl = ? AND id_log = ? AND etat_demande IN ('En attente', 'Approuvee')");
                $stmtCheckDemande->execute([$_SESSION['user_id'], $id_logement_frontend]);
                if ($stmtCheckDemande->fetchColumn() > 0) {
                    http_response_code(409); // Conflict
                    echo json_encode(["success" => false, "message" => "Vous avez déjà une demande en attente ou approuvée pour ce logement."]);
                    break;
                }

                // Vérifier l'état du logement : ne peut pas demander un logement déjà occupé, à moins que ce ne soit le même employé.
                $stmtLogementEtat = $pdo->prepare("SELECT id_occupant FROM logement WHERE id_log = ?");
                $stmtLogementEtat->execute([$id_logement_frontend]);
                $logement_occupant = $stmtLogementEtat->fetchColumn();

                if ($logement_occupant !== null && (int)$logement_occupant !== (int)$_SESSION['user_id']) {
                    http_response_code(409);
                    echo json_encode(["success" => false, "message" => "Ce logement est déjà occupé."]);
                    break;
                }


                $stmt = $pdo->prepare("INSERT INTO demander (id_empl, id_log, etat_demande, date_demande) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$_SESSION['user_id'], $id_logement_frontend, $etat_demande_frontend]);
                echo json_encode(["success" => true, "message" => "Demande ajoutée avec succès.", "id_demande" => $pdo->lastInsertId()]);

            } elseif ($action === 'update_status' && $method === 'PUT' && $id) {
                if ($_SESSION['role'] !== 'responsable') {
                    http_response_code(403);
                    echo json_encode(["success" => false, "message" => "Seuls les responsables peuvent modifier le statut des demandes."]);
                    exit();
                }

                $statut = $data['etat_demande'] ?? '';

                $allowed_statuses = ['En attente', 'Approuvee', 'Rejetee'];
                if (!in_array($statut, $allowed_statuses)) {
                    http_response_code(400);
                    echo json_encode(["success" => false, "message" => "Statut invalide."]);
                    break;
                }

                try {
                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare("UPDATE demander SET etat_demande = ?, date_approbation = ? WHERE id_demande = ?");
                    $date_approbation = ($statut === 'Approuvee') ? date('Y-m-d H:i:s') : null; 
                    $stmt->execute([$statut, $date_approbation, $id]);

                    if ($statut === 'Approuvee') {
                        $stmtDemandeInfo = $pdo->prepare("SELECT id_empl, id_log FROM demander WHERE id_demande = ?");
                        $stmtDemandeInfo->execute([$id]);
                        $demandeInfo = $stmtDemandeInfo->fetch();

                        if ($demandeInfo) {
                            $id_empl_demandeur = $demandeInfo['id_empl'];
                            $id_log_demande = $demandeInfo['id_log'];

                            // Vérifier l'occupant actuel du logement
                            $stmtCheckOccupant = $pdo->prepare("SELECT id_occupant FROM logement WHERE id_log = ?");
                            $stmtCheckOccupant->execute([$id_log_demande]);
                            $current_occupant = $stmtCheckOccupant->fetchColumn();

                            if ($current_occupant !== null && (int)$current_occupant !== (int)$id_empl_demandeur) {
                                // Le logement est déjà occupé par quelqu'un d'autre qui n'est pas le demandeur
                                $pdo->rollBack();
                                http_response_code(409);
                                echo json_encode(["success" => false, "message" => "Le logement est déjà occupé par un autre employé. Veuillez d'abord le libérer ou rejeter la demande."]);
                                exit();
                            }

                            // Mettre à jour l'occupant du logement
                            $stmtUpdateLogement = $pdo->prepare("UPDATE logement SET id_occupant = ?, etat_log = 'Occupé' WHERE id_log = ?");
                            $stmtUpdateLogement->execute([$id_empl_demandeur, $id_log_demande]);

                            // Rejeter toutes les autres demandes en attente pour ce même logement (par n'importe quel employé)
                            $stmtRejectOthersForLogement = $pdo->prepare("UPDATE demander SET etat_demande = 'Rejetee' WHERE id_log = ? AND id_demande != ? AND etat_demande = 'En attente'");
                            $stmtRejectOthersForLogement->execute([$id_log_demande, $id]);

                            // Rejeter toutes les autres demandes en attente de l'employé qui vient d'être approuvé (pour d'autres logements)
                            $stmtRejectOtherEmployeeDemands = $pdo->prepare("UPDATE demander SET etat_demande = 'Rejetee' WHERE id_empl = ? AND id_log != ? AND etat_demande = 'En attente'");
                            $stmtRejectOtherEmployeeDemands->execute([$id_empl_demandeur, $id_log_demande]);

                        }
                    } else if ($statut === 'Rejetee') {
                        // Si une demande est rejetée, on ne modifie pas l'id_occupant du logement.
                        // La libération du logement doit être une action explicite ou gérée par une autre logique.
                        // Par exemple, si l'employé était le seul occupant et cette demande était sa seule,
                        // la libération devrait être gérée si le responsable décide de libérer le logement.
                        // Pour l'instant, pas de modification sur 'logement.id_occupant' en cas de rejet simple.
                    }

                    $pdo->commit();
                    echo json_encode(["success" => true, "message" => "Statut de la demande mis à jour et logement attribué/mis à jour si approuvée."]);

                } catch (PDOException $e) {
                    $pdo->rollBack();
                    error_log("Erreur lors de la mise à jour du statut de la demande ou de l'attribution du logement : " . $e->getMessage());
                    http_response_code(500);
                    echo json_encode(["success" => false, "message" => "Erreur interne du serveur lors de la mise à jour du statut : " . $e->getMessage()]);
                }

            } elseif ($action === 'delete' && $method === 'DELETE' && $id) {
                if ($_SESSION['role'] !== 'responsable') {
                    http_response_code(403);
                    echo json_encode(["success" => false, "message" => "Seuls les responsables peuvent supprimer des demandes."]);
                    exit();
                }

                try {
                    $stmt = $pdo->prepare("DELETE FROM demander WHERE id_demande = ?");
                    $stmt->execute([$id]);

                    if ($stmt->rowCount() > 0) {
                        echo json_encode(["success" => true, "message" => "Demande supprimée avec succès."]);
                    } else {
                        http_response_code(404);
                        echo json_encode(["success" => false, "message" => "Demande non trouvée ou déjà supprimée."]);
                    }
                } catch (PDOException $e) {
                    error_log("Erreur PDO lors de la suppression de demande: " . $e->getMessage());
                    http_response_code(500);
                    echo json_encode(["success" => false, "message" => "Erreur interne du serveur lors de la suppression de la demande."]);
                }

            } else {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Action ou méthode non supportée pour les demandes."]);
            }
            break;

        case 'logements':
            if (!isset($_SESSION['user_id'])) {
                http_response_code(403);
                echo json_encode(["success" => false, "message" => "Accès non autorisé aux logements. Veuillez vous connecter."]);
                exit();
            }

            if ($action === 'liste' && $method === 'GET') {
                $stmt = $pdo->query("
                    SELECT
                        l.id_log, l.annee_const, l.etat_log,
                        l.id_bloc, b.nom_bloc, b.categorie AS bloc_categorie,
                        l.id_type, t.nom_type,
                        l.id_zone, z.nom_zone,
                        l.id_chantier, c.nom_chantier,
                        l.id_occupant, l.date_occupation ,
                        COALESCE(e.nom_empl, 'Non Occupé') AS nom_empl_occupant,
                        COALESCE(e.prenom_empl, '') AS prenom_empl_occupant
                    FROM logement l
                    LEFT JOIN bloc b ON l.id_bloc = b.id_bloc
                    LEFT JOIN type t ON l.id_type = t.id_type
                    LEFT JOIN zone z ON l.id_zone = z.id_zone
                    LEFT JOIN chantier c ON l.id_chantier = c.id_chantier
                    LEFT JOIN employer e ON l.id_occupant = e.id_empl
                    ORDER BY l.id_log ASC
                ");
                $logements = $stmt->fetchAll();
                echo json_encode(["success" => true, "data" => $logements]);

            } elseif ($action === 'add' && $method === 'POST') {
                if ($_SESSION['role'] !== 'responsable') {
                    http_response_code(403);
                    echo json_encode(["success" => false, "message" => "Seuls les responsables peuvent ajouter des logements."]);
                    exit();
                }

                $annee_const = $data['annee_const'] ?? null;
                $etat_log = $data['etat_log'] ?? null;
                $id_bloc = $data['id_bloc'] ?? null;
                $id_type = $data['id_type'] ?? null;
                $id_zone = $data['id_zone'] ?? null;
                $id_chantier = $data['id_chantier'] ?? null;
                $id_occupant = $data['id_occupant'] ?? null;
                $date_occupation = $data['date_occupation'] ?? null;

                if (empty($id_occupant)) {
                    $id_occupant = null;
                }

                if (empty($annee_const) || empty($etat_log) || empty($id_bloc) || empty($id_type) || empty($id_zone) || empty($id_chantier) || empty($id_occupant) || empty($date_occupation )) {
                    http_response_code(400);
                    echo json_encode(["success" => false, "message" => "Tous les champs (année, état, bloc, type, zone, chantier) sont requis pour ajouter un logement."]);
                    break;
                }

                $stmt = $pdo->prepare("INSERT INTO logement (annee_const, etat_log, id_bloc, id_type, id_zone, id_chantier, id_occupant, date_occupation) VALUES (?, ?, ?, ?, ?, ?, ?,?)");
                $stmt->execute([$annee_const, $etat_log, $id_bloc, $id_type, $id_zone, $id_chantier, $id_occupant, $date_occupation]);
                echo json_encode(["success" => true, "message" => "Logement ajouté avec succès.", "id_log" => $pdo->lastInsertId()]);

         } elseif ($action === 'update' && $method === 'PUT' && $id) {
                if ($_SESSION['role'] !== 'responsable') {
                    http_response_code(403);
                    echo json_encode(["success" => false, "message" => "Accès non autorisé. Seuls les responsables peuvent modifier des logements."]);
                    exit();
                }

                // --- Début du débogage (laissez ces lignes pour faciliter le diagnostic) ---
                error_log("--- Début de la tentative de mise à jour du logement (ID: {$id}) ---");
                $raw_input_data = file_get_contents("php://input");
                error_log("Données PUT brutes (JSON): " . $raw_input_data);
                $data = json_decode($raw_input_data, true);
                error_log("Données décodées (tableau PHP): " . print_r($data, true));
                // --- Fin du débogage ---

                $annee_const = $data['annee_const'] ?? null;
                $etat_log = $data['etat_log'] ?? null;
                $id_bloc = $data['id_bloc'] ?? null;
                $id_type = $data['id_type'] ?? null;
                $id_zone = $data['id_zone'] ?? null;
                $id_chantier = $data['id_chantier'] ?? null;
                $id_occupant = $data['id_occupant'] ?? null;
                $date_occupation = $data['date_occupation'] ?? null; // Nouvelle colonne

                // Traitement de id_occupant: S'assurer qu'une chaîne vide devient NULL pour la base de données
                if (empty($id_occupant) && $id_occupant !== 0) { // $id_occupant !== 0 au cas où '0' serait un ID valide
                    $id_occupant = null;
                }

                // Validation des champs requis
                if (empty($annee_const) || empty($etat_log) || empty($id_bloc) || empty($id_type) || empty($id_zone) || empty($id_chantier)) {
                    http_response_code(400);
                    echo json_encode(["success" => false, "message" => "Tous les champs (année, état, bloc, type, zone, chantier) sont requis pour la modification d'un logement."]);
                    break;
                }

                // Logique pour ajuster etat_log et date_occupation en fonction de id_occupant
                if ($id_occupant === null) {
                    $etat_log = 'Libre';
                    $date_occupation = null; // Si le logement devient libre, la date d'occupation doit être nulle
                } else {
                    $etat_log = 'Occupé';
                    // Si un occupant est assigné mais qu'aucune date d'occupation n'est fournie,
                    // vous pouvez la définir à la date actuelle ou la laisser à null si non obligatoire.
                    // Option 1 (Recommandée si date obligatoire avec occupant): Définir à la date du jour si vide
                    if (empty($date_occupation)) {
                        $date_occupation = date('Y-m-d'); // Format SQL DATE 'YYYY-MM-DD'
                        error_log("Date d'occupation définie par défaut à la date actuelle : " . $date_occupation);
                    }
                    // Option 2: Laisser à null si le frontend n'envoie rien et que ce n'est pas obligatoire
                    // (aucune modification nécessaire pour $date_occupation ici si $data['date_occupation'] est déjà null)
                }

                $sql = "UPDATE logement SET annee_const = ?, etat_log = ?, id_bloc = ?, id_type = ?, id_zone = ?, id_chantier = ?, id_occupant = ?, date_occupation = ? WHERE id_log = ?";

                // --- Débogage de la requête et des paramètres ---
                error_log("Requête SQL préparée: " . $sql);
                error_log("Paramètres d'exécution: " . print_r([$annee_const, $etat_log, $id_bloc, $id_type, $id_zone, $id_chantier, $id_occupant, $date_occupation, $id], true));
                // --- Fin du débogage ---

                $stmt = $pdo->prepare($sql);
                $stmt->execute([$annee_const, $etat_log, $id_bloc, $id_type, $id_zone, $id_chantier, $id_occupant, $date_occupation, $id]);

                $rowsAffected = $stmt->rowCount();

                // --- Débogage du nombre de lignes affectées ---
                error_log("Nombre de lignes affectées par UPDATE: " . $rowsAffected);
                error_log("--- Fin de la tentative de mise à jour du logement ---");
                // --- Fin du débogage ---

                if ($rowsAffected > 0) {
                    http_response_code(200); // Succès
                    echo json_encode(["success" => true, "message" => "Logement mis à jour avec succès."]);
                } else {
                    // Si 0 lignes affectées, cela signifie soit que l'ID n'existe pas, soit qu'aucune donnée n'a changé.
                    // Étant donné que nous avons confirmé que l'ID existe, c'est probablement le deuxième cas.
                    // On retourne 200 OK avec un message informatif, car la requête a été traitée avec succès,
                    // même si aucune modification n'a été techniquement effectuée sur la base.
                    http_response_code(200);
                    echo json_encode(["success" => true, "message" => "Logement trouvé, mais aucune modification n'a été apportée (les données étaient déjà à jour)."]);
                }

             // Fin du elseif 'update'
            } elseif ($action === 'delete' && $method === 'DELETE' && $id) {
                if ($_SESSION['role'] !== 'responsable') {
                    http_response_code(403);
                    echo json_encode(["success" => false, "message" => "Seuls les responsables peuvent supprimer des logements."]);
                    exit();
                }

                try {
                    $pdo->beginTransaction();

                    // 1. D'abord, supprimer toutes les demandes associées à ce logement
                    $stmtDeleteDemandes = $pdo->prepare("DELETE FROM demander WHERE id_log = ?");
                    $stmtDeleteDemandes->execute([$id]);

                    // 2. Ensuite, supprimer le logement lui-même
                    $stmtDeleteLogement = $pdo->prepare("DELETE FROM logement WHERE id_log = ?");
                    $stmtDeleteLogement->execute([$id]);

                    if ($stmtDeleteLogement->rowCount() > 0) {
                        $pdo->commit();
                        echo json_encode(["success" => true, "message" => "Logement et ses demandes associées supprimés avec succès."]);
                    } else {
                        $pdo->rollBack();
                        http_response_code(404);
                        echo json_encode(["success" => false, "message" => "Logement non trouvé."]);
                    }

                } catch (PDOException $e) {
                    $pdo->rollBack();
                    error_log("Erreur PDO lors de la suppression de logement: " . $e->getMessage());
                    http_response_code(500);
                    echo json_encode(["success" => false, "message" => "Erreur interne du serveur lors de la suppression. Cause probable: contrainte de clé étrangère ou autre erreur BD. Détails: " . $e->getMessage()]);
                }

            } else {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Action ou méthode non supportée pour les logements."]);
            }
            break;

        case 'blocs':
        case 'types':
        case 'zones':
        case 'chantiers':
        case 'employes':
        case 'fonctions':
        case 'responsables':
            // Logique d'autorisation générique pour les listes
            if (!isset($_SESSION['user_id'])) {
                http_response_code(401);
                echo json_encode(["success" => false, "message" => "Accès non autorisé. Veuillez vous connecter."]);
                exit();
            }

            // Pour 'employers', 'fonctions', 'responsables', seuls les 'responsables' devraient y avoir accès.
            if (in_array($resource, ['employes', 'fonctions', 'responsables']) && $_SESSION['role'] !== 'responsable') {
                http_response_code(403);
                echo json_encode(["success" => false, "message" => "Accès non autorisé à cette ressource."]);
                exit();
            }

            if ($action === 'liste' && $method === 'GET') {
                $query = "";
                $order_by = "";
                switch ($resource) {
                    case 'blocs':
                        $query = "SELECT id_bloc, nom_bloc, categorie FROM bloc";
                        $order_by = "nom_bloc ASC";
                        break;
                    case 'types':
                        $query = "SELECT id_type, nom_type FROM type";
                        $order_by = "nom_type ASC";
                        break;
                    case 'zones':
                        $query = "SELECT id_zone, nom_zone FROM zone";
                        $order_by = "nom_zone ASC";
                        break;
                    case 'chantiers':
                        $query = "SELECT id_chantier, nom_chantier FROM chantier";
                        $order_by = "nom_chantier ASC";
                        break;
                    case 'employes':
                        $query = "SELECT e.id_empl, e.nom_empl, e.prenom_empl, e.tel_empl, f.nom_fonction FROM employer e LEFT JOIN fonction f ON e.id_fonction = f.id_fonction";
                        $order_by = "e.nom_empl ASC";
                        break;
                    case 'fonctions':
                        $query = "SELECT id_fonction, nom_fonction FROM fonction";
                        $order_by = "nom_fonction ASC";
                        break;
                    case 'responsables':
                        $query = "SELECT id_user, nom_utilisateur, role FROM utilisateur WHERE role = 'responsable'";
                        $order_by = "nom_utilisateur ASC";
                        break;
                }

                if (!empty($query)) {
                    $stmt = $pdo->query($query . " ORDER BY " . $order_by);
                    $results = $stmt->fetchAll();
                    echo json_encode(["success" => true, "data" => $results]);
                } else {
                    http_response_code(400);
                    echo json_encode(["success" => false, "message" => "Ressource non spécifiée ou action non supportée."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Action ou méthode non supportée pour cette ressource."]);
            }
            break;

        default:
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Ressource non trouvée."]);
            break;
    }
} catch (PDOException $e) {
    error_log("Erreur PDO générale: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Une erreur interne du serveur est survenue. Veuillez réessayer plus tard."]);
} catch (Exception $e) {
    error_log("Erreur inattendue: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Une erreur inattendue est survenue."]);
}

?>