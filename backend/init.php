<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function estInscrit($pdo, $user_id, $id_formation, $id_session) {
    $stmt = $pdo->prepare("SELECT * FROM inscriptionns WHERE id_user=? AND id_formation=? AND id_session=?");
    $stmt->execute([$user_id, $id_formation, $id_session]);
    return $stmt->rowCount() > 0;
}

function placesDisponibles($pdo, $id_session) {
    $stmt = $pdo->prepare("SELECT places_restantes FROM session_formation WHERE id_session=?");
    $stmt->execute([$id_session]);
    return (int)$stmt->fetchColumn();
}

function nbInscriptions($pdo, $id_session) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM inscription WHERE id_session = ?");
    $stmt->execute([$id_session]);
    return (int)$stmt->fetchColumn();
}

?>