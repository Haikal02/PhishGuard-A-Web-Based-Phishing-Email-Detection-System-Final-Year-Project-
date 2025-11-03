<?php
session_start();
$timeout_duration = 600; // 10 minutes

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=true");
    exit;
}
$_SESSION['LAST_ACTIVITY'] = time();

require 'includes/db.php';

// Session & login check
if (!isset($_SESSION['email']) || !isset($_SESSION['verified']) || $_SESSION['verified'] !== true || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

$filterMonth = $_GET['month'] ?? null;
$filterClause = '';
$params = [$userId];

if ($filterMonth) {
    $filterClause = " AND DATE_FORMAT(scan_date, '%Y-%m') = ?";
    $params[] = $filterMonth;
}

// Get scan counts by threat level
$threatStmt = $pdo->prepare("
    SELECT threat_level, COUNT(*) as count
    FROM scans
    WHERE user_id = ? $filterClause
    GROUP BY threat_level
");
$threatStmt->execute($params);
$threatCounts = $threatStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Monthly breakdown for chart
$monthlyStmt = $pdo->prepare("
    SELECT DATE_FORMAT(scan_date, '%Y-%m') AS month, threat_level, COUNT(*) as count
    FROM scans
    WHERE user_id = ?
    GROUP BY month, threat_level
    ORDER BY month ASC
");
$monthlyStmt->execute([$userId]);
$monthlyData = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);

// Organize monthly chart data
$months = [];
$data = ['Low' => [], 'Medium' => [], 'High' => []];

foreach ($monthlyData as $row) {
    $month = $row['month'];
    $level = $row['threat_level'];
    if (!in_array($month, $months)) $months[] = $month;

    foreach (['Low', 'Medium', 'High'] as $lvl) {
        $data[$lvl][$month] = $data[$lvl][$month] ?? 0;
    }
    $data[$level][$month] = $row['count'];
}

// Fill missing months with 0
foreach ($data as $level => $series) {
    foreach ($months as $m) {
        $data[$level][$m] = $data[$level][$m] ?? 0;
    }
}

include 'includes/navbar.php';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Threat Analytics - PhishGuard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>📊 Threat Analytics</h3>
    </div>

    <!-- Filter -->
    <form method="GET" class="row g-2 align-items-center mb-3">
        <div class="col-auto">
            <label for="month" class="col-form-label">📅 Filter by Month:</label>
        </div>
        <div class="col-auto">
            <input type="month" id="month" name="month" class="form-control" value="<?= htmlspecialchars($filterMonth) ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Apply</button>
            <a href="threat_analytics.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <!-- Line Chart -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-dark text-white">
            Monthly Threat Breakdown (Line Chart)
        </div>
        <div class="card-body">
            <canvas id="lineChart" height="100"></canvas>
        </div>
    </div>

    <!-- Bar Chart -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-info text-white">
            Threat Level Statistics (Bar Chart)
        </div>
        <div class="card-body">
            <canvas id="barChart" height="90"></canvas>
        </div>
    </div>

    <!-- Export -->
    <div class="text-end mb-5">
        <button id="exportCSV" class="btn btn-outline-secondary me-2">⬇ Export CSV</button>
        <button id="exportPDF" class="btn btn-outline-danger">📄 Export PDF</button>
    </div>
</div>

<!-- Logout Modal -->
<div class="modal fade" id="logoutConfirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Confirm Logout</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">Are you sure you want to logout?</div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="logout.php" class="btn btn-danger">Yes, Logout</a>
            </div>
        </div>
    </div>
</div>

<!-- Charts Script -->
<script>
const months = <?= json_encode($months) ?>;
const lowData = <?= json_encode(array_values($data['Low'])) ?>;
const mediumData = <?= json_encode(array_values($data['Medium'])) ?>;
const highData = <?= json_encode(array_values($data['High'])) ?>;

// Line chart
new Chart(document.getElementById('lineChart'), {
    type: 'line',
    data: {
        labels: months,
        datasets: [
            { label: 'Low', data: lowData, borderColor: '#28a745', backgroundColor: '#28a74533', tension: 0.3 },
            { label: 'Medium', data: mediumData, borderColor: '#ffc107', backgroundColor: '#ffc10733', tension: 0.3 },
            { label: 'High', data: highData, borderColor: '#dc3545', backgroundColor: '#dc354533', tension: 0.3 }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top' }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});

// Bar chart
new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: {
        labels: Object.keys(<?= json_encode($threatCounts) ?>),
        datasets: [{
            label: 'Threat Count',
            data: Object.values(<?= json_encode($threatCounts) ?>),
            backgroundColor: ['#28a745', '#ffc107', '#dc3545']
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: {
            legend: { display: false }
        }
    }
});
</script>

<!-- Export Script -->
<script>
document.getElementById('exportCSV').addEventListener('click', function () {
    const rows = [ ['Month', 'Low', 'Medium', 'High'] ];
    for (let i = 0; i < months.length; i++) {
        rows.push([months[i], lowData[i], mediumData[i], highData[i]]);
    }
    let csv = rows.map(e => e.join(",")).join("\n");
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = "phishguard_threats.csv";
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
});

document.getElementById('exportPDF').addEventListener('click', async function () {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    doc.setFontSize(14);
    doc.text("PhishGuard Threat Analytics", 20, 20);
    const chart = document.getElementById('lineChart');
    const img = chart.toDataURL("image/png");
    doc.addImage(img, "PNG", 15, 30, 180, 80);
    doc.save("phishguard_analytics.pdf");
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>


<?php include 'includes/footer.php'; ?>
</body>
</html>
