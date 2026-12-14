<?php
/**
 * dashboard.php — first screen after login.
 * Owners/tailors: KPI totals, recent orders, upcoming deliveries.
 * Customers: read-only list of their own orders.
 */
declare(strict_types=1);
require __DIR__ . '/php/init.php';
$user = current_user();

if ($user && $user['role'] === 'customer') {
  // ---------- CUSTOMER VIEW: only their own orders ----------
  $stmt = $pdo->prepare(
    'SELECT o.*, c.name AS customer_name FROM orders o
     JOIN customers c ON c.id = o.customer_id
     WHERE o.tenant_id = ? AND c.id = ?
     ORDER BY o.delivery_date ASC'
  );
  $stmt->execute([$user['tenant_id'], $user['customer_id']]);
  $orders = $stmt->fetchAll();
  app_header('My Orders', $user);
  echo flash_get();
  ?>
  <div class="table-wrap">
    <table>
      <caption class="visually-hidden" style="position:absolute;left:-9999px">My orders</caption>
      <thead><tr><th>Order</th><th>Items</th><th>Status</th><th>Delivery date</th><th>Total</th><th>Paid</th></tr></thead>
      <tbody>
      <?php if (!$orders): ?>
        <tr><td colspan="6" class="empty">No orders yet. Your shop will add them here.</td></tr>
      <?php else: foreach ($orders as $o): ?>
        <tr>
          <td>#<?= (int)$o['id'] ?></td>
          <td><?= e($o['description']) ?></td>
          <td><span class="badge"><?= e($o['status']) ?></span></td>
          <td><?= e($o['delivery_date']) ?></td>
          <td><?= money($o['total_amount']) ?></td>
          <td><?= money($o['paid_amount']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php
  app_footer();
  exit;
}

// ---------- STAFF VIEW ----------
$user = require_staff();
check_subscription($user);
$tid = tenant_id();
$today = date('Y-m-d');
$monthStart = date('Y-m-01');

// KPI totals — every query scoped by tenant_id from the session.
$kpi = [];
$st = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE tenant_id = ?');
$st->execute([$tid]); $kpi['customers'] = (int)$st->fetchColumn();

$st = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE tenant_id = ?');
$st->execute([$tid]); $kpi['orders'] = (int)$st->fetchColumn();

$st = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE tenant_id = ? AND status IN ("Pending","In Progress")');
$st->execute([$tid]); $kpi['pending'] = (int)$st->fetchColumn();

$st = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE tenant_id = ? AND status = "approved" AND paid_at >= ?');
$st->execute([$tid, $monthStart]); $kpi['revenue'] = (float)$st->fetchColumn();

// Recent orders + upcoming deliveries.
$st = $pdo->prepare('SELECT o.*, c.name AS customer_name FROM orders o JOIN customers c ON c.id = o.customer_id
                     WHERE o.tenant_id = ? ORDER BY o.created_at DESC LIMIT 5');
$st->execute([$tid]); $recent = $st->fetchAll();

$st = $pdo->prepare('SELECT o.id, o.description, o.delivery_date, o.status, c.name AS customer_name
                     FROM orders o JOIN customers c ON c.id = o.customer_id
                     WHERE o.tenant_id = ? AND o.status IN ("Pending","In Progress") AND o.delivery_date >= ?
                     ORDER BY o.delivery_date ASC LIMIT 5');
$st->execute([$tid, $today]); $upcoming = $st->fetchAll();

app_header('Dashboard', $user);
echo flash_get();
?>
<div class="kpi-grid">
  <div class="kpi"><strong><?= $kpi['customers'] ?></strong><span>Customers</span></div>
  <div class="kpi"><strong><?= $kpi['orders'] ?></strong><span>Total orders</span></div>
  <div class="kpi"><strong><?= $kpi['pending'] ?></strong><span>Pending / in progress</span></div>
  <div class="kpi"><strong><?= money($kpi['revenue']) ?></strong><span>Revenue this month</span></div>
</div>

<div class="card">
  <h2>Recent orders</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Customer</th><th>Items</th><th>Status</th><th>Delivery</th><th>Total</th></tr></thead>
      <tbody>
      <?php if (!$recent): ?>
        <tr><td colspan="6" class="empty">No orders yet. <a href="orders.php">Add your first order</a>.</td></tr>
      <?php else: foreach ($recent as $o): ?>
        <tr>
          <td>#<?= (int)$o['id'] ?></td><td><?= e($o['customer_name']) ?></td>
          <td><?= e($o['description']) ?></td>
          <td><span class="badge"><?= e($o['status']) ?></span></td>
          <td><?= e($o['delivery_date']) ?></td><td><?= money($o['total_amount']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <h2>Upcoming deliveries</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Customer</th><th>Items</th><th>Delivery date</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (!$upcoming): ?>
        <tr><td colspan="5" class="empty">Nothing due — all caught up.</td></tr>
      <?php else: foreach ($upcoming as $o): ?>
        <tr>
          <td>#<?= (int)$o['id'] ?></td><td><?= e($o['customer_name']) ?></td>
          <td><?= e($o['description']) ?></td><td><?= e($o['delivery_date']) ?></td>
          <td><span class="badge warn"><?= e($o['status']) ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php app_footer(); ?>