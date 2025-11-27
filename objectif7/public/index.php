<?php
/**
 * Page publique du site du laboratoire avec recherche et tri
 */

require_once '../config/database.php';

// Vérifier si c'est une requête AJAX
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Récupération des paramètres de recherche et de tri
$searchTeam = isset($_GET['search_team']) ? trim($_GET['search_team']) : '';
$searchMember = isset($_GET['search_member']) ? trim($_GET['search_member']) : '';
$searchGrade = isset($_GET['search_grade']) ? trim($_GET['search_grade']) : '';
$sortColumn = isset($_GET['sort']) ? $_GET['sort'] : '';
$sortOrder = isset($_GET['order']) && $_GET['order'] === 'desc' ? 'DESC' : 'ASC';

try {
    // Connexion à la base de données
    $pdo = getDBConnection();

    // Construction de la requête de base - chaque ligne est indépendante
    $query = "SELECT 
                t.id_team,
                t.nom AS team_name,
                t.description,
                u.id_user,
                u.nom AS user_nom,
                u.prenom AS user_prenom,
                u.grade,
                tm.role_dans_equipe
              FROM teams t
              LEFT JOIN team_members tm ON t.id_team = tm.team_id
              LEFT JOIN users u ON tm.usr_id = u.id_user";

    // Tableau pour stocker les conditions WHERE
    $conditions = [];
    $params = [];

    // Ajout des filtres de recherche
    if (!empty($searchTeam)) {
        $conditions[] = "t.nom LIKE :search_team";
        $params[':search_team'] = '%' . $searchTeam . '%';
    }

    if (!empty($searchMember)) {
        $conditions[] = "(u.nom LIKE :search_member OR u.prenom LIKE :search_member2 OR CONCAT(u.prenom, ' ', u.nom) LIKE :search_member3)";
        $params[':search_member'] = '%' . $searchMember . '%';
        $params[':search_member2'] = '%' . $searchMember . '%';
        $params[':search_member3'] = '%' . $searchMember . '%';
    }

    if (!empty($searchGrade)) {
        $conditions[] = "u.grade LIKE :search_grade";
        $params[':search_grade'] = '%' . $searchGrade . '%';
    }

    // Ajout des conditions WHERE si nécessaire
    if (!empty($conditions)) {
        $query .= " WHERE " . implode(" AND ", $conditions);
    }

    // Ajout du tri INDÉPENDANT pour chaque colonne
    $orderBy = "ORDER BY ";
    switch ($sortColumn) {
        case 'team':
            // Tri uniquement par nom d'équipe (COLLATE pour tri correct)
            $orderBy .= "t.nom COLLATE utf8mb4_general_ci " . $sortOrder;
            break;
        case 'member':
            // Tri par prénom puis nom (comme affiché : "Prénom Nom")
            $orderBy .= "u.prenom COLLATE utf8mb4_general_ci " . $sortOrder . ", u.nom COLLATE utf8mb4_general_ci " . $sortOrder;
            break;
        case 'grade':
            // Tri uniquement par grade
            $orderBy .= "u.grade COLLATE utf8mb4_general_ci " . $sortOrder;
            break;
        
        default:
            // Tri par défaut : équipe puis membre
            $orderBy .= "t.nom COLLATE utf8mb4_general_ci ASC, u.nom COLLATE utf8mb4_general_ci ASC";
    }

    $query .= " " . $orderBy;

    // Exécution de la requête
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $results = $stmt->fetchAll();

    // Regrouper les données pour affichage avec rowspan
    $flatData = [];
    foreach ($results as $row) {
        if ($row['id_user']) {
            $flatData[] = [
                'team_id' => $row['id_team'],
                'team_name' => $row['team_name'],
                'member_nom' => $row['user_nom'],
                'member_prenom' => $row['user_prenom'],
                'grade' => $row['grade'],
                'role' => $row['role_dans_equipe']
            ];
        }
    }

    // Regrouper les lignes consécutives avec le même nom d'équipe pour le rowspan
    $groupedData = [];
    $currentTeam = null;
    $teamRowCount = 0;
    
    foreach ($flatData as $index => $row) {
        if ($currentTeam !== $row['team_name']) {
            // Nouvelle équipe
            $currentTeam = $row['team_name'];
            $teamRowCount = 1;
            
            // Compter combien de lignes consécutives ont cette équipe
            for ($i = $index + 1; $i < count($flatData); $i++) {
                if ($flatData[$i]['team_name'] === $currentTeam) {
                    $teamRowCount++;
                } else {
                    break;
                }
            }
            
            $row['is_first_team_row'] = true;
            $row['team_rowspan'] = $teamRowCount;
        } else {
            $row['is_first_team_row'] = false;
        }
        
        $groupedData[] = $row;
    }

} catch (Exception $e) {
    $groupedData = [];
    $db_error = true;
}

// Si c'est une requête AJAX, renvoyer seulement le tableau HTML
if ($isAjax) {
    header('Content-Type: text/html; charset=utf-8');
    
    if (isset($db_error)) {
        echo '<tr><td colspan="4" style="text-align: center; color: red;">Erreur de connexion à la base de données</td></tr>';
    } elseif (empty($groupedData)) {
        echo '<tr><td colspan="4" style="text-align: center; font-style: italic; color: #999;">Aucun résultat ne correspond à vos critères</td></tr>';
    } else {
        foreach ($groupedData as $row) {
            echo '<tr>';
            if ($row['is_first_team_row']) {
                echo '<td class="team-cell" rowspan="' . $row['team_rowspan'] . '">';
                echo '<strong>' . htmlspecialchars($row['team_name']) . '</strong>';
                echo '</td>';
            }
            echo '<td>' . htmlspecialchars($row['member_prenom'] . ' ' . $row['member_nom']) . '</td>';
            echo '<td>' . htmlspecialchars($row['grade']) . '</td>';
            echo '</tr>';
        }
    }
    exit;
}

// Code HTML complet pour la page normale (non-AJAX)
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laboratoire de Recherche</title>
    <link rel="stylesheet" href="../styles.css" type="text/css" />
</head>

<body>
    <!-- Navigation -->
    <nav>
        <ul>
            <li><a href="#home">Accueil</a></li>
            <li>Équipes
                <ul>
                    <?php 
                    $uniqueTeams = [];
                    foreach ($groupedData as $row) {
                        if (!isset($uniqueTeams[$row['team_id']])) {
                            $uniqueTeams[$row['team_id']] = $row['team_name'];
                        }
                    }
                    foreach ($uniqueTeams as $id => $name): 
                    ?>
                        <li><a href="#team-<?php echo $id; ?>">
                                <?php echo htmlspecialchars($name); ?>
                            </a></li>
                    <?php endforeach; ?>
                </ul>
            </li>
            <li>Publications
                <ul>
                    <li><a href="#journals">Journaux</a></li>
                    <li><a href="#conferences">Conférences</a></li>
                </ul>
            </li>
            <li>Partenaires
               
            </li>
            <li><a href="#contact">Contact</a></li>
        </ul>
    </nav>

    <!-- Header -->
    <h1 id="home">Bienvenue au Laboratoire de Recherche</h1>

    <!-- Slideshow -->
    <div class="slides-container">
        <div class="slides">
            <div class="slide">
                <img src="../image1.jpg" alt="Recherche 1">
            </div>
            <div class="slide">
                <img src="../image2.jpg" alt="Recherche 2">
            </div>
            <div class="slide">
                <img src="../image3.jpg" alt="Recherche 3">
            </div>
            <div class="slide">
                <img src="../image4.jpg" alt="Recherche 4">
            </div>
            <div class="slide">
                <img src="../image1.jpg" alt="Recherche 1">
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <h2>Nos Équipes de Recherche</h2>

        <!-- Recherche et Tri -->
        <div class="search-container">
            <h3>Recherche et Tri</h3>
            <form id="searchForm">
                <div class="search-row">
                    <div class="search-group">
                        <label for="search_team">Rechercher par équipe :</label>
                        <input type="text" id="search_team" name="search_team" 
                               value="<?php echo htmlspecialchars($searchTeam); ?>" 
                               placeholder="Nom de l'équipe...">
                    </div>
                    <div class="search-group">
                        <label for="search_member">Rechercher par membre :</label>
                        <input type="text" id="search_member" name="search_member" 
                               value="<?php echo htmlspecialchars($searchMember); ?>" 
                               placeholder="Nom ou prénom...">
                    </div>
                    <div class="search-group">
                        <label for="search_grade">Rechercher par grade :</label>
                        <input type="text" id="search_grade" name="search_grade" 
                               value="<?php echo htmlspecialchars($searchGrade); ?>" 
                               placeholder="Grade...">
                    </div>
                </div>
                <input type="hidden" id="sort" name="sort" value="<?php echo htmlspecialchars($sortColumn); ?>">
                <input type="hidden" id="order" name="order" value="<?php echo htmlspecialchars($sortOrder); ?>">
                <div class="sort-buttons">
                    <button type="button" class="sort-btn <?php echo $sortColumn === 'team' ? 'active' : ''; ?>" data-column="team">
                        Trier par Équipe <span class="sort-icon"><?php echo $sortColumn === 'team' ? ($sortOrder === 'ASC' ? '↑' : '↓') : '↕'; ?></span>
                    </button>
                    <button type="button" class="sort-btn <?php echo $sortColumn === 'member' ? 'active' : ''; ?>" data-column="member">
                        Trier par Membre <span class="sort-icon"><?php echo $sortColumn === 'member' ? ($sortOrder === 'ASC' ? '↑' : '↓') : '↕'; ?></span>
                    </button>
                    <button type="button" class="sort-btn <?php echo $sortColumn === 'grade' ? 'active' : ''; ?>" data-column="grade">
                        Trier par Grade <span class="sort-icon"><?php echo $sortColumn === 'grade' ? ($sortOrder === 'ASC' ? '↑' : '↓') : '↕'; ?></span>
                    </button>
                   
                    <button type="button" class="reset-btn">Réinitialiser</button>
                </div>
            </form>
        </div>

        <!-- Teams Table -->
        <table id="teamsTable">
            <thead>
                <tr>
                    <th>Équipe</th>
                    <th>Membre</th>
                    <th>Grade</th>
                </tr>
            </thead>
            <tbody>
                <?php if (isset($db_error)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: red;">
                            Impossible de se connecter à la base de données. Veuillez réessayer plus tard.
                        </td>
                    </tr>
                <?php elseif (empty($groupedData)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; font-style: italic; color: #999;">
                            Aucun résultat ne correspond à vos critères de recherche.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($groupedData as $row): ?>
                        <tr>
                            <?php if ($row['is_first_team_row']): ?>
                                <td class="team-cell" rowspan="<?php echo $row['team_rowspan']; ?>">
                                    <strong><?php echo htmlspecialchars($row['team_name']); ?></strong>
                                </td>
                            <?php endif; ?>
                            <td>
                                <?php echo htmlspecialchars($row['member_prenom'] . ' ' . $row['member_nom']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['grade']); ?></td>
                            
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <h2 style="margin-top: 60px;">Présentation du Laboratoire</h2>
        <video width="100%" controls style="border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <source src="../Enregistrement de l'écran 2025-10-05 192757.mp4" type="video/mp4">
            Votre navigateur ne supporte pas la lecture de vidéos.
        </video>
    </div>

    <!-- Footer -->
    <footer id="contact">
        <p>📧 Contact: <a href="mailto:contact@laboratoire-tdw.dz">contact@laboratoire-tdw.dz</a></p>
        <p>École Supérieure d'Informatique, Alger, Algérie</p>
        <p>&copy; 2024 Laboratoire de Recherche TDW. Tous droits réservés.</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        $(document).ready(function() {
            let searchTimeout;
            let currentSort = $('#sort').val();
            let currentOrder = $('#order').val();

            // Fonction pour charger les données via AJAX
            function loadData() {
                const formData = $('#searchForm').serialize();
                
                // Ajouter effet de chargement
                $('#teamsTable tbody').addClass('loading');

                $.ajax({
                    url: window.location.pathname,
                    type: 'GET',
                    data: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    success: function(response) {
                        $('#teamsTable tbody').html(response);
                        $('#teamsTable tbody').removeClass('loading');
                    },
                    error: function() {
                        $('#teamsTable tbody').html(
                            '<tr><td colspan="4" style="text-align: center; color: red;">Erreur lors du chargement des données</td></tr>'
                        );
                        $('#teamsTable tbody').removeClass('loading');
                    }
                });
            }

            // Recherche en temps réel
            $('#search_team, #search_member, #search_grade').on('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    loadData();
                }, 500);
            });

            // Gestion des boutons de tri
            $('.sort-btn').on('click', function() {
                const column = $(this).data('column');
                
                // Si même colonne, inverser l'ordre
                if (currentSort === column) {
                    currentOrder = (currentOrder === 'asc') ? 'desc' : 'asc';
                } else {
                    // Nouvelle colonne, commencer par ASC
                    currentSort = column;
                    currentOrder = 'asc';
                }

                // Mettre à jour les champs cachés
                $('#sort').val(currentSort);
                $('#order').val(currentOrder);

                // Mettre à jour l'apparence des boutons
                $('.sort-btn').removeClass('active');
                $('.sort-btn .sort-icon').text('↕');
                
                $(this).addClass('active');
                $(this).find('.sort-icon').text(currentOrder === 'asc' ? '↑' : '↓');

                // Charger les données
                loadData();
            });

            // Bouton reset
            $('.reset-btn').on('click', function() {
                // Réinitialiser les champs
                $('#search_team, #search_member, #search_grade').val('');
                $('#sort').val('');
                $('#order').val('asc');
                currentSort = '';
                currentOrder = 'asc';

                // Réinitialiser l'apparence des boutons
                $('.sort-btn').removeClass('active');
                $('.sort-btn .sort-icon').text('↕');

                // Charger les données
                loadData();
            });
        });
    </script>
</body>

</html>