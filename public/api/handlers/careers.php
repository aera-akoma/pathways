<?php
declare(strict_types=1);

function ensureCareerTables(PDO $pdo): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $ensured = true;

    $pdo->exec("CREATE TABLE IF NOT EXISTS opportunities (
        id VARCHAR(64) PRIMARY KEY,
        organizer VARCHAR(200) NOT NULL,
        title VARCHAR(255) NOT NULL,
        category VARCHAR(80) DEFAULT 'hackathon',
        prize VARCHAR(150) DEFAULT 'Merit Certificate & Awards',
        deadline VARCHAR(80) DEFAULT 'TBA',
        mode VARCHAR(120) DEFAULT 'Campus (Hybrid)',
        team VARCHAR(120) DEFAULT '1–4 Members',
        summary TEXT NULL,
        image LONGTEXT NULL,
        visibility VARCHAR(30) DEFAULT 'Public',
        scheduledAt VARCHAR(64) NULL,
        status VARCHAR(60) DEFAULT 'Registration Active',
        createdAt DATETIME NOT NULL,
        updatedAt DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS internships (
        id VARCHAR(64) PRIMARY KEY,
        company VARCHAR(200) NOT NULL,
        role VARCHAR(255) NOT NULL,
        stipend VARCHAR(120) DEFAULT '₹20,000 / month',
        duration VARCHAR(80) DEFAULT '3 Months',
        location VARCHAR(150) DEFAULT 'Remote',
        skills TEXT NULL,
        about TEXT NULL,
        image LONGTEXT NULL,
        visibility VARCHAR(30) DEFAULT 'Public',
        scheduledAt VARCHAR(64) NULL,
        status VARCHAR(60) DEFAULT 'Registration Active',
        createdAt DATETIME NOT NULL,
        updatedAt DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS placements (
        id VARCHAR(64) PRIMARY KEY,
        company VARCHAR(200) NOT NULL,
        role VARCHAR(255) NOT NULL,
        package VARCHAR(120) DEFAULT 'As per norms',
        date VARCHAR(80) DEFAULT 'TBA',
        eligibility VARCHAR(255) DEFAULT 'All eligible students',
        location VARCHAR(150) DEFAULT 'On-Campus',
        about TEXT NULL,
        image LONGTEXT NULL,
        visibility VARCHAR(30) DEFAULT 'Public',
        scheduledAt VARCHAR(64) NULL,
        status VARCHAR(60) DEFAULT 'Registration Active',
        createdAt DATETIME NOT NULL,
        updatedAt DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS career_applications (
        id VARCHAR(64) PRIMARY KEY,
        kind VARCHAR(30) NOT NULL,
        itemId VARCHAR(64) NOT NULL,
        studentId VARCHAR(64) NOT NULL,
        createdAt DATETIME NOT NULL,
        UNIQUE KEY uniq_career_app (kind, itemId, studentId)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Seed starter opportunities, internships, and placements only once per database.
    try {
        $chk = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
        $chk->execute(['career_seeded_v1']);
        if (!$chk->fetchColumn()) {
            $now = nowDt();
            if ((int)$pdo->query('SELECT COUNT(*) FROM opportunities')->fetchColumn() === 0) {
                $ins = $pdo->prepare('INSERT IGNORE INTO opportunities (id, organizer, title, category, prize, deadline, mode, team, summary, visibility, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $ins->execute(['opp-1', 'Ministry of Education & AICTE', 'Smart India Hackathon (SIH 2026)', 'hackathon', '₹1,00,000 / Team', '18 Nov 2026', 'Campus (Hybrid)', '1–6 Members', 'Nationwide hackathon addressing technology challenges from ministries and leading industries.', 'Public', 'Registration Active', $now, $now]);
                $ins->execute(['opp-2', 'Podar Incubation Cell', 'Podar Innovation Sandbox 2026', 'competition', '₹2,50,000 Seed Grant', '10 Dec 2026', 'Podar Auditorium', '1–4 Members', 'Pitch practical student venture ideas to institutional investors and industry founders.', 'Public', 'Registration Active', $now, $now]);
                $ins->execute(['opp-3', 'Google Developer Clubs', 'Google Solution Challenge 2026', 'hackathon', '$4,000 + Google Mentorship', '25 Jan 2027', 'Online (Global)', '1–4 Members', 'Engineer technical software solutions addressing UN Sustainable Development Goals.', 'Public', 'Registration Active', $now, $now]);
                $ins->execute(['opp-4', 'Open Tech India', 'Open Source Engineering Fellowship', 'fellowship', '₹35,000 / month', '20 Nov 2026', 'Remote', 'Individual', '6-month mentored engineering fellowship contributing to high-impact production open source.', 'Public', 'Registration Active', $now, $now]);
            }
            if ((int)$pdo->query('SELECT COUNT(*) FROM internships')->fetchColumn() === 0) {
                $ins = $pdo->prepare('INSERT IGNORE INTO internships (id, company, role, stipend, duration, location, skills, about, visibility, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $ins->execute(['int-1', 'Razorpay Software', 'Frontend Engineering Intern', '₹25,000 / mo', '3 Months', 'Remote', json_encode(['React', 'TypeScript', 'Tailwind']), 'Build user-facing payment checkout interfaces and responsive dashboards.', 'Public', 'Registration Active', $now, $now]);
                $ins->execute(['int-2', 'DataWave Analytics', 'Data Science & BI Intern', '₹22,000 / mo', '6 Months', 'Mumbai (BKC)', json_encode(['Python', 'SQL', 'Pandas']), 'Process academic datasets, construct regression models and visual executive dashboards.', 'Public', 'Registration Active', $now, $now]);
                $ins->execute(['int-3', 'CloudScale Infrastructure', 'DevOps & Systems Intern', '₹30,000 / mo', '4 Months', 'Pune', json_encode(['Linux', 'Docker', 'AWS']), 'Maintain Kubernetes clusters and automated CI/CD deployment pipelines.', 'Public', 'Registration Active', $now, $now]);
                $ins->execute(['int-4', 'Barclays Global Service Centre', 'Technology Operations Intern', '₹35,000 / mo', '6 Months', 'Mumbai', json_encode(['Java', 'SQL', 'QA Automation']), 'Structured banking software internship covering algorithmic reconciliation test suites.', 'Public', 'Registration Active', $now, $now]);
            }
            if ((int)$pdo->query('SELECT COUNT(*) FROM placements')->fetchColumn() === 0) {
                $ins = $pdo->prepare('INSERT IGNORE INTO placements (id, company, role, package, date, eligibility, location, about, visibility, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $ins->execute(['dr-1', 'Tata Consultancy Services', 'Digital & Ninja Developer', '₹4.50 – ₹9.00 LPA', '15 Nov 2026', 'BCA / BSc IT / MCA (Min 60% with no backlogs)', 'Podar Campus', 'Campus recruitment drive.', 'Public', 'Registration Active', $now, $now]);
                $ins->execute(['dr-2', 'Infosys Limited', 'Specialist Programmer & Systems Engineer', '₹4.00 – ₹9.50 LPA', '22 Nov 2026', 'Final Year Students (Min 65% aggregate)', 'Virtual + Campus', 'Campus recruitment drive.', 'Public', 'Registration Active', $now, $now]);
                $ins->execute(['dr-3', 'Deloitte USI', 'Technology Advisory Analyst', '₹7.60 LPA', '28 Nov 2026', 'Min 65% aggregate throughout graduation', 'Podar Auditorium', 'Campus recruitment drive.', 'Public', 'Registration Active', $now, $now]);
                $ins->execute(['dr-4', 'Barclays Global Service Centre', 'Technology Associate', '₹11.50 – ₹14.00 LPA', '12 Dec 2026', 'Min 70% or 7.5 CGPA; strong OOP skills', 'Virtual + On-Site', 'Campus recruitment drive.', 'Public', 'Registration Active', $now, $now]);
            }
            $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')
                ->execute(['career_seeded_v1', '1']);
        }
    } catch (Throwable) {
    }
}

function formatCareerRow(string $kind, array $row): array
{
    if ($kind === 'internships') {
        $rawSkills = $row['skills'] ?? '';
        if (is_string($rawSkills)) {
            $decoded = json_decode($rawSkills, true);
            if (is_array($decoded)) {
                $row['skills'] = $decoded;
            } else {
                $row['skills'] = array_values(array_filter(array_map('trim', explode(',', $rawSkills))));
            }
        } elseif (!is_array($rawSkills)) {
            $row['skills'] = [];
        }
    }
    return $row;
}

function handleCareerRoutes(string $method, string $path): bool
{
    $pdo = getDb();

    if ($path === '/api/career-applications') {
        ensureCareerTables($pdo);
        if ($method === 'GET') {
            $studentId = trim((string)($_GET['studentId'] ?? ''));
            if (!$studentId) {
                $auth = currentAuth();
                $studentId = ($auth['role'] ?? '') === 'student' ? (string)$auth['id'] : '';
            }
            if (!$studentId) {
                jsonResponse(['opportunities' => [], 'internships' => [], 'placements' => []]);
            }
            $st = $pdo->prepare('SELECT kind, itemId FROM career_applications WHERE studentId = ?');
            $st->execute([$studentId]);
            $out = ['opportunities' => [], 'internships' => [], 'placements' => []];
            foreach ($st->fetchAll() as $r) {
                if (isset($out[$r['kind']])) {
                    $out[$r['kind']][] = $r['itemId'];
                }
            }
            jsonResponse($out);
        }

        if ($method === 'POST') {
            $b = getJsonBody();
            $kind = (string)($b['kind'] ?? '');
            $itemId = trim((string)($b['itemId'] ?? ''));
            $studentId = trim((string)($b['studentId'] ?? ''));
            if (!in_array($kind, ['opportunities', 'internships', 'placements'], true) || !$itemId || !$studentId) {
                jsonError('Valid kind, itemId, and studentId are required.', 422);
            }
            $st = $pdo->prepare('INSERT IGNORE INTO career_applications (id, kind, itemId, studentId, createdAt) VALUES (?, ?, ?, ?, ?)');
            $st->execute([randomId('app-'), $kind, $itemId, $studentId, nowDt()]);
            if ($st->rowCount() > 0) {
                $pdo->prepare('UPDATE students SET applications = applications + 1 WHERE id = ?')->execute([$studentId]);
            }
            jsonResponse(['success' => true, 'kind' => $kind, 'itemId' => $itemId], 201);
        }
    }

    if (!preg_match('#^/api/(opportunities|internships|placements)(?:/([^/]+))?$#', $path, $m)) {
        return false;
    }

    ensureCareerTables($pdo);
    $kind = $m[1];
    $id = isset($m[2]) ? urldecode($m[2]) : null;

    if ($id === null) {
        if ($method === 'GET') {
            $studio = ($_GET['studio'] ?? '') === '1';
            $sql = "SELECT * FROM `{$kind}`" . ($studio ? '' : " WHERE (visibility = 'Public' OR visibility IS NULL)") . ' ORDER BY createdAt DESC';
            $rows = $pdo->query($sql)->fetchAll();
            jsonResponse(array_map(fn($r) => formatCareerRow($kind, $r), $rows));
        }

        if ($method === 'POST') {
            $b = getJsonBody();
            $now = nowDt();
            $visibility = (string)($b['visibility'] ?? 'Public');
            $scheduledAt = $visibility === 'Scheduled' ? ($b['scheduledAt'] ?? null) : null;

            if ($kind === 'opportunities') {
                $organizer = trim((string)($b['organizer'] ?? ''));
                $title = trim((string)($b['title'] ?? ''));
                if (!$organizer || !$title) {
                    jsonError('Organizer and title are required.', 422);
                }
                $newId = (string)($b['id'] ?? randomId('opp-'));
                $pdo->prepare('INSERT INTO opportunities (id, organizer, title, category, prize, deadline, mode, team, summary, image, visibility, scheduledAt, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([
                        $newId, $organizer, $title, $b['category'] ?? 'hackathon',
                        $b['prize'] ?? 'Merit Certificate & Awards', $b['deadline'] ?? 'TBA',
                        $b['mode'] ?? 'Campus (Hybrid)', $b['team'] ?? '1–4 Members',
                        $b['summary'] ?? '', $b['image'] ?? '', $visibility, $scheduledAt,
                        $b['status'] ?? 'Registration Active', $now, $now,
                    ]);
            } elseif ($kind === 'internships') {
                $company = trim((string)($b['company'] ?? ''));
                $role = trim((string)($b['role'] ?? ''));
                if (!$company || !$role) {
                    jsonError('Company and role are required.', 422);
                }
                $newId = (string)($b['id'] ?? randomId('int-'));
                $skills = is_array($b['skills'] ?? null)
                    ? json_encode(array_values($b['skills']))
                    : json_encode(array_values(array_filter(array_map('trim', explode(',', (string)($b['skills'] ?? ''))))));
                $pdo->prepare('INSERT INTO internships (id, company, role, stipend, duration, location, skills, about, image, visibility, scheduledAt, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([
                        $newId, $company, $role, $b['stipend'] ?? '₹20,000 / month',
                        $b['duration'] ?? '3 Months', $b['location'] ?? 'Remote',
                        $skills, $b['about'] ?? '', $b['image'] ?? '', $visibility, $scheduledAt,
                        $b['status'] ?? 'Registration Active', $now, $now,
                    ]);
            } else {
                $company = trim((string)($b['company'] ?? ''));
                $role = trim((string)($b['role'] ?? ''));
                if (!$company || !$role) {
                    jsonError('Company and role are required.', 422);
                }
                $newId = (string)($b['id'] ?? randomId('dr-'));
                $pdo->prepare('INSERT INTO placements (id, company, role, package, date, eligibility, location, about, image, visibility, scheduledAt, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([
                        $newId, $company, $role, $b['package'] ?? 'As per norms',
                        $b['date'] ?? 'TBA', $b['eligibility'] ?? 'All eligible students',
                        $b['location'] ?? 'On-Campus', $b['about'] ?? '', $b['image'] ?? '',
                        $visibility, $scheduledAt, $b['status'] ?? 'Registration Active', $now, $now,
                    ]);
            }

            $st = $pdo->prepare("SELECT * FROM `{$kind}` WHERE id = ?");
            $st->execute([$newId]);
            jsonResponse(formatCareerRow($kind, $st->fetch()), 201);
        }

        return false;
    }

    $st = $pdo->prepare("SELECT * FROM `{$kind}` WHERE id = ? LIMIT 1");
    $st->execute([$id]);
    $existing = $st->fetch();
    if (!$existing) {
        jsonError('Record not found.', 404);
    }

    if ($method === 'GET') {
        jsonResponse(formatCareerRow($kind, $existing));
    }

    if ($method === 'PUT') {
        $b = getJsonBody();
        $colsByKind = [
            'opportunities' => ['organizer', 'title', 'category', 'prize', 'deadline', 'mode', 'team', 'summary', 'image', 'visibility', 'scheduledAt', 'status'],
            'internships' => ['company', 'role', 'stipend', 'duration', 'location', 'skills', 'about', 'image', 'visibility', 'scheduledAt', 'status'],
            'placements' => ['company', 'role', 'package', 'date', 'eligibility', 'location', 'about', 'image', 'visibility', 'scheduledAt', 'status'],
        ];
        $sets = [];
        $vals = [];
        foreach ($colsByKind[$kind] as $col) {
            if (array_key_exists($col, $b)) {
                $sets[] = "`{$col}` = ?";
                if ($col === 'skills') {
                    $vals[] = is_array($b[$col])
                        ? json_encode(array_values($b[$col]))
                        : json_encode(array_values(array_filter(array_map('trim', explode(',', (string)$b[$col])))));
                } else {
                    $vals[] = $b[$col];
                }
            }
        }
        $sets[] = '`updatedAt` = ?';
        $vals[] = nowDt();
        $vals[] = $id;
        $pdo->prepare("UPDATE `{$kind}` SET " . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
        $st->execute([$id]);
        jsonResponse(formatCareerRow($kind, $st->fetch()));
    }

    if ($method === 'DELETE') {
        $pdo->prepare('DELETE FROM career_applications WHERE kind = ? AND itemId = ?')->execute([$kind, $id]);
        $pdo->prepare("DELETE FROM `{$kind}` WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true, 'id' => $id]);
    }

    return false;
}
