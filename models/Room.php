<?php
class Room {
    private $conn;
    private $table_name = "rooms";

    public $id;
    public $room_number;
    public $room_type;
    public $price;
    public $capacity;
    public $description;
    public $status;
    public $created;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new room
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET
                    room_number = :room_number,
                    room_type = :room_type,
                    price = :price,
                    capacity = :capacity,
                    description = :description,
                    status = :status,
                    created = :created";

        $stmt = $this->conn->prepare($query);

        // Sanitize input
        $this->room_number = htmlspecialchars(strip_tags($this->room_number));
        $this->room_type = htmlspecialchars(strip_tags($this->room_type));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->capacity = htmlspecialchars(strip_tags($this->capacity));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->created = date('Y-m-d H:i:s');

        // Bind values
        $stmt->bindParam(":room_number", $this->room_number);
        $stmt->bindParam(":room_type", $this->room_type);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":capacity", $this->capacity);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":created", $this->created);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Read all rooms
    public function read() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY room_number";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read single room
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->room_number = $row['room_number'];
            $this->room_type = $row['room_type'];
            $this->price = $row['price'];
            $this->capacity = $row['capacity'];
            $this->description = $row['description'];
            $this->status = $row['status'];
            $this->created = $row['created'];
            return true;
        }
        return false;
    }

    // Update room
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET
                    room_number = :room_number,
                    room_type = :room_type,
                    price = :price,
                    capacity = :capacity,
                    description = :description,
                    status = :status
                WHERE
                    id = :id";

        $stmt = $this->conn->prepare($query);

        // Sanitize input
        $this->room_number = htmlspecialchars(strip_tags($this->room_number));
        $this->room_type = htmlspecialchars(strip_tags($this->room_type));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->capacity = htmlspecialchars(strip_tags($this->capacity));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind values
        $stmt->bindParam(":room_number", $this->room_number);
        $stmt->bindParam(":room_type", $this->room_type);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":capacity", $this->capacity);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Delete room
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

    // Search rooms
    public function search($keywords) {
        $query = "SELECT * FROM " . $this->table_name . "
                WHERE
                    room_number LIKE ? OR
                    room_type LIKE ? OR
                    description LIKE ?
                ORDER BY
                    room_number";

        $stmt = $this->conn->prepare($query);

        $keywords = "%{$keywords}%";
        $stmt->bindParam(1, $keywords);
        $stmt->bindParam(2, $keywords);
        $stmt->bindParam(3, $keywords);

        $stmt->execute();
        return $stmt;
    }

    // Get available rooms
    public function getAvailableRooms() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE status = 'available' ORDER BY room_number";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}
?> 