// Employee Profile Manager - Core business logic
class EmployeeProfileManager {
    constructor() {
        this.apiBaseUrl = '../Php/employee_profile_api.php';
        this.currentEmployeeId = null;
        this.employeeData = null;
        this.alpineState = null;
        this.init();
    }
    
    setAlpineState(state) {
        this.alpineState = state;
    }
    
    init() {
        this.setupEventListeners();
        
        // Check if we're on employee profile page
        if (window.location.pathname.includes('employee-profile')) {
            this.initializeProfilePage();
        }
    }
    
    setupEventListeners() {
        // Global event listeners for actions
        document.addEventListener('click', (e) => {
            // Handle employee selector changes
            if (e.target.closest('#employee-select-dropdown')) {
                const dropdown = e.target.closest('#employee-select-dropdown');
                if (dropdown.value && this.alpineState) {
                    this.alpineState.switchEmployee(dropdown.value);
                }
            }
            
            // Handle search functionality
            if (e.target.closest('#employee-search')) {
                this.handleSearch(e);
            }
            
            // Handle clear search
            if (e.target.closest('#clear-search')) {
                this.clearSearch();
            }
            
            // Handle modal actions
            if (e.target.closest('.modal-close')) {
                this.closeModal(e.target.closest('.modal'));
            }
        });
        
        // Form submissions
        document.addEventListener('submit', async (e) => {
            if (e.target.closest('#edit-personal-form')) {
                e.preventDefault();
                await this.savePersonalInfo(e.target);
            }
            
            if (e.target.closest('#edit-employment-form')) {
                e.preventDefault();
                await this.saveEmploymentDetails(e.target);
            }
            
            if (e.target.closest('#edit-contact-form')) {
                e.preventDefault();
                await this.saveContactInfo(e.target);
            }
            
            if (e.target.closest('#edit-financial-form')) {
                e.preventDefault();
                await this.saveBankingDetails(e.target);
            }
        });
    }
    
    async initializeProfilePage() {
        // Load all employees
        await this.loadAllEmployees();
    }
    
    async loadAllEmployees() {
        try {
            const response = await fetch(`${this.apiBaseUrl}?all=true`);
            const data = await response.json();
            
            if (data.status === 'success') {
                // Update Alpine state if available
                if (this.alpineState) {
                    this.alpineState.allEmployees = data.data;
                }
                
                // Populate dropdown
                this.populateEmployeeDropdown(data.data);
                return data.data;
            } else {
                this.showError('Failed to load employee list: ' + data.message);
                return [];
            }
        } catch (error) {
            console.error('Error loading employees:', error);
            this.showError('Network error loading employees');
            return [];
        }
    }
    
    populateEmployeeDropdown(employees) {
        const dropdown = document.getElementById('employee-select-dropdown');
        if (!dropdown) return;
        
        const options = employees.map(emp => 
            `<option value="${emp.id}">${emp.full_name} (${emp.employee_code}) - ${emp.department}</option>`
        ).join('');
        
        dropdown.innerHTML = `<option value="">Select an employee...</option>${options}`;
    }
    
    async savePersonalInfo(form) {
        const formData = new FormData(form);
        const employeeId = this.alpineState?.selectedEmployeeId;
        
        if (!employeeId) {
            this.showError('No employee selected');
            return;
        }
        
        formData.append('employee_id', employeeId);
        formData.append('action', 'update_personal_info');
        
        try {
            this.showLoading('Saving personal information...');
            
            const response = await fetch(this.apiBaseUrl, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.status === 'success') {
                this.showSuccess('Personal information updated successfully');
                
                // Reload the employee data
                if (this.alpineState) {
                    await this.alpineState.loadEmployeeProfile(employeeId);
                }
                
                this.closeModal(form.closest('.modal'));
            } else {
                this.showError('Failed to update: ' + data.message);
            }
        } catch (error) {
            console.error('Error saving personal info:', error);
            this.showError('Network error. Please try again.');
        } finally {
            this.hideLoading();
        }
    }
    
    async saveEmploymentDetails(form) {
        const formData = new FormData(form);
        const employeeId = this.alpineState?.selectedEmployeeId;
        
        if (!employeeId) {
            this.showError('No employee selected');
            return;
        }
        
        formData.append('employee_id', employeeId);
        formData.append('action', 'update_employment_details');
        
        try {
            this.showLoading('Saving employment details...');
            
            const response = await fetch(this.apiBaseUrl, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.status === 'success') {
                this.showSuccess('Employment details updated successfully');
                
                // Reload the employee data
                if (this.alpineState) {
                    await this.alpineState.loadEmployeeProfile(employeeId);
                }
                
                this.closeModal(form.closest('.modal'));
            } else {
                this.showError('Failed to update: ' + data.message);
            }
        } catch (error) {
            console.error('Error saving employment details:', error);
            this.showError('Network error. Please try again.');
        } finally {
            this.hideLoading();
        }
    }
    
    async saveContactInfo(form) {
        const formData = new FormData(form);
        const employeeId = this.alpineState?.selectedEmployeeId;
        
        if (!employeeId) {
            this.showError('No employee selected');
            return;
        }
        
        formData.append('employee_id', employeeId);
        formData.append('action', 'update_contact_info');
        
        try {
            this.showLoading('Saving contact information...');
            
            const response = await fetch(this.apiBaseUrl, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.status === 'success') {
                this.showSuccess('Contact information updated successfully');
                
                // Reload the employee data
                if (this.alpineState) {
                    await this.alpineState.loadEmployeeProfile(employeeId);
                }
                
                this.closeModal(form.closest('.modal'));
            } else {
                this.showError('Failed to update: ' + data.message);
            }
        } catch (error) {
            console.error('Error saving contact info:', error);
            this.showError('Network error. Please try again.');
        } finally {
            this.hideLoading();
        }
    }
    
    async saveBankingDetails(form) {
        const formData = new FormData(form);
        const employeeId = this.alpineState?.selectedEmployeeId;
        
        if (!employeeId) {
            this.showError('No employee selected');
            return;
        }
        
        formData.append('employee_id', employeeId);
        formData.append('action', 'update_banking_details');
        
        try {
            this.showLoading('Saving banking details...');
            
            const response = await fetch(this.apiBaseUrl, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.status === 'success') {
                this.showSuccess('Banking details updated successfully');
                
                // Reload the employee data
                if (this.alpineState) {
                    await this.alpineState.loadEmployeeProfile(employeeId);
                }
                
                this.closeModal(form.closest('.modal'));
            } else {
                this.showError('Failed to update: ' + data.message);
            }
        } catch (error) {
            console.error('Error saving banking details:', error);
            this.showError('Network error. Please try again.');
        } finally {
            this.hideLoading();
        }
    }
    
    handleSearch(event) {
        const searchTerm = event.target.value.toLowerCase().trim();
        const resultsContainer = document.getElementById('employee-search-results');
        const clearButton = document.getElementById('clear-search');
        
        if (!searchTerm) {
            this.clearSearch();
            return;
        }
        
        if (this.alpineState) {
            const results = this.alpineState.allEmployees.filter(emp => {
                return (
                    emp.fullName.toLowerCase().includes(searchTerm) ||
                    (emp.id && emp.id.toLowerCase().includes(searchTerm)) ||
                    (emp.position && emp.position.toLowerCase().includes(searchTerm)) ||
                    (emp.department && emp.department.toLowerCase().includes(searchTerm))
                );
            });
            
            this.displaySearchResults(results, resultsContainer);
        }
        
        if (clearButton) {
            clearButton.classList.remove('hidden');
        }
    }
    
    displaySearchResults(results, container) {
        if (!container) return;
        
        if (results.length === 0) {
            container.innerHTML = '<div class="p-4 text-sm text-gray-500">No employees found</div>';
            container.classList.remove('hidden');
            return;
        }
        
        const resultsHTML = results.map(emp => `
            <div class="search-result-item p-3 border-b border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700 cursor-pointer"
                 onclick="window.employeeManager.selectEmployeeFromSearch('${emp.id}')">
                <div class="flex items-center gap-3">
                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700">
                        <span class="text-xs font-medium text-gray-700 dark:text-gray-300">
                            ${this.getInitials(emp.fullName)}
                        </span>
                    </div>
                    <div>
                        <div class="text-sm font-medium text-gray-900 dark:text-white">${emp.fullName}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">${emp.position} • ${emp.department}</div>
                    </div>
                </div>
            </div>
        `).join('');
        
        container.innerHTML = resultsHTML;
        container.classList.remove('hidden');
    }
    
    selectEmployeeFromSearch(employeeId) {
        if (this.alpineState) {
            this.alpineState.switchEmployee(employeeId);
        }
        
        // Clear search
        this.clearSearch();
        
        // Hide results
        const resultsContainer = document.getElementById('employee-search-results');
        if (resultsContainer) {
            resultsContainer.classList.add('hidden');
        }
    }
    
    clearSearch() {
        const searchInput = document.getElementById('employee-search');
        const resultsContainer = document.getElementById('employee-search-results');
        const clearButton = document.getElementById('clear-search');
        
        if (searchInput) searchInput.value = '';
        if (resultsContainer) resultsContainer.classList.add('hidden');
        if (clearButton) clearButton.classList.add('hidden');
        
        if (this.alpineState) {
            this.alpineState.searchTerm = '';
            this.alpineState.searchResults = [];
        }
    }
    
    closeModal(modal) {
        if (modal) {
            modal.classList.add('hidden');
            const backdrop = modal.previousElementSibling;
            if (backdrop && backdrop.classList.contains('modal-backdrop')) {
                backdrop.classList.add('hidden');
            }
        }
    }
    
    // Utility methods
    getInitials(fullName) {
        if (!fullName) return 'JD';
        return fullName
            .split(' ')
            .map(name => name[0])
            .join('')
            .toUpperCase()
            .substring(0, 2);
    }
    
    showLoading(message = 'Loading...') {
        let loadingOverlay = document.getElementById('loading-overlay');
        if (!loadingOverlay) {
            loadingOverlay = document.createElement('div');
            loadingOverlay.id = 'loading-overlay';
            loadingOverlay.className = 'loading-overlay';
            loadingOverlay.innerHTML = `
                <div class="loading-content">
                    <div class="spinner"></div>
                    <p class="loading-message">${message}</p>
                </div>
            `;
            document.body.appendChild(loadingOverlay);
        } else {
            loadingOverlay.querySelector('.loading-message').textContent = message;
            loadingOverlay.classList.remove('hidden');
        }
    }
    
    hideLoading() {
        const loadingOverlay = document.getElementById('loading-overlay');
        if (loadingOverlay) {
            loadingOverlay.classList.add('hidden');
        }
    }
    
    showSuccess(message) {
        if (this.alpineState) {
            this.alpineState.showAlert(message, 'success');
        }
    }
    
    showError(message) {
        if (this.alpineState) {
            this.alpineState.showAlert(message, 'error');
        } else {
            console.error(message);
        }
    }
}

// Initialize the manager when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.employeeManager = new EmployeeProfileManager();
});