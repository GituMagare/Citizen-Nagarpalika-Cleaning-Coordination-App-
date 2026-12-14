<?php
require __DIR__ . "/auth.php";
require __DIR__ . "/db.php";
require_login();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_SESSION["csrf_token"]) || !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        die("Your session expired. Please refresh the page and try again.");
    }
    if (empty(current_user()["profile_complete"])) {
        header("Location: profile.php");
        exit;
    }
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    die("Invalid request.");
}

$user_id = (int) current_user()["id"];

/* Where photos are saved on disk, and the path stored in MySQL.
   Change $uploadDir if your uploads folder is somewhere else. */
$uploadDir = __DIR__ . "/uploads/complaints/";
$dbPrefix  = "uploads/complaints/";

function show_error(string $message, int $code = 400): void {
    http_response_code($code);
    echo "<h2>Complaint not submitted</h2>";
    echo "<p>" . htmlspecialchars($message) . "</p>";
    echo '<p><a href="javascript:history.back()">Go back and fix the form</a></p>';
    exit;
}

/* ---------- Read form data ---------- */
$category    = trim($_POST["category"] ?? "");
$ward_id     = (int)($_POST["ward_id"] ?? 0);
$address     = trim($_POST["address_landmark"] ?? "");
$description = trim($_POST["description"] ?? "");
$urgency     = ($_POST["urgency"] ?? "normal") === "urgent" ? "urgent" : "normal";

$latitude  = ($_POST["latitude"]  ?? "") !== "" ? (float)$_POST["latitude"]  : null;
$longitude = ($_POST["longitude"] ?? "") !== "" ? (float)$_POST["longitude"] : null;

$details      = is_array($_POST["details"] ?? null) ? $_POST["details"] : [];
$details_json = json_encode($details, JSON_UNESCAPED_UNICODE);

/* ---------- Server-side checks (never trust the browser alone) ---------- */
if ($category === "")                  show_error("Choose the type of issue.");
if ($ward_id <= 0)                     show_error("Select your ward.");
if ($address === "")                   show_error("Enter an address or landmark.");
if (mb_strlen($description) < 10)      show_error("Describe the problem in at least 10 characters.");

/* ---------- Photo upload ---------- */
if (!isset($_FILES["photo"]) || $_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {
    show_error("Add a photo of the problem (maximum 5 MB).");
}
if ($_FILES["photo"]["size"] > 5 * 1024 * 1024) {
    show_error("The photo is larger than 5 MB.");
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($_FILES["photo"]["tmp_name"]);
$allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
if (!isset($allowed[$mime])) {
    show_error("The photo must be a JPG, PNG or WebP image.");
}

if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    error_log("Cannot create upload folder: " . $uploadDir);
    show_error("The server could not save your photo. Please tell the office.", 500);
}

$file_name   = bin2hex(random_bytes(8)) . "." . $allowed[$mime];   // random name, safe extension
$target_file = rtrim($uploadDir, "/") . "/" . $file_name;

if (!move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
    error_log("move_uploaded_file failed for " . $target_file);
    show_error("The server could not save your photo. Please tell the office.", 500);
}
$photo_path = $dbPrefix . $file_name;

/* ---------- Save through the stored procedure ---------- */
try {
    $stmt = $conn->prepare("CALL sp_create_complaint(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    // i = integer, s = string, d = decimal
    $stmt->bind_param(
        "isisddssss",
        $user_id, $category, $ward_id, $address,
        $latitude, $longitude,
        $description, $urgency, $photo_path, $details_json
    );
    $stmt->execute();

    $result = $stmt->get_result();
    $row    = $result ? $result->fetch_assoc() : null;

    $stmt->close();
    while ($conn->more_results()) { $conn->next_result(); }   // clear leftover procedure results

} catch (mysqli_sql_exception $e) {
    @unlink($target_file);   // do not keep the photo of a failed complaint

    // 1644 = a message we raised ourselves inside the procedure (safe to show)
    if ($e->getCode() === 1644) {
        show_error($e->getMessage());
    }
    error_log("Complaint save failed: " . $e->getMessage());
    show_error("Something went wrong while saving your complaint. Please try again.", 500);
}

/* ---------- Success ---------- */
echo "<h2>Complaint submitted successfully</h2>";
if ($row) {
    echo "<p>Complaint number: <strong>" . htmlspecialchars($row["complaint_no"]) . "</strong></p>";
    echo "<p>Keep this number to track your complaint.</p>";
}
$conn->close();