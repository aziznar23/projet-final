<?php
// View/FrontOffice/comment/updateComment.php
include(__DIR__ . '/../../../controller/CommentController.php');

$commentController = new CommentController();

$comment_id = $_GET['comment_id'] ?? 0;

if(!$comment_id) {
    echo "Comment ID is required.";
    exit();
}

$commentObj = $commentController->getCommentById($comment_id);

if (!$commentObj) {
    echo "Comment not found.";
    exit();
}

// Déterminer si c'est une réponse (a un parent_comment_id)
$isReply = !empty($commentObj->getParentCommentId());
$parentComment = null;
if ($isReply) {
    $parentComment = $commentController->getCommentById($commentObj->getParentCommentId());
}

if($_POST) {
    $content = $_POST['content'];
    $created_at = date('Y-m-d H:i:s');

    $commentObj->setContent($content);
    $commentObj->setCreatedAt($created_at);

    if ($commentController->updateComment($comment_id, $content)) {
        $from = $_GET['from'] ?? '';
        if ($from === 'dashboard') {
            if ($isReply) {
                header("Location: ../../BackOffice/dashboard_replies.php?comment_id=" . $commentObj->getParentCommentId());
            } else {
                header("Location: ../../BackOffice/dashboard_comments.php");
            }
        } else {
            header("Location: ../index.php#post-" . $commentObj->getPostId());
        }
        exit();
    } else {
        echo "Erreur lors de la mise à jour du commentaire.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title><?= $isReply ? 'Modifier Réponse' : 'Modifier Commentaire' ?> - FESTIVO FORUM</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="../assets/img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Roboto:wght@500;700&display=swap" rel="stylesheet"> 
    
    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="../../BackOffice/assets/css/styledash.css" rel="stylesheet">

    <style>
        .form-container {
            max-width: 700px;
            margin: 0 auto;
        }
        .form-card {
            border: none;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .form-label {
            font-weight: 600;
            color: #fff;
            margin-bottom: 0.5rem;
        }
        .form-control {
            border: 1px solid #444;
            background-color: #2a3038;
            color: #fff;
            font-size: 0.95rem;
        }
        .form-control:focus {
            border-color: #0d6efd;
            background-color: #2a3038;
            color: #fff;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }
        textarea.form-control {
            resize: vertical;
            min-height: 120px;
            font-family: 'Open Sans', sans-serif;
        }
        .btn-action {
            min-width: 140px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
        }
        .info-card {
            background: linear-gradient(135deg, #2a3038 0%, #1f2429 100%);
            border-left: 4px solid #0d6efd;
        }
        .action-card {
            background: linear-gradient(135deg, #2a3038 0%, #1f2429 100%);
            border-left: 4px solid #ffc107;
        }
        .reply-card {
            background: linear-gradient(135deg, #2a3038 0%, #1f2429 100%);
            border-left: 4px solid #20c997;
        }
        .character-count {
            font-size: 0.8rem;
            text-align: right;
            margin-top: 0.25rem;
        }
        .comment-preview {
            background-color: #1f2429;
            border: 1px solid #444;
            border-radius: 0.375rem;
            padding: 1rem;
            margin-top: 0.5rem;
        }
        .parent-comment {
            background-color: #1a1e23;
            border: 1px solid #444;
            border-radius: 0.375rem;
            padding: 1rem;
            margin-bottom: 1rem;
        }
    </style>
</head>

<body>
    <div class="container-fluid position-relative d-flex p-0">
        <!-- Spinner Start -->
        <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
        <!-- Spinner End -->

        <!-- Sidebar Start -->
        <div class="sidebar pe-4 pb-3">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="../../BackOffice/dashboard.php" class="navbar-brand mx-4 mb-3">
                    <h3 class="text-primary"><i class="fa fa-chart-line me-2"></i>FESTIVO DASH</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-4">
                    <div class="position-relative">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                            <i class="fa fa-user text-white"></i>
                        </div>
                        <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1"></div>
                    </div>
                    <div class="ms-3">
                        <h6 class="mb-0">Admin</h6>
                        <span class="text-light">Administrateur</span>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <a href="../../BackOffice/dashboard.php" class="nav-item nav-link">
                        <i class="fa fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="../../BackOffice/dashboard_comments.php" class="nav-item nav-link active">
                        <i class="fa fa-comments me-2"></i>Commentaires
                    </a>
                    <a href="../index.php" class="nav-item nav-link">
                        <i class="fa fa-globe me-2"></i>Front Office
                    </a>
                </div>
            </nav>
        </div>
        <!-- Sidebar End -->

        <!-- Content Start -->
        <div class="content">
            <!-- Navbar Start -->
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="../../BackOffice/dashboard.php" class="navbar-brand d-flex d-lg-none me-4">
                    <h2 class="text-primary mb-0"><i class="fa fa-chart-line"></i></h2>
                </a>
                <a href="#" class="sidebar-toggler flex-shrink-0">
                    <i class="fa fa-bars"></i>
                </a>
                <div class="navbar-nav align-items-center ms-auto">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fa fa-bell me-lg-2"></i>
                            <span class="d-none d-lg-inline-flex">Notifications</span>
                            <span class="badge bg-danger rounded-pill notification-badge">2</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="#" class="dropdown-item">
                                <div class="d-flex align-items-center">
                                    <i class="fa fa-comment text-primary me-2"></i>
                                    <div class="ms-2">
                                        <h6 class="fw-normal mb-0"><?= $isReply ? 'Réponse modifiée' : 'Commentaire modifié' ?></h6>
                                        <small>Il y a 5 minutes</small>
                                    </div>
                                </div>
                            </a>
                            <hr class="dropdown-divider">
                            <a href="#" class="dropdown-item text-center text-primary">
                                Voir toutes les notifications
                            </a>
                        </div>
                    </div>
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-lg-2" style="width: 40px; height: 40px;">
                                <i class="fa fa-user text-white"></i>
                            </div>
                            <span class="d-none d-lg-inline-flex">Administrateur</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="#" class="dropdown-item">
                                <i class="fa fa-user me-2"></i>Mon Profil
                            </a>
                            <a href="#" class="dropdown-item">
                                <i class="fa fa-cog me-2"></i>Paramètres
                            </a>
                            <hr class="dropdown-divider">
                            <a href="#" class="dropdown-item">
                                <i class="fa fa-sign-out-alt me-2"></i>Déconnexion
                            </a>
                        </div>
                    </div>
                </div>
            </nav>
            <!-- Navbar End -->

            <!-- Form Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="form-container">
                    <div class="bg-secondary rounded p-4 form-card">
                        <!-- Header -->
                        <div class="text-center mb-4">
                            <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                <i class="fa fa-edit fa-lg text-white"></i>
                            </div>
                            <h4 class="text-white mb-2">
                                <?= $isReply ? 'Modifier la Réponse' : 'Modifier le Commentaire' ?>
                            </h4>
                            <p class="text-light mb-0">
                                <span class="badge bg-dark">ID: #<?= htmlspecialchars($commentObj->getCommentId()) ?></span>
                                <?php if ($isReply): ?>
                                    <span class="badge bg-success ms-2">Réponse</span>
                                <?php else: ?>
                                    <span class="badge bg-info ms-2">Commentaire Principal</span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <!-- Parent Comment (for replies) -->
                        <?php if ($isReply && $parentComment): ?>
                        <div class="parent-comment mb-4">
                            <h6 class="text-success mb-3">
                                <i class="fa fa-comment me-2"></i>Commentaire Parent
                            </h6>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <small class="text-light fw-bold"><?= htmlspecialchars($parentComment->getAuthor()) ?></small>
                                    <small class="text-muted ms-2">#<?= htmlspecialchars($parentComment->getCommentId()) ?></small>
                                </div>
                                <small class="text-muted"><?= htmlspecialchars($parentComment->getCreatedAt()) ?></small>
                            </div>
                            <div class="text-light">
                                <?= htmlspecialchars($parentComment->getContent()) ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <!-- Content Field -->
                            <div class="mb-4">
                                <label for="content" class="form-label">
                                    <i class="fa fa-comment-dots me-2 text-primary"></i>
                                    <?= $isReply ? 'Contenu de la réponse' : 'Contenu du commentaire' ?>
                                </label>
                                <textarea 
                                    name="content" 
                                    id="content" 
                                    class="form-control" 
                                    rows="5" 
                                    required 
                                    placeholder="<?= $isReply ? 'Saisissez le nouveau contenu de la réponse...' : 'Saisissez le nouveau contenu du commentaire...' ?>"
                                    oninput="updateCharacterCount()"
                                ><?= htmlspecialchars($commentObj->getContent()) ?></textarea>
                                <div class="character-count text-light">
                                    <span id="charCount">0</span> caractères
                                </div>
                                
                                <!-- Preview -->
                                <div class="comment-preview mt-3" id="preview" style="display: none;">
                                    <small class="text-primary fw-bold mb-2">Aperçu:</small>
                                    <div class="text-light" id="previewContent"></div>
                                </div>
                            </div>

                            <!-- Info Cards -->
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="rounded p-3 info-card h-100">
                                        <h6 class="text-primary mb-3">
                                            <i class="fa fa-info-circle me-2"></i>Informations
                                        </h6>
                                        <div class="d-flex flex-column gap-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-light">Auteur:</small>
                                                <span class="badge bg-secondary"><?= htmlspecialchars($commentObj->getAuthor()) ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-light">Post ID:</small>
                                                <span class="badge bg-info">#<?= htmlspecialchars($commentObj->getCommentId()) ?></span>
                                            </div>
                                            <?php if ($isReply): ?>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-light">Parent ID:</small>
                                                <span class="badge bg-success">#<?= htmlspecialchars($commentObj->getParentCommentId()) ?></span>
                                            </div>
                                            <?php endif; ?>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-light">Date création:</small>
                                                <span class="badge bg-dark"><?= htmlspecialchars($commentObj->getCreatedAt()) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="rounded p-3 action-card h-100">
                                        <h6 class="text-warning mb-3">
                                            <i class="fa fa-exclamation-triangle me-2"></i>Attention
                                        </h6>
                                        <div class="d-flex flex-column gap-2">
                                            <small class="text-light">
                                                <i class="fa fa-save me-1 text-success"></i>
                                                Modification immédiate
                                            </small>
                                            <small class="text-light">
                                                <i class="fa fa-undo me-1 text-danger"></i>
                                                Action irréversible
                                            </small>
                                            <small class="text-light">
                                                <i class="fa fa-eye me-1 text-info"></i>
                                                Visible par tous
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex justify-content-center gap-3 pt-3">
                                <button type="submit" class="btn btn-primary btn-action">
                                    <i class="fa fa-check me-2"></i>Enregistrer
                                </button>
                                <?php 
                                $backUrl = '';
                                if (isset($_GET['from']) && $_GET['from'] === 'dashboard') {
                                    if ($isReply) {
                                        $backUrl = '../../BackOffice/dashboard_replies.php?comment_id=' . $commentObj->getParentCommentId();
                                    } else {
                                        $backUrl = '../../BackOffice/dashboard_comments.php';
                                    }
                                } else {
                                    $backUrl = '../index.php#post-' . $commentObj->getPostId();
                                }
                                ?>
                                <a href="<?= $backUrl ?>" class="btn btn-secondary btn-action">
                                    <i class="fa fa-times me-2"></i>Annuler
                                </a>
                                <button type="button" class="btn btn-outline-info btn-action" onclick="togglePreview()">
                                    <i class="fa fa-eye me-2"></i>Aperçu
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- Form End -->
        </div>
        <!-- Content End -->
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Template Javascript -->
    <script src="../../BackOffice/assets/js/scriptdash.js"></script>

    <script>
    // Initialisation
    document.addEventListener('DOMContentLoaded', function() {
        // Spinner
        setTimeout(function() {
            const spinner = document.getElementById('spinner');
            if (spinner) {
                spinner.classList.remove('show');
            }
        }, 100);

        // Focus sur le textarea
        const textarea = document.getElementById('content');
        if (textarea) {
            textarea.focus();
            updateCharacterCount(); // Initialiser le compteur
        }

        // Tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });

    // Compteur de caractères
    function updateCharacterCount() {
        const content = document.getElementById('content');
        const charCount = document.getElementById('charCount');
        const count = content.value.length;
        charCount.textContent = count;
        
        // Mettre à jour l'aperçu en temps réel
        const previewContent = document.getElementById('previewContent');
        if (previewContent) {
            previewContent.textContent = content.value || 'Aucun contenu à prévisualiser...';
        }
    }

    // Basculer l'aperçu
    function togglePreview() {
        const preview = document.getElementById('preview');
        const isVisible = preview.style.display !== 'none';
        preview.style.display = isVisible ? 'none' : 'block';
        
        // Mettre à jour le contenu de l'aperçu
        const content = document.getElementById('content').value;
        document.getElementById('previewContent').textContent = content || 'Aucun contenu à prévisualiser...';
    }

    // Validation du formulaire
    document.querySelector('form').addEventListener('submit', function(e) {
        const content = document.getElementById('content').value.trim();
        if (content.length < 2) {
            e.preventDefault();
            alert('Le contenu doit contenir au moins 2 caractères.');
            document.getElementById('content').focus();
        } else if (content.length > 1000) {
            e.preventDefault();
            alert('Le contenu ne peut pas dépasser 1000 caractères.');
            document.getElementById('content').focus();
        }
    });
    </script>
</body>
</html>