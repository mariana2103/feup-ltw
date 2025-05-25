<?php
session_start();
require_once '../config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Membership - FreeLynk</title>
<link rel="stylesheet" href="../assets/css/style.css" />
</head>
<body>
<div class="page-wrapper">
  <?php include '../includes/nav.php'; ?>

  <main class="main-container page-content">
    <div class="freelynk-about-wrapper">
      <header class="info-header">
        <h1>Membership Benefits</h1>
        <p>Choose the membership that fits you best and unlock exclusive features to enhance your freelancing experience on FreeLynk.</p>
      </header>

      <div class="info-container">
        <section class="info-section" id="for-users">
          <h2>For Users</h2>
          <p>As a member using FreeLynk to find freelance services, you get:</p>
          <ul>
            <li><strong>Faster Delivery:</strong> Priority in project matching and quicker response times from top freelancers.</li>
            <li><strong>Exclusive Discounts:</strong> Access to special promotions and discounts on premium services.</li>
            <li><strong>Advanced Support:</strong> Dedicated customer support to help with your projects anytime.</li>
            <li><strong>Personalized Recommendations:</strong> Tailored service suggestions based on your past projects and preferences.</li>
          </ul>
        </section>

        <section class="info-section" id="for-sellers">
          <h2>For Sellers</h2>
          <p>If you are a freelancer or service provider, membership brings powerful advantages to promote and grow your business:</p>
          <ul>
            <li><strong>Promote Your Services:</strong> Featured listings that increase your visibility to potential clients.</li>
            <li><strong>Priority Bidding:</strong> Early access to new projects and the ability to bid before non-members.</li>
            <li><strong>Analytics Dashboard:</strong> Insights into your profile views, bids, and client feedback to optimize your offers.</li>
            <li><strong>Exclusive Training:</strong> Access to webinars and resources to improve your skills and marketing.</li>
          </ul>
        </section>

        <section class="info-section" id="general-benefits">
          <h2>General Benefits for All Members</h2>
          <p>Regardless of your role, as a FreeLynk member, you enjoy:</p>
          <ul>
            <li>Access to an active community of freelancers and clients worldwide.</li>
            <li>Regular updates and feature releases tailored to member feedback.</li>
            <li>Security and privacy guarantees to protect your data and transactions.</li>
            <li>Opportunities to participate in exclusive events and contests.</li>
          </ul>
        </section>

        <?php if (isset($_SESSION['user_id'])): ?>
        <section class="info-section" id="become-member">
          <h2>Ready to Upgrade?</h2>
          <p>You're just one step away from unlocking premium features.</p>
          <a href="/account/become-member.php" class="btn-membership">Become a Member</a>
        </section>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
