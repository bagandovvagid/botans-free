/* Media picker for image settings fields. */
document.addEventListener('click', function (e) {
  var pick = e.target.closest('.bf-image-field__pick');
  var clear = e.target.closest('.bf-image-field__clear');
  if (!pick && !clear) return;
  var wrap = e.target.closest('.bf-image-field');
  var input = wrap.querySelector('input');
  var img = wrap.querySelector('img');
  if (clear) { input.value = ''; img.hidden = true; return; }
  var frame = wp.media({ title: 'Выберите изображение', multiple: false, library: { type: 'image' } });
  frame.on('select', function () {
    var a = frame.state().get('selection').first().toJSON();
    input.value = a.id;
    img.src = (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url);
    img.hidden = false;
  });
  frame.open();
});
