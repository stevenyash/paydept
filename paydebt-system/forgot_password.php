<?php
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

$page_title = "Forgot Password - PayDebt";
include 'includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    
    // Validate email
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if email exists based on role
        $table = '';
        $id_field = '';
        $email_field = '';
        $name_field = '';
        
        switch ($role) {
            case 'parent':
                $table = 'Parents';
                $id_field = 'parent_id';
                $email_field = 'email';
                $name_field = 'full_name';
                break;
            case 'school':
                $table = 'Schools';
                $id_field = 'school_id';
                $email_field = 'email';
                $name_field = 'school_name';
                break;
            case 'mfi':
                $table = 'MicroFinance';
                $id_field = 'mfi_id';
                $email_field = 'email';
                $name_field = 'name';
                break;
            case 'admin':
                $table = 'Admins';
                $id_field = 'admin_id';
                $email_field = 'email';
                $name_field = 'full_name';
                break;
        }
        
        // Query database
        $query = "SELECT * FROM $table WHERE $email_field = :email";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = gmdate('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Delete any existing tokens for this user
            $delete_query = "DELETE FROM PasswordResetTokens WHERE user_id = :user_id AND user_role = :user_role";
            $delete_stmt = $pdo->prepare($delete_query);
            $delete_stmt->bindParam(':user_id', $user[$id_field]);
            $delete_stmt->bindParam(':user_role', $role);
            $delete_stmt->execute();
            
            // Insert new token
            $insert_query = "INSERT INTO PasswordResetTokens (user_id, user_role, token, expires_at) 
                            VALUES (:user_id, :user_role, :token, :expires_at)";
            $insert_stmt = $pdo->prepare($insert_query);
            $insert_stmt->bindParam(':user_id', $user[$id_field]);
            $insert_stmt->bindParam(':user_role', $role);
            $insert_stmt->bindParam(':token', $token);
            $insert_stmt->bindParam(':expires_at', $expires);
            
            if ($insert_stmt->execute()) {
                // Send reset email
                $reset_link = "https://" . $_SERVER['HTTP_HOST'] . "/paydebt-system/reset_password.php?token=" . $token . "&role=" . $role;
                
                $to = $email;
                $subject = "Password Reset Request - PayDebt";
                $message = "
                <html>
                <head>
                    <title>Password Reset Request</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background-color: #007bff; color: white; padding: 20px; text-align: center; }
                        .content { background-color: #f8f9fa; padding: 20px; }
                        .footer { background-color: #343a40; color: white; padding: 10px; text-align: center; }
                        .btn { display: inline-block; padding: 10px 20px; background-color: #007bff; color: white; text-decoration: none; border-radius: 5px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>PayDebt Password Reset</h1>
                        </div>
                        <div class='content'>
                            <h2>Hello " . htmlspecialchars($user[$name_field]) . ",</h2>
                            <p>You have requested to reset your password. Click the button below to create a new password:</p>
                            <p style='text-align: center;'>
                                <a href='$reset_link' class='btn'>Reset Password</a>
                            </p>
                            <p>If you didn't request this reset, please ignore this email. Your password will remain unchanged.</p>
                            <p><strong>Note:</strong> This link will expire in 1 hour for security reasons.</p>
                        </div>
                        <div class='footer'>
                            <p>&copy; " . date('Y') . " PayDebt. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>";
                
                $headers = "From: PayDebt <info@paydebttechsystems.co.ke>\r\n";
                $headers .= "Reply-To: info@paydebttechsystems.co.ke\r\n";
                $headers .= "MIME-Version: 1.0\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                
                if (mail($to, $subject, $message, $headers)) {
                    $success = "Password reset instructions have been sent to your email address.";
                    logActivity(
    $pdo,
    "forgot_password",
    "Password reset email sent to $email (Role: $role)",
    $role,
    $user[$id_field],
    "Password Reset",
    null,
    "success"
);

                } else {
                    $error = "Failed to send email. Please try again later.";
                    logActivity(
    $pdo,
    "forgot_password",
    "Failed to send reset email to $email (Role: $role)",
    $role,
    $user[$id_field],
    "Password Reset",
    null,
    "error"
);

                }
            } else {
                $error = "Error generating reset token. Please try again.";
                logActivity(
    $pdo,
    "forgot_password",
    "Error inserting reset token for $email (Role: $role)",
    $role,
    $user[$id_field],
    "Password Reset",
    null,
    "error"
);

            }
        } else {
            $error = "No account found with that email address.";
            logActivity(
    $pdo,
    "forgot_password",
    "No account found for email: $email (Role: $role)",
    $role,
    null,
    "Password Reset",
    null,
    "error"
);

        }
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
                    
                    <form action="" method="POST">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   placeholder="Enter your email address" required>
                        </div>
                        
                        <input type="hidden" name="role" value="<?php echo $role; ?>">
                        
                        <button type="submit" class="btn btn-primary w-100">Send Reset Instructions</button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p>Remember your password? <a href="login.php?role=<?php echo $role; ?>">Back to Login</a></p>
                        <a href="index.php">Back to Home</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>