// Lume: small progressive enhancements. The site works without JavaScript.
(function () {
  // Confirm before deleting a product
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        ev.preventDefault();
      }
    });
  });

  // Live photo preview in the product form
  var input = document.getElementById('image');
  var box = document.getElementById('preview');
  if (input && box) {
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) return;
      var url = URL.createObjectURL(file);
      box.innerHTML = '';
      var img = document.createElement('img');
      img.src = url;
      img.alt = 'Selected photo preview';
      box.appendChild(img);
    });
  }
})();
