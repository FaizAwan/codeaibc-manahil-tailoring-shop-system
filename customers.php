<?php
/**
 * customers.php — add / edit / delete / search customers.
 * All actions run through HTMX: forms post here and only the list
 * fragment is swapped in, so the page never fully reloads.
 * Every query is scoped by tenant_id from the session.
 */
declare(strict_types=1);
require __DIR__ . '/php/init.php';
$user = require_staff();
check_subscription($user);
$tid = tenant_id();

/** Render the customers table (used for full page and HTMX fragments). */
function render_table(array $rows): void {
  ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th>Notes</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="empty">No customers found. Add one with the form above.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><?= e($r['name']) ?></td><td><?= e($r['phone']) ?></td><td><?= e($r['email']) ?></td>
          <td><?= e($r['address']) ?></td><td><?= e($r['notes']) ?></td>
          <td class="actions">
            <button class="btn btn-outline btn-sm" hx-get="customers.php?action=edit&id=<?= (int)$r['id'] ?>"
                    hx-target="#edit-slot" aria-label="Edit customer <?= e($r['name']) ?>">Edit</button>
            <button class="btn btn-danger btn-sm" hx-post="customers.php?action=delete&id=<?= (int)$r['id'] ?>"
                    hx-confirm="Delete customer '<?= e($r['name']) ?>'? This cannot be undone."
                    hx-target="closest tr" hx-swap="outerHTML"
                    aria-label="Delete customer <?= e($r['name']) ?>">Delete</button>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php
}

/** Validate customer input; returns [errors, clean values]. */
function validate_customer(): array {
  $v = [
    'name'    => trim($_POST['name'] ?? ''),
    'phone'   => trim($_POST['phone'] ?? ''),
    'email'   => trim($_POST['email'] ?? ''),
    'address' => trim($_POST['address'] ?? ''),
    'notes'   => trim($_POST['notes'] ?? ''),
  ];
  $errors = [];
  if (mb_strlen($v['name']) < 2) $errors['name'] = 'Name is required (min 2 characters).';
  if (!valid_phone($v['phone'])) $errors['phone'] = 'A valid phone number is required.';
  if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Invalid email.';
  return [$errors, $v];
}

$action = $_GET['action'] ?? '';

// ----- DELETE (HTMX): remove the row, return empty fragment -----
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $id = (int)($_GET['id'] ?? 0);
  $st = $pdo->prepare('DELETE FROM customers WHERE id = ? AND tenant_id = ?'); // tenant scoping!
  $st->execute([$id, $tid]);
  header('HX-Trigger: ' . json_encode(['flash' => ['type' => 'ok', 'msg' => 'Customer deleted.']]));
  exit; // row removed via hx-swap
}

// ----- EDIT FORM (HTMX GET): return a small inline form fragment -----
if ($action === 'edit') {
  $id = (int)($_GET['id'] ?? 0);
  $st = $pdo->prepare('SELECT * FROM customers WHERE id = ? AND tenant_id = ?');
  $st->execute([$id, $tid]);
  $row = $st->fetch();
  if (!$row) { echo '<div class="alert err">Customer not found.</div>'; exit; }
  ?>
  <div class="card" id="edit-slot">
    <h2>Edit customer #<?= (int)$row['id'] ?></h2>
    <form class="form" hx-post="customers.php?action=save&id=<?= (int)$row['id'] ?>" hx-target="#edit-slot" hx-swap="outerHTML">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="field"><label for="e_name">Name *</label>
          <input id="e_name" name="name" required maxlength="120" value="<?= e($row['name']) ?>"></div>
        <div class="field"><label for="e_phone">Phone *</label>
          <input id="e_phone" name="phone" required maxlength="20" value="<?= e($row['phone']) ?>"></div>
      </div>
      <div class="form-row">
        <div class="field"><label for="e_email">Email</label>
          <input id="e_email" name="email" type="email" maxlength="150" value="<?= e($row['email']) ?>"></div>
        <div class="field"><label for="e_address">Address</label>
          <input id="e_address" name="address" maxlength="255" value="<?= e($row['address']) ?>"></div>
      </div>
      <div class="field"><label for="e_notes">Notes</label>
        <textarea id="e_notes" name="notes" rows="2" maxlength="500"><?= e($row['notes']) ?></textarea></div>
      <div class="actions">
        <button class="btn btn-primary" type="submit">Save changes</button>
        <button class="btn btn-outline" type="button" onclick="document.getElementById('edit-slot').remove()">Cancel</button>
      </div>
    </form>
  </div>
  <?php
  exit;
}

// ----- SAVE (HTMX POST): update, re-render the edit slot with feedback -----
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $id = (int)($_GET['id'] ?? 0);
  [$errors, $v] = validate_customer();
  if ($errors) {
    echo '<div class="alert err" role="alert">' . e(implode(' ', $errors)) . '</div>';
    exit;
  }
  $st = $pdo->prepare('UPDATE customers SET name=?, phone=?, email=?, address=?, notes=? WHERE id=? AND tenant_id=?');
  $st->execute([$v['name'], $v['phone'], $v['email'], $v['address'], $v['notes'], $id, $tid]);
  header('HX-Trigger: ' . json_encode(['flash' => ['type' => 'ok', 'msg' => 'Customer updated.']]));
  // Re-fetch and re-render the list so the table stays fresh.
  $st = $pdo->prepare('SELECT * FROM customers WHERE tenant_id = ? ORDER BY name');
  $st->execute([$tid]);
  render_table($st->fetchAll());
  exit;
}

// ----- ADD (HTMX POST from the main form) -----
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  [$errors, $v] = validate_customer();
  if ($errors) {
    header('HX-Trigger: ' . json_encode(['flash' => ['type' => 'error', 'msg' => implode(' ', $errors)]]));
    http_response_code(422);
    exit;
  }
  $st = $pdo->prepare('INSERT INTO customers (tenant_id, name, phone, email, address, notes) VALUES (?,?,?,?,?,?)');
  $st->execute([$tid, $v['name'], $v['phone'], $v['email'], $v['address'], $v['notes']]);
  header('HX-Trigger: ' . json_encode(['flash' => ['type' => 'ok', 'msg' => 'Customer added.']]));
  $st = $pdo->prepare('SELECT * FROM customers WHERE tenant_id = ? ORDER BY name');
  $st->execute([$tid]);
  render_table($st->fetchAll());
  exit;
}

// ----- SEARCH (HTMX GET) -----
if ($action === 'search') {
  $q = trim($_GET['q'] ?? '');
  $st = $pdo->prepare('SELECT * FROM customers WHERE tenant_id = ? AND (name LIKE ? OR phone LIKE ?) ORDER BY name');
  $like = '%' . $q . '%';
  $st->execute([$tid, $like, $like]);
  render_table($st->fetchAll());
  exit;
}

// ----- Default: full page -----
$st = $pdo->prepare('SELECT * FROM customers WHERE tenant_id = ? ORDER BY name');
$st->execute([$tid]);
$rows = $st->fetchAll();
app_header('Customers', $user);
echo flash_get();
?>
<div class="card">
  <h2>Add a customer</h2>
  <form class="form" hx-post="customers.php?action=add" hx-target="#list-slot" hx-swap="innerHTML">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="field"><label for="name">Name *</label><input id="name" name="name" required maxlength="120"></div>
      <div class="field"><label for="phone">Phone *</label><input id="phone" name="phone" required maxlength="20"></div>
    </div>
    <div class="form-row">
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="150"></div>
      <div class="field"><label for="address">Address</label><input id="address" name="address" maxlength="255"></div>
    </div>
    <div class="field"><label for="notes">Notes</label><textarea id="notes" name="notes" rows="2" maxlength="500"></textarea></div>
    <button class="btn btn-primary" type="submit">Add customer</button>
  </form>
</div>

<div class="search-bar" role="search">
  <label for="cust-search" class="visually-hidden" style="position:absolute;left:-9999px">Search customers</label>
  <input id="cust-search" type="search" placeholder="Search by name or phone…"
         hx-get="customers.php?action=search" hx-trigger="input changed delay:300ms, search"
         hx-target="#list-slot">
</div>
<div id="edit-slot"></div>
<div id="list-slot"><?php render_table($rows); ?></div>
<?php app_footer(); ?>