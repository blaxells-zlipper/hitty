<?php
class ContextManager
{
    /**
     * Ajoute un timestamp en paramètre d'URL pour forcer le rafraîchissement du cache navigateur.
     * 
     * @param string $file Chemin du fichier à vérifier.
     * @return string URL du fichier avec un paramètre de version.
     */
    public static function fileTime($file)
    {
        $filePath = $_SERVER['DOCUMENT_ROOT'] . $file;

        if (file_exists($filePath)) {
            $timestamp = filemtime($filePath);
            $version = (string)$timestamp;
        } else {
            $version = (string)time();
        }

        return SITE_URL . $file . '?v=' . $version;
    }

    /**
     * Génère une URL SEO-friendly à partir d'un titre.
     * 
     * @param string $title Titre à convertir en URL.
     * @return string URL encodée optimisée pour le référencement.
     */
    public function generateSeoUrl(string $title): string
    {
        $cleanTitle = iconv('UTF-8', 'ASCII//TRANSLIT', $title);
        $cleanTitle = preg_replace('/[^a-zA-Z0-9]+/', '-', $cleanTitle);
        $cleanTitle = strtolower($cleanTitle);
        $cleanTitle = trim($cleanTitle, '-');

        return urlencode($cleanTitle);
    }

    /**
     * Génère un code aléatoire composé de lettres majuscules et de chiffres.
     * 
     * @param int $length Longueur du code généré (par défaut 6).
     * @return string Code généré.
     */
    public function generateRandomCode($length = 6)
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return $code;
    }

    /**
     * Convertit un timestamp en une représentation relative (ex: "Il y a 5 minutes").
     * 
     * @param int $timestamp Timestamp à convertir.
     * @param bool $long Si vrai, retourne un format plus lisible (ex: "Il y a 5 minutes" au lieu de "5m").
     * @return string Représentation du temps écoulé.
     */
    public function time_ago($timestamp, $long = false)
    {
        $time_difference = time() - $timestamp;
        $suffix = $time_difference >= 0 ? 'Hace' : 'En';
        $time_difference = abs($time_difference);

        $seconds = $time_difference;
        $minutes = floor($time_difference / 60);
        $hours = floor($time_difference / 3600);
        $days = floor($time_difference / 86400);
        $weeks = floor($time_difference / 604800);
        $months = floor($time_difference / 2629746);
        $years = floor($time_difference / 31556952);

        if ($seconds < 60) {
            return $long ? "$suffix menos de un minuto" : "1m";
        } else if ($minutes < 60) {
            return $long ? "$suffix $minutes minuto" . ($minutes > 1 ? 's' : '') : "$minutes" . ' m';
        } else if ($hours < 24) {
            return $long ? "$suffix $hours hora" . ($hours > 1 ? 's' : '') : "$hours" . ' h';
        } else if ($days < 7) {
            return $long ? "$suffix $days día" . ($days > 1 ? 's' : '') : "$days" . ' d';
        } else if ($weeks < 5) {
            return $long ? "$suffix $weeks semana" . ($weeks > 1 ? 's' : '') : "$weeks" . ' sem';
        } else if ($months < 12) {
            return $long ? "$suffix $months mes" . ($months > 1 ? 'es' : '') : "$months" . ' m';
        } else {
            return $long ? "$suffix $years año" . ($years > 1 ? 's' : '') : "$years" . ' a';
        }
    }

    /**
     * Permet de calculer le temps entre 2 dates.
     * 
     * @param int $timestamp Nombre à formater.
     */

    public function timeRemaining(int $timestamp): string
    {
        $now = time();
        $diff = $timestamp - $now;

        if ($diff <= 0) {
            return 'Expiré';
        }

        $days = floor($diff / 86400);
        if ($days > 0) {
            return "$days jour" . ($days > 1 ? 's' : '');
        }

        $diff %= 86400;
        $hours = floor($diff / 3600);
        if ($hours > 0) {
            return "$hours heure" . ($hours > 1 ? 's' : '');
        }

        $diff %= 3600;
        $minutes = floor($diff / 60);
        if ($minutes > 0) {
            return "$minutes minute" . ($minutes > 1 ? 's' : '');
        }

        return "Moins d'une minute";
    }

    /**
     * Formate un nombre pour l'affichage en utilisant des abréviations (K pour mille, M pour million, B pour milliard).
     * 
     * @param int $number Nombre à formater.
     * @return string Nombre formaté avec l'abréviation correspondante.
     */
    public function formatNumber($number): string
    {
        if (empty($number)) {
            return '0';
        }

        if ($number >= 1_000_000_000) {
            return round($number / 1_000_000_000, 1) . 'B';
        } elseif ($number >= 1_000_000) {
            return round($number / 1_000_000, 1) . 'M';
        } elseif ($number >= 1_000) {
            return round($number / 1_000, 1) . 'K';
        } else {
            return (string) $number;
        }
    }

    /**
     * Masque une adresse e-mail en cachant une partie du nom avant @.
     * 
     * @param string $email Adresse e-mail à masquer.
     * @return string Adresse e-mail masquée.
     */
    public function maskEmail($email)
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $parts = explode("@", $email);
            $name = $parts[0];
            $domain = $parts[1];
        } else {
            $parts = explode("@", $email);
            $name = $parts[0];
            $domain = "";
        }
        $maskedName = substr($name, 0, 3) . str_repeat('*', max(0, strlen($name) - 3));
        return $maskedName . "@" . $domain;
    }
}
