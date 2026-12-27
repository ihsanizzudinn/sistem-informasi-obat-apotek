// Konfirmasi aksi berbahaya + spinner loading saat form disubmit (loading state).
document.addEventListener('submit', function (ev) {
  var form = ev.target;
  var pesan = form.getAttribute('data-confirm');
  if (pesan && !window.confirm(pesan)) { ev.preventDefault(); return; }
  var btn = form.querySelector('button[type=submit]');
  if (btn && !form.hasAttribute('data-no-loading')) {
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses...';
  }
});
