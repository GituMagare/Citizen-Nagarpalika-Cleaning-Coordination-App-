<?php
/**
 * Include this right after auth.php on every page:
 *   require "auth.php";
 *   require "navbar.php";
 * It prints its own <header> and <style>, so just include it once near the top of <body>.
 */
require_once __DIR__ . "/auth.php";
$me = current_user();
?>
<style>
  :root {
    --signal: #0F4C81;
    --signal-deep: #0A3559;
    --signal-tint: #E6EFF7;
    --marigold: #F5A300;
    --ink: #17212B;
    --muted: #4B5B68;
    --line: #C8D3DB;
  }
  .masthead {
    background: var(--signal);
    color: #fff;
    border-bottom: 5px solid var(--marigold);
    font-family: "Mukta", "Segoe UI", system-ui, sans-serif;
  }
  .masthead__inner {
    max-width: 1120px;
    margin: 0 auto;
    padding: 12px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
  }
  .masthead__brand {
    display: flex;
    align-items: center;
    gap: 14px;
    line-height: 1.2;
}

.masthead__logo {
    width: 60px;
    height: 60px;
    object-fit: contain;
    flex-shrink: 0;
}

.masthead__brand .org {
    font-weight: 800;
    font-size: 1.2rem;
    margin: 0;
}

.masthead__brand .app {
    font-size: .9rem;
    opacity: .9;
    margin: 0;
}

  .masthead__account { display: flex; align-items: center; gap: 14px; }

  .guest-links { display: flex; gap: 10px; }
  .guest-links a {
    color: #fff;
    text-decoration: none;
    font-weight: 600;
    padding: 8px 16px;
    border-radius: 4px;
    border: 2px solid rgba(255,255,255,.7);
  }
  .guest-links a.primary { background: var(--marigold); border-color: var(--marigold); color: var(--signal-deep); }
  .guest-links a:hover { border-color: #fff; }

  .user-chip {
    display: flex;
    align-items: center;
    gap: 10px;
    background: rgba(255,255,255,.1);
    border: 1px solid rgba(255,255,255,.35);
    border-radius: 30px;
    padding: 6px 14px 6px 8px;
  }
  .user-chip__avatar {
    width: 32px; height: 32px; border-radius: 50%;
    background: var(--marigold); color: var(--signal-deep);
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: .95rem; flex: none;
  }
  .user-chip__text { line-height: 1.2; font-size: .9rem; }
  .user-chip__name { font-weight: 700; display: block; }
  .user-chip__meta { opacity: .85; display: block; }

  .logout-form { margin: 0; }
  .logout-btn {
    font: inherit;
    font-weight: 600;
    font-size: .9rem;
    background: transparent;
    color: #fff;
    border: 2px solid rgba(255,255,255,.7);
    border-radius: 4px;
    padding: 7px 14px;
    cursor: pointer;
  }
  .logout-btn:hover { border-color: #fff; background: rgba(255,255,255,.1); }

  .profile-nudge {
    display: inline-block;
    margin-left: 4px;
    font-size: .8rem;
    font-weight: 700;
    color: var(--signal-deep);
    background: var(--marigold);
    border-radius: 3px;
    padding: 2px 8px;
    text-decoration: none;
  }
</style>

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
        <p class="app">Cleaning coordination</p>
    </div>
</div>


    <div class="masthead__account">
      <?php if ($me): ?>
        <?php
          $initial = strtoupper(mb_substr($me["full_name"], 0, 1));
          $roleLabel = ["citizen" => "Citizen", "staff" => "Staff", "admin" => "Admin"][$me["role"]] ?? $me["role"];
          $meta = $roleLabel;
          if (!empty($me["ward_name"])) $meta .= " · " . $me["ward_name"];
        ?>
        <div class="user-chip">
          <span class="user-chip__avatar"><?= htmlspecialchars($initial) ?></span>
          <span class="user-chip__text">
            <span class="user-chip__name"><?= htmlspecialchars($me["full_name"]) ?></span>
            <span class="user-chip__meta">
              <?= htmlspecialchars($meta) ?>
              <?php if (empty($me["profile_complete"])): ?>
                <a class="profile-nudge" href="profile.php">Complete profile</a>
              <?php endif; ?>
            </span>
          </span>
        </div>
        <form class="logout-form" method="post" action="logout.php">
          <button type="submit" class="logout-btn">Log out</button>
        </form>
      <?php else: ?>
        <div class="guest-links">
          <a href="login.php">Log in</a>
          <a class="primary" href="signup.php">Sign up</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</header>
