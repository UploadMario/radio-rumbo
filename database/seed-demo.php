<?php

declare(strict_types=1);

use App\Core\Database;
use Dotenv\Dotenv;

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
if (is_file($root . '/.env')) {
    Dotenv::createImmutable($root)->safeLoad();
}

$env = static fn (string $key, string $default = ''): string => trim((string) (getenv($key) ?: ($_ENV[$key] ?? $_SERVER[$key] ?? $default)));
$apply = in_array('--apply', $argv, true);
$localResetApply = in_array('--local-reset-apply', $argv, true);
$localPreview = in_array('--local-preview', $argv, true);
$preview = !($apply || $localResetApply);
$appEnvironment = strtolower($env('APP_ENV'));
$databaseName = $env('DB_DATABASE');

if (($apply && $localResetApply) || ($localPreview && ($apply || $localResetApply))) {
    fwrite(STDERR, "Abortado: los modos de seeder no se pueden combinar.\n");
    exit(1);
}

if ($localPreview && ($appEnvironment !== 'local' || $databaseName !== 'radio_rumbo')) {
    fwrite(STDERR, "Abortado: --local-preview exige APP_ENV=local y DB_DATABASE=radio_rumbo.\n");
    exit(1);
}

if ($apply && ($appEnvironment !== 'e2e' || $databaseName !== 'radio_rumbo_e2e')) {
    fwrite(STDERR, "Abortado: --apply solo admite APP_ENV=e2e y DB_DATABASE=radio_rumbo_e2e.\n");
    exit(1);
}
if ($localResetApply && ($appEnvironment !== 'local' || $databaseName !== 'radio_rumbo')) {
    fwrite(STDERR, "Abortado: --local-reset-apply exige APP_ENV=local y DB_DATABASE=radio_rumbo.\n");
    exit(1);
}
if (!$apply && !$localResetApply && !in_array($appEnvironment, ['local', 'e2e'], true)) {
    fwrite(STDERR, "Abortado: la vista previa exige APP_ENV=local o APP_ENV=e2e.\n");
    exit(1);
}

if ($localResetApply) {
    if ($env('DEMO_SEED_ALLOW_LOCAL_RESET') !== '1') {
        fwrite(STDERR, "Abortado: se exige DEMO_SEED_ALLOW_LOCAL_RESET=1 para reemplazar contenido local.\n");
        exit(1);
    }
    $host = $env('DB_HOST', '127.0.0.1');
    $port = $env('DB_PORT', '3306');
    if (!in_array($host, ['127.0.0.1', 'localhost'], true) || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
        fwrite(STDERR, "Abortado: la conexión local debe utilizar un host y puerto locales válidos.\n");
        exit(1);
    }
    $backup = $env('LOCAL_BACKUP_FILE');
    $backupPath = $backup !== '' ? realpath($backup) : false;
    if ($backupPath === false || !is_file($backupPath) || (int) filesize($backupPath) <= 0) {
        fwrite(STDERR, "Abortado: LOCAL_BACKUP_FILE debe ser un respaldo existente y no vacío.\n");
        exit(1);
    }
    if (str_starts_with(strtolower($backupPath), strtolower($root . DIRECTORY_SEPARATOR))) {
        fwrite(STDERR, "Abortado: el respaldo debe estar fuera del repositorio.\n");
        exit(1);
    }
    $metadataFile = $env('LOCAL_BACKUP_METADATA_FILE', $backupPath . '.meta.json');
    $metadata = is_file($metadataFile) ? json_decode((string) file_get_contents($metadataFile), true) : null;
    if (!is_array($metadata)
        || ($metadata['database'] ?? null) !== 'radio_rumbo'
        || ($metadata['host'] ?? null) !== $host
        || (string) ($metadata['port'] ?? '') !== $port
        || strtolower((string) ($metadata['sha256'] ?? '')) !== strtolower((string) hash_file('sha256', $backupPath))
    ) {
        fwrite(STDERR, "Abortado: el metadata o SHA256 no corresponde al respaldo de radio_rumbo.\n");
        exit(1);
    }
}

/** @var list<array{email:string,name:string,role:string,password_hash:string}> $seedUsers */
$seedUsers = [];
$usersFile = $env('DEMO_SEED_USERS_FILE');
if ($usersFile !== '') {
    $usersPath = realpath($usersFile);
    if ($usersPath === false || !is_file($usersPath)) {
        throw new RuntimeException('DEMO_SEED_USERS_FILE no es legible.');
    }
    $decodedUsers = json_decode((string) file_get_contents($usersPath), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($decodedUsers)) {
        throw new RuntimeException('DEMO_SEED_USERS_FILE debe contener una lista JSON.');
    }
    foreach ($decodedUsers as $user) {
        if (!is_array($user) || !is_string($user['email'] ?? null) || !is_string($user['name'] ?? null)
            || !is_string($user['role'] ?? null) || !is_string($user['password_hash'] ?? null)
            || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)
            || !in_array($user['role'], ['Super Admin', 'Admin', 'Editorial'], true)
            || strlen($user['password_hash']) < 20
        ) {
            throw new RuntimeException('DEMO_SEED_USERS_FILE contiene un usuario inválido.');
        }
        $seedUsers[] = [
            'email' => $user['email'],
            'name' => $user['name'],
            'role' => $user['role'],
            'password_hash' => $user['password_hash'],
        ];
    }
    $emails = array_column($seedUsers, 'email');
    $roleCounts = array_count_values(array_column($seedUsers, 'role'));
    if (count($seedUsers) !== count(array_unique($emails)) || count($seedUsers) !== 5
        || ($roleCounts['Super Admin'] ?? 0) !== 1
        || ($roleCounts['Admin'] ?? 0) !== 2 || ($roleCounts['Editorial'] ?? 0) !== 2
    ) {
        throw new RuntimeException('DEMO_SEED_USERS_FILE debe contener 1 Super Admin, 2 Admin y 2 Editorial.');
    }
}

$records = [
    'programs' => [
        ['name' => '[DEMO] Rumbo Mañanero', 'slug' => 'demo-rumbo-mananero', 'description' => 'Contenido de demostración para validar la agenda.', 'host_name' => 'Equipo de demostración', 'day_of_week' => 'monday', 'start_time' => '06:00:00', 'end_time' => '09:00:00', 'category' => 'Demostración', 'is_active' => 1, 'display_order' => 9001],
        ['name' => '[DEMO] Tarde de Radio', 'slug' => 'demo-tarde-radio', 'description' => 'Contenido de demostración para validar el programa siguiente.', 'host_name' => 'Equipo de demostración', 'day_of_week' => 'monday', 'start_time' => '16:00:00', 'end_time' => '18:00:00', 'category' => 'Demostración', 'is_active' => 1, 'display_order' => 9002],
        ['name' => '[DEMO] Programa archivado', 'slug' => 'demo-programa-archivado', 'description' => 'Registro inactivo para validar filtros administrativos.', 'host_name' => 'Equipo de demostración', 'day_of_week' => 'sunday', 'start_time' => '20:00:00', 'end_time' => '21:00:00', 'category' => 'Demostración', 'is_active' => 0, 'display_order' => 9003],
    ],
    'news' => [
        ['title' => '[DEMO] Noticias de prueba', 'slug' => 'demo-noticias-prueba', 'summary' => 'Publicación ficticia identificada para validación local.', 'body' => 'Este contenido existe únicamente para probar el flujo editorial de Radio Rumbo.', 'category' => 'Demostración', 'status' => 'published', 'published_at' => '2026-01-15 09:00:00', 'image_path' => null, 'image_alt' => null],
        ['title' => '[DEMO] Borrador editorial', 'slug' => 'demo-borrador-editorial', 'summary' => 'No debe aparecer en el frontend público.', 'body' => 'Borrador local para probar estados de publicación.', 'category' => 'Demostración', 'status' => 'draft', 'published_at' => null, 'image_path' => null, 'image_alt' => null],
        ['title' => '[DEMO] Título largo para pruebas de reflujo y lectura', 'slug' => 'demo-titulo-largo-reflujo', 'summary' => 'Contenido para comprobar composición responsive.', 'body' => 'Texto de demostración para revisar longitudes y espacios.', 'category' => 'Demostración', 'status' => 'published', 'published_at' => '2026-01-16 09:00:00', 'image_path' => null, 'image_alt' => null],
    ],
    'team_members' => [
        ['name' => '[DEMO] Voz de prueba', 'role' => 'Perfil ficticio de validación', 'program_name' => '[DEMO] Rumbo Mañanero', 'bio' => 'Registro local de demostración; no representa personal real.', 'photo_path' => null, 'facebook_url' => null, 'instagram_url' => null, 'is_active' => 1, 'display_order' => 9001],
        ['name' => '[DEMO] Producción de prueba', 'role' => 'Perfil ficticio archivado', 'program_name' => '', 'bio' => 'Registro inactivo para validar administración.', 'photo_path' => null, 'facebook_url' => null, 'instagram_url' => null, 'is_active' => 0, 'display_order' => 9002],
    ],
    'banners' => [
        ['title' => '[DEMO] Banner principal', 'subtitle' => 'Pieza local para validar banners.', 'image_path' => '/assets/img/radio-rumbo-claim.png', 'link_url' => '/en-vivo/', 'position' => 'home_hero', 'status' => 'active', 'start_at' => null, 'end_at' => null, 'display_order' => 9001],
        ['title' => '[DEMO] Banner secundario', 'subtitle' => 'Pieza local de demostración.', 'image_path' => '/assets/img/radio-rumbo-isotype.png', 'link_url' => '/programacion/', 'position' => 'home_middle', 'status' => 'active', 'start_at' => null, 'end_at' => null, 'display_order' => 9002],
        ['title' => '[DEMO] Banner inactivo', 'subtitle' => 'No debe aparecer públicamente.', 'image_path' => null, 'link_url' => '', 'position' => 'footer', 'status' => 'inactive', 'start_at' => null, 'end_at' => null, 'display_order' => 9003],
    ],
];

$scheduleDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
$scheduleSlots = [
    ['00:00:00', '04:00:00', 'Recuerdos de Medianoche'], ['04:00:00', '07:00:00', 'Amanecer con Rumbo'],
    ['07:00:00', '10:00:00', 'Mananas Romanticas'], ['10:00:00', '13:00:00', 'Clasicos del Corazon'],
    ['13:00:00', '16:00:00', 'Rumbo Contigo'], ['16:00:00', '19:00:00', 'Tardes para Recordar'],
    ['19:00:00', '22:00:00', 'Noches de Romance'], ['22:00:00', '23:59:59', 'Melodias de Medianoche'],
];
$weekendSlotNames = [
    'saturday' => ['Rumbo de madrugada', 'Sábado en familia', 'Clásicos para compartir', 'Selección del corazón', 'Conexión musical', 'Tardes de Huaylarsh', 'Noches de recuerdos', 'Melodías de medianoche'],
    'sunday' => ['Domingo de madrugada', 'Domingo en Rumbo', 'Música para volver', 'Historias de la radio', 'Rumbo en comunidad', 'Tarde de clásicos', 'Domingo de recuerdos', 'Cierre de semana'],
];
$demoReconciliation = [
    'demo-rumbo-mananero' => ['day_of_week' => 'monday', 'start_time' => '04:00:00', 'end_time' => '07:00:00'],
    'demo-tarde-radio' => ['day_of_week' => 'monday', 'start_time' => '16:00:00', 'end_time' => '19:00:00'],
];
foreach ($records['programs'] as &$program) {
    $slug = (string) ($program['slug'] ?? '');
    if (isset($demoReconciliation[$slug])) {
        $program = array_merge($program, $demoReconciliation[$slug]);
    }
}
unset($program);
foreach ($scheduleDays as $dayIndex => $day) {
    foreach ($scheduleSlots as $slotIndex => [$start, $end, $name]) {
        $name = $weekendSlotNames[$day][$slotIndex] ?? $name;
        $alreadyPresent = false;
        foreach ($records['programs'] as $existing) {
            if (($existing['day_of_week'] ?? '') === $day && ($existing['start_time'] ?? '') === $start) {
                $alreadyPresent = true;
                break;
            }
        }
        if ($alreadyPresent) {
            continue;
        }
        $slug = 'demo-parrilla-' . $day . '-' . $slotIndex;
        $records['programs'][] = ['name' => '[DEMO] ' . $name, 'slug' => $slug, 'description' => 'Franja semanal de demostracion; sustituible desde Administracion.', 'host_name' => 'Equipo Radio Rumbo', 'day_of_week' => $day, 'start_time' => $start, 'end_time' => $end, 'category' => 'Demostracion', 'is_active' => 1, 'display_order' => 9100 + ($dayIndex * 10) + $slotIndex];
    }
}

$coverage = [];
$coverageSafe = true;
foreach ($scheduleDays as $day) {
    $intervals = [];
    foreach ($records['programs'] as $program) {
        if (($program['day_of_week'] ?? '') !== $day || (int) ($program['is_active'] ?? 0) !== 1) {
            continue;
        }
        $start = ((int) substr((string) $program['start_time'], 0, 2) * 60) + (int) substr((string) $program['start_time'], 3, 2);
        $end = ((int) substr((string) $program['end_time'], 0, 2) * 60) + (int) substr((string) $program['end_time'], 3, 2);
        if ((string) $program['end_time'] === '23:59:59' || $end <= $start) {
            $end = 1440;
        }
        $intervals[] = [$start, $end, (string) $program['slug']];
    }
    usort($intervals, static fn (array $a, array $b): int => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);
    $covered = 0;
    $gaps = 0;
    $overlaps = 0;
    $cursor = 0;
    foreach ($intervals as [$start, $end]) {
        if ($start < $cursor) {
            $overlaps++;
        }
        if ($start > $cursor) {
            $coverageSafe = false;
            $gaps += $start - $cursor;
        }
        $covered += max(0, $end - max($start, $cursor));
        $cursor = max($cursor, $end);
    }
    if ($cursor < 1440) {
        $coverageSafe = false;
    }
    if ($cursor < 1440) {
        $gaps += 1440 - $cursor;
    }
    $coverage[$day] = ['hours' => round($covered / 60, 2), 'gaps' => $gaps, 'overlaps' => $overlaps];
    if ($overlaps > 0) {
        $coverageSafe = false;
    }
}
$additionalNews = [
    ['Cultura que suena: una agenda para descubrir Huancayo', 'cultura-agenda-huancayo', 'Ideas ficticias para explorar la escena cultural local desde la radio.', 'Una selección editorial de demostración reúne lecturas, música y encuentros culturales imaginarios para probar tarjetas con distintos ritmos de lectura.', 'Cultura'],
    ['Canciones que acompañan las mañanas de Rumbo', 'canciones-mananas-rumbo', 'Una mirada ficticia a los sonidos que despiertan la ciudad.', 'Esta nota de demostración presenta una conversación sobre memoria musical, repertorios populares y la compañía que una emisora ofrece al comenzar el día.', 'Música'],
    ['Historias de barrio para conversar al aire', 'historias-barrio-aire', 'Relatos locales ficticios para evaluar contenidos comunitarios.', 'El equipo editorial imagina una serie de conversaciones con vecinos y organizaciones para mostrar cómo una radio puede abrir espacios de escucha y participación.', 'Comunidad'],
    ['Detrás de una canción: producción y memoria radial', 'detras-cancion-memoria-radial', 'Un recorrido ficticio por los oficios que sostienen una transmisión.', 'Desde la selección musical hasta la operación técnica, esta pieza de demostración explica el trabajo cotidiano que convierte una idea en compañía para la audiencia.', 'Radio'],
    ['Una tarde de clásicos para compartir en familia', 'tarde-clasicos-familia', 'Contenido ficticio para una edición musical de fin de semana.', 'La propuesta reúne canciones conocidas, dedicatorias y pausas breves para evaluar una noticia de extensión media con tono cercano y familiar.', 'Entretenimiento'],
    ['Voces jóvenes, nuevas preguntas para la ciudad', 'voces-jovenes-ciudad', 'Una conversación ficticia sobre participación y futuro.', 'Esta historia de demostración presenta preguntas de estudiantes y respuestas abiertas para probar cómo conviven un resumen breve y un cuerpo editorial más desarrollado.', 'Comunidad'],
    ['La cabina también cuenta historias', 'cabina-cuenta-historias', 'Un retrato ficticio de los momentos que no salen al aire.', 'Micrófonos, libretas y decisiones de producción forman parte de una escena imaginaria que ayuda a revisar imágenes opcionales y lectura accesible.', 'Radio'],
    ['Música popular y recuerdos del Valle del Mantaro', 'musica-recuerdos-valle-mantaro', 'Una nota ficticia sobre memoria, territorio y canciones.', 'El texto propone una conversación respetuosa sobre las melodías que acompañan distintas generaciones, sin presentar hechos ni declaraciones reales.', 'Música'],
    ['Agenda cultural de demostración para el domingo', 'agenda-cultural-domingo', 'Una guía ficticia para probar fechas y estados editoriales.', 'La edición dominical reúne recomendaciones imaginarias de lectura, música y actividades comunitarias con un formato breve para dispositivos pequeños.', 'Cultura'],
];
foreach ($additionalNews as $index => [$title, $slug, $summary, $body, $category]) {
    $records['news'][] = ['title' => '[DEMO] ' . $title, 'slug' => 'demo-nota-editorial-' . ($index + 4), 'summary' => $summary, 'body' => $body, 'category' => $category, 'status' => 'published', 'published_at' => '2026-02-' . str_pad((string) ($index + 4), 2, '0', STR_PAD_LEFT) . ' 09:00:00', 'image_path' => null, 'image_alt' => null];
}
$additionalTeam = [
    ['Diego Ramírez', 'Locutor', 'Rumbo Mañanero', 'Acompaña el inicio del día con información, música y una conversación cercana.'],
    ['Valeria Torres', 'Locutora', 'Mañanas con corazón', 'Conduce una franja musical pensada para descubrir historias y dedicatorias.'],
    ['Andrés Mendoza', 'Conductor', 'Conexión musical', 'Ordena la tarde con entrevistas ficticias, novedades y participación de la audiencia.'],
    ['Camila Vargas', 'Conductora', 'Rumbo en comunidad', 'Presenta contenidos de servicio y preguntas que invitan a escuchar distintas voces.'],
    ['Sebastián Rojas', 'Productor', 'Detrás de la señal', 'Coordina guiones, música y tiempos para que cada bloque llegue con claridad.'],
    ['Lucía Fernández', 'Editora', 'Historias de la radio', 'Cuida el lenguaje y la selección de contenidos para una experiencia comprensible.'],
];
foreach ($additionalTeam as $index => [$name, $role, $program, $bio]) {
    $records['team_members'][] = ['name' => '[DEMO] ' . $name, 'role' => $role, 'program_name' => $program, 'bio' => $bio, 'photo_path' => null, 'facebook_url' => null, 'instagram_url' => null, 'is_active' => 1, 'display_order' => 9013 + $index];
}
$additionalBanners = [
    ['Agenda musical del fin de semana', 'Una selección para acompañar cada momento.', '/en-vivo/', 'home_middle'],
    ['Historias que nos acercan', 'Contenido local ficticio para la comunidad.', '/noticias/', 'home_middle'],
    ['La tarde tiene su propia banda sonora', 'Música y compañía en Radio Rumbo.', '/programacion/', 'home_middle'],
    ['Rumbo en familia', 'Un espacio para compartir canciones y recuerdos.', '/equipo/', 'home_middle'],
    ['Señal abierta, conversación cercana', 'Descubre la programación de demostración.', '/en-vivo/', 'home_hero'],
];
foreach ($additionalBanners as $index => [$title, $subtitle, $link, $position]) {
    $records['banners'][] = ['title' => '[DEMO] ' . $title, 'subtitle' => $subtitle, 'image_path' => null, 'link_url' => $link, 'position' => $position, 'status' => 'inactive', 'start_at' => null, 'end_at' => null, 'display_order' => 9014 + $index];
}
$records['urgent_notices'] = [
    ['title' => '[DEMO] Aviso de prueba', 'message' => 'Aviso local para verificar la barra informativa.', 'type' => 'info', 'status' => 'active', 'start_at' => '2026-01-01 00:00:00', 'end_at' => '2030-01-01 00:00:00', 'display_order' => 9001],
    ['title' => '[DEMO] Aviso archivado', 'message' => 'No debe aparecer en el frontend publico.', 'type' => 'event', 'status' => 'archived', 'start_at' => null, 'end_at' => null, 'display_order' => 9002],
    ['title' => '[DEMO] Aviso futuro', 'message' => 'Aviso local fuera de la ventana actual.', 'type' => 'warning', 'status' => 'inactive', 'start_at' => null, 'end_at' => null, 'display_order' => 9003],
];

foreach ($records as $table => $items) {
    printf("%s: %d registros previstos\n", $table, count($items));
}
printf("users: %d usuarios demo externos previstos\n", count($seedUsers));
echo "Cobertura prevista:\n";
foreach ($coverage as $day => $result) {
    printf("  %s: %.2f horas, %d minutos sin cubrir, %d solapamientos\n", $day, $result['hours'], $result['gaps'], $result['overlaps']);
}
echo $coverageSafe ? "Parrilla demo sin huecos ni solapamientos previstos.\n" : "ADVERTENCIA: la parrilla demo presenta huecos o solapamientos.\n";
if ($preview) {
    try {
        $schemaDatabase = Database::connection()->query('SELECT DATABASE()')->fetchColumn();
        if (!in_array($schemaDatabase, ['radio_rumbo', 'radio_rumbo_e2e'], true)) {
            echo "Validacion de esquema no realizada: la conexion no apunta a una base Radio Rumbo permitida.\n";
        } else {
            $required = [
                'roles' => ['name'],
                'users' => ['role_id', 'name', 'email', 'password_hash', 'status'],
                'programs' => ['name', 'slug', 'description', 'host_name', 'day_of_week', 'start_time', 'end_time', 'category', 'is_active', 'display_order'],
                'news' => ['title', 'slug', 'summary', 'body', 'category', 'status', 'published_at', 'image_path', 'image_alt'],
                'team_members' => ['name', 'role', 'program_name', 'bio', 'photo_path', 'facebook_url', 'instagram_url', 'is_active', 'display_order'],
                'banners' => ['title', 'subtitle', 'image_path', 'link_url', 'position', 'status', 'start_at', 'end_at', 'display_order'],
                'urgent_notices' => ['title', 'message', 'type', 'status', 'start_at', 'end_at', 'display_order'],
            ];
            foreach ($required as $table => $columns) {
                $check = Database::connection()->prepare('SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table');
                $check->execute(['table' => $table]);
                $available = array_map('strval', $check->fetchAll(PDO::FETCH_COLUMN));
                $missing = array_diff($columns, $available);
                if ($available === [] && $table === 'urgent_notices') { echo "Validacion: urgent_notices ausente; se omitira.\n"; continue; }
                if ($available === [] || $missing !== []) { throw new RuntimeException('Esquema incompatible en ' . $table . '; faltan: ' . implode(', ', $missing) . '.'); }
            }
            echo "Validacion de esquema MySQL: compatible.\n";

            if ($localPreview) {
                $connection = Database::connection();
                echo "Analisis local de registros existentes (sin escrituras):\n";
                foreach (['news' => 'title', 'team_members' => 'name', 'banners' => 'title'] as $table => $column) {
                    $statement = $connection->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} LIKE :marker");
                    $statement->execute(['marker' => '[DEMO]%']);
                    $total = (int) $connection->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
                    echo "  {$table}: " . (int) $statement->fetchColumn() . " demo / {$total} total\n";
                }
                $programDemo = $connection->query("SELECT COUNT(*) FROM programs WHERE name LIKE '[DEMO]%'")->fetchColumn();
                $programTotal = $connection->query('SELECT COUNT(*) FROM programs')->fetchColumn();
                echo "  programs: {$programDemo} demo / {$programTotal} total\n";

                $conflicts = 0;
                $programConflict = $connection->prepare(
                    'SELECT COUNT(*) FROM programs
                     WHERE slug = :slug AND name NOT LIKE :marker'
                );
                foreach ($records['programs'] as $program) {
                    $programConflict->execute(['slug' => $program['slug'], 'marker' => '[DEMO]%']);
                    $conflicts += (int) $programConflict->fetchColumn();
                }
                $newsConflict = $connection->prepare(
                    'SELECT COUNT(*) FROM news
                     WHERE slug = :slug AND title NOT LIKE :marker'
                );
                foreach ($records['news'] as $news) {
                    $newsConflict->execute(['slug' => $news['slug'], 'marker' => '[DEMO]%']);
                    $conflicts += (int) $newsConflict->fetchColumn();
                }
                $teamConflict = $connection->prepare(
                    'SELECT COUNT(*) FROM team_members
                     WHERE name = :name AND name NOT LIKE :marker'
                );
                foreach ($records['team_members'] as $member) {
                    $teamConflict->execute(['name' => $member['name'], 'marker' => '[DEMO]%']);
                    $conflicts += (int) $teamConflict->fetchColumn();
                }
                $bannerConflict = $connection->prepare(
                    'SELECT COUNT(*) FROM banners
                     WHERE title = :title AND title NOT LIKE :marker'
                );
                foreach ($records['banners'] as $banner) {
                    $bannerConflict->execute(['title' => $banner['title'], 'marker' => '[DEMO]%']);
                    $conflicts += (int) $bannerConflict->fetchColumn();
                }
                echo "  conflictos de identidad: {$conflicts}\n";

                $overlap = $connection->prepare(
                    'SELECT COUNT(*) FROM programs
                     WHERE is_active = 1 AND name NOT LIKE :marker
                       AND day_of_week = :day AND start_time < :end_time AND end_time > :start_time'
                );
                $scheduleConflicts = 0;
                foreach ($records['programs'] as $program) {
                    if ((int) $program['is_active'] !== 1) {
                        continue;
                    }
                    $overlap->execute([
                        'marker' => '[DEMO]%', 'day' => $program['day_of_week'],
                        'start_time' => $program['start_time'], 'end_time' => $program['end_time'],
                    ]);
                    $scheduleConflicts += (int) $overlap->fetchColumn();
                }
                echo "  solapamientos con programación no demo: {$scheduleConflicts}\n";
                echo $seedUsers === []
                    ? "  cuentas externas: no configuradas; no se crearán usuarios.\n"
                    : "  cuentas externas previstas: " . count($seedUsers) . " (no se modificarán usuarios existentes).\n";
                echo $conflicts === 0 && $scheduleConflicts === 0
                    ? "Vista previa local sin conflictos detectados.\n"
                    : "ADVERTENCIA: revise conflictos antes de preparar una carga local.\n";
            }
        }
    } catch (Throwable $exception) {
        echo "Validacion de esquema no realizada: " . $exception->getMessage() . "\n";
        echo "La vista previa de datos no implica compatibilidad estructural.\n";
        echo "Vista previa detenida; no se modificó la base de datos.\n";
        exit(2);
    }
    echo "Vista previa completada; no se modificó la base de datos.\n";
    exit(0);
}

if ($apply && $env('DEMO_SEED_ALLOW_WRITE') !== '1') {
    fwrite(STDERR, "Abortado: la aplicación requiere DEMO_SEED_ALLOW_WRITE=1 en la instancia E2E desechable.\n");
    exit(1);
}

$pdo = Database::connection();
$database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
if ($apply && $database !== 'radio_rumbo_e2e') {
    throw new RuntimeException('Abortado: la conexión no apunta a radio_rumbo_e2e.');
}
if ($localResetApply && $database !== 'radio_rumbo') {
    throw new RuntimeException('Abortado: la conexión no apunta a radio_rumbo.');
}

$storedMedia = [];
$oldLocalMedia = [];
try {
$mediaService = new \App\Services\MediaImageService();
if ($localResetApply) {
    foreach ([
        ['news', 'image_path', \App\Services\ImagePolicy::news()],
        ['team_members', 'photo_path', \App\Services\ImagePolicy::team()],
        ['banners', 'image_path', \App\Services\ImagePolicy::banners()],
    ] as [$table, $column, $policy]) {
        $statement = $pdo->query("SELECT `$column` FROM `$table` WHERE `$column` IS NOT NULL AND `$column` <> ''");
        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $reference) {
            if (is_string($reference) && $reference !== '') {
                $oldLocalMedia[$reference] = $policy;
            }
        }
    }
}
$mediaRootInput = $env('DEMO_SEED_MEDIA_DIR');
if ($mediaRootInput !== '') {
    $mediaRoot = realpath($mediaRootInput);
    if ($mediaRoot === false || !is_dir($mediaRoot)) {
        throw new RuntimeException('DEMO_SEED_MEDIA_DIR no es un directorio válido.');
    }

    $mediaService = new \App\Services\MediaImageService();
    $existingNews = $pdo->prepare('SELECT COUNT(*) FROM news WHERE slug = :slug');
    $existingTeam = $pdo->prepare('SELECT COUNT(*) FROM team_members WHERE name = :name');
    $existingBanners = $pdo->prepare('SELECT COUNT(*) FROM banners WHERE title = :title');
    $safeSource = static function (string $root, string $candidate): ?string {
        $resolved = realpath($candidate);
        if ($resolved === false || !is_file($resolved) || !str_starts_with($resolved, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $resolved;
    };

    $wallpapers = glob($mediaRoot . '/WLP/*.jpg') ?: [];
    $wallpaperSources = [];
    foreach ($wallpapers as $wallpaper) {
        $source = $safeSource($mediaRoot, $wallpaper);
        $dimensions = $source !== null ? @getimagesize($source) : false;
        if (
            $source !== null && (filesize($source) ?: 0) <= 5242880 && is_array($dimensions)
            && (int) $dimensions[0] <= 4000 && (int) $dimensions[1] <= 4000
            && ((int) $dimensions[0] * (int) $dimensions[1]) <= 8000000
        ) {
            $wallpaperSources[] = $source;
        }
    }
    $newsSource = $wallpaperSources[0] ?? null;
    if ($newsSource !== null) {
        $existingNews->execute(['slug' => $records['news'][0]['slug']]);
        if ((int) $existingNews->fetchColumn() === 0) {
            $storedMedia[] = $mediaService->importLocal($newsSource, \App\Services\ImagePolicy::news());
            $records['news'][0]['image_path'] = $storedMedia[array_key_last($storedMedia)];
            $records['news'][0]['image_alt'] = 'Imagen de demostración editorial';
        }
    }

    foreach (glob($mediaRoot . '/avatars/avatar-*.png') ?: [] as $index => $avatar) {
        if (!isset($records['team_members'][$index])) {
            break;
        }
        $source = $safeSource($mediaRoot, $avatar);
        if ($source === null) {
            continue;
        }
        $existingTeam->execute(['name' => $records['team_members'][$index]['name']]);
        if ((int) $existingTeam->fetchColumn() > 0) {
            continue;
        }
        $storedMedia[] = $mediaService->importLocal($source, \App\Services\ImagePolicy::team());
        $records['team_members'][$index]['photo_path'] = $storedMedia[array_key_last($storedMedia)];
    }

    foreach (array_slice($wallpaperSources, 0, 2) as $index => $source) {
        if (!isset($records['banners'][$index])) {
            break;
        }
        $existingBanners->execute(['title' => $records['banners'][$index]['title']]);
        if ((int) $existingBanners->fetchColumn() > 0) {
            continue;
        }
        $storedMedia[] = $mediaService->importLocal($source, \App\Services\ImagePolicy::banners());
        $records['banners'][$index]['image_path'] = $storedMedia[array_key_last($storedMedia)];
    }
}
} catch (Throwable $exception) {
    if ($storedMedia !== []) {
        $mediaService ??= new \App\Services\MediaImageService();
        foreach ($storedMedia as $reference) {
            $policy = str_starts_with($reference, 'private://news/')
                ? \App\Services\ImagePolicy::news()
                : (str_contains($reference, '/team/') ? \App\Services\ImagePolicy::team() : \App\Services\ImagePolicy::banners());
            $mediaService->removeIfOwned($reference, $policy);
        }
    }
    throw $exception;
}

$pdo->beginTransaction();
try {
    $inserted = 0;
    $skipped = 0;
    $reconciled = 0;
    if ($localResetApply) {
        foreach (['podcasts', 'news', 'programs', 'team_members', 'banners', 'urgent_notices', 'contact_messages'] as $table) {
            $exists = (int) $pdo->query(
                'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ' . $pdo->quote($table)
            )->fetchColumn();
            if ($exists === 1) {
                $pdo->exec("DELETE FROM `$table`");
            }
        }
    }
    if ($seedUsers !== []) {
        /** @var array<string, int|string> $roleRows */
        $roleRows = $pdo->query('SELECT name, id FROM roles')->fetchAll(PDO::FETCH_KEY_PAIR);
        $findUser = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $insertUser = $pdo->prepare(
            'INSERT INTO users (role_id, name, email, password_hash, status)
             VALUES (:role_id, :name, :email, :password_hash, :status)'
        );
        foreach ($seedUsers as $user) {
            $roleId = $roleRows[$user['role']] ?? null;
            if ($roleId === null) {
                throw new RuntimeException('Falta el rol requerido para un usuario demo.');
            }
            $findUser->execute(['email' => $user['email']]);
            if ($findUser->fetchColumn() !== false) {
                $skipped++;
                continue;
            }
            $insertUser->execute([
                'role_id' => (int) $roleId,
                'name' => $user['name'],
                'email' => $user['email'],
                'password_hash' => $user['password_hash'],
                'status' => 'active',
            ]);
            $inserted++;
        }
    }
    $reconcile = $pdo->prepare('UPDATE programs SET day_of_week = :day_of_week, start_time = :start_time, end_time = :end_time WHERE slug = :slug AND name LIKE :demo_name');
    foreach ($demoReconciliation as $slug => $schedule) {
        $reconcile->execute($schedule + ['slug' => $slug, 'demo_name' => '[DEMO]%']);
        $reconciled += $reconcile->rowCount();
    }
    $reconcileProgram = $pdo->prepare(
        'UPDATE programs
         SET name = :name, description = :description, host_name = :host_name,
             day_of_week = :day_of_week, start_time = :start_time, end_time = :end_time,
             category = :category, is_active = :is_active, display_order = :display_order
         WHERE slug = :slug AND name LIKE :demo_name'
    );
    foreach ($records['programs'] as $row) {
        $reconcileProgram->execute($row + ['demo_name' => '[DEMO]%']);
        $reconciled += $reconcileProgram->rowCount();
    }
    $reconcileNews = $pdo->prepare(
        'UPDATE news
         SET title = :title, summary = :summary, body = :body, category = :category,
             status = :status, published_at = :published_at, image_alt = :image_alt
         WHERE slug = :slug AND title LIKE :demo_title'
    );
    foreach ($records['news'] as $row) {
        $reconcileNews->execute([
            'title' => $row['title'], 'summary' => $row['summary'], 'body' => $row['body'],
            'category' => $row['category'], 'status' => $row['status'],
            'published_at' => $row['published_at'], 'image_alt' => $row['image_alt'],
            'slug' => $row['slug'], 'demo_title' => '[DEMO]%'
        ]);
        $reconciled += $reconcileNews->rowCount();
    }
    $reconcileTeam = $pdo->prepare(
        'UPDATE team_members
         SET name = :name, role = :role, program_name = :program_name, bio = :bio,
             is_active = :is_active
         WHERE display_order = :display_order AND name LIKE :demo_name'
    );
    foreach ($records['team_members'] as $row) {
        $reconcileTeam->execute([
            'name' => $row['name'], 'role' => $row['role'], 'program_name' => $row['program_name'],
            'bio' => $row['bio'], 'is_active' => $row['is_active'],
            'display_order' => $row['display_order'], 'demo_name' => '[DEMO]%'
        ]);
        $reconciled += $reconcileTeam->rowCount();
    }
    $reconcileBanner = $pdo->prepare(
        'UPDATE banners
         SET title = :title, subtitle = :subtitle, link_url = :link_url, position = :position,
             status = :status, start_at = :start_at, end_at = :end_at
         WHERE display_order = :display_order AND title LIKE :demo_title'
    );
    foreach ($records['banners'] as $row) {
        $reconcileBanner->execute([
            'title' => $row['title'], 'subtitle' => $row['subtitle'], 'link_url' => $row['link_url'],
            'position' => $row['position'], 'status' => $row['status'], 'start_at' => $row['start_at'],
            'end_at' => $row['end_at'], 'display_order' => $row['display_order'], 'demo_title' => '[DEMO]%'
        ]);
        $reconciled += $reconcileBanner->rowCount();
    }
    $program = $pdo->prepare('INSERT INTO programs (name, slug, description, host_name, day_of_week, start_time, end_time, category, is_active, display_order) SELECT :name, :slug, :description, :host_name, :day_of_week, :start_time, :end_time, :category, :is_active, :display_order FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM programs WHERE slug = :slug_check)');
    foreach ($records['programs'] as $row) {
        $params = $row + ['slug_check' => $row['slug']];
        $program->execute($params);
        $program->rowCount() === 1 ? $inserted++ : $skipped++;
    }
    $news = $pdo->prepare('INSERT INTO news (title, slug, summary, body, category, status, published_at, image_path, image_alt) SELECT :title, :slug, :summary, :body, :category, :status, :published_at, :image_path, :image_alt FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM news WHERE slug = :slug_check)');
    foreach ($records['news'] as $row) {
        $news->execute($row + ['slug_check' => $row['slug']]);
        $news->rowCount() === 1 ? $inserted++ : $skipped++;
    }
    $team = $pdo->prepare('INSERT INTO team_members (name, role, program_name, bio, photo_path, facebook_url, instagram_url, is_active, display_order) SELECT :name, :role, :program_name, :bio, :photo_path, :facebook_url, :instagram_url, :is_active, :display_order FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM team_members WHERE name = :name_check)');
    foreach ($records['team_members'] as $row) {
        $team->execute($row + ['name_check' => $row['name']]);
        $team->rowCount() === 1 ? $inserted++ : $skipped++;
    }
    $banner = $pdo->prepare('INSERT INTO banners (title, subtitle, image_path, link_url, position, status, start_at, end_at, display_order) SELECT :title, :subtitle, :image_path, :link_url, :position, :status, :start_at, :end_at, :display_order FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM banners WHERE title = :title_check)');
    foreach ($records['banners'] as $row) {
        $banner->execute([
            'title' => $row['title'],
            'subtitle' => $row['subtitle'],
            'image_path' => $row['image_path'],
            'link_url' => $row['link_url'],
            'position' => $row['position'],
            'status' => $row['status'],
            'start_at' => $row['start_at'],
            'end_at' => $row['end_at'],
            'display_order' => $row['display_order'],
            'title_check' => $row['title'],
        ]);
        $banner->rowCount() === 1 ? $inserted++ : $skipped++;
    }
    $tableExists = (bool) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'urgent_notices'")->fetchColumn();
    if ($tableExists) {
        $notice = $pdo->prepare('INSERT INTO urgent_notices (title, message, type, status, start_at, end_at, display_order) SELECT :title, :message, :type, :status, :start_at, :end_at, :display_order FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM urgent_notices WHERE title = :title_check)');
        foreach ($records['urgent_notices'] as $row) {
            $notice->execute($row + ['title_check' => $row['title']]);
            $notice->rowCount() === 1 ? $inserted++ : $skipped++;
        }
    } else {
        echo "Avisos urgentes omitidos: la tabla urgent_notices no existe en la base conectada.\n";
    }
    $pdo->commit();
    printf("%s completada: %d insertados, %d omitidos.\n", $localResetApply ? 'Reinicialización local' : 'Aplicación E2E', $inserted, $skipped);
    if ($localResetApply && $oldLocalMedia !== []) {
        foreach ($oldLocalMedia as $reference => $policy) {
            if ($mediaService->removeIfOwned($reference, $policy)) {
                echo "Recurso multimedia demo eliminado de forma segura.\n";
            }
        }
    }
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($storedMedia !== []) {
        $mediaService ??= new \App\Services\MediaImageService();
        foreach ($storedMedia as $reference) {
            $policy = str_starts_with($reference, 'private://news/')
                ? \App\Services\ImagePolicy::news()
                : (str_contains($reference, '/team/') ? \App\Services\ImagePolicy::team() : \App\Services\ImagePolicy::banners());
            $mediaService->removeIfOwned($reference, $policy);
        }
    }
    throw $exception;
}
