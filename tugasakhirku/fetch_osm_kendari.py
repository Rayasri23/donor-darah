import osmnx as ox
import pandas as pd
import numpy as np
import warnings

# Mengabaikan warning pandas/shapely untuk tampilan terminal yang lebih bersih
warnings.filterwarnings('ignore')

place_name = "Kendari, Sulawesi Tenggara, Indonesia"

print(f"Mulai mengambil data OSM untuk wilayah: {place_name}\n")

# =========================================================
# 1. DOWNLOAD JARINGAN JALAN (GRAPH)
# =========================================================
print("1. Mendownload dan memproses jaringan jalan (Graph)...")
# network_type="all" mengambil semua jenis jalan 
# (termasuk motorway, trunk, primary, ..., residential, service, track)
G = ox.graph_from_place(place_name, network_type="all")

import networkx as nx
# Filter agar hanya mengambil komponen graph terbesar yang saling terhubung
# Ini memastikan tidak ada graf terisolasi (dead islands) yang membuat Dijkstra gagal.
largest_cc = max(nx.strongly_connected_components(G), key=len)
G = G.subgraph(largest_cc).copy()

nodes, edges = ox.graph_to_gdfs(G)

# ---- Proses Nodes ----
nodes = nodes.reset_index()
nodes['node_code'] = nodes['osmid']
# Ambil koordinat untuk tiap node
nodes['latitude'] = nodes.geometry.y
nodes['longitude'] = nodes.geometry.x

if 'highway' not in nodes.columns:
    nodes['highway'] = None
if 'name' not in nodes.columns:
    nodes['name'] = None

nodes_df = nodes[['node_code', 'latitude', 'longitude', 'highway', 'name']]
# Catatan: Kita tidak dropna(subset=['name']) pada nodes_df agar routing tidak putus.

# ---- Proses Edges ----
edges = edges.reset_index()
edges['from_node_code'] = edges['u']
edges['to_node_code'] = edges['v']
edges['length_m'] = edges['length']

# Pastikan oneway rapi jika ada nilai list
def clean_oneway(val):
    if isinstance(val, list):
        return val[0]
    return val
edges['one_way'] = edges['oneway'].apply(clean_oneway) if 'oneway' in edges.columns else False

# Set weight berdasarkan length_m untuk algoritma routing (misal Dijkstra)
edges['weight'] = edges['length']

# Membuat kolom label dari name atau tipe highway
def is_valid_val(val):
    if isinstance(val, (list, tuple, np.ndarray)):
        return True
    return pd.notnull(val)

def get_label(row):
    if 'name' in row and is_valid_val(row['name']):
        return row['name'][0] if isinstance(row['name'], list) else row['name']
    elif 'highway' in row and is_valid_val(row['highway']):
        return row['highway'][0] if isinstance(row['highway'], list) else row['highway']
    return "unnamed"
edges['label'] = edges.apply(get_label, axis=1)

# Ekstraksi atribut highway dan name murni
def clean_string_attr(val):
    if not is_valid_val(val): return ""
    if isinstance(val, list): return str(val[0])
    return str(val)

edges['clean_highway'] = edges['highway'].apply(clean_string_attr) if 'highway' in edges.columns else ""
edges['clean_name'] = edges['name'].apply(clean_string_attr) if 'name' in edges.columns else ""

# Ekstraksi Geometri Asli (Polyline)
import json
def geom_to_coords(geom):
    if not geom: return "[]"
    # Geometri pada OSMnx edge bertipe LineString. coords berupa sequence of (lon, lat)
    # Ubah menjadi array of [lat, lon] agar mudah diparsing di PHP/Leaflet
    try:
        return json.dumps([[lat, lon] for lon, lat in geom.coords])
    except:
        return "[]"

edges['geometry_json'] = edges['geometry'].apply(geom_to_coords)

# Pilih dan susun kolom untuk output CSV
# Urutan: from, to, length, oneway, weight, label, highway, name, geometry
edges_df = edges[['from_node_code', 'to_node_code', 'length_m', 'one_way', 'weight', 'label', 'clean_highway', 'clean_name', 'geometry_json']]

nodes_df.to_csv("nodes_kendari.csv", index=False, encoding='utf-8')
edges_df.to_csv("edges_kendari.csv", index=False, encoding='utf-8')


# =========================================================
# 2. DOWNLOAD TEMPAT & FASILITAS UMUM (PLACES)
# =========================================================
print("2. Mendownload dan memproses fasilitas umum (Rumah Sakit, Sekolah, dll)...")
tags_places = {
    'amenity': True,
    'healthcare': True,
    'building': True,
    'shop': True,
    'office': True,
    'tourism': True,
    'leisure': True,
    'landuse': True,
    'public_transport': True,
    'railway': True,
    'emergency': True,
    'government': True,
    'education': True
}

try:
    places = ox.features_from_place(place_name, tags=tags_places)
except AttributeError:
    places = ox.geometries_from_place(place_name, tags=tags_places)

places = places.copy()
# Akurasi lokasi: menggunakan centroid dari geometry polygon/line
places['geometry'] = places.geometry.centroid
places['latitude'] = places.geometry.y
places['longitude'] = places.geometry.x

# Menentukan category dan subcategory berdasarkan tag yang paling dulu cocok
def extract_category(row):
    for tag in tags_places.keys():
        if tag in row.index and pd.notnull(row[tag]):
            # Menghandle apabila subcategory berupa list (misal amenity=['hospital', 'clinic'])
            val = row[tag]
            return pd.Series({'category': tag, 'subcategory': val[0] if isinstance(val, list) else val})
    return pd.Series({'category': 'unknown', 'subcategory': 'unknown'})

cats = places.apply(extract_category, axis=1)
places['category'] = cats['category']
places['subcategory'] = cats['subcategory']

if 'name' not in places.columns:
    places['name'] = None

# Ambil kolom yang diperlukan saja
places_df = places[['name', 'latitude', 'longitude', 'category', 'subcategory']]

# Pembersihan data: Hapus tempat yang tidak bernama dan duplikat
places_df = places_df.dropna(subset=["name"])
# Pastikan nama dikonversi ke string biasa (bukan list) sebelum diduplikasi drop
places_df['name'] = places_df['name'].apply(lambda x: x[0] if isinstance(x, list) else x)
places_df = places_df.drop_duplicates(subset=["name", "latitude", "longitude"])

places_df.to_csv("places_kendari.csv", index=False, encoding='utf-8')


# =========================================================
# 3. DOWNLOAD NAMA JALAN (STREETS)
# =========================================================
print("3. Mendownload dan memproses seluruh nama jalan...")
try:
    streets = ox.features_from_place(place_name, tags={'highway': True})
except AttributeError:
    streets = ox.geometries_from_place(place_name, tags={'highway': True})

streets = streets.copy()
# Akurasi lokasi: gunakan centroid jalan
streets['geometry'] = streets.geometry.centroid
streets['latitude'] = streets.geometry.y
streets['longitude'] = streets.geometry.x

if 'name' not in streets.columns:
    streets['name'] = None

# Bersihkan dan ambil data yang relevan
streets_df = streets[['name', 'latitude', 'longitude']]

# Pembersihan data: Hapus jalan yang tak bernama dan hilangkan duplikat
streets_df = streets_df.dropna(subset=["name"])
streets_df['name'] = streets_df['name'].apply(lambda x: x[0] if isinstance(x, list) else x)
streets_df = streets_df.drop_duplicates(subset=["name", "latitude", "longitude"])

streets_df.to_csv("streets_kendari.csv", index=False, encoding='utf-8')


# =========================================================
# 4. TAMPILKAN LOG HASIL
# =========================================================
print("\n" + "="*45)
print("REKAPITULASI HASIL EKSTRAKSI DATA KENDARI")
print("="*45)
print(f"Total nodes   : {len(nodes_df)} titik")
print(f"Total edges   : {len(edges_df)} ruas")
print(f"Total places  : {len(places_df)} lokasi penting")
print(f"Total streets : {len(streets_df)} jalan bernama")
print("="*45)
print("Seluruh proses selesai!")
print("File tersimpan: nodes_kendari.csv, edges_kendari.csv, places_kendari.csv, streets_kendari.csv")
