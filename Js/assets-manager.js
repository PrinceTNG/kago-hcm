function assetsApp() {
  return {
    // State
    loading: true,
    adding: false,
    assigning: false,
    showAddModal: false,
    showAssignModal: false,
    showEditModal: false,
    showMaintenanceModal: false,
    searchQuery: "",
    filterType: "",
    filterStatus: "",
    currentPage: 1,
    pageSize: 10,
    totalAssets: 0,
    assetTypes: [],
    employees: [],
    assets: [],
    availableAssets: [],
    selectedAsset: null,
    message: null,
    stats: {
      total_assets: 0,
      available_assets: 0,
      assigned_assets: 0,
      maintenance_assets: 0,
      total_value: 0,
      warranty_expiring_soon: 0,
    },
    newAsset: {
      asset_code: "",
      asset_name: "",
      asset_type: "",
      brand: "",
      model: "",
      serial_number: "",
      purchase_date: new Date().toISOString().split("T")[0],
      purchase_price: "",
      warranty_expiry: "",
      status: "available",
      condition: "good",
      location: "",
      notes: "",
    },
    assignment: {
      asset_id: "",
      employee_id: "",
      assigned_date: new Date().toISOString().split("T")[0],
      expected_return_date: "",
      assignment_purpose: "",
      notes: "",
    },
    editAssetData: {},

    // Computed properties
    get pages() {
      const totalPages = Math.ceil(this.totalAssets / this.pageSize);
      const maxVisiblePages = 5;
      const halfVisible = Math.floor(maxVisiblePages / 2);

      let startPage = Math.max(1, this.currentPage - halfVisible);
      let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);

      if (endPage - startPage + 1 < maxVisiblePages) {
        startPage = Math.max(1, endPage - maxVisiblePages + 1);
      }

      const pages = [];
      for (let i = startPage; i <= endPage; i++) {
        pages.push(i);
      }
      return pages;
    },

    // Initialize
    async init() {
      await Promise.all([
        this.loadAssetTypes(),
        this.loadAssets(),
        this.loadStats(),
        this.loadEmployees(),
        this.loadAvailableAssets(),
      ]);
    },

    // Load assets
    async loadAssets() {
      this.loading = true;
      try {
        const params = new URLSearchParams();
        params.append("page", this.currentPage);
        params.append("limit", this.pageSize);
        if (this.searchQuery) params.append("search", this.searchQuery);
        if (this.filterType) params.append("type", this.filterType);
        if (this.filterStatus) params.append("status", this.filterStatus);

        const response = await axios.get(
          `../Php/assets/asset-management.php?action=get_assets&${params.toString()}`,
        );

        if (response.data.success) {
          this.assets = response.data.assets || [];
          this.totalAssets = response.data.total || 0;
        } else {
          this.showMessage(
            response.data.message || "Failed to load assets",
            "error",
          );
        }
      } catch (error) {
        this.showMessage("Failed to load assets", "error");
        console.error("Error loading assets:", error);
      } finally {
        this.loading = false;
      }
    },

    // Load asset types
    async loadAssetTypes() {
      try {
        const response = await axios.get(
          "../Php/assets/asset-management.php?action=get_asset_types",
        );
        if (response.data.success) {
          this.assetTypes = response.data.types || [];
        }
      } catch (error) {
        console.error("Error loading asset types:", error);
      }
    },

    // Load employees
    async loadEmployees() {
      try {
        const response = await axios.get(
          "../Php/manage-employee/employee-management.php?page=1&limit=1000",
        );
        if (response.data.success) {
          this.employees = response.data.employees || [];
        }
      } catch (error) {
        console.error("Error loading employees:", error);
      }
    },

    // Load available assets
    async loadAvailableAssets() {
      try {
        const response = await axios.get(
          "../Php/assets/asset-management.php?action=get_available_assets",
        );
        if (response.data.success) {
          this.availableAssets = response.data.assets || [];
        }
      } catch (error) {
        console.error("Error loading available assets:", error);
      }
    },

    // Load statistics
    async loadStats() {
      try {
        const response = await axios.get(
          "../Php/assets/asset-management.php?action=get_stats",
        );
        if (response.data.success) {
          this.stats = response.data.stats;
        }
      } catch (error) {
        console.error("Error loading stats:", error);
      }
    },

    // Add asset
    async addAsset() {
      // Validate required fields
      if (
        !this.newAsset.asset_code ||
        !this.newAsset.asset_name ||
        !this.newAsset.asset_type
      ) {
        this.showMessage("Please fill in all required fields", "error");
        return;
      }

      this.adding = true;

      try {
        const response = await axios.post(
          "../Php/assets/asset-management.php?action=add_asset",
          this.newAsset,
        );

        if (response.data.success) {
          this.showMessage("Asset added successfully", "success");
          this.resetNewAssetForm();
          this.showAddModal = false;
          await Promise.all([
            this.loadAssets(),
            this.loadStats(),
            this.loadAssetTypes(),
            this.loadAvailableAssets(),
          ]);
        } else {
          this.showMessage(
            response.data.message || "Failed to add asset",
            "error",
          );
        }
      } catch (error) {
        this.showMessage("Failed to add asset", "error");
        console.error("Add asset error:", error);
      } finally {
        this.adding = false;
      }
    },

    // Assign asset
    async assignAsset(asset) {
      this.selectedAsset = asset;
      this.assignment.asset_id = asset.asset_id;
      this.showAssignModal = true;
    },

    async submitAssignment() {
      // Validate required fields
      if (
        !this.assignment.asset_id ||
        !this.assignment.employee_id ||
        !this.assignment.assigned_date
      ) {
        this.showMessage("Please fill in all required fields", "error");
        return;
      }

      this.assigning = true;

      try {
        const response = await axios.post(
          "../Php/assets/asset-management.php?action=assign_asset",
          this.assignment,
        );

        if (response.data.success) {
          this.showMessage("Asset assigned successfully", "success");
          this.resetAssignmentForm();
          this.showAssignModal = false;
          await Promise.all([
            this.loadAssets(),
            this.loadStats(),
            this.loadAvailableAssets(),
          ]);
        } else {
          this.showMessage(
            response.data.message || "Failed to assign asset",
            "error",
          );
        }
      } catch (error) {
        this.showMessage("Failed to assign asset", "error");
        console.error("Assign asset error:", error);
      } finally {
        this.assigning = false;
      }
    },

    // Return asset
    async returnAsset(asset) {
      if (
        !confirm(`Are you sure you want to return asset ${asset.asset_code}?`)
      ) {
        return;
      }

      const returnNotes = prompt("Enter return notes (optional):", "");

      try {
        const response = await axios.post(
          "../Php/assets/asset-management.php?action=return_asset",
          {
            asset_id: asset.asset_id,
            assignment_id: asset.assignment_id,
            return_notes: returnNotes,
          },
        );

        if (response.data.success) {
          this.showMessage("Asset returned successfully", "success");
          await Promise.all([
            this.loadAssets(),
            this.loadStats(),
            this.loadAvailableAssets(),
          ]);
        } else {
          this.showMessage(
            response.data.message || "Failed to return asset",
            "error",
          );
        }
      } catch (error) {
        this.showMessage("Failed to return asset", "error");
        console.error("Return asset error:", error);
      }
    },

    // Edit asset
    async editAsset(asset) {
      this.editAssetData = { ...asset };
      this.showEditModal = true;
    },

    // Reset forms
    resetNewAssetForm() {
      this.newAsset = {
        asset_code: "",
        asset_name: "",
        asset_type: "",
        brand: "",
        model: "",
        serial_number: "",
        purchase_date: new Date().toISOString().split("T")[0],
        purchase_price: "",
        warranty_expiry: "",
        status: "available",
        condition: "good",
        location: "",
        notes: "",
      };
    },

    resetAssignmentForm() {
      this.assignment = {
        asset_id: "",
        employee_id: "",
        assigned_date: new Date().toISOString().split("T")[0],
        expected_return_date: "",
        assignment_purpose: "",
        notes: "",
      };
      this.availableAssets = [];
      this.selectedAsset = null;
    },

    // Pagination functions
    prevPage() {
      if (this.currentPage > 1) {
        this.currentPage--;
        this.loadAssets();
      }
    },

    nextPage() {
      if (this.currentPage * this.pageSize < this.totalAssets) {
        this.currentPage++;
        this.loadAssets();
      }
    },

    goToPage(page) {
      this.currentPage = page;
      this.loadAssets();
    },

    // Show message
    showMessage(text, type = "info") {
      this.message = { text, type };
      setTimeout(() => {
        this.message = null;
      }, 5000);
    },

    // Format date
    formatDate(dateString) {
      if (!dateString) return "Not set";
      const date = new Date(dateString);
      return date.toLocaleDateString("en-US", {
        year: "numeric",
        month: "short",
        day: "numeric",
      });
    },

    // Format currency
    formatCurrency(amount) {
      if (!amount) return "R 0.00";
      return new Intl.NumberFormat("en-ZA", {
        style: "currency",
        currency: "ZAR",
      }).format(amount);
    },
  };
}
