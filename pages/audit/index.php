<?php
/**
 * Audit Log — Admin only
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

$pageTitle  = 'Audit Log';
$activePage = 'audit';

$pdo  = db();
$page = max(1,(int)($_GET['page']??1));
$perPage = 25;

$total   = (int)$pdo->query("SELECT COUNT(*) FROM audit_log")->fetchColumn();
$pagInfo = paginate($total, $page, $perPage);

$stmt = $pdo->prepare(
    "SELECT a.*, u.username, u.first_name, u.last_name
     FROM audit_log a
     LEFT JOIN users u ON u.id = a.user_id
     ORDER BY a.created_at DESC LIMIT ? OFFSET ?"
);
$stmt->execute([$perPage, $pagInfo['offset']]);
$logs = $stmt->fetchAll();

$actionColor = [
    'LOGIN'  => 'green',  'LOGOUT' => 'gray',
    'INSERT' => 'cyan',   'UPDATE' => 'orange',
    'DELETE' => 'red',
];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Audit Log</h2>
        <p>Security event trail — <?= number_format($total) ?> total events</p>
    </div>
</div>

<div class="card">
    <div class="table-wrapper">
        <table class="data-table" id="auditTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th data-sort>User</th>
                    <th data-sort>Action</th>
                    <th data-sort>Table</th>
                    <th>Details</th>
                    <th data-sort>IP Address</th>
                    <th data-sort>Time</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $log):
                $clr = $actionColor[$log['action']] ?? 'gray';
            ?>
            <tr>
                <td style="font-size:11px;color:var(--clr-text-muted);"><?= $log['id'] ?></td>
                <td>
                    <?php if ($log['username']): ?>
                    <div style="font-size:13px;font-weight:600;"><?= clean($log['first_name'].' '.$log['last_name']) ?></div>
                    <div style="font-size:11px;color:var(--clr-text-muted);">@<?= clean($log['username']) ?></div>
                    <?php else: ?><span class="text-muted">System</span><?php endif; ?>
                </td>
                <td><span class="badge badge-<?= $clr ?>"><?= $log['action'] ?></span></td>
                <td style="font-size:12px;font-family:monospace;color:var(--clr-cyan-light);"><?= clean($log['table_name']??'—') ?><?= $log['record_id'] ? " #".$log['record_id'] : '' ?></td>
                <td style="font-size:12px;color:var(--clr-text-secondary);max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= clean($log['details']??'') ?>"><?= clean($log['details']??'—') ?></td>
                <td style="font-size:12px;font-family:monospace;color:var(--clr-text-muted);"><?= clean($log['ip_address']??'—') ?></td>
                <td style="font-size:12px;color:var(--clr-text-muted);white-space:nowrap;"><?= format_date($log['created_at'],'d M Y H:i:s') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($pagInfo['totalPages']>1): ?>
    <div class="pagination">
        <div class="pagination-info">
            Showing <?= number_format($pagInfo['offset']+1) ?>–<?= number_format(min($pagInfo['offset']+$perPage,$total)) ?> of <?= number_format($total) ?>
        </div>
        <div class="pagination-controls">
            <?php if ($page>1): ?>
            <a href="?page=<?= $page-1 ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
            <?php endif; ?>
            <?php for($p=max(1,$page-2);$p<=min($pagInfo['totalPages'],$page+2);$p++): ?>
            <a href="?page=<?= $p ?>" class="page-btn <?= $p===$page?'active':'' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if ($page<$pagInfo['totalPages']): ?>
            <a href="?page=<?= $page+1 ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
