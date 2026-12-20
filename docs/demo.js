const dataset={networks:{name:'Networks',headers:['Name','CIDR','VLAN'],rows:[['Lab clients','192.0.2.0/26','10'],['Test servers','198.51.100.0/27','20'],['IPv6 laboratory','2001:db8:1::/64','30']]},vlans:{name:'VLANs',headers:['Name','Tag'],rows:[['Lab clients','10'],['Test servers','20'],['IPv6 laboratory','30']]},devices:{name:'Devices',headers:['Name','Address','Network'],rows:[['lab-workstation','192.0.2.12','Lab clients'],['test-web','198.51.100.4','Test servers'],['ipv6-node','2001:db8:1::12','IPv6 laboratory']]}};
let view='networks'; const $=id=>document.getElementById(id);
function el(tag,text){const node=document.createElement(tag);node.textContent=text;return node;}
function render(){if(view==='map'){$('inventory-panel').hidden=true;$('map-panel').hidden=false;renderMap();document.querySelectorAll('nav button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.view===view)));return;}$('inventory-panel').hidden=false;$('map-panel').hidden=true;const data=dataset[view],query=$('search').value.toLowerCase(),rows=data.rows.filter(row=>row.join(' ').toLowerCase().includes(query));$('title').textContent=data.name;$('thead').replaceChildren();const head=el('tr','');data.headers.forEach(h=>head.append(el('th',h)));$('thead').append(head);$('tbody').replaceChildren();rows.forEach(row=>{const tr=el('tr','');row.forEach(item=>tr.append(el('td',item)));$('tbody').append(tr)});$('empty').hidden=rows.length!==0;document.querySelectorAll('nav button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.view===view)));}
Object.keys(dataset).forEach(key=>{const button=el('button','');button.className='metric';button.append(el('span',dataset[key].name),el('strong',dataset[key].rows.length),el('small','View inventory →'));button.addEventListener('click',()=>{view=key;$('search').value='';render()});$('metrics').append(button)});
document.querySelectorAll('nav button').forEach(button=>button.addEventListener('click',()=>{view=button.dataset.view;$('search').value='';render()}));$('search').addEventListener('input',render);render();

function renderMap(){
 const i=Number($('map-select').value),n=dataset.networks.rows[i],device=dataset.devices.rows[i];
 const total=[64,32,'18446744073709551616'][i],reserve=i===2?0:2,free=[61,29,'18446744073709551615'][i];
 const size=i===1?32:64;
 const ipFor=j=>i===0?'192.0.2.'+j:i===1?'198.51.100.'+j:'2001:db8:1::'+(j===0?'':j.toString(16));
 $('map-range').textContent=n[1]+' · First '+size+' addresses';
 $('map-summary').replaceChildren();
 for(const [label,value] of [['Total addresses',total],['Registered',1],['Unregistered',free],['Protocol reserved',reserve]]){
   const stat=el('div','');stat.append(el('span',label),el('strong',value));$('map-summary').append(stat);
 }
 $('map-grid').replaceChildren();
 for(let j=0;j<size;j++){
   const ip=ipFor(j),assigned=ip===device[1],reserved=i!==2&&(j===0||j===size-1);
   const tile=el('div','');tile.className='map-cell '+(assigned?'occupied':reserved?'reserved':'free');
   tile.append(el('strong',ip),el('small',assigned?device[0]:reserved?(j===0?'Network address':'Broadcast'):'Unregistered'));
   $('map-grid').append(tile);
 }
}
$('map-select').addEventListener('change',renderMap);
