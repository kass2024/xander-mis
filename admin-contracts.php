<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/contract_admin_helpers.php';

/* =====================================================
   1. ADMIN AUTH
===================================================== */
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Unauthorized access');
}

/* =====================================================
   2. CSRF TOKEN
===================================================== */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* =====================================================
   3. BASE PATH (LIVE + LOCAL SAFE)
===================================================== */
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

/* =====================================================
   4. CHECK FOR SUCCESS/ERROR MESSAGES
===================================================== */
$showSuccess = (isset($_GET['sent']) && $_GET['sent'] == '1') || (isset($_GET['deleted']) && $_GET['deleted'] == '1');
$showError = isset($_GET['error']) && !empty($_GET['error']);
$successMessage = (isset($_GET['deleted']) && $_GET['deleted'] == '1')
    ? 'Contract deleted successfully.'
    : 'Email sent successfully!';

/* =====================================================
   5. FETCH SIGNED CONTRACTS
===================================================== */
$sql = xander_admin_signed_contracts_sql('student_contracts', 'student_signatures');

$result = $conn->query($sql);

if (!$result) {
    error_log('Database query failed: ' . $conn->error);
    die('An error occurred while fetching contracts. Please try again.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Signed Student Contracts | Xander Global Scholars</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $basePath ?>/assets/css/contract-modern.css">

<style>
/* Page-specific tweaks for admin contracts list */
body { padding: 32px 20px; }
.container { /* preserved for backward compatibility */ }
.btn, .status, .actions, .alert, .alert-success, .alert-error,
.empty-state, .loading, .header, .back-btn, table th, table td { /* will be styled by below */ }
.xgs-live-search-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin: 0 0 18px 0;
}
.xgs-live-search-input-wrap {
    position: relative;
    flex: 1 1 280px;
    max-width: 440px;
}
.xgs-live-search-input {
    width: 100%;
    padding: 10px 36px 10px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font-size: 14px;
    font-family: inherit;
    color: #0f172a;
    background: #ffffff;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
    box-sizing: border-box;
}
.xgs-live-search-input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}
.xgs-live-search-clear {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: #64748b;
    font-size: 18px;
    line-height: 1;
    cursor: pointer;
    padding: 4px 6px;
    display: none;
}
.xgs-live-search-clear:hover { color: #0f172a; }
.xgs-live-search-count {
    font-size: 13px;
    color: #475569;
    font-weight: 500;
}
</style>
</head>

<body class="xgs-contract-body">

<div class="container xgs-admin-shell">

<div class="header xgs-admin-header">
    <h1>Signed Student Contracts</h1>
    <a href="<?= $basePath ?>/admin-dashboard.php" class="back-btn xgs-back-btn">
        ← Back to Dashboard
    </a>
</div>

<?php if ($showSuccess): ?>
<div class="alert alert-success xgs-alert success" id="successAlert">
    <span>✅ <?= htmlspecialchars($successMessage) ?></span>
    <button type="button" class="close-btn" onclick="this.parentElement.remove()" aria-label="Close">×</button>
</div>
<?php endif; ?>

<?php if ($showError): ?>
<div class="alert alert-error xgs-alert error" id="errorAlert">
    <span>❌ <?= htmlspecialchars(urldecode($_GET['error'])) ?></span>
    <button type="button" class="close-btn" onclick="this.parentElement.remove()" aria-label="Close">×</button>
</div>
<?php endif; ?>

<div class="xgs-live-search-bar">
    <div class="xgs-live-search-input-wrap">
        <input type="search"
               id="contractLiveSearch"
               class="xgs-live-search-input"
               placeholder="Search by ID, student name, email, or date..."
               autocomplete="off"
               aria-label="Search signed contracts">
        <button type="button" id="contractLiveSearchClear" class="xgs-live-search-clear" title="Clear search" aria-label="Clear search">×</button>
    </div>
    <span id="contractLiveSearchCount" class="xgs-live-search-count"></span>
</div>

<div class="table-responsive xgs-admin-table-wrap">
<table class="xgs-admin-table" id="contractsTable">
<thead>
<tr>
    <th>#</th>
    <th>ID</th>
    <th>Student</th>
    <th>Email</th>
    <th>Status</th>
    <th>Signed At</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>

<?php if ($result->num_rows === 0): ?>
<tr>
    <td colspan="7" class="empty-state xgs-empty-state">
        <strong>📭 No signed contracts found</strong>
        <p>Contracts will appear here once students sign them.</p>
    </td>
</tr>
<?php endif; ?>

<?php $i = 1; while ($row = $result->fetch_assoc()): ?>
<?php
    $fullName = trim((string) ($row['student_name'] ?? ''));
    $fullName = !empty($fullName) ? $fullName : 'Unknown Student';
    $hasBeenSent = !empty($row['sent_at']);
?>
<tr id="contract-row-<?= (int)$row['contract_id'] ?>">
    <td><?= $i++ ?></td>
    <td>#<?= (int)$row['contract_id'] ?></td>
    <td><strong><?= htmlspecialchars($fullName) ?></strong></td>
    <td><?= htmlspecialchars($row['email'] ?? '—') ?></td>
    <td><span class="status signed xgs-badge signed">✓ SIGNED</span></td>
    <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($row['signed_at'] ?? 'now'))) ?></td>
    <td class="actions xgs-actions">

        <!-- PDF Button -->
        <a class="btn btn-pdf xgs-admin-btn pdf"
           href="<?= $basePath ?>/admin-download-contract.php?id=<?= (int)$row['contract_id'] ?>"
           target="_blank"
           rel="noopener noreferrer"
           title="Download PDF">
            📄 PDF
        </a>

        <!-- Send/Resend Form -->
        <form action="<?= $basePath ?>/admin-send-contract.php"
              method="post"
              onsubmit="return sendContract(this, this.querySelector('button'))"
              style="display:inline;">

            <input type="hidden" name="contract_id" value="<?= (int)$row['contract_id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <button class="btn <?= $hasBeenSent ? 'btn-resend' : 'btn-send' ?> xgs-admin-btn <?= $hasBeenSent ? 'resend' : 'send' ?>"
                    title="<?= $hasBeenSent ? 'Resend contract email' : 'Send contract email' ?>">
                <?= $hasBeenSent ? '↻ Resend' : '✉ Send' ?>
            </button>
        </form>

        <!-- Delete Form -->
        <form action="<?= $basePath ?>/admin-delete-contract.php"
              method="post"
              class="delete-contract-form"
              onsubmit="return deleteContract(this, this.querySelector('button'))"
              style="display:inline;">

            <input type="hidden" name="contract_id" value="<?= (int)$row['contract_id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="ajax" value="1">

            <button type="submit" class="btn btn-del xgs-admin-btn del" title="Delete contract permanently">🗑 Delete</button>
        </form>

        <?php if ($hasBeenSent): ?>
            <span class="small-text" style="font-size:11px; color:#64748b; margin-left:6px; white-space:nowrap;" title="Last email sent">
                📧 <?= htmlspecialchars(date('Y-m-d H:i', strtotime($row['sent_at']))) ?>
            </span>
        <?php endif; ?>

    </td>
</tr>
<?php endwhile; ?>

<tr id="contractNoMatchRow" style="display:none;">
    <td colspan="7" class="empty-state xgs-empty-state">
        <strong>🔍 No matching contracts found</strong>
        <p>Try a different student name, email, ID, or date.</p>
    </td>
</tr>

</tbody>
</table>
</div>

</div>

<script>
(function initContractLiveSearch() {
    const input = document.getElementById('contractLiveSearch');
    const clearBtn = document.getElementById('contractLiveSearchClear');
    const countEl = document.getElementById('contractLiveSearchCount');
    const table = document.getElementById('contractsTable');
    const noMatchRow = document.getElementById('contractNoMatchRow');
    if (!input || !table) return;

    const getRows = () => Array.from(table.querySelectorAll('tbody tr[id^="contract-row-"]'));

    function applyFilter() {
        const q = input.value.trim().toLowerCase();
        const rows = getRows();
        let visible = 0;

        rows.forEach((row) => {
            const text = (row.textContent || '').toLowerCase();
            const match = q === '' || text.includes(q);
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        if (clearBtn) clearBtn.style.display = q !== '' ? 'block' : 'none';
        if (noMatchRow) noMatchRow.style.display = (rows.length > 0 && visible === 0) ? '' : 'none';
        if (countEl) {
            countEl.textContent = rows.length === 0
                ? ''
                : (q === '' ? `Showing ${rows.length} contract${rows.length === 1 ? '' : 's'}` : `Showing ${visible} of ${rows.length} contracts`);
        }
    }

    input.addEventListener('input', applyFilter);
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            input.value = '';
            applyFilter();
            input.focus();
        });
    }
    applyFilter();
})();
</script>

<script>
// Production-ready sendContract function with improved error handling
function sendContract(form, btn) {
    if (!confirm("Send contract email to student?")) {
        return false;
    }

    // Disable button and show loading state
    btn.disabled = true;
    const originalText = btn.innerText;
    btn.innerHTML = '<span class="loading"></span> Sending...';

    // Get form data
    const formData = new FormData(form);

    // Add timestamp to prevent caching
    formData.append('_t', Date.now());

    fetch(form.action, {
        method: "POST",
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(async response => {
        // Check if response is OK
        if (!response.ok) {
            const text = await response.text();
            throw new Error(`Server error (${response.status}): ${text.substring(0, 100)}`);
        }
        
        // Try to parse JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Non-JSON response:', text.substring(0, 200));
            throw new Error('Invalid server response format');
        }
        
        return response.json();
    })
    .then(data => {
        if (data && data.success === true) {
            // Show success message
            showNotification('Email sent successfully!', 'success');
            
            // Update button to "Resend"
            btn.classList.remove('btn-send');
            btn.classList.add('btn-resend');
            btn.innerHTML = 'Resend';
            
            // Reload to show updated timestamp
            setTimeout(() => {
                window.location.href = window.location.pathname + '?sent=1';
            }, 1000);
        } else {
            throw new Error(data?.error || 'Failed to send email');
        }
    })
    .catch(error => {
        console.error('Send contract error:', error);
        
        // Show error notification
        showNotification('Failed to send email: ' + error.message, 'error');
        
        // Restore button
        btn.disabled = false;
        btn.innerHTML = originalText;
    });

    return false;
}

function deleteContract(form, btn) {
    if (!confirm('⚠️ Delete this contract permanently?\nThis action cannot be undone.')) {
        return false;
    }

    btn.disabled = true;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<span class="xgs-loading"></span> Deleting...';

    const formData = new FormData(form);
    formData.append('_t', Date.now());

    fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(async response => {
        const contentType = response.headers.get('content-type') || '';
        const isJson = contentType.includes('application/json');
        const payload = isJson ? await response.json() : null;

        if (!response.ok || !payload || payload.success !== true) {
            const msg = payload?.message || ('Delete failed (HTTP ' + response.status + ').');
            throw new Error(msg);
        }

        showNotification(payload.message || 'Contract deleted successfully.', 'success');

        const row = form.closest('tr');
        if (row) {
            row.remove();
        }

        const tbody = document.querySelector('.xgs-admin-table tbody');
        if (tbody && tbody.querySelectorAll('tr').length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="empty-state xgs-empty-state">
                        <strong>📭 No signed contracts found</strong>
                        <p>Contracts will appear here once students sign them.</p>
                    </td>
                </tr>
            `;
        }
    })
    .catch(error => {
        console.error('Delete contract error:', error);
        showNotification(error.message || 'Failed to delete contract.', 'error');
        btn.disabled = false;
        btn.innerHTML = originalText;
    });

    return false;
}

// Notification helper
function showNotification(message, type = 'success') {
    // Remove any existing notification
    const existingAlert = document.querySelector('.alert');
    if (existingAlert) {
        existingAlert.remove();
    }
    
    // Create new notification
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.innerHTML = `
        <span>${type === 'success' ? '✅' : '❌'} ${message}</span>
        <button type="button" class="close-btn" onclick="this.parentElement.remove()">×</button>
    `;
    
    // Insert at top of container
    const container = document.querySelector('.container');
    container.insertBefore(alert, container.querySelector('.table-responsive'));
    
    // Auto-remove after 5 seconds for success messages
    if (type === 'success') {
        setTimeout(() => {
            if (alert.parentElement) {
                alert.remove();
            }
        }, 5000);
    }
}

// Add global error handler for fetch promises
window.addEventListener('unhandledrejection', function(event) {
    console.error('Unhandled promise rejection:', event.reason);
    alert('An unexpected error occurred. Please check the console for details.');
});

// Auto-hide success message after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const successAlert = document.getElementById('successAlert');
    if (successAlert) {
        setTimeout(() => {
            if (successAlert.parentElement) {
                successAlert.remove();
            }
        }, 5000);
    }
});
</script>

</body>
</html>