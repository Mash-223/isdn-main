<?php
require_once __DIR__ . '/../db_config.php';
$conn = get_db_connection();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($order_id <= 0) die("Invalid Order ID");

// Fetch Order & Invoice
$res = $conn->query("
    SELECT o.*, u.name as customer_name, u.email as customer_email, r.name as rdc_name, i.invoice_id, i.due_date, i.status as payment_status
    FROM orders o
    JOIN users u ON o.customer_id = u.user_id
    JOIN rdcs r ON o.rdc_id = r.rdc_id
    LEFT JOIN invoices i ON o.order_id = i.order_id
    WHERE o.order_id = $order_id
");
$order = $res->fetch_assoc();
if (!$order) die("Order not found");

// Fetch Items
$items_res = $conn->query("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = $order_id");
$items = [];
while($row = $items_res->fetch_assoc()) $items[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #ISDN-<?php echo $order_id; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none; }
            body { background: white; padding: 0; }
            .shadow-xl { box-shadow: none; border: none; }
        }
    </style>
</head>
<body class="bg-slate-50 p-8">
    <div class="max-w-4xl mx-auto bg-white p-12 shadow-xl border border-slate-100 rounded-3xl" id="invoice">
        <div class="flex justify-between items-start mb-12">
            <div>
                <div class="w-16 h-16 bg-emerald-600 rounded-2xl flex items-center justify-center text-white text-3xl font-black mb-4 uppercase">IL</div>
                <h1 class="text-3xl font-black text-slate-800 tracking-tighter uppercase">IslandLink</h1>
                <p class="text-slate-400 font-bold text-xs tracking-widest uppercase">Sales Distribution Network</p>
            </div>
            <div class="text-right">
                <h2 class="text-5xl font-black text-slate-200 uppercase mb-2 leading-none">Invoice</h2>
                <p class="text-slate-400 font-bold text-sm">#INV-<?php echo $order['invoice_id'] ?? $order_id; ?></p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-12 mb-12">
            <div>
                <h3 class="text-[10px] font-black uppercase text-slate-400 tracking-[0.2em] mb-4">Billed To</h3>
                <p class="font-black text-lg text-slate-800"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                <p class="text-slate-500 font-medium"><?php echo htmlspecialchars($order['customer_email']); ?></p>
                <p class="text-slate-500 font-medium">Default Zone, ISDN Node</p>
            </div>
            <div class="text-right">
                <h3 class="text-[10px] font-black uppercase text-slate-400 tracking-[0.2em] mb-4">Fulfillment Origin</h3>
                <p class="font-black text-lg text-slate-800"><?php echo htmlspecialchars($order['rdc_name']); ?></p>
                <div class="mt-4 space-y-1">
                    <p class="text-sm font-bold text-slate-500"><span class="text-slate-300 mr-2 uppercase tracking-tighter">Date:</span> <?php echo date('d M Y', strtotime($order['order_date'])); ?></p>
                    <p class="text-sm font-bold text-slate-500"><span class="text-slate-300 mr-2 uppercase tracking-tighter">Due:</span> <?php echo $order['due_date'] ? date('d M Y', strtotime($order['due_date'])) : 'N/A'; ?></p>
                    <p class="text-sm font-bold <?php echo $order['payment_status'] === 'Paid' ? 'text-emerald-500' : 'text-rose-500'; ?>"><span class="text-slate-300 mr-2 uppercase tracking-tighter">Status:</span> <?php echo strtoupper($order['payment_status'] ?? 'UNPAID'); ?></p>
                </div>
            </div>
        </div>

        <table class="w-full mb-12">
            <thead>
                <tr class="border-b border-slate-100">
                    <th class="py-4 text-left text-[10px] uppercase font-black text-slate-400 tracking-widest">Description</th>
                    <th class="py-4 text-center text-[10px] uppercase font-black text-slate-400 tracking-widest">Qty</th>
                    <th class="py-4 text-right text-[10px] uppercase font-black text-slate-400 tracking-widest">Unit Price</th>
                    <th class="py-4 text-right text-[10px] uppercase font-black text-slate-400 tracking-widest">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                <?php foreach ($items as $item): ?>
                <tr>
                    <td class="py-6 font-bold text-slate-800"><?php echo htmlspecialchars($item['name']); ?></td>
                    <td class="py-6 text-center font-bold text-slate-500"><?php echo $item['quantity']; ?></td>
                    <td class="py-6 text-right font-medium text-slate-500">LKR <?php echo number_format($item['unit_price'], 2); ?></td>
                    <td class="py-6 text-right font-black text-slate-800">LKR <?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="flex justify-end pt-8 border-t border-slate-100">
            <div class="w-64 space-y-4">
                <div class="flex justify-between text-slate-400 font-bold text-sm">
                    <span>Subtotal</span>
                    <span>LKR <?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
                <div class="flex justify-between text-slate-400 font-bold text-sm">
                    <span>Tax (0%)</span>
                    <span>LKR 0.00</span>
                </div>
                <div class="flex justify-between items-center pt-4 border-t border-slate-100">
                    <span class="font-black uppercase tracking-widest text-xs text-slate-400">Total Due</span>
                    <span class="text-3xl font-black text-slate-900 leading-none">LKR <?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
            </div>
        </div>

        <div class="mt-20 text-center border-t border-slate-50 pt-8">
            <p class="text-xs text-slate-300 font-bold uppercase tracking-[0.5em]">This is a digitally generated document</p>
        </div>
    </div>

    <div class="max-w-4xl mx-auto mt-8 flex justify-center no-print">
        <button onclick="window.print()" class="px-8 py-4 bg-emerald-600 text-white font-black rounded-2xl shadow-xl hover:scale-105 active:scale-95 transition-all flex items-center gap-3">
             <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
             Print for Records
        </button>
    </div>
</body>
</html>
