# ICF Entry Data Portal

A PHP + MySQL web application for Integral Coach Factory staff to enter visitor details and for administrators to view all submitted records in a searchable table.

## What the application contains

### Staff Portal
- Name
- Phone Number
- To Where: LHB / SHL / FUR
- Place
- Purpose of Visit
- Attachments: Aadhaar Card, PAN Card, Ration Card, Driving Licence, Employee ID, and Other Document
- Other Details
- **Save Entry** and **Reset** buttons at the bottom of the form

When staff save the form, PHP validates the information, stores the record in MySQL, and saves uploaded documents in a protected server folder.

### Admin Panel
- Total entries, today's entries, and active staff counts
- Records table with Entry No, Name, Phone No, To Where, Place, Purpose of Visit, Other Details, Attachments count, Entry Date, Entered By, and View action
- Search by entry number, name, phone, place, purpose, or other details
- Filter by unit and date range
- Record details page with administrator-only document downloads
- Admin can create staff login accounts

## Install on Windows with XAMPP

1. Install XAMPP and start **Apache** and **MySQL**.
2. Extract the ZIP. Copy the complete `icf-entry-portal` folder into `C:\xampp\htdocs\`.
   The final path must be `C:\xampp\htdocs\icf-entry-portal\index.php`.
3. Open `config/config.php`. The defaults are for standard XAMPP: MySQL host `127.0.0.1`, database `icf_entry_portal`, username `root`, and an empty password. Change these if your MySQL account differs.
4. In XAMPP, open **Config → PHP (php.ini)**. Ensure these extensions are enabled (remove the leading semicolon if present):
   - `extension=pdo_mysql`
   - `extension=fileinfo`
   - `extension=mbstring`
5. Set upload limits in `php.ini` and restart Apache:

   ```ini
   upload_max_filesize=6M
   post_max_size=40M
   max_file_uploads=10
   ```

6. Open **http://localhost/icf-entry-portal/**. The portal checks the database and guides you through first-time setup:
   - Create database and tables
   - Create the first administrator account
   - Log in as administrator
   - Open **Manage Staff** and create each staff login
   - Staff log in and use the entry form
7. Admin and staff use the same login page. Their role determines whether they see the Admin Panel or Staff Entry Form.

## Main application files

- `index.php` — first-time setup and login routing
- `setup.php` — creates the MySQL database and tables
- `install.php` — creates the first administrator account
- `login.php` — staff/admin login
- `staff.php` — staff entry form
- `save_entry.php` — validates and saves submitted form data and uploads
- `admin.php` — searchable Admin records table
- `entry_view.php` — full record and attachment details
- `users.php` — admin creates staff accounts
- `database/schema.sql` — database schema
- `config/config.php` — database connection and upload settings
- `storage/private_uploads/` — protected document storage

## Upload rules and privacy

- Attachments are optional. One file may be uploaded for each document type.
- Accepted formats: PDF, JPG/JPEG, PNG.
- Maximum size: 5 MB per file.
- Uploaded identity documents are not exposed as public URLs. Only logged-in administrators can download them.
- Aadhaar, PAN, and other identity documents are sensitive. Collect only what is necessary, limit staff/admin access, use HTTPS for office-network deployment, back up securely, and set a document-retention policy.

## Important

This is a local PHP/MySQL application package. It runs on your computer or server after you install it using the steps above. It is not hosted on a public website by this ZIP file alone.
