# Asset Management System - Setup Guide

## Database Setup

### 1. Create Tables
Run the following SQL scripts in order:

```bash
# Navigate to database folder
cd Php/Asset/database/

# Run in MySQL/phpMyAdmin or via command line:
mysql -u root -p humancapital2l < setup_kago.sql
mysql -u root -p humancapital2l < add_admin_response_columns.sql
mysql -u root -p humancapital2l < add_test_employee.sql
```

### 2. Verify Tables
After running the scripts, verify the following tables exist:
- `assets` - Stores asset information
- `asset_assignments` - Tracks asset assignments to employees
- `employees` - Must have at least one employee with `employee_code = 'EMP001'`

## Testing Without Login

The system includes mock authentication for testing:

### Employer/Admin Side
- Access: `build12/employer/assets/assets.html`
- Mock session: `user_id = 1`, `user_type = 'admin'`
- Can view all assets, assign to employees, approve/decline returns

### Employee Side
- Access: `build12/employee/MyAssets/my-assets.html`
- Mock session: `user_id = 'EMP001'`, `user_type = 'employee'`
- Can view assigned assets, request returns, view assignment history
- **Important**: Employee with code 'EMP001' must exist in database (created by `add_test_employee.sql`)

## Common Issues

### 400 Bad Request on Employee Pages
**Cause**: Employee 'EMP001' doesn't exist in the database.

**Solution**: Run `add_test_employee.sql`:
```sql
USE humancapital2l;
INSERT INTO employees (full_name, email, employee_code, phone, department, position, status)
SELECT 'Test Employee', 'employee@test.com', 'EMP001', '555-0100', 'IT', 'Developer', 'active'
WHERE NOT EXISTS (SELECT 1 FROM employees WHERE employee_code = 'EMP001');
```

### Assets Not Showing on Employee Side
**Cause**: No assets assigned to the employee.

**Solution**: 
1. Go to employer assets page
2. Add an asset
3. Click "Assign Asset" and select employee 'EMP001'

### Return Request Not Working
**Cause**: Employee not found or no active assignment.

**Solution**:
1. Verify employee exists with `SELECT * FROM employees WHERE employee_code = 'EMP001'`
2. Verify active assignment exists:
   ```sql
   SELECT * FROM asset_assignments 
   WHERE employee_id = (SELECT id FROM employees WHERE employee_code = 'EMP001')
   AND assignment_status = 'active';
   ```

## API Endpoints

### Assets
- `GET api/assets/get_assets.php` - List all assets (employer)
- `POST api/assets/add_asset.php` - Add new asset (employer)
- `PUT api/assets/update_asset.php` - Update asset (employer)
- `DELETE api/assets/delete_asset.php` - Delete asset (employer)
- `POST api/assets/assign_asset.php` - Assign asset to employee (employer)

### Employee Assets
- `GET api/assets/get_employee_assets.php?employee_id=EMP001` - Get employee's assets
- `POST api/assets/return_asset.php` - Request asset return (employee)

### Returns Management
- `GET api/assets/get_pending_returns.php` - List pending returns (employer)
- `POST api/assets/approve_return.php` - Approve return (employer)
- `POST api/assets/decline_return.php` - Decline return (employer)

### Employees
- `GET api/employees/get_employees.php` - List all employees (employer)

## Employee Return Flow

1. **Employee requests return**:
   - Employee clicks "Return Asset" on assigned asset
   - Fills return form (condition, date, comments, optional attachment)
   - Submits → `assignment_status` changes to `'pending_return'`
   - Asset moves from "Assigned Assets" to "Assignment History" on employee side

2. **Employer reviews return**:
   - Employer sees pending return in assets list (yellow badge)
   - Clicks "Approve" or "Decline"

3. **Approve**:
   - `assignment_status` → `'returned'`
   - `admin_response` → `'approved'`
   - Asset `status` → `'available'`
   - Asset can be reassigned

4. **Decline**:
   - `assignment_status` → `'active'`
   - `admin_response` → `'declined'`
   - Asset remains assigned to employee
   - Return fields cleared

## Assignment History

Shows all assignments for an employee:
- **Active**: Currently assigned
- **Pending Return**: Return requested, awaiting approval
- **Returned**: Return approved by admin

## File Structure

```
Php/Asset/
├── api/
│   ├── assets/
│   │   ├── get_assets.php
│   │   ├── add_asset.php
│   │   ├── update_asset.php
│   │   ├── delete_asset.php
│   │   ├── assign_asset.php
│   │   ├── return_asset.php
│   │   ├── get_employee_assets.php
│   │   ├── get_pending_returns.php
│   │   ├── approve_return.php
│   │   └── decline_return.php
│   ├── employees/
│   │   └── get_employees.php
│   ├── middleware/
│   │   └── auth.php
│   └── config/
│       └── database.php
├── database/
│   ├── setup_kago.sql
│   ├── add_admin_response_columns.sql
│   └── add_test_employee.sql
└── README.md
```

## Frontend Pages

### Employer
- `build12/employer/assets/assets.html` - Main assets management page
- `build12/employer/assets/assets.js` - JavaScript logic
- `build12/employer/assets/assets.css` - Custom styles
- `build12/employer/assets/assets-modal.css` - Modal styles

### Employee
- `build12/employee/MyAssets/my-assets.html` - Employee assets page

## Production Deployment

Before deploying to production:

1. **Remove mock authentication** from `api/middleware/auth.php`:
   ```php
   // Remove the entire mock session block
   // Keep only the real session check
   ```

2. **Integrate with real login system**:
   - Ensure `$_SESSION['user_id']` is set by login
   - Ensure `$_SESSION['user_type']` is set ('admin' or 'employee')

3. **Update file upload paths** in `return_asset.php`:
   - Verify `../../uploads/asset_returns/` is writable
   - Configure proper permissions (755 for directories)

4. **Enable CORS restrictions**:
   - Update `Access-Control-Allow-Origin` headers
   - Remove wildcard `*` and specify allowed origins

## Support

For issues or questions:
1. Check console errors in browser DevTools
2. Check PHP error logs in `xampp/apache/logs/error.log`
3. Verify database connection in `config/database.php`
4. Ensure all required tables and columns exist
