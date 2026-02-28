<?php
if ($user['role'] !== 'HEAD_OFFICE') {
    echo "<div class='p-8 text-center'><h2 class='text-2xl font-bold text-rose-500'>Unauthorized Access</h2></div>";
    return;
}

$rdcs_q = $conn->query("SELECT rdc_id, name FROM rdcs");
$rdcs = [];
while($row = $rdcs_q->fetch_assoc()) $rdcs[] = $row;
?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-black dark:text-white">User Administration</h2>
            <p class="text-slate-500 dark:text-celadon-500">Manage role-based access control and system permissions.</p>
        </div>
        <button onclick="document.getElementById('userModal').classList.remove('hidden')" class="bg-celadon-600 text-white px-6 py-3 rounded-2xl font-black flex items-center gap-2 shadow-lg shadow-celadon-900/20 active:scale-95 transition-all">
            <i data-lucide="plus" class="w-5 h-5"></i> New System User
        </button>
    </div>

    <div class="bg-white dark:bg-hunter-green-950 rounded-3xl border border-slate-200 dark:border-hunter-green-800 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50 dark:bg-hunter-green-900/30 text-slate-500 text-[10px] font-black uppercase tracking-widest">
                    <tr>
                        <th class="px-8 py-5 text-left">User Identity</th>
                        <th class="px-8 py-5 text-left">Role Profile</th>
                        <th class="px-8 py-5 text-left">Location / RDC</th>
                        <th class="px-8 py-5 text-left">Created On</th>
                        <th class="px-8 py-5 text-left">Security Status</th>
                        <th class="px-8 py-5 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-hunter-green-900">
                    <?php
                    $users_res = $conn->query("
                        SELECT u.*, r.name as rdc_name 
                        FROM users u
                        LEFT JOIN rdcs r ON u.rdc_id = r.rdc_id
                        WHERE u.role != 'CUSTOMER'
                        ORDER BY u.created_at DESC
                    ");
                    while ($u = $users_res->fetch_assoc()): ?>
                        <tr class="hover:bg-slate-50 dark:hover:bg-hunter-green-900/10 transition-colors group/row">
                            <td class="px-8 py-6">
                                <p class="font-bold dark:text-white"><?php echo htmlspecialchars($u['name']); ?></p>
                                <p class="text-xs text-slate-400 font-medium"><?php echo htmlspecialchars($u['email']); ?></p>
                            </td>
                            <td class="px-8 py-6">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-widest bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-celadon-400">
                                    <?php echo str_replace('_', ' ', $u['role']); ?>
                                </span>
                            </td>
                            <td class="px-8 py-6 text-sm text-slate-500 font-medium"><?php echo $u['rdc_name'] ?? '--'; ?></td>
                            <td class="px-8 py-6 text-sm text-slate-400 font-medium"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                            <td class="px-8 py-6">
                                <div class="flex items-center gap-2">
                                     <div class="w-1.5 h-1.5 rounded-full bg-celadon-500 shadow-[0_0_8px_rgba(89,166,97,0.5)]"></div>
                                     <span class="text-[10px] font-black text-celadon-600 uppercase tracking-widest">Active</span>
                                </div>
                            </td>
                            <td class="px-8 py-6 text-center">
                                <button onclick="deleteUser(<?php echo $u['user_id']; ?>)" class="text-slate-400 hover:text-rose-500 p-2 transition-all" title="Remove User">
                                    <i data-lucide="trash-2" class="w-4.5 h-4.5"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- New User Modal -->
<div id="userModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-hunter-green-950 w-full max-w-md rounded-3xl border border-slate-200 dark:border-hunter-green-800 shadow-2xl overflow-hidden p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold dark:text-white">Add System User</h3>
            <button onclick="document.getElementById('userModal').classList.add('hidden')" class="text-slate-400 hover:text-rose-500 transition-colors"><i data-lucide="x" class="w-6 h-6"></i></button>
        </div>
        <form id="addUserForm" class="space-y-4">
            <input type="hidden" name="action" value="add">
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block px-2">Full Name</label>
                <input type="text" name="name" required placeholder="Full Name" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block px-2">Email Address</label>
                <input type="email" name="email" required placeholder="user@isdn.lk" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block px-2">Initial Password</label>
                <input type="password" name="password" required placeholder="••••••••" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block px-2">System Role</label>
                    <select name="role" required class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold text-sm">
                        <option value="CUSTOMER">Customer</option>
                        <option value="RDC_STAFF">RDC Staff</option>
                        <option value="LOGISTICS">Logistics</option>
                        <option value="HEAD_OFFICE">HQ Admin</option>
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 mb-1 block px-2">Primary RDC</label>
                    <select name="rdc_id" class="w-full bg-slate-50 dark:bg-hunter-green-900/50 p-4 rounded-2xl outline-none border-none dark:text-white font-bold text-sm">
                        <option value="">None / Corporate</option>
                        <?php foreach($rdcs as $r): ?>
                            <option value="<?php echo $r['rdc_id']; ?>"><?php echo $r['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="w-full py-4 bg-celadon-600 text-white rounded-2xl font-black active:scale-95 transition-all mt-4 shadow-lg shadow-celadon-900/30">Create User Account</button>
        </form>
    </div>
</div>

<script>
document.getElementById('addUserForm').onsubmit = async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());

    try {
        const response = await fetch('api/manage_users.php', {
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

async function deleteUser(id) {
    if (!confirm("Are you sure you want to remove this user? This cannot be undone.")) return;
    
    try {
        const response = await fetch('api/manage_users.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', user_id: id })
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
</script>
