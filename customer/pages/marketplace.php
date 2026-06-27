<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../data/fetch_shops.php';

// ── Augment with extra providers ─────────────────────────────────────────────
$extra_shops = [
    ['name'=>'CebuFast Towing 24/7','address'=>'V. Rama Ave, Cebu City','cat'=>'Towing','lat'=>10.3121,'lng'=>123.8932,'rating'=>'4.9','reviews'=>312,'hours'=>'24 hrs','rate'=>'From ₱500'],
    ['name'=>'AutoCare Experts','address'=>'Escario St, Cebu City','cat'=>'Repair Shop','lat'=>10.3198,'lng'=>123.8911,'rating'=>'4.7','reviews'=>189,'hours'=>'7AM–7PM','rate'=>'From ₱350'],
    ['name'=>'Mandaue Motor Works','address'=>'ML Quezon Ave, Mandaue City','cat'=>'Mechanic','lat'=>10.3494,'lng'=>123.9356,'rating'=>'4.6','reviews'=>97,'hours'=>'8AM–6PM','rate'=>'From ₱250'],
    ['name'=>'QuickFix Garage','address'=>'N. Bacalso Ave, Cebu City','cat'=>'Mechanic','lat'=>10.2877,'lng'=>123.8798,'rating'=>'4.5','reviews'=>143,'hours'=>'8AM–8PM','rate'=>'From ₱200'],
    ['name'=>'Lapu-Lapu Auto Repair','address'=>'Punta Engaño Rd, Lapu-Lapu','cat'=>'Repair Shop','lat'=>10.3115,'lng'=>123.9619,'rating'=>'4.8','reviews'=>224,'hours'=>'7AM–6PM','rate'=>'From ₱400'],
    ['name'=>'Roadside Rescue Cebu','address'=>'Osmena Blvd, Cebu City','cat'=>'Towing','lat'=>10.3058,'lng'=>123.8916,'rating'=>'4.4','reviews'=>76,'hours'=>'24 hrs','rate'=>'From ₱600'],
    ['name'=>'ProTech Automotive','address'=>'Salinas Dr, Lahug, Cebu City','cat'=>'Mechanic','lat'=>10.3323,'lng'=>123.8972,'rating'=>'4.9','reviews'=>408,'hours'=>'8AM–5PM','rate'=>'From ₱300'],
    ['name'=>'Talisay Speed Shop','address'=>'Highway, Talisay City','cat'=>'Repair Shop','lat'=>10.2449,'lng'=>123.8467,'rating'=>'4.3','reviews'=>55,'hours'=>'8AM–7PM','rate'=>'From ₱280'],
    ['name'=>"Bong's Home Garage",'address'=>'Talisay City, Cebu','cat'=>'Home Garage','lat'=>10.2449,'lng'=>123.8467,'rating'=>'4.7','reviews'=>156,'hours'=>'8AM–6PM','rate'=>'From ₱400'],
    ['name'=>"Manny's Home Service",'address'=>'Mandaue City, Cebu','cat'=>'Home Garage','lat'=>10.3494,'lng'=>123.9356,'rating'=>'4.5','reviews'=>88,'hours'=>'8AM–5PM','rate'=>'From ₱350'],
];

if (!isset($shops)) $shops = [];
$db_names = array_column($shops, 'name');
foreach ($extra_shops as $es) {
    if (!in_array($es['name'], $db_names)) $shops[] = $es;
}

$services_map = [
    'Mechanic'    => ['Oil Change','Engine Tune-up','Brake Service','Battery Check','Tire Rotation'],
    'Repair Shop' => ['Body Repair','Dent Removal','Paint Job','Windshield Fix','Frame Straightening'],
    'Towing'      => ['Flatbed Towing','Motorcycle Towing','Long-distance Tow','Roadside Assist','Battery Jump'],
    'Home Garage' => ['Home Service','On-site Repair','Engine Diagnostic','Tire Change','Oil Change'],
];
$cat_cover = [
    'Mechanic'    => 'linear-gradient(135deg,#0c4a6e 0%,#0ea5e9 100%)',
    'Repair Shop' => 'linear-gradient(135deg,#78350f 0%,#f59e0b 100%)',
    'Towing'      => 'linear-gradient(135deg,#7f1d1d 0%,#ef4444 100%)',
    'Home Garage' => 'linear-gradient(135deg,#14532d 0%,#22c55e 100%)',
];

foreach ($shops as &$s) {
    if (is_array($s['address'])) $s['address'] = implode(', ', $s['address']);
    $s['open'] = ($s['hours'] === '24 hrs');
    if (!$s['open']) {
        preg_match('/(\d+)(AM|PM)–(\d+)(AM|PM)/i', $s['hours'] ?? '', $m);
        if ($m) {
            $now  = (int)date('G');
            $from = (int)$m[1] + ($m[2]==='PM' && $m[1]!=12 ? 12 : 0);
            $to   = (int)$m[3] + ($m[4]==='PM' && $m[3]!=12 ? 12 : 0);
            $s['open'] = ($now >= $from && $now < $to);
        }
    }
    $s['services'] = $services_map[$s['cat']] ?? [];
    $s['icon']     = match($s['cat']) {
        'Towing'      => 'fa-truck',
        'Repair Shop' => 'fa-car-burst',
        'Home Garage' => 'fa-house',
        default       => 'fa-screwdriver-wrench'
    };
    $s['catSlug']  = strtolower(str_replace(' ', '-', $s['cat']));
    $s['cover']    = $cat_cover[$s['cat']] ?? 'linear-gradient(135deg,#374151,#6b7280)';
    $parts = explode(',', $s['address']);
    $s['location_short'] = trim(end($parts));
}
unset($s);

$current_page  = 'marketplace';
$page_title    = 'Marketplace';
$hero_title    = 'Marketplace';
$hero_subtitle = 'Browse vehicle service providers in Cebu.';
require_once '../layout/header.php';
?>

<div class="np-page">

    <!-- ── Top bar ── -->
    <div class="np-topbar">
        <div class="np-topbar-left">
            <h2 class="np-title">Marketplace</h2>
            <span class="np-count" id="np-count"><?= count($shops) ?> providers</span>
        </div>
        <div class="np-topbar-right">
            <div class="np-search-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input id="np-search" type="text" placeholder="Search providers in Cebu…" oninput="applyFilters()">
            </div>
            <div class="np-filters">
                <button class="np-pill active" data-cat="all"         onclick="setFilter(this,'all')">All</button>
                <button class="np-pill"        data-cat="Mechanic"    onclick="setFilter(this,'Mechanic')"><i class="fa-solid fa-screwdriver-wrench"></i> Mechanic</button>
                <button class="np-pill"        data-cat="Repair Shop" onclick="setFilter(this,'Repair Shop')"><i class="fa-solid fa-car-burst"></i> Repair</button>
                <button class="np-pill"        data-cat="Towing"      onclick="setFilter(this,'Towing')"><i class="fa-solid fa-truck"></i> Towing</button>
                <button class="np-pill"        data-cat="Home Garage" onclick="setFilter(this,'Home Garage')"><i class="fa-solid fa-house"></i> Home Garage</button>
            </div>
            <div class="np-sort-row">
                <span class="np-sort-label">Sort by</span>
                <select class="np-sort-sel" onchange="applyFilters()">
                    <option value="default">Relevance</option>
                    <option value="rating">Highest rated</option>
                    <option value="reviews">Most reviewed</option>
                </select>
            </div>
        </div>
    </div>

    <!-- ── Card grid ── -->
    <div class="np-grid" id="np-grid">
        <?php foreach ($shops as $i => $s): ?>
        <div class="np-card"
             data-cat="<?= $s['cat'] ?>"
             data-name="<?= strtolower(htmlspecialchars($s['name'])) ?>"
             data-rating="<?= $s['rating'] ?>"
             data-reviews="<?= $s['reviews'] ?>"
             data-index="<?= $i ?>"
             onclick="selectShop(<?= $i ?>)">

            <div class="np-card-cover" style="background:<?= $s['cover'] ?>">
                <div class="np-card-cover-icon">
                    <i class="fa-solid <?= $s['icon'] ?>"></i>
                </div>
                <span class="np-open-dot <?= $s['open'] ? 'is-open' : 'is-closed' ?>">
                    <?= $s['open'] ? '● Open' : '○ Closed' ?>
                </span>
                <span class="np-cat-tag cat-<?= $s['catSlug'] ?>"><?= $s['cat'] ?></span>
            </div>

            <div class="np-card-body">
                <div class="np-card-rate"><?= htmlspecialchars($s['rate']) ?></div>
                <div class="np-card-name"><?= htmlspecialchars($s['name']) ?></div>
                <div class="np-card-meta">
                    <span class="np-card-star"><i class="fa-solid fa-star"></i> <?= $s['rating'] ?></span>
                    <span class="np-card-sep">·</span>
                    <span class="np-card-loc"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($s['location_short']) ?></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="np-empty" id="np-empty" style="display:none;">
            <i class="fa-solid fa-magnifying-glass"></i>
            <p>No providers match your search.</p>
            <button onclick="clearFilters()">Clear filters</button>
        </div>
    </div>

</div><!-- /np-page -->

<!-- ── Detail modal ── -->
<div class="np-overlay" id="np-overlay" onclick="closeDetail()"></div>
<div class="np-modal" id="np-modal">
    <div class="np-modal-inner">

        <button class="np-modal-close" onclick="closeDetail()">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <!-- Banner -->
        <div class="npd-banner" id="npd-banner">
            <div class="npd-banner-icon" id="npd-banner-icon">
                <i class="fa-solid fa-wrench"></i>
            </div>
        </div>

        <!-- Head -->
        <div class="npd-head">
            <div class="npd-price" id="npd-price"></div>
            <div class="npd-name"  id="npd-name"></div>
            <div class="npd-addr">
                <i class="fa-solid fa-location-dot"></i>
                <span id="npd-addr-txt"></span>
            </div>
            <div class="npd-tags">
                <span class="np-cat-tag" id="npd-cat-tag"></span>
                <span class="np-open-dot" id="npd-open-dot"></span>
            </div>
        </div>

        <!-- Stats -->
        <div class="npd-stats">
            <div class="npd-stat">
                <span class="npd-stat-val" id="npd-rating"></span>
                <span class="npd-stat-lbl"><i class="fa-solid fa-star" style="color:#f59e0b"></i> Rating</span>
            </div>
            <div class="npd-divider"></div>
            <div class="npd-stat">
                <span class="npd-stat-val" id="npd-reviews"></span>
                <span class="npd-stat-lbl">Reviews</span>
            </div>
            <div class="npd-divider"></div>
            <div class="npd-stat">
                <span class="npd-stat-val" id="npd-hours-stat"></span>
                <span class="npd-stat-lbl">Hours</span>
            </div>
        </div>

        <!-- Services -->
        <div class="npd-section">
            <div class="npd-section-lbl">Services Offered</div>
            <div class="npd-services" id="npd-services"></div>
        </div>

        <!-- CTA -->
        <div class="npd-cta">
            <a href="book.php" class="npd-btn-book">
                <i class="fa-solid fa-calendar-check"></i> Book Now
            </a>
            <button class="npd-btn-dir" id="npd-btn-dir">
                <i class="fa-solid fa-diamond-turn-right"></i> Directions
            </button>
        </div>

        <!-- Seller row -->
        <div class="npd-seller">
            <div class="npd-seller-avatar"><i class="fa-solid fa-store"></i></div>
            <div class="npd-seller-info">
                <div class="npd-seller-name" id="npd-seller-name"></div>
                <div class="npd-seller-sub">Verified Provider · Cebu</div>
            </div>
            <button class="npd-msg-btn">
                <i class="fa-regular fa-comment-dots"></i> Message
            </button>
        </div>

    </div>
</div>

<style>
.np-page {
    background: #f0f2f5;
    min-height: 100%;
    padding: 0;
    margin: -20px;
}

.np-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 18px 20px 14px;
    background: #fff;
    border-bottom: 1px solid #e4e6eb;
    position: sticky;
    top: 0;
    z-index: 50;
}
.np-topbar-left { display: flex; align-items: center; gap: 10px; }
.np-title { margin: 0; font-size: 20px; font-weight: 800; color: #1c1e21; }
.np-count { font-size: 11px; font-weight: 700; color: #65676b; background: #f0f2f5; padding: 3px 10px; border-radius: 20px; }
.np-topbar-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

.np-search-wrap { display: flex; align-items: center; gap: 8px; background: #f0f2f5; border-radius: 50px; padding: 8px 14px; }
.np-search-wrap i { color: #65676b; font-size: 12px; }
.np-search-wrap input { border: none; outline: none; background: transparent; font-size: 13px; color: #1c1e21; width: 200px; }
.np-search-wrap input::placeholder { color: #8a8d91; }

.np-filters { display: flex; gap: 6px; flex-wrap: wrap; }
.np-pill { padding: 6px 14px; border-radius: 50px; font-size: 12px; font-weight: 600; border: 1px solid #e4e6eb; background: #fff; color: #1c1e21; cursor: pointer; white-space: nowrap; display: flex; align-items: center; gap: 5px; transition: .15s; }
.np-pill i { font-size: 10px; }
.np-pill:hover { background: #f0f2f5; }
.np-pill.active { background: var(--red, #c61f2d); color: #fff; border-color: var(--red, #c61f2d); }

.np-sort-row { display: flex; align-items: center; gap: 6px; }
.np-sort-label { font-size: 11px; font-weight: 700; color: #65676b; white-space: nowrap; }
.np-sort-sel { font-size: 11px; font-weight: 600; color: #1c1e21; background: #f0f2f5; border: none; border-radius: 20px; padding: 5px 10px; outline: none; cursor: pointer; }

.np-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px; padding: 16px 20px 24px; }

.np-card { background: #fff; border-radius: 10px; overflow: hidden; cursor: pointer; transition: transform .15s, box-shadow .15s; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.np-card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,.12); }
.np-card.active { outline: 2px solid var(--red, #c61f2d); outline-offset: -2px; }

.np-card-cover { width: 100%; aspect-ratio: 4/3; position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden; }
.np-card-cover-icon { font-size: 40px; color: rgba(255,255,255,.22); }

.np-open-dot { position: absolute; top: 8px; left: 8px; font-size: 9px; font-weight: 700; padding: 2px 8px; border-radius: 20px; letter-spacing: .04em; }
.np-open-dot.is-open   { background: rgba(21,128,61,.88); color: #fff; }
.np-open-dot.is-closed { background: rgba(0,0,0,.5); color: #fff; }

.np-cat-tag { position: absolute; bottom: 8px; left: 8px; font-size: 9px; font-weight: 800; padding: 2px 8px; border-radius: 4px; text-transform: uppercase; letter-spacing: .05em; }

.npd-tags .np-cat-tag,
.npd-tags .np-open-dot { position: static; display: inline-block; }
.npd-tags .np-open-dot { border-radius: 20px; padding: 2px 8px; }

.cat-mechanic    { background: #dbeafe; color: #1d4ed8; }
.cat-repair-shop { background: #fef9c3; color: #854d0e; }
.cat-towing      { background: #fee2e2; color: #b91c1c; }
.cat-home-garage { background: #dcfce7; color: #15803d; }

.np-card-body { padding: 10px 12px 14px; }
.np-card-rate  { font-size: 15px; font-weight: 800; color: var(--red,#c61f2d); margin-bottom: 2px; }
.np-card-name  { font-size: 12px; font-weight: 600; color: #1c1e21; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 5px; }
.np-card-meta  { font-size: 10px; color: #65676b; display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
.np-card-star  { color: #f59e0b; font-weight: 700; }
.np-card-star i { font-size: 9px; }
.np-card-sep   { color: #ccc; }
.np-card-loc i { color: var(--red,#c61f2d); font-size: 9px; }

.np-empty { grid-column: 1/-1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 60px 20px; color: #65676b; }
.np-empty i { font-size: 36px; opacity: .3; }
.np-empty p  { font-size: 13px; margin: 0; }
.np-empty button { margin-top: 4px; padding: 7px 18px; border-radius: 20px; font-size: 12px; font-weight: 700; border: 1px solid var(--red,#c61f2d); color: var(--red,#c61f2d); background: transparent; cursor: pointer; transition: .15s; }
.np-empty button:hover { background: var(--red,#c61f2d); color: #fff; }

.np-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 200; animation: fadeIn .18s ease; }
.np-overlay.visible { display: block; }
@keyframes fadeIn { from{opacity:0} to{opacity:1} }

.np-modal { display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%,-50%) scale(.95); width: 460px; max-width: calc(100vw - 32px); max-height: 90vh; background: #fff; border-radius: 14px; overflow: hidden; z-index: 210; box-shadow: 0 20px 60px rgba(0,0,0,.25); transition: transform .22s cubic-bezier(.22,1,.36,1), opacity .22s; opacity: 0; }
.np-modal.visible { display: flex; flex-direction: column; transform: translate(-50%,-50%) scale(1); opacity: 1; }

.np-modal-inner { flex: 1; overflow-y: auto; display: flex; flex-direction: column; }
.np-modal-inner::-webkit-scrollbar { width: 4px; }
.np-modal-inner::-webkit-scrollbar-thumb { background: #e4e6eb; border-radius: 4px; }

.np-modal-close { position: absolute; top: 10px; right: 10px; width: 32px; height: 32px; border-radius: 50%; border: none; background: rgba(0,0,0,.4); color: #fff; font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; z-index: 10; transition: background .15s; }
.np-modal-close:hover { background: rgba(0,0,0,.65); }

.npd-banner { width: 100%; height: 160px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; position: relative; }
.npd-banner-icon { font-size: 52px; color: rgba(255,255,255,.25); }

.npd-head { padding: 14px 18px 10px; border-bottom: 1px solid #e4e6eb; }
.npd-price { font-size: 20px; font-weight: 800; color: #1c1e21; margin-bottom: 3px; }
.npd-name  { font-size: 14px; font-weight: 700; color: #1c1e21; margin-bottom: 4px; }
.npd-addr  { font-size: 11px; color: #65676b; display: flex; align-items: center; gap: 4px; margin-bottom: 8px; }
.npd-addr i { color: var(--red,#c61f2d); font-size: 10px; }
.npd-tags  { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }

.npd-stats { display: flex; padding: 12px 18px; border-bottom: 1px solid #e4e6eb; }
.npd-stat { flex: 1; text-align: center; }
.npd-stat-val { display: block; font-size: 15px; font-weight: 800; color: #1c1e21; }
.npd-stat-lbl { display: block; font-size: 10px; color: #65676b; margin-top: 2px; }
.npd-divider  { width: 1px; background: #e4e6eb; margin: 4px 0; }

.npd-section { padding: 12px 18px; border-bottom: 1px solid #e4e6eb; }
.npd-section-lbl { font-size: 10px; font-weight: 700; color: #65676b; text-transform: uppercase; letter-spacing: .07em; margin-bottom: 8px; }
.npd-services { display: flex; flex-wrap: wrap; gap: 5px; }
.npd-svc-tag { font-size: 11px; font-weight: 600; padding: 4px 11px; border-radius: 20px; background: #f0f2f5; color: #1c1e21; }

.npd-cta { display: flex; gap: 8px; padding: 14px 18px; border-bottom: 1px solid #e4e6eb; }
.npd-btn-book { flex: 1; display: flex; align-items: center; justify-content: center; gap: 7px; padding: 11px 16px; border-radius: 8px; background: var(--red,#c61f2d); color: #fff; font-size: 13px; font-weight: 700; text-decoration: none; transition: background .15s, transform .1s; }
.npd-btn-book:hover { background: #a81727; transform: translateY(-1px); }
.npd-btn-dir { display: flex; align-items: center; gap: 6px; padding: 11px 14px; border-radius: 8px; border: none; background: #e4e6eb; color: #1c1e21; font-size: 13px; font-weight: 700; cursor: pointer; white-space: nowrap; transition: background .15s; }
.npd-btn-dir:hover { background: #d8dadf; }

.npd-seller { display: flex; align-items: center; gap: 10px; padding: 14px 18px; }
.npd-seller-avatar { width: 40px; height: 40px; border-radius: 50%; background: #f0f2f5; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #65676b; flex-shrink: 0; }
.npd-seller-info { flex: 1; min-width: 0; }
.npd-seller-name { font-size: 13px; font-weight: 700; color: #1c1e21; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.npd-seller-sub  { font-size: 10px; color: #65676b; margin-top: 1px; }
.npd-msg-btn { display: flex; align-items: center; gap: 5px; padding: 7px 14px; border-radius: 8px; border: none; background: #e4e6eb; color: #1c1e21; font-size: 12px; font-weight: 700; cursor: pointer; white-space: nowrap; transition: background .15s; }
.npd-msg-btn:hover { background: #d8dadf; }

@media (max-width: 768px) {
    .np-topbar { padding: 12px 14px 10px; }
    .np-topbar-right { width: 100%; }
    .np-search-wrap input { width: 100%; }
    .np-grid { grid-template-columns: repeat(2, 1fr); gap: 8px; padding: 12px 14px; }
}
@media (max-width: 480px) {
    .np-filters { flex-wrap: nowrap; overflow-x: auto; }
    .np-grid { grid-template-columns: repeat(2, 1fr); }
}
</style>

<script>
const DB_SHOPS  = <?= json_encode(array_values($shops)) ?>;
const CAT_ICON  = { 'Mechanic':'fa-screwdriver-wrench', 'Repair Shop':'fa-car-burst', 'Towing':'fa-truck', 'Home Garage':'fa-house' };
const CAT_COVER = {
    'Mechanic':    'linear-gradient(135deg,#0c4a6e,#0ea5e9)',
    'Repair Shop': 'linear-gradient(135deg,#78350f,#f59e0b)',
    'Towing':      'linear-gradient(135deg,#7f1d1d,#ef4444)',
    'Home Garage': 'linear-gradient(135deg,#14532d,#22c55e)',
};
const CAT_SLUG  = { 'Mechanic':'mechanic', 'Repair Shop':'repair-shop', 'Towing':'towing', 'Home Garage':'home-garage' };

let activeFilter = 'all';

function selectShop(index) {
    const s = DB_SHOPS[index];

    document.querySelectorAll('.np-card').forEach(c => c.classList.remove('active'));
    document.querySelector(`.np-card[data-index="${index}"]`)?.classList.add('active');

    const cover   = CAT_COVER[s.cat] || 'linear-gradient(135deg,#374151,#6b7280)';
    const catSlug = CAT_SLUG[s.cat]  || 'mechanic';

    document.getElementById('npd-banner').style.background = cover;
    document.getElementById('npd-banner-icon').innerHTML   = `<i class="fa-solid ${CAT_ICON[s.cat] || 'fa-wrench'}"></i>`;
    document.getElementById('npd-price').textContent       = s.rate;
    document.getElementById('npd-name').textContent        = s.name;
    document.getElementById('npd-addr-txt').textContent    = s.address;
    document.getElementById('npd-rating').textContent      = s.rating;
    document.getElementById('npd-reviews').textContent     = Number(s.reviews).toLocaleString();
    document.getElementById('npd-hours-stat').textContent  = s.hours;
    document.getElementById('npd-seller-name').textContent = s.name;

    const catTag = document.getElementById('npd-cat-tag');
    catTag.textContent = s.cat;
    catTag.className   = `np-cat-tag cat-${catSlug}`;

    const openDot = document.getElementById('npd-open-dot');
    openDot.textContent = s.open ? '● Open Now' : '○ Closed';
    openDot.className   = `np-open-dot ${s.open ? 'is-open' : 'is-closed'}`;

    document.getElementById('npd-services').innerHTML =
        (s.services || []).map(sv => `<span class="npd-svc-tag">${sv}</span>`).join('');

    document.getElementById('npd-btn-dir').onclick = () =>
        window.open(`https://www.google.com/maps/dir/?api=1&destination=${s.lat},${s.lng}`, '_blank');

    document.getElementById('np-overlay').classList.add('visible');
    const modal = document.getElementById('np-modal');
    modal.style.display = 'flex';
    modal.offsetHeight;
    modal.classList.add('visible');
}

function closeDetail() {
    document.getElementById('np-overlay').classList.remove('visible');
    const modal = document.getElementById('np-modal');
    modal.classList.remove('visible');
    setTimeout(() => modal.style.display = 'none', 220);
    document.querySelectorAll('.np-card').forEach(c => c.classList.remove('active'));
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDetail(); });

function setFilter(btn, cat) {
    document.querySelectorAll('.np-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    activeFilter = cat;
    applyFilters();
}

function applyFilters() {
    const term  = document.getElementById('np-search').value.toLowerCase().trim();
    const sort  = document.querySelector('.np-sort-sel').value;
    const cards = [...document.querySelectorAll('.np-card')];
    const grid  = document.getElementById('np-grid');

    if (sort !== 'default') {
        cards.sort((a, b) => parseFloat(b.dataset[sort]||0) - parseFloat(a.dataset[sort]||0));
        cards.forEach(c => grid.appendChild(c));
    }

    let visible = 0;
    cards.forEach(card => {
        const show = (activeFilter === 'all' || card.dataset.cat === activeFilter)
                  && card.dataset.name.includes(term);
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    document.getElementById('np-count').textContent = visible + ' provider' + (visible !== 1 ? 's' : '');
    document.getElementById('np-empty').style.display = visible === 0 ? 'flex' : 'none';
}

function clearFilters() {
    document.getElementById('np-search').value = '';
    setFilter(document.querySelector('.np-pill[data-cat="all"]'), 'all');
}
</script>

<?php require_once '../layout/footer.php'; ?>