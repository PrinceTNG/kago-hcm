// My Assets JavaScript for Employee
// Backend: build12/Php/Asset/api (same DB: humancapital2)
const API_BASE_URL = '../../Php/Asset/api';

// Extend the assetsApp function from the HTML file
if (typeof window.assetsApp === 'function') {
    const originalAssetsApp = window.assetsApp;
    
    window.assetsApp = function() {
        const app = originalAssetsApp();
        
        // Override/extend the fetchAssetsData method
        app.fetchAssetsData = async function() {
            try {
                const employeeId = localStorage.getItem('employee_id');
                const url = employeeId
                    ? `${API_BASE_URL}/assets/get_employee_assets.php?employee_id=${encodeURIComponent(employeeId)}`
                    : `${API_BASE_URL}/assets/get_employee_assets.php`;
                const response = await fetch(url, {
                    credentials: 'include'
                });
                
                const data = await response.json();
                
                if (!data.success) {
                    this.error = data.message;
                    
                    // Check if unauthorized
                    if (data.message.includes('Unauthorized')) {
                        window.location.href = '../index.html';
                    }
                    return;
                }
                
                // Update the data
                this.assignedAssets = data.data.assigned_assets.map(asset => ({
                    id: asset.id,
                    name: asset.asset_name,
                    type: asset.asset_type,
                    serial: asset.serial_number || asset.asset_code,
                    assignedDate: asset.assigned_date,
                    condition: asset.condition,
                    status: asset.assignment_status === 'active' ? 'Active' : 'Pending Return'
                }));
                
                this.assignmentHistory = data.data.assignment_history.map(item => ({
                    id: item.assignment_id,
                    assetName: item.asset_name,
                    assignedDate: item.assigned_date,
                    returnDate: item.return_date,
                    status: item.assignment_status
                }));
                
                this.assetsStats = {
                    total: parseInt(data.data.stats.total) || 0,
                    active: parseInt(data.data.stats.active) || 0,
                    pending: parseInt(data.data.stats.pending) || 0,
                    returned: parseInt(data.data.stats.returned) || 0
                };
                
            } catch (error) {
                console.error('Error fetching assets:', error);
                this.error = 'Failed to load assets data';
            }
        };
        
        // Override/extend the submitReturnRequest method
        app.submitReturnRequest = async function() {
            // Validate form
            this.returnFormErrors = {};
            let hasErrors = false;
            
            if (!this.returnForm.assetId) {
                this.returnFormErrors.assetId = 'Asset is required';
                hasErrors = true;
            }
            
            if (!this.returnForm.condition) {
                this.returnFormErrors.condition = 'Condition is required';
                hasErrors = true;
            }
            
            if (!this.returnForm.returnDate) {
                this.returnFormErrors.returnDate = 'Return date is required';
                hasErrors = true;
            }
            
            if (hasErrors) {
                return;
            }
            
            try {
                this.isSubmittingReturn = true;
                
                // Create FormData for file upload
                const formData = new FormData();
                formData.append('asset_id', this.returnForm.assetId);
                formData.append('return_date', this.returnForm.returnDate);
                formData.append('condition', this.returnForm.condition);
                formData.append('comments', this.returnForm.comments || '');
                
                if (this.returnForm.attachment) {
                    formData.append('attachment', this.returnForm.attachment);
                }
                
                const response = await fetch(`${API_BASE_URL}/assets/return_asset.php`, {
                    method: 'POST',
                    credentials: 'include',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Show success notification
                    this.showReturnNotification('Return request submitted successfully!', 'success');
                    
                    // Close modal
                    this.closeReturnModal();
                    
                    // Reload assets data
                    await this.fetchAssetsData();
                } else {
                    this.showReturnNotification(data.message, 'error');
                }
                
            } catch (error) {
                console.error('Error submitting return request:', error);
                this.showReturnNotification('Failed to submit return request', 'error');
            } finally {
                this.isSubmittingReturn = false;
            }
        };
        
        // Add method to handle file upload
        app.handleReturnFileUpload = function(event) {
            const file = event.target.files[0];
            
            if (!file) {
                this.returnForm.attachment = null;
                return;
            }
            
            // Validate file
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
            const maxSize = 5 * 1024 * 1024; // 5MB
            
            if (!allowedTypes.includes(file.type)) {
                this.returnFormErrors.attachment = 'Only JPG, PNG, and PDF files are allowed';
                event.target.value = '';
                return;
            }
            
            if (file.size > maxSize) {
                this.returnFormErrors.attachment = 'File size must be less than 5MB';
                event.target.value = '';
                return;
            }
            
            this.returnFormErrors.attachment = '';
            this.returnForm.attachment = file;
        };
        
        // Add method to show notification
        app.showReturnNotification = function(message, type) {
            // Simple alert for now - you can implement a toast notification
            if (type === 'success') {
                alert('✓ ' + message);
            } else {
                alert('✗ ' + message);
            }
        };
        
        // Add method to close return modal
        app.closeReturnModal = function() {
            this.showReturnModal = false;
            this.selectedAssetForReturn = null;
            this.returnForm = {
                assetId: null,
                assetName: '',
                assetIdTag: '',
                condition: '',
                returnDate: '',
                comments: '',
                attachment: null
            };
            this.returnFormErrors = {};
            
            // Reset file input
            const fileInput = document.getElementById('return-file-upload');
            if (fileInput) {
                fileInput.value = '';
            }
        };
        
        return app;
    };
}

// Add CSS for notifications (optional - can be moved to stylesheet)
const style = document.createElement('style');
style.textContent = `
    .notification {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        z-index: 10000;
        animation: slideIn 0.3s ease-out;
    }
    
    .notification.success {
        background-color: #10b981;
        color: white;
    }
    
    .notification.error {
        background-color: #ef4444;
        color: white;
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);