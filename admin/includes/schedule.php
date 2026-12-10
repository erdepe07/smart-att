<?php
// Helper modul Jam Kerja. Tidak mengubah tabel milik aplikasi mobile:
// hanya menambah dua tabel baru (work_schedules, employee_work_schedules).

function schedule_schema_sql(): string {
    return <<<'SQL'
CREATE TABLE IF NOT EXISTS work_schedules (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  schedule_code VARCHAR(30) NOT NULL,
  schedule_name VARCHAR(100) NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  break_start TIME NULL DEFAULT NULL,
  break_end TIME NULL DEFAULT NULL,
  late_tolerance_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  work_days VARCHAR(20) NOT NULL DEFAULT '1,2,3,4,5',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_schedule_code (schedule_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS employee_work_schedules (
  employee_id BIGINT UNSIGNED NOT NULL,
  schedule_id BIGINT UNSIGNED NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (employee_id),
  KEY idx_schedule (schedule_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;
}

function table_exists($c, string $table): bool {
    $r = db_val($c,
        "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
        's', [$table]);
    return (int)$r > 0;
}

function schedule_tables_ready($c): bool {
    return table_exists($c, 'work_schedules') && table_exists($c, 'employee_work_schedules');
}

// Buat kedua tabel (idempotent) dan isi shift bawaan bila masih kosong
function schedule_install(mysqli $c): void {
    foreach (array_filter(array_map('trim', explode(';', schedule_schema_sql()))) as $stmt) {
        $c->query($stmt);
    }
    if ((int)db_val($c, "SELECT COUNT(*) FROM work_schedules") === 0) {
        db_exec($c,
            "INSERT INTO work_schedules (schedule_code, schedule_name, start_time, end_time, break_start, break_end, late_tolerance_minutes, work_days, is_default, is_active)
             VALUES ('REGULER', 'Jam kerja reguler', '08:00:00', '17:00:00', '12:00:00', '13:00:00', 15, '1,2,3,4,5', 1, 1)");
    }
}

function day_names(): array {
    return [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
}

// "1,2,3" -> [1,2,3] (hanya 1..7, unik, terurut)
function parse_days(?string $s): array {
    $out = [];
    foreach (explode(',', (string)$s) as $d) {
        $d = (int)trim($d);
        if ($d >= 1 && $d <= 7) $out[$d] = $d;
    }
    ksort($out);
    return array_values($out);
}

function days_label(?string $s): string {
    $d = parse_days($s);
    if (!$d) return '-';
    if ($d === [1, 2, 3, 4, 5]) return 'Sen - Jum';
    if ($d === [1, 2, 3, 4, 5, 6]) return 'Sen - Sab';
    if (count($d) === 7) return 'Setiap hari';
    $n = day_names();
    return implode(', ', array_map(function ($x) use ($n) { return $n[$x]; }, $d));
}

// "08:00" / "08:00:00" -> "08:00:00"; selain itu null
function norm_time($v): ?string {
    $v = trim((string)$v);
    if ($v === '') return null;
    if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $v, $m)) {
        return $m[1] . ':' . $m[2] . ':' . ($m[3] ?? '00');
    }
    return null;
}

function hm($t): string {
    return $t === null || $t === '' ? '-' : substr((string)$t, 0, 5);
}

// Durasi kerja bersih (menit) = (selesai - mulai) - istirahat; mendukung shift lewat tengah malam
function work_minutes(string $start, string $end, ?string $bs, ?string $be): int {
    $to = function ($t) { [$h, $m] = array_map('intval', explode(':', substr($t, 0, 5))); return $h * 60 + $m; };
    $s = $to($start);
    $e = $to($end);
    $total = $e > $s ? $e - $s : (1440 - $s) + $e;
    if ($bs && $be) {
        $b = $to($be) - $to($bs);
        if ($b < 0) $b += 1440;
        $total -= $b;
    }
    return max(0, $total);
}

function dur_label(int $min): string {
    $h = intdiv($min, 60);
    $m = $min % 60;
    return $h . ' jam' . ($m ? ' ' . $m . ' mnt' : '');
}
