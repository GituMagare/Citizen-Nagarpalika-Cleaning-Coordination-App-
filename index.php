<?php
require __DIR__ . "/auth.php";
require_login();
$me = current_user();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Dashboard | Chopda Nagarpalika</title>
<style>body{margin:0;background:#f3f6f8;color:#17212b;font:16px/1.5 system-ui,sans-serif}.wrap{max-width:900px;margin:40px auto;padding:0 20px}.card{background:white;border:1px solid #c8d3db;border-radius:8px;padding:26px;margin:18px 0}.btn{display:inline-block;background:#0f4c81;color:white;padding:12px 18px;border-radius:5px;text-decoration:none;font-weight:700}.muted{color:#4b5b68}</style></head><body>
<?php require __DIR__ . "/navbar.php"; ?>
<main class="wrap"><div class="card"><h1>Welcome, <?= htmlspecialchars($me["full_name"]) ?>!</h1><p class="muted">Citizen Nagarpalika Cleaning Coordination App</p>
<?php if (empty($me["profile_complete"])): ?><p>Complete your profile before reporting a cleanliness issue.</p><a class="btn" href="profile.php">Complete Profile</a><?php else: ?><p>Report a cleanliness problem in your ward and help keep Chopda clean.</p><a class="btn" href="complaint_forms.php">Report a Cleaning Issue</a><?php endif; ?></div>
<div class="card"><h2>Account</h2><p>Email: <?= htmlspecialchars($me["email"]) ?></p><p>Mobile: <?= htmlspecialchars($me["phone"]) ?></p><a href="logout.php">Log out</a></div></main></body></html>