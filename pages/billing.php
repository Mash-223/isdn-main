<?php
// Role-based invoice fetching
$query = "
    SELECT i.*, o.order_date
    FROM invoices i
    JOIN orders o ON i.order_id = o.order_id
";

if ($user['role'] === 'CUSTOMER') {
    $query .= " WHERE o.customer_id = " . (int)$user['id'];
} elseif ($user['role'] === 'RDC_STAFF') {
    $query .= " WHERE o.rdc_id = '" . $conn->real_escape_string($user['rdc']) . "'";
}

$query .= " ORDER BY i.created_at DESC";
$res = $conn->query($query);
$db_invoices = [];
$total_unpaid = 0;
while($row = $res->fetch_assoc()) {
    $db_invoices[] = $row;
    if ($row['status'] === 'Unpaid') {
        $total_unpaid += $row['amount'];
    }
}
?>

<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2 bg-white dark:bg-hunter-green-950 rounded-3xl border border-slate-200 dark:border-hunter-green-800 overflow-hidden shadow-sm">
            <div class="p-6 border-b border-slate-100 dark:border-hunter-green-900 flex justify-between items-center">
                <h3 class="text-xl font-bold dark:text-white">Invoices & Statements</h3>
                <div class="flex gap-2">
                    <button class="p-2.5 bg-slate-50 dark:bg-hunter-green-900 text-slate-500 rounded-xl active:scale-95 transition-all"><i data-lucide="search" class="w-4.5 h-4.5"></i></button>
                    <button class="p-2.5 bg-slate-50 dark:bg-hunter-green-900 text-slate-500 rounded-xl active:scale-95 transition-all"><i data-lucide="filter" class="w-4.5 h-4.5"></i></button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 dark:bg-hunter-green-900/30 text-slate-500 text-[10px] font-black uppercase tracking-widest">
                        <tr>
                            <th class="px-8 py-4 text-left">Invoice #</th>
                            <th class="px-8 py-4 text-left">Date</th>
                            <th class="px-8 py-4 text-left">Order</th>
                            <th class="px-8 py-4 text-left">Status</th>
                            <th class="px-8 py-4 text-right">Amount</th>
                            <th class="px-8 py-4 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-hunter-green-900">
                        <?php if (empty($db_invoices)): ?>
                            <tr>
                                <td colspan="6" class="px-8 py-12 text-center text-slate-400 font-bold">No invoices found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($db_invoices as $inv): ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-hunter-green-900/10 transition-colors group/row">
                                    <td class="px-8 py-5 font-bold dark:text-white">INV-<?php echo $inv['invoice_id']; ?></td>
                                    <td class="px-8 py-5 text-sm text-slate-500"><?php echo date('M d', strtotime($inv['created_at'])); ?></td>
                                    <td class="px-8 py-5 text-sm font-medium dark:text-celadon-400">#ISDN-<?php echo $inv['order_id']; ?></td>
                                    <td class="px-8 py-5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase <?php echo $inv['status'] === 'Paid' ? 'bg-celadon-100 text-celadon-700' : 'bg-rose-100 text-rose-700'; ?>"><?php echo $inv['status']; ?></span>
                                    </td>
                                    <td class="px-8 py-5 text-right font-black dark:text-white">LKR <?php echo number_format($inv['amount']); ?></td>
                                    <td class="px-8 py-5 text-center">
                                        <?php if ($inv['status'] === 'Unpaid' && $user['role'] === 'CUSTOMER'): ?>
                                            <button onclick="payInvoice(<?php echo $inv['invoice_id']; ?>)" class="bg-celadon-600 text-white px-4 py-1.5 rounded-lg text-xs font-bold hover:bg-celadon-700 active:scale-95 transition-all shadow-md">Pay Now</button>
                                        <?php else: ?>
                                            <button onclick="window.open('pages/invoice_print.php?id=<?php echo $inv['order_id']; ?>', '_blank')" class="text-slate-400 hover:text-celadon-600 transition-all duration-300 hover:scale-110 active:scale-90 hover:rotate-12 p-2 rounded-xl bg-slate-50 dark:bg-hunter-green-900" title="Print Invoice">
                                                <i data-lucide="printer" class="w-4.5 h-4.5"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-gradient-to-br from-celadon-600 to-celadon-800 p-8 rounded-3xl text-white shadow-xl">
                <p class="text-celadon-200 text-xs font-black uppercase mb-2">Account Balance</p>
                <h3 class="text-3xl font-black mb-6">LKR <?php echo number_format($total_unpaid); ?></h3>
                <div class="space-y-4">
                    <div class="flex justify-between text-sm">
                        <span class="text-celadon-200 font-medium">Pending Payments</span>
                        <span class="font-bold"><?php echo count(array_filter($db_invoices, function($i) { return $i['status'] === 'Unpaid'; })); ?></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-celadon-200 font-medium">Credit Limit</span>
                        <span class="font-bold">LKR 200,000</span>
                    </div>
                </div>
                <button onclick="settleAccount()" class="w-full mt-8 bg-white text-celadon-700 py-3 rounded-xl font-bold hover:bg-celadon-50 transition-all active:scale-95 shadow-lg">Settle Account</button>
            </div>

            <!-- Payment Success State (Hidden by default) -->
            <div id="payment-status" class="hidden animate-in fade-in zoom-in duration-300">
                <div class="bg-celadon-50 dark:bg-celadon-900/20 border border-celadon-200 dark:border-celadon-800 p-6 rounded-3xl text-center">
                    <div class="w-12 h-12 bg-celadon-500 text-white rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="check" class="w-6 h-6"></i>
                    </div>
                    <h4 class="font-bold dark:text-white mb-1">Payment Successful</h4>
                    <p class="text-xs text-slate-500 dark:text-celadon-400">Your account has been settled. Digital receipt sent to email.</p>
                </div>
            </div>

            <div class="bg-white dark:bg-hunter-green-950 p-6 rounded-3xl border border-slate-200 dark:border-hunter-green-800">
                <h4 class="font-bold dark:text-white mb-4">Payment Methods</h4>
                <div class="space-y-3">
                    <div class="flex items-center gap-3 p-3 bg-slate-50 dark:bg-white/5 rounded-xl border border-slate-100 dark:border-hunter-green-900 group cursor-pointer hover:border-celadon-500 transition-all">
                        <i data-lucide="credit-card" class="text-slate-400 group-hover:text-celadon-500 transition-colors w-5 h-5"></i>
                        <div>
                            <p class="text-sm font-bold dark:text-white">Visa ending in 4242</p>
                            <p class="text-[10px] text-slate-400 font-medium uppercase">Primary</p>
                        </div>
                    </div>
                    <button class="w-full border-2 border-dashed border-slate-200 dark:border-hunter-green-800 py-3 rounded-xl text-slate-400 font-bold text-sm hover:bg-slate-50 dark:hover:bg-white/5 transition-all flex items-center justify-center gap-2 active:scale-95">
                        <i data-lucide="plus" class="w-4 h-4"></i> Add Method
                    </button>
                </div>
            </div>
            </div>
        </div>
    </div>
</div>

<script>
async function payInvoice(id) {
    if (!confirm("Proceed with digital payment simulation?")) return;
    
    try {
        const response = await fetch('api/pay_invoice.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ invoice_id: id })
        });
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('payment-status').classList.remove('hidden');
            setTimeout(() => window.location.reload(), 2000);
        } else {
            alert("Payment failed: " + result.message);
        }
    } catch (e) {
        alert("Payment gateway connection failed.");
    }
}

</script>
