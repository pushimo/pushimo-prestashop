<div class="pu-connect">
  <section class="pu-card pu-connect__main">
    <h2>{l s='Your shop, on your phone' d='Modules.Pushimo.Admin'}</h2>
    <p class="pu-lede">{l s='Get a push notification for each new order, payment problem, customer message and low stock. Connecting is free and takes about a minute.' d='Modules.Pushimo.Admin'}</p>

    <button type="button" class="pu-btn pu-btn--primary pu-btn--lg" data-pu-action="start"{if !$pushimo.can_edit} disabled{/if}>
      <svg class="pu-i" aria-hidden="true"><use href="#pu-link"/></svg>
      <span>{l s='Connect to Pushimo' d='Modules.Pushimo.Admin'}</span>
    </button>
    <p class="pu-help">{l s='You log in or sign up on pushimo.com, approve this shop, and come straight back here.' d='Modules.Pushimo.Admin'}</p>

    <details class="pu-manual">
      <summary>{l s='Connect with a code or an API key' d='Modules.Pushimo.Admin'}</summary>
      <form data-pu-form="connect" autocomplete="off">
        <label for="pu-key">{l s='Code or API key' d='Modules.Pushimo.Admin'}</label>
        <div class="pu-row">
          <input type="password" id="pu-key" name="key" class="pu-input" placeholder="pcc_…  /  pak_live_…" spellcheck="false" autocomplete="new-password" required{if !$pushimo.can_edit} disabled{/if}>
          <button type="submit" class="pu-btn pu-btn--ghost"{if !$pushimo.can_edit} disabled{/if}><span>{l s='Connect' d='Modules.Pushimo.Admin'}</span></button>
        </div>
        <p class="pu-help">
          <a href="{$pushimo.links.code|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Get a code in your Pushimo dashboard' d='Modules.Pushimo.Admin'}</a>
          {l s='It is stored encrypted and never shown again.' d='Modules.Pushimo.Admin'}
        </p>
      </form>
    </details>
  </section>
  <aside class="pu-connect__side">{include file="./_phone.tpl"}</aside>
</div>
