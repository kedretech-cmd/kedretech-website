const CACHE='kedre-tech-v3';
const CORE=['/offline.html','/manifest.webmanifest','/assets/img/kedre-icon.png','/icon.svg'];
self.addEventListener('install',e=>{e.waitUntil(caches.open(CACHE).then(c=>c.addAll(CORE)).then(()=>self.skipWaiting()))});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==CACHE).map(x=>caches.delete(x)))).then(()=>self.clients.claim()))});
self.addEventListener('fetch',e=>{
  const r=e.request; if(r.method!=='GET')return;
  const u=new URL(r.url); if(u.origin!==location.origin)return;
  if(r.mode==='navigate'){
    e.respondWith(fetch(r).then(res=>{const c=res.clone();caches.open(CACHE).then(x=>x.put(r,c));return res}).catch(()=>caches.match(r).then(m=>m||caches.match('/offline.html'))));
    return;
  }
  if(/\.(css|js|png|jpg|jpeg|webp|woff2|svg|ico)$/.test(u.pathname)){
    e.respondWith(caches.match(r).then(m=>m||fetch(r).then(res=>{const c=res.clone();caches.open(CACHE).then(x=>x.put(r,c));return res})));
  }
});
self.addEventListener('push',e=>{
  let d={title:'KEDRE TECH',body:'አዲስ ጽሑፍ ወጥቷል',url:'/blog'};
  try{if(e.data)d=Object.assign(d,e.data.json());}catch(_){}
  e.waitUntil(self.registration.showNotification(d.title||'KEDRE TECH',{
    body:d.body||'',icon:d.icon||'/assets/img/kedre-icon.png',badge:d.badge||'/assets/img/kedre-icon.png',
    data:{url:d.url||'/blog'},tag:'kedre-blog',renotify:true
  }));
});
self.addEventListener('notificationclick',e=>{
  e.notification.close();
  const url=(e.notification.data&&e.notification.data.url)||'/blog';
  e.waitUntil(clients.matchAll({type:'window',includeUncontrolled:true}).then(cs=>{
    for(const c of cs){if('focus' in c){c.navigate(url);return c.focus();}}
    return clients.openWindow(url);
  }));
});
