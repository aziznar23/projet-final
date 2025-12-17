<?php
include_once(__DIR__ . '/../../../controller/CommentController.php');
//include_once(__DIR__ . '/../../../model/Comment.php');

$commentController = new CommentController();

$parent_comment_id = $_GET['comment_id'] ?? 0;
$post_id = $_GET['post_id'] ?? 0;

if (!$parent_comment_id || !$post_id) {
    echo "Parent comment ID and Post ID are required.";
    exit();
}

$parentComment = $commentController->getCommentById($parent_comment_id);

if ($_POST) {
    $author = $_POST['author'] ?? 'ghzez';
    $content = $_POST['content'];
    $created_at = date('Y-m-d H:i:s');

    $comment = new Comment(null, $post_id, $parent_comment_id, $author, $content, $created_at);

    if ($commentController->addComment($comment)) {
        header("Location: ../index.php#post-" . $post_id);
        exit();
    } else {
        echo "Erreur lors de l'ajout de la réponse.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Répondre au commentaire</title>
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h2>Répondre au commentaire</h2>
        
        <?php if ($parentComment): ?>
        <div class="original-comment">
            <div class="comment-header">
                <strong><?php echo htmlspecialchars($parentComment->getAuthor()); ?></strong>
                <span class="comment-date"><?php echo $parentComment->getCreatedAt(); ?></span>
            </div>
            <div class="comment-content">
                <p><?php echo htmlspecialchars($parentComment->getContent()); ?></p>
            </div>
        </div>
        
        <form method="POST" action="">
            <input type="hidden" name="author" value="ghzez">
            
            <div class="form-group">
                <label for="content">Votre réponse :</label>
                <textarea id="content" name="content" rows="4" required placeholder="Votre réponse..."></textarea>
            </div>
            
            <button type="submit" class="btn">Poster la réponse</button>
            <a href="../index.php#post-<?php echo $post_id; ?>" class="btn-cancel">Annuler</a>
        </form>
        <?php else: ?>
            <p>Commentaire non trouvé.</p>
            <a href="../index.php" class="btn">Retour à l'accueil</a>
        <?php endif; ?>
    </div>
</body>
</html>