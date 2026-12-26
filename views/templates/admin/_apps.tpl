{* Two more places to use Pushimo. The pictures are still, drawn with HTML and CSS. *}
<div class="pu-apps">
  <section class="pu-card pu-app">
    <div class="pu-app__visual">
      <div class="pu-mac" aria-hidden="true"><div class="pu-mac__lid"><div class="pu-mac__screen"><span class="pu-mac__notch"></span>
        <div class="pu-mac__bar"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
        <div class="pu-mac__win"><div class="pu-mac__top"><i></i><i></i><i></i></div><div class="pu-mac__code"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div></div>
        <div class="pu-mac__toast"><svg focusable="false"><use href="#pu-logo"/></svg><span><small>{$pushimo.shop_name|escape:'html':'UTF-8'}</small><b>{l s='New order #%id%: %total%' sprintf=['%id%' => '1042', '%total%' => '89.00 €'] d='Modules.Pushimo.Admin'}</b><span>{l s='%count% items' sprintf=['%count%' => 2] d='Modules.Pushimo.Admin'}</span></span></div>
        <div class="pu-mac__dock"><span><svg focusable="false"><use href="#pu-app-files"/></svg></span><span><svg focusable="false"><use href="#pu-app-web"/></svg></span><span><svg focusable="false"><use href="#pu-app-mail"/></svg></span><span><svg focusable="false"><use href="#pu-app-chat"/></svg></span><span><svg focusable="false"><use href="#pu-app-code"/></svg></span><span><svg focusable="false"><use href="#pu-app-cal"/></svg></span><span><svg focusable="false"><use href="#pu-app-music"/></svg></span><span><svg focusable="false"><use href="#pu-app-term"/></svg></span><span><svg focusable="false"><use href="#pu-logo"/></svg><b>1</b></span></div>
      </div></div><div class="pu-mac__base"></div></div>
    </div>
    <div class="pu-app__text">
      <h3>{l s='Add Pushimo to your desktop' d='Modules.Pushimo.Admin'}</h3>
      <p>{l s='See your alerts in the corner of your screen, on Mac and Windows.' d='Modules.Pushimo.Admin'}</p>
      <a class="pu-btn pu-btn--ghost" href="{$pushimo.links.desktop|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer"><span>{l s='Get the desktop app' d='Modules.Pushimo.Admin'}</span><svg class="pu-i" aria-hidden="true"><use href="#pu-external"/></svg></a>
    </div>
  </section>
  <section class="pu-card pu-app">
    <div class="pu-app__visual">
      <div class="pu-browser" aria-hidden="true"><div class="pu-browser__tabs"><i></i><i></i><i></i><b></b></div>
        <div class="pu-browser__bar"><i></i><i></i><b></b><span><svg focusable="false"><use href="#pu-logo"/></svg></span><i></i></div>
        <div class="pu-browser__page"><i></i><i></i><i></i><i></i><i></i></div>
        <div class="pu-browser__pop"><span><svg focusable="false"><use href="#pu-logo"/></svg>Pushimo</span><span>{l s='Call the supplier' d='Modules.Pushimo.Admin'}</span><span>{l s='Ask about the late delivery' d='Modules.Pushimo.Admin'}</span><span>{l s='Send push' d='Modules.Pushimo.Admin'}</span></div>
      </div>
    </div>
    <div class="pu-app__text">
      <h3>{l s='Add Pushimo to Chrome' d='Modules.Pushimo.Admin'}</h3>
      <p>{l s='Send a page, a link or a note to your phone in one click. Also works in Brave and Edge.' d='Modules.Pushimo.Admin'}</p>
      <a class="pu-btn pu-btn--ghost" href="{$pushimo.links.chrome|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer"><span>{l s='Get the extension' d='Modules.Pushimo.Admin'}</span><svg class="pu-i" aria-hidden="true"><use href="#pu-external"/></svg></a>
    </div>
  </section>
</div>
