<?php
// reports/templates/01-executive-summary.php
$executive_summary = $executive_summary ?? [
    'overview' => "This report provides a comprehensive analysis of compliance status for the reporting period. The organization demonstrates strong regulatory adherence with proactive monitoring systems.",
    'key_highlights' => [
        ['icon' => 'bi-check-circle', 'text' => '92% overall compliance score', 'type' => 'success'],
        ['icon' => 'bi-shield-check', 'text' => 'Low risk exposure identified', 'type' => 'success'],
        ['icon' => 'bi-exclamation-triangle', 'text' => '3 areas requiring attention', 'type' => 'warning'],
        ['icon' => 'bi-graph-up', 'text' => 'Positive quarter-over-quarter trend', 'type' => 'success']
    ],
    'strategic_context' => "Maintaining regulatory compliance is critical for organizational sustainability and reputation management."
];
?>

<!-- Executive Summary Section -->
<div class="avoid-break">
    <h2 class="section-title">
        <i class="bi bi-graph-up"></i>
        Executive Summary
    </h2>
    
    <div style="background: linear-gradient(135deg, rgba(26, 86, 219, 0.05), rgba(124, 58, 237, 0.05)); 
                border-radius: 12px; padding: 30px; margin: 20px 0; border-left: 4px solid var(--primary-blue);">
        <p style="font-size: 16px; line-height: 1.8; color: var(--primary-dark); margin-bottom: 25px;">
            <?php echo $executive_summary['overview']; ?>
        </p>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 25px 0;">
            <?php foreach ($executive_summary['key_highlights'] as $highlight): ?>
            <div style="display: flex; align-items: flex-start; gap: 15px; padding: 15px; background: white; border-radius: 8px; 
                        border: 1px solid <?php echo $highlight['type'] === 'success' ? 'rgba(16, 185, 129, 0.2)' : 'rgba(245, 158, 11, 0.2)'; ?>;">
                <div style="width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
                            background: <?php echo $highlight['type'] === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(245, 158, 11, 0.1)'; ?>;
                            color: <?php echo $highlight['type'] === 'success' ? 'var(--success)' : 'var(--warning)'; ?>;">
                    <i class="<?php echo $highlight['icon']; ?>"></i>
                </div>
                <div style="flex: 1;">
                    <div style="font-size: 14px; color: #64748b;">Key Highlight</div>
                    <div style="font-weight: 600; color: var(--primary-dark); margin-top: 3px;">
                        <?php echo $highlight['text']; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (!empty($executive_summary['strategic_context'])): ?>
        <div style="margin-top: 25px; padding: 20px; background: rgba(255, 255, 255, 0.9); border-radius: 8px; 
                    border: 1px solid rgba(26, 86, 219, 0.2);">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                <div style="width: 30px; height: 30px; border-radius: 50%; background: var(--gradient-primary); 
                            display: flex; align-items: center; justify-content: center; color: white;">
                    <i class="bi bi-lightbulb"></i>
                </div>
                <div style="font-weight: 700; color: var(--primary-dark);">Strategic Context</div>
            </div>
            <p style="margin: 0; color: var(--primary-dark);">
                <?php echo $executive_summary['strategic_context']; ?>
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Metrics -->
<div class="metrics-grid">
    <div class="metric-card">
        <div class="meta-label">Regulations Monitored</div>
        <div class="metric-value">42</div>
        <div class="metric-label">Active Requirements</div>
    </div>
    
    <div class="metric-card">
        <div class="meta-label">Compliance Rate</div>
        <div class="metric-value">89%</div>
        <div class="metric-label">Meeting Standards</div>
    </div>
    
    <div class="metric-card">
        <div class="meta-label">Audits Completed</div>
        <div class="metric-value">24</div>
        <div class="metric-label">This Quarter</div>
    </div>
    
    <div class="metric-card">
        <div class="meta-label">Risk Reduction</div>
        <div class="metric-value">35%</div>
        <div class="metric-label">Year over Year</div>
    </div>
</div>