# Smart Attendance System Using Face Recognition
### *An M.Sc IT Final Year Project Submission*

---

## 1. Abstract

Traditional methods of tracking student attendance (such as manual rosters, signing sheets, or RFID cards) are prone to inaccuracies, time-consuming, and highly susceptible to proxy attendance ("buddy signing"). This project introduces the **Smart Attendance System Using Face Recognition**, a robust full-stack web application designed to automate, secure, and streamline the classroom check-in process.

Utilizing **PHP (PDO)** for the backend service, **MySQL** for data persistence, and **face-api.js** (built on TensorFlow.js) for browser-based deep learning, the system performs real-time face detection, facial landmark extraction, and face matching directly on the client's device. 

By offloading neural network computing to the client's browser (using WebGL acceleration), the application eliminates the need for expensive GPU-enabled servers, making it highly scalable and cost-efficient. The backend handles secure administrative operations, student CRUD directory management, parameterized logging, manual attendance adjustments, and comprehensive reporting. The final solution is a commercial-grade, responsive, and secure administrative system featuring premium dark/light interfaces, graphical insights (Chart.js), and spreadsheet/document exports (PDF, Excel).

---

## 2. System Architecture

The project employs an organized, modular MVC-style folder structure that separates logical controls, database queries, and client interface views.

### System Directory Layout
* `config/` - Database connection and global security helper functions.
* `models/` - Data access layer representations (`Admin`, `Student`, `Department`, `FaceData`, `Attendance`).
* `controllers/` - Coordinates client-backend requests.
* `api/` - AJAX JSON endpoints (handles asynchronous checks, scan submissions, and metric calculations).
* `public/` - Client assets including styles (`style.css`), UI toggles (`main.js`), camera scanner routines (`face-recognition.js`, `face-registration.js`), and local weights (`public/models/`).
* `views/` - Formatted templates and pages.
* `index.php` - Secure router and layout manager.

---

## 3. System Flowchart

The diagram below represents the complete workflow of the Smart Attendance System, showing interactions between the Administrator, the Web Browser, the Face-API neural network, and the Database.

```mermaid
graph TD
    A[Start: Visit index.php] --> B{Is Admin Logged In?}
    B -- No --> C[Display login.php]
    C --> D[Submit Username & Password]
    D --> E{Verify Hash in DB?}
    E -- No --> C
    E -- Yes --> F[Initialize Session & Redirect]
    
    B -- Yes --> G[Display dashboard.php]
    
    G --> H[Roster Management]
    H --> H1[Add Student Profile]
    H1 --> H2[Go to register-face.php]
    H2 --> H3[Extract Face Landmark Descriptor]
    H3 --> H4[Save 128-float Array & Photo to DB]
    
    G --> I[Face Scanner]
    I --> I1[Load face-api weights & fetch DB descriptors]
    I1 --> I2[Webcam stream active]
    I2 --> I3[Continuous face detection loop]
    I3 --> I4{Face Matches Registered Student?}
    I4 -- Yes --> I5{Check Cooldown & Daily Duplicate?}
    I5 -- No --> I6[POST to api/attendance.php]
    I6 --> I7[Save record, play beep sound, show HUD details]
    I5 -- Yes --> I2
    I4 -- No --> I8[Highlight box as 'Unknown' and Buzz]
    I8 --> I2
    
    G --> J[Reports & Overrides]
    J --> J1[Filter logs by Date/Dept/Year]
    J1 --> J2[Perform Manual Correction Adjustments]
    J1 --> J3[Export Report: Print / PDF / Excel]
```

---

## 4. Entity Relationship Diagram (ERD)

The relational database model represents the structure of the system database `smart_attendance`, enforcing strict foreign keys to preserve referential integrity.

```mermaid
erDiagram
    DEPARTMENTS ||--o{ STUDENTS : "belongs to"
    STUDENTS ||--o{ FACE_DATA : "has"
    STUDENTS ||--o{ ATTENDANCE : "registers"
    STUDENTS ||--o{ EMAIL_NOTIFICATIONS : "receives"
    ADMINS ||--o{ ACTIVITY_LOG : "performs"

    DEPARTMENTS {
        int id PK
        varchar name UK
        text description
        timestamp created_at
    }

    ADMINS {
        int id PK
        varchar username UK
        varchar password
        varchar email UK
        varchar full_name
        timestamp last_login
        timestamp created_at
    }

    STUDENTS {
        int id PK
        varchar student_id UK
        varchar name
        int department_id FK
        enum year
        varchar photo
        varchar email UK
        varchar phone
        enum status
        timestamp created_at
    }

    FACE_DATA {
        int id PK
        int student_id FK
        text descriptor
        varchar image_path
        timestamp created_at
    }

    ATTENDANCE {
        int id PK
        int student_id FK
        date attendance_date
        time attendance_time
        decimal confidence
        enum status
        enum marked_by
        varchar remarks
        timestamp created_at
    }

    ACTIVITY_LOG {
        int id PK
        int admin_id FK
        varchar action
        text description
        varchar ip_address
        timestamp created_at
    }

    EMAIL_NOTIFICATIONS {
        int id PK
        int student_id FK
        varchar subject
        text message
        timestamp sent_at
        enum status
    }
```

---

## 5. Installation Guide

This guide details the step-by-step setup in a local WAMP environment.

### Prerequisites
1. **WAMP Server** installed (configured with Apache, PHP 8.x, and MySQL 8.x).
2. The installation folder is located at `E:\Wamp\www\FAT` (accessible via `http://localhost/FAT`).

### Step 1: Initialize Database
1. Make sure your WAMP MySQL service is active.
2. Open your database administration tool (such as **phpMyAdmin**) or log into the command prompt:
   ```bash
   E:\Wamp\bin\mysql\mysql8.4.7\bin\mysql.exe -u root
   ```
3. Import the `database.sql` script to create tables and pre-seed data:
   ```sql
   SOURCE E:/Wamp/www/FAT/database.sql;
   ```
   *Note: This creates database `smart_attendance`, inserts the default admin account (`admin` / `admin123`), sample students across departments, and initial attendance records.*

### Step 2: Seed Sample / Test Data (Optional)
To refresh or populate dummy values for **Total Students**, **Present Today**, **Absent Today**, and **Attendance Rate** along with 7-day trend chart analytics:
* Navigate to `http://localhost/FAT/seed.php` in your browser, or run via PHP CLI:
  ```bash
  E:\Wamp\bin\php\php8.2.29\php.exe E:\Wamp\www\FAT\seed.php
  ```

### Step 3: Download Face Models
1. Navigate to the project directory: `http://localhost/FAT/downloader.php` in your web browser, or run via PHP CLI:
   ```bash
   E:\Wamp\bin\php\php8.3.28\php.exe E:\Wamp\www\FAT\downloader.php
   ```
2. The script will automatically connect to GitHub and download the pre-trained weights for face detection, landmark positioning, and recognition into `public/models/`. Once finished, the terminal or screen will display a green `[SUCCESS]` notification.

### Step 4: Run the Application
1. Navigate to `http://localhost/FAT/index.php`.
2. Login with:
   * **Username:** `admin`
   * **Password:** `admin123`
3. You will land on the Admin Dashboard displaying populated metrics cards (Total Students, Present Today, Absent Today, Attendance Rate) and Chart.js graphical analytics.

---

## 6. Security Protocols

The application is built using secure coding best practices:
1. **SQL Injection Prevention:** Every database access in models is executed using PHP Data Objects (PDO) with parameterized prepared statements (`$stmt->execute(['param' => $value])`). Raw query concatenation is strictly forbidden.
2. **XSS Protection:** Outputs printed to HTML views are passed through the helper function `escape()`, which wraps native `htmlspecialchars()` to sanitize inputs.
3. **Session Management:** Cookies are configured using secure flags (`HttpOnly`, `SameSite=Strict`, and conditionally `Secure`). Active sessions automatically expire after **30 minutes** of admin inactivity.
4. **CSRF Tokens:** Sensitive POST routes verify a cryptographically secure token (`csrf_token`) injected as a page meta tag, matching it against the admin session.

---

## 7. Future Enhancements

The next iterations of this attendance system could feature:
1. **Liveness Detection (Anti-Spoofing):** Implement eye-blink detection or head-turn requests to prevent students from logging attendance by placing a static photograph of a peer in front of the camera.
2. **Multi-Camera Edge Integration:** Export the face recognition processing pipeline to local IoT devices (such as Raspberry Pi kiosks) that sync logs back to the central server database.
3. **Automatic Push Notifications:** Interface SMS Gateways (such as Twilio) to automatically text parents or guardians immediately when a student is flagged absent.
4. **Schedule & Timetable Integration:** Connect logs to class timetables to automatically cross-reference whether check-ins align with specific lecture slots.
