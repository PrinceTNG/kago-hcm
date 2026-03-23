<?php
$pageTitle = 'Create KPI Template';
$currentPage = 'templates';

require_once '../config/database.php';
require_once '../includes/header.php';

$db = Database::getInstance();

// Get departments
$departments = $db->query("SELECT id, name FROM kpi_departments ORDER BY name");

// Get rating scales
$ratingScales = $db->query("SELECT * FROM rating_scales WHERE is_default = 1 OR id IN (SELECT setting_value FROM settings WHERE setting_key = 'rating_scale_id')");

require_once '../includes/sidebar_admin.php';
?>
        <form id="templateForm" class="max-w-5xl mx-auto space-y-6">
            <!-- Template Basic Info -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Template Information</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Template Name *</label>
                        <input type="text" name="name" required 
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                               placeholder="e.g., Developer Performance Template Q1 2025">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                        <textarea name="description" rows="3"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                  placeholder="Describe the purpose and scope of this template"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Role Type *</label>
                        <select name="role_type" required
                                class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="all">All Employees</option>
                            <option value="developer">Developers</option>
                            <option value="hr">HR</option>
                            <option value="it">IT</option>
                            <option value="finance">Finance</option>
                            <option value="marketing">Marketing</option>
                            <option value="manager">Managers</option>
                            <option value="employee">General Employees</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Department (Optional)</label>
                        <select name="department_id"
                                class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="">All Departments</option>
                            <?php while ($dept = $departments->fetch_assoc()): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo $dept['name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Review Period *</label>
                        <select name="review_period" required
                                class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="monthly">Monthly</option>
                            <option value="quarterly" selected>Quarterly</option>
                            <option value="semi-annual">Semi-Annual</option>
                            <option value="annual">Annual</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Categories & Metrics Builder -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Categories & Metrics</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Define the evaluation criteria for this template</p>
                    </div>
                    <button type="button" id="addCategoryBtn" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-50 text-brand-600 text-sm font-medium hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 dark:hover:bg-brand-500/20">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Add Category
                    </button>
                </div>

                <!-- Weight Progress -->
                <div class="mb-6 p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Total Weight</span>
                        <span id="totalWeight" class="text-sm font-bold text-brand-600">0%</span>
                    </div>
                    <div class="w-full h-2 bg-gray-200 rounded-full dark:bg-gray-600">
                        <div id="weightProgressBar" class="h-2 rounded-full bg-brand-500 transition-all duration-300" style="width: 0%"></div>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">All category weights must total 100%</p>
                </div>

                <!-- Categories Container -->
                <div id="categoriesContainer" class="space-y-6">
                    <!-- Categories will be added here dynamically -->
                </div>
            </div>

            <!-- Template Preview -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Template Preview</h2>
                <div id="templatePreview" class="p-6 border-2 border-dashed border-gray-200 rounded-xl dark:border-gray-700">
                    <p class="text-center text-gray-500 dark:text-gray-400">Add categories and metrics to see the preview</p>
                </div>
            </div>

            <!-- Form actions (buttons that were on the header) -->
            <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <a href="templates.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    Back to Templates
                </a>
                <div class="flex items-center gap-3">
                    <button type="button" id="saveDraftBtn" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition">
                        Save as Draft
                    </button>
                    <button type="button" id="publishBtn" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        Publish Template
                    </button>
                </div>
            </div>
        </form>
    </main>
</div>

<!-- Category Template (Hidden) -->
<template id="categoryTemplate">
    <div class="category-item p-5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/30" data-category-index="">
        <div class="flex items-start gap-4 mb-4">
            <div class="cursor-move p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16"></path>
                </svg>
            </div>
            <div class="flex-1 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Category Name</label>
                    <input type="text" name="category_name[]" required 
                           class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                           placeholder="e.g., Technical Excellence">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Weight (%)</label>
                    <input type="number" name="category_weight[]" min="0" max="100" required 
                           class="category-weight w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                           placeholder="25">
                </div>
            </div>
            <button type="button" class="remove-category p-2 text-gray-400 hover:text-error-600 rounded-lg hover:bg-error-50 dark:hover:bg-error-500/10">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
            </button>
        </div>

        <!-- Metrics Container -->
        <div class="ml-9 space-y-3">
            <div class="metrics-container space-y-3">
                <!-- Metrics will be added here -->
            </div>
            <button type="button" class="add-metric inline-flex items-center gap-2 px-3 py-2 text-sm text-brand-600 hover:text-brand-700 dark:text-brand-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Add Metric
            </button>
        </div>
    </div>
</template>

<!-- Metric Template (Hidden) -->
<template id="metricTemplate">
    <div class="metric-item p-4 rounded-lg border border-gray-100 bg-white dark:border-gray-600 dark:bg-gray-700">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            <div class="md:col-span-4">
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Metric Name</label>
                <input type="text" name="metric_name[]" required 
                       class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-600 dark:border-gray-500 dark:text-white"
                       placeholder="e.g., Code Quality Score">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Measurement Type</label>
                <select name="metric_type[]" 
                        class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-600 dark:border-gray-500 dark:text-white">
                    <option value="rating">Rating (1-5)</option>
                    <option value="percentage">Percentage</option>
                    <option value="numeric">Numeric</option>
                    <option value="yes_no">Yes/No</option>
                    <option value="text">Text</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Target</label>
                <input type="number" name="metric_target[]" step="0.01"
                       class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-600 dark:border-gray-500 dark:text-white"
                       placeholder="4.0">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Weight (%)</label>
                <input type="number" name="metric_weight[]" min="0" max="100"
                       class="metric-weight w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-600 dark:border-gray-500 dark:text-white"
                       placeholder="10">
            </div>
            <div class="md:col-span-1 flex items-end">
                <button type="button" class="remove-metric p-2 text-gray-400 hover:text-error-600 rounded-lg hover:bg-error-50 dark:hover:bg-error-500/10">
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
    let categoryIndex = 0;

    // Add Category
    addCategoryBtn.addEventListener('click', function() {
        const clone = categoryTemplate.content.cloneNode(true);
        const categoryItem = clone.querySelector('.category-item');
        categoryItem.dataset.categoryIndex = categoryIndex++;
        
        // Add event listeners
        categoryItem.querySelector('.remove-category').addEventListener('click', function() {
            categoryItem.remove();
            updateTotalWeight();
        });

        categoryItem.querySelector('.add-metric').addEventListener('click', function() {
            addMetric(categoryItem);
        });

        categoryItem.querySelector('.category-weight').addEventListener('input', updateTotalWeight);

        categoriesContainer.appendChild(clone);
        
        // Add first metric automatically
        addMetric(categoryItem);
    });

    // Add Metric
    function addMetric(categoryItem) {
        const metricsContainer = categoryItem.querySelector('.metrics-container');
        const clone = metricTemplate.content.cloneNode(true);
        const metricItem = clone.querySelector('.metric-item');

        metricItem.querySelector('.remove-metric').addEventListener('click', function() {
            metricItem.remove();
        });

        metricsContainer.appendChild(clone);
    }

    // Update Total Weight
    function updateTotalWeight() {
        let total = 0;
        document.querySelectorAll('.category-weight').forEach(input => {
            total += parseInt(input.value) || 0;
        });

        document.getElementById('totalWeight').textContent = total + '%';
        document.getElementById('weightProgressBar').style.width = Math.min(total, 100) + '%';
        
        // Update progress bar color
        const progressBar = document.getElementById('weightProgressBar');
        if (total === 100) {
            progressBar.classList.remove('bg-brand-500', 'bg-warning-500', 'bg-error-500');
            progressBar.classList.add('bg-success-500');
        } else if (total > 100) {
            progressBar.classList.remove('bg-brand-500', 'bg-success-500', 'bg-warning-500');
            progressBar.classList.add('bg-error-500');
        } else {
            progressBar.classList.remove('bg-success-500', 'bg-error-500', 'bg-warning-500');
            progressBar.classList.add('bg-brand-500');
        }
    }

    // Save Template
    document.getElementById('saveDraftBtn').addEventListener('click', function() {
        saveTemplate(false);
    });

    document.getElementById('publishBtn').addEventListener('click', function() {
        saveTemplate(true);
    });

    function saveTemplate(publish) {
        const form = document.getElementById('templateForm');
        const formData = new FormData(form);
        formData.append('is_active', publish ? '1' : '0');

        // Collect categories and metrics
        const categories = [];
        document.querySelectorAll('.category-item').forEach((catItem, catIndex) => {
            const category = {
                name: catItem.querySelector('[name="category_name[]"]').value,
                weight: catItem.querySelector('[name="category_weight[]"]').value,
                metrics: []
            };

            catItem.querySelectorAll('.metric-item').forEach(metItem => {
                category.metrics.push({
                    name: metItem.querySelector('[name="metric_name[]"]').value,
                    type: metItem.querySelector('[name="metric_type[]"]').value,
                    target: metItem.querySelector('[name="metric_target[]"]').value,
                    weight: metItem.querySelector('[name="metric_weight[]"]').value
                });
            });

            categories.push(category);
        });

        formData.append('categories', JSON.stringify(categories));

        fetch('../api/save_template.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = 'templates.php?success=' + (publish ? 'published' : 'draft');
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while saving the template');
        });
    }

    // Add initial category
    addCategoryBtn.click();
});
</script>

<?php require_once '../includes/footer.php'; ?>