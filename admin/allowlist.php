<?php
session_start();
require_once __DIR__ . '/../PHP FORM/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../PHP FORM/login.php');
    exit;
}

$adminId = (int)$_SESSION['admin_id'];

/* Input validation and redirect helpers. */
function redirect_self($qs = '') {
    $base = strtok($_SERVER['REQUEST_URI'], '?');
    header('Location: ' . $base . ($qs ? ('?' . $qs) : ''));
    exit;
}
function clean($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
function months_whitelist(int $m, int $fallback = 10): int {
    $allowed = [6,10,12,18,24];
    return in_array($m, $allowed, true) ? $m : $fallback;
}
function op_whitelist(string $op): string { return ($op === '-' ? '-' : '+'); }

/* Process allowlist actions. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Add a student to the allowlist.
    if ($action === 'add') {
        $student_id = trim($_POST['student_id'] ?? '');
        $full_name  = trim($_POST['full_name'] ?? '');
        $months     = months_whitelist((int)($_POST['months'] ?? 10), 10);
        $op         = op_whitelist($_POST['months_op'] ?? '+');

        // Student IDs must contain digits only.
        if ($student_id === '' || !preg_match('/^\d+$/', $student_id)) {
            redirect_self('error=Student ID must be numbers only');
        }
        if ($full_name === '') {
            redirect_self('error=Full name is required');
        }

        $date_fn = ($op === '+') ? 'DATE_ADD' : 'DATE_SUB';
        $sql = "
            INSERT INTO allowed_students
                (student_id, full_name, active, expires_at, used_by_user_id, used_at, created_by, created_at)
            VALUES
                (?, ?, 1, {$date_fn}(NOW(), INTERVAL ? MONTH), NULL, NULL, ?, NOW())
        ";
        $stmt = $conn->prepare($sql);
        if (!$stmt) redirect_self('error=Server error (prepare add)');
        $stmt->bind_param('ssii', $student_id, $full_name, $months, $adminId);

        if (!$stmt->execute()) {
            if ($stmt->errno === 1062) {
                $stmt->close();
                redirect_self('error=Student already exists. Use Renew instead.');
            }
            $stmt->close();
            redirect_self('error=Failed to add');
        }
        $stmt->close();
        $msg = ($op === '+') ? "Added +{$months} months" : "Added -{$months} months";
        redirect_self('success=' . urlencode($msg));
    }

    // Change the student's active status.
    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $setActive = (int)($_POST['to_active'] ?? 0);
        $stmt = $conn->prepare("UPDATE allowed_students SET active = ? WHERE id = ?");
        if (!$stmt) redirect_self('error=Server error (prepare toggle)');
        $stmt->bind_param('ii', $setActive, $id);
        $ok = $stmt->execute();
        $stmt->close();
        redirect_self($ok ? 'success=Updated' : 'error=Failed to update');
    }

    // Adjust the allowlist expiration date.
    if ($action === 'renew') {
        $id     = (int)($_POST['id'] ?? 0);
        $months = months_whitelist((int)($_POST['months'] ?? 10), 10);
        $op     = op_whitelist($_POST['months_op'] ?? '+');

        // Determine whether the current entry has expired.
        $isExpired = false;
        if ($id > 0) {
            $chk = $conn->prepare("SELECT expires_at FROM allowed_students WHERE id=? LIMIT 1");
            if ($chk) {
                $chk->bind_param('i', $id);
                $chk->execute();
                $res = $chk->get_result();
                if ($res && $row = $res->fetch_assoc()) {
                    $isExpired = ($row['expires_at'] && strtotime($row['expires_at']) < time());
                }
                $chk->close();
            }
        }

        // Do not shorten an already expired entry.
        if ($isExpired && $op === '-') {
            redirect_self('error=This entry is expired. Please renew (+ months) first.');
        }

        if ($op === '+') {
            $sql = "
                UPDATE allowed_students
                SET expires_at = CASE
                    WHEN expires_at IS NULL OR expires_at < NOW()
                        THEN DATE_ADD(NOW(), INTERVAL ? MONTH)
                    ELSE DATE_ADD(expires_at, INTERVAL ? MONTH)
                END,
                active = 1
                WHERE id = ?
            ";
            $stmt = $conn->prepare($sql);
            if (!$stmt) redirect_self('error=Server error (prepare renew)');
            $stmt->bind_param('iii', $months, $months, $id);
        } else {
            // Use the current date when no expiration date is set.
            $sql = "
                UPDATE allowed_students
                SET expires_at = DATE_SUB(COALESCE(expires_at, NOW()), INTERVAL ? MONTH)
                WHERE id = ?
            ";
            $stmt = $conn->prepare($sql);
            if (!$stmt) redirect_self('error=Server error (prepare renew)');
            $stmt->bind_param('ii', $months, $id);
        }

        $ok = $stmt->execute();
        $stmt->close();
        $msg = ($op === '+') ? "Renewed +{$months} months" : "Adjusted -{$months} months";
        redirect_self($ok ? 'success=' . urlencode($msg) : 'error=Failed to renew');
    }

    // Delete the allowlist entry.
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM allowed_students WHERE id = ?");
        if (!$stmt) redirect_self('error=Server error (prepare delete)');
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        redirect_self($ok ? 'success=Deleted' : 'error=Failed to delete');
    }
}

/* Load allowlist entries for display. */
$q = "
    SELECT a.id, a.student_id, a.full_name, a.active, a.expires_at, a.used_by_user_id, a.used_at, a.created_at,
           u.fullname AS used_by_name
    FROM allowed_students a
    LEFT JOIN users u ON u.user_id = a.used_by_user_id
    ORDER BY a.id ASC
";
$res = $conn->query($q);
$rows = [];
if ($res) { while ($r = $res->fetch_assoc()) $rows[] = $r; $res->close(); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Allowlist</title>
<link href="https://fonts.googleapis.com/css2?family=Tenor+Sans&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/allowlist.css">
</head>
<body>
<div class="wrap">
    <h1>Student List</h1>

    <?php if (isset($_GET['success'])): ?>
        <p style="color:var(--ok)"><?= clean($_GET['success']) ?></p>
    <?php elseif (isset($_GET['error'])): ?>
        <p style="color:var(--err)" id="flash-error"><?= clean($_GET['error']) ?></p>
    <?php endif; ?>

    <!-- Add a student. -->
    <form method="post" class="row" autocomplete="off" novalidate>
        <input type="hidden" name="action" value="add">
        <input type="text" class="numonly" name="student_id" placeholder="Student ID number"
               inputmode="numeric" pattern="\d+" title="Numbers only"
               oninput="this.value=this.value.replace(/[^0-9]/g,'')" required>
        <input type="text" name="full_name" placeholder="Full name" required>
        <div class="stack">
            <select name="months">
                <?php foreach ([6,10,12,18,24] as $m): ?>
                    <option value="<?= $m ?>" <?= $m===10?'selected':'' ?>><?= $m ?> months</option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Add Student</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Student ID</th>
                <th>Full Name</th>
                <th>Status</th>
                <th>Used By</th>
                <th>Expires</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="8">No entries yet.</td></tr>
        <?php else: ?>
            <?php foreach ($rows as $i => $r): ?>
                <?php
                    $expired = ($r['expires_at'] && strtotime($r['expires_at']) < time());
                    $used    = !empty($r['used_by_user_id']);
                    $statusBadge = $used
                        ? '<span class="badge b-used">Used</span>'
                        : ($expired
                            ? '<span class="badge b-expired">Expired</span>'
                            : ($r['active'] ? '<span class="badge b-active">Active</span>'
                                            : '<span class="badge b-inactive">Inactive</span>'));
                ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= clean($r['student_id']) ?></td>
                    <td><?= clean($r['full_name']) ?></td>
                    <td><?= $statusBadge ?></td>
                    <td><?= $r['used_by_name'] ? clean($r['used_by_name']) : '—' ?></td>
                    <td><?= $r['expires_at'] ? clean($r['expires_at']) : '—' ?></td>
                    <td><?= clean($r['created_at']) ?></td>
                    <td class="actions">
                        <?php if (!$used): ?>
                            <?php if ($r['active']): ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="to_active" value="0">
                                    <button class="btn btn-warn" type="submit">Deactivate</button>
                                </form>
                            <?php else: ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="to_active" value="1">
                                    <button class="btn btn-ok" type="submit">Activate</button>
                                </form>
                            <?php endif; ?>

                            <form method="post" style="margin-left:6px">
                                <input type="hidden" name="action" value="renew">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <div class="stack">
                                    <select name="months">
                                        <?php foreach ([6,10,12,18,24] as $m): ?>
                                            <option value="<?= $m ?>"><?= $m ?> months</option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="months_op" <?= $expired ? 'disabled title="Expired: renew (+) first"' : '' ?>>
                                        <option value="+">+</option>
                                        <option value="-">-</option>
                                    </select>
                                </div>
                                <button class="btn btn-primary" type="submit">Change</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" onsubmit="return confirm('Delete this entry?');" style="margin-left:6px">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-err" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    <a class="back" href="../admin/dashboard.php">← Back to Dashboard</a>
</div>

<script>
(function(){
  const err = document.getElementById('flash-error');
  if (err && err.textContent.trim()) alert(err.textContent.trim());
})();
</script>
</body>
</html>
