#!/usr/bin/env python3
"""
export_pois_kendari.py

Download POI (Points of Interest) untuk "Kendari, Indonesia" via osmnx
Mengambil tempat-tempat penting seperti:
 - Rumah Sakit, Klinik, Apotek
 - Universitas, Sekolah
 - Mall, Pasar, Supermarket
 - Hotel, Restoran, Kafe
 - Bank, ATM, Kantor Pos
 - SPBU, Terminal, Bandara
 - dll

Output:
 - pois_kendari.csv   (node_code,latitude,longitude,label,category,osm_id)
 - pois_kendari.xlsx  (sheet 'pois')
"""
import os
import pandas as pd
import osmnx as ox
from datetime import datetime

PLACE_NAME = "Kendari, Indonesia"
OUTPUT_DIR = "."
NODE_PREFIX = "N"
NODE_START = 9999001  # Mulai dari N9999001 agar tidak bentrok dengan data jalan
NODE_PAD = 7

FORCE_BBOX = False
BBOX = {"north": -3.8, "south": -4.2, "east": 122.7, "west": 122.2}

# Kategori POI yang akan diambil (OSM tags)
POI_TAGS = {
    # Kesehatan
    'amenity': ['hospital', 'clinic', 'pharmacy', 'doctors', 'dentist'],
    
    # Pendidikan
    'amenity': ['university', 'college', 'school', 'kindergarten', 'library'],
    
    # Perbelanjaan
    'shop': ['supermarket', 'mall', 'department_store', 'convenience', 'bakery'],
    'amenity': ['marketplace'],
    
    # Transportasi
    'aeroway': ['aerodrome', 'terminal'],
    'amenity': ['bus_station', 'fuel', 'parking', 'taxi'],
    'highway': ['bus_stop'],
    
    # Pemerintahan
    'amenity': ['townhall', 'police', 'fire_station', 'post_office'],
    'office': ['government'],
    
    # Tempat Ibadah
    'amenity': ['place_of_worship'],
    
    # Pariwisata & Rekreasi
    'tourism': ['hotel', 'motel', 'guest_house', 'hostel', 'attraction', 'museum'],
    'leisure': ['park', 'stadium', 'sports_centre', 'swimming_pool'],
    
    # Kuliner
    'amenity': ['restaurant', 'cafe', 'fast_food', 'food_court', 'bar', 'pub'],
    
    # Layanan Publik & Keuangan
    'amenity': ['bank', 'atm', 'bureau_de_change'],
}

def make_node_code(idx: int, pad=NODE_PAD):
    """Generate node code dengan format N + angka"""
    return f"{NODE_PREFIX}{str(idx).zfill(pad)}"

def get_category_name(tags):
    """Determine kategori POI berdasarkan tags"""
    category_mapping = {
        'hospital': 'Rumah Sakit',
        'clinic': 'Klinik',
        'pharmacy': 'Apotek',
        'doctors': 'Dokter',
        'dentist': 'Dokter Gigi',
        
        'university': 'Universitas',
        'college': 'Perguruan Tinggi',
        'school': 'Sekolah',
        'kindergarten': 'TK',
        'library': 'Perpustakaan',
        
        'supermarket': 'Supermarket',
        'mall': 'Mall',
        'department_store': 'Department Store',
        'marketplace': 'Pasar',
        'convenience': 'Minimarket',
        'bakery': 'Toko Roti',
        
        'aerodrome': 'Bandara',
        'terminal': 'Terminal',
        'bus_station': 'Terminal Bus',
        'fuel': 'SPBU',
        'parking': 'Parkir',
        'bus_stop': 'Halte Bus',
        'taxi': 'Pangkalan Taksi',
        
        'townhall': 'Kantor Walikota',
        'police': 'Kantor Polisi',
        'fire_station': 'Pemadam Kebakaran',
        'post_office': 'Kantor Pos',
        'government': 'Kantor Pemerintah',
        
        'place_of_worship': 'Tempat Ibadah',
        
        'hotel': 'Hotel',
        'motel': 'Motel',
        'guest_house': 'Guest House',
        'hostel': 'Hostel',
        'attraction': 'Tempat Wisata',
        'museum': 'Museum',
        
        'park': 'Taman',
        'stadium': 'Stadion',
        'sports_centre': 'Pusat Olahraga',
        'swimming_pool': 'Kolam Renang',
        
        'restaurant': 'Restoran',
        'cafe': 'Kafe',
        'fast_food': 'Fast Food',
        'food_court': 'Food Court',
        'bar': 'Bar',
        'pub': 'Pub',
        
        'bank': 'Bank',
        'atm': 'ATM',
        'bureau_de_change': 'Money Changer',
    }
    
    # Check amenity first
    if 'amenity' in tags and tags['amenity'] in category_mapping:
        return category_mapping[tags['amenity']]
    
    # Then check other tags
    for key in ['shop', 'tourism', 'leisure', 'aeroway', 'highway', 'office']:
        if key in tags and tags[key] in category_mapping:
            return category_mapping[tags[key]]
    
    return 'Lainnya'

def get_poi_name(tags):
    """Extract nama POI dari tags dengan prioritas"""
    # Priority: name:id > name > name:en > brand > operator > addr:street
    name_keys = ['name:id', 'name', 'name:en', 'brand', 'operator', 'addr:street']
    
    for key in name_keys:
        if key in tags and tags[key]:
            return str(tags[key])
    
    return None

def download_pois():
    """Download POI dari OpenStreetMap menggunakan osmnx"""
    print(f"[{datetime.now()}] Downloading POIs for: {PLACE_NAME}")
    
    # OSMnx settings
    ox.settings.use_cache = True
    ox.settings.log_console = True
    
    all_pois = []
    
    try:
        # Download POI per kategori untuk menghindari timeout
        for main_tag, sub_tags in POI_TAGS.items():
            if not isinstance(sub_tags, list):
                sub_tags = [sub_tags]
            
            for sub_tag in sub_tags:
                try:
                    print(f"  Fetching {main_tag}={sub_tag}...")
                    
                    tags = {main_tag: sub_tag}
                    
                    if FORCE_BBOX:
                        pois = ox.features_from_bbox(
                            bbox=(BBOX["north"], BBOX["south"], BBOX["east"], BBOX["west"]),
                            tags=tags
                        )
                    else:
                        pois = ox.features_from_place(
                            PLACE_NAME,
                            tags=tags
                        )
                    
                    if not pois.empty:
                        print(f"    ✓ Found {len(pois)} features")
                        all_pois.append(pois)
                    else:
                        print(f"    ✗ No features found")
                        
                except Exception as e:
                    print(f"    ✗ Error: {str(e)[:100]}")
                    continue
        
        if not all_pois:
            print("No POIs downloaded!")
            return None
        
        # Combine all POIs
        combined_pois = pd.concat(all_pois, ignore_index=True)
        print(f"[{datetime.now()}] Total POIs downloaded: {len(combined_pois)}")
        
        return combined_pois
        
    except Exception as e:
        print(f"Failed to download POIs: {e}")
        if FORCE_BBOX:
            raise
        return None

def process_pois(gdf):
    """Process GeoDataFrame POI menjadi list of dicts"""
    if gdf is None or gdf.empty:
        return []
    
    pois = []
    node_counter = NODE_START
    seen = set()  # Untuk filter duplikat
    
    for idx, row in gdf.iterrows():
        # Extract koordinat
        geom = row.geometry
        
        # Handle berbagai tipe geometry
        if geom is None:
            continue
        
        if geom.geom_type == 'Point':
            lat = geom.y
            lon = geom.x
        elif geom.geom_type == 'Polygon' or geom.geom_type == 'MultiPolygon':
            # Ambil centroid
            centroid = geom.centroid
            lat = centroid.y
            lon = centroid.x
        elif geom.geom_type == 'LineString' or geom.geom_type == 'MultiLineString':
            # Ambil centroid
            centroid = geom.centroid
            lat = centroid.y
            lon = centroid.x
        else:
            continue
        
        # Get tags (stored as dict in row)
        tags = {}
        for col in row.index:
            if pd.notna(row[col]) and col not in ['geometry', 'nodes', 'ways']:
                tags[col] = row[col]
        
        # Get name
        name = get_poi_name(tags)
        
        # Skip jika tidak ada nama
        if not name:
            continue
        
        # Get category
        category = get_category_name(tags)
        
        # Get OSM ID
        osm_id = row.name if hasattr(row, 'name') else idx
        
        # Filter duplikat berdasarkan nama dan koordinat
        key = (name.lower(), round(lat, 4), round(lon, 4))
        if key in seen:
            continue
        seen.add(key)
        
        poi = {
            'osm_id': osm_id,
            'node_code': make_node_code(node_counter),
            'latitude': lat,
            'longitude': lon,
            'label': name,
            'category': category
        }
        
        pois.append(poi)
        node_counter += 1
    
    return pois

def write_outputs(pois):
    """Save POI data ke CSV dan Excel"""
    if not pois:
        print("No POIs to save!")
        return
    
    df = pd.DataFrame(pois)
    
    # Reorder columns
    df = df[['osm_id', 'node_code', 'latitude', 'longitude', 'label', 'category']]
    
    # Save CSV
    csv_file = os.path.join(OUTPUT_DIR, "pois_kendari.csv")
    df.to_csv(csv_file, index=False)
    print(f"Saved: {csv_file}")
    
    # Save Excel
    xlsx_file = os.path.join(OUTPUT_DIR, "pois_kendari.xlsx")
    with pd.ExcelWriter(xlsx_file) as writer:
        df.to_excel(writer, sheet_name="pois", index=False)
    print(f"Saved: {xlsx_file}")
    
    # Print statistics
    print("\n" + "=" * 60)
    print("STATISTIK PER KATEGORI")
    print("=" * 60)
    
    category_counts = df['category'].value_counts()
    for category, count in category_counts.items():
        print(f"  {category:.<40} {count:>4}")
    
    print("\n" + "=" * 60)
    print(f"Total POIs: {len(df)}")
    print("=" * 60)
    
    print("\nLANGKAH SELANJUTNYA:")
    print("1. Buka file pois_kendari.csv")
    print("2. Review dan edit jika perlu")
    print("3. Gabungkan dengan nodes_kendari.csv:")
    print("   - Buka nodes_kendari.csv")
    print("   - Copy isi pois_kendari.csv (tanpa header)")
    print("   - Paste di baris paling bawah nodes_kendari.csv")
    print("4. Jalankan import-kendari-data.bat")
    print()

def main():
    print()
    print("=" * 60)
    print("EXPORT POI KOTA KENDARI")
    print("=" * 60)
    print(f"Place: {PLACE_NAME}")
    print(f"Time: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}")
    print("=" * 60)
    print()
    
    # Download POIs
    gdf = download_pois()
    
    if gdf is None or gdf.empty:
        print("No POIs downloaded. Exiting.")
        return
    
    # Process POIs
    print("\nProcessing POIs...")
    pois = process_pois(gdf)
    print(f"✓ Processed {len(pois)} unique POIs")
    
    # Save outputs
    print("\nSaving outputs...")
    write_outputs(pois)
    
    print("\n✓ SELESAI!")

if __name__ == "__main__":
    main()
