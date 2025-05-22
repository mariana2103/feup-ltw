<?php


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
        <li><a href="<?php echo $base_path; ?>/info/about.php">Our Story</a></li>
        <li><a href="<?php echo $base_path; ?>/info/team.php">Our Team</a></li>
      </ul>
    </div>
    
    <div class="footer-section">
      <h3>For Clients</h3>
      <ul>
        <li><a href="<?php echo $base_path; ?>/pages/services.php">Browse Services</a></li>
        <li><a href="<?php echo $base_path; ?>/pages/categories.php">Browse Categories</a></li>
      </ul>
    </div>
    
    <div class="footer-section">
      <h3>For Freelancers</h3>
      <ul>
        <li><a href="<?php echo $base_path; ?>/profile/seller_setup.php">Become a Seller</a></li>
        <li><a href="<?php echo $base_path; ?>/info/community.php">Community</a></li>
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
    </div>
  </div>
  
  <div class="footer-bottom">
    <p>&copy; <?php echo date('Y'); ?> Freelance Marketplace. All rights reserved.</p>
    <p>
      <a href="<?php echo $base_path; ?>/info/terms.php">Terms of Service</a>
      <a href="<?php echo $base_path; ?>/info/privacy.php">Privacy Policy</a>
    </p>
  </div>
</footer>

<!-- Font to get the social icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-z3gLpd7yknf1YoNbCzqRKc4qyor8gaKU1qmn+CShxbuBusANI9QpRohGBreCFkKxLhei6S9CQXFEbbKuqLg0DA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</body>
</html>
