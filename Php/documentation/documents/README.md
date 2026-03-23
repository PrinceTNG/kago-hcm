# Documentation System - File Management Guide

## Overview
This directory (`documents/`) stores all the real documentation files that users can preview and download from the Kago HC Documentation page.

## File Structure
Documents are stored with naming convention: `{DOC_ID}_{TIMESTAMP}_{DOCUMENT_NAME}.{EXTENSION}`

Example: `LL001_1707347829_Basic-Conditions-of-Employment-Act-Guide.pdf`

## Supported File Types
- PDF (.pdf)
- Text (.txt)
- Word Documents (.doc, .docx)
- Excel Spreadsheets (.xls, .xlsx)

## How to Add Documents

### Option 1: Using the Upload PHP Endpoint
Send a POST request to `handle-upload.php` with:
- `file`: The file to upload (multipart/form-data)
- `docId`: Document ID (e.g., 'LL001', 'TL002')
- `docName`: Document name (e.g., 'Basic Conditions of Employment Act Guide')

Example:
```php
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "http://localhost/Kago%20HC%202/build/employer/documentation/handle-upload.php",
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => [
        'file' => new CURLFile('/path/to/file.pdf'),
        'docId' => 'LL001',
        'docName' => 'Basic Conditions of Employment Act Guide'
    ]
]);
$response = curl_exec($curl);
curl_close($curl);
```

### Option 2: Manual File Upload
1. Manually copy files to this `documents/` directory
2. Name them with the format: `{DOC_ID}_{TIMESTAMP}_{CLEAN_NAME}.{EXT}`
3. The system will automatically detect and serve them

Example naming:
- `LL001_1707347829_BCEA-Guide.pdf`
- `TL001_1707347830_PAYE-Tax-Guide-2024.pdf`

## Document Mapping
Link your files to the document IDs used in documentation.html:

### Labor Laws
- `LL001` - Basic Conditions of Employment Act Guide
- `LL002` - Employment Equity Act Compliance
- `LL003` - Labour Relations Act Handbook
- `LL004` - Occupational Health & Safety Act

### Tax Regulations
- `TL001` - PAYE Tax Guide 2024
- `TL002` - UIF Contributions Guide
- `TL003` - Skills Development Levies

### CRM Guides
- `CG001` - Kago HC CRM User Manual
- `CG002` - Employee Management Module Guide
- `CG003` - Payroll Processing Guide
- `CG004` - Reporting & Analytics Guide

### Compliance Guides
- `CP001` - POPIA Compliance Checklist
- `CP002` - BBBEE Compliance Guide
- `CP003` - Workplace Compliance Audit Template

## PHP Endpoints

### Preview Document
**URL:** `handle-preview.php?id=DOC_ID`
**Method:** GET
**Returns:** JSON with document metadata and preview content (for text files)

**Response Example:**
```json
{
    "id": "LL001",
    "filename": "LL001_1707347829_BCEA-Guide.pdf",
    "type": "pdf",
    "size": 2197504,
    "content": null,
    "url": "documents/LL001_1707347829_BCEA-Guide.pdf"
}
```

### Download Document
**URL:** `handle-download.php?id=DOC_ID`
**Method:** GET
**Returns:** File download (attachment)

### Upload Document
**URL:** `handle-upload.php`
**Method:** POST
**Parameters:**
- `file` (file) - The document file
- `docId` (string) - Document ID
- `docName` (string) - Document name

**Response Example:**
```json
{
    "success": true,
    "message": "File uploaded successfully",
    "docId": "LL001",
    "filename": "LL001_1707347829_BCEA-Guide.pdf",
    "size": 2197504,
    "type": "pdf"
}
```

## Security Features
- File type validation (MIME type checking)
- File size limit: 50MB
- Input sanitization
- Secure file download with appropriate headers
- No direct file access - all through PHP handlers

## Troubleshooting

### Files not found in preview/download
1. Check file naming convention: `{DOC_ID}_{TIMESTAMP}_{NAME}.{EXT}`
2. Ensure DOC_ID matches exactly (case-sensitive: `LL001` not `ll001`)
3. Verify file is in the `documents/` directory
4. Check file permissions (should be readable)

### Upload fails
1. Check file size (max 50MB)
2. Verify file type is allowed (PDF, TXT, DOC, DOCX, XLS, XLSX)
3. Check directory write permissions
4. Review server error logs

### Preview not showing content
- Text files (TXT, MD, HTML) show preview content
- Binary files (PDF, DOCX) only show metadata
- Maximum preview length: 5000 characters
