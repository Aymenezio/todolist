<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Handle drag & drop reorder submission (List view)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_order'])) {
    $task_order_json = $_POST['task_order'];
    $task_order = json_decode($task_order_json, true);
    
    if ($task_order && is_array($task_order)) {
        $stmt = $pdo->prepare("UPDATE taches SET ordre = ? WHERE id = ?");
        
        foreach ($task_order as $ordre => $task_id) {
            $stmt->execute([$ordre, $task_id]);
        }
        
        $_SESSION['message'] = "Ordre des tâches mis à jour avec succès !";
        $_SESSION['message_type'] = "success";
    }
    header('Location: liste.php?' . http_build_query($_GET));
    exit;
}

// Handle drag & drop status update (Kanban view)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kanban_update'])) {
    $task_id = intval($_POST['task_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? '';
    $new_order = intval($_POST['new_order'] ?? 0);
    
    if ($task_id > 0 && in_array($new_status, ['a_faire', 'en_cours', 'termine'])) {
        try {
            $pdo->beginTransaction();
            
            // Update task status and order
            $stmt = $pdo->prepare("UPDATE taches SET statut = ?, ordre = ? WHERE id = ?");
            $stmt->execute([$new_status, $new_order, $task_id]);
            
            // Log status change in history
            $stmt_history = $pdo->prepare("INSERT INTO taches_historique (tache_id, action, nouvelle_valeur) VALUES (?, ?, ?)");
            $status_labels = [
                'a_faire' => 'À faire',
                'en_cours' => 'En cours',
                'termine' => 'Terminé'
            ];
            $stmt_history->execute([$task_id, 'Statut modifié (Kanban)', $status_labels[$new_status]]);
            
            $pdo->commit();
            $_SESSION['message'] = "Tâche mise à jour avec succès !";
            $_SESSION['message_type'] = "success";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['message'] = "Erreur lors de la mise à jour.";
            $_SESSION['message_type'] = "danger";
        }
    }
    header('Location: liste.php?' . http_build_query($_GET));
    exit;
}

// Get view mode (list or kanban)
$view_mode = $_GET['view'] ?? 'list';

// Get filter parameters
$filter_projet = $_GET['projet'] ?? '';
$filter_priorite = $_GET['priorite'] ?? '';
$filter_statut = $_GET['statut'] ?? '';
$filter_assigned = $_GET['assigned'] ?? '';

// Build query with filters - Users can only see tasks assigned to them
$query = "SELECT t.*, p.nom as projet_nom, p.couleur as projet_couleur,
                 u_assigned.username as assigned_username,
                 u_created.username as created_username
          FROM taches t 
          LEFT JOIN projets p ON t.projet_id = p.id 
          LEFT JOIN users u_assigned ON t.assigned_to = u_assigned.id
          LEFT JOIN users u_created ON t.created_by = u_created.id
          WHERE t.assigned_to = ?";
$params = [$_SESSION['user_id']];

if (!empty($filter_projet)) {
    $query .= " AND t.projet_id = ?";
    $params[] = $filter_projet;
}

if (!empty($filter_priorite)) {
    $query .= " AND t.priorite = ?";
    $params[] = $filter_priorite;
}

if (!empty($filter_statut)) {
    $query .= " AND t.statut = ?";
    $params[] = $filter_statut;
}

// Note: Assignment filter removed since users can only see their own tasks

// Order by ordre column for drag & drop, then by date
$query .= " ORDER BY t.ordre ASC, t.date_creation DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$taches = $stmt->fetchAll();

// Get all projects for filter
$stmt_projets = $pdo->query("SELECT * FROM projets ORDER BY nom");
$projets = $stmt_projets->fetchAll();

// Get all users for filter
$stmt_users = $pdo->query("SELECT id, username FROM users ORDER BY username");
$users = $stmt_users->fetchAll();

// Group tasks by status for kanban view
$taches_by_status = [
    'a_faire' => [],
    'en_cours' => [],
    'termine' => []
];

foreach ($taches as $tache) {
    $taches_by_status[$tache['statut']][] = $tache;
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-check2-square"></i> Liste des tâches</h1>
    <div>
        <a href="ajouter.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nouvelle tâche
        </a>
    </div>
</div>

<!-- View Toggle Buttons -->
<div class="mb-3">
    <div class="btn-group" role="group">
        <?php
        $current_params = $_GET;
        $current_params['view'] = 'list';
        $list_url = '?' . http_build_query($current_params);

        $current_params['view'] = 'kanban';
        $kanban_url = '?' . http_build_query($current_params);
        ?>
        <a href="<?php echo $list_url; ?>"
            class="btn btn-<?php echo $view_mode === 'list' ? 'primary' : 'outline-primary'; ?>">
            <i class="bi bi-list-ul"></i> Vue Liste
        </a>
        <a href="<?php echo $kanban_url; ?>"
            class="btn btn-<?php echo $view_mode === 'kanban' ? 'primary' : 'outline-primary'; ?>">
            <i class="bi bi-kanban"></i> Vue Kanban
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title"><i class="bi bi-funnel"></i> Filtres</h5>
        <form method="GET" action="" class="row g-3">
            <!-- Preserve view mode -->
            <input type="hidden" name="view" value="<?php echo htmlspecialchars($view_mode); ?>">

            <div class="col-md-3">
                <label for="projet" class="form-label">Projet</label>
                <select class="form-select" id="projet" name="projet">
                    <option value="">Tous les projets</option>
                    <?php foreach ($projets as $projet): ?>
                        <option value="<?php echo $projet['id']; ?>" <?php echo $filter_projet == $projet['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($projet['nom']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="priorite" class="form-label">Priorité</label>
                <select class="form-select" id="priorite" name="priorite">
                    <option value="">Toutes les priorités</option>
                    <option value="basse" <?php echo $filter_priorite === 'basse' ? 'selected' : ''; ?>>Basse</option>
                    <option value="normale" <?php echo $filter_priorite === 'normale' ? 'selected' : ''; ?>>Normale
                    </option>
                    <option value="haute" <?php echo $filter_priorite === 'haute' ? 'selected' : ''; ?>>Haute</option>
                </select>
            </div>

            <div class="col-md-3">
                <label for="statut" class="form-label">Statut</label>
                <select class="form-select" id="statut" name="statut">
                    <option value="">Tous les statuts</option>
                    <option value="a_faire" <?php echo $filter_statut === 'a_faire' ? 'selected' : ''; ?>>À faire</option>
                    <option value="en_cours" <?php echo $filter_statut === 'en_cours' ? 'selected' : ''; ?>>En cours
                    </option>
                    <option value="termine" <?php echo $filter_statut === 'termine' ? 'selected' : ''; ?>>Terminé</option>
                </select>
            </div>


            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Filtrer
                </button>
                <a href="liste.php?view=<?php echo htmlspecialchars($view_mode); ?>" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> Réinitialiser
                </a>
            </div>
        </form>
    </div>
</div>

<?php if (empty($taches)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Aucune tâche pour le moment.
        <a href="ajouter.php" class="alert-link">Créer votre première tâche</a>
    </div>
<?php elseif ($view_mode === 'kanban'): ?>
    <!-- KANBAN VIEW -->
    <div class="mb-2 text-muted">
        <i class="bi bi-info-circle"></i> <small>Glissez-déposez les tâches entre les colonnes pour changer le statut</small>
    </div>
    <div class="row">
        <?php
        $kanban_columns = [
            'a_faire' => ['title' => 'À faire', 'icon' => 'circle', 'color' => 'secondary'],
            'en_cours' => ['title' => 'En cours', 'icon' => 'arrow-right-circle', 'color' => 'primary'],
            'termine' => ['title' => 'Terminé', 'icon' => 'check-circle-fill', 'color' => 'success']
        ];

        foreach ($kanban_columns as $statut => $column):
            ?>
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-header bg-<?php echo $column['color']; ?> text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-<?php echo $column['icon']; ?>"></i>
                            <?php echo $column['title']; ?>
                            <span class="badge bg-light text-dark float-end">
                                <?php echo count($taches_by_status[$statut]); ?>
                            </span>
                        </h5>
                    </div>
                    <div class="card-body p-2 kanban-column" data-status="<?php echo $statut; ?>" style="min-height: 400px;">
                        <?php if (empty($taches_by_status[$statut])): ?>
                            <p class="text-muted text-center mt-3">Aucune tâche</p>
                        <?php else: ?>
                            <?php foreach ($taches_by_status[$statut] as $tache): ?>
                                <div class="card mb-2 kanban-task" data-task-id="<?php echo $tache['id']; ?>" data-status="<?php echo $statut; ?>" style="cursor: move;">
                                    <div class="card-body p-2">
                                        <h6 class="card-title mb-1">
                                            <a href="voir.php?id=<?php echo $tache['id']; ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($tache['titre']); ?>
                                            </a>
                                        </h6>

                                        <?php if ($tache['description']): ?>
                                            <p class="card-text small text-muted mb-2">
                                                <?php echo htmlspecialchars(substr($tache['description'], 0, 60)); ?>
                                                <?php echo strlen($tache['description']) > 60 ? '...' : ''; ?>
                                            </p>
                                        <?php endif; ?>

                                        <div class="d-flex flex-wrap gap-1">
                                            <?php if ($tache['projet_nom']): ?>
                                                <span class="badge"
                                                    style="background-color: <?php echo $tache['projet_couleur']; ?>; font-size: 0.7rem;">
                                                    <?php echo htmlspecialchars($tache['projet_nom']); ?>
                                                </span>
                                            <?php endif; ?>

                                            <?php
                                            $priority_colors = [
                                                'basse' => 'secondary',
                                                'normale' => 'primary',
                                                'haute' => 'danger'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $priority_colors[$tache['priorite']]; ?>"
                                                style="font-size: 0.7rem;">
                                                <?php echo ucfirst($tache['priorite']); ?>
                                            </span>

                                            <?php if ($tache['date_echeance']): ?>
                                                <?php
                                                $is_overdue = $tache['date_echeance'] < date('Y-m-d') && $tache['statut'] !== 'termine';
                                                ?>
                                                <span class="badge bg-<?php echo $is_overdue ? 'danger' : 'info'; ?>"
                                                    style="font-size: 0.7rem;">
                                                    <?php echo date('d/m', strtotime($tache['date_echeance'])); ?>
                                                </span>
                                            <?php endif; ?>
                                            
                                            <?php if ($tache['assigned_username']): ?>
                                                <span class="badge bg-info" style="font-size: 0.7rem;">
                                                    <i class="bi bi-person"></i> <?php echo htmlspecialchars($tache['assigned_username']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary" style="font-size: 0.7rem;">
                                                    <i class="bi bi-person-x"></i> Non assigné
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="mt-2">
                                            <a href="modifier.php?id=<?php echo $tache['id']; ?>"
                                                class="btn btn-sm btn-outline-secondary" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Kanban Drag & Drop Form -->
    <form method="POST" id="kanban-update-form" style="display: none;">
        <input type="hidden" name="kanban_update" value="1">
        <input type="hidden" name="task_id" id="kanban-task-id">
        <input type="hidden" name="new_status" id="kanban-new-status">
        <input type="hidden" name="new_order" id="kanban-new-order">
    </form>
    
    <!-- Kanban Drag & Drop Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var kanbanColumns = document.querySelectorAll('.kanban-column');
            
            kanbanColumns.forEach(function(column) {
                var status = column.getAttribute('data-status');
                
                Sortable.create(column, {
                    group: 'kanban',
                    animation: 150,
                    ghostClass: 'sortable-ghost',
                    dragClass: 'sortable-drag',
                    onEnd: function(evt) {
                        var taskId = evt.item.getAttribute('data-task-id');
                        var newStatus = evt.to.getAttribute('data-status');
                        var newOrder = Array.from(evt.to.querySelectorAll('.kanban-task')).indexOf(evt.item);
                        
                        if (taskId && newStatus) {
                            document.getElementById('kanban-task-id').value = taskId;
                            document.getElementById('kanban-new-status').value = newStatus;
                            document.getElementById('kanban-new-order').value = newOrder;
                            document.getElementById('kanban-update-form').submit();
                        }
                    }
                });
            });
        });
    </script>
<?php else: ?>
    <!-- LIST VIEW with Drag & Drop -->
    <form method="POST" id="reorder-form" style="display: none;">
        <input type="hidden" name="task_order" id="task-order-input">
    </form>

    <div class="mb-2 text-muted">
        <i class="bi bi-info-circle"></i> <small>Glissez-déposez les tâches pour réorganiser l'ordre</small>
    </div>

    <div class="list-group" id="sortable-tasks">
        <?php foreach ($taches as $tache): ?>
            <div class="list-group-item" data-task-id="<?php echo $tache['id']; ?>">
                <div class="d-flex w-100 justify-content-between align-items-start">
                    <!-- Drag handle -->
                    <div class="drag-handle me-2" style="cursor: move;">
                        <i class="bi bi-grip-vertical text-muted"></i>
                    </div>

                    <div class="flex-grow-1">
                        <h5 class="mb-1">
                            <?php
                            $status_icons = [
                                'a_faire' => '<i class="bi bi-circle text-secondary"></i>',
                                'en_cours' => '<i class="bi bi-arrow-right-circle text-primary"></i>',
                                'termine' => '<i class="bi bi-check-circle-fill text-success"></i>'
                            ];
                            echo $status_icons[$tache['statut']];
                            ?>
                            <a href="voir.php?id=<?php echo $tache['id']; ?>" class="text-decoration-none">
                                <?php echo htmlspecialchars($tache['titre']); ?>
                            </a>
                        </h5>

                        <?php if ($tache['description']): ?>
                            <p class="mb-2 text-muted">
                                <?php echo htmlspecialchars(substr($tache['description'], 0, 100)); ?>
                                <?php echo strlen($tache['description']) > 100 ? '...' : ''; ?>
                            </p>
                        <?php endif; ?>

                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <?php if ($tache['projet_nom']): ?>
                                <span class="badge" style="background-color: <?php echo $tache['projet_couleur']; ?>">
                                    <i class="bi bi-folder"></i>
                                    <?php echo htmlspecialchars($tache['projet_nom']); ?>
                                </span>
                            <?php endif; ?>

                            <?php
                            $priority_colors = [
                                'basse' => 'secondary',
                                'normale' => 'primary',
                                'haute' => 'danger'
                            ];
                            ?>
                            <span class="badge bg-<?php echo $priority_colors[$tache['priorite']]; ?>">
                                <?php echo ucfirst($tache['priorite']); ?>
                            </span>

                            <?php if ($tache['date_echeance']): ?>
                                <?php
                                $is_overdue = $tache['date_echeance'] < date('Y-m-d') && $tache['statut'] !== 'termine';
                                ?>
                                <small class="text-<?php echo $is_overdue ? 'danger' : 'muted'; ?>">
                                    <i class="bi bi-calendar"></i>
                                    <?php echo date('d/m/Y', strtotime($tache['date_echeance'])); ?>
                                    <?php if ($is_overdue): ?>
                                        <i class="bi bi-exclamation-triangle"></i> En retard
                                    <?php endif; ?>
                                </small>
                            <?php endif; ?>
                            
                            <?php if ($tache['assigned_username']): ?>
                                <span class="badge bg-info">
                                    <i class="bi bi-person"></i> <?php echo htmlspecialchars($tache['assigned_username']); ?>
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary">
                                    <i class="bi bi-person-x"></i> Non assigné
                                </span>
                            <?php endif; ?>

                            <small class="text-muted">
                                <i class="bi bi-clock"></i>
                                Créée le <?php echo date('d/m/Y H:i', strtotime($tache['date_creation'])); ?>
                            </small>
                        </div>
                    </div>

                    <div class="btn-group ms-3" role="group">
                        <?php if ($tache['statut'] !== 'termine'): ?>
                            <a href="terminer.php?id=<?php echo $tache['id']; ?>" class="btn btn-sm btn-success"
                                title="Marquer comme terminé">
                                <i class="bi bi-check-circle"></i>
                            </a>
                        <?php endif; ?>
                        <a href="modifier.php?id=<?php echo $tache['id']; ?>" class="btn btn-sm btn-warning" title="Modifier">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="supprimer.php?id=<?php echo $tache['id']; ?>" class="btn btn-sm btn-danger"
                            onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette tâche ?');" title="Supprimer">
                            <i class="bi bi-trash"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Sortable.js Initialization for List View -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Sortable.js for drag & drop reordering
            var sortableList = document.getElementById('sortable-tasks');
            if (sortableList) {
                var sortable = Sortable.create(sortableList, {
                    handle: '.drag-handle',
                    animation: 150,
                    ghostClass: 'sortable-ghost',
                    onEnd: function () {
                        // Get new order of tasks
                        var taskItems = document.querySelectorAll('#sortable-tasks .list-group-item');
                        var taskOrder = [];
                        taskItems.forEach(function (item, index) {
                            taskOrder.push(item.getAttribute('data-task-id'));
                        });

                        // Submit form with new order
                        document.getElementById('task-order-input').value = JSON.stringify(taskOrder);
                        document.getElementById('reorder-form').submit();
                    }
                });
            }
        });
    </script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>