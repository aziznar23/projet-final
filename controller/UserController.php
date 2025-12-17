<?php
include_once(__DIR__ . '/../config/database.php');
include_once(__DIR__ . '/../model/User.php');
include_once(__DIR__ . '/../config/EmailService.php'); // Inclure le service email

class UserController {
    private $db;

    public function __construct() {
        $this->db = Database::getConnexion();
    }

    // Ajouter un utilisateur
    public function addUser(User $user, $face_descriptor = null): bool {
        try {
            error_log("=== DÉBUT addUser ===");
            
            // Vérifier si l'email existe déjà
            $sql = "SELECT * FROM users WHERE email = :email";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $user->getEmail()]);
            
            if ($stmt->rowCount() > 0) {
                error_log("ÉCHEC: Email existe déjà - " . $user->getEmail());
                return false;
            }

            // Générer un token d'activation
            $activation_token = bin2hex(random_bytes(50));
            
            error_log("Email OK, tentative d'insertion...");

            // Ajouter l'utilisateur
            $sql = "INSERT INTO users (nom, prenom, email, telephone, statut, password, role, avatar, etat, activation_token, face_descriptor) 
                    VALUES (:nom, :prenom, :email, :telephone, :statut, :password, :role, :avatar, :etat, :activation_token, :face_descriptor)";
            
            $stmt = $this->db->prepare($sql);
            $params = [
                ':nom' => $user->getNom(),
                ':prenom' => $user->getPrenom(),
                ':email' => $user->getEmail(),
                ':telephone' => $user->getTelephone(),
                ':statut' => $user->getStatut(),
                ':password' => password_hash($user->getPassword(), PASSWORD_DEFAULT),
                ':role' => $user->getRole() ?? 'user',
                ':avatar' => '/user/public/uploads/avatars/default-avatar.png',
                ':etat' => 0,
                ':activation_token' => $activation_token,
                ':face_descriptor' => $face_descriptor
            ];
            
            // error_log("Paramètres SQL: " . print_r($params, true));
            
            $result = $stmt->execute($params);
            
            if ($result) {
                error_log("SUCCÈS: Utilisateur ajouté avec succès");
                $emailService = new EmailService();
                $emailService->sendActivationEmail($user->getEmail(), $activation_token);
                return true;
            } else {
                return false;
            }
            
        } catch (PDOException $e) {
            error_log("EXCEPTION addUser: " . $e->getMessage());
            return false;
        }
    }

    // Login avec Face ID
    public function loginWithFace($faceDescriptor) {
        try {
            // Récupérer tous les utilisateurs actifs avec un descripteur facial
            $sql = "SELECT * FROM users WHERE etat = 1 AND face_descriptor IS NOT NULL AND face_descriptor != ''";
            $users = $this->db->query($sql)->fetchAll();
            
            $inputDescriptor = json_decode($faceDescriptor);
            if (!$inputDescriptor) return null;

            $bestMatch = null;
            $minDistance = 0.6; // Seuil de tolérance (0.6 est standard pour une bonne correspondance)

            foreach ($users as $user) {
                $storedDescriptor = json_decode($user['face_descriptor']);
                if (!$storedDescriptor) continue;

                // Calcul de la distance Euclidienne
                $distance = 0;
                for ($i = 0; $i < count($inputDescriptor); $i++) {
                    $diff = $inputDescriptor[$i] - $storedDescriptor[$i];
                    $distance += $diff * $diff;
                }
                $distance = sqrt($distance);

                if ($distance < $minDistance) {
                    $minDistance = $distance;
                    $bestMatch = $user;
                }
            }

            return $bestMatch;
        } catch (Exception $e) {
            error_log("Erreur loginWithFace: " . $e->getMessage());
            return null;
        }
    }

    // Méthode pour activer le compte
    public function activateAccount($token): bool {
        try {
            // Vérifier si le token existe
            $sql = "SELECT id_user FROM users WHERE activation_token = :token AND etat = 0";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':token' => $token]);
            
            if ($stmt->rowCount() > 0) {
                // Activer le compte
                $sql = "UPDATE users SET etat = 1, activation_token = NULL WHERE activation_token = :token";
                $stmt = $this->db->prepare($sql);
                $result = $stmt->execute([':token' => $token]);
                
                if ($result) {
                    error_log("✅ Compte activé avec succès pour le token: $token");
                }
                return $result;
            }
            error_log("❌ Token invalide ou compte déjà activé: $token");
            return false;
        } catch (PDOException $e) {
            error_log("Erreur activateAccount: " . $e->getMessage());
            return false;
        }
    }

    // Modifier la méthode login pour vérifier l'état du compte
    public function login(string $email, string $password): ?array {
        try {
            $sql = "SELECT * FROM users WHERE email = :email AND etat = 1"; // Seulement les comptes activés
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                error_log("✅ Connexion réussie pour: " . $email);
                return $user;
            }
            
            // Vérifier si le compte existe mais n'est pas activé
            if ($this->emailExists($email) && !$this->isAccountActivated($email)) {
                error_log("⚠️ Tentative de connexion avec compte non activé: " . $email);
            } else {
                error_log("❌ Échec connexion pour: " . $email);
            }
            
            return null;
        } catch (PDOException $e) {
            error_log("Erreur login: " . $e->getMessage());
            return null;
        }
    }

    // Méthode pour vérifier si un compte est activé
    public function isAccountActivated($email): bool {
        try {
            $sql = "SELECT etat FROM users WHERE email = :email";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();
            
            return $user && $user['etat'] == 1;
        } catch (PDOException $e) {
            error_log("Erreur isAccountActivated: " . $e->getMessage());
            return false;
        }
    }

    // Récupérer un utilisateur par son ID
    public function getUserById(int $id_user): ?array {
        try {
            $sql = "SELECT * FROM users WHERE id_user = :id_user";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_user' => $id_user]);
            $user = $stmt->fetch();
            return $user ?: null;
        } catch (PDOException $e) {
            error_log("Erreur getUserById: " . $e->getMessage());
            return null;
        }
    }

    // Mettre à jour l'avatar
    public function updateAvatar(int $id_user, string $avatarPath): bool {
        try {
            $sql = "UPDATE users SET avatar = :avatar WHERE id_user = :id_user";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':avatar' => $avatarPath,
                ':id_user' => $id_user
            ]);
        } catch (PDOException $e) {
            error_log("Erreur updateAvatar: " . $e->getMessage());
            return false;
        }
    }

    // Récupérer tous les utilisateurs
    public function getAllUsers(): array {
        try {
            $sql = "SELECT * FROM users ORDER BY id_user DESC";
            return $this->db->query($sql)->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur getAllUsers: " . $e->getMessage());
            return [];
        }
    }

    // Récupérer les utilisateurs non activés
    public function getInactiveUsers(): array {
        try {
            $sql = "SELECT * FROM users WHERE etat = 0 ORDER BY id_user DESC";
            return $this->db->query($sql)->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur getInactiveUsers: " . $e->getMessage());
            return [];
        }
    }

    // Supprimer un utilisateur
    public function deleteUser(int $id_user): bool {
        try {
            $sql = "DELETE FROM users WHERE id_user = :id_user";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([':id_user' => $id_user]);
        } catch (PDOException $e) {
            error_log("Erreur deleteUser: " . $e->getMessage());
            return false;
        }
    }

    // Mettre à jour un utilisateur
    public function updateUser(int $id_user, User $user): bool {
        try {
            // Vérifier si l'email existe déjà pour un autre utilisateur
            $sql = "SELECT * FROM users WHERE email = :email AND id_user != :id_user";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':email' => $user->getEmail(),
                ':id_user' => $id_user
            ]);
            if ($stmt->rowCount() > 0) {
                return false; // Email déjà utilisé par un autre utilisateur
            }

            if (empty($user->getPassword())) {
                // Pas de changement de mot de passe
                $sql = "UPDATE users SET nom = :nom, prenom = :prenom, email = :email, 
                        telephone = :telephone, statut = :statut, role = :role 
                        WHERE id_user = :id_user";
                $stmt = $this->db->prepare($sql);
                return $stmt->execute([
                    ':nom' => $user->getNom(),
                    ':prenom' => $user->getPrenom(),
                    ':email' => $user->getEmail(),
                    ':telephone' => $user->getTelephone(),
                    ':statut' => $user->getStatut(),
                    ':role' => $user->getRole() ?? 'user',
                    ':id_user' => $id_user
                ]);
            }

            // Sinon, mettre à jour le mot de passe
            $sql = "UPDATE users SET nom = :nom, prenom = :prenom, email = :email, 
                    telephone = :telephone, statut = :statut, password = :password, role = :role 
                    WHERE id_user = :id_user";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':nom' => $user->getNom(),
                ':prenom' => $user->getPrenom(),
                ':email' => $user->getEmail(),
                ':telephone' => $user->getTelephone(),
                ':statut' => $user->getStatut(),
                ':password' => password_hash($user->getPassword(), PASSWORD_DEFAULT),
                ':role' => $user->getRole() ?? 'user',
                ':id_user' => $id_user
            ]);
        } catch (PDOException $e) {
            error_log("Erreur updateUser: " . $e->getMessage());
            return false;
        }
    }
    
    // Vérifier si un email existe déjà
    public function emailExists(string $email, int $excludeUserId = null): bool {
        try {
            if ($excludeUserId) {
                $sql = "SELECT * FROM users WHERE email = :email AND id_user != :exclude_id";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':email' => $email,
                    ':exclude_id' => $excludeUserId
                ]);
            } else {
                $sql = "SELECT * FROM users WHERE email = :email";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([':email' => $email]);
            }
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Erreur emailExists: " . $e->getMessage());
            return false;
        }
    }

    // Renvoyer un email d'activation
    public function resendActivationEmail($email): bool {
        try {
            // Récupérer le token d'activation existant
            $sql = "SELECT activation_token FROM users WHERE email = :email AND etat = 0";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();
            
            if ($user && !empty($user['activation_token'])) {
                $emailService = new EmailService();
                $result = $emailService->sendActivationEmail($email, $user['activation_token']);
                
                if ($result) {
                    error_log("✅ Email d'activation renvoyé à: " . $email);
                } else {
                    error_log("❌ Échec renvoi email à: " . $email);
                }
                return $result;
            }
            error_log("❌ Aucun token trouvé ou compte déjà activé pour: " . $email);
            return false;
        } catch (PDOException $e) {
            error_log("Erreur resendActivationEmail: " . $e->getMessage());
            return false;
        }
    }

    // Activer un compte manuellement (pour l'admin)
    public function activateUserAccount($user_id): bool {
        try {
            $sql = "UPDATE users SET etat = 1, activation_token = NULL WHERE id_user = :user_id";
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([':user_id' => $user_id]);
            
            if ($result) {
                error_log("✅ Compte activé manuellement pour l'utilisateur ID: " . $user_id);
            }
            return $result;
        } catch (PDOException $e) {
            error_log("Erreur activateUserAccount: " . $e->getMessage());
            return false;
        }
    }

    // Récupérer un utilisateur par token d'activation
    public function getUserByActivationToken($token): ?array {
        try {
            $sql = "SELECT * FROM users WHERE activation_token = :token";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':token' => $token]);
            $user = $stmt->fetch();
            return $user ?: null;
        } catch (PDOException $e) {
            error_log("Erreur getUserByActivationToken: " . $e->getMessage());
            return null;
        }
    }

    // Compter les utilisateurs par statut
    public function getUsersCountByStatus(): array {
        try {
            $sql = "SELECT etat, COUNT(*) as count FROM users GROUP BY etat";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur getUsersCountByStatus: " . $e->getMessage());
            return [];
        }
    }
    // Dans UserController.php - Ajoutez ces méthodes :

/**
 * Demander une réinitialisation de mot de passe
 */
public function requestPasswordReset($email): bool {
    try {
        // Vérifier si l'email existe et le compte est activé
        $sql = "SELECT id_user FROM users WHERE email = :email AND etat = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $email]);
        
        if ($stmt->rowCount() > 0) {
            // Générer un token avec timestamp d'expiration intégré
            $expires = time() + 3600; // 1 heure
            $resetToken = 'reset_' . $expires . '_' . bin2hex(random_bytes(40));
            
            // Stocker dans activation_token
            $sql = "UPDATE users SET activation_token = :reset_token WHERE email = :email";
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                ':reset_token' => $resetToken,
                ':email' => $email
            ]);
            
            if ($result) {
                $emailService = new EmailService();
                $emailSent = $emailService->sendPasswordResetEmail($email, $resetToken);
                
                if ($emailSent) {
                    error_log("✅ Email réinitialisation envoyé à: " . $email);
                    return true;
                }
            }
        } else {
            error_log("❌ Email non trouvé ou compte non activé: " . $email);
        }
        return false;
    } catch (PDOException $e) {
        error_log("Erreur requestPasswordReset: " . $e->getMessage());
        return false;
    }
}

/**
 * Vérifier si un token de réinitialisation est valide
 */
public function isResetTokenValid($token): bool {
    try {
        // Vérifier le format et l'expiration
        if (strpos($token, 'reset_') === 0) {
            $parts = explode('_', $token);
            if (count($parts) === 3) {
                $expirationTime = $parts[1];
                // Vérifier si le token n'a pas expiré
                if (time() < $expirationTime) {
                    // Vérifier s'il existe en base
                    $sql = "SELECT id_user FROM users WHERE activation_token = :token";
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([':token' => $token]);
                    return $stmt->rowCount() > 0;
                }
            }
        }
        return false;
    } catch (PDOException $e) {
        error_log("Erreur isResetTokenValid: " . $e->getMessage());
        return false;
    }
}

/**
 * Réinitialiser le mot de passe avec le token
 */
public function resetPassword($token, $newPassword): bool {
    try {
        if ($this->isResetTokenValid($token)) {
            $sql = "UPDATE users SET password = :password, activation_token = NULL WHERE activation_token = :token";
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':token' => $token
            ]);
            
            if ($result) {
                error_log("✅ Mot de passe réinitialisé avec succès");
                return true;
            }
        }
        return false;
    } catch (PDOException $e) {
        error_log("Erreur resetPassword: " . $e->getMessage());
        return false;
    }
}
/**
 * Bannir un utilisateur (rendre le compte inactif)
 */
public function banUser($user_id): bool {
    try {
        $sql = "UPDATE users SET etat = 0 WHERE id_user = :user_id";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([':user_id' => $user_id]);
        
        if ($result) {
            error_log("✅ Utilisateur banni avec succès - ID: " . $user_id);
            return true;
        }
        return false;
    } catch (PDOException $e) {
        error_log("Erreur banUser: " . $e->getMessage());
        return false;
    }
}

/**
 * Débannir un utilisateur (rendre le compte actif)
 */
public function unbanUser($user_id): bool {
    try {
        $sql = "UPDATE users SET etat = 1 WHERE id_user = :user_id";
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([':user_id' => $user_id]);
        
        if ($result) {
            error_log("✅ Utilisateur débanni avec succès - ID: " . $user_id);
            return true;
        }
        return false;
    } catch (PDOException $e) {
        error_log("Erreur unbanUser: " . $e->getMessage());
        return false;
    }
}

/**
 * Vérifier si un utilisateur est banni
 */
public function isUserBanned($user_id): bool {
    try {
        $sql = "SELECT etat FROM users WHERE id_user = :user_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $user_id]);
        $user = $stmt->fetch();
        
        return $user && $user['etat'] == 0;
    } catch (PDOException $e) {
        error_log("Erreur isUserBanned: " . $e->getMessage());
        return false;
    }
}
// Ajoutez cette méthode dans UserController.php (après la méthode getAllUsers()):
/**
 * Récupérer les utilisateurs avec pagination
 */
public function getUsersPaginated(int $page = 1, int $perPage = 10): array {
    try {
        $offset = ($page - 1) * $perPage;
        
        $sql = "SELECT * FROM users ORDER BY id_user DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $users = $stmt->fetchAll();
        
        // Récupérer le nombre total d'utilisateurs
        $totalSql = "SELECT COUNT(*) as total FROM users";
        $totalStmt = $this->db->query($totalSql);
        $total = $totalStmt->fetch()['total'];
        
        return [
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => ceil($total / $perPage)
        ];
    } catch (PDOException $e) {
        error_log("Erreur getUsersPaginated: " . $e->getMessage());
        return [
            'users' => [],
            'total' => 0,
            'page' => 1,
            'perPage' => $perPage,
            'totalPages' => 0
        ];
    }
}

// Ajoutez aussi cette méthode pour la recherche :
/**
 * Rechercher des utilisateurs avec pagination
 */
public function searchUsersPaginated(string $search = '', int $page = 1, int $perPage = 10): array {
    try {
        $offset = ($page - 1) * $perPage;
        
        if (empty($search)) {
            return $this->getUsersPaginated($page, $perPage);
        }
        
        $searchTerm = '%' . $search . '%';
        $sql = "SELECT * FROM users 
                WHERE nom LIKE :search 
                OR prenom LIKE :search 
                OR email LIKE :search 
                OR telephone LIKE :search
                ORDER BY id_user DESC 
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':search', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $users = $stmt->fetchAll();
        
        // Récupérer le nombre total pour la recherche
        $totalSql = "SELECT COUNT(*) as total FROM users 
                    WHERE nom LIKE :search 
                    OR prenom LIKE :search 
                    OR email LIKE :search 
                    OR telephone LIKE :search";
        $totalStmt = $this->db->prepare($totalSql);
        $totalStmt->bindValue(':search', $searchTerm, PDO::PARAM_STR);
        $totalStmt->execute();
        $total = $totalStmt->fetch()['total'];
        
        return [
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => ceil($total / $perPage),
            'search' => $search
        ];
    } catch (PDOException $e) {
        error_log("Erreur searchUsersPaginated: " . $e->getMessage());
        return [
            'users' => [],
            'total' => 0,
            'page' => 1,
            'perPage' => $perPage,
            'totalPages' => 0,
            'search' => $search
        ];
    }
}
// Ajoutez cette méthode dans UserController.php (après getUsersCountByStatus()) :

/**
 * Récupérer les inscriptions par jour des 7 derniers jours
 */
public function getRegistrationsByDay($days = 7): array {
    try {
        $registrations = [];
        
        // Générer les dates des 7 derniers jours
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $dayName = date('D', strtotime($date));
            
            // Compter les inscriptions pour chaque jour
            $sql = "SELECT COUNT(*) as count FROM users 
                    WHERE DATE(date_creation) = :date OR 
                    (date_creation IS NULL AND DATE(NOW()) = :date)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':date' => $date]);
            $result = $stmt->fetch();
            
            $registrations[] = [
                'date' => $date,
                'day' => $this->getFrenchDayName($dayName),
                'count' => (int)$result['count']
            ];
        }
        
        return $registrations;
    } catch (PDOException $e) {
        error_log("Erreur getRegistrationsByDay: " . $e->getMessage());
        return [];
    }
}

/**
 * Convertir le nom du jour anglais en français
 */
private function getFrenchDayName($englishDay): string {
    $days = [
        'Mon' => 'Lun',
        'Tue' => 'Mar',
        'Wed' => 'Mer',
        'Thu' => 'Jeu',
        'Fri' => 'Ven',
        'Sat' => 'Sam',
        'Sun' => 'Dim'
    ];
    
    return $days[$englishDay] ?? $englishDay;
}

/**
 * Récupérer les statistiques d'inscriptions par mois
 */
public function getRegistrationsByMonth($months = 6): array {
    try {
        $registrations = [];
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-$i months"));
            $monthEnd = date('Y-m-t', strtotime($monthStart));
            $monthName = date('M', strtotime($monthStart));
            
            $sql = "SELECT COUNT(*) as count FROM users 
                    WHERE date_creation BETWEEN :start AND :end";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':start' => $monthStart,
                ':end' => $monthEnd
            ]);
            $result = $stmt->fetch();
            
            $registrations[] = [
                'month' => $this->getFrenchMonthName($monthName),
                'count' => (int)$result['count']
            ];
        }
        
        return $registrations;
    } catch (PDOException $e) {
        error_log("Erreur getRegistrationsByMonth: " . $e->getMessage());
        return [];
    }
}

/**
 * Convertir le nom du mois anglais en français
 */
private function getFrenchMonthName($englishMonth): string {
    $months = [
        'Jan' => 'Jan',
        'Feb' => 'Fév',
        'Mar' => 'Mar',
        'Apr' => 'Avr',
        'May' => 'Mai',
        'Jun' => 'Juin',
        'Jul' => 'Juil',
        'Aug' => 'Août',
        'Sep' => 'Sep',
        'Oct' => 'Oct',
        'Nov' => 'Nov',
        'Dec' => 'Déc'
    ];
    
    return $months[$englishMonth] ?? $englishMonth;
}
// Ajoutez cette méthode dans UserController
public function getUserByEmail($email) {
    try {
        $sql = "SELECT * FROM users WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Erreur getUserByEmail: " . $e->getMessage());
        return null;
    }
}
/**
 * Récupérer les utilisateurs avec pagination et filtres avancés
 */
public function getUsersWithFilters(array $filters = [], int $page = 1, int $perPage = 10): array {
    try {
        $offset = ($page - 1) * $perPage;
        
        // Construire la requête SQL dynamiquement
        $sql = "SELECT * FROM users WHERE 1=1";
        $params = [];
        
        // Filtre par recherche
        if (!empty($filters['search'])) {
            $sql .= " AND (nom LIKE :search OR prenom LIKE :search OR email LIKE :search OR telephone LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }
        
        // Filtre par statut
        if (!empty($filters['status'])) {
            switch ($filters['status']) {
                case 'active':
                    $sql .= " AND etat = 1";
                    break;
                case 'banned':
                    $sql .= " AND etat = 0";
                    break;
                case 'verified':
                    // Si vous avez un champ email_verified dans votre table
                    $sql .= " AND email_verified = 1";
                    break;
                case 'unverified':
                    $sql .= " AND email_verified = 0";
                    break;
            }
        }
        
        // Filtre par rôle
        if (!empty($filters['role'])) {
            $sql .= " AND role = :role";
            $params[':role'] = $filters['role'];
        }
        
        // Filtre par date
        if (!empty($filters['date_filter'])) {
            $dateFilter = $filters['date_filter'];
            $today = date('Y-m-d');
            
            switch ($dateFilter) {
                case 'today':
                    $sql .= " AND DATE(date_creation) = CURDATE()";
                    break;
                case 'yesterday':
                    $sql .= " AND DATE(date_creation) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
                    break;
                case 'this_week':
                    $sql .= " AND YEARWEEK(date_creation, 1) = YEARWEEK(CURDATE(), 1)";
                    break;
                case 'last_week':
                    $sql .= " AND YEARWEEK(date_creation, 1) = YEARWEEK(CURDATE() - INTERVAL 1 WEEK, 1)";
                    break;
                case 'this_month':
                    $sql .= " AND MONTH(date_creation) = MONTH(CURDATE()) AND YEAR(date_creation) = YEAR(CURDATE())";
                    break;
                case 'last_month':
                    $sql .= " AND MONTH(date_creation) = MONTH(CURDATE() - INTERVAL 1 MONTH) AND YEAR(date_creation) = YEAR(CURDATE() - INTERVAL 1 MONTH)";
                    break;
                case 'last_3_months':
                    $sql .= " AND date_creation >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)";
                    break;
                case 'last_6_months':
                    $sql .= " AND date_creation >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)";
                    break;
                case 'this_year':
                    $sql .= " AND YEAR(date_creation) = YEAR(CURDATE())";
                    break;
                case 'last_year':
                    $sql .= " AND YEAR(date_creation) = YEAR(CURDATE()) - 1";
                    break;
            }
        }
        
        // Tri
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'date_desc':
                    $sql .= " ORDER BY date_creation DESC";
                    break;
                case 'date_asc':
                    $sql .= " ORDER BY date_creation ASC";
                    break;
                case 'name_asc':
                    $sql .= " ORDER BY nom ASC";
                    break;
                case 'name_desc':
                    $sql .= " ORDER BY nom DESC";
                    break;
                case 'email_asc':
                    $sql .= " ORDER BY email ASC";
                    break;
                case 'email_desc':
                    $sql .= " ORDER BY email DESC";
                    break;
                default:
                    $sql .= " ORDER BY id_user DESC";
                    break;
            }
        } else {
            $sql .= " ORDER BY id_user DESC";
        }
        
        // Ajouter la pagination
        $sql .= " LIMIT :limit OFFSET :offset";
        
        // Compter le total pour la pagination
        $countSql = "SELECT COUNT(*) as total FROM users WHERE 1=1" . substr($sql, strpos($sql, "WHERE 1=1") + 9);
        $countSql = preg_replace('/LIMIT.*$/', '', $countSql);
        $countSql = preg_replace('/OFFSET.*$/', '', $countSql);
        
        // Préparer et exécuter la requête de comptage
        $countStmt = $this->db->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = $countStmt->fetch()['total'];
        
        // Préparer et exécuter la requête principale
        $stmt = $this->db->prepare($sql);
        
        // Lier les paramètres
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        
        // Lier les paramètres de pagination
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        $users = $stmt->fetchAll();
        
        return [
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => ceil($total / $perPage),
            'filters' => $filters
        ];
    } catch (PDOException $e) {
        error_log("Erreur getUsersWithFilters: " . $e->getMessage());
        return [
            'users' => [],
            'total' => 0,
            'page' => 1,
            'perPage' => $perPage,
            'totalPages' => 0,
            'filters' => $filters
        ];
    }
}
}
?>