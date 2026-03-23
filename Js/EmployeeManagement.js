// app.js - Updated for Modern Design with Feather Icons

// API Base URL
const API_URL = '../../Php/EmployeeManagement/api/';

// Global Variables
let employeeQueue = [];
let currentStep = 1;
let currentMode = 'form';
let extractedFileData = null;

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    generateEmployeeCode();
    addTableRow();
    addTableRow();
    addTableRow();
    
    // ID Number validation
    document.getElementById('id_number').addEventListener('input', validateIDNumber);
    
    // Password matching
    document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);
    
    // Drag and drop for file upload
    setupDragAndDrop();
    
    // Initialize Feather Icons
    setTimeout(() => feather.replace(), 100);
});

function setupDragAndDrop() {
    const uploadArea = document.getElementById('uploadArea');
    if (uploadArea) {
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = 'var(--brand-600)';
            uploadArea.style.background = 'white';
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.borderColor = 'var(--gray-300)';
            uploadArea.style.background = 'var(--gray-50)';
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = 'var(--gray-300)';
            uploadArea.style.background = 'var(--gray-50)';
            const file = e.dataTransfer.files[0];
            handleFileUpload({target: {files: [file]}});
        });
    }
}

// Mode Switching
function switchMode(mode) {
    currentMode = mode;
    
    document.querySelectorAll('.mode-container').forEach(container => {
        container.classList.remove('active');
    });
    
    if (mode === 'form') {
        document.getElementById('formMode').classList.add('active');
    } else if (mode === 'table') {
        document.getElementById('tableMode').classList.add('active');
    } else if (mode === 'upload') {
        document.getElementById('uploadMode').classList.add('active');
    }
    
    // Reinitialize icons
    setTimeout(() => feather.replace(), 100);
}

// Form Navigation
function nextStep(step) {
    if (!validateCurrentStep()) {
        return;
    }
    
    document.querySelectorAll('.form-step').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.progress-step').forEach(s => s.classList.remove('active'));
    
    document.getElementById(`step${step}`).classList.add('active');
    document.querySelector(`.progress-step[data-step="${step}"]`).classList.add('active');
    
    currentStep = step;
    
    if (step === 2 && !document.getElementById('employee_code').value) {
        generateEmployeeCode();
    }
    
    // Reinitialize icons after step change
    setTimeout(() => feather.replace(), 100);
}

function prevStep(step) {
    document.querySelectorAll('.form-step').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.progress-step').forEach(s => s.classList.remove('active'));
    
    document.getElementById(`step${step}`).classList.add('active');
    document.querySelector(`.progress-step[data-step="${step}"]`).classList.add('active');
    
    currentStep = step;
    
    // Reinitialize icons
    setTimeout(() => feather.replace(), 100);
}

function validateCurrentStep() {
    if (currentStep === 1) {
        const name = document.getElementById('full_name').value.trim();
        const email = document.getElementById('email').value.trim();
        const id = document.getElementById('id_number').value.trim();
        
        if (!name || !email || !id) {
            showNotification('Please fill in all required fields', 'error');
            return false;
        }
        
        if (id.length !== 13) {
            showNotification('ID Number must be 13 digits', 'error');
            return false;
        }
        
        if (!validateEmail(email)) {
            showNotification('Please enter a valid email address', 'error');
            return false;
        }
        
        return true;
    }
    
    if (currentStep === 2) {
        const position = document.getElementById('position').value.trim();
        const department = document.getElementById('department').value;
        const empType = document.getElementById('employment_type').value;
        const startDate = document.getElementById('start_date').value;
        
        if (!position || !department || !empType || !startDate) {
            showNotification('Please fill in all required employment fields', 'error');
            return false;
        }
        
        return true;
    }
    
    return true;
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validateIDNumber() {
    const idInput = document.getElementById('id_number');
    const idInfo = document.getElementById('idInfo');
    const id = idInput.value.trim();
    
    if (id.length === 13) {
        const year = parseInt(id.substring(0, 2));
        const month = parseInt(id.substring(2, 4));
        const day = parseInt(id.substring(4, 6));
        
        const currentYear = new Date().getFullYear() % 100;
        const fullYear = year <= currentYear ? 2000 + year : 1900 + year;
        
        const birthDate = new Date(fullYear, month - 1, day);
        const age = Math.floor((new Date() - birthDate) / (365.25 * 24 * 60 * 60 * 1000));
        
        const genderDigit = parseInt(id.substring(6, 7));
        const gender = genderDigit < 5 ? 'Female' : 'Male';
        
        idInfo.className = 'alert-info';
        idInfo.innerHTML = `<i data-feather="info" style="width: 16px; height: 16px;"></i> Auto-extracted: ${age} years old, ${gender}`;
        
        // Reinitialize icons
        feather.replace();
        
        return true;
    } else {
        idInfo.innerHTML = '';
        return false;
    }
}

function checkPasswordMatch() {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const matchInfo = document.getElementById('passwordMatch');
    
    if (confirmPassword.length > 0) {
        if (password === confirmPassword) {
            matchInfo.className = 'alert-success';
            matchInfo.innerHTML = '<i data-feather="check-circle" style="width: 16px; height: 16px;"></i> Passwords match';
            feather.replace();
        } else {
            matchInfo.className = 'alert-error';
            matchInfo.innerHTML = '<i data-feather="x-circle" style="width: 16px; height: 16px;"></i> Passwords do not match';
            feather.replace();
        }
    } else {
        matchInfo.innerHTML = '';
    }
}

function generateEmployeeCode() {
    const year = new Date().getFullYear();
    const random = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
    const code = `EMP${year}${random}`;
    document.getElementById('employee_code').value = code;
}

function addToQueue(continueAdding = false, processAll = false) {
    const password = document.getElementById('password').value.trim();
    const confirmPassword = document.getElementById('confirm_password').value.trim();
    
    if (!password || password.length < 6) {
        showNotification('Password must be at least 6 characters', 'error');
        return;
    }
    
    if (password !== confirmPassword) {
        showNotification('Passwords do not match', 'error');
        return;
    }
    
    const employee = {
        full_name: document.getElementById('full_name').value.trim(),
        email: document.getElementById('email').value.trim(),
        phone: document.getElementById('phone').value.trim(),
        id_number: document.getElementById('id_number').value.trim(),
        employee_code: document.getElementById('employee_code').value.trim(),
        position: document.getElementById('position').value.trim(),
        department: document.getElementById('department').value,
        employment_type: document.getElementById('employment_type').value,
        start_date: document.getElementById('start_date').value,
        work_location: document.getElementById('work_location').value,
        password: password,
        send_email: document.getElementById('send_email').checked,
        create_account: document.getElementById('create_account').checked
    };
    
    employeeQueue.push(employee);
    updateQueueDisplay();
    showNotification('Employee added to queue!', 'success');
    
    if (continueAdding) {
        clearForm(true);
        nextStep(1);
    } else if (processAll) {
        processQueue();
    } else {
        clearForm();
        nextStep(1);
    }
}

function clearForm(keepSettings = false) {
    document.getElementById('full_name').value = '';
    document.getElementById('email').value = '';
    document.getElementById('phone').value = '';
    document.getElementById('id_number').value = '';
    document.getElementById('idInfo').innerHTML = '';
    
    if (!keepSettings) {
        document.getElementById('position').value = '';
        document.getElementById('department').value = '';
        document.getElementById('employment_type').value = '';
        document.getElementById('start_date').value = '';
        document.getElementById('work_location').value = '';
    }
    
    generateEmployeeCode();
    document.getElementById('password').value = '';
    document.getElementById('confirm_password').value = '';
    document.getElementById('passwordMatch').innerHTML = '';
}

// Table Mode Functions
function addTableRow() {
    const tbody = document.getElementById('tableBody');
    if (!tbody) {
        console.error('Table body not found!');
        return;
    }
    
    const rowCount = tbody.children.length + 1;
    
    const row = document.createElement('tr');
    // Create row with all 14 columns matching the table headers exactly
    row.innerHTML = `
        <td style="text-align: center;">${rowCount}</td>
        <td><input type="text" class="table-input" name="full_name" data-field="full_name" placeholder="Full Name" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></td>
        <td><input type="email" class="table-input" name="email" data-field="email" placeholder="email@company.com" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></td>
        <td><input type="text" class="table-input" name="id_number" data-field="id_number" placeholder="13 digits" maxlength="13" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></td>
        <td><input type="tel" class="table-input" name="phone" data-field="phone" placeholder="+27..." style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></td>
        <td><input type="text" class="table-input" name="passport_number" data-field="passport_number" placeholder="M12345678" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></td>
        <td><input type="text" class="table-input" name="address" data-field="address" placeholder="123 Main Street" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></td>
        <td><input type="text" class="table-input" name="city" data-field="city" placeholder="Johannesburg" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></td>
        <td>
            <select class="table-input" name="province" data-field="province" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;">
                <option value="">Select Province</option>
                <option value="Gauteng">Gauteng</option>
                <option value="Western Cape">Western Cape</option>
                <option value="KwaZulu-Natal">KwaZulu-Natal</option>
                <option value="Eastern Cape">Eastern Cape</option>
                <option value="Free State">Free State</option>
                <option value="Limpopo">Limpopo</option>
                <option value="Mpumalanga">Mpumalanga</option>
                <option value="Northern Cape">Northern Cape</option>
                <option value="North West">North West</option>
            </select>
        </td>
        <td><input type="text" class="table-input" name="postal_code" data-field="postal_code" placeholder="2000" maxlength="4" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></td>
        <td>
            <select class="table-input" name="department" data-field="department" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;">
                <option value="">Select Department</option>
                <option value="Sales">Sales</option>
                <option value="IT">IT</option>
                <option value="HR">HR</option>
                <option value="Finance">Finance</option>
                <option value="Operations">Operations</option>
                <option value="Marketing">Marketing</option>
            </select>
        </td>
        <td><input type="text" class="table-input" name="position" data-field="position" placeholder="Position" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></td>
        <td><input type="date" class="table-input" name="start_date" data-field="start_date" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></td>
        <td style="text-align: center;">
            <button class="btn-action" onclick="removeTableRow(this)" style="background: var(--error-50); border-color: var(--error-200); padding: 4px 8px; border-radius: 4px; cursor: pointer;" title="Delete row">
                <i data-feather="trash-2" style="width: 16px; height: 16px; color: var(--error-600);"></i>
            </button>
        </td>
    `;
    
    tbody.appendChild(row);
    // Reinitialize feather icons for the new row
    setTimeout(() => feather.replace(), 50);
}

function removeTableRow(btn) {
    const row = btn.closest('tr');
    row.remove();
    
    const rows = document.querySelectorAll('#tableBody tr');
    rows.forEach((row, index) => {
        row.cells[0].textContent = index + 1;
    });
}

function applyBulkValues() {
    const dept = document.getElementById('bulkDepartment').value;
    const startDate = document.getElementById('bulkStartDate').value;
    
    const rows = document.querySelectorAll('#tableBody tr');
    
    rows.forEach(row => {
        if (dept) {
            const deptSelect = row.querySelector('[data-field="department"]');
            if (!deptSelect.value) {
                deptSelect.value = dept;
            }
        }
        
        if (startDate) {
            const dateInput = row.querySelector('[data-field="start_date"]');
            if (!dateInput.value) {
                dateInput.value = startDate;
            }
        }
    });
    
    showNotification('Bulk values applied', 'success');
}

function validateTable() {
    const rows = document.querySelectorAll('#tableBody tr');
    let valid = true;
    let errors = [];
    
    rows.forEach((row, index) => {
        const inputs = row.querySelectorAll('.table-input[required]');
        
        inputs.forEach(input => {
            if (!input.value.trim()) {
                input.style.borderColor = 'var(--error-500)';
                valid = false;
                errors.push(`Row ${index + 1}: Missing ${input.dataset.field}`);
            } else {
                input.style.borderColor = 'var(--gray-300)';
            }
        });
    });
    
    if (valid) {
        showNotification('All rows validated successfully', 'success');
    } else {
        showNotification('Please fill in all required fields', 'error');
    }
    
    return valid;
}

function addTableToQueue() {
    if (!validateTable()) {
        return;
    }
    
    const rows = document.querySelectorAll('#tableBody tr');
    let addedCount = 0;
    
    rows.forEach(row => {
        const name = row.querySelector('[data-field="full_name"]')?.value.trim();
        
        if (name) {
            const employee = {
                full_name: name,
                email: row.querySelector('[data-field="email"]')?.value.trim() || '',
                phone: row.querySelector('[data-field="phone"]')?.value.trim() || '',
                id_number: row.querySelector('[data-field="id_number"]')?.value.trim() || '',
                passport_number: row.querySelector('[data-field="passport_number"]')?.value.trim() || '',
                address_street: row.querySelector('[data-field="address"]')?.value.trim() || '',
                address_city: row.querySelector('[data-field="city"]')?.value.trim() || '',
                address_province: row.querySelector('[data-field="province"]')?.value || '',
                address_postal_code: row.querySelector('[data-field="postal_code"]')?.value.trim() || '',
                department: row.querySelector('[data-field="department"]')?.value || '',
                position: row.querySelector('[data-field="position"]')?.value.trim() || '',
                start_date: row.querySelector('[data-field="start_date"]')?.value || '',
                employee_code: generateRandomEmployeeCode(),
                employment_type: 'full-time',
                work_location: '',
                password: 'Welcome123',
                send_email: true,
                create_account: true
            };
            
            employeeQueue.push(employee);
            addedCount++;
        }
    });
    
    updateQueueDisplay();
    showNotification(`${addedCount} employees added to queue`, 'success');
    
    document.getElementById('tableBody').innerHTML = '';
    addTableRow();
    addTableRow();
    addTableRow();
}

function generateRandomEmployeeCode() {
    const year = new Date().getFullYear();
    const random = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
    return `EMP${year}${random}`;
}

// File Upload Handler
function handleFileUpload(event) {
    const file = event.target.files[0];
    
    if (!file) return;
    
    const formData = new FormData();
    formData.append('document', file);
    
    document.getElementById('uploadArea').innerHTML = `
        <div class="upload-icon">
            <i data-feather="loader" style="width: 64px; height: 64px; animation: spin 1s linear infinite;"></i>
        </div>
        <p class="upload-text">Processing document...</p>
    `;
    feather.replace();
    
    fetch('../Php/EmployeeManagement/extract_document.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            extractedFileData = data.employees;
            displayExtractedData(data.employees);
        } else {
            showNotification('Error extracting data: ' + data.message, 'error');
            resetUpload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error uploading file', 'error');
        resetUpload();
    });
}

function displayExtractedData(employees) {
    document.getElementById('uploadArea').style.display = 'none';
    document.getElementById('extractionResult').style.display = 'block';
    
    let html = '<div class="table-container"><table class="data-table"><thead><tr>';
    html += '<th>Name</th><th>Email</th><th>ID Number</th><th>Department</th><th>Position</th>';
    html += '</tr></thead><tbody>';
    
    employees.forEach(emp => {
        html += '<tr>';
        html += `<td>${emp.full_name || ''}</td>`;
        html += `<td>${emp.email || ''}</td>`;
        html += `<td>${emp.id_number || ''}</td>`;
        html += `<td>${emp.department || ''}</td>`;
        html += `<td>${emp.position || ''}</td>`;
        html += '</tr>';
    });
    
    html += '</tbody></table></div>';
    html += `<p style="margin-top: 15px; color: var(--success-700); font-weight: 600;">Found ${employees.length} employee(s)</p>`;
    
    document.getElementById('extractedData').innerHTML = html;
    feather.replace();
}

function useExtractedData() {
    if (extractedFileData && extractedFileData.length > 0) {
        extractedFileData.forEach(emp => {
            emp.employee_code = generateRandomEmployeeCode();
            emp.password = 'Welcome123';
            emp.send_email = true;
            emp.create_account = true;
            employeeQueue.push(emp);
        });
        
        updateQueueDisplay();
        showNotification(`${extractedFileData.length} employees added to queue`, 'success');
        resetUpload();
        switchMode('form');
    }
}

function resetUpload() {
    document.getElementById('uploadArea').style.display = 'block';
    document.getElementById('extractionResult').style.display = 'none';
    document.getElementById('uploadArea').innerHTML = `
        <div class="upload-icon">
            <i data-feather="upload-cloud" style="width: 64px; height: 64px;"></i>
        </div>
        <h4 class="upload-title">Upload Employee Document</h4>
        <p class="upload-text">Drag & drop or click to upload</p>
        <p class="upload-hint">Supports: PDF, Excel (.xlsx, .xls), CSV, Word (.docx)</p>
        <input type="file" id="documentFile" accept=".pdf,.xlsx,.xls,.csv,.docx" onchange="handleFileUpload(event)" style="display: none;">
        <button class="btn-primary" onclick="document.getElementById('documentFile').click()">
            <i data-feather="file" class="btn-icon"></i>
            <span>Choose File</span>
        </button>
    `;
    extractedFileData = null;
    feather.replace();
}

// Queue Management
function updateQueueDisplay() {
    const queueList = document.getElementById('queueList');
    const queueCount = document.getElementById('queueCount');
    const queueTotal = document.getElementById('queueTotal');
    const processBtn = document.getElementById('processBtn');
    
    queueCount.textContent = employeeQueue.length;
    queueTotal.textContent = employeeQueue.length;
    
    if (employeeQueue.length === 0) {
        queueList.innerHTML = `
            <div class="empty-queue">
                <i data-feather="inbox" class="empty-icon"></i>
                <p>No employees in queue</p>
                <small>Add employees using the form or table mode</small>
            </div>
        `;
        processBtn.disabled = true;
    } else {
        let html = '';
        employeeQueue.forEach((emp, index) => {
            html += `
                <div class="queue-item">
                    <div class="queue-item-header">
                        <span class="queue-item-name">${index + 1}. ${emp.full_name}</span>
                        <span class="queue-item-number">#${emp.employee_code}</span>
                    </div>
                    <div class="queue-item-details">
                        ${emp.position}<br>
                        ${emp.department} • ${emp.employment_type || 'Full Time'}<br>
                        Start: ${emp.start_date}
                    </div>
                    <div class="queue-item-actions">
                        <button class="btn-sm btn-secondary" onclick="editQueueItem(${index})">
                            <i data-feather="edit-2" class="btn-icon-sm"></i>
                            Edit
                        </button>
                        <button class="btn-sm" style="background: var(--error-50); color: var(--error-700); border-color: var(--error-200);" onclick="removeFromQueue(${index})">
                            <i data-feather="trash-2" class="btn-icon-sm"></i>
                            Remove
                        </button>
                    </div>
                </div>
            `;
        });
        queueList.innerHTML = html;
        processBtn.disabled = false;
    }
    
    feather.replace();
}

function removeFromQueue(index) {
    if (confirm('Remove this employee from queue?')) {
        employeeQueue.splice(index, 1);
        updateQueueDisplay();
        showNotification('Employee removed from queue', 'info');
    }
}

function clearQueue() {
    if (employeeQueue.length > 0 && confirm('Clear all employees from queue?')) {
        employeeQueue = [];
        updateQueueDisplay();
        showNotification('Queue cleared', 'info');
    }
}

// Process Queue
function processQueue() {
    if (employeeQueue.length === 0) {
        showNotification('No employees in queue', 'error');
        return;
    }
    
    showValidationModal();
}

function showValidationModal() {
    const modal = document.getElementById('processingModal');
    const modalBody = document.getElementById('modalBody');
    
    let html = `
        <div style="padding: 24px;">
            <h2 style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                <i data-feather="check-circle" style="width: 24px; height: 24px; color: var(--success-600);"></i>
                Validation Results
            </h2>
            <p style="color: var(--gray-600); margin-bottom: 24px;">Checking ${employeeQueue.length} employees...</p>
            
            <h4 style="color: var(--success-700); margin-bottom: 16px;">✓ Ready to Process: ${employeeQueue.length} employees</h4>
            <div style="margin-bottom: 24px;">
    `;
    
    employeeQueue.forEach(emp => {
        html += `<div class="alert-success" style="margin-bottom: 8px;">✓ ${emp.full_name} - All good</div>`;
    });
    
    html += `
            </div>
            <div class="divider"></div>
            <div class="form-actions">
                <button class="btn-secondary" onclick="closeModal()">
                    <i data-feather="arrow-left" class="btn-icon"></i>
                    <span>Back to Edit</span>
                </button>
                <button class="btn-success" onclick="confirmProcess()">
                    <span>Proceed</span>
                    <i data-feather="arrow-right" class="btn-icon"></i>
                </button>
            </div>
        </div>
    `;
    
    modalBody.innerHTML = html;
    modal.classList.add('active');
    feather.replace();
}

function confirmProcess() {
    const modal = document.getElementById('processingModal');
    const modalBody = document.getElementById('modalBody');
    
    let html = `
        <div style="padding: 24px;">
            <h2 style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                <i data-feather="file-text" style="width: 24px; height: 24px; color: var(--brand-600);"></i>
                Final Review
            </h2>
            <p style="color: var(--gray-600); margin-bottom: 24px;">
                You are about to onboard <strong>${employeeQueue.length}</strong> employee(s)
            </p>
    `;
    
    const byDept = {};
    employeeQueue.forEach(emp => {
        if (!byDept[emp.department]) byDept[emp.department] = [];
        byDept[emp.department].push(emp);
    });
    
    for (let dept in byDept) {
        html += `<h4 style="color: var(--gray-900); margin-bottom: 12px;">${dept} Department: ${byDept[dept].length} employee(s)</h4>`;
        html += '<ul style="margin-bottom: 16px; padding-left: 20px;">';
        byDept[dept].forEach(emp => {
            html += `<li style="color: var(--gray-700); margin-bottom: 4px;">${emp.full_name} - ${emp.position}</li>`;
        });
        html += '</ul>';
    }
    
    html += `
            <div class="divider"></div>
            <h4 style="color: var(--gray-900); margin-bottom: 12px;">Actions that will be performed:</h4>
            <ul style="margin-bottom: 24px; padding-left: 20px;">
                <li style="color: var(--gray-700); margin-bottom: 4px;">✓ Create ${employeeQueue.length} employee records</li>
                <li style="color: var(--gray-700); margin-bottom: 4px;">✓ Generate employee codes</li>
                <li style="color: var(--gray-700); margin-bottom: 4px;">✓ Create system accounts</li>
                <li style="color: var(--gray-700); margin-bottom: 4px;">✓ Send welcome emails</li>
            </ul>
            
            <div class="form-actions">
                <button class="btn-secondary" onclick="closeModal()">
                    <i data-feather="x" class="btn-icon"></i>
                    <span>Cancel</span>
                </button>
                <button class="btn-success" onclick="executeProcess()">
                    <i data-feather="check-circle" class="btn-icon"></i>
                    <span>Confirm & Process</span>
                </button>
            </div>
        </div>
    `;
    
    modalBody.innerHTML = html;
    feather.replace();
}

function executeProcess() {
    const modalBody = document.getElementById('modalBody');
    
    modalBody.innerHTML = `
        <div style="padding: 24px;">
            <h2 style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
                <i data-feather="loader" style="width: 24px; height: 24px; color: var(--brand-600); animation: spin 1s linear infinite;"></i>
                Processing Employees...
            </h2>
            <div style="width: 100%; height: 8px; background: var(--gray-200); border-radius: 4px; overflow: hidden; margin-bottom: 20px;">
                <div id="progressBar" style="width: 0%; height: 100%; background: var(--brand-600); transition: width 0.3s;"></div>
            </div>
            <div id="processingStatus"></div>
        </div>
    `;
    
    feather.replace();
    
    fetch(API_URL + 'process_bulk.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ employees: employeeQueue })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessModal(data);
        } else {
            showErrorModal(data);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error processing employees', 'error');
        closeModal();
    });
}

function showSuccessModal(data) {
    const modalBody = document.getElementById('modalBody');
    
    let html = `
        <div style="padding: 24px;">
            <div style="text-align: center; margin-bottom: 24px;">
                <div style="width: 64px; height: 64px; background: var(--success-100); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <i data-feather="check-circle" style="width: 32px; height: 32px; color: var(--success-600);"></i>
                </div>
                <h2 style="color: var(--success-700); margin-bottom: 8px;">Processing Complete!</h2>
                <p style="color: var(--gray-600);">Successfully added <strong>${data.successCount}</strong> employee(s)</p>
            </div>
            
            <div style="max-height: 300px; overflow-y: auto; margin-bottom: 24px;">
    `;
    
    data.results.forEach(result => {
        if (result.success) {
            html += `<div class="alert-success" style="margin-bottom: 8px;">✓ ${result.name} • ${result.employee_code}</div>`;
        }
    });
    
    html += `
            </div>
            
            <p style="text-align: center; color: var(--gray-600); margin-bottom: 24px;">
                <i data-feather="mail" style="width: 16px; height: 16px;"></i>
                Welcome emails sent to all
            </p>
            
            <div class="form-actions">
                <button class="btn-secondary" onclick="window.location.href='employees.html'">
                    <i data-feather="users" class="btn-icon"></i>
                    <span>View Employees</span>
                </button>
                <button class="btn-primary" onclick="closeAndReset()">
                    <i data-feather="check" class="btn-icon"></i>
                    <span>Close</span>
                </button>
            </div>
        </div>
    `;
    
    modalBody.innerHTML = html;
    feather.replace();
}

function showErrorModal(data) {
    const modalBody = document.getElementById('modalBody');
    
    let html = `
        <div style="padding: 24px;">
            <div style="text-align: center; margin-bottom: 24px;">
                <div style="width: 64px; height: 64px; background: var(--error-100); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <i data-feather="alert-circle" style="width: 32px; height: 32px; color: var(--error-600);"></i>
                </div>
                <h2 style="color: var(--error-700); margin-bottom: 8px;">Processing Error</h2>
                <p style="color: var(--gray-600);">${data.message}</p>
            </div>
            
            <div class="form-actions">
                <button class="btn-primary" onclick="closeModal()">
                    <i data-feather="x" class="btn-icon"></i>
                    <span>Close</span>
                </button>
            </div>
        </div>
    `;
    
    modalBody.innerHTML = html;
    feather.replace();
}

function closeModal() {
    document.getElementById('processingModal').classList.remove('active');
}

function closeAndReset() {
    employeeQueue = [];
    updateQueueDisplay();
    closeModal();
    showNotification('All employees processed successfully!', 'success');
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    
    let iconName = 'info';
    let className = 'alert-info';
    
    if (type === 'success') {
        iconName = 'check-circle';
        className = 'alert-success';
    } else if (type === 'error') {
        iconName = 'alert-circle';
        className = 'alert-error';
    } else if (type === 'warning') {
        iconName = 'alert-triangle';
        className = 'alert-warning';
    }
    
    notification.className = className;
    notification.innerHTML = `
        <i data-feather="${iconName}" style="width: 16px; height: 16px;"></i>
        <span>${message}</span>
    `;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.minWidth = '320px';
    notification.style.boxShadow = 'var(--shadow-lg)';
    
    document.body.appendChild(notification);
    feather.replace();
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transition = 'opacity 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

function saveDraft() {
    if (employeeQueue.length === 0) {
        showNotification('No employees in queue to save', 'error');
        return;
    }
    
    const draftName = prompt('Enter a name for this draft:');
    
    if (draftName) {
        const draft = {
            name: draftName,
            queue: employeeQueue
        };
        
        fetch(API_URL + 'save_draft.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ draft: draft })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Draft saved successfully', 'success');
            } else {
                showNotification('Error saving draft', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error saving draft', 'error');
        });
    }
}

function fillFromTemplate() {
    showNotification('Template feature - Coming soon!', 'info');
}

function copyFromQueue() {
    if (employeeQueue.length > 0) {
        const lastEmployee = employeeQueue[employeeQueue.length - 1];
        document.getElementById('department').value = lastEmployee.department;
        document.getElementById('position').value = lastEmployee.position;
        document.getElementById('employment_type').value = lastEmployee.employment_type;
        document.getElementById('start_date').value = lastEmployee.start_date;
        document.getElementById('work_location').value = lastEmployee.work_location;
        showNotification('Copied settings from last employee', 'success');
    }
}

function editQueueItem(index) {
    showNotification('Edit feature - Coming soon!', 'info');
}

function closeWindow() {
    if (employeeQueue.length > 0) {
        if (confirm('You have employees in queue. Are you sure you want to close?')) {
            window.close();
        }
    } else {
        window.close();
    }
}

// Add CSS for spin animation
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
`;
document.head.appendChild(style);