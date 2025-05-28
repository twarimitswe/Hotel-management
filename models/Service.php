<?php
class Service {
    private $conn;
    private $table_name = "services";

    public $id;
    public $name;
    public $description;
    public $price;
    public $status;
    public $created;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new service
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET
                    name = :name,
                    description = :description,
                    price = :price,
                    status = :status,
                    created = :created";

        $stmt = $this->conn->prepare($query);

        // Sanitize input
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->created = date('Y-m-d H:i:s');

        // Bind values
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":created", $this->created);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Read all services
    public function read() {
        $query = "SELECT * FROM " . $this->table_name . "
                ORDER BY created DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read single service
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . "
                WHERE id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->name = $row['name'];
            $this->description = $row['description'];
            $this->price = $row['price'];
            $this->status = $row['status'];
            $this->created = $row['created'];
            return true;
        }
        return false;
    }

    // Update service
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET
                    name = :name,
                    description = :description,
                    price = :price,
                    status = :status
                WHERE
                    id = :id";

        $stmt = $this->conn->prepare($query);

        // Sanitize input
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind values
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Delete service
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

    // Search services
    public function search($keywords) {
        $query = "SELECT * FROM " . $this->table_name . "
                WHERE
                    name LIKE ? OR
                    description LIKE ?
                ORDER BY
                    created DESC";

        $stmt = $this->conn->prepare($query);

        $keywords = "%{$keywords}%";
        $stmt->bindParam(1, $keywords);
        $stmt->bindParam(2, $keywords);

        $stmt->execute();
        return $stmt;
    }

    // Get active services
    public function getActiveServices() {
        $query = "SELECT * FROM " . $this->table_name . "
                WHERE status = 'active'
                ORDER BY name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Get service bookings
    public function getServiceBookings($booking_id) {
        $query = "SELECT sb.*, s.name, s.price
                FROM service_bookings sb
                LEFT JOIN " . $this->table_name . " s ON sb.service_id = s.id
                WHERE sb.booking_id = ?
                ORDER BY sb.created DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $booking_id);
        $stmt->execute();
        return $stmt;
    }

    // Add service to booking
    public function addToBooking($booking_id, $quantity = 1) {
        $query = "INSERT INTO service_bookings
                SET
                    booking_id = :booking_id,
                    service_id = :service_id,
                    quantity = :quantity,
                    total_price = :total_price,
                    created = :created";

        $stmt = $this->conn->prepare($query);

        $total_price = $this->price * $quantity;
        $created = date('Y-m-d H:i:s');

        // Bind values
        $stmt->bindParam(":booking_id", $booking_id);
        $stmt->bindParam(":service_id", $this->id);
        $stmt->bindParam(":quantity", $quantity);
        $stmt->bindParam(":total_price", $total_price);
        $stmt->bindParam(":created", $created);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Remove service from booking
    public function removeFromBooking($booking_id) {
        $query = "DELETE FROM service_bookings
                WHERE booking_id = ? AND service_id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $booking_id);
        $stmt->bindParam(2, $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Get service statistics
    public function getStatistics() {
        $query = "SELECT 
                    COUNT(*) as total_services,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_services,
                    AVG(price) as average_price,
                    MAX(price) as highest_price,
                    MIN(price) as lowest_price
                FROM " . $this->table_name;
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get popular services
    public function getPopularServices($limit = 5) {
        $query = "SELECT s.*, COUNT(sb.id) as booking_count
                FROM " . $this->table_name . " s
                LEFT JOIN service_bookings sb ON s.id = sb.service_id
                WHERE s.status = 'active'
                GROUP BY s.id
                ORDER BY booking_count DESC
                LIMIT ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }
}
?> 