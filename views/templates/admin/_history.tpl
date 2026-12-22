<div class="pu-card__head">
  <div class="pu-seg" role="group" aria-label="{l s='Filter' d='Modules.Pushimo.Admin'}">
    <button type="button" data-pu-history="all" aria-pressed="{if $pushimo.history.status == 'all'}true{else}false{/if}">{l s='All' d='Modules.Pushimo.Admin'}</button>
    <button type="button" data-pu-history="problem" aria-pressed="{if $pushimo.history.status == 'problem'}true{else}false{/if}">{l s='Not delivered' d='Modules.Pushimo.Admin'}</button>
  </div>
  {if $pushimo.history.total && $pushimo.can_edit}<button type="button" class="pu-text" data-pu-action="clear" data-confirm="{l s='Clear the notification history?' d='Modules.Pushimo.Admin'}">{l s='Clear history' d='Modules.Pushimo.Admin'}</button>{/if}
</div>
{if $pushimo.history.rows}
  {include file="./_rows.tpl" rows=$pushimo.history.rows}
  {if $pushimo.history.pages > 1}
    <div class="pu-pager">
      <button type="button" class="pu-btn pu-btn--ghost" data-pu-history="{$pushimo.history.status|escape:'html':'UTF-8'}" data-page="{($pushimo.history.page - 1)|intval}"{if $pushimo.history.page <= 1} disabled{/if}><span>{l s='Newer' d='Modules.Pushimo.Admin'}</span></button>
      <span>{$pushimo.history.page|intval} / {$pushimo.history.pages|intval}</span>
      <button type="button" class="pu-btn pu-btn--ghost" data-pu-history="{$pushimo.history.status|escape:'html':'UTF-8'}" data-page="{($pushimo.history.page + 1)|intval}"{if $pushimo.history.page >= $pushimo.history.pages} disabled{/if}><span>{l s='Older' d='Modules.Pushimo.Admin'}</span></button>
    </div>
  {/if}
{else}
  <div class="pu-empty"><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg><strong>{if $pushimo.history.status == 'problem'}{l s='Everything was delivered' d='Modules.Pushimo.Admin'}{else}{l s='Nothing sent yet' d='Modules.Pushimo.Admin'}{/if}</strong></div>
{/if}
