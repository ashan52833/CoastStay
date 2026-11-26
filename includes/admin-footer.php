  <footer style="margin-top:auto;padding-top:40px;font-size:11.5px;color:var(--ink-mute);display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap">
    <span>© <?= date('Y') ?> <?= e(villa_info()['villa_name'] ?? SITE_NAME) ?> · Villa management system</span>
    <span>PHP <?= PHP_VERSION ?> · MySQL <?= db()->getAttribute(PDO::ATTR_SERVER_VERSION) ?></span>
  </footer>
</main>

<script src="../assets/js/main.js"></script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
