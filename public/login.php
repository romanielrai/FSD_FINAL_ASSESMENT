<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(url: 'index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken(token: $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $username = cleanInput(data: $_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            try {
                $pdo = getDBConnection();
                $stmt = $pdo->prepare(query: "SELECT * FROM users WHERE username = ? OR email = ?");
                $stmt->execute(params: [$username, $username]);
                $user = $stmt->fetch();
                
                if ($user && password_verify(password: $password, hash: $user['password'])) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];
                    
                    redirect(url: 'index.php', message: 'Welcome back, ' . $user['full_name'] . '!', type: 'success');
                } else {
                    $error = 'Invalid username or password.';
                }
            } catch (PDOException $e) {
                error_log(message: $e->getMessage());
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
        <h2><i class="fas fa-sign-in-alt"></i> Login</h2>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= sanitize(data: $error) ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        
        <div class="form-group">
            <label for="username">
                <i class="fas fa-user"></i> Username or Email
            </label>
            <input type="text" id="username" name="username" class="form-control" 
                   value="<?= sanitize(data: $_POST['username'] ?? '') ?>" required autofocus>
        </div>
        
        <div class="form-group">
            <label for="password">
                <i class="fas fa-lock"></i> Password
            </label>
            <input type="password" id="password" name="password" class="form-control" required>
        </div>
        
        <button type="submit" class="btn btn-primary" style="width: 100%;">
            <i class="fas fa-sign-in-alt"></i> Login
        </button>
    </form>
    
    <div class="text-center mt-3">
        <p>Don't have an account? <a href="register.php">Register here</a></p>
        <p><small>Test credentials: admin / password123</small></p>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
