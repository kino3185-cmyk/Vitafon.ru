(function () {
  'use strict';
  function init() {
    var layout = document.querySelector('#cms-blog .imm-article-reading-layout');
    if (!layout) return;
    var hero = layout.querySelector('.imm-article-hero');
    var title = hero && hero.querySelector('.imm-article-title-frame h1');
    var meta = hero && hero.querySelector('.imm-article-meta');
    var panel = hero && hero.querySelector('.imm-article-expert-panel');
    var folio = hero && hero.querySelector('.imm-article-folio');
    var audio = layout.querySelector('[data-article-audio]');
    var desktop = window.matchMedia('(min-width: 1024px)');
    var author = folio && folio.querySelector('.imm-article-person--author .imm-article-byline__name');
    var originalAuthor = author ? Array.from(author.childNodes) : [];
    var authorText = author ? author.textContent.trim() : '';
    // Reorder only a clearly identifiable name already present in the source, never invent credentials.
    var authorMatch = authorText.match(/([А-ЯЁ][а-яё-]+\s+[А-ЯЁ]\.\s*[А-ЯЁ]\.)\s*$/u);
    function syncAuthor() {
      // двое и больше авторов: порядок и звания оставляем как в статье
      if (!author || !authorMatch || (authorText.match(/[А-ЯЁ]\.\s*[А-ЯЁ]\./gu) || []).length > 1) return;
      if (desktop.matches && !author.classList.contains('has-profile')) {
        var name = document.createElement('span');
        name.className = 'imm-author-displayname';
        // имя-ссылка на страницу автора (п. 35) остаётся ссылкой
        var links = originalAuthor.filter(function (node) { return node.nodeName === 'A'; });
        var link = links.length && links[links.length - 1].textContent.trim() === authorMatch[1] ? links[links.length - 1] : null;
        if (link) name.appendChild(link.cloneNode(true)); else name.textContent = authorMatch[1];
        var bio = document.createElement('span');
        bio.className = 'imm-author-bio';
        if (link) {
          originalAuthor.slice(0, originalAuthor.indexOf(link)).forEach(function (node) { bio.appendChild(node.cloneNode(true)); });
          var tail = bio.lastChild;
          if (tail && tail.nodeType === 3) tail.textContent = tail.textContent.replace(/[,;\s]+$/, '');
        } else {
          bio.textContent = authorText.slice(0, authorMatch.index).replace(/[,;\s]+$/, '');
        }
        author.replaceChildren(name, bio);
        author.classList.add('has-profile');
      } else if (!desktop.matches && author.classList.contains('has-profile')) {
        author.replaceChildren.apply(author, originalAuthor);
        author.classList.remove('has-profile');
      }
    }
    var movable = [folio, meta].filter(Boolean).map(function (node) {
      var home = document.createComment('Article panel: original tablet/mobile position');
      node.parentNode.insertBefore(home, node);
      return {node: node, home: home};
    });
    if (audio) audio.classList.add('imm-article-audio--card');
    if (meta) meta.style.setProperty('--imm-meta-count', String(meta.querySelectorAll('.imm-article-meta__dates time').length + 2));
    function relocate(node, parent, before) {
      // Atomic moves preserve an active player, its focus and playback state.
      if (parent.moveBefore) {
        parent.moveBefore(node, before);
        return;
      }
      var media = node.querySelector('audio');
      var resume = media && !media.paused;
      var position = media ? media.currentTime : 0;
      parent.insertBefore(node, before);
      if (media && position && media.currentTime !== position) media.currentTime = position;
      if (resume) media.play().catch(function () {});
    }
    function fitTitle() {
      if (!title) return;
      // Always start from the responsive design size, including after enlarging the window.
      title.style.removeProperty('--imm-hero-title-size');
      if (!desktop.matches) return;
      var base = parseFloat(window.getComputedStyle(title).fontSize);
      var limit = window.innerHeight - 24;
      function fits() {
        // Document coordinates also work while the reader is scrolled down the article.
        return hero.getBoundingClientRect().bottom + window.scrollY <= limit + 0.5;
      }
      if (!Number.isFinite(base) || fits()) return;
      var low = Math.min(base, Math.max(32, base * 0.75));
      var high = base;
      function setSize(size) { title.style.setProperty('--imm-hero-title-size', size + 'px'); }
      setSize(low);
      // On extremely short screens retain a readable heading and allow normal scrolling.
      if (!fits()) return;
      // Find the largest size that fits, without truncating any part of the heading.
      for (var i = 0; i < 8 && high - low > 0.25; i++) {
        var middle = (low + high) / 2;
        setSize(middle);
        if (fits()) low = middle;
        else high = middle;
      }
      setSize(Math.floor(low * 4) / 4);
    }
    function sync() {
      if (!hero || !meta || !panel) return;
      movable.forEach(function (item) {
        if (desktop.matches && item.node.parentNode !== panel) relocate(item.node, panel, null);
        if (!desktop.matches && item.home.parentNode && item.node.parentNode !== item.home.parentNode) relocate(item.node, item.home.parentNode, item.home.nextSibling);
      });
      syncAuthor();
      if (desktop.matches) {
        var top = Math.max(0, hero.getBoundingClientRect().top + window.scrollY);
        layout.style.setProperty('--imm-desktop-hero-top', Math.round(top) + 'px');
      } else {
        layout.style.removeProperty('--imm-desktop-hero-top');
      }
      fitTitle();
    }
    sync();
    desktop.addEventListener('change', sync);
    window.addEventListener('resize', sync, {passive: true});
    window.addEventListener('load', sync);
    if ('ResizeObserver' in window && hero) {
      var observer = new ResizeObserver(sync);
      observer.observe(hero);
      var header = document.querySelector('.mmr-header');
      if (header) observer.observe(header);
    }
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(sync);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
