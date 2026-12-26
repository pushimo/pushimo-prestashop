<nav class="pu-tabs" role="tablist" aria-label="Pushimo">
  <button type="button" role="tab" id="pu-t-overview" aria-controls="pu-p-overview" aria-selected="true" data-pu-tab="overview">{l s='Overview' d='Modules.Pushimo.Admin'}</button>
  <button type="button" role="tab" id="pu-t-notifications" aria-controls="pu-p-notifications" aria-selected="false" tabindex="-1" data-pu-tab="notifications"><svg class="pu-i" aria-hidden="true"><use href="#pu-zap"/></svg>{l s='Notifications' d='Modules.Pushimo.Admin'}</button>
  <button type="button" role="tab" id="pu-t-send" aria-controls="pu-p-send" aria-selected="false" tabindex="-1" data-pu-tab="send">{l s='Send a push' d='Modules.Pushimo.Admin'}</button>
  <button type="button" role="tab" id="pu-t-settings" aria-controls="pu-p-settings" aria-selected="false" tabindex="-1" data-pu-tab="settings">{l s='Settings' d='Modules.Pushimo.Admin'}</button>
  <button type="button" role="tab" id="pu-t-history" aria-controls="pu-p-history" aria-selected="false" tabindex="-1" data-pu-tab="history">{l s='History' d='Modules.Pushimo.Admin'}</button>
</nav>

<section class="pu-panel" role="tabpanel" id="pu-p-overview" aria-labelledby="pu-t-overview">
  <div data-pu-part="status">{include file="./_status.tpl"}</div>
  <div class="pu-cols">
    <div class="pu-main">
      <div data-pu-part="setup">{include file="./_setup.tpl"}</div>
      {include file="./_apps.tpl"}
      <div class="pu-pair">
        {include file="./_links.tpl"}
        <div data-pu-part="connection">{include file="./_connection.tpl"}</div>
      </div>
      <div class="pu-card">
        <div class="pu-card__head">
          <h3>{l s='Latest notifications' d='Modules.Pushimo.Admin'}</h3>
          <button type="button" class="pu-text" data-pu-go="history">{l s='See all' d='Modules.Pushimo.Admin'}</button>
        </div>
        <div data-pu-part="recent">{include file="./_recent.tpl"}</div>
      </div>
    </div>
    <div class="pu-card pu-card--phone">{include file="./_phone.tpl"}</div>
  </div>
</section>

<section class="pu-panel" role="tabpanel" id="pu-p-send" aria-labelledby="pu-t-send" hidden>
  {include file="./_send.tpl"}
</section>

<section class="pu-panel" role="tabpanel" id="pu-p-notifications" aria-labelledby="pu-t-notifications" hidden>
  <div data-pu-part="health">{include file="./_health.tpl"}</div>
  <form data-pu-form="options">
  {foreach from=$pushimo.sections item=section}
    <div class="pu-card pu-card--list">
      <h3>{$section.title|escape:'html':'UTF-8'}</h3>
      {foreach from=$section.events item=event}
        <div class="pu-event">
          <span class="pu-event__icon"><svg class="pu-i" aria-hidden="true"><use href="#pu-{$event.icon|escape:'html':'UTF-8'}"/></svg></span>
          <div class="pu-event__text">
            <label for="pu-e-{$event.key|escape:'html':'UTF-8'}">{$event.label|escape:'html':'UTF-8'}{if $event.high}<span class="pu-tag">{l s='High priority' d='Modules.Pushimo.Admin'}</span>{/if}</label>
            <p>{$event.text|escape:'html':'UTF-8'}</p>
          </div>
          <span class="pu-switch">
            <input type="checkbox" role="switch" id="pu-e-{$event.key|escape:'html':'UTF-8'}" data-pu-event="{$event.key|escape:'html':'UTF-8'}"{if $event.on} checked{/if}{if !$pushimo.can_edit} disabled{/if}>
            <span></span>
          </span>

          {if $event.key == 'order.new'}
            <div class="pu-event__more" data-pu-for="{$event.key|escape:'html':'UTF-8'}">
              <label for="pu-min">{l s='Only orders of at least' d='Modules.Pushimo.Admin'}</label>
              <input type="number" min="0" step="0.01" id="pu-min" name="min_total" class="pu-input pu-input--sm" value="{$pushimo.options.min_total|escape:'html':'UTF-8'}">
              <span>{$pushimo.currency|escape:'html':'UTF-8'}</span>
              <em>{l s='0 means every order' d='Modules.Pushimo.Admin'}</em>
            </div>
          {elseif $event.key == 'order.status'}
            <div class="pu-event__more" data-pu-for="{$event.key|escape:'html':'UTF-8'}" role="group" aria-label="{l s='Order statuses' d='Modules.Pushimo.Admin'}">
              {foreach from=$pushimo.statuses item=status}
                <label class="pu-chip"><input type="checkbox" name="statuses[]" value="{$status.id|intval}"{if $status.on} checked{/if}><span><i style="background:{$status.color|escape:'html':'UTF-8'}"></i>{$status.name|escape:'html':'UTF-8'}</span></label>
              {/foreach}
              <em>{l s='None selected means every status' d='Modules.Pushimo.Admin'}</em>
            </div>
          {elseif $event.key == 'stock.low'}
            <div class="pu-event__more" data-pu-for="{$event.key|escape:'html':'UTF-8'}">
              <label for="pu-low">{l s='When this many are left' d='Modules.Pushimo.Admin'}</label>
              <input type="number" min="0" step="1" id="pu-low" name="low_stock" class="pu-input pu-input--sm" value="{$pushimo.options.low_stock|intval}">
              <em>{l s='A low stock level set on a product comes first' d='Modules.Pushimo.Admin'}</em>
            </div>
          {elseif $event.key == 'report.daily'}
            <div class="pu-event__more" data-pu-for="{$event.key|escape:'html':'UTF-8'}">
              <label for="pu-hour">{l s='Send at' d='Modules.Pushimo.Admin'}</label>
              <select id="pu-hour" name="summary_hour" class="pu-input pu-input--sm">{foreach from=$pushimo.hours key=h item=label}<option value="{$h|intval}"{if $h == $pushimo.options.summary_hour} selected{/if}>{$label|escape:'html':'UTF-8'}</option>{/foreach}</select>
            </div>
          {/if}
        </div>
      {/foreach}
    </div>
  {/foreach}
  </form>
</section>

<section class="pu-panel" role="tabpanel" id="pu-p-settings" aria-labelledby="pu-t-settings" hidden>
  <form data-pu-form="options">
    <div class="pu-card">
      <h3>{l s='Devices' d='Modules.Pushimo.Admin'}</h3>
      <p class="pu-help">{l s='Choose who receives the notifications of this shop. None selected means every device.' d='Modules.Pushimo.Admin'}</p>
      {if $pushimo.devices}
        <div class="pu-chips">
          {foreach from=$pushimo.devices item=device}
            <label class="pu-chip"><input type="checkbox" name="devices[]" value="{$device.id|escape:'html':'UTF-8'}"{if $device.on} checked{/if}><span>{$device.name|escape:'html':'UTF-8'}</span></label>
          {/foreach}
        </div>
      {else}
        <p><a class="pu-text" href="{$pushimo.links.user_key|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Link your first phone' d='Modules.Pushimo.Admin'}</a></p>
      {/if}
    </div>

    <div class="pu-card">
      <div class="pu-line">
        <div><label for="pu-quiet">{l s='Quiet hours' d='Modules.Pushimo.Admin'}</label><p class="pu-help">{l s='Notifications wait until quiet hours end. High priority ones always arrive.' d='Modules.Pushimo.Admin'}</p></div>
        <span class="pu-switch"><input type="checkbox" role="switch" id="pu-quiet" name="quiet" value="1"{if $pushimo.options.quiet} checked{/if}><span></span></span>
      </div>
      <div class="pu-event__more" data-pu-for="quiet">
        <label for="pu-from">{l s='From' d='Modules.Pushimo.Admin'}</label>
        <select id="pu-from" name="quiet_from" class="pu-input pu-input--sm">{foreach from=$pushimo.hours key=h item=label}<option value="{$h|intval}"{if $h == $pushimo.options.quiet_from} selected{/if}>{$label|escape:'html':'UTF-8'}</option>{/foreach}</select>
        <label for="pu-to">{l s='to' d='Modules.Pushimo.Admin'}</label>
        <select id="pu-to" name="quiet_to" class="pu-input pu-input--sm">{foreach from=$pushimo.hours key=h item=label}<option value="{$h|intval}"{if $h == $pushimo.options.quiet_to} selected{/if}>{$label|escape:'html':'UTF-8'}</option>{/foreach}</select>
      </div>
    </div>

    <div class="pu-card">
      <div class="pu-line">
        <div><label for="pu-details">{l s='Show customer details' d='Modules.Pushimo.Admin'}</label><p class="pu-help">{l s='Adds the customer name, e-mail or message text to notifications. Off by default to protect your customers\' privacy.' d='Modules.Pushimo.Admin'}</p></div>
        <span class="pu-switch"><input type="checkbox" role="switch" id="pu-details" name="customer_details" value="1"{if $pushimo.options.customer_details} checked{/if}><span></span></span>
      </div>
      <div class="pu-line">
        <div><label for="pu-source">{l s='Name shown in Pushimo' d='Modules.Pushimo.Admin'}</label><p class="pu-help">{l s='Leave empty to use the name of your shop.' d='Modules.Pushimo.Admin'}</p></div>
        <input type="text" id="pu-source" name="source" maxlength="100" class="pu-input" placeholder="{$pushimo.shop_name|escape:'html':'UTF-8'}" value="{$pushimo.options.source|escape:'html':'UTF-8'}">
      </div>
    </div>
  </form>

  <div class="pu-card">
    <h3>{l s='Connection' d='Modules.Pushimo.Admin'}</h3>
    <div class="pu-line">
      <div><strong>{l s='API key' d='Modules.Pushimo.Admin'} <code>{$pushimo.key_hint|escape:'html':'UTF-8'}</code></strong><p class="pu-help">{l s='Stored encrypted in your shop.' d='Modules.Pushimo.Admin'}</p></div>
      <button type="button" class="pu-btn pu-btn--danger" data-pu-action="disconnect" data-confirm="{l s='Disconnect this shop from Pushimo? Notifications stop until you connect again. Your settings are kept.' d='Modules.Pushimo.Admin'}"{if !$pushimo.can_edit} disabled{/if}><span>{l s='Disconnect' d='Modules.Pushimo.Admin'}</span></button>
    </div>
    <details class="pu-manual">
      <summary>{l s='Optional: cron address' d='Modules.Pushimo.Admin'}</summary>
      <p class="pu-help">{l s='You do not need this. Notifications are sent right after each event, and retries run when someone visits your shop. For a shop with very few visits, call this address every 5 minutes. Keep it secret.' d='Modules.Pushimo.Admin'}</p>
      <input type="text" class="pu-input pu-input--wide" readonly value="{$pushimo.cron_url|escape:'html':'UTF-8'}" aria-label="{l s='Optional: cron address' d='Modules.Pushimo.Admin'}">
    </details>
  </div>
</section>

<section class="pu-panel" role="tabpanel" id="pu-p-history" aria-labelledby="pu-t-history" hidden>
  <div class="pu-card" data-pu-part="history">{include file="./_history.tpl"}</div>
</section>
