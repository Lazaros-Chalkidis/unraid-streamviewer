<?php
/* ============================================================================
   STREAM VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

declare(strict_types=1);

require_once '/usr/local/emhttp/plugins/dynamix/include/Helpers.php';

final class StreamViewerEndpoint
{

    private const PLUGIN_NAME          = 'streamviewer';
    private const CFG_FILE             = '/boot/config/plugins/streamviewer/streamviewer.cfg';
    private const MAX_SERVERS          = 10;
    private const VALID_TYPES          = ['plex', 'jellyfin', 'emby', 'tofa', 'silo'];
    private const TOFA_API             = '/api/v1';
    private const TOFA_NOW_PLAYING     = '/system/activity/now-playing';
    private const TOFA_SESSIONS        = '/system/playback/sessions';
    private const TOFA_UUID            = '[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}';
    private const SILO_API             = '/api/v2';
    private const SILO_SESSION_ID      = '[A-Za-z0-9_-][A-Za-z0-9._-]{0,127}';
    private const SILO_CONTENT_ID      = '[A-Za-z0-9_][A-Za-z0-9._:-]{0,255}';
    private const SILO_POSTER_PATH     = '#^api/v2/(?:artwork|item-posters)(?:/[A-Za-z0-9_~%-][A-Za-z0-9._~%-]*)+(?:\?[^\s\#]*)?$#D';

    private const PLEX_CLIENT_ID       = 'stream-viewer-unraid';
    private const PLEX_PRODUCT         = 'Stream Viewer for Unraid';

    private const CACHE_DIR            = '/tmp/streamviewer_cache';
    private const NONCE_FILE           = '/tmp/streamviewer_cache/nonce';
    private const NONCE_TTL            = 14400;
    private const NONCE_RENEW          = 300;
    private const RATE_LIMIT_FILE      = '/tmp/streamviewer_cache/rl';
    private const RATE_LIMIT_MAX       = 120;
    private const MICRO_CACHE_MS       = 2000;

    private const HTTP_TIMEOUT         = 7;
    private const HTTP_CONNECT_TIMEOUT = 4;
    private const TOFA_DETAIL_TIMEOUT  = 2;
    private const SILO_DETAIL_TIMEOUT  = 2;
    private const THUMB_MAX_BYTES      = 5 * 1024 * 1024;

    private const REDISCOVER_AFTER     = 3;
    private const SLOW_AFTER_SEC       = 2;
    private const SLOW_SKIP_SEC        = 30;
    private const IDENTITY_RETRY       = 3600;
    private const DOCKER_SOCKET        = '/var/run/docker.sock';

    private const STATS_DB_NAME        = 'streamviewer.db';
    private const STATS_STATE          = '/tmp/streamviewer_cache/stats_state.json';
    private const STATS_DEFAULT_PATH   = '/mnt/user/appdata/Stream-Viewer';
    private const STATS_RETENTION_DAYS = 90;
    private const STATS_PRUNE_RETRY    = 3600;
    private const STATS_SCHEMA_VER     = 11;
    private const STATS_SHORT_PLAY     = 120;
    private const STATS_DOWN_GRACE     = 600;
    private const STATS_HANDOVER       = 60;
    private const GEO_RETRY            = 3600;
    private const STATS_BUSY_TIMEOUT   = 3000;
    private const STATS_MERGE_WINDOW_DEFAULT_MIN = 60;
    private const STATS_MERGE_WINDOW_MAX_MIN     = 1440;
    private const HISTORY_EXPORT_MAX   = 1000;
    private const LIBRARY_CACHE_TTL    = 300;
    private const JF_FOLDERS_TTL       = 3600;
    private const JF_DEVICE_ID         = 'unraid-streamviewer';
    private const JF_CLIENT_VERSION    = '1.0';
    private const DL_DEDUP_SEC         = 600;
    private const DL_ACTIVITY_LIMIT    = 200;
    private const DL_NAME_TRIES        = 5;
    private const LANG_NAMES           = [
        'afr' => 'Afrikaans',   'alb' => 'Albanian',    'sqi' => 'Albanian',    'amh' => 'Amharic',     'ara' => 'Arabic',
        'arm' => 'Armenian',    'hye' => 'Armenian',    'aze' => 'Azerbaijani', 'baq' => 'Basque',      'eus' => 'Basque',
        'bel' => 'Belarusian',  'ben' => 'Bengali',     'bos' => 'Bosnian',     'bul' => 'Bulgarian',   'bur' => 'Burmese',
        'mya' => 'Burmese',     'yue' => 'Cantonese',   'cat' => 'Catalan',     'chi' => 'Chinese',     'zho' => 'Chinese',
        'hrv' => 'Croatian',    'ces' => 'Czech',       'cze' => 'Czech',       'dan' => 'Danish',      'dut' => 'Dutch',
        'nld' => 'Dutch',       'eng' => 'English',     'est' => 'Estonian',    'fil' => 'Filipino',    'fin' => 'Finnish',
        'fra' => 'French',      'fre' => 'French',      'glg' => 'Galician',    'geo' => 'Georgian',    'kat' => 'Georgian',
        'deu' => 'German',      'ger' => 'German',      'ell' => 'Greek',       'gre' => 'Greek',       'guj' => 'Gujarati',
        'heb' => 'Hebrew',      'hin' => 'Hindi',       'hun' => 'Hungarian',   'ice' => 'Icelandic',   'isl' => 'Icelandic',
        'ind' => 'Indonesian',  'gle' => 'Irish',       'ita' => 'Italian',     'jpn' => 'Japanese',    'kan' => 'Kannada',
        'kaz' => 'Kazakh',      'khm' => 'Khmer',       'kor' => 'Korean',      'kur' => 'Kurdish',     'lao' => 'Lao',
        'lat' => 'Latin',       'lav' => 'Latvian',     'lit' => 'Lithuanian',  'mac' => 'Macedonian',  'mkd' => 'Macedonian',
        'may' => 'Malay',       'msa' => 'Malay',       'mal' => 'Malayalam',   'mlt' => 'Maltese',     'cmn' => 'Mandarin',
        'mar' => 'Marathi',     'mon' => 'Mongolian',   'nep' => 'Nepali',      'nob' => 'Norwegian',   'nor' => 'Norwegian',
        'fas' => 'Persian',     'per' => 'Persian',     'pol' => 'Polish',      'por' => 'Portuguese',  'nno' => 'Norwegian Nynorsk',
        'pan' => 'Punjabi',     'ron' => 'Romanian',    'rum' => 'Romanian',    'rus' => 'Russian',     'srp' => 'Serbian',
        'sin' => 'Sinhala',     'slk' => 'Slovak',      'slo' => 'Slovak',      'slv' => 'Slovenian',   'spa' => 'Spanish',
        'swa' => 'Swahili',     'swe' => 'Swedish',     'tgl' => 'Tagalog',     'tam' => 'Tamil',       'tel' => 'Telugu',
        'tha' => 'Thai',        'tur' => 'Turkish',     'ukr' => 'Ukrainian',   'urd' => 'Urdu',        'uzb' => 'Uzbek',
        'vie' => 'Vietnamese',  'cym' => 'Welsh',       'wel' => 'Welsh',       'zul' => 'Zulu',
    ];

    private bool $verifySsl = false;
    private ?array $cfgCache = null;
    private ?\SQLite3 $db = null;

    public function __construct()
    {
        if (!is_dir(self::CACHE_DIR)) {
            @mkdir(self::CACHE_DIR, 0700, true);
        }
        $this->verifySsl = (($this->loadCfg()['VERIFY_SSL'] ?? '0') === '1');
    }

    public function cronPoll(): int
    {
        $cfg = $this->loadCfg();

        if (($cfg['STATS_ENABLED'] ?? '0') !== '1') return 0;
        try { $this->pruneOldStats(); } catch (\Throwable $e) {  }

        $servers = $this->getEnabledServers($cfg);
        if (empty($servers)) return 0;

        [$sessions, $down] = $this->collectSessions($servers, $this->fetchAllSessionsParallel($servers));

        try { $this->recordSessions($sessions, $down); } catch (\Throwable $e) {  }

        $state = $this->statsState();
        $geoAt = (int)($state['geo'] ?? 0);
        if (($cfg['STATS_GEO_LOOKUP'] ?? '0') === '1' && $geoAt > 0 && $geoAt <= time() && ($db = $this->openDb()) !== null) {
            $more = null;
            try { $more = $this->resolveGeoIps($db); } catch (\Throwable $e) {  }
            if ($more === null) {
                $wait = min(86400, max(self::GEO_RETRY, 2 * (int)($state['geo_wait'] ?? 0)));
                $this->saveStatsState($db, time() + $wait, $wait);
            } else {
                $this->saveStatsState($db, $more ? 1 : 0);
            }
        }
        try { $this->recordDownloads($servers); } catch (\Throwable $e) {  }

        return count($sessions);
    }

    public function headerCount(): int
    {
        $servers    = $this->getEnabledServers($this->loadCfg());
        [$sessions] = $this->collectSessions($servers, $this->fetchAllSessionsParallel($servers, false));
        $this->cachePut(self::CACHE_DIR . '/header_count', (string)count($sessions));
        return count($sessions);
    }

    private function collectSessions(array $servers, array $results): array
    {
        $sessions = [];
        $down     = [];
        $seen     = [];
        foreach ($results as $i => $result) {
            $srv = $servers[$i] ?? [];
            if (!($result['ok'] ?? false)) $down[(int)($srv['id'] ?? 0)] = true;

            $srvUrl = rtrim((string)($srv['url'] ?? ''), '/');
            foreach ($result['sessions'] ?? [] as $s) {
                $type = (string)($s['server_type'] ?? '');
                $key  = (string)($s['session_key'] ?? $s['session_id'] ?? '');
                if ($key === '') { $sessions[] = $s; continue; }
                $fp = $type . '|' . $srvUrl . '|' . $key;
                if (isset($seen[$fp])) continue;
                $seen[$fp] = true;
                $sessions[] = $s;
            }
        }
        return [$sessions, $down];
    }

    private function loadCfg(): array
    {
        if ($this->cfgCache !== null) return $this->cfgCache;
        $cfg = @parse_plugin_cfg(self::PLUGIN_NAME, true);
        $this->cfgCache = is_array($cfg) ? $cfg : [];
        return $this->cfgCache;
    }

    public static function serverName($v, string $fallback = ''): string
    {
        $v = (string)$v;
        do {
            $prev = $v;
            $v = html_entity_decode($v, ENT_QUOTES, 'UTF-8');
            $v = (string)preg_replace('/[\x00-\x1F\x7F<>]/', '', $v);
            $v = str_replace('${', '{', $v);
        } while ($v !== $prev);
        $v = trim($v);
        $v = preg_replace('/^(.{0,64}).*/su', '$1', $v) ?? substr($v, 0, 64);
        return $v !== '' ? $v : $fallback;
    }

    public static function iniValue($v): string
    {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], (string)$v);
    }

    public static function writeCfgFile(string $ini): bool
    {
        if (@file_get_contents(self::CFG_FILE) === $ini) return true;

        $dir = dirname(self::CFG_FILE);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return false;

        $tmp = self::CFG_FILE . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $ini, LOCK_EX) === false) return false;
        $mode = @fileperms(self::CFG_FILE);
        @chmod($tmp, $mode !== false ? ($mode & 0777) : 0600);

        if (!@rename($tmp, self::CFG_FILE)) {
            @unlink($tmp);
            return false;
        }
        return true;
    }

    public static function pluginVersion(): string
    {
        static $ver = null;
        if ($ver !== null) return $ver;

        $ver = trim((string)@file_get_contents('/usr/local/emhttp/plugins/' . self::PLUGIN_NAME . '/VERSION'));

        if ($ver === '') {
            $plg = @file_get_contents('/boot/config/plugins/' . self::PLUGIN_NAME . '.plg');
            if ($plg && preg_match('/<!ENTITY\s+version\s+"([^"]+)"/i', $plg, $m)) $ver = $m[1];
        }
        if ($ver === '') {
            $txz = @glob('/boot/config/plugins/' . self::PLUGIN_NAME . '/' . self::PLUGIN_NAME . '-*.txz');
            if ($txz && preg_match('/-(\d{4}\.\d{2}\.\d{2}[a-z]?)/', basename(end($txz)), $m)) $ver = $m[1];
        }
        if ($ver === '') {
            $pkgs = @glob('/var/log/packages/' . self::PLUGIN_NAME . '-*');
            if ($pkgs && preg_match('/-(\d{4}\.\d{2}\.\d{2}[a-z]?)/', basename(end($pkgs)), $m)) $ver = $m[1];
        }
        if ($ver === '') $ver = 'dev';

        return $ver;
    }

    public static function lightTheme(): bool
    {
        $theme = parse_plugin_cfg('dynamix', true)['display']['theme'] ?? '';
        return is_string($theme) && in_array(strtok($theme, '-'), ['white', 'azure'], true);
    }

    public static function assetVer(): string
    {
        return '?v=' . rawurlencode(self::pluginVersion());
    }

    private function mediaAuthHeaders(string $type, string $token): array
    {
        if ($type === 'tofa' || $type === 'silo') {
            return ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'];
        }
        if ($type === 'emby') {
            return ['X-Emby-Token' => $token, 'Accept' => 'application/json'];
        }
        return [
            'Authorization' => 'MediaBrowser Client="Stream Viewer", Device="Unraid",'
                             . ' DeviceId="' . self::JF_DEVICE_ID . '",'
                             . ' Version="' . self::JF_CLIENT_VERSION . '",'
                             . ' Token="' . rawurlencode($token) . '"',
            'Accept'        => 'application/json',
        ];
    }

    public static function statsDirOrNull($dir): ?string
    {
        $dir = rtrim(trim((string)$dir), '/');
        if ($dir === '') $dir = rtrim(self::STATS_DEFAULT_PATH, '/');
        if (strncmp($dir, '/mnt/', 5) !== 0) return null;
        if (strpos($dir, '..') !== false) return null;
        if (preg_match('/[<>\x00-\x1F\x7F]/', $dir)) return null;
        return $dir;
    }

    public static function activeServerTypes(): array
    {
        static $cached = null;
        if ($cached !== null) return $cached;

        $cfg = @parse_plugin_cfg(self::PLUGIN_NAME, true);
        if (!is_array($cfg)) $cfg = [];

        $set = [];

        for ($i = 1; $i <= self::MAX_SERVERS; $i++) {
            if (($cfg["SERVER{$i}_ENABLED"] ?? '0') !== '1') continue;
            $t = (string)($cfg["SERVER{$i}_TYPE"] ?? '');
            if (in_array($t, self::VALID_TYPES, true)) $set[$t] = true;
        }

        $dir = ($cfg['STATS_ENABLED'] ?? '0') === '1'
            ? self::statsDirOrNull($cfg['STATS_DB_PATH'] ?? '')
            : null;

        if ($dir !== null) {
            $dbPath = $dir . '/' . self::STATS_DB_NAME;
            if (is_file($dbPath)) {
                try {
                    $db = new \SQLite3($dbPath, SQLITE3_OPEN_READONLY);
                    $db->busyTimeout(1000);
                    $res = @$db->query("
                        SELECT DISTINCT server_type FROM watch_history
                        WHERE server_type IS NOT NULL AND server_type != ''
                        UNION
                        SELECT DISTINCT server_type FROM active_sessions
                        WHERE server_type IS NOT NULL AND server_type != ''
                        UNION
                        SELECT DISTINCT server_type FROM download_history
                        WHERE server_type IS NOT NULL AND server_type != ''
                    ");
                    if ($res !== false) {
                        while ($r = $res->fetchArray(SQLITE3_NUM)) {
                            $t = (string)$r[0];
                            if (in_array($t, self::VALID_TYPES, true)) $set[$t] = true;
                        }
                    }
                    $db->close();
                } catch (\Throwable $e) {

                }
            }
        }

        $out = [];
        foreach (self::VALID_TYPES as $t) {
            if (isset($set[$t])) $out[] = $t;
        }
        return $cached = $out;
    }

    private function statsDbDir(): ?string
    {
        $cfg = $this->loadCfg();
        if (($cfg['STATS_ENABLED'] ?? '0') !== '1') return null;

        $dir = self::statsDirOrNull($cfg['STATS_DB_PATH'] ?? '');
        if ($dir === null || !self::onMountedDisk($dir)) return null;

        if (!is_dir($dir)) {
            if (php_sapi_name() !== 'cli') return null;
            @mkdir($dir, 0700, true);
            if (!is_dir($dir)) return null;
        }

        return $dir;
    }

    public static function onMountedDisk(string $dir): bool
    {
        $best = '';
        $type = '';
        foreach ((array)@file('/proc/mounts', FILE_IGNORE_NEW_LINES) as $line) {
            $f = explode(' ', (string)$line);
            if (count($f) < 3) continue;
            $mp = stripcslashes($f[1]);
            if (strlen($mp) < strlen($best)) continue;
            if ($dir === $mp || strncmp($dir, $mp . '/', strlen($mp) + 1) === 0) {
                $best = $mp;
                $type = $f[2];
            }
        }
        return strncmp($best, '/mnt/', 5) === 0 && !in_array($type, ['tmpfs', 'ramfs', 'rootfs'], true);
    }

    private function statsDbFile(): ?string
    {
        $cfg = $this->loadCfg();
        if (($cfg['STATS_ENABLED'] ?? '0') !== '1') return null;
        $dir = self::statsDirOrNull($cfg['STATS_DB_PATH'] ?? '');
        return $dir === null ? null : $dir . '/' . self::STATS_DB_NAME;
    }

    private function statsState(): ?array
    {
        $file = $this->statsDbFile();
        if ($file === null) return null;
        $st = @json_decode((string)@file_get_contents(self::STATS_STATE), true);
        return (is_array($st) && ($st['db'] ?? '') === $file && isset($st['oldest'])) ? $st : null;
    }

    private function saveStatsState(\SQLite3 $db, ?int $geo = null, int $wait = 0, array $set = []): void
    {
        $prev = $this->statsState();
        $last = @$db->querySingle("SELECT user, title, ended_at FROM watch_history ORDER BY ended_at DESC LIMIT 1", true);
        if (!$last || (int)($last['ended_at'] ?? 0) <= 0) {
            $last = @$db->querySingle("SELECT user, title, last_seen AS ended_at FROM active_sessions ORDER BY last_seen DESC LIMIT 1", true);
        }
        $json = (string)json_encode([
            'db'       => (string)$this->statsDbFile(),
            'active'   => (int)@$db->querySingle("SELECT COUNT(*) FROM active_sessions"),
            'last'     => $last ?: null,
            'geo'      => $geo ?? (int)($prev['geo'] ?? 1),
            'geo_wait' => $geo !== null ? $wait : (int)($prev['geo_wait'] ?? 0),
            'oldest'   => (int)@$db->querySingle("
                SELECT MIN(at) FROM (SELECT MIN(ended_at) AS at FROM watch_history WHERE ended_at > 0
                                     UNION ALL SELECT MIN(downloaded_at) FROM download_history)
            "),
            'pruned'   => (int)($set['pruned'] ?? $prev['pruned'] ?? 0),
            'servers'  => (string)($set['servers'] ?? $prev['servers'] ?? ''),
        ]);
        if ($json !== (string)@file_get_contents(self::STATS_STATE)) $this->cachePut(self::STATS_STATE, $json);
    }

    private function lastActivity(): ?array
    {
        $la = $this->statsState()['last'] ?? null;
        if (!is_array($la) || (int)($la['ended_at'] ?? 0) <= 0) return null;

        $ago = max(0, time() - (int)$la['ended_at']);
        if ($ago >= 86400 * 30) return null;

        if ($ago < 60)        $agoStr = $ago . 's ago';
        elseif ($ago < 3600)  $agoStr = floor($ago / 60) . 'm ago';
        elseif ($ago < 86400) $agoStr = floor($ago / 3600) . 'h ago';
        else                  $agoStr = floor($ago / 86400) . 'd ago';

        return [
            'user'  => (string)($la['user'] ?? ''),
            'title' => (string)($la['title'] ?? ''),
            'ago'   => $agoStr,
        ];
    }

    private function openDb(): ?\SQLite3
    {
        if ($this->db !== null) return $this->db;

        $dir = $this->statsDbDir();
        if ($dir === null) return null;

        $dbFile = $dir . '/' . self::STATS_DB_NAME;

        try {
            $db = new \SQLite3($dbFile);
        } catch (\Exception $e) {
            return null;
        }

        $db->busyTimeout(self::STATS_BUSY_TIMEOUT);
        if (@$db->querySingle('SELECT COUNT(*) FROM sqlite_master') === false) {
            @$db->close();
            return null;
        }
        $db->exec('PRAGMA journal_mode = WAL');
        $db->exec('PRAGMA synchronous  = NORMAL');
        $db->exec('PRAGMA foreign_keys = OFF');

        if ((@fileperms($dbFile) & 0777) !== 0600) @chmod($dbFile, 0600);

        if (!@$db->querySingle("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'watch_history'")) {
            $this->statsCreateBaseTables($db);
        }

        $migrated = $this->runMigrations($db);

        $this->db = $db;
        $this->syncServerNames($db, $migrated);
        return $db;
    }

    private function syncServerNames(\SQLite3 $db, bool $migrated): void
    {
        $cfg     = $this->loadCfg();
        $servers = [];
        for ($i = 1; $i <= self::MAX_SERVERS; $i++) {
            $type = (string)($cfg["SERVER{$i}_TYPE"] ?? '');
            if (!in_array($type, self::VALID_TYPES, true)) continue;
            $id = (int)($cfg["SERVER{$i}_ID"] ?? 0);
            $servers[] = [
                'id'    => $id ?: $i,
                'saved' => $id > 0,
                'type'  => $type,
                'name'  => $this->sanitizeStr(self::serverName($cfg["SERVER{$i}_NAME"] ?? '', "Server {$i}")),
            ];
        }

        $mark = hash('sha256', serialize($servers));
        if (!$migrated && ($this->statsState()['servers'] ?? '') === $mark) return;

        $done = $this->inTransaction($db, function() use ($db, $servers) {
            foreach ($servers as $srv) {
                if (!$srv['saved']) continue;
                foreach (['watch_history' => 'server_id', 'active_sessions' => 'server_id', 'download_history' => 'server_index'] as $table => $column) {
                    $this->runSql($db, "UPDATE {$table} SET server_name = :name
                                        WHERE {$column} = :id AND server_type = :type AND server_name != :name",
                        [':name' => $srv['name'], ':id' => $srv['id'], ':type' => $srv['type']]);
                }
            }
            foreach ($servers as $srv) {
                $this->adoptHistory($db, $srv, array_filter($servers, fn($s) => $s['type'] === $srv['type']));
            }
        });
        if ($done) $this->saveStatsState($db, set: ['servers' => $mark]);
    }

    private function adoptHistory(\SQLite3 $db, array $srv, array $sameType): void
    {
        ['id' => $id, 'type' => $type] = $srv;
        $known = $db->querySingle("
            SELECT 1 FROM watch_history WHERE server_id = {$id} AND server_type = '{$type}'
            UNION ALL SELECT 1 FROM download_history WHERE server_index = {$id} AND server_type = '{$type}' LIMIT 1
        ");
        $from  = $known ? '= 0' : 'NOT IN (' . $this->serverIdList($sameType) . ')';
        $named = 'server_type = :type AND server_name = :name';
        $bind  = [':type' => $type, ':name' => $srv['name']];

        $stmt = $db->prepare("SELECT session_key, session_id, title FROM active_sessions WHERE {$named} AND server_id {$from}");
        foreach ($bind as $name => $value) $stmt->bindValue($name, $value);
        $res  = $stmt->execute();
        $open = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $open[] = $row;
        $stmt->close();
        foreach ($open as $row) {
            $key = $this->statsSessionKey(['server_type' => $type, 'server_id' => $id] + $row);
            $this->runSql($db, 'UPDATE active_sessions SET server_id = :id, session_key = :new WHERE session_key = :old',
                [':id' => $id, ':new' => $key, ':old' => $row['session_key']]);
        }

        $this->runSql($db, "UPDATE watch_history SET server_id = :id WHERE {$named} AND server_id {$from}", $bind + [':id' => $id]);
        if (!$known) {
            $this->runSql($db, "UPDATE OR IGNORE download_history SET server_index = :id WHERE {$named} AND server_index {$from}", $bind + [':id' => $id]);
        }
    }

    private function runStmt(\SQLite3Stmt $stmt): void
    {
        if ($stmt->execute() === false) throw new \RuntimeException('SQLite');
    }

    private function runSql(\SQLite3 $db, string $sql, array $values = []): void
    {
        $stmt = $db->prepare($sql);
        foreach ($values as $name => $value) $stmt->bindValue($name, $value);
        $this->runStmt($stmt);
        $stmt->close();
    }

    private function inTransaction(\SQLite3 $db, callable $work): bool
    {
        if (!$db->exec('BEGIN IMMEDIATE')) return false;
        try {
            $work();
            if ($db->exec('COMMIT')) return true;
        } catch (\Throwable $e) {
        }
        @$db->exec('ROLLBACK');
        return false;
    }

    private function statsDb(): \SQLite3
    {
        $db = $this->openDb();
        if ($db === null) {
            $on = ($this->loadCfg()['STATS_ENABLED'] ?? '0') === '1';
            $this->json(['error' => $on ? 'The statistics database is not available' : 'Stats not enabled'], 400);
        }
        return $db;
    }

    private function getSchemaVersion(\SQLite3 $db): int
    {

        $r = @$db->querySingle("SELECT val FROM sv_meta WHERE key='schema_version'");
        return (int)$r;
    }

    private function setSchemaVersion(\SQLite3 $db, int $ver): void
    {
        $stmt = @$db->prepare("INSERT OR REPLACE INTO sv_meta(key,val) VALUES('schema_version', :ver)");
        if ($stmt === false) return;
        $stmt->bindValue(':ver', (string)$ver, SQLITE3_TEXT);
        $stmt->execute();
    }

    private function statsCreateBaseTables(\SQLite3 $db): void
    {
        $db->exec('BEGIN EXCLUSIVE');
        $db->exec("
            CREATE TABLE IF NOT EXISTS active_sessions (
                session_key   TEXT PRIMARY KEY,
                session_id    TEXT NOT NULL DEFAULT '',
                user          TEXT NOT NULL DEFAULT 'Unknown',
                title         TEXT NOT NULL DEFAULT '',
                media_type    TEXT NOT NULL DEFAULT 'video',
                server_name   TEXT NOT NULL DEFAULT '',
                server_type   TEXT NOT NULL DEFAULT '',
                play_type     TEXT NOT NULL DEFAULT 'direct_play',
                ip_address    TEXT NOT NULL DEFAULT '',
                device        TEXT NOT NULL DEFAULT '',
                quality       TEXT NOT NULL DEFAULT '',
                bandwidth_kbps INTEGER NOT NULL DEFAULT 0,
                duration_ms   INTEGER NOT NULL DEFAULT 0,
                progress_ms   INTEGER NOT NULL DEFAULT 0,
                first_seen    INTEGER NOT NULL DEFAULT 0,
                last_seen     INTEGER NOT NULL DEFAULT 0
            )
        ");
        $db->exec("
            CREATE TABLE IF NOT EXISTS watch_history (
                id           INTEGER PRIMARY KEY AUTOINCREMENT,
                session_key  TEXT NOT NULL,
                user         TEXT NOT NULL DEFAULT 'Unknown',
                title        TEXT NOT NULL DEFAULT '',
                media_type   TEXT NOT NULL DEFAULT 'video',
                server_name  TEXT NOT NULL DEFAULT '',
                server_type  TEXT NOT NULL DEFAULT '',
                play_type    TEXT NOT NULL DEFAULT 'direct_play',
                ip_address   TEXT NOT NULL DEFAULT '',
                device       TEXT NOT NULL DEFAULT '',
                quality      TEXT NOT NULL DEFAULT '',
                bandwidth_kbps INTEGER NOT NULL DEFAULT 0,
                duration_sec INTEGER NOT NULL DEFAULT 0,
                started_at   INTEGER NOT NULL DEFAULT 0,
                ended_at     INTEGER NOT NULL DEFAULT 0
            )
        ");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_wh_ended   ON watch_history(ended_at)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_wh_user    ON watch_history(user)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_wh_server  ON watch_history(server_type)");

        $db->exec("
            CREATE TABLE IF NOT EXISTS library_cache (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                server_index  INTEGER NOT NULL,
                server_name   TEXT NOT NULL DEFAULT '',
                server_type   TEXT NOT NULL DEFAULT '',
                library_id    TEXT NOT NULL DEFAULT '',
                library_name  TEXT NOT NULL DEFAULT '',
                library_type  TEXT NOT NULL DEFAULT '',
                total_items   INTEGER NOT NULL DEFAULT 0,
                episode_count INTEGER NOT NULL DEFAULT 0,
                synced_at     INTEGER NOT NULL DEFAULT 0,
                UNIQUE(server_index, library_id)
            )
        ");
        $db->exec("
            CREATE TABLE IF NOT EXISTS recently_added (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                server_index  INTEGER NOT NULL,
                server_name   TEXT NOT NULL DEFAULT '',
                server_type   TEXT NOT NULL DEFAULT '',
                title         TEXT NOT NULL DEFAULT '',
                media_type    TEXT NOT NULL DEFAULT '',
                library_name  TEXT NOT NULL DEFAULT '',
                added_at      INTEGER NOT NULL DEFAULT 0,
                synced_at     INTEGER NOT NULL DEFAULT 0
            )
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS sv_meta (
                key TEXT PRIMARY KEY,
                val TEXT NOT NULL DEFAULT ''
            )
        ");

        $this->setSchemaVersion($db, 1);
        $db->exec('COMMIT');
    }

    private function createDownloadTable(\SQLite3 $db): void
    {
        $db->exec("
            CREATE TABLE IF NOT EXISTS download_history (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                server_index  INTEGER NOT NULL DEFAULT 0,
                server_name   TEXT NOT NULL DEFAULT '',
                server_type   TEXT NOT NULL DEFAULT '',
                activity_id   INTEGER NOT NULL DEFAULT 0,
                user_id       TEXT NOT NULL DEFAULT '',
                user          TEXT NOT NULL DEFAULT 'Unknown',
                item_id       TEXT NOT NULL DEFAULT '',
                title         TEXT NOT NULL DEFAULT '',
                series        TEXT NOT NULL DEFAULT '',
                media_type    TEXT NOT NULL DEFAULT 'video',
                device        TEXT NOT NULL DEFAULT '',
                downloaded_at INTEGER NOT NULL DEFAULT 0,
                UNIQUE(server_index, activity_id)
            )
        ");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_dl_at   ON download_history(downloaded_at)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_dl_user ON download_history(user, downloaded_at)");
    }

    private function runMigrations(\SQLite3 $db): bool
    {

        @$db->exec("CREATE TABLE IF NOT EXISTS sv_meta (key TEXT PRIMARY KEY, val TEXT NOT NULL DEFAULT '')");

        $currentVer = $this->getSchemaVersion($db);
        if ($currentVer >= self::STATS_SCHEMA_VER) return false;

        $migrations = [

            2 => function(\SQLite3 $db) {
                @$db->exec("
                    CREATE TABLE IF NOT EXISTS library_cache (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        server_index INTEGER NOT NULL, server_name TEXT NOT NULL DEFAULT '',
                        server_type TEXT NOT NULL DEFAULT '', library_id TEXT NOT NULL DEFAULT '',
                        library_name TEXT NOT NULL DEFAULT '', library_type TEXT NOT NULL DEFAULT '',
                        total_items INTEGER NOT NULL DEFAULT 0, episode_count INTEGER NOT NULL DEFAULT 0,
                        synced_at INTEGER NOT NULL DEFAULT 0, UNIQUE(server_index, library_id)
                    )
                ");
                @$db->exec("
                    CREATE TABLE IF NOT EXISTS recently_added (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        server_index INTEGER NOT NULL, server_name TEXT NOT NULL DEFAULT '',
                        server_type TEXT NOT NULL DEFAULT '', title TEXT NOT NULL DEFAULT '',
                        media_type TEXT NOT NULL DEFAULT '', library_name TEXT NOT NULL DEFAULT '',
                        added_at INTEGER NOT NULL DEFAULT 0, synced_at INTEGER NOT NULL DEFAULT 0
                    )
                ");
            },

            3 => function(\SQLite3 $db) {
                @$db->exec("ALTER TABLE recently_added ADD COLUMN type_label TEXT NOT NULL DEFAULT ''");
            },

            4 => function(\SQLite3 $db) {
                @$db->exec("ALTER TABLE active_sessions ADD COLUMN stream_resolution TEXT NOT NULL DEFAULT ''");
                @$db->exec("ALTER TABLE active_sessions ADD COLUMN media_duration_ms INTEGER NOT NULL DEFAULT 0");
                @$db->exec("ALTER TABLE watch_history ADD COLUMN stream_resolution TEXT NOT NULL DEFAULT ''");
                @$db->exec("ALTER TABLE watch_history ADD COLUMN media_duration_ms INTEGER NOT NULL DEFAULT 0");
            },

            5 => function(\SQLite3 $db) {
                @$db->exec("
                    CREATE TABLE IF NOT EXISTS ip_geo_cache (
                        ip           TEXT PRIMARY KEY,
                        country_code TEXT NOT NULL DEFAULT '',
                        country      TEXT NOT NULL DEFAULT '',
                        region       TEXT NOT NULL DEFAULT '',
                        city         TEXT NOT NULL DEFAULT '',
                        lat          REAL NOT NULL DEFAULT 0,
                        lon          REAL NOT NULL DEFAULT 0,
                        cached_at    INTEGER NOT NULL DEFAULT 0
                    )
                ");
            },

            6 => function(\SQLite3 $db) {
                if (!$this->inTransaction($db, fn() => $this->mergeOldPlays($db))) throw new \RuntimeException('schema 6');
            },

            7 => function(\SQLite3 $db) {
                @$db->exec("UPDATE watch_history  SET media_type = 'track' WHERE media_type = 'audio'");
                @$db->exec("UPDATE active_sessions SET media_type = 'track' WHERE media_type = 'audio'");
            },

            8 => function(\SQLite3 $db) {
                $this->createDownloadTable($db);
            },

            9 => function(\SQLite3 $db) {
                $this->addColumns($db, [
                    'active_sessions' => ['paused_sec INTEGER NOT NULL DEFAULT 0'],
                    'watch_history'   => ['short_plays INTEGER NOT NULL DEFAULT 0', 'short_sec INTEGER NOT NULL DEFAULT 0'],
                ]);
                @$db->exec("UPDATE watch_history SET short_plays = 1, short_sec = duration_sec
                            WHERE short_plays = 0 AND duration_sec > 0 AND duration_sec < " . self::STATS_SHORT_PLAY);
            },

            10 => function(\SQLite3 $db) {
                $play = ['server_id INTEGER NOT NULL DEFAULT 0', "library_id TEXT NOT NULL DEFAULT ''", 'year INTEGER NOT NULL DEFAULT 0'];
                $this->addColumns($db, [
                    'active_sessions' => $play,
                    'watch_history'   => array_merge($play, ["spans TEXT NOT NULL DEFAULT ''"]),
                    'recently_added'  => ["library_id TEXT NOT NULL DEFAULT ''", 'year INTEGER NOT NULL DEFAULT 0', "play_title TEXT NOT NULL DEFAULT ''"],
                ]);
            },

            11 => function(\SQLite3 $db) {
                $this->addColumns($db, ['library_cache' => ['played INTEGER']]);
            },
        ];

        foreach ($migrations as $ver => $fn) {
            if ($currentVer < $ver) {
                try {
                    $fn($db);
                } catch (\RuntimeException $e) {
                    return false;
                } catch (\Throwable $e) {

                }
                $this->setSchemaVersion($db, $ver);
            }
        }
        return true;
    }

    private function addColumns(\SQLite3 $db, array $tables): void
    {
        foreach ($tables as $table => $columns) {
            foreach ($columns as $column) {
                if (!@$db->exec("ALTER TABLE {$table} ADD COLUMN {$column}") && stripos($db->lastErrorMsg(), 'duplicate column') === false) {
                    throw new \RuntimeException('schema');
                }
            }
        }
    }

    private function mergeOldPlays(\SQLite3 $db): void
    {
        $windowSec = self::STATS_MERGE_WINDOW_DEFAULT_MIN * 60;

        $res = $db->query("
            SELECT id, user, title, server_name, server_type,
                   started_at, ended_at, duration_sec
            FROM watch_history
            ORDER BY user, title, server_name, server_type, started_at ASC
        ");

        $rows = [];
        while ($r = $res->fetchArray(SQLITE3_ASSOC)) $rows[] = $r;

        $updates  = [];
        $toDelete = [];
        $prev = null;
        foreach ($rows as $r) {
            $sameIdentity = $prev !== null
                && $r['user']        === $prev['user']
                && $r['title']       === $prev['title']
                && $r['server_name'] === $prev['server_name']
                && $r['server_type'] === $prev['server_type'];
            $gap = $prev !== null ? ((int)$r['started_at'] - (int)$prev['ended_at']) : PHP_INT_MAX;
            if ($sameIdentity && $gap <= $windowSec) {

                $prev['ended_at']     = max((int)$prev['ended_at'], (int)$r['ended_at']);
                $prev['duration_sec'] = (int)$prev['duration_sec'] + (int)$r['duration_sec'];
                $updates[(int)$prev['id']] = [
                    'ended_at'     => $prev['ended_at'],
                    'duration_sec' => $prev['duration_sec'],
                ];
                $toDelete[] = (int)$r['id'];
            } else {
                $prev = $r;
            }
        }
        if (empty($updates)) return;

        $upd = $db->prepare("UPDATE watch_history SET ended_at = :e, duration_sec = :d WHERE id = :id");
        foreach ($updates as $id => $u) {
            $upd->bindValue(':e',  $u['ended_at'],     SQLITE3_INTEGER);
            $upd->bindValue(':d',  $u['duration_sec'], SQLITE3_INTEGER);
            $upd->bindValue(':id', $id,                SQLITE3_INTEGER);
            $this->runStmt($upd);
            $upd->reset();
        }
        $upd->close();

        $del = $db->prepare("DELETE FROM watch_history WHERE id = :id");
        foreach ($toDelete as $id) {
            $del->bindValue(':id', $id, SQLITE3_INTEGER);
            $this->runStmt($del);
            $del->reset();
        }
        $del->close();
    }

    private function recordSessions(array $sessions, array $down = []): void
    {
        $state = $this->statsState();
        if (empty($sessions) && $state !== null && (int)($state['active'] ?? 1) === 0) return;

        $db = $this->openDb();
        if ($db === null) return;

        $closed = 0;
        $saved  = $this->inTransaction($db, function() use ($db, $sessions, $down, &$closed) {
            $closed = $this->storeSessions($db, $sessions, $down);
        });
        if ($saved) $this->saveStatsState($db, $closed > 0 ? 1 : null);
    }

    private function storeSessions(\SQLite3 $db, array $sessions, array $down): int
    {
        $now = time();
        $cfg = $this->loadCfg();
        $anonymize = (($cfg['STATS_ANONYMIZE_IP'] ?? '0') === '1');

        $minDurationSec = 30;

        $mergeWindowMin = (int)($cfg['STATS_MERGE_WINDOW_MIN'] ?? self::STATS_MERGE_WINDOW_DEFAULT_MIN);
        if ($mergeWindowMin < 0) $mergeWindowMin = 0;
        if ($mergeWindowMin > self::STATS_MERGE_WINDOW_MAX_MIN) $mergeWindowMin = self::STATS_MERGE_WINDOW_MAX_MIN;
        $mergeWindowSec = $mergeWindowMin * 60;

        $stale = $db->prepare("UPDATE active_sessions SET session_key = session_key || '|' || last_seen WHERE last_seen < :t");
        $stale->bindValue(':t', $now - self::STATS_DOWN_GRACE, SQLITE3_INTEGER);
        $this->runStmt($stale);
        $stale->close();

        $other = $db->prepare("
            UPDATE active_sessions SET session_key = session_key || '|' || last_seen
            WHERE session_key = :sk AND last_seen < :now
              AND ((user != :user AND 'Unknown' NOT IN (user, :user)) OR (year != :year AND 0 NOT IN (year, :year)))
        ");
        $other->bindValue(':now', $now, SQLITE3_INTEGER);

        $currentKeys = [];
        foreach ($sessions as $s) {
            $key = $this->statsSessionKey($s);
            $currentKeys[$key] = true;

            $other->bindValue(':sk',   $key,                              SQLITE3_TEXT);
            $other->bindValue(':user', (string)($s['user'] ?? 'Unknown'), SQLITE3_TEXT);
            $other->bindValue(':year', (int)($s['year'] ?? 0),            SQLITE3_INTEGER);
            $this->runStmt($other);
            $other->reset();

            $ip = $anonymize ? $this->anonymizeIp((string)($s['ip_address'] ?? ''))
                             : (string)($s['ip_address'] ?? '');

            $stmt = $db->prepare("
                INSERT INTO active_sessions
                    (session_key, session_id, user, title, media_type, server_name, server_type,
                     play_type, ip_address, device, quality, bandwidth_kbps, duration_ms,
                     progress_ms, first_seen, last_seen, stream_resolution, media_duration_ms,
                     server_id, library_id, year)
                VALUES (:sk, :sid, :user, :title, :mt, :sn, :st, :pt, :ip, :dev,
                        :qual, :bw, :dur, :prog, :now, :now, :sres, :mdur, :srv, :lib, :year)
                ON CONFLICT(session_key) DO UPDATE SET
                    user        = CASE WHEN user = 'Unknown' THEN :user ELSE user END,
                    library_id  = CASE WHEN :lib = '' THEN library_id ELSE :lib END,
                    year        = CASE WHEN :year = 0 THEN year ELSE :year END,
                    paused_sec  = paused_sec + CASE WHEN :paused = 1 THEN MAX(0, :now - last_seen) ELSE 0 END,
                    progress_ms = :prog,
                    duration_ms = :dur,
                    last_seen   = :now,
                    play_type   = :pt,
                    ip_address  = CASE WHEN :anon = 1 THEN :ip ELSE ip_address END,
                    quality     = :qual,
                    bandwidth_kbps = CASE WHEN :paused = 1 THEN bandwidth_kbps ELSE :bw END,
                    stream_resolution = :sres,
                    media_duration_ms = :mdur
            ");
            $stmt->bindValue(':sk',    $key,                                    SQLITE3_TEXT);
            $stmt->bindValue(':sid',   (string)($s['session_id'] ?? ''),        SQLITE3_TEXT);
            $stmt->bindValue(':user',  (string)($s['user'] ?? 'Unknown'),       SQLITE3_TEXT);
            $stmt->bindValue(':title', (string)($s['title'] ?? ''),             SQLITE3_TEXT);
            $stmt->bindValue(':mt',    (string)($s['media_type'] ?? 'video'),   SQLITE3_TEXT);
            $stmt->bindValue(':sn',    (string)($s['server_name'] ?? ''),       SQLITE3_TEXT);
            $stmt->bindValue(':st',    (string)($s['server_type'] ?? ''),       SQLITE3_TEXT);
            $stmt->bindValue(':pt',    (string)($s['play_type'] ?? 'direct_play'), SQLITE3_TEXT);
            $stmt->bindValue(':ip',    $ip,                                     SQLITE3_TEXT);
            $stmt->bindValue(':dev',   (string)($s['device'] ?? ''),            SQLITE3_TEXT);
            $stmt->bindValue(':qual',  (string)($s['quality'] ?? ''),           SQLITE3_TEXT);
            $stmt->bindValue(':bw',    (int)($s['bandwidth_kbps'] ?? 0),        SQLITE3_INTEGER);
            $stmt->bindValue(':dur',   (int)($s['duration_ms'] ?? 0),           SQLITE3_INTEGER);
            $stmt->bindValue(':prog',  (int)($s['progress_ms'] ?? 0),           SQLITE3_INTEGER);
            $stmt->bindValue(':now',   $now,                                    SQLITE3_INTEGER);
            $stmt->bindValue(':sres',  (string)($s['stream_resolution'] ?? ''), SQLITE3_TEXT);
            $stmt->bindValue(':mdur',  (int)($s['duration_ms'] ?? 0),           SQLITE3_INTEGER);
            $stmt->bindValue(':paused', ($s['state'] ?? '') === 'paused' ? 1 : 0, SQLITE3_INTEGER);
            $stmt->bindValue(':anon',  $anonymize ? 1 : 0,                      SQLITE3_INTEGER);
            $stmt->bindValue(':srv',   (int)($s['server_id'] ?? 0),             SQLITE3_INTEGER);
            $stmt->bindValue(':lib',   (string)($s['library_id'] ?? ''),        SQLITE3_TEXT);
            $stmt->bindValue(':year',  (int)($s['year'] ?? 0),                  SQLITE3_INTEGER);
            $this->runStmt($stmt);
            $stmt->close();
        }
        $other->close();

        $ended = $db->query("SELECT * FROM active_sessions");
        $moveStmt = $db->prepare("
            INSERT INTO watch_history
                (session_key, user, title, media_type, server_name, server_type,
                 play_type, ip_address, device, quality, bandwidth_kbps,
                 duration_sec, started_at, ended_at, stream_resolution, media_duration_ms,
                 short_plays, short_sec, server_id, library_id, year)
            VALUES (:sk, :user, :title, :mt, :sn, :st, :pt, :ip, :dev,
                    :qual, :bw, :dur, :start, :end, :sres, :mdur, :sp, :ss, :srv, :lib, :year)
        ");
        $mergeFindStmt = ($mergeWindowSec > 0) ? $db->prepare("
            SELECT id, started_at, ended_at, spans
            FROM watch_history
            WHERE user = :user AND title = :title
              AND server_id = :srv AND server_type = :st
              AND (year = :year OR 0 IN (year, :year))
              AND ended_at >= :minEnded
              AND ended_at <= :maxEnded
              AND (device = :dev OR ended_at < :handover)
            ORDER BY device = :dev DESC, ended_at DESC
            LIMIT 1
        ") : null;
        $mergeUpdStmt = ($mergeWindowSec > 0) ? $db->prepare("
            UPDATE watch_history
            SET duration_sec      = MIN(duration_sec + :extra, :end - MIN(started_at, :start)),
                started_at        = MIN(started_at, :start),
                short_plays       = short_plays + :sp,
                short_sec         = short_sec + :ss,
                ended_at          = :end,
                play_type         = :pt,
                quality           = :qual,
                bandwidth_kbps    = :bw,
                stream_resolution = :sres,
                media_duration_ms = :mdur,
                library_id        = CASE WHEN :lib = '' THEN library_id ELSE :lib END,
                year              = CASE WHEN :year = 0 THEN year ELSE :year END,
                spans             = :spans
            WHERE id = :id
        ") : null;
        $delStmt = $db->prepare("DELETE FROM active_sessions WHERE session_key = :sk");

        $closed = 0;
        while ($row = $ended->fetchArray(SQLITE3_ASSOC)) {
            if (isset($currentKeys[$row['session_key']])) continue;
            if (isset($down[(int)$row['server_id']])
                && $now - (int)$row['last_seen'] < self::STATS_DOWN_GRACE) continue;

            $durationSec = max(0, (int)$row['last_seen'] - (int)$row['first_seen'] - (int)($row['paused_sec'] ?? 0));
            if ($durationSec < $minDurationSec) {

                $delStmt->bindValue(':sk', $row['session_key'], SQLITE3_TEXT);
                $this->runStmt($delStmt);
                $delStmt->reset();
                continue;
            }

            $closed++;
            $short  = $durationSec < self::STATS_SHORT_PLAY ? 1 : 0;
            $merged = false;
            if ($mergeFindStmt !== null) {
                $startedAt = (int)$row['first_seen'];
                $endedAt   = (int)$row['last_seen'];
                $mergeFindStmt->bindValue(':user',     (string)$row['user'],        SQLITE3_TEXT);
                $mergeFindStmt->bindValue(':title',    (string)$row['title'],       SQLITE3_TEXT);
                $mergeFindStmt->bindValue(':srv',      (int)$row['server_id'],      SQLITE3_INTEGER);
                $mergeFindStmt->bindValue(':st',       (string)$row['server_type'], SQLITE3_TEXT);
                $mergeFindStmt->bindValue(':year',     (int)$row['year'],           SQLITE3_INTEGER);
                $mergeFindStmt->bindValue(':minEnded', $startedAt - $mergeWindowSec, SQLITE3_INTEGER);
                $mergeFindStmt->bindValue(':maxEnded', $endedAt,                     SQLITE3_INTEGER);
                $mergeFindStmt->bindValue(':handover', $startedAt + self::STATS_HANDOVER, SQLITE3_INTEGER);
                $mergeFindStmt->bindValue(':dev',      (string)$row['device'],       SQLITE3_TEXT);
                $cand = $mergeFindStmt->execute()->fetchArray(SQLITE3_ASSOC);
                $mergeFindStmt->reset();

                if ($cand) {
                    $mergeUpdStmt->bindValue(':extra', $durationSec,                            SQLITE3_INTEGER);
                    $mergeUpdStmt->bindValue(':sp',    $short,                                  SQLITE3_INTEGER);
                    $mergeUpdStmt->bindValue(':ss',    $short ? $durationSec : 0,               SQLITE3_INTEGER);
                    $mergeUpdStmt->bindValue(':start', $startedAt,                              SQLITE3_INTEGER);
                    $mergeUpdStmt->bindValue(':end',   max((int)$cand['ended_at'], $endedAt),   SQLITE3_INTEGER);
                    $mergeUpdStmt->bindValue(':pt',    (string)$row['play_type'],               SQLITE3_TEXT);
                    $mergeUpdStmt->bindValue(':qual',  (string)$row['quality'],                 SQLITE3_TEXT);
                    $mergeUpdStmt->bindValue(':bw',    (int)$row['bandwidth_kbps'],             SQLITE3_INTEGER);
                    $mergeUpdStmt->bindValue(':sres',  (string)($row['stream_resolution'] ?? ''),SQLITE3_TEXT);
                    $mergeUpdStmt->bindValue(':mdur',  (int)($row['media_duration_ms'] ?? 0),    SQLITE3_INTEGER);
                    $mergeUpdStmt->bindValue(':lib',   (string)$row['library_id'],              SQLITE3_TEXT);
                    $mergeUpdStmt->bindValue(':year',  (int)$row['year'],                       SQLITE3_INTEGER);
                    $mergeUpdStmt->bindValue(':spans', $this->joinSpans($this->playSpans($cand), $startedAt, $endedAt), SQLITE3_TEXT);
                    $mergeUpdStmt->bindValue(':id',    (int)$cand['id'],                        SQLITE3_INTEGER);
                    $this->runStmt($mergeUpdStmt);
                    $mergeUpdStmt->reset();
                    $merged = true;
                }
            }

            if (!$merged) {
                $moveStmt->bindValue(':sk',    $row['session_key'],  SQLITE3_TEXT);
                $moveStmt->bindValue(':user',  $row['user'],         SQLITE3_TEXT);
                $moveStmt->bindValue(':title', $row['title'],        SQLITE3_TEXT);
                $moveStmt->bindValue(':mt',    $row['media_type'],   SQLITE3_TEXT);
                $moveStmt->bindValue(':sn',    $row['server_name'],  SQLITE3_TEXT);
                $moveStmt->bindValue(':st',    $row['server_type'],  SQLITE3_TEXT);
                $moveStmt->bindValue(':pt',    $row['play_type'],    SQLITE3_TEXT);
                $moveStmt->bindValue(':ip',    $anonymize ? $this->anonymizeIp((string)$row['ip_address']) : $row['ip_address'], SQLITE3_TEXT);
                $moveStmt->bindValue(':dev',   $row['device'],       SQLITE3_TEXT);
                $moveStmt->bindValue(':qual',  $row['quality'],      SQLITE3_TEXT);
                $moveStmt->bindValue(':bw',    (int)$row['bandwidth_kbps'], SQLITE3_INTEGER);
                $moveStmt->bindValue(':dur',   $durationSec,         SQLITE3_INTEGER);
                $moveStmt->bindValue(':start', (int)$row['first_seen'], SQLITE3_INTEGER);
                $moveStmt->bindValue(':end',   (int)$row['last_seen'],  SQLITE3_INTEGER);
                $moveStmt->bindValue(':sres',  (string)($row['stream_resolution'] ?? ''), SQLITE3_TEXT);
                $moveStmt->bindValue(':mdur',  (int)($row['media_duration_ms'] ?? 0),     SQLITE3_INTEGER);
                $moveStmt->bindValue(':sp',    $short,                    SQLITE3_INTEGER);
                $moveStmt->bindValue(':ss',    $short ? $durationSec : 0, SQLITE3_INTEGER);
                $moveStmt->bindValue(':srv',   (int)$row['server_id'],     SQLITE3_INTEGER);
                $moveStmt->bindValue(':lib',   (string)$row['library_id'], SQLITE3_TEXT);
                $moveStmt->bindValue(':year',  (int)$row['year'],          SQLITE3_INTEGER);
                $this->runStmt($moveStmt);
                $moveStmt->reset();
            }

            $delStmt->bindValue(':sk', $row['session_key'], SQLITE3_TEXT);
            $this->runStmt($delStmt);
            $delStmt->reset();
        }
        $moveStmt->close();
        if ($mergeFindStmt !== null) $mergeFindStmt->close();
        if ($mergeUpdStmt  !== null) $mergeUpdStmt->close();
        $delStmt->close();

        return $closed;
    }

    private function statsSessionKey(array $s): string
    {
        $parts = [
            (string)($s['server_type'] ?? ''),
            (string)($s['server_id']   ?? ''),
            (string)($s['session_id']  ?? ''),
            (string)($s['title']       ?? ''),
        ];
        return hash('sha256', implode('|', $parts));
    }

    private function playSpans(array $play): array
    {
        $spans = [];
        foreach (explode(',', $play['spans'] ?: $play['started_at'] . '-' . $play['ended_at']) as $span) {
            [$from, $to] = explode('-', $span . '-');
            $spans[] = [(int)$from, (int)$to];
        }
        return $spans;
    }

    private function joinSpans(array $spans, int $from, int $to): string
    {
        $spans[] = [$from, $to];
        sort($spans);
        $joined = [];
        foreach ($spans as [$from, $to]) {
            $last = count($joined) - 1;
            if ($last >= 0 && $from <= $joined[$last][1]) {
                $joined[$last][1] = max($joined[$last][1], $to);
            } else {
                $joined[] = [$from, $to];
            }
        }
        return count($joined) > 1 ? implode(',', array_map(fn($s) => $s[0] . '-' . $s[1], $joined)) : '';
    }

    private function anonymizeIp(string $ip): string
    {
        if ($ip === '' || $ip === 'Unknown') return $ip;
        if (!filter_var($ip, FILTER_VALIDATE_IP)) return '';

        $v4 = $this->plainIp($ip);
        if (strpos($v4, ':') === false) {
            $v4 = substr($v4, 0, (int)strrpos($v4, '.')) . '.0';
            return strpos($ip, ':') === false ? $v4 : '::ffff:' . $v4;
        }
        return implode(':', array_map('dechex', unpack('n3', (string)inet_pton($ip)))) . ':0:0:0:0:0';
    }

    private function plainIp(string $ip): string
    {
        $bin = (string)inet_pton($ip);
        if (strlen($bin) === 16 && strncmp($bin, "\0\0\0\0\0\0\0\0\0\0\xff\xff", 12) === 0) {
            return (string)inet_ntop(substr($bin, 12));
        }
        return (string)inet_ntop($bin);
    }

    private function isPrivateIp(string $ip): bool
    {
        if ($ip === '' || $ip === 'Unknown') return true;
        if (!filter_var($ip, FILTER_VALIDATE_IP)) return true;

        return filter_var($this->plainIp($ip), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    private function isGlobalIp(string $ip): bool
    {
        if ($this->isPrivateIp($ip)) return false;
        return !defined('FILTER_FLAG_GLOBAL_RANGE')
            || filter_var($this->plainIp($ip), FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;
    }

    private function retentionDays(): int
    {
        $days = (int)($this->loadCfg()['STATS_RETENTION_DAYS'] ?? self::STATS_RETENTION_DAYS);
        return $days === 0 ? 0 : min(365, max(7, $days));
    }

    private function pruneOldStats(): void
    {
        $days   = $this->retentionDays();
        $state  = $this->statsState();
        $oldest = (int)($state['oldest'] ?? 0);
        if ($days === 0 || $oldest === 0) return;

        $now    = time();
        $cutoff = $now - $days * 86400;
        if ($oldest > $cutoff - 86400 || abs($now - (int)($state['pruned'] ?? 0)) < self::STATS_PRUNE_RETRY) return;

        $db = $this->openDb();
        if ($db === null) return;
        $this->inTransaction($db, function() use ($db, $cutoff) {
            $this->runSql($db, 'DELETE FROM watch_history WHERE ended_at < :cutoff AND ended_at > 0', [':cutoff' => $cutoff]);
            $this->runSql($db, 'DELETE FROM download_history WHERE downloaded_at < :cutoff', [':cutoff' => $cutoff]);
            $this->runSql($db, 'DELETE FROM ip_geo_cache WHERE ip NOT IN (SELECT ip_address FROM watch_history)');
        });
        $this->saveStatsState($db, set: ['pruned' => $now]);
    }

    private function recordDownloads(array $servers): void
    {
        $dbFile = (string)$this->statsDbFile();

        foreach ($servers as $srv) {
            if (!in_array($srv['type'], ['jellyfin', 'emby'], true)) continue;

            $metaKey   = 'dl_since_' . (int)$srv['id'];
            $statePath = self::CACHE_DIR . '/dl_' . (int)$srv['id'] . '.json';
            $state     = @json_decode((string)@file_get_contents($statePath), true);

            if (is_array($state) && ($state['db'] ?? '') === $dbFile && is_array($state['ids'] ?? null)) {
                $since = (string)($state['since'] ?? '');
            } else {
                $state = null;
                $db    = $this->openDb();
                if ($db === null) return;
                $q = $db->prepare("SELECT val FROM sv_meta WHERE key = :k");
                $q->bindValue(':k', $metaKey, SQLITE3_TEXT);
                $since = (string)($q->execute()->fetchArray(SQLITE3_NUM)[0] ?? '');
                $q->close();
            }
            if ($since === '' || @strtotime($since) === false) {
                $since = gmdate('Y-m-d\TH:i:s\Z', time() - 7 * 86400);
            }
            $keep = function(string $since, array $ids, int $tries = 0) use ($statePath, $dbFile) {
                $this->cachePut($statePath, (string)json_encode(['db' => $dbFile, 'since' => $since, 'ids' => $ids, 'tries' => $tries]));
            };

            $whole   = true;
            $entries = $this->fetchActivityDownloads($srv, $since, $whole);
            if ($entries === null) {
                if ($state === null) $keep($since, []);
                continue;
            }

            $newest = $since;
            $rows   = [];
            foreach ($entries as $e) {
                $date = $this->str($e['Date'] ?? '');
                $ts   = $date !== '' ? @strtotime($date) : false;
                if ($ts === false) continue;
                if ($ts > (int)@strtotime($newest)) $newest = $date;
                $userId = $this->str($e['UserId'] ?? '');
                $name   = $this->str($e['Name'] ?? '');
                $aid    = $this->int($e['Id'] ?? 0);
                if ($aid <= 0) $aid = crc32($date . '|' . $userId . '|' . $name);
                $rows[] = [
                    'activity_id' => $aid,
                    'user_id'     => $userId,
                    'item_id'     => $this->str($e['ItemId'] ?? ''),
                    'name'        => $name,
                    'device'      => $this->activityDevice($srv['type'], $this->str($e['ShortOverview'] ?? '')),
                    'at'          => $ts,
                    'user'        => 'Unknown',
                    'title'       => '',
                    'series'      => '',
                    'media_type'  => 'video',
                ];
            }

            if (!$whole) $newest = $since;

            $ids = array_column($rows, 'activity_id');
            if ($state !== null && $newest === $since && !array_diff($ids, $state['ids'])) continue;

            $db = $this->openDb();
            if ($db === null) return;

            $known = $db->prepare("SELECT 1 FROM download_history WHERE server_index = :srv AND activity_id = :aid");
            $rows  = array_values(array_filter($rows, function($r) use ($known, $srv) {
                $known->reset();
                $known->bindValue(':srv', (int)$srv['id'], SQLITE3_INTEGER);
                $known->bindValue(':aid', $r['activity_id'], SQLITE3_INTEGER);
                return !$known->execute()->fetchArray(SQLITE3_NUM);
            }));
            $known->close();

            if (!empty($rows)) {
                $named = true;
                $rows  = $srv['type'] === 'emby'
                    ? $this->resolveEmbyRows($db, $srv, $rows, $named)
                    : $this->resolveJfRows($srv, $rows, $named);
                $tries = (int)($state['tries'] ?? 0) + 1;
                if (!$named && $tries < self::DL_NAME_TRIES) {
                    $keep($since, $state['ids'] ?? [], $tries);
                    continue;
                }
            }

            $saved = $this->inTransaction($db, function() use ($db, $srv, $rows, $newest, $since, $metaKey) {
                if (!empty($rows)) $this->insertDownloads($db, $srv, $rows);
                if ($newest === $since) return;
                $stmt = $db->prepare("INSERT OR REPLACE INTO sv_meta(key,val) VALUES(:k, :v)");
                $stmt->bindValue(':k', $metaKey, SQLITE3_TEXT);
                $stmt->bindValue(':v', $newest,  SQLITE3_TEXT);
                $this->runStmt($stmt);
                $stmt->close();
            });
            if (!$saved) continue;
            $keep($newest, $ids);
            if (!empty($rows)) $this->saveStatsState($db);
        }
    }

    private function fetchActivityDownloads(array $srv, string $since, bool &$whole): ?array
    {
        $headers = $this->mediaAuthHeaders($srv['type'], $srv['token']);
        $out     = [];
        $start   = 0;
        for ($page = 0; $page < 10; $page++) {
            $url = $srv['url'] . '/System/ActivityLog/Entries?minDate=' . rawurlencode($since)
                 . '&limit=' . self::DL_ACTIVITY_LIMIT . '&startIndex=' . $start;
            [$body, $code] = $this->httpGet($url, $headers);
            $items = $body !== null && $code >= 200 && $code < 300 ? (@json_decode($body, true)['Items'] ?? null) : null;
            if (!is_array($items)) {
                $whole = false;
                return $page === 0 ? null : $out;
            }

            foreach ($items as $e) {
                if (!is_array($e)) continue;
                if (stripos($this->str($e['Type'] ?? ''), 'download') === false) continue;
                $out[] = $e;
            }
            if (count($items) < self::DL_ACTIVITY_LIMIT) break;
            $start += self::DL_ACTIVITY_LIMIT;
        }
        return $out;
    }

    private function activityDevice(string $type, string $overview): string
    {
        if ($type === 'emby') {
            $pos = strpos($overview, ' with ');
            return $pos === false ? '' : $this->sanitizeStr(substr($overview, $pos + 6));
        }
        if (preg_match('/App:\s*([^,]+?)\s*,\s*Device:\s*(.+)$/i', $overview, $m)) {
            return $this->sanitizeStr(trim($m[1]) . ' / ' . trim($m[2]));
        }
        return '';
    }

    private function resolveJfRows(array $srv, array $rows, bool &$named): array
    {
        $users = $this->fetchJfUserNames($srv, $named);
        $items = $this->fetchJfItems($srv, array_unique(array_filter(array_column($rows, 'item_id'))), $named);
        foreach ($rows as &$r) {
            $r['user'] = $users[$r['user_id']] ?? 'Unknown';
            $item = $items[$r['item_id']] ?? null;
            if ($item !== null) {
                $r['title']      = $item['title'];
                $r['series']     = $item['series'];
                $r['media_type'] = $item['media_type'];
            }
        }
        unset($r);
        return $rows;
    }

    private function resolveEmbyRows(\SQLite3 $db, array $srv, array $rows, bool &$named): array
    {
        $users  = array_values($this->fetchJfUserNames($srv, $named));
        usort($users, fn($a, $b) => strlen($b) <=> strlen($a));

        $tplKey = 'dl_tpl_' . (int)$srv['id'];
        $q = $db->prepare("SELECT val FROM sv_meta WHERE key = :k");
        $q->bindValue(':k', $tplKey, SQLITE3_TEXT);
        $learned = (string)($q->execute()->fetchArray(SQLITE3_NUM)[0] ?? '');
        $q->close();

        $templates = array_filter(array_unique([$learned, '{0} is downloading {1}', 'Γίνεται λήψη {1} από {0}']));
        $cache     = [];
        $searches  = 0;

        foreach ($rows as &$r) {
            $name = $r['name'];
            if ($name === '') continue;
            if (isset($cache[$name])) { $r = array_merge($r, $cache[$name]); continue; }

            $user = '';
            $text = '';
            foreach ($templates as $tpl) {
                if (preg_match($this->embyTemplateRegex($tpl), $name, $m)) { $user = $m['u']; $text = $m['t']; break; }
            }
            if ($user === '') {
                foreach ($users as $u) {
                    if ($u !== '' && preg_match('/(?<!\w)' . preg_quote($u, '/') . '(?!\w)/u', $name)) { $user = $u; break; }
                }
            }

            $item = null;
            if ($text !== '' && $searches < 20) {
                $searches++;
                $item = $this->embySearchExact($srv, $text, $named);
            } elseif ($user !== '' && $searches < 20) {
                $rest  = trim(preg_replace('/(?<!\w)' . preg_quote($user, '/') . '(?!\w)/u', ' ', $name));
                $words = preg_split('/\s+/u', $rest) ?: [];
                $n     = count($words);
                for ($len = min($n, 8); $len >= 1 && $item === null && $searches < 20; $len--) {
                    for ($i = 0; $i + $len <= $n && $searches < 20; $i++) {
                        $cand = implode(' ', array_slice($words, $i, $len));
                        $searches++;
                        $item = $this->embySearchExact($srv, $cand, $named);
                        if ($item !== null) {
                            $text = $cand;
                            $tpl  = str_replace([$cand, $user], ['{1}', '{0}'], $name);
                            if ($tpl !== $learned && strpos($tpl, '{0}') !== false && strpos($tpl, '{1}') !== false) {
                                $st = $db->prepare("INSERT OR REPLACE INTO sv_meta(key,val) VALUES(:k, :v)");
                                $st->bindValue(':k', $tplKey, SQLITE3_TEXT);
                                $st->bindValue(':v', $tpl,    SQLITE3_TEXT);
                                $st->execute();
                                $st->close();
                                $templates[] = $tpl;
                            }
                            break;
                        }
                    }
                }
            }

            $res = [
                'user'       => $user !== '' ? $this->sanitizeStr($user) : 'Unknown',
                'item_id'    => $item['id'] ?? '',
                'title'      => $item['title'] ?? $this->sanitizeStr($text),
                'series'     => $item['series'] ?? '',
                'media_type' => $item['media_type'] ?? 'video',
            ];
            $cache[$name] = $res;
            $r = array_merge($r, $res);
        }
        unset($r);
        return $rows;
    }

    private function embyTemplateRegex(string $tpl): string
    {
        $re = preg_quote($tpl, '/');
        $re = str_replace(['\{0\}', '\{1\}'], ['(?<u>.+?)', '(?<t>.+?)'], $re);
        return '/^' . $re . '$/u';
    }

    private function embySearchExact(array $srv, string $term, bool &$named): ?array
    {
        $url = $srv['url'] . '/Items?Recursive=true&Limit=5&IncludeItemTypes=Movie,Episode,Audio'
             . '&Fields=SeriesName,ParentIndexNumber,IndexNumber,AlbumArtist&SearchTerm=' . rawurlencode($term);
        [$body, $code] = $this->httpGet($url, $this->mediaAuthHeaders($srv['type'], $srv['token']));
        if ($body === null || $code < 200 || $code >= 300) {
            $named = false;
            return null;
        }
        $data = @json_decode($body, true);
        foreach ((array)($data['Items'] ?? []) as $item) {
            if (!is_array($item)) continue;
            if (!preg_match('/^' . preg_quote($term, '/') . '$/iu', $this->str($item['Name'] ?? ''))) continue;
            $type = strtolower($this->str($item['Type'] ?? null, 'video'));
            return [
                'id'         => $this->str($item['Id'] ?? ''),
                'title'      => $this->sanitizeStr($this->buildJfTitle($item)),
                'series'     => $type === 'episode' ? $this->sanitizeStr($this->str($item['SeriesName'] ?? '')) : '',
                'media_type' => match($type) { 'audio' => 'track', 'movie', 'episode' => $type, default => 'video' },
            ];
        }
        return null;
    }

    private function fetchJfUserNames(array $srv, bool &$named): array
    {
        [$body, $code] = $this->httpGet($srv['url'] . '/Users', $this->mediaAuthHeaders($srv['type'], $srv['token']));
        $list = $body !== null && $code >= 200 && $code < 300 ? @json_decode($body, true) : null;
        if (!is_array($list)) {
            $named = false;
            return [];
        }
        $map = [];
        foreach ($list as $u) {
            $id = $this->str($u['Id'] ?? '');
            if ($id !== '') $map[$id] = $this->sanitizeStr($this->str($u['Name'] ?? ''));
        }
        return $map;
    }

    private function fetchJfItems(array $srv, array $ids, bool &$named): array
    {
        $map = [];
        foreach (array_chunk(array_values($ids), 50) as $chunk) {
            $clean = array_filter($chunk, fn($id) => preg_match('/^[A-Za-z0-9-]{1,64}$/', $id));
            if (empty($clean)) continue;
            $url = $srv['url'] . '/Items?Ids=' . implode(',', $clean)
                 . '&Fields=SeriesName,ParentIndexNumber,IndexNumber,AlbumArtist';
            [$body, $code] = $this->httpGet($url, $this->mediaAuthHeaders($srv['type'], $srv['token']));
            if ($body === null || $code < 200 || $code >= 300) {
                $named = false;
                continue;
            }
            $data = @json_decode($body, true);
            foreach ((array)($data['Items'] ?? []) as $item) {
                if (!is_array($item)) continue;
                $id = $this->str($item['Id'] ?? '');
                if ($id === '') continue;
                $type = strtolower($this->str($item['Type'] ?? null, 'video'));
                $map[$id] = [
                    'title'      => $this->sanitizeStr($this->buildJfTitle($item)),
                    'series'     => $type === 'episode' ? $this->sanitizeStr($this->str($item['SeriesName'] ?? '')) : '',
                    'media_type' => match($type) { 'audio' => 'track', 'movie', 'episode' => $type, default => 'video' },
                ];
            }
        }
        return $map;
    }

    private function insertDownloads(\SQLite3 $db, array $srv, array $rows): void
    {
        $dup = $db->prepare("
            SELECT 1 FROM download_history
            WHERE server_type = :stype AND user = :user
              AND ((:iid != '' AND item_id = :iid) OR (:iid = '' AND title = :title))
              AND (server_index = :srv OR (user_id = :uid AND (:uid != '' OR title = :title)))
              AND downloaded_at BETWEEN :from AND :to LIMIT 1
        ");
        $ins = $db->prepare("
            INSERT OR IGNORE INTO download_history
                (server_index, server_name, server_type, activity_id, user_id, user,
                 item_id, title, series, media_type, device, downloaded_at)
            VALUES
                (:srv, :sname, :stype, :aid, :uid, :user, :iid, :title, :series, :mtype, :device, :at)
        ");

        foreach ($rows as $r) {
            if ($r['item_id'] !== '' || $r['title'] !== '') {
                $dup->reset();
                $dup->bindValue(':stype', $srv['type'],  SQLITE3_TEXT);
                $dup->bindValue(':user',  $r['user'],    SQLITE3_TEXT);
                $dup->bindValue(':iid',   $r['item_id'], SQLITE3_TEXT);
                $dup->bindValue(':title', $r['title'],   SQLITE3_TEXT);
                $dup->bindValue(':srv',   (int)$srv['id'], SQLITE3_INTEGER);
                $dup->bindValue(':uid',   $r['user_id'], SQLITE3_TEXT);
                $dup->bindValue(':from',  $r['at'] - self::DL_DEDUP_SEC, SQLITE3_INTEGER);
                $dup->bindValue(':to',    $r['at'] + self::DL_DEDUP_SEC, SQLITE3_INTEGER);
                if ($dup->execute()->fetchArray(SQLITE3_NUM)) continue;
            }

            $ins->reset();
            $ins->bindValue(':srv',    (int)$srv['id'], SQLITE3_INTEGER);
            $ins->bindValue(':sname',  $srv['name'],  SQLITE3_TEXT);
            $ins->bindValue(':stype',  $srv['type'],  SQLITE3_TEXT);
            $ins->bindValue(':aid',    $r['activity_id'], SQLITE3_INTEGER);
            $ins->bindValue(':uid',    $r['user_id'], SQLITE3_TEXT);
            $ins->bindValue(':user',   $r['user'],       SQLITE3_TEXT);
            $ins->bindValue(':iid',    $r['item_id'],    SQLITE3_TEXT);
            $ins->bindValue(':title',  $r['title'],      SQLITE3_TEXT);
            $ins->bindValue(':series', $r['series'],     SQLITE3_TEXT);
            $ins->bindValue(':mtype',  $r['media_type'], SQLITE3_TEXT);
            $ins->bindValue(':device', $r['device'], SQLITE3_TEXT);
            $ins->bindValue(':at',     $r['at'], SQLITE3_INTEGER);
            $this->runStmt($ins);
        }
        $dup->close();
        $ins->close();
    }

    private function resolveGeoIps(\SQLite3 $db): ?bool
    {
        $anonymize = ($this->loadCfg()['STATS_ANONYMIZE_IP'] ?? '0') === '1';

        $res = $db->query("
            SELECT DISTINCT h.ip_address
            FROM watch_history h
            LEFT JOIN ip_geo_cache g ON g.ip = h.ip_address
            WHERE h.ip_address != '' AND g.ip IS NULL
        ");
        if ($res === false) return null;

        $ips  = [];
        $more = false;
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $ip = (string)$row['ip_address'];
            if (!$this->isGlobalIp($ip)) continue;
            if (count($ips) === 100) {
                $more = true;
                break;
            }
            $ips[$ip] = $this->plainIp($anonymize ? $this->anonymizeIp($ip) : $ip);
        }
        $res->finalize();
        if (empty($ips)) return false;

        $payload = [];
        foreach (array_unique($ips) as $query) {
            $payload[] = ['query' => $query, 'fields' => 'status,country,countryCode,regionName,city,lat,lon,query'];
        }

        [$body, $code, $err] = $this->httpSendJson(
            'http://ip-api.com/batch?fields=status,country,countryCode,regionName,city,lat,lon,query',
            json_encode($payload)
        );

        if ($body === null || $code !== 200) return null;
        $results = @json_decode($body, true);
        if (!is_array($results)) return null;

        $now  = time();
        $done = 0;
        $stmt = $db->prepare("
            INSERT OR REPLACE INTO ip_geo_cache
                (ip, country_code, country, region, city, lat, lon, cached_at)
            VALUES (:ip, :cc, :co, :rg, :ci, :la, :lo, :ca)
        ");

        foreach ($results as $r) {
            if (!is_array($r)) continue;
            $r = array_filter($r, 'is_scalar');
            $query = (string)($r['query'] ?? '');
            if (!filter_var($query, FILTER_VALIDATE_IP)) continue;
            $asked = array_keys($ips, $this->plainIp($query), true);
            if (($r['status'] ?? '') !== 'success') $r = [];
            foreach ($asked as $ip) {
                $stmt->bindValue(':ip', (string)$ip,                       SQLITE3_TEXT);
                $stmt->bindValue(':cc', (string)($r['countryCode'] ?? ''), SQLITE3_TEXT);
                $stmt->bindValue(':co', (string)($r['country'] ?? ''),     SQLITE3_TEXT);
                $stmt->bindValue(':rg', (string)($r['regionName'] ?? ''),  SQLITE3_TEXT);
                $stmt->bindValue(':ci', (string)($r['city'] ?? ''),        SQLITE3_TEXT);
                $stmt->bindValue(':la', (float)($r['lat'] ?? 0),           SQLITE3_FLOAT);
                $stmt->bindValue(':lo', (float)($r['lon'] ?? 0),           SQLITE3_FLOAT);
                $stmt->bindValue(':ca', $now,                              SQLITE3_INTEGER);
                if ($stmt->execute() !== false) $done++;
                $stmt->reset();
            }
        }
        $stmt->close();
        return $done > 0 ? $more : null;
    }

    private function isLocalUrl(string $url): bool
    {
        $host = strtolower((string)(parse_url($url, PHP_URL_HOST) ?: ''));
        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1') return true;

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool)(
                filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
            );
        }

        if (preg_match('/^(\d{1,3})-(\d{1,3})-(\d{1,3})-(\d{1,3})\.[a-f0-9]+\.plex\.direct$/', $host, $m)) {
            $extracted = "{$m[1]}.{$m[2]}.{$m[3]}.{$m[4]}";
            if (filter_var($extracted, FILTER_VALIDATE_IP)) {
                return (bool)(
                    filter_var($extracted, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
                );
            }
        }

        return substr($host, -6) === '.local';
    }

    private function failFile(int $index): string
    {
        return self::CACHE_DIR . '/fail_' . $index;
    }

    private function getFailureCount(int $index): int
    {
        $f = $this->failFile($index);
        if (!is_file($f)) return 0;
        return (int)@file_get_contents($f);
    }

    private function incrementFailure(int $index): int
    {
        $count = $this->getFailureCount($index) + 1;
        @file_put_contents($this->failFile($index), (string)$count, LOCK_EX);
        return $count;
    }

    private function resetFailure(int $index): void
    {
        @unlink($this->failFile($index));
    }

    public static function generateNonce(): string
    {
        if (!is_dir(self::CACHE_DIR)) {
            @mkdir(self::CACHE_DIR, 0700, true);
        }
        $now  = time();
        $file = self::NONCE_FILE;

        if (is_file($file)) {
            $data = @json_decode((string)@file_get_contents($file), true);
            if (is_array($data) && isset($data['token'], $data['ts'])
                && ($now - (int)$data['ts']) < self::NONCE_TTL) {
                return (string)$data['token'];
            }
        }

        $token = bin2hex(random_bytes(24));
        self::writeNonce($token);
        return $token;
    }

    private static function writeNonce(string $token): void
    {
        $tmp = self::NONCE_FILE . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, json_encode(['token' => $token, 'ts' => time()])) === false
            || !@chmod($tmp, 0600)
            || !@rename($tmp, self::NONCE_FILE)) {
            @unlink($tmp);
        }
    }

    private function verifyNonce(): void
    {
        $provided = (string)(
            $_GET['_svt']  ??
            $_POST['_svt'] ??
            $_SERVER['HTTP_X_SV_TOKEN'] ?? ''
        );
        if ($provided === '') $this->json(['error' => 'Missing token'], 403);
        if (!is_file(self::NONCE_FILE)) $this->json(['error' => 'Invalid token'], 403);

        $data = @json_decode((string)@file_get_contents(self::NONCE_FILE), true);
        if (!is_array($data) || !isset($data['token'], $data['ts'])) {
            $this->json(['error' => 'Invalid token'], 403);
        }
        if ((time() - (int)$data['ts']) > self::NONCE_TTL) $this->json(['error' => 'Token expired'], 403);
        if (!hash_equals((string)$data['token'], $provided)) $this->json(['error' => 'Invalid token'], 403);

        if ((time() - (int)$data['ts']) >= self::NONCE_RENEW) self::writeNonce((string)$data['token']);
    }

    private function verifyNonceReadOnly(): void
    {
        $provided = (string)(
            $_GET['_svt']  ??
            $_POST['_svt'] ??
            $_SERVER['HTTP_X_SV_TOKEN'] ?? ''
        );
        if ($provided === '') $this->json(['error' => 'Missing token'], 403);
        if (!is_file(self::NONCE_FILE)) $this->json(['error' => 'Invalid token'], 403);

        $data = @json_decode((string)@file_get_contents(self::NONCE_FILE), true);
        if (!is_array($data) || !isset($data['token'], $data['ts'])) {
            $this->json(['error' => 'Invalid token'], 403);
        }
        if ((time() - (int)$data['ts']) > self::NONCE_TTL) $this->json(['error' => 'Token expired'], 403);
        if (!hash_equals((string)$data['token'], $provided)) $this->json(['error' => 'Invalid token'], 403);
    }

    private function enforceRateLimit(): void
    {
        $ip   = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $file = self::RATE_LIMIT_FILE . '_' . hash('sha256', $ip);
        $now  = time();

        $fp = @fopen($file, 'c+');
        if ($fp === false) return;
        if (!flock($fp, LOCK_EX)) { fclose($fp); return; }

        $raw  = stream_get_contents($fp);
        $data = @json_decode((string)$raw, true);
        if (!is_array($data) || ($now - (int)($data['window'] ?? 0)) >= 60) {
            $data = ['count' => 0, 'window' => $now];
        }
        $data['count'] = (int)$data['count'] + 1;

        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($data));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);

        $this->pruneRateLimitFiles();

        if ($data['count'] > self::RATE_LIMIT_MAX) {
            header('Retry-After: 60');
            $this->json(['error' => 'Rate limit exceeded'], 429);
        }
    }

    private function pruneRateLimitFiles(): void
    {
        if (random_int(1, 200) !== 1) return;

        $files = @glob(self::RATE_LIMIT_FILE . '_*');
        if (!is_array($files)) return;

        $cutoff = time() - 300;
        foreach ($files as $f) {
            if (@filemtime($f) < $cutoff) @unlink($f);
        }
    }

    private function enforceAjaxGet(): void
    {
        if (!$this->isAjax()) {
            header('HTTP/1.1 403 Forbidden');
            exit('Direct access not allowed');
        }
        $method = (string)($_SERVER['REQUEST_METHOD'] ?? '');
        if ($method !== 'GET' && $method !== 'POST') {
            header('HTTP/1.1 405 Method Not Allowed');
            exit('Only GET/POST');
        }
        $this->enforceLocalOrigin();
    }

    private function enforceLocalOrigin(): void
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === '') return;

        foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $key) {
            $val = $_SERVER[$key] ?? '';
            if ($val === '') continue;
            $parsed  = parse_url($val);
            $reqHost = ($parsed['host'] ?? '') . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
            if ($reqHost !== '' && $reqHost !== $host) {
                header('HTTP/1.1 403 Forbidden');
                exit('Cross-origin requests not allowed');
            }
        }
    }

    private function isAjax(): bool
    {
        $hdrs = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
        $xrw  = $hdrs['X-Requested-With'] ?? $hdrs['x-requested-with']
              ?? ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? null);
        return $xrw === 'XMLHttpRequest';
    }

    public function run(): void
    {
        $_GET   = array_filter($_GET, 'is_scalar');
        $_POST  = array_filter($_POST, 'is_scalar');
        $action = (string)($_GET['action'] ?? '');

        if ($action === 'get_thumb') {
            $this->enforceLocalOrigin();
            $this->verifyNonceReadOnly();
            $this->enforceRateLimit();
            $this->replyGetThumb();
            return;
        }

        if ($action === 'get_docker_stats') {
            $this->enforceAjaxGet();
            $this->verifyNonceReadOnly();
            $this->replyGetDockerStats();
            return;
        }

        if (($_POST['action'] ?? '') === 'get_popup') {
            $this->enforceAjaxGet();
            $this->enforceRateLimit();
            $this->replyGetPopup();
            return;
        }

        $this->enforceAjaxGet();
        $this->verifyNonce();
        $this->enforceRateLimit();

        $action = (string)($_GET['action'] ?? $_POST['action'] ?? '');
        $routes = [
            'get_sessions'    => fn() => $this->replyGetSessions(),
            'get_servers'     => fn() => $this->replyGetServers(),
            'test_connection' => fn() => $this->replyTestConnection(),
            'kill_session'    => fn() => $this->replyKillSession(),
            'plex_create_pin' => fn() => $this->replyPlexCreatePin(),
            'plex_poll_pin'   => fn() => $this->replyPlexPollPin(),

            'get_stats'       => fn() => $this->replyGetStats(),
            'get_daily_chart' => fn() => $this->replyGetDailyChart(),
            'get_top_media'   => fn() => $this->replyGetTopMedia(),
            'get_top_users'   => fn() => $this->replyGetTopUsers(),
            'get_history'     => fn() => $this->replyGetHistory(),
            'get_downloads'   => fn() => $this->replyGetDownloads(),

            'get_libraries'      => fn() => $this->replyGetLibraries(),
            'get_recently_added' => fn() => $this->replyGetRecentlyAdded(),
            'sync_libraries'     => fn() => $this->replySyncLibraries(),

            'get_user_stats'     => fn() => $this->replyGetUserStats(),

            'get_graph_data'     => fn() => $this->replyGetGraphData(),

            'get_alerts'         => fn() => $this->replyGetAlerts(),

            'wipe_stats'         => fn() => $this->replyWipeStats(),

            'get_active_server_types' => fn() => $this->json(['server_types' => self::activeServerTypes()]),

            'check_local_mismatch' => fn() => $this->replyCheckLocalMismatch(),
            'apply_local_url'      => fn() => $this->replyApplyLocalUrl(),
        ];

        if (!isset($routes[$action])) $this->json(['error' => 'Invalid action'], 400);
        $routes[$action]();
    }

    public static function tileConfig(array $cfg): array
    {
        return [
            'svToken'             => self::generateNonce(),
            'refreshEnabled'      => ($cfg['REFRESH_ENABLED']       ?? '1') === '1',
            'refreshInterval'     => max(5, (int)($cfg['REFRESH_INTERVAL'] ?? 30)) * 1000,
            'maxStreams'          => (int)($cfg['WIDGET_MAX_STREAMS'] ?? 10),
            'showDevice'          => ($cfg['WIDGET_SHOW_DEVICE']    ?? '1') === '1',
            'showIp'              => ($cfg['WIDGET_SHOW_IP']        ?? '1') === '1',
            'showProgress'        => ($cfg['WIDGET_SHOW_PROGRESS']  ?? '1') === '1',
            'showQuality'         => ($cfg['WIDGET_SHOW_QUALITY']   ?? '1') === '1',
            'showTranscode'       => ($cfg['WIDGET_SHOW_TRANSCODE'] ?? '1') === '1',
            'showDetails'         => ($cfg['WIDGET_SHOW_DETAILS']   ?? '1') === '1',
            'showSummary'         => ($cfg['WIDGET_SHOW_SUMMARY']   ?? '1') === '1',
            'summaryOpen'         => ($cfg['WIDGET_SUMMARY_OPEN']   ?? '0') === '1',
            'showDocker'          => ($cfg['WIDGET_SHOW_DOCKER']    ?? '1') === '1',
            'showChart'           => ($cfg['WIDGET_SHOW_CHART']     ?? '1') === '1',
            'bwCapacityKbps'      => max(1, (int)($cfg['WIDGET_BW_CAPACITY'] ?? 1000)) * 1000,
            'noServersConfigured' => !self::hasServers($cfg),
            'allowKill'           => ($cfg['TOOL_ALLOW_KILL'] ?? '0') === '1',
            'badgeTheme'          => (string)($cfg['BADGE_THEME'] ?? 'default'),
        ];
    }

    private function replyGetPopup(): void
    {
        $cfg = $this->loadCfg();
        if (($cfg['HEADER_SHOW_BADGE'] ?? '1') === '0' || ($cfg['HEADER_POPUP'] ?? '1') === '0') {
            $this->json(['error' => 'Popup disabled'], 403);
        }
        $this->json(['config' => array_merge(self::tileConfig($cfg), [
            'showDetails' => false,
            'showSummary' => false,
            'showChart'   => false,
        ])]);
    }

    public static function hasServers(array $cfg): bool
    {
        for ($i = 1; $i <= self::MAX_SERVERS; $i++) {
            if (($cfg["SERVER{$i}_ENABLED"] ?? '0') === '1'
                && in_array((string)($cfg["SERVER{$i}_TYPE"] ?? ''), self::VALID_TYPES, true)
                && trim((string)($cfg["SERVER{$i}_URL"] ?? '')) !== ''
                && trim((string)($cfg["SERVER{$i}_TOKEN"] ?? '')) !== '') return true;
        }
        return false;
    }

    private function getEnabledServers(array $cfg): array
    {
        $servers = [];
        for ($i = 1; $i <= self::MAX_SERVERS; $i++) {
            if (($cfg["SERVER{$i}_ENABLED"] ?? '0') !== '1') continue;

            $type  = (string)($cfg["SERVER{$i}_TYPE"]  ?? '');
            $url   = rtrim(trim((string)($cfg["SERVER{$i}_URL"]   ?? '')), '/');
            $token = trim((string)($cfg["SERVER{$i}_TOKEN"] ?? ''));
            $name  = self::serverName($cfg["SERVER{$i}_NAME"] ?? '', "Server {$i}");

            if (!in_array($type, self::VALID_TYPES, true)) continue;
            if ($url === '' || $token === '') continue;

            $index = $i;
            $id    = (int)($cfg["SERVER{$i}_ID"] ?? 0) ?: $i;
            $machine   = (string)($cfg["SERVER{$i}_MACHINE"] ?? '');
            $servers[] = compact('index', 'id', 'type', 'name', 'url', 'token', 'machine');
        }
        return $servers;
    }

    private function replyGetSessions(): void
    {
        $cfg       = $this->loadCfg();
        $cachePath = self::CACHE_DIR . '/sess_' . $this->sessionsCacheKey($cfg) . '.json';
        $cached    = $this->cacheGet($cachePath, self::MICRO_CACHE_MS);
        if ($cached !== null) $this->rawJson($cached);

        $servers = $this->getEnabledServers($cfg);

        $results = $this->fetchAllSessionsParallel($servers);

        [$sessions, $down] = $this->collectSessions($servers, $results);

        $serverStats = [];
        foreach ($results as $i => $result) {
            $srv = $servers[$i];
            $serverStats[] = [
                'name'            => $srv['name'],
                'type'            => $srv['type'],
                'status'          => $result['ok'] ? 'online' : 'error',
                'error'           => $result['error'] ?? null,
                'active_sessions' => count($result['sessions'] ?? []),
            ];
        }

        $dockerStats = [];
        $dockerCachePath = self::CACHE_DIR . '/docker_stats.json';
        $dockerCached = $this->cacheGet($dockerCachePath, 15000);
        if ($dockerCached !== null) {
            $dockerStats = @json_decode($dockerCached, true) ?: [];
        } elseif (count($sessions) > 0) {

            try {
                $dockerStats = $this->getDockerStats($servers);
                @file_put_contents($dockerCachePath, json_encode($dockerStats), LOCK_EX);
            } catch (\Throwable $e) {}
        }

        try { $this->recordSessions($sessions, $down); } catch (\Throwable $e) {  }

        foreach ($sessions as &$s) {
            $s['is_remote'] = !$this->isPrivateIp((string)($s['ip_address'] ?? ''));
        }
        unset($s);

        $json = (string)json_encode([
            'sessions'       => $sessions,
            'servers'        => $serverStats,
            'docker_stats'   => $dockerStats,
            'total_sessions' => count($sessions),
            'timestamp'      => time(),
            'no_servers'     => empty($servers),
            'last_activity'  => $this->lastActivity(),
        ]);
        $this->cachePut($cachePath, $json);

        $this->cachePut(self::CACHE_DIR . '/header_count', (string)count($sessions));

        $this->rawJson($json);
    }

    private function fetchAllSessionsParallel(array $servers, bool $rediscover = true): array
    {
        if (empty($servers) || !function_exists('curl_multi_init')) {

            $results = [];
            foreach ($servers as $srv) $results[] = $this->fetchSessions($srv);
            return $results;
        }

        $mh      = curl_multi_init();
        $handles = [];
        $tofaDetails = [];
        $results = [];

        foreach ($servers as $i => $srv) {
            $slow = $this->slowMark($srv);
            if ($slow !== null) {
                $results[$i] = ['ok' => false, 'sessions' => [], 'error' => (string)($slow['error'] ?? 'Request failed')];
                continue;
            }
            [$url, $hdrs] = $this->sessionEndpoint($srv);
            $isTofa = $srv['type'] === 'tofa';
            $ch = $this->getCurlHandle($url, $hdrs, $this->verifySsl, !$isTofa && $srv['type'] !== 'silo');
            curl_multi_add_handle($mh, $ch);
            $handles[$i] = $ch;
            if ($isTofa && $this->slowMark($srv, '_list') === null) {
                $details = $this->getCurlHandle($srv['url'] . self::TOFA_API . self::TOFA_SESSIONS, $hdrs, $this->verifySsl, false, self::TOFA_DETAIL_TIMEOUT);
                curl_multi_add_handle($mh, $details);
                $tofaDetails[$i] = $details;
            }
        }

        do {
            $status = curl_multi_exec($mh, $active);
            if ($active) curl_multi_select($mh, 1);
        } while ($active && $status === CURLM_OK);

        $errno = [];
        while ($info = curl_multi_info_read($mh)) {
            $errno[spl_object_id($info['handle'])] = (int)$info['result'];
        }

        $detailBodies = [];
        foreach ($tofaDetails as $i => $ch) {
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $e    = $errno[spl_object_id($ch)] ?? -1;
            if ($e === CURLE_OK && $code === 200) {
                $detailBodies[$i] = curl_multi_getcontent($ch) ?: '';
            } elseif ($e === CURLE_OPERATION_TIMEDOUT) {
                $this->cachePut($this->slowFile($servers[$i], '_list'), (string)json_encode(['at' => time(), 'url' => $servers[$i]['url']]));
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        foreach ($handles as $i => $ch) {
            $body = curl_multi_getcontent($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $took = (float)curl_getinfo($ch, CURLINFO_TOTAL_TIME);
            $e    = $errno[spl_object_id($ch)] ?? -1;
            $err  = $this->curlFailure($e);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);

            $srv   = $servers[$i];
            $index = (int)($srv['index'] ?? 0);

            if ($err === null && $code >= 200 && $code < 300) {
                if ($index > 0) $this->resetFailure($index);
                $results[$i] = $this->parseSessions($srv, $body ?: '', $detailBodies[$i] ?? '');
                if ($rediscover && $srv['type'] === 'plex' && $srv['machine'] === '' && $results[$i]['ok']) $this->keepMachineId($srv);
                continue;
            }

            if ($err === null && $code === 401) {
                $results[$i] = ['ok' => false, 'sessions' => [], 'error' => 'Invalid API key'];
                continue;
            }
            if ($srv['type'] === 'tofa' && $err === null && $code === 403) {
                $results[$i] = ['ok' => false, 'sessions' => [], 'error' => 'API key cannot read Tofa playback activity'];
                continue;
            }
            if ($srv['type'] === 'silo' && $err === null && in_array($code, [403, 503], true)) {
                $results[$i] = ['ok' => false, 'sessions' => [], 'error' => $this->siloHttpError($code, 'sessions')];
                continue;
            }

            $results[$i] = ['ok' => false, 'sessions' => [], 'error' => $err ?? "HTTP {$code}"];
            if ($err !== null && $took >= self::SLOW_AFTER_SEC) {
                $this->cachePut($this->slowFile($srv), (string)json_encode(['at' => time(), 'url' => $srv['url'], 'error' => $err]));
            }
            if ($index <= 0 || !$rediscover) continue;

            if ($this->incrementFailure($index) % self::REDISCOVER_AFTER !== 0) continue;

            $newUrl = $this->tryRediscover($srv);
            if ($newUrl === '' || $newUrl === rtrim($srv['url'], '/')) continue;

            $retry = $this->fetchSessions(['url' => $newUrl] + $srv);
            if ($retry['ok'] ?? false) {
                $this->updateServer($srv, 'URL', $newUrl);
                $this->resetFailure($index);
                $results[$i] = $retry;
            }
        }

        curl_multi_close($mh);
        ksort($results);
        return $results;
    }

    private function slowFile(array $srv, string $part = ''): string
    {
        return self::CACHE_DIR . '/slow_' . (int)($srv['id'] ?? 0) . $part . '.json';
    }

    private function slowMark(array $srv, string $part = ''): ?array
    {
        $slow = @json_decode((string)@file_get_contents($this->slowFile($srv, $part)), true);
        return is_array($slow) && ($slow['url'] ?? '') === $srv['url']
            && time() - (int)($slow['at'] ?? 0) < self::SLOW_SKIP_SEC ? $slow : null;
    }

    private function sessionEndpoint(array $srv): array
    {
        return match($srv['type']) {
            'plex' => [
                $srv['url'] . '/status/sessions',
                ['X-Plex-Token' => $srv['token'], 'Accept' => 'application/json'],
            ],
            'tofa' => [
                $srv['url'] . self::TOFA_API . self::TOFA_NOW_PLAYING,
                $this->mediaAuthHeaders('tofa', $srv['token']),
            ],
            'silo' => [
                $srv['url'] . self::SILO_API . '/admin/sessions?limit=200',
                $this->mediaAuthHeaders('silo', $srv['token']),
            ],
            default => [
                $srv['url'] . '/Sessions?ActiveWithinSeconds=960',
                $this->mediaAuthHeaders($srv['type'], $srv['token']),
            ],
        };
    }

    private function parseSessions(array $srv, string $body, string $details = ''): array
    {
        try {
            return match($srv['type']) {
                'plex'     => $this->parsePlexBody($srv, $body),
                'jellyfin' => $this->parseJellyfinBody($srv, $body),
                'emby'     => $this->parseEmbyBody($srv, $body),
                'tofa'     => $this->parseTofaBody($srv, $body, $details),
                'silo'     => $this->parseSiloBody($srv, $body),
                default    => ['ok' => false, 'sessions' => [], 'error' => 'Unknown type'],
            };
        } catch (\Throwable $e) {
            return ['ok' => false, 'sessions' => [], 'error' => 'Unexpected response'];
        }
    }

    private function fetchSessions(array $srv): array
    {
        return match($srv['type']) {
            'plex'             => $this->fetchPlexSessions($srv),
            'jellyfin', 'emby' => $this->fetchJellyfinSessions($srv),
            'tofa'             => $this->fetchTofaSessions($srv),
            'silo'             => $this->fetchSiloSessions($srv),
            default            => ['ok' => false, 'sessions' => [], 'error' => 'Unknown server type'],
        };
    }

    private function fetchPlexSessions(array $srv): array
    {
        $url = $srv['url'] . '/status/sessions';
        [$body, $httpCode, $err] = $this->httpGet($url, [
            'X-Plex-Token' => $srv['token'],
            'Accept'       => 'application/json',
        ]);

        if ($err !== null) return ['ok' => false, 'sessions' => [], 'error' => $err];
        if ($httpCode === 401) return ['ok' => false, 'sessions' => [], 'error' => 'Invalid Plex token'];
        if ($httpCode !== 200) return ['ok' => false, 'sessions' => [], 'error' => "HTTP {$httpCode}"];

        return $this->parseSessions($srv, (string)$body);
    }

    private function parsePlexBody(array $srv, string $body): array
    {
        $data = @json_decode($body, true);
        if (!is_array($data)) return ['ok' => false, 'sessions' => [], 'error' => 'Invalid JSON response'];
        if (!is_array($data['MediaContainer'] ?? null)) return ['ok' => false, 'sessions' => [], 'error' => 'Unexpected response'];

        $sessions = [];
        foreach ((array)($data['MediaContainer']['Metadata'] ?? []) as $item) {
            if (!is_array($item)) continue;
            $player   = $item['Player']   ?? [];
            $user     = $item['User']     ?? [];
            $media    = $this->plexSelected($item['Media'] ?? null) ?? [];
            $stream   = $this->plexSelected($media['Part'] ?? null) ?? [];
            $tracks   = [];

            foreach ((array)($stream['Stream'] ?? []) as $s) {
                if (is_array($s)) $tracks[$this->int($s['streamType'] ?? 0)][] = $s;
            }
            $videoS = $this->plexSelected($tracks[1] ?? null);
            $audioS = $this->plexSelected($tracks[2] ?? null);
            $subS   = $this->plexSelected($tracks[3] ?? null);
            if (!empty($audioS['selected']) && empty($subS['selected'])) $subS = null;

            $playType  = $this->normalizePlexPlayType($item);
            $resConversion = '';
            if ($playType === 'transcode') {
                $srcW = $this->int($videoS['width']  ?? 0);
                $srcH = $this->int($videoS['height'] ?? 0);
                if ($srcW <= 0) $srcW = $this->int($media['width']  ?? 0);
                if ($srcH <= 0) $srcH = $this->int($media['height'] ?? 0);
                $stmW = $this->int($item['TranscodeSession']['width']  ?? 0);
                $stmH = $this->int($item['TranscodeSession']['height'] ?? 0);
                $srcLabel = $this->resLabelWH($srcW, $srcH);
                $stmLabel = $this->resLabelWH($stmW, $stmH);
                if ($srcLabel !== '' && $stmLabel !== '' && $srcLabel !== $stmLabel) {
                    $resConversion = $srcLabel . chr(0xe2).chr(0x86).chr(0x92) . $stmLabel;
                } elseif ($stmLabel !== '') {
                    $resConversion = $stmLabel;
                } elseif ($srcLabel !== '') {
                    $resConversion = $srcLabel;
                }
            }
            $thumbPath = $this->str($item['grandparentThumb'] ?? $item['parentThumb'] ?? $item['thumb'] ?? '');
            $thumbUrl  = ($thumbPath !== '' && $srv['url'] !== '')
                ? rtrim($srv['url'], '/') . '/photo/:/transcode?width=600&height=900&minSize=1&url=' . urlencode($thumbPath)
                : '';

            $playerState = strtolower($this->str($player['state'] ?? null, 'playing'));
            $sessionBandwidth = $this->int($item['Session']['bandwidth'] ?? $media['bitrate'] ?? 0);

            if ($playerState === 'paused') $sessionBandwidth = 0;

            $audioCodec = $this->str($audioS['codec'] ?? '');
            if (strtolower($audioCodec) === 'dca') $audioCodec = 'dts';

            $sessions[] = $this->normalizeSession([
                'server_name'           => $srv['name'],
                'server_id'             => (int)($srv['id'] ?? 0),
                'server_type'           => 'plex',
                'session_id'            => $this->str($item['sessionKey']                 ?? $player['machineIdentifier'] ?? ''),
                'session_key'           => $this->str($item['sessionKey']                 ?? ''),
                'plex_session_uuid'     => $this->str($item['Session']['id']              ?? ''),
                'title'                 => $this->buildTitle($item),
                'user'                  => $this->str($user['title']                      ?? null, 'Unknown'),
                'device'                => $this->str($player['title']                    ?? null, 'Unknown'),
                'client'                => $this->str($player['product']                  ?? ''),
                'platform'              => $this->str($player['platform']                 ?? ''),
                'ip_address'            => $this->str($player['address']                  ?? ''),
                'state'                 => $playerState,
                'play_type'             => $playType,
                'progress_ms'           => $this->int($item['viewOffset']                 ?? 0),
                'duration_ms'           => $this->int($item['duration']                   ?? 0),

                'bandwidth_kbps'        => $sessionBandwidth,
                'quality'               => $this->formatPlexQuality($this->str($media['videoResolution'] ?? '')),
                'stream_resolution'     => ($playType === 'transcode' && isset($item['TranscodeSession']))
                                            ? $this->heightToLabel($this->int($item['TranscodeSession']['height'] ?? 0))
                                            : $this->formatPlexQuality($this->str($media['videoResolution'] ?? '')),
                'resolution_label'      => $resConversion,
                'bitrate'               => $this->int($media['bitrate']                   ?? 0),
                'container'             => $this->str($media['container']                 ?? ''),
                'video_codec'           => $this->str($videoS['codec']                    ?? ''),
                'bit_depth'             => $this->int($videoS['bitDepth']                 ?? 0),
                'video_range'           => $this->detectPlexVideoRange($videoS),
                'audio_codec'           => $audioCodec,
                'audio_channels'        => $this->int($audioS['channels']                 ?? 0),
                'audio_spatial'         => '',
                'subtitle_language'     => $this->str($subS['language']                   ?? ''),
                'subtitle_codec'        => $this->str($subS['codec']                      ?? ''),
                'transcode_video_codec' => ($playType === 'transcode') ? $this->str($item['TranscodeSession']['videoCodec'] ?? '') : '',
                'transcode_speed'       => ($playType === 'transcode') ? $this->float($item['TranscodeSession']['speed']    ?? 0) : 0,
                'hw_accel'              => ($playType === 'transcode') ? $this->plexHwAccel($item) : '',
                'transcode_reasons'     => '',
                'transcode_buffer_pct'  => 0,
                'thumb_url'             => $thumbUrl,
                'media_type'            => strtolower($this->str($item['type']            ?? null, 'video')),
                'library_id'            => $this->str($item['librarySectionID']           ?? ''),
                'year'                  => ($item['type'] ?? '') === 'movie' ? $this->int($item['year'] ?? 0) : 0,
                'summary'               => $this->str($item['summary']                    ?? ''),
            ]);
        }

        return ['ok' => true, 'sessions' => $sessions];
    }

    private function plexSelected($list): ?array
    {
        $list = array_values(array_filter(is_array($list) ? $list : [], 'is_array'));
        foreach ($list as $entry) {
            if (!empty($entry['selected'])) return $entry;
        }
        return $list[0] ?? null;
    }

    private function normalizePlexPlayType(array $item): string
    {
        $ts = $item['TranscodeSession'] ?? null;
        if ($ts === null) return 'direct_play';
        return strtolower($this->str($ts['videoDecision'] ?? null, 'copy')) === 'transcode'
            ? 'transcode' : 'direct_stream';
    }

    private function hwName($v): string
    {
        if (!is_string($v) || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $v)) return '';
        $v = strtolower($v);
        return ($v === 'none' || $v === 'unknown') ? '' : $v;
    }

    private function plexHwAccel(array $item): string
    {
        foreach (['transcodeHwEncoding', 'transcodeHwDecoding'] as $key) {
            $name = $this->hwName($item['TranscodeSession'][$key] ?? '');
            if ($name !== '') return $name;
        }
        return '';
    }

    private function formatPlexQuality(string $res): string
    {
        if ($res === '') return '';
        return $res;
    }

    private function heightToLabel(int $h, int $w = 0): string
    {
        if ($h <= 0 && $w <= 0) return '';
        if ($h > 1440 || $w >= 3200) return '4k';
        if ($h > 1080 || $w >= 2200) return '1440';
        if ($h > 720  || $w >= 1600) return '1080';
        if ($h > 576  || $w >= 1100) return '720';
        if ($h > 480)  return '576';
        return '480';
    }

    private function resLabelWH(int $w, int $h): string
    {
        if ($w > 0) {
            if ($w >= 3200) return '4K';
            if ($w >= 2200) return '1440p';
            if ($w >= 1600) return '1080p';
            if ($w >= 1100) return '720p';
            if ($w >= 700)  return '480p';
            if ($w >= 500)  return '360p';
            return '240p';
        }
        if ($h <= 0) return '';
        if ($h >= 2000) return '4K';
        if ($h >= 1300) return '1440p';
        if ($h >= 900)  return '1080p';
        if ($h >= 600)  return '720p';
        if ($h >= 350)  return '480p';
        if ($h >= 200)  return '360p';
        return '240p';
    }

    private function detectPlexVideoRange(?array $videoStream): string
    {
        if ($videoStream === null) return '';

        if (!empty($videoStream['DOVIPresent'])) return 'Dolby Vision';
        $colorTrc = strtolower($this->str($videoStream['colorTrc'] ?? ''));
        if ($colorTrc === 'smpte2084')    return 'HDR10';
        if ($colorTrc === 'arib-std-b67') return 'HLG';

        $colorSpace = strtolower($this->str($videoStream['colorSpace'] ?? ''));
        if (strpos($colorSpace, 'bt2020') !== false) return 'HDR';
        return 'SDR';
    }

    private function subCodecLabel(string $codec): string
    {
        return match(strtolower($codec)) { 'subrip' => 'srt', 'pgssub' => 'pgs', 'dvdsub' => 'vobsub', default => $codec };
    }

    private function jfLanguage(array $stream): string
    {
        $name = $this->str($stream['DisplayLanguage'] ?? $stream['LocalizedLanguage'] ?? '');
        if ($name === '') {
            $code = $this->str($stream['Language'] ?? '');
            if ($code === '') return $this->str($stream['DisplayTitle'] ?? '');
            $name = self::LANG_NAMES[strtolower($code)] ?? $code;
        }
        return trim(substr($name, 0, strcspn($name, ',;')));
    }

    private function jfVideoRange(array $stream): string
    {
        foreach (['VideoRangeType', 'ExtendedVideoType', 'VideoRange'] as $key) {
            $v = $stream[$key] ?? '';
            if (!is_string($v)) continue;
            $k = strtolower(str_replace(' ', '', $v));
            if (in_array($k, ['', 'none', 'unknown', 'doviinvalid'], true)) continue;
            if (strpos($k, 'dovi') === 0) return 'Dolby Vision';
            return match($k) {
                'dolbyvision'          => 'Dolby Vision',
                'sdr'                  => 'SDR',
                'hdr'                  => 'HDR',
                'hdr10'                => 'HDR10',
                'hdr10plus', 'hdr10+'  => 'HDR10+',
                'hlg', 'hyperloggamma' => 'HLG',
                default                => $v,
            };
        }
        return '';
    }

    private function fetchJellyfinSessions(array $srv): array
    {
        $url = $srv['url'] . '/Sessions?ActiveWithinSeconds=960';
        [$body, $httpCode, $err] = $this->httpGet($url, $this->mediaAuthHeaders($srv['type'], $srv['token']));

        if ($err !== null) return ['ok' => false, 'sessions' => [], 'error' => $err];
        if ($httpCode === 401) return ['ok' => false, 'sessions' => [], 'error' => 'Invalid API key'];
        if ($httpCode !== 200) return ['ok' => false, 'sessions' => [], 'error' => "HTTP {$httpCode}"];

        return $this->parseSessions($srv, (string)$body);
    }

    private function parseJellyfinBody(array $srv, string $body): array
    {
        $data = @json_decode($body, true);
        if (!is_array($data)) return ['ok' => false, 'sessions' => [], 'error' => 'Invalid JSON response'];
        if (strncmp(ltrim($body), '[', 1) !== 0) return ['ok' => false, 'sessions' => [], 'error' => 'Unexpected response'];

        $sessions = [];
        foreach ($data as $item) {
            $nowPlaying = $item['NowPlayingItem'] ?? null;
            if (!is_array($nowPlaying)) continue;

            $playState = is_array($item['PlayState'] ?? null)       ? $item['PlayState']       : [];
            $transInfo = is_array($item['TranscodingInfo'] ?? null) ? $item['TranscodingInfo'] : null;
            $playType  = $this->normalizeJfPlayType($transInfo, $this->str($playState['PlayMethod'] ?? ''));

            $durationMs = (int)($this->int($nowPlaying['RunTimeTicks'] ?? 0) / 10000);
            $progressMs = (int)($this->int($playState['PositionTicks'] ?? 0) / 10000);
            $state      = ($playState['IsPaused'] ?? false) ? 'paused' : 'playing';

            $mediaType = strtolower($this->str($nowPlaying['Type'] ?? null, 'video'));
            if ($mediaType === 'audio') $mediaType = 'track';

            $videoCodec = $audioCodec = $container = $quality = '';
            $audioSpatial = $subLang = $subCodec = '';
            $bitrate = $audioChannels = $bitDepth = 0;
            $fileBits = $videoBits = $audioBits = 0;
            $videoRange = '';
            $srcW = 0;

            $src = $this->jfPlayingSource($nowPlaying['MediaSources'] ?? null, $playState['MediaSourceId'] ?? null);
            if ($src !== null) {
                $container = $this->jfContainer($src['Container'] ?? '', $src['Path'] ?? $nowPlaying['Path'] ?? '');
                $fileBits  = $this->int($src['Bitrate'] ?? 0);
                $streams   = $src['MediaStreams'] ?? [];
            } else {
                $container = $this->jfContainer($nowPlaying['Container'] ?? '', $nowPlaying['Path'] ?? '');
                $streams   = $nowPlaying['MediaStreams'] ?? [];
            }

            $audioIdx = is_int($playState['AudioStreamIndex'] ?? null)    ? $playState['AudioStreamIndex']    : null;
            $subIdx   = is_int($playState['SubtitleStreamIndex'] ?? null) ? $playState['SubtitleStreamIndex'] : null;

            foreach ((array)$streams as $s) {
                $sType = $s['Type'] ?? '';
                $sIdx  = $s['Index'] ?? null;
                if ($sType === 'Video' && $videoCodec === '') {
                    $videoCodec = $this->str($s['Codec'] ?? '');
                    $h = $this->int($s['Height'] ?? 0);
                    $srcW = $this->int($s['Width'] ?? 0);
                    if ($h > 0) $quality = (string)$h;
                    $bitDepth   = $this->int($s['BitDepth'] ?? 0);
                    $videoBits  = $this->int($s['BitRate'] ?? 0);
                    $videoRange = $this->jfVideoRange($s);
                }
                if ($sType === 'Audio' && ($audioCodec === '' || ($audioIdx !== null && $sIdx === $audioIdx))) {
                    $audioCodec    = $this->str($s['Codec']    ?? '');
                    $audioChannels = $this->int($s['Channels'] ?? 0);
                    $audioBits     = $this->int($s['BitRate']  ?? 0);
                    $spatial       = $this->str($s['AudioSpatialFormat'] ?? '');
                    $audioSpatial  = match($spatial) { '', 'None' => '', 'DolbyAtmos' => 'Dolby Atmos', 'DTSX' => 'DTS:X', default => $spatial };
                }
                if ($sType === 'Subtitle' && ($subIdx !== null ? $sIdx === $subIdx : $subLang === '')) {
                    $subLang  = $this->jfLanguage($s);
                    $subCodec = $this->str($s['Codec']     ?? '');
                    $subCodec = $this->subCodecLabel($subCodec);
                }
            }

            if ($quality === '') {
                $h = $this->int($nowPlaying['Height'] ?? 0);
                if ($h > 0) {
                    $quality = (string)$h;
                    $srcW    = $this->int($nowPlaying['Width'] ?? 0);
                }
            }

            $fileBits = $fileBits ?: $this->int($nowPlaying['Bitrate'] ?? 0) ?: ($videoCodec !== '' ? $videoBits : $audioBits);

            $hwAccel = '';
            $transcodeReasons = '';
            $transcodeBufPct = 0.0;
            if ($transInfo !== null) {
                if ($videoCodec === '') $videoCodec = $this->str($transInfo['VideoCodec']    ?? '');
                if ($audioCodec === '') $audioCodec = $this->str($transInfo['AudioCodec']    ?? '');
                $bitrate = (int)($this->int($transInfo['Bitrate'] ?? 0) / 1000);
                if ($quality    === '') {
                    $h = $this->int($transInfo['Height'] ?? 0);
                    if ($h > 0) $quality = (string)$h;
                }
                if ($playType === 'transcode' && !empty($transInfo['VideoCodec'])) $hwAccel = $this->jfHwAccel($transInfo);
                $transcodeBufPct = $this->float($transInfo['CompletionPercentage'] ?? 0);
                $reasons         = $transInfo['TranscodeReasons'] ?? [];
                if (is_array($reasons) && !empty($reasons)) {

                    $transcodeReasons = implode(', ', array_filter(array_map(function($r) {
                        return preg_replace('/([a-z])([A-Z])/', '$1 $2', $this->str($r));
                    }, $reasons)));
                }
            }

            if ($bitrate === 0 && $playType !== 'transcode') $bitrate = (int)($fileBits / 1000);

            $imageId  = $this->str($nowPlaying['SeriesId'] ?? $nowPlaying['SeasonId'] ?? $nowPlaying['Id'] ?? '');
            $thumbUrl = ($imageId && $srv['url'] !== '')
                ? rtrim($srv['url'], '/') . '/Items/' . urlencode($imageId) . '/Images/Primary?maxHeight=600&maxWidth=400&quality=96'
                : '';

            $jfResConversion = '';
            if ($playType === 'transcode' && $transInfo !== null) {
                $srcLabel = $this->resLabelWH($srcW, (int)$quality);
                $stmW2 = $this->int($transInfo['Width'] ?? 0);
                $stmH2 = $this->int($transInfo['Height'] ?? 0);
                $stmLabel = $this->resLabelWH($stmW2, $stmH2);
                if ($srcLabel !== '' && $stmLabel !== '' && $srcLabel !== $stmLabel) {
                    $jfResConversion = $srcLabel . chr(0xe2).chr(0x86).chr(0x92) . $stmLabel;
                } elseif ($srcLabel !== '') {
                    $jfResConversion = $srcLabel;
                }
            }

            $sessions[] = $this->normalizeSession([
                'server_name'           => $srv['name'],
                'server_id'             => (int)($srv['id'] ?? 0),
                'server_type'           => 'jellyfin',
                'session_id'            => $this->str($item['Id']             ?? ''),
                'session_key'           => $this->str($item['Id']             ?? ''),
                'title'                 => $this->buildJfTitle($nowPlaying),
                'user'                  => $this->str($item['UserName']       ?? null, 'Unknown'),
                'device'                => $this->str($item['DeviceName']     ?? null, 'Unknown'),
                'client'                => $this->str($item['Client']         ?? ''),
                'platform'              => $this->str($item['Client']         ?? ''),
                'ip_address'            => $this->str($item['RemoteEndPoint'] ?? ''),
                'state'                 => $state,
                'play_type'             => $playType,
                'progress_ms'           => $progressMs,
                'duration_ms'           => $durationMs,

                'bandwidth_kbps'        => ($state === 'paused') ? 0 : $bitrate,
                'quality'               => $this->heightToLabel((int)$quality, $srcW),
                'stream_resolution'     => ($playType === 'transcode' && $this->int($transInfo['Height'] ?? 0) > 0)
                                            ? $this->heightToLabel($this->int($transInfo['Height']), $this->int($transInfo['Width'] ?? 0))
                                            : $this->heightToLabel((int)$quality, $srcW),
                'resolution_label'      => $jfResConversion,
                'bitrate'               => $bitrate,
                'container'             => $container,
                'video_codec'           => $videoCodec,
                'bit_depth'             => $bitDepth,
                'video_range'           => $videoRange,
                'audio_codec'           => $audioCodec,
                'audio_channels'        => $audioChannels,
                'audio_spatial'         => $audioSpatial,
                'subtitle_language'     => $subLang,
                'subtitle_codec'        => $subCodec,
                'transcode_video_codec' => ($playType === 'transcode') ? $this->str($transInfo['VideoCodec'] ?? '') : '',
                'transcode_speed'       => 0,
                'hw_accel'              => $hwAccel,
                'transcode_reasons'     => $transcodeReasons,
                'transcode_buffer_pct'  => $transcodeBufPct,
                'thumb_url'             => $thumbUrl,
                'media_type'            => $mediaType,
                'library_id'            => $this->jfLibraryId($srv, $this->str($nowPlaying['Path'] ?? '')),
                'year'                  => $mediaType === 'movie' ? $this->int($nowPlaying['ProductionYear'] ?? 0) : 0,
                'summary'               => $this->str($nowPlaying['Overview']    ?? ''),
            ]);
        }

        return ['ok' => true, 'sessions' => $sessions];
    }

    private function jfPlayingSource($sources, $id): ?array
    {
        $sources = array_values(array_filter(is_array($sources) ? $sources : [], 'is_array'));
        foreach ($sources as $src) {
            if ($id !== null && ($src['Id'] ?? null) === $id) return $src;
        }
        return $sources[0] ?? null;
    }

    private function normalizeJfPlayType(?array $transInfo, string $playMethod): string
    {
        if ($transInfo !== null) {
            $videoDirect = !empty($transInfo['IsVideoDirect']);
            $audioDirect = !empty($transInfo['IsAudioDirect']);
            if ($videoDirect || (empty($transInfo['VideoCodec']) && $audioDirect)) return 'direct_stream';
        }
        if ($playMethod !== '') return strcasecmp($playMethod, 'Transcode') === 0 ? 'transcode' : 'direct_play';
        return $transInfo !== null ? 'transcode' : 'direct_play';
    }

    private function jfContainer($container, $path): string
    {
        $names = array_values(array_filter(array_map('trim', explode(',', $this->str($container)))));
        if (count($names) < 2) return $names[0] ?? '';
        $ext = strtolower(pathinfo($this->str($path), PATHINFO_EXTENSION));
        foreach ($names as $n) if (strtolower($n) === $ext) return $n;
        return in_array('mp4', $names, true) ? 'mp4' : $names[0];
    }

    private function jfHwAccel(array $transInfo): string
    {
        $hw = '';
        foreach (['VideoEncoder', 'VideoDecoder'] as $side) {
            if (($transInfo[$side . 'IsHardware'] ?? false) !== true) continue;
            $name = $this->hwName($transInfo[$side . 'HwAccel'] ?? '');
            if ($name !== '') return $name;
            $hw = 'yes';
        }
        return $hw !== '' ? $hw : $this->hwName($transInfo['HardwareAccelerationType'] ?? '');
    }

    private function parseEmbyBody(array $srv, string $body): array
    {
        $result = $this->parseJellyfinBody($srv, $body);
        foreach ($result['sessions'] as &$s) $s['server_type'] = 'emby';
        unset($s);
        return $result;
    }

    private function fetchTofaSessions(array $srv): array
    {
        [$url, $headers] = $this->sessionEndpoint($srv);
        [$body, $code, $error] = $this->httpGet($url, $headers, followRedirects: false);
        if ($code !== 200 || $body === null) {
            $error ??= match ($code) {
                401 => 'Invalid API key',
                403 => 'API key cannot read Tofa playback activity',
                default => "HTTP {$code}",
            };
            return ['ok' => false, 'sessions' => [], 'error' => $error];
        }
        [$details, $detailCode] = $this->httpGet($srv['url'] . self::TOFA_API . self::TOFA_SESSIONS, $headers, followRedirects: false, timeout: self::TOFA_DETAIL_TIMEOUT);
        return $this->parseSessions($srv, $body, $detailCode === 200 ? (string)$details : '');
    }

    private function parseTofaBody(array $srv, string $body, string $details): array
    {
        if (!is_array(json_decode($body)->sessions ?? null)) {
            return ['ok' => false, 'sessions' => [], 'error' => 'Invalid Tofa playback response'];
        }
        $data = json_decode($body, true);
        $byId = [];
        foreach ((array)json_decode($details, true) as $detail) {
            $detailId = $this->str($detail['session_id'] ?? '');
            if ($detailId !== '') $byId[$detailId] = $detail;
        }

        $mediaById = $this->tofaMediaInfo($srv, array_column($data['sessions'], 'media_id'));
        $sessions = [];
        foreach ($data['sessions'] as $entry) {
            $id = $this->str($entry['session_id'] ?? '');
            if ($id === '') continue;
            $entry = array_replace($byId[$id] ?? [], array_filter($entry, static fn($value) => $value !== null));
            $title = $this->str($entry['media_title'] ?? null, 'Unknown');
            $mediaId = $this->str($entry['media_id'] ?? '');
            $media = $mediaById[$mediaId] ?? [];
            $live = !empty($entry['live_channel_id']);
            $duration = $this->int($entry['duration_ms'] ?? 0);
            $position = $this->int($entry['position_ms'] ?? round($duration * $this->float($entry['progress_pct'] ?? 0) / 100));
            $playType = match ($entry['play_method'] ?? '') {
                'Transcode' => 'transcode',
                'DirectStream' => 'direct_stream',
                default => 'direct_play',
            };
            $state = !empty($entry['is_paused']) ? 'paused'
                : (($entry['player_state'] ?? '') === 'buffering' ? 'buffering' : 'playing');
            $source = $this->tofaResolution($this->str($entry['source_resolution'] ?? ''));
            $resolution = $this->tofaResolution($this->str($entry['resolution'] ?? '')) ?: $source;
            $bitrate = $this->int($entry['observed_bitrate_kbps'] ?? $entry['source_bitrate_kbps'] ?? 0);
            $encode = $entry['video_encode'] ?? null;
            $reasons = $entry['transcode_reasons'] ?? $entry['transcode_reason_codes'] ?? [];

            $sessions[$id] = $this->normalizeSession([
                'server_name'    => $srv['name'],
                'server_id'      => $srv['id'] ?? 0,
                'server_type'    => 'tofa',
                'session_id'     => $id,
                'session_key'    => $id,
                'title'          => $title,
                'media_type'     => $live ? 'channel' : ($this->str($media['type'] ?? '') ?: (preg_match('/\bS\d+E\d+\b/i', $title) ? 'episode' : 'video')),
                'library_id'     => $this->str($media['library'] ?? ''),
                'year'           => ($media['type'] ?? '') === 'movie' ? $this->int($entry['year'] ?? 0) : 0,
                'user'           => $this->str($entry['profile_name'] ?? $entry['username'] ?? null, 'Unknown'),
                'device'         => $this->str($entry['device_name'] ?? $entry['device_model'] ?? null, 'Unknown'),
                'client'         => $this->str($entry['client_name'] ?? ''),
                'platform'       => $this->str($entry['platform'] ?? ''),
                'ip_address'     => $this->str($entry['client_ip'] ?? ''),
                'state'          => $state,
                'play_type'      => $playType,
                'duration_ms'    => $duration,
                'progress_ms'    => $position,
                'quality'        => $source ?: $resolution,
                'stream_resolution' => $resolution,
                'resolution_label'  => ($source !== '' && $resolution !== '' && $source !== $resolution)
                    ? $this->tofaQuality($source) . '→' . $this->tofaQuality($resolution) : '',
                'bitrate'        => $bitrate,
                'bandwidth_kbps' => $state === 'paused' ? 0 : $bitrate,
                'video_codec'    => $this->str($entry['video_codec'] ?? ''),
                'audio_codec'    => $this->str($entry['output_audio_codec'] ?? $entry['audio_codec'] ?? ''),
                'video_range'    => $this->tofaVideoRange($this->str($entry['source_hdr'] ?? '')),
                'subtitle_language'     => $this->str($entry['selected_subtitle']['language'] ?? ''),
                'subtitle_codec'        => $this->subCodecLabel($this->str($entry['selected_subtitle']['codec'] ?? '')),
                'transcode_video_codec' => $playType === 'transcode' ? $this->str($entry['output_video_codec'] ?? '') : '',
                'transcode_speed'       => $this->float($entry['transcode_speed'] ?? 0),
                'hw_accel'              => $playType === 'transcode' && is_array($encode) && !empty($encode['hardware'])
                    ? $this->hwName($encode['backend'] ?? '') : '',
                'transcode_reasons'     => implode(', ', array_filter((array)$reasons, 'is_string')),
                'thumb_url'      => preg_match('#^' . self::TOFA_UUID . '$#iD', $mediaId)
                    ? $srv['url'] . self::TOFA_API . '/artwork/' . $mediaId . '/poster' : '',
                'summary'        => $this->str($media['overview'] ?? ''),
            ]);
        }

        foreach ((array)($data['live_sessions'] ?? []) as $entry) {
            $id = $this->str($entry['session_id'] ?? '');
            if ($id === '' || isset($sessions[$id])) continue;
            $viewer = $entry['viewer'] ?? [];
            $player = $entry['player'] ?? [];
            $sent = $entry['sent'] ?? [];
            $state = match ($player['player_state'] ?? '') {
                'paused', 'buffering' => $player['player_state'],
                default => 'playing',
            };
            $resolution = $this->heightToLabel($this->int($sent['height'] ?? $viewer['rendition_height'] ?? 0));
            $bitrate = $this->int($sent['bitrate_kbps'] ?? $player['bitrate_kbps'] ?? 0);
            $sessions[$id] = $this->normalizeSession([
                'server_name'    => $srv['name'],
                'server_id'      => $srv['id'] ?? 0,
                'server_type'    => 'tofa',
                'session_id'     => $id,
                'session_key'    => $id,
                'can_stop'       => false,
                'title'          => $this->str($viewer['programme_title'] ?? $viewer['channel_name'] ?? null, 'Live TV'),
                'media_type'     => 'channel',
                'user'           => $this->str($viewer['profile_name'] ?? $viewer['user_name'] ?? null, 'Unknown'),
                'device'         => $this->str($viewer['device_name'] ?? $viewer['device_model'] ?? null, 'Unknown'),
                'client'         => $this->str($viewer['client_name'] ?? ''),
                'platform'       => $this->str($entry['platform'] ?? ''),
                'state'          => $state,
                'play_type'      => ($viewer['delivery'] ?? '') === 'transcode' ? 'transcode' : 'direct_stream',
                'quality'        => $resolution,
                'stream_resolution' => $resolution,
                'bitrate'        => $bitrate,
                'bandwidth_kbps' => $state === 'paused' ? 0 : $bitrate,
                'video_codec'    => $this->str($sent['video_codec'] ?? ''),
                'audio_codec'    => $this->str($sent['audio_codec'] ?? ''),
                'audio_channels' => $this->int($sent['audio_channels'] ?? 0),
            ]);
        }

        return ['ok' => true, 'sessions' => array_values($sessions)];
    }

    private function tofaMediaInfo(array $srv, array $ids): array
    {
        $ids = array_unique(array_filter($ids, static fn($id) => is_string($id) && preg_match('#^' . self::TOFA_UUID . '$#iD', $id)));
        if (!$ids) return [];
        $cachePath = self::CACHE_DIR . '/tofa_media_' . (int)($srv['id'] ?? 0) . '.json';
        $serverKey = hash('sha256', $srv['url'] . "\0" . $srv['token']);
        $cache = json_decode((string)$this->cacheGet($cachePath, self::LIBRARY_CACHE_TTL * 1000), true);
        $known = ($cache['server'] ?? '') === $serverKey && is_array($cache['media'] ?? null)
            ? array_filter($cache['media'], 'is_array') : [];
        $missing = array_slice(array_values(array_diff($ids, array_keys($known))), 0, 50);
        if (!$missing) return $known;

        $headers = $this->mediaAuthHeaders('tofa', $srv['token']);
        $url = $srv['url'] . self::TOFA_API . '/media/batch';
        [$body, $code] = $this->httpSendJson($url, json_encode(['ids' => $missing]), $headers, timeout: 2);
        $data = $code === 200 && is_string($body) ? json_decode($body, true) : null;

        $media = array_intersect_key($known, array_flip($ids));
        foreach ($missing as $id) $media[$id] = [];
        foreach (is_array($data) ? $data : [] as $item) {
            $id = $this->str($item['id'] ?? '');
            if (!in_array($id, $missing, true)) continue;
            $media[$id] = [
                'type' => match ($item['media_type'] ?? '') {
                    'movie' => 'movie',
                    'tv' => 'episode',
                    default => 'video',
                },
                'overview' => $this->str($item['overview'] ?? ''),
                'library' => $this->str($item['library_id'] ?? ''),
            ];
        }
        $this->cachePut($cachePath, (string)json_encode(['server' => $serverKey, 'media' => $media]));
        return $media;
    }

    private function tofaResolution(string $value): string
    {
        if (preg_match('/^(?:4k|uhd)$/i', $value)) return '4k';
        if (!preg_match('/^(?:(\d{1,5})\s*[x×]\s*)?(\d{3,4})[pi]?$/iu', $value, $m)) return '';
        $wide = $m[1] === '' ? '' : $this->resLabelWH((int)$m[1], 0);
        return $wide === '4K' ? '4k' : $this->heightToLabel(max((int)$m[2], (int)$wide));
    }

    private function tofaVideoRange(string $value): string
    {
        $plain = strtolower(str_replace(['_', '-'], '', $value));
        $label = $plain === '' ? '' : $this->jfVideoRange(['VideoRange' => $plain]);
        return $label === $plain ? $value : $label;
    }

    private function tofaQuality(string $resolution): string
    {
        return $resolution === '4k' ? '4K' : ($resolution === '' ? '' : $resolution . 'p');
    }

    private function fetchSiloSessions(array $srv): array
    {
        [$url, $headers] = $this->sessionEndpoint($srv);
        [$body, $code, $error] = $this->httpGet($url, $headers, followRedirects: false);
        if ($code !== 200 || $body === null) {
            return ['ok' => false, 'sessions' => [], 'error' => $error ?? $this->siloHttpError($code, 'sessions')];
        }
        return $this->parseSessions($srv, $body);
    }

    private function siloHttpError(int $code, string $op): string
    {
        $messages = [
            'sessions' => [
                401 => 'Invalid API key',
                403 => 'API key cannot read Silo playback sessions',
                503 => 'Silo playback sessions unavailable',
            ],
            'test' => [
                401 => 'Authentication failed - check your Silo API key',
                403 => 'API key needs the admin:monitor:read scope, on an admin account',
                404 => 'Silo API not found - check the server URL',
                503 => 'Silo playback sessions unavailable',
            ],
            'stop' => [
                403 => 'Use a Silo API key with the admin:sessions:control scope to stop streams',
                404 => 'The Silo stream has already ended',
                409 => 'Silo could not stop the stream yet; try again',
                503 => 'Silo could not stop the stream yet; try again',
            ],
        ];
        return $messages[$op][$code] ?? "HTTP {$code}";
    }

    private function parseSiloBody(array $srv, string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data) || !is_array($data['items'] ?? null)) {
            return ['ok' => false, 'sessions' => [], 'error' => 'Invalid Silo sessions response'];
        }

        $mediaById = $this->siloMediaInfo($srv, array_column(array_filter($data['items'], 'is_array'), 'media_item_id'));
        $sessions = [];
        foreach ($data['items'] as $entry) {
            if (!is_array($entry)) continue;
            $id = $this->str($entry['session_id'] ?? '');
            if ($id === '') continue;
            $text = function (string ...$keys) use ($entry): string {
                foreach ($keys as $key) {
                    $value = $this->str($entry[$key] ?? '');
                    if ($value !== '') return $value;
                }
                return '';
            };

            $type = $text('media_type');
            $playType = match ($text('effective_play_method', 'play_method')) {
                'transcode' => 'transcode',
                'remux', 'direct_stream' => 'direct_stream',
                default => 'direct_play',
            };
            $transcoding = $playType === 'transcode';
            $state = !empty($entry['is_paused']) ? 'paused' : 'playing';
            $source = $this->siloResolution($text('source_video_resolution'));
            $target = $transcoding
                ? $this->siloTargetResolution($text('target_resolution'), $source, $this->int($entry['source_video_height'] ?? 0))
                : '';
            $resolution = $target ?: $source;
            $bitrate = $this->int($entry['stream_bitrate_kbps'] ?? $entry['target_bitrate_kbps'] ?? $entry['source_bitrate_kbps'] ?? 0);
            $client = $text('client_name');
            $version = $text('client_version');
            $subtitle = is_array($entry['subtitle'] ?? null) ? $entry['subtitle'] : [];
            $poster = $text('poster_url');

            $sessions[$id] = $this->normalizeSession([
                'server_name'    => $srv['name'],
                'server_id'      => $srv['id'] ?? 0,
                'server_type'    => 'silo',
                'session_id'     => $id,
                'session_key'    => $id,
                'title'          => $this->buildTitle([
                    'type'             => $type === 'episode' ? 'episode' : 'video',
                    'title'            => $text('media_title'),
                    'grandparentTitle' => $text('series_title'),
                    'parentIndex'      => $entry['season_number'] ?? 0,
                    'index'            => $entry['episode_number'] ?? 0,
                ]) ?: 'Unknown',
                'media_type'     => in_array($type, ['episode', 'movie'], true) ? $type : 'video',
                'user'           => $text('profile_name', 'username') ?: 'Unknown',
                'device'         => $text('client_label', 'client_name') ?: 'Unknown',
                'client'         => $client !== '' && $version !== '' ? $client . ' ' . $version : $client,
                'platform'       => $text('device_platform'),
                'ip_address'     => $text('client_ip'),
                'state'          => $state,
                'play_type'      => $playType,
                'duration_ms'    => (int)round($this->float($entry['file_duration'] ?? 0) * 1000),
                'progress_ms'    => (int)round($this->float($entry['position_seconds'] ?? 0) * 1000),
                'quality'        => $source ?: $resolution,
                'stream_resolution' => $resolution,
                'resolution_label'  => ($source !== '' && $target !== '' && $source !== $target)
                    ? $this->tofaQuality($source) . '→' . $this->tofaQuality($target) : '',
                'bitrate'        => $bitrate,
                'bandwidth_kbps' => $state === 'paused' ? 0 : $bitrate,
                'video_codec'    => $text('source_video_codec'),
                'audio_codec'    => !empty($entry['transcode_audio'])
                    ? $text('target_audio_codec', 'source_audio_codec') : $text('source_audio_codec'),
                'audio_channels' => $this->int($entry['target_audio_channels'] ?? $entry['source_audio_channels'] ?? 0),
                'subtitle_language'     => $this->str($subtitle['language'] ?? ''),
                'subtitle_codec'        => $this->subCodecLabel($this->str($subtitle['codec'] ?? '')),
                'transcode_video_codec' => $transcoding ? $text('target_video_codec') : '',
                'hw_accel'              => $transcoding && !in_array(strtolower($text('transcode_hw_accel')), ['software', 'cpu'], true)
                    ? $this->hwName($text('transcode_hw_accel')) : '',
                'transcode_reasons'     => implode(', ', array_map(
                    static fn(string $r): string => ucwords(str_replace('_', ' ', strtolower($r))),
                    array_filter((array)($entry['adaptation_reasons'] ?? []), static fn($r) => is_string($r) && $r !== '')
                )),
                'thumb_url'      => (str_starts_with($poster, '/') && !str_starts_with($poster, '//'))
                    ? $srv['url'] . $poster : '',
                'summary'        => $this->str($mediaById[$text('media_item_id')]['overview'] ?? ''),
            ]);
        }

        return ['ok' => true, 'sessions' => array_values($sessions)];
    }

    private function siloMediaInfo(array $srv, array $ids): array
    {
        $ids = array_unique(array_filter($ids, static fn($id) => is_string($id) && preg_match('#^' . self::SILO_CONTENT_ID . '$#D', $id)));
        if (!$ids || !function_exists('curl_multi_init')) return [];
        $cachePath = self::CACHE_DIR . '/silo_media_' . (int)($srv['id'] ?? 0) . '.json';
        $serverKey = hash('sha256', $srv['url'] . "\0" . $srv['token']);
        $cache = json_decode((string)$this->cacheGet($cachePath, self::LIBRARY_CACHE_TTL * 1000), true);
        $fresh = ($cache['server'] ?? '') === $serverKey;
        $known = $fresh && is_array($cache['media'] ?? null) ? array_filter($cache['media'], 'is_array') : [];
        $missing = array_slice(array_values(array_diff($ids, array_keys($known))), 0, 20);
        if (!$missing) return $known;

        $headers = $this->mediaAuthHeaders('silo', $srv['token']);
        $profile = $fresh && is_string($cache['profile'] ?? null) ? $cache['profile'] : null;
        if ($profile === null) {
            [$body, $code] = $this->httpGet($srv['url'] . self::SILO_API . '/profiles', $headers, followRedirects: false, timeout: self::SILO_DETAIL_TIMEOUT);
            $profiles = $code === 200 && is_string($body) ? (json_decode($body, true)['items'] ?? []) : [];
            $profiles = array_values(array_filter(is_array($profiles) ? $profiles : [], 'is_array'));
            $primary = array_values(array_filter($profiles, static fn($p) => !empty($p['is_primary'])));
            $profile = $this->str(($primary[0] ?? $profiles[0] ?? [])['id'] ?? '');
        }
        if (!preg_match('#^' . self::SILO_CONTENT_ID . '$#D', $profile)) $profile = '';

        $media = array_intersect_key($known, array_flip($ids));
        foreach ($missing as $id) $media[$id] = [];
        if ($profile !== '') {
            $headers['X-Profile-Id'] = $profile;
            $mh = curl_multi_init();
            $handles = [];
            foreach ($missing as $id) {
                $ch = $this->getCurlHandle($srv['url'] . self::SILO_API . '/catalog/items/' . $id, $headers, $this->verifySsl, false, self::SILO_DETAIL_TIMEOUT);
                curl_multi_add_handle($mh, $ch);
                $handles[$id] = $ch;
            }
            do {
                $status = curl_multi_exec($mh, $active);
                if ($active) curl_multi_select($mh, 0.1);
            } while ($active && $status === CURLM_OK);
            foreach ($handles as $id => $ch) {
                $item = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200 ? json_decode((string)curl_multi_getcontent($ch), true) : null;
                if (is_array($item)) $media[$id] = ['overview' => $this->str($item['overview'] ?? '')];
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
            }
            curl_multi_close($mh);
        }
        $this->cachePut($cachePath, (string)json_encode(['server' => $serverKey, 'profile' => $profile, 'media' => $media]));
        return $media;
    }

    private function siloResolution(string $value): string
    {
        return $this->tofaResolution($value);
    }

    private function siloTargetResolution(string $target, string $sourceClass, int $sourceHeight): string
    {
        $classHeight = $sourceClass === '4k' ? 2160 : (int)$sourceClass;
        if (!preg_match('/(\d{3,4})[pi]?$/i', $target, $m) || $sourceHeight <= 0 || $classHeight <= 0) {
            return $this->siloResolution($target);
        }
        if ((int)$m[1] === $sourceHeight) return $sourceClass;
        if ($sourceHeight >= $classHeight || in_array((int)$m[1], [480, 576, 720, 1080, 1440, 2160], true)) {
            return $this->siloResolution($target);
        }
        $height = (int)$m[1] * $classHeight / $sourceHeight;
        $classes = ['480' => 480, '576' => 576, '720' => 720, '1080' => 1080, '1440' => 1440, '4k' => 2160];
        uasort($classes, static fn($a, $b) => abs($a - $height) <=> abs($b - $height));
        return (string)array_key_first($classes);
    }

    private function buildTitle(array $item): string
    {
        $type  = strtolower($this->str($item['type']  ?? null, 'video'));
        $title = $this->str($item['title'] ?? '');

        if ($type === 'episode') {
            $show = $this->str($item['grandparentTitle'] ?? '');
            if ($show !== '') {
                $s = str_pad((string)$this->int($item['parentIndex'] ?? 0), 2, '0', STR_PAD_LEFT);
                $e = str_pad((string)$this->int($item['index']       ?? 0), 2, '0', STR_PAD_LEFT);
                return trim("{$show} - S{$s}E{$e}" . ($title !== '' ? " - {$title}" : ''));
            }
        }
        if ($type === 'track') {
            $artist = $this->str($item['grandparentTitle'] ?? '');
            return $artist !== '' ? "{$artist} - {$title}" : $title;
        }
        return $title;
    }

    private function buildJfTitle(array $item): string
    {
        $type  = strtolower($this->str($item['Type'] ?? null, 'video'));
        $title = $this->str($item['Name']          ?? '');

        if ($type === 'episode') {
            $show = $this->str($item['SeriesName'] ?? '');
            if ($show !== '') {
                $s = str_pad((string)$this->int($item['ParentIndexNumber'] ?? 0), 2, '0', STR_PAD_LEFT);
                $e = str_pad((string)$this->int($item['IndexNumber']       ?? 0), 2, '0', STR_PAD_LEFT);
                return trim("{$show} - S{$s}E{$e}" . ($title !== '' ? " - {$title}" : ''));
            }
        }
        if ($type === 'audio') {
            $artist = $this->str($item['AlbumArtist'] ?? '');
            return $artist !== '' ? "{$artist} - {$title}" : $title;
        }
        return $title;
    }

    private function normalizeSession(array $raw): array
    {
        $ip = (string)($raw['ip_address'] ?? '');
        if (preg_match('/^\[([^\]]+)\](?::\d+)?$/', $ip, $m)) {
            $ip = $m[1];
        } elseif (substr_count($ip, ':') === 1) {
            $ip = explode(':', $ip)[0];
        }

        $progressMs  = max(0, (int)($raw['progress_ms'] ?? 0));
        $durationMs  = max(0, (int)($raw['duration_ms'] ?? 0));
        $progressPct = ($durationMs > 0) ? round(($progressMs / $durationMs) * 100, 1) : 0.0;

        return [
            'server_name'           => $this->sanitizeStr($raw['server_name']           ?? ''),
            'server_id'             => (int)($raw['server_id']                          ?? 0),
            'server_type'           => $this->sanitizeStr($raw['server_type']           ?? ''),
            'session_id'            => $this->sanitizeStr($raw['session_id']            ?? ''),
            'session_key'           => $this->sanitizeStr($raw['session_key']           ?? ''),
            'can_stop'              => $raw['can_stop']                               ?? true,
            'plex_session_uuid'     => $this->sanitizeStr($raw['plex_session_uuid']     ?? ''),
            'title'                 => $this->sanitizeStr($raw['title']                 ?? 'Unknown'),
            'media_type'            => $this->sanitizeStr($raw['media_type']            ?? 'video'),
            'library_id'            => $this->sanitizeStr($raw['library_id']            ?? ''),
            'year'                  => max(0, (int)($raw['year']                        ?? 0)),
            'user'                  => $this->sanitizeStr($raw['user']                  ?? 'Unknown'),
            'device'                => $this->sanitizeStr($raw['device']                ?? 'Unknown'),
            'client'                => $this->sanitizeStr($raw['client']                ?? ''),
            'platform'              => $this->sanitizeStr($raw['platform']              ?? ''),
            'ip_address'            => $this->sanitizeStr($ip),
            'state'                 => $this->sanitizeStr($raw['state']                 ?? 'playing'),
            'play_type'             => $this->sanitizeStr($raw['play_type']             ?? 'direct_play'),
            'progress_ms'           => $progressMs,
            'duration_ms'           => $durationMs,
            'progress_pct'          => $progressPct,
            'quality'               => $this->sanitizeStr($raw['quality']               ?? ''),
            'stream_resolution'     => $this->sanitizeStr($raw['stream_resolution']     ?? ''),
            'resolution_label'      => $this->sanitizeStr($raw['resolution_label']      ?? ''),
            'bitrate'               => (int)($raw['bitrate']                            ?? 0),
            'bandwidth_kbps'        => (int)($raw['bandwidth_kbps']                     ?? 0),
            'container'             => $this->sanitizeStr($raw['container']             ?? ''),
            'video_codec'           => $this->sanitizeStr($raw['video_codec']           ?? ''),
            'bit_depth'             => (int)($raw['bit_depth']                          ?? 0),
            'video_range'           => $this->sanitizeStr($raw['video_range']           ?? ''),
            'audio_codec'           => $this->sanitizeStr($raw['audio_codec']           ?? ''),
            'audio_channels'        => (int)($raw['audio_channels']                     ?? 0),
            'audio_spatial'         => $this->sanitizeStr($raw['audio_spatial']         ?? ''),
            'subtitle_language'     => $this->sanitizeStr($raw['subtitle_language']     ?? ''),
            'subtitle_codec'        => $this->sanitizeStr($raw['subtitle_codec']        ?? ''),
            'transcode_video_codec' => $this->sanitizeStr($raw['transcode_video_codec'] ?? ''),
            'transcode_speed'       => (float)($raw['transcode_speed']                  ?? 0),
            'hw_accel'              => $this->sanitizeStr($raw['hw_accel']              ?? ''),
            'transcode_reasons'     => $this->sanitizeStr($raw['transcode_reasons']     ?? ''),
            'transcode_buffer_pct'  => round((float)($raw['transcode_buffer_pct']       ?? 0), 1),
            'thumb_url'             => $this->sanitizeStr($raw['thumb_url']             ?? ''),
            'summary'               => $this->sanitizeStr($raw['summary']               ?? ''),
        ];
    }

    private function replyGetThumb(): void
    {
        $url = trim((string)($_GET['u'] ?? ''));
        if ($url === '') { http_response_code(400); exit('No URL'); }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (!in_array($scheme, ['http', 'https'], true) || preg_match('/[\x00-\x20\x7F]/', $url)) {
            http_response_code(400); exit('Invalid URL scheme');
        }

        $allowed  = false;
        $authHead = [];
        $tofaArtwork = false;
        $siloPoster = false;
        foreach ($this->getEnabledServers($this->loadCfg()) as $srv) {
            $base = $srv['url'] . '/';
            if (strncmp($url, $base, strlen($base)) !== 0) continue;
            $rest = substr($url, strlen($base));
            if ($srv['type'] === 'plex') {
                if (strncmp($rest, 'photo/:/transcode?', 18) !== 0) continue;
                $authHead[] = 'X-Plex-Token: ' . $srv['token'];
            } elseif ($srv['type'] === 'silo') {
                if (!preg_match(self::SILO_POSTER_PATH, $rest)) continue;
                $siloPoster = true;
            } else {
                $tofa = $srv['type'] === 'tofa';
                $pattern = $tofa
                    ? '#^api/v1/artwork/' . self::TOFA_UUID . '/poster$#iD'
                    : '#^Items/[A-Za-z0-9-]+/Images/Primary(\?|$)#';
                if (!preg_match($pattern, $rest)) continue;
                foreach ($this->mediaAuthHeaders($srv['type'], $srv['token']) as $k => $v) {
                    if ($k !== 'Accept') $authHead[] = $k . ': ' . $v;
                }
                $tofaArtwork = $tofa;
            }
            $allowed = true;
            break;
        }

        $reqHost = strtolower((string)(parse_url($url, PHP_URL_HOST) ?: ''));
        if (!$allowed
            && parse_url($url, PHP_URL_PATH) === '/photo/:/transcode'
            && preg_match('/^(\d{1,3}-\d{1,3}-\d{1,3}-\d{1,3})\.[a-f0-9]+\.plex\.direct$/i', $reqHost, $pm)) {
            $embedded = str_replace('-', '.', $pm[1]);
            $allowed = filter_var($embedded, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE) === false
                    && filter_var($embedded, FILTER_VALIDATE_IP) !== false;
        }
        if (!$allowed) { http_response_code(403); exit('URL not allowed'); }

        $verify = $this->verifySsl;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => self::HTTP_CONNECT_TIMEOUT,
            CURLOPT_MAXFILESIZE    => self::THUMB_MAX_BYTES,
            CURLOPT_SSL_VERIFYPEER => $verify,
            CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
            CURLOPT_USERAGENT      => 'StreamViewer/1.0 Unraid',
            CURLOPT_NOPROGRESS     => false,
            CURLOPT_PROGRESSFUNCTION => static fn($c, $dlTotal, $dlNow) => $dlNow > self::THUMB_MAX_BYTES ? 1 : 0,
        ]);
        if ($authHead) curl_setopt($ch, CURLOPT_HTTPHEADER, $authHead);
        $body   = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($tofaArtwork && $status === 302) {
            $target = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            if ($this->isTofaArtworkRedirect($url, $target)) {
                curl_setopt($ch, CURLOPT_URL, $target);
                $body = curl_exec($ch);
                $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            }
        }
        if ($siloPoster && $status >= 300 && $status < 400) {
            $target = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            if ($this->isSiloPosterRedirect($url, $target)) {
                curl_setopt($ch, CURLOPT_URL, $target);
                $body = curl_exec($ch);
                $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            }
        }
        curl_close($ch);

        $mime = (is_string($body) && $status >= 200 && $status < 300) ? self::imageMime($body) : null;
        if ($mime === null) {
            http_response_code(502); exit('Proxy error');
        }

        header('Content-Type: ' . $mime);
        header('Cache-Control: private, max-age=300');
        header('X-Content-Type-Options: nosniff');
        echo $body;
        exit;
    }

    private function isSiloPosterRedirect(string $from, string $to): bool
    {
        $base = parse_url($from);
        $target = parse_url($to);
        if (!$base || !$target || isset($target['user']) || isset($target['pass']) || isset($target['fragment'])) return false;
        foreach (['scheme', 'host', 'port'] as $part) {
            if (($target[$part] ?? null) !== ($base[$part] ?? null)) return false;
        }
        $prefix = (string)preg_replace('#/api/v2/(?:artwork|item-posters)/.*$#D', '', $base['path'] ?? '');
        $path = $target['path'] ?? '';
        if (!str_starts_with($path, $prefix . '/')) return false;
        $relative = substr($path, strlen($prefix) + 1) . (isset($target['query']) ? '?' . $target['query'] : '');
        return (bool)preg_match(self::SILO_POSTER_PATH, $relative);
    }

    private function isTofaArtworkRedirect(string $from, string $to): bool
    {
        $base = parse_url($from);
        $target = parse_url($to);
        if (!$target || isset($target['user']) || isset($target['pass']) || isset($target['fragment'])) return false;
        foreach (['scheme', 'host', 'port'] as $part) {
            if (($target[$part] ?? null) !== ($base[$part] ?? null)) return false;
        }
        $prefix = preg_replace('#/api/v1/artwork/.*$#iD', '', $base['path'] ?? '');
        $path = $target['path'] ?? '';
        $image = '#^/cache/images/[a-z]+/[A-Za-z0-9_-][A-Za-z0-9._-]*$#D';
        $withinBase = $prefix !== '' && str_starts_with($path, $prefix . '/');
        return (preg_match($image, $path) || ($withinBase && preg_match($image, substr($path, strlen($prefix)))))
            && (!isset($target['query']) || preg_match('/^[wh]=\d{1,4}$/D', $target['query']));
    }

    private static function imageMime(string $body): ?string
    {
        if (strncmp($body, "\xFF\xD8\xFF", 3) === 0) return 'image/jpeg';
        if (strncmp($body, "\x89PNG\r\n\x1A\n", 8) === 0) return 'image/png';
        if (strncmp($body, 'GIF87a', 6) === 0 || strncmp($body, 'GIF89a', 6) === 0) return 'image/gif';
        if (strncmp($body, 'RIFF', 4) === 0 && substr($body, 8, 4) === 'WEBP') return 'image/webp';
        return null;
    }

    private function replyGetServers(): void
    {
        $cfg     = $this->loadCfg();
        $servers = [];

        for ($i = 1; $i <= self::MAX_SERVERS; $i++) {
            $type  = (string)($cfg["SERVER{$i}_TYPE"]  ?? '');
            $url   = trim((string)($cfg["SERVER{$i}_URL"]  ?? ''));
            $token = trim((string)($cfg["SERVER{$i}_TOKEN"] ?? ''));
            $name  = self::serverName($cfg["SERVER{$i}_NAME"] ?? '');

            if ($type === '' && $url === '' && $name === '') continue;

            $servers[] = [
                'index'     => $i,
                'type'      => $type,
                'name'      => $name !== '' ? $name : "Server {$i}",
                'url'       => $url,
                'enabled'   => ($cfg["SERVER{$i}_ENABLED"] ?? '0') === '1',
                'has_token' => $token !== '',
            ];
        }

        $this->json(['servers' => $servers, 'valid_types' => self::VALID_TYPES]);
    }

    private function replyTestConnection(): void
    {
        $index = (int)($_POST['server'] ?? $_GET['server'] ?? 0);

        if ($index >= 1 && $index <= self::MAX_SERVERS) {

            $cfg   = $this->loadCfg();
            $type  = (string)($cfg["SERVER{$index}_TYPE"]  ?? '');
            $url   = rtrim(trim((string)($cfg["SERVER{$index}_URL"]   ?? '')), '/');
            $token = trim((string)($cfg["SERVER{$index}_TOKEN"] ?? ''));
            $name  = self::serverName($cfg["SERVER{$index}_NAME"] ?? '', "Server {$index}");
        } else {

            if ((string)($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                $this->json(['ok' => false, 'error' => 'Method not allowed'], 405);
            }
            $type  = (string)($_POST['type']  ?? '');
            $url   = rtrim(trim((string)($_POST['url']   ?? '')), '/');
            $token = trim((string)($_POST['token'] ?? ''));
            $name  = 'Test';
        }

        if (!in_array($type, self::VALID_TYPES, true)) $this->json(['ok' => false, 'error' => 'Invalid or missing server type']);
        if ($url   === '') $this->json(['ok' => false, 'error' => 'No URL configured']);
        if ($token === '') $this->json(['ok' => false, 'error' => 'No token/API key configured']);

        if ($type === 'tofa') {
            [$testUrl, $headers] = $this->sessionEndpoint(compact('type', 'url', 'token'));
            [$body, $httpCode, $err] = $this->httpGet($testUrl, $headers, followRedirects: false);
            $error = $err ?? match ($httpCode) {
                200 => is_array(json_decode((string)$body)->sessions ?? null) ? null : 'Invalid Tofa playback response',
                401 => 'Authentication failed - check your Tofa API key',
                403 => 'API key cannot read Tofa playback activity',
                404 => 'Tofa playback endpoint unavailable - check the server URL and version',
                default => "HTTP {$httpCode}",
            };
            $this->json($error === null
                ? ['ok' => true, 'server' => $name, 'type' => $type, 'http' => $httpCode]
                : ['ok' => false, 'server' => $name, 'error' => $error]);
        }

        if ($type === 'silo') {
            $headers = $this->mediaAuthHeaders('silo', $token);
            [$body, $httpCode, $err] = $this->httpGet($url . self::SILO_API . '/admin/sessions?limit=1', $headers, followRedirects: false);
            $error = $err ?? ($httpCode === 200
                ? (is_array(json_decode((string)$body, true)['items'] ?? null) ? null : 'Invalid Silo sessions response')
                : $this->siloHttpError($httpCode, 'test'));
            $this->json($error === null
                ? ['ok' => true, 'server' => $name, 'type' => $type, 'http' => $httpCode]
                : ['ok' => false, 'server' => $name, 'error' => $error]);
        }

        [$testUrl, $headers] = match($type) {
            'plex'             => [$url . '/', ['X-Plex-Token' => $token, 'Accept' => 'application/json']],
            'jellyfin', 'emby' => [$url . '/System/Info', $this->mediaAuthHeaders($type, $token)],
            default            => [$url, []],
        };

        [$body, $httpCode, $err] = $this->httpGet($testUrl, $headers);

        if ($err !== null) $this->json(['ok' => false, 'server' => $name, 'error' => $err]);
        if ($httpCode === 401) $this->json(['ok' => false, 'server' => $name, 'error' => 'Authentication failed - check your token']);

        if ($httpCode >= 200 && $httpCode < 300) {
            $version = '';
            $data    = @json_decode($body, true);
            if (is_array($data)) $version = $this->str($data['version'] ?? $data['Version'] ?? '');
            if ($type === 'plex' && $version === '' && strpos((string)$body, 'MediaContainer') !== false) {
                if (preg_match('/version="([^"]+)"/', (string)$body, $m)) $version = $m[1];
            }
            $this->json(['ok' => true, 'server' => $name, 'type' => $type, 'version' => $version, 'http' => $httpCode]);
        }

        $this->json(['ok' => false, 'server' => $name, 'error' => "HTTP {$httpCode}"]);
    }

    private function concurrentEvents(\SQLite3 $db, int $cutoff): array
    {
        $stmt = $db->prepare("
            SELECT started_at, ended_at, spans FROM watch_history
            WHERE ended_at >= :cutoff AND started_at > 0 AND ended_at > started_at
            UNION ALL
            SELECT first_seen, MAX(last_seen, first_seen + 1), '' FROM active_sessions WHERE first_seen > 0
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $events = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            foreach ($this->playSpans($row) as [$from, $to]) {
                $from = max($from, $cutoff);
                if ($to <= $from) continue;
                $events[] = [$from, 1];
                $events[] = [$to, -1];
            }
        }
        $stmt->close();
        usort($events, function($a, $b) { return $a[0] - $b[0] ?: $a[1] - $b[1]; });
        return $events;
    }

    private function statsPeriodDays(): int
    {
        return match((string)($_GET['period'] ?? '30d')) {
            'all'  => 0,
            '7d'   => 7,
            '90d'  => 90,
            '180d' => 180,
            '365d' => 365,
            default => 30,
        };
    }

    private function statsPeriodCutoff(): int
    {
        $days = $this->statsPeriodDays();
        return $days > 0 ? (new \DateTime('today'))->modify('-' . ($days - 1) . ' days')->getTimestamp() : 0;
    }

    private function statsFillStart(\SQLite3 $db): \DateTime
    {
        $start = new \DateTime('today');
        $first = $this->statsPeriodCutoff()
              ?: (int)@$db->querySingle("SELECT MIN(started_at) FROM watch_history WHERE started_at > 0");
        return ($first > 0 && $first < time()) ? $start->setTimestamp($first)->setTime(0, 0) : $start;
    }

    private function fillDays(\DateTime $start, array $rawDays, array $template): array
    {
        $days = [];
        foreach (new \DatePeriod($start, new \DateInterval('P1D'), new \DateTime('tomorrow')) as $dt) {
            $d = $dt->format('Y-m-d');
            $days[] = $rawDays[$d] ?? array_merge(['date' => $d], $template);
        }
        return $days;
    }

    private function replyGetStats(): void
    {
        $db = $this->statsDb();

        $cutoff = $this->statsPeriodCutoff();

        $stmt = $db->prepare("
            SELECT COUNT(*) AS total_plays,
                   COALESCE(SUM(duration_sec), 0) AS total_seconds
            FROM watch_history WHERE ended_at >= :cutoff
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $r = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
        $stmt->close();
        $totalPlays   = (int)($r['total_plays'] ?? 0);
        $totalSeconds = (int)($r['total_seconds'] ?? 0);

        $stmt = $db->prepare("
            SELECT COUNT(DISTINCT user) AS cnt FROM watch_history WHERE ended_at >= :cutoff
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $uniqueUsers = (int)($stmt->execute()->fetchArray(SQLITE3_ASSOC)['cnt'] ?? 0);
        $stmt->close();

        $peak    = 0;
        $running = 0;
        foreach ($this->concurrentEvents($db, $cutoff) as $ev) {
            $running += $ev[1];
            if ($running > $peak) $peak = $running;
        }

        $stmt = $db->prepare("
            SELECT play_type, COUNT(*) AS cnt
            FROM watch_history WHERE ended_at >= :cutoff
            GROUP BY play_type
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $playTypes = ['direct_play' => 0, 'direct_stream' => 0, 'transcode' => 0];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $pt = (string)($row['play_type'] ?? '');
            if (isset($playTypes[$pt])) $playTypes[$pt] = (int)$row['cnt'];
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT ip_address FROM watch_history WHERE ended_at >= :cutoff AND ip_address != ''
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $ipTotal = 0;
        $ipRemote = 0;
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $ipTotal++;
            if (!$this->isPrivateIp((string)$row['ip_address'])) $ipRemote++;
        }
        $stmt->close();
        $remotePct = ($ipTotal > 0) ? round(($ipRemote / $ipTotal) * 100) : 0;

        $this->json([
            'total_plays'    => $totalPlays,
            'hours_watched'  => round($totalSeconds / 3600, 1),
            'unique_users'   => $uniqueUsers,
            'peak_concurrent'=> $peak,
            'play_types'     => $playTypes,
            'remote_pct'     => $remotePct,
        ]);
    }

    private function replyGetDailyChart(): void
    {
        $db = $this->statsDb();

        $cutoff = $this->statsPeriodCutoff();

        $stmt = $db->prepare("
            SELECT DATE(ended_at, 'unixepoch', 'localtime') AS day,
                   server_type,
                   COUNT(*) AS cnt
            FROM watch_history
            WHERE ended_at >= :cutoff
            GROUP BY day, server_type
            ORDER BY day ASC
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();

        $rawDays = [];
        $template = array_fill_keys(self::VALID_TYPES, 0);
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $d = (string)($row['day'] ?? '');
            if (!isset($rawDays[$d])) $rawDays[$d] = ['date' => $d] + $template;
            $st = (string)($row['server_type'] ?? '');
            if (isset($rawDays[$d][$st])) $rawDays[$d][$st] = (int)$row['cnt'];
        }
        $stmt->close();

        $this->json(['daily' => $this->fillDays($this->statsFillStart($db), $rawDays, $template)]);
    }

    private function replyGetTopMedia(): void
    {
        $db = $this->statsDb();

        $cutoff = $this->statsPeriodCutoff();
        $limit  = min(50, max(1, (int)($_GET['limit'] ?? 10)));

        $stmt = $db->prepare("
            SELECT title, media_type,
                   COUNT(*) AS plays,
                   COUNT(DISTINCT user) AS users,
                   COALESCE(SUM(duration_sec), 0) AS total_sec
            FROM watch_history
            WHERE ended_at >= :cutoff AND title != ''
            GROUP BY title
            ORDER BY plays DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $stmt->bindValue(':limit',  $limit,  SQLITE3_INTEGER);
        $res = $stmt->execute();

        $items = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $items[] = [
                'title'      => $row['title'],
                'media_type' => $row['media_type'],
                'plays'      => (int)$row['plays'],
                'users'      => (int)$row['users'],
                'hours'      => round((int)$row['total_sec'] / 3600, 1),
            ];
        }
        $stmt->close();

        $this->json(['media' => $items]);
    }

    private function replyGetTopUsers(): void
    {
        $db = $this->statsDb();

        $cutoff = $this->statsPeriodCutoff();
        $limit  = min(50, max(1, (int)($_GET['limit'] ?? 10)));

        $stmt = $db->prepare("
            SELECT user,
                   COUNT(*) AS plays,
                   GROUP_CONCAT(DISTINCT server_type) AS servers,
                   COALESCE(SUM(duration_sec), 0) AS total_sec
            FROM watch_history
            WHERE ended_at >= :cutoff
            GROUP BY user
            ORDER BY plays DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $stmt->bindValue(':limit',  $limit,  SQLITE3_INTEGER);
        $res = $stmt->execute();

        $items = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $items[] = [
                'user'    => $row['user'],
                'plays'   => (int)$row['plays'],
                'servers' => $row['servers'],
                'hours'   => round((int)$row['total_sec'] / 3600, 1),
            ];
        }
        $stmt->close();

        $this->json(['users' => $items]);
    }

    private function replyGetHistory(): void
    {
        $db = $this->statsDb();

        $cutoff   = $this->statsPeriodCutoff();
        $export   = ($_GET['export'] ?? '') === '1';
        $page     = $export ? 1 : max(1, (int)($_GET['page'] ?? 1));
        $perPage  = $export ? self::HISTORY_EXPORT_MAX : min(100, max(5, (int)($_GET['per_page'] ?? 20)));
        $offset   = ($page - 1) * $perPage;

        $filterUser   = trim((string)($_GET['user'] ?? ''));
        $filterServer = trim((string)($_GET['server_type'] ?? ''));
        $filterPlay   = trim((string)($_GET['play_type'] ?? ''));
        $filterMedia  = trim((string)($_GET['media_type'] ?? ''));
        $filterSearch = trim((string)($_GET['search'] ?? ''));

        $where = "ended_at >= :cutoff";
        $binds = [':cutoff' => [$cutoff, SQLITE3_INTEGER]];

        if ($filterUser !== '') {
            $where .= " AND user = :user";
            $binds[':user'] = [$filterUser, SQLITE3_TEXT];
        }
        if ($filterServer !== '' && in_array($filterServer, self::VALID_TYPES, true)) {
            $where .= " AND server_type = :st";
            $binds[':st'] = [$filterServer, SQLITE3_TEXT];
        }
        if ($filterPlay !== '' && in_array($filterPlay, ['direct_play','direct_stream','transcode'], true)) {
            $where .= " AND play_type = :pt";
            $binds[':pt'] = [$filterPlay, SQLITE3_TEXT];
        }
        if ($filterMedia !== '' && in_array($filterMedia, ['movie','episode','track'], true)) {
            $where .= " AND media_type = :mt";
            $binds[':mt'] = [$filterMedia, SQLITE3_TEXT];
        }
        if ($filterSearch !== '') {
            $safeSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filterSearch);
            $where .= " AND title LIKE :search ESCAPE '\\'";
            $binds[':search'] = ['%' . $safeSearch . '%', SQLITE3_TEXT];
        }

        $sumStmt = $db->prepare("
            SELECT COUNT(*) AS cnt,
                   COALESCE(SUM(duration_sec), 0) AS total_sec
            FROM watch_history WHERE {$where}
        ");
        foreach ($binds as $k => [$v, $t]) $sumStmt->bindValue($k, $v, $t);
        $sumRow = $sumStmt->execute()->fetchArray(SQLITE3_ASSOC);
        $sumStmt->close();
        $total    = (int)($sumRow['cnt'] ?? 0);
        $totalSec = (int)($sumRow['total_sec'] ?? 0);
        $avgSec   = $total > 0 ? (int)round($totalSec / $total) : 0;

        $remStmt = $db->prepare("
            SELECT ip_address, COUNT(*) AS n FROM watch_history
            WHERE {$where} AND ip_address != ''
            GROUP BY ip_address
        ");
        foreach ($binds as $k => [$v, $t]) $remStmt->bindValue($k, $v, $t);
        $remRes = $remStmt->execute();
        $ipCount = 0; $remoteCount = 0;
        while ($rr = $remRes->fetchArray(SQLITE3_ASSOC)) {
            $n = (int)$rr['n'];
            $ipCount += $n;
            if (!$this->isPrivateIp((string)$rr['ip_address'])) $remoteCount += $n;
        }
        $remStmt->close();
        $remotePct = ($ipCount > 0) ? (int)round(($remoteCount / $ipCount) * 100) : 0;

        $usersStmt = $db->prepare("
            SELECT DISTINCT user FROM watch_history WHERE ended_at >= :cutoff ORDER BY user ASC
        ");
        $usersStmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $usersRes = $usersStmt->execute();
        $userList = [];
        while ($ur = $usersRes->fetchArray(SQLITE3_ASSOC)) {
            $userList[] = (string)$ur['user'];
        }
        $usersStmt->close();

        $stmt = $db->prepare("
            SELECT user, title, media_type, server_name, server_type,
                   play_type, ip_address, duration_sec, started_at, ended_at
            FROM watch_history
            WHERE {$where}
            ORDER BY ended_at DESC, id DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($binds as $k => [$v, $t]) $stmt->bindValue($k, $v, $t);
        $stmt->bindValue(':limit',  $perPage, SQLITE3_INTEGER);
        $stmt->bindValue(':offset', $offset,  SQLITE3_INTEGER);
        $res = $stmt->execute();

        $rows = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $ip = (string)$row['ip_address'];
            $rows[] = [
                'user'        => $row['user'],
                'title'       => $row['title'],
                'media_type'  => $row['media_type'],
                'server_name' => $row['server_name'],
                'server_type' => $row['server_type'],
                'play_type'   => $row['play_type'],
                'ip_address'  => $ip,
                'is_local'    => ($ip !== '') ? $this->isPrivateIp($ip) : true,
                'duration'    => $this->formatDurationHMS((int)$row['duration_sec']),
                'duration_sec'=> (int)$row['duration_sec'],
                'started_at'  => (int)$row['started_at'],
                'ended_at'    => (int)$row['ended_at'],
            ];
        }
        $stmt->close();

        $this->json([
            'rows'       => $rows,
            'total'      => $total,
            'page'       => $page,
            'per_page'   => $perPage,
            'pages'      => (int)ceil($total / $perPage),
            'total_sec'  => $totalSec,
            'avg_sec'    => $avgSec,
            'remote_pct' => $remotePct,
            'user_list'  => $userList,
        ]);
    }

    private function replyGetDownloads(): void
    {
        $db = $this->statsDb();

        $cutoff = $this->statsPeriodCutoff();
        $server = (string)($_GET['server'] ?? '');
        $user   = (string)($_GET['user'] ?? '');
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = min(100, max(5, (int)($_GET['per_page'] ?? 10)));
        if (!in_array($server, ['', 'jellyfin', 'emby'], true)) $server = '';
        if (strlen($user) > 128) $user = '';

        $where = 'downloaded_at >= :cutoff';
        if ($server !== '') $where .= ' AND server_type = :server';
        if ($user !== '')   $where .= ' AND user = :user';
        $bind = function(\SQLite3Stmt $st) use ($cutoff, $server, $user) {
            $st->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
            if ($server !== '') $st->bindValue(':server', $server, SQLITE3_TEXT);
            if ($user !== '')   $st->bindValue(':user',   $user,   SQLITE3_TEXT);
        };

        $st = $db->prepare("
            SELECT COUNT(*) AS total,
                   COUNT(DISTINCT user) AS users,
                   SUM(media_type = 'episode') AS episodes,
                   SUM(media_type = 'movie')   AS movies
            FROM download_history WHERE $where
        ");
        $bind($st);
        $tot = $st->execute()->fetchArray(SQLITE3_ASSOC) ?: [];
        $st->close();

        $st = $db->prepare("
            SELECT CASE WHEN series != '' THEN series ELSE title END AS name,
                   media_type, COUNT(*) AS downloads, COUNT(DISTINCT user) AS users
            FROM download_history WHERE $where AND title != ''
            GROUP BY name ORDER BY downloads DESC LIMIT 5
        ");
        $bind($st);
        $res = $st->execute();
        $top = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $top[] = [
                'title'      => $row['name'],
                'media_type' => $row['media_type'],
                'downloads'  => (int)$row['downloads'],
                'users'      => (int)$row['users'],
            ];
        }
        $st->close();

        $st = $db->prepare("
            SELECT user, COUNT(*) AS downloads,
                   GROUP_CONCAT(DISTINCT server_type) AS servers,
                   MAX(downloaded_at) AS last_at
            FROM download_history WHERE $where
            GROUP BY user ORDER BY downloads DESC LIMIT 5
        ");
        $bind($st);
        $res = $st->execute();
        $users = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $users[] = [
                'user'      => $row['user'],
                'downloads' => (int)$row['downloads'],
                'servers'   => (string)$row['servers'],
                'last_at'   => (int)$row['last_at'],
            ];
        }
        $st->close();

        $st = $db->prepare("
            SELECT downloaded_at, user, title, server_type, server_name, device, media_type
            FROM download_history WHERE $where
            ORDER BY downloaded_at DESC, id DESC LIMIT :limit OFFSET :offset
        ");
        $bind($st);
        $st->bindValue(':limit',  $perPage, SQLITE3_INTEGER);
        $st->bindValue(':offset', ($page - 1) * $perPage, SQLITE3_INTEGER);
        $res = $st->execute();
        $recent = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $recent[] = [
                'at'          => (int)$row['downloaded_at'],
                'user'        => $row['user'],
                'title'       => $row['title'],
                'server_type' => $row['server_type'],
                'server_name' => $row['server_name'],
                'device'      => $row['device'],
                'media_type'  => $row['media_type'],
            ];
        }
        $st->close();

        $res = $db->query("SELECT DISTINCT user FROM download_history ORDER BY user COLLATE NOCASE");
        $names = [];
        while ($row = $res->fetchArray(SQLITE3_NUM)) $names[] = $row[0];

        $this->json([
            'totals' => [
                'downloads' => (int)($tot['total'] ?? 0),
                'users'     => (int)($tot['users'] ?? 0),
                'episodes'  => (int)($tot['episodes'] ?? 0),
                'movies'    => (int)($tot['movies'] ?? 0),
            ],
            'top_media' => $top,
            'top_users' => $users,
            'recent'    => $recent,
            'user_names' => $names,
            'page'      => $page,
            'per_page'  => $perPage,
            'pages'     => max(1, (int)ceil((int)($tot['total'] ?? 0) / $perPage)),
        ]);
    }

    private function formatDurationHMS(int $sec): string
    {
        if ($sec < 0) $sec = 0;
        $h = intdiv($sec, 3600);
        $m = intdiv($sec % 3600, 60);
        $s = $sec % 60;
        return sprintf('%d:%02d:%02d', $h, $m, $s);
    }

    private function replyGetUserStats(): void
    {
        $db = $this->statsDb();

        $cutoff = $this->statsPeriodCutoff();

        $stmt = $db->prepare("
            SELECT user,
                   COUNT(*) AS plays,
                   COALESCE(SUM(duration_sec), 0) AS total_sec,
                   GROUP_CONCAT(DISTINCT server_type) AS servers,
                   MAX(ended_at) AS last_seen
            FROM watch_history
            WHERE ended_at >= :cutoff
            GROUP BY user
            ORDER BY plays DESC
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();

        $users = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $userName = (string)$row['user'];

            $mtStmt = $db->prepare("
                SELECT media_type, COUNT(*) AS cnt
                FROM watch_history
                WHERE user = :user AND ended_at >= :cutoff
                GROUP BY media_type
            ");
            $mtStmt->bindValue(':user', $userName, SQLITE3_TEXT);
            $mtStmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
            $mtRes = $mtStmt->execute();
            $mediaBreakdown = ['movie' => 0, 'episode' => 0, 'track' => 0];
            while ($mt = $mtRes->fetchArray(SQLITE3_ASSOC)) {
                $key = (string)($mt['media_type'] ?? '');
                if (isset($mediaBreakdown[$key])) $mediaBreakdown[$key] = (int)$mt['cnt'];
            }
            $mtStmt->close();

            $ptStmt = $db->prepare("
                SELECT play_type, COUNT(*) AS cnt
                FROM watch_history
                WHERE user = :user AND ended_at >= :cutoff
                GROUP BY play_type
            ");
            $ptStmt->bindValue(':user', $userName, SQLITE3_TEXT);
            $ptStmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
            $ptRes = $ptStmt->execute();
            $playBreakdown = ['direct_play' => 0, 'direct_stream' => 0, 'transcode' => 0];
            while ($pt = $ptRes->fetchArray(SQLITE3_ASSOC)) {
                $key = (string)($pt['play_type'] ?? '');
                if (isset($playBreakdown[$key])) $playBreakdown[$key] = (int)$pt['cnt'];
            }
            $ptStmt->close();

            $lastStmt = $db->prepare("
                SELECT ip_address, device
                FROM watch_history
                WHERE user = :user AND ended_at >= :cutoff
                ORDER BY ended_at DESC
                LIMIT 1
            ");
            $lastStmt->bindValue(':user', $userName, SQLITE3_TEXT);
            $lastStmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
            $lastRow = $lastStmt->execute()->fetchArray(SQLITE3_ASSOC);
            $lastStmt->close();

            $lastIp     = (string)($lastRow['ip_address'] ?? '');
            $lastDevice = (string)($lastRow['device'] ?? '');
            $isLocal    = ($lastIp !== '') ? $this->isPrivateIp($lastIp) : true;

            $activeStmt = $db->prepare("
                SELECT COUNT(*) AS cnt FROM active_sessions WHERE user = :user
            ");
            $activeStmt->bindValue(':user', $userName, SQLITE3_TEXT);
            $isActive = ((int)($activeStmt->execute()->fetchArray(SQLITE3_ASSOC)['cnt'] ?? 0)) > 0;
            $activeStmt->close();

            $users[] = [
                'user'           => $userName,
                'plays'          => (int)$row['plays'],
                'hours'          => round((int)$row['total_sec'] / 3600, 1),
                'servers'        => (string)$row['servers'],
                'last_seen'      => (int)$row['last_seen'],
                'last_ip'        => $lastIp,
                'last_device'    => $lastDevice,
                'is_local'       => $isLocal,
                'is_active'      => $isActive,
                'media'          => $mediaBreakdown,
                'play_types'     => $playBreakdown,
                'downloads'      => 0,
            ];
        }
        $stmt->close();

        $dl = $db->prepare("
            SELECT user, COUNT(*) AS cnt, MAX(downloaded_at) AS last_at,
                   GROUP_CONCAT(DISTINCT server_type) AS servers
            FROM download_history WHERE downloaded_at >= :cutoff
            GROUP BY user
        ");
        $dl->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $dlRes = $dl->execute();
        $byName = [];
        foreach ($users as $i => $u) $byName[$u['user']] = $i;
        while ($row = $dlRes->fetchArray(SQLITE3_ASSOC)) {
            $name   = (string)$row['user'];
            $lastAt = (int)$row['last_at'];
            $devStmt = $db->prepare("SELECT device FROM download_history WHERE user = :user ORDER BY downloaded_at DESC LIMIT 1");
            $devStmt->bindValue(':user', $name, SQLITE3_TEXT);
            $device = (string)($devStmt->execute()->fetchArray(SQLITE3_NUM)[0] ?? '');
            $devStmt->close();

            if (isset($byName[$name])) {
                $u = &$users[$byName[$name]];
                $u['downloads'] = (int)$row['cnt'];
                if ($lastAt > $u['last_seen']) {
                    $u['last_seen'] = $lastAt;
                    if ($device !== '') $u['last_device'] = $device;
                }
                $srv = array_unique(array_filter(array_merge(explode(',', $u['servers']), explode(',', (string)$row['servers']))));
                $u['servers'] = implode(',', $srv);
                unset($u);
                continue;
            }
            $users[] = [
                'user'        => $name,
                'plays'       => 0,
                'hours'       => 0,
                'servers'     => (string)$row['servers'],
                'last_seen'   => $lastAt,
                'last_ip'     => '',
                'last_device' => $device,
                'is_local'    => true,
                'is_active'   => false,
                'media'       => ['movie' => 0, 'episode' => 0, 'track' => 0],
                'play_types'  => ['direct_play' => 0, 'direct_stream' => 0, 'transcode' => 0],
                'downloads'   => (int)$row['cnt'],
            ];
        }
        $dl->close();

        $totalUsers = count($users);
        $totalPlays = 0;
        $totalHours = 0;
        $mostActive = '';
        $maxPlays   = 0;
        foreach ($users as $u) {
            $totalPlays += $u['plays'];
            $totalHours += $u['hours'];
            if ($u['plays'] > $maxPlays) { $maxPlays = $u['plays']; $mostActive = $u['user']; }
        }

        $this->json([
            'users'       => $users,
            'total_users' => $totalUsers,
            'most_active' => $mostActive,
            'avg_plays'   => $totalUsers > 0 ? round($totalPlays / $totalUsers, 1) : 0,
            'avg_hours'   => $totalUsers > 0 ? round($totalHours / $totalUsers, 1) : 0,
        ]);
    }

    private function replyGetGraphData(): void
    {
        $db = $this->statsDb();

        $cutoff = $this->statsPeriodCutoff();

        $stmt = $db->prepare("
            SELECT DATE(ended_at, 'unixepoch', 'localtime') AS day,
                   server_type,
                   COALESCE(SUM(duration_sec), 0) AS total_sec
            FROM watch_history
            WHERE ended_at >= :cutoff
            GROUP BY day, server_type
            ORDER BY day ASC
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $watchDays = [];
        $serverTemplate = array_fill_keys(self::VALID_TYPES, 0);
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $d = (string)$row['day'];
            if (!isset($watchDays[$d])) $watchDays[$d] = ['date' => $d] + $serverTemplate;
            $st = (string)($row['server_type'] ?? '');
            if (isset($watchDays[$d][$st])) {
                $watchDays[$d][$st] = round((int)$row['total_sec'] / 3600, 2);
            }
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT CAST(strftime('%H', ended_at, 'unixepoch', 'localtime') AS INTEGER) AS hour,
                   COUNT(*) AS cnt
            FROM watch_history
            WHERE ended_at >= :cutoff
            GROUP BY hour
            ORDER BY hour ASC
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $peakHours = array_fill(0, 24, 0);
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $h = (int)($row['hour'] ?? 0);
            if ($h >= 0 && $h < 24) $peakHours[$h] = (int)$row['cnt'];
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT play_type, COUNT(*) AS cnt
            FROM watch_history WHERE ended_at >= :cutoff
            GROUP BY play_type
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $playDist = ['direct_play' => 0, 'direct_stream' => 0, 'transcode' => 0];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $pt = (string)($row['play_type'] ?? '');
            if (isset($playDist[$pt])) $playDist[$pt] = (int)$row['cnt'];
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT media_type, COUNT(*) AS cnt
            FROM watch_history WHERE ended_at >= :cutoff
            GROUP BY media_type
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $mediaDist = ['movie' => 0, 'episode' => 0, 'track' => 0];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $mt = (string)($row['media_type'] ?? '');
            if (isset($mediaDist[$mt])) $mediaDist[$mt] = (int)$row['cnt'];
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT user, COALESCE(SUM(duration_sec), 0) AS total_sec
            FROM watch_history
            WHERE ended_at >= :cutoff
            GROUP BY user
            ORDER BY total_sec DESC
            LIMIT 10
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $userActivity = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $userActivity[] = [
                'user'  => (string)$row['user'],
                'hours' => round((int)$row['total_sec'] / 3600, 1),
            ];
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT DATE(ended_at, 'unixepoch', 'localtime') AS day,
                   ip_address
            FROM watch_history
            WHERE ended_at >= :cutoff AND ip_address != ''
            ORDER BY day ASC
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $lrDays = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $d = (string)$row['day'];
            if (!isset($lrDays[$d])) $lrDays[$d] = ['date' => $d, 'local' => 0, 'remote' => 0];
            if ($this->isPrivateIp((string)$row['ip_address'])) {
                $lrDays[$d]['local']++;
            } else {
                $lrDays[$d]['remote']++;
            }
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT DATE(ended_at, 'unixepoch', 'localtime') AS day,
                   COALESCE(SUM(bandwidth_kbps), 0) AS total_kbps,
                   COUNT(*) AS cnt
            FROM watch_history
            WHERE ended_at >= :cutoff
            GROUP BY day
            ORDER BY day ASC
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $bwDays = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $avgMbps = (int)$row['cnt'] > 0
                ? round(((int)$row['total_kbps'] / (int)$row['cnt']) / 1000, 1)
                : 0;
            $bwDays[] = [
                'date'     => (string)$row['day'],
                'avg_mbps' => $avgMbps,
            ];
        }
        $stmt->close();

        $fillStart = $this->statsFillStart($db);

        $bwKeyed = [];
        foreach ($bwDays as $b) $bwKeyed[$b['date']] = $b;

        $stmt = $db->prepare("
            SELECT CAST(strftime('%w', ended_at, 'unixepoch', 'localtime') AS INTEGER) AS dow,
                   COUNT(*) AS cnt
            FROM watch_history
            WHERE ended_at >= :cutoff
            GROUP BY dow ORDER BY dow ASC
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $dowCounts = array_fill(0, 7, 0);
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $d = (int)($row['dow'] ?? 0);
            if ($d >= 0 && $d < 7) $dowCounts[$d] = (int)$row['cnt'];
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT strftime('%Y-%m', ended_at, 'unixepoch', 'localtime') AS month,
                   COUNT(*) AS cnt,
                   COALESCE(SUM(duration_sec), 0) AS total_sec
            FROM watch_history
            WHERE ended_at >= :cutoff
            GROUP BY month ORDER BY month ASC
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $monthlyPlays = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $monthlyPlays[] = [
                'month' => (string)$row['month'],
                'plays' => (int)$row['cnt'],
                'hours' => round((int)$row['total_sec'] / 3600, 1),
            ];
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT device, COUNT(*) AS cnt,
                   COALESCE(SUM(duration_sec), 0) AS total_sec
            FROM watch_history
            WHERE ended_at >= :cutoff AND device != ''
            GROUP BY device ORDER BY cnt DESC LIMIT 10
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $topDevices = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $topDevices[] = [
                'device' => (string)$row['device'],
                'plays'  => (int)$row['cnt'],
                'hours'  => round((int)$row['total_sec'] / 3600, 1),
            ];
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT server_name, media_type, COUNT(*) AS cnt,
                   COALESCE(SUM(duration_sec), 0) AS total_sec
            FROM watch_history
            WHERE ended_at >= :cutoff
            GROUP BY server_name, media_type
            ORDER BY cnt DESC LIMIT 15
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $libraryActivity = [];
        $mtLabels = ['movie' => 'Movies', 'episode' => 'TV Shows', 'track' => 'Music'];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $mt = (string)($row['media_type'] ?? '');
            $libraryActivity[] = [
                'server' => (string)$row['server_name'],
                'type'   => $mtLabels[$mt] ?? ucfirst($mt),
                'plays'  => (int)$row['cnt'],
                'hours'  => round((int)$row['total_sec'] / 3600, 1),
            ];
        }
        $stmt->close();

        $concurrentDays = [];
        $running = 0;
        $day = '';
        foreach ($this->concurrentEvents($db, $cutoff) as [$at, $step]) {
            $next = date('Y-m-d', $at);
            while ($day !== '' && $day < $next) {
                $day = date('Y-m-d', strtotime($day . ' +1 day'));
                if ($running > 0) $concurrentDays[$day] = ['date' => $day, 'peak' => $running];
            }
            $day = $next;
            $running += $step;
            if ($running > ($concurrentDays[$day]['peak'] ?? 0)) $concurrentDays[$day] = ['date' => $day, 'peak' => $running];
        }

        $stmt = $db->prepare("
            SELECT quality, COUNT(*) AS cnt
            FROM watch_history
            WHERE ended_at >= :cutoff AND quality != ''
            GROUP BY quality ORDER BY cnt DESC
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $bySource = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $label = (string)$row['quality'];
            if (ctype_digit($label)) $label = $this->heightToLabel((int)$label);
            $bySource[$label] = ($bySource[$label] ?? 0) + (int)$row['cnt'];
        }
        $stmt->close();
        arsort($bySource);
        $sourceResDist = [];
        foreach ($bySource as $label => $cnt) {
            $sourceResDist[] = ['label' => (string)$label, 'count' => $cnt];
        }

        $stmt = $db->prepare("
            SELECT stream_resolution, COUNT(*) AS cnt
            FROM watch_history
            WHERE ended_at >= :cutoff AND stream_resolution != ''
            GROUP BY stream_resolution ORDER BY cnt DESC
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $streamResDist = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $streamResDist[] = ['label' => (string)$row['stream_resolution'], 'count' => (int)$row['cnt']];
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT duration_sec, media_duration_ms
            FROM watch_history
            WHERE ended_at >= :cutoff AND media_duration_ms > 0
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $completionBuckets = [0, 0, 0, 0];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $mediaSec  = (int)$row['media_duration_ms'] / 1000;
            if ($mediaSec <= 0) continue;
            $watchSec  = (int)$row['duration_sec'];
            $pct = min(100, ($watchSec / $mediaSec) * 100);
            if ($pct < 25)       $completionBuckets[0]++;
            elseif ($pct < 50)   $completionBuckets[1]++;
            elseif ($pct < 75)   $completionBuckets[2]++;
            else                 $completionBuckets[3]++;
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT g.country, g.country_code, COUNT(*) AS cnt
            FROM watch_history h
            INNER JOIN ip_geo_cache g ON g.ip = h.ip_address
            WHERE h.ended_at >= :cutoff AND h.ip_address != '' AND g.country_code != ''
            GROUP BY g.country_code
            ORDER BY cnt DESC LIMIT 15
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $playsByCountry = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $playsByCountry[] = [
                'country'      => (string)$row['country'],
                'country_code' => (string)$row['country_code'],
                'plays'        => (int)$row['cnt'],
            ];
        }
        $stmt->close();

        $stmt = $db->prepare("
            SELECT g.city, g.country, g.country_code, g.lat, g.lon, COUNT(*) AS cnt
            FROM watch_history h
            INNER JOIN ip_geo_cache g ON g.ip = h.ip_address
            WHERE h.ended_at >= :cutoff AND h.ip_address != '' AND g.city != ''
            GROUP BY g.city, g.country_code
            ORDER BY cnt DESC LIMIT 10
        ");
        $stmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $topLocations = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $topLocations[] = [
                'city'         => (string)$row['city'],
                'country'      => (string)$row['country'],
                'country_code' => (string)$row['country_code'],
                'lat'          => (float)$row['lat'],
                'lon'          => (float)$row['lon'],
                'plays'        => (int)$row['cnt'],
            ];
        }
        $stmt->close();

        $this->json([
            'watch_time_daily'   => $this->fillDays($fillStart, $watchDays, $serverTemplate),
            'peak_hours'         => $peakHours,
            'play_type_dist'     => $playDist,
            'media_type_dist'    => $mediaDist,
            'user_activity'      => $userActivity,
            'local_remote_daily' => $this->fillDays($fillStart, $lrDays, ['local' => 0, 'remote' => 0]),
            'bandwidth_daily'    => $this->fillDays($fillStart, $bwKeyed, ['avg_mbps' => 0]),
            'plays_by_dow'       => $dowCounts,
            'plays_per_month'    => $monthlyPlays,
            'top_devices'        => $topDevices,
            'library_activity'   => $libraryActivity,
            'concurrent_daily'   => $this->fillDays($fillStart, $concurrentDays, ['peak' => 0]),
            'source_res_dist'    => $sourceResDist,
            'stream_res_dist'    => $streamResDist,
            'completion_buckets' => $completionBuckets,
            'plays_by_country'   => $playsByCountry,
            'top_locations'      => $topLocations,
        ]);
    }

    private function replyWipeStats(): void
    {
        if ((string)($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->json(['error' => 'Method not allowed'], 405);
        }

        $cfg = $this->loadCfg();
        $dir = self::statsDirOrNull($cfg['STATS_DB_PATH'] ?? '');
        if ($dir === null) {
            $this->json(['ok' => false, 'error' => 'Invalid database path'], 400);
            return;
        }
        if ((string)($_POST['path'] ?? '') !== $dir) {
            $this->json(['ok' => false, 'error' => 'The database path has changed. Reload the page and try again.'], 409);
        }
        if (!self::onMountedDisk($dir)) {
            $this->json(['ok' => false, 'error' => 'The statistics database is not available'], 409);
        }

        if ($this->db !== null) {
            @$this->db->close();
            $this->db = null;
        }

        $base = rtrim($dir, '/') . '/' . self::STATS_DB_NAME;
        $files = [$base, $base . '-shm', $base . '-wal', $base . '-journal'];
        $removed = 0;
        $errors  = [];
        foreach ($files as $f) {
            if (is_file($f)) {
                if (@unlink($f)) {
                    $removed++;
                } else {
                    $errors[] = basename($f);
                }
            }
        }

        if (!empty($errors)) {
            $this->json(['ok' => false, 'error' => 'Could not remove: {files}', 'files' => implode(', ', $errors)], 500);
            return;
        }

        foreach (@scandir(self::CACHE_DIR) ?: [] as $f) {
            if (preg_match('/^(stats_state|dl_\d+|lib_\d+|sess_.+)\.json$/', $f)) @unlink(self::CACHE_DIR . '/' . $f);
        }

        $this->json(['ok' => true, 'removed' => $removed]);
    }

    private function replyGetAlerts(): void
    {
        $db = $this->statsDb();

        $cutoff = $this->statsPeriodCutoff();

        $bufferStmt = $db->prepare("
            SELECT title, user, server_type, SUM(short_plays) AS cnt,
                   ROUND(SUM(short_sec) * 1.0 / SUM(short_plays)) AS avg_dur
            FROM watch_history
            WHERE ended_at >= :cutoff AND short_plays > 0
            GROUP BY title, user
            HAVING cnt >= 2
            ORDER BY cnt DESC
            LIMIT 20
        ");
        $bufferStmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $bufRes = $bufferStmt->execute();
        $buffering = [];
        while ($row = $bufRes->fetchArray(SQLITE3_ASSOC)) {
            $buffering[] = $row;
        }

        $inactiveStmt = $db->prepare("
            SELECT user, MAX(ended_at) AS last_seen,
                   COUNT(*) AS total_plays
            FROM watch_history
            GROUP BY user
            HAVING last_seen < :cutoff
            ORDER BY last_seen ASC
            LIMIT 20
        ");
        $inactiveStmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $inRes = $inactiveStmt->execute();
        $inactive = [];
        while ($row = $inRes->fetchArray(SQLITE3_ASSOC)) {
            $inactive[] = $row;
        }

        $totalStmt = $db->prepare("
            SELECT COUNT(*) AS total,
                   SUM(CASE WHEN play_type = 'transcode' THEN 1 ELSE 0 END) AS tc_count
            FROM watch_history
            WHERE ended_at >= :cutoff
        ");
        $totalStmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $tcRow = $totalStmt->execute()->fetchArray(SQLITE3_ASSOC);
        $total = (int)($tcRow['total'] ?? 0);
        $tcCount = (int)($tcRow['tc_count'] ?? 0);
        $tcPct = $total > 0 ? round($tcCount / $total * 100) : 0;

        $tcUsersStmt = $db->prepare("
            SELECT user, COUNT(*) AS tc_plays,
                   ROUND(COUNT(*) * 100.0 / NULLIF((SELECT COUNT(*) FROM watch_history WHERE ended_at >= :cutoff2 AND user = wh.user), 0)) AS tc_pct
            FROM watch_history wh
            WHERE ended_at >= :cutoff AND play_type = 'transcode'
            GROUP BY user
            ORDER BY tc_plays DESC
            LIMIT 10
        ");
        $tcUsersStmt->bindValue(':cutoff', $cutoff, SQLITE3_INTEGER);
        $tcUsersStmt->bindValue(':cutoff2', $cutoff, SQLITE3_INTEGER);
        $tcUsersRes = $tcUsersStmt->execute();
        $tcUsers = [];
        while ($row = $tcUsersRes->fetchArray(SQLITE3_ASSOC)) {
            $tcUsers[] = $row;
        }

        $tcSeverity = 'ok';
        if ($tcPct >= 70) $tcSeverity = 'critical';
        elseif ($tcPct >= 40) $tcSeverity = 'warning';

        $alertCount = count($buffering) + count($inactive) + ($tcSeverity !== 'ok' ? 1 : 0);

        $this->json([
            'alert_count' => $alertCount,
            'buffering'   => $buffering,
            'inactive'    => $inactive,
            'transcode'   => [
                'total'    => $total,
                'tc_count' => $tcCount,
                'tc_pct'   => $tcPct,
                'severity' => $tcSeverity,
                'users'    => $tcUsers,
            ],
        ]);
    }

    private function replyGetLibraries(): void
    {
        $db = $this->statsDb();

        $cfg     = $this->loadCfg();
        $servers = $this->getEnabledServers($cfg);

        $now   = time();
        $stale = array_values(array_filter($servers, function($srv) use ($now) {
            return ($now - (int)($this->libState((int)$srv['id'])['at'] ?? 0)) > self::LIBRARY_CACHE_TTL;
        }));
        if (!empty($stale)) $this->syncLibraryData($db, $stale, $servers);

        $result = [];
        foreach ($servers as $srv) {
            $srvData = [
                'index'     => $srv['index'],
                'name'      => $srv['name'],
                'type'      => $srv['type'],
                'online'    => (bool)($this->libState((int)$srv['id'])['ok'] ?? false),
                'synced_at' => 0,
                'libraries' => [],
            ];

            $stmt = $db->prepare("
                SELECT library_id, library_name, library_type, total_items, episode_count, played, synced_at
                FROM library_cache
                WHERE server_index = :idx
                ORDER BY library_type ASC, library_name ASC
            ");
            $stmt->bindValue(':idx', $srv['id'], SQLITE3_INTEGER);
            $res = $stmt->execute();
            while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
                $srvData['libraries'][] = [
                    'id'            => $row['library_id'],
                    'name'          => $row['library_name'],
                    'type'          => $row['library_type'],
                    'total_items'   => (int)$row['total_items'],
                    'episode_count' => (int)$row['episode_count'],
                    'played'        => $row['played'],
                ];
                $srvData['synced_at'] = max($srvData['synced_at'], (int)$row['synced_at']);
            }
            $stmt->close();

            $srvData['libraries'] = $this->countWatched($db, $srv, $srvData['libraries']);

            $result[] = $srvData;
        }

        $totalItems = 0;
        $totalLibs  = 0;
        foreach ($result as $s) {
            foreach ($s['libraries'] as $l) {
                $totalItems += $l['total_items'];
                $totalLibs++;
            }
        }

        $this->json([
            'servers'      => $result,
            'total_items'  => $totalItems,
            'total_libs'   => $totalLibs,
            'server_count' => count($servers),
        ]);
    }

    private function countWatched(\SQLite3 $db, array $srv, array $libs): array
    {
        $rows = function(string $sql) use ($db, $srv): array {
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':srv',  $srv['id'],   SQLITE3_INTEGER);
            $stmt->bindValue(':type', $srv['type'], SQLITE3_TEXT);
            $res  = $stmt->execute();
            $rows = [];
            while ($row = $res->fetchArray(SQLITE3_ASSOC)) $rows[] = $row;
            $stmt->close();
            return $rows;
        };

        $known = [];
        foreach ($rows("
            SELECT library_id, media_type, SUM(MAX(1, years)) AS cnt FROM (
                SELECT library_id, media_type, COUNT(DISTINCT NULLIF(year, 0)) AS years FROM watch_history
                WHERE server_id = :srv AND server_type = :type AND library_id != ''
                GROUP BY library_id, media_type, title
            ) GROUP BY library_id, media_type
        ") as $row) $known[$row['library_id']][$row['media_type']] = (int)$row['cnt'];

        $byMedia = [];
        foreach ($libs as $i => &$lib) {
            $media = $this->libraryMediaType($lib['type']);
            $count = $known[$lib['id']] ?? [];
            $lib['watched_total'] = $media === 'movie' ? $lib['total_items'] : ($media === 'episode' ? $lib['episode_count'] : 0);
            $lib['watched']       = $media === '' ? array_sum($count) : ($count[$media] ?? 0);
            if ($lib['played'] !== null) {
                $lib['watched_total'] = $lib['total_items'];
                $lib['watched']       = $lib['played'];
            }
            $lib['estimate']      = false;
            if ($lib['watched_total'] > 0) $lib['watched'] = min($lib['watched'], $lib['watched_total']);
            if ($media !== '') $byMedia[$media][] = $i;
        }
        unset($lib);

        foreach ($rows("
            SELECT media_type, COUNT(DISTINCT title) AS cnt FROM watch_history
            WHERE server_id = :srv AND server_type = :type AND library_id = ''
              AND (media_type, title) NOT IN (
                  SELECT media_type, title FROM watch_history
                  WHERE server_id = :srv AND server_type = :type AND library_id != ''
              )
            GROUP BY media_type
        ") as ['media_type' => $media, 'cnt' => $rest]) {
            $room = [];
            foreach ($byMedia[$media] ?? [] as $i) {
                $room[$i] = $libs[$i]['watched_total'] > 0 ? $libs[$i]['watched_total'] - $libs[$i]['watched'] : $libs[$i]['total_items'];
            }
            $sum = array_sum($room);
            foreach (array_filter($room) as $i => $n) {
                $share = (int)round($rest * $n / $sum);
                if ($libs[$i]['watched_total'] > 0) $share = min($share, $n);
                $libs[$i]['watched'] += $share;
                $libs[$i]['estimate'] = count($room) > 1;
                $rest -= $share;
                $sum  -= $n;
            }
        }
        return $libs;
    }

    private function replyGetRecentlyAdded(): void
    {
        $db = $this->statsDb();

        $limit = min(50, max(1, (int)($_GET['limit'] ?? 10)));
        $ids   = $this->serverIdList($this->getEnabledServers($this->loadCfg()));

        $stmt = $db->prepare("
            SELECT title, media_type, server_index, server_name, server_type, library_name, added_at,
                   COALESCE(type_label, '-') AS type_label, library_id, year, play_title
            FROM recently_added
            WHERE server_index IN ({$ids})
            ORDER BY added_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
        $res = $stmt->execute();

        $items = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $series = $row['play_title'] !== '' && in_array($row['media_type'], ['episode', 'show'], true);
            $same   = $series ? "substr(title || ' - ', 1, length(:title)) = :title" : 'title = :title';

            $wStmt = $db->prepare("
                SELECT 1 FROM watch_history
                WHERE server_id = :srv AND server_type = :type AND {$same}
                  AND (library_id = :lib OR '' IN (library_id, :lib))
                  AND (year = :year OR 0 IN (year, :year))
                LIMIT 1
            ");
            $wStmt->bindValue(':srv',   $row['server_index'], SQLITE3_INTEGER);
            $wStmt->bindValue(':type',  $row['server_type'],  SQLITE3_TEXT);
            $wStmt->bindValue(':title', $row['play_title'] ?: $row['title'], SQLITE3_TEXT);
            $wStmt->bindValue(':lib',   $row['library_id'],   SQLITE3_TEXT);
            $wStmt->bindValue(':year',  $row['year'],         SQLITE3_INTEGER);
            $watched = $wStmt->execute()->fetchArray(SQLITE3_NUM) !== false;
            $wStmt->close();

            $items[] = [
                'title'        => $row['title'],
                'media_type'   => $row['media_type'],
                'type_label'   => $row['type_label'] ?? '-',
                'server_name'  => $row['server_name'],
                'server_type'  => $row['server_type'],
                'library_name' => $row['library_name'],
                'added_at'     => (int)$row['added_at'],
                'watched'      => $watched,
            ];
        }
        $stmt->close();

        $this->json(['items' => $items]);
    }

    private function replySyncLibraries(): void
    {
        $db = $this->statsDb();

        $cfg     = $this->loadCfg();
        $servers = $this->getEnabledServers($cfg);
        $synced  = $this->syncLibraryData($db, $servers, $servers);

        $this->json(['ok' => true, 'synced_servers' => $synced]);
    }

    private function libState(int $id): ?array
    {
        $st = @json_decode((string)@file_get_contents(self::CACHE_DIR . '/lib_' . $id . '.json'), true);
        return is_array($st) && ($st['db'] ?? '') === $this->libStateDb() ? $st : null;
    }

    private function libStateDb(): string
    {
        return self::STATS_SCHEMA_VER . ':' . $this->statsDbFile();
    }

    private function serverIdList(array $servers): string
    {
        return implode(',', array_map(fn($srv) => (int)$srv['id'], $servers)) ?: '0';
    }

    private function syncLibraryData(\SQLite3 $db, array $servers, array $all): int
    {
        $now = time();
        $synced = 0;

        $ids = $this->serverIdList($all);
        if ((int)$db->querySingle("SELECT (SELECT COUNT(*) FROM library_cache WHERE server_index NOT IN ({$ids}))
                                        + (SELECT COUNT(*) FROM recently_added WHERE server_index NOT IN ({$ids}))") > 0) {
            $db->exec("DELETE FROM library_cache WHERE server_index NOT IN ({$ids})");
            $db->exec("DELETE FROM recently_added WHERE server_index NOT IN ({$ids})");
        }

        foreach ($servers as $srv) {
            $libraries   = null;
            $recentItems = null;
            try {
                $libraries    = $this->fetchServerLibraries($srv);
                $recentItems  = $this->fetchServerRecentlyAdded($srv, $libraries ?? []);
            } catch (\Throwable $e) {

            }

            $saved = $libraries !== null
                && $this->inTransaction($db, fn() => $this->storeLibraries($db, $srv, $libraries, $recentItems, $now));
            if ($libraries === null || $saved) {
                $this->cachePut(self::CACHE_DIR . '/lib_' . (int)$srv['id'] . '.json',
                    (string)json_encode(['db' => $this->libStateDb(), 'at' => $now, 'ok' => $saved]));
            }
            if ($saved) $synced++;
        }

        return $synced;
    }

    private function storeLibraries(\SQLite3 $db, array $srv, array $libraries, ?array $recentItems, int $now): void
    {
        $idx  = (int)$srv['id'];
        $old  = [];
        $res  = $db->query("SELECT library_id, total_items, episode_count, played FROM library_cache
                            WHERE server_index = {$idx} AND server_type = '{$srv['type']}'");
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $old[$row['library_id']] = $row;

        if (!$db->exec("DELETE FROM library_cache WHERE server_index = {$idx}")) throw new \RuntimeException('SQLite');

        $insLib = $db->prepare("
            INSERT OR REPLACE INTO library_cache
                (server_index, server_name, server_type, library_id, library_name,
                 library_type, total_items, episode_count, played, synced_at)
            VALUES (:idx, :sn, :st, :lid, :ln, :lt, :ti, :ec, :pl, :now)
        ");
        foreach ($libraries as $lib) {
            $id   = $this->sanitizeStr($lib['id'] ?? '');
            $prev = $old[$id] ?? [];
            $insLib->bindValue(':idx',  $idx,                                    SQLITE3_INTEGER);
            $insLib->bindValue(':sn',   $this->sanitizeStr($srv['name']),        SQLITE3_TEXT);
            $insLib->bindValue(':st',   $this->sanitizeStr($srv['type']),        SQLITE3_TEXT);
            $insLib->bindValue(':lid',  $id,                                     SQLITE3_TEXT);
            $insLib->bindValue(':ln',   $this->sanitizeStr($lib['name'] ?? ''),  SQLITE3_TEXT);
            $insLib->bindValue(':lt',   $this->sanitizeStr($lib['type'] ?? ''),  SQLITE3_TEXT);
            $insLib->bindValue(':ti',   (int)($lib['total_items']   ?? $prev['total_items']   ?? 0), SQLITE3_INTEGER);
            $insLib->bindValue(':ec',   (int)($lib['episode_count'] ?? $prev['episode_count'] ?? 0), SQLITE3_INTEGER);
            $insLib->bindValue(':pl',   $lib['played'] ?? $prev['played'] ?? null,                   SQLITE3_INTEGER);
            $insLib->bindValue(':now',  $now,                                    SQLITE3_INTEGER);
            $this->runStmt($insLib);
            $insLib->reset();
        }
        $insLib->close();

        if ($recentItems === null) return;
        if (!$db->exec("DELETE FROM recently_added WHERE server_index = {$idx}")) throw new \RuntimeException('SQLite');

        $insRecent = $db->prepare("
            INSERT INTO recently_added
                (server_index, server_name, server_type, title, media_type,
                 library_name, type_label, added_at, synced_at, library_id, year, play_title)
            VALUES (:idx, :sn, :st, :title, :mt, :ln, :tl, :at, :now, :lib, :year, :plays)
        ");
        foreach ($recentItems as $item) {
            $insRecent->bindValue(':idx',   $idx,                                        SQLITE3_INTEGER);
            $insRecent->bindValue(':sn',    $this->sanitizeStr($srv['name']),            SQLITE3_TEXT);
            $insRecent->bindValue(':st',    $this->sanitizeStr($srv['type']),            SQLITE3_TEXT);
            $insRecent->bindValue(':title', $this->sanitizeStr($item['title'] ?? ''),    SQLITE3_TEXT);
            $insRecent->bindValue(':mt',    $this->sanitizeStr($item['media_type'] ?? ''), SQLITE3_TEXT);
            $insRecent->bindValue(':ln',    $this->sanitizeStr($item['library'] ?? ''),  SQLITE3_TEXT);
            $insRecent->bindValue(':tl',    $this->sanitizeStr($item['type_label'] ?? '-'), SQLITE3_TEXT);
            $insRecent->bindValue(':at',    (int)($item['added_at'] ?? 0),               SQLITE3_INTEGER);
            $insRecent->bindValue(':now',   $now,                                        SQLITE3_INTEGER);
            $insRecent->bindValue(':lib',   $item['library_id'],                         SQLITE3_TEXT);
            $insRecent->bindValue(':year',  $item['year'],                               SQLITE3_INTEGER);
            $insRecent->bindValue(':plays', $item['play_title'],                         SQLITE3_TEXT);
            $this->runStmt($insRecent);
            $insRecent->reset();
        }
        $insRecent->close();
    }

    private function fetchCount(string $url, array $headers, string $path): ?int
    {
        [$body, $code] = $this->httpGet($url, $headers);
        if ($body === null || $code < 200 || $code >= 300) return null;
        $data = @json_decode($body, true);
        foreach (explode('.', $path) as $key) $data = is_array($data) ? ($data[$key] ?? null) : null;
        return is_numeric($data) ? $this->int($data) : null;
    }

    private function libraryMediaType(string $libType): string
    {
        return match($libType) {
            'movie'           => 'movie',
            'show'            => 'episode',
            'artist', 'music' => 'track',
            default           => '',
        };
    }

    private function fetchServerLibraries(array $srv): ?array
    {
        return match($srv['type']) {
            'plex'     => $this->fetchPlexLibraries($srv),
            'jellyfin' => $this->fetchJfLibraries($srv),
            'emby'     => $this->fetchJfLibraries($srv),
            'tofa'     => $this->fetchTofaLibraries($srv),
            'silo'     => $this->fetchSiloLibraries($srv),
            default    => null,
        };
    }

    private function fetchServerRecentlyAdded(array $srv, array $libraries): ?array
    {
        return match($srv['type']) {
            'plex'     => $this->fetchPlexRecentlyAdded($srv),
            'jellyfin' => $this->fetchJfRecentlyAdded($srv, $libraries),
            'emby'     => $this->fetchJfRecentlyAdded($srv, $libraries),
            default    => null,
        };
    }

    private function fetchTofaLibraries(array $srv): ?array
    {
        $url = $srv['url'] . self::TOFA_API . '/libraries?stats=true&all=true';
        [$body, $code] = $this->httpGet($url, $this->mediaAuthHeaders('tofa', $srv['token']), followRedirects: false);
        if ($code !== 200 || $body === null || !is_array(json_decode($body))) return null;

        $libraries = [];
        foreach (json_decode($body, true) as $item) {
            $id = $this->str($item['id'] ?? '');
            if ($id === '') continue;
            $libraries[] = [
                'id'            => $id,
                'name'          => $this->str($item['name'] ?? ''),
                'type'          => match ($item['library_kind'] ?? $item['media_type'] ?? '') {
                    'movie' => 'movie',
                    'tv'    => 'show',
                    default => 'other',
                },
                'total_items'   => $this->int($item['stats']['item_count'] ?? 0),
                'episode_count' => $this->int($item['stats']['episode_count'] ?? 0),
            ];
        }
        return $libraries;
    }

    private function fetchSiloLibraries(array $srv): ?array
    {
        $days  = $this->retentionDays();
        $range = $days === 0 ? 'range=all'
            : 'range=custom&from_date=' . gmdate('Y-m-d', time() - $days * 86400) . '&to_date=' . gmdate('Y-m-d');
        $url   = $srv['url'] . self::SILO_API . '/admin/insights/library?' . $range;
        [$body, $code] = $this->httpGet($url, $this->mediaAuthHeaders('silo', $srv['token']), followRedirects: false);
        return $code === 200 && $body !== null ? $this->parseSiloLibraries($body) : null;
    }

    private function parseSiloLibraries(string $body): ?array
    {
        $rows = json_decode($body, true)['libraries'] ?? null;
        if (!is_array($rows)) return null;

        $libraries = [];
        foreach ($rows as $item) {
            $id = $this->str($item['library_id'] ?? '');
            if ($id === '') continue;
            $libraries[] = [
                'id'            => $id,
                'name'          => $this->str($item['name'] ?? ''),
                'type'          => 'other',
                'total_items'   => $this->int($item['titles'] ?? 0),
                'episode_count' => 0,
                'played'        => is_numeric($item['played_titles'] ?? null) ? max(0, $this->int($item['played_titles'])) : null,
            ];
        }
        return $libraries;
    }

    private function fetchPlexLibraries(array $srv): ?array
    {
        $url = $srv['url'] . '/library/sections';
        [$body, $code, $err] = $this->httpGet($url, [
            'X-Plex-Token' => $srv['token'],
            'Accept'        => 'application/json',
        ]);
        if ($body === null || $code < 200 || $code >= 300) return null;

        $data = @json_decode($body, true)['MediaContainer'] ?? null;
        $dirs = is_array($data) ? ($data['Directory'] ?? []) : null;
        if (!is_array($dirs)) return null;

        $libraries = [];
        foreach ($dirs as $dir) {
            if (!is_array($dir)) continue;

            $secId   = $this->str($dir['key'] ?? '');
            $secType = $this->str($dir['type'] ?? '');
            $secName = $this->str($dir['title'] ?? '');

            if ($secId === '' || $secName === '') continue;

            if (!ctype_digit($secId)) continue;

            $libType = match($secType) {
                'movie'  => 'movie',
                'show'   => 'show',
                'artist' => 'music',
                'photo'  => 'photo',
                default  => $secType,
            };

            $ofType  = match($secType) {
                'artist' => '&type=9',
                'photo'  => '&type=13&clusterZoomLevel=1',
                default  => '',
            };

            $sizeUrl = $srv['url'] . '/library/sections/' . $secId . '/all?X-Plex-Container-Size=0&X-Plex-Container-Start=0';
            $headers = ['X-Plex-Token' => $srv['token'], 'Accept' => 'application/json'];
            $totalItems   = $this->fetchCount($sizeUrl . $ofType, $headers, 'MediaContainer.totalSize');
            $episodeCount = $totalItems === null ? null : 0;
            if ($secType === 'show' && $totalItems > 0) {
                $episodeCount = $this->fetchCount($sizeUrl . '&type=4', $headers, 'MediaContainer.totalSize');
            }

            $libraries[] = [
                'id'            => $secId,
                'name'          => $secName,
                'type'          => $libType,
                'total_items'   => $totalItems,
                'episode_count' => $episodeCount,
            ];
        }

        return $libraries;
    }

    private function fetchPlexRecentlyAdded(array $srv): ?array
    {
        $url = $srv['url'] . '/library/recentlyAdded?X-Plex-Container-Size=10&X-Plex-Container-Start=0';
        [$body, $code, $err] = $this->httpGet($url, [
            'X-Plex-Token' => $srv['token'],
            'Accept'        => 'application/json',
        ]);
        if ($body === null || $code < 200 || $code >= 300) return null;

        $data  = @json_decode($body, true)['MediaContainer'] ?? null;
        $items = is_array($data) ? ($data['Metadata'] ?? []) : null;
        if (!is_array($items)) return null;

        $result = [];
        foreach ($items as $item) {
            if (!is_array($item)) continue;

            $type = $this->str($item['type'] ?? '');
            $mediaType = match($type) {
                'movie'   => 'movie',
                'episode' => 'episode',
                'season'  => 'episode',
                'track'   => 'track',
                'album'   => 'album',
                default   => $type,
            };

            $typeLabel = '-';
            if ($type === 'season') {
                $title = $this->str($item['parentTitle'] ?? $item['title'] ?? '');
                $sNum = $this->int($item['index'] ?? 0);
                $leafCount = $this->int($item['leafCount'] ?? 0);
                $typeLabel = $sNum > 0
                    ? 'S' . str_pad((string)$sNum, 2, '0', STR_PAD_LEFT)
                      . ($leafCount > 0 ? ' (' . $leafCount . 'ep)' : '')
                    : '-';
            } elseif ($type === 'episode') {
                $title = $this->str($item['grandparentTitle'] ?? $item['title'] ?? '');
                $sNum = $this->int($item['parentIndex'] ?? 0);
                $eNum = $this->int($item['index'] ?? 0);
                $typeLabel = $sNum > 0 || $eNum > 0
                    ? 'S' . str_pad((string)$sNum, 2, '0', STR_PAD_LEFT) . 'E' . str_pad((string)$eNum, 2, '0', STR_PAD_LEFT)
                    : '-';
            } elseif ($type === 'track') {
                $title = $this->str($item['grandparentTitle'] ?? $item['title'] ?? '');
            } else {
                $title = $this->str($item['title'] ?? '');
            }
            if ($title === '') continue;

            $result[] = [
                'title'      => $title,
                'media_type' => $mediaType,
                'type_label' => $typeLabel,
                'library'    => $this->str($item['librarySectionTitle'] ?? ''),
                'library_id' => $this->str($item['librarySectionID'] ?? ''),
                'year'       => $type === 'movie' ? $this->int($item['year'] ?? 0) : 0,
                'play_title' => $this->playTitle($type, $title, $typeLabel, $this->buildTitle($item)),
                'added_at'   => $this->int($item['addedAt'] ?? 0),
            ];
        }

        return $result;
    }

    private function playTitle(string $type, string $title, string $label, string $full): string
    {
        return match(strtolower($type)) {
            'episode' => ltrim($label !== '-' ? "{$title} - {$label} - " : "{$full} - "),
            'season'  => ltrim($title . ' - ' . ($label !== '-' ? substr($label, 0, strcspn($label, ' ')) : 'S00') . 'E'),
            'show'    => ltrim("{$title} - S"),
            default   => trim($full),
        };
    }

    private function fetchJfFolders(array $srv, int $timeout = self::HTTP_TIMEOUT): ?array
    {
        [$body, $code] = $this->httpGet($srv['url'] . '/Library/VirtualFolders', $this->mediaAuthHeaders($srv['type'], $srv['token']), timeout: $timeout);
        if ($body === null || $code < 200 || $code >= 300) return null;

        if (!is_array(json_decode($body))) return null;

        $folders = [];
        foreach (json_decode($body, true) as $folder) {
            if (!is_array($folder)) continue;

            $id   = $this->str($folder['ItemId'] ?? '');
            $name = $this->str($folder['Name'] ?? '');
            if ($name === '' || !preg_match('/^[a-zA-Z0-9\-]+$/', $id)) continue;

            $paths = array_merge((array)($folder['Locations'] ?? []), array_column((array)($folder['LibraryOptions']['PathInfos'] ?? []), 'NetworkPath'));
            $folders[] = [
                'id'    => $id,
                'name'  => $name,
                'type'  => strtolower($this->str($folder['CollectionType'] ?? '')),
                'paths' => array_values(array_filter(array_map(fn($p) => rtrim($this->str($p), '/\\'), $paths), 'strlen')),
            ];
        }
        return $folders;
    }

    private function keepJfFolders(array $srv, array $folders): void
    {
        $this->cachePut(self::CACHE_DIR . '/folders_' . (int)$srv['id'] . '.json', (string)json_encode([
            'server'  => hash('sha256', $srv['url'] . "\0" . $srv['token']),
            'at'      => time(),
            'folders' => $folders,
        ]));
    }

    private function jfLibraryId(array $srv, string $path): string
    {
        if ($path === '' || ($this->loadCfg()['STATS_ENABLED'] ?? '0') !== '1') return '';

        $cache = @json_decode((string)@file_get_contents(self::CACHE_DIR . '/folders_' . (int)($srv['id'] ?? 0) . '.json'), true);
        if (($cache['server'] ?? '') !== hash('sha256', $srv['url'] . "\0" . $srv['token'])) $cache = ['at' => 0, 'folders' => []];

        $id = $this->folderOf($cache['folders'], $path);
        if (time() - (int)$cache['at'] < ($id !== '' ? self::JF_FOLDERS_TTL : self::LIBRARY_CACHE_TTL)) return $id;

        $folders = $this->fetchJfFolders($srv, 2) ?? $cache['folders'];
        $this->keepJfFolders($srv, $folders);
        return $this->folderOf($folders, $path);
    }

    private function folderOf(array $folders, string $path): string
    {
        $id   = '';
        $best = 0;
        foreach ($folders as $folder) {
            foreach ($folder['paths'] as $root) {
                $len = strlen($root);
                if ($len > $best && strncmp($path, $root, $len) === 0 && strpbrk($path[$len] ?? '', '/\\') !== false) {
                    $id   = $folder['id'];
                    $best = $len;
                }
            }
        }
        return $id;
    }

    private function fetchJfLibraries(array $srv): ?array
    {
        $folders = $this->fetchJfFolders($srv);
        if ($folders === null) return null;
        $this->keepJfFolders($srv, $folders);

        $libraries = [];
        foreach ($folders as ['id' => $libId, 'name' => $libName, 'type' => $collType]) {
            $libType = match($collType) {
                'movies'      => 'movie',
                'tvshows'     => 'show',
                'music'       => 'music',
                'photos'      => 'photo',
                'homevideos'  => 'photo',
                default       => $collType,
            };
            $ofType = match($libType) {
                'movie' => '&IncludeItemTypes=Movie&CollapseBoxSetItems=false',
                'show'  => '&IncludeItemTypes=Series&CollapseBoxSetItems=false',
                'music' => '&IncludeItemTypes=MusicAlbum',
                'photo' => '&IncludeItemTypes=Photo,Video',
                default => '',
            };

            $countUrl = $srv['url'] . '/Items?ParentId=' . rawurlencode($libId) . '&Recursive=true&Limit=0';
            $headers  = $this->mediaAuthHeaders($srv['type'], $srv['token']);
            $totalItems   = $this->fetchCount($countUrl . $ofType, $headers, 'TotalRecordCount');
            $episodeCount = $totalItems === null ? null : 0;
            if ($libType === 'show' && $totalItems > 0) {
                $episodeCount = $this->fetchCount($countUrl . '&IncludeItemTypes=Episode', $headers, 'TotalRecordCount');
            }

            $libraries[] = [
                'id'            => $libId,
                'name'          => $libName,
                'type'          => $libType,
                'total_items'   => $totalItems,
                'episode_count' => $episodeCount,
            ];
        }

        return $libraries;
    }

    private function fetchJfRecentlyAdded(array $srv, array $libraries): ?array
    {
        $items  = [];
        $failed = 0;
        $asked  = 0;
        foreach ($libraries as $lib) {
            if (in_array($lib['type'], ['boxsets', 'playlists'], true)) continue;
            $asked++;

            $url = $srv['url'] . '/Items?ParentId=' . rawurlencode((string)$lib['id'])
                 . '&SortBy=DateCreated&SortOrder=Descending&Limit=10'
                 . '&Recursive=true&IncludeItemTypes=Movie,Episode,Season,Audio,MusicAlbum&CollapseBoxSetItems=false'
                 . '&Fields=DateCreated,ProductionYear';
            [$body, $code] = $this->httpGet($url, $this->mediaAuthHeaders($srv['type'], $srv['token']));
            $added = $body !== null && $code >= 200 && $code < 300 ? (@json_decode($body, true)['Items'] ?? null) : null;
            if (!is_array($added)) {
                $failed++;
                continue;
            }

            foreach ($added as $item) {
                if (is_array($item)) $items[] = [$item, $lib];
            }
        }
        if ($asked > 0 && $failed === $asked) return null;

        $result = [];
        foreach ($items as [$item, $library]) {
            $type = $this->str($item['Type'] ?? '');
            $mediaType = match($type) {
                'Movie'      => 'movie',
                'Episode'    => 'episode',
                'Season'     => 'episode',
                'Audio'      => 'track',
                'MusicAlbum' => 'album',
                default      => strtolower($type),
            };

            $typeLabel = '-';
            if ($type === 'Season') {
                $title = $this->str($item['SeriesName'] ?? $item['Name'] ?? '');
                $sNum = $this->int($item['IndexNumber'] ?? 0);
                $typeLabel = $sNum > 0
                    ? 'S' . str_pad((string)$sNum, 2, '0', STR_PAD_LEFT)
                    : '-';
            } elseif ($type === 'Episode') {
                $title = $this->str($item['SeriesName'] ?? $item['Name'] ?? '');
                $sNum = $this->int($item['ParentIndexNumber'] ?? 0);
                $eNum = $this->int($item['IndexNumber'] ?? 0);
                $typeLabel = $sNum > 0 || $eNum > 0
                    ? 'S' . str_pad((string)$sNum, 2, '0', STR_PAD_LEFT) . 'E' . str_pad((string)$eNum, 2, '0', STR_PAD_LEFT)
                    : '-';
            } elseif ($type === 'Audio') {
                $title = $this->str($item['AlbumArtist'] ?? $item['Name'] ?? '');
            } else {
                $title = $this->str($item['Name'] ?? '');
            }
            if ($title === '') continue;

            $addedAt = 0;
            $dateStr = $this->str($item['DateCreated'] ?? '');
            if ($dateStr !== '') {
                $ts = @strtotime($dateStr);
                if ($ts !== false) $addedAt = $ts;
            }

            $result[] = [
                'title'      => $title,
                'media_type' => $mediaType,
                'type_label' => $typeLabel,
                'library'    => $library['name'],
                'library_id' => $library['id'],
                'year'       => $type === 'Movie' ? $this->int($item['ProductionYear'] ?? 0) : 0,
                'play_title' => $this->playTitle($type, $title, $typeLabel, $this->buildJfTitle($item)),
                'added_at'   => $addedAt,
            ];
        }

        usort($result, fn($a, $b) => $b['added_at'] <=> $a['added_at']);
        return array_slice($result, 0, 10);
    }

    private function replyKillSession(): void
    {
        if ((string)($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->json(['error' => 'Method not allowed'], 405);
        }

        $cfg = $this->loadCfg();
        if (($cfg['TOOL_ALLOW_KILL'] ?? '0') !== '1' && ($cfg['LIVE_ALLOW_KILL'] ?? '0') !== '1') {
            $this->json(['error' => 'Killing sessions is disabled'], 403);
        }

        $serverId    = (int)($_POST['server_id']         ?? 0);
        $serverIndex = (int)($_POST['server_index']      ?? 0);
        $sessionId   = trim((string)($_POST['session_id']     ?? ''));
        $sessionKey  = trim((string)($_POST['session_key']    ?? ''));
        $plexUuid    = trim((string)($_POST['plex_session_uuid'] ?? ''));
        $title       = trim((string)($_POST['title']          ?? ''));
        $reason      = substr(strip_tags(trim((string)($_POST['reason'] ?? 'Stream terminated by administrator'))), 0, 200);

        if ($sessionId === '' && $sessionKey === '') $this->json(['error' => 'Missing session identifier'], 400);

        $srv = null;
        foreach ($this->getEnabledServers($cfg) as $cand) {
            if ($serverId > 0 ? $cand['id'] === $serverId : $cand['index'] === $serverIndex) {
                $srv = $cand;
                break;
            }
        }
        if ($srv === null) $this->json(['error' => 'Invalid server'], 400);

        ['type' => $type, 'url' => $url, 'token' => $token] = $srv;

        if ($title !== '' && in_array($type, ['jellyfin', 'emby'], true)) {
            $live = $this->fetchJellyfinSessions($srv);
            if (!$live['ok']) $this->json(['ok' => false, 'error' => $live['error']]);
            $playing = array_column($live['sessions'], 'title', 'session_id')[$sessionId] ?? null;
            if ($playing === null) $this->json(['ok' => true]);
            if ($playing !== $title) $this->json(['ok' => false, 'error' => 'This device is now playing something else']);
        }

        $result = match($type) {
            'plex'             => $this->killPlexSession($url, $token, $sessionKey, $plexUuid, $reason),
            'jellyfin', 'emby' => $this->killJfSession($type, $url, $token, $sessionId, $reason),
            'tofa'             => $this->killTofaSession($url, $token, $sessionId, $reason),
            'silo'             => $this->killSiloSession($url, $token, $sessionId, $reason),
            default            => ['ok' => false, 'error' => 'Unsupported'],
        };
        $this->json($result);
    }

    private function killTofaSession(string $url, string $token, string $sessionId, string $reason): array
    {
        if (!preg_match('#^' . self::TOFA_UUID . '$#iD', $sessionId)) return ['ok' => false, 'error' => 'Invalid Tofa session ID'];
        $url .= self::TOFA_API . self::TOFA_SESSIONS . '/' . $sessionId;
        $body = json_encode(['message' => $reason], JSON_INVALID_UTF8_SUBSTITUTE);
        [, $code, $error] = $this->httpSendJson($url, $body, $this->mediaAuthHeaders('tofa', $token), 'DELETE');
        if ($error !== null) return ['ok' => false, 'error' => $error];
        if ($code >= 200 && $code < 300) return ['ok' => true];
        return ['ok' => false, 'error' => match ($code) {
            403 => 'Use a Tofa API key with permission to stop streams',
            404 => 'The Tofa stream has already ended or cannot be stopped',
            default => "HTTP {$code}",
        }];
    }

    private function killSiloSession(string $url, string $token, string $sessionId, string $reason): array
    {
        if (!preg_match('#^' . self::SILO_SESSION_ID . '$#D', $sessionId)) return ['ok' => false, 'error' => 'Invalid Silo session ID'];
        $url .= self::SILO_API . '/admin/sessions/' . rawurlencode($sessionId) . '/terminate';
        $body = json_encode(['reason' => $reason], JSON_INVALID_UTF8_SUBSTITUTE);
        [, $code, $error] = $this->httpSendJson($url, $body, $this->mediaAuthHeaders('silo', $token));
        if ($error !== null) return ['ok' => false, 'error' => $error];
        if ($code >= 200 && $code < 300) return ['ok' => true];
        return ['ok' => false, 'error' => $this->siloHttpError($code, 'stop')];
    }

    private function killPlexSession(string $url, string $token, string $sessionKey, string $sessionUuid, string $reason): array
    {
        if ($sessionUuid === '' && $sessionKey !== '') {
            [$sb, , $se] = $this->httpGet($url . '/status/sessions', ['X-Plex-Token' => $token, 'Accept' => 'application/json']);
            if (!$se && $sb) {
                $data = @json_decode($sb, true);
                foreach ((array)($data['MediaContainer']['Metadata'] ?? []) as $item) {
                    if ($this->str($item['sessionKey'] ?? '') === $sessionKey) {
                        $sessionUuid = $this->str($item['Session']['id'] ?? '');
                        break;
                    }
                }
            }
        }

        $terminateId = $sessionUuid !== '' ? $sessionUuid : $sessionKey;
        if ($terminateId === '') return ['ok' => false, 'error' => 'No session identifier'];

        $killUrl = $url . '/status/sessions/terminate?' . http_build_query([
            'sessionId' => $terminateId, 'reason' => $reason,
        ]);
        [$body, $httpCode, $err] = $this->httpGet($killUrl, ['X-Plex-Token' => $token, 'Accept' => 'application/json']);

        if ($err !== null) return ['ok' => false, 'error' => $err];
        if ($httpCode >= 200 && $httpCode < 300) return ['ok' => true];
        return ['ok' => false, 'error' => "HTTP {$httpCode}"];
    }

    private function killJfSession(string $type, string $url, string $token, string $sessionId, string $reason): array
    {
        if ($sessionId === '') return ['ok' => false, 'error' => 'No session ID provided'];

        $headers = $this->mediaAuthHeaders($type, $token);

        $stopUrl = $url . '/Sessions/' . rawurlencode($sessionId) . '/Playing/Stop';
        [$body, $httpCode, $err] = $this->httpSendJson($stopUrl, '{}', $headers);
        if ($err !== null) return ['ok' => false, 'error' => $err];
        if ($httpCode >= 200 && $httpCode < 300) return ['ok' => true];

        if ($httpCode === 404) {
            $cmdUrl = $url . '/Sessions/' . rawurlencode($sessionId) . '/Command/Stop';
            [$body, $httpCode, $err] = $this->httpSendJson($cmdUrl, '{}', $headers);
            if ($err !== null) return ['ok' => false, 'error' => $err];
            if ($httpCode >= 200 && $httpCode < 300) return ['ok' => true];
        }

        return ['ok' => false, 'error' => "HTTP {$httpCode}"];
    }

    private function plexHeaders(string $token = ''): array
    {
        $h = [
            'Accept'                   => 'application/json',
            'X-Plex-Product'           => self::PLEX_PRODUCT,
            'X-Plex-Version'           => '1.0',
            'X-Plex-Client-Identifier' => self::PLEX_CLIENT_ID,
            'X-Plex-Platform'          => 'Web',
            'X-Plex-Device-Name'       => 'Stream Viewer',
        ];
        if ($token !== '') $h['X-Plex-Token'] = $token;
        return $h;
    }

    private function replyPlexCreatePin(): void
    {
        $ch = curl_init('https://plex.tv/api/v2/pins');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => 'strong=true',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => $this->buildCurlHeaders($this->plexHeaders()),
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = $this->curlFailure(curl_errno($ch));
        curl_close($ch);

        if ($err !== null) {
            $this->json(['ok' => false, 'error' => 'Could not reach plex.tv: {reason}', 'reason' => $err], 502);
        }

        $data  = @json_decode($body, true);
        $pinId = $this->int($data['id'] ?? 0);
        $pin   = $this->str($data['code'] ?? '');
        if ($pinId <= 0 || $pin === '') {
            $this->json(['ok' => false, 'error' => 'Unexpected response from plex.tv (HTTP {code})', 'code' => $code], 502);
        }

        $forwardUrl = trim((string)($_GET['forward_url'] ?? ''));
        $fwdHost    = (string)(parse_url($forwardUrl, PHP_URL_HOST) ?: '');
        $reqHost    = (string)(parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?: '');
        if (!preg_match('#^https?://#i', $forwardUrl)
            || $reqHost === ''
            || strcasecmp($fwdHost, $reqHost) !== 0) {
            $forwardUrl = 'https://unraid.net/';
        }

        $authUrl = 'https://app.plex.tv/auth/#?'
            . 'clientID='    . rawurlencode(self::PLEX_CLIENT_ID)
            . '&code='       . rawurlencode($pin)
            . '&forwardUrl=' . rawurlencode($forwardUrl)
            . '&context%5Bdevice%5D%5Bproduct%5D=' . rawurlencode(self::PLEX_PRODUCT);

        @mkdir(self::CACHE_DIR, 0700, true);
        @file_put_contents(self::CACHE_DIR . '/plex_pin_' . $pinId, $pin, LOCK_EX);

        $this->json(['ok' => true, 'pin_id' => $pinId, 'auth_url' => $authUrl]);
    }

    private function replyPlexPollPin(): void
    {
        $pinId = (int)($_GET['pin_id'] ?? 0);
        if ($pinId <= 0) $this->json(['ok' => false, 'error' => 'Missing pin_id'], 400);

        $pinCode = trim((string)@file_get_contents(self::CACHE_DIR . '/plex_pin_' . $pinId));
        $pollUrl = 'https://plex.tv/api/v2/pins/' . $pinId;
        if ($pinCode !== '') $pollUrl .= '?code=' . rawurlencode($pinCode);

        [$body, $code, $err] = $this->httpGet($pollUrl, $this->plexHeaders(), true);
        if ($err) $this->json(['ok' => false, 'error' => 'plex.tv poll failed: ' . $err], 502);

        $data = @json_decode($body, true);
        if (!is_array($data)) $this->json(['ok' => false, 'error' => "Bad poll response (HTTP {$code})"], 502);
        $authToken = $this->str($data['authToken'] ?? '');
        if ($authToken === '') $this->json(['ok' => true, 'ready' => false]);

        @unlink(self::CACHE_DIR . '/plex_pin_' . $pinId);
        $servers = $this->plexDiscover($authToken);

        $localContainers = $this->detectLocalPlexContainers();
        if (!empty($localContainers)) {

            $byMid = [];
            foreach ($localContainers as $lc) {
                $mid = (string)($lc['machine_id'] ?? '');
                if ($mid !== '') $byMid[$mid] = $lc;
            }
            if (!empty($byMid)) {
                foreach ($servers as &$srv) {
                    if (empty($srv['owned'])) continue;
                    $mid = (string)($srv['machine_id'] ?? '');
                    if ($mid === '' || !isset($byMid[$mid])) continue;
                    $lc = $byMid[$mid];
                    $injected = [
                        'uri'                => 'http://' . $lc['ip'] . ':' . $lc['port'],
                        'address'            => $lc['ip'],
                        'port'               => $lc['port'],
                        'local'              => true,
                        'relay'              => false,
                        'container_detected' => true,
                    ];
                    array_unshift($srv['connections'], $injected);
                }
                unset($srv);
            }
        }

        $this->json(['ok' => true, 'ready' => true, 'servers' => $servers]);
    }

    private function tryRediscover(array $srv): string
    {
        return match($srv['type']) {
            'plex'             => $this->plexRediscoverUrl($srv),
            'jellyfin', 'emby' => $this->isLocalUrl($srv['url'] ?? '')
                                    ? $this->dockerDiscoverUrl($srv)
                                    : '',
            default            => '',
        };
    }

    private function plexRediscoverUrl(array $srv): string
    {
        $token = $srv['token'] ?? '';
        if ($token === '') return '';

        [$key, $wanted] = $srv['machine'] !== '' ? ['machine_id', $srv['machine']] : ['name', trim($srv['name'])];

        $currentIsLocal = $this->isLocalUrl($srv['url'] ?? '');

        foreach ($this->plexDiscover($token) as $s) {
            if (trim($s[$key]) !== $wanted) continue;

            $conns = array_filter($s['connections'], function($c) use ($currentIsLocal) {
                if ($c['relay']) return false;
                return $currentIsLocal ? $c['local'] : !$c['local'];
            });

            usort($conns, fn($a, $b) => $currentIsLocal
                ? (int)$b['local'] - (int)$a['local']
                : (int)$a['local'] - (int)$b['local']
            );
            foreach ($conns as $conn) {
                if (!empty($conn['uri'])) return rtrim($conn['uri'], '/');
            }
        }
        return '';
    }

    private function plexDiscover(string $accountToken): array
    {
        [$body, , $err] = $this->httpGet(
            'https://plex.tv/api/v2/resources?includeHttps=1&includeRelay=1&includeIPv6=1',
            $this->plexHeaders($accountToken),
            true
        );
        if ($err || !$body) return [];

        $resources = @json_decode($body, true);
        if (!is_array($resources)) return [];

        $servers = [];
        foreach ($resources as $r) {
            $provides = array_map('trim', explode(',', $this->str($r['provides'] ?? '')));
            if (!in_array('server', $provides, true)) continue;

            $conns = [];
            foreach ((array)($r['connections'] ?? []) as $c) {
                $uri = $this->str($c['uri'] ?? '');
                if ($uri === '') continue;
                $apiLocal = (bool)($c['local'] ?? false);

                $uriLocal = $this->isLocalUrl($uri);
                $conns[] = [
                    'uri'     => $uri,
                    'address' => $this->str($c['address'] ?? ''),
                    'port'    => $this->int($c['port']    ?? 0),
                    'local'   => $apiLocal || $uriLocal,
                    'relay'   => (bool)($c['relay']     ?? false),
                ];
            }
            if (!$conns) continue;

            $servers[] = [
                'name'        => $this->str($r['name']             ?? null, 'Plex Server'),
                'owned'       => (bool)($r['owned']                ?? false),
                'accessToken' => $this->str($r['accessToken']      ?? ''),
                'machine_id'  => $this->str($r['clientIdentifier'] ?? ''),
                'connections' => $conns,
            ];
        }
        return $servers;
    }

    private function replyGetDockerStats(): void
    {
        if (function_exists('session_write_close')) @session_write_close();
        $this->securityHeaders();
        $cfg     = $this->loadCfg();
        $servers = $this->getEnabledServers($cfg);
        $stats   = $this->getDockerStats($servers);
        $this->json(['docker_stats' => $stats]);
    }

    private function getDockerStats(array $servers): array
    {
        if (!file_exists(self::DOCKER_SOCKET)) return [];

        $ch = curl_init('http://localhost/containers/json');
        curl_setopt_array($ch, [
            CURLOPT_UNIX_SOCKET_PATH => self::DOCKER_SOCKET,
            CURLOPT_RETURNTRANSFER   => true,
            CURLOPT_TIMEOUT          => 2,
            CURLOPT_CONNECTTIMEOUT   => 1,
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
        $containers = @json_decode($body ?: '', true);
        if (!is_array($containers)) return [];

        $matched = [];

        foreach ($servers as $srv) {
            $srvType = strtolower($srv['type'] ?? '');
            $port    = (int)(parse_url($srv['url'] ?? '', PHP_URL_PORT) ?: 0);
            $best    = null;
            $top     = 0;

            foreach ($containers as $c) {
                $cId = substr($this->str($c['Id'] ?? ''), 0, 12);
                if ($cId === '' || isset($matched[$cId])) continue;

                $image  = strtolower($this->str($c['Image'] ?? ''));
                $names  = array_values(array_filter((array)($c['Names'] ?? []), 'is_string'));
                $label  = $image . ' ' . strtolower(implode(' ', $names));
                $isType = $srvType !== '' && strpos($label, $srvType) !== false;
                $other  = false;
                foreach (self::VALID_TYPES as $t) {
                    if ($t !== $srvType && strpos($label, $t) !== false) $other = true;
                }
                $onPort = false;
                foreach ((array)($c['Ports'] ?? []) as $p) {
                    if ($port > 0 && ($this->int($p['PrivatePort'] ?? 0) === $port || $this->int($p['PublicPort'] ?? 0) === $port)) {
                        $onPort = true;
                        break;
                    }
                }

                $score = $isType ? ($onPort ? 3 : 2) : (($onPort && !$other) ? 1 : 0);
                if ($isType && $srvType === 'silo' && preg_match('#(?:^|/)silo-server(?:[:@]|$)#', $image)) {
                    $score += 2;
                }
                if ($score > $top) {
                    $top  = $score;
                    $best = [$cId, ltrim($names[0] ?? '', '/')];
                }
            }

            if ($best !== null) {
                $matched[$best[0]] = [
                    'name'        => $best[1],
                    'server_name' => $srv['name'],
                    'server_type' => $srvType,
                ];
            }
        }

        if (empty($matched)) return [];

        $mh      = curl_multi_init();
        $handles = [];

        foreach ($matched as $cId => $info) {
            $cId = (string)$cId;
            if (!preg_match('/^[a-f0-9]+$/i', $cId)) continue;
            $ch = curl_init('http://localhost/containers/' . $cId . '/stats?stream=false');
            curl_setopt_array($ch, [
                CURLOPT_UNIX_SOCKET_PATH => self::DOCKER_SOCKET,
                CURLOPT_RETURNTRANSFER   => true,
                CURLOPT_TIMEOUT          => 4,
                CURLOPT_CONNECTTIMEOUT   => 1,
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[] = ['ch' => $ch, 'id' => $cId, 'info' => $info];
        }

        if (empty($handles)) {
            curl_multi_close($mh);
            return [];
        }

        do {
            $status = curl_multi_exec($mh, $active);
            if ($active) curl_multi_select($mh, 0.1);
        } while ($active && $status === CURLM_OK);

        $results = [];
        foreach ($handles as $h) {
            $sBody = curl_multi_getcontent($h['ch']);
            curl_multi_remove_handle($mh, $h['ch']);
            curl_close($h['ch']);
            $st = @json_decode($sBody ?: '', true);
            if (!is_array($st)) continue;

            $cpuDelta = $this->int($st['cpu_stats']['cpu_usage']['total_usage'] ?? 0)
                      - $this->int($st['precpu_stats']['cpu_usage']['total_usage'] ?? 0);
            $sysDelta = $this->int($st['cpu_stats']['system_cpu_usage'] ?? 0)
                      - $this->int($st['precpu_stats']['system_cpu_usage'] ?? 0);
            $cpuPct   = ($sysDelta > 0)
                ? round(($cpuDelta / $sysDelta) * 100, 1)
                : 0.0;

            $stats   = $st['memory_stats']['stats'] ?? [];
            $anon    = $this->int($stats['anon']   ?? 0);
            $kernel  = $this->int($stats['kernel'] ?? 0);
            $sock    = $this->int($stats['sock']   ?? 0);
            $memUsed = $anon + $kernel + $sock;
            $memLimit = $this->int($st['memory_stats']['limit'] ?? 0);

            $results[] = [
                'container'   => $h['info']['name'],
                'server_name' => $h['info']['server_name'],
                'server_type' => $h['info']['server_type'],
                'cpu_pct'     => $cpuPct,
                'mem_used'    => $memUsed,
                'mem_limit'   => $memLimit,
            ];
        }
        curl_multi_close($mh);
        return $results;
    }

    private function dockerDiscoverUrl(array $srv): string
    {
        $currentUrl = $srv['url'] ?? '';
        if (!$this->isLocalUrl($currentUrl)) return '';
        if (!file_exists(self::DOCKER_SOCKET)) return '';

        $port = (int)(parse_url($currentUrl, PHP_URL_PORT) ?: 0);
        $scheme = parse_url($currentUrl, PHP_URL_SCHEME) ?: 'http';
        $type = (string)($srv['type'] ?? '');
        if ($port <= 0 || $type === '') return '';

        $ch = curl_init('http://localhost/containers/json');
        curl_setopt_array($ch, [
            CURLOPT_UNIX_SOCKET_PATH => self::DOCKER_SOCKET,
            CURLOPT_RETURNTRANSFER   => true,
            CURLOPT_TIMEOUT          => 5,
            CURLOPT_CONNECTTIMEOUT   => 3,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code !== 200) return '';
        $containers = @json_decode($body, true);
        if (!is_array($containers)) return '';

        foreach ($containers as $c) {
            $label = $this->str($c['Image'] ?? '') . ' ' . implode(' ', array_filter((array)($c['Names'] ?? []), 'is_string'));
            if (stripos($label, $type) === false) continue;

            $networks = (array)($c['NetworkSettings']['Networks'] ?? []);
            $ports    = (array)($c['Ports'] ?? []);

            $target = 0;
            foreach ($ports as $p) {
                $privPort = $this->int($p['PrivatePort'] ?? 0);
                $pubPort  = $this->int($p['PublicPort']  ?? 0);
                if ($privPort === $port || $pubPort === $port) {
                    $target = $privPort;
                    break;
                }
            }
            if ($target <= 0) continue;

            foreach ($networks as $net) {
                $ip = $this->str($net['IPAddress'] ?? '');
                if ($ip !== '0.0.0.0' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    return $scheme . '://' . $ip . ':' . $target;
                }
            }
        }
        return '';
    }

    private function detectLocalPlexContainers(): array
    {
        $found = [];
        if (!file_exists(self::DOCKER_SOCKET)) return $found;

        $ch = curl_init('http://localhost/containers/json');
        curl_setopt_array($ch, [
            CURLOPT_UNIX_SOCKET_PATH => self::DOCKER_SOCKET,
            CURLOPT_RETURNTRANSFER   => true,
            CURLOPT_TIMEOUT          => 5,
            CURLOPT_CONNECTTIMEOUT   => 3,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code !== 200) return $found;
        $containers = @json_decode($body, true);
        if (!is_array($containers)) return $found;

        foreach ($containers as $c) {

            $names = array_map(fn($n) => ltrim($this->str($n), '/'), (array)($c['Names'] ?? []));
            $image = $this->str($c['Image'] ?? '');

            $nameMatch = false;
            foreach ($names as $n) {
                if (preg_match('/plex/i', $n)) { $nameMatch = true; break; }
            }
            $imageMatch = (bool)preg_match('/plex/i', $image);
            if (!$nameMatch && !$imageMatch) continue;

            $port = 0;
            foreach ((array)($c['Ports'] ?? []) as $p) {
                $privPort = $this->int($p['PrivatePort'] ?? 0);
                $pubPort  = $this->int($p['PublicPort']  ?? 0);
                if ($privPort === 32400 || $pubPort === 32400) {
                    $port = $pubPort > 0 ? $pubPort : $privPort;
                    break;
                }
            }
            if ($port === 0) $port = 32400;

            $networks = (array)($c['NetworkSettings']['Networks'] ?? []);
            foreach ($networks as $net) {
                $ip = $this->str($net['IPAddress'] ?? '');
                if ($ip === '0.0.0.0' || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) continue;

                $machineId = $this->fetchPlexMachineId('http://' . $ip . ':' . $port);
                $found[] = [
                    'ip'         => $ip,
                    'port'       => $port,
                    'name'       => $names[0] ?? '',
                    'machine_id' => $machineId,
                ];
                break;
            }
        }
        return $found;
    }

    private function fetchPlexMachineId(string $baseUrl): string
    {
        $baseUrl = rtrim($baseUrl, '/');
        if ($baseUrl === '') return '';

        $ch = curl_init($baseUrl . '/identity');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code !== 200) return '';

        $j = @json_decode($body, true);
        if (is_array($j)) {
            $id = $j['MediaContainer']['machineIdentifier'] ?? $j['machineIdentifier'] ?? '';
            if (is_string($id) && $id !== '') return $id;
        }

        if (preg_match('/machineIdentifier="([^"]+)"/', (string)$body, $m)) return $m[1];
        return '';
    }

    private function keepMachineId(array $srv): void
    {
        $asked = self::CACHE_DIR . '/machine_' . (int)$srv['id'];
        if ($this->cacheGet($asked, self::IDENTITY_RETRY * 1000) !== null) return;
        $this->cachePut($asked, '1');

        $id = $this->fetchPlexMachineId($srv['url']);
        if (preg_match('/^[A-Za-z0-9-]{1,64}$/D', $id) && $this->updateServer($srv, 'MACHINE', $id)) @unlink($asked);
    }

    private function replyCheckLocalMismatch(): void
    {
        $localContainers = $this->detectLocalPlexContainers();
        if (empty($localContainers)) {
            $this->json(['ok' => true, 'mismatches' => []]);
        }

        $byMid = [];
        foreach ($localContainers as $lc) {
            $mid = (string)($lc['machine_id'] ?? '');
            if ($mid !== '') $byMid[$mid] = $lc;
        }
        if (empty($byMid)) {
            $this->json(['ok' => true, 'mismatches' => []]);
        }

        $cfg = $this->loadCfg();
        $mismatches = [];

        for ($i = 1; $i <= self::MAX_SERVERS; $i++) {
            if (($cfg["SERVER{$i}_ENABLED"] ?? '0') !== '1') continue;
            if (($cfg["SERVER{$i}_TYPE"]    ?? '') !== 'plex') continue;

            $url  = rtrim(trim((string)($cfg["SERVER{$i}_URL"]  ?? '')), '/');
            $name = self::serverName($cfg["SERVER{$i}_NAME"] ?? '', "Server {$i}");
            if ($url === '') continue;
            if ($this->isLocalUrl($url)) continue;

            $remoteMid = $this->fetchPlexMachineId($url);
            if ($remoteMid === '' || !isset($byMid[$remoteMid])) continue;

            $lc = $byMid[$remoteMid];
            $mismatches[] = [
                'index'         => $i,
                'name'          => $name,
                'current_url'   => $url,
                'suggested_url' => 'http://' . $lc['ip'] . ':' . $lc['port'],
            ];
        }

        $this->json(['ok' => true, 'mismatches' => $mismatches]);
    }

    private function replyApplyLocalUrl(): void
    {
        if ((string)($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->json(['error' => 'Method not allowed'], 405);
        }

        $index = (int)($_POST['index'] ?? 0);
        if ($index <= 0 || $index > self::MAX_SERVERS) {
            $this->json(['ok' => false, 'error' => 'Invalid server index'], 400);
        }

        $cfg = $this->loadCfg();
        if (($cfg["SERVER{$index}_TYPE"] ?? '') !== 'plex') {
            $this->json(['ok' => false, 'error' => 'Server is not a Plex server'], 400);
        }

        $localContainers = $this->detectLocalPlexContainers();
        if (empty($localContainers)) {
            $this->json(['ok' => false, 'error' => 'No local Plex container detected'], 404);
        }
        $byMid = [];
        foreach ($localContainers as $lc) {
            $mid = (string)($lc['machine_id'] ?? '');
            if ($mid !== '') $byMid[$mid] = $lc;
        }
        if (empty($byMid)) {
            $this->json(['ok' => false, 'error' => 'Cannot verify local container identity'], 500);
        }

        $currentUrl = rtrim(trim((string)($cfg["SERVER{$index}_URL"] ?? '')), '/');
        if ($currentUrl === '') {
            $this->json(['ok' => false, 'error' => 'Server has no URL configured'], 400);
        }
        $remoteMid = $this->fetchPlexMachineId($currentUrl);
        if ($remoteMid === '' || !isset($byMid[$remoteMid])) {
            $this->json(['ok' => false, 'error' => 'This server is not a local Plex container'], 409);
        }

        $lc     = $byMid[$remoteMid];
        $newUrl = 'http://' . $lc['ip'] . ':' . $lc['port'];
        if (!$this->updateServer(['index' => $index, 'url' => $currentUrl], 'URL', $newUrl)) {
            $this->json(['ok' => false, 'error' => 'Failed to update configuration'], 500);
        }

        $this->resetFailure($index);
        $this->json(['ok' => true, 'new_url' => $newUrl]);
    }

    private function updateServer(array $srv, string $key, string $value): bool
    {
        $raw = @file_get_contents(self::CFG_FILE);
        if ($raw === false) return false;

        $slot = "SERVER{$srv['index']}_";
        $cfg  = @my_parse_ini_string($raw) ?: [];
        if (rtrim(trim((string)($cfg["{$slot}URL"] ?? '')), '/') !== $srv['url']) return false;

        $line = "{$slot}{$key}=\"" . self::iniValue($value) . '"';
        $new  = preg_replace_callback("/^{$slot}{$key}=.*$/m", fn() => $line, $raw, -1, $found);
        return self::writeCfgFile($found ? $new : rtrim($raw) . "\n{$line}\n");
    }

    private function httpGet(string $url, array $headers = [], bool $forceVerify = false, bool $followRedirects = true, int $timeout = self::HTTP_TIMEOUT): array
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)
            || !in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return [null, 0, 'Invalid or disallowed URL'];
        }
        if (!function_exists('curl_init')) return [null, 0, 'cURL not available'];

        $ch = $this->getCurlHandle($url, $headers, $forceVerify || $this->verifySsl, $followRedirects, $timeout);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = $this->curlFailure(curl_errno($ch));
        curl_close($ch);
        return [$body === false ? null : $body, $code, $err];
    }

    private function curlFailure(int $errno): ?string
    {
        return match ($errno) {
            CURLE_OK                   => null,
            CURLE_COULDNT_RESOLVE_HOST => "Couldn't resolve host name",
            CURLE_COULDNT_CONNECT      => "Couldn't connect to server",
            CURLE_OPERATION_TIMEDOUT   => 'Timeout was reached',
            CURLE_SSL_CONNECT_ERROR    => 'SSL connect error',
            CURLE_SSL_CACERT           => 'The SSL certificate was not accepted',
            CURLE_GOT_NOTHING,
            CURLE_SEND_ERROR,
            CURLE_RECV_ERROR           => 'The server closed the connection',
            default                    => ($errno > 0 ? curl_strerror($errno) : null) ?: 'Request failed',
        };
    }

    private function getCurlHandle(string $url, array $headers, bool $verify, bool $followRedirects, int $timeout = self::HTTP_TIMEOUT): \CurlHandle
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min($timeout, self::HTTP_CONNECT_TIMEOUT),
            CURLOPT_FOLLOWLOCATION => $followRedirects,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_SSL_VERIFYPEER => $verify,
            CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
            CURLOPT_HTTPHEADER     => $this->buildCurlHeaders($headers),
        ]);
        return $ch;
    }

    private function httpSendJson(string $url, string $jsonBody, array $headers = [], string $method = 'POST', int $timeout = self::HTTP_TIMEOUT): array
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) return [null, 0, 'Invalid URL'];
        if (!function_exists('curl_init')) return [null, 0, 'cURL not available'];

        $headers['Content-Type'] = 'application/json';
        $verify = $this->verifySsl;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min($timeout, self::HTTP_CONNECT_TIMEOUT),
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_SSL_VERIFYPEER => $verify,
            CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
            CURLOPT_HTTPHEADER     => $this->buildCurlHeaders($headers),
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = $this->curlFailure(curl_errno($ch));
        curl_close($ch);
        return [$body === false ? null : $body, $code, $err];
    }

    private function buildCurlHeaders(array $headers): array
    {
        $out = [];
        foreach ($headers as $k => $v) $out[] = "{$k}: {$v}";
        return $out;
    }

    private function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: same-origin');
        header("Content-Security-Policy: default-src 'none'");
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
    }

    private function json($payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json');
        $this->securityHeaders();
        echo json_encode($payload);
        exit;
    }

    private function rawJson(string $json, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json');
        $this->securityHeaders();
        echo $json;
        exit;
    }

    private function sessionsCacheKey(array $cfg): string
    {
        $parts = [];
        for ($i = 1; $i <= self::MAX_SERVERS; $i++) {
            $parts[] = (string)($cfg["SERVER{$i}_ENABLED"] ?? '0');
            $parts[] = (string)($cfg["SERVER{$i}_URL"]     ?? '');
            $parts[] = (string)($cfg["SERVER{$i}_TOKEN"]   ?? '');
        }
        return hash('sha256', implode('|', $parts));
    }

    private function cacheGet(string $path, int $maxAgeMs): ?string
    {
        $st = @stat($path);
        if (!is_array($st) || !isset($st['mtime'])) return null;
        if ((int)round((microtime(true) - (float)$st['mtime']) * 1000) > $maxAgeMs) return null;
        $data = @file_get_contents($path);
        return ($data === false || $data === '') ? null : $data;
    }

    private function cachePut(string $path, string $json): void
    {
        if (!is_dir(self::CACHE_DIR)) @mkdir(self::CACHE_DIR, 0700, true);
        $tmp = $path . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $json, LOCK_EX) !== false) {
            @rename($tmp, $path);
        } else {
            @unlink($tmp);
        }

        if (mt_rand(1, 100) !== 1) return;
        $files = @glob(self::CACHE_DIR . '/sess_*.json');
        if (!is_array($files)) return;
        $now = time();
        foreach ($files as $f) {
            $st = @stat($f);
            if (is_array($st) && isset($st['mtime']) && ($now - (int)$st['mtime']) > 30) @unlink($f);
        }
    }

    private function str($v, string $default = ''): string
    {
        return (is_string($v) || is_int($v) || is_float($v)) ? (string)$v : $default;
    }

    private function int($v): int
    {
        return (is_numeric($v) && abs((float)$v) < PHP_INT_MAX) ? (int)$v : 0;
    }

    private function float($v): float
    {
        return (is_numeric($v) && is_finite((float)$v)) ? (float)$v : 0.0;
    }

    private function sanitizeStr(string $s): string
    {
        return trim($s);
    }
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    (new StreamViewerEndpoint())->run();
}
