(function () {
  'use strict';

  function initFeed(feed) {
    var dataEl = feed.querySelector('.ighf-data');
    var dialog = feed.querySelector('.ighf-dialog');
    if (!dataEl || !dialog) {
      return;
    }

    var items;
    try {
      items = JSON.parse(dataEl.textContent || '[]');
    } catch (e) {
      return;
    }
    if (!Array.isArray(items) || items.length === 0) {
      return;
    }

    var imgEl = dialog.querySelector('.ighf-dialog-img');
    var dateEl = dialog.querySelector('[data-ighf-date]');
    var counterEl = dialog.querySelector('[data-ighf-counter]');
    var captionEl = dialog.querySelector('[data-ighf-caption]');
    var linkEl = dialog.querySelector('[data-ighf-link]');
    var closeBtn = dialog.querySelector('[data-ighf-close]');
    var prevBtn = dialog.querySelector('[data-ighf-prev]');
    var nextBtn = dialog.querySelector('[data-ighf-next]');

    var listItems = feed.querySelectorAll('.ighf-item');
    var currentIndex = 0;
    var lastTrigger = null;

    function getVisibleIndices() {
      var visible = [];
      for (var i = 0; i < items.length; i++) {
        var li = listItems[i];
        if (!li || window.getComputedStyle(li).display !== 'none') {
          visible.push(i);
        }
      }
      if (visible.length === 0) {
        for (var j = 0; j < items.length; j++) {
          visible.push(j);
        }
      }
      return visible;
    }

    function renderItem(index) {
      var visible = getVisibleIndices();
      var pos = visible.indexOf(index);
      if (pos === -1) {
        pos = 0;
        index = visible[0];
      }
      currentIndex = index;
      var item = items[currentIndex];

      if (imgEl) {
        imgEl.src = item.src || '';
        imgEl.alt = item.alt || 'Instagram-inlägg';
      }
      if (dateEl) {
        dateEl.textContent = item.date || '';
      }
      if (counterEl) {
        counterEl.textContent = (pos + 1) + ' / ' + visible.length;
      }
      if (captionEl) {
        captionEl.textContent = item.caption || '';
      }
      if (linkEl) {
        if (item.permalink) {
          linkEl.href = item.permalink;
          linkEl.hidden = false;
        } else {
          linkEl.removeAttribute('href');
          linkEl.hidden = true;
        }
      }
      if (prevBtn && nextBtn) {
        var multi = visible.length > 1;
        prevBtn.hidden = !multi;
        nextBtn.hidden = !multi;
      }
    }

    function step(delta) {
      var visible = getVisibleIndices();
      var pos = visible.indexOf(currentIndex);
      if (pos === -1) {
        pos = 0;
      }
      var nextPos = (pos + delta + visible.length) % visible.length;
      renderItem(visible[nextPos]);
    }

    function openAt(index, trigger) {
      lastTrigger = trigger || null;
      renderItem(index);
      if (typeof dialog.showModal === 'function') {
        if (!dialog.open) {
          dialog.showModal();
        }
      } else {
        dialog.setAttribute('open', 'open');
      }
      if (closeBtn) {
        closeBtn.focus();
      }
    }

    function closeDialog() {
      if (typeof dialog.close === 'function' && dialog.open) {
        dialog.close();
      } else {
        dialog.removeAttribute('open');
        restoreFocus();
      }
    }

    function restoreFocus() {
      if (lastTrigger && typeof lastTrigger.focus === 'function') {
        lastTrigger.focus();
      }
    }

    var triggers = feed.querySelectorAll('[data-ighf-open]');
    for (var i = 0; i < triggers.length; i++) {
      (function (btn) {
        btn.addEventListener('click', function () {
          var idx = parseInt(btn.getAttribute('data-ighf-open'), 10);
          if (!isNaN(idx)) {
            openAt(idx, btn);
          }
        });
      })(triggers[i]);
    }

    if (closeBtn) {
      closeBtn.addEventListener('click', closeDialog);
    }
    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        step(-1);
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        step(1);
      });
    }

    // Close when clicking the backdrop outside .ighf-dialog-inner.
    dialog.addEventListener('click', function (e) {
      if (e.target === dialog) {
        closeDialog();
      }
    });

    dialog.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') {
        e.preventDefault();
        step(-1);
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        step(1);
      }
    });

    dialog.addEventListener('close', restoreFocus);
  }

  function initAll() {
    var feeds = document.querySelectorAll('[data-ighf-feed]');
    for (var i = 0; i < feeds.length; i++) {
      initFeed(feeds[i]);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }
})();
