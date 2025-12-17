<?php
// ReportController.php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/../model/Report.php');
require_once(__DIR__ . '/../model/Post.php');
require_once(__DIR__ . '/../model/Comment.php');

if (!class_exists('ReportController')) {
    class ReportController
    {
        // Méthode pour signaler un post
        public function reportPost($post_id, $reason, $details = null) {
            // Vérifier si le post existe
            $postController = new PostController();
            $post = $postController->getPostById($post_id);
            
            if (!$post) {
                return ['success' => false, 'message' => 'Le post n\'existe pas.'];
            }
            
            // Créer l'objet Report
            $report = new Report();
            $report->__constructReportPost(null, $post_id, $reason, $details);
            
            // Insérer dans la base de données
            $sql = "INSERT INTO report_post (post_id, reason, details, reported_at, hidden_by, hidden_at) 
                    VALUES (:post_id, :reason, :details, :reported_at, 'auto', NOW())";
            
            $db = config::getConnexion();
            try {
                $query = $db->prepare($sql);
                $query->execute([
                    'post_id' => $report->getPostId(),
                    'reason' => $report->getReason(),
                    'details' => $report->getDetails(),
                    'reported_at' => $report->getReportedAt()
                ]);
                
                // Cacher le post automatiquement
                $this->hidePost($post_id);
                
                // Envoyer un email d'alerte
                $this->sendReportEmail($post, $reason, $details, 'post');
                
                return [
                    'success' => true, 
                    'message' => 'Le post a été signalé et masqué. Merci pour votre vigilance.'
                ];
            } catch (Exception $e) {
                return ['success' => false, 'message' => 'Erreur: ' . $e->getMessage()];
            }
        }
        
        // Méthode pour signaler un commentaire
        public function reportComment($comment_id, $reason, $details = null) {
            // Vérifier si le commentaire existe
            $commentController = new CommentController();
            $comment = $commentController->getCommentById($comment_id);
            
            if (!$comment) {
                return ['success' => false, 'message' => 'Le commentaire n\'existe pas.'];
            }
            
            // Créer l'objet Report
            $report = new Report();
            $report->__constructReportComment(null, $comment_id, $reason, $details);
            
            // Insérer dans la base de données
            $sql = "INSERT INTO report_comment (comment_id, reason, details, reported_at, hidden_by, hidden_at) 
                    VALUES (:comment_id, :reason, :details, :reported_at, 'auto', NOW())";
            
            $db = config::getConnexion();
            try {
                $query = $db->prepare($sql);
                $query->execute([
                    'comment_id' => $report->getCommentId(),
                    'reason' => $report->getReason(),
                    'details' => $report->getDetails(),
                    'reported_at' => $report->getReportedAt()
                ]);
                
                // Cacher le commentaire automatiquement
                $this->hideComment($comment_id);
                
                // Envoyer un email d'alerte
                $this->sendReportEmail($comment, $reason, $details, 'comment');
                
                return [
                    'success' => true, 
                    'message' => 'Le commentaire a été signalé et masqué. Merci pour votre vigilance.'
                ];
            } catch (Exception $e) {
                return ['success' => false, 'message' => 'Erreur: ' . $e->getMessage()];
            }
        }
        
        // Méthode pour cacher un post
        private function hidePost($post_id) {
            $db = config::getConnexion();
            try {
                $sql = "UPDATE posts SET is_hidden = TRUE WHERE post_id = :post_id";
                $query = $db->prepare($sql);
                $query->execute(['post_id' => $post_id]);
                
                // Mettre à jour le report pour indiquer qu'il a été caché
                $sql = "UPDATE report_post SET hidden_by = 'auto', hidden_at = NOW() 
                        WHERE post_id = :post_id AND hidden_at IS NULL 
                        ORDER BY reported_at DESC LIMIT 1";
                $query = $db->prepare($sql);
                $query->execute(['post_id' => $post_id]);
                
            } catch (Exception $e) {
                error_log("Erreur dans hidePost: " . $e->getMessage());
            }
        }
        
        // Méthode pour cacher un commentaire
        private function hideComment($comment_id) {
            $db = config::getConnexion();
            try {
                $sql = "UPDATE comments SET is_hidden = TRUE WHERE comment_id = :comment_id";
                $query = $db->prepare($sql);
                $query->execute(['comment_id' => $comment_id]);
                
                // Mettre à jour le report pour indiquer qu'il a été caché
                $sql = "UPDATE report_comment SET hidden_by = 'auto', hidden_at = NOW() 
                        WHERE comment_id = :comment_id AND hidden_at IS NULL 
                        ORDER BY reported_at DESC LIMIT 1";
                $query = $db->prepare($sql);
                $query->execute(['comment_id' => $comment_id]);
                
            } catch (Exception $e) {
                error_log("Erreur dans hideComment: " . $e->getMessage());
            }
        }
        
        // Méthode pour restaurer un post (admin)
        public function restorePost($post_id) {
            $db = config::getConnexion();
            try {
                $sql = "UPDATE posts SET is_hidden = FALSE WHERE post_id = :post_id";
                $query = $db->prepare($sql);
                return $query->execute(['post_id' => $post_id]);
            } catch (Exception $e) {
                error_log("Erreur dans restorePost: " . $e->getMessage());
                return false;
            }
        }
        
        // Méthode pour restaurer un commentaire (admin)
        public function restoreComment($comment_id) {
            $db = config::getConnexion();
            try {
                $sql = "UPDATE comments SET is_hidden = FALSE WHERE comment_id = :comment_id";
                $query = $db->prepare($sql);
                return $query->execute(['comment_id' => $comment_id]);
            } catch (Exception $e) {
                error_log("Erreur dans restoreComment: " . $e->getMessage());
                return false;
            }
        }
        
        // Méthode pour obtenir les posts masqués
        public function getHiddenPosts() {
            $db = config::getConnexion();
            try {
                $sql = "SELECT p.*, 
                               (SELECT COUNT(*) FROM report_post WHERE post_id = p.post_id) as report_count,
                               (SELECT reason FROM report_post WHERE post_id = p.post_id ORDER BY reported_at DESC LIMIT 1) as last_reason
                        FROM posts p 
                        WHERE p.is_hidden = TRUE 
                        ORDER BY p.created_at DESC";
                
                $query = $db->query($sql);
                return $query->fetchAll(PDO::FETCH_ASSOC);
                
            } catch (Exception $e) {
                error_log("Erreur dans getHiddenPosts: " . $e->getMessage());
                return [];
            }
        }
        
        // Méthode pour obtenir les commentaires masqués
        public function getHiddenComments() {
            $db = config::getConnexion();
            try {
                $sql = "SELECT c.*, 
                               (SELECT COUNT(*) FROM report_comment WHERE comment_id = c.comment_id) as report_count,
                               (SELECT reason FROM report_comment WHERE comment_id = c.comment_id ORDER BY reported_at DESC LIMIT 1) as last_reason,
                               p.title as post_title
                        FROM comments c 
                        LEFT JOIN posts p ON c.post_id = p.post_id
                        WHERE c.is_hidden = TRUE 
                        ORDER BY c.created_at DESC";
                
                $query = $db->query($sql);
                return $query->fetchAll(PDO::FETCH_ASSOC);
                
            } catch (Exception $e) {
                error_log("Erreur dans getHiddenComments: " . $e->getMessage());
                return [];
            }
        }
        
        // Méthode pour obtenir les statistiques des signalements
        public function getReportStats() {
            $db = config::getConnexion();
            try {
                $stats = [];
                
                // Posts masqués
                $sql = "SELECT COUNT(*) as count FROM posts WHERE is_hidden = TRUE";
                $query = $db->query($sql);
                $stats['hidden_posts'] = $query->fetch(PDO::FETCH_ASSOC)['count'];
                
                // Commentaires masqués
                $sql = "SELECT COUNT(*) as count FROM comments WHERE is_hidden = TRUE";
                $query = $db->query($sql);
                $stats['hidden_comments'] = $query->fetch(PDO::FETCH_ASSOC)['count'];
                
                // Signalements de posts
                $sql = "SELECT COUNT(*) as count FROM report_post";
                $query = $db->query($sql);
                $stats['post_reports'] = $query->fetch(PDO::FETCH_ASSOC)['count'];
                
                // Signalements de commentaires
                $sql = "SELECT COUNT(*) as count FROM report_comment";
                $query = $db->query($sql);
                $stats['comment_reports'] = $query->fetch(PDO::FETCH_ASSOC)['count'];
                
                return $stats;
                
            } catch (Exception $e) {
                error_log("Erreur dans getReportStats: " . $e->getMessage());
                return [
                    'hidden_posts' => 0,
                    'hidden_comments' => 0,
                    'post_reports' => 0,
                    'comment_reports' => 0
                ];
            }
        }
        
        // Méthode pour envoyer un email de signalement
        private function sendReportEmail($item, $reason, $details, $type) {
            // Adresse email de l'administrateur
            $admin_email = "admin@festivoforum.com";
            
            // Sujet de l'email
            $subject = "⚠️ Signalement sur Festivo Forum - " . ucfirst($type) . " MASQUÉ";
            
            // Construire le contenu de l'email
            $message = "<h2>Nouveau signalement sur Festivo Forum</h2>";
            $message .= "<p><strong>Type:</strong> " . ucfirst($type) . " (masqué automatiquement)</p>";
            $message .= "<p><strong>Raison:</strong> " . htmlspecialchars($reason) . "</p>";
            
            if ($type == 'post') {
                $message .= "<p><strong>Titre du post:</strong> " . htmlspecialchars($item->getTitle()) . "</p>";
                $message .= "<p><strong>Contenu:</strong> " . nl2br(htmlspecialchars($item->getContent())) . "</p>";
                $message .= "<p><strong>ID du post:</strong> " . $item->getPostId() . "</p>";
                $message .= "<p><strong>Lien pour restaurer:</strong> <a href='http://votredomaine.com/View/BackOffice/dashboard_reports.php?action=restore_post&post_id=" . $item->getPostId() . "'>Restaurer ce post</a></p>";
            } else {
                $message .= "<p><strong>Auteur:</strong> " . htmlspecialchars($item->getAuthor()) . "</p>";
                $message .= "<p><strong>Contenu:</strong> " . nl2br(htmlspecialchars($item->getContent())) . "</p>";
                $message .= "<p><strong>ID du commentaire:</strong> " . $item->getCommentId() . "</p>";
                $message .= "<p><strong>Lien pour restaurer:</strong> <a href='http://votredomaine.com/View/BackOffice/dashboard_reports.php?action=restore_comment&id=" . $item->getCommentId() . "'>Restaurer ce commentaire</a></p>";
            }
            
            if (!empty($details)) {
                $message .= "<p><strong>Détails supplémentaires:</strong><br>" . nl2br(htmlspecialchars($details)) . "</p>";
            }
            
            $message .= "<p><strong>Date du signalement:</strong> " . date('Y-m-d H:i:s') . "</p>";
            $message .= "<p><strong>Action:</strong> Masqué automatiquement par le système</p>";
            $message .= "<hr>";
            $message .= "<p><a href='http://votredomaine.com/View/BackOffice/dashboard_reports.php'>Voir tous les signalements</a></p>";
            
            // En-têtes de l'email
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= 'From: Festivo Forum <noreply@festivoforum.com>' . "\r\n";
            
            // Envoyer l'email
            @mail($admin_email, $subject, $message, $headers);
            
            // Log pour développement
            error_log("EMAIL DE SIGNALEMENT: " . $subject);
        }
        
        // Méthode pour vérifier si un post est masqué
        public function isPostHidden($post_id) {
            $db = config::getConnexion();
            try {
                $sql = "SELECT is_hidden FROM posts WHERE post_id = :post_id";
                $query = $db->prepare($sql);
                $query->execute(['post_id' => $post_id]);
                $result = $query->fetch(PDO::FETCH_ASSOC);
                
                return $result && $result['is_hidden'] == 1;
            } catch (Exception $e) {
                error_log("Erreur dans isPostHidden: " . $e->getMessage());
                return false;
            }
        }
        
        // Méthode pour vérifier si un commentaire est masqué
        public function isCommentHidden($comment_id) {
            $db = config::getConnexion();
            try {
                $sql = "SELECT is_hidden FROM comments WHERE comment_id = :comment_id";
                $query = $db->prepare($sql);
                $query->execute(['comment_id' => $comment_id]);
                $result = $query->fetch(PDO::FETCH_ASSOC);
                
                return $result && $result['is_hidden'] == 1;
            } catch (Exception $e) {
                error_log("Erreur dans isCommentHidden: " . $e->getMessage());
                return false;
            }
        }
    }
}
?>