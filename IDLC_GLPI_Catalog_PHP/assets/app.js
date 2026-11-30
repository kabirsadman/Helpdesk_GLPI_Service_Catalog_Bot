'use strict';
const data = window.CATALOG_DATA;
const rows = data.rows;
const $ = selector => document.querySelector(selector);
const escapeHTML = value => String(value ?? '').replace(/[&<>"']/g, s=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
const label = (value) => (value === null || value === undefined || value === '') ? 'Not specified' : String(value);
const isMapped = r => Boolean(String(r['GLPI SLA Profile'] || '').trim());
const unique = key => [...new Set(rows.map(r=>String(r[key]||'')).filter(Boolean))].sort((a,b)=>a.localeCompare(b));
const categoryCounts = rows.reduce((m,r)=>(m[r['Main Category']] = (m[r['Main Category']]||0)+1,m),{});
const categoryIcons = ['▦','▤','⌁','◇','☷','▣','▥','⬡'];
let currentView = 'overview';let currentRow = null;let filtered = rows.slice();let toastTimer;
function priorityTag(value){const p=String(value||'').trim();const style=!p?'unmapped':p.startsWith('SR')?'sr':/^P[1-4]$/.test(p)?p.toLowerCase():'unmapped';return `<span class="prio ${style}">${escapeHTML(p||'Pending')}</span>`}
function duration(value,unit){if(value===''||value===null||value===undefined)return 'Pending';return escapeHTML(value)+(unit==='min'?' min':' hrs')}
function showView(name){currentView=name;document.querySelectorAll('.view').forEach(v=>v.classList.toggle('hidden',v.id!==name+'View'));document.querySelectorAll('[data-view]').forEach(x=>x.classList.toggle('active',x.dataset.view===name));$('#breadcrumb').textContent=({overview:'Overview',catalog:'Service Catalog',tickets:'Demo Tickets'})[name]||'Overview';$('#sidebar').classList.remove('open');window.scrollTo({top:0,behavior:'instant'});if(name==='tickets')loadTickets();if(name==='catalog')renderCatalog();}
function init(){
 $('#navCount').textContent=rows.length;
 const cats=Object.keys(categoryCounts);
 $('#sideCategories').innerHTML=cats.map((c,i)=>`<button class="side-cat" data-category="${escapeHTML(c)}"><span class="mini-dot"></span>${escapeHTML(c)}</button>`).join('');
 $('#metrics').innerHTML=[['Catalog entries',rows.length,'Service rows','▦'],['Main categories',cats.length,'Business service areas','▣'],['Sub-categories',unique('Sub-category').length,'Organized service groups','⌘'],['Needs confirmation',rows.filter(r=>!isMapped(r)).length,'Unmapped SLA entries','!']].map(x=>`<div class="metric"><span class="metric-symbol">${x[3]}</span><div class="metric-label">${x[0]}</div><div class="metric-value">${x[1]}</div><div class="metric-desc">${x[2]}</div></div>`).join('');
 $('#categoryCards').innerHTML=cats.map((cat,i)=>`<button class="category-card" data-category="${escapeHTML(cat)}"><div class="cat-icon">${categoryIcons[i%categoryIcons.length]}</div><div class="cat-label">${escapeHTML(cat)}</div><div class="cat-meta"><span>${categoryCounts[cat]} catalog entries</span><span>Explore →</span></div></button>`).join('') + '<div class="helpdesk-launcher"><a class="btn btn-primary helpdesk-link" href="helpdesk/index.html"><span aria-hidden="true">💬</span> Helpdesk Bot</a></div>';
 populateSelect('#categoryFilter',cats);
 populateSelect('#typeFilter',unique('Ticket Type'));
 populateSelect('#priorityFilter',unique('SLA Tier / Priority'));
 $('#ticketService').innerHTML=rows.map(r=>`<option value="${r.id}">${escapeHTML(r['Main Category']+' — '+r['Service Item']+' (row '+r.excel_row+')')}</option>`).join('');
 document.querySelectorAll('[data-view]').forEach(el=>el.addEventListener('click',()=>showView(el.dataset.view)));
 document.querySelectorAll('[data-category]').forEach(el=>el.addEventListener('click',()=>{resetFilters();$('#categoryFilter').value=el.dataset.category;showView('catalog')}));
 $('#openCatalogBtn').addEventListener('click',()=>showView('catalog'));
 $('#viewAllBtn').addEventListener('click',()=>{resetFilters();showView('catalog')});
 ['#searchInput','#categoryFilter','#typeFilter','#priorityFilter','#mappingFilter'].forEach(q=>$(q).addEventListener(q==='#searchInput'?'input':'change',renderCatalog));
 $('#clearFilters').addEventListener('click',()=>{resetFilters();renderCatalog()});
 $('#exportCsv').addEventListener('click',exportCsv);
 $('#menuBtn').addEventListener('click',()=>$('#sidebar').classList.toggle('open'));
 $('#closeDrawer').addEventListener('click',closeDrawer);$('#drawerOverlay').addEventListener('click',closeDrawer);
 $('#newTicketBtn').addEventListener('click',()=>openTicket());
 $('#closeTicketModal').addEventListener('click',closeTicket);$('#cancelTicket').addEventListener('click',closeTicket);
 $('#ticketModal').addEventListener('click',e=>{if(e.target===$('#ticketModal'))closeTicket()});
 $('#ticketService').addEventListener('change',updateSelectedSla);
 $('#ticketForm').addEventListener('submit',submitTicket);
 document.addEventListener('keydown',e=>{if(e.key==='Escape'){closeDrawer();closeTicket();}});
 renderCatalog();updateSelectedSla();
}
function populateSelect(sel,values){$(sel).insertAdjacentHTML('beforeend',values.map(v=>`<option value="${escapeHTML(v)}">${escapeHTML(v)}</option>`).join(''))}
function resetFilters(){['#searchInput','#categoryFilter','#typeFilter','#priorityFilter','#mappingFilter'].forEach(s=>$(s).value='')}
function renderCatalog(){const q=$('#searchInput').value.trim().toLowerCase(),cat=$('#categoryFilter').value,type=$('#typeFilter').value,p=$('#priorityFilter').value,m=$('#mappingFilter').value;
 filtered=rows.filter(r=>(!cat||r['Main Category']===cat)&&(!type||r['Ticket Type']===type)&&(!p||String(r['SLA Tier / Priority'])===p)&&(!m||(m==='mapped'?isMapped(r):!isMapped(r)))&&(!q||Object.values(r).some(v=>String(v??'').toLowerCase().includes(q))));
 $('#resultCount').textContent=filtered.length+' '+(filtered.length===1?'service':'services');
 $('#catalogBody').innerHTML=filtered.map(r=>`<tr data-id="${r.id}" tabindex="0" aria-label="View ${escapeHTML(r['Service Item'])} details"><td><div class="item-name">${escapeHTML(r['Service Item'])}</div><div class="table-sub">Excel row ${r.excel_row}</div></td><td><div>${escapeHTML(r['Main Category'])}</div><div class="table-sub">${escapeHTML(r['Sub-category'])}</div></td><td>${escapeHTML(r['Ticket Type'])}</td><td>${escapeHTML(label(r['Service Criticality']))}</td><td>${priorityTag(r['SLA Tier / Priority'])}</td><td>${duration(r['Response / TTO (min)'],'min')}</td><td>${duration(r['Resolution / TTR (hrs)'],'hr')}</td><td>${escapeHTML(label(r['Support Hours']))}</td><td class="row-next">›</td></tr>`).join('');
 $('#emptyState').classList.toggle('hidden',filtered.length>0);
 document.querySelectorAll('#catalogBody tr').forEach(tr=>{let open=()=>showDetails(Number(tr.dataset.id));tr.addEventListener('click',open);tr.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();open()}})});
}
function showDetails(id){currentRow=rows.find(r=>r.id===id);if(!currentRow)return;const r=currentRow;$('#detailId').textContent='#'+String(r.id).padStart(3,'0');const field=(key)=>`<div class="detail-field"><span>${escapeHTML(key)}</span><strong>${escapeHTML(label(r[key]))}</strong></div>`;
 $('#detailContent').innerHTML=`<div class="detail-body"><div class="detail-head"><div class="eyebrow">${escapeHTML(r['Main Category'])}</div><h2>${escapeHTML(r['Service Item'])}</h2><p>${escapeHTML(r['Sub-category'])} · Original Excel row ${r.excel_row}</p><div class="detail-badges">${priorityTag(r['SLA Tier / Priority'])}<span class="prio">${escapeHTML(r['Ticket Type'])}</span></div></div>${!isMapped(r)?'<div class="review-notice">This entry has no confirmed SLA profile in the source workbook. Do not treat blank values as an approved SLA.</div>':''}<hr class="detail-divider"><section class="detail-section"><h3>Response commitments</h3><div class="sla-cards"><div class="sla-card"><span>First response / TTO</span><strong>${duration(r['Response / TTO (min)'],'min')}</strong></div><div class="sla-card"><span>Resolution / TTR</span><strong>${duration(r['Resolution / TTR (hrs)'],'hr')}</strong></div></div></section><hr class="detail-divider"><section class="detail-section"><h3>Classification & routing</h3><div class="detail-fields">${['Ticket Type','Service Criticality','Default Impact (1-3)','Default Urgency (1-3)','Request Class (SR1-SR4)','SLA Tier / Priority','Support Hours','Approval Required','GLPI SLA Profile'].map(field).join('')}</div></section><hr class="detail-divider"><section class="detail-section"><h3>Remarks / Escalation guidance</h3><div class="remark-box">${escapeHTML(label(r['Remarks / Escalation Guidance']))}</div></section><div class="detail-actions"><button class="btn btn-primary" id="detailCreate">+ Create demo ticket</button></div></div>`;
 $('#detailCreate').addEventListener('click',()=>{closeDrawer();openTicket(id)});$('#drawerOverlay').classList.remove('hidden');$('#detailDrawer').classList.remove('hidden');$('#closeDrawer').focus();
}
function closeDrawer(){$('#drawerOverlay').classList.add('hidden');$('#detailDrawer').classList.add('hidden');currentRow=null}
function openTicket(id){$('#ticketForm').reset();$('#formError').classList.add('hidden');if(id)$('#ticketService').value=String(id);updateSelectedSla();$('#ticketModal').classList.remove('hidden');$('#ticketService').focus()}
function closeTicket(){$('#ticketModal').classList.add('hidden')}
function updateSelectedSla(){const r=rows.find(r=>r.id===Number($('#ticketService').value));if(!r)return;$('#selectedSla').innerHTML=`<strong>Catalog SLA:</strong> ${priorityTag(r['SLA Tier / Priority'])} &nbsp; Response: <strong>${duration(r['Response / TTO (min)'],'min')}</strong> &nbsp; Resolution: <strong>${duration(r['Resolution / TTR (hrs)'],'hr')}</strong><br>Profile: ${escapeHTML(label(r['GLPI SLA Profile']))}${!isMapped(r)?'<br><strong>Pending approval / confirmation</strong>':''}`}
async function submitTicket(e){e.preventDefault();$('#formError').classList.add('hidden');const btn=$('#submitTicket');btn.disabled=true;btn.textContent='Creating...';try{const response=await fetch('?api=ticket',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':window.CSRF_TOKEN},body:JSON.stringify({catalog_id:Number($('#ticketService').value),requester:$('#ticketRequester').value,description:$('#ticketDescription').value})});const payload=await response.json();if(!response.ok)throw new Error(payload.error||'Unable to create demo ticket');closeTicket();showToast('Demo ticket '+payload.ticket.ticket_no+' created — not sent to GLPI');showView('tickets')}catch(err){$('#formError').textContent=err.message;$('#formError').classList.remove('hidden')}finally{btn.disabled=false;btn.textContent='Create demo ticket'}}
async function loadTickets(){try{const res=await fetch('?api=tickets');if(!res.ok)throw new Error('Unable to load demo tickets');const json=await res.json();const tickets=json.tickets||[];$('#ticketCount').textContent=tickets.length;$('#ticketsResult').textContent=tickets.length+' demo '+(tickets.length===1?'ticket':'tickets');$('#ticketsList').innerHTML=tickets.length?tickets.slice().reverse().map(t=>`<div class="demo-ticket"><div class="demo-ticket-top"><strong>${escapeHTML(t.ticket_no)} · ${escapeHTML(t.service_item)}</strong>${priorityTag(t.sla_priority)}</div><div class="demo-ticket-meta">${escapeHTML(t.main_category)} / ${escapeHTML(t.subcategory)} · ${escapeHTML(t.created_at)} · ${escapeHTML(t.status)}</div><p>${escapeHTML(t.description)}</p><div class="demo-ticket-meta">Requester: ${escapeHTML(t.requester||'Not specified')} · GLPI SLA: ${escapeHTML(label(t.sla_profile))}</div></div>`).join(''):'<div class="no-tickets">No demo tickets yet. Open a catalog service and select “Create demo ticket”.</div>'}catch(e){$('#ticketsList').innerHTML='<div class="no-tickets">Unable to load tickets. Ensure the site is running through PHP (not Live Server).</div>'}}
function showToast(message){$('#toast').textContent=message;$('#toast').classList.remove('hidden');clearTimeout(toastTimer);toastTimer=setTimeout(()=>$('#toast').classList.add('hidden'),4500)}
function exportCsv(){const headers=data.headers;const quoted=v=>'"'+String(v??'').replace(/"/g,'""')+'"';const csv='\ufeff'+[headers.map(quoted).join(','),...filtered.map(r=>headers.map(h=>quoted(r[h])).join(','))].join('\r\n');const blob=new Blob([csv],{type:'text/csv;charset=utf-8;'});const a=document.createElement('a');const url=URL.createObjectURL(blob);a.href=url;a.download='IDLC_Catalog_SLA_Filtered.csv';document.body.appendChild(a);a.click();a.remove();URL.revokeObjectURL(url)}
document.addEventListener('DOMContentLoaded',init);
