<?php
require_once(__DIR__ . '/../../controller/ReportController.php');
require_once(__DIR__ . '/../../controller/PostController.php');
require_once(__DIR__ . '/../../controller/CommentController.php');

$reportController = new ReportController();
$postController = new PostController();
$commentController = new CommentController();

// Traiter les actions
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'restore_post' && isset($_GET['post_id'])) {
        $id = (int)$_GET['post_id'];
        $success = $reportController->restorePost($id);
        $message = $success ? 
            ['type' => 'success', 'text' => 'Le post a été restauré avec succès.'] : 
            ['type' => 'error', 'text' => 'Erreur lors de la restauration du post.'];
    }
    
    if ($_GET['action'] === 'restore_comment' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $success = $reportController->restoreComment($id);
        $message = $success ? 
            ['type' => 'success', 'text' => 'Le commentaire a été restauré avec succès.'] : 
            ['type' => 'error', 'text' => 'Erreur lors de la restauration du commentaire.'];
    }
}

// Récupérer les éléments masqués
$hiddenPosts = $reportController->getHiddenPosts();
$hiddenComments = $reportController->getHiddenComments();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title>Signalements - Dashboard FESTIVO FORUM</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    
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
    <link href="assets/css/styledash.css" rel="stylesheet">
    
    <style>
        .signalement-card {
            border-left: 4px solid #dc3545;
            transition: all 0.3s ease;
        }
        
        .signalement-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .restored-card {
            border-left: 4px solid #28a745;
            opacity: 0.8;
        }
        
        .badge-danger {
            background: linear-gradient(45deg, #dc3545, #c82333);
        }
        
        .btn-restore {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            border: none;
        }
        
        .btn-restore:hover {
            background: linear-gradient(45deg, #20c997, #28a745);
            color: white;
        }
        
        .reason-badge {
            font-size: 0.8rem;
            padding: 3px 8px;
            border-radius: 12px;
            margin-right: 5px;
        }
        
        .reason-spam { background: #ffc107; color: #000; }
        .reason-inappropriate { background: #fd7e14; color: #000; }
        .reason-offensive { background: #dc3545; color: white; }
        .reason-other { background: #6c757d; color: white; }
    </style>
</head>

<body>
    <div class="container-fluid position-relative d-flex p-0">
        <!-- Sidebar Start -->
        <div class="sidebar pe-4 pb-3">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="dashboard.php" class="navbar-brand mx-4 mb-3">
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
                    <a href="dashboard.php" class="nav-item nav-link">
                        <i class="fa fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="dashboard_reports.php" class="nav-item nav-link active">
                        <i class="fa fa-flag me-2"></i>Signalements
                    </a>
                    <a href="dashboard_comments.php" class="nav-item nav-link">
                        <i class="fa fa-comments me-2"></i>Commentaires
                    </a>
                    <a href="../FrontOffice/index.php" class="nav-item nav-link">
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
                <a href="dashboard.php" class="navbar-brand d-flex d-lg-none me-4">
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
                            <span class="badge bg-danger rounded-pill notification-badge">
                                <?= count($hiddenPosts) + count($hiddenComments) ?>
                            </span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="dashboard_reports.php" class="dropdown-item">
                                <div class="d-flex align-items-center">
                                    <i class="fa fa-flag text-danger me-2"></i>
                                    <div class="ms-2">
                                        <h6 class="fw-normal mb-0"><?= count($hiddenPosts) ?> posts masqués</h6>
                                        <h6 class="fw-normal mb-0"><?= count($hiddenComments) ?> commentaires masqués</h6>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </nav>
            <!-- Navbar End -->

            <!-- Message d'alerte -->
            <?php if (isset($message)): ?>
            <div class="container-fluid pt-4 px-4">
                <div class="alert alert-<?= $message['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
                    <i class="fa fa-<?= $message['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
                    <?= $message['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
            <?php endif; ?>

            <!-- Statistics Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="row g-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                            <i class="fa fa-flag fa-3x text-danger"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Posts Masqués</p>
                                <h4 class="mb-0 text-white"><?= count($hiddenPosts) ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                            <i class="fa fa-comment-slash fa-3x text-warning"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Commentaires Masqués</p>
                                <h4 class="mb-0 text-white"><?= count($hiddenComments) ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                            <i class="fa fa-exclamation-triangle fa-3x text-info"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Total Signalements</p>
                                <h4 class="mb-0 text-white"><?= count($hiddenPosts) + count($hiddenComments) ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                            <i class="fa fa-history fa-3x text-success"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">À Restaurer</p>
                                <h4 class="mb-0 text-white"><?= count($hiddenPosts) + count($hiddenComments) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Statistics End -->

            <!-- Posts Masqués Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <h5 class="mb-0 text-white">
                            <i class="fa fa-file-alt text-danger me-2"></i>Posts Masqués
                            <span class="badge badge-danger ms-2"><?= count($hiddenPosts) ?></span>
                        </h5>
                    </div>
                    
                    <?php if (!empty($hiddenPosts)): ?>
                        <div class="row">
                            <?php foreach ($hiddenPosts as $post): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card signalement-card bg-dark text-white">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <h6 class="card-title text-truncate mb-0">
                                                    <i class="fa fa-file-text text-primary me-2"></i>
                                                    <?= htmlspecialchars($post['title']) ?>
                                                </h6>
                                                <span class="badge badge-danger">
                                                    <?= $post['report_count'] ?> signalement(s)
                                                </span>
                                            </div>
                                            
                                            <p class="card-text text-light small mb-2">
                                                <?= strlen($post['content']) > 150 ? 
                                                    htmlspecialchars(substr($post['content'], 0, 150)) . '...' : 
                                                    htmlspecialchars($post['content']) ?>
                                            </p>
                                            
                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <div>
                                                    <small class="text-muted">
                                                        <i class="fa fa-calendar me-1"></i>
                                                        <?= htmlspecialchars($post['created_at']) ?>
                                                    </small>
                                                    <?php if ($post['last_reason']): ?>
                                                        <span class="reason-badge reason-<?= $post['last_reason'] ?> ms-2">
                                                            <?= $post['last_reason'] ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div>
                                                    <a href="?action=restore_post&post_id=<?= $post['post_id'] ?>" 
                                                       class="btn btn-restore btn-sm"
                                                       onclick="return confirm('Restaurer ce post ? Il sera visible à nouveau.')">
                                                        <i class="fa fa-undo me-1"></i>Restaurer
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa fa-check-circle fa-5x text-success mb-4"></i>
                            <h4 class="text-white mb-3">Aucun post masqué</h4>
                            <p class="text-light mb-4">Tous les posts sont actuellement visibles.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Posts Masqués End -->

            <!-- Commentaires Masqués Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <h5 class="mb-0 text-white">
                            <i class="fa fa-comments text-warning me-2"></i>Commentaires Masqués
                            <span class="badge badge-warning ms-2"><?= count($hiddenComments) ?></span>
                        </h5>
                    </div>
                    
                    <?php if (!empty($hiddenComments)): ?>
                        <div class="row">
                            <?php foreach ($hiddenComments as $comment): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card signalement-card bg-dark text-white">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <h6 class="card-title mb-1">
                                                        <i class="fa fa-user text-info me-2"></i>
                                                        <?= htmlspecialchars($comment['author']) ?>
                                                    </h6>
                                                    <small class="text-muted">
                                                        Post: <?= htmlspecialchars($comment['post_title'] ?? 'N/A') ?>
                                                    </small>
                                                </div>
                                                <span class="badge badge-danger">
                                                    <?= $comment['report_count'] ?> signalement(s)
                                                </span>
                                            </div>
                                            
                                            <p class="card-text text-light small mb-2">
                                                <?= strlen($comment['content']) > 150 ? 
                                                    htmlspecialchars(substr($comment['content'], 0, 150)) . '...' : 
                                                    htmlspecialchars($comment['content']) ?>
                                            </p>
                                            
                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <div>
                                                    <small class="text-muted">
                                                        <i class="fa fa-calendar me-1"></i>
                                                        <?= htmlspecialchars($comment['created_at']) ?>
                                                    </small>
                                                    <?php if ($comment['last_reason']): ?>
                                                        <span class="reason-badge reason-<?= $comment['last_reason'] ?> ms-2">
                                                            <?= $comment['last_reason'] ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div>
                                                    <a href="?action=restore_comment&id=<?= $comment['comment_id'] ?>" 
                                                       class="btn btn-restore btn-sm"
                                                       onclick="return confirm('Restaurer ce commentaire ? Il sera visible à nouveau.')">
                                                        <i class="fa fa-undo me-1"></i>Restaurer
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa fa-check-circle fa-5x text-success mb-4"></i>
                            <h4 class="text-white mb-3">Aucun commentaire masqué</h4>
                            <p class="text-light mb-4">Tous les commentaires sont actuellement visibles.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Commentaires Masqués End -->
        </div>
        <!-- Content End -->
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Template Javascript -->
    <script src="assets/js/scriptdash.js"></script>
    
    <script>
    // Initialisation
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Highlight reason badges
        const reasonBadges = document.querySelectorAll('[class*="reason-"]');
        reasonBadges.forEach(badge => {
            const reason = badge.className.match(/reason-(\w+)/)[1];
            const reasonText = {
                'spam': 'Spam',
                'inappropriate': 'Inapproprié',
                'offensive': 'Offensant',
                'other': 'Autre'
            };
            if (reasonText[reason]) {
                badge.textContent = reasonText[reason];
            }
        });
    });
    </script>
</body>
</html>