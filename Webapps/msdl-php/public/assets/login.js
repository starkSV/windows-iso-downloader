(function () {
  var pw = document.getElementById('password');
  document.getElementById('togglePw').addEventListener('click', function () {
    pw.type = pw.type === 'password' ? 'text' : 'password';
    pw.focus();
  });
  var form = document.getElementById('loginForm'), btn = document.getElementById('submitBtn');
  form.addEventListener('submit', function () {
    btn.classList.add('loading'); btn.disabled = true;
    document.getElementById('btnText').textContent = 'Đang đăng nhập...';
  });
})();
