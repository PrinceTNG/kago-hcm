<?php
// documentation/templates/doc-checklist.php
$checklist_title = $checklist_title ?? 'Compliance Checklist';
$checklist_items = $checklist_items ?? [];
$regulation = $regulation ?? 'POPIA';
?>

<div style="background: white; border: 1px solid var(--gray-200); border-radius: 16px; padding: 30px; margin: 40px 0;">
    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px;">
        <div style="width: 50px; height: 50px; background: var(--warning); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
            <i class="bi bi-check2-square" style="color: white; font-size: 24px;"></i>
        </div>
        <div>
            <h3 style="margin: 0; color: var(--gray-900);"><?php echo $checklist_title; ?></h3>
            <p style="margin: 5px 0 0 0; color: var(--gray-500);"><?php echo $regulation; ?> Compliance Requirements</p>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
        <?php foreach ($checklist_items as $category => $items): ?>
        <div>
            <h4 style="color: var(--primary-dark); border-bottom: 2px solid var(--gray-200); padding-bottom: 10px; margin-bottom: 15px;">
                <?php echo $category; ?>
            </h4>
            <ul class="checklist">
                <?php foreach ($items as $item): ?>
                <li><?php echo $item; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endforeach; ?>
    </div>

    <div style="margin-top: 30px; padding: 15px; background: var(--gray-50); border-radius: 8px; font-size: 13px; color: var(--gray-500);">
        <i class="bi bi-info-circle"></i>
        Use this checklist to ensure full compliance with <?php echo $regulation; ?> requirements.
        Mark items as completed and retain for audit purposes.
    </div>
</div>
