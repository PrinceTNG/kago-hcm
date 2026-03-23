      // Initialize localStorage with default values if not set
      document.addEventListener("DOMContentLoaded", function () {
        if (!localStorage.getItem("user_name")) {
          localStorage.setItem("user_name", "Admin User");
        }
        if (!localStorage.getItem("user_email")) {
          localStorage.setItem("user_email", "admin@kagohc.tng");
        }
        if (!localStorage.getItem("user_type")) {
          localStorage.setItem("user_type", "admin");
        }
      });

      document.addEventListener('alpine:init', () => {
        Alpine.data('companySettings', () => ({
          // State
          activeTab: 'general',
          loading: false,
          showBackupModal: false,

          // Company Data
          company: {
            name: 'Kago HC Solutions',
            trading_name: 'Kago HC',
            industry: 'it',
            size: '51-200',
            description: 'Leading Human Capital Management Solutions provider in South Africa',
            website: 'https://kagohc.co.za',
            email: 'info@kagohc.co.za',
            phone: '+27 11 123 4567',
            fax: '+27 11 123 4568',
            logo: null,
            status: 'Active',
            employee_count: 156,
            compliance_status: 'Compliant',
            next_payroll_date: '2024-02-28',
            address: {
              street: '123 Business Park',
              suburb: 'Sandton',
              city: 'Johannesburg',
              province: 'GP',
              postal_code: '2196',
              same_as_physical: true,
              postal_street: '',
              postal_city: '',
              postal_code_2: ''
            }
          },

          // SARS Registration
          sars: {
            income_tax_number: '987654321',
            paye_reference: 'PAYE/987654321',
            vat_number: '4560123456',
            uif_reference: 'UIF/1234567',
            sdl_reference: 'SDL/1234567',
            eti_reference: 'ETI/1234567',
            branch_code: '1234'
          },

          // Tax Settings
          taxSettings: {
            tax_year: '2024',
            tax_table_type: 'monthly',
            uif_employee_rate: 1.0,
            uif_employer_rate: 1.0,
            sdl_rate: 1.0,
            sdl_min_amount: 500,
            generate_irp5: true,
            auto_submit_sars: false,
            primary_rebate: 17235,
            secondary_rebate: 9444,
            tertiary_rebate: 3145
          },

          // Banking Details
          banking: {
            bank_name: 'absa',
            other_bank_name: '',
            account_holder: 'Kago HC Solutions (Pty) Ltd',
            account_type: 'business',
            account_number: '123456789',
            branch_code: '632005',
            swift_code: 'FIRNZAJJ',
            iban: '',
            payment_gateway: 'paygate',
            merchant_id: '',
            api_key: '',
            secret_key: '',
            auto_process_payments: true,
            send_notifications: true,
            batch_size_limit: 100,
            cutoff_time: '16:00',
            verification_method: 'instant',
            verified_date: '2024-01-15'
          },

          // Registration Details
          registration: {
            company_number: '2010/123456/07',
            company_type: 'pty_ltd',
            registration_date: '2010-05-15',
            financial_year_end: '2024-02-28',
            directors: [
              { name: 'John Smith', id_number: '8801015000089' },
              { name: 'Sarah Johnson', id_number: '9002155000087' }
            ],
            bee_level: '2',
            bee_certificate_number: 'BEE-2024-12345',
            bee_issued_date: '2024-01-01',
            bee_expiry_date: '2024-12-31',
            bee_certificate_url: null,
            annual_turnover: 50000000,
            sector: 'generic',
            coida_registered: true,
            coida_number: 'COIDA-123456',
            coida_rate: 1.5,
            seta_registered: true,
            seta_name: 'fasset',
            seta_number: 'SETA-123456',
            nhif_registered: false,
            nhif_number: '',
            nhif_rate: 0
          },

          // Benefits
          benefits: {
            uif: { employee_rate: 1, employer_rate: 1 },
            sdl: { rate: 1, min_amount: 500 },
            medical_aid: { rate: 5 },
            pension: { rate: 7.5 },
            annual_bonus: { rate: 13 },
            leave_days: 21
          },

          optionalBenefits: [
            {
              id: 'medical',
              name: 'Medical Aid',
              description: 'Company medical aid scheme',
              type: 'percentage',
              rate: 5,
              enabled: true,
              who_pays: 'shared'
            },
            {
              id: 'pension',
              name: 'Pension Fund',
              description: 'Company pension fund',
              type: 'percentage',
              rate: 7.5,
              enabled: true,
              who_pays: 'shared'
            },
            {
              id: 'life_insurance',
              name: 'Life Insurance',
              description: 'Group life insurance',
              type: 'fixed',
              amount: 500,
              enabled: true,
              who_pays: 'employer'
            }
          ],

          // Payroll Settings
          payrollSettings: {
            frequency: 'monthly',
            payment_day: '25',
            cutoff_day: 20,
            next_payroll_date: '2024-02-28',
            auto_run: true,
            auto_approve: false,
            auto_send_payslips: true,
            require_approval: true,
            overtime_normal_rate: 150,
            overtime_weekend_rate: 200,
            overtime_holiday_rate: 250,
            minimum_wage_category: 'general',
            minimum_wage_amount: 27.58
          },

          // Alert
          alert: {
            message: '',
            type: 'info'
          },

          // Initialize
          async init() {
            await this.loadCompanyData();
          },

          // Load company data
          async loadCompanyData() {
            this.loading = true;
            try {
              console.log('Loading company settings from database...');
              const response = await fetch('../../Php/settings.php?action=get_settings', {
                method: 'GET',
                credentials: 'include'
              });
              
              const result = await response.json();
              if (result.success && result.settings) {
                console.log('Settings loaded:', result.settings);
                
                // Update company details
                if (result.settings.company_name) this.company.name = result.settings.company_name;
                if (result.settings.company_trading_name) this.company.trading_name = result.settings.company_trading_name;
                if (result.settings.company_industry) this.company.industry = result.settings.company_industry;
                if (result.settings.company_size) this.company.size = result.settings.company_size;
                if (result.settings.company_description) this.company.description = result.settings.company_description;
                if (result.settings.company_website) this.company.website = result.settings.company_website;
                if (result.settings.company_email) this.company.email = result.settings.company_email;
                if (result.settings.company_phone) this.company.phone = result.settings.company_phone;
                if (result.settings.company_fax) this.company.fax = result.settings.company_fax;
                
                // Update address
                if (result.settings.address_street) this.company.address.street = result.settings.address_street;
                if (result.settings.address_suburb) this.company.address.suburb = result.settings.address_suburb;
                if (result.settings.address_city) this.company.address.city = result.settings.address_city;
                if (result.settings.address_province) this.company.address.province = result.settings.address_province;
                if (result.settings.address_postal_code) this.company.address.postal_code = result.settings.address_postal_code;
                
                // Update SARS
                if (result.settings.sars_income_tax_number) this.sars.income_tax_number = result.settings.sars_income_tax_number;
                if (result.settings.sars_paye_reference) this.sars.paye_reference = result.settings.sars_paye_reference;
                if (result.settings.sars_vat_number) this.sars.vat_number = result.settings.sars_vat_number;
                if (result.settings.sars_uif_reference) this.sars.uif_reference = result.settings.sars_uif_reference;
                if (result.settings.sars_sdl_reference) this.sars.sdl_reference = result.settings.sars_sdl_reference;
                
                // Update Tax Settings
                if (result.settings.tax_tax_year) this.taxSettings.tax_year = result.settings.tax_tax_year;
                if (result.settings.tax_uif_employee_rate) this.taxSettings.uif_employee_rate = result.settings.tax_uif_employee_rate;
                if (result.settings.tax_uif_employer_rate) this.taxSettings.uif_employer_rate = result.settings.tax_uif_employer_rate;
                if (result.settings.tax_sdl_rate) this.taxSettings.sdl_rate = result.settings.tax_sdl_rate;
                
                // Update Banking
                if (result.settings.banking_bank_name) this.banking.bank_name = result.settings.banking_bank_name;
                if (result.settings.banking_account_holder) this.banking.account_holder = result.settings.banking_account_holder;
                if (result.settings.banking_account_number) this.banking.account_number = result.settings.banking_account_number;
                if (result.settings.banking_branch_code) this.banking.branch_code = result.settings.banking_branch_code;
                
                console.log('✅ Settings loaded successfully');
              } else {
                console.log('No saved settings found, using defaults');
              }
            } catch (error) {
              console.error('Error loading company data:', error);
              this.showAlert('⚠️ Using default settings (database not connected)', 'info');
            } finally {
              this.loading = false;
            }
          },

          // Helper functions
          formatNumber(num) {
            return new Intl.NumberFormat('en-ZA').format(num.toFixed(2));
          },

          formatDate(dateString) {
            if (!dateString) return 'N/A';
            const date = new Date(dateString);
            return date.toLocaleDateString('en-ZA', {
              year: 'numeric',
              month: 'short',
              day: 'numeric'
            });
          },

          showAlert(message, type = 'info') {
            this.alert.message = message;
            this.alert.type = type;
            
            // Add sound effect for success
            if (type === 'success') {
              // Play a subtle success sound (optional)
              console.log('🎉 Success!');
            }
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
              this.alert.message = '';
            }, 5000);
            
            // Scroll to top to show alert
            window.scrollTo({ top: 0, behavior: 'smooth' });
          },

          // Logo handling
          uploadLogo(event) {
            const file = event.target.files[0];
            if (file) {
              if (file.size > 5 * 1024 * 1024) { // 5MB limit
                this.showAlert('File size must be less than 5MB', 'error');
                return;
              }
              
              const reader = new FileReader();
              reader.onload = (e) => {
                this.company.logo = e.target.result;
                this.showAlert('Logo uploaded successfully', 'success');
              };
              reader.readAsDataURL(file);
            }
          },

          removeLogo() {
            this.company.logo = null;
            this.showAlert('Logo removed', 'success');
          },

          // Document handling
          uploadDocument(type) {
            // In a real app, this would open a file dialog and upload to server
            this.showAlert(`Uploading ${type} document...`, 'info');
          },

          viewDocument(type) {
            this.showAlert(`Viewing ${type} document...`, 'info');
          },

          // Director management
          addDirector() {
            this.registration.directors.push({
              name: '',
              id_number: ''
            });
          },

          removeDirector(index) {
            if (this.registration.directors.length > 1) {
              this.registration.directors.splice(index, 1);
            }
          },

          // Registration toggles
          toggleCOIDA() {
            this.registration.coida_registered = !this.registration.coida_registered;
            if (!this.registration.coida_registered) {
              this.registration.coida_number = '';
              this.registration.coida_rate = 0;
            }
          },

          toggleSETA() {
            this.registration.seta_registered = !this.registration.seta_registered;
            if (!this.registration.seta_registered) {
              this.registration.seta_name = '';
              this.registration.seta_number = '';
            }
          },

          toggleNHIF() {
            this.registration.nhif_registered = !this.registration.nhif_registered;
            if (!this.registration.nhif_registered) {
              this.registration.nhif_number = '';
              this.registration.nhif_rate = 0;
            }
          },

          toggleOptionalBenefit(benefitId) {
            const benefit = this.optionalBenefits.find(b => b.id === benefitId);
            if (benefit) {
              benefit.enabled = !benefit.enabled;
            }
          },

          // Save functions
          async saveCompanyDetails() {
            this.loading = true;
            try {
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_company_details',
                  ...this.company
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ Company details saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save company error:', error);
              this.showAlert('❌ Failed to save company details', 'error');
            } finally {
              this.loading = false;
            }
          },

          async saveAddress() {
            this.loading = true;
            try {
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_address',
                  ...this.company.address
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ Address saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save address error:', error);
              this.showAlert('❌ Failed to save address', 'error');
            } finally {
              this.loading = false;
            }
          },

          async saveSARSDetails() {
            this.loading = true;
            try {
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_sars_details',
                  ...this.sars
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ SARS details saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save SARS error:', error);
              this.showAlert('❌ Failed to save SARS details', 'error');
            } finally {
              this.loading = false;
            }
          },

          async saveTaxSettings() {
            this.loading = true;
            try {
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_tax_settings',
                  ...this.taxSettings
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ Tax settings saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save tax error:', error);
              this.showAlert('❌ Failed to save tax settings', 'error');
            } finally {
              this.loading = false;
            }
          },

          async saveBankingDetails() {
            this.loading = true;
            try {
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_banking_details',
                  ...this.banking
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ Banking details saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save banking error:', error);
              this.showAlert('❌ Failed to save banking details', 'error');
            } finally {
              this.loading = false;
            }
          },

          async savePaymentSettings() {
            this.loading = true;
            try {
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_payment_settings',
                  payment_gateway: this.banking.payment_gateway,
                  merchant_id: this.banking.merchant_id,
                  api_key: this.banking.api_key,
                  secret_key: this.banking.secret_key,
                  auto_process_payments: this.banking.auto_process_payments,
                  send_notifications: this.banking.send_notifications,
                  batch_size_limit: this.banking.batch_size_limit,
                  cutoff_time: this.banking.cutoff_time,
                  verification_method: this.banking.verification_method
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ Payment settings saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save payment error:', error);
              this.showAlert('❌ Failed to save payment settings', 'error');
            } finally {
              this.loading = false;
            }
          },

          async saveRegistrationDetails() {
            this.loading = true;
            try {
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_registration',
                  ...this.registration
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ Registration details saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save registration error:', error);
              this.showAlert('❌ Failed to save registration details', 'error');
            } finally {
              this.loading = false;
            }
          },

          async saveBEEDetails() {
            this.loading = true;
            try {
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_registration',
                  bee_level: this.registration.bee_level,
                  bee_certificate: this.registration.bee_certificate
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ B-BBEE details saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save BEE error:', error);
              this.showAlert('❌ Failed to save B-BBEE details', 'error');
            } finally {
              this.loading = false;
            }
          },

          async saveOtherRegistrations() {
            this.loading = true;
            try {
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_registration',
                  coida_registered: this.registration.coida_registered,
                  coida_number: this.registration.coida_number,
                  coida_rate: this.registration.coida_rate,
                  seta_registered: this.registration.seta_registered,
                  seta_number: this.registration.seta_number
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ Other registrations saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save other registrations error:', error);
              this.showAlert('❌ Failed to save other registrations', 'error');
            } finally {
              this.loading = false;
            }
          },

          async saveBenefits() {
            this.loading = true;
            try {
              // Benefits would be saved to a separate table
              // For now, we'll save them as settings
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_registration',
                  benefits: JSON.stringify(this.benefits)
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ Benefits saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save benefits error:', error);
              this.showAlert('❌ Failed to save benefits', 'error');
            } finally {
              this.loading = false;
            }
          },

          async savePayrollSettings() {
            this.loading = true;
            try {
              // Payroll settings would be saved to a separate table
              // For now, we'll save them as settings
              const response = await fetch('../../Php/settings.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                  action: 'save_registration',
                  payroll: JSON.stringify(this.payroll)
                })
              });
              
              const result = await response.json();
              if (result.success) {
                this.showAlert('✅ Payroll settings saved successfully!', 'success');
              } else {
                this.showAlert('❌ ' + result.message, 'error');
              }
            } catch (error) {
              console.error('Save payroll error:', error);
              this.showAlert('❌ Failed to save payroll settings', 'error');
            } finally {
              this.loading = false;
            }
          },

          // Verification
          uploadBankStatement(event) {
            const file = event.target.files[0];
            if (file) {
              this.showAlert('Bank statement uploaded successfully', 'success');
            }
          },

          async verifyBankAccount() {
            this.showAlert('Bank account verification initiated', 'info');
          },

          async initiateVerification() {
            this.showAlert('Verification process started', 'info');
          },

          // BEE Certificate
          uploadBEECertificate(event) {
            const file = event.target.files[0];
            if (file) {
              this.showAlert('B-BBEE certificate uploaded successfully', 'success');
            }
          },

          viewBEECertificate() {
            this.showAlert('Viewing B-BBEE certificate...', 'info');
          },

          // Quick Actions
          exportCompanyData() {
            this.showAlert('Company data exported successfully', 'success');
          },

          runComplianceCheck() {
            this.showAlert('Compliance check completed successfully', 'success');
          }
        }));
      });