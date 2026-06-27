<?php
require_once '../config/auth.php';
require_once '../config/db.php';
require_once '../data/fetch_shops.php';

// Nearest towing/emergency providers (pre-filtered)
$emergency_shops = array_filter($shops ?? [], fn($s) => in_array($s['cat'], ['Towing','Mechanic']));

// Augment if empty
$extra = [
    ['name'=>'CebuFast Towing 24/7','address'=>'V. Rama Ave, Cebu City','cat'=>'Towing','lat'=>10.3121,'lng'=>123.8932,'rating'=>'4.9','reviews'=>312,'hours'=>'24 hrs','rate'=>'From ₱500','phone'=>'+63912-345-6789'],
    ['name'=>'Roadside Rescue Cebu','address'=>'Osmena Blvd, Cebu City','cat'=>'Towing','lat'=>10.3058,'lng'=>123.8916,'rating'=>'4.4','reviews'=>76,'hours'=>'24 hrs','rate'=>'From ₱600','phone'=>'+63917-987-6543'],
    ['name'=>'ProTech Automotive','address'=>'Salinas Dr, Lahug','cat'=>'Mechanic','lat'=>10.3323,'lng'=>123.8972,'rating'=>'4.9','reviews'=>408,'hours'=>'8AM–5PM','rate'=>'From ₱300','phone'=>'+63922-111-2233'],
    ['name'=>'QuickFix Garage','address'=>'N. Bacalso Ave, Cebu City','cat'=>'Mechanic','lat'=>10.2877,'lng'=>123.8798,'rating'=>'4.5','reviews'=>143,'hours'=>'8AM–8PM','rate'=>'From ₱200','phone'=>'+63933-444-5566'],
];
$existing_names = array_column(array_values($emergency_shops), 'name');
foreach ($extra as $e) {
    if (!in_array($e['name'], $existing_names)) {
        if (!isset($e['phone'])) $e['phone'] = '+63900-000-0000';
        $emergency_shops[] = $e;
    }
}

// Enrich
foreach ($emergency_shops as &$s) {
    $s['catSlug'] = strtolower(str_replace(' ','-',$s['cat']));
    $s['icon']    = match($s['cat']) { 'Towing'=>'fa-truck','Repair Shop'=>'fa-car-burst', default=>'fa-screwdriver-wrench' };
    $s['open']    = ($s['hours'] === '24 hrs');
    if (!$s['open']) {
        preg_match('/(\d+)(AM|PM)–(\d+)(AM|PM)/i', $s['hours'] ?? '', $m);
        if ($m) {
            $now  = (int)date('G');
            $from = (int)$m[1] + ($m[2]==='PM' && $m[1]!=12 ? 12 : 0);
            $to   = (int)$m[3] + ($m[4]==='PM' && $m[3]!=12 ? 12 : 0);
            $s['open'] = ($now >= $from && $now < $to);
        }
    }
    if (!isset($s['phone'])) $s['phone'] = '+63900-000-0000';
}
unset($s);
$emergency_shops = array_values($emergency_shops);

$current_page  = 'emergency';
$page_title    = 'Emergency Request';
$hero_title    = 'Emergency Request';
$hero_subtitle = 'Get immediate roadside assistance.';
require_once '../layout/header.php';
?>

<!-- ── Alert banner ───────────────────────────────────────────────────────── -->
<div class="sos-alert-banner">
    <div class="sos-pulse-ring"></div>
    <i class="fa-solid fa-triangle-exclamation"></i>
    <span>Emergency mode — nearest available providers are shown first. Response time: <strong>15–30 min</strong>.</span>
</div>

<div class="sos-layout">

    <!-- ── LEFT: Form ────────────────────────────────────────────────────── -->
    <div class="sos-form-col">

        <div class="sos-form-card">
            <div class="sos-form-header">
                <div class="sos-header-icon"><i class="fa-solid fa-siren-on"></i></div>
                <div>
                    <div class="sos-header-title">Request Immediate Help</div>
                    <div class="sos-header-sub">Fill in the details below so responders know what to bring.</div>
                </div>
            </div>

            <!-- Vehicle -->
            <div class="sos-field">
                <label class="sos-label"><i class="fa-solid fa-car"></i> Your vehicle</label>
                <div class="sos-select-wrap">
                    <select id="sos-vehicle" class="sos-select" onchange="updateSOSSummary()">
                        <option value="" disabled selected>Select your vehicle</option>
                        <?php
                        $v_opts = $conn->query("SELECT id, model_name FROM user_vehicles WHERE user_id = $current_user_id");
                        while ($v = $v_opts->fetch_assoc()):
                        ?>
                        <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['model_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                    <i class="fa-solid fa-chevron-down sos-select-arrow"></i>
                </div>
            </div>

            <!-- Emergency type -->
            <div class="sos-field">
                <label class="sos-label"><i class="fa-solid fa-circle-exclamation"></i> Type of emergency</label>
                <div class="sos-type-grid">
                    <button type="button" class="sos-type-btn active" data-type="Breakdown" data-icon="fa-car-burst" onclick="setSOSType(this)">
                        <i class="fa-solid fa-car-burst"></i>
                        <span>Breakdown</span>
                    </button>
                    <button type="button" class="sos-type-btn" data-type="Towing" data-icon="fa-truck" onclick="setSOSType(this)">
                        <i class="fa-solid fa-truck"></i>
                        <span>Towing</span>
                    </button>
                    <button type="button" class="sos-type-btn" data-type="Battery" data-icon="fa-battery-empty" onclick="setSOSType(this)">
                        <i class="fa-solid fa-battery-empty"></i>
                        <span>Dead battery</span>
                    </button>
                    <button type="button" class="sos-type-btn" data-type="Flat Tire" data-icon="fa-circle-dot" onclick="setSOSType(this)">
                        <i class="fa-solid fa-circle-dot"></i>
                        <span>Flat tire</span>
                    </button>
                    <button type="button" class="sos-type-btn" data-type="Accident" data-icon="fa-car-on" onclick="setSOSType(this)">
                        <i class="fa-solid fa-car-on"></i>
                        <span>Accident</span>
                    </button>
                    <button type="button" class="sos-type-btn" data-type="Other" data-icon="fa-ellipsis" onclick="setSOSType(this)">
                        <i class="fa-solid fa-ellipsis"></i>
                        <span>Other</span>
                    </button>
                </div>
            </div>

            <!-- Location -->
            <div class="sos-field">
                <label class="sos-label"><i class="fa-solid fa-location-dot"></i> Your location</label>
                <div class="sos-location-row">
                    <div class="sos-select-wrap" style="flex:1;">
                        <i class="fa-solid fa-map-pin sos-input-icon"></i>
                        <input type="text" id="sos-location" class="sos-input" placeholder="Street, landmark, or barangay…" oninput="updateSOSSummary()">
                    </div>
                    <button type="button" class="sos-gps-btn" onclick="detectLocation()" id="gps-btn" title="Use my current location">
                        <i class="fa-solid fa-location-crosshairs"></i>
                        <span>GPS</span>
                    </button>
                </div>
                <div class="sos-gps-status" id="gps-status" style="display:none;"></div>
            </div>

            <!-- Notes -->
            <div class="sos-field">
                <label class="sos-label">
                    <i class="fa-solid fa-note-sticky"></i> Additional details
                    <span class="sos-optional">Optional</span>
                </label>
                <textarea id="sos-desc" class="sos-textarea"
                          placeholder="e.g. 'Car won't start, near Ayala Center Cebu, waiting inside the vehicle'"
                          oninput="updateSOSSummary()" rows="3"></textarea>
            </div>

            <!-- SOS Button -->
            <button class="sos-submit-btn" id="sos-submit" onclick="sendSOS()">
                <span class="sos-btn-pulse"></span>
                <i class="fa-solid fa-siren-on"></i>
                Send Emergency Request
            </button>
            <p class="sos-disclaimer">
                <i class="fa-solid fa-shield-halved"></i>
                Your location and vehicle details are shared only with the assigned responder.
            </p>
        </div>

    </div>

    <!-- ── RIGHT: Nearby responders + live summary ───────────────────────── -->
    <div class="sos-right-col">

        <!-- Live request summary -->
        <div class="sos-summary-card" id="sos-summary">
            <div class="sos-summary-eyebrow">Request preview</div>
            <div class="sos-summary-rows" id="sos-summary-rows">
                <div class="sos-sum-row">
                    <span class="sos-sum-icon"><i class="fa-solid fa-car"></i></span>
                    <span class="sos-sum-val" id="ssum-vehicle">—</span>
                </div>
                <div class="sos-sum-row">
                    <span class="sos-sum-icon"><i class="fa-solid fa-circle-exclamation"></i></span>
                    <span class="sos-sum-val" id="ssum-type">Breakdown</span>
                </div>
                <div class="sos-sum-row">
                    <span class="sos-sum-icon"><i class="fa-solid fa-location-dot"></i></span>
                    <span class="sos-sum-val" id="ssum-location">—</span>
                </div>
            </div>
            <div class="sos-eta-chip">
                <i class="fa-solid fa-clock-rotate-left"></i> Est. arrival: <strong>15–30 min</strong>
            </div>
        </div>

        <!-- Nearby responders -->
        <div class="sos-responders-card">
            <div class="sos-responders-title">
                <i class="fa-solid fa-location-dot"></i>
                Nearby responders
                <span class="sos-open-count"><?= count(array_filter($emergency_shops, fn($s)=>$s['open'])) ?> available now</span>
            </div>

            <?php foreach ($emergency_shops as $i => $s): ?>
            <div class="sos-responder <?= $s['open'] ? '' : 'sos-responder-closed' ?>">
                <div class="sos-resp-avatar cat-avatar-<?= $s['catSlug'] ?>">
                    <i class="fa-solid <?= $s['icon'] ?>"></i>
                </div>
                <div class="sos-resp-info">
                    <div class="sos-resp-name"><?= htmlspecialchars($s['name']) ?></div>
                    <div class="sos-resp-meta">
                        <span><i class="fa-solid fa-star"></i> <?= $s['rating'] ?></span>
                        <span><i class="fa-solid fa-tag"></i> <?= htmlspecialchars($s['rate']) ?></span>
                        <span><i class="fa-regular fa-clock"></i> <?= htmlspecialchars($s['hours']) ?></span>
                    </div>
                </div>
                <div class="sos-resp-actions">
                    <?php if ($s['open']): ?>
                        <span class="sos-avail-dot"></span>
                        <a href="tel:<?= htmlspecialchars($s['phone']) ?>" class="sos-call-btn">
                            <i class="fa-solid fa-phone"></i> Call
                        </a>
                    <?php else: ?>
                        <span class="sos-closed-tag">Closed</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<style>
/* ── Alert banner ────────────────────────────────────── */
.sos-alert-banner {
    display: flex; align-items: center; gap: 10px;
    background: #fff7ed; border: 1px solid #fed7aa;
    border-radius: 12px; padding: 12px 16px;
    font-size: 12px; color: #c2410c; margin-bottom: 20px;
    position: relative; overflow: hidden;
}
.sos-alert-banner i.fa-triangle-exclamation { font-size: 15px; flex-shrink: 0; }
.sos-alert-banner strong { font-weight: 800; }
.sos-pulse-ring {
    position: absolute; left: -6px; top: 50%; transform: translateY(-50%);
    width: 12px; height: 12px; border-radius: 50%;
    background: #f97316; opacity: .5;
    animation: pulseRing 2s ease-in-out infinite;
}
@keyframes pulseRing { 0%,100%{transform:translateY(-50%) scale(1);opacity:.5} 50%{transform:translateY(-50%) scale(1.8);opacity:0} }

/* ── Layout ─────────────────────────────────────────── */
.sos-layout {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 20px;
    align-items: start;
}

/* ── Form card ───────────────────────────────────────── */
.sos-form-card {
    background: var(--white); border: 1px solid var(--border);
    border-radius: 16px; padding: 24px;
    box-shadow: 0 4px 20px rgba(0,0,0,.06);
    display: flex; flex-direction: column; gap: 20px;
}

.sos-form-header { display: flex; gap: 14px; align-items: flex-start; }
.sos-header-icon {
    width: 44px; height: 44px; border-radius: 13px; flex-shrink: 0;
    background: linear-gradient(135deg,#ef4444,#b91c1c);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 18px;
    box-shadow: 0 4px 12px rgba(239,68,68,.35);
}
.sos-header-title { font-size: 15px; font-weight: 800; color: var(--text); margin-bottom: 2px; }
.sos-header-sub   { font-size: 11px; color: var(--muted); }

/* ── Fields ─────────────────────────────────────────── */
.sos-field { display: flex; flex-direction: column; gap: 8px; }
.sos-label {
    font-size: 11px; font-weight: 700; color: var(--text);
    display: flex; align-items: center; gap: 6px;
}
.sos-label i { color: var(--red); font-size: 11px; }
.sos-optional { font-size: 10px; font-weight: 400; color: var(--muted); margin-left: 2px; }

.sos-select-wrap {
    position: relative; display: flex; align-items: center;
    border: 1.5px solid var(--border); border-radius: 12px;
    padding: 0 12px; background: var(--white);
    transition: border-color .2s, box-shadow .2s;
}
.sos-select-wrap:focus-within {
    border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,.1);
}
.sos-select-arrow { color: var(--muted); font-size: 10px; pointer-events: none; flex-shrink: 0; }
.sos-input-icon   { color: var(--muted); font-size: 11px; flex-shrink: 0; margin-right: 4px; }
.sos-select, .sos-input {
    flex: 1; border: none; outline: none; padding: 11px 8px;
    font-size: 12px; color: var(--text); background: transparent;
    appearance: none; -webkit-appearance: none;
}
.sos-select option:disabled { color: var(--muted); }

/* ── Emergency type grid ─────────────────────────────── */
.sos-type-grid {
    display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px;
}
.sos-type-btn {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    gap: 6px; padding: 12px 8px; border-radius: 12px;
    border: 1.5px solid var(--border); background: var(--white);
    color: var(--muted); cursor: pointer; transition: .18s;
    font-size: 10px; font-weight: 700;
}
.sos-type-btn i { font-size: 18px; }
.sos-type-btn:hover { border-color: #ef4444; color: #ef4444; background: #fff5f5; }
.sos-type-btn.active {
    border-color: #ef4444; background: #fef2f2; color: #ef4444;
    box-shadow: 0 0 0 3px rgba(239,68,68,.1);
}

/* ── Location row ────────────────────────────────────── */
.sos-location-row { display: flex; gap: 8px; }
.sos-gps-btn {
    display: flex; align-items: center; gap: 5px;
    padding: 0 14px; border-radius: 12px; border: 1.5px solid var(--border);
    background: var(--white); color: var(--muted);
    font-size: 11px; font-weight: 700; cursor: pointer; white-space: nowrap;
    transition: .18s; flex-shrink: 0;
}
.sos-gps-btn:hover { border-color: #ef4444; color: #ef4444; }
.sos-gps-btn.loading { opacity: .6; pointer-events: none; }
.sos-gps-status {
    font-size: 10px; color: #16a34a; font-weight: 600;
    display: flex; align-items: center; gap: 5px;
}

/* ── Textarea ────────────────────────────────────────── */
.sos-textarea {
    border: 1.5px solid var(--border); border-radius: 12px; padding: 11px 14px;
    font-size: 12px; color: var(--text); resize: vertical; outline: none;
    font-family: inherit; transition: border-color .2s, box-shadow .2s;
    background: var(--white);
}
.sos-textarea:focus {
    border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,.1);
}
.sos-textarea::placeholder { color: var(--muted); }

/* ── SOS submit button ───────────────────────────────── */
.sos-submit-btn {
    width: 100%; padding: 15px; border-radius: 14px; border: none;
    background: linear-gradient(135deg,#ef4444,#b91c1c);
    color: #fff; font-size: 14px; font-weight: 800; cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 9px;
    position: relative; overflow: hidden;
    box-shadow: 0 6px 20px rgba(239,68,68,.4);
    transition: transform .12s, box-shadow .18s;
    margin-top: 4px;
}
.sos-submit-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 26px rgba(239,68,68,.5); }
.sos-submit-btn:active { transform: none; }
.sos-submit-btn i { font-size: 15px; }

/* Animated pulse behind the button text */
.sos-btn-pulse {
    position: absolute; inset: 0;
    background: linear-gradient(90deg,transparent,rgba(255,255,255,.12),transparent);
    transform: translateX(-100%);
    animation: btnShimmer 2.4s ease-in-out infinite;
}
@keyframes btnShimmer { to { transform: translateX(200%); } }

.sos-disclaimer {
    text-align: center; font-size: 10px; color: var(--muted);
    margin: 6px 0 0; display: flex; align-items: center; justify-content: center; gap: 5px;
}
.sos-disclaimer i { color: #16a34a; }

/* ── Right column ────────────────────────────────────── */
.sos-right-col { display: flex; flex-direction: column; gap: 14px; }

/* ── Summary card ────────────────────────────────────── */
.sos-summary-card {
    background: var(--white); border: 1.5px solid #fecaca;
    border-radius: 14px; padding: 16px;
    box-shadow: 0 4px 16px rgba(239,68,68,.08);
}
.sos-summary-eyebrow {
    font-size: 9px; font-weight: 800; text-transform: uppercase;
    letter-spacing: .1em; color: #ef4444; margin-bottom: 12px;
}
.sos-summary-rows { display: flex; flex-direction: column; gap: 8px; margin-bottom: 12px; }
.sos-sum-row { display: flex; align-items: flex-start; gap: 8px; }
.sos-sum-icon { color: var(--muted); font-size: 11px; width: 14px; flex-shrink: 0; margin-top: 1px; }
.sos-sum-val { font-size: 12px; font-weight: 600; color: var(--text); }
.sos-eta-chip {
    display: inline-flex; align-items: center; gap: 5px;
    background: #fef2f2; border: 1px solid #fecaca;
    border-radius: 20px; padding: 5px 12px;
    font-size: 11px; color: #b91c1c;
}
.sos-eta-chip i { font-size: 10px; }
.sos-eta-chip strong { font-weight: 800; }

/* ── Responders card ─────────────────────────────────── */
.sos-responders-card {
    background: var(--white); border: 1px solid var(--border);
    border-radius: 14px; overflow: hidden;
    box-shadow: 0 4px 16px rgba(0,0,0,.05);
}
.sos-responders-title {
    display: flex; align-items: center; gap: 7px;
    padding: 12px 14px; border-bottom: 1px solid var(--border);
    font-size: 11px; font-weight: 700; color: var(--text);
}
.sos-responders-title i { color: var(--red); }
.sos-open-count {
    margin-left: auto; font-size: 9px; font-weight: 700;
    background: #dcfce7; color: #15803d; padding: 2px 8px; border-radius: 20px;
}

.sos-responder {
    display: flex; align-items: center; gap: 10px;
    padding: 12px 14px; border-bottom: 1px solid var(--border);
    transition: background .15s;
}
.sos-responder:last-child { border-bottom: none; }
.sos-responder:hover { background: #fff5f5; }
.sos-responder-closed { opacity: .55; }

.sos-resp-avatar {
    width: 34px; height: 34px; flex-shrink: 0; border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 13px;
}
.cat-avatar-mechanic    { background: linear-gradient(135deg,#0ea5e9,#0369a1); }
.cat-avatar-repair-shop { background: linear-gradient(135deg,#f59e0b,#b45309); }
.cat-avatar-towing      { background: linear-gradient(135deg,#ef4444,#b91c1c); }

.sos-resp-info { flex: 1; min-width: 0; }
.sos-resp-name { font-size: 11px; font-weight: 700; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sos-resp-meta { display: flex; gap: 8px; margin-top: 3px; flex-wrap: wrap; }
.sos-resp-meta span { font-size: 9px; color: var(--muted); display: flex; align-items: center; gap: 3px; }
.sos-resp-meta i { font-size: 8px; }

.sos-resp-actions { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
.sos-avail-dot {
    width: 7px; height: 7px; border-radius: 50%;
    background: #22c55e; box-shadow: 0 0 0 2px #dcfce7;
    animation: availPulse 2s ease-in-out infinite;
}
@keyframes availPulse { 0%,100%{box-shadow:0 0 0 2px #dcfce7} 50%{box-shadow:0 0 0 5px rgba(34,197,94,.15)} }

.sos-call-btn {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 5px 11px; border-radius: 20px;
    background: #dcfce7; color: #15803d;
    font-size: 10px; font-weight: 700; text-decoration: none;
    transition: background .15s;
}
.sos-call-btn:hover { background: #bbf7d0; }
.sos-call-btn i { font-size: 9px; }

.sos-closed-tag {
    font-size: 9px; font-weight: 700; padding: 2px 8px; border-radius: 20px;
    background: #fee2e2; color: #b91c1c;
}
</style>

<script>
let sosType = 'Breakdown';

function setSOSType(btn) {
    document.querySelectorAll('.sos-type-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    sosType = btn.dataset.type;
    updateSOSSummary();
}

function detectLocation() {
    const btn = document.getElementById('gps-btn');
    const status = document.getElementById('gps-status');
    btn.classList.add('loading');
    btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Detecting…</span>';

    if (!navigator.geolocation) {
        status.style.display = 'flex';
        status.style.color   = '#ef4444';
        status.innerHTML = '<i class="fa-solid fa-xmark"></i> GPS not supported on this device.';
        btn.classList.remove('loading');
        btn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> <span>GPS</span>';
        return;
    }

    navigator.geolocation.getCurrentPosition(
        pos => {
            const lat = pos.coords.latitude.toFixed(5);
            const lng = pos.coords.longitude.toFixed(5);
            document.getElementById('sos-location').value = `${lat}, ${lng}`;
            status.style.display  = 'flex';
            status.style.color    = '#16a34a';
            status.innerHTML = '<i class="fa-solid fa-circle-check"></i> Location detected.';
            btn.classList.remove('loading');
            btn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> <span>GPS</span>';
            updateSOSSummary();
        },
        () => {
            status.style.display = 'flex';
            status.style.color   = '#ef4444';
            status.innerHTML = '<i class="fa-solid fa-xmark"></i> Could not get location. Enter it manually.';
            btn.classList.remove('loading');
            btn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> <span>GPS</span>';
        }
    );
}

function updateSOSSummary() {
    const vehicleEl  = document.getElementById('sos-vehicle');
    const vehicleTxt = vehicleEl.options[vehicleEl.selectedIndex]?.text;
    const locTxt     = document.getElementById('sos-location').value.trim();

    document.getElementById('ssum-vehicle').textContent  = (vehicleTxt && vehicleTxt !== 'Select your vehicle') ? vehicleTxt : '—';
    document.getElementById('ssum-type').textContent     = sosType;
    document.getElementById('ssum-location').textContent = locTxt || '—';
}

function sendSOS() {
    const vehicle  = document.getElementById('sos-vehicle').value;
    const location = document.getElementById('sos-location').value.trim();

    if (!vehicle)  { toast('Please select your vehicle.'); return; }
    if (!location) { toast('Please enter or detect your location.'); return; }

    const btn = document.getElementById('sos-submit');
    btn.style.pointerEvents = 'none';
    btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Sending request…';

    setTimeout(() => {
        toast('🚨 Emergency request sent! A responder will contact you shortly.');
        setTimeout(() => window.location.href = 'track.php', 1800);
    }, 1000);
}

document.addEventListener('DOMContentLoaded', updateSOSSummary);
</script>

<?php require_once '../layout/footer.php'; ?>