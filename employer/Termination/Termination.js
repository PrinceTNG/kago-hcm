/**
 * Termination Management - Alpine.js component
 * API base from employer/Termination/ = ../../Php/termination/termination-api.php
 */
(function () {
  const API_BASE = '../../Php/termination/termination-api.php';

  function register() {
    Alpine.data('terminationManagement', () => ({
      activeTab: 'employees',
      loading: false,
      processingTermination: false,
      showTerminationModal: false,
      showBulkTerminationModal: false,
      alert: { message: '', type: 'info' },
      stats: {
        activeEmployees: 0,
        pendingTerminations: 0,
        thisMonthTerminations: 0,
        inNoticePeriod: 0
      },
      employees: [],
      pending: [],
      terminated: [],
      departments: [],
      reports: { this_month: 0, total_terminated: 0, by_type: {} },
      filters: {
        search: '',
        department: '',
        employment_type: ''
      },
      terminationForm: {
        employee_id: null,
        employee_name: '',
        reason: '',
        termination_type: 'involuntary',
        termination_date: '',
        notice_period_end: ''
      },
      selectedEmployee: null,

      async init() {
        await this.loadStats();
        await this.loadEmployees();
        await this.loadDepartments();
      },

      setAlert(msg, type = 'info') {
        this.alert = { message: msg, type };
        if (type === 'success' || type === 'error') {
          setTimeout(() => { this.alert.message = ''; }, 5000);
        }
      },

      async loadStats() {
        try {
          const r = await fetch(API_BASE + '?action=get_stats');
          const j = await r.json();
          if (j.success && j.stats) this.stats = j.stats;
        } catch (e) {
          this.setAlert('Failed to load stats: ' + (e.message || 'network error'), 'error');
        }
      },

      async loadDepartments() {
        try {
          const r = await fetch(API_BASE + '?action=get_departments');
          const j = await r.json();
          if (j.success && j.departments) this.departments = j.departments;
        } catch (e) {}
      },

      async loadEmployees() {
        this.loading = true;
        try {
          const q = new URLSearchParams();
          if (this.filters.search) q.set('search', this.filters.search);
          if (this.filters.department) q.set('department', this.filters.department);
          if (this.filters.employment_type) q.set('employment_type', this.filters.employment_type);
          const r = await fetch(API_BASE + '?action=get_employees&' + q.toString());
          const j = await r.json();
          if (j.success && j.employees) this.employees = j.employees;
          else {
            this.employees = [];
            if (j.message) this.setAlert(j.message, 'error');
          }
        } catch (e) {
          this.setAlert('Failed to load employees: ' + (e.message || 'network error'), 'error');
          this.employees = [];
        }
        this.loading = false;
      },

      async loadPending() {
        this.loading = true;
        try {
          const r = await fetch(API_BASE + '?action=get_pending');
          const j = await r.json();
          if (j.success && j.pending) this.pending = j.pending;
          else this.pending = [];
        } catch (e) {
          this.setAlert('Failed to load pending terminations', 'error');
          this.pending = [];
        }
        this.loading = false;
      },

      async loadTerminated() {
        this.loading = true;
        try {
          const q = this.filters.search ? '?search=' + encodeURIComponent(this.filters.search) : '';
          const r = await fetch(API_BASE + '?action=get_terminated' + q);
          const j = await r.json();
          if (j.success && j.terminated) this.terminated = j.terminated;
          else this.terminated = [];
        } catch (e) {
          this.setAlert('Failed to load terminated list', 'error');
          this.terminated = [];
        }
        this.loading = false;
      },

      async loadReports() {
        try {
          const r = await fetch(API_BASE + '?action=get_reports');
          const j = await r.json();
          if (j.success && j.reports) this.reports = j.reports;
        } catch (e) {
          this.setAlert('Failed to load reports', 'error');
        }
      },

      onTabChange(tab) {
        this.activeTab = tab;
        if (tab === 'pending') this.loadPending();
        else if (tab === 'terminated') this.loadTerminated();
        else if (tab === 'reports') this.loadReports();
      },

      openTerminationModal(emp) {
        this.selectedEmployee = emp;
        this.terminationForm = {
          employee_id: emp.employee_id,
          employee_name: emp.full_name,
          reason: '',
          termination_type: 'involuntary',
          termination_date: '',
          notice_period_end: ''
        };
        this.showTerminationModal = true;
      },

      closeTerminationModal() {
        this.showTerminationModal = false;
        this.selectedEmployee = null;
      },

      async submitTermination() {
        if (!this.terminationForm.employee_id) return;
        this.processingTermination = true;
        try {
          const r = await fetch(API_BASE + '?action=initiate', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              employee_id: this.terminationForm.employee_id,
              reason: this.terminationForm.reason,
              termination_type: this.terminationForm.termination_type,
              termination_date: this.terminationForm.termination_date || null,
              notice_period_end: this.terminationForm.notice_period_end || null
            })
          });
          const j = await r.json();
          if (j.success) {
            this.setAlert('Termination initiated.', 'success');
            this.closeTerminationModal();
            await this.loadStats();
            await this.loadEmployees();
            await this.loadPending();
          } else {
            this.setAlert(j.message || 'Failed to initiate termination', 'error');
          }
        } catch (e) {
          this.setAlert('Request failed', 'error');
        }
        this.processingTermination = false;
      },

      async completeTermination(record) {
        if (!confirm('Mark this termination as completed? Employee status will be set to Terminated.')) return;
        try {
          const r = await fetch(API_BASE + '?action=complete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: record.id, employee_id: record.employee_id })
          });
          const res = await r.json();
          if (res.success) {
            this.setAlert('Termination completed.', 'success');
            await this.loadStats();
            await this.loadPending();
            await this.loadTerminated();
          } else {
            this.setAlert(res.message || 'Failed', 'error');
          }
        } catch (e) {
          this.setAlert('Request failed', 'error');
        }
      },

      async cancelTermination(record) {
        if (!confirm('Cancel this pending termination?')) return;
        try {
          const r = await fetch(API_BASE + '?action=cancel', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: record.id })
          });
          const res = await r.json();
          if (res.success) {
            this.setAlert('Termination cancelled.', 'success');
            await this.loadStats();
            await this.loadPending();
            await this.loadEmployees();
          } else {
            this.setAlert(res.message || 'Failed', 'error');
          }
        } catch (e) {
          this.setAlert('Request failed', 'error');
        }
      },

      viewProfile(employeeId) {
        window.location.href = '../employee-profile/employee-profile.html?id=' + employeeId;
      }
    }));
  }

  if (typeof Alpine !== 'undefined') {
    register();
  } else {
    document.addEventListener('alpine:init', register);
  }
})();
