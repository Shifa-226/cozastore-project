<?php
session_start();
require_once '../config/db.php';

// Delete subscriber if requested
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id = ?");
    $stmt->execute([$del_id]);
    header("Location: subscribers.php");
    exit();
}

// Export CSV if requested
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="newsletter_subscribers.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Email', 'Subscribed At']);
    $rows = $pdo->query("SELECT id, email, subscribed_at FROM newsletter_subscribers ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        fputcsv($out, $r);
    }
    fclose($out);
    exit();
}

$subscribers = $pdo->query("SELECT * FROM newsletter_subscribers ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Newsletter Subscribers</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">Newsletter Subscribers (<?php echo count($subscribers); ?>)</h3>
        <div>
            <a href="subscribers.php?export=csv" class="btn btn-success btn-sm me-2">Export CSV</a>
            <a href="dashboard.php" class="btn btn-dark btn-sm">Back to Dashboard</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Email Address</th>
                        <th>Subscribed Date</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subscribers)): ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">No subscribers yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($subscribers as $i => $sub): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td class="fw-semibold"><?php echo htmlspecialchars($sub['email']); ?></td>
                            <td><?php echo date('d M Y, h:i A', strtotime($sub['subscribed_at'])); ?></td>
                            <td class="text-end">
                                <a href="subscribers.php?delete=<?php echo $sub['id']; ?>" onclick="return confirm('Remove this subscriber?');" class="btn btn-sm btn-outline-danger">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>