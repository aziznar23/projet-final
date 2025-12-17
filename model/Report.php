<?php
// Vérifier si la classe Report n'existe pas déjà
if (!class_exists('Report')) {
    class Report {
        private ?int $reportpost_id;
        private ?int $reportcomment_id;
        private int $post_id;
        private int $comment_id;
        private string $reason;
        private ?string $details;
        private string $reported_at;

        // Constructeur pour report_post
        public function __constructReportPost(?int $reportpost_id, int $post_id, string $reason, ?string $details = null) {
            $this->reportpost_id = $reportpost_id;
            $this->post_id = $post_id;
            $this->reason = $reason;
            $this->details = $details;
            $this->reported_at = date('Y-m-d H:i:s');
        }

        // Constructeur pour report_comment
        public function __constructReportComment(?int $reportcomment_id, int $comment_id, string $reason, ?string $details = null) {
            $this->reportcomment_id = $reportcomment_id;
            $this->comment_id = $comment_id;
            $this->reason = $reason;
            $this->details = $details;
            $this->reported_at = date('Y-m-d H:i:s');
        }

        // Getters
        public function getReportPostId(): ?int {
            return $this->reportpost_id;
        }

        public function getReportCommentId(): ?int {
            return $this->reportcomment_id;
        }

        public function getPostId(): int {
            return $this->post_id;
        }

        public function getCommentId(): int {
            return $this->comment_id;
        }

        public function getReason(): string {
            return $this->reason;
        }

        public function getDetails(): ?string {
            return $this->details;
        }

        public function getReportedAt(): string {
            return $this->reported_at;
        }

        // Setters
        public function setReportPostId(?int $reportpost_id): void {
            $this->reportpost_id = $reportpost_id;
        }

        public function setReportCommentId(?int $reportcomment_id): void {
            $this->reportcomment_id = $reportcomment_id;
        }

        public function setPostId(int $post_id): void {
            $this->post_id = $post_id;
        }

        public function setCommentId(int $comment_id): void {
            $this->comment_id = $comment_id;
        }

        public function setReason(string $reason): void {
            $this->reason = $reason;
        }

        public function setDetails(?string $details): void {
            $this->details = $details;
        }

        public function setReportedAt(string $reported_at): void {
            $this->reported_at = $reported_at;
        }
    }
}
?>