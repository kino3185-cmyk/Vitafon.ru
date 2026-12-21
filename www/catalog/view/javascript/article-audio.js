(function () {
  'use strict';

  function initArticleAudio() {
    var root = document.querySelector('[data-article-audio]');
    var manifestNode = document.getElementById('imm-article-audio-manifest');
    if (!root || !manifestNode) return;

    var audio = root.querySelector('audio');
    var play = root.querySelector('[data-audio-play]');
    var progress = root.querySelector('[data-audio-progress]');
    var current = root.querySelector('[data-audio-current]');
    var duration = root.querySelector('[data-audio-duration]');
    var speed = root.querySelector('[data-audio-speed]');
    var pick = root.querySelector('[data-audio-pick]');
    var pickHint = root.querySelector('[data-audio-pick-hint]');
    var follow = root.querySelector('[data-audio-follow]');
    var close = root.querySelector('[data-audio-close]');
    var articleBody = document.querySelector('.imm-article-body');
    var segments;
    var labels = {
      play: root.dataset.audioLabelPlay || 'Listen to article',
      resume: root.dataset.audioLabelResume || 'Resume listening',
      pause: root.dataset.audioLabelPause || 'Pause',
      pick: root.dataset.audioLabelPick || 'Listen from a paragraph',
      pickCancel: root.dataset.audioLabelPickCancel || 'Cancel selection',
      follow: root.dataset.audioLabelFollow || 'Follow narration',
      followOn: root.dataset.audioLabelFollowOn || 'Following enabled'
    };

    try {
      segments = JSON.parse(manifestNode.textContent).segments || [];
    } catch (error) {
      return;
    }

    var segmentById = new Map(segments.map(function (segment) {
      return [segment.id, segment];
    }));
    var storageKey = 'imm_article_audio_' + root.dataset.articleId + '_' + root.dataset.languageId + '_' + root.dataset.sourceHash;
    var active = null;
    var lastSave = 0;
    var pickMode = false;
    var followMode = storageGet(storageKey + '_follow') === '1';
    var lastFollowed = null;

    function storageGet(key) {
      try { return window.localStorage.getItem(key); } catch (error) { return null; }
    }

    function storageSet(key, value) {
      try { window.localStorage.setItem(key, value); } catch (error) {}
    }

    function storageRemove(key) {
      try { window.localStorage.removeItem(key); } catch (error) {}
    }

    function format(value) {
      value = Math.max(0, Math.floor(value || 0));
      return Math.floor(value / 60) + ':' + String(value % 60).padStart(2, '0');
    }

    function setActive(id) {
      if (active === id) return;
      if (active) {
        document.querySelectorAll('[data-audio-segment="' + CSS.escape(active) + '"]').forEach(function (node) {
          node.classList.remove('is-audio-active');
        });
      }
      active = id;
      if (active) {
        document.querySelectorAll('[data-audio-segment="' + CSS.escape(active) + '"]').forEach(function (node) {
          node.classList.add('is-audio-active');
        });
        if (followMode && !pickMode && active !== lastFollowed) {
          var activeNode = document.querySelector('[data-audio-segment="' + CSS.escape(active) + '"]');
          if (activeNode) {
            lastFollowed = active;
            activeNode.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        }
      }
    }

    function setFollowMode(enabled) {
      followMode = Boolean(enabled);
      if (follow) {
        follow.setAttribute('aria-pressed', followMode ? 'true' : 'false');
        follow.textContent = followMode ? labels.followOn : labels.follow;
      }
      storageSet(storageKey + '_follow', followMode ? '1' : '0');
      if (!followMode) lastFollowed = null;
    }

    function dockOnMobile() {
      if (!window.matchMedia('(max-width: 767px)').matches) return;
      root.classList.remove('is-audio-dismissed');
      root.classList.add('is-mobile-docked');
    }

    function setPickMode(enabled) {
      pickMode = Boolean(enabled);
      root.classList.toggle('is-pick-mode', pickMode);
      if (articleBody) articleBody.classList.toggle('is-audio-pick-mode', pickMode);
      if (pick) {
        pick.setAttribute('aria-pressed', pickMode ? 'true' : 'false');
        pick.textContent = pickMode ? labels.pickCancel : labels.pick;
      }
      if (pickHint) pickHint.hidden = !pickMode;
    }

    function update() {
      var time = audio.currentTime || 0;
      current.textContent = format(time);
      var percent = audio.duration ? (time / audio.duration) * 100 : 0;
      progress.value = String(percent * 10);
      progress.style.setProperty('--audio-progress', percent.toFixed(3) + '%');
      var milliseconds = time * 1000;
      var segment = segments.find(function (item) {
        return milliseconds >= item.start_ms && milliseconds < item.end_ms;
      });
      setActive(segment ? segment.id : null);
      if (Date.now() - lastSave > 2000) {
        storageSet(storageKey, String(time));
        lastSave = Date.now();
      }
    }

    function playFromSegment(node) {
      var item = node ? segmentById.get(node.dataset.audioSegment) : null;
      if (!item) return;
      audio.currentTime = item.start_ms / 1000;
      setPickMode(false);
      update();
      audio.play().catch(function () {});
    }

    audio.addEventListener('loadedmetadata', function () {
      duration.textContent = format(audio.duration);
      var saved = parseFloat(storageGet(storageKey) || '0');
      if (saved > 5 && saved < audio.duration - 5) {
        audio.currentTime = saved;
        root.classList.add('has-resume');
        play.setAttribute('aria-label', labels.resume);
        update();
      }
    });
    audio.addEventListener('timeupdate', update);
    audio.addEventListener('play', function () {
      play.setAttribute('aria-label', labels.pause);
      root.classList.add('is-playing');
      dockOnMobile();
    });
    audio.addEventListener('pause', function () {
      play.setAttribute('aria-label', labels.resume);
      root.classList.remove('is-playing');
      storageSet(storageKey, String(audio.currentTime || 0));
    });
    audio.addEventListener('ended', function () {
      storageRemove(storageKey);
      setActive(null);
    });

    play.addEventListener('click', function () {
      dockOnMobile();
      audio.paused ? audio.play() : audio.pause();
    });
    progress.addEventListener('input', function () {
      if (audio.duration) audio.currentTime = (parseFloat(progress.value) / 1000) * audio.duration;
    });
    speed.addEventListener('change', function () {
      audio.playbackRate = parseFloat(speed.value) || 1;
    });

    if (pick) {
      pick.addEventListener('click', function () {
        setPickMode(!pickMode);
      });
    }

    if (follow) {
      setFollowMode(followMode);
      follow.addEventListener('click', function () {
        setFollowMode(!followMode);
      });
    }

    if (close) {
      close.addEventListener('click', function () {
        audio.pause();
        root.classList.remove('is-mobile-docked');
        root.classList.add('is-audio-dismissed');
      });
    }

    document.addEventListener('click', function (event) {
      if (!pickMode) return;
      var node = event.target.closest('.imm-article-body [data-audio-segment]');
      if (!node || event.target.closest('a, button, input, select, textarea, label, summary')) return;
      event.preventDefault();
      playFromSegment(node);
    });

    document.addEventListener('keydown', function (event) {
      if (pickMode && event.key === 'Escape') setPickMode(false);
    });

    window.addEventListener('pagehide', function () {
      storageSet(storageKey, String(audio.currentTime || 0));
    });
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'hidden') storageSet(storageKey, String(audio.currentTime || 0));
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initArticleAudio, { once: true });
  } else {
    initArticleAudio();
  }
})();
