/* Minimal single-file app: auth, routing, storage helpers */
(function(){
  const BRANCHES=[
    'TAP Kota Lubuklinggau','TAP Musi Rawas','TAP Musi Rawas Utara','TAP Lahat','TAP Kota Pagar Alam','TAP Empat Lawang Tebing','TAP Empat Lawang Pendopo'
  ];

  function $(s,el=document){return el.querySelector(s)}
  function save(key,obj){localStorage.setItem(key,JSON.stringify(obj))}
  function load(key,def){try{return JSON.parse(localStorage.getItem(key))||def}catch(e){return def}}

  function getBasePath(){
    // detect if site is served from /sintel-indonesia or from root
    const known = '/sintel-indonesia';
    try{
      if(location.pathname.indexOf(known) === 0) return known;
      if(location.pathname.indexOf(known) > 0) return known;
    }catch(e){}
    return '';
  }

  let useAPI = false;
  async function apiPing(){
    try{const r = await fetch('/api/ping.php'); if(r.ok){useAPI=true;return true}}catch(e){}
    useAPI=false; return false;
  }

  async function apiFetch(path,opts){
    opts = opts || {};
    opts.headers = Object.assign({'Content-Type':'application/json'}, opts.headers||{});
    const base = getBasePath();
    const url = base + '/api/' + path;
    const res = await fetch(url, Object.assign({credentials:'same-origin'}, opts));
    return res.json();
  }

  // login page
  const loginForm = $('#loginForm');
  if(loginForm){
    loginForm.addEventListener('submit',async e=>{
      e.preventDefault();
      const f = new FormData(loginForm);
      const username = f.get('username');
      const password = f.get('password');
      const branch = f.get('branch');
      await apiPing();
      const base = getBasePath();
      if(useAPI){
        try{
          const resp = await apiFetch('login.php', {method:'POST',body:JSON.stringify({username,password})});
          if(!resp.ok){ alert(resp.error||'Login gagal'); return }
          const user = resp.user;
          const session = {username:user.username,role:user.role,branches:(user.branches==='all'?BRANCHES:user.branches),display:user.display,selectedBranch:branch};
          save('session',session);
          location.href = base + '/dashboard/';
        }catch(err){alert('Login error');}
      } else {
        // fallback to local/demo users
        const demo = [{username:'admin',password:'admin',role:'Administrator',branches:['all'],display:'Administrator'},{username:'manager',password:'manager',role:'Manager',branches:['all'],display:'Manager'},{username:'spv_lubuk',password:'spv123',role:'SPV',branches:['TAP Kota Lubuklinggau'],display:'SPV Lubuklinggau'},{username:'admin_pagar',password:'adminp',role:'Admin',branches:['TAP Kota Pagar Alam'],display:'Admin Pagar Alam'}];
        const user = demo.find(u=>u.username===username && u.password===password);
        if(!user){alert('Kredensial salah');return}
        const session = {username:user.username,role:user.role,branches:(user.branches.includes('all')?BRANCHES:user.branches),display:user.display||user.username,selectedBranch:branch};
        save('session',session);
        location.href = base + '/dashboard/';
      }
    });
  }

  // If on a content page, initialize layout interactions
  async function initShell(){
    await apiPing();
    const session = load('session',null);
    if(!session){return}
    // render user name
    const userEls = document.querySelectorAll('.user-display');
    userEls.forEach(el=>el.textContent = session.display + ' — ' + session.role);
    // render branch menu if present
    const branchSel = document.querySelectorAll('.branch-select');
    branchSel.forEach(sel=>{
      sel.innerHTML = '';
      session.branches.forEach(b=>{
        const opt=document.createElement('option');opt.value=b;opt.textContent=b;sel.appendChild(opt);
      });
      if(session.branches.length===1) sel.disabled=true;
    });

    // logout
    const logout = document.getElementById('logoutBtn');
    if(logout) logout.addEventListener('click',async ()=>{ const base = getBasePath(); if(useAPI){ await fetch(base + '/api/logout.php',{credentials:'same-origin'}); } localStorage.removeItem('session'); location.href= base + '/'; });

    // add floating "Kembali ke Menu" button at bottom-left
    (function addFloatingBackButton(){
      const id = 'backToMenuBtn';
      if(document.getElementById(id)) return;
      const base = getBasePath();
      const a = document.createElement('a');
      a.id = id;
      a.className = 'back-menu-btn';
      a.href = base + '/dashboard/';
      a.innerHTML = '<span class="btn-icon">🏠</span><span class="btn-text">Kembali ke Menu</span>';
      a.setAttribute('aria-label','Kembali ke Menu');
      a.title = 'Kembali ke Menu';
      a.addEventListener('click', function(e){
        // allow normal navigation
      });
      document.body.appendChild(a);
    })();

    // Show/hide inputs based on role
    const role = session.role;
    if(role==='Administrator' || role==='Manager'){
      document.documentElement.classList.add('can-edit-all');
    } else {
      document.documentElement.classList.remove('can-edit-all');
    }

    // data source
    window.appData = load('appData',{stocks:[],sales:[]});

    // bind save stock form
    const stockForm = document.getElementById('stockInForm');
    if(stockForm){
      stockForm.addEventListener('submit',async e=>{
        e.preventDefault();
        const fd = new FormData(stockForm);
        const item = {branch:fd.get('branch'),sku:fd.get('sku'),desc:fd.get('desc'),qty:parseInt(fd.get('qty')||0)};
        if(useAPI){
          await apiFetch('stock.php',{method:'POST',body:JSON.stringify(item)});
          alert('Stock masuk disimpan (server)'); stockForm.reset(); await renderStockList();
        } else {
          item.id=Date.now(); item.date=new Date().toISOString(); window.appData.stocks.push(item); save('appData',window.appData); alert('Stock masuk disimpan'); stockForm.reset(); renderStockList();
        }
      });
    }

    const salesForm = document.getElementById('salesForm');
    if(salesForm){
      salesForm.addEventListener('submit',async e=>{
        e.preventDefault();
        const fd = new FormData(salesForm);
        const sale = {branch:fd.get('branch'),sku:fd.get('sku'),price:parseFloat(fd.get('price')||0),qty:parseInt(fd.get('qty')||0)};
        if(useAPI){
          await apiFetch('sales.php',{method:'POST',body:JSON.stringify(sale)});
          alert('Penjualan disimpan (server)'); salesForm.reset(); await renderSalesList();
        } else {
          sale.id=Date.now(); sale.date=new Date().toISOString(); window.appData.sales.push(sale); save('appData',window.appData); alert('Penjualan disimpan'); salesForm.reset(); renderSalesList();
        }
      });
    }

    async function renderStockList(){
      const list = document.getElementById('stockList');
      if(!list) return;
      list.innerHTML = '';
      if(useAPI){
        try{const res = await apiFetch('stock.php'); const rows = res.stocks||[]; rows.forEach(s=>{const tr=document.createElement('tr'); tr.innerHTML = `<td>${s.created_at}</td><td>${s.branch}</td><td>${s.sku}</td><td>${s.description||''}</td><td>${s.qty}</td>`; list.appendChild(tr);});}catch(e){list.innerHTML='<tr><td colspan="5">Error loading</td></tr>'}
      } else {
        (window.appData.stocks||[]).forEach(s=>{const tr=document.createElement('tr'); tr.innerHTML = `<td>${s.date||''}</td><td>${s.branch}</td><td>${s.sku}</td><td>${s.desc||''}</td><td>${s.qty}</td>`; list.appendChild(tr);});
      }
    }

    async function renderSalesList(){
      const list = document.getElementById('salesList');
      if(!list) return;
      list.innerHTML = '';
      if(useAPI){
        try{const res = await apiFetch('sales.php'); const rows = res.sales||[]; rows.forEach(s=>{const tr=document.createElement('tr'); tr.innerHTML = `<td>${s.created_at}</td><td>${s.branch}</td><td>${s.sku}</td><td>${s.qty}</td><td>${parseFloat(s.price).toFixed(2)}</td><td>${(s.qty*parseFloat(s.price)).toFixed(2)}</td>`; list.appendChild(tr);});}catch(e){list.innerHTML='<tr><td colspan="6">Error loading</td></tr>'}
      } else {
        (window.appData.sales||[]).forEach(s=>{const tr=document.createElement('tr'); tr.innerHTML = `<td>${s.date||''}</td><td>${s.branch}</td><td>${s.sku}</td><td>${s.qty}</td><td>${s.price}</td><td>${(s.qty*s.price).toFixed(2)}</td>`; list.appendChild(tr);});
      }
    }

    await renderStockList(); await renderSalesList();
  }

  // init on DOM ready
  document.addEventListener('DOMContentLoaded',()=>{
    initShell();
  });

})();
