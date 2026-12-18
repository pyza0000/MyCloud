<?php
declare(strict_types=1);

// Obsluga sesji i logowania
require __DIR__ . '/sesja.php';
wymagajLogowania();

// Polaczenie z baza danych
require __DIR__ . '/db.php';

// Funkcja zabezpieczajaca dane
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Geolokalizacja IP
function ip_details(string $ip): ?array
{
    $url = 'https://ipinfo.io/' . rawurlencode($ip) . '/geo';

    $context = stream_context_create([
            'http' => ['timeout' => 5]
    ]);

    $json = @file_get_contents($url, false, $context);

    if ($json === false) {
        return null;
    }

    $details = json_decode($json, true);

    return is_array($details) ? $details : null;
}

// Rozpoznawanie przegladarki
function rozpoznajPrzegladarke(string $ua): string
{
    $info = @get_browser($ua, true);

    if (is_array($info)) {
        return trim(
                ($info['browser'] ?? 'Nieznana') . ' ' .
                ($info['version'] ?? '')
        );
    }

    if (preg_match('/Edg\/([0-9.]+)/', $ua, $m)) {
        return 'Microsoft Edge ' . $m[1];
    }

    if (preg_match('/OPR\/([0-9.]+)/', $ua, $m)) {
        return 'Opera ' . $m[1];
    }

    if (preg_match('/Chrome\/([0-9.]+)/', $ua, $m)) {
        return 'Google Chrome ' . $m[1];
    }

    if (preg_match('/Firefox\/([0-9.]+)/', $ua, $m)) {
        return 'Mozilla Firefox ' . $m[1];
    }

    if (preg_match('/Version\/([0-9.]+).*Safari/', $ua, $m)) {
        return 'Safari ' . $m[1];
    }

    return 'Nieznana przegladarka';
}

// ======================================
// ZAPIS DANYCH URZADZENIA
// ======================================

if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && ($_GET['action'] ?? '') === 'save_device'
) {
    header('Content-Type: application/json; charset=utf-8');

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nieprawidlowe dane']);
        exit;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $browser = rozpoznajPrzegladarke($ua);

    $screen = substr(
            (string)($data['screen_resolution'] ?? ''),
            0,
            30
    );

    $window = substr(
            (string)($data['window_resolution'] ?? ''),
            0,
            30
    );

    $colorDepth = max(0, min(128, (int)($data['color_depth'] ?? 0)));

    $cookies = !empty($data['cookies_enabled']) ? 1 : 0;
    $java = !empty($data['java_enabled']) ? 1 : 0;

    $language = substr(
            (string)($data['browser_language'] ?? ''),
            0,
            20
    );

    if ($ip === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Brak IP']);
        exit;
    }

    // Zapis danych w bazie
    $stmt = $db->prepare(
            'INSERT INTO goscieportalu
        (
            ipaddress,
            browser,
            screen_resolution,
            window_resolution,
            color_depth,
            cookies_enabled,
            java_enabled,
            browser_language
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $stmt->bind_param(
            'ssssiiis',
            $ip,
            $browser,
            $screen,
            $window,
            $colorDepth,
            $cookies,
            $java,
            $language
    );

    $stmt->execute();

    $newId = $db->insert_id;

    $stmt->close();

    // Geolokalizacja
    $geo = ip_details($ip);

    $dateResult = $db->query(
            'SELECT datetime FROM goscieportalu WHERE id = ' . (int)$newId
    );

    $dateRow = $dateResult->fetch_assoc();

    echo json_encode([
            'success' => true,
            'id' => $newId,
            'ip' => $ip,
            'browser' => $browser,
            'screen' => $screen,
            'window' => $window,
            'color_depth' => $colorDepth,
            'cookies' => $cookies,
            'java' => $java,
            'language' => $language,
            'region' => $geo['region'] ?? 'Brak danych',
            'country' => $geo['country'] ?? 'Brak danych',
            'city' => $geo['city'] ?? 'Brak danych',
            'loc' => $geo['loc'] ?? '',
            'datetime' => $dateRow['datetime'] ?? ''
    ]);

    exit;
}

// ======================================
// POBIERANIE WIZYT
// ======================================

$result = $db->query(
        'SELECT *
     FROM goscieportalu
     ORDER BY id DESC'
);

$currentIP = $_SERVER['REMOTE_ADDR'] ?? '';

$currentBrowser = rozpoznajPrzegladarke(
        $_SERVER['HTTP_USER_AGENT'] ?? ''
);

$geoCache = [];

?>

<!DOCTYPE html>
<html lang="pl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Lab 5 – Lista gości portalu</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="twoj_css.css">

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://code.jquery.com/jquery-3.5.1.js"></script>

    <script src="twoj_js.js"></script>

</head>

<body onload="myLoadHeader()">

<div id="myHeader"></div>

<main class="container-fluid mt-5 pt-4">

    <h2 class="mb-4">Geolokalizacja gości portalu</h2>

    <p>
        Twoje IP:
        <strong><?= e($currentIP) ?></strong>
    </p>

    <p>
        Twoja przegladarka:
        <strong><?= e($currentBrowser) ?></strong>
    </p>

    <div id="deviceStatus" class="alert alert-info">
        Pobieranie informacji o urzadzeniu...
    </div>

    <!-- Wyszukiwarka -->
    <div class="mb-3">

        <label for="guestSearch" class="form-label">
            Wyszukaj goscia:
        </label>

        <input
                type="text"
                id="guestSearch"
                class="form-control"
                placeholder="Wpisz IP, miasto, przegladarke lub kraj..."
        >

    </div>

    <!-- Tabela gosci -->
    <div class="table-responsive">

        <table
                id="guestsTable"
                class="table table-bordered table-striped table-hover">

            <thead class="table-primary">

            <tr>
                <th>ID</th>
                <th>Adres IP</th>
                <th>Przegladarka</th>
                <th>Region</th>
                <th>Kraj</th>
                <th>Miasto</th>
                <th>Wspolrzedne</th>
                <th>Google Maps</th>
                <th>Data i godzina</th>
                <th>Ekran</th>
                <th>Okno</th>
                <th>Kolory</th>
                <th>Cookies</th>
                <th>Java</th>
                <th>Jezyk</th>
            </tr>

            </thead>

            <tbody id="guestTable">

            <?php while ($wiersz = $result->fetch_assoc()): ?>

                <?php

                $adresIP = $wiersz['ipaddress'];

                if (!array_key_exists($adresIP, $geoCache)) {
                    $geoCache[$adresIP] = ip_details($adresIP);
                }

                $geo = $geoCache[$adresIP];

                ?>

                <tr>

                    <td><?= (int)$wiersz['id'] ?></td>

                    <td><?= e($adresIP) ?></td>

                    <td><?= e($wiersz['browser'] ?? 'Brak danych') ?></td>

                    <td><?= e($geo['region'] ?? 'Brak danych') ?></td>

                    <td><?= e($geo['country'] ?? 'Brak danych') ?></td>

                    <td><?= e($geo['city'] ?? 'Brak danych') ?></td>

                    <td><?= e($geo['loc'] ?? 'Brak danych') ?></td>

                    <td>

                        <?php if (!empty($geo['loc'])): ?>

                            <a
                                    href="https://www.google.pl/maps/place/<?= rawurlencode($geo['loc']) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer">

                                MAPA

                            </a>

                        <?php else: ?>

                            Brak danych

                        <?php endif; ?>

                    </td>

                    <td><?= e($wiersz['datetime']) ?></td>

                    <td><?= e($wiersz['screen_resolution'] ?? 'Brak danych') ?></td>

                    <td><?= e($wiersz['window_resolution'] ?? 'Brak danych') ?></td>

                    <td><?= e($wiersz['color_depth'] ?? 'Brak danych') ?></td>

                    <td>
                        <?= isset($wiersz['cookies_enabled'])
                                ? ($wiersz['cookies_enabled'] ? 'Tak' : 'Nie')
                                : 'Brak danych' ?>
                    </td>

                    <td>
                        <?= isset($wiersz['java_enabled'])
                                ? ($wiersz['java_enabled'] ? 'Tak' : 'Nie')
                                : 'Brak danych' ?>
                    </td>

                    <td><?= e($wiersz['browser_language'] ?? 'Brak danych') ?></td>

                </tr>

            <?php endwhile; ?>

            </tbody>

        </table>

        <!-- Paginacja -->
        <div class="d-flex justify-content-center align-items-center gap-3 mt-3 mb-4">

            <button id="prevPage" class="btn btn-primary">
                Poprzednia
            </button>

            <span id="pageInfo">Strona 1</span>

            <button id="nextPage" class="btn btn-primary">
                Następna
            </button>

        </div>

    </div>

</main>

<?php require_once 'footer.php'; ?>

<script>

    // ======================================
    // POBIERANIE DANYCH URZADZENIA
    // ======================================

    document.addEventListener('DOMContentLoaded', function () {

        const deviceData = {

            screen_resolution:
                screen.width + ' x ' + screen.height,

            window_resolution:
                window.innerWidth + ' x ' + window.innerHeight,

            color_depth:
            screen.colorDepth,

            cookies_enabled:
            navigator.cookieEnabled,

            java_enabled:
                typeof navigator.javaEnabled === 'function'
                    ? navigator.javaEnabled()
                    : false,

            browser_language:
                navigator.language || 'Nieznany'

        };

        fetch('goscie.php?action=save_device', {

            method: 'POST',

            headers: {
                'Content-Type': 'application/json'
            },

            body: JSON.stringify(deviceData)

        })

            .then(response => {

                if (!response.ok) {
                    throw new Error('Blad serwera: ' + response.status);
                }

                return response.json();

            })

            .then(data => {

                if (!data.success) {
                    throw new Error(data.error || 'Blad zapisu');
                }

                const tbody = document.getElementById('guestTable');

                const row = document.createElement('tr');

                const values = [
                    data.id,
                    data.ip,
                    data.browser,
                    data.region,
                    data.country,
                    data.city,
                    data.loc || 'Brak danych'
                ];

                values.forEach(value => {

                    const cell = document.createElement('td');

                    cell.textContent = value;

                    row.appendChild(cell);

                });

                // Link Google Maps
                const mapCell = document.createElement('td');

                if (data.loc) {

                    const link = document.createElement('a');

                    link.href =
                        'https://www.google.pl/maps/place/' +
                        encodeURIComponent(data.loc);

                    link.target = '_blank';

                    link.rel = 'noopener noreferrer';

                    link.textContent = 'MAPA';

                    mapCell.appendChild(link);

                } else {

                    mapCell.textContent = 'Brak danych';

                }

                row.appendChild(mapCell);

                // Data i godzina
                const dateCell = document.createElement('td');

                dateCell.textContent = data.datetime;

                row.appendChild(dateCell);

                // Parametry urzadzenia
                const deviceValues = [

                    data.screen,
                    data.window,
                    data.color_depth,
                    data.cookies ? 'Tak' : 'Nie',
                    data.java ? 'Tak' : 'Nie',
                    data.language

                ];

                deviceValues.forEach(value => {

                    const cell = document.createElement('td');

                    cell.textContent = value;

                    row.appendChild(cell);

                });

                tbody.prepend(row);

                document.getElementById('deviceStatus').className =
                    'alert alert-success';

                document.getElementById('deviceStatus').textContent =
                    'Dane urzadzenia zostaly poprawnie zapisane w bazie danych.';

                if (typeof window.updateGuestsTable === 'function') {
                    window.updateGuestsTable();
                }

            })

            .catch(error => {

                document.getElementById('deviceStatus').className =
                    'alert alert-danger';

                document.getElementById('deviceStatus').textContent =
                    'Nie udalo sie zapisac danych: ' + error.message;

                console.error(error);

            });

    });

    // ======================================
    // SORTOWANIE, FILTROWANIE I PAGINACJA
    // ======================================

    document.addEventListener('DOMContentLoaded', function () {

        const table = document.getElementById('guestsTable');

        const tbody = document.getElementById('guestTable');

        const search = document.getElementById('guestSearch');

        const prevButton = document.getElementById('prevPage');

        const nextButton = document.getElementById('nextPage');

        const pageInfo = document.getElementById('pageInfo');

        const rowsPerPage = 5;

        let currentPage = 1;

        let sortColumn = -1;

        let sortAscending = true;

        function updateTable() {

            let rows = Array.from(tbody.querySelectorAll('tr'));

            // Filtrowanie
            const filter = search.value.toLowerCase();

            rows = rows.filter(row =>
                row.textContent.toLowerCase().includes(filter)
            );

            // Sortowanie
            if (sortColumn >= 0) {

                rows.sort((a, b) => {

                    const valueA =
                        a.cells[sortColumn].textContent.trim();

                    const valueB =
                        b.cells[sortColumn].textContent.trim();

                    const comparison = valueA.localeCompare(
                        valueB,
                        'pl',
                        {
                            numeric: true,
                            sensitivity: 'base'
                        }
                    );

                    return sortAscending ? comparison : -comparison;

                });

            }

            // Liczba stron
            const totalPages = Math.max(
                1,
                Math.ceil(rows.length / rowsPerPage)
            );

            if (currentPage > totalPages) {
                currentPage = totalPages;
            }

            // Ukrycie wszystkich rekordow
            Array.from(tbody.querySelectorAll('tr')).forEach(row => {
                row.style.display = 'none';
            });

            // Wyswietlenie rekordow aktualnej strony
            const start = (currentPage - 1) * rowsPerPage;

            const visibleRows = rows.slice(
                start,
                start + rowsPerPage
            );

            visibleRows.forEach(row => {
                row.style.display = '';
            });

            // Informacja o stronie
            pageInfo.textContent =
                'Strona ' + currentPage + ' z ' + totalPages;

            prevButton.disabled = currentPage === 1;

            nextButton.disabled = currentPage === totalPages;

        }

        // Wyszukiwanie
        search.addEventListener('input', function () {

            currentPage = 1;

            updateTable();

        });

        // Sortowanie po kliknieciu naglowka
        table.querySelectorAll('thead th').forEach((header, index) => {

            header.style.cursor = 'pointer';

            header.addEventListener('click', function () {

                if (sortColumn === index) {

                    sortAscending = !sortAscending;

                } else {

                    sortColumn = index;

                    sortAscending = true;

                }

                currentPage = 1;

                updateTable();

            });

        });

        // Poprzednia strona
        prevButton.addEventListener('click', function () {

            if (currentPage > 1) {

                currentPage--;

                updateTable();

            }

        });

        // Nastepna strona
        nextButton.addEventListener('click', function () {

            currentPage++;

            updateTable();

        });

        // Pierwsze wyswietlenie
        updateTable();

        // Funkcja do odswiezania tabeli
        window.updateGuestsTable = updateTable;

    });

</script>

</body>
</html>
