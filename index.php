<?php
require_once 'inc/config.php';
require_once 'inc/functions.php';

if (!empty($_GET)) {
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'), true, 301);
    exit;
}

// 1. INIT
$ctx = get_ctx();
$ip  = (in_array($_SERVER['REMOTE_ADDR'], ['::1', '127.0.0.1'])) ? '8.8.8.8' : $_SERVER['REMOTE_ADDR'];

// 2. GEOLOCATION
$loc_json = fetch(sprintf(CONF['urls']['geo'] . '&fields=status,city,lat,lon,zip,region', $ip), $ctx);
$loc = $loc_json ? json_decode($loc_json, true) : null;
$lat  = $loc['lat']  ?? CONF['lat'];
$lon  = $loc['lon']  ?? CONF['lon'];
$city = $loc['city'] ?? CONF['city'];

// 3. WEATHER
$weather_raw = fetch(sprintf(CONF['urls']['weather'], $lat, $lon) . CONF['auth'], $ctx);
$weather_html = transform($weather_raw, 'meteo.xsl');

// 4. POI (Point of Interest)
$poi_json = fetch(sprintf(CONF['urls']['geocod'], urlencode(CONF['poi_addr'])), $ctx);
$poi_res = $poi_json ? json_decode($poi_json, true) : null;
$poi_coords = (is_array($poi_res) && !empty($poi_res['features'][0]['geometry']['coordinates'])) 
    ? $poi_res['features'][0]['geometry']['coordinates'] : null;

// 5. AIR QUALITY
$atmo_json = fetch(CONF['urls']['atmo'], $ctx);
$atmo_xml = new SimpleXMLElement('<atmo/>');
$atmo_xml->addChild('today', date('Y-m-d'));

if ($atmo_json && ($atmo_res = json_decode($atmo_json, true)) && isset($atmo_res['features'])) {
    $features_node = $atmo_xml->addChild('features');
    
    foreach ($atmo_res['features'] as $f) {
        if (!isset($f['attributes'])) continue;
        
        $attr = $f['attributes'];
        $feature_node = $features_node->addChild('feature');
        
        $feature_node->addChild('date_ech', date('Y-m-d', ($attr['date_ech'] ?? 0) / 1000));
        $feature_node->addChild('date_formatted', date('d/m/Y', ($attr['date_ech'] ?? 0) / 1000));
        $feature_node->addChild('code_qual', $attr['code_qual'] ?? 0);
        $feature_node->addChild('lib_qual', htmlspecialchars($attr['lib_qual'] ?? ''));
        $feature_node->addChild('coul_qual', htmlspecialchars($attr['coul_qual'] ?? ''));
        $feature_node->addChild('lib_zone', htmlspecialchars($attr['lib_zone'] ?? ''));
    }
}

$atmo_html = transform($atmo_xml->asXML(), 'atmo.xsl');

// 6. TRAFFIC
$traffic_json = fetch(CONF['urls']['traffic'], $ctx);
$traffic_xml = new SimpleXMLElement('<traffic/>');

if ($traffic_json && ($data = json_decode($traffic_json, true)) && isset($data['incidents'])) {
    foreach ($data['incidents'] as $inc) {
        if (empty($inc['location']['polyline'])) continue;
        
        $coords = explode(' ', trim($inc['location']['polyline']));
        $item = $traffic_xml->addChild('incident');
        $item->addChild('lat', $coords[0]);
        $item->addChild('lon', $coords[1]);
        $item->addChild('type', htmlspecialchars($inc['type'] ?? ''));
        $item->addChild('description', htmlspecialchars($inc['description'] ?? ''));
        $item->addChild('debut', htmlspecialchars($inc['starttime'] ?? ''));
        $item->addChild('fin', htmlspecialchars($inc['endtime'] ?? ''));
    }
}

$traffic_html = transform($traffic_xml->asXML(), 'trafic.xsl');

// 7. HEALTH DATA (COVID)
$covid_file = 'table-indicateurs-open-data-dep-2023-06-30-17h59.csv';
$covid_data = [];
$user_zip = $loc['zip'] ?? '54000';
$filter_dep = substr($user_zip, 0, 2);
$start_date = date('Y-m-d', strtotime('-6 months'));
$end_date = date('Y-m-d');

if (file_exists($covid_file) && ($h = fopen($covid_file, 'r')) !== false) {
    $headers = fgetcsv($h, 0, ',');
    if ($headers) {
        while (($row = fgetcsv($h, 0, ',')) !== false) {
            if (count($row) < count($headers)) continue;
            $row_data = array_combine($headers, $row);
            $r_date = $row_data['date'] ?? '';
            if (($row_data['dep'] ?? '') === $filter_dep && $r_date >= $start_date && $r_date <= $end_date) {
                $covid_data[] = [
                    'date' => $r_date, 
                    'incid' => floatval($row_data['tx_incid'] ?? 0),
                    'hosp'  => intval($row_data['hosp'] ?? 0),
                    'rea'   => intval($row_data['rea'] ?? 0)
                ];
            }
        }
        usort($covid_data, fn($a, $b) => strcmp($a['date'], $b['date']));
    }
    fclose($h);
}

// 8. WASTEWATER DATA (SUMEAU)
$sumeau_data = [];
$sumeau_raw = fetch(CONF['urls']['sumeau'], $ctx);
if ($sumeau_raw) {
    $rows = explode("\n", str_replace("\r", "", $sumeau_raw));
    $headers = str_getcsv(array_shift($rows), ";");
    $maxeville_idx = array_search('MAXEVILLE', $headers);
    if ($maxeville_idx !== false) {
        foreach ($rows as $row) {
            $cols = str_getcsv($row, ";");
            if (count($cols) < count($headers)) continue;
            $week = $cols[0]; $val = $cols[$maxeville_idx];
            if ($val !== "NA" && !empty($val)) {
                $dt = new DateTime(); $dt->setISODate(intval(substr($week, 0, 4)), intval(substr($week, 6)));
                $date_str = $dt->format('Y-m-d');
                if ($date_str >= $start_date && $date_str <= $end_date) {
                    $sumeau_data[] = ['date' => $date_str, 'val' => floatval(str_replace(',', '.', $val))];
                }
            }
        }
        usort($sumeau_data, fn($a, $b) => strcmp($a['date'], $b['date']));
    }
}

$sumeau_latest = end($sumeau_data);
$sumeau_prev   = (count($sumeau_data) >= 2) ? $sumeau_data[count($sumeau_data)-2] : null;
$sumeau_trend  = ($sumeau_latest && $sumeau_prev && $sumeau_prev['val'] > 0) 
    ? (($sumeau_latest['val'] - $sumeau_prev['val']) / $sumeau_prev['val']) * 100 : null;

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Atmosphère | Modular</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="style.css">
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/date-fns@2.29.3/dist/date-fns.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3.0.0/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
    
    <script>
        window.AtmosphereData = {
            lat: <?= $lat ?>, lon: <?= $lon ?>,
            poi: <?= json_encode($poi_coords) ?>,
            covid: <?= json_encode($covid_data) ?>,
            sumeau: <?= json_encode($sumeau_data) ?>
        };
    </script>
    <script src="js/app.js" defer></script>
</head>
<body>
    <main class="container">
        <header class="main-header">
            <h1>Atmosphère</h1>
            <div class="header-meta"><span class="city-name"><?= $city ?></span></div>
        </header>

        <section class="section weather-section"><?= $weather_html ?></section>

        <?= $atmo_html ?>

        <section class="section map-section">
            <h2>Trafic & Navigation</h2>
            <div class="traffic-list"><?= $traffic_html ?></div>
        </section>

        <section class="section health-section">
            <div class="section-header"><h2>Situation Sanitaire (Dépt: <?= $filter_dep ?>)</h2></div>
            <?php if ($sumeau_latest): ?>
            <div class="health-summary">
                <div class="summary-card">
                    <div class="summary-label">Dynamique Épidémique (Maxéville)</div>
                    <div class="summary-value">
                        <?= number_format($sumeau_latest['val'], 2, ',', ' ') ?> 
                        <?php if ($sumeau_trend !== null): ?>
                            <span class="trend-tag <?= $sumeau_trend > 0 ? 'trend-up' : 'trend-down' ?>">
                                <?= ($sumeau_trend > 0 ? '↑' : '↓') ?> <?= abs(round($sumeau_trend)) ?>%
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <div class="chart-container"><canvas id="covidChart"></canvas></div>
        </section>

        <footer class="main-footer">
            <p>&copy; <?= date('Y') ?> Atmosphere &bull; Modular Edition</p>
            <div class="footer-links">
                <a href="<?= sprintf(CONF['urls']['weather'], $lat, $lon) ?>" target="_blank">Météo</a>
                <a href="<?= CONF['urls']['atmo'] ?>" target="_blank">Air</a>
                <a href="<?= CONF['urls']['traffic'] ?>" target="_blank">Trafic</a>
                <a href="<?= CONF['urls']['covid'] ?>" target="_blank">Covid</a>
                <a href="<?= CONF['urls']['sumeau'] ?>" target="_blank">Eaux</a>
                <a href="<?= sprintf(CONF['urls']['geo'], $ip) ?>" target="_blank">Geo</a>
                <a href="<?= sprintf(CONF['urls']['geocod'], urlencode(CONF['poi_addr'])) ?>" target="_blank">Adresse</a>
            </div>
        </footer>
    </main>
</body>
</html>
