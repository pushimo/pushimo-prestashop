{if !$pushimo.connected}
  <span class="pu-badge pu-badge--off"><i></i>{l s='Not connected' d='Modules.Pushimo.Admin'}</span>
{elseif $pushimo.pause}
  <span class="pu-badge pu-badge--warn"><i></i>{l s='Paused' d='Modules.Pushimo.Admin'}</span>
{else}
  <span class="pu-badge pu-badge--on"><i></i>{l s='Connected' d='Modules.Pushimo.Admin'}</span>
{/if}
