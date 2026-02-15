<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$id = $_GET['id'] ?? 0;

// Get task with project info - Only if assigned to current user
$stmt = $pdo->prepare("SELECT t.*, p.nom as projet_nom, p.couleur as projet_couleur 
                        FROM taches t 
                        LEFT JOIN projets p ON t.projet_id = p.id 
                        WHERE t.id = ? AND t.assigned_to = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$tache = $stmt->fetch();

if (!$tache) {
    $_SESSION['message'] = "Tâche introuvable ou vous n'avez pas accès à cette tâche.";
    $_SESSION['message_type'] = "danger";
    header('Location: liste.php');
    exit;
}

// Get task tags
$stmt_tags = $pdo->prepare("SELECT e.* FROM etiquettes e 
                             JOIN taches_etiquettes te ON e.id = te.etiquette_id 
                             WHERE te.tache_id = ?");
$stmt_tags->execute([$id]);
$tache_etiquettes = $stmt_tags->fetchAll();

// Get task history
$stmt_history = $pdo->prepare("SELECT * FROM taches_historique WHERE tache_id = ? ORDER BY date_action DESC");
$stmt_history->execute([$id]);
$historique = $stmt_history->fetchAll();

include '../includes/header.php';
?>

<div class="mb-3">
    <a href="liste.php" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Retour à la liste
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header <?php echo $tache['statut'] === 'termine' ? 'bg-success' : 'bg-primary'; ?> text-white">
                <h4 class="mb-0">
                    <?php
                    $status_icons = [
                        'a_faire' => '<i class="bi bi-circle"></i>',
                        'en_cours' => '<i class="bi bi-arrow-right-circle"></i>',
                        'termine' => '<i class="bi bi-check-circle-fill"></i>'
                    ];
                    echo $status_icons[$tache['statut']];
                    ?>
                    <?php echo htmlspecialchars($tache['titre']); ?>
                </h4>
            </div>
            <div class="card-body">
                <?php if ($tache['description']): ?>
                    <h5>Description</h5>
                    <p><?php echo nl2br(htmlspecialchars($tache['description'])); ?></p>
                <?php endif; ?>
                
                <hr>
                
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Statut :</strong> 
                            <?php
                            $statut_labels = [
                                'a_faire' => '<span class="badge bg-secondary">À faire</span>',
                                'en_cours' => '<span class="badge bg-primary">En cours</span>',
                                'termine' => '<span class="badge bg-success">Terminé</span>'
                            ];
                            echo $statut_labels[$tache['statut']];
                            ?>
                        </p>
                        
                        <p><strong>Priorité :</strong> 
                            <?php
                            $priority_colors = [
                                'basse' => 'secondary',
                                'normale' => 'primary',
                                'haute' => 'danger'
                            ];
                            echo '<span class="badge bg-' . $priority_colors[$tache['priorite']] . '">' . 
                                 ucfirst($tache['priorite']) . '</span>';
                            ?>
                        </p>
                    </div>
                    
                    <div class="col-md-6">
                        <?php if ($tache['projet_nom']): ?>
                            <p><strong>Projet :</strong> 
                                <span class="badge" style="background-color: <?php echo $tache['projet_couleur']; ?>">
                                    <?php echo htmlspecialchars($tache['projet_nom']); ?>
                                </span>
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($tache['date_echeance']): ?>
                            <p><strong>Date d'échéance :</strong> 
                                <?php
                                $is_overdue = $tache['date_echeance'] < date('Y-m-d') && $tache['statut'] !== 'termine';
                                ?>
                                <span class="text-<?php echo $is_overdue ? 'danger' : 'muted'; ?>">
                                    <?php echo date('d/m/Y', strtotime($tache['date_echeance'])); ?>
                                    <?php if ($is_overdue): ?>
                                        <i class="bi bi-exclamation-triangle"></i> En retard
                                    <?php endif; ?>
                                </span>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <p><strong>Date de création :</strong> 
                    <?php echo date('d/m/Y H:i', strtotime($tache['date_creation'])); ?>
                </p>
                
                <?php if (!empty($tache_etiquettes)): ?>
                    <p><strong>Étiquettes :</strong><br>
                        <?php foreach ($tache_etiquettes as $etiquette): ?>
                            <span class="badge me-1" style="background-color: <?php echo $etiquette['couleur']; ?>">
                                <?php echo htmlspecialchars($etiquette['nom']); ?>
                            </span>
                        <?php endforeach; ?>
                    </p>
                <?php endif; ?>
                
                <hr>
                
                <div class="d-flex gap-2">
                    <?php if ($tache['statut'] !== 'termine'): ?>
                        <a href="terminer.php?id=<?php echo $tache['id']; ?>" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Marquer comme terminé
                        </a>
                    <?php endif; ?>
                    <a href="modifier.php?id=<?php echo $tache['id']; ?>" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Modifier
                    </a>
                    <a href="supprimer.php?id=<?php echo $tache['id']; ?>" 
                       class="btn btn-danger"
                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette tâche ?');">
                        <i class="bi bi-trash"></i> Supprimer
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- History Sidebar -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history"></i> Historique
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($historique)): ?>
                    <p class="text-muted">Aucun historique.</p>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($historique as $entry): ?>
                            <div class="mb-3 pb-3 border-bottom">
                                <small class="text-muted">
                                    <?php echo date('d/m/Y H:i', strtotime($entry['date_action'])); ?>
                                </small>
                                <p class="mb-0">
                                    <strong><?php echo htmlspecialchars($entry['action']); ?></strong>
                                </p>
                                <?php if ($entry['ancienne_valeur'] || $entry['nouvelle_valeur']): ?>
                                    <small class="text-muted">
                                        <?php if ($entry['ancienne_valeur']): ?>
                                            De: <?php echo htmlspecialchars($entry['ancienne_valeur']); ?><br>
                                        <?php endif; ?>
                                        <?php if ($entry['nouvelle_valeur']): ?>
                                            À: <?php echo htmlspecialchars($entry['nouvelle_valeur']); ?>
                                        <?php endif; ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
