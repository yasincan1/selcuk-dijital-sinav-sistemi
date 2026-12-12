const reportData=JSON.parse(document.getElementById('dashboard-records').textContent);
document.getElementById('dashboard-student').addEventListener('change',event=>{
  const area=document.getElementById('dashboard-student-detail');
  area.replaceChildren();
  if(event.target.value===''){
    area.textContent='Soru cevaplarını ve puanları incelemek için öğrenci seç.';
    return;
  }
  const record=reportData.records[Number(event.target.value)];
  const heading=document.createElement('p');
  heading.textContent=`Ham puan: ${record.base_score??record.score} · Bonus: ${record.bonus_points??0} · Toplam: ${record.score}`;
  area.append(heading);
  if(!Array.isArray(record.points)){
    const note=document.createElement('p');
    note.textContent='Bu öğrenci için yalnız toplam not kaydedildi; soru bazlı puan bulunmuyor.';
    area.append(note);
    return;
  }
  const grid=document.createElement('div');
  grid.className='student-question-grid';
  reportData.questions.forEach((q,i)=>{
    const cell=document.createElement('div');
    cell.className=record.points[i]>=q.max?'student-correct':(record.points[i]>0?'student-partial':'student-wrong');
    cell.textContent=q.kind==='test'?`S${q.number}: ${record.answers?.[i]||'Boş'}`:`S${q.number}: ${record.points[i]} / ${q.max}`;
    cell.title=q.cancelled?'İptal soru':(record.points[i]>=q.max?'Doğru':(record.points[i]>0?'Kısmi puan':'Yanlış veya boş'));
    grid.append(cell);
  });
  area.append(grid);
});

const sampleDetail=document.getElementById('sample-paper-detail');
document.querySelectorAll('[data-sample-index]').forEach(button=>button.addEventListener('click',()=>{
  const wasOpen=button.getAttribute('aria-expanded')==='true';
  document.querySelectorAll('[data-sample-index]').forEach(item=>{
    item.setAttribute('aria-expanded','false');
    item.textContent='Cevap kâğıdını incele';
  });
  if(wasOpen){sampleDetail.hidden=true;sampleDetail.replaceChildren();return;}
  const studentSelect=document.getElementById('dashboard-student');
  studentSelect.value=button.dataset.sampleIndex;
  studentSelect.dispatchEvent(new Event('change'));
  const heading=document.createElement('div');
  heading.className='sample-paper-detail-header';
  const label=document.createElement('strong');
  label.textContent=button.closest('article').querySelector('span').textContent+' · örnek cevaplar';
  heading.append(label);
  const answers=document.getElementById('dashboard-student-detail').cloneNode(true);
  answers.removeAttribute('id');
  sampleDetail.replaceChildren(heading,answers);
  sampleDetail.hidden=false;
  button.setAttribute('aria-expanded','true');
  button.textContent='Cevap kâğıdını gizle';
}));
