<?php
session_start();
require_once '../config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About FreeLynk - Your Gateway to Freelance Success</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="page-wrapper">
        <?php include '../includes/nav.php'; ?>
        
        <main class="main-container page-content">
        <div class="freelynk-about-wrapper">
        <header class="info-header">
            <h1>Welcome to FreeLynk</h1>
            <p>Your gateway to freelance talent and flexible services. Connect, collaborate, and create amazing things together.</p>
        </header>
        
        <div class="info-container">
            <section class="info-section" id="about">
                <h2>About FreeLynk</h2>
                <p>
                    FreeLynk is a dynamic platform connecting freelancers with clients who need their services. Whether you're a designer, developer, writer, translator, marketer, or consultant — this is the place to showcase your talent and grow your career.
                </p>
                <p>
                    For clients, it's the perfect hub to find skilled professionals who can bring your ideas to life. From startups to Fortune 500 companies, thousands trust FreeLynk to deliver exceptional results.
                </p>
                
            
            </section>

            <section class="info-section" id="how-it-works">
                <h2>How It Works</h2>
                <p>
                    Getting started on FreeLynk is simple and straightforward. Freelancers create comprehensive profiles showcasing their skills, portfolio, and services. Clients can search, filter, and contact freelancers directly, or post detailed job requirements and receive competitive proposals.
                </p>
                <p>
                    Once both parties agree on terms and pricing, the work begins through our secure platform. Built-in messaging, file sharing, milestone tracking, and integrated payment systems ensure smooth project delivery from start to finish.
                </p>
                
            </section>

            <section class="info-section" id="community">
                <h2>Our Community </h2>
                <p>
                    We believe in fostering a trusted and supportive environment where creativity thrives. Our community is built on transparency, constructive feedback, and mutual respect, helping everyone grow both personally and professionally.
                </p>
                <p>
                    From beginner freelancers taking their first steps to seasoned professionals expanding their reach, FreeLynk provides the tools, resources, and connections needed to succeed in the modern gig economy.
                </p>
                
            </section>

            <section class="info-section" id="seller-guide">
                <h2>Success Guide for Freelancers</h2>
                <p>
                    Want to thrive on FreeLynk? Start with a complete, authentic profile that showcases your unique value proposition. Add compelling service descriptions, competitive pricing, and a portfolio that demonstrates your expertise.
                </p>
                <p>
                    Excellence in communication and consistent on-time delivery are key to building your reputation. Outstanding work earns you five-star ratings, repeat clients, and referrals — the foundation of a sustainable freelance business.
                </p>
              
            </section>
        </div>
        </div>
        </div>
    
    <?php include '../includes/footer.php'; ?>
</body>

</html>