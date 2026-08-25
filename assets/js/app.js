document.querySelectorAll('.section-tabs button').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.section-tabs button').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(btn.dataset.panel).classList.add('active');
  });
});