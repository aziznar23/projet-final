<?php
// PostController.php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/../model/Post.php');

class PostController
{
    // Méthode pour créer un nouveau post
    public function createPost($title, $content, $image_url = null) {
        $db = config::getConnexion();
        
        $sql = "INSERT INTO posts (title, content, image_url, created_at, rating, rating_count, is_hidden, likes_count, dislikes_count) 
                VALUES (:title, :content, :image_url, NOW(), 0, 0, FALSE, 0, 0)";
        
        try {
            $query = $db->prepare($sql);
            $success = $query->execute([
                'title' => $title,
                'content' => $content,
                'image_url' => $image_url
            ]);
            
            return $success;
        } catch (Exception $e) {
            error_log("Erreur lors de la création du post: " . $e->getMessage());
            return false;
        }
    }
    
    // Méthode pour ajouter un post avec objet Post
    public function addPost(Post $post) {
        return $this->createPost($post->getTitle(), $post->getContent(), $post->getImageUrl());
    }
    
    // Méthode pour récupérer tous les posts avec pagination (VISIBLES SEULEMENT)
    public function getPostsPaginated($page = 1, $limit = 10) {
        $db = config::getConnexion();
        
        $offset = ($page - 1) * $limit;
        
        // Compter les posts (SEULEMENT LES VISIBLES)
        $countSql = "SELECT COUNT(*) as total FROM posts WHERE is_hidden = FALSE";
        $countQuery = $db->query($countSql);
        $totalResult = $countQuery->fetch(PDO::FETCH_ASSOC);
        $totalPosts = $totalResult['total'];
        $totalPages = ceil($totalPosts / $limit);
        
        // Récupérer les posts (SEULEMENT LES VISIBLES)
        $sql = "SELECT * FROM posts WHERE is_hidden = FALSE ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        
        $query = $db->prepare($sql);
        $query->bindValue(':limit', $limit, PDO::PARAM_INT);
        $query->bindValue(':offset', $offset, PDO::PARAM_INT);
        $query->execute();
        
        $postsData = $query->fetchAll(PDO::FETCH_ASSOC);
        $posts = [];
        
        foreach ($postsData as $postData) {
            $post = new Post();
            $post->setPostId($postData['post_id']);
            $post->setTitle($postData['title']);
            $post->setContent($postData['content']);
            $post->setImageUrl($postData['image_url'] ?? null);
            $post->setCreatedAt($postData['created_at']);
            $post->setRating($postData['rating'] ?? 0);
            $post->setRatingCount($postData['rating_count'] ?? 0);
            $post->setIsHidden($postData['is_hidden'] ?? false);
            $post->setLikesCount($postData['likes_count'] ?? 0);
            $post->setDislikesCount($postData['dislikes_count'] ?? 0);
            $posts[] = $post;
        }
        
        return [
            'posts' => $posts,
            'totalPosts' => $totalPosts,
            'totalPages' => $totalPages
        ];
    }
    
    // Méthode pour récupérer tous les posts (admin - tous les posts)
    public function getPostsPaginatedAdmin($page = 1, $limit = 10) {
        $db = config::getConnexion();
        
        $offset = ($page - 1) * $limit;
        
        // Compter tous les posts
        $countSql = "SELECT COUNT(*) as total FROM posts";
        $countQuery = $db->query($countSql);
        $totalResult = $countQuery->fetch(PDO::FETCH_ASSOC);
        $totalPosts = $totalResult['total'];
        $totalPages = ceil($totalPosts / $limit);
        
        // Récupérer tous les posts
        $sql = "SELECT * FROM posts ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        
        $query = $db->prepare($sql);
        $query->bindValue(':limit', $limit, PDO::PARAM_INT);
        $query->bindValue(':offset', $offset, PDO::PARAM_INT);
        $query->execute();
        
        $postsData = $query->fetchAll(PDO::FETCH_ASSOC);
        $posts = [];
        
        foreach ($postsData as $postData) {
            $post = new Post();
            $post->setPostId($postData['post_id']);
            $post->setTitle($postData['title']);
            $post->setContent($postData['content']);
            $post->setImageUrl($postData['image_url'] ?? null);
            $post->setCreatedAt($postData['created_at']);
            $post->setRating($postData['rating'] ?? 0);
            $post->setRatingCount($postData['rating_count'] ?? 0);
            $post->setIsHidden($postData['is_hidden'] ?? false);
            $post->setLikesCount($postData['likes_count'] ?? 0);
            $post->setDislikesCount($postData['dislikes_count'] ?? 0);
            $posts[] = $post;
        }
        
        return [
            'posts' => $posts,
            'totalPosts' => $totalPosts,
            'totalPages' => $totalPages
        ];
    }
    
    // Méthode pour récupérer un post par ID
    public function getPostById($post_id) {
        $db = config::getConnexion();
        
        $sql = "SELECT * FROM posts WHERE post_id = :post_id";
        $query = $db->prepare($sql);
        $query->execute(['post_id' => $post_id]);
        $postData = $query->fetch(PDO::FETCH_ASSOC);
        
        if ($postData) {
            $post = new Post();
            $post->setPostId($postData['post_id']);
            $post->setTitle($postData['title']);
            $post->setContent($postData['content']);
            $post->setImageUrl($postData['image_url'] ?? null);
            $post->setCreatedAt($postData['created_at']);
            $post->setRating($postData['rating'] ?? 0);
            $post->setRatingCount($postData['rating_count'] ?? 0);
            $post->setIsHidden($postData['is_hidden'] ?? false);
            $post->setLikesCount($postData['likes_count'] ?? 0);
            $post->setDislikesCount($postData['dislikes_count'] ?? 0);
            return $post;
        }
        
        return null;
    }
    
    // Méthode pour mettre à jour le rating
    public function updateRating($post_id, $newRating) {
        $db = config::getConnexion();
        
        // Récupérer le post actuel
        $sql = "SELECT rating, rating_count FROM posts WHERE post_id = :post_id";
        $query = $db->prepare($sql);
        $query->execute(['post_id' => $post_id]);
        $post = $query->fetch(PDO::FETCH_ASSOC);
        
        if ($post) {
            $currentRating = $post['rating'] ?? 0;
            $currentCount = $post['rating_count'] ?? 0;
            
            // Calculer le nouveau rating moyen
            $totalRating = ($currentRating * $currentCount) + $newRating;
            $newCount = $currentCount + 1;
            $averageRating = $totalRating / $newCount;
            
            // Mettre à jour la base de données
            $updateSql = "UPDATE posts SET rating = :rating, rating_count = :rating_count WHERE post_id = :post_id";
            $updateQuery = $db->prepare($updateSql);
            $success = $updateQuery->execute([
                'rating' => $averageRating,
                'rating_count' => $newCount,
                'post_id' => $post_id
            ]);
            
            return $success;
        }
        
        return false;
    }
    
    // Méthode pour mettre à jour un post
    public function updatePost($post_id, $title, $content) {
        $db = config::getConnexion();
        
        $sql = "UPDATE posts SET title = :title, content = :content WHERE post_id = :post_id";
        
        $query = $db->prepare($sql);
        return $query->execute([
            'post_id' => $post_id,
            'title' => $title,
            'content' => $content
        ]);
    }
    
    // Méthode pour supprimer un post
    public function deletePost($post_id) {
        $db = config::getConnexion();
        
        $sql = "DELETE FROM posts WHERE post_id = :post_id";
        
        $query = $db->prepare($sql);
        return $query->execute(['post_id' => $post_id]);
    }

    // Méthode pour masquer/demasquer un post (ban/unban)
    public function togglePostHiddenStatus($post_id, $isHidden) {
        $db = config::getConnexion();
        
        $sql = "UPDATE posts SET is_hidden = :is_hidden WHERE post_id = :post_id";
        
        $query = $db->prepare($sql);
        return $query->execute([
            'post_id' => $post_id,
            'is_hidden' => $isHidden ? 1 : 0
        ]);
    }
    
    // Méthode pour rechercher des posts (uniquement visibles)
    public function searchPosts($searchTerm) {
        $db = config::getConnexion();
        
        // Rechercher seulement dans les posts visibles
        $sql = "SELECT * FROM posts 
                WHERE (title LIKE :search OR content LIKE :search) 
                AND is_hidden = FALSE 
                ORDER BY created_at DESC";
        
        $query = $db->prepare($sql);
        $query->execute(['search' => "%$searchTerm%"]);
        
        $postsData = $query->fetchAll(PDO::FETCH_ASSOC);
        $posts = [];
        
        foreach ($postsData as $postData) {
            $post = new Post();
            $post->setPostId($postData['post_id']);
            $post->setTitle($postData['title']);
            $post->setContent($postData['content']);
            $post->setImageUrl($postData['image_url'] ?? null);
            $post->setCreatedAt($postData['created_at']);
            $post->setRating($postData['rating'] ?? 0);
            $post->setRatingCount($postData['rating_count'] ?? 0);
            $post->setIsHidden($postData['is_hidden'] ?? false);
            $post->setLikesCount($postData['likes_count'] ?? 0);
            $post->setDislikesCount($postData['dislikes_count'] ?? 0);
            $posts[] = $post;
        }
        
        return $posts;
    }
    
    // Méthode pour obtenir le nombre total de posts (visibles)
    public function getTotalPosts() {
        $db = config::getConnexion();
        
        $sql = "SELECT COUNT(*) as total FROM posts WHERE is_hidden = FALSE";
        $query = $db->query($sql);
        $result = $query->fetch(PDO::FETCH_ASSOC);
        
        return $result['total'] ?? 0;
    }
    
    // Méthode pour obtenir les posts populaires (par nombre de commentaires)
    public function getPopularPosts($limit = 5) {
        $db = config::getConnexion();
        
        $sql = "SELECT p.*, COUNT(c.comment_id) as comment_count 
                FROM posts p 
                LEFT JOIN comments c ON p.post_id = c.post_id 
                WHERE p.is_hidden = FALSE 
                GROUP BY p.post_id 
                ORDER BY comment_count DESC 
                LIMIT :limit";
        
        $query = $db->prepare($sql);
        $query->bindValue(':limit', $limit, PDO::PARAM_INT);
        $query->execute();
        
        $postsData = $query->fetchAll(PDO::FETCH_ASSOC);
        $posts = [];
        
        foreach ($postsData as $postData) {
            $post = new Post();
            $post->setPostId($postData['post_id']);
            $post->setTitle($postData['title']);
            $post->setContent($postData['content']);
            $post->setImageUrl($postData['image_url'] ?? null);
            $post->setCreatedAt($postData['created_at']);
            $post->setRating($postData['rating'] ?? 0);
            $post->setRatingCount($postData['rating_count'] ?? 0);
            $post->setIsHidden($postData['is_hidden'] ?? false);
            $post->setLikesCount($postData['likes_count'] ?? 0);
            $post->setDislikesCount($postData['dislikes_count'] ?? 0);
            $posts[] = $post;
        }
        
        return $posts;
    }
    
    // ============================================
    // MÉTHODES POUR LIKE/DISLIKE
    // ============================================
    
    // Méthode pour liker/unliker
    public function likePost($post_id) {
        $db = config::getConnexion();
        if (!$db) return false;
        
        // Démarrer la session si pas déjà démarrée
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Clé pour stocker le vote en session
        $voteKey = 'vote_' . $post_id;
        $dislikeKey = 'dislike_' . $post_id;
        
        try {
            if (isset($_SESSION[$voteKey]) && $_SESSION[$voteKey] === 'like') {
                // Si déjà liké, enlever le like
                $sql = "UPDATE posts SET likes_count = GREATEST(likes_count - 1, 0) WHERE post_id = :post_id";
                unset($_SESSION[$voteKey]);
            } else {
                // Ajouter un like
                $sql = "UPDATE posts SET likes_count = likes_count + 1 WHERE post_id = :post_id";
                $_SESSION[$voteKey] = 'like';
            }
            
            $query = $db->prepare($sql);
            return $query->execute(['post_id' => $post_id]);
            
        } catch (Exception $e) {
            error_log("Erreur like: " . $e->getMessage());
            return false;
        }
    }
    
    // Méthode pour disliker/undisliker
    public function dislikePost($post_id) {
        $db = config::getConnexion();
        if (!$db) return false;
        
        // Démarrer la session si pas déjà démarrée
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Clé pour stocker le vote en session
        $voteKey = 'dislike_' . $post_id;
        $likeKey = 'like_' . $post_id;
        
        try {
            if (isset($_SESSION[$voteKey]) && $_SESSION[$voteKey] === 'dislike') {
                // Si déjà disliké, enlever le dislike
                $sql = "UPDATE posts SET dislikes_count = GREATEST(dislikes_count - 1, 0) WHERE post_id = :post_id";
                unset($_SESSION[$voteKey]);
            } else {
                // Ajouter un dislike
                $sql = "UPDATE posts SET dislikes_count = dislikes_count + 1 WHERE post_id = :post_id";
                $_SESSION[$voteKey] = 'dislike';
            }
            
            $query = $db->prepare($sql);
            return $query->execute(['post_id' => $post_id]);
            
        } catch (Exception $e) {
            error_log("Erreur dislike: " . $e->getMessage());
            return false;
        }
    }
    
    // Méthode pour vérifier l'état du vote utilisateur
    public function getUserVoteStatus($post_id) {
        // Démarrer la session si pas déjà démarrée
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $likeKey = 'vote_' . $post_id;
        $dislikeKey = 'dislike_' . $post_id;
        
        return [
            'liked' => (isset($_SESSION[$likeKey]) && $_SESSION[$likeKey] === 'like'),
            'disliked' => (isset($_SESSION[$dislikeKey]) && $_SESSION[$dislikeKey] === 'dislike')
        ];
    }
    
    // Méthode pour récupérer les totaux de votes
    public function getVoteTotals($post_id) {
        $db = config::getConnexion();
        if (!$db) return ['likes' => 0, 'dislikes' => 0];
        
        $sql = "SELECT likes_count, dislikes_count FROM posts WHERE post_id = :post_id";
        $query = $db->prepare($sql);
        $query->execute(['post_id' => $post_id]);
        $result = $query->fetch(PDO::FETCH_ASSOC);
        
        return [
            'likes' => $result['likes_count'] ?? 0,
            'dislikes' => $result['dislikes_count'] ?? 0
        ];
    }
    
    // Méthode pour obtenir les posts les plus likés
    public function getMostLikedPosts($limit = 5) {
        $db = config::getConnexion();
        if (!$db) return [];
        
        $sql = "SELECT * FROM posts 
                WHERE is_hidden = FALSE 
                ORDER BY likes_count DESC, created_at DESC 
                LIMIT :limit";
        
        $query = $db->prepare($sql);
        $query->bindValue(':limit', $limit, PDO::PARAM_INT);
        $query->execute();
        
        $postsData = $query->fetchAll(PDO::FETCH_ASSOC);
        $posts = [];
        
        foreach ($postsData as $postData) {
            $post = new Post();
            $post->setPostId($postData['post_id']);
            $post->setTitle($postData['title']);
            $post->setContent($postData['content']);
            $post->setCreatedAt($postData['created_at']);
            $post->setRating($postData['rating'] ?? 0);
            $post->setRatingCount($postData['rating_count'] ?? 0);
            $post->setIsHidden($postData['is_hidden'] ?? false);
            $post->setLikesCount($postData['likes_count'] ?? 0);
            $post->setDislikesCount($postData['dislikes_count'] ?? 0);
            $posts[] = $post;
        }
        
        return $posts;
    }
    
    // Méthode pour réinitialiser tous les votes (optionnel, pour admin)
    public function resetAllVotes() {
        $db = config::getConnexion();
        if (!$db) return false;
        
        try {
            // Réinitialiser tous les compteurs
            $sql = "UPDATE posts SET likes_count = 0, dislikes_count = 0";
            $query = $db->prepare($sql);
            $success = $query->execute();
            
            // Réinitialiser les sessions
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // Supprimer toutes les clés de vote
            foreach ($_SESSION as $key => $value) {
                if (strpos($key, 'vote_') === 0 || strpos($key, 'dislike_') === 0) {
                    unset($_SESSION[$key]);
                }
            }
            
            return $success;
            
        } catch (Exception $e) {
            error_log("Erreur reset votes: " . $e->getMessage());
            return false;
        }
    }
}
?>