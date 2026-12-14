<?php
require __DIR__ . "/auth.php";
require __DIR__ . "/db.php";

if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$old_identifier = "";

// Simple login attempt throttling, per browser session
$_SESSION["login_attempts"] = $_SESSION["login_attempts"] ?? 0;
$_SESSION["login_locked_until"] = $_SESSION["login_locked_until"] ?? 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $errors[] = "Your session expired. Please try again.";
    }

    if (time() < $_SESSION["login_locked_until"]) {
        $wait = $_SESSION["login_locked_until"] - time();
        $errors[] = "Too many attempts. Please wait $wait seconds and try again.";
    }

    $identifier = trim($_POST["identifier"] ?? ""); // email or phone
    $password   = $_POST["password"] ?? "";
    $old_identifier = $identifier;

    if ($identifier === "" || $password === "") {
        $errors[] = "Enter your email (or mobile number) and password.";
    }

    if (!$errors) {
        $stmt = $conn->prepare(
            "SELECT id, full_name, email, phone, password_hash, role, is_active
             FROM users WHERE email = ? OR phone = ? LIMIT 1"
        );
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user["password_hash"])) {
            $_SESSION["login_attempts"]++;
            if ($_SESSION["login_attempts"] >= 5) {
                $_SESSION["login_locked_until"] = time() + 60;
                $_SESSION["login_attempts"] = 0;
            }
            $errors[] = "Incorrect email/phone or password.";
        } elseif (!$user["is_active"]) {
            $errors[] = "This account has been disabled. Contact the Nagarpalika office.";
        } else {
            $_SESSION["login_attempts"] = 0;

            // Ward name and profile_complete, for the nav bar
            $pStmt = $conn->prepare(
                "SELECT p.profile_complete, w.ward_name
                 FROM user_profiles p LEFT JOIN wards w ON w.id = p.ward_id
                 WHERE p.user_id = ?"
            );
            $pStmt->bind_param("i", $user["id"]);
            $pStmt->execute();
            $profile = $pStmt->get_result()->fetch_assoc() ?: ["profile_complete" => 0, "ward_name" => null];
            $pStmt->close();

            session_regenerate_id(true);
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user"] = [
                "id" => $user["id"],
                "full_name" => $user["full_name"],
                "email" => $user["email"],
                "phone" => $user["phone"],
                "role" => $user["role"],
                "ward_name" => $profile["ward_name"],
                "profile_complete" => (bool)$profile["profile_complete"],
            ];

            $upd = $conn->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?");
            $upd->bind_param("i", $user["id"]);
            $upd->execute();
            $upd->close();

            $destinations = [
                "admin" => "admin_dashboard.php",
                "staff" => "staff_dashboard.php",
                "citizen" => "index.php",
            ];
            header("Location: " . ($destinations[$user["role"]] ?? "index.php"));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Log in | Chopda Nagarpalika</title>
<link href="https://fonts.googleapis.com/css2?family=Mukta:wght@400;600;800&display=swap" rel="stylesheet">
<style>
  :root {
    --ink: #17212B; --muted: #4B5B68; --paper: #F3F6F8; --white: #fff;
    --signal: #0F4C81; --signal-deep: #0A3559; --signal-tint: #E6EFF7;
    --marigold: #F5A300; --line: #C8D3DB; --field-line: #8797A4; --alert: #B3261E;
  }
  * { box-sizing: border-box; }
  body { margin: 0; background: var(--paper); color: var(--ink); font-family: "Mukta", "Segoe UI", system-ui, sans-serif; }
  .wrap { max-width: 420px; margin: 40px auto 80px; padding: 0 20px; }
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
    <h1>Log in</h1>
    <p class="sub">Track your complaints and report new issues.</p>

    <?php if ($errors): ?>
      <div class="alerts" role="alert">
        <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

      <div class="field">
        <label for="identifier">Email or mobile number</label>
        <input type="text" id="identifier" name="identifier" required
               value="<?= htmlspecialchars($old_identifier) ?>" autocomplete="username">
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
      </div>

      <button type="submit" class="btn">Log in</button>
    </form>

    <p class="switch">New here? <a href="signup.php">Create an account</a></p>
  </div>
</div>

</body>
</html>
