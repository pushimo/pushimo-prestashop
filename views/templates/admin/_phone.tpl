{* Top of a phone with example notifications. *}
<figure class="pu-phone" aria-label="{l s='Example notifications on a phone' d='Modules.Pushimo.Admin'}">
  <div class="pu-phone__screen">
    <span class="pu-phone__island"></span>
    <span class="pu-phone__time">9:41</span>
    <ul>
      <li><svg aria-hidden="true"><use href="#pu-logo"/></svg><div><small>{$pushimo.shop_name|escape:'html':'UTF-8'}</small><strong>{l s='New order #%id%: %total%' sprintf=['%id%' => '1042', '%total%' => '89.00 €'] d='Modules.Pushimo.Admin'}</strong><span>{l s='%count% items' sprintf=['%count%' => 2] d='Modules.Pushimo.Admin'}</span></div></li>
      <li><svg aria-hidden="true"><use href="#pu-logo"/></svg><div><small>{$pushimo.shop_name|escape:'html':'UTF-8'}</small><strong>{l s='Low stock: %product%' sprintf=['%product%' => 'Mug'] d='Modules.Pushimo.Admin'}</strong><span>{l s='%count% left' sprintf=['%count%' => 3] d='Modules.Pushimo.Admin'}</span></div></li>
      <li><svg aria-hidden="true"><use href="#pu-logo"/></svg><div><small>{$pushimo.shop_name|escape:'html':'UTF-8'}</small><strong>{l s='New customer account' d='Modules.Pushimo.Admin'}</strong><span>{l s='A customer created an account in your shop.' d='Modules.Pushimo.Admin'}</span></div></li>
    </ul>
  </div>
</figure>
