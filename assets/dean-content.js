const content=document.getElementById('dean-content');
if(content){let observer;
 const prepare=()=>{
  const doc=content.contentDocument;if(!doc)return;
  const url=new URL(content.contentWindow.location.href);
  if(url.origin!==location.origin)return;
  if(!url.pathname.startsWith('/bmu/management/')&&!url.pathname.startsWith('/bmu/kalanlar/')){location.assign(url.href);return;}
  observer?.disconnect();
  // Keep the sidebar selection aligned with the page loaded inside the workspace.
  let selected=null;
  if(url.pathname.endsWith('/settings.php')){
   selected=({rules:'settings',optical:'optical',audit:'audit',errors:'errors'})[url.searchParams.get('tab')||'rules'];
   const duplicateTabs=doc.querySelector('.academic-tabs');if(duplicateTabs)duplicateTabs.style.setProperty("display","none","important");
  }
  else if(url.pathname.endsWith('/teachers.php'))selected='teachers';
  else if(url.pathname.endsWith('/management/')||url.pathname.endsWith('/management/index.php'))selected='management';
  if(selected)document.querySelectorAll('.dean-sidebar nav a').forEach(link=>{
   if(new URL(link.href).searchParams.get('view')===selected)link.setAttribute('aria-current','page');
   else link.removeAttribute('aria-current');
  });
  const style=doc.createElement('style');style.textContent=`html,body{margin:0!important;padding:0!important;height:auto!important;min-height:0!important;background:#fff!important;overflow:hidden!important}body{display:flow-root!important}main{display:flow-root!important;box-sizing:border-box!important;min-width:0!important}.panel,.report-scroll,.filters,.report-filters,.admin-grid,.academic-content{min-width:0;max-width:100%;box-sizing:border-box}.report-scroll{overflow-x:auto}.panel{overflow-wrap:anywhere}body>header,body>footer{display:none!important}main{max-width:none!important;width:100%!important;margin:0!important;padding:0!important;min-height:0!important}main>.panel{border:0!important;border-radius:0!important;box-shadow:none!important;padding:0!important}main>nav{display:none!important}main>nav a{font-size:12px}.admin-grid section{border-radius:10px}h1{font-size:24px}a{overflow-wrap:anywhere}`;doc.head.appendChild(style);
  const main=doc.querySelector('main')||doc.body;
  let queued=false;const resize=()=>{if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;const height=Math.max(440,Math.ceil(main.getBoundingClientRect().height),main.scrollHeight)+24;if(Math.abs(content.getBoundingClientRect().height-height)>1)content.style.height=height+'px';});};doc.fonts?.ready.then(resize);
  observer=new ResizeObserver(resize);observer.observe(main);resize();content.classList.add('ready');
 };
 content.addEventListener('load',prepare);
 if(content.contentDocument?.readyState==='complete')prepare();
}
