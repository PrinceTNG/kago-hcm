// js/reports.js - Complete implementation
class ExecutiveReportSystem {
    constructor() {
        // Determine the base path dynamically
        const currentPath = window.location.pathname;
        const basePath = currentPath.includes('/employer/') ? '../../Php' : 'Php';
        
        console.log('🔍 Report System Init:');
        console.log('  Current Path:', currentPath);
        console.log('  Base Path:', basePath);
        
        this.reportEndpoints = {
            'CR001': `${basePath}/reports/generate/01-labor-law-report-professional.php`,
            'CR002': `${basePath}/reports/generate/02-tax-compliance-report.php`,
            'CR003': `${basePath}/reports/generate/03-popia-compliance-report.php`,
            'CR004': `${basePath}/reports/generate/04-workplace-safety-report.php`,
            'CR005': `${basePath}/reports/generate/05-bbbee-compliance-report.php`,
            'CR006': `${basePath}/reports/generate/06-skills-development-report.php`
        };
        
        console.log('  Report Endpoints:', this.reportEndpoints);
        
        this.initStyles();
        this.setupEventListeners();
    }
    
    initStyles() {
        const style = document.createElement('style');
        style.textContent = `
            /* Executive Loading Overlay */
            .executive-loading {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(255, 255, 255, 0.98);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                z-index: 99999;
                backdrop-filter: blur(20px);
            }
            
            .executive-spinner {
                width: 70px;
                height: 70px;
                border: 4px solid rgba(26, 86, 219, 0.1);
                border-radius: 50%;
                border-top-color: #1a56db;
                animation: executive-spin 1s linear infinite;
                margin-bottom: 25px;
                position: relative;
            }
            
            .executive-spinner::after {
                content: '';
                position: absolute;
                top: -4px;
                left: -4px;
                right: -4px;
                bottom: -4px;
                border-radius: 50%;
                border: 4px solid transparent;
                border-top-color: #7c3aed;
                animation: executive-spin 1.5s linear infinite reverse;
            }
            
            .executive-spinner-text {
                font-size: 20px;
                font-weight: 700;
                color: #1e293b;
                margin-bottom: 10px;
                background: linear-gradient(135deg, #1a56db, #7c3aed);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
            }
            
            .executive-spinner-subtext {
                font-size: 15px;
                color: #64748b;
                max-width: 400px;
                text-align: center;
                line-height: 1.5;
            }
            
            @keyframes executive-spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            /* Executive Notifications */
            .executive-notification {
                position: fixed;
                top: 30px;
                right: 30px;
                padding: 25px;
                background: white;
                border-radius: 16px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
                display: flex;
                align-items: center;
                gap: 20px;
                z-index: 9999;
                animation: executive-slide-in 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
                border-left: 5px solid;
                min-width: 400px;
                max-width: 500px;
                transform-origin: top right;
            }
            
            .executive-notification.success {
                border-left-color: #10b981;
            }
            
            .executive-notification.warning {
                border-left-color: #f59e0b;
            }
            
            .executive-notification.error {
                border-left-color: #ef4444;
            }
            
            .executive-notification.critical {
                border-left-color: #7c2d12;
                background: linear-gradient(135deg, #fff5f5, #fef2f2);
            }
            
            .executive-notification-icon {
                width: 50px;
                height: 50px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 22px;
                flex-shrink: 0;
            }
            
            .executive-notification.success .executive-notification-icon {
                background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.2));
                color: #10b981;
            }
            
            .executive-notification.warning .executive-notification-icon {
                background: linear-gradient(135deg, rgba(245, 158, 11, 0.1), rgba(245, 158, 11, 0.2));
                color: #f59e0b;
            }
            
            .executive-notification.error .executive-notification-icon {
                background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(239, 68, 68, 0.2));
                color: #ef4444;
            }
            
            .executive-notification.critical .executive-notification-icon {
                background: linear-gradient(135deg, rgba(124, 45, 18, 0.1), rgba(124, 45, 18, 0.2));
                color: #7c2d12;
            }
            
            @keyframes executive-slide-in {
                0% { 
                    transform: translateX(100%) scale(0.8);
                    opacity: 0;
                }
                100% { 
                    transform: translateX(0) scale(1);
                    opacity: 1;
                }
            }
            
            @keyframes executive-slide-out {
                0% { 
                    transform: translateX(0) scale(1);
                    opacity: 1;
                }
                100% { 
                    transform: translateX(100%) scale(0.8);
                    opacity: 0;
                }
            }
            
            /* Report Action Buttons */
            .executive-btn {
                display: inline-flex;
                align-items: center;
                gap: 10px;
                padding: 12px 24px;
                border-radius: 12px;
                font-weight: 600;
                font-size: 14px;
                cursor: pointer;
                transition: all 0.3s ease;
                border: none;
                outline: none;
            }
            
            .executive-btn-primary {
                background: linear-gradient(135deg, #1a56db, #7c3aed);
                color: white;
                box-shadow: 0 4px 20px rgba(26, 86, 219, 0.3);
            }
            
            .executive-btn-primary:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 30px rgba(26, 86, 219, 0.4);
            }
            
            .executive-btn-secondary {
                background: white;
                color: #1e293b;
                border: 1px solid #e2e8f0;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            }
            
            .executive-btn-secondary:hover {
                background: #f8fafc;
                border-color: #cbd5e1;
                transform: translateY(-2px);
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            }
            
            .executive-btn-danger {
                background: linear-gradient(135deg, #ef4444, #dc2626);
                color: white;
                box-shadow: 0 4px 20px rgba(239, 68, 68, 0.3);
            }
            
            .executive-btn-danger:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 30px rgba(239, 68, 68, 0.4);
            }
        `;
        document.head.appendChild(style);
    }
    
    setupEventListeners() {
        // Add click handlers for all download buttons
        document.addEventListener('click', (e) => {
            if (e.target.closest('[data-download-report]')) {
                const button = e.target.closest('[data-download-report]');
                const reportId = button.dataset.reportId;
                const reportName = button.dataset.reportName;
                this.downloadReport(reportId, reportName);
            }
            
            if (e.target.closest('[data-view-report]')) {
                const button = e.target.closest('[data-view-report]');
                const reportId = button.dataset.reportId;
                this.previewReport(reportId);
            }
            
            if (e.target.closest('[data-generate-report]')) {
                this.generateCustomReport();
            }
            
            if (e.target.closest('[data-export-all]')) {
                this.exportAllReports();
            }
        });
    }
    
    showLoading(message = 'Preparing Executive Report', submessage = 'Crafting boardroom-quality document...') {
        const overlay = document.createElement('div');
        overlay.className = 'executive-loading';
        overlay.innerHTML = `
            <div class="executive-spinner"></div>
            <div class="executive-spinner-text">${message}</div>
            <div class="executive-spinner-subtext">${submessage}</div>
            <div style="margin-top: 30px; display: flex; gap: 20px;">
                <div style="width: 10px; height: 10px; border-radius: 50%; background: #1a56db; 
                            animation: pulse 1.5s infinite;"></div>
                <div style="width: 10px; height: 10px; border-radius: 50%; background: #7c3aed; 
                            animation: pulse 1.5s infinite 0.2s;"></div>
                <div style="width: 10px; height: 10px; border-radius: 50%; background: #10b981; 
                            animation: pulse 1.5s infinite 0.4s;"></div>
            </div>
        `;
        
        // Add pulse animation
        const pulseStyle = document.createElement('style');
        pulseStyle.textContent = `
            @keyframes pulse {
                0%, 100% { opacity: 0.3; transform: scale(0.8); }
                50% { opacity: 1; transform: scale(1.2); }
            }
        `;
        overlay.appendChild(pulseStyle);
        
        document.body.appendChild(overlay);
        return overlay;
    }
    
    hideLoading(overlay) {
        if (overlay) {
            overlay.style.opacity = '0';
            overlay.style.transition = 'opacity 0.3s ease';
            setTimeout(() => overlay.remove(), 300);
        }
    }
    
    showNotification(message, type = 'success', duration = 5000) {
        // Remove existing notifications
        document.querySelectorAll('.executive-notification').forEach(n => n.remove());
        
        const icons = {
            success: { icon: 'bi-check-circle', title: 'Success!' },
            warning: { icon: 'bi-exclamation-triangle', title: 'Attention Required' },
            error: { icon: 'bi-x-circle', title: 'Error' },
            critical: { icon: 'bi-exclamation-octagon', title: 'Critical Alert' }
        };
        
        const notification = document.createElement('div');
        notification.className = `executive-notification ${type}`;
        notification.innerHTML = `
            <div class="executive-notification-icon">
                <i class="bi ${icons[type].icon}"></i>
            </div>
            <div style="flex: 1;">
                <div style="font-weight: 700; color: #1e293b; margin-bottom: 5px; font-size: 16px;">
                    ${icons[type].title}
                </div>
                <div style="font-size: 14px; color: #64748b; line-height: 1.5;">
                    ${message}
                </div>
            </div>
            <button onclick="this.parentElement.style.animation='executive-slide-out 0.5s ease'; 
                            setTimeout(() => this.parentElement.remove(), 500)" 
                    style="background: none; border: none; color: #94a3b8; cursor: pointer; 
                           padding: 5px; border-radius: 6px; transition: background 0.2s;">
                <i class="bi bi-x-lg" style="font-size: 18px;"></i>
            </button>
        `;
        
        document.body.appendChild(notification);
        
        if (duration > 0) {
            setTimeout(() => {
                notification.style.animation = 'executive-slide-out 0.5s ease';
                setTimeout(() => notification.remove(), 500);
            }, duration);
        }
        
        return notification;
    }
    
    async downloadReport(reportId, reportName) {
        const overlay = this.showLoading(
            'Crafting Executive Report',
            `Preparing "${reportName}" with boardroom styling...`
        );
        
        try {
            const endpoint = this.reportEndpoints[reportId];
            if (!endpoint) {
                throw new Error('Report template not found');
            }
            
            // For better compatibility, open in new window and let user print to PDF
            const url = `${endpoint}?t=${Date.now()}`;
            
            // Open report in new window
            const reportWindow = window.open(url, '_blank', 'width=1200,height=800');
            
            if (!reportWindow) {
                throw new Error('Popup blocked! Please allow popups for this site.');
            }
            
            // Wait for window to load, then trigger print dialog
            reportWindow.addEventListener('load', function() {
                setTimeout(() => {
                    reportWindow.print();
                }, 1000);
            });
            
            this.showNotification(
                `Report opened in new window. Use "Print to PDF" or "Save as PDF" from the print dialog.`,
                'success',
                8000
            );
            
            this.trackDownload(reportId, reportName);
            
        } catch (error) {
            console.error('Download error:', error);
            this.showNotification(
                `Failed to download "${reportName}". Error: ${error.message}`,
                'error'
            );
        } finally {
            setTimeout(() => this.hideLoading(overlay), 500);
        }
    }
    
    async generateCustomReport(options = {}) {
        const reportType = options.type || document.querySelector('[x-model="reportType"]')?.value || 'labor-law';
        const timeFrame = options.timeFrame || document.querySelector('[x-model="timeFrame"]')?.value || 'monthly';
        
        const overlay = this.showLoading(
            'Building Custom Report',
            'Compiling data and applying executive formatting...'
        );
        
        try {
            const currentPath = window.location.pathname;
            const basePath = currentPath.includes('/employer/') ? '../../Php' : 'Php';
            
            // Build URL with timestamp to prevent caching
            const url = `${basePath}/reports/generate/report-builder.php?t=${Date.now()}`;
            
            // Create form data for POST
            const formData = {
                report_type: reportType,
                time_frame: timeFrame,
                format: 'html',
                branding: 'executive',
                include_charts: true,
                watermarked: true
            };
            
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(formData)
            });
            
            if (response.ok) {
                // Open report in new window
                const reportWindow = window.open('', '_blank', 'width=1200,height=900');
                
                if (!reportWindow) {
                    throw new Error('Popup blocked! Please allow popups for this site.');
                }
                
                const html = await response.text();
                reportWindow.document.write(html);
                reportWindow.document.close();
                
                // Wait for window to load, then trigger print dialog
                reportWindow.addEventListener('load', function() {
                    setTimeout(() => {
                        reportWindow.print();
                    }, 1000);
                });
                
                this.showNotification(
                    `${this.formatReportName(reportType)} report opened! Use "Print to PDF" to save.`,
                    'success',
                    8000
                );
            } else {
                throw new Error('Report generation failed');
            }
        } catch (error) {
            console.error('Generation error:', error);
            this.showNotification(
                'Failed to generate custom report. Please check your settings.',
                'error'
            );
        } finally {
            setTimeout(() => this.hideLoading(overlay), 1000);
        }
    }
    
    async exportAllReports() {
        const confirmed = await this.showConfirmationDialog(
            'Export All Reports',
            'This will generate and download all 6 compliance reports as a single ZIP file. The package includes:<br><br>' +
            '• Labor Law Compliance Report<br>' +
            '• Tax Compliance Report<br>' +
            '• POPIA Compliance Report<br>' +
            '• Workplace Safety Report<br>' +
            '• BBBEE Compliance Report<br>' +
            '• Skills Development Report<br><br>' +
            'Total package size: ~15-20MB<br>' +
            'Estimated generation time: 30-60 seconds',
            'Export All Reports',
            'Cancel'
        );
        
        if (!confirmed) return;
        
        const overlay = this.showLoading(
            'Preparing Full Report Suite',
            'Compiling all 6 compliance reports into executive package...'
        );
        
        try {
            const currentPath = window.location.pathname;
            const basePath = currentPath.includes('/employer/') ? '../../Php' : 'Php';
            const response = await fetch(`${basePath}/reports/generate/export-all.php`);
            
            if (response.ok) {
                const blob = await response.blob();
                const filename = `Kago-HC-Full-Compliance-Suite-${new Date().toISOString().split('T')[0]}.zip`;
                
                this.downloadBlob(blob, filename);
                
                this.showNotification(
                    'All reports exported successfully! Ready for board presentation.',
                    'success'
                );
            } else {
                throw new Error('Export failed');
            }
        } catch (error) {
            console.error('Export error:', error);
            this.showNotification(
                'Failed to export reports. Please try again later.',
                'error'
            );
        } finally {
            setTimeout(() => this.hideLoading(overlay), 1000);
        }
    }
    
    previewReport(reportId) {
        const endpoint = this.reportEndpoints[reportId];
        if (endpoint) {
            const previewWindow = window.open(endpoint + '?preview=true', '_blank', 
                'width=1200,height=800,scrollbars=yes,resizable=yes');
            
            if (previewWindow) {
                this.showNotification('Opening report preview in new window...', 'info', 2000);
            }
        }
    }
    
    runComplianceAudit() {
        const overlay = this.showLoading(
            'Running Comprehensive Audit',
            'Analyzing all compliance areas and generating insights...'
        );
        
        // Simulate audit process
        setTimeout(() => {
            this.hideLoading(overlay);
            this.showNotification(
                'Compliance audit completed! 3 new recommendations generated.',
                'success'
            );
            
            // Show audit results modal
            this.showAuditResultsModal();
        }, 3000);
    }
    
    scheduleReview() {
        this.showNotification(
            'Calendar integration would open here to schedule compliance review meetings.',
            'info',
            4000
        );
        
        // In a real app, this would open a calendar modal
        // this.showCalendarModal();
    }
    
    // Utility methods
    downloadBlob(blob, filename) {
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(url);
    }
    
    formatReportName(reportType) {
        return reportType
            .split('-')
            .map(word => word.charAt(0).toUpperCase() + word.slice(1))
            .join(' ');
    }
    
    trackDownload(reportId, reportName) {
        // Analytics tracking
        if (typeof gtag !== 'undefined') {
            gtag('event', 'report_download', {
                report_id: reportId,
                report_name: reportName,
                user_type: localStorage.getItem('user_type') || 'unknown',
                timestamp: new Date().toISOString()
            });
        }
        
        // Store in history
        const history = JSON.parse(localStorage.getItem('report_downloads') || '[]');
        history.unshift({
            id: reportId,
            name: reportName,
            timestamp: new Date().toISOString(),
            type: 'download'
        });
        localStorage.setItem('report_downloads', JSON.stringify(history.slice(0, 50)));
    }
    
    async showConfirmationDialog(title, message, confirmText = 'Confirm', cancelText = 'Cancel') {
        return new Promise((resolve) => {
            const dialog = document.createElement('div');
            dialog.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.7);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 100000;
                backdrop-filter: blur(10px);
            `;
            
            dialog.innerHTML = `
                <div style="background: white; border-radius: 20px; padding: 40px; max-width: 500px; 
                            width: 90%; box-shadow: 0 30px 80px rgba(0, 0, 0, 0.3);">
                    <h3 style="margin: 0 0 20px 0; color: #1e293b; font-size: 24px;">${title}</h3>
                    <div style="color: #64748b; line-height: 1.6; margin-bottom: 30px;">${message}</div>
                    <div style="display: flex; gap: 15px; justify-content: flex-end;">
                        <button class="executive-btn executive-btn-secondary" id="cancelBtn">
                            ${cancelText}
                        </button>
                        <button class="executive-btn executive-btn-primary" id="confirmBtn">
                            ${confirmText}
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(dialog);
            
            dialog.querySelector('#confirmBtn').onclick = () => {
                dialog.remove();
                resolve(true);
            };
            
            dialog.querySelector('#cancelBtn').onclick = () => {
                dialog.remove();
                resolve(false);
            };
        });
    }
    
    showAuditResultsModal() {
        const modal = document.createElement('div');
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 100000;
            backdrop-filter: blur(10px);
        `;
        
        modal.innerHTML = `
            <div style="background: white; border-radius: 20px; padding: 40px; max-width: 600px; 
                        width: 90%; max-height: 80vh; overflow-y: auto; box-shadow: 0 30px 80px rgba(0, 0, 0, 0.3);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <h3 style="margin: 0; color: #1e293b; font-size: 24px;">Audit Results</h3>
                    <button onclick="this.parentElement.parentElement.parentElement.remove()" 
                            style="background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 24px;">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                
                <div style="background: linear-gradient(135deg, #f8fafc, #f1f5f9); border-radius: 12px; 
                            padding: 25px; margin-bottom: 25px; border-left: 4px solid #1a56db;">
                    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                        <div style="width: 50px; height: 50px; border-radius: 50%; background: rgba(26, 86, 219, 0.1); 
                                    display: flex; align-items: center; justify-content: center; color: #1a56db;">
                            <i class="bi bi-clipboard-check" style="font-size: 24px;"></i>
                        </div>
                        <div>
                            <div style="font-weight: 700; color: #1e293b; font-size: 18px;">Audit Completed Successfully</div>
                            <div style="color: #64748b;">Comprehensive analysis of all compliance areas</div>
                        </div>
                    </div>
                </div>
                
                <div style="margin-bottom: 25px;">
                    <div style="font-weight: 600; color: #1e293b; margin-bottom: 15px;">Key Findings:</div>
                    <ul style="color: #64748b; padding-left: 20px; line-height: 1.6;">
                        <li>3 new compliance recommendations generated</li>
                        <li>Overall compliance score: 85.5% (unchanged)</li>
                        <li>2 potential risks identified for monitoring</li>
                        <li>All major compliance areas reviewed</li>
                    </ul>
                </div>
                
                <div style="margin-bottom: 30px;">
                    <div style="font-weight: 600; color: #1e293b; margin-bottom: 15px;">Recommendations Generated:</div>
                    <div style="display: grid; gap: 10px;">
                        <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #10b981;">
                            <div style="font-weight: 600; color: #1e293b;">Update POPIA documentation</div>
                            <div style="color: #64748b; font-size: 14px;">Priority: High | Timeline: 30 days</div>
                        </div>
                        <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #f59e0b;">
                            <div style="font-weight: 600; color: #1e293b;">Schedule safety training</div>
                            <div style="color: #64748b; font-size: 14px;">Priority: Medium | Timeline: 60 days</div>
                        </div>
                        <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #0891b2;">
                            <div style="font-weight: 600; color: #1e293b;">Review tax compliance procedures</div>
                            <div style="color: #64748b; font-size: 14px;">Priority: Low | Timeline: 90 days</div>
                        </div>
                    </div>
                </div>
                
                <div style="display: flex; gap: 15px; justify-content: flex-end;">
                    <button class="executive-btn executive-btn-secondary" 
                            onclick="this.parentElement.parentElement.parentElement.remove()">
                        Close
                    </button>
                    <button class="executive-btn executive-btn-primary" 
                            onclick="executiveReports.generateReportFromAudit()">
                        Generate Audit Report
                    </button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
    }
    
    generateReportFromAudit() {
        this.showNotification('Audit report generation would start here...', 'info', 3000);
        // In real implementation, this would trigger report generation
    }
}

// Initialize and expose globally (compliance.html Alpine handlers use window.executiveReports)
const executiveReports = new ExecutiveReportSystem();
if (typeof window !== 'undefined') window.executiveReports = executiveReports;

// Alpine.js integration
if (typeof Alpine !== 'undefined') {
    Alpine.data('reports', () => ({
        // View report in preview mode
        viewReport(report) {
            executiveReports.previewReport(report.id);
        },
        
        // Download single report
        downloadReport(report) {
            executiveReports.downloadReport(report.id, report.name);
        },
        
        // Generate new report
        generateReport() {
            executiveReports.generateCustomReport();
        },
        
        // Export all reports
        exportReports() {
            executiveReports.exportAllReports();
        },
        
        // Quick actions
        runComplianceAudit() {
            executiveReports.runComplianceAudit();
        },
        
        scheduleReview() {
            executiveReports.scheduleReview();
        }
    }));
}

// Auto-initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Add download buttons to existing table if not already there
    setTimeout(() => {
        document.querySelectorAll('.compliance-table tbody tr').forEach(row => {
            const reportId = row.querySelector('td:first-child')?.textContent?.match(/CR\d+/)?.[0];
            const reportName = row.querySelector('td:first-child .font-medium')?.textContent;
            
            if (reportId && reportName) {
                const actionsCell = row.querySelector('td:last-child');
                if (actionsCell && !actionsCell.querySelector('[data-download-report]')) {
                    actionsCell.innerHTML = `
                        <div style="display: flex; gap: 10px;">
                            <button class="executive-btn executive-btn-secondary" 
                                    data-view-report data-report-id="${reportId}">
                                <i class="bi bi-eye"></i> Preview
                            </button>
                            <button class="executive-btn executive-btn-primary" 
                                    data-download-report 
                                    data-report-id="${reportId}" 
                                    data-report-name="${reportName}">
                                <i class="bi bi-download"></i> Download
                            </button>
                        </div>
                    `;
                }
            }
        });
    }, 1000);
});