<?php
/**
 * Global Footer Layout
 */
?>
        <?php if (Auth::check()): ?>
        </main>
      </div>
    </div>
        <?php endif; ?>

  <footer class="footer mt-auto py-3 bg-white border-top text-center text-muted small">
    <div class="container-fluid">
      <span>&copy; <?= date('Y') ?> <?= APP_NAME ?> &bull; <?= APP_INSTITUTION ?> &bull; Developed for Practical Examination</span>
    </div>
  </footer>

  <!-- Bootstrap 5.3 Bundle JS (with Popper) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  
  <!-- Main Application Script -->
  <script src="<?= url('assets/js/main.js') ?>"></script>

  <?php if (isset($extraJs)): ?>
    <?= $extraJs ?>
  <?php endif; ?>
</body>
</html>
