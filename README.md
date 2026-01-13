# Location-Based Login System

A PHP-based secure login system with geolocation verification that restricts user access based on their physical location.

## Features

- **Geolocation Verification**: Uses browser Geolocation API to verify user location
- **Location-Based Access Control**: Only allows login within configured radius
- **Login/Logout Tracking**: Records all login and logout activities with timestamps
- **Admin Dashboard**: View comprehensive login logs and statistics
- **Session Management**: Secure session handling with PHP
- **Real-time Location Status**: Visual feedback on location verification

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- WAMP/XAMPP/LAMP server
- Modern web browser with Geolocation API support

## Installation

1. **Clone the repository**
   ```bash
   git clone <your-repo-url>
   cd login_ip
   ```

2. **Database Setup**
   - Create a MySQL database named `login_info`
   - Import the SQL file to create required tables:
     ```bash
     mysql -u root -p login_info < create_login_logs_table.sql
     ```
   - Create the users table manually:
     ```sql
     CREATE TABLE login_info (
       email VARCHAR(255) PRIMARY KEY,
       pass VARCHAR(255) NOT NULL,
       location_data TEXT
     );
     ```

3. **Configure Database Connection**
   - Copy `db_connect.php.example` to `db_connect.php` (if provided)
   - Or create `db_connect.php` with your credentials:
     ```php
     <?php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     define('DB_NAME', 'login_info');
     
     $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
     if ($conn->connect_error) {
         die("Connection failed: " . $conn->connect_error);
     }
     $conn->set_charset("utf8");
     return $conn;
     ?>
     ```

4. **Configure Allowed Location**
   - Edit `login.php` lines 6-8:
     ```php
     define('ALLOWED_LATITUDE', 43.716126);  // Your latitude
     define('ALLOWED_LONGITUDE', -79.783623); // Your longitude
     define('ALLOWED_RADIUS_KM', 2); // Allowed radius
     ```

## Usage

### User Login
- Access: `http://localhost/login_ip/login.php`
- Allow location access when prompted
- Enter email and password
- System verifies location and credentials

### Admin Dashboard
- Access: `http://localhost/login_ip/admin.php`
- Default credentials:
  - Username: `admin`
  - Password: `admin123` (CHANGE THIS!)
- View login/logout logs, active users, and statistics

### Mobile Access
- Ensure your mobile device is on the same network
- Access via: `http://[YOUR_IP]/login_ip/login.php`
- Replace `[YOUR_IP]` with your computer's local IP

## Database Structure

### `login_info` table
- `email` (VARCHAR) - User email
- `pass` (VARCHAR) - User password
- `location_data` (TEXT) - Latest location data

### `login_logs` table
- `id` (INT) - Log ID
- `email` (VARCHAR) - User email
- `login_time` (DATETIME) - Login timestamp
- `logout_time` (DATETIME) - Logout timestamp
- `latitude` (DECIMAL) - Login location latitude
- `longitude` (DECIMAL) - Login location longitude

## Security Notes

⚠️ **Important**: This is a demonstration project. For production use:
- Use password hashing (currently disabled for demo)
- Implement HTTPS
- Add CSRF protection
- Sanitize all user inputs
- Use environment variables for credentials
- Implement rate limiting
- Add two-factor authentication

## File Structure

```
login_ip/
├── login.php              # Login page with location verification
├── logout.php             # Logout handler
├── dashboard.php          # User dashboard
├── admin.php              # Admin dashboard with logs
├── db_connect.php         # Database connection (not in repo)
├── create_login_logs_table.sql  # SQL schema
├── .gitignore            # Git ignore file
└── README.md             # This file
```

## Technologies Used

- PHP (Backend)
- MySQL (Database)
- HTML5/CSS3 (Frontend)
- JavaScript (Geolocation API)
- Browser Geolocation API

## Contributing

Feel free to submit issues and pull requests.

## License

This project is open source and available under the MIT License.

## Author

Created on January 12, 2026
