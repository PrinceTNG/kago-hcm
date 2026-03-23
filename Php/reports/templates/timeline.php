<?php
// reports/templates/05-timeline.php
$timeline_events = $timeline_events ?? [
    ['date' => '2024-01-15', 'event' => 'Quarterly Compliance Audit', 'status' => 'completed'],
    ['date' => '2024-01-20', 'event' => 'Regulatory Updates Implemented', 'status' => 'completed'],
    ['date' => '2024-02-15', 'event' => 'Annual Report Submission', 'status' => 'pending'],
    ['date' => '2024-03-01', 'event' => 'Compliance Training', 'status' => 'scheduled']
];
?>

<div style="margin: 40px 0; padding: 30px; background: #f8fafc; border-radius: 16px;">
    <h3 style="margin: 0 0 20px 0; color: var(--primary-dark); font-size: 20px;">
        <i class="bi bi-calendar-week" style="margin-right: 10px;"></i>
        Compliance Timeline
    </h3>
    
    <div class="timeline">
        <?php foreach ($timeline_events as $event): 
            $status_color = $event['status'] === 'completed' ? 'var(--success)' : 
                           ($event['status'] === 'pending' ? 'var(--warning)' : 'var(--info)');
        ?>
        <div class="timeline-item">
            <div class="timeline-date">
                <?php echo date('F j, Y', strtotime($event['date'])); ?>
                <span style="margin-left: 10px; padding: 2px 8px; border-radius: 12px; font-size: 11px; 
                            font-weight: 600; background: <?php echo $status_color; ?>20; 
                            color: <?php echo $status_color; ?>;">
                    <?php echo ucfirst($event['status']); ?>
                </span>
            </div>
            <div class="timeline-content">
                <?php echo $event['event']; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>