const accountFilter=document.querySelector('.account-filter');
if(accountFilter){
 accountFilter.querySelectorAll('input[name="role"]').forEach(input=>input.addEventListener('change',()=>input.form.requestSubmit()));
 document.addEventListener('click',event=>{if(!accountFilter.contains(event.target))accountFilter.open=false;});
 accountFilter.addEventListener('keydown',event=>{if(event.key==='Escape'){accountFilter.open=false;accountFilter.querySelector('summary').focus();}});
}
