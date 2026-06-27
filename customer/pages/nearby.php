<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../data/fetch_shops.php';

// ── Augment with extra providers ────────────────────────────────────────────
$extra_shops = [
    ['name'=>'CebuFast Towing 24/7','address'=>'V. Rama Ave, Cebu City','cat'=>'Towing','lat'=>10.3121,'lng'=>123.8932,'rating'=>'4.9','reviews'=>312,'hours'=>'24 hrs','rate'=>'From ₱500'],
    ['name'=>'AutoCare Experts','address'=>'Escario St, Cebu City','cat'=>'Repair Shop','lat'=>10.3198,'lng'=>123.8911,'rating'=>'4.7','reviews'=>189,'hours'=>'7AM–7PM','rate'=>'From ₱350'],
    ['name'=>'Mandaue Motor Works','address'=>'ML Quezon Ave, Mandaue City','cat'=>'Mechanic','lat'=>10.3494,'lng'=>123.9356,'rating'=>'4.6','reviews'=>97,'hours'=>'8AM–6PM','rate'=>'From ₱250'],
    ['name'=>'QuickFix Garage','address'=>'N. Bacalso Ave, Cebu City','cat'=>'Mechanic','lat'=>10.2877,'lng'=>123.8798,'rating'=>'4.5','reviews'=>143,'hours'=>'8AM–8PM','rate'=>'From ₱200'],
    ['name'=>'Lapu-Lapu Auto Repair','address'=>'Punta Engaño Rd, Lapu-Lapu','cat'=>'Repair Shop','lat'=>10.3115,'lng'=>123.9619,'rating'=>'4.8','reviews'=>224,'hours'=>'7AM–6PM','rate'=>'From ₱400'],
    ['name'=>'Roadside Rescue Cebu','address'=>'Osmena Blvd, Cebu City','cat'=>'Towing','lat'=>10.3058,'lng'=>123.8916,'rating'=>'4.4','reviews'=>76,'hours'=>'24 hrs','rate'=>'From ₱600'],
    ['name'=>'ProTech Automotive','address'=>'Salinas Dr, Lahug, Cebu City','cat'=>'Mechanic','lat'=>10.3323,'lng'=>123.8972,'rating'=>'4.9','reviews'=>408,'hours'=>'8AM–5PM','rate'=>'From ₱300'],
    ['name'=>'Talisay Speed Shop','address'=>'Highway, Talisay City','cat'=>'Repair Shop','lat'=>10.2449,'lng'=>123.8467,'rating'=>'4.3','reviews'=>55,'hours'=>'8AM–7PM','rate'=>'From ₱280'],
];
$db_names = array_column($shops, 'name');
foreach ($extra_shops as $es) {
    if (!in_array($es['name'], $db_names)) $shops[] = $es;
}

// Pre-compute open/closed & extra detail per shop
$services_map = [
    'Mechanic'    => ['Oil Change','Engine Tune-up','Brake Service','Battery Check','Tire Rotation'],
    'Repair Shop' => ['Body Repair','Dent Removal','Paint Job','Windshield Fix','Frame Straightening'],
    'Towing'      => ['Flatbed Towing','Motorcycle Towing','Long-distance Tow','Roadside Assist','Battery Jump'],
];
foreach ($shops as &$s) {
    $s['open'] = ($s['hours'] === '24 hrs');
    if (!$s['open']) {
        preg_match('/(\d+)(AM|PM)–(\d+)(AM|PM)/i', $s['hours'], $m);
        if ($m) {
            $now  = (int)date('G');
            $from = (int)$m[1] + ($m[2]==='PM' && $m[1]!=12 ? 12 : 0);
            $to   = (int)$m[3] + ($m[4]==='PM' && $m[3]!=12 ? 12 : 0);
            $s['open'] = ($now >= $from && $now < $to);
        }
    }
    $s['services'] = $services_map[$s['cat']] ?? [];
    $s['icon']     = match($s['cat']) { 'Towing'=>'fa-truck','Repair Shop'=>'fa-car-burst', default=>'fa-screwdriver-wrench' };
    $s['catSlug']  = strtolower(str_replace(' ', '-', $s['cat']));
}
unset($s);

$current_page  = 'nearby';
$page_title    = 'Nearby Providers';
$hero_title    = 'Nearby Providers';
$hero_subtitle = 'Service shops near your location in Cebu.';
require_once '../layout/header.php';
?>

<div class="sec-hd nearby-hd">
    <div class="nearby-hd-left">
        <h2>🗺️ Nearby Providers</h2>
        <span class="provider-count" id="provider-count"><?= count($shops) ?> providers</span>
    </div>
    <div class="nearby-controls" id="nearby-controls">
        <div class="nearby-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="shop-search" placeholder="Search providers…" oninput="applyFilters()">
        </div>
        <div class="nearby-filters">
            <button class="filter-btn active" data-cat="all"         onclick="setFilter(this,'all')">All</button>
            <button class="filter-btn"        data-cat="Mechanic"    onclick="setFilter(this,'Mechanic')"><i class="fa-solid fa-screwdriver-wrench"></i> Mechanic</button>
            <button class="filter-btn"        data-cat="Repair Shop" onclick="setFilter(this,'Repair Shop')"><i class="fa-solid fa-car-burst"></i> Repair</button>
            <button class="filter-btn"        data-cat="Towing"      onclick="setFilter(this,'Towing')"><i class="fa-solid fa-truck"></i> Towing</button>
        </div>
    </div>
</div>

<div class="map-layout">

    <!-- ── Left panel ── -->
    <div class="shops-panel" id="shops-panel">

        <!-- LIST VIEW -->
        <div id="list-view">
            <?php foreach ($shops as $i => $s): ?>
            <div class="shop-card"
                 data-cat="<?= $s['cat'] ?>"
                 data-name="<?= strtolower(htmlspecialchars($s['name'])) ?>"
                 data-lat="<?= $s['lat'] ?>" data-lng="<?= $s['lng'] ?>"
                 onclick="selectShop(<?= $i ?>)">
                <div class="shop-card-top">
                    <div class="shop-avatar cat-avatar-<?= $s['catSlug'] ?>">
                        <i class="fa-solid <?= $s['icon'] ?>"></i>
                    </div>
                    <div class="shop-info">
                        <div class="shop-name"><?= htmlspecialchars($s['name']) ?></div>
                        <div class="shop-address"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($s['address']) ?></div>
                    </div>
                    <span class="open-badge <?= $s['open'] ? 'open' : 'closed' ?>"><?= $s['open'] ? 'Open' : 'Closed' ?></span>
                </div>
                <div class="shop-card-mid">
                    <span class="cat-badge cat-<?= $s['catSlug'] ?>"><?= $s['cat'] ?></span>
                    <span class="shop-rating"><i class="fa-solid fa-star"></i> <?= $s['rating'] ?> <span class="review-count">(<?= $s['reviews'] ?>)</span></span>
                    <span class="shop-hours"><i class="fa-regular fa-clock"></i> <?= htmlspecialchars($s['hours']) ?></span>
                </div>
                <div class="shop-card-bot">
                    <span class="shop-rate"><?= htmlspecialchars($s['rate']) ?></span>
                    <span class="card-chevron"><i class="fa-solid fa-chevron-right"></i></span>
                </div>
            </div>
            <?php endforeach; ?>

            <div class="empty-state" id="empty-state" style="display:none;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <p>No providers match your search.</p>
                <button onclick="clearFilters()">Clear filters</button>
            </div>
        </div><!-- /list-view -->

        <!-- DETAIL VIEW -->
        <div id="detail-view" style="display:none;">
            <div class="dv-header">
                <button class="dv-back" onclick="closeDetail()">
                    <i class="fa-solid fa-arrow-left"></i> Back
                </button>
            </div>

            <div class="dv-hero">
                <div class="dv-avatar" id="dv-avatar"><i class="fa-solid fa-wrench"></i></div>
                <div class="dv-hero-info">
                    <div class="dv-name" id="dv-name"></div>
                    <div class="dv-address" id="dv-address"></div>
                    <div class="dv-badges">
                        <span class="cat-badge" id="dv-cat-badge"></span>
                        <span class="open-badge" id="dv-open-badge"></span>
                    </div>
                </div>
            </div>

            <div class="dv-stats">
                <div class="dv-stat">
                    <span class="dv-stat-val" id="dv-rating"></span>
                    <span class="dv-stat-lbl"><i class="fa-solid fa-star" style="color:#f59e0b"></i> Rating</span>
                </div>
                <div class="dv-stat-div"></div>
                <div class="dv-stat">
                    <span class="dv-stat-val" id="dv-reviews"></span>
                    <span class="dv-stat-lbl">Reviews</span>
                </div>
                <div class="dv-stat-div"></div>
                <div class="dv-stat">
                    <span class="dv-stat-val" id="dv-rate"></span>
                    <span class="dv-stat-lbl">Starting rate</span>
                </div>
            </div>

            <div class="dv-section">
                <div class="dv-section-title"><i class="fa-regular fa-clock"></i> Hours</div>
                <div class="dv-section-val" id="dv-hours"></div>
            </div>

            <div class="dv-section">
                <div class="dv-section-title"><i class="fa-solid fa-list-check"></i> Services offered</div>
                <div class="dv-services" id="dv-services"></div>
            </div>

            <div class="dv-section">
                <div class="dv-section-title"><i class="fa-solid fa-location-dot"></i> Location</div>
                <div class="dv-coords" id="dv-coords"></div>
            </div>

            <div class="dv-actions">
                <a href="book.php" class="dv-book-btn">
                    <i class="fa-solid fa-calendar-check"></i> Book this Provider
                </a>
                <button class="dv-dir-btn" id="dv-dir-btn">
                    <i class="fa-solid fa-diamond-turn-right"></i> Directions
                </button>
            </div>
        </div><!-- /detail-view -->

    </div><!-- /shops-panel -->

    <!-- ── Right: Map ── -->
    <div class="map-pane">
        <div id="map"></div>
        <div class="map-legend">
            <span class="legend-dot mech"></span>Mechanic
            <span class="legend-dot repair"></span>Repair
            <span class="legend-dot tow"></span>Towing
        </div>
    </div>

</div><!-- /map-layout -->

<style>
/* ── Header ─────────────────────────────────────────── */
.nearby-hd { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:14px; }
.nearby-hd-left { display:flex; align-items:baseline; gap:10px; }
.nearby-hd-left h2 { margin:0; }
.provider-count { font-size:11px; font-weight:600; color:var(--muted); background:var(--border); padding:2px 9px; border-radius:20px; }
.nearby-controls { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }

.nearby-search { display:flex; align-items:center; gap:7px; border:1px solid var(--border); border-radius:22px; padding:5px 12px; background:var(--white); transition:border-color .2s,box-shadow .2s; }
.nearby-search:focus-within { border-color:var(--red); box-shadow:0 0 0 3px rgba(198,31,45,.08); }
.nearby-search i { color:var(--muted); font-size:11px; }
.nearby-search input { border:none; outline:none; font-size:12px; color:var(--text); background:transparent; width:160px; }
.nearby-search input::placeholder { color:var(--muted); }

.nearby-filters { display:flex; gap:5px; }
.filter-btn { padding:5px 13px; border-radius:20px; font-size:11px; font-weight:600; border:1px solid var(--border); background:var(--white); color:var(--muted); cursor:pointer; transition:.18s; display:flex; align-items:center; gap:5px; }
.filter-btn i { font-size:10px; }
.filter-btn:hover { border-color:var(--red); color:var(--red); }
.filter-btn.active { background:var(--red); color:#fff; border-color:var(--red); }

/* ── Layout ─────────────────────────────────────────── */
.map-layout { display:flex; border:1px solid var(--border); border-radius:16px; overflow:hidden; height:560px; background:var(--white); box-shadow:0 4px 20px rgba(0,0,0,.06); }
.shops-panel { width:40%; flex-shrink:0; display:flex; flex-direction:column; border-right:1px solid var(--border); overflow:hidden; position:relative; }
#list-view { flex:1; overflow-y:auto; display:flex; flex-direction:column; }
#list-view::-webkit-scrollbar { width:3px; }
#list-view::-webkit-scrollbar-thumb { background:var(--border); border-radius:4px; }

/* ── Shop cards ─────────────────────────────────────── */
.shop-card { padding:14px 16px; border-bottom:1px solid var(--border); cursor:pointer; transition:background .15s; }
.shop-card:hover,.shop-card.active { background:var(--red-light,#fff5f5); }
.shop-card.active { border-left:3px solid var(--red); }
.shop-card-top { display:flex; gap:10px; align-items:flex-start; margin-bottom:8px; }
.shop-avatar { width:38px; height:38px; flex-shrink:0; border-radius:11px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:15px; }
.cat-avatar-mechanic    { background:linear-gradient(135deg,#0ea5e9,#0369a1); }
.cat-avatar-repair-shop { background:linear-gradient(135deg,#f59e0b,#b45309); }
.cat-avatar-towing      { background:linear-gradient(135deg,#ef4444,#b91c1c); }
.shop-info { flex:1; min-width:0; }
.shop-name { font-size:12px; font-weight:700; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.shop-address { font-size:10px; color:var(--muted); margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.shop-address i { color:var(--red); font-size:9px; margin-right:2px; }
.open-badge { flex-shrink:0; font-size:9px; font-weight:700; padding:2px 7px; border-radius:20px; margin-top:1px; text-transform:uppercase; letter-spacing:.05em; }
.open-badge.open   { background:#dcfce7; color:#15803d; }
.open-badge.closed { background:#fee2e2; color:#b91c1c; }
.shop-card-mid { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:10px; }
.cat-badge { font-size:9px; font-weight:700; padding:2px 8px; border-radius:20px; text-transform:uppercase; letter-spacing:.04em; }
.cat-mechanic    { background:#e0f2fe; color:#0369a1; }
.cat-repair-shop { background:#fef9c3; color:#854d0e; }
.cat-towing      { background:#fde8e8; color:#b91c1c; }
.shop-rating { font-size:10px; color:#f59e0b; font-weight:700; }
.review-count { color:var(--muted); font-weight:400; font-size:9px; }
.shop-hours { font-size:10px; color:var(--muted); margin-left:auto; }
.shop-hours i { font-size:9px; margin-right:2px; }
.shop-card-bot { display:flex; justify-content:space-between; align-items:center; }
.shop-rate { font-size:12px; font-weight:700; color:var(--red); }
.card-chevron { color:var(--muted); font-size:11px; transition:transform .15s,color .15s; }
.shop-card:hover .card-chevron { transform:translateX(3px); color:var(--red); }

/* ── Empty state ────────────────────────────────────── */
.empty-state { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; color:var(--muted); padding:40px; }
.empty-state i { font-size:28px; opacity:.35; }
.empty-state p { font-size:13px; margin:0; }
.empty-state button { margin-top:4px; padding:6px 16px; border-radius:20px; font-size:11px; font-weight:600; border:1px solid var(--red); cursor:pointer; background:transparent; color:var(--red); transition:background .18s; }
.empty-state button:hover { background:var(--red); color:#fff; }

/* ── Detail view ─────────────────────────────────────── */
#detail-view {
    flex:1; overflow-y:auto; display:flex; flex-direction:column;
    animation: slideInLeft .22s cubic-bezier(.22,1,.36,1);
}
#detail-view::-webkit-scrollbar { width:3px; }
#detail-view::-webkit-scrollbar-thumb { background:var(--border); border-radius:4px; }

@keyframes slideInLeft {
    from { opacity:0; transform:translateX(-18px); }
    to   { opacity:1; transform:none; }
}

.dv-header { display:flex; align-items:center; padding:12px 14px 8px; border-bottom:1px solid var(--border); }
.dv-back {
    display:flex; align-items:center; gap:6px; border:none; background:none;
    font-size:12px; font-weight:600; color:var(--muted); cursor:pointer;
    padding:5px 10px; border-radius:20px; transition:background .15s,color .15s;
}
.dv-back:hover { background:var(--red-light,#fff5f5); color:var(--red); }
.dv-back i { font-size:11px; }

.dv-hero { display:flex; gap:12px; align-items:flex-start; padding:16px 16px 12px; border-bottom:1px solid var(--border); }
.dv-avatar {
    width:52px; height:52px; flex-shrink:0; border-radius:14px;
    display:flex; align-items:center; justify-content:center;
    color:#fff; font-size:20px;
}
.dv-hero-info { flex:1; min-width:0; }
.dv-name    { font-size:14px; font-weight:800; color:var(--text); margin-bottom:3px; }
.dv-address { font-size:11px; color:var(--muted); margin-bottom:8px; display:flex; align-items:center; gap:4px; }
.dv-address i { color:var(--red); font-size:10px; }
.dv-badges  { display:flex; gap:6px; flex-wrap:wrap; }

.dv-stats {
    display:flex; align-items:center; padding:14px 16px;
    border-bottom:1px solid var(--border); gap:0;
}
.dv-stat { flex:1; text-align:center; }
.dv-stat-val { display:block; font-size:16px; font-weight:800; color:var(--text); }
.dv-stat-lbl { display:block; font-size:10px; color:var(--muted); margin-top:2px; }
.dv-stat-div { width:1px; background:var(--border); height:32px; }

.dv-section { padding:12px 16px; border-bottom:1px solid var(--border); }
.dv-section-title { font-size:10px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.06em; margin-bottom:6px; display:flex; align-items:center; gap:5px; }
.dv-section-title i { font-size:10px; }
.dv-section-val { font-size:13px; font-weight:600; color:var(--text); }
.dv-coords { font-size:11px; color:var(--muted); font-family:monospace; }

.dv-services { display:flex; flex-wrap:wrap; gap:5px; }
.dv-service-tag {
    font-size:10px; font-weight:600; padding:3px 10px; border-radius:20px;
    background:var(--border,#f0f0f0); color:var(--text);
}

.dv-actions { padding:14px 16px; display:flex; gap:8px; margin-top:auto; }
.dv-book-btn {
    flex:1; display:flex; align-items:center; justify-content:center; gap:7px;
    padding:10px 14px; border-radius:22px; background:var(--red); color:#fff;
    font-size:11px; font-weight:700; text-decoration:none;
    transition:background .18s, transform .12s;
}
.dv-book-btn:hover { background:var(--red-dark,#a81727); transform:translateY(-1px); }
.dv-dir-btn {
    display:flex; align-items:center; gap:6px;
    padding:10px 14px; border-radius:22px; border:1px solid var(--border);
    background:var(--white); color:var(--text); font-size:11px; font-weight:700;
    cursor:pointer; transition:border-color .18s,color .18s;
    white-space:nowrap;
}
.dv-dir-btn:hover { border-color:var(--red); color:var(--red); }

/* ── Map ────────────────────────────────────────────── */
.map-pane { flex:1; position:relative; }
#map { width:100%; height:100%; }
.map-legend { position:absolute; top:12px; right:12px; background:rgba(255,255,255,.92); backdrop-filter:blur(6px); border-radius:10px; padding:7px 12px; font-size:10px; font-weight:600; color:var(--text); display:flex; align-items:center; gap:8px; box-shadow:0 2px 10px rgba(0,0,0,.1); }
.legend-dot { width:9px; height:9px; border-radius:50%; display:inline-block; margin-right:3px; }
.legend-dot.mech   { background:#0ea5e9; }
.legend-dot.repair { background:#f59e0b; }
.legend-dot.tow    { background:#ef4444; }
</style>

<script>
const FALLBACK = { lat:10.3157, lng:123.8854 };
const DB_SHOPS = <?= json_encode(array_values($shops)) ?>;
let map, markers = [], activeFilter = 'all', activeIndex = null;

const CAT_COLOR = { 'Mechanic':'#0ea5e9', 'Repair Shop':'#f59e0b', 'Towing':'#ef4444' };
const CAT_ICON  = { 'Mechanic':'fa-screwdriver-wrench', 'Repair Shop':'fa-car-burst', 'Towing':'fa-truck' };
const CAT_SLUG  = { 'Mechanic':'mechanic', 'Repair Shop':'repair-shop', 'Towing':'towing' };

function initMap() {
    map = new google.maps.Map(document.getElementById('map'), {
        center: FALLBACK, zoom: 13,
        disableDefaultUI: true, zoomControl: true, gestureHandling: 'cooperative',
        styles: [
            { featureType:'poi',     stylers:[{ visibility:'off' }] },
            { featureType:'transit', stylers:[{ visibility:'off' }] },
            { elementType:'geometry', stylers:[{ color:'#f5f5f5' }] },
            { elementType:'labels.text.fill', stylers:[{ color:'#616161' }] },
            { featureType:'road.arterial', elementType:'geometry', stylers:[{ color:'#ffffff' }] },
            { featureType:'road.highway',  elementType:'geometry', stylers:[{ color:'#dadada' }] },
            { featureType:'water', elementType:'geometry', stylers:[{ color:'#c9e8f5' }] },
        ]
    });

    DB_SHOPS.forEach((s, i) => {
        const color  = CAT_COLOR[s.cat] || '#c61f2d';
        const marker = new google.maps.Marker({
            position: { lat: s.lat, lng: s.lng }, map, title: s.name,
            icon: { path: google.maps.SymbolPath.CIRCLE, scale:11, fillColor:color, fillOpacity:1, strokeColor:'#fff', strokeWeight:2.5 }
        });
        marker.addListener('click', () => selectShop(i));
        markers.push({ marker, data:s, index:i });
    });
}

// ── Select a shop → show detail panel ────────────────
function selectShop(index) {
    activeIndex = index;
    const s = DB_SHOPS[index];

    // Map: pan + highlight
    map.panTo({ lat: s.lat, lng: s.lng });
    map.setZoom(15);
    highlightMarker(index);

    // Highlight list card
    document.querySelectorAll('.shop-card').forEach(c => c.classList.remove('active'));
    const cards = document.querySelectorAll('.shop-card');
    if (cards[index]) cards[index].classList.add('active');

    // Populate detail view
    const color   = CAT_COLOR[s.cat] || '#c61f2d';
    const catSlug = CAT_SLUG[s.cat]  || 'mechanic';

    const dvAvatar = document.getElementById('dv-avatar');
    dvAvatar.className = `dv-avatar cat-avatar-${catSlug}`;
    dvAvatar.innerHTML = `<i class="fa-solid ${CAT_ICON[s.cat] || 'fa-wrench'}"></i>`;

    document.getElementById('dv-name').textContent    = s.name;
    document.getElementById('dv-address').innerHTML   = `<i class="fa-solid fa-location-dot"></i> ${s.address}`;
    document.getElementById('dv-rating').textContent  = s.rating;
    document.getElementById('dv-reviews').textContent = s.reviews.toLocaleString();
    document.getElementById('dv-rate').textContent    = s.rate.replace('From ','');
    document.getElementById('dv-hours').textContent   = s.hours;
    document.getElementById('dv-coords').textContent  = `${s.lat.toFixed(4)}° N, ${s.lng.toFixed(4)}° E`;

    const catBadge  = document.getElementById('dv-cat-badge');
    catBadge.textContent  = s.cat;
    catBadge.className    = `cat-badge cat-${catSlug}`;

    const openBadge = document.getElementById('dv-open-badge');
    openBadge.textContent = s.open ? 'Open Now' : 'Closed';
    openBadge.className   = `open-badge ${s.open ? 'open' : 'closed'}`;

    const svcEl = document.getElementById('dv-services');
    svcEl.innerHTML = (s.services || []).map(sv =>
        `<span class="dv-service-tag">${sv}</span>`
    ).join('');

    document.getElementById('dv-dir-btn').onclick = () => {
        window.open(`https://www.google.com/maps/dir/?api=1&destination=${s.lat},${s.lng}`, '_blank');
    };

    // Swap views
    document.getElementById('list-view').style.display   = 'none';
    document.getElementById('detail-view').style.display = 'flex';
    document.getElementById('detail-view').style.flexDirection = 'column';

    // Re-trigger animation
    const dv = document.getElementById('detail-view');
    dv.style.animation = 'none';
    dv.offsetHeight;
    dv.style.animation = '';

    // Hide search/filter controls while in detail
    document.getElementById('nearby-controls').style.visibility = 'hidden';
}

// ── Back to list ──────────────────────────────────────
function closeDetail() {
    document.getElementById('detail-view').style.display = 'none';
    document.getElementById('list-view').style.display   = 'flex';
    document.getElementById('nearby-controls').style.visibility = 'visible';

    // Reset marker sizes
    resetMarkers();
    document.querySelectorAll('.shop-card').forEach(c => c.classList.remove('active'));
    activeIndex = null;

    map.setZoom(13);
    map.panTo(FALLBACK);
}

// ── Marker helpers ────────────────────────────────────
function highlightMarker(index) {
    markers.forEach(({ marker, data }, i) => {
        const color = CAT_COLOR[data.cat] || '#c61f2d';
        marker.setIcon({
            path: google.maps.SymbolPath.CIRCLE,
            scale: i === index ? 15 : 9,
            fillColor: color,
            fillOpacity: i === index ? 1 : 0.45,
            strokeColor: '#fff',
            strokeWeight: i === index ? 3 : 2,
        });
        marker.setZIndex(i === index ? 10 : 1);
    });
}

function resetMarkers() {
    markers.forEach(({ marker, data }) => {
        const color = CAT_COLOR[data.cat] || '#c61f2d';
        marker.setIcon({ path:google.maps.SymbolPath.CIRCLE, scale:11, fillColor:color, fillOpacity:1, strokeColor:'#fff', strokeWeight:2.5 });
        marker.setZIndex(1);
    });
}

// ── Filters ───────────────────────────────────────────
function setFilter(btn, cat) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    activeFilter = cat;
    applyFilters();
}

function applyFilters() {
    const term = document.getElementById('shop-search').value.toLowerCase().trim();
    let visible = 0;

    document.querySelectorAll('.shop-card').forEach((card) => {
        const show = (activeFilter==='all' || card.dataset.cat===activeFilter) && card.dataset.name.includes(term);
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    markers.forEach(({ marker, data }) => {
        marker.setVisible((activeFilter==='all' || data.cat===activeFilter) && data.name.toLowerCase().includes(term));
    });

    document.getElementById('provider-count').textContent = visible + ' provider' + (visible!==1?'s':'');
    document.getElementById('empty-state').style.display  = visible===0 ? 'flex':'none';
}

function clearFilters() {
    document.getElementById('shop-search').value = '';
    setFilter(document.querySelector('.filter-btn[data-cat="all"]'), 'all');
}
</script>
<script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyChMHFk20suNmj06pfXMYrQErC9aPav36I&callback=initMap"></script>

<?php require_once '../layout/footer.php'; ?>