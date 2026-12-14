<?php
require __DIR__ . "/auth.php";
require __DIR__ . "/db.php";
require_login();
$me = current_user();
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
$profileStmt = $conn->prepare("SELECT profile_complete, ward_id FROM user_profiles WHERE user_id = ?");
$profileStmt->bind_param("i", $me["id"]);
$profileStmt->execute();
$profileData = $profileStmt->get_result()->fetch_assoc() ?: ["profile_complete" => 0, "ward_id" => null];
$profileStmt->close();
$wardsResult = $conn->query("SELECT id, ward_name AS name FROM wards ORDER BY ward_no");
$wardRows = [];
while ($ward = $wardsResult->fetch_assoc()) { $wardRows[] = ["id" => (int)$ward["id"], "name" => $ward["name"]]; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Report a cleanliness issue | Chopda Nagarpalika</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mukta:wght@400;600;800&display=swap" rel="stylesheet">
<style>
  :root {
    --ink: #17212B;
    --muted: #4B5B68;
    --paper: #F3F6F8;
    --white: #FFFFFF;
    --signal: #0F4C81;      /* municipal signboard blue */
    --signal-deep: #0A3559;
    --signal-tint: #E6EFF7;
    --marigold: #F5A300;    /* signage stripe */
    --line: #C8D3DB;
    --field-line: #8797A4;
    --alert: #B3261E;
    --leaf: #2F7D4E;
  }
  * { box-sizing: border-box; }
  [hidden] { display: none !important; }
  html { -webkit-text-size-adjust: 100%; }
  body {
    margin: 0;
    background: var(--paper);
    color: var(--ink);
    font-family: "Mukta", "Noto Sans Devanagari", "Segoe UI", system-ui, sans-serif;
    font-size: 1.05rem;
    line-height: 1.55;
  }
  h1, h2, p, fieldset { margin: 0; }
  fieldset { border: 0; padding: 0; min-width: 0; }

  /* ---------- Masthead ---------- */
.masthead {
  background: var(--signal);
  color: var(--white);
  border-bottom: 5px solid var(--marigold);
}

.masthead__inner {
  max-width: 1120px;
  margin: 0 auto;
  padding: 14px 20px;
  display: flex;
  justify-content: center;
  align-items: center;
  text-align: center;
  gap: 16px;
  flex-wrap: wrap;
}


.masthead__brand {
    display: flex;
    align-items: center;
    gap: 14px;
}

.masthead__logo {
    width: 60px;
    height: 60px;
    object-fit: contain;
    flex-shrink: 0;
}


.org {
  font-weight: 800;
  font-size: 1.25rem;
  line-height: 1.2;
}

.app {
  font-size: .95rem;
  opacity: .9;
}

.user {
  position: absolute;
  right: 20px;
  font-size: .95rem;
}

.user strong {
  font-weight: 800;
}

  /* ---------- Layout ---------- */
  .shell {
    max-width: 1120px;
    margin: 0 auto;
    padding: 28px 20px 72px;
    display: grid;
    grid-template-columns: 330px minmax(0, 1fr);
    gap: 32px;
    align-items: start;
  }
  @media (max-width: 860px) {
    .shell { grid-template-columns: minmax(0, 1fr); gap: 24px; }
  }

  /* ---------- Issue picker ---------- */
  .picker h1 { font-size: 1.9rem; font-weight: 800; line-height: 1.2; }
  .lede { color: var(--muted); margin: 6px 0 18px; }
  @media (min-width: 861px) { .picker { position: sticky; top: 16px; } }

  .issues { display: grid; gap: 8px; }
  .issue {
    position: relative;
    display: block;
    background: var(--white);
    border: 1px solid var(--line);
    border-left: 8px solid var(--line);
    border-radius: 4px;
    padding: 10px 14px 10px 14px;
    cursor: pointer;
  }
  .issue input { position: absolute; opacity: 0; inset: 0; width: 100%; height: 100%; margin: 0; cursor: pointer; }
  .issue__title { display: block; font-weight: 600; line-height: 1.3; }
  .issue__blurb { display: block; font-size: .92rem; color: var(--muted); line-height: 1.35; margin-top: 2px; }
  .issue:hover { border-color: var(--field-line); border-left-color: var(--field-line); }
  .issue:has(input:checked) {
    border-color: var(--signal);
    border-left-color: var(--marigold);
    background: var(--signal-tint);
  }
  .issue:has(input:checked) .issue__title { font-weight: 800; color: var(--signal-deep); }
  .issue:has(input:focus-visible) { outline: 3px solid var(--signal); outline-offset: 2px; }
  .issues.is-disabled .issue { opacity: .55; cursor: not-allowed; }
  .issues.is-disabled .issue input { cursor: not-allowed; }

  .notice {
    background: #FFF4D6;
    border: 1px solid var(--marigold);
    border-radius: 4px;
    padding: 12px 14px;
    margin-bottom: 16px;
  }
  .notice strong { display: block; }
  .notice a { color: var(--signal-deep); font-weight: 600; }

  /* ---------- Work area ---------- */
  .empty {
    background: var(--white);
    border: 1px dashed var(--field-line);
    border-radius: 6px;
    padding: 40px 28px;
    color: var(--muted);
  }
  .empty strong { display: block; color: var(--ink); font-size: 1.2rem; margin-bottom: 4px; }

  .form {
    background: var(--white);
    border: 1px solid var(--line);
    border-radius: 6px;
    padding: 28px;
  }
  @media (max-width: 520px) { .form { padding: 20px 16px; } }

  .form-head { padding-bottom: 18px; border-bottom: 1px solid var(--line); margin-bottom: 22px; }
  .form-head h2 { font-size: 1.6rem; font-weight: 800; line-height: 1.25; color: var(--signal-deep); }
  .form-head .blurb { color: var(--muted); margin-top: 2px; }
  .reporter { margin-top: 12px; font-size: .95rem; }
  .reporter span { color: var(--muted); }

  .section { margin-bottom: 30px; }
  .section > legend {
    font-size: 1.15rem;
    font-weight: 800;
    padding: 0 0 12px;
    width: 100%;
    color: var(--ink);
  }
  .section .fields { display: grid; gap: 18px; }

  .field { min-width: 0; }
  .label { display: block; font-weight: 600; margin-bottom: 6px; }
  .label .opt { font-weight: 400; color: var(--muted); }
  .hint { color: var(--muted); font-size: .92rem; margin-top: 5px; }
  .error { color: var(--alert); font-size: .95rem; font-weight: 600; margin-top: 6px; }
  .field.invalid input:not([type="radio"]):not([type="checkbox"]),
  .field.invalid select,
  .field.invalid textarea { border-color: var(--alert); border-width: 2px; }

  input[type="text"], input[type="number"], input[type="date"], input[type="datetime-local"],
  select, textarea {
    width: 100%;
    min-height: 46px;
    padding: 10px 12px;
    font: inherit;
    color: var(--ink);
    background: var(--white);
    border: 1px solid var(--field-line);
    border-radius: 4px;
  }
  textarea { min-height: 110px; resize: vertical; }
  input:focus-visible, select:focus-visible, textarea:focus-visible, button:focus-visible {
    outline: 3px solid var(--signal);
    outline-offset: 2px;
  }

  .group legend.label { padding: 0; }
  .options { display: flex; flex-wrap: wrap; gap: 8px; }
  .choice {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 44px;
    padding: 8px 14px;
    background: var(--white);
    border: 1px solid var(--field-line);
    border-radius: 4px;
    cursor: pointer;
    line-height: 1.3;
  }
  .choice input { width: 18px; height: 18px; margin: 0; accent-color: var(--signal); flex: none; }
  .choice:has(input:checked) { border-color: var(--signal); background: var(--signal-tint); font-weight: 600; }
  .choice:has(input:focus-visible) { outline: 3px solid var(--signal); outline-offset: 2px; }

  .two { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  @media (max-width: 620px) { .two { grid-template-columns: minmax(0, 1fr); } }

  .btn {
    font: inherit;
    font-weight: 600;
    min-height: 46px;
    padding: 10px 20px;
    border-radius: 4px;
    cursor: pointer;
    border: 2px solid var(--signal);
  }
  .btn--primary { background: var(--signal); color: var(--white); }
  .btn--primary:hover { background: var(--signal-deep); border-color: var(--signal-deep); }
  .btn--quiet { background: var(--white); color: var(--signal-deep); }
  .btn--quiet:hover { background: var(--signal-tint); }

  .gps { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
  .gps__status { color: var(--muted); font-size: .95rem; }
  .gps__status.ok { color: var(--leaf); font-weight: 600; }

  .photo-preview { margin-top: 10px; max-width: 260px; border: 1px solid var(--line); border-radius: 4px; display: block; }
  input[type="file"] { font: inherit; max-width: 100%; }

  .actions { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; padding-top: 4px; }
  .fine { color: var(--muted); font-size: .92rem; }

  /* ---------- Preview of what the server receives ---------- */
  .preview {
    margin-top: 24px;
    background: var(--white);
    border: 1px solid var(--leaf);
    border-left: 8px solid var(--leaf);
    border-radius: 4px;
    padding: 20px 22px;
  }
  .preview h2 { font-size: 1.3rem; font-weight: 800; color: var(--leaf); }
  .preview p { margin: 4px 0 12px; color: var(--muted); }
  .preview pre {
    margin: 0;
    background: var(--paper);
    border: 1px solid var(--line);
    border-radius: 4px;
    padding: 14px;
    overflow-x: auto;
    font-size: .88rem;
    line-height: 1.5;
  }

  @media (prefers-reduced-motion: no-preference) {
    .issue, .choice, .btn { transition: background-color .15s, border-color .15s; }
  }
</style>
</head>
<body>


<header class="masthead">
  <div class="masthead__inner">

    <div class="masthead__brand">
      <img
        src="bg\cnplogo.png"
        alt="Chopda Nagarpalika Logo"
        class="masthead__logo"
      >

      <div>
        <p class="org">Chopda Nagarpalika</p>
        <p class="app">Cleaning Issues Forms</p>
      </div>
    </div>

    <p class="user" id="userBadge">
      Signed in as
      <strong><?= htmlspecialchars($me["full_name"]) ?></strong>
    </p>

  </div>
</header>


<noscript><p style="padding:20px;text-align:center">This page needs JavaScript to show the complaint forms.</p></noscript>

<main class="shell">

  <section class="picker" aria-labelledby="pickerTitle">
    <h1 id="pickerTitle">What needs cleaning?</h1>
    <p class="lede">Pick the closest match. Each issue has its own short form.</p>

    <div id="profileNotice" class="notice" hidden>
      <strong>Complete your profile first</strong>
      We need your address, ward and date of birth before you can report an issue.
      <a href="profile.php">Go to your profile</a>
    </div>

    <div class="issues" id="issues" role="radiogroup" aria-label="Type of issue"></div>
  </section>

  <section class="work" aria-live="polite">

    <div id="emptyState" class="empty">
      <strong>Choose an issue to open its form</strong>
      The questions change with the problem, so the Nagarpalika team gets exactly what it needs to send the right crew.
    </div>

    <!-- Point action at your own PHP handler. It should call sp_create_complaint. -->
    <form id="complaintForm" class="form" method="post" action="submit_complaint.php"
          enctype="multipart/form-data" novalidate hidden>

      <!-- Fill this from your PHP session for CSRF protection -->
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
      <input type="hidden" name="latitude" id="latitude">
      <input type="hidden" name="longitude" id="longitude">

      <div class="form-head">
        <h2 id="issueTitle"></h2>
        <p class="blurb" id="issueBlurb"></p>
        <p class="reporter" id="reporter"></p>
      </div>

      <fieldset class="section">
        <legend>About the problem</legend>
        <div class="fields" id="issueFields"></div>
      </fieldset>

      <fieldset class="section">
        <legend>Where it is</legend>
        <div class="fields">
          <div class="field" data-field="ward_id" data-type="select" data-required="1">
            <label class="label" for="ward_id">Ward</label>
            <select id="ward_id" name="ward_id"></select>
            <p class="error" hidden></p>
          </div>

          <div class="field" data-field="address_landmark" data-type="text" data-required="1">
            <label class="label" for="address_landmark">Address or nearby landmark</label>
            <input type="text" id="address_landmark" name="address_landmark" maxlength="255" autocomplete="street-address">
            <p class="hint">Street name, or the nearest shop, temple or school.</p>
            <p class="error" hidden></p>
          </div>

          <div>
            <span class="label">Exact spot <span class="opt">(optional, but it helps the crew find it)</span></span>
            <div class="gps">
              <button type="button" class="btn btn--quiet" id="gpsBtn">Use my current location</button>
              <span class="gps__status" id="gpsStatus" role="status">Location not added yet.</span>
            </div>
          </div>
        </div>
      </fieldset>

      <fieldset class="section">
        <legend>Photo and details</legend>
        <div class="fields">
          <div class="field" data-field="photo" data-type="file" data-required="1">
            <label class="label" for="photo">Photo of the problem</label>
            <input type="file" id="photo" name="photo" accept="image/*" capture="environment">
            <p class="hint">Stand far enough back to show the surroundings. Maximum 5 MB.</p>
            <img id="photoPreview" class="photo-preview" alt="Preview of the selected photo" hidden>
            <p class="error" hidden></p>
          </div>

          <div class="field" data-field="description" data-type="textarea" data-required="1">
            <label class="label" for="description">Describe the problem</label>
            <textarea id="description" name="description" maxlength="1000" data-min="10"></textarea>
            <p class="hint">What is happening, and anything that will help the crew.</p>
            <p class="error" hidden></p>
          </div>
        </div>
      </fieldset>

      <fieldset class="section">
        <legend>How urgent is it?</legend>
        <div class="fields">
          <div class="field" data-field="urgency" data-type="radio" data-required="1">
            <div class="options">
              <label class="choice"><input type="radio" name="urgency" value="normal" checked> Normal: can wait for the regular round</label>
              <label class="choice"><input type="radio" name="urgency" value="urgent"> Urgent: health risk or blocking the road</label>
            </div>
            <p class="error" hidden></p>
          </div>
        </div>
      </fieldset>

      <div class="actions">
        <button type="submit" class="btn btn--primary">Submit complaint</button>
        <p class="fine">You can follow this complaint from your dashboard once it is submitted.</p>
      </div>
    </form>

    <section class="preview" id="preview" hidden aria-labelledby="previewTitle">
      <h2 id="previewTitle">Form checked, nothing was saved</h2>
      <p>This is demo mode. Your PHP handler receives these values and passes them to <code>sp_create_complaint</code>. The <code>details</code> object goes into the <code>complaint_details</code> JSON column.</p>
      <pre id="previewJson"></pre>
    </section>

  </section>
</main>

<script>
/* =====================================================================
   SETTINGS: change these to connect the page to your website
   ===================================================================== */

// true  = check the form and show the data on screen (no server needed)
// false = really post the form to submit_complaint.php
const DEMO_MODE = false;

// Replace with values from your PHP session, e.g.
// Current user details are injected from the PHP session below.
const CURRENT_USER = <?= json_encode([
  "name" => $me["full_name"],
  "phone" => $me["phone"],
  "wardId" => $profileData["ward_id"] ? (int)$profileData["ward_id"] : null,
  "profileComplete" => (bool)$profileData["profile_complete"]
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const WARDS = <?= json_encode($wardRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

/* =====================================================================
   ISSUE DEFINITIONS: one entry per form (codes match categories.code)
   type: select | radio | checkbox | text | number | date | datetime | textarea
   ===================================================================== */
const ISSUES = [
  {
    code: "garbage_not_collected",
    title: "Garbage not collected",
    blurb: "Waste is not being picked up from your street or area",
    fields: [
      { key: "last_collection_date", label: "When was garbage last collected here?", type: "date", required: true, max: "today" },
      { key: "waste_type", label: "What kind of waste is it?", type: "select", required: true,
        options: ["Household waste", "Market waste", "Commercial or shop waste", "Mixed waste"] },
      { key: "vehicle_status", label: "What is happening with the garbage vehicle?", type: "radio", required: true,
        options: ["The vehicle never comes", "It comes irregularly", "It came but skipped my street"] },
      { key: "usual_time", label: "When does the vehicle usually come?", type: "select", required: false,
        options: ["Morning", "Afternoon", "Evening", "Not sure"] }
    ]
  },
  {
    code: "overflowing_bin",
    title: "Overflowing or damaged dustbin",
    blurb: "A public bin is overflowing, broken or missing",
    fields: [
      { key: "bin_location", label: "Where is the bin?", type: "select", required: true,
        options: ["Street corner", "Market or shops", "Residential society", "Near a school or hospital", "Other"] },
      { key: "overflow_level", label: "How full is it?", type: "radio", required: true,
        options: ["Half full", "Full", "Spilling onto the road"] },
      { key: "bin_condition", label: "What is the condition of the bin?", type: "radio", required: true,
        options: ["Bin is in good shape", "Bin is damaged", "Bin is missing"] }
    ]
  },
  {
    code: "illegal_dumping",
    title: "Illegal dumping or burning",
    blurb: "Someone is dumping waste or burning garbage in the open",
    fields: [
      { key: "activity", label: "What is happening?", type: "select", required: true,
        options: ["Dumping household waste", "Dumping construction debris", "Burning garbage", "Dumping animal or food waste", "Other"] },
      { key: "time_noticed", label: "When did you notice it?", type: "datetime", required: true, max: "now" },
      { key: "recurring", label: "Does it happen repeatedly?", type: "radio", required: true,
        options: ["Yes, it happens often", "No, this is the first time", "Not sure"] },
      { key: "who_involved", label: "Vehicle number or description of who is involved", type: "text", required: false,
        hint: "Only add what you saw yourself. Leave it blank if you are unsure." }
    ]
  },
  {
    code: "drainage_blockage",
    title: "Drain or sewage blockage",
    blurb: "A drain is blocked or sewage is overflowing",
    fields: [
      { key: "overflowing_on_road", label: "Is dirty water flowing onto the road?", type: "radio", required: true,
        options: ["Yes", "No"] },
      { key: "health_risks", label: "What problems is it causing?", type: "checkbox", required: true,
        options: ["Bad smell", "Mosquitoes", "Water entering houses", "Water entering shops", "None of these"] },
      { key: "duration", label: "How long has it been like this?", type: "select", required: true,
        options: ["Since today", "2 to 3 days", "About a week", "More than a week"] }
    ]
  },
  {
    code: "street_not_swept",
    title: "Street not swept",
    blurb: "Roads or lanes are not cleaned regularly",
    fields: [
      { key: "road_type", label: "What kind of road is it?", type: "select", required: true,
        options: ["Main road", "Internal lane", "Market road", "Near a temple or school", "Other"] },
      { key: "days_since_swept", label: "How many days since it was last swept?", type: "number", required: true, min: 0, max: 365,
        hint: "Give your best guess if you are not sure." },
      { key: "what_is_on_road", label: "What is on the road?", type: "checkbox", required: false,
        options: ["Dust and litter", "Leaves and branches", "Food waste", "Sand or construction dust"] }
    ]
  },
  {
    code: "public_toilet",
    title: "Public toilet not clean",
    blurb: "A public toilet is dirty, has no water or is damaged",
    fields: [
      { key: "toilet_name", label: "Name or location of the toilet", type: "text", required: true,
        hint: "For example: bus stand toilet." },
      { key: "problems", label: "What is wrong?", type: "checkbox", required: true,
        options: ["No water", "Not cleaned", "Damaged door or fixtures", "No lighting", "Blocked or overflowing"] },
      { key: "section", label: "Which section is affected?", type: "select", required: true,
        options: ["Men", "Women", "Both", "Accessible toilet"] }
    ]
  },
  {
    code: "dead_animal",
    title: "Dead animal removal",
    blurb: "A dead animal needs to be removed",
    fields: [
      { key: "animal_type", label: "What kind of animal is it?", type: "select", required: true,
        options: ["Dog", "Cat", "Cow or buffalo", "Bird", "Other"] },
      { key: "spot", label: "Where is it lying?", type: "select", required: true,
        options: ["On the road", "In an open plot", "Inside or beside a drain", "Near a water source", "Other"] },
      { key: "how_long", label: "How long has it been there?", type: "select", required: true,
        options: ["Just now", "Since morning", "More than a day"] }
    ]
  },
  {
    code: "stagnant_water",
    title: "Stagnant water and mosquitoes",
    blurb: "Water is collecting and mosquitoes may be breeding",
    fields: [
      { key: "water_source", label: "Where is the water coming from?", type: "select", required: true,
        options: ["Rain water", "Leaking pipe", "Drain overflow", "Not sure"] },
      { key: "area_size", label: "How big is the area?", type: "radio", required: true,
        options: ["Small puddle", "Bigger than a room", "Covers a lane or plot"] },
      { key: "fever_cases_nearby", label: "Are there dengue, malaria or fever cases nearby?", type: "radio", required: true,
        options: ["Yes", "No", "Not sure"] }
    ]
  },
  {
    code: "market_event_cleaning",
    title: "Market or event cleaning",
    blurb: "Ask for extra cleaning before or after a market or event",
    fields: [
      { key: "venue_name", label: "Market or event name", type: "text", required: true },
      { key: "requested_date", label: "Date cleaning is needed", type: "date", required: true, min: "today" },
      { key: "expected_waste", label: "How much waste do you expect?", type: "select", required: true,
        options: ["Small (a few bags)", "Medium (a handcart load)", "Large (a truck load)"] }
    ]
  }
];

/* =====================================================================
   Page code
   ===================================================================== */
const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
const el = (tag, cls, text) => {
  const n = document.createElement(tag);
  if (cls) n.className = cls;
  if (text !== undefined) n.textContent = text;
  return n;
};
const pad = n => String(n).padStart(2, "0");
const todayStr = () => { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; };
const nowStr = () => { const d = new Date(); return `${todayStr()}T${pad(d.getHours())}:${pad(d.getMinutes())}`; };

const form = $("#complaintForm");
const issueFields = $("#issueFields");
const params = new URLSearchParams(location.search);
// Add ?profile=incomplete to the address to preview the locked state.
const profileComplete = CURRENT_USER.profileComplete && params.get("profile") !== "incomplete";

/* ---------- Header and reporter ---------- */
// const badge = $("#userBadge");
// badge.append("Signed in as ", Object.assign(el("strong"), { textContent: CURRENT_USER.name }));
// $("#reporter").append(
//   "Reporting as ", Object.assign(el("strong"), { textContent: CURRENT_USER.name }),
//   Object.assign(el("span"), { textContent: ` (${CURRENT_USER.phone}). Your name and phone come from your profile.` })
// );

/* ---------- Ward list ---------- */
(function fillWards() {
  const sel = $("#ward_id");
  const first = el("option", "", "Select your ward");
  first.value = "";
  sel.appendChild(first);
  WARDS.forEach(w => {
    const o = el("option", "", w.name);
    o.value = w.id;
    if (w.id === CURRENT_USER.wardId) o.selected = true;
    sel.appendChild(o);
  });
})();

/* ---------- Issue picker ---------- */
(function buildPicker() {
  const wrap = $("#issues");
  ISSUES.forEach(issue => {
    const label = el("label", "issue");
    const input = document.createElement("input");
    input.type = "radio";
    input.name = "category";
    input.value = issue.code;
    input.setAttribute("form", "complaintForm");   // keeps the choice inside the form
    input.addEventListener("change", () => openIssue(issue));
    label.append(input, el("span", "issue__title", issue.title), el("span", "issue__blurb", issue.blurb));
    wrap.appendChild(label);
  });
  if (!profileComplete) {
    wrap.classList.add("is-disabled");
    $$("input", wrap).forEach(i => (i.disabled = true));
    $("#profileNotice").hidden = false;
  }
})();

/* ---------- Building issue-specific fields ---------- */
function buildField(f) {
  const id = "f_" + f.key;
  const wrap = el("div", "field");
  wrap.dataset.field = f.key;
  wrap.dataset.type = f.type;
  if (f.required) wrap.dataset.required = "1";

  const labelText = () => {
    const s = el("span", "label-text", f.label);
    const frag = document.createDocumentFragment();
    frag.appendChild(s);
    if (!f.required) frag.appendChild(el("span", "opt", " (optional)"));
    return frag;
  };

  if (f.type === "radio" || f.type === "checkbox") {
    const fs = el("fieldset", "group");
    const lg = el("legend", "label");
    lg.appendChild(labelText());
    fs.appendChild(lg);
    const opts = el("div", "options");
    f.options.forEach(o => {
      const lab = el("label", "choice");
      const inp = document.createElement("input");
      inp.type = f.type;
      inp.name = `details[${f.key}]` + (f.type === "checkbox" ? "[]" : "");
      inp.value = o;
      lab.append(inp, document.createTextNode(o));
      opts.appendChild(lab);
    });
    fs.appendChild(opts);
    wrap.appendChild(fs);
  } else {
    const lab = el("label", "label");
    lab.htmlFor = id;
    lab.appendChild(labelText());
    wrap.appendChild(lab);

    let ctl;
    if (f.type === "select") {
      ctl = document.createElement("select");
      const ph = el("option", "", "Select an option");
      ph.value = "";
      ctl.appendChild(ph);
      f.options.forEach(o => { const op = el("option", "", o); op.value = o; ctl.appendChild(op); });
    } else if (f.type === "textarea") {
      ctl = document.createElement("textarea");
    } else {
      ctl = document.createElement("input");
      ctl.type = f.type === "datetime" ? "datetime-local" : f.type;
      if (f.type === "text") ctl.maxLength = 150;
      if (f.min === "today") ctl.min = todayStr();
      else if (f.min !== undefined) ctl.min = f.min;
      if (f.max === "today") ctl.max = todayStr();
      else if (f.max === "now") ctl.max = nowStr();
      else if (f.max !== undefined) ctl.max = f.max;
      if (f.type === "number") ctl.inputMode = "numeric";
    }
    ctl.id = id;
    ctl.name = `details[${f.key}]`;
    wrap.appendChild(ctl);
  }

  if (f.hint) wrap.appendChild(el("p", "hint", f.hint));
  const err = el("p", "error");
  err.hidden = true;
  wrap.appendChild(err);
  return wrap;
}

function openIssue(issue) {
  $("#issueTitle").textContent = issue.title;
  $("#issueBlurb").textContent = issue.blurb;
  issueFields.replaceChildren(...issue.fields.map(buildField));
  $("#emptyState").hidden = true;
  form.hidden = false;
  $("#preview").hidden = true;
  if (window.innerWidth <= 860) {
    const calm = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    form.scrollIntoView({ behavior: calm ? "auto" : "smooth", block: "start" });
  }
}

/* ---------- Location ---------- */
const gpsStatus = $("#gpsStatus");
$("#gpsBtn").addEventListener("click", () => {
  gpsStatus.classList.remove("ok");
  if (!navigator.geolocation) {
    gpsStatus.textContent = "This device cannot share its location. Add a landmark instead.";
    return;
  }
  gpsStatus.textContent = "Finding your location...";
  navigator.geolocation.getCurrentPosition(
    pos => {
      $("#latitude").value = pos.coords.latitude.toFixed(6);
      $("#longitude").value = pos.coords.longitude.toFixed(6);
      gpsStatus.textContent = `Location saved, accurate to about ${Math.round(pos.coords.accuracy)} m.`;
      gpsStatus.classList.add("ok");
    },
    err => {
      gpsStatus.textContent = err.code === 1
        ? "Location permission was blocked. Allow it in your browser, or add a landmark instead."
        : "Could not get your location. Add a landmark instead.";
    },
    { enableHighAccuracy: true, timeout: 15000 }
  );
});

/* ---------- Photo preview ---------- */
$("#photo").addEventListener("change", e => {
  const img = $("#photoPreview");
  const file = e.target.files[0];
  if (file && file.type.startsWith("image/")) {
    if (img.dataset.url) URL.revokeObjectURL(img.dataset.url);
    img.dataset.url = URL.createObjectURL(file);
    img.src = img.dataset.url;
    img.hidden = false;
  } else {
    img.hidden = true;
  }
});

/* ---------- Validation ---------- */
function setError(wrap, msg) {
  const err = $(".error", wrap);
  const controls = $$("input, select, textarea", wrap);
  wrap.classList.toggle("invalid", !!msg);
  err.hidden = !msg;
  err.textContent = msg || "";
  controls.forEach(c => {
    if (msg) {
      c.setAttribute("aria-invalid", "true");
      err.id = err.id || "err_" + wrap.dataset.field;
      c.setAttribute("aria-describedby", err.id);
    } else {
      c.removeAttribute("aria-invalid");
      c.removeAttribute("aria-describedby");
    }
  });
}

function checkField(wrap) {
  const required = wrap.dataset.required === "1";
  const type = wrap.dataset.type;
  let msg = "";

  if (type === "radio" || type === "checkbox") {
    if (required && !$("input:checked", wrap)) msg = "Choose an option.";
  } else if (type === "file") {
    const file = $("input", wrap).files[0];
    if (!file) msg = "Add a photo of the problem.";
    else if (!file.type.startsWith("image/")) msg = "The file must be an image.";
    else if (file.size > 5 * 1024 * 1024) msg = "The photo is larger than 5 MB. Choose a smaller one.";
  } else {
    const c = $("input, select, textarea", wrap);
    const v = c.value.trim();
    if (required && !v) {
      msg = type === "select" ? "Select an option."
          : type === "date" || type === "datetime" ? "Pick a date."
          : type === "number" ? "Enter a number."
          : "Fill in this field.";
    } else if (v && c.dataset.min && v.length < Number(c.dataset.min)) {
      msg = `Write at least ${c.dataset.min} characters.`;
    } else if (v && type === "number" && (Number(v) < Number(c.min || 0) || (c.max && Number(v) > Number(c.max)))) {
      msg = `Enter a number from ${c.min || 0} to ${c.max}.`;
    } else if (v && c.max && (type === "date" || type === "datetime") && v > c.max) {
      msg = "This date cannot be in the future.";
    } else if (v && c.min && (type === "date" || type === "datetime") && v < c.min) {
      msg = "This date cannot be in the past.";
    }
  }
  setError(wrap, msg);
  return msg === "";
}

function validateAll() {
  let firstBad = null;
  $$(".field", form).forEach(w => {
    if (!checkField(w) && !firstBad) firstBad = w;
  });
  if (firstBad) {
    const target = $("input, select, textarea", firstBad);
    firstBad.scrollIntoView({ block: "center" });
    target.focus({ preventScroll: true });
  }
  return !firstBad;
}

// Clear an error as soon as the person fixes it
form.addEventListener("input", e => {
  const wrap = e.target.closest(".field");
  if (wrap && wrap.classList.contains("invalid")) checkField(wrap);
});
form.addEventListener("change", e => {
  const wrap = e.target.closest(".field");
  if (wrap && wrap.classList.contains("invalid")) checkField(wrap);
});

/* ---------- Submit ---------- */
function collect() {
  const fd = new FormData(form);
  const details = {};
  for (const [k, v] of fd.entries()) {
    const m = k.match(/^details\[(.+?)\](\[\])?$/);
    if (!m) continue;
    if (m[2]) {
      if (!details[m[1]]) details[m[1]] = [];
      details[m[1]].push(v);
    } else if (v !== "") {
      details[m[1]] = v;
    }
  }
  const photo = fd.get("photo");
  return {
    category: fd.get("category"),
    ward_id: Number(fd.get("ward_id")),
    address_landmark: fd.get("address_landmark").trim(),
    latitude: fd.get("latitude") || null,
    longitude: fd.get("longitude") || null,
    description: fd.get("description").trim(),
    urgency: fd.get("urgency"),
    photo_path: photo && photo.name ? "uploads/complaints/" + photo.name : null,
    details
  };
}

form.addEventListener("submit", e => {
  if (!profileComplete) { e.preventDefault(); return; }
  if (!validateAll()) { e.preventDefault(); return; }
  if (DEMO_MODE) {
    e.preventDefault();
    $("#previewJson").textContent = JSON.stringify(collect(), null, 2);
    const box = $("#preview");
    box.hidden = false;
    box.scrollIntoView({ block: "start" });
  }
});
</script>
</body>
</html>
