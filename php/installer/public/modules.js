document.addEventListener('DOMContentLoaded',()=>{
    const smtp=document.querySelector('[name=smtp_enabled]'),fields=document.querySelector('.seed-smtp-fields'),pwa=document.querySelector('[name=pwa_enabled]'),push=document.querySelector('[name=push_enabled]');
    function sync(){
        if(smtp&&fields){fields.hidden=!smtp.checked;for(const field of fields.querySelectorAll('input,select')){field.disabled=!smtp.checked;field.required=smtp.checked;}}
        if(pwa&&push){push.disabled=!pwa.checked;if(!pwa.checked)push.checked=false;}
    }
    smtp?.addEventListener('change',sync);pwa?.addEventListener('change',sync);sync();
});
