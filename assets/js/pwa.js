(function(){
  if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('/sw.js',{scope:'/'}).catch(()=>{}));}
  let deferred=null;
  const dismissed=()=>{try{return Date.now()-+(localStorage.getItem('kt-pwa-dismissed')||0)<7*864e5}catch(e){return false}};
  const installed=()=>window.matchMedia('(display-mode: standalone)').matches||navigator.standalone;
  function banner(){
    if(!deferred||dismissed()||installed()||document.getElementById('kt-install'))return;
    const d=document.createElement('div');d.id='kt-install';d.setAttribute('role','dialog');d.setAttribute('aria-label','KEDRE TECH መተግበሪያ ጫን');
    d.style.cssText='position:fixed;left:12px;right:12px;bottom:12px;z-index:9999;background:#0F2733;color:#fff;border-radius:16px;padding:14px;display:flex;gap:12px;align-items:center;box-shadow:0 10px 30px rgba(0,0,0,.35);font-family:system-ui,sans-serif';
    d.innerHTML='<img src="/assets/img/kedre-icon.png" alt="" width="48" height="48" style="border-radius:12px"><div style="flex:1;min-width:0"><strong>KEDRE TECH መተግበሪያ</strong><div style="font-size:14px;opacity:.9">በስልክዎ ላይ ጫነው በፍጥነት ይክፈቱ</div></div><button id="kt-install-btn" style="background:#0d6efd;color:#fff;border:0;border-radius:10px;padding:10px 16px;font-weight:700">ጫን</button><button id="kt-install-x" aria-label="ዝጋ" style="background:transparent;color:#fff;border:0;font-size:22px;padding:4px">×</button>';
    document.body.appendChild(d);
    d.querySelector('#kt-install-btn').onclick=async()=>{d.remove();deferred.prompt();await deferred.userChoice;deferred=null;};
    d.querySelector('#kt-install-x').onclick=()=>{try{localStorage.setItem('kt-pwa-dismissed',Date.now())}catch(e){} d.remove();};
  }
  window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();deferred=e;setTimeout(banner,1200);});
  window.addEventListener('appinstalled',()=>{const d=document.getElementById('kt-install');if(d)d.remove();deferred=null;});
})();
