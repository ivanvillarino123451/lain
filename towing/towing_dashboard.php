<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: login.php"); exit();
}
$user_email    = $_SESSION['email']    ?? 'user@vesesc.com';
$user_name     = $_SESSION['fullname'] ?? explode('@', $user_email)[0];
$user_initials = strtoupper(substr($user_name,0,1).(strpos($user_name,' ')?substr($user_name,strpos($user_name,' ')+1,1):''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>VESESC — Vehicle Owner</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
</head>
<body>

<header>
  <div class="logo"><i class="fa-solid fa-bolt"></i><span>VE<em>S</em>ESC</span></div>
  <div class="h-right">
    <button class="h-btn" onclick="showPage('notifications')" style="position:relative;"><i class="fa-regular fa-bell"></i><span class="notif-dot"></span></button>
    <button class="h-btn" onclick="showPage('chat')"><i class="fa-regular fa-comment-dots"></i></button>
    <a href="logout.php" class="h-btn"><i class="fa-solid fa-right-from-bracket"></i></a>
    <div class="avatar" onclick="showPage('profile')"><?= htmlspecialchars($user_initials ?: 'U') ?></div>
  </div>
</header>

<!-- ═══ HOME ═══ -->
<div class="page active" id="page-home">
  <div class="hero">
    <h1>Hello, <?= htmlspecialchars(ucwords($user_name)) ?>! 👋</h1>
    <p>What does your vehicle need today?</p>
    <div class="search-box"><i class="fas fa-search"></i><input type="text" id="search-input" placeholder="Search services, mechanics, shops…"></div>
  </div>

  <div class="cats">
    <button class="cat active" data-filter="all">All</button>
    <button class="cat" data-filter="mechanic">Mechanic</button>
    <button class="cat" data-filter="repair">Repair Shop</button>
    <button class="cat" data-filter="towing">Towing</button>
    <button class="cat" data-filter="carwash">Car Wash</button>
    <button class="cat" data-filter="fuel">Fuel Station</button>
    <button class="cat" data-filter="tyres">Tyre Shop</button>
  </div>

  <section class="sec">
    <div class="sec-hd"><h2>📍 Nearby Providers</h2><button class="radius-btn lnk" id="radius-btn">Radius: 3 km</button></div>
    <div class="maps-layout">
      <div class="shops-panel">
        <div class="panel-hd"><span>Results</span><span id="shop-count">Loading…</span></div>
        <div class="shops-list" id="shops-list"><div id="empty-state" style="display:none;padding:30px;text-align:center;color:#bbb;font-size:12px;"><i class="fa-solid fa-store-slash" style="font-size:28px;margin-bottom:8px;display:block;"></i>No shops found.</div></div>
      </div>
      <div class="map-pane">
        <div id="map"></div>
        <div id="map-status" class="locating"><span class="sdot"></span><span id="status-text">Getting location…</span></div>
        <div class="map-ctrls">
          <button class="mc-btn" id="btn-recenter"><i class="fa-solid fa-location-crosshairs"></i></button>
          <button class="mc-btn" id="btn-refresh"><i class="fa-solid fa-rotate"></i></button>
        </div>
        <div id="map-loader"><div class="spin"></div><p>Finding shops…</p></div>
      </div>
    </div>
  </section>

  <section class="sec">
    <div class="sec-hd"><h2>⭐ Featured Providers</h2><a href="#" onclick="showPage('browse')">See all</a></div>
    <div class="cards">
      <div class="card gold"><img src="https://images.unsplash.com/photo-1619642751034-765dfdf7c58e?w=600" alt=""><div class="card-body"><span class="ftag ora"><i class="fa-solid fa-clock"></i> 24 HOURS</span><h3>JLM Towing 24/7</h3><p class="fmeta">⭐ 5.0 • Open 24/7</p><span class="floc">📍 Spolarium St, Cebu</span><p class="fprice">₱1,200 Starting</p><a href="book.php?id=v1" class="fbook">Book Now</a></div></div>
      <div class="card"><img src="https://images.unsplash.com/photo-1487754180451-c456f719a1fc?w=600" alt=""><div class="card-body"><span class="ftag red">MECHANIC</span><h3>Mike's Auto Repair</h3><p class="fmeta">⭐ 4.9 • Open</p><span class="floc">📍 Mabolo, Cebu City</span><p class="fprice">₱350 Starting</p><a href="book.php?id=v2" class="fbook">Book Now</a></div></div>
      <div class="card"><img src="https://images.unsplash.com/photo-1632823469850-2f77dd9c7f93?w=600" alt=""><div class="card-body"><span class="ftag red">REPAIR SHOP</span><h3>Pro Fix Garage</h3><p class="fmeta">⭐ 4.8 • Open</p><span class="floc">📍 Mandaue, Cebu</span><p class="fprice">₱8,500 Starting</p><a href="book.php?id=v3" class="fbook">Book Now</a></div></div>
    </div>
  </section>

  <section class="sec">
    <div class="sec-hd"><h2>🕒 Recent Bookings</h2><button class="lnk" onclick="showPage('bookings')">History</button></div>
    <div class="bk-card">
      <div class="bk-left"><div class="bk-icon">🔧</div><div class="bk-info"><h3>Mike's Auto Repair</h3><p>Oil Change • Jun 15</p></div></div>
      <div class="bk-right"><div class="bk-price">₱375</div><span class="bk-status st-completed">Completed</span></div>
    </div>
  </section>
</div>

<!-- ═══ BROWSE ═══ -->
<div class="page" id="page-browse">
  <div style="background:var(--grad);padding:20px 18px 24px;color:#fff;">
    <h2 style="font-size:18px;font-weight:800;margin-bottom:12px;">🔍 Browse Providers</h2>
    <div class="search-box"><i class="fas fa-search"></i><input type="text" id="browse-search" placeholder="Search providers…"></div>
  </div>
  <div style="padding:14px 18px;display:flex;gap:8px;overflow-x:auto;">
    <select style="border:1.5px solid #eee;border-radius:10px;padding:8px 12px;font-family:'Poppins',sans-serif;font-size:12px;font-weight:600;color:#333;outline:none;">
      <option>All Services</option><option>Mechanic</option><option>Repair Shop</option><option>Towing</option><option>Home Garage</option>
    </select>
    <select style="border:1.5px solid #eee;border-radius:10px;padding:8px 12px;font-family:'Poppins',sans-serif;font-size:12px;font-weight:600;color:#333;outline:none;">
      <option>Sort: Rating</option><option>Sort: Price ↑</option><option>Sort: Distance</option>
    </select>
    <select style="border:1.5px solid #eee;border-radius:10px;padding:8px 12px;font-family:'Poppins',sans-serif;font-size:12px;font-weight:600;color:#333;outline:none;">
      <option>Availability: All</option><option>Open Now</option><option>24/7</option>
    </select>
  </div>
  <div style="padding:0 18px 18px;" id="browse-results">
    <?php
    $browse = [
      ['JLM Towing 24/7','Towing','5.0','₱1,200','Spolarium St','Open 24/7','🚛'],
      ["Mike's Auto Repair",'Mechanic','4.9','₱350','Mabolo','Mon-Sat 8am-6pm','🔧'],
      ['Pro Fix Garage','Repair Shop','4.8','₱8,500','Mandaue','Mon-Sat 8am-5pm','🏪'],
      ['Ace Quick Fix','Repair Shop','4.7','₱500','Labangon','Mon-Fri 8am-6pm','🔩'],
      ['Dan Mobile Wrench','Mechanic','4.6','₱400','Talamban','Everyday 7am-7pm','⚙️'],
    ];
    foreach($browse as $b): ?>
    <div style="background:#fff;border-radius:13px;padding:14px 15px;box-shadow:0 2px 8px rgba(0,0,0,.06);margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;">
      <div style="display:flex;align-items:center;gap:11px;">
        <div style="width:44px;height:44px;background:#fde8e8;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;"><?= $b[6] ?></div>
        <div>
          <div style="font-size:13px;font-weight:700;"><?= $b[0] ?></div>
          <div style="font-size:10px;color:#999;margin-top:2px;">⭐ <?= $b[2] ?> • <?= $b[1] ?> • <?= $b[5] ?></div>
          <div style="font-size:10px;color:#bbb;margin-top:2px;">📍 <?= $b[3] ?></div>
        </div>
      </div>
      <div style="text-align:right;">
        <div style="font-size:14px;font-weight:800;color:var(--c);"><?= $b[3] ?></div>
        <a href="book.php" style="display:block;margin-top:6px;background:var(--c);color:#fff;border-radius:8px;padding:6px 12px;font-size:10px;font-weight:700;text-decoration:none;">Book</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- ═══ BOOKINGS ═══ -->
<div class="page" id="page-bookings">
  <div style="padding:20px 18px;">
    <h2 style="font-size:16px;font-weight:800;margin-bottom:14px;">📋 My Bookings</h2>
    <div style="display:flex;gap:0;background:#f0f0f5;border-radius:12px;padding:3px;margin-bottom:14px;" id="bk-tabs">
      <button onclick="filterBk('all',this)" style="flex:1;border:none;background:#fff;border-radius:9px;padding:8px 4px;font-family:'Poppins',sans-serif;font-size:11px;font-weight:700;color:var(--c);cursor:pointer;box-shadow:0 2px 6px rgba(0,0,0,.1);">All</button>
      <button onclick="filterBk('active',this)" style="flex:1;border:none;background:none;border-radius:9px;padding:8px 4px;font-family:'Poppins',sans-serif;font-size:11px;font-weight:600;color:#888;cursor:pointer;">Active</button>
      <button onclick="filterBk('completed',this)" style="flex:1;border:none;background:none;border-radius:9px;padding:8px 4px;font-family:'Poppins',sans-serif;font-size:11px;font-weight:600;color:#888;cursor:pointer;">Done</button>
    </div>
    <div id="bk-list"></div>
  </div>
</div>

<!-- ═══ CHAT ═══ -->
<div class="page" id="page-chat">
  <div style="padding:18px;"><h2 style="font-size:16px;font-weight:800;margin-bottom:14px;">💬 Messages</h2></div>
  <div class="chat-list" style="padding:0 18px;">
    <?php $chats=[['Mike\'s Auto','Last: Your car is ready!','#1565C0','MA','2 min'],["JLM Towing","Last: Driver is on the way",'#E65100','JL','1 hr'],['Pro Fix Garage','Last: Parts are ordered','#2E7D32','PF','Yesterday']];
    foreach($chats as $c): ?>
    <div class="chat-item" onclick="toast('Opening chat…')">
      <div class="chat-avatar" style="background:<?= $c[2] ?>;"><?= $c[3] ?></div>
      <div class="chat-info"><h3><?= $c[0] ?></h3><p><?= $c[1] ?></p></div>
      <div class="chat-time"><?= $c[4] ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- ═══ PROFILE ═══ -->
<div class="page" id="page-profile">
  <div style="padding:18px;">
    <h2 style="font-size:16px;font-weight:800;margin-bottom:14px;">👤 My Profile</h2>
    <div class="profile-card">
      <div class="pc-top">
        <div class="pc-avatar"><?= htmlspecialchars($user_initials ?: 'U') ?></div>
        <div><div class="pc-name"><?= htmlspecialchars(ucwords($user_name)) ?></div><div class="pc-sub">Vehicle Owner · VESESC Member</div></div>
      </div>
      <div class="field"><label>FULL NAME</label><input type="text" value="<?= htmlspecialchars(ucwords($user_name)) ?>"></div>
      <div class="field"><label>EMAIL</label><input type="email" value="<?= htmlspecialchars($user_email) ?>"></div>
      <div class="field"><label>PHONE</label><input type="tel" placeholder="+63 9XX XXX XXXX"></div>
      <button class="save-btn" onclick="toast('Profile saved!')">Save Changes</button>
    </div>
    <div class="sec-hd" style="margin-bottom:12px;"><h2>🚗 My Vehicles</h2><button class="lnk" onclick="toast('Add vehicle')">+ Add</button></div>
    <div class="veh-card"><div class="veh-info"><h3>Honda Civic 2020</h3><p>ABC 1234 • Sedan</p></div><span class="veh-badge">Primary</span></div>
    <div style="margin-top:14px;"><div class="sec-hd" style="margin-bottom:12px;"><h2>❤️ Saved Providers</h2></div>
    <?php $favs=[["Mike's Auto Repair",'Mechanic • ⭐4.9'],['JLM Towing 24/7','Towing • ⭐5.0']];
    foreach($favs as $f): ?>
    <div class="fav-card"><div class="fav-info"><h3><?= $f[0] ?></h3><p><?= $f[1] ?></p></div><button class="fav-book" onclick="toast('Booking…')">Book</button></div>
    <?php endforeach; ?>
    </div>
    <div style="margin-top:14px;"><a href="logout.php" style="display:block;text-align:center;padding:12px;background:#fde8e8;color:var(--c);border-radius:12px;font-size:13px;font-weight:700;text-decoration:none;">Sign Out</a></div>
  </div>
</div>

<!-- ═══ NOTIFICATIONS ═══ -->
<div class="page" id="page-notifications">
  <div style="padding:18px;">
    <h2 style="font-size:16px;font-weight:800;margin-bottom:14px;">🔔 Notifications</h2>
    <?php $notifs=[['Mike\'s Auto Repair accepted your booking','2 min ago','✅'],['Your towing request is on the way','15 min ago','🚛'],['Leave a review for Pro Fix Garage','1 hr ago','⭐'],['Payment of ₱375 confirmed','Jun 14','💳']];
    foreach($notifs as $n): ?>
    <div style="background:#fff;border-radius:13px;padding:13px 15px;box-shadow:0 2px 8px rgba(0,0,0,.06);margin-bottom:10px;display:flex;gap:11px;align-items:flex-start;">
      <span style="font-size:20px;"><?= $n[2] ?></span>
      <div><div style="font-size:13px;font-weight:600;"><?= $n[0] ?></div><div style="font-size:11px;color:#bbb;margin-top:3px;"><?= $n[1] ?></div></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<nav>
  <button onclick="showPage('home')" id="nav-home" class="active-nav"><i class="fas fa-home"></i><span>Home</span></button>
  <button onclick="showPage('browse')" id="nav-browse"><i class="fas fa-search"></i><span>Browse</span></button>
  <button class="fab" onclick="showPage('browse')">+</button>
  <button onclick="showPage('bookings')" id="nav-bookings"><i class="fas fa-calendar-check"></i><span>Bookings</span></button>
  <button onclick="showPage('profile')" id="nav-profile"><i class="fas fa-user"></i><span>Profile</span></button>
</nav>
<div id="toast"></div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
/* ── Page nav ── */
function showPage(p){
  document.querySelectorAll('.page').forEach(x=>x.classList.remove('active'));
  document.getElementById('page-'+p).classList.add('active');
  document.querySelectorAll('nav button').forEach(b=>b.classList.remove('active-nav'));
  const nb=document.getElementById('nav-'+p);if(nb)nb.classList.add('active-nav');
  if(p==='home')setTimeout(()=>{if(map)map.invalidateSize();},300);
}
/* ── Toast ── */
function toast(msg,ms=2500){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),ms);}

/* ── Bookings ── */
const BK=[
  {id:1,name:"Mike's Auto Repair",svc:'Oil Change',date:'Jun 15',price:'₱375',status:'completed',icon:'🔧'},
  {id:2,name:'JLM Towing 24/7',svc:'Emergency Tow',date:'Jun 15',price:'₱1,200',status:'on_the_way',icon:'🚛'},
  {id:3,name:'Pro Fix Garage',svc:'Brake Job',date:'Jun 13',price:'₱2,500',status:'pending',icon:'🏪'},
];
const ST={pending:'st-pending',approved:'st-approved',on_the_way:'st-otw',completed:'st-completed'};
const SL={pending:'Pending',approved:'Approved',on_the_way:'On the Way',completed:'Completed'};
function filterBk(f,btn){
  document.querySelectorAll('#bk-tabs button').forEach(b=>{b.style.background='none';b.style.color='#888';b.style.boxShadow='none';});
  btn.style.background='#fff';btn.style.color='var(--c)';btn.style.boxShadow='0 2px 6px rgba(0,0,0,.1)';
  const list=document.getElementById('bk-list');
  const filt=f==='all'?BK:f==='active'?BK.filter(b=>b.status!=='completed'):BK.filter(b=>b.status==='completed');
  list.innerHTML=filt.map(b=>`<div class="bk-card"><div class="bk-left"><div class="bk-icon">${b.icon}</div><div class="bk-info"><h3>${b.name}</h3><p>${b.svc} • ${b.date}</p></div></div><div class="bk-right"><div class="bk-price">${b.price}</div><span class="bk-status ${ST[b.status]}">${SL[b.status]}</span></div></div>`).join('');
}
window.addEventListener('DOMContentLoaded',()=>filterBk('all',document.querySelector('#bk-tabs button')));

/* ── MAP ── */
const PROXY='api/overpass_proxy.php', FALLBACK={lat:10.3157,lng:123.8854}, RADII=[3000,5000];
let rIdx=0,map,userMarker,accCircle,watchId,userLat=null,userLng=null,allProviders=[],allMarkers=[],activeFilter='all',activeSearch='',fetching=false;
const statusEl=document.getElementById('map-status'),statusTxt=document.getElementById('status-text'),loaderEl=document.getElementById('map-loader'),shopsList=document.getElementById('shops-list'),shopCount=document.getElementById('shop-count'),emptyEl=document.getElementById('empty-state');
function setStatus(c,t){statusEl.className=c;statusTxt.textContent=t;}
function mkIcon(color,sz=22){return L.icon({iconUrl:`https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-${color}.png`,shadowUrl:'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',iconSize:[sz,Math.round(sz*1.64)],iconAnchor:[sz/2,Math.round(sz*1.64)],popupAnchor:[0,-Math.round(sz*1.64)],shadowSize:[Math.round(sz*1.64),Math.round(sz*1.64)]});}
const ICON={user:mkIcon('blue',24),osm:mkIcon('red',22),vesesc:mkIcon('gold',26)};
const CAT_MAP={mechanic:['Mechanic','Auto Service'],repair:['Repair Shop'],carwash:['Car Wash'],fuel:['Fuel Station'],tyres:['Tyre Shop'],towing:['Towing']};
function dist(a,b,c,d){const R=6371,dL=(c-a)*Math.PI/180,dG=(d-b)*Math.PI/180,x=Math.sin(dL/2)**2+Math.cos(a*Math.PI/180)*Math.cos(c*Math.PI/180)*Math.sin(dG/2)**2;return R*2*Math.atan2(Math.sqrt(x),Math.sqrt(1-x));}
function starsHtml(n){let h='<div class="stars">';for(let i=1;i<=5;i++)h+=`<i class="fa-solid fa-star${i<=n?'':' empty'}"></i>`;return h+`<span>(${Math.floor(Math.random()*40)+3})</span></div>`;}
function getVisible(){const kw=activeSearch.toLowerCase();return allProviders.filter(p=>{const mc=activeFilter==='all'||(CAT_MAP[activeFilter]||[]).some(c=>p.cat.includes(c)||p.name.toLowerCase().includes(activeFilter));const ms=!kw||p.name.toLowerCase().includes(kw)||p.cat.toLowerCase().includes(kw);return mc&&ms;}).sort((a,b)=>(a._dist||0)-(b._dist||0));}
function render(){const v=getVisible();renderList(v);renderMarkers(v);}
function renderList(visible){shopsList.querySelectorAll('.shop-item').forEach(e=>e.remove());if(!visible.length){emptyEl.style.display='block';shopCount.textContent='0 results';return;}emptyEl.style.display='none';shopCount.textContent=`${visible.length} result${visible.length>1?'s':''}`;visible.forEach(p=>{const el=document.createElement('div');el.className='shop-item';const rating=(3.8+Math.random()*1.2).toFixed(1);let html=`${p._vesesc?'<div class="partner-badge">PARTNER</div>':''}<div class="si-name">${p.name}</div><span class="si-cat ${p._vesesc?'vesesc':'osm'}">${p._vesesc?'VESESC PARTNER':p.cat.toUpperCase()}</span>${starsHtml(Math.round(parseFloat(rating)))}<div class="si-row"><i class="fa-solid fa-location-dot"></i>${p._dist!=null?p._dist.toFixed(1)+' km':''}</div><div class="si-row${p.hours&&p.hours.toLowerCase().includes('24')?' open-yes':''}"><i class="fa-regular fa-clock"></i>${p.hours||'Hours unavailable'}</div>`;if(p.phone)html+=`<div class="si-row"><i class="fa-solid fa-phone"></i>${p.phone}</div>`;html+=`<div class="si-actions"><button class="si-btn book" onclick="window.location='book.php?id=${encodeURIComponent(p.id)}'"><i class="fa-solid fa-calendar-check"></i> Book</button><button class="si-btn dir" onclick="window.open('https://www.openstreetmap.org/directions?to=${p.lat},${p.lng}','_blank')"><i class="fa-solid fa-diamond-turn-right"></i> Dir</button><button class="si-btn fav" onclick="toast('Saved!')"><i class="fa-solid fa-heart"></i></button></div>`;el.innerHTML=html;el.addEventListener('click',()=>{document.querySelectorAll('.shop-item').forEach(i=>i.classList.remove('active-shop'));el.classList.add('active-shop');map.flyTo([p.lat,p.lng],17,{duration:1});const m=allMarkers.find(mk=>mk._pid===p.id);if(m)setTimeout(()=>m.openPopup(),700);});shopsList.insertBefore(el,emptyEl);});}
function renderMarkers(visible){allMarkers.forEach(m=>map.removeLayer(m));allMarkers=[];visible.forEach(p=>{const m=L.marker([p.lat,p.lng],{icon:p._vesesc?ICON.vesesc:ICON.osm}).addTo(map).bindPopup(`<div style="font-family:'Poppins',sans-serif;min-width:150px;"><b style="font-size:13px;color:#111;display:block;margin-bottom:3px;">${p.name}</b><span style="font-size:10px;font-weight:700;padding:2px 7px;border-radius:8px;background:${p._vesesc?'#fde8e8':'#e8f5e9'};color:${p._vesesc?'#c61f2d':'#2e7d32'};display:inline-block;margin-bottom:6px;">${p._vesesc?'VESESC PARTNER':p.cat}</span>${p.phone?`<div style="font-size:11px;color:#555;margin-bottom:4px;">${p.phone}</div>`:''}<a href="book.php?id=${encodeURIComponent(p.id)}" style="display:block;text-align:center;background:#c61f2d;color:#fff;text-decoration:none;padding:6px;font-size:11px;font-weight:700;border-radius:8px;">Book Now</a></div>`,{maxWidth:200});m._pid=p.id;allMarkers.push(m);});}
async function fetchShops(lat,lng){if(fetching)return;fetching=true;loaderEl.style.display='flex';const r=RADII[rIdx];try{const res=await fetch(`${PROXY}?lat=${lat}&lng=${lng}&r=${r}`);const data=await res.json();if(data.error)throw new Error(data.error);const osmList=(data.providers||[]).map(p=>({...p,_vesesc:false,_dist:dist(lat,lng,p.lat,p.lng)}));const vesescList=[{id:'v1',name:"JLM Towing 24/7",cat:'Towing',lat:lat+0.0012,lng:lng-0.0025,phone:'+63 32 000 0001',hours:'Open 24/7',_vesesc:true},{id:'v2',name:"Mike's Auto Repair",cat:'Mechanic',lat:lat+0.0055,lng:lng-0.0061,phone:'+63 32 000 0002',hours:'Mon-Sat 8-6pm',_vesesc:true},{id:'v3',name:"Pro Fix Garage",cat:'Repair Shop',lat:lat-0.0042,lng:lng+0.0048,phone:'+63 32 000 0003',hours:'Mon-Sat 8-5pm',_vesesc:true}].map(p=>({...p,_dist:dist(lat,lng,p.lat,p.lng)}));allProviders=[...vesescList,...osmList];render();setStatus('live',`🟢 Live · ${allProviders.length} shops`);toast(`Found ${osmList.length} shops near you`);}catch(e){setStatus('err','⚠️ Could not load shops');allProviders=[{id:'v1',name:"JLM Towing 24/7",cat:'Towing',lat:lat+0.0012,lng:lng-0.0025,phone:'+63 32 000 0001',hours:'Open 24/7',_vesesc:true,_dist:0.2},{id:'v2',name:"Mike's Auto Repair",cat:'Mechanic',lat:lat+0.0055,lng:lng-0.0061,phone:'+63 32 000 0002',hours:'Mon-Sat 8-6pm',_vesesc:true,_dist:0.7},{id:'v3',name:"Pro Fix Garage",cat:'Repair Shop',lat:lat-0.0042,lng:lng+0.0048,phone:'+63 32 000 0003',hours:'Mon-Sat 8-5pm',_vesesc:true,_dist:0.6}];render();}finally{fetching=false;loaderEl.style.display='none';}}
function updateUser(lat,lng,acc){const ll=[lat,lng];if(!userMarker){userMarker=L.marker(ll,{icon:ICON.user,zIndexOffset:1000}).addTo(map).bindPopup('<b style="color:#0288d1">📍 Your Location</b>');accCircle=L.circle(ll,{radius:acc,color:'#0288d1',fillColor:'#0288d1',fillOpacity:.07,weight:1.5,dashArray:'5 5'}).addTo(map);}else{userMarker.setLatLng(ll);accCircle.setLatLng(ll);accCircle.setRadius(acc);}}
function startTracking(){if(!navigator.geolocation){setStatus('fallback','GPS unavailable');loaderEl.style.display='none';fetchShops(FALLBACK.lat,FALLBACK.lng);return;}setStatus('locating','Getting location…');watchId=navigator.geolocation.watchPosition(pos=>{const{latitude:lat,longitude:lng,accuracy:acc}=pos.coords,first=!userLat;userLat=lat;userLng=lng;updateUser(lat,lng,acc);if(first){map.setView([lat,lng],15);fetchShops(lat,lng);}setStatus('live',`🟢 Live — ±${Math.round(acc)}m`);},err=>{const m=err.code===1?'Denied':err.code===2?'Unavailable':'Timeout';setStatus('fallback',`${m} — Cebu City`);loaderEl.style.display='none';fetchShops(FALLBACK.lat,FALLBACK.lng);},{enableHighAccuracy:true,maximumAge:5000,timeout:12000});}
function init(){map=L.map('map',{zoomControl:false}).setView([FALLBACK.lat,FALLBACK.lng],14);L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(map);setTimeout(()=>map.invalidateSize(),300);startTracking();document.getElementById('btn-recenter').addEventListener('click',()=>{if(userLat){map.flyTo([userLat,userLng],16,{duration:.8});toast('Re-centered');}});document.getElementById('btn-refresh').addEventListener('click',()=>{fetchShops(userLat||FALLBACK.lat,userLng||FALLBACK.lng);});document.getElementById('radius-btn').addEventListener('click',function(){rIdx=(rIdx+1)%RADII.length;this.textContent=`Radius: ${RADII[rIdx]/1000} km`;fetchShops(userLat||FALLBACK.lat,userLng||FALLBACK.lng);toast(`Searching ${RADII[rIdx]/1000} km`);});document.querySelectorAll('.cat').forEach(b=>{b.addEventListener('click',()=>{document.querySelectorAll('.cat').forEach(x=>x.classList.remove('active'));b.classList.add('active');activeFilter=b.dataset.filter;render();});});document.getElementById('search-input').addEventListener('input',function(){activeSearch=this.value.trim();render();});}
window.addEventListener('DOMContentLoaded',init);
window.addEventListener('beforeunload',()=>{if(watchId!=null)navigator.geolocation.clearWatch(watchId);});
</script>
</body>
</html>
<style>
:root{--c:#c61f2d;--grad:linear-gradient(135deg,#c61f2d,#8b0000);}
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}
body{background:#f2f2f7;color:#111;padding-bottom:80px;}
/* PAGE SYSTEM */
.page{display:none;} .page.active{display:block;}
/* HEADER */
header{background:#fff;padding:12px 18px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 8px rgba(0,0,0,.08);position:sticky;top:0;z-index:600;}
.logo{display:flex;gap:8px;align-items:center;color:var(--c);font-size:19px;font-weight:800;letter-spacing:2px;}
.logo em{font-style:normal;color:#111;}
.h-right{display:flex;align-items:center;gap:10px;}
.h-btn{background:none;border:none;color:var(--c);font-size:17px;cursor:pointer;opacity:.7;text-decoration:none;transition:.2s;position:relative;}
.h-btn:hover{opacity:1;}
.notif-dot{position:absolute;top:-2px;right:-2px;width:7px;height:7px;background:#c61f2d;border-radius:50%;}
.avatar{width:37px;height:37px;background:var(--grad);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;cursor:pointer;flex-shrink:0;}
/* HERO */
.hero{background:var(--grad);color:#fff;padding:26px 18px 30px;position:relative;overflow:hidden;}
.hero::after{content:'';position:absolute;right:-40px;top:-40px;width:180px;height:180px;background:rgba(255,255,255,.06);border-radius:50%;}
.hero h1{font-size:24px;font-weight:800;}
.hero p{font-size:12px;opacity:.8;margin-top:4px;}
.search-box{margin-top:16px;background:#fff;border-radius:50px;padding:11px 18px;display:flex;align-items:center;box-shadow:0 4px 20px rgba(0,0,0,.2);}
.search-box i{color:#bbb;font-size:13px;}
.search-box input{width:100%;border:none;outline:none;margin-left:9px;font-family:'Poppins',sans-serif;font-size:13px;color:#333;}
/* CATS */
.cats{padding:14px 18px;display:flex;gap:8px;overflow-x:auto;}
.cats::-webkit-scrollbar{display:none;}
.cat{border:none;padding:8px 14px;border-radius:30px;background:#fff;cursor:pointer;font-family:'Poppins',sans-serif;font-size:11px;font-weight:600;white-space:nowrap;color:#666;box-shadow:0 2px 6px rgba(0,0,0,.07);transition:.2s;flex-shrink:0;}
.cat.active,.cat:hover{background:var(--c);color:#fff;}
/* SECTION */
.sec{padding:0 18px 18px;}
.sec-hd{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
.sec-hd h2{font-size:14px;font-weight:700;}
.sec-hd a,.sec-hd button.lnk{color:var(--c);font-size:11px;font-weight:600;text-decoration:none;background:none;border:none;cursor:pointer;}
/* MAP SPLIT */
.maps-layout{display:flex;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);height:380px;background:#fff;}
.shops-panel{width:50%;flex-shrink:0;display:flex;flex-direction:column;border-right:1px solid #eee;}
.panel-hd{padding:10px 13px;border-bottom:1px solid #f0f0f0;display:flex;justify-content:space-between;align-items:center;}
.panel-hd span{font-size:11px;font-weight:700;}
#shop-count{font-size:10px;color:#999;}
.shops-list{overflow-y:auto;flex:1;}
.shops-list::-webkit-scrollbar{width:3px;}
.shops-list::-webkit-scrollbar-thumb{background:#eee;border-radius:6px;}
.shop-item{padding:11px 13px;border-bottom:1px solid #f8f8f8;cursor:pointer;position:relative;transition:background .15s;}
.shop-item:hover{background:#fafafa;}
.shop-item.active-shop{background:#fff5f5;border-left:3px solid var(--c);}
.si-name{font-size:12px;font-weight:700;margin-bottom:3px;padding-right:36px;}
.si-cat{display:inline-block;font-size:9px;font-weight:700;padding:2px 7px;border-radius:8px;margin-bottom:4px;}
.si-cat.osm{background:#e8f5e9;color:#2e7d32;}
.si-cat.vesesc{background:#fde8e8;color:#c61f2d;}
.si-row{display:flex;align-items:center;gap:4px;font-size:10px;color:#777;margin-bottom:2px;}
.si-row i{width:11px;color:#bbb;font-size:9px;}
.si-row.open-yes{color:#2e7d32;}
.stars{display:flex;align-items:center;gap:2px;margin-bottom:4px;}
.stars i{color:#f59e0b;font-size:9px;}
.stars i.empty{color:#ddd;}
.stars span{font-size:10px;color:#999;margin-left:2px;}
.si-actions{display:flex;gap:5px;margin-top:7px;}
.si-btn{flex:1;border:none;border-radius:7px;padding:5px 3px;font-size:10px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:3px;font-family:'Poppins',sans-serif;transition:.2s;}
.si-btn.book{background:var(--c);color:#fff;}
.si-btn.dir{background:#f0f0f0;color:#333;}
.si-btn.fav{background:#fff0f0;color:#c61f2d;border:1px solid #fdd;}
.partner-badge{position:absolute;top:11px;right:11px;background:var(--grad);color:#fff;font-size:7px;font-weight:700;padding:2px 5px;border-radius:5px;}
.map-pane{flex:1;position:relative;}
#map{width:100%;height:100%;}
#map-status{position:absolute;top:8px;left:50%;transform:translateX(-50%);background:rgba(255,255,255,.95);backdrop-filter:blur(6px);border-radius:30px;padding:5px 12px;font-size:10px;font-weight:600;display:flex;align-items:center;gap:6px;box-shadow:0 2px 10px rgba(0,0,0,.15);z-index:400;white-space:nowrap;max-width:calc(100% - 16px);}
.sdot{width:7px;height:7px;border-radius:50%;background:#aaa;flex-shrink:0;}
#map-status.locating .sdot{background:#f59e0b;animation:blink 1s infinite;}
#map-status.live .sdot{background:#22c55e;animation:blink 2s infinite;}
#map-status.fallback .sdot{background:#6b7280;}
@keyframes blink{0%,100%{opacity:1;}50%{opacity:.3;}}
.map-ctrls{position:absolute;bottom:10px;right:8px;display:flex;flex-direction:column;gap:5px;z-index:400;}
.mc-btn{width:30px;height:30px;background:#fff;border:none;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.15);cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--c);font-size:12px;}
#map-loader{position:absolute;inset:0;background:rgba(255,255,255,.75);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;z-index:450;}
.spin{width:22px;height:22px;border:3px solid #fde8e8;border-top-color:var(--c);border-radius:50%;animation:spin .7s linear infinite;}
@keyframes spin{to{transform:rotate(360deg);}}
#map-loader p{font-size:11px;color:#777;font-weight:600;}
@media(max-width:600px){.maps-layout{flex-direction:column;height:auto;}.shops-panel{width:100%;height:240px;border-right:none;border-bottom:1px solid #eee;}.map-pane{height:220px;}}
/* FEATURED CARDS */
.cards{display:flex;gap:14px;overflow-x:auto;padding-bottom:4px;}
.cards::-webkit-scrollbar{display:none;}
.card{min-width:240px;background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 3px 12px rgba(0,0,0,.08);flex-shrink:0;}
.card.gold{border:2px solid #ff9800;}
.card img{width:100%;height:130px;object-fit:cover;}
.card-body{padding:11px;}
.ftag{padding:3px 9px;border-radius:20px;font-size:9px;font-weight:700;}
.ftag.red{background:#fde8e8;color:var(--c);}
.ftag.ora{background:#fff3e0;color:#e65100;}
.card h3{margin-top:8px;font-size:13px;font-weight:700;}
.card .fmeta{margin-top:4px;color:#777;font-size:11px;}
.card .floc{display:block;margin-top:3px;color:#aaa;font-size:11px;}
.card .fprice{color:var(--c);margin-top:6px;font-size:13px;font-weight:800;}
.card .fbook{display:block;margin-top:8px;background:var(--grad);color:#fff;text-decoration:none;text-align:center;padding:7px;border-radius:9px;font-size:11px;font-weight:700;}
/* BOOKINGS */
.bk-card{background:#fff;border-radius:13px;padding:13px 15px;box-shadow:0 2px 8px rgba(0,0,0,.06);margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;}
.bk-left{display:flex;align-items:center;gap:11px;}
.bk-icon{width:42px;height:42px;background:#ffe5e5;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
.bk-info h3{font-size:13px;font-weight:700;}
.bk-info p{font-size:11px;color:#aaa;margin-top:2px;}
.bk-right{text-align:right;}
.bk-price{color:var(--c);font-weight:800;font-size:15px;}
.bk-status{font-size:9px;font-weight:700;padding:3px 8px;border-radius:8px;margin-top:3px;display:inline-block;}
.st-pending{background:#fff8e1;color:#f59e0b;}
.st-approved{background:#e8f5e9;color:#2e7d32;}
.st-otw{background:#e3f2fd;color:#1565c0;}
.st-completed{background:#f3e5f5;color:#6a1b9a;}
/* VEHICLES */
.veh-card{background:#fff;border-radius:13px;padding:14px 16px;box-shadow:0 2px 8px rgba(0,0,0,.06);margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;}
.veh-info h3{font-size:13px;font-weight:700;}
.veh-info p{font-size:11px;color:#aaa;margin-top:2px;}
.veh-badge{font-size:10px;background:#e8f5e9;color:#2e7d32;padding:3px 9px;border-radius:8px;font-weight:700;}
/* PROFILE */
.profile-card{background:#fff;border-radius:14px;padding:16px;box-shadow:0 2px 8px rgba(0,0,0,.06);margin-bottom:14px;}
.pc-top{display:flex;align-items:center;gap:13px;margin-bottom:14px;}
.pc-avatar{width:54px;height:54px;background:var(--grad);color:#fff;border-radius:15px;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:800;flex-shrink:0;}
.pc-name{font-size:15px;font-weight:700;}
.pc-sub{font-size:11px;color:#aaa;margin-top:2px;}
.field{margin-bottom:13px;}
.field label{font-size:10px;font-weight:700;color:#aaa;display:block;margin-bottom:5px;letter-spacing:.5px;}
.field input,.field select{width:100%;border:1.5px solid #eee;border-radius:10px;padding:10px 12px;font-family:'Poppins',sans-serif;font-size:13px;color:#333;outline:none;transition:.2s;}
.field input:focus,.field select:focus{border-color:var(--c);}
.save-btn{width:100%;background:var(--grad);color:#fff;border:none;border-radius:11px;padding:12px;font-family:'Poppins',sans-serif;font-size:13px;font-weight:700;cursor:pointer;}
/* FAVORITES */
.fav-card{background:#fff;border-radius:13px;padding:13px 15px;box-shadow:0 2px 8px rgba(0,0,0,.06);margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;}
.fav-info h3{font-size:13px;font-weight:700;}
.fav-info p{font-size:11px;color:#aaa;margin-top:2px;}
.fav-book{background:var(--c);color:#fff;border:none;border-radius:9px;padding:7px 14px;font-size:11px;font-weight:700;cursor:pointer;font-family:'Poppins',sans-serif;}
/* NAV */
nav{position:fixed;bottom:0;left:0;width:100%;height:68px;background:#fff;display:flex;justify-content:space-around;align-items:center;box-shadow:0 -2px 10px rgba(0,0,0,.1);z-index:999;}
nav button{background:none;border:none;cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:3px;font-size:10px;font-weight:600;color:#bbb;font-family:'Poppins',sans-serif;padding:6px 10px;border-radius:10px;transition:.2s;}
nav button i{font-size:18px;}
nav button.active-nav{color:var(--c);}
.fab{width:54px;height:54px;border:none;border-radius:50%;background:var(--grad);color:#fff;font-size:24px;cursor:pointer;margin-top:-24px;box-shadow:0 6px 18px rgba(198,31,45,.4);transition:.2s;}
/* CHAT */
.chat-wrap{display:flex;flex-direction:column;height:calc(100vh - 148px);}
.chat-list{flex:1;overflow-y:auto;padding:0 18px;}
.chat-item{display:flex;align-items:center;gap:11px;padding:12px 0;border-bottom:1px solid #f5f5f5;cursor:pointer;}
.chat-avatar{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;color:#fff;flex-shrink:0;}
.chat-info h3{font-size:13px;font-weight:700;}
.chat-info p{font-size:11px;color:#aaa;margin-top:2px;}
.chat-time{font-size:10px;color:#bbb;margin-left:auto;flex-shrink:0;}
/* TOAST */
#toast{position:fixed;bottom:80px;left:50%;transform:translateX(-50%);background:#111;color:#fff;padding:8px 18px;border-radius:30px;font-size:11px;font-weight:600;z-index:9999;opacity:0;transition:opacity .3s;pointer-events:none;white-space:nowrap;}
#toast.show{opacity:1;}
/* Leaflet */
.leaflet-popup-content-wrapper{border-radius:12px!important;box-shadow:0 6px 20px rgba(0,0,0,.15)!important;}
.leaflet-popup-content{margin:10px 13px!important;font-family:'Poppins',sans-serif!important;}
</style>