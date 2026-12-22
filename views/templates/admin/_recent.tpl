{if $pushimo.recent}
  {include file="./_rows.tpl" rows=$pushimo.recent}
{else}
  <div class="pu-empty"><svg class="pu-i" aria-hidden="true"><use href="#pu-bell"/></svg><strong>{l s='Nothing sent yet' d='Modules.Pushimo.Admin'}</strong><p>{l s='Send a test notification, or wait for your next order.' d='Modules.Pushimo.Admin'}</p></div>
{/if}
