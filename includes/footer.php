<?php
/**
 * Footer template for Freelance Marketplace
 * This file is located in the includes subfolder
 * Path: includes/footer.php
 */

// Determine the base path for links
$base_path = '../';
// If this is being included from a file that's already in a subfolder, adjust accordingly
if (strpos($_SERVER['PHP_SELF'], '/account/') !== false || 
    strpos($_SERVER['PHP_SELF'], '/admin/') !== false ||
    strpos($_SERVER['PHP_SELF'], '/services/') !== false) {
    $base_path = '../../';
}
?>

<footer class="footer">
  <div class="footer-container">
    <div class="footer-section">
      <h3>About Us</h3>
      <ul>
        <li><a href="<?php echo $base_path; ?>about.php">Our Story</a></li>
        <li><a href="<?php echo $base_path; ?>team.php">Our Team</a></li>
        <li><a href="<?php echo $base_path; ?>careers.php">Careers</a></li>
        <li><a href="<?php echo $base_path; ?>press.php">Press</a></li>
      </ul>
    </div>
    
    <div class="footer-section">
      <h3>For Clients</h3>
      <ul>
        <li><a href="<?php echo $base_path; ?>how-it-works.php">How It Works</a></li>
        <li><a href="<?php echo $base_path; ?>browse-services.php">Browse Services</a></li>
        <li><a href="<?php echo $base_path; ?>success-stories.php">Success Stories</a></li>
        <li><a href="<?php echo $base_path; ?>faq-clients.php">FAQs</a></li>
      </ul>
    </div>
    
    <div class="footer-section">
      <h3>For Freelancers</h3>
      <ul>
        <li><a href="<?php echo $base_path; ?>become_seller.php">Become a Seller</a></li>
        <li><a href="<?php echo $base_path; ?>seller-guide.php">Seller Guide</a></li>
        <li><a href="<?php echo $base_path; ?>community.php">Community</a></li>
        <li><a href="<?php echo $base_path; ?>faq-sellers.php">FAQs</a></li>
      </ul>
    </div>
    
    <div class="footer-section">
      <h3>Connect With Us</h3>
      <div class="social-icons">
        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="#" aria-label="X (Twitter)"><i class="fab fa-x-twitter"></i></a>
        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
        <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
      </div>
      <h3 style="margin-top: 20px;">Newsletter</h3>
      <form class="newsletter-form" action="<?php echo $base_path; ?>subscribe.php" method="post">
        <input type="email" name="email" placeholder="Your email address" required>
        <button type="submit">Subscribe</button>
      </form>
    </div>
  </div>
  
  <div class="footer-bottom">
    <p>&copy; <?php echo date('Y'); ?> Freelance Marketplace. All rights reserved.</p>
    <p>
      <a href="<?php echo $base_path; ?>terms.php">Terms of Service</a>
      <a href="<?php echo $base_path; ?>privacy.php">Privacy Policy</a>
    </p>
  </div>
</footer>

<!-- Add Font Awesome for social icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-z3gLpd7yknf1YoNbCzqRKc4qyor8gaKU1qmn+CShxbuBusANI9QpRohGBreCFkKxLhei6S9CQXFEbbKuqLg0DA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</body>
</html>