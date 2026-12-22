{if $pushimo.pause}
  <div class="pu-alert">
    <svg class="pu-i" aria-hidden="true"><use href="#pu-alert"/></svg>
    <p>{$pushimo.pause_text|escape:'html':'UTF-8'}</p>
    {if $pushimo.pause == 'quota'}
      <a class="pu-btn pu-btn--ghost" href="{$pushimo.links.pricing|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer"><span>{l s='See plans' d='Modules.Pushimo.Admin'}</span></a>
    {elseif $pushimo.pause == 'suspended'}
      <a class="pu-btn pu-btn--ghost" href="{$pushimo.links.support|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer"><span>{l s='Contact support' d='Modules.Pushimo.Admin'}</span></a>
    {else}
      <button type="button" class="pu-btn pu-btn--ghost" data-pu-action="start"{if !$pushimo.can_edit} disabled{/if}><span>{l s='Connect again' d='Modules.Pushimo.Admin'}</span></button>
    {/if}
  </div>
{/if}
{if !$pushimo.pause && !$pushimo.phones}
  <div class="pu-card">
    <h3>{l s='Last step: link your phone' d='Modules.Pushimo.Admin'}</h3>
    <ol class="pu-steps">
      <li><strong>{l s='Install the app' d='Modules.Pushimo.Admin'}</strong><a href="{$pushimo.links.app|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Get the Pushimo app' d='Modules.Pushimo.Admin'}</a></li>
      <li><strong>{l s='Enter your User Key' d='Modules.Pushimo.Admin'}</strong><a href="{$pushimo.links.user_key|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Show my User Key' d='Modules.Pushimo.Admin'}</a></li>
      <li><strong>{l s='Send a test' d='Modules.Pushimo.Admin'}</strong>{l s='Use the button at the top of this page.' d='Modules.Pushimo.Admin'}</li>
    </ol>
  </div>
{/if}
<div class="pu-stats">
  <div class="pu-stat">
    <span>{l s='Notifications this month' d='Modules.Pushimo.Admin'}</span>
    <strong>{$pushimo.used|intval}{if $pushimo.limit} <small>/ {$pushimo.limit|intval}</small>{/if}</strong>
    <div class="pu-meter{if $pushimo.percent >= 80} is-high{/if}" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{$pushimo.percent|intval}" aria-label="{l s='Notifications this month' d='Modules.Pushimo.Admin'}"><i style="width:{$pushimo.percent|intval}%"></i></div>
    <em>{if $pushimo.reset}{l s='Resets on %date%' sprintf=['%date%' => $pushimo.reset] d='Modules.Pushimo.Admin'}{/if}</em>
  </div>
  <div class="pu-stat">
    <span>{l s='Phones ready' d='Modules.Pushimo.Admin'}</span>
    <strong>{$pushimo.phones|intval}</strong>
    <em>{if $pushimo.phones}{l s='Receiving notifications' d='Modules.Pushimo.Admin'}{else}<a href="{$pushimo.links.user_key|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Link your first phone' d='Modules.Pushimo.Admin'}</a>{/if}</em>
  </div>
  <div class="pu-stat">
    <span>{l s='Alerts turned on' d='Modules.Pushimo.Admin'}</span>
    <strong data-pu-count>{$pushimo.events_on|intval}</strong>
    <em><button type="button" class="pu-text" data-pu-go="notifications">{l s='Choose alerts' d='Modules.Pushimo.Admin'}</button></em>
  </div>
  <div class="pu-stat">
    <span>{l s='Plan' d='Modules.Pushimo.Admin'}</span>
    <strong>{if isset($pushimo.account.plan)}{$pushimo.account.plan|escape:'html':'UTF-8'}{else}–{/if}</strong>
    <em>{if empty($pushimo.account.paid)}<a href="{$pushimo.links.pricing|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='See plans' d='Modules.Pushimo.Admin'}</a>{else}{$pushimo.account.name|escape:'html':'UTF-8'}{/if}</em>
  </div>
</div>
