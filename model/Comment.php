<?php
// Comment.php
class Comment {
    private $comment_id;
    private $post_id;
    private $author;
    private $content;
    private $created_at;
    private $parent_comment_id;
    private $is_hidden;
    
    // Constructeur
    public function __construct() {
        $this->is_hidden = false;
    }
    
    // Getters et Setters
    public function getCommentId() {
        return $this->comment_id;
    }
    
    public function setCommentId($comment_id) {
        $this->comment_id = $comment_id;
        return $this;
    }
    
    public function getPostId() {
        return $this->post_id;
    }
    
    public function setPostId($post_id) {
        $this->post_id = $post_id;
        return $this;
    }
    
    public function getAuthor() {
        return $this->author;
    }
    
    public function setAuthor($author) {
        $this->author = $author;
        return $this;
    }
    
    public function getContent() {
        return $this->content;
    }
    
    public function setContent($content) {
        $this->content = $content;
        return $this;
    }
    
    public function getCreatedAt() {
        return $this->created_at;
    }
    
    public function setCreatedAt($created_at) {
        $this->created_at = $created_at;
        return $this;
    }
    
    public function getParentCommentId() {
        return $this->parent_comment_id;
    }
    
    public function setParentCommentId($parent_comment_id) {
        $this->parent_comment_id = $parent_comment_id;
        return $this;
    }
    
    public function getIsHidden() {
        return $this->is_hidden;
    }
    
    public function setIsHidden($is_hidden) {
        $this->is_hidden = $is_hidden;
        return $this;
    }
}
?>