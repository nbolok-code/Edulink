Edulink
A mobile and web application connecting students and lecturers, enabling timetable viewing, announcements, assignment tracking, and more.

🚀 Getting Started (For WAMP Server)
Important Note:
The application starts at index.php when running on WAMP Server.
Make sure you place your project in WAMP's www directory and access it via:

text
http://localhost/your-project-folder/
📁 Project Structure (Recommended for WAMP)
text
your-project-folder/
│
├── index.php                    ← MAIN ENTRY POINT (Starts here)
├── login.php
├── register.php
├── dashboard.php
├── config.php
├── functions.php
│
├── css/
│   └── style.css
├── js/
│   └── script.js
├── images/
│
├── .gitignore
└── README.md
⚙️ WAMP Setup Instructions
Place project in WAMP's www folder:

text
C:\wamp64\www\edulink\
Start WAMP Server (ensure it's green)

Access the application:

text
http://localhost/edulink/
This will automatically load index.php

Database Setup:

Open phpMyAdmin: http://localhost/phpmyadmin

Import your database if you have a .sql file

Update config.php with your database credentials
 
