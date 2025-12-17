<?php
include_once(__DIR__ . '/../../../controller/CommentController.php');
//include_once(__DIR__ . '/../../../model/Comment.php');

$commentController = new CommentController();

if($_POST) {
    $id = $_POST['post_id'];
    $parent_comment_id = $_POST['parent_comment_id'] ?? null;
    $author = $_POST['author'] ?? 'ghzez';
    $content = $_POST['content'];
    $created_at = date('Y-m-d H:i:s');

    // addComment() attend: post_id, author, content, parent_comment_id (optionnel)
    if ($commentController->addComment($id, $author, $content, $parent_comment_id)) {
        // Rediriger vers le post avec ancre
        header("Location: ../index.php#post-" . $id);
        exit();
    } else {
        echo "Erreur lors de l'ajout du commentaire.";
    }
}

// Si erreur, rediriger aussi
$postId = $_GET['post_id'] ?? 0;
header("Location: ../index.php#post-" . $postId);
exit();
?>