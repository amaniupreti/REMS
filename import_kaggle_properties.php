<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

function normalizeHeader(string $value): string {
    $value = strtolower(trim($value));
    $value = str_replace(['-', '/', '(', ')', '.'], ' ', $value);
    $value = preg_replace('/\s+/', ' ', $value);
    return trim($value);
}

function pickIndex(array $headerMap, array $candidates): ?int {
    foreach ($candidates as $name) {
        $key = normalizeHeader($name);
        if (array_key_exists($key, $headerMap)) {
            return $headerMap[$key];
        }
    }
    return null;
}

function getCell(array $row, ?int $index): string {
    if ($index === null || !isset($row[$index])) {
        return '';
    }
    return trim((string)$row[$index]);
}

function parseFloatValue(string $value): ?float {
    $clean = preg_replace('/[^0-9.]/', '', $value);
    if ($clean === '' || !is_numeric($clean)) {
        return null;
    }
    return (float)$clean;
}

function parseIntValue(string $value): ?int {
    if ($value === '') {
        return null;
    }
    if (preg_match('/\d+/', $value, $m) !== 1) {
        return null;
    }
    return (int)$m[0];
}

function inferType(string $typeText, string $titleText): string {
    $combined = strtolower($typeText . ' ' . $titleText);
    if (strpos($combined, 'land') !== false || strpos($combined, 'plot') !== false) {
        return 'land';
    }
    if (strpos($combined, 'commercial') !== false || strpos($combined, 'office') !== false || strpos($combined, 'shop') !== false) {
        return 'commercial';
    }
    if (strpos($combined, 'house') !== false || strpos($combined, 'villa') !== false) {
        return 'house';
    }
    return 'apartment';
}

$messages = [];
$errors = [];
$imported = 0;
$skipped = 0;

$sellerResult = $conn->query("SELECT id FROM users WHERE role = 'seller' AND status = 'approved' ORDER BY id ASC LIMIT 1");
$defaultSellerId = null;
if ($sellerResult && $sellerResult->num_rows > 0) {
    $defaultSellerId = (int)$sellerResult->fetch_assoc()['id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingTypeInput = strtolower(trim($_POST['booking_type'] ?? 'rent'));
    $allowedBookingTypes = ['rent', 'sale', 'lease'];
    if (!in_array($bookingTypeInput, $allowedBookingTypes, true)) {
        $bookingTypeInput = 'rent';
    }

    $sellerIdInput = isset($_POST['seller_id']) ? (int)$_POST['seller_id'] : 0;
    if ($sellerIdInput <= 0) {
        $sellerIdInput = (int)$defaultSellerId;
    }

    if ($sellerIdInput <= 0) {
        $errors[] = 'No approved seller found. Please approve at least one seller account first.';
    }

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Please upload a valid CSV file.';
    }

    if (empty($errors)) {
        $tmpPath = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($tmpPath, 'r');

        if ($handle === false) {
            $errors[] = 'Could not open uploaded CSV file.';
        } else {
            $headers = fgetcsv($handle);
            if ($headers === false) {
                $errors[] = 'CSV appears empty or unreadable.';
            } else {
                $headerMap = [];
                foreach ($headers as $i => $h) {
                    $headerMap[normalizeHeader((string)$h)] = $i;
                }

                $idxTitle = pickIndex($headerMap, ['title', 'property title', 'name']);
                $idxDesc = pickIndex($headerMap, ['description', 'desc', 'details']);
                $idxCity = pickIndex($headerMap, ['city', 'location', 'district']);
                $idxLocality = pickIndex($headerMap, ['area locality', 'locality', 'address', 'neighborhood']);
                $idxPrice = pickIndex($headerMap, ['price', 'rent', 'amount']);
                $idxBeds = pickIndex($headerMap, ['bedrooms', 'bhk', 'beds']);
                $idxBaths = pickIndex($headerMap, ['bathrooms', 'bathroom', 'baths']);
                $idxArea = pickIndex($headerMap, ['area', 'size', 'sqft', 'square feet']);
                $idxType = pickIndex($headerMap, ['type', 'property type', 'building type']);
                $idxBooking = pickIndex($headerMap, ['booking type', 'listing type', 'transaction type', 'purpose']);

                $stmt = $conn->prepare(
                    "INSERT INTO properties (title, description, location, latitude, longitude, price, booking_type, type, bedrooms, bathrooms, area, photo_paths, document_paths, seller_id, status, approved, availability_status)
                     VALUES (?, ?, ?, NULL, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved', 1, 'available')"
                );

                if ($stmt === false) {
                    $errors[] = 'Database prepare failed: ' . $conn->error;
                } else {
                    while (($row = fgetcsv($handle)) !== false) {
                        $rawTitle = getCell($row, $idxTitle);
                        $rawDesc = getCell($row, $idxDesc);
                        $city = getCell($row, $idxCity);
                        $locality = getCell($row, $idxLocality);
                        $rawPrice = getCell($row, $idxPrice);
                        $rawBeds = getCell($row, $idxBeds);
                        $rawBaths = getCell($row, $idxBaths);
                        $rawArea = getCell($row, $idxArea);
                        $rawType = getCell($row, $idxType);
                        $rawBooking = strtolower(getCell($row, $idxBooking));

                        $price = parseFloatValue($rawPrice);
                        if ($price === null || $price <= 0) {
                            $skipped++;
                            continue;
                        }

                        $bedrooms = parseIntValue($rawBeds);
                        $bathrooms = parseIntValue($rawBaths);
                        $area = parseIntValue((string)parseFloatValue($rawArea));

                        $locationParts = array_filter([$locality, $city], fn($v) => $v !== '');
                        $location = !empty($locationParts) ? implode(', ', $locationParts) : 'Unknown';

                        $type = inferType($rawType, $rawTitle);

                        $bookingType = $bookingTypeInput;
                        if (in_array($rawBooking, $allowedBookingTypes, true)) {
                            $bookingType = $rawBooking;
                        }

                        $title = $rawTitle;
                        if ($title === '') {
                            $title = ($bedrooms !== null ? $bedrooms . ' BHK ' : '') . ucfirst($type);
                        }

                        $description = $rawDesc;
                        if ($description === '') {
                            $description = 'Imported from Kaggle dataset.';
                        }

                        $photoPath = 'images/dream-home-logo.png';
                        $documentPath = '';

                        $stmt->bind_param(
                            'sssdssiiissi',
                            $title,
                            $description,
                            $location,
                            $price,
                            $bookingType,
                            $type,
                            $bedrooms,
                            $bathrooms,
                            $area,
                            $photoPath,
                            $documentPath,
                            $sellerIdInput
                        );

                        if ($stmt->execute()) {
                            $imported++;
                        } else {
                            $skipped++;
                        }
                    }

                    $stmt->close();
                }
            }

            fclose($handle);
        }
    }

    if (empty($errors)) {
        $messages[] = "Import completed. Added {$imported} properties, skipped {$skipped} rows.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Kaggle Data | Dream Homes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Import Kaggle Property CSV</h3>
        <a href="admin_dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5>Recommended Kaggle dataset style</h5>
            <p class="mb-2">Use any real-estate CSV that includes fields similar to: city/location, bedrooms or bhk, bathrooms, area or size, and price or rent.</p>
            <p class="mb-0">This importer auto-maps common header names from Kaggle files and writes into your properties table.</p>
        </div>
    </div>

    <?php foreach ($errors as $e): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <?php foreach ($messages as $m): ?>
        <div class="alert alert-success"><?= htmlspecialchars($m) ?></div>
    <?php endforeach; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" enctype="multipart/form-data" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">CSV File</label>
                    <input type="file" name="csv_file" accept=".csv" class="form-control" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Default Booking Type</label>
                    <select name="booking_type" class="form-select">
                        <option value="rent">Rent</option>
                        <option value="sale">Sale</option>
                        <option value="lease">Lease</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Seller ID for Imported Rows</label>
                    <input type="number" name="seller_id" class="form-control" min="1" value="<?= htmlspecialchars((string)($defaultSellerId ?? '')) ?>" required>
                </div>

                <div class="col-12 d-grid">
                    <button type="submit" class="btn btn-primary">Import CSV</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
