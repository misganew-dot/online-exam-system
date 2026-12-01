<?php
declare(strict_types=1);

function ensureRegistrationSettingsTable(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS registration_settings (
            id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            is_open TINYINT(1) NOT NULL DEFAULT 1,
            start_at DATETIME NULL DEFAULT NULL,
            end_at DATETIME NULL DEFAULT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )'
    );

    $pdo->exec(
        'INSERT IGNORE INTO registration_settings (id, is_open, start_at, end_at)
         VALUES (1, 1, NULL, NULL)'
    );
}

function getRegistrationSettings(PDO $pdo): array
{
    ensureRegistrationSettingsTable($pdo);

    $stmt = $pdo->query('SELECT is_open, start_at, end_at FROM registration_settings WHERE id = 1 LIMIT 1');
    $row = $stmt ? $stmt->fetch() : false;

    if (!$row) {
        return [
            'is_open' => 1,
            'start_at' => null,
            'end_at' => null,
        ];
    }

    return [
        'is_open' => (int) $row['is_open'],
        'start_at' => $row['start_at'],
        'end_at' => $row['end_at'],
    ];
}

function isStudentRegistrationOpen(PDO $pdo, ?string &$reason = null): bool
{
    $settings = getRegistrationSettings($pdo);

    if ((int) $settings['is_open'] !== 1) {
        $reason = 'Student registration is currently closed by the administrator.';
        return false;
    }

    $now = new DateTimeImmutable('now');

    if (!empty($settings['start_at'])) {
        $start = new DateTimeImmutable((string) $settings['start_at']);
        if ($now < $start) {
            $reason = 'Student registration opens on ' . $start->format('M d, Y h:i A') . '.';
            return false;
        }
    }

    if (!empty($settings['end_at'])) {
        $end = new DateTimeImmutable((string) $settings['end_at']);
        if ($now > $end) {
            $reason = 'Student registration closed on ' . $end->format('M d, Y h:i A') . '.';
            return false;
        }
    }

    $reason = null;
    return true;
}
