<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$id = $_GET['id'] ?? 0;

// Get task - Only if assigned to current user
$stmt = $pdo->prepare("SELECT * FROM taches WHERE id = ? AND assigned_to = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$tache = $stmt->fetch();

if (!$tache) {
    $_SESSION['message'] = "Tâche introuvable ou vous n'avez pas accès à cette tâche.";
    $_SESSION['message_type'] = "danger";
    header('Location: liste.php');
    exit;
}

// Get all projects
$stmt_projets = $pdo->query("SELECT * FROM projets ORDER BY nom");
$projets = $stmt_projets->fetchAll();

// Get all tags
$stmt_etiquettes = $pdo->query("SELECT * FROM etiquettes ORDER BY nom");
$etiquettes = $stmt_etiquettes->fetchAll();

// Get all users for assignment
$stmt_users = $pdo->query("SELECT id, username FROM users ORDER BY username");
$users = $stmt_users->fetchAll();

// Get current task tags
$stmt_current_tags = $pdo->prepare("SELECT etiquette_id FROM taches_etiquettes WHERE tache_id = ?");
$stmt_current_tags->execute([$id]);
$current_tags = array_column($stmt_current_tags->fetchAll(), 'etiquette_id');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $projet_id = $_POST['projet_id'] ?? null;
    $priorite = $_POST['priorite'] ?? 'normale';
    $statut = $_POST['statut'] ?? 'a_faire';
    $date_echeance = $_POST['date_echeance'] ?? null;
    $assigned_to = $_POST['assigned_to'] ?? null;
    $etiquettes_ids = $_POST['etiquettes'] ?? [];
    
    // Validation
    if (empty($titre)) {
        $errors[] = "Le titre de la tâche est requis.";
    }
    
    if ($projet_id === '') {
        $projet_id = null;
    }
    
    if ($date_echeance === '') {
        $date_echeance = null;
    }
    
    if ($assigned_to === '') {
        $assigned_to = null;
    }
    
    // Update task
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("UPDATE taches 
                                   SET projet_id = ?, titre = ?, description = ?, priorite = ?, statut = ?, date_echeance = ?, assigned_to = ? 
                                   WHERE id = ?");
            
            if ($stmt->execute([$projet_id, $titre, $description, $priorite, $statut, $date_echeance, $assigned_to, $id])) {
                // Update tags associations
                $stmt_delete_tags = $pdo->prepare("DELETE FROM taches_etiquettes WHERE tache_id = ?");
                $stmt_delete_tags->execute([$id]);
                
                if (!empty($etiquettes_ids)) {
                    $stmt_tag = $pdo->prepare("INSERT INTO taches_etiquettes (tache_id, etiquette_id) VALUES (?, ?)");
                    foreach ($etiquettes_ids as $etiquette_id) {
                        $stmt_tag->execute([$id, $etiquette_id]);
                    }
                }
                
                // Log history - Task updated
                $stmt_history = $pdo->prepare("INSERT INTO taches_historique (tache_id, action) VALUES (?, ?)");
                $stmt_history->execute([$id, 'Tâche modifiée']);
                
                // Log status change if different
                if ($tache['statut'] !== $statut) {
                    $statut_labels = [
                        'a_faire' => 'À faire',
                        'en_cours' => 'En cours',
                        'termine' => 'Terminé'
                    ];
                    $stmt_status = $pdo->prepare("INSERT INTO taches_historique (tache_id, action, ancienne_valeur, nouvelle_valeur) 
                                                   VALUES (?, ?, ?, ?)");
                    $stmt_status->execute([
                        $id, 
                        'Statut modifié', 
                        $statut_labels[$tache['statut']], 
                        $statut_labels[$statut]
                    ]);
                }
                
                // Log assignment change if different
                if (($tache['assigned_to'] ?? null) != $assigned_to) {
                    $old_user = null;
                    $new_user = null;
                    
                    if ($tache['assigned_to']) {
                        $stmt_old = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                        $stmt_old->execute([$tache['assigned_to']]);
                        $old_user_data = $stmt_old->fetch();
                        $old_user = $old_user_data ? $old_user_data['username'] : 'Inconnu';
                    }
                    
                    if ($assigned_to) {
                        $stmt_new = $pdo->prepare("SELECT username FROM users WHERE id = ?");
                        $stmt_new->execute([$assigned_to]);
                        $new_user_data = $stmt_new->fetch();
                        $new_user = $new_user_data ? $new_user_data['username'] : 'Inconnu';
                    }
                    
                    $stmt_assign = $pdo->prepare("INSERT INTO taches_historique (tache_id, action, ancienne_valeur, nouvelle_valeur) 
                                                   VALUES (?, ?, ?, ?)");
                    $stmt_assign->execute([
                        $id, 
                        'Assignation modifiée', 
                        $old_user ?? 'Non assigné', 
                        $new_user ?? 'Non assigné'
                    ]);
                }
                
                $pdo->commit();
                
                $_SESSION['message'] = "Tâche modifiée avec succès !";
                $_SESSION['message_type'] = "success";
                header('Location: voir.php?id=' . $id);
                exit;
            } else {
                $pdo->rollBack();
                $errors[] = "Une erreur s'est produite lors de la modification de la tâche.";
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Une erreur s'est produite : " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-warning">
                <h4 class="mb-0">
                    <i class="bi bi-pencil"></i> Modifier la tâche
                </h4>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="titre" class="form-label">Titre de la tâche *</label>
                        <input type="text" class="form-control" id="titre" name="titre" 
                               value="<?php echo htmlspecialchars($_POST['titre'] ?? $tache['titre']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($_POST['description'] ?? $tache['description']); ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="projet_id" class="form-label">Projet</label>
                            <select class="form-select" id="projet_id" name="projet_id">
                                <option value="">Aucun projet</option>
                                <?php foreach ($projets as $projet): ?>
                                    <option value="<?php echo $projet['id']; ?>"
                                            <?php echo ($_POST['projet_id'] ?? $tache['projet_id']) == $projet['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($projet['nom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="date_echeance" class="form-label">Date d'échéance</label>
                            <input type="date" class="form-control" id="date_echeance" name="date_echeance" 
                                   value="<?php echo htmlspecialchars($_POST['date_echeance'] ?? $tache['date_echeance']); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="priorite" class="form-label">Priorité</label>
                            <select class="form-select" id="priorite" name="priorite">
                                <option value="basse" <?php echo ($_POST['priorite'] ?? $tache['priorite']) === 'basse' ? 'selected' : ''; ?>>Basse</option>
                                <option value="normale" <?php echo ($_POST['priorite'] ?? $tache['priorite']) === 'normale' ? 'selected' : ''; ?>>Normale</option>
                                <option value="haute" <?php echo ($_POST['priorite'] ?? $tache['priorite']) === 'haute' ? 'selected' : ''; ?>>Haute</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="statut" class="form-label">Statut</label>
                            <select class="form-select" id="statut" name="statut">
                                <option value="a_faire" <?php echo ($_POST['statut'] ?? $tache['statut']) === 'a_faire' ? 'selected' : ''; ?>>À faire</option>
                                <option value="en_cours" <?php echo ($_POST['statut'] ?? $tache['statut']) === 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                                <option value="termine" <?php echo ($_POST['statut'] ?? $tache['statut']) === 'termine' ? 'selected' : ''; ?>>Terminé</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="assigned_to" class="form-label">Assigné à</label>
                        <select class="form-select" id="assigned_to" name="assigned_to">
                            <option value="">Non assigné</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>"
                                        <?php echo ($_POST['assigned_to'] ?? $tache['assigned_to']) == $user['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['username']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Sélectionnez l'utilisateur responsable de cette tâche</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Étiquettes</label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($etiquettes as $etiquette): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" 
                                           id="etiquette_<?php echo $etiquette['id']; ?>" 
                                           name="etiquettes[]" 
                                           value="<?php echo $etiquette['id']; ?>"
                                           <?php echo in_array($etiquette['id'], $_POST['etiquettes'] ?? $current_tags) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="etiquette_<?php echo $etiquette['id']; ?>">
                                        <span class="badge" style="background-color: <?php echo $etiquette['couleur']; ?>">
                                            <?php echo htmlspecialchars($etiquette['nom']); ?>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-check-circle"></i> Modifier
                        </button>
                        <a href="voir.php?id=<?php echo $id; ?>" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
