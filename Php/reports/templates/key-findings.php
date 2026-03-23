<?php
// reports/templates/06-key-findings.php
$findings = $findings ?? [
    'strengths' => [
        'Complete documentation and records',
        'Proactive monitoring systems',
        'Regular compliance training',
        'Strong management commitment'
    ],
    'concerns' => [
        'Submission deadlines approaching',
        'Some policies need updating',
        'Resource constraints identified',
        'Training gaps in certain departments'
    ]
];
?>

<div class="findings-grid">
    <!-- Strengths -->
    <div class="finding-card success">
        <div class="finding-icon">
            <i class="bi bi-trophy"></i>
        </div>
        <h3 style="margin: 0 0 15px 0; color: var(--primary-dark);">Key Strengths</h3>
        <ul style="list-style: none; padding: 0; margin: 0;">
            <?php foreach ($findings['strengths'] as $strength): ?>
            <li style="padding: 8px 0; border-bottom: 1px solid rgba(16, 185, 129, 0.1); 
                       display: flex; align-items: center; gap: 10px;">
                <i class="bi bi-check-circle" style="color: var(--success);"></i>
                <span><?php echo $strength; ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    
    <!-- Areas for Improvement -->
    <div class="finding-card warning">
        <div class="finding-icon">
            <i class="bi bi-exclamation-triangle"></i>
        </div>
        <h3 style="margin: 0 0 15px 0; color: var(--primary-dark);">Areas for Improvement</h3>
        <ul style="list-style: none; padding: 0; margin: 0;">
            <?php foreach ($findings['concerns'] as $concern): ?>
            <li style="padding: 8px 0; border-bottom: 1px solid rgba(245, 158, 11, 0.1); 
                       display: flex; align-items: center; gap: 10px;">
                <i class="bi bi-exclamation-circle" style="color: var(--warning);"></i>
                <span><?php echo $concern; ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>