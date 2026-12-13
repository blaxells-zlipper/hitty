<?php
class UserManager
{
    private PDO $pdo;
    private $securityManager;

    // Constructeur de la classe, initialisant la connexion à la base de données
    public function __construct($pdo, SecurityManager $securityManager)
    {
        $this->pdo = $pdo;
        $this->securityManager = $securityManager;
    }

    // ----- Vérification de l'utilisateur -----

    /**
     * Vérifie si l'identifiant de session de l'utilisateur est valide
     */
    public function checkSessionPlayerId()
    {
        if (!isset($_COOKIE['session_player_id'], $_COOKIE['user_cookie'])) {
            return false;
        }

        $sessionPlayerId = $_COOKIE['session_player_id'];
        $userCookie = $_COOKIE['user_cookie'];

        if (!ctype_digit((string)$sessionPlayerId) || !is_string($userCookie) || $userCookie === '') {
            return false;
        }

        $user = $this->getUserColumn($sessionPlayerId, 'id');
        $storedCookie = $user ? $this->getHWUserColumn((int)$sessionPlayerId, 'user_cookie') : null;

        return is_string($storedCookie) && hash_equals($storedCookie, $userCookie);
    }

    /**
     * Vérifie l'accès de l'utilisateur en fonction de plusieurs critères de sécurité
     */
    public function checkUserAccess()
    {
        if (!$this->checkSessionPlayerId()) {
            $userIP = $_SERVER['REMOTE_ADDR'];

            $sql = "SELECT id FROM bans WHERE ip = :ip AND ban_expire >= :current_time LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'ip' => $userIP,
                'current_time' => time()
            ]);

            if ($stmt->rowCount() > 0) {
                $banId = $stmt->fetchColumn();
                if (!headers_sent()) {
                    header("Location: /ban/" . $banId);
                    exit;
                }
                return false;
            }

            return true;
        }

        if (isset($_COOKIE['session_player_id'])) {
            $sessionPlayerId = $_COOKIE['session_player_id'];
            $userIP = $_SERVER['REMOTE_ADDR'];
            $machineId = $this->getUserColumn($sessionPlayerId, 'machine_id');

            $conditions = [];
            $params = ['current_time' => time()];

            if (!empty($sessionPlayerId)) {
                $conditions[] = 'user_id = :user_id';
                $params['user_id'] = $sessionPlayerId;
            }
            if (!empty($userIP)) {
                $conditions[] = 'ip = :ip';
                $params['ip'] = $userIP;
            }
            if (!empty($machineId)) {
                $conditions[] = 'machine_id = :machine_id';
                $params['machine_id'] = $machineId;
            }

            if (!empty($conditions)) {
                $sql = "SELECT id FROM bans 
                        WHERE (" . implode(' OR ', $conditions) . ") 
                        AND ban_expire >= :current_time 
                        LIMIT 1";

                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);

                if ($stmt->rowCount() > 0) {
                    $banId = $stmt->fetchColumn();
                    if (!headers_sent()) {
                        header("Location: /ban/" . $banId);
                        exit;
                    }
                    return false;
                }
            }
        }

        // Vérification de l'expiration de la session
        if (!$this->checkSessionPlayerId()) {
            return false;
        }

        // Email verification is optional - managed in account settings

        // Vérification de l'activation de la double authentification
        if (isset($_COOKIE['session_player_id'])) {
            $twoFaEnabled = $this->getHWUserColumn($sessionPlayerId, '2fa_enabled');
            $user2Fa = $this->getHWUserColumn($sessionPlayerId, 'user_2fa');
            if ($twoFaEnabled == 1 && empty($user2Fa)) {
                if (!in_array($_SERVER['REQUEST_URI'], ['/auth', '/website/auth/action/ActionDoubleAuthCheck.php'])) {
                    if (!headers_sent()) {
                        header("Location: /auth");
                        exit;
                    }
                    return false;
                }
            }
        }

        if (!isset($_COOKIE['session_player_id'])) {
            header("Location: /index");
            exit;
        }

        // Vérification des cookies utilisateur pour correspondance
        $sessionPlayerId = $_COOKIE['session_player_id'];

        if (isset($_COOKIE['user_cookie'])) {
            $userCookie = $_COOKIE['user_cookie'];
            $cookieUserId = $this->getHWUserColumn($sessionPlayerId, 'user_cookie');
            if ($userCookie !== $cookieUserId) {
                header('Location: /website/index/action/ActionLogout.php');
                exit;
                return false;
            }
        }

        return true;
    }

    // ----- Récupération de données utilisateur -----

    /**
     * Récupère une colonne spécifique d'un joueur
     */
    public function getUserColumn(int $userId, string $column): mixed
    {
        $sql = "SELECT `$column` FROM users WHERE id = :userId";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['userId' => $userId]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result || !isset($result[$column])) {
            return null;
        }

        return $this->securityManager->sanitize($result[$column]);
    }

    /**
     * Récupère une colonne spécifique d'un joueur dans la table HWUser
     */
    public function getHWUserColumn(int $userId, string $column): mixed
    {
        $sql = "SELECT `$column` FROM habboworld_users WHERE user_id = :userId";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['userId' => $userId]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result || !isset($result[$column])) {
            return null;
        }

        return $this->securityManager->sanitize($result[$column]);
    }

    /**
     * Récupère une colonne spécifique des paramètres de l'utilisateur
     */
    public function getUserSettingColumn(int $userId, string $column): mixed
    {
        $stmt = $this->pdo->prepare("SELECT `$column` FROM users_settings WHERE user_id = :userId");
        $stmt->execute(['userId' => $userId]);
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$settings) {
            $type = $this->pdo->prepare("DESCRIBE users_settings `$column`");
            $type->execute();
            $columnType = $type->fetch(PDO::FETCH_ASSOC)['Type'];
            return strpos($columnType, 'int') !== false ? '0' : null;
        }

        $value = $settings[$column] ?? null;
        if (strpos($this->pdo->query("DESCRIBE users_settings `$column`")->fetch(PDO::FETCH_ASSOC)['Type'], 'int') !== false) {
            return is_numeric($value) ? $value : '0';
        }

        return $value ?: null;
    }

    /**
     * Récupère les monnaies d'un joueur
     */
    public function getUserCurrency(int $userId, string $currencyType): ?int
    {
        $sql = "SELECT amount FROM users_currency WHERE user_id = :user_id AND type = :currency_type";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'currency_type' => $currencyType]);

        $currency = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$currency || !isset($currency['amount'])) {
            return null;
        }

        return (int)$this->securityManager->sanitize($currency['amount']);
    }

    /**
     * Récupère le nombre de réactions d'un joueur sur un post spécifique
     */
    public function getUserReact(int $postId, int $typeId, string $type): ?int
    {
        $sql = "SELECT COUNT(*) as count FROM habboworld_reactions WHERE post_id = :post_id AND type_id = :type_id AND type = :type";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['post_id' => $postId, 'type_id' => $typeId, 'type' => $type]);

        $reaction = $stmt->fetch(PDO::FETCH_ASSOC);

        $count = $reaction['count'] ?? 0;
        return (int)$this->securityManager->sanitize($count);
    }


    // ----- Mise à jour des données utilisateur -----

    /**
     * Met à jour une donnée spécifique d'un utilisateur dans la table users
     */
    public function updateUser(int $userId, string $column, string $data): void
    {
        $sql = "UPDATE users SET `$column` = :data WHERE id = :userId";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'data' => $data,
            'userId' => $userId
        ]);
    }

    /**
     * Met à jour la monnaie d'un utilisateur dans la table users_currency
     * Si isAddition est true, l'ajout est effectué, sinon une soustraction
     */
    public function updateCurrency(int $userId, string $type, string $amount, bool $isAddition): void
    {
        if (!is_numeric($amount)) {
            throw new InvalidArgumentException('Le montant doit être numérique.');
        }

        $operation = $isAddition ? '+' : '-';
        $sql = "UPDATE users_currency SET amount = amount {$operation} {$amount} WHERE user_id = :userId AND `type` = :type_monnaie";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'userId' => $userId,
            'type_monnaie' => $type
        ]);
    }

    /**
     * Met à jour un paramètre utilisateur dans la table users_settings
     */
    public function updateSettings(int $userId, string $column, string $data): void
    {
        $sql = "UPDATE users_settings SET `$column` = :column WHERE user_id = :userId";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['column' => $data, 'userId' => $userId]);
    }

    /**
     * Met à jour une donnée spécifique d'un utilisateur dans la table habboworld_users
     */
    public function updateHWUser(int $userId, string $column, string $data): void
    {
        $sql = "UPDATE habboworld_users SET `$column` = :column WHERE user_id = :userId";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['column' => $data, 'userId' => $userId]);
    }

    // ----- Autres informations utilisateur -----

    /**
     * Récupère et affiche le thème de l'utilisateur (par défaut 'white' si aucun thème n'est défini)
     */
    public function userTheme(): string
    {
        if (!isset($_COOKIE['session_player_id'])) {
            return "white";
        }

        $sessionId = $_COOKIE['session_player_id'];
        $userId = $sessionId;

        $sql = "SELECT theme FROM habboworld_users WHERE user_id = :userId";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['userId' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result === false) {
            return "white";
        }

        return $result['theme'] == 0 ? 'white' : 'black';
    }


    // ----- Récupération et formatage des données utilisateur -----

    /**
     * Récupère le temps de jeu d'un joueur et le formate en jours, heures, minutes.
     */
    public function formatPlayTime(int $userId, $longText = false): string
    {
        $sql = "SELECT online_time FROM users_settings WHERE user_id = :user_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || empty($row['online_time'])) {
            return $longText ? "Sin datos de juego disponibles." : "Sin datos";
        }

        $seconds = (int) $row['online_time'];
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);

        $duration = '';
        if ($days > 0) {
            $duration = "$days día(s) y $hours hora(s)";
        } elseif ($hours > 0) {
            $duration = "$hours hora(s) y $minutes minuto(s)";
        } else {
            $duration = "$minutes minuto(s)";
        }

        return $longText ? "Has jugado $duration" : $duration;
    }

    /**
     * Vérifie l'abonnement du joueur au City Club et renvoie un message avec les informations sur l'abonnement
     */
    public function checkCityClubSubscription(int $userId): string
    {
        $sql = "SELECT expire_at FROM habboworld_cityclub WHERE user_id = :user_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result || time() > (int)$result['expire_at']) {
            return "Unirse al Club VIP"; // Si l'abonnement est expiré ou inexistant
        }

        $remainingDays = ceil(((int)$result['expire_at'] - time()) / 86400); // Calcul des jours restants

        return "Te quedan " . $remainingDays . " días de VIP"; // Retourne le nombre de jours restants
    }

    /**
     * Récupère et formate la liste des amis d'un joueur, selon un type de relation donné (ami, demande d'ami, etc.)
     * Limite l'affichage à 4 amis et ajoute "et 1 autre" si plus de 2 amis sont trouvés.
     */
    public function getUserFriendsFormatted(int $userId, int $relationType): string
    {
        $sql = "SELECT u.username 
    FROM messenger_friendships mf
    INNER JOIN users u ON 
        (mf.user_one_id = u.id AND mf.user_two_id = :user_id1) 
        OR (mf.user_two_id = u.id AND mf.user_one_id = :user_id2)
    WHERE mf.relation = :relation
    LIMIT 4";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id1' => $userId, 'user_id2' => $userId, 'relation' => $relationType]);

        $friends = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($friends)) {
            return "Sin relación"; // Aucun ami trouvé
        }

        // Formate les noms d'amis avec des liens vers leur profil
        $formattedFriends = array_map(function ($username) {
            return '<a class="moduleProfileRelationOpenProfile" href="/profil/' . $this->securityManager->sanitize($username) . '">' . $this->securityManager->sanitize($username) . '</a>';
        }, array_slice($friends, 0, 2)); // Limite à 2 amis affichés

        if (count($friends) > 2) {
            $formattedFriends[] = 'y ' . (count($friends) - 2) . ' más';
        }

        return implode(', ', $formattedFriends); // Retourne la liste formatée des amis
    }

    /**
     * Convertit les mentions d'un joueur en liens vers leur profil.
     */
    public function convertMentionsToLinks($text)
    {
        preg_match_all('/@([a-zA-Z0-9_]+)/', $text, $mentions);

        foreach ($mentions[1] as $mentionedUser) {
            $sql = "SELECT id FROM users WHERE username = :username LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['username' => $mentionedUser]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $usernameWithLink = '<a id="convertmention" href="/profil/' . $this->securityManager->sanitize($mentionedUser) . '"><b>@' . $this->securityManager->sanitize($mentionedUser) . '</b></a>';

                // Remplace les mentions par des liens cliquables
                $text = preg_replace_callback('/@' . preg_quote($mentionedUser, '/') . '\b/', function ($matches) use ($usernameWithLink) {
                    return $usernameWithLink;
                }, $text);
            }
        }

        return $this->securityManager->sanitize($text);
    }

    /**
     * Ajoute un log d'action dans la console pour l'utilisateur.
     */
    public function addHistory(int $userId, string $data): void
    {
        $sql = "INSERT INTO habboworld_console_logs (user_id, user_ip, body, created_at) VALUES (:user_id, :user_ip, :body, :created_at)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'user_ip' => $_SERVER['REMOTE_ADDR'],
            'body' => $data,
            'created_at' => time()
        ]);
    }

    /**
     * Envoie une notification à un utilisateur.
     */
    public function sendNotification($userId, $type, $title, $body)
    {
        $stmt = $this->pdo->prepare("INSERT INTO habboworld_notifications (user_id, type, title, body, created_at) VALUES (:user_id, :type, :title, :body, :created_at)");
        $stmt->execute([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'created_at' => time()
        ]);
    }
}
