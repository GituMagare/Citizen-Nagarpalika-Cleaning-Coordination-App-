<?php
require __DIR__ . "/auth.php";
require __DIR__ . "/db.php";

// Already logged in? No need to sign up again.
if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$old = ["full_name" => "", "email" => "", "phone" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $errors[] = "Your session expired. Please try again.";
    }

    $full_name        = trim($_POST["full_name"] ?? "");
    $email            = trim($_POST["email"] ?? "");
    $phone            = trim($_POST["phone"] ?? "");
    $password         = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    $old = ["full_name" => $full_name, "email" => $email, "phone" => $phone];

    if ($full_name === "" || mb_strlen($full_name) < 3) {
        $errors[] = "Enter your full name (at least 3 characters).";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email address.";
    }
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        $errors[] = "Enter a valid 10-digit Indian mobile number.";
    }
    if (mb_strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (!$errors) {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? OR phone = ?");
        $check->bind_param("ss", $email, $phone);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = "An account with this email or phone already exists. Try logging in instead.";
        }
        $check->close();
    }

    if (!$errors) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'citizen')"
            );
            $stmt->bind_param("ssss", $full_name, $email, $phone, $password_hash);
            $stmt->execute();
            $new_user_id = $stmt->insert_id;
            $stmt->close();

            // An empty profile row so the "complete your profile" check works right away
            $profileStmt = $conn->prepare("INSERT INTO user_profiles (user_id) VALUES (?)");
            $profileStmt->bind_param("i", $new_user_id);
            $profileStmt->execute();
            $profileStmt->close();

            // Log the new user straight in
            session_regenerate_id(true);
            $_SESSION["user_id"] = $new_user_id;
            $_SESSION["user"] = [
                "id" => $new_user_id,
                "full_name" => $full_name,
                "email" => $email,
                "phone" => $phone,
                "role" => "citizen",
                "ward_name" => null,
                "profile_complete" => false,
            ];

            header("Location: profile.php");
            exit;

        } catch (mysqli_sql_exception $e) {
            error_log("Signup failed: " . $e->getMessage());
            $errors[] = "Something went wrong while creating your account. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign up | Chopda Nagarpalika</title>
<link href="https://fonts.googleapis.com/css2?family=Mukta:wght@400;600;800&display=swap" rel="stylesheet">
<style>
  :root {
    --ink: #17212B; --muted: #4B5B68; --paper: #F3F6F8; --white: #fff;
    --signal: #0F4C81; --signal-deep: #0A3559; --signal-tint: #E6EFF7;
    --marigold: #F5A300; --line: #C8D3DB; --field-line: #8797A4; --alert: #B3261E;
  }
  * { box-sizing: border-box; }
  body { margin: 0; background: var(--paper); color: var(--ink); font-family: "Mukta", "Segoe UI", system-ui, sans-serif; }
  .wrap { max-width: 460px; margin: 40px auto 80px; padding: 0 20px; }
  .card { background: var(--white); border: 1px solid var(--line); border-radius: 6px; padding: 28px; }
  h1 { font-size: 1.6rem; font-weight: 800; color: var(--signal-deep); margin: 0 0 4px; }
  .sub { color: var(--muted); margin: 0 0 20px; }
  .field { margin-bottom: 16px; }
  label { display: block; font-weight: 600; margin-bottom: 6px; }
  input {
    width: 100%; min-height: 46px; padding: 10px 12px; font: inherit;
    border: 1px solid var(--field-line); border-radius: 4px;
  }
  input:focus-visible { outline: 3px solid var(--signal); outline-offset: 1px; }
  .btn {
    width: 100%; min-height: 48px; font: inherit; font-weight: 700;
    background: var(--signal); color: #fff; border: 2px solid var(--signal);
    border-radius: 4px; cursor: pointer; margin-top: 6px;
  }
  .btn:hover { background: var(--signal-deep); border-color: var(--signal-deep); }
  .alerts { background: #FBEAEA; border: 1px solid var(--alert); color: var(--alert);
    border-radius: 4px; padding: 12px 14px; margin-bottom: 18px; font-size: .95rem; }
  .alerts ul { margin: 4px 0 0; padding-left: 18px; }
  .switch { text-align: center; margin-top: 18px; color: var(--muted); }
  .switch a { color: var(--signal); font-weight: 700; text-decoration: none; }
</style>
</head>
<body>

<?php require __DIR__ . "/navbar.php"; ?>

<div class="wrap">
  <div class="card">
    <h1>Create your account</h1>
    <p class="sub">Report cleanliness issues and track their status.</p>

    <?php if ($errors): ?>
      <div class="alerts" role="alert">
        <strong>Please fix the following:</strong>
        <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

      <div class="field">
        <label for="full_name">Full name</label>
        <input type="text" id="full_name" name="full_name" required
               value="<?= htmlspecialchars($old["full_name"]) ?>" autocomplete="name">
      </div>

      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required
               value="<?= htmlspecialchars($old["email"]) ?>" autocomplete="email">
      </div>

      <div class="field">
        <label for="phone">Mobile number</label>
        <input type="tel" id="phone" name="phone" required maxlength="10" pattern="[6-9][0-9]{9}"
               value="<?= htmlspecialchars($old["phone"]) ?>" autocomplete="tel">
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
      </div>

      <div class="field">
        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
      </div>

      <button type="submit" class="btn">Sign up</button>
    </form>

    <p class="switch">Already have an account? <a href="login.php">Log in</a></p>
  </div>
</div>

</body>
</html>
