</main>

<footer class="site-foot">
  <div class="shell">
    <div class="foot-grid">
      <div>
        <a href="index.php" class="brand" aria-label="<?= e(SITE_NAME) ?>">
          <svg class="brand__mark" viewBox="0 0 40 40" fill="none" aria-hidden="true">
            <circle cx="20" cy="20" r="18.5" stroke="currentColor" stroke-opacity=".45"/>
            <path d="M20 8c-1 5.4-4.6 9-10 10 5.4 1 9 4.6 10 10 1-5.4 4.6-9 10-10-5.4-1-9-4.6-10-10Z" stroke="currentColor" stroke-width="1.1" stroke-linejoin="round"/>
            <circle cx="20" cy="20" r="2" fill="currentColor"/>
          </svg>
          <span class="brand__text">
            <span class="brand__name"><?= e($info['villa_name'] ?? SITE_NAME) ?></span>
            <span class="brand__sub">Mirissa · Sri Lanka</span>
          </span>
        </a>
        <p class="foot-about"><?= e($info['tagline'] ?? '') ?> Eight rooms on a quiet crescent of the south coast, run by the same family since 2004.</p>
      </div>

      <div class="foot-col">
        <h5>Explore</h5>
        <a href="index.php">Home</a>
        <a href="rooms.php">Rooms &amp; rates</a>
        <a href="availability.php">Check availability</a>
        <a href="gallery.php">Gallery</a>
        <a href="about.php">The villa</a>
      </div>

      <div class="foot-col">
        <h5>Guests</h5>
        <a href="login.php">Sign in</a>
        <a href="register.php">Create account</a>
        <a href="my-bookings.php">My bookings</a>
        <a href="contact.php">Contact us</a>
      </div>

      <div class="foot-col foot-news">
        <h5>The Nila Letter</h5>
        <p>Quiet-season rates, new menus and the odd turtle sighting. One short note a month.</p>
        <form onsubmit="event.preventDefault(); this.querySelector('button').innerHTML='✓'; this.querySelector('input').value=''; this.querySelector('input').placeholder='Thank you — see you in your inbox.';">
          <input type="email" placeholder="you@example.com" aria-label="Email address" required>
          <button type="submit" aria-label="Subscribe">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </button>
        </form>
      </div>
    </div>

    <div class="foot-bottom">
      <span>© <?= date('Y') ?> <?= e($info['villa_name'] ?? SITE_NAME) ?>. All rights reserved.</span>
      <span><?= e($info['address'] ?? '') ?></span>
    </div>
  </div>
</footer>

<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Image viewer">
  <button class="lightbox__close" id="lightboxClose" aria-label="Close">✕</button>
  <img src="" alt="">
</div>

<script src="assets/js/main.js"></script>
</body>
</html>
