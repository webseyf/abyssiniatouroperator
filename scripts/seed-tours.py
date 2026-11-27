import re
import json
import sqlite3

with open('src/data/tours.ts', 'r', encoding='utf-8') as f:
    content = f.read()

# Pattern for tour objects in allTours array
# Each tour has id, slug, pillarId, pillarTitle, title, category, duration, durationDays, routing, featured, heroImage, cardImage, overview, highlights, price, priceDisplay, fitnessLevel, groupType, bestTimeToVisit
tour_blocks = re.findall(r'\{\s*id:\s*(\d+),\s*slug:\s*["\']([^"\']+)["\'],[\s\S]*?bestTimeToVisit:\s*["\']([^"\']+)["\']\s*\}', content)
print(f"Matched {len(tour_blocks)} tour blocks via regex")

conn = sqlite3.connect('public/api/data/abyssinian.sqlite')
cursor = conn.cursor()

# Parse each tour more systematically
tour_chunks = content.split('{\n    id:')
print(f"Total chunks: {len(tour_chunks)-1}")

count = 0
for chunk in tour_chunks[1:]:
    chunk = 'id:' + chunk.split('\n  },\n  {')[0]
    
    def get_val(key, default=''):
        m = re.search(rf'{key}:\s*["\']([^"\']*)["\']', chunk)
        return m.group(1) if m else default

    def get_num(key, default=0):
        m = re.search(rf'{key}:\s*(\d+)', chunk)
        return int(m.group(1)) if m else default

    def get_bool(key, default=0):
        m = re.search(rf'{key}:\s*(true|false)', chunk)
        return 1 if m and m.group(1) == 'true' else default

    slug = get_val('slug')
    title = get_val('title')
    pillar_id = get_num('pillarId', 1)
    pillar_title = get_val('pillarTitle', '')
    category = get_val('category', '')
    duration = get_val('duration', '')
    duration_days = get_num('durationDays', 1)
    routing = get_val('routing', '')
    featured = get_bool('featured', 0)
    hero_image = get_val('heroImage', '')
    card_image = get_val('cardImage', hero_image)
    overview = get_val('overview', '')
    fitness_level = get_val('fitnessLevel', 'Moderate')
    group_type = get_val('groupType', 'Private Tour')
    best_time = get_val('bestTimeToVisit', 'October – April')
    price_display = get_val('priceDisplay', '')
    price = 0.0
    pm = re.search(r'\$?([\d,]+)', price_display)
    if pm:
        try:
            price = float(pm.group(1).replace(',', ''))
        except:
            price = 0.0

    # highlights
    hm = re.search(r'highlights:\s*\[([\s\S]*?)\]', chunk)
    highlights = []
    if hm:
        highlights = re.findall(r'["\']([^"\']+)["\']', hm.group(1))

    if slug and title:
        cursor.execute('''
            INSERT INTO tours 
            (slug, title, pillar_id, pillar_title, category, duration, duration_days, routing, featured, hero_image, card_image, overview, highlights_json, price, price_display, fitness_level, group_type, best_time, is_published)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ON CONFLICT(slug) DO UPDATE SET
                title=excluded.title,
                pillar_id=excluded.pillar_id,
                pillar_title=excluded.pillar_title,
                category=excluded.category,
                duration=excluded.duration,
                duration_days=excluded.duration_days,
                routing=excluded.routing,
                featured=excluded.featured,
                hero_image=excluded.hero_image,
                card_image=excluded.card_image,
                overview=excluded.overview,
                highlights_json=excluded.highlights_json,
                price=excluded.price,
                price_display=excluded.price_display,
                fitness_level=excluded.fitness_level,
                group_type=excluded.group_type,
                best_time=excluded.best_time,
                is_published=1
        ''', (
            slug, title, pillar_id, pillar_title, category, duration, duration_days,
            routing, featured, hero_image, card_image, overview, json.dumps(highlights),
            price, price_display, fitness_level, group_type, best_time
        ))
        count += 1

conn.commit()
print(f"Successfully inserted/updated {count} tours into SQLite database.")
conn.close()

