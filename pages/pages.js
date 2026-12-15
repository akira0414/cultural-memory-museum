'use strict';
(async()=>{
 const file=location.pathname.split('/').pop()||'index.html';
 const prefix=file.match(/^(en|ja)-/)?.[0]||'';
 const path=file.slice(prefix.length),params=new URLSearchParams(location.search);
 document.querySelectorAll('[data-nav]').forEach(a=>{const active=a.dataset.nav===(path==='index.html'?'home':path==='collections.html'||path.startsWith('collection-')?'search':path==='about.html'?'about':'');a.classList.toggle('active',active);if(active)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current');});
 // Detail return links keep the last public search, without storing any member information.
 if(path.startsWith('collection-')){
   try{const previous=sessionStorage.getItem('museum-pages-search');if(previous&&/^collections\.html(?:\?|$)/.test(previous)){const back=document.querySelector('.detail-title a');if(back)back.href=prefix+previous+'#search-results';}}catch{}
 }
 if(!['index.html','collections.html'].includes(path))return;
 if(path==='collections.html'){
   document.querySelectorAll('.catalog-types a').forEach(link=>{const type=new URL(link.href).searchParams.get('type')||'';const query=new URLSearchParams(params);query.set('type',type);query.delete('page');link.href=prefix+'collections.html?'+query+'#search-results';if(type===(params.get('type')||''))link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');});
   document.querySelectorAll('.archive-timeline a').forEach(link=>{const era=new URL(link.href).searchParams.get('era')||'';const query=new URLSearchParams(params);query.set('era',era);['yearFrom','yearTo','page'].forEach(key=>query.delete(key));link.href=prefix+'collections.html?'+query+'#search-results';const active=era===(params.get('era')||'')&&!params.get('yearFrom')&&!params.get('yearTo');if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');});
 }
 try{
 const response=await fetch('demo-data.json');if(!response.ok)throw Error('data');const records=await response.json();
 const result=document.getElementById('result-cards')||document.querySelector('#featured-collections .cards');if(!result)return;
 const cards=[...result.querySelectorAll('.card')].map((card,index)=>({card,item:records[index]}));
 let found=cards.filter(({item})=>{
   const text=Object.values(item).join(' ').toLocaleLowerCase();
   const words=(params.get('q')||'').trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
   const type=params.get('type'),place=params.get('place'),era=Number(params.get('era')||0);
   const from=Number(params.get('yearFrom')||(era||0)),to=Number(params.get('yearTo')||(era?era+9:9999));
   return words.every(word=>text.includes(word))&&(!type||item.type===type)&&(!place||item.place===place)&&item.year>=from&&item.year<=to;
 });
 const sort=params.get('sort');if(sort==='year-asc')found.sort((a,b)=>a.item.year-b.item.year);if(sort==='year-desc')found.sort((a,b)=>b.item.year-a.item.year);if(sort==='title')found.sort((a,b)=>a.item.title.localeCompare(b.item.title,'zh-Hant'));
 result.replaceChildren(...found.map(x=>x.card));
 if(!found.length){const empty=document.createElement('div');empty.className='pages-empty';const title=document.createElement('h2');title.textContent=translate('search.empty');const p=document.createElement('p');p.textContent=translate('search.empty_hint');const link=document.createElement('a');link.href=prefix+'collections.html';link.textContent=translate('search.clear');empty.append(title,p,link);result.append(empty);}
 const count=document.querySelector('#result-count strong');if(count)count.textContent=String(found.length);
 document.querySelectorAll('form[action$="collections.html"] input,form[action$="collections.html"] select').forEach(el=>{if(params.has(el.name)){if(el.type==='radio')el.checked=el.value===params.get(el.name);else el.value=params.get(el.name);}});
 if(path==='collections.html'){
   const types = new Map([...document.querySelectorAll('.filter-types input')].map(input => [input.value, input.closest('label').textContent.trim()]));
   const labels={q:translate('collection.keywords'),type:translate('search.type'),place:translate('collection.location'),era:translate('collection.period'),yearFrom:translate('search.from'),yearTo:translate('search.to')};const chips=document.createElement('div');chips.className='pages-chips';
   for(const [key,label]of Object.entries(labels)){if(params.get(key)){const value=key==='type'?(types.get(params.get(key)) || params.get(key)):params.get(key);const chip=document.createElement('a');const query=new URLSearchParams(params);query.delete(key);query.delete('page');chip.href=prefix+'collections.html?'+query+'#search-results';chip.textContent=label+'：'+value+' ×';chip.setAttribute('aria-label',translate('search.remove')+label+'：'+value);chips.append(chip);}}
   result.before(chips);try{sessionStorage.setItem('museum-pages-search','collections.html'+location.search);}catch{}
 }
 if(path==='index.html')document.querySelectorAll('.type-tab').forEach(a=>{const active=(new URL(a.href).searchParams.get('type')||'')===(params.get('type')||'');a.classList.toggle('active',active);if(active)a.setAttribute('aria-current','true');else a.removeAttribute('aria-current');});
 }catch(error){const target=document.getElementById('result-cards');if(target){const notice=document.createElement('p');notice.className='pages-error';notice.textContent=translate('search.load_error');target.before(notice);}}
})();
