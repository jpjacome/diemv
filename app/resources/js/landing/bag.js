// «Bottega»: the floating bag says its message for a few seconds once the page is in, then only when you point at it.
const bag = document.getElementById('bag');
if (bag) {
  const speak = () => {
    setTimeout(() => bag.classList.add('is-speaking'), 1200);
    setTimeout(() => bag.classList.remove('is-speaking'), 9500);
  };
  if (document.body.dataset.stop && !document.body.classList.contains('is-ready')) document.addEventListener('diemv:stop', speak, { once: true });
  else speak();
}
