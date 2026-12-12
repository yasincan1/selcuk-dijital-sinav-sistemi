(()=>{
 const switcher=document.querySelector('.entry-mapping-switch');if(!switcher)return;
 const radios=[...switcher.querySelectorAll('input[name="entry_mapping_mode"]')],panels=[...document.querySelectorAll('[data-entry-mode-panel]')],key='written-outcome-mode-'+switcher.dataset.entryExam;
 const setMode=mode=>{if(!['api','manual'].includes(mode))mode='api';radios.forEach(radio=>radio.checked=radio.value===mode);panels.forEach(panel=>panel.hidden=panel.dataset.entryModePanel!==mode);try{sessionStorage.setItem(key,mode)}catch{}};
 let initial='api';try{initial=sessionStorage.getItem(key)||'api'}catch{}setMode(initial);
 radios.forEach(radio=>radio.addEventListener('change',()=>{if(radio.checked)setMode(radio.value)}));
 document.querySelectorAll('form').forEach(form=>{
  if(form.querySelector('input[name="action"]')?.value!=='ai')return;
  let busy=false;
  form.addEventListener('submit',event=>{
   if(event.defaultPrevented)return;
   if(busy){event.preventDefault();return;}
   busy=true;
   const button=form.querySelector('button[type="submit"],button:not([type])');
   if(button){button.disabled=true;button.setAttribute('aria-busy','true');button.classList.add('entry-loading');button.textContent='Sorular eşleştiriliyor…';}
   const status=document.createElement('p');status.className='entry-loading-status';status.setAttribute('role','status');status.textContent='Sınav kâğıdı inceleniyor. Bu işlem biraz sürebilir; sayfayı açık tut.';form.append(status);
  });
 });
 document.querySelectorAll('.written-matrix-form').forEach(form=>{
  const boxes=[...form.querySelectorAll('.entry-outcome-matrix input[type=checkbox]')],count=form.querySelector('.entry-matrix-count'),message=form.querySelector('.entry-matrix-validation'),confirm=form.querySelector('[name=confirm]'),total=Number(count.dataset.total);
  const selected=()=>new Set(boxes.filter(box=>box.checked).map(box=>Number(box.name.match(/\]\[(\d+)\]$/)?.[1])));
  const update=()=>{count.textContent=`${selected().size} / ${total} soru eşleştirildi`;if(message)message.hidden=true};
  form.addEventListener('change',update);
  form.addEventListener('submit',event=>{const chosen=selected(),missing=Array.from({length:total},(_,i)=>i+1).find(number=>!chosen.has(number));if(missing){event.preventDefault();message.textContent=`Soru ${missing} için en az bir çıktı seç.`;message.hidden=false;boxes.find(box=>box.name.endsWith(`][${missing}]`))?.focus();return}if(!confirm.checked){event.preventDefault();message.textContent='Eşleştirmeleri kontrol ettiğini onayla.';message.hidden=false;confirm.focus()}});
  update();
 });
})();
