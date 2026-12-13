<?php
class Database
{
    private PDO $pdo; // Instance de PDO pour la gestion de la connexion à la base de données

    private string $host;
    private string $dbname;
    private string $username;
    private string $password;

    /**
     * Constructeur de la classe Database.
     * Ce constructeur établit la connexion à la base de données en utilisant les informations fournies.
     * Si la connexion échoue, une exception est levée et le script est arrêté avec un message d'erreur.
     */
    public function __construct()
    {
        $this->host = (string)getenv('HITTY_WEB_DB_HOST');
        $this->dbname = (string)getenv('HITTY_WEB_DB_NAME');
        $this->username = (string)getenv('HITTY_WEB_DB_USER');
        $this->password = (string)getenv('HITTY_WEB_DB_PASSWORD');
        if ($this->host === '' || $this->dbname === '' || $this->username === '') {
            throw new RuntimeException('Configura la conexiÃ³n a la base de datos de Hitty.');
        }
        try {
            $this->pdo = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,  // Désactive l'émulation des préparations
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // Assure que le mode de récupération par défaut est en associative
                ]
            );
        } catch (PDOException $e) {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }

    /**
     * Retourne l'instance de la connexion PDO.
     * Cette fonction permet d'accéder à la connexion PDO pour effectuer des requêtes SQL.
     * 
     * @return PDO L'objet PDO représentant la connexion à la base de données
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    /**
     * Retourne le dernier ID inséré dans la base de données.
     * Cette fonction est utile après l'exécution d'une requête d'insertion pour obtenir l'ID généré automatiquement
     * (comme un ID auto-incrémenté) pour un nouvel enregistrement.
     * 
     * @return int|null Le dernier ID inséré ou null si l'opération échoue
     */
    public function getLastInsertId(): ?int
    {
        return (int) $this->pdo->lastInsertId();
    }
}
