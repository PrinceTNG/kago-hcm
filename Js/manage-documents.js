// Document Manager Application
class DocumentManager {
  constructor() {
    // State
    this.loading = false;
    this.uploading = false;
    this.searchQuery = "";
    this.docType = "all";
    this.message = null;
    this.employees = [];
    this.documents = {
      payslip: [],
      contract: [],
      "employee-doc": [],
    };
    this.selectedFile = null;
    this.baseUrl = window.location.origin;

    // Bind methods
    this.init = this.init.bind(this);
    this.loadEmployees = this.loadEmployees.bind(this);
    this.loadDocuments = this.loadDocuments.bind(this);
    this.handleFileSelect = this.handleFileSelect.bind(this);
    this.handleFileDrop = this.handleFileDrop.bind(this);
    this.validateAndSetFile = this.validateAndSetFile.bind(this);
    this.uploadDocument = this.uploadDocument.bind(this);
    this.deleteDocument = this.deleteDocument.bind(this);
    this.showMessage = this.showMessage.bind(this);
    this.formatDate = this.formatDate.bind(this);
    this.formatFileSize = this.formatFileSize.bind(this);
    this.renderDocuments = this.renderDocuments.bind(this);
    this.renderEmployees = this.renderEmployees.bind(this);
    this.updateFileTypeInfo = this.updateFileTypeInfo.bind(this);
    this.getFileDownloadUrl = this.getFileDownloadUrl.bind(this);

    // Initialize event listeners
    this.setupEventListeners();
  }

  setupEventListeners() {
    // DOM elements
    this.preloader = document.getElementById("preloader");
    this.messageContainer = document.getElementById("message-container");
    this.messageElement = document.getElementById("message");
    this.messageIcon = document.getElementById("message-icon");
    this.messageText = document.getElementById("message-text");
    this.closeMessageBtn = document.getElementById("close-message");
    this.docTypeFilter = document.getElementById("doc-type-filter");
    this.searchInput = document.getElementById("search-input");
    this.uploadBtn = document.getElementById("upload-btn");
    this.documentsContainer = document.getElementById("documents-container");
    this.uploadModal = document.getElementById("upload-modal");
    this.modalBackdrop = document.getElementById("modal-backdrop");
    this.closeModalBtn = document.getElementById("close-modal");
    this.cancelUploadBtn = document.getElementById("cancel-upload");
    this.uploadForm = document.getElementById("upload-form");
    this.employeeSelect = document.getElementById("employee-select");
    this.docTypeSelect = document.getElementById("doc-type-select");
    this.documentNameInput = document.getElementById("document-name");
    this.uploadArea = document.getElementById("upload-area");
    this.fileInput = document.getElementById("file-input");
    this.filePreview = document.getElementById("file-preview");
    this.fileName = document.getElementById("file-name");
    this.fileSize = document.getElementById("file-size");
    this.removeFileBtn = document.getElementById("remove-file");
    this.fileTypeInfo = document.getElementById("file-type-info");
    this.submitUploadBtn = document.getElementById("submit-upload");

    // Event listeners
    if (this.closeMessageBtn) {
      this.closeMessageBtn.addEventListener("click", () => {
        this.messageContainer.style.display = "none";
      });
    }

    if (this.docTypeFilter) {
      this.docTypeFilter.addEventListener("change", (e) => {
        this.docType = e.target.value;
        this.loadDocuments();
      });
    }

    if (this.searchInput) {
      let searchTimeout;
      this.searchInput.addEventListener("input", (e) => {
        clearTimeout(searchTimeout);
        this.searchQuery = e.target.value;
        searchTimeout = setTimeout(() => {
          this.loadDocuments();
        }, 500);
      });
    }

    if (this.uploadBtn) {
      this.uploadBtn.addEventListener("click", () => {
        this.uploadModal.style.display = "flex";
      });
    }

    if (this.modalBackdrop) {
      this.modalBackdrop.addEventListener("click", () => {
        this.uploadModal.style.display = "none";
        this.resetUploadForm();
      });
    }

    if (this.closeModalBtn) {
      this.closeModalBtn.addEventListener("click", () => {
        this.uploadModal.style.display = "none";
        this.resetUploadForm();
      });
    }

    if (this.cancelUploadBtn) {
      this.cancelUploadBtn.addEventListener("click", () => {
        this.uploadModal.style.display = "none";
        this.resetUploadForm();
      });
    }

    if (this.uploadForm) {
      this.uploadForm.addEventListener("submit", (e) => {
        e.preventDefault();
        this.uploadDocument();
      });
    }

    if (this.docTypeSelect) {
      this.docTypeSelect.addEventListener("change", () => {
        this.updateFileTypeInfo();
        this.selectedFile = null;
        this.fileInput.value = "";
        this.filePreview.classList.add("hidden");
      });
    }

    if (this.uploadArea) {
      this.uploadArea.addEventListener("click", () => {
        this.fileInput.click();
      });

      this.uploadArea.addEventListener("dragover", (e) => {
        e.preventDefault();
        this.uploadArea.classList.add("dragover");
      });

      this.uploadArea.addEventListener("dragleave", () => {
        this.uploadArea.classList.remove("dragover");
      });

      this.uploadArea.addEventListener("drop", (e) => {
        e.preventDefault();
        this.uploadArea.classList.remove("dragover");
        this.handleFileDrop(e);
      });
    }

    if (this.fileInput) {
      this.fileInput.addEventListener("change", (e) => {
        this.handleFileSelect(e);
      });
    }

    if (this.removeFileBtn) {
      this.removeFileBtn.addEventListener("click", () => {
        this.selectedFile = null;
        this.fileInput.value = "";
        this.filePreview.classList.add("hidden");
      });
    }
  }

  async init() {
    this.showLoading(true);
    await this.loadEmployees();
    await this.loadDocuments();
    this.showLoading(false);
  }

  showLoading(show) {
    this.loading = show;
    if (this.preloader) {
      this.preloader.style.display = show ? "flex" : "none";
    }
  }

  async loadEmployees() {
    try {
      const response = await axios.get(
        "../Php/manage-documents/upload-document.php?action=get_employees",
      );
      if (response.data.success) {
        this.employees = response.data.employees || [];
        this.renderEmployees();
      } else {
        this.showMessage(
          response.data.message || "Failed to load employees",
          "error",
        );
      }
    } catch (error) {
      this.showMessage("Failed to load employees", "error");
      console.error("Error loading employees:", error);
    }
  }

  async loadDocuments() {
    this.showLoading(true);
    try {
      const params = new URLSearchParams();
      if (this.searchQuery) params.append("search", this.searchQuery);
      if (this.docType !== "all") params.append("type", this.docType);

      const response = await axios.get(
        `../Php/manage-documents/upload-document.php?${params.toString()}`,
      );

      if (response.data.success) {
        // Reset document arrays
        this.documents.payslip = [];
        this.documents.contract = [];
        this.documents["employee-doc"] = [];

        // Group documents by type
        if (response.data.documents) {
          response.data.documents.forEach((doc) => {
            if (doc.type === "payslip") {
              this.documents.payslip.push(doc);
            } else if (doc.type === "contract") {
              this.documents.contract.push(doc);
            } else if (doc.type === "employee-doc") {
              this.documents["employee-doc"].push(doc);
            }
          });
        }
        this.renderDocuments();
      } else {
        this.showMessage(
          response.data.message || "Failed to load documents",
          "error",
        );
      }
    } catch (error) {
      this.showMessage("Failed to load documents", "error");
      console.error("Error loading documents:", error);
    } finally {
      this.showLoading(false);
    }
  }

  getFileDownloadUrl(docId, docType) {
    // For now, use the PHP download script
    // In the future, you might want to serve files directly
    return `../Php/manage-documents/download-document.php?id=${docId}&type=${docType}`;
  }

  renderDocuments() {
    if (!this.documentsContainer) return;

    let html = "";

    // Payslips Section
    if (this.documents.payslip.length > 0) {
      html += `
              <div class="mb-8">
                <h4 class="mb-4 text-lg font-semibold text-gray-700 dark:text-gray-300">
                  Payslips (${this.documents.payslip.length})
                </h4>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                  ${this.documents.payslip.map((doc) => this.renderDocumentCard(doc)).join("")}
                </div>
              </div>
            `;
    }

    // Contracts Section
    if (this.documents.contract.length > 0) {
      html += `
              <div class="mb-8">
                <h4 class="mb-4 text-lg font-semibold text-gray-700 dark:text-gray-300">
                  Contracts (${this.documents.contract.length})
                </h4>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                  ${this.documents.contract.map((doc) => this.renderDocumentCard(doc)).join("")}
                </div>
              </div>
            `;
    }

    // Employee Documents Section
    if (this.documents["employee-doc"].length > 0) {
      html += `
              <div class="mb-8">
                <h4 class="mb-4 text-lg font-semibold text-gray-700 dark:text-gray-300">
                  Employee Documents (${this.documents["employee-doc"].length})
                </h4>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                  ${this.documents["employee-doc"].map((doc) => this.renderDocumentCard(doc)).join("")}
                </div>
              </div>
            `;
    }

    // Empty State
    if (
      this.documents.payslip.length === 0 &&
      this.documents.contract.length === 0 &&
      this.documents["employee-doc"].length === 0
    ) {
      html += `
              <div class="py-12 text-center">
                <div class="mx-auto max-w-md">
                  <svg
                    class="mx-auto h-12 w-12 text-gray-400"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                    />
                  </svg>
                  <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">
                    No documents found
                  </h3>
                  <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    ${
                      this.searchQuery || this.docType !== "all"
                        ? "Try adjusting your search or filter to find what you're looking for."
                        : "Get started by uploading your first document."
                    }
                  </p>
                  <button
                    id="empty-upload-btn"
                    class="mt-4 inline-flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-green-700"
                  >
                    <svg
                      class="h-4 w-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 4v16m8-8H4"
                      ></path>
                    </svg>
                    Upload Document
                  </button>
                </div>
              </div>
            `;
    }

    this.documentsContainer.innerHTML = html;

    // Add event listeners to new elements
    document.querySelectorAll(".delete-doc-btn").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        const docId = e.target.closest("button").dataset.id;
        const docType = e.target.closest("button").dataset.type;
        this.deleteDocument(docId, docType);
      });
    });

    const emptyUploadBtn = document.getElementById("empty-upload-btn");
    if (emptyUploadBtn) {
      emptyUploadBtn.addEventListener("click", () => {
        this.uploadModal.style.display = "flex";
      });
    }
  }

  renderDocumentCard(doc) {
    const iconColor =
      doc.type === "payslip"
        ? "red"
        : doc.type === "contract"
          ? "blue"
          : "purple";
    const iconBg =
      doc.type === "payslip"
        ? "bg-red-50 dark:bg-red-900/20"
        : doc.type === "contract"
          ? "bg-blue-50 dark:bg-blue-900/20"
          : "bg-purple-50 dark:bg-purple-900/20";
    const iconText =
      doc.type === "payslip"
        ? "text-red-600 dark:text-red-400"
        : doc.type === "contract"
          ? "text-blue-600 dark:text-blue-400"
          : "text-purple-600 dark:text-purple-400";

    const downloadUrl = this.getFileDownloadUrl(doc.id, doc.type);

    return `
            <div class="document-card">
              <div class="flex items-start justify-between">
                <div class="flex items-start gap-3">
                  <div class="rounded-lg ${iconBg} p-2">
                    <svg class="h-6 w-6 ${iconText}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                  </div>
                  <div>
                    <h5 class="font-medium text-gray-900 dark:text-white">${doc.name}</h5>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                      Employee: ${doc.employee_name || "Unknown"}
                    </p>
                    <p class="text-xs text-gray-400 dark:text-gray-500">
                      Uploaded: ${this.formatDate(doc.upload_date)}
                    </p>
                    <p class="text-xs text-gray-400 dark:text-gray-500">
                      ${this.formatFileSize(doc.file_size)}
                    </p>
                  </div>
                </div>
                <div class="flex items-center gap-2">
                  <a
                    href="${downloadUrl}"
                    class="rounded-lg bg-green-50 p-1.5 text-green-600 hover:bg-green-100 dark:bg-green-900/20 dark:text-green-400"
                    title="Download"
                    target="_blank"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                  </a>
                  <button
                    class="delete-doc-btn rounded-lg bg-red-50 p-1.5 text-red-600 hover:bg-red-100 dark:bg-red-900/20 dark:text-red-400"
                    title="Delete"
                    data-id="${doc.id}"
                    data-type="${doc.type}"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                  </button>
                </div>
              </div>
            </div>
          `;
  }

  renderEmployees() {
    if (!this.employeeSelect) return;

    let options = '<option value="">Select Employee</option>';
    this.employees.forEach((emp) => {
      options += `<option value="${emp.id}">${emp.name} - ${emp.department}</option>`;
    });
    this.employeeSelect.innerHTML = options;
  }

  handleFileSelect(event) {
    const file = event.target.files[0];
    if (file) {
      this.validateAndSetFile(file);
    }
  }

  handleFileDrop(event) {
    const file = event.dataTransfer.files[0];
    if (file) {
      this.validateAndSetFile(file);
    }
  }

  validateAndSetFile(file) {
    // Validate file size (10MB max)
    const maxSize = 10 * 1024 * 1024;
    if (file.size > maxSize) {
      this.showMessage("File too large (max 10MB)", "error");
      return;
    }

    // Validate file type based on selected doc type
    const docType = this.docTypeSelect ? this.docTypeSelect.value : "payslip";
    const fileExt = file.name.split(".").pop().toLowerCase();
    let isValid = false;
    let allowedTypes = [];

    switch (docType) {
      case "payslip":
        allowedTypes = ["pdf"];
        isValid = allowedTypes.includes(fileExt);
        break;
      case "contract":
        allowedTypes = ["pdf", "doc", "docx"];
        isValid = allowedTypes.includes(fileExt);
        break;
      case "employee-doc":
        allowedTypes = ["zip"];
        isValid = allowedTypes.includes(fileExt);
        break;
    }

    if (!isValid) {
      this.showMessage(
        `Invalid file type for ${docType}. Allowed: ${allowedTypes.join(", ")}`,
        "error",
      );
      return;
    }

    this.selectedFile = file;
    if (this.documentNameInput && !this.documentNameInput.value) {
      this.documentNameInput.value = file.name;
    }

    // Show file preview
    if (this.filePreview && this.fileName && this.fileSize) {
      this.fileName.textContent = file.name;
      this.fileSize.textContent = this.formatFileSize(file.size);
      this.filePreview.classList.remove("hidden");
    }
  }

  updateFileTypeInfo() {
    if (!this.fileTypeInfo) return;

    const docType = this.docTypeSelect ? this.docTypeSelect.value : "payslip";
    switch (docType) {
      case "payslip":
        this.fileTypeInfo.textContent = "PDF only";
        break;
      case "contract":
        this.fileTypeInfo.textContent = "PDF, DOC, DOCX only";
        break;
      case "employee-doc":
        this.fileTypeInfo.textContent = "ZIP only";
        break;
    }
  }

  resetUploadForm() {
    if (this.employeeSelect) this.employeeSelect.value = "";
    if (this.documentNameInput) this.documentNameInput.value = "";
    if (this.fileInput) this.fileInput.value = "";
    if (this.filePreview) this.filePreview.classList.add("hidden");
    this.selectedFile = null;
  }

  async uploadDocument() {
    if (!this.selectedFile) {
      this.showMessage("Please select a file to upload", "error");
      return;
    }

    if (!this.employeeSelect || !this.employeeSelect.value) {
      this.showMessage("Please select an employee", "error");
      return;
    }

    if (!this.documentNameInput || !this.documentNameInput.value.trim()) {
      this.showMessage("Please enter a document name", "error");
      return;
    }

    this.uploading = true;
    if (this.submitUploadBtn) {
      this.submitUploadBtn.disabled = true;
      this.submitUploadBtn.textContent = "Uploading...";
    }

    try {
      const formData = new FormData();
      formData.append("employeeId", this.employeeSelect.value);
      formData.append("docType", this.docTypeSelect.value);
      formData.append("documentName", this.documentNameInput.value.trim());
      formData.append("document", this.selectedFile);

      const response = await axios.post(
        "../Php/manage-documents/upload-document.php",
        formData,
        {
          headers: {
            "Content-Type": "multipart/form-data",
          },
        },
      );

      if (response.data.success) {
        this.showMessage("Document uploaded successfully", "success");
        this.resetUploadForm();
        this.uploadModal.style.display = "none";
        await this.loadDocuments();
      } else {
        this.showMessage(response.data.message || "Upload failed", "error");
      }
    } catch (error) {
      this.showMessage("Upload failed. Please try again.", "error");
      console.error("Upload error:", error);
    } finally {
      this.uploading = false;
      if (this.submitUploadBtn) {
        this.submitUploadBtn.disabled = false;
        this.submitUploadBtn.textContent = "Upload Document";
      }
    }
  }

  async deleteDocument(docId, docType) {
    if (!confirm("Are you sure you want to delete this document?")) {
      return;
    }

    try {
      const response = await axios.delete(
        "../Php/manage-documents/upload-document.php",
        {
          data: {
            id: docId,
            type: docType,
          },
        },
      );

      if (response.data.success) {
        this.showMessage("Document deleted successfully", "success");
        await this.loadDocuments();
      } else {
        this.showMessage(response.data.message || "Delete failed", "error");
      }
    } catch (error) {
      this.showMessage("Delete failed. Please try again.", "error");
      console.error("Delete error:", error);
    }
  }

  showMessage(text, type = "info") {
    this.message = { text, type };

    if (
      !this.messageContainer ||
      !this.messageElement ||
      !this.messageIcon ||
      !this.messageText
    ) {
      console.log(`${type.toUpperCase()}: ${text}`);
      return;
    }

    // Set message type classes
    this.messageContainer.style.display = "block";
    this.messageElement.className = `rounded-lg border px-4 py-3 ${
      type === "success"
        ? "border-green-200 bg-green-50 text-green-800"
        : type === "error"
          ? "border-red-200 bg-red-50 text-red-800"
          : "border-blue-200 bg-blue-50 text-blue-800"
    }`;

    // Set icon - FIXED: Use setAttribute for SVG elements
    const iconPath =
      type === "success"
        ? "M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
        : "M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z";

    // Clear existing content and add new path
    this.messageIcon.innerHTML = `
            <path 
              stroke-linecap="round" 
              stroke-linejoin="round" 
              stroke-width="2" 
              d="${iconPath}"
            />
          `;

    // Set class using setAttribute for SVG
    this.messageIcon.setAttribute(
      "class",
      `mr-2 h-4 w-4 ${
        type === "success"
          ? "text-green-600"
          : type === "error"
            ? "text-red-600"
            : "text-blue-600"
      }`,
    );

    // Set text
    this.messageText.textContent = text;

    // Auto-hide after 5 seconds
    setTimeout(() => {
      this.messageContainer.style.display = "none";
    }, 5000);
  }

  formatDate(dateString) {
    if (!dateString) return "N/A";
    const date = new Date(dateString);
    return date.toLocaleDateString("en-US", {
      year: "numeric",
      month: "short",
      day: "numeric",
    });
  }

  formatFileSize(bytes) {
    if (typeof bytes !== "number") return "N/A";

    if (bytes >= 1048576) {
      return (bytes / 1048576).toFixed(1) + " MB";
    } else if (bytes >= 1024) {
      return (bytes / 1024).toFixed(1) + " KB";
    } else {
      return bytes + " bytes";
    }
  }
}

// Initialize the application when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  const app = new DocumentManager();
  app.init();

  // Make app globally available for debugging
  window.documentApp = app;
});
