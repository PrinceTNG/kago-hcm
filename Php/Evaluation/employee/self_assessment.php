<?php
$pageTitle = 'Self Assessment';
$currentPage = 'self_assessment';

require_once '../config/database.php';
require_once '../config/use_employees_data.php';

// Start session to get logged-in employee
if (session_status() === PHP_SESSION_NONE) { session_set_cookie_params(['path' => '/', 'lifetime' => 0]); session_start(); }
$_sessionEmpId = $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? null;

$db = Database::getInstance();
if (useEmployeesTable($db)) {
    $e = getCurrentEmployee($db, $_sessionEmpId);
    $userId = $e ? (int)$e['id'] : 0;
} else {
    $r = $db->query("SELECT id FROM users LIMIT 1");
    $userId = ($r && $r->num_rows) ? (int)$r->fetch_assoc()['id'] : 1;
}
if ($userId <= 0) $userId = 1;

// Handle form submission BEFORE any output (so redirect works)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && ($_POST['action'] === 'save_assessment' || $_POST['action'] === 'submit_assessment')) {
    $review_id = intval($_POST['review_id'] ?? 0);
    $scores = $_POST['scores'] ?? [];
    $comments = $_POST['comments'] ?? [];
    $strengths = sanitize($_POST['strengths'] ?? '');
    $improvements = sanitize($_POST['improvements'] ?? '');
    $employee_comments = sanitize($_POST['employee_comments'] ?? '');

    $check = $db->query("SELECT id FROM performance_reviews WHERE id = $review_id AND employee_id = $userId");
    if ($review_id > 0 && $check && $check->num_rows > 0) {
        foreach ($scores as $metric_id => $score) {
            $metric_id = intval($metric_id);
            if ($metric_id < 1) continue;
            $score_val = floatval($score);
            $comment = sanitize($comments[$metric_id] ?? '');

            $metricInfo = $db->query("SELECT category_id FROM kpi_metrics WHERE id = $metric_id");
            $category_id = null;
            if ($metricInfo && $metricInfo->num_rows > 0) {
                $category_id = $metricInfo->fetch_assoc()['category_id'];
            }
            if ($category_id === null) continue;

            $existing = $db->query("SELECT id FROM review_scores WHERE review_id = $review_id AND metric_id = $metric_id");
            if ($existing && $existing->num_rows > 0) {
                $stmt = $db->prepare("UPDATE review_scores SET score = ?, comments = ? WHERE review_id = ? AND metric_id = ?");
                $stmt->bind_param("dsii", $score_val, $comment, $review_id, $metric_id);
            } else {
                $stmt = $db->prepare("INSERT INTO review_scores (review_id, metric_id, category_id, score, comments) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiids", $review_id, $metric_id, $category_id, $score_val, $comment);
            }
            $stmt->execute();
        }

        $overallResult = $db->query("
            SELECT SUM(rs.score * m.weight / 100) as weighted_score
            FROM review_scores rs
            JOIN kpi_metrics m ON rs.metric_id = m.id
            WHERE rs.review_id = $review_id
        ");
        $overall = $overallResult && $overallResult->num_rows > 0 ? $overallResult->fetch_assoc() : null;
        $overall_score = $overall['weighted_score'] ?? 0;

        $status = ($_POST['action'] === 'submit_assessment') ? 'submitted' : 'in_progress';
        $stmt = $db->prepare("UPDATE performance_reviews SET status = ?, overall_score = ?, strengths = ?, improvements = ?, employee_comments = ?" . ($_POST['action'] === 'submit_assessment' ? ", submitted_at = NOW()" : "") . " WHERE id = ?");
        $stmt->bind_param("sdsssi", $status, $overall_score, $strengths, $improvements, $employee_comments, $review_id);
        $stmt->execute();

        $message = ($_POST['action'] === 'submit_assessment') ? 'submitted' : 'saved';
        header("Location: self_assessment.php?success=$message&review_id=$review_id");
        exit;
    }
}

require_once '../includes/header.php';

$db = Database::getInstance();
$userId = $currentUser['id'];
if ($userId <= 0 && useEmployeesTable($db)) { $e = getCurrentEmployee($db, $_sessionEmpId); $userId = $e ? (int)$e['id'] : 0; }
if ($userId <= 0) $userId = 1;

// Get active review cycles with templates (include all role types so at least one template appears per cycle)
$cyclesResult = @$db->query("
    SELECT rc.id, rc.name, rc.start_date, rc.end_date, rc.self_review_deadline, rc.status,
           kt.name as template_name, kt.id as template_id,
           pr.id as review_id, pr.status as review_status
    FROM review_cycles rc
    JOIN kpi_templates kt ON (kt.is_active = 1 OR kt.is_active IS NULL)
    LEFT JOIN performance_reviews pr ON pr.cycle_id = rc.id AND pr.employee_id = " . (int)$userId . " AND pr.review_type = 'self'
    WHERE rc.status = 'active'
    ORDER BY rc.start_date DESC, kt.id ASC
");

// Get specific review if ID provided
$reviewId = isset($_GET['review_id']) ? intval($_GET['review_id']) : null;
$currentReview = null;
$template = null;
$categories = [];

if ($reviewId) {
    $reviewResult = $db->query("
        SELECT pr.*, rc.name as cycle_name, kt.id as template_id, kt.name as template_name
        FROM performance_reviews pr
        JOIN review_cycles rc ON pr.cycle_id = rc.id
        JOIN kpi_templates kt ON pr.template_id = kt.id
        WHERE pr.id = $reviewId AND pr.employee_id = " . (int)$userId . " AND pr.review_type = 'self'
    ");

    if ($reviewResult && $reviewResult->num_rows > 0) {
        $currentReview = $reviewResult->fetch_assoc();
        $template_id = (int)$currentReview['template_id'];

        $catResult = @$db->query("
            SELECT c.*,
                   GROUP_CONCAT(m.id ORDER BY m.sort_order) as metric_ids,
                   GROUP_CONCAT(m.name ORDER BY m.sort_order SEPARATOR '||') as metric_names,
                   GROUP_CONCAT(COALESCE(m.measurement_type,'rating') ORDER BY m.sort_order SEPARATOR '||') as metric_types,
                   GROUP_CONCAT(m.target_value ORDER BY m.sort_order SEPARATOR '||') as metric_targets,
                   GROUP_CONCAT(COALESCE(m.weight,0) ORDER BY m.sort_order SEPARATOR '||') as metric_weights
            FROM kpi_categories c
            LEFT JOIN kpi_metrics m ON m.category_id = c.id
            WHERE c.template_id = $template_id
            GROUP BY c.id
            ORDER BY c.sort_order
        ");

        if ($catResult) {
            while ($cat = $catResult->fetch_assoc()) {
                $cat['metrics'] = [];
                if (!empty($cat['metric_ids'])) {
                    $ids = explode(',', $cat['metric_ids']);
                    $names = explode('||', $cat['metric_names'] ?? '');
                    $types = explode('||', $cat['metric_types'] ?? '');
                    $targets = explode('||', $cat['metric_targets'] ?? '');
                    $weights = explode('||', $cat['metric_weights'] ?? '');
                    $cnt = count($ids);
                    for ($i = 0; $i < $cnt; $i++) {
                        $cat['metrics'][] = [
                            'id' => $ids[$i],
                            'name' => $names[$i] ?? '',
                            'type' => $types[$i] ?? 'rating',
                            'target' => $targets[$i] ?? '',
                            'weight' => $weights[$i] ?? 0
                        ];
                    }
                }
                $categories[] = $cat;
            }
        }

        $scoresResult = @$db->query("SELECT * FROM review_scores WHERE review_id = $reviewId");
        $existingScores = [];
        if ($scoresResult) {
            while ($score = $scoresResult->fetch_assoc()) {
                $existingScores[$score['metric_id']] = $score;
            }
        }
    }
}

require_once '../includes/sidebar_employee.php';
?>
        <div class="flex flex-wrap items-center gap-3 mb-6">
            <a href="my_reviews.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                My Reviews
            </a>
            <a href="self_assessment.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                Self Assessments
            </a>
            <a href="give_recognition.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                Give Recognition
            </a>
            <a href="development.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                Development Plan
            </a>
            <a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Dashboard
            </a>
        </div>

        <?php if (isset($_GET['success'])): ?>
        <div class="mb-6 p-4 rounded-lg bg-success-50 border border-success-200 dark:bg-success-900/20 dark:border-success-800">
            <p class="text-sm text-success-700 dark:text-success-400">
                <?php echo (isset($_GET['success']) && $_GET['success'] === 'submitted') ? 'Self assessment submitted successfully!' : 'Progress saved successfully!'; ?>
            </p>
        </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
        <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 dark:bg-red-900/20 dark:border-red-800">
            <p class="text-sm text-red-700 dark:text-red-400">
                <?php
                if ($_GET['error'] === 'start_failed') echo 'Could not start the assessment. Please try again or contact support.';
                elseif ($_GET['error'] === 'invalid') echo 'Invalid request. Please choose a cycle and try again.';
                else echo 'Something went wrong. Please try again.';
                ?>
            </p>
        </div>
        <?php endif; ?>

        <?php if ($currentReview && count($categories) === 0): ?>
        <!-- Review found but no categories in template -->
        <div class="bg-white rounded-2xl p-8 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center max-w-lg mx-auto">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-2"><?php echo htmlspecialchars($currentReview['cycle_name']); ?></h2>
            <p class="text-gray-500 dark:text-gray-400 mb-6">No assessment criteria have been set up for this review template yet. Please contact your manager or HR.</p>
            <a href="self_assessment.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600">
                Back to Self Assessments
            </a>
        </div>
        <?php elseif ($currentReview && count($categories) > 0): ?>
        <!-- Assessment Form -->
        <form method="POST" id="assessmentForm">
            <input type="hidden" name="review_id" value="<?php echo $currentReview['id']; ?>">
            
            <!-- Review Header -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-3 mb-1">
                            <a href="self_assessment.php" class="text-sm text-brand-600 dark:text-brand-400 hover:underline">← Back to Self Assessments</a>
                        </div>
                        <h2 class="text-xl font-semibold text-gray-900 dark:text-white"><?php echo $currentReview['cycle_name']; ?></h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Template: <?php echo $currentReview['template_name']; ?></p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo getStatusBadgeClass($currentReview['status']); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $currentReview['status'])); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Progress indicator -->
                <div class="mt-6">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Assessment Progress</span>
                        <span id="progressPercent" class="text-sm font-medium text-brand-600 dark:text-brand-400">0%</span>
                    </div>
                    <div class="w-full h-2 bg-gray-100 rounded-full dark:bg-gray-700">
                        <div id="progressBar" class="h-2 rounded-full bg-brand-500 transition-all duration-300" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <!-- Rating Scale Legend -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Rating Scale</h4>
                <div class="flex flex-wrap gap-4">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded bg-error-500 flex items-center justify-center text-white text-xs font-bold">1</div>
                        <span class="text-xs text-gray-600 dark:text-gray-400">Needs Improvement</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded bg-warning-500 flex items-center justify-center text-white text-xs font-bold">2</div>
                        <span class="text-xs text-gray-600 dark:text-gray-400">Developing</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded bg-blue-500 flex items-center justify-center text-white text-xs font-bold">3</div>
                        <span class="text-xs text-gray-600 dark:text-gray-400">Meets Expectations</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded bg-success-500 flex items-center justify-center text-white text-xs font-bold">4</div>
                        <span class="text-xs text-gray-600 dark:text-gray-400">Exceeds Expectations</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded bg-purple-500 flex items-center justify-center text-white text-xs font-bold">5</div>
                        <span class="text-xs text-gray-600 dark:text-gray-400">Outstanding</span>
                    </div>
                </div>
            </div>

            <!-- Categories and Metrics -->
            <?php foreach ($categories as $category): ?>
            <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6 overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white"><?php echo $category['name']; ?></h3>
                            <?php if ($category['description']): ?>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1"><?php echo $category['description']; ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-brand-50 text-brand-600 text-sm font-medium dark:bg-brand-500/10 dark:text-brand-400">
                            Weight: <?php echo $category['weight']; ?>%
                        </span>
                    </div>
                </div>
                
                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    <?php foreach ($category['metrics'] as $metric): ?>
                    <?php $existingScore = $existingScores[$metric['id']] ?? null; ?>
                    <div class="p-6" x-data="{ showComment: <?php echo $existingScore && $existingScore['comments'] ? 'true' : 'false'; ?> }">
                        <div class="flex flex-col lg:flex-row lg:items-start gap-4">
                            <div class="flex-1">
                                <div class="flex items-start gap-3">
                                    <div class="flex-1">
                                        <h4 class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $metric['name']; ?></h4>
                                        <div class="flex items-center gap-3 mt-1">
                                            <?php if ($metric['target']): ?>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">Target: <?php echo $metric['target']; ?></span>
                                            <?php endif; ?>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">Weight: <?php echo $metric['weight']; ?>%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex flex-col items-end gap-3">
                                <!-- Rating buttons -->
                                <?php if ($metric['type'] === 'rating'): ?>
                                <div class="flex items-center gap-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php 
                                    $colors = [
                                        1 => 'hover:bg-error-500 hover:border-error-500',
                                        2 => 'hover:bg-warning-500 hover:border-warning-500',
                                        3 => 'hover:bg-blue-500 hover:border-blue-500',
                                        4 => 'hover:bg-success-500 hover:border-success-500',
                                        5 => 'hover:bg-purple-500 hover:border-purple-500'
                                    ];
                                    $activeColors = [
                                        1 => 'bg-error-500 border-error-500 text-white',
                                        2 => 'bg-warning-500 border-warning-500 text-white',
                                        3 => 'bg-blue-500 border-blue-500 text-white',
                                        4 => 'bg-success-500 border-success-500 text-white',
                                        5 => 'bg-purple-500 border-purple-500 text-white'
                                    ];
                                    $isActive = $existingScore && intval($existingScore['score']) === $i;
                                    ?>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="scores[<?php echo $metric['id']; ?>]" value="<?php echo $i; ?>" 
                                               class="hidden rating-input" data-metric="<?php echo $metric['id']; ?>"
                                               <?php echo $isActive ? 'checked' : ''; ?>>
                                        <span class="rating-btn w-10 h-10 rounded-lg border-2 border-gray-200 flex items-center justify-center text-sm font-bold transition-all
                                                     <?php echo $isActive ? $activeColors[$i] : 'text-gray-400 dark:border-gray-600 ' . $colors[$i]; ?> hover:text-white">
                                            <?php echo $i; ?>
                                        </span>
                                    </label>
                                    <?php endfor; ?>
                                </div>
                                <?php elseif ($metric['type'] === 'percentage'): ?>
                                <div class="flex items-center gap-2">
                                    <input type="number" name="scores[<?php echo $metric['id']; ?>]" min="0" max="100" 
                                           value="<?php echo $existingScore ? $existingScore['score'] : ''; ?>"
                                           class="w-20 px-3 py-2 rounded-lg border border-gray-200 text-sm text-center dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <span class="text-sm text-gray-500">%</span>
                                </div>
                                <?php elseif ($metric['type'] === 'numeric'): ?>
                                <input type="number" name="scores[<?php echo $metric['id']; ?>]" step="0.01"
                                       value="<?php echo $existingScore ? $existingScore['score'] : ''; ?>"
                                       class="w-24 px-3 py-2 rounded-lg border border-gray-200 text-sm text-center dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <?php elseif ($metric['type'] === 'yes_no'): ?>
                                <div class="flex items-center gap-2">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="scores[<?php echo $metric['id']; ?>]" value="1" class="hidden"
                                               <?php echo $existingScore && $existingScore['score'] == 1 ? 'checked' : ''; ?>>
                                        <span class="px-4 py-2 rounded-lg border-2 border-gray-200 text-sm font-medium transition-all hover:border-success-500 hover:bg-success-50 dark:border-gray-600">Yes</span>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="scores[<?php echo $metric['id']; ?>]" value="0" class="hidden"
                                               <?php echo $existingScore && $existingScore['score'] == 0 ? 'checked' : ''; ?>>
                                        <span class="px-4 py-2 rounded-lg border-2 border-gray-200 text-sm font-medium transition-all hover:border-error-500 hover:bg-error-50 dark:border-gray-600">No</span>
                                    </label>
                                </div>
                                <?php endif; ?>
                                
                                <button type="button" @click="showComment = !showComment" 
                                        class="text-xs text-brand-500 hover:text-brand-600">
                                    <span x-text="showComment ? 'Hide comment' : 'Add comment'"></span>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Comment field -->
                        <div x-show="showComment" x-collapse class="mt-4">
                            <textarea name="comments[<?php echo $metric['id']; ?>]" rows="2"
                                      class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                      placeholder="Add supporting comments or evidence..."><?php echo $existingScore ? $existingScore['comments'] : ''; ?></textarea>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Summary Section -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Summary & Reflection</h3>
                
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Key Strengths
                            <span class="text-gray-400 font-normal">(What did you do well this period?)</span>
                        </label>
                        <textarea name="strengths" rows="4"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                  placeholder="Describe your key achievements and strengths..."><?php echo $currentReview['strengths'] ?? ''; ?></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Areas for Improvement
                            <span class="text-gray-400 font-normal">(Where can you grow?)</span>
                        </label>
                        <textarea name="improvements" rows="4"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                  placeholder="Identify areas where you'd like to improve..."><?php echo $currentReview['improvements'] ?? ''; ?></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Additional Comments
                            <span class="text-gray-400 font-normal">(Any other feedback or context)</span>
                        </label>
                        <textarea name="employee_comments" rows="3"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                  placeholder="Any additional comments..."><?php echo $currentReview['employee_comments'] ?? ''; ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-between bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <a href="my_reviews.php" class="px-4 py-2.5 rounded-lg border border-gray-200 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                    Cancel
                </a>
                <div class="flex items-center gap-3">
                    <button type="submit" name="action" value="save_assessment" 
                            class="px-6 py-2.5 rounded-lg border border-gray-200 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        Save Draft
                    </button>
                    <button type="submit" name="action" value="submit_assessment" 
                            class="px-6 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600"
                            onclick="return confirm('Are you sure you want to submit? You won\'t be able to edit after submission.')">
                        Submit Assessment
                    </button>
                </div>
            </div>
        </form>

        <?php else: ?>
        <!-- No active review - Show available cycles -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Available Self Assessments</h2>
            
            <?php if ($cyclesResult && $cyclesResult->num_rows > 0): ?>
            <div class="space-y-4">
                <?php while ($cycle = $cyclesResult->fetch_assoc()): ?>
                <div class="flex items-center justify-between p-4 rounded-xl border border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                    <div>
                        <h3 class="font-medium text-gray-900 dark:text-white"><?php echo $cycle['name']; ?></h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            <?php echo formatDate($cycle['start_date']); ?> - <?php echo formatDate($cycle['end_date']); ?>
                        </p>
                        <?php if ($cycle['self_review_deadline']): ?>
                        <p class="text-xs text-warning-600 dark:text-warning-400 mt-1">
                            Self-review deadline: <?php echo formatDate($cycle['self_review_deadline']); ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center gap-3">
                        <?php if ($cycle['review_id']): ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($cycle['review_status']); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $cycle['review_status'])); ?>
                        </span>
                        <?php if ($cycle['review_status'] !== 'submitted' && $cycle['review_status'] !== 'finalized'): ?>
                        <a href="self_assessment.php?review_id=<?php echo (int)$cycle['review_id']; ?>" 
                           class="px-4 py-2 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 inline-block">
                            Continue
                        </a>
                        <?php endif; ?>
                        <?php else: ?>
                        <form method="POST" action="start_assessment.php">
                            <input type="hidden" name="cycle_id" value="<?php echo $cycle['id']; ?>">
                            <input type="hidden" name="template_id" value="<?php echo $cycle['template_id']; ?>">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600">
                                Start Assessment
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-12">
                <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">No Active Review Cycles</h3>
                <p class="text-gray-500 dark:text-gray-400 mt-2">There are no review cycles requiring your self-assessment at this time.</p>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Rating button styling
    document.querySelectorAll('.rating-input').forEach(input => {
        input.addEventListener('change', function() {
            const metricId = this.dataset.metric;
            const value = parseInt(this.value);
            
            // Reset all buttons for this metric
            document.querySelectorAll(`input[name="scores[${metricId}]"]`).forEach(inp => {
                const btn = inp.nextElementSibling;
                btn.className = btn.className.replace(/bg-\w+-500|border-\w+-500|text-white/g, '');
                btn.classList.add('text-gray-400', 'border-gray-200', 'dark:border-gray-600');
            });
            
            // Style selected button
            const btn = this.nextElementSibling;
            btn.classList.remove('text-gray-400', 'border-gray-200', 'dark:border-gray-600');
            
            const colors = {
                1: ['bg-error-500', 'border-error-500', 'text-white'],
                2: ['bg-warning-500', 'border-warning-500', 'text-white'],
                3: ['bg-blue-500', 'border-blue-500', 'text-white'],
                4: ['bg-success-500', 'border-success-500', 'text-white'],
                5: ['bg-purple-500', 'border-purple-500', 'text-white']
            };
            
            colors[value].forEach(c => btn.classList.add(c));
            updateProgress();
        });
    });

    // Update progress (only when assessment form and progress elements exist)
    function updateProgress() {
        var progressPercent = document.getElementById('progressPercent');
        var progressBar = document.getElementById('progressBar');
        if (!progressPercent || !progressBar) return;
        var totalMetrics = document.querySelectorAll('.rating-input').length / 5;
        if (totalMetrics === 0) return;
        var answeredMetrics = document.querySelectorAll('.rating-input:checked').length;
        var percent = Math.round((answeredMetrics / totalMetrics) * 100);
        progressPercent.textContent = percent + '%';
        progressBar.style.width = percent + '%';
    }

    updateProgress();
});
</script>

<?php require_once '../includes/footer.php'; ?>