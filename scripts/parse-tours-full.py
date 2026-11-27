import re
import json
import sqlite3

with open('src/data/tours.ts', 'r', encoding='utf-8') as f:
    content = f.read()

# Split tours by "{\n    id:"
chunks = content.split('{\n    id:')

tours = []
for chunk in chunks[1:]:
    chunk = 'id:' + chunk.split('\n  },\n  {')[0]

    def get_str(key, default=''):
        m = re.search(rf'{key}:\s*["\']([^"\']*)["\']', chunk)
        return m.group(1) if m else default

    def get_multiline_str(key, default=''):
        m = re.search(rf'{key}:\s*["\']([\s\S]*?)["\'],\n', chunk)
        return m.group(1).strip() if m else default

    def get_num(key, default=0):
        m = re.search(rf'{key}:\s*(\d+)', chunk)
        return int(m.group(1)) if m else default

    def get_bool(key, default=0):
        m = re.search(rf'{key}:\s*(true|false)', chunk)
        return 1 if m and m.group(1) == 'true' else default

    def get_array(key):
        m = re.search(rf'{key}:\s*\[([\s\S]*?)\]', chunk)
        if not m:
            return []
        items = re.findall(r'["\']([^"\']+)["\']', m.group(1))
        return [i.strip() for i in items if i.strip()]

    slug = get_str('slug')
    title = get_str('title')
    seo_title = get_str('seoTitle', title)
    meta_desc = get_multiline_str('metaDescription', '')
    pillar_id = get_num('pillarId', 1)
    pillar_title = get_str('pillarTitle', 'Historic North & Cultural Heritage')
    category = get_str('category', '')
    duration = get_str('duration', '')
    duration_days = get_num('durationDays', 1)
    duration_nights = get_num('durationNights', 0)
    routing = get_str('routing', '')
    featured = get_bool('featured', 0)
    hero_image = get_str('heroImage', '')
    card_image = get_str('cardImage', hero_image)
    gallery_images = get_array('galleryImages')
    if not gallery_images and hero_image:
        gallery_images = [hero_image]
    overview = get_multiline_str('overview', '')
    highlights = get_array('highlights')
    destinations = get_array('destinations')
    starting_point = get_str('startingPoint', 'Addis Ababa')
    ending_point = get_str('endingPoint', 'Addis Ababa')
    fitness_level = get_str('fitnessLevel', 'Moderate')
    group_type = get_str('groupType', 'Private Tour')
    best_time = get_str('bestTimeToVisit', 'October – April')
    inclusions = get_array('inclusions')
    exclusions = get_array('exclusions')

    # Itinerary days: { day: 1, title: "...", description: "..." }
    itinerary = []
    itin_match = re.search(r'itinerary:\s*\[([\s\S]*?)(?:\]\s*,\s*\n\s*[a-zA-Z]+|\s*\]\s*\n\s*\})', chunk)
    if itin_match:
        day_blocks = re.findall(r'\{\s*day:\s*(\d+|["\'][^"\']+["\'])\s*,\s*title:\s*["\']([^"\']+)["\']\s*,\s*description:\s*["\']([\s\S]*?)["\']\s*\}', itin_match.group(1))
        for d in day_blocks:
            d_num = d[0].replace('"', '').replace("'", '').strip()
            itinerary.append({
                'day': d_num,
                'title': d[1].strip(),
                'description': d[2].strip()
            })

    price_display = get_str('priceDisplay', '')
    price = 0.0
    pm = re.search(r'\$?([\d,]+)', price_display)
    if pm:
        try:
            price = float(pm.group(1).replace(',', ''))
        except:
            price = 0.0

    price_note = get_str('priceNote', 'Based on 2 Travelers • Zero Middleman Markups')

    if slug and title:
        tours.append({
            'slug': slug,
            'title': title,
            'seo_title': seo_title,
            'meta_description': meta_desc,
            'pillar_id': pillar_id,
            'pillar_title': pillar_title,
            'category': category,
            'duration': duration,
            'duration_days': duration_days,
            'duration_nights': duration_nights,
            'routing': routing,
            'featured': featured,
            'hero_image': hero_image,
            'card_image': card_image,
            'gallery_images_json': json.dumps(gallery_images),
            'overview': overview,
            'highlights_json': json.dumps(highlights),
            'destinations_json': json.dumps(destinations),
            'starting_point': starting_point,
            'ending_point': ending_point,
            'fitness_level': fitness_level,
            'group_type': group_type,
            'best_time': best_time,
            'inclusions_json': json.dumps(inclusions),
            'exclusions_json': json.dumps(exclusions),
            'itinerary_json': json.dumps(itinerary),
            'price': price,
            'price_display': price_display,
            'price_note': price_note,
            'is_published': 1
        })

print(f"Extracted {len(tours)} complete tour objects from tours.ts")

# Update SQLite databases in both public/api/data and dist/api/data
db_paths = ['public/api/data/abyssinian.sqlite', 'dist/api/data/abyssinian.sqlite']

for db_path in db_paths:
    conn = sqlite3.connect(db_path)
    cur = conn.cursor()

    # Add missing columns if they don't exist
    cols_to_add = [
        ('duration_nights', 'INTEGER DEFAULT 0'),
        ('gallery_images_json', 'TEXT'),
        ('itinerary_json', 'TEXT'),
        ('inclusions_json', 'TEXT'),
        ('exclusions_json', 'TEXT'),
        ('destinations_json', 'TEXT'),
        ('starting_point', 'TEXT'),
        ('ending_point', 'TEXT'),
        ('price_note', 'TEXT'),
        ('seo_title', 'TEXT'),
        ('meta_description', 'TEXT')
    ]
    for col_name, col_type in cols_to_add:
        try:
            cur.execute(f"ALTER TABLE tours ADD COLUMN {col_name} {col_type}")
        except Exception:
            pass # already exists

    # Insert or update each tour
    for t in tours:
        cur.execute('''
            INSERT INTO tours (
                slug, title, seo_title, meta_description, pillar_id, pillar_title, category,
                duration, duration_days, duration_nights, routing, featured, hero_image, card_image,
                gallery_images_json, overview, highlights_json, destinations_json,
                starting_point, ending_point, fitness_level, group_type, best_time,
                inclusions_json, exclusions_json, itinerary_json, price, price_display, price_note, is_published
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON CONFLICT(slug) DO UPDATE SET
                title=excluded.title,
                seo_title=excluded.seo_title,
                meta_description=excluded.meta_description,
                pillar_id=excluded.pillar_id,
                pillar_title=excluded.pillar_title,
                category=excluded.category,
                duration=excluded.duration,
                duration_days=excluded.duration_days,
                duration_nights=excluded.duration_nights,
                routing=excluded.routing,
                featured=excluded.featured,
                hero_image=excluded.hero_image,
                card_image=excluded.card_image,
                gallery_images_json=excluded.gallery_images_json,
                overview=excluded.overview,
                highlights_json=excluded.highlights_json,
                destinations_json=excluded.destinations_json,
                starting_point=excluded.starting_point,
                ending_point=excluded.ending_point,
                fitness_level=excluded.fitness_level,
                group_type=excluded.group_type,
                best_time=excluded.best_time,
                inclusions_json=excluded.inclusions_json,
                exclusions_json=excluded.exclusions_json,
                itinerary_json=excluded.itinerary_json,
                price=excluded.price,
                price_display=excluded.price_display,
                price_note=excluded.price_note,
                is_published=1
        ''', (
            t['slug'], t['title'], t['seo_title'], t['meta_description'], t['pillar_id'], t['pillar_title'], t['category'],
            t['duration'], t['duration_days'], t['duration_nights'], t['routing'], t['featured'], t['hero_image'], t['card_image'],
            t['gallery_images_json'], t['overview'], t['highlights_json'], t['destinations_json'],
            t['starting_point'], t['ending_point'], t['fitness_level'], t['group_type'], t['best_time'],
            t['inclusions_json'], t['exclusions_json'], t['itinerary_json'], t['price'], t['price_display'], t['price_note'], t['is_published']
        ))

    conn.commit()
    conn.close()
    print(f"Database {db_path} updated with all full tour details!")
