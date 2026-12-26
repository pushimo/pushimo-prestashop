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
          ['status', 'setup', 'connection', 'badge', 'health', 'recent', 'history'].forEach(function (part) {
            var box = root.querySelector('[data-pu-part="' + part + '"]');
            if (box && typeof answer[part] === 'string' && !box.querySelector('dialog[open]')) {
              var open = box.querySelector('.is-expanded [data-pu-more]');
              box.innerHTML = answer[part]; // Escaped by the module's own templates.
              if (open) {
                expand(box.querySelector('[data-pu-more]'));
              }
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

    /* "Show more" and "Show less" on the Website Health Check card. */
    function expand(button) {
      var on = button.closest('[data-pu-health]').classList.toggle('is-expanded');
      var label = button.querySelector('span');
      var other = button.dataset.puMore;
      button.dataset.puMore = label.textContent;
      label.textContent = other;
      button.setAttribute('aria-expanded', on ? 'true' : 'false');
    }

    /* The upgrade pop-up. Returns false when this click has nothing to do with it. */
    function upgrade(event) {
      var target = event.target;
      var dialog = root.querySelector('[data-pu-dialog]');
      if (!dialog) {
        return false;
      }
      if (dialog.contains(target)) {
        var box = dialog.getBoundingClientRect();
        var outside = target === dialog && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom);
        if (outside || target.closest('[data-pu-dialog-close]')) {
          dialog.close();
        }
        return true;
      }
      if (target.closest('[data-pu-upgrade]') && !target.closest('[data-pu-more], a')) {
        dialog.showModal();
        return true;
      }
      return false;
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

    /* The example phone: notifications slide in one by one and go round. One is always there. */
    function live(list) {
      var times = list.dataset.puLive.split('|');
      var items = Array.prototype.slice.call(list.children);
      var next = 1;
      items.slice(1).forEach(function (item) { item.remove(); });
      window.setInterval(function () {
        if (document.hidden || !list.offsetParent) {
          return; // Only while somebody can see it.
        }
        var item = items[next].cloneNode(true);
        next = (next + 1) % items.length;
        item.classList.remove('is-in', 'is-out');
        list.insertBefore(item, list.firstChild);
        item.getBoundingClientRect(); // The closed state is drawn first, so it slides open.
        item.classList.add('is-in');
        Array.prototype.slice.call(list.querySelectorAll('.pu-live:not(.is-out)')).forEach(function (row, i) {
          if (i > 2) {
            row.classList.add('is-out');
            row.classList.remove('is-in');
            setTimeout(function () { row.remove(); }, 700);
          } else {
            row.querySelector('time').textContent = times[i];
          }
        });
      }, 2800);
    }

    /* "Send a push": the phone shows the text while it is written. */
    function preview() {
      all('[data-pu-out]').forEach(function (out) {
        out.textContent = document.getElementById('pu-push-' + out.dataset.puOut).value.trim() || out.dataset.empty;
      });
    }

    /* "All phones" is the same as no phone chosen. */
    function choosePhones(input) {
      var box = input.closest('[data-pu-to]');
      var everyone = box.querySelector('[data-all]');
      var phones = Array.prototype.slice.call(box.querySelectorAll('input[name]'));
      if (input === everyone) {
        phones.forEach(function (phone) { phone.checked = false; });
      }
      everyone.checked = !phones.some(function (phone) { return phone.checked; });
    }

    function send(form, button) {
      if (form.classList.contains('is-sending')) {
        return; // One click, one push.
      }
      var buttons = Array.prototype.slice.call(form.querySelectorAll('button[type="submit"]'));
      var data = new FormData(form);
      button = button || buttons[0];
      if (button.hasAttribute('data-pu-todo')) {
        data.append('push_todo', '1');
      }
      form.classList.add('is-sending');
      button.classList.add('is-busy');
      buttons.forEach(function (b) { b.disabled = true; });
      call('send', data).then(function (answer) {
        var box = root.querySelector('[data-pu-result]');
        var title = box.querySelector('[data-pu-result-title]');
        var text = box.querySelector('[data-pu-result-text]');
        form.classList.remove('is-sending');
        button.classList.remove('is-busy');
        buttons.forEach(function (b) { b.disabled = false; });
        title.textContent = answer.ok ? title.dataset.ok : title.dataset.bad;
        text.textContent = (answer.text || answer.message || '') + (answer.ok ? '' : ' ' + text.dataset.kept);
        box.classList.toggle('is-ok', answer.ok);
        box.querySelector('[data-pu-result-plans]').hidden = !answer.plans;
        box.hidden = false;
        box.scrollIntoView({ block: 'nearest' });
        if (answer.next) {
          form.reset();
          form.elements.push_id.value = answer.next.id;
          form.elements.push_source.value = answer.next.source;
          preview();
        }
      });
    }

    root.addEventListener('input', function (event) {
      if (event.target.closest('[data-pu-form="send"]')) {
        preview();
      }
    });

    root.addEventListener('click', function (event) {
      if (upgrade(event)) {
        return;
      }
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
      } else if (target.dataset.puMore) {
        expand(target);
      } else if (target.hasAttribute('data-pu-close')) {
        notice.hidden = true;
      }
    });

    root.addEventListener('keydown', function (event) {
      if (event.target.matches('section[data-pu-upgrade]') && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        upgrade(event);
        return;
      }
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
      } else if (input.dataset.puCheck) {
        input.disabled = true;
        call('health', { check: input.dataset.puCheck, on: input.checked ? 1 : 0 }).then(function (answer) {
          if (answer.ok) {
            flash(answer.message);
          } else {
            input.checked = !input.checked;
            input.disabled = false;
            show(answer.message, 'danger');
          }
        });
      } else if (input.closest('[data-pu-to]')) {
        choosePhones(input);
        return;
      } else if (input.closest('[data-pu-form="options"]')) {
        saveOptions();
      }
      syncMore();
    });

    root.addEventListener('submit', function (event) {
      event.preventDefault();
      var form = event.target;
      if (form.dataset.puForm === 'send') {
        send(form, event.submitter);
        return;
      }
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

    all('[data-pu-live]').forEach(live);
    preview();
    syncMore();
    openTab(window.location.hash.slice(1));
    // The answer to one-click connect is shown once: a reload must not repeat it.
    if (window.location.search.indexOf('pushimo_result=') > 0) {
      history.replaceState(null, '', window.location.href.replace(/&pushimo_result=[^&#]*/, ''));
    }
    // The first result of Website Health Check comes within a minute or two: look for it a few times.
    var looks = 5;
    window.setInterval(function () {
      if (looks > 0 && !document.hidden && root.querySelector('.pu-health__status .pu-beat--unknown')) {
        looks -= 1;
        call('refresh', {});
      }
    }, 45000);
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
