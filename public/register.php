<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $username = cleanInput($_POST['username'] ?? '');
        $email = cleanInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $full_name = cleanInput($_POST['full_name'] ?? '');
        
        // Validation
        if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
            $error = 'All fields are required.';
        } elseif (strlen($username) < 3) {
            $error = 'Username must be at least 3 characters.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            try {
                $pdo = getDBConnection();
                
                // Check if username exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    $error = 'Username already exists.';
                } else {
                    // Check if email exists
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $error = 'Email already registered.';
                    } else {
                        // Insert new user
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, 'user')");
                        $stmt->execute([$username, $email, $hashed_password, $full_name]);
                        
                        $success = 'Registration successful! You can now log in.';
                    }
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'An error occurred. Please try again.';
            }
        }
    }
}

$csrf_token = generateCSRFToken();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="card" style="max-width: 500px; margin: 3rem auto;">
    <div class="card-header text-center">
        <h2><i class="fas fa-user-plus"></i> Register</h2>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= sanitize($error) ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= sanitize($success) ?>
            <br><a href="login.php">Click here to login</a>
        </div>
    <?php else: ?>
    
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        
        <div class="form-group">
            <label for="full_name">
                <i class="fas fa-id-card"></i> Full Name
            </label>
            <input type="text" id="full_name" name="full_name" class="form-control" 
                   value="<?= sanitize($_POST['full_name'] ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label for="username">
                <i class="fas fa-user"></i> Username
            </label>
            <input type="text" id="username" name="username" class="form-control" 
                   value="<?= sanitize($_POST['username'] ?? '') ?>" required
                   onblur="validateUsernameLive(this.value, 'usernameFeedback')">
            <small id="usernameFeedback" style="display: block; margin-top: 5px;"></small>
        </div>
        
        <div class="form-group">
            <label for="email">
                <i class="fas fa-envelope"></i> Email
            </label>
            <input type="email" id="email" name="email" class="form-control" 
                   value="<?= sanitize($_POST['email'] ?? '') ?>" required
                   onblur="validateEmailLive(this.value, 'emailFeedback')">
            <small id="emailFeedback" style="display: block; margin-top: 5px;"></small>
        </div>
        
        <div class="form-group">
            <label for="password">
                <i class="fas fa-lock"></i> Password
            </label>
            <input type="password" id="password" name="password" class="form-control" required>
            <small>Minimum 6 characters</small>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">
                <i class="fas fa-lock"></i> Confirm Password
            </label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
        </div>
        
        <button type="submit" class="btn btn-primary" style="width: 100%;">
            <i class="fas fa-user-plus"></i> Register
        </button>
    </form>
    
    <div class="text-center mt-3">
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>
    
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
