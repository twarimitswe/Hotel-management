<?php
// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'hotel_management';

// Create database connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// API Endpoints
header('Content-Type: application/json');

// Get all rooms
function getRooms() {
    global $conn;
    $sql = "SELECT * FROM rooms";
    $result = $conn->query($sql);
    $rooms = array();
    
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $rooms[] = $row;
        }
    }
    return json_encode($rooms);
}

// Get room by ID
function getRoomById($id) {
    global $conn;
    $sql = "SELECT * FROM rooms WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return json_encode($result->fetch_assoc());
}

// Book a room
function bookRoom($room_id, $user_id, $check_in, $check_out) {
    global $conn;
    $sql = "INSERT INTO bookings (room_id, user_id, check_in, check_out) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiss", $room_id, $user_id, $check_in, $check_out);
    
    if ($stmt->execute()) {
        return json_encode(["status" => "success", "message" => "Room booked successfully"]);
    }
    return json_encode(["status" => "error", "message" => "Booking failed"]);
}

// Get all amenities
function getAmenities() {
    global $conn;
    $sql = "SELECT * FROM amenities";
    $result = $conn->query($sql);
    $amenities = array();
    
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $amenities[] = $row;
        }
    }
    return json_encode($amenities);
}

// Handle API requests
$request_method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];

// Simple routing
switch($request_method) {
    case 'GET':
        if (strpos($request_uri, '/api/rooms') !== false) {
            if (isset($_GET['id'])) {
                echo getRoomById($_GET['id']);
            } else {
                echo getRooms();
            }
        } elseif (strpos($request_uri, '/api/amenities') !== false) {
            echo getAmenities();
        }
        break;
        
    case 'POST':
        if (strpos($request_uri, '/api/book') !== false) {
            $data = json_decode(file_get_contents('php://input'), true);
            echo bookRoom(
                $data['room_id'],
                $data['user_id'],
                $data['check_in'],
                $data['check_out']
            );
        }
        break;
}

// Close database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luxury Hotel Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body data-theme="light">
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <!-- Hero Section -->
        <section class="hero-section text-white">
            <div class="container">
                <div class="row">
                    <div class="col-lg-8">
                        <h1 class="display-3 fw-bold mb-4">Welcome to Luxury Living</h1>
                        <p class="lead mb-4 fw-semibold">
                            Experience unparalleled comfort and elegance in our world-class hotel.
                        </p>
                        <a href="#rooms" class="btn btn-primary btn-lg fw-semibold">Book Now</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Rooms Section -->
        <section id="rooms" class="py-5">
            <div class="container">
                <h2 class="text-center mb-5 fw-semibold">Our Rooms</h2>
                <div class="row g-4" id="rooms-container">
                    <!-- Rooms will be loaded dynamically via JavaScript -->
                </div>
            </div>
        </section>

        <!-- Amenities Section -->
        <section id="amenities" class="py-5">
            <div class="container">
                <h2 class="text-center mb-5 fw-semibold">Hotel Amenities</h2>
                <div class="row g-4" id="amenities-container">
                    <!-- Amenities will be loaded dynamically via JavaScript -->
                </div>
            </div>
        </section>
    </div>

    <script>
    // JavaScript for API interactions
    async function fetchRooms() {
        try {
            const response = await fetch('/api/rooms');
            const rooms = await response.json();
            displayRooms(rooms);
        } catch (error) {
            console.error('Error fetching rooms:', error);
        }
    }

    async function fetchAmenities() {
        try {
            const response = await fetch('/api/amenities');
            const amenities = await response.json();
            displayAmenities(amenities);
        } catch (error) {
            console.error('Error fetching amenities:', error);
        }
    }

    function displayRooms(rooms) {
        const container = document.getElementById('rooms-container');
        container.innerHTML = rooms.map(room => `
            <div class="col-md-4">
                <div class="room-card shadow rounded-4 overflow-hidden">
                    <div class="mirror-effect">
                        <img src="${room.image_url}" class="card-img-top" alt="${room.name}" />
                    </div>
                    <div class="card-body p-4">
                        <h5 class="card-title">${room.name}</h5>
                        <p class="card-text">${room.description}</p>
                        <p class="text-primary fw-bold">$${room.price}/night</p>
                        <a href="#" class="btn btn-primary" onclick="bookRoom(${room.id})">Book Now</a>
                    </div>
                </div>
            </div>
        `).join('');
    }

    function displayAmenities(amenities) {
        const container = document.getElementById('amenities-container');
        container.innerHTML = amenities.map(amenity => `
            <div class="col-md-3">
                <div class="text-center">
                    <i class="${amenity.icon} fa-3x mb-3 text-primary"></i>
                    <h4>${amenity.name}</h4>
                    <p>${amenity.description}</p>
                </div>
            </div>
        `).join('');
    }

    async function bookRoom(roomId) {
        try {
            const bookingData = {
                room_id: roomId,
                user_id: getCurrentUserId(),
                check_in: document.getElementById('check-in').value,
                check_out: document.getElementById('check-out').value
            };
            
            const response = await fetch('/api/book', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(bookingData)
            });
            
            const result = await response.json();
            if (result.status === 'success') {
                alert('Room booked successfully!');
            } else {
                alert('Booking failed. Please try again.');
            }
        } catch (error) {
            console.error('Error booking room:', error);
        }
    }

    // Initialize the page
    document.addEventListener('DOMContentLoaded', () => {
        fetchRooms();
        fetchAmenities();
    });
    </script>
</body>
</html> 