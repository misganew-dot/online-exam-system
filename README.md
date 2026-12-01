# Online Examination Management System

A web-based Online Examination Management System built with PHP (PDO), MySQL, HTML5, CSS3, and JavaScript. The system supports role-based access for Admin, Instructor, and Student users, enabling examination creation and editing, multiple-choice question management, timed exam taking with leave-page protection, automatic grading, result tracking, and Print / Save as PDF reporting.

## Features

- **Role-Based Access Control (Admin, Instructor, Student):** Session authentication and role verification across dashboards and action pages.
- **User Registration & Login:** Account registration (`register.php`) with duplicate email/student code prevention and open/closed registration control, login (`index.php`) with password hashing/verification, and session logout (`logout.php`).
- **Admin Module:** Overview metrics (users, students, instructors, examinations, submissions), recent users list, user management (`admin/dashboard.php`, `admin/manage_users.php`), and student registration status/schedule toggle.
- **Instructor Module:**
  - Create, edit (`Edit`), publish/draft, and delete examinations (`instructor/manage_exams.php`).
  - Add, edit (`Edit`), and delete multiple-choice questions while automatically recalculating exam `total_marks` (`instructor/manage_questions.php`).
  - Filter student submissions by examination, view summary statistics (total submissions, average percentage, pass rate), and export reports using Print / Save as PDF (`instructor/results.php`).
- **Student Module:**
  - View published examinations (`student/dashboard.php`).
  - Take timed exams (`student/take_exam.php`) with countdown timer, auto-submit on timeout, and a leave-page warning (`beforeunload`) until submitted.
  - Automatic answer grading, score and percentage calculation, pass/fail status evaluation (`student/submit_exam.php`), and result history (`student/my_results.php`).

## Tech Stack

- **Backend:** PHP with PDO (Prepared Statements)
- **Database:** MySQL (`online_exam_system` on port `4306` via `127.0.0.1;port=4306` for local XAMPP)
- **Frontend:** HTML5, CSS3, JavaScript

  

## Project Folder Structure

```text
online-exam-system/
├── config/
│   └── db.php
├── includes/
│   ├── auth_check.php
│   ├── registration_helper.php
│   ├── header.php
│   └── footer.php
├── css/
│   └── style.css
├── js/
│   ├── validation.js
│   └── exam_timer.js
├── admin/
│   ├── dashboard.php
│   └── manage_users.php
├── instructor/
│   ├── dashboard.php
│   ├── manage_exams.php
│   ├── manage_questions.php
│   └── results.php
├── student/
│   ├── dashboard.php
│   ├── take_exam.php
│   ├── submit_exam.php
│   └── my_results.php
├── .gitignore
├── index.php
├── register.php
├── logout.php
└── README.md


Local Setup Instructions (XAMPP)
Start Services: Open XAMPP Control Panel and start Apache and MySQL (configured on port 4306).
Place Project Files: Copy the online-exam-system folder into C:\xampp\htdocs\online-exam-system\.
Create Database & Tables: In phpMyAdmin or MySQL on port 4306, create the online_exam_system database and ensure the users, examinations, questions, student_answers, results, and registration_settings tables exist.
Check Database Configuration: Verify config/db.php points to 127.0.0.1;port=4306, database online_exam_system, and your BASE_URL (use '' when hosted at a domain root such as InfinityFree).
Open in Browser: Visit http://localhost/online-exam-system/index.php.


Uploading to GitHub
Ensure no live database passwords or sensitive credentials are committed before pushing:
Bash
cd C:\xampp\htdocs\online-exam-system
git init
git add .
git commit -m "Initial commit: Online Examination Management System"
git branch -M main
git remote add origin [https://github.com/](https://github.com/)<your-username>/<your-repository-name>.git
git push -u origin main
