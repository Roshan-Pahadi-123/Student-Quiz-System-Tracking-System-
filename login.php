<?php require 'includes/app.php';
if ($u = user()) go(home_for($u['role']));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fails = $_SESSION['fails'] ?? 0;
    if ($fails >= 5) sleep(3);
    $row = q('SELECT * FROM users WHERE email=? AND is_active=1', [post('email')])->fetch();
    if ($row && password_verify((string)($_POST['password'] ?? ''), $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION = ['uid' => $row['user_id']];
        log_event((int)$row['user_id'], 'Logged in');
        go(home_for($row['role']));
    }
    $_SESSION['fails'] = $fails + 1;
    $error = 'Wrong email or password.';
}
head('Log in', ['registration'], 'registration-page'); ?>
<main class="registration-container">
  <section class="registration-card">
    <div class="registration-art" aria-hidden="true"><svg viewBox="0 0 300 300"
             xmlns="http://www.w3.org/2000/svg">

          <ellipse cx="150" cy="250" rx="115" ry="24"
                   fill="#b6d4ff"/>

          
          <path d="M35 218 Q10 155 32 120
                   Q76 155 65 215Z"
                fill="#299b85"/>
          <path d="M42 218 Q18 183 10 169
                   Q55 173 75 221Z"
                fill="#147c76"/>

          
          <g transform="rotate(-9 145 145)">
            <rect x="62" y="48" width="170" height="190"
                  rx="16" fill="#1644ad"/>
            <rect x="72" y="58" width="150" height="168"
                  rx="10" fill="#dceaff"/>

            <rect x="105" y="37" width="84" height="27"
                  rx="8" fill="#10347e"/>
            <circle cx="147" cy="39" r="12"
                    fill="#10347e"/>
            <circle cx="147" cy="39" r="4"
                    fill="#dceaff"/>

            
            <g fill="#2865e8">
              <rect x="89" y="88" width="24" height="24"
                    rx="4"/>
              <rect x="89" y="130" width="24" height="24"
                    rx="4"/>
              <rect x="89" y="172" width="24" height="24"
                    rx="4"/>
            </g>

            <g fill="none" stroke="#fff" stroke-width="4"
               stroke-linecap="round"
               stroke-linejoin="round">
              <path d="M95 100 L100 105 L108 95"/>
              <path d="M95 142 L100 147 L108 137"/>
              <path d="M95 184 L100 189 L108 179"/>
            </g>

            <g stroke="#6495ef" stroke-width="6"
               stroke-linecap="round">
              <path d="M127 94 H196 M127 106 H178"/>
              <path d="M127 136 H196 M127 148 H178"/>
              <path d="M127 178 H196 M127 190 H178"/>
            </g>
          </g>

          
          <circle cx="223" cy="213" r="48"
                  fill="#1644ad"/>
          <circle cx="223" cy="213" r="40"
                  fill="#dceaff" stroke="#85b0ff"
                  stroke-width="3"/>
          <g stroke="#10347e" stroke-width="3"
             stroke-linecap="round">
            <path d="M223 185 V213 L241 225"/>
            <path d="M223 178 V183 M223 243 V248
                     M188 213 H193 M253 213 H258"/>
          </g>
        </svg></div>
    <div class="registration-content">
      <h1>Student Quiz System</h1>
      <p>Log in to continue.</p>
      <form method="post">
        <?= csrf() ?>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" required autocomplete="username">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button>Log in</button>
        <p role="alert" style="color:#b42318"><?= e($error) ?></p>
      </form>
    </div>
  </section>
</main>
</body></html>
