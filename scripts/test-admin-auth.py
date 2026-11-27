import urllib.request, urllib.parse, http.cookiejar, re

cj = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

# 1. Fetch login page to get CSRF token
resp = opener.open('http://127.0.0.1:8000/admin/login.php')
html = resp.read().decode('utf-8')
csrf_match = re.search(r'name=["\']csrf_token["\'] value=["\']([^"\']+)["\']', html)
if not csrf_match:
    print('CSRF token not found in login page')
    exit(1)
csrf = csrf_match.group(1)
print('CSRF token obtained:', csrf[:8] + '...')

# 2. Post login
login_data = urllib.parse.urlencode({
    'csrf_token': csrf,
    'identity': 'admin',
    'password': 'Abyssinia2025!'
}).encode('utf-8')

req = urllib.request.Request('http://127.0.0.1:8000/admin/login.php', data=login_data)
resp = opener.open(req)
login_response_body = resp.read().decode('utf-8')
print('Login HTTP status:', resp.getcode(), 'Final URL:', resp.geturl())
for line in login_response_body.split('\n'):
    if 'alert' in line or 'flash' in line or 'error' in line.lower() or 'invalid' in line.lower():
        print('Alert found:', line.strip())

# 3. Access dashboard
dash_resp = opener.open('http://127.0.0.1:8000/admin/index.php')
dash_html = dash_resp.read().decode('utf-8')
if 'Operations Dashboard' in dash_html:
    print('SUCCESS: Admin Dashboard accessed with authorized session!')
else:
    print('FAILED: Dashboard not found in response')

# 4. Access tours management
tours_resp = opener.open('http://127.0.0.1:8000/admin/tours.php')
tours_html = tours_resp.read().decode('utf-8')
if 'All Expedition Tour Packages' in tours_html:
    print('SUCCESS: Tour Packages Management accessed!')
else:
    print('FAILED: Tour Packages page not loading')

# 5. Test creating a tour package via Admin POST
create_resp = opener.open('http://127.0.0.1:8000/admin/tours.php?action=create')
create_html = create_resp.read().decode('utf-8')
create_csrf = re.search(r'name=["\']csrf_token["\'] value=["\']([^"\']+)["\']', create_html).group(1)

tour_post_data = urllib.parse.urlencode({
    'csrf_token': create_csrf,
    'post_action': 'save',
    'id': 0,
    'title': 'Test 4-Day Simien Gelada Trek',
    'slug': 'test-4-day-simien-gelada-trek',
    'seo_title': '4-Day Simien Mountains Gelada Trek | Abyssinian Tour Operator',
    'meta_description': 'Escarpment trekking among endemic Gelada baboons and Walia ibex in UNESCO Simien Mountains.',
    'pillar_id': 2,
    'pillar_title': 'Extreme Adventure & Wilderness Treks',
    'category': 'Afro-Alpine Trekking',
    'duration': '4 Days / 3 Nights',
    'duration_days': 4,
    'duration_nights': 3,
    'routing': 'Gondar ➔ Sankaber ➔ Geech ➔ Chennek ➔ Gondar',
    'starting_point': 'Gondar Airport',
    'ending_point': 'Gondar Airport',
    'price': 980,
    'price_display': '$980 / person',
    'price_note': 'Based on 2 Travelers • All Park Scout & Mule Team Fees Included',
    'fitness_level': 'Moderate to Strenuous',
    'group_type': 'Private Guided Trek',
    'best_time': 'October to April',
    'hero_image': '/images/destinations/simien-baboons.jpg',
    'card_image': '/images/destinations/simien-baboons.jpg',
    'gallery_images_urls': "/images/destinations/simien-baboons.jpg\n/images/destinations/simien-mountains-landscape.jpg",
    'overview': 'Explore the dramatic escarpments of the Simien Mountains National Park with native mountain guides, observing thousand-strong troops of endemic bleeding-heart Gelada baboons.',
    'highlights': "Spectacular Jinbar Waterfall plunge\nSunset at Imet Gogo (3,926m)\nObservation of endemic Gelada baboon foraging troops",
    'destinations': "Gondar, Sankaber, Geech, Imet Gogo, Chennek",
    'inclusions': "All park admission and scout fees\nEnglish-speaking native mountain guide and camp cook\nPrivate 4x4 transfers from Gondar",
    'exclusions': "Tips for scout and mule team\nAlcoholic beverages",
    'itin_day': ['1', '2'],
    'itin_title': ['Gondar to Sankaber Escarpment', 'Sankaber to Geech & Jinbar Falls'],
    'itin_desc': ['Scenic drive into Simien National Park. First encounter with Gelada baboons near camp.', 'Trek past the sheer 500m Jinbar Falls abyss to Geech plateau camp.'],
    'is_published': '1',
    'featured': '1'
}, doseq=True).encode('utf-8')

save_req = urllib.request.Request('http://127.0.0.1:8000/admin/tours.php', data=tour_post_data)
save_resp = opener.open(save_req)
print('Tour Save HTTP status:', save_resp.getcode(), 'Final URL:', save_resp.geturl())

# 6. Verify newly created tour package on the frontend!
view_resp = opener.open('http://127.0.0.1:8000/tours/test-4-day-simien-gelada-trek')
view_html = view_resp.read().decode('utf-8')
if 'Test 4-Day Simien Gelada Trek' in view_html and 'Jinbar Waterfall plunge' in view_html:
    print('SUCCESS: Newly published tour rendered seamlessly and dynamically on frontend with full specs & itinerary!')
else:
    print('FAILED: Dynamic tour page did not render expected content.')

