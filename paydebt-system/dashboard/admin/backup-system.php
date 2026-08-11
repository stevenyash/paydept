<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is logged in and is admin
require_login();
require_role('admin');

$backupDir = __DIR__ . '/backups';
if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);

$message = '';

// Handle backup creation
if (isset($_POST['backup_now'])) {
    // Use existing database variables
    // $servername, $database, $username, $password are from database.php
    $charset = 'utf8mb4';

    $backupFile = $backupDir . '/backup_' . date('Ymd_His') . '.sql';
    
    // Escape shell arguments to be safe
    $escapedUser = escapeshellarg($username);
    $escapedPass = escapeshellarg($password);
    $escapedHost = escapeshellarg($servername);
    $escapedDb   = escapeshellarg($database);
    $escapedFile = escapeshellarg($backupFile);

    $command = "mysqldump --host={$servername} --user={$username} --password={$password} --databases {$database} --default-character-set={$charset} > {$backupFile}";
    
    exec($command, $output, $return_var);

    if ($return_var === 0) {
        $zipFile = $backupDir . '/backup_' . date('Ymd_His') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE) === TRUE) {
            $zip->addFile($backupFile, basename($backupFile));
            $zip->close();
            unlink($backupFile);
            $message = "Backup created successfully: <a href='backups/".basename($zipFile)."' target='_blank'>Download ZIP</a>";
        } else {
            $message = "Backup created but ZIP failed. SQL file: <a href='backups/".basename($backupFile)."' target='_blank'>Download SQL</a>";
        }
    } else {
        $message = "Database backup failed. Check server configuration.";
    }
}

// Handle backup deletion
if (isset($_GET['delete'])) {
    $fileToDelete = basename($_GET['delete']);
    $fullPath = $backupDir . '/' . $fileToDelete;
    if (file_exists($fullPath)) {
        unlink($fullPath);
        $message = "Backup {$fileToDelete} deleted successfully.";
    } else {
        $message = "File not found.";
    }
}

// List existing backups
$backups = glob($backupDir . '/*.zip');
rsort($backups);

$page_title = "Database Backup - PayDebt";
include '../../includes/header.php';
?>

<div class="container py-4 mt-5">
    <h2>Database Backup System</h2>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header"><h5>Create New Backup</h5></div>
        <div class="card-body">
            <form method="POST">
                <button type="submit" name="backup_now" class="btn btn-primary">Backup Now</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5>Existing Backups</h5></div>
        <div class="card-body">
            <?php if ($backups): ?>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>File Name</th>
                            <th>Created At</th>
                            <th>Size</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $count = 1; foreach ($backups as $file): ?>
                            <tr>
                                <td><?php echo $count++; ?></td>
                                <td><?php echo basename($file); ?></td>
                                <td><?php echo date("M j, Y g:i a", filemtime($file)); ?></td>
                                <td><?php echo round(filesize($file)/1024,2) . ' KB'; ?></td>
                                <td>
                                    <a href="backups/<?php echo basename($file); ?>" target="_blank" class="btn btn-sm btn-success">Download</a>
                                    <a href="?delete=<?php echo basename($file); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this backup?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No backups found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
