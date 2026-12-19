const $=s=>document.querySelector(s), app=$('#app'), modal=$('#modal')
let db={}, page='home', search='', filter='', timer
const titles={home:'Overview',leads:'Leads',customers:'Customers',loans:'Applications',docs:'Documents',tasks:'Follow-ups',emis:'EMI schedule',payments:'Payments',reports:'Reports',staff:'Employees',history:'Activity log'}
const singular={leads:'lead',customers:'customer',loans:'application',docs:'document',tasks:'follow-up',staff:'employee'}
const paths={
 home:'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
 leads:'M3 4h18l-7 9v6l-4 2v-8z',
 customers:'M15 21v-2a6 6 0 0 0-12 0v2 M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M17 4q6 3 0 7 M18 15q4 1 3 6',
 loans:'M5 2h10l5 5v15H5z M14 2v6h6 M9 12h7 M9 16h5',
 docs:'M2 6h8l2 2h10v12H2z M3 6V4h7l2 2',
 tasks:'M3 5h18v16H3z M7 3v4 M17 3v4 M3 10h18 M9 15l2 2 4-4',
 emis:'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0 M12 6v6l4 2',
 payments:'M2 5h20v14H2z M2 10h20 M6 15h4',
 reports:'M4 20V9 M11 20V4 M18 20v-7 M2 20h20',
 staff:'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M4 21a8 7 0 0 1 16 0',
 history:'M3 11a9 9 0 1 1 2 7 M3 5v6h6 M12 7v5l3 2',
 logout:'M10 4H4v16h6 M9 12h12l-4-4 M21 12l-4 4',
 bell:'M4 17h16l-2-4V9a6 6 0 0 0-12 0v4z M10 20q2 3 4 0'}
const icon=k=>'<svg viewBox="0 0 24 24"><path d="'+paths[k]+'"/></svg>'
let brand='<div class="brand"><i></i>Finora</div>'
const esc=x=>String(x??'').replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';')
const cash=x=>'₹'+(Number(x)/100).toLocaleString('en-IN',{maximumFractionDigits:2})
const date=x=>x?new Date(x+'T12:00:00').toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'}):'—'
const sum=(a,key)=>a.reduce((s,r)=>s+Number(r[key]),0)
const find=(t,id)=>db[t].find(x=>x.id==id)||{}
const person=id=>find('customers',id).name
const borrower=id=>person(find('loans',id).customer)
const code=id=>'LN-'+String(id).padStart(4,'0')
const manager=()=>db.me.role!='Agent'
const btn=(label,fn,cls='')=>'<button class="'+cls+'" onclick="'+fn+'">'+label+'</button>'
const go=(k,label,cls='link')=>btn(label,"navigate('"+k+"')",cls)
const badge=s=>'<span class="badge '+esc(s)+'">'+esc(s)+'</span>'
function notify(t){
 clearTimeout(timer);$('#toast').textContent=t;timer=setTimeout(()=>$('#toast').textContent='',3500)
}
async function api(data){
 if(data)data.set('token',db.token)
 const res=await fetch('api.php',data?{method:'POST',body:data}:{})
 let result
 try{result=await res.json()}catch{throw Error('Server unavailable. Check PHP and MySQL.')}
 if(data && result.me===null){modal.close();await load();notify('Session expired. Sign in again.');throw Error('Session expired. Sign in again.')}
 if(result.error)throw Error(result.error)
 return result
}
async function load(){
 try{
 db=await api()
 const brandName=db.settings?.brand||'Finora'
 document.title=brandName+' · Loan workspace'
 brand='<div class="brand"><i></i>'+esc(brandName)+'</div>'
 if(!db.me){
 page='home';filter='';search='';modal.close()
 app.innerHTML='<div class="login"><article>'+brand+'<h1>Welcome back</h1><p>Sign in to your loan workspace</p><form onsubmit="submitData(event,\'login\')">'+input('email','Work email','email')+input('password','Password','password')+'<button>Sign in →</button><output></output></form></article></div>'
 return
 }
 for(const p of db.payments)p.status=p.reversed_at?'Reversed':'Posted'
 if((page=='staff'&&db.me.role!='Admin')||(page=='history'&&!manager()))page='home'
 for(const e of db.emis){
 e.balance=+e.principal + +e.interest-e.paid
 e.status=!e.balance?'Paid':e.due<db.today?'Overdue':e.paid>0?'Partial':'Upcoming'
 }
 db.emis.sort((a,b)=>a.due.localeCompare(b.due))
 db.tasks.sort((a,b)=>a.due.localeCompare(b.due))
 const due=db.tasks.filter(t=>t.status=='Open'&&t.due<=db.today).length
 app.innerHTML='<aside>'+brand+Object.keys(titles).filter(k=>(k!='staff'||db.me.role=='Admin')&&(k!='history'||manager())).map(k=>({home:'<small>Workspace</small>',emis:'<small>Collections</small>',reports:'<small>Insights & team</small>'}[k]||'')+go(k,icon(k)+titles[k]+(k=='tasks'&&due?'<em>'+due+'</em>':''),k==page?'active':'')).join('')+'<footer>'+btn(icon('loans')+'Workflow guide','helpSteps()')+btn(icon('staff')+'My account',"edit('password')")+btn(icon('logout')+'Sign out',"send(\'logout\')")+'</footer></aside><main><header>'+btn('☰',"document.body.classList.toggle(\'menu\')",'mobile')+'<span>Workspace &nbsp; / &nbsp; <b>'+titles[page]+'</b></span>'+go('tasks',icon('bell')+(due||''),'link')+btn('↻','load()','refresh')+'<strong>'+esc(db.me.name[0])+'</strong><div>'+esc(db.me.name)+'<small>'+db.me.role+'</small></div></header><section id="body"></section></main>'
 if(db.settings?.practice)$('#body').insertAdjacentHTML('beforebegin','<div class="practice">Practice mode · Separate test records · Use dummy files only</div>')
 render()
 }catch(e){if(!db.me)app.innerHTML='<div class="login"><article><h2>Connection unavailable</h2><p>Check the PHP server and MySQL, then retry.</p>'+btn('Retry','load()')+'</article></div>';notify(e.message)}
}
function navigate(k,q='',status=''){
 page=k;search=q;filter=status;document.body.classList.remove('menu');modal.close();load()
}
async function send(op,id=0,form=new FormData()){
 form.set('op',op);form.set('id',id)
 const result=await api(form)
 if(op=='logout'){search='';filter='';db={};app.innerHTML='';document.body.classList.remove('menu')}
 modal.close()
 if(result.ok && op!='logout' && op!='login')notify('Saved successfully')
 await load()
}
async function submitData(event,op,id=0){
 event.preventDefault()
 const form=event.target,b=form.querySelector('button[type=submit]')||form.querySelector('button')
 b.disabled=true
 try{await send(op,id,new FormData(form))}
 catch(e){form.querySelector('output').textContent=e.message;b.disabled=false}
}
function table(headers,rows){
 return '<div class="scroll"><table><thead><tr>'+headers.map(h=>'<th>'+h+'</th>').join('')+'</tr></thead><tbody>'+rows.map(r=>'<tr>'+r.map(x=>'<td>'+x+'</td>').join('')+'</tr>').join('')+'</tbody></table>'+(!rows.length?'<p class="empty">No records to show</p>':'')+'</div>'
}
function cards(){
 const active=db.loans.filter(x=>x.status=='Disbursed'),late=db.emis.filter(e=>e.status=='Overdue')
 return '<div class="cards">'+[
 ['loans','Active principal issued',cash(sum(active,'amount')),active.length+' active loans'],
 ['payments','Total collected',cash(sum(posted(),'amount')),posted().length+' valid receipts'],
 ['emis','Remaining EMIs',cash(sum(db.emis,'balance')),'Includes scheduled interest'],
 ['tasks','Past due',cash(sum(late,'balance')),late.length+' overdue instalments']
 ].map(([k,l,v,h])=>'<article><div class="row">'+l+icon(k)+'</div><h2>'+v+'</h2>'+h+'</article>').join('')+'</div>'
}
function charts(){
 const data=[]
 for(let i=5;i>=0;i--){
 const d=new Date(db.today+'T12:00:00');d.setDate(1);d.setMonth(d.getMonth()-i)
 const month=d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')
 data.push([d.toLocaleString('en',{month:'short'}),sum(posted().filter(p=>p.received.startsWith(month)),'amount'),sum(db.emis.filter(e=>e.due.startsWith(month)),'principal')+sum(db.emis.filter(e=>e.due.startsWith(month)),'interest')])
 }
 const max=Math.max(1,...data.flatMap(a=>a.slice(1)))
 return '<div class="split"><article><h3>Collections</h3><p><i class="dot"></i> Received &nbsp; <i class="dot pale"></i> Scheduled · Last six months</p><div class="graph">'+data.map(([m,a,b])=>'<div title="'+m+' received '+cash(a)+' / scheduled '+cash(b)+'"><b style="height:'+a/max*100+'%"></b><b style="height:'+b/max*100+'%"></b><span>'+m+'</span></div>').join('')+'</div></article><article><h3>Loan pipeline</h3><p>'+db.loans.length+' applications overall</p>'+['Submitted','Review','Approved','Disbursed','Closed','Rejected'].map(s=>{
 const n=db.loans.filter(x=>x.status==s).length
 return '<div class="pipe">'+s+'<meter max="'+(db.loans.length||1)+'" value="'+n+'"></meter><b>'+n+'</b></div>'
 }).join('')+'</article></div>'
}
function render(){
 const home=page=='home',report=page=='reports',add=home?'loans':page
 $('#body').innerHTML='<div class="row heading"><div><h1>'+(home?'Portfolio overview':titles[page])+'</h1><p>'+date(db.today)+' · '+(home?'Your lending activity at a glance':report?'All-time totals and monthly trends':'Manage '+titles[page].toLowerCase())+'</p></div>'+(singular[add]?btn('+ New '+singular[add],"edit('"+add+"')"):page=='payments'?go('emis','Record payment','primary'):report?btn('Print report','print()'):'')+'</div>'
 if(home||report){
 if(home)$('#body').innerHTML+=quickActions()
 $('#body').innerHTML+=cards()+charts()
 if(report){
 $('#body').innerHTML+='<article><div class="row"><h3>Collection register</h3>'+btn('Export period','period(true)','secondary')+'</div><div class="tools">'+input('from','From','date',db.today.slice(0,8)+'01')+input('until','Through','date',db.today)+btn('Apply','period()')+'</div><div id="period"></div></article>'
 const groups=[...new Set(db.loans.map(l=>l.product))]
 $('#body').innerHTML+='<article><h3>Product breakdown</h3>'+table(['Product','Applications','Issued','Collected','Remaining'],groups.map(g=>{
 const loans=db.loans.filter(l=>l.product==g),emis=db.emis.filter(e=>loans.some(l=>l.id==e.loan))
 return [esc(g),loans.length,cash(sum(loans.filter(l=>l.issued),'amount')),cash(sum(emis,'paid')),cash(sum(emis,'balance'))]
 }))+'<h3>Lead conversion</h3><p>'+db.leads.filter(l=>l.customer).length+' of '+db.leads.length+' enquiries linked to customers</p></article>'
 period()
 }else{
 $('#body').innerHTML+='<article><div class="row"><h3>Follow-ups due</h3>'+go('tasks','View all →')+'</div>'+table(['Task','Contact','Owner','Due date',''],db.tasks.filter(t=>t.status=='Open'&&t.due<=db.today).slice(0,5).map(t=>[esc(t.subject),esc(contact(t)),esc(find('staff',t.owner).name),date(t.due),editBtn('tasks',t.id)]))+'</article><article><div class="row"><h3>Recent applications</h3>'+go('loans','View all →')+'</div>'+table(['Loan','Borrower','Product','Amount','Status'],db.loans.slice(0,5).map(l=>[code(l.id),esc(person(l.customer)),esc(l.product),cash(l.amount),badge(l.status)]))+'</article>'
 }
 return
 }
 const options=[...new Set([...db[page].map(r=>r.status),filter].filter(Boolean))]
 $('#body').innerHTML+='<article><div class="tools"><input placeholder="Search records…" aria-label="Search" value="'+esc(search)+'" oninput="search=this.value;list()">'+(options.length?'<select aria-label="Status" onchange="filter=this.value;list()"><option value="">All statuses</option>'+options.map(o=>'<option '+(o==filter?'selected':'')+'>'+esc(o)+'</option>').join('')+'</select>':'')+btn('Export CSV','csv()','secondary')+'</div><div id="grid"></div></article>'
 list()
}
const contact=r=>r.customer?person(r.customer):find('leads',r.lead_id).name
const editBtn=(t,id,label='Edit')=>btn(label,"edit('"+t+"',"+id+")",'link')
const actions=(op,r,label)=>btn(label,"edit('"+op+"',"+r.id+")",'link')
const columns={
 leads:['Name','Phone','Product','Source','Owner','Status','Notes'],
 customers:['ID','Name','Phone','Email','Address','Assigned to','Notes'],
 loans:['Loan','Borrower','Product','Principal','Annual rate %','Months','Applied','Status'],
 tasks:['Subject','Contact','Phone','Owner','Due','Status','Notes'],
 docs:['Loan','Customer','Document','Status','Review notes'],
 emis:['Loan','Customer','Due','Principal','Interest','Paid','Balance','Status'],
 payments:['Receipt','Loan','Borrower','EMI due','Received','Amount','Method','Reference','By','Status','Correction reason'],
 staff:['Name','Email','Role','Status'],
 history:['Time','Employee','Module','Record','Action']
}
function row(r){
 const staff=id=>find('staff',id).name
 switch(page){
 case 'leads':return [r.name,r.phone,r.product,r.source,staff(r.owner),r.status,r.notes]
 case 'customers':return [r.id,r.name,r.phone,r.email,r.address,staff(r.owner)||'Unassigned',r.notes]
 case 'loans':return [code(r.id),person(r.customer),r.product,cash(r.amount),r.rate,r.months,date(r.created),r.status]
 case 'tasks':return [r.subject,contact(r),r.customer?find('customers',r.customer).phone:find('leads',r.lead_id).phone,staff(r.owner),date(r.due),r.status,r.notes]
 case 'docs':return [code(r.loan),borrower(r.loan),r.name,r.status,r.notes]
 case 'emis':return [code(r.loan),borrower(r.loan),date(r.due),cash(r.principal),cash(r.interest),cash(r.paid),cash(r.balance),r.status]
 case 'payments':{const e=find('emis',r.emi);return [r.id,code(e.loan),borrower(e.loan),date(e.due),date(r.received),cash(r.amount),r.method,r.reference,staff(r.actor),r.status,r.reason]}
 case 'staff':return [r.name,r.email,r.role,r.status]
 case 'history':return [r.stamp,staff(r.actor),titles[r.entity],r.record_id,r.action]
 }
}
function buttons(r){
 const edit=editBtn(page,r.id)
 switch(page){
 case 'leads':return r.customer?(find('customers',r.customer).id?btn('Customer #'+r.customer,'profile('+r.customer+')','link'):'Converted'):edit+actions('convert',r,'Convert')
 case 'loans':return (r.status=='Submitted'?edit:'')+(manager()&&stages[r.status]?actions('stage',r,'Update'):'')+btn('Details','details('+r.id+')','link')
 case 'docs':return '<a href="api.php?file='+r.id+'">Download</a>'+(manager()&&r.status=='Pending'?actions('verify',r,'Review'):'')
 case 'payments':return btn('Receipt','receipt('+r.id+')','link')+(db.me.role=='Admin'&&!r.reversed_at?actions('reverse',r,'Reverse'):'')
 case 'emis':return r.balance?actions('payments',r,'Collect'):''
 case 'staff':return r.id==db.me.id?'You':edit
 case 'customers':return edit+btn('Profile','profile('+r.id+')','link')
 case 'tasks':return edit
 default:return ''
 }
}
function visible(){
 return db[page].filter(r=>(!filter||r.status==filter)&&row(r).join(' ').toLowerCase().includes(search.toLowerCase()))
}
let offset=0
function list(keep=false){
 if(!keep)offset=0
 const all=visible()
 const rows=all.slice(offset,offset+25)
 $('#grid').innerHTML=table([...columns[page],''],rows.map(r=>[...row(r).map((v,i)=>columns[page][i]=='Status'?badge(v):esc(v)),buttons(r)]))+'<p>'+all.length+' records</p><div class="row">'+(offset?btn('← Previous','offset-=25;list(true)','secondary'):'<span></span>')+(all.length>offset+25?btn('Next →','offset+=25;list(true)','secondary'):'')+'</div>'
}
function csv(){
 downloadCSV([columns[page],...visible().map(row)])
}
function downloadCSV(matrix){
 const data=matrix.map(a=>a.map(v=>'"'+String(v??'').replace(/^([\s]*[=+@-])/,"'$1").replaceAll('"','""')+'"').join(',')).join('\r\n')
 const a=document.createElement('a')
 a.href=URL.createObjectURL(new Blob(['\uFEFF',data],{type:'text/csv'}));a.download=page+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000)
}
const stages={Submitted:['Review','Rejected'],Review:['Approved','Submitted','Rejected'],Approved:['Disbursed','Rejected']}
function input(key,label,type='text',value='',optional=false,attrs=''){
 return '<label>'+label+'<input name="'+key+'" type="'+type+'" value="'+esc(value)+'" '+(optional?'':'required')+' '+attrs+'></label>'
}
function select(key,label,values,current){
 return '<label>'+label+'<select name="'+key+'" required>'+values.map(item=>{
 const [v,l]=Array.isArray(item)?item:[item,item]
 return '<option value="'+esc(v)+'" '+(v==current?'selected':'')+'>'+esc(l)+'</option>'
 }).join('')+'</select></label>'
}
function openModal(title,body){
 modal.innerHTML='<div class="row"><h2>'+title+'</h2>'+btn('×','modal.close()','link')+'</div>'+body
 if(!modal.open)modal.showModal()
 modal.scrollTop=0
}
function details(id){
 const l=find('loans',id),e=db.emis.filter(x=>x.loan==id)
 openModal(code(id)+' · '+esc(person(l.customer)),'<p>'+esc(l.product)+' · '+cash(l.amount)+' · '+l.rate+'% · '+l.months+' months</p>'+badge(l.status)+loanActions(l)+btn('Print statement','print()','link')+'<p>Issued '+date(l.issued)+' · Collected '+cash(sum(e,'paid'))+' · Remaining '+cash(sum(e,'balance'))+'</p><h3>Documents</h3>'+table(['File','Status'],db.docs.filter(d=>d.loan==id).map(d=>['<a href="api.php?file='+d.id+'">'+esc(d.name)+'</a>',badge(d.status)]))+'<h3>Receipts</h3>'+table(['Reference','Date','Paid','Status'],db.payments.filter(p=>e.some(x=>x.id==p.emi)).map(p=>[esc(p.reference),date(p.received),cash(p.amount),badge(p.status)]))+'<h3>Instalments</h3>'+table(['Due','Amount','Remaining'],e.map(x=>[date(x.due),cash(+x.principal+ +x.interest),cash(x.balance)]))+(manager()?'<h3>History</h3>'+table(['Time','Action'],db.history.filter(h=>h.entity=='loans'&&h.record_id==id).map(h=>[h.stamp,esc(h.action)])):''))
}
function edit(k,id=0){
 const t=({password:'staff',reverse:'payments',payments:'emis',stage:'loans',verify:'docs',convert:'leads'})[k]||k
 const r=find(t,id)
 const field=(n,l,type='text',opt=false,attrs='')=>input(n,l,type,r[n],opt,attrs)
 const status=a=>select('status','Status',a,r.status)
 const owner=select('owner','Assigned to',db.staff.filter(s=>s.status=='Active'&&(manager()||s.id==db.me.id)).map(s=>[s.id,s.name]),r.owner||db.me.id)
 const notes='<label>Notes<textarea name="notes" rows="3">'+esc(r.notes)+'</textarea></label>'
 const product=field('product','Loan type','text',false,'list="products"')+'<datalist id="products">'+(db.settings?.products||['Home','Personal','Vehicle','Business']).map(v=>'<option>'+esc(v)+'</option>').join('')+'</datalist>'
 const basic=field('name','Full name')+field('phone','Mobile number','tel',false,'pattern="[0-9]{10}" placeholder="10 digits"')
 const amount=input('amount','Amount (₹)','number',k=='loans'&&id?r.amount/100:'',false,'min="0.01" step="0.01"')
 const customers=db.customers.map(c=>[c.id,c.name+' · '+c.phone])
 let html='',title=(id?'Edit ':'New ')+singular[k]
 switch(k){
 case 'password':title='My account';html='<p>'+esc(db.me.email)+' · '+db.me.role+'</p>'+input('current','Current password','password')+input('password','New password · 12 to 72 bytes','password','',false,'minlength="12" maxlength="72"');break
 case 'reverse':title='Reverse receipt #'+id;html='<p>Remove '+cash(r.amount)+' from collections and restore this amount to the instalment. A closed loan will reopen. This does not issue a refund.</p><label>Correction reason<textarea name="notes" required minlength="5"></textarea></label><label><input type="checkbox" required> I have checked the original receipt</label>';break
 case 'staff':html=field('name','Employee name')+field('email','Email','email')+select('role','Role',['Agent','Manager','Admin'],r.role)+status(['Active','Disabled'])+field('password',id?'New password (blank keeps existing)':'Password (12+ characters)','password',!!id,'minlength="12"');break
 case 'customers':html=basic+owner+field('email','Email','email',true)+field('address','Address','text',true)+notes;break
 case 'leads':html=basic+product+field('source','Enquiry source')+owner+status(['New','Contacted','Qualified','Lost'])+notes;break
 case 'convert':title='Convert lead';html='<p>Register '+esc(r.name)+' as a customer or link the existing customer with phone '+esc(r.phone)+'?</p>';break
 case 'loans':
 if(!customers.length)return openModal('Register a customer first',go('customers','Open customers'))
 html=select('customer','Customer',id?customers.filter(c=>c[0]==r.customer):customers,r.customer)+product+amount+field('rate','Annual interest (%)','number',false,'step=".01" min="0" max="99.99"')+field('months','Tenure (months)','number',false,'min="1" max="360"')+'<div id="estimate"></div>';break
 case 'tasks':{
 const contacts=[...customers.map(([v,l])=>['C-'+v,'Customer · '+l]),...db.leads.map(l=>['L-'+l.id,'Lead · '+l.name+' · '+l.phone])]
 if(!contacts.length)return openModal('Add a contact first',go('leads','Open leads'))
 html=field('subject','Follow-up task')+select('contact','Contact',contacts,r.customer?'C-'+r.customer:'L-'+r.lead_id)+owner+input('due','Reminder date','date',r.due||db.today)+status(['Open','Done'])+notes;break
 }
 case 'docs':{
 const loans=db.loans.filter(l=>['Submitted','Review'].includes(l.status)).map(l=>[l.id,code(l.id)+' · '+person(l.customer)])
 if(!loans.length)return openModal('No submitted loans in review',go('loans','Open applications'))
 const required=db.settings?.requiredDocuments||[]
 html=(required.length?'<p>Required labels · '+required.map(esc).join(', ')+'</p>':'')+select('loan','Application',loans)+field('name','Document label','text',false,'list="labels"')+'<datalist id="labels">'+required.map(v=>'<option>'+esc(v)+'</option>').join('')+'</datalist>'+input('file','PDF, PNG or JPEG · 2 MB max','file','',false,'accept=".pdf,.jpg,.jpeg,.png"');break
 }
 case 'verify':title='Review document';html='<a href="api.php?file='+id+'">Download '+esc(r.name)+'</a>'+status(['Verified','Rejected'])+notes;break
 case 'stage':title='Update '+code(id);html='<p>'+esc(person(r.customer))+' · '+cash(r.amount)+' · '+r.status+'</p>'+status(stages[r.status])+(r.status=='Approved'?input('first_due','First due date for disbursement','date','',true):'')+notes;break
 case 'payments':title='Record payment';html='<p>'+code(r.loan)+' · '+esc(borrower(r.loan))+'<br>Due '+date(r.due)+' · Remaining '+cash(r.balance)+'</p><input type="hidden" name="emi" value="'+id+'">'+amount+input('received','Received on','date',db.today)+select('method','Payment method',['UPI','Bank','Cash','Cheque'])+field('reference','Unique receipt / transaction ID')+'<p>Confirm details before saving. Only an Admin can reverse a receipt.</p>';break
 }
 openModal(title,'<form onsubmit="submitData(event,\''+k+'\','+id+')">'+html+'<output></output><button type="submit">Save '+(singular[k]||'changes')+'</button></form>')
 if(k=='payments'){
  const box=modal.querySelector('input[name=amount]')
  box.max=(r.balance/100).toFixed(2)
  box.placeholder='Up to '+cash(r.balance)
 }
 if(k=='tasks'&&!id){
  const contactSelect=modal.querySelector('[name=contact]')
  contactSelect.onchange=()=>{
   const [kind,key]=contactSelect.value.split('-')
   const employee=find(kind=='C'?'customers':'leads',key).owner
   const ownerBox=modal.querySelector('[name=owner]')
   if([...ownerBox.options].some(o=>o.value==employee))ownerBox.value=employee
  }
  contactSelect.onchange()
 }
 if(k=='loans'){modal.querySelector('form').oninput=estimate;estimate()}
 if(k=='stage'&&r.status=='Approved'){
  const statusBox=modal.querySelector('select'),due=modal.querySelector('input')
  due.min=new Date(Date.parse(db.today+'T00:00:00Z')+86400000).toISOString().slice(0,10)
  statusBox.onchange=()=>{due.required=statusBox.value=='Disbursed';due.parentElement.hidden=!due.required}
  statusBox.onchange()
 }
}
function posted(){return db.payments.filter(p=>!p.reversed_at)}
function quickActions(){
 const review=db.loans.filter(l=>l.status=='Review').length
 const pending=db.docs.filter(d=>d.status=='Pending').length
 const late=db.emis.filter(e=>e.status=='Overdue').length
 return '<div class="shortcuts">'+btn('+ Add lead',"edit('leads')",'chip')+btn('In review · '+review,"navigate('loans','','Review')",'chip')+btn('Pending files · '+pending,"navigate('docs','','Pending')",'chip')+btn('Overdue EMIs · '+late,"navigate('emis','','Overdue')",'chip')+'</div>'
}
function estimate(){
 const f=new FormData(modal.querySelector('form'))
 const a=Number(f.get('amount')),n=Number(f.get('months')),r=Number(f.get('rate'))/1200
 const emi=r?a*r/(1-(1+r)**-n):a/n
 $('#estimate').textContent=a>=1000&&n>0&&n<=360&&f.get('rate')!==''&&isFinite(emi)?'Estimated monthly EMI  '+cash(Math.round(100*emi))+' · Final payment may vary by rounding.':'Enter terms to preview the monthly EMI.'
}
function profile(id){
 const c=find('customers',id),loans=db.loans.filter(l=>l.customer==id)
 const balance=l=>sum(db.emis.filter(e=>e.loan==l.id),'balance')
 openModal(esc(c.name),'<p>'+esc(c.phone)+' · '+esc(c.email)+'</p><p>'+esc(c.address)+'</p><h3>Applications</h3>'+table(['Loan','Product','Balance','Status'],loans.map(l=>[btn(code(l.id),'details('+l.id+')','link'),esc(l.product),cash(balance(l)),badge(l.status)]))+'<h3>Follow-ups</h3>'+table(['Task','Due','Status'],db.tasks.filter(t=>t.customer==id||find('leads',t.lead_id).customer==id).map(t=>[esc(t.subject),date(t.due),badge(t.status)]))+btn('New application','applyFor('+id+')'))
}
function applyFor(id){
 edit('loans')
 modal.querySelector('[name=customer]').value=id
}
function receipt(id){
 const p=find('payments',id),e=find('emis',p.emi)
 openModal('Payment receipt #'+id,'<h3>'+esc(db.settings?.brand||'Finora')+' &nbsp; · &nbsp; '+code(e.loan)+'</h3><p>'+esc(borrower(e.loan))+'</p><h2>'+cash(p.amount)+'</h2>'+badge(p.status)+table(['Transaction','Details'],[['Reference',esc(p.reference)],['Method',esc(p.method)],['Received',date(p.received)],['Instalment',date(e.due)],['Recorded by',esc(find('staff',p.actor).name)],...(p.reversed_at?[['Reversed',esc(p.reversed_at)],['Reason',esc(p.reason)]]:[])])+'<p>Internal collection record · Amounts in INR</p>'+btn('Print / PDF','window.print()'))
}
function period(exportFile=false){
 const from=$('[name=from]').value,to=$('[name=until]').value
 if(!from||!to||from>to){$('#period').textContent='Select a valid date range';return}
 const rows=posted().filter(p=>p.received>=from&&p.received<=to)
 const cols=['Received','Reference','Loan','Customer','Method','Amount (INR)']
 const records=rows.map(p=>{const id=find('emis',p.emi).loan;return [p.received,p.reference,code(id),borrower(id),p.method,(p.amount/100).toFixed(2)]})
 $('#period').innerHTML='<h3>'+cash(sum(rows,'amount'))+' · '+rows.length+' valid receipts</h3>'+table(cols,records.map(r=>r.map(esc)))
 if(exportFile)downloadCSV([cols,...records])
}
load()

function helpSteps(){
 const steps=[
 ['leads','Register enquiry','New lead → contact details, product, source and owner. Save.'],
 ['tasks','Schedule a call','Choose the matching lead and due date. Edit the task to Done after the call.'],
 ['leads','Convert lead','Choose Convert once the phone number is confirmed. Open the linked customer.'],
 ['customers','Create application','Profile → New application. Check amount, annual rate and tenure.'],
 ['docs','Verify files','Upload for the correct loan ID. Manager or Admin reviews each file.'],
 ['loans','Approve and release','Manager or Admin selects Update for each stage. Confirm actual release separately before recording Disbursed.'],
 ['emis','Post collections','Filter by loan ID. Collect only confirmed amounts with unique references.'],
 ['payments','Check receipts','Open Receipt to print. A full settlement closes the loan automatically.'],
 ['loans','Confirm closure','Details → check Closed and zero remaining. Print the statement.']
 ]
 openModal('From enquiry to closure','<p>Open any step to go to that section.</p>'+steps.map(([key,title,text],i)=>'<div class="step">'+go(key,(i+1)+'. '+title+' →')+'<p>'+text+'</p></div>').join(''))
}
function loanActions(l){
 const files=db.docs.filter(d=>d.loan==l.id)
 const waiting=files.filter(d=>d.status=='Pending').length
 const verified=files.filter(d=>d.status=='Verified').map(d=>d.name.toLowerCase())
 const missing=(db.settings?.requiredDocuments||[]).filter(v=>!verified.includes(v.toLowerCase()))
 let message='',actions=''
 if(['Submitted','Review'].includes(l.status)){
  message=verified.length+' verified · '+waiting+' pending'
  if(missing.length)message+=' · Required: '+missing.map(esc).join(', ')
  else if(!verified.length)message+=' · Verify at least one document'
  actions=btn('Upload document','uploadFor('+l.id+')','link')+btn('View files',"navigate('docs','"+code(l.id)+"')",'link')
 }
 if(l.status=='Approved')message='Confirm fund release and select a future first due date.'
 if(manager()&&stages[l.status])actions+=editBtn('stage',l.id,'Update status')
 if(l.issued)actions+=btn('EMI schedule',"navigate('emis','"+code(l.id)+"')",'link')+btn('Payments',"navigate('payments','"+code(l.id)+"')",'link')
 if(l.status=='Closed')message='All scheduled instalments settled.'
 return '<div class="nextSteps"><p>'+message+'</p>'+actions+'</div>'
}
function uploadFor(id){
 edit('docs')
 modal.querySelector('select[name=loan]').value=id
}
