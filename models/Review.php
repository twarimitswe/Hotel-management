<?php
class Review {
    private $conn;
    private $table_name = "reviews";

    public $id;
    public $booking_id;
    public $rating;
    public $comment;
    public $created;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new review
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET
                    booking_id = :booking_id,
                    rating = :rating,
                    comment = :comment,
                    created = :created";

        $stmt = $this->conn->prepare($query);

        // Sanitize input
        $this->booking_id = htmlspecialchars(strip_tags($this->booking_id));
        $this->rating = htmlspecialchars(strip_tags($this->rating));
        $this->comment = htmlspecialchars(strip_tags($this->comment));
        $this->created = date('Y-m-d H:i:s');

        // Validate rating
        if ($this->rating < 1 || $this->rating > 5) {
            return false;
        }

        // Bind values
        $stmt->bindParam(":booking_id", $this->booking_id);
        $stmt->bindParam(":rating", $this->rating);
        $stmt->bindParam(":comment", $this->comment);
        $stmt->bindParam(":created", $this->created);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Read all reviews
    public function read() {
        $query = "SELECT r.*, b.guest_name, b.guest_email
                FROM " . $this->table_name . " r
                LEFT JOIN bookings b ON r.booking_id = b.id
                ORDER BY r.created DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read single review
    public function readOne() {
        $query = "SELECT r.*, b.guest_name, b.guest_email
                FROM " . $this->table_name . " r
                LEFT JOIN bookings b ON r.booking_id = b.id
                WHERE r.id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->booking_id = $row['booking_id'];
            $this->rating = $row['rating'];
            $this->comment = $row['comment'];
            $this->created = $row['created'];
            return true;
        }
        return false;
    }

    // Update review
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET
                    rating = :rating,
                    comment = :comment
                WHERE
                    id = :id";

        $stmt = $this->conn->prepare($query);

        // Sanitize input
        $this->rating = htmlspecialchars(strip_tags($this->rating));
        $this->comment = htmlspecialchars(strip_tags($this->comment));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Validate rating
        if ($this->rating < 1 || $this->rating > 5) {
            return false;
        }

        // Bind values
        $stmt->bindParam(":rating", $this->rating);
        $stmt->bindParam(":comment", $this->comment);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Delete review
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Search reviews
    public function search($keywords) {
        $query = "SELECT r.*, b.guest_name, b.guest_email
                FROM " . $this->table_name . " r
                LEFT JOIN bookings b ON r.booking_id = b.id
                WHERE
                    r.comment LIKE ? OR
                    b.guest_name LIKE ? OR
                    b.guest_email LIKE ?
                ORDER BY
                    r.created DESC";

        $stmt = $this->conn->prepare($query);

        $keywords = "%{$keywords}%";
        $stmt->bindParam(1, $keywords);
        $stmt->bindParam(2, $keywords);
        $stmt->bindParam(3, $keywords);

        $stmt->execute();
        return $stmt;
    }

    // Get reviews by booking
    public function getReviewsByBooking($booking_id) {
        $query = "SELECT * FROM " . $this->table_name . "
                WHERE booking_id = ?
                ORDER BY created DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $booking_id);
        $stmt->execute();
        return $stmt;
    }

    // Get review statistics
    public function getStatistics() {
        $query = "SELECT 
                    COUNT(*) as total_reviews,
                    AVG(rating) as average_rating,
                    COUNT(CASE WHEN rating = 5 THEN 1 END) as five_star,
                    COUNT(CASE WHEN rating = 4 THEN 1 END) as four_star,
                    COUNT(CASE WHEN rating = 3 THEN 1 END) as three_star,
                    COUNT(CASE WHEN rating = 2 THEN 1 END) as two_star,
                    COUNT(CASE WHEN rating = 1 THEN 1 END) as one_star
                FROM " . $this->table_name;
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get recent reviews
    public function getRecentReviews($limit = 5) {
        $query = "SELECT r.*, b.guest_name, b.guest_email
                FROM " . $this->table_name . " r
                LEFT JOIN bookings b ON r.booking_id = b.id
                ORDER BY r.created DESC
                LIMIT ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    // Get reviews by rating
    public function getReviewsByRating($rating) {
        $query = "SELECT r.*, b.guest_name, b.guest_email
                FROM " . $this->table_name . " r
                LEFT JOIN bookings b ON r.booking_id = b.id
                WHERE r.rating = ?
                ORDER BY r.created DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $rating);
        $stmt->execute();
        return $stmt;
    }

    // Get reviews by date range
    public function getReviewsByDateRange($start_date, $end_date) {
        $query = "SELECT r.*, b.guest_name, b.guest_email
                FROM " . $this->table_name . " r
                LEFT JOIN bookings b ON r.booking_id = b.id
                WHERE r.created BETWEEN ? AND ?
                ORDER BY r.created DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $start_date);
        $stmt->bindParam(2, $end_date);
        $stmt->execute();
        return $stmt;
    }

    // Check if booking has review
    public function hasReview($booking_id) {
        $query = "SELECT id FROM " . $this->table_name . "
                WHERE booking_id = ? LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $booking_id);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
?> 