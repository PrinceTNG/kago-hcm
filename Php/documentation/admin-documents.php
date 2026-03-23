<?php
// Document Management Admin Panel
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Management - Admin Panel</title>
    <link rel="stylesheet" href="../../style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f3f4f6;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .upload-section {
            background: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        input[type="text"],
        input[type="file"],
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        button {
            background: #3b82f6;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
        }
        button:hover {
            background: #2563eb;
        }
        .documents-list {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .doc-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        .doc-info {
            flex: 1;
        }
        .doc-id {
            font-weight: bold;
            color: #1f2937;
        }
        .doc-filename {
            font-size: 12px;
            color: #6b7280;
            margin-top: 5px;
        }
        .doc-actions {
            display: flex;
            gap: 10px;
        }
        .btn-small {
            padding: 5px 10px;
            font-size: 12px;
        }
        .btn-delete {
            background: #ef4444;
        }
        .btn-delete:hover {
            background: #dc2626;
        }
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        .alert-error {
            background: #fee2e2;
            color: #7f1d1d;
            border: 1px solid #fca5a5;
        }
        .status-message {
            margin-top: 10px;
            padding: 10px;
            border-radius: 4px;
            display: none;
        }
        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        @media (max-width: 768px) {
            .two-col {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 style="margin: 0; color: #1f2937;">
                <i class="bi bi-file-earmark-text" style="margin-right: 10px;"></i>
                Documentation Management
            </h1>
            <p style="color: #6b7280; margin: 10px 0 0 0;">Upload and manage documentation files</p>
        </div>

        <div class="upload-section">
            <h2 style="margin-top: 0; color: #1f2937;">Upload New Document</h2>
            
            <form id="uploadForm" enctype="multipart/form-data">
                <div class="two-col">
                    <div class="form-group">
                        <label for="docId">Document ID *</label>
                        <input type="text" id="docId" name="docId" placeholder="e.g., LL001, TL002" required>
                        <small style="color: #6b7280;">Use ID from documentation.html</small>
                    </div>
                    <div class="form-group">
                        <label for="docName">Document Name *</label>
                        <input type="text" id="docName" name="docName" placeholder="e.g., Basic Conditions of Employment Act Guide" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="docFile">Select File *</label>
                    <input type="file" id="docFile" name="file" accept=".pdf,.txt,.doc,.docx,.xls,.xlsx" required>
                    <small style="color: #6b7280;">Allowed: PDF, TXT, DOC, DOCX, XLS, XLSX (Max 50MB)</small>
                </div>

                <button type="submit" style="margin-top: 10px;">
                    <i class="bi bi-cloud-upload" style="margin-right: 5px;"></i>
                    Upload Document
                </button>

                <div id="statusMessage" class="status-message"></div>
            </form>
        </div>

        <div class="documents-list">
            <h2 style="margin-top: 0; color: #1f2937;">Uploaded Documents</h2>
            <div id="documentsList" style="max-height: 600px; overflow-y: auto;">
                <p style="color: #6b7280; text-align: center; padding: 20px;">Loading documents...</p>
            </div>
        </div>
    </div>

    <script>
        // Load documents on page load
        document.addEventListener('DOMContentLoaded', loadDocuments);

        // Handle form submission
        document.getElementById('uploadForm').addEventListener('submit', uploadDocument);

        async function uploadDocument(e) {
            e.preventDefault();

            const formData = new FormData();
            formData.append('file', document.getElementById('docFile').files[0]);
            formData.append('docId', document.getElementById('docId').value);
            formData.append('docName', document.getElementById('docName').value);

            const statusDiv = document.getElementById('statusMessage');
            statusDiv.style.display = 'block';
            statusDiv.className = 'status-message';
            statusDiv.innerHTML = '<i class="bi bi-hourglass-split"></i> Uploading...';

            try {
                const response = await fetch('handle-upload.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (response.ok) {
                    statusDiv.className = 'status-message alert alert-success';
                    statusDiv.innerHTML = `<i class="bi bi-check-circle"></i> ${data.message}`;
                    document.getElementById('uploadForm').reset();
                    setTimeout(() => {
                        loadDocuments();
                        statusDiv.style.display = 'none';
                    }, 1500);
                } else {
                    statusDiv.className = 'status-message alert alert-error';
                    statusDiv.innerHTML = `<i class="bi bi-exclamation-circle"></i> ${data.error}`;
                }
            } catch (error) {
                statusDiv.className = 'status-message alert alert-error';
                statusDiv.innerHTML = `<i class="bi bi-exclamation-circle"></i> Upload failed: ${error.message}`;
            }
        }

        async function loadDocuments() {
            try {
                const response = await fetch('get-documents.php');
                const documents = await response.json();

                const listDiv = document.getElementById('documentsList');

                if (documents.length === 0) {
                    listDiv.innerHTML = '<p style="color: #6b7280; text-align: center; padding: 20px;">No documents uploaded yet.</p>';
                    return;
                }

                listDiv.innerHTML = documents.map(doc => `
                    <div class="doc-item">
                        <div class="doc-info">
                            <div class="doc-id">${doc.docId}</div>
                            <div class="doc-filename">
                                <i class="bi bi-file"></i> ${doc.filename}
                                <br>
                                <small>Size: ${formatBytes(doc.size)} | Uploaded: ${doc.uploadedDate}</small>
                            </div>
                        </div>
                        <div class="doc-actions">
                            <button class="btn-small" onclick="downloadFile('${doc.filename}')" title="Download">
                                <i class="bi bi-download"></i>
                            </button>
                            <button class="btn-small btn-delete" onclick="deleteDocument('${doc.filename}')" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                `).join('');
            } catch (error) {
                console.error('Error loading documents:', error);
                document.getElementById('documentsList').innerHTML = '<p style="color: #dc2626;">Error loading documents</p>';
            }
        }

        function downloadFile(filename) {
            window.open('documents/' + encodeURIComponent(filename), '_blank');
        }

        async function deleteDocument(filename) {
            if (!confirm('Are you sure you want to delete this document?')) return;

            try {
                const response = await fetch('delete-document.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ filename })
                });

                const data = await response.json();

                if (data.success) {
                    alert('Document deleted successfully');
                    loadDocuments();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (error) {
                alert('Failed to delete document: ' + error.message);
            }
        }

        function formatBytes(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
        }
    </script>
</body>
</html>
