<?php
session_start();
include 'db.php';


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$features = ['bedrooms', 'bathrooms', 'area', 'price'];

function dotSimilarity(array $a, array $b): float {
    $dot = 0.0;

    foreach ($a as $k => $v) {
        $bv = $b[$k] ?? 0.0;
        $dot += $v * $bv;
    }

    return $dot;
}

function buildNormalizedVector(array $property, array $features, array $minVals, array $maxVals): array {
    $vector = [];
    foreach ($features as $f) {
        $value = is_numeric($property[$f] ?? null) ? (float)$property[$f] : 0.0;
        $range = $maxVals[$f] - $minVals[$f];
        if ($range <= 0) {
            $vector[$f] = 0.5;
        } else {
            $vector[$f] = ($value - $minVals[$f]) / $range;
        }
    }
    return $vector;
}

function buildUserPreferenceVector(mysqli $conn, int $userId, array $features, array $minVals, array $maxVals): ?array {
    $weights = [];

    $favStmt = $conn->prepare("SELECT property_id FROM favorites WHERE user_id = ?");
    $favStmt->bind_param('i', $userId);
    $favStmt->execute();
    $favRes = $favStmt->get_result();
    while ($row = $favRes->fetch_assoc()) {
        $pid = (int)$row['property_id'];
        $weights[$pid] = ($weights[$pid] ?? 0) + 3;
    }

    $viewStmt = $conn->prepare("SELECT property_id, COUNT(*) AS c FROM property_views WHERE user_id = ? GROUP BY property_id");
    $viewStmt->bind_param('i', $userId);
    $viewStmt->execute();
    $viewRes = $viewStmt->get_result();
    while ($row = $viewRes->fetch_assoc()) {
        $pid = (int)$row['property_id'];
        $weights[$pid] = ($weights[$pid] ?? 0) + max(1, (int)$row['c']);
    }

    if (empty($weights)) {
        return null;
    }

    $ids = array_keys($weights);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $propStmt = $conn->prepare(
        "SELECT id, bedrooms, bathrooms, area, price
         FROM properties
         WHERE id IN ($placeholders)"
    );
    $propStmt->bind_param($types, ...$ids);
    $propStmt->execute();
    $propRes = $propStmt->get_result();

    $sum = array_fill_keys($features, 0.0);
    $totalWeight = 0.0;

    while ($p = $propRes->fetch_assoc()) {
        $pid = (int)$p['id'];
        $w = (float)($weights[$pid] ?? 0);
        if ($w <= 0) {
            continue;
        }

        foreach ($features as $f) {
            $sum[$f] += (float)($p[$f] ?? 0) * $w;
        }
        $totalWeight += $w;
    }

    if ($totalWeight <= 0) {
        return null;
    }

    $avgRaw = [];
    foreach ($features as $f) {
        $avgRaw[$f] = $sum[$f] / $totalWeight;
    }

    $normalized = [];
    foreach ($features as $f) {
        $range = $maxVals[$f] - $minVals[$f];
        if ($range <= 0) {
            $normalized[$f] = 0.5;
        } else {
            $normalized[$f] = ($avgRaw[$f] - $minVals[$f]) / $range;
        }
    }

    return $normalized;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $action = $_POST['action'];
    $property_id = (int)$_POST['id'];

    if ($action === 'approve') {
        $updateStmt = $conn->prepare("UPDATE properties SET approved = 1, status = 'approved' WHERE id = ? AND status = 'pending'");
        $updateStmt->bind_param('i', $property_id);
        $updateStmt->execute();

        if ($updateStmt->affected_rows > 0) {
            $propStmt = $conn->prepare("SELECT * FROM properties WHERE id = ? AND status = 'approved'");
            $propStmt->bind_param('i', $property_id);
            $propStmt->execute();
            $property = $propStmt->get_result()->fetch_assoc();

            if ($property) {
                $statsResult = $conn->query(
                    "SELECT MIN(bedrooms) AS min_bedrooms, MAX(bedrooms) AS max_bedrooms,
                            MIN(bathrooms) AS min_bathrooms, MAX(bathrooms) AS max_bathrooms,
                            MIN(area) AS min_area, MAX(area) AS max_area,
                            MIN(price) AS min_price, MAX(price) AS max_price
                     FROM properties
                     WHERE approved = 1 AND status = 'approved'"
                );
                $stats = $statsResult->fetch_assoc();

                $minVals = [
                    'bedrooms' => (float)($stats['min_bedrooms'] ?? 0),
                    'bathrooms' => (float)($stats['min_bathrooms'] ?? 0),
                    'area' => (float)($stats['min_area'] ?? 0),
                    'price' => (float)($stats['min_price'] ?? 0),
                ];
                $maxVals = [
                    'bedrooms' => (float)($stats['max_bedrooms'] ?? 0),
                    'bathrooms' => (float)($stats['max_bathrooms'] ?? 0),
                    'area' => (float)($stats['max_area'] ?? 0),
                    'price' => (float)($stats['max_price'] ?? 0),
                ];

                $propertyVector = buildNormalizedVector($property, $features, $minVals, $maxVals);

                $buyers = $conn->query(
                    "SELECT id, email
                     FROM users
                     WHERE role = 'buyer'
                       AND status = 'approved'
                       AND is_verified = 1
                       AND email IS NOT NULL
                       AND email != ''"
                );

                $candidates = [];
                while ($buyer = $buyers->fetch_assoc()) {
                    $buyerId = (int)$buyer['id'];
                    $prefVector = buildUserPreferenceVector($conn, $buyerId, $features, $minVals, $maxVals);
                    if ($prefVector === null) {
                        continue;
                    }

                    $score = dotSimilarity($prefVector, $propertyVector);
                    if ($score >= 1.10) {
                        $candidates[] = [
                            'email' => $buyer['email'],
                            'score' => $score,
                        ];
                    }
                }

                usort($candidates, fn($a, $b) => $b['score'] <=> $a['score']);
                $candidates = array_slice($candidates, 0, 25);

                foreach ($candidates as $candidate) {
                    $to = $candidate['email'];
                    $subject = "New Property Recommendation for You";
                    $link = "http://localhost/Algorithm%20REMS/property_details.php?id=" . (int)$property['id'];
                    $message = "Hello,\n\nA newly approved property may match your interests:\n\n"
                        . "Title: {$property['title']}\n"
                        . "Location: {$property['location']}\n"
                        . "Price: Rs. " . number_format((float)$property['price']) . "\n\n"
                        . "View property: {$link}\n\n"
                        . "Regards,\nDream Homes Team";
                    $headers = "From: noreply@dreamhomes.local\r\nContent-Type: text/plain; charset=UTF-8";

                    mail($to, $subject, $message, $headers);
                }
            }
        }
    }

    if ($action === 'reject') {
        $rejectStmt = $conn->prepare("UPDATE properties SET approved = 0, status = 'rejected' WHERE id = ? AND status = 'pending'");
        $rejectStmt->bind_param('i', $property_id);
        $rejectStmt->execute();
    }

    header("Location: approve_properties.php");
    exit();
}

// Fetch pending properties
$result = $conn->query("SELECT * FROM properties WHERE status = 'pending' ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Approve Properties | Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .container { max-width: 1000px; }
        .card { box-shadow: 0 5px 15px rgba(0,0,0,0.05); border-radius: 10px; }
        .property-img { width: 100%; height: 150px; object-fit: cover; border-radius: 5px; }
        .btn-approve { background-color: #28a745; color: white; }
        .btn-reject { background-color: #dc3545; color: white; }
        .file-link { margin-right: 10px; color: #007bff; display: inline-block; }
    </style>
</head>
<body>
<div class="container mt-5">
    <h2 class="mb-4 text-center">Pending Property Approvals</h2>

    <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()):
            $photos = explode(',', $row['photo_paths']);
            $docs = explode(',', $row['document_paths']);
        ?>
        <div class="card mb-4 p-4">
            <div class="row">
                <div class="col-md-5">
                    <div class="row g-2">
                        <?php foreach ($photos as $photo): ?>
                            <div class="col-6">
                                <img src="<?= htmlspecialchars(trim($photo)) ?>" class="property-img" alt="Photo">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-7">
                    <h5><?= htmlspecialchars($row['title']) ?> (Rs. <?= number_format($row['price']) ?>)</h5>
                    <p class="text-muted"><?= htmlspecialchars($row['location']) ?></p>
                    <p><strong>Type:</strong> <?= $row['type'] ?> |
                       <strong>Bedrooms:</strong> <?= $row['bedrooms'] ?> |
                       <strong>Bathrooms:</strong> <?= $row['bathrooms'] ?> |
                       <strong>Area:</strong> <?= $row['area'] ?> sq ft</p>
                    <p><strong>Description:</strong><br><?= nl2br(htmlspecialchars($row['description'])) ?></p>
                    <p><strong>Documents:</strong><br>
                        <?php foreach ($docs as $doc): if (trim($doc)): ?>
                            <a href="<?= htmlspecialchars(trim($doc)) ?>" target="_blank" class="file-link"><?= basename($doc) ?></a>
                        <?php endif; endforeach; ?>
                    </p>
                    <div class="mt-3">
                        <form method="post" class="d-inline">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-sm btn-approve">Approve</button>
                        </form>
                        <form method="post" class="d-inline ms-2" onsubmit="return confirm('Reject this property?');">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn btn-sm btn-reject">Reject</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="alert alert-info text-center">No properties pending approval.</div>
    <?php endif; ?>

    <div class="text-center mt-4">
        <a href="admin_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>
</body>
</html>
