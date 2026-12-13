<?php
class CenterManager
{
    private PDO $pdo;
    private $securityManager;

    // Constructeur de la classe, initialisant la connexion à la base de données
    public function __construct($pdo, SecurityManager $securityManager)
    {
        $this->pdo = $pdo;
        $this->securityManager = $securityManager;
    }

    /**
     * Récupère les titres et descriptions des badges depuis un fichier JSON externe.
     * 
     * @return array Tableau contenant les badges avec leurs titres et descriptions.
     */
	public function getBadgesData(): array
	{
    $jsonUrl = CDM_URL . "/assets/gamedata/ExternalTexts.json";

    $jsonContent = @file_get_contents($jsonUrl);
    if ($jsonContent === false) {
        // impossible de récupérer le fichier distant
        return [];
    }

    $jsonData = json_decode($jsonContent, true);
    if ($jsonData === null) {
        // erreur de décodage JSON
        return [];
    }

    $badges = [];

    foreach ($jsonData as $key => $value) {
        if (strpos($key, "badge_name_") === 0) {
            $badgeId = substr($key, strlen("badge_name_"));
            $badges[$badgeId]['name'] = $value;
        } elseif (strpos($key, "badge_desc_") === 0) {
            $badgeId = substr($key, strlen("badge_desc_"));
            $badges[$badgeId]['desc'] = $value;
        }
    }

    return $badges;
}

    public function getItemName($itemId, $attribute = 'public_name')
    {
        $validAttributes = ['public_name', 'item_name'];
        if (!in_array($attribute, $validAttributes)) {
            return "Attribut invalide";
        }

        $sql = "SELECT $attribute FROM items_base WHERE id = :itemId";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['itemId' => $itemId]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item || !isset($item[$attribute])) {
            return "Nom inconnu";
        }

        return $this->securityManager->sanitize($item[$attribute]);
    }

    /**
     * Ajoute un log lors d'une action au center
     */
    public function addHistory(int $userId, string $type, string $data): void
    {
        $sql = "INSERT INTO habboworld_center_logs (user_id, type, body, created_at) VALUES (:user_id, :type, :body, :created_at)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'type' => $type,
            'body' => $data,
            'created_at' => time()
        ]);
    }

    /**
     * Calcule la richesse totale d'un joueur
     * 
     * Cette fonction calcule la richesse totale d'un joueur en fonction de ses badges et de ses monnaies 
     * en récupérant la valeur des badges et la quantité de diamants. 
     * Le total est renvoyé en tant que valeur flottante.
     */
    public function calculateTotalWealth(int $userId)
    {
        // 1. Richesse des badges
        $badgeStmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(hb.cost_points), 0) AS wealth
            FROM users_badges ub
            JOIN habboworld_economy_badges hb ON ub.badge_code = hb.badge_code
            WHERE ub.user_id = :user_id
        ");
        $badgeStmt->execute(['user_id' => $userId]);
        $badgeWealth = (float) $badgeStmt->fetchColumn();

        // 2. Richesse des rares
        $rareStmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(ci.cost_points), 0) AS wealth
            FROM items i
            JOIN habboworld_economy_rares hr ON i.item_id = hr.item_id
            JOIN catalog_items ci ON i.item_id = ci.item_ids
            WHERE i.user_id = :user_id
        ");
        $rareStmt->execute(['user_id' => $userId]);
        $rareWealth = (float) $rareStmt->fetchColumn();

        // 3. Richesse en diamants
        $diamondStmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(amount), 0) AS wealth
            FROM users_currency
            WHERE user_id = :user_id AND type = 5
        ");
        $diamondStmt->execute(['user_id' => $userId]);
        $diamondWealth = (float) $diamondStmt->fetchColumn();

        // Total
        $total = $badgeWealth + $rareWealth + $diamondWealth;
        return $this->securityManager->sanitize($total);
    }

    /**
     * Calcule le pourcentage de richesse d'un utilisateur par rapport à l'économie totale.
     * 
     * Cette fonction calcule le pourcentage de la richesse totale d'un utilisateur par rapport à la somme 
     * des valeurs d'économie totales, comprenant la valeur des badges, des objets rares et des devises spécifiques.
     * Elle récupère les données nécessaires à partir de la base de données et effectue le calcul pour déterminer 
     * la part de richesse de l'utilisateur dans l'économie globale.
     * 
     * @param int $userId L'ID de l'utilisateur pour lequel le pourcentage de richesse est calculé.
     * @return string Le pourcentage de richesse de l'utilisateur sous forme de chaîne (ex. '45.67%').
     */
    public function calculateUserEconomyPercentage(int $userId): string
    {
        $userWealth = (float) $this->calculateTotalWealth($userId);

        $stmt = $this->pdo->prepare("
            SELECT 
                COALESCE(SUM(hb.cost_points), 0) +
                COALESCE(SUM(ci.cost_points), 0) +
                COALESCE((
                    SELECT SUM(amount)
                    FROM users_currency
                    WHERE type = 5
                ), 0) AS total_economy
            FROM habboworld_economy_badges hb
            LEFT JOIN users_badges ub ON hb.badge_code = ub.badge_code
            LEFT JOIN habboworld_economy_rares hr ON hr.item_id = hr.item_id
            LEFT JOIN catalog_items ci ON hr.item_id = ci.item_ids
        ");
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalEconomy = $result ? (float) $result['total_economy'] : 0;

        if ($totalEconomy > 0) {
            $percentage = ($userWealth / $totalEconomy) * 100;
            return rtrim(rtrim(number_format($percentage, 2), '0'), '.') . '%';
        }

        return '0.00%';
    }

    public function getUserBadgeWealth(int $userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(hb.cost_points), 0) AS wealth
            FROM users_badges ub
            JOIN habboworld_economy_badges hb ON ub.badge_code = hb.badge_code
            WHERE ub.user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);
        return $this->securityManager->sanitize($stmt->fetchColumn());
    }

    // Récupère la richesse d'un utilisateur uniquement en fonction de ses items rares de type classique
    public function getUserRareClassicWealth(int $userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(ci.cost_points), 0) AS wealth
            FROM items i
            JOIN habboworld_economy_rares hr ON i.item_id = hr.item_id
            JOIN catalog_items ci ON i.item_id = ci.item_ids
            WHERE i.user_id = :user_id AND hr.type = 'cl'
        ");
        $stmt->execute(['user_id' => $userId]);
        return $this->securityManager->sanitize($stmt->fetchColumn());
    }

    // Récupère la richesse totale des items rares d'un utilisateur
    public function getUserRareWealth(int $userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(ci.cost_points), 0) AS wealth
            FROM items i
            JOIN habboworld_economy_rares hr ON i.item_id = hr.item_id
            JOIN catalog_items ci ON i.item_id = ci.item_ids
            WHERE i.user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);
        return $this->securityManager->sanitize($stmt->fetchColumn());
    }

    // Récupère le nombre d'items rares uniques détenus par un utilisateur
    public function getUserUniqueRareCount(int $userId)
    {
        $stmt = $this->pdo->prepare("
        SELECT 
            COUNT(DISTINCT i.item_id) AS unique_rares
        FROM 
            items i
        JOIN 
            catalog_items ci ON FIND_IN_SET(i.item_id, ci.item_ids)
        JOIN 
            habboworld_economy_rares hr ON i.item_id = hr.item_id
        WHERE 
            i.user_id = :user_id
    ");

        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $this->securityManager->sanitize($result['unique_rares']) ?? 0;
    }

    // Récupère le nombre de badges uniques détenus par un utilisateur
    public function getUserUniqueBadgeCount(int $userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT ub.badge_code) AS unique_badges
            FROM users_badges ub
            JOIN habboworld_economy_badges hb ON ub.badge_code = hb.badge_code
            WHERE ub.user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $this->securityManager->sanitize($result['unique_badges']) ?? 0;
    }

    // Ajoute les informations de richesse de l'utilisateur si elles n'existent pas déjà pour la journée
    public function addUserWealthIfNotExists(int $userId, ?int $diamonds, ?int $heritage, ?int $rares, ?int $badges)
    {
        $today = date("Y-m-d");

        $stmt = $this->pdo->prepare("
            SELECT EXISTS(
                SELECT 1 FROM habboworld_richess WHERE user_id = :user_id AND created_at = :created_at
            ) AS exists_entry
        ");
        $stmt->execute([
            'user_id' => $userId,
            'created_at' => $today
        ]);

        if ($stmt->fetchColumn()) {
            return false;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO habboworld_richess (user_id, created_at, diamonds, heritage, rares, badges)
            VALUES (:user_id, :created_at, :diamonds, :heritage, :rares, :badges)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'created_at' => $today,
            'diamonds' => $diamonds ?? 0,
            'heritage' => $heritage ?? 0,
            'rares' => $rares ?? 0,
            'badges' => $badges ?? 0
        ]);

        return true;
    }
}
