<?php

function ensureMockTable(mysqli $conn): void {
    $sql = "CREATE TABLE IF NOT EXISTS `mock_interviews` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `user_id` int(11) NOT NULL,
      `route_id` int(11) NOT NULL,
      `experience_level_id` int(11) NOT NULL,
      `theory_questions_json` longtext NOT NULL,
      `theory_answers_json` text DEFAULT NULL,
      `theory_correct` int(11) NOT NULL DEFAULT 0,
      `theory_total` int(11) NOT NULL DEFAULT 5,
      `coding_task_id` int(11) DEFAULT NULL,
      `coding_lang` varchar(20) DEFAULT NULL,
      `coding_code` text DEFAULT NULL,
      `coding_status` varchar(50) NOT NULL DEFAULT 'Pending',
      `coding_passed` int(11) NOT NULL DEFAULT 0,
      `coding_total` int(11) NOT NULL DEFAULT 0,
      `coding_attempts` tinyint(4) NOT NULL DEFAULT 0,
      `review_task_id` int(11) DEFAULT NULL,
      `review_accuracy` int(11) DEFAULT NULL,
      `review_mistakes` int(11) NOT NULL DEFAULT 0,
      `current_stage` tinyint(4) NOT NULL DEFAULT 1,
      `total_score` int(11) NOT NULL DEFAULT 0,
      `status` enum('in_progress','completed') NOT NULL DEFAULT 'in_progress',
      `duration_sec` int(11) NOT NULL DEFAULT 0,
      `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
      `completed_at` timestamp NULL DEFAULT NULL,
      PRIMARY KEY (`id`),
      KEY `idx_mock_user` (`user_id`, `status`),
      CONSTRAINT `fk_mock_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
      CONSTRAINT `fk_mock_route` FOREIGN KEY (`route_id`) REFERENCES `routes` (`id`) ON DELETE CASCADE,
      CONSTRAINT `fk_mock_level` FOREIGN KEY (`experience_level_id`) REFERENCES `experience_levels` (`id`) ON DELETE CASCADE,
      CONSTRAINT `fk_mock_coding` FOREIGN KEY (`coding_task_id`) REFERENCES `coding_tasks` (`id`) ON DELETE SET NULL,
      CONSTRAINT `fk_mock_review` FOREIGN KEY (`review_task_id`) REFERENCES `review_tasks` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    mysqli_query($conn, $sql);

    $chkCol = mysqli_query($conn, "SHOW COLUMNS FROM `mock_interviews` LIKE 'coding_attempts'");
    if ($chkCol && mysqli_num_rows($chkCol) === 0) {
        mysqli_query($conn, "ALTER TABLE `mock_interviews` ADD COLUMN `coding_attempts` tinyint(4) NOT NULL DEFAULT 0 AFTER `coding_total`");
    }
}

function calculateMockTotalScore(array $mock): int {
    $theoryTotal = max(1, intval($mock['theory_total']));
    $theoryCorrect = max(0, intval($mock['theory_correct']));
    $theoryPts = ($theoryCorrect / $theoryTotal) * 40.0;

    $codingPts = 0.0;
    $cStatus = $mock['coding_status'] ?? 'Pending';
    $cPassed = intval($mock['coding_passed'] ?? 0);
    $cTotal = intval($mock['coding_total'] ?? 0);
    if ($cStatus === 'Accepted') {
        $codingPts = 35.0;
    } elseif ($cStatus !== 'Skipped' && $cTotal > 0 && $cPassed > 0) {
        $codingPts = ($cPassed / $cTotal) * 20.0;
    }

    $reviewPts = 0.0;
    if ($mock['review_accuracy'] !== null) {
        $acc = max(0, min(100, intval($mock['review_accuracy'])));
        $reviewPts = ($acc / 100.0) * 25.0;
    }

    return max(0, min(100, intval(round($theoryPts + $codingPts + $reviewPts))));
}

function formatMockCodingStatus(string $status): string {
    if ($status === 'Skipped') return 'Пропущен';
    if ($status === 'Pending') return 'Ожидает';
    return $status;
}