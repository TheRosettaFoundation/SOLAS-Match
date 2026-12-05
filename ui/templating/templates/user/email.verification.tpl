{include file="header.tpl"}

<h1 class="page-header">
    {Localisation::getTranslation('email_verification_email_verification')} <small>{Localisation::getTranslation('email_verification_0')}</small>
</h1>

<div class="container">
    {if isset($flash['error'])}
        <div class="alert alert-error">
            <p><strong>{Localisation::getTranslation('common_warning')} </strong>{TemplateHelper::uiCleanseHTMLKeepMarkup($flash['error'])}</p>
        </div>
    {/if}
</div>

<p>
    {Localisation::getTranslation('ff_welcome')}
    {Localisation::getTranslation('email_verification_2')}
</p>

<form method='post' action="{urlFor name="email-verification" options="uuid.$uuid"}">
    <input type="submit" name="verify" class="btn btn-success" value="{Localisation::getTranslation('email_verification_finish_registration')}" />
    {if isset($sesskey)}<input type="hidden" name="sesskey" value="{$sesskey}" />{/if}
</form>

{include file="footer.tpl"}
