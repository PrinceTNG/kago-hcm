<?php
$pageTitle = 'Settings';
$currentPage = 'settings';

require_once '../config/database.php';

$db = Database::getInstance();

// Handle form submission BEFORE any output (so redirect works)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['settings'])) {
    foreach ($_POST['settings'] as $key => $value) {
        $escapedKey = $db->escape($key);
        $escapedValue = $db->escape($value);
        $db->query("UPDATE settings SET setting_value = '$escapedValue' WHERE setting_key = '$escapedKey'");
    }
    header('Location: settings.php?success=1');
    exit;
}

require_once '../includes/header.php';

$db = Database::getInstance();
$settings = [];
$settingsResult = $db->query("SELECT * FROM settings ORDER BY category, setting_key");
if ($settingsResult) {
    while ($row = $settingsResult->fetch_assoc()) {
        $settings[$row['setting_key']] = $row;
    }
}

require_once '../includes/sidebar_admin.php';
?>
        <?php if (isset($_GET['success'])): ?>
        <div class="mb-6 p-4 rounded-lg bg-success-50 border border-success-200 dark:bg-success-900/20 dark:border-success-800">
            <p class="text-sm text-success-700 dark:text-success-400">Settings saved successfully!</p>
        </div>
        <?php endif; ?>

        <form method="POST" class="max-w-4xl space-y-6">
            <!-- General Settings -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">General Settings</h2>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Company Name</label>
                        <input type="text" name="settings[company_name]" 
                               value="<?php echo $settings['company_name']['setting_value'] ?? 'Kago HC'; ?>"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Default Review Period</label>
                        <select name="settings[review_period_default]" 
                                class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="monthly" <?php echo ($settings['review_period_default']['setting_value'] ?? '') === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                            <option value="quarterly" <?php echo ($settings['review_period_default']['setting_value'] ?? 'quarterly') === 'quarterly' ? 'selected' : ''; ?>>Quarterly</option>
                            <option value="semi-annual" <?php echo ($settings['review_period_default']['setting_value'] ?? '') === 'semi-annual' ? 'selected' : ''; ?>>Semi-Annual</option>
                            <option value="annual" <?php echo ($settings['review_period_default']['setting_value'] ?? '') === 'annual' ? 'selected' : ''; ?>>Annual</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Review Settings -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Review Settings</h2>
                
                <div class="space-y-4">
                    <div class="flex items-center justify-between p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">Self-Assessment Required</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Require employees to complete self-assessment before manager review</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[self_review_enabled]" value="false">
                            <input type="checkbox" name="settings[self_review_enabled]" value="true" 
                                   <?php echo ($settings['self_review_enabled']['setting_value'] ?? 'true') === 'true' ? 'checked' : ''; ?>
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-brand-100 dark:peer-focus:ring-brand-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-500"></div>
                        </label>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">Peer Reviews</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Enable peer-to-peer feedback in reviews</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[peer_review_enabled]" value="false">
                            <input type="checkbox" name="settings[peer_review_enabled]" value="true" 
                                   <?php echo ($settings['peer_review_enabled']['setting_value'] ?? 'true') === 'true' ? 'checked' : ''; ?>
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-brand-100 dark:peer-focus:ring-brand-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-500"></div>
                        </label>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">360° Reviews</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Enable comprehensive 360-degree feedback</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[360_review_enabled]" value="false">
                            <input type="checkbox" name="settings[360_review_enabled]" value="true" 
                                   <?php echo ($settings['360_review_enabled']['setting_value'] ?? 'true') === 'true' ? 'checked' : ''; ?>
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-brand-100 dark:peer-focus:ring-brand-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-500"></div>
                        </label>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">Calibration Sessions</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Enable calibration for fair rating distribution</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[calibration_enabled]" value="false">
                            <input type="checkbox" name="settings[calibration_enabled]" value="true" 
                                   <?php echo ($settings['calibration_enabled']['setting_value'] ?? 'true') === 'true' ? 'checked' : ''; ?>
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-brand-100 dark:peer-focus:ring-brand-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-500"></div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Goal Settings -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Goal Settings</h2>
                
                <div class="space-y-4">
                    <div class="flex items-center justify-between p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">Goal Approval Required</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Manager must approve employee goals</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[goal_approval_required]" value="false">
                            <input type="checkbox" name="settings[goal_approval_required]" value="true" 
                                   <?php echo ($settings['goal_approval_required']['setting_value'] ?? 'true') === 'true' ? 'checked' : ''; ?>
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-brand-100 dark:peer-focus:ring-brand-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-500"></div>
                        </label>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">OKR Framework</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Enable Objectives and Key Results tracking</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[okr_enabled]" value="false">
                            <input type="checkbox" name="settings[okr_enabled]" value="true" 
                                   <?php echo ($settings['okr_enabled']['setting_value'] ?? 'true') === 'true' ? 'checked' : ''; ?>
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-brand-100 dark:peer-focus:ring-brand-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-500"></div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Notification Settings -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Notification Settings</h2>
                
                <div class="space-y-4">
                    <div class="flex items-center justify-between p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">Email Notifications</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Send email notifications for important events</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[notification_email]" value="false">
                            <input type="checkbox" name="settings[notification_email]" value="true" 
                                   <?php echo ($settings['notification_email']['setting_value'] ?? 'true') === 'true' ? 'checked' : ''; ?>
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-brand-100 dark:peer-focus:ring-brand-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-500"></div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Save Button -->
            <div class="flex justify-end">
                <button type="submit" class="px-6 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                    Save Settings
                </button>
            </div>
        </form>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>