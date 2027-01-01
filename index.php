<?php
session_start();
require_once __DIR__ . '/db.php';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$current_user = (int)$_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

function verify_csrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Fetch logged-in user's name without assuming the column name
$employee_name = $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? $_SESSION['username'] ?? $_SESSION['email'] ?? 'Employee';

if ($employee_name === 'Employee') {
    $cols = [];
    $col_res = $conn->query("SHOW COLUMNS FROM users");
    if ($col_res) {
        while ($c = $col_res->fetch_assoc()) {
            $cols[] = $c['Field'];
        }
    }
    foreach (['name', 'full_name', 'username', 'user_name', 'email'] as $candidate) {
        if (in_array($candidate, $cols, true)) {
            $user_stmt = $conn->prepare("SELECT `$candidate` AS display_name FROM users WHERE id = ? LIMIT 1");
            if ($user_stmt) {
                $user_stmt->bind_param("i", $current_user);
                if ($user_stmt->execute()) {
                    $user_row = $user_stmt->get_result()->fetch_assoc();
                    if (!empty($user_row['display_name'])) {
                        $employee_name = $user_row['display_name'];
                    }
                }
                $user_stmt->close();
            }
            break;
        }
    }
}

$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$selected_year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');
if ($selected_month < 1 || $selected_month > 12) {
    $selected_month = (int)date('m');
}
if ($selected_year < 1970 || $selected_year > 2100) {
    $selected_year = (int)date('Y');
}
$monthNameDisplay = date("F", mktime(0, 0, 0, $selected_month, 10));

$flash_error = '';

$suggested_rate = "";
$rate_stmt = $conn->prepare("SELECT hourly_rate FROM records WHERE user_id = ? AND MONTH(work_date) = ? AND YEAR(work_date) = ? ORDER BY id DESC LIMIT 1");
$rate_stmt->bind_param("iii", $current_user, $selected_month, $selected_year);
$rate_stmt->execute();
$rate_res = $rate_stmt->get_result();
if ($row_rate = $rate_res->fetch_assoc()) {
    $suggested_rate = $row_rate['hourly_rate'];
}
$rate_stmt->close();

// POST-based delete with CSRF protection
if (isset($_POST['delete_record'])) {
    if (!verify_csrf()) {
        http_response_code(403);
        die("Invalid CSRF token.");
    }
    $id = (int)($_POST['delete_id'] ?? 0);
    if ($id > 0) {
        $del_stmt = $conn->prepare("DELETE FROM records WHERE id = ? AND user_id = ?");
        $del_stmt->bind_param("ii", $id, $current_user);
        $del_stmt->execute();
        $del_stmt->close();
    }
    header("Location: index.php?month=$selected_month&year=$selected_year");
    exit();
}

// POST-based save/update with CSRF and input validation
if (isset($_POST['save_record'])) {
    if (!verify_csrf()) {
        http_response_code(403);
        die("Invalid CSRF token.");
    }

    $date  = trim((string)($_POST['work_date'] ?? ''));
    $start = trim((string)($_POST['start_time'] ?? ''));
    $end   = trim((string)($_POST['end_time'] ?? ''));
    $rate  = filter_var($_POST['rate'] ?? null, FILTER_VALIDATE_FLOAT);

    $dateValid  = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
    $timeValid  = (bool)preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $start) && (bool)preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $end);
    $rateValid  = ($rate !== false && $rate >= 0 && $rate <= 10000000);

    if (!$dateValid || !$timeValid || !$rateValid) {
        $flash_error = "Please enter a valid date, start/end time, and hourly rate.";
    } else {
        $time1 = strtotime($start);
        $time2 = strtotime($end);
        $hours = ($time2 - $time1) / 3600;
        if ($hours < 0) {
            $hours += 24;
        }
        $hours = max(0.0, min(24.0, $hours));
        $total_money = $hours * $rate;

        if (!empty($_POST['update_id'])) {
            $id = (int)$_POST['update_id'];
            $stmt = $conn->prepare("UPDATE records SET work_date=?, start_time=?, end_time=?, hours_worked=?, hourly_rate=?, total_wage=? WHERE id=? AND user_id=?");
            $stmt->bind_param("sssdddii", $date, $start, $end, $hours, $rate, $total_money, $id, $current_user);
        } else {
            $stmt = $conn->prepare("INSERT INTO records (user_id, work_date, start_time, end_time, hours_worked, hourly_rate, total_wage) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssddd", $current_user, $date, $start, $end, $hours, $rate, $total_money);
        }
        $stmt->execute();
        $stmt->close();

        header("Location: index.php?month=$selected_month&year=$selected_year");
        exit();
    }
}

$edit_data = ['work_date' => '', 'start_time' => '', 'end_time' => '', 'hourly_rate' => $suggested_rate, 'id' => ''];
if (isset($_GET['edit_id'])) {
    $id = (int)$_GET['edit_id'];
    if ($id > 0) {
        $edit_stmt = $conn->prepare("SELECT * FROM records WHERE id = ? AND user_id = ?");
        $edit_stmt->bind_param("ii", $id, $current_user);
        $edit_stmt->execute();
        $found = $edit_stmt->get_result()->fetch_assoc();
        $edit_stmt->close();
        if ($found) {
            $edit_data = $found;
        }
    }
}

$current_year = (int)date('Y');
$years = [$current_year, $current_year + 1];
$yr_stmt = $conn->prepare("SELECT DISTINCT YEAR(work_date) AS yr FROM records WHERE user_id = ? AND work_date IS NOT NULL ORDER BY yr DESC");
$yr_stmt->bind_param("i", $current_user);
$yr_stmt->execute();
$yr_res = $yr_stmt->get_result();
while ($yr_row = $yr_res->fetch_assoc()) {
    $years[] = (int)$yr_row['yr'];
}
$yr_stmt->close();
$years[] = $selected_year;
$years = array_values(array_unique($years));
rsort($years);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll_<?php echo htmlspecialchars($employee_name); ?>_<?php echo htmlspecialchars($monthNameDisplay); ?>_<?php echo $selected_year; ?></title>
    <style>
        :root { --bg: #f4f7f6; --header-color: #8c52ff; --text-main: #333; }
        * { box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--bg); margin: 0; padding: 15px; color: var(--text-main); }
        .container { max-width: 1000px; margin: auto; }

        .dashboard-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .employee-badge { font-size: 14px; font-weight: 600; color: var(--header-color); margin-bottom: 4px; }
        .print-employee-meta { display: none; }
        .btn-print { background: #333; color: white; border: none; padding: 10px 18px; border-radius: 8px; cursor: pointer; font-weight: bold; }

        .alert-error { background: #fff1f1; color: #b91c1c; border: 1px solid #fecaca; padding: 12px 16px; border-radius: 10px; margin-bottom: 15px; font-size: 14px; }
        .input-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 15px; }
        input, select { padding: 12px; border: 1.5px solid #eee; border-radius: 8px; width: 100%; font-size: 14px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #666; }

        .filter-bar { background: white; padding: 15px; border-radius: 10px; display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }

        /* Desktop Table Layout */
        .table-header { background: var(--header-color); color: white; display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1.2fr; padding: 15px 20px; border-radius: 10px 10px 0 0; font-weight: bold; }
        .data-row { background: white; display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1.2fr; padding: 15px 20px; margin-top: 5px; border-radius: 8px; align-items: center; }
        .total-summary { background: #fff; border: 2px solid var(--header-color); display: grid; grid-template-columns: 4fr 1fr 1fr; padding: 20px; margin-top: 15px; border-radius: 10px; font-weight: bold; font-size: 18px; }

        .action-btns { display: flex; gap: 5px; justify-content: center; align-items: center; }
        .action-btns form { margin: 0; }
        .action-btns a, .action-btns button { text-decoration: none; padding: 6px 10px; border-radius: 5px; font-size: 11px; font-weight: bold; border: none; cursor: pointer; }
        .edit-btn { color: #8c52ff; background: #f3ebff; }
        .del-btn { color: #ff5252; background: #fff1f1; }

        /* MOBILE RESPONSIVENESS */
        @media (max-width: 768px) {
            .table-header { display: none; }
            .data-row {
                grid-template-columns: repeat(3, 1fr);
                padding: 12px;
                gap: 10px;
                text-align: center;
                border-bottom: 1px solid #eee;
            }
            .data-row div:nth-child(1) { grid-column: span 3; font-size: 16px; border-bottom: 1px dashed #eee; padding-bottom: 5px; margin-bottom: 5px; text-align: left; }
            .data-row div:last-child { grid-column: span 3; padding-top: 10px; justify-content: flex-end; }
            .total-summary { grid-template-columns: 1fr 1fr; text-align: center; }
            .total-summary div:first-child { grid-column: span 2; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px; }
            .filter-bar { flex-direction: column; align-items: stretch; }
        }

        /* IMPROVED PRINT LAYOUT - STRAIGHT ROWS */
        @media print {
            @page { size: portrait; margin: 10mm; }
            body { background: white !important; padding: 0; color: black !important; }
            .container { max-width: 100% !important; width: 100% !important; }

            .input-card, .btn-print, .action-btns, .filter-bar, form, .logout-link { display: none !important; }

            .employee-badge { color: black !important; font-size: 14px; margin-bottom: 6px; }
            .print-employee-meta {
                display: block !important;
                font-size: 13px;
                margin-bottom: 12px;
                padding-bottom: 8px;
                border-bottom: 1px solid #000;
            }

            .table-header {
                display: flex !important;
                justify-content: space-between !important;
                background: #f0f0f0 !important;
                color: black !important;
                border-top: 2px solid black;
                border-bottom: 2px solid black;
                border-radius: 0;
                padding: 10px;
                font-weight: bold;
            }
            .table-header div { flex: 1; text-align: left; }
            .table-header div:last-child { display: none !important; }

            .data-row {
                display: flex !important;
                justify-content: space-between !important;
                border-bottom: 1px solid #ccc !important;
                border-radius: 0;
                margin: 0;
                padding: 10px;
                page-break-inside: avoid;
            }
            .data-row div { flex: 1; text-align: left; }
            .data-row div:last-child { display: none !important; }

            .total-summary {
                display: flex !important;
                justify-content: space-between !important;
                border: 2px solid black !important;
                margin-top: 10px;
                padding: 10px;
                background: #f9f9f9 !important;
            }
            .total-summary div { flex: 1; }
            .total-summary div:first-child { flex: 2; font-weight: bold; }

            h2 { text-align: center; margin-bottom: 8px; text-transform: uppercase; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="dashboard-header">
        <div>
            <div class="employee-badge">Employee: <?php echo htmlspecialchars($employee_name); ?></div>
            <h2>Wage Statement: <?php echo htmlspecialchars($monthNameDisplay); ?> <?php echo $selected_year; ?></h2>
            <a href="logout.php" class="logout-link" style="color:#ff5252; text-decoration:none; font-size:14px; font-weight:bold;">Logout</a>
        </div>
        <button onclick="window.print()" class="btn-print">⎙ Save as PDF / Print</button>
    </div>

    <div class="print-employee-meta">
        <strong>Employee Name:</strong> <?php echo htmlspecialchars($employee_name); ?> &nbsp;|&nbsp;
        <strong>Period:</strong> <?php echo htmlspecialchars($monthNameDisplay); ?> <?php echo $selected_year; ?>
    </div>

    <?php if ($flash_error !== ''): ?>
        <div class="alert-error"><?php echo htmlspecialchars($flash_error); ?></div>
    <?php endif; ?>

    <div class="input-card">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="update_id" value="<?php echo htmlspecialchars((string)$edit_data['id']); ?>">
            <div class="form-grid">
                <div><label>Date</label><input type="date" name="work_date" value="<?php echo htmlspecialchars($edit_data['work_date'] ?: date('Y-m-d')); ?>" required></div>
                <div><label>Rate (₩)</label><input type="number" step="any" min="0" name="rate" value="<?php echo htmlspecialchars((string)$edit_data['hourly_rate']); ?>" required></div>
                <div><label>Start</label><input type="time" name="start_time" value="<?php echo htmlspecialchars((string)$edit_data['start_time']); ?>" required></div>
                <div><label>End</label><input type="time" name="end_time" value="<?php echo htmlspecialchars((string)$edit_data['end_time']); ?>" required></div>
            </div>
            <button type="submit" name="save_record" style="background:var(--header-color); color:white; border:none; padding:12px; border-radius:8px; margin-top:15px; width:100%; cursor:pointer; font-weight:bold;">
                <?php echo !empty($edit_data['id']) ? "Update Record" : "Add Record"; ?>
            </button>
        </form>
    </div>

    <div class="filter-bar">
        <span style="font-weight:bold; color:#888; font-size: 13px;">View Month:</span>
        <form method="GET" style="display:flex; gap:10px; flex:1;">
            <select name="month" onchange="this.form.submit()">
                <?php for ($m = 1; $m <= 12; $m++) {
                    $mName = date("F", mktime(0, 0, 0, $m, 10));
                    echo "<option value='$m' " . ($m === $selected_month ? 'selected' : '') . ">$mName</option>";
                } ?>
            </select>
            <select name="year" onchange="this.form.submit()" style="width:100px;">
                <?php foreach ($years as $y): ?>
                    <option value="<?php echo $y; ?>" <?php echo ($y === $selected_year ? 'selected' : ''); ?>>
                        <?php echo $y; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="table-header">
        <div>Work Date</div><div>Start</div><div>End</div><div>Hours</div><div>Wage</div><div>Action</div>
    </div>

    <?php
    $t_hrs = 0;
    $t_money = 0;
    $stmt = $conn->prepare("SELECT * FROM records WHERE user_id = ? AND MONTH(work_date) = ? AND YEAR(work_date) = ? ORDER BY work_date ASC");
    $stmt->bind_param("iii", $current_user, $selected_month, $selected_year);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $t_hrs += (float)$row['hours_worked'];
            $t_money += (float)$row['total_wage'];
            $rowId = (int)$row['id'];
            ?>
            <div class="data-row">
                <div style="font-weight:600;"><?php echo date('D, M d', strtotime($row['work_date'])); ?></div>
                <div><?php echo htmlspecialchars($row['start_time']); ?></div>
                <div><?php echo htmlspecialchars($row['end_time']); ?></div>
                <div><?php echo round((float)$row['hours_worked'], 2); ?>h</div>
                <div style="font-weight:600;">₩<?php echo number_format((float)$row['total_wage']); ?></div>
                <div class="action-btns">
                    <a href="?edit_id=<?php echo $rowId; ?>&month=<?php echo $selected_month; ?>&year=<?php echo $selected_year; ?>" class="edit-btn">Edit</a>
                    <form method="POST" onsubmit="return confirm('Delete?')">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="delete_id" value="<?php echo $rowId; ?>">
                        <button type="submit" name="delete_record" class="del-btn">Del</button>
                    </form>
                </div>
            </div>
        <?php }
    } else {
        echo "<div style='background:white; text-align:center; padding:30px; border-radius:10px; color:#aaa;'>No data found.</div>";
    }
    $stmt->close();
    ?>

    <div class="total-summary">
        <div>MONTHLY TOTAL</div>
        <div><?php echo round($t_hrs, 2); ?> hrs</div>
        <div>₩<?php echo number_format($t_money); ?></div>
    </div>
</div>
</body>
</html>