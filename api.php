<?php
// ════════════════════════════════════════
// DDS STOCK — API PHP/MySQL
// ════════════════════════════════════════
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

// ─── Connexion DB ────────────────────────
$host   = 'localhost';
$dbname = 'dds_stock';
$user   = 'root';
$pass   = '';  // mot de passe XAMPP (vide par défaut)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Connexion DB échouée: ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

function respond($data) {
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sessionUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function requireAuth(): void {
    if (!sessionUser()) {
        http_response_code(401);
        respond(['error' => 'Non autorisé', 'login_required' => true]);
    }
}

function requireRole(array $roles): void {
    requireAuth();
    if (!in_array(sessionUser()['role'], $roles, true)) {
        http_response_code(403);
        respond(['error' => 'Accès refusé pour ce rôle']);
    }
}

function auditLog(PDO $pdo, string $action, string $entity = '', string $entityId = '', array $details = []): void {
    $u = sessionUser();
    $pdo->prepare(
        "INSERT INTO audit_logs (user_id, user_name, action, entity, entity_id, details_json, ip_address) VALUES (?,?,?,?,?,?,?)"
    )->execute([
        $u ? $u['id'] : null,
        $u ? $u['name'] : 'System',
        $action, $entity, $entityId,
        json_encode($details, JSON_UNESCAPED_UNICODE),
        $_SERVER['REMOTE_ADDR'] ?? null
    ]);
}

function createNotification(PDO $pdo, string $type, string $title, string $message, array $data = []): void {
    $pdo->prepare(
        "INSERT INTO notifications (type, title, message, data_json) VALUES (?,?,?,?)"
    )->execute([$type, $title, $message, json_encode($data, JSON_UNESCAPED_UNICODE)]);
}

switch ($action) {

    // ─── AUTH: login ──────────────────────────────────────────
    case 'login':
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';
        if (!$username || !$password) {
            respond(['success' => false, 'error' => 'Champs manquants']);
        }
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $u = $stmt->fetch();
        if ($u && password_verify($password, $u['password'])) {
            $_SESSION['user'] = [
                'id'       => (int)$u['id'],
                'username' => $u['username'],
                'name'     => $u['name'],
                'role'     => $u['role'],
            ];
            respond(['success' => true, 'role' => $u['role'], 'name' => $u['name']]);
        }
        respond(['success' => false, 'error' => 'Nom d\'utilisateur ou mot de passe incorrect']);

    // ─── AUTH: logout ─────────────────────────────────────────
    case 'logout':
        $_SESSION = [];
        session_destroy();
        respond(['success' => true]);

    // ─── AUTH: utilisateur courant ────────────────────────────
    case 'get_current_user':
        respond(sessionUser());

    // ─── GET: produits + stock ────────────────────────────────
    case 'get_products':
        requireAuth();
        $rows = $pdo->query(
            "SELECT p.*, COALESCE(s.qty, 0) AS stock_qty
             FROM products p
             LEFT JOIN stock s ON s.prod_id = p.id
             ORDER BY p.id"
        )->fetchAll();
        respond($rows);

    // ─── GET: dentistes + offres ──────────────────────────────
    case 'get_doctors':
        requireAuth();
        $doctors = $pdo->query("SELECT * FROM doctors ORDER BY id")->fetchAll();
        foreach ($doctors as &$doc) {
            $stmt = $pdo->prepare("SELECT prod_id, qty, remaining FROM doctor_offers WHERE doc_id = ?");
            $stmt->execute([$doc['id']]);
            $doc['offer'] = array_map(function($o) {
                return [
                    'prodId'    => (int)$o['prod_id'],
                    'qty'       => (int)$o['qty'],
                    'remaining' => (int)$o['remaining'],
                ];
            }, $stmt->fetchAll());
        }
        respond($doctors);

    // ─── POST: sauvegarder dentiste (create / update) ─────────
    case 'save_doctor':
        requireRole(['admin']);
        $d = $input;
        if (!empty($d['id'])) {
            $stmt = $pdo->prepare("UPDATE doctors SET fn=?,ln=?,clinic=?,tel=?,city=?,addr=? WHERE id=?");
            $stmt->execute([$d['fn'], $d['ln'], $d['clinic'], $d['tel'], $d['city'], $d['addr'], $d['id']]);
            $docId = (int)$d['id'];
            $pdo->prepare("DELETE FROM doctor_offers WHERE doc_id=?")->execute([$docId]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO doctors (fn,ln,clinic,tel,city,addr) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$d['fn'], $d['ln'], $d['clinic'], $d['tel'], $d['city'], $d['addr']]);
            $docId = (int)$pdo->lastInsertId();
        }
        foreach ($d['offer'] as $o) {
            $pdo->prepare("INSERT INTO doctor_offers (doc_id,prod_id,qty,remaining) VALUES (?,?,?,?)")
                ->execute([$docId, $o['prodId'], $o['qty'], $o['remaining']]);
        }
        respond(['success' => true, 'id' => $docId]);

    // ─── POST: ajouter stock ──────────────────────────────────
    case 'add_stock':
        requireRole(['admin', 'stock']);
        $pid = (int)$input['prodId'];
        $qty = (int)$input['qty'];
        $pdo->prepare("INSERT INTO stock (prod_id, qty) VALUES (?,?) ON DUPLICATE KEY UPDATE qty=qty+?")
            ->execute([$pid, $qty, $qty]);
        $newQty = (int)$pdo->query("SELECT qty FROM stock WHERE prod_id=$pid")->fetchColumn();
        respond(['success' => true, 'newQty' => $newQty]);

    // ─── POST: confirmer dispatch → facture + historique ──────
    case 'confirm_dispatch':
        requireRole(['admin', 'stock']);
        $docId = (int)$input['docId'];
        $items = $input['items'];
        $ht    = (float)$input['ht'];
        $tva   = (float)$input['tva'];
        $ttc   = (float)$input['ttc'];

        // Numéro facture
        $counter = (int)$pdo->query("SELECT val FROM invoice_counter WHERE id=1")->fetchColumn();
        $invNum  = 'FAC-' . $counter;
        $pdo->exec("UPDATE invoice_counter SET val=val+1 WHERE id=1");

        $now     = new DateTime();
        $dateStr = $now->format('d/m/Y');
        $timeStr = $now->format('H:i');

        // Infos dentiste (snapshot pour facture)
        $docStmt = $pdo->prepare("SELECT * FROM doctors WHERE id=?");
        $docStmt->execute([$docId]);
        $docData = $docStmt->fetch();
        $docName = "Dr. {$docData['fn']} {$docData['ln']}";

        $offStmt = $pdo->prepare("SELECT prod_id, qty, remaining FROM doctor_offers WHERE doc_id=?");
        $offStmt->execute([$docId]);
        $docData['offer'] = array_map(function($o) {
            return ['prodId' => (int)$o['prod_id'], 'qty' => (int)$o['qty'], 'remaining' => (int)$o['remaining']];
        }, $offStmt->fetchAll());

        // Insérer facture
        $pdo->prepare(
            "INSERT INTO invoices (id,doc_id,doc_name,doc_json,items_json,ht,tva,ttc,date_str,time_str)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        )->execute([
            $invNum, $docId, $docName,
            json_encode($docData, JSON_UNESCAPED_UNICODE),
            json_encode($items,   JSON_UNESCAPED_UNICODE),
            $ht, $tva, $ttc, $dateStr, $timeStr
        ]);

        // Déduire stock + offres restantes
        foreach ($items as $item) {
            $pdo->prepare("UPDATE stock SET qty=qty-? WHERE prod_id=?")
                ->execute([$item['qty'], $item['id']]);
            if ($item['freeQty'] > 0) {
                $pdo->prepare("UPDATE doctor_offers SET remaining=remaining-? WHERE doc_id=? AND prod_id=?")
                    ->execute([$item['freeQty'], $docId, $item['id']]);
            }
        }

        // Insérer historique
        $histItems = array_map(function($i) {
            return ['name' => $i['name'], 'qty' => $i['qty']];
        }, $items);
        $pdo->prepare(
            "INSERT INTO history (doc_id,doc_name,inv_id,items_json,total,time_str) VALUES (?,?,?,?,?,?)"
        )->execute([
            $docId, $docName, $invNum,
            json_encode($histItems, JSON_UNESCAPED_UNICODE),
            $ttc, "$dateStr $timeStr"
        ]);

        // Livraison + notification + audit
        if (!empty($input['transporteurId'])) {
            $pdo->prepare("INSERT INTO livraisons (type,ref_id,transporteur_id) VALUES ('dispatch',?,?)")
                ->execute([$invNum, (int)$input['transporteurId']]);
            $pdo->prepare("UPDATE invoices SET transporteur_id=? WHERE id=?")->execute([(int)$input['transporteurId'], $invNum]);
        }
        createNotification($pdo, 'dispatch_done', 'Dispatch effectué',
            "Facture $invNum créée pour $docName",
            ['invoice' => $invNum, 'doc_id' => $docId]);
        auditLog($pdo, 'confirm_dispatch', 'invoice', $invNum, ['docId' => $docId, 'ttc' => $ttc]);

        respond([
            'success' => true,
            'invoice' => [
                'id'      => $invNum,
                'docId'   => $docId,
                'docName' => $docName,
                'doc'     => $docData,
                'items'   => $items,
                'ht'      => $ht, 'tva' => $tva, 'ttc' => $ttc,
                'date'    => $dateStr, 'time' => $timeStr,
            ]
        ]);

    // ─── GET: toutes les factures ─────────────────────────────
    case 'get_invoices':
        requireRole(['admin', 'stock']);
        $rows = $pdo->query("SELECT * FROM invoices ORDER BY created_at DESC")->fetchAll();
        respond(array_map(function($r) {
            return [
                'id'             => $r['id'],
                'docId'          => (int)$r['doc_id'],
                'docName'        => $r['doc_name'],
                'doc'            => json_decode($r['doc_json'],   true),
                'items'          => json_decode($r['items_json'], true),
                'ht'             => (float)$r['ht'],
                'tva'            => (float)$r['tva'],
                'ttc'            => (float)$r['ttc'],
                'date'           => $r['date_str'],
                'time'           => $r['time_str'],
                'statutPaiement' => $r['statut_paiement'] ?? 'en_attente',
                'montantPaye'    => (float)($r['montant_paye'] ?? 0),
                'transporteurId' => (int)($r['transporteur_id'] ?? 0),
            ];
        }, $rows));

    // ─── GET: historique dispatches ───────────────────────────
    case 'get_history':
        requireAuth();
        $rows = $pdo->query("SELECT * FROM history ORDER BY created_at DESC")->fetchAll();
        respond(array_map(function($r) {
            return [
                'docId'   => (int)$r['doc_id'],
                'docName' => $r['doc_name'],
                'invId'   => $r['inv_id'],
                'items'   => json_decode($r['items_json'], true),
                'total'   => (float)$r['total'],
                'time'    => $r['time_str'],
            ];
        }, $rows));

    // ─── POST: sauvegarder rapport de visite ──────────────────
    case 'save_rapport':
        requireRole(['admin', 'inspecteur']);
        $u       = sessionUser();
        $docId   = (int)$input['docId'];
        $docName = trim($input['docName'] ?? '');
        $date    = $input['visitDate'] ?? date('Y-m-d');
        $statut  = in_array($input['statut'] ?? '', ['positif','neutre','negatif']) ? $input['statut'] : 'neutre';
        $notes   = trim($input['notes'] ?? '');
        $prods   = $input['products'] ?? [];

        $pdo->prepare(
            "INSERT INTO rapports (user_id, user_name, doc_id, doc_name, visit_date, statut, notes, products_json)
             VALUES (?,?,?,?,?,?,?,?)"
        )->execute([
            $u['id'], $u['name'], $docId, $docName, $date, $statut, $notes,
            json_encode($prods, JSON_UNESCAPED_UNICODE)
        ]);
        $newId = (int)$pdo->lastInsertId();
        createNotification($pdo, 'rapport_soumis', 'Rapport de visite soumis',
            "{$u['name']} a soumis un rapport pour $docName le $date",
            ['rapport_id' => $newId, 'user_id' => $u['id'], 'doc_id' => $docId]);
        $pdo->prepare(
            "UPDATE visites_assignees SET statut='effectuee', rapport_id=? WHERE inspecteur_id=? AND doc_id=? AND statut='planifiee' AND date_prevue <= CURDATE()"
        )->execute([$newId, $u['id'], $docId]);
        respond(['success' => true, 'id' => $newId]);

    // ─── GET: rapports de visite ──────────────────────────────
    case 'get_rapports':
        requireAuth();
        $u = sessionUser();
        if ($u['role'] === 'inspecteur') {
            $stmt = $pdo->prepare("SELECT * FROM rapports WHERE user_id = ? ORDER BY visit_date DESC, created_at DESC");
            $stmt->execute([$u['id']]);
        } else {
            $stmt = $pdo->query("SELECT * FROM rapports ORDER BY visit_date DESC, created_at DESC");
        }
        respond($stmt->fetchAll());

    // ─── GET: transporteurs ────────────────────────────────────
    case 'get_transporteurs':
        requireAuth();
        respond($pdo->query("SELECT t.*, u.name as user_nom FROM transporteurs t LEFT JOIN users u ON u.id=t.user_id ORDER BY t.nom")->fetchAll());

    // ─── POST: sauvegarder transporteur ───────────────────────
    case 'save_transporteur':
        requireRole(['admin']);
        $t = $input;
        $userId = !empty($t['userId']) ? (int)$t['userId'] : null;
        if (!empty($t['id'])) {
            $pdo->prepare("UPDATE transporteurs SET nom=?,tel=?,zone=?,tarif=?,actif=?,user_id=? WHERE id=?")
                ->execute([$t['nom'], $t['tel']??'', $t['zone']??'', (float)($t['tarif']??0), (int)($t['actif']??1), $userId, (int)$t['id']]);
            auditLog($pdo, 'update_transporteur', 'transporteur', $t['id'], ['nom' => $t['nom']]);
            respond(['success' => true, 'id' => (int)$t['id']]);
        } else {
            $pdo->prepare("INSERT INTO transporteurs (nom,tel,zone,tarif,user_id) VALUES (?,?,?,?,?)")
                ->execute([$t['nom'], $t['tel']??'', $t['zone']??'', (float)($t['tarif']??0), $userId]);
            $id = (int)$pdo->lastInsertId();
            auditLog($pdo, 'add_transporteur', 'transporteur', $id, ['nom' => $t['nom']]);
            respond(['success' => true, 'id' => $id]);
        }

    // ─── POST: supprimer transporteur ─────────────────────────
    case 'delete_transporteur':
        requireRole(['admin']);
        $id = (int)$input['id'];
        $pdo->prepare("DELETE FROM transporteurs WHERE id=?")->execute([$id]);
        auditLog($pdo, 'delete_transporteur', 'transporteur', $id);
        respond(['success' => true]);

    // ─── GET: livraisons ──────────────────────────────────────
    case 'get_livraisons':
        requireRole(['admin', 'stock']);
        $rows = $pdo->query(
            "SELECT l.*, t.nom as transporteur_nom FROM livraisons l
             LEFT JOIN transporteurs t ON t.id = l.transporteur_id
             ORDER BY l.created_at DESC"
        )->fetchAll();
        respond($rows);

    // ─── POST: update statut livraison ────────────────────────
    case 'update_livraison_statut':
        requireRole(['admin', 'stock', 'transporteur']);
        $pdo->prepare("UPDATE livraisons SET statut=?, notes=? WHERE id=?")
            ->execute([$input['statut'], $input['notes'] ?? '', (int)$input['id']]);
        auditLog($pdo, 'update_livraison', 'livraison', $input['id'], ['statut' => $input['statut']]);
        respond(['success' => true]);

    // ─── GET: livraisons du transporteur connecté ─────────────
    case 'get_mes_livraisons':
        requireRole(['transporteur', 'admin', 'stock']);
        $u = sessionUser();
        if ($u['role'] === 'transporteur') {
            $trans = $pdo->prepare("SELECT id FROM transporteurs WHERE user_id=?");
            $trans->execute([$u['id']]);
            $transData = $trans->fetch();
            if (!$transData) {
                respond(['error' => 'Aucun profil transporteur lié', 'not_linked' => true, 'livraisons' => []]);
            }
            $transId = $transData['id'];
            $stmt = $pdo->prepare(
                "SELECT l.*, t.nom as transporteur_nom FROM livraisons l
                 LEFT JOIN transporteurs t ON t.id = l.transporteur_id
                 WHERE l.transporteur_id = ? ORDER BY l.created_at DESC"
            );
            $stmt->execute([$transId]);
        } else {
            $stmt = $pdo->query(
                "SELECT l.*, t.nom as transporteur_nom FROM livraisons l
                 LEFT JOIN transporteurs t ON t.id = l.transporteur_id
                 ORDER BY l.created_at DESC"
            );
        }
        respond(['livraisons' => $stmt->fetchAll(), 'not_linked' => false]);

    // ─── GET: paiements ───────────────────────────────────────
    case 'get_paiements':
        requireRole(['admin', 'stock']);
        respond($pdo->query("SELECT * FROM paiements ORDER BY created_at DESC")->fetchAll());

    // ─── GET: solde par dentiste ──────────────────────────────
    case 'get_solde_doc':
        requireRole(['admin', 'stock']);
        $docId = (int)($_GET['docId'] ?? 0);
        $stmt  = $pdo->prepare("SELECT id, ttc, montant_paye, statut_paiement FROM invoices WHERE doc_id=?");
        $stmt->execute([$docId]);
        $invRows    = $stmt->fetchAll();
        $totalTtc   = array_sum(array_column($invRows, 'ttc'));
        $totalPaye  = array_sum(array_column($invRows, 'montant_paye'));
        respond(['total' => $totalTtc, 'paye' => $totalPaye, 'solde' => $totalTtc - $totalPaye, 'invoices' => $invRows]);

    // ─── POST: ajouter paiement ───────────────────────────────
    case 'add_paiement':
        requireRole(['admin', 'stock']);
        $invId   = $input['invoiceId'];
        $docId   = (int)$input['docId'];
        $montant = (float)$input['montant'];
        $date    = $input['date'] ?? date('Y-m-d');
        $mode    = in_array($input['mode'] ?? '', ['especes','cheque','virement','carte']) ? $input['mode'] : 'especes';
        $notes   = trim($input['notes'] ?? '');
        $u       = sessionUser();

        $pdo->prepare(
            "INSERT INTO paiements (invoice_id,doc_id,montant,date_paiement,mode,notes,created_by) VALUES (?,?,?,?,?,?,?)"
        )->execute([$invId, $docId, $montant, $date, $mode, $notes, $u['id']]);

        $inv = $pdo->prepare("SELECT ttc, montant_paye FROM invoices WHERE id=?");
        $inv->execute([$invId]);
        $invData   = $inv->fetch();
        $newPaye   = (float)$invData['montant_paye'] + $montant;
        $newStatut = $newPaye >= (float)$invData['ttc'] ? 'payee' : 'en_attente';
        $pdo->prepare("UPDATE invoices SET montant_paye=?, statut_paiement=? WHERE id=?")
            ->execute([$newPaye, $newStatut, $invId]);

        auditLog($pdo, 'add_paiement', 'invoice', $invId, ['montant' => $montant, 'mode' => $mode]);
        respond(['success' => true, 'newStatut' => $newStatut, 'newPaye' => $newPaye]);

    // ─── POST: bloquer/débloquer dentiste ─────────────────────
    case 'toggle_doctor_block':
        requireRole(['admin']);
        $docId  = (int)$input['docId'];
        $bloque = (int)$input['bloque'];
        $pdo->prepare("UPDATE doctors SET bloque=? WHERE id=?")->execute([$bloque, $docId]);
        auditLog($pdo, 'toggle_doctor_block', 'doctor', $docId, ['bloque' => $bloque]);
        respond(['success' => true]);

    // ─── GET: notifications ───────────────────────────────────
    case 'get_notifications':
        requireRole(['admin']);
        $rows = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 100")->fetchAll();
        respond($rows);

    // ─── GET: count notifications non lues ────────────────────
    case 'get_notif_count':
        requireRole(['admin']);
        $count = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE lu=0")->fetchColumn();
        respond(['count' => $count]);

    // ─── POST: marquer notification(s) lue(s) ─────────────────
    case 'mark_notif_read':
        requireRole(['admin']);
        if (!empty($input['all'])) {
            $pdo->exec("UPDATE notifications SET lu=1");
        } else {
            $pdo->prepare("UPDATE notifications SET lu=1 WHERE id=?")->execute([(int)$input['id']]);
        }
        respond(['success' => true]);

    // ─── GET: audit logs ──────────────────────────────────────
    case 'get_audit_logs':
        requireRole(['admin']);
        $limit  = min((int)($_GET['limit'] ?? $input['limit'] ?? 200), 500);
        $offset = (int)($_GET['offset'] ?? $input['offset'] ?? 0);
        $rows   = $pdo->query("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT $limit OFFSET $offset")->fetchAll();
        $total  = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();
        respond(['logs' => $rows, 'total' => $total]);

    // ─── GET: users transporteurs (pour liaison) ─────────────
    case 'get_transporteur_users':
        requireRole(['admin']);
        $rows = $pdo->query("SELECT id, username, name FROM users WHERE role='transporteur' ORDER BY name")->fetchAll();
        respond($rows);

    // ─── GET: inspecteurs (users avec role=inspecteur) ────────
    case 'get_inspecteurs':
        requireRole(['admin']);
        $rows = $pdo->query("SELECT id, username, name FROM users WHERE role='inspecteur' ORDER BY name")->fetchAll();
        respond($rows);

    // ─── GET: visites assignées ───────────────────────────────
    case 'get_visites':
        requireAuth();
        $u = sessionUser();
        if ($u['role'] === 'inspecteur') {
            $stmt = $pdo->prepare("SELECT * FROM visites_assignees WHERE inspecteur_id=? ORDER BY date_prevue DESC");
            $stmt->execute([$u['id']]);
        } else {
            $stmt = $pdo->query("SELECT * FROM visites_assignees ORDER BY date_prevue DESC");
        }
        respond($stmt->fetchAll());

    // ─── POST: sauvegarder visite assignée ────────────────────
    case 'save_visite':
        requireRole(['admin']);
        $u = sessionUser();
        $v = $input;
        if (!empty($v['id'])) {
            $pdo->prepare(
                "UPDATE visites_assignees SET inspecteur_id=?,inspecteur_nom=?,doc_id=?,doc_nom=?,date_prevue=?,notes_admin=? WHERE id=?"
            )->execute([$v['inspecteurId'], $v['inspecteurNom'], $v['docId'], $v['docNom'], $v['datePrevue'], $v['notes'] ?? '', (int)$v['id']]);
            respond(['success' => true, 'id' => (int)$v['id']]);
        } else {
            $pdo->prepare(
                "INSERT INTO visites_assignees (inspecteur_id,inspecteur_nom,doc_id,doc_nom,date_prevue,notes_admin,created_by) VALUES (?,?,?,?,?,?,?)"
            )->execute([$v['inspecteurId'], $v['inspecteurNom'], $v['docId'], $v['docNom'], $v['datePrevue'], $v['notes'] ?? '', $u['id']]);
            $id = (int)$pdo->lastInsertId();
            createNotification($pdo, 'visite_assignee', 'Nouvelle visite assignée',
                "Visite chez {$v['docNom']} le {$v['datePrevue']} assignée à {$v['inspecteurNom']}",
                ['inspecteur_id' => $v['inspecteurId'], 'doc_id' => $v['docId']]);
            respond(['success' => true, 'id' => $id]);
        }

    // ─── POST: supprimer visite ───────────────────────────────
    case 'delete_visite':
        requireRole(['admin']);
        $pdo->prepare("DELETE FROM visites_assignees WHERE id=?")->execute([(int)$input['id']]);
        respond(['success' => true]);

    // ─── POST: update statut visite ───────────────────────────
    case 'update_visite_statut':
        requireRole(['admin', 'inspecteur']);
        $pdo->prepare("UPDATE visites_assignees SET statut=?, rapport_id=? WHERE id=?")
            ->execute([$input['statut'], (int)($input['rapportId'] ?? 0), (int)$input['id']]);
        respond(['success' => true]);

    // ─── GET: devis ───────────────────────────────────────────
    case 'get_devis':
        requireRole(['admin', 'stock']);
        respond($pdo->query("SELECT * FROM devis ORDER BY created_at DESC")->fetchAll());

    // ─── POST: sauvegarder devis ──────────────────────────────
    case 'save_devis':
        requireRole(['admin', 'stock']);
        $d     = $input;
        $docId = (int)$d['docId'];
        $now   = new DateTime();
        if (!empty($d['id'])) {
            $pdo->prepare(
                "UPDATE devis SET doc_id=?,doc_name=?,doc_json=?,items_json=?,ht=?,tva=?,ttc=?,statut=? WHERE id=?"
            )->execute([$docId, $d['docName'], json_encode($d['doc'] ?? []), json_encode($d['items'] ?? []),
                (float)$d['ht'], (float)$d['tva'], (float)$d['ttc'], $d['statut'] ?? 'brouillon', $d['id']]);
            respond(['success' => true, 'id' => $d['id']]);
        } else {
            $counter = (int)$pdo->query("SELECT val FROM devis_counter WHERE id=1")->fetchColumn();
            $devId   = 'DEV-' . $counter;
            $pdo->exec("UPDATE devis_counter SET val=val+1 WHERE id=1");
            $pdo->prepare(
                "INSERT INTO devis (id,doc_id,doc_name,doc_json,items_json,ht,tva,ttc,statut,date_str,time_str) VALUES (?,?,?,?,?,?,?,?,?,?,?)"
            )->execute([$devId, $docId, $d['docName'], json_encode($d['doc'] ?? []), json_encode($d['items'] ?? []),
                (float)$d['ht'], (float)$d['tva'], (float)$d['ttc'], 'brouillon', $now->format('d/m/Y'), $now->format('H:i')]);
            auditLog($pdo, 'create_devis', 'devis', $devId, ['docName' => $d['docName'], 'ttc' => $d['ttc']]);
            respond(['success' => true, 'id' => $devId]);
        }

    // ─── POST: convertir devis en facture ─────────────────────
    case 'confirm_devis':
        requireRole(['admin', 'stock']);
        $devId     = $input['devisId'];
        $devStmt   = $pdo->prepare("SELECT * FROM devis WHERE id=?");
        $devStmt->execute([$devId]);
        $devisData = $devStmt->fetch();
        if (!$devisData) respond(['error' => 'Devis introuvable']);

        $counter = (int)$pdo->query("SELECT val FROM invoice_counter WHERE id=1")->fetchColumn();
        $invNum  = 'FAC-' . $counter;
        $pdo->exec("UPDATE invoice_counter SET val=val+1 WHERE id=1");
        $now = new DateTime();

        $pdo->prepare(
            "INSERT INTO invoices (id,doc_id,doc_name,doc_json,items_json,ht,tva,ttc,date_str,time_str) VALUES (?,?,?,?,?,?,?,?,?,?)"
        )->execute([$invNum, $devisData['doc_id'], $devisData['doc_name'], $devisData['doc_json'],
            $devisData['items_json'], $devisData['ht'], $devisData['tva'], $devisData['ttc'],
            $now->format('d/m/Y'), $now->format('H:i')]);

        $pdo->prepare("UPDATE devis SET statut='converti' WHERE id=?")->execute([$devId]);

        $items = json_decode($devisData['items_json'], true) ?? [];
        foreach ($items as $item) {
            if (!empty($item['id'])) {
                $pdo->prepare("UPDATE stock SET qty=qty-? WHERE prod_id=?")->execute([$item['qty'], $item['id']]);
            }
        }
        $histItems = array_map(fn($i) => ['name' => $i['name'], 'qty' => $i['qty']], $items);
        $pdo->prepare("INSERT INTO history (doc_id,doc_name,inv_id,items_json,total,time_str) VALUES (?,?,?,?,?,?)")
            ->execute([$devisData['doc_id'], $devisData['doc_name'], $invNum,
                json_encode($histItems, JSON_UNESCAPED_UNICODE), $devisData['ttc'],
                $now->format('d/m/Y') . ' ' . $now->format('H:i')]);

        auditLog($pdo, 'confirm_devis', 'devis', $devId, ['invoice' => $invNum]);
        respond(['success' => true, 'invoiceId' => $invNum]);

    // ─── GET: fournisseurs ────────────────────────────────────
    case 'get_fournisseurs':
        requireRole(['admin', 'stock']);
        respond($pdo->query("SELECT * FROM fournisseurs ORDER BY nom")->fetchAll());

    // ─── POST: sauvegarder fournisseur ────────────────────────
    case 'save_fournisseur':
        requireRole(['admin']);
        $f = $input;
        if (!empty($f['id'])) {
            $pdo->prepare("UPDATE fournisseurs SET nom=?,contact=?,tel=?,email=?,adresse=?,pays=? WHERE id=?")
                ->execute([$f['nom'], $f['contact']??'', $f['tel']??'', $f['email']??'', $f['adresse']??'', $f['pays']??'', (int)$f['id']]);
            respond(['success' => true, 'id' => (int)$f['id']]);
        } else {
            $pdo->prepare("INSERT INTO fournisseurs (nom,contact,tel,email,adresse,pays) VALUES (?,?,?,?,?,?)")
                ->execute([$f['nom'], $f['contact']??'', $f['tel']??'', $f['email']??'', $f['adresse']??'', $f['pays']??'']);
            respond(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
        }

    // ─── POST: supprimer fournisseur ──────────────────────────
    case 'delete_fournisseur':
        requireRole(['admin']);
        $pdo->prepare("DELETE FROM fournisseurs WHERE id=?")->execute([(int)$input['id']]);
        respond(['success' => true]);

    // ─── GET: achats ──────────────────────────────────────────
    case 'get_achats':
        requireRole(['admin', 'stock']);
        $rows = $pdo->query(
            "SELECT a.*, f.nom as fournisseur_nom_join, t.nom as transporteur_nom
             FROM achats a
             LEFT JOIN fournisseurs f ON f.id = a.fournisseur_id
             LEFT JOIN transporteurs t ON t.id = a.transporteur_id
             ORDER BY a.created_at DESC"
        )->fetchAll();
        respond($rows);

    // ─── POST: sauvegarder achat (bon de réception) ───────────
    case 'save_achat':
        requireRole(['admin', 'stock']);
        $a     = $input;
        $u     = sessionUser();
        // Normalize field names (supports both admin & stock-dashboard formats)
        $fournisseurId  = (int)($a['fournisseurId'] ?? 0);
        $fournisseurNom = $a['fournisseurNom'] ?? $a['fournisseur'] ?? '';
        $refBon         = $a['refBon']     ?? $a['ref_bon']   ?? '';
        $dateAchat      = $a['dateAchat']  ?? $a['date']      ?? date('Y-m-d');
        $transporteurId = (int)($a['transporteurId'] ?? 0);
        $statut         = $a['statut'] ?? 'recu';
        // Normalize items (supports prodId/qty and produit_id/quantite)
        $rawItems = $a['items'] ?? [];
        $items = array_map(function($it) {
            return [
                'prodId' => (int)($it['prodId'] ?? $it['produit_id'] ?? 0),
                'qty'    => (float)($it['qty'] ?? $it['quantite'] ?? 0),
                'prix'   => (float)($it['prix'] ?? $it['prix_unitaire'] ?? 0),
                'nom'    => $it['nom'] ?? $it['name'] ?? '',
            ];
        }, $rawItems);

        $pdo->prepare(
            "INSERT INTO achats (fournisseur_id,fournisseur_nom,ref_bon,items_json,total,statut,date_achat,transporteur_id,notes,created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        )->execute([
            $fournisseurId, $fournisseurNom, $refBon,
            json_encode($items, JSON_UNESCAPED_UNICODE),
            (float)($a['total'] ?? 0), $statut, $dateAchat, $transporteurId,
            $a['notes'] ?? '', $u['id']
        ]);
        $achatId = (int)$pdo->lastInsertId();

        // Mettre à jour le stock si statut = 'recu'
        if ($statut === 'recu') {
            foreach ($items as $item) {
                if (!empty($item['prodId']) && $item['qty'] > 0) {
                    $pdo->prepare(
                        "INSERT INTO stock (prod_id,qty) VALUES (?,?) ON DUPLICATE KEY UPDATE qty=qty+?"
                    )->execute([(int)$item['prodId'], (int)$item['qty'], (int)$item['qty']]);
                }
            }
        }

        // Créer enregistrement livraison si transporteur fourni
        if ($transporteurId > 0) {
            $pdo->prepare("INSERT INTO livraisons (type,ref_id,transporteur_id) VALUES ('reception',?,?)")
                ->execute(["ACH-$achatId", $transporteurId]);
        }

        auditLog($pdo, 'save_achat', 'achat', $achatId, ['total' => $a['total'] ?? 0, 'fournisseur' => $fournisseurNom]);
        respond(['success' => true, 'id' => $achatId]);

    // ─── GET: tableau de bord financier ───────────────────────
    case 'get_finance':
        requireRole(['admin', 'stock']);
        $totalVentes = (float)$pdo->query("SELECT COALESCE(SUM(ttc),0) FROM invoices")->fetchColumn();
        $totalPaye   = (float)$pdo->query("SELECT COALESCE(SUM(montant_paye),0) FROM invoices")->fetchColumn();
        $totalAchats = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM achats WHERE statut='recu'")->fetchColumn();
        $nbFactures  = (int)$pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
        $nbImpayees  = (int)$pdo->query("SELECT COUNT(*) FROM invoices WHERE statut_paiement != 'payee'")->fetchColumn();

        $monthly = $pdo->query(
            "SELECT DATE_FORMAT(created_at,'%Y-%m') as mois, SUM(ttc) as total, SUM(montant_paye) as paye
             FROM invoices
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
             GROUP BY DATE_FORMAT(created_at,'%Y-%m')
             ORDER BY mois"
        )->fetchAll();

        $topDocs = $pdo->query(
            "SELECT doc_name, SUM(ttc) as total FROM invoices GROUP BY doc_id, doc_name ORDER BY total DESC LIMIT 5"
        )->fetchAll();

        respond([
            'totalVentes' => $totalVentes,
            'totalPaye'   => $totalPaye,
            'totalImpaye' => $totalVentes - $totalPaye,
            'totalAchats' => $totalAchats,
            'benefice'    => $totalPaye - $totalAchats,
            'nbFactures'  => $nbFactures,
            'nbImpayees'  => $nbImpayees,
            'monthly'     => $monthly,
            'topDocs'     => $topDocs,
        ]);

    default:
        http_response_code(400);
        respond(['error' => 'Action inconnue: ' . $action]);
}
