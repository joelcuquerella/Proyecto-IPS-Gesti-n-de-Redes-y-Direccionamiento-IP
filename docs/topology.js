/* Logical topology derived exclusively from recorded inventory relationships. */
(function(root){
'use strict';
const by=(list,key)=>{const map=new Map();for(const item of list){const k=item[key];if(!map.has(k))map.set(k,[]);map.get(k).push(item);}return map;};
function build(data){
 const devices=by(data.devices,'networkId'), networks=by(data.networks,'vlanId');
 const groups=data.vlans.map(v=>({v,networks:(networks.get(v.id)||[]).map(n=>({n,devices:devices.get(n.id)||[]}))}));
 if(networks.has(null))groups.push({v:null,networks:networks.get(null).map(n=>({n,devices:devices.get(n.id)||[]}))});
 return groups;
}
const matches=(q,...values)=>values.some(s=>String(s??'').toLowerCase().includes(q));
function filter(groups,{query='',vlan='all',family='all'}={}){
 const q=query.trim().toLowerCase();
 return groups.flatMap(g=>{
  if(vlan!=='all' && vlan!==(g.v?'v:'+g.v.id:'none'))return [];
  const groupMatch=!q || matches(q,g.v?.name,g.v?.tag,g.v?'VLAN '+g.v.tag:'Sin VLAN No VLAN');
  const networks=g.networks.flatMap(b=>{
   if(family!=='all' && (b.n.cidr.includes(':')?'6':'4')!==family)return [];
   const netMatch=groupMatch||matches(q,b.n.name,b.n.cidr);
   const ds=netMatch?b.devices:b.devices.filter(d=>matches(q,d.name,d.ip));
   return netMatch||ds.length?[{...b,devices:ds,total:b.devices.length}]:[];
  });
  return networks.length||(!g.networks.length&&groupMatch&&family==='all')?[{v:g.v,networks}]:[];
 });
}
function pageGroups(groups,page,size=10){
 const entries=groups.flatMap(g=>g.networks.length?g.networks.map(b=>({g,b})):[{g,b:null}]);
 const pages=Math.max(1,Math.ceil(entries.length/size)),current=Math.max(0,Math.min(page,pages-1));
 const selected=[];
 for(const item of entries.slice(current*size,(current+1)*size)){
  const last=selected[selected.length-1];
  if(last&&last.group===item.g){if(item.b)last.networks.push(item.b);}
  else selected.push({group:item.g,v:item.g.v,networks:item.b?[item.b]:[]});
 }
 return {groups:selected,pages,current,entries:entries.length};
}
const labels={
 en:{heading:'Logical topology',intro:'Explore VLAN membership and recorded IP assignments. Lines indicate inventory relationships, not physical links or live connectivity.',search:'Search by name, VLAN, CIDR or IP',vlan:'VLAN',family:'IP family',all:'All',none:'No VLAN',clear:'Reset filters',vlans:'VLANs',nets:'Subnets',devices:'Devices',details:'Node details',select:'Select a node to inspect its recorded relationships.',empty:'No matching inventory records.',emptyNetwork:'No registered devices',emptyVlan:'No subnets',subnet:'Subnet',device:'Device',address:'Address',registered:'Registered devices',shown:'Matching devices',network:'Network',tag:'VLAN tag',unassigned:'Unassigned',open:'Open subnet map →',prev:'Previous',next:'Next',page:'Page',of:'of',more:'Show more devices',results:'Matching records',noSelection:'No node selected',netCount:'Subnets in VLAN'},
 es:{heading:'Topología lógica',intro:'Explora la pertenencia a VLAN y las asignaciones IP registradas. Las líneas representan relaciones del inventario, no enlaces físicos ni conectividad en tiempo real.',search:'Buscar nombre, VLAN, CIDR o IP',vlan:'VLAN',family:'Familia IP',all:'Todas',none:'Sin VLAN',clear:'Restablecer filtros',vlans:'VLAN',nets:'Subredes',devices:'Dispositivos',details:'Detalles del nodo',select:'Selecciona un nodo para consultar sus relaciones registradas.',empty:'No hay registros que coincidan.',emptyNetwork:'Sin dispositivos registrados',emptyVlan:'Sin subredes',subnet:'Subred',device:'Dispositivo',address:'Dirección',registered:'Dispositivos registrados',shown:'Dispositivos coincidentes',network:'Red',tag:'Etiqueta VLAN',unassigned:'Sin asignar',open:'Abrir mapa de subred →',prev:'Anterior',next:'Siguiente',page:'Página',of:'de',more:'Mostrar más dispositivos',results:'Registros coincidentes',noSelection:'Ningún nodo seleccionado',netCount:'Subredes en VLAN'}
};
function mount(panel,data,openMap){
 const l=labels[panel.dataset.language]||labels.en, app=panel.querySelector('#topology-app'), groups=build(data);
 const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!==undefined)e.textContent=text;return e;};
 const button=(cls,text,fn)=>{const b=el('button',cls,text);b.type='button';b.addEventListener('click',fn);return b;};
 const field=(title,input)=>{const label=el('label','topo-field',title);label.append(input);return label;};
 const options=(select,items)=>items.forEach(([val,label])=>{const o=el('option','',label);o.value=val;select.append(o);});
 const q=el('input');q.type='search';q.placeholder=l.search;
 const vlan=el('select');options(vlan,[['all',l.all],...data.vlans.map(v=>['v:'+v.id,'VLAN '+v.tag+' · '+v.name]),['none',l.none]]);
 const family=el('select');options(family,[['all',l.all],['4','IPv4'],['6','IPv6']]);
 const title=el('div','topo-heading');title.append(el('h2','',l.heading),el('p','muted',l.intro));
 const toolbar=el('div','topo-toolbar');
 const reset=button('secondary-button',l.clear,()=>{q.value='';vlan.value='all';family.value='all';refresh();q.focus();});
 toolbar.append(field(l.search,q),field(l.vlan,vlan),field(l.family,family),reset);
 const stats=el('div','topo-stats');stats.setAttribute('role','status');
 const layout=el('div','topo-layout'), canvas=el('div','topo-canvas'), columns=el('div','topo-columns'), graph=el('div','topo-graph');
 columns.append(el('span','',l.vlans),el('span','',l.nets),el('span','',l.devices));
 const pages=el('div','topo-pages'), details=el('aside','topo-details');
 details.setAttribute('aria-label',l.details);
 canvas.append(columns,graph,pages);layout.append(canvas,details);app.replaceChildren(title,toolbar,stats,layout);
 let currentPage=0,selected=null,expanded=new Map(),filtered=[];
 const key=(kind,id)=>kind+':'+id;
 function describe(){
  details.replaceChildren(el('h3','',l.details));
  if(!selected){details.append(el('p','muted',l.select));return;}
  const {kind,v,n,d}=selected;
  const name=kind==='vlan'?(v?'VLAN '+v.tag+' · '+v.name:l.none):kind==='net'?n.name:d.name;
  details.append(el('div','topo-detail-kind '+kind,kind==='vlan'?l.vlan:kind==='net'?l.subnet:l.device),el('h2','topo-detail-name',name));
  const dl=el('dl');
  const row=(k,val)=>{dl.append(el('dt','',k),el('dd','',val));};
  if(kind==='vlan'){
   const g=groups.find(g=>g.v?.id===v?.id);
   row(l.tag,v?.tag??l.unassigned);row(l.netCount,g?.networks.length??0);row(l.registered,g?.networks.reduce((sum,b)=>sum+b.devices.length,0)??0);
  }else{
   row(l.vlan,v?'VLAN '+v.tag+' · '+v.name:l.none);
   row(l.network,n.name);row('CIDR',n.cidr);
   if(kind==='device')row(l.address,d.ip);
   else row(l.registered,groups.flatMap(g=>g.networks).find(b=>b.n.id===n.id)?.devices.length??0);
  }
  details.append(dl);
  if(n)details.append(button('topo-open',l.open,()=>openMap(n.id)));
 }
 function choose(info){
  selected=info;
  for(const node of graph.querySelectorAll('.topo-node')){
   const active=node.dataset.key===info.key;node.setAttribute('aria-pressed',String(active));
   node.classList.toggle('related',node.dataset.key===info.vKey||node.dataset.key===info.nKey);
  }
  describe();
  if(window.matchMedia('(max-width: 1300px)').matches)details.scrollIntoView({block:'nearest'});
 }
 function node(kind,id,name,sub,info){
  const b=button('topo-node '+kind,'',()=>choose(info));b.dataset.key=key(kind,id);b.setAttribute('aria-pressed','false');
  const icon=el('span','topo-icon',kind==='vlan'?'▤':kind==='net'?'⌘':'▣');icon.setAttribute('aria-hidden','true');
  const words=el('span','topo-node-copy');words.append(el('strong','',name),el('small','',sub));b.append(icon,words);
  return b;
 }
 function render(){
  const p=pageGroups(filtered,currentPage);currentPage=p.current;
  graph.replaceChildren();pages.replaceChildren();selected=null;describe();
  const visibleNetworkCount=filtered.reduce((sum,g)=>sum+g.networks.length,0),visibleDeviceCount=filtered.reduce((sum,g)=>sum+g.networks.reduce((x,b)=>x+b.devices.length,0),0);
  stats.replaceChildren(el('strong','',l.results),el('span','',filtered.filter(g=>g.v).length+' '+l.vlans),el('span','',visibleNetworkCount+' '+l.nets),el('span','',visibleDeviceCount+' '+l.devices));
  if(!p.groups.length){graph.append(el('p','topo-empty',l.empty));return;}
  for(const g of p.groups){
   const vId=g.v?g.v.id:'none',vKey=key('vlan',vId);
   const group=el('div','topo-group'), branches=el('div','topo-branches');
   const vInfo={kind:'vlan',key:vKey,vKey,v:g.v};
   const vNode=node('vlan',vId,g.v?'VLAN '+g.v.tag:l.none,g.v?.name??l.unassigned,vInfo);
   const wrap=el('div','topo-vlan-anchor');wrap.append(vNode);group.append(wrap,branches);
   if(!g.networks.length)branches.append(el('p','topo-empty-branch',l.emptyVlan));
   for(const b of g.networks){
    const n=b.n,nKey=key('net',n.id),info={kind:'net',key:nKey,vKey,nKey,v:g.v,n};
    const branch=el('div','topo-branch'), anchor=el('div','topo-net-anchor'), hosts=el('div','topo-hosts');
    anchor.append(node('net',n.id,n.name,n.cidr,info));branch.append(anchor,hosts);branches.append(branch);
    if(!b.devices.length)hosts.append(el('p','topo-empty-branch',l.emptyNetwork));
    const limit=expanded.get(n.id)||8;
    for(const d of b.devices.slice(0,limit))hosts.append(node('device',d.id,d.name,d.ip,{kind:'device',key:key('device',d.id),vKey,nKey,v:g.v,n,d}));
    if(b.devices.length>limit){const more=button('topo-more',l.more+' ('+(b.devices.length-limit)+')',()=>{expanded.set(n.id,limit+8);render();const target=graph.querySelectorAll('.topo-node');for(const t of target)if(t.dataset.key===key('device',b.devices[limit].id)){t.focus();break;}});hosts.append(more);}
   }
   graph.append(group);
  }
  if(p.pages>1){
   const prev=button('secondary-button',l.prev,()=>{currentPage--;render();q.focus();});prev.disabled=p.current===0;
   const next=button('secondary-button',l.next,()=>{currentPage++;render();q.focus();});next.disabled=p.current===p.pages-1;
   pages.append(prev,el('span','',l.page+' '+(p.current+1)+' '+l.of+' '+p.pages),next);
  }
 }
 function refresh(){currentPage=0;expanded.clear();filtered=filter(groups,{query:q.value,vlan:vlan.value,family:family.value});render();}
 q.addEventListener('input',refresh);vlan.addEventListener('change',refresh);family.addEventListener('change',refresh);refresh();
}
const api={build,filter,pageGroups,mount};
if(typeof module!=='undefined'&&module.exports)module.exports=api;
else {
 root.NetworkTopology=api;
 const panel=document.getElementById('topology-panel'),data=document.getElementById('topology-data');
 if(panel&&data)mount(panel,JSON.parse(data.textContent),id=>{window.location.href='?view=map&network='+encodeURIComponent(id);});
}
})(typeof window==='undefined'?globalThis:window);
