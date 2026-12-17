<?php
/**
 * includes/public_footer.php
 *
 * Closing tags, Bootstrap JS, and custom scripts for the public site.
 */
?>
</main><!-- /PAGE CONTENT -->

<footer class="mg-footer mt-auto py-3">
  <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span class="small">
      <i class="fa-solid fa-dove me-1"></i>
      Monique Gonzalez Memorial &mdash; 19th Episcopal District YPD
    </span>
    <span class="small text-muted">
      <a href="<?= mg_base_url('login.php') ?>" class="text-decoration-none" style="color:rgba(255,255,255,0.7);">
        <i class="fa-solid fa-lock me-1"></i>Admin
      </a>
      &nbsp;&middot;&nbsp; &copy; <?= date('Y') ?>
    </span>
  </div>
</footer>

<!-- Bootstrap 5.3 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

<!-- Custom scripts -->
<script src="<?= mg_base_url('assets/js/scripts.js') ?>?v=2"></script>

</body>
</html>
