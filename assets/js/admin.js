(() => {
  const baseUrl = document.body.dataset.baseUrl || '/';
  const loadingView = document.querySelector('[data-admin-loading]');
  const loginView = document.querySelector('[data-admin-login]');
  const dashboardView = document.querySelector('[data-admin-dashboard]');
  const loginForm = document.querySelector('[data-login-form]');
  let csrfToken = '';
  let records = { posts: [], vacancies: [], metrics: [], clients: [] };
  const previewState = { postCoverUrl: '', vacancyCoverUrl: '', clientLogoUrl: '', postObjectUrl: '', vacancyObjectUrl: '', clientObjectUrl: '' };

  class RequestError extends Error {
    constructor(message, status) { super(message); this.status = status; }
  }

  const request = async (path, options = {}) => {
    const headers = new Headers(options.headers || {});
    headers.set('Accept', 'application/json');
    if (csrfToken && options.method && options.method !== 'GET') headers.set('X-CSRF-Token', csrfToken);
    if (options.body && !(options.body instanceof FormData)) headers.set('Content-Type', 'application/json');
    const response = await fetch(`${baseUrl}${path.replace(/^\//, '')}`, { ...options, headers, credentials: 'same-origin' });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) throw new RequestError(payload?.error?.message || 'O pedido não foi concluído.', response.status);
    return payload.data;
  };

  const showView = (view) => {
    document.body.classList.toggle('is-admin-login', view === 'login');
    loadingView.hidden = true;
    loginView.hidden = view !== 'login';
    dashboardView.hidden = view !== 'dashboard';
  };

  const setFeedback = (element, message, error = false) => {
    if (!element) return;
    element.textContent = message;
    element.classList.toggle('is-error', error);
    element.classList.toggle('is-success', !error && message !== '');
  };

  const formatDate = (value) => {
    if (!value) return 'Sem data';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Sem data' : new Intl.DateTimeFormat('pt-AO', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'Africa/Luanda' }).format(date);
  };

  const toLuandaDateTimeInput = (value) => {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    return new Date(date.getTime() + 60 * 60 * 1000).toISOString().slice(0, 16);
  };

  const node = (tag, className, text) => {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
  };

  const actionButton = (action, id, label, danger = false) => {
    const button = node('button', danger ? 'small-action small-action-delete' : 'small-action', label);
    button.type = 'button';
    button.dataset.action = action;
    button.dataset.id = String(id);
    return button;
  };

  const makeRow = ({ id, title, description, category, state, date, actions, image, activity }) => {
    const row = node('article', 'admin-post-item');
    const main = node('div', 'admin-post-main');
    if (image) {
      const logo = node('img', 'admin-client-logo');
      logo.src = image;
      logo.alt = '';
      main.append(logo);
    }
    if (category) main.append(node('span', 'admin-post-category', category));
    main.append(node('h3', '', title));
    if (description) main.append(node('p', '', description));
    const meta = node('div', 'admin-post-meta');
    if (state) {
      const pill = node('span', `status-pill ${state.className || ''}`, state.label);
      meta.append(pill);
    }
    if (date) meta.append(node('time', '', date));
    if (activity) meta.append(node('span', 'admin-activity-count', activity));
    if (meta.childNodes.length) main.append(meta);
    const actionsWrap = node('div', 'admin-post-actions');
    actions.forEach((action) => actionsWrap.append(action));
    row.append(main, actionsWrap);
    return row;
  };

  const renderPosts = () => {
    const list = document.querySelector('[data-admin-post-list]');
    list.replaceChildren();
    document.querySelector('[data-post-count]').textContent = String(records.posts.length).padStart(2, '0');
    if (!records.posts.length) {
      list.append(node('p', 'admin-list-empty', 'Ainda não existem publicações. Use o formulário para criar a primeira.'));
      return;
    }
    records.posts.forEach((post) => {
      const scheduled = post.status === 'published' && post.published_at && new Date(post.published_at).getTime() > Date.now();
      const status = scheduled ? { label: 'Agendado', className: 'is-draft' } : post.status === 'published' ? { label: 'Publicado', className: 'is-published' } : { label: 'Rascunho', className: 'is-draft' };
      list.append(makeRow({
        id: post.id, title: post.title, description: post.summary,
        category: post.category === 'project' ? 'Projecto' : 'Notícia', state: status,
        date: scheduled ? `Publicação prevista para ${formatDate(post.published_at)}` : post.status === 'published' ? formatDate(post.published_at) : `Actualizado ${formatDate(post.updated_at)}`,
        activity: post.category === 'project' ? `${Number(post.demo_request_count || 0)} pedido(s) de demonstração` : '',
        actions: [actionButton('post-edit', post.id, 'Editar'), actionButton('post-delete', post.id, 'Eliminar', true)],
      }));
    });
  };

  const renderVacancies = () => {
    const list = document.querySelector('[data-admin-vacancy-list]');
    list.replaceChildren();
    document.querySelector('[data-vacancy-count]').textContent = String(records.vacancies.length).padStart(2, '0');
    if (!records.vacancies.length) {
      list.append(node('p', 'admin-list-empty', 'Ainda não existem vagas. Publique uma oportunidade quando a empresa estiver a recrutar.'));
      return;
    }
    records.vacancies.forEach((vacancy) => {
      const scheduled = vacancy.status === 'published' && vacancy.published_at && new Date(vacancy.published_at).getTime() > Date.now();
      const state = scheduled ? { label: 'Agendada', className: 'is-draft' } : vacancy.status === 'published' ? { label: 'Publicado', className: 'is-published' } : vacancy.status === 'closed' ? { label: 'Encerrada', className: 'is-draft' } : { label: 'Rascunho', className: 'is-draft' };
      list.append(makeRow({
        id: vacancy.id, title: vacancy.title,
        description: [vacancy.department, vacancy.location, vacancy.employment_type, vacancy.summary].filter(Boolean).join(' · '),
        category: 'Candidaturas até ' + (vacancy.closing_at ? formatDate(vacancy.closing_at) : 'sem prazo definido'),
        state, date: scheduled ? `Publicação prevista para ${formatDate(vacancy.published_at)}` : `Actualizado ${formatDate(vacancy.updated_at)}`,
        activity: `${Number(vacancy.application_count || 0)} candidatura(s) recebida(s)`,
        actions: [actionButton('vacancy-edit', vacancy.id, 'Editar'), actionButton('vacancy-delete', vacancy.id, 'Eliminar', true)],
        image: vacancy.cover_url,
      }));
    });
  };

  const renderClients = () => {
    const list = document.querySelector('[data-admin-client-list]');
    list.replaceChildren();
    document.querySelector('[data-client-count]').textContent = String(records.clients.length).padStart(2, '0');
    if (!records.clients.length) {
      list.append(node('p', 'admin-list-empty', 'Ainda não existem clientes registados.'));
      return;
    }
    records.clients.forEach((client) => {
      list.append(makeRow({
        id: client.id, title: client.name, description: [client.sector, client.website_url].filter(Boolean).join(' · '),
        category: `Ordem ${client.sort_order}`, state: client.is_visible ? { label: 'Visível', className: 'is-published' } : { label: 'Oculto', className: 'is-draft' },
        image: client.logo_url,
        actions: [actionButton('client-edit', client.id, 'Editar'), actionButton('client-delete', client.id, 'Eliminar', true)],
      }));
    });
  };

  const createInput = (parent, labelText, name, value, type = 'text') => {
    const wrapper = node('div', 'metric-editor-field');
    const label = node('label', '', labelText);
    const input = node('input');
    input.type = type;
    input.name = name;
    input.value = value ?? '';
    wrapper.append(label, input);
    parent.append(wrapper);
    return input;
  };

  const collectTranslations = (form, fields) => Object.fromEntries(['en', 'fr'].map((locale) => [
    locale,
    Object.fromEntries(fields.map((field) => [
      field,
      form.elements.namedItem(`translations[${locale}][${field}]`)?.value.trim() || '',
    ])),
  ]));

  const fillTranslations = (form, translations, fields) => {
    ['en', 'fr'].forEach((locale) => fields.forEach((field) => {
      const input = form.elements.namedItem(`translations[${locale}][${field}]`);
      if (input) input.value = translations?.[locale]?.[field] || '';
    }));
  };

  const translationTimers = new WeakMap();
  const getTranslationOutputs = (form, field) => ({
    en: form.elements.namedItem(`translations[en][${field}]`),
    fr: form.elements.namedItem(`translations[fr][${field}]`),
  });
  const translationStatus = (form, message, error = false) => {
    const feedback = form.querySelector('[data-translation-feedback]');
    if (!feedback) return;
    feedback.textContent = message;
    feedback.classList.toggle('is-error', error);
  };
  const translateField = async (form, type, field, force = false) => {
    const source = form.elements.namedItem(field);
    const text = source?.value.trim() || '';
    const outputs = getTranslationOutputs(form, field);
    if (!text) {
      if (outputs.en) outputs.en.value = '';
      if (outputs.fr) outputs.fr.value = '';
      if (source) source.dataset.translationSource = '';
      return;
    }
    if (!outputs.en || !outputs.fr) throw new Error('Os campos de tradução automática não estão disponíveis.');
    if (!force && source.dataset.translationSource === text && outputs.en.value.trim() && outputs.fr.value.trim()) return;

    const version = Number(source.dataset.translationVersion || 0) + 1;
    source.dataset.translationVersion = String(version);
    translationStatus(form, `A traduzir “${field}” para inglês e francês…`);
    try {
      const result = await request('/api/admin/translate', {
        method: 'POST',
        body: JSON.stringify({ type, field, text }),
      });
      if (source.dataset.translationVersion !== String(version) || source.value.trim() !== text) return;
      outputs.en.value = result.translations.en;
      outputs.fr.value = result.translations.fr;
      source.dataset.translationSource = text;
      translationStatus(form, 'Traduções em inglês e francês actualizadas automaticamente.');
    } catch (error) {
      if (source.dataset.translationVersion === String(version)) translationStatus(form, error.message, true);
      throw error;
    }
  };
  const configureAutoTranslations = (form, type, fields) => {
    const timers = new Map();
    translationTimers.set(form, timers);
    fields.forEach((field) => {
      const source = form.elements.namedItem(field);
      if (!source) return;
      source.addEventListener('input', () => {
        clearTimeout(timers.get(field));
        const text = source.value.trim();
        if (!text) {
          const outputs = getTranslationOutputs(form, field);
          if (outputs.en) outputs.en.value = '';
          if (outputs.fr) outputs.fr.value = '';
          source.dataset.translationSource = '';
          translationStatus(form, 'Os campos em inglês e francês serão limpos quando o campo em português ficar vazio.');
          return;
        }
        if (source.dataset.translationSource !== text) {
          const outputs = getTranslationOutputs(form, field);
          if (outputs.en) outputs.en.value = '';
          if (outputs.fr) outputs.fr.value = '';
        }
        translationStatus(form, 'A tradução será actualizada automaticamente após terminar de escrever.');
        timers.set(field, setTimeout(() => { translateField(form, type, field).catch(() => {}); }, 750));
      });
      source.addEventListener('blur', () => {
        clearTimeout(timers.get(field));
        translateField(form, type, field).catch(() => {});
      });
    });
  };
  const markExistingTranslationsCurrent = (form, fields) => {
    fields.forEach((field) => {
      const source = form.elements.namedItem(field);
      const outputs = getTranslationOutputs(form, field);
      if (!source) return;
      if (!source.value.trim() || (outputs.en?.value.trim() && outputs.fr?.value.trim())) {
        source.dataset.translationSource = source.value.trim();
      } else {
        delete source.dataset.translationSource;
      }
    });
  };
  const resetTranslationState = (form, fields) => {
    fields.forEach((field) => {
      const source = form.elements.namedItem(field);
      if (source) {
        delete source.dataset.translationSource;
        delete source.dataset.translationVersion;
      }
    });
    const timers = translationTimers.get(form);
    timers?.forEach((timer) => clearTimeout(timer));
    timers?.clear();
    translationStatus(form, '');
  };
  const ensureTranslations = async (form, type, fields) => {
    const timers = translationTimers.get(form);
    for (const field of fields) {
      clearTimeout(timers?.get(field));
      await translateField(form, type, field);
    }
  };

  const renderMetrics = () => {
    const list = document.querySelector('[data-admin-metrics]');
    list.replaceChildren();
    if (!records.metrics.length) {
      list.append(node('p', 'admin-list-empty', 'Não há métricas configuradas.'));
      return;
    }
    records.metrics.forEach((metric) => {
      const form = node('form', 'metric-editor-card');
      form.dataset.id = String(metric.id);
      const heading = node('h3', '', metric.label);
      const fields = node('div', 'metric-editor-fields');
      createInput(fields, 'Valor', 'value', metric.value);
      createInput(fields, 'Rótulo', 'label', metric.label);
      createInput(fields, 'Ordem', 'sort_order', metric.sort_order, 'number').min = '0';
      const translations = node('details', 'translation-fields');
      const translationsSummary = node('summary', '', 'Rótulos em inglês e francês');
      const translationGrid = node('div', 'translation-language-grid');
      [['en', 'English'], ['fr', 'Français']].forEach(([locale, language]) => {
        const fieldset = node('fieldset');
        fieldset.append(node('legend', '', language));
        createInput(fieldset, locale === 'en' ? 'Label' : 'Libellé', `translations[${locale}][label]`, metric.translations?.[locale]?.label || '');
        translationGrid.append(fieldset);
      });
      translations.append(translationsSummary, translationGrid);
      fields.append(translations);
      const keyNote = node('span', 'metric-key-note', `Indicador: ${metric.metric_key}`);
      const visibleField = node('div', 'metric-editor-field');
      const visibleLabel = node('label', '', 'Visibilidade');
      const visible = node('select');
      visible.name = 'is_visible';
      [['true', 'Visível'], ['false', 'Oculto']].forEach(([value, text]) => {
        const option = node('option', '', text);
        option.value = value;
        option.selected = String(metric.is_visible) === value;
        visible.append(option);
      });
      visibleField.append(visibleLabel, visible);
      fields.append(visibleField);
      const actions = node('div', 'metric-editor-actions');
      const save = node('button', 'button button-dark', 'Guardar métrica');
      save.type = 'submit';
      actions.append(keyNote, save);
      form.append(heading, fields, actions);
      list.append(form);
    });
  };

  const loadAll = async () => {
    const [posts, vacancies, metrics, clients] = await Promise.all([
      request('/api/admin/posts'), request('/api/admin/vacancies'), request('/api/admin/metrics'), request('/api/admin/clients'),
    ]);
    records = { posts, vacancies, metrics, clients };
    renderPosts(); renderVacancies(); renderMetrics(); renderClients();
    renderOverviewBars('[data-overview-content-chart]', [
      { label: 'Publicações', value: posts.length },
      { label: 'Vagas', value: vacancies.length },
      { label: 'Indicadores', value: metrics.length },
      { label: 'Clientes e parceiros', value: clients.length },
    ], 'Ainda não há conteúdos registados.');
    void loadOverviewAnalytics();
  };

  const formatCount = (value) => new Intl.NumberFormat('pt-AO').format(Number(value || 0));
  const svgElement = (tag, attributes = {}, text) => {
    const element = document.createElementNS('http://www.w3.org/2000/svg', tag);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, String(value)));
    if (text !== undefined) element.textContent = text;
    return element;
  };
  const luandaDate = (date) => {
    const parts = new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Luanda', year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(date);
    const values = Object.fromEntries(parts.map((part) => [part.type, part.value]));
    return `${values.year}-${values.month}-${values.day}`;
  };
  const renderOverviewTraffic = (analytics) => {
    const target = document.querySelector('[data-overview-traffic]');
    const total = Number(analytics.totals?.page_views || 0);
    document.querySelector('[data-overview-view-total]').textContent = formatCount(total);
    target.replaceChildren();
    if (!analytics.daily?.length) {
      target.append(node('p', 'admin-list-empty', 'Ainda não há visitas registadas para este período.'));
      return;
    }

    const days = Math.min(365, Math.max(7, Number(document.querySelector('[data-overview-days]').value || 30)));
    const today = Date.parse(`${luandaDate(new Date())}T00:00:00Z`);
    const start = today - (days - 1) * 86400000;
    const daily = new Map(analytics.daily.map((row) => [String(row.day).slice(0, 10), Number(row.page_views || 0)]));
    const points = Array.from({ length: days }, (_, index) => {
      const date = new Date(start + index * 86400000);
      const key = date.toISOString().slice(0, 10);
      return { date, value: daily.get(key) || 0 };
    });
    const width = 760; const height = 276;
    const plot = { left: 54, right: 18, top: 18, bottom: 38 };
    const plotWidth = width - plot.left - plot.right;
    const plotHeight = height - plot.top - plot.bottom;
    const maximum = Math.max(1, ...points.map((point) => point.value));
    const positions = points.map((point, index) => ({
      x: plot.left + (points.length === 1 ? plotWidth / 2 : (index / (points.length - 1)) * plotWidth),
      y: plot.top + plotHeight - (point.value / maximum) * plotHeight,
      ...point,
    }));
    const svg = svgElement('svg', { class: 'overview-traffic-svg', viewBox: `0 0 ${width} ${height}`, role: 'img', 'aria-label': `Visualizações diárias nos últimos ${days} dias` });
    const defs = svgElement('defs');
    const gradient = svgElement('linearGradient', { id: 'overview-traffic-gradient', x1: '0', x2: '0', y1: '0', y2: '1' });
    gradient.append(svgElement('stop', { offset: '0%', 'stop-color': '#f7941d', 'stop-opacity': '.28' }), svgElement('stop', { offset: '100%', 'stop-color': '#f7941d', 'stop-opacity': '0' }));
    defs.append(gradient);
    svg.append(defs);

    const tickCount = 4;
    for (let index = 0; index <= tickCount; index += 1) {
      const ratio = index / tickCount;
      const y = plot.top + ratio * plotHeight;
      const value = Math.round(maximum * (1 - ratio));
      svg.append(svgElement('line', { x1: plot.left, x2: width - plot.right, y1: y, y2: y, class: 'overview-chart-gridline' }));
      svg.append(svgElement('text', { x: plot.left - 10, y: y + 4, class: 'overview-chart-axis-label', 'text-anchor': 'end' }, formatCount(value)));
    }
    const xTickIndexes = [...new Set([0, Math.round((days - 1) / 4), Math.round((days - 1) / 2), Math.round((days - 1) * 3 / 4), days - 1])];
    xTickIndexes.forEach((index) => {
      const point = positions[index];
      const label = new Intl.DateTimeFormat('pt-AO', { day: '2-digit', month: 'short', timeZone: 'Africa/Luanda' }).format(point.date);
      svg.append(svgElement('text', { x: point.x, y: height - 10, class: 'overview-chart-axis-label', 'text-anchor': index === 0 ? 'start' : index === days - 1 ? 'end' : 'middle' }, label));
    });

    const baseY = plot.top + plotHeight;
    const linePath = positions.map((point, index) => `${index ? 'L' : 'M'} ${point.x.toFixed(2)} ${point.y.toFixed(2)}`).join(' ');
    const areaPath = `${linePath} L ${positions[positions.length - 1].x.toFixed(2)} ${baseY} L ${positions[0].x.toFixed(2)} ${baseY} Z`;
    svg.append(svgElement('path', { d: areaPath, class: 'overview-chart-area' }), svgElement('path', { d: linePath, class: 'overview-chart-line' }));
    const markerIndexes = [...new Set([0, ...xTickIndexes, days - 1])];
    markerIndexes.forEach((index) => {
      const point = positions[index];
      const marker = svgElement('circle', { cx: point.x, cy: point.y, r: 4, class: 'overview-chart-point' });
      marker.append(svgElement('title', {}, `${new Intl.DateTimeFormat('pt-AO', { dateStyle: 'medium', timeZone: 'Africa/Luanda' }).format(point.date)}: ${formatCount(point.value)} visualizações`));
      svg.append(marker);
    });
    target.append(svg);
  };
  const renderOverviewBars = (selector, rows, emptyMessage) => {
    const target = document.querySelector(selector);
    target.replaceChildren();
    if (!rows.length) {
      target.append(node('p', 'admin-list-empty', emptyMessage));
      return;
    }
    const maximum = Math.max(1, ...rows.map((row) => Number(row.value || 0)));
    rows.forEach((row, index) => {
      const item = node('div', 'overview-bar-row');
      item.style.setProperty('--bar-index', String(index));
      const heading = node('div', 'overview-bar-label');
      heading.append(node('span', '', row.label), node('strong', '', formatCount(row.value)));
      const track = node('div', 'overview-bar-track');
      const fill = node('span', 'overview-bar-fill');
      fill.style.width = `${Number(row.value || 0) / maximum * 100}%`;
      track.append(fill);
      item.append(heading, track);
      target.append(item);
    });
  };
  const renderOverviewDevices = (rows) => {
    const target = document.querySelector('[data-overview-devices]');
    target.replaceChildren();
    const colors = ['#f7941d', '#123d4a', '#55a790', '#edbd69'];
    const devices = rows.map((row) => ({
      label: ({ mobile: 'Telemóvel', tablet: 'Tablet', desktop: 'Computador', unknown: 'Desconhecido' }[row.device_type] || row.device_type),
      value: Number(row.page_views || 0),
    })).filter((row) => row.value > 0);
    const total = devices.reduce((sum, row) => sum + row.value, 0);
    if (!total) {
      target.append(node('p', 'admin-list-empty', 'Ainda não há dados de dispositivos para este período.'));
      return;
    }
    const wrap = node('div', 'overview-device-wrap');
    const svg = svgElement('svg', { class: 'overview-donut-svg', viewBox: '0 0 156 156', role: 'img', 'aria-label': `Visitas por dispositivo: ${devices.map((row) => `${row.label}, ${formatCount(row.value)}`).join('; ')}` });
    const radius = 54;
    const circumference = 2 * Math.PI * radius;
    svg.append(svgElement('circle', { cx: 78, cy: 78, r: radius, fill: 'none', stroke: '#edf1f2', 'stroke-width': 20 }));
    let offset = 0;
    devices.forEach((device, index) => {
      const length = (device.value / total) * circumference;
      svg.append(svgElement('circle', { cx: 78, cy: 78, r: radius, fill: 'none', stroke: colors[index % colors.length], 'stroke-width': 20, 'stroke-dasharray': `${length} ${circumference - length}`, 'stroke-dashoffset': -offset, transform: 'rotate(-90 78 78)' }));
      offset += length;
    });
    svg.append(svgElement('text', { x: 78, y: 75, class: 'overview-donut-total', 'text-anchor': 'middle' }, formatCount(total)), svgElement('text', { x: 78, y: 94, class: 'overview-donut-caption', 'text-anchor': 'middle' }, 'visitas'));
    const legend = node('ul', 'overview-device-legend');
    devices.forEach((device, index) => {
      const item = node('li', 'overview-device-item');
      const label = node('span', 'overview-device-name', device.label);
      label.style.setProperty('--device-color', colors[index % colors.length]);
      item.append(label, node('strong', '', `${formatCount(device.value)} · ${Math.round(device.value / total * 100)}%`));
      legend.append(item);
    });
    wrap.append(svg, legend);
    target.append(wrap);
  };
  const loadOverviewAnalytics = async () => {
    const days = Math.min(365, Math.max(7, Number(document.querySelector('[data-overview-days]').value || 30)));
    const traffic = document.querySelector('[data-overview-traffic]');
    traffic.replaceChildren(node('p', 'feed-status', 'A carregar visitas…'));
    try {
      const data = await request(`/api/admin/analytics?days=${days}`);
      renderOverviewTraffic(data);
      renderOverviewDevices(data.devices || []);
      renderOverviewBars('[data-overview-interest-chart]', [
        { label: 'Pedidos de demonstração', value: data.totals?.demo_requests || 0 },
        { label: 'Candidaturas', value: data.totals?.applications || 0 },
      ], 'Ainda não há pedidos registados neste período.');
    } catch (error) {
      showPanelError('[data-overview-traffic]', error);
      showPanelError('[data-overview-devices]', error);
      showPanelError('[data-overview-interest-chart]', error);
    }
  };
  const safeLink = (value, sameOrigin = false) => {
    if (!value) return '';
    try {
      const url = new URL(value, document.baseURI);
      if (!['http:', 'https:'].includes(url.protocol)) return '';
      if (sameOrigin && url.origin !== window.location.origin) return '';
      return url.href;
    } catch (_) { return ''; }
  };
  const showPanelError = (selector, error) => {
    const target = document.querySelector(selector);
    if (!target) return;
    target.replaceChildren(node('p', 'admin-list-empty is-error', error.message || 'Não foi possível carregar esta informação.'));
  };
  const renderBars = (selector, rows, labelKey, valueKey, emptyMessage, formatLabel = (value) => value) => {
    const target = document.querySelector(selector);
    target.replaceChildren();
    if (!rows?.length) {
      target.append(node('p', 'admin-list-empty', emptyMessage));
      return;
    }
    const maximum = Math.max(1, ...rows.map((row) => Number(row[valueKey] || 0)));
    rows.forEach((row) => {
      const item = node('div', 'insight-bar-row');
      const head = node('div', 'insight-bar-label');
      head.append(node('span', '', formatLabel(row[labelKey] ?? '—')), node('strong', '', formatCount(row[valueKey])));
      const track = node('div', 'insight-bar-track');
      const bar = node('span', 'insight-bar-fill');
      bar.style.width = `${Math.max(2, Math.min(100, Number(row[valueKey] || 0) / maximum * 100))}%`;
      track.append(bar);
      item.append(head, track);
      target.append(item);
    });
  };

  const loadAnalytics = async () => {
    const days = Math.min(365, Math.max(7, Number(document.querySelector('[data-analytics-days]').value || 30)));
    const target = document.querySelector('[data-analytics-summary]');
    target.replaceChildren(node('p', 'feed-status', 'A carregar visitas…'));
    try {
      const data = await request(`/api/admin/analytics?days=${days}`);
      target.replaceChildren();
      [
        ['Visualizações', data.totals?.page_views],
        ['Pedidos de demonstração', data.totals?.demo_requests],
        ['Candidaturas', data.totals?.applications],
      ].forEach(([label, value]) => {
        const card = node('article', 'insight-kpi');
        card.append(node('span', '', label), node('strong', '', formatCount(value)));
        target.append(card);
      });
      renderBars('[data-analytics-daily]', data.daily, 'day', 'page_views', 'Ainda não há visitas registadas.', (value) => {
        const date = new Date(`${value}T00:00:00`);
        return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('pt-AO', { day: '2-digit', month: 'short', timeZone: 'Africa/Luanda' }).format(date);
      });
      renderBars('[data-analytics-pages]', data.top_pages, 'page_path', 'page_views', 'Ainda não há páginas registadas.');
      renderBars('[data-analytics-devices]', data.devices, 'device_type', 'page_views', 'Ainda não há dispositivos registados.', (value) => ({ mobile: 'Telemóvel', tablet: 'Tablet', desktop: 'Computador', unknown: 'Desconhecido' }[value] || value));
      renderBars('[data-analytics-sources]', data.sources, 'source', 'page_views', 'Ainda não há origens externas registadas.', (value) => value === 'direct' ? 'Acesso directo' : value);
      const exportLink = document.querySelector('[data-export-link="analytics"]');
      exportLink.href = `${baseUrl}api/admin/export?type=analytics&days=${days}`;
    } catch (error) {
      showPanelError('[data-analytics-summary]', error);
      ['[data-analytics-daily]', '[data-analytics-pages]', '[data-analytics-devices]', '[data-analytics-sources]'].forEach((selector) => showPanelError(selector, error));
    }
  };

  const renderInbox = (items) => {
    const list = document.querySelector('[data-admin-inbox]');
    list.replaceChildren();
    if (!items.length) {
      list.append(node('p', 'admin-list-empty', 'Ainda não foram recebidas candidaturas ou solicitações de demonstração.'));
      return;
    }
    const statusLabels = { new: 'Novo', in_progress: 'Em acompanhamento', resolved: 'Concluído' };
    items.forEach((item) => {
      const card = node('article', 'inbox-card');
      const heading = node('div', 'inbox-card-heading');
      const kind = item.kind === 'application' ? 'Candidatura' : 'Demonstração';
      const title = node('div');
      title.append(node('span', 'panel-overline', kind), node('h3', '', item.content_title || 'Conteúdo removido'));
      const status = node('select', 'inbox-status');
      status.setAttribute('aria-label', `Estado do pedido de ${item.person_name || 'contacto'}`);
      status.dataset.inboxKind = item.kind;
      status.dataset.inboxId = String(item.id);
      Object.entries(statusLabels).forEach(([value, label]) => {
        const option = node('option', '', label);
        option.value = value;
        option.selected = item.status === value;
        status.append(option);
      });
      heading.append(title, status);
      const details = node('div', 'inbox-details');
      const detailRows = [
        ['Nome', item.person_name], ['E-mail', item.email], ['Telefone', item.phone],
        [item.kind === 'application' ? 'Vaga' : 'Representação', item.detail === 'Candidatura' ? null : item.detail],
        ['Empresa/organização', item.organization], ['Recebido', formatDate(item.created_at)],
      ];
      detailRows.filter(([, value]) => value).forEach(([label, value]) => {
        const row = node('p');
        row.append(node('strong', '', `${label}: `), document.createTextNode(String(value)));
        details.append(row);
      });
      if (item.message) {
        const message = node('p', 'inbox-message');
        message.append(node('strong', '', 'Mensagem: '), document.createTextNode(String(item.message)));
        details.append(message);
      }
      const links = node('div', 'inbox-links');
      const profile = safeLink(item.profile_url);
      if (profile) {
        const link = node('a', '', 'Perfil profissional'); link.href = profile; link.target = '_blank'; link.rel = 'noopener noreferrer'; links.append(link);
      }
      [['cv_url', 'cv_original_name', 'Descarregar CV'], ['certificate_url', 'certificate_original_name', 'Descarregar certificado']].forEach(([urlKey, nameKey, fallback]) => {
        const url = safeLink(item[urlKey], true);
        if (!url) return;
        const link = node('a', '', item[nameKey] || fallback); link.href = url; link.rel = 'nofollow'; links.append(link);
      });
      if (links.childNodes.length) details.append(links);
      card.append(heading, details);
      list.append(card);
    });
  };

  const loadInbox = async () => {
    const list = document.querySelector('[data-admin-inbox]');
    list.replaceChildren(node('p', 'feed-status', 'A carregar pedidos…'));
    try { renderInbox(await request('/api/admin/inbox')); }
    catch (error) { showPanelError('[data-admin-inbox]', error); }
  };

  const loadHistory = async () => {
    const activityTarget = document.querySelector('[data-admin-activity]');
    const revisionsTarget = document.querySelector('[data-admin-revisions]');
    activityTarget.replaceChildren(node('p', 'feed-status', 'A carregar actividade…'));
    revisionsTarget.replaceChildren(node('p', 'feed-status', 'A carregar revisões…'));
    try {
      const [activity, revisions] = await Promise.all([request('/api/admin/activity'), request('/api/admin/revisions')]);
      activityTarget.replaceChildren();
      if (!activity.length) activityTarget.append(node('p', 'admin-list-empty', 'Ainda não há alterações registadas.'));
      activity.forEach((item) => {
        const row = node('article', 'history-row');
        row.append(node('strong', '', item.summary || `${item.action} · ${item.entity_type}`), node('span', '', `${item.admin_name || 'Administrador'} · ${formatDate(item.created_at)}`));
        activityTarget.append(row);
      });
      revisionsTarget.replaceChildren();
      if (!revisions.length) revisionsTarget.append(node('p', 'admin-list-empty', 'Ainda não existem versões anteriores.'));
      revisions.forEach((revision) => {
        const row = node('article', 'history-row revision-row');
        const label = `${revision.entity_type === 'post' ? 'Publicação' : 'Vaga'} #${revision.entity_id}`;
        row.append(node('strong', '', label), node('span', '', `${revision.admin_name || 'Administrador'} · ${formatDate(revision.created_at)}`));
        const restore = actionButton('revision-restore', revision.id, revision.can_restore ? 'Restaurar' : 'Conteúdo eliminado');
        restore.disabled = !revision.can_restore;
        row.append(restore);
        revisionsTarget.append(row);
      });
    } catch (error) {
      showPanelError('[data-admin-activity]', error);
      showPanelError('[data-admin-revisions]', error);
    }
  };

  const loadAdminPanel = (name) => {
    if (name === 'analytics') return loadAnalytics();
    if (name === 'inbox') return loadInbox();
    if (name === 'history') return loadHistory();
  };

  const clearPreview = (inputSelector, previewSelector, captionSelector, currentUrlKey, objectUrlKey) => {
    if (previewState[objectUrlKey]) URL.revokeObjectURL(previewState[objectUrlKey]);
    previewState[objectUrlKey] = '';
    previewState[currentUrlKey] = '';
    const input = document.querySelector(inputSelector);
    const preview = document.querySelector(previewSelector);
    input.value = '';
    preview.hidden = true;
    preview.querySelector('img').removeAttribute('src');
    document.querySelector(captionSelector).textContent = '';
  };

  const resetPostForm = () => {
    const form = document.querySelector('[data-post-form]');
    form.reset();
    resetTranslationState(form, ['title', 'summary', 'body']);
    form.elements.namedItem('id').value = '';
    form.elements.namedItem('category').value = 'news';
    form.elements.namedItem('status').value = 'draft';
    form.elements.namedItem('demo_enabled').checked = false;
    document.querySelector('[data-demo-option]').hidden = true;
    document.querySelector('[data-post-editor-mode]').textContent = 'Nova publicação';
    document.querySelector('[data-save-post]').textContent = 'Guardar publicação';
    document.querySelector('[data-cancel-edit="post"]').hidden = true;
    clearPreview('#post-cover', '[data-cover-preview]', '[data-cover-caption]', 'postCoverUrl', 'postObjectUrl');
    setFeedback(document.querySelector('[data-post-feedback]'), '');
  };

  const resetVacancyForm = () => {
    const form = document.querySelector('[data-vacancy-form]');
    form.reset();
    resetTranslationState(form, ['title', 'department', 'location', 'employment_type', 'summary', 'body']);
    form.elements.namedItem('id').value = '';
    form.elements.namedItem('location').value = 'Huambo, Angola';
    form.elements.namedItem('application_email').value = 'geral@aksanti.xyz';
    form.elements.namedItem('status').value = 'draft';
    document.querySelector('[data-vacancy-editor-mode]').textContent = 'Nova vaga';
    document.querySelector('[data-cancel-edit="vacancy"]').hidden = true;
    clearPreview('#vacancy-cover', '[data-vacancy-cover-preview]', '[data-vacancy-cover-caption]', 'vacancyCoverUrl', 'vacancyObjectUrl');
    setFeedback(document.querySelector('[data-vacancy-feedback]'), '');
  };

  const resetClientForm = () => {
    const form = document.querySelector('[data-client-form]');
    form.reset();
    form.elements.namedItem('id').value = '';
    form.elements.namedItem('sort_order').value = '0';
    document.querySelector('[data-client-editor-mode]').textContent = 'Novo cliente';
    document.querySelector('[data-cancel-edit="client"]').hidden = true;
    clearPreview('#client-logo', '[data-client-logo-preview]', '[data-client-logo-caption]', 'clientLogoUrl', 'clientObjectUrl');
    setFeedback(document.querySelector('[data-client-feedback]'), '');
  };

  const editPost = (post) => {
    const form = document.querySelector('[data-post-form]');
    ['id', 'title', 'category', 'summary', 'body', 'status'].forEach((key) => { form.elements.namedItem(key).value = post[key] ?? ''; });
    form.elements.namedItem('published_at').value = toLuandaDateTimeInput(post.published_at);
    fillTranslations(form, post.translations, ['title', 'summary', 'body']);
    markExistingTranslationsCurrent(form, ['title', 'summary', 'body']);
    form.elements.namedItem('demo_enabled').checked = Boolean(post.demo_enabled);
    document.querySelector('[data-demo-option]').hidden = post.category !== 'project';
    document.querySelector('[data-post-editor-mode]').textContent = 'A editar publicação';
    document.querySelector('[data-save-post]').textContent = 'Guardar alterações';
    document.querySelector('[data-cancel-edit="post"]').hidden = false;
    clearPreview('#post-cover', '[data-cover-preview]', '[data-cover-caption]', 'postCoverUrl', 'postObjectUrl');
    if (post.cover_url) {
      previewState.postCoverUrl = post.cover_url;
      document.querySelector('[data-cover-preview] img').src = post.cover_url;
      document.querySelector('[data-cover-caption]').textContent = 'Imagem actual. Seleccione outra para a substituir.';
      document.querySelector('[data-cover-preview]').hidden = false;
    }
    document.querySelector('#post-title').focus();
  };

  const editVacancy = (vacancy) => {
    const form = document.querySelector('[data-vacancy-form]');
    ['id', 'title', 'department', 'location', 'employment_type', 'summary', 'body', 'application_email', 'status'].forEach((key) => { form.elements.namedItem(key).value = vacancy[key] ?? ''; });
    form.elements.namedItem('published_at').value = toLuandaDateTimeInput(vacancy.published_at);
    fillTranslations(form, vacancy.translations, ['title', 'department', 'location', 'employment_type', 'summary', 'body']);
    markExistingTranslationsCurrent(form, ['title', 'department', 'location', 'employment_type', 'summary', 'body']);
    form.elements.namedItem('closing_at').value = vacancy.closing_at ? String(vacancy.closing_at).slice(0, 10) : '';
    clearPreview('#vacancy-cover', '[data-vacancy-cover-preview]', '[data-vacancy-cover-caption]', 'vacancyCoverUrl', 'vacancyObjectUrl');
    if (vacancy.cover_url) {
      previewState.vacancyCoverUrl = vacancy.cover_url;
      document.querySelector('[data-vacancy-cover-preview] img').src = vacancy.cover_url;
      document.querySelector('[data-vacancy-cover-caption]').textContent = 'Imagem actual. Seleccione outra para a substituir.';
      document.querySelector('[data-vacancy-cover-preview]').hidden = false;
    }
    document.querySelector('[data-vacancy-editor-mode]').textContent = 'A editar vaga';
    document.querySelector('[data-cancel-edit="vacancy"]').hidden = false;
    document.querySelector('#vacancy-title').focus();
  };

  const editClient = (client) => {
    const form = document.querySelector('[data-client-form]');
    ['id', 'name', 'sector', 'website_url', 'sort_order'].forEach((key) => { form.elements.namedItem(key).value = client[key] ?? ''; });
    fillTranslations(form, client.translations, ['sector']);
    form.elements.namedItem('is_visible').value = String(client.is_visible);
    document.querySelector('[data-client-editor-mode]').textContent = 'A editar cliente';
    document.querySelector('[data-cancel-edit="client"]').hidden = false;
    clearPreview('#client-logo', '[data-client-logo-preview]', '[data-client-logo-caption]', 'clientLogoUrl', 'clientObjectUrl');
    if (client.logo_url) {
      previewState.clientLogoUrl = client.logo_url;
      document.querySelector('[data-client-logo-preview] img').src = client.logo_url;
      document.querySelector('[data-client-logo-caption]').textContent = 'Logótipo actual. Seleccione outro para o substituir.';
      document.querySelector('[data-client-logo-preview]').hidden = false;
    }
    document.querySelector('#client-name').focus();
  };

  const selectTab = (name) => {
    document.querySelectorAll('[data-tab]').forEach((tab) => tab.classList.toggle('is-active', tab.dataset.tab === name));
    document.querySelectorAll('[data-admin-panel]').forEach((panel) => {
      const active = panel.dataset.adminPanel === name;
      panel.hidden = !active;
      panel.classList.toggle('is-active', active);
    });
    loadAdminPanel(name);
  };

  const initialize = async () => {
    try {
      const session = await request('/api/session');
      csrfToken = session.csrf_token || '';
      if (!session.authenticated) { showView('login'); return; }
      document.querySelector('[data-admin-name]').textContent = session.admin?.name || 'Administrador';
      document.querySelector('[data-admin-environment]').textContent = session.environment === 'production' ? 'Ambiente de produção' : 'Ambiente de actualização';
      showView('dashboard');
      await loadAll();
    } catch (_) {
      showView('login');
      setFeedback(document.querySelector('[data-login-feedback]'), 'Não foi possível ligar à administração. Confirme a ligação à base de dados.', true);
    }
  };

  loginForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = loginForm.querySelector('button[type="submit"]');
    button.disabled = true;
    setFeedback(document.querySelector('[data-login-feedback]'), 'A validar credenciais…');
    try {
      const fields = new FormData(loginForm);
      const result = await request('/api/login', { method: 'POST', body: JSON.stringify({ email: fields.get('email'), password: fields.get('password') }) });
      csrfToken = result.csrf_token;
      document.querySelector('[data-admin-name]').textContent = result.admin.name;
      document.querySelector('[data-admin-environment]').textContent = result.environment === 'production' ? 'Ambiente de produção' : 'Ambiente de actualização';
      loginForm.reset();
      showView('dashboard');
      await loadAll();
    } catch (error) {
      setFeedback(document.querySelector('[data-login-feedback]'), error.message, true);
    } finally { button.disabled = false; }
  });

  document.querySelector('[data-admin-tabs]').addEventListener('click', (event) => {
    const tab = event.target.closest('[data-tab]');
    if (tab) selectTab(tab.dataset.tab);
  });

  document.querySelector('[data-analytics-days]').addEventListener('change', loadAnalytics);
  document.querySelector('[data-overview-days]').addEventListener('change', loadOverviewAnalytics);
  document.querySelector('[data-admin-inbox]').addEventListener('change', async (event) => {
    const select = event.target.closest('select[data-inbox-kind][data-inbox-id]');
    if (!select) return;
    select.disabled = true;
    try {
      await request(`/api/admin/inbox/${select.dataset.inboxKind}/${select.dataset.inboxId}`, {
        method: 'PUT', body: JSON.stringify({ status: select.value }),
      });
      await Promise.all([loadInbox(), loadAll()]);
    } catch (error) {
      setFeedback(document.querySelector('[data-post-feedback]'), error.message, true);
      select.disabled = false;
    }
  });
  document.querySelector('[data-admin-revisions]').addEventListener('click', async (event) => {
    const button = event.target.closest('button[data-action="revision-restore"]');
    if (!button || button.disabled) return;
    if (!window.confirm('Restaurar esta versão? O estado actual será guardado no histórico.')) return;
    button.disabled = true;
    try {
      await request(`/api/admin/revisions/${button.dataset.id}/restore`, { method: 'POST', body: JSON.stringify({}) });
      await Promise.all([loadAll(), loadHistory()]);
    } catch (error) {
      button.disabled = false;
      window.alert(error.message);
    }
  });

  document.querySelector('[data-admin-overview]')?.addEventListener('click', (event) => {
    const shortcut = event.target.closest('[data-admin-jump]');
    if (shortcut) selectTab(shortcut.dataset.adminJump);
  });

  document.querySelector('[data-post-form]').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const save = form.querySelector('[data-save-post]');
    save.disabled = true;
    form.inert = true;
    let translationsPending = false;
    try {
      try {
        await ensureTranslations(form, 'post', ['title', 'summary', 'body']);
      } catch (error) {
        if (form.elements.namedItem('status').value === 'published') throw error;
        translationsPending = true;
        translationStatus(form, 'Rascunho guardado sem traduções actualizadas. Configure o serviço para gerar inglês e francês.', true);
      }
      const values = new FormData(form);
      const id = values.get('id');
      const payload = Object.fromEntries(['title', 'category', 'summary', 'body', 'status'].map((key) => [key, values.get(key)]));
      payload.published_at = values.get('published_at') || null;
      payload.translations = collectTranslations(form, ['title', 'summary', 'body']);
      payload.demo_enabled = values.get('demo_enabled') === 'true';
      let post = await request(id ? `/api/admin/posts/${id}` : '/api/admin/posts', { method: id ? 'PUT' : 'POST', body: JSON.stringify(payload) });
      const image = form.elements.namedItem('cover').files?.[0];
      if (image) { const upload = new FormData(); upload.append('cover', image); post = await request(`/api/admin/posts/${post.id}/cover`, { method: 'POST', body: upload }); }
      await loadAll();
      resetPostForm();
      setFeedback(document.querySelector('[data-post-feedback]'), translationsPending ? 'Rascunho guardado. Configure a chave DeepL antes de publicar as versões em inglês e francês.' : post.status === 'published' ? 'Publicação guardada e visível no site.' : 'Rascunho guardado com sucesso.');
    } catch (error) { setFeedback(document.querySelector('[data-post-feedback]'), error.message, true); }
    finally { form.inert = false; save.disabled = false; }
  });

  document.querySelector('[data-vacancy-form]').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    form.inert = true;
    let translationsPending = false;
    try {
      try {
        await ensureTranslations(form, 'vacancy', ['title', 'department', 'location', 'employment_type', 'summary', 'body']);
      } catch (error) {
        if (form.elements.namedItem('status').value === 'published') throw error;
        translationsPending = true;
        translationStatus(form, 'Rascunho guardado sem traduções actualizadas. Configure o serviço para gerar inglês e francês.', true);
      }
      const values = new FormData(form);
      const id = values.get('id');
      const closingDate = values.get('closing_at');
      const payload = Object.fromEntries(['title', 'department', 'location', 'employment_type', 'summary', 'body', 'application_email', 'status'].map((key) => [key, values.get(key)]));
      payload.published_at = values.get('published_at') || null;
      payload.translations = collectTranslations(form, ['title', 'department', 'location', 'employment_type', 'summary', 'body']);
      payload.closing_at = closingDate ? `${closingDate}T23:59:59` : null;
      let vacancy = await request(id ? `/api/admin/vacancies/${id}` : '/api/admin/vacancies', { method: id ? 'PUT' : 'POST', body: JSON.stringify(payload) });
      const image = form.elements.namedItem('cover').files?.[0];
      if (image) { const upload = new FormData(); upload.append('cover', image); vacancy = await request(`/api/admin/vacancies/${vacancy.id}/cover`, { method: 'POST', body: upload }); }
      await loadAll(); resetVacancyForm();
      setFeedback(document.querySelector('[data-vacancy-feedback]'), translationsPending ? 'Rascunho guardado. Configure a chave DeepL antes de publicar as versões em inglês e francês.' : payload.status === 'published' ? 'Vaga publicada no site.' : 'Vaga guardada.');
    } catch (error) { setFeedback(document.querySelector('[data-vacancy-feedback]'), error.message, true); }
    finally { form.inert = false; button.disabled = false; }
  });

  document.querySelector('[data-client-form]').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const values = new FormData(form);
    const id = values.get('id');
    const payload = {
      name: values.get('name'), sector: values.get('sector'), website_url: values.get('website_url'),
      sort_order: Number(values.get('sort_order') || 0), is_visible: values.get('is_visible') === 'true',
    };
    payload.translations = collectTranslations(form, ['sector']);
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
      let client = await request(id ? `/api/admin/clients/${id}` : '/api/admin/clients', { method: id ? 'PUT' : 'POST', body: JSON.stringify(payload) });
      const image = form.elements.namedItem('logo').files?.[0];
      if (image) { const upload = new FormData(); upload.append('logo', image); client = await request(`/api/admin/clients/${client.id}/logo`, { method: 'POST', body: upload }); }
      await loadAll(); resetClientForm();
      setFeedback(document.querySelector('[data-client-feedback]'), 'Cliente guardado com sucesso.');
    } catch (error) { setFeedback(document.querySelector('[data-client-feedback]'), error.message, true); }
    finally { button.disabled = false; }
  });

  document.querySelector('[data-admin-metrics]').addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-id]');
    if (!form) return;
    event.preventDefault();
    const values = new FormData(form);
    const metric = records.metrics.find((item) => String(item.id) === form.dataset.id);
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
      await request(`/api/admin/metrics/${form.dataset.id}`, {
        method: 'PUT',
        body: JSON.stringify({ metric_key: metric.metric_key, value: values.get('value'), label: values.get('label'), translations: collectTranslations(form, ['label']), sort_order: Number(values.get('sort_order') || 0), is_visible: values.get('is_visible') === 'true' }),
      });
      await loadAll();
      setFeedback(document.querySelector('[data-metric-feedback]'), 'Métrica actualizada.');
    } catch (error) { setFeedback(document.querySelector('[data-metric-feedback]'), error.message, true); }
    finally { button.disabled = false; }
  });

  document.querySelectorAll('[data-admin-post-list], [data-admin-vacancy-list], [data-admin-client-list]').forEach((list) => list.addEventListener('click', async (event) => {
    const button = event.target.closest('button[data-action]');
    if (!button) return;
    const [, entity, verb] = button.dataset.action.match(/^(post|vacancy|client)-(edit|delete)$/) || [];
    if (!entity || !verb) return;
    const collection = entity === 'post' ? records.posts : entity === 'vacancy' ? records.vacancies : records.clients;
    const record = collection.find((item) => String(item.id) === button.dataset.id);
    if (!record) return;
    if (verb === 'edit') {
      if (entity === 'post') { selectTab('posts'); editPost(record); }
      if (entity === 'vacancy') { selectTab('vacancies'); editVacancy(record); }
      if (entity === 'client') { selectTab('clients'); editClient(record); }
      return;
    }
    if (!window.confirm(`Eliminar “${record.title || record.name}”? Esta acção não pode ser desfeita.`)) return;
    button.disabled = true;
    try {
      await request(`/api/admin/${entity === 'post' ? 'posts' : entity === 'vacancy' ? 'vacancies' : 'clients'}/${record.id}`, { method: 'DELETE' });
      await loadAll();
    } catch (error) {
      const feedback = document.querySelector(`[data-${entity}-feedback]`);
      setFeedback(feedback, error.message, true);
    }
  }));

  const previewFile = (input, preview, caption, currentKey, objectKey) => {
    input.addEventListener('change', () => {
      const file = input.files?.[0];
      if (!file) {
        const existing = previewState[currentKey];
        if (!existing) { preview.hidden = true; return; }
        preview.querySelector('img').src = existing;
        caption.textContent = 'Imagem actual. Seleccione outra para a substituir.';
        preview.hidden = false;
        return;
      }
      if (previewState[objectKey]) URL.revokeObjectURL(previewState[objectKey]);
      previewState[objectKey] = URL.createObjectURL(file);
      preview.querySelector('img').src = previewState[objectKey];
      caption.textContent = file.name;
      preview.hidden = false;
    });
  };
  previewFile(document.querySelector('#post-cover'), document.querySelector('[data-cover-preview]'), document.querySelector('[data-cover-caption]'), 'postCoverUrl', 'postObjectUrl');
  previewFile(document.querySelector('#vacancy-cover'), document.querySelector('[data-vacancy-cover-preview]'), document.querySelector('[data-vacancy-cover-caption]'), 'vacancyCoverUrl', 'vacancyObjectUrl');
  previewFile(document.querySelector('#client-logo'), document.querySelector('[data-client-logo-preview]'), document.querySelector('[data-client-logo-caption]'), 'clientLogoUrl', 'clientObjectUrl');

  document.querySelector('#post-category').addEventListener('change', (event) => {
    const option = document.querySelector('[data-demo-option]');
    option.hidden = event.currentTarget.value !== 'project';
    if (option.hidden) document.querySelector('[data-post-form]').elements.namedItem('demo_enabled').checked = false;
  });

  document.querySelector('[data-admin-dashboard]').addEventListener('click', (event) => {
    const clear = event.target.closest('[data-clear-form]');
    const cancel = event.target.closest('[data-cancel-edit]');
    const name = clear?.dataset.clearForm || cancel?.dataset.cancelEdit;
    if (name === 'post') resetPostForm();
    if (name === 'vacancy') resetVacancyForm();
    if (name === 'client') resetClientForm();
  });

  document.querySelector('[data-logout]').addEventListener('click', async () => {
    try {
      await request('/api/logout', { method: 'POST', body: JSON.stringify({}) });
      csrfToken = '';
      records = { posts: [], vacancies: [], metrics: [], clients: [] };
      showView('login');
      setFeedback(document.querySelector('[data-login-feedback]'), 'Sessão terminada.');
    } catch (error) { setFeedback(document.querySelector('[data-post-feedback]'), error.message, true); }
  });

  configureAutoTranslations(document.querySelector('[data-post-form]'), 'post', ['title', 'summary', 'body']);
  configureAutoTranslations(document.querySelector('[data-vacancy-form]'), 'vacancy', ['title', 'department', 'location', 'employment_type', 'summary', 'body']);
  initialize();
})();
