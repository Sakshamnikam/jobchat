<?php
session_start();
header('Content-Type: application/json');

/* --- logging bootstrap --- */
$logDir  = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'logs';
$logFile = $logDir . DIRECTORY_SEPARATOR . 'chat_errors.log';
if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
if (is_file($logFile) && filesize($logFile) > 5*1024*1024) @rename($logFile, $logFile.'.1');
error_reporting(E_ALL); ini_set('log_errors','1'); ini_set('error_log',$logFile);
function log_ex(Throwable $e, array $ctx=[]): void {
  error_log('[JobChat] '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine()
    .($ctx?' | ctx='.json_encode($ctx):'').PHP_EOL.$e->getTraceAsString());
}
/* ----------------------------------------- */

try {
  if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
  require_once __DIR__ . '/../../config/db.php';

  // init chat state
  if (!isset($_SESSION['chat'])) {
    $_SESSION['chat'] = [
      'step' => 0,
      'answers' => [
        'keywords'   => '',
        'experience' => null,     // null = skipped
        'location'   => '',       // ''  = skipped
        'job_type'   => '',       // ''  = skipped
        'min_salary' => null,     // null = skipped
        'skills'     => []        // []   = skipped
      ]
    ];
  }

  $payload = json_decode(file_get_contents('php://input') ?: '[]', true);
  if (!is_array($payload)) $payload = [];
  $userMsg = trim((string)($payload['message'] ?? ''));
  if (strlen($userMsg) > 500) $userMsg = substr($userMsg, 0, 500);

  $state   =& $_SESSION['chat'];
  $step     = $state['step'];
  $answers  =& $state['answers'];

  function bot($text, $extra=[]) { echo json_encode(array_merge(['reply'=>$text], $extra)); exit; }
  function save_log($pdo,$role,$msg){ $s=$pdo->prepare('INSERT INTO message_logs (user_id, role, message) VALUES (?, ?, ?)'); $s->execute([$_SESSION['user_id'],$role,$msg]); }

  // reusable options
  $roleOpts = [
    ['label'=>'DevOps / SRE','value'=>'devops sre'],
    ['label'=>'Backend (PHP)','value'=>'php developer'],
    ['label'=>'Frontend','value'=>'frontend developer'],
    ['label'=>'Mobile (Android)','value'=>'android developer'],
    ['label'=>'Data / Analytics','value'=>'data analyst'],
    ['label'=>'QA / Testing','value'=>'qa tester'],
    ['label'=>'Cloud Engineer','value'=>'cloud engineer'],
    ['label'=>'Support / IT','value'=>'it support'],
    ['label'=>'Product Manager','value'=>'product manager'],
    ['label'=>'UI/UX Designer','value'=>'ui ux designer'],
  ];

  // __init__ / restart → reset + show roles
  if ($userMsg === '__init__' || strcasecmp($userMsg,'restart')===0) {
    $state['step'] = 0;
    $state['answers'] = ['keywords'=>'','experience'=>null,'location'=>'','job_type'=>'','min_salary'=>null,'skills'=>[]];
    $reply = ($userMsg==='__init__'
      ? "Hey ".htmlspecialchars($_SESSION['name'] ?? 'there')."! 👋 Let's find roles for you. What roles are you targeting?"
      : "Restarted. Choose your role again:");
    bot($reply, ['options'=>$roleOpts]);
  }

  // __showall__ → fetch all jobs
    if ($userMsg === '__showall__') {
        try {
            $stmt = $pdo->query("SELECT * FROM jobs ORDER BY created_at DESC LIMIT 50");
            $jobs = $stmt->fetchAll();
        } catch (Throwable $e) {
            log_ex($e, ['phase'=>'showall']);
            $jobs = [];
        }
        echo json_encode([
            'reply' => "Here are all available jobs:",
            'jobs'  => $jobs,
            'done'  => true
        ]);
        exit;
    }

  // best-effort log
  try { save_log($pdo, 'user', $userMsg); } catch (Throwable $e) { log_ex($e, ['phase'=>'save_log:user']); }

  switch ($step) {
    case 0:
      // pick a role → store keywords → go to exp (with Skip)
      if ($answers['keywords'] === '') {
        $answers['keywords'] = $userMsg;
        $state['step'] = 1;
        $reply = "Great. How many years of experience do you have?";
        $opts = [
          ['label'=>'0 years','value'=>'0'],
          ['label'=>'1 year','value'=>'1'],
          ['label'=>'2 years','value'=>'2'],
          ['label'=>'3 years','value'=>'3'],
          ['label'=>'5+ years','value'=>'5'],
          ['label'=>'Skip','value'=>'skip']
        ];
        bot($reply, ['options'=>$opts]);
      }
      // fallback
      bot("What kind of roles are you targeting?", ['options'=>$roleOpts]);

    case 1:
      if (strtolower($userMsg) === 'skip') {
        $answers['experience'] = null; // skip filter
      } else {
        $answers['experience'] = max(0, (int)filter_var($userMsg, FILTER_SANITIZE_NUMBER_INT));
      }
      $state['step'] = 2;
      $reply = 'Preferred location?';
      $opts  = ['Bengaluru','Pune','Mumbai','Chennai','Hyderabad','Delhi NCR','Kolkata','Ahmedabad','Jaipur','remote','skip'];
      bot($reply, ['options'=>$opts]);

    case 2:
      if (strtolower($userMsg) === 'skip') {
        $answers['location'] = '';    // skip filter
      } else {
        $answers['location'] = $userMsg;
      }
      $state['step'] = 3;
      $reply = 'Preferred job type?';
      $opts  = ['full-time','part-time','internship','contract','skip'];
      bot($reply, ['options'=>$opts]);

    case 3:
      if (strtolower($userMsg) === 'skip') {
        $answers['job_type'] = '';    // skip filter
      } else {
        $jt = strtolower($userMsg);
        $allowed = ['full-time','part-time','internship','contract'];
        if (!in_array($jt, $allowed, true)) $jt = 'full-time';
        $answers['job_type'] = $jt;
      }
      $state['step'] = 4;
      $reply = 'Minimum monthly salary in INR?';
      $opts  = ['10000','15000','25000','35000','50000','75000','100000','skip'];
      bot($reply, ['options'=>$opts]);

    case 4:
      if (strtolower($userMsg) === 'skip') {
        $answers['min_salary'] = null;  // skip filter
      } else {
        $answers['min_salary'] = max(0, (int)filter_var($userMsg, FILTER_SANITIZE_NUMBER_INT));
      }
      $state['step'] = 5;
      $reply = 'Pick a skills focus (optional):';
      $opts  = [
        'aws, linux, terraform',
        'kubernetes, docker, monitoring',
        'jenkins, git, ci/cd',
        'php, laravel, mysql',
        'react, javascript, bootstrap',
        'python, sql, analytics',
        'skip'
      ];
      bot($reply, ['options'=>$opts]);

    case 5:
      if (strtolower(trim($userMsg)) === 'skip') {
        $answers['skills'] = [];      // skip filter
      } else {
        $answers['skills'] = array_filter(array_map('trim', explode(',', strtolower($userMsg))));
      }
      $state['step'] = 6;
      // fall through

    case 6:
      // Build search only with non-skipped filters
      $sql = "SELECT * FROM jobs WHERE 1=1";
      $params = [];

      // keywords: AND across tokens (order-insensitive)
      $kwTokens = array_filter(preg_split('/[\s,\/]+/', strtolower($answers['keywords'])));
      if (!empty($kwTokens)) {
        $kwClauses = [];
        foreach ($kwTokens as $i => $t) {
          $k = ":kw$i";
          $kwClauses[] = "(LOWER(title) LIKE $k OR LOWER(description) LIKE $k)";
          $params[$k] = "%$t%";
        }
        $sql .= " AND (" . implode(" AND ", $kwClauses) . ")";
      }

      if ($answers['experience'] !== null) {
        $sql .= " AND min_experience <= :exp";
        $params[':exp'] = (int)$answers['experience'];
      }

      $loc = strtolower($answers['location']);
      if ($loc === 'remote') {
        $sql .= " AND is_remote = 1";
      } elseif ($loc !== '') {
        $sql .= " AND (LOWER(location) = :loc)";
        $params[':loc'] = $loc;
      }

      if ($answers['job_type'] !== '') {
        $sql .= " AND job_type = :jt";
        $params[':jt'] = $answers['job_type'];
      }

      if ($answers['min_salary'] !== null && $answers['min_salary'] > 0) {
        $sql .= " AND (salary_min IS NULL OR salary_min >= :minSalary)";
        $params[':minSalary'] = (int)$answers['min_salary'];
      }

      if (!empty($answers['skills'])) {
        $clauses = [];
        foreach ($answers['skills'] as $i=>$s) { $k=":skill$i"; $clauses[]="LOWER(skills) LIKE $k"; $params[$k]='%'.strtolower($s).'%'; }
        $sql .= " AND (" . implode(" OR ", $clauses) . ")";
      }

      $sql .= " ORDER BY created_at DESC LIMIT 25";

      try { $stmt = $pdo->prepare($sql); $stmt->execute($params); $jobs = $stmt->fetchAll(); }
      catch (Throwable $e) { log_ex($e, ['phase'=>'job_query','sql'=>$sql,'params'=>$params]); throw $e; }

      $reply = "Here are the matches. Hit Restart to try again.";
      echo json_encode(['reply'=>$reply,'jobs'=>$jobs,'done'=>true]);
      exit;

    default:
      bot("Let's start over. What roles or keywords are you targeting?", ['options'=>$roleOpts]);
  }

} catch (Throwable $e) {
  log_ex($e, ['user_id'=>$_SESSION['user_id'] ?? null]);
  http_response_code(500);
  echo json_encode(['error'=>'Something went wrong. Please try again.','traceId'=>substr(sha1($e->getMessage().$e->getFile().$e->getLine().microtime(true)),0,12)]);
  exit;
}
