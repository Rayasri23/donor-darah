import osmnx as ox
import pandas as pd
import geopandas as gpd
import warnings
from shapely.errors import ShapelyDeprecationWarning

# Mengabaikan warning deprecation dari Shapely
warnings.filterwarnings("ignore", category=ShapelyDeprecationWarning)
warnings.filterwarnings("ignore", category=UserWarning)

def main():
    print("="*50)
    print("OSM DATA DOWNLOADER UNTUK KOTA KENDARI")
    print("="*50)

    # Wilayah berdasarkan boundary resmi
    place = "Kendari, Sulawesi Tenggara, Indonesia"
    
    # 1. MENDOWNLOAD DATA JARINGAN JALAN
    print("\n[1/3] Mendownload jaringan jalan (network_type='all')...")
    try:
        G = ox.graph_from_place(place, network_type="all", simplify=True)
        nodes, edges = ox.graph_to_gdfs(G)
        
        # --- PROSES NODES ---
        nodes = nodes.reset_index()
        # OSMNX menyimpan id di kolom osmid, latitude di y, longitude di x
        nodes = nodes.rename(columns={'osmid': 'node_code', 'y': 'latitude', 'x': 'longitude'})
        
        # Tambahkan kolom highway dan name jika belum ada di nodes
        if 'highway' not in nodes.columns:
            nodes['highway'] = ''
        if 'name' not in nodes.columns:
            nodes['name'] = ''
            
        nodes_df = nodes[['node_code', 'latitude', 'longitude', 'highway', 'name']]
        
        # --- PROSES EDGES ---
        edges = edges.reset_index()
        # OSMNX menggunakan u dan v untuk from dan to node
        edges = edges.rename(columns={
            'u': 'from_node_code', 
            'v': 'to_node_code', 
            'length': 'length_m',
            'name': 'label'
        })
        
        # Format one_way boolean ke 1/0
        if 'oneway' in edges.columns:
            edges['one_way'] = edges['oneway'].apply(lambda x: 1 if x else 0)
        else:
            edges['one_way'] = 0
            
        # Gunakan panjang sebagai bobot (weight)
        edges['weight'] = edges['length_m']
        
        # Jika nama jalan (label) berupa list, ambil elemen pertamanya
        if 'label' in edges.columns:
            edges['label'] = edges['label'].apply(lambda x: x[0] if isinstance(x, list) else x)
        else:
            edges['label'] = ''
            
        edges_df = edges[['from_node_code', 'to_node_code', 'length_m', 'one_way', 'weight', 'label']]
        
        # Simpan Nodes dan Edges
        nodes_df.to_csv("nodes_kendari.csv", index=False, encoding='utf-8')
        edges_df.to_csv("edges_kendari.csv", index=False, encoding='utf-8')
        print(f"      Berhasil menyimpan {len(nodes_df)} nodes dan {len(edges_df)} edges.")

        # --- PROSES STREETS ---
        print("\n[2/3] Mengekstrak daftar nama jalan...")
        # Ambil edge yang memiliki label (nama jalan)
        streets_df = edges_df.dropna(subset=['label'])
        streets_df = streets_df[streets_df['label'].astype(str).str.strip() != '']
        
        # Hindari duplikat nama jalan
        streets_df = streets_df.drop_duplicates(subset=['label'])
        streets_df.to_csv("streets_kendari.csv", index=False, encoding='utf-8')
        print(f"      Berhasil menyimpan {len(streets_df)} jalan bernama unik.")

    except Exception as e:
        print(f"Error saat mendownload graph jalan: {e}")
        return

    # 2. MENDOWNLOAD DATA PLACES / POI
    print("\n[3/3] Mendownload data fasilitas umum dan tempat (POI)...")
    tags = {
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
        # Menggunakan ox.features_from_place (di versi lama menggunakan geometries_from_place)
        if hasattr(ox, "features_from_place"):
            pois = ox.features_from_place(place, tags=tags)
        else:
            pois = ox.geometries_from_place(place, tags=tags)
            
        pois = pois.reset_index()
        
        # Hapus data yang tidak memiliki nama
        if 'name' in pois.columns:
            pois = pois.dropna(subset=['name'])
            pois = pois[pois['name'].astype(str).str.strip() != '']
        else:
            print("      Tidak ada data bernama yang ditemukan.")
            return

        # Dapatkan titik tengah (centroid) untuk polygon/line
        # Ubah ke system CRS yang tepat jika peringatan muncul, atau abaikan
        pois['centroid'] = pois.to_crs('+proj=cea').centroid.to_crs(pois.crs)
        pois['latitude'] = pois['centroid'].y
        pois['longitude'] = pois['centroid'].x
        
        # Ekstrak category dan subcategory dari tags
        def extract_categories(row):
            for tag in tags.keys():
                if tag in row and pd.notna(row[tag]):
                    return tag, row[tag]
            return 'other', 'unknown'
            
        cats = pois.apply(extract_categories, axis=1)
        pois['category'] = [c[0] for c in cats]
        pois['subcategory'] = [c[1] for c in cats]
        
        places_df = pois[['name', 'latitude', 'longitude', 'category', 'subcategory']]
        
        # Hindari duplikat tempat yang sama
        places_df = places_df.drop_duplicates(subset=["name", "latitude", "longitude"])
        
        places_df.to_csv("places_kendari.csv", index=False, encoding='utf-8')
        print(f"      Berhasil menyimpan {len(places_df)} tempat/POI.")
        
    except Exception as e:
        print(f"Error saat mendownload data POI: {e}")
        return

    print("\n" + "="*50)
    print("RINGKASAN HASIL DOWNLOAD:")
    print(f"Total nodes   : {len(nodes_df)}")
    print(f"Total edges   : {len(edges_df)}")
    print(f"Total places  : {len(places_df)}")
    print(f"Total streets : {len(streets_df)}")
    print("Semua file CSV telah disimpan di direktori saat ini.")
    print("="*50)

if __name__ == "__main__":
    main()
