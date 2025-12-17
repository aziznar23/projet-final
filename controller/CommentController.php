<?php
// CommentController.php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/../model/Comment.php');

class CommentController
{
    // Méthode pour récupérer les commentaires d'un post (uniquement visibles)
    public function getCommentsWithReplies($post_id) {
        $db = config::getConnexion();
        
        // Récupérer les commentaires principaux (non masqués)
        $sql = "SELECT * FROM comments 
                WHERE post_id = :post_id 
                AND parent_comment_id IS NULL 
                AND is_hidden = FALSE 
                ORDER BY created_at ASC";
        
        $query = $db->prepare($sql);
        $query->execute(['post_id' => $post_id]);
        $commentsData = $query->fetchAll(PDO::FETCH_ASSOC);
        
        $comments = [];
        foreach ($commentsData as $commentData) {
            $comment = new Comment();
            $comment->setCommentId($commentData['comment_id']);
            $comment->setPostId($commentData['post_id']);
            $comment->setAuthor($commentData['author']);
            $comment->setContent($commentData['content']);
            $comment->setCreatedAt($commentData['created_at']);
            $comment->setParentCommentId($commentData['parent_comment_id']);
            $comment->setIsHidden($commentData['is_hidden'] ?? false);
            $comments[] = $comment;
        }
        
        return $comments;
    }
    
    // Méthode pour récupérer un commentaire par ID
    public function getCommentById($comment_id) {
        $db = config::getConnexion();
        
        $sql = "SELECT * FROM comments WHERE comment_id = :comment_id";
        $query = $db->prepare($sql);
        $query->execute(['comment_id' => $comment_id]);
        $commentData = $query->fetch(PDO::FETCH_ASSOC);
        
        if ($commentData) {
            $comment = new Comment();
            $comment->setCommentId($commentData['comment_id']);
            $comment->setPostId($commentData['post_id']);
            $comment->setAuthor($commentData['author']);
            $comment->setContent($commentData['content']);
            $comment->setCreatedAt($commentData['created_at']);
            $comment->setParentCommentId($commentData['parent_comment_id']);
            $comment->setIsHidden($commentData['is_hidden'] ?? false);
            return $comment;
        }
        
        return null;
    }
    
    // Méthode pour récupérer les réponses (uniquement visibles)
    public function getReplies($comment_id) {
        $db = config::getConnexion();
        
        $sql = "SELECT * FROM comments 
                WHERE parent_comment_id = :comment_id 
                AND is_hidden = FALSE 
                ORDER BY created_at ASC";
        
        $query = $db->prepare($sql);
        $query->execute(['comment_id' => $comment_id]);
        $repliesData = $query->fetchAll(PDO::FETCH_ASSOC);
        
        $replies = [];
        foreach ($repliesData as $replyData) {
            $reply = new Comment();
            $reply->setCommentId($replyData['comment_id']);
            $reply->setPostId($replyData['post_id']);
            $reply->setAuthor($replyData['author']);
            $reply->setContent($replyData['content']);
            $reply->setCreatedAt($replyData['created_at']);
            $reply->setParentCommentId($replyData['parent_comment_id']);
            $reply->setIsHidden($replyData['is_hidden'] ?? false);
            $replies[] = $reply;
        }
        
        return $replies;
    }

    public function getRepliesAdmin($comment_id) {
        $db = config::getConnexion();
        
        $sql = "SELECT * FROM comments 
                WHERE parent_comment_id = :comment_id 
                ORDER BY created_at ASC";
        
        $query = $db->prepare($sql);
        $query->execute(['comment_id' => $comment_id]);
        $repliesData = $query->fetchAll(PDO::FETCH_ASSOC);
        
        $replies = [];
        foreach ($repliesData as $replyData) {
            $reply = new Comment();
            $reply->setCommentId($replyData['comment_id']);
            $reply->setPostId($replyData['post_id']);
            $reply->setAuthor($replyData['author']);
            $reply->setContent($replyData['content']);
            $reply->setCreatedAt($replyData['created_at']);
            $reply->setParentCommentId($replyData['parent_comment_id']);
            $reply->setIsHidden($replyData['is_hidden'] ?? false);
            $replies[] = $reply;
        }
        
        return $replies; 
    }
    
    // Méthode pour ajouter un commentaire
    public function addComment($post_id, $author, $content, $parent_comment_id = null) {
        $db = config::getConnexion();
        
        $sql = "INSERT INTO comments (post_id, author, content, created_at, parent_comment_id, is_hidden) 
                VALUES (:post_id, :author, :content, NOW(), :parent_comment_id, FALSE)";
        
        $query = $db->prepare($sql);
        return $query->execute([
            'post_id' => $post_id,
            'author' => $author,
            'content' => $content,
            'parent_comment_id' => $parent_comment_id
        ]);
    }
    
    // Méthode pour supprimer un commentaire
    public function deleteComment($comment_id) {
        $db = config::getConnexion();
        
        $sql = "DELETE FROM comments WHERE comment_id = :comment_id";
        
        $query = $db->prepare($sql);
        return $query->execute(['comment_id' => $comment_id]);
    }

    // Méthode pour masquer/demasquer un commentaire (ban/unban)
    public function toggleCommentHiddenStatus($comment_id, $isHidden) {
        $db = config::getConnexion();
        
        $sql = "UPDATE comments SET is_hidden = :is_hidden WHERE comment_id = :comment_id";
        
        $query = $db->prepare($sql);
        return $query->execute([
            'comment_id' => $comment_id,
            'is_hidden' => $isHidden ? 1 : 0
        ]);
    }
    
    // Méthode pour mettre à jour un commentaire
    public function updateComment($comment_id, $content) {
        $db = config::getConnexion();
        
        $sql = "UPDATE comments SET content = :content WHERE comment_id = :comment_id";
        
        $query = $db->prepare($sql);
        return $query->execute([
            'comment_id' => $comment_id,
            'content' => $content
        ]);
    }
    
    // Méthode pour compter les commentaires d'un post (uniquement visibles)
    public function countCommentsByPost($post_id) {
        $db = config::getConnexion();
        
        $sql = "SELECT COUNT(*) as total FROM comments WHERE post_id = :post_id AND is_hidden = FALSE";
        $query = $db->prepare($sql);
        $query->execute(['post_id' => $post_id]);
        $result = $query->fetch(PDO::FETCH_ASSOC);
        
        return $result['total'] ?? 0;
    }
    
    // Méthode pour obtenir tous les commentaires d'un post (pour admin)
    public function getAllCommentsByPost($post_id) {
        $db = config::getConnexion();
        
        $sql = "SELECT * FROM comments WHERE post_id = :post_id ORDER BY created_at DESC";
        $query = $db->prepare($sql);
        $query->execute(['post_id' => $post_id]);
        $commentsData = $query->fetchAll(PDO::FETCH_ASSOC);
        
        $comments = [];
        foreach ($commentsData as $commentData) {
            $comment = new Comment();
            $comment->setCommentId($commentData['comment_id']);
            $comment->setPostId($commentData['post_id']);
            $comment->setAuthor($commentData['author']);
            $comment->setContent($commentData['content']);
            $comment->setCreatedAt($commentData['created_at']);
            $comment->setParentCommentId($commentData['parent_comment_id']);
            $comment->setIsHidden($commentData['is_hidden'] ?? false);
            $comments[] = $comment;
        }
        
        return $comments;
    }
}
?>