<?php
// reports/templates/02-compliance-table.php
$compliance_data = $compliance_data ?? [
    [
        'regulation' => 'Basic Conditions of Employment Act',
        'status' => 'compliant',
        'score' => 95,
        'risk' => 'low',
        'last_audit' => '2024-01-15',
        'trend' => 'up'
    ],
    [
        'regulation' => 'Labour Relations Act',
        'status' => 'compliant',
        'score' => 94,
        'risk' => 'low',
        'last_audit' => '2024-01-20',
        'trend' => 'stable'
    ],
    [
        'regulation' => 'Employment Equity Act',
        'status' => 'review',
        'score' => 88,
        'risk' => 'medium',
        'last_audit' => '2024-01-10',
        'trend' => 'down'
    ]
];
?>

<!-- Compliance Analysis Table -->
<div class="page-break">
    <h2 class="section-title">
        <i class="bi bi-clipboard-data"></i>
        Detailed Compliance Analysis
    </h2>
    
    <div class="data-table-wrapper">
        <table class="data-table table-striped">
            <thead>
                <tr>
                    <th>Regulation / Requirement</th>
                    <th>Compliance Score</th>
                    <th>Status</th>
                    <th>Risk Level</th>
                    <th>Last Audit</th>
                    <th>Trend</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($compliance_data as $item): ?>
                <tr>
                    <td style="font-weight: 600; color: var(--primary-dark);">
                        <?php echo $item['regulation']; ?>
                    </td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="font-weight: 700; font-size: 18px; color: 
                                <?php echo $item['score'] >= 90 ? 'var(--success)' : 
                                    ($item['score'] >= 80 ? 'var(--warning)' : 'var(--danger)'); ?>">
                                <?php echo $item['score']; ?>%
                            </div>
                            <div class="table-progress">
                                <div class="table-progress-fill" 
                                     style="width: <?php echo $item['score']; ?>%;
                                            background: <?php echo $item['score'] >= 90 ? 'var(--success)' : 
                                                ($item['score'] >= 80 ? 'var(--warning)' : 'var(--danger)'); ?>">
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="status-cell status-<?php echo $item['status']; ?>">
                            <i class="bi <?php 
                                echo $item['status'] === 'compliant' ? 'bi-check-circle' : 
                                    ($item['status'] === 'review' ? 'bi-exclamation-circle' : 'bi-x-circle'); 
                            ?>"></i>
                            <?php echo ucfirst($item['status']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="risk-badge risk-<?php echo $item['risk']; ?>">
                            <i class="bi bi-shield"></i>
                            <?php echo ucfirst($item['risk']); ?>
                        </span>
                    </td>
                    <td style="color: #64748b;">
                        <?php echo date('M j, Y', strtotime($item['last_audit'])); ?>
                    </td>
                    <td>
                        <?php if ($item['trend'] === 'up'): ?>
                        <span class="trend-up">
                            <i class="bi bi-arrow-up-right"></i>
                            Improving
                        </span>
                        <?php elseif ($item['trend'] === 'down'): ?>
                        <span class="trend-down">
                            <i class="bi bi-arrow-down-right"></i>
                            Declining
                        </span>
                        <?php else: ?>
                        <span class="trend-neutral">
                            <i class="bi bi-dash"></i>
                            Stable
                        </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Table Legend -->
    <div style="margin-top: 20px; padding: 15px; background: #f8fafc; border-radius: 8px; font-size: 12px; color: #64748b;">
        <div style="display: flex; gap: 20px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 12px; height: 12px; border-radius: 50%; background: var(--success);"></div>
                <span>90%+ = Excellent</span>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 12px; height: 12px; border-radius: 50%; background: var(--warning);"></div>
                <span>80-89% = Good</span>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 12px; height: 12px; border-radius: 50%; background: var(--danger);"></div>
                <span>Below 80% = Needs Attention</span>
            </div>
        </div>
    </div>
</div>