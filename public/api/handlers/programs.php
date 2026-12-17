<?php
declare(strict_types=1);

function getTableColumns(PDO $pdo, string $table): array
{
    static $cache = [];
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    $cols = [];
    foreach ($pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll() as $row) {
        $cols[$row['Field']] = true;
    }
    return $cache[$table] = $cols;
}

function ensureCertificateColumns(PDO $pdo): array
{
    static $done = false;
    if (!$done) {
        $done = true;
        foreach ([
            "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS studentId VARCHAR(64) NULL",
            "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS issuer VARCHAR(150) NULL",
            "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS credentialId VARCHAR(120) NULL",
            "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS verificationCode VARCHAR(120) NULL",
            "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS adminRemarks TEXT NULL",
            "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS verifiedAt DATETIME NULL",
        ] as $sql) {
            try {
                $pdo->exec($sql);
            } catch (Throwable) {
            }
        }
    }
    return getTableColumns($pdo, 'certificates');
}

function formatProgramRow(array $row): array
{
    foreach (['tags', 'lessons'] as $j) {
        if (isset($row[$j]) && is_string($row[$j])) {
            $d = json_decode($row[$j], true);
            $row[$j] = is_array($d) ? $d : [];
        } elseif (!isset($row[$j])) {
            $row[$j] = [];
        }
    }
    foreach (['rewardPoints', 'viewsCount', 'avgCompletion'] as $i) {
        if (array_key_exists($i, $row)) {
            $row[$i] = (int)$row[$i];
        }
    }
    return $row;
}

function handleProgramCertNotifRoutes(string $method, string $path): bool
{
    $pdo = getDb();

    // --- PROGRAMS & COURSES ---
    if (preg_match('#^/api/(?:programs|courses)(?:/(.*))?$#', $path, $m)) {
        $sub = $m[1] ?? '';

        if ($sub === '' && $method === 'GET') {
            $status = $_GET['status'] ?? 'active';
            $studio = ($_GET['studio'] ?? '') === '1';
            $where = [];
            $params = [];
            if ($status !== 'all') {
                $where[] = 'status = ?';
                $params[] = $status;
            }
            if (!$studio) {
                $where[] = "(visibility = 'Public' OR visibility IS NULL)";
            }
            $sql = 'SELECT * FROM programs' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY createdAt DESC';
            $st = $pdo->prepare($sql);
            $st->execute($params);
            $rows = $st->fetchAll();

            $clickCounts = [];
            foreach ($pdo->query('SELECT programId, COUNT(*) AS cnt FROM program_clicks GROUP BY programId')->fetchAll() as $cc) {
                $clickCounts[$cc['programId']] = (int)$cc['cnt'];
            }

            $studentId = trim((string)($_GET['studentId'] ?? ''));
            if ($studentId === '') {
                $auth = currentAuth();
                if (($auth['role'] ?? '') === 'student') {
                    $studentId = (string)$auth['id'];
                }
            }
            $studentClicks = [];
            if ($studentId !== '') {
                $sc = $pdo->prepare('SELECT programId, MAX(clickedAt) AS clickedAt FROM program_clicks WHERE studentId = ? GROUP BY programId');
                $sc->execute([$studentId]);
                foreach ($sc->fetchAll() as $row) {
                    $studentClicks[$row['programId']] = $row['clickedAt'];
                }
            }

            $out = array_map(function ($row) use ($clickCounts, $studentClicks) {
                $formatted = formatProgramRow($row);
                $pid = $formatted['id'];
                $formatted['clickCount'] = $clickCounts[$pid] ?? 0;
                $formatted['studentClicked'] = array_key_exists($pid, $studentClicks);
                $formatted['studentClickedAt'] = $studentClicks[$pid] ?? null;
                return $formatted;
            }, $rows);
            jsonResponse($out);
        }

        if ($sub === '' && $method === 'POST') {
            $b = getJsonBody();
            $title = trim((string)($b['title'] ?? ''));
            $issuer = trim((string)($b['issuer'] ?? ''));
            $visibility = (string)($b['visibility'] ?? 'Public');
            $link = trim((string)($b['link'] ?? ''));
            if (!$link && $visibility === 'Draft') {
                $link = '#';
            }
            if (!$title || !$issuer || !$link) {
                jsonError('Title, issuer, and link are required.', 422);
            }
            $id = (string)($b['id'] ?? randomId('prg-'));
            $now = nowDt();
            $pdo->prepare('INSERT INTO programs (id, title, issuer, description, link, bannerImg, targetCourse, targetSemester, deadline, rewardPoints, status, visibility, restrictions, scheduledAt, tags, lessons, viewsCount, avgCompletion, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    $id, $title, $issuer, $b['description'] ?? null, $link, $b['bannerImg'] ?? null,
                    $b['targetCourse'] ?? 'All', $b['targetSemester'] ?? 'All', $b['deadline'] ?? '2026-12-31',
                    (int)($b['rewardPoints'] ?? 15), $b['status'] ?? 'active', $visibility,
                    $b['restrictions'] ?? 'None', $b['scheduledAt'] ?? null,
                    json_encode($b['tags'] ?? []), json_encode($b['lessons'] ?? []),
                    (int)($b['viewsCount'] ?? 0), (int)($b['avgCompletion'] ?? 0), $now, $now,
                ]);
            $st = $pdo->prepare('SELECT * FROM programs WHERE id = ?');
            $st->execute([$id]);
            jsonResponse(formatProgramRow($st->fetch()), 201);
        }

        if ($sub === 'all-clicks' && $method === 'GET') {
            $rows = $pdo->query('SELECT pc.*, p.title AS programTitle, s.course AS studentCourse, s.rollNo AS rollNo FROM program_clicks pc LEFT JOIN programs p ON p.id = pc.programId LEFT JOIN students s ON s.id = pc.studentId ORDER BY pc.clickedAt DESC LIMIT 500')->fetchAll();
            jsonResponse(['clicks' => $rows]);
        }

        if (preg_match('#^([^/]+)/click$#', $sub, $cm) && $method === 'POST') {
            $progId = urldecode($cm[1]);
            $b = getJsonBody();
            $studentId = (string)($b['studentId'] ?? '');
            $studentName = (string)($b['studentName'] ?? 'Student');
            $studentPhone = $b['studentPhone'] ?? null;
            if (!$studentId) {
                $st = $pdo->prepare('SELECT id, name, phone FROM students WHERE name = ? LIMIT 1');
                $st->execute([$studentName]);
                if ($s = $st->fetch()) {
                    $studentId = $s['id'];
                    $studentPhone = $s['phone'];
                }
            }
            $clickId = randomId('clk-');
            $pdo->prepare('INSERT INTO program_clicks (id, programId, studentId, studentName, studentPhone, clickedAt) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$clickId, $progId, $studentId, $studentName, $studentPhone, nowDt()]);
            $st = $pdo->prepare('SELECT * FROM program_clicks WHERE id = ?');
            $st->execute([$clickId]);
            $row = $st->fetch() ?: ['id' => $clickId, 'programId' => $progId, 'studentId' => $studentId];
            jsonResponse(['success' => true, 'click' => $row] + $row, 201);
        }

        if (preg_match('#^([^/]+)/clicks$#', $sub, $cm) && $method === 'GET') {
            $st = $pdo->prepare('SELECT * FROM program_clicks WHERE programId = ? ORDER BY clickedAt DESC');
            $st->execute([urldecode($cm[1])]);
            jsonResponse($st->fetchAll());
        }

        if ($sub !== '' && !str_contains($sub, '/')) {
            $id = urldecode($sub);
            $st = $pdo->prepare('SELECT * FROM programs WHERE id = ? LIMIT 1');
            $st->execute([$id]);
            $prog = $st->fetch();
            if (!$prog) {
                jsonError('Program not found.', 404);
            }
            if ($method === 'GET') {
                jsonResponse(formatProgramRow($prog));
            }
            if ($method === 'PUT') {
                $b = getJsonBody();
                $cols = ['title', 'issuer', 'description', 'link', 'bannerImg', 'targetCourse', 'targetSemester', 'deadline', 'rewardPoints', 'status', 'visibility', 'restrictions', 'scheduledAt', 'viewsCount', 'avgCompletion'];
                $sets = [];
                $vals = [];
                foreach ($cols as $col) {
                    if (array_key_exists($col, $b)) {
                        $sets[] = "`{$col}` = ?";
                        $vals[] = $b[$col];
                    }
                }
                foreach (['tags', 'lessons'] as $j) {
                    if (array_key_exists($j, $b)) {
                        $sets[] = "`{$j}` = ?";
                        $vals[] = is_string($b[$j]) ? $b[$j] : json_encode($b[$j]);
                    }
                }
                $sets[] = '`updatedAt` = ?';
                $vals[] = nowDt();
                $vals[] = $id;
                $pdo->prepare('UPDATE programs SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
                $st->execute([$id]);
                jsonResponse(formatProgramRow($st->fetch()));
            }
            if ($method === 'DELETE') {
                $pdo->prepare('DELETE FROM program_clicks WHERE programId = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM programs WHERE id = ?')->execute([$id]);
                jsonResponse(['success' => true]);
            }
        }
    }

    // --- CERTIFICATES ---
    if ($path === '/api/certificates' && $method === 'GET') {
        $cols = ensureCertificateColumns($pdo);
        $where = [];
        $params = [];
        if (!empty($_GET['status'])) {
            $where[] = 'status = ?';
            $params[] = $_GET['status'];
        }
        if (!empty($_GET['studentName'])) {
            $where[] = 'studentName = ?';
            $params[] = $_GET['studentName'];
        }
        if (!empty($_GET['studentId']) && isset($cols['studentId'])) {
            $where[] = 'studentId = ?';
            $params[] = $_GET['studentId'];
        }
        $sql = 'SELECT * FROM certificates' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY createdAt DESC';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        jsonResponse($st->fetchAll());
    }

    if ($path === '/api/certificates' && $method === 'POST') {
        $cols = ensureCertificateColumns($pdo);
        $b = getJsonBody();
        $programTitle = trim((string)($b['programTitle'] ?? ''));
        $studentName = trim((string)($b['studentName'] ?? ''));
        if (!$programTitle || !$studentName) {
            jsonError('Program title and student name are required.', 422);
        }
        $id = (string)($b['id'] ?? randomId('cert-'));
        $now = nowDt();
        $studentId = $b['studentId'] ?? null;
        if (!$studentId) {
            $sst = $pdo->prepare('SELECT id FROM students WHERE name = ? LIMIT 1');
            $sst->execute([$studentName]);
            $studentId = $sst->fetchColumn() ?: null;
        }
        $status = (string)($b['status'] ?? 'pending');
        $fields = ['id', 'programTitle', 'studentName', 'certificateImg', 'verifiedBy', 'status', 'createdAt'];
        $values = [$id, $programTitle, $studentName, $b['certificateImg'] ?? ($b['fileData'] ?? null), $b['verifiedBy'] ?? null, $status, $now];
        foreach ([
            'studentId' => $studentId,
            'issuer' => $b['issuer'] ?? 'Academic Partner',
            'credentialId' => $b['credentialId'] ?? null,
            'verificationCode' => $b['verificationCode'] ?? null,
        ] as $optCol => $optVal) {
            if (isset($cols[$optCol])) {
                $fields[] = $optCol;
                $values[] = $optVal;
            }
        }
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        $colList = implode(', ', array_map(fn($c) => "`{$c}`", $fields));
        $pdo->prepare("INSERT INTO certificates ({$colList}) VALUES ({$placeholders})")->execute($values);
        $st = $pdo->prepare('SELECT * FROM certificates WHERE id = ?');
        $st->execute([$id]);
        $certRow = $st->fetch();
        jsonResponse(['success' => true, 'certificate' => $certRow] + ($certRow ?: []), 201);
    }

    if (preg_match('#^/api/certificates/verify/([^/]+)$#', $path, $m) && $method === 'GET') {
        $certNo = urldecode($m[1]);
        $st = $pdo->prepare('SELECT id, programTitle, studentName, verifiedBy, status, createdAt FROM certificates WHERE id = ? LIMIT 1');
        $st->execute([$certNo]);
        $cert = $st->fetch();
        if (!$cert) {
            jsonError('Certificate number not found in Podar Pathways registry.', 404);
        }
        jsonResponse(['verified' => $cert['status'] === 'verified', 'valid' => $cert['status'] === 'verified', 'certificate' => $cert]);
    }

    if (preg_match('#^/api/certificates/([^/]+)/verify$#', $path, $m) && $method === 'PUT') {
        $cols = ensureCertificateColumns($pdo);
        $id = urldecode($m[1]);
        $b = getJsonBody();
        $status = (string)($b['status'] ?? 'verified');
        $verifiedBy = (string)($b['verifiedBy'] ?? 'Podar Administration');
        $verificationCode = $b['verificationCode'] ?? null;
        $adminRemarks = $b['adminRemarks'] ?? null;
        $st = $pdo->prepare('SELECT * FROM certificates WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $cert = $st->fetch();
        if (!$cert) {
            jsonError('Certificate not found.', 404);
        }
        $sets = ['status = ?', 'verifiedBy = ?'];
        $vals = [$status, $verifiedBy];
        if (isset($cols['verificationCode']) && $verificationCode !== null) {
            $sets[] = 'verificationCode = ?';
            $vals[] = $verificationCode;
        }
        if (isset($cols['adminRemarks']) && $adminRemarks !== null) {
            $sets[] = 'adminRemarks = ?';
            $vals[] = $adminRemarks;
        }
        if (isset($cols['verifiedAt'])) {
            $sets[] = 'verifiedAt = ?';
            $vals[] = $status === 'verified' ? nowDt() : null;
        }
        $vals[] = $id;
        $pdo->prepare('UPDATE certificates SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
        if ($status === 'verified' && $cert['status'] !== 'verified') {
            if (!empty($cert['studentId'])) {
                $pdo->prepare('UPDATE students SET certificates = certificates + 1, score = LEAST(100, score + 10) WHERE id = ?')
                    ->execute([$cert['studentId']]);
            } else {
                $pdo->prepare('UPDATE students SET certificates = certificates + 1, score = LEAST(100, score + 10) WHERE name = ?')
                    ->execute([$cert['studentName']]);
            }
        }
        $st->execute([$id]);
        jsonResponse($st->fetch());
    }

    if (preg_match('#^/api/certificates/([^/]+)$#', $path, $m) && $method === 'DELETE') {
        $id = urldecode($m[1]);
        $st = $pdo->prepare('SELECT * FROM certificates WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $cert = $st->fetch();
        if ($cert && $cert['status'] === 'verified') {
            if (!empty($cert['studentId'])) {
                $pdo->prepare('UPDATE students SET certificates = GREATEST(0, certificates - 1) WHERE id = ?')->execute([$cert['studentId']]);
            } else {
                $pdo->prepare('UPDATE students SET certificates = GREATEST(0, certificates - 1) WHERE name = ?')->execute([$cert['studentName']]);
            }
        }
        $pdo->prepare('DELETE FROM certificates WHERE id = ?')->execute([$id]);
        jsonResponse(['success' => true]);
    }

    // --- NOTIFICATIONS ---
    if ($path === '/api/notifications' && $method === 'GET') {
        $studentId = $_GET['studentId'] ?? null;
        if ($studentId) {
            $st = $pdo->prepare('SELECT * FROM notifications WHERE studentId = ? OR studentId = ? ORDER BY createdAt DESC LIMIT 100');
            $st->execute([$studentId, 'all']);
            jsonResponse($st->fetchAll());
        }
        jsonResponse($pdo->query('SELECT * FROM notifications ORDER BY createdAt DESC LIMIT 100')->fetchAll());
    }

    if ($path === '/api/notifications/read-all' && $method === 'PUT') {
        $b = getJsonBody();
        $studentId = $b['studentId'] ?? null;
        if ($studentId) {
            $pdo->prepare('UPDATE notifications SET isRead = 1 WHERE studentId = ? OR studentId = ?')->execute([$studentId, 'all']);
        } else {
            $pdo->exec('UPDATE notifications SET isRead = 1');
        }
        jsonResponse(['success' => true]);
    }

    if ($path === '/api/notifications/clear/read' && $method === 'DELETE') {
        $studentId = $_GET['studentId'] ?? null;
        if ($studentId) {
            $pdo->prepare('DELETE FROM notifications WHERE isRead = 1 AND studentId = ?')->execute([$studentId]);
        } else {
            $pdo->exec('DELETE FROM notifications WHERE isRead = 1');
        }
        jsonResponse(['success' => true]);
    }

    if (preg_match('#^/api/notifications/([^/]+)/read$#', $path, $m) && $method === 'PUT') {
        $pdo->prepare('UPDATE notifications SET isRead = 1 WHERE id = ?')->execute([urldecode($m[1])]);
        jsonResponse(['success' => true]);
    }

    if (preg_match('#^/api/notifications/([^/]+)$#', $path, $m) && $method === 'DELETE') {
        $pdo->prepare('DELETE FROM notifications WHERE id = ?')->execute([urldecode($m[1])]);
        jsonResponse(['success' => true]);
    }

    return false;
}
