<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../data/fetch_shops.php';

// ── Augment (same extra shops as nearby.php) ────────────────────────────────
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

// ── Enrich each shop ─────────────────────────────────────────────────────────
foreach ($shops as &$s) {
    // Parse numeric rate (extract first number found)
    preg_match('/[\d,]+/', str_replace(',','',$s['rate']), $rm);
    $s['rate_num'] = $rm ? (int)$rm[0] : 9999;

    // Open/closed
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
    $s['catSlug'] = strtolower(str_replace(' ','-',$s['cat']));
    $s['icon']    = match($s['cat']) { 'Towing'=>'fa-truck','Repair Shop'=>'fa-car-burst', default=>'fa-screwdriver-wrench' };
}
unset($s);

// ── Compute highlights ───────────────────────────────────────────────────────
$cheapest    = array_search(min(array_column($shops,'rate_num')), array_column($shops,'rate_num'));
$topRated    = array_search(max(array_column($shops,'rating')),   array_column($shops,'rating'));
$mostReviews = array_search(max(array_column($shops,'reviews')),  array_column($shops,'reviews'));

// ── Sort options (default: by rate) ─────────────────────────────────────────
$sortKey = $_GET['sort'] ?? 'rate';
usort($shops, function($a,$b) use ($sortKey) {
    return match($sortKey) {
        'rating'  => $b['rating']  <=> $a['rating'],
        'reviews' => $b['reviews'] <=> $a['reviews'],
        default   => $a['rate_num'] <=> $b['rate_num'],
    };
});

$current_page  = 'compare';
$page_title    = 'Compare Rates';
$hero_title    = 'Compare Rates';
$hero_subtitle = 'Side-by-side pricing and ratings for all providers.';
require_once '../layout/header.php';
?>

<!-- ── Highlights bar ─────────────────────────────────────────────────────── -->
<div class="sec-hd comp-hd">
    <div class="comp-hd-left">
        <h2>⚖️ Compare Rates</h2>
        <span class="provider-count"><?= count($shops) ?> providers</span>
    </div>
    <div class="comp-sort">
        <span class="sort-label">Sort by</span>
        <div class="sort-pills">
            <a href="?sort=rate"    class="sort-pill <?= $sortKey==='rate'    ? 'active':'' ?>"><i class="fa-solid fa-tag"></i> Lowest price</a>
            <a href="?sort=rating"  class="sort-pill <?= $sortKey==='rating'  ? 'active':'' ?>"><i class="fa-solid fa-star"></i> Top rated</a>
            <a href="?sort=reviews" class="sort-pill <?= $sortKey==='reviews' ? 'active':'' ?>"><i class="fa-solid fa-comments"></i> Most reviewed</a>
        </div>
    </div>
</div>

<!-- ── Quick highlights ───────────────────────────────────────────────────── -->
<div class="highlights-row">
    <div class="highlight-card hl-cheap">
        <div class="hl-icon"><i class="fa-solid fa-tag"></i></div>
        <div class="hl-body">
            <div class="hl-label">Lowest rate</div>
            <div class="hl-val"><?= htmlspecialchars($shops[array_search(min(array_column($shops,'rate_num')),array_column($shops,'rate_num'))]['name'] ?? '') ?></div>
            <div class="hl-sub"><?= htmlspecialchars($shops[array_search(min(array_column($shops,'rate_num')),array_column($shops,'rate_num'))]['rate'] ?? '') ?></div>
        </div>
    </div>
    <div class="highlight-card hl-rated">
        <div class="hl-icon"><i class="fa-solid fa-star"></i></div>
        <div class="hl-body">
            <div class="hl-label">Highest rated</div>
            <div class="hl-val"><?= htmlspecialchars($shops[array_search(max(array_column($shops,'rating')),array_column($shops,'rating'))]['name'] ?? '') ?></div>
            <div class="hl-sub">★ <?= $shops[array_search(max(array_column($shops,'rating')),array_column($shops,'rating'))]['rating'] ?? '' ?></div>
        </div>
    </div>
    <div class="highlight-card hl-reviews">
        <div class="hl-icon"><i class="fa-solid fa-comments"></i></div>
        <div class="hl-body">
            <div class="hl-label">Most reviewed</div>
            <div class="hl-val"><?= htmlspecialchars($shops[array_search(max(array_column($shops,'reviews')),array_column($shops,'reviews'))]['name'] ?? '') ?></div>
            <div class="hl-sub"><?= number_format($shops[array_search(max(array_column($shops,'reviews')),array_column($shops,'reviews'))]['reviews'] ?? 0) ?> reviews</div>
        </div>
    </div>
</div>

<!-- ── Filter bar ─────────────────────────────────────────────────────────── -->
<div class="comp-filter-bar">
    <div class="comp-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="comp-search-input" placeholder="Filter providers…" oninput="filterTable()">
    </div>
    <div class="cat-filters">
        <button class="filter-btn active" data-cat="all"         onclick="setCatFilter(this,'all')">All</button>
        <button class="filter-btn"        data-cat="Mechanic"    onclick="setCatFilter(this,'Mechanic')"><i class="fa-solid fa-screwdriver-wrench"></i> Mechanic</button>
        <button class="filter-btn"        data-cat="Repair Shop" onclick="setCatFilter(this,'Repair Shop')"><i class="fa-solid fa-car-burst"></i> Repair</button>
        <button class="filter-btn"        data-cat="Towing"      onclick="setCatFilter(this,'Towing')"><i class="fa-solid fa-truck"></i> Towing</button>
    </div>
</div>

<!-- ── Comparison table ───────────────────────────────────────────────────── -->
<div class="comp-table-wrap">
    <table class="comp-table" id="comp-table">
        <thead>
            <tr>
                <th class="col-provider">Provider</th>
                <th class="col-cat">Category</th>
                <th class="col-rate">
                    <a href="?sort=rate" class="th-sort <?= $sortKey==='rate'?'active':'' ?>">
                        Rate <i class="fa-solid fa-sort<?= $sortKey==='rate'?'-down':'' ?>"></i>
                    </a>
                </th>
                <th class="col-rating">
                    <a href="?sort=rating" class="th-sort <?= $sortKey==='rating'?'active':'' ?>">
                        Rating <i class="fa-solid fa-sort<?= $sortKey==='rating'?'-down':'' ?>"></i>
                    </a>
                </th>
                <th class="col-hours">Hours</th>
                <th class="col-status">Status</th>
                <th class="col-action"></th>
            </tr>
        </thead>
        <tbody>
        <?php
        // Recalculate highlights after sort
        $minRate   = min(array_column($shops,'rate_num'));
        $maxRating = max(array_column($shops,'rating'));
        $maxReview = max(array_column($shops,'reviews'));

        foreach ($shops as $i => $s):
            $isCheapest = ($s['rate_num'] === $minRate);
            $isTopRated = ($s['rating']   === $maxRating);
            $isMostRevd = ($s['reviews']  === $maxReview);
            $rowClass   = $i === 0 ? 'row-top' : '';
        ?>
        <tr class="comp-row <?= $rowClass ?>" data-cat="<?= $s['cat'] ?>" data-name="<?= strtolower(htmlspecialchars($s['name'])) ?>">
            <td class="col-provider">
                <div class="prov-cell">
                    <?php if ($i === 0 && $sortKey === 'rate'): ?>
                    <span class="crown-badge" title="Best value">👑</span>
                    <?php endif; ?>
                    <div class="prov-avatar cat-avatar-<?= $s['catSlug'] ?>">
                        <i class="fa-solid <?= $s['icon'] ?>"></i>
                    </div>
                    <div class="prov-info">
                        <div class="prov-name"><?= htmlspecialchars($s['name']) ?></div>
                        <div class="prov-addr"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($s['address']) ?></div>
                    </div>
                </div>
            </td>
            <td class="col-cat">
                <span class="cat-badge cat-<?= $s['catSlug'] ?>"><?= $s['cat'] ?></span>
            </td>
            <td class="col-rate">
                <span class="rate-val <?= $isCheapest ? 'rate-best' : '' ?>">
                    <?= htmlspecialchars($s['rate']) ?>
                </span>
                <?php if ($isCheapest): ?><span class="badge-pill pill-cheap">Cheapest</span><?php endif; ?>
            </td>
            <td class="col-rating">
                <div class="rating-cell">
                    <div class="star-bar">
                        <?php
                        $r = (float)$s['rating'];
                        for ($star = 1; $star <= 5; $star++):
                            $fill = $r >= $star ? 'full' : ($r >= $star - 0.5 ? 'half' : 'empty');
                        ?>
                        <i class="fa-<?= $fill==='full'?'solid':($fill==='half'?'solid':'regular') ?> fa-star star-<?= $fill ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <span class="rating-num"><?= $s['rating'] ?></span>
                    <span class="review-count">(<?= number_format($s['reviews']) ?>)</span>
                </div>
                <?php if ($isTopRated): ?><span class="badge-pill pill-top">Top rated</span><?php endif; ?>
            </td>
            <td class="col-hours">
                <span class="hours-val"><i class="fa-regular fa-clock"></i> <?= htmlspecialchars($s['hours']) ?></span>
            </td>
            <td class="col-status">
                <span class="status-dot <?= $s['open']?'open':'closed' ?>"></span>
                <span class="status-text <?= $s['open']?'open':'closed' ?>"><?= $s['open']?'Open':'Closed' ?></span>
            </td>
            <td class="col-action">
                <a href="book.php" class="book-btn">Book <i class="fa-solid fa-arrow-right"></i></a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="table-empty" id="table-empty" style="display:none;">
        <i class="fa-solid fa-filter-circle-xmark"></i>
        <p>No providers match your filter.</p>
        <button onclick="clearCompFilter()">Clear filter</button>
    </div>
</div>

<style>
/* ── Header ─────────────────────────────────────────── */
.comp-hd { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:14px; }
.comp-hd-left { display:flex; align-items:baseline; gap:10px; }
.comp-hd-left h2 { margin:0; }
.provider-count { font-size:11px; font-weight:600; color:var(--muted); background:var(--border); padding:2px 9px; border-radius:20px; }

.comp-sort { display:flex; align-items:center; gap:8px; }
.sort-label { font-size:11px; font-weight:600; color:var(--muted); }
.sort-pills { display:flex; gap:5px; }
.sort-pill {
    font-size:11px; font-weight:600; padding:5px 12px; border-radius:20px;
    border:1px solid var(--border); color:var(--muted); text-decoration:none;
    display:flex; align-items:center; gap:5px; transition:.18s;
}
.sort-pill i { font-size:10px; }
.sort-pill:hover { border-color:var(--red); color:var(--red); }
.sort-pill.active { background:var(--red); color:#fff; border-color:var(--red); }

/* ── Highlights ─────────────────────────────────────── */
.highlights-row {
    display:grid; grid-template-columns:repeat(3,1fr); gap:12px; margin-bottom:16px;
}
.highlight-card {
    border-radius:14px; padding:14px 16px; display:flex; gap:12px; align-items:center;
    border:1px solid transparent;
}
.hl-cheap   { background:#f0fdf4; border-color:#bbf7d0; }
.hl-rated   { background:#fefce8; border-color:#fde68a; }
.hl-reviews { background:#eff6ff; border-color:#bfdbfe; }
.hl-icon {
    width:36px; height:36px; border-radius:10px; flex-shrink:0;
    display:flex; align-items:center; justify-content:center; font-size:15px;
}
.hl-cheap   .hl-icon { background:#dcfce7; color:#16a34a; }
.hl-rated   .hl-icon { background:#fef9c3; color:#ca8a04; }
.hl-reviews .hl-icon { background:#dbeafe; color:#2563eb; }
.hl-label { font-size:9px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--muted); margin-bottom:2px; }
.hl-val   { font-size:12px; font-weight:800; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:150px; }
.hl-sub   { font-size:10px; color:var(--muted); margin-top:1px; }

/* ── Filter bar ─────────────────────────────────────── */
.comp-filter-bar { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:14px; }
.comp-search { display:flex; align-items:center; gap:7px; border:1px solid var(--border); border-radius:22px; padding:5px 12px; background:var(--white); transition:border-color .2s,box-shadow .2s; }
.comp-search:focus-within { border-color:var(--red); box-shadow:0 0 0 3px rgba(198,31,45,.08); }
.comp-search i { color:var(--muted); font-size:11px; }
.comp-search input { border:none; outline:none; font-size:12px; color:var(--text); background:transparent; width:160px; }
.comp-search input::placeholder { color:var(--muted); }
.cat-filters { display:flex; gap:5px; }
.filter-btn { padding:5px 13px; border-radius:20px; font-size:11px; font-weight:600; border:1px solid var(--border); background:var(--white); color:var(--muted); cursor:pointer; transition:.18s; display:flex; align-items:center; gap:5px; }
.filter-btn i { font-size:10px; }
.filter-btn:hover  { border-color:var(--red); color:var(--red); }
.filter-btn.active { background:var(--red); color:#fff; border-color:var(--red); }

/* ── Table wrap ─────────────────────────────────────── */
.comp-table-wrap {
    border:1px solid var(--border); border-radius:16px; overflow:hidden;
    box-shadow:0 4px 20px rgba(0,0,0,.06);
}
.comp-table { width:100%; border-collapse:collapse; }

/* ── Table head ─────────────────────────────────────── */
.comp-table thead tr { background:var(--white,#fafafa); border-bottom:2px solid var(--border); }
.comp-table th {
    padding:11px 14px; text-align:left; font-size:10px; font-weight:700;
    text-transform:uppercase; letter-spacing:.06em; color:var(--muted);
    white-space:nowrap;
}
.th-sort { display:inline-flex; align-items:center; gap:4px; color:var(--muted); text-decoration:none; transition:color .15s; }
.th-sort:hover,.th-sort.active { color:var(--red); }
.th-sort i { font-size:10px; }

/* ── Table rows ─────────────────────────────────────── */
.comp-row { border-bottom:1px solid var(--border); transition:background .15s; }
.comp-row:last-child { border-bottom:none; }
.comp-row:hover { background:var(--red-light,#fff5f5); }
.comp-row.row-top { background:linear-gradient(90deg,rgba(198,31,45,.03) 0%,transparent 60%); }
.comp-row.row-top:hover { background:var(--red-light,#fff5f5); }

.comp-table td { padding:13px 14px; vertical-align:middle; font-size:12px; color:var(--text); }

/* ── Provider cell ──────────────────────────────────── */
.prov-cell { display:flex; align-items:center; gap:10px; position:relative; }
.crown-badge { position:absolute; top:-10px; left:28px; font-size:13px; line-height:1; }
.prov-avatar {
    width:36px; height:36px; flex-shrink:0; border-radius:10px;
    display:flex; align-items:center; justify-content:center; color:#fff; font-size:14px;
}
.cat-avatar-mechanic    { background:linear-gradient(135deg,#0ea5e9,#0369a1); }
.cat-avatar-repair-shop { background:linear-gradient(135deg,#f59e0b,#b45309); }
.cat-avatar-towing      { background:linear-gradient(135deg,#ef4444,#b91c1c); }
.prov-name { font-size:12px; font-weight:700; color:var(--text); }
.prov-addr { font-size:10px; color:var(--muted); margin-top:2px; }
.prov-addr i { color:var(--red); font-size:9px; margin-right:2px; }

/* ── Category badge ─────────────────────────────────── */
.cat-badge { font-size:9px; font-weight:700; padding:2px 8px; border-radius:20px; text-transform:uppercase; letter-spacing:.04em; }
.cat-mechanic    { background:#e0f2fe; color:#0369a1; }
.cat-repair-shop { background:#fef9c3; color:#854d0e; }
.cat-towing      { background:#fde8e8; color:#b91c1c; }

/* ── Rate cell ──────────────────────────────────────── */
.rate-val { font-size:13px; font-weight:800; color:var(--text); display:block; }
.rate-val.rate-best { color:var(--red); }

/* ── Pill badges ────────────────────────────────────── */
.badge-pill { display:inline-block; font-size:8px; font-weight:700; padding:1px 6px; border-radius:20px; text-transform:uppercase; letter-spacing:.04em; margin-top:3px; }
.pill-cheap { background:#dcfce7; color:#15803d; }
.pill-top   { background:#fef9c3; color:#854d0e; }

/* ── Rating cell ────────────────────────────────────── */
.rating-cell { display:flex; flex-wrap:wrap; align-items:center; gap:4px; }
.star-bar { display:flex; gap:1px; }
.star-bar i { font-size:10px; }
.star-full  { color:#f59e0b; }
.star-half  { color:#f59e0b; }
.star-empty { color:#d1d5db; }
.rating-num  { font-size:11px; font-weight:700; color:var(--text); }
.review-count { font-size:10px; color:var(--muted); }

/* ── Hours ──────────────────────────────────────────── */
.hours-val { font-size:11px; color:var(--muted); display:flex; align-items:center; gap:4px; }
.hours-val i { font-size:10px; }

/* ── Status ─────────────────────────────────────────── */
.col-status { white-space:nowrap; }
.status-dot { width:7px; height:7px; border-radius:50%; display:inline-block; margin-right:5px; }
.status-dot.open   { background:#22c55e; box-shadow:0 0 0 2px #dcfce7; }
.status-dot.closed { background:#ef4444; box-shadow:0 0 0 2px #fee2e2; }
.status-text { font-size:11px; font-weight:600; }
.status-text.open   { color:#15803d; }
.status-text.closed { color:#b91c1c; }

/* ── Book button ────────────────────────────────────── */
.book-btn {
    display:inline-flex; align-items:center; gap:5px;
    padding:6px 14px; border-radius:20px; font-size:10px; font-weight:700;
    background:var(--red); color:#fff; text-decoration:none;
    transition:background .18s,transform .12s; white-space:nowrap;
}
.book-btn:hover { background:var(--red-dark,#a81727); transform:translateY(-1px); }
.book-btn i { font-size:9px; }

/* ── Empty state ────────────────────────────────────── */
.table-empty {
    display:flex; flex-direction:column; align-items:center; justify-content:center;
    gap:8px; padding:48px; color:var(--muted);
}
.table-empty i { font-size:28px; opacity:.3; }
.table-empty p { font-size:13px; margin:0; }
.table-empty button { padding:6px 16px; border-radius:20px; font-size:11px; font-weight:600; border:1px solid var(--red); background:transparent; color:var(--red); cursor:pointer; transition:background .18s; }
.table-empty button:hover { background:var(--red); color:#fff; }

/* ── Column widths ──────────────────────────────────── */
.col-provider { min-width:200px; }
.col-cat      { width:110px; }
.col-rate     { width:130px; }
.col-rating   { width:160px; }
.col-hours    { width:110px; }
.col-status   { width:90px; }
.col-action   { width:80px; text-align:right; }
</style>

<script>
let activeCat = 'all';

function setCatFilter(btn, cat) {
    document.querySelectorAll('.cat-filters .filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    activeCat = cat;
    filterTable();
}

function filterTable() {
    const term = document.getElementById('comp-search-input').value.toLowerCase().trim();
    let visible = 0;

    document.querySelectorAll('.comp-row').forEach(row => {
        const catMatch  = activeCat === 'all' || row.dataset.cat === activeCat;
        const nameMatch = row.dataset.name.includes(term);
        const show = catMatch && nameMatch;
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    document.getElementById('table-empty').style.display = visible === 0 ? 'flex' : 'none';
    document.querySelector('.comp-table thead').style.display = visible === 0 ? 'none' : '';
}

function clearCompFilter() {
    document.getElementById('comp-search-input').value = '';
    setCatFilter(document.querySelector('.cat-filters .filter-btn[data-cat="all"]'), 'all');
}
</script>

<?php require_once '../layout/footer.php'; ?>