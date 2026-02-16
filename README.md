# 🛒 Ecommerce-Vuln — Vulnerable E-Commerce Application (PHP + MySQL)

> A deliberately insecure full-stack shopping platform built for **ethical hacking practice, security research, and OWASP Top 10 learning**.

⚠️ **Educational Purpose Only**  
This project intentionally contains security vulnerabilities.  
Do NOT deploy on public servers or use real credentials.

---

## 📖 About The Project
**ecommerce-vuln** simulates a real-world production shopping website including multiple user roles, order workflow, checkout process and dashboards.

The application is designed to help:
- Cybersecurity students
- SOC analysts
- Bug bounty beginners
- Web penetration testers

learn how vulnerabilities exist in actual business logic rather than simple demo pages.

Unlike basic labs, this project contains **attack chains** (Account takeover → privilege escalation → data theft → RCE).

---

## 🧠 What You Can Learn
- Manual Web Pentesting Methodology
- Business Logic Exploitation
- Broken Access Control
- Authentication Attacks
- Exploit Chaining
- Secure Coding Awareness

---

## 🧰 Tech Stack

| Layer | Technology |
|------|------|
| Frontend | HTML, CSS, JavaScript, Bootstrap |
| Backend | Core PHP |
| Database | MySQL |
| Web Server | Apache (XAMPP) |
| Mail | PHPMailer |
| Architecture | Multi-Role Web Application |

---

## 👥 Application Roles

| Role | Description |
|----|----|
| Customer | Shopping, cart, checkout, orders |
| Seller | Manage products & inventory |
| Admin | Manage users & system |
| Delivery | Order tracking workflow |

---

## 📂 Project Structure

ecommerce-vuln/
│
├── config/ # Database configuration
├── customer/ # Customer panel
├── seller/ # Seller dashboard
├── admin/ # Admin dashboard
├── delivery/ # Delivery panel
├── uploads/ # User uploaded files
│
├── login.php
├── register.php
├── cart.php
├── checkout.php
├── payment-gateway.php
├── product-details.php
├── wishlist.php
├── search.php
├── reset-password.php
│
├── schema.sql
├── sample-data.sql
└── README.md


---

## ⚙️ Installation (Local Lab Setup)

### 1. Install XAMPP
https://www.apachefriends.org

Start:
- Apache
- MySQL

---

### 2. Clone Repository
```bash
git clone https://github.com/kc14042005/ecommerce-vuln.git
Move project to:

C:\xampp\htdocs\ecommerce-vuln
3. Setup Database
Open:

http://localhost/phpmyadmin
Create database:

ecommerce_vuln
Import:

schema.sql
sample-data.sql
4. Configure Connection
Edit config/db.php

$host = "localhost";
$user = "root";
$pass = "";
$db   = "ecommerce_vuln";

$conn = mysqli_connect($host,$user,$pass,$db);
5. Run Application
http://localhost/ecommerce-vuln
🧪 Included Vulnerabilities
Authentication
SQL Injection Login Bypass

Weak Password Reset

Username Enumeration

Session Misconfiguration

Authorization
IDOR (Order & Profile Access)

Privilege Escalation

Admin Panel Bypass

Role Manipulation

Injection
SQL Injection

Search Injection

Stored Input Injection

Cross-Site Scripting
Stored XSS (Reviews)

Reflected XSS (Search)

DOM-based XSS

File Upload
Malicious File Upload

Web Shell Upload

MIME Bypass

Business Logic
Price Manipulation

Negative Checkout

Order Workflow Abuse

Advanced
CSRF

Sensitive Data Exposure

Broken Access Control

🎯 Example Attack Scenarios
Scenario	Attack Chain
Account Takeover	Reset password brute force
Become Admin	Modify role parameter
Free Purchase	Price tampering
Data Theft	IDOR enumeration
Remote Code Execution	Upload web shell
Session Hijacking	Stored XSS
🛠 Recommended Tools
Burp Suite Community Edition

OWASP ZAP

sqlmap

ffuf

Postman

⚠️ Legal Disclaimer
This software is intentionally vulnerable.

You may use it only for:

Localhost practice

Personal labs

Classroom training

You must NOT:

Deploy publicly

Attack real systems

Use real payment details

📚 Educational Objective
Understanding vulnerabilities in a controlled environment helps developers and security engineers build secure systems in real life.

📜 License
Educational Use Only — Not for production deployment.

👨‍💻 Author
Kishan Chauhan
Cybersecurity Learning Project


---

If you want next level (what makes security repos stand out):  
I can create **WRITEUP.md (step-by-step exploit guide)** — that massively boosts GitHub profile quality.
::contentReference[oaicite:0]{index=0}
