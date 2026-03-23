document.addEventListener("DOMContentLoaded", function () {
  const supportForm = document.querySelector("form");
  const submitBtn = document.querySelector('button[type="submit"]');

  if (supportForm) {
    supportForm.addEventListener("submit", async function (e) {
      e.preventDefault();

      // Validate form
      if (!validateForm()) {
        return;
      }

      // Disable submit button and show loading
      submitBtn.disabled = true;
      submitBtn.innerHTML =
        '<span class="loading-spinner"></span> Processing...';

      try {
        // Collect form data
        const formData = new FormData();

        // Add form fields
        const formElements = supportForm.querySelectorAll(
          "input, select, textarea",
        );
        formElements.forEach((element) => {
          if (element.name) {
            if (element.type === "checkbox" || element.type === "radio") {
              if (element.checked) {
                formData.append(element.name, element.value);
              }
            } else if (element.type === "file") {
              // Handle file uploads separately
              if (element.files.length > 0) {
                Array.from(element.files).forEach((file) => {
                  formData.append("attachments[]", file);
                });
              }
            } else {
              formData.append(element.name, element.value);
            }
          }
        });

        // Submit to PHP
        const response = await fetch("send_support_email.php", {
          method: "POST",
          body: formData,
        });

        const result = await response.json();

        if (result.success) {
          // Show success message
          showNotification(
            "success",
            `
                        <h4>Ticket Submitted Successfully!</h4>
                        <p>Ticket Number: <strong>${result.ticket_number}</strong></p>
                        <p>Confirmation emails have been sent to you and our support team.</p>
                        <p>Average response time: 2-4 hours during business hours.</p>
                    `,
          );

          // Clear form
          supportForm.reset();

          // Show ticket reference
          displayTicketReference(result.ticket_number);
        } else {
          showNotification(
            "error",
            `
                        <h4>Submission Failed</h4>
                        <p>${result.message}</p>
                        <p>Please try again or contact support directly.</p>
                    `,
          );
        }
      } catch (error) {
        showNotification(
          "error",
          `
                    <h4>Network Error</h4>
                    <p>Failed to submit ticket. Please check your connection.</p>
                `,
        );
      } finally {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.innerHTML = "Submit Support Ticket";
      }
    });
  }

  // Form validation
  function validateForm() {
    const requiredFields = [
      "crm_user_id",
      "contact_email",
      "issue_category",
      "urgency",
      "issue_title",
      "description",
    ];

    let isValid = true;

    requiredFields.forEach((fieldName) => {
      const field = document.querySelector(`[name="${fieldName}"]`);
      if (field && !field.value.trim()) {
        isValid = false;
        highlightError(field);
      } else {
        removeError(field);
      }
    });

    // Validate email
    const emailField = document.querySelector('[name="contact_email"]');
    if (emailField && emailField.value) {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(emailField.value)) {
        isValid = false;
        highlightError(emailField, "Please enter a valid email address");
      }
    }

    if (!isValid) {
      showNotification(
        "warning",
        "Please fill in all required fields correctly.",
      );
    }

    return isValid;
  }

  function highlightError(element, message = "This field is required") {
    element.classList.add("border-red-500");
    const errorDiv = element.nextElementSibling;
    if (!errorDiv || !errorDiv.classList.contains("error-message")) {
      const errorMsg = document.createElement("div");
      errorMsg.className = "error-message text-red-500 text-sm mt-1";
      errorMsg.textContent = message;
      element.parentNode.appendChild(errorMsg);
    }
  }

  function removeError(element) {
    element.classList.remove("border-red-500");
    const errorMsg = element.parentNode.querySelector(".error-message");
    if (errorMsg) {
      errorMsg.remove();
    }
  }

  function showNotification(type, message) {
    // Remove existing notification
    const existing = document.querySelector(".notification");
    if (existing) existing.remove();

    // Create notification
    const notification = document.createElement("div");
    notification.className = `notification fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg max-w-md ${
      type === "success"
        ? "bg-green-50 border-green-200"
        : type === "error"
          ? "bg-red-50 border-red-200"
          : "bg-yellow-50 border-yellow-200"
    } border`;

    notification.innerHTML = `
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    ${type === "success" ? "✅" : type === "error" ? "❌" : "⚠️"}
                </div>
                <div class="ml-3">
                    <div class="notification-content">${message}</div>
                </div>
                <button class="ml-auto text-gray-400 hover:text-gray-600" onclick="this.parentNode.parentNode.remove()">
                    &times;
                </button>
            </div>
        `;

    document.body.appendChild(notification);

    // Auto-remove after 5 seconds
    setTimeout(() => {
      if (notification.parentNode) {
        notification.remove();
      }
    }, 5000);
  }

  function displayTicketReference(ticketNumber) {
    const ticketDisplay = document.createElement("div");
    ticketDisplay.className =
      "ticket-reference bg-blue-50 border border-blue-200 rounded-lg p-4 mt-4";
    ticketDisplay.innerHTML = `
            <h3 class="font-bold text-blue-800">Your Support Ticket Reference</h3>
            <p class="text-blue-600">Please save this reference number for future communication:</p>
            <div class="ticket-number text-2xl font-bold text-blue-800 my-2">${ticketNumber}</div>
            <p class="text-sm text-gray-600">
                You can contact support at +27 11 456 7890 and quote this number.
            </p>
        `;

    const formContainer = document.querySelector(".grid");
    if (formContainer) {
      formContainer.insertBefore(ticketDisplay, formContainer.firstChild);
    }
  }

  // Handle file uploads with Dropzone
  if (typeof Dropzone !== "undefined") {
    Dropzone.autoDiscover = false;

    const dropzone = new Dropzone("#support-upload", {
      url: "upload_handler.php",
      maxFilesize: 10,
      maxFiles: 5,
      acceptedFiles: "image/*,.pdf,.txt,.log",
      addRemoveLinks: true,
      dictRemoveFile: "Remove",
      dictDefaultMessage: "Drop files here or click to upload",
      dictFileTooBig:
        "File is too big ({{filesize}}MB). Max filesize: {{maxFilesize}}MB.",
      dictInvalidFileType: "Cannot upload this file type.",
      init: function () {
        this.on("success", function (file, response) {
          file.serverPath = response.path;
        });
        this.on("removedfile", function (file) {
          if (file.serverPath) {
            // Remove file from server
            fetch("remove_upload.php", {
              method: "POST",
              body: JSON.stringify({ path: file.serverPath }),
              headers: {
                "Content-Type": "application/json",
              },
            });
          }
        });
      },
    });
  }
});
