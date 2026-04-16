<?php
require __DIR__ . '/db.php';

if ($argc < 2) {
    fwrite(STDERR, "Usage: php import_csv_cli.php <csv_path> [seller_id] [default_booking]\n");
    exit(1);
}

$csvPath = $argv[1];
if (!preg_match('/^[A-Za-z]:\\\\/', $csvPath)) {
    $csvPath = __DIR__ . DIRECTORY_SEPARATOR . $csvPath;
}

$sellerId = isset($argv[2]) ? (int)$argv[2] : 0;
$defaultBooking = isset($argv[3]) ? strtolower(trim($argv[3])) : 'rent';
if (!in_array($defaultBooking, ['rent', 'sale', 'lease'], true)) {
    $defaultBooking = 'rent';
}

if (!file_exists($csvPath)) {
    fwrite(STDERR, "CSV file not found: $csvPath\n");
    exit(1);
}

if ($sellerId <= 0) {
    $sellerRes = $conn->query("SELECT id FROM users WHERE role='seller' AND status='approved' ORDER BY id ASC LIMIT 1");
    if (!$sellerRes || $sellerRes->num_rows === 0) {
        fwrite(STDERR, "No approved seller found.\n");
        exit(1);
    }
    $sellerId = (int)$sellerRes->fetch_assoc()['id'];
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

$h = fopen($csvPath, 'r');
if ($h === false) {
    fwrite(STDERR, "Unable to open CSV.\n");
    exit(1);
}

$headers = fgetcsv($h);
if ($headers === false) {
    fclose($h);
    fwrite(STDERR, "CSV is empty.\n");
    exit(1);
}

$headerMap = [];
foreach ($headers as $i => $name) {
    $headerMap[normalizeHeader((string)$name)] = $i;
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
     VALUES (?, ?, ?, NULL, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, 'available')"
);

if (!$stmt) {
    fclose($h);
    fwrite(STDERR, "Prepare failed: " . $conn->error . "\n");
    exit(1);
}

$imported = 0;
$skipped = 0;

while (($row = fgetcsv($h)) !== false) {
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

    $bookingType = $defaultBooking;
    if (in_array($rawBooking, ['rent', 'sale', 'lease'], true)) {
        $bookingType = $rawBooking;
    }

    $title = $rawTitle;
    if ($title === '') {
        $title = ($bedrooms !== null ? $bedrooms . ' BHK ' : '') . ucfirst($type);
    }

    $description = $rawDesc;
    if ($description === '') {
        $description = 'Imported from Kaggle style dataset.';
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
        $sellerId
    );

    if ($stmt->execute()) {
        $imported++;
    } else {
        $skipped++;
    }
}

$stmt->close();
fclose($h);

echo "Import finished. Imported={$imported} Skipped={$skipped} SellerID={$sellerId} File={$csvPath}\n";
