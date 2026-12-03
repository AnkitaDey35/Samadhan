🚀 Samadhan – Complaint Management System

<p align="center">   <strong>A Web-Based Complaint Management System\</strong>   <br>   Report. Track. Manage. Resolve.</p>

<p align="center">   <img src="[https://img.shields.io/badge/HTML5-E34F26?style=flat&logo=html5&logoColor=white](https://img.shields.io/badge/HTML5-E34F26?style=flat\&logo=html5\&logoColor=white)" />   <img src="[https://img.shields.io/badge/CSS3-1572B6?style=flat&logo=css3&logoColor=white](https://img.shields.io/badge/CSS3-1572B6?style=flat\&logo=css3\&logoColor=white)" />   <img src="[https://img.shields.io/badge/JavaScript-F7DF1E?style=flat&logo=javascript&logoColor=black](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat\&logo=javascript\&logoColor=black)" />   <img src="[https://img.shields.io/badge/PHP-Core-777BB4?style=flat&logo=php&logoColor=white](https://img.shields.io/badge/PHP-Core-777BB4?style=flat\&logo=php\&logoColor=white)" />   <img src="[https://img.shields.io/badge/MySQL-4479A1?style=flat&logo=mysql&logoColor=white](https://img.shields.io/badge/MySQL-4479A1?style=flat\&logo=mysql\&logoColor=white)" /> </p>

---
📌 Project Overview

**Samadhan** is a full-stack, web-based Complaint Management System developed using HTML, CSS, JavaScript, PHP, and MySQL.

The system provides a centralized platform for citizens to submit complaints and interact with the relevant departments. It also includes administrative and staff-related modules to support complaint handling and management.

The main objective of this project is to make complaint submission, tracking, and management more organized, accessible, and efficient.

✨ Key Modules & Features

- **User Management** – User registration, login, and authentication.
- **Citizen Management** – Manage citizen information.
- **Complaint Management** – Handle and manage submitted complaints.
- **Department Management** – Organize departments.
- **Staff Management** – Manage staff information.
- **Feedback Management** – Collect and manage feedback.
- **Complaint Updates** – Maintain complaint progress updates.
- **Reports** – Access complaint-related reports.
- **Admin Setup** – Initial administrator setup.

🛠️ Technology Stack

| Technology | Purpose                       |
| ---------- | ----------------------------- |
| HTML5      | Frontend Structure            |
| CSS3       | Styling and Layout            |
| JavaScript | Client-Side Functionality     |
| Core PHP   | Backend Development           |
| MySQL      | Database Management           |
| WampServer | Local Development Environment |

 📂 Project Folder Structure

```text
Samadhan/
│
├── assets/
│   └── style.css
│
├── includes/
│   ├── footer.php
│   └── header.php
│
├── citizens.php
├── complaints.php
├── config.php
├── departments.php
├── feedback.php
├── index.php
├── install.sql
├── login.php
├── logout.php
├── register.php
├── reports.php
├── setup_admin.php
├── staff.php
│
└── README.md
```

🗄️ Database Structure

**Database Name:** `samadhan`

The application uses MySQL to store and manage its data.

Database Tables::

| Table Name          | Description                       |
| ------------------- | --------------------------------- |
| `users`             | Stores user information           |
| `complaints`        | Stores complaint records          |
| `complaint_updates` | Stores complaint progress updates |
| `departments`       | Stores department information     |
| `feedback`          | Stores feedback information       |

**Database File:** `install.sql`

The SQL file contains the database setup required to initialize the project.

⚙️ Installation & Setup

Follow these steps to run Samadhan on your local machine using WampServer.

1. Install WampServer

Download WampServer from:

[https://www.wampserver.com/](https://www.wampserver.com/)

Install and start WampServer.

Make sure the server is running successfully.

2. Download the Project

Clone the GitHub repository:

```bash
git clone https://github.com/YOUR-USERNAME/Samadhan.git
```

Alternatively, download the repository as a ZIP file and extract it.

3. Configure Project Directory

Copy the `Samadhan` project folder into:

```text
C:\wamp64\www\
```

4. Start WampServer

Make sure the following services are running:

- Apache
- MySQL

5. Create the Database

1. Open your browser.
2. Visit `http://localhost/phpmyadmin`
3. Create a database named `samadhan`.
4. Select the newly created database.
5. Open the Import tab.
6. Select the `install.sql` file.
7. Click Import.

6. Configure Database Connection

Open `config.php` and configure your MySQL connection details.

Example configuration:

```php
$host = "localhost";
$user = "root";
$password = "";
$database = "samadhan";
```

Update the credentials according to your local MySQL configuration.

7. Run the Application

Open your browser and visit:

```text
http://localhost/Samadhan/
```

The Samadhan Complaint Management System should now be accessible locally.

📸 Project Screenshots

- Homepage
- Login and Registration
- Citizen Management
- Complaint Management
- Department Management
- Staff Management
- Reports

🎯 Project Objectives

- Simplify the complaint submission process.
- Organize complaint-related information.
- Support department-wise complaint management.
- Provide a centralized complaint management platform.
- Improve the organization of complaint updates and feedback.

## 🔮 Future Enhancements

- Email and SMS Notifications.
- Advanced Complaint Tracking.
- Interactive Analytics Dashboard.
- Improved Search and Filtering.
- Additional Security Enhancements.

👩‍💻 Developer

**Samadhan – Complaint Management System**

Developed with:

HTML | CSS | JavaScript | PHP | MySQL

---

\<p align="center">
&#x20; \<strong>Thank you for visiting Samadhan!\</strong>
&#x20; \<br>
&#x20; If you find this project useful, consider giving it a ⭐ on GitHub.
\</p>
