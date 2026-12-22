{* Pushimo screen: connect card when the shop is not connected, dashboard with tabs otherwise. *}
<div class="pushimo" id="pushimo" data-url="{$pushimo.ajax_url|escape:'html':'UTF-8'}" data-stale="{if $pushimo.stale}1{else}0{/if}" data-error="{l s='Something went wrong. Reload the page and try again.' d='Modules.Pushimo.Admin'}">
  {include file="./_icons.tpl"}

  <header class="pu-top">
    <div class="pu-brand">
      <svg class="pu-logo" aria-hidden="true"><use href="#pu-logo"/></svg>
      <div>
        <strong>Pushimo</strong>
        <div data-pu-part="badge">{include file="./_badge.tpl"}</div>
      </div>
    </div>
    {if $pushimo.connected}
      <div class="pu-top__actions">
        <button type="button" class="pu-btn pu-btn--primary" data-pu-action="test"{if !$pushimo.can_edit} disabled{/if}>
          <svg class="pu-i" aria-hidden="true"><use href="#pu-bell"/></svg>
          <span>{l s='Send test notification' d='Modules.Pushimo.Admin'}</span>
        </button>
      </div>
    {/if}
  </header>

  {if $pushimo.shop_scope}
    <p class="pu-scope">{l s='Multistore: you are changing the settings of %shop%.' sprintf=['%shop%' => $pushimo.shop_scope] d='Modules.Pushimo.Admin'}</p>
  {/if}

  <div class="pu-notice" data-pu-notice role="status" aria-live="polite"{if !$pushimo.result} hidden{/if} data-tone="{if $pushimo.result_text}danger{else}success{/if}">
    <span data-pu-notice-text>{if $pushimo.result_text}{$pushimo.result_text|escape:'html':'UTF-8'}{elseif $pushimo.result}{l s='Your shop is connected. Send a test notification to see it on your phone.' d='Modules.Pushimo.Admin'}{/if}</span>
    <button type="button" class="pu-x" data-pu-close aria-label="{l s='Close' d='Modules.Pushimo.Admin'}"><svg class="pu-i" aria-hidden="true"><use href="#pu-close"/></svg></button>
  </div>

  {if $pushimo.connected}
    {include file="./dashboard.tpl"}
  {else}
    {include file="./connect.tpl"}
  {/if}

  <footer class="pu-foot">
    <span>Pushimo {$pushimo.version|escape:'html':'UTF-8'}</span>
    <a href="{$pushimo.links.docs|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Documentation' d='Modules.Pushimo.Admin'}</a>
    <a href="{$pushimo.links.support|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Support' d='Modules.Pushimo.Admin'}</a>
  </footer>
</div>
