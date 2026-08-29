<?php
/**
 * includes/property-filter.php
 * Builds and runs the property search query from $_GET filters.
 * Requires $pdo to already be available. Produces:
 *   $properties, $total, $page, $totalPages, $favoriteIds
 * Only ever uses PDO prepared statements — never raw string concatenation of user input.
 */

$keyword   = trim($_GET['keyword'] ?? '');
$location  = trim($_GET['location'] ?? '');
$type      = trim($_GET['type'] ?? '');
$purpose   = trim($_GET['purpose'] ?? '');
$minPrice  = $_GET['min_price'] ?? '';
$maxPrice  = $_GET['max_price'] ?? '';
$bedrooms  = $_GET['bedrooms'] ?? '';
$bathrooms = $_GET['bathrooms'] ?? '';
$sort      = $_GET['sort'] ?? 'newest';

$where  = ["p.status = 'approved'"];
$params = [];

if ($keyword !== '') {
    $where[] = "(p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}
if ($location !== '') {
    $where[] = "(p.city LIKE ? OR p.area_name LIKE ? OR p.address LIKE ?)";
    $params[] = "%$location%";
    $params[] = "%$location%";
    $params[] = "%$location%";
}
if ($type !== '') {
    $where[] = "pt.name = ?";
    $params[] = $type;
}
if ($purpose === 'sale' || $purpose === 'rent') {
    $where[] = "p.purpose = ?";
    $params[] = $purpose;
}
if ($minPrice !== '' && is_numeric($minPrice)) {
    $where[] = "p.price >= ?";
    $params[] = $minPrice;
}
if ($maxPrice !== '' && is_numeric($maxPrice)) {
    $where[] = "p.price <= ?";
    $params[] = $maxPrice;
}
if ($bedrooms !== '' && is_numeric($bedrooms)) {
    $where[] = "p.bedrooms >= ?";
    $params[] = $bedrooms;
}
if ($bathrooms !== '' && is_numeric($bathrooms)) {
    $where[] = "p.bathrooms >= ?";
    $params[] = $bathrooms;
}

$whereSql = implode(' AND ', $where);

$orderBy = "p.created_at DESC";
if ($sort === 'price_asc')  $orderBy = "p.price ASC";
if ($sort === 'price_desc') $orderBy = "p.price DESC";
if ($sort === 'newest')     $orderBy = "p.created_at DESC";

// Total count for pagination
$countSql = "SELECT COUNT(*) c FROM properties p LEFT JOIN property_types pt ON pt.id = p.property_type_id WHERE $whereSql";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = (int)$stmt->fetch()['c'];

[$offset, $page, $totalPages] = paginate($total, 9);

$sql = "SELECT p.*, pt.name AS type_name FROM properties p
        LEFT JOIN property_types pt ON pt.id = p.property_type_id
        WHERE $whereSql
        ORDER BY $orderBy
        LIMIT $offset, 9";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$properties = $stmt->fetchAll();

$favoriteIds = [];
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT property_id FROM favorites WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $favoriteIds = array_column($stmt->fetchAll(), 'property_id');
}
