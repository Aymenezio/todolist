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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $couleur = trim($_POST['couleur'] ?? '#6c757d');

    // Validation
    if (empty($nom)) {
        $errors[] = "Le nom de l'étiquette est requis.";
    }

    // Update tag
    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE etiquettes SET nom = ?, couleur = ? WHERE id = ?");

        if ($stmt->execute([$nom, $couleur, $id])) {
            $_SESSION['message'] = "Étiquette modifiée avec succès !";
            $_SESSION['message_type'] = "success";
            header('Location: liste.php');
            exit;
        } else {
            $errors[] = "Une erreur s'est produite lors de la modification de l'étiquette.";
        }
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-warning">
                <h4 class="mb-0">
                    <i class="bi bi-pencil"></i> Modifier l'étiquette
                </h4>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li>
                                    <?php echo htmlspecialchars($error); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom de l'étiquette *</label>
                        <input type="text" class="form-control" id="nom" name="nom"
                            value="<?php echo htmlspecialchars($_POST['nom'] ?? $etiquette['nom']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="couleur" class="form-label">Couleur</label>
                        <input type="color" class="form-control form-control-color" id="couleur" name="couleur"
                            value="<?php echo htmlspecialchars($_POST['couleur'] ?? $etiquette['couleur']); ?>">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-check-circle"></i> Modifier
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