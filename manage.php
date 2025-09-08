<?php
session_start();
require_once 'config.php';

// ✅ Require login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: manage.php");
    exit;
}
$timeout = 1800; // 1800 seconds = 30 minutes

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit;
}

// Check if inactive too long
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    // Destroy session and redirect
    session_unset();
    session_destroy();
    header("Location: index.php?msg=session_expired");
    exit;
}

// Update last activity time
$_SESSION['last_activity'] = time(); 

// ✅ Handle delete request
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM scenes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    

    // Optionally also remove from tour.xml (you may want to do this)
    header("Location: manage.php?msg=deleted");
    exit;
}

// ✅ Fetch scenes
$result = $conn->query("SELECT * FROM scenes ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Scenes</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 30px auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background: #f4f4f4; }
        a.button { padding: 6px 12px; background: #007BFF; color: #fff; text-decoration: none; border-radius: 4px; }
        a.delete { background: #dc3545; }
        a.button:hover { opacity: 0.8; }
    </style>
</head>
<body>
    <h2>📋 Manage Scenes</h2>
    <div style="text-align: right; margin-bottom: 15px;">
        <p><a href="index.php" class="button btn btn-primary">⬅ Upload New Scene</a></p>
    </div>
    <table>
        <tr>
            <th>Scene Name</th>
            <th>Title</th>
            <th>Subtitle</th>
            <th>Places</th>
            <th>Barangay</th>
            <th>Image</th>
            <th>Actions</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
        <?php $sceneNameClean = str_replace(' ', '_', pathinfo($row['image_path'], PATHINFO_FILENAME)); ?>
        <tr>
            <td><?= htmlspecialchars($sceneNameClean) ?></td>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= htmlspecialchars($row['subtitle']) ?></td>
            <td><?= htmlspecialchars($row['places']) ?></td>
            <td><?= htmlspecialchars($row['barangay']) ?></td>
            <td><img src="<?= htmlspecialchars($row['image_path']) ?>" width="100"></td>
            <td>
                <a class="button" href="edit.php?id=<?= $row['id'] ?>">✏ Edit</a>
                <a href="delete.php?id=<?= $row['id'] ?>" 
                    class="button delete btn btn-danger" 
                    onclick="return confirm('Are you sure you want to delete this scene?');">
                    🗑 Delete
                    </a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>