<?php
class SecurityManager
{
    private PDO $pdo;

    // Constructeur pour initialiser l'instance PDO
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Vérifie si l'IP actuelle est bannie et redirige si nécessaire
    public function checkIpBan()
    {
        $userIp = $_SERVER['REMOTE_ADDR'];
        $sql = "SELECT id FROM bans WHERE ip = :ip";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['ip' => $userIp]);
        $ban = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($ban) {
            header('Location: banned.php');
            exit;
        }
    }

    // Vérifie si un compte utilisateur est banni
    public function isAccountBanned(int $userId): bool
    {
        $sql = "SELECT id FROM bans WHERE user_id = :userId";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['userId' => $userId]);

        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Récupère l'adresse IP réelle de l'utilisateur en tenant compte des proxies
    public function getRealIpAddr()
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }

        $ipArray = explode(',', $ip);
        return trim($ipArray[0]);
    }

    // Sécurise l'entrée utilisateur en fonction de son type (numérique ou chaîne de caractères)
    public function sanitize($input)
    {
        if ($input == "") {
            return '';
        }

        if (is_numeric($input) && preg_match('/^-?\d+$/', $input)) {
            return intval($input);
        }

        return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
}
