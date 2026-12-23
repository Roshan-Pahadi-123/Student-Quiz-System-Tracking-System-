<?php require 'includes/app.php';
$u = user();
head('Home', ['index'], 'home-page'); ?>
<div id="navbar"><nav><h2>🎓 Student Quiz System</h2><div class="links">
  <a class="active" href="<?= url('index.php') ?>">Home</a>
  <a href="<?= url($u ? home_for($u['role']) : 'login.php') ?>"><?= $u ? 'My Account' : 'Log in' ?></a>
</div></nav></div>
<main class="home-container">
  <section class="home-hero">
    <div class="hero-content">
      <span class="hero-label">LEARN • PLAY • WIN</span>
      <h1>Student<br><span>Quiz System</span></h1>
      <p>Test your knowledge,<br>track your performance and<br>compete for the top position.</p>
      <div class="hero-actions">
        <a class="start-btn" href="<?= url($u ? home_for($u['role']) : 'login.php') ?>">▶ Start Quiz</a>
        <a class="leader-btn" href="<?= url('student/leaderboard.php') ?>">🏆 Leaderboard</a>
      </div>
    </div>
    <div class="hero-art" aria-hidden="true"><svg viewBox="0 0 420 350"
             xmlns="http://www.w3.org/2000/svg">
          <defs>
            <radialGradient id="glow">
              <stop offset="0%" stop-color="#4299ff"
                    stop-opacity=".9"/>
              <stop offset="100%" stop-color="#1260cf"
                    stop-opacity="0"/>
            </radialGradient>
            <linearGradient id="cap" x1="0" y1="0"
                            x2="1" y2="1">
              <stop stop-color="#235ce0"/>
              <stop offset="1" stop-color="#071b67"/>
            </linearGradient>

            <linearGradient id="gold" x1="0" y1="0"
                            x2="1" y2="1">
              <stop stop-color="#fff29b"/>
              <stop offset=".5" stop-color="#ffc928"/>
              <stop offset="1" stop-color="#e89308"/>
            </linearGradient>

            <linearGradient id="book" x1="0" y1="0"
                            x2="1" y2="1">
              <stop stop-color="#2464e6"/>
              <stop offset="1" stop-color="#092573"/>
            </linearGradient>
          </defs>

          <circle cx="235" cy="170" r="170" fill="url(#glow)"/>

          
          <g fill="#ffd542">
            <path d="M360 32 l4 10 11 2-8 7 2 11-9-6-9 6
                     2-11-8-7 11-2z"/>
            <path d="M45 195 l4 9 10 2-8 6 2 10-8-6-8 6
                     2-10-8-6 10-2z"/>
            <path d="M330 105 l3 7 7 2-6 5 2 7-6-4-6 4
                     2-7-6-5 7-2z"/>
          </g>

          <g fill="#9ed5ff" opacity=".75">
            <circle cx="78" cy="70" r="3"/>
            <circle cx="340" cy="78" r="3"/>
            <circle cx="382" cy="146" r="4"/>
            <circle cx="72" cy="122" r="2"/>
          </g>

          
          <path d="M62 267 L254 218 L368 258
                   L172 316 Z"
                fill="#102e92" stroke="#071b61"
                stroke-width="4"/>

          <path d="M75 269 L171 296 L351 252
                   L351 274 L171 323 L75 295 Z"
                fill="#f7e5b7" stroke="#09216c"
                stroke-width="4"/>

          <path d="M82 279 L171 306 L345 263"
                fill="none" stroke="#bda778"
                stroke-width="2"/>

          <path d="M70 290 L170 319 L356 270
                   L356 282 L171 333 L68 304 Z"
                fill="url(#book)" stroke="#071b61"
                stroke-width="3"/>

          
          <path d="M65 223 L249 174 L352 209
                   L165 265 Z"
                fill="url(#gold)" stroke="#c77b08"
                stroke-width="3"/>

          <path d="M74 228 L165 252 L337 210
                   L337 237 L165 282 L74 254 Z"
                fill="#fff0c7" stroke="#bd850e"
                stroke-width="3"/>

          <path d="M83 239 L165 262 L328 222
                   M83 247 L165 271 L328 231"
                fill="none" stroke="#d7bb7c"
                stroke-width="2"/>

          <path d="M65 252 L165 278 L344 231
                   L344 242 L165 292 L65 265 Z"
                fill="#e9a711" stroke="#b57408"
                stroke-width="3"/>

          
          <path d="M135 133 Q194 163 280 126
                   L278 181 Q211 215 137 181 Z"
                fill="url(#cap)" stroke="#071956"
                stroke-width="4"/>

          
          <path d="M78 117 L212 70 L344 116
                   L210 166 Z"
                fill="url(#cap)" stroke="#3d82ef"
                stroke-width="3"/>

          <path d="M78 117 L210 166 L344 116
                   L344 126 L210 176 L78 127 Z"
                fill="#071c65"/>

          <ellipse cx="210" cy="116" rx="15" ry="7"
                   fill="#092469"/>

          
          <path d="M210 116 Q290 125 312 151
                   L312 202"
                fill="none" stroke="#ffd33d"
                stroke-width="5" stroke-linecap="round"/>

          <path d="M305 193 L319 193 L326 227
                   Q312 239 298 227 Z"
                fill="url(#gold)"/>

        </svg></div>
  </section>
  <footer class="home-footer">Good Luck! 🎯 Learn • Play • Win</footer>
</main>
</body></html>
