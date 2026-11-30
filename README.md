# Moses Healthcare - Healthcare Facility Management System

HTML5 · Tailwind CSS (CDN) · Vanilla JavaScript · PHP · MySQL. Roles: Patient, Doctor, Admin.

## Run on XAMPP
1. Copy the `moses-healthcare` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open phpMyAdmin (http://localhost/phpmyadmin) → **Import** → choose `database/moses_healthcare.sql` → Go
   (this creates the `moses_healthcare` database, tables and sample data).
4. Visit **http://localhost/moses-healthcare/**
5. If your folder name or DB credentials differ, edit `config/config.php` (`BASE_URL`, `DB_*`).

## Demo accounts
| Role    | Email                          | Password    |
|---------|--------------------------------|-------------|
| Admin   | admin@moseshealthcare.com      | Admin@123   |
| Doctor  | dr.mwangi@moseshealthcare.com  | Doctor@123  |
| Doctor  | dr.achieng@moseshealthcare.com | Doctor@123  |
| Patient | patient@example.com            | Patient@123 |

New patients can self-register; doctors can only be created by the admin. Change the demo passwords before real use.