<?php
/*
============================================
DOKO INA MAFITA
Public statistics for the home page (numbers only, no personal data).

members  = registered members
messages = messages sent to the Chairman (suggestions + complaints)
replies  = messages the Chairman has answered
============================================
*/
function getPublicStats($conn): array
{
    $stats = ['members' => 0, 'messages' => 0, 'replies' => 0];

    try {
        $queries = [
            'members'  => "SELECT COUNT(*) AS c FROM users WHERE role = 'member'",
            'messages' => "SELECT COUNT(*) AS c FROM messages",
            'replies'  => "SELECT COUNT(*) AS c FROM messages WHERE reply IS NOT NULL AND reply <> ''",
        ];
        foreach ($queries as $key => $sql) {
            $res = $conn->query($sql);
            if ($res) {
                $row = $res->fetch_assoc();
                $stats[$key] = (int) ($row['c'] ?? 0);
            }
        }
    } catch (Throwable $e) {
        error_log('[Doko Ina Mafita] Stats failed: ' . $e->getMessage());
    }

    return $stats;
}