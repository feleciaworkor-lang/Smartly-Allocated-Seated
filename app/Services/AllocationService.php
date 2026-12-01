<?php

namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

final class AllocationService
{
    public function allocate(int $examSessionId, int $startedBy): array
    {
        $db = Database::connection();
        $db->beginTransaction();

        try {
            $guard = $db->prepare("SELECT id FROM allocation_runs WHERE exam_session_id = :id AND status = 'running' LIMIT 1 FOR UPDATE");
            $guard->execute(['id' => $examSessionId]);
            if ($guard->fetch()) {
                throw new RuntimeException('This examination already has an allocation run in progress.');
            }

            $version = $this->createVersion($db, $examSessionId, $startedBy);
            $run = $db->prepare("INSERT INTO allocation_runs (exam_session_id,allocation_version_id,status,started_by) VALUES (:exam,:version,'running',:user)");
            $run->execute(['exam' => $examSessionId, 'version' => $version, 'user' => $startedBy]);
            $runId = (int) $db->lastInsertId();

            $registered = $db->prepare("SELECT er.student_id, s.special_seating_required, c.id AS class_id
                FROM exam_registrations er
                JOIN students s ON s.id = er.student_id
                JOIN exam_sessions es ON es.id = er.exam_session_id
                JOIN classes c ON c.id = es.class_id
                WHERE er.exam_session_id = :exam AND er.status = 'eligible'
                ORDER BY s.special_seating_required DESC, s.id ASC");
            $registered->execute(['exam' => $examSessionId]);
            $students = $registered->fetchAll();

            $halls = $db->query("SELECT h.* FROM halls h WHERE h.is_active = 1 AND h.usable_capacity > 0
                ORDER BY h.usable_capacity ASC, h.id ASC")->fetchAll();

            $seats = [];
            foreach ($halls as $hall) {
                $seatQuery = $db->prepare("SELECT * FROM seats WHERE hall_id = :hall AND status = 'available'
                    ORDER BY row_number ASC, column_number ASC");
                $seatQuery->execute(['hall' => $hall['id']]);
                $available = $seatQuery->fetchAll();
                if (count($available) > 0) {
                    $seats[(int) $hall['id']] = $available;
                }
            }

            $totalSeats = array_sum(array_map('count', $seats));
            $warnings = [];
            if ($totalSeats < count($students)) {
                throw new RuntimeException('Not enough usable seats: ' . count($students) . ' candidates require seats, but only ' . $totalSeats . ' are available.');
            }

            $db->prepare("UPDATE seat_allocations SET is_active = 0 WHERE exam_session_id = :exam")
                ->execute(['exam' => $examSessionId]);

            $assigned = 0;
            $specialAssigned = 0;
            $adjacentPairs = 0;

            foreach ($students as $student) {
                $selectedHall = null;
                $selectedSeat = null;

                $preferredParity = $assigned % 2;
                foreach ($halls as $hall) {
                    $hallId = (int) $hall['id'];
                    if (empty($seats[$hallId])) {
                        continue;
                    }
                    foreach ($seats[$hallId] as $index => $seat) {
                        if ((int) $student['special_seating_required'] === 1 && (int) $seat['is_accessible'] !== 1) {
                            continue;
                        }
                        if (((int) $seat['row_number'] + (int) $seat['column_number']) % 2 !== $preferredParity) {
                            continue;
                        }
                        $selectedHall = $hallId;
                        $selectedSeat = $seat;
                        unset($seats[$hallId][$index]);
                        break 2;
                    }
                }

                if ($selectedSeat === null) {
                    foreach ($halls as $hall) {
                        $hallId = (int) $hall['id'];
                        foreach ($seats[$hallId] ?? [] as $index => $seat) {
                            if ((int) $student['special_seating_required'] === 1 && (int) $seat['is_accessible'] !== 1) {
                                continue;
                            }
                            $selectedHall = $hallId;
                            $selectedSeat = $seat;
                            unset($seats[$hallId][$index]);
                            break 2;
                        }
                    }
                }

                if ($selectedSeat === null) {
                    throw new RuntimeException('Could not allocate a compliant seat for student ID ' . $student['student_id'] . '.');
                }

                $insert = $db->prepare("INSERT INTO seat_allocations
                    (exam_session_id,student_id,seat_id,allocation_version_id,is_active)
                    VALUES (:exam,:student,:seat,:version,1)");
                $insert->execute([
                    'exam' => $examSessionId,
                    'student' => $student['student_id'],
                    'seat' => $selectedSeat['id'],
                    'version' => $version,
                ]);

                $hallInsert = $db->prepare("INSERT IGNORE INTO hall_allocations
                    (exam_session_id,hall_id,allocation_version_id) VALUES (:exam,:hall,:version)");
                $hallInsert->execute(['exam' => $examSessionId, 'hall' => $selectedHall, 'version' => $version]);

                $assigned++;
                if ((int) $student['special_seating_required'] === 1) {
                    $specialAssigned++;
                }
            }

            $usedHallIds = $db->prepare("SELECT hall_id FROM hall_allocations WHERE exam_session_id = :exam");
            $usedHallIds->execute(['exam' => $examSessionId]);
            $invigilatorWarnings = $this->allocateInvigilators($db, $examSessionId, $version, $usedHallIds->fetchAll(PDO::FETCH_COLUMN));
            $warnings = array_merge($warnings, $invigilatorWarnings);

            $db->prepare("UPDATE allocation_runs SET status='succeeded',warnings_json=:warnings,completed_at=CURRENT_TIMESTAMP WHERE id=:id")
                ->execute(['warnings' => json_encode($warnings, JSON_UNESCAPED_SLASHES), 'id' => $runId]);

            $db->prepare("INSERT INTO audit_logs (user_id,title,action,entity_type,entity_id,details_json)
                VALUES (:user,'Allocation completed','allocate','exam_session',:exam,:details)")
                ->execute([
                    'user' => $startedBy,
                    'exam' => $examSessionId,
                    'details' => json_encode(['version' => $version, 'allocated' => $assigned]),
                ]);

            $db->commit();
            return [
                'version' => $version,
                'allocated' => $assigned,
                'special_assigned' => $specialAssigned,
                'adjacent_pairs' => $adjacentPairs,
                'warnings' => $warnings,
            ];
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    private function createVersion(PDO $db, int $examSessionId, int $userId): int
    {
        $db->prepare("UPDATE allocation_versions SET status='superseded' WHERE exam_session_id=:exam AND status='draft'")
            ->execute(['exam' => $examSessionId]);
        $next = $db->prepare("SELECT COALESCE(MAX(version_number),0)+1 FROM allocation_versions WHERE exam_session_id=:exam");
        $next->execute(['exam' => $examSessionId]);
        $versionNumber = (int) $next->fetchColumn();

        $insert = $db->prepare("INSERT INTO allocation_versions (exam_session_id,version_number,status,created_by)
            VALUES (:exam,:number,'draft',:user)");
        $insert->execute(['exam' => $examSessionId, 'number' => $versionNumber, 'user' => $userId]);
        return (int) $db->lastInsertId();
    }

    private function allocateInvigilators(PDO $db, int $examSessionId, int $version, array $hallIds): array
    {
        $db->prepare("DELETE FROM invigilation_duties WHERE exam_session_id=:exam")
            ->execute(['exam' => $examSessionId]);
        $staff = $db->query("SELECT s.id,s.name,COUNT(d.id) AS workload
            FROM staff s LEFT JOIN invigilation_duties d ON d.staff_id=s.id
            WHERE s.is_active=1 GROUP BY s.id,s.name ORDER BY workload ASC,s.id ASC")->fetchAll();

        $warnings = [];
        $staffIndex = 0;
        foreach ($hallIds as $hallId) {
            $countQuery = $db->prepare("SELECT COUNT(*) FROM seat_allocations sa JOIN seats se ON se.id=sa.seat_id
                WHERE sa.exam_session_id=:exam AND se.hall_id=:hall AND sa.is_active=1");
            $countQuery->execute(['exam' => $examSessionId, 'hall' => $hallId]);
            $candidateCount = (int) $countQuery->fetchColumn();
            $required = max(1, (int) ceil($candidateCount / 40));

            $assignedForHall = 0;
            for ($offset = 0; $offset < count($staff) && $assignedForHall < $required; $offset++) {
                $member = $staff[($staffIndex + $offset) % count($staff)];
                $insert = $db->prepare("INSERT IGNORE INTO invigilation_duties
                    (exam_session_id,hall_id,staff_id,allocation_version_id,status)
                    VALUES (:exam,:hall,:staff,:version,'assigned')");
                $insert->execute(['exam' => $examSessionId, 'hall' => $hallId, 'staff' => $member['id'], 'version' => $version]);
                if ($insert->rowCount() > 0) {
                    $assignedForHall++;
                }
            }
            $staffIndex = ($staffIndex + $assignedForHall) % max(1, count($staff));

            if ($assignedForHall < $required) {
                $warnings[] = 'Hall ' . $hallId . ' requires ' . $required . ' invigilators; only ' . $assignedForHall . ' could be assigned.';
            }
        }
        return $warnings;
    }
}
