import sqlite3
for db in ['public/api/data/abyssinian.sqlite', 'dist/api/data/abyssinian.sqlite']:
    try:
        conn = sqlite3.connect(db)
        conn.execute("DELETE FROM feedback_testimonials WHERE id >= 6")
        conn.commit()
        conn.close()
        print(f"Cleaned {db}")
    except Exception as e:
        print(f"Error {db}: {e}")

