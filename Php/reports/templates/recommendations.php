<?php
// reports/templates/07-recommendations.php
$recommendations = $recommendations ?? [
    'Submit annual compliance report by deadline',
    'Update policy documentation',
    'Schedule additional training sessions',
    'Implement monitoring improvements'
];
?>

<div style="margin: 50px 0;">
    <h2 class="section-title">
        <i class="bi bi-lightbulb"></i>
        Strategic Recommendations
    </h2>
    
    <div class="recommendations-list">
        <?php foreach ($recommendations as $index => $recommendation): ?>
        <div class="recommendation-item">
            <div style="font-weight: 600; color: var(--primary-dark); margin-bottom: 5px;">
                <?php echo $recommendation; ?>
            </div>
            <div style="font-size: 14px; color: #64748b;">
                Priority: <?php echo $index < 2 ? 'High' : 'Medium'; ?> | 
                Timeline: <?php echo $index < 2 ? '30 days' : '90 days'; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>