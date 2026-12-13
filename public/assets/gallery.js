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
const filterForm = document.querySelector('#filters');
filterForm?.addEventListener('submit', startNavigation);
filterForm?.querySelectorAll('[data-sort]').forEach(select => {
  select.addEventListener('change', () => {
    const priority = filterForm.elements.prioritas;
    if (select.value) priority.value = select.name;
    else if (priority.value === select.name) priority.value = '';
    filterForm.requestSubmit();
  });
});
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
  const previous = dialog.querySelector('[data-photo-prev]');
  const next = dialog.querySelector('[data-photo-next]');
  const position = dialog.querySelector('[data-photo-position]');
  const navError = dialog.querySelector('[data-photo-nav-error]');
  const slides = JSON.parse(document.querySelector('#gallery-slides').textContent);
  const pages = new Map([[slides.page, slides.cards]]);
  const formatDay = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium', timeZone: 'Asia/Jakarta',
  });
  const formatDate = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta',
  });
  let activeImage;
  let pageRequest;
  let currentIndex;

  function updateNavigation() {
    const unavailable = slides.total < 2 || Boolean(pageRequest);
    previous.setAttribute('aria-disabled', String(unavailable));
    next.setAttribute('aria-disabled', String(unavailable));
    position.textContent = pageRequest ? 'Memuat…' : (currentIndex + 1) + ' / ' + slides.total;
  }

  function showDates(card) {
    dates.replaceChildren();
    for (const [label, source, hasTime] of [
      ['Tanggal transaksi', card.transaction_date, false],
      ['Dibuat', card.created_at, true],
      ['Diperbarui', card.updated_at, true],
    ]) {
      const instant = new Date(source);
      if (!source || Number.isNaN(instant.getTime())) continue;
      const term = document.createElement('dt');
      const detail = document.createElement('dd');
      const time = document.createElement('time');
      term.textContent = label;
      time.dateTime = source;
      time.textContent = hasTime ? formatDate.format(instant) + ' WIB' : formatDay.format(instant);
      detail.append(time);
      dates.append(term, detail);
    }
    dates.hidden = dates.childElementCount === 0;
  }

  async function showSlide(card, index) {
    currentIndex = index;
    updateNavigation();
    navError.hidden = true;
    category.textContent = card.service_label;
    title.textContent = card.title || 'Testimoni';
    amount.querySelector('strong').textContent = card.amount_label || '';
    amount.hidden = !card.amount_label;
    description.textContent = card.description || '';
    description.hidden = !card.description;
    showDates(card);

    activeImage?.removeAttribute('src');
    stage.replaceChildren();
    photoError.hidden = true;
    loader.hidden = false;
    panel.setAttribute('aria-busy', 'true');
    if (!dialog.open) dialog.showModal();
    dialog.scrollTop = 0;

    const image = new Image();
    activeImage = image;
    image.alt = 'Foto testimoni ' + title.textContent;
    image.src = slides.photoEndpoint + '/' + card.route_key + '/full';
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
  }

  async function goToNeighbor(direction) {
    if (!dialog.open || slides.total < 2 || pageRequest) return;
    const index = (currentIndex + direction + slides.total) % slides.total;
    const page = 1 + Math.floor(index / slides.pageSize);
    const offset = index % slides.pageSize;
    navError.hidden = true;

    if (!pages.has(page)) {
      const request = new AbortController();
      pageRequest = request;
      updateNavigation();
      const url = new URL(slides.pageUrl, location.href);
      url.searchParams.set('page', page);
      try {
        const response = await fetch(url, { signal: request.signal });
        if (!response.ok) throw new Error('Testimoni berikutnya belum dapat dimuat. Coba lagi.');
        const data = await response.json();
        if (request !== pageRequest) return;
        if (data.page !== page || data.total !== slides.total || data.pageSize !== slides.pageSize || !data.cards?.[offset]) {
          throw new Error('Daftar testimoni berubah. Muat ulang galeri untuk melihat urutan terbaru.');
        }
        pages.set(page, data.cards);
      } catch (error) {
        if (request === pageRequest && dialog.open) {
          navError.textContent = error instanceof Error ? error.message : 'Testimoni belum dapat dimuat.';
          navError.hidden = false;
        }
        return;
      } finally {
        if (request === pageRequest) {
          pageRequest = null;
          updateNavigation();
        }
      }
    }
    if (dialog.open) showSlide(pages.get(page)[offset], index);
  }

  document.querySelectorAll('[data-card]').forEach(link => link.addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const offset = Number(link.dataset.card);
    const card = slides.cards[offset];
    if (!card) return;
    event.preventDefault();
    pageRequest?.abort();
    pageRequest = null;
    showSlide(card, (slides.page - 1) * slides.pageSize + offset);
  }));

  previous.addEventListener('click', () => goToNeighbor(-1));
  next.addEventListener('click', () => goToNeighbor(1));
  dialog.addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey) return;
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      event.preventDefault();
      goToNeighbor(event.key === 'ArrowLeft' ? -1 : 1);
    }
  });

  dialog.addEventListener('click', event => {
    if (event.target === dialog) dialog.close();
  });
  dialog.addEventListener('close', () => {
    if (dialog.open) return;
    pageRequest?.abort();
    pageRequest = null;
    activeImage?.removeAttribute('src');
    activeImage = null;
    stage.replaceChildren();
  });
}
