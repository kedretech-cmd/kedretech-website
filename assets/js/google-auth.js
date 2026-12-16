(function(){
 var el=document.getElementById('kt-google-btn'); if(!el) return;
 var err=document.getElementById('kt-google-err');
 function fail(m){ if(err){err.textContent=m;err.hidden=false;} }
 function init(){
   if(!window.google||!google.accounts||!google.accounts.id){ setTimeout(init,200); return; }
   google.accounts.id.initialize({client_id:el.dataset.clientId,ux_mode:'redirect',login_uri:location.origin+el.dataset.action,callback:function(resp){
     var body=new URLSearchParams(); body.set('_csrf',el.dataset.csrf); body.set('credential',resp.credential||'');
     fetch(el.dataset.action,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},body:body.toString(),credentials:'same-origin'})
       .then(function(r){return r.json();})
       .then(function(d){ if(d&&d.ok){location.href=d.redirect||'/account';} else fail((d&&d.error)||'Google sign-in failed. Try again.'); })
       .catch(function(){fail('Google sign-in failed. Try again.');});
   }});
   google.accounts.id.renderButton(el,{type:'standard',theme:'outline',size:'large',text:'continue_with',shape:'rectangular',logo_alignment:'left',width:Math.min(400,el.parentElement.clientWidth||320)});
 }
 init();
})();
