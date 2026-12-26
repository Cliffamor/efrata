// Konfirmasi hapus + util kecil
document.addEventListener('submit', function (e) {
  var f = e.target;
  if (f.matches && f.matches('form[data-confirm]')) {
    if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
  }
});

// Tutup sidebar mobile saat link diklik
document.addEventListener('click', function (e) {
  var a = e.target.closest ? e.target.closest('.sidebar a') : null;
  if (a) document.body.classList.remove('nav-open');
});
