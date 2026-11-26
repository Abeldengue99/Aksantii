(() => {
  const stickyHeader = document.querySelector('.fixed-header-box:not(.hbox-filler)');
  const header = stickyHeader?.querySelector('header.main-header') || document.querySelector('header.main-header');
  const syncHeaderContrast = () => {
    if (!header) return;
    if (document.body.classList.contains('aksanti-article-page')) {
      document.body.classList.add('aksanti-header-light');
      document.querySelectorAll('header.main-header.aksanti-article-header-shell').forEach((articleHeader) => {
        const menu = articleHeader.querySelector('#mega-menu-menu-header');
        if (!menu) return;
        menu.querySelectorAll(':scope > li.mega-menu-item > a.mega-menu-link').forEach((link) => {
          const active = link.parentElement.classList.contains('mega-current-menu-item');
          const color = active ? '#f7941d' : '#304452';
          link.style.setProperty('color', color, 'important');
          link.style.setProperty('-webkit-text-fill-color', color, 'important');
          link.style.setProperty('opacity', '1', 'important');
          link.style.setProperty('visibility', 'visible', 'important');
        });
      });
      return;
    }
    const headerRect = header.getBoundingClientRect();
    const atPageTop = window.scrollY <= 18;
    const hero = document.querySelector('#rev_slider_1_1_wrapper, header.header-middle.type-slider, #sub-header');
    const heroRect = hero?.getBoundingClientRect();
    const headerOverHero = atPageTop && heroRect
      && heroRect.top < headerRect.bottom - 2
      && heroRect.bottom > headerRect.top;
    let lightHeader = window.scrollY > 18;

    const heroHasPhoto = Boolean(hero && (
      hero.matches('#rev_slider_1_1_wrapper, header.header-middle.type-slider')
      || getComputedStyle(hero).backgroundImage !== 'none'
      || [...hero.querySelectorAll('.meta-header')].some((layer) => getComputedStyle(layer).backgroundImage !== 'none')
    ));
    const headerBackgroundChannels = getComputedStyle(header).backgroundColor.match(/[\d.]+%?/g)?.map((value) => {
      const number = Number.parseFloat(value);
      return value.endsWith('%') ? number * 2.55 : number;
    }) ?? [];
    const headerHasOpaqueBackground = headerBackgroundChannels.length >= 3 && (headerBackgroundChannels[3] ?? 1) >= 0.85;

    if (atPageTop && headerOverHero && heroHasPhoto && !headerHasOpaqueBackground) {
      // A transparent header reveals the darkened photo hero underneath it.
      lightHeader = false;
    } else if (atPageTop) {
      let layer = header;
      let foundHeaderBackground = false;
      while (layer && layer !== document.body) {
        const channels = getComputedStyle(layer).backgroundColor.match(/[\d.]+%?/g)?.map((value) => {
          const number = Number.parseFloat(value);
          return value.endsWith('%') ? number * 2.55 : number;
        }) ?? [];
        const alpha = channels[3] ?? 1;
        if (alpha >= 0.5) {
          const [red, green, blue] = channels;
          lightHeader = (0.2126 * red + 0.7152 * green + 0.0722 * blue) / 255 >= 0.55;
          foundHeaderBackground = true;
          break;
        }
        layer = layer.parentElement;
      }
      if (!foundHeaderBackground) {
        lightHeader = headerOverHero ? false : !document.body.classList.contains('home');
      }
    }

    if (window.matchMedia('(max-width: 900px)').matches) lightHeader = true;
    document.body.classList.toggle('aksanti-header-light', lightHeader);
  };

  syncHeaderContrast();
  window.addEventListener('scroll', syncHeaderContrast, { passive: true });
  window.addEventListener('resize', syncHeaderContrast);
  window.addEventListener('pageshow', syncHeaderContrast);
  window.addEventListener('load', syncHeaderContrast, { once: true });
  if (header) {
    new MutationObserver(syncHeaderContrast).observe(header, { attributes: true, attributeFilter: ['class', 'style'] });
  }
  if (stickyHeader) {
    new MutationObserver(syncHeaderContrast).observe(stickyHeader, { attributes: true, attributeFilter: ['class', 'style'] });
  }

  const baseUrl = document.body.dataset.baseUrl || '/';
  const locale = document.body.dataset.locale || 'pt';
  const i18n = window.aksantiI18n || {};
  const t = (text) => i18n[text] || text;

  document.querySelectorAll('[data-language-switcher]').forEach((select) => {
    select.addEventListener('change', () => {
      const url = new URL(window.location.href);
      url.searchParams.set('lang', select.value);
      window.location.assign(url.href);
    });
  });

  const footer = document.querySelector('[data-footer-reveal]');
  if (footer) {
    footer.classList.add('aksanti-footer-reveal');
    const revealFooter = () => footer.classList.add('aksanti-footer-visible');
    const footerSentinel = footer.querySelector('[data-footer-reveal-sentinel]') || footer;
    if ('IntersectionObserver' in window) {
      const footerObserver = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
          revealFooter();
          footerObserver.disconnect();
        }
      }, { rootMargin: '0px 0px 120px 0px', threshold: 0 });
      footerObserver.observe(footerSentinel);
    } else {
      revealFooter();
    }
  }

  const api = (path, options = {}) => fetch(`${baseUrl}api/${path.replace(/^\//, '')}`, {
    ...options,
    headers: { Accept: 'application/json', ...(options.headers || {}), ...(options.body && !(options.body instanceof FormData) ? { 'Content-Type': 'application/json' } : {}) },
    credentials: 'same-origin',
  }).then(async (response) => {
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(payload?.error?.message || t('Não foi possível carregar os dados.'));
    return payload.data;
  });

  const accordionItems = [...document.querySelectorAll('.fl-accordion-item')];
  accordionItems.forEach((item, index) => {
    const button = item.querySelector('.fl-accordion-button');
    const content = item.querySelector('.fl-accordion-content');
    const icon = button?.querySelector('.fl-accordion-button-icon');
    if (!button || !content) return;

    if (!content.id) content.id = `aksanti-accordion-content-${index + 1}`;
    button.setAttribute('role', 'button');
    button.setAttribute('tabindex', '0');
    button.setAttribute('aria-controls', content.id);

    const setExpanded = (expanded) => {
      item.classList.toggle('fl-accordion-item-active', expanded);
      button.setAttribute('aria-expanded', String(expanded));
      content.style.display = expanded ? 'block' : 'none';
      if (icon) {
        icon.classList.toggle('vamtam-theme-minus', expanded);
        icon.classList.toggle('vamtam-theme-plus', !expanded);
      }
    };

    setExpanded(item.classList.contains('fl-accordion-item-active'));
    button.addEventListener('click', () => {
      setExpanded(button.getAttribute('aria-expanded') !== 'true');
    });
    button.addEventListener('keydown', (event) => {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      event.preventDefault();
      setExpanded(button.getAttribute('aria-expanded') !== 'true');
    });
  });

  const searchToggles = [...document.querySelectorAll('[data-search-toggle]')];
  const searchForm = document.querySelector('#aksanti-search-form');
  const searchInput = document.querySelector('#aksanti-search-input');
  if (searchToggles.length && searchForm && searchInput) {
    const searchClose = searchForm.querySelector('[data-search-close]');
    // Keep the fixed overlay outside the transformed/sticky header stacking context.
    document.body.append(searchForm);
    let lastSearchToggle = searchToggles[0];
    const closeSearch = () => {
      searchForm.hidden = true;
      document.body.classList.remove('aksanti-search-open');
      searchToggles.forEach((toggle) => toggle.setAttribute('aria-expanded', 'false'));
    };
    searchToggles.forEach((toggle) => toggle.addEventListener('click', () => {
      lastSearchToggle = toggle;
      searchForm.hidden = !searchForm.hidden;
      document.body.classList.toggle('aksanti-search-open', !searchForm.hidden);
      searchToggles.forEach((button) => button.setAttribute('aria-expanded', String(!searchForm.hidden)));
      if (!searchForm.hidden) searchInput.focus();
    }));
    searchClose?.addEventListener('click', () => {
      closeSearch();
      lastSearchToggle.focus();
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !searchForm.hidden) {
        closeSearch();
        lastSearchToggle.focus();
        return;
      }
      if (event.key === 'Tab' && !searchForm.hidden) {
        if (event.shiftKey && document.activeElement === searchInput) {
          event.preventDefault();
          searchClose?.focus();
        } else if (!event.shiftKey && document.activeElement === searchClose) {
          event.preventDefault();
          searchInput.focus();
        }
      }
    });
    document.addEventListener('click', (event) => {
      const clickedToggle = searchToggles.some((toggle) => toggle.contains(event.target));
      if (!searchForm.hidden && !searchForm.contains(event.target) && !clickedToggle) closeSearch();
    });
  }

  const formatDate = (value) => {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    const dateLocale = locale === 'en' ? 'en-GB' : locale === 'fr' ? 'fr-FR' : 'pt-AO';
    return new Intl.DateTimeFormat(dateLocale, {
      day: '2-digit', month: 'long', year: 'numeric', timeZone: 'Africa/Luanda',
    }).format(date);
  };

  const categoryLabel = (category) => t(category === 'project' ? 'Projecto' : 'Notícia');
  const makeLink = (href, text, className) => {
    const link = document.createElement('a');
    link.href = href;
    link.textContent = text;
    if (className) link.className = className;
    return link;
  };

  const makePostCard = (post) => {
    const card = document.createElement('article');
    card.className = 'aksanti-news-card';
    if (post.cover_url) {
      const imageLink = document.createElement('a');
      imageLink.className = 'aksanti-news-image';
      imageLink.href = `${baseUrl}actualizacoes/${encodeURIComponent(post.slug)}`;
      imageLink.setAttribute('aria-hidden', 'true');
      const image = document.createElement('img');
      image.src = post.cover_url;
      image.alt = '';
      image.loading = 'lazy';
      imageLink.append(image);
      card.append(imageLink);
    }
    const content = document.createElement('div');
    content.className = 'aksanti-news-content';
    const meta = document.createElement('p');
    meta.className = 'aksanti-news-meta';
    meta.textContent = `${categoryLabel(post.category)}${post.published_at ? ` · ${formatDate(post.published_at)}` : ''}`;
    content.append(meta, makeLink(`${baseUrl}actualizacoes/${encodeURIComponent(post.slug)}`, post.title, 'aksanti-news-title'));
    const summary = document.createElement('p');
    summary.className = 'aksanti-news-summary';
    summary.textContent = post.summary;
    content.append(summary, makeLink(`${baseUrl}actualizacoes/${encodeURIComponent(post.slug)}`, t('Ler mais ↗'), 'aksanti-text-link'));
    card.append(content);
    return card;
  };

  const renderPosts = (feed, posts) => {
    feed.replaceChildren();
    if (!posts.length) {
      const empty = document.createElement('p');
      empty.className = 'aksanti-empty-state';
      empty.textContent = t('Ainda não há publicações. Acompanhe esta página para conhecer as novidades da Aksanti.');
      feed.append(empty);
      return;
    }
    posts.forEach((post) => feed.append(makePostCard(post)));
  };

  const loadPostFeeds = async () => {
    const feeds = Array.from(document.querySelectorAll('[data-post-feed]'));
    if (!feeds.length) return;
    let category = '';
    const filters = document.querySelectorAll('[data-category-filter]');
    filters.forEach((button) => button.addEventListener('click', async () => {
      category = button.dataset.categoryFilter || '';
      filters.forEach((item) => item.classList.toggle('is-active', item === button));
      await refresh();
    }));
    const refresh = async () => {
      try {
        const feedResults = await Promise.all(feeds.map((feed) => {
          const limit = Number.parseInt(feed.dataset.limit || '12', 10) || 12;
          const query = new URLSearchParams({ limit: String(limit) });
          if (category) query.set('category', category);
          return api(`/posts?${query.toString()}`);
        }));
        feeds.forEach((feed, index) => renderPosts(feed, feedResults[index]));
      } catch (_) {
        feeds.forEach((feed) => {
          feed.replaceChildren();
          const message = document.createElement('p');
          message.className = 'aksanti-empty-state';
          message.textContent = t('Não foi possível carregar as publicações neste momento.');
          feed.append(message);
        });
      }
    };
    await refresh();
  };

  const loadSiteSearch = async () => {
    const results = document.querySelector('[data-site-search-results]');
    if (!results) return;
    const normalizeSearchText = (value) => String(value || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLocaleLowerCase(locale === 'fr' ? 'fr-FR' : locale === 'en' ? 'en-GB' : 'pt-AO');
    const query = normalizeSearchText(results.dataset.query).trim();
    if (!query) {
      results.replaceChildren();
      const prompt = document.createElement('p');
      prompt.className = 'aksanti-empty-state';
      prompt.textContent = t('Introduza um termo na pesquisa para ver páginas e publicações relacionadas.');
      results.append(prompt);
      return;
    }
    const localeKeywords = {
      pt: {
        about: 'missão visão valores objectivos metodologia empresa Huambo Angola',
        team: 'liderança fundadores qualificações experiência equipa especialistas',
        contact: 'contactos endereço telefone e-mail horário Huambo Angola',
        consulting: 'consultoria estratégica auditoria finanças contabilidade risco gestão',
        research: 'investigação científica pesquisa desenvolvimento testes validação',
        technology: 'tecnologia sistemas informática automação inteligência artificial dados software',
        education: 'educação ensino formação profissional cursos capacitação INEFOP aprendizagem',
        careers: 'carreiras vagas emprego candidatura recrutamento oportunidades',
        updates: 'notícias projectos lançamentos actualizações novidades',
      },
      en: {
        about: 'mission vision values objectives methodology company Huambo Angola',
        team: 'leadership founders qualifications experience team specialists',
        contact: 'contact address phone email opening hours Huambo Angola',
        consulting: 'consulting strategy audit finance accounting risk management',
        research: 'research science development testing validation',
        technology: 'technology systems IT automation artificial intelligence data software',
        education: 'professional training courses skills INEFOP learning',
        careers: 'careers jobs applications recruitment vacancies opportunities',
        updates: 'news projects launches updates announcements',
      },
      fr: {
        about: 'mission vision valeurs objectifs méthodologie entreprise Huambo Angola',
        team: 'direction fondateurs qualifications expérience équipe spécialistes',
        contact: 'contact adresse téléphone courriel horaires Huambo Angola',
        consulting: 'conseil stratégie audit finance comptabilité risque gestion',
        research: 'recherche scientifique développement essais validation',
        technology: 'technologie systèmes informatique automatisation intelligence artificielle données logiciels',
        education: 'formation professionnelle cours compétences INEFOP apprentissage',
        careers: 'carrières emplois candidatures recrutement postes opportunités',
        updates: 'actualités projets lancements mises à jour nouveautés',
      },
    }[locale] || {};
    const pages = [
      [t('Quem somos'), 'about/', t('Missão, visão, valores, metodologia, unidades e clientes da Aksanti Investimentos.'), localeKeywords.about],
      [t('Nossa equipa'), 'about/people/', t('Competências, experiência e liderança da equipa Aksanti.'), localeKeywords.team],
      [t('Entre em contacto'), 'contact/', t('Contactos, endereço e horário de atendimento no Huambo.'), localeKeywords.contact],
      [t('Aksanti Consulting'), 'services/strategy/', t('Consultoria estratégica e operacional, financeira e de tecnologias de informação.'), localeKeywords.consulting],
      [t('Train Test'), 'audit-and-evaluation/', t('Investigação científica e comercial aplicada, testes e validação de metodologias.'), localeKeywords.research],
      [t('Aksanti Tech'), 'services/corporate-finance-restructuring/', t('Gestão de sistemas, automação, inteligência artificial e soluções digitais.'), localeKeywords.technology],
      [t('Aksanti Education'), 'taxes-and-efficiency/', t('Formação profissional licenciada pelo INEFOP, presencial e online.'), localeKeywords.education],
      [t('Carreiras'), 'careers/', t('Vagas de emprego e oportunidades abertas na Aksanti.'), localeKeywords.careers],
      [t('Notícias e projectos'), 'actualizacoes/', t('Notícias, iniciativas e lançamentos de projectos.'), localeKeywords.updates],
    ];
    const matches = pages.filter((page) => normalizeSearchText(page.join(' ')).includes(query));
    let posts = [];
    let vacancies = [];
    try {
      posts = (await api('/posts?limit=50')).filter((post) => normalizeSearchText(`${post.title} ${post.summary} ${post.body}`).includes(query));
    } catch (_) { /* A pesquisa de páginas continua disponível sem a base de dados. */ }
    try {
      vacancies = (await api('/vacancies')).filter((vacancy) => normalizeSearchText(`${vacancy.title} ${vacancy.summary} ${vacancy.body} ${vacancy.department} ${vacancy.location}`).includes(query));
    } catch (_) { /* As páginas e publicações continuam pesquisáveis sem vagas disponíveis. */ }
    results.replaceChildren();
    matches.forEach(([title, path, summary]) => {
      const card = document.createElement('article');
      card.className = 'aksanti-search-result';
      const heading = document.createElement('h2');
      heading.append(makeLink(`${baseUrl}${path}`, title));
      const excerpt = document.createElement('p');
      excerpt.textContent = summary;
      card.append(heading, excerpt);
      results.append(card);
    });
    posts.forEach((post) => results.append(makePostCard(post)));
    vacancies.forEach((vacancy) => results.append(makeVacancyCard(vacancy)));
    if (!matches.length && !posts.length && !vacancies.length) {
      const empty = document.createElement('p');
      empty.className = 'aksanti-empty-state';
      empty.textContent = t('Não encontrámos resultados para este termo.');
      results.append(empty);
    }
  };

  const appendTextParagraphs = (container, text) => {
    container.replaceChildren();
    String(text || '').split(/\r?\n\s*\r?\n/).forEach((paragraphText) => {
      if (!paragraphText.trim()) return;
      const paragraph = document.createElement('p');
      paragraph.textContent = paragraphText.trim();
      container.append(paragraph);
    });
  };

  const loadPostDetail = async () => {
    const article = document.querySelector('[data-post-detail]');
    if (!article) return;
    try {
      const post = await api(`/posts/${encodeURIComponent(article.dataset.slug)}`);
      article.querySelector('[data-article-title]').textContent = post.title;
      article.querySelector('[data-article-summary]').textContent = post.summary;
      article.querySelector('[data-article-date]').textContent = formatDate(post.published_at);
      appendTextParagraphs(article.querySelector('[data-article-body]'), post.body);
      const cover = article.querySelector('[data-article-cover-wrap]');
      if (post.cover_url) {
        const image = cover.querySelector('img');
        image.src = post.cover_url;
        image.alt = post.title;
        cover.hidden = false;
      }
      const demoRequest = article.querySelector('[data-demo-request]');
      if (demoRequest && post.category === 'project' && post.demo_enabled) demoRequest.hidden = false;
    } catch (_) {
      article.querySelector('[data-article-title]').textContent = t('Publicação não encontrada');
      article.querySelector('[data-article-summary]').textContent = t('Esta publicação já não está disponível.');
    }
  };

  const makeVacancyCard = (vacancy) => {
    const card = document.createElement('article');
    card.className = 'aksanti-vacancy-card';
    const content = document.createElement('div');
    content.className = 'aksanti-news-content';
    if (vacancy.cover_url) {
      const imageLink = makeLink(`${baseUrl}careers/${encodeURIComponent(vacancy.slug)}`, '', 'aksanti-news-image');
      imageLink.setAttribute('aria-hidden', 'true');
      const image = document.createElement('img');
      image.src = vacancy.cover_url;
      image.alt = '';
      image.loading = 'lazy';
      imageLink.append(image);
      card.append(imageLink);
    }
    const meta = document.createElement('p');
    meta.className = 'aksanti-news-meta';
    meta.textContent = [vacancy.department, vacancy.location, vacancy.employment_type].filter(Boolean).join(' · ');
    const title = document.createElement('h3');
    title.append(makeLink(`${baseUrl}careers/${encodeURIComponent(vacancy.slug)}`, vacancy.title));
    const summary = document.createElement('p');
    summary.className = 'aksanti-news-summary';
    summary.textContent = vacancy.summary;
    content.append(meta, title, summary, makeLink(`${baseUrl}careers/${encodeURIComponent(vacancy.slug)}`, t('Ver vaga ↗'), 'aksanti-text-link'));
    if (vacancy.closing_at) {
      const deadline = document.createElement('p');
      deadline.className = 'aksanti-vacancy-deadline';
      deadline.textContent = `${t('Candidaturas até')} ${formatDate(vacancy.closing_at)}`;
      content.append(deadline);
    }
    card.append(content);
    return card;
  };

  const loadVacancies = async () => {
    const lists = Array.from(document.querySelectorAll('[data-vacancy-list], [data-vacancy-teaser]'));
    if (!lists.length) return;
    try {
      const vacancies = await api('/vacancies');
      lists.forEach((list) => {
        list.replaceChildren();
        const empty = document.querySelector('[data-empty-vacancies]');
        if (!vacancies.length && list.hasAttribute('data-vacancy-list') && empty) empty.hidden = false;
        if (list.hasAttribute('data-vacancy-list')) vacancies.forEach((vacancy) => list.append(makeVacancyCard(vacancy)));
        if (list.hasAttribute('data-vacancy-teaser')) {
          const homeSection = document.querySelector('[data-home-vacancies]');
          if (homeSection) homeSection.hidden = vacancies.length === 0;
          vacancies.slice(0, 2).forEach((vacancy) => list.append(makeVacancyCard(vacancy)));
        }
      });
    } catch (_) {
      document.querySelectorAll('[data-vacancy-list]').forEach((list) => {
        list.replaceChildren();
        const message = document.createElement('p');
        message.className = 'aksanti-empty-state';
        message.textContent = t('Não foi possível carregar as vagas neste momento.');
        list.append(message);
      });
    }
  };

  const loadVacancyDetail = async () => {
    const article = document.querySelector('[data-vacancy-detail]');
    if (!article) return;
    try {
      const vacancy = await api(`/vacancies/${encodeURIComponent(article.dataset.slug)}`);
      article.querySelector('[data-vacancy-title]').textContent = vacancy.title;
      article.querySelector('[data-vacancy-summary]').textContent = vacancy.summary;
      article.querySelector('[data-vacancy-meta]').textContent = [vacancy.department, vacancy.location, vacancy.employment_type, vacancy.closing_at ? `${t('Candidaturas até')} ${formatDate(vacancy.closing_at)}` : ''].filter(Boolean).join(' · ');
      appendTextParagraphs(article.querySelector('[data-vacancy-body]'), vacancy.body);
      const cover = article.querySelector('[data-vacancy-cover-wrap]');
      if (vacancy.cover_url) {
        const image = cover.querySelector('img');
        image.src = vacancy.cover_url;
        image.alt = vacancy.title;
        cover.hidden = false;
      }
      article.querySelector('[data-vacancy-application]').hidden = false;
    } catch (_) {
      article.querySelector('[data-vacancy-title]').textContent = t('Vaga não encontrada');
      article.querySelector('[data-vacancy-summary]').textContent = t('Esta vaga já não está disponível.');
      article.querySelector('[data-vacancy-application]').hidden = true;
    }
  };

  const loadClients = async () => {
    const list = document.querySelector('[data-client-list]');
    if (!list) return;
    try {
      const clients = await api('/clients');
      list.replaceChildren();
      if (!clients.length) {
        const empty = document.createElement('p');
        empty.className = 'aksanti-empty-state';
        empty.textContent = t('A lista de clientes será actualizada em breve.');
        list.append(empty);
        return;
      }
      clients.forEach((client) => {
        const card = document.createElement('div');
        card.className = 'aksanti-client-mark';
        let content;
        const isSolNascente = client.name?.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()
          === 'instituto superior politecnico sol nascente';
        const logoUrl = client.logo_url || (isSolNascente ? `${baseUrl}assets/images/logo-32.png` : '');
        if (logoUrl) {
          content = document.createElement('img');
          content.src = logoUrl;
          content.alt = client.name;
          content.loading = 'lazy';
        } else {
          content = document.createElement('span');
          content.textContent = client.name;
        }
        if (client.website_url) {
          const link = document.createElement('a');
          link.href = client.website_url;
          link.target = '_blank';
          link.rel = 'noopener noreferrer';
          link.setAttribute('aria-label', client.name);
          link.append(content);
          card.append(link);
        } else {
          card.append(content);
        }
        list.append(card);
      });
    } catch (_) {
      if (list.children.length) return;
      list.replaceChildren();
      const error = document.createElement('p');
      error.className = 'aksanti-empty-state';
      error.textContent = t('Não foi possível carregar a lista de clientes neste momento.');
      list.append(error);
    }
  };

  const updateMetrics = async () => {
    const nodes = document.querySelectorAll('[data-metric-key]');
    if (!nodes.length) return;
    try {
      const metrics = await api('/metrics');
      const byKey = new Map(metrics.map((metric) => [metric.metric_key, metric]));
      nodes.forEach((node) => {
        const metric = byKey.get(node.dataset.metricKey);
        const metricColumn = node.closest('.fl-col');
        const metricTile = node.closest('.aksanti-why-metric-item, .aksanti-why-metric');
        if (!metric) {
          if (metricColumn) metricColumn.hidden = true;
          if (metricTile) metricTile.hidden = true;
          return;
        }
        if (metricColumn) metricColumn.hidden = false;
        if (metricTile) metricTile.hidden = false;
        const numericValue = Number(metric.value);
        const numberModule = node.closest('.fl-number')?.VamtamAnimatedNumber;
        if (numberModule && Number.isFinite(numericValue)) {
          numberModule.number = numericValue;
          numberModule.max = Math.max(numberModule.max || 0, numericValue);
          delete numberModule._numberStart;
          numberModule._initNumber();
        } else {
          node.textContent = metric.value;
        }
        const label = metricTile?.querySelector('.aksanti-why-metric-label, span') || node.closest('.fl-number-text')?.querySelector('.fl-number-after-text');
        if (label) label.textContent = metric.label;
      });
    } catch (_) { /* Os valores iniciais do PDF permanecem visíveis. */ }
  };

  document.querySelectorAll('[data-footer-mailto]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const fields = [...new FormData(form).entries()];
      const subject = form.dataset.mailSubject || 'Contacto pelo site da Aksanti';
      const body = fields.map(([label, value]) => `${label}: ${value}`).join('\n');
      window.location.href = `mailto:geral@aksanti.xyz?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
    });
  });

  document.querySelectorAll('[data-demo-form]').forEach((form) => {
    const type = form.elements.namedItem('contact_type');
    const organization = form.querySelector('[data-demo-organization]');
    const organizationInput = form.elements.namedItem('organization');
    const feedback = form.querySelector('[data-demo-feedback]');
    const updateOrganization = () => {
      const isCompany = type.value === 'company';
      organization.hidden = !isCompany;
      organizationInput.required = isCompany;
      if (!isCompany) organizationInput.value = '';
    };
    type.addEventListener('change', updateOrganization);
    updateOrganization();
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submit = form.querySelector('[type="submit"]');
      const values = Object.fromEntries(new FormData(form).entries());
      submit.disabled = true;
      feedback.textContent = t('A enviar o pedido…');
      feedback.classList.remove('is-error');
      try {
        await api('/demo-requests', { method: 'POST', body: JSON.stringify(values) });
        form.reset();
        type.value = 'company';
        updateOrganization();
        feedback.textContent = t('Pedido enviado. A equipa Aksanti entrará em contacto.');
      } catch (error) {
        feedback.textContent = error.message;
        feedback.classList.add('is-error');
      } finally { submit.disabled = false; }
    });
  });

  document.querySelectorAll('[data-application-form]').forEach((form) => {
    const feedback = form.querySelector('[data-application-feedback]');
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submit = form.querySelector('[type="submit"]');
      const values = new FormData(form);
      submit.disabled = true;
      feedback.textContent = t('A enviar a candidatura…');
      feedback.classList.remove('is-error');
      try {
        await api('/vacancy-applications', { method: 'POST', body: values });
        form.reset();
        feedback.textContent = t('Candidatura enviada. Obrigado pelo seu interesse na Aksanti.');
      } catch (error) {
        feedback.textContent = error.message;
        feedback.classList.add('is-error');
      } finally { submit.disabled = false; }
    });
  });

  loadPostFeeds();
  loadSiteSearch();
  loadPostDetail();
  loadVacancies();
  loadVacancyDetail();
  loadClients();
  window.addEventListener('load', updateMetrics, { once: true });
})();
