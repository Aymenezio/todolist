<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Get all tags
$stmt = $pdo->query("SELECT * FROM etiquettes ORDER BY nom");
$etiquettes = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-tags"></i> Liste des étiquettes</h1>
    <a href="ajouter.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Nouvelle étiquette
    </a>
</div>

<?php if (empty($etiquettes)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Aucune étiquette pour le moment.
        <a href="ajouter.php" class="alert-link">Créer votre première étiquette</a>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Étiquette</th>
                    <th>Nombre de tâches</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($etiquettes as $etiquette): ?>
                    <tr>
                        <td>
                            <span class="badge"
                                style="background-color: <?php echo htmlspecialchars($etiquette['couleur']); ?>">
                                <?php echo htmlspecialchars($etiquette['nom']); ?>
                            </span>
                        </td>
                        <td>
                            <?php
                            $stmt_count = $pdo->prepare("SELECT COUNT(*) as total FROM taches_etiquettes WHERE etiquette_id = ?");
                            $stmt_count->execute([$etiquette['id']]);
                            echo $stmt_count->fetch()['total'];
                            ?>
                        </td>
                        <td>
                            <a href="modifier.php?id=<?php echo $etiquette['id']; ?>" class="btn btn-sm btn-warning">
                                <i class="bi bi-pencil"></i> Modifier
                            </a>
                            <a href="supprimer.php?id=<?php echo $etiquette['id']; ?>" class="btn btn-sm btn-danger"
                                onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette étiquette ?');">
                                <i class="bi bi-trash"></i> Supprimer
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>