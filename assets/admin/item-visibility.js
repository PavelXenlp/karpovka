(() => {
  'use strict';
  const config = window.karpovkaItemVisibility;
  const form = document.getElementById('post');
  if (!config || !form) return;
  const selector = '[data-kp-repeater-item], .ofs-card, .ofs-sec, .card-block, .bd-section, .df-card, .dm-card, .ew-card, .ei-item, .rg-card, .rg-group, .sp-card-block, .sp-card, .spa-massage-item, .si-item, .story-slide-block, .cb-item, .cb-season-block, .cb-activity-row, .promo-panel-block, .promo-repeatable, .wg-repeatable, .kp-g1-card, .kp-g2-step, .kp-l2-card, .kp-l3-card, .ao-card, .ol-item, .loyalty-item, .adv-row-block, .adv-item-row, .sr-review, .rl-item, .pl-item, .repeater-item, .kp-faq-item, .kp-faq-group, .rec-sc-row, .sp-row, .sp-card-row-wrap, .sp-item-row, .spa-feature-row, .spa-salt-feature, .feat-block, .slide-block, .hi-feat, .hi-adv-row, .ds-step, .db-item, .ctr-item, .hm-item, .aa-card, .ab-block, .sg-item';
  const prepared = new WeakMap();
  const originalDisabled = new WeakMap();
  const rows = new Set();
  const proxies = new Set();
  const tokens = (name) => name.match(/[^\[\]]+/g) || [];
  const ownFields = (row) => [...row.querySelectorAll('input,textarea,select')].filter((field) => !field.hasAttribute('data-kp-visibility-proxy') && field.closest(selector) === row);
  const samePath = (a,b) => JSON.stringify(a) === JSON.stringify(b);
  const legacy = [
    {selector:'.kp-g1-card', root:'kp_gift_one', list:'cards', fields:{brand:'.kp-card-brand',value:'.kp-card-value',theme:'.kp-card-theme',code:'.kp-card-code'}},
    {selector:'.kp-g2-step', root:'kp_gift_two', list:'steps', fields:{text:'.kp-step-text'}},
    {selector:'.kp-l2-card', root:'kp_loyalty_two', list:'cards', fields:{title:'.kp-card-title',image:'.kp-card-image',descr:'.kp-card-descr'}},
    {selector:'.kp-l3-card', root:'kp_loyalty_three', list:'cards', fields:{title:'.kp-card-title',text:'.kp-card-text'}},
    {selector:'.aa-card', root:'aa_cards', fields:{title:'.aa-card-title',image:'.aa-card-image',link:'.aa-card-link'}},
    {selector:'.ab-block', root:'ab_blocks', fields:{type:'.ab-block-type',heading_text:'.ab-h-text',text:'.ab-b-text',image:'.ab-b-image',quote:'.ab-b-quote'}},
  ];
  function describe(row) {
    const fields = ownFields(row).filter((field) => field.name && config.roots[tokens(field.name)[0]]);
    if (!fields.length) {
      const special = legacy.find((item) => row.matches(item.selector));
      if (!special) return null;
      const index = [...row.parentElement.children].filter((item) => item.matches(special.selector)).indexOf(row);
      const path = special.list ? [special.list,String(index)] : [String(index)];
      const signature = {};
      for (const [key,sel] of Object.entries(special.fields)) signature[key] = row.querySelector(sel)?.value || '';
      return {root:special.root,path,signatures:{[path.length-1]:signature}};
    }
    let common = tokens(fields[0].name);
    fields.slice(1).forEach((field) => {
      const parts = tokens(field.name);
      let n = 0; while (n < common.length && common[n] === parts[n]) n++;
      common = common.slice(0,n);
    });
    while (common.length && !/^\d+$/.test(common.at(-1))) common.pop();
    if (common.length < 2) return null;
    // A bare list of strings has no card object in which to keep visibility.
    if (!fields.some((field) => tokens(field.name).length > common.length)) return null;
    const root = common.shift();
    const signatures = {};
    // Parent signatures let the server locate nested rows after reordering/removal.
    common.forEach((key, depth) => {
      if (!/^\d+$/.test(key)) return;
      const prefix = [root,...common.slice(0,depth+1)];
      const signature = {};
      const siblingKeys = [];
      form.querySelectorAll('[name]').forEach((field) => {
        if (field.hasAttribute('data-kp-visibility-proxy')) return;
        const parts = tokens(field.name);
        if (parts.length > prefix.length && prefix.slice(0,-1).every((part,i) => part === parts[i]) && /^\d+$/.test(parts[prefix.length-1])) {
          const sibling = parts[prefix.length-1];
          if (!siblingKeys.includes(sibling)) siblingKeys.push(sibling);
        }
        if (parts.length !== prefix.length+1 || !prefix.every((part,i) => part === parts[i])) return;
        if (['checkbox','radio'].includes(field.type) && !field.checked) return;
        signature[parts.at(-1)] = field.value;
      });
      signature._kp_position = siblingKeys.indexOf(key);
      signatures[depth] = signature;
    });
    return {root,path:common,signatures};
  }
  function applyLocks() {
    rows.forEach((row) => {
      if (!row.isConnected) { rows.delete(row); return; }
      const state = prepared.get(row);
      row.classList.toggle('kp-item-is-hidden',state.hidden);
      state.button.textContent = state.hidden ? 'Показать' : 'Скрыть';
      state.button.setAttribute('aria-pressed',String(state.hidden));
      state.status.textContent = state.hidden ? 'Скрыто на сайте' : 'Показывается на сайте';
    });
    form.querySelectorAll('input,textarea,select,button').forEach((control) => {
      if (control.hasAttribute('data-kp-visibility-proxy')) return;
      let parent = control.parentElement;
      let locked = false;
      while (parent && parent !== form) {
        const state = prepared.get(parent);
        if (state?.hidden && control !== state.button) { locked = true; break; }
        parent = parent.parentElement;
      }
      if (locked) {
        if (!originalDisabled.has(control)) {
          originalDisabled.set(control,control.disabled);
          control.dataset.kpVisibilityWasDisabled = control.disabled ? '1' : '0';
        }
        control.disabled = true;
      } else if (originalDisabled.has(control)) {
        control.disabled = originalDisabled.get(control);
        originalDisabled.delete(control);
        delete control.dataset.kpVisibilityWasDisabled;
      }
    });
    // Disabled controls never enter FormData. Submit inert copies instead of
    // temporarily enabling fields: WordPress may serialize asynchronously.
    proxies.forEach((copy)=>copy.remove()); proxies.clear();
    form.querySelectorAll('input,textarea,select').forEach((control) => {
      if (control.hasAttribute('data-kp-visibility-proxy') || !originalDisabled.has(control) || originalDisabled.get(control) || !control.name) return;
      if (control.type === 'file' || (['checkbox','radio'].includes(control.type) && !control.checked)) return;
      const values = control.tagName === 'SELECT' && control.multiple
        ? [...control.selectedOptions].map(option=>option.value) : [control.value];
      values.forEach((value) => {
        const copy = document.createElement('input'); copy.type = 'hidden'; copy.name = control.name; copy.value = value;
        copy.dataset.kpVisibilityProxy = '1'; control.before(copy); proxies.add(copy);
      });
    });
  }
  function scan() {
    form.querySelectorAll(selector).forEach((row) => {
      if (prepared.has(row) || row.closest('template')) return;
      const descriptor = describe(row);
      if (!descriptor) return;
      row.querySelectorAll('[data-kp-visibility-proxy]').forEach((copy) => copy.remove());
      row.querySelectorAll('[data-kp-visibility-was-disabled]').forEach((control) => {
        if (!originalDisabled.has(control)) {
          control.disabled = control.dataset.kpVisibilityWasDisabled === '1';
          delete control.dataset.kpVisibilityWasDisabled;
        }
      });
      [...row.children].filter((child) => child.classList.contains('kp-item-visibility')).forEach((child) => child.remove());
      const toolbar = document.createElement('div');
      toolbar.className = 'kp-item-visibility';
      const button = document.createElement('button');
      button.type = 'button'; button.className = 'button kp-item-visibility__toggle';
      const status = document.createElement('span'); status.setAttribute('aria-live','polite');
      toolbar.append(button,status); row.prepend(toolbar);
      const hidden = (config.hidden[descriptor.root] || []).some((path) => samePath(path,descriptor.path));
      prepared.set(row,{hidden,button,status}); rows.add(row);
      button.addEventListener('click',() => {
        const state = prepared.get(row); state.hidden = !state.hidden; applyLocks();
      });
    });
    applyLocks();
  }
  // Prevent hidden cards' legacy delete/media controls from changing their data.
  form.addEventListener('click',(event) => {
    const toggle = event.target.closest('.kp-item-visibility__toggle');
    let row = event.target.closest(selector);
    while (row) {
      const state = prepared.get(row);
      if (state?.hidden && toggle !== state.button) {
        event.preventDefault(); event.stopImmediatePropagation(); return;
      }
      row = row.parentElement.closest(selector);
    }
  },true);
  form.addEventListener('submit',() => {
    applyLocks();
    const payload = [];
    rows.forEach((row) => {
      if (!row.isConnected) return;
      const descriptor = describe(row);
      if (descriptor) payload.push({...descriptor,hidden:prepared.get(row).hidden});
    });
    let input = form.querySelector('input[name="karpovka_item_visibility"]');
    if (!input) { input = document.createElement('input'); input.type = 'hidden'; input.name = 'karpovka_item_visibility'; form.append(input); }
    input.value = JSON.stringify(payload);
  },true);
  let pending = false;
  new MutationObserver((records) => {
    if (pending || !records.some((record) => [...record.addedNodes].some((node) => node.nodeType === 1 && !node.closest?.('.kp-item-visibility, [data-kp-visibility-proxy]')))) return;
    pending = true; queueMicrotask(() => { pending = false; scan(); });
  }).observe(form,{childList:true,subtree:true});
  scan();
})();
