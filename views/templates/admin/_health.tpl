{* Website Health Check: the checks run on Pushimo, this card shows them. *}
<section class="pu-card pu-health{if $pushimo.health.locked} is-locked{/if}{if $pushimo.health.on} is-on{/if}" data-pu-health{if $pushimo.health.locked} data-pu-upgrade tabindex="0" role="button" aria-haspopup="dialog" aria-label="{l s='Website Health Check: see how to unlock it' d='Modules.Pushimo.Admin'}"{/if}>
  <div class="pu-health__glow" aria-hidden="true"></div>
  <header class="pu-health__head">
    <span class="pu-health__icon"><svg class="pu-i" aria-hidden="true"><use href="#pu-heartbeat"/></svg></span>
    <div class="pu-health__titles">
      <h3>{l s='Website Health Check' d='Modules.Pushimo.Admin'} <span class="pu-pro"><svg class="pu-i" aria-hidden="true"><use href="#pu-sparkle"/></svg>PRO</span></h3>
      <p>{l s='Get instant notifications when your shop goes down or becomes unreachable. Take action before downtime costs you orders.' d='Modules.Pushimo.Admin'}</p>
    </div>
    <div class="pu-health__control">
      {if $pushimo.health.locked}
        <button type="button" class="pu-btn pu-btn--pro pu-what" data-pu-upgrade><svg class="pu-i" aria-hidden="true"><use href="#pu-info"/></svg><span>{l s='What is this?' d='Modules.Pushimo.Admin'}</span></button>
      {else}
        <span class="pu-switch pu-switch--health"><input type="checkbox" role="switch" data-pu-check="enabled" aria-label="{l s='Website Health Check' d='Modules.Pushimo.Admin'}"{if $pushimo.health.on} checked{/if}{if !$pushimo.health.ready || !$pushimo.can_edit} disabled{/if}><span></span></span>
      {/if}
    </div>
  </header>

  <div class="pu-health__status">
    <div class="pu-health__tile"><span>{l s='Status' d='Modules.Pushimo.Admin'}</span><strong><i class="pu-beat pu-beat--{$pushimo.health.state|escape:'html':'UTF-8'}"></i>{$pushimo.health.status|escape:'html':'UTF-8'}</strong></div>
    {if $pushimo.health.locked}
      <div class="pu-health__tile"><span>{l s='Checks' d='Modules.Pushimo.Admin'}</span><strong>{l s='Every 5 minutes' d='Modules.Pushimo.Admin'}</strong></div>
      <div class="pu-health__tile"><span>{l s='Alerts' d='Modules.Pushimo.Admin'}</span><strong>{l s='Down and back up' d='Modules.Pushimo.Admin'}</strong></div>
    {else}
      <div class="pu-health__tile"><span>{l s='Last response time' d='Modules.Pushimo.Admin'}</span><strong>{if $pushimo.health.ms}{$pushimo.health.ms|escape:'html':'UTF-8'} ms{else}–{/if}</strong></div>
      {if $pushimo.health.down_for}
        <div class="pu-health__tile"><span>{l s='Down for' d='Modules.Pushimo.Admin'}</span><strong>{$pushimo.health.down_for|escape:'html':'UTF-8'}</strong></div>
      {else}
        <div class="pu-health__tile"><span>{l s='Checks' d='Modules.Pushimo.Admin'}</span><strong>{l s='Every 5 minutes' d='Modules.Pushimo.Admin'}</strong></div>
      {/if}
    {/if}
  </div>

  {if $pushimo.health.note}
    <p class="pu-health__note"><span>{$pushimo.health.note|escape:'html':'UTF-8'}</span>{if $pushimo.health.reconnect}<button type="button" class="pu-btn pu-btn--ghost" data-pu-action="start"{if !$pushimo.can_edit} disabled{/if}><span>{l s='Connect again' d='Modules.Pushimo.Admin'}</span></button>{/if}</p>
  {/if}

  <div class="pu-collapse">
    <ul class="pu-health__checks">
      {foreach from=$pushimo.health.checks item=check}
        <li class="pu-health__check{if $pushimo.health.locked} is-locked{/if}">
          <span class="pu-health__checkicon"><svg class="pu-i" aria-hidden="true"><use href="#pu-{$check.icon|escape:'html':'UTF-8'}"/></svg></span>
          <div class="pu-health__checktext">
            <label for="pu-h-{$check.key|escape:'html':'UTF-8'}">{$check.title|escape:'html':'UTF-8'}</label>
            <p>{$check.text|escape:'html':'UTF-8'}</p>
            {if $check.info}<span class="pu-health__when{if !$check.tone} is-muted{/if}">{if $check.tone}<i class="pu-beat pu-beat--{$check.tone|escape:'html':'UTF-8'}"></i>{/if}{$check.info|escape:'html':'UTF-8'} {$check.name|escape:'html':'UTF-8'}</span>{/if}
          </div>
          {if $pushimo.health.locked}
            <span class="pu-health__lock"><svg class="pu-i" aria-hidden="true"><use href="#pu-lock"/></svg>PRO</span>
          {else}
            <span class="pu-switch"><input type="checkbox" role="switch" id="pu-h-{$check.key|escape:'html':'UTF-8'}" data-pu-check="{$check.key|escape:'html':'UTF-8'}"{if $check.on} checked{/if}{if !$pushimo.health.ready || !$pushimo.can_edit} disabled{/if}><span></span></span>
          {/if}
        </li>
      {/foreach}
    </ul>
    <ul class="pu-health__perks">
      <li><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg>{l s='Checked from outside your server' d='Modules.Pushimo.Admin'}</li>
      <li><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg>{l s='High priority alerts, even in quiet hours' d='Modules.Pushimo.Admin'}</li>
      <li><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg>{l s='Back up alert when it recovers' d='Modules.Pushimo.Admin'}</li>
      <li><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg>{l s='Not counted in your notifications' d='Modules.Pushimo.Admin'}</li>
    </ul>
  </div>
  <button type="button" class="pu-more" data-pu-more="{l s='Show less' d='Modules.Pushimo.Admin'}" aria-expanded="false"><span>{l s='Show more' d='Modules.Pushimo.Admin'}</span><svg class="pu-i" aria-hidden="true"><use href="#pu-chevron-down"/></svg></button>
</section>

{if $pushimo.health.locked}
  <dialog class="pu-upgrade" data-pu-dialog aria-labelledby="pu-upgrade-title">
    <button type="button" class="pu-upgrade__close" data-pu-dialog-close aria-label="{l s='Close' d='Modules.Pushimo.Admin'}"><svg class="pu-i" aria-hidden="true"><use href="#pu-close"/></svg></button>
    <div class="pu-upgrade__hero"><span class="pu-upgrade__icon"><svg class="pu-i" aria-hidden="true"><use href="#pu-heartbeat"/></svg></span><span class="pu-pro"><svg class="pu-i" aria-hidden="true"><use href="#pu-sparkle"/></svg>PRO</span></div>
    <h2 id="pu-upgrade-title">{l s='Know the moment your shop goes down' d='Modules.Pushimo.Admin'}</h2>
    <p class="pu-upgrade__lede">{l s='A shop that is down cannot warn you itself. Website Health Check watches it from outside, day and night, and tells you on your phone right away.' d='Modules.Pushimo.Admin'}</p>
    <ul class="pu-upgrade__list">
      <li><span class="pu-upgrade__tick"><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg></span><div><strong>{l s='Checked every 5 minutes' d='Modules.Pushimo.Admin'}</strong><span>{l s='From Pushimo, not from your server, so it works even when your hosting fails.' d='Modules.Pushimo.Admin'}</span></div></li>
      <li><span class="pu-upgrade__tick"><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg></span><div><strong>{l s='Instant down alert' d='Modules.Pushimo.Admin'}</strong><span>{l s='High priority, confirmed twice so you are not woken up for nothing.' d='Modules.Pushimo.Admin'}</span></div></li>
      <li><span class="pu-upgrade__tick"><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg></span><div><strong>{l s='Back up alert' d='Modules.Pushimo.Admin'}</strong><span>{l s='Know when your shop recovers and how long it was down.' d='Modules.Pushimo.Admin'}</span></div></li>
      <li><span class="pu-upgrade__tick"><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg></span><div><strong>{l s='SSL and domain expiry reminders' d='Modules.Pushimo.Admin'}</strong><span>{l s='Days before your certificate or domain name expires, never after.' d='Modules.Pushimo.Admin'}</span></div></li>
    </ul>
    <div class="pu-upgrade__actions">
      <a class="pu-btn pu-btn--pro pu-btn--lg" href="{$pushimo.links.pricing|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer"><span>{l s='See website plans' d='Modules.Pushimo.Admin'}</span><svg class="pu-i" aria-hidden="true"><use href="#pu-external"/></svg></a>
      <button type="button" class="pu-upgrade__later" data-pu-dialog-close>{l s='Maybe later' d='Modules.Pushimo.Admin'}</button>
    </div>
    <p class="pu-upgrade__note">{l s='1, 5 or 25 websites. It unlocks automatically after your purchase.' d='Modules.Pushimo.Admin'}</p>
  </dialog>
{/if}
