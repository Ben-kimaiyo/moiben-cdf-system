# Database Migration Instructions

## Issue
The documents table needs to be updated to include a `scholarship_id` column to properly link documents to individual scholarship applications.

## Solution
Run the database migration script to add the required column.

### Steps:

1. **Run the migration script:**
   - Open your web browser
   - Navigate to: `http://localhost/slfs/migrate_documents.php`
   - The script will automatically add the `scholarship_id` column to the documents table

2. **After migration is complete:**
   - The system will be updated to link documents to specific scholarship applications
   - Each scholarship application will have its own set of documents
   - Documents will no longer be shared across multiple applications from the same user

### What the migration does:
- Adds `scholarship_id INT(11) UNSIGNED NULL` column to documents table
- Creates foreign key constraint linking documents to scholarships
- Shows the updated table structure for verification

### Before Migration:
- Documents are linked only to users (user_id)
- All applications from the same user share the same documents

### After Migration:
- Documents are linked to specific scholarship applications (scholarship_id)
- Each scholarship application has its own independent set of documents
- Better data integrity and application isolation

### If you encounter any issues:
- Check that the scholarships table exists
- Ensure you have proper database permissions
- Contact your database administrator if needed

Run the migration and then the scholarship system will work with individual document sets per application.