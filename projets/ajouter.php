<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $couleur = trim($_POST['couleur'] ?? '#007bff');

    // Validation
    if (empty($nom)) {
        $errors[] = "Le nom du projet est requis.";
    }

    // Insert project
    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO projets (nom, couleur) VALUES (?, ?)");

        if ($stmt->execute([$nom, $couleur])) {
            $_SESSION['message'] = "Projet créé avec succès !";
            $_SESSION['message_type'] = "success";
            header('Location: liste.php');
            exit;
        } else {
            $errors[] = "Une erreur s'est produite lors de la création du projet.";
        }
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">
                    <i class="bi bi-folder-plus"></i> Nouveau projet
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
                        <label for="nom" class="form-label">Nom du projet *</label>
                        <input type="text" class="form-control" id="nom" name="nom"
                            value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="couleur" class="form-label">Couleur</label>
                        <input type="color" class="form-control form-control-color" id="couleur" name="couleur"
                            value="<?php echo htmlspecialchars($_POST['couleur'] ?? '#007bff'); ?>">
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