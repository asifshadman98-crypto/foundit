</main>

<footer class="footer-fi py-4 mt-auto">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
    <div class="small">
      <strong>FoundIt</strong> — campus lost &amp; found portal
      <span class="text-secondary">· Web Application Development final project</span>
    </div>
    <div class="small text-secondary">
      Made with PHP · SQLite · Bootstrap 5 ·
      <a href="<?= e(base_url('browse.php')) ?>">Browse items</a>
    </div>
  </div>
</footer>

<!-- Toast stack for Ajax results -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastStack" aria-live="polite"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(base_url('assets/js/main.js?v=2')) ?>"></script>
</body>
</html>
