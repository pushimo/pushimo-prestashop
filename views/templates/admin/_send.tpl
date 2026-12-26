{* "Send a push": sent by ajaxSend. The phone on the right shows the text while it is written; nothing leaves the page before. *}
<p class="pu-intro">{l s='Write a notification and send it right now. It counts as one of your notifications.' d='Modules.Pushimo.Admin'}</p>
<div class="pu-cols">
  <div class="pu-main">
    <div class="pu-result" data-pu-result role="status" aria-live="polite" hidden>
      <span class="pu-result__icon"><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg><svg class="pu-i" aria-hidden="true"><use href="#pu-alert"/></svg></span>
      <div><strong data-pu-result-title data-ok="{l s='Queued' d='Modules.Pushimo.Admin'}" data-bad="{l s='Failed: not sent' d='Modules.Pushimo.Admin'}"></strong><p data-pu-result-text data-kept="{l s='Your text is kept below.' d='Modules.Pushimo.Admin'}"></p></div>
      <a class="pu-btn pu-btn--ghost" data-pu-result-plans href="{$pushimo.links.pricing|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer" hidden><span>{l s='See plans' d='Modules.Pushimo.Admin'}</span></a>
    </div>

    <form class="pu-card pu-send" data-pu-form="send">
      <input type="hidden" name="push_id" value="{$pushimo.push.id|escape:'html':'UTF-8'}">
      <div class="pu-two">
        <div class="pu-field">
          <label for="pu-push-source">{l s='Source' d='Modules.Pushimo.Admin'} <em class="pu-req">*</em></label>
          <input type="text" id="pu-push-source" name="push_source" class="pu-input" maxlength="{$pushimo.push.max.source|intval}" value="{$pushimo.push.source|escape:'html':'UTF-8'}" autocomplete="off" aria-describedby="pu-hint-source" required>
          <p class="pu-help" id="pu-hint-source">{l s='Groups your pushes in the app. Your last one is remembered.' d='Modules.Pushimo.Admin'}</p>
        </div>
        <div class="pu-field">
          <label for="pu-push-priority">{l s='Priority' d='Modules.Pushimo.Admin'}</label>
          <select id="pu-push-priority" name="push_priority" class="pu-input" aria-describedby="pu-hint-priority">
            <option value="low">{l s='Low' d='Modules.Pushimo.Admin'}</option>
            <option value="normal" selected>{l s='Normal' d='Modules.Pushimo.Admin'}</option>
            <option value="high">{l s='High' d='Modules.Pushimo.Admin'}</option>
          </select>
          <p class="pu-help" id="pu-hint-priority">{l s='High stands out on the phone.' d='Modules.Pushimo.Admin'}</p>
        </div>
      </div>
        <div class="pu-field">
          <label for="pu-push-title">{l s='Title' d='Modules.Pushimo.Admin'} <em class="pu-req">*</em></label>
          <input type="text" id="pu-push-title" name="push_title" class="pu-input" maxlength="{$pushimo.push.max.title|intval}" value="" autocomplete="off" aria-describedby="pu-hint-title" required>
          <p class="pu-help" id="pu-hint-title">{l s='The bold first line.' d='Modules.Pushimo.Admin'}</p>
        </div>
        <div class="pu-field">
          <label for="pu-push-message">{l s='Message' d='Modules.Pushimo.Admin'}</label>
          <textarea id="pu-push-message" name="push_message" class="pu-input" rows="4" maxlength="{$pushimo.push.max.message|intval}" aria-describedby="pu-hint-message"></textarea>
          <p class="pu-help" id="pu-hint-message">{l s='The details, under the title.' d='Modules.Pushimo.Admin'}</p>
        </div>
      <div class="pu-two">
        <div class="pu-field">
          <label for="pu-push-url">{l s='Link' d='Modules.Pushimo.Admin'}</label>
          <input type="url" id="pu-push-url" name="push_url" class="pu-input" maxlength="{$pushimo.push.max.url|intval}" value="" autocomplete="off" aria-describedby="pu-hint-url" placeholder="https://">
          <p class="pu-help" id="pu-hint-url">{l s='Opens when you tap the push.' d='Modules.Pushimo.Admin'}</p>
        </div>
        <div class="pu-field">
          <label for="pu-push-image_url">{l s='Image link' d='Modules.Pushimo.Admin'}</label>
          <input type="url" id="pu-push-image_url" name="push_image_url" class="pu-input" maxlength="{$pushimo.push.max.image_url|intval}" value="" autocomplete="off" aria-describedby="pu-hint-image_url" placeholder="https://">
          <p class="pu-help" id="pu-hint-image_url">{l s='A picture shown inside the push.' d='Modules.Pushimo.Admin'}</p>
        </div>
      </div>
      <fieldset class="pu-field">
        <legend>{l s='Send to' d='Modules.Pushimo.Admin'}</legend>
        <div class="pu-chips" data-pu-to>
          <label class="pu-chip"><input type="checkbox" data-all checked><span><svg class="pu-i" aria-hidden="true"><use href="#pu-devices"/></svg>{l s='All phones' d='Modules.Pushimo.Admin'}</span></label>
          {foreach from=$pushimo.push.phones item=phone}
            <label class="pu-chip"><input type="checkbox" name="push_devices[]" value="{$phone.id|escape:'html':'UTF-8'}"><span><svg class="pu-i" aria-hidden="true"><use href="#pu-phone"/></svg>{$phone.name|escape:'html':'UTF-8'}</span></label>
          {/foreach}
        </div>
        <p class="pu-help">{if $pushimo.push.phones}{l s='It also appears in Pushimo Desktop.' d='Modules.Pushimo.Admin'}{else}{l s='No phone is linked yet.' d='Modules.Pushimo.Admin'} <a href="{$pushimo.links.app|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Link a phone' d='Modules.Pushimo.Admin'}</a>{/if}</p>
      </fieldset>
      <div class="pu-send__foot">
        <button type="submit" class="pu-btn pu-btn--primary"{if !$pushimo.can_edit} disabled{/if}><svg class="pu-i" aria-hidden="true"><use href="#pu-send"/></svg><span>{l s='Send push' d='Modules.Pushimo.Admin'}</span></button>
        <button type="submit" class="pu-btn pu-btn--ghost" data-pu-todo{if !$pushimo.can_edit} disabled{/if}><svg class="pu-i" aria-hidden="true"><use href="#pu-todo"/></svg><span>{l s='Send as TODO' d='Modules.Pushimo.Admin'}</span></button>
        <p class="pu-help"><em class="pu-req">*</em> {l s='Required' d='Modules.Pushimo.Admin'}</p>
      </div>
    </form>

    <section class="pu-card pu-todo">
      <div>
        <h3>{l s='What is "Send as TODO"?' d='Modules.Pushimo.Admin'}</h3>
        <p>{l s='It sends the push with the source TODO. On your phone and desktop it becomes a task that stays on top until you complete it.' d='Modules.Pushimo.Admin'}</p>
        <ol>
          <li><i>1</i>{l s='Write a title, then click Send as TODO' d='Modules.Pushimo.Admin'}</li>
          <li><i>2</i>{l s='It lands in TODO, always the first source' d='Modules.Pushimo.Admin'}</li>
          <li><i>3</i>{l s='Tick it when it\'s done' d='Modules.Pushimo.Admin'}</li>
        </ol>
      </div>
      <div class="pu-tasks" aria-hidden="true"><div class="pu-tasks__island"></div><div class="pu-tasks__head"><span><svg class="pu-i" aria-hidden="true"><use href="#pu-todo"/></svg></span>TODO<small>2</small></div><div><div class="pu-tasks__row"><i></i>{l s='Call the supplier' d='Modules.Pushimo.Admin'}</div><div class="pu-tasks__row"><i></i>{l s='Reply to Sarah about her refund' d='Modules.Pushimo.Admin'}</div><div class="pu-tasks__row is-done"><i><svg class="pu-i" aria-hidden="true"><use href="#pu-check"/></svg></i>{l s='Send the logo to the printer' d='Modules.Pushimo.Admin'}</div></div></div>
    </section>
  </div>

  <div class="pu-card pu-card--phone">
    <figure class="pu-phone pu-phone--preview" aria-label="{l s='A phone lock screen showing your push while you write it.' d='Modules.Pushimo.Admin'}">
      <div class="pu-phone__screen">
        <span class="pu-phone__island"></span>
        <span class="pu-phone__time">9:41</span>
        <ul data-pu-preview><li><div class="pu-note"><svg aria-hidden="true"><use href="#pu-logo"/></svg><div><small><b data-pu-out="source" data-empty="{$pushimo.shop_name|escape:'html':'UTF-8'}">{$pushimo.push.source|escape:'html':'UTF-8'}</b><time>{l s='now' d='Modules.Pushimo.Admin'}</time></small><strong data-pu-out="title" data-empty="{l s='Your title' d='Modules.Pushimo.Admin'}">{l s='Your title' d='Modules.Pushimo.Admin'}</strong><span data-pu-out="message" data-empty="{l s='Your message' d='Modules.Pushimo.Admin'}">{l s='Your message' d='Modules.Pushimo.Admin'}</span></div></div></li></ul>
      </div>
      <figcaption>{l s='How it looks on your phone' d='Modules.Pushimo.Admin'}</figcaption>
    </figure>
  </div>
</div>
