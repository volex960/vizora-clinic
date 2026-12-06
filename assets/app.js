/* VIZORA Clinic — سكربت خفيف: تمرير تلقائي لأقسام الحجز وتأكيد الحذف */
document.addEventListener('DOMContentLoaded', function () {
  var target = document.querySelector('[data-autoscroll]');
  if (target) {
    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('submit', function (ev) {
      if (!window.confirm(el.getAttribute('data-confirm'))) {
        ev.preventDefault();
      }
    });
  });
  document.querySelectorAll('.slot input').forEach(function (input) {
    input.addEventListener('change', function () {
      var form = document.getElementById('confirm-form');
      if (form) { form.classList.add('is-visible'); }
    });
  });
});
