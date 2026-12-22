<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
  $isHTTPS = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || ($_SERVER["SERVER_PORT"] ?? null) == 443 || (strtolower((string) ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "")) === "https");
  session_start([
    "name" => "TSR_SESSID",
    "use_strict_mode" => 1,
    "use_only_cookies" => 1,
    "cookie_httponly" => true,
    "cookie_secure" => $isHTTPS,
    "cookie_samesite" => "Lax",
    "sid_length" => 48,
    "sid_bits_per_character" => 6,
  ]);
}
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("Referrer-Policy: strict-origin-when-cross-origin");
// the .env loader
function tsr_env(?string $key = null, mixed $default = null): mixed {
  static $env = null;
  if ($env == null) {
    $env = [];
    $envFile = __DIR__ . "/.env";
    if (is_file($envFile)) {
      $envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
      if (is_array($envLines)) {
        foreach ($envLines as $line) {
          $line = trim($line);
          if ($line === "" || str_starts_with($line, "#") || str_starts_with($line, ";")) {
            continue;
          }
          if (str_starts_with($line, "export ")) {
            $line = trim(substr($line, 7));
          }
          $equalPos = strpos($line, "=");
          if ($equalPos === false) {
            continue;
          }
          $k = trim(substr($line, 0, $equalPos));
          $v = trim(substr($line, $equalPos + 1));
          if ($k === "") {
            continue;
          }
          $lenV = strlen($v);
          if ($lenV >= 2 && (($v[0] === '"' && $v[$lenV - 1] === '"') || ($v[0] === "'" && $v[$lenV - 1] === "'"))) {
            $v = substr($v, 1, -1);
          } else {
            $hashPos = strpos($v, " #");
            if ($hashPos !== false) {
              $v = rtrim(substr($v, 0, $hashPos));
            }
          }
          $env[$k] = $v;
        }
      }
    }
  }
  if ($key == null) {
    return $env;
  }
  return $env[$key] ?? $default;
}

function env_bool(string $key, bool $default = false): bool {
  $src = tsr_env($key, null);
  if ($src === null) {
    return $default;
  }
  if (is_bool($src)) {
    return $src;
  }
  $val = strtolower(trim((string) $src));
  if (in_array($val, ["1", "true", "yes", "on"], true)) {
    return true;
  }
  if (in_array($val, ["0", "false", "no", "off", ""], true)) {
    return false;
  }
  return $default;
} 

function smtp_enabled(): bool {
  return !env_bool("DISABLE_SMTP", true);
}

function tsr_send_mail(
  string $toEmail,
  string $toName,
  string $subject,
  string $htmlBody,
  string $altBody = "",
  bool $captureDebug = false
): array {
  require_once __DIR__ . "/src/PHPMailer/Exception.php";
  require_once __DIR__ . "/src/PHPMailer/PHPMailer.php";
  require_once __DIR__ . "/src/PHPMailer/SMTP.php";
  $host     = trim((string) tsr_env("SMTP_HOST", ""));
  $port     = (int) trim((string) tsr_env("SMTP_PORT", "587"));
  $user     = trim((string) tsr_env("SMTP_USER", ""));
  $pass     = trim((string) tsr_env("SMTP_PASS", ""));
  $from     = trim((string) tsr_env("SMTP_FROM", $user));
  $fromName = trim((string) tsr_env("SMTP_FROM_NAME", "Porosive"));
  $encRaw   = strtolower(trim((string) tsr_env("SMTP_ENCRYPTION", "")));
  $debugEnv = env_bool("SMTP_DEBUG", false);
  $verifySSL = env_bool("SMTP_VERIFY_SSL", true);
  if ($host === "" || $user === "" || $pass === "" || $from === "") {
    return [
      "ok"    => false,
      "error" => "Incomplete SMTP configuration in .env (check SMTP_HOST, SMTP_USER, SMTP_PASS, SMTP_FROM).",
      "debug" => "",
    ];
  }
  if ($port <= 0) {
    $port = 587;
  }
  $debugLines = [];
  $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
  try {
    $mail->isSMTP();
    $mail->Host     = $host;
    $mail->SMTPAuth = true;
    $mail->Username = $user;
    $mail->Password = $pass;
    $mail->Port     = $port;
    $mail->Timeout  = 15;
    $mail->CharSet  = \PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
    if ($encRaw === "smtps" || $encRaw === "ssl" || ($encRaw === "" && $port === 465)) {
      $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    } elseif ($encRaw === "none") {
      $mail->SMTPSecure  = "";
      $mail->SMTPAutoTLS = false;
    } else {
      $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    }
    if (!$verifySSL) {
      $mail->SMTPOptions = [
        "ssl" => [
          "verify_peer"       => false,
          "verify_peer_name"  => false,
          "allow_self_signed" => true,
        ],
      ];
    }
    if ($captureDebug || $debugEnv) {
      $mail->SMTPDebug = \PHPMailer\PHPMailer\SMTP::DEBUG_SERVER;
      $mail->Debugoutput = static function (string $str, int $level) use (&$debugLines): void {
        $debugLines[] = "[{$level}] " . trim($str);
      };
    }
    
    $mail->setFrom($from, $fromName);
    $mail->addAddress($toEmail, $toName);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $htmlBody;
    $mail->AltBody = $altBody !== "" ? $altBody : strip_tags($htmlBody);
    $mail->send();
    $debugText = implode("\n", $debugLines);
    if ($debugEnv && $debugText !== "") {
      error_log("SMTP debug:\n" . $debugText);
    }
    return ["ok" => true, "error" => null, "debug" => $debugText];
  } catch (\Throwable $e) {
    $debugText = implode("\n", $debugLines);
    $errMsg = $mail->ErrorInfo !== "" ? $mail->ErrorInfo : $e->getMessage();
    error_log("SMTP send failed: " . $errMsg . ($debugText !== "" ? "\n" . $debugText : ""));
    return ["ok" => false, "error" => $errMsg, "debug" => $debugText];
  }
}

// auto detecting base path
$detectedBase = trim((string) tsr_env("BASE_PATH", ""));
if ($detectedBase !== "") {
  $base_path = "/" . trim($detectedBase, "/");
} else {
  $script_path = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/index.php"));
  $base_path = ($script_path === "/" || $script_path === ".") ? "" : rtrim($script_path, "/");
}

// generate the id like supabase UUID
function genId(): string {
  $bytes = random_bytes(16);
  $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
  $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
  $hex = bin2hex($bytes);
  return sprintf(
    '%s-%s-%s-%s-%s',
    substr($hex, 0, 8),
    substr($hex, 8, 4),
    substr($hex, 12, 4),
    substr($hex, 16, 4),
    substr($hex, 20, 12)
  );
}

// scoped database wrapper
final class DB {
  private static ?\mysqli $conn = null;
  public static function connect(): \mysqli {
    if (self::$conn !== null) {
      return self::$conn;
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
      self::$conn = new \mysqli(
        (string) tsr_env("DB_HOST", "localhost"),
        (string) tsr_env("DB_USER", "root"),
        (string) tsr_env("DB_PASS", ""),
        (string) tsr_env("DB_NAME", "tesserarius")
      );
      self::$conn->set_charset("utf8mb4");
      self::$conn->query("SET time_zone = \x27+00:00\x27");
      return self::$conn;
    } catch (\Throwable $e) {
      error_log("Failed db connection: " . $e->getMessage());
      http_response_code(500);
      exit("Internal server error.");
    }
  }
  // query & it's things
  public static function query(string $sql, array $params = []): \mysqli_result|bool {
    return self::connect()->execute_query($sql, $params);
  }
  public static function lastId(): int|string {
    return self::connect()->insert_id;
  }
  public static function affectedRows(): int|string {
    return self::connect()->affected_rows;
  }
  public static function beginTransaction(): void {
    self::connect()->begin_transaction();
  }
  public static function commit(): void {
    self::connect()->commit();
  }
  public static function rollback(): void {
    self::connect()->rollback();
  }
}
// escapes CSRF 
function e(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}
function csrf_token(): string {
  if (empty($_SESSION["_csrf"])) {
     $_SESSION["_csrf"] = bin2hex(random_bytes(32));
  }
  return $_SESSION["_csrf"];
}
function csrf_field(): string {
  return "<input type='hidden' name='_csrf' value='" . e(csrf_token()) . "'>";
}
function csrf_verify(): void {
  $method = $_SERVER["REQUEST_METHOD"] ?? "GET";
  if (in_array($method, ["POST", "PUT", "PATCH", "DELETE"], true)) {
    $token = $_POST["_csrf"] ?? $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
      http_response_code(403);
      exit("Invalid CSRF token");
    }
  }
}
// components
function components(string $name, array $props = []): void {
  if (!preg_match("/^[a-zA-Z0-9_\/-]+$/", $name)) {
    throw new \InvalidArgumentException("Invalid component name.");
  }
  $baseDir = realpath(__DIR__ . "/components");
  $target  = realpath(__DIR__ . "/components/" . $name . ".php");
  if (!$baseDir || !$target || !str_starts_with($target, $baseDir . DIRECTORY_SEPARATOR)) {
    throw new \RuntimeException("Component not found: {$name}");
  }
  (static function (string $__file, array $__props): void {
    extract($__props, EXTR_SKIP);
    require $__file;
  })($target, $props);
}

// the equivalent of alerter on cgcc
function msg_set(string $message): void {
  $_SESSION["temp_msg"] = $message;
}
function msg_get(): string {
  $temp_msg = (string) ($_SESSION["temp_msg"] ?? "");
  $_SESSION["temp_msg"] = "";
  return $temp_msg;
}

// navigator & redirects, supposedly for cleaner and safer way of doing it instead of header+exit.
function redir_loc(string $path): never {
  global $base_path;
  if (str_starts_with($path, "http://") || str_starts_with($path, "https://")) {
    header("Location: " . $path);
    exit;
  }
  $clean = "/" . ltrim($path, "/");
  header("Location: " . $base_path . $clean);
  exit;
} 

function save_prev_loc(string $path): void {
  $_SESSION["prev_loc"] = ltrim($path, "/");
}
function get_prev_loc(string $default = ""): string {
  $loc = (string) ($_SESSION["prev_loc"] ?? $default);
  if ($loc === "" || str_contains($loc, "\r") || str_contains($loc, "\n") || str_contains($loc, "://") || str_contains($loc, "..")) {
    return $default;
    }
  return ltrim($loc, "/");
}

function get_client_ip(): string {
  if (!empty($_SERVER["HTTP_X_FORWARDED_FOR"]) && filter_var($_SERVER["REMOTE_ADDR"] ?? "", FILTER_VALIDATE_IP)) {
    $ip = trim(explode(",", (string) $_SERVER["HTTP_X_FORWARDED_FOR"])[0]);
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
      return $ip;
    }
  }
  $remote = $_SERVER["REMOTE_ADDR"] ?? "0.0.0.0";
  return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : "0.0.0.0";
}

function get_current_time(int $offsetSeconds = 0): string {
  return date("Y-m-d");
}
function get_unix(?string $rawDate, bool $eod = false): int {
  $val = trim((string) $rawDate);
  if ($val === "" || in_array(strtolower($val), ["unset", "notset", "0000-00-00 00:00:00"], true)) {
    return 0;
  }
  if (ctype_digit($val)) {
    return (int) ($val);
  }
  $utc = new \DateTimeZone("UTC");
  $formats = [
    "Y-m-d H:i:s" => false, "Y-m-d H:i" => false, "Y/m/d H:i:s" => false, "Y/m/d H:i" => false,
    "Y-m-d"       => true,  "Y/m/d"     => true,  "d/m/Y H:i:s" => false, "d/m/Y H:i" => false,
    "d-m-Y H:i:s" => false, "d-m-Y H:i" => false, "d/m/Y"       => true,  "d-m-Y"     => true,
  ];
  foreach ($formats as $format => $isDateOnly) {
    $dt = \DateTimeImmutable::createFromFormat("!" . $format, $val, $utc);
    if ($dt !== false && $dt->format($format) === $val) {
      return ($isDateOnly && $eod ? $dt->setTime(23, 59, 59) : $dt)->getTimestamp();
    }
  }
  return strtotime($val) ?: 0;
}
function reformat_date(?string $rawDate, string $format = "d-m-Y H:i:s", string $fallback = "Never"): string {
  $ts = get_unix($rawDate);
  return $ts > 0 ? date($format, $ts) : $fallback;
}

// session manager class
final class SessionManager {
  public const MAX_SESSIONS             = 3;
  public const SESSION_TTL              = 15 * 86400;
  public const SESSIONS_EXTEND_THRESHOLD= 7 * 86400;
  public const SESSIONS_EXTENDS_COOLDOWN= 60;
  public const REVERIFY_INTERVALS       = 60;
  public const HEARTBEAT_COOLDOWN       = 60;
  public const ONLINE_WINDOW            = 120;

  public static function setCookie(string $token, int $expiration): void {
    global $base_path;
    $isHTTPS = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || ($_SERVER["SERVER_PORT"] ?? null) == 443 || (strtolower((string) ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "")) === "https");
    $cookiePath = ($base_path !== "") ? $base_path . "/" : "/";
    setcookie("session_token", $token, [
      "expires"  => $expiration,
      "path"     => $cookiePath,
      "secure"   => $isHTTPS,
      "httponly" => true,
      "samesite" => "Lax",
    ]);
  }
  public static function clearCookie(): void {
    global $base_path;
    $cookiePath = ($base_path !== "") ? $base_path . "/" : "/";
    unset($_SESSION["profile_tag"], $_SESSION["_session_verified_at"], $_SESSION["org_session_token"], $_SESSION["org_id"], $_SESSION["org_role"], $_SESSION["reset_password_required"]);
    unset($_COOKIE["session_token"], $_COOKIE["_session_verified_at"]);
    setcookie("session_token", "", [
      "expires"  => 1,
      "path"     => $cookiePath,
      "httponly" => true,
      "samesite" => "Lax",
    ]);
    if ($cookiePath !== "/") {
      setcookie("session_token", "", [
        "expires"  => 1,
        "path"     => $cookiePath,
        "httponly" => true,
        "samesite" => "Lax",
      ]);
    }
  }

  public static function purgeExpired(?string $profile_tag = null): void {
    $sqlNow = get_current_time();
    $tsNow = time();
    if ($profile_tag !== null) {
      return;
    }
    DB::query("DELETE FROM session_logs WHERE expiration_date LIKE \x27____-__-__%\x27 AND expiration_date <= ?", [$sqlNow]);
    DB::query("DELETE FROM org_session_logs WHERE expiration_date LIKE \x27____-__-__%\x27 AND expiration_date <= ?", [$sqlNow]);
  }
  public static function getSessionCount(string $profile_tag): int {
    self::purgeExpired($profile_tag);
    $fetch_count = DB::query("SELECT COUNT(*) AS total FROM session_logs WHERE profile_tag = ? AND expiration_date > ?", [$profile_tag, get_current_time()])->fetch_assoc();
    return (int) ($fetch_count["total"] ?? 0);
  }

  public static function createSession(
    string $profile_tag,
    string $osid = "Browser",
    string $clientType = "web",
    ?string $ipAddress = null,
    int $ttl = self::SESSION_TTL,
    bool $setCookie = false
  ): array {
    if (self::getSessionCount($profile_tag) >= self::MAX_SESSIONS) {
      return [
        "ok"      => false,
        "token"   => "",
        "expires_at"    => "",
        "expires_unix"  => "",
        "error"   => "Your account exceed maximum active sessions allowed(" . self::MAX_SESSIONS . ")",
      ];
    }
    $token      = bin2hex(random_bytes(32));
    $unixNow    = time();
    $unixExpires= $unixNow + 86400;
    if ($setCookie) {
      $unixExpires= $unixNow + $ttl;
    }
    $sqlNow     = date("Y-m-d H:i:s", $unixNow);
    $sqlExpires = date("Y-m-d H:i:s", $unixExpires);
    DB::query(
      "INSERT INTO session_logs (profile_tag, session_token, osid, logged_address, client_type, expiration_date, last_logged, is_running_clts_software, last_logged_clts) VALUES (?, ?, ?, ?, ?, ?, ?, 0, \x27None\x27)",
      [
        $profile_tag,
        $token,
        mb_substr(trim($osid) ?: "unknown", 0, 100),
        $ipAddress ?? "0.0.0.0",
        mb_substr(trim($clientType) ?: "unknown", 0, 200),
        $sqlExpires,
        $sqlNow,
      ]
    );
    $_SESSION["profile_tag"] = $profile_tag;
    $_SESSION["session_token"]        = $token;
    $_SESSION["_session_verified_at"] = $unixNow;
    if ($setCookie) {
      self::setCookie($token, $unixExpires);
    }
    return ["ok" => true, "token" => $token, "expires_at" => $sqlExpires, "expires_unix" => $unixExpires, "error" => null];
  }

  // the web session, handling internally
  public static function webSessionDestroy(): void {
    $profileTag = $_SESSION["profile_tag"] ?? null;
    $cookieToken = $_COOKIE["session_token"] ?? ($_SESSION["session_token"] ?? null);
    if (!empty($cookieToken) && !empty($profileTag)) {
      DB::query("DELETE FROM session_logs WHERE session_token = ? AND profile_tag = ?", [(string) $cookieToken, (string) $profileTag]);
    }
    if (!empty($_SESSION["org_session_token"])) {
      DB::query("DELETE FROM org_session_logs WHERE org_session_token = ? ", [(string) $_SESSION["org_session_token"]]);
    }
    self::clearCookie();
  }
  public static function webSessionVerify(): ?string {
    $unixNow = time();
    $cookieToken = trim((string) ($_COOKIE["session_token"] ?? ""));
    $profileTag = trim((string) ($_SESSION["profile_tag"] ?? ""));
    if ($profileTag !== "") {
      if (($unixNow - (int) ($_SESSION["_session_verified_at"] ?? 0)) < self::REVERIFY_INTERVALS) {
        return $profileTag;
      }
      $fetchUser = DB::query("SELECT profile_tag FROM account WHERE profile_tag = ? AND approval_state = \x27approved\x27 LIMIT 1", [$profileTag])->fetch_assoc();
      if (!$fetchUser) {
        self::webSessionDestroy();
        msg_set("Cannot find logged account.");
        return null;
      }
      $session_token = (string) ($_SESSION["session_token"] ?? $cookieToken);
      if ($session_token !== "") {
        $fetchSession = DB::query("SELECT id, expiration_date, last_logged FROM session_logs WHERE session_token = ? AND profile_tag = ?", [$session_token, $profileTag])->fetch_assoc();
        if (!$fetchSession) {
          self::webSessionDestroy();
          msg_set("Session does not exists anymore, please login again");
          return null;
        }
        $unixExpires = get_unix((string) $fetchSession["expiration_date"], true);
        if ($unixExpires <= $unixNow) {
          DB::query("DELETE FROM session_logs WHERE id = ?", [(int) $fetchSession["id"]]);
          self::webSessionDestroy();
          msg_set("Session expired, please login again");
          return null;
        }
        self::extendsSession((int) ($fetchSession["id"]), $session_token, $unixExpires, (string) $fetchSession["last_logged"], true);
      }
      $_SESSION["_session_verified_at"] = $unixNow;
      return $profileTag;
    }
    // cookie check if there's actually cookie
    if ($cookieToken === "") {
      return null;
    }
    $fetchCookieSession = DB::query("SELECT id, profile_tag, expiration_date, last_logged FROM session_logs WHERE session_token = ? LIMIT 1", [$cookieToken])->fetch_assoc();
    if (!$fetchCookieSession) {
      self::clearCookie();
      msg_set("Session does not exists");
      return null;
    }
    $unixExpires = get_unix((string) $fetchCookieSession["expiration_date"], true);
    if ($unixExpires <= $unixNow) {
      DB::query("DELETE FROM session_logs WHERE id = ?", [(int) $fetchCookieSession["id"]]);
      self::clearCookie();
      msg_set("Session expired");
      return null;
    }
    $fetchCookieUser = DB::query("SELECT profile_tag FROM account WHERE profile_tag = ? AND approval_state = \x27approved\x27 LIMIT 1", [$fetchCookieSession["profile_tag"]])->fetch_assoc();
    if (!$fetchCookieUser) {
      DB::query("DELETE FROM session_logs WHERE id = ?", [(int) $fetchCookieSession["id"]]);
      self::clearCookie();
      msg_set("WHO. ARE. YOU.");
      return null;
    }
    session_regenerate_id(true);
    self::extendsSession((int) ($fetchCookieSession["id"]), $cookieToken, $unixExpires, (string) $fetchCookieSession["last_logged"], true);
    $_SESSION["profile_tag"] = (string) $fetchCookieUser["profile_tag"];
    $_SESSION["session_token"] = $cookieToken;
    $_SESSION["_session_verified_at"] = $unixNow;
    return (string) $_SESSION["profile_tag"];
  }

  public static function auth_required(string $redirect = "auth/login"): string {
    $profile_tag = self::webSessionVerify();
    if ($profile_tag === null) {
      msg_set("login to access");
      redir_loc($redirect);
    }
    return $profile_tag;
  }

  private static function extendsSession(int $sesslogId, string $token, int $unixExpires, string $rawLastLogged, bool $refreshCookie = false): void {
    $unixNow = time();
    $lastUnix = get_unix($rawLastLogged);
    $sqlNow = date("Y-m-d H:i:s", $unixNow);
    if (($unixExpires - $unixNow) < self::SESSIONS_EXTEND_THRESHOLD) {
      $newUnixExpires = $unixNow + self::SESSION_TTL;
      DB::query("UPDATE session_logs SET expiration_date = ?, last_logged = ? WHERE id = ?", [date("Y-m-d H:i:s", $newUnixExpires), $sqlNow, $sesslogId]);
      if ($refreshCookie) {
        self::setCookie($token, $newUnixExpires);
      }
      return;
    }
    if (!preg_match("/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/", $rawLastLogged) || ($unixExpires - $unixNow) >= self::SESSIONS_EXTENDS_COOLDOWN) {
      DB::query("UPDATE session_logs SET expiration_date = ?, last_logged = ? WHERE id = ?", [date("Y-m-d H:i:s", $unixExpires), $sqlNow, $sesslogId]);
    }
  }

  public static function heartbeat(string $profileTag, string $token): void {
    $unixNow = time();
    $sqlNow = date("Y-m-d H:i:s", $unixNow);
    $cooldown = self::HEARTBEAT_COOLDOWN;
    DB::query("UPDATE session_logs SET last_logged = ? WHERE profile_tag = ? AND session_token = ? AND expiration_date > ? AND (last_logged IS NULL OR last_logged < ?)", [$sqlNow, $profile_tag, $token, $sqlNow, $cooldown]);
  }
}

function upload_image(
  array $fileData,
  string $relativeTargetDir,
  string $prefix = "",
  int $maxbytes = 5242880,
  array $allowedExts = ["jpg", "jpeg", "png", "webp", "gif"]
): array {
  if (($fileData["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    return ["ok" => false, "error" => "No file uploaded", "filename" => "empty", "debug" => null];
  }
  if (empty($fileData["name"]) || (int) ($fileData["size"] ?? 0) <= 0) {
    return ["ok" => false, "error" => "No file uploaded", "filename" => "empty", "debug" => null];
  }
  if ((int) $fileData["size"] > $maxbytes) {
    return ["ok" => false, "error" => "File exceeds maximum size limit", "filename" => "empty", "debug" => "size: ". $fileData["size"] ." Bytes"];
  }
  $fileName = basename((string) $fileData["name"]);
  $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
  if (!in_array($extension, $allowedExts, true)) {
    return ["ok" => false, "error" => "Only ". implode(", ", $allowedExts) ." formats allowed", "filename" => "empty", "debug" => e($extension)];
  }
  $absDir = __DIR__ . "/public/" . trim($relativeTargetDir, "/") . "/";
  if (!is_dir($absDir)) {
    mkdir($absDir, 0775, true);
  }
  $cleaned = preg_replace("/[^a-zA-Z0-9.]/", "", $fileName) ?: ("upload." . $extension);
  $finalname = ($prefix !== "" ? $prefix . "_" : "") . strtotime(date("Y-m-d")) . "_" . bin2hex(random_bytes(8)) . "_" . $cleaned;
  $targetPath = $absDir . $finalname;
  if (!move_uploaded_file((string) $fileData["tmp_name"], $targetPath)) {
    return ["ok" => false, "error" => "Failed to move uploaded image", "filename" => "empty", "debug" => "targetPath: ". $targetPath ." ;"];
  }
  chmod($targetPath, 0644);
  return ["ok" => true, "error" => null, "filename" => $finalname, "debug" => null];
}

function api_key_verify(int $ver = 1): array {
  $apiKey = $_SERVER["HTTP_X_API_KEY"] ?? "";
  if (!is_string($apiKey) || !str_contains($apiKey, ".")) {
    http_response_code(401);
    header("Content-Type: application/json; charset=utf-8");
    exit(json_encode(["message" => "Invalid API key format"]));
  }
  [$keyId, $secret] = explode(".", $providedKey, 2);
  $fetch = DB::query("SELECT orgs_id, hashed, scope FROM api WHERE expiration > UTC_TIMESTAMP() AND id = ?",[$keyId])->fetch_assoc();
  if (!$fetch || !hash_equals((string) $row["hashed"], $secret)) {
    http_response_code(401);
    header("Content-Type: application/json; charset=utf-8");
    exit(json_encode(["message" => "Invalid API key"]));
  }
}

function get_user_theme(): string {
  $tag = SessionManager::webSessionVerify();
  if (!$tag) {
    return "0";
  }
  if (isset($_SESSION["user_theme"]) && ($_SESSION["user_theme_tag"] ?? "") === $tag) {
    return (string) $_SESSION["user_theme"];
  }
  $row = DB::query("SELECT preferences FROM profile WHERE profile_tag = ? LIMIT 1", [$tag])->fetch_assoc();
  $prefs = $row ? (json_decode((string) ($row["preferences"] ?? ""), true) ?: []) : [];
  $theme = (string) ($prefs["themes"] ?? "0");
  $IMMERSIVE = (bool) ($prefs["immersive"] ?? false);
  $_SESSION["immersive"] = $IMMERSIVE;
  $_SESSION["user_theme"] = $theme;
  $_SESSION["user_theme_tag"] = $tag;
  return $theme;
}

function get_mode(): bool {
  $tag = SessionManager::webSessionVerify();
  if (!$tag) {
    return false;
  }
  if (isset($_SESSION["immersive"]) && ($_SESSION["immersive"] ?? "") === $tag) {
    return (string) $_SESSION["immersive"];
  }
  $row = DB::query("SELECT preferences FROM profile WHERE profile_tag = ? LIMIT 1", [$tag])->fetch_assoc();
  $prefs = $row ? (json_decode((string) ($row["preferences"] ?? ""), true) ?: []) : [];
  $IMMERSIVE = (bool) ($prefs["immersive"] ?? false);
  $_SESSION["immersive"] = $IMMERSIVE;
  return $IMMERSIVE;
}
?>