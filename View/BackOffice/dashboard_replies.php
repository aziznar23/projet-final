<?php
include '../../controller/CommentController.php';
$commentController = new CommentController();

// Traiter les actions de bannissement
if (isset($_GET['action']) && $_GET['action'] === 'toggle_ban_comment' && isset($_GET['id']) && isset($_GET['status'])) {
    $parent_id = $_GET['parent_id'] ?? 0;
    $comment_id = (int)$_GET['id'];
    $status = (int)$_GET['status']; // 1 for ban, 0 for unban
    $success = $commentController->toggleCommentHiddenStatus($comment_id, $status);
    
    // Redirection
    header('Location: dashboard_replies.php?comment_id=' . $parent_id);
    exit();
}

$comment_id = $_GET['comment_id'] ?? 0;
if (!$comment_id) {
    echo "Comment ID is required.";
    exit();
}

// Récupérer le commentaire parent
$parentComment = $commentController->getCommentById($comment_id);
if (!$parentComment) {
    echo "Commentaire non trouvé.";
    exit();
}

// Récupérer les réponses (y compris les masquées pour l'admin)
$replies = $commentController->getRepliesAdmin($comment_id);
$replyCount = count($replies);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title>Dashboard Réponses - FESTIVO FORUM</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="assets/img/favicon.ico" rel="icon">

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
</head>

<body>
    <div class="container-fluid position-relative d-flex p-0">
        <!-- Spinner Start -->
        <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center" style="display: none !important;">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
        <!-- Spinner End -->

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
                    <a href="dashboard_comments.php" class="nav-item nav-link">
                        <i class="fa fa-comments me-2"></i>Commentaires
                    </a>
                    <a href="dashboard_replies.php?comment_id=<?= $comment_id ?>" class="nav-item nav-link active">
                        <i class="fa fa-reply me-2"></i>Réponses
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
                            <span class="badge bg-danger rounded-pill notification-badge">2</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="#" class="dropdown-item">
                                <div class="d-flex align-items-center">
                                    <i class="fa fa-reply text-primary me-2"></i>
                                    <div class="ms-2">
                                        <h6 class="fw-normal mb-0">Nouvelle réponse</h6>
                                        <small>Il y a 10 minutes</small>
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

            <!-- Statistics Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="row g-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift">
                            <i class="fa fa-reply fa-3x text-primary"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Total Réponses</p>
                                <h4 class="mb-0 text-white"><?= $replyCount ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift">
                            <i class="fa fa-comment fa-3x text-success"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Commentaire Parent</p>
                                <h4 class="mb-0 text-white">#<?= $comment_id ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift">
                            <i class="fa fa-user fa-3x text-info"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Auteurs Uniques</p>
                                <h4 class="mb-0 text-white">
                                    <?php
                                    $authors = [];
                                    foreach ($replies as $reply) {
                                        $authors[$reply->getAuthor()] = true;
                                    }
                                    echo count($authors);
                                    ?>
                                </h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift">
                            <i class="fa fa-clock fa-3x text-warning"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Dernière réponse</p>
                                <h4 class="mb-0 text-white">
                                    <?php
                                    if ($replyCount > 0) {
                                        $latestReply = end($replies);
                                        $latestTime = strtotime($latestReply->getCreatedAt());
                                        $timeDiff = time() - $latestTime;
                                        $hours = floor($timeDiff / 3600);
                                        echo $hours . 'h';
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Statistics End -->

            <!-- Comment Parent Section -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded p-4 mb-4">
                    <h5 class="text-white mb-3">
                        <i class="fa fa-comment text-primary me-2"></i>Commentaire Parent
                    </h5>
                    <div class="card bg-dark border-0">
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong class="text-primary">ID:</strong> 
                                    <span class="text-light badge bg-secondary">#<?= $parentComment->getCommentId() ?></span>
                                </div>
                                <div class="col-md-6">
                                    <strong class="text-primary">Auteur:</strong> 
                                    <span class="text-light"><?= htmlspecialchars($parentComment->getAuthor()) ?></span>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong class="text-primary">Post ID:</strong> 
                                    <span class="text-light badge bg-info">#<?= $parentComment->getPostId() ?></span>
                                </div>
                                <div class="col-md-6">
                                    <strong class="text-primary">Date:</strong> 
                                    <span class="text-light"><?= $parentComment->getCreatedAt() ?></span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <strong class="text-primary">Contenu:</strong> 
                                <div class="mt-2 p-3 bg-secondary rounded text-light">
                                    <?= htmlspecialchars($parentComment->getContent()) ?>
                                </div>
                            </div>
                            <div class="text-center">
                                <a href="dashboard_comments.php?post_id=<?= $parentComment->getPostId() ?>" class="btn btn-info me-2">
                                    <i class="fa fa-list me-2"></i>Voir tous les commentaires du post
                                </a>
                                <a href="dashboard_comments.php" class="btn btn-outline-light">
                                    <i class="fa fa-arrow-left me-2"></i>Retour aux commentaires
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Replies Table Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div>
                            <h5 class="mb-1 text-white">
                                <i class="fa fa-reply me-2 text-primary"></i>Gestion des Réponses
                            </h5>
                            <p class="mb-0 text-light">Total: <?= $replyCount ?> réponse(s) pour le commentaire #<?= $comment_id ?></p>
                        </div>
                        <!--<a href="../FrontOffice/comment/replyComment.php?comment_id=<?= $comment_id ?>&post_id=<?= $parentComment->getPostId() ?>&from=dashboard" class="btn btn-primary btn-lg">
                            <i class="fa fa-plus me-2"></i>Ajouter une réponse
                        </a>-->
                    </div>
                    
                    <!-- Filtres et Recherche -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <input type="text" class="form-control bg-dark border-0 text-light" placeholder="Rechercher..." id="tableSearch">
                                <button class="btn btn-primary" type="button">
                                    <i class="fa fa-search"></i>
                                </button>
                            </div> 
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="btn-group">
                                <button class="btn btn-outline-light active">Tous</button>
                                <button class="btn btn-outline-light">Récents</button>
                                <button class="btn btn-outline-light">Anciens</button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <?php if ($replyCount > 0): ?>
                            <table class="table table-hover align-middle mb-0" id="repliesTable">
                                <thead class="bg-dark">
                                    <tr>
                                        <th class="text-primary">ID</th>
                                        <th class="text-primary">Auteur</th>
                                        <th class="text-primary">Contenu</th>
                                        <th class="text-primary">Parent ID</th>
                                        <th class="text-primary">Post ID</th>
                                        <th class="text-primary">Date</th>
                                        <th class="text-primary text-center">Statut</th>
                                        <th class="text-primary text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($replies as $reply): ?>
                                        <tr class="reply-row">
                                            <td class="text-light fw-bold">#<?= htmlspecialchars($reply->getCommentId()) ?></td>
                                            <td class="text-light">
                                                <div class="d-flex align-items-center">
                                                    <i class="fa fa-user text-primary me-2"></i>
                                                    <?= htmlspecialchars($reply->getAuthor()) ?>
                                                </div>
                                            </td>
                                            <td class="text-light">
                                                <?= strlen($reply->getContent()) > 80 ? 
                                                    htmlspecialchars(substr($reply->getContent(), 0, 80)) . '...' : 
                                                    htmlspecialchars($reply->getContent()) ?>
                                            </td>
                                            <td class="text-light">
                                                <span class="badge bg-secondary">#<?= htmlspecialchars($reply->getParentCommentId()) ?></span>
                                            </td>
                                            <td class="text-light">
                                                <span class="badge bg-info">#<?= htmlspecialchars($reply->getCommentId()) ?></span>
                                            </td>
                                            <td class="text-light">
                                                <small><?= htmlspecialchars($reply->getCreatedAt()) ?></small>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($reply->getIsHidden()): ?>
                                                    <span class="badge bg-danger"><i class="fa fa-eye-slash me-1"></i>Masqué</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success"><i class="fa fa-eye me-1"></i>Visible</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group" role="group">
                                                    <!-- Bouton Voir les détails -->
                                                    <!-- Bouton Voir les détails -->
                                                    <button class="btn btn-sm btn-outline-info me-1 view-reply-btn" 
                                                            data-id="<?= htmlspecialchars($reply->getCommentId()) ?>"
                                                            data-author="<?= htmlspecialchars($reply->getAuthor()) ?>"
                                                            data-content="<?= htmlspecialchars($reply->getContent()) ?>"
                                                            data-date="<?= htmlspecialchars($reply->getCreatedAt()) ?>"
                                                            data-parent-id="<?= htmlspecialchars($reply->getParentCommentId()) ?>"
                                                            title="Voir les détails"
                                                            data-bs-toggle="tooltip">
                                                        <i class="fa fa-eye"></i>
                                                    </button>
                                                    
                                                    <!-- Bouton Modifier -->
                                                    <a href="../FrontOffice/comment/updateComment.php?comment_id=<?= htmlspecialchars($reply->getCommentId()) ?>&from=dashboard" 
                                                       class="btn btn-sm btn-outline-warning me-1" 
                                                       title="Modifier la réponse">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                    
                                                    <!-- Bouton Bannir/Restaurer -->
                                                    <?php if ($reply->getIsHidden()): ?>
                                                        <a href="dashboard_replies.php?action=toggle_ban_comment&id=<?= htmlspecialchars($reply->getCommentId()) ?>&status=0&parent_id=<?= htmlspecialchars($comment_id) ?>" 
                                                           class="btn btn-sm btn-success me-1" 
                                                           title="Restaurer (Débannir)"
                                                           onclick="return confirm('Restaurer cette réponse ?')">
                                                            <i class="fa fa-undo"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="dashboard_replies.php?action=toggle_ban_comment&id=<?= htmlspecialchars($reply->getCommentId()) ?>&status=1&parent_id=<?= htmlspecialchars($comment_id) ?>" 
                                                           class="btn btn-sm btn-outline-danger me-1" 
                                                           title="Bannir (Masquer)"
                                                           onclick="return confirm('Bannir cette réponse ?')">
                                                            <i class="fa fa-ban"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Bouton Supprimer (CORRIGÉ) -->
                                                    <a href="../FrontOffice/comment/deleteComment.php?comment_id=<?= htmlspecialchars($reply->getCommentId()) ?>&post_id=<?= $parentComment->getPostId() ?>&from=dashboard"  
                                                       class="btn btn-sm btn-outline-danger" 
                                                       title="Supprimer la réponse"
                                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette réponse ?')">
                                                        <i class="fa fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fa fa-reply fa-5x text-primary mb-4"></i>
                                <h4 class="text-white mb-3">Aucune réponse trouvée</h4>
                                <p class="text-light mb-4">Ce commentaire ne contient aucune réponse pour le moment.</p>
                                <!--<a href="../FrontOffice/comment/replyComment.php?comment_id=<?= $comment_id ?>&post_id=<?= $parentComment->getPostId() ?>&from=dashboard" class="btn btn-primary btn-lg me-3">
                                    <i class="fa fa-plus me-2"></i>Ajouter la première réponse
                                </a>-->
                                <a href="dashboard_comments.php" class="btn btn-outline-light btn-lg">
                                    <i class="fa fa-arrow-left me-2"></i>Retour aux commentaires
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <!-- Replies Table End -->
        </div>
        <!-- Content End -->
    </div>

    <!-- Modal pour voir les détails de la réponse -->
    <div id="replyModal" class="modal fade" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-secondary text-white">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title">
                        <i class="fa fa-reply text-primary me-2"></i>Détails de la Réponse
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalContent">
                    <!-- Le contenu sera inséré ici par JavaScript -->
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa fa-times me-2"></i>Fermer
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Template Javascript -->
    <script src="assets/js/scriptdash.js"></script>

    <script>
    // Gestionnaire pour le bouton "Voir les détails"
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.view-reply-btn');
        if (btn) {
            const id = btn.getAttribute('data-id');
            const author = btn.getAttribute('data-author');
            const content = btn.getAttribute('data-content');
            const createdAt = btn.getAttribute('data-date');
            const parentId = btn.getAttribute('data-parent-id');
            
            const modalContent = document.getElementById('modalContent');
            modalContent.innerHTML = `
                <div class="reply-details">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong class="text-primary">ID:</strong> 
                            <span class="text-light badge bg-dark">#${id}</span>
                        </div>
                        <div class="col-md-6">
                            <strong class="text-primary">Parent ID:</strong> 
                            <span class="text-light badge bg-secondary">#${parentId}</span>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong class="text-primary">Auteur:</strong> 
                            <span class="text-light">${author}</span>
                        </div>
                        <div class="col-md-6">
                            <strong class="text-primary">Date:</strong> 
                            <span class="text-light">${createdAt}</span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <strong class="text-primary">Contenu:</strong> 
                        <div class="mt-2 p-3 bg-dark rounded text-light" style="min-height: 100px;">${content}</div>
                    </div>
                </div>
            `;
            
            const modal = new bootstrap.Modal(document.getElementById('replyModal'));
            modal.show();
        }
    });

    // Initialisation
    document.addEventListener('DOMContentLoaded', function() {
        // Spinner
        setTimeout(function() {
            document.getElementById('spinner').classList.remove('show');
        }, 100);

        // Tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Recherche en temps réel
        const tableSearch = document.getElementById('tableSearch');
        if (tableSearch) {
            tableSearch.addEventListener('input', function() {
                const searchText = this.value.toLowerCase();
                const rows = document.querySelectorAll('.reply-row');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchText) ? '' : 'none';
                });
            });
        }
    });
    </script>
</body>
</html>