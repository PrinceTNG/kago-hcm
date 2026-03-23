<?php
$pageTitle = 'Edit Competency';
$currentPage = 'competencies';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    redirect('competencies.php');
}

$competency = null;
$res = $db->query("SELECT * FROM competencies WHERE id = $id");
if ($res && $res->num_rows > 0) {
    $competency = $res->fetch_assoc();
}
if (!$competency) {
    redirect('competencies.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(sanitize($_POST['name'] ?? ''));
    $description = trim(sanitize($_POST['description'] ?? ''));
    $category = in_array($_POST['category'] ?? '', ['core', 'leadership', 'technical', 'behavioral']) ? $_POST['category'] : 'core';
    $level_1 = trim(sanitize($_POST['level_1_description'] ?? ''));
    $level_2 = trim(sanitize($_POST['level_2_description'] ?? ''));
    $level_3 = trim(sanitize($_POST['level_3_description'] ?? ''));
    $level_4 = trim(sanitize($_POST['level_4_description'] ?? ''));
    $level_5 = trim(sanitize($_POST['level_5_description'] ?? ''));
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($name !== '') {
        $stmt = $db->prepare("UPDATE competencies SET name = ?, description = ?, category = ?, level_1_description = ?, level_2_description = ?, level_3_description = ?, level_4_description = ?, level_5_description = ?, is_active = ? WHERE id = ?");
        $stmt->bind_param("ssssssssii", $name, $description, $category, $level_1, $level_2, $level_3, $level_4, $level_5, $is_active, $id);
        if ($stmt->execute()) {
            header('Location: competencies.php?success=1');
            exit;
        }
    }
}

require_once '../includes/sidebar_admin.php';
$c = $competency;
?>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Edit Competency</h1>
            <a href="competencies.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                Back to Competencies
            </a>
        </div>

        <form method="post" class="max-w-3xl space-y-6">
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Competency details</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name *</label>
                        <input type="text" name="name" required maxlength="100"
                               value="<?php echo htmlspecialchars($c['name'] ?? ''); ?>"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                               placeholder="e.g. Communication">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category</label>
                        <select name="category" class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="core" <?php echo ($c['category'] ?? '') === 'core' ? 'selected' : ''; ?>>Core</option>
                            <option value="leadership" <?php echo ($c['category'] ?? '') === 'leadership' ? 'selected' : ''; ?>>Leadership</option>
                            <option value="technical" <?php echo ($c['category'] ?? '') === 'technical' ? 'selected' : ''; ?>>Technical</option>
                            <option value="behavioral" <?php echo ($c['category'] ?? '') === 'behavioral' ? 'selected' : ''; ?>>Behavioral</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                        <textarea name="description" rows="3" class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white" placeholder="Brief description of this competency"><?php echo htmlspecialchars($c['description'] ?? ''); ?></textarea>
                    </div>
                    <div class="pt-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Level descriptions (optional)</label>
                        <div class="space-y-3">
                            <?php for ($i = 1; $i <= 5; $i++): $key = 'level_' . $i . '_description'; ?>
                            <div>
                                <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">Level <?php echo $i; ?></label>
                                <input type="text" name="<?php echo $key; ?>"
                                       value="<?php echo htmlspecialchars($c[$key] ?? ''); ?>"
                                       class="w-full px-4 py-2 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                       placeholder="Description for level <?php echo $i; ?>">
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" id="is_active" value="1" <?php echo !empty($c['is_active']) ? 'checked' : ''; ?>
                               class="rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                        <label for="is_active" class="text-sm text-gray-700 dark:text-gray-300">Active</label>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="px-6 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">Save changes</button>
                <a href="competencies.php" class="px-6 py-3 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">Cancel</a>
            </div>
        </form>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
