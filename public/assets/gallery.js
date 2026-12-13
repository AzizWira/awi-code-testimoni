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

const pageLoader = document.querySelector('[data-page-loader]');
const startNavigation = () => { pageLoader.hidden = false; };
document.querySelector('#filters')?.addEventListener('submit', startNavigation);
document.querySelectorAll('[data-gallery-navigation]').forEach(link => link.addEventListener('click', event => {
  if (!event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) startNavigation();
}));
window.addEventListener('pageshow', () => { pageLoader.hidden = true; });

const thumbnails = document.querySelectorAll('[data-thumbnail]');

async function showThumbnail(image) {
  const panel = image.closest('.card-photo');
  image.src = image.dataset.thumbnail;
  try {
    await image.decode();
    image.hidden = false;
  } catch {
    panel.querySelector('[data-thumb-error]').hidden = false;
  } finally {
    panel.querySelector('[data-thumb-loader]').hidden = true;
  }
}

if ('IntersectionObserver' in window) {
  const observer = new IntersectionObserver(entries => {
    entries.forEach(({ isIntersecting, target }) => {
      if (isIntersecting) {
        observer.unobserve(target);
        showThumbnail(target.querySelector('[data-thumbnail]'));
      }
    });
  }, { rootMargin: '72px 0px' });
  thumbnails.forEach(image => observer.observe(image.closest('.card-photo')));
} else {
  thumbnails.forEach(image => {
    image.loading = 'lazy';
    image.hidden = false;
    showThumbnail(image);
  });
}

const dialog = document.querySelector('.photo-dialog');
if (dialog && typeof dialog.showModal === 'function') {
  const panel = dialog.querySelector('[data-photo-panel]');
  const stage = dialog.querySelector('[data-photo-stage]');
  const loader = dialog.querySelector('[data-photo-loader]');
  const photoError = dialog.querySelector('[data-photo-error]');
  const category = dialog.querySelector('[data-dialog-category]');
  const title = dialog.querySelector('#photo-title');
  const amount = dialog.querySelector('[data-dialog-amount]');
  const description = dialog.querySelector('[data-dialog-description]');
  const dates = dialog.querySelector('[data-dialog-dates]');
  const formatDate = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta',
  });
  let activeImage;

  document.querySelectorAll('[data-card]').forEach(link => link.addEventListener('click', async event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const card = link.closest('.card');
    const content = card.querySelector('[data-description]');
    category.textContent = link.querySelector('[data-category]').textContent;
    title.textContent = link.querySelector('[data-title]')?.textContent || 'Testimoni';
    const amountLabel = link.querySelector('[data-amount]')?.textContent || '';
    amount.querySelector('strong').textContent = amountLabel;
    amount.hidden = !amountLabel;
    description.textContent = content?.content.textContent || '';
    description.hidden = !description.textContent;

    const timestamps = card.querySelector('[data-timestamps]').content.cloneNode(true);
    timestamps.querySelectorAll('time').forEach(time => {
      const instant = new Date(time.dateTime);
      if (Number.isNaN(instant.getTime())) {
        time.closest('dd').previousElementSibling.remove();
        time.closest('dd').remove();
      } else {
        time.textContent = formatDate.format(instant) + ' WIB';
      }
    });
    dates.replaceChildren(timestamps);
    dates.hidden = dates.childElementCount === 0;

    stage.replaceChildren();
    photoError.hidden = true;
    loader.hidden = false;
    panel.setAttribute('aria-busy', 'true');
    dialog.showModal();

    const image = new Image();
    activeImage = image;
    image.alt = 'Foto testimoni ' + title.textContent;
    image.src = link.href;
    try {
      await image.decode();
      if (activeImage === image && dialog.open) stage.replaceChildren(image);
    } catch {
      if (activeImage === image && dialog.open) photoError.hidden = false;
    } finally {
      if (activeImage === image && dialog.open) {
        loader.hidden = true;
        panel.setAttribute('aria-busy', 'false');
      }
    }
  }));

  dialog.addEventListener('click', event => {
    if (event.target === dialog) dialog.close();
  });
  dialog.addEventListener('close', () => {
    if (dialog.open) return;
    activeImage?.removeAttribute('src');
    activeImage = null;
    stage.replaceChildren();
  });
}
