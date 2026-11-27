async function test() {
  const homeRes = await fetch('http://127.0.0.1:8000/');
  const html = await homeRes.text();
  console.log('Home HTML status:', homeRes.status, 'Length:', html.length);

  // Extract CSS
  const cssMatches = [...html.matchAll(/href="([^"]+\.css)"/g)];
  for (const m of cssMatches) {
    const url = 'http://127.0.0.1:8000' + m[1];
    const r = await fetch(url);
    console.log('CSS:', m[1], 'Status:', r.status, 'Type:', r.headers.get('content-type'), 'Size:', (await r.text()).length);
  }

  // Extract Images
  const imgMatches = [...html.matchAll(/src="([^"]+\.(?:jpg|png|svg|webp))"/g)].slice(0, 5);
  for (const m of imgMatches) {
    const url = 'http://127.0.0.1:8000' + m[1];
    const r = await fetch(url);
    console.log('Image:', m[1], 'Status:', r.status, 'Type:', r.headers.get('content-type'));
  }
}
test().catch(console.error);

