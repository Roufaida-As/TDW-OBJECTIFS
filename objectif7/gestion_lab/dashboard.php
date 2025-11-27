<?php
/**
 * Dashboard administrateur complet
 * Gestion des équipes et des membres avec toutes les fonctionnalités CRUD
 */

session_start();

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once '../config/database.php';
$pdo = getDBConnection();

// Récupérer toutes les équipes avec leurs membres
$query = "SELECT 
            t.id_team,
            t.nom AS team_name,
            t.description,
            u.id_user,
            u.nom AS user_nom,
            u.prenom AS user_prenom,
            u.grade,
            tm.role_dans_equipe,
            chef.nom AS chef_nom,
            chef.prenom AS chef_prenom
          FROM teams t
          LEFT JOIN team_members tm ON t.id_team = tm.team_id
          LEFT JOIN users u ON tm.usr_id = u.id_user
          LEFT JOIN users chef ON t.chef_id = chef.id_user
          ORDER BY t.nom ASC, u.nom ASC";

$results = executeQuery($pdo, $query);

// Organiser les données par équipe
$teams = [];
foreach ($results as $row) {
    $teamId = $row['id_team'];
    
    if (!isset($teams[$teamId])) {
        $teams[$teamId] = [
            'id' => $row['id_team'],
            'name' => $row['team_name'],
            'description' => $row['description'],
            'chef_id' => $row['chef_id'] ?? null,
            'chef' => $row['chef_nom'] ? $row['chef_prenom'] . ' ' . $row['chef_nom'] : 'Non défini',
            'members' => []
        ];
    }
    
    if ($row['id_user']) {
        $teams[$teamId]['members'][] = [
            'id' => $row['id_user'],
            'nom' => $row['user_nom'],
            'prenom' => $row['user_prenom'],
            'grade' => $row['grade'],
            'role' => $row['role_dans_equipe']
        ];
    }
}

// Récupérer tous les utilisateurs
$allUsers = executeQuery($pdo, "SELECT id_user, nom, prenom, grade, email FROM users ORDER BY nom ASC");

// Messages
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? '';
unset($_SESSION['message'], $_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrateur</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            font-size: 28px;
            color: #667eea;
            font-weight: 700;
        }
        
        .header-right {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .header-right span {
            color: #333;
            font-weight: 500;
        }
        
        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .logout-btn:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .section-title {
            color: white;
            font-size: 24px;
            margin: 40px 0 20px 0;
            font-weight: 600;
        }
        
        .forms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .form-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }
        
        .form-card h3 {
            color: #667eea;
            font-size: 20px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-warning:hover {
            background: #e0a800;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 193, 7, 0.4);
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 13px;
        }
        
        .team-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .team-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.15);
        }
        
        .team-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .team-name {
            font-size: 22px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 8px;
        }
        
        .team-info {
            color: #666;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .team-actions {
            display: flex;
            gap: 10px;
        }
        
        .members-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .members-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
            color: #333;
        }
        
        .members-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .members-table tr:hover {
            background: #f8f9fa;
        }
        
        .form-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .form-overlay.active {
            display: flex;
        }
        
        .form-container {
            background: white;
            padding: 35px;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideUp 0.3s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .form-container h2 {
            margin-bottom: 25px;
            color: #667eea;
            font-size: 24px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        
        .no-teams {
            text-align: center;
            padding: 60px;
            color: white;
            background: rgba(255,255,255,0.1);
            border-radius: 12px;
        }
        
        .no-teams h2 {
            font-size: 28px;
            margin-bottom: 15px;
        }
        
        .no-members {
            color: #999;
            font-style: italic;
            padding: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- En-tête -->
    <div class="header">
        <h1>Dashboard Administrateur</h1>
        <div class="header-right">
            <span>Bonjour, <?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?></span>
            <a href="logout.php" class="logout-btn">Déconnexion</a>
        </div>
    </div>
    
    <!-- Contenu principal -->
    <div class="container">
        
        <!-- Message de succès/erreur -->
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Section: Formulaires d'ajout -->
        <h2 class="section-title">Ajouter des éléments</h2>
        
        <div class="forms-grid">
            <!-- Formulaire: Ajouter une équipe -->
            <div class="form-card">
                <h3>Créer une nouvelle équipe</h3>
                <form method="POST" action="actions.php">
                    <input type="hidden" name="action" value="add_team">
                    
                    <div class="form-group">
                        <label for="team_name">Nom de l'équipe *</label>
                        <input type="text" id="team_name" name="team_name" required placeholder="Ex: Intelligence Artificielle">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" placeholder="Description de l'équipe..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="chef_id">Chef d'équipe</label>
                        <select id="chef_id" name="chef_id">
                            <option value="">-- Sélectionner un chef --</option>
                            <?php foreach ($allUsers as $user): ?>
                                <option value="<?php echo $user['id_user']; ?>">
                                    <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom'] . ' (' . $user['grade'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Créer l'équipe</button>
                </form>
            </div>
            
            <!-- Formulaire: Créer un nouveau membre -->
            <div class="form-card">
                <h3>Créer un nouveau membre</h3>
                <form method="POST" action="actions.php">
                    <input type="hidden" name="action" value="create_member">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_nom">Nom *</label>
                            <input type="text" id="new_nom" name="nom" required placeholder="Nom">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_prenom">Prénom *</label>
                            <input type="text" id="new_prenom" name="prenom" required placeholder="Prénom">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_email">Email *</label>
                        <input type="email" id="new_email" name="email" required placeholder="email@exemple.com">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_username">Nom d'utilisateur *</label>
                            <input type="text" id="new_username" name="username" required placeholder="username">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">Mot de passe *</label>
                            <input type="password" id="new_password" name="password" required placeholder="••••••••">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_grade">Grade *</label>
                            <select id="new_grade" name="grade" required>
                                <option value="">-- Sélectionner --</option>
                                <option value="Professor">Professeur</option>
                                <option value="MCA">Maître de conférences A</option>
                                <option value="MCB">Maître de conférences B</option>
                                <option value="MAA">Maître assistant A</option>
                                <option value="MAB">Maître assistant B</option>
                                <option value="PhD">Doctorant</option>
                                <option value="Etudiant">Étudiant</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_role">Rôle *</label>
                            <select id="new_role" name="role" required>
                                <option value="">-- Sélectionner --</option>
                                <option value="enseignant-chercheur">Enseignant-Chercheur</option>
                                <option value="doctorant">Doctorant</option>
                                <option value="etudiant">Étudiant</option>
                                <option value="invite">Invité</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_team">Équipe</label>
                            <select id="new_team" name="team_id">
                                <option value="">-- Aucune équipe --</option>
                                <?php foreach ($teams as $team): ?>
                                    <option value="<?php echo $team['id']; ?>">
                                        <?php echo htmlspecialchars($team['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_role_equipe">Rôle dans l'équipe</label>
                            <input type="text" id="new_role_equipe" name="role_equipe" placeholder="Ex: Membre">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Créer le membre</button>
                </form>
            </div>
        </div>
        
        <!-- Section: Liste des équipes -->
        <h2 class="section-title">Gestion des équipes</h2>
        
        <?php if (empty($teams)): ?>
            <div class="no-teams">
                <h2>Aucune équipe trouvée</h2>
                <p>Utilisez le formulaire ci-dessus pour créer votre première équipe</p>
            </div>
        <?php else: ?>
            <?php foreach ($teams as $team): ?>
                <div class="team-card">
                    <div class="team-header">
                        <div>
                            <div class="team-name"><?php echo htmlspecialchars($team['name']); ?></div>
                            <div class="team-info">
                                <strong>Chef d'équipe:</strong> <?php echo htmlspecialchars($team['chef']); ?>
                            </div>
                            <?php if ($team['description']): ?>
                                <div class="team-info">
                                    <strong>Description:</strong> <?php echo htmlspecialchars($team['description']); ?>
                                </div>
                            <?php endif; ?>
                            <div class="team-info">
                                <strong>Nombre de membres:</strong> <?php echo count($team['members']); ?>
                            </div>
                        </div>
                        <div class="team-actions">
                            <button class="btn btn-warning btn-small" 
                                    onclick="editTeam(<?php echo $team['id']; ?>, '<?php echo htmlspecialchars($team['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($team['description'] ?? '', ENT_QUOTES); ?>', <?php echo $team['chef_id'] ?? 'null'; ?>)">
                                Modifier
                            </button>
                            <button class="btn btn-danger btn-small" 
                                    onclick="deleteTeam(<?php echo $team['id']; ?>, '<?php echo htmlspecialchars($team['name'], ENT_QUOTES); ?>')">
                                Supprimer
                            </button>
                        </div>
                    </div>
                    
                    <?php if (!empty($team['members'])): ?>
                        <table class="members-table">
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Grade</th>
                                    <th>Rôle dans l'équipe</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($team['members'] as $member): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($member['nom']); ?></td>
                                        <td><?php echo htmlspecialchars($member['prenom']); ?></td>
                                        <td><?php echo htmlspecialchars($member['grade']); ?></td>
                                        <td><?php echo htmlspecialchars($member['role'] ?? 'Membre'); ?></td>
                                        <td>
                                            <button class="btn btn-warning btn-small" 
                                                    onclick="editMember(<?php echo $member['id']; ?>, '<?php echo htmlspecialchars($member['nom'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($member['prenom'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($member['grade'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($member['email'] ?? '', ENT_QUOTES); ?>')">
                                                Modifier
                                            </button>
                                            <button class="btn btn-danger btn-small" 
                                                    onclick="removeMember(<?php echo $team['id']; ?>, <?php echo $member['id']; ?>, '<?php echo htmlspecialchars($member['prenom'] . ' ' . $member['nom'], ENT_QUOTES); ?>')">
                                                Retirer
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-members">Aucun membre dans cette équipe</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Formulaire de modification d'équipe (modal) -->
    <div id="editTeamForm" class="form-overlay">
        <div class="form-container">
            <h2>Modifier l'équipe</h2>
            <form method="POST" action="actions.php">
                <input type="hidden" name="action" value="edit_team">
                <input type="hidden" id="edit_team_id" name="team_id">
                
                <div class="form-group">
                    <label for="edit_team_name">Nom de l'équipe *</label>
                    <input type="text" id="edit_team_name" name="team_name" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_chef_id">Chef d'équipe</label>
                    <select id="edit_chef_id" name="chef_id">
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($allUsers as $user): ?>
                            <option value="<?php echo $user['id_user']; ?>">
                                <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom'] . ' (' . $user['grade'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Enregistrer</button>
                    <button type="button" class="btn btn-danger" onclick="hideForm('editTeamForm')">Annuler</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Afficher le formulaire de modification
        function editTeam(teamId, teamName, description, chefId) {
            document.getElementById('edit_team_id').value = teamId;
            document.getElementById('edit_team_name').value = teamName;
            document.getElementById('edit_description').value = description || '';
            document.getElementById('edit_chef_id').value = chefId || '';
            document.getElementById('editTeamForm').classList.add('active');
        }
        
        // Masquer un formulaire
        function hideForm(formId) {
            document.getElementById(formId).classList.remove('active');
        }
        
        // Supprimer une équipe
        function deleteTeam(teamId, teamName) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer l'équipe "${teamName}" ?\n\nTous les membres seront automatiquement retirés de cette équipe.\n\nCette action est irréversible !`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'actions.php';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete_team';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'team_id';
                idInput.value = teamId;
                
                form.appendChild(actionInput);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Retirer un membre d'une équipe
        function removeMember(teamId, userId, memberName) {
            if (confirm(`Êtes-vous sûr de vouloir retirer ${memberName} de cette équipe ?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'actions.php';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'remove_member';
                
                const teamInput = document.createElement('input');
                teamInput.type = 'hidden';
                teamInput.name = 'team_id';
                teamInput.value = teamId;
                
                const userInput = document.createElement('input');
                userInput.type = 'hidden';
                userInput.name = 'user_id';
                userInput.value = userId;
                
                form.appendChild(actionInput);
                form.appendChild(teamInput);
                form.appendChild(userInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Fermer le formulaire en cliquant en dehors
        document.querySelectorAll('.form-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>