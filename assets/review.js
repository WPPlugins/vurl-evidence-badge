/* global wp, ajaxurl */
(function () {
  'use strict';
  const { __ } = wp.i18n;
  document.addEventListener('click', async function (event) {
    const button = event.target.closest('.vurl-check button[data-vurl-id]');
    if (!button || button.disabled) return;
    const box = button.closest('.vurl-check');
    const message = box.querySelector('[role=status]');
    const list = box.querySelector('ol');
    button.disabled = true;
    list.replaceChildren();
    message.textContent = __('Checking published links. This may take up to a minute…', 'vurl-evidence-badge');
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 60000);
    try {
      const response = await fetch(ajaxurl, {
        method: 'POST', mode: 'same-origin', signal: controller.signal,
        body: new URLSearchParams({action: 'vurl_review', post_id: button.dataset.vurlId, nonce: button.dataset.vurlNonce})
      });
      if (response.status === 429) {
        message.textContent = __('Check limit reached. Try again later.', 'vurl-evidence-badge');
        return;
      }
      if (response.status === 403) {
        message.textContent = __('Reload and check your permissions and publication settings.', 'vurl-evidence-badge');
        return;
      }
      if (!response.ok) throw Error();
      const result = await response.json();
      if (!result.success || !Array.isArray(result.data.rows)) throw Error();
      const {rows, partial} = result.data;
      for (const text of rows) {
        const li = document.createElement('li');
        li.textContent = text;
        list.appendChild(li);
      }
      message.textContent = !rows.length ? __('No links detected on the public page.', 'vurl-evidence-badge') :
        (partial ? __('Limited sample. ', 'vurl-evidence-badge') : '') +
        __('Link results (including any unchecked links): ', 'vurl-evidence-badge') + rows.length +
        __('. Reachability does not establish accuracy. Query strings omitted.', 'vurl-evidence-badge');
    } catch {
      message.textContent = __('Could not inspect this page. Check public access and try again.', 'vurl-evidence-badge');
    } finally {
      clearTimeout(timer);
      button.disabled = false;
    }
  });
})();
