// Assets Management JavaScript for Employer
// Backend: build12/Php/Asset/api (same DB: humancapital2)
const API_BASE_URL = '../../Php/Asset/api';

console.log('✅ Employer Assets JS loaded — API_BASE_URL:', API_BASE_URL);

document.addEventListener('alpine:init', () => {
    console.log('🔧 Registering assetsApp Alpine component');

    const assetsManagerData = () => ({
        // ------- Data -------
        assets: [],
        assetTypes: [],
        stats: {
            total_assets: 0,
            available_assets: 0,
            assigned_assets: 0,
            maintenance_assets: 0
        },
        employees: [],
        availableAssets: [],
        selectedAsset: null,
        currentPage: 1,
        pageSize: 10,
        totalAssets: 0,

        // Filter / search
        filterStatus: '',
        filterType: '',
        searchQuery: '',

        // Modals
        showAddModal: false,
        showEditModal: false,
        showAssignModal: false,
        showDeleteModal: false,
        showMaintenanceModal: false,
        showApproveModal: false,
        showDeclineModal: false,

        // Pending returns
        pendingReturns: [],
        pendingReturnSelection: null,
        approveReason: '',
        declineReason: '',
        processingReturn: false,

        // Maintenance modal
        maintenanceAsset: null,
        maintenanceNotes: '',
        processingMaintenance: false,

        // Notification toast
        alert: { message: '', type: 'info' },

        // Forms
        newAsset: {
            asset_name: '', asset_code: '', asset_type: '', brand: '', model: '',
            serial_number: '', purchase_date: '', purchase_price: '', warranty_expiry: '',
            status: 'available', condition: 'good', location: '', notes: ''
        },
        editAssetData: {},
        assignment: {
            asset_id: '', employee_id: '',
            assigned_date: new Date().toISOString().split('T')[0],
            expected_return_date: '', notes: ''
        },
        deleteAssetId: null,

        // Loading states
        loading: true,
        adding: false,
        updating: false,
        assigning: false,
        deleting: false,

        // ======== Init ========
        async init() {
            console.log('🚀 assetsApp init()');
            await this.loadAssets();
            await this.loadEmployees();
            await this.loadPendingReturns();
            console.log('✅ assetsApp ready');
        },

        // ======== Load Assets ========
        async loadAssets() {
            try {
                this.loading = true;
                let url = `${API_BASE_URL}/assets/get_assets.php?`;
                if (this.filterStatus) url += `status=${this.filterStatus}&`;
                if (this.filterType) url += `asset_type=${this.filterType}&`;
                if (this.searchQuery) url += `search=${encodeURIComponent(this.searchQuery)}`;

                const res = await fetch(url, { credentials: 'include' });
                const data = await res.json();

                if (data.success) {
                    this.assets = data.data.assets || [];
                    const raw = data.data.stats || {};
                    this.stats = {
                        total_assets: raw.total_assets ?? raw.total ?? 0,
                        available_assets: raw.available_assets ?? raw.available ?? 0,
                        assigned_assets: raw.assigned_assets ?? raw.assigned ?? 0,
                        maintenance_assets: raw.maintenance_assets ?? raw.maintenance ?? 0
                    };
                    this.assetTypes = data.data.asset_types || [];
                    this.totalAssets = this.assets.length;
                    this.availableAssets = this.assets.filter(a => (a.status || '').toLowerCase() === 'available');
                } else {
                    this.showNotification(data.message || 'Failed to load assets', 'error');
                }
            } catch (e) {
                console.error('Error loading assets:', e);
                this.showNotification('Failed to load assets', 'error');
            } finally {
                this.loading = false;
            }
        },

        // ======== Load Employees ========
        async loadEmployees() {
            try {
                console.log('👥 Loading employees from:', `${API_BASE_URL}/employees/get_employees.php`);
                const res = await fetch(`${API_BASE_URL}/employees/get_employees.php`, { credentials: 'include' });
                console.log('📥 Employees response status:', res.status);
                const data = await res.json();
                console.log('📄 Employees data:', data);
                if (data.success) {
                    this.employees = data.data.employees || [];
                    console.log('✅ Loaded', this.employees.length, 'employees');
                } else {
                    console.warn('⚠️ Failed to load employees:', data.message);
                    this.employees = [];
                }
            } catch (e) {
                console.error('❌ Error loading employees:', e);
                this.employees = [];
            }
        },

        // ======== Pending Returns ========
        async loadPendingReturns() {
            try {
                const res = await fetch(`${API_BASE_URL}/assets/get_pending_returns.php`, { credentials: 'include' });
                const data = await res.json();
                this.pendingReturns = (data.success && data.data && data.data.pending_returns) ? data.data.pending_returns : [];
            } catch (e) {
                console.error('Error loading pending returns:', e);
                this.pendingReturns = [];
            }
        },

        openApproveModal(item) {
            this.pendingReturnSelection = item;
            this.approveReason = '';
            this.showApproveModal = true;
        },
        openDeclineModal(item) {
            this.pendingReturnSelection = item;
            this.declineReason = '';
            this.showDeclineModal = true;
        },

        async approveReturnSubmit() {
            if (!this.pendingReturnSelection) return;
            this.processingReturn = true;
            try {
                const res = await fetch(`${API_BASE_URL}/assets/approve_return.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({
                        assignment_id: this.pendingReturnSelection.assignment_id,
                        admin_reason: this.approveReason || null
                    })
                });
                const data = await res.json();
                if (data.success) {
                    this.showNotification('Return approved. Asset is now available.', 'success');
                    this.showApproveModal = false;
                    this.pendingReturnSelection = null;
                    this.approveReason = '';
                    await this.loadAssets();
                    await this.loadPendingReturns();
                } else {
                    this.showNotification(data.message || 'Failed to approve', 'error');
                }
            } catch (e) {
                this.showNotification('Failed to approve return', 'error');
            } finally {
                this.processingReturn = false;
            }
        },

        async declineReturnSubmit() {
            if (!this.pendingReturnSelection) return;
            const reason = (this.declineReason || '').trim();
            if (!reason) {
                this.showNotification('Please provide a reason for declining.', 'error');
                return;
            }
            this.processingReturn = true;
            try {
                const res = await fetch(`${API_BASE_URL}/assets/decline_return.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({
                        assignment_id: this.pendingReturnSelection.assignment_id,
                        admin_reason: reason
                    })
                });
                const data = await res.json();
                if (data.success) {
                    this.showNotification('Return declined. Employee keeps the asset.', 'success');
                    this.showDeclineModal = false;
                    this.pendingReturnSelection = null;
                    this.declineReason = '';
                    await this.loadAssets();
                    await this.loadPendingReturns();
                } else {
                    this.showNotification(data.message || 'Failed to decline', 'error');
                }
            } catch (e) {
                this.showNotification('Failed to decline return', 'error');
            } finally {
                this.processingReturn = false;
            }
        },

        // ======== Computed ========
        get filteredCount() {
            return Array.isArray(this.assets) ? this.assets.length : 0;
        },
        get hasActiveFilters() {
            return !!(this.filterStatus || this.filterType || (this.searchQuery && this.searchQuery.trim()));
        },
        get pages() {
            const total = Math.ceil(this.totalAssets / this.pageSize) || 1;
            const half = 2;
            let start = Math.max(1, this.currentPage - half);
            let end = Math.min(total, start + 4);
            if (end - start < 4) start = Math.max(1, end - 4);
            const p = [];
            for (let i = start; i <= end; i++) p.push(i);
            return p;
        },

        // ======== Add Asset ========
        async addAsset() {
            try {
                this.adding = true;
                const src = this.newAsset;
                const notes = [src.notes || ''];
                if (src.brand) notes.push('Brand: ' + src.brand);
                if (src.model) notes.push('Model: ' + src.model);
                if (src.location) notes.push('Location: ' + src.location);

                const payload = {
                    asset_name: (src.asset_name || '').trim() || 'Asset',
                    asset_code: (src.asset_code || '').trim() || null,
                    asset_type: (src.asset_type || '').trim() || 'Other',
                    serial_number: (src.serial_number || '').trim() || null,
                    status: src.status || 'available',
                    condition: src.condition || 'good',
                    purchase_date: (src.purchase_date || '').trim() || new Date().toISOString().split('T')[0],
                    purchase_price: src.purchase_price ? parseFloat(src.purchase_price) : null,
                    warranty_expiry: src.warranty_expiry || null,
                    notes: notes.filter(Boolean).join('\n') || null
                };

                if (!payload.asset_name || !payload.purchase_date) {
                    this.showNotification('Asset name and purchase date are required', 'error');
                    return;
                }

                const res = await fetch(`${API_BASE_URL}/assets/create_asset.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify(payload)
                });
                const data = await res.json();

                if (res.status === 401) {
                    this.showNotification('Please log in as employer/admin.', 'error');
                    return;
                }
                if (data.success) {
                    this.showNotification('Asset created successfully', 'success');
                    this.showAddModal = false;
                    this.resetNewAssetForm();
                    await this.loadAssets();
                } else {
                    this.showNotification(data.message || 'Failed to create asset', 'error');
                }
            } catch (e) {
                console.error('Error creating asset:', e);
                this.showNotification('Failed to create asset', 'error');
            } finally {
                this.adding = false;
            }
        },

        // ======== Edit Asset ========
        editAsset(asset) {
            this.editAssetData = { ...asset };
            this.showEditModal = true;
        },
        openEditModal(asset) { this.editAsset(asset); },

        async updateAsset() {
            try {
                this.updating = true;
                const res = await fetch(`${API_BASE_URL}/assets/update_asset.php`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify(this.editAssetData)
                });
                const data = await res.json();
                if (data.success) {
                    this.showNotification('Asset updated successfully', 'success');
                    this.showEditModal = false;
                    await this.loadAssets();
                } else {
                    this.showNotification(data.message || 'Failed to update', 'error');
                }
            } catch (e) {
                console.error('Error updating asset:', e);
                this.showNotification('Failed to update asset', 'error');
            } finally {
                this.updating = false;
            }
        },

        // ======== Assign Asset ========
        assignAsset(asset) {
            console.log('🎯 assignAsset called with:', asset);
            if (asset) {
                this.openAssignModal(asset);
                return;
            }
            this.doAssignSubmit();
        },

        openAssignModal(asset) {
            console.log('📋 openAssignModal called with asset:', asset);
            this.selectedAsset = asset;
            const aid = String(asset.asset_id || asset.id || '');
            console.log('🔑 Asset ID resolved to:', aid);
            this.assignment = {
                asset_id: aid,
                employee_id: '',
                assigned_date: new Date().toISOString().split('T')[0],
                expected_return_date: '',
                notes: ''
            };
            console.log('📝 Assignment object:', this.assignment);
            console.log('👥 Available employees:', this.employees);
            this.showAssignModal = true;
            console.log('✅ Modal should now be visible');
        },

        submitAssignment() {
            this.doAssignSubmit();
        },

        async doAssignSubmit() {
            console.log('🚀 doAssignSubmit called');
            console.log('📋 Current assignment:', this.assignment);
            try {
                this.assigning = true;
                const payload = {
                    asset_id: Number(this.assignment.asset_id) || null,
                    employee_id: String(this.assignment.employee_id || '').trim(),
                    assigned_date: this.assignment.assigned_date
                };
                console.log('📦 Payload to send:', payload);
                if (!payload.asset_id || !payload.employee_id) {
                    console.warn('⚠️ Missing required fields');
                    this.showNotification('Please select an asset and employee', 'error');
                    this.assigning = false;
                    return;
                }
                console.log('🌐 Sending request to:', `${API_BASE_URL}/assets/assign_asset.php`);
                const res = await fetch(`${API_BASE_URL}/assets/assign_asset.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify(payload)
                });
                console.log('📥 Response status:', res.status);
                const data = await res.json();
                console.log('📄 Response data:', data);
                if (data.success) {
                    this.showNotification('Asset assigned successfully', 'success');
                    this.showAssignModal = false;
                    await this.loadAssets();
                } else {
                    const errorMsg = data.message || 'Failed to assign';
                    console.error('❌ Assignment failed:', errorMsg);
                    if (data.error_details) {
                        console.error('Error details:', data.error_details);
                    }
                    this.showNotification(errorMsg, 'error');
                }
            } catch (e) {
                console.error('❌ Error assigning asset:', e);
                this.showNotification('Failed to assign asset', 'error');
            } finally {
                this.assigning = false;
            }
        },

        // ======== Return Asset (employer-initiated) ========
        async returnAsset(asset) {
            const id = asset && (asset.asset_id ?? asset.id);
            if (!id) return;
            try {
                const res = await fetch(`${API_BASE_URL}/assets/employer_return_asset.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({ asset_id: id })
                });
                const data = await res.json();
                if (data.success) {
                    this.showNotification('Asset returned successfully', 'success');
                    await this.loadAssets();
                } else {
                    this.showNotification(data.message || 'Failed to return asset', 'error');
                }
            } catch (e) {
                this.showNotification('Failed to return asset', 'error');
            }
        },

        // ======== Maintenance (in-page modal, not browser confirm) ========
        openMaintenanceModal(asset) {
            this.maintenanceAsset = asset;
            this.maintenanceNotes = '';
            this.showMaintenanceModal = true;
        },
        // Legacy name used by HTML template
        sendToMaintenance(asset) {
            this.openMaintenanceModal(asset);
        },
        async confirmMaintenance() {
            if (!this.maintenanceAsset) return;
            this.processingMaintenance = true;
            try {
                const id = this.maintenanceAsset.asset_id || this.maintenanceAsset.id;
                const payload = {
                    ...this.maintenanceAsset,
                    id: id,
                    status: 'maintenance',
                    notes: this.maintenanceNotes || this.maintenanceAsset.notes || ''
                };
                const res = await fetch(`${API_BASE_URL}/assets/update_asset.php`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    this.showNotification('Asset sent to maintenance', 'success');
                    this.showMaintenanceModal = false;
                    this.maintenanceAsset = null;
                    await this.loadAssets();
                } else {
                    this.showNotification(data.message || 'Failed to update', 'error');
                }
            } catch (e) {
                this.showNotification('Failed to send to maintenance', 'error');
            } finally {
                this.processingMaintenance = false;
            }
        },

        // ======== Delete ========
        confirmDelete(assetId) {
            this.deleteAssetId = assetId;
            this.showDeleteModal = true;
        },
        async deleteAsset() {
            try {
                this.deleting = true;
                const res = await fetch(`${API_BASE_URL}/assets/delete_asset.php`, {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({ id: this.deleteAssetId })
                });
                const data = await res.json();
                if (data.success) {
                    this.showNotification('Asset deleted', 'success');
                    this.showDeleteModal = false;
                    await this.loadAssets();
                } else {
                    this.showNotification(data.message || 'Failed to delete', 'error');
                }
            } catch (e) {
                this.showNotification('Failed to delete asset', 'error');
            } finally {
                this.deleting = false;
            }
        },

        // ======== Pagination ========
        prevPage() { if (this.currentPage > 1) this.currentPage--; },
        nextPage() { if (this.currentPage * this.pageSize < this.totalAssets) this.currentPage++; },
        goToPage(p) { this.currentPage = Math.max(1, Math.min(p, Math.ceil(this.totalAssets / this.pageSize) || 1)); },

        // ======== Helpers ========
        formatDate(d) {
            if (!d) return '';
            const dt = new Date(d);
            return isNaN(dt.getTime()) ? d : dt.toLocaleDateString();
        },

        resetNewAssetForm() {
            this.newAsset = {
                asset_name: '', asset_code: '', asset_type: '', brand: '', model: '',
                serial_number: '', purchase_date: '', purchase_price: '', warranty_expiry: '',
                status: 'available', condition: 'good', location: '', notes: ''
            };
        },

        applyFilters() { this.loadAssets(); },
        clearFilters() {
            this.filterStatus = '';
            this.filterType = '';
            this.searchQuery = '';
            this.loadAssets();
        },

        // ======== In-page toast notification (no browser alert) ========
        showNotification(message, type = 'info') {
            this.alert = { message, type };
            // Auto-dismiss after 5s
            setTimeout(() => {
                if (this.alert.message === message) {
                    this.alert = { message: '', type: 'info' };
                }
            }, 5000);
        },

        getStatusClass(status) {
            return ({
                available: 'bg-green-100 text-green-800',
                assigned: 'bg-blue-100 text-blue-800',
                maintenance: 'bg-yellow-100 text-yellow-800',
                retired: 'bg-gray-100 text-gray-800',
                lost: 'bg-red-100 text-red-800'
            })[status] || 'bg-gray-100 text-gray-800';
        },
        getConditionClass(condition) {
            return ({
                'new': 'border-green-300 text-green-800',
                good: 'border-blue-300 text-blue-800',
                fair: 'border-yellow-300 text-yellow-800',
                poor: 'border-orange-300 text-orange-800',
                damaged: 'border-red-300 text-red-800'
            })[condition] || 'border-gray-300 text-gray-800';
        }
    });

    Alpine.data('assetsManager', assetsManagerData);
    Alpine.data('assetsApp', assetsManagerData);
    console.log('✅ Alpine components registered: assetsManager, assetsApp');
});
