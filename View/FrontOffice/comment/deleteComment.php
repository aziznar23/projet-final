<?php
// View/FrontOffice/comment/deleteComment.php
include(__DIR__ . '/../../../controller/CommentController.php');

$commentController = new CommentController();

$comment_id = $_GET['comment_id'] ?? 0;
$post_id = $_GET['post_id'] ?? 0;
$from = $_GET['from'] ?? ''; // Récupérer le paramètre 'from'

if (!$comment_id || !$post_id) {
    echo "Comment ID and Post ID are required.";
    exit();
}

// Récupérer le commentaire avant suppression pour connaître son type
$comment = $commentController->getCommentById($comment_id);
$isReply = $comment && !empty($comment->getParentCommentId());

if ($commentController->deleteComment($comment_id)) {
    // Redirection intelligente selon le paramètre 'from'
    if ($from === 'dashboard') {
        // Redirection vers le Back Office
        if ($isReply) {
            // Si c'est une réponse, rediriger vers la page des réponses
            header("Location: ../../BackOffice/dashboard_replies.php?comment_id=" . $comment->getParentCommentId());
        } else {
            // Si c'est un commentaire principal, rediriger vers la page des commentaires
            header("Location: ../../BackOffice/dashboard_comments.php?post_id=" . $post_id);
        }
    } else {
        // Redirection vers le Front Office (comportement original)
        header("Location: ../index.php#post-" . $post_id);
    }
    exit();
} else {
    echo "Erreur lors de la suppression du commentaire.";
}
?>