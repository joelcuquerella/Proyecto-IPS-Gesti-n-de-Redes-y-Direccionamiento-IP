const dataset={networks:{name:'Networks',headers:['Name','CIDR','VLAN'],rows:[['Lab clients','192.0.2.0/26','10'],['Test servers','198.51.100.0/27','20'],['IPv6 laboratory','2001:db8:1::/64','30'],['Lab printers','203.0.113.0/28','10'],['Standalone','192.0.2.128/27','']]},vlans:{name:'VLANs',headers:['Name','Tag'],rows:[['Lab clients','10'],['Test servers','20'],['IPv6 laboratory','30'],['Guest Wi-Fi','40']]},devices:{name:'Devices',headers:['Name','Address','Network'],rows:[['lab-workstation','192.0.2.12','Lab clients'],['test-web','198.51.100.4','Test servers'],['ipv6-node','2001:db8:1::12','IPv6 laboratory'],['lab-switch','192.0.2.2','Lab clients'],['lab-laptop','192.0.2.15','Lab clients'],['print-server','203.0.113.4','Lab printers'],['test-db','198.51.100.5','Test servers']]}};
let view='overview'; const $=id=>document.getElementById(id);
function el(tag,text){const node=document.createElement(tag);node.textContent=text;return node;}
function render(){ $('page-title').textContent=({overview:'Overview',networks:'Networks',vlans:'VLANs',devices:'Devices',map:'Subnet map',topology:'Topology'})[view]; $('topology-panel').hidden=view!=='topology'; if(view==='topology'){$('metrics').hidden=true;$('dashboard-panel').hidden=true;$('inventory-panel').hidden=true;$('map-panel').hidden=true;document.querySelectorAll('nav button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.view===view)));return;} $('metrics').hidden=view!=='overview'; $('dashboard-panel').hidden=view!=='overview'; if(view==='overview'){$('inventory-panel').hidden=true;$('map-panel').hidden=true;renderOverview();document.querySelectorAll('nav button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.view===view)));return;} if(view==='map'){$('inventory-panel').hidden=true;$('map-panel').hidden=false;renderMap();document.querySelectorAll('nav button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.view===view)));return;}$('inventory-panel').hidden=false;$('map-panel').hidden=true;const data=dataset[view],query=$('search').value.toLowerCase(),rows=data.rows.filter(row=>row.join(' ').toLowerCase().includes(query));$('title').textContent=data.name;$('thead').replaceChildren();const head=el('tr','');data.headers.forEach(h=>head.append(el('th',h)));$('thead').append(head);$('tbody').replaceChildren();rows.forEach(row=>{const tr=el('tr','');row.forEach(item=>tr.append(el('td',item)));$('tbody').append(tr)});$('empty').hidden=rows.length!==0;document.querySelectorAll('nav button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.view===view)));}
Object.keys(dataset).forEach(key=>{const button=el('button','');button.className='card metric dash-kpi'; button.dataset.kind=key;button.append(el('span',dataset[key].name),el('strong',dataset[key].rows.length),el('small','View inventory →'));button.addEventListener('click',()=>{view=key;$('search').value='';render()});$('metrics').append(button)});
document.querySelectorAll('nav button').forEach(button=>button.addEventListener('click',()=>{view=button.dataset.view;$('search').value='';render()}));$('search').addEventListener('input',render);

$('map-select').replaceChildren();
dataset.networks.rows.forEach((n,i)=>{const option=el('option',n[0]+' · '+n[1]);option.value=String(i);$('map-select').append(option);});
function renderMap(){
 const i=Number($('map-select').value),n=dataset.networks.rows[i],devices=dataset.devices.rows.filter(d=>d[2]===n[0]);
 const [base,prefix]=n[1].split('/'),ipv6=base.includes(':'),total=2n**BigInt((ipv6?128:32)-Number(prefix)),reserve=!ipv6&&Number(prefix)<31?2:0,free=total-BigInt(reserve+devices.length);
 const size=Number(total<64n?total:64n);
 const ipFor=j=>ipv6?base+(j===0?'':j.toString(16)): [24,16,8,0].map(bits=>Math.floor((ip4number(base)+j)/2**bits)%256).join('.');
 $('map-range').textContent=n[1]+' · First '+size+' addresses';
 $('map-summary').replaceChildren();
 for(const [label,value] of [['Total addresses',total.toString()],['Registered',devices.length],['Unregistered',free.toString()],['Protocol reserved',reserve]]){
   const stat=el('div','');stat.append(el('span',label),el('strong',value));$('map-summary').append(stat);
 }
 $('map-grid').replaceChildren();
 for(let j=0;j<size;j++){
   const ip=ipFor(j),device=devices.find(d=>ip===d[1]),assigned=Boolean(device),reserved=reserve>0&&(j===0||BigInt(j)===total-1n);
   const tile=el('div','');tile.className='map-cell '+(assigned?'occupied':reserved?'reserved':'free');
   tile.append(el('strong',ip),el('small',assigned?device[0]:reserved?(j===0?'Network address':'Broadcast'):'Unregistered'));
   $('map-grid').append(tile);
 }
}
$('map-select').addEventListener('change',renderMap);

function progress(value,max,label){const p=document.createElement('progress');p.value=value;p.max=Math.max(1,max);p.setAttribute('aria-label',label);return p;}
function percent(value){return value>0&&value<0.01?'< 0.01%':value.toFixed(2)+'%';}
function renderOverview(){
 const ns=dataset.networks.rows,ds=dataset.devices.rows,vs=dataset.vlans.rows;
 const all=ns.map((n,i)=>{const count=ds.filter(d=>d[2]===n[0]).length;const prefix=Number(n[1].split('/')[1]),bits=n[1].includes(':')?128:32,total=2n**BigInt(bits-prefix);return {n,i,count,total,pct:count/Number(total)*100,version:bits===128?6:4,tag:n[2]}});
 all.sort((a,b)=>b.pct-a.pct);
 $('dash-usage').replaceChildren();
 for(const x of all){
  const tr=el('tr',''),name=el('td',''),button=el('button',x.n[0]);button.className='text-button network-link';button.addEventListener('click',()=>{view='map';$('map-select').value=x.i;render()});
  name.append(button,el('small',x.n[1]));tr.append(name,el('td',x.count+' / '+x.total.toString()));
  const chart=el('td','');chart.append(el('strong',percent(x.pct)),progress(x.pct,100,'Occupancy '+x.n[0]));tr.append(chart);$('dash-usage').append(tr);
 }
 $('dash-family').replaceChildren();
 for(const family of [4,6]){
  const count=all.filter(x=>x.version===family).reduce((sum,x)=>sum+x.count,0);
  const elRow=el('div','');elRow.className='demo-dist';const title=el('div','');title.append(el('strong','IPv'+family),el('span',count+(count===1?' device':' devices')));elRow.append(title,progress(count,ds.length,'IPv'+family+' devices'),el('small',all.filter(x=>x.version===family).length+(all.filter(x=>x.version===family).length===1?' network':' networks')));$('dash-family').append(elRow);
 }
 $('dash-empty').textContent='Networks without registered devices: '+all.filter(x=>x.count===0).length+' of '+ns.length;
 $('dash-vlan').replaceChildren();
 for(const vlan of [...vs,['No VLAN','']]){
  const count=all.filter(x=>x.tag===vlan[1]).reduce((sum,x)=>sum+x.count,0);
  const row=el('div','');row.className='demo-vlan-row';row.append(el('strong',vlan[1]?'VLAN '+vlan[1]+' · '+vlan[0]:vlan[0]),progress(count,ds.length,'VLAN '+vlan[1]),el('strong',count));$('dash-vlan').append(row);
 }
}
$('open-map').addEventListener('click',()=>{view='map';render()});
function ip4number(ip){return ip.split('.').reduce((n,part)=>n*256+Number(part),0);}
const conflictCount=dataset.devices.rows.filter(d=>{const net=dataset.networks.rows.find(n=>n[0]===d[2]);if(!net||net[1].includes(':'))return false;const [first,prefix]=net[1].split('/');if(Number(prefix)>=31)return false;const address=ip4number(d[1]),start=ip4number(first),last=start+2**(32-Number(prefix))-1;return address===start||address===last;}).length;
const conflict=el('div','');conflict.className='card metric dash-kpi'; conflict.dataset.kind='conflicts';conflict.append(el('span','Protocol conflicts'),el('strong',conflictCount),el('small',conflictCount?'Sample assignment conflicts':'No sample conflicts'));$('metrics').append(conflict);
NetworkTopology.mount($('topology-panel'),{vlans:dataset.vlans.rows.map(v=>({id:v[1],tag:v[1],name:v[0]})),networks:dataset.networks.rows.map((n,i)=>({id:String(i),vlanId:n[2]||null,name:n[0],cidr:n[1]})),devices:dataset.devices.rows.map((d,i)=>({id:String(i),networkId:String(dataset.networks.rows.findIndex(n=>n[0]===d[2])),name:d[0],ip:d[1]}))},id=>{view='map';$('map-select').value=id;render()});
if(location.hash==='#topology')view='topology';
render();