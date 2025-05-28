<?php
class Payment {
    private $conn;
    private $table_name = "payments";

    public $id;
    public $booking_id;
    public $amount;
    public $payment_method;
    public $status;
    public $transaction_id;
    public $created;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new payment
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET
                    booking_id = :booking_id,
                    amount = :amount,
                    payment_method = :payment_method,
                    status = :status,
                    transaction_id = :transaction_id,
                    created = :created";

        $stmt = $this->conn->prepare($query);

        // Sanitize input
        $this->booking_id = htmlspecialchars(strip_tags($this->booking_id));
        $this->amount = htmlspecialchars(strip_tags($this->amount));
        $this->payment_method = htmlspecialchars(strip_tags($this->payment_method));
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->transaction_id = htmlspecialchars(strip_tags($this->transaction_id));
        $this->created = date('Y-m-d H:i:s');

        // Bind values
        $stmt->bindParam(":booking_id", $this->booking_id);
        $stmt->bindParam(":amount", $this->amount);
        $stmt->bindParam(":payment_method", $this->payment_method);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":transaction_id", $this->transaction_id);
        $stmt->bindParam(":created", $this->created);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Read all payments
    public function read() {
        $query = "SELECT p.*, b.guest_name, b.guest_email
                FROM " . $this->table_name . " p
                LEFT JOIN bookings b ON p.booking_id = b.id
                ORDER BY p.created DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read single payment
    public function readOne() {
        $query = "SELECT p.*, b.guest_name, b.guest_email
                FROM " . $this->table_name . " p
                LEFT JOIN bookings b ON p.booking_id = b.id
                WHERE p.id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->booking_id = $row['booking_id'];
            $this->amount = $row['amount'];
            $this->payment_method = $row['payment_method'];
            $this->status = $row['status'];
            $this->transaction_id = $row['transaction_id'];
            $this->created = $row['created'];
            return true;
        }
        return false;
    }

    // Update payment
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET
                    amount = :amount,
                    payment_method = :payment_method,
                    status = :status,
                    transaction_id = :transaction_id
                WHERE
                    id = :id";

        $stmt = $this->conn->prepare($query);

        // Sanitize input
        $this->amount = htmlspecialchars(strip_tags($this->amount));
        $this->payment_method = htmlspecialchars(strip_tags($this->payment_method));
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->transaction_id = htmlspecialchars(strip_tags($this->transaction_id));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind values
        $stmt->bindParam(":amount", $this->amount);
        $stmt->bindParam(":payment_method", $this->payment_method);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":transaction_id", $this->transaction_id);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Delete payment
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

    // Search payments
    public function search($keywords) {
        $query = "SELECT p.*, b.guest_name, b.guest_email
                FROM " . $this->table_name . " p
                LEFT JOIN bookings b ON p.booking_id = b.id
                WHERE
                    p.transaction_id LIKE ? OR
                    b.guest_name LIKE ? OR
                    b.guest_email LIKE ?
                ORDER BY
                    p.created DESC";

        $stmt = $this->conn->prepare($query);

        $keywords = "%{$keywords}%";
        $stmt->bindParam(1, $keywords);
        $stmt->bindParam(2, $keywords);
        $stmt->bindParam(3, $keywords);

        $stmt->execute();
        return $stmt;
    }

    // Get payments by booking
    public function getPaymentsByBooking($booking_id) {
        $query = "SELECT * FROM " . $this->table_name . "
                WHERE booking_id = ?
                ORDER BY created DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $booking_id);
        $stmt->execute();
        return $stmt;
    }

    // Get payment statistics
    public function getStatistics() {
        $query = "SELECT 
                    COUNT(*) as total_payments,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_payments,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_payments,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_payments,
                    SUM(CASE WHEN status = 'refunded' THEN 1 ELSE 0 END) as refunded_payments,
                    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_revenue,
                    AVG(CASE WHEN status = 'completed' THEN amount ELSE NULL END) as average_payment
                FROM " . $this->table_name;
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get payments by date range
    public function getPaymentsByDateRange($start_date, $end_date) {
        $query = "SELECT p.*, b.guest_name, b.guest_email
                FROM " . $this->table_name . " p
                LEFT JOIN bookings b ON p.booking_id = b.id
                WHERE p.created BETWEEN ? AND ?
                ORDER BY p.created DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $start_date);
        $stmt->bindParam(2, $end_date);
        $stmt->execute();
        return $stmt;
    }

    // Get payment methods statistics
    public function getPaymentMethodsStatistics() {
        $query = "SELECT 
                    payment_method,
                    COUNT(*) as count,
                    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_amount
                FROM " . $this->table_name . "
                GROUP BY payment_method
                ORDER BY count DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Process payment
    public function processPayment($payment_data) {
        // Validate payment data
        if (!isset($payment_data['amount']) || !isset($payment_data['payment_method'])) {
            return false;
        }

        // Set payment properties
        $this->amount = $payment_data['amount'];
        $this->payment_method = $payment_data['payment_method'];
        $this->status = 'pending';
        $this->transaction_id = generateToken(16);

        // Create payment record
        if ($this->create()) {
            // Here you would integrate with actual payment gateway
            // For demonstration, we'll simulate a successful payment
            $this->status = 'completed';
            return $this->update();
        }

        return false;
    }

    // Process refund
    public function processRefund() {
        if ($this->status !== 'completed') {
            return false;
        }

        $this->status = 'refunded';
        return $this->update();
    }
}
?> 