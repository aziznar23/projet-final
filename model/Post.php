<?php
// Post.php
class Post {
    private $post_id;
    private $title;
    private $content;
    private $image_url;
    private $created_at;
    private $rating;
    private $rating_count;
    private $is_hidden;
    private $likes_count;
    private $dislikes_count;
    
    // Constructeur vide
    public function __construct() {
        // Initialiser avec des valeurs par défaut
        $this->rating = 0;
        $this->rating_count = 0;
        $this->is_hidden = false;
        $this->likes_count = 0;
        $this->dislikes_count = 0;
    }
    
    // Getters et Setters
    public function getPostId() {
        return $this->post_id;
    }
    
    public function setPostId($post_id) {
        $this->post_id = $post_id;
        return $this;
    }
    
    public function getTitle() {
        return $this->title;
    }
    
    public function setTitle($title) {
        $this->title = $title;
        return $this;
    }
    
    public function getContent() {
        return $this->content;
    }
    
    public function setContent($content) {
        $this->content = $content;
        return $this;
    }

    public function getImageUrl() {
        return $this->image_url;
    }

    public function setImageUrl($image_url) {
        $this->image_url = $image_url;
        return $this;
    }
    
    public function getCreatedAt() {
        return $this->created_at;
    }
    
    public function setCreatedAt($created_at) {
        $this->created_at = $created_at;
        return $this;
    }
    
    public function getRating() {
        return $this->rating;
    }
    
    public function setRating($rating) {
        $this->rating = $rating;
        return $this;
    }
    
    public function getRatingCount() {
        return $this->rating_count;
    }
    
    public function setRatingCount($rating_count) {
        $this->rating_count = $rating_count;
        return $this;
    }
    
    public function getIsHidden() {
        return $this->is_hidden;
    }
    
    public function setIsHidden($is_hidden) {
        $this->is_hidden = $is_hidden;
        return $this;
    }
    
    public function getLikesCount() {
        return $this->likes_count;
    }
    
    public function setLikesCount($likes_count) {
        $this->likes_count = $likes_count;
        return $this;
    }
    
    public function getDislikesCount() {
        return $this->dislikes_count;
    }
    
    public function setDislikesCount($dislikes_count) {
        $this->dislikes_count = $dislikes_count;
        return $this;
    }
}
?>