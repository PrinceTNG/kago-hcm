<?php
// reports/templates/03-metrics-grid.php
$metrics = $metrics ?? [
    ['label' => 'Compliance Rate', 'value' => '89%', 'trend' => '+2%'],
    ['label' => 'Audits Completed', 'value' => '24', 'trend' => '+5'],
    ['label' => 'Issues Resolved', 'value' => '95%', 'trend' => '+3%'],
    ['label' => 'Risk Reduction', 'value' => '35%', 'trend' => '+8%']
];
?>

<div class="metrics-grid">
    <?php foreach ($metrics as $metric): 
        $trend_color = strpos($metric['trend'], '+') !== false ? 'var(--success)' : 
                      (strpos($metric['trend'], '-') !== false ? 'var(--danger)' : 'var(--warning)');
    ?>
    <div class="metric-card">
        <div class="meta-label"><?php echo $metric['label']; ?></div>
        <div class="metric-value"><?php echo $metric['value']; ?></div>
        <div class="metric-label">
            Trend: <span style="color: <?php echo $trend_color; ?>"><?php echo $metric['trend']; ?></span>
        </div>
    </div>
    <?php endforeach; ?>
</div>