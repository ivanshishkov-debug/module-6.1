<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../includes/db.php';

$taal = $_GET['taal'] ?? 'nl';
if (!preg_match('/^[a-z]{2}$/', $taal)) { $taal = 'nl'; }

$punten = [];
$result = $db->query(
    "SELECT id, titel_key, tekst_key, tijd_in_film, positie_x, positie_y
     FROM punten WHERE actief = 1 ORDER BY tijd_in_film"
);
while ($punt = $result->fetch_assoc()) {
    $punten[] = $punt;
}

$teksten = [];
$stmt = $db->prepare("SELECT sleutel, inhoud FROM teksten WHERE taal = ?");
$stmt->bind_param('s', $taal);
$stmt->execute();
$result = $stmt->get_result();
while ($tekst = $result->fetch_assoc()) {
    $teksten[$tekst['sleutel']] = $tekst['inhoud'];
}

$instellingen = [];
$result = $db->query("SELECT sleutel, waarde FROM instellingen");
while ($instelling = $result->fetch_assoc()) {
    $instellingen[$instelling['sleutel']] = $instelling['waarde'];
}

$instellingen['video_bestand'] = get_theme_file_uri('assets/video/oudegracht.mp4');

echo json_encode([
    'punten' => $punten,
    'teksten' => $teksten,
    'instellingen' => $instellingen,
], JSON_UNESCAPED_UNICODE);
