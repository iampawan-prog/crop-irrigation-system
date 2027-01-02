document.addEventListener('DOMContentLoaded', function () {
  const form = document.querySelector('[data-purchase-filters]');
  if (!form) return;

  form.querySelectorAll('[data-auto-submit]').forEach(function (field) {
    field.addEventListener('change', function () {
      form.requestSubmit();
    });
  });
});
