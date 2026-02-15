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

try {
    $pdo->beginTransaction();

    // Log history - Task deleted
    $stmt_history = $pdo->prepare("INSERT INTO taches_historique (tache_id, action, ancienne_valeur) 
                                    VALUES (?, ?, ?)");
    $stmt_history->execute([$id, 'Tâche supprimée', $tache['titre']]);

    // Delete task - Only if assigned to current user (CASCADE will delete associations and history)
    $stmt = $pdo->prepare("DELETE FROM taches WHERE id = ? AND assigned_to = ?");

    if ($stmt->execute([$id, $_SESSION['user_id']])) {
        $pdo->commit();
        $_SESSION['message'] = "Tâche supprimée avec succès !";
        $_SESSION['message_type'] = "success";
    } else {
        $pdo->rollBack();
        $_SESSION['message'] = "Une erreur s'est produite lors de la suppression de la tâche.";
        $_SESSION['message_type'] = "danger";
    }
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['message'] = "Une erreur s'est produite : " . $e->getMessage();
    $_SESSION['message_type'] = "danger";
}

header('Location: liste.php');
exit;
?>