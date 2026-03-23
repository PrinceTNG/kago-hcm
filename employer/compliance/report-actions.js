// js/report-actions.js - Additional utilities
class ReportActions {
    static init() {
        // Add report history tracking
        this.setupReportHistory();
        
        // Add keyboard shortcuts
        this.setupKeyboardShortcuts();
        
        // Add drag and drop for custom reports
        this.setupDragAndDrop();
    }
    
    static setupReportHistory() {
        const history = JSON.parse(localStorage.getItem('report_downloads') || '[]');
        
        // Show recent downloads badge
        if (history.length > 0) {
            const badge = document.createElement('div');
            badge.className = 'report-history-badge';
            badge.innerHTML = `
                <span>${history.length} recent downloads</span>
                <button onclick="ReportActions.showHistory()">View</button>
            `;
            badge.style.cssText = `
                position: fixed;
                bottom: 20px;
                left: 20px;
                background: white;
                border-radius: 12px;
                padding: 15px 20px;
                box-shadow: 0 10px 40px rgba(0,0,0,0.1);
                display: flex;
                align-items: center;
                gap: 15px;
                z-index: 1000;
                border: 1px solid #e2e8f0;
            `;
            document.body.appendChild(badge);
        }
    }
    
    static showHistory() {
        const history = JSON.parse(localStorage.getItem('report_downloads') || '[]');
        
        const modal = document.createElement('div');
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 100000;
            backdrop-filter: blur(10px);
        `;
        
        modal.innerHTML = `
            <div style="background: white; border-radius: 20px; padding: 40px; max-width: 800px; 
                        width: 90%; max-height: 80vh; overflow-y: auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <h3 style="margin: 0; color: #1e293b; font-size: 24px;">Report Download History</h3>
                    <button onclick="this.parentElement.parentElement.parentElement.remove()" 
                            style="background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 24px;">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                
                ${history.length > 0 ? `
                    <div style="max-height: 400px; overflow-y: auto;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                                    <th style="padding: 12px; text-align: left; color: #64748b;">Report</th>
                                    <th style="padding: 12px; text-align: left; color: #64748b;">Downloaded</th>
                                    <th style="padding: 12px; text-align: left; color: #64748b;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${history.map((item, index) => `
                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                        <td style="padding: 12px;">
                                            <div style="font-weight: 600; color: #1e293b;">${item.name}</div>
                                            <div style="font-size: 12px; color: #94a3b8;">ID: ${item.id}</div>
                                        </td>
                                        <td style="padding: 12px; color: #64748b;">
                                            ${new Date(item.timestamp).toLocaleDateString()} 
                                            ${new Date(item.timestamp).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}
                                        </td>
                                        <td style="padding: 12px;">
                                            <button onclick="executiveReports.downloadReport('${item.id}', '${item.name.replace(/'/g, "\\'")}')"
                                                    style="padding: 6px 12px; background: #f1f5f9; border: none; 
                                                           border-radius: 6px; color: #1e293b; cursor: pointer; font-size: 12px;">
                                                <i class="bi bi-download"></i> Download Again
                                            </button>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                    
                    <div style="margin-top: 30px; text-align: center;">
                        <button onclick="localStorage.removeItem('report_downloads'); location.reload();"
                                style="padding: 10px 20px; background: #fee2e2; border: none; border-radius: 8px; 
                                       color: #dc2626; cursor: pointer; font-weight: 600;">
                            <i class="bi bi-trash"></i> Clear History
                        </button>
                    </div>
                ` : `
                    <div style="text-align: center; padding: 40px; color: #64748b;">
                        <i class="bi bi-clock-history" style="font-size: 48px; margin-bottom: 20px; opacity: 0.5;"></i>
                        <div>No report downloads yet</div>
                    </div>
                `}
            </div>
        `;
        
        document.body.appendChild(modal);
    }
    
    static setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + S = Save/Export
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                executiveReports.exportAllReports();
            }
            
            // Ctrl/Cmd + G = Generate Report
            if ((e.ctrlKey || e.metaKey) && e.key === 'g') {
                e.preventDefault();
                executiveReports.generateCustomReport();
            }
            
            // Ctrl/Cmd + P = Print
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                // Find and trigger print on current preview
                const previewWindow = document.querySelector('iframe[src*="preview=true"]');
                if (previewWindow) {
                    previewWindow.contentWindow.print();
                }
            }
        });
    }
    
    static setupDragAndDrop() {
        const dropZone = document.createElement('div');
        dropZone.id = 'report-drop-zone';
        dropZone.innerHTML = `
            <div style="text-align: center; padding: 40px;">
                <i class="bi bi-cloud-upload" style="font-size: 48px; color: #94a3b8; margin-bottom: 20px;"></i>
                <div style="font-size: 18px; color: #1e293b; margin-bottom: 10px;">Drag & Drop Report Data</div>
                <div style="color: #64748b;">Upload CSV, Excel, or JSON files to generate custom reports</div>
            </div>
        `;
        dropZone.style.cssText = `
            position: fixed;
            bottom: 80px;
            right: 20px;
            width: 300px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            border: 2px dashed #cbd5e1;
            z-index: 1000;
            display: none;
        `;
        
        document.body.appendChild(dropZone);
        
        // Show/hide on drag
        document.addEventListener('dragenter', (e) => {
            if (e.dataTransfer.types.includes('Files')) {
                dropZone.style.display = 'block';
            }
        });
        
        document.addEventListener('dragleave', (e) => {
            if (!dropZone.contains(e.relatedTarget)) {
                dropZone.style.display = 'none';
            }
        });
        
        document.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.style.borderColor = '#1a56db';
            dropZone.style.background = '#f8fafc';
        });
        
        document.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.style.display = 'none';
            dropZone.style.borderColor = '#cbd5e1';
            dropZone.style.background = 'white';
            
            const files = Array.from(e.dataTransfer.files);
            const validFiles = files.filter(f => 
                f.type.includes('csv') || 
                f.type.includes('excel') || 
                f.type.includes('spreadsheet') ||
                f.name.endsWith('.json')
            );
            
            if (validFiles.length > 0) {
                executiveReports.showNotification(
                    `${validFiles.length} file(s) ready for import`,
                    'info'
                );
                // In real app, this would process the files
            }
        });
        
        // Toggle button
        const toggleBtn = document.createElement('button');
        toggleBtn.innerHTML = '<i class="bi bi-cloud-upload"></i>';
        toggleBtn.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1a56db, #7c3aed);
            color: white;
            border: none;
            cursor: pointer;
            box-shadow: 0 10px 40px rgba(26,86,219,0.3);
            font-size: 24px;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
        `;
        toggleBtn.onclick = () => {
            dropZone.style.display = dropZone.style.display === 'none' ? 'block' : 'none';
        };
        document.body.appendChild(toggleBtn);
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', () => {
    ReportActions.init();
});