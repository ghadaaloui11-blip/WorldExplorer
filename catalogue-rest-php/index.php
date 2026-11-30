<?php
declare(strict_types=1);

// ---------- CORS + JSON ----------
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ---------- Helpers ----------
function respond($data, int $status = 200): void
{
    http_response_code($status);
    if ($status !== 204) {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

function fail(string $message, int $status = 400): void
{
    respond(['error' => $message, 'status' => $status], $status);
}

function body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) return [];

    $data = json_decode($raw, true);
    if (!is_array($data)) fail('Invalid JSON body', 400);

    return $data;
}

function require_fields(array $data, array $fields): void
{
    foreach ($fields as $f) {
        if (!isset($data[$f]) || $data[$f] === '') {
            fail("Missing required field: $f", 422);
        }
    }
}

// ---------- Database (PostgreSQL) ----------
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            getenv('DB_HOST') ?: 'localhost',
            getenv('DB_PORT') ?: '5432',
            getenv('DB_NAME') ?: 'catalogue'
        );

        $pdo = new PDO(
            $dsn,
            getenv('DB_USER') ?: 'postgres',
            getenv('DB_PASS') ?: 'postgres'
        );

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        init_schema($pdo);
    }

    return $pdo;
}

function insert_returning_id(string $sql, array $args): int
{
    $st = db()->prepare($sql . ' RETURNING id');
    $st->execute($args);
    return (int) $st->fetchColumn();
}

function init_schema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS countries (
            code        VARCHAR(3) PRIMARY KEY,
            name        TEXT NOT NULL,
            capital     TEXT,
            continent   TEXT,
            currency    TEXT,
            phone_code  TEXT,
            flag_url    TEXT,
            latitude    DOUBLE PRECISION,
            longitude   DOUBLE PRECISION
        );

        CREATE TABLE IF NOT EXISTS places (
            id           SERIAL PRIMARY KEY,
            country_code VARCHAR(3) NOT NULL REFERENCES countries(code) ON DELETE CASCADE,
            name         TEXT NOT NULL,
            category     TEXT,
            description  TEXT,
            location     TEXT,
            latitude     DOUBLE PRECISION,
            longitude    DOUBLE PRECISION,
            visitors     INTEGER NOT NULL DEFAULT 0,
            created_at   TIMESTAMP NOT NULL DEFAULT NOW()
        );

        CREATE TABLE IF NOT EXISTS photos (
            id       SERIAL PRIMARY KEY,
            place_id INTEGER NOT NULL REFERENCES places(id) ON DELETE CASCADE,
            url      TEXT NOT NULL,
            caption  TEXT
        );

        CREATE TABLE IF NOT EXISTS comments (
            id         SERIAL PRIMARY KEY,
            place_id   INTEGER NOT NULL REFERENCES places(id) ON DELETE CASCADE,
            author     TEXT NOT NULL,
            rating     INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
            text       TEXT,
            created_at TIMESTAMP NOT NULL DEFAULT NOW()
        );

        CREATE TABLE IF NOT EXISTS favorites (
            country_code VARCHAR(3) PRIMARY KEY REFERENCES countries(code) ON DELETE CASCADE,
            created_at   TIMESTAMP NOT NULL DEFAULT NOW()
        );

        CREATE TABLE IF NOT EXISTS history (
            id           SERIAL PRIMARY KEY,
            query        TEXT NOT NULL,
            country_code VARCHAR(3),
            created_at   TIMESTAMP NOT NULL DEFAULT NOW()
        );

        CREATE TABLE IF NOT EXISTS events (
            id          SERIAL PRIMARY KEY,
            place_id    INTEGER NOT NULL REFERENCES places(id) ON DELETE CASCADE,
            name        VARCHAR(150) NOT NULL,
            description TEXT,
            event_date  TIMESTAMP,
            location    VARCHAR(200),
            created_at  TIMESTAMP NOT NULL DEFAULT NOW()
        );

        -- This table also exists in the user's catalogue database.
        -- IF NOT EXISTS preserves the existing table and its constraints.
        CREATE TABLE IF NOT EXISTS place_favorites (
            id         SERIAL PRIMARY KEY,
            place_id   INTEGER NOT NULL REFERENCES places(id) ON DELETE CASCADE,
            created_at TIMESTAMP NOT NULL DEFAULT NOW(),
            CONSTRAINT unique_place_favorite UNIQUE (place_id)
        );
    ");

    if ((int) $pdo->query('SELECT COUNT(*) FROM countries')->fetchColumn() === 0) {
        seed($pdo);
    }
}

function seed(PDO $pdo): void
{
    $countries = [
        ['TN', 'Tunisie', 'Tunis', 'Afrique', 'TND', '+216', 33.8869, 9.5375],
        ['FR', 'France', 'Paris', 'Europe', 'EUR', '+33', 46.2276, 2.2137],
        ['JP', 'Japon', 'Tokyo', 'Asie', 'JPY', '+81', 36.2048, 138.2529],
        ['US', 'États-Unis', 'Washington', 'Amérique du Nord', 'USD', '+1', 37.0902, -95.7129],
        ['EG', 'Égypte', 'Le Caire', 'Afrique', 'EGP', '+20', 26.8206, 30.8025],
        ['IT', 'Italie', 'Rome', 'Europe', 'EUR', '+39', 41.8719, 12.5674],
    ];

    $st = $pdo->prepare('INSERT INTO countries
        (code,name,capital,continent,currency,phone_code,flag_url,latitude,longitude)
        VALUES (?,?,?,?,?,?,?,?,?)');

    foreach ($countries as $c) {
        $flag = 'https://flagcdn.com/w320/' . strtolower($c[0]) . '.png';

        $st->execute([
            $c[0], $c[1], $c[2], $c[3], $c[4], $c[5],
            $flag, $c[6], $c[7]
        ]);
    }

    $places = [
        ['TN', 'Médina de Tunis', 'Patrimoine', 'Vieille ville classée UNESCO.', 'Tunis', 36.7983, 10.1709, 1200],
        ['TN', 'Site archéologique de Carthage', 'Histoire', 'Ruines puniques et romaines.', 'Carthage', 36.8528, 10.3233, 3400],
        ['TN', 'Sidi Bou Saïd', 'Village', 'Village blanc et bleu face à la mer.', 'Sidi Bou Saïd', 36.8702, 10.3411, 5100],
        ['FR', 'Tour Eiffel', 'Monument', 'Symbole de Paris.', 'Paris', 48.8584, 2.2945, 90000],
        ['FR', 'Musée du Louvre', 'Musée', "Plus grand musée d'art du monde.", 'Paris', 48.8606, 2.3376, 80000],
        ['JP', 'Mont Fuji', 'Nature', 'Volcan emblématique du Japon.', 'Honshū', 35.3606, 138.7274, 40000],
        ['EG', 'Pyramides de Gizeh', 'Histoire', 'Dernière merveille antique.', 'Gizeh', 29.9792, 31.1342, 70000],
        ['IT', 'Colisée', 'Histoire', 'Amphithéâtre romain.', 'Rome', 41.8902, 12.4922, 60000],
    ];

    $st = $pdo->prepare('INSERT INTO places
        (country_code,name,category,description,location,latitude,longitude,visitors)
        VALUES (?,?,?,?,?,?,?,?)');

    foreach ($places as $p) {
        $st->execute($p);
    }

    $pdo->exec("INSERT INTO photos (place_id,url,caption) VALUES
        (1,'https://picsum.photos/seed/medina/600/400','Ruelles de la médina'),
        (2,'https://picsum.photos/seed/carthage/600/400','Thermes d''Antonin'),
        (3,'https://picsum.photos/seed/sidibou/600/400','Vue sur la baie'),
        (4,'https://picsum.photos/seed/eiffel/600/400','Tour Eiffel de nuit')");

    $pdo->exec("INSERT INTO comments (place_id,author,rating,text) VALUES
        (3,'Amine',5,'Magnifique, à visiter au coucher du soleil.'),
        (4,'Sophie',4,'Très beau mais beaucoup de monde.'),
        (2,'Karim',5,'Un site incroyable.')");
}

// ---------- Router ----------
$method = $_SERVER['REQUEST_METHOD'];
$path   = trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$parts  = $path === '' ? [] : explode('/', $path);
$res    = $parts[0] ?? '';

try {
    switch ($res) {
        case '':
            respond([
                'service' => 'World Explorer — Catalogue REST (PostgreSQL)',
                'endpoints' => [
                    '/countries',
                    '/places',
                    '/events',
                    '/favorites',
                    '/place-favorites',
                    '/history',
                    '/autocomplete?q='
                ]
            ]);
            break;

        case 'countries':
            countries_routes($method, $parts);
            break;

        case 'places':
            places_routes($method, $parts);
            break;

        case 'events':
            events_routes($method, $parts);
            break;

        case 'favorites':
            favorites_routes($method, $parts);
            break;

        case 'place-favorites':
            place_favorites_routes($method, $parts);
            break;

        case 'history':
            history_routes($method, $parts);
            break;

        case 'autocomplete':
            autocomplete($method);
            break;

        default:
            fail('Resource not found', 404);
    }
} catch (PDOException $e) {
    fail('Database error: ' . $e->getMessage(), 500);
}

// ======================= COUNTRIES =======================
function get_country(string $code, bool $orFail = true): ?array
{
    $st = db()->prepare('SELECT * FROM countries WHERE code = ?');
    $st->execute([$code]);

    $row = $st->fetch();

    if (!$row && $orFail) fail('Country not found', 404);

    return $row ?: null;
}

function countries_routes(string $method, array $p): void
{
    $code = isset($p[1]) ? strtoupper($p[1]) : null;
    $sub  = $p[2] ?? null;

    if ($code === null) {
        if ($method === 'GET') {
            $q = trim($_GET['q'] ?? '');

            if ($q !== '') {
                $st = db()->prepare('SELECT * FROM countries
                    WHERE name ILIKE ? OR code ILIKE ? OR capital ILIKE ?
                    ORDER BY name');
                $st->execute(["%$q%", "%$q%", "%$q%"]);
            } else {
                $st = db()->query('SELECT * FROM countries ORDER BY name');
            }

            respond($st->fetchAll());
        }

        if ($method === 'POST') {
            $d = body();
            require_fields($d, ['code', 'name']);

            $code = strtoupper((string) $d['code']);

            if (get_country($code, false)) fail('Country already exists', 409);

            db()->prepare('INSERT INTO countries
                (code,name,capital,continent,currency,phone_code,flag_url,latitude,longitude)
                VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([
                    $code, $d['name'], $d['capital'] ?? null,
                    $d['continent'] ?? null, $d['currency'] ?? null,
                    $d['phone_code'] ?? null, $d['flag_url'] ?? null,
                    $d['latitude'] ?? null, $d['longitude'] ?? null
                ]);

            respond(get_country($code), 201);
        }

        fail('Method not allowed', 405);
    }

    if ($sub === 'places' && $method === 'GET') {
        get_country($code);

        $st = db()->prepare('SELECT * FROM places
            WHERE country_code = ? ORDER BY visitors DESC');
        $st->execute([$code]);

        respond($st->fetchAll());
    }

    switch ($method) {
        case 'GET':
            respond(get_country($code));

        case 'PUT':
            get_country($code);
            $d = body();

            db()->prepare('UPDATE countries SET
                name = COALESCE(?, name), capital = COALESCE(?, capital),
                continent = COALESCE(?, continent), currency = COALESCE(?, currency),
                phone_code = COALESCE(?, phone_code), flag_url = COALESCE(?, flag_url),
                latitude = COALESCE(?, latitude), longitude = COALESCE(?, longitude)
                WHERE code = ?')
                ->execute([
                    $d['name'] ?? null, $d['capital'] ?? null,
                    $d['continent'] ?? null, $d['currency'] ?? null,
                    $d['phone_code'] ?? null, $d['flag_url'] ?? null,
                    $d['latitude'] ?? null, $d['longitude'] ?? null, $code
                ]);

            respond(get_country($code));

        case 'DELETE':
            get_country($code);
            db()->prepare('DELETE FROM countries WHERE code = ?')->execute([$code]);
            respond(null, 204);

        default:
            fail('Method not allowed', 405);
    }
}

// ======================= PLACES =======================
function get_place(int $id): array
{
    $st = db()->prepare('SELECT * FROM places WHERE id = ?');
    $st->execute([$id]);

    $place = $st->fetch();
    if (!$place) fail('Place not found', 404);

    $st = db()->prepare('SELECT id, url, caption FROM photos WHERE place_id = ?');
    $st->execute([$id]);
    $place['photos'] = $st->fetchAll();

    $st = db()->prepare('SELECT id, author, rating, text, created_at
        FROM comments WHERE place_id = ? ORDER BY id DESC');
    $st->execute([$id]);
    $place['comments'] = $st->fetchAll();

    $st = db()->prepare('SELECT ROUND(AVG(rating)::numeric, 2)
        FROM comments WHERE place_id = ?');
    $st->execute([$id]);

    $avg = $st->fetchColumn();
    $place['average_rating'] = $avg !== null ? (float) $avg : null;

    return $place;
}

function places_routes(string $method, array $p): void
{
    $id  = isset($p[1]) ? (int) $p[1] : null;
    $sub = $p[2] ?? null;

    if ($id === null) {
        if ($method === 'GET') {
            $sql = 'SELECT * FROM places WHERE 1=1';
            $args = [];

            if (!empty($_GET['country'])) {
                $sql .= ' AND country_code = ?';
                $args[] = strtoupper($_GET['country']);
            }

            if (!empty($_GET['category'])) {
                $sql .= ' AND category = ?';
                $args[] = $_GET['category'];
            }

            if (!empty($_GET['q'])) {
                $sql .= ' AND (name ILIKE ? OR location ILIKE ?)';
                $args[] = '%' . $_GET['q'] . '%';
                $args[] = '%' . $_GET['q'] . '%';
            }

            $sql .= ' ORDER BY visitors DESC';

            $st = db()->prepare($sql);
            $st->execute($args);

            respond($st->fetchAll());
        }

        if ($method === 'POST') {
            $d = body();
            require_fields($d, ['country_code', 'name']);

            $cc = strtoupper((string) $d['country_code']);
            get_country($cc);

            $newId = insert_returning_id(
                'INSERT INTO places
                    (country_code,name,category,description,location,latitude,longitude)
                 VALUES (?,?,?,?,?,?,?)',
                [
                    $cc, $d['name'], $d['category'] ?? null,
                    $d['description'] ?? null, $d['location'] ?? null,
                    $d['latitude'] ?? null, $d['longitude'] ?? null
                ]
            );

            foreach (($d['photos'] ?? []) as $url) {
                db()->prepare('INSERT INTO photos (place_id,url) VALUES (?,?)')
                    ->execute([$newId, $url]);
            }

            respond(get_place($newId), 201);
        }

        fail('Method not allowed', 405);
    }

    // Check that the place exists before handling its sub-resources.
    get_place($id);

    if ($sub === 'comments') {
        if ($method === 'GET') {
            $st = db()->prepare('SELECT * FROM comments
                WHERE place_id = ? ORDER BY id DESC');
            $st->execute([$id]);

            respond($st->fetchAll());
        }

        if ($method === 'POST') {
            $d = body();
            require_fields($d, ['author', 'rating']);

            $rating = (int) $d['rating'];
            if ($rating < 1 || $rating > 5) {
                fail('rating must be between 1 and 5', 422);
            }

            $cid = insert_returning_id(
                'INSERT INTO comments (place_id,author,rating,text) VALUES (?,?,?,?)',
                [$id, $d['author'], $rating, $d['text'] ?? null]
            );

            $st = db()->prepare('SELECT * FROM comments WHERE id = ?');
            $st->execute([$cid]);

            respond($st->fetch(), 201);
        }

        fail('Method not allowed', 405);
    }

    if ($sub === 'photos') {
        if ($method === 'GET') {
            $st = db()->prepare('SELECT * FROM photos WHERE place_id = ?');
            $st->execute([$id]);

            respond($st->fetchAll());
        }

        if ($method === 'POST') {
            $d = body();
            require_fields($d, ['url']);

            $pid = insert_returning_id(
                'INSERT INTO photos (place_id,url,caption) VALUES (?,?,?)',
                [$id, $d['url'], $d['caption'] ?? null]
            );

            respond([
                'id' => $pid,
                'place_id' => $id,
                'url' => $d['url'],
                'caption' => $d['caption'] ?? null
            ], 201);
        }

        fail('Method not allowed', 405);
    }

    if ($sub === 'visit') {
        if ($method !== 'POST') fail('Method not allowed', 405);

        db()->prepare('UPDATE places SET visitors = visitors + 1 WHERE id = ?')
            ->execute([$id]);

        respond(get_place($id));
    }

    switch ($method) {
        case 'GET':
            respond(get_place($id));

        case 'PUT':
            $d = body();

            db()->prepare('UPDATE places SET
                name = COALESCE(?, name), category = COALESCE(?, category),
                description = COALESCE(?, description), location = COALESCE(?, location),
                latitude = COALESCE(?, latitude), longitude = COALESCE(?, longitude)
                WHERE id = ?')
                ->execute([
                    $d['name'] ?? null, $d['category'] ?? null,
                    $d['description'] ?? null, $d['location'] ?? null,
                    $d['latitude'] ?? null, $d['longitude'] ?? null, $id
                ]);

            respond(get_place($id));

        case 'DELETE':
            db()->prepare('DELETE FROM places WHERE id = ?')->execute([$id]);
            respond(null, 204);

        default:
            fail('Method not allowed', 405);
    }
}

// ======================= EVENTS =======================
function get_event(int $id): array
{
    $st = db()->prepare('SELECT e.*, p.name AS place_name
        FROM events e
        JOIN places p ON p.id = e.place_id
        WHERE e.id = ?');
    $st->execute([$id]);

    $event = $st->fetch();
    if (!$event) fail('Event not found', 404);

    return $event;
}

function events_routes(string $method, array $p): void
{
    $id = isset($p[1]) ? (int) $p[1] : null;

    if ($id === null) {
        if ($method === 'GET') {
            $sql = 'SELECT e.*, p.name AS place_name
                    FROM events e
                    JOIN places p ON p.id = e.place_id
                    WHERE 1=1';
            $args = [];

            if (isset($_GET['place_id']) && $_GET['place_id'] !== '') {
                $sql .= ' AND e.place_id = ?';
                $args[] = (int) $_GET['place_id'];
            }

            $sql .= ' ORDER BY e.event_date ASC NULLS LAST, e.id ASC';

            $st = db()->prepare($sql);
            $st->execute($args);

            respond($st->fetchAll());
        }

        if ($method === 'POST') {
            $d = body();
            require_fields($d, ['place_id', 'name']);

            $placeId = (int) $d['place_id'];
            get_place($placeId);

            $newId = insert_returning_id(
                'INSERT INTO events (place_id,name,description,event_date,location)
                 VALUES (?,?,?,?,?)',
                [
                    $placeId, $d['name'], $d['description'] ?? null,
                    $d['event_date'] ?? null, $d['location'] ?? null
                ]
            );

            respond(get_event($newId), 201);
        }

        fail('Method not allowed', 405);
    }

    get_event($id);

    switch ($method) {
        case 'GET':
            respond(get_event($id));

        case 'PUT':
            $d = body();

            db()->prepare('UPDATE events SET
                name = COALESCE(?, name),
                description = COALESCE(?, description),
                event_date = COALESCE(?, event_date),
                location = COALESCE(?, location)
                WHERE id = ?')
                ->execute([
                    $d['name'] ?? null,
                    $d['description'] ?? null,
                    $d['event_date'] ?? null,
                    $d['location'] ?? null,
                    $id
                ]);

            respond(get_event($id));

        case 'DELETE':
            db()->prepare('DELETE FROM events WHERE id = ?')->execute([$id]);
            respond(null, 204);

        default:
            fail('Method not allowed', 405);
    }
}

// ======================= COUNTRY FAVORITES =======================
function favorites_routes(string $method, array $p): void
{
    $code = isset($p[1]) ? strtoupper($p[1]) : null;

    if ($code === null) {
        if ($method === 'GET') {
            respond(db()->query('SELECT c.*, f.created_at AS added_at
                FROM favorites f
                JOIN countries c ON c.code = f.country_code
                ORDER BY f.created_at DESC')->fetchAll());
        }

        if ($method === 'POST') {
            $d = body();
            require_fields($d, ['country_code']);

            $c = strtoupper((string) $d['country_code']);
            get_country($c);

            db()->prepare('INSERT INTO favorites (country_code)
                VALUES (?) ON CONFLICT DO NOTHING')->execute([$c]);

            respond(get_country($c), 201);
        }

        fail('Method not allowed', 405);
    }

    if ($method === 'DELETE') {
        db()->prepare('DELETE FROM favorites WHERE country_code = ?')
            ->execute([$code]);

        respond(null, 204);
    }

    fail('Method not allowed', 405);
}

// ======================= PLACE FAVORITES =======================
function place_favorites_routes(string $method, array $p): void
{
    $favoriteId = isset($p[1]) ? (int) $p[1] : null;

    // GET /place-favorites: list saved places.
    // POST /place-favorites: add a place to favorites.
    if ($favoriteId === null) {
        if ($method === 'GET') {
            $st = db()->query("
                SELECT
                    pf.id AS favorite_id,
                    pf.place_id,
                    pf.created_at AS added_at,
                    p.*
                FROM place_favorites pf
                JOIN places p ON p.id = pf.place_id
                ORDER BY pf.created_at DESC
            ");

            respond($st->fetchAll());
        }

        if ($method === 'POST') {
            $d = body();
            require_fields($d, ['place_id']);

            $placeId = filter_var($d['place_id'], FILTER_VALIDATE_INT);
            if ($placeId === false || $placeId <= 0) {
                fail('place_id must be a positive integer', 422);
            }

            get_place($placeId);

            $st = db()->prepare("
                INSERT INTO place_favorites (place_id)
                VALUES (?)
                ON CONFLICT DO NOTHING
                RETURNING id
            ");
            $st->execute([$placeId]);

            $newFavoriteId = $st->fetchColumn();

            if ($newFavoriteId === false) {
                respond([
                    'message' => 'Place is already in favorites',
                    'place_id' => $placeId
                ]);
            }

            respond([
                'message' => 'Place added to favorites',
                'favorite_id' => (int) $newFavoriteId,
                'place_id' => $placeId
            ], 201);
        }

        fail('Method not allowed', 405);
    }

    // DELETE /place-favorites/{favoriteId}
    if ($method === 'DELETE') {
        $st = db()->prepare('DELETE FROM place_favorites WHERE id = ?');
        $st->execute([$favoriteId]);

        if ($st->rowCount() === 0) {
            fail('Favorite not found', 404);
        }

        respond(['message' => 'Place favorite removed']);
    }

    fail('Method not allowed', 405);
}

// ======================= HISTORY =======================
function history_routes(string $method, array $p): void
{
    $id = isset($p[1]) ? (int) $p[1] : null;

    if ($id === null) {
        if ($method === 'GET') {
            $limit = min(max((int) ($_GET['limit'] ?? 20), 1), 100);

            $st = db()->prepare('SELECT * FROM history ORDER BY id DESC LIMIT ?');
            $st->bindValue(1, $limit, PDO::PARAM_INT);
            $st->execute();

            respond($st->fetchAll());
        }

        if ($method === 'POST') {
            $d = body();
            require_fields($d, ['query']);

            $hid = insert_returning_id(
                'INSERT INTO history (query, country_code) VALUES (?,?)',
                [
                    $d['query'],
                    isset($d['country_code'])
                        ? strtoupper((string) $d['country_code'])
                        : null
                ]
            );

            respond(['id' => $hid, 'query' => $d['query']], 201);
        }

        if ($method === 'DELETE') {
            db()->exec('DELETE FROM history');
            respond(null, 204);
        }

        fail('Method not allowed', 405);
    }

    if ($method === 'DELETE') {
        db()->prepare('DELETE FROM history WHERE id = ?')->execute([$id]);
        respond(null, 204);
    }

    fail('Method not allowed', 405);
}

// ======================= AUTOCOMPLETE =======================
function autocomplete(string $method): void
{
    if ($method !== 'GET') fail('Method not allowed', 405);

    $q = trim($_GET['q'] ?? '');
    if ($q === '') respond([]);

    $st = db()->prepare('SELECT code, name, capital, flag_url
        FROM countries
        WHERE name ILIKE ? OR capital ILIKE ?
        ORDER BY (name ILIKE ?) DESC, name
        LIMIT 10');

    $st->execute(["%$q%", "%$q%", "$q%"]);

    respond($st->fetchAll());
}
