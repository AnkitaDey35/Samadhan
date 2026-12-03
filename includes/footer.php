<?php if (!empty($bare) || !user()): ?></main><?php else: ?></main></div><?php endif; ?>
<script>
// Dark mode toggle (remembered in the browser)
var themeBtn = document.getElementById('theme');
if (themeBtn) themeBtn.addEventListener('click', function () {
  var r = document.documentElement;
  var dark = r.dataset.theme === 'dark' || (!r.dataset.theme && matchMedia('(prefers-color-scheme: dark)').matches);
  r.dataset.theme = dark ? 'light' : 'dark';
  try { localStorage.setItem('theme', r.dataset.theme); } catch (e) {}
});
// Fade out success messages
document.querySelectorAll('.ok').forEach(function (el) { setTimeout(function () { el.style.opacity = '0'; }, 3500); });
// Confirm before resolving or rejecting
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) {
    var s = f.querySelector('select[name=status]');
    if (s && (s.value === 'Resolved' || s.value === 'Rejected') && !confirm('Mark this complaint as ' + s.value + '?')) e.preventDefault();
  });
});
// Confirm destructive actions
document.querySelectorAll('form[data-delete]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!confirm('Delete this record? This cannot be undone.')) e.preventDefault(); });
});
</script>
</body>
</html>
