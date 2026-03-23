<?php
$pageTitle = 'Performance Calibration';
$currentPage = 'calibration';

require_once '../config/database.php';

$db = Database::getInstance();
$userRes = $db->query("SELECT id FROM users LIMIT 1");
$userRow = ($userRes && $userRes->num_rows > 0) ? $userRes->fetch_assoc() : null;
$default_facilitator_id = $userRow['id'] ?? null;

$calibrationError = '';

// Create calibration session (before any output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_session') {
    $cycle_id = isset($_POST['cycle_id']) ? (int)$_POST['cycle_id'] : 0;
    $name = trim(sanitize($_POST['name'] ?? ''));
    $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
    $facilitator_id = !empty($_POST['facilitator_id']) ? (int)$_POST['facilitator_id'] : null;
    $scheduled_date = !empty(trim($_POST['scheduled_date'] ?? '')) ? trim($_POST['scheduled_date']) : null;
    if ($scheduled_date) {
        $scheduled_date = str_replace('T', ' ', $scheduled_date);
        if (strlen($scheduled_date) === 16) {
            $scheduled_date .= ':00';
        } elseif (strlen($scheduled_date) === 10) {
            $scheduled_date .= ' 09:00:00';
        }
    }

    if ($cycle_id > 0 && $name !== '') {
        $stmt = $db->prepare("INSERT INTO calibration_sessions (cycle_id, name, department_id, facilitator_id, scheduled_date, status) VALUES (?, ?, ?, ?, ?, 'scheduled')");
        $stmt->bind_param("isiss", $cycle_id, $name, $department_id, $facilitator_id, $scheduled_date);
        if ($stmt->execute()) {
            header('Location: calibration.php?success=session_created');
            exit;
        }
        $calibrationError = 'Could not create session.';
    } else {
        $calibrationError = 'Cycle and session name are required.';
    }
}

require_once '../includes/header.php';

$db = Database::getInstance();

// Calibration sessions (table may not exist on very old installs)
$sessions = [];
$sessionsResult = @$db->query("
    SELECT cs.*, 
           rc.name as cycle_name,
           rc.start_date, rc.end_date,
           d.name as department_name,
           CONCAT(u.first_name, ' ', u.last_name) as facilitator_name
    FROM calibration_sessions cs
    JOIN review_cycles rc ON cs.cycle_id = rc.id
    LEFT JOIN kpi_departments d ON cs.department_id = d.id
    LEFT JOIN users u ON cs.facilitator_id = u.id
    ORDER BY cs.scheduled_date DESC, cs.id DESC
");
if ($sessionsResult) {
    while ($row = $sessionsResult->fetch_assoc()) {
        $sessions[] = $row;
    }
}

// Cycles in calibration status
$cyclesCalibration = [];
$cyRes = $db->query("SELECT id, name, start_date, end_date, status FROM review_cycles WHERE status = 'calibration' ORDER BY start_date DESC");
if ($cyRes) {
    while ($row = $cyRes->fetch_assoc()) {
        $cyclesCalibration[] = $row;
    }
}

// All cycles for dropdown and for rating distribution filter
$allCycles = $db->query("SELECT id, name, start_date, end_date FROM review_cycles ORDER BY start_date DESC");
$cycleFilter = isset($_GET['cycle_id']) ? (int)$_GET['cycle_id'] : 0;

// Rating distribution: finalized reviews for selected cycle
$distribution = [];
if ($cycleFilter > 0) {
    $distResult = $db->query("
        SELECT pr.id, pr.employee_id, pr.review_type, pr.overall_score, pr.overall_rating, pr.status,
               CONCAT(u.first_name, ' ', u.last_name) as employee_name,
               u.position,
               d.name as department_name,
               CONCAT(r.first_name, ' ', r.last_name) as reviewer_name
        FROM performance_reviews pr
        JOIN users u ON pr.employee_id = u.id
        LEFT JOIN kpi_departments d ON u.department_id = d.id
        LEFT JOIN users r ON pr.reviewer_id = r.id
        WHERE pr.cycle_id = $cycleFilter AND pr.status = 'finalized'
        ORDER BY pr.overall_score DESC, u.last_name
    ");
    if ($distResult) {
        while ($row = $distResult->fetch_assoc()) {
            $distribution[] = $row;
        }
    }
}

// Dropdowns for create form
$cyclesDropdown = $db->query("SELECT id, name FROM review_cycles ORDER BY start_date DESC");
$departments = $db->query("SELECT id, name FROM kpi_departments ORDER BY name");
$facilitators = $db->query("SELECT id, first_name, last_name FROM users ORDER BY first_name, last_name");

require_once '../includes/sidebar_admin.php';
?>
        <?php if (isset($_GET['success']) && $_GET['success'] === 'session_created'): ?>
        <div class="mb-6 p-4 rounded-lg bg-success-50 border border-success-200 dark:bg-success-900/20 dark:border-success-800">
            <p class="text-sm text-success-700 dark:text-success-400">Calibration session created.</p>
        </div>
        <?php endif; ?>

        <?php if ($calibrationError): ?>
        <div class="mb-6 p-4 rounded-lg bg-error-50 border border-error-200 dark:bg-error-900/20 dark:border-error-800">
            <p class="text-sm text-error-700 dark:text-error-400"><?php echo htmlspecialchars($calibrationError); ?></p>
        </div>
        <?php endif; ?>

        <!-- Create calibration session -->
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden mb-6">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">New Calibration Session</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Schedule a calibration meeting for a review cycle.</p>
            </div>
            <form method="post" class="p-6">
                <input type="hidden" name="action" value="create_session">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Review cycle <span class="text-error-500">*</span></label>
                        <select name="cycle_id" required class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <option value="">Select cycle</option>
                            <?php if ($cyclesDropdown): while ($c = $cyclesDropdown->fetch_assoc()): ?>
                            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Session name <span class="text-error-500">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. Engineering Calibration" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Department</label>
                        <select name="department_id" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <option value="">All</option>
                            <?php if ($departments): while ($d = $departments->fetch_assoc()): ?>
                            <option value="<?php echo (int)$d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Facilitator</label>
                        <select name="facilitator_id" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <option value="">—</option>
                            <?php if ($facilitators): while ($f = $facilitators->fetch_assoc()): ?>
                            <option value="<?php echo (int)$f['id']; ?>" <?php echo ($default_facilitator_id && $f['id'] == $default_facilitator_id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Scheduled date</label>
                        <input type="datetime-local" name="scheduled_date" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600">Create session</button>
                </div>
            </form>
        </div>

        <!-- Calibration sessions list -->
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden mb-6">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Calibration Sessions</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Scheduled and past calibration meetings.</p>
            </div>
            <?php if (!empty($sessions)): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Session</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Cycle</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Facilitator</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Scheduled</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($sessions as $s): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="p-4 font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($s['name']); ?></td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo htmlspecialchars($s['cycle_name']); ?></td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo htmlspecialchars($s['department_name'] ?? '—'); ?></td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo htmlspecialchars($s['facilitator_name'] ?? '—'); ?></td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo $s['scheduled_date'] ? formatDate($s['scheduled_date'], 'M d, Y H:i') : '—'; ?></td>
                            <td class="p-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($s['status']); ?>">
                                    <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $s['status']))); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                <p>No calibration sessions yet. Create one above.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Cycles in calibration status -->
        <?php if (!empty($cyclesCalibration)): ?>
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden mb-6">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Cycles in calibration</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Review cycles currently in calibration phase.</p>
            </div>
            <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                <?php foreach ($cyclesCalibration as $cy): ?>
                <li class="p-4 flex items-center justify-between">
                    <div>
                        <span class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($cy['name']); ?></span>
                        <span class="text-sm text-gray-500 dark:text-gray-400 ml-2"><?php echo formatDate($cy['start_date']); ?> – <?php echo formatDate($cy['end_date']); ?></span>
                    </div>
                    <a href="cycle_detail.php?id=<?php echo (int)$cy['id']; ?>" class="text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">View cycle</a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Rating distribution by cycle -->
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Rating distribution</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Finalized review scores by cycle for calibration discussion.</p>
            </div>
            <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                <form method="get" class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[200px]">
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Review cycle</label>
                        <select name="cycle_id" onchange="this.form.submit()" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <option value="">Select cycle</option>
                            <?php if ($allCycles): while ($ac = $allCycles->fetch_assoc()): ?>
                            <option value="<?php echo (int)$ac['id']; ?>" <?php echo ($cycleFilter === (int)$ac['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($ac['name']); ?></option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-lg border border-gray-200 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">Show</button>
                </form>
            </div>
            <?php if ($cycleFilter > 0): ?>
            <?php if (!empty($distribution)): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Review type</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Reviewer</th>
                            <th class="text-right p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Score</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($distribution as $row): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="p-4">
                                <span class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($row['employee_name']); ?></span>
                                <?php if (!empty($row['position'])): ?><br><span class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($row['position']); ?></span><?php endif; ?>
                            </td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo htmlspecialchars($row['department_name'] ?? '—'); ?></td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400 capitalize"><?php echo htmlspecialchars(str_replace('_', ' ', $row['review_type'])); ?></td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo htmlspecialchars($row['reviewer_name'] ?? '—'); ?></td>
                            <td class="p-4 text-right font-medium text-gray-900 dark:text-white"><?php echo $row['overall_score'] !== null ? number_format((float)$row['overall_score'], 1) : '—'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                <p>No finalized reviews for this cycle yet.</p>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                <p>Select a review cycle above to see rating distribution.</p>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
