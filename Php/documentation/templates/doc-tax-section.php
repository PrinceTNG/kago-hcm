<?php
// documentation/templates/doc-tax-section.php
$tax_type = $tax_type ?? 'PAYE';
$tax_year = $tax_year ?? date('Y');
$tax_rates = $tax_rates ?? [];
$submission_dates = $submission_dates ?? [];
$employer_responsibilities = $employer_responsibilities ?? [];
?>

<div style="margin: 40px 0;">
    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px;">
        <div style="width: 50px; height: 50px; background: var(--success); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
            <i class="bi bi-calculator" style="color: white; font-size: 24px;"></i>
        </div>
        <div>
            <h2 style="margin: 0; color: var(--gray-900);"><?php echo $tax_type; ?> Guide <?php echo $tax_year; ?></h2>
            <p style="margin: 5px 0 0 0; color: var(--gray-500);">South African Revenue Service (SARS) Compliance</p>
        </div>
    </div>

    <?php if (!empty($tax_rates)): ?>
    <h3><?php echo $tax_type; ?> Rates <?php echo $tax_year; ?></h3>
    <table class="doc-table">
        <thead>
            <tr>
                <th>Taxable Income (Annual)</th>
                <th>Rate</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tax_rates as $rate): ?>
            <tr>
                <td><?php echo $rate['bracket']; ?></td>
                <td><strong><?php echo $rate['rate']; ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (!empty($submission_dates)): ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 30px 0;">
        <?php foreach ($submission_dates as $submission): ?>
        <div style="background: white; border: 1px solid var(--gray-200); border-radius: 12px; padding: 20px;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                <i class="bi bi-calendar-check" style="color: var(--primary); font-size: 20px;"></i>
                <h4 style="margin: 0; font-size: 16px;"><?php echo $submission['period']; ?></h4>
            </div>
            <div style="font-size: 14px; color: var(--gray-500);">Submission Deadline</div>
            <div style="font-size: 24px; font-weight: 700; color: var(--gray-800); margin: 5px 0;">
                <?php echo $submission['deadline']; ?>
            </div>
            <div style="font-size: 13px; color: var(--gray-500); margin-top: 10px;">
                <i class="bi bi-info-circle"></i> <?php echo $submission['notes']; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($employer_responsibilities)): ?>
    <div class="success-box">
        <h3 style="margin-top: 0; color: var(--success);">Employer Responsibilities</h3>
        <ul class="checklist">
            <?php foreach ($employer_responsibilities as $responsibility): ?>
            <li><?php echo $responsibility; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>
