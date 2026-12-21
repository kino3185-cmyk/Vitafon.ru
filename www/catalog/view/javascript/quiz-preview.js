const initQuizPreviews = () => {
  const nodes = document.querySelectorAll('[data-imm-quiz]');
  if (!nodes.length) return;

  const resolveLanguage = () => {
    const fromData = document.documentElement.getAttribute('data-language')
      || document.documentElement.getAttribute('data-oc-language')
      || (document.body && document.body.getAttribute('data-language'));
    if (fromData) return fromData;

    const path = location.pathname || '';
    if (path === '/en' || path.startsWith('/en/')) return 'en-gb';

    const htmlLang = (document.documentElement.lang || '').toLowerCase();
    if (htmlLang === 'en' || htmlLang.startsWith('en-')) return 'en-gb';
    if (htmlLang === 'ru' || htmlLang.startsWith('ru-')) return 'ru-ru';

    return 'ru-ru';
  };

  const language = resolveLanguage();
  const defaultLabel = language === 'en-gb' ? 'Take the test' : 'Пройти тест';

  const render = (node, data) => {
    const link = node.tagName === 'A' ? node : document.createElement('a');
    const modifiers = Array.from(node.classList).filter((className) => className.indexOf('imm-quiz-preview--') === 0);
    const isSidebar = modifiers.includes('imm-quiz-preview--sidebar');
    const ariaLabel = node.getAttribute('aria-label');

    link.className = ['imm-quiz-preview', ...modifiers].join(' ');
    link.href = data.href;
    link.replaceChildren();

    const add = (className, value, tag = 'span') => {
      const el = document.createElement(tag);
      el.className = className;
      el.textContent = value || '';
      link.append(el);
    };

    if (data.eyebrow && !isSidebar && !modifiers.includes('imm-quiz-preview--mobile')) {
      add('imm-quiz-preview__eyebrow', data.eyebrow);
    }
    add('imm-quiz-preview__title', data.title, 'strong');
    if (!isSidebar) add('imm-quiz-preview__text', data.text);
    add('imm-quiz-preview__action', data.label || defaultLabel);

    if (ariaLabel) {
      link.setAttribute('aria-label', ariaLabel);
    } else if (data.title) {
      link.setAttribute('aria-label', data.title);
    }

    if (link !== node) node.replaceWith(link);
    link.dataset.immQuiz = node.dataset.immQuiz;
  };

  nodes.forEach(async (node) => {
    const slug = node.dataset.immQuiz;
    // карточка уже собрана в разметке страницы: запрашивать нечего
    if (!slug || node.querySelector('.imm-quiz-preview__title')) return;
    node.dataset.quizLoading = 'true';
    try {
      const url = new URL('/index.php', location.origin);
      url.searchParams.set('route', 'cms/quiz.preview');
      url.searchParams.set('language', language);
      url.searchParams.set(/^\d+$/.test(slug) ? 'quiz_id' : 'slug', slug);
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      const data = await response.json();
      if (data.ok) render(node, data);
    } catch (error) {
      console.warn('Quiz preview is unavailable', error);
    } finally {
      node.removeAttribute('data-quiz-loading');
    }
  });
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initQuizPreviews, { once: true });
} else {
  initQuizPreviews();
}
