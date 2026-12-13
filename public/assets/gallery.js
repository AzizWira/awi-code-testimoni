const picker = document.querySelector('.service-picker');
if (picker) {
  const form = document.querySelector('#filters');
  const select = document.querySelector('#service-native');
  const summary = picker.querySelector('summary');
  const search = picker.querySelector('[data-service-search]');
  const options = Array.from(picker.querySelectorAll('[data-service]'));
  const empty = picker.querySelector('[data-service-empty]');
  const apply = document.querySelector('.apply');

  select.hidden = true;
  picker.hidden = false;

  function filter() {
    const query = search.value.trim().toLocaleLowerCase('id');
    options.forEach(button => {
      button.hidden = !button.textContent.toLocaleLowerCase('id').includes(query);
    });
    empty.hidden = options.some(button => !button.hidden);
  }

  picker.addEventListener('toggle', () => {
    if (picker.open) {
      search.value = '';
      filter();
      search.focus();
    }
  });
  search.addEventListener('input', filter);
  search.addEventListener('keydown', event => {
    if (event.key !== 'Enter') return;
    event.preventDefault();
    options.find(button => !button.hidden)?.click();
  });
  picker.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      picker.open = false;
      summary.focus();
    }
  });
  document.addEventListener('click', event => {
    if (!picker.contains(event.target)) picker.open = false;
  });
  options.forEach(button => button.addEventListener('click', () => {
    select.value = button.dataset.service;
    summary.textContent = button.textContent;
    picker.open = false;
    form.requestSubmit(apply);
  }));
}

const dialog = document.querySelector('.photo-dialog');
if (dialog && typeof dialog.showModal === 'function') {
  const image = dialog.querySelector('[data-dialog-image]');
  const category = dialog.querySelector('[data-dialog-category]');
  const title = dialog.querySelector('#photo-title');
  const description = dialog.querySelector('[data-dialog-description]');

  document.querySelectorAll('[data-card]').forEach(link => link.addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const content = link.closest('.card').querySelector('template');
    image.src = link.href;
    category.textContent = link.querySelector('[data-category]').textContent;
    title.textContent = link.querySelector('[data-title]')?.textContent || 'Testimoni';
    description.textContent = content?.content.textContent || '';
    description.hidden = !description.textContent;
    dialog.showModal();
  }));

  dialog.addEventListener('click', event => {
    if (event.target === dialog) dialog.close();
  });
  dialog.addEventListener('close', () => image.removeAttribute('src'));
}
