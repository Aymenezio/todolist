<?php
session_start();
require_once 'config/database.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

// Handle email reminder sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reminders'])) {
    // Get overdue tasks
    $stmt_overdue = $pdo->query("SELECT t.*, u.email, u.username 
                                  FROM taches t 
                                  JOIN users u ON 1=1
                                  WHERE t.date_echeance < CURDATE() 
                                  AND t.statut != 'termine'
                                  LIMIT 1");
    $user = $stmt_overdue->fetch();

    if ($user) {
        // Get current user email
        $stmt_user = $pdo->prepare("SELECT email, username FROM users WHERE id = ?");
        $stmt_user->execute([$_SESSION['user_id']]);
        $current_user = $stmt_user->fetch();

        // Get ALL overdue tasks for current user
        $stmt_tasks = $pdo->prepare("SELECT * FROM taches 
                                    WHERE date_echeance < CURDATE() 
                                    AND statut != 'termine'
                                    AND assigned_to = ?");
        $stmt_tasks->execute([$_SESSION['user_id']]);
        $overdue_tasks = $stmt_tasks->fetchAll();

        if (!empty($overdue_tasks) && $current_user) {
            $to = $current_user['email'];
            $subject = "Rappel: Tâches en retard - Todo List";

            $message = "Bonjour " . $current_user['username'] . ",\n\n";
            $message .= "Vous avez " . count($overdue_tasks) . " tâche(s) en retard :\n\n";

            foreach ($overdue_tasks as $task) {
                $message .= "- " . $task['titre'] . " (échéance: " . date('d/m/Y', strtotime($task['date_echeance'])) . ")\n";
            }

            $message .= "\nConnectez-vous pour gérer vos tâches.\n\n";
            $message .= "Cordialement,\nL'équipe Todo List";

            $headers = "From: noreply@todolist.com\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

            // Send email
            if (mail($to, $subject, $message, $headers)) {
                $_SESSION['message'] = "Rappel envoyé avec succès à " . $to . " !";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Erreur lors de l'envoi de l'email. Vérifiez la configuration mail() de PHP.";
                $_SESSION['message_type'] = "warning";
            }
        } else {
            $_SESSION['message'] = "Aucune tâche en retard à signaler !";
            $_SESSION['message_type'] = "info";
        }
    }

    header('Location: index.php');
    exit;
}

// Get statistics - Only tasks assigned to current user
$stmt_total = $pdo->prepare("SELECT COUNT(*) as total FROM taches WHERE assigned_to = ?");
$stmt_total->execute([$_SESSION['user_id']]);
$total_tasks = $stmt_total->fetch()['total'];

$stmt_completed = $pdo->prepare("SELECT COUNT(*) as completed FROM taches WHERE statut = 'termine' AND assigned_to = ?");
$stmt_completed->execute([$_SESSION['user_id']]);
$completed_tasks = $stmt_completed->fetch()['completed'];

$stmt_overdue = $pdo->prepare("SELECT COUNT(*) as overdue FROM taches 
                              WHERE date_echeance < CURDATE() AND statut != 'termine' AND assigned_to = ?");
$stmt_overdue->execute([$_SESSION['user_id']]);
$overdue_tasks = $stmt_overdue->fetch()['overdue'];

// Calculate completion percentage
$completion_percentage = $total_tasks > 0 ? round(($completed_tasks / $total_tasks) * 100) : 0;

// Get tasks by priority - Only tasks assigned to current user
$stmt_priority = $pdo->prepare("SELECT priorite, COUNT(*) as count 
                               FROM taches 
                               WHERE assigned_to = ?
                               GROUP BY priorite 
                               ORDER BY FIELD(priorite, 'haute', 'normale', 'basse')");
$stmt_priority->execute([$_SESSION['user_id']]);
$tasks_by_priority = $stmt_priority->fetchAll();

// Get tasks by status - Only tasks assigned to current user
$stmt_status = $pdo->prepare("SELECT statut, COUNT(*) as count 
                             FROM taches 
                             WHERE assigned_to = ?
                             GROUP BY statut 
                             ORDER BY FIELD(statut, 'a_faire', 'en_cours', 'termine')");
$stmt_status->execute([$_SESSION['user_id']]);
$tasks_by_status = $stmt_status->fetchAll();

// Get recent tasks - Only tasks assigned to current user
$stmt_recent = $pdo->prepare("SELECT t.*, p.nom as projet_nom, p.couleur as projet_couleur 
                             FROM taches t 
                             LEFT JOIN projets p ON t.projet_id = p.id 
                             WHERE t.assigned_to = ?
                             ORDER BY t.date_creation DESC 
                             LIMIT 5");
$stmt_recent->execute([$_SESSION['user_id']]);
$recent_tasks = $stmt_recent->fetchAll();

include 'includes/header.php';
?>

<h1 class="mb-4">
    <i class="bi bi-speedometer2"></i> Dashboard
</h1>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-list-task"></i> Total des tâches
                </h5>
                <h2 class="mb-0"><?php echo $total_tasks; ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-check-circle"></i> Tâches terminées
                </h5>
                <h2 class="mb-0"><?php echo $completed_tasks; ?></h2>
                <small><?php echo $completion_percentage; ?>% terminées</small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card text-white bg-danger">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-exclamation-triangle"></i> Tâches en retard
                </h5>
                <h2 class="mb-0"><?php echo $overdue_tasks; ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-percent"></i> Progression
                </h5>
                <h2 class="mb-0"><?php echo $completion_percentage; ?>%</h2>
                <div class="progress mt-2" style="height: 10px;">
                    <div class="progress-bar bg-light" role="progressbar"
                        style="width: <?php echo $completion_percentage; ?>%"
                        aria-valuenow="<?php echo $completion_percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Productivity Statistics Section -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Tâches par priorité</h5>
            </div>
            <div class="card-body">
                <?php if (empty($tasks_by_priority)): ?>
                    <p class="text-muted">Aucune tâche</p>
                <?php else: ?>
                    <?php foreach ($tasks_by_priority as $priority): ?>
                        <?php
                        $priority_info = [
                            'haute' => ['label' => 'Haute', 'color' => 'danger', 'icon' => 'exclamation-triangle'],
                            'normale' => ['label' => 'Normale', 'color' => 'primary', 'icon' => 'info-circle'],
                            'basse' => ['label' => 'Basse', 'color' => 'secondary', 'icon' => 'dash-circle']
                        ];
                        $info = $priority_info[$priority['priorite']];
                        $percentage = $total_tasks > 0 ? round(($priority['count'] / $total_tasks) * 100) : 0;
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span>
                                    <i class="bi bi-<?php echo $info['icon']; ?> text-<?php echo $info['color']; ?>"></i>
                                    <strong><?php echo $info['label']; ?></strong>
                                </span>
                                <span class="badge bg-<?php echo $info['color']; ?>">
                                    <?php echo $priority['count']; ?> (<?php echo $percentage; ?>%)
                                </span>
                            </div>
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar bg-<?php echo $info['color']; ?>" role="progressbar"
                                    style="width: <?php echo $percentage; ?>%" aria-valuenow="<?php echo $percentage; ?>"
                                    aria-valuemin="0" aria-valuemax="100">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Tâches par statut</h5>
            </div>
            <div class="card-body">
                <?php if (empty($tasks_by_status)): ?>
                    <p class="text-muted">Aucune tâche</p>
                <?php else: ?>
                    <?php foreach ($tasks_by_status as $status): ?>
                        <?php
                        $status_info = [
                            'a_faire' => ['label' => 'À faire', 'color' => 'secondary', 'icon' => 'circle'],
                            'en_cours' => ['label' => 'En cours', 'color' => 'primary', 'icon' => 'arrow-right-circle'],
                            'termine' => ['label' => 'Terminé', 'color' => 'success', 'icon' => 'check-circle-fill']
                        ];
                        $info = $status_info[$status['statut']];
                        $percentage = $total_tasks > 0 ? round(($status['count'] / $total_tasks) * 100) : 0;
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span>
                                    <i class="bi bi-<?php echo $info['icon']; ?> text-<?php echo $info['color']; ?>"></i>
                                    <strong><?php echo $info['label']; ?></strong>
                                </span>
                                <span class="badge bg-<?php echo $info['color']; ?>">
                                    <?php echo $status['count']; ?> (<?php echo $percentage; ?>%)
                                </span>
                            </div>
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar bg-<?php echo $info['color']; ?>" role="progressbar"
                                    style="width: <?php echo $percentage; ?>%" aria-valuenow="<?php echo $percentage; ?>"
                                    aria-valuemin="0" aria-valuemax="100">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Actions rapides</h5>
                <a href="taches/ajouter.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Nouvelle tâche
                </a>
                <a href="projets/ajouter.php" class="btn btn-secondary">
                    <i class="bi bi-folder-plus"></i> Nouveau projet
                </a>
                <a href="etiquettes/ajouter.php" class="btn btn-info text-white">
                    <i class="bi bi-tag"></i> Nouvelle étiquette
                </a>

                <?php if ($overdue_tasks > 0): ?>
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="send_reminders" class="btn btn-warning"
                            onclick="return confirm('Envoyer un email de rappel pour les tâches en retard ?');">
                            <i class="bi bi-envelope"></i> Envoyer les rappels (<?php echo $overdue_tasks; ?>)
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Tasks -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Tâches récentes</h5>

                <?php if (empty($recent_tasks)): ?>
                    <p class="text-muted">Aucune tâche pour le moment.</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($recent_tasks as $task): ?>
                            <a href="taches/voir.php?id=<?php echo $task['id']; ?>"
                                class="list-group-item list-group-item-action">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1">
                                        <?php if ($task['statut'] === 'termine'): ?>
                                            <i class="bi bi-check-circle-fill text-success"></i>
                                        <?php elseif ($task['statut'] === 'en_cours'): ?>
                                            <i class="bi bi-arrow-right-circle text-primary"></i>
                                        <?php else: ?>
                                            <i class="bi bi-circle text-secondary"></i>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($task['titre']); ?>
                                    </h6>
                                    <small class="text-muted">
                                        <?php echo date('d/m/Y H:i', strtotime($task['date_creation'])); ?>
                                    </small>
                                </div>

                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($task['projet_nom']): ?>
                                        <span class="badge" style="background-color: <?php echo $task['projet_couleur']; ?>">
                                            <?php echo htmlspecialchars($task['projet_nom']); ?>
                                        </span>
                                    <?php endif; ?>

                                    <?php
                                    $priority_colors = [
                                        'basse' => 'secondary',
                                        'normale' => 'primary',
                                        'haute' => 'danger'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $priority_colors[$task['priorite']]; ?>">
                                        <?php echo ucfirst($task['priorite']); ?>
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>