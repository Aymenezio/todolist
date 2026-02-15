<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$id = $_GET['id'] ?? 0;

// Get project
$stmt = $pdo->prepare("SELECT * FROM projets WHERE id = ?");
$stmt->execute([$id]);
$projet = $stmt->fetch();

if (!$projet) {
    $_SESSION['message'] = "Projet introuvable.";
    $_SESSION['message_type'] = "danger";
    header('Location: liste.php');
    exit;
}

// Delete project (CASCADE will delete related tasks)
$stmt = $pdo->prepare("DELETE FROM projets WHERE id = ?");

if ($stmt->execute([$id])) {
    $_SESSION['message'] = "Projet supprimé avec succès !";
    $_SESSION['message_type'] = "success";
} else {
    $_SESSION['message'] = "Une erreur s'est produite lors de la suppression du projet.";
    $_SESSION['message_type'] = "danger";
}

header('Location: liste.php');
exit;
?>