<?php
/**
 * Migration: Ensure all 25 Sri Lankan districts have cities and courier zone mappings.
 * Safe to run multiple times (idempotent).
 */

require_once __DIR__ . '/../config/db.php';

try {
    $pdo->beginTransaction();

    // 1. All 25 Sri Lankan Districts
    $districts = [
        'Colombo', 'Gampaha', 'Kalutara', 'Kandy', 'Matale',
        'Nuwara Eliya', 'Galle', 'Matara', 'Hambantota', 'Jaffna',
        'Kilinochchi', 'Mannar', 'Vavuniya', 'Mullaitivu', 'Batticaloa',
        'Ampara', 'Trincomalee', 'Kurunegala', 'Puttalam', 'Anuradhapura',
        'Polonnaruwa', 'Badulla', 'Monaragala', 'Ratnapura', 'Kegalle',
    ];

    $districtIds = [];
    $findDist = $pdo->prepare('SELECT id FROM districts WHERE name = ? LIMIT 1');
    $insDist  = $pdo->prepare('INSERT INTO districts (name) VALUES (?)');
    foreach ($districts as $dName) {
        $findDist->execute([$dName]);
        $row = $findDist->fetch();
        if ($row) {
            $districtIds[$dName] = (int) $row['id'];
        } else {
            $insDist->execute([$dName]);
            $districtIds[$dName] = (int) $pdo->lastInsertId();
        }
    }

    // 2. Comprehensive Cities across all 25 Districts (with Zone tier: 1=Colombo/Suburbs, 2=Major, 3=Outstation)
    $citiesData = [
        // Colombo
        ['Colombo', 'Colombo 01 - Fort', '00100', 1],
        ['Colombo', 'Colombo 03 - Kollupitiya', '00300', 1],
        ['Colombo', 'Colombo 05 - Havelock Town', '00500', 1],
        ['Colombo', 'Dehiwala', '10350', 1],
        ['Colombo', 'Nugegoda', '10250', 1],
        ['Colombo', 'Maharagama', '10280', 1],
        ['Colombo', 'Kottawa', '10230', 1],
        ['Colombo', 'Moratuwa', '10400', 1],
        ['Colombo', 'Homagama', '10200', 1],
        ['Colombo', 'Malabe', '10115', 1],
        ['Colombo', 'Piliyandala', '10300', 1],
        // Gampaha
        ['Gampaha', 'Negombo', '11500', 2],
        ['Gampaha', 'Gampaha', '11000', 2],
        ['Gampaha', 'Kadawatha', '11850', 1],
        ['Gampaha', 'Kelaniya', '11600', 1],
        ['Gampaha', 'Ja-Ela', '11350', 1],
        ['Gampaha', 'Wattala', '11300', 1],
        ['Gampaha', 'Kiribathgoda', '11600', 1],
        ['Gampaha', 'Minuwangoda', '11550', 2],
        // Kalutara
        ['Kalutara', 'Panadura', '12500', 2],
        ['Kalutara', 'Kalutara', '12000', 2],
        ['Kalutara', 'Horana', '12400', 2],
        ['Kalutara', 'Beruwala', '12070', 2],
        ['Kalutara', 'Matugama', '12100', 3],
        // Kandy
        ['Kandy', 'Kandy', '20000', 2],
        ['Kandy', 'Peradeniya', '20400', 2],
        ['Kandy', 'Katugastota', '20800', 2],
        ['Kandy', 'Gampola', '20500', 2],
        // Matale
        ['Matale', 'Matale', '21000', 2],
        ['Matale', 'Dambulla', '21100', 2],
        // Nuwara Eliya
        ['Nuwara Eliya', 'Nuwara Eliya', '22200', 3],
        ['Nuwara Eliya', 'Hatton', '22000', 3],
        // Galle
        ['Galle', 'Galle', '80000', 2],
        ['Galle', 'Ambalangoda', '80300', 2],
        ['Galle', 'Hikkaduwa', '80240', 2],
        // Matara
        ['Matara', 'Matara', '81000', 3],
        ['Matara', 'Weligama', '81700', 3],
        ['Matara', 'Akuressa', '81400', 3],
        // Hambantota
        ['Hambantota', 'Hambantota', '82000', 3],
        ['Hambantota', 'Tangalle', '82200', 3],
        ['Hambantota', 'Tissamaharama', '82600', 3],
        // Jaffna
        ['Jaffna', 'Jaffna', '40000', 3],
        ['Jaffna', 'Chavakachcheri', '40100', 3],
        // Kilinochchi
        ['Kilinochchi', 'Kilinochchi', '44000', 3],
        // Mannar
        ['Mannar', 'Mannar', '41000', 3],
        // Vavuniya
        ['Vavuniya', 'Vavuniya', '43000', 3],
        // Mullaitivu
        ['Mullaitivu', 'Mullaitivu', '42000', 3],
        // Batticaloa
        ['Batticaloa', 'Batticaloa', '30000', 3],
        ['Batticaloa', 'Kattankudy', '30100', 3],
        // Ampara
        ['Ampara', 'Ampara', '32000', 3],
        ['Ampara', 'Kalmunai', '32300', 3],
        ['Ampara', 'Akkaraipattu', '32400', 3],
        // Trincomalee
        ['Trincomalee', 'Trincomalee', '31000', 3],
        ['Trincomalee', 'Kinniya', '31100', 3],
        // Kurunegala
        ['Kurunegala', 'Kurunegala', '60000', 2],
        ['Kurunegala', 'Kuliyapitiya', '60200', 2],
        ['Kurunegala', 'Narammala', '60100', 2],
        // Puttalam
        ['Puttalam', 'Puttalam', '61300', 3],
        ['Puttalam', 'Chilaw', '61000', 2],
        ['Puttalam', 'Wennappuwa', '61170', 2],
        // Anuradhapura
        ['Anuradhapura', 'Anuradhapura', '50000', 3],
        ['Anuradhapura', 'Kekirawa', '50100', 3],
        // Polonnaruwa
        ['Polonnaruwa', 'Polonnaruwa', '51000', 3],
        ['Polonnaruwa', 'Kaduruwela', '51000', 3],
        // Badulla
        ['Badulla', 'Badulla', '90000', 3],
        ['Badulla', 'Bandarawela', '90100', 3],
        ['Badulla', 'Welimada', '90200', 3],
        // Monaragala
        ['Monaragala', 'Monaragala', '91000', 3],
        ['Monaragala', 'Wellawaya', '91200', 3],
        // Ratnapura
        ['Ratnapura', 'Ratnapura', '70000', 3],
        ['Ratnapura', 'Embilipitiya', '70200', 3],
        ['Ratnapura', 'Balangoda', '70100', 3],
        // Kegalle
        ['Kegalle', 'Kegalle', '71000', 2],
        ['Kegalle', 'Mawanella', '71500', 2],
        ['Kegalle', 'Warakapola', '71600', 2],
    ];

    $findCity = $pdo->prepare('SELECT id FROM cities WHERE district_id = ? AND name = ? LIMIT 1');
    $insCity  = $pdo->prepare('INSERT INTO cities (district_id, name, postal_code) VALUES (?, ?, ?)');

    $cityTierById = [];
    $addedCities  = 0;

    foreach ($citiesData as [$districtName, $cityName, $postal, $tier]) {
        $distId = $districtIds[$districtName];
        $findCity->execute([$distId, $cityName]);
        $row = $findCity->fetch();
        if ($row) {
            $cityId = (int) $row['id'];
        } else {
            $insCity->execute([$distId, $cityName, $postal]);
            $cityId = (int) $pdo->lastInsertId();
            $addedCities++;
        }
        $cityTierById[$cityId] = $tier;
    }

    // 3. Map every city to zones for every active courier
    $couriers = $pdo->query('SELECT id FROM couriers')->fetchAll(PDO::FETCH_COLUMN);
    $zoneStmt = $pdo->prepare('SELECT id, zone_name FROM courier_zones WHERE courier_id = ?');
    $chkMap   = $pdo->prepare('SELECT COUNT(*) FROM city_zone_map WHERE courier_id = ? AND city_id = ?');
    $insMap   = $pdo->prepare('INSERT INTO city_zone_map (courier_id, city_id, zone_id) VALUES (?, ?, ?)');

    $mappedCount = 0;
    foreach ($couriers as $courierId) {
        $zoneStmt->execute([$courierId]);
        $zones = $zoneStmt->fetchAll();
        $tierZoneMap = [];
        foreach ($zones as $z) {
            if (strpos($z['zone_name'], 'Zone 1') !== false) $tierZoneMap[1] = (int) $z['id'];
            elseif (strpos($z['zone_name'], 'Zone 2') !== false) $tierZoneMap[2] = (int) $z['id'];
            elseif (strpos($z['zone_name'], 'Zone 3') !== false) $tierZoneMap[3] = (int) $z['id'];
        }
        if (empty($tierZoneMap)) continue;

        foreach ($cityTierById as $cityId => $tier) {
            $chkMap->execute([$courierId, $cityId]);
            if ((int) $chkMap->fetchColumn() === 0 && isset($tierZoneMap[$tier])) {
                $insMap->execute([$courierId, $cityId, $tierZoneMap[$tier]]);
                $mappedCount++;
            }
        }
    }

    $pdo->commit();

    echo json_encode([
        'status'          => 'success',
        'total_districts' => count($districtIds),
        'added_cities'    => $addedCities,
        'total_cities'    => (int) $pdo->query('SELECT COUNT(*) FROM cities')->fetchColumn(),
        'mapped_zones'    => $mappedCount,
    ], JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => $e->getMessage()], JSON_PRETTY_PRINT) . PHP_EOL;
    exit(1);
}
