<div class="pu-card">
  <h3>{l s='Connection' d='Modules.Pushimo.Admin'}</h3>
  <dl class="pu-dl">
    <dt>{l s='Shop' d='Modules.Pushimo.Admin'}</dt><dd>{$pushimo.shop_host|escape:'html':'UTF-8'}</dd>
    <dt>{l s='API key' d='Modules.Pushimo.Admin'}</dt><dd><code>{$pushimo.key_hint|escape:'html':'UTF-8'}</code></dd>
    <dt>{l s='Status' d='Modules.Pushimo.Admin'}</dt><dd>{include file="./_badge.tpl"}</dd>
    <dt>{l s='Last checked' d='Modules.Pushimo.Admin'}</dt><dd>{if $pushimo.checked}{$pushimo.checked|escape:'html':'UTF-8'}{else}–{/if}<br><button type="button" class="pu-text" data-pu-action="refresh">{l s='Check again' d='Modules.Pushimo.Admin'}</button></dd>
  </dl>
</div>
