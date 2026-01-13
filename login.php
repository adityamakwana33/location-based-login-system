<?php
// Include database connection
$conn = include 'db_connect.php';

// Define allowed location coordinates (latitude, longitude)
define('ALLOWED_LATITUDE', 43.7161259);  // Example: New York City
define('ALLOWED_LONGITUDE', -79.7836232);
define('ALLOWED_RADIUS_KM', 2); // Allowed radius in kilometers

// Function to calculate distance between two coordinates using Haversine formula
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // Earth's radius in kilometers
    
    $latDiff = deg2rad($lat2 - $lat1);
    $lonDiff = deg2rad($lon2 - $lon1);
    
    $a = sin($latDiff / 2) * sin($latDiff / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($lonDiff / 2) * sin($lonDiff / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distance = $earthRadius * $c;
    
    return $distance;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Form</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .submit-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }

        .error {
            background-color: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .success {
            background-color: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }

        .location-status {
            text-align: center;
            margin-bottom: 20px;
            font-size: 14px;
            color: #666;
        }

        .location-status.checking {
            color: #667eea;
        }

        .location-status.error {
            color: #c33;
        }

        .location-status.success {
            color: #3c3;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $latitude = $_POST['latitude'] ?? '';
            $longitude = $_POST['longitude'] ?? '';
            
            // Basic validation
            if (empty($email) || empty($password)) {
                echo '<div class="message error">Please fill in all fields.</div>';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo '<div class="message error">Please enter a valid email address.</div>';
            } elseif (empty($latitude) || empty($longitude)) {
                echo '<div class="message error">Location verification required. Please enable location access.</div>';
            } else {
                // Verify location
                $distance = calculateDistance(
                    $latitude, 
                    $longitude, 
                    ALLOWED_LATITUDE, 
                    ALLOWED_LONGITUDE
                );
                
                if ($distance > ALLOWED_RADIUS_KM) {
                    echo '<div class="message error">Login denied. You must be within the allowed location to login. (Distance: ' . round($distance, 2) . ' km)</div>';
                } else {
                    // Location verified successfully - now check credentials
                    $email = $conn->real_escape_string($email);
                    
                    // Query to fetch user from database
                    $sql = "SELECT email, pass, location_data FROM login_info WHERE email = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $user = $result->fetch_assoc();
                        
                        // Verify password (direct comparison)
                        if ($password === $user['pass']) {
                            // Password correct - update location data
                            $locationData = json_encode([
                                'latitude' => $latitude,
                                'longitude' => $longitude,
                                'login_time' => date('Y-m-d H:i:s')
                            ]);
                            
                            $updateSql = "UPDATE login_info SET location_data = ? WHERE email = ?";
                            $updateStmt = $conn->prepare($updateSql);
                            $updateStmt->bind_param("ss", $locationData, $email);
                            $updateStmt->execute();
                            
                            // Insert login log
                            $loginTime = date('Y-m-d H:i:s');
                            $logSql = "INSERT INTO login_logs (email, login_time, latitude, longitude) VALUES (?, ?, ?, ?)";
                            $logStmt = $conn->prepare($logSql);
                            $logStmt->bind_param("ssdd", $email, $loginTime, $latitude, $longitude);
                            $logStmt->execute();
                            $logStmt->close();
                            
                            // Start session
                            session_start();
                            $_SESSION['user_email'] = $email;
                            $_SESSION['login_id'] = $conn->insert_id; // Store login log ID for logout
                            
                            // Successful login
                            echo '<div class="message success">Login successful! Welcome back. (Distance: ' . round($distance, 2) . ' km)</div>';
                            echo '<script>setTimeout(function(){ window.location.href = "dashboard.php"; }, 2000);</script>';
                            
                            // Uncomment to redirect immediately
                            // header("Location: dashboard.php");
                            // exit();
                        } else {
                            echo '<div class="message error">Invalid password.</div>';
                        }
                    } else {
                        echo '<div class="message error">No account found with this email address.</div>';
                    }
                    
                    $stmt->close();
                }
            }
        }
        ?>
        
        <form method="POST" action="" id="loginForm">
            <div class="location-status" id="locationStatus">
                <span>📍 Checking location...</span>
            </div>

            <input type="hidden" id="latitude" name="latitude">
            <input type="hidden" id="longitude" name="longitude">
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            
            <button type="submit" class="submit-btn" id="submitBtn" disabled>Login</button>
        </form>
    </div>

    <script>
        const locationStatus = document.getElementById('locationStatus');
        const submitBtn = document.getElementById('submitBtn');
        const latitudeInput = document.getElementById('latitude');
        const longitudeInput = document.getElementById('longitude');

        // Get user's geolocation
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    // Success - got location
                    latitudeInput.value = position.coords.latitude;
                    longitudeInput.value = position.coords.longitude;
                    
                    locationStatus.className = 'location-status success';
                    locationStatus.innerHTML = '✓ Location verified';
                    submitBtn.disabled = false;
                },
                function(error) {
                    // Error getting location
                    let errorMessage = '';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMessage = '✗ Location access denied. Please enable location to login.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMessage = '✗ Location information unavailable.';
                            break;
                        case error.TIMEOUT:
                            errorMessage = '✗ Location request timed out.';
                            break;
                        default:
                            errorMessage = '✗ An unknown error occurred.';
                    }
                    
                    locationStatus.className = 'location-status error';
                    locationStatus.innerHTML = errorMessage;
                    submitBtn.disabled = true;
                },
                {
                    enableHighAccuracy: true,
                    timeout: 5000,
                    maximumAge: 0
                }
            );
        } else {
            locationStatus.className = 'location-status error';
            locationStatus.innerHTML = '✗ Geolocation is not supported by your browser.';
            submitBtn.disabled = true;
        }

        // Prevent form submission without location
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            if (!latitudeInput.value || !longitudeInput.value) {
                e.preventDefault();
                alert('Location verification is required to login.');
            }
        });
    </script>
</body>
</html>
