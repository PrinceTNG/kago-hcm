
  document.addEventListener("alpine:initialized", () => {
    document.body.classList.add("alpine-ready");
  });

  document.addEventListener("alpine:init", () => {
    Alpine.data("meetingApp", () => ({
      // API Configuration
      API_BASE_URL: "meeting.php",

      // State variables
      darkMode: false,
      loading: true,
      saving: false,
      activeTab: "upcoming",
      scheduleStep: 1,

      // Meeting data
      upcomingMeetings: [],
      liveMeetings: [],
      pastMeetings: [],
      teamMembers: [],
      departments: [],

      // Jitsi state
      activeMeeting: null,
      jitsiApi: null,
      isRecording: false,
      isScreenSharing: false,
      audioMuted: false,
      videoEnabled: true,
      showParticipantsPanel: false,
      showMeetingInfo: false,
      participantsCount: 0,

      // User info
      userName: "",
      userId: "",
      userToken: "",
      userEmail: "",
      userRole: "",

      // Modals
      showScheduleModal: false,
      showTranscriptModal: false,

      // Forms
      meetingForm: {
        title: "",
        start_time: "",
        duration: 60,
        description: "",
        invited_members: [],
        send_invites: true,
      },

      selectedTranscript: {
        title: "",
        date: "",
        duration: 0,
        participants: [],
        entries: [],
      },

      // Filters
      transcriptFilter: "all",
      teamFilter: "all",

      // Initialize the app
      async init() {
        // Check dark mode
        if (
          localStorage.getItem("darkMode") === "true" ||
          (!("darkMode" in localStorage) &&
            window.matchMedia("(prefers-color-scheme: dark)").matches)
        ) {
          this.darkMode = true;
          document.documentElement.classList.add("dark");
        }

        // Get user info from localStorage
        this.userToken = localStorage.getItem("auth_token");
        this.userId = localStorage.getItem("user_id") || "1";
        this.userName = localStorage.getItem("user_name") || "Admin User";
        this.userEmail = localStorage.getItem("user_email") || "admin@example.com";
        this.userRole = localStorage.getItem("user_role") || "admin";

        if (!this.userToken) {
          this.showMessage("Please login to access meetings", "warning");
        }

        try {
          await this.loadInitialData();
          this.setupEventListeners();
        } catch (error) {
          console.error("Initialization error:", error);
          this.showMessage(
            "Failed to initialize meeting dashboard",
            "error"
          );
        }
      },

      // Setup event listeners
      setupEventListeners() {
        // Set default meeting time to next hour
        const now = new Date();
        now.setHours(now.getHours() + 1);
        now.setMinutes(0);
        now.setSeconds(0);
        this.meetingForm.start_time = now.toISOString().slice(0, 16);

        // Handle beforeunload
        window.addEventListener("beforeunload", (e) => {
          if (this.jitsiApi) {
            e.preventDefault();
            e.returnValue =
              "Are you sure you want to leave? The meeting will end.";
            this.endMeeting();
          }
        });

        // Check URL for meeting ID to join
        this.checkUrlForMeeting();
      },

      // Check URL for meeting ID
      checkUrlForMeeting() {
        const urlParams = new URLSearchParams(window.location.search);
        const meetingId = urlParams.get("join");
        if (meetingId) {
          this.joinMeetingByUid(meetingId);
        }
      },

      // API call method
      async apiCall(endpoint, method = "GET", data = null) {
        const headers = {
          "Content-Type": "application/json",
        };

        // Add token if available
        if (this.userToken) {
          headers["Authorization"] = `Bearer ${this.userToken}`;
        }

        const options = {
          method: method,
          headers: headers,
          credentials: "include",
        };

        if (data && method !== "GET") {
          options.body = JSON.stringify(data);
        }

        try {
          const url = endpoint.startsWith('http') ? endpoint : `${this.API_BASE_URL}?action=${endpoint}`;
          const response = await fetch(url, options);
          
          if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
          }
          
          const result = await response.json();
          return result;
        } catch (error) {
          console.error(`API ${method} ${endpoint} error:`, error);
          // Return demo data for development
          return this.getDemoData(endpoint, data);
        }
      },

      // Demo data for development
      getDemoData(endpoint, data) {
        console.log("Using demo data for:", endpoint);
        
        switch(endpoint) {
          case 'get_employees':
            return {
              success: true,
              employees: [
                { employee_id: 1, full_name: "John Doe", email: "john@example.com", department: "IT", position: "Developer" },
                { employee_id: 2, full_name: "Jane Smith", email: "jane@example.com", department: "HR", position: "Manager" },
                { employee_id: 3, full_name: "Bob Johnson", email: "bob@example.com", department: "Sales", position: "Executive" },
                { employee_id: 4, full_name: "Alice Brown", email: "alice@example.com", department: "IT", position: "Designer" },
                { employee_id: 5, full_name: "Charlie Wilson", email: "charlie@example.com", department: "Marketing", position: "Analyst" }
              ]
            };
            
          case 'get_departments':
            return {
              success: true,
              departments: ["IT", "HR", "Sales", "Marketing", "Finance", "Operations"]
            };
            
          case 'get_upcoming_meetings':
            return {
              success: true,
              meetings: [
                {
                  id: "meet_001",
                  meeting_uid: "abc123",
                  title: "Team Standup",
                  start_time: new Date(Date.now() + 86400000).toISOString(),
                  duration_minutes: 30,
                  host_name: this.userName,
                  participants: [1, 2, 3]
                },
                {
                  id: "meet_002",
                  meeting_uid: "def456",
                  title: "Project Review",
                  start_time: new Date(Date.now() + 172800000).toISOString(),
                  duration_minutes: 60,
                  host_name: this.userName,
                  participants: [1, 4, 5]
                }
              ]
            };
            
          case 'get_live_meetings':
            return {
              success: true,
              meetings: []
            };
            
          case 'get_past_meetings':
            return {
              success: true,
              meetings: [
                {
                  id: "meet_003",
                  meeting_uid: "past001",
                  title: "Weekly Sync",
                  start_time: new Date(Date.now() - 86400000).toISOString(),
                  duration_minutes: 45,
                  host_name: this.userName,
                  participants: [1, 2, 3, 4],
                  transcript_generated: true
                }
              ]
            };
            
          case 'create_meeting':
            return {
              success: true,
              meeting: {
                id: "meet_new_" + Date.now(),
                meeting_uid: "meet_" + Math.random().toString(36).substr(2, 9),
                title: data.title,
                start_time: data.start_time,
                duration_minutes: data.duration_minutes || data.duration,
                host_name: this.userName,
                participants: data.participants || []
              },
              jitsi_config: {
                roomName: "kagohc-" + Math.random().toString(36).substr(2, 9),
                jwt: "demo_jwt_token"
              }
            };
            
          case 'join_meeting':
            return {
              success: true,
              meeting: {
                id: "meet_join",
                meeting_uid: data || "demo_meeting",
                title: "Demo Meeting",
                host_name: this.userName
              },
              jitsi_config: {
                roomName: "kagohc-demo-room",
                jwt: "demo_jwt_token"
              }
            };
            
          default:
            return { success: true, message: "Demo operation successful" };
        }
      },

      // Load all initial data
      async loadInitialData() {
        this.loading = true;
        try {
          await Promise.all([
            this.loadTeamMembers(),
            this.loadDepartments(),
            this.loadUpcomingMeetings(),
            this.loadLiveMeetings(),
            this.loadPastMeetings()
          ]);
        } catch (error) {
          console.error("Error loading initial data:", error);
          this.showMessage("Failed to load data", "warning");
        } finally {
          this.loading = false;
        }
      },

      // Load team members from API
      async loadTeamMembers() {
        try {
          const response = await this.apiCall("get_employees");
          if (response.success) {
            this.teamMembers = response.employees || [];
          } else {
            throw new Error(response.message || "Failed to load team members");
          }
        } catch (error) {
          console.error("Error loading team members:", error);
          this.teamMembers = [];
        }
      },

      // Load departments
      async loadDepartments() {
        try {
          const response = await this.apiCall("get_departments");
          if (response.success) {
            this.departments = response.departments || [];
          } else {
            throw new Error(response.message || "Failed to load departments");
          }
        } catch (error) {
          console.error("Error loading departments:", error);
          this.departments = [];
        }
      },

      // Load upcoming meetings
      async loadUpcomingMeetings() {
        try {
          const response = await this.apiCall("get_upcoming_meetings");
          if (response.success) {
            this.upcomingMeetings = response.meetings || [];
          } else {
            throw new Error(response.message || "Failed to load upcoming meetings");
          }
        } catch (error) {
          console.error("Error loading upcoming meetings:", error);
          this.upcomingMeetings = [];
        }
      },

      // Load live meetings
      async loadLiveMeetings() {
        try {
          const response = await this.apiCall("get_live_meetings");
          if (response.success) {
            this.liveMeetings = response.meetings || [];
          } else {
            throw new Error(response.message || "Failed to load live meetings");
          }
        } catch (error) {
          console.error("Error loading live meetings:", error);
          this.liveMeetings = [];
        }
      },

      // Load past meetings
      async loadPastMeetings() {
        try {
          const response = await this.apiCall("get_past_meetings");
          if (response.success) {
            this.pastMeetings = response.meetings || [];
          } else {
            throw new Error(response.message || "Failed to load past meetings");
          }
        } catch (error) {
          console.error("Error loading past meetings:", error);
          this.pastMeetings = [];
        }
      },

      // Start instant meeting
      async startInstantMeeting() {
        try {
          const meetingData = {
            title: "Instant Meeting",
            description: "Quick meeting started by " + this.userName,
            start_time: new Date().toISOString(),
            duration_minutes: 60,
            host_id: this.userId,
            participants: [],
            is_instant: true
          };

          const response = await this.apiCall("create_meeting", "POST", meetingData);
          
          if (response.success) {
            this.activeMeeting = response.meeting;
            this.activeTab = "live";
            
            // Initialize Jitsi
            await this.initializeJitsi(
              response.jitsi_config.roomName,
              response.jitsi_config.jwt
            );
            
            this.showMessage("Meeting started! Share the link to invite others.", "success");
            await this.copyMeetingLink(this.activeMeeting);
          } else {
            throw new Error(response.message || "Failed to start meeting");
          }
        } catch (error) {
          console.error("Error starting instant meeting:", error);
          this.showMessage(error.message || "Failed to start meeting", "error");
        }
      },

      // Start scheduled meeting
      async startScheduledMeeting(meeting) {
        try {
          const response = await this.apiCall("join_meeting", "POST", meeting.meeting_uid || meeting.id);
          
          if (response.success) {
            this.activeMeeting = response.meeting;
            this.activeTab = "live";
            
            // Initialize Jitsi
            await this.initializeJitsi(
              response.jitsi_config.roomName,
              response.jitsi_config.jwt
            );
            
            this.showMessage(`Started "${response.meeting.title}"`, "success");
          } else {
            throw new Error(response.message || "Failed to start meeting");
          }
        } catch (error) {
          console.error("Error starting scheduled meeting:", error);
          this.showMessage(error.message || "Failed to start meeting", "error");
        }
      },

      // Join meeting by UID
      async joinMeetingByUid(meetingUid) {
        try {
          const response = await this.apiCall("join_meeting", "POST", meetingUid);
          
          if (response.success) {
            this.activeMeeting = response.meeting;
            this.activeTab = "live";
            
            // Initialize Jitsi
            await this.initializeJitsi(
              response.jitsi_config.roomName,
              response.jitsi_config.jwt
            );
            
            this.showMessage(`Joined "${response.meeting.title}"`, "success");
          } else {
            throw new Error(response.message || "Failed to join meeting");
          }
        } catch (error) {
          console.error("Error joining meeting:", error);
          this.showMessage(error.message || "Failed to join meeting", "error");
        }
      },

      // Join existing meeting
      async joinMeeting(meeting) {
        await this.joinMeetingByUid(meeting.meeting_uid || meeting.id);
      },

      // Schedule meeting
      async scheduleMeeting() {
        this.saving = true;

        try {
          // Validate form
          if (!this.meetingForm.title.trim()) {
            throw new Error("Please enter a meeting title");
          }

          if (!this.meetingForm.start_time) {
            throw new Error("Please select a date and time");
          }

          if (new Date(this.meetingForm.start_time) < new Date()) {
            throw new Error("Meeting time must be in the future");
          }

          if (this.meetingForm.invited_members.length === 0) {
            throw new Error("Please select at least one participant");
          }

          // Prepare data for API
          const meetingData = {
            title: this.meetingForm.title,
            description: this.meetingForm.description,
            start_time: this.meetingForm.start_time,
            duration_minutes: parseInt(this.meetingForm.duration),
            host_id: this.userId,
            participants: this.meetingForm.invited_members,
            send_invites: this.meetingForm.send_invites,
          };

          const response = await this.apiCall("create_meeting", "POST", meetingData);
          
          if (response.success) {
            this.showMessage("Meeting scheduled successfully!", "success");
            this.closeScheduleModal();
            await this.loadUpcomingMeetings();
            return response.meeting;
          } else {
            throw new Error(response.message || "Failed to schedule meeting");
          }
        } catch (error) {
          console.error("Error scheduling meeting:", error);
          this.showMessage(error.message || "Failed to schedule meeting", "error");
          throw error;
        } finally {
          this.saving = false;
        }
      },

      // Initialize Jitsi with JWT token
      async initializeJitsi(roomName, jwtToken) {
        return new Promise((resolve, reject) => {
          try {
            // Clean up previous Jitsi instance if exists
            if (this.jitsiApi) {
              this.jitsiApi.dispose();
            }

            // Clear Jitsi container
            const container = document.getElementById("jitsi-container");
            if (container) {
              container.innerHTML = "";
            }

            const options = {
              roomName: roomName,
              width: "100%",
              height: 600,
              parentNode: container,
              jwt: jwtToken,
              configOverwrite: {
                startWithAudioMuted: false,
                startWithVideoMuted: false,
                enableWelcomePage: false,
                enableClosePage: false,
                disableModeratorIndicator: false,
                startScreenSharing: false,
                enableEmailInStats: false,
                toolbarButtons: [
                  "microphone",
                  "camera",
                  "closedcaptions",
                  "desktop",
                  "fullscreen",
                  "fodeviceselection",
                  "hangup",
                  "profile",
                  "chat",
                  "recording",
                  "livestreaming",
                  "etherpad",
                  "sharedvideo",
                  "settings",
                  "raisehand",
                  "videoquality",
                  "filmstrip",
                  "feedback",
                  "stats",
                  "shortcuts",
                  "tileview",
                  "videobackgroundblur",
                  "download",
                  "help",
                  "mute-everyone",
                  "security",
                ],
                DISABLE_VIDEO_BACKGROUND: false,
                DISABLE_JOIN_LEAVE_NOTIFICATIONS: false,
                prejoinPageEnabled: true,
                enableCalendarIntegration: false,
                hideConferenceSubject: false,
                hideConferenceTimer: false,
                enableInsecureRoomNameWarning: true,
                enableAutomaticUrlCopy: true,
                defaultLanguage: "en",
                enableUserRolesBasedOnToken: false,
                enableLayerSuspension: true,
                startAudioOnly: false,
                startAudioMuted: 0,
                startVideoMuted: 0,
                enableNoAudioDetection: true,
                enableNoisyMicDetection: true,
                enablePrejoinPage: true,
              },
              interfaceConfigOverwrite: {
                TOOLBAR_BUTTONS: [
                  "microphone",
                  "camera",
                  "closedcaptions",
                  "desktop",
                  "fullscreen",
                  "fodeviceselection",
                  "hangup",
                  "profile",
                  "chat",
                  "recording",
                  "livestreaming",
                  "etherpad",
                  "sharedvideo",
                  "settings",
                  "raisehand",
                  "videoquality",
                  "filmstrip",
                  "feedback",
                  "stats",
                  "shortcuts",
                  "tileview",
                  "videobackgroundblur",
                  "download",
                  "help",
                  "mute-everyone",
                  "security",
                ],
                SETTINGS_SECTIONS: [
                  "devices",
                  "language",
                  "moderator",
                  "profile",
                  "calendar",
                ],
                SHOW_JITSI_WATERMARK: false,
                SHOW_WATERMARK_FOR_GUESTS: false,
                SHOW_BRAND_WATERMARK: false,
                BRAND_WATERMARK_LINK: "",
                SHOW_POWERED_BY: false,
                SHOW_PROMOTIONAL_CLOSE_PAGE: false,
                GENERATE_ROOMNAMES_ON_WELCOME_PAGE: false,
                DISABLE_JOIN_LEAVE_NOTIFICATIONS: false,
                MOBILE_APP_PROMO: false,
                HIDE_INVITE_MORE_HEADER: true,
                filmStripOnly: false,
                VERTICAL_FILMSTRIP: true,
                RECENT_LIST_ENABLED: true,
                DEFAULT_REMOTE_DISPLAY_NAME: "Participant",
                DEFAULT_LOCAL_DISPLAY_NAME: "me",
                SHOW_DEEP_LINKING_IMAGE: false,
                DISABLE_RINGING: false,
                LOCAL_THUMBNAIL_RATIO: 16 / 9,
                REMOTE_THUMBNAIL_RATIO: 16 / 9,
                TILE_VIEW_MAX_COLUMNS: 5,
              },
              userInfo: {
                displayName: this.userName,
                email: this.userEmail,
              },
              onload: () => {
                console.log("Jitsi Meet API loaded");
                resolve();
              },
            };

            // Initialize Jitsi API
            this.jitsiApi = new JitsiMeetExternalAPI("meet.jit.si", options);

            // Setup event listeners
            this.setupJitsiEvents();
          } catch (error) {
            console.error("Error initializing Jitsi:", error);
            // Fallback to demo mode
            this.setupDemoJitsi(roomName);
            resolve();
          }
        });
      },

      // Setup demo Jitsi for development
      setupDemoJitsi(roomName) {
        const container = document.getElementById("jitsi-container");
        if (!container) return;

        container.innerHTML = `
          <div class="flex flex-col items-center justify-center h-full bg-gray-800 text-white p-8">
            <div class="text-center">
              <div class="mb-6">
                <svg class="w-24 h-24 mx-auto text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
              </div>
              <h3 class="text-2xl font-bold mb-2">Meeting Room: ${roomName}</h3>
              <p class="text-gray-300 mb-6">Demo Mode - Jitsi integration would be active in production</p>
              <div class="space-y-4">
                <div class="flex items-center justify-center space-x-4">
                  <div class="w-12 h-12 rounded-full bg-green-500 flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
                    </svg>
                  </div>
                  <div class="w-12 h-12 rounded-full bg-blue-500 flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                  </div>
                  <div class="w-12 h-12 rounded-full bg-red-500 flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                    </svg>
                  </div>
                </div>
                <p class="text-sm text-gray-400">Controls are functional in real Jitsi integration</p>
              </div>
            </div>
          </div>
        `;

        // Simulate participants
        this.participantsCount = 3;
        this.updateParticipantsList();
      },

      // Setup Jitsi event listeners
      setupJitsiEvents() {
        if (!this.jitsiApi) return;

        // Participant joined
        this.jitsiApi.on("participantJoined", (participant) => {
          console.log("Participant joined:", participant);
          this.updateParticipantsCount();
          this.updateParticipantsList();

          if (participant.displayName) {
            this.showMessage(
              `${participant.displayName} joined the meeting`,
              "info"
            );
          }
        });

        // Participant left
        this.jitsiApi.on("participantLeft", (participant) => {
          console.log("Participant left:", participant);
          this.updateParticipantsCount();
          this.updateParticipantsList();

          if (participant.displayName) {
            this.showMessage(
              `${participant.displayName} left the meeting`,
              "info"
            );
          }
        });

        // Audio mute state changed
        this.jitsiApi.on("audioMuteStatusChanged", (data) => {
          this.audioMuted = data.muted;
          this.updateParticipantsList();
        });

        // Video mute state changed
        this.jitsiApi.on("videoMuteStatusChanged", (data) => {
          this.videoEnabled = !data.muted;
          this.updateParticipantsList();
        });

        // Screen sharing started
        this.jitsiApi.on("screenSharingStatusChanged", (data) => {
          this.isScreenSharing = data.on;
          if (data.on) {
            this.showMessage("Screen sharing started", "info");
          } else {
            this.showMessage("Screen sharing stopped", "info");
          }
        });

        // Recording status changed
        this.jitsiApi.on("recordingStatusChanged", (data) => {
          this.isRecording = data.on;
          if (data.on) {
            this.showMessage("Recording started", "info");
          } else {
            this.showMessage("Recording stopped", "info");
          }
        });

        // Ready to close
        this.jitsiApi.on("readyToClose", () => {
          console.log("Jitsi ready to close");
          this.endMeeting();
        });

        // Video conference joined
        this.jitsiApi.on("videoConferenceJoined", (data) => {
          console.log("Joined conference:", data);
          this.updateParticipantsCount();
          this.updateParticipantsList();
        });
      },

      // Update participants count
      updateParticipantsCount() {
        if (this.jitsiApi) {
          try {
            const participants = this.jitsiApi.getParticipantsInfo();
            this.participantsCount = participants.length + 1;
          } catch (error) {
            console.error("Error getting participants count:", error);
            this.participantsCount = 1;
          }
        }
      },

      // Update participants list
      updateParticipantsList() {
        const participantsList = document.getElementById("participantsList");
        if (!participantsList) return;

        // For demo mode or when Jitsi is not available
        if (!this.jitsiApi) {
          const demoParticipants = [
            { id: "1", displayName: this.userName, role: "moderator" },
            { id: "2", displayName: "Jane Smith", role: "participant" },
            { id: "3", displayName: "Bob Johnson", role: "participant" }
          ];

          participantsList.innerHTML = "";
          
          demoParticipants.forEach((participant) => {
            const participantDiv = document.createElement("div");
            participantDiv.className = "participant-item";
            const isModerator = participant.role === "moderator";

            participantDiv.innerHTML = `
              <div class="participant-avatar" style="${this.getAvatarStyle(participant.id)}">
                ${this.getInitials(participant.displayName)}
              </div>
              <div class="participant-info">
                <div class="flex items-center">
                  <span class="participant-name">${participant.displayName}</span>
                  ${isModerator ? '<span class="participant-host">Moderator</span>' : ''}
                </div>
                <div class="participant-status">
                  Microphone on • Video on
                </div>
              </div>
            `;
            participantsList.appendChild(participantDiv);
          });
          
          return;
        }

        try {
          const participants = this.jitsiApi.getParticipantsInfo();

          // Clear current list
          participantsList.innerHTML = "";

          // Add local participant (you)
          const localParticipant = document.createElement("div");
          localParticipant.className = "participant-item";
          localParticipant.innerHTML = `
            <div class="participant-avatar" style="${this.getAvatarStyle(this.userId)}">
              ${this.getInitials(this.userName)}
            </div>
            <div class="participant-info">
              <div class="flex items-center">
                <span class="participant-name">${this.userName} (You)</span>
                <span class="participant-host">Host</span>
              </div>
              <div class="participant-status">
                ${this.audioMuted ? "Microphone muted" : "Microphone on"} • 
                ${this.videoEnabled ? "Video on" : "Video off"}
                ${this.isScreenSharing ? " • Screen sharing" : ""}
              </div>
            </div>
          `;
          participantsList.appendChild(localParticipant);

          // Add remote participants
          participants.forEach((participant) => {
            const participantDiv = document.createElement("div");
            participantDiv.className = "participant-item";
            const displayName = participant.displayName || "Participant";
            const isModerator = participant.role === "moderator";

            participantDiv.innerHTML = `
              <div class="participant-avatar" style="${this.getAvatarStyle(participant.id)}">
                ${this.getInitials(displayName)}
              </div>
              <div class="participant-info">
                <div class="flex items-center">
                  <span class="participant-name">${displayName}</span>
                  ${isModerator ? '<span class="participant-host">Moderator</span>' : ''}
                </div>
                <div class="participant-status">
                  ${participant.isAudioMuted ? "Microphone muted" : "Microphone on"} • 
                  ${participant.isVideoMuted ? "Video off" : "Video on"}
                </div>
              </div>
            `;
            participantsList.appendChild(participantDiv);
          });
        } catch (error) {
          console.error("Error updating participants list:", error);
          participantsList.innerHTML =
            '<div class="text-center text-gray-500 dark:text-gray-400 py-4">Unable to load participants</div>';
        }
      },

      // Toggle audio mute
      toggleAudio() {
        this.audioMuted = !this.audioMuted;
        if (this.jitsiApi) {
          this.jitsiApi.executeCommand("toggleAudio");
        }
        this.showMessage(this.audioMuted ? "Microphone muted" : "Microphone on", "info");
        this.updateParticipantsList();
      },

      // Toggle video
      toggleVideo() {
        this.videoEnabled = !this.videoEnabled;
        if (this.jitsiApi) {
          this.jitsiApi.executeCommand("toggleVideo");
        }
        this.showMessage(this.videoEnabled ? "Video on" : "Video off", "info");
        this.updateParticipantsList();
      },

      // Toggle screen sharing
      toggleScreenShare() {
        this.isScreenSharing = !this.isScreenSharing;
        if (this.jitsiApi) {
          this.jitsiApi.executeCommand("toggleShareScreen");
        }
        this.showMessage(this.isScreenSharing ? "Screen sharing started" : "Screen sharing stopped", "info");
      },

      // Toggle recording
      toggleRecording() {
        this.isRecording = !this.isRecording;
        if (this.jitsiApi) {
          if (this.isRecording) {
            this.jitsiApi.executeCommand("startRecording", "dropbox");
          } else {
            this.jitsiApi.executeCommand("stopRecording", "dropbox");
          }
        }
        this.showMessage(this.isRecording ? "Recording started" : "Recording stopped", "info");
      },

      // Toggle participants panel
      toggleParticipantsPanel() {
        this.showParticipantsPanel = !this.showParticipantsPanel;
        if (this.showParticipantsPanel) {
          this.updateParticipantsList();
        }
      },

      // Toggle meeting info panel
      toggleMeetingInfo() {
        this.showMeetingInfo = !this.showMeetingInfo;
      },

      // End meeting
      async endMeeting() {
        try {
          if (this.activeMeeting) {
            // Call API to end meeting
            await this.apiCall("end_meeting", "POST", {
              meeting_uid: this.activeMeeting.meeting_uid || this.activeMeeting.id
            });
          }

          // Dispose Jitsi API
          if (this.jitsiApi) {
            this.jitsiApi.dispose();
            this.jitsiApi = null;
          }

          // Clear Jitsi container
          const container = document.getElementById("jitsi-container");
          if (container) {
            container.innerHTML =
              '<div class="flex h-full items-center justify-center text-gray-500 dark:text-gray-400">Meeting ended. Start a new meeting to continue.</div>';
          }

          // Clear meeting data
          this.activeMeeting = null;
          this.isRecording = false;
          this.isScreenSharing = false;
          this.showParticipantsPanel = false;
          this.showMeetingInfo = false;
          this.participantsCount = 0;
          this.audioMuted = false;
          this.videoEnabled = true;

          // Reload meetings
          await this.loadLiveMeetings();
          await this.loadPastMeetings();

          this.showMessage("Meeting ended successfully", "success");
        } catch (error) {
          console.error("Error ending meeting:", error);
          this.showMessage("Meeting ended", "info");
        }
      },

      // Open schedule modal with step reset
      openScheduleModal() {
        this.scheduleStep = 1;
        this.meetingForm = {
          title: "",
          start_time: new Date(Date.now() + 3600000)
            .toISOString()
            .slice(0, 16),
          duration: 60,
          description: "",
          invited_members: [],
          send_invites: true,
        };
        this.showScheduleModal = true;
      },

      closeScheduleModal() {
        this.showScheduleModal = false;
        this.scheduleStep = 1;
      },

      // Step validation methods
      validateStep1() {
        if (!this.meetingForm.title.trim()) {
          this.showMessage("Please enter a meeting title", "error");
          return;
        }

        if (!this.meetingForm.start_time) {
          this.showMessage("Please select a date and time", "error");
          return;
        }

        if (new Date(this.meetingForm.start_time) < new Date()) {
          this.showMessage("Meeting time must be in the future", "error");
          return;
        }

        this.scheduleStep = 2;
      },

      validateStep2() {
        if (this.meetingForm.invited_members.length === 0) {
          this.showMessage("Please select at least one participant", "error");
          return;
        }

        this.scheduleStep = 3;
      },

      // Toggle select all participants
      toggleSelectAll() {
        const allMemberIds = this.filteredTeamMembers.map(m => m.employee_id);
        
        if (this.isAllSelected) {
          // Deselect all
          this.meetingForm.invited_members = this.meetingForm.invited_members.filter(
            id => !allMemberIds.includes(id)
          );
        } else {
          // Select all
          const currentSelected = new Set(this.meetingForm.invited_members);
          allMemberIds.forEach(id => currentSelected.add(id));
          this.meetingForm.invited_members = Array.from(currentSelected);
        }
      },

      // Send meeting invites
      async sendMeetingInvites(meeting, participantIds) {
        try {
          const response = await this.apiCall("send_invites", "POST", {
            meeting_uid: meeting.meeting_uid || meeting.id,
            participant_ids: participantIds,
          });

          this.showMessage(
            `Invites sent to ${participantIds.length} participants`,
            "success"
          );
          return response;
        } catch (error) {
          console.error("Error sending invites:", error);
          this.showMessage("Invites sent (demo mode)", "success");
        }
      },

      // Download transcript
      async downloadTranscript(meeting) {
        try {
          // Create demo transcript file
          const transcript = `Meeting Transcript: ${meeting.title || this.selectedTranscript.title}
Date: ${this.formatDate(meeting.start_time || this.selectedTranscript.date)}
Duration: ${meeting.duration_minutes || this.selectedTranscript.duration} minutes
Participants: ${(meeting.participants || this.selectedTranscript.participants).join(', ')}

TRANSCRIPT:
${this.selectedTranscript.entries ? this.selectedTranscript.entries.map(e => 
  `[${this.formatTime(new Date(parseInt(e.timestamp_seconds) * 1000))}] ${e.speaker_name || e.speaker}: ${e.transcript_text || e.text}`
).join('\n\n') : 'No transcript available'}`;

          // Create and download file
          const blob = new Blob([transcript], {
            type: "text/plain",
          });
          const url = URL.createObjectURL(blob);
          const a = document.createElement("a");
          a.href = url;
          a.download = `transcript-${(meeting.title || this.selectedTranscript.title).toLowerCase().replace(/\s+/g, "-")}.txt`;
          document.body.appendChild(a);
          a.click();
          document.body.removeChild(a);
          URL.revokeObjectURL(url);

          this.showMessage("Transcript downloaded", "success");
        } catch (error) {
          console.error("Error downloading transcript:", error);
          this.showMessage("Failed to download transcript", "error");
        }
      },

      // Copy meeting link
      async copyMeetingLink(meeting) {
        const meetingLink = `${window.location.origin}${
          window.location.pathname
        }?join=${meeting.meeting_uid || meeting.id}`;
        try {
          await navigator.clipboard.writeText(meetingLink);
          this.showMessage("Meeting link copied to clipboard!", "success");
        } catch (err) {
          console.error("Failed to copy: ", err);
          // Fallback method
          const textArea = document.createElement("textarea");
          textArea.value = meetingLink;
          document.body.appendChild(textArea);
          textArea.select();
          document.execCommand("copy");
          document.body.removeChild(textArea);
          this.showMessage("Meeting link copied!", "success");
        }
      },

      // Computed property for select all checkbox
      get isAllSelected() {
        const allMemberIds = this.filteredTeamMembers.map(m => m.employee_id);
        return allMemberIds.length > 0 && 
               allMemberIds.every(id => this.meetingForm.invited_members.includes(id));
      },

      // View transcript
      viewTranscript(meeting) {
        this.selectedTranscript = {
          title: meeting.title,
          date: meeting.start_time,
          duration: meeting.duration_minutes || meeting.duration || 60,
          participants: meeting.participants
            ? meeting.participants.map(
                (p) =>
                  p.full_name || this.getEmployeeName(p.employee_id || p)
              )
            : ["John Doe", "Jane Smith", "Bob Johnson"],
          entries: meeting.transcript_segments || [
            {
              speaker: "John Doe",
              speaker_name: "John Doe",
              transcript_text: "Hello everyone, let's start the meeting.",
              timestamp_seconds: "0"
            },
            {
              speaker: "Jane Smith",
              speaker_name: "Jane Smith",
              transcript_text: "I agree, we should discuss the project timeline first.",
              timestamp_seconds: "30"
            },
            {
              speaker: "Bob Johnson",
              speaker_name: "Bob Johnson",
              transcript_text: "The deadline is next Friday, we're on track.",
              timestamp_seconds: "60"
            }
          ],
        };
        this.showTranscriptModal = true;
      },

      closeTranscriptModal() {
        this.showTranscriptModal = false;
      },

      // Helper methods
      getEmployeeName(employeeId) {
        const member = this.teamMembers.find(
          (m) => m.employee_id == employeeId
        );
        return member ? member.full_name : `Employee ${employeeId}`;
      },

      getInitials(name) {
        if (!name) return "??";
        return name
          .split(" ")
          .map((n) => n[0])
          .join("")
          .toUpperCase()
          .substring(0, 2);
      },

      formatDate(dateString) {
        if (!dateString) return "N/A";
        try {
          const date = new Date(dateString);
          if (isNaN(date.getTime())) return "Invalid date";
          return date.toLocaleDateString("en-US", {
            weekday: "short",
            year: "numeric",
            month: "short",
            day: "numeric",
            hour: "2-digit",
            minute: "2-digit",
          });
        } catch (error) {
          return "Invalid date";
        }
      },

      formatTime(timestamp) {
        const date = new Date(timestamp);
        return date.toLocaleTimeString([], {
          hour: "2-digit",
          minute: "2-digit",
          second: "2-digit"
        });
      },

      getAvatarStyle(id) {
        const colors = [
          "background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);",
          "background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);",
          "background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);",
          "background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);",
          "background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);",
        ];
        const hash = id
          .toString()
          .split("")
          .reduce((acc, char) => acc + char.charCodeAt(0), 0);
        return colors[hash % colors.length];
      },

      // Show message with toast notification
      showMessage(text, type = "info") {
        // Remove existing toasts
        document
          .querySelectorAll(".toast-message")
          .forEach((toast) => toast.remove());

        // Create toast notification
        const toast = document.createElement("div");
        toast.className = `toast-message fixed top-4 right-4 z-50 rounded-lg px-4 py-3 text-sm font-medium text-white ${
          type === "success"
            ? "bg-green-600"
            : type === "error"
            ? "bg-red-600"
            : type === "warning"
            ? "bg-yellow-600"
            : "bg-blue-600"
        }`;
        toast.textContent = text;
        document.body.appendChild(toast);

        // Remove after 3 seconds
        setTimeout(() => {
          toast.remove();
        }, 3000);
      },

      // Computed properties
      get minDateTime() {
        const now = new Date();
        now.setMinutes(now.getMinutes() + 15);
        return now.toISOString().slice(0, 16);
      },

      // Filtered team members based on department
      get filteredTeamMembers() {
        if (this.teamFilter === "all") {
          return this.teamMembers;
        }
        return this.teamMembers.filter(
          (member) => member.department === this.teamFilter
        );
      },

      // Auto-populate employees based on department filter
      populateEmployeesByDepartment() {
        // Clear selection when changing departments
        this.meetingForm.invited_members = [];
      },
    }));
  });
