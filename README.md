# Email Verification using OTP - PHP Project

A complete PHP project for email verification using OTP (One-Time Password) without any framework.

## Features

- User Registration with Email and Password
- OTP Generation (6-digit)
- Email Sending using PHPMailer (SMTP)
- OTP Verification with Expiry Time (10 minutes)
- Success Page after Verification
- Clean Bootstrap UI

## Tech Stack

- PHP (No Framework)
- MySQL Database
- PHPMailer for SMTP Email Sending
- Bootstrap 5 for Frontend

## Project Structure

```
/project
├── /config
│   └── db.php              # Database configuration
├── /phpmailer               # PHPMailer library
│   ├── PHPMailer.php
│   ├── SMTP.php
│   ├── Exception.php
│   └── PHPMailerAutoload.php
├── email_verification_schema.sql  # Database schema
├── register.php             # Registration page
├── send_otp.php             # OTP generation and sending
├── send_otp_mail.php        # OTP generation and sending via email
├── verify.php               # OTP verification
└── success.php              # Success page
```

## Installation Instructions

### Prerequisites

- XAMPP/WAMP/Laragon installed
- PHP 7.0 or higher
- MySQL database

### Setup Steps

1. **Clone or Download the Project**
   - Place all files in your web server directory (e.g., `htdocs/email-verification`)

2. **Import Database Schema**
   - Open phpMyAdmin
   - Create a new database named `email_verification_db`
   - Import the `email_verification_schema.sql` file

3. **Configure Database**
   - Open `config/db.php`
   - Update database credentials if needed:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     define('DB_NAME', 'email_verification_db');
     ```

4. **Setup PHPMailer**
   - Download PHPMailer library from https://github.com/PHPMailer/PHPMailer
   - Extract and place all PHPMailer files in the `/phpmailer` directory

5. **Configure SMTP Settings**
   - Open `send_otp_mail.php`
   - Update SMTP settings with your Gmail credentials:
     ```php
     $mail->Username   = 'yourgmail@gmail.com';  // Your Gmail address
     $mail->Password   = 'your Gmail App Password';  // Your Gmail App Password
     ```

6. **Run the Project**
   - Start Apache and MySQL services
   - Navigate to `http://localhost/email-verification/register.php`

## How It Works

1. **Registration**
   - User fills in email and password
   - Data saved to database with `email_verified = 0`
   - Redirected to OTP sending page

2. **OTP Generation & Sending**
   - 6-digit OTP generated
   - Expiry set to 10 minutes from now
   - OTP saved to database
   - Email sent to user's email address using PHPMailer

3. **OTP Verification**
   - User enters received OTP
   - System checks OTP against database
   - Verifies OTP is not expired
   - If valid, updates `email_verified = 1`

4. **Success**
   - User redirected to success page
   - Email is now verified

## Security Notes

- Passwords are hashed using `password_hash()`
- OTP expires after 10 minutes
- OTP is cleared after successful verification
- Prepared statements used to prevent SQL injection

## Customization

To use with other email providers, modify the SMTP settings in `send_otp_mail.php`:

```php
$mail->Host       = 'smtp.yourprovider.com';
$mail->Port       = 587;  // or 465 for SSL
$mail->SMTPSecure = 'tls'; // or 'ssl'
```

## Troubleshooting

1. **Email Not Sending**
   - Check SMTP credentials
   - Ensure "Less Secure Apps" is enabled or use App Password for Gmail
   - Verify firewall settings

2. **Database Connection Error**
   - Check database credentials in `config/db.php`
   - Ensure MySQL service is running

3. **OTP Expired**
   - Resend OTP using the resend link
   - Check system time is correct

## License

This project is open source and available under the MIT License.