<?php
// pages/drivers.php
if ($user['role'] !== 'LOGISTICS' && $user['role'] !== 'HEAD_OFFICE') {
    echo "<div class='p-8 text-center'><h2 class='text-2xl font-bold text-rose-500'>Unauthorized Access</h2></div>";
    return;
}

$drivers_res = $conn->query("
    SELECT d.*, u.name as manager_name,
    (SELECT COUNT(*) FROM deliveries WHERE driver_id = d.driver_id AND status != 'Delivered') as active_tasks
    FROM drivers d
    LEFT JOIN users u ON d.logistics_manager_id = u.user_id
    ORDER BY d.created_at DESC
");

// Fetch Unassigned Deliveries
$unassigned_res = $conn->query("
    SELECT d.order_id, u.name as customer_name
    FROM deliveries d
    JOIN orders o ON d.order_id = o.order_id
    JOIN users u ON o.customer_id = u.user_id
    WHERE d.driver_id IS NULL 
    AND d.status = 'Pending Assignment'
");
$unassigned_deliveries = [];
while($row = $unassigned_res->fetch_assoc()) $unassigned_deliveries[] = $row;
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-black dark:text-white">Fleet & Driver Management</h2>
            <p class="text-slate-500 dark:text-celadon-500">Manage your delivery personnel and vehicle assignments.</p>
        </div>
        <?php if ($user['role'] === 'LOGISTICS' || $user['role'] === 'HEAD_OFFICE'): ?>
        <button onclick="document.getElementById('driverModal').classList.remove('hidden')" class="bg-celadon-600 text-white px-6 py-3 rounded-2xl font-black flex items-center gap-2 shadow-lg shadow-celadon-900/20 active:scale-95 transition-all">
            <i data-lucide="plus" class="w-5 h-5"></i> Add New Driver
        </button>
        <?php endif; ?>
    </div>

    <div class="bg-white dark:bg-hunter-green-950 rounded-3xl border border-slate-200 dark:border-hunter-green-800 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50 dark:bg-hunter-green-900/30 text-slate-500 text-[10px] font-black uppercase tracking-widest">
                    <tr>
                        <th class="px-8 py-5 text-left">Driver Name</th>
                        <th class="px-8 py-5 text-left">Contact Info</th>
                        <th class="px-8 py-5 text-left">Vehicle No</th>
                        <th class="px-8 py-5 text-left">Active Tasks</th>
                        <th class="px-8 py-5 text-left">Status</th>
                        <th class="px-8 py-5 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-hunter-green-900">
                    <?php if ($drivers_res->num_rows === 0): ?>
                        <tr><td colspan="6" class="px-8 py-12 text-center text-slate-400 font-bold">No drivers registered yet.</td></tr>
                    <?php else: ?>
                        <?php while ($d = $drivers_res->fetch_assoc()): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-hunter-green-900/10 transition-colors group/row">
                                <td class="px-8 py-6">
                                    <p class="font-bold dark:text-white"><?php echo htmlspecialchars($d['name']); ?></p>
                                    <p class="text-[10px] text-slate-400 font-medium">Mgmt by: <?php echo htmlspecialchars($d['manager_name'] ?? 'System'); ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <p class="text-sm dark:text-celadon-400 font-medium"><?php echo htmlspecialchars($d['contact']); ?></p>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="px-3 py-1 bg-slate-100 dark:bg-hunter-green-900 text-slate-600 dark:text-celadon-300 rounded-lg font-black text-xs uppercase"><?php echo htmlspecialchars($d['vehicle_no']); ?></span>
                                </td>
                                <td class="px-8 py-6">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-black <?php echo $d['active_tasks'] > 0 ? 'text-amber-500' : 'text-slate-400'; ?>"><?php echo $d['active_tasks']; ?></span>
                                        <p class="text-[10px] text-slate-400 uppercase font-black tracking-tighter">Deliveries</p>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <?php 
                                    $status_classes = [
                                        'Available' => 'bg-celadon-100 text-celadon-700',
                                        'On Duty' => 'bg-amber-100 text-amber-700',
                                        'Offline' => 'bg-slate-100 text-slate-700'
                                    ];
                                    ?>
                                    <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full <?php echo $status_classes[$d['status']] ?? 'bg-slate-100 text-slate-600'; ?>">
                                        <?php echo $d['status']; ?>
                                    </span>
                                </td>
                                <td class="px-8 py-6 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <?php if ($d['status'] === 'Available' && !empty($unassigned_deliveries)): ?>
                                            <select onchange="assignFromFleet(<?php echo $d['driver_id']; ?>, this.value)" class="bg-slate-50 dark:bg-hunter-green-900 border-none rounded-lg text-[10px] font-bold px-3 py-1.5 outline-none dark:text-celadon-400">
                                                <option value="">Assign to...</option>
                                                <?php foreach($unassigned_deliveries as $del): ?>
                                                    <option value="<?php echo $del['order_id']; ?>">#ISDN-<?php echo $del['order_id']; ?> (<?php echo htmlspecialchars($del['customer_name']); ?>)</option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                        <button onclick="deleteDriver(<?php echo $d['driver_id']; ?>)" class="text-slate-400 hover:text-rose-500 p-2 transition-all" title="Delete Driver">
                                            <i data-lucide="trash-2" class="w-4.5 h-4.5"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Driver Modal -->
<div id="driverModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-hunter-green-950 w-full max-w-md rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-2xl overflow-hidden p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold dark:text-white">Register New Driver</h3>
            <button onclick="document.getElementById('driverModal').classList.add('hidden')" class="text-slate-400 hover:text-rose-500 transition-colors"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>
        <form id="addDriverForm" class="space-y-4">
            <input type="hidden" name="action" value="add">
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Full Name</label>
                <input type="text" name="name" required placeholder="e.g. John Doe" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Contact Number</label>
                <input type="text" name="contact" required placeholder="e.g. 077 123 4567" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block">Vehicle Number</label>
                <input type="text" name="vehicle_no" required placeholder="e.g. WP BC-9999" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
            </div>
            <button type="submit" class="w-full py-4 bg-celadon-600 text-white rounded-2xl font-bold active:scale-95 transition-all mt-4">Register Driver</button>
        </form>
    </div>
</div>

<script>
document.getElementById('addDriverForm').onsubmit = async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());

    try {
        const response = await fetch('api/manage_drivers.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.success) {
            window.location.reload();
        } else {
            alert(result.message);
        }
    } catch (err) {
        alert("Failed to communicate with server.");
    }
};

async function deleteDriver(id) {
    if (!confirm("Are you sure you want to remove this driver? This may affect active assignments.")) return;
    
    try {
        const response = await fetch('api/manage_drivers.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', driver_id: id })
        });
        const result = await response.json();
        if (result.success) {
            window.location.reload();
        } else {
            alert(result.message);
        }
    } catch (err) {
        alert("Deletion failed.");
    }
}

async function assignFromFleet(driverId, orderId) {
    if (!orderId) return;
    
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
