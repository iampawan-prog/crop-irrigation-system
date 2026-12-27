document.addEventListener('DOMContentLoaded', function () {
  // Count-up animation for database-backed dashboard totals.
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('.dashboard-count-up[data-count]').forEach(function (value) {
    var target = Number(value.getAttribute('data-count'));
    if (!Number.isFinite(target) || target < 0 || reduceMotion) return;

    var start = null;
    var duration = 760;
    var animateValue = function (time) {
      if (start === null) start = time;
      var progress = Math.min((time - start) / duration, 1);
      var eased = 1 - Math.pow(1 - progress, 3);
      value.textContent = String(Math.round(target * eased));
      if (progress < 1) window.requestAnimationFrame(animateValue);
    };
    value.textContent = '0';
    window.requestAnimationFrame(animateValue);
  });

  // Mobile sidebar toggle
  var toggleBtn = document.getElementById('sidebarToggle');
  var sidebar = document.querySelector('.app-sidebar');
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', function () {
      sidebar.classList.toggle('open');
    });
  }

  // Generic "are you sure?" confirmation for delete forms.
  document.querySelectorAll('form.confirm-delete').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var msg = form.getAttribute('data-confirm-message') || 'Delete this record? This cannot be undone.';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Auto-dismiss flash alerts after a few seconds.
  document.querySelectorAll('.alert').forEach(function (alertEl) {
    setTimeout(function () {
      var bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
      bsAlert.close();
    }, 6000);
  });
});
