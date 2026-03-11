<?php
// ════════════════════════════════════════
// DDS — Setup utilisateurs (À exécuter UNE SEULE FOIS)
// Accès: http://localhost/dds/setup_users.php
// SUPPRIMER ce fichier après utilisation !
// ════════════════════════════════════════

$host   = 'localhost';
$dbname = 'dds_stock';
$user   = 'root';
$pass   = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('<p style="color:red;font-family:monospace;">❌ Connexion DB échouée: ' . $e->getMessage() . '</p>');
}

// Créer les tables si elles n'existent pas
$pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        username   VARCHAR(50) UNIQUE NOT NULL,
        password   VARCHAR(255) NOT NULL,
        role       ENUM('admin','stock','inspecteur') NOT NULL,
        name       VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS rapports (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        user_id       INT NOT NULL,
        user_name     VARCHAR(100),
        doc_id        INT,
        doc_name      VARCHAR(255),
        visit_date    DATE NOT NULL,
        statut        ENUM('positif','neutre','negatif') DEFAULT 'neutre',
        notes         TEXT,
        products_json TEXT,
        created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;
");

// Nouvelles tables v2
$newTables = [
    "ALTER TABLE invoices ADD COLUMN IF NOT EXISTS statut_paiement ENUM('en_attente','payee','en_retard') DEFAULT 'en_attente'",
    "ALTER TABLE invoices ADD COLUMN IF NOT EXISTS montant_paye DECIMAL(10,3) DEFAULT 0",
    "ALTER TABLE invoices ADD COLUMN IF NOT EXISTS transporteur_id INT DEFAULT NULL",
    "ALTER TABLE doctors  ADD COLUMN IF NOT EXISTS bloque TINYINT(1) DEFAULT 0",
    "CREATE TABLE IF NOT EXISTS transporteurs (id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(100) NOT NULL, tel VARCHAR(30), zone VARCHAR(100), tarif DECIMAL(10,3) DEFAULT 0, actif TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS livraisons (id INT AUTO_INCREMENT PRIMARY KEY, type ENUM('dispatch','reception') NOT NULL, ref_id VARCHAR(50), transporteur_id INT, statut ENUM('en_cours','livre','retourne') DEFAULT 'en_cours', notes TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS paiements (id INT AUTO_INCREMENT PRIMARY KEY, invoice_id VARCHAR(50) NOT NULL, doc_id INT NOT NULL, montant DECIMAL(10,3) NOT NULL, date_paiement DATE NOT NULL, mode ENUM('especes','cheque','virement','carte') DEFAULT 'especes', notes TEXT, created_by INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS notifications (id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(50) NOT NULL, title VARCHAR(200) NOT NULL, message TEXT, data_json TEXT, lu TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS audit_logs (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, user_name VARCHAR(100), action VARCHAR(100) NOT NULL, entity VARCHAR(50), entity_id VARCHAR(50), details_json TEXT, ip_address VARCHAR(45), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS visites_assignees (id INT AUTO_INCREMENT PRIMARY KEY, inspecteur_id INT NOT NULL, inspecteur_nom VARCHAR(100), doc_id INT NOT NULL, doc_nom VARCHAR(200), date_prevue DATE NOT NULL, statut ENUM('planifiee','effectuee','annulee') DEFAULT 'planifiee', notes_admin TEXT, rapport_id INT DEFAULT NULL, created_by INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS devis (id VARCHAR(20) PRIMARY KEY, doc_id INT NOT NULL, doc_name VARCHAR(200), doc_json TEXT, items_json TEXT, ht DECIMAL(10,3), tva DECIMAL(10,3), ttc DECIMAL(10,3), statut ENUM('brouillon','envoye','accepte','refuse','converti') DEFAULT 'brouillon', date_str VARCHAR(20), time_str VARCHAR(10), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS devis_counter (id INT PRIMARY KEY, val INT NOT NULL DEFAULT 1001) ENGINE=InnoDB",
    "INSERT IGNORE INTO devis_counter VALUES (1, 1001)",
    "CREATE TABLE IF NOT EXISTS fournisseurs (id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(100) NOT NULL, contact VARCHAR(100), tel VARCHAR(30), email VARCHAR(100), adresse TEXT, pays VARCHAR(50), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS achats (id INT AUTO_INCREMENT PRIMARY KEY, fournisseur_id INT, fournisseur_nom VARCHAR(100), ref_bon VARCHAR(50), items_json TEXT, total DECIMAL(10,3) DEFAULT 0, statut ENUM('recu','partiel','en_attente') DEFAULT 'recu', date_achat DATE NOT NULL, transporteur_id INT, notes TEXT, created_by INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
];
foreach ($newTables as $sql) {
    try { $pdo->exec($sql); } catch (PDOException $e) { /* ignore already exists */ }
}

// Utilisateurs par défaut
$defaultUsers = [
    ['username' => 'admin',         'password' => 'admin123',  'role' => 'admin',        'name' => 'Admin DDS'],
    ['username' => 'stock',         'password' => 'stock123',  'role' => 'stock',        'name' => 'Gestionnaire Stock'],
    ['username' => 'inspecteur1',   'password' => 'insp123',   'role' => 'inspecteur',   'name' => 'Inspecteur Ahmed'],
    ['username' => 'transporteur1', 'password' => 'trans123',  'role' => 'transporteur', 'name' => 'Transporteur Ali'],
];

// Alter users table to add transporteur role if not present
try {
    $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin','stock','inspecteur','transporteur') NOT NULL");
    $pdo->exec("ALTER TABLE transporteurs ADD COLUMN IF NOT EXISTS user_id INT DEFAULT NULL");
} catch(PDOException $e) { /* ignore */ }

$results = [];
$stmt    = $pdo->prepare("INSERT IGNORE INTO users (username, password, role, name) VALUES (?,?,?,?)");

foreach ($defaultUsers as $u) {
    $hash    = password_hash($u['password'], PASSWORD_BCRYPT);
    $stmt->execute([$u['username'], $hash, $u['role'], $u['name']]);
    $results[] = $u;
}

// Check existing users
$existing = $pdo->query("SELECT id, username, role, name, created_at FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>DDS — Setup Utilisateurs</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
  * { box-sizing:border-box; margin:0; padding:0; }
  body { font-family:'Plus Jakarta Sans',sans-serif; background:#f1f5f9; min-height:100vh; padding:40px 20px; }
  .container { max-width:680px; margin:0 auto; }
  .card { background:#fff; border-radius:20px; padding:36px; box-shadow:0 4px 24px rgba(0,0,0,0.08); margin-bottom:24px; }
  .logo { display:flex; align-items:center; gap:12px; margin-bottom:28px; }
  .logo-icon { width:46px; height:46px; border-radius:12px; background:linear-gradient(135deg,#0B1F3A,#1E5FA8); color:#fff; font-size:16px; font-weight:800; display:flex; align-items:center; justify-content:center; }
  .logo-title { font-size:20px; font-weight:800; color:#0B1F3A; }
  .logo-sub   { font-size:12px; color:#64748b; }
  h2 { font-size:18px; font-weight:700; color:#0B1F3A; margin-bottom:6px; }
  .sub { font-size:13px; color:#64748b; margin-bottom:22px; }
  table { width:100%; border-collapse:collapse; }
  th { background:#f8fafc; font-size:12px; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:.04em; padding:10px 14px; text-align:left; }
  td { padding:12px 14px; border-top:1px solid #f1f5f9; font-size:13px; color:#1e293b; }
  .badge { display:inline-block; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; }
  .badge-admin { background:#dbeafe; color:#1d4ed8; }
  .badge-stock { background:#dcfce7; color:#15803d; }
  .badge-insp  { background:#fef3c7; color:#b45309; }
  .badge-trans { background:#f0fdf4; color:#166534; }
  .pwd { font-family:monospace; background:#f1f5f9; padding:3px 8px; border-radius:6px; font-size:12px; color:#1e293b; }
  .warn { background:#fef2f2; border:1.5px solid #fca5a5; border-radius:12px; padding:16px 20px; margin-top:20px; }
  .warn-title { font-size:14px; font-weight:700; color:#dc2626; margin-bottom:6px; }
  .warn-text  { font-size:13px; color:#7f1d1d; }
  .btn { display:inline-block; margin-top:22px; padding:12px 22px; background:linear-gradient(135deg,#0B1F3A,#1E5FA8); color:#fff; border-radius:10px; text-decoration:none; font-size:14px; font-weight:700; }
  .ok-badge { background:#dcfce7; color:#15803d; border-radius:20px; padding:2px 10px; font-size:12px; font-weight:700; }
</style>
</head>
<body>
<div class="container">
  <div class="card">
    <div class="logo">
      <div class="logo-icon">DDS</div>
      <div>
        <div class="logo-title">DDS Company</div>
        <div class="logo-sub">Configuration des utilisateurs</div>
      </div>
    </div>
    <h2>✅ Setup terminé <span class="ok-badge">Tables v2 créées</span></h2>
    <div class="sub">Les utilisateurs et toutes les nouvelles tables (transporteurs, paiements, visites, devis, fournisseurs, achats, notifications, audit...) ont été créés.</div>
    <table>
      <thead>
        <tr><th>Utilisateur</th><th>Mot de passe</th><th>Rôle</th><th>Nom</th></tr>
      </thead>
      <tbody>
        <?php foreach ($results as $u): ?>
        <tr>
          <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
          <td><span class="pwd"><?= htmlspecialchars($u['password']) ?></span></td>
          <td>
            <?php $cls = ['admin'=>'badge-admin','stock'=>'badge-stock','inspecteur'=>'badge-insp','transporteur'=>'badge-trans'][$u['role']] ?? ''; ?>
            <span class="badge <?= $cls ?>"><?= htmlspecialchars($u['role']) ?></span>
          </td>
          <td><?= htmlspecialchars($u['name']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <?php if (count($existing) > count($results)): ?>
    <div style="margin-top:20px;font-size:13px;color:#64748b;">
      <strong>Utilisateurs déjà en base:</strong>
      <?php foreach ($existing as $e): ?>
        <div style="padding:4px 0;"><?= htmlspecialchars($e['username']) ?> · <?= htmlspecialchars($e['role']) ?> · <?= htmlspecialchars($e['name']) ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="warn">
      <div class="warn-title">⚠️ IMPORTANT — Sécurité</div>
      <div class="warn-text">
        Supprimez ce fichier (<code>setup_users.php</code>) immédiatement après utilisation.<br>
        Changez les mots de passe par défaut dès la première connexion.
      </div>
    </div>

    <a href="login.php" class="btn">→ Aller à la page de connexion</a>
  </div>
</div>
</body>
</html>
