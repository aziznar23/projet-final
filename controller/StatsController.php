<?php
include_once(__DIR__ . '/../config.php');

class StatsController
{
    public function getMonthlyActivity()
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT 
                        DATE_FORMAT(p.created_at, '%Y-%m') as month,
                        DATE_FORMAT(p.created_at, '%b') as month_name,
                        COUNT(p.post_id) as post_count,
                        (SELECT COUNT(*) FROM comments c 
                         WHERE DATE_FORMAT(c.created_at, '%Y-%m') = DATE_FORMAT(p.created_at, '%Y-%m')
                         AND c.parent_comment_id IS NULL) as comment_count,
                        (SELECT COUNT(*) FROM comments c 
                         WHERE DATE_FORMAT(c.created_at, '%Y-%m') = DATE_FORMAT(p.created_at, '%Y-%m')
                         AND c.parent_comment_id IS NOT NULL) as reply_count
                    FROM posts p 
                    WHERE p.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    GROUP BY month, month_name 
                    ORDER BY month";
            
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    public function getPopularPosts()
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT p.post_id, p.title, 
                           COUNT(c.comment_id) as total_comments,
                           (SELECT COUNT(*) FROM comments WHERE post_id = p.post_id AND parent_comment_id IS NOT NULL) as reply_count
                    FROM posts p 
                    LEFT JOIN comments c ON p.post_id = c.post_id
                    GROUP BY p.post_id, p.title 
                    ORDER BY total_comments DESC 
                    LIMIT 5";
            
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    public function getWeeklyActivity()
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT 
                        DAYNAME(created_at) as day_name,
                        COUNT(*) as activity_count
                    FROM posts 
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY DAYOFWEEK(created_at), day_name
                    ORDER BY DAYOFWEEK(created_at)";
            
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    public function getResponseRate()
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT 
                        DATE_FORMAT(created_at, '%Y-%m') as month,
                        DATE_FORMAT(created_at, '%b') as month_name,
                        COUNT(*) as total_comments,
                        (SELECT COUNT(*) FROM comments c2 
                         WHERE DATE_FORMAT(c2.created_at, '%Y-%m') = DATE_FORMAT(c1.created_at, '%Y-%m')
                         AND c2.parent_comment_id IS NOT NULL) as replies_count
                    FROM comments c1 
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    AND parent_comment_id IS NULL
                    GROUP BY month, month_name 
                    ORDER BY month";
            
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    public function getDashboardStats()
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT 
                        (SELECT COUNT(*) FROM posts) as total_posts,
                        (SELECT COUNT(*) FROM comments WHERE parent_comment_id IS NULL) as total_comments,
                        (SELECT COUNT(*) FROM comments WHERE parent_comment_id IS NOT NULL) as total_replies,
                        (SELECT COUNT(DISTINCT author) FROM comments) as unique_authors,
                        (SELECT COUNT(*) FROM posts WHERE DATE(created_at) = CURDATE()) as today_posts,
                        (SELECT SUM(likes_count) FROM posts) as total_likes,
                        (SELECT SUM(dislikes_count) FROM posts) as total_dislikes";
            
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }
    
    // NOUVELLES MÉTHODES POUR LES STATISTIQUES DE RATING
    
    // Récupérer les posts les mieux notés
    public function getTopRatedPosts($limit = 5)
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT post_id, title, rating, rating_count 
                    FROM posts 
                    WHERE rating_count > 0 
                    ORDER BY rating DESC, rating_count DESC 
                    LIMIT :limit";
            
            $query = $db->prepare($sql);
            $query->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    // Récupérer les statistiques de rating
    public function getRatingStats()
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT 
                        COUNT(*) as total_posts,
                        SUM(rating_count) as total_votes,
                        COUNT(CASE WHEN rating_count > 0 THEN 1 END) as rated_posts,
                        AVG(CASE WHEN rating_count > 0 THEN rating END) as average_rating,
                        MAX(rating) as max_rating,
                        MIN(CASE WHEN rating_count > 0 THEN rating END) as min_rating
                    FROM posts";
            
            $query = $db->prepare($sql);
            $query->execute();
            $result = $query->fetch(PDO::FETCH_ASSOC);
            
            // Gérer les valeurs NULL
            return [
                'total_posts' => (int)$result['total_posts'],
                'total_votes' => (int)($result['total_votes'] ?? 0),
                'rated_posts' => (int)$result['rated_posts'],
                'average_rating' => $result['average_rating'] ? round((float)$result['average_rating'], 2) : 0,
                'max_rating' => $result['max_rating'] ? round((float)$result['max_rating'], 2) : 0,
                'min_rating' => $result['min_rating'] ? round((float)$result['min_rating'], 2) : 0
            ];
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    // Récupérer la distribution des notes (combien de posts ont 1, 2, 3, 4, 5 étoiles)
    public function getRatingDistribution()
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT 
                        CASE 
                            WHEN rating >= 0 AND rating < 1 THEN '0-1 étoiles'
                            WHEN rating >= 1 AND rating < 2 THEN '1-2 étoiles'
                            WHEN rating >= 2 AND rating < 3 THEN '2-3 étoiles'
                            WHEN rating >= 3 AND rating < 4 THEN '3-4 étoiles'
                            WHEN rating >= 4 AND rating <= 5 THEN '4-5 étoiles'
                            ELSE 'Non noté'
                        END as rating_range,
                        COUNT(*) as post_count
                    FROM posts
                    GROUP BY rating_range
                    ORDER BY 
                        CASE rating_range
                            WHEN '0-1 étoiles' THEN 1
                            WHEN '1-2 étoiles' THEN 2
                            WHEN '2-3 étoiles' THEN 3
                            WHEN '3-4 étoiles' THEN 4
                            WHEN '4-5 étoiles' THEN 5
                            ELSE 6
                        END";
            
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    // Récupérer les statistiques de rating par mois
    public function getMonthlyRatingStats()
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT 
                        DATE_FORMAT(p.created_at, '%Y-%m') as month,
                        DATE_FORMAT(p.created_at, '%b') as month_name,
                        AVG(CASE WHEN p.rating_count > 0 THEN p.rating END) as avg_rating,
                        SUM(p.rating_count) as total_votes,
                        COUNT(CASE WHEN p.rating_count > 0 THEN 1 END) as rated_posts
                    FROM posts p 
                    WHERE p.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    GROUP BY month, month_name 
                    ORDER BY month";
            
            $query = $db->prepare($sql);
            $query->execute();
            $results = $query->fetchAll(PDO::FETCH_ASSOC);
            
            // Formater les résultats
            foreach ($results as &$result) {
                $result['avg_rating'] = $result['avg_rating'] ? round((float)$result['avg_rating'], 2) : 0;
                $result['total_votes'] = (int)$result['total_votes'];
                $result['rated_posts'] = (int)$result['rated_posts'];
            }
            
            return $results;
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    // Récupérer les posts avec le plus de votes
    public function getMostVotedPosts($limit = 5)
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT post_id, title, rating, rating_count 
                    FROM posts 
                    WHERE rating_count > 0 
                    ORDER BY rating_count DESC, rating DESC 
                    LIMIT :limit";
            
            $query = $db->prepare($sql);
            $query->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    // Récupérer les posts non notés
    public function getUnratedPosts($limit = 10)
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT post_id, title, created_at, rating_count 
                    FROM posts 
                    WHERE rating_count = 0 
                    ORDER BY created_at DESC 
                    LIMIT :limit";
            
            $query = $db->prepare($sql);
            $query->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    // Récupérer le taux d'engagement (commentaires + votes / posts)
    public function getEngagementRate()
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT 
                        (SELECT COUNT(*) FROM posts) as total_posts,
                        (SELECT COUNT(*) FROM comments) as total_comments,
                        (SELECT SUM(rating_count) FROM posts) as total_votes,
                        (SELECT SUM(likes_count) FROM posts) as total_likes,
                        (SELECT SUM(dislikes_count) FROM posts) as total_dislikes";
            
            $query = $db->prepare($sql);
            $query->execute();
            $result = $query->fetch(PDO::FETCH_ASSOC);
            
            $total_posts = (int)$result['total_posts'];
            $total_comments = (int)$result['total_comments'];
            $total_votes = (int)$result['total_votes'];
            $total_likes = (int)$result['total_likes'];
            $total_dislikes = (int)$result['total_dislikes'];
            
            if ($total_posts > 0) {
                $engagement_rate = (($total_comments + $total_votes + $total_likes + $total_dislikes) / $total_posts);
            } else {
                $engagement_rate = 0;
            }
            
            return [
                'total_posts' => $total_posts,
                'total_comments' => $total_comments,
                'total_votes' => $total_votes,
                'total_likes' => $total_likes,
                'total_dislikes' => $total_dislikes,
                'engagement_rate' => round($engagement_rate, 2),
                'engagement_score' => round(($engagement_rate / 10) * 100, 1) // Score sur 100
            ];
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    // Récupérer les statistiques de rating par jour de la semaine
    public function getWeeklyRatingStats()
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT 
                        DAYNAME(p.created_at) as day_name,
                        DAYOFWEEK(p.created_at) as day_number,
                        AVG(CASE WHEN p.rating_count > 0 THEN p.rating END) as avg_rating,
                        SUM(p.rating_count) as total_votes
                    FROM posts p 
                    WHERE p.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY day_name, day_number
                    ORDER BY day_number";
            
            $query = $db->prepare($sql);
            $query->execute();
            $results = $query->fetchAll(PDO::FETCH_ASSOC);
            
            // Formater les résultats
            foreach ($results as &$result) {
                $result['avg_rating'] = $result['avg_rating'] ? round((float)$result['avg_rating'], 2) : 0;
                $result['total_votes'] = (int)$result['total_votes'];
            }
            
            return $results;
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    // Récupérer les statistiques combinées (pour les charts)
    public function getCombinedStats()
    {
        return [
            'dashboard' => $this->getDashboardStats(),
            'rating' => $this->getRatingStats(),
            'monthly_activity' => $this->getMonthlyActivity(),
            'weekly_activity' => $this->getWeeklyActivity(),
            'popular_posts' => $this->getPopularPosts(),
            'top_rated_posts' => $this->getTopRatedPosts(),
            'rating_distribution' => $this->getRatingDistribution(),
            'monthly_rating' => $this->getMonthlyRatingStats(),
            'weekly_rating' => $this->getWeeklyRatingStats(),
            'engagement' => $this->getEngagementRate(),
            'like_dislike' => $this->getLikeDislikeStats(),
            'most_liked_posts' => $this->getMostLikedPosts(),
            'most_controversial_posts' => $this->getMostControversialPosts()
        ];
    }

    // ============================================
    // MÉTHODES POUR LES STATISTIQUES LIKE/DISLIKE
    // ============================================

    // Obtenir les statistiques des likes/dislikes
    public function getLikeDislikeStats()
    {
        $db = config::getConnexion();
        
        $sql = "SELECT 
                    SUM(likes_count) as total_likes,
                    SUM(dislikes_count) as total_dislikes,
                    AVG(likes_count) as avg_likes_per_post,
                    AVG(dislikes_count) as avg_dislikes_per_post,
                    COUNT(CASE WHEN likes_count > dislikes_count THEN 1 END) as positive_posts,
                    COUNT(CASE WHEN dislikes_count > likes_count THEN 1 END) as negative_posts,
                    COUNT(CASE WHEN likes_count = dislikes_count AND likes_count > 0 THEN 1 END) as neutral_posts,
                    (SELECT title FROM posts WHERE likes_count > 0 ORDER BY likes_count DESC LIMIT 1) as most_liked_post_title,
                    (SELECT likes_count FROM posts WHERE likes_count > 0 ORDER BY likes_count DESC LIMIT 1) as most_liked_post_count,
                    (SELECT dislikes_count FROM posts WHERE dislikes_count > 0 ORDER BY dislikes_count DESC LIMIT 1) as most_disliked_post_count,
                    (SELECT title FROM posts WHERE dislikes_count > 0 ORDER BY dislikes_count DESC LIMIT 1) as most_disliked_post_title
                FROM posts WHERE is_hidden = FALSE";
        
        $query = $db->prepare($sql);
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);
        
        return [
            'total_likes' => (int)($result['total_likes'] ?? 0),
            'total_dislikes' => (int)($result['total_dislikes'] ?? 0),
            'avg_likes_per_post' => $result['avg_likes_per_post'] ? round($result['avg_likes_per_post'], 2) : 0,
            'avg_dislikes_per_post' => $result['avg_dislikes_per_post'] ? round($result['avg_dislikes_per_post'], 2) : 0,
            'positive_posts' => (int)($result['positive_posts'] ?? 0),
            'negative_posts' => (int)($result['negative_posts'] ?? 0),
            'neutral_posts' => (int)($result['neutral_posts'] ?? 0),
            'most_liked_post_title' => $result['most_liked_post_title'] ?? 'Aucun',
            'most_liked_post_count' => (int)($result['most_liked_post_count'] ?? 0),
            'most_disliked_post_count' => (int)($result['most_disliked_post_count'] ?? 0),
            'most_disliked_post_title' => $result['most_disliked_post_title'] ?? 'Aucun'
        ];
    }

    // Obtenir les posts les plus likés
    public function getMostLikedPosts($limit = 5)
    {
        $db = config::getConnexion();
        
        $sql = "SELECT post_id, title, likes_count, dislikes_count, created_at 
                FROM posts 
                WHERE is_hidden = FALSE 
                ORDER BY likes_count DESC, created_at DESC 
                LIMIT :limit";
        
        $query = $db->prepare($sql);
        $query->bindValue(':limit', $limit, PDO::PARAM_INT);
        $query->execute();
        
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtenir les posts les plus controversés (balance like/dislike)
    public function getMostControversialPosts($limit = 5)
    {
        $db = config::getConnexion();
        
        $sql = "SELECT post_id, title, likes_count, dislikes_count, 
                       ABS(likes_count - dislikes_count) as difference,
                       (likes_count + dislikes_count) as total_votes,
                       created_at 
                FROM posts 
                WHERE is_hidden = FALSE 
                AND likes_count > 0 
                AND dislikes_count > 0 
                ORDER BY ABS(likes_count - dislikes_count) ASC, total_votes DESC 
                LIMIT :limit";
        
        $query = $db->prepare($sql);
        $query->bindValue(':limit', $limit, PDO::PARAM_INT);
        $query->execute();
        
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtenir l'activité de like/dislike par mois
    public function getLikeDislikeActivity()
    {
        $db = config::getConnexion();
        
        $sql = "SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    DATE_FORMAT(created_at, '%M %Y') as month_name,
                    SUM(likes_count) as total_likes,
                    SUM(dislikes_count) as total_dislikes,
                    COUNT(*) as post_count
                FROM posts 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                AND is_hidden = FALSE
                GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%M %Y')
                ORDER BY month DESC";
        
        $query = $db->prepare($sql);
        $query->execute();
        
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtenir les posts avec le plus de dislikes
    public function getMostDislikedPosts($limit = 5)
    {
        $db = config::getConnexion();
        
        $sql = "SELECT post_id, title, likes_count, dislikes_count, created_at 
                FROM posts 
                WHERE is_hidden = FALSE 
                ORDER BY dislikes_count DESC, created_at DESC 
                LIMIT :limit";
        
        $query = $db->prepare($sql);
        $query->bindValue(':limit', $limit, PDO::PARAM_INT);
        $query->execute();
        
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtenir les posts avec le meilleur ratio like/dislike
    public function getBestRatioPosts($limit = 5)
    {
        $db = config::getConnexion();
        
        $sql = "SELECT post_id, title, likes_count, dislikes_count, 
                       CASE 
                           WHEN (likes_count + dislikes_count) > 0 
                           THEN ROUND((likes_count * 100.0) / (likes_count + dislikes_count), 2)
                           ELSE 0 
                       END as like_percentage,
                       created_at 
                FROM posts 
                WHERE is_hidden = FALSE 
                AND likes_count + dislikes_count > 0 
                ORDER BY like_percentage DESC, likes_count DESC 
                LIMIT :limit";
        
        $query = $db->prepare($sql);
        $query->bindValue(':limit', $limit, PDO::PARAM_INT);
        $query->execute();
        
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtenir la répartition des posts par catégorie d'engagement
    public function getEngagementCategories()
    {
        $db = config::getConnexion();
        
        $sql = "SELECT 
                    CASE 
                        WHEN likes_count = 0 AND dislikes_count = 0 THEN 'Non engagés'
                        WHEN likes_count > 0 AND dislikes_count = 0 THEN 'Uniquement likés'
                        WHEN dislikes_count > 0 AND likes_count = 0 THEN 'Uniquement dislikés'
                        WHEN likes_count > dislikes_count THEN 'Majorité de likes'
                        WHEN dislikes_count > likes_count THEN 'Majorité de dislikes'
                        ELSE 'Équilibrés'
                    END as category,
                    COUNT(*) as post_count
                FROM posts 
                WHERE is_hidden = FALSE 
                GROUP BY category 
                ORDER BY post_count DESC";
        
        $query = $db->prepare($sql);
        $query->execute();
        
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtenir le taux de like par mois
    public function getLikeRateByMonth()
    {
        $db = config::getConnexion();
        
        $sql = "SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    DATE_FORMAT(created_at, '%b %Y') as month_name,
                    SUM(likes_count) as total_likes,
                    SUM(dislikes_count) as total_dislikes,
                    CASE 
                        WHEN SUM(likes_count) + SUM(dislikes_count) > 0 
                        THEN ROUND((SUM(likes_count) * 100.0) / (SUM(likes_count) + SUM(dislikes_count)), 2)
                        ELSE 0 
                    END as like_rate
                FROM posts 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                AND is_hidden = FALSE 
                GROUP BY month, month_name 
                ORDER BY month DESC";
        
        $query = $db->prepare($sql);
        $query->execute();
        
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtenir les statistiques de like/dislike par heure de la journée
    public function getLikeDislikeByHour()
    {
        $db = config::getConnexion();
        
        $sql = "SELECT 
                    HOUR(created_at) as hour,
                    SUM(likes_count) as total_likes,
                    SUM(dislikes_count) as total_dislikes,
                    COUNT(*) as post_count
                FROM posts 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                AND is_hidden = FALSE 
                GROUP BY hour 
                ORDER BY hour";
        
        $query = $db->prepare($sql);
        $query->execute();
        
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtenir les statistiques de corrélation entre rating et likes
    public function getRatingLikeCorrelation()
    {
        $db = config::getConnexion();
        
        $sql = "SELECT 
                    CASE 
                        WHEN rating >= 4.5 THEN '4.5-5.0 ★'
                        WHEN rating >= 4.0 THEN '4.0-4.5 ★'
                        WHEN rating >= 3.5 THEN '3.5-4.0 ★'
                        WHEN rating >= 3.0 THEN '3.0-3.5 ★'
                        WHEN rating >= 2.5 THEN '2.5-3.0 ★'
                        WHEN rating >= 2.0 THEN '2.0-2.5 ★'
                        WHEN rating >= 1.5 THEN '1.5-2.0 ★'
                        WHEN rating >= 1.0 THEN '1.0-1.5 ★'
                        ELSE '0.0-1.0 ★'
                    END as rating_range,
                    COUNT(*) as post_count,
                    AVG(likes_count) as avg_likes,
                    AVG(dislikes_count) as avg_dislikes,
                    AVG(CASE WHEN likes_count + dislikes_count > 0 
                        THEN (likes_count * 100.0) / (likes_count + dislikes_count) 
                        ELSE 0 END) as avg_like_percentage
                FROM posts 
                WHERE is_hidden = FALSE 
                AND rating_count > 0 
                GROUP BY rating_range 
                ORDER BY rating_range";
        
        $query = $db->prepare($sql);
        $query->execute();
        
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtenir le top 5 des jours avec le plus d'activité like/dislike
    public function getTopLikeDislikeDays($limit = 5)
    {
        $db = config::getConnexion();
        
        $sql = "SELECT 
                    DATE(created_at) as day_date,
                    SUM(likes_count) as total_likes,
                    SUM(dislikes_count) as total_dislikes,
                    COUNT(*) as post_count
                FROM posts 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                AND is_hidden = FALSE 
                GROUP BY day_date 
                ORDER BY (total_likes + total_dislikes) DESC 
                LIMIT :limit";
        
        $query = $db->prepare($sql);
        $query->bindValue(':limit', $limit, PDO::PARAM_INT);
        $query->execute();
        
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>