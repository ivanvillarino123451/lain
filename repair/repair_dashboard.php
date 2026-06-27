<?php
session_start();

// 1. GATEKEEPER: Secure authentication validation matching 'repair' role key
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'repair') {
    header("Location: ../login/login.php");
    exit();
}

// 2. BACKEND ENGINE MOCKS (Swap with database query maps during integration)
$shop_name = "Ace Quick Fix Shop";
$shop_email = $_SESSION['email'] ?? "contact@acefix.com";
$availability_status = "Active & Open";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VESESC | Repair Shop Command Matrix</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #e80317c1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background:   #8e020e; }
    </style>
</head>
<body class="bg-slate-50 flex h-screen text-zinc-800 font-sans overflow-hidden">

    <aside class="w-64 bg-white border-r-2 border-zinc-200 flex flex-col justify-between p-6 shrink-0 hidden md:flex shadow-sm">
        <div>
            <div class="text-2xl font-black tracking-wider text-red-600 mb-6">
                VERESC SHOP <span class="text-xs text-zinc-500 block font-normal tracking-normal">WORKSHOP COMMAND MATRIX</span>
            </div>
            <nav class="space-y-1">
                <button onclick="switchTab('overview')" id="nav-overview" class="w-full text-left py-2 px-4 rounded-lg bg-red-600 text-white font-bold transition flex items-center gap-3 shadow-md shadow-red-600/10 text-sm">
                    <i class="fa-solid fa-chart-pie w-5"></i> Overview
                </button>
                <button onclick="switchTab('profile')" id="nav-profile" class="w-full text-left py-2 px-4 rounded-lg text-zinc-600 hover:text-red-600 hover:bg-red-50 transition flex items-center gap-3 font-medium text-sm">
                    <i class="fa-solid fa-store w-5"></i> Services & Pricing
                </button>
                <button onclick="switchTab('bookings')" id="nav-bookings" class="w-full text-left py-2 px-4 rounded-lg text-zinc-600 hover:text-red-600 hover:bg-red-50 transition flex items-center gap-3 font-medium text-sm">
                    <i class="fa-solid fa-calendar-check w-5"></i> Bookings & Schedule
                </button>
                <button onclick="switchTab('employees')" id="nav-employees" class="w-full text-left py-2 px-4 rounded-lg text-zinc-600 hover:text-red-600 hover:bg-red-50 transition flex items-center gap-3 font-medium text-sm">
                    <i class="fa-solid fa-users-gear w-5"></i> Staff Mechanics
                </button>
                <button onclick="switchTab('inventory')" id="nav-inventory" class="w-full text-left py-2 px-4 rounded-lg text-zinc-600 hover:text-red-600 hover:bg-red-50 transition flex items-center gap-3 font-medium text-sm">
                    <i class="fa-solid fa-boxes-stacked w-5"></i> Stock Inventory
                </button>
                <button onclick="switchTab('records')" id="nav-records" class="w-full text-left py-2 px-4 rounded-lg text-zinc-600 hover:text-red-600 hover:bg-red-50 transition flex items-center gap-3 font-medium text-sm">
                    <i class="fa-solid fa-folder-open w-5"></i> Customer Logs
                </button>
                <button onclick="switchTab('reviews')" id="nav-reviews" class="w-full text-left py-2 px-4 rounded-lg text-zinc-600 hover:text-red-600 hover:bg-red-50 transition flex items-center gap-3 font-medium text-sm">
                    <i class="fa-solid fa-star w-5"></i> Reviews Audit
                </button>
            </nav>
        </div>
        <div class="border-t border-zinc-200 pt-4">
            <p class="text-xs text-zinc-500 mb-2">Node Access: <?php echo htmlspecialchars($shop_email); ?></p>
            <a href="../login/logout.php" class="text-sm font-bold text-red-600 hover:text-red-700 transition flex items-center gap-2">
                <i class="fa-solid fa-power-off"></i> Secure Logout
            </a>
        </div>
    </aside>

    <div class="flex-1 bg-slate-50 text-zinc-900 flex flex-col overflow-hidden">
        
        <header class="bg-red-600 text-white px-8 py-5 flex justify-between items-center shrink-0 shadow-sm">
            <h1 id="view-title" class="text-lg font-mono font-bold tracking-tight">WORKSHOP MATRIX: <span class="text-white bg-red-700/50 px-2.5 py-1 rounded border border-red-500/30"><?php echo $availability_status; ?></span></h1>
        </header>

        <main class="flex-1 overflow-y-auto p-4 md:p-8">

            <div id="tab-overview" class="space-y-8">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="p-6 bg-white border border-zinc-200 rounded-xl shadow-sm border-l-4 border-red-600">
                        <p class="text-xs font-bold text-zinc-500 uppercase">Gross Revenue Metrics</p>
                        <p class="text-3xl font-black text-emerald-600 mt-1">&#8369;248,930</p>
                    </div>
                    <div class="p-6 bg-white border border-zinc-200 rounded-xl shadow-sm border-l-4 border-red-600">
                        <p class="text-xs text-zinc-500 uppercase font-bold">Active Repair Progress</p>
                        <p class="text-3xl font-black text-red-600 mt-1">5 Work Orders</p>
                    </div>
                    <div class="p-6 bg-white border border-zinc-200 rounded-xl shadow-sm border-l-4 border-red-600">
                        <p class="text-xs text-zinc-500 uppercase font-bold">Active Staff Force</p>
                        <p class="text-3xl font-black text-zinc-900 mt-1">4 Mechanics</p>
                    </div>
                    <div class="p-6 bg-white border border-zinc-200 rounded-xl shadow-sm border-l-4 border-red-600">
                        <p class="text-xs text-zinc-500 uppercase font-bold">Ecosystem Rating</p>
                        <p class="text-3xl font-black text-amber-500 mt-1">4.8 <span class="text-sm font-normal text-zinc-400">★</span></p>
                    </div>
                </div>

                <div class="bg-white border border-zinc-200 rounded-xl shadow-sm overflow-hidden">
                    <div class="bg-white border-b border-zinc-200 px-6 py-4 font-bold flex justify-between items-center">
                        <span>Ecosystem Income & Transaction Stream</span>
                        <span class="text-xs bg-emerald-50 text-emerald-700 font-bold px-2.5 py-1 rounded">Live Revenue Node</span>
                    </div>
                    <div class="divide-y divide-zinc-100">
                        <div class="p-4 flex justify-between items-center bg-zinc-50/30 hover:bg-slate-50 transition">
                            <div>
                                <p class="font-bold text-sm text-zinc-900">Engine Re-Calibration Invoice #9421</p>
                                <p class="text-xs text-zinc-500">Payer: Juan Dela Cruz • Channel: Online Payment</p>
                            </div>
                            <span class="font-black text-emerald-600 text-sm">+&#8369;14,500.00</span>
                        </div>
                        <div class="p-4 flex justify-between items-center bg-zinc-50/30 hover:bg-slate-50 transition">
                            <div>
                                <p class="font-bold text-sm text-zinc-900">Brake Pad Diagnostics Invoice #9420</p>
                                <p class="text-xs text-zinc-500">Payer: Maria Santos • Channel: Cash Settlement</p>
                            </div>
                            <span class="font-black text-emerald-600 text-sm">+&#8369;3,200.00</span>
                        </div>
                    </div>
                </div>
            </div>

            <div id="tab-profile" class="hidden space-y-6">
                <div class="flex justify-between items-center">
                    <h2 class="text-lg font-bold text-zinc-900">Service Catalog Control</h2>
                    <button onclick="alert('Launch service configurator')" class="bg-red-600 text-white text-xs font-bold px-4 py-2 rounded-lg hover:bg-red-700 transition shadow-sm"><i class="fa-solid fa-plus mr-1"></i> Add Service Entity</button>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white p-6 border border-zinc-200 rounded-xl shadow-sm space-y-4">
                        <h3 class="font-bold text-zinc-900 border-b border-zinc-200 pb-2"><i class="fa-solid fa-list-check text-red-600 mr-2"></i> Active Rates Directory</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center p-3 border border-zinc-100 rounded-lg">
                                <div><p class="font-bold text-sm">Computerized Engine Tuning</p><p class="text-xs text-zinc-400">Duration: ~2 hours</p></div>
                                <span class="font-mono text-sm font-black text-red-600">&#8369;4,500</span>
                            </div>
                            <div class="flex justify-between items-center p-3 border border-zinc-100 rounded-lg">
                                <div><p class="font-bold text-sm">Brake System Refurbishment</p><p class="text-xs text-zinc-400">Duration: ~1.5 hours</p></div>
                                <span class="font-mono text-sm font-black text-red-600">&#8369;2,800</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-6 border border-zinc-200 rounded-xl shadow-sm space-y-4">
                        <h3 class="font-bold text-zinc-900 border-b border-zinc-200 pb-2"><i class="fa-solid fa-tags text-red-600 mr-2"></i> Active Campaign Rates & Promotions</h3>
                        <div class="p-4 border-2 border-dashed border-red-200 bg-red-50/50 rounded-xl">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-black text-red-600 text-sm">PROMO NODE: rainy_safety_26</h4>
                                    <p class="text-xs text-zinc-600 mt-1">15% Discount across basic diagnostics campaigns.</p>
                                </div>
                                <span class="bg-red-600 text-white text-[10px] uppercase font-bold px-2 py-0.5 rounded animate-pulse">Live</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="tab-bookings" class="hidden space-y-6">
                <div class="bg-white border border-zinc-200 rounded-xl shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-zinc-200 flex justify-between items-center">
                        <h2 class="text-lg font-bold text-zinc-900">Active Bookings Queue</h2>
                        <span class="bg-red-100 text-red-800 text-xs font-black px-3 py-1 rounded-full">2 Actions Pending</span>
                    </div>
                    <table class="w-full text-left text-sm">
                        <thead class="bg-zinc-50 border-b border-zinc-200 text-zinc-700 uppercase text-xs font-mono">
                            <tr>
                                <th class="p-4">Customer Node</th>
                                <th class="p-4">Vehicle Model</th>
                                <th class="p-4">Requested Pipeline</th>
                                <th class="p-4">Schedule Frame</th>
                                <th class="p-4 text-right">Intervention</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 text-zinc-800">
                            <tr class="hover:bg-red-50/10 transition">
                                <td class="p-4 font-bold text-zinc-900">Alan Turing</td>
                                <td class="p-4 font-mono text-xs">Toyota Vios (2022)</td>
                                <td class="p-4"><span class="bg-red-100 text-red-800 text-xs px-2 py-0.5 rounded-full font-bold">Engine Tuning</span></td>
                                <td class="p-4 text-xs text-zinc-600">June 18, 2026 @ 09:00 AM</td>
                                <td class="p-4 text-right space-x-1">
                                    <button onclick="alert('Booking approved.')" class="text-xs bg-red-600 text-white px-3 py-1.5 rounded font-bold hover:bg-red-700 transition shadow-sm">Authorize</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="tab-employees" class="hidden space-y-6">
                <div class="flex justify-between items-center">
                    <h2 class="text-lg font-bold text-zinc-900">Ecosystem Workshop Staff Registry</h2>
                    <button onclick="alert('Add staff profile')" class="bg-black text-white text-xs font-bold px-4 py-2 rounded-lg hover:bg-zinc-800 transition shadow-sm"><i class="fa-solid fa-user-plus mr-1"></i> Register Mechanic</button>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="p-5 bg-white border border-zinc-200 rounded-xl shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-between px-3 text-red-600 text-lg font-bold mb-3"><i class="fa-solid fa-wrench"></i></div>
                            <h4 class="font-bold text-zinc-900">Dave Almeda</h4>
                            <p class="text-xs text-zinc-500 font-mono">Master Powertrain Specialist</p>
                        </div>
                        <span class="mt-4 text-[11px] font-bold text-center bg-emerald-50 text-emerald-800 border border-emerald-200 py-1 rounded-full">● Active on Bay 1</span>
                    </div>
                    <div class="p-5 bg-white border border-zinc-200 rounded-xl shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-between px-3 text-red-600 text-lg font-bold mb-3"><i class="fa-solid fa-car-battery"></i></div>
                            <h4 class="font-bold text-zinc-900">Chris Pantoja</h4>
                            <p class="text-xs text-zinc-500 font-mono">Auto-Electrical Technician</p>
                        </div>
                        <span class="mt-4 text-[11px] font-bold text-center bg-zinc-100 text-zinc-600 border border-zinc-200 py-1 rounded-full">○ Standby / Available</span>
                    </div>
                </div>
            </div>

            <div id="tab-inventory" class="hidden space-y-6">
                <div class="bg-white p-5 border border-zinc-200 rounded-xl shadow-sm flex items-center justify-between">
                    <div>
                        <h4 class="text-zinc-500 text-xs uppercase font-bold tracking-wide">Fully Synthetic Lubricant Units (4L)</h4>
                        <p class="text-2xl font-black text-zinc-900 mt-1">32 Units Available</p>
                    </div>
                    <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2.5 py-1 rounded-full">Adequate Stock</span>
                </div>
            </div>

            <div id="tab-records" class="hidden space-y-6">
                <div class="bg-white border border-zinc-200 rounded-xl shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-zinc-200">
                        <h3 class="font-bold text-zinc-900">Ecosystem Account Indices / Customer Log</h3>
                    </div>
                    <div class="divide-y divide-zinc-200">
                        <div class="p-4 flex justify-between items-center bg-zinc-50/30 hover:bg-slate-50 transition">
                            <div>
                                <p class="font-bold text-zinc-900">Juan Dela Cruz</p>
                                <p class="text-xs text-zinc-500">juan@outlook.com • Last Contact: June 14, 2026</p>
                            </div>
                            <button onclick="alert('Retrieving comprehensive historical repair matrix...')" class="text-xs border border-zinc-300 text-zinc-700 font-bold px-3 py-1.5 bg-white rounded-lg hover:bg-zinc-50 transition">View Logs</button>
                        </div>
                    </div>
                </div>
            </div>

            <div id="tab-reviews" class="hidden space-y-6">
                <div class="bg-white border border-zinc-200 rounded-xl shadow-sm p-6 space-y-4">
                    <h3 class="font-bold text-zinc-900 border-b border-zinc-200 pb-2">Verified Marketplace Customer Reviews</h3>
                    <div class="p-4 border border-zinc-100 rounded-xl bg-slate-50/50 space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-sm text-zinc-900">Maria Santos</span>
                            <span class="text-amber-500 font-mono font-bold text-xs">★★★★★ 5.0</span>
                        </div>
                        <p class="text-xs text-zinc-600 italic">"The automated electrical system analysis module saved me hours of downtime. Highly analytical and efficient mechanic pool!"</p>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <script>
        function switchTab(targetTab) {
            const tabs = ['overview', 'profile', 'bookings', 'employees', 'inventory', 'records', 'reviews'];
            
            // Mask all interface views
            tabs.forEach(tab => {
                document.getElementById(`tab-${tab}`).classList.add('hidden');
                document.getElementById(`nav-${tab}`).className = "w-full text-left py-2 px-4 rounded-lg text-zinc-600 hover:text-red-600 hover:bg-red-50 transition flex items-center gap-3 font-medium text-sm";
            });

            // Reveal targeted tab view
            document.getElementById(`tab-${targetTab}`).classList.remove('hidden');
            document.getElementById(`nav-${targetTab}`).className = "w-full text-left py-2 px-4 rounded-lg bg-red-600 text-white font-bold transition flex items-center gap-3 shadow-md shadow-red-600/10 text-sm";

            // Update application header system text mappings
            const headerTitle = document.getElementById('view-title');
            const titleMap = {
                'overview': 'WORKSHOP MATRIX: <span class="text-white bg-red-700/50 px-2.5 py-1 rounded border border-red-500/30"><?php echo $availability_status; ?></span>',
                'profile': 'SERVICE REGISTRY & PRICING CONTROLS',
                'bookings': 'APPOINTMENTS & BOOKINGS SCHEDULE ENGINE',
                'employees': 'EMPLOYEE REGISTRY & MECHANIC ASSETS',
                'inventory': 'STOCK LOGS & INVENTORY MANIFEST',
                'records': 'CUSTOMER ARCHIVE & HISTORICAL PROFILE LOGS',
                'reviews': 'MARKETPLACE FEEDBACK & RATINGS MONITOR'
            };
            headerTitle.innerHTML = titleMap[targetTab] || 'VESESC COMMAND UNIT';
        }
    </script>
</body>
</html>