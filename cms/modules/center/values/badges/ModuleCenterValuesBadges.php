<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';

$badgesFound = false;

// Fonction pour récupérer les données des badges à partir du fichier JSON externe ou local
function getBadgesData($url = 'https://cdm.habboworld.be/assets/gamedata/ExternalTexts.json') {
    $cacheFile = __DIR__ . '/badges_cache.json';

    // Vérifier si le cache est présent et valide
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < 86400) { // Cache de 24 heures
        $badgeJson = json_decode(file_get_contents($cacheFile), true);
    } else {
        // Si le cache est obsolète ou inexistant, récupérer les données depuis l'URL
        $badgeJson = json_decode(file_get_contents($url), true);
        file_put_contents($cacheFile, json_encode($badgeJson)); // Mettre à jour le cache
    }

    return $badgeJson;
}

$badgeJson = getBadgesData(); // Charger les données des badges
$badgeTexts = getBadgesData(); // Utilisez la même fonction pour charger les badges

?>
<div class="moduleCenterValueBadge ScrollBox">
    <div class="moduleCenterValueBadgeContainer">
        <?php
        if (!empty($_GET['search'])) {
            $search = trim($_GET['search']);
            $foundBadgeCodes = [];
            
            foreach ($badgeJson as $badgeCode => $data) {
                if (
                    (isset($data['name']) && stripos($data['name'], $search) !== false) ||
                    (isset($data['desc']) && stripos($data['desc'], $search) !== false) ||
                    (stripos($badgeCode, $search) !== false)
                ) {
                    $foundBadgeCodes[] = $badgeCode;
                }
            }

            if (!empty($foundBadgeCodes)) {
                // Préparer la requête SQL avec un JOIN pour éviter les sous-requêtes
                $placeholders = implode(',', array_fill(0, count($foundBadgeCodes), '?'));
				$sql = "
					SELECT e.*, 
					COUNT(u.badge_code) AS totalInCirculation
					FROM habboworld_economy_badges e
					LEFT JOIN users_badges u ON u.badge_code = e.badge_code
					GROUP BY e.badge_code
					ORDER BY e.cost_points DESC
					LIMIT 65";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($foundBadgeCodes);
            } else {
                // Aucun badge trouvé, renvoyer une requête vide
                $stmt = $pdo->prepare("SELECT * FROM habboworld_economy_badges WHERE 1=0");
                $stmt->execute();
            }
        } else {
            // Requête par défaut si aucune recherche
				$sql = "
					SELECT e.*, 
					COUNT(u.badge_code) AS totalInCirculation
					FROM habboworld_economy_badges e
					LEFT JOIN users_badges u ON u.badge_code = e.badge_code
					GROUP BY e.badge_code
					ORDER BY e.cost_points DESC
					LIMIT 65";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
        }
        $ecoBadges = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($ecoBadges as $badges) {
            $badgesFound = true;
            $badgeCode = $badges['badge_code'] ?? '...';
            $badgeTitle = isset($badgeTexts['badge_name_' . $badgeCode]) ? $badgeTexts['badge_name_' . $badgeCode] : 'Nom du badge';
            $badgePrice = $contextManager->formatNumber($badges['cost_points']) ?? '...';
            $badgeExemplary = $badges['totalInCirculation'] ?? '...';
            echo '
            <div data-id="' . $badgeCode . '" data-type="badge"
                 class="moduleCenterValueBadgeBubbles moduleCenterValueObject">
                <div class="moduleCenterValueBadgeHeaderBox">
                    <div class="moduleCenterValueBadgeIcon">
                        <img alt="Page de marché avec des ventes d\'appart et de badges"
                             src="' . SITE_URL . '/assets/img/center/ba.png">
                    </div>
                    <div class="moduleCenterValueBadgeTitle">' . $securityManager->sanitize($badgeTitle) . '</div>
                </div>
                <div class="moduleCenterValueBadgeImage">
                    <img class="moduleCenterValueBadgeImagePlace"
                         src="https://cdm.habboworld.be/c_images/album1584/' . $badgeCode . '.gif">
                </div>

                <div class="moduleCenterValueBadgeFooterBox">
                    <div class="moduleCenterValueBadgeExemplaryBox">
                        <div class="moduleCenterValueBadgeTextExemplary">' . $badgeExemplary . ' exemplaires</div>
                    </div>
                    <div class="moduleCenterValueBadgePriceBox">
                        <div class="moduleCenterValueBadgePriceD">' . $badgePrice . '</div>
                        <div class="moduleCenterValueBadgePriceImageD"></div>
                    </div>
                </div>
            </div>';
        }

        if (!$badgesFound) {
            echo '<div class="Empty"><div class="FrankIcon"></div><div class="EmptyText">Cette section est vide pour le moment.</div></div>';
        }
        ?>
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/values/module-center-value-object.js'); ?>').then((obj) => new obj.ModuleCenterValueObject());
</script>