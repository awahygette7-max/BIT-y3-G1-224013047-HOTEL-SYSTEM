# Online Hotel Feedback System

## 1. Project Overview

The **Online Hotel Feedback System** is a web-based application developed to allow guests to share their experiences and rate hotels. It also enables hotel management to view guest feedback, respond to comments, and manage hotel information.

The system helps improve communication between guests and hotel management by providing a simple platform for submitting and managing feedback.

## 2. Project Objectives

The main objectives of this project are to:

- Allow guests to submit hotel feedback and ratings.
- Enable managers to view and respond to guest feedback.
- Allow managers to manage hotel information.
- Allow guests to manage their submitted reviews.
- Provide administrators with access to system management.
- Calculate and display hotel ratings based on guest feedback.

## 3. Main Features

### Guest Features

- View available hotels.
- Explore hotel details.
- Submit feedback and ratings.
- View submitted feedback.
- Update or delete their own reviews after identity verification.
- View responses from hotel management.

### Manager Features

- Access the manager dashboard.
- Add, update, view, and delete hotels.
- View guest information.
- Update and delete guest records.
- View all submitted feedback.
- Filter feedback into responded and awaiting responses.
- Respond to guest feedback.
- Delete feedback when necessary.

### Administrator Features

- Access the administrator dashboard.
- Manage system users and their accounts.

### Authentication and Security

- Secure manager and administrator login.
- Password hashing and verification.
- Session management.
- Role-based access control.
- CSRF protection.
- Input validation and output escaping.

## 4. Technologies Used

The project was developed using:

| Technology | Purpose |
|---|---|
| HTML5 | Web page structure |
| CSS3 | Website styling and layout |
| JavaScript | Client-side interaction |
| PHP | Server-side programming |
| MySQL | Database management |
| PDO | Secure database communication |
| XAMPP | Local development environment |
| Git and GitHub | Version control and project hosting |

## 5. Database Design

The project uses a MySQL database named `spms`.

It contains four main tables:

1. **users** – Stores administrator and manager account information.
2. **hotels** – Stores hotel information and ratings.
3. **guests** – Stores guest information.
4. **feedbacks** – Stores guest ratings, comments, and management responses.

The tables are connected using primary keys and foreign keys to maintain relationships between the records.

## 6. Project Folder Structure

```text
hotel-feedback-system/
│
├── admin/
├── assets/
├── authentication/
├── config/
├── css/
├── databases/
├── guest/
├── images/
├── includes/
├── manager/
│
├── about.php
├── hotel-details.php
├── index.php
└── README.md
```

## 7. Installation and Setup

Follow these steps to run the project locally:

1. Install XAMPP on your computer.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Copy the project folder into the `htdocs` directory.
4. Open phpMyAdmin in your browser.
5. Create or select the database named `spms`.
6. Import the provided SQL files from the `databases` folder, such as `schema.sql` and `seed.sql`, if included.
7. Check the database connection settings in `config/database.php`.
8. Open the project in your browser using:

   `http://localhost/hotel-feedback-system/`

## 8. Main Application Pages

| Page | Description |
|---|---|
| Home Page | Displays available hotels. |
| About Page | Explains the purpose of the system. |
| Hotel Details | Displays hotel information and guest reviews. |
| Guest Feedback | Allows guests to submit ratings and comments. |
| Manage Reviews | Allows guests to manage their own submitted reviews. |
| Login Page | Allows managers and administrators to sign in. |
| Manager Dashboard | Provides access to manager functions. |
| Feedback Management | Allows managers to view and respond to feedback. |
| Guest Management | Allows managers to manage guest records. |
| Hotel Management | Allows managers to manage hotel records. |
| Admin Dashboard | Provides access to administrator functions. |

## 9. Testing

The application should be tested to verify that its main functions work correctly.

Important testing areas include:

- Guest feedback submission.
- Hotel rating calculations.
- Guest review updates and deletion.
- Manager login and authentication.
- Hotel management operations.
- Guest management operations.
- Feedback response management.
- Access restrictions for different user roles.

Actual testing results should be recorded after performing the tests.

## 10. Project Purpose

This project was developed as part of the Bachelor of Information Technology (BIT) academic programme. It demonstrates the application of web development, database management, authentication, and software development concepts to solve a practical problem in the hotel industry.

## 11. Project Demonstration Video

A demonstration video of the Online Hotel Feedback System is available below. It presents the main features of the application and shows how guests and hotel managers interact with the system.

**Watch the Project Demonstration:**

[▶ Click here to watch the Hotel Feedback System demonstration](https://drive.google.com/file/d/1_95ILHMSpCkEGDllM9cfL6WhuQtQ1cDT/view?usp=drive_link)

## 12. Author Information

**Student Name:** ISHIMWE AWA HYGETTE  
**Registration Number:** 224013047  
**Academic Year:** 2026–2027  
**Project Title:** Online Hotel Feedback System