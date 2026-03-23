<?php
// documentation/templates/doc-footer.php
$footer_notes = $footer_notes ?? [
    'This document is proprietary to Kago HC and contains confidential information.',
    'Unauthorized distribution or reproduction is strictly prohibited.',
    'For questions regarding this documentation, contact: support@kagohc.co.za',
    '© ' . date('Y') . ' Kago HC. All rights reserved.'
];
?>

        <div class="doc-footer">
            <div style="margin-bottom: 20px;">
                <?php foreach ($footer_notes as $note): ?>
                <div style="font-size: 10px; color: var(--gray-400); text-align: center; margin-bottom: 5px;">
                    <?php echo $note; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top: 20px; font-size: 9px; color: var(--gray-300);">
                Document ID: <?php echo $doc_id; ?> |
                Version: <?php echo $doc_version; ?> |
                Generated: <?php echo date('Y-m-d H:i:s'); ?>
            </div>
        </div>
    </div> <!-- Close doc-container -->

    <div class="confidential-stamp">CONFIDENTIAL</div>

    <!-- Print Button (hidden in print) -->
    <div class="no-print">
        <button onclick="window.print()" class="print-btn">
            <i class="bi bi-printer"></i>
            Print Documentation
        </button>
        <button onclick="window.print()" class="print-btn" style="background: var(--gray-700); margin-left: 10px;">
            <i class="bi bi-file-earmark-pdf"></i>
            Save as PDF
        </button>
    </div>
</body>
</html>
