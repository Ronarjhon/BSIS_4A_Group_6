<?php
include 'config.php';

$filterDate = $_GET['filter_date'] ?? date('Y-m-d');
$searchTerm = trim($_GET['search_term'] ?? '');
$filterStatus = $_GET['status'] ?? '';

$query = "SELECT id, name, date, check_in_time, check_out_time, status, created_at 
          FROM attendance WHERE 1=1";

$params = [];
$types = '';

if (!empty($filterDate)) {
    $query .= " AND date = ?";
    $params[] = $filterDate;
    $types .= 's';
}

if (!empty($searchTerm)) {
    $query .= " AND name LIKE ?";
    $params[] = '%' . $searchTerm . '%';
    $types .= 's';
}

if (!empty($filterStatus)) {
    if ($filterStatus === 'present') {
        $query .= " AND (LOWER(status) LIKE ? OR LOWER(status) LIKE ?)";
        $params[] = '%present%';
        $params[] = '%late%';
        $types .= 'ss';
    } elseif ($filterStatus === 'undertime') {
        $query .= " AND LOWER(status) LIKE ?";
        $params[] = '%halfday%';
        $types .= 's';
    } else {
        $query .= " AND LOWER(status) LIKE ?";
        $params[] = '%' . strtolower($filterStatus) . '%';
        $types .= 's';
    }
}

$query .= " ORDER BY date DESC, COALESCE(check_out_time, check_in_time) DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

function formatTime($time) {
    if (!$time) return '—';
    return date('h:i A', strtotime($time));
}

$count = 1;
while ($row = $result->fetch_assoc()) {
    $status = strtolower($row['status']);
    $class = "bg-secondary";

    if (str_contains($status, "present") || str_contains($status, "late")) $class = "bg-success";
    elseif (str_contains($status, "absent")) $class = "bg-danger";
    elseif (str_contains($status, "on leave")) $class = "bg-warning";
    elseif (str_contains($status, "undertime") || str_contains($status, "halfday")) $class = "bg-info";

    echo "<tr>
        <td>{$count}</td>
        <td>{$row['name']}</td>
        <td>{$row['date']}</td>
        <td>" . formatTime($row['check_in_time']) . "</td>
        <td>" . formatTime($row['check_out_time']) . "</td>
        <td><span class='badge {$class}'>{$row['status']}</span></td>
        <td>" . date('Y-m-d h:i A', strtotime($row['created_at'])) . "</td>
    </tr>";

    $count++;
}