<?php
/**
 * Gestionnaire complet des actions administrateur
 * CRUD complet pour équipes et membres
 */

session_start();

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once '../config/database.php';
$pdo = getDBConnection();

// Vérifier que la requête est en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit();
}

// Récupérer l'action à effectuer
$action = $_POST['action'] ?? '';

/**
 * ========================================
 * AJOUTER UNE ÉQUIPE
 * ========================================
 */
if ($action === 'add_team') {
    
    $teamName = trim($_POST['team_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $chefId = !empty($_POST['chef_id']) ? intval($_POST['chef_id']) : null;
    
    // Validation
    if (empty($teamName)) {
        $_SESSION['message'] = "Le nom de l'équipe est obligatoire.";
        $_SESSION['message_type'] = 'error';
        header('Location: dashboard.php');
        exit();
    }
    
    try {
        // Vérifier si le nom existe déjà
        $checkQuery = "SELECT id_team FROM teams WHERE nom = :nom";
        $stmt = $pdo->prepare($checkQuery);
        $stmt->execute(['nom' => $teamName]);
        
        if ($stmt->fetch()) {
            $_SESSION['message'] = "Une équipe avec ce nom existe déjà.";
            $_SESSION['message_type'] = 'error';
            header('Location: dashboard.php');
            exit();
        }
        
        // Insérer la nouvelle équipe
        $insertQuery = "INSERT INTO teams (nom, description, chef_id) 
                        VALUES (:nom, :description, :chef_id)";
        $stmt = $pdo->prepare($insertQuery);
        $stmt->execute([
            'nom' => $teamName,
            'description' => $description,
            'chef_id' => $chefId
        ]);
        
        $_SESSION['message'] = "✅ L'équipe '$teamName' a été créée avec succès.";
        $_SESSION['message_type'] = 'success';
        
    } catch (PDOException $e) {
        $_SESSION['message'] = "❌ Erreur lors de la création de l'équipe : " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }
    
    header('Location: dashboard.php');
    exit();
}

/**
 * ========================================
 * MODIFIER UNE ÉQUIPE
 * ========================================
 */
if ($action === 'edit_team') {
    
    $teamId = intval($_POST['team_id'] ?? 0);
    $teamName = trim($_POST['team_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $chefId = !empty($_POST['chef_id']) ? intval($_POST['chef_id']) : null;
    
    // Validation
    if ($teamId <= 0 || empty($teamName)) {
        $_SESSION['message'] = "Données invalides.";
        $_SESSION['message_type'] = 'error';
        header('Location: dashboard.php');
        exit();
    }
    
    try {
        // Vérifier si un autre équipe a déjà ce nom
        $checkQuery = "SELECT id_team FROM teams WHERE nom = :nom AND id_team != :id_team";
        $stmt = $pdo->prepare($checkQuery);
        $stmt->execute([
            'nom' => $teamName,
            'id_team' => $teamId
        ]);
        
        if ($stmt->fetch()) {
            $_SESSION['message'] = "Une autre équipe avec ce nom existe déjà.";
            $_SESSION['message_type'] = 'error';
            header('Location: dashboard.php');
            exit();
        }
        
        // Mettre à jour l'équipe
        $updateQuery = "UPDATE teams 
                        SET nom = :nom, 
                            description = :description, 
                            chef_id = :chef_id 
                        WHERE id_team = :id_team";
        $stmt = $pdo->prepare($updateQuery);
        $stmt->execute([
            'nom' => $teamName,
            'description' => $description,
            'chef_id' => $chefId,
            'id_team' => $teamId
        ]);
        
        $_SESSION['message'] = "✅ L'équipe a été modifiée avec succès.";
        $_SESSION['message_type'] = 'success';
        
    } catch (PDOException $e) {
        $_SESSION['message'] = "❌ Erreur lors de la modification de l'équipe : " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }
    
    header('Location: dashboard.php');
    exit();
}

/**
 * ========================================
 * SUPPRIMER UNE ÉQUIPE
 * ========================================
 */
if ($action === 'delete_team') {
    
    $teamId = intval($_POST['team_id'] ?? 0);
    
    // Validation
    if ($teamId <= 0) {
        $_SESSION['message'] = "ID d'équipe invalide.";
        $_SESSION['message_type'] = 'error';
        header('Location: dashboard.php');
        exit();
    }
    
    try {
        // D'abord supprimer tous les membres de l'équipe
        $deleteMembersQuery = "DELETE FROM team_members WHERE team_id = :team_id";
        $stmt = $pdo->prepare($deleteMembersQuery);
        $stmt->execute(['team_id' => $teamId]);
        
        // Ensuite supprimer l'équipe
        $deleteTeamQuery = "DELETE FROM teams WHERE id_team = :id_team";
        $stmt = $pdo->prepare($deleteTeamQuery);
        $stmt->execute(['id_team' => $teamId]);
        
        $_SESSION['message'] = "✅ L'équipe et tous ses membres ont été supprimés avec succès.";
        $_SESSION['message_type'] = 'success';
        
    } catch (PDOException $e) {
        $_SESSION['message'] = "❌ Erreur lors de la suppression de l'équipe : " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }
    
    header('Location: dashboard.php');
    exit();
}

/**
 * ========================================
 * AJOUTER UN MEMBRE À UNE ÉQUIPE
 * ========================================
 */
if ($action === 'add_member') {
    
    $teamId = intval($_POST['team_id'] ?? 0);
    $userId = intval($_POST['user_id'] ?? 0);
    $roleEquipe = trim($_POST['role_equipe'] ?? '');
    
    // Validation
    if ($teamId <= 0 || $userId <= 0) {
        $_SESSION['message'] = "Données invalides.";
        $_SESSION['message_type'] = 'error';
        header('Location: dashboard.php');
        exit();
    }
    
    try {
        // Vérifier si le membre est déjà dans l'équipe
        $checkQuery = "SELECT id FROM team_members 
                       WHERE team_id = :team_id AND usr_id = :usr_id";
        $stmt = $pdo->prepare($checkQuery);
        $stmt->execute([
            'team_id' => $teamId,
            'usr_id' => $userId
        ]);
        
        if ($stmt->fetch()) {
            $_SESSION['message'] = "Ce membre fait déjà partie de cette équipe.";
            $_SESSION['message_type'] = 'error';
            header('Location: dashboard.php');
            exit();
        }
        
        // Ajouter le membre à l'équipe
        $insertQuery = "INSERT INTO team_members (team_id, usr_id, role_dans_equipe) 
                        VALUES (:team_id, :usr_id, :role_dans_equipe)";
        $stmt = $pdo->prepare($insertQuery);
        $stmt->execute([
            'team_id' => $teamId,
            'usr_id' => $userId,
            'role_dans_equipe' => $roleEquipe
        ]);
        
        $_SESSION['message'] = "✅ Le membre a été ajouté à l'équipe avec succès.";
        $_SESSION['message_type'] = 'success';
        
    } catch (PDOException $e) {
        $_SESSION['message'] = "❌ Erreur lors de l'ajout du membre : " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }
    
    header('Location: dashboard.php');
    exit();
}

/**
 * ========================================
 * RETIRER UN MEMBRE D'UNE ÉQUIPE
 * ========================================
 */
if ($action === 'remove_member') {
    
    $teamId = intval($_POST['team_id'] ?? 0);
    $userId = intval($_POST['user_id'] ?? 0);
    
    // Validation
    if ($teamId <= 0 || $userId <= 0) {
        $_SESSION['message'] = "Données invalides.";
        $_SESSION['message_type'] = 'error';
        header('Location: dashboard.php');
        exit();
    }
    
    try {
        // Retirer le membre de l'équipe
        $deleteQuery = "DELETE FROM team_members 
                        WHERE team_id = :team_id AND usr_id = :usr_id";
        $stmt = $pdo->prepare($deleteQuery);
        $stmt->execute([
            'team_id' => $teamId,
            'usr_id' => $userId
        ]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['message'] = "✅ Le membre a été retiré de l'équipe avec succès.";
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = "⚠️ Le membre n'a pas pu être retiré (peut-être n'était-il pas dans l'équipe).";
            $_SESSION['message_type'] = 'error';
        }
        
    } catch (PDOException $e) {
        $_SESSION['message'] = "❌ Erreur lors du retrait du membre : " . $e->getMessage();
        $_SESSION['message_type'] = 'error';
    }
    
    header('Location: dashboard.php');
    exit();
}

// Si aucune action valide n'est trouvée
$_SESSION['message'] = "⚠️ Action non reconnue.";
$_SESSION['message_type'] = 'error';
header('Location: dashboard.php');
exit();
?>