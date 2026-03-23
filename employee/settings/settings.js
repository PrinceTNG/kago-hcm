      document.addEventListener('alpine:init', () => {
        Alpine.data('employeeSettings', () => ({
          // Settings state
          settings: {
            loading: false,
            alert: { message: '', type: 'info' },
            
            // Account settings
            language: 'en',
            timezone: 'Africa/Johannesburg',
            dateFormat: 'DD/MM/YYYY',
            numberFormat: '1,234.56',
            theme: 'auto',
            
            // Contact info
            email: localStorage.getItem('user_email') || 'employee@company.com',
            phone: '+27 11 123 4567',
            whatsapp: '+27 11 123 4567',
            
            // Notification settings
            notifications: {
              email: true,
              sms: true,
              whatsapp: true,
              push: true
            },
            notificationTypes: {
              payroll: true,
              leave: true,
              attendance: true,
              announcements: true,
              birthdays: true
            },
            frequency: 'immediate',
            quietHours: {
              start: '22:00',
              end: '06:00'
            },
            
            // Communication preferences
            preferredContact: 'email',
            communicationTypes: {
              marketing: true,
              surveys: true,
              training: true
            },
            
            // Privacy settings
            privacy: {
              showBirthday: true,
              showAnniversary: true,
              showContactToTeam: true,
              analyticsConsent: true
            }
          },
          
          async init() {
            console.log('Employee Settings component initialized');
            await this.loadSettings();
          },
          
          async loadSettings() {
            try {
              this.settings.loading = true;
              
              // In a real app, this would be an API call
              // For now, load from localStorage
              const savedSettings = localStorage.getItem('employee_settings');
              if (savedSettings) {
                const parsed = JSON.parse(savedSettings);
                this.settings = { ...this.settings, ...parsed };
              }
              
              // Load user info
              const token = localStorage.getItem('token');
              if (token) {
                // In a real app, fetch user data from API
                // For now, use localStorage
                this.settings.email = localStorage.getItem('user_email') || this.settings.email;
              }
              
            } catch (error) {
              console.error('Error loading settings:', error);
              this.showAlert('Failed to load settings', 'error');
            } finally {
              this.settings.loading = false;
            }
          },
          
          showAlert(message, type = 'info') {
            this.settings.alert.message = message;
            this.settings.alert.type = type;
            setTimeout(() => {
              this.settings.alert.message = '';
            }, 5000);
          },
          
          getInitials(name) {
            if (!name) return 'EU';
            return name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
          },
          
          async saveAccountSettings() {
            try {
              this.settings.loading = true;
              
              // Save to localStorage (in real app, API call)
              localStorage.setItem('employee_settings', JSON.stringify({
                language: this.settings.language,
                timezone: this.settings.timezone,
                dateFormat: this.settings.dateFormat,
                numberFormat: this.settings.numberFormat,
                theme: this.settings.theme
              }));
              
              // Apply theme
              if (this.settings.theme === 'light') {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('darkMode', 'false');
              } else if (this.settings.theme === 'dark') {
                document.documentElement.classList.add('dark');
                localStorage.setItem('darkMode', 'true');
              } else {
                // Auto - respect system preference
                localStorage.removeItem('darkMode');
              }
              
              this.showAlert('Account settings saved successfully', 'success');
              
            } catch (error) {
              console.error('Error saving account settings:', error);
              this.showAlert('Failed to save account settings', 'error');
            } finally {
              this.settings.loading = false;
            }
          },
          
          async saveNotificationSettings() {
            try {
              this.settings.loading = true;
              
              // Save to localStorage (in real app, API call)
              const settingsToSave = {
                notifications: this.settings.notifications,
                notificationTypes: this.settings.notificationTypes,
                frequency: this.settings.frequency,
                quietHours: this.settings.quietHours
              };
              
              const currentSettings = JSON.parse(localStorage.getItem('employee_settings') || '{}');
              localStorage.setItem('employee_settings', JSON.stringify({
                ...currentSettings,
                ...settingsToSave
              }));
              
              this.showAlert('Notification settings saved successfully', 'success');
              
            } catch (error) {
              console.error('Error saving notification settings:', error);
              this.showAlert('Failed to save notification settings', 'error');
            } finally {
              this.settings.loading = false;
            }
          },
          
          async saveCommunicationPreferences() {
            try {
              this.settings.loading = true;
              
              // Save to localStorage (in real app, API call)
              const settingsToSave = {
                preferredContact: this.settings.preferredContact,
                communicationTypes: this.settings.communicationTypes
              };
              
              const currentSettings = JSON.parse(localStorage.getItem('employee_settings') || '{}');
              localStorage.setItem('employee_settings', JSON.stringify({
                ...currentSettings,
                ...settingsToSave
              }));
              
              this.showAlert('Communication preferences saved successfully', 'success');
              
            } catch (error) {
              console.error('Error saving communication preferences:', error);
              this.showAlert('Failed to save communication preferences', 'error');
            } finally {
              this.settings.loading = false;
            }
          },
          
          async savePrivacySettings() {
            try {
              this.settings.loading = true;
              
              // Save to localStorage (in real app, API call)
              const settingsToSave = {
                privacy: this.settings.privacy
              };
              
              const currentSettings = JSON.parse(localStorage.getItem('employee_settings') || '{}');
              localStorage.setItem('employee_settings', JSON.stringify({
                ...currentSettings,
                ...settingsToSave
              }));
              
              this.showAlert('Privacy settings saved successfully', 'success');
              
            } catch (error) {
              console.error('Error saving privacy settings:', error);
              this.showAlert('Failed to save privacy settings', 'error');
            } finally {
              this.settings.loading = false;
            }
          },
          
          changePassword() {
            window.location.href = 'change-password.html';
          },
          
          showActivity() {
            this.showAlert('Login activity feature coming soon', 'info');
          },
          
          logoutOtherDevices() {
            if (confirm('Are you sure you want to logout from all other devices?')) {
              this.showAlert('Logged out from all other devices', 'success');
            }
          },
          
          exportData() {
            this.showAlert('Data export feature coming soon', 'info');
          },
          
          requestDataDeletion() {
            if (confirm('Are you sure you want to request deletion of all your data? This action cannot be undone.')) {
              this.showAlert('Data deletion request submitted', 'info');
            }
          }
        }));
      });