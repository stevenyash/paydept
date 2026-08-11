<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect logged in users
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    header("Location: dashboard/$role/");
    exit();
}

$role = isset($_GET['role']) ? $_GET['role'] : '';

// Validate role
$valid_roles = ['parent', 'school', 'mfi', 'admin'];
if (!in_array($role, $valid_roles)) {
    header("Location: index.php");
    exit();
}


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_field = trim($_POST['login_field']);
    $password = $_POST['password'];

    // Normalize phone number for non-admin roles
    if ($role != 'admin') {
        // Keep only digits
        $login_field = preg_replace('/\D/', '', $login_field);

        // 07XXXXXXXX → drop 0
        if (preg_match('/^0\d{9}$/', $login_field)) {
            $login_field = substr($login_field, 1);
        }

        // 254XXXXXXXXX → drop 254
        if (preg_match('/^254\d{9}$/', $login_field)) {
            $login_field = substr($login_field, 3);
        }

        // +254XXXXXXXXX → drop +254
        if (preg_match('/^254\d{9}$/', $login_field)) {
            $login_field = substr($login_field, 3);
        }
    }

    // Validate inputs
    if (empty($login_field) || empty($password)) {
        $error = "Please enter both login credentials and password.";
        logActivity(
            $pdo,
            "login",
            "Login failed - missing credentials",
            $role,
            null,
            $table,
            null,
            "error"
        );
    } else {
        // Check user based on role
        $table = '';
        $id_field = '';
        $login_field_db = '';

        switch ($role) {
            case 'parent':
                $table = 'Parents';
                $id_field = 'parent_id';
                $login_field_db = 'phone_number';
                break;
            case 'school':
                $table = 'Schools';
                $id_field = 'school_id';
                $login_field_db = 'phone_number';
                break;
            case 'mfi':
                $table = 'MicroFinance';
                $id_field = 'mfi_id';
                $login_field_db = 'phone';
                break;
            case 'admin':
                $table = 'Admins';
                $id_field = 'admin_id';
                $login_field_db = 'email';
                break;
        }

        // Query database
        $query = "SELECT * FROM $table WHERE $login_field_db = :login_field";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':login_field', $login_field);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $stored_hash = $user['password_hash'];
            $login_success = false;

            if ($role === 'admin') {
                // Use password_verify for admins (secure)
                if (password_verify($password, $stored_hash)) {
                    $login_success = true;

                    // Set session variables for admin
                    $_SESSION['user_id']   = $user[$id_field];
                    $_SESSION['role']      = $role;
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email']     = $user['email'];
                }
            } else {
                // Legacy users (md5)
                if (md5($password) === $stored_hash) {
                    $login_success = true;

                    // Set session variables
                    $_SESSION['user_id'] = $user[$id_field];
                    $_SESSION['role']    = $role;

                    if ($role == 'parent') {
                        $_SESSION['full_name']    = $user['full_name'];
                        $_SESSION['phone_number'] = $user['phone_number'];
                    } elseif ($role == 'school') {
                        $_SESSION['full_name']    = $user['school_name'];
                        $_SESSION['phone_number'] = $user['phone_number'];
                    } elseif ($role == 'mfi') {
                        $_SESSION['full_name']    = $user['name'];
                        $_SESSION['phone_number'] = $user['phone'];
                    }
                }
            }

            if ($login_success) {
                logActivity(
                    $pdo,
                    "login",
                    "User logged in successfully",
                    $role,
                    $user[$id_field],
                    $table,
                    $user[$id_field],
                    "success"
                );

               // Check for redirect
    if (isset($_GET['redirect']) && !empty($_GET['redirect'])) {
        $redirect_url = $_GET['redirect'];
        header("Location: " . $redirect_url);
    } else {
        header("Location: dashboard/$role/");
    }
    exit();
            } else {
                logActivity(
                    $pdo,
                    "login",
                    "Invalid password attempt",
                    $role,
                    null,
                    $table,
                    null,
                    "error"
                );
                $error = "Invalid password.";
            }
        } else {
            logActivity(
                $pdo,
                "login",
                "No account found with those credentials.",
                $role,
                null,
                $table,
                null,
                "error"
            );
            $error = "No account found with those credentials.";
        }
    }
}


$page_title = "Login - PayDebt";
include 'includes/header.php';
?>

<div class="container py-5 mt-5">
    <div class="row justify-content-center mt-3">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow">
                <div class="card-body p-5">
                    <h2 class="card-title text-center mb-4">
                        <?php echo ucfirst($role) . " Login"; ?>
                    </h2>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form action="" method="POST">
                        <div class="mb-3">
                            <label for="login_field" class="form-label">
                                <?php echo ($role == 'admin') ? 'Email Address' : 'Phone Number'; ?>
                            </label>
                            <?php if ($role == 'admin'): ?>
                                <input type="email" class="form-control" id="login_field" name="login_field"
                                    placeholder="Enter your email" required>
                            <?php else: ?>
                                <input type="tel" class="form-control" id="login_field" name="login_field"
                                    placeholder="Enter your Phone Number (e.g. 07XXXXXXXX)" required>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password"
                                placeholder="Enter your password" required>
                        </div>

                        <input type="hidden" name="role" value="<?php echo $role; ?>">

                        <button type="submit" class="btn btn-primary w-100">Log In</button>
                    </form>

                    <div class="text-center mt-3">
                        <?php if ($role != 'admin'): ?>
                            <p>Don't have an account? <a href="register.php?role=<?php echo $role; ?>">Register here</a></p>
                        <?php endif; ?>
                        <p><a href="forgot_password.php?role=<?php echo $role; ?>">Forgot your password?</a></p>
                        <a href="index.php">Back to Home</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>