<ul class="pu-rows">
  {foreach from=$rows item=row}
    <li>
      <span class="pu-event__icon"><svg class="pu-i" aria-hidden="true"><use href="#pu-{$row.icon|escape:'html':'UTF-8'}"/></svg></span>
      <div class="pu-rows__main"><strong title="{$row.title|escape:'html':'UTF-8'}">{$row.title|escape:'html':'UTF-8'}</strong><span title="{$row.detail|escape:'html':'UTF-8'}">{$row.event|escape:'html':'UTF-8'}{if $row.detail} · {$row.detail|escape:'html':'UTF-8'}{/if}</span></div>
      <time>{$row.date|escape:'html':'UTF-8'}</time>
      {if $row.status == 'sent'}<span class="pu-pill pu-pill--ok">{l s='Sent' d='Modules.Pushimo.Admin'}</span>
      {elseif $row.status == 'waiting'}<span class="pu-pill">{l s='Waiting' d='Modules.Pushimo.Admin'}</span>
      {elseif $row.status == 'blocked'}<span class="pu-pill pu-pill--warn">{l s='Limit reached' d='Modules.Pushimo.Admin'}</span>
      {elseif $row.can_retry && $pushimo.can_edit}<button type="button" class="pu-pill pu-pill--bad" data-pu-action="retry" data-id="{$row.id|intval}">{l s='Send again' d='Modules.Pushimo.Admin'}</button>
      {else}<span class="pu-pill pu-pill--bad">{l s='Failed' d='Modules.Pushimo.Admin'}</span>{/if}
    </li>
  {/foreach}
</ul>
