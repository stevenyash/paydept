<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Set timezone to UTC for consistency
date_default_timezone_set('UTC');

// Redirect logged in users
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    header("Location: dashboard/$role/");
    exit();
}

// Check if token and role are provided
if (!isset($_GET['token']) || !isset($_GET['role'])) {
    header("Location: index.php");
    exit();
}

$token = $_GET['token'];
$role = $_GET['role'];

// Validate role
$valid_roles = ['parent', 'school', 'mfi', 'admin'];
if (!in_array($role, $valid_roles)) {
    header("Location: index.php");
    exit();
}

$page_title = "Reset Password - PayDebt";
include 'includes/header.php';

// Validate token with UTC timezone
$query = "SELECT * FROM PasswordResetTokens WHERE token = :token AND user_role = :user_role AND used = 0";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':token', $token);
$stmt->bindParam(':user_role', $role);
$stmt->execute();

if ($stmt->rowCount() == 1) {
    $token_data = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check if token is expired using UTC time
    $current_time_utc = new DateTime('now', new DateTimeZone('UTC'));
    $expires_time_utc = new DateTime($token_data['expires_at'], new DateTimeZone('UTC'));

    if ($current_time_utc > $expires_time_utc) {
        $error = "Reset token has expired. Please request a new password reset.";

        // Convert to Nairobi time for better user message
        $nairobi_timezone = new DateTimeZone('Africa/Nairobi');
        $expires_nairobi = $expires_time_utc->setTimezone($nairobi_timezone)->format('F j, Y, g:i a T');
        $current_nairobi = $current_time_utc->setTimezone($nairobi_timezone)->format('F j, Y, g:i a T');

        $error .= "<br><small>Token expired at: $expires_nairobi<br>Current time: $current_nairobi</small>";
    } else {
        // Token is valid and not expired
        $user_id = $token_data['user_id'];

        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $password = $_POST['password'];
            $confirm_password = $_POST['confirm_password'];

            // Validate inputs
            if (empty($password) || empty($confirm_password)) {
                $error = "Please enter both password fields.";
            } elseif (strlen($password) < 8) {
                $error = "Password must be at least 8 characters long.";
            } elseif ($password !== $confirm_password) {
                $error = "Passwords do not match.";
            } else {
                // Determine table and fields based on role
                $table = '';
                $id_field = '';

                switch ($role) {
                    case 'parent':
                        $table = 'Parents';
                        $id_field = 'parent_id';
                        break;
                    case 'school':
                        $table = 'Schools';
                        $id_field = 'school_id';
                        break;
                    case 'mfi':
                        $table = 'MicroFinance';
                        $id_field = 'mfi_id';
                        break;
                    case 'admin':
                        $table = 'Admins';
                        $id_field = 'admin_id';
                        break;
                }

                // Hash password (using MD5 for demo - in production, use password_hash())
                $password_hash = md5($password);

                // Update password
                $update_query = "UPDATE $table SET password_hash = :password_hash WHERE $id_field = :user_id";
                $update_stmt = $pdo->prepare($update_query);
                $update_stmt->bindParam(':password_hash', $password_hash);
                $update_stmt->bindParam(':user_id', $user_id);

                if ($update_stmt->execute()) {
                    // Mark token as used
                    $mark_used_query = "UPDATE PasswordResetTokens SET used = 1 WHERE token_id = :token_id";
                    $mark_used_stmt = $pdo->prepare($mark_used_query);
                    $mark_used_stmt->bindParam(':token_id', $token_data['token_id']);
                    $mark_used_stmt->execute();

                    $success = "Password reset successfully! You can now <a href='login.php?role=$role'>login</a> with your new password.";
                    logActivity(
                        $pdo,
                        "password_reset",
                        "Password reset successful",
                        $role,
                        $user_id,
                        "Reset Password",
                        null,
                        "success"
                    );
                } else {
                    $error = "Error resetting password. Please try again.";
                    logActivity(
                        $pdo,
                        "password_reset",
                        "Database error while resetting password",
                        $role,
                        $user_id ?? null,
                        "Reset Password",
                        null,
                        "error"
                    );
                }
            }
        }
    }
} else {
    // Debug the token to see what's happening
    $debug_query = "SELECT * FROM PasswordResetTokens WHERE token = :token";
    $debug_stmt = $pdo->prepare($debug_query);
    $debug_stmt->bindParam(':token', $token);
    $debug_stmt->execute();

    if ($debug_stmt->rowCount() > 0) {
        $debug_data = $debug_stmt->fetch(PDO::FETCH_ASSOC);

        $current_time_utc = new DateTime('now', new DateTimeZone('UTC'));
        $expires_time_utc = new DateTime($debug_data['expires_at'], new DateTimeZone('UTC'));
        $is_expired = $current_time_utc > $expires_time_utc;
        $is_used = $debug_data['used'];
        $user_role_match = $debug_data['user_role'] === $role;

        error_log("Token Debug: current_time_utc=" . $current_time_utc->format('Y-m-d H:i:s') . ", expires_at_utc=" . $expires_time_utc->format('Y-m-d H:i:s') . ", is_expired=" . ($is_expired ? 'yes' : 'no') . ", is_used=$is_used, user_role_match=" . ($user_role_match ? 'yes' : 'no'));

        if ($is_used) {
            $error = "This reset token has already been used. Please request a new password reset.";
        } elseif (!$user_role_match) {
            $error = "Invalid reset token for this user role.";
        } elseif ($is_expired) {
            // Convert to Nairobi time for better user message
            $nairobi_timezone = new DateTimeZone('Africa/Nairobi');
            $expires_nairobi = $expires_time_utc->setTimezone($nairobi_timezone)->format('F j, Y, g:i a T');
            $current_nairobi = $current_time_utc->setTimezone($nairobi_timezone)->format('F j, Y, g:i a T');

            $error = "Reset token has expired. Please request a new password reset.";
            logActivity(
                $pdo,
                "password_reset",
                "Expired token attempt",
                $role,
                $token_data['user_id'] ?? null,
                "Reset Password",
                $token,
                "error"
            );

            $error .= "<br><small>Token expired at: $expires_nairobi<br>Current time: $current_nairobi</small>";
        } else {
            $error = "Invalid reset token. Please request a new password reset.";
            logActivity(
                $pdo,
                "password_reset",
                "Invalid or already used token",
                $role,
                null,
                "Reset Password",
                $token,
                "warning"
            );
        }
    } else {
        error_log("Token Debug: Token not found in database");
        $error = "Invalid reset token. Please request a new password reset.";
    }
}
?>

<div class="container py-5 mt-5">
    <div class="row justify-content-center mt-3">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow">
                <div class="card-body p-5">
                    <h2 class="card-title text-center mb-4">
                        Reset Your Password
                    </h2>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if (isset($success)): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <?php if (!isset($error) || (isset($error) && $error !== "Invalid reset token. Please request a new password reset." && $error !== "Reset token has expired. Please request a new password reset." && $error !== "This reset token has already been used. Please request a new password reset.")): ?>
                        <form action="" method="POST">
                            <div class="mb-3">
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="password" name="password"
                                    placeholder="Enter new password" required minlength="8">
                                <div class="form-text">Password must be at least 8 characters long.</div>
                            </div>

                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                    placeholder="Confirm new password" required minlength="8">
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Reset Password</button>
                        </form>
                    <?php endif; ?>

                    <div class="text-center mt-3">
                        <p>Remember your password? <a href="login.php?role=<?php echo $role; ?>">Back to Login</a></p>
                        <a href="forgot_password.php?role=<?php echo $role; ?>">Request New Reset Link</a><br>
                        <a href="index.php">Back to Home</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>