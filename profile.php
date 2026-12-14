<?php
require __DIR__ . "/auth.php";
require __DIR__ . "/db.php";
require_login();

$userId = current_user()["id"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$errors = [];

// Load current values (address etc. may already exist from a previous save)
$stmt = $conn->prepare("SELECT address, ward_id, pincode, gender, dob FROM user_profiles WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc() ?: [];
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $errors[] = "Your session expired. Please try again.";
    }

    $address = trim($_POST["address"] ?? "");
    $ward_id = (int)($_POST["ward_id"] ?? 0);
    $pincode = trim($_POST["pincode"] ?? "");
    $gender  = $_POST["gender"] ?? "";
    $dob     = $_POST["dob"] ?? "";

    $profile = compact("address", "ward_id", "pincode", "gender", "dob"); // repopulate form on error

    if ($address === "") $errors[] = "Enter your address.";
    if ($ward_id <= 0) $errors[] = "Select your ward.";
    if (!preg_match('/^\d{6}$/', $pincode)) $errors[] = "Enter a valid 6-digit pincode.";
    if (!in_array($gender, ["female", "male", "other"], true)) $errors[] = "Select your gender.";
    if (!$dob || $dob > date("Y-m-d")) $errors[] = "Enter a valid date of birth.";

    if (!$errors) {
        $stmt = $conn->prepare(
            "UPDATE user_profiles SET address = ?, ward_id = ?, pincode = ?, gender = ?, dob = ? WHERE user_id = ?"
        );
        // types: address(s) ward_id(i) pincode(s) gender(s) dob(s) user_id(i)
        $stmt->bind_param("sisssi", $address, $ward_id, $pincode, $gender, $dob, $userId);
        $stmt->execute();
        $stmt->close();

        // Refresh the session copy so the nav bar updates immediately
        $wardStmt = $conn->prepare("SELECT ward_name FROM wards WHERE id = ?");
        $wardStmt->bind_param("i", $ward_id);
        $wardStmt->execute();
        $wardName = $wardStmt->get_result()->fetch_assoc()["ward_name"] ?? null;
        $wardStmt->close();

        $_SESSION["user"]["ward_name"] = $wardName;
        $_SESSION["user"]["profile_complete"] = true;

        header("Location: index.php");
        exit;
    }
}

$wards = $conn->query("SELECT id, ward_name FROM wards ORDER BY ward_no");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Complete your profile | Chopda Nagarpalika</title>
<link href="https://fonts.googleapis.com/css2?family=Mukta:wght@400;600;800&display=swap" rel="stylesheet">
<style>
  :root {
    --ink:#17212B; --muted:#4B5B68; --paper:#F3F6F8; --white:#fff;
    --signal:#0F4C81; --signal-deep:#0A3559; --line:#C8D3DB; --field-line:#8797A4; --alert:#B3261E;
  }
  * { box-sizing: border-box; }
  body { margin:0; background:var(--paper); color:var(--ink); font-family:"Mukta","Segoe UI",system-ui,sans-serif; }
  .wrap { max-width: 480px; margin: 40px auto 80px; padding: 0 20px; }
  .card { background: var(--white); border: 1px solid var(--line); border-radius: 6px; padding: 28px; }
  h1 { font-size: 1.5rem; font-weight: 800; color: var(--signal-deep); margin: 0 0 4px; }
  .sub { color: var(--muted); margin: 0 0 20px; }
  .field { margin-bottom: 16px; }
  label { display:block; font-weight:600; margin-bottom:6px; }
  input, select { width:100%; min-height:46px; padding:10px 12px; font:inherit; border:1px solid var(--field-line); border-radius:4px; background:#fff; }
  .btn { width:100%; min-height:48px; font:inherit; font-weight:700; background:var(--signal); color:#fff; border:2px solid var(--signal); border-radius:4px; cursor:pointer; margin-top:6px; }
  .btn:hover { background: var(--signal-deep); border-color: var(--signal-deep); }
  .alerts { background:#FBEAEA; border:1px solid var(--alert); color:var(--alert); border-radius:4px; padding:12px 14px; margin-bottom:18px; font-size:.95rem; }
  .alerts ul { margin:4px 0 0; padding-left:18px; }
</style>
</head>
<body>

<?php require __DIR__ . "/navbar.php"; ?>

<div class="wrap">
  <div class="card">
    <h1>Complete your profile</h1>
    <p class="sub">We need this before you can report an issue.</p>

    <?php if ($errors): ?>
      <div class="alerts" role="alert">
        <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

      <div class="field">
        <label for="address">Address</label>
        <input type="text" id="address" name="address" required
               value="<?= htmlspecialchars($profile["address"] ?? "") ?>">
      </div>

      <div class="field">
        <label for="ward_id">Ward</label>
        <select id="ward_id" name="ward_id" required>
          <option value="">Select your ward</option>
          <?php while ($w = $wards->fetch_assoc()): ?>
            <option value="<?= $w["id"] ?>" <?= (($profile["ward_id"] ?? null) == $w["id"]) ? "selected" : "" ?>>
              <?= htmlspecialchars($w["ward_name"]) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="field">
        <label for="pincode">Pincode</label>
        <input type="text" id="pincode" name="pincode" required maxlength="6" pattern="\d{6}"
               value="<?= htmlspecialchars($profile["pincode"] ?? "") ?>">
      </div>

      <div class="field">
        <label for="gender">Gender</label>
        <select id="gender" name="gender" required>
          <option value="">Select</option>
          <?php foreach (["female" => "Female", "male" => "Male", "other" => "Other"] as $val => $lab): ?>
            <option value="<?= $val ?>" <?= (($profile["gender"] ?? "") === $val) ? "selected" : "" ?>><?= $lab ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="dob">Date of birth</label>
        <input type="date" id="dob" name="dob" required max="<?= date('Y-m-d') ?>"
               value="<?= htmlspecialchars($profile["dob"] ?? "") ?>">
      </div>

      <button type="submit" class="btn">Save and continue</button>
    </form>
  </div>
</div>

</body>
</html>
