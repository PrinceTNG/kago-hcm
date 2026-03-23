// employees.js - All Employees Page with Modern Design & Feather Icons

const API_URL = '../../Php/EmployeeManagement/api/';

let allEmployees = [];
let filteredEmployees = [];
let currentFilters = {
    search: '',
    department: '',
    status: '',
    sort: 'created_at_desc'
};

// Load employees on page load
document.addEventListener('DOMContentLoaded', function() {
    loadEmployees();
    setupEventListeners();
    
    // Initialize Feather Icons
    setTimeout(() => feather.replace(), 100);
});

function setupEventListeners() {
    // Search input with debounce
    let searchTimeout;
    document.getElementById('searchInput').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            currentFilters.search = this.value;
            applyFilters();
        }, 300);
    });
    
    // Filter changes
    document.getElementById('departmentFilter').addEventListener('change', function() {
        currentFilters.department = this.value;
        applyFilters();
    });
    
    document.getElementById('statusFilter').addEventListener('change', function() {
        currentFilters.status = this.value;
        applyFilters();
    });
    
    document.getElementById('sortFilter').addEventListener('change', function() {
        currentFilters.sort = this.value;
        applyFilters();
    });
}

function loadEmployees() {
    fetch(API_URL + 'get_employees.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allEmployees = data.employees;
                filteredEmployees = allEmployees;
                
                renderStatistics(data.stats);
                renderDepartmentTabs(data.stats.by_department);
                populateDepartmentFilter(data.stats.by_department);
                renderEmployees();
                
                // Reinitialize icons
                setTimeout(() => feather.replace(), 100);
            } else {
                showError('Failed to load employees');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('Error loading employees');
        });
}

function renderStatistics(stats) {
    const statsGrid = document.getElementById('statsGrid');
    statsGrid.innerHTML = `
        <div class="stat-card">
            <div class="stat-icon-wrapper stat-icon-primary">
                <i data-feather="users" class="stat-icon"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value">${stats.total || 0}</div>
                <div class="stat-label">Total Employees</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-wrapper stat-icon-success">
                <i data-feather="user-check" class="stat-icon"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value">${stats.active || 0}</div>
                <div class="stat-label">Active</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-wrapper stat-icon-warning">
                <i data-feather="clock" class="stat-icon"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value">${stats.on_leave || 0}</div>
                <div class="stat-label">On Leave</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon-wrapper stat-icon-danger">
                <i data-feather="user-x" class="stat-icon"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value">${stats.inactive || 0}</div>
                <div class="stat-label">Inactive</div>
            </div>
        </div>
    `;
    
    feather.replace();
}

function renderDepartmentTabs(departments) {
    const tabs = document.getElementById('departmentTabs');
    let html = `<a href="#" class="dept-tab ${!currentFilters.department ? 'active' : ''}" onclick="filterByDepartment(''); return false;">All (${allEmployees.length})</a>`;
    
    for (let dept in departments) {
        const isActive = currentFilters.department === dept ? 'active' : '';
        html += `<a href="#" class="dept-tab ${isActive}" onclick="filterByDepartment('${dept}'); return false;">${dept} (${departments[dept]})</a>`;
    }
    
    tabs.innerHTML = html;
}

function populateDepartmentFilter(departments) {
    const select = document.getElementById('departmentFilter');
    select.innerHTML = '<option value="">All Departments</option>';
    
    for (let dept in departments) {
        const option = document.createElement('option');
        option.value = dept;
        option.textContent = `${dept} (${departments[dept]})`;
        select.appendChild(option);
    }
}

function filterByDepartment(dept) {
    currentFilters.department = dept;
    document.getElementById('departmentFilter').value = dept;
    applyFilters();
    
    // Update active tab
    document.querySelectorAll('.dept-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    event.target.classList.add('active');
}

function applyFilters() {
    filteredEmployees = allEmployees.filter(emp => {
        // Search filter
        if (currentFilters.search) {
            const search = currentFilters.search.toLowerCase();
            const matchName = emp.full_name.toLowerCase().includes(search);
            const matchEmail = emp.email.toLowerCase().includes(search);
            const matchCode = emp.employee_code.toLowerCase().includes(search);
            if (!matchName && !matchEmail && !matchCode) return false;
        }
        
        // Department filter
        if (currentFilters.department && emp.department !== currentFilters.department) {
            return false;
        }
        
        // Status filter
        if (currentFilters.status && emp.status !== currentFilters.status) {
            return false;
        }
        
        return true;
    });
    
    // Sort
    const [field, order] = currentFilters.sort.split('_');
    filteredEmployees.sort((a, b) => {
        let aVal = a[field] || '';
        let bVal = b[field] || '';
        
        if (order === 'asc') {
            return aVal > bVal ? 1 : -1;
        } else {
            return aVal < bVal ? 1 : -1;
        }
    });
    
    renderEmployees();
}

function clearFilters() {
    currentFilters = {
        search: '',
        department: '',
        status: '',
        sort: 'created_at_desc'
    };
    
    document.getElementById('searchInput').value = '';
    document.getElementById('departmentFilter').value = '';
    document.getElementById('statusFilter').value = '';
    document.getElementById('sortFilter').value = 'created_at_desc';
    
    // Update tabs
    document.querySelectorAll('.dept-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    document.querySelector('.dept-tab').classList.add('active');
    
    filteredEmployees = allEmployees;
    renderEmployees();
}

function renderEmployees() {
    if (filteredEmployees.length === 0) {
        document.getElementById('tableView').style.display = 'none';
        document.getElementById('cardsView').style.display = 'none';
        document.getElementById('emptyState').style.display = 'block';
        
        if (currentFilters.search || currentFilters.department || currentFilters.status) {
            document.getElementById('emptyStateMessage').textContent = 'No employees match your search criteria. Try adjusting your filters.';
        } else {
            document.getElementById('emptyStateMessage').textContent = 'No employees have been added yet. Start by adding your first employee.';
        }
        
        document.getElementById('paginationInfo').textContent = 'Showing 0 of 0 employees';
        feather.replace();
        return;
    }
    
    document.getElementById('emptyState').style.display = 'none';
    
    // Check which view is active
    const tableViewActive = document.getElementById('tableView').classList.contains('active');
    if (tableViewActive) {
        document.getElementById('tableView').style.display = 'block';
        renderTableView();
    } else {
        document.getElementById('cardsView').style.display = 'block';
        renderCardsView();
    }
    
    document.getElementById('paginationInfo').textContent = `Showing ${filteredEmployees.length} of ${allEmployees.length} employees`;
    
    // Reinitialize icons
    setTimeout(() => feather.replace(), 100);
}

function renderTableView() {
    const tbody = document.getElementById('employeesTableBody');
    let html = '';
    
    filteredEmployees.forEach((emp, index) => {
        html += `
            <tr class="employee-row">
                <td>${index + 1}</td>
                <td><span class="employee-code">${emp.employee_code}</span></td>
                <td><div class="employee-name"><strong>${emp.full_name}</strong></div></td>
                <td>${emp.email}</td>
                <td>${emp.phone || '-'}</td>
                <td><span class="dept-badge">${emp.department}</span></td>
                <td>${emp.position}</td>
                <td>${emp.age || '-'} yrs / ${emp.gender || '-'}</td>
                <td>${formatDate(emp.start_date)}</td>
                <td><span class="status-badge ${emp.status}">${formatStatus(emp.status)}</span></td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-action" onclick="viewEmployee(${emp.id})" title="View Details">
                            <i data-feather="eye"></i>
                        </button>
                        <button class="btn-action" onclick="editEmployee(${emp.id})" title="Edit">
                            <i data-feather="edit-2"></i>
                        </button>
                        <button class="btn-action" onclick="changeStatus(${emp.id}, '${emp.status}')" title="Change Status">
                            <i data-feather="refresh-cw"></i>
                        </button>
                        <button class="btn-action" onclick="deleteEmployee(${emp.id})" title="Delete">
                            <i data-feather="trash-2"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
    feather.replace();
}

function renderCardsView() {
    const grid = document.getElementById('employeeCardsGrid');
    let html = '';
    
    filteredEmployees.forEach(emp => {
        html += `
            <div class="employee-card">
                <div class="employee-card-header">
                    <div class="card-avatar">${getInitials(emp.full_name)}</div>
                    <div class="card-info">
                        <h4>${emp.full_name}</h4>
                        <p class="card-code">${emp.employee_code}</p>
                    </div>
                    <span class="status-badge ${emp.status}">${formatStatus(emp.status)}</span>
                </div>
                
                <div class="card-body">
                    <div class="card-detail">
                        <span class="detail-icon"><i data-feather="briefcase"></i></span>
                        <div>
                            <div class="detail-label">Position</div>
                            <div class="detail-value">${emp.position}</div>
                        </div>
                    </div>
                    
                    <div class="card-detail">
                        <span class="detail-icon"><i data-feather="layers"></i></span>
                        <div>
                            <div class="detail-label">Department</div>
                            <div class="detail-value">${emp.department}</div>
                        </div>
                    </div>
                    
                    <div class="card-detail">
                        <span class="detail-icon"><i data-feather="mail"></i></span>
                        <div>
                            <div class="detail-label">Email</div>
                            <div class="detail-value">${emp.email}</div>
                        </div>
                    </div>
                    
                    <div class="card-detail">
                        <span class="detail-icon"><i data-feather="calendar"></i></span>
                        <div>
                            <div class="detail-label">Start Date</div>
                            <div class="detail-value">${formatDate(emp.start_date)}</div>
                        </div>
                    </div>
                </div>
                
                <div class="card-footer">
                    <button class="btn-card" onclick="viewEmployee(${emp.id})">View</button>
                    <button class="btn-card" onclick="editEmployee(${emp.id})">Edit</button>
                    <button class="btn-card" onclick="changeStatus(${emp.id}, '${emp.status}')">Status</button>
                </div>
            </div>
        `;
    });
    
    grid.innerHTML = html;
    feather.replace();
}

function switchView(view) {
    const tableView = document.getElementById('tableView');
    const cardsView = document.getElementById('cardsView');
    const viewBtns = document.querySelectorAll('.view-btn');
    
    viewBtns.forEach(btn => btn.classList.remove('active'));
    
    if (view === 'table') {
        tableView.classList.add('active');
        tableView.style.display = 'block';
        cardsView.classList.remove('active');
        cardsView.style.display = 'none';
        viewBtns[0].classList.add('active');
        renderTableView();
    } else {
        cardsView.classList.add('active');
        cardsView.style.display = 'block';
        tableView.classList.remove('active');
        tableView.style.display = 'none';
        viewBtns[1].classList.add('active');
        renderCardsView();
    }
    
    setTimeout(() => feather.replace(), 100);
}

function viewEmployee(id) {
    // Redirect to profile page with employee ID as query param
    window.location.href = '../employee-profile/employee-profile.html?id=' + id;
}

function showEmployeeDetails(emp) {
    const modalBody = document.getElementById('viewModalBody');
    
    const html = `
        <div class="detail-grid">
            <div class="detail-item">
                <label>Employee Code</label>
                <div class="value">${emp.employee_code}</div>
            </div>
            <div class="detail-item">
                <label>Status</label>
                <div class="value"><span class="status-badge ${emp.status}">${formatStatus(emp.status)}</span></div>
            </div>
            <div class="detail-item">
                <label>Full Name</label>
                <div class="value">${emp.full_name}</div>
            </div>
            <div class="detail-item">
                <label>Email Address</label>
                <div class="value">${emp.email}</div>
            </div>
            <div class="detail-item">
                <label>Phone Number</label>
                <div class="value">${emp.phone || 'Not provided'}</div>
            </div>
            <div class="detail-item">
                <label>ID Number</label>
                <div class="value">${emp.id_number}</div>
            </div>
            <div class="detail-item">
                <label>Age</label>
                <div class="value">${emp.age || '-'} years</div>
            </div>
            <div class="detail-item">
                <label>Gender</label>
                <div class="value">${emp.gender || '-'}</div>
            </div>
            <div class="detail-item">
                <label>Department</label>
                <div class="value">${emp.department}</div>
            </div>
            <div class="detail-item">
                <label>Position</label>
                <div class="value">${emp.position}</div>
            </div>
            <div class="detail-item">
                <label>Employment Type</label>
                <div class="value">${emp.employment_type}</div>
            </div>
            <div class="detail-item">
                <label>Start Date</label>
                <div class="value">${formatDate(emp.start_date)}</div>
            </div>
            <div class="detail-item">
                <label>Work Location</label>
                <div class="value">${emp.work_location || 'Not specified'}</div>
            </div>
            <div class="detail-item">
                <label>Joined On</label>
                <div class="value">${formatDateTime(emp.created_at)}</div>
            </div>
        </div>
        
        <div class="form-actions" style="margin-top: 20px;">
            <button class="btn-secondary" onclick="closeModal('viewModal')">
                <i data-feather="x" class="btn-icon"></i>
                <span>Close</span>
            </button>
            <button class="btn-primary" onclick="closeModal('viewModal'); editEmployee(${emp.id})">
                <i data-feather="edit-2" class="btn-icon"></i>
                <span>Edit Employee</span>
            </button>
        </div>
    `;
    
    modalBody.innerHTML = html;
    openModal('viewModal');
    feather.replace();
}

function editEmployee(id) {
    // Redirect to profile page in edit mode with employee ID as query param
    window.location.href = '../employee-profile/employee-profile.html?id=' + id + '&mode=edit';
}

function showEditForm(emp) {
    const modalBody = document.getElementById('editModalBody');
    
    const html = `
        <div class="form-group">
            <label class="form-label">Full Name <span class="required">*</span></label>
            <div class="input-with-icon">
                <i data-feather="user" class="input-icon"></i>
                <input type="text" id="editFullName" class="form-input" value="${emp.full_name}" required>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Email Address <span class="required">*</span></label>
            <div class="input-with-icon">
                <i data-feather="mail" class="input-icon"></i>
                <input type="email" id="editEmail" class="form-input" value="${emp.email}" required>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Phone Number</label>
            <div class="input-with-icon">
                <i data-feather="phone" class="input-icon"></i>
                <input type="tel" id="editPhone" class="form-input" value="${emp.phone || ''}">
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Department <span class="required">*</span></label>
            <div class="input-with-icon">
                <i data-feather="layers" class="input-icon"></i>
                <select id="editDepartment" class="form-input" required>
                    <option value="Sales" ${emp.department === 'Sales' ? 'selected' : ''}>Sales</option>
                    <option value="IT" ${emp.department === 'IT' ? 'selected' : ''}>IT</option>
                    <option value="HR" ${emp.department === 'HR' ? 'selected' : ''}>HR</option>
                    <option value="Finance" ${emp.department === 'Finance' ? 'selected' : ''}>Finance</option>
                    <option value="Operations" ${emp.department === 'Operations' ? 'selected' : ''}>Operations</option>
                    <option value="Marketing" ${emp.department === 'Marketing' ? 'selected' : ''}>Marketing</option>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Position <span class="required">*</span></label>
            <div class="input-with-icon">
                <i data-feather="briefcase" class="input-icon"></i>
                <input type="text" id="editPosition" class="form-input" value="${emp.position}" required>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Employment Type <span class="required">*</span></label>
            <div class="input-with-icon">
                <i data-feather="clock" class="input-icon"></i>
                <select id="editEmploymentType" class="form-input" required>
                    <option value="Full Time" ${emp.employment_type === 'Full Time' ? 'selected' : ''}>Full Time</option>
                    <option value="Part Time" ${emp.employment_type === 'Part Time' ? 'selected' : ''}>Part Time</option>
                    <option value="Contract" ${emp.employment_type === 'Contract' ? 'selected' : ''}>Contract</option>
                    <option value="Intern" ${emp.employment_type === 'Intern' ? 'selected' : ''}>Intern</option>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Work Location</label>
            <div class="input-with-icon">
                <i data-feather="map-pin" class="input-icon"></i>
                <input type="text" id="editWorkLocation" class="form-input" value="${emp.work_location || ''}">
            </div>
        </div>
        
        <div class="form-actions">
            <button class="btn-secondary" onclick="closeModal('editModal')">
                <i data-feather="x" class="btn-icon"></i>
                <span>Cancel</span>
            </button>
            <button class="btn-primary" onclick="submitEdit(${emp.id})">
                <i data-feather="check" class="btn-icon"></i>
                <span>Save Changes</span>
            </button>
        </div>
    `;
    
    modalBody.innerHTML = html;
    closeModal('viewModal');
    openModal('editModal');
    feather.replace();
}

function submitEdit(id) {
    const data = {
        employee_id: id,
        full_name: document.getElementById('editFullName').value,
        email: document.getElementById('editEmail').value,
        phone: document.getElementById('editPhone').value,
        department: document.getElementById('editDepartment').value,
        position: document.getElementById('editPosition').value,
        employment_type: document.getElementById('editEmploymentType').value,
        work_location: document.getElementById('editWorkLocation').value
    };
    
    fetch(API_URL + 'update_employee.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            closeModal('editModal');
            showAlert('Employee updated successfully', 'success');
            loadEmployees();
        } else {
            showAlert('Error updating employee', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Error updating employee', 'error');
    });
}

function changeStatus(id, currentStatus) {
    document.getElementById('statusEmployeeId').value = id;
    document.getElementById('statusSelect').value = currentStatus;
    openModal('statusModal');
    feather.replace();
}

function submitStatusChange() {
    const id = document.getElementById('statusEmployeeId').value;
    const status = document.getElementById('statusSelect').value;
    
    fetch(API_URL + 'update_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ employee_id: id, status: status })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            closeModal('statusModal');
            showAlert('Status updated successfully', 'success');
            loadEmployees();
        } else {
            showAlert('Error updating status', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Error updating status', 'error');
    });
}

function deleteEmployee(id) {
    document.getElementById('deleteEmployeeId').value = id;
    openModal('deleteModal');
    feather.replace();
}

function submitDelete() {
    const id = document.getElementById('deleteEmployeeId').value;
    
    fetch(API_URL + 'delete_employee.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ employee_id: id })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            closeModal('deleteModal');
            showAlert('Employee deleted successfully', 'success');
            loadEmployees();
        } else {
            showAlert('Error deleting employee', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Error deleting employee', 'error');
    });
}

function exportToExcel() {
    window.location.href = API_URL + 'export_employees.php';
}

function openModal(modalId) {
    document.getElementById(modalId).classList.add('active');
    document.body.style.overflow = 'hidden';
    setTimeout(() => feather.replace(), 100);
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
    document.body.style.overflow = 'auto';
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('active');
        document.body.style.overflow = 'auto';
    }
}

function formatDate(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return date.toLocaleDateString('en-US', options);
}

function formatDateTime(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    const options = { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return date.toLocaleDateString('en-US', options);
}

function formatStatus(status) {
    return status.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
}

function getInitials(name) {
    return name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
}

function showAlert(message, type) {
    const alertContainer = document.getElementById('alertContainer');
    const alert = document.createElement('div');
    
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
    
    alert.className = className;
    alert.style.marginBottom = '16px';
    alert.innerHTML = `
        <i data-feather="${iconName}" style="width: 16px; height: 16px;"></i>
        <span>${message}</span>
    `;
    alertContainer.appendChild(alert);
    
    feather.replace();
    
    setTimeout(() => {
        alert.style.opacity = '0';
        alert.style.transition = 'opacity 0.3s ease';
        setTimeout(() => alert.remove(), 300);
    }, 5000);
}

function showError(message) {
    showAlert(message, 'error');
}