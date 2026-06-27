<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../data/fetch_shops.php';

// ── Augment shops (same as other pages) ─────────────────────────────────────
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

// Enrich shops
foreach ($shops as &$s) {
    $s['catSlug'] = strtolower(str_replace(' ', '-', $s['cat']));
    $s['icon']    = match($s['cat']) { 'Towing'=>'fa-truck','Repair Shop'=>'fa-car-burst', default=>'fa-screwdriver-wrench' };
    $s['open']    = ($s['hours'] === '24 hrs');
    if (!$s['open']) {
        preg_match('/(\d+)(AM|PM)–(\d+)(AM|PM)/i', $s['hours'], $m);
        if ($m) {
            $now = (int)date('G');
            $from = (int)$m[1] + ($m[2]==='PM' && $m[1]!=12 ? 12 : 0);
            $to   = (int)$m[3] + ($m[4]==='PM' && $m[3]!=12 ? 12 : 0);
            $s['open'] = ($now >= $from && $now < $to);
        }
    }
}
unset($s);

// Service types per category
$service_types = [
    'Mechanic'    => ['Oil Change','Engine Tune-up','Brake Service','Battery Check','Tire Rotation','Full Inspection'],
    'Repair Shop' => ['Body Repair','Dent Removal','Paint Job','Windshield Fix','Frame Straightening','Scratch Removal'],
    'Towing'      => ['Flatbed Towing','Motorcycle Towing','Long-distance Tow','Roadside Assist','Battery Jump','Tire Change'],
];

// Pre-select provider from query string
$pre_provider = isset($_GET['provider']) ? (int)$_GET['provider'] : 0;

$current_page  = 'book';
$page_title    = 'Book Appointment';
$hero_title    = 'Book an Appointment';
$hero_subtitle = 'Schedule a service with your preferred provider.';
require_once '../layout/header.php';
?>


<div class="book-layout">

    <!-- ── LEFT: Live summary card ───────────────────────────────────────── -->
    <div class="book-summary" id="book-summary">
        <div class="summary-eyebrow">Booking summary</div>

        <div class="summary-provider" id="sum-provider">
            <div class="sum-avatar" id="sum-avatar">
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </div>
            <div class="sum-prov-info">
                <div class="sum-prov-name" id="sum-prov-name">Select a provider</div>
                <div class="sum-prov-cat"  id="sum-prov-cat">—</div>
            </div>
            <span class="sum-open-badge" id="sum-open-badge" style="display:none;"></span>
        </div>

        <div class="summary-divider"></div>

        <div class="summary-rows">
            <div class="sum-row">
                <span class="sum-row-label"><i class="fa-solid fa-car"></i> Vehicle</span>
                <span class="sum-row-val" id="sum-vehicle">—</span>
            </div>
            <div class="sum-row">
                <span class="sum-row-label"><i class="fa-solid fa-list-check"></i> Service</span>
                <span class="sum-row-val" id="sum-service">—</span>
            </div>
            <div class="sum-row">
                <span class="sum-row-label"><i class="fa-regular fa-calendar"></i> Date</span>
                <span class="sum-row-val" id="sum-date">—</span>
            </div>
            <div class="sum-row">
                <span class="sum-row-label"><i class="fa-regular fa-clock"></i> Time</span>
                <span class="sum-row-val" id="sum-time">—</span>
            </div>
            <div class="sum-row">
                <span class="sum-row-label"><i class="fa-solid fa-tag"></i> Est. rate</span>
                <span class="sum-row-val sum-rate" id="sum-rate">—</span>
            </div>
        </div>

        <div class="summary-divider"></div>

        <div class="sum-rating-row" id="sum-rating-row" style="display:none;">
            <div class="sum-stars" id="sum-stars"></div>
            <span class="sum-rating-txt" id="sum-rating-txt"></span>
        </div>

        <div class="sum-note" id="sum-note-preview" style="display:none;">
            <i class="fa-solid fa-note-sticky"></i>
            <span id="sum-note-text"></span>
        </div>

        <div class="sum-placeholder" id="sum-placeholder">
            <i class="fa-solid fa-calendar-check"></i>
            <p>Your booking details will appear here as you fill in the form.</p>
        </div>
    </div>

    <!-- ── RIGHT: Form ───────────────────────────────────────────────────── -->
    <div class="book-form-wrap">

        <!-- Step 1: Provider -->
        <div class="form-section">
            <div class="form-section-label">
                <span class="step-num">1</span> Choose a provider
            </div>
            <div class="provider-picker" id="provider-picker">
                <?php foreach ($shops as $i => $s): ?>
                <div class="provider-option <?= $pre_provider === $i ? 'selected' : '' ?>"
                     data-index="<?= $i ?>"
                     data-name="<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>"
                     data-cat="<?= $s['cat'] ?>"
                     data-catslug="<?= $s['catSlug'] ?>"
                     data-icon="<?= $s['icon'] ?>"
                     data-rate="<?= htmlspecialchars($s['rate'], ENT_QUOTES) ?>"
                     data-rating="<?= $s['rating'] ?>"
                     data-reviews="<?= $s['reviews'] ?>"
                     data-open="<?= $s['open'] ? '1' : '0' ?>"
                     data-hours="<?= htmlspecialchars($s['hours'], ENT_QUOTES) ?>"
                     onclick="selectProvider(this)">
                    <div class="po-avatar cat-avatar-<?= $s['catSlug'] ?>">
                        <i class="fa-solid <?= $s['icon'] ?>"></i>
                    </div>
                    <div class="po-info">
                        <div class="po-name"><?= htmlspecialchars($s['name']) ?></div>
                        <div class="po-meta">
                            <span class="po-rating"><i class="fa-solid fa-star"></i> <?= $s['rating'] ?></span>
                            <span class="po-hours"><i class="fa-regular fa-clock"></i> <?= htmlspecialchars($s['hours']) ?></span>
                            <span class="po-rate"><?= htmlspecialchars($s['rate']) ?></span>
                        </div>
                    </div>
                    <span class="po-open <?= $s['open'] ? 'open' : 'closed' ?>">
                        <?= $s['open'] ? 'Open' : 'Closed' ?>
                    </span>
                    <span class="po-check"><i class="fa-solid fa-circle-check"></i></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Step 2: Vehicle -->
        <div class="form-section">
            <div class="form-section-label">
                <span class="step-num">2</span> Your vehicle
            </div>
            <div class="styled-select-wrap">
                <i class="fa-solid fa-car ss-icon"></i>
                <select id="book-vehicle" class="styled-select" onchange="updateSummary()">
                    <option value="" disabled selected>Select your vehicle</option>
                    <?php
                    $v_opts = $conn->query("SELECT id, model_name FROM user_vehicles WHERE user_id = $current_user_id");
                    while ($v = $v_opts->fetch_assoc()):
                    ?>
                    <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['model_name']) ?></option>
                    <?php endwhile; ?>
                </select>
                <i class="fa-solid fa-chevron-down ss-arrow"></i>
            </div>
        </div>

        <!-- Step 3: Service type -->
        <div class="form-section">
            <div class="form-section-label">
                <span class="step-num">3</span> Service needed
            </div>
            <div class="service-chips" id="service-chips">
                <p class="chips-placeholder">Select a provider first to see available services.</p>
            </div>
        </div>

        <!-- Step 4: Date & Time -->
        <div class="form-section">
            <div class="form-section-label">
                <span class="step-num">4</span> Date &amp; time
            </div>
            <div class="date-time-row">
                <div class="styled-select-wrap">
                    <i class="fa-regular fa-calendar ss-icon"></i>
                    <input type="date" id="book-date" class="styled-select"
                           min="<?= date('Y-m-d') ?>"
                           onchange="updateSummary()">
                </div>
                <div class="styled-select-wrap">
                    <i class="fa-regular fa-clock ss-icon"></i>
                    <input type="time" id="book-time" class="styled-select"
                           onchange="updateSummary()">
                </div>
            </div>
        </div>

        <!-- Step 5: Notes -->
        <div class="form-section">
            <div class="form-section-label">
                <span class="step-num">5</span> Additional notes
                <span class="optional-tag">Optional</span>
            </div>
            <textarea id="book-desc" class="styled-textarea"
                      placeholder="Describe the issue or service you need (e.g., 'Engine knocking sound when idling')"
                      oninput="updateSummary()" rows="3"></textarea>
        </div>

        <!-- Submit -->
        <button class="btn-confirm" id="btn-confirm" onclick="confirmBooking()">
            <i class="fa-solid fa-calendar-check"></i>
            Confirm Booking
        </button>
        <p class="book-disclaimer">
            <i class="fa-solid fa-shield-halved"></i>
            You can cancel or reschedule up to 2 hours before your appointment.
        </p>

    </div><!-- /book-form-wrap -->
</div><!-- /book-layout -->

<!-- ── Service data for JS ─────────────────────────────────────────────────── -->
<script>
const SHOPS = <?= json_encode(array_values($shops)) ?>;
const SERVICE_TYPES = <?= json_encode($service_types) ?>;

const CAT_COLOR = { 'Mechanic':'#0ea5e9', 'Repair Shop':'#f59e0b', 'Towing':'#ef4444' };
const CAT_SLUG  = { 'Mechanic':'mechanic', 'Repair Shop':'repair-shop', 'Towing':'towing' };

let selectedProviderIndex = <?= $pre_provider ?>;
let selectedService = '';

// ── Provider selection ─────────────────────────────────
function selectProvider(el) {
    document.querySelectorAll('.provider-option').forEach(o => o.classList.remove('selected'));
    el.classList.add('selected');
    selectedProviderIndex = parseInt(el.dataset.index);
    selectedService = '';
    renderServiceChips();
    updateSummary();
}

// ── Service chips ──────────────────────────────────────
function renderServiceChips() {
    const chipsEl = document.getElementById('service-chips');
    if (selectedProviderIndex < 0) {
        chipsEl.innerHTML = '<p class="chips-placeholder">Select a provider first to see available services.</p>';
        return;
    }
    const cat      = SHOPS[selectedProviderIndex].cat;
    const services = SERVICE_TYPES[cat] || [];
    chipsEl.innerHTML = services.map(s =>
        `<button type="button" class="service-chip ${s===selectedService?'active':''}"
                 onclick="pickService('${s}')">${s}</button>`
    ).join('');
}

function pickService(s) {
    selectedService = s;
    document.querySelectorAll('.service-chip').forEach(c => {
        c.classList.toggle('active', c.textContent === s);
    });
    updateSummary();
}

// ── Live summary update ────────────────────────────────
function updateSummary() {
    const hasProvider = selectedProviderIndex >= 0 && selectedProviderIndex < SHOPS.length;
    const shop = hasProvider ? SHOPS[selectedProviderIndex] : null;

    const vehicleEl = document.getElementById('book-vehicle');
    const vehicleTxt = vehicleEl.options[vehicleEl.selectedIndex]?.text || '—';
    const dateTxt  = document.getElementById('book-date').value;
    const timeTxt  = document.getElementById('book-time').value;
    const noteTxt  = document.getElementById('book-desc').value.trim();

    // Provider section
    if (shop) {
        const color   = CAT_COLOR[shop.cat] || 'var(--red)';
        const catSlug = CAT_SLUG[shop.cat]  || 'mechanic';
        const avatar  = document.getElementById('sum-avatar');
        avatar.className = `sum-avatar cat-avatar-${catSlug}`;
        avatar.innerHTML = `<i class="fa-solid ${shop.icon}"></i>`;
        document.getElementById('sum-prov-name').textContent = shop.name;
        document.getElementById('sum-prov-cat').textContent  = shop.cat;

        const ob = document.getElementById('sum-open-badge');
        ob.textContent  = shop.open ? 'Open Now' : 'Closed';
        ob.className    = `sum-open-badge ${shop.open ? 'open' : 'closed'}`;
        ob.style.display = 'inline-flex';

        // Rating stars
        const starsEl = document.getElementById('sum-stars');
        const r = parseFloat(shop.rating);
        starsEl.innerHTML = [1,2,3,4,5].map(n => {
            const cls = r >= n ? 'full' : (r >= n-0.5 ? 'half' : 'empty');
            return `<i class="fa-${cls==='empty'?'regular':'solid'} fa-star star-${cls}"></i>`;
        }).join('');
        document.getElementById('sum-rating-txt').textContent = `${shop.rating} · ${parseInt(shop.reviews).toLocaleString()} reviews`;
        document.getElementById('sum-rating-row').style.display = 'flex';

        document.getElementById('sum-rate').textContent = shop.rate;
    } else {
        document.getElementById('sum-prov-name').textContent = 'Select a provider';
        document.getElementById('sum-prov-cat').textContent  = '—';
        document.getElementById('sum-open-badge').style.display = 'none';
        document.getElementById('sum-rating-row').style.display = 'none';
        document.getElementById('sum-rate').textContent = '—';
        const avatar = document.getElementById('sum-avatar');
        avatar.className = 'sum-avatar';
        avatar.innerHTML = '<i class="fa-solid fa-screwdriver-wrench"></i>';
    }

    document.getElementById('sum-vehicle').textContent = vehicleTxt !== 'Select your vehicle' ? vehicleTxt : '—';
    document.getElementById('sum-service').textContent = selectedService || '—';

    // Date formatting
    if (dateTxt) {
        const d = new Date(dateTxt + 'T00:00');
        document.getElementById('sum-date').textContent = d.toLocaleDateString('en-PH', { weekday:'short', month:'short', day:'numeric', year:'numeric' });
    } else {
        document.getElementById('sum-date').textContent = '—';
    }

    // Time formatting
    if (timeTxt) {
        const [h,min] = timeTxt.split(':');
        const hr = parseInt(h);
        document.getElementById('sum-time').textContent = `${hr%12||12}:${min} ${hr<12?'AM':'PM'}`;
    } else {
        document.getElementById('sum-time').textContent = '—';
    }

    // Note preview
    const notePreview = document.getElementById('sum-note-preview');
    if (noteTxt) {
        document.getElementById('sum-note-text').textContent = noteTxt.length > 80 ? noteTxt.slice(0,80)+'…' : noteTxt;
        notePreview.style.display = 'flex';
    } else {
        notePreview.style.display = 'none';
    }

    // Hide/show placeholder
    const hasAny = hasProvider || vehicleTxt !== 'Select your vehicle' || dateTxt || timeTxt;
    document.getElementById('sum-placeholder').style.display = hasAny ? 'none' : 'flex';
}

// ── Confirm booking ────────────────────────────────────
function confirmBooking() {
    const vehicle = document.getElementById('book-vehicle').value;
    const date    = document.getElementById('book-date').value;
    const time    = document.getElementById('book-time').value;

    if (selectedProviderIndex < 0) { toast('Please select a provider.'); return; }
    if (!vehicle)                   { toast('Please select your vehicle.'); return; }
    if (!selectedService)           { toast('Please choose a service type.'); return; }
    if (!date)                      { toast('Please pick a date.'); return; }
    if (!time)                      { toast('Please pick a time.'); return; }

    const btn = document.getElementById('btn-confirm');
    btn.classList.add('loading');
    btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Confirming…';
    btn.disabled = true;

    setTimeout(() => {
        toast('🎫 Booking confirmed!');
        setTimeout(() => window.location.href = 'track.php', 1500);
    }, 900);
}

// ── Init ───────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (selectedProviderIndex >= 0) {
        renderServiceChips();
    }
    updateSummary();
});
</script>

<style>
/* ── Page header ─────────────────────────────────────── */
.book-hd { margin-bottom: 20px; }
.book-hd h2 { margin: 0 0 4px; }
.book-subtitle { font-size: 12px; color: var(--muted); margin: 0; }

/* ── Two-column layout ───────────────────────────────── */
.book-layout {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 20px;
    align-items: start;
}

/* ── Summary card (LEFT) ─────────────────────────────── */
.book-summary {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 20px;
    position: sticky;
    top: 20px;
    box-shadow: 0 4px 20px rgba(0,0,0,.06);
}
.summary-eyebrow {
    font-size: 9px; font-weight: 800; text-transform: uppercase;
    letter-spacing: .1em; color: var(--muted); margin-bottom: 14px;
}

.summary-provider { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
.sum-avatar {
    width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
    background: var(--border); display: flex; align-items: center;
    justify-content: center; color: var(--muted); font-size: 16px;
    transition: background .3s;
}
.sum-prov-info { flex: 1; min-width: 0; }
.sum-prov-name { font-size: 13px; font-weight: 800; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sum-prov-cat  { font-size: 10px; color: var(--muted); margin-top: 1px; }
.sum-open-badge {
    flex-shrink: 0; font-size: 9px; font-weight: 700; padding: 2px 7px;
    border-radius: 20px; text-transform: uppercase; letter-spacing: .04em;
    display: inline-flex; align-items: center;
}
.sum-open-badge.open   { background: #dcfce7; color: #15803d; }
.sum-open-badge.closed { background: #fee2e2; color: #b91c1c; }

.summary-divider { height: 1px; background: var(--border); margin: 14px 0; }

.summary-rows { display: flex; flex-direction: column; gap: 9px; }
.sum-row { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
.sum-row-label { font-size: 10px; color: var(--muted); display: flex; align-items: center; gap: 5px; flex-shrink: 0; }
.sum-row-label i { font-size: 9px; width: 12px; }
.sum-row-val { font-size: 11px; font-weight: 600; color: var(--text); text-align: right; }
.sum-rate { color: var(--red) !important; font-size: 12px !important; font-weight: 800 !important; }

.sum-rating-row {
    display: flex; align-items: center; gap: 6px;
    background: #fefce8; border-radius: 8px; padding: 7px 10px; margin-top: 4px;
}
.sum-stars { display: flex; gap: 1px; }
.sum-stars i { font-size: 10px; }
.star-full,.star-half { color: #f59e0b; }
.star-empty { color: #d1d5db; }
.sum-rating-txt { font-size: 10px; color: #92400e; font-weight: 600; }

.sum-note {
    display: flex; gap: 7px; align-items: flex-start;
    background: #f8fafc; border-radius: 8px; padding: 8px 10px; margin-top: 6px;
    font-size: 10px; color: var(--muted); line-height: 1.5;
}
.sum-note i { color: var(--red); margin-top: 1px; flex-shrink: 0; }

.sum-placeholder {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    gap: 8px; padding: 24px 16px; text-align: center; color: var(--muted);
}
.sum-placeholder i { font-size: 24px; opacity: .25; }
.sum-placeholder p { font-size: 11px; margin: 0; line-height: 1.5; }

/* ── Avatar colors ───────────────────────────────────── */
.cat-avatar-mechanic    { background: linear-gradient(135deg,#0ea5e9,#0369a1) !important; color: #fff !important; }
.cat-avatar-repair-shop { background: linear-gradient(135deg,#f59e0b,#b45309) !important; color: #fff !important; }
.cat-avatar-towing      { background: linear-gradient(135deg,#ef4444,#b91c1c) !important; color: #fff !important; }

/* ── Form wrap (RIGHT) ───────────────────────────────── */
.book-form-wrap {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 4px 20px rgba(0,0,0,.06);
    display: flex;
    flex-direction: column;
    gap: 0;
}

/* ── Form sections ───────────────────────────────────── */
.form-section { padding-bottom: 22px; margin-bottom: 22px; border-bottom: 1px solid var(--border); }
.form-section:last-of-type { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }

.form-section-label {
    display: flex; align-items: center; gap: 8px;
    font-size: 12px; font-weight: 700; color: var(--text);
    margin-bottom: 12px;
}
.step-num {
    width: 20px; height: 20px; border-radius: 50%;
    background: var(--red); color: #fff;
    font-size: 10px; font-weight: 800;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.optional-tag { font-size: 10px; font-weight: 400; color: var(--muted); margin-left: 2px; }

/* ── Provider picker ─────────────────────────────────── */
.provider-picker {
    display: flex; flex-direction: column; gap: 6px;
    max-height: 260px; overflow-y: auto; padding-right: 2px;
}
.provider-picker::-webkit-scrollbar { width: 3px; }
.provider-picker::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

.provider-option {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 12px; border-radius: 12px;
    border: 1.5px solid var(--border); cursor: pointer;
    transition: border-color .18s, background .18s;
    position: relative;
}
.provider-option:hover    { border-color: var(--red); background: var(--red-light, #fff5f5); }
.provider-option.selected { border-color: var(--red); background: var(--red-light, #fff5f5); }

.po-avatar {
    width: 34px; height: 34px; flex-shrink: 0; border-radius: 9px;
    display: flex; align-items: center; justify-content: center; color: #fff; font-size: 13px;
}
.po-info { flex: 1; min-width: 0; }
.po-name { font-size: 12px; font-weight: 700; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.po-meta { display: flex; gap: 8px; margin-top: 2px; flex-wrap: wrap; }
.po-rating,.po-hours,.po-rate { font-size: 10px; color: var(--muted); display: flex; align-items: center; gap: 3px; }
.po-rating i { color: #f59e0b; font-size: 9px; }
.po-hours i  { font-size: 9px; }
.po-rate     { font-weight: 600; color: var(--red); }

.po-open { font-size: 9px; font-weight: 700; padding: 2px 7px; border-radius: 20px; flex-shrink: 0; }
.po-open.open   { background: #dcfce7; color: #15803d; }
.po-open.closed { background: #fee2e2; color: #b91c1c; }

.po-check { color: var(--red); font-size: 15px; opacity: 0; transition: opacity .18s; flex-shrink: 0; }
.provider-option.selected .po-check { opacity: 1; }

/* ── Styled inputs ───────────────────────────────────── */
.styled-select-wrap {
    position: relative; display: flex; align-items: center;
    border: 1.5px solid var(--border); border-radius: 12px;
    padding: 0 12px; background: var(--white);
    transition: border-color .2s, box-shadow .2s;
}
.styled-select-wrap:focus-within {
    border-color: var(--red); box-shadow: 0 0 0 3px rgba(198,31,45,.08);
}
.ss-icon  { color: var(--muted); font-size: 12px; flex-shrink: 0; }
.ss-arrow { color: var(--muted); font-size: 10px; flex-shrink: 0; pointer-events: none; }
.styled-select {
    flex: 1; border: none; outline: none; padding: 11px 8px;
    font-size: 12px; color: var(--text); background: transparent;
    appearance: none; -webkit-appearance: none; cursor: pointer;
}
.styled-select option:disabled { color: var(--muted); }

.date-time-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

.styled-textarea {
    width: 100%; border: 1.5px solid var(--border); border-radius: 12px;
    padding: 11px 14px; font-size: 12px; color: var(--text);
    resize: vertical; outline: none; font-family: inherit;
    transition: border-color .2s, box-shadow .2s; background: var(--white);
    box-sizing: border-box;
}
.styled-textarea:focus {
    border-color: var(--red); box-shadow: 0 0 0 3px rgba(198,31,45,.08);
}
.styled-textarea::placeholder { color: var(--muted); }

/* ── Service chips ───────────────────────────────────── */
.service-chips { display: flex; flex-wrap: wrap; gap: 7px; }
.chips-placeholder { font-size: 11px; color: var(--muted); margin: 0; font-style: italic; }
.service-chip {
    padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 600;
    border: 1.5px solid var(--border); background: var(--white); color: var(--muted);
    cursor: pointer; transition: .18s;
}
.service-chip:hover  { border-color: var(--red); color: var(--red); }
.service-chip.active { background: var(--red); color: #fff; border-color: var(--red); }

/* ── Submit button ───────────────────────────────────── */
.btn-confirm {
    width: 100%; padding: 14px; border-radius: 14px; border: none;
    background: var(--red); color: #fff; font-size: 14px; font-weight: 800;
    cursor: pointer; display: flex; align-items: center; justify-content: center;
    gap: 8px; transition: background .18s, transform .12s, box-shadow .18s;
    box-shadow: 0 4px 14px rgba(198,31,45,.3); margin-top: 8px;
}
.btn-confirm:hover:not(:disabled) {
    background: var(--red-dark, #a81727);
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(198,31,45,.38);
}
.btn-confirm:disabled,.btn-confirm.loading {
    opacity: .75; cursor: not-allowed; transform: none;
}
.book-disclaimer {
    text-align: center; font-size: 10px; color: var(--muted);
    margin: 10px 0 0; display: flex; align-items: center; justify-content: center; gap: 5px;
}
.book-disclaimer i { color: var(--red); font-size: 10px; }
</style>

<?php require_once '../layout/footer.php'; ?>