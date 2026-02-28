<?php
// Your existing PHP fetching logic
$del_res = $conn->query("
    SELECT d.*, r.name as rdc_name, u.name as customer_name
    FROM deliveries d
    JOIN orders o ON d.order_id = o.order_id
    JOIN rdcs r ON o.rdc_id = r.rdc_id
    JOIN users u ON o.customer_id = u.user_id
    WHERE d.status != 'Delivered'
");
$db_deliveries = [];
while($row = $del_res->fetch_assoc()) $db_deliveries[] = $row;

// Fetch Available Drivers
$drivers_res = $conn->query("SELECT * FROM drivers WHERE status = 'Available'");
$available_drivers = [];
while($row = $drivers_res->fetch_assoc()) $available_drivers[] = $row;
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="h-[calc(100vh-140px)] flex flex-col md:flex-row gap-6">
    <div class="w-full md:w-80 space-y-4 overflow-y-auto pr-2">
        <h2 class="text-xl font-black dark:text-white">Active Deliveries</h2>
        <?php foreach ($db_deliveries as $item): ?>
            <div class="p-5 bg-white dark:bg-hunter-green-950 border border-slate-200 dark:border-hunter-green-800 rounded-3xl hover:border-celadon-500 transition-all cursor-pointer group shadow-sm" onclick="zoomToOrder('<?php echo $item['order_id']; ?>')">
                <div class="flex justify-between items-start mb-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-hunter-green-50 dark:bg-hunter-green-900 rounded-xl">
                            <i data-lucide="truck" class="text-hunter-green-600 dark:text-celadon-400 w-4.5 h-4.5"></i>
                        </div>
                        <div>
                            <p class="font-black dark:text-white">#ISDN-<?php echo $item['order_id']; ?></p>
                            <p class="text-xs text-slate-400 font-medium"><?php echo $item['driver_name'] ?: 'Unassigned'; ?></p>
                        </div>
                    </div>
                    <span class="text-[10px] font-black uppercase px-2 py-1 rounded-full <?php echo $item['status'] === 'Moving' ? 'bg-celadon-100 text-celadon-700' : 'bg-rose-100 text-rose-700'; ?>"><?php echo $item['status']; ?></span>
                </div>
                
                <div class="flex items-center justify-between mb-4">
                    <p class="text-sm text-slate-500 dark:text-celadon-300 flex items-center gap-1">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> <?php echo $item['rdc_name']; ?> Node
                    </p>
                    <div class="flex items-center gap-2">
                         <span class="text-[10px] font-black uppercase text-slate-400">Driver:</span>
                         <p class="text-[10px] font-bold dark:text-celadon-400"><?php echo $item['driver_name'] ?: 'Unassigned'; ?></p>
                    </div>
                </div>

                <?php if (!$item['driver_id']): ?>
                <div class="mb-4">
                    <select onchange="assignDriver(this.value, <?php echo $item['order_id']; ?>)" onclick="event.stopPropagation()" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-2 rounded-xl text-[10px] font-bold dark:border-hunter-green-800 outline-none dark:text-white">
                        <option value="">Assign Available Driver...</option>
                        <?php foreach($available_drivers as $d): ?>
                            <option value="<?php echo $d['driver_id']; ?>"><?php echo $d['name']; ?> (<?php echo $d['vehicle_no']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="space-y-1">
                    <div class="flex justify-between text-[10px] font-black uppercase text-slate-400">
                        <span>Progress</span>
                        <span><?php echo $item['progress_pct']; ?>%</span>
                    </div>
                    <div class="h-1.5 bg-slate-100 dark:bg-hunter-green-900 rounded-full overflow-hidden">
                        <div class="h-full bg-celadon-500 transition-all duration-1000" style="width: <?php echo $item['progress_pct']; ?>%;"></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="flex-1 rounded-3xl relative overflow-hidden border border-slate-300 dark:border-hunter-green-800">
        
        <div id="isdn-map" class="absolute inset-0 z-0"></div>

        <div class="absolute bottom-6 left-6 p-6 bg-white/90 dark:bg-hunter-green-950/90 rounded-2xl border border-slate-200 dark:border-hunter-green-800 shadow-2xl max-w-xs md:max-w-md backdrop-blur-md z-10">
            <div class="flex items-center gap-2 mb-2">
                <span class="p-1.5 bg-celadon-100 dark:bg-celadon-900/30 text-celadon-600 rounded-lg">
                    <i data-lucide="zap" class="w-4 h-4"></i>
                </span>
                <h4 class="font-black dark:text-white">Route Optimized</h4>
            </div>
            <p class="text-xs text-slate-500 dark:text-celadon-400 mb-4">AI-driven scheduling has reduced travel time by 15% across all 5 RDCs. 42 delivery routes active.</p>
            
            <div class="space-y-3 mb-4">
                <div class="flex justify-between items-center text-[10px] font-black uppercase text-slate-400">
                    <span>Active GPS Nodes</span>
                    <span class="text-celadon-500">32 Online</span>
                </div>
                <div class="h-1 bg-slate-100 dark:bg-hunter-green-900 rounded-full overflow-hidden">
                    <div class="h-full bg-celadon-500" style="width: 71%;"></div>
                </div>
            </div>

            <div class="flex gap-4">
                 <div class="flex items-center gap-1.5 text-[10px] font-bold dark:text-celadon-200">
                    <div class="w-2.5 h-2.5 rounded-full bg-celadon-500 animate-pulse"></div>
                    Moving
                 </div>
                 <div class="flex items-center gap-1.5 text-[10px] font-bold dark:text-celadon-200">
                    <div class="w-2.5 h-2.5 rounded-full bg-amber-500"></div>
                    Stalled
                 </div>
                 <div class="flex items-center gap-1.5 text-[10px] font-bold dark:text-celadon-200">
                    <div class="w-2.5 h-2.5 rounded-full bg-rose-500"></div>
                    Maintenance
                 </div>
            </div>
        </div>

        <div class="absolute top-6 right-6 z-10">
            <button class="bg-white/90 dark:bg-hunter-green-950/90 backdrop-blur-md px-4 py-3 rounded-2xl border border-slate-200 dark:border-hunter-green-800 shadow-xl flex items-center gap-3 hover:bg-slate-50 transition-all group">
                <div class="w-8 h-4 bg-celadon-500 rounded-full relative transition-all">
                    <div class="absolute right-1 top-1 w-2 h-2 bg-white rounded-full"></div>
                </div>
                <span class="text-xs font-bold dark:text-white group-hover:text-celadon-600">Auto-Notifications</span>
            </button>
        </div>

        <div class="absolute top-6 left-6 right-6 flex items-center justify-center z-10">
            <div class="w-full max-w-md bg-white/90 dark:bg-hunter-green-950/90 backdrop-blur-md rounded-2xl p-2 flex gap-2 shadow-2xl border border-slate-200 dark:border-hunter-green-800">
                <input type="text" id="track-input" placeholder="Enter Order # (e.g. 1001)" class="flex-1 bg-transparent px-4 py-2 outline-none dark:text-white font-medium">
                <button onclick="trackOrder()" class="bg-celadon-600 text-white px-6 py-2 rounded-xl font-bold active:scale-95 transition-all">Track</button>
            </div>
        </div>
    </div>
</div>

<script>
// 1. Pass PHP Data to JavaScript
const deliveriesData = <?php echo json_encode($db_deliveries); ?>;
const mapMarkers = {}; // Object to store markers by order_id for easy searching

// 2. Initialize Leaflet Map (Centered roughly on Sri Lanka)
const map = L.map('isdn-map', { zoomControl: false }).setView([7.8731, 80.7718], 8);

// Add OpenStreetMap tiles
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '© OpenStreetMap'
}).addTo(map);

// Optional: Add zoom controls to the bottom right so they don't clash with your search bar
L.control.zoom({ position: 'bottomright' }).addTo(map);

// 3. Loop through data and place custom HTML markers
deliveriesData.forEach(item => {
    // Only place marker if coordinates exist
    if (item.current_lat && item.current_lng) {
        
        // Setup styling based on status
        const isMoving = item.status === 'Moving';
        const bgColor = isMoving ? 'bg-celadon-600 shadow-celadon-900/40' : 'bg-amber-500 shadow-amber-900/40';
        const driverName = item.driver_name ? item.driver_name.split(' ')[0] : 'Unassigned';

        // We use an inline SVG here for the truck icon so it renders immediately inside Leaflet
        const truckIconSvg = `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17h4V5H2v12h3"/><path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5"/><path d="M14 17h1"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>`;

        // Create Custom DivIcon retaining your original Tailwind design
        const customIcon = L.divIcon({
            className: 'bg-transparent border-none',
            html: `
                <div class="relative group" style="width: 40px; height: 40px;">
                    <div class="w-10 h-10 ${bgColor} rounded-full flex items-center justify-center text-white shadow-xl border-2 border-white transition-transform hover:scale-125 cursor-pointer">
                        ${truckIconSvg}
                    </div>
                    <div class="absolute -bottom-10 left-1/2 -translate-x-1/2 whitespace-nowrap bg-white dark:bg-hunter-green-950 px-3 py-1 rounded-lg border border-slate-200 dark:border-hunter-green-800 text-xs font-bold dark:text-white shadow-lg opacity-0 group-hover:opacity-100 transition-opacity z-[500] pointer-events-none">
                        INV-${item.order_id} (${driverName})
                    </div>
                </div>
            `,
            iconSize: [40, 40],
            iconAnchor: [20, 20], // Center the icon precisely over the coordinate
            popupAnchor: [0, -20]
        });

        // Add Marker to Map
        const marker = L.marker([item.current_lat, item.current_lng], { icon: customIcon }).addTo(map);
        
        // Add click popup
        marker.bindPopup(`
            <div class="font-sans">
                <b>Order: #ISDN-${item.order_id}</b><br>
                <span class="text-xs text-gray-500">Driver: ${item.driver_name || 'Unassigned'}</span><br>
                <span class="text-xs font-bold ${isMoving ? 'text-green-600' : 'text-orange-500'}">${item.status}</span>
            </div>
        `);

        // Save marker reference for the search functionality
        mapMarkers[item.order_id] = marker;
    }
});

// 4. Update the Search Function to use Leaflet's 'flyTo'
function trackOrder() {
    const input = document.getElementById('track-input').value.trim();
    // Clean input to just get the numbers
    const cleanId = input.replace('#ISDN-', '').replace('INV-', '').trim();
    
    zoomToOrder(cleanId);
}

// Reusable function to zoom to a specific order
function zoomToOrder(orderId) {
    if (mapMarkers[orderId]) {
        const marker = mapMarkers[orderId];
        // Smoothly fly to the coordinates and zoom in (Zoom level 14)
        map.flyTo(marker.getLatLng(), 14, {
            duration: 1.5 // Animation duration in seconds
        });
        
        // Wait a moment for the animation, then open the popup
        setTimeout(() => {
            marker.openPopup();
        }, 1500);
    } else {
        alert("No active GPS data found for order ID: " + orderId);
    }
}

// Allow pressing 'Enter' inside the search input to trigger search
document.getElementById('track-input').addEventListener('keypress', function (e) {
    if (e.key === 'Enter') {
        trackOrder();
    }
});

async function assignDriver(driverId, orderId) {
    if (!driverId) return;
    
    try {
        const response = await fetch('api/manage_drivers.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'assign', driver_id: driverId, order_id: orderId })
        });
        const result = await response.json();
        if (result.success) {
            window.location.reload();
        } else {
            alert(result.message);
        }
    } catch (err) {
        alert("Assignment failed.");
    }
}
</script>

<style>
/* Small fix to remove the default Leaflet icon background shadow if our custom divicon styling isn't enough */
.leaflet-div-icon {
    background: transparent !important;
    border: none !important;
}
</style>