<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
$userManager->checkUserAccess();

$packsFound = false;
$raresFound = false;
$badgesFound = false;
?>

<div class="moduleCenterInformation ScrollBox">

    <div class="moduleCenterInformationBanner">
        <div class="moduleCenterInformationBannerText">
            Bienvenue sur l'accueil du Center du célèbre jeu en ligne Habboworld, il s'agit de la boutique du jeu qui propose régulièrement du
            contenu exclusif, des ventes et des enchères entre les joueurs !<br>
            Nous rappelons aux joueurs mineurs qu'il est obligatoire de demander l'autorisation à vos parents avant
            d'effectuer tout achat. Le non respect du règlement peut conduire à des sanctions pouvant aller jusqu'à
            l'exclusion définitive.
        </div>
    </div>

    <div class="moduleCenterInformationPackDisplay">
        <?php
        $sql = "SELECT * FROM habboworld_starter_packs ORDER BY id DESC LIMIT 2";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();

        $packs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($packs as $pack) {
            $packsFound = true;
            $id = $pack['id'];
            $title = $pack['title'];
            $snippet = $pack['snippet'];
            $citycashs = $pack['citycashs'];
            $diamonds = $pack['diamonds'];
            $roomId = $pack['room_id'];
            $rewards = json_decode($pack['rewards'], true);

            $bonusList = [];
            if (!empty($rewards['bonus'])) {
                foreach ($rewards['bonus'] as $bonus) {
                    if ($bonus['type'] === 'box') {
                        $bonusList[] = "{$bonus['amount']} boxs";
                    } elseif ($bonus['type'] === 'vip_days') {
                        $bonusList[] = "{$bonus['amount']} jours VIP";
                    }
                }
            }

            $bonusText = !empty($bonusList) ? "Bonus: " . implode(", ", array_slice($bonusList, 0, -1)) . (count($bonusList) > 1 ? " + " : "") . end($bonusList) : "";

            echo '
            <div class="moduleCenterInformationPack">
                <div class="moduleCenterInformationPackTitle">
                    <u>Starter pack:</u> ' . $securityManager->sanitize($title) . '
                </div>

                <div class="moduleCenterInformationPackBonus">
                    <div class="moduleCenterInformationPackBonusContainer">
                        ' . ($bonusText ?: "Pas de bonus disponibles") . '
                    </div>
                </div>

                <div class="moduleCenterInformationPackContainer">
                    <div class="moduleCenterInformationPackImage">
                        <img src="https://cdm.habboworld.be/assets/camera/thumbnail/' . $securityManager->sanitize($roomId) . '.png">
                    </div>

                    <div class="moduleCenterInformationPackDesc">
                        <span>' . $securityManager->sanitize($snippet) . '</span>

                        <div class="moduleCenterInformationPackButton" data-id="' . $securityManager->sanitize($id) . '">
                        ' . (!empty($citycashs) ? "
                            <div class=\"moduleCenterInformationPackButtonDisplay\">
                                " . $securityManager->sanitize($citycashs) . "
                                <div class=\"moduleCenterInformationPackCitycashIcon\"></div>
                            </div>" : "") . '
                            ' . ((!empty($citycashs) && !empty($diamonds)) ? "<p>+</p>" : "") . '
                            ' . (!empty($diamonds) ? "
                            <div class=\"moduleCenterInformationPackButtonDisplay\">
                                " . $securityManager->sanitize($diamonds) . "
                                <div class=\"moduleCenterInformationPackDiamondsIcon\"></div>
                            </div>" : "") . '
                        </div>
                    </div>
                </div>
            </div>';
        }
        ?>

    </div>

    <div class="moduleCenterInformationContainer">
        <div class="moduleCenterInformationBox">
            <div class="moduleCenterInformationBubbleTitle">Derniers rares à l'économie</div>
		<?php
			// Optimisation de la requête SQL en utilisant un JOIN
			$sql = "SELECT e.*, ci.cost_points AS rarePrice FROM habboworld_economy_rares e LEFT JOIN catalog_items ci ON ci.item_ids = e.item_id ORDER BY e.id DESC LIMIT 50";
			$stmt = $pdo->prepare($sql);
			$stmt->execute();

			$ecoRares = $stmt->fetchAll(PDO::FETCH_ASSOC);

			if (!empty($ecoRares)) {
			foreach ($ecoRares as $rares) {
		
			$raresFound = true;
			$itemId = $rares['item_id'];
        
			// Appel optimisé pour récupérer les noms d'items (public_name et item_name)
			$rareTitle = $centerManager->getItemName($itemId, 'public_name');
			$rareName = $centerManager->getItemName($itemId, 'item_name');
        
			// Récupération du prix rare, avec fallback si absent
			$rarePrice = $rares['rarePrice'] ?? '...';

			// Générer le nom d'image de façon plus propre (remplacement des caractères indésirables)
			$imageName = str_replace(['.', '-', '*'], ['_', '_', '_'], $rareName);
			$imageUrl = "https://cdm.habboworld.be/dcr/hof_furni/icon/{$imageName}_icon.png";

			// Formatage du prix en diamants
			$formattedPrice = $contextManager->formatNumber($rarePrice);

			// Affichage de l'élément rare
			echo '
			<div data-type="rare" data-id="' . $itemId . '" class="moduleCenterInformationObject">
			<div class="moduleCenterInformationBubble">
                <div class="moduleCenterInformationImage">
                    <img src="' . $imageUrl . '" />
                </div>
                <div class="moduleCenterInformationDisplay">
                    <span class="moduleCenterInformationTitle">' . htmlspecialchars($rareTitle) . '</span>
                    <span>' . $formattedPrice . ' diamants</span>
                </div>
            </div>
        </div>';
			}
		}
		?>
        </div>
        <div class="moduleCenterInformationBox">
            <div class="moduleCenterInformationBubbleTitle">Derniers badges à l'économie</div>
<?php
			// Charger les données des badges depuis le fichier JSON externe une seule fois
			$jsonContent = file_get_contents('https://cdm.habboworld.be/assets/gamedata/ExternalTexts.json');

			// Vérifier si le contenu JSON est valide
			if ($jsonContent === false) {
			die('Erreur lors du chargement des données des badges');
			}

			$badgeTexts = json_decode($jsonContent, true);

			// Vérifier que le JSON a été correctement décodé
			if (json_last_error() !== JSON_ERROR_NONE) {
			die('Erreur de décodage des données JSON');
			}

			// Récupérer les badges depuis la base de données
			$sql = "SELECT * FROM habboworld_economy_badges ORDER BY id DESC LIMIT 50";
			$stmt = $pdo->prepare($sql);
			$stmt->execute();

			$ecoBadges = $stmt->fetchAll(PDO::FETCH_ASSOC);

			// Affichage des badges
			foreach ($ecoBadges as $badges) {
			$badgesFound = true;
			$badgeCode = $badges['badge_code'];
    
			// Récupérer le titre du badge depuis le fichier JSON
			$badgeTitle = isset($badgeTexts['badge_name_' . $badgeCode]) ? $badgeTexts['badge_name_' . $badgeCode] : 'Nom inconnu';
    
			// Récupérer le prix du badge
			$badgePrice = $badges['cost_points'];

			// Affichage du badge
			echo '
			<div data-type="badge" data-id="' . htmlspecialchars($badgeCode) . '" class="moduleCenterInformationObject">
				<div class="moduleCenterInformationBubble">
					<div class="moduleCenterInformationImage">
						<img src="https://cdm.habboworld.be/c_images/album1584/' . htmlspecialchars($badgeCode) . '.gif" />
					</div>
				<div class="moduleCenterInformationDisplay">
					<span class="moduleCenterInformationTitle">' . htmlspecialchars($badgeTitle) . '</span>
					<span>' . $contextManager->formatNumber($badgePrice) . ' diamants</span>
				</div>
			</div>
		</div>';
	}
?>
        </div>
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/informations/module-center-informations.js'); ?>').then((obj) => new obj.ModuleCenterClub());
</script>