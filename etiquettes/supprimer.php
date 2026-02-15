<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$id = $_GET['id'] ?? 0;

// Get tag
$stmt = $pdo->prepare("SELECT * FROM etiquettes WHERE id = ?");
$stmt->execute([$id]);
$etiquette = $stmt->fetch();

if (!$etiquette) {
    $_SESSION['message'] = "Étiquette introuvable.";
    $_SESSION['message_type'] = "danger";
    header('Location: liste.php');
    exit;
}

// Delete tag (CASCADE will delete associations)
$stmt = $pdo->prepare("DELETE FROM etiquettes WHERE id = ?");

if ($stmt->execute([$id])) {
    $_SESSION['message'] = "Étiquette supprimée avec succès !";
    $_SESSION['message_type'] = "success";
} else {
    $_SESSION['message'] = "Une erreur s'est produite lors de la suppression de l'étiquette.";
    $_SESSION['message_type'] = "danger";
}

header('Location: liste.php');
exit;
?>