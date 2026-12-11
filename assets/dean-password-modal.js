const editor=document.getElementById('password-editor');
if(editor){
 editor.showModal();
 const close=()=>editor.close();
 editor.querySelector('.close-editor').addEventListener('click',close);
 editor.addEventListener('click',event=>{const rect=editor.getBoundingClientRect();if(event.target===editor&&(event.clientX<rect.left||event.clientX>rect.right||event.clientY<rect.top||event.clientY>rect.bottom))close();});
 editor.addEventListener('close',()=>{const url=new URL(location.href);url.searchParams.delete('user');url.hash='';history.replaceState(null,'',url.pathname+url.search);document.querySelector('.active-user .select-account')?.focus();});
}
