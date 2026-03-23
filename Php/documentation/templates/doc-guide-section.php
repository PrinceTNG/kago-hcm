<?php
// documentation/templates/doc-guide-section.php
$module_name = $module_name ?? 'Employee Management';
$steps = $steps ?? [];
$tips = $tips ?? [];
$faqs = $faqs ?? [];
?>

<div style="margin: 40px 0;">
    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px;">
        <div style="width: 50px; height: 50px; background: #7c3aed; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
            <i class="bi bi-laptop" style="color: white; font-size: 24px;"></i>
        </div>
        <div>
            <h2 style="margin: 0; color: var(--gray-900);"><?php echo $module_name; ?> Module Guide</h2>
            <p style="margin: 5px 0 0 0; color: var(--gray-500);">Kago HC CRM User Documentation</p>
        </div>
    </div>

    <?php if (!empty($steps)): ?>
    <div style="margin: 30px 0;">
        <h3>Step-by-Step Instructions</h3>
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <?php foreach ($steps as $index => $step): ?>
            <div style="display: flex; gap: 20px; background: white; padding: 20px; border-radius: 12px; border: 1px solid var(--gray-200);">
                <div style="width: 40px; height: 40px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700;">
                    <?php echo $index + 1; ?>
                </div>
                <div style="flex: 1;">
                    <h4 style="margin: 0 0 5px 0;"><?php echo $step['title']; ?></h4>
                    <p style="margin: 0; color: var(--gray-600);"><?php echo $step['description']; ?></p>
                    <?php if (isset($step['note'])): ?>
                    <p style="margin: 10px 0 0 0; font-size: 13px; color: var(--gray-500);">
                        <i class="bi bi-info-circle"></i> <?php echo $step['note']; ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($tips)): ?>
    <div style="margin: 30px 0; padding: 25px; background: rgba(124, 58, 237, 0.05); border-radius: 12px;">
        <h3 style="color: #7c3aed; margin-top: 0;">Pro Tips</h3>
        <ul style="list-style-type: none; padding-left: 0;">
            <?php foreach ($tips as $tip): ?>
            <li style="padding: 10px 0 10px 30px; position: relative;">
                <i class="bi bi-lightbulb" style="position: absolute; left: 0; color: #7c3aed;"></i>
                <?php echo $tip; ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($faqs)): ?>
    <h3>Frequently Asked Questions</h3>
    <div style="margin: 20px 0;">
        <?php foreach ($faqs as $faq): ?>
        <div style="margin-bottom: 15px; padding: 15px; background: var(--gray-50); border-radius: 8px;">
            <p style="font-weight: 700; margin-bottom: 5px; color: var(--gray-800);">
                <i class="bi bi-question-circle" style="color: var(--primary);"></i>
                <?php echo $faq['question']; ?>
            </p>
            <p style="margin: 0; color: var(--gray-600); padding-left: 25px;">
                <?php echo $faq['answer']; ?>
            </p>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
