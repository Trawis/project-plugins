<?php
declare(strict_types=1);
// Include in host's CSRF-protected form with trusted $available module IDs.
?>
<?php if(in_array('smtp',$available,true)): ?>
<fieldset class="seed-module"><legend>SMTP</legend>
<label class="seed-check"><input type="checkbox" name="smtp_enabled" value="1"> Konfiguriraj SMTP</label>
<div class="seed-smtp-fields">
<label>Poslužitelj<input name="smtp_host"></label>
<label>Priključak<input name="smtp_port" type="number" min="1" max="65535" value="587"></label>
<label>Enkripcija<select name="smtp_encryption"><option value="tls">STARTTLS</option><option value="ssl">TLS</option></select></label>
<label>Korisničko ime<input name="smtp_username"></label>
<label>Lozinka<input name="smtp_password" type="password" autocomplete="new-password"></label>
<label>Adresa pošiljatelja<input name="mail_from" type="email"></label>
</div></fieldset>
<?php endif; ?>
<?php if(in_array('pwa',$available,true)): ?>
<fieldset class="seed-module"><legend>Dodatne funkcionalnosti</legend>
<label class="seed-check"><input type="checkbox" name="pwa_enabled" value="1"> PWA</label>
<?php if(in_array('web-push',$available,true)): ?>
<label class="seed-check"><input type="checkbox" name="push_enabled" value="1"> Push obavijesti</label>
<?php endif; ?></fieldset>
<?php endif; ?>
