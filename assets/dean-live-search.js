const searchForm=document.querySelector('.search-form');
if(searchForm){
 const input=searchForm.querySelector('#q');let timer,controller,version=0;
 const message=document.createElement('p');message.className='live-search-status';message.setAttribute('role','status');message.setAttribute('aria-live','polite');searchForm.after(message);
 async function search(){
  const id=++version;controller?.abort();controller=new AbortController();const url=new URL(searchForm.action||location.href);url.search='';url.hash='';new FormData(searchForm).forEach((value,key)=>url.searchParams.set(key,value));
  message.textContent='Aranıyor…';document.querySelector('.user-list')?.setAttribute('aria-busy','true');
  try{const response=await fetch(url,{signal:controller.signal,credentials:'same-origin'});if(!response.ok)throw new Error('Arama tamamlanamadı.');const doc=new DOMParser().parseFromString(await response.text(),'text/html');if(id!==version)return;const list=doc.querySelector('.user-list');if(!list){location.assign(response.url);return;}
   document.querySelector('.user-list').replaceWith(list);const count=doc.querySelector('.list-heading>span');if(count)document.querySelector('.list-heading>span').replaceWith(count);history.replaceState(null,'',url.pathname+url.search);const role=searchForm.querySelector('input[name="role"]:checked')?.value;searchForm.querySelector('.account-filter summary')?.classList.toggle('filter-active',!!role);message.textContent=count?.textContent||'Sonuçlar güncellendi.';
  }catch(error){if(error.name!=='AbortError'&&id===version)message.textContent='Arama yapılamadı. Tekrar yazabilir veya Ara düğmesini kullanabilirsin.';}finally{if(id===version)document.querySelector('.user-list')?.removeAttribute('aria-busy');}
 }
 input.addEventListener('input',event=>{clearTimeout(timer);controller?.abort();version++;if(!event.isComposing)timer=setTimeout(search,250);});
 searchForm.addEventListener('submit',event=>{event.preventDefault();clearTimeout(timer);searchForm.querySelector('.account-filter').open=false;search();});
}
