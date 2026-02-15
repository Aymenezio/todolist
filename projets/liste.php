<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Get all projects
$stmt = $pdo->query("SELECT * FROM projets ORDER BY nom");
$projets = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-folder"></i> Liste des projets</h1>
    <a href="ajouter.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Nouveau projet
    </a>
</div>

<?php if (empty($projets)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Aucun projet pour le moment.
        <a href="ajouter.php" class="alert-link">Créer votre premier projet</a>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($projets as $projet): ?>
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-header text-white"
                        style="background-color: <?php echo htmlspecialchars($projet['couleur']); ?>">
                        <h5 class="mb-0">
                            <?php echo htmlspecialchars($projet['nom']); ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $stmt_count = $pdo->prepare("SELECT COUNT(*) as total FROM taches WHERE projet_id = ?");
                        $stmt_count->execute([$projet['id']]);
                        $task_count = $stmt_count->fetch()['total'];
                        ?>
                        <p class="card-text">
                            <i class="bi bi-check2-square"></i>
                            <?php echo $task_count; ?> tâche(s)
                        </p>
                        <div class="d-flex gap-2">
                            <a href="modifier.php?id=<?php echo $projet['id']; ?>" class="btn btn-sm btn-warning">
                                <i class="bi bi-pencil"></i> Modifier
                            </a>
                            <a href="supprimer.php?id=<?php echo $projet['id']; ?>" class="btn btn-sm btn-danger"
                                onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce projet ?');">
                                <i class="bi bi-trash"></i> Supprimer
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>