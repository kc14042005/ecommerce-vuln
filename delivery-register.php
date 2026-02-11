<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

$pdo = get_db_connection();
$errors = [];
$success = '';

// VULNERABILITY: No CSRF protection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('user','admin','manager','deliverboy','seller') NOT NULL DEFAULT 'user'");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN delivery_area VARCHAR(100) NULL");
    } catch (Exception $e) {}
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN plain_password VARCHAR(255) NULL");
    } catch (Exception $e) {}

    $username = trim($_POST['username'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $deliveryArea = trim($_POST['delivery_area'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');
    
    // Basic validation
    if (empty($username)) $errors[] = 'Username is required.';
    if (empty($name)) $errors[] = 'Full name is required.';
    if (empty($email)) $errors[] = 'Email is required.';
    if (empty($password)) $errors[] = 'Password is required.';
    if ($password !== $confirmPassword) $errors[] = 'Passwords do not match.';
    if (empty($phone)) $errors[] = 'Phone number is required.';
    if (empty($deliveryArea)) $errors[] = 'Delivery area is required.';
    if (empty($city)) $errors[] = 'City is required.';
    
    // Auto-unique username/email if they already exist
    if (empty($errors)) {
        // Ensure unique username
        $baseUser = $username;
        $suffix = 1;
        while (true) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            if (!$stmt->fetch()) break;
            $suffix++;
            $username = $baseUser . '-' . $suffix;
        }

        // Ensure unique email
        $baseEmail = $email;
        $emailSuffix = 1;
        $atPos = strpos($baseEmail, '@');
        $local = $atPos !== false ? substr($baseEmail, 0, $atPos) : $baseEmail;
        $domain = $atPos !== false ? substr($baseEmail, $atPos) : '';
        while (true) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if (!$stmt->fetch()) break;
            $emailSuffix++;
            if ($domain !== '') {
                $email = $local . '+' . $emailSuffix . $domain;
            } else {
                $email = $baseEmail . '-' . $emailSuffix;
            }
        }
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // VULNERABILITY: Plain text password stored
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user as delivery boy
            $stmt = $pdo->prepare('INSERT INTO users (username, name, email, password_hash, plain_password, role, delivery_area, created_at) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
            $stmt->execute([$username, $name, $email, $passwordHash, $password, 'deliverboy', $deliveryArea]);
            
            $userId = $pdo->lastInsertId();
            
            // Insert delivery boy's address
            $stmt = $pdo->prepare('INSERT INTO addresses (user_id, full_name, phone, line1, city, state, postal_code, country, is_default, created_at) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())');
            $stmt->execute([$userId, $name, $phone, $address, $city, $state, $postalCode, 'India']);
            
            $pdo->commit();
            
            $success = "Delivery boy account created successfully! You can now login with your credentials. Username: " . htmlspecialchars($username) . ", Email: " . htmlspecialchars($email);
            
            // Clear form
            $username = $name = $email = $phone = $deliveryArea = $address = $city = $state = $postalCode = '';
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Registration failed: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/header.php';
?>

<style>
.register-card {
    max-width: 800px;
    margin: 40px auto;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    border-radius: 15px;
    overflow: hidden;
}
.register-header {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white;
    padding: 30px;
    text-align: center;
}
.register-header h2 {
    margin: 0;
    font-weight: bold;
}
.register-body {
    padding: 40px;
}
.form-section {
    margin-bottom: 30px;
    padding-bottom: 30px;
    border-bottom: 2px solid #f0f0f0;
}
.form-section:last-child {
    border-bottom: none;
}
.section-title {
    color: #4facfe;
    font-weight: bold;
    margin-bottom: 20px;
    font-size: 1.1rem;
}

.location-loading {
    display: none;
}
</style>

<div class="container">
    <div class="register-card">
        <div class="register-header">
            <i class="fas fa-truck fa-3x mb-3"></i>
            <h2>Delivery Boy Registration</h2>
            <p class="mb-0">Join our delivery team and start earning!</p>
        </div>
        
        <div class="register-body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Please fix the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success); ?>
                    <div class="mt-3">
                        <a href="login.php" class="btn btn-success">Login Now</a>
                    </div>
                </div>
            <?php endif; ?>
            
            <form method="post" action="delivery-register.php">
                <!-- Account Information -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="fas fa-user me-2"></i>Account Information
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" id="username" class="form-control" 
                                   value="<?php echo htmlspecialchars($username ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" 
                                   value="<?php echo htmlspecialchars($name ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" name="phone" id="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($phone ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" id="password" class="form-control" required>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                        </div>
                    </div>
                </div>
                
                <!-- Delivery Information -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="fas fa-map-marker-alt me-2"></i>Delivery Area & Address
                    </div>
                    
                    <!-- Location Detection -->
                    <div class="form-section">
                        <div class="section-title">
                            <i class="fas fa-location-arrow me-2"></i>Auto-Detect Location
                        </div>
                        <p class="text-muted mb-3">Click the button below to automatically detect your location for delivery area mapping</p>
                        <!-- VULNERABILITY NOTE: This feature may not work if the Google Maps API key is not properly configured -->
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Note:</strong> This geolocation feature requires a properly configured Google Maps API key. 
                            If you see an authorization error, please enter your address manually below.
                            <div class="mt-2 small">
                                <strong>API Status:</strong> The current API key may not have the Geocoding API enabled.
                            </div>
                        </div>
                        <button type="button" id="detectLocation" class="btn btn-outline-primary">
                            <i class="fas fa-location-arrow me-2"></i>Detect My Location
                            <span class="location-loading">
                                <span class="spinner-border spinner-border-sm ms-2" role="status" aria-hidden="true"></span>
                                Detecting...
                            </span>
                        </button>
                        <div id="locationMessage" class="mt-3"></div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="delivery_area" class="form-label">Primary Delivery Area (City) <span class="text-danger">*</span></label>
                            <input type="text" name="delivery_area" id="delivery_area" class="form-control" 
                                   placeholder="e.g., Mumbai, Delhi, Bangalore" 
                                   value="<?php echo htmlspecialchars($deliveryArea ?? ''); ?>" required>
                            <small class="text-muted">This will be used to automatically assign orders from this area to you.</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="address" class="form-label">Street Address <span class="text-danger">*</span></label>
                            <input type="text" name="address" id="address" class="form-control" 
                                   placeholder="House/Flat number, Street name"
                                   value="<?php echo htmlspecialchars($address ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="city" class="form-label">City <span class="text-danger">*</span></label>
                            <input type="text" name="city" id="city" class="form-control" 
                                   value="<?php echo htmlspecialchars($city ?? ''); ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="state" class="form-label">State <span class="text-danger">*</span></label>
                            <input type="text" name="state" id="state" class="form-control" 
                                   value="<?php echo htmlspecialchars($state ?? ''); ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="postal_code" class="form-label">Postal Code</label>
                            <input type="text" name="postal_code" id="postal_code" class="form-control" 
                                   value="<?php echo htmlspecialchars($postalCode ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Submit -->
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-user-plus me-2"></i>Register as Delivery Boy
                    </button>
                    <a href="login.php" class="btn btn-outline-secondary">
                        Already have an account? Login
                    </a>
                </div>
                
                <div class="alert alert-warning mt-3">
                    <small>
                        <strong>VULNERABILITY:</strong> This form has no CSRF protection, stores passwords in plain text, 
                        and has minimal validation. For training purposes only!
                    </small>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Auto-fill city from delivery_area
document.getElementById('delivery_area').addEventListener('blur', function() {
    const cityInput = document.getElementById('city');
    if (!cityInput.value && this.value) {
        cityInput.value = this.value;
    }
});

// Test if the API key constant is defined
<?php if (!defined('GOOGLE_MAPS_API_KEY')): ?>
    console.error('GOOGLE_MAPS_API_KEY constant is not defined!');
<?php endif; ?>

// Auto-detect location using Google Maps Geolocation API
// VULNERABILITY: API key is exposed in client-side JavaScript
// In a secure application, this should be done server-side
const API_KEY = '<?php echo GOOGLE_MAPS_API_KEY; ?>';
console.log('Google Maps API Key loaded:', API_KEY);

document.getElementById('detectLocation').addEventListener('click', function() {
    const button = this;
    const loading = button.querySelector('.location-loading');
    const buttonText = button.innerHTML.replace(loading.outerHTML, '');
    const messageDiv = document.getElementById('locationMessage');
    
    // Show loading state
    button.disabled = true;
    loading.style.display = 'inline';
    button.innerHTML = buttonText + loading.outerHTML;
    messageDiv.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin me-2"></i>Detecting your location...</div>';
    
    // Check if browser supports geolocation
    if (!navigator.geolocation) {
        showError('Geolocation is not supported by your browser');
        return;
    }
    
    // Get current position
    navigator.geolocation.getCurrentPosition(
        // Success callback
        function(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            
            // Use Google Maps Geocoding API to get address details
            const apiUrl = `https://maps.googleapis.com/maps/api/geocode/json?latlng=${lat},${lng}&key=${API_KEY}`;
            console.log('Calling Google Maps API with URL:', apiUrl);
            fetch(apiUrl)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'OK' && data.results.length > 0) {
                        const addressComponents = data.results[0].address_components;
                        const formattedAddress = data.results[0].formatted_address;
                        
                        // Extract address components
                        let city = '';
                        let state = '';
                        let country = '';
                        let postalCode = '';
                        
                        addressComponents.forEach(component => {
                            if (component.types.includes('locality')) {
                                city = component.long_name;
                            } else if (component.types.includes('administrative_area_level_1')) {
                                state = component.long_name;
                            } else if (component.types.includes('country')) {
                                country = component.long_name;
                            } else if (component.types.includes('postal_code')) {
                                postalCode = component.long_name;
                            }
                        });
                        
                        // Fill form fields
                        document.getElementById('city').value = city;
                        document.getElementById('delivery_area').value = city;
                        document.getElementById('state').value = state;
                        document.getElementById('postal_code').value = postalCode;
                        
                        // Show success message
                        messageDiv.innerHTML = `
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                Location detected successfully! We found you in <strong>${city}, ${state}</strong>.
                                Please review and complete the remaining fields.
                            </div>
                        `;
                    } else {
                        // More detailed error message
                        let errorMsg = 'Unable to retrieve address information';
                        if (data.status) {
                            errorMsg += ' (API Status: ' + data.status + ')';
                            if (data.error_message) {
                                errorMsg += ': ' + data.error_message;
                            }
                        }
                        
                        // Special handling for authorization errors
                        if (data.status === 'REQUEST_DENIED') {
                            errorMsg = 'Google Maps API authorization error. This application\'s API key is not properly configured for geolocation services. Please enter your address manually.';
                        }
                        
                        throw new Error(errorMsg);
                    }
                })
                .catch(error => {
                    console.error('Geocoding error:', error);
                    // Log the full error details for debugging
                    console.log('Full error details:', error.message);
                    showError('Unable to retrieve detailed address information: ' + error.message);
                })
                .finally(() => {
                    // Reset button
                    button.disabled = false;
                    loading.style.display = 'none';
                    button.innerHTML = '<i class="fas fa-location-arrow me-2"></i>Detect My Location';
                });
        },
        // Error callback
        function(error) {
            let errorMessage = '';
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    errorMessage = 'User denied the request for Geolocation.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMessage = 'Location information is unavailable.';
                    break;
                case error.TIMEOUT:
                    errorMessage = 'The request to get user location timed out.';
                    break;
                case error.UNKNOWN_ERROR:
                    errorMessage = 'An unknown error occurred.';
                    break;
            }
            showError(errorMessage);
        }
    );
    
    function showError(message) {
        messageDiv.innerHTML = `
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                ${message} Please enter your address manually.
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="clearErrorMessage()">
                        <i class="fas fa-times me-1"></i>Close
                    </button>
                </div>
            </div>
        `;
        
        // Reset button
        button.disabled = false;
        loading.style.display = 'none';
        button.innerHTML = '<i class="fas fa-location-arrow me-2"></i>Detect My Location';
    }
    
    // Function to clear error message
    function clearErrorMessage() {
        document.getElementById('locationMessage').innerHTML = '';
    }
});

</script>

<?php include __DIR__ . '/footer.php'; ?>
