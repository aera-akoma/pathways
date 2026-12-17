<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}

require_once dirname(__DIR__) . '/public/api/bootstrap.php';
require_once dirname(__DIR__) . '/public/api/handlers/careers.php';

$host = envVal('DB_HOST', '127.0.0.1');
$port = envVal('DB_PORT', '3306');
$db   = envVal('DB_DATABASE', 'podar_pathways');
$user = envVal('DB_USERNAME', 'root');
$pass = envVal('DB_PASSWORD', '');

$rootPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "Database `{$db}` ready.\n";

$pdo = getDb();

$pdo->exec("CREATE TABLE IF NOT EXISTS students (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    fathersName VARCHAR(150) NULL,
    phone VARCHAR(20) NULL,
    course VARCHAR(100) NOT NULL DEFAULT 'BCA',
    semester VARCHAR(20) NOT NULL DEFAULT 'I',
    section VARCHAR(30) NULL,
    email VARCHAR(150) NOT NULL,
    passwordHash VARCHAR(255) NULL,
    salt VARCHAR(64) NULL,
    linkedin VARCHAR(255) NULL,
    github VARCHAR(255) NULL,
    skills TEXT NULL,
    goal VARCHAR(255) NULL,
    score INT NOT NULL DEFAULT 0,
    completion INT NOT NULL DEFAULT 28,
    applications INT NOT NULL DEFAULT 0,
    projects INT NOT NULL DEFAULT 0,
    certificates INT NOT NULL DEFAULT 0,
    avatar MEDIUMTEXT NULL,
    bio TEXT NULL,
    portfolio VARCHAR(255) NULL,
    gender VARCHAR(20) NULL,
    houseNo VARCHAR(255) NULL,
    district VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    pinCode VARCHAR(10) NULL,
    dob DATE NULL,
    profileCompletedAt DATETIME NULL,
    rollNo VARCHAR(50) NULL,
    graduationYear VARCHAR(20) NULL,
    jobType VARCHAR(100) NULL,
    city VARCHAR(100) NULL,
    address TEXT NULL,
    softSkills TEXT NULL,
    resumeUrl TEXT NULL,
    addedByAdmin TINYINT(1) NOT NULL DEFAULT 1,
    isRegistered TINYINT(1) NOT NULL DEFAULT 0,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    createdAt DATETIME NOT NULL,
    updatedAt DATETIME NOT NULL,
    UNIQUE KEY uniq_student_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS admins (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(150) NOT NULL,
    passwordHash VARCHAR(255) NOT NULL,
    salt VARCHAR(64) NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'Admin',
    department VARCHAR(100) NULL,
    permissions TEXT NULL,
    avatar MEDIUMTEXT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    createdAt DATETIME NOT NULL,
    updatedAt DATETIME NOT NULL,
    UNIQUE KEY uniq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS email_otps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    code VARCHAR(10) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'student',
    purpose VARCHAR(50) NOT NULL,
    payload TEXT NULL,
    createdAt BIGINT NOT NULL,
    expiresAt BIGINT NOT NULL,
    isUsed TINYINT(1) NOT NULL DEFAULT 0,
    attempts INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS certificates (
    id VARCHAR(64) PRIMARY KEY,
    studentId VARCHAR(64) NULL,
    programTitle VARCHAR(255) NOT NULL,
    studentName VARCHAR(150) NOT NULL,
    certificateImg LONGTEXT NULL,
    issuer VARCHAR(150) NULL,
    credentialId VARCHAR(120) NULL,
    verificationCode VARCHAR(120) NULL,
    verifiedBy VARCHAR(150) NULL,
    adminRemarks TEXT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'pending',
    verifiedAt DATETIME NULL,
    createdAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Ensure extra columns exist if upgrading an older schema
foreach ([
    "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS studentId VARCHAR(64) NULL",
    "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS issuer VARCHAR(150) NULL",
    "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS credentialId VARCHAR(120) NULL",
    "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS verificationCode VARCHAR(120) NULL",
    "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS adminRemarks TEXT NULL",
    "ALTER TABLE certificates ADD COLUMN IF NOT EXISTS verifiedAt DATETIME NULL",
] as $sql) {
    try { $pdo->exec($sql); } catch (Throwable) {}
}

$pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
    id VARCHAR(64) PRIMARY KEY,
    studentId VARCHAR(64) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'info',
    programId VARCHAR(64) NULL,
    isRead TINYINT(1) NOT NULL DEFAULT 0,
    createdAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS programs (
    id VARCHAR(64) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    issuer VARCHAR(150) NOT NULL,
    description TEXT NULL,
    link VARCHAR(500) NOT NULL,
    bannerImg LONGTEXT NULL,
    targetCourse VARCHAR(100) NOT NULL DEFAULT 'All',
    targetSemester VARCHAR(20) NOT NULL DEFAULT 'All',
    deadline VARCHAR(50) NOT NULL DEFAULT '2026-12-31',
    rewardPoints INT NOT NULL DEFAULT 15,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    visibility VARCHAR(30) NOT NULL DEFAULT 'Public',
    restrictions VARCHAR(100) NOT NULL DEFAULT 'None',
    scheduledAt VARCHAR(64) NULL,
    tags TEXT NULL,
    lessons LONGTEXT NULL,
    viewsCount INT NOT NULL DEFAULT 0,
    avgCompletion INT NOT NULL DEFAULT 0,
    createdAt DATETIME NOT NULL,
    updatedAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

foreach ([
    "ALTER TABLE programs ADD COLUMN IF NOT EXISTS visibility VARCHAR(30) NOT NULL DEFAULT 'Public'",
    "ALTER TABLE programs ADD COLUMN IF NOT EXISTS restrictions VARCHAR(100) NOT NULL DEFAULT 'None'",
    "ALTER TABLE programs ADD COLUMN IF NOT EXISTS scheduledAt VARCHAR(64) NULL",
    "ALTER TABLE programs ADD COLUMN IF NOT EXISTS tags TEXT NULL",
    "ALTER TABLE programs ADD COLUMN IF NOT EXISTS lessons LONGTEXT NULL",
    "ALTER TABLE programs ADD COLUMN IF NOT EXISTS viewsCount INT NOT NULL DEFAULT 0",
    "ALTER TABLE programs ADD COLUMN IF NOT EXISTS avgCompletion INT NOT NULL DEFAULT 0",
] as $sql) {
    try { $pdo->exec($sql); } catch (Throwable) {}
}

$pdo->exec("CREATE TABLE IF NOT EXISTS program_clicks (
    id VARCHAR(64) PRIMARY KEY,
    programId VARCHAR(64) NOT NULL,
    studentId VARCHAR(64) NOT NULL,
    studentName VARCHAR(150) NOT NULL,
    studentPhone VARCHAR(20) NULL,
    clickedAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS project_categories (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    icon VARCHAR(50) NOT NULL DEFAULT 'Code',
    color VARCHAR(30) NOT NULL DEFAULT '#0d9488',
    orderIndex INT NOT NULL DEFAULT 0,
    createdAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS project_posts (
    id VARCHAR(64) PRIMARY KEY,
    studentId VARCHAR(64) NOT NULL,
    studentName VARCHAR(150) NOT NULL,
    studentAvatar MEDIUMTEXT NULL,
    studentCourse VARCHAR(100) NULL,
    studentSemester VARCHAR(20) NULL,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT NOT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'Web Development',
    demoUrl VARCHAR(500) NULL,
    githubUrl VARCHAR(500) NULL,
    youtubeUrl VARCHAR(500) NULL,
    tags TEXT NULL,
    likesCount INT NOT NULL DEFAULT 0,
    commentsCount INT NOT NULL DEFAULT 0,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    createdAt DATETIME NOT NULL,
    updatedAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS project_images (
    id VARCHAR(64) PRIMARY KEY,
    postId VARCHAR(64) NOT NULL,
    imageUrl LONGTEXT NOT NULL,
    caption VARCHAR(255) NULL,
    orderIndex INT NOT NULL DEFAULT 0,
    createdAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS project_likes (
    id VARCHAR(64) PRIMARY KEY,
    postId VARCHAR(64) NOT NULL,
    studentId VARCHAR(64) NOT NULL,
    createdAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS project_comments (
    id VARCHAR(64) PRIMARY KEY,
    postId VARCHAR(64) NOT NULL,
    parentId VARCHAR(64) NULL,
    studentId VARCHAR(64) NOT NULL,
    studentName VARCHAR(150) NOT NULL,
    studentAvatar MEDIUMTEXT NULL,
    content TEXT NOT NULL,
    createdAt DATETIME NOT NULL,
    updatedAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS project_bookmarks (
    id VARCHAR(64) PRIMARY KEY,
    postId VARCHAR(64) NOT NULL,
    studentId VARCHAR(64) NOT NULL,
    createdAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS project_reports (
    id VARCHAR(64) PRIMARY KEY,
    postId VARCHAR(64) NOT NULL,
    reporterId VARCHAR(64) NOT NULL,
    reporterName VARCHAR(150) NOT NULL,
    reason VARCHAR(255) NOT NULL,
    details TEXT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    createdAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS project_notifications (
    id VARCHAR(64) PRIMARY KEY,
    studentId VARCHAR(64) NOT NULL,
    actorId VARCHAR(64) NOT NULL,
    actorName VARCHAR(150) NOT NULL,
    actorAvatar MEDIUMTEXT NULL,
    postId VARCHAR(64) NOT NULL,
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    isRead TINYINT(1) NOT NULL DEFAULT 0,
    createdAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS tests (
    id VARCHAR(64) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'Technical',
    description TEXT NULL,
    targetCourse VARCHAR(100) NOT NULL DEFAULT 'All',
    targetSemester VARCHAR(20) NOT NULL DEFAULT 'All',
    durationMinutes INT NOT NULL DEFAULT 20,
    totalMarks INT NOT NULL DEFAULT 100,
    passingMarks INT NOT NULL DEFAULT 40,
    rewardPoints INT NOT NULL DEFAULT 15,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    questions LONGTEXT NULL,
    createdAt DATETIME NOT NULL,
    updatedAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS test_submissions (
    id VARCHAR(64) PRIMARY KEY,
    testId VARCHAR(64) NOT NULL,
    testTitle VARCHAR(255) NOT NULL,
    studentId VARCHAR(64) NOT NULL,
    studentName VARCHAR(150) NOT NULL,
    studentPhone VARCHAR(20) NULL,
    studentCourse VARCHAR(100) NULL,
    studentSemester VARCHAR(20) NULL,
    score INT NOT NULL DEFAULT 0,
    totalMarks INT NOT NULL DEFAULT 100,
    percentage INT NOT NULL DEFAULT 0,
    status VARCHAR(50) NOT NULL DEFAULT 'completed',
    timeSpentSeconds INT NOT NULL DEFAULT 0,
    answers LONGTEXT NULL,
    adminRemarks TEXT NULL,
    submittedAt DATETIME NOT NULL,
    checkedAt DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS schedules (
    id VARCHAR(64) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'Lecture',
    date VARCHAR(50) NOT NULL,
    startTime VARCHAR(20) NULL,
    endTime VARCHAR(20) NULL,
    location VARCHAR(255) NULL,
    meetLink VARCHAR(500) NULL,
    targetCourse VARCHAR(100) NOT NULL DEFAULT 'All',
    targetSemester VARCHAR(20) NOT NULL DEFAULT 'All',
    instructor VARCHAR(150) NULL,
    description TEXT NULL,
    isMandatory TINYINT(1) NOT NULL DEFAULT 0,
    createdBy VARCHAR(100) NULL,
    createdAt DATETIME NOT NULL,
    updatedAt DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
    id VARCHAR(64) PRIMARY KEY,
    scheduleId VARCHAR(64) NOT NULL,
    studentId VARCHAR(64) NOT NULL,
    studentName VARCHAR(150) NULL,
    course VARCHAR(100) NULL,
    semester VARCHAR(20) NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Present',
    markedAt DATETIME NOT NULL,
    markedBy VARCHAR(100) NULL,
    remarks TEXT NULL,
    UNIQUE KEY uniq_sched_student (scheduleId, studentId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

ensureCareerTables($pdo);

$now = nowDt();
$adminPass = password_hash('Admin@123', PASSWORD_BCRYPT, ['cost' => 12]);
$studentPass = password_hash('Student@123', PASSWORD_BCRYPT, ['cost' => 12]);
$fullPerms = json_encode(['all', 'manage_students', 'manage_courses', 'manage_certificates', 'manage_opportunities', 'manage_internships', 'manage_placements', 'manage_admins']);

// 1. Seed 2 Demo Admins
$admStmt = $pdo->prepare('INSERT INTO admins (id, name, phone, email, passwordHash, role, department, permissions, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), passwordHash=VALUES(passwordHash), permissions=VALUES(permissions), status=VALUES(status), updatedAt=VALUES(updatedAt)');
$admStmt->execute(['admin-demo-1', 'Demo Admin One', '9000000001', 'admin1@podar.edu', $adminPass, 'Super Admin', 'Executive Governance Desk', $fullPerms, 'active', $now, $now]);
$admStmt->execute(['admin-demo-2', 'Demo Admin Two', '9000000002', 'admin2@podar.edu', $adminPass, 'Placement Officer', 'Career & Placement Cell', $fullPerms, 'active', $now, $now]);

// 2. Seed 2 Demo Students
$stdStmt = $pdo->prepare('INSERT INTO students (id, name, fathersName, phone, course, semester, email, passwordHash, skills, goal, score, completion, applications, projects, certificates, rollNo, graduationYear, city, addedByAdmin, isRegistered, status, profileCompletedAt, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), passwordHash=VALUES(passwordHash), isRegistered=1, status=VALUES(status), profileCompletedAt=VALUES(profileCompletedAt), updatedAt=VALUES(updatedAt)');
$stdStmt->execute(['std-demo-1', 'Aarav Sharma', 'Rajesh Sharma', '9876543210', 'BCA', 'V', 'student1@podar.edu', $studentPass, 'React, JavaScript, PHP, MySQL', 'Full-Stack Developer', 78, 92, 1, 1, 1, 'BCA2401', '2026', 'Nawalgarh', 'active', $now, $now, $now]);
$stdStmt->execute(['std-demo-2', 'Priya Verma', 'Suresh Verma', '9876543211', 'BSc IT', 'III', 'student2@podar.edu', $studentPass, 'Python, SQL, Power BI, Excel', 'Data Analyst', 74, 88, 0, 0, 0, 'BSC2508', '2027', 'Jaipur', 'active', $now, $now, $now]);

// 3. Seed Sample Courses (if empty)
if ((int)$pdo->query('SELECT COUNT(*) FROM programs')->fetchColumn() === 0) {
    $prg = $pdo->prepare('INSERT INTO programs (id, title, issuer, description, link, targetCourse, targetSemester, deadline, rewardPoints, status, visibility, restrictions, tags, lessons, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $prg->execute(['prg-demo-1', 'Full-Stack Web Development Bootcamp', 'Podar Tech Academy', 'HTML, CSS, JavaScript, React, and PHP PDO backend workflows.', 'https://developer.mozilla.org/en-US/docs/Learn', 'All', 'All', '2026-12-31', 20, 'active', 'Public', 'None', json_encode(['React', 'PHP']), json_encode([]), $now, $now]);
    $prg->execute(['prg-demo-2', 'Data Analytics with Python & SQL', 'DataCamp Partner', 'Learn SQL querying, pandas data cleaning, and executive dashboards.', 'https://www.kaggle.com/learn', 'All', 'All', '2026-12-31', 15, 'active', 'Public', 'None', json_encode(['Python', 'SQL']), json_encode([]), $now, $now]);
    $prg->execute(['prg-demo-3', 'Cloud & DevOps Foundations', 'AWS Educate', 'Introductory cloud architecture, Linux CLI, and CI/CD.', 'https://aws.amazon.com/training/', 'All', 'All', '2026-12-31', 15, 'active', 'Public', 'None', json_encode(['Cloud', 'Linux']), json_encode([]), $now, $now]);
}

// 4. Seed Sample Opportunities, Internships, Placements (if empty)
if ((int)$pdo->query('SELECT COUNT(*) FROM opportunities')->fetchColumn() === 0) {
    $opp = $pdo->prepare('INSERT INTO opportunities (id, organizer, title, category, prize, deadline, mode, team, summary, visibility, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $opp->execute(['opp-demo-1', 'Ministry of Education & AICTE', 'Smart India Hackathon (SIH 2026)', 'hackathon', '₹1,00,000 / Team', '2026-11-18', 'Campus (Hybrid)', '1–6 Members', 'Nationwide hackathon addressing technology challenges.', 'Public', 'Registration Active', $now, $now]);
    $opp->execute(['opp-demo-2', 'Podar Incubation Cell', 'Podar Innovation Sandbox 2026', 'competition', '₹2,50,000 Seed Grant', '2026-12-10', 'Podar Auditorium', '1–4 Members', 'Pitch student venture ideas to mentors and investors.', 'Public', 'Registration Active', $now, $now]);
}

if ((int)$pdo->query('SELECT COUNT(*) FROM internships')->fetchColumn() === 0) {
    $int = $pdo->prepare('INSERT INTO internships (id, company, role, stipend, duration, location, skills, about, visibility, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $int->execute(['int-demo-1', 'Razorpay Software', 'Frontend Engineering Intern', '₹25,000 / mo', '3 Months', 'Remote', json_encode(['React', 'TypeScript', 'CSS']), 'Build user-facing checkout interfaces and responsive dashboards.', 'Public', 'Registration Active', $now, $now]);
    $int->execute(['int-demo-2', 'DataWave Analytics', 'Data Science & BI Intern', '₹22,000 / mo', '6 Months', 'Mumbai (BKC)', json_encode(['Python', 'SQL', 'Pandas']), 'Process datasets and build executive BI dashboards.', 'Public', 'Registration Active', $now, $now]);
}

if ((int)$pdo->query('SELECT COUNT(*) FROM placements')->fetchColumn() === 0) {
    $plc = $pdo->prepare('INSERT INTO placements (id, company, role, package, date, eligibility, location, about, visibility, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $plc->execute(['dr-demo-1', 'Tata Consultancy Services', 'Digital & Ninja Developer', '₹4.50 – ₹9.00 LPA', '2026-11-15', 'BCA / BSc IT / MCA (Min 60%)', 'Podar Campus', 'Annual campus recruitment drive.', 'Public', 'Registration Active', $now, $now]);
    $plc->execute(['dr-demo-2', 'Deloitte USI', 'Technology Advisory Analyst', '₹7.60 LPA', '2026-11-28', 'Min 65% aggregate', 'Podar Auditorium', 'Campus hiring for technology consulting.', 'Public', 'Registration Active', $now, $now]);
}

// 5. Seed Project Categories (if empty)
if ((int)$pdo->query('SELECT COUNT(*) FROM project_categories')->fetchColumn() === 0) {
    $cat = $pdo->prepare('INSERT INTO project_categories (id, name, slug, icon, color, orderIndex, createdAt) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $cat->execute(['cat-web', 'Web Development', 'web-development', 'Code', '#0d9488', 1, $now]);
    $cat->execute(['cat-ai', 'AI & Data Science', 'ai-data-science', 'Cpu', '#2563eb', 2, $now]);
}

// 6. Seed Sample Certificate (if empty)
if ((int)$pdo->query('SELECT COUNT(*) FROM certificates')->fetchColumn() === 0) {
    $crt = $pdo->prepare('INSERT INTO certificates (id, studentId, programTitle, studentName, issuer, credentialId, verificationCode, verifiedBy, status, verifiedAt, createdAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $crt->execute(['cert-demo-1', 'std-demo-1', 'Full-Stack Web Development Bootcamp', 'Aarav Sharma', 'Podar Tech Academy', 'CRED-2026-001', 'PODAR-VERIF-100001', 'Demo Admin One', 'verified', $now, $now]);
}

echo "Seed complete: 2 demo admins, 2 demo students, and sample catalog items ready.\n";
