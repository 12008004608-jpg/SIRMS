<?php
// includes/db_functions.php

function find_student_by_id(PDO $pdo, $studentId)
{
    if ($studentId === null) {
        return false;
    }
    $sql  = 'SELECT * FROM students WHERE student_id = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $studentId, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function get_student_corrections(PDO $pdo, int $studentId): array
{
    $sql = 'SELECT * FROM corrections
            WHERE student_id = :sid
            ORDER BY created_at DESC, correction_id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':sid', $studentId, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function find_student_by_number(PDO $pdo, string $studentNumber)
{
    $stmt = $pdo->prepare('SELECT * FROM students WHERE student_number = :number');
    $stmt->bindValue(':number', $studentNumber);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
