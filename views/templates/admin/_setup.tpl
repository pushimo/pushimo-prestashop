{if $pushimo.setup}
  <div class="pu-card">
    <h3>{l s='Finish setting up' d='Modules.Pushimo.Admin'}</h3>
    <ul class="pu-todo-list">
      {foreach from=$pushimo.setup item=step}
        <li{if $step.done} class="is-done"{/if}>
          <span class="pu-tick">{if $step.done}<svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg>{/if}</span>
          {if $step.name == 'connected'}<strong>{l s='Shop connected to Pushimo' d='Modules.Pushimo.Admin'}</strong>
          {elseif $step.name == 'phone'}<strong>{l s='Phone linked in the Pushimo app' d='Modules.Pushimo.Admin'}</strong>{if !$step.done}<a href="{$pushimo.links.user_key|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Get your User Key' d='Modules.Pushimo.Admin'}</a>{/if}
          {elseif $step.name == 'alerts'}<strong>{l s='Choose alerts' d='Modules.Pushimo.Admin'}</strong>{if !$step.done}<button type="button" class="pu-text" data-pu-go="notifications">{l s='Choose alerts' d='Modules.Pushimo.Admin'}</button>{/if}
          {else}<strong>{l s='Test notification sent' d='Modules.Pushimo.Admin'}</strong>{if !$step.done}<button type="button" class="pu-text" data-pu-action="test"{if !$pushimo.can_edit} disabled{/if}>{l s='Send a test' d='Modules.Pushimo.Admin'}</button>{/if}
          {/if}
        </li>
      {/foreach}
    </ul>
  </div>
{/if}
