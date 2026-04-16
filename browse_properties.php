<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'buyer') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle favorites (POST-Redirect-GET to avoid duplicate submissions)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id'])) {
    $property_id = (int)$_POST['property_id'];
    $check = $conn->prepare("SELECT * FROM favorites WHERE user_id = ? AND property_id = ?");
    $check->bind_param("ii", $user_id, $property_id);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $remove = $conn->prepare("DELETE FROM favorites WHERE user_id = ? AND property_id = ?");
        $remove->bind_param("ii", $user_id, $property_id);
        $remove->execute();
    } else {
        $add = $conn->prepare("INSERT INTO favorites (user_id, property_id) VALUES (?, ?)");
        $add->bind_param("ii", $user_id, $property_id);
        $add->execute();
    }

    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    $redirect = 'browse_properties.php' . ($queryString !== '' ? ('?' . $queryString) : '');
    header('Location: ' . $redirect);
    exit();
}

// Search filters
$locationFilter = trim($_GET['location'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$minBedrooms = isset($_GET['bedrooms']) && is_numeric($_GET['bedrooms']) ? (int)$_GET['bedrooms'] : null;
$minBathrooms = isset($_GET['bathrooms']) && is_numeric($_GET['bathrooms']) ? (int)$_GET['bathrooms'] : null;
$minArea = isset($_GET['area']) && is_numeric($_GET['area']) ? (int)$_GET['area'] : null;
$maxPrice = isset($_GET['price']) && is_numeric($_GET['price']) ? (float)$_GET['price'] : null;
$sortBy = $_GET['sort_by'] ?? 'recommended';
$showOnlyRecommended = ($_GET['show_only_recommended'] ?? '0') === '1';
$allowedSort = ['recommended', 'price_low', 'price_high', 'newest'];
if (!in_array($sortBy, $allowedSort, true)) {
    $sortBy = 'recommended';
}

$features = ['bedrooms', 'bathrooms', 'area', 'price'];

function cosineSimilarity(array $a, array $b): float {
    $dot = 0.0;
    $normA = 0.0;
    $normB = 0.0;

    foreach ($a as $k => $v) {
        $bv = $b[$k] ?? 0;
        $dot += $v * $bv;
        $normA += $v * $v;
        $normB += $bv * $bv;
    }

    if ($normA <= 0 || $normB <= 0) {
        return 0.0;
    }

    return $dot / (sqrt($normA) * sqrt($normB));
}

// Fetch all available properties (for profile and normalization)
$allQuery = "SELECT * FROM properties WHERE approved = 1 AND availability_status = 'available'";
$allResult = $conn->query($allQuery);
$allProperties = [];
while ($row = $allResult->fetch_assoc()) {
    $allProperties[] = $row;
}

// Fetch filtered properties (for visible search results)
$query = "SELECT * FROM properties WHERE approved = 1 AND availability_status = 'available'";
$params = [];
$types = '';

if (!empty($locationFilter)) {
    $query .= " AND location LIKE ?";
    $params[] = "%$locationFilter%";
    $types .= 's';
}
if (!empty($typeFilter)) {
    $query .= " AND type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}
if ($minBedrooms !== null) {
    $query .= " AND bedrooms >= ?";
    $params[] = $minBedrooms;
    $types .= 'i';
}
if ($minBathrooms !== null) {
    $query .= " AND bathrooms >= ?";
    $params[] = $minBathrooms;
    $types .= 'i';
}
if ($minArea !== null) {
    $query .= " AND area >= ?";
    $params[] = $minArea;
    $types .= 'i';
}
if ($maxPrice !== null) {
    $query .= " AND price <= ?";
    $params[] = $maxPrice;
    $types .= 'd';
}

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$filteredProperties = [];
while ($row = $result->fetch_assoc()) {
    $filteredProperties[] = $row;
}

// Fetch user favorites and views
$favorites = [];
$fav_result = $conn->query("SELECT property_id FROM favorites WHERE user_id = " . (int)$user_id);
while ($f = $fav_result->fetch_assoc()) {
    $favorites[] = (int)$f['property_id'];
}

$viewCounts = [];
$viewStmt = $conn->prepare("SELECT property_id, COUNT(*) AS c FROM property_views WHERE user_id = ? GROUP BY property_id");
$viewStmt->bind_param('i', $user_id);
$viewStmt->execute();
$viewRes = $viewStmt->get_result();
while ($v = $viewRes->fetch_assoc()) {
    $viewCounts[(int)$v['property_id']] = (int)$v['c'];
}

$allById = [];
foreach ($allProperties as $p) {
    $allById[(int)$p['id']] = $p;
}

// Build weighted interaction profile: favorites carry stronger intent than views.
$interactionWeights = [];
foreach ($favorites as $pid) {
    $interactionWeights[$pid] = ($interactionWeights[$pid] ?? 0) + 3;
}
foreach ($viewCounts as $pid => $count) {
    $interactionWeights[$pid] = ($interactionWeights[$pid] ?? 0) + max(1, $count);
}

$hasProfile = !empty($interactionWeights);

$minVals = [];
$maxVals = [];
foreach ($features as $f) {
    $vals = [];
    foreach ($allProperties as $p) {
        $vals[] = is_numeric($p[$f]) ? (float)$p[$f] : 0.0;
    }
    $minVals[$f] = !empty($vals) ? min($vals) : 0.0;
    $maxVals[$f] = !empty($vals) ? max($vals) : 0.0;
}

$normalizeValue = function (float $value, string $feature) use ($minVals, $maxVals): float {
    $range = $maxVals[$feature] - $minVals[$feature];
    if ($range <= 0) {
        return 0.5;
    }
    return ($value - $minVals[$feature]) / $range;
};

$buildVector = function (array $property) use ($features, $normalizeValue): array {
    $vec = [];
    foreach ($features as $f) {
        $vec[$f] = $normalizeValue((float)($property[$f] ?? 0), $f);
    }
    return $vec;
};

$userProfileRaw = array_fill_keys($features, 0.0);
$totalInteractionWeight = 0.0;
$typeCounts = [];
$locationCounts = [];

if ($hasProfile) {
    foreach ($interactionWeights as $pid => $w) {
        if (!isset($allById[$pid])) {
            continue;
        }
        $ip = $allById[$pid];
        foreach ($features as $f) {
            $userProfileRaw[$f] += (float)($ip[$f] ?? 0) * $w;
        }

        $type = strtolower((string)($ip['type'] ?? ''));
        if ($type !== '') {
            $typeCounts[$type] = ($typeCounts[$type] ?? 0) + $w;
        }

        $loc = strtolower(trim((string)($ip['location'] ?? '')));
        if ($loc !== '') {
            $locationCounts[$loc] = ($locationCounts[$loc] ?? 0) + $w;
        }

        $totalInteractionWeight += $w;
    }

    if ($totalInteractionWeight > 0) {
        foreach ($features as $f) {
            $userProfileRaw[$f] /= $totalInteractionWeight;
        }
    }
}

$userProfileVec = [];
if ($hasProfile && $totalInteractionWeight > 0) {
    foreach ($features as $f) {
        $userProfileVec[$f] = $normalizeValue($userProfileRaw[$f], $f);
    }
}

$topTypes = [];
if (!empty($typeCounts)) {
    arsort($typeCounts);
    $topTypes = array_slice(array_keys($typeCounts), 0, 2);
}

$topLocation = '';
if (!empty($locationCounts)) {
    arsort($locationCounts);
    $topLocation = (string)array_key_first($locationCounts);
}
$topLocationKey = trim(explode(',', $topLocation)[0] ?? '');

// Popularity fallback for cold start users.
$popularityMap = [];
$popRes = $conn->query(
    "SELECT p.id, COALESCE(f.c,0) AS fav_c, COALESCE(v.c,0) AS view_c
     FROM properties p
     LEFT JOIN (SELECT property_id, COUNT(*) AS c FROM favorites GROUP BY property_id) f ON p.id = f.property_id
     LEFT JOIN (SELECT property_id, COUNT(*) AS c FROM property_views GROUP BY property_id) v ON p.id = v.property_id
     WHERE p.approved = 1 AND p.availability_status = 'available'"
);
while ($r = $popRes->fetch_assoc()) {
    $pid = (int)$r['id'];
    $popularityMap[$pid] = ((int)$r['fav_c'] * 2) + (int)$r['view_c'];
}

$maxPopularity = !empty($popularityMap) ? max($popularityMap) : 1;

$allScoredProperties = [];
$scoreById = [];
foreach ($allProperties as $p) {
    $pid = (int)$p['id'];
    if ($hasProfile && $totalInteractionWeight > 0) {
        $propertyVec = $buildVector($p);
        $score = cosineSimilarity($userProfileVec, $propertyVec);

        $pType = strtolower((string)($p['type'] ?? ''));
        if (in_array($pType, $topTypes, true)) {
            $score += 0.08;
        }

        $pLoc = strtolower((string)($p['location'] ?? ''));
        if ($topLocationKey !== '' && str_contains($pLoc, strtolower($topLocationKey))) {
            $score += 0.05;
        }

        if (isset($interactionWeights[$pid])) {
            $score *= 0.45;
        }

        $p['score'] = max(0.0, min(1.0, $score));
    } else {
        $basePopularity = $popularityMap[$pid] ?? 0;
        $p['score'] = $maxPopularity > 0 ? ($basePopularity / $maxPopularity) : 0.0;
    }

    // Mild recency boost for cold-start ties.
    if (!$hasProfile) {
        $recencyBoost = min(0.08, ((int)$p['id']) / 1000);
        $p['score'] = min(1.0, $p['score'] + $recencyBoost);
    }

    $allScoredProperties[] = $p;
    $scoreById[$pid] = $p['score'];
}

$rankedByRecommendation = $allScoredProperties;
usort($rankedByRecommendation, fn($a, $b) => ($b['score'] <=> $a['score']));

$properties = [];
foreach ($filteredProperties as $p) {
    $pid = (int)$p['id'];
    $p['score'] = $scoreById[$pid] ?? 0.0;
    $properties[] = $p;
}

$recommended = [];
$recommendedLimit = $showOnlyRecommended ? PHP_INT_MAX : 6;
foreach ($rankedByRecommendation as $p) {
    $pid = (int)$p['id'];
    if (isset($interactionWeights[$pid])) {
        continue;
    }
    $recommended[] = $p;
    if (count($recommended) >= $recommendedLimit) {
        break;
    }
}

if ($sortBy === 'price_low') {
    usort($recommended, fn($a, $b) => ((float)$a['price'] <=> (float)$b['price']));
} elseif ($sortBy === 'price_high') {
    usort($recommended, fn($a, $b) => ((float)$b['price'] <=> (float)$a['price']));
} elseif ($sortBy === 'newest') {
    usort($recommended, fn($a, $b) => ((int)$b['id'] <=> (int)$a['id']));
}

if ($sortBy === 'recommended') {
    usort($properties, fn($a, $b) => (($b['score'] ?? 0) <=> ($a['score'] ?? 0)));
} elseif ($sortBy === 'price_low') {
    usort($properties, fn($a, $b) => ((float)$a['price'] <=> (float)$b['price']));
} elseif ($sortBy === 'price_high') {
    usort($properties, fn($a, $b) => ((float)$b['price'] <=> (float)$a['price']));
} elseif ($sortBy === 'newest') {
    usort($properties, fn($a, $b) => ((int)$b['id'] <=> (int)$a['id']));
}
?>




<!DOCTYPE html>
<html>
<head>
    <title>Browse Properties | Dream Homes</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background: linear-gradient(180deg, #f3f8ff 0%, #f8f9fa 100%); }
        .property-img { height: 220px; object-fit: cover; width: 100%; }
        .property-card { box-shadow: 0 8px 22px rgba(13,110,253,0.08); border-radius: 12px; border: 0; }
        .match-score { font-size: 0.9rem; color: #0d6efd; font-weight: 600; }
        .engine-pill {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 999px;
            background: #e7f1ff;
            color: #0a58ca;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .section-title { font-weight: 700; }
        .why-box {
            background: #eef6ff;
            border-left: 3px solid #0d6efd;
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 0.85rem;
            color: #0b3f8a;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="mb-0">Find Your Dream Property</h2>
        <span class="engine-pill"><?= $hasProfile ? 'Personalized recommendation active' : 'Popularity recommendation active' ?></span>
    </div>
    <p class="text-muted mb-4">
        Recommendations are ranked from your activity (favorites and viewed properties). Search filters below narrow what you want to browse.
    </p>

    <!-- Filter Form -->
    <form method="get" class="row g-3 mb-4">
        <div class="col-md-2"><input type="number" name="bedrooms" class="form-control" placeholder="Min Bedrooms" value="<?= htmlspecialchars($_GET['bedrooms'] ?? '') ?>" min="0"></div>
        <div class="col-md-2"><input type="number" name="bathrooms" class="form-control" placeholder="Min Bathrooms" value="<?= htmlspecialchars($_GET['bathrooms'] ?? '') ?>" min="0"></div>
        <div class="col-md-2"><input type="number" name="area" class="form-control" placeholder="Min Area" value="<?= htmlspecialchars($_GET['area'] ?? '') ?>" min="0"></div>
        <div class="col-md-2"><input type="number" name="price" class="form-control" placeholder="Max Price" value="<?= htmlspecialchars($_GET['price'] ?? '') ?>" min="0"></div>
        <div class="col-md-2"><input type="text" name="location" class="form-control" placeholder="Location" value="<?= htmlspecialchars($locationFilter) ?>"></div>
        <div class="col-md-2">
            <select name="type" class="form-select">
                <option value="">All Types</option>
                <option value="apartment" <?= $typeFilter === 'apartment' ? 'selected' : '' ?>>Apartment</option>
                <option value="house" <?= $typeFilter === 'house' ? 'selected' : '' ?>>House</option>
                <option value="land" <?= $typeFilter === 'land' ? 'selected' : '' ?>>Land</option>
                <option value="commercial" <?= $typeFilter === 'commercial' ? 'selected' : '' ?>>Commercial</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="sort_by" class="form-select">
                <option value="recommended" <?= $sortBy === 'recommended' ? 'selected' : '' ?>>Sort: Recommended</option>
                <option value="price_low" <?= $sortBy === 'price_low' ? 'selected' : '' ?>>Sort: Price Low to High</option>
                <option value="price_high" <?= $sortBy === 'price_high' ? 'selected' : '' ?>>Sort: Price High to Low</option>
                <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Sort: Newest</option>
            </select>
        </div>
        <div class="col-md-3 d-flex align-items-center">
            <div class="form-check form-switch m-0">
                <input class="form-check-input" type="checkbox" id="show_only_recommended" name="show_only_recommended" value="1" <?= $showOnlyRecommended ? 'checked' : '' ?>>
                <label class="form-check-label" for="show_only_recommended">Only show recommended</label>
            </div>
        </div>
        <div class="col-md-3 d-grid"><button class="btn btn-primary">Apply Search Filters</button></div>
        <div class="col-md-3 d-grid"><a href="browse_properties.php" class="btn btn-outline-secondary">Reset Filters</a></div>
    </form>

    <?php if ($showOnlyRecommended): ?>
    <h4 class="section-title">Recommended For You</h4>
    <p class="text-muted">Recommendation mode is ON. Showing only personalized recommendations.</p>
    <div class="row mb-4">
        <?php if (!empty($recommended)): ?>
            <?php foreach ($recommended as $p):
                $photos = explode(',', $p['photo_paths']);
                $photo = trim($photos[0] ?? 'images/dream-home-logo.png');
                $isFav = in_array($p['id'], $favorites);
                $why = [];
                if (!empty($topTypes) && in_array(strtolower((string)$p['type']), $topTypes, true)) {
                    $why[] = 'Matches your preferred property type';
                }
                if ($topLocationKey !== '' && str_contains(strtolower((string)$p['location']), strtolower($topLocationKey))) {
                    $why[] = 'Close to your frequent location interest';
                }
                if ($hasProfile && $totalInteractionWeight > 0) {
                    $profilePrice = (float)($userProfileRaw['price'] ?? 0);
                    $propertyPrice = (float)($p['price'] ?? 0);
                    if ($profilePrice > 0 && abs($propertyPrice - $profilePrice) / $profilePrice <= 0.25) {
                        $why[] = 'Price is close to your usual budget range';
                    }
                }
                if (empty($why)) {
                    $why[] = 'High similarity with your activity pattern';
                }
            ?>
            <div class="col-md-4 mb-4">
                <div class="card property-card">
                    <img src="<?= htmlspecialchars($photo) ?>" class="property-img" alt="Property">
                    <div class="card-body">
                        <div class="why-box">Why recommended: <?= htmlspecialchars($why[0]) ?></div>
                        <h5 class="card-title"><?= htmlspecialchars($p['title']) ?></h5>
                        <p><?= htmlspecialchars($p['location']) ?> | <?= htmlspecialchars($p['type']) ?></p>
                        <p>Rs. <?= number_format($p['price']) ?> | <?= $p['area'] ?> sq ft</p>
                        <p><?= $p['bedrooms'] ?> Beds | <?= $p['bathrooms'] ?> Baths</p>
                        <p class="match-score">Recommendation Score: <?= (int)round(($p['score'] ?? 0) * 100) ?>%</p>
                        <a href="property_details.php?id=<?= $p['id'] ?>" class="btn btn-outline-primary w-100 mb-2">View Details</a>
                        <form method="post">
                            <input type="hidden" name="property_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn <?= $isFav ? 'btn-danger' : 'btn-outline-success' ?> w-100">
                                <?= $isFav ? 'Remove from Favorites' : 'Add to Favorites' ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info">No personalized recommendations yet. View or favorite some properties first.</div>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <h4 class="section-title">All Search Results</h4>
    <p class="text-muted">Recommendation mode is OFF. Showing normal search results.</p>
    <div class="row">
        <?php if (!empty($properties)): ?>
            <?php foreach ($properties as $p):
                $photos = explode(',', $p['photo_paths']);
                $photo = trim($photos[0] ?? 'images/dream-home-logo.png');
                $isFav = in_array($p['id'], $favorites);
            ?>
            <div class="col-md-4 mb-4">
                <div class="card property-card">
                    <img src="<?= htmlspecialchars($photo) ?>" class="property-img" alt="Property">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($p['title']) ?></h5>
                        <p><?= htmlspecialchars($p['location']) ?> | <?= htmlspecialchars($p['type']) ?></p>
                        <p>Rs. <?= number_format($p['price']) ?> | <?= $p['area'] ?> sq ft</p>
                        <p><?= $p['bedrooms'] ?> Beds | <?= $p['bathrooms'] ?> Baths</p>
                        <p class="match-score">Recommendation Score: <?= (int)round(($p['score'] ?? 0) * 100) ?>%</p>
                        <a href="property_details.php?id=<?= $p['id'] ?>" class="btn btn-outline-primary w-100 mb-2">View Details</a>
                        <form method="post">
                            <input type="hidden" name="property_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn <?= $isFav ? 'btn-danger' : 'btn-outline-success' ?> w-100">
                                <?= $isFav ? 'Remove from Favorites' : 'Add to Favorites' ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info text-center">No properties matched your search filters.</div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
