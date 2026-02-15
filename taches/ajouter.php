<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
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
    
    // Insert task
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO taches (projet_id, titre, description, priorite, statut, date_echeance, assigned_to, created_by) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$projet_id, $titre, $description, $priorite, $statut, $date_echeance, $assigned_to, $_SESSION['user_id']])) {
                $tache_id = $pdo->lastInsertId();
                
                // Insert tags associations
                if (!empty($etiquettes_ids)) {
                    $stmt_tag = $pdo->prepare("INSERT INTO taches_etiquettes (tache_id, etiquette_id) VALUES (?, ?)");
                    foreach ($etiquettes_ids as $etiquette_id) {
                        $stmt_tag->execute([$tache_id, $etiquette_id]);
                    }
                }
                
                // Log history - Task created
                $stmt_history = $pdo->prepare("INSERT INTO taches_historique (tache_id, action, nouvelle_valeur) 
                                                VALUES (?, ?, ?)");
                $stmt_history->execute([$tache_id, 'Tâche créée', $titre]);
                
                $pdo->commit();
                
                $_SESSION['message'] = "Tâche créée avec succès !";
                $_SESSION['message_type'] = "success";
                header('Location: liste.php');
                exit;
            } else {
                $pdo->rollBack();
                $errors[] = "Une erreur s'est produite lors de la création de la tâche.";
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
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">
                    <i class="bi bi-plus-circle"></i> Nouvelle tâche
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
                               value="<?php echo htmlspecialchars($_POST['titre'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="projet_id" class="form-label">Projet</label>
                            <select class="form-select" id="projet_id" name="projet_id">
                                <option value="">Aucun projet</option>
                                <?php foreach ($projets as $projet): ?>
                                    <option value="<?php echo $projet['id']; ?>"
                                            <?php echo ($_POST['projet_id'] ?? '') == $projet['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($projet['nom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="date_echeance" class="form-label">Date d'échéance</label>
                            <input type="date" class="form-control" id="date_echeance" name="date_echeance" 
                                   value="<?php echo htmlspecialchars($_POST['date_echeance'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="priorite" class="form-label">Priorité</label>
                            <select class="form-select" id="priorite" name="priorite">
                                <option value="basse" <?php echo ($_POST['priorite'] ?? '') === 'basse' ? 'selected' : ''; ?>>Basse</option>
                                <option value="normale" <?php echo ($_POST['priorite'] ?? 'normale') === 'normale' ? 'selected' : ''; ?>>Normale</option>
                                <option value="haute" <?php echo ($_POST['priorite'] ?? '') === 'haute' ? 'selected' : ''; ?>>Haute</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="statut" class="form-label">Statut</label>
                            <select class="form-select" id="statut" name="statut">
                                <option value="a_faire" <?php echo ($_POST['statut'] ?? 'a_faire') === 'a_faire' ? 'selected' : ''; ?>>À faire</option>
                                <option value="en_cours" <?php echo ($_POST['statut'] ?? '') === 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                                <option value="termine" <?php echo ($_POST['statut'] ?? '') === 'termine' ? 'selected' : ''; ?>>Terminé</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="assigned_to" class="form-label">Assigné à *</label>
                        <select class="form-select" id="assigned_to" name="assigned_to" required>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>"
                                        <?php echo ($_POST['assigned_to'] ?? $_SESSION['user_id']) == $user['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['username']); ?>
                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                        (Moi)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Les utilisateurs ne peuvent voir que les tâches qui leur sont assignées</small>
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
                                           <?php echo in_array($etiquette['id'], $_POST['etiquettes'] ?? []) ? 'checked' : ''; ?>>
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
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Créer
                        </button>
                        <a href="liste.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
