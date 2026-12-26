{* Top of a phone. The example notifications arrive one by one and go round; the first is there from the start. *}
<figure class="pu-phone" aria-label="{l s='Example notifications on a phone' d='Modules.Pushimo.Admin'}">
  <div class="pu-phone__screen">
    <span class="pu-phone__island"></span>
    <span class="pu-phone__time">9:41</span>
    <ul data-pu-live="{l s='now' d='Modules.Pushimo.Admin'}|{l s='2m ago' d='Modules.Pushimo.Admin'}|{l s='5m ago' d='Modules.Pushimo.Admin'}">
      <li class="pu-live is-in"><div><div><div class="pu-note"><svg aria-hidden="true"><use href="#pu-logo"/></svg><div><small><b>{$pushimo.shop_name|escape:'html':'UTF-8'}</b><time>{l s='now' d='Modules.Pushimo.Admin'}</time></small><strong>{l s='New order #%id%: %total%' sprintf=['%id%' => '1042', '%total%' => '89.00 €'] d='Modules.Pushimo.Admin'}</strong><span>{l s='%count% items' sprintf=['%count%' => 2] d='Modules.Pushimo.Admin'}</span></div></div></div></div></li>
      <li class="pu-live"><div><div><div class="pu-note"><svg aria-hidden="true"><use href="#pu-logo"/></svg><div><small><b>{$pushimo.shop_name|escape:'html':'UTF-8'}</b><time>{l s='now' d='Modules.Pushimo.Admin'}</time></small><strong>{l s='Low stock: %product%' sprintf=['%product%' => 'Mug'] d='Modules.Pushimo.Admin'}</strong><span>{l s='%count% left' sprintf=['%count%' => 3] d='Modules.Pushimo.Admin'}</span></div></div></div></div></li>
      <li class="pu-live"><div><div><div class="pu-note"><svg aria-hidden="true"><use href="#pu-logo"/></svg><div><small><b>{$pushimo.shop_name|escape:'html':'UTF-8'}</b><time>{l s='now' d='Modules.Pushimo.Admin'}</time></small><strong>{l s='New customer account' d='Modules.Pushimo.Admin'}</strong><span>{l s='A customer created an account in your shop.' d='Modules.Pushimo.Admin'}</span></div></div></div></div></li>
      <li class="pu-live"><div><div><div class="pu-note"><svg aria-hidden="true"><use href="#pu-logo"/></svg><div><small><b>{$pushimo.shop_name|escape:'html':'UTF-8'}</b><time>{l s='now' d='Modules.Pushimo.Admin'}</time></small><strong>{l s='New message about order #%id%' sprintf=['%id%' => '1038'] d='Modules.Pushimo.Admin'}</strong><span>{l s='Open Customer service in your back office to read it.' d='Modules.Pushimo.Admin'}</span></div></div></div></div></li>
      <li class="pu-live"><div><div><div class="pu-note"><svg aria-hidden="true"><use href="#pu-logo"/></svg><div><small><b>{$pushimo.shop_name|escape:'html':'UTF-8'}</b><time>{l s='now' d='Modules.Pushimo.Admin'}</time></small><strong>{l s='Refund on order #%id%: %total%' sprintf=['%id%' => '1031', '%total%' => '24.00 €'] d='Modules.Pushimo.Admin'}</strong><span>{l s='A full or partial refund is created.' d='Modules.Pushimo.Admin'}</span></div></div></div></div></li>
    </ul>
  </div>
</figure>
