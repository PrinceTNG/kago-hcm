// Document Manager Application
document.addEventListener('DOMContentLoaded', function() {
  // Base URL for API (build12 Php manage-documents)
  const API_BASE = '../../Php/manage-documents/upload-document.php';
  
  // State
  let currentPage = 1;
  let currentLimit = 10;
  let currentType = 'all';
  let currentSearch = '';
  let currentEmployee = '';
  let totalPages = 1;
  let totalItems = 0;
  let employees = [];
  
  // DOM Elements
  const messageContainer = document.getElementById('message-container');
  const messageText = document.getElementById('message-text');
  const messageIcon = document.getElementById('message-icon');
  const closeMessage = document.getElementById('close-message');
  const uploadBtn = document.getElementById('upload-btn');
  const uploadModal = document.getElementById('upload-modal');
  const closeModal = document.getElementById('close-modal');
  const modalBackdrop = document.getElementById('modal-backdrop');
  const cancelUpload = document.getElementById('cancel-upload');
  const uploadForm = document.getElementById('upload-form');
  const employeeSelect = document.getElementById('employee-select');
  const employeeFilter = document.getElementById('employee-filter');
  const docTypeSelect = document.getElementById('doc-type-select');
  const docTypeFilter = document.getElementById('doc-type-filter');
  const searchInput = document.getElementById('search-input');
  const fileInput = document.getElementById('file-input');
  const uploadArea = document.getElementById('upload-area');
  const filePreview = document.getElementById('file-preview');
  const fileName = document.getElementById('file-name');
  const fileSize = document.getElementById('file-size');
  const fileIcon = document.getElementById('file-icon');
  const removeFile = document.getElementById('remove-file');
  const fileTypeInfo = document.getElementById('file-type-info');
  const documentsTableBody = document.getElementById('documents-table-body');
  const loadingRow = document.getElementById('loading-row');
  const paginationContainer = document.getElementById('pagination-container');
  const paginationInfo = document.getElementById('pagination-info');
  const currentPageSpan = document.getElementById('current-page');
  const pageSizeSpan = document.getElementById('page-size');
  const totalItemsSpan = document.getElementById('total-items');
  const prevPageBtn = document.getElementById('prev-page');
  const nextPageBtn = document.getElementById('next-page');
  const pageNumbers = document.getElementById('page-numbers');
  const uploadProgress = document.getElementById('upload-progress');
  const progressBar = document.getElementById('progress-bar');
  const progressPercentage = document.getElementById('progress-percentage');
  const submitUpload = document.getElementById('submit-upload');
  
  // Initialize application
  init();
  
  function init() {
    // Load employees for dropdown
    loadEmployees();
    
    // Load initial documents
    loadDocuments();
    
    // Setup event listeners
    setupEventListeners();
  }
  
  function setupEventListeners() {
    // Message close
    closeMessage.addEventListener('click', hideMessage);
    
    // Modal controls
    uploadBtn.addEventListener('click', showUploadModal);
    closeModal.addEventListener('click', hideUploadModal);
    modalBackdrop.addEventListener('click', hideUploadModal);
    cancelUpload.addEventListener('click', hideUploadModal);
    
    // File upload
    uploadArea.addEventListener('click', () => fileInput.click());
    uploadArea.addEventListener('dragover', handleDragOver);
    uploadArea.addEventListener('dragleave', handleDragLeave);
    uploadArea.addEventListener('drop', handleDrop);
    fileInput.addEventListener('change', handleFileSelect);
    removeFile.addEventListener('click', removeSelectedFile);
    
    // Form submission
    uploadForm.addEventListener('submit', handleUpload);
    
    // Document type change
    docTypeSelect.addEventListener('change', updateFileTypeInfo);
    
    // Filters
    docTypeFilter.addEventListener('change', handleFilterChange);
    employeeFilter.addEventListener('change', handleFilterChange);
    searchInput.addEventListener('input', debounce(handleFilterChange, 300));
    
    // Pagination
    prevPageBtn.addEventListener('click', () => changePage(currentPage - 1));
    nextPageBtn.addEventListener('click', () => changePage(currentPage + 1));
  }
  
  // Message functions
  function showMessage(text, type = 'info') {
    const colors = {
      success: 'bg-green-50 border-green-200 text-green-800 dark:bg-green-900/20 dark:border-green-800 dark:text-green-300',
      error: 'bg-red-50 border-red-200 text-red-800 dark:bg-red-900/20 dark:border-red-800 dark:text-red-300',
      warning: 'bg-yellow-50 border-yellow-200 text-yellow-800 dark:bg-yellow-900/20 dark:border-yellow-800 dark:text-yellow-300',
      info: 'bg-blue-50 border-blue-200 text-blue-800 dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-300'
    };
    
    const icons = {
      success: 'bi-check-circle',
      error: 'bi-x-circle',
      warning: 'bi-exclamation-triangle',
      info: 'bi-info-circle'
    };
    
    messageContainer.className = colors[type];
    messageIcon.className = `${icons[type]} mr-2`;
    messageText.textContent = text;
    messageContainer.style.display = 'block';
    
    // Auto-hide success messages after 5 seconds
    if (type === 'success') {
      setTimeout(hideMessage, 5000);
    }
  }
  
  function hideMessage() {
    messageContainer.style.display = 'none';
  }
  
  // Modal functions
  function showUploadModal() {
    uploadModal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    resetUploadForm();
  }
  
  function hideUploadModal() {
    uploadModal.classList.add('hidden');
    document.body.style.overflow = '';
    resetUploadForm();
  }
  
  function resetUploadForm() {
    uploadForm.reset();
    filePreview.classList.add('hidden');
    uploadProgress.classList.add('hidden');
    progressBar.style.width = '0%';
    progressPercentage.textContent = '0%';
    fileTypeInfo.textContent = 'Allowed file types vary by document type';
    submitUpload.disabled = false;
  }
  
  // File upload handling
  function handleDragOver(e) {
    e.preventDefault();
    uploadArea.classList.add('drag-over');
  }
  
  function handleDragLeave(e) {
    e.preventDefault();
    uploadArea.classList.remove('drag-over');
  }
  
  function handleDrop(e) {
    e.preventDefault();
    uploadArea.classList.remove('drag-over');
    
    if (e.dataTransfer.files.length) {
      fileInput.files = e.dataTransfer.files;
      handleFileSelect();
    }
  }
  
  function handleFileSelect() {
    const file = fileInput.files[0];
    if (!file) return;
    
    // Validate file size
    const maxSize = 10 * 1024 * 1024; // 10MB
    if (file.size > maxSize) {
      showMessage('File too large. Maximum size is 10MB.', 'error');
      fileInput.value = '';
      return;
    }
    
    // Validate file type based on selected document type
    const docType = docTypeSelect.value;
    if (docType) {
      const allowedExtensions = getAllowedExtensions(docType);
      const fileExt = file.name.split('.').pop().toLowerCase();
      
      if (!allowedExtensions.includes(fileExt)) {
        showMessage(`Invalid file type for ${docType} documents. Allowed: ${allowedExtensions.join(', ')}`, 'error');
        fileInput.value = '';
        return;
      }
    }
    
    // Show file preview
    fileName.textContent = file.name;
    fileSize.textContent = formatFileSize(file.size);
    
    // Set appropriate icon
    const icon = getFileIcon(file.name);
    fileIcon.className = `${icon} text-green-600 text-xl`;
    
    filePreview.classList.remove('hidden');
  }
  
  function removeSelectedFile() {
    fileInput.value = '';
    filePreview.classList.add('hidden');
  }
  
  function updateFileTypeInfo() {
    const docType = docTypeSelect.value;
    if (!docType) {
      fileTypeInfo.textContent = 'Allowed file types vary by document type';
      return;
    }
    
    const allowedExtensions = getAllowedExtensions(docType);
    fileTypeInfo.textContent = `Allowed: ${allowedExtensions.join(', ').toUpperCase()}`;
  }
  
  // Employee loading
  async function loadEmployees() {
    try {
      const response = await axios.get(`${API_BASE}?action=get_employees`);
      
      if (response.data.success) {
        employees = response.data.employees;
        
        // Populate employee select in modal
        employeeSelect.innerHTML = '<option value="">Select Employee</option>';
        employeeFilter.innerHTML = '<option value="">All Employees</option>';
        
        employees.forEach(employee => {
          const code = employee.employee_code || employee.id;
          const name = employee.full_name || employee.name;
          const option1 = document.createElement('option');
          option1.value = code;
          option1.textContent = `${name} (${code})`;
          employeeSelect.appendChild(option1);
          const option2 = document.createElement('option');
          option2.value = code;
          option2.textContent = `${name} (${code})`;
          employeeFilter.appendChild(option2);
        });
      }
    } catch (error) {
      console.error('Error loading employees:', error);
      showMessage('Failed to load employees', 'error');
    }
  }
  
  // Document loading
  async function loadDocuments() {
    try {
      loadingRow.style.display = '';
      const params = new URLSearchParams({
        type: currentType,
        search: currentSearch,
        employee_id: currentEmployee
      });
      const response = await axios.get(`${API_BASE}?${params}`);
      if (response.data.success) {
        renderDocuments(response.data.documents || []);
        const total = response.data.count || response.data.documents.length;
        updatePagination({ total: total, total_pages: Math.max(1, Math.ceil(total / currentLimit)) });
      } else {
        showMessage(response.data.message || 'Failed to load documents', 'error');
        renderEmptyState();
      }
    } catch (error) {
      console.error('Error loading documents:', error);
      showMessage('Error loading documents. Please try again.', 'error');
      renderEmptyState();
    } finally {
      loadingRow.style.display = 'none';
    }
  }
  
  function renderDocuments(documents) {
    if (documents.length === 0) {
      renderEmptyState();
      return;
    }
    
    documentsTableBody.innerHTML = '';
    
    documents.forEach(doc => {
      const row = document.createElement('tr');
      row.className = 'hover:bg-gray-50 dark:hover:bg-gray-800/50';
      
      row.innerHTML = `
        <td class="px-6 py-4 whitespace-nowrap">
          <div class="flex items-center">
            <div class="flex-shrink-0 h-10 w-10">
              <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-800">
                <i class="${doc.file_icon || 'bi-file-text'} ${doc.verified ? 'text-green-600' : 'text-gray-400'}"></i>
              </div>
            </div>
            <div class="ml-4">
              <div class="text-sm font-medium text-gray-900 dark:text-white">
                ${escapeHtml(doc.document_name)}
              </div>
              <div class="text-xs text-gray-500 dark:text-gray-400">
                ${getDocumentTypeLabel(doc.document_type)}
              </div>
            </div>
          </div>
        </td>
        <td class="px-6 py-4 whitespace-nowrap">
          <div class="text-sm text-gray-900 dark:text-white">
            ${escapeHtml(doc.employee_name || 'Unknown')}
          </div>
          <div class="text-xs text-gray-500 dark:text-gray-400">
            ${escapeHtml(doc.employee_code || '')} • ${escapeHtml(doc.department || '')}
          </div>
        </td>
        <td class="px-6 py-4 whitespace-nowrap">
          <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${getDocumentTypeBadgeClass(doc.document_type)}">
            ${getDocumentTypeLabel(doc.document_type)}
          </span>
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
          ${formatDate(doc.upload_date || doc.created_at)}
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
          ${doc.file_size_formatted || formatFileSize(doc.file_size || 0)}
        </td>
        <td class="px-6 py-4 whitespace-nowrap">
          <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${doc.verified ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300'}">
            <i class="bi-${doc.verified ? 'check-circle' : 'clock'} mr-1"></i>
            ${doc.verified ? 'Verified' : 'Pending'}
          </span>
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
          <div class="flex items-center space-x-2">
            <a
              href="${API_BASE}?action=download&id=${encodeURIComponent(doc.document_id || doc.id)}&type=${encodeURIComponent(doc.document_type || doc.type)}"
              target="_blank"
              rel="noopener"
              class="text-green-600 hover:text-green-900 dark:text-green-400 dark:hover:text-green-300"
              title="Download"
            >
              <i class="bi-download"></i>
            </a>
            <button
              onclick="verifyDocument('${escapeHtml(doc.document_id || doc.id)}')"
              class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300 ${doc.verified ? 'hidden' : ''}"
              title="Mark as Verified"
            >
              <i class="bi-check-circle"></i>
            </button>
            <button
              onclick="rejectDocument('${escapeHtml(doc.document_id || doc.id)}')"
              class="text-amber-600 hover:text-amber-900 dark:text-amber-400 ${doc.verified ? 'hidden' : ''}"
              title="Reject"
            >
              <i class="bi-x-circle"></i>
            </button>
            <button
              onclick="deleteDocument('${escapeHtml(doc.document_id || doc.id)}')"
              class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300"
              title="Delete"
            >
              <i class="bi-trash"></i>
            </button>
          </div>
        </td>
      `;
      
      documentsTableBody.appendChild(row);
    });
  }
  
  function renderEmptyState() {
    documentsTableBody.innerHTML = `
      <tr>
        <td colspan="7" class="px-6 py-12 text-center">
          <div class="flex flex-col items-center justify-center">
            <div class="rounded-full bg-gray-100 p-4 dark:bg-gray-800">
              <i class="bi-folder text-3xl text-gray-400"></i>
            </div>
            <h3 class="mt-4 text-sm font-medium text-gray-900 dark:text-white">
              No documents found
            </h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              ${currentSearch || currentType !== 'all' || currentEmployee ? 'Try changing your filters' : 'Get started by uploading a document'}
            </p>
            ${!currentSearch && currentType === 'all' && !currentEmployee ? `
              <button
                id="empty-upload-btn"
                class="mt-4 inline-flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700"
              >
                <i class="bi-plus"></i>
                Upload Document
              </button>
            ` : ''}
          </div>
        </td>
      </tr>
    `;
    
    // Add event listener to empty state upload button
    const emptyUploadBtn = document.getElementById('empty-upload-btn');
    if (emptyUploadBtn) {
      emptyUploadBtn.addEventListener('click', showUploadModal);
    }
  }
  
  // Pagination
  function updatePagination(data) {
    totalItems = data.total || 0;
    totalPages = data.total_pages || 1;
    
    if (totalItems > 0) {
      paginationContainer.style.display = 'flex';
      
      // Update info
      const start = ((currentPage - 1) * currentLimit) + 1;
      const end = Math.min(currentPage * currentLimit, totalItems);
      
      currentPageSpan.textContent = start;
      pageSizeSpan.textContent = end;
      totalItemsSpan.textContent = totalItems;
      
      // Update buttons
      prevPageBtn.disabled = currentPage === 1;
      nextPageBtn.disabled = currentPage === totalPages;
      
      // Update page numbers
      updatePageNumbers();
    } else {
      paginationContainer.style.display = 'none';
    }
  }
  
  function updatePageNumbers() {
    pageNumbers.innerHTML = '';
    
    // Show up to 5 page numbers
    let startPage = Math.max(1, currentPage - 2);
    let endPage = Math.min(totalPages, startPage + 4);
    
    // Adjust if we're near the end
    if (endPage - startPage < 4) {
      startPage = Math.max(1, endPage - 4);
    }
    
    for (let i = startPage; i <= endPage; i++) {
      const button = document.createElement('button');
      button.textContent = i;
      button.className = `h-10 w-10 rounded-lg text-sm font-medium ${i === currentPage ? 'bg-green-600 text-white' : 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'}`;
      button.addEventListener('click', () => changePage(i));
      pageNumbers.appendChild(button);
    }
  }
  
  function changePage(page) {
    if (page < 1 || page > totalPages || page === currentPage) return;
    
    currentPage = page;
    loadDocuments();
    scrollToTop();
  }
  
  // Filter handling
  function handleFilterChange() {
    currentType = docTypeFilter.value;
    currentEmployee = employeeFilter.value;
    currentSearch = searchInput.value.trim();
    currentPage = 1;
    
    loadDocuments();
  }
  
  // Upload handling
  async function handleUpload(e) {
    e.preventDefault();
    
    const employeeCode = employeeSelect.value;
    const docType = docTypeSelect.value;
    const docName = document.getElementById('document-name').value;
    const expiryDate = document.getElementById('expiry-date').value;
    const file = fileInput.files[0];
    
    if (!employeeCode || !docType || !docName || !file) {
      showMessage('Please fill in all required fields', 'error');
      return;
    }
    
    // Create FormData
    const formData = new FormData();
    formData.append('employeeCode', employeeCode);
    formData.append('documentType', docType);
    formData.append('documentName', docName);
    if (expiryDate) formData.append('expiryDate', expiryDate);
    formData.append('document', file);
    
    try {
      submitUpload.disabled = true;
      uploadProgress.classList.remove('hidden');
      
      // Simulate progress for better UX
      let progress = 0;
      const interval = setInterval(() => {
        progress += 5;
        if (progress > 90) clearInterval(interval);
        updateProgress(progress);
      }, 100);
      
      const response = await axios.post(API_BASE, formData, {
        headers: {
          'Content-Type': 'multipart/form-data'
        },
        onUploadProgress: (progressEvent) => {
          const percent = Math.round((progressEvent.loaded * 100) / progressEvent.total);
          updateProgress(percent);
        }
      });
      
      clearInterval(interval);
      updateProgress(100);
      
      if (response.data.success) {
        showMessage('Document uploaded successfully!', 'success');
        hideUploadModal();
        loadDocuments(); // Refresh the list
      } else {
        showMessage(response.data.message || 'Upload failed', 'error');
        submitUpload.disabled = false;
      }
    } catch (error) {
      console.error('Upload error:', error);
      showMessage(error.response?.data?.message || 'Upload failed. Please try again.', 'error');
      submitUpload.disabled = false;
    } finally {
      uploadProgress.classList.add('hidden');
    }
  }
  
  function updateProgress(percent) {
    progressBar.style.width = `${percent}%`;
    progressPercentage.textContent = `${percent}%`;
  }
  
  // Document actions (exposed globally)
  window.verifyDocument = async function(documentId) {
    if (!confirm('Mark this document as verified?')) return;
    try {
      const response = await axios.patch(API_BASE, { document_id: documentId, verified: true });
      if (response.data.success) {
        showMessage('Document marked as verified', 'success');
        loadDocuments();
      } else showMessage(response.data.message || 'Failed to verify', 'error');
    } catch (error) {
      showMessage('Failed to verify document', 'error');
    }
  };

  window.rejectDocument = async function(documentId) {
    if (!confirm('Reject this document? The employee will see it as rejected.')) return;
    try {
      const response = await axios.patch(API_BASE, { document_id: documentId, reject: true });
      if (response.data.success) {
        showMessage('Document rejected', 'success');
        loadDocuments();
      } else showMessage(response.data.message || 'Failed', 'error');
    } catch (error) {
      showMessage('Failed to reject document', 'error');
    }
  };
  
  window.deleteDocument = async function(documentId) {
    if (!confirm('Are you sure you want to delete this document? This cannot be undone.')) return;
    try {
      const response = await axios.delete(API_BASE, { data: { document_id: documentId } });
      if (response.data.success) {
        showMessage('Document deleted', 'success');
        loadDocuments();
      } else showMessage(response.data.message || 'Failed to delete', 'error');
    } catch (error) {
      showMessage('Failed to delete document', 'error');
    }
  };
  
  // Helper functions
  function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
  
  function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
      const later = () => {
        clearTimeout(timeout);
        func(...args);
      };
      clearTimeout(timeout);
      timeout = setTimeout(later, wait);
    };
  }
  
  function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  }
  
  function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-ZA', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  }
  
  function getDocumentTypeLabel(type) {
    const labels = {
      'id': 'ID Document',
      'qualification': 'Qualification',
      'contract': 'Contract',
      'payslip': 'Payslip',
      'medical': 'Medical',
      'tax': 'Tax Document',
      'bank': 'Bank Details',
      'other': 'Other'
    };
    return labels[type] || type;
  }
  
  function getDocumentTypeBadgeClass(type) {
    const classes = {
      'id': 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300',
      'qualification': 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
      'contract': 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
      'payslip': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
      'medical': 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
      'tax': 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300',
      'bank': 'bg-pink-100 text-pink-800 dark:bg-pink-900/30 dark:text-pink-300',
      'other': 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-300'
    };
    return classes[type] || classes.other;
  }
  
  function getFileIcon(filename) {
    const ext = filename.split('.').pop().toLowerCase();
    const icons = {
      'pdf': 'bi-file-pdf',
      'doc': 'bi-file-word',
      'docx': 'bi-file-word',
      'xls': 'bi-file-excel',
      'xlsx': 'bi-file-excel',
      'jpg': 'bi-file-image',
      'jpeg': 'bi-file-image',
      'png': 'bi-file-image',
      'txt': 'bi-file-text'
    };
    return icons[ext] || 'bi-file-text';
  }
  
  function getAllowedExtensions(docType) {
    const extensions = {
      'id': ['pdf', 'jpg', 'jpeg', 'png'],
      'qualification': ['pdf', 'jpg', 'jpeg', 'png'],
      'contract': ['pdf', 'doc', 'docx'],
      'payslip': ['pdf', 'jpg', 'jpeg', 'png'],
      'medical': ['pdf', 'jpg', 'jpeg', 'png'],
      'tax': ['pdf'],
      'bank': ['pdf', 'jpg', 'jpeg', 'png'],
      'other': ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'txt']
    };
    return extensions[docType] || extensions.other;
  }
  
  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }
});