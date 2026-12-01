<?php
session_start();
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/staff_contract_pdf.php';

/* ===============================
   AUTHORIZATION
================================ */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    http_response_code(403);
    exit('Forbidden');
}

/* ===============================
   FETCH ALL CONTRACTS
================================ */
$sql = "
    SELECT
        c.id,
        c.status,
        c.signed_at,
        c.pdf_path,
        a.full_name,
        a.email,
        a.profile_photo,
        a.position
    FROM employment_contracts c
    JOIN admins a ON a.id = c.admin_id
    ORDER BY
        CASE c.status
            WHEN 'pending' THEN 1
            WHEN 'signed' THEN 2
            ELSE 3
        END,
        c.signed_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->execute();
$contracts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get counts for stats
$totalContracts = count($contracts);
$signedContracts = count(array_filter($contracts, fn($c) => $c['status'] === 'signed'));
$pendingContracts = count(array_filter($contracts, fn($c) => $c['status'] === 'pending'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xander - Employment Contracts</title>

    <!-- Xander Color Variables -->
    <style>
        :root {
            --deep-navy: #012F6B;
            --secondary-blue: #254D81;
            --dark-blue: #002765;
            --gold: #F2A65A;
            --white: #FFFFFF;
            --light-bg: #f8fafc;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --success: #2e7d32;
            --danger: #c62828;
            --warning: #ed6c02;
            --info: #0288d1;
            --border-light: #e2e8f0;
        }
    </style>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(180deg, var(--white) 0%, #f0f4f8 100%);
            color: var(--text-dark);
            min-height: 100vh;
            overflow: hidden;
        }

        /* ===== XANDER HEADER ===== */
        .xander-header {
            background: linear-gradient(135deg, var(--deep-navy) 0%, var(--secondary-blue) 100%);
            padding: 12px 0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 3px solid var(--gold);
        }

        .header-container {
            max-width: 100%;
            margin: 0 auto;
            padding: 0 24px;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logo-main {
            font-size: 2rem;
            font-weight: 800;
            color: var(--white);
            letter-spacing: 1px;
            position: relative;
            display: inline-block;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .logo-main::after {
            content: '📄';
            position: absolute;
            top: -8px;
            right: -35px;
            font-size: 1.8rem;
            filter: drop-shadow(2px 2px 2px rgba(0,0,0,0.3));
        }

        .logo-subtitle {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--gold);
            letter-spacing: 1px;
            border-left: 3px solid var(--gold);
            padding-left: 20px;
            text-transform: uppercase;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        }

        /* ===== MAIN CONTAINER ===== */
        .main-container {
            height: calc(100vh - 80px);
            padding: 20px 24px 0 24px;
            display: flex;
            flex-direction: column;
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-shrink: 0;
        }

        .page-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--deep-navy);
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }

        .page-title i {
            color: var(--gold);
            font-size: 28px;
        }

        .stats-container {
            display: flex;
            gap: 15px;
        }

        .stat-card {
            background: var(--white);
            padding: 10px 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(1, 47, 107, 0.1);
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid var(--border-light);
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--deep-navy) 0%, var(--secondary-blue) 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 20px;
        }

        .stat-info h3 {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
            color: var(--deep-navy);
            line-height: 1.2;
        }

        .stat-info p {
            margin: 0;
            color: var(--text-muted);
            font-size: 12px;
        }

        /* ===== SEARCH & FILTERS ===== */
        .filters-section {
            background: var(--white);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(1, 47, 107, 0.08);
            border: 1px solid var(--border-light);
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            align-items: center;
            flex-shrink: 0;
        }

        .search-wrapper {
            flex: 1;
            min-width: 300px;
            position: relative;
        }

        .search-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 16px;
        }

        #searchBox {
            width: 100%;
            padding: 10px 16px 10px 42px;
            border: 2px solid var(--border-light);
            border-radius: 8px;
            font-size: 14px;
        }

        #searchBox:focus {
            outline: none;
            border-color: var(--gold);
        }

        .filter-badge {
            background: var(--light-bg);
            padding: 6px 12px;
            border-radius: 6px;
            color: var(--text-muted);
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .filter-badge:hover {
            background: var(--border-light);
        }

        .filter-badge.active {
            background: var(--deep-navy);
            color: var(--white);
        }

        .filter-badge.active i {
            color: var(--gold);
        }

        /* ===== TABLE CARD ===== */
        .table-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(1, 47, 107, 0.1);
            border: 1px solid var(--border-light);
            overflow: hidden;
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .table-responsive {
            flex: 1;
            overflow: auto;
            position: relative;
        }

        /* Table headers */
        th {
            background: linear-gradient(135deg, #f8fafc 0%, #eef2f6 100%);
            color: var(--deep-navy);
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 14px 12px;
            position: sticky;
            top: 0;
            z-index: 10;
            white-space: nowrap;
            border-bottom: 2px solid var(--gold);
            border-right: 1px solid #dee2e6;
            text-align: left;
        }

        th:last-child {
            border-right: none;
        }

        th i {
            margin-left: 4px;
            color: var(--gold);
        }

        th.sortable {
            cursor: pointer;
            transition: background 0.2s ease;
        }

        th.sortable:hover {
            background: linear-gradient(135deg, #eef2f6 0%, #e2e8f0 100%);
        }

        /* Table cells */
        td {
            padding: 12px 12px;
            border-bottom: 1px solid var(--border-light);
            border-right: 1px solid #f1f3f5;
            vertical-align: middle;
            background: var(--white);
            white-space: nowrap;
        }

        td:last-child {
            border-right: none;
        }

        tr:hover td {
            background: rgba(242, 166, 90, 0.02);
        }

        /* Profile image */
        .employee-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profile-img-container {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--gold);
            flex-shrink: 0;
        }

        .profile-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-placeholder {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary-blue) 0%, var(--deep-navy) 100%);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
        }

        .employee-details {
            display: flex;
            flex-direction: column;
        }

        .employee-name {
            font-weight: 600;
            color: var(--text-dark);
        }

        .employee-position {
            font-size: 11px;
            color: var(--text-muted);
        }

        /* Status badges */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            min-width: 80px;
            text-align: center;
        }

        .status-signed {
            background: linear-gradient(135deg, #d1e7dd 0%, #c3e6cb 100%);
            color: #0a3622;
            border-left: 3px solid var(--success);
        }

        .status-pending {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #58151c;
            border-left: 3px solid var(--danger);
        }

        /* Date display */
        .date-display {
            display: flex;
            flex-direction: column;
        }

        .date-main {
            font-weight: 500;
            color: var(--text-dark);
        }

        .date-small {
            font-size: 11px;
            color: var(--text-muted);
        }

        /* Download button */
        .btn-download {
            background: linear-gradient(135deg, var(--deep-navy) 0%, var(--secondary-blue) 100%);
            color: var(--white);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
            border: none;
            white-space: nowrap;
        }

        .btn-download:hover {
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--deep-navy) 100%);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(1, 47, 107, 0.2);
        }

        .btn-download i {
            font-size: 14px;
        }

        .btn-disabled {
            background: #e9ecef;
            color: #6c757d;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: not-allowed;
            opacity: 0.6;
        }

        /* Empty state */
        .empty-state {
            padding: 60px 20px;
            text-align: center;
        }

        .empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
            color: var(--text-muted);
        }

        .empty-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .empty-text {
            color: var(--text-muted);
            font-size: 14px;
        }

        /* Loading overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            display: none;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid var(--border-light);
            border-radius: 50%;
            border-top-color: var(--deep-navy);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Back button */
        .back-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--white);
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            color: var(--white);
        }

        /* Alert messages */
        .alert {
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 16px;
            border: none;
            font-weight: 500;
            flex-shrink: 0;
        }

        .alert-success {
            background: linear-gradient(135deg, #d1e7dd 0%, #c3e6cb 100%);
            color: #0a3622;
            border-left: 4px solid var(--success);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-container {
                padding: 0 16px;
            }

            .logo-main {
                font-size: 1.5rem;
            }

            .logo-main::after {
                right: -25px;
                font-size: 1.3rem;
            }

            .logo-subtitle {
                font-size: 1rem;
                padding-left: 12px;
            }

            .stats-container {
                gap: 8px;
            }

            .stat-card {
                padding: 8px 12px;
            }

            .stat-icon {
                width: 32px;
                height: 32px;
                font-size: 16px;
            }

            .stat-info h3 {
                font-size: 16px;
            }

            .stat-info p {
                font-size: 10px;
            }
        }
    </style>
</head>

<body>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="spinner"></div>
</div>

<!-- Xander Header -->
<div class="xander-header">
    <div class="header-container d-flex justify-content-between align-items-center">
        <div class="logo-container">
            <div class="logo-main">XANDER</div>
            <div class="logo-subtitle">EMPLOYMENT CONTRACTS</div>
        </div>
        <!-- <a href="staff-management.php" class="back-btn">
            <i class="bi bi-arrow-left"></i> Back to Staff
        </a> -->
    </div>
</div>

<div class="main-container">

    <!-- Page Header with Stats -->
    <div class="page-header">
        <h1 class="page-title">
            <i class="bi bi-file-text-fill"></i>
            Employment Contracts
        </h1>

        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-file-text"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $totalContracts ?></h3>
                    <p>Total</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $signedContracts ?></h3>
                    <p>Signed</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $pendingContracts ?></h3>
                    <p>Pending</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="filters-section">
        <div class="search-wrapper">
            <i class="bi bi-search"></i>
            <input type="text" id="searchBox" class="form-control" placeholder="Search by employee, email, position...">
        </div>

        <div class="filter-badge active" onclick="filterByStatus('all')">
            <i class="bi bi-files"></i> All
        </div>
        <div class="filter-badge" onclick="filterByStatus('signed')">
            <i class="bi bi-check-circle"></i> Signed
        </div>
        <div class="filter-badge" onclick="filterByStatus('pending')">
            <i class="bi bi-clock"></i> Pending
        </div>
    </div>

    <!-- Contracts Table -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="table" id="contractsTable">
                <thead>
                    <tr>
                        <th class="sortable" onclick="sortTable(0)" style="min-width: 250px;">
                            Employee <i class="bi bi-arrow-down-up"></i>
                        </th>
                        <th style="min-width: 200px;">Email</th>
                        <th class="sortable" onclick="sortTable(2)" style="min-width: 120px;">
                            Status <i class="bi bi-arrow-down-up"></i>
                        </th>
                        <th class="sortable" onclick="sortTable(3)" style="min-width: 150px;">
                            Signed Date <i class="bi bi-arrow-down-up"></i>
                        </th>
                        <th style="min-width: 120px;">Contract</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($contracts)): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <div class="empty-icon">📄</div>
                                <div class="empty-title">No Contracts Found</div>
                                <div class="empty-text">Employment contracts will appear here once created</div>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($contracts as $c): ?>
                        <tr data-status="<?= $c['status'] ?>">
                            <td>
                                <div class="employee-info">
                                    <?php if (!empty($c['profile_photo'])): ?>
                                    <div class="profile-img-container">
                                        <img src="../uploads/<?= htmlspecialchars($c['profile_photo']) ?>"
                                             alt="Profile" class="profile-img">
                                    </div>
                                    <?php else: ?>
                                    <div class="profile-placeholder">
                                        <?= strtoupper(substr($c['full_name'] ?? 'U', 0, 1)) ?>
                                    </div>
                                    <?php endif; ?>
                                    <div class="employee-details">
                                        <span class="employee-name"><?= htmlspecialchars($c['full_name'] ?? 'N/A') ?></span>
                                        <span class="employee-position"><?= htmlspecialchars($c['position'] ?? 'No position') ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($c['email'] ?? '') ?></td>
                            <td>
                                <span class="status-badge status-<?= $c['status'] === 'signed' ? 'signed' : 'pending' ?>">
                                    <?= strtoupper($c['status'] ?? 'PENDING') ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($c['signed_at']): ?>
                                <div class="date-display">
                                    <span class="date-main"><?= date('M d, Y', strtotime($c['signed_at'])) ?></span>
                                    <span class="date-small"><?= date('H:i', strtotime($c['signed_at'])) ?></span>
                                </div>
                                <?php else: ?>
                                <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $pdfUrl = $c['status'] === 'signed' ? staff_contract_pdf_url($c['pdf_path']) : null; ?>
                                <?php if ($pdfUrl !== null): ?>
                                <a class="btn-download" href="<?= htmlspecialchars($pdfUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                                    <i class="bi bi-file-pdf"></i> Download PDF
                                </a>
                                <?php else: ?>
                                <span class="btn-disabled">
                                    <i class="bi bi-file-pdf"></i> Not Available
                                </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchBox').addEventListener('keyup', function() {
    let value = this.value.toLowerCase();
    let rows = document.querySelectorAll('#contractsTable tbody tr');

    rows.forEach(row => {
        if (row.querySelector('td[colspan]')) return; // Skip empty state row
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(value) ? '' : 'none';
    });
});

// Filter by status
function filterByStatus(status) {
    // Update active filter badge
    document.querySelectorAll('.filter-badge').forEach(badge => {
        badge.classList.remove('active');
    });
    event.target.classList.add('active');

    let rows = document.querySelectorAll('#contractsTable tbody tr');

    rows.forEach(row => {
        if (row.querySelector('td[colspan]')) return; // Skip empty state row

        if (status === 'all') {
            row.style.display = '';
        } else {
            let rowStatus = row.getAttribute('data-status');
            row.style.display = rowStatus === status ? '' : 'none';
        }
    });
}

// Sort table
let sortDirections = {};

function sortTable(columnIndex) {
    let table = document.getElementById('contractsTable');
    let tbody = table.querySelector('tbody');
    let rows = Array.from(tbody.querySelectorAll('tr')).filter(row => !row.querySelector('td[colspan]'));

    if (rows.length === 0) return;

    // Toggle sort direction
    sortDirections[columnIndex] = !sortDirections[columnIndex];

    rows.sort((a, b) => {
        let aText, bText;

        // Handle different column types
        if (columnIndex === 0) {
            // Employee name
            aText = a.querySelector('.employee-name').textContent.trim().toLowerCase();
            bText = b.querySelector('.employee-name').textContent.trim().toLowerCase();
        } else if (columnIndex === 2) {
            // Status
            aText = a.querySelector('.status-badge').textContent.trim().toLowerCase();
            bText = b.querySelector('.status-badge').textContent.trim().toLowerCase();
        } else if (columnIndex === 3) {
            // Date
            let aDate = a.querySelector('.date-main')?.textContent.trim() || '';
            let bDate = b.querySelector('.date-main')?.textContent.trim() || '';
            aText = aDate ? new Date(aDate).getTime() : 0;
            bText = bDate ? new Date(bDate).getTime() : 0;
            return sortDirections[columnIndex] ? aText - bText : bText - aText;
        } else {
            aText = a.cells[columnIndex]?.textContent.trim().toLowerCase() || '';
            bText = b.cells[columnIndex]?.textContent.trim().toLowerCase() || '';
        }

        if (sortDirections[columnIndex]) {
            return aText.localeCompare(bText);
        } else {
            return bText.localeCompare(aText);
        }
    });

    // Reorder rows
    rows.forEach(row => tbody.appendChild(row));
}

// Show loading on download
document.querySelectorAll('.btn-download').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('loadingOverlay').style.display = 'flex';
        setTimeout(() => {
            document.getElementById('loadingOverlay').style.display = 'none';
        }, 1000);
    });
});

// Keyboard shortcut for search
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
        e.preventDefault();
        document.getElementById('searchBox').focus();
    }
});
</script>

</body>
</html>