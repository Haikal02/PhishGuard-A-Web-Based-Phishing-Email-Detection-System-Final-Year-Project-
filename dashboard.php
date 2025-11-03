<?php
session_start();
$timeout_duration = 600; // 10 minutes timeout

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=true");
    exit;
}
$_SESSION['LAST_ACTIVITY'] = time();

require 'includes/db.php';

if (!isset($_SESSION['email']) || !isset($_SESSION['verified']) || $_SESSION['verified'] !== true || !isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$email = $_SESSION['email'];
$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$scanSuccess = isset($_GET['scan']) && $_GET['scan'] === 'success';

$stmt = $pdo->prepare("SELECT * FROM scans WHERE user_id = ? ORDER BY scan_date DESC");
$stmt->execute([$userId]);
$scans = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/navbar.php';

// Summary stats
$lowCount = $mediumCount = $highCount = 0;
foreach ($scans as $scan) {
    if ($scan['threat_level'] === 'Low') $lowCount++;
    elseif ($scan['threat_level'] === 'Medium') $mediumCount++;
    elseif ($scan['threat_level'] === 'High') $highCount++;
}
$totalScans = count($scans);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - PhishGuard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>👋 Welcome, <?= htmlspecialchars($username) ?></h3>
    </div>

    <!-- Alerts -->
    <?php if ($scanSuccess): ?>
        <div class="alert alert-success">✅ Email scanned successfully and stored in history.</div>
    <?php elseif (isset($_GET['deleted']) && $_GET['deleted'] === 'true'): ?>
        <div class="alert alert-warning">🗑️ Scan record deleted successfully.</div>
    <?php elseif (isset($_GET['error']) && $_GET['error'] === 'database'): ?>
        <div class="alert alert-danger">❌ Database error occurred. Please try again.</div>
    <?php endif; ?>

    <!-- Summary Section -->
    <?php if ($totalScans > 0): ?>
    <div class="row text-center mb-4">
        <div class="col-md-4">
            <div class="card border-success shadow-sm">
                <div class="card-body">
                    <h5 class="text-success fw-bold"><?= $lowCount ?></h5>
                    <p class="mb-0 text-muted">Low Risk</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-warning shadow-sm">
                <div class="card-body">
                    <h5 class="text-warning fw-bold"><?= $mediumCount ?></h5>
                    <p class="mb-0 text-muted">Medium Risk</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-danger shadow-sm">
                <div class="card-body">
                    <h5 class="text-danger fw-bold"><?= $highCount ?></h5>
                    <p class="mb-0 text-muted">High Risk</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Scan New Email -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-primary text-white">
            <strong>✉️ Scan a New Email</strong>
        </div>
        <div class="card-body">
            <form action="scan.php" method="POST">
                <div class="mb-3">
                    <label for="email_content" class="form-label">Paste Email Content:</label>
                    <textarea id="email_content" name="email_content" class="form-control" rows="6" required></textarea>
                </div>
                <button type="submit" class="btn btn-success">🔍 Scan Email</button>
            </form>
        </div>
    </div>

    <!-- Threat History Table -->
    <div class="card shadow">
        <div class="card-header bg-secondary text-white">
            <strong>📂 Email Threat History</strong>
        </div>
        <div class="card-body p-0">
            <?php if (empty($scans)): ?>
                <p class="p-3 mb-0">No scans found yet.</p>
            <?php else: ?>
                <table class="table table-striped table-hover mb-0 align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Email Snippet</th>
                            <th>Threat</th>
                            <th>Score</th>
                            <th>ML</th>
                            <th>Link</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($scans as $row): ?>
                            <?php
                            $reasons = $row['reasons'] ?? '[]';
                            $reasons_decoded = json_decode($reasons, true);
                            if (!is_array($reasons_decoded)) $reasons_decoded = [];
                            $rowColor = match($row['threat_level']) {
                                'High' => 'table-danger',
                                'Medium' => 'table-warning',
                                'Low' => 'table-success',
                                default => ''
                            };
                            ?>
                            <tr class="<?= $rowColor ?>">
                                <td><?= date('Y-m-d H:i', strtotime($row['scan_date'])) ?></td>
                                <td>
                                    <a href="#" class="view-snippet text-decoration-none fw-semibold"
                                       data-id="<?= $row['id'] ?>"
                                       data-content="<?= htmlspecialchars($row['email_content']) ?>"
                                       data-threat="<?= $row['threat_level'] ?>"
                                       data-score="<?= $row['phishing_score'] ?>"
                                       data-ml="<?= $row['ml_score'] ?>"
                                       data-link="<?= $row['link_score'] ?>"
                                       data-reasons="<?= htmlspecialchars(json_encode($reasons_decoded), ENT_QUOTES) ?>">
                                       <?= htmlspecialchars(substr($row['email_content'], 0, 60)) ?>...
                                    </a>
                                </td>
                                <td><span class="badge bg-<?= ['Low'=>'success','Medium'=>'warning','High'=>'danger'][$row['threat_level']] ?>"><?= $row['threat_level'] ?></span></td>
                                <td><?= $row['phishing_score'] ?>%</td>
                                <td><?= round($row['ml_score'] * 100, 1) ?>%</td>
                                <td><?= round($row['link_score'] * 100, 1) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Threat Details Modal -->
<div class="modal fade" id="emailModal" tabindex="-1" aria-labelledby="emailModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="emailModalLabel">📧 Email Analysis Details</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="emailDetails" class="mb-3 small"></div>
        <p><strong>Threat Level:</strong> <span id="modalThreatLevel"></span></p>
        <p><strong>Total Score:</strong> <span id="modalScore"></span></p>

        <div class="mt-3">
            <strong>Score Contribution:</strong>
            <div class="progress">
                <div id="mlBar" class="progress-bar bg-info"></div>
                <div id="linkBar" class="progress-bar bg-warning"></div>
            </div>
            <small><span id="modalMLScore"></span> (ML) + <span id="modalLinkScore"></span> (Links)</small>
        </div>

        <div class="mt-3"><strong>Recommendation:</strong> <span id="modalRecommendation"></span></div>
        <hr>
        <div><strong>Reasons:</strong><ul id="modalReasons" class="mt-2 ps-3 small"></ul></div>
      </div>
      <div class="modal-footer">
        <form id="deleteForm" method="POST" action="delete_scan.php">
            <input type="hidden" name="scan_id" id="modalScanId">
            <button type="button" class="btn btn-danger" id="confirmDeleteBtn">🗑️ Delete</button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Delete Confirmation -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">Confirm Deletion</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">Are you sure you want to delete this record?</div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-danger" id="modalDeleteConfirmBtn">Delete</button>
      </div>
    </div>
  </div>
</div>

<!-- JS Logic -->
<script>
document.querySelectorAll('.view-snippet').forEach(link => {
    link.addEventListener('click', function () {
        const content = this.dataset.content;
        const score = this.dataset.score;
        const threat = this.dataset.threat;
        const mlScore = parseFloat(this.dataset.ml) * 100;
        const linkScore = parseFloat(this.dataset.link) * 100;
        const scanId = this.dataset.id;
        let reasons = this.dataset.reasons;

        let reasonsList = [];
        try { reasonsList = JSON.parse(reasons); if (!Array.isArray(reasonsList)) reasonsList = []; } catch { reasonsList = []; }

        const reasonsHtml = reasonsList.length > 0
            ? reasonsList.map(r => `<li>${r.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</li>`).join('')
            : '<li>No suspicious elements detected</li>';

        document.getElementById('modalReasons').innerHTML = reasonsHtml;

        // Highlight URLs and keywords
        const keywords = ['urgent','verify','click','reset','password','account','login','alert','bank','secure','update','suspended','paypal','billing'];
        let highlighted = content.replace(/(https?:\/\/[^\s]+)/gi, '<span class="text-primary fw-bold">$1</span>');
        keywords.forEach(k => {
            const re = new RegExp(`\\b${k}\\b`, 'gi');
            highlighted = highlighted.replace(re, `<mark>${k}</mark>`);
        });

        document.getElementById('modalScanId').value = scanId;
        document.getElementById('emailDetails').innerHTML = highlighted;
        document.getElementById('modalThreatLevel').textContent = threat;
        document.getElementById('modalScore').textContent = score + '%';

        document.getElementById('mlBar').style.width = mlScore + '%';
        document.getElementById('mlBar').textContent = "ML " + mlScore.toFixed(1) + "%";
        document.getElementById('linkBar').style.width = linkScore + '%';
        document.getElementById('linkBar').textContent = "Links " + linkScore.toFixed(1) + "%";

        document.getElementById('modalMLScore').textContent = mlScore.toFixed(1) + '%';
        document.getElementById('modalLinkScore').textContent = linkScore.toFixed(1) + '%';

        let rec = "✅ Safe email. No immediate action needed.";
        if (threat === 'High') rec = "⚠️ High Risk! Do not click or reply.";
        else if (threat === 'Medium') rec = "⚠️ Moderate risk. Verify sender first.";
        document.getElementById('modalRecommendation').textContent = rec;

        new bootstrap.Modal(document.getElementById('emailModal')).show();
    });
});

document.getElementById('confirmDeleteBtn')?.addEventListener('click', () => {
    new bootstrap.Modal(document.getElementById('deleteConfirmModal')).show();
});
document.getElementById('modalDeleteConfirmBtn')?.addEventListener('click', () => {
    document.getElementById('deleteForm').submit();
});

// Auto-dismiss alert
setTimeout(() => document.querySelector('.alert')?.remove(), 4000);
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
