<?php
// documentation/templates/doc-legal-section.php
$act_name = $act_name ?? 'Basic Conditions of Employment Act';
$act_year = $act_year ?? '1997';
$act_description = $act_description ?? '';
$key_requirements = $key_requirements ?? [];
$compliance_deadlines = $compliance_deadlines ?? [];
$penalties = $penalties ?? [];
?>

<div class="legal-box">
    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
        <div style="width: 50px; height: 50px; background: var(--primary); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
            <i class="bi bi-journal-text" style="color: white; font-size: 24px;"></i>
        </div>
        <div>
            <h2 style="margin: 0; color: var(--primary-dark);"><?php echo $act_name; ?> (<?php echo $act_year; ?>)</h2>
            <?php if ($act_description): ?>
            <p style="margin: 5px 0 0 0; color: var(--gray-500);"><?php echo $act_description; ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($key_requirements)): ?>
    <h3 style="margin-top: 25px; color: var(--primary-dark);">Key Requirements</h3>
    <ul style="list-style-type: none; padding-left: 0;">
        <?php foreach ($key_requirements as $req): ?>
        <li style="padding: 10px 0 10px 30px; position: relative; border-bottom: 1px solid var(--gray-200);">
            <i class="bi bi-check-circle" style="position: absolute; left: 0; color: var(--success);"></i>
            <?php echo $req; ?>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <?php if (!empty($compliance_deadlines)): ?>
    <h3 style="margin-top: 25px; color: var(--primary-dark);">Compliance Deadlines</h3>
    <table class="doc-table">
        <thead>
            <tr>
                <th>Requirement</th>
                <th>Deadline</th>
                <th>Frequency</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($compliance_deadlines as $deadline): ?>
            <tr>
                <td><?php echo $deadline['requirement']; ?></td>
                <td><?php echo $deadline['date']; ?></td>
                <td><?php echo $deadline['frequency']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (!empty($penalties)): ?>
    <div style="margin-top: 25px; padding: 15px; background: rgba(239, 68, 68, 0.05); border-radius: 8px;">
        <h4 style="color: var(--danger); margin-top: 0;">Penalties for Non-Compliance</h4>
        <ul style="margin-bottom: 0;">
            <?php foreach ($penalties as $penalty): ?>
            <li style="color: var(--gray-700);"><?php echo $penalty; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>
