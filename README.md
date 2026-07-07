<div align="center">
  <img src="https://img.icons8.com/color/96/000000/graduation-cap.png" alt="Smart Campus Logo">
  <h1>Smart Campus Helpdesk</h1>
  <p><strong>An AI-powered, next-generation ticketing system designed specifically for university campuses.</strong></p>
  
  [![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
  [![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
  [![Gemini](https://img.shields.io/badge/Google_Gemini-AI-4285F4?style=for-the-badge&logo=google&logoColor=white)](https://ai.google.dev/)
</div>

<br>

## 🚀 About the Project
The **Smart Campus Helpdesk** is a modern web application built to streamline how students report issues and how administration resolves them. Gone are the days of clunky dropdowns and spammed duplicate tickets. Powered by **Google's Gemini AI**, this helpdesk intelligently categorizes issues, prevents duplicates, and routes tickets to the correct departments instantly.

Designed with a sleek **Glassmorphism UI**, it provides an incredibly smooth experience for both students and administrators.

---

## ✨ Key Features

### 🤖 1. AI Auto-Categorization (Gemini API)
Students simply type a description of their issue (e.g., *"There is a water leak in Room 402"*). The system uses the Google Gemini AI API in the background to **automatically deduce the category** (Facility) and **priority** (High). No manual dropdowns required!

### 🚫 2. Smart Duplicate Prevention (Live Search)
To prevent the admin from receiving 50 tickets about the same broken Wi-Fi router, the system features an AJAX-powered live search. As a student types their issue subject, it searches the database for similar unresolved tickets and suggests **"Upvoting"** the existing ticket instead of creating a new one.

### 📧 3. Automated Department Routing (PHPMailer)
Admins can forward tickets directly to department-specific email addresses (e.g., IT, Hostel Management, Academics) with a single click. The system uses **PHPMailer** to securely send HTML-formatted emails, automatically attaching any images or PDFs the student uploaded.

### 💬 4. Integrated AI Chatbot
A context-aware AI chatbot is embedded into the dashboard. It can answer common student questions about campus policies or guide them on how to resolve basic issues without ever needing to submit a ticket.

### 🔐 5. Secure Authentication & Settings
- **Password Hashing:** All student and admin passwords are encrypted using `password_hash()` for maximum security.
- **Dynamic Settings:** Admins can configure their SMTP email credentials and Gemini API keys directly from the Admin Settings UI, securely saving them to the database so they are **never hardcoded** in the source code.

### 🎨 6. Premium UI/UX Design
Built purely with Vanilla CSS, the application features a stunning **Glassmorphism** design language. It includes interactive modals, smooth animations, animated toast notifications, and a highly responsive layout.

---

## 🛠️ Technology Stack
- **Frontend:** HTML5, Vanilla CSS, Vanilla JavaScript, FontAwesome
- **Backend:** PHP (Procedural & Object-Oriented)
- **Database:** MySQL
- **Integrations:** Google Gemini API (for AI), PHPMailer (for SMTP Emails)

---

## 📂 Installation & Setup

1. **Clone the repository**
   ```bash
   git clone https://github.com/PriyanshuMishra86/smart-campus-helpdesk.git
   ```
2. **Setup the Database**
   - Create a new MySQL database named `smart Campus`.
   - Import the provided SQL structure.
3. **Configure the Application**
   - Update `partials/db_connect.php` with your database credentials.
   - Log into the Admin panel and navigate to **Settings**.
   - Input your **Google Gemini API Key** and your **Gmail App Password** (for SMTP).
4. **Run the Application**
   - Start your local server (XAMPP/WAMP) and navigate to the project directory in your browser.

---

## 🤝 Contributing
Contributions, issues, and feature requests are welcome! Feel free to check the issues page if you want to contribute.

## 📝 License
This project is open-source and available under the [MIT License](LICENSE).
