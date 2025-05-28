<?php
class Booking {
    private $conn;
    private $table_name = "bookings";

    public $id;
    public $room_id;
    public $guest_name;
    public $guest_email;
    public $guest_phone;
    public $check_in;
    public $check_out;
    public $total_price;
    public $status;
    public $created;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new booking
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET
                    room_id = :room_id,
                    guest_name = :guest_name,
                    guest_email = :guest_email,
                    guest_phone = :guest_phone,
                    check_in = :check_in,
                    check_out = :check_out,
                    total_price = :total_price,
                    status = :status,
                    created = :created";

        $stmt = $this->conn->prepare($query);

        // Sanitize input
        $this->room_id = htmlspecialchars(strip_tags($this->room_id));
        $this->guest_name = htmlspecialchars(strip_tags($this->guest_name));
        $this->guest_email = htmlspecialchars(strip_tags($this->guest_email));
        $this->guest_phone = htmlspecialchars(strip_tags($this->guest_phone));
        $this->check_in = htmlspecialchars(strip_tags($this->check_in));
        $this->check_out = htmlspecialchars(strip_tags($this->check_out));
        $this->total_price = htmlspecialchars(strip_tags($this->total_price));
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->created = date('Y-m-d H:i:s');

        // Bind values
        $stmt->bindParam(":room_id", $this->room_id);
        $stmt->bindParam(":guest_name", $this->guest_name);
        $stmt->bindParam(":guest_email", $this->guest_email);
        $stmt->bindParam(":guest_phone", $this->guest_phone);
        $stmt->bindParam(":check_in", $this->check_in);
        $stmt->bindParam(":check_out", $this->check_out);
        $stmt->bindParam(":total_price", $this->total_price);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":created", $this->created);

        if($stmt->execute()) {
            // Update room status
            $this->updateRoomStatus();
            return true;
        }
        return false;
    }

    // Read all bookings
    public function read() {
        $query = "SELECT b.*, r.room_number, r.room_type 
                FROM " . $this->table_name . " b
                LEFT JOIN rooms r ON b.room_id = r.id
                ORDER BY b.created DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read single booking
    public function readOne() {
        $query = "SELECT b.*, r.room_number, r.room_type 
                FROM " . $this->table_name . " b
                LEFT JOIN rooms r ON b.room_id = r.id
                WHERE b.id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->room_id = $row['room_id'];
            $this->guest_name = $row['guest_name'];
            $this->guest_email = $row['guest_email'];
            $this->guest_phone = $row['guest_phone'];
            $this->check_in = $row['check_in'];
            $this->check_out = $row['check_out'];
            $this->total_price = $row['total_price'];
            $this->status = $row['status'];
            $this->created = $row['created'];
            return true;
        }
        return false;
    }

    // Update booking
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET
                    room_id = :room_id,
                    guest_name = :guest_name,
                    guest_email = :guest_email,
                    guest_phone = :guest_phone,
                    check_in = :check_in,
                    check_out = :check_out,
                    total_price = :total_price,
                    status = :status
                WHERE
                    id = :id";

        $stmt = $this->conn->prepare($query);

        // Sanitize input
        $this->room_id = htmlspecialchars(strip_tags($this->room_id));
        $this->guest_name = htmlspecialchars(strip_tags($this->guest_name));
        $this->guest_email = htmlspecialchars(strip_tags($this->guest_email));
        $this->guest_phone = htmlspecialchars(strip_tags($this->guest_phone));
        $this->check_in = htmlspecialchars(strip_tags($this->check_in));
        $this->check_out = htmlspecialchars(strip_tags($this->check_out));
        $this->total_price = htmlspecialchars(strip_tags($this->total_price));
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind values
        $stmt->bindParam(":room_id", $this->room_id);
        $stmt->bindParam(":guest_name", $this->guest_name);
        $stmt->bindParam(":guest_email", $this->guest_email);
        $stmt->bindParam(":guest_phone", $this->guest_phone);
        $stmt->bindParam(":check_in", $this->check_in);
        $stmt->bindParam(":check_out", $this->check_out);
        $stmt->bindParam(":total_price", $this->total_price);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            // Update room status
            $this->updateRoomStatus();
            return true;
        }
        return false;
    }

    // Delete booking
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            // Update room status
            $this->updateRoomStatus();
            return true;
        }
        return false;
    }

    // Search bookings
    public function search($keywords) {
        $query = "SELECT b.*, r.room_number, r.room_type 
                FROM " . $this->table_name . " b
                LEFT JOIN rooms r ON b.room_id = r.id
                WHERE
                    b.guest_name LIKE ? OR
                    b.guest_email LIKE ? OR
                    r.room_number LIKE ?
                ORDER BY
                    b.created DESC";

        $stmt = $this->conn->prepare($query);

        $keywords = "%{$keywords}%";
        $stmt->bindParam(1, $keywords);
        $stmt->bindParam(2, $keywords);
        $stmt->bindParam(3, $keywords);

        $stmt->execute();
        return $stmt;
    }

    // Get bookings by date range
    public function getBookingsByDateRange($start_date, $end_date) {
        $query = "SELECT b.*, r.room_number, r.room_type 
                FROM " . $this->table_name . " b
                LEFT JOIN rooms r ON b.room_id = r.id
                WHERE
                    (b.check_in BETWEEN ? AND ?) OR
                    (b.check_out BETWEEN ? AND ?)
                ORDER BY
                    b.check_in ASC";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(1, $start_date);
        $stmt->bindParam(2, $end_date);
        $stmt->bindParam(3, $start_date);
        $stmt->bindParam(4, $end_date);

        $stmt->execute();
        return $stmt;
    }

    // Update room status based on booking
    private function updateRoomStatus() {
        $query = "UPDATE rooms 
                SET status = CASE 
                    WHEN EXISTS (
                        SELECT 1 FROM " . $this->table_name . "
                        WHERE room_id = rooms.id 
                        AND status = 'confirmed'
                        AND check_in <= CURDATE()
                        AND check_out >= CURDATE()
                    ) THEN 'occupied'
                    ELSE 'available'
                END";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
    }

    // Check room availability
    public function checkAvailability($room_id, $check_in, $check_out) {
        $query = "SELECT COUNT(*) as count 
                FROM " . $this->table_name . "
                WHERE room_id = ?
                AND status = 'confirmed'
                AND (
                    (check_in <= ? AND check_out >= ?) OR
                    (check_in <= ? AND check_out >= ?) OR
                    (check_in >= ? AND check_out <= ?)
                )";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(1, $room_id);
        $stmt->bindParam(2, $check_in);
        $stmt->bindParam(3, $check_in);
        $stmt->bindParam(4, $check_out);
        $stmt->bindParam(5, $check_out);
        $stmt->bindParam(6, $check_in);
        $stmt->bindParam(7, $check_out);

        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row['count'] == 0;
    }
}
?> 