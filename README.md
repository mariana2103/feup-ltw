# LTW Project - Freelance Marketplace

A web-based freelance marketplace platform built with PHP, HTML, CSS, and JavaScript.

## Features

**User:**
- [x] Register a new account
- [x] Log in and out
- [x] Edit their profile, including their name, username, password, and email

**Freelancers:**
- [x] List new services, providing details such as category, pricing, delivery time, and service description, along with images or videos
- [x] Track and manage their offered services
- [x] Respond to inquiries from clients regarding their services and provide custom offers if needed
- [x] Mark services as completed once delivered

**Clients:**
- [x] Browse services using filters like category, price, and rating
- [x] Engage with freelancers to ask questions or request custom orders
- [x] Hire freelancers and proceed to checkout (simulate payment process)
- [x] Leave ratings and reviews for completed services

**Admins:**
- [x] Elevate a user to admin status
- [x] Introduce new service categories and other pertinent entities
- [x] Oversee and ensure the smooth operation of the entire system

**Extra:**
- [x] Real-time chat system between buyers and sellers
- [x] Image carousel for service galleries
- [x] Password reset functionality
- [x] Service categories and filtering
- [x] User profile picture uploads
- [x] Become a seller functionality

## Tech Stack

- **Backend**: PHP with PDO (SQLite)
- **Frontend**: HTML5, CSS3, JavaScript
- **Database**: SQLite
- **File Uploads**: Image handling for profiles and services

## Project Structure

```
projeto/
├── account/           # Authentication pages
├── admin/            # Admin management pages
├── assets/           # CSS, images, static files
├── database/         # Database files
├── includes/         # Reusable components (nav, footer)
├── orders/           # Order processing
├── profile/          # User profile management
├── services/         # Service management & chat
├── uploads/          # User uploaded files
└── config.php        # Database configuration
```

## Running

```bash
sqlite3 database/marketplace.db < database/database.sql
php -S localhost:9000
```

## Credentials

-Maria Beatriz Martins      up202208536@edu.fe.up.pt 
-Mariana Almeida            up202405731@edu.fe.up.pt
-Rodrigo Rocha              up202305891@edu.fe.up.pt 

## Database Schema

See UML class diagram below for database structure.

<p align="center">
<img src="uml/classuml.png" />
</p>