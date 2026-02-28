<?php 
// Fetch RDCs for the dropdown
$rdc_res = $conn->query("SELECT * FROM rdcs");
$db_rdcs = [];
while($r = $rdc_res->fetch_assoc()) $db_rdcs[] = $r;

// Prepare Stock Query
$selected_rdc = isset($_GET['rdc_filter']) ? $_GET['rdc_filter'] : 'All';
$stock_query = "
    SELECT p.product_id as sku, p.name, c.name as category, i.stock_on_hand as stock, i.stock_allocated as alloc, r.name as rdc_name
    FROM inventory i
    JOIN products p ON i.product_id = p.product_id
    JOIN categories c ON p.category_id = c.category_id
    JOIN rdcs r ON i.rdc_id = r.rdc_id
";

if ($selected_rdc !== 'All') {
    $stock_query .= " WHERE r.rdc_id = '" . $conn->real_escape_string($selected_rdc) . "'";
}

$stock_res = $conn->query($stock_query);
$db_inventory = [];
while($row = $stock_res->fetch_assoc()) $db_inventory[] = $row;
?>

<div class="space-y-6">
    <!-- Tab Switcher -->
    <div class="flex p-1 bg-slate-100 dark:bg-hunter-green-900/50 rounded-2xl w-fit">
        <button onclick="window.location.href='?page=inventory&tab=stock'" class="px-6 py-2.5 rounded-xl text-sm font-bold transition-all <?php echo (!isset($_GET['tab']) || $_GET['tab'] === 'stock') ? 'bg-white dark:bg-hunter-green-800 text-celadon-600 shadow-sm' : 'text-slate-500 dark:text-celadon-400 hover:text-celadon-600'; ?>">
            Stock Inventory
        </button>
        <button onclick="window.location.href='?page=inventory&tab=transfers'" class="px-6 py-2.5 rounded-xl text-sm font-bold transition-all <?php echo (isset($_GET['tab']) && $_GET['tab'] === 'transfers') ? 'bg-white dark:bg-hunter-green-800 text-celadon-600 shadow-sm' : 'text-slate-500 dark:text-celadon-400 hover:text-celadon-600'; ?>">
            Inter-branch Transfers
        </button>
    </div>

    <?php if (!isset($_GET['tab']) || $_GET['tab'] === 'stock'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <div class="lg:col-span-3 space-y-6">
                <div class="flex items-center gap-4 bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
                    <div class="relative flex-1">
                        <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 w-4.5 h-4.5"></i>
                        <input 
                            type="text" 
                            id="inventorySearchInput"
                            onkeyup="filterList('inventorySearchInput', 'inventoryRow')"
                            placeholder="Search SKU, name or category..." 
                            class="w-full pl-10 pr-4 py-3 bg-slate-50 dark:bg-hunter-green-900/50 rounded-2xl outline-none border-none dark:text-white"
                        >
                    </div>
                    <select 
                        onchange="window.location.href='?page=inventory&rdc_filter=' + this.value"
                        class="bg-slate-50 dark:bg-hunter-green-900/50 px-4 py-3 rounded-2xl outline-none border-none text-sm font-bold dark:text-white">
                        <option value="All">All RDCs</option>
                        <?php foreach($db_rdcs as $rdc): ?>
                            <option value="<?php echo $rdc['rdc_id']; ?>" <?php echo $selected_rdc == $rdc['rdc_id'] ? 'selected' : ''; ?>>
                                <?php echo $rdc['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="bg-white dark:bg-hunter-green-950 rounded-3xl border border-slate-200 dark:border-hunter-green-800 overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-slate-50 dark:bg-hunter-green-900/30 text-slate-500 text-[10px] font-black uppercase tracking-widest">
                                <tr>
                                    <th class="px-8 py-5 text-left">SKU Item</th>
                                    <th class="px-8 py-5 text-left">Category</th>
                                    <th class="px-8 py-5 text-right">On Hand</th>
                                    <th class="px-8 py-5 text-right">Allocated</th>
                                    <th class="px-8 py-5 text-left">RDC Status</th>
                                    <th class="px-8 py-5 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-hunter-green-900">
                                <?php foreach ($db_inventory as $item): ?>
                                    <tr class="hover:bg-slate-50 dark:hover:bg-hunter-green-900/10 transition-colors group/row inventoryRow" 
                                        data-search="<?php echo strtolower($item['sku'] . ' ' . $item['name'] . ' ' . $item['category']); ?>">
                                        <td class="px-8 py-5">
                                            <p class="font-bold dark:text-white"><?php echo $item['name']; ?></p>
                                            <p class="text-[10px] font-black text-slate-400"><?php echo $item['sku']; ?></p>
                                        </td>
                                        <td class="px-8 py-5">
                                            <span class="text-xs font-bold text-slate-500 dark:text-celadon-500"><?php echo $item['category']; ?></span>
                                        </td>
                                        <td class="px-8 py-5 text-right font-black dark:text-white"><?php echo $item['stock']; ?></td>
                                        <td class="px-8 py-5 text-right text-slate-400 font-medium"><?php echo $item['alloc']; ?></td>
                                        <td class="px-8 py-5">
                                            <div class="flex items-center gap-2">
                                                 <div class="w-2 h-2 rounded-full <?php echo $item['stock'] >= 100 ? 'bg-celadon-500' : 'bg-amber-500 animate-pulse'; ?>"></div>
                                                 <span class="text-xs font-bold dark:text-celadon-200">
                                                    <?php echo $item['rdc_name']; ?>
                                                    <?php if($item['stock'] < 100): ?>
                                                        <span class="ml-1 text-[10px] text-amber-500 uppercase tracking-tighter">(Low Stock)</span>
                                                    <?php endif; ?>
                                                 </span>
                                            </div>
                                        </td>
                                        <td class="px-8 py-5 text-center">
                                            <button class="text-celadon-600 hover:text-celadon-800 transition-all duration-300 hover:scale-110 active:scale-90 hover:rotate-180 p-2 rounded-xl bg-celadon-50 dark:bg-celadon-900/20">
                                                <i data-lucide="refresh-cw" class="w-4.5 h-4.5"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="space-y-6">
                <div class="bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800">
                    <h4 class="font-bold dark:text-white mb-4">Stock Highlights</h4>
                    <p class="text-sm text-slate-500 dark:text-celadon-400">Total Valuation: LKR 45,200,000 across 5 RDCs.</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="space-y-6">
            <div class="bg-white dark:bg-hunter-green-950 p-8 rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-sm">
                 <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold dark:text-white">Active Transfers</h3>
                    <button onclick="document.getElementById('transferModal').classList.remove('hidden')" class="bg-celadon-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-lg shadow-celadon-900/20 active:scale-95 transition-all">Initiate Transfer</button>
                 </div>
                 <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php
                    $trf_res = $conn->query("
                        SELECT t.*, f.name as from_name, to_rdc.name as to_name, p.name as prod_name 
                        FROM stock_transfers t
                        JOIN rdcs f ON t.from_rdc_id = f.rdc_id
                        JOIN rdcs to_rdc ON t.to_rdc_id = to_rdc.rdc_id
                        JOIN products p ON t.product_id = p.product_id
                        ORDER BY t.created_at DESC
                    ");
                    if ($trf_res->num_rows === 0): ?>
                        <div class="col-span-2 py-12 text-center text-slate-400 font-bold">No active transfers.</div>
                    <?php else: ?>
                        <?php while ($trf = $trf_res->fetch_assoc()): ?>
                            <div class="p-5 border border-slate-100 dark:border-hunter-green-900 rounded-2xl bg-slate-50 dark:bg-white/5 group/card hover:border-celadon-500 transition-all">
                                <div class="flex justify-between mb-3">
                                    <span class="text-xs font-black text-slate-400 uppercase">TRF-<?php echo $trf['transfer_id']; ?></span>
                                    <span class="text-[10px] font-black px-2 py-0.5 rounded-full <?php 
                                        echo $trf['status'] === 'Requested' ? 'bg-amber-100 text-amber-700' : 
                                            ($trf['status'] === 'Completed' ? 'bg-celadon-100 text-celadon-700' : 'bg-blue-100 text-blue-700'); 
                                    ?>"><?php echo $trf['status']; ?></span>
                                </div>
                                <div class="flex items-center gap-4 mb-4">
                                    <div class="flex-1 text-center bg-white dark:bg-hunter-green-800 p-2 rounded-lg border border-slate-100 dark:border-hunter-green-700">
                                        <p class="text-[10px] text-slate-400 font-bold uppercase">From</p>
                                        <p class="font-bold dark:text-white text-sm"><?php echo $trf['from_name']; ?></p>
                                    </div>
                                    <i data-lucide="arrow-right" class="text-slate-300 w-5 h-5"></i>
                                    <div class="flex-1 text-center bg-white dark:bg-hunter-green-800 p-2 rounded-lg border border-slate-100 dark:border-hunter-green-700">
                                        <p class="text-[10px] text-slate-400 font-bold uppercase">To</p>
                                        <p class="font-bold dark:text-white text-sm"><?php echo $trf['to_name']; ?></p>
                                    </div>
                                </div>
                                <p class="text-sm dark:text-white font-medium mb-4"><?php echo $trf['quantity']; ?> units of <span class="font-bold"><?php echo $trf['prod_name']; ?></span></p>
                                
                                <?php if ($user['role'] === 'HEAD_OFFICE' || $user['role'] === 'RDC_STAFF'): ?>
                                    <div class="flex gap-2">
                                        <?php if ($trf['status'] === 'Requested'): ?>
                                            <button onclick="updateTransfer(<?php echo $trf['transfer_id']; ?>, 'Approved')" class="flex-1 py-2 bg-celadon-100 text-celadon-700 rounded-lg text-xs font-bold hover:bg-celadon-600 hover:text-white transition-all">Approve</button>
                                        <?php elseif ($trf['status'] === 'Approved'): ?>
                                            <button onclick="updateTransfer(<?php echo $trf['transfer_id']; ?>, 'In Transit')" class="flex-1 py-2 bg-blue-100 text-blue-700 rounded-lg text-xs font-bold hover:bg-blue-600 hover:text-white transition-all">Ship</button>
                                        <?php elseif ($trf['status'] === 'In Transit'): ?>
                                            <button onclick="updateTransfer(<?php echo $trf['transfer_id']; ?>, 'Completed')" class="flex-1 py-2 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700 transition-all">Complete</button>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                 </div>
            </div>
        </div>

        <!-- Transfer Modal -->
        <div id="transferModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-hunter-green-950 w-full max-w-md rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-2xl overflow-hidden p-8 animate-in zoom-in duration-300">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold dark:text-white">New Stock Transfer</h3>
                    <button onclick="document.getElementById('transferModal').classList.add('hidden')" class="text-slate-400 hover:text-rose-500 transition-all"><i data-lucide="x" class="w-6 h-6"></i></button>
                </div>
                <div class="space-y-4">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1 block">From RDC</label>
                        <select id="trf_from" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white">
                            <?php foreach($db_rdcs as $rdc): ?>
                                <option value="<?php echo $rdc['rdc_id']; ?>"><?php echo $rdc['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1 block">To RDC</label>
                        <select id="trf_to" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white">
                            <?php foreach($db_rdcs as $rdc): ?>
                                <option value="<?php echo $rdc['rdc_id']; ?>"><?php echo $rdc['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1 block">Product</label>
                        <select id="trf_product" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white">
                            <?php 
                            $prod_res = $conn->query("SELECT product_id, name FROM products");
                            while($p = $prod_res->fetch_assoc()): ?>
                                <option value="<?php echo $p['product_id']; ?>"><?php echo $p['name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1 block">Quantity</label>
                        <input type="number" id="trf_qty" placeholder="Units to move..." class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white">
                    </div>
                    <button onclick="submitTransfer()" class="w-full py-4 bg-celadon-600 text-white rounded-2xl font-bold shadow-lg shadow-celadon-900/20 active:scale-95 transition-all mt-4">Initiate Transfer Request</button>
                </div>
            </div>
        </div>

        <script>
        async function submitTransfer() {
            const data = {
                from_rdc: document.getElementById('trf_from').value,
                to_rdc: document.getElementById('trf_to').value,
                product_id: document.getElementById('trf_product').value,
                quantity: document.getElementById('trf_qty').value
            };

            const response = await fetch('api/create_transfer.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const res = await response.json();
            if (res.success) {
                window.location.reload();
            } else {
                alert(res.message);
            }
        }

        async function updateTransfer(id, status) {
            const response = await fetch('api/update_transfer.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ transfer_id: id, status: status })
            });
            const res = await response.json();
            if (res.success) {
                window.location.reload();
            } else {
                alert(res.message);
            }
        }
        </script>
    <?php endif; ?>
</div>
