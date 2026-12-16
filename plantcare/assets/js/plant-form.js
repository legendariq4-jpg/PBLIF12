/* Form tambah/ubah tanaman: isi otomatis dari katalog + pratinjau kartu. */
(() => {
  const form = document.querySelector('[data-plant-form]');
  if (!form) return;
  const catalog = JSON.parse(form.querySelector('[data-catalog]').textContent || '{}');
  const isCreate = form.dataset.mode === 'create';
  const $ = (s) => form.querySelector(s);
  const pv = {
    img: $('[data-pv-img]'), name: $('[data-pv-name]'), latin: $('[data-pv-latin]'), loc: $('[data-pv-loc]'),
    tip: $('[data-pv-tip]'), tipBox: $('[data-pv-tip-box]'),
  };
  let customPhoto = false;
  let lastAutoName = '';

  const placeholder = { name: 'Nama tanaman', latin: 'Nama latin', loc: 'Lokasi' };
  form.querySelectorAll('[data-pv]').forEach((input) => {
    input.addEventListener('input', () => {
      const key = input.dataset.pv;
      pv[key].textContent = input.value.trim() || placeholder[key];
    });
  });

  function syncRow(row) {
    row.classList.toggle('is-off', !row.querySelector('[data-sched-on]').checked);
  }
  form.querySelectorAll('[data-sched-row]').forEach((row) => {
    row.querySelector('[data-sched-on]').addEventListener('change', () => syncRow(row));
  });

  function applyCatalog(id) {
    const c = catalog[id];
    if (!c) {
      if (!customPhoto) pv.img.src = pv.img.dataset.placeholder || pv.img.src;
      pv.tipBox.hidden = true;
      return;
    }
    if (!customPhoto) {
      pv.img.src = c.image;
      const box = document.querySelector('#plant-photo-preview');
      if (box) box.innerHTML = `<img src="${c.image}" alt="">`;
    }
    pv.tip.textContent = c.tip || '';
    pv.tipBox.hidden = !c.tip;
    if (!isCreate) return;

    const name = form.elements.name;
    if (!name.value.trim() || name.value === lastAutoName) {
      name.value = c.name;
      lastAutoName = c.name;
      name.dispatchEvent(new Event('input'));
    }
    form.elements.latin_name.value = c.latin;
    form.elements.latin_name.dispatchEvent(new Event('input'));
    form.elements.light.value = c.light;

    form.querySelectorAll('[data-sched-row]').forEach((row) => {
      const rule = c.rules[row.dataset.schedRow];
      row.querySelector('[data-sched-on]').checked = Boolean(rule);
      if (rule) {
        row.querySelector('[data-sched-interval]').value = rule.interval;
        row.querySelector('[data-sched-time]').value = rule.time;
      }
      syncRow(row);
    });
  }

  pv.img.dataset.placeholder = pv.img.src;
  form.querySelectorAll('input[name="catalog_id"]').forEach((radio) => {
    radio.addEventListener('change', () => applyCatalog(radio.value));
  });

  form.addEventListener('preview:ready', (e) => {
    customPhoto = true;
    pv.img.src = e.detail;
  });

  // Saat membuka form tambah dengan katalog sudah terpilih (mis. dari ?katalog=), terapkan.
  const checked = form.querySelector('input[name="catalog_id"]:checked');
  if (isCreate && checked && checked.value) applyCatalog(checked.value);
})();
