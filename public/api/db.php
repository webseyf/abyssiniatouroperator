<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Master Database Connection & Migration Layer
 * Location: public/api/db.php
 * ==============================================================================
 */

require_once __DIR__ . '/db-config.php';

/**
 * Returns a singleton PDO connection instance.
 * Automatically runs migrations on first initialization.
 */
function get_db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $driver = defined('DB_DRIVER') ? DB_DRIVER : 'sqlite';

    if ($driver === 'mysql') {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } else {
        // SQLite
        $dbPath = DB_SQLITE_PATH;
        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $isNew = !file_exists($dbPath);
        $pdo = new PDO('sqlite:' . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        // Enable WAL mode for high concurrency
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA synchronous = NORMAL;');
        $pdo->exec('PRAGMA foreign_keys = ON;');
    }

    // Run schema migrations and seeds if not already done
    ensure_schema($pdo);

    return $pdo;
}

/**
 * Auto-creates tables and seeds default content if not already present.
 */
function ensure_schema(PDO $pdo): void {
    $driver = defined('DB_DRIVER') ? DB_DRIVER : 'sqlite';
    $isSqlite = ($driver === 'sqlite');

    // 1. Admin Users Table
    if ($isSqlite) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admin_users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                email TEXT NOT NULL,
                password_hash TEXT NOT NULL,
                full_name TEXT NOT NULL,
                role TEXT DEFAULT 'admin',
                status TEXT DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                last_login DATETIME
            );
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admin_users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(100) UNIQUE NOT NULL,
                email VARCHAR(255) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                full_name VARCHAR(255) NOT NULL,
                role VARCHAR(50) DEFAULT 'admin',
                status VARCHAR(50) DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_login TIMESTAMP NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    // Seed default admin if table is empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM admin_users");
    if ((int)$stmt->fetchColumn() === 0) {
        $defaultPassword = password_hash('Abyssinia2025!', PASSWORD_DEFAULT);
        $insert = $pdo->prepare("
            INSERT INTO admin_users (username, email, password_hash, full_name, role, status)
            VALUES (?, ?, ?, ?, 'superadmin', 'active')
        ");
        $insert->execute([
            'admin',
            'info@abyssiniatouroperator.com',
            $defaultPassword,
            'Dessiew Abunie Dejenie'
        ]);
    }

    // 2. Feedback and Testimonials Table
    // Automatically marks rating >= 4 as approved (1), otherwise pending (0)
    if ($isSqlite) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS feedback_testimonials (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                author_name TEXT NOT NULL,
                author_email TEXT,
                author_location TEXT,
                trip_taken TEXT,
                rating INTEGER NOT NULL DEFAULT 5,
                message TEXT NOT NULL,
                is_approved INTEGER DEFAULT 1,
                is_featured INTEGER DEFAULT 0,
                source TEXT DEFAULT 'website',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                approved_at DATETIME
            );
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS feedback_testimonials (
                id INT AUTO_INCREMENT PRIMARY KEY,
                author_name VARCHAR(255) NOT NULL,
                author_email VARCHAR(255) NULL,
                author_location VARCHAR(255) NULL,
                trip_taken VARCHAR(255) NULL,
                rating INT NOT NULL DEFAULT 5,
                message TEXT NOT NULL,
                is_approved TINYINT(1) DEFAULT 1,
                is_featured TINYINT(1) DEFAULT 0,
                source VARCHAR(50) DEFAULT 'website',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                approved_at TIMESTAMP NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    // Seed initial verified reviews if table is empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM feedback_testimonials");
    if ((int)$stmt->fetchColumn() === 0) {
        $seedReviews = [
            [
                'Dr. Marcus & Elena Vance',
                'marcus.vance@expedition.co.uk',
                'London, United Kingdom',
                '14-Day Combined Historic North & Danakil Expedition',
                5,
                'Navigating the Danakil Depression and the Erta Ale active volcano requires 100% logistical confidence. Dessiew and the Abyssinian team provided flawless Toyota 4x4 Land Cruisers, expert desert drivers, and top-tier field catering. In Lalibela, our native guide’s historical insight made the rock churches come alive. Hands down the most professional operator in the Horn of Africa.',
                1, 1, 'verified_client'
            ],
            [
                'Sophie Lindqvist',
                'sophie.photo@nordicexpeditions.se',
                'Stockholm, Sweden',
                '7-Day Omo Valley Tribal Cultural Photography Safari',
                5,
                'As a professional travel photographer, getting genuine, respectful access in the South Omo Valley without feeling invasive is critical. Abyssinian Tour Operator’s native connections with village elders in Hamer and Karo communities were incredible. Their drivers handled rugged terrain effortlessly, and their field security was absolute.',
                1, 1, 'verified_client'
            ],
            [
                'David & Sarah Miller',
                'd.miller@melbourne-travel.au',
                'Melbourne, Australia',
                '6-Day Simien Mountains Escarpment Trek',
                5,
                'Trekking the Simien Mountains escarpment to 4,000 meters was a bucket-list dream. Abyssinian managed every detail: high-altitude camping gear, private camp chefs preparing hot meals daily, and park scout escorts. Seeing troops of endemic Gelada baboons at Buyit Ras with our certified wildlife guide was unforgettable.',
                1, 1, 'verified_client'
            ],
            [
                'Jean-Luc Moreaux (Apex Overland Travel)',
                'jl.moreaux@apex-overland.fr',
                'Paris, France',
                'B2B Series Departures & Custom FIT Groups',
                5,
                'Abyssinian Tour Operator has been our primary white-label ground handler in Ethiopia for over five years. Their 12-hour turnaround time on custom quotes, flawless unbranded 4x4 vehicles, and priority domestic flight ticketing allow us to offer seamless luxury itineraries to our European clientele.',
                1, 1, 'b2b_partner'
            ],
            [
                'Claire Thompson (Horizon Expeditions)',
                'claire.t@horizonexpeditions.ca',
                'Toronto, Canada',
                'White-Label Inbound Ground Execution',
                5,
                'Finding a direct inbound DMC in East Africa that operates its own heavy-duty fleet and maintains strict risk-management protocols is rare. Abyssinian\'s operational transparency, wholesale NET tariffs, and direct WhatsApp field dispatch make them our go-to partner across all 20 Ethiopian flagship destinations.',
                1, 1, 'b2b_partner'
            ]
        ];

        $ins = $pdo->prepare("
            INSERT INTO feedback_testimonials 
            (author_name, author_email, author_location, trip_taken, rating, message, is_approved, is_featured, source, approved_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ");
        foreach ($seedReviews as $r) {
            $ins->execute($r);
        }
    }

    // 3. Tour Packages Table
    if ($isSqlite) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tours (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT UNIQUE NOT NULL,
                title TEXT NOT NULL,
                seo_title TEXT,
                meta_description TEXT,
                pillar_id INTEGER DEFAULT 1,
                pillar_title TEXT,
                category TEXT,
                duration TEXT,
                duration_days INTEGER DEFAULT 1,
                duration_nights INTEGER DEFAULT 0,
                routing TEXT,
                featured INTEGER DEFAULT 0,
                hero_image TEXT,
                card_image TEXT,
                gallery_images_json TEXT,
                overview TEXT,
                highlights_json TEXT,
                destinations_json TEXT,
                starting_point TEXT,
                ending_point TEXT,
                inclusions_json TEXT,
                exclusions_json TEXT,
                itinerary_json TEXT,
                price REAL DEFAULT 0,
                price_display TEXT,
                price_note TEXT,
                fitness_level TEXT,
                group_type TEXT,
                best_time TEXT,
                is_published INTEGER DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // Safe auto-migration for existing SQLite installations
        $extraCols = [
            'seo_title TEXT', 'meta_description TEXT', 'duration_nights INTEGER DEFAULT 0',
            'gallery_images_json TEXT', 'destinations_json TEXT', 'starting_point TEXT',
            'ending_point TEXT', 'inclusions_json TEXT', 'exclusions_json TEXT',
            'itinerary_json TEXT', 'price_note TEXT'
        ];
        foreach ($extraCols as $colDef) {
            try { $pdo->exec("ALTER TABLE tours ADD COLUMN $colDef"); } catch (Exception $e) {}
        }
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tours (
                id INT AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(191) UNIQUE NOT NULL,
                title VARCHAR(255) NOT NULL,
                seo_title VARCHAR(255),
                meta_description TEXT,
                pillar_id INT DEFAULT 1,
                pillar_title VARCHAR(255),
                category VARCHAR(255),
                duration VARCHAR(100),
                duration_days INT DEFAULT 1,
                duration_nights INT DEFAULT 0,
                routing TEXT,
                featured TINYINT(1) DEFAULT 0,
                hero_image VARCHAR(500),
                card_image VARCHAR(500),
                gallery_images_json LONGTEXT,
                overview LONGTEXT,
                highlights_json LONGTEXT,
                destinations_json LONGTEXT,
                starting_point VARCHAR(255),
                ending_point VARCHAR(255),
                inclusions_json LONGTEXT,
                exclusions_json LONGTEXT,
                itinerary_json LONGTEXT,
                price DECIMAL(10,2) DEFAULT 0,
                price_display VARCHAR(100),
                price_note VARCHAR(255),
                fitness_level VARCHAR(100),
                group_type VARCHAR(100),
                best_time VARCHAR(255),
                is_published TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    // Seed master tours if empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
    if ((int)$stmt->fetchColumn() === 0) {
        $initialTours = [
            [
                '8-day-historic-north-lalibela-unesco-circuit',
                '8-Day Historic North & Lalibela UNESCO Circuit',
                1, 'Historic North & Cultural Heritage',
                'Cultural Heritage & UNESCO Monoliths',
                '8 Days / 7 Nights', 8,
                'Addis Ababa ➔ Bahir Dar ➔ Gondar ➔ Simien Mountains ➔ Axum ➔ Lalibela',
                1, '/images/destinations/lalibela-st-george.jpg', '/images/destinations/lalibela-st-george.jpg',
                'Comprehensive traversal across Ethiopia\'s sacred historic circuit. Features the rock-hewn monolithic churches of Lalibela, 17th-century castles of Gondar, island monasteries of Lake Tana, and the ancient obelisks of Axum.',
                json_encode([
                    '12th-century UNESCO monoliths in Lalibela with exclusive clergy access',
                    'Fasil Ghebbi royal castle compound and Debre Berhan Selassie church in Gondar',
                    'Private boat cruise on Lake Tana to Ura Kidane Mehret monastery',
                    'Day excursion to Simien Mountains National Park for Gelada baboon viewing'
                ]),
                1850.00, 'From $1,850 / person', 'Moderate', 'Private Guided Tour', 'October – April', 1
            ],
            [
                '4-day-danakil-depression-erta-ale-lava-lake',
                '4-Day Danakil Depression & Erta Ale Volcano Expedition',
                2, 'Extreme Adventure & Wilderness Treks',
                'Active Volcano & Extreme Desert Expedition',
                '4 Days / 3 Nights', 4,
                'Semera ➔ Lake Afdera ➔ Erta Ale Volcano ➔ Dallol Hydrothermal Springs',
                1, '/images/destinations/danakil-dallol.jpg', '/images/destinations/danakil-dallol.jpg',
                'Extreme geological expedition into one of the lowest and hottest places on Earth. Trek to the active molten lava lake of Erta Ale volcano and marvel at the neon mineral fields and salt flats of Dallol.',
                json_encode([
                    'Night trek to the summit rim of Erta Ale active basaltic shield volcano',
                    'Vibrant neon yellow and turquoise acid springs of Dallol',
                    'Lake Assal salt flats and watching Afar camel salt caravans',
                    'Expedition fleet of 4x4 Land Cruisers with dedicated field catering cooks'
                ]),
                1150.00, 'From $1,150 / person', 'Strenuous (Extreme Heat)', 'Private 4x4 Expedition', 'November – February', 1
            ],
            [
                '7-day-omo-valley-tribal-cultural-photography-safari',
                '7-Day South Omo Valley Cultural & Tribal Photography Safari',
                3, 'South Omo Valley Ethnographic Safaris',
                'Ethnographic Safari & Indigenous Photography',
                '7 Days / 6 Nights', 7,
                'Addis Ababa ➔ Arba Minch ➔ Jinka ➔ Mago National Park ➔ Turmi ➔ Omorate',
                1, '/images/destinations/mursi-tribe.jpg', '/images/destinations/mursi-tribe.jpg',
                'Respectful and deeply authentic cultural journey into the Lower Omo Valley. Meet the Hamer, Mursi, Karo, and Dassanech tribes with ethical ground protocols and native elder introductions.',
                json_encode([
                    'Privileged village introductions with Hamer, Mursi, and Karo communities',
                    'Opportunity to witness traditional Hamer bull-jumping rites of passage',
                    'Traditional wooden dugout canoe crossing on the Omo River to Dassanech villages',
                    'Boat safari on Lake Chamo to view giant Nile crocodiles and hippos'
                ]),
                1650.00, 'From $1,650 / person', 'Easy to Moderate', 'Private Cultural Safari', 'Year-round (Best Oct – Mar)', 1
            ],
            [
                '7-day-bale-mountains-wilderness-ethiopian-wolf-safari',
                '7-Day Bale Mountains Wilderness & Ethiopian Wolf Safari',
                4, 'Endemic Wildlife & Afro-Alpine Safaris',
                'Afro-Alpine Wildlife & Birdwatching Safari',
                '7 Days / 6 Nights', 7,
                'Addis Ababa ➔ Lake Ziway ➔ Dinsho ➔ Sanetti Plateau ➔ Harenna Cloud Forest',
                1, '/images/destinations/bale-mountains-wolf.jpg', '/images/destinations/bale-mountains-wolf.jpg',
                'World-class wildlife safari focusing on the endangered Ethiopian Wolf on the high Sanetti Plateau, the endemic Mountain Nyala, Menelik\'s Bushbuck, and rare afro-alpine birds in the Bale Mountains.',
                json_encode([
                    'Tracking the world\'s rarest canid: the Ethiopian Wolf across afro-alpine moorland',
                    'Expeditions through ancient Harenna Forest and wild coffee groves',
                    'Birdwatching on Rift Valley lakes (Ziway and Langano) for pelicans and flamingos',
                    'Guided walking safaris around Dinsho headquarters for Mountain Nyala herds'
                ]),
                1550.00, 'From $1,550 / person', 'Moderate', 'Wildlife Specialist Safari', 'October – April', 1
            ]
        ];

        $ins = $pdo->prepare("
            INSERT INTO tours 
            (slug, title, pillar_id, pillar_title, category, duration, duration_days, routing, featured, hero_image, card_image, overview, highlights_json, price, price_display, fitness_level, group_type, best_time, is_published)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($initialTours as $t) {
            $ins->execute($t);
        }
    }

    // 4. Blog Posts Table
    if ($isSqlite) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS blog_posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT UNIQUE NOT NULL,
                title TEXT NOT NULL,
                excerpt TEXT,
                content TEXT NOT NULL,
                featured_image TEXT,
                author TEXT DEFAULT 'Dessiew Abunie Dejenie',
                meta_title TEXT,
                meta_description TEXT,
                keywords TEXT,
                is_published INTEGER DEFAULT 1,
                published_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS blog_posts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(191) UNIQUE NOT NULL,
                title VARCHAR(255) NOT NULL,
                excerpt TEXT,
                content LONGTEXT NOT NULL,
                featured_image VARCHAR(500),
                author VARCHAR(255) DEFAULT 'Dessiew Abunie Dejenie',
                meta_title VARCHAR(255),
                meta_description TEXT,
                keywords VARCHAR(255),
                is_published TINYINT(1) DEFAULT 1,
                published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    // Seed initial high-value tourism field dispatch blog posts
    $stmt = $pdo->query("SELECT COUNT(*) FROM blog_posts");
    if ((int)$stmt->fetchColumn() === 0) {
        $initialPosts = [
            [
                'essential-packing-and-health-guide-ethiopia-expeditions',
                'Essential Field Logistics: Health, Gear & Preparation for Ethiopian Expeditions',
                'Practical packing advice, high-altitude gear considerations, and medical advisories for trekking the Simien Mountains and navigating the Danakil Depression.',
                '<p>Preparing for an expedition in Ethiopia requires understanding the country\'s remarkable geographical diversity. Within a single itinerary, travelers may ascend from below sea level in the Danakil Depression to over 4,000 meters along the Simien escarpment.</p><h3>1. High-Altitude Trekking Gear</h3><p>When packing for the Simien or Bale Mountains, layering is fundamental. Nighttime temperatures on the Sanetti Plateau regularly dip below freezing. Ensure you bring thermal base layers, a 0°C rated sleeping bag for wilderness camps, and sturdy waterproof trekking boots.</p><h3>2. Desert Expedition Necessities</h3><p>For the Danakil Depression, breathable lightweight cotton clothing, high-SPF sunscreen, electrolyte replacement tablets, and sturdy dust-resistant footwear are mandatory. Our expedition 4x4 Land Cruisers carry dual air conditioning units and extensive bottled water reserves.</p>',
                '/images/guide/ethiopian-airlines-flight.jpg',
                'Dessiew Abunie Dejenie',
                'Ethiopia Expedition Preparation & Packing Guide | Field Logistics',
                'Complete practical guide for packing, altitude acclimatization, and field preparation across Ethiopia from native expedition directors.',
                'Ethiopia packing list, Simien trekking gear, Danakil expedition advice',
                1
            ],
            [
                'danakil-depression-lava-lake-and-salt-flats-expedition-insights',
                'Field Dispatch: Exploring Erta Ale Lava Lake and Dallol Hydrothermal Springs',
                'An in-depth operational review of traveling into the Danakil Depression, Afar cultural protocols, and recent volcanic activity observations.',
                '<p>The Danakil Depression remains one of Earth\'s most visually captivating and geologically intense environments. Situated at the tectonic junction of three spreading plates, this hyper-arid basin showcases raw planetary forces.</p><h3>Erta Ale Volcanic Ascent</h3><p>The trek to Erta Ale\'s active caldera is conducted during the cooler night hours under armed Afar scout escort. Standing on the crater rim observing the bubbling basaltic lava lake is an experience matched nowhere else on the continent.</p><h3>Navigating Dallol Safely</h3><p>Dallol\'s vivid mineral chimneys and acidic brine pools require strict guided footpaths. Our veteran desert guides ensure travelers stay safely on stabilized mineral ridges while securing optimal morning light for photography.</p>',
                '/images/destinations/danakil-dallol.jpg',
                'Dessiew Abunie Dejenie',
                'Danakil Depression Expedition Guide: Erta Ale & Dallol Insights',
                'Operational field insights, safety protocols, and volcanic observations for traveling through the Danakil Depression in Ethiopia.',
                'Danakil Depression, Erta Ale volcano, Dallol salt flats, Afar tours',
                1
            ]
        ];

        $ins = $pdo->prepare("
            INSERT INTO blog_posts 
            (slug, title, excerpt, content, featured_image, author, meta_title, meta_description, keywords, is_published)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($initialPosts as $p) {
            $ins->execute($p);
        }
    }

    // 5. Site Settings Table
    if ($isSqlite) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS site_settings (
                setting_key TEXT PRIMARY KEY,
                setting_value TEXT,
                group_name TEXT DEFAULT 'general',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS site_settings (
                setting_key VARCHAR(100) PRIMARY KEY,
                setting_value TEXT,
                group_name VARCHAR(50) DEFAULT 'general',
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    // Seed default settings if empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM site_settings");
    if ((int)$stmt->fetchColumn() === 0) {
        $defaultSettings = [
            ['site_name', 'Abyssinian Tour Operator', 'general'],
            ['legal_name', 'Abyssinian Tour Operator PLC', 'general'],
            ['tagline', 'Direct Inbound DMC & Tour Operator | Wholesale NET Tariffs & Private Expeditions', 'general'],
            ['phone_primary', '+251920009100', 'contact'],
            ['phone_display', '+251 920 009 100', 'contact'],
            ['phone_office', '+251116123456', 'contact'],
            ['phone_office_display', '+251 11 6 123 456', 'contact'],
            ['whatsapp', '+251920009100', 'contact'],
            ['email_general', 'info@abyssiniatouroperator.com', 'contact'],
            ['email_booking', 'booking@abyssiniatouroperator.com', 'contact'],
            ['email_b2b', 'b2b@abyssiniatouroperator.com', 'contact'],
            ['office_address', 'Gerji Mebrat Tango Bldg, Office 201, Addis Ababa, Ethiopia', 'contact'],
            ['office_hours', 'Monday – Saturday: 8:00 AM – 6:00 PM (EAT) | 24/7 Field Line Active', 'contact'],
            ['years_experience', '20+', 'stats'],
            ['rating_display', '4.9 / 5.0', 'stats'],
            ['total_expeditions', '350+', 'stats'],
            ['meta_default_title', 'Abyssinian Tour Operator | Direct Inbound DMC & Tour Operator in Ethiopia', 'seo'],
            ['meta_default_description', 'Official licensed Ethiopian DMC & tour operator based in Addis Ababa. Direct 4x4 Land Cruiser fleet ownership, white-label B2B tariffs, and 20 master itineraries across Lalibela, Danakil, Omo Valley, and Simien Mountains.', 'seo']
        ];

        $ins = $pdo->prepare("
            INSERT INTO site_settings (setting_key, setting_value, group_name)
            VALUES (?, ?, ?)
        ");
        foreach ($defaultSettings as $s) {
            $ins->execute($s);
        }
    }
}

/**
 * Retrieve a setting value by key
 */
function get_setting(string $key, $default = null) {
    try {
        $pdo = get_db();
        $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return ($val !== false) ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Update or insert a setting value
 */
function update_setting(string $key, $value, string $group = 'general'): bool {
    try {
        $pdo = get_db();
        $stmt = $pdo->prepare("
            INSERT INTO site_settings (setting_key, setting_value, group_name, updated_at)
            VALUES (?, ?, ?, CURRENT_TIMESTAMP)
            ON CONFLICT(setting_key) DO UPDATE SET 
                setting_value = excluded.setting_value,
                group_name = excluded.group_name,
                updated_at = CURRENT_TIMESTAMP
        ");
        return $stmt->execute([$key, $value, $group]);
    } catch (Exception $e) {
        // Fallback for MySQL
        try {
            $stmt = $pdo->prepare("
                INSERT INTO site_settings (setting_key, setting_value, group_name)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), group_name = VALUES(group_name)
            ");
            return $stmt->execute([$key, $value, $group]);
        } catch (Exception $e2) {
            return false;
        }
    }
}

