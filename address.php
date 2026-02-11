<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$pdo = get_db_connection();
$userId = $_SESSION['user_id'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $line1 = trim($_POST['line1'] ?? '');
    $line2 = trim($_POST['line2'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? 'India');
    $isDefault = isset($_POST['is_default']) ? 1 : 0;
    
    if ($fullName === '') $errors[] = 'Full name is required.';
    if ($phone === '') $errors[] = 'Phone is required.';
    if ($line1 === '') $errors[] = 'Address line 1 is required.';
    if ($city === '') $errors[] = 'City is required.';
    if ($state === '') $errors[] = 'State is required.';
    if ($postalCode === '') $errors[] = 'Postal code is required.';
    
    if (empty($errors)) {
        if ($isDefault) {
            // Remove default from other addresses
            $stmt = $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = :uid');
            $stmt->execute(['uid' => $userId]);
        }
        
        $stmt = $pdo->prepare('INSERT INTO addresses (user_id, full_name, phone, line1, line2, city, state, postal_code, country, is_default, created_at)
                               VALUES (:uid, :name, :phone, :line1, :line2, :city, :state, :postal, :country, :def, NOW())');
        $stmt->execute([
            'uid' => $userId,
            'name' => $fullName,
            'phone' => $phone,
            'line1' => $line1,
            'line2' => $line2,
            'city' => $city,
            'state' => $state,
            'postal' => $postalCode,
            'country' => $country,
            'def' => $isDefault,
        ]);
        
        set_flash('success', 'Address added successfully.');
        redirect('checkout.php');
    }
}

include __DIR__ . '/header.php';
?>

<script>
// VULNERABILITY: DOM-based XSS - URL parameter directly inserted into DOM
window.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const message = urlParams.get('message');
    if (message) {
        // Vulnerable: Directly inserting user-controlled input into DOM
        document.getElementById('locationMessage').innerHTML = '<div class="alert alert-info">' + message + '</div>';
    }
});
</script>

<style>
.location-btn {
    background: linear-gradient(135deg, #3a7bd5 0%, #00d2ff 100%);
    border: none;
    border-radius: 12px;
    padding: 0.75rem 1.5rem;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(58, 123, 213, 0.3);
}

.location-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(58, 123, 213, 0.4);
}

.location-btn:disabled {
    background: #6c757d;
    transform: none;
    box-shadow: none;
}

.location-loading {
    display: none;
}

.form-section {
    background: #f8f9fa;
    border-radius: 15px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
}
</style>

<h2 class="mb-4">
    <i class="fas fa-map-marker-alt me-2"></i>Add Address
</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle me-2"></i>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-12">
        <div class="form-section text-center">
            <h5 class="mb-3"><i class="fas fa-location-arrow me-2"></i>Auto-Detect Your Location</h5>
            <p class="text-muted mb-3">Click the button below to automatically fill your address based on your current location</p>
            <!-- VULNERABILITY NOTE: This feature may not work if the Google Maps API key is not properly configured -->
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Note:</strong> This geolocation feature requires a properly configured Google Maps API key. 
                If you see an authorization error, please enter your address manually below.
                <div class="mt-2 small">
                    <strong>API Status:</strong> The current API key may not have the Geocoding API enabled.
                </div>
            </div>
            <button type="button" id="detectLocation" class="btn location-btn">
                <i class="fas fa-location-arrow me-2"></i>Detect My Location
                <span class="location-loading">
                    <span class="spinner-border spinner-border-sm ms-2" role="status" aria-hidden="true"></span>
                    Detecting...
                </span>
            </button>
            <div id="locationMessage" class="mt-3"></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <form method="post" action="address.php">
            <div class="mb-3">
                <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="full_name" id="full_name" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label for="phone" class="form-label">Phone <span class="text-danger">*</span></label>
                <input type="tel" name="phone" id="phone" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label for="line1" class="form-label">Address Line 1 <span class="text-danger">*</span></label>
                <input type="text" name="line1" id="line1" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label for="line2" class="form-label">Address Line 2</label>
                <input type="text" name="line2" id="line2" class="form-control">
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="city" class="form-label">City <span class="text-danger">*</span></label>
                    <input type="text" name="city" id="city" class="form-control" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="state" class="form-label">State <span class="text-danger">*</span></label>
                    <input type="text" name="state" id="state" class="form-control" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="postal_code" class="form-label">Postal Code <span class="text-danger">*</span></label>
                    <input type="text" name="postal_code" id="postal_code" class="form-control" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="country" class="form-label">Country</label>
                    <input type="text" name="country" id="country" class="form-control" value="India">
                </div>
            </div>
            
            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_default" id="is_default" value="1">
                    <label class="form-check-label" for="is_default">
                        Set as default address
                    </label>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-2"></i>Save Address
            </button>
        </form>
    </div>
</div>

<script>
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
                        document.getElementById('state').value = state;
                        document.getElementById('postal_code').value = postalCode;
                        document.getElementById('country').value = country;
                        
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

