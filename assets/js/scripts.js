/**
 * Monique Gonzalez Memorial System
 * scripts.js — UI enhancements
 */

/* =====================================================================
   CONFIRM DELETE
   Usage: onsubmit="return confirmDelete('Member Name')"
   ===================================================================== */
function confirmDelete(itemName) {
  return window.confirm(
    'Are you sure you want to delete "' + itemName + '"?\n\nThis item will be moved to the Recycle Bin and can be restored by an administrator.'
  );
}

/* =====================================================================
   AUTO-DISMISS ALERTS after 6 seconds
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  const alerts = document.querySelectorAll('.alert.alert-success, .alert.alert-info');
  alerts.forEach(function (alert) {
    setTimeout(function () {
      const bsAlert = window.bootstrap && bootstrap.Alert.getOrCreateInstance(alert);
      if (bsAlert) bsAlert.close();
    }, 6000);
  });
});

/* =====================================================================
   ACTIVE NAV LINK highlighting
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  const path = window.location.pathname;
  document.querySelectorAll('.mg-navbar .nav-link').forEach(function (link) {
    try {
      const href = new URL(link.href).pathname;
      if (href !== '/' && path.includes(href.replace(/\/index\.php$/, ''))) {
        link.classList.add('active');
      }
    } catch (_) {}
  });
});

/* =====================================================================
   YEAR ROBBED — only show when Robbed = Yes
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  const robbedSelect   = document.querySelector('[name="robbed"]');
  const yearRobbedWrap = document.querySelector('[name="year_robbed"]');

  if (robbedSelect && yearRobbedWrap) {
    function toggleYearRobbed() {
      const col = yearRobbedWrap.closest('.col-md-3');
      if (col) col.style.display = robbedSelect.value === 'Yes' ? '' : 'none';
    }
    robbedSelect.addEventListener('change', toggleYearRobbed);
    toggleYearRobbed();
  }
});

/* =====================================================================
   DECEASED CAUSE — toggle visibility if sensitive
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  const causeField = document.querySelector('[name="cause_of_passing"]');
  if (!causeField) return;
  // No special logic needed; field is always optional
});

/* =====================================================================
   FILE UPLOAD SIZE PREVIEW
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('input[type="file"]').forEach(function (input) {
    input.addEventListener('change', function () {
      const file = this.files[0];
      if (!file) return;
      const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
      let hint = this.nextElementSibling;
      if (!hint || !hint.classList.contains('form-text')) {
        hint = document.createElement('div');
        hint.className = 'form-text';
        this.parentNode.insertBefore(hint, this.nextSibling);
      }
      hint.innerHTML = '<i class="fa-solid fa-file me-1"></i>' +
        '<strong>' + file.name + '</strong> — ' + sizeMB + ' MB';
    });
  });
});

/* =====================================================================
   TRIBUTE CHARACTER COUNTER (also in add_tribute.php inline)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  const textarea = document.querySelector('textarea[name="tribute_text"]');
  const counter  = document.getElementById('charCount');
  if (textarea && counter) {
    function update() { counter.textContent = textarea.value.length; }
    textarea.addEventListener('input', update);
    update();
  }
});

/* =====================================================================
   BOOTSTRAP TOOLTIPS — initialise all data-bs-toggle="tooltip"
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  if (window.bootstrap && bootstrap.Tooltip) {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
      new bootstrap.Tooltip(el);
    });
  }
});

/* =====================================================================
   TABLE ROW CLICK — make entire rows clickable if data-href set
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('tr[data-href]').forEach(function (row) {
    row.style.cursor = 'pointer';
    row.addEventListener('click', function (e) {
      if (e.target.closest('a, button, form')) return;
      window.location.href = row.dataset.href;
    });
  });
});

/* =====================================================================
   CONDOLENCE ROTATOR — shows one message at a time, changes every few seconds
   Usage: container with data-condolence-rotator, children .mg-condolence-slide
   ===================================================================== */
function mgInitCondolenceRotators() {
  document.querySelectorAll('[data-condolence-rotator]').forEach(function (rotator) {
    if (rotator.dataset.mgRotatorReady === '1') return;
    rotator.dataset.mgRotatorReady = '1';
    var slides = Array.prototype.slice.call(rotator.querySelectorAll('.mg-condolence-slide'));
    if (slides.length === 0) return;
    var index = 0;
    function show(i) {
      slides.forEach(function (slide, idx) {
        slide.classList.toggle('active', idx === i);
      });
    }
    show(0);
    if (slides.length > 1) {
      setInterval(function () {
        index = (index + 1) % slides.length;
        show(index);
      }, 4000);
    }
  });
}
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', mgInitCondolenceRotators);
} else {
  mgInitCondolenceRotators();
}

/* =====================================================================
   PRINT BUTTON (generic)
   ===================================================================== */
document.querySelectorAll('[data-action="print"]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    window.print();
  });
});
