<?php
// reports/templates/04-chart-section.php
$chart_title = $chart_title ?? 'Compliance Trend Analysis';
$chart_data = $chart_data ?? [
    ['month' => 'Oct', 'value' => 82],
    ['month' => 'Nov', 'value' => 85],
    ['month' => 'Dec', 'value' => 88],
    ['month' => 'Jan', 'value' => 92]
];
?>

<div class="chart-section">
    <h3 style="margin: 0 0 20px 0; color: var(--primary-dark); font-size: 20px;">
        <i class="bi bi-bar-chart" style="margin-right: 10px;"></i>
        <?php echo $chart_title; ?>
    </h3>
    
    <div class="chart-container">
        <div style="display: flex; align-items: flex-end; height: 200px; gap: 40px; padding: 20px; 
                    justify-content: center; border-bottom: 1px solid #e2e8f0;">
            <?php 
            $max_value = max(array_column($chart_data, 'value'));
            foreach ($chart_data as $item): 
                $height = ($item['value'] / $max_value) * 150;
                $color = $item['value'] >= 90 ? 'var(--success)' : 
                        ($item['value'] >= 80 ? 'var(--warning)' : 'var(--danger)');
            ?>
            <div style="display: flex; flex-direction: column; align-items: center;">
                <div style="width: 40px; background: <?php echo $color; ?>; border-radius: 4px 4px 0 0; 
                            height: <?php echo $height; ?>px; position: relative;">
                    <div style="position: absolute; top: -25px; left: 0; right: 0; text-align: center; 
                                font-weight: 600; color: <?php echo $color; ?>;">
                        <?php echo $item['value']; ?>%
                    </div>
                </div>
                <div style="margin-top: 10px; font-size: 14px; color: #64748b;"><?php echo $item['month']; ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>