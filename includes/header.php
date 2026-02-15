<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Calculate base path for relative URLs
// This header file is always in includes/, so the app root is one level up
$app_root_fs = dirname(__DIR__); // Filesystem path to app root
$script_fs = $_SERVER['SCRIPT_FILENAME']; // Filesystem path to current script

// Get the web-accessible path by finding the common base
// Convert to forward slashes for consistency
$app_root_fs = str_replace('\\', '/', $app_root_fs);
$script_fs = str_replace('\\', '/', $script_fs);
$doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);

// Calculate relative path from document root to app root
if (strpos($app_root_fs, $doc_root) === 0) {
    // App is under document root
    $base_path = substr($app_root_fs, strlen($doc_root));
    $base_path = str_replace('\\', '/', $base_path);
    if (empty($base_path) || $base_path === '/') {
        $base_path = '';
    } else {
        $base_path = '/' . trim($base_path, '/');
    }
} else {
    // Fallback: use SCRIPT_NAME and go up to find root
    $script_dir = dirname($_SERVER['SCRIPT_NAME']);
    // If script is in a subdirectory (like auth/), go up one level
    if ($script_dir !== '/' && $script_dir !== '.') {
        $base_path = dirname($script_dir);
        if ($base_path === '/' || $base_path === '.') {
            $base_path = '';
        }
    } else {
        $base_path = '';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionnaire de Tâches</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="<?php echo $base_path; ?>/index.php" style="font-size: 1.3rem;">
                <i class="bi bi-list-check me-2" style="font-size: 1.5rem;"></i> Todo List
            </a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded mx-1" href="<?php echo $base_path; ?>/index.php" style="transition: all 0.3s ease;">
                                <i class="bi bi-house me-1"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded mx-1" href="<?php echo $base_path; ?>/projets/liste.php" style="transition: all 0.3s ease;">
                                <i class="bi bi-folder me-1"></i> Projets
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded mx-1" href="<?php echo $base_path; ?>/taches/liste.php" style="transition: all 0.3s ease;">
                                <i class="bi bi-check2-square me-1"></i> Tâches
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded mx-1" href="<?php echo $base_path; ?>/etiquettes/liste.php" style="transition: all 0.3s ease;">
                                <i class="bi bi-tags me-1"></i> Étiquettes
                            </a>
                        </li>
                    </ul>
                    <ul class="navbar-nav d-flex align-items-center">
                        <li class="nav-item me-3">
                            <div class="d-flex align-items-center px-3 py-2 rounded" style="background-color: rgba(255,255,255,0.15); backdrop-filter: blur(10px);">
                                <i class="bi bi-person-circle me-2" style="font-size: 1.2rem;"></i>
                                <span class="navbar-text mb-0 fw-medium"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            </div>
                        </li>
                        <li class="nav-item me-2">
                            <button class="btn btn-link text-white p-2 rounded-circle" onclick="toggleDarkMode()" title="Basculer mode sombre" style="transition: all 0.3s ease; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                                <i class="bi bi-moon-stars" style="font-size: 1.1rem;"></i>
                            </button>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded" href="<?php echo $base_path; ?>/auth/logout.php" style="transition: all 0.3s ease; background-color: rgba(255,255,255,0.15); backdrop-filter: blur(10px);">
                                <i class="bi bi-box-arrow-right me-1"></i> Déconnexion
                            </a>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </nav>
    <style>
        .navbar-nav .nav-link:hover {
            background-color: rgba(255,255,255,0.2) !important;
            transform: translateY(-2px);
        }
        .navbar-nav .btn-link:hover {
            background-color: rgba(255,255,255,0.2) !important;
            transform: scale(1.1);
        }
        .navbar-brand:hover {
            opacity: 0.9;
            transform: scale(1.05);
            transition: all 0.3s ease;
        }
    </style>
    <div class="container mt-4">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type'] ?? 'info'; ?> alert-dismissible fade show"
                role="alert">
                <?php
                echo htmlspecialchars($_SESSION['message']);
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>