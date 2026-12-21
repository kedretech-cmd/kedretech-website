(function(){
  if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('/sw.js',{scope:'/',updateViaCache:'none'}).then(r=>r.update()).catch(()=>{}));}
  let deferred=null;
  const dismissed=()=>{try{return Date.now()-+(localStorage.getItem('kt-pwa-dismissed')||0)<7*864e5}catch(e){return false}};
  const installed=()=>window.matchMedia('(display-mode: standalone)').matches||navigator.standalone;
  function banner(){
    if(!deferred||dismissed()||installed()||document.getElementById('kt-install'))return;
    const d=document.createElement('div');d.id='kt-install';d.setAttribute('role','dialog');d.setAttribute('aria-label','KEDRE TECH መተግበሪያ ጫን');
    d.style.cssText='position:fixed;left:12px;right:12px;bottom:12px;z-index:9999;background:#1d1033;color:#fff;border-radius:16px;padding:14px;display:flex;gap:12px;align-items:center;box-shadow:0 10px 30px rgba(0,0,0,.35);font-family:"Noto Sans Ethiopic",system-ui,sans-serif';
    d.innerHTML='<img src="/assets/img/kedre-icon.png" alt="" width="48" height="48" style="border-radius:12px"><div style="flex:1;min-width:0"><strong>KEDRE TECH መተግበሪያ</strong><div style="font-size:14px;opacity:.9">በስልክዎ ላይ ጫነው በፍጥነት ይክፈቱ</div></div><button id="kt-install-btn" style="background:#6d28d9;color:#fff;border:0;border-radius:10px;padding:10px 16px;font-weight:700">ጫን</button><button id="kt-install-x" aria-label="ዝጋ" style="background:transparent;color:#fff;border:0;font-size:22px;padding:4px">×</button>';
    document.body.appendChild(d);
    d.querySelector('#kt-install-btn').onclick=async()=>{d.remove();deferred.prompt();await deferred.userChoice;deferred=null;};
    d.querySelector('#kt-install-x').onclick=()=>{try{localStorage.setItem('kt-pwa-dismissed',Date.now())}catch(e){} d.remove();};
  }
  window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();deferred=e;setTimeout(banner,1200);});
  window.addEventListener('appinstalled',()=>{const d=document.getElementById('kt-install');if(d)d.remove();deferred=null;});
})();

/* Blog notifications: prompt in browser AND installed PWA (standalone), plus always-visible bell buttons. */
(function(){
  const standalone=window.matchMedia('(display-mode: standalone)').matches||window.matchMedia('(display-mode: fullscreen)').matches||navigator.standalone===true;
  const bells=[...document.querySelectorAll('[data-kt-push]')];
  const supported=('serviceWorker' in navigator)&&('PushManager' in window)&&('Notification' in window);
  function paint(){
    bells.forEach(b=>{
      const label=b.querySelector('[data-kt-push-label]');
      const icon=b.querySelector('i');
      if(!supported){ if(label)label.textContent='ማሳወቂያ አይደገፍም'; b.disabled=true; return; }
      if(Notification.permission==='granted'){ if(label)label.textContent='ማሳወቂያ በርቷል ✓'; if(icon)icon.className='bi bi-bell-fill me-1'; b.setAttribute('aria-label','ማሳወቂያ በርቷል'); }
      else if(Notification.permission==='denied'){ if(label)label.textContent='ማሳወቂያ ተዘግቷል'; if(icon)icon.className='bi bi-bell-slash me-1'; }
      else { if(label&&!label.textContent.includes('አዲስ'))label.textContent='አሳውቀኝ'; }
    });
  }
  if(!supported){paint();return;}
  const csrf=(document.querySelector('meta[name="csrf-token"]')||{}).content||'';
  const key64=s=>{const p='='.repeat((4-s.length%4)%4);const b=(s+p).replace(/-/g,'+').replace(/_/g,'/');const r=atob(b);return Uint8Array.from(r,c=>c.charCodeAt(0));};
  async function subscribe(){
    const reg=await navigator.serviceWorker.ready;
    let sub=await reg.pushManager.getSubscription();
    if(!sub){
      const r=await fetch('/api/push/key',{headers:{Accept:'application/json'}});
      const j=await r.json(); if(!j.publicKey)return false;
      sub=await reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:key64(j.publicKey)});
    }
    const fd=new FormData(); fd.append('subscription',JSON.stringify(sub));
    const res=await fetch('/api/push/subscribe',{method:'POST',body:fd,credentials:'same-origin',headers:{'X-CSRF-Token':csrf,Accept:'application/json'}});
    return res.ok;
  }
  window.ktEnablePush=async()=>{
    const perm=await Notification.requestPermission(); paint();
    if(perm==='granted'){ const ok=await subscribe(); paint(); return ok; }
    if(perm==='denied') alert('ማሳወቂያ ተዘግቷል። ስልክዎ Settings → Apps → KEDRE TECH → Notifications ላይ አብሩት።');
    return false;
  };
  bells.forEach(b=>b.addEventListener('click',async()=>{
    if(Notification.permission==='granted'){ try{await subscribe();}catch(e){} paint(); return; }
    try{await window.ktEnablePush();}catch(e){}
    const d=document.getElementById('kt-push'); if(d)d.remove();
  }));
  paint();
  if(Notification.permission==='granted'){ subscribe().then(paint).catch(()=>{}); return; }
  if(Notification.permission!=='default')return;
  // Separate dismissal for installed PWA so a browser dismissal never hides it in the app.
  const dismissKey=standalone?'kt-push-dismissed-pwa':'kt-push-dismissed';
  try{ if(Date.now()-+(localStorage.getItem(dismissKey)||0)<14*864e5)return; }catch(e){}
  let tries=0;
  function show(){
    if(document.getElementById('kt-push'))return;
    if(document.getElementById('kt-install')&&++tries<12){ setTimeout(show,5000); return; }
    const d=document.createElement('div'); d.id='kt-push'; d.setAttribute('role','dialog'); d.setAttribute('aria-label','KEDRE TECH ማሳወቂያ');
    d.style.cssText='position:fixed;left:12px;right:12px;bottom:12px;z-index:9998;background:#1d1033;color:#fff;border-radius:16px;padding:14px;display:flex;gap:12px;align-items:center;box-shadow:0 10px 30px rgba(0,0,0,.35);font-family:"Noto Sans Ethiopic",system-ui,sans-serif;max-width:520px;margin:0 auto';
    d.innerHTML='<img src="/assets/img/kedre-icon.png" alt="" width="48" height="48" style="border-radius:12px"><div style="flex:1;min-width:0"><strong>KEDRE TECH</strong><div style="font-size:14px;opacity:.92">አዲስ ጽሑፍ ሲወጣ ማሳወቂያ ይደርስዎ?</div></div><button id="kt-push-btn" style="background:#6d28d9;color:#fff;border:0;border-radius:10px;padding:10px 14px;font-weight:700">አዎ፣ አሳውቀኝ</button><button id="kt-push-x" aria-label="ዝጋ" style="background:transparent;color:#fff;border:0;font-size:22px;padding:4px">×</button>';
    document.body.appendChild(d);
    d.querySelector('#kt-push-btn').onclick=async()=>{ d.remove(); try{await window.ktEnablePush();}catch(e){} };
    d.querySelector('#kt-push-x').onclick=()=>{ try{localStorage.setItem(dismissKey,Date.now());}catch(e){} d.remove(); };
  }
  setTimeout(show, standalone?1500:15000);
})();
