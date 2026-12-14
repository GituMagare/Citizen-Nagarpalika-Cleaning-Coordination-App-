Citizen Nagarpalika integrated PHP files

1. Copy this folder to C:\xampp\htdocs\CitizenNagarpalika\
2. Start Apache and MySQL in XAMPP.
3. Ensure MySQL database nagarpalika_cleaning and the required tables/procedure already exist:
   users, user_profiles, wards, categories (as needed by your schema), and sp_create_complaint.
4. Check db.php credentials for your local MySQL setup. Do not publish database credentials.
5. Ensure PHP extensions mysqli and fileinfo are enabled.
6. The complaint handler creates uploads/complaints automatically; ensure the folder is writable by PHP.
7. Open http://localhost/CitizenNagarpalika/signup.php

Flow: signup.php -> profile.php -> index.php -> complaint_forms.php -> submit_complaint.php.
login.php authenticates existing users; navbar.php links login/signup/logout; auth.php shares session helpers; db.php shares the database connection.

Important: this is a local XAMPP link, not a public internet link. To make it public, deploy the project to a PHP/MySQL hosting service and use HTTPS. Before production, rotate any database password that has been shared and use a least-privilege MySQL account.
