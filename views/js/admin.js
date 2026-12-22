/* Pushimo screen: tabs, instant saving and the test button. No library needed. */
(function () {
  'use strict';

  function start() {
    var root = document.getElementById('pushimo');
    if (!root) {
      return;
    }
    var notice = root.querySelector('[data-pu-notice]');
    var toast;

    function all(selector) {
      return Array.prototype.slice.call(root.querySelectorAll(selector));
    }

    function call(action, data) {
      var body = data instanceof FormData ? data : new FormData();
      if (!(data instanceof FormData)) {
        Object.keys(data || {}).forEach(function (name) { body.append(name, data[name]); });
      }
      body.append('ajax', '1');
      body.append('action', action);
      return fetch(root.dataset.url, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } })
        .then(function (response) { return response.json(); })
        .catch(function () { return { ok: false, message: root.dataset.error }; })
        .then(function (answer) {
          ['status', 'badge', 'recent', 'history'].forEach(function (part) {
            var box = root.querySelector('[data-pu-part="' + part + '"]');
            if (box && typeof answer[part] === 'string') {
              box.innerHTML = answer[part]; // Escaped by the module's own templates.
            }
          });
          return answer;
        });
    }

    function show(text, tone) {
      notice.querySelector('[data-pu-notice-text]').textContent = text;
      notice.dataset.tone = tone;
      notice.hidden = false;
      notice.scrollIntoView({ block: 'nearest' });
    }

    function flash(text) {
      if (!toast) {
        toast = document.createElement('div');
        toast.className = 'pu-toast';
        toast.setAttribute('role', 'status');
        root.appendChild(toast);
      }
      toast.textContent = text;
      toast.classList.add('is-on');
      clearTimeout(toast.timer);
      toast.timer = setTimeout(function () { toast.classList.remove('is-on'); }, 1600);
    }

    function openTab(name, focus) {
      var tabs = all('[data-pu-tab]');
      if (!tabs.some(function (tab) { return tab.dataset.puTab === name; })) {
        return;
      }
      tabs.forEach(function (tab) {
        var on = tab.dataset.puTab === name;
        tab.setAttribute('aria-selected', on ? 'true' : 'false');
        tab.tabIndex = on ? 0 : -1;
        document.getElementById(tab.getAttribute('aria-controls')).hidden = !on;
        if (on && focus) {
          tab.focus();
        }
      });
      history.replaceState(null, '', '#' + name);
    }

    /* Extra options are shown only while their switch is on. */
    function syncMore() {
      all('[data-pu-for]').forEach(function (box) {
        var name = box.dataset.puFor;
        var input = root.querySelector('[data-pu-event="' + name + '"], input[name="' + name + '"]');
        box.hidden = !(input && input.checked);
      });
      var count = root.querySelector('[data-pu-count]');
      if (count) {
        count.textContent = all('[data-pu-event]:checked').length;
      }
    }

    function saveOptions() {
      var data = new FormData();
      all('[data-pu-form="options"]').forEach(function (form) {
        new FormData(form).forEach(function (value, name) { data.append(name, value); });
      });
      call('options', data).then(function (answer) {
        answer.ok ? flash(answer.message) : show(answer.message, 'danger');
      });
    }

    function run(button) {
      var action = button.dataset.puAction;
      if (button.dataset.confirm && !window.confirm(button.dataset.confirm)) {
        return;
      }
      button.classList.add('is-busy');
      button.disabled = true;
      call(action, button.dataset.id ? { id: button.dataset.id } : {}).then(function (answer) {
        if (answer.redirect) {
          window.location.href = answer.redirect;
          return;
        }
        if (answer.reload) {
          window.location.reload();
          return;
        }
        button.classList.remove('is-busy');
        button.disabled = false;
        if (answer.message) {
          show(answer.message, answer.ok ? 'success' : (action === 'test' && answer.status ? 'warning' : 'danger'));
        }
      });
    }

    root.addEventListener('click', function (event) {
      var target = event.target.closest('button');
      if (!target) {
        return;
      }
      if (target.dataset.puAction) {
        run(target);
      } else if (target.dataset.puTab) {
        openTab(target.dataset.puTab);
      } else if (target.dataset.puGo) {
        openTab(target.dataset.puGo, true);
      } else if (target.dataset.puHistory) {
        call('history', { status: target.dataset.puHistory, page: target.dataset.page || 1 });
      } else if (target.hasAttribute('data-pu-close')) {
        notice.hidden = true;
      }
    });

    root.addEventListener('keydown', function (event) {
      if (!event.target.dataset.puTab || ['ArrowLeft', 'ArrowRight'].indexOf(event.key) < 0) {
        return;
      }
      var tabs = all('[data-pu-tab]');
      var next = tabs.indexOf(event.target) + (event.key === 'ArrowRight' ? 1 : -1);
      openTab(tabs[(next + tabs.length) % tabs.length].dataset.puTab, true);
    });

    root.addEventListener('change', function (event) {
      var input = event.target;
      if (input.dataset.puEvent) {
        call('event', { event: input.dataset.puEvent, on: input.checked ? 1 : 0 }).then(function (answer) {
          if (answer.ok) {
            flash(answer.message);
          } else {
            input.checked = !input.checked;
            show(answer.message, 'danger');
          }
          syncMore();
        });
      } else if (input.closest('[data-pu-form="options"]')) {
        saveOptions();
      }
      syncMore();
    });

    root.addEventListener('submit', function (event) {
      event.preventDefault();
      var form = event.target;
      if (form.dataset.puForm !== 'connect') {
        return;
      }
      var button = form.querySelector('button[type="submit"]');
      button.classList.add('is-busy');
      call('connect', new FormData(form)).then(function (answer) {
        if (answer.reload) {
          window.location.reload();
          return;
        }
        button.classList.remove('is-busy');
        show(answer.message, 'danger');
      });
    });

    syncMore();
    openTab(window.location.hash.slice(1));
    // The answer to one-click connect is shown once: a reload must not repeat it.
    if (window.location.search.indexOf('pushimo_result=') > 0) {
      history.replaceState(null, '', window.location.href.replace(/&pushimo_result=[^&#]*/, ''));
    }
    if (root.dataset.stale === '1') {
      call('refresh', {}).then(function (answer) {
        if (!answer.ok && answer.message) {
          show(answer.message, 'warning');
        }
      });
    }
  }

  // PrestaShop prints module scripts in the page head, before the page itself.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
}());
