<?php
$pageTitle = 'Edit KPI Template';
$currentPage = 'templates';

require_once '../config/database.php';
require_once '../includes/header.php';

$db = Database::getInstance();

$templateId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$templateId) {
    redirect('templates.php');
}

// Get template
$template = $db->query("SELECT * FROM kpi_templates WHERE id = $templateId")->fetch_assoc();

if (!$template) {
    redirect('templates.php');
}

// Get categories with metrics
$categories = [];
$catResult = $db->query("SELECT * FROM kpi_categories WHERE template_id = $templateId ORDER BY sort_order");
while ($cat = $catResult->fetch_assoc()) {
    $cat['metrics'] = [];
    $metResult = $db->query("SELECT * FROM kpi_metrics WHERE category_id = {$cat['id']} ORDER BY sort_order");
    while ($met = $metResult->fetch_assoc()) {
        $cat['metrics'][] = $met;
    }
    $categories[] = $cat;
}

// Get departments
$departments = $db->query("SELECT id, name FROM kpi_departments ORDER BY name");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $role_type = sanitize($_POST['role_type']);
    $department_id = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
    $review_period = sanitize($_POST['review_period']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $categoriesData = json_decode($_POST['categories'] ?? '[]', true);
    
    // Update template
    $stmt = $db->prepare("UPDATE kpi_templates SET name = ?, description = ?, role_type = ?, department_id = ?, review_period = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("sssisii", $name, $description, $role_type, $department_id, $review_period, $is_active, $templateId);
    $stmt->execute();
    
    // Delete existing categories and metrics
    $db->query("DELETE FROM kpi_categories WHERE template_id = $templateId");
    
    // Insert new categories and metrics
    foreach ($categoriesData as $catIndex => $category) {
        if (empty($category['name'])) continue;
        
        $cat_stmt = $db->prepare("INSERT INTO kpi_categories (template_id, name, weight, sort_order) VALUES (?, ?, ?, ?)");
        $cat_weight = floatval($category['weight'] ?? 0);
        $cat_stmt->bind_param("isdi", $templateId, $category['name'], $cat_weight, $catIndex);
        $cat_stmt->execute();
        $category_id = $db->lastInsertId();
        
        if (!empty($category['metrics'])) {
            foreach ($category['metrics'] as $metIndex => $metric) {
                if (empty($metric['name'])) continue;
                
                $met_stmt = $db->prepare("INSERT INTO kpi_metrics (category_id, template_id, name, measurement_type, target_value, weight, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $met_target = floatval($metric['target'] ?? 0);
                $met_weight = floatval($metric['weight'] ?? 0);
                $met_type = $metric['type'] ?? 'rating';
                $met_stmt->bind_param("iissddi", $category_id, $templateId, $metric['name'], $met_type, $met_target, $met_weight, $metIndex);
                $met_stmt->execute();
            }
        }
    }
    
    header("Location: templates.php?success=updated");
    exit;
}

require_once '../includes/sidebar_admin.php';
?>
        <form id="templateForm" class="max-w-5xl mx-auto space-y-6">
            <input type="hidden" name="template_id" value="<?php echo $templateId; ?>">
            
            <!-- Template Basic Info -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Template Information</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Template Name *</label>
                        <input type="text" name="name" required value="<?php echo htmlspecialchars($template['name']); ?>"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                        <textarea name="description" rows="3"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"><?php echo htmlspecialchars($template['description']); ?></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Role Type *</label>
                        <select name="role_type" required
                                class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="all" <?php echo $template['role_type'] === 'all' ? 'selected' : ''; ?>>All Employees</option>
                            <option value="developer" <?php echo $template['role_type'] === 'developer' ? 'selected' : ''; ?>>Developers</option>
                            <option value="hr" <?php echo $template['role_type'] === 'hr' ? 'selected' : ''; ?>>HR</option>
                            <option value="it" <?php echo $template['role_type'] === 'it' ? 'selected' : ''; ?>>IT</option>
                            <option value="finance" <?php echo $template['role_type'] === 'finance' ? 'selected' : ''; ?>>Finance</option>
                            <option value="marketing" <?php echo $template['role_type'] === 'marketing' ? 'selected' : ''; ?>>Marketing</option>
                            <option value="manager" <?php echo $template['role_type'] === 'manager' ? 'selected' : ''; ?>>Managers</option>
                            <option value="employee" <?php echo $template['role_type'] === 'employee' ? 'selected' : ''; ?>>General Employees</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Department</label>
                        <select name="department_id"
                                class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="">All Departments</option>
                            <?php while ($dept = $departments->fetch_assoc()): ?>
                            <option value="<?php echo $dept['id']; ?>" <?php echo $template['department_id'] == $dept['id'] ? 'selected' : ''; ?>>
                                <?php echo $dept['name']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Review Period *</label>
                        <select name="review_period" required
                                class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="monthly" <?php echo $template['review_period'] === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                            <option value="quarterly" <?php echo $template['review_period'] === 'quarterly' ? 'selected' : ''; ?>>Quarterly</option>
                            <option value="semi-annual" <?php echo $template['review_period'] === 'semi-annual' ? 'selected' : ''; ?>>Semi-Annual</option>
                            <option value="annual" <?php echo $template['review_period'] === 'annual' ? 'selected' : ''; ?>>Annual</option>
                        </select>
                    </div>

                    <div class="flex items-center">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="is_active" <?php echo $template['is_active'] ? 'checked' : ''; ?>
                                   class="w-5 h-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                            <span class="font-medium text-gray-900 dark:text-white">Active Template</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Categories & Metrics -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Categories & Metrics</h2>
                    <button type="button" id="addCategoryBtn" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-50 text-brand-600 text-sm font-medium hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Add Category
                    </button>
                </div>

                <div class="mb-6 p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Total Weight</span>
                        <span id="totalWeight" class="text-sm font-bold text-brand-600">0%</span>
                    </div>
                    <div class="w-full h-2 bg-gray-200 rounded-full dark:bg-gray-600">
                        <div id="weightProgressBar" class="h-2 rounded-full bg-brand-500 transition-all duration-300" style="width: 0%"></div>
                    </div>
                </div>

                <div id="categoriesContainer" class="space-y-6">
                    <!-- Categories loaded via JavaScript -->
                </div>
            </div>
        </form>
    </main>
</div>

<!-- Templates for dynamic content -->
<template id="categoryTemplate">
    <div class="category-item p-5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30">
        <div class="flex items-start gap-4 mb-4">
            <div class="cursor-move p-2 text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16"></path>
                </svg>
            </div>
            <div class="flex-1 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <input type="text" class="category-name w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white" placeholder="Category Name">
                </div>
                <div>
                    <input type="number" class="category-weight w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white" placeholder="Weight %" min="0" max="100">
                </div>
            </div>
            <button type="button" class="remove-category p-2 text-gray-400 hover:text-error-600 rounded-lg hover:bg-error-50">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
            </button>
        </div>
        <div class="ml-9 space-y-3">
            <div class="metrics-container space-y-3"></div>
            <button type="button" class="add-metric inline-flex items-center gap-2 px-3 py-2 text-sm text-brand-600 hover:text-brand-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Add Metric
            </button>
        </div>
    </div>
</template>

<template id="metricTemplate">
    <div class="metric-item p-4 rounded-lg border border-gray-100 bg-white dark:border-gray-600 dark:bg-gray-700">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            <div class="md:col-span-4">
                <input type="text" class="metric-name w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm focus:ring-2 focus:ring-brand-500 dark:bg-gray-600 dark:border-gray-500 dark:text-white" placeholder="Metric Name">
            </div>
            <div class="md:col-span-3">
                <select class="metric-type w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm focus:ring-2 focus:ring-brand-500 dark:bg-gray-600 dark:border-gray-500 dark:text-white">
                    <option value="rating">Rating (1-5)</option>
                    <option value="percentage">Percentage</option>
                    <option value="numeric">Numeric</option>
                    <option value="yes_no">Yes/No</option>
                    <option value="text">Text</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <input type="number" class="metric-target w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm focus:ring-2 focus:ring-brand-500 dark:bg-gray-600 dark:border-gray-500 dark:text-white" placeholder="Target" step="0.01">
            </div>
            <div class="md:col-span-2">
                <input type="number" class="metric-weight w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm focus:ring-2 focus:ring-brand-500 dark:bg-gray-600 dark:border-gray-500 dark:text-white" placeholder="Weight %" min="0" max="100">
            </div>
            <div class="md:col-span-1 flex items-end">
                <button type="button" class="remove-metric p-2 text-gray-400 hover:text-error-600 rounded-lg hover:bg-error-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const categoriesContainer = document.getElementById('categoriesContainer');
    const categoryTemplate = document.getElementById('categoryTemplate');
    const metricTemplate = document.getElementById('metricTemplate');
    const addCategoryBtn = document.getElementById('addCategoryBtn');
    
    // Load existing categories
    const existingCategories = <?php echo json_encode($categories); ?>;
    
    existingCategories.forEach(cat => {
        addCategory(cat.name, cat.weight, cat.metrics);
    });
    
    // Add category button
    addCategoryBtn.addEventListener('click', function() {
        addCategory();
    });
    
    function addCategory(name = '', weight = '', metrics = []) {
        const clone = categoryTemplate.content.cloneNode(true);
        const categoryItem = clone.querySelector('.category-item');
        
        categoryItem.querySelector('.category-name').value = name;
        categoryItem.querySelector('.category-weight').value = weight;
        
        categoryItem.querySelector('.remove-category').addEventListener('click', function() {
            categoryItem.remove();
            updateTotalWeight();
        });
        
        categoryItem.querySelector('.add-metric').addEventListener('click', function() {
            addMetric(categoryItem);
        });
        
        categoryItem.querySelector('.category-weight').addEventListener('input', updateTotalWeight);
        
        categoriesContainer.appendChild(clone);
        
        // Add existing metrics or one empty metric
        if (metrics.length > 0) {
            metrics.forEach(met => {
                addMetric(categoryItem, met.name, met.measurement_type, met.target_value, met.weight);
            });
        } else {
            addMetric(categoryItem);
        }
        
        updateTotalWeight();
    }
    
    function addMetric(categoryItem, name = '', type = 'rating', target = '', weight = '') {
        const metricsContainer = categoryItem.querySelector('.metrics-container');
        const clone = metricTemplate.content.cloneNode(true);
        const metricItem = clone.querySelector('.metric-item');
        
        metricItem.querySelector('.metric-name').value = name;
        metricItem.querySelector('.metric-type').value = type;
        metricItem.querySelector('.metric-target').value = target;
        metricItem.querySelector('.metric-weight').value = weight;
        
        metricItem.querySelector('.remove-metric').addEventListener('click', function() {
            metricItem.remove();
        });
        
        metricsContainer.appendChild(clone);
    }
    
    function updateTotalWeight() {
        let total = 0;
        document.querySelectorAll('.category-weight').forEach(input => {
            total += parseFloat(input.value) || 0;
        });
        
        document.getElementById('totalWeight').textContent = total + '%';
        document.getElementById('weightProgressBar').style.width = Math.min(total, 100) + '%';
        
        const progressBar = document.getElementById('weightProgressBar');
        progressBar.classList.remove('bg-brand-500', 'bg-success-500', 'bg-error-500');
        
        if (total === 100) {
            progressBar.classList.add('bg-success-500');
        } else if (total > 100) {
            progressBar.classList.add('bg-error-500');
        } else {
            progressBar.classList.add('bg-brand-500');
        }
    }
    
    // Save button
    document.getElementById('saveBtn').addEventListener('click', function() {
        const form = document.getElementById('templateForm');
        const formData = new FormData(form);
        
        const categories = [];
        document.querySelectorAll('.category-item').forEach(catItem => {
            const category = {
                name: catItem.querySelector('.category-name').value,
                weight: catItem.querySelector('.category-weight').value,
                metrics: []
            };
            
            catItem.querySelectorAll('.metric-item').forEach(metItem => {
                category.metrics.push({
                    name: metItem.querySelector('.metric-name').value,
                    type: metItem.querySelector('.metric-type').value,
                    target: metItem.querySelector('.metric-target').value,
                    weight: metItem.querySelector('.metric-weight').value
                });
            });
            
            categories.push(category);
        });
        
        formData.append('categories', JSON.stringify(categories));
        
        // Submit form
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'categories';
        hiddenInput.value = JSON.stringify(categories);
        form.appendChild(hiddenInput);
        form.submit();
    });
    
    updateTotalWeight();
});
</script>

<?php require_once '../includes/footer.php'; ?>