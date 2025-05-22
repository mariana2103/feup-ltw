<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Meet Our Team</title>
  <style>
  </style>
</head>
<body>
  <div class="container">
    <h1>Meet Our Team</h1>
    <div class="team-grid">
      <?php
        $team = [
          ["name" => "Mariana", "role" => "Project Manager", "image" => "images/mariana.jpg"],
          ["name" => "Tomás", "role" => "Backend Developer", "image" => "images/tomas.jpg"],
          ["name" => "Joana", "role" => "Frontend Developer", "image" => "images/joana.jpg"],
          ["name" => "Rui", "role" => "UI/UX Designer", "image" => "images/rui.jpg"],
        ];

        foreach ($team as $member) {
          echo "<div class='member-card'>
                  <img src='{$member['image']}' alt='{$member['name']}'>
                  <div class='member-name'>{$member['name']}</div>
                  <div class='member-role'>{$member['role']}</div>
                </div>";
        }
      ?>
    </div>
  </div>
</body>
</
